# FFTA extranet gateway

A module for [I@nseo](https://www.ianseo.net/), the archery competition management software. —
*[Version française](README_SYNCHRO_FFTA_FR.md)*

Bridges ianseo and the **FFTA extranet** (the French archery federation's online system): upload of
the results, and creation of a competition from an event of the federal calendar. (FFTA is named here
**for what the module does**: it really talks to the federation's services.)

## Features

- 📤 Upload of a competition's results to the extranet (TXT file), from the **Competition** menu,
  just under **Exports**
- 🆕 Creation of an ianseo competition **from an event of the extranet calendar** (dates, categories
  and settings prefilled), search by period and by discipline (format included), events with
  matches flagged, **exact venue prefilled** with its address and GPS coordinates (editable)
- 🕗 For each session: opening time of the **registration desk**, **equipment inspection** during
  the practice or at its own time, **practice** within the session or at its own time (written in
  the competition's programme), **course shot again or identical** (field, 3D, nature, from the
  2nd session on) and **international shooting time** (outdoor target), written in the session
  comment
- 🔐 Reuses an extranet session already open when there is one; the extranet no longer has a
  sign-in form, so it is opened from the Espace Dirigeant (session opened by the ianseo sign-in, or
  the module's sign-in form as a fallback, two-factor code included), and reopens on its own while
  the Espace Dirigeant session is valid — as few credential entries as possible, for the upload as
  for the creation
- 🐢 Spares the FFTA sites: spaced requests, recent answers reused, a pause shown with a countdown
  when the site asks to slow down, a plain message when it refuses access
- 📱 **Scoring by phone (ISK)** chosen at the creation: ISK Lite, and ISK Pro when the server
  administrator has opened it (AUTH module). The server address and a random security code are filled
  in by themselves; the licence number of Pro can wait
- 🎯 Formats the French rules of ianseo do not know (1440, field 2 × 24 targets) are created with
  the international rules
- 🌍 Pages in French, English, Spanish, German and Italian

## Images of the competitions created

At creation, the module fills the competition's three images (those ianseo shows on documents and
bibs) from the module's `assets/` folder:

| ianseo slot | File | Expected content |
|---|---|---|
| `ToLeft` — left logo | `assets/ToLeft.*` | federation logo |
| `ToRight` — right logo | `assets/ToRight.*` | organising club's logo |
| `ToBottom` — bottom banner | `assets/ToBottom.*` | footer |

`.jpg`, `.jpeg` and `.png` are all accepted.

The right logo is first looked for **online**, on the extranet, from the organiser's affiliation
number; `assets/ToRight.*` is used only when that search fails (club without a logo, server
offline…).

### Changing the images

- **For every server**: replace the files `assets/ToLeft.*`, `ToRight.*`, `ToBottom.*` in the
  repository. They are part of the module update, so every server gets them at its next update.
- **For one server only**: put a file with the **`-local`** suffix next to it, for example
  `assets/ToRight-local.png` or `assets/ToBottom-local.jpg`. It wins over the default image and is
  **never overwritten or deleted by a module update** (it is not one of the files delivered).
  Removing it brings the default image back.

> The `-local` suffix follows the convention the other modules already use for what belongs to one
> server and must not be overwritten (`config.local.json`).

## Database

When a competition is created, the module writes in the ianseo tables as typing it by hand would:
competition, sessions, and programme lines (`Scheduler`) for the registration desk and the
equipment inspection.

### Table `FftaEvents` — the federal calendar, for every module

Created on its own the first time the creation page is opened. One row per event of the extranet
calendar, updated at each search; the venue is added when the event is chosen. Other modules may
read it (never write it):

| Column | Content |
|---|---|
| `FeId` | event number on the extranet (key) |
| `FeCode` | code of the matching ianseo competition (`Tournament.ToCode`): `F` + season + number |
| `FeSeason`, `FeName`, `FeDateFrom`, `FeDateTo` | season, name, dates |
| `FeOrgCode`, `FeOrgName` | organiser (affiliation number, name) |
| `FeState` | `A` validated, `R` postponed, `X` cancelled |
| `FeDiscipline`, `FeFormat`, `FeChampionship` | discipline, format, event type as the extranet writes them |
| `FeValidePara`, `FeDistinction` | able-bodied + para, award |
| `FeDuels` | `1` with matches, `0` without (said by the event details), **empty (NULL) when the extranet said nothing** — never to be read as "without matches" |
| `FeCity` | town shown by the calendar |
| `FeVenueName`, `FeVenueStreet`, `FeVenueZip`, `FeVenueCity`, `FeVenueCountry` | exact venue (empty while the extranet does not know it) |
| `FeLatitude`, `FeLongitude` | GPS coordinates of the venue |
| `FeVenueOwn` | `1`: the organiser replaced the venue offered at creation |
| `FeSeenAt`, `FeDetailAt` | last read in a search, last read of the details |

**GPS coordinates** stay only if the organiser kept, at creation, the venue offered by the
extranet. If it was changed, they are erased and never written again from the extranet
(`FeVenueOwn = 1`). When the venue is not set yet on the extranet (« INCONNU », « A DEFINIR »), the
address the extranet shows is the organiser's: it is not taken. The organiser's contact details are
never stored.

Join with an ianseo competition: `JOIN FftaEvents ON ToCode = FeCode COLLATE utf8mb4_unicode_ci`
(the collation goes on the module's column).

## Access

- Results upload: from an open competition, `Exports` right.
- Creation from the extranet: with no competition open, where « New » is available.
- Update page: administrator only.

## Installation, update, uninstallation

See the [main README](../README.md). In short: copy the `SYNCHRO_FFTA/` and `_shared/` folders into
`Modules/Custom/` (or `install.sh` / `install.ps1`). Updates and uninstallation from ianseo: menu
**Modules › Synchro FFTA › Update**.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `UPDATE` | `Tournament` | `create-finish.php:81` | review scope by hand |
| `UPDATE` | `Tournament` | `create-finish.php:86` | review scope by hand |
| `UPDATE` | `Tournament` | `create-finish.php:113` | review scope by hand |
| `INSERT IGNORE INTO` | `IdCards` | `create-finish.php:133` | — |
| `DELETE FROM` | `IdCards` | `create-finish.php:165` | review scope by hand |
| `UPDATE` | `IdCards` | `create-finish.php:171` | review scope by hand |
| `INSERT INTO` | `Scheduler` | `create-run.php:60` | — |
| `INSERT INTO` | `Tournament` | `create-run.php:180` | — |
| `DELETE FROM` | `LookUpEntries` | `licences-sync.php:164` | review scope by hand |
| `INSERT INTO` | `LookUpEntries` | `licences-sync.php:182` | — |
| `UPDATE` | `LookUpPaths` | `licences-sync.php:187` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `licences-sync.php:242` | review scope by hand |
| `INSERT IGNORE INTO` | `LookUpEntries` | `licences-sync.php:255` | — |
| `INSERT INTO` | `LookUpPaths` | `licences-sync.php:292` | — |
| `UPDATE` | `Entries` | `licences-sync.php:306` | — |
| `UPDATE` | `Entries` | `licences-sync.php:318` | — |
| `UPDATE` | `Entries` | `licences-sync.php:328` | — |

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `FftaEvents` | `lib/events.php:80` | — |
| `UPDATE` | `FftaEvents` | `lib/events.php:113` | — |
| `UPDATE` | `FftaEvents` | `lib/events.php:163` | — |
| `UPDATE` | `FftaEvents` | `lib/events.php:165` | — |
| `ALTER TABLE` | `FftaEvents` | `lib/schema.php:104` | — |
| `UPDATE` | `FftaEvents` | `lib/schema.php:105` | — |

<!-- END DATABASE WRITES -->
