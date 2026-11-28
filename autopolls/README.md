# Automatic Polls

phpBB extension that adds a preset poll to every new topic of the selected forums. The poll question is the topic title and the choices are set in the ACP. In those forums the poll tab is hidden and the poll cannot be added, changed or deleted by hand.

## Requirements

- phpBB 3.3.0 or newer (3.3.x)
- PHP 8.1 or newer

## Install

1. Copy the extension to `ext/bryxfr/autopolls/`.
2. In the ACP, go to Customise > Manage extensions and enable "Automatic Polls".

## Settings

ACP > Extensions > Automatic polls > Settings (requires the "Can alter board settings" permission):

- enable automatic polls and select the forums (an empty selection disables them);
- choices, one per line (at least two, at most the board's maximum poll options);
- poll duration in days (0: unlimited), maximum choices per voter, allow vote changes.

## License

[GNU General Public License v2](https://opensource.org/licenses/GPL-2.0) (GPL-2.0-only)
