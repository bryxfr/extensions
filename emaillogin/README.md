# Email login

phpBB 3.3 extension that lets members log in with their username, their email address, or either, as chosen by the administrator.

- The entered email address is mapped to the account's username before phpBB authenticates, so login attempts, CAPTCHA, the per-IP limit and two-factor authentication work as usual.
- An unknown email address, or one shared by several accounts, logs no one in. Error messages are the same whether the account exists or not.
- Re-authenticating to the ACP always asks for the username.
- The login field label (login page and quick login) follows the chosen mode.

## Requirements

- phpBB 3.3.0 or later
- PHP 8.1 or later

## Install

1. Copy the extension to `ext/bryxfr/emaillogin/`.
2. In the ACP, go to Customise > Manage extensions and enable "Email login".

## Settings

ACP > General > Security settings > **Login identifier** (just before "Allow persistent logins"):

- Username (phpBB default)
- Username or email address (default after install; an existing username keeps priority)
- Email address

"Email address" can only be chosen when "Allow email address re-use" is set to No (General > User registration settings) and no email address is shared by several accounts. In that mode the re-use setting is hidden.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0) (GPL-2.0-only).
