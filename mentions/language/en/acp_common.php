<?php
/**
 *
 * phpBB mentions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2016, paul999, https://www.phpbbextensions.io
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
	'MENTION_LENGTH'				=> 'Mention minimum length',
	'MENTION_LENGTH_EXPLAIN'		=> 'Minimum number of characters typed after “@” before the list of members to mention is shown. On larger boards you might want to increase this value.',
	'MENTION_MAX_RESULTS'			=> 'Mention maximum results',
	'MENTION_MAX_RESULTS_EXPLAIN'	=> 'The maximum number of members shown in the list. On larger boards you might want to decrease this value.',
	'MENTION_MAX_PER_POST'			=> 'Maximum members mentioned per post',
	'MENTION_MAX_PER_POST_EXPLAIN'	=> 'Beyond this, further “@username” stay plain text and notify nobody (1 to 50).',
	'MENTION_MAX_PER_HOUR'			=> 'Maximum members notified per hour by the same author',
	'MENTION_MAX_PER_HOUR_EXPLAIN'	=> 'Abuse protection: beyond this, mentions are still shown but notify nobody until the next hour (1 to 1000).',
));
