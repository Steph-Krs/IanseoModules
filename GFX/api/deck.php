<?php
/**
 * Links of the control buttons, for a Stream Deck, Bitfocus Companion or any device that can
 * call a web address.
 *
 *   deck.php?k=KEY&b=3                  saved button 3 (its own mode: preview, air, on/off)
 *   deck.php?k=KEY&a=take               SEND: the preview goes on air
 *   deck.php?k=KEY&a=swap               swap the preview and what is on air
 *   deck.php?k=KEY&a=clear[&m=pvw][&z=lower]   take everything (or one zone) off air or preview
 *   deck.php?k=KEY&a=flags&step=up|down|1|2|3  the flags of the ceremony
 *   deck.php?k=KEY&a=state              state of every saved button (on air or not), read only
 *   &o=venue | &o=screen                In-Venue or Full Screen instead of television (the same
 *                                       as television while they are synchronised with it)
 *
 * Changes are accepted on GET on purpose: the Website action of a Stream Deck can only call an
 * address in the background with GET, and most button boxes do the same. The key of these links
 * is the access — no ianseo session, hence $SKIP_AUTH — and it is not the key of the output
 * pages: an output link typed into CasparCG or OBS can never change what is on air. Nothing is
 * read from cookies, so another site cannot fire a button through the operator's browser
 * without knowing the key.
 */

$SKIP_AUTH = true;
require_once dirname(__DIR__) . '/lib/boot.php';
require_once dirname(__DIR__) . '/lib/deck.php';
session_write_close();

$setup = gfx_setup_by_deck_key((string)($_REQUEST['k'] ?? ''));
if (!$setup) JsonOut(['error' => 1, 'msg' => gfx_text('ErrLink')]);

$output = gfx_pick((string)($_REQUEST['o'] ?? 'tv'), gfx_outputs());
$action = isset($_REQUEST['b']) ? 'b' : (string)($_REQUEST['a'] ?? '');

if ($action === 'state') {
    JsonOut(['error' => 0, 'msg' => '', 'rev' => $setup['rev'],
        'pgm' => array_keys($setup['onair'][$output]['pgm']),
        'pvw' => array_keys($setup['onair'][$output]['pvw']),
        'buttons' => gfx_deck_state($setup, $output)]);
}

$req = [
    'n'    => (int)($_REQUEST['b'] ?? 0),
    'm'    => (string)($_REQUEST['m'] ?? 'pgm'),
    'z'    => (string)($_REQUEST['z'] ?? ''),
    'step' => (string)($_REQUEST['step'] ?? ''),
];
JsonOut(gfx_deck_run($setup, $output, $action, $req));
