# FFTA import

Module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

**Creates in ianseo competitions already shot**, from the FFTA results file (TXT) or a Result'Arc
backup (ZIP): the opposite of ianseo's own FFTA export. Useful to bring former competitions back to a
new installation, or to build up the archers' history on a server.

## Features

- 📄 **FFTA results file (TXT)**, written by ianseo or by Result'Arc: indoor, outdoor, field, 3D and
  Beursault, able-bodied and para archers.
- 🗄️ **Result'Arc backup (ZIP)**: alone, or together with the TXT of the same competition. It adds the
  targets, the opponents, the name and the last day of the competition.
- 📚 **Several files at once**: the files of a same competition are put together by themselves
  (able-bodied and para, TXT and backup).
- 👀 **Checked before anything is created**: name, code and last day can be changed; archers,
  sessions, matches and everything that could not be taken over are shown.
- 🛡️ **Files checked before anything is written**: size, real content, possible values, complete archive.
  A refused file says why, the others go on.
- 🔒 **An existing competition is never changed**: it is pointed out, and the code must be free.
- 🏹 **Taken over**: archers, clubs, licences, scores per distance, tens and nines, distance and face,
  sessions, ranks, final ranks, matches, judges.
- 🌳 **Brackets worked out**: Result'Arc does not write the opponents in the TXT. The module finds
  them from the ranks and the winners. A match whose opponent is not certain is announced and left
  out, never guessed.
- 📅 **Federation calendar**, with the [SYNCHRO_FFTA](../SYNCHRO_FFTA/README_SYNCHRO_FFTA.md) module
  only: the event is found by date, organiser and discipline, and gives its code and name to the
  competition. Several events fit: they are offered. The calendar can be searched again from the page.
- 🌐 Pages in English, French, German, Spanish and Italian.

## Good to know

- **The module works on its own**, without internet access. The calendar only appears when
  SYNCHRO_FFTA is installed.
- **Names of a backup**: a Result'Arc backup only has the licence numbers. The names come from the
  French licence file loaded in ianseo; without it, use the TXT, alone or with the backup.
- **Keep the name of the TXT** (`AS0000001.TXT`): it holds the number of the organising club.
- **Not in the files, hence not imported**: arrows, teams (the TXT only gives their name).
- **Refused**: Tir Nature (ianseo has no rules for it yet), international categories, and backups
  written by a Result'Arc version other than 10.03. The TXT of any version is read.
- The ranks are those of the file, not recalculated.
- With the [AUTH](../AUTH/README_AUTH.md) module, a competition of the calendar counts as official,
  and belongs to the organiser who imported it. In the archers' statistics, the federation record an
  archer imported themselves goes before the imported competitions.

## Access

Menu **Modules → FFTA import**: whoever may create a competition in ianseo, organisers included. The
files are read by the server and not kept.

With the [AUTH](../AUTH/README_AUTH.md) module (1.32.0 or later), this menu leads to its page "Import a
competition", shared by every import: ianseo file, TXT and Result'Arc.

## Database

No table of its own. Each import creates one ordinary ianseo competition, in the core tables.

## Installation, update, removal

See the [general README](../README.md). In short: copy the `IMPORT_FFTA/` and `_shared/` folders into
`Modules/Custom/` (or run `install.sh` / `install.ps1`). Updates and removal from ianseo: menu
**Modules → FFTA import → Module update** (administrator). The imported competitions are not deleted
by the removal.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `DELETE FROM` | `TournamentDistances` | `lib/build.php:281` | review scope by hand |
| `UPDATE` | `DistanceInformation` | `lib/build.php:324` | review scope by hand |
| `INSERT IGNORE INTO` | `DistanceInformation` | `lib/build.php:326` | — |
| `UPDATE` | `TournamentDistances` | `lib/build.php:327` | review scope by hand |
| `UPDATE` | `Tournament` | `lib/build.php:329` | review scope by hand |
| `INSERT IGNORE INTO` | `DistanceInformation` | `lib/build.php:336` | — |
| `UPDATE` | `DistanceInformation` | `lib/build.php:339` | review scope by hand |
| `UPDATE` | `Tournament` | `lib/build.php:340` | review scope by hand |
| `DELETE FROM` | `EventClass` | `lib/build.php:449` | — |
| `DELETE FROM` | `Events` | `lib/build.php:466` | — |
| `DELETE FROM` | `Finals` | `lib/build.php:467` | review scope by hand |
| `UPDATE` | `Events` | `lib/build.php:505` | review scope by hand |
| `DELETE FROM` | `Finals` | `lib/build.php:508` | review scope by hand |
| `UPDATE` | `Finals` | `lib/build.php:527` | review scope by hand |
| `UPDATE` | `Individuals` | `lib/build.php:540` | review scope by hand |

### Tables owned by this module

None. This module creates no table of its own.

<!-- END DATABASE WRITES -->
