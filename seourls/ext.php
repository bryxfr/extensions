<?php
/**
 *
 * SEO URLs. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * The web server rules (contrib/htaccess.txt) are added to the .htaccess file of the board when the extension is
 * enabled, and removed when it is disabled. Without a writable .htaccess (or with nginx), add them by hand.
 */
class ext extends \phpbb\extension\base
{
	/** phpBB 3.3 and PHP 8.1 or later. */
	public function is_enableable()
	{
		return phpbb_version_compare(PHPBB_VERSION, '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '8.1.0', '>=');
	}

	public function enable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(true);
		}

		return parent::enable_step($old_state);
	}

	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(false);
		}

		return parent::disable_step($old_state);
	}

	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(false);
		}

		return parent::purge_step($old_state);
	}

	private function htaccess(bool $add): void
	{
		$rules = new htaccess($this->container->getParameter('core.root_path'), $this->extension_path);

		if (!$add)
		{
			$rules->remove();
		}
		else if ($rules->add() !== htaccess::FAILED && isset($this->container->get('config')['bryxfr_seourls_fallback']))
		{
			// Rules in place: readable links again.
			$this->container->get('config')->set('bryxfr_seourls_fallback', 0);
		}
	}
}
