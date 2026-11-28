<?php
/**
 *
 * Member avatars. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\memberavatar;

class ext extends \phpbb\extension\base
{
	/**
	 * Requires PHP 8.1 (readonly properties).
	 */
	public function is_enableable()
	{
		return PHP_VERSION_ID >= 80100;
	}
}
