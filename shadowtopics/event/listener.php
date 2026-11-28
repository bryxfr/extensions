<?php
/**
 *
 * Shadow Topics extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\shadowtopics\event;

use bryxfr\shadowtopics\cron\task\prune;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * ACP setting for the lifetime of redirect links (General > Post settings), and flags the next cron run
 * after a topic is moved.
 */
class listener implements EventSubscriberInterface
{
	/** Maximum lifetime, in days. */
	public const MAX_DAYS = 9999;

	public function __construct(
		private readonly \phpbb\config\config $config,
		private readonly \phpbb\language\language $language
	)
	{
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.acp_board_config_edit_add' => 'acp_options',
			'core.mcp_main_modify_shadow_sql' => 'shadow_created',
		);
	}

	/** Adds the setting after the bump interval. */
	public function acp_options($event): void
	{
		if ($event['mode'] !== 'post' || !array_key_exists('bump_interval', $event['display_vars']['vars']) || !isset($this->config[prune::DAYS]))
		{
			return;
		}
		$this->language->add_lang('acp_shadowtopics', 'bryxfr/shadowtopics');
		$vars = array(
			prune::DAYS => array(
				'lang' => 'SHADOW_TOPICS_DAYS',
				'validate' => 'int:0:' . self::MAX_DAYS,
				'type' => 'number:0:' . self::MAX_DAYS,
				'explain' => true,
				'append' => ' ' . $this->language->lang('DAYS'),
			),
		);
		$event->update_subarray('display_vars', 'vars', phpbb_insert_config_array($event['display_vars']['vars'], $vars, array('after' => 'bump_interval')));
	}

	/** New link: the next cron run records it (its lifetime starts at the move). */
	public function shadow_created(): void
	{
		if (isset($this->config[prune::LAST]) && (int) $this->config[prune::LAST] !== 0)
		{
			$this->config->set(prune::LAST, 0, false);
		}
	}
}
