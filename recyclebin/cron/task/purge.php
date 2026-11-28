<?php
/**
 *
 * Recycle Bin. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\recyclebin\cron\task;

use bryxfr\recyclebin\store;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Hourly purge of items kept longer than the retention period (30 days by default) and settlement of
 * interrupted forum deletions (item pending for more than one hour).
 */
final class purge extends \phpbb\cron\task\base
{
	public const INTERVAL = 3600;

	public function __construct(
		private readonly \phpbb\config\config $config,
		private readonly \phpbb\db\driver\driver_interface $db,
		private readonly store $store,
		private readonly string $table_prefix
	)
	{
	}

	public function run()
	{
		$now = time();
		$this->config->set('bryxfr_recyclebin_purge_last', $now, false);
		$days = min(max(1, (int) ($this->config[store::DAYS_CONFIG] ?? store::DEFAULT_DAYS)), store::MAX_DAYS);

		foreach ($this->store->expired($now - $days * 86400, $now - store::PENDING_DELAY) as $item => $state)
		{
			if ($state === store::PENDING)
			{
				\bryxfr\recyclebin\event\listener::settle($this->store, $this->db, $this->table_prefix, $item);
			}
			else
			{
				$this->store->delete($item);
			}
		}

		return null;
	}

	public function is_runnable()
	{
		return isset($this->config['bryxfr_recyclebin_purge_last']);
	}

	public function should_run()
	{
		return time() - (int) $this->config['bryxfr_recyclebin_purge_last'] >= self::INTERVAL;
	}
}
