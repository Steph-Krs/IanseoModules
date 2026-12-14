# Video graphics (GFX)

Module for [I@nseo](https://www.ianseo.net/), the archery competition management software.

On-screen graphics for **filmed finals**, straight from ianseo: a control page in the browser, and
output pages that CasparCG (SDI fill and key through a Blackmagic card), OBS, vMix or a browser
open as web pages. Nothing to install on the video computer besides CasparCG or OBS, no command
window, and every picture can be changed from the settings page.

## Three outputs

| Output | For | What it shows |
|---|---|---|
| **Broadcast GFX** | the television picture (programme, stream) | every picture, in 16:9 and in the frames of social networks |
| **In-Venue GFX** | the screens of the venue, over the camera picture (fill and key) | one band across the bottom third of the picture, bigger and with fewer details; schedule, ranking and bracket grow with their content up to the whole safe area, and a list still too long scrolls in a loop; the bracket shows the current match, the previous round of its two archers, and the final with the bronze medal match |
| **Full Screen Display** | a screen with no camera picture behind | the same pictures as cards in the middle of the screen, bigger (presentation, end results, statistics, podium), the score as a full scoreboard (family name on one line, given name under it, club logo on the inner side as tall as the total; a name or a club too long closes up, then gets smaller, so it is read whole; weather on the left and logos on the right of the title line), over a colour, an image or a video |

All three always work from their link. In-Venue and Full Screen **follow Broadcast GFX** by
default: one operator drives the three. Each can be **unhooked** to get its own preview and air —
for a large event with a delayed television picture, an operator for the venue's screens, or a
full screen display showing qualification results elsewhere on the site. The control page is told
which outputs are in use and then only offers what they can show.

## Features

- 🎛️ **Control page**: a click puts a picture in preview, **Shift+click** sends it straight on
  air, a click on a picture already shown removes it alone. **Enter** sends the preview, **SWAP**
  (or Shift + the `<>` key) exchanges preview and on air. Pictures are grouped by tab — competition,
  archers, officials, score, ceremony, texts, corner — and the live match is followed on its own;
  matches are listed in the order of the schedule, and the list updates itself (results, names of
  the next round). The chosen match, tab and output
  survive a reload of the page. With several outputs in use, a button per output chooses the one
  driven, and the others' air is shown in small under the monitors. A ceremony, or a picture of the competition tab, fills the screen
  on its own: it takes the score, archers and officials pictures away (texts and the corner
  may stay), and the flags only go with the ceremony title. The archers tab and the score are not
  shown together (except the mini score at the top), nor the weather with the schedule, a ranking
  or a bracket. The weather and the logos stay on screen with a score, on the three outputs. On the archers tab, each archer of the match has a column with their own buttons
  (name, biography, statistics): one click, no need to choose the archer first. The score tab has
  three columns — left archer, both, right archer — and its options in a folding section. What
  depends on a device (timing, wind sensor, logos of the timing and of the partner) is only offered
  when it is set on the settings page. The control page stays readable in dark mode.
- 📺 **Every picture of a finals broadcast**: score bar in six forms, and in the same bar one
  archer's last end and the match summary — one goes to the other without the bar leaving, only
  what changes rolls up and back, badges included; every form also exists for one archer alone. On
  the last arrow that can win the match, a "10 to win" message (or "Hit to win") worked out from
  the event's mode (sets or cumulative, shoot-off included): above the bar on its right (TV), above
  or below the archer concerned on the mini score, in the title line (In-Venue), in the archer's
  panel in place of the winner's badge (Full Screen). Match presentation (In-Venue: one line
  per archer or team with their qualification rank and score, which becomes the names bar then the
  score without leaving), names, biographies, statistics (bottom left on TV, like the names; as a
  card on the full screen display), competition title, schedule (whole day or between two hours),
  brackets revealed round by round, rankings (all, or only the first ones; a long list turns its
  pages from the first one, lines spread so that a last page does not hold one or two names, each
  page staying longer the more lines it has, a bar showing the time left; the text size follows
  the room and the number of lines per page), wind, weather, logos, clip, safe area and colour
  bars. A clip can be played on one output alone, the others keeping their pictures.
- 🥇 **Badges on the archer's row**, in every form of the score and on the three outputs (above
  the name on the mini score at the bottom, below it on the mini score at the top): "Winner
  (unofficial)" on the side the operator declares with a button, until the scores are confirmed;
  "Winner" as soon as ianseo holds the confirmed result; "Score confirmed" for two seconds when the
  scorer validates the end (except when a winner badge is already there: that one then drops its
  "unofficial"). Every badge comes in and goes out by unrolling.
- 📐 **Positions test**: every main picture of an output at once, outlined and named (score,
  names, presentation, titles, podium, weather…), so that the director can frame the
  cameras around them before the event. Each output shows its own.
- 🏅 **Ceremony**: the title top right for the whole ceremony, the medallists and the award
  presenters bottom right, each medallist's name at the bottom of the picture while they step up
  (third, second, first), and the flags raised together or one by one on poles of different
  heights. Award presenters are typed, or taken from those entered on the award ceremonies page of
  ianseo, event by event. The column of medallists is television's: In-Venue and Full Screen show
  the medallists in a row. In-Venue, the award presenters are set in even rows (4 = 2 + 2,
  5 = 3 + 2); Full Screen, one under the other.
- 🌦️ **Weather**: 17 sky symbols (sun, rain, storm, snow, fog, wind…) or text only for an indoor
  venue, temperature in °C or °F, and a wind typed by hand, shown in the weather picture when the
  wind sensor gives nothing. The wind picture itself only shows the wind sensor. "Weather of the
  place" fills all of it from the free Open-Meteo service (open-meteo.com), which receives the
  competition's town (or the one typed) and its coordinates, nothing else; ticked, the automatic
  update reads it again every quarter of an hour while the control page is open. With nothing
  typed, the weather is not shown. With logos on screen, it goes under them.
- 🖼️ **Logos**: the competition's logo and as many partner logos as wanted, shown one after the
  other (the competition's logo between each partner), each for its own time. An option shows
  them automatically all the time, except with the flags. With the schedule, a ranking or a
  bracket, they go into the title bar (in the middle on TV and Full Screen, on the right In-Venue);
  a long title pushes them aside instead of being covered.
- 🧑‍⚖️ **Officials**: the judges declared in ianseo are announced in one picture, several at once,
  each with a post (role, line judge, target judge, director of shooting or a post of your own),
  shown on the right of the picture. The line and target
  judges ianseo already holds for a match are used; a **rotation** can be prepared match by match in
  advance and comes up with the match. A full-screen board lists the judges or all the officials.
- 🎚️ **Stream Deck and button boxes**: what is in the preview is saved as a numbered button
  (score bar on/off, names, officials…), each with a link that a Stream Deck (Website action, GET
  in background), Bitfocus Companion or any device calls; fixed links too (SEND, swap, clear,
  flags). A numbered button can also swap, send or clear instead of showing pictures. A button
  is a shortcut to its pictures for the match chosen on the control page when it is pressed, not
  for the match it was saved on.
  On the control page, keys 1 to 9 and 0 press buttons 1 to 10, for a FreeDeck or any keypad that
  sends keystrokes.
- ✍️ **Free text** on one or several lines; a line written `Label | Text` is shown in two columns.
- 📱 **Social network frames**: the same pictures in 16:9 (TV), vertical 9:16, 4:5 and square
  1:1, each laid out for its frame — not a crop of the TV picture. On the TV output, **crop guides**
  show what a vertical cut keeps, and the vertical layouts keep their text inside the areas that
  phone applications cover with their buttons.
- 🎨 **Look**: colours, font, sizes, margins, animation, logos and your own font files, set on the
  settings page with a live sample, in every frame. When the score bar changes form, only what
  changes rolls up and back, the sets box sliding over it; the names stay still.
- 🧰 **Video computer setup page**, for any organiser, from a national final to a club event: a
  tab per system (CasparCG, OBS, a browser for a full screen display, vMix, Stream Deck and Companion), the
  steps for Windows, macOS and Linux with links to the official downloads, the competition's own
  links ready to paste, and the ianseo rights each computer needs.
- 📡 **CasparCG ready**: a `casparcg.config` can be downloaded from the setup page — one channel
  per output: Broadcast GFX and In-Venue GFX each on DeckLink card outputs with fill and key, the
  full screen display on a monitor, or test windows. CasparCG then opens the pictures by itself
  when it starts.
- 💨 **Wind and timing** received through the core's notifications (no extra service), a box each
  in the "Connectors" frame of the settings. With no timing connected, the score shows without a
  timer. The administrator can forbid them on the whole server (module options): ianseo's
  receivers take a reading for any competition from its code alone — turn them off on a server
  shared between several organisers.
- 🔗 **Sharing between competitions** (module options, administrator): biographies and statistics
  of archers (found by their licence) and of teams (by club code and team number), saved texts,
  files (stored once), connectors and look can be entered once for every competition of the
  server. Each competition can keep its own version ("Own to this competition" box). Off by
  default.
- 📌 **Fixed outputs** (module options, administrator): links that do not change from one
  competition to the next, for a single configuration of CasparCG, OBS or the Stream Deck. They
  show the competition that the operator puts on the fixed outputs from the control page. Off by
  default.

### Recording for social networks

A broadcast is usually recorded for TV and cut again for social networks afterwards. Two habits
save that work:

- record the **clean camera picture** (without graphics) next to the programme: a vertical cut is
  then made from the camera and the vertical graphics are laid on top, instead of cutting through
  TV graphics placed for a wide picture;
- for a broadcast made directly for social networks, open the vertical output page (`f=9x16`) as a
  browser source on a vertical canvas of OBS.

### Light on the server

The output pages are loaded once and never reloaded: they ask ianseo for news about once a second
and receive a few bytes when nothing has changed (a fingerprint of what is on air and of the data
it shows). When something changes, only the data of the pictures on air is sent. The live match is
found with one sorted query, so the same match stays on air while several are live.

## Access

- Control, settings and setup pages: the right to manage the outputs of the open competition
  (`AclOutput`, read-write). With rights by address (*Competition > Ianseo Protection > Network
  Access Policies*), the control computer's line needs the **Outputs** column in complete access.
  With user accounts, the operator's account needs that right.
- Output pages (CasparCG, OBS, browser): **secret link, no ianseo account**, so that a video
  computer never needs a login, nor a line in the rights by address. The link can be renewed on
  the settings page.
- Button links (Stream Deck, Companion): **another secret link**, distinct from the outputs' one —
  an output link typed into CasparCG or OBS can never change what is on air. Renewed from the
  buttons tab.
- Module options (sharing between competitions, fixed outputs, measuring devices), update and
  uninstall:
  administrator. These options apply to every competition of the server: on a server where several
  organisers each work on their own competition, leave them off.

## Database

Three tables of the module's own, created when one of its pages is opened:

| Table | Content |
|---|---|
| `GfxSetup` | one row per competition: secret keys of the output pages and of the button links, what is on air, look, saved texts, buttons and rotation of officials, last wind and timing |
| `GfxSeen` | when each output page last asked for news, to show the operator which outputs are connected |
| `GfxShared` | the module's options and what competitions share (empty while nothing is turned on) |

The module **reads** ianseo's tables (competition, matches, archers, teams, officials, schedule,
rankings through the core's `Rank` classes). It **writes to no ianseo table**: a rotation of
officials prepared in the module stays in the module.

Logos, fonts and clips sent from the settings page are stored in the module's `media/` folder, one
sub-folder per competition (`media/shared/` for shared files); they are deleted with the module.

## Installation, update, uninstall

See the [general README](../README.md). In short: copy the `GFX/` and `_shared/`
folders into `Modules/Custom/` (or run `install.sh` / `install.ps1`). Updates and uninstall from
ianseo: menu **Modules → Video graphics → Module update**.

The video-side material (CasparCG configuration examples, step-by-step guides for the video
computer) lives in a separate kit, [gfx-kit](https://github.com/Steph-Krs/gfx-kit), which is not an ianseo module.

<!-- BEGIN DATABASE WRITES (generated — do not edit by hand) -->
## Database writes

### ianseo core tables

None. This module never writes to a core ianseo table.

### Tables owned by this module

| Statement | Table | Location | Notes |
|---|---|---|---|
| `UPDATE` | `GfxSetup` | `lib/jack.php:42` | — |
| `DELETE FROM` | `GfxShared` | `lib/shared.php:110` | — |
| `REPLACE INTO` | `GfxShared` | `lib/shared.php:112` | — |
| `UPDATE` | `GfxSetup` | `lib/shared.php:122` | — |
| `INSERT IGNORE INTO` | `GfxSetup` | `lib/store.php:268` | — |
| `UPDATE` | `GfxSetup` | `lib/store.php:327` | — |
| `REPLACE INTO` | `GfxSeen` | `lib/store.php:347` | — |

<!-- END DATABASE WRITES -->
