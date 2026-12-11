# Changelog — GUIDE

## 0.10.0 — 2026-12-10

The module no longer needs _shared/ to run. It used to borrow its path and database helpers from it, and a server without _shared/ lost every ianseo page, because the menu of the module is loaded on all of them. The module now carries its own copies; only the update page still needs _shared/, and its button is hidden without it (or when the module is kept up to date by other means).

The courses are shipped with the module, in content-dist/, and copied into content/ on the first page of the module opened after an install or an update: a module installed without the update page receives them, and a module update brings their new versions. A course changed, created or deleted on the server is never overwritten or brought back. The module recognises them by a fingerprint of each course as it was installed, and also recognises the unchanged courses of an installation older than this version.

Courses are updated from the administration home instead of the update page: the shipped courses that wait for a decision (changed here, deleted here) are listed with a button to take the shipped version, and "Check online" compares with the courses published on the module's repository, with "Install new courses and updates" (changed courses left alone) and "Replace everything". Each course shows whether it was changed or created on this server.

The views left under the old table names (GUIDE_Progress, GUIDE_Visits, GUIDE_Prefs) when the tables were renamed are removed: nothing reads them any more.

## 0.9.0 — 2026-11-29

A menu entry is named by the page it opens instead of its position in the menu. Positions moved with each user's rights, the modules installed and the ianseo version, so a course could point at the wrong entry; the page an entry opens does not move and does not depend on the language. Only the last entry is given: the guide points at the menu to open, then the submenu, and shows the full path in the user's language. The editor offers the entries of the menu, the recorder captures menu clicks this way, and the course "My first competition" has been converted. When the same page is in two menus (the result printouts are under both Qualification and Printout), a click in either counts, and the guide points at the one the user has opened.

A course can require another module ("requires" in its file, chosen in the editor). Where that module is missing, the course stays in the catalogue, greyed out with the module's name, and cannot be started; the administrator gets a link to install it.

The contextual-help switch of the catalogue moves to the line of the title.

Fixes: starting a course already under way, from the catalogue, the contextual help or a "next course" button, started it over and wiped the saved position; the contextual help and the "next course" buttons now carry on where the user left off, and the catalogue asks before starting over. After a step that downloads a file (the competition export), the guide stopped following the menus for the rest of the page: the arrow stayed on the menu title. Reloading the page after answering a quiz question counted the answer a second time (and let it be changed): the answer is now kept with its question. The course "Ma première compétition" (1.8): quiz completed and translated, spelling corrected, two broken lists repaired in every language. The course "Configurer les duels" (1.2) is no longer tied to 18 m: a new step for the warm-up targets, the matches wait until at least one event has its ties confirmed (new condition "has_shootoff_solved"), menu entries named by their page, updated texts in every language. A page written without its leading slash in a course is now recognised.

## 0.8.6 — 2026-11-16

Contact address of the module updated (credits page).

## 0.8.5 — 2026-10-07

The administration pages use the whole width of the screen instead of a fixed column.

Previously (0.8.4): Tables follow the core naming convention (GuideProgress, GuideVisits, GuidePrefs). Older installations are migrated automatically and the former names stay reachable as views.

Interface and content in English, French, Italian, German and Spanish. The interface goes through the core's own language mechanism; a course carries its translations inside its own file, where only the text of a field becomes a language map — the structure is never duplicated, so the languages cannot drift apart and point at different elements of ianseo. All twelve courses are complete in the five languages, quiz and challenge included, and their menu paths use the core's own wording so a reader finds what a course names. The editor has a language selector and a base language, and the authoring help is a section of its own so that it is not loaded on every ianseo page.

menu.php no longer creates the schema, and the one read it still makes is guarded: a database problem in this module can no longer take a whole ianseo installation down. The module root and its URLs are discovered rather than hard-coded to a directory depth.

The API answers through the core's JsonOut(), in the ianseo envelope — error 0 for success, msg for the reason. A challenge asks about all of its conditions in one request rather than one per condition every ten seconds, and a checklist does the same for the items that tick themselves.

Adds credits.php in the format the ianseo team proposed, reading its version and date from this file so the two cannot disagree. Code and comments in English, with a French README alongside the English one.
