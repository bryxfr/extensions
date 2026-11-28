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
 * ACP page: list of deleted items (newest first, 25 per page), restore and permanent erase (native
 * confirmation), retention period. Private messages: founders only, without their content.
 */
namespace bryxfr\recyclebin\acp;

use bryxfr\recyclebin\store;

if (!defined('IN_PHPBB'))
{
	exit;
}

class main_module
{
	public const PER_PAGE = 25;
	public const TYPES = array('topic', 'post', 'attachment', 'pm', 'forum');

	public $u_action;
	public $tpl_name;
	public $page_title;

	public function main($id, $mode)
	{
		global $user, $request, $template, $auth, $config, $phpbb_container, $phpbb_log, $db, $table_prefix;

		if (!$auth->acl_get('a_board'))
		{
			trigger_error('NOT_AUTHORISED', E_USER_WARNING);
		}
		$user->add_lang_ext('bryxfr/recyclebin', 'recyclebin_acp');
		$this->tpl_name = 'acp_recyclebin';
		$this->page_title = 'ACP_RECYCLEBIN';
		/** @var store $store */
		$store = $phpbb_container->get('bryxfr.recyclebin.store');
		$founder = (int) $user->data['user_type'] === USER_FOUNDER;
		$start = max(0, $request->variable('start', 0));
		$action = $request->variable('action', '');
		$item_id = $request->variable('item', 0);
		add_form_key('bryxfr_recyclebin');

		if ($request->is_set_post('save_days'))
		{
			if (!check_form_key('bryxfr_recyclebin'))
			{
				trigger_error($user->lang('FORM_INVALID') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$days = min(max(1, $request->variable('recyclebin_days', store::DEFAULT_DAYS)), store::MAX_DAYS);
			$config->set(store::DAYS_CONFIG, $days);
			trigger_error($user->lang('CONFIG_UPDATED') . adm_back_link($this->u_action));
		}

		if (in_array($action, array('restore', 'delete'), true) && $item_id > 0)
		{
			$item = $store->item($item_id);

			if (!$item || (int) $item['item_state'] !== store::READY || ($item['item_type'] === 'pm' && !$founder))
			{
				trigger_error($user->lang('ACP_RECYCLEBIN_NOT_FOUND') . adm_back_link($this->u_action), E_USER_WARNING);
			}
			$label = $this->label($item, $user);

			if (!confirm_box(true))
			{
				confirm_box(false, $user->lang($action === 'restore' ? 'ACP_RECYCLEBIN_RESTORE_CONFIRM' : 'ACP_RECYCLEBIN_DELETE_CONFIRM', $label),
					build_hidden_fields(array('item' => $item_id, 'action' => $action, 'start' => $start)));
				redirect($this->u_action . '&amp;start=' . $start);
			}

			if ($action === 'delete')
			{
				$store->delete($item_id);
				$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_RECYCLEBIN_DELETED', false, array($label));
				trigger_error($user->lang('ACP_RECYCLEBIN_DELETED') . adm_back_link($this->u_action . '&amp;start=' . $start));
			}
			/** @var \bryxfr\recyclebin\restorer $restorer */
			$restorer = $phpbb_container->get('bryxfr.recyclebin.restorer');
			$errors = $restorer->check($item_id);

			if ($errors)
			{
				trigger_error(implode('<br />', array_map(fn ($error) => $user->lang(...$error), $errors)) . adm_back_link($this->u_action . '&amp;start=' . $start), E_USER_WARNING);
			}
			$done = $restorer->restore($item_id);
			$size = $store->restore_files($item_id, $done['attachments']);
			$phpbb_container->get('bryxfr.recyclebin.resync')->run($done, $size);
			$store->delete($item_id);
			$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_RECYCLEBIN_RESTORED', false, array($label));
			trigger_error($user->lang('ACP_RECYCLEBIN_RESTORED') . adm_back_link($this->u_action . '&amp;start=' . $start));
		}
		[$rows, $total] = $store->items($start, self::PER_PAGE, $founder);
		$days = min(max(1, (int) ($config[store::DAYS_CONFIG] ?? store::DEFAULT_DAYS)), store::MAX_DAYS);
		$forums = $this->names($db, $table_prefix . 'forums', 'forum_id', 'forum_name', array_column($rows, 'item_forum'));
		$owners = $this->names($db, $table_prefix . 'users', 'user_id', 'username', array_column($rows, 'item_owner'));

		foreach ($rows as $row)
		{
			$item = (int) $row['item_id'];
			$owner = $owners[(int) $row['item_owner']] ?? '';
			$template->assign_block_vars('recyclebin_items', array(
				'TYPE' => $user->lang('ACP_RECYCLEBIN_TYPE_' . strtoupper(in_array($row['item_type'], self::TYPES, true) ? $row['item_type'] : 'post')),
				'LABEL' => $row['item_type'] === 'pm' ? $user->lang('ACP_RECYCLEBIN_PM_LABEL', $owner) : (string) $row['item_label'],
				'FORUM' => $forums[(int) $row['item_forum']] ?? '',
				'COUNT' => (int) $row['item_count'],
				'DELETED_BY' => (string) $row['item_username'],
				'DATE' => $user->format_date((int) $row['item_time']),
				'EXPIRES' => $user->format_date((int) $row['item_time'] + $days * 86400, '|d/m/Y|'),
				'U_RESTORE' => $this->u_action . '&amp;action=restore&amp;item=' . $item . '&amp;start=' . $start,
				'U_DELETE' => $this->u_action . '&amp;action=delete&amp;item=' . $item . '&amp;start=' . $start,
			));
		}
		$phpbb_container->get('pagination')->generate_template_pagination($this->u_action, 'pagination', 'start', $total, self::PER_PAGE, $start);
		$template->assign_vars(array(
			'RECYCLEBIN_DAYS' => $days,
			'RECYCLEBIN_MAX_DAYS' => store::MAX_DAYS,
			'RECYCLEBIN_TOTAL' => $total,
			'U_ACTION' => $this->u_action,
		));
	}

	/** Item label for the confirmation and the log (private messages: owner only, no content). */
	protected function label(array $item, \phpbb\user $user): string
	{
		if ($item['item_type'] === 'pm')
		{
			return $user->lang('ACP_RECYCLEBIN_PM_LABEL', '#' . (int) $item['item_owner']);
		}

		return $user->lang('ACP_RECYCLEBIN_LABEL', $user->lang('ACP_RECYCLEBIN_TYPE_' . strtoupper(in_array($item['item_type'], self::TYPES, true) ? $item['item_type'] : 'post')),
			$item['item_label']);
	}

	/** Names of rows $ids of $table (forums, users). */
	protected function names(\phpbb\db\driver\driver_interface $db, string $table, string $key, string $column, array $ids): array
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
		$names = array();

		if (!$ids)
		{
			return $names;
		}
		$result = $db->sql_query('SELECT ' . $key . ' AS id, ' . $column . ' AS name FROM ' . $table . ' WHERE ' . $db->sql_in_set($key, $ids));

		while ($row = $db->sql_fetchrow($result))
		{
			$names[(int) $row['id']] = (string) $row['name'];
		}
		$db->sql_freeresult($result);

		return $names;
	}
}
