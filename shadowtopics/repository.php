<?php
/**
 *
 * Shadow Topics extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\shadowtopics;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Records the creation time of redirect links (topics with ITEM_MOVED status) and deletes those past their
 * lifetime with the native delete_topics(), which resynchronises the affected forums.
 */
class repository
{
	/** Maximum number of links recorded or deleted per run. */
	public const BATCH = 500;

	/** @var string */
	private $table;

	public function __construct(
		private readonly \phpbb\db\driver\driver_interface $db,
		private readonly string $table_prefix,
		private readonly string $root_path,
		private readonly string $php_ext
	)
	{
		$this->table = $table_prefix . 'bryxfr_shadowtopics';
	}

	/** Records links not yet recorded with the given time; returns their number. */
	public function record(int $now): int
	{
		$sql = 'SELECT t.topic_id
			FROM ' . TOPICS_TABLE . ' t
			LEFT JOIN ' . $this->table . ' s
				ON s.topic_id = t.topic_id
			WHERE t.topic_status = ' . ITEM_MOVED . '
				AND t.topic_moved_id <> 0
				AND s.topic_id IS NULL';
		$result = $this->db->sql_query_limit($sql, self::BATCH);
		$rows = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[] = array('topic_id' => (int) $row['topic_id'], 'shadow_time' => $now);
		}
		$this->db->sql_freeresult($result);

		if ($rows)
		{
			$this->db->sql_multi_insert($this->table, $rows);
		}

		return count($rows);
	}

	/** Forgets links removed otherwise (topic deleted, native pruning); returns their number. */
	public function forget_orphans(): int
	{
		$sql = 'SELECT s.topic_id
			FROM ' . $this->table . ' s
			LEFT JOIN ' . TOPICS_TABLE . ' t
				ON t.topic_id = s.topic_id
					AND t.topic_status = ' . ITEM_MOVED . '
			WHERE t.topic_id IS NULL';
		$result = $this->db->sql_query_limit($sql, self::BATCH);
		$ids = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$ids[] = (int) $row['topic_id'];
		}
		$this->db->sql_freeresult($result);
		$this->forget($ids);

		return count($ids);
	}

	/** Deletes links recorded before $before and resyncs forum counters; returns their number. */
	public function prune(int $before): int
	{
		$sql = 'SELECT s.topic_id
			FROM ' . $this->table . ' s, ' . TOPICS_TABLE . ' t
			WHERE t.topic_id = s.topic_id
				AND t.topic_status = ' . ITEM_MOVED . '
				AND t.topic_moved_id <> 0
				AND s.shadow_time < ' . $before . '
			ORDER BY s.shadow_time';
		$result = $this->db->sql_query_limit($sql, self::BATCH);
		$ids = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$ids[] = (int) $row['topic_id'];
		}
		$this->db->sql_freeresult($result);

		if (!$ids)
		{
			return 0;
		}

		if (!function_exists('delete_topics'))
		{
			include $this->root_path . 'includes/functions_admin.' . $this->php_ext;
		}
		// A link has no posts: no post deletion nor user post count update.
		delete_topics('topic_id', $ids, true, false, false);
		$this->forget($ids);

		return count($ids);
	}

	private function forget(array $ids): void
	{
		if ($ids)
		{
			$this->db->sql_query('DELETE FROM ' . $this->table . ' WHERE ' . $this->db->sql_in_set('topic_id', $ids));
		}
	}
}
