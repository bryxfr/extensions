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
 * Saves what phpBB is about to delete permanently, in the board database, before it is erased.
 * - Posts (core.delete_posts_in_transaction_before) and topics (core.delete_topics_before_query): every table emptied
 *   by phpBB and extensions (table_ary), attachments and their files; a topic deleted with its posts is one item.
 *   Shadow topics alone (topic_moved_id) are never kept.
 * - Attachment removed alone (core.delete_attachments_before, mode attach).
 * - Private messages removed from a folder (core.delete_pm_before): the user's copy, message and attachments.
 * - Forum or category deleted in the ACP (acp_forums, action delete): phpBB has no event before attachments and polls
 *   are erased, so a pending copy is made at page start (core.user_setup) and confirmed at page end
 *   (core.adm_page_footer) if the forums are gone, erased otherwise; an interrupted page is settled by the cron task.
 * Deleted users are never kept (privacy): nothing is saved during user_delete(), including their posts and PMs.
 */
namespace bryxfr\recyclebin\event;

use bryxfr\recyclebin\store;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

class listener implements EventSubscriberInterface
{
	/** User deletion in progress: nothing is kept. */
	private int $users = 0;
	/** Pending item of the forum deletion in progress. */
	private int $forum_item = 0;
	/** Topic id => item of the posts deleted during this page. */
	private array $topics = array();

	public function __construct(
		private readonly store $store,
		private readonly \phpbb\db\driver\driver_interface $db,
		private readonly \phpbb\auth\auth $auth,
		private readonly \phpbb\request\request_interface $request,
		private readonly \phpbb\user $user,
		private readonly string $table_prefix
	)
	{
	}

	public static function getSubscribedEvents()
	{
		// Low priority: tables added to table_ary by other extensions are included.
		return array(
			'core.delete_user_before' => 'users_start',
			'core.delete_user_after' => 'users_end',
			'core.delete_posts_in_transaction_before' => array('posts', -1000),
			'core.delete_topics_before_query' => array('topics', -1000),
			'core.delete_attachments_before' => array('attachments', -1000),
			'core.delete_pm_before' => array('private_messages', -1000),
			'core.user_setup' => 'forum_delete_start',
			'core.adm_page_footer' => 'forum_delete_end',
		);
	}

	public function users_start(): void
	{
		$this->users++;
	}

	public function users_end(): void
	{
		$this->users = max(0, $this->users - 1);
	}

	private function active(): bool
	{
		return $this->users === 0 && $this->forum_item === 0;
	}

	/** User who deletes. */
	private function actor(): array
	{
		return array('user_id' => (int) ($this->user->data['user_id'] ?? 0), 'username' => (string) ($this->user->data['username'] ?? ''));
	}

	/** Posts deleted permanently. */
	public function posts($event): void
	{
		$post_ids = array_values(array_filter(array_map('intval', (array) $event['post_ids'])));

		if (!$this->active() || !$post_ids)
		{
			return;
		}
		$topic_ids = array_values(array_unique(array_filter(array_map('intval', (array) $event['topic_ids']))));
		$forum_ids = array_values(array_filter(array_map('intval', (array) $event['forum_ids'])));
		$is_topic = $event['where_type'] === 'topic_id';
		$label = $is_topic ? $this->topic_title($topic_ids) : $this->field('posts', 'post_subject', 'post_id = ' . min($post_ids));
		$item = $this->store->create($is_topic ? 'topic' : 'post', $label, (int) ($forum_ids[0] ?? 0), 0, $this->actor(), time());
		$in = $this->db->sql_in_set('post_id', $post_ids);

		foreach ($this->tables((array) $event['table_ary'], array('posts', 'reports')) as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}
		$this->names($item, 'SELECT DISTINCT poster_id AS user_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 0 AND ' . $this->db->sql_in_set('post_msg_id', $post_ids));
		$this->store->set($item, array('item_count' => count($post_ids)));

		foreach ($topic_ids as $topic_id)
		{
			$this->topics[$topic_id] = $item;
		}
	}

	/** Topics deleted permanently (after their posts, in the same item). */
	public function topics($event): void
	{
		$topic_ids = array_values(array_filter(array_map('intval', (array) $event['topic_ids'])));

		if (!$this->active() || !$topic_ids)
		{
			return;
		}
		$item = 0;

		foreach ($topic_ids as $topic_id)
		{
			if (isset($this->topics[$topic_id]))
			{
				$item = $this->topics[$topic_id];
				break;
			}
		}
		$real = (int) $this->field('topics', 'COUNT(topic_id)', $this->db->sql_in_set('topic_id', $topic_ids) . ' AND topic_moved_id = 0');

		if (!$item && !$real)
		{
			// Shadow topics only: nothing to keep.
			return;
		}
		$label = $this->topic_title($topic_ids);

		if (!$item)
		{
			$forum_id = (int) $this->field('topics', 'forum_id', $this->db->sql_in_set('topic_id', $topic_ids));
			$item = $this->store->create('topic', $label, $forum_id, 0, $this->actor(), time());
		}
		else if ($real)
		{
			$this->store->set($item, array('item_type' => 'topic', 'item_label' => $label));
		}
		$in = $this->db->sql_in_set('topic_id', $topic_ids);

		foreach ($this->tables((array) $event['table_ary'], array('topics'), array('topics_track')) as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}
	}

	/** Attachment removed alone (post edit, ACP, UCP). */
	public function attachments($event): void
	{
		if (!$this->active() || $event['mode'] !== 'attach')
		{
			return;
		}
		$ids = $event['ids'];
		$ids = array_values(array_filter(array_map('intval', is_array($ids) ? $ids : explode(',', (string) $ids))));

		if (!$ids)
		{
			return;
		}
		$where = $this->db->sql_in_set('attach_id', $ids) . ' AND is_orphan = 0';
		$label = (string) $this->field('attachments', 'real_filename', $where);

		if ($label === '')
		{
			return;
		}
		$forum_id = (int) $this->field('posts', 'forum_id', 'post_id = ' . (int) $this->field('attachments', 'post_msg_id', $where . ' AND in_message = 0'));
		$item = $this->store->create('attachment', $label, $forum_id, 0, $this->actor(), time());
		$this->store->set($item, array('item_count' => $this->attachments_where($item, $where)));
	}

	/** Private messages removed from a user's folder. */
	public function private_messages($event): void
	{
		$msg_ids = array_values(array_filter(array_map('intval', (array) $event['msg_ids'])));
		$user_id = (int) $event['user_id'];

		if (!$this->active() || !$msg_ids || $user_id <= ANONYMOUS)
		{
			return;
		}
		$in = $this->db->sql_in_set('msg_id', $msg_ids);
		$item = $this->store->create('pm', '', 0, $user_id, $this->actor(), time());
		$count = $this->store->snapshot($item, 'privmsgs_to', $in . ' AND user_id = ' . $user_id);

		if (!$count)
		{
			$this->store->delete($item);

			return;
		}
		$this->store->snapshot($item, 'privmsgs', $in);
		$this->names($item, 'SELECT DISTINCT author_id AS user_id FROM ' . $this->table_prefix . 'privmsgs WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 1 AND ' . $this->db->sql_in_set('post_msg_id', $msg_ids));
		$this->store->set($item, array('item_count' => $count));
	}

	/** Forum or category deletion in the ACP: pending copy before phpBB starts. */
	public function forum_delete_start(): void
	{
		if (!defined('IN_ADMIN') || $this->forum_item || $this->users
			|| ltrim($this->request->variable('i', ''), '-') !== 'acp_forums'
			|| $this->request->variable('action', '') !== 'delete'
			|| !$this->request->is_set_post('update')
			|| !$this->auth->acl_get('a_forumdel'))
		{
			return;
		}
		$forum_id = $this->request->variable('f', 0);
		$result = $this->db->sql_query('SELECT forum_id, forum_name, left_id, right_id
			FROM ' . $this->table_prefix . 'forums
			WHERE forum_id = ' . $forum_id);
		$forum = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		if (!$forum)
		{
			return;
		}
		$children = array();

		if ($this->request->variable('action_subforums', '') === 'delete')
		{
			$result = $this->db->sql_query('SELECT forum_id
				FROM ' . $this->table_prefix . 'forums
				WHERE left_id > ' . (int) $forum['left_id'] . '
					AND right_id < ' . (int) $forum['right_id']);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$children[] = (int) $row['forum_id'];
			}
			$this->db->sql_freeresult($result);
		}
		$forums = array_merge(array($forum_id), $children);
		$content = $this->request->variable('action_posts', '') === 'delete' ? $forums : $children;
		$item = $this->store->create('forum', (string) $forum['forum_name'], $forum_id, 0, $this->actor(), time(), store::PENDING);
		$this->capture_forums($item, $forums, $content);
		$this->forum_item = $item;
	}

	/** End of the deletion page: item kept if the forums are gone, erased otherwise. */
	public function forum_delete_end(): void
	{
		if ($this->forum_item)
		{
			self::settle($this->store, $this->db, $this->table_prefix, $this->forum_item);
			$this->forum_item = 0;
		}
	}

	/**
	 * Copies forums $forums (rows, permissions, subscriptions) and the content of forums $content (topics, posts,
	 * polls, bookmarks, subscriptions, reports, attachments and files).
	 */
	public function capture_forums(int $item, array $forums, array $content): void
	{
		$in = $this->db->sql_in_set('forum_id', $forums);

		foreach (array('forums', 'acl_groups', 'acl_users', 'forums_access', 'forums_watch') as $short)
		{
			$this->store->snapshot($item, $short, $in);
		}

		if (!$content)
		{
			return;
		}
		$in = $this->db->sql_in_set('forum_id', $content);
		$topics = 'topic_id IN (SELECT topic_id FROM ' . $this->table_prefix . 'topics WHERE ' . $in . ')';
		$posts = 'post_id IN (SELECT post_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in . ')';
		$this->store->snapshot($item, 'topics', $in . ' AND topic_moved_id = 0');
		$count = $this->store->snapshot($item, 'posts', $in);

		foreach (array('poll_options', 'poll_votes', 'bookmarks', 'topics_watch', 'topics_posted') as $short)
		{
			$this->store->snapshot($item, $short, $topics);
		}
		$this->store->snapshot($item, 'reports', $posts);
		$this->names($item, 'SELECT DISTINCT poster_id AS user_id FROM ' . $this->table_prefix . 'posts WHERE ' . $in);
		$this->attachments_where($item, 'in_message = 0 AND ' . $topics);
		$this->store->set($item, array('item_count' => $count));
	}

	/**
	 * Settles a pending forum item: kept (restorable) if one of its forums or topics no longer exists,
	 * erased otherwise (deletion refused or cancelled).
	 */
	public static function settle(store $store, \phpbb\db\driver\driver_interface $db, string $prefix, int $item): void
	{
		$gone = false;

		foreach (array('forums' => 'forum_id', 'topics' => 'topic_id') as $short => $column)
		{
			$ids = $store->column($item, $short, $column);

			if (!$ids)
			{
				continue;
			}
			$result = $db->sql_query('SELECT COUNT(' . $column . ') AS total FROM ' . $prefix . $short . ' WHERE ' . $db->sql_in_set($column, $ids));
			$present = (int) $db->sql_fetchfield('total');
			$db->sql_freeresult($result);

			if ($present < count($ids))
			{
				$gone = true;
				break;
			}
		}

		if ($gone)
		{
			$store->set($item, array('item_state' => store::READY, 'item_time' => time()));
		}
		else
		{
			$store->delete($item);
		}
	}

	/** Attachments matching $where and their files; number kept. */
	private function attachments_where(int $item, string $where): int
	{
		$result = $this->db->sql_query('SELECT * FROM ' . $this->table_prefix . 'attachments WHERE ' . $where);
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);

		if ($rows)
		{
			$this->store->add($item, 'attachments', $rows);
			$this->store->keep_files($item, $rows);
		}

		return count($rows);
	}

	/** Author names (work table _names), used for guest posts if the account no longer exists on restore. */
	private function names(int $item, string $users_sql): void
	{
		$result = $this->db->sql_query('SELECT user_id, username FROM ' . $this->table_prefix . 'users WHERE user_id IN (' . $users_sql . ')');
		$rows = $this->db->sql_fetchrowset($result);
		$this->db->sql_freeresult($result);
		$this->store->add($item, '_names', $rows);
	}

	/** Short names of tables to copy: $default, then those of table_ary (extensions included), except $skip. */
	private function tables(array $table_ary, array $default, array $skip = array()): array
	{
		$tables = $default;

		foreach ($table_ary as $table)
		{
			$short = $this->store->short((string) $table);

			if ($short !== null)
			{
				$tables[] = $short;
			}
		}

		return array_values(array_diff(array_unique($tables), $skip));
	}

	private function topic_title(array $topic_ids): string
	{
		return $topic_ids ? (string) $this->field('topics', 'topic_title', 'topic_id = ' . min($topic_ids)) : '';
	}

	private function field(string $short, string $expression, string $where)
	{
		$result = $this->db->sql_query_limit('SELECT ' . $expression . ' AS value FROM ' . $this->table_prefix . $short . ' WHERE ' . $where, 1);
		$value = $this->db->sql_fetchfield('value');
		$this->db->sql_freeresult($result);

		return $value === false ? '' : $value;
	}
}
