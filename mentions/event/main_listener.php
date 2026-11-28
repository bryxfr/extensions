<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 * Based on phpBB mentions by paul999.
 *
 * @copyright (c) 2016, paul999, https://www.phpbbextensions.io
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\mentions\event;

/**
 * @ignore
 */
use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\controller\helper;
use phpbb\db\driver\driver_interface;
use phpbb\notification\manager;
use phpbb\template\template;
use phpbb\user;
use bryxfr\mentions\controller\main;
use bryxfr\mentions\rate_limiter;
use bryxfr\mentions\text;
use bryxfr\mentions\users;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Mentions: "@Username" typed or picked from the list becomes [mention=ID]@Username[/mention] on submit; rendered as
 * a profile link with the current username and colour; notification on the board or by email according to the
 * member's preferences, also for a mention added when editing a post.
 *
 * Abuse protection: "can mention" permission, members notified at most per post and per hour by the same author,
 * members who cannot read the forum or who have the author as a foe never notified, quoted mentions not notified.
 * No cost on other pages: no language, variable or stylesheet.
 */
class main_listener implements EventSubscriberInterface
{
	/** Notification type of the extension. */
	const NOTIFICATION = 'bryxfr.mentions.notification.type.mention';

	/** Members notified at most per post (setting, default, bound). */
	const MAX_PER_POST = 'bryxfr_mentions_max_per_post';
	const DEFAULT_PER_POST = 10;
	const LIMIT_PER_POST = 50;

	/** Members notified at most per hour by the same author (setting, default, bound). */
	const MAX_PER_HOUR = 'bryxfr_mentions_max_per_hour';
	const DEFAULT_PER_HOUR = 30;
	const LIMIT_PER_HOUR = 1000;

	/** @var helper */
	protected $helper;

	/** @var template */
	protected $template;

	/** @var driver_interface */
	private $db;

	/** @var manager */
	private $notification_manager;

	/** @var user */
	private $user;

	/** @var auth */
	private $auth;

	/** @var config */
	private $config;

	/** @var string */
	private $php_ext;

	/** @var \phpbb\cache\driver\driver_interface|null */
	private $cache;

	/** @var users|null Mentioned members service (own instance if not given). */
	private $users = null;

	/** @var \phpbb\path_helper|null */
	private $path_helper;

	/**
	 * Members to notify for the post being submitted, null before any parsing.
	 *
	 * @var array|null
	 */
	private $mention_data = null;

	/**
	 * @param helper $helper
	 * @param template $template
	 * @param driver_interface $db
	 * @param manager $notification_manager
	 * @param user $user
	 * @param auth $auth
	 * @param config $config
	 * @param string $php_ext
	 * @param \phpbb\cache\driver\driver_interface|null $cache Notification rate per author
	 * @param users|null $users Mentioned members at render time
	 * @param \phpbb\path_helper|null $path_helper Web path of the editor assets
	 */
	public function __construct(helper $helper, template $template, driver_interface $db, manager $notification_manager, user $user, auth $auth, config $config, $php_ext, $cache = null, $users = null, $path_helper = null)
	{
		$this->helper = $helper;
		$this->template = $template;
		$this->db = $db;
		$this->notification_manager = $notification_manager;
		$this->user = $user;
		$this->auth = $auth;
		$this->config = $config;
		$this->php_ext = $php_ext;
		$this->cache = is_object($cache) ? $cache : null;
		$this->users = $users instanceof users ? $users : null;
		$this->path_helper = $path_helper;
	}

	static public function getSubscribedEvents()
	{
		return [
			'core.submit_post_end'							=> 'submit_post',
			'core.modify_submit_post_data'					=> 'modify_submit_post',
			'core.approve_posts_after'						=> 'handle_post_approval',
			'core.approve_topics_after'						=> 'handle_topic_approval',
			'core.permissions'								=> 'add_permission',
			'core.posting_modify_template_vars'				=> 'posting',
			'core.viewtopic_modify_quick_reply_template_vars'	=> 'quick_reply',
			'core.viewtopic_post_rowset_data'				=> 'prefetch',
			'core.search_modify_rowset'						=> 'prefetch_rowset',
			'core.topic_review_modify_post_list'			=> 'prefetch_rowset',
			'core.text_formatter_s9e_parse_after'			=> 'parse_after',
			'core.text_formatter_s9e_configure_after'		=> 'configure_bbcode',
			'core.text_formatter_s9e_render_after'			=> 'render_after',
			'core.decode_message_after'						=> 'decode_after',
			'core.markread_before'							=> 'mark_read',
			'core.acp_board_config_edit_add'				=> 'acp_board_settings',
		];
	}

	/**
	 * Mention BBCode: [mention=ID]@Username[/mention]. Temporary rendering completed by render_after (link, current
	 * username and colour).
	 */
	public function configure_bbcode($event)
	{
		$configurator = $event['configurator'];
		$configurator->BBCodes->addCustom(
			'[mention={NUMBER}]{TEXT}[/mention]',
			'<span class="mention" data-mention="{@mention}">{TEXT}</span>'
		);
		$configurator->tags['MENTION']->nestingLimit = 1;
	}

	public function add_permission($event)
	{
		$permissions = $event['permissions'];
		$permissions['u_bryxfr_mention'] = array('lang' => 'ACL_U_BRYXFR_MENTION', 'cat' => 'misc');
		$event['permissions'] = $permissions;
	}

	/** Mentioned members at render time (usernames and colours read once per page). */
	private function users(): users
	{
		return $this->users ??= new users($this->db);
	}

	/**
	 * Mention editor (suggestion URL with its hash, minimum length, list texts): only where it is used, with the
	 * extension language.
	 */
	private function assign_editor_vars()
	{
		if (!$this->auth->acl_get('u_bryxfr_mention'))
		{
			return;
		}
		$this->user->add_lang_ext('bryxfr/mentions', 'common');
		$root = $this->path_helper ? $this->path_helper->get_web_root_path() : './';
		$this->template->assign_vars([
			'MIN_MENTION_LENGTH'	=> max(1, (int) $this->config['bryxfr_mentions_minlength']),
			'MENTIONS_ASSETS_PATH'	=> $root . 'ext/bryxfr/mentions/styles/all/theme/',
			'U_AJAX_MENTION_URL'	=> $this->helper->route('bryxfr_mentions_controller', ['hash' => generate_link_hash(main::LINK_HASH)], false),
		]);
	}

	/** Quick reply shown (viewtopic.php fires this event only in that case). */
	public function quick_reply($event)
	{
		$this->assign_editor_vars();
	}

	/** Posting page shown. */
	public function posting($event)
	{
		$this->assign_editor_vars();
	}

	/**
	 * Posts of a topic: mentioned members gathered before the first render (a single query for the page).
	 *
	 * @param \phpbb\event\data $event
	 */
	public function prefetch($event)
	{
		$this->users()->prefetch_text((string) ($event['rowset_data']['post_text'] ?? ''));
	}

	/**
	 * Search results (posts mode) and topic review of the posting page: mentioned members of all posts gathered
	 * before the first render (a single query for the page).
	 *
	 * @param \phpbb\event\data $event
	 */
	public function prefetch_rowset($event)
	{
		foreach ((array) $event['rowset'] as $row)
		{
			$this->users()->prefetch_text((string) ($row['post_text'] ?? ''));
		}
	}

	/**
	 * Rendering: profile link, current username and colour of the mentioned member.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function render_after($event)
	{
		$html = (string) $event['html'];

		if (strpos($html, 'data-mention="') === false)
		{
			return;
		}
		$event['html'] = $this->users()->render($html, static function (int $id, string $name, string $colour): string
		{
			return (string) get_username_string('profile', $id, $name, $colour);
		});
	}

	/**
	 * Text to edit or quote: "@Username" instead of the BBCode, as it was typed.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function decode_after($event)
	{
		$event['message_text'] = text::strip((string) $event['message_text']);
	}

	/**
	 * Parsing a text: real username in mentions already in BBCode form, then, on the posting page and with the
	 * permission to mention, conversion of "@Username".
	 *
	 * @param \phpbb\event\data $event
	 */
	public function parse_after($event)
	{
		$xml = (string) $event['xml'];

		if (strpos($xml, '<MENTION ') !== false)
		{
			$xml = $this->real_names($xml);
		}

		if (strpos($xml, '@') !== false && $this->can_mention())
		{
			$xml = $this->convert($xml);
		}
		$event['xml'] = $xml;
	}

	/** "@Username" conversion allowed: posting page, registered member with the permission to mention. */
	private function can_mention(): bool
	{
		return ($this->user->page['page_name'] ?? '') === 'posting.' . $this->php_ext && !empty($this->user->data['is_registered'])
			&& $this->auth->acl_get('u_bryxfr_mention');
	}

	/** Recognised "@Username" (one query per parsed text containing an "@"), up to the per-post limit. */
	private function convert(string $xml): string
	{
		$candidates = text::candidates($xml, min(100, max(20, (int) $this->config['max_name_chars'])));

		if (!$candidates)
		{
			return $xml;
		}
		$clean = [];

		foreach ($candidates as $candidate)
		{
			$clean[$candidate] = utf8_clean_string(utf8_htmlspecialchars($candidate));
		}
		$sql = 'SELECT user_id, username, username_clean
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('username_clean', array_values(array_unique($clean))) . '
				AND ' . $this->db->sql_in_set('user_type', [USER_NORMAL, USER_FOUNDER]);
		$result = $this->db->sql_query($sql);
		$found = [];

		while ($row = $this->db->sql_fetchrow($result))
		{
			$found[(string) $row['username_clean']] = [(int) $row['user_id'], htmlspecialchars_decode((string) $row['username'], ENT_COMPAT)];
		}
		$this->db->sql_freeresult($result);
		$members = [];

		foreach ($clean as $candidate => $key)
		{
			if (isset($found[$key]))
			{
				$members[$candidate] = $found[$key];
			}
		}

		return text::convert($xml, $members, $this->max_per_post());
	}

	/** Mentions in BBCode form (typed or reused): text replaced by the real username, unknown member unchanged. */
	private function real_names(string $xml): string
	{
		if (!preg_match_all('/<MENTION mention="([0-9]+)"><s>/', $xml, $matches))
		{
			return $xml;
		}
		$ids = array_slice(array_values(array_unique(array_map('intval', $matches[1]))), 0, text::MAX_CANDIDATES);
		$names = [];

		foreach ($this->users()->get($ids) as $id => $member)
		{
			$names[$id] = $member[0];
		}

		return self::replace_names($xml, $names);
	}

	/**
	 * Text of BBCode mentions in a parsed text replaced by "@" and the given usernames (id => username as stored by
	 * phpBB, already HTML-escaped, so valid in the XML).
	 */
	public static function replace_names(string $xml, array $names): string
	{
		return (string) preg_replace_callback('#(<MENTION mention="([0-9]+)"><s>[^<]*</s>)((?:(?!<MENTION\b|</MENTION>).)*?)(<e>[^<]*</e></MENTION>)#s',
			static function (array $match) use ($names): string
			{
				$name = $names[(int) $match[2]] ?? null;

				return $name === null ? $match[0] : $match[1] . '@' . $name . $match[4];
			}, $xml);
	}

	/** Members notified at most per post (bounded setting). */
	private function max_per_post(): int
	{
		$value = (int) ($this->config[self::MAX_PER_POST] ?? self::DEFAULT_PER_POST);

		return max(1, min(self::LIMIT_PER_POST, $value ?: self::DEFAULT_PER_POST));
	}

	/** Members notified at most per hour by the same author (bounded setting). */
	private function max_per_hour(): int
	{
		$value = (int) ($this->config[self::MAX_PER_HOUR] ?? self::DEFAULT_PER_HOUR);

		return max(1, min(self::LIMIT_PER_HOUR, $value ?: self::DEFAULT_PER_HOUR));
	}

	/**
	 * Mention notifications marked read with topics, forums or the whole board.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function mark_read($event)
	{
		switch ($event['mode'])
		{
			case 'all':
				$this->notification_manager->mark_notifications([self::NOTIFICATION], false, $this->user->data['user_id'], $event['post_time']);
			break;

			case 'topics':
				$this->mark_forum_read($event['forum_id'], $event['post_time']);
			break;

			case 'topic':
				$this->notification_manager->mark_notifications_by_parent([self::NOTIFICATION], $event['topic_id'], $this->user->data['user_id'], $event['post_time']);
			break;
		}
	}

	/**
	 * Forums marked read: only the topics of these forums where the member has an unread mention (indexed query on
	 * their notifications), instead of all topics of the forums.
	 *
	 * @param int|array $forum_id
	 * @param int $post_time
	 */
	private function mark_forum_read($forum_id, $post_time)
	{
		$user_id = (int) $this->user->data['user_id'];
		$forum_ids = array_values(array_unique(array_map('intval', (array) $forum_id)));

		if ($user_id === ANONYMOUS || !$forum_ids)
		{
			return;
		}
		$sql = 'SELECT DISTINCT n.item_parent_id
			FROM ' . NOTIFICATIONS_TABLE . ' n, ' . TOPICS_TABLE . ' t
			WHERE n.user_id = ' . $user_id . '
				AND n.notification_read = 0
				AND n.notification_type_id = ' . (int) $this->notification_manager->get_notification_type_id(self::NOTIFICATION) . '
				AND t.topic_id = n.item_parent_id
				AND ' . $this->db->sql_in_set('t.forum_id', $forum_ids);
		$result = $this->db->sql_query($sql);
		$topic_ids = [];

		while ($row = $this->db->sql_fetchrow($result))
		{
			$topic_ids[] = (int) $row['item_parent_id'];
		}
		$this->db->sql_freeresult($result);

		if ($topic_ids)
		{
			$this->notification_manager->mark_notifications_by_parent([self::NOTIFICATION], $topic_ids, $user_id, $post_time);
		}
	}

	/**
	 * Mention settings in ACP > General > Post settings.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function acp_board_settings($event)
	{
		if ($event['mode'] !== 'post')
		{
			return;
		}
		$this->user->add_lang('acp_common', false, false, 'bryxfr/mentions');
		$display_vars = $event['display_vars'];
		$settings = [
			'bryxfr_mentions_minlength' => [
				'lang'		=> 'MENTION_LENGTH',
				'validate'	=> 'int:1:' . main::MAX_QUERY,
				'type'		=> 'number:1:' . main::MAX_QUERY,
				'explain'	=> true,
			],
			'bryxfr_mentions_maxresults' => [
				'lang'		=> 'MENTION_MAX_RESULTS',
				'validate'	=> 'int:1:' . main::MAX_RESULTS,
				'type'		=> 'number:1:' . main::MAX_RESULTS,
				'explain'	=> true,
			],
			self::MAX_PER_POST => [
				'lang'		=> 'MENTION_MAX_PER_POST',
				'validate'	=> 'int:1:' . self::LIMIT_PER_POST,
				'type'		=> 'number:1:' . self::LIMIT_PER_POST,
				'explain'	=> true,
			],
			self::MAX_PER_HOUR => [
				'lang'		=> 'MENTION_MAX_PER_HOUR',
				'validate'	=> 'int:1:' . self::LIMIT_PER_HOUR,
				'type'		=> 'number:1:' . self::LIMIT_PER_HOUR,
				'explain'	=> true,
			],
		];

		// Settings never saved: show default values.
		foreach ([self::MAX_PER_POST => self::DEFAULT_PER_POST, self::MAX_PER_HOUR => self::DEFAULT_PER_HOUR] as $name => $default)
		{
			if (!isset($this->config[$name]))
			{
				$this->config[$name] = $default;
			}
		}
		$display_vars['vars'] = phpbb_insert_config_array($display_vars['vars'], $settings, array('after' => 'allow_quick_reply'));
		$event['display_vars'] = $display_vars;
	}

	/**
	 * New topic, reply, quote or edit: mentioned members kept before submit (when editing, only those not mentioned
	 * yet), notified once the post is saved and approved.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function modify_submit_post($event)
	{
		$this->mention_data = null;

		if (!in_array($event['mode'], ['post', 'reply', 'quote', 'edit'], true) || !$this->auth->acl_get('u_bryxfr_mention'))
		{
			return;
		}
		$message = (string) $event['data']['message'];

		if (strpos($message, '<MENTION ') === false)
		{
			return;
		}
		$already = [];

		if ($event['mode'] === 'edit' && !empty($event['data']['post_id']))
		{
			$result = $this->db->sql_query('SELECT post_text FROM ' . POSTS_TABLE . ' WHERE post_id = ' . (int) $event['data']['post_id']);
			$already = text::ids((string) $this->db->sql_fetchfield('post_text'));
			$this->db->sql_freeresult($result);
		}
		$this->mention_data = $this->mentioned_users($message, (int) $event['data']['forum_id'], (int) $this->user->data['user_id'], $already);
	}

	/** Post saved: notify mentioned members if it is visible (otherwise on approval). */
	public function submit_post($event)
	{
		$user_ids = $this->mention_data;
		$this->mention_data = null;

		if ($user_ids && $event['post_visibility'] == ITEM_APPROVED)
		{
			$data = $event['data'];
			$this->send_notification($this->within_hourly_limit((int) $this->user->data['user_id'], $user_ids), [
				'post_id'		=> $data['post_id'],
				'topic_id'		=> $data['topic_id'],
				'topic_title'	=> $data['topic_title'],
				'username'		=> $this->user->data['username'],
				'user_id'		=> $this->user->data['user_id'],
			]);
		}
	}

	/**
	 * Approved posts: notify mentioned members, with the author's permissions.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function handle_post_approval($event)
	{
		if ($event['action'] != 'approve' || empty($event['post_info']))
		{
			return;
		}
		$this->notify_approved(array_keys($event['post_info']));
	}

	/**
	 * Approved topics (mcp_queue does not fire core.approve_posts_after then): notify members mentioned in their
	 * first post.
	 *
	 * @param \phpbb\event\data $event
	 */
	public function handle_topic_approval($event)
	{
		if ($event['action'] != 'approve' || empty($event['first_post_ids']))
		{
			return;
		}
		$this->notify_approved(array_values($event['first_post_ids']));
	}

	/** Notifies mentions of approved posts, with their author's permissions. */
	private function notify_approved(array $post_ids)
	{
		$post_ids = array_values(array_filter(array_unique(array_map('intval', $post_ids))));

		if (!$post_ids)
		{
			return;
		}
		$sql = 'SELECT p.poster_id, p.post_text, p.post_id, t.topic_id, t.forum_id, t.topic_title
			FROM ' . POSTS_TABLE . ' p, ' . TOPICS_TABLE . ' t
			WHERE t.topic_id = p.topic_id
				AND ' . $this->db->sql_in_set('p.post_id', $post_ids);
		$result = $this->db->sql_query($sql);
		$posts = [];
		$posters = [];

		while ($row = $this->db->sql_fetchrow($result))
		{
			// Only posts containing a mention.
			if (strpos($row['post_text'], '<MENTION ') !== false)
			{
				$posts[] = $row;
				$posters[(int) $row['poster_id']] = (int) $row['poster_id'];
			}
		}
		$this->db->sql_freeresult($result);

		if (!$posts)
		{
			return;
		}
		$sql = 'SELECT username, user_id, user_permissions, user_type
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('user_id', array_values($posters));
		$result = $this->db->sql_query($sql);
		$authors = [];

		while ($row = $this->db->sql_fetchrow($result))
		{
			$author_auth = new auth();
			$author_auth->acl($row);
			$authors[(int) $row['user_id']] = ['username' => $row['username'], 'auth' => $author_auth];
		}
		$this->db->sql_freeresult($result);

		foreach ($posts as $row)
		{
			$author = $authors[(int) $row['poster_id']] ?? null;

			if ($author === null || !$author['auth']->acl_get('u_bryxfr_mention'))
			{
				continue;
			}
			$user_ids = $this->mentioned_users($row['post_text'], (int) $row['forum_id'], (int) $row['poster_id']);
			$user_ids = $this->within_hourly_limit((int) $row['poster_id'], $user_ids);

			if ($user_ids)
			{
				$this->send_notification($user_ids, [
					'post_id'		=> $row['post_id'],
					'topic_id'		=> $row['topic_id'],
					'topic_title'	=> $row['topic_title'],
					'username'		=> $author['username'],
					'user_id'		=> $row['poster_id'],
				]);
			}
		}
	}

	/**
	 * Members to notify for a parsed post: mentioned outside quotes, neither the author nor those already mentioned
	 * ($already, edit), up to the per-post limit; active accounts who can read the forum (permissions read in one
	 * grouped query) and who do not have the author as a foe.
	 *
	 * @return int[]
	 */
	private function mentioned_users(string $message, int $forum_id, int $author_id, array $already = []): array
	{
		$user_ids = array_values(array_diff(text::ids($message), $already, [$author_id]));
		$user_ids = array_slice($user_ids, 0, $this->max_per_post());

		if (!$user_ids)
		{
			return [];
		}
		$sql = 'SELECT u.user_id
			FROM ' . USERS_TABLE . ' u
			LEFT JOIN ' . ZEBRA_TABLE . ' z
				ON (z.user_id = u.user_id AND z.zebra_id = ' . $author_id . ' AND z.foe = 1)
			WHERE ' . $this->db->sql_in_set('u.user_id', $user_ids) . '
				AND ' . $this->db->sql_in_set('u.user_type', [USER_NORMAL, USER_FOUNDER]) . '
				AND z.user_id IS NULL';
		$result = $this->db->sql_query($sql);
		$candidates = [];

		while ($row = $this->db->sql_fetchrow($result))
		{
			$candidates[] = (int) $row['user_id'];
		}
		$this->db->sql_freeresult($result);

		if (!$candidates)
		{
			return [];
		}
		// Mention only if the member can read the forum: permissions of all candidates at once.
		$readers = $this->auth->acl_get_list($candidates, 'f_read', $forum_id);

		return array_values(array_intersect($candidates, array_map('intval', $readers[$forum_id]['f_read'] ?? [])));
	}

	/** Hourly limit of an author: notified members kept within what remains for the current hour. */
	private function within_hourly_limit(int $author_id, array $user_ids): array
	{
		if (!$user_ids)
		{
			return [];
		}
		$limiter = new rate_limiter($this->cache, $this->max_per_hour(), 3600, 'notified');

		return array_slice($user_ids, 0, $limiter->take($author_id, count($user_ids)));
	}

	/** Notifies the members mentioned in a post. */
	private function send_notification(array $user_ids, array $data)
	{
		if (!$user_ids)
		{
			return;
		}
		$this->notification_manager->add_notifications(self::NOTIFICATION, [
			'user_ids'			=> $user_ids,
			'notification_id'	=> $data['post_id'],
			'username'			=> $data['username'],
			'poster_id'			=> $data['user_id'],
			'post_id'			=> $data['post_id'],
			'topic_id'			=> $data['topic_id'],
			'topic_title'		=> $data['topic_title'],
		],
		[
			'user_ids'	=> $user_ids,
		]);
	}
}
