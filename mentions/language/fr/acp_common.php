<?php
/**
 *
 * Simple mentions. An extension for the phpBB Forum Software package.
 * French translation by Galixte (http://www.galixte.com)
 *
 * @copyright (c) 2016, paul999, <https://www.phpbbextensions.io>
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

/**
 * DO NOT CHANGE
 */
if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

// DEVELOPERS PLEASE NOTE
//
// All language files should use UTF-8 as their encoding and the files must not contain a BOM.
//
// Placeholders can now contain order information, e.g. instead of
// 'Page %s of %s' you can (and should) write 'Page %1$s of %2$s', this allows
// translators to re-order the output of data while ensuring it remains correct
//
// You do not need this where single placeholders are used, e.g. 'Message %d' is fine
// equally where a string contains only two placeholders which are used to wrap text
// in a url you again do not need to specify an order e.g., 'Click %sHERE%s' is fine
//
// Some characters you may want to copy&paste:
// ’ « » “ ” …
//

$lang = array_merge($lang, array(
	'MENTION_LENGTH'				=> 'Longueur minimale du texte pour afficher les suggestions de membres à mentionner',
	'MENTION_LENGTH_EXPLAIN'		=> 'Nombre minimum de caractères à saisir après « @ » avant d’afficher la liste des membres à mentionner. Pour les forums volumineux, il est recommandé d’augmenter cette valeur.',
	'MENTION_MAX_RESULTS'			=> 'Nombre maximal de suggestions',
	'MENTION_MAX_RESULTS_EXPLAIN'	=> 'Nombre maximal de membres proposés dans la liste. Pour les forums volumineux, il est recommandé de réduire cette valeur.',
	'MENTION_MAX_PER_POST'			=> 'Membres mentionnés au plus par message',
	'MENTION_MAX_PER_POST_EXPLAIN'	=> 'Au-delà, les « @pseudo » suivants restent du simple texte et ne notifient personne (1 à 50).',
	'MENTION_MAX_PER_HOUR'			=> 'Membres notifiés au plus par heure pour un même auteur',
	'MENTION_MAX_PER_HOUR_EXPLAIN'	=> 'Protection contre les abus : au-delà, les mentions restent affichées mais ne notifient plus personne jusqu’à l’heure suivante (1 à 1000).',
));
