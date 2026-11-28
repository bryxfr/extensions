# Recycle Bin

phpBB extension that keeps permanently deleted content in a recycle bin, so an administrator can restore it.

- Topics, posts, attachments, private messages and forums or categories deleted permanently are kept for 30 days
  (configurable from 1 to 90 days), then erased by a cron task.
- Items are listed in the ACP, newest first, with **Restore** and **Erase** actions (native confirmation, admin log).
- A restore puts back the original rows and ids (posts, topics, polls, bookmarks, subscriptions, reports,
  attachment files, rows of other extensions listed by phpBB), then resyncs topics, forums, user post counts,
  board statistics and the search index.
- Private messages are only visible to founders, without their content.
- Deleted users never go to the recycle bin (their posts and private messages are erased with the account).
- Soft deletion (phpBB's own "soft delete") is not affected.

## Requirements

- phpBB 3.3.0 or later (3.3.x)
- PHP 8.1 or later

## Install

1. Copy the extension to `ext/bryxfr/recyclebin/`.
2. In the ACP, go to **Customise > Manage extensions** and enable **Recycle Bin**.

## Settings

ACP > **Extensions** tab > **Recycle bin**: list of deleted items and retention period.
Access requires the "Can alter board settings" (`a_board`) admin permission.

Attachment files are kept in `<upload_path>/recyclebin/<item>/` until the item is restored or erased.

## Uninstall

Disable the extension, then delete its data to drop its tables and settings.

## License

[GPL-2.0](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
