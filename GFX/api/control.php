<?php
/**
 * JSON endpoint of the control page: lists to choose from, and the operator's actions.
 *
 * Reading (GET): boot, status, matches, search.
 * Writing (POST, anti-CSRF token): cue (prepare a picture, or put it straight on air), take
 * (preview to air), clear, patch (change a picture on air without replaying its entrance: the
 * flags rising, a page of a list), opts (score options), texts (saved texts, bios, presenters,
 * control buttons), fire (a control button, from the number keys), newdeck (new key for the
 * links of the control buttons), sync (In-Venue or Full Screen following the television, or on
 * their own), fixed (put this competition on the fixed outputs, lib/shared.php), winforce (the
 * winner declared by the operator until the scorer confirms the result), meteo (the weather of
 * the place, lib/meteo.php).
 *
 * "o" names the output the operator controls; while it follows the television, its actions are
 * the television's (lib/view.php).
 *
 * Everything sent by the browser is cleaned against the catalogue of lib/store.php before it is
 * stored: the output pages trust what they read.
 */

require_once dirname(__DIR__) . '/lib/boot.php';
require_once dirname(__DIR__) . '/lib/fp.php';
require_once dirname(__DIR__) . '/lib/deck.php';
require_once dirname(__DIR__) . '/lib/jack.php';
// The status, polled every two seconds, needs no ranking library (see lib/fp.php).
if (($_REQUEST['a'] ?? '') !== 'status') require_once dirname(__DIR__) . '/lib/data.php';

gfx_require_operator();

$t = (int)($_SESSION['TourId'] ?? 0);
if ($t <= 0) JsonOut(['error' => 1, 'msg' => gfx_text('ErrNoCompetition')]);

$action = (string)($_REQUEST['a'] ?? '');
$writes = ['cue', 'take', 'clear', 'swap', 'patch', 'opts', 'texts', 'fire', 'newdeck', 'sel', 'sync', 'fixed', 'winforce', 'meteo'];
if (in_array($action, $writes, true)) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !gfx_token_ok()) JsonOut(['error' => 1, 'msg' => gfx_text('ErrToken')]);
} else {
    session_write_close();
}

$setup = gfx_shared_apply(gfx_setup($t));
$output = gfx_pick((string)($_REQUEST['o'] ?? 'tv'), gfx_outputs());

/**
 * Clean the parameters of a picture.
 *
 * @param mixed $in
 * @return array
 */
function gfx_clean_params($in) {
    $in = is_array($in) ? $in : [];
    $p = [];
    // "cur": in a saved button, the match the control page is on when the button is pressed.
    if (isset($in['ref'])) $p['ref'] = gfx_pick((string)$in['ref'], ['pick', 'live', 'cur']);
    if (isset($in['t'])) $p['t'] = empty($in['t']) ? 0 : 1;
    if (isset($in['e']) && preg_match('/^[A-Za-z0-9_.-]{1,15}$/', (string)$in['e'])) $p['e'] = (string)$in['e'];
    if (isset($in['m'])) $p['m'] = max(0, (int)$in['m']);
    if (isset($in['side'])) $p['side'] = $in['side'] === 'R' ? 'R' : 'L';
    if (isset($in['en'])) $p['en'] = max(0, (int)$in['en']);
    foreach (['title', 'sub', 'l1', 'l2'] as $k) {
        if (isset($in[$k])) $p[$k] = mb_substr(trim((string)$in[$k]), 0, 200);
    }
    if (isset($in['lines']) && is_array($in['lines'])) {
        $p['lines'] = [];
        foreach (array_slice($in['lines'], 0, 12) as $l) $p['lines'][] = mb_substr(trim((string)$l), 0, 200);
    }
    if (isset($in['off']) && is_array($in['off'])) {
        $p['off'] = [];
        foreach (array_slice($in['off'], 0, 8) as $one) {
            if (!is_array($one) || (int)($one['id'] ?? 0) <= 0) continue;
            $post = (string)($one['post'] ?? 'role');
            $p['off'][] = ['id' => (int)$one['id'], 'post' => preg_match('/^(line|target|dos|x[1-4])$/', $post) ? $post : 'role'];
        }
    }
    if (isset($in['day']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$in['day'])) $p['day'] = (string)$in['day'];
    foreach (['from', 'to'] as $k) {
        if (isset($in[$k]) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$in[$k])) $p[$k] = (string)$in[$k];
    }
    if (!empty($in['top'])) $p['top'] = min(64, max(1, (int)$in['top']));
    if (isset($in['page']) && $in['page'] !== '') $p['page'] = max(0, (int)$in['page']);
    if (isset($in['step'])) $p['step'] = gfx_pick((string)$in['step'], ['ready', 'up', 'some', 'down']);
    if (isset($in['up']) && is_array($in['up'])) {
        foreach ([1, 2, 3] as $r) $p['up'][$r] = !empty($in['up'][$r]);
    }
    if (isset($in['list']) && is_array($in['list'])) {
        $p['list'] = [];
        foreach (array_slice($in['list'], 0, 4) as $one) {
            if (!is_array($one)) continue;
            $name = mb_substr(trim((string)($one['name'] ?? '')), 0, 80);
            if ($name === '') continue;
            $p['list'][] = ['name' => $name, 'title' => mb_substr(trim((string)($one['title'] ?? '')), 0, 120)];
        }
    }
    if (isset($in['url']) && gfx_media_url_ok((string)$in['url'])) $p['url'] = (string)$in['url'];
    if (isset($in['loop'])) $p['loop'] = !empty($in['loop']);
    return $p;
}

/**
 * Clean the texts the operator saves for later.
 *
 * @param mixed $in
 * @param array $current
 * @return array
 */
function gfx_clean_texts($in, array $current) {
    $in = is_array($in) ? $in : [];
    $out = $current;
    $line = function ($s, $max = 160) { return mb_substr(trim((string)$s), 0, $max); };
    foreach (['bios', 'stats'] as $kind) {
        if (!isset($in[$kind]) || !is_array($in[$kind])) continue;
        foreach ($in[$kind] as $key => $lines) {
            if (!preg_match('/^(E\d+|T\d+_\d+)$/', (string)$key)) continue;
            $clean = array_map($line, array_slice((array)$lines, 0, 3));
            if (implode('', $clean) === '') unset($out[$kind][$key]);
            else $out[$kind][$key] = $clean;
        }
    }
    if (isset($in['presenters']) && is_array($in['presenters'])) {
        $out['presenters'] = gfx_clean_params(['list' => $in['presenters']])['list'] ?? [];
    }
    if (isset($in['weather']) && is_array($in['weather'])) {
        $w = $in['weather'];
        $out['weather'] = [
            'temp' => $line($w['temp'] ?? '', 6),
            'unit' => gfx_pick((string)($w['unit'] ?? ''), ['C', 'F']),
            'sky'  => gfx_pick((string)($w['sky'] ?? ''), gfx_skies()),
            'text' => $line($w['text'] ?? '', 60),
            'windSpeed' => $line($w['windSpeed'] ?? '', 6),
            'windUnit'  => gfx_pick((string)($w['windUnit'] ?? ''), ['km/h', 'm/s', 'kn', 'mph']),
            'windDir'   => gfx_pick((string)($w['windDir'] ?? ''), ['', 'N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW']),
            // The weather service (lib/meteo.php): the place to look up, the timer of the control
            // page, and what the service found, which only it writes.
            'place' => $line($w['place'] ?? '', 80),
            'auto'  => empty($w['auto']) ? 0 : 1,
        ];
        $was = (array)($current['weather'] ?? []);
        foreach (['geo', 'at'] as $k) {
            if (isset($was[$k])) $out['weather'][$k] = $was[$k];
        }
    }
    if (isset($in['comp']) && is_array($in['comp'])) {
        $out['comp'] = ['title' => $line($in['comp']['title'] ?? '', 120), 'sub' => $line($in['comp']['sub'] ?? '', 120)];
    }
    if (isset($in['outputs']) && is_array($in['outputs'])) {
        $used = array_values(array_intersect(gfx_outputs(), $in['outputs']));
        $out['outputs'] = $used ?: ['tv'];
    }
    if (isset($in['ceremony'])) $out['ceremony'] = $line($in['ceremony'], 120);
    if (isset($in['free']) && is_array($in['free'])) {
        $out['free'] = [];
        foreach (array_slice($in['free'], 0, 40) as $f) {
            if (!is_array($f)) continue;
            $lines = isset($f['lines']) ? (array)$f['lines'] : [$f['l1'] ?? '', $f['l2'] ?? ''];
            $one = ['title' => $line($f['title'] ?? '', 120), 'sub' => $line($f['sub'] ?? '', 120), 'lines' => array_map($line, array_slice($lines, 0, 12))];
            if ($one['title'] . $one['sub'] . implode('', $one['lines']) !== '') $out['free'][] = $one;
        }
    }
    if (isset($in['posts']) && is_array($in['posts'])) {
        $out['posts'] = [];
        foreach ($in['posts'] as $k => $label) {
            if (preg_match('/^x[1-4]$/', (string)$k) && $line($label, 40) !== '') $out['posts'][$k] = $line($label, 40);
        }
    }
    // Control buttons: number => label, mode and the pictures taken from the preview.
    if (isset($in['deck']) && is_array($in['deck'])) {
        $catalog = gfx_catalog();
        foreach ($in['deck'] as $n => $b) {
            $n = (int)$n;
            if ($n < 1 || $n > gfx_deck_max()) continue;
            if (!is_array($b)) {
                unset($out['deck'][$n]);
                continue;
            }
            // A button can also run one of the actions of the control page instead of pictures.
            $act = gfx_pick((string)($b['act'] ?? ''), ['', 'swap', 'take', 'clearpvw', 'clearpgm']);
            if ($act !== '') {
                $out['deck'][$n] = ['label' => $line($b['label'] ?? '', 30), 'act' => $act, 'mode' => 'air', 'items' => []];
                continue;
            }
            $items = [];
            foreach (array_slice((array)($b['items'] ?? []), 0, 4) as $it) {
                $g = (string)($it['g'] ?? '');
                if (!isset($catalog[$g])) continue;
                $p = gfx_clean_params($it['p'] ?? []);
                // A button follows the match of the control page, never the one it was saved on.
                if (isset($p['ref'])) {
                    unset($p['t'], $p['e'], $p['m']);
                    $p = ['ref' => 'cur'] + $p;
                }
                $items[$catalog[$g]['zone']] = ['g' => $g, 'v' => gfx_pick((string)($it['v'] ?? ''), $catalog[$g]['v']), 'p' => $p];
            }
            if (!$items) {
                unset($out['deck'][$n]);
                continue;
            }
            $out['deck'][$n] = [
                'label' => $line($b['label'] ?? '', 30),
                'mode'  => gfx_pick((string)($b['mode'] ?? ''), ['pvw', 'air', 'toggle']),
                'items' => array_values($items),
            ];
        }
        if (isset($out['deck'])) ksort($out['deck']);
    }
    // Rotation of officials: match => post => official; 0 empties a post ianseo filled.
    if (isset($in['rota']) && is_array($in['rota'])) {
        foreach ($in['rota'] as $k => $posts) {
            if (!preg_match('/^[01]\|[A-Za-z0-9_.-]{1,15}\|\d{1,9}$/', (string)$k) || !is_array($posts)) continue;
            foreach ($posts as $post => $id) {
                if (!preg_match('/^(line|target|dos|x[1-4])$/', (string)$post)) continue;
                if ($id === null || $id === '') unset($out['rota'][$k][$post]);
                else $out['rota'][$k][$post] = max(0, (int)$id);
            }
            if (empty($out['rota'][$k])) unset($out['rota'][$k]);
        }
    }
    return $out;
}

/**
 * Officials and posts for the control page, in the operator's language.
 *
 * @param int $t
 * @param array $setup
 * @return array
 */
function gfx_officials_ctl($t, array $setup) {
    $lang = mb_substr(gfx_lang_code(), 0, 2);
    return [
        'officials' => array_values(gfx_officials($t, $lang, 'FG')),
        'posts' => gfx_posts($setup, $lang),
        'rota' => gfx_rota($t, $setup),
    ];
}

/**
 * A short label of the live match, for the operator.
 *
 * @param int $t
 * @param array $matches gfx_matches()
 * @return array|null
 */
function gfx_live_label($t, array $matches) {
    $ref = gfx_live_ref($t);
    if (!$ref) return null;
    foreach ($matches as $m) {
        if ($m['t'] === $ref['t'] && $m['e'] === $ref['e'] && $m['m'] === $ref['m']) return $ref + ['label' => $m['ev'] . ' · ' . $m['ph'] . ' — ' . $m['L']['n'] . ' / ' . $m['R']['n']];
    }
    return $ref + ['label' => $ref['e']];
}

/**
 * What the control page shows of the current state.
 *
 * @param array $setup
 * @param int $t
 * @return array
 */
function gfx_status(array $setup, $t) {
    return [
        'rev'   => $setup['rev'],
        'onair' => $setup['onair'],
        'seen'  => gfx_seen($t),
        'live'  => gfx_live_ref($t),
        'lives' => gfx_live_refs($t),
    ];
}

$catalog = gfx_catalog();

switch ($action) {
    case 'boot':
        // Connectors shared by the competitions are set on one of them: register this one too.
        // Devices refused by the administrator: this competition stops listening to them.
        if (gfx_shared_writes($setup, 'conn') || !$setup['shareConf']['devices']) gfx_jack_ensure($t, $setup['theme']);
        $matches = gfx_matches($t);
        JsonOut(['error' => 0, 'msg' => ''] + gfx_status($setup, $t) + [
            'key'     => $setup['key'],
            'deckKey' => $setup['deckKey'],
            'base'    => gfx_abs_url(),
            'texts'   => gfx_people_overlay($t, $setup),
            'theme'   => $setup['theme'],
            'media'   => gfx_media_all($t, $setup),
            'share'   => $setup['shareConf']['share'],
            'fixed'   => gfx_fixed_info($t),
            'catalog' => $catalog,
            'events'  => gfx_events($t),
            'matches' => $matches,
            'days'    => gfx_days($matches),
            'liveLabel' => gfx_live_label($t, $matches),
            'skies'   => gfx_skies(),
            'awarders' => gfx_awarders($t),
            'outputs' => gfx_outputs(),
            'useful'  => gfx_useful(),
        ] + gfx_officials_ctl($t, $setup));
        break;

    case 'status':
        // Polled every two seconds: the live match is returned as a reference only, the page
        // names it from the list it already holds.
        JsonOut(['error' => 0, 'msg' => ''] + gfx_status($setup, $t));
        break;

    case 'matches':
        $matches = gfx_matches($t);
        JsonOut(['error' => 0, 'msg' => '', 'matches' => $matches, 'days' => gfx_days($matches), 'liveLabel' => gfx_live_label($t, $matches)]);
        break;

    case 'search':
        JsonOut(['error' => 0, 'msg' => '', 'list' => gfx_search($t, (string)($_GET['q'] ?? ''))]);
        break;

    case 'cue':
        $g = (string)($_POST['g'] ?? '');
        if (!isset($catalog[$g])) JsonOut(['error' => 1, 'msg' => gfx_text('ErrGraphic')]);
        $item = [
            'id' => bin2hex(random_bytes(6)),
            'g'  => $g,
            'v'  => gfx_pick((string)($_POST['v'] ?? ''), $catalog[$g]['v']),
            'p'  => gfx_clean_params(json_decode((string)($_POST['p'] ?? '{}'), true)),
        ];
        $target = empty($_POST['direct']) ? 'pvw' : 'pgm';
        $zone = $catalog[$g]['zone'];
        $onair = $setup['onair'];
        // A clip can be played on one output alone, synchronised or not.
        $only = (string)($_POST['only'] ?? '');
        if ($only !== '') {
            if ($g !== 'clip' || !in_array($only, gfx_outputs(), true)) JsonOut(['error' => 1, 'msg' => gfx_text('ErrAction')]);
            $set = &$onair['only'][$only][$target];
        } else {
            $set = &$onair[gfx_lead($onair, $output)][$target];
        }
        // Pressing the button of a picture already there takes it away, and only it.
        if ($only !== '' && !empty($_POST['remove'])) {
            unset($set[$zone]);
        } elseif (!empty($_POST['toggle']) && gfx_deck_same($set[$zone] ?? null, $item)) {
            unset($set[$zone]);
        } elseif ($only !== '') {
            $set[$zone] = $item;
        } else {
            $set = gfx_admit($set, $item);
        }
        unset($set);
        gfx_save($t, ['onair' => $onair]);
        JsonOut(['error' => 0, 'msg' => ''] + gfx_status(gfx_setup($t), $t));
        break;

    case 'sel':
        // The match the control page is on, which saved buttons follow. Written only when it
        // changes: each write makes the outputs read their state again.
        $sel = gfx_deck_sel([], json_decode((string)($_POST['sel'] ?? ''), true));
        if (($setup['onair']['sel'] ?? null) !== $sel) {
            $onair = $setup['onair'];
            $onair['sel'] = $sel;
            gfx_save($t, ['onair' => $onair]);
        }
        JsonOut(['error' => 0, 'msg' => '']);
        break;

    case 'take':
    case 'clear':
    case 'swap':
    case 'fire':
        $req = $_POST;
        if (isset($req['sel'])) $req['sel'] = json_decode((string)$req['sel'], true);
        $res = gfx_deck_run($setup, $output, $action === 'fire' ? 'b' : $action, $req);
        if ($res['error']) JsonOut($res);
        JsonOut($res + gfx_status(gfx_setup($t), $t));
        break;

    case 'sync':
        // In-Venue or Full Screen leave the television: they keep showing what they showed, now
        // as their own preview and air. Back in step, they show the television's again.
        $o = (string)($_POST['which'] ?? '');
        if (!in_array($o, ['venue', 'screen'], true)) JsonOut(['error' => 1, 'msg' => gfx_text('ErrAction')]);
        $onair = $setup['onair'];
        $on = !empty($_POST['on']);
        if (!$on && !empty($onair['sync'][$o])) {
            $onair[$o] = ['pgm' => $onair['tv']['pgm'], 'pvw' => $onair['tv']['pvw']];
        }
        $onair['sync'][$o] = $on ? 1 : 0;
        gfx_save($t, ['onair' => $onair]);
        JsonOut(['error' => 0, 'msg' => ''] + gfx_status(gfx_setup($t), $t));
        break;

    case 'newdeck':
        gfx_save($t, ['deckKey' => gfx_new_key()]);
        JsonOut(['error' => 0, 'msg' => gfx_text('NewKeyDone'), 'deckKey' => gfx_setup($t)['deckKey']]);
        break;

    case 'patch':
        $mode = gfx_pick((string)($_POST['m'] ?? 'pgm'), ['pgm', 'pvw']);
        $zone = (string)($_POST['z'] ?? '');
        $onair = $setup['onair'];
        $lead = gfx_lead($onair, $output);
        if (!isset($onair[$lead][$mode][$zone])) JsonOut(['error' => 1, 'msg' => gfx_text('ErrNotOnAir')]);
        $patch = gfx_clean_params(json_decode((string)($_POST['p'] ?? '{}'), true));
        $onair[$lead][$mode][$zone]['p'] = array_merge((array)$onair[$lead][$mode][$zone]['p'], $patch);
        gfx_save($t, ['onair' => $onair]);
        JsonOut(['error' => 0, 'msg' => ''] + gfx_status(gfx_setup($t), $t));
        break;

    case 'opts':
        $in = json_decode((string)($_POST['opts'] ?? '{}'), true);
        $in = is_array($in) ? $in : [];
        $opts = $setup['onair']['opts'];
        foreach (['title', 'wind', 'timing', 'tips', 'badge', 'closest', 'logoAuto'] as $k) {
            if (isset($in[$k])) $opts[$k] = empty($in[$k]) ? 0 : 1;
        }
        if (isset($in['timer'])) $opts['timer'] = gfx_pick((string)$in['timer'], ['auto', 'left', 'right', 'off']);
        if (isset($in['arrows'])) $opts['arrows'] = gfx_pick((string)$in['arrows'], ['live', 'complete', 'freeze']);
        $onair = $setup['onair'];
        $onair['opts'] = $opts;
        gfx_save($t, ['onair' => $onair]);
        JsonOut(['error' => 0, 'msg' => ''] + gfx_status(gfx_setup($t), $t));
        break;

    case 'texts':
        $in = json_decode((string)($_POST['texts'] ?? '{}'), true);
        $in = is_array($in) ? $in : [];
        $texts = gfx_clean_texts($in, $setup['ownTexts']);
        // Saved texts shared by the competitions go to the shared store, not to this one.
        if (!empty($setup['shareConf']['share']['texts']) && isset($in['free'])) {
            gfx_store_put('store', 'free', $texts['free'] ?? []);
            gfx_shared_touch();
            if (isset($setup['ownTexts']['free'])) $texts['free'] = $setup['ownTexts']['free'];
            else unset($texts['free']);
        }
        $texts = gfx_people_save($t, $setup, $in, $texts);
        gfx_save($t, ['texts' => $texts]);
        $setup = gfx_shared_apply(gfx_setup($t));
        JsonOut(['error' => 0, 'msg' => '', 'texts' => gfx_people_overlay($t, $setup)] + gfx_officials_ctl($t, $setup));
        break;

    case 'meteo':
        // The weather of the place, from the service: asked by the operator, or by the timer of
        // the control page when "update on its own" is ticked (a quarter of an hour, see
        // lib/meteo.php). The network is never waited for with the session locked.
        require_once dirname(__DIR__) . '/lib/meteo.php';
        session_write_close();
        $texts = $setup['ownTexts'];
        $w = (array)($texts['weather'] ?? []);
        $res = gfx_meteo_refresh($t, $w, !empty($_POST['force']), (string)($setup['theme']['lang'] ?? 'fr'));
        if ($res['weather'] !== $w) {
            $texts['weather'] = $res['weather'];
            gfx_save($t, ['texts' => $texts]);
        }
        JsonOut(['error' => $res['msg'] === '' ? 0 : 1, 'msg' => $res['msg'] === '' ? '' : gfx_text($res['msg']),
                 'fresh' => $res['fresh'] ? 1 : 0, 'weather' => $res['weather']]);
        break;

    case 'winforce':
        // A "Winner (unofficial)" badge on one side's row, in every form of the score, until the
        // scorer confirms the result; pressed again, it goes.
        $ref = gfx_ref($t, gfx_clean_params(json_decode((string)($_POST['sel'] ?? '{}'), true)));
        if (!$ref) JsonOut(['error' => 1, 'msg' => gfx_text('NoMatch')]);
        $side = ($_POST['side'] ?? '') === 'R' ? 'R' : 'L';
        $onair = $setup['onair'];
        $same = gfx_force_side($setup, $ref) === $side;
        $onair['force'] = $same ? null : $ref + ['side' => $side];
        gfx_save($t, ['onair' => $onair]);
        JsonOut(['error' => 0, 'msg' => ''] + gfx_status(gfx_setup($t), $t));
        break;

    case 'fixed':
        $conf = gfx_module_conf();
        if (empty($conf['fixed']['on'])) JsonOut(['error' => 1, 'msg' => gfx_text('ErrAction')]);
        $conf['fixed']['tour'] = $t;
        gfx_store_put('store', 'module', $conf);
        JsonOut(['error' => 0, 'msg' => gfx_text('FixedDone'), 'fixed' => gfx_fixed_info($t)]);
        break;
}

JsonOut(['error' => 1, 'msg' => gfx_text('ErrAction')]);
