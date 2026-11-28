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
	'BRYXFR_SUPPORT'					=> 'Do you like this extension?',
	'BRYXFR_SUPPORT_EXPLAIN'			=> 'Help it grow in one click.',
	'BRYXFR_SUPPORT_DONATE'				=> 'Donate',
	'BRYXFR_SUPPORT_DONATE_EXPLAIN'		=> 'Every gift funds the time spent on it.',
	'BRYXFR_SUPPORT_COMMUNITY'			=> 'Join %s',
	'BRYXFR_SUPPORT_COMMUNITY_EXPLAIN'	=> 'Free forums, mutual help and news.',
	'BRYXFR_SUPPORT_HELP'				=> 'Help / Support',
	'BRYXFR_SUPPORT_HELP_EXPLAIN'		=> 'A question, a bug? Ask us.',
));
