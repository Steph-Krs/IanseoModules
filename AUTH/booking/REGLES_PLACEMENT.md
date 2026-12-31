# Rules of the target placement

French original: [REGLES_PLACEMENT_FR.md](REGLES_PLACEMENT_FR.md).

Rules of the automatic placement of the online registrations (page **Target assignment**,
`bk_assign_session()` in `lib/targets.php`, planner `lib/placement.php`). The placement writes
`QuTarget`, `QuLetter` and `QuTargetNo` as the core screens do: the result shows as it is in the
lists by target, the drag-and-drop plan and the scoresheets of ianseo.

## Order of the archers

The archers of a session are sorted on criteria, then spread **evenly** over the targets in that
order. Default order:

| Criterion | Default direction |
|---|---|
| **Distance** | shortest first |
| **Target face** | largest first; at one size, the single face before the reduced or triple one: 122 › 80 › reduced 80 › 60 › 60 triple › 40 › 40 triple |
| **Bow** | barebow, recurve, compound, then the other divisions of the competition in the order of ianseo |
| **Age** | youngest first (a class without an age range, such as Discovery, comes last) |
| **Sex** | women first |

Within one category, the **clubs alternate** (the biggest club first), which spreads the clubs
over the targets.

Page **Field assignment constraints**, section "Order of the placement":

- the **direction** is set session by session: from target 1 (default) or from the last target,
  depending on the field;
- the **advanced settings** (folded, optional), session by session too: order of the
  criteria, direction of each, order of the bows. Every division of the competition is listed,
  whatever the discipline (labels from ianseo: in 3D and Nature, the FR set calls the barebow
  "CL").

A change applies to the next placement (a new registration, a validation, or "Reassign" on the
Target assignment page).

When the automatic placement runs: at each online registration (by the archer, a clubmate, a club
manager), change or cancellation, validation by the organiser, place given from the waiting list,
licence suspended or back, change of club in the federal file, and on the "Reassign" and "Final
layout" buttons. **Never from the ianseo screens**: an archer entered or moved in ianseo triggers
nothing. Only the session concerned is placed again.

**The targets are frozen one hour before the session** (the eve at 23:59 for a session without a time), and as
soon as a first score is entered: the score sheets are printed, the phones know their target. Nobody moves any
more after a registration or a cancellation: a new archer takes a free place as it is. Only the organiser's
buttons still move archers.

Who is placed again — box **"Lock"** of the "Organiser's placements" column, one per session in
the sessions table of the Target assignment page (unticked by default):

- **unticked**: the automatic placement and the buttons may move **every archer** of the session,
  the organiser's entries included. The regulations come before the archers' wishes; only the field
  constraints come before the regulations;
- **ticked**: the archers the organiser **added or moved by hand** (in ianseo, online registration
  included) keep their target, buttons included; the others are placed around them, the free places
  beside them filled first. The table shows how many archers are held so per session;
- an archer placed by hand whom the module then moved (box unticked at that time) becomes an archer
  like the others: for the module to stop moving them, place them by hand again. The box can be
  ticked and unticked as many times as wanted.

The module recognises a placement by hand by noting each place it gives: a place that differs from
its note, or an organiser's entry it never moved, is a place by hand.

After a registration (or any other event above), two solutions are compared: placing everyone again,
or leaving the archers where they are and placing only the new ones. Each is then **improved
locally**: an archer alone, a half of the buttress that would carry two drawings, a target mixing
faces are fixed by moving as few archers as possible (one archer, two archers swapped, or the
archers of one face on a target swapped as a block). The one kept, in order:

1. leaves the fewest archers without a target;
2. has no impossible target (layouts, field constraints, place beside a wheelchair taken);
3. breaks the fewest rules of the regulations (club quota, archer alone, 2 archers of one club
   alone);
4. uses the fewest targets;
5. has the fewest targets mixing faces **out of the order of the faces** (see "A target shared by two
   faces"), then the fewest 40 with a triple face, then targets mixing faces;
6. keeps the most wishes;
7. moves the fewest archers — on a full tie, **nobody moves**. A final layout is therefore not
   undone by the registrations that follow.

"**Reassign**" (one session, or all) places the whole session again, within the "Lock"
box, then improves it the same way.

## The indoor buttress

A buttress has two **halves**: **left = A and C**, **right = B and D** (rhythm 3: left A and C,
right B). A half carries **one family** of faces:

| Family | Faces | On the buttress |
|---|---|---|
| **80** | 80 cm face | the whole buttress, shared by the archers; alone on its target |
| **60** | 60 cm single face | one half, shared by the 2 archers of the half |
| **60 triple** | 60 cm triple face | like a 60, never in the same half as a 60 single face |
| **40** | 40 cm single face | two per half, one per archer |
| **triple** | 40 cm triple face, recurve or compound | two per half, one per archer |
| unknown | face not recognised | alone on its target (safe fallback) |

Within a half, **one drawing** of face only: a recurve triple face and a compound triple face, of
the same family, go on two different halves (A-C on one side, B-D on the other), never side by side.
The field team setting the faces cannot then make a mistake. When a solution without any mixing
exists without one more target, it is taken.

**Last resort**: when an archer would otherwise have no target, a recurve and a compound 40 triple face
may share a half — the regulations allow it. Example: 57 recurve and 16 compound archers; the recurve
archers leave one place on a half, and only a compound archer is left to take it. The placement then
mixes as few halves as possible, and goes back to a layout without mixing as soon as there is one. The
target is shown to the organiser, for the team setting the faces. Never with 60 triple faces: the two
archers of the half shoot the same one.

Example: a 60 in A may stand beside a 40 in B or in D, **never in C**. A 40 beside a triple face is
possible but avoided (one more target when the field has it), and reported.

**A target shared by two faces** always stands **at the border** between these two faces: after the last
target of the first one, before the first target of the second one. The face that comes first in the
order is on the left half (A-C), the other one on the right (B-D). Example: 17 barebow archers on a
single face, then recurve archers on a triple one; targets 1 to 4 with single faces, target 5 with a
single face in A and two triple ones in B and D, then the triple faces. No wish changes this order,
neither "on the same target as" nor a letter: never a single face among the triple ones.

The family comes from the **ianseo target type** (`TargetFaces.TfT<n>`, `TfW<n>` = diameter), not
from its name. **Indoor 25 + 18**: it is taken at each distance ("60cm/40cm" = 60 at 25 m then 40
at 18 m) and a target must be possible at each distance.

**Outdoors**: a full face (122, 80) is shared by the archers of the target; the reduced 80 (5-X,
ianseo type "compound outdoor") is set **one per archer**, as many as the rhythm (4 at ABCD, 3 at
ABC); never a reduced face with another one ([REGLES_COHABITATION.md](REGLES_COHABITATION.md)).
**Courses and the other disciplines**: no rule on faces.

**Letters**: a target with fewer archers than letters puts them on the **outer** letters, to leave
room between them on the shooting line (2 archers at ABC: A and C, not B; 2 at ABCD: A and D) —
the same rule as REPARTITION_EPREUVES. Indoors, when two families of faces share the target, the
halves of the buttress decide. A letter wish comes before the outer letters, never before the order of
the two halves.

**Archer in a wheelchair or with a bow stand** (box of the registration form, "wheelchair" field of
ianseo): they take **two places**, their own and the one beside it, which stays empty — **A and B**
at rhythm ABC, **A and C** or **B and D** at rhythm ABCD. At rhythm AB nothing changes (the
organiser is only told). Beyond 4, the former rule: never 4 archers on their target.

## Hard (never broken)

- one distance per target, series by series;
- the **field constraints**: range of distances and **exact faces** each target accepts. A target
  reserved to compound triple faces never takes recurve triple faces; to accept both, tick both. A
  reserved target that accepts a group of archers is given to it first;
- the capacity of the buttress and the rhythm;
- the place beside an archer in a wheelchair or with a bow stand stays empty;
- on a session whose "Lock" box is ticked, an archer added or moved by hand by the
  organiser does not move, buttons included;
- a registration waiting for validation is not placed.

## Soft, by priority

1. **Everyone gets a target.** When the placement leaves someone without a target, a second cut
   that never mixes two faces on a target is tried, and kept if it places more archers: on a full
   session, an archer may then shoot alone on their target (a target reserved to their face)
   rather than another archer having none. Then, if somebody is still left out, a recurve and a compound
   40 triple face may share a half (see "The indoor buttress").
2. **At least 6 targets in use** (2 archers or more) per session, rule of the regulations with the
   3 clubs: while the 6 targets are not reached, the archers are spread; beyond, the targets are
   filled normally. Never a target of a single archer to reach the minimum. Competition setting
   (6 by default, editable only overseas, like the club quota).
3. **Club quota** per target.
4. **Regulations B.1.2**: not 2 archers of one club alone on a target (they would mark each
   other); no archer alone.
5. **No 40 with a triple face** on one target.
6. **The order** above, mixing as little as possible: when a rule forces an archer to move, they
   swap with the nearest archer in the order, the one changing only the least important criterion
   (within one category first).
7. **Balance**: 6 archers on 2 targets make 3 + 3, not 4 + 2.
8. "**On the same target as**" wish, then **letter** wish, **the oldest registration first**: when
   two archers ask for the same letter, the first registered gets it. The wishes of manual registrations,
   chosen by the organiser, come before all the others. To meet a wish, the placement
   may swap two archers of one target, or an archer with another of **the same profile** (same
   distance, face, bow, age, sex) on another target — never breaking a rule above nor undoing an
   older wish. Two archers of different faces (a barebow archer asking for a recurve one) meet on the
   target shared by their two faces, if there is one; if not, the wish is not kept and both keep their
   place in the order. A wish that could only be met at the cost of a rule, or of a place, is not taken into
   account. The organiser may also choose, departure by departure, not to take the letters, or the "same
   target" wishes, into account ("Field constraints" page).

## Rules check

The Target assignment page (and the "Registration status" tab) checks the targets **as they are**,
the organiser's moves in ianseo included: club quota, number of clubs, targets in use, archer alone,
2 archers of one club alone, place beside a wheelchair archer taken, faces that cannot share
their target, double registrations, archers not placed.

## Registration gauge

The places left for a profile (bow, category, face) are the number of archers of this profile the
**next automatic placement would still place**, leaving nobody without a target: it is run again
with 1, 2, 3… more archers (binary search, each try a real placement). The online registrations
are therefore movable: an archer of another category on a shared target does not block a category
that still has room elsewhere. The number shown is always one the placement reaches.

The result is kept while the session does not change (archers, places, field constraints): a
later display only costs reading the session. Beyond 1,500 archers on a session, the gauge is
counted target by target around the planned places, without running the placement again.

## Final layout

Button of the Target assignment page, **one session at a time**: it makes the session again from
the archers registered at that moment, online or entered in ianseo. Two modes:

- **Modular field** (field set up for the competition): the placement ignores the field settings
  and uses just enough targets from the **chosen first target** (the session's first by default),
  without gaps — a session placed from its last target included. The **field plan of the session
  is then written again**: each target used gets exactly the distances and faces of its archers,
  the targets after them have no setting any more.
- **Fixed field** (permanent targets): the field plan stays, every place is made again within it.

The rules above apply in both modes. A preview target by target (field plan and archers, before /
after) comes before anything is written; when the session changed between the preview and
“Apply”, nothing is written and the new preview is shown. The last layout of a session can be
undone: former field plan and places back, an archer registered since placed around them. A
registration waiting for validation that already holds a target keeps it.

After a layout, a new registration is placed by the usual automatic placement within the new field
plan, on the targets left without a setting when those of its profile are full. The final layout
is therefore best done once registrations are closed.

## Method

1. The archers are sorted on the criteria; "on the same target as" wishes bring the askers next to
   the person they asked for. Of different faces, they all come to the border between the two faces,
   the oldest wish the nearest to it; when they do not end up on one target, the placement is made
   again without moving them.
2. For each distance, the number of targets is set (rhythm, wheelchairs, club quota, then 6 targets
   in use), then the sequence of archers is **cut** into targets at the best cost (dynamic
   programming): gap to the average size, archer alone, two families of faces on a target, change
   of category, club quota, wishes.
3. The targets are laid on the field in the direction of the session, following the constraints.
4. Swaps of one archer, then of two, for the club quota and the pairs of one club.
5. The archers left go where they can; last moves for the B.1.2 rules.
6. Letter wishes still unmet, in the same order: swaps that make no rule worse.
7. When archers are still without a target: the same with a cut per face (see "Everyone gets a
   target"), kept if it leaves fewer of them; then the whole plan again with the last resort (a recurve
   and a compound 40 triple face on one half), on the same condition. If archers are still left out, or
   a half is mixed, all of it once more without bringing together the archers of an "on the same target
   as" wish: a place prevails over a wish. At the very last, if somebody is still left out, the asker
   goes beside the archer asked for, even of another face: a place prevails over the order of the faces
   too.
8. When archers who do not move hold part of a target: a second plan where their free places go
   first to archers of the same profile, kept when better.
9. Local improvement (see "Who is placed again").

## Tests

Every rule has its case in the bench **`booking/tests/placement.php`** (no database, command line):

```
php Modules/Custom/AUTH/booking/tests/placement.php        # summary, and the failures in detail
php Modules/Custom/AUTH/booking/tests/placement.php -v     # every case, its rule and its result
```

Every plan is also checked against the invariants that must hold whatever the data: archer placed
once, no place taken twice, archers already placed never moved, one distance per target, one family
per half of the buttress at every distance, field constraints respected.
