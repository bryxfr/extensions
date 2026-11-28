<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 * Based on phpBB mentions by paul999.
 *
 * @copyright (c) 2016, paul999, https://www.phpbbextensions.io
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

namespace bryxfr\mentions\notification\type;

use phpbb\notification\type\base;

/**
 * phpBB mentions Notification class.
 */
class mention extends base
{
	/**
	 * @var \phpbb\user_loader
	 */
	protected $user_loader;

	public function set_user_loader(\phpbb\user_loader $user_loader)
	{
		$this->user_loader = $user_loader;
	}

	/**
	 * Get notification type name
	 *
	 * @return string
	 */
	public function get_type()
	{
		return 'bryxfr.mentions.notification.type.mention';
	}

	/**
	 * Notification option data (for outputting to the user)
	 *
	 * @var bool|array False if the service should use it's default data
	 * 					Array of data (including keys 'id', 'lang', and 'group')
	 */
	public static $notification_option = array(
		'lang'	=> 'NOTIFICATION_TYPE_MENTION',
	);

	/**
	 * Is this type available to the current user (defines whether or not it will be shown in the UCP Edit notification options)
	 *
	 * @return bool True/False whether or not this is available to the user
	 */
	public function is_available()
	{
		// Notification types list (UCP preferences): type label.
		$this->load_language();

		return true;
	}

	/** Extension language, loaded only when a mention notification is shown or listed. */
	protected function load_language()
	{
		$this->language->add_lang('common', 'bryxfr/mentions');
	}

	/**
	 * Get the id of the notification
	 *
	 * @param array $data The data for the updated rules
	 *
	 * @return int Id of the notification
	 */
	public static function get_item_id($data)
	{
		return $data['notification_id'];
	}

	/**
	 * Get the id of the parent
	 *
	 * @param array $data The data for the updated rules
	 *
	 * @return int Id of the parent
	 */
	public static function get_item_parent_id($data)
	{
		return isset($data['topic_id']) ? $data['topic_id'] : 0;
	}

	/**
	 * Find the users who want to receive notifications
	 *
	 * @param array $data The type specific data
	 * @param array $options Options for finding users for notification
	 * 		ignore_users => array of users and user types that should not receive notifications from this type because they've already been notified
	 * 						e.g.: array(2 => array(''), 3 => array('', 'email'), ...)
	 *
	 * @return array
	 */
	public function find_users_for_notification($data, $options = array())
	{
		$users = [];

		foreach ($options['user_ids'] as $key => $user)
		{
			$users[$user] = $user;
		}
		return $this->check_user_notification_options($users);
	}

	/**
	 * Users needed to query before this notification can be displayed
	 *
	 * @return array Array of user_ids
	 */
	public function users_to_query()
	{
		return array($this->get_data('poster_id'));
	}

	/**
	 * Get the HTML formatted title of this notification
	 *
	 * @return string
	 */
	public function get_title()
	{
		$this->load_language();

		return $this->language->lang('MENTION_MENTION_NOTIFICATION', $this->user_loader->get_username($this->get_data('poster_id'), 'no_profile'), $this->get_data('topic_title'));
	}

	/**
	 * Get the url to this item
	 *
	 * @return string URL
	 */
	public function get_url()
	{
		return append_sid($this->phpbb_root_path . 'viewtopic.' . $this->php_ext, 'p=' . $this->get_data('post_id') . '#p' . $this->get_data('post_id'));
	}

	/**
	 * Get email template
	 *
	 * @return string|bool
	 */
	public function get_email_template()
	{
		return '@bryxfr_mentions/mention_mail';
	}

	/**
	 * Get email template variables
	 *
	 * @return array
	 */
	public function get_email_template_variables()
	{
		return [
			'AUTHOR_NAME'        => htmlspecialchars_decode((string) $this->get_data('username'), ENT_COMPAT),
			'TOPIC_TITLE'		=> htmlspecialchars_decode(censor_text((string) $this->get_data('topic_title')), ENT_COMPAT),
			// append_sid() without session id, so URL rewriting extensions can apply.
			'U_LINK_TO_TOPIC'   => append_sid(generate_board_url() . '/viewtopic.' . $this->php_ext, 'p=' . (int) $this->get_data('post_id'), false, '') . '#p' . (int) $this->get_data('post_id'),
		];
	}

	/**
	 * Get the user's avatar
	 */
	public function get_avatar()
	{
		return $this->user_loader->get_avatar($this->get_data('poster_id'), false, true);
	}

	/**
	 * Function for preparing the data for insertion in an SQL query
	 * (The service handles insertion)
	 *
	 * @param array $data The data for the updated rules
	 * @param array $pre_create_data Data from pre_create_insert_array()
	 *
	 * @return array Array of data ready to be inserted into the database
	 */
	public function create_insert_array($data, $pre_create_data = array())
	{
		$this->set_data('notification_id', $data['notification_id']);
		$this->set_data('username', $data['username']);
		$this->set_data('user_ids', $data['user_ids']);
		$this->set_data('poster_id', (int) $data['poster_id']);
		$this->set_data('post_id', (int) $data['post_id']);
		$this->set_data('topic_id', (int) $data['topic_id']);
		$this->set_data('topic_title', $data['topic_title']);

		return parent::create_insert_array($data, $pre_create_data);
	}
}
