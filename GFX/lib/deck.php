<?php
/**
 * Control buttons: what a Stream Deck, Bitfocus Companion, a FreeDeck or the number keys of the
 * control page can do, in one place for every way in.
 *
 * A button is saved by the operator from the preview: up to four pictures (one per zone) with
 * their parameters, a label and a mode —
 *   pvw    prepare the pictures in the preview, SEND stays with the operator;
 *   air    put them on air at once;
 *   toggle put them on air, or take them off when they are all already there (score bar on/off).
 * A button can instead hold one action (swap preview and air, SEND, empty the preview, empty the
 * air). Beside the saved buttons, fixed actions: SEND, swap, clear (everything, the preview, one
 * zone), and the steps of the flags.
 *
 * Buttons are stored in the saved texts (GxsTexts, key "deck"), cleaned on the way in by
 * api/control.php against the catalogue: firing one only copies pictures that were already
 * accepted once.
 */

/**
 * Highest button number.
 *
 * @return int
 */
function gfx_deck_max() {
    return 30;
}

/**
 * Two pictures are the same when graphic, variant and parameters match; the id of an item only
 * replays its entrance and is left out.
 *
 * @param mixed $a
 * @param array $b
 * @return bool
 */
function gfx_deck_same($a, array $b) {
    return is_array($a)
        && ($a['g'] ?? '') === $b['g']
        && ($a['v'] ?? '') === $b['v']
        && gfx_deck_norm((array)($a['p'] ?? [])) === gfx_deck_norm((array)$b['p']);
}

/**
 * Parameters as a string that does not depend on the order of their keys.
 *
 * @param array $p
 * @return string
 */
function gfx_deck_norm(array $p) {
    ksort($p);
    return json_encode($p);
}

/**
 * Put a picture in a set (the preview or the air) and take away what cannot be shown with it.
 *
 * Rules of the operator: a ceremony and the pictures of the competition each fill the screen on
 * their own (no score, archers or officials beside them, nor each other); the pictures of an
 * archer never share the screen with the score bar, except its mini form at the top; texts and
 * the corner may join anything but the weather, which never goes with the schedule, a ranking or
 * a bracket, and the weather and the logos, which never go with the score; the flags only go with the title of the ceremony; the list of medallists replaces
 * their names on the podium, and the other way round.
 *
 * @param array $set Zone => item.
 * @param array $item
 * @return array The set with the item in its zone.
 */
function gfx_admit(array $set, array $item) {
    $catalog = gfx_catalog();
    if (!isset($catalog[$item['g']])) return $set;
    $alone = [
        'ceremony'    => ['score', 'archers', 'officials', 'competition'],
        'competition' => ['score', 'archers', 'officials', 'ceremony'],
    ];
    $fi = $catalog[$item['g']]['fam'];
    foreach ($set as $zone => $other) {
        if (!is_array($other) || !isset($catalog[$other['g'] ?? ''])) continue;
        $fo = $catalog[$other['g']]['fam'];
        $pair = [$item['g'], $other['g']];
        sort($pair);
        if (in_array($fo, $alone[$fi] ?? [], true) || in_array($fi, $alone[$fo] ?? [], true)
            || ($item['g'] === 'flags' && $other['g'] !== 'ceremony')
            || ($other['g'] === 'flags' && $item['g'] !== 'ceremony')
            || $pair === ['medals', 'podium']
            || gfx_admit_apart($item, $fi, $other, $fo)) {
            unset($set[$zone]);
        }
    }
    $set[$catalog[$item['g']]['zone']] = $item;
    return $set;
}

/**
 * Pairs kept apart besides the families: an archer's picture and the score bar (except the mini
 * score at the top), the weather and a long list (its corner is the list's title bar).
 * The weather and the logos go with a score on every output (lib/view.php, out.css).
 *
 * @param array $a
 * @param string $fa Family of $a.
 * @param array $b
 * @param string $fb Family of $b.
 * @return bool
 */
function gfx_admit_apart(array $a, $fa, array $b, $fb) {
    if ($fa === 'archers' && $fb === 'score') return ($b['v'] ?? '') !== 'minitop';
    if ($fb === 'archers' && $fa === 'score') return ($a['v'] ?? '') !== 'minitop';
    // The weather sits in the corner, where a long list needs its room.
    $lists = ['schedule', 'ranking', 'bracket'];
    if (($a['g'] ?? '') === 'weather' && in_array($b['g'] ?? '', $lists, true)) return true;
    if (($b['g'] ?? '') === 'weather' && in_array($a['g'] ?? '', $lists, true)) return true;
    return false;
}

/**
 * The match the control page is on, as the parameters of a picture: what a saved button
 * follows. "live" until the operator picks a match.
 *
 * @param array $onair
 * @param mixed $req A selection sent with the request (the control page's own), else the stored one.
 * @return array ['ref' => 'live'] or ['ref' => 'pick', 't', 'e', 'm'].
 */
function gfx_deck_sel(array $onair, $req = null) {
    $sel = is_array($req) ? $req : ($onair['sel'] ?? null);
    if (!is_array($sel) || ($sel['ref'] ?? '') !== 'pick' || !isset($sel['e'], $sel['m'])
        || !preg_match('/^[A-Za-z0-9_.-]{1,15}$/', (string)$sel['e'])) {
        return ['ref' => 'live'];
    }
    return ['ref' => 'pick', 't' => empty($sel['t']) ? 0 : 1, 'e' => (string)$sel['e'], 'm' => max(0, (int)$sel['m'])];
}

/**
 * Pictures of a button for the match the control page is on: a button is a shortcut to a
 * picture, not to the match it was saved on. An archer found by name stays that archer.
 *
 * @param array $button
 * @param array $sel gfx_deck_sel()
 * @return array
 */
function gfx_deck_items(array $button, array $sel) {
    $items = [];
    foreach ((array)($button['items'] ?? []) as $it) {
        $p = (array)($it['p'] ?? []);
        if (isset($p['ref'])) {
            unset($p['ref'], $p['t'], $p['e'], $p['m']);
            $p = $sel + $p;
        }
        $it['p'] = $p;
        $items[] = $it;
    }
    return $items;
}

/**
 * Is every picture of a button on air?
 *
 * @param array $onair
 * @param string $output
 * @param array $button
 * @return bool
 */
function gfx_deck_is_on(array $onair, $output, array $button, $sel = null) {
    $catalog = gfx_catalog();
    if (empty($button['items'])) return false;
    foreach (gfx_deck_items($button, $sel ?: gfx_deck_sel($onair)) as $it) {
        if (!isset($catalog[$it['g']])) return false;
        if (!gfx_deck_same($onair[gfx_lead($onair, $output)]['pgm'][$catalog[$it['g']]['zone']] ?? null, $it)) return false;
    }
    return true;
}

/**
 * Run one action on the state of a competition and keep it.
 *
 * An output synchronised with the television acts on the television's state (lib/view.php): the
 * operator of a synchronised In-Venue presses the same SEND as the one of the television. The
 * clips played on one output alone move with the state their output shows.
 *
 * @param array $setup gfx_setup()
 * @param string $output tv | venue | screen
 * @param string $action b (a saved button) | take | swap | clear | flags
 * @param array $req n (button number) and sel (the control page's match, else the stored one),
 *                   m (pgm | pvw) and z (zone) for clear, step for flags.
 * @return array JsonOut() envelope, with "on" for a button: whether its pictures are on air now.
 */
function gfx_deck_run(array $setup, $output, $action, array $req) {
    $catalog = gfx_catalog();
    $onair = $setup['onair'];
    $out = ['error' => 0, 'msg' => ''];
    $lead = gfx_lead($onair, $output);
    $followers = gfx_followers($onair, $lead);

    switch ($action) {
        case 'b':
            $n = (int)($req['n'] ?? 0);
            $button = $setup['texts']['deck'][$n] ?? null;
            if (is_array($button) && !empty($button['act'])) {
                $acts = ['swap' => ['swap', []], 'take' => ['take', []], 'clearpvw' => ['clear', ['m' => 'pvw']], 'clearpgm' => ['clear', ['m' => 'pgm']]];
                if (!isset($acts[$button['act']])) return ['error' => 1, 'msg' => gfx_text('ErrButton')];
                return gfx_deck_run($setup, $output, $acts[$button['act']][0], $acts[$button['act']][1]);
            }
            if (!is_array($button) || empty($button['items'])) return ['error' => 1, 'msg' => gfx_text('ErrButton')];
            $sel = gfx_deck_sel($onair, $req['sel'] ?? null);
            $off = $button['mode'] === 'toggle' && gfx_deck_is_on($onair, $lead, $button, $sel);
            $target = $button['mode'] === 'pvw' ? 'pvw' : 'pgm';
            foreach (gfx_deck_items($button, $sel) as $it) {
                if (!isset($catalog[$it['g']])) continue;
                $zone = $catalog[$it['g']]['zone'];
                if ($off) unset($onair[$lead]['pgm'][$zone]);
                else $onair[$lead][$target] = gfx_admit($onair[$lead][$target], ['id' => bin2hex(random_bytes(6))] + $it);
            }
            $out['on'] = !$off && $target === 'pgm';
            break;

        case 'swap':
            // What was prepared goes on air and what was on air comes back to the preview, to be
            // sent again with one press: two pictures can alternate.
            foreach (array_merge([null], $followers) as $o) {
                $set = $o === null ? $onair[$lead] : $onair['only'][$o];
                $pgm = $set['pgm'];
                $set['pgm'] = [];
                foreach ($set['pvw'] as $zone => $item) {
                    if (is_array($item)) $set['pgm'][$zone] = ['id' => bin2hex(random_bytes(6))] + $item;
                }
                $set['pvw'] = $pgm;
                if ($o === null) $onair[$lead] = $set;
                else $onair['only'][$o] = $set;
            }
            break;

        case 'take':
            foreach ($onair[$lead]['pvw'] as $item) {
                if (is_array($item)) $onair[$lead]['pgm'] = gfx_admit($onair[$lead]['pgm'], $item);
            }
            $onair[$lead]['pvw'] = [];
            foreach ($followers as $o) {
                $onair['only'][$o]['pgm'] = $onair['only'][$o]['pvw'] + $onair['only'][$o]['pgm'];
                $onair['only'][$o]['pvw'] = [];
            }
            break;

        case 'clear':
            $mode = gfx_pick((string)($req['m'] ?? 'pgm'), ['pgm', 'pvw']);
            $zone = (string)($req['z'] ?? '');
            if ($zone === '') $onair[$lead][$mode] = [];
            elseif (in_array($zone, gfx_zones(), true)) unset($onair[$lead][$mode][$zone]);
            else return ['error' => 1, 'msg' => gfx_text('ErrAction')];
            foreach ($followers as $o) {
                if ($zone === '') $onair['only'][$o][$mode] = [];
                else unset($onair['only'][$o][$mode][$zone]);
            }
            break;

        case 'flags':
            // Same steps as the buttons of the ceremony tab: all up, all down, or one more pole.
            $flags = $onair[$lead]['pgm']['flags'] ?? null;
            if (!is_array($flags)) return ['error' => 1, 'msg' => gfx_text('ErrNotOnAir')];
            $step = (string)($req['step'] ?? '');
            $p = (array)($flags['p'] ?? []);
            if ($step === 'up' || $step === 'down') {
                $p['step'] = $step;
            } elseif (in_array($step, ['1', '2', '3'], true)) {
                $p['up'] = (array)($p['up'] ?? []);
                $p['up'][(int)$step] = true;
                $p['step'] = 'some';
            } else {
                return ['error' => 1, 'msg' => gfx_text('ErrAction')];
            }
            $onair[$lead]['pgm']['flags']['p'] = $p;
            break;

        default:
            return ['error' => 1, 'msg' => gfx_text('ErrAction')];
    }

    gfx_save($setup['tour'], ['onair' => $onair]);
    return $out;
}

/**
 * The state of every saved button, for a device that lights its keys (Companion).
 *
 * @param array $setup
 * @param string $output
 * @return array Button number => ['label' => …, 'on' => bool].
 */
function gfx_deck_state(array $setup, $output) {
    $list = [];
    foreach ((array)($setup['texts']['deck'] ?? []) as $n => $b) {
        if (!is_array($b)) continue;
        $list[(int)$n] = ['label' => (string)($b['label'] ?? ''), 'on' => empty($b['act']) && gfx_deck_is_on($setup['onair'], $output, $b)];
    }
    return $list;
}
