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
	'ACP_RECYCLEBIN_EXPLAIN'		=> 'Anything permanently deleted (topics, posts, attachments, private messages, forums and categories) is kept here for %d days, then erased. Deleted members never go to the recycle bin.',
	'ACP_RECYCLEBIN_ITEM'			=> 'Item',
	'ACP_RECYCLEBIN_DELETED_BY'		=> 'Deleted by',
	'ACP_RECYCLEBIN_EXPIRES'		=> 'Erased on',
	'ACP_RECYCLEBIN_COUNT'			=> array(1 => '%d item', 2 => '%d items'),
	'ACP_RECYCLEBIN_RESTORE'		=> 'Restore',
	'ACP_RECYCLEBIN_DELETE'			=> 'Erase',
	'ACP_RECYCLEBIN_EMPTY'			=> 'The recycle bin is empty.',
	'ACP_RECYCLEBIN_TYPE_TOPIC'		=> 'Topic',
	'ACP_RECYCLEBIN_TYPE_POST'		=> 'Post',
	'ACP_RECYCLEBIN_TYPE_ATTACHMENT'	=> 'Attachment',
	'ACP_RECYCLEBIN_TYPE_PM'		=> 'Private messages',
	'ACP_RECYCLEBIN_TYPE_FORUM'		=> 'Forum',
	'ACP_RECYCLEBIN_LABEL'			=> '%1$s “%2$s”',
	'ACP_RECYCLEBIN_PM_LABEL'		=> 'Private messages of %s',
	'ACP_RECYCLEBIN_RESTORE_CONFIRM'	=> 'Restore %s?',
	'ACP_RECYCLEBIN_DELETE_CONFIRM'	=> 'Permanently erase %s? This cannot be undone.',
	'ACP_RECYCLEBIN_RESTORED'		=> 'The item has been restored.',
	'ACP_RECYCLEBIN_DELETED'		=> 'The item has been permanently erased.',
	'ACP_RECYCLEBIN_NOT_FOUND'		=> 'This item is no longer in the recycle bin.',
	'ACP_RECYCLEBIN_SETTINGS'		=> 'Retention',
	'ACP_RECYCLEBIN_DAYS'			=> 'Retention period',
	'ACP_RECYCLEBIN_DAYS_EXPLAIN'	=> 'From 1 to %d days. After that, the item is permanently erased.',
	'RECYCLEBIN_ERROR_PRESENT'		=> 'This item is already on the board.',
	'RECYCLEBIN_ERROR_TOPIC'		=> 'The topic of this post no longer exists: restore the topic first.',
	'RECYCLEBIN_ERROR_FORUM'		=> 'The forum of this item no longer exists: restore the forum first.',
	'RECYCLEBIN_ERROR_PARENT'		=> 'The post of this attachment no longer exists: restore the post first.',
	'RECYCLEBIN_ERROR_RECIPIENT'	=> 'The member of these private messages no longer exists.',
));
