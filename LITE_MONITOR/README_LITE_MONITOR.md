# Lite Monitor — field monitor

The "Results" and "Field Monitor" screens of ISK Pro / Live, alike, for competitions scored with ISK
Lite. End by end, which targets have sent their scores, and how the scoring devices are doing.

## Features

- **The two screens of ISK Pro / Live, under the same names in the menu**: "Results" (the scoring
  desk) and "Field Monitor" (for a phone or a screen beside the field), with the core's style sheet,
  labels, colours, sizes and legend. They appear in the ISK menu, above "Print QR
  Configuration Codes", only when the competition uses ISK Lite: ISK Pro and Live already have the
  core's screens, and without ISK the core shows no ISK menu.
- **Controller**: one row per session, as the core lists them; tick the ones to follow, each with its
  distance, end and number of scores received for that end (green once everything is in), counted
  again as soon as the end changes. When another end is shown, a "Current end" button brings back the
  least advanced end still waiting for a result; the page never changes the end by itself.
- One block per target or match, with one letter per place: blue every arrow of the end, cyan some,
  white none, black nobody shooting on that place. A target set to 3 archers therefore shows A, B and
  C, an empty place in black; only targets where archers shoot are shown.
- Orange background when **scoring is under way on a later end**, grey when a match is over; green or
  red border depending on whether the target's device is in contact or silent. Block size adjustable
  per session, in 7 even steps from 50 to 110 % (80 % by default).
- Below each block, on one line that never changes its size, the module's additions: later ends
  under way, previous ends incomplete or **modified after they arrived**, correction replaced by the
  device, locked scorecards, scoring locked — abridged, the full sentence on hover and in the detail.
- **QR code of the target** (qualification round, ISK Lite): an icon on the block and a button in the
  detail show it on screen, for the session and distance shown, without leaving the page; the scoring
  device scans it directly. It is the code the core prints ("Print Target Scoring QRCode Sheet"): the core
  produces it, the module only shows it.
- Option to **hide the targets complete** for the end shown (unchecked when the page opens). The field
  monitor always hides them, as the core's does.
- **Clicking a block** opens the detail, as the detail window of ISK Pro: devices of the target,
  archers and arrows of the end shown, each arrow coloured by its state (received, corrected here,
  correction replaced by the device, arrived while the window is open — yellow, as the arrows waiting
  in ISK Live, but already recorded —, changed and not saved). The window follows the arrivals: a
  value typed by hand is never overwritten, the value received is given on hover. Names appear there only. The window never
  goes beyond the screen (its content scrolls). A click outside closes it; when arrows were changed and
  not saved, closing is asked first.
- **Correcting an end** (qualification round) in that detail, with the values of the target face; the
  Save button only appears after a change. Writing goes through ianseo's arrow-by-arrow scoring:
  totals, rankings, rights and the qualification lock are the core's.
- **Locking a scorecard** (qualification round), per archer or for the whole target, once confirmed:
  this validates it, as reading its barcode does. The device can no longer send arrows for that
  distance and the scorecard counts as checked — the only lock the core has at the level of an archer.
  A correction made on a locked scorecard leaves it locked. No lock for matches: it would validate
  them without checking.
- **Locking the scoring** of a session and distance, or of a match phase (one event, or the whole slot
  at once), through the core's "Manage locked sessions" of ISK Lite: devices keep what is entered and
  send it again once unlocked.
- **The device is not told** of a correction: without a session or scorecard lock, it sends the whole
  distance of the archer again with its next sending, which replaces the correction. The detail says
  so as soon as an arrow is changed (and only then), and the block flags any correction replaced
  since.
- **The end the field has reached** (median of the targets that started) and since when.
- **Scoring devices** registered for the competition: code, app, version, target scanned, battery, last
  contact, settings matching the QR code; "silent" and "low battery" alerts (thresholds adjustable).
- Optional **sound** when a target falls behind.
- Interface in English, French, German, Spanish and Italian.

The module reads what ianseo already stores; it touches no ISK setting and sends nothing to the devices.
The only changes are the corrections and locks asked for.

## Database

Two tables, created the first time a page of the module opens:

- `LmEndLog` — for every end, when it was complete for the first time, when it last changed and how
  many corrections it had. Times are recorded while a monitor page is open.
- `LmEdit` — every correction made from the module and what the end held right after it, to spot a
  correction replaced later.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `UPDATE` | `Qualifications` | `lib/data.php:986` | review scope by hand |

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `LmEndLog` | `lib/data.php:128` | — |
| `REPLACE INTO` | `LmEdit` | `lib/data.php:958` | — |

<!-- END DATABASE WRITES -->

## Access

- ISK Lite competitions only: elsewhere the pages send back to the home page, as the core's
  "Results" and "Field Monitor" screens do outside ISK Pro / Live.
- Results: ISK user write access; field monitor: ISK user read access — the same as the core's
  screens.
- Correcting an end: write access to the qualification round.
- Locking a scorecard: write access to the qualification round.
- Locking the scoring: the right to manage ISK (the same as the core screen).
- QR code of a target: ISK Lite and ISK user write access (the same as the core's target QR printout).
- Update and uninstall: server administrator.

## Install, update, uninstall

From the **Module update** page (Modules menu → Lite Monitor), like the other modules of the repository.
Uninstalling offers, as an option, to drop the `LmEndLog` and `LmEdit` tables.
