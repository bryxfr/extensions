<?php
/**
 *
 * PM Read Receipts extension for phpBB.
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
	'READRECEIPTS'				=> 'Accusés de lecture',
	'READRECEIPTS_READ'			=> 'lu',
	'READRECEIPTS_READ_AT'		=> 'lu le %s',
	'READRECEIPTS_UNREAD'			=> 'pas encore lu',
	'READRECEIPTS_HIDDEN'			=> 'lecture non communiquée',
	'READRECEIPTS_MORE'			=> array(
		1	=> 'et %d autre destinataire',
		2	=> 'et %d autres destinataires',
	),
	'READRECEIPTS_SHARE'			=> 'Partager mes lectures de messages privés',
	'READRECEIPTS_SHARE_EXPLAIN'	=> 'Les expéditeurs voient si et quand vous avez lu leurs messages privés. Sans partage, ils ne voient rien et les heures de lecture déjà notées sont effacées.',
));
