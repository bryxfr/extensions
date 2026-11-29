# Shadow Topics

phpBB extension that automatically deletes the redirect links ("shadow topics") left in the former location of a moved topic, after a number of days chosen by the board. Forum counters are resynchronised.

phpBB only leaves such a link when the moderator ticks "Leave shadow topic in old forum" while moving the topic. Topics moved without this option leave no link, so there is nothing to delete.

## Requirements

- phpBB 3.3.0 or newer (3.3.x)
- PHP 8.1 or newer

## Install

1. Copy the extension to `ext/bryxfr/shadowtopics/`.
2. In the ACP, go to Customise > Manage extensions and enable "Shadow Topics".

## Settings

ACP > General > Post settings > "Lifetime of moved topic links", in days (0: never delete, the default).
A cron task runs every hour: it records the creation time of new links and deletes those past their lifetime.
Links that existed before the extension was enabled count from the first run.

## Uninstall

Disable the extension, then delete its data. The remaining links are kept.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0) (GPL-2.0-only)
