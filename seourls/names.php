<?php
/**
 *
 * SEO URLs. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

/**
 * Titles used in readable URLs during the request: forums and groups read at once, topics given by the lists (forum,
 * search, topic) or read one by one (50 at most, then id only, redirected to the title later), posts of the topic page
 * (topic and offset). A forum name or topic title is only given to a reader allowed to see it (f_list, f_read).
 */
namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

class names
{
	/** Topics read one by one, at most, per request. */
	const TOPIC_LOOKUPS = 50;

	/** @var array|null forum_id => name */
	private $forums;

	/** @var array|null group_id => array(name, type) */
	private $groups;

	/** @var array topic_id => title */
	private $topics = array();

	/** @var array post_id => array('topic' => id, 'start' => offset) */
	private $posts = array();

	/** @var array topic_id => forum_id of topics read one by one */
	private $topic_forums = array();

	/** @var int */
	private $lookups = 0;

	public function __construct(private readonly \phpbb\db\driver\driver_interface $db, private readonly \phpbb\auth\auth $auth)
	{
	}

	/** Raw title of a forum, topic or group, topic and offset of a post; '' or null when unknown. */
	public function get(string $type, int $id)
	{
		switch ($type)
		{
			case 'forum':
				return $this->auth->acl_get('f_list', $id) ? ($this->forums()[$id] ?? '') : '';

			case 'group':
				return $this->groups()[$id][0] ?? '';

			case 'topic':
				return $this->topic($id);

			case 'post':
				return $this->posts[$id] ?? null;
		}

		return '';
	}

	/** Existing group visible to everyone (hidden groups keep the requested URL). */
	public function group_public(int $id): bool
	{
		$group = $this->groups()[$id] ?? null;

		return $group !== null && (int) $group[1] !== GROUP_HIDDEN;
	}

	/** Topics of a list (topic_id, topic_title, topic_moved_id). */
	public function register_topics(array $rows): void
	{
		foreach ($rows as $row)
		{
			if (!is_array($row) || !isset($row['topic_id'], $row['topic_title']))
			{
				continue;
			}
			$this->topics[(int) $row['topic_id']] = (string) $row['topic_title'];

			if (!empty($row['topic_moved_id']))
			{
				$this->topics[(int) $row['topic_moved_id']] = (string) $row['topic_title'];
			}
		}
	}

	/** Posts of a topic page. */
	public function register_posts(array $post_ids, int $topic_id, int $start): void
	{
		foreach ($post_ids as $post_id)
		{
			$this->posts[(int) $post_id] = array('topic' => $topic_id, 'start' => $start);
		}
	}

	private function topic(int $id): string
	{
		if (!array_key_exists($id, $this->topics))
		{
			if ($this->lookups >= self::TOPIC_LOOKUPS)
			{
				return '';
			}
			$this->lookups++;
			$result = $this->db->sql_query('SELECT topic_title, forum_id
				FROM ' . TOPICS_TABLE . '
				WHERE topic_id = ' . $id);
			$row = $this->db->sql_fetchrow($result);
			$this->db->sql_freeresult($result);
			$this->topics[$id] = $row === false ? '' : (string) $row['topic_title'];
			$this->topic_forums[$id] = $row === false ? 0 : (int) $row['forum_id'];
		}

		if (isset($this->topic_forums[$id]) && !$this->auth->acl_get('f_read', $this->topic_forums[$id]))
		{
			return '';
		}

		return $this->topics[$id];
	}

	private function forums(): array
	{
		if ($this->forums === null)
		{
			$this->forums = array();
			$result = $this->db->sql_query('SELECT forum_id, forum_name FROM ' . FORUMS_TABLE);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->forums[(int) $row['forum_id']] = (string) $row['forum_name'];
			}
			$this->db->sql_freeresult($result);
		}

		return $this->forums;
	}

	private function groups(): array
	{
		if ($this->groups === null)
		{
			$this->groups = array();
			$result = $this->db->sql_query('SELECT group_id, group_name, group_type FROM ' . GROUPS_TABLE);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->groups[(int) $row['group_id']] = array((string) $row['group_name'], (int) $row['group_type']);
			}
			$this->db->sql_freeresult($result);
		}

		return $this->groups;
	}
}
