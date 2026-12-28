# Changelog — LITE_MONITOR

## 0.1.2 — 2026-12-27

- Switched off in the "Active modules" page of the AUTH module, it takes its entries out of the ISK
  menu.
- Fix: removing the validation of a scorecard also works for the 8th distance of a competition
  (double 1440).

## 0.1.1 — 2026-12-10

The "Module update" entry of the Modules menu shows only when that page can work: it gives way when
an installed module catalog keeps the module up to date (and comes back as soon as it no longer
does), or when the shared update library is missing; the page then sends to that catalog, or to the
module's home page. Without that entry, the module has no menu left under Modules (its screens stay
in the ISK menu).

## 0.1.0 — 2026-12-08

First version. The "Results" and "Field Monitor" screens of ISK Pro / Live, alike (same names in the
menu, the core's style sheet, labels, colours, sizes and legend), for competitions scored with ISK
Lite. Qualification rounds, individual and team matches, pools.

- Controller: one row per session, as the core lists them, to be ticked, each with its distance, its
  end and its number of scores received for that end, counted again as soon as the end changes; a
  "Current end" button brings back the least advanced end still waiting for a result.
- One block per target or match, with one letter per place (blue every arrow of the end, cyan some,
  white none, black nobody on that place); only targets where archers shoot are shown; orange
  background for scoring on a later end, grey for a match that is over; below each block, on one line
  that does not change its size, previous ends incomplete or modified afterwards, corrections
  replaced by the device, locked scorecards and sessions (full sentence on hover and in the detail).
- Option to hide the targets that are complete (the field monitor always hides them).
- A click on a block opens the detail as in ISK Pro: devices, archers and arrows of the end, each
  arrow coloured by its state, without ever going beyond the screen; the window follows the arrows
  that arrive while it is open (in yellow, already recorded, never overwriting a value typed by
  hand); the warning about the device only appears after a change; names only appear there; a click
  outside closes it, after confirmation if arrows were changed and not saved.
- Qualification round: arrows are corrected through ianseo's arrow-by-arrow scoring (Save button
  only after a change), and the scorecard can be locked per archer or for the whole target, after a
  confirmation explaining that this validates it as its barcode does; no lock for matches, as it
  would validate them without checking.
- Locking the scoring of a session or match slot through the core's "Manage Locked Sessions"
  function.
- Scoring devices (code, app, version, target, battery, last contact, QR code settings, alerts),
  with an optional sound.
- QR code of the target (qualification round, ISK Lite) shown on screen from the block or the detail,
  for the session and distance shown: the code the core prints.
- Both screens are in the ISK menu, above "Print QR Configuration Codes", with ISK Lite only (Pro and
  Live keep the core's screens); without ISK Lite the pages send back to the home page, and the
  rights are those of the core's screens (ISK user); the Modules menu keeps the module's name and its
  update page. Nothing is sent to the devices.
