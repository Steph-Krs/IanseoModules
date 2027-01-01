# Multi-account hosting

French version: [README_AUTH_FR.md](README_AUTH_FR.md).

A module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

It turns an ianseo installation hosted online into a **multi-organiser server with online
registration**: each structure has its own account and only sees / changes its own
competitions (sharing is possible to help with data entry), and **licensed archers register by
themselves** for the open competitions, from their own space. On site, it also runs the **food &
shop**, the **check-in** and the **equipment check**, with a team of volunteers on their phones.

The interface follows the language ianseo chose for the visitor. The texts live in `languages/`
(the core's format, English being the fallback for any missing key). Available languages: English,
French, Spanish, German and Italian.

> This README deliberately **does not detail** the inner workings nor the security mechanisms.

## ⚠️ Before deploying — security of the accounts used

There is no **official SSO** (OAuth / OpenID Connect) provided by the federation yet. Signing in
therefore works by **credential relay**: at each sign-in, the user's identifier and password
**pass through THIS server** to be checked with the online spaces (officers / licensees). The
password is **never stored nor logged**, but it goes through the server's memory for the time
of the request.

**Consequence, as long as a real SSO is not in place: the security of the users' accounts
depends directly on the security AND the reliability of this server (and of its operator).**
Users are told so on the sign-in page. This is why the deployment must follow the hardening
described in `SERVEUR.md`, and why a real OIDC is still to be asked of the provider of the
online spaces (the module is ready to switch the day it comes).

## Features

### Organiser side (multi-account)
- 👤 One account per organiser; each account only sees its own competitions
- 🤝 Controlled sharing of a competition (help with data entry, visibility for the parent structure)
- 🔑 Central sign-in, with local accounts as a fallback
- 🛠️ Account administration and activity log, every event explained; accounts signed in through
  the officers' space are named by themselves ("Kraus S. (SSO)")
- 📦 Export and import **with AUTH**: a competition and all its online registration data in one
  file, to move it from a server to another
- 📥 **Import a competition: a single page** for the `.ianseo` files and, with the
  [IMPORT_FFTA](../IMPORT_FFTA/README_IMPORT_FFTA.md) module, the FFTA results files and the Result'Arc backups.
  Each file is checked before it enters the server; a competition already there is replaced keeping its
  registrations, payments and links, and put back when the import does not succeed
- 🗓️ Registration dates per session (opening, closing, changes, cancellations) and a
  **Registration status** page: assignment, rule checks, requests to accept, places left
- 🔁 One person, two spaces: switch between the organiser space and your archer space from the top
  bar without signing in again (accounts linked once, automatically when the officers' space
  identifier is the licence number)
- 🎨 The **default bib** given to a new competition takes the colour of the invitation (chosen by the
  organiser, else the one of the club's logo); a colour set by hand is kept
- 📰 **What's new** on the ianseo home page, and a page keeping every announcement
- 🧭 Menus in the order they are used (online registration, check-in, judges, food & shop,
  volunteers, multi-account); the organiser pages share one layout, a navigation bar per section
  and a Save button fixed at the bottom right (the multi-account pages keep the compact look of
  ianseo)
- 📅 **Postponing a competition**: one page shows the current dates next to the new ones; sessions, programme,
  matches, registration limits and pre-orders move together, registrations, targets and payments stay;
  the archers already registered are shown the old and the new date

### Competitor side (online registration — `booking/` sub-module)
- 🎯 Licensee space: calendar of the open competitions, registration in a few clicks
- 📰 **What's new** box on the home page ("Got it" per item, the whole box can be hidden) and a
  page keeping every announcement
- 🌗 **Light or dark theme**, following the setting of the device; button in the corner of the sign-in
  page, then in the account menu. The choice is kept with the account, found again on every device.
  The invitation of the competitions follows it too
- 🧩 Automatic session/target allocation following the federation rules (including the sharing
  of target faces)
- 🎟️ **Categories allowed**: the organiser picks, in a division × class grid per session, the
  categories open to online registration, and sees in the registration state the places left for each of them on every
  session; the field constraints page shows live the events possible on each session,
  with their distances, target faces and maximum places
- 🔄 **Licences and clubs followed every night** until the competition starts: a registration
  without an active licence is suspended, and an archer who changes club moves to the new club
  (tariff of the new club, refund to the old club of what it had paid, registration cancelled or put
  on hold when the new club does not meet the rules of the competition)
- ⏳ Waiting lists, always offered: from the usual registration form when a session is full (or
  when the organiser validates that session by hand): as soon as a place is freed, the first
  matching archer is registered automatically and told in their space
- 👥 Registration of a club mate along with oneself; pre-orders at the food stand and the shop
- 🙋 Direct access to one's volunteer space once the organiser has put them in the team
- 💶 **Payments**: one account per participant (registered online or entered in ianseo) — total
  due from the competition's fees, already paid, left to pay; history of the payments,
  cancellations and refunds; settlement of a club in one go, of the chosen amount; receipts and
  list as PDF. Registrations offered in the tariff to the organising club or to a list of clubs,
  and "Offer the rest" on an account (Payments page and check-in desk, reason required): it settles
  the account without counting as money collected, in the till or in a refund. The archer sees their account and prints their receipt at any time;
  before cancelling or changing a registration already paid, they see what will be given back or is
  left to pay, and the organiser is told what to give back, also when they remove someone who paid
  themselves. What is left to pay tells the orders served from those that wait, with a link to them. The home
  page reminds them of what they still owe for a finished competition. Also for a competition
  **closed** on the server (participants imported into ianseo): one box turns on fees, payments
  and shop without opening the online registration
- 🧾 Invitation, documents and scorecards of the competition available to the archers
- 🗳️ Satisfaction survey after the competition (less than 2 minutes, nothing mandatory); the
  organiser sees its anonymous results, as simple charts, compared with the other competitions. A last
  part, once per season, is about the online registration itself (signing in, registering, documents,
  statistics, phone or computer, calendar or map): only the administrator reads it, "Archers' feedback" page

### Food & shop — points of sale online
Full management of a competition's points of sale (cafeteria, catering, shop) with ordering from
competitors' and visitors' phones, and a mobile till for volunteers.

- 🏪 **Setup and catalogue**: create points of sale (direct delivery or queue mode, pay before or
  at pickup), products with variants, stock tracking, per-order and per-person limits
- 🚦 **Opened step by step**: everything is prepared beforehand; then the **pre-orders** (archers'
  space, before the competition, until a date or the eve), the **live food & shop** for the
  customers (phone orders on the day) and the **volunteers' access** (selling at the stand,
  preparing, handing over the pre-orders) are opened apart; opening a way of ordering opens the
  volunteers too; the organiser always sells from their own device
- 🛒 **Ordering**: product selection, cart remembered per phone, live status tracking ("received" →
  "being prepared" → "ready"), estimated wait time, cancellation before pickup; order or pre-order
  **for a given day and time** (lunch ordered in the morning is not prepared too early)
- 🔔 **Phone notification** when the order is ready, even with the page closed (Android; iPhone once
  the page is added to the home screen, iOS 16.4 or later; site served over HTTPS)
- 📺 **Public display** as in fast-food restaurants: orders waiting (with their payment state), being
  prepared (with the estimated time), ready; each column shows how many orders it holds, and each
  order the customer's given name and initial, or nickname
- 👥 **Customers**: licensed archers signed into their archer space, or visitors with a nickname
  (auto-registered at first order; access closed the day after the competition, the nickname stays
  on the orders to tell which ones were honoured)
- 🧾 **Volunteers' till**: sale, payment, order queue sorted by requested time, **wait time set per
  order** (entered at payment, adjusted by the preparer with +2 / +5 / −2 / −5 min buttons); stable
  address and a QR code poster to come back to the till
- 📱 **Volunteer space on the phone**: one top bar for the till, the check-in and the judges, with a
  selector of the posts open to the volunteer; their name opens a menu (their licensee space, sign
  out — of the volunteer space and of the licensee space); a closed post leads to the next open one. A
  licensed volunteer comes in from their **licensee space** (banner and home-page box as soon as one of
  their posts is open), without the organiser's address
- 💰 **Payments**: cash, cheque, card terminal, other means set by the organiser; tab for connected
  licensees (settlement at end of competition); no payment card data is stored on the server
- 👔 **Volunteers**: invited by QR code with organiser validation and a 4-digit verification code,
  or a **licensee added at a distance and ahead** (searched by licence number or name in the licence
  file, then their rights), or of an **official already entered in ianseo's field crew**; pre-set
  accesses (chairman of judges, judge, DOS, shop, check-in) and ianseo **function**, the one proposing
  the other, the function written in the field crew; refund ceilings, rights given
  **per stand** for better autonomy, immediate revocation possible and undoable (the access comes
  back with its rights); unlicensed accounts open from day-before to day-after (auto-deleted next
  day)
- 📊 **Reports** in tabs (open accounts, collections, sales, stock, documents): breakdown per
  stand, per day, per payment method, per volunteer; till closure as PDF and CSV exports; open
  accounts (tab) linked to the Payments page
- 👕 **Shop articles are reserved, then bought at the stand**: from a phone, before or during the competition, an article is
  only reserved, without paying and without commitment; the customer sees it at the stand, decides and pays there
- ↩️ **Article given back** (shops only): taken off an order already handed over, put back in stock if wished, with the
  amount to refund
- 📋 **Copy**: replicate settings and catalogue from a previous competition; stock keeps initial
  quantity; licensed volunteers and their rights on request; the openings are done again for each
  competition
- 🔐 **Payer trust index**: unpaid and late payments computed each night on the competitions whose
  organiser records the payments; only slows down deferred payment (registration paid later,
  pre-order, on account), never an immediate payment; modes: off, observation (administrator only,
  the default), alert (organisers), block (credit refused to a red archer or club unless the
  organiser accepts them); archers see their own level
- 🔁 **The shop of the online registration is taken over**: items, options, stock and orders move
  automatically into food & shop on update, without changing what any archer owes; old links and QR
  codes lead to the new shop

### Check-in desk — checking the participants on site
The check-in and the equipment check of a competition, on the phones of the volunteers and the
judges or on the organiser's computer.

- 🗂️ **Two separate posts**, check-in (documents, payments) and judges (equipment): each shows at
  once the **list of the archers to check** (or already checked), filtered by session, division, class
  and event — filters folded by default, a filter only offers the choices where somebody is left
- 🔎 **Search** apart from the list, in a single field: family name, given name, licence or club, in
  any order, accents ignored; reading of the **back-number QR code** with the camera (Android) or a scanner; a single
  archer found: their file opens at once
- 🪪 **Archer's file**: identity, date of birth, club, licence (in today's federal file or not),
  entries with session, target, division, class and events; then what the post checks — documents
  and payments at the check-in, equipment at the judges'
- ✅ **Check-in**: "Documents compliant" sets the archer to "Can participate", "Documents not
  compliant" to "Cannot participate - Incomplete documentation"; a licence that does not allow to
  shoot keeps its status
- 🏹 **Equipment check** division by division: compliant or not (same status as the check-in),
  **draw weight measured** in pounds, every measurement kept with its time and judge
- 💬 **Notes** of the check-in and the judges, and history of the decisions, shared by both posts
  (a decision can be undone)
- 💰 **Payments**: what the archer owes (registrations, food and shop), collected as at the
  volunteers' till
- 🧾 **Check-in desk till**: what was taken at the desk, by means of payment and by volunteer; at
  the end of a session the organiser counts the drawer and **closes the till** on that session (the
  last closing can be undone); till sheet as a PDF for the current till or a session
- 🔓 **Always there for the organiser**, from their computer or phone; the check-in and the
  equipment check are **opened to the volunteers separately** ("Open the changes to the
  volunteers") — without it, only the organisers act
- 👔 **Rights per person**, given on the Volunteers page (same invitations as the food & shop):
  check-in (registration check, payments) and judges (equipment check); "Check-in" and "Judge"
  presets; the check-in works without the food & shop
- 📋 **Organiser's list**: every participant with the state of the check-in and of the equipment
  (accepted, refused, not seen yet), filters and totals; refused archers appear among the
  anomalies of the competition's home page; the nightly licence check never undoes a refusal

### Volunteers in ianseo — results, printouts, speaker
Volunteers without organiser rights work in ianseo itself, with its usual screens, to help run the
competition — without being able to change its essential settings.

- 🧩 **Five groups of screens**, ticked for each volunteer on the Volunteers page (same invitations
  as the food stands and the check-in, licensed or not):
  - **Printouts**: participant lists, statistics, scorecards (qualification, individual and team
    finals, round robin), rankings, other shoots printout (French rules), final rounds, awards, signs;
  - **Speaker**: the speaker's screens (participants, qualification, finals, round robin);
  - **Participants**: the simple list, with adding, changing and deleting an archer;
  - **Score entry and checks**: standard qualification table, match entry (bracket and table;
    individual, team, round robin), scorecard checks by barcode (qualification, matches, round
    robin);
  - **Sending the results** to ianseo.net, once the organiser has set the on-line codes.

  The competition's home page and the schedule always stay visible, read only, and everyone
  chooses the language of their screens.
- 🎭 **Ready-made accesses**: "Commentator" (printouts and speaker) and "Results" (every group),
  proposed from the person's function in ianseo's field crew
- 🔒 **Everything else is refused**: the menus only show the screens given; a page asked for
  outside them, even by its address, is refused — including what the same ianseo right would usually
  open — and the volunteer cannot switch to another competition. The competition locks
  (Competition › Security) apply to the volunteers too
- 🚪 **Way in** from the volunteer space, choice "ianseo (results)", preferably on a computer; **way
  out** through the bar at the top right. An access withdrawn, a group removed or ianseo closed again
  stop the volunteer at the next page; it ends by itself the day after the competition
- 📋 **Volunteers in ianseo** page (organiser, "Results" menu): opening to the volunteers, what each
  group opens, the volunteers concerned, and the pages refused (what a group would be missing)
- ⏳ The screens of the ISK-NG app (score checks on the field) will follow, once the app works on an
  online server

### Connected assistants — closed by default
- 💬 An archer or an organiser connects the assistant they already use (Claude, ChatGPT) and asks it about
  their own data. **Read only**: to register, cancel or pay, the assistant gives the link of the page
- 🏹 **Archer**: the calendar, a competition in detail, their registrations and waiting lists, scores,
  distinctions and goals, their minimum score for a competition — never another archer's data
- 📊 **Organiser, committee, federation**: figures of the competitions their structure sees — filling, points
  to check, payments by club, summary of the season, survey averages from five answers on. No name, licence nor
  birth date; the results only once the competition is over and published, with initials for the archers under 18
  or of unknown age
- 🔐 The person prepares the connection on the site first, within a quarter of an hour of signing in, gets an address
  of their own to paste in the assistant, then allows it on a page of the site. They see and cut their
  connections at any time; a changed password cuts them all
- 🚦 The administrator opens the service (**Assistants** page), separately for the archers and the organisers, sees
  every connection, and closes everything with one box. The assistants accepted are a closed list
- 📱 **Health of the server on the administrator's phone**: one colour (green, orange, red) by theme, for a widget that
  reads an address with a key of its own — no version, no flaw, no path, and no assistant ever reads it

### Server administrator side
- 🌙 Automatic nightly maintenance: update of ianseo and of the modules, synchronisations
- 💾 Nightly backup of the database and files, plus a copy of the database every 6 hours without
  blocking anything, with an optional encrypted online copy (Google Drive, Dropbox, OneDrive,
  NAS…) — without a valid backup, ianseo is not updated
- ♻️ Guided restore, and checking of a copy without touching the site
- 🚨 Warning to the administrator when the night fails or no longer runs; optional sign of life
  to a monitoring service
- 🩺 **Server state** page: reports the settings that slow down or block an online ianseo server
  (MySQL 8, connections, memory, sessions, import size, oversized sessions, PHP updated but not
  loaded yet, published PHP security flaws not fixed in the version in service, files the web server
  should not hand out, protections of the sign-in cookie…), the system files missing or outdated against the module's templates, and how long
  the site was closed last night, with the fix to apply
- 🌙 **Nightly maintenance without needless closure**: the site only closes while an update of
  the core or of a module is put in place (a few seconds, downloaded in advance); backup,
  licences, logos and the other syncs run with the site open, at low priority
- 📒 **Jobs journal** on the same page: outcome of each scheduled job of the last 14 days
  (nightly maintenance step by step, FFTA licences, foreign licensee files), with the detail of
  each error — the server is followed without a command line
- 🔒 With the sign-in system on, the ianseo **athletes sync** (Participants) is kept to the
  administrator: an empty or forged file would replace the licences of the whole server
- 🌐 So are the **installation and update of ianseo's languages** and its translation editor, which
  write files for the whole server; everyone keeps choosing their own language
- 🕶️ **Anonymise a licensee** across every competition of the server (erasure request):
  registrations to come deleted (the organiser is told of a refund to make when a payment was
  recorded); elsewhere, licence replaced by "ANON", surname, first name, date of birth and photo
  removed, sports results kept; online account deleted
- 📰 **What's new** page: announcements for the archers and the organisers in five languages
  (title, short description, image, link), featured or recent, with how many people opened them
- ❄️ **Seasonal decor** page: a few animated touches around the sign-in page and the archer space,
  sixteen themes along the year (snow, Christmas, new year, Saint Sebastian, Easter, 14 July, Halloween,
  the seasons, the anniversaries of the French Olympic medals…), with the dates of each theme, a trial for
  the administrators only and a preview; off by default, every archer can hide it
- ⚙️ **Server configuration** page: settings that can be changed without the command line
  (passwords never shown; commands and paths reserved to the command line)

## Database

Internal tables created automatically: `Auth` prefix (organiser accounts), `Booking` (licensee
accounts, registrations, shop, payments, check-in desk) and `Shop` (food & shop, volunteers).

Up to version 1.1.17 they were named `AUT_*` and `BK_*`. A server updated from such a version
switches by itself, at the first page opened: each table is renamed in place (rows, indexes and
counters kept), and a view keeps the old name, so that the files deployed in
`Modules/Authentication` keep working until the next deployment. When the MySQL account of ianseo
lacks the `CREATE VIEW` right, the views are left out: deploy again right after the update.
`ianseo-restore` also restores a copy taken before the rename, and migrates it before reopening
the site.

## Access

- Account management and administration: **server administrator**.
- Each organiser: only their own competitions (and those shared with them).
- Each licensee: their own registration space (sign-in with their federation account).
- Each connected assistant: what the person who connected it may read, cut down as said above, never the
  administrator's view.
- Each volunteer in ianseo: only the screens of the groups the organiser gave them, on that
  competition only.
- Each volunteer: on their phone, only the posts the organiser gave them (till, check-in, judges),
  for the time of the competition.
- With the SYNCHRO_FFTA module, the administrator can keep the creation of competitions to the
  FFTA extranet (menu **Active modules**, on the line of that module): « New » is then hidden and leads to
  SYNCHRO_FFTA for everyone but them, and the import of an `.ianseo` file only accepts a competition
  already on the server. The results files read by IMPORT_FFTA stay allowed.
- **Active modules** page: the administrator switches another module off on this server, without
  uninstalling it. Its menus go, its pages and its scheduled tasks stop; its files, settings and
  data stay, and everything comes back when it is switched on again. While a module is off, AUTH
  adds a few lines to ianseo's `Common/DebugOverrides.php`, and takes them away afterwards;
  without AUTH, every module is on.
- **Scoring phones (ISK) kept apart by competition**: ianseo has one list of phones for the whole
  server. With AUTH, each competition only sees and changes the phones that scanned its QR code last,
  « delete all » and the export included.
- **ISK Pro for all or for none**: closed at first, the administrator opens it to every organiser of
  the server with one box (**Active modules** page). Each organiser then chooses it on the page of the
  competition and enters the licence key there. A phone coming from another competition does not keep
  its former target. ISK Live stays closed online; ISK Lite is always open.

## Installation, update, uninstallation

See the [general README](../README.md) for the common principle.

When a new version is published, the ianseo home page tells the administrator, with a link to the
update page. The check reads nothing but the version number, once the page has loaded, at most
every 12 hours. It is switched off on the update page ("Notice on the home page").

After updating from an earlier version to 1.4.20 or a later one, the administrator deploys the
module's files once more (Multi-account hosting › Deployment): until then, the volunteers' access to ianseo stays closed and
nothing else changes. Later versions will no longer need it for the access rules.

> **Sensitive module**: it carries the authentication of the server. Installing, updating and
> removing it must be done by the administrator.
> A removal done without care can make the site unreachable.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

| Statement | Table | Location | Notes |
|---|---|---|---|
| `DELETE FROM` | `LookUpEntries` | `admin/config.php:42` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `admin/index.php:270` | review scope by hand |
| `DELETE FROM` | `TournamentInvolved` | `anonymise-lib.php:250` | — |
| `UPDATE` | `Entries` | `anonymise-lib.php:408` | review scope by hand |
| `DELETE FROM` | `Photos` | `anonymise-lib.php:413` | — |
| `DELETE FROM` | `ExtraData` | `anonymise-lib.php:415` | — |
| `UPDATE` | `ExtraData` | `anonymise-lib.php:417` | — |
| `UPDATE` | `TournamentInvolved` | `anonymise-lib.php:422` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/adopt.php:276` | review scope by hand |
| `UPDATE` | `IdCardElements` | `booking/lib/bib-colour.php:73` | review scope by hand |
| `INSERT INTO` | `ModulesParameters` | `booking/lib/bib-colour.php:81` | — |
| `UPDATE` | `Entries` | `booking/lib/clubmoves.php:94` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/compose.php:161` | — |
| `UPDATE` | `Qualifications` | `booking/lib/compose.php:167` | — |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/fedlic.php:222` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/licences.php:76` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/licences.php:104` | — |
| `UPDATE` | `Entries` | `booking/lib/licences.php:107` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/licences.php:144` | — |
| `UPDATE` | `Entries` | `booking/lib/licences.php:147` | review scope by hand |
| `UPDATE` | `IdCards` | `booking/lib/mandate.php:1515` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/modify.php:151` | review scope by hand |
| `UPDATE` | `Qualifications` | `booking/lib/modify.php:162` | — |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/other.php:215` | review scope by hand |
| `INSERT INTO` | `LookUpEntries` | `booking/lib/other.php:237` | — |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/other.php:410` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `booking/lib/other.php:457` | review scope by hand |
| `UPDATE` | `Tournament` | `booking/lib/postpone.php:211` | review scope by hand |
| `UPDATE` | `Session` | `booking/lib/postpone.php:223` | review scope by hand |
| `UPDATE` | `DistanceInformation` | `booking/lib/postpone.php:233` | review scope by hand |
| `UPDATE` | `Session` | `booking/lib/postpone.php:239` | review scope by hand |
| `UPDATE` | `DistanceInformation` | `booking/lib/postpone.php:240` | review scope by hand |
| `UPDATE` | `Scheduler` | `booking/lib/postpone.php:241` | review scope by hand |
| `UPDATE` | `FinSchedule` | `booking/lib/postpone.php:243` | review scope by hand |
| `UPDATE` | `FinWarmup` | `booking/lib/postpone.php:244` | review scope by hand |
| `UPDATE` | `RoundRobinMatches` | `booking/lib/postpone.php:245` | review scope by hand |
| `UPDATE` | `RoundRobinGroup` | `booking/lib/postpone.php:246` | review scope by hand |
| `UPDATE` | `RoundRobinLevel` | `booking/lib/postpone.php:247` | review scope by hand |
| `UPDATE` | `RunArcheryRank` | `booking/lib/postpone.php:248` | review scope by hand |
| `UPDATE` | `Classes` | `booking/lib/postpone.php:260` | — |
| `INSERT INTO` | `Countries` | `booking/lib/registration.php:392` | — |
| `UPDATE` | `Countries` | `booking/lib/registration.php:396` | review scope by hand |
| `UPDATE` | `Entries` | `booking/lib/registration.php:455` | review scope by hand |
| `INSERT INTO` | `Entries` | `booking/lib/registration.php:754` | — |
| `INSERT INTO` | `Qualifications` | `booking/lib/registration.php:761` | — |
| `UPDATE` | `Entries` | `booking/lib/schema.php:1052` | — |
| `UPDATE` | `Qualifications` | `booking/lib/targets.php:256` | — |
| `UPDATE` | `Qualifications` | `booking/lib/targets.php:900` | — |
| `UPDATE` | `Tournament` | `isk-lib.php:91` | review scope by hand |
| `DELETE FROM` | `IskDevices` | `isk-lib.php:158` | review scope by hand |
| `UPDATE` | `IskDevices` | `isk-lib.php:317` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `licsync-lib.php:283` | review scope by hand |
| `INSERT INTO` | `LookUpEntries` | `licsync-lib.php:299` | — |
| `UPDATE` | `LookUpPaths` | `licsync-lib.php:303` | review scope by hand |
| `DELETE FROM` | `LookUpEntries` | `licsync-lib.php:339` | review scope by hand |
| `INSERT IGNORE INTO` | `LookUpEntries` | `licsync-lib.php:350` | — |
| `INSERT INTO` | `LookUpPaths` | `licsync-lib.php:386` | — |
| `UPDATE` | `Entries` | `licsync-lib.php:404` | — |
| `UPDATE` | `Entries` | `licsync-lib.php:417` | — |
| `UPDATE` | `Entries` | `licsync-lib.php:427` | — |
| `INSERT INTO` | `Flags` | `logos-lib.php:271` | — |
| `INSERT INTO` | `Flags` | `logos-lib.php:330` | — |
| `INSERT INTO` | `Parameters` | `news-lib.php:117` | — |
| `UPDATE` | `Entries` | `shop/lib/desk.php:261` | review scope by hand |
| `INSERT INTO` | `Countries` | `shop/lib/officials.php:130` | — |
| `DELETE FROM` | `TournamentInvolved` | `shop/lib/officials.php:165` | — |
| `UPDATE` | `TournamentInvolved` | `shop/lib/officials.php:167` | review scope by hand |
| `INSERT INTO` | `TournamentInvolved` | `shop/lib/officials.php:194` | — |

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `INSERT INTO` | `AuthUsers` | `admin/index.php:129` | — |
| `UPDATE` | `AuthUsers` | `admin/index.php:152` | — |
| `UPDATE` | `AuthSessions` | `admin/index.php:163` | — |
| `UPDATE` | `AuthUsers` | `admin/index.php:174` | — |
| `UPDATE` | `AuthUsers` | `admin/index.php:185` | — |
| `DELETE FROM` | `AuthUsers` | `admin/index.php:209` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:226` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:227` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:232` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:237` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:243` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:244` | — |
| `UPDATE` | `BookingArchers` | `admin/index.php:252` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:253` | — |
| `DELETE FROM` | `BookingSessions` | `admin/index.php:258` | — |
| `DELETE FROM` | `BookingPalmares` | `admin/index.php:262` | — |
| `DELETE FROM` | `BookingWaAthletes` | `admin/index.php:264` | — |
| `DELETE FROM` | `BookingDelegates` | `admin/index.php:265` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `admin/index.php:267` | — |
| `DELETE FROM` | `BookingArchers` | `admin/index.php:273` | — |
| `DELETE FROM` | `AuthNewsSeen` | `admin/news.php:32` | — |
| `DELETE FROM` | `AuthNews` | `admin/news.php:33` | — |
| `UPDATE` | `AuthNews` | `admin/news.php:77` | — |
| `INSERT INTO` | `AuthNews` | `admin/news.php:79` | — |
| `DELETE FROM` | `BookingShopOrders` | `anonymise-lib.php:251` | — |
| `DELETE FROM` | `BookingPayments` | `anonymise-lib.php:252` | — |
| `UPDATE` | `BookingRegistrations` | `anonymise-lib.php:288` | — |
| `UPDATE` | `BookingRegistrations` | `anonymise-lib.php:289` | — |
| `UPDATE` | `BookingRegistrations` | `anonymise-lib.php:290` | — |
| `DELETE FROM` | `BookingOrgWishes` | `anonymise-lib.php:294` | — |
| `UPDATE` | `BookingOrgWishes` | `anonymise-lib.php:295` | — |
| `UPDATE` | `BookingLedger` | `anonymise-lib.php:300` | — |
| `UPDATE` | `BookingLedger` | `anonymise-lib.php:301` | — |
| `DELETE FROM` | `BookingPalmares` | `anonymise-lib.php:304` | — |
| `DELETE FROM` | `BookingWaAthletes` | `anonymise-lib.php:306` | — |
| `DELETE FROM` | `BookingDelegates` | `anonymise-lib.php:307` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `anonymise-lib.php:309` | — |
| `UPDATE IGNORE` | `BookingPayments` | `anonymise-lib.php:311` | — |
| `DELETE FROM` | `BookingPayments` | `anonymise-lib.php:312` | — |
| `UPDATE IGNORE` | `BookingShopOrders` | `anonymise-lib.php:315` | — |
| `DELETE FROM` | `BookingShopOrders` | `anonymise-lib.php:316` | — |
| `UPDATE` | `ShopOrders` | `anonymise-lib.php:319` | — |
| `DELETE FROM` | `ShopStaffSessions` | `anonymise-lib.php:322` | — |
| `UPDATE` | `ShopStaff` | `anonymise-lib.php:324` | — |
| `UPDATE` | `BookingSurveys` | `anonymise-lib.php:330` | — |
| `DELETE FROM` | `BookingSurveyVoters` | `anonymise-lib.php:332` | — |
| `UPDATE` | `BookingSiteSurveys` | `anonymise-lib.php:334` | — |
| `DELETE FROM` | `BookingSiteVoters` | `anonymise-lib.php:336` | — |
| `UPDATE` | `BookingLog` | `anonymise-lib.php:338` | — |
| `UPDATE` | `BookingLog` | `anonymise-lib.php:340` | — |
| `UPDATE` | `AuthTickets` | `anonymise-lib.php:343` | — |
| `UPDATE` | `AuthLog` | `anonymise-lib.php:344` | — |
| `UPDATE` | `BookingClubMoves` | `anonymise-lib.php:346` | — |
| `UPDATE` | `BookingRefunds` | `anonymise-lib.php:347` | — |
| `UPDATE` | `BookingReimportConflicts` | `anonymise-lib.php:349` | — |
| `DELETE FROM` | `BookingChecks` | `anonymise-lib.php:352` | — |
| `DELETE FROM` | `BookingCheckLog` | `anonymise-lib.php:353` | — |
| `DELETE FROM` | `BookingWaitlist` | `anonymise-lib.php:391` | — |
| `DELETE FROM` | `BookingSessions` | `anonymise-lib.php:430` | — |
| `DELETE FROM` | `BookingClubManagers` | `anonymise-lib.php:433` | — |
| `DELETE FROM` | `BookingArchers` | `anonymise-lib.php:434` | — |
| `UPDATE` | `BookingWaitlist` | `anonymise-lib.php:439` | — |
| `UPDATE` | `BookingWaitlist` | `anonymise-lib.php:440` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/admin/competition.php:97` | — |
| `UPDATE` | `BookingCompetitions` | `booking/admin/competition.php:124` | — |
| `UPDATE` | `BookingCompetitions` | `booking/admin/competition.php:140` | — |
| `UPDATE` | `BookingCompetitions` | `booking/admin/competition.php:292` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/adopt.php:95` | — |
| `INSERT INTO` | `BookingReimportConflicts` | `booking/lib/adopt.php:156` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/adopt.php:225` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:229` | — |
| `UPDATE` | `BookingReimportConflicts` | `booking/lib/adopt.php:240` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/adopt.php:295` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:329` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:352` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/adopt.php:370` | — |
| `UPDATE` | `BookingMoved` | `booking/lib/adopt.php:464` | — |
| `REPLACE INTO` | `BookingMoved` | `booking/lib/adopt.php:465` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/adopt.php:512` | — |
| `DELETE FROM` | `ShopSettings` | `booking/lib/adopt.php:515` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/adopt.php:593` | — |
| `INSERT INTO` | `BookingRegistrations` | `booking/lib/adopt.php:645` | — |
| `INSERT INTO` | `BookingLog` | `booking/lib/archer.php:47` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/archer.php:216` | — |
| `INSERT INTO` | `BookingArchers` | `booking/lib/archer.php:220` | — |
| `INSERT INTO` | `BookingSessions` | `booking/lib/archer.php:234` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:238` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/archer.php:240` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:258` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:326` | — |
| `UPDATE` | `BookingSessions` | `booking/lib/archer.php:331` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/archer.php:343` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/caps.php:201` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/caps.php:208` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/caps.php:276` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/caps.php:282` | — |
| `DELETE FROM` | `BookingTargetCaps` | `booking/lib/caps.php:382` | — |
| `INSERT INTO` | `BookingTargetCaps` | `booking/lib/caps.php:387` | — |
| `DELETE FROM` | `BookingTargetCaps` | `booking/lib/caps.php:395` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/clubmoves.php:100` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/clubmoves.php:106` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/clubmoves.php:125` | — |
| `INSERT INTO` | `BookingClubMoves` | `booking/lib/clubmoves.php:146` | — |
| `UPDATE` | `BookingClubMoves` | `booking/lib/clubmoves.php:195` | — |
| `UPDATE` | `BookingClubMoves` | `booking/lib/clubmoves.php:286` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/competition.php:529` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:538` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:567` | — |
| `DELETE FROM` | `BookingSessionRules` | `booking/lib/competition.php:576` | — |
| `INSERT INTO` | `BookingSessionRules` | `booking/lib/competition.php:577` | — |
| `DELETE FROM` | `BookingTargetCaps` | `booking/lib/competition.php:627` | — |
| `INSERT INTO` | `BookingTargetCaps` | `booking/lib/competition.php:635` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/competition.php:760` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:923` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/competition.php:946` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:949` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:954` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:994` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/competition.php:1013` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1022` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1026` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1030` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1035` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/competition.php:1037` | — |
| `REPLACE INTO` | `BookingFieldUndo` | `booking/lib/compose.php:204` | — |
| `DELETE FROM` | `BookingAutoPlaces` | `booking/lib/compose.php:241` | — |
| `REPLACE INTO` | `BookingAutoPlaces` | `booking/lib/compose.php:246` | — |
| `DELETE FROM` | `BookingFieldUndo` | `booking/lib/compose.php:247` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/delegates.php:84` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/delegates.php:97` | — |
| `INSERT IGNORE INTO` | `BookingDelegates` | `booking/lib/delegates.php:156` | — |
| `DELETE FROM` | `BookingDelegates` | `booking/lib/delegates.php:162` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/events.php:319` | — |
| `DELETE FROM` | `BookingFedLicences` | `booking/lib/fedlic.php:188` | — |
| `INSERT IGNORE INTO` | `BookingFedLicences` | `booking/lib/fedlic.php:189` | — |
| `INSERT INTO` | `BookingFedSources` | `booking/lib/fedlic.php:241` | — |
| `DELETE FROM` | `BookingFedLicences` | `booking/lib/fedlic.php:334` | — |
| `DELETE FROM` | `BookingFedSources` | `booking/lib/fedlic.php:335` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/fedlic.php:376` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/ffta-event.php:109` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/ffta.php:116` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/geo.php:198` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/geo.php:202` | — |
| `INSERT INTO` | `BookingSeasonGoals` | `booking/lib/goals.php:413` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `booking/lib/goals.php:426` | — |
| `DELETE FROM` | `BookingSeasonGoals` | `booking/lib/goals.php:432` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/ics.php:193` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/ics.php:200` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/licences.php:108` | — |
| `INSERT INTO` | `BookingWaitlist` | `booking/lib/licences.php:126` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/licences.php:151` | — |
| `UPDATE` | `BookingClubMoves` | `booking/lib/licences.php:152` | — |
| `INSERT INTO` | `BookingCompetitions` | `booking/lib/mandate.php:281` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/modify.php:196` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/orgwishes.php:76` | — |
| `INSERT INTO` | `BookingOrgWishes` | `booking/lib/orgwishes.php:83` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/orgwishes.php:175` | — |
| `DELETE FROM` | `BookingOrgWishes` | `booking/lib/orgwishes.php:182` | — |
| `INSERT INTO` | `BookingArchers` | `booking/lib/other.php:267` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/other.php:307` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/other.php:405` | — |
| `DELETE FROM` | `BookingClubManagers` | `booking/lib/other.php:408` | — |
| `DELETE FROM` | `BookingWaAthletes` | `booking/lib/other.php:415` | — |
| `DELETE FROM` | `BookingDelegates` | `booking/lib/other.php:416` | — |
| `DELETE FROM` | `BookingArchers` | `booking/lib/other.php:419` | — |
| `DELETE FROM` | `BookingSessions` | `booking/lib/other.php:449` | — |
| `DELETE FROM` | `BookingWaitlist` | `booking/lib/other.php:452` | — |
| `DELETE FROM` | `BookingPalmares` | `booking/lib/other.php:453` | — |
| `DELETE FROM` | `BookingWaAthletes` | `booking/lib/other.php:454` | — |
| `DELETE FROM` | `BookingDelegates` | `booking/lib/other.php:455` | — |
| `DELETE FROM` | `BookingArchers` | `booking/lib/other.php:459` | — |
| `DELETE FROM` | `BookingPalmares` | `booking/lib/palmares.php:420` | — |
| `INSERT INTO` | `BookingPalmares` | `booking/lib/palmares.php:429` | — |
| `DELETE FROM` | `BookingPalmares` | `booking/lib/palmares.php:442` | — |
| `INSERT INTO` | `BookingPayments` | `booking/lib/payment.php:233` | — |
| `UPDATE` | `BookingPayments` | `booking/lib/payment.php:379` | — |
| `INSERT IGNORE INTO` | `BookingCompetitions` | `booking/lib/payment.php:865` | — |
| `INSERT INTO` | `BookingLedger` | `booking/lib/payment.php:872` | — |
| `INSERT INTO` | `BookingLedger` | `booking/lib/payment.php:928` | — |
| `UPDATE` | `BookingLedger` | `booking/lib/payment.php:944` | — |
| `INSERT INTO` | `BookingRefunds` | `booking/lib/payment.php:1075` | — |
| `UPDATE` | `BookingRefunds` | `booking/lib/payment.php:1104` | — |
| `UPDATE` | `ShopOrders` | `booking/lib/postpone.php:249` | — |
| `UPDATE` | `ShopSettings` | `booking/lib/postpone.php:253` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/postpone.php:283` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/postpone.php:293` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/postpone.php:313` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/postpone.php:394` | — |
| `INSERT INTO` | `BookingRankCatalogs` | `booking/lib/rankings.php:514` | — |
| `INSERT INTO` | `BookingRankLists` | `booking/lib/rankings.php:522` | — |
| `DELETE FROM` | `BookingRankEntries` | `booking/lib/rankings.php:536` | — |
| `DELETE FROM` | `BookingRankLists` | `booking/lib/rankings.php:537` | — |
| `INSERT INTO` | `BookingRankCatalogs` | `booking/lib/rankings.php:539` | — |
| `UPDATE` | `BookingRankLists` | `booking/lib/rankings.php:582` | — |
| `DELETE FROM` | `BookingRankEntries` | `booking/lib/rankings.php:595` | — |
| `INSERT IGNORE INTO` | `BookingRankEntries` | `booking/lib/rankings.php:604` | — |
| `UPDATE` | `BookingRankLists` | `booking/lib/rankings.php:607` | — |
| `DELETE FROM` | `BookingRankEntries` | `booking/lib/rankings.php:621` | — |
| `DELETE FROM` | `BookingRankLists` | `booking/lib/rankings.php:622` | — |
| `DELETE FROM` | `BookingRankCatalogs` | `booking/lib/rankings.php:624` | — |
| `UPDATE` | `BookingArchers` | `booking/lib/registration.php:510` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/registration.php:640` | — |
| `INSERT INTO` | `BookingRegistrations` | `booking/lib/registration.php:764` | — |
| `DELETE FROM` | `BookingRegistrations` | `booking/lib/registration.php:906` | — |
| `DELETE FROM` | `BookingOrgWishes` | `booking/lib/registration.php:907` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:216` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:227` | — |
| `ALTER TABLE` | `BookingCompetitions` | `booking/lib/schema.php:231` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:237` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/schema.php:298` | — |
| `UPDATE` | `BookingTargetCaps` | `booking/lib/schema.php:334` | — |
| `INSERT IGNORE INTO` | `BookingSurveyVoters` | `booking/lib/schema.php:479` | — |
| `UPDATE` | `BookingSiteSurveys` | `booking/lib/schema.php:512` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:603` | — |
| `ALTER TABLE` | `BookingSessionRules` | `booking/lib/schema.php:647` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:657` | — |
| `UPDATE` | `BookingLedger` | `booking/lib/schema.php:793` | — |
| `UPDATE` | `BookingLedger` | `booking/lib/schema.php:797` | — |
| `ALTER TABLE` | `BookingCompetitions` | `booking/lib/schema.php:1002` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/schema.php:1102` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:1120` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/schema.php:1190` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/sessionrules.php:168` | — |
| `UPDATE` | `BookingSessionRules` | `booking/lib/sessionrules.php:198` | — |
| `DELETE FROM` | `BookingSessionRules` | `booking/lib/sessionrules.php:463` | — |
| `INSERT INTO` | `BookingSessionRules` | `booking/lib/sessionrules.php:468` | — |
| `DELETE FROM` | `BookingSiteSurveys` | `booking/lib/site-survey.php:100` | — |
| `DELETE FROM` | `BookingSiteVoters` | `booking/lib/site-survey.php:101` | — |
| `INSERT INTO` | `BookingSiteSurveys` | `booking/lib/site-survey.php:111` | — |
| `INSERT IGNORE INTO` | `BookingSiteVoters` | `booking/lib/site-survey.php:114` | — |
| `UPDATE` | `BookingSiteSurveys` | `booking/lib/site-survey.php:185` | — |
| `DELETE FROM` | `BookingSurveys` | `booking/lib/survey.php:202` | — |
| `DELETE FROM` | `BookingSurveyVoters` | `booking/lib/survey.php:203` | — |
| `INSERT INTO` | `BookingSurveys` | `booking/lib/survey.php:210` | — |
| `INSERT IGNORE INTO` | `BookingSurveyVoters` | `booking/lib/survey.php:213` | — |
| `UPDATE` | `BookingSurveys` | `booking/lib/survey.php:312` | — |
| `REPLACE INTO` | `BookingAutoPlaces` | `booking/lib/targets.php:267` | — |
| `INSERT IGNORE INTO` | `BookingAutoPlaces` | `booking/lib/targets.php:271` | — |
| `DELETE FROM` | `BookingAutoPlaces` | `booking/lib/targets.php:277` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/targets.php:874` | — |
| `UPDATE` | `BookingRegistrations` | `booking/lib/targets.php:890` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/targets.php:1106` | — |
| `UPDATE` | `BookingCompetitions` | `booking/lib/targets.php:1120` | — |
| `INSERT INTO` | `BookingArchers` | `booking/lib/transfer.php:515` | — |
| `INSERT INTO` | `AuthShare` | `booking/lib/transfer.php:537` | — |
| `INSERT IGNORE INTO` | `AuthShareClub` | `booking/lib/transfer.php:544` | — |
| `REPLACE INTO` | `BookingWaAthletes` | `booking/lib/wahistory.php:276` | — |
| `DELETE FROM` | `BookingWaAthletes` | `booking/lib/wahistory.php:285` | — |
| `INSERT INTO` | `BookingWaitlist` | `booking/lib/waitlist.php:123` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:156` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:310` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:330` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:351` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:407` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:416` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:431` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:511` | — |
| `DELETE FROM` | `BookingWaitlist` | `booking/lib/waitlist.php:519` | — |
| `DELETE FROM` | `BookingWaitlist` | `booking/lib/waitlist.php:542` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:565` | — |
| `UPDATE` | `BookingWaitlist` | `booking/lib/waitlist.php:591` | — |
| `UPDATE` | `BookingArchers` | `booking/public/licence.php:26` | — |
| `UPDATE` | `BookingArchers` | `booking/public/other.php:35` | — |
| `UPDATE` | `BookingArchers` | `booking/public/profile.php:75` | — |
| `DELETE FROM` | `BookingSessions` | `booking/public/profile.php:78` | — |
| `UPDATE` | `BookingArchers` | `booking/public/security.php:34` | — |
| `DELETE FROM` | `BookingSessions` | `booking/public/security.php:35` | — |
| `UPDATE` | `BookingArchers` | `booking/public/security.php:55` | — |
| `DELETE FROM` | `BookingSessions` | `booking/public/security.php:57` | — |
| `INSERT INTO` | `AuthShare` | `guard-lib.php:124` | — |
| `INSERT INTO` | `AuthShare` | `index.php:43` | — |
| `DELETE FROM` | `AuthShareClub` | `index.php:53` | — |
| `INSERT IGNORE INTO` | `AuthShareClub` | `index.php:55` | — |
| `UPDATE` | `AuthShare` | `index.php:64` | — |
| `ALTER TABLE` | `AuthUsers` | `legal-lib.php:352` | — |
| `UPDATE` | `AuthUsers` | `legal-lib.php:370` | — |
| `UPDATE` | `BookingArchers` | `legal-lib.php:386` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:185` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:193` | — |
| `ALTER TABLE` | `AuthShare` | `lib.php:214` | — |
| `ALTER TABLE` | `AuthShare` | `lib.php:221` | — |
| `UPDATE` | `AuthShare` | `lib.php:223` | — |
| `ALTER TABLE` | `AuthClaim` | `lib.php:248` | — |
| `ALTER TABLE` | `AuthSessions` | `lib.php:279` | — |
| `ALTER TABLE` | `AuthSessions` | `lib.php:288` | — |
| `ALTER TABLE` | `AuthSessions` | `lib.php:295` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:299` | — |
| `ALTER TABLE` | `AuthUsers` | `lib.php:304` | — |
| `ALTER TABLE` | `AuthTickets` | `lib.php:335` | — |
| `ALTER TABLE` | `AuthTickets` | `lib.php:345` | — |
| `INSERT INTO` | `AuthJobs` | `lib.php:423` | — |
| `INSERT INTO` | `AuthLog` | `lib.php:485` | — |
| `DELETE FROM` | `AuthLog` | `lib.php:519` | — |
| `DELETE FROM` | `AuthJobs` | `lib.php:520` | — |
| `DELETE FROM` | `BookingLog` | `lib.php:523` | — |
| `INSERT INTO` | `AuthTickets` | `lib.php:611` | — |
| `UPDATE` | `AuthTickets` | `lib.php:652` | — |
| `UPDATE` | `AuthTickets` | `lib.php:674` | — |
| `UPDATE` | `AuthTickets` | `lib.php:689` | — |
| `DELETE FROM` | `AuthTickets` | `lib.php:695` | — |
| `INSERT INTO` | `AuthSessions` | `lib.php:983` | — |
| `DELETE FROM` | `AuthSessions` | `lib.php:988` | — |
| `DELETE FROM` | `AuthSessions` | `lib.php:1016` | — |
| `UPDATE` | `AuthSessions` | `lib.php:1020` | — |
| `DELETE FROM` | `AuthSessions` | `lib.php:1029` | — |
| `UPDATE` | `BookingCompetitions` | `lib.php:1154` | — |
| `DELETE FROM` | `AuthShare` | `lib.php:1162` | — |
| `DELETE FROM` | `AuthShareClub` | `lib.php:1163` | — |
| `INSERT INTO` | `AuthClaim` | `lib.php:1205` | — |
| `DELETE FROM` | `AuthClaim` | `lib.php:1237` | — |
| `DELETE FROM` | `AuthClaim` | `lib.php:1543` | — |
| `DELETE FROM` | `AuthClaim` | `lib.php:1554` | — |
| `UPDATE` | `AuthSessions` | `lib.php:1619` | — |
| `UPDATE` | `AuthSessions` | `lib.php:1628` | — |
| `UPDATE` | `AuthUsers` | `lib.php:1878` | — |
| `UPDATE` | `AuthUsers` | `lib.php:2011` | — |
| `UPDATE` | `AuthUsers` | `lib.php:2973` | — |
| `UPDATE` | `AuthUsers` | `lib.php:3014` | — |
| `INSERT INTO` | `AuthUsers` | `lib.php:3020` | — |
| `UPDATE` | `BookingArchers` | `login.php:99` | — |
| `INSERT INTO` | `AuthClubLogos` | `logos-lib.php:158` | — |
| `UPDATE` | `AuthClubLogos` | `logos-lib.php:166` | — |
| `UPDATE` | `AuthClubLogos` | `logos-lib.php:177` | — |
| `DELETE FROM` | `AuthClubLogos` | `logos-lib.php:353` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:35` | — |
| `INSERT INTO` | `AuthMcpGrants` | `mcp/lib/grants.php:38` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:68` | — |
| `DELETE FROM` | `AuthMcpTokens` | `mcp/lib/grants.php:71` | — |
| `INSERT IGNORE INTO` | `AuthMcpTokens` | `mcp/lib/grants.php:80` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:92` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:103` | — |
| `UPDATE` | `AuthMcpTokens` | `mcp/lib/grants.php:120` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:177` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/grants.php:228` | — |
| `INSERT INTO` | `AuthMcpCalls` | `mcp/lib/grants.php:245` | — |
| `UPDATE` | `AuthMcpCalls` | `mcp/lib/grants.php:264` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/hooks.php:22` | — |
| `DELETE FROM` | `AuthMcpTokens` | `mcp/lib/hooks.php:29` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/hooks.php:30` | — |
| `DELETE FROM` | `AuthMcpGrants` | `mcp/lib/hooks.php:40` | — |
| `DELETE FROM` | `AuthMcpTokens` | `mcp/lib/hooks.php:48` | — |
| `DELETE FROM` | `AuthMcpCalls` | `mcp/lib/hooks.php:49` | — |
| `DELETE FROM` | `AuthMcpGrants` | `mcp/lib/hooks.php:50` | — |
| `UPDATE` | `BookingSessions` | `mcp/lib/hooks.php:62` | — |
| `UPDATE` | `AuthSessions` | `mcp/lib/hooks.php:64` | — |
| `UPDATE` | `BookingSessions` | `mcp/lib/hooks.php:76` | — |
| `UPDATE` | `AuthMcpGrants` | `mcp/lib/page.php:174` | — |
| `UPDATE` | `BookingCompetitions` | `mcp/lib/state.php:47` | — |
| `INSERT INTO` | `AuthNews` | `news-lib.php:110` | — |
| `INSERT INTO` | `AuthNewsSeen` | `news-lib.php:241` | — |
| `UPDATE` | `AuthUsers` | `prefs-lib.php:63` | — |
| `UPDATE` | `BookingArchers` | `prefs-lib.php:89` | — |
| `UPDATE` | `ShopStands` | `shop/lib/catalog-admin.php:170` | — |
| `INSERT INTO` | `ShopStands` | `shop/lib/catalog-admin.php:172` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/catalog-admin.php:188` | — |
| `DELETE FROM` | `ShopStands` | `shop/lib/catalog-admin.php:189` | — |
| `DELETE FROM` | `ShopVariants` | `shop/lib/catalog-admin.php:202` | — |
| `DELETE FROM` | `ShopStockMoves` | `shop/lib/catalog-admin.php:203` | — |
| `DELETE FROM` | `ShopProducts` | `shop/lib/catalog-admin.php:204` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/catalog-admin.php:370` | — |
| `INSERT INTO` | `ShopProducts` | `shop/lib/catalog-admin.php:373` | — |
| `DELETE FROM` | `ShopStockMoves` | `shop/lib/catalog-admin.php:389` | — |
| `DELETE FROM` | `ShopVariants` | `shop/lib/catalog-admin.php:390` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/catalog-admin.php:397` | — |
| `INSERT INTO` | `ShopVariants` | `shop/lib/catalog-admin.php:400` | — |
| `DELETE FROM` | `ShopStockMoves` | `shop/lib/catalog-admin.php:412` | — |
| `DELETE FROM` | `ShopVariants` | `shop/lib/catalog-admin.php:413` | — |
| `INSERT IGNORE INTO` | `ShopSettings` | `shop/lib/common.php:111` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/common.php:150` | — |
| `UPDATE IGNORE` | `ShopSettings` | `shop/lib/common.php:162` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/copy.php:162` | — |
| `DELETE FROM` | `ShopStands` | `shop/lib/copy.php:163` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/copy.php:167` | — |
| `INSERT INTO` | `ShopStands` | `shop/lib/copy.php:175` | — |
| `INSERT INTO` | `ShopProducts` | `shop/lib/copy.php:187` | — |
| `INSERT INTO` | `ShopVariants` | `shop/lib/copy.php:200` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/customer.php:46` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/customer.php:79` | — |
| `INSERT INTO` | `ShopGuests` | `shop/lib/customer.php:85` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/customer.php:98` | — |
| `UPDATE` | `ShopDeskCloses` | `shop/lib/desk-cash.php:126` | — |
| `INSERT INTO` | `ShopDeskCloses` | `shop/lib/desk-cash.php:214` | — |
| `UPDATE` | `BookingLedger` | `shop/lib/desk-cash.php:217` | — |
| `UPDATE` | `BookingLedger` | `shop/lib/desk-cash.php:235` | — |
| `DELETE FROM` | `ShopDeskCloses` | `shop/lib/desk-cash.php:236` | — |
| `INSERT IGNORE INTO` | `BookingCheckEntries` | `shop/lib/desk.php:259` | — |
| `INSERT INTO` | `BookingCheckLog` | `shop/lib/desk.php:494` | — |
| `DELETE FROM` | `BookingChecks` | `shop/lib/desk.php:545` | — |
| `REPLACE INTO` | `BookingChecks` | `shop/lib/desk.php:548` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:46` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:51` | — |
| `INSERT INTO` | `ShopInvites` | `shop/lib/invite.php:57` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:100` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/invite.php:111` | — |
| `INSERT INTO` | `ShopStands` | `shop/lib/legacy.php:118` | — |
| `INSERT INTO` | `ShopProducts` | `shop/lib/legacy.php:134` | — |
| `INSERT INTO` | `ShopVariants` | `shop/lib/legacy.php:145` | — |
| `UPDATE` | `ShopStands` | `shop/lib/legacy.php:155` | — |
| `INSERT INTO` | `ShopOrders` | `shop/lib/legacy.php:165` | — |
| `INSERT INTO` | `ShopOrderLines` | `shop/lib/legacy.php:175` | — |
| `INSERT INTO` | `ShopStockMoves` | `shop/lib/legacy.php:180` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/legacy.php:186` | — |
| `UPDATE` | `ShopStands` | `shop/lib/orders.php:329` | — |
| `INSERT INTO` | `ShopOrders` | `shop/lib/orders.php:341` | — |
| `INSERT INTO` | `ShopOrderLines` | `shop/lib/orders.php:366` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:371` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:433` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:460` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:484` | — |
| `UPDATE` | `ShopOrderLines` | `shop/lib/orders.php:499` | — |
| `UPDATE` | `ShopOrderLines` | `shop/lib/orders.php:539` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:549` | — |
| `UPDATE` | `ShopOrderLines` | `shop/lib/orders.php:634` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/orders.php:640` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/pay.php:160` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/pay.php:257` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/purge.php:64` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/purge.php:65` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/purge.php:66` | — |
| `DELETE FROM` | `ShopInvites` | `shop/lib/purge.php:72` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/purge.php:100` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/purge.php:103` | — |
| `DELETE FROM` | `ShopInvites` | `shop/lib/purge.php:107` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/purge.php:108` | — |
| `UPDATE` | `ShopGuests` | `shop/lib/purge.php:125` | — |
| `DELETE FROM` | `ShopStaff` | `shop/lib/purge.php:145` | — |
| `DELETE FROM` | `ShopStaffLog` | `shop/lib/purge.php:147` | — |
| `DELETE FROM` | `ShopInvites` | `shop/lib/purge.php:149` | — |
| `DELETE FROM` | `ShopGuests` | `shop/lib/purge.php:151` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/purge.php:153` | — |
| `UPDATE` | `ShopOrders` | `shop/lib/purge.php:155` | — |
| `INSERT IGNORE INTO` | `ShopPushKeys` | `shop/lib/push.php:89` | — |
| `INSERT INTO` | `ShopPush` | `shop/lib/push.php:171` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:182` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:191` | — |
| `UPDATE` | `ShopPush` | `shop/lib/push.php:247` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:249` | — |
| `UPDATE` | `ShopPush` | `shop/lib/push.php:251` | — |
| `DELETE FROM` | `ShopPush` | `shop/lib/push.php:252` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/schema.php:353` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/schema.php:362` | — |
| `UPDATE` | `ShopSettings` | `shop/lib/schema.php:365` | — |
| `INSERT INTO` | `ShopStaffSessions` | `shop/lib/staff-session.php:36` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:42` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:45` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:55` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:99` | — |
| `UPDATE` | `ShopStaffSessions` | `shop/lib/staff-session.php:118` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:120` | — |
| `INSERT INTO` | `ShopStaffSessions` | `shop/lib/staff-session.php:140` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:144` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:147` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:155` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff-session.php:182` | — |
| `UPDATE` | `ShopStaffSessions` | `shop/lib/staff-session.php:200` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff-session.php:202` | — |
| `INSERT INTO` | `ShopStaffLog` | `shop/lib/staff.php:388` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:435` | — |
| `INSERT INTO` | `ShopStaffStands` | `shop/lib/staff.php:437` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:467` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:493` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:496` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:518` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:534` | — |
| `UPDATE` | `ShopInvites` | `shop/lib/staff.php:537` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:547` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:564` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:589` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:595` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:645` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:675` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:676` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:679` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:812` | — |
| `DELETE FROM` | `ShopStaffStands` | `shop/lib/staff.php:813` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:815` | — |
| `INSERT INTO` | `ShopStaff` | `shop/lib/staff.php:884` | — |
| `UPDATE` | `ShopStaff` | `shop/lib/staff.php:908` | — |
| `DELETE FROM` | `ShopStaffSessions` | `shop/lib/staff.php:912` | — |
| `INSERT INTO` | `ShopStockMoves` | `shop/lib/stock.php:28` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/stock.php:56` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/stock.php:59` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/stock.php:75` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/stock.php:78` | — |
| `UPDATE` | `ShopVariants` | `shop/lib/stock.php:134` | — |
| `UPDATE` | `ShopProducts` | `shop/lib/stock.php:137` | — |
| `UPDATE` | `ShopStockMoves` | `shop/lib/till.php:525` | — |
| `UPDATE` | `ShopStands` | `shop/lib/till.php:538` | — |
| `DELETE FROM` | `ShopGuests` | `shop/public/api/order.php:66` | — |
| `UPDATE` | `ShopOrders` | `shop/public/api/seen.php:16` | — |
| `UPDATE` | `ShopStaff` | `shop/staff/login.php:113` | — |
| `UPDATE` | `ShopStaff` | `shop/staff/login.php:122` | — |
| `UPDATE` | `ShopStaff` | `shop/staff/login.php:123` | — |
| `UPDATE` | `BookingSessions` | `space-lib.php:77` | — |
| `UPDATE` | `AuthSessions` | `space-lib.php:99` | — |
| `UPDATE` | `AuthSessions` | `space-lib.php:104` | — |
| `UPDATE` | `AuthSessions` | `space-lib.php:114` | — |
| `UPDATE` | `AuthUsers` | `space-lib.php:160` | — |
| `UPDATE` | `AuthUsers` | `space-lib.php:161` | — |
| `UPDATE` | `AuthUsers` | `space-lib.php:166` | — |
| `ALTER TABLE` | `AuthUsage` | `stats-usage.php:128` | — |
| `ALTER TABLE` | `AuthUsageSeen` | `stats-usage.php:132` | — |
| `INSERT INTO` | `AuthUsage` | `stats-usage.php:241` | — |
| `INSERT IGNORE INTO` | `AuthUsageSeen` | `stats-usage.php:253` | — |
| `DELETE FROM` | `AuthUsageSeen` | `stats-usage.php:279` | — |
| `DELETE FROM` | `AuthUsage` | `stats-usage.php:280` | — |
| `UPDATE` | `AuthSessions` | `switch-view.php:25` | — |
| `UPDATE` | `AuthUsers` | `switch-view.php:28` | — |
| `INSERT INTO` | `AuthTrust` | `trust-lib.php:299` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:314` | — |
| `INSERT INTO` | `AuthTrust` | `trust-lib.php:362` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:378` | — |
| `DELETE FROM` | `AuthTrustEvents` | `trust-lib.php:398` | — |
| `INSERT INTO` | `AuthTrustEvents` | `trust-lib.php:429` | — |
| `DELETE FROM` | `AuthTrustEvents` | `trust-lib.php:445` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:448` | — |
| `DELETE FROM` | `AuthTrust` | `trust-lib.php:449` | — |

<!-- END DATABASE WRITES -->
