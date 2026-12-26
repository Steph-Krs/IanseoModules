# Display levels

Module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

The ianseo menu, limited to what each user needs: **novice**, **intermediate** or **expert**.

## Features

- **Three levels**, chosen in one click from **Modules → Display: …**:

  | Level | The menu shows |
  |---|---|
  | Novice | only what a competition cannot run without, from its creation to the results |
  | Intermediate | the essentials, plus the most common extras: draw, badges, awards, speaker, TV screens… |
  | Expert | the whole ianseo menu, as it is without this module |

- **Levels you can customise** (**Modules → Display: … → Customise the levels…**): the administrator
  chooses, page by page, the first level that has it in its menu, for the whole installation. The
  pages of the other modules are in the list too. Changed pages are marked, and one button goes back
  to the original levels. Expert has no setting: it always is the whole menu of ianseo.
- **The competition step by step** (**Step by step…**, in the Competition menu for the novice and
  intermediate levels, and in **Modules → Display: …** for all): prepare, enter the archers, assign
  the targets, prepare the matches, score, pools and final rounds when the competition has some,
  publish. Each step says what is done and what remains, read from the competition itself, and links
  to the pages of ianseo it needs. What ianseo cannot tell by itself has a box to tick: entries
  complete, scorecards ready, results published, and "No matches", which folds the step and
  removes the final rounds.
- **Nothing is out of reach**: the same page lists what the level leaves out of the menu, with its
  links. An entry ianseo marks because it waits for the organiser (shoot-offs to settle, entries to
  check) is never hidden.
- **The menu follows the competition**: a novice only sees the final rounds, the pools or the
  scoring by phone when the competition uses them.

After installation nothing changes until somebody chooses a level.

### Who the level applies to

- **Without accounts** (a local installation): each browser keeps its own level, for all
  competitions. Several workstations connected to the same ianseo can each have a different one, at
  the same time.
- **Server with user accounts** (AUTH module): each user has their own level, found again on any
  computer or browser. Volunteers keep the menu their organiser gave them.

In both cases the administrator sets a **default level**, for those who have not chosen.

### What it does not do

Only the menu changes. Access rights stay those of ianseo, the pages are not modified, and a page
left out of the menu still opens from a link. The menus other modules add are left as they are,
unless the administrator changes the level of one of their pages. No file of the ianseo core is modified.

## Access

- Choosing a level: each user, for their account or, without accounts, for their browser.
- Ticking a step: whoever may change the open competition.
- Customising the levels, default level, update and uninstall: administrator; without accounts,
  whoever has all the rights on this ianseo.

## Database

Two tables, created when a page of the module opens: `BeginnerLevels`, the level of each account and the
default one, and `BeginnerPages`, the pages whose level the administrator has
changed. The steps ticked are kept with the competition, in the core's own store of module settings
(`ModulesParameters`): they are copied, exported and deleted with it. The module only reads the other
tables of ianseo.

## Installation, update, uninstall

See the [main README](../README.md). In short: copy the `BEGINNER/` and `_shared/` folders into
`Modules/Custom/` (or run `install.sh` / `install.ps1`). Updates and uninstalling from ianseo:
**Modules → Display: … → Module update** menu.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `BeginnerLevels` | `set.php:27` | — |
| `DELETE FROM` | `BeginnerPages` | `settings.php:22` | — |
| `DELETE FROM` | `BeginnerPages` | `settings.php:34` | — |
| `INSERT INTO` | `BeginnerPages` | `settings.php:36` | — |

<!-- END DATABASE WRITES -->
