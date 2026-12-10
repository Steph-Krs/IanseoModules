# Changelog

## 0.5.1 — 2026-12-10

The "Update" entry of the Modules menu shows only when that page can work: it gives way when an
installed module catalog keeps the module up to date (and comes back as soon as it no longer does),
or when the shared update library is missing; the page then sends to that catalog, or to the
module's home page. A Modules menu left with the module name only is no longer shown.

## 0.5.0 — 2026-12-02

World Archery athletes can be taken out of a training, from a folded table of the participants page.
When the athlete is in a launched bracket or in a team, the page says what it implies and asks to
confirm: the launched brackets they are in are reset (every duel deleted, to launch again), their
teams deleted. In the duels, the ends a World Archery athlete did not shoot in reality follow the
level of that real match; cancelling a round forgets the arrows kept for its replay. Statistics page:
a scorecard button per duel. Dashboard: QR code of the phone view in the reminder.

## 0.4.0 — 2026-12-02

Real qualification arrows of the World Archery athletes: in a training created from a World Archery
competition, each athlete shoots their real qualification ends, arrow by arrow, when World Archery
publishes them; arrows it does not publish (all of them, a missing distance, values the face does
not know) are drawn to reach the real score, golds and X, as before. Their country flags are loaded
with the training. Simulated competitors score only in the events where an archer of the training
shoots, at the pace of the one of that event who has shot the most. Live page: events of the
training's archers ticked by default, events in the order of their settings, tables side by side,
the cut for the duels drawn, the training's archers tinted among simulated competitors, flags before
the country codes, a click on any archer opens their scorecard with every distance on one page in a
new tab, a more compact header (the reminder to keep it open on the line of the title), Individual / Team /
Mixed buttons to show one format at a time, clearer buttons for the simulated arrows, a QR code opening it on a coach's phone (which keeps the
simulated competitors moving), brackets with a button per round and the round's play / cancel buttons (a round starts once the
previous one is over), duels with the training's archers first and tinted, the score opening that
duel's scorecard with its QR code, and the team qualification rankings. Every match of a launched
bracket gets a target (ISK finds a duel by it). Duel printouts on the dashboard: scorecards of the
real archers, and a QR sheet per archer or team for every round. Statistics of an archer on a competition: points end by end against the
competition, the category or an archer picked, success zone, spread of the arrows; opened from the
live page and from the follow-up of an archer; the real archers alone as a series; the scorecard
button. Success zones of the qualification and of the duels side by side, with the number of arrows in the
zone. Follow-up of an archer: every shoot end by end, filterable by kind, situation and dates, with the
average, the success zones and the average per arrow; World Archery results of a linked athlete. A
competition deleted from ianseo takes the module's data with it. A bracket
holding competitors counts as launched (ianseo resets its flag when the qualification moves); green
ticks on the filled brackets, foldable ranking page, back arrows left of the titles. Teams page: teams grouped by
event, only the archers an event admits offered for its teams, the training's archers first and
highlighted, a "Save the team" button per team shown while it differs from what is saved, a team removed at once
after confirmation, foldable events; a team just added and saved with its own button is saved (it
was not). Dashboard: the ISK-Lite sheet of target QR codes, one per distance,
on one page, to score on phones without printed scorecards; arrows sent to a distance before the previous
one is finished are reported, the archer's name opening their scorecard and a red sign in the
rankings, with a button deleting them for the training's archers only, all at once or one archer at
a time.

## 0.3.0 — 2026-11-25

Fictitious competitors at a level: a final qualification score plus or minus a delta, an average
per arrow (duels by sets) or a match score (duels by points) plus or minus a delta, refused beyond
what the face and the arrows allow. Live page: while it is open, the simulated competitors shoot
at the pace of the archers of the training, in the qualification and in the duels, through the
core's own functions; the dashboard reminds the coach to keep it open, and each screen chooses
the events it shows. Training from a World Archery competition, the second way of "Create a
training": search by period, country, discipline, level and name, archers ticked on the same page
in the real competition's categories; the real events,
athletes, teams and results; duels played "reality first" (real meeting, own arrows of the phase,
arrows of the one who eliminated them). In every training the winners go on to the next round without a click, and a shoot-offs page
in the coach's menu takes the shoot-off arrows and the archer closest to the centre. The event
rankings now follow every change of score (they followed only arrivals and departures of archers).
"Launch every bracket" on the ranking page. Two new
tables and new columns, created on the first opening of a page of the module.

## 0.2.0 — 2026-11-24

Fictitious competitors with qualification scores drawn around an average per arrow (rankings, teams
and brackets, without a target nor a scorecard). Follow-up of the archers: trainings and real
competitions by situation, averages, best and last scores, duels won and lost, chart of the average
per arrow, CSV exports; the results of the trainings are kept by the module once a training is
deleted from ianseo. Two new tables, created on the first opening of a page of the module.

## 0.1.0 — 2026-11-23

First version: reference formats, regular archers and groups, creation of a training from a format
(date, starting time, programme moved, code YYMMDDXX), category per archer, teams and mixed teams
composed at any time, automatic placement on the targets, ranking and duels page (brackets filled
in the chosen order), simulated qualification round for duels only, coach's dashboard and
simplified menu per browser. Recurve by default, class from the date of birth with the French
season rule; import and export of formats, archers and groups. ISK-Lite set up on every training
(server address on the formats page), scorecards with the QR codes, placement in the order of the
AUTH module with its physical rules only, manual moves on the visual target plan, archers per target switched with one button, number of
targets adjusted to the archers with another, missing targets reported.
