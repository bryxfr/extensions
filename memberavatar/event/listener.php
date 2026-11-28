<?php
/**
 *
 * Member avatars. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

declare(strict_types=1);

namespace bryxfr\memberavatar\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shows a small avatar before each member's name in the member list (list, group, search) and on the team page,
 * following the native settings (avatars allowed on the board, member's own "display avatars" option).
 */
final class listener implements EventSubscriberInterface
{
	/** Maximum thumbnail size in pixels. */
	private const SIZE = 32;

	/** Avatar fields of the users table. */
	private const FIELDS = ['user_avatar', 'user_avatar_type', 'user_avatar_width', 'user_avatar_height'];

	public function __construct(
		private readonly \phpbb\user $user,
		private readonly \phpbb\path_helper $path_helper,
		private readonly \phpbb\config\config $config,
		private readonly \phpbb\template\template $template,
		private readonly \phpbb\request\request_interface $request
	)
	{
	}

	public static function getSubscribedEvents(): array
	{
		return [
			'core.memberlist_prepare_profile_data'		=> 'member_template',
			'core.memberlist_team_modify_query'			=> 'team_sql',
			'core.memberlist_team_modify_template_vars'	=> 'team_template',
		];
	}

	private function enabled(): bool
	{
		return !empty($this->config['allow_avatar']) && $this->user->optionget('viewavatars');
	}

	public function member_template($event): void
	{
		// The profile page already shows the full-size avatar.
		if ($this->request->variable('mode', '') === 'viewprofile')
		{
			return;
		}
		$template = $event['template_data'];
		$template['MEMBERAVATAR_AVATAR'] = $this->avatar($event['data']);
		$event['template_data'] = $template;
	}

	public function team_sql($event): void
	{
		if (!$this->enabled())
		{
			return;
		}
		$sql = $event['sql_ary'];
		$sql['SELECT'] .= ', u.' . implode(', u.', self::FIELDS);
		$event['sql_ary'] = $sql;
	}

	public function team_template($event): void
	{
		$template = $event['template_vars'];
		$template['MEMBERAVATAR_AVATAR'] = $this->avatar($event['row']);
		$event['template_vars'] = $template;
	}

	private function avatar(array $row): string
	{
		if (!$this->enabled())
		{
			return '';
		}
		$avatar = [];
		foreach (self::FIELDS as $field)
		{
			$avatar[$field] = $row[$field] ?? '';
		}
		$html = $this->thumbnail($avatar);
		if ($html !== '')
		{
			$this->template->assign_var('MEMBERAVATAR_LOADED', true);
		}

		return $html;
	}

	/**
	 * Thumbnail HTML: the member's avatar scaled down to SIZE, or the style's default avatar.
	 * Lazy loaded and decorative (alt=""), since the name is right next to it.
	 */
	private function thumbnail(array $avatar): string
	{
		if ((string) ($avatar['user_avatar'] ?? '') !== '')
		{
			$width = max(1, (int) $avatar['user_avatar_width']);
			$height = max(1, (int) $avatar['user_avatar_height']);
			$scale = min(1, self::SIZE / max($width, $height));
			$avatar['user_avatar_width'] = max(1, (int) round($width * $scale));
			$avatar['user_avatar_height'] = max(1, (int) round($height * $scale));
			$html = phpbb_get_user_avatar($avatar, '');

			// Add lazy loading unless the avatar driver already set it.
			return !preg_match('/\sloading=/i', $html) ? preg_replace('/<img\b/i', '<img loading="lazy"', $html, 1) : $html;
		}

		$root = defined('PHPBB_USE_BOARD_URL_PATH') ? generate_board_url() . '/' : $this->path_helper->get_web_root_path();
		$src = $root . 'styles/' . rawurlencode($this->user->style['style_path']) . '/theme/images/no_avatar.gif';

		return '<img class="avatar" loading="lazy" src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" width="' . self::SIZE . '" height="' . self::SIZE . '" alt="" />';
	}
}
