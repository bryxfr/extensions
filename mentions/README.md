# Mentions

phpBB 3.3 extension to mention a member with `@username` and notify them. Based on [phpBB mentions](https://github.com/paul999/mention) by paul999.

- While typing `@` in the message textarea (posting page and quick reply), a list suggests matching members with their avatar and colour. Picking one inserts `@username`; a typed `@username` works too.
- On submit, each recognised username becomes `[mention=ID]@username[/mention]`. It is displayed as a link to the profile, always with the member's current username and colour. When editing or quoting, the text is shown as `@username` again.
- The mentioned member gets a notification (board and/or email, per their UCP notification options), also for a mention added by editing a post, or when a post is approved.
- Never notified: the author, members who cannot read the forum, members who have the author as a foe, and mentions inside quotes. Mentions in code, links, email addresses and images are never converted.
- Abuse limits: members mentioned per post, members notified per hour by the same author, and suggestion searches per minute.
- Works with phpBB's standard textarea editor. Rich text editors can enable suggestions in their editable iframe by dispatching a `mentions:attach` event on `document` with `detail: {body, iframe}`, or by calling `window.bryxfr_mentions.attach(body, iframe)`.

## Requirements

- phpBB 3.3.0 or later
- PHP 8.1 or later

## Install

1. Copy the extension to `ext/bryxfr/mentions/`.
2. In the ACP, go to Customise > Manage extensions and enable "Mentions".

## Settings

- ACP > General > Post settings (after "Allow quick reply"): mention minimum length, maximum results, maximum members mentioned per post, maximum members notified per hour by the same author.
- Permission: User permissions > Misc > **Can mention members** (`u_bryxfr_mention`), granted to the Standard and Full features user roles on install.
- Members choose how they are notified in UCP > Board preferences > Edit notification options ("Someone mentioned me").

## Third-party code

The suggestion list uses [Tribute.js](https://github.com/zurb/tribute) v5.1.3 (`styles/all/theme/js/utils/tribute.min.js`, `styles/all/theme/tribute.css`), Copyright (c) 2017-2020 ZURB, Inc., released under the MIT License. Its notice is kept at the top of those files.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0) (GPL-2.0-only).
