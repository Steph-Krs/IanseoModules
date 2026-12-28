# Online registration

A module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

Opens the registrations to the archers themselves: each licensee signs in with the credentials
of their federation licensee space, looks at the calendar of the open competitions and registers
in a few clicks. Designed for ianseo servers reachable online.

## Features

### For the archer

- 👤 **Sign-in without a new password**: the credentials of the federation licensee space are
  passed on to the federation, which alone checks them. **No password is kept by this site.**
  Two-factor authentication supported. The account is created automatically at the first
  sign-in.
- 🌍 **Archers of another federation** (no FFTA licence): their own account, in two steps, the
  country first. Where the federation publishes its licensee file (Italy, Canada, Slovenia, Baltic
  countries — downloaded each night), the archer gives their licence, checked against the format of
  the country: identity and club come from the file and cannot be edited, only the password is
  asked; a licence missing from the file gets no account, an archived one gets an account but
  cannot register. Elsewhere the identity is looked up at World Archery (international
  competitions, typos forgiven; WA identifier, link to the WA profile and photo loaded straight from
  WA), then birth year, club and password. Sign-in identifier: country and licence (ITA-00000) or
  WA identifier (WA-00000) — the number alone is enough. Duplicates refused; club editable when it
  was typed. Nobody checks their identity as the federation does for an FFTA licensee: the
  organiser is warned of each one registered online (home page of the competition, online
  registration page). Erased automatically one month after their last
  sign-in and last competition. Forgotten password: given again by the administrator, as no
  contact is kept.
- 🗑️ **Delete my account** (every archer): erases for good what is to come — registrations for the
  competitions not started, waiting-list requests, the account; nothing that is done or under way
  changes (competitions started, results, sums due).
- 🎯 **Events to choose**: when registering, take part in the matches or not (yes by default; the
  place for the qualification round stays booked), and enter the team and/or mixed team event
  offered to the category. **Change the registration** until it closes (bow, category, face,
  session, events, wishes) without losing its date or its payments.
- 📈 **Statistics of a competition**: score end by end (target by target on a course), average
  arrow, success zones of the qualification and of the duels at the percentage chosen, spread of
  the arrows, compared with the competition, the category or an archer of the competition once
  the results are public.
- 📅 **Calendar** of the competitions open for registration: filters (name, place, dates,
  type) and places left per session.
- 🗺️ **Map** of the competitions and **directions** to the venue (Google Maps, Waze, Apple Maps);
  with the SYNCHRO_FFTA module, the exact venue read on the FFTA extranet. Base map and aerial
  photos from IGN, loaded by the archer's browser straight from IGN (no key, no cookie, nothing
  through the server), displayed with Leaflet (shipped with the module, BSD-2 licence).
- 📝 **Registration in a few clicks**: name, club and date of birth taken from the licence
  file; bows, categories, target faces and sessions offered from the configuration of the
  competition.
- 🙋 **Wishes taken into account automatically**: position on the target, "on the same target
  as" (archers of their club registered on that session, and those of other clubs who allowed it
  in their profile) and a free request, always offered. The placement is computed again at each
  registration to meet as many requests as possible, without ever breaking the rules nor the
  field constraints.
- ➕ **Several sessions possible**: with the same bow, only the first registration counts for
  the events, the next ones are extra shoots; a different bow opens its own event.
- 📋 **My registrations**: viewing, changing and cancelling up to the limits of the session, target
  shown as soon as it is assigned — for all competitions, or for one from its page.
- ⏳ **Waiting list**, always offered: from the usual form when a session is full, or for every
  registration of a session the organiser validates by hand. A freed place always goes to the first of the
  list who can take it, before any new registration.
- 🏷️ **Official competition or not**: a choice of the organiser, at the top right of the settings page.
  A competition that is not official stays in the calendar and in the archers' registrations, with
  its documents, but counts in no statistics. Those of the FFTA calendar (read by SYNCHRO_FFTA) are
  official without a choice, except the leisure events (« Loisir »); every other one is not
  official until the organiser says so.
- 📈 **Statistics**: every round shot in the official competitions of this server, by discipline and by combination of bow,
  distance and target face (or peg) — scores only compare within one. For each: a chart of every
  score with the thresholds of the national distinctions, the personal record, the distinctions
  earned and the next one with how far it is (worked out from the federation rules, as a guide),
  the season's figures, every shoot end by end with the success zones of the shoots shown, and
  the history. The badges are drawn from editable templates (`booking/distinctions/`).
- 🎯 **Season goals** (My progress, home page): one goal per season and category (discipline, bow,
  distance, face given by the federation's rules for the age class), made of any criteria — level of
  competition (recognised from the competition's name), number of competitions, score (honours and
  points in Beursault), mean of the 3 best scores, and in duels average per arrow and matches won.
  Where the archer stands is read from the competitions of the server, the imported federation record
  and World Archery. Table `BookingSeasonGoals`; categories of the rules in
  `booking/lib/goal-categories.json`.
- 🌍 **World Archery results**: the archer links their account to their World Archery athlete
  profile (search by name in every country) and their international results are added, with the
  arrows when World Archery publishes them. World Archery gives neither the distance nor the
  face: a result enters a combination only when its category certainly matches a federation
  round (rules written by hand, `booking/lib/wa-rules.json`), and never counts for the national
  distinctions. A result already in the federation record keeps its place and only receives the
  arrows; nothing is counted twice. Each result has its own statistics page (ends, success zones
  of the qualification and of the duels), never compared with the other athletes: nothing is
  fetched on people who are not on the server. An account made from a World Archery profile can
  only link that one. Unlinking deletes the copy; it also goes with the account.
- 🏅 **World Archery awards**: Target, Silver Target, Star and Silver Star (recurve and compound,
  1440 round), Arrowhead (field, 24 or 48 targets), with the scores of the World Archery Rulebook
  (book 2, 2026). They count World Archery competitions, the competitions of the server declared
  on the international calendar with the award (read on the FFTA extranet by SYNCHRO_FFTA) and the
  national competitions, all declared to World Archery (French championships, TNJ, D1, French
  Tour, DR and D2 finals), on the server or in the imported federation record. Rules
  and pictures are editable like the national ones (`booking/distinctions/`).
- 📥 **Federation record import**: the archer adds every official result since their first
  licence to their statistics. A page walks them through 4 illustrated steps: open « Mon
  Palmarès » on the FFTA extranet in a new tab, with their own session, choose every season,
  export to Excel (.xlsx) and pick the file. The file is read by their browser: only the results
  are sent to the server, which never connects to the extranet and asks for no credentials. The
  record gives neither the distance nor the target face: they are worked out season by season
  from the national results (`booking/lib/palmares-map.json`, no personal data); before 2017, from
  rules written by hand (`booking/lib/palmares-rules.json`), sure once verified. An official
  result placed for sure also counts towards the distinctions. A competition already on the server
  is not counted twice. The archer can delete everything; the imported results also go with
  their account.
- 💶 **Account on each competition**, on its page: due, paid, means of payment (an online
  payment address given by the organiser is a link), receipt.
- 🖨️ **Individual scorecard**: the official sheet produced by ianseo (PDF), for that archer
  only, filled with their results — when the organiser turns the option on; in the documents
  of the competition.
- 🧾 **Receipt** per archer, or grouped for a whole club.

### For the organiser

Everything is in the **Online registration** tab of the menu (beside **Modules**), with the competition open.

- ⚙️ **Open / configure the registrations**: one table of the sessions carrying the opening, the
  closing and the limits for changes and cancellations (bulk entry for all sessions, inconsistent
  dates refused); earlier openings or registration reserved to some clubs, departments or regions
  (approval numbers checked against the licence file), fee, and what the archers are allowed to see.
- 🏆 **Departmental or regional championship**: individual events and, separately, team events
  kept to the archers of the clubs of the organiser's department or region; the others register and
  shoot without taking part in them, their scores still count for the national ranking. Set in
  the same block as the geographic restriction, which explains the difference.
- ⏱️ **Changes and cancellations**: up to the dates of each session, by default 1 hour before it
  starts (the eve when no time is entered): the last hour belongs to the organiser (score sheets,
  faces). The archer is told the limits.
- 🗓️ **Session by session**: following its dates, locked (whatever the dates: no registration, change or cancellation),
  or open by itself once the session you choose is full (it then follows its dates);
  waiting list for every registration (the organiser validates), and automatic validation of the
  waiting list after the closing. Option **one registration per archer**, whatever the session.
- 🪪 **Licences checked every night**: before the competition, a registration whose licence is no
  longer in the federation file is suspended (no target), then gets its place back as soon as the
  licence is taken; afterwards, the organiser is simply told.
- 📄 **Invitation** that meets the rules, filled from the competition: competition format (with
  or without matches), events, target faces, the **full ianseo programme** and the **competition
  officials**; registration dates session by session (opening, closing, changes, cancellation), one or
  two kinds of target butts; on screen and as PDF.
- 📣 **Make the competition known**: a text and a picture ready for the social networks, filled from the
  competition ("Registration open", "Places left", "Results online"). One button per network: WhatsApp, X and e-mail
  open with the text already written; for Facebook, LinkedIn and Instagram it is copied, to paste. A phone
  shares straight to the application chosen.
  The link of an invitation shows its picture on Facebook, WhatsApp and the like.
- 🏹 **Field constraints**: graphical editor of what each target allows, session by
  session. Each target is a **vertical box** on a shared distance axis: the minimum, maximum and
  default distance are set by dragging the handles. The allowed target faces are dragged from
  the palette. Multiple selection by click-and-drag to handle a row at once, copy from one
  session to another, and a size slider to show 50 to 70 targets at a glance. A target without
  settings accepts everything. ("Field plan" means the visual target plan of the DragDropTarget
  module.)
- 🎯 **Registration status** page: target assignment (automatic placement by face then by category —
  distance, face from the largest, bow, age, sex, an order the organiser can change —, rules in
  [REGLES_PLACEMENT.md](REGLES_PLACEMENT.md), following the field constraints and the halves of the
  buttress, clubs spread, plan of each session), **rule checks** on the targets as they are,
  the registrations with the waiting requests (accept, refuse, unregister), and the places left per
  category. The menu flags a session to correct or a request that can be accepted.
- 📦 **Export and import with AUTH**: one file holds the competition and all its online
  registration data (settings, registrations, waiting lists, payments, shop, volunteers), to move
  from a server to another. Reserved to the administrator and the owner of the competition.
- 🏛️ **Club managers**: a designated licensee can register the archers of their club (or of
  their department / region). Works with an accounts module as well as without.

## Database

Tables created automatically, all prefixed `BK_`: `BookingArchers` (licensee accounts),
`BookingSessions`, `BookingLog` (log and rate limiting), `BookingCompetitions` (opening of the
registrations), `BookingRegistrations` (traceability), `BookingSessionRules` (opening of each session), `BookingClubManagers`, `BookingFedLicences`
(licensee files of the foreign federations that publish one, refreshed each night),
`BookingPalmares` (federation record imported by the archer, one row per round),
`BookingWaAthletes` (World Archery athlete linked by the archer and a copy of their public results).

The registrations themselves are written into the **ianseo** tables (participants and targets),
exactly like a manual entry: they show normally in every screen and export of the software.

The field configuration is **not** asked again: the module reads the one already entered in
ianseo (sessions, number of targets, distances, target faces, shooting rhythm).

## Archers' sign-in

The archers use the **credentials of their federation licensee space** (the identifier may be a
licence number or a personal identifier). A forgotten password is recovered with the
federation.

The licence number is then read on the licensee space itself — never asked of the archer — so
that each account is tied to the right licensee.

Optional settings in `config.local.json` (not versioned):

```json
{ "sso": { "enabled": true, "base": "https://monespace.ffta.fr", "debug": false } }
```

## Access

- **Licensee space** (archers): `Modules/Custom/AUTH/booking/public/` — reachable without an
  organiser account. Give this link to your licensees; it is shown again on the page that opens
  the registrations.
- **Every organiser screen**: the **Online registration** tab of the menu. Opening the registrations
  and the target assignment only appear when a competition is open; the club managers and the
  update are reserved to the administrator.

## Installation, update, uninstallation

See the [general README](../../README.md). In short: copy the `BOOKING/` and `_shared/` folders into
`Modules/Custom/` (or `install.sh` / `install.ps1`). Updates and uninstallation from ianseo:
**Modules › Multi-account hosting › Module update** menu.

French version: [README_BOOKING_FR.md](README_BOOKING_FR.md).
