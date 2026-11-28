<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\mentions\migrations;

/**
 * Settings, "can mention members" permission and member roles. No BBCode in the database: the listener declares
 * the tag to the text formatter.
 */
class v100 extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		return $this->config->offsetExists('bryxfr_mentions_minlength');
	}

	public static function depends_on()
	{
		return ['\phpbb\db\migration\data\v330\v330'];
	}

	public function update_data()
	{
		return [
			['config.add', ['bryxfr_mentions_minlength', 1]],
			['config.add', ['bryxfr_mentions_maxresults', 50]],
			['config.add', ['bryxfr_mentions_max_per_post', 10]],
			['config.add', ['bryxfr_mentions_max_per_hour', 30]],
			['permission.add', ['u_bryxfr_mention']],
			['if', [
				['permission.role_exists', ['ROLE_USER_STANDARD']],
				['permission.permission_set', ['ROLE_USER_STANDARD', 'u_bryxfr_mention']],
			]],
			['if', [
				['permission.role_exists', ['ROLE_USER_FULL']],
				['permission.permission_set', ['ROLE_USER_FULL', 'u_bryxfr_mention']],
			]],
		];
	}
}
