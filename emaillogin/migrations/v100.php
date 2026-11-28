<?php
/**
 *
 * Email login. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\emaillogin\migrations;

/**
 * Setting bryxfr_emaillogin_mode (0: username, 1: username or email address, 2: email address), both by default.
 */
class v100 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\phpbb\db\migration\data\v330\v330'];
	}

	public function effectively_installed()
	{
		return $this->config->offsetExists('bryxfr_emaillogin_mode');
	}

	public function update_data()
	{
		return [
			['config.add', ['bryxfr_emaillogin_mode', 1]],
		];
	}

	public function revert_data()
	{
		return [
			['config.remove', ['bryxfr_emaillogin_mode']],
		];
	}
}
