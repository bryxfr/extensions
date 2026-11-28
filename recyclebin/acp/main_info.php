<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\recyclebin\acp;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP module info.
 */
class main_info
{
	public function module()
	{
		return array(
			'filename'	=> '\bryxfr\recyclebin\acp\main_module',
			'title'		=> 'ACP_RECYCLEBIN_TITLE',
			'modes'		=> array(
				'manage'	=> array('title' => 'ACP_RECYCLEBIN', 'auth' => 'ext_bryxfr/recyclebin && acl_a_board', 'cat' => array('ACP_RECYCLEBIN_TITLE')),
			),
		);
	}
}
