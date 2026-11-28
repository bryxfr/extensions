<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 * Based on phpBB mentions by paul999.
 *
 * @copyright (c) 2016, paul999, https://www.phpbbextensions.io
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\mentions\controller;

use phpbb\auth\auth;
use phpbb\config\config;
use phpbb\db\driver\driver_interface;
use phpbb\exception\http_exception;
use phpbb\request\request_interface;
use phpbb\user;
use bryxfr\mentions\rate_limiter;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Mention suggestions: active members whose username starts with the input, with their avatar and colour; bounded
 * results and per-member rate limit.
 */
class main
{
	/** Maximum suggestions returned, whatever the setting. */
	const MAX_RESULTS = 50;

	/** Maximum input length (that of a username). */
	const MAX_QUERY = 60;

	/** Link hash name of the suggestion URL (generate_link_hash). */
	const LINK_HASH = 'bryxfr_mentions';

	/**
	 * @var user
	 */
	protected $user;

	/**
	 * @var driver_interface
	 */
	private $db;

	/**
	 * @var auth
	 */
	private $auth;

	/**
	 * @var request_interface
	 */
	private $request;

	/**
	 * @var config
	 */
	private $config;

	/**
	 * @var rate_limiter
	 */
	private $rate_limiter;

	/**
	 * Constructor
	 *
	 * @param user $user
	 * @param driver_interface $db
	 * @param auth $auth
	 * @param request_interface $request
	 * @param config $config
	 * @param \phpbb\cache\driver\driver_interface|null $cache Rate limit cache
	 */
	public function __construct(user $user, driver_interface $db, auth $auth, request_interface $request, config $config, $cache = null)
	{
		$this->user = $user;
		$this->db = $db;
		$this->auth = $auth;
		$this->request = $request;
		$this->config = $config;
		$this->rate_limiter = new rate_limiter($cache);
	}

	/**
	 * Editor suggestion URL: link hash (generate_link_hash) required, then search.
	 */
	public function suggest() : JsonResponse
	{
		if (!check_link_hash($this->request->variable('hash', ''), self::LINK_HASH))
		{
			throw new http_exception(403, 'FORM_INVALID');
		}

		return $this->handle();
	}

	/**
	 * Members matching the "q" input.
	 *
	 * @return JsonResponse A Symfony Response object
	 */
	public function handle() : JsonResponse
	{
		if ($this->user->data['user_id'] == ANONYMOUS || $this->user->data['is_bot'] || !$this->auth->acl_get('u_bryxfr_mention'))
		{
			throw new http_exception(401);
		}

		if (!$this->rate_limiter->allow((int) $this->user->data['user_id']))
		{
			// Extension language, not loaded on every page: rate limit message.
			$this->user->add_lang_ext('bryxfr/mentions', 'common');
			throw new http_exception(429, 'MENTIONS_RATE_LIMIT');
		}
		$name = utf8_clean_string(utf8_substr($this->request->variable('q', '', true), 0, self::MAX_QUERY));

		if ($name === '' || utf8_strlen($name) < max(1, (int) $this->config['bryxfr_mentions_minlength']))
		{
			return new JsonResponse([]);
		}
		$limit = min(self::MAX_RESULTS, max(1, (int) $this->config['bryxfr_mentions_maxresults']));
		$return = [];

		// Visible members: active accounts (neither inactive nor bots), only with the permission to view profiles.
		if ($this->auth->acl_gets('u_viewprofile', 'a_user', 'a_useradd', 'a_userdel'))
		{
			$sql = 'SELECT user_id, username, user_colour, user_avatar, user_avatar_type, user_avatar_width, user_avatar_height
				FROM ' . USERS_TABLE . '
				WHERE user_id <> ' . ANONYMOUS . '
					AND ' . $this->db->sql_in_set('user_type', [USER_NORMAL, USER_FOUNDER]) . '
					AND username_clean ' . $this->db->sql_like_expression($name . $this->db->get_any_char()) . '
				ORDER BY username_clean';
			$result = $this->db->sql_query_limit($sql, $limit);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$return[] = [
					'key'		=> $row['username'],
					'value'		=> $row['username'],
					'user_id'	=> (int) $row['user_id'],
					'colour'	=> preg_match('/\A[0-9a-f]{3}(?:[0-9a-f]{3})?\z/i', (string) $row['user_colour']) ? (string) $row['user_colour'] : '',
					'avatar'	=> $this->avatar($row),
				];
			}
			$this->db->sql_freeresult($result);
		}

		return new JsonResponse($return);
	}

	/**
	 * Absolute URL of the member's avatar (empty without avatar or if avatars are disabled): the list is shown on
	 * another page than this URL, a relative URL would not be valid there.
	 */
	protected function avatar(array $row) : string
	{
		if (!function_exists('phpbb_get_user_avatar') || empty($row['user_avatar']))
		{
			return '';
		}
		$html = (string) phpbb_get_user_avatar($row, 'USER_AVATAR', false, false);

		if (!preg_match('/\ssrc="([^"]+)"/', $html, $match))
		{
			return '';
		}
		$src = htmlspecialchars_decode($match[1], ENT_COMPAT);

		if (preg_match('#\A(?:https?:)?//#i', $src))
		{
			return $src;
		}

		return generate_board_url() . '/' . preg_replace('#\A(?:\.{1,2}/)+#', '', ltrim($src, '/'));
	}
}
