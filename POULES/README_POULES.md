# Pools — commentator view

Module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

**Live** view of what is at stake in a team round-robin pool phase. Designed for the commentator
who runs the competition live. Version française : [README_POULES_FR.md](README_POULES_FR.md).

## Features

- 🏅 Real-time pool standings
- 🔭 Range of final ranks each team can still **mathematically reach** (best / worst case), taking
  into account the actual schedule of the remaining matches, the tie-breaks and the matches in
  progress
- 🎯 Team statuses: qualified, in the race, out of the race, at risk / relegated, pool winner
- ⚔️ The deciding matches of the current round put forward, sorted by importance
- 🗂️ **Team sheet**: clicking a team opens everything there is to say about it
  - *in this pool*: what is at stake (wins needed to qualify, top the pool or stay up), form,
    shooting (points per arrow, 10s and Xs, ends won, best end), close matches, comebacks,
    shoot-offs, matches played and remaining schedule;
  - *potential*: the archers' scores, national rankings when available, the team's potential and
    its rank in the pool, the club's past results, earlier meetings
- 📋 **Scorecard** of every match (current round or last results), arrow by arrow, refreshed live
- 📚 **Reference competitions**: past data comes only from the competitions chosen for the
  competition (for instance the same competition last season), plus the open competition if
  wanted; with an account module, only the competitions the account may open are offered and read
- ⚙️ Client-side settings (qualifying places, relegation, refresh rate, alternating events)
- 🌍 English, French, German, Spanish and Italian

## Database

**No table created.** The module reads ianseo's own tables and writes a single row: the choice of
reference competitions, in the core's module settings table (`ModulesParameters`).

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

None. This module creates no table of its own.

<!-- END DATABASE WRITES -->

## Access

For organisers (`AclRobin` / `ReadOnly`, like a commentator view). Changing the reference
competitions needs the write right on the round robin (`AclRobin` / `ReadWrite`). The update page
is for the administrator. The entry only shows when the open competition has team round-robin
pools.

## Installation, update, uninstallation

See the [general README](../README.md). In short: copy the `POULES/` and `_shared/` folders into
`Modules/Custom/` (or use `install.sh` / `install.ps1`). Updates and uninstallation from ianseo:
module menu → **Module update**.
