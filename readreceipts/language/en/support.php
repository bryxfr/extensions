<?php
/**
 *
 * PM Read Receipts. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'BRYXFR_SUPPORT'			=> 'Support',
	'BRYXFR_SUPPORT_EXPLAIN'	=> 'If you like this extension, please support its development:',
	'BRYXFR_SUPPORT_DONATE'		=> 'Donate',
	'BRYXFR_SUPPORT_COMMUNITY'	=> 'Join %s',
	'BRYXFR_SUPPORT_HELP'		=> 'Help / Support',
));
