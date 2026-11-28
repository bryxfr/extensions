<?php
/**
 *
 * PM Read Receipts extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\readreceipts\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * First read time of each recipient (privmsgs_to.bryxfr_read_time, 0 until recorded; deleted with the native row)
 * and each member's choice to share read receipts (users.user_bryxfr_readreceipts, shared by default).
 * The bryxfr_readreceipts_ready setting tells the listener the columns are ready.
 * Revert: columns and setting removed.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_column_exists($this->table_prefix . 'privmsgs_to', 'bryxfr_read_time')
			&& $this->db_tools->sql_column_exists($this->table_prefix . 'users', 'user_bryxfr_readreceipts')
			&& isset($this->config['bryxfr_readreceipts_ready']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array(
			'add_columns' => array(
				$this->table_prefix . 'privmsgs_to' => array(
					'bryxfr_read_time' => array('TIMESTAMP', 0),
				),
				$this->table_prefix . 'users' => array(
					'user_bryxfr_readreceipts' => array('BOOL', 1),
				),
			),
		);
	}

	public function revert_schema()
	{
		return array(
			'drop_columns' => array(
				$this->table_prefix . 'privmsgs_to' => array('bryxfr_read_time'),
				$this->table_prefix . 'users' => array('user_bryxfr_readreceipts'),
			),
		);
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_readreceipts_ready', 1)),
		);
	}
}
