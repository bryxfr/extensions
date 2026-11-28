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
	'EMAILLOGIN_MODE' => 'Identifiant de connexion',
	'EMAILLOGIN_MODE_EXPLAIN' => 'Ce que les membres saisissent pour se connecter au forum. La reconnexion à l’administration demande toujours le nom d’utilisateur. Un compte dont l’adresse e-mail est partagée avec un autre compte se connecte avec son nom d’utilisateur.',
	'EMAILLOGIN_MODE_0' => 'Nom d’utilisateur',
	'EMAILLOGIN_MODE_1' => 'Nom d’utilisateur ou adresse e-mail',
	'EMAILLOGIN_MODE_2' => 'Adresse e-mail',
	'EMAILLOGIN_MODE_INVALID' => 'L’identifiant de connexion choisi n’est pas valide.',
	'EMAILLOGIN_EMAIL_REUSE' => 'La connexion par adresse e-mail seule demande d’abord de régler « Autoriser les adresses e-mail identiques » sur Non (Général › Paramètres des inscriptions).',
	'EMAILLOGIN_SHARED' => array(
		1 => 'La connexion par adresse e-mail seule est impossible : %d adresse e-mail est partagée par plusieurs comptes. Corrigez-la dans la gestion des utilisateurs.',
		2 => 'La connexion par adresse e-mail seule est impossible : %d adresses e-mail sont partagées par plusieurs comptes. Corrigez-les dans la gestion des utilisateurs.',
	),
));
