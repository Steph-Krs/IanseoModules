<?php
/**
 * JSON endpoint polled by the output pages (CasparCG, OBS, a screen) about once a second.
 *
 * No ianseo session is needed: the secret key of the link is the access, hence $SKIP_AUTH,
 * which keeps an account module's sign-in out of the way. The PHP session is released as soon
 * as the "seen" stamp is kept: an output polls every second, and a held session lock would
 * queue the requests of any other tab of the same browser behind it.
 *
 * A poll carries the fingerprint the page already holds. When nothing moved — the operator
 * changed nothing, no arrow was entered, no wind or timing arrived — the answer is
 * {"same": 1}: one indexed read of the setup and one small query per match on air. What the
 * competitions share (lib/shared.php) is read only past that point: a change of it raises the
 * revision of every competition. The
 * pictures are rebuilt only when the fingerprint differs, and only then are the core's ranking
 * libraries loaded (lib/data.php): about 15 ms saved on every poll where nothing moved.
 *
 * demo=1 answers sample data for the graphics listed in "g" (graphic:variant,…): the settings
 * page uses it to show the look without a competition running.
 *
 * Each output draws the state it follows (its own, or the television's when synchronised, see
 * lib/view.php), translated for itself, with the clip played on it alone on top.
 */

$SKIP_AUTH = true;
require_once dirname(__DIR__) . '/lib/boot.php';
require_once dirname(__DIR__) . '/lib/fp.php';

$setup = gfx_setup_by_key((string)($_GET['k'] ?? ''));
if (!$setup) {
    session_write_close();
    JsonOut(['error' => 1, 'msg' => gfx_text('ErrLink')]);
}

$t = $setup['tour'];
$output = gfx_pick((string)($_GET['o'] ?? 'tv'), gfx_outputs());
$mode = gfx_pick((string)($_GET['m'] ?? 'pgm'), ['pgm', 'pvw']);
$now = (int)round(microtime(true) * 1000);

if (!empty($_GET['demo'])) {
    session_write_close();
    $setup = gfx_shared_apply($setup);
    // A sample of the wind picture shows the sample reading, connected sensor or not.
    $setup['theme']['conWind'] = 1;
    require_once dirname(__DIR__) . '/lib/data.php';
    require_once dirname(__DIR__) . '/lib/demo.php';
    JsonOut(['error' => 0, 'msg' => '', 'rev' => $setup['rev'], 'fp' => 'demo', 'now' => $now,
        'theme' => $setup['theme'], 'air' => gfx_air_strings($setup['theme']['lang']),
        'opts' => $setup['onair']['opts'], 'zones' => gfx_demo_view($output, (string)($_GET['g'] ?? ''), $setup['theme']),
        'live' => gfx_demo_live($now), 'mwind' => ['speed' => '12', 'unit' => 'km/h', 'dir' => 225]]
        + gfx_layout_part($output, gfx_demo_zones((string)($_GET['g'] ?? ''), $setup['theme']), $setup['theme']));
}

if (empty($_GET['preview'])) gfx_seen_touch($t, $output, $mode);
session_write_close();

$onair = $setup['onair'];
$lead = gfx_lead($onair, $output);
$items = gfx_logo_auto(gfx_view($output, $onair[$lead][$mode], $onair['only'][$output][$mode]), $onair);
$catalog = gfx_catalog();

// What can move besides the operator's own changes: the data of each item, and wind and
// timing when an item shows them.
// The competition is part of it: a fixed link changes competition when the operator says so.
$fp = [$t, $setup['rev'], $output];
$usesLive = false;
foreach ($items as $zone => $item) {
    if (!is_array($item) || !isset($catalog[$item['g'] ?? ''])) continue;
    $fp[] = $zone . ':' . gfx_item_fp($t, $item);
    if ($catalog[$item['g']]['live']) $usesLive = true;
}
if ($usesLive) $fp[] = $setup['liveAt'];
$fp = md5(implode('|', $fp));

if ($fp === (string)($_GET['fp'] ?? '')) {
    JsonOut(['error' => 0, 'msg' => '', 'same' => 1, 'now' => $now]);
}

require_once dirname(__DIR__) . '/lib/data.php';
$setup = gfx_shared_apply($setup);

$zones = [];
foreach ($items as $zone => $item) {
    if (!is_array($item) || !isset($catalog[$item['g'] ?? ''])) continue;
    $zones[$zone] = [
        'id'   => (string)($item['id'] ?? ''),
        'g'    => $item['g'],
        'v'    => (string)($item['v'] ?? ''),
        'p'    => (array)($item['p'] ?? []),
        'data' => gfx_item_data($t, $item, $setup),
    ] + (isset($item['r']) ? ['r' => $item['r']] : []);
}
if (isset($zones['test']) && $zones['test']['v'] === 'layout') require_once dirname(__DIR__) . '/lib/demo.php';

JsonOut([
    'error' => 0, 'msg' => '', 'rev' => $setup['rev'], 'fp' => $fp, 'now' => $now,
    'theme' => $setup['theme'],
    'air'   => gfx_air_strings($setup['theme']['lang']),
    'opts'  => $setup['onair']['opts'],
    'zones' => $zones,
    'live'  => $setup['live'],
    'mwind' => gfx_manual_wind($setup),
] + gfx_layout_part($output, $zones, $setup['theme']));

/**
 * The positions test, when it is on: sample pictures of every place of this output.
 *
 * @param string $output
 * @param array $zones
 * @param array $theme
 * @return array
 */
function gfx_layout_part($output, array $zones, array $theme) {
    if (!isset($zones['test']) || ($zones['test']['v'] ?? '') !== 'layout') return [];
    return ['layout' => gfx_layout_samples($output, $theme)];
}

/**
 * Sample pictures for the settings page, as this output draws them.
 *
 * @param string $output
 * @param string $list
 * @param array $theme
 * @return array
 */
function gfx_demo_view($output, $list, array $theme) {
    $zones = gfx_demo_zones($list, $theme);
    $byId = [];
    foreach ($zones as $z) $byId[$z['g']] = $z['data'];
    // The column of medallists becomes the podium off television (gfx_view()): same data.
    if (isset($byId['medals'])) $byId += ['podium' => $byId['medals']];
    $view = [];
    foreach (gfx_view($output, $zones) as $zone => $item) {
        $view[$zone] = $item + ['data' => $byId[$item['g']] ?? []];
    }
    return $view;
}
