<?php
/**
 * Duel scorecards printed by the core, for the matches the coach needs:
 *  - duelcard.php?team=0|1&event=<code>&m=<match>: ONE duel, opened from its score on the live page;
 *  - duelcard.php?team=0|1&mode=real: every duel under way of the training's real archers (dashboard).
 * With the ISK QR code of the match, the flags and the arrows already shot, no barcode.
 *
 * The core prints duel scorecards by event and phase only (Final/Individual|Team/PDFScoreMatch.php), but
 * its ranking class takes the events and phases to read (option 'events'). The core page is therefore run
 * as it is, with two additions: its options set to the rounds wanted, and the rows it reads kept to the
 * matches wanted (its query is left as it is: wrapped, it would repeat a column name, error 1060). The scorecard stays the core's, and follows its updates. Should the core page change the lines
 * this relies on, the scorecards of the whole phase are printed instead (the core page itself).
 */

require_once __DIR__ . '/lib/boot.php';
$tourId = trn_require_tour();
trn_live_require();

$team = intval($_GET['team'] ?? 0) === 1 ? 1 : 0;
$p = $team ? 'Tf' : 'Fin';
// [event, even match number, GrPhase] of each duel to print.
$want = [];
if (($_GET['mode'] ?? '') === 'real') {
    foreach (trn_real_duels($tourId, $team) as $d) $want[] = [$d['event'], $d['m'], $d['phase']];
    if (!$want) {
        trn_flash(trn_text('DuelCardsNone'), 'err');
        trn_redirect('dashboard.php');
    }
} else {
    $event = (string)($_GET['event'] ?? '');
    $m = intval($_GET['m'] ?? -1);
    $m -= $m % 2;
    $row = $m >= 0 && $event !== '' ? safe_fetch(safe_r_sql("SELECT GrPhase FROM " . ($team ? 'TeamFinals' : 'Finals') . "
        INNER JOIN Grids ON GrMatchNo = {$p}MatchNo
        WHERE {$p}Tournament = $tourId AND {$p}Event = " . StrSafe_DB($event) . " AND {$p}MatchNo = $m")) : null;
    if (!$row) {
        trn_flash(trn_text('ErrDuelCard'), 'err');
        trn_redirect('live.php');
    }
    $want[] = [$event, $m, intval($row->GrPhase)];
}

/** Options of the core's ranking class: the rounds of the duels wanted. */
function trn_duelcard_options($options) {
    $events = [];
    foreach ($GLOBALS['TRN_DUELCARDS'] as $w) $events[$w[0] . '@' . $w[2]] = true;
    $options['events'] = array_keys($events);
    return $options;
}

/** A row read by the core page is printed when it is one of the duels wanted (by its first side or its opponent's). */
function trn_duelcard_keep($row) {
    foreach ($GLOBALS['TRN_DUELCARDS'] as $w) {
        if ((string)$row->Event !== (string)$w[0]) continue;
        if (in_array(intval($row->MatchNo), [$w[1], $w[1] + 1], true) || in_array(intval($row->OppMatchNo ?? -1), [$w[1], $w[1] + 1], true)) return true;
    }
    return false;
}

$GLOBALS['TRN_DUELCARDS'] = $want;
$page = 'Final/' . ($team ? 'Team' : 'Individual') . '/PDFScoreMatch.php';
// The QR code ISK reads (the core's scorecard page offers the API in use), the flags, the arrows shot.
$qr = [];
foreach (AvailableApis() as $api) {
    $mode = getModuleParameter($api, 'Mode');
    if (!$mode || strpos($mode, 'live') !== false) continue;
    $qr[] = $api;
    break;
}
$_GET = $_REQUEST = ['Event' => $want[0][0], 'Phase' => (string)$want[0][2], 'QRCode' => $qr, 'ScoreFlags' => '1', 'ScoreFilled' => '1'];

$code = (string)@file_get_contents($CFG->DOCUMENT_PATH . $page);
$config = "/require_once\\(dirname\\(dirname\\(dirname\\(__FILE__\\)\\)\\)\\s*\\.\\s*'\\/config\\.php'\\);/";
$create = '$rank=Obj_RankFactory::create($family,$options);';
$loop = 'while($MyRow=safe_fetch($Rs)) {';
if (preg_match($config, $code) && substr_count($code, $create) === 1 && substr_count($code, $loop) === 1) {
    // config.php is loaded already; the options of the core's ranking class and the rows printed are narrowed.
    $code = preg_replace($config, '', $code, 1);
    $code = str_replace($create, '$options = trn_duelcard_options($options); ' . $create, $code);
    $code = str_replace($loop, $loop . ' if (!trn_duelcard_keep($MyRow)) continue;', $code);
    chdir($CFG->DOCUMENT_PATH . dirname($page));
    // The code is the core's own file, read from disk, with the changes above.
    eval('?>' . $code);
    exit;
}
header('Location: ' . $CFG->ROOT_DIR . $page . '?Event=' . rawurlencode($want[0][0]) . '&Phase=' . intval($want[0][2])
    . ($qr ? '&QRCode[]=' . rawurlencode($qr[0]) : '') . '&ScoreFlags=1&ScoreFilled=1');
exit;
