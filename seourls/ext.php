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

/**
 * The web server rules (contrib/htaccess.txt) are added to the .htaccess file of the board when the extension is
 * enabled, and removed when it is disabled. Without a writable .htaccess (or with nginx), add them by hand.
 */
class ext extends \phpbb\extension\base
{
	/** Markers around the rules in the .htaccess file. */
	const BEGIN = '# BEGIN bryxfr/seourls';
	const END = '# END bryxfr/seourls';

	/** phpBB 3.3 and PHP 8.1 or later. */
	public function is_enableable()
	{
		return phpbb_version_compare(PHPBB_VERSION, '3.3.0', '>=') && phpbb_version_compare(PHP_VERSION, '8.1.0', '>=');
	}

	public function enable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(true);
		}

		return parent::enable_step($old_state);
	}

	public function disable_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(false);
		}

		return parent::disable_step($old_state);
	}

	public function purge_step($old_state)
	{
		if ($old_state === false)
		{
			$this->htaccess(false);
		}

		return parent::purge_step($old_state);
	}

	/** Rules added after "RewriteEngine on" (true) or removed (false); nothing happens when the file cannot be written. */
	private function htaccess(bool $add): void
	{
		$file = $this->container->getParameter('core.root_path') . '.htaccess';

		if (!is_file($file) || !is_readable($file) || !is_writable($file))
		{
			return;
		}
		$content = (string) file_get_contents($file);
		$eol = strpos($content, "\r\n") !== false ? "\r\n" : "\n";
		$cleaned = (string) preg_replace('~^[ \t]*' . preg_quote(self::BEGIN, '~') . '.*?' . preg_quote(self::END, '~') . '[ \t]*\R?~ms', '', $content);

		if ($add)
		{
			$rules = $this->rules();

			if ($rules === array() || !preg_match('~^[ \t]*RewriteEngine[ \t]+on[ \t]*\R~mi', $cleaned, $match, PREG_OFFSET_CAPTURE))
			{
				return;
			}
			$at = $match[0][1] + strlen($match[0][0]);
			$block = self::BEGIN . $eol . implode($eol, $rules) . $eol . self::END . $eol;
			$cleaned = substr($cleaned, 0, $at) . $block . substr($cleaned, $at);
		}

		if ($cleaned !== $content)
		{
			file_put_contents($file, $cleaned, LOCK_EX);
		}

		if ($add && isset($this->container->get('config')['bryxfr_seourls_fallback']))
		{
			// Rules in place: readable links again.
			$this->container->get('config')->set('bryxfr_seourls_fallback', 0);
		}
	}

	/** Rewrite lines of contrib/htaccess.txt. */
	private function rules(): array
	{
		$lines = @file($this->extension_path . 'contrib/htaccess.txt', FILE_IGNORE_NEW_LINES);

		return is_array($lines) ? array_values(array_filter($lines, static fn (string $line): bool => str_starts_with($line, 'Rewrite'))) : array();
	}
}
