<?php
/**
 *
 * Email login. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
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
	'EMAILLOGIN_MODE' => 'Login identifier',
	'EMAILLOGIN_MODE_EXPLAIN' => 'What members enter to log in to the board. Re-authenticating to the administration control panel always asks for the username. An account whose email address is shared with another account logs in with its username.',
	'EMAILLOGIN_MODE_0' => 'Username',
	'EMAILLOGIN_MODE_1' => 'Username or email address',
	'EMAILLOGIN_MODE_2' => 'Email address',
	'EMAILLOGIN_MODE_INVALID' => 'The selected login identifier is not valid.',
	'EMAILLOGIN_EMAIL_REUSE' => 'Logging in by email address only first requires “Allow email address re-use” to be set to No (General › User registration settings).',
	'EMAILLOGIN_SHARED' => array(
		1 => 'Logging in by email address only is not possible: %d email address is shared by several accounts. Fix it in user management.',
		2 => 'Logging in by email address only is not possible: %d email addresses are shared by several accounts. Fix them in user management.',
	),
));
