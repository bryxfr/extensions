<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

declare(strict_types=1);

namespace bryxfr\mentions;

/**
 * Mentioned members at render time: current username and colour (a username change applies without rewriting
 * posts), read once per page. The ids of all displayed posts are gathered before the first render (topic, search
 * results, topic review), for a single query. Listener service (bryxfr.mentions.users).
 */
class users
{
	/** @var \phpbb\db\driver\driver_interface */
	private $db;

	/** @var array<int, array{0: string, 1: string}|false> Id => (username, colour), false: deleted member. */
	private array $known = array();

	/** @var array<int, int> Ids to read with the next query. */
	private array $pending = array();

	public function __construct($db)
	{
		$this->db = $db;
	}

	/** Ids to read with the next render (posts of a topic, before display). */
	public function prefetch(array $ids): void
	{
		foreach ($ids as $id)
		{
			$id = (int) $id;

			if ($id > 0 && !isset($this->known[$id]))
			{
				$this->pending[$id] = $id;
			}
		}
	}

	/** Members mentioned in a stored text (phpBB XML), to read with the next render. */
	public function prefetch_text(string $text): void
	{
		if (strpos($text, '<MENTION ') !== false && preg_match_all('/<MENTION mention="([0-9]+)"/', $text, $matches))
		{
			$this->prefetch($matches[1]);
		}
	}

	/**
	 * Username and colour of the requested members (deleted ones are left out).
	 *
	 * @return array<int, array{0: string, 1: string}>
	 */
	public function get(array $ids): array
	{
		$this->prefetch($ids);

		if ($this->pending)
		{
			$ids_to_read = array_values($this->pending);
			$this->pending = array();

			foreach ($ids_to_read as $id)
			{
				$this->known[$id] = false;
			}
			$result = $this->db->sql_query('SELECT user_id, username, user_colour
				FROM ' . USERS_TABLE . '
				WHERE ' . $this->db->sql_in_set('user_id', $ids_to_read));

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->known[(int) $row['user_id']] = array((string) $row['username'], (string) $row['user_colour']);
			}
			$this->db->sql_freeresult($result);
		}
		$found = array();

		foreach ($ids as $id)
		{
			if (!empty($this->known[(int) $id]))
			{
				$found[(int) $id] = $this->known[(int) $id];
			}
		}

		return $found;
	}

	/**
	 * Final rendering of mentions (formatter tag <span class="mention" data-mention="ID">): profile link, current
	 * username and colour; deleted member: stored text, no link. $profile: function (id, username, colour) => profile
	 * URL, empty if the profile is not visible.
	 */
	public function render(string $html, callable $profile): string
	{
		if (strpos($html, 'data-mention="') === false || !preg_match_all('#<span class="mention" data-mention="([0-9]+)">#', $html, $matches))
		{
			return $html;
		}
		$members = $this->get(array_unique(array_map('intval', $matches[1])));

		return self::replace($html, $members, $profile);
	}

	/** Replaces rendered mentions (no database, see render). */
	public static function replace(string $html, array $members, callable $profile): string
	{
		return (string) preg_replace_callback('#<span class="mention" data-mention="([0-9]+)">(.*?)</span>#s', static function (array $match) use ($members, $profile): string
		{
			$member = $members[(int) $match[1]] ?? null;

			if ($member === null)
			{
				return '<span class="mention" style="font-weight:bold">' . $match[2] . '</span>';
			}
			list($name, $colour) = $member;
			$style = 'font-weight:bold' . (preg_match('/\A[0-9a-f]{3}(?:[0-9a-f]{3})?\z/i', $colour) ? ';color:#' . $colour : '');
			$class = 'mention' . ($colour !== '' ? ' username-coloured' : '');
			$url = (string) $profile((int) $match[1], $name, $colour);

			if ($url === '')
			{
				return '<span class="' . $class . '" style="' . $style . '">@' . $name . '</span>';
			}

			return '<a href="' . $url . '" class="' . $class . '" style="' . $style . '">@' . $name . '</a>';
		}, $html);
	}
}
