<?php
/**
 *
 * PM Read Receipts extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\readreceipts\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Private message read receipts: time of the first opening of a received message, list of the recipients with
 * their read status under a message viewed by its author, and a "Share when I read private messages" UCP
 * preference. A member who does not share is shown as "read status not shared", read or not.
 */
class listener implements EventSubscriberInterface
{
	/** Recipients listed under a message; the others are only counted (message sent to a group). */
	const LIMIT = 50;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\language\language $language,
		\phpbb\request\request_interface $request, \phpbb\template\template $template, \phpbb\user $user)
	{
		$this->config = $config;
		$this->db = $db;
		$this->language = $language;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.ucp_pm_view_message_before'		=> 'view_message',
			'core.ucp_prefs_personal_data'			=> 'ucp_data',
			'core.ucp_prefs_personal_update_data'	=> 'ucp_update',
		);
	}

	/** Columns ready (migration v100 run) and viewer is a registered member. */
	protected function available(): bool
	{
		return !empty($this->config['bryxfr_readreceipts_ready'])
			&& array_key_exists('user_bryxfr_readreceipts', $this->user->data)
			&& (int) $this->user->data['user_id'] !== ANONYMOUS
			&& empty($this->user->data['is_bot']);
	}

	/**
	 * Message opened: read time recorded on first opening by a recipient who shares read receipts
	 * (message_row keeps the state before update_unread_status); recipients and read status shown to the author.
	 */
	public function view_message($event)
	{
		if (!$this->available())
		{
			return;
		}
		$viewer_id = (int) $this->user->data['user_id'];
		$message_row = $event['message_row'];

		if ((int) $event['author_id'] === $viewer_id)
		{
			$this->receipts((int) $event['msg_id'], $viewer_id);

			return;
		}

		if ((int) $event['folder_id'] < PRIVMSGS_INBOX || !empty($message_row['pm_deleted']) || empty($message_row['pm_unread'])
			|| !empty($message_row['bryxfr_read_time']) || empty($this->user->data['user_bryxfr_readreceipts']))
		{
			return;
		}
		$this->db->sql_query('UPDATE ' . PRIVMSGS_TO_TABLE . '
			SET bryxfr_read_time = ' . time() . '
			WHERE msg_id = ' . (int) $event['msg_id'] . '
				AND user_id = ' . $viewer_id . '
				AND folder_id = ' . (int) $event['folder_id'] . '
				AND bryxfr_read_time = 0');
	}

	/** Recipients of the message (except the author's copy), by name, with their read status. */
	protected function receipts(int $msg_id, int $author_id): void
	{
		$where = 't.msg_id = ' . $msg_id . '
				AND t.user_id <> ' . $author_id . '
				AND u.user_id = t.user_id';
		$result = $this->db->sql_query('SELECT COUNT(t.user_id) AS total
			FROM ' . PRIVMSGS_TO_TABLE . ' t, ' . USERS_TABLE . ' u
			WHERE ' . $where);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		if (!$total)
		{
			return;
		}
		$this->language->add_lang('common', 'bryxfr/readreceipts');
		$result = $this->db->sql_query_limit('SELECT t.user_id, t.pm_unread, t.bryxfr_read_time, u.username, u.user_colour, u.user_bryxfr_readreceipts
			FROM ' . PRIVMSGS_TO_TABLE . ' t, ' . USERS_TABLE . ' u
			WHERE ' . $where . '
			ORDER BY u.username_clean', self::LIMIT);

		while ($row = $this->db->sql_fetchrow($result))
		{
			$this->template->assign_block_vars('bryxfr_readreceipts', array_merge($this->status($row), array(
				'NAME_FULL'	=> get_username_string('full', $row['user_id'], $row['username'], $row['user_colour']),
			)));
		}
		$this->db->sql_freeresult($result);
		$this->template->assign_var('READRECEIPTS_MORE', $total > self::LIMIT
			? $this->language->lang('READRECEIPTS_MORE', $total - self::LIMIT) : '');
	}

	/** Read status of a recipient: text and icon. */
	protected function status(array $row): array
	{
		if (empty($row['user_bryxfr_readreceipts']))
		{
			return array('STATUS' => $this->language->lang('READRECEIPTS_HIDDEN'), 'ICON' => 'fa-eye-slash icon-gray', 'S_READ' => false);
		}

		if (!empty($row['pm_unread']))
		{
			return array('STATUS' => $this->language->lang('READRECEIPTS_UNREAD'), 'ICON' => 'fa-envelope-o icon-gray', 'S_READ' => false);
		}
		$status = (int) $row['bryxfr_read_time'] > 0
			? $this->language->lang('READRECEIPTS_READ_AT', $this->user->format_date((int) $row['bryxfr_read_time']))
			: $this->language->lang('READRECEIPTS_READ');

		return array('STATUS' => $status, 'ICON' => 'fa-check icon-green', 'S_READ' => true);
	}

	/** UCP preferences: "Share when I read private messages" setting. */
	public function ucp_data($event)
	{
		if (!$this->available())
		{
			return;
		}
		$this->language->add_lang('common', 'bryxfr/readreceipts');
		$data = $event['data'];
		$data['bryxfr_readreceipts'] = $this->request->variable('bryxfr_readreceipts', (bool) $this->user->data['user_bryxfr_readreceipts']);
		$event['data'] = $data;
		$this->template->assign_vars(array(
			'S_READRECEIPTS_PREFS'	=> true,
			'S_READRECEIPTS_SHARE'	=> $data['bryxfr_readreceipts'],
		));
	}

	/** Sharing turned off: read times already recorded are erased, senders no longer see anything. */
	public function ucp_update($event)
	{
		$data = $event['data'];

		if (!$this->available() || !array_key_exists('bryxfr_readreceipts', $data))
		{
			return;
		}
		$share = (bool) $data['bryxfr_readreceipts'];
		$sql_ary = $event['sql_ary'];
		$sql_ary['user_bryxfr_readreceipts'] = (int) $share;
		$event['sql_ary'] = $sql_ary;

		if (!$share && !empty($this->user->data['user_bryxfr_readreceipts']))
		{
			$this->db->sql_query('UPDATE ' . PRIVMSGS_TO_TABLE . '
				SET bryxfr_read_time = 0
				WHERE user_id = ' . (int) $this->user->data['user_id'] . '
					AND bryxfr_read_time > 0');
		}
	}
}
