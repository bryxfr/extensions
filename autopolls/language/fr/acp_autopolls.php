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
	'ACP_AUTOPOLLS_TITLE' => 'Sondages automatiques',
	'ACP_AUTOPOLLS_EXPLAIN' => 'Ajoute automatiquement un sondage lors de la création d’un sujet. La question reprend le titre du sujet et les choix sont définis ci-dessous.',
	'AUTOPOLLS_ENABLED' => 'Activer les sondages automatiques',
	'AUTOPOLLS_ENABLED_EXPLAIN' => 'Le sondage est ajouté au moment où un nouveau sujet est enregistré. Dans les forums concernés, l’onglet Sondage est masqué et le sondage ne peut pas être modifié manuellement.',
	'AUTOPOLLS_FORUMS' => 'Forums concernés',
	'AUTOPOLLS_FORUMS_EXPLAIN' => 'Sélectionnez explicitement les forums concernés. Si aucun forum n’est sélectionné, le système est automatiquement désactivé par sécurité. Maintenez Ctrl (ou Cmd) pour en sélectionner plusieurs.',
	'AUTOPOLLS_POLL' => 'Configuration du sondage',
	'AUTOPOLLS_POLL_TITLE' => 'Question du sondage',
	'AUTOPOLLS_POLL_TITLE_EXPLAIN' => 'La question n’est pas saisie ici : elle est définie automatiquement lors de l’enregistrement.',
	'AUTOPOLLS_TOPIC_TITLE_VALUE' => 'Titre du nouveau sujet',
	'AUTOPOLLS_POLL_OPTIONS' => 'Choix proposés',
	'AUTOPOLLS_POLL_OPTIONS_EXPLAIN' => 'Un choix par ligne, au minimum deux. Le texte est traité comme du texte simple.',
	'AUTOPOLLS_MAX_ALLOWED' => 'Maximum autorisé',
	'AUTOPOLLS_POLL_LENGTH' => 'Durée du sondage en jours',
	'AUTOPOLLS_POLL_LENGTH_EXPLAIN' => 'De 0 à 365 jours ; 0 signifie sans limite de durée.',
	'AUTOPOLLS_POLL_LENGTH_INVALID' => 'La durée du sondage doit être comprise entre 0 et 365 jours.',
	'AUTOPOLLS_POLL_MAX_OPTIONS' => 'Nombre maximal de choix par votant',
	'AUTOPOLLS_VOTE_CHANGE' => 'Autoriser la modification du vote',
	'AUTOPOLLS_OPTIONS_COUNT' => 'Le sondage doit contenir entre 2 et %d choix.',
	'AUTOPOLLS_MAX_OPTIONS_INVALID' => 'Le nombre de choix par votant dépasse le nombre de choix proposés.',
	'AUTOPOLLS_FORUM_INVALID' => 'La sélection contient un forum dans lequel les sujets ne peuvent pas être publiés.',
	'AUTOPOLLS_SETTINGS_SAVED' => 'La configuration des sondages automatiques a été enregistrée.',
	'AUTOPOLLS_NO_FORUM_DISABLED' => 'Aucun forum n’est sélectionné : les sondages automatiques ont été désactivés.',
));
