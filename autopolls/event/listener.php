<?php
/**
 *
 * Automatic Polls extension for phpBB.
 *
 * @copyright (c) 2026 Bryx
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\autopolls\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

if (!defined('IN_PHPBB'))
{
	exit;
}

/**
 * Adds a preset poll to new topics of the selected forums and protects it from manual changes.
 */
class listener implements EventSubscriberInterface
{
	protected $config;
	protected $config_text;
	protected $db;
	protected $root_path;
	protected $php_ext;
	protected $request;

	public function __construct(\phpbb\config\config $config, \phpbb\config\db_text $config_text, \phpbb\db\driver\driver_interface $db, $root_path, $php_ext, \phpbb\request\request_interface $request)
	{
		$this->config = $config;
		$this->config_text = $config_text;
		$this->db = $db;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->request = $request;
	}

	/** Choices of a text: one per line, empty lines ignored. */
	public static function lines(string $text): array
	{
		return array_values(array_filter(array_map('trim', preg_split('/\R/u', trim($text))), static fn (string $line): bool => $line !== ''));
	}

	public static function getSubscribedEvents()
	{
		return array(
			'core.posting_modify_post_data' => 'protect_poll_request',
			'core.modify_submit_post_data' => 'protect_automatic_poll',
			'core.posting_modify_template_vars' => 'hide_poll_editor',
		);
	}

	public function protect_poll_request($event)
	{
		if (empty($this->config['bryxfr_autopolls_enabled'])
			|| !$this->is_enabled_for_forum((int) $event['forum_id'])
			|| !in_array($event['mode'], array('post', 'edit'), true))
		{
			return;
		}

		// posting.php can delete a poll and its votes before submit_post() runs.
		// Discard poll input before that deletion and native poll validation.
		foreach (array('poll_delete', 'poll_title', 'poll_option_text', 'poll_length', 'poll_max_options', 'poll_vote_change') as $field)
		{
			$this->request->overwrite($field, null, \phpbb\request\request_interface::POST);
			$this->request->overwrite($field, null, \phpbb\request\request_interface::REQUEST);
		}
	}

	public function hide_poll_editor($event)
	{
		if (empty($this->config['bryxfr_autopolls_enabled']) || !$this->is_enabled_for_forum((int) $event['forum_id']))
		{
			return;
		}

		if ($event['mode'] === 'post' || $event['mode'] === 'edit')
		{
			$page_data = $event['page_data'];
			$page_data['S_SHOW_POLL_BOX'] = false;
			$page_data['S_POLL_DELETE'] = false;
			$event['page_data'] = $page_data;
		}
	}

	public function protect_automatic_poll($event)
	{
		if (empty($this->config['bryxfr_autopolls_enabled']))
		{
			return;
		}

		$data = $event['data'];
		if (!$this->is_enabled_for_forum((int) $data['forum_id']))
		{
			return;
		}

		if ($event['mode'] === 'edit')
		{
			$poll = $this->get_stored_poll($data);
			// Restore the persisted poll (or enforce the absence of one) so a
			// forged request cannot add, change or delete poll data.
			$event['poll'] = $poll !== null ? $poll : array();
			return;
		}

		if ($event['mode'] !== 'post')
		{
			return;
		}

		$options = self::lines((string) $this->config_text->get('bryxfr_autopolls_options'));
		if (count($options) < 2)
		{
			return;
		}

		if (!class_exists('parse_message'))
		{
			include_once $this->root_path . 'includes/message_parser.' . $this->php_ext;
		}

		$parser = new \parse_message(implode("\n", $options));
		$parser->bbcode_uid = $data['bbcode_uid'] ?? '';
		$parser->bbcode_bitfield = $data['bbcode_bitfield'] ?? '';
		if (!function_exists('truncate_string'))
		{
			include_once $this->root_path . 'includes/functions_content.' . $this->php_ext;
		}

		$poll = array(
			'poll_title' => self::poll_title((string) $event['subject']),
			'poll_length' => max(0, (int) ($this->config['bryxfr_autopolls_poll_length'] ?? 0)),
			'poll_max_options' => max(1, min(count($options), (int) ($this->config['bryxfr_autopolls_poll_max_options'] ?? 1))),
			'poll_option_text' => implode("\n", $options),
			'poll_start' => 0,
			'poll_last_vote' => 0,
			'poll_vote_change' => !empty($this->config['bryxfr_autopolls_poll_vote_change']),
			'enable_bbcode' => false,
			'enable_urls' => false,
			'enable_smilies' => false,
			'img_status' => false,
		);
		$parser->parse_poll($poll);
		// A poll refused by phpBB (title, number of choices...) is not created:
		// the topic is posted without a poll rather than with invalid data.
		if (!empty($parser->warn_msg))
		{
			return;
		}
		$event['poll'] = $poll;
	}

	/**
	 * Poll question: topic title cut to 100 characters, phpBB's limit (parse_poll),
	 * counted on the escaped text as phpBB does.
	 */
	public static function poll_title(string $subject): string
	{
		$title = $subject;
		for ($max = 100; $max > 0 && utf8_strlen($title) > 100; $max--)
		{
			$title = truncate_string($subject, $max, 255, false, '');
		}
		return $title;
	}

	protected function get_stored_poll(array $data)
	{
		if (empty($data['topic_id']) || empty($data['post_id']) || empty($data['topic_first_post_id'])
			|| (int) $data['post_id'] !== (int) $data['topic_first_post_id'])
		{
			return null;
		}

		$sql = 'SELECT poll_title, poll_start, poll_length, poll_max_options, poll_vote_change
			FROM ' . TOPICS_TABLE . '
			WHERE topic_id = ' . (int) $data['topic_id'];
		$result = $this->db->sql_query($sql);
		$topic = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);
		if (!$topic || $topic['poll_title'] === '')
		{
			return null;
		}

		$options = array();
		$sql = 'SELECT poll_option_text
			FROM ' . POLL_OPTIONS_TABLE . '
			WHERE topic_id = ' . (int) $data['topic_id'] . '
			ORDER BY poll_option_id ASC';
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$options[] = $row['poll_option_text'];
		}
		$this->db->sql_freeresult($result);

		return array(
			'poll_title' => $topic['poll_title'],
			'poll_start' => (int) $topic['poll_start'],
			'poll_length' => (int) floor($topic['poll_length'] / 86400),
			'poll_max_options' => (int) $topic['poll_max_options'],
			'poll_vote_change' => !empty($topic['poll_vote_change']),
			'poll_options' => $options,
		);
	}

	protected function is_enabled_for_forum($forum_id)
	{
		$configured = $this->config['bryxfr_autopolls_forum_ids'] ?? '';
		$forum_ids = array_values(array_filter(array_map('intval', explode(',', $configured))));
		return $forum_ids && in_array($forum_id, $forum_ids, true);
	}
}
