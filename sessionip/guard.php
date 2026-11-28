<?php
/**
 *
 * Stable Session extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\sessionip;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Safeguards without database access: any failed check leaves the decision to phpBB.
 */
class guard
{
	/** Address changes accepted per session and per hour. */
	const MAX_PER_HOUR = 10;

	/**
	 * Last valid address of REMOTE_ADDR, as in phpBB's session_begin(); false if none.
	 */
	public static function client_ip(string $remote_addr)
	{
		$found = false;
		foreach (explode(' ', trim(preg_replace('# {2,}#', ' ', str_replace(',', ' ', $remote_addr)))) as $ip)
		{
			$ip = phpbb_ip_normalise($ip);
			if ($ip === false)
			{
				break;
			}
			$found = $ip;
		}

		return $found;
	}

	/** Same address split as phpBB's check (ip_check setting). */
	public static function same_ip(string $session_ip, string $ip, int $ip_check): bool
	{
		if (strpos($ip, ':') !== false && strpos($session_ip, ':') !== false)
		{
			return short_ipv6($session_ip, $ip_check) === short_ipv6($ip, $ip_check);
		}

		return implode('.', array_slice(explode('.', $session_ip), 0, $ip_check)) === implode('.', array_slice(explode('.', $ip), 0, $ip_check));
	}

	/** Browser compared as phpBB does, but always, even when the browser check is off. */
	public static function same_browser(string $session_browser, string $browser): bool
	{
		$browser = trim(strtolower(substr($browser, 0, 149)));

		return $browser !== '' && trim(strtolower(substr($session_browser, 0, 149))) === $browser;
	}

	/** Session still within its lifetime, with phpBB's rules. */
	public static function alive(array $session, array $config, int $now): bool
	{
		if (empty($session['session_autologin']))
		{
			return (int) $session['session_time'] >= $now - ((int) $config['session_length'] + 60);
		}

		return !empty($config['allow_autologin'])
			&& (empty($config['max_autologin_time']) || (int) $session['session_time'] >= $now - (86400 * (int) $config['max_autologin_time']) + 60);
	}

	/**
	 * Reason for refusal, or an empty string if the session may take the new address.
	 *
	 * $session: session row (session_*) and the account's user_type.
	 * $context: cookie_user, ip, browser, ip_check, config, now, recent (times of the changes already accepted
	 * for this session).
	 */
	public static function refusal(array $session, array $context): string
	{
		if (!$session)
		{
			return 'no_session';
		}
		if ((int) $context['cookie_user'] <= ANONYMOUS || (int) $session['session_user_id'] !== (int) $context['cookie_user'])
		{
			return 'user';
		}
		if (!in_array((int) $session['user_type'], array(USER_NORMAL, USER_FOUNDER), true))
		{
			return 'user_type';
		}
		if (self::same_ip((string) $session['session_ip'], (string) $context['ip'], (int) $context['ip_check']))
		{
			return 'same_ip';
		}
		if (!self::same_browser((string) $session['session_browser'], (string) $context['browser']))
		{
			return 'browser';
		}
		if (!self::alive($session, $context['config'], (int) $context['now']))
		{
			return 'expired';
		}
		if (count(self::recent($context['recent'], (int) $context['now'])) >= self::MAX_PER_HOUR)
		{
			return 'limit';
		}

		return '';
	}

	/** Changes of the last hour. */
	public static function recent($times, int $now): array
	{
		return array_values(array_filter(is_array($times) ? $times : array(), static fn ($time): bool => is_int($time) && $time > $now - 3600));
	}
}
