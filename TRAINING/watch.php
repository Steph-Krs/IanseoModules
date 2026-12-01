<?php
/**
 * watch.php?t=<ToId>&k=<key> — the live page of a training on a coach's phone, reached by the QR code of
 * the live page (trn_watch_url()). No ianseo login: the key, derived from a secret of the installation,
 * opens this training only, and only to read its results. While it is open the phone makes the simulated
 * competitors move, as the live page does: following the results keeps the training going.
 *
 * POST ajax=1: one tick, then the state as JSON (same as live.php).
 */

// The phone has no ianseo session: the access check of an accounts module must not ask for one.
$SKIP_AUTH = 1;
require_once __DIR__ . '/lib/boot.php';

$tourId = intval($_GET['t'] ?? 0);
$key = (string)($_GET['k'] ?? '');
$ok = $tourId > 0 && $key !== '' && hash_equals(trn_watch_key($tourId), $key) && trn_run($tourId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['ajax'])) {
    if (!$ok) JsonOut(['error' => 1, 'msg' => trn_text('WatchBadKey')]);
    // The core's functions behind the tick read the open competition of the session: this phone's own.
    if (intval($_SESSION['TourId'] ?? 0) !== $tourId) CreateTourSession($tourId);
    session_write_close();
    $tick = trn_live_tick($tourId);
    JsonOut(['error' => 0, 'msg' => '', 'tick' => $tick, 'time' => date('H:i:s'), 'state' => trn_live_state($tourId)]);
}

$name = $ok ? (string)safe_fetch(safe_r_sql("SELECT ToName FROM Tournament WHERE ToId = $tourId"))->ToName : '';
$out = '<!doctype html><html lang="' . trn_esc(trn_lang_code()) . '"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
    . '<title>' . trn_esc(trn_text('LiveTitle') . ($name !== '' ? ' - ' . $name : '')) . '</title>'
    . '<link rel="stylesheet" href="' . trn_esc(trn_asset('assets/training.css')) . '">'
    . '<script>window.TRN_T = ' . json_encode(trn_lang_all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>'
    . '</head><body class="trn-watch"><div id="trn">';
if (!$ok) {
    http_response_code(403);
    $out .= '<p class="trn-msg trn-err">' . trn_t('WatchBadKey') . '</p></div></body></html>';
    echo $out;
    exit;
}
$out .= '<h1>' . trn_esc($name) . '</h1>'
    . '<p class="trn-live-alert trn-live-why"><b>' . trn_t('WatchKeepOpen') . '</b></p>'
    . '<div class="trn-live-bar"><span class="trn-live-status" id="trn-live-status" data-watch="1" data-tour="' . $tourId . '">'
    . trn_t('LiveStarting') . '</span>'
    . '<details id="trn-live-pick"><summary class="trn-btn">' . trn_t('LiveEvents') . '</summary><div class="trn-card">'
    . '<p class="trn-note">' . trn_t('LiveEventsHelp') . ' ' . trn_t('LiveFmtNote') . '</p><div class="trn-columns" id="trn-live-events"></div>'
    . '<p><button type="button" class="trn-btn" data-all="1">' . trn_t('LiveEventsAll') . '</button> '
    . '<button type="button" class="trn-btn" data-all="0">' . trn_t('LiveEventsNone') . '</button></p></div></details></div>'
    . '<div class="trn-msg trn-err" id="trn-live-skips" hidden><b>' . trn_t('SkipsTitle') . '</b><ul></ul></div>'
    . '<p class="trn-msg trn-err" id="trn-live-pending" hidden><span></span></p>'
    . '<div id="trn-live-duels"></div><div id="trn-live-qual"></div></div>'
    . '<script src="' . trn_esc(trn_asset('assets/live.js')) . '"></script></body></html>';
echo $out;
