<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

/**
 * Restores an item with its original ids, in one transaction, after checks.
 * Refused (nothing written): row already present (forum, topic, post, attachment), missing parent topic or forum
 * (restore it first), deleted recipient of a private message. Author whose account no longer exists: restored as
 * guest with the saved name; rows of a deleted user or group (votes, bookmarks, subscriptions, permissions) skipped;
 * forum whose parent no longer exists: moved to the root. Counters (topics, forums, users, statistics) are
 * recalculated afterwards by resync.
 */
namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

final class restorer
{
	/** Write order of known tables; others (extension tables) follow. */
	private const ORDER = array('forums', 'acl_groups', 'acl_users', 'forums_access', 'forums_watch', 'topics', 'posts', 'poll_options',
		'poll_votes', 'topics_posted', 'topics_watch', 'bookmarks', 'reports', 'privmsgs', 'privmsgs_to', 'attachments');
	/** Unique key of tables where an existing row blocks the restore. */
	private const UNIQUE = array('forums' => 'forum_id', 'topics' => 'topic_id', 'posts' => 'post_id', 'attachments' => 'attach_id');
	/** Author columns set to guest when the account no longer exists. */
	private const AUTHORS = array('topics' => array('topic_poster', 'topic_last_poster_id'), 'posts' => array('poster_id'),
		'attachments' => array('poster_id'), 'privmsgs' => array('author_id'));
	/** Rows skipped when the user (column) no longer exists. */
	private const MEMBER_ROWS = array('acl_users' => 'user_id', 'forums_access' => 'user_id', 'forums_watch' => 'user_id', 'poll_votes' => 'vote_user_id',
		'topics_posted' => 'user_id', 'topics_watch' => 'user_id', 'bookmarks' => 'user_id', 'reports' => 'user_id');

	/** Keys of other known tables: an existing row is skipped without blocking the restore. */
	private const KEYS = array('reports' => array('report_id'), 'poll_options' => array('topic_id', 'poll_option_id'),
		'poll_votes' => array('topic_id', 'poll_option_id', 'vote_user_id'), 'bookmarks' => array('topic_id', 'user_id'),
		'topics_watch' => array('topic_id', 'user_id'), 'topics_posted' => array('user_id', 'topic_id'), 'forums_watch' => array('forum_id', 'user_id'),
		'forums_access' => array('forum_id', 'user_id', 'session_id'), 'acl_groups' => array('group_id', 'forum_id', 'auth_option_id', 'auth_role_id'),
		'acl_users' => array('user_id', 'forum_id', 'auth_option_id', 'auth_role_id'));

	/** Existing users (user_id => bool), read on demand. */
	private array $users = array();

	public function __construct(
		private readonly \phpbb\db\driver\driver_interface $db,
		private readonly store $store,
		private readonly string $prefix
	)
	{
	}

	/**
	 * Checks the item: list of refusals (language key and value), empty if the restore is possible.
	 */
	public function check(int $item): array
	{
		$errors = array();
		$own = array();

		foreach (array('forums' => 'forum_id', 'topics' => 'topic_id', 'posts' => 'post_id', 'privmsgs' => 'msg_id') as $short => $column)
		{
			$own[$short] = array_flip($this->store->column($item, $short, $column));
		}

		foreach (self::UNIQUE as $short => $column)
		{
			$ids = $this->store->column($item, $short, $column);

			if ($ids && $this->existing($short, $column, $ids))
			{
				$errors[] = array('RECYCLEBIN_ERROR_PRESENT');
				break;
			}
		}
		$parents = array(
			'topics' => array('forum_id' => array('forums', 'forum_id')),
			'posts' => array('topic_id' => array('topics', 'topic_id'), 'forum_id' => array('forums', 'forum_id')),
		);

		foreach ($parents as $short => $links)
		{
			foreach ($links as $column => $parent)
			{
				$missing = array_diff($this->store->column($item, $short, $column), array_keys($own[$parent[0]]));

				if ($missing && count($this->existing($parent[0], $parent[1], $missing)) < count($missing))
				{
					$errors[] = array($parent[0] === 'topics' ? 'RECYCLEBIN_ERROR_TOPIC' : 'RECYCLEBIN_ERROR_FORUM');
				}
			}
		}

		foreach ($this->store->rows($item, 'attachments') as $batch)
		{
			foreach ($batch as $row)
			{
				$parent = (int) $row['in_message'] ? 'privmsgs' : 'posts';
				$id = (int) $row['post_msg_id'];

				if (!isset($own[$parent][$id]) && !$this->existing($parent, $parent === 'posts' ? 'post_id' : 'msg_id', array($id)))
				{
					$errors[] = array('RECYCLEBIN_ERROR_PARENT');
					break 2;
				}
			}
		}
		$owners = $this->store->column($item, 'privmsgs_to', 'user_id');

		if ($owners && count($this->members($owners)) < count($owners))
		{
			$errors[] = array('RECYCLEBIN_ERROR_RECIPIENT');
		}

		return array_values(array_unique($errors, SORT_REGULAR));
	}

	/**
	 * Restores the item (after check()); returns restored rows per table (forums, topics, posts, private messages,
	 * recipients) and attachments, for counters and the search index.
	 */
	public function restore(int $item): array
	{
		$names = array();

		foreach ($this->store->rows($item, '_names') as $batch)
		{
			foreach ($batch as $row)
			{
				$names[(int) $row['user_id']] = (string) $row['username'];
			}
		}
		$tables = $this->store->tables($item);
		$order = array_merge(array_values(array_intersect(self::ORDER, $tables)), array_values(array_diff($tables, self::ORDER, array('_names'))));
		$done = array('forums' => array(), 'topics' => array(), 'posts' => array(), 'privmsgs' => array(), 'attachments' => array(), 'privmsgs_to' => array());
		$forums = array_flip($this->store->column($item, 'forums', 'forum_id'));
		$this->db->sql_transaction('begin');

		try
		{
			foreach ($order as $short)
			{
				foreach ($this->store->rows($item, $short) as $batch)
				{
					$rows = $this->prepare($short, $batch, $names, $forums);

					if (!$rows)
					{
						continue;
					}
					$this->insert($short, $rows);

					if (isset($done[$short]))
					{
						array_push($done[$short], ...$rows);
					}
				}
			}
			$this->db->sql_transaction('commit');
		}
		catch (\Throwable $error)
		{
			$this->db->sql_transaction('rollback');

			throw $error;
		}

		return $done;
	}

	/**
	 * Writes a batch. phpBB tables: rows already checked (check(), self::KEYS), any error cancels the restore.
	 * Extension tables (unknown keys): a row refused by the database (already present) is skipped, the rest is
	 * written (MySQL only cancels the failing statement).
	 */
	private function insert(string $short, array $rows): void
	{
		$table = $this->store->table($short);

		if (in_array($short, self::ORDER, true))
		{
			$this->db->sql_multi_insert($table, $rows);

			return;
		}
		$this->db->sql_return_on_error(true);

		try
		{
			if (!$this->db->sql_multi_insert($table, $rows))
			{
				foreach ($rows as $row)
				{
					$this->db->sql_query('INSERT INTO ' . $table . ' ' . $this->db->sql_build_array('INSERT', $row));
				}
			}
		}
		finally
		{
			$this->db->sql_return_on_error(false);
		}
	}

	/** Rows ready to write: deleted authors as guest, orphan rows skipped, per-table adjustments. */
	private function prepare(string $short, array $rows, array $names, array $forums): array
	{
		// Users read once per batch.
		$columns = array_merge(self::AUTHORS[$short] ?? array(), isset(self::MEMBER_ROWS[$short]) ? array(self::MEMBER_ROWS[$short]) : array());
		$ids = array();

		foreach ($rows as $row)
		{
			foreach ($columns as $column)
			{
				$ids[] = (int) ($row[$column] ?? 0);
			}
		}
		$this->members($ids);
		$ready = array();

		foreach ($rows as $row)
		{
			if (isset(self::MEMBER_ROWS[$short]) && !$this->member((int) ($row[self::MEMBER_ROWS[$short]] ?? 0)))
			{
				continue;
			}

			foreach (self::AUTHORS[$short] ?? array() as $column)
			{
				$id = (int) ($row[$column] ?? ANONYMOUS);

				if ($id !== ANONYMOUS && !$this->member($id))
				{
					$row[$column] = ANONYMOUS;

					if ($short === 'posts' && (string) ($row['post_username'] ?? '') === '')
					{
						$row['post_username'] = $names[$id] ?? '';
					}
				}
			}

			if (isset(self::KEYS[$short]) && $this->present($short, $row))
			{
				continue;
			}

			switch ($short)
			{
				case 'acl_groups':
					if (!$this->existing('groups', 'group_id', array((int) $row['group_id'])))
					{
						continue 2;
					}
				break;

				case 'forums':
					$parent = (int) $row['parent_id'];

					if ($parent && !isset($forums[$parent]) && !$this->existing('forums', 'forum_id', array($parent)))
					{
						$row['parent_id'] = 0;
						$row['forum_parents'] = '';
					}
				break;

				case 'privmsgs':
					if ($this->existing('privmsgs', 'msg_id', array((int) $row['msg_id'])))
					{
						continue 2;
					}
				break;

				case 'privmsgs_to':
					if ($this->existing_pair((int) $row['msg_id'], (int) $row['user_id']))
					{
						continue 2;
					}
					// Restored as read: the user's unread counters stay right.
					$row['pm_new'] = 0;
					$row['pm_unread'] = 0;
				break;
			}
			$ready[] = $row;
		}

		return $ready;
	}

	/** Existing users among $ids (read and cached). */
	private function members(array $ids): array
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		$unknown = array_values(array_filter($ids, fn ($id) => !isset($this->users[$id])));

		foreach (array_chunk($unknown, 500) as $chunk)
		{
			foreach ($chunk as $id)
			{
				$this->users[$id] = false;
			}

			foreach ($this->existing('users', 'user_id', $chunk) as $id)
			{
				$this->users[$id] = true;
			}
		}

		return array_values(array_filter($ids, fn ($id) => $this->users[$id] ?? false));
	}

	private function member(int $id): bool
	{
		if (!isset($this->users[$id]))
		{
			$this->members(array($id));
		}

		return $this->users[$id] ?? false;
	}

	/** Ids of $ids already present in table $short. */
	private function existing(string $short, string $column, array $ids): array
	{
		$found = array();

		foreach (array_chunk(array_values(array_unique(array_map('intval', $ids))), 500) as $chunk)
		{
			$result = $this->db->sql_query('SELECT ' . $column . ' AS id FROM ' . $this->store->table($short) . ' WHERE ' . $this->db->sql_in_set($column, $chunk));

			while ($row = $this->db->sql_fetchrow($result))
			{
				$found[] = (int) $row['id'];
			}
			$this->db->sql_freeresult($result);
		}

		return $found;
	}

	/** True if a row with the same key (self::KEYS, columns present in the row) already exists. */
	private function present(string $short, array $row): bool
	{
		$where = array();

		foreach (self::KEYS[$short] as $column)
		{
			if (array_key_exists($column, $row))
			{
				$where[] = $column . " = '" . $this->db->sql_escape((string) $row[$column]) . "'";
			}
		}

		if (!$where)
		{
			return false;
		}
		$result = $this->db->sql_query_limit('SELECT 1 AS found FROM ' . $this->store->table($short) . ' WHERE ' . implode(' AND ', $where), 1);
		$found = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $found;
	}

	private function existing_pair(int $msg_id, int $user_id): bool
	{
		$result = $this->db->sql_query_limit('SELECT msg_id FROM ' . $this->store->table('privmsgs_to') . '
			WHERE msg_id = ' . $msg_id . ' AND user_id = ' . $user_id, 1);
		$found = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $found;
	}
}
