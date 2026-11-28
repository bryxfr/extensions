# Stable Session

phpBB extension that keeps a signed-in member signed in when their IP address changes (mobile data, IPv6 privacy addresses, switching Wi-Fi), without turning off the "Session IP validation" setting.

Right before phpBB checks the session, the new address is written to the session when all of these hold:

- the session comes from the session cookie (never from `?sid=` in the URL) and belongs to a normal member or founder;
- the browser (user agent) is the same as when the session started;
- the session is still within its lifetime (session length or "remember me" rules);
- at most 10 address changes per session and per hour.

Otherwise phpBB decides as usual. The real address is used everywhere (bans, posts, Who is online), the admin session is dropped (the ACP password is asked again) and each change is added to the member's log.

## Requirements

- phpBB 3.3.0 or newer (3.3.x)
- PHP 8.1 or newer

## Install

1. Copy the extension to `ext/bryxfr/sessionip/`.
2. In the ACP, go to Customise > Manage extensions and enable "Stable Session".

## Settings

None. It only acts when ACP > General > Security settings > "Session IP validation" is not "None".

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0) (GPL-2.0-only)
