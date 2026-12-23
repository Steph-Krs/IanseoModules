<?php
/**
 * Step 3: the results file, made by the core's FFTA export on the competition
 * the module created. Shows what it holds and what deserves a look, and sends it
 * (dl=std or dl=para).
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

$id = intval($_GET['comp'] ?? 0);
$tour = txi_tour($id);
if (!$tour) {
    header('Location: ' . ($id ? 'load.php?comp=' . $id : 'index.php'));
    exit;
}
if (intval($_SESSION['TourId']) !== $tour) txi_open($tour);

$dl = (string)($_GET['dl'] ?? '');
if (isset(TXI_FILES[$dl]) && ($f = txi_export($dl)) && $f['rows']) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $f['name'] . '"');
    header('Content-Length: ' . strlen($f['content'])); // bytes: an HTTP length
    header('Cache-Control: no-store');
    echo $f['content'];
    exit;
}

$r = safe_fetch(safe_r_sql("SELECT SUM(DivIsPara) AS Para, SUM(1 - DivIsPara) AS Std FROM Entries
    INNER JOIN Qualifications ON QuId = EnId
    INNER JOIN Divisions ON DivId = EnDivision AND DivTournament = EnTournament
    WHERE EnTournament = $tour AND QuSession > 0"));
$expected = ['std' => intval($r->Std), 'para' => intval($r->Para)];
$files = [];
foreach ($expected as $kind => $n) if ($n) $files[$kind] = txi_export($kind);
$report = txi_store_get('report' . $id) ?: [];

$PAGE_TITLE = txi_text('PageTitle');
$JS_SCRIPT = txi_head();
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

$out = '<div id="txi">' . txi_steps(3) . '<table class="Tabella"><tr><th class="Title">' . txi_esc($_SESSION['TourName']) . '</th></tr>';
foreach ($files as $kind => $f) {
    if (!$f) {
        $out .= '<tr><td class="txi-bad">' . txi_t('ErrExport') . '</td></tr>';
        continue;
    }
    $n = count($f['rows']);
    $out .= '<tr><td class="txi-file"><a class="txi-btn txi-main" href="file.php?comp=' . $id . '&amp;dl=' . $kind . '">' . txi_t('Download', $f['name']) . '</a> '
        . (count($files) > 1 ? txi_t('File_' . $kind) . ' · ' : '') . txi_t('NLines', $n)
        . ($n !== $expected[$kind] ? ' <span class="txi-warn">' . txi_t('LinesMissing', $expected[$kind] - $n) . '</span>' : '') . '</td></tr>';
}

if (array_filter($files)) $out .= '<tr><td class="txi-note">' . txi_t('SameName') . '</td></tr>';

// What deserves a look, the most important first.
$notes = '';
foreach (['left', 'foreign', 'category', 'golds', 'nodist', 'format'] as $k) {
    if (empty($report[$k])) continue;
    $list = array_values($report[$k]);
    $notes .= '<li' . (in_array($k, ['format', 'left', 'foreign'], true) ? '' : ' class="txi-warn"') . '>' . txi_t('Note_' . $k, count($list))
        . ' <span class="txi-sub">' . txi_esc(implode(', ', $list)) . '</span></li>';
}
if (!empty($report['early'])) $notes .= '<li>' . txi_t('Note_early', $report['early']) . '</li>';
$out .= '<tr><td>' . ($notes !== '' ? '<b>' . txi_t('NotesTitle') . '</b><ul>' . $notes . '</ul>' : '<span class="txi-good">' . txi_t('NotesNone') . '</span>') . '</td></tr>';
$out .= '<tr><td><a href="check.php?comp=' . $id . '">' . txi_t('BackCheck') . '</a> · <a href="index.php">' . txi_t('BackHome') . '</a></td></tr></table>';

foreach ($files as $kind => $f) {
    if (!$f) continue;
    $out .= '<table class="Tabella"><tr><th class="Title" colspan="12">' . txi_t('Preview', $f['name']) . '</th></tr><tr>';
    foreach (['PvLicence', 'PvName', 'PvClub', 'PvAge', 'PvClass', 'PvBow', 'PvScore', 'PvGolds', 'PvDistance', 'PvQual', 'PvFinal', 'PvDuels'] as $h) $out .= '<th>' . txi_t($h) . '</th>';
    $out .= '</tr>';
    foreach ($f['rows'] as $c) {
        // Columns 27 to 47: seven rounds of three columns, score, tie-break, opponent.
        $duels = 0;
        for ($i = 26; $i < 47; $i += 3) if ($c[$i + 2] !== '') $duels++;
        $cells = [$c[3], $c[4] . ' ' . $c[5], $c[11], $c[6], $c[7] . ' ' . $c[8], $c[9], $c[13], $c[15] . "\u{00A0}/\u{00A0}" . $c[16],
            trim($c[17] . ($c[18] !== '' ? ' m / ' . $c[18] . ' cm' : '')), $c[21], $c[47], $duels ?: ''];
        $out .= '<tr>';
        foreach ($cells as $v) $out .= '<td>' . txi_esc($v) . '</td>';
        $out .= '</tr>';
    }
    $out .= '</table>';
}
echo $out . '</div>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
