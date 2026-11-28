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

class ext extends \phpbb\extension\base
{
	/** phpBB 3.3 and PHP 8.1 or later. */
	public function is_enableable()
	{
		return phpbb_version_compare(PHPBB_VERSION, '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '8.1.0', '>=');
	}
}
