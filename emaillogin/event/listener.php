<?php
/**
 *
 * Email login. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\emaillogin\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Login by email address. Before authentication (core.login_box_before), the entered identifier is mapped to the
 * username of the account with that email address: phpBB's db provider then counts attempts on that account
 * (CAPTCHA, per-IP limit) and two-factor authentication validates the session as for any login. An unknown address,
 * or one shared by several accounts, opens no account; in "email address" mode, an entered username cannot match
 * any account (double quotes are not allowed in usernames, validate_username).
 * Failure: one common message, whether the account exists or not. ACP re-authentication keeps the username.
 */
class listener implements EventSubscriberInterface
{
	/** Username only (phpBB behaviour). */
	const MODE_USERNAME = 0;

	/** Username or email address. */
	const MODE_BOTH = 1;

	/** Email address only. */
	const MODE_EMAIL = 2;

	const CONFIG = 'bryxfr_emaillogin_mode';

	/** @var \phpbb\config\config */
	protected $config;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\request\request_interface */
	protected $request;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	public function __construct(\phpbb\config\config $config, \phpbb\db\driver\driver_interface $db, \phpbb\request\request_interface $request,
		\phpbb\user $user, \phpbb\template\template $template, \phpbb\language\language $language, string $root_path, string $php_ext)
	{
		$this->config = $config;
		$this->db = $db;
		$this->request = $request;
		$this->user = $user;
		$this->template = $template;
		$this->language = $language;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.login_box_before' => 'resolve',
			'core.login_box_failed' => 'login_failed',
			'core.login_box_modify_template_data' => 'login_form',
			'core.index_modify_page_title' => 'quick_login',
			'core.viewforum_modify_page_title' => 'quick_login',
			'core.acp_board_config_edit_add' => 'acp_options',
			'core.validate_config_variable' => 'acp_validate',
		);
	}

	/** Mode chosen by the administrator (missing or invalid setting: username only). */
	public function mode(): int
	{
		$mode = (int) ($this->config[self::CONFIG] ?? self::MODE_USERNAME);

		return in_array($mode, array(self::MODE_BOTH, self::MODE_EMAIL), true) ? $mode : self::MODE_USERNAME;
	}

	/** Maps the entered identifier to the username before phpBB authentication (not for ACP re-authentication); same condition as login_box(), login=external included. */
	public function resolve($event): void
	{
		$mode = $this->mode();

		if ($mode === self::MODE_USERNAME || !empty($event['admin']) || !($this->request->is_set_post('login') || ($this->request->is_set('login') && $this->request->variable('login', '') === 'external')))
		{
			return;
		}
		$input = $this->request->variable('username', '', true);

		if ($input === '')
		{
			return;
		}
		$is_email = str_contains($input, '@');

		// Both: an existing username keeps priority, as without the extension.
		if ($mode === self::MODE_BOTH && (!$is_email || $this->username_exists($input)))
		{
			return;
		}
		$username = $is_email ? $this->username_by_email($input) : '';

		// Unknown or shared address: nothing to change in "both" mode (phpBB fails); in "email address" mode,
		// make the identifier impossible to match, the attempt still being counted per IP.
		if ($username === '' && $mode === self::MODE_BOTH)
		{
			return;
		}
		$value = ($username !== '') ? $username : '"' . utf8_substr(htmlspecialchars_decode($input, ENT_COMPAT), 0, 100);

		// variable() escapes the value again: give it back as typed in the form.
		$this->request->overwrite('username', $value, \phpbb\request\request_interface::POST);
		$this->request->overwrite('username', $value, \phpbb\request\request_interface::REQUEST);
	}

	/** Failure: same message for an unknown account and a wrong password. */
	public function login_failed($event): void
	{
		$result = $event['result'];

		if (!in_array($result['error_msg'] ?? '', array('LOGIN_ERROR_USERNAME', 'LOGIN_ERROR_PASSWORD'), true))
		{
			return;
		}
		$this->language->add_lang('emaillogin', 'bryxfr/emaillogin');
		$event['err'] = $this->language->lang('EMAILLOGIN_ERROR_' . $this->mode(),
			'<a href="' . append_sid($this->root_path . 'memberlist.' . $this->php_ext, 'mode=contactadmin') . '">', '</a>');
	}

	/** Login form (ucp.php?mode=login and restricted pages): field label according to the mode. */
	public function login_form($event): void
	{
		if (empty($event['admin']))
		{
			$this->label();
		}
	}

	/** Quick login on the index and forums, for guests. */
	public function quick_login(): void
	{
		if (empty($this->user->data['is_registered']))
		{
			$this->label();
		}
	}

	/**
	 * ACP: mode setting before "Allow persistent logins" (General > Security settings);
	 * User registration settings: email address re-use hidden in email-only mode.
	 */
	public function acp_options($event): void
	{
		if ($event['mode'] === 'registration' && $this->mode() === self::MODE_EMAIL)
		{
			$display_vars = $event['display_vars'];
			unset($display_vars['vars']['allow_emailreuse']);
			$event['display_vars'] = $display_vars;
		}

		if ($event['mode'] !== 'security' || !isset($event['display_vars']['vars']['allow_autologin']))
		{
			return;
		}
		$options = array(
			self::CONFIG => array('lang' => 'EMAILLOGIN_MODE', 'validate' => 'emaillogin_mode', 'type' => 'select',
				'function' => array($this, 'select_mode'), 'params' => array('{CONFIG_VALUE}'), 'explain' => true),
		);
		$event->update_subarray('display_vars', 'vars', phpbb_insert_config_array($event['display_vars']['vars'], $options, array('before' => 'allow_autologin')));
	}

	/** Mode options in the ACP. */
	public function select_mode($value): string
	{
		$options = '';

		foreach (array(self::MODE_USERNAME, self::MODE_BOTH, self::MODE_EMAIL) as $mode)
		{
			$options .= '<option value="' . $mode . '"' . (((int) $value === $mode) ? ' selected="selected"' : '') . '>'
				. $this->language->lang('EMAILLOGIN_MODE_' . $mode) . '</option>';
		}

		return $options;
	}

	/**
	 * Mode check: email-only refused while addresses are shared by several accounts (they could no longer log in)
	 * or while their re-use is allowed at registration.
	 */
	public function acp_validate($event): void
	{
		if ($event['config_name'] !== self::CONFIG)
		{
			return;
		}
		$value = (string) ($event['cfg_array'][self::CONFIG] ?? '');
		$error = $event['error'];

		if (!in_array($value, array((string) self::MODE_USERNAME, (string) self::MODE_BOTH, (string) self::MODE_EMAIL), true))
		{
			$error[] = $this->language->lang('EMAILLOGIN_MODE_INVALID');
		}
		else if ((int) $value === self::MODE_EMAIL)
		{
			if (!empty($this->config['allow_emailreuse']))
			{
				$error[] = $this->language->lang('EMAILLOGIN_EMAIL_REUSE');
			}
			$shared = $this->shared_emails();

			if ($shared)
			{
				$error[] = $this->language->lang('EMAILLOGIN_SHARED', $shared);
			}
		}
		$event['error'] = $error;
	}

	/** Identifier field label (the L_USERNAME variable overrides phpBB's text). */
	protected function label(): void
	{
		$mode = $this->mode();

		if ($mode === self::MODE_USERNAME)
		{
			return;
		}
		$this->language->add_lang('emaillogin', 'bryxfr/emaillogin');
		$this->template->assign_var('L_USERNAME', $this->language->lang('EMAILLOGIN_LABEL_' . $mode));
	}

	/** Existing username (input escaped by phpBB, as the stored name). */
	protected function username_exists(string $input): bool
	{
		$sql = 'SELECT user_id
			FROM ' . USERS_TABLE . "
			WHERE username_clean = '" . $this->db->sql_escape(utf8_clean_string($input)) . "'";
		$result = $this->db->sql_query_limit($sql, 1);
		$found = (bool) $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $found;
	}

	/**
	 * Unescaped username of the only account (bots and guest excluded) with this address; empty otherwise.
	 * Direct equality (user_email index, utf8_bin tables): lower-case address as phpBB stores it, or as entered
	 * for an old address stored with upper-case letters.
	 */
	protected function username_by_email(string $email): string
	{
		$sql = 'SELECT username
			FROM ' . USERS_TABLE . '
			WHERE ' . $this->db->sql_in_set('user_email', array_values(array_unique(array(strtolower($email), $email)))) . '
				AND user_type <> ' . USER_IGNORE;
		$result = $this->db->sql_query_limit($sql, 2);
		$rows = array();

		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[] = $row;
		}
		$this->db->sql_freeresult($result);

		return (count($rows) === 1) ? htmlspecialchars_decode((string) $rows[0]['username'], ENT_COMPAT) : '';
	}

	/** Number of addresses shared by several accounts (bots and guest excluded). */
	protected function shared_emails(): int
	{
		$sql = 'SELECT COUNT(*) AS shared
			FROM (
				SELECT LOWER(user_email) AS email
				FROM ' . USERS_TABLE . "
				WHERE user_type <> " . USER_IGNORE . "
					AND user_email <> ''
				GROUP BY LOWER(user_email)
				HAVING COUNT(user_id) > 1
			) shared_emails";
		$result = $this->db->sql_query($sql);
		$shared = (int) $this->db->sql_fetchfield('shared');
		$this->db->sql_freeresult($result);

		return $shared;
	}
}
