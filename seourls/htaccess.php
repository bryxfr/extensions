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
 * Web server rules (contrib/htaccess.txt) in the .htaccess file of the board, between two markers, right after
 * "RewriteEngine on". Nothing happens when the file is missing or cannot be written.
 */
class htaccess
{
	const BEGIN = '# BEGIN bryxfr/seourls';
	const END = '# END bryxfr/seourls';

	/**
	 * @param string $root_path	phpBB root path
	 * @param string $ext_path	Path of this extension
	 */
	public function __construct(private readonly string $root_path, private readonly string $ext_path)
	{
	}

	/** Result of add(). */
	const FAILED = 0;
	const PRESENT = 1;
	const WRITTEN = 2;

	/** Rules added: FAILED, PRESENT (already in the file) or WRITTEN. */
	public function add(): int
	{
		return $this->write(true);
	}

	/** Rules removed. */
	public function remove(): void
	{
		$this->write(false);
	}

	private function write(bool $add): int
	{
		$file = $this->root_path . '.htaccess';

		if (!is_file($file) || !is_readable($file))
		{
			return self::FAILED;
		}
		$content = (string) file_get_contents($file);
		$eol = strpos($content, "\r\n") !== false ? "\r\n" : "\n";
		$cleaned = (string) preg_replace('~^[ \t]*' . preg_quote(self::BEGIN, '~') . '.*?' . preg_quote(self::END, '~') . '[ \t]*\R?~ms', '', $content);

		if ($add)
		{
			$rules = $this->rules();

			if ($rules === array() || !preg_match('~^[ \t]*RewriteEngine[ \t]+on[ \t]*\R~mi', $cleaned, $match, PREG_OFFSET_CAPTURE))
			{
				return self::FAILED;
			}
			$at = $match[0][1] + strlen($match[0][0]);
			$cleaned = substr($cleaned, 0, $at) . self::BEGIN . $eol . implode($eol, $rules) . $eol . self::END . $eol . substr($cleaned, $at);
		}

		if ($cleaned === $content)
		{
			return $add ? self::PRESENT : self::FAILED;
		}

		if (!is_writable($file) || file_put_contents($file, $cleaned, LOCK_EX) === false)
		{
			return self::FAILED;
		}

		return $add ? self::WRITTEN : self::FAILED;
	}

	/** Rewrite lines of contrib/htaccess.txt. */
	private function rules(): array
	{
		$lines = @file($this->ext_path . 'contrib/htaccess.txt', FILE_IGNORE_NEW_LINES);

		return is_array($lines) ? array_values(array_filter($lines, static fn (string $line): bool => str_starts_with($line, 'Rewrite'))) : array();
	}
}
