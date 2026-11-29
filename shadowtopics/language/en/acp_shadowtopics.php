<?php
/**
 *
 * Shadow Topics extension for phpBB.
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
	'SHADOW_TOPICS_DAYS'			=> 'Lifetime of moved topic links',
	'SHADOW_TOPICS_DAYS_EXPLAIN'	=> 'The redirect link left in the former location of a moved topic is automatically deleted after this number of days. phpBB only leaves this link when “Leave shadow topic in old forum” is ticked while moving. Set to 0 to never delete it.',
));
