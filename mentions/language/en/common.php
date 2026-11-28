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

/**
 * Loaded only by the mention editor, the suggestion controller and the notification type, not on every page.
 */
$lang = array_merge($lang, array(
	'MENTION_MENTION_NOTIFICATION'	=> 'You were mentioned by %1$s<br />in “%2$s”',
	'NOTIFICATION_TYPE_MENTION'		=> 'Someone mentioned me',
	'MENTION_NO_MATCH'				=> 'No member found',
	'MENTION_LIST_LABEL'			=> 'Members to mention',
	'MENTIONS_RATE_LIMIT'	=> 'Too many mention searches: please try again in a minute.',
));
