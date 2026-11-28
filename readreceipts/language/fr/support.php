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
	'BRYXFR_SUPPORT'					=> 'Vous aimez cette extension ?',
	'BRYXFR_SUPPORT_EXPLAIN'			=> 'Aidez-la à grandir en un clic.',
	'BRYXFR_SUPPORT_DONATE'				=> 'Faire un don',
	'BRYXFR_SUPPORT_DONATE_EXPLAIN'		=> 'Chaque don finance le temps qu’on y passe.',
	'BRYXFR_SUPPORT_COMMUNITY'			=> 'Devenir membre de %s',
	'BRYXFR_SUPPORT_COMMUNITY_EXPLAIN'	=> 'Forums gratuits, entraide et nouveautés.',
	'BRYXFR_SUPPORT_HELP'				=> 'Aide / Support',
	'BRYXFR_SUPPORT_HELP_EXPLAIN'		=> 'Une question, un bug ? Écrivez-nous.',
));
