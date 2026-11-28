# SEO URLs

Short, readable URLs for phpBB 3.3, with English words:

| Page | URL |
|---|---|
| Forum | `/f3-forum-name`, page 2: `/f3p25-forum-name` |
| Topic | `/t12-topic-title`, page 2: `/t12p20-topic-title` |
| Post | `/p45` (redirected to `/t12p20-topic-title#p45`) |
| Profile | `/u5` |
| Group | `/g7-group-name` |
| Other pages | `/memberlist`, `/staff`, `/contact`, `/viewonline`, `/search`, `/login`, `/register`, `/terms`, `/privacy`, `/profile`, `/privmsg`, `/post`, `/report`, `/modcp`, `/download` |

- The id is the reference, the title is only informative.
- Old phpBB URLs (`viewtopic.php?t=12`), wrong or old titles, upper case and trailing slashes are redirected (301) to the expected URL. Only read requests (GET, HEAD) are redirected, never a form or an AJAX request.
- Forum names and topic titles are only shown to readers allowed to see them.
- Private pages (login, private messages, posting, moderation...) get readable links, the phpBB URL keeps working.
- No core file is edited.

## Requirements

- phpBB 3.3.x
- PHP 8.1 or later
- Apache with mod_rewrite, or nginx

## Installation

1. Copy the extension to `ext/bryxfr/seourls/`.
2. Add the web server rules:
   - Apache: paste the lines of `contrib/htaccess.txt` in the `.htaccess` file at the root of your board, right after `RewriteEngine on`, before the phpBB rules.
   - nginx: add the lines of `contrib/nginx.txt` to the server block of your board.
3. In the ACP, *General › Server settings*, set **Enable URL Rewriting** to *Yes*.
4. In the ACP, *Customise › Manage extensions*, enable **SEO URLs**.

Without step 3, the extension does nothing: links keep their phpBB URLs.

If the web server rules are missing, a readable URL reaches the phpBB router: the visitor is sent to the phpBB page, and links go back to phpBB URLs until the rules are added (the first readable URL served by the rules turns them on again).

## Uninstall

Disable the extension in the ACP, then remove the web server rules.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0)
