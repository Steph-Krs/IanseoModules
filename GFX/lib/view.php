<?php
/**
 * The three outputs and what each of them shows of the same pictures.
 *
 *   tv      Broadcast GFX: the pictures as the operator plays them, over the camera of the
 *           television picture (fill and key).
 *   venue   In-Venue GFX: over the camera shown on the screens of the venue, bigger and fewer:
 *           one band across the bottom third, the corner, a clip.
 *   screen  Full Screen Display: no camera behind, a background colour, image or video; one
 *           picture at a time in the middle (the scoreboard for the score), the corner, a clip.
 *
 * Every output stores the same pictures (the catalogue of lib/store.php) and translates them
 * when it draws: an operator never prepares anything twice. By default In-Venue and Full Screen
 * follow the television's preview and air (onair.sync); unsynchronised, an output keeps its own
 * preview and air, for an operator of its own. A clip can also be played on one output only
 * (onair.only), synchronised or not.
 */

/**
 * The outputs, in the order of the control page.
 *
 * @return string[]
 */
function gfx_outputs() {
    return ['tv', 'venue', 'screen'];
}

/**
 * Which state an output shows: the television's when it is synchronised, else its own.
 *
 * @param array $onair
 * @param string $output
 * @return string
 */
function gfx_lead(array $onair, $output) {
    if ($output === 'tv') return 'tv';
    return empty($onair['sync'][$output]) ? $output : 'tv';
}

/**
 * The outputs that show a state: the state's own output and those synchronised with it.
 *
 * @param array $onair
 * @param string $lead
 * @return string[]
 */
function gfx_followers(array $onair, $lead) {
    $out = [];
    foreach (gfx_outputs() as $o) {
        if (gfx_lead($onair, $o) === $lead) $out[] = $o;
    }
    return $out;
}

/**
 * What a picture becomes on In-Venue and Full Screen: the kind of band (or card) drawn for it,
 * or null when it has no place there.
 *
 * @param string $g
 * @return string|null
 */
function gfx_band_kind($g) {
    $kinds = [
        'score' => 'match', 'present' => 'match', 'name' => 'name', 'bio' => 'bio', 'stats' => 'stats',
        'comp' => 'comp', 'schedule' => 'schedule', 'bracket' => 'bracket', 'ranking' => 'ranking',
        'ceremony' => 'ceremony', 'podium' => 'podium', 'medals' => 'podium',
        'presenters' => 'people', 'officials' => 'people', 'officialsfull' => 'people',
        'text' => 'text', 'textfull' => 'text',
    ];
    return $kinds[$g] ?? null;
}

/**
 * The forms of the score that In-Venue and Full Screen draw differently: the others give the
 * same picture as one of these, so their buttons are not offered for those outputs alone.
 *
 * @return array Output => graphic => variants it draws.
 */
function gfx_band_forms() {
    return [
        'venue'  => ['score' => ['full', 'nobars', 'names', 'recap', 'full_l', 'nobars_l', 'names_l', 'recap_l',
                                 'full_r', 'nobars_r', 'names_r', 'recap_r']],
        'screen' => ['score' => ['full']],
    ];
}

/**
 * For the control page: on which outputs each button gives a picture.
 *
 * @return array Graphic => variant => outputs.
 */
function gfx_useful() {
    $out = [];
    $forms = gfx_band_forms();
    foreach (gfx_catalog() as $g => $c) {
        $passes = in_array($c['zone'], ['logo', 'corner', 'clip', 'test'], true);
        foreach ($c['v'] as $v) {
            $list = ['tv'];
            if ($g === 'medals') {
                $out[$g][$v] = $list;
                continue;
            }
            foreach (['venue', 'screen'] as $o) {
                if (($passes || gfx_band_kind($g) !== null) && (!isset($forms[$o][$g]) || in_array($v, $forms[$o][$g], true))) {
                    $list[] = $o;
                }
            }
            $out[$g][$v] = $list;
        }
    }
    return $out;
}

/**
 * The logos shown on their own (option logoAuto): the competition's logo between the partners'
 * in the logo corner, whenever the operator has not put a logo there and the flags are not up
 * (with a schedule, a ranking or a bracket, the outputs draw them in its title bar).
 *
 * @param array $items Zone => item, as gfx_view() gives them.
 * @param array $onair
 * @return array
 */
function gfx_logo_auto(array $items, array $onair) {
    if (empty($onair['opts']['logoAuto']) || isset($items['logo'])) return $items;
    foreach ($items as $it) {
        $g = is_array($it) ? (string)($it['g'] ?? '') : '';
        if ($g === 'flags') return $items;
    }
    $items['logo'] = ['id' => 'auto-logo', 'g' => 'logo', 'v' => 'cycle', 'p' => []];
    return $items;
}

/**
 * The pictures one output draws, from the pictures of its state and its own clip.
 *
 * In-Venue and Full Screen show one main picture: the most specific one wins (a name over the
 * score, the podium over the ceremony title), the way a director would cut. Its id only changes
 * when what it shows changes, so that the score bar changing form on television does not make
 * the band of the venue go out and in again.
 *
 * @param string $output
 * @param array $items Zone => item, from the state the output follows.
 * @param array $only Zone => item, played on this output alone.
 * @return array Zone => item, with "r" naming the drawing when it is not the graphic's own.
 */
function gfx_view($output, array $items, array $only = []) {
    $catalog = gfx_catalog();
    $view = [];
    if ($output === 'tv') {
        $view = $items;
    } else {
        foreach (['logo', 'corner', 'clip', 'test'] as $z) {
            if (isset($items[$z]) && is_array($items[$z])) $view[$z] = $items[$z];
        }
        $order = $output === 'screen' ? ['full', 'lower', 'side', 'top', 'score'] : ['lower', 'side', 'full', 'top', 'score'];
        foreach ($order as $z) {
            $it = $items[$z] ?? null;
            if (!is_array($it) || !isset($catalog[$it['g'] ?? ''])) continue;
            // The column of medallists is television's: elsewhere it is the three in a row, the
            // same picture (same id: going from one to the other plays nothing).
            if ($it['g'] === 'medals') $it = ['g' => 'podium', 'v' => 'all'] + $it;
            $kind = gfx_band_kind($it['g']);
            if ($kind === null) continue;
            if ($output === 'screen') {
                // A full-frame picture is already made for a screen; the score becomes the
                // scoreboard; the rest is drawn as a card in the middle.
                // The statistics keep the card of the match presentation, made for a screen.
                $r = $it['g'] === 'score' ? 'board' : ($z === 'full' ? $it['g'] : ($it['g'] === 'stats' ? 'statscard' : 'band-' . $kind));
                $zone = 'full';
            } else {
                $r = 'band-' . $kind;
                $zone = 'band';
            }
            $p = (array)($it['p'] ?? []);
            unset($p['page'], $p['step'], $p['up']);
            ksort($p);
            $keepV = in_array($kind, ['name', 'bio', 'podium', 'people'], true) || $r === $it['g'];
            // A hex digest: cutting its bytes cuts characters.
            $id = substr(md5($output . '|' . $r . '|' . ($keepV ? $it['g'] . ':' . $it['v'] : '') . '|' . json_encode($p)), 0, 12);
            $view[$zone] = ['id' => $id, 'g' => $it['g'], 'v' => $it['v'], 'p' => (array)($it['p'] ?? []), 'r' => $r];
            break;
        }
    }
    foreach ($only as $z => $it) {
        if (is_array($it)) $view[$z] = $it;
    }
    return $view;
}

/**
 * The places drawn by the positions test of an output: every main picture at once, outlined
 * and named, so the director sees where each one will fall and can frame the cameras.
 *
 * @param string $output
 * @return array List of [graphic, variant, label key of the "Air" strings].
 */
function gfx_layout_list($output) {
    if ($output === 'venue') {
        return [['score', 'full', 'LayBand'], ['weather', 'weather', 'LayCorner']];
    }
    if ($output === 'screen') {
        return [['score', 'full', 'LayBoard'], ['weather', 'weather', 'LayCorner']];
    }
    return [
        ['present', 'both', 'LayFull'], ['score', 'full', 'LayScore'], ['score', 'minitop', 'LayMini'],
        ['name', 'club', 'LayName'], ['podium', 'all', 'LayPodium'],
        ['officials', 'match', 'LaySide'], ['ceremony', 'title', 'LayTitle'], ['weather', 'weather', 'LayCorner'],
    ];
}

/**
 * Sample pictures of the positions test, already translated for the output.
 *
 * @param string $output
 * @param array $theme
 * @return array List of items with their zone, data and label.
 */
function gfx_layout_samples($output, array $theme) {
    $catalog = gfx_catalog();
    $out = [];
    foreach (gfx_layout_list($output) as $i => [$g, $v, $label]) {
        $item = ['id' => 'lay' . $i, 'g' => $g, 'v' => $v, 'p' => []];
        $view = gfx_view($output, [$catalog[$g]['zone'] => $item]);
        foreach ($view as $zone => $it) {
            $it['zone'] = $zone;
            $it['label'] = $label;
            $it['data'] = gfx_demo_data($g, $v, $theme);
            $out[] = $it;
        }
    }
    return $out;
}
