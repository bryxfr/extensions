<?php
/**
 *
 * SEO URLs. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls\event;

use bryxfr\seourls\url;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Links written by phpBB (core.append_sid, pagination) become readable URLs, then any other URL of a public page (old
 * phpBB URL, wrong or old title, upper case, trailing slash) is redirected (301) to the expected one. Forums and topics
 * are checked after the permission checks (no title revealed), never for a form submission or an AJAX request.
 * Private pages: readable URL in links, the phpBB URL is still served.
 */
class listener implements EventSubscriberInterface
{
	/** Set when a readable URL reached the phpBB router: the web server rules are missing. */
	public const FALLBACK = 'bryxfr_seourls_fallback';

	/** @var bool Link being rewritten (append_sid called for the readable URL) */
	private $busy = false;

	/** @var string|null */
	private $board;

	/** @var string|null Readable path received ('' for none) */
	private $tail;

	public function __construct(
		private readonly \phpbb\config\config $config,
		private readonly \bryxfr\seourls\names $names,
		private readonly \phpbb\request\request_interface $request,
		private readonly string $root_path
	)
	{
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.common'								=> 'common',
			// Before the phpBB "page not found" message.
			KernelEvents::EXCEPTION						=> array('not_found', 10),
			// Late, so other extensions changing links run first.
			'core.append_sid'							=> array('append_sid', -1000),
			'core.pagination_generate_page_link'		=> 'pagination',
			'core.make_jumpbox_modify_tpl_ary'			=> 'jumpbox',
			'core.modify_username_string'				=> 'username_string',
			'core.viewforum_modify_topics_data'			=> 'viewforum_topics',
			'core.search_modify_rowset'					=> 'search_rowset',
			'core.viewtopic_modify_post_data'			=> 'viewtopic_posts',
			'core.viewforum_get_topic_data'				=> 'viewforum_check',
			'core.viewtopic_assign_template_vars_before'	=> 'viewtopic_check',
			'core.page_header'							=> 'group_check',
		);
	}

	/** Link to a rewritten page: readable URL, then sid and parameters added by append_sid() itself. */
	public function append_sid($event): void
	{
		if (!$this->active() || $this->busy || $event['append_sid_overwrite'] || $event['is_route'] || !is_string($event['url']))
		{
			return;
		}
		$parts = url::split($event['url'], $event['params'], $this->board());
		$pretty = $parts === null ? null : url::build($parts['script'], $parts['params'], array($this->names, 'get'));

		if ($pretty === null)
		{
			return;
		}
		$rest = url::query($pretty['rest'], (bool) $event['is_amp']);
		$this->busy = true;

		try
		{
			$event['append_sid_overwrite'] = append_sid($parts['prefix'] . $pretty['path'] . $parts['anchor'], $rest === '' ? false : $rest,
				$event['is_amp'], $event['session_id']);
		}
		finally
		{
			$this->busy = false;
		}
	}

	/** Next pages of a forum, topic or group: offset in the path (/f3p25-forum-name). */
	public function pagination($event): void
	{
		$base = $event['base_url'];

		if (!$this->active() || !is_string($base) || $event['start_name'] !== 'start' || $event['generate_page_link_override'])
		{
			return;
		}
		$pieces = explode('?', $base, 2);

		if (!preg_match('~\A((?:\.{1,2}/)*|' . preg_quote(rtrim($this->board(), '/') . '/', '~') . ')([ftg][0-9]+)(-[a-z0-9-]+)?\z~D', $pieces[0], $match))
		{
			return;
		}
		$start = ((int) $event['on_page'] - 1) * (int) $event['per_page'];
		$event['generate_page_link_override'] = $match[1] . $match[2] . ($start > 0 ? 'p' . $start : '') . ($match[3] ?? '')
			. (isset($pieces[1]) && $pieces[1] !== '' ? '?' . $pieces[1] : '');
	}

	/**
	 * Jumpbox links: phpBB adds f= to the viewforum.php URL without append_sid() (path_helper::append_url_params());
	 * the complete link (sid included) is rewritten as is.
	 */
	public function jumpbox($event): void
	{
		if (!$this->active())
		{
			return;
		}
		$rows = $event['tpl_ary'];

		foreach ($rows as &$row)
		{
			if (isset($row['LINK']) && is_string($row['LINK']))
			{
				$row['LINK'] = $this->rewrite($row['LINK']);
			}
		}
		unset($row);
		$event['tpl_ary'] = $rows;
	}

	/** Linked usernames (who is online, statistics, posts...): profile as /u5. */
	public function username_string($event): void
	{
		if ($this->active() && in_array($event['mode'], array('full', 'no_profile', 'profile'), true) && is_string($event['username_string']))
		{
			$event['username_string'] = url::profile_links($event['username_string']);
		}
	}

	/** Complete URL (parameters separated by &amp;) to a readable URL, or unchanged. */
	private function rewrite(string $url): string
	{
		$parts = url::split(str_replace('&amp;', '&', $url), false, $this->board());
		$pretty = $parts === null ? null : url::build($parts['script'], $parts['params'], array($this->names, 'get'));

		if ($pretty === null)
		{
			return $url;
		}
		$query = url::query($pretty['rest'], true);

		return $parts['prefix'] . $pretty['path'] . ($query !== '' ? '?' . $query : '') . $parts['anchor'];
	}

	public function viewforum_topics($event): void
	{
		$this->names->register_topics((array) $event['rowset']);
	}

	public function search_rowset($event): void
	{
		$this->names->register_topics((array) $event['rowset']);
	}

	public function viewtopic_topic($event): void
	{
		$this->names->register_topics(array($event['topic_data']));
	}

	public function viewtopic_posts($event): void
	{
		$this->names->register_posts((array) $event['post_list'], (int) $event['topic_id'], (int) $event['start']);
	}

	/**
	 * Pages without a title to read: badly written readable URL (/Login/, /U5/) to its exact URL; old phpBB URL of the
	 * public pages (profile, team, member list, who is online, search, contact, login, register, terms, privacy) to the readable URL.
	 */
	public function common(): void
	{
		$script = $this->script();

		// Readable URL served by a phpBB page, or rules written now (missing after an update): readable links again.
		if (!empty($this->config[self::FALLBACK]) && (($script !== '' && $this->received() !== null)
			|| (new \bryxfr\seourls\htaccess($this->root_path, $this->root_path . 'ext/bryxfr/seourls/'))->add() === \bryxfr\seourls\htaccess::WRITTEN))
		{
			$this->config->set(self::FALLBACK, 0);
		}

		if ($script === '' || in_array($script, array('viewforum.php', 'viewtopic.php'), true) || !$this->redirectable())
		{
			return;
		}

		// Board index requested as index.php: board root, parameters kept.
		if ($script === 'index.php')
		{
			if (str_ends_with((string) parse_url($this->uri(), PHP_URL_PATH), '/index.php'))
			{
				$query = (string) parse_url($this->uri(), PHP_URL_QUERY);
				$this->redirect($this->base_path() . '/' . ($query !== '' ? '?' . $query : ''));
			}

			return;
		}
		$get = $this->get();
		$mode = is_string($get['mode'] ?? null) ? $get['mode'] : '';

		if ($script === 'memberlist.php' && $mode === 'group')
		{
			return;
		}

		if ($this->tail() === null && !($script === 'viewonline.php' || $script === 'search.php'
			|| ($script === 'memberlist.php' && in_array($mode, array('', 'viewprofile', 'team', 'contactadmin'), true))
			|| ($script === 'ucp.php' && !isset($get['i']) && in_array($mode, array('login', 'register', 'terms', 'privacy'), true))))
		{
			return;
		}
		$this->check($script, $get);
	}

	/** Forum: expected URL after the permission checks, offset validated by phpBB. */
	public function viewforum_check($event): void
	{
		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();
		$get['f'] = (string) (int) $event['forum_id'];
		unset($get['start']);
		// Offset already bounded by viewforum.php ($start, global scope of the page).
		$start = $this->aligned(isset($GLOBALS['start']) ? (int) $GLOBALS['start'] : 0, 'topics_per_page');

		if ($start > 0)
		{
			$get['start'] = (string) $start;
		}
		$this->check('viewforum.php', $get);
	}

	/** Topic; a requested post (/p45, viewtopic.php?p=45) leads to its page, anchor #p45. */
	public function viewtopic_check($event): void
	{
		// Topic title stored only after the permission check (f_read) of viewtopic.php.
		$this->viewtopic_topic($event);

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();
		$anchor = isset($get['p']) && (int) $event['post_id'] > 0 ? '#p' . (int) $event['post_id'] : '';
		// view=next|previous already applied by viewtopic.php (next topic): never sent again, or it would apply twice.
		unset($get['f'], $get['p'], $get['start']);
		if (in_array($get['view'] ?? '', array('next', 'previous'), true))
		{
			unset($get['view']);
		}
		$get['t'] = (string) (int) $event['topic_id'];

		$start = $this->aligned((int) $event['start'], 'posts_per_page');

		if ($start > 0)
		{
			$get['start'] = (string) $start;
		}
		$this->check('viewtopic.php', $get, $anchor);
	}

	/** Group visible to everyone: title checked (hidden and unknown groups keep the requested URL). */
	public function group_check(): void
	{
		if ($this->script() !== 'memberlist.php')
		{
			return;
		}
		$group = $this->group_form();

		if ($group !== null)
		{
			$pretty = url::build('memberlist.php', array(array('mode', 'group'), array('g', (string) $group)), array($this->names, 'get'));
			$this->redirect($this->base_path() . '/' . $pretty['path'], 303);
		}

		if (!$this->redirectable())
		{
			return;
		}
		$get = $this->get();

		if (($get['mode'] ?? '') !== 'group' || !is_string($get['g'] ?? null) || !$this->names->group_public((int) $get['g']))
		{
			return;
		}
		$this->check('memberlist.php', $get);
	}

	/** Offset moved to the start of its page (no duplicate pages, /t5p7 to /t5); per page read from the config. */
	private function aligned(int $start, string $per_page): int
	{
		$per_page = isset($GLOBALS['config'][$per_page]) ? (int) $GLOBALS['config'][$per_page] : 0;

		return $per_page > 0 ? intdiv($start, $per_page) * $per_page : $start;
	}

	/** 301 redirect to the expected readable URL, unless it is already the received URL. */
	private function check(string $script, array $get, string $anchor = ''): void
	{
		$params = array();

		foreach ($get as $name => $value)
		{
			$params[] = array((string) $name, is_array($value) ? $value : (string) $value);
		}
		$pretty = url::build($script, $params, array($this->names, 'get'));

		if ($pretty === null || ($this->tail() === $pretty['path'] && !$this->repeated()))
		{
			return;
		}
		$query = array();

		foreach ($pretty['rest'] as $pair)
		{
			$query[] = is_array($pair[1]) ? http_build_query(array($pair[0] => $pair[1]), '', '&', PHP_QUERY_RFC3986)
				: rawurlencode($pair[0]) . ($pair[1] === null ? '' : '=' . rawurlencode($pair[1]));
		}

		$this->redirect($this->base_path() . '/' . $pretty['path'] . ($query ? '?' . implode('&', $query) : '') . $anchor);
	}

	/** Redirect, permanent (301) by default. */
	private function redirect(string $location, int $status = 301): void
	{
		if (function_exists('garbage_collection'))
		{
			garbage_collection();
		}
		header('Location: ' . $location, true, $status);
		exit;
	}

	/** Group chosen in the form of the profile page (posted to memberlist.php?mode=group): its id, or null. */
	private function group_form(): ?int
	{
		if (!$this->active() || $this->request->server('REQUEST_METHOD', 'GET') !== 'POST' || $this->request->is_ajax())
		{
			return null;
		}
		$get = $this->get();
		$post = $this->request->get_super_global(\phpbb\request\request_interface::POST);

		if (($get['mode'] ?? '') !== 'group' || isset($get['g']) || !isset($post['g']) || !is_string($post['g'])
			|| array_diff(array_keys($post), array('g', 'submit', 'sid')) !== array())
		{
			return null;
		}
		$group = (int) $post['g'];

		return $group > 0 && $this->names->group_public($group) ? $group : null;
	}

	/** Readable URL received with a parameter already given by its path (/u2?mode=viewprofile&u=2): to clean. */
	private function repeated(): bool
	{
		$query = array();
		parse_str((string) parse_url($this->uri(), PHP_URL_QUERY), $query);
		$tail = $this->tail() === null ? null : url::parse($this->tail());

		return $tail !== null && array_intersect_key($query, $tail['params']) !== array();
	}

	/** Only read requests (GET, HEAD) outside AJAX are redirected. */
	private function redirectable(): bool
	{
		return $this->active() && in_array($this->request->server('REQUEST_METHOD', 'GET'), array('GET', 'HEAD'), true) && !$this->request->is_ajax()
			&& !$this->request->is_set_post('submit');
	}

	/** Received parameters as they are. */
	private function get(): array
	{
		return $this->request->get_super_global(\phpbb\request\request_interface::GET);
	}

	/** phpBB page served (download/file.php or file name). */
	private function script(): string
	{
		$name = str_replace('\\', '/', (string) $this->request->server('SCRIPT_NAME'));

		if (str_ends_with($name, '/download/file.php'))
		{
			return 'download/file.php';
		}
		$name = basename($name);

		return in_array($name, url::scripts(), true) ? $name : '';
	}

	/** Board root in the URL (/forum, or empty at the root of a domain), from the page served. */
	private function base_path(): string
	{
		$name = str_replace('\\', '/', (string) $this->request->server('SCRIPT_NAME'));
		$script = '/' . $this->script();

		return str_ends_with($name, $script) ? substr($name, 0, -strlen($script)) : rtrim(dirname($name), '/');
	}

	private function board(): string
	{
		return $this->board ??= generate_board_url();
	}

	/** Readable URLs, unless the web server rules were found missing. */
	private function active(): bool
	{
		return empty($this->config[self::FALLBACK]);
	}

	/**
	 * Readable URL that reached the phpBB router (app.php) because the web server rules are missing: links go back to
	 * phpBB URLs until the rules are added, and this request is sent to the phpBB page (302).
	 */
	public function not_found($event): void
	{
		$exception = method_exists($event, 'getThrowable') ? $event->getThrowable() : $event->getException();

		if (!$exception instanceof NotFoundHttpException)
		{
			return;
		}
		$tail = rawurldecode(ltrim((string) $event->getRequest()->getPathInfo(), '/'));
		$query = $event->getRequest()->query->all();
		$target = $tail === '' ? null : url::parse($tail, $query);

		if ($target === null)
		{
			return;
		}
		$request = $event->getRequest();

		// Rules missing (extension updated without being enabled again, file restored...): added now, same URL again.
		// Rules already there but ignored by the server: phpBB URLs (no loop).
		if ((new \bryxfr\seourls\htaccess($this->root_path, $this->root_path . 'ext/bryxfr/seourls/'))->add() === \bryxfr\seourls\htaccess::WRITTEN)
		{
			$query_string = (string) $request->getQueryString();
			$event->setResponse(new RedirectResponse($this->board() . '/' . ltrim((string) $request->getPathInfo(), '/') . ($query_string !== '' ? '?' . $query_string : ''), 302));

			return;
		}
		$this->config->set(self::FALLBACK, 1);
		$params = http_build_query(array_merge(array_diff_key($query, array('logout' => 0)), $target['params']), '', '&', PHP_QUERY_RFC3986);
		$event->setResponse(new RedirectResponse($this->board() . '/' . $target['entry'] . ($params !== '' ? '?' . $params : ''), 302));
	}

	/** Readable path of the received URL, whatever the state of the extension, or null. */
	private function received(): ?string
	{
		$path = rawurldecode((string) parse_url($this->uri(), PHP_URL_PATH));
		$base = $this->base_path() . '/';
		$tail = str_starts_with($path, $base) ? substr($path, strlen($base)) : '';

		return $tail !== '' && url::parse($tail) !== null ? $tail : null;
	}

	/** Received URL, as sent by the browser (the web server rewrites it to the phpBB page). */
	private function uri(): string
	{
		return htmlspecialchars_decode((string) $this->request->server('REQUEST_URI', '/'), ENT_COMPAT);
	}

	/** Readable path received (t12-topic-title, login...), or null when a phpBB URL was requested. */
	private function tail(): ?string
	{
		if ($this->tail === null)
		{
			$this->tail = $this->received() ?? '';
		}

		return $this->tail === '' ? null : $this->tail;
	}
}
