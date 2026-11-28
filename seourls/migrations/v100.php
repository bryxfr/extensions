<?php
/**
 *
 * SEO URLs. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\seourls\migrations;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Flag set when readable URLs reach the phpBB router because the web server rules are missing.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return isset($this->config['bryxfr_seourls_fallback']);
	}

	public static function depends_on()
	{
		return array('\phpbb\db\migration\data\v330\v330');
	}

	public function update_data()
	{
		return array(
			array('config.add', array('bryxfr_seourls_fallback', 0, true)),
		);
	}

	public function revert_data()
	{
		return array(
			array('config.remove', array('bryxfr_seourls_fallback')),
		);
	}
}
