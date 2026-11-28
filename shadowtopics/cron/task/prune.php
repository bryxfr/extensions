<?php
/**
 *
 * Shadow Topics extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\shadowtopics\cron\task;

use bryxfr\shadowtopics\repository;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Hourly task: records new redirect links (right after a move) and deletes those older than the lifetime set
 * in the ACP. The task runs again at once while a batch remains.
 */
final class prune extends \phpbb\cron\task\base
{
	/** Interval between two runs, in seconds. */
	public const INTERVAL = 3600;

	/** Lifetime of the links, in days (0: never delete). */
	public const DAYS = 'bryxfr_shadowtopics_days';

	/** Time of the last run (0: run due). */
	public const LAST = 'bryxfr_shadowtopics_last';

	public function __construct(
		private readonly \phpbb\config\config $config,
		private readonly repository $repository
	)
	{
	}

	public function run()
	{
		$now = time();
		$this->config->set(self::LAST, $now, false);
		$busy = $this->repository->record($now) === repository::BATCH;
		$busy = $this->repository->forget_orphans() === repository::BATCH || $busy;
		$days = (int) $this->config[self::DAYS];

		if ($days > 0)
		{
			$busy = $this->repository->prune($now - $days * 86400) === repository::BATCH || $busy;
		}

		if ($busy)
		{
			$this->config->set(self::LAST, 0, false);
		}

		return null;
	}

	public function is_runnable()
	{
		return isset($this->config[self::DAYS], $this->config[self::LAST]);
	}

	public function should_run()
	{
		return time() - (int) $this->config[self::LAST] >= self::INTERVAL;
	}
}
