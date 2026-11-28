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
 * Recycle bin storage: deleted items (bryxfr_recyclebin) and their saved rows (bryxfr_recyclebin_rows: one table row
 * per row, as JSON, under the table short name without prefix). Attachment files are copied to
 * <upload_path>/recyclebin/<item>/ before phpBB erases them, and put back on restore.
 * Item state: 0 pending (forum deletion in progress, confirmed by settle()), 1 restorable.
 */
namespace bryxfr\recyclebin;

if (!defined('IN_PHPBB'))
{
	exit;
}

final class store
{
	/** Config: retention period in days. */
	public const DAYS_CONFIG = 'bryxfr_recyclebin_days';
	public const DEFAULT_DAYS = 30;
	public const MAX_DAYS = 90;
	/** Pending item older than one hour: interrupted deletion, settled by the cron task. */
	public const PENDING_DELAY = 3600;
	public const PENDING = 0;
	public const READY = 1;
	/** Rows read or written per batch. */
	private const BATCH = 500;
	/** Short name of a phpBB or extension table (no prefix), or of a work table (_names). */
	private const TABLE_PATTERN = '/\A_?[a-z][a-z0-9_]{0,62}\z/D';
	/** Attachment file name (phpBB physical_filename, thumbnail thumb_<name>). */
	private const FILE_PATTERN = '/\A[A-Za-z0-9_][A-Za-z0-9_.-]{0,254}\z/D';

	public function __construct(
		private readonly \phpbb\db\driver\driver_interface $db,
		private readonly string $prefix,
		private readonly \phpbb\config\config $config,
		private readonly string $root_path
	)
	{
	}

	/**
	 * Board attachment directory (upload_path), without trailing slash;
	 * empty if unknown.
	 */
	public function upload_dir(): string
	{
		$path = trim((string) ($this->config['upload_path'] ?? ''));

		if ($path === '' || str_contains($path, '..'))
		{
			return '';
		}

		return rtrim(str_starts_with($path, '/') ? $path : $this->root_path . $path, '/');
	}

	public function table(string $short): string
	{
		if (!preg_match(self::TABLE_PATTERN, $short))
		{
			throw new \InvalidArgumentException('recyclebin_table');
		}

		return $this->prefix . $short;
	}

	/** Short name of a full phpBB table name (prefix removed), null without the board prefix. */
	public function short(string $table): ?string
	{
		if ($this->prefix === '' || !str_starts_with($table, $this->prefix))
		{
			return null;
		}
		$short = substr($table, strlen($this->prefix));

		return preg_match(self::TABLE_PATTERN, $short) ? $short : null;
	}

	/** New item; $user: user_id and username of the user who deletes. */
	public function create(string $type, string $label, int $forum, int $owner, array $user, int $time, int $state = self::READY): int
	{
		$this->db->sql_query('INSERT INTO ' . $this->table('bryxfr_recyclebin') . ' ' . $this->db->sql_build_array('INSERT', array(
			'item_type' => $type,
			'item_state' => $state,
			'item_label' => utf8_substr($label, 0, 255),
			'item_forum' => $forum,
			'item_count' => 0,
			'item_owner' => $owner,
			'item_user' => (int) ($user['user_id'] ?? 0),
			'item_username' => (string) ($user['username'] ?? ''),
			'item_time' => $time,
		)));

		return (int) $this->db->sql_nextid();
	}

	public function set(int $item, array $fields): void
	{
		if (isset($fields['item_label']))
		{
			$fields['item_label'] = utf8_substr((string) $fields['item_label'], 0, 255);
		}
		$this->db->sql_query('UPDATE ' . $this->table('bryxfr_recyclebin') . ' SET ' . $this->db->sql_build_array('UPDATE', $fields)
			. ' WHERE item_id = ' . $item);
	}

	public function item(int $item): ?array
	{
		$result = $this->db->sql_query('SELECT * FROM ' . $this->table('bryxfr_recyclebin') . ' WHERE item_id = ' . $item);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: null;
	}

	/** Copies the rows of table $short matching $where into the item; number of rows copied. */
	public function snapshot(int $item, string $short, string $where): int
	{
		$table = $this->table($short);
		$copied = 0;
		$offset = 0;

		do
		{
			$result = $this->db->sql_query_limit('SELECT * FROM ' . $table . ' WHERE ' . $where, self::BATCH, $offset);
			$rows = $this->db->sql_fetchrowset($result);
			$this->db->sql_freeresult($result);
			$this->add($item, $short, $rows);
			$copied += count($rows);
			$offset += self::BATCH;
		}
		while (count($rows) === self::BATCH);

		return $copied;
	}

	/** Adds rows of table $short to the item. */
	public function add(int $item, string $short, array $rows): void
	{
		$this->table($short);

		foreach (array_chunk($rows, self::BATCH) as $chunk)
		{
			$insert = array();

			foreach ($chunk as $row)
			{
				$insert[] = array(
					'item_id' => $item,
					'row_table' => $short,
					'row_data' => json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
				);
			}
			$this->db->sql_multi_insert($this->table('bryxfr_recyclebin_rows'), $insert);
		}
	}

	/** Tables saved in the item. */
	public function tables(int $item): array
	{
		$result = $this->db->sql_query('SELECT DISTINCT row_table FROM ' . $this->table('bryxfr_recyclebin_rows') . ' WHERE item_id = ' . $item);
		$tables = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$tables[] = (string) $row['row_table'];
		}
		$this->db->sql_freeresult($result);
		sort($tables);

		return $tables;
	}

	/** Saved rows of table $short, in batches, in copy order. */
	public function rows(int $item, string $short): \Generator
	{
		$last = 0;

		do
		{
			$result = $this->db->sql_query_limit('SELECT row_id, row_data FROM ' . $this->table('bryxfr_recyclebin_rows') . '
				WHERE item_id = ' . $item . "
					AND row_table = '" . $this->db->sql_escape($short) . "'
					AND row_id > " . $last . '
				ORDER BY row_id', self::BATCH);
			$batch = array();

			while ($row = $this->db->sql_fetchrow($result))
			{
				$last = (int) $row['row_id'];
				$data = json_decode((string) $row['row_data'], true);

				if (is_array($data))
				{
					$batch[] = $data;
				}
			}
			$this->db->sql_freeresult($result);

			if ($batch)
			{
				yield $batch;
			}
		}
		while ($last > 0 && $batch);
	}

	/** Values of a column of the saved rows of table $short (integers, unique). */
	public function column(int $item, string $short, string $column): array
	{
		$values = array();

		foreach ($this->rows($item, $short) as $batch)
		{
			foreach ($batch as $row)
			{
				if (isset($row[$column]))
				{
					$values[(int) $row[$column]] = true;
				}
			}
		}

		return array_keys($values);
	}

	/** Directory of the item's saved files. */
	public function files_dir(int $item): string
	{
		return $this->upload_dir() . '/recyclebin/' . $item;
	}

	/** Copies the files (and thumbnails) of attachments $rows to the item directory. */
	public function keep_files(int $item, array $rows): void
	{
		$source = $this->upload_dir();

		if ($source === '' || !is_dir($source))
		{
			return;
		}
		$target = $this->files_dir($item);

		foreach ($this->file_names($rows) as $name)
		{
			if (!is_file($source . '/' . $name) || is_link($source . '/' . $name))
			{
				continue;
			}

			if (!is_dir($target) && !@mkdir($target, 0750, true) && !is_dir($target))
			{
				return;
			}
			@copy($source . '/' . $name, $target . '/' . $name);
		}
	}

	/** Puts back the item's saved files (never overwrites a file); total size restored. */
	public function restore_files(int $item, array $rows): int
	{
		$source = $this->files_dir($item);
		$target = $this->upload_dir();
		$size = 0;

		if ($target === '' || !is_dir($source))
		{
			return 0;
		}

		foreach ($this->file_names($rows) as $name)
		{
			if (is_file($source . '/' . $name) && !file_exists($target . '/' . $name) && @copy($source . '/' . $name, $target . '/' . $name))
			{
				$size += (int) @filesize($target . '/' . $name);
			}
		}

		return $size;
	}

	/** Erases the item, its rows and its files. */
	public function delete(int $item): void
	{
		$this->db->sql_query('DELETE FROM ' . $this->table('bryxfr_recyclebin_rows') . ' WHERE item_id = ' . $item);
		$this->db->sql_query('DELETE FROM ' . $this->table('bryxfr_recyclebin') . ' WHERE item_id = ' . $item);
		$directory = $this->files_dir($item);

		if ($this->upload_dir() !== '' && is_dir($directory) && !is_link($directory))
		{
			foreach ((array) @scandir($directory) as $name)
			{
				if (is_string($name) && preg_match(self::FILE_PATTERN, $name) && is_file($directory . '/' . $name))
				{
					@unlink($directory . '/' . $name);
				}
			}
			@rmdir($directory);
		}
	}

	/**
	 * Listed items, newest first; $private: include private messages (founders only).
	 * Returns array(rows, total).
	 */
	public function items(int $start, int $limit, bool $private): array
	{
		$where = 'item_state = ' . self::READY . ($private ? '' : " AND item_type <> 'pm'");
		$result = $this->db->sql_query('SELECT COUNT(item_id) AS total FROM ' . $this->table('bryxfr_recyclebin') . ' WHERE ' . $where);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);
		$result = $this->db->sql_query_limit('SELECT * FROM ' . $this->table('bryxfr_recyclebin') . ' WHERE ' . $where . '
			ORDER BY item_time DESC, item_id DESC', $limit, $start);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		return array($rows, $total);
	}

	/** Ids of items to purge: restorable older than $before, pending older than $pending. */
	public function expired(int $before, int $pending): array
	{
		$result = $this->db->sql_query_limit('SELECT item_id, item_state FROM ' . $this->table('bryxfr_recyclebin') . '
			WHERE (item_state = ' . self::READY . ' AND item_time < ' . $before . ')
				OR (item_state = ' . self::PENDING . ' AND item_time < ' . $pending . ')
			ORDER BY item_id', 200);
		$rows = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[(int) $row['item_id']] = (int) $row['item_state'];
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	/** Valid file names of attachments $rows (file and thumbnail). */
	private function file_names(array $rows): array
	{
		$names = array();

		foreach ($rows as $row)
		{
			$name = basename((string) ($row['physical_filename'] ?? ''));

			if (!preg_match(self::FILE_PATTERN, $name))
			{
				continue;
			}
			$names[$name] = true;

			if (!empty($row['thumbnail']))
			{
				$names['thumb_' . $name] = true;
			}
		}

		return array_keys($names);
	}
}
