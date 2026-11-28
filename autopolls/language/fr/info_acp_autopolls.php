<?php
/**
 *
 * Automatic Polls extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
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
	'ACP_AUTOPOLLS_TITLE'		=> 'Sondages automatiques',
	'ACP_AUTOPOLLS_MANAGE'		=> 'Paramètres',
	'LOG_AUTOPOLLS_UPDATED'		=> '<strong>Modification des paramètres des sondages automatiques</strong>',
));
