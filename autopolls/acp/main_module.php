<?php
/**
 *
 * Automatic Polls extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\autopolls\acp;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP settings page.
 */
class main_module
{
	public $u_action;
	public $tpl_name;
	public $page_title;

	public function main($id, $mode)
	{
		global $config, $db, $request, $template, $user, $phpbb_container, $phpbb_root_path, $phpEx, $auth, $phpbb_log;

		if (!$auth->acl_get('a_board'))
		{
			trigger_error('NOT_AUTHORISED', E_USER_WARNING);
		}

		include_once $phpbb_root_path . 'includes/functions_admin.' . $phpEx;
		$user->add_lang_ext('bryxfr/autopolls', 'acp_autopolls');
		$this->tpl_name = 'acp_autopolls';
		$this->page_title = 'ACP_AUTOPOLLS_TITLE';
		add_form_key('bryxfr_autopolls');

		$errors = array();
		$enabled = !empty($config['bryxfr_autopolls_enabled']);
		$forum_ids = array_values(array_filter(array_map('intval', explode(',', $config['bryxfr_autopolls_forum_ids'] ?? ''))));
		$config_text = $phpbb_container->get('config_text');
		$options = (string) $config_text->get('bryxfr_autopolls_options');
		$poll_length = (int) ($config['bryxfr_autopolls_poll_length'] ?? 0);
		$poll_max_options = (int) ($config['bryxfr_autopolls_poll_max_options'] ?? 1);
		$poll_vote_change = !empty($config['bryxfr_autopolls_poll_vote_change']);
		if ($request->is_set_post('submit'))
		{
			$enabled = (bool) $request->variable('enabled', 0);
			$forum_ids = array_values(array_unique(array_filter(array_map('intval', $request->variable('forum_ids', array(0))))));
			// No implicit "all forums": an empty selection disables automatic polls.
			$no_forum = $enabled && empty($forum_ids);
			$enabled = $enabled && !empty($forum_ids);
			$option_lines = \bryxfr\autopolls\event\listener::lines($request->variable('poll_options', '', true));
			$options = implode("\n", $option_lines);
			$poll_length = $request->variable('poll_length', 0);
			$poll_max_options = max(1, $request->variable('poll_max_options', 1));
			$poll_vote_change = (bool) $request->variable('poll_vote_change', 0);

			if (!check_form_key('bryxfr_autopolls'))
			{
				$errors[] = $user->lang['FORM_INVALID'];
			}
			if ($enabled && (count($option_lines) < 2 || count($option_lines) > (int) $config['max_poll_options']))
			{
				$errors[] = $user->lang('AUTOPOLLS_OPTIONS_COUNT', (int) $config['max_poll_options']);
			}
			// Duration from 0 (unlimited) to 365 days.
			if ($poll_length < 0 || $poll_length > 365)
			{
				$errors[] = $user->lang['AUTOPOLLS_POLL_LENGTH_INVALID'];
			}
			if ($enabled && $poll_max_options > count($option_lines))
			{
				$errors[] = $user->lang['AUTOPOLLS_MAX_OPTIONS_INVALID'];
			}
			if ($forum_ids)
			{
				$sql = 'SELECT COUNT(forum_id) AS total FROM ' . FORUMS_TABLE . ' WHERE '
					. $db->sql_in_set('forum_id', $forum_ids) . ' AND forum_type = ' . FORUM_POST;
				$result = $db->sql_query($sql);
				$valid_forums = (int) $db->sql_fetchfield('total');
				$db->sql_freeresult($result);
				if ($valid_forums !== count($forum_ids))
				{
					$errors[] = $user->lang['AUTOPOLLS_FORUM_INVALID'];
				}
			}

			if (!$errors)
			{
				$config->set('bryxfr_autopolls_enabled', (int) $enabled);
				$config->set('bryxfr_autopolls_forum_ids', implode(',', $forum_ids));
				$config_text->set('bryxfr_autopolls_options', $options);
				$config->set('bryxfr_autopolls_poll_length', $poll_length);
				$config->set('bryxfr_autopolls_poll_max_options', $poll_max_options);
				$config->set('bryxfr_autopolls_poll_vote_change', (int) $poll_vote_change);
				$phpbb_log->add('admin', $user->data['user_id'], $user->ip, 'LOG_AUTOPOLLS_UPDATED');
				$message = $user->lang['AUTOPOLLS_SETTINGS_SAVED'];
				if ($no_forum)
				{
					$message .= '<br /><br />' . $user->lang['AUTOPOLLS_NO_FORUM_DISABLED'];
				}
				trigger_error($message . adm_back_link($this->u_action));
			}
		}

		$template->assign_vars(array(
			'S_ERROR' => !empty($errors),
			'ERROR_MSG' => implode('<br />', $errors),
			'U_ACTION' => $this->u_action,
			'ENABLED' => $enabled,
			'FORUM_OPTIONS' => make_forum_select($forum_ids, false, true, true, false),
			'POLL_OPTIONS' => $options,
			'POLL_LENGTH' => $poll_length,
			'POLL_MAX_OPTIONS' => $poll_max_options,
			'POLL_VOTE_CHANGE' => $poll_vote_change,
			'MAX_POLL_OPTIONS' => (int) $config['max_poll_options'],
		));
	}
}
