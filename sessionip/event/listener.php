<?php
/**
 *
 * Stable Session extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\sessionip\event;

use bryxfr\sessionip\guard;
use phpbb\cache\driver\driver_interface;
use phpbb\config\config;
use phpbb\db\driver\driver_interface as db_interface;
use phpbb\log\log_interface;
use phpbb\request\request_interface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * phpBB signs out a member whose IP address changes (ip_check setting, ACP > General > Security settings).
 * Right before phpBB checks the session (core.session_ip_after), the new address is written to the session when
 * every safeguard passes (guard::refusal()); phpBB's own check then succeeds. Neither the setting nor the core
 * change, the real address is used everywhere (bans, posts, Who is online), the admin session is dropped (ACP
 * password asked again) and each change is added to the member's log.
 */
class listener implements EventSubscriberInterface
{
	/** @var config */
	protected $config;

	/** @var request_interface */
	protected $request;

	/** @var db_interface */
	protected $db;

	/** @var driver_interface */
	protected $cache;

	/** @var log_interface */
	protected $log;

	public function __construct(config $config, request_interface $request, db_interface $db, driver_interface $cache, log_interface $log)
	{
		$this->config = $config;
		$this->request = $request;
		$this->db = $db;
		$this->cache = $cache;
		$this->log = $log;
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.session_ip_after' => 'keep_session',
		);
	}

	public function keep_session($event)
	{
		$name = (string) $this->config['cookie_name'];
		// Cookie session only: never an id read from the URL (?sid=).
		$session_id = $this->request->variable($name . '_sid', '', false, request_interface::COOKIE);
		$cookie_user = $this->request->variable($name . '_u', 0, false, request_interface::COOKIE);
		$ip = guard::client_ip((string) $event['ip']);
		if ($session_id === '' || $cookie_user <= ANONYMOUS || $ip === false || (int) $this->config['ip_check'] === 0)
		{
			return;
		}

		$result = $this->db->sql_query('SELECT s.*, u.user_type
			FROM ' . SESSIONS_TABLE . ' s, ' . USERS_TABLE . " u
			WHERE s.session_id = '" . $this->db->sql_escape($session_id) . "'
				AND u.user_id = s.session_user_id");
		$session = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$session || (int) $session['session_user_id'] !== $cookie_user
			|| guard::same_ip((string) $session['session_ip'], $ip, (int) $this->config['ip_check']))
		{
			return;
		}

		$now = time();
		$key = '_bryxfr_sessionip_' . sha1($session_id);
		$recent = guard::recent($this->cache->get($key), $now);
		$refusal = guard::refusal($session, array(
			'cookie_user' => $cookie_user,
			'ip' => $ip,
			'browser' => (string) $this->request->header('User-Agent'),
			'ip_check' => (int) $this->config['ip_check'],
			'config' => array(
				'session_length' => (int) $this->config['session_length'],
				'allow_autologin' => (int) $this->config['allow_autologin'],
				'max_autologin_time' => (int) $this->config['max_autologin_time'],
			),
			'now' => $now,
			'recent' => $recent,
		));
		if ($refusal !== '')
		{
			return;
		}

		$this->db->sql_query('UPDATE ' . SESSIONS_TABLE . "
			SET session_ip = '" . $this->db->sql_escape($ip) . "', session_admin = 0
			WHERE session_id = '" . $this->db->sql_escape($session_id) . "'
				AND session_user_id = " . $cookie_user);
		if (!$this->db->sql_affectedrows())
		{
			return;
		}

		$recent[] = $now;
		$this->cache->put($key, $recent, 3600);
		$this->log->add('user', $cookie_user, $ip, 'LOG_SESSIONIP_CHANGED', $now, array(
			'reportee_id' => $cookie_user,
			(string) $session['session_ip'],
			$ip,
		));
	}
}
