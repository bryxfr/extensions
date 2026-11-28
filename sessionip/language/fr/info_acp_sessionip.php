<?php
/**
 *
 * Stable Session extension for phpBB.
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
	'LOG_SESSIONIP_CHANGED' => '<strong>Adresse IP de session changée, membre resté connecté</strong><br />» %1$s → %2$s',
));
