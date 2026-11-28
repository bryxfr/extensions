<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2016, paul999, https://www.phpbbextensions.io
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\mentions;

/**
 * The mention notification type is enabled, disabled and purged with the extension.
 */
class ext extends \phpbb\extension\base
{
	/** Notification type of the extension (service id). */
	const NOTIFICATION = 'bryxfr.mentions.notification.type.mention';

	/**
	 * Requires PHP 8.1 (fn, ??=, typed properties, str_contains).
	 */
	public function is_enableable()
	{
		return PHP_VERSION_ID >= 80100;
	}

	public function enable_step($old_state)
	{
		$state = parent::enable_step($old_state);
		if ($state === false)
		{
			$this->container->get('notification_manager')->enable_notifications(self::NOTIFICATION);
		}

		return $state;
	}

	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->container->get('notification_manager')->disable_notifications(self::NOTIFICATION);

			return 'notifications';
		}

		return parent::disable_step($old_state);
	}

	public function purge_step($old_state)
	{
		$state = parent::purge_step($old_state);
		if ($state === false)
		{
			$db = $this->container->get('dbal.conn');
			$result = $db->sql_query('SELECT notification_type_id FROM ' . NOTIFICATION_TYPES_TABLE . " WHERE notification_type_name = '" . $db->sql_escape(self::NOTIFICATION) . "'");
			$type = (int) $db->sql_fetchfield('notification_type_id');
			$db->sql_freeresult($result);

			if ($type)
			{
				$db->sql_query('DELETE FROM ' . NOTIFICATIONS_TABLE . ' WHERE notification_type_id = ' . $type);
				$db->sql_query('DELETE FROM ' . NOTIFICATION_TYPES_TABLE . ' WHERE notification_type_id = ' . $type);
			}
			$db->sql_query('DELETE FROM ' . USER_NOTIFICATIONS_TABLE . " WHERE item_type = '" . $db->sql_escape(self::NOTIFICATION) . "'");
			$this->container->get('cache')->destroy('notification_type_ids');
		}

		return $state;
	}
}
