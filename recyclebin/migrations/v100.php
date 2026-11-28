<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\recyclebin\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Tables for deleted items and their saved rows (one JSON row per table row), settings and ACP module.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_recyclebin');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array('add_tables' => array(
			$this->table_prefix . 'bryxfr_recyclebin' => array(
				'COLUMNS' => array(
					'item_id' => array('UINT', null, 'auto_increment'),
					'item_type' => array('VCHAR:16', ''),
					'item_state' => array('TINT:1', 0),
					'item_label' => array('STEXT_UNI', ''),
					'item_forum' => array('UINT', 0),
					'item_count' => array('UINT', 0),
					'item_owner' => array('UINT', 0),
					'item_user' => array('UINT', 0),
					'item_username' => array('VCHAR_UNI', ''),
					'item_time' => array('TIMESTAMP', 0),
				),
				'PRIMARY_KEY' => 'item_id',
				'KEYS' => array(
					'item_time' => array('INDEX', array('item_state', 'item_time')),
				),
			),
			$this->table_prefix . 'bryxfr_recyclebin_rows' => array(
				'COLUMNS' => array(
					'row_id' => array('UINT', null, 'auto_increment'),
					'item_id' => array('UINT', 0),
					'row_table' => array('VCHAR:64', ''),
					'row_data' => array('MTEXT_UNI', ''),
				),
				'PRIMARY_KEY' => 'row_id',
				'KEYS' => array(
					'item_id' => array('INDEX', array('item_id', 'row_id')),
				),
			),
		));
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_recyclebin_days', 30)),
			array('config.add', array('bryxfr_recyclebin_purge_last', 0, true)),
			array('module.add', array('acp', 'ACP_CAT_DOT_MODS', 'ACP_RECYCLEBIN_TITLE')),
			array('module.add', array('acp', 'ACP_RECYCLEBIN_TITLE', array(
				'module_basename'	=> '\bryxfr\recyclebin\acp\main_module',
				'modes'				=> array('manage'),
			))),
		);
	}

	public function revert_schema()
	{
		return array('drop_tables' => array($this->table_prefix . 'bryxfr_recyclebin', $this->table_prefix . 'bryxfr_recyclebin_rows'));
	}
}
