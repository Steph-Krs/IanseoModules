# International TXT

Module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

**Prepares the FFTA results file (TXT) of the French archers of an international competition**, from
the results World Archery publishes. No knowledge of ianseo is needed.

The module does not make the file itself: the results are written into an ianseo competition under
the French rules, then ianseo's own FFTA export (`Modules/Sets/FR/exports/`) produces the file, with
all its columns.

## Features

- 🌍 **Choose**: the competitions of the season whose results World Archery publishes, with the
  number of French archers; those without any are hidden, unless the box showing them is ticked. Or paste the address of the competition on
  World Archery's website.
- 🪪 **Check**: each archer is matched with their licence by name, sex and date of birth. Only the
  uncertain ones are asked about, with the licences that look alike; the choice is kept for the next
  competitions.
- 🟠 **Differences in orange**: family name, first name, sex or date of birth not the same at World
  Archery and in the licence file, archers already recognised included.
- 🌐 **Archers of other countries licensed in France**: an archer representing another country is
  proposed as soon as a licence holder has the same name, sex and date of birth. They only go into
  the file once their licence is ticked.
- 📄 **Download**: the file, its content on screen, and what to know before depositing it (archers
  left out, information World Archery does not give).
- 🎯 **Disciplines**: outdoor, indoor, field and 3D. Able-bodied and para archers in two separate
  files.
- 🏹 **Content**: score, golds and nines as the French rules count them, score per distance, distance
  and target face, qualification rank, final rank, matches from the 1/32 finals on with shoot-offs.
- 🔄 **Licence file**: loading of the federation's file (`parametres_ianseo.ffta`).
- 🌐 Pages in English, French, German, Spanish and Italian.

## Good to know

- The file bears the name the extranet expects for a competition abroad: the discipline, then seven
  zeros (`AS0000000.TXT` indoors, `AT0000000.TXT` outdoors). All the competitions of a discipline
  therefore share the same file name.
- Matches before the 1/32 finals have no column in the file: they are counted and announced, not
  written. The final rank is always right.
- World Archery's 50+ categories become S2, or S3 from the age of 60.
- In field and 3D, World Archery publishes only part of the arrows: the total score is written, not
  the score of each course.
- In 3D, compound becomes TL, barebow CL, longbow AD and traditional AC.
- General rankings (indoor series) and tournaments outside World Archery's rounds (Vegas) are not
  offered.
- The [TXT check](../CONTROLE_TXT/README_CONTROLE_TXT.md) module expects a French competition: on
  these files it wrongly reports the foreign opponents.

## Access

Administrator only (menu **Modules → International TXT**). The server needs internet access. Only
the number of the competition and the World Archery number of the archers are sent to World Archery:
no licence, no name.

## Database

One table, `TxtInterLinks`: the licence of each World Archery athlete. The module also creates one
ianseo competition per international competition, with the code `WA` followed by World Archery's
number; preparing it again replaces the previous one. The results read are kept in the server's
temporary folder.

## Installation, update, removal

See the [general README](../README.md). In short: copy the `TXT_INTER/` and `_shared/` folders into
`Modules/Custom/` (or run `install.sh` / `install.ps1`); the table is created when the module is
first opened. Updates and removal from ianseo: menu **Modules → International TXT → Module update**.
The `WA…` competitions are not deleted by the removal.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `Countries` | `lib/build.php:134` | — |
| `INSERT INTO` | `Entries` | `lib/build.php:148` | — |
| `INSERT INTO` | `Qualifications` | `lib/build.php:157` | — |
| `INSERT INTO` | `Tournament` | `lib/build.php:224` | — |
| `INSERT INTO` | `TargetFaces` | `lib/build.php:299` | — |
| `INSERT INTO` | `TournamentDistances` | `lib/build.php:310` | — |
| `INSERT INTO` | `Individuals` | `lib/build.php:326` | — |
| `INSERT INTO` | `Events` | `lib/build.php:336` | — |
| `INSERT INTO` | `EventClass` | `lib/build.php:341` | — |
| `REPLACE INTO` | `DistanceInformation` | `lib/build.php:354` | — |
| `UPDATE` | `Tournament` | `lib/build.php:358` | review scope by hand |
| `REPLACE INTO` | `Finals` | `lib/build.php:417` | — |
| `DELETE FROM` | `LookUpEntries` | `lib/licences.php:48` | review scope by hand |
| `REPLACE INTO` | `LookUpEntries` | `lib/licences.php:50` | — |
| `UPDATE` | `LookUpPaths` | `lib/licences.php:53` | review scope by hand |

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `REPLACE INTO` | `TxtInterLinks` | `lib/licences.php:143` | — |

<!-- END DATABASE WRITES -->
