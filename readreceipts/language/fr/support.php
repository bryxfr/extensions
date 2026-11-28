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
	'BRYXFR_SUPPORT'			=> 'Soutien',
	'BRYXFR_SUPPORT_EXPLAIN'	=> 'Si vous aimez cette extension, merci de soutenir son développement :',
	'BRYXFR_SUPPORT_DONATE'		=> 'Faire un don',
	'BRYXFR_SUPPORT_COMMUNITY'	=> 'Devenir membre de %s',
	'BRYXFR_SUPPORT_HELP'		=> 'Aide / Support',
));
