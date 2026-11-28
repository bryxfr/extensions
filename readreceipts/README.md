# PM Read Receipts

phpBB extension for private message read receipts. When the author views a sent private message, the recipients are listed with their read status ("read on ...", "not read yet"). Each member can choose in the UCP not to share read receipts; senders then see "read status not shared" and read times already recorded are erased.

## Requirements

- phpBB 3.3.16 or newer (3.3.x), prosilver or a style based on it
- PHP 8.1 or newer

## Install

1. Copy the extension to `ext/bryxfr/readreceipts/`.
2. In the ACP, go to Customise > Manage extensions and enable "PM Read Receipts".

## Settings

UCP > Board preferences > Edit global settings > "Share when I read private messages" (Yes by default).
Only the first 50 recipients are listed under a message; the others are counted.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0) (GPL-2.0-only)
