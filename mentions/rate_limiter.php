<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

declare(strict_types=1);

namespace bryxfr\mentions;

/**
 * Mention rate limits, counted in the phpBB cache (one entry per member and period, expiring by itself): editor
 * searches per minute, members notified per hour by the same author. Without a cache, no limit applies.
 */
final class rate_limiter
{
	/** Searches allowed per member and minute (input is already debounced in the browser). */
	public const PER_MINUTE = 40;

	/** @var object|null phpBB cache driver (get, put). */
	private $cache;

	private int $limit;

	private int $period;

	private string $name;

	/**
	 * @param object|null $cache phpBB cache driver
	 * @param int $limit Units allowed per period
	 * @param int $period Period length, in seconds
	 * @param string $name Counter name (cache key)
	 */
	public function __construct($cache, int $limit = self::PER_MINUTE, int $period = 60, string $name = 'rate')
	{
		$this->cache = $cache;
		$this->limit = max(1, $limit);
		$this->period = max(1, $period);
		$this->name = preg_replace('/[^a-z0-9_]/', '', $name) ?: 'rate';
	}

	/** Request allowed and counted; false beyond the limit of the current period. */
	public function allow(int $user_id, ?int $now = null): bool
	{
		return $this->take($user_id, 1, $now) === 1;
	}

	/**
	 * Units granted out of those wanted (0 beyond the limit of the current period), and counted. The counter is read
	 * and written under a file lock specific to the board and counter, so that concurrent requests do not exceed the
	 * limit; if locking fails, the counter is used without a lock.
	 */
	public function take(int $user_id, int $wanted, ?int $now = null): int
	{
		if ($wanted < 1)
		{
			return 0;
		}

		if ($this->cache === null)
		{
			return $wanted;
		}
		$slot = intdiv($now ?? time(), $this->period);
		$key = '_bryxfr_mentions_' . $this->name . '_' . $user_id . '_' . $slot;
		$lock = @fopen(sys_get_temp_dir() . '/bryxfr-mentions-' . $this->name . '-' . md5(__DIR__) . '.lock', 'c');
		$locked = $lock !== false && flock($lock, LOCK_EX);

		try
		{
			$count = (int) $this->cache->get($key);
			$granted = max(0, min($wanted, $this->limit - $count));

			if ($granted)
			{
				$this->cache->put($key, $count + $granted, 2 * $this->period);
			}
		}
		finally
		{
			if ($locked)
			{
				flock($lock, LOCK_UN);
			}

			if ($lock !== false)
			{
				fclose($lock);
			}
		}

		return $granted;
	}
}
