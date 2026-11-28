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
	'READRECEIPTS'				=> 'Read receipts',
	'READRECEIPTS_READ'			=> 'read',
	'READRECEIPTS_READ_AT'		=> 'read on %s',
	'READRECEIPTS_UNREAD'			=> 'not read yet',
	'READRECEIPTS_HIDDEN'			=> 'read status not shared',
	'READRECEIPTS_MORE'			=> array(
		1	=> 'and %d other recipient',
		2	=> 'and %d other recipients',
	),
	'READRECEIPTS_SHARE'			=> 'Share when I read private messages',
	'READRECEIPTS_SHARE_EXPLAIN'	=> 'Senders see whether and when you read their private messages. When not shared, they see nothing and read times already recorded are erased.',
));
