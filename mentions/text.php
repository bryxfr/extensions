<?php
/**
 *
 * Mentions. An extension for the phpBB Forum Software package.
 *
 * @copyright (c) 2026, Bryx, https://github.com/bryxfr
 * @license GNU General Public License, version 2 (GPL-2.0-only)
 *
 */

declare(strict_types=1);

namespace bryxfr\mentions;

/**
 * Mention text handling, without database or phpBB: the member types "@Username" (or picks it from the list), the
 * parsed text (s9e formatter XML) gets [mention=ID]@Username[/mention] for each recognised username.
 * Mentions are stored by id; the displayed name and link are taken at render time (see users).
 *
 * Never converted nor notified: quotes, code, links, email addresses, images and the BBCode tags themselves.
 */
final class text
{
	/** Tag name in the formatter XML. */
	public const TAG = 'MENTION';

	/** Elements whose text is never converted (SMENTION: Simple mentions extension; s/e/i tags: text of the BBCodes themselves). */
	private const SKIP = array('QUOTE', 'CODE', 'URL', 'EMAIL', 'IMG', 'MENTION', 'SMENTION', 's', 'e', 'i');

	/** Maximum "@" handled per post (beyond, the text stays as is). */
	public const MAX_CANDIDATES = 50;

	/**
	 * Possible usernames after each "@" outside excluded zones: start of the following text, 1 to $max_length
	 * characters, no line break; only those ending at a word boundary are kept.
	 *
	 * @return string[] Raw texts (basic entities decoded), unique
	 */
	public static function candidates(string $xml, int $max_length): array
	{
		$names = array();
		$seen = 0;
		self::walk($xml, static function (string $plain) use (&$names, &$seen, $max_length): ?string
		{
			foreach (self::starts($plain) as $offset)
			{
				if (++$seen > self::MAX_CANDIDATES)
				{
					break;
				}

				foreach (self::prefixes($plain, $offset, $max_length) as $prefix)
				{
					$prefix = self::decode($prefix);
					$names[$prefix] = $prefix;
				}
			}

			return null;
		});

		return array_values($names);
	}

	/**
	 * Converts recognised "@Username". $members: raw typed text (as returned by candidates()) => array(id, raw member
	 * name). The longest recognised username wins; at most $max different members (further ones stay text).
	 */
	public static function convert(string $xml, array $members, int $max): string
	{
		if (!$members || $max < 1)
		{
			return $xml;
		}
		$found = array();
		$seen = 0;
		$changed = false;
		$xml = self::walk($xml, static function (string $plain) use ($members, $max, &$found, &$seen, &$changed): ?string
		{
			$out = '';
			$last = 0;

			foreach (self::starts($plain) as $offset)
			{
				if ($offset < $last || ++$seen > self::MAX_CANDIDATES)
				{
					continue;
				}
				$match = null;

				foreach (array_reverse(self::prefixes($plain, $offset, 255)) as $prefix)
				{
					if (isset($members[self::decode($prefix)]))
					{
						$match = $prefix;
						break;
					}
				}

				if ($match === null)
				{
					continue;
				}
				list($id, $name) = $members[self::decode($match)];
				$id = (int) $id;

				if (!isset($found[$id]) && count($found) >= $max)
				{
					continue;
				}
				$found[$id] = true;
				$out .= substr($plain, $last, $offset - 1 - $last) . self::element($id, (string) $name);
				$last = $offset + strlen($match);
				$changed = true;
			}

			return $last ? $out . substr($plain, $last) : null;
		});

		return $changed ? self::rich($xml) : $xml;
	}

	/** Mention element, in the [mention=ID] BBCode format (tag text given back when editing). */
	public static function element(int $id, string $name): string
	{
		return '<' . self::TAG . ' mention="' . $id . '"><s>[mention=' . $id . ']</s>@' . self::escape($name) . '<e>[/mention]</e></' . self::TAG . '>';
	}

	/**
	 * Ids of the members mentioned outside quotes, unique, in text order.
	 *
	 * @return int[]
	 */
	public static function ids(string $xml): array
	{
		if (strpos($xml, '<' . self::TAG . ' ') === false)
		{
			return array();
		}
		$ids = array();
		$quote = 0;

		foreach (preg_split('/(<[^>]*>)/', $xml, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) as $token)
		{
			if (!preg_match('#\A<(/?)([A-Za-z0-9_*]+)([^>]*)>\z#', $token, $tag))
			{
				continue;
			}

			if ($tag[2] === 'QUOTE' && substr($tag[3], -1) !== '/')
			{
				$quote += $tag[1] === '/' ? -1 : 1;
			}
			else if ($tag[1] === '' && $tag[2] === self::TAG && !$quote && preg_match('/\smention="([0-9]+)"/', $tag[3], $id) && (int) $id[1] > 0)
			{
				$ids[(int) $id[1]] = (int) $id[1];
			}
		}

		return array_values($ids);
	}

	/**
	 * Text to edit (decode_message, escaped textarea): [mention=ID]@Username[/mention] becomes "@Username" again,
	 * recognised again on submit. Quoted mentions: plain text, no new notification.
	 */
	public static function strip(string $text): string
	{
		if (stripos($text, '[mention=') === false)
		{
			return $text;
		}

		return (string) preg_replace_callback('#\[mention=[0-9]+\](.*?)\[/mention\]#is', static function (array $match): string
		{
			return (strpos($match[1], '@') === 0 ? '' : '@') . $match[1];
		}, $text);
	}

	/**
	 * Walks the XML texts outside excluded zones; $callback gets the text in XML form (entities kept, never decoded
	 * then rewritten) and returns its replacement, or null to keep it.
	 */
	private static function walk(string $xml, callable $callback): string
	{
		if (strpos($xml, '@') === false)
		{
			return $xml;
		}
		$tokens = preg_split('/(<[^>]*>)/', $xml, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
		$skip = 0;

		foreach ($tokens as $index => $token)
		{
			if ($token[0] === '<')
			{
				if (preg_match('#\A<(/?)([A-Za-z0-9_*]+)[^>]*?(/?)>\z#', $token, $tag) && $tag[3] === '' && in_array($tag[2], self::SKIP, true))
				{
					$skip = max(0, $skip + ($tag[1] === '/' ? -1 : 1));
				}
				continue;
			}

			if ($skip || strpos($token, '@') === false)
			{
				continue;
			}
			$replacement = $callback($token);

			if ($replacement !== null)
			{
				$tokens[$index] = $replacement;
			}
		}

		return implode('', $tokens);
	}

	/**
	 * Byte offsets following a word-initial "@": no letter, digit, dot or "@" right before (email addresses, @@).
	 *
	 * @return int[]
	 */
	private static function starts(string $plain): array
	{
		if (!preg_match_all('/(?<![\p{L}\p{N}_.@])@(?=[^\s@])/u', $plain, $matches, PREG_OFFSET_CAPTURE))
		{
			return array();
		}

		return array_map(static fn (array $match): int => $match[1] + 1, $matches[0]);
	}

	/**
	 * Starts of the text following an "@", 1 to $max_length characters, stopped at a line break, ending at a word
	 * boundary (no letter or digit right after), with no trailing space nor cut entity (XML text).
	 *
	 * @return string[] Shortest first
	 */
	private static function prefixes(string $plain, int $offset, int $max_length): array
	{
		$rest = substr($plain, $offset);
		$line = strcspn($rest, "\r\n");
		$chars = preg_split('//u', substr($rest, 0, $line), -1, PREG_SPLIT_NO_EMPTY) ?: array();
		$chars = array_slice($chars, 0, max(1, $max_length) + 1);
		$prefixes = array();
		$prefix = '';

		foreach ($chars as $index => $char)
		{
			if ($index >= $max_length)
			{
				break;
			}
			$prefix .= $char;
			$next = $chars[$index + 1] ?? '';

			if (!preg_match('/\s\z/u', $prefix) && !preg_match('/&[^;]*\z/', $prefix) && ($next === '' || !preg_match('/[\p{L}\p{N}_]/u', $next)))
			{
				$prefixes[] = $prefix;
			}
		}

		return $prefixes;
	}

	/** Raw text of an XML text (basic entities only, like usernames stored by phpBB). */
	private static function decode(string $text): string
	{
		return htmlspecialchars_decode($text, ENT_QUOTES);
	}

	/** Text in formatter XML form (as s9e: &, < and > escaped). */
	private static function escape(string $text): string
	{
		return htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8');
	}

	/** Plain text (<t>) turned rich (<r>): a tag was added. */
	private static function rich(string $xml): string
	{
		return strpos($xml, '<t>') === 0 && substr($xml, -4) === '</t>' ? '<r>' . substr($xml, 3, -4) . '</r>' : $xml;
	}
}
