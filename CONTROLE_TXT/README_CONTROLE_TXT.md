# TXT check

Module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

**Checks the FFTA results file (TXT) before it is deposited** on the federation's extranet, and
says for each problem what is wrong, where, and how to fix it in ianseo.

The file is not rebuilt by the module: it is made by ianseo's own FFTA export
(`Modules/Sets/FR/exports/`), exactly the file that would be sent, then read back. The module
**changes nothing**: the organiser makes each fix in the ianseo screen the page names and links.

## Features

- 📄 **The file itself**: file name (made from the organiser's affiliation number), header lines
  (version, responsible judges, judges), 52 columns on every archer line, every value checked
  against the federation's description of the file (discipline, categories, bow styles,
  distances, target faces, dates, places, matches…).
- 🧮 **Consistency**: total against the distance scores, missing places, the same archer counted
  twice as first shot, opponents missing from the file, archers out of every individual event
  (written outside the official ranking).
- 👻 **Archers left out without a word**: archers of the competition the export does not write,
  with the reason — no session, no target face, no distance for the category, same licence twice
  in a session, discovery category, no score.
- 🪪 **Licence file**: each archer against the licence file loaded in ianseo — unknown licence,
  licence that does not allow competing, sex, name, club or age category different; foreign
  archers checked to go out as 999999, French members wrongly written as foreigners (their result
  would be lost).
- ⬆️ **Promotions**: an occasional promotion is flagged, because the extranet refuses the line
  when the archer holds a promotion for the whole season, which ianseo cannot see; the page quotes
  the extranet's message and says what to enter in each case.
- 🗂️ **Readable report**: problems grouped by kind, blocking first, each block folding under its
  title; for each one, how to fix it and a link to the ianseo screen.
- 🧩 **For other modules**: every problem has a stable code; `api.php` returns the report as JSON
  (`?lev=S|SP|N`) and the list of codes with their texts (`?what=codes`).
- 🌍 Pages in English, French, German, Spanish and Italian.

## Access

- The check: whoever may run ianseo's FFTA export, with a competition open under the French
  rules (menu **Modules → TXT check**).
- Update and uninstall: administrator.

## Database

The module **creates no table** and **writes nothing** to the database. It reads the open
competition and the licence file loaded in ianseo.

## Installation, update, uninstall

See the [main README](../README.md). In short: copy the `CONTROLE_TXT/` and `_shared/` folders
into `Modules/Custom/` (or run `install.sh` / `install.ps1`). Updates and uninstalling from
ianseo: **Modules → TXT check → Module update** menu.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

None. This module creates no table of its own.

<!-- END DATABASE WRITES -->
