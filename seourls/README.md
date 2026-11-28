# SEO URLs

Short, readable URLs for phpBB 3.3, with English words:

| Page | URL |
|---|---|
| Board index | `/` (without `index.php`) |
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
- Apache with mod_rewrite (rules added automatically), or nginx

## Installation

1. Copy the extension to `ext/bryxfr/seourls/`.
2. In the ACP, *Customise › Manage extensions*, enable **SEO URLs**.

With Apache, the rules are added automatically to the `.htaccess` file of your board when the extension is enabled, and removed when it is disabled (between `# BEGIN bryxfr/seourls` and `# END bryxfr/seourls`). If the file cannot be written, paste the lines of `contrib/htaccess.txt` right after `RewriteEngine on`. With nginx, add the lines of `contrib/nginx.txt` to the server block of your board.

If the rules go missing (extension files updated without enabling it again, `.htaccess` replaced...), they are added again on the next visit. If they cannot be written or the server ignores them, visitors are sent to the phpBB page and links go back to phpBB URLs, without error pages.

## Uninstall

Disable the extension in the ACP: the rules are removed from the `.htaccess` file (with nginx, remove them by hand).

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0)
