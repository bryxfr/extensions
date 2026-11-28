<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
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
	'ACP_RECYCLEBIN_EXPLAIN'		=> 'Ce qui est supprimé définitivement (sujets, messages, pièces jointes, messages privés, forums et catégories) est gardé ici %d jours, puis effacé. Les membres supprimés n’y passent jamais.',
	'ACP_RECYCLEBIN_ITEM'			=> 'Élément',
	'ACP_RECYCLEBIN_DELETED_BY'		=> 'Supprimé par',
	'ACP_RECYCLEBIN_EXPIRES'		=> 'Effacé le',
	'ACP_RECYCLEBIN_COUNT'			=> array(1 => '%d élément', 2 => '%d éléments'),
	'ACP_RECYCLEBIN_RESTORE'		=> 'Restaurer',
	'ACP_RECYCLEBIN_DELETE'			=> 'Effacer',
	'ACP_RECYCLEBIN_EMPTY'			=> 'La corbeille est vide.',
	'ACP_RECYCLEBIN_TYPE_TOPIC'		=> 'Sujet',
	'ACP_RECYCLEBIN_TYPE_POST'		=> 'Message',
	'ACP_RECYCLEBIN_TYPE_ATTACHMENT'	=> 'Pièce jointe',
	'ACP_RECYCLEBIN_TYPE_PM'		=> 'Messages privés',
	'ACP_RECYCLEBIN_TYPE_FORUM'		=> 'Forum',
	'ACP_RECYCLEBIN_LABEL'			=> '%1$s « %2$s »',
	'ACP_RECYCLEBIN_PM_LABEL'		=> 'Messages privés de %s',
	'ACP_RECYCLEBIN_RESTORE_CONFIRM'	=> 'Restaurer %s ?',
	'ACP_RECYCLEBIN_DELETE_CONFIRM'	=> 'Effacer définitivement %s ? Cette action est irréversible.',
	'ACP_RECYCLEBIN_RESTORED'		=> 'L’élément a été restauré.',
	'ACP_RECYCLEBIN_DELETED'		=> 'L’élément a été effacé définitivement.',
	'ACP_RECYCLEBIN_NOT_FOUND'		=> 'Cet élément n’est plus dans la corbeille.',
	'ACP_RECYCLEBIN_SETTINGS'		=> 'Conservation',
	'ACP_RECYCLEBIN_DAYS'			=> 'Durée de conservation',
	'ACP_RECYCLEBIN_DAYS_EXPLAIN'	=> 'De 1 à %d jours. Passé ce délai, l’élément est effacé définitivement.',
	'RECYCLEBIN_ERROR_PRESENT'		=> 'Cet élément est déjà présent sur le forum.',
	'RECYCLEBIN_ERROR_TOPIC'		=> 'Le sujet de ce message n’existe plus : restaurez d’abord le sujet.',
	'RECYCLEBIN_ERROR_FORUM'		=> 'Le forum de cet élément n’existe plus : restaurez d’abord le forum.',
	'RECYCLEBIN_ERROR_PARENT'		=> 'Le message de cette pièce jointe n’existe plus : restaurez d’abord le message.',
	'RECYCLEBIN_ERROR_RECIPIENT'	=> 'Le membre de ces messages privés n’existe plus.',
));
