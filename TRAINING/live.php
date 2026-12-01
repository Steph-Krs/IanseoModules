<?php
/**
 * Live page of a training: while it is open, the simulated competitors shoot.
 *
 * ianseo tells no module when a score arrives, so the fictitious competitors
 * and the athletes of a World Archery competition move only when this page
 * asks the server, every few seconds (lib/live.php). The page says so in large
 * letters: a coach would not think of it.
 *
 * POST ajax=1 (with the form token): one tick, then the state as JSON.
 * POST act=all / act=pace: show every qualification arrow now / follow the archers again.
 * POST act=skips (one=EnId or all): delete the arrows sent to a distance too early.
 * POST act=duels / act=undo (team, event, phase): play now the matches between two simulated sides of that
 * round, without waiting for the real archers / cancel them and hold the round.
 */

require_once __DIR__ . '/lib/boot.php';
$tourId = trn_require_tour();
$run = trn_run($tourId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['ajax'])) {
    if (!trn_token_ok()) JsonOut(['error' => 1, 'msg' => trn_text('ErrToken')]);
    // The tick can take a moment: other pages of this browser must not wait for it.
    session_write_close();
    $tick = trn_live_tick($tourId);
    JsonOut(['error' => 0, 'msg' => '', 'tick' => $tick, 'time' => date('H:i:s'), 'state' => trn_live_state($tourId)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!trn_token_ok()) {
        trn_flash(trn_text('ErrToken'), 'err');
        trn_redirect('live.php');
    }
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'skips') {
        // One archer (button of their line), or all of them.
        trn_flash(trn_text('SkipsCleared', trn_qual_skips_clear($tourId, intval($_POST['one'] ?? 0))));
        trn_redirect('live.php');
    }
    $round = ['team' => intval($_POST['team'] ?? 0) ? 1 : 0, 'event' => (string)($_POST['event'] ?? ''), 'phase' => intval($_POST['phase'] ?? -1)];
    if (($act === 'duels' || $act === 'undo') && $round['event'] !== '' && $round['phase'] >= 0) {
        if ($act === 'duels') {
            $tick = trn_live_tick($tourId, $round);
            trn_flash($tick['busy'] ? trn_text('LiveBusy') : trn_text('LiveDuelsNowDone', intval($tick['duels'])), $tick['busy'] ? 'err' : 'ok');
        } else {
            $u = trn_live_undo($tourId, $round['team'], $round['event'], $round['phase']);
            trn_flash(trn_text('LiveUndoDone', $u) . ($u['kept'] ? ' ' . trn_text('LiveUndoKept', $u['kept']) : ''));
        }
        trn_redirect('live.php');
    }
    if ($run && ($act === 'all' || $act === 'pace')) {
        safe_w_sql("UPDATE TrainingRuns SET RnRevealAll = " . ($act === 'all' ? 1 : 0) . " WHERE RnTournament = $tourId");
        trn_flash(trn_text($act === 'all' ? 'LiveAllDone' : 'LivePaceDone'));
    }
    trn_redirect('live.php');
}

// Brackets launched before the module gave targets to the matches get theirs (ISK finds a match by its target).
trn_duel_targets_all($tourId);
$ghosts = trn_ghosts($tourId);
$wa = $fict = 0;
foreach ($ghosts as $g) { if (intval($g->GhKind) === 1) $wa++; else $fict++; }

// One compact bar above the tables: the results get the screen. The reminder to keep the page open sits
// on the line of the title, its explanation unfolds, with the QR code of the phone view: a coach who
// follows the results on a phone also keeps the simulated competitors moving.
$watch = trn_watch_url($tourId);
$qr = trn_qr_svg($watch['url'], 170, trn_text('LivePhoneQr'));
trn_page_open(trn_text('LiveTitle'), ['assets/live.js'],
    '<details class="trn-live-alert trn-live-why"><summary><b>' . trn_t('LiveKeepOpen') . '</b> <span class="trn-note">' . trn_t('LivePhoneSummary') . '</span></summary>'
    . '<div class="trn-live-why-body"><p>' . trn_t('LiveKeepOpenWhy') . '</p>'
    . ($qr !== '' ? '<div class="trn-live-phone"><div class="trn-live-qr">' . $qr . '</div><div><p>' . trn_t('LivePhoneHelp') . '</p>'
        . '<p><a href="' . trn_esc($watch['url']) . '" target="_blank" rel="noopener">' . trn_esc($watch['url']) . '</a></p>'
        . ($watch['local'] ? '<p class="trn-msg trn-err">' . trn_t('LivePhoneLocal') . ' <a class="trn-btn" href="templates.php">' . trn_t('FormatsTitle') . '</a></p>' : '')
        . '</div></div>' : '')
    . '</div></details>',
    ['dashboard.php', trn_text('BackDashboard')]);

echo '<div class="trn-live-bar">'
    . '<span class="trn-live-status" id="trn-live-status" data-csrf="' . trn_esc(trn_token()) . '" data-tour="' . intval($tourId) . '">'
    . trn_t('LiveStarting') . '</span>';
if ($run && !intval($run->RnQualSim) && $ghosts) {
    $all = intval($run->RnRevealAll) === 1;
    echo '<form method="post" class="trn-inline" onsubmit="return confirm(this.dataset.confirm)" data-confirm="'
        . trn_esc(trn_text($all ? 'LivePaceConfirm' : 'LiveAllConfirm')) . '" title="' . trn_esc(trn_text($all ? 'LiveAllOn' : 'LivePaceOn')) . '">'
        . trn_token_field() . '<input type="hidden" name="act" value="' . ($all ? 'pace' : 'all') . '"><button type="submit" class="trn-btn">'
        . trn_t($all ? 'LivePace' : 'LiveAll') . '</button></form>';
}

echo '<span class="trn-note">' . ($ghosts ? trn_t('LiveWho', ['fict' => $fict, 'wa' => $wa])
    : trn_t('LiveNone') . ' <a class="trn-btn" href="participants.php#trn-ghosts">' . trn_t('GhostsTitle') . '</a>') . '</span>';
// Events shown: chosen on this browser (kept by the browser, per competition); by default those of the training's archers.
echo '<details id="trn-live-pick"><summary class="trn-btn">' . trn_t('LiveEvents') . '</summary><div class="trn-card">'
    . '<p class="trn-note">' . trn_t('LiveEventsHelp') . ' ' . trn_t('LiveFmtNote') . '</p><div class="trn-columns" id="trn-live-events"></div>'
    . '<p><button type="button" class="trn-btn" data-all="1">' . trn_t('LiveEventsAll') . '</button> '
    . '<button type="button" class="trn-btn" data-all="0">' . trn_t('LiveEventsNone') . '</button></p></div></details></div>';
// Arrows on a distance before the previous one is finished (the next distance's QR code scanned by mistake).
echo '<div class="trn-msg trn-err" id="trn-live-skips" hidden><b>' . trn_t('SkipsTitle') . '</b><ul></ul>'
    . '<form method="post" onsubmit="return confirm(this.dataset.confirm)" data-confirm="' . trn_esc(trn_text('SkipsConfirm')) . '">'
    . trn_token_field() . '<input type="hidden" name="act" value="skips"><button type="submit" class="trn-btn trn-danger">'
    . trn_t('SkipsClear') . '</button> <span class="trn-note">' . trn_t('SkipsHelp') . '</span></form></div>';
echo '<p class="trn-msg trn-err" id="trn-live-pending" hidden><span></span> <a class="trn-btn trn-primary" href="shootoffs.php">' . trn_t('SoGo') . '</a></p>';
echo '<div id="trn-live-duels"></div><div id="trn-live-qual"></div>';

trn_page_close();
