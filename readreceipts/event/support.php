<?php
/**
 *
 * PM Read Receipts. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace bryxfr\readreceipts\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Support links shown on the details page of this extension (ACP, Customise, Manage extensions).
 * A link left empty is not shown.
 */
class support implements EventSubscriberInterface
{
	/** Donation page. */
	const DONATE_URL = 'https://stripe.com/@phpbbhost';

	/** Community to join, and its name. */
	const COMMUNITY_URL = 'https://www.phpbbhost.com/forum';
	const COMMUNITY_NAME = 'phpBBHost';

	/** Help and support. */
	const SUPPORT_URL = 'https://www.phpbbhost.com/forum/f9-support';

	public function __construct(
		private readonly \phpbb\language\language $language,
		private readonly \phpbb\template\template $template
	)
	{
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.acp_extensions_run_action_after' => 'details',
		);
	}

	public function details($event): void
	{
		if ($event['action'] !== 'details' || $event['ext_name'] !== 'bryxfr/readreceipts'
			|| (self::DONATE_URL === '' && self::COMMUNITY_URL === '' && self::SUPPORT_URL === ''))
		{
			return;
		}
		$this->language->add_lang('support', 'bryxfr/readreceipts');
		$this->template->assign_vars(array(
			'BRYXFR_SUPPORT_EXT'			=> 'readreceipts',
			'U_BRYXFR_SUPPORT_DONATE'		=> self::DONATE_URL,
			'U_BRYXFR_SUPPORT_COMMUNITY'	=> self::COMMUNITY_URL,
			'BRYXFR_SUPPORT_COMMUNITY'		=> self::COMMUNITY_NAME,
			'U_BRYXFR_SUPPORT_HELP'			=> self::SUPPORT_URL,
		));
	}
}
