<?php
/**
 *
 * Shadow Topics extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\shadowtopics\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Table of the creation time of each redirect link (recorded by the cron task), link lifetime in days
 * (0: never) and time of the last run. Revert: table and settings removed, remaining links kept.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->db_tools->sql_table_exists($this->table_prefix . 'bryxfr_shadowtopics');
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_schema()
	{
		return array('add_tables' => array(
			$this->table_prefix . 'bryxfr_shadowtopics' => array(
				'COLUMNS' => array(
					'topic_id' => array('UINT', 0),
					'shadow_time' => array('TIMESTAMP', 0),
				),
				'PRIMARY_KEY' => 'topic_id',
				'KEYS' => array('shadow_time' => array('INDEX', 'shadow_time')),
			),
		));
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_shadowtopics_days', 0)),
			array('config.add', array('bryxfr_shadowtopics_last', 0, true)),
		);
	}

	public function revert_data()
	{
		return array(
			array('config.remove', array('bryxfr_shadowtopics_days')),
			array('config.remove', array('bryxfr_shadowtopics_last')),
		);
	}

	public function revert_schema()
	{
		return array('drop_tables' => array($this->table_prefix . 'bryxfr_shadowtopics'));
	}
}
