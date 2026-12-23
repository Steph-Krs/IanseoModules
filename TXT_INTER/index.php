<?php
/**
 * Step 1: choose the World Archery competition, in the list of the season or by
 * its address. The number of French archers of each one is filled in by the
 * page's script, a few competitions at a time.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

// A competition given by its address or its number.
$err = '';
$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    if (preg_match('~(?:^|competitions?/|CompId=)(\d{3,6})(?:\D|$)~i', $q, $m)) {
        header('Location: load.php?comp=' . intval($m[1]));
        exit;
    }
    $err = txi_text('ErrAddress');
}

// Season: from September to August, named after the year it ends in.
$now = intval(date('Y')) + (intval(date('n')) >= 9 ? 1 : 0);
$season = intval($_GET['season'] ?? $now);
if ($season < 2010 || $season > $now) $season = $now;
$list = txi_wa_list(($season - 1) . '-09-01', $season . '-08-31');
$lic = txi_licence_state();

$done = [];
$rs = safe_r_sql("SELECT ToCode FROM Tournament WHERE ToCode LIKE 'WA%' AND ToLocRule = 'FR' AND ToComDescr = 'World Archery'");
while ($r = safe_fetch($rs)) $done[(string)$r->ToCode] = true;

$PAGE_TITLE = txi_text('PageTitle');
$JS_SCRIPT = txi_head(['NoFrench', 'CountFailed', 'Counting']);
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

$out = '<div id="txi">' . txi_steps(1);
if (!$lic['n']) {
    $out .= '<div class="txi-msg txi-bad">' . txi_t('NoLicences') . ' <a href="licences.php">' . txi_t('MenuLicences') . '</a></div>';
} else {
    $age = $lic['date'] !== '' ? intval((time() - strtotime($lic['date'])) / 86400) : null;
    $out .= '<div class="txi-msg' . ($age === null || $age > 60 ? ' txi-mid' : '') . '">'
        . txi_t($lic['date'] !== '' ? 'LicState' : 'LicStateNoDate', ['n' => number_format($lic['n'], 0, ',', ' '), 'd' => $lic['date'] !== '' ? date('d/m/Y', strtotime($lic['date'])) : ''])
        . ' <a href="licences.php">' . txi_t('LicReplace') . '</a></div>';
}
if ($err !== '') $out .= '<div class="txi-msg txi-bad">' . txi_esc($err) . '</div>';

$out .= '<table class="Tabella"><tr><th class="Title" colspan="6">' . txi_t('PageTitle') . '</th></tr>';
$out .= '<tr><td colspan="6"><form method="get" class="txi-bar"><label>' . txi_t('Season') . ' <select name="season" onchange="this.form.submit()">';
for ($y = $now; $y >= $now - 5; $y--) $out .= '<option value="' . $y . '"' . ($y === $season ? ' selected' : '') . '>' . $y . '</option>';
$out .= '</select></label> <label>' . txi_t('Filter') . ' <input type="search" id="txi-filter" autocomplete="off"></label>'
    . ' <label><input type="checkbox" id="txi-all" name="all" value="1"' . (empty($_GET['all']) ? '' : ' checked') . '> ' . txi_t('ShowAll') . '</label>'
    . ' <span id="txi-progress"></span></form>'
    . '<form method="get" class="txi-bar"><label>' . txi_t('ByAddress') . ' <input type="text" name="q" size="50" placeholder="https://www.worldarchery.sport/competition/…" value="' . txi_esc($q) . '"></label>'
    . ' <input type="submit" value="' . txi_t('Open') . '"></form></td></tr>';

if ($list === null) {
    $out .= '<tr><td colspan="6" class="txi-bad">' . txi_t('ErrApi') . '</td></tr>';
} else {
    $out .= '<tr><th>' . txi_t('ColDates') . '</th><th>' . txi_t('ColCompetition') . '</th><th>' . txi_t('ColPlace') . '</th><th>'
        . txi_t('ColDiscipline') . '</th><th>' . txi_t('ColFrench') . '</th><th></th></tr>';
    foreach ($list as $c) {
        $out .= '<tr class="txi-comp" data-id="' . $c['id'] . '" data-end="' . txi_esc($c['to'] !== '' ? $c['to'] : $c['from']) . '">'
            . '<td class="txi-nowrap">' . txi_esc(txi_dates($c['from'], $c['to'])) . '</td>'
            . '<td><a href="load.php?comp=' . $c['id'] . '">' . txi_esc($c['name']) . '</a>'
            . (isset($done[txi_code($c['id'])]) ? ' <span class="txi-done">' . txi_t('AlreadyDone') . '</span>' : '') . '</td>'
            . '<td>' . txi_esc($c['place'] . ($c['countryName'] !== '' ? ' (' . $c['countryName'] . ')' : '')) . '</td>'
            . '<td>' . txi_t('Disc' . $c['disc']) . '</td>'
            . '<td class="txi-count">…</td>'
            . '<td class="txi-nowrap"><a class="txi-btn" href="load.php?comp=' . $c['id'] . '">' . txi_t('Choose') . '</a></td></tr>';
    }
    $out .= '<tr id="txi-empty" hidden><td colspan="6">' . txi_t('NoFrench') . '</td></tr>';
}
echo $out . '</table></div>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
