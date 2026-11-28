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
	'EMAILLOGIN_LABEL_1' => 'Nom d’utilisateur ou adresse e-mail',
	'EMAILLOGIN_LABEL_2' => 'Adresse e-mail',
	'EMAILLOGIN_ERROR_0' => 'Le nom d’utilisateur ou le mot de passe est incorrect. Vérifiez-les et réessayez. Si le problème persiste, contactez un %sadministrateur du forum%s.',
	'EMAILLOGIN_ERROR_1' => 'L’identifiant ou le mot de passe est incorrect. Vérifiez-les et réessayez. Si le problème persiste, contactez un %sadministrateur du forum%s.',
	'EMAILLOGIN_ERROR_2' => 'L’adresse e-mail ou le mot de passe est incorrect. Vérifiez-les et réessayez. Si le problème persiste, contactez un %sadministrateur du forum%s.',
));
