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
	'EMAILLOGIN_LABEL_1' => 'Username or email address',
	'EMAILLOGIN_LABEL_2' => 'Email address',
	'EMAILLOGIN_ERROR_0' => 'The username or password is incorrect. Please check them and try again. If you continue to have problems please contact the %sBoard Administrator%s.',
	'EMAILLOGIN_ERROR_1' => 'The username, email address or password is incorrect. Please check them and try again. If you continue to have problems please contact the %sBoard Administrator%s.',
	'EMAILLOGIN_ERROR_2' => 'The email address or password is incorrect. Please check them and try again. If you continue to have problems please contact the %sBoard Administrator%s.',
));
