# Changelog — THEME

## 0.2.1 — 2026-12-27

Changing the mode or the colour brings back to the page it was changed from. A page of ianseo now comes back without the
end of its address: some pages act on it, and could have acted a second time. The pages of the other modules, which never
act on a plain visit, keep theirs.

## 0.2.0 — 2026-12-26

Dark mode now reaches the pages of the other modules, which kept light backgrounds: accounts and
online registration, FFTA gateway, guide, team pools, draw, score sheet reading and the others. Their
backgrounds, texts and borders get a dark version worked out from their own colours, each keeping its
hue and its meaning. A module that comes later is handled the same way, with nothing to declare.
Light mode and printouts are unchanged. The commentator's view of the POULES module has no menu: it
needs the option "Pages without a menu".

On a server with user accounts (AUTH module 1.30.0 or later), the mode and the colour are now kept with
the account: each user finds them again whenever they sign in, on any device. Without accounts nothing
changes, each browser keeps its own.

## 0.1.3 — 2026-12-23

Follows the new look ianseo took with its rev 127; earlier versions are drawn as before. In dark
mode, the competition page, the anomaly box, the participants, the badges, the quick setup and the
buttons are readable again. The eight colours reach the title bars, the menu, the links and the
cards, which had stayed blue. The preview of ianseo's blue shows the blue of the installed version.
In automatic mode on a computer set to light, ianseo's own blue is left exactly as ianseo draws it.

## 0.1.2 — 2026-12-10

The "Update" entry of the Modules menu shows only when that page can work: it gives way when an
installed module catalog keeps the module up to date (and comes back as soon as it no longer does),
or when the shared update library is missing; the page then sends to that catalog, or to the
module's home page.

## 0.1.1 — 2026-11-16

Contact address of the module updated (credits page).

## 0.1.0 — 2026-09-30

First version.

A dark mode for ianseo, and eight colours to tell installations apart at a glance: ianseo blue, fir green, teal, olive, violet, raspberry, burgundy and slate, each with a light and a dark version. The mode (automatic, light or dark) is chosen from the Modules menu; automatic follows the light or dark setting of the computer. The colours are chosen on the module's page, where each one is previewed.

The choice is kept by each browser, for each installation: two people, or two installations reached on the same computer, each keep their own. Printouts and PDF files never change, and debug mode keeps its orange colours, dark version included.

The theme works through the colour variables the core already declares, so it needs no change to the core. Pages that print no menu (popup windows, the Speaker pages) can be given the theme by the administrator, from the module's page: this adds a few lines to Common/DebugOverrides.php, a file ianseo updates leave untouched, and the lines do nothing once the module is removed.

The module creates no table and writes nothing to the database.
