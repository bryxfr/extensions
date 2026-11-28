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
	'ACP_AUTOPOLLS_TITLE' => 'Automatic polls',
	'ACP_AUTOPOLLS_EXPLAIN' => 'Automatically adds a poll when a topic is created. The question uses the topic title and the choices are configured below.',
	'AUTOPOLLS_ENABLED' => 'Enable automatic polls',
	'AUTOPOLLS_ENABLED_EXPLAIN' => 'The poll is added when a new topic is saved. In applicable forums, the Poll tab is hidden and the poll cannot be edited manually.',
	'AUTOPOLLS_FORUMS' => 'Applicable forums',
	'AUTOPOLLS_FORUMS_EXPLAIN' => 'Explicitly select the applicable forums. If no forum is selected, the system is automatically disabled as a safety measure. Hold Ctrl (or Cmd) to select several forums.',
	'AUTOPOLLS_POLL' => 'Poll configuration',
	'AUTOPOLLS_POLL_TITLE' => 'Poll question',
	'AUTOPOLLS_POLL_TITLE_EXPLAIN' => 'The question is not entered here: it is set automatically when the topic is saved.',
	'AUTOPOLLS_TOPIC_TITLE_VALUE' => 'New topic title',
	'AUTOPOLLS_POLL_OPTIONS' => 'Available choices',
	'AUTOPOLLS_POLL_OPTIONS_EXPLAIN' => 'One choice per line, at least two. Choices are treated as plain text.',
	'AUTOPOLLS_MAX_ALLOWED' => 'Maximum allowed',
	'AUTOPOLLS_POLL_LENGTH' => 'Poll duration in days',
	'AUTOPOLLS_POLL_LENGTH_EXPLAIN' => 'From 0 to 365 days; 0 means unlimited.',
	'AUTOPOLLS_POLL_LENGTH_INVALID' => 'The poll duration must be between 0 and 365 days.',
	'AUTOPOLLS_POLL_MAX_OPTIONS' => 'Maximum choices per voter',
	'AUTOPOLLS_VOTE_CHANGE' => 'Allow vote changes',
	'AUTOPOLLS_OPTIONS_COUNT' => 'The poll must contain between 2 and %d choices.',
	'AUTOPOLLS_MAX_OPTIONS_INVALID' => 'The number of choices per voter exceeds the available choices.',
	'AUTOPOLLS_FORUM_INVALID' => 'The selection contains a forum in which topics cannot be posted.',
	'AUTOPOLLS_SETTINGS_SAVED' => 'The automatic poll configuration has been saved.',
	'AUTOPOLLS_NO_FORUM_DISABLED' => 'No forum is selected: automatic polls have been disabled.',
));
