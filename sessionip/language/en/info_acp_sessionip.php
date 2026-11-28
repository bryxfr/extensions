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
	'LOG_SESSIONIP_CHANGED' => '<strong>Session IP address changed, member stayed signed in</strong><br />» %1$s → %2$s',
));
