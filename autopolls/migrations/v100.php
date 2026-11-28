<?php
/**
 *
 * Automatic Polls extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\autopolls\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Settings and ACP module (Extensions tab). The choices are saved from the ACP.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_autopolls_enabled']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_autopolls_enabled', 0)),
			array('config.add', array('bryxfr_autopolls_forum_ids', '')),
			array('config.add', array('bryxfr_autopolls_poll_length', 0)),
			array('config.add', array('bryxfr_autopolls_poll_max_options', 1)),
			array('config.add', array('bryxfr_autopolls_poll_vote_change', 0)),
			array('config_text.add', array('bryxfr_autopolls_options', '')),
			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_AUTOPOLLS_TITLE')),
			array('module.add', array('acp', 'ACP_AUTOPOLLS_TITLE', array(
				'module_basename' => '\bryxfr\autopolls\acp\main_module',
				'modes' => array('manage'),
			))),
		);
	}
}
