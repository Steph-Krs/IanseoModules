# Changelog — Video graphics (GFX)

## 0.1.0 — 2026-12-18

First version. On-screen graphics for filmed finals, straight from ianseo: a control page in the
browser, and output pages for CasparCG (SDI fill and key through a Blackmagic card), OBS, vMix or a
browser. Nothing to install on the video computer besides CasparCG or OBS, no command window.

- Three outputs, each with its own link: Broadcast GFX (television, every picture), In-Venue GFX
  (one band across the bottom third, over the camera picture of the venue's screens) and Full
  Screen Display (cards and a full scoreboard over a colour, an image or a video). In-Venue and
  Full Screen follow Broadcast GFX by default and can each be unhooked to get their own preview and
  air. The control page offers only what the outputs in use can show, a button per output, and the
  air of the others in small.
- In-Venue: schedule, ranking and bracket grow with their content up to the whole safe area, and a
  list still too long (officials and text too) scrolls in a loop; the bracket shows the current
  match, the previous round of its two archers, and the final with the bronze medal match; the
  match presentation gives each side's qualification rank and score; the medallists show the first in the middle of the first line, the second on the left and
  the third on the right of the second line; biographies are shown too.
- Full Screen: presentation, end results, statistics and podium bigger; the medallists one under
  the other in ranking order; biographies are shown too.
- A clip can be played on one output alone, the others keeping their pictures.
- Positions test: every main picture of an output at once, outlined and named, for the director to
  frame the cameras.

- Control page: click for the preview, Shift+click straight on air, a second click removes a
  picture alone; SWAP (Shift + the "<>" key) exchanges preview and on air; tabs competition, archers,
  officials, score, ceremony, texts, corner, buttons; matches in the order of the schedule, the
  list updating itself; the chosen match, tab and output survive a reload; a ceremony or a competition
  picture fills the screen on its own (texts and the corner may stay), the flags only go with the
  ceremony title, the list of medallists replaces their names on the podium; the archers tab and
  the score are not shown together (except the mini score at the top), nor the weather with the
  schedule, a ranking or a bracket; on the archers tab each archer of the match has a column with
  their own buttons; the score tab has three columns (left archer, both, right archer) and its
  options in a folding section; what depends on a device (timing, wind sensor, their logos) is
  only offered when it is set; readable in dark mode.
- Every picture of a finals broadcast: score bar in six forms (the mini one at the bottom or the
  top), and in the same bar one archer's last end and the match summary, every form also for one
  archer alone; "10 to win" (or "Hit to win") on the last arrow that can win the match, worked out
  from the event's mode, shoot-off included; match presentation, names, biographies, statistics
  (bottom left on TV, the presentation card with the matches won elsewhere), competition title, schedule (whole day or between two hours),
  brackets revealed round by round, rankings (all or the first ones; a long list turns its pages
  from the first one, a page with fewer lines stays less long, a bar shows the time left, the text size follows the
  room and the number of lines), free text, wind, weather,
  logos, clip, safe area and colour bars.
- Logos: the competition's logo and any number of partner logos, one after the other (the
  competition's logo between each partner), each for its own time, by a button or automatically
  all the time (except with the flags); with the schedule, a ranking or a bracket they go into its
  title bar (in the middle on TV and Full Screen, on the right In-Venue), pushed aside by a long
  title; the weather and the logos stay on screen with a score; with logos on screen, the weather
  goes under them; the wind picture shows the wind sensor alone, the wind typed by hand goes with
  the weather.
- Full Screen scoreboard: family name on one line, given name under it, the club's logo on the
  inner side as tall as the total, everything bigger; a name or a club too long closes up, then
  gets smaller, so it is read whole; the weather on the left and the logos on the right of the
  title line, nothing between the panels but the timer.
- "10 to win" where each output has room: above the bar on its right (TV), above or below the
  archer concerned on the mini score, in the title line (In-Venue), in the archer's panel in place
  of the winner's badge (Full Screen).
- Winner badges on the archer's row, in every form of the score and on the three outputs (above the
  name on the mini score at the bottom, below it at the top): "Winner (unofficial)" on the side the
  operator declares until the scores are confirmed, "Winner" once ianseo holds the confirmed
  result, "Score confirmed" for two seconds when the scorer validates the end (unless a winner
  badge is already there); each badge unrolls in and out.
- Transitions: when the score bar changes form, only what changes rolls up and back, a row that
  is not in the new form folds away, the sets box sliding over it while the names and the title
  stay still (the match band of In-Venue changes form the same way); side panels unroll
  from their coloured bar.
- Ceremony: title top right, medallists and award presenters bottom right, each medallist's name
  at the bottom while they step up (third, second, first), the three together in podium order
  (second, first, third) and of the same height, flags raised together or one by one on
  poles of different heights; presenters typed or taken from the award ceremonies page of ianseo;
  the column of medallists is television's (In-Venue and Full Screen show the three in a row,
  with nothing played between the two buttons); In-Venue, award presenters in even rows (4 = 2 + 2,
  5 = 3 + 2), Full Screen one under the other.
- Weather: 17 sky symbols or text only for an indoor venue, °C or °F, wind typed by hand when
  there is no wind receiver; "Weather of the place" fills it from the free Open-Meteo service (the
  competition's town or the one typed, and its coordinates, nothing else), again every quarter of
  an hour if wanted; with nothing typed, the weather is not shown.
- Officials: the judges declared in ianseo announced in one picture, several at once, each with a
  post (director of shooting included), on the right of the picture; the line and target judges
  ianseo holds for a match are used; a rotation of officials can be prepared match by match in
  advance, a whole column at once; full-screen board of the judges or of all officials.
- Stream Deck: what is in the preview is saved as a numbered button, pressed from a Stream Deck,
  Bitfocus Companion or any device through its own link, or from the number keys of the control
  page (FreeDeck). Fixed links for SEND, swap, clearing and the flags; a numbered button can swap,
  send or clear too. A button follows the match chosen on the control page when it is pressed. The button links have their own secret key, distinct from the outputs' one.
- Free text on several lines, in two columns when a line reads "Label | Text".
- Social network frames (vertical 9:16, 4:5, square), each laid out for its frame; crop guides on
  the TV output.
- Look set on the settings page with a sample.
- Video computer setup page: a tab per system (CasparCG, OBS, browser, vMix, Stream Deck and
  Companion), steps for Windows, macOS and Linux with the official downloads, the competition's
  links ready to paste, a casparcg.config prepared for the competition (one channel per output),
  and the ianseo rights each computer needs (none for the video computer, Outputs for the control
  computer).
- Output pages polled about once a second, a few bytes when nothing changed; wind and timing
  received through the core's notifications, a box each in the Connectors frame of the settings.
- Module options (administrator): wind sensor and timing system allowed or not on the whole server
  (on by default, to turn off on a server shared between organisers); off by default, sharing
  between the competitions of the server
  (biographies and statistics of archers by licence and of teams by club code and team number,
  saved texts, files, connectors, look), each competition able to keep its own version; fixed
  outputs, links that do not change from one competition to the next, showing the competition the
  operator puts on them from the control page.
