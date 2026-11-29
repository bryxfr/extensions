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
	'SHADOW_TOPICS_DAYS'			=> 'Durée de vie des liens des sujets déplacés',
	'SHADOW_TOPICS_DAYS_EXPLAIN'	=> 'Le lien de redirection laissé à l’ancien emplacement d’un sujet déplacé est supprimé automatiquement après ce nombre de jours. phpBB ne laisse ce lien que si « Conserver sur place une redirection vers le sujet » est cochée lors du déplacement. Mettre 0 pour ne jamais le supprimer.',
));
