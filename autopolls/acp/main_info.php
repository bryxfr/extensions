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
 * ACP module info.
 */
class main_info
{
	public function module()
	{
		return array(
			'filename' => '\bryxfr\autopolls\acp\main_module',
			'title' => 'ACP_AUTOPOLLS_TITLE',
			'modes' => array(
				'manage' => array(
					'title' => 'ACP_AUTOPOLLS_MANAGE',
					'auth' => 'ext_bryxfr/autopolls && acl_a_board',
					'cat' => array('ACP_AUTOPOLLS_TITLE'),
				),
			),
		);
	}
}
