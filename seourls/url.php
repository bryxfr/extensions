<?php
/**
 *
 * SEO URLs. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * URL table shared by links written by phpBB (append_sid) and received URLs, without side effects. The id is the
 * reference, the title is only informative: /f3-forum-name, /f3p25-forum-name, /t12-topic-title, /t12p20-topic-title,
 * /p45, /u5, /g7-group-name, then fixed words for other pages (/memberlist, /staff, /viewonline, /search, /login,
 * /register, /terms, /privacy, /profile, /privmsg, /post, /report, /modcp, /download, /contact).
 */
class url
{
	/** Fixed words: phpBB page and forced parameters. */
	public static function words(): array
	{
		return array(
			'memberlist'	=> array('memberlist.php', array()),
			'staff'			=> array('memberlist.php', array('mode' => 'team')),
			'contact'		=> array('memberlist.php', array('mode' => 'contactadmin')),
			'viewonline'	=> array('viewonline.php', array()),
			'search'		=> array('search.php', array()),
			'login'			=> array('ucp.php', array('mode' => 'login')),
			'register'		=> array('ucp.php', array('mode' => 'register')),
			'terms'			=> array('ucp.php', array('mode' => 'terms')),
			'privacy'		=> array('ucp.php', array('mode' => 'privacy')),
			'profile'		=> array('ucp.php', array()),
			'privmsg'		=> array('ucp.php', array('i' => 'pm')),
			'post'			=> array('posting.php', array()),
			'report'		=> array('report.php', array()),
			'modcp'			=> array('mcp.php', array()),
			'download'		=> array('download/file.php', array()),
		);
	}

	/**
	 * Profile links already built by get_username_string() (memberlist.php?mode=viewprofile&u=N, outside
	 * append_sid()) rewritten to uN; prefix and other parameters kept.
	 */
	public static function profile_links(string $html): string
	{
		return (string) preg_replace_callback('~memberlist\.php\?mode=viewprofile&(?:amp;)?u=([0-9]{1,10})(&(?:amp;)?)?~',
			static fn (array $match): string => 'u' . (int) $match[1] . (isset($match[2]) && $match[2] !== '' ? '?' : ''), $html);
	}

	/** phpBB pages whose links are rewritten. */
	public static function scripts(): array
	{
		return array('index.php', 'viewforum.php', 'viewtopic.php', 'memberlist.php', 'viewonline.php', 'search.php', 'ucp.php',
			'posting.php', 'report.php', 'mcp.php', 'download/file.php');
	}

	/**
	 * Title reduced for the URL: HTML entities decoded, accents removed, lower case, any other character replaced by a
	 * dash, 80 characters at most. Empty when the title has no latin letter or digit.
	 */
	public static function slug(string $title): string
	{
		$title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$title = strtr($title, array('ß' => 'ss', 'ẞ' => 'SS', 'æ' => 'ae', 'Æ' => 'AE', 'œ' => 'oe', 'Œ' => 'OE', 'ø' => 'o',
			'Ø' => 'O', 'đ' => 'd', 'Đ' => 'D', 'ł' => 'l', 'Ł' => 'L', 'þ' => 'th', 'Þ' => 'TH', 'ð' => 'd', 'Ð' => 'D', 'ı' => 'i'));

		if (class_exists('\Normalizer'))
		{
			$normalized = \Normalizer::normalize($title, \Normalizer::FORM_D);
			$title = is_string($normalized) ? (string) preg_replace('/\p{Mn}+/u', '', $normalized) : $title;
		}
		$slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-');

		if (strlen($slug) > 80)
		{
			$slug = rtrim(substr($slug, 0, 80), '-');
		}

		return $slug;
	}

	/** Id and slug: f3-forum-name, or f3 alone when the title gives nothing. */
	public static function named(string $prefix, string $title): string
	{
		$slug = self::slug($title);

		return $slug === '' ? $prefix : $prefix . '-' . $slug;
	}

	/**
	 * Link parameters ("a=1&amp;b=2" or array) as an ordered list of [name, value|null] pairs, values kept as they are
	 * (already encoded by the caller); null for a parameter without value ("logout").
	 */
	public static function params($params): array
	{
		$list = array();

		if (is_array($params))
		{
			foreach ($params as $key => $value)
			{
				$list[] = array((string) $key, $value === null ? null : (is_scalar($value) ? (string) $value : $value));
			}

			return $list;
		}

		foreach (explode('&', str_replace('&amp;', '&', (string) $params)) as $piece)
		{
			if ($piece === '')
			{
				continue;
			}
			$pair = explode('=', $piece, 2);
			$list[] = array($pair[0], $pair[1] ?? null);
		}

		return $list;
	}

	/** Value of a parameter in the list (the last one, like PHP), or null. */
	public static function param(array $params, string $name)
	{
		$found = null;

		foreach ($params as $pair)
		{
			if ($pair[0] === $name)
			{
				$found = $pair[1];
			}
		}

		return $found;
	}

	/** List without the named parameters. */
	public static function without(array $params, array $names): array
	{
		return array_values(array_filter($params, static fn (array $pair): bool => !in_array($pair[0], $names, true)));
	}

	/** Valid positive number (id or offset), or null. */
	public static function number($value): ?int
	{
		return is_string($value) && preg_match('/\A[0-9]{1,10}\z/', $value) && (int) $value <= 2147483647 ? (int) $value : null;
	}

	/**
	 * Readable URL of a phpBB link: array('path' => path without prefix, 'rest' => remaining parameters), or null to keep
	 * the phpBB URL. $names(type, id) gives the raw title of a forum, topic or group ('forum', 'topic', 'group'), or for a
	 * post array('topic' => id, 'start' => offset) when known ('post'), otherwise ''/null.
	 */
	public static function build(string $script, array $params, callable $names): ?array
	{
		$start = self::param($params, 'start');
		$offset = $start === null ? 0 : self::number($start);

		if ($offset === null)
		{
			return null;
		}
		$page = $offset > 0 ? 'p' . $offset : '';

		switch ($script)
		{
			case 'index.php':
				// Board index: the board root, without index.php.
				return array('path' => '', 'rest' => $params);

			case 'viewforum.php':
				$forum = self::number(self::param($params, 'f'));

				return $forum === null || $forum === 0 ? null : array('path' => self::named('f' . $forum . $page, (string) $names('forum', $forum)),
					'rest' => self::without($params, array('f', 'start')));

			case 'viewtopic.php':
				$post = self::param($params, 'p');

				if ($post !== null)
				{
					$post = self::number($post);

					if ($post === null || $post === 0)
					{
						return null;
					}
					$known = $names('post', $post);
					$rest = self::without($params, array('f', 't', 'p', 'start'));

					if (is_array($known) && isset($known['topic']))
					{
						$known_page = (int) ($known['start'] ?? 0) > 0 ? 'p' . (int) $known['start'] : '';

						return array('path' => self::named('t' . (int) $known['topic'] . $known_page, (string) $names('topic', (int) $known['topic'])), 'rest' => $rest);
					}

					return array('path' => 'p' . $post, 'rest' => $rest);
				}
				$topic = self::number(self::param($params, 't'));

				return $topic === null || $topic === 0 ? null : array('path' => self::named('t' . $topic . $page, (string) $names('topic', $topic)),
					'rest' => self::without($params, array('f', 't', 'start')));

			case 'memberlist.php':
				$mode = (string) (self::param($params, 'mode') ?? '');

				if ($mode === 'viewprofile')
				{
					$user = self::number(self::param($params, 'u'));

					return $user === null || $user === 0 || $start !== null ? null : array('path' => 'u' . $user,
						'rest' => self::without($params, array('mode', 'u')));
				}

				if ($mode === 'group')
				{
					$group = self::number(self::param($params, 'g'));

					return $group === null || $group === 0 ? null : array('path' => self::named('g' . $group . $page, (string) $names('group', $group)),
						'rest' => self::without($params, array('mode', 'g', 'start')));
				}

				if ($mode === 'team' || $mode === 'contactadmin')
				{
					return array('path' => $mode === 'team' ? 'staff' : 'contact', 'rest' => self::without($params, array('mode')));
				}

				return array('path' => 'memberlist', 'rest' => $mode === '' ? self::without($params, array('mode')) : $params);

			case 'ucp.php':
				$module = (string) (self::param($params, 'i') ?? '');
				$mode = (string) (self::param($params, 'mode') ?? '');

				if ($module === 'pm' || $module === 'ucp_pm')
				{
					return array('path' => 'privmsg', 'rest' => self::without($params, array('i')));
				}

				if ($module === '')
				{
					$rest = self::without($params, array('i', 'mode'));

					if ($mode === 'logout')
					{
						return array('path' => 'login', 'rest' => array_merge(array(array('logout', null)), $rest));
					}

					if (in_array($mode, array('login', 'register', 'terms', 'privacy'), true))
					{
						return array('path' => $mode, 'rest' => $rest);
					}
				}

				return array('path' => 'profile', 'rest' => $params);

			case 'download/file.php':
				return self::param($params, 'avatar') !== null ? null : array('path' => 'download', 'rest' => $params);

			case 'viewonline.php':
				return array('path' => 'viewonline', 'rest' => $params);

			case 'search.php':
				return array('path' => 'search', 'rest' => $params);

			case 'posting.php':
				return array('path' => 'post', 'rest' => $params);

			case 'report.php':
				return array('path' => 'report', 'rest' => $params);

			case 'mcp.php':
				return array('path' => 'modcp', 'rest' => $params);
		}

		return null;
	}

	/**
	 * Received URL (path after the board root): array('entry' => phpBB page, 'params' => forced parameters), or null
	 * when it is not a readable URL. $query: received parameters (only "logout" matters, /login?logout).
	 */
	public static function parse(string $tail, array $query = array()): ?array
	{
		if (preg_match('~\A([ftg])([0-9]{1,10})(?:p([0-9]{1,10}))?(?:-[^/]*)?/?\z~iD', $tail, $match))
		{
			$id = (string) (int) $match[2];
			$params = array('viewforum.php' => array('f' => $id), 'viewtopic.php' => array('t' => $id),
				'memberlist.php' => array('mode' => 'group', 'g' => $id));
			$entry = array('f' => 'viewforum.php', 't' => 'viewtopic.php', 'g' => 'memberlist.php')[strtolower($match[1])];
			$params = $params[$entry];

			if (isset($match[3]) && $match[3] !== '')
			{
				$params['start'] = (string) (int) $match[3];
			}

			return array('entry' => $entry, 'params' => $params);
		}

		if (preg_match('~\Au([0-9]{1,10})(?:-[^/]*)?/?\z~iD', $tail, $match))
		{
			return array('entry' => 'memberlist.php', 'params' => array('mode' => 'viewprofile', 'u' => (string) (int) $match[1]));
		}

		if (preg_match('~\Ap([0-9]{1,10})/?\z~iD', $tail, $match))
		{
			return array('entry' => 'viewtopic.php', 'params' => array('p' => (string) (int) $match[1]));
		}
		$words = self::words();

		if (!preg_match('~\A([a-z]+)/?\z~iD', $tail, $match) || !isset($words[strtolower($match[1])]))
		{
			return null;
		}
		$word = $words[strtolower($match[1])];

		if (strtolower($match[1]) === 'login' && array_key_exists('logout', $query))
		{
			$word[1]['mode'] = 'logout';
		}

		return array('entry' => $word[0], 'params' => $word[1]);
	}

	/** Parameter list back to a query string, separated by & or &amp;. */
	public static function query(array $params, bool $is_amp): string
	{
		$pieces = array();

		foreach ($params as $pair)
		{
			if (is_array($pair[1]))
			{
				$pieces[] = http_build_query(array($pair[0] => $pair[1]), '', '&');
				continue;
			}
			$pieces[] = $pair[1] === null ? $pair[0] : $pair[0] . '=' . $pair[1];
		}

		return implode($is_amp ? '&amp;' : '&', $pieces);
	}

	/**
	 * phpBB link split: array('prefix' => relative root (./, ../), board URL or its path, 'script' => page, 'params' =>
	 * list, 'anchor' => #...), or null when it is not a rewritten page of this board. $board: board URL
	 * (generate_board_url()), the only absolute URL accepted, also with its path only.
	 */
	public static function split(string $url, $params, string $board): ?array
	{
		$anchor = '';

		if (strpos($url, '#') !== false)
		{
			[$url, $anchor] = explode('#', $url, 2);
			$anchor = '#' . $anchor;
		}
		$query = '';

		if (strpos($url, '?') !== false)
		{
			[$url, $query] = explode('?', $url, 2);
		}

		if (!is_array($params) && is_string($params) && strpos($params, '#') !== false)
		{
			[$params, $extra] = explode('#', $params, 2);
			$anchor = '#' . $extra;
		}
		$scripts = implode('|', array_map(static fn (string $script): string => preg_quote($script, '~'), self::scripts()));

		$bases = array();

		if ($board !== '')
		{
			$bases[] = preg_quote(rtrim($board, '/') . '/', '~');
			$bases[] = preg_quote(rtrim((string) parse_url($board, PHP_URL_PATH), '/') . '/', '~');
		}

		if (!preg_match('~\A((?:\.{1,2}/)*)(' . $scripts . ')\z~D', $url, $match)
			&& (!$bases || !preg_match('~\A(' . implode('|', $bases) . ')(' . $scripts . ')\z~D', $url, $match)))
		{
			return null;
		}
		$list = self::params($query);

		if ($params !== false && $params !== null)
		{
			$list = array_merge($list, self::params($params));
		}

		return array('prefix' => $match[1], 'script' => $match[2], 'params' => $list, 'anchor' => $anchor);
	}
}
