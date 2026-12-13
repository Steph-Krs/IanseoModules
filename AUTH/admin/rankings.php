<?php
/**
 * admin/rankings.php — state of the copy of the FFTA national rankings (minima of the competitions,
 * booking/lib/rankings.php).
 *
 * What the scheduled runs read (booking/cron/rankings.php, every 30 minutes), for which
 * competitions, what the next run will read, what failed, and the job journal. A button reads
 * again, now, what one competition needs (bk_rk_reread): the organiser has no such button for the
 * moment (user's choice, 2026-12-14).
 *
 * Same guard as the update pages: AclRoot, plus the server administrator view when an account
 * is signed in.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
require_once(dirname(__DIR__) . '/adm-lib.php');
require_once(dirname(__DIR__, 2) . '/_shared/update-lib.php');
require_once(dirname(__DIR__) . '/booking/lib/rankings.php');
require_once(dirname(__DIR__) . '/booking/lib/minima.php');

upd_admin_guard();

$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
$when = function ($utc) { return $utc === null || $utc === '' ? '—' : aut_job_when($utc); };
$msg = ''; $err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'reread') {
    if (!aut_csrf_check()) {
        $err = aut_t('LoginSessionExpired');
    } else {
        // A long request (a few seconds per ranking): the session is not needed any more, and
        // keeping it locked would freeze the administrator's other pages meanwhile.
        session_write_close();
        ignore_user_abort(true);
        $tid = intval($_POST['t'] ?? 0);
        $res = bk_rk_reread($tid);
        aut_log('RANKINGS_REREAD', ($_SESSION['AUTH_User'] ?? '') . ' ' . $tid);
        if ($res['none']) $err = aut_t('RkNone');
        elseif ($res['busy']) $err = aut_t('RkBusy');
        elseif ($res['failed'] !== '') $err = aut_t('JbRankFail', array('err' => $res['failed']));
        else $msg = aut_t('RkDone', array('cat' => $res['catalogs'], 'lists' => $res['lists'], 'rows' => $res['rows'], 'left' => $res['left']));
    }
}

$cfg = bk_rk_cfg();
$comps = bk_rk_competitions(true);
$plan = bk_rk_plan(bk_rk_competitions(false));

$PAGE_TITLE = aut_t('MenuRankings');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
echo aut_adm_open_plain('admin/rankings.php');

echo '<style>
#aut-rk h1 { font-size:22px; color:var(--header-dark, #004488); margin:0 0 4px; }
#aut-rk .lead, #aut-rk .note { font-size:13px; color:var(--text-muted, #868e96); margin:0 0 12px; max-width:1100px; }
#aut-rk table.Tabella { margin:0 0 16px; }
#aut-rk table.Tabella td { padding:3px 8px; vertical-align:top; }
#aut-rk .ok { background:var(--light-green, #d2f4cd); padding:8px 12px; margin:0 0 12px; font-weight:bold; }
#aut-rk .err { background:var(--light-red, #FFA0A0); color:var(--dark-red, #E00000); padding:8px 12px; margin:0 0 12px; font-weight:bold; }
#aut-rk .fail { color:var(--dark-red, #E00000); }
#aut-rk .num { text-align:right; }
</style>' . "\n";

$out = '<div id="aut-rk"><h1>' . $e(aut_t('MenuRankings')) . '</h1><p class="lead">' . $e(aut_t('RkLead')) . '</p>';
if ($msg !== '') $out .= '<div class="ok">' . $e($msg) . '</div>';
if ($err !== '') $out .= '<div class="err">' . $e($err) . '</div>';

// Settings of the scheduled runs.
$out .= '<table class="Tabella"><tr><th class="Title" colspan="2">' . $e(aut_t('RkSettings')) . '</th></tr>'
    . '<tr><td>' . $e(aut_t('RkSlots')) . '</td><td>' . $e(implode(', ', $cfg['slots'])) . '</td></tr>'
    . '<tr><td>' . $e(aut_t('RkLeadHours')) . '</td><td>' . intval($cfg['lead_hours']) . ' h</td></tr>'
    . '<tr><td>' . $e(aut_t('RkFreeze')) . '</td><td>' . $e($cfg['freeze']) . '</td></tr>'
    . '<tr><td>' . $e(aut_t('RkPolite')) . '</td><td>' . $e(aut_t('RkPoliteVal', array('pause' => $cfg['pause'], 'max' => $cfg['max_per_run']))) . '</td></tr>'
    . '</table><p class="note">' . $e(aut_t('RkSettingsHint')) . '</p>';

// Competitions with minima.
$out .= '<table class="Tabella"><tr><th class="Title" colspan="7">' . $e(aut_t('RkComps')) . '</th></tr>';
if (!$comps) {
    $out .= '<tr><td colspan="7">' . $e(aut_t('RkNoComp')) . '</td></tr>';
} else {
    $out .= '<tr><th>' . $e(aut_t('RkColComp')) . '</th><th>' . $e(aut_t('RkColSeason')) . '</th><th>' . $e(aut_t('RkColOpens'))
        . '</th><th>' . $e(aut_t('RkColNeeds')) . '</th><th>' . $e(aut_t('RkColLists')) . '</th><th>' . $e(aut_t('RkColOldest')) . '</th><th></th></tr>';
    foreach ($comps as $tid => $c) {
        $needs = bk_rk_comp_needs($c);
        $known = $read = 0; $pending = 0; $oldest = '';
        foreach ($needs as $k => $_) {
            $d = '';
            if (bk_mn_data_state($k, $d) !== 'ok') $pending++;
            foreach (bk_rk_lists_for($k) as $l) {
                $known++;
                if ($l->RlReadAt !== null) {
                    $read++;
                    if ($oldest === '' || (string) $l->RlReadAt < $oldest) $oldest = (string) $l->RlReadAt;
                }
            }
        }
        $out .= '<tr><td><b>' . $e($c['code']) . '</b> ' . $e($c['name']) . '</td><td>' . intval($c['season']) . ' · ' . $e($c['disc']) . '</td>'
            . '<td>' . $e($c['opens'] !== '' ? $c['opens'] : '—') . ($c['due'] ? '' : ' <i>(' . $e(aut_t('RkLater')) . ')</i>') . '</td>'
            . '<td class="num">' . count($needs) . ($pending ? ' <span class="fail">(' . $e(aut_t('RkPending', $pending)) . ')</span>' : '') . '</td>'
            . '<td class="num">' . $read . ' / ' . $known . '</td><td>' . $e($when($oldest)) . '</td>'
            . '<td><form method="post" style="margin:0" onsubmit="this.querySelector(\'button\').disabled=true">' . aut_csrf_field()
            . '<input type="hidden" name="action" value="reread"><input type="hidden" name="t" value="' . intval($tid) . '">'
            . '<button type="submit">' . $e(aut_t('RkReread')) . '</button></form></td></tr>';
    }
}
$out .= '</table><p class="note">' . $e(aut_t('RkRereadHint')) . '</p>';

// Next scheduled run.
$out .= '<table class="Tabella"><tr><th class="Title" colspan="2">' . $e(aut_t('RkNext')) . '</th></tr>';
if (!$plan['todo']) {
    $out .= '<tr><td colspan="2">' . $e(aut_t('RkNothing')) . '</td></tr>';
} else {
    foreach (array_slice($plan['todo'], 0, 40) as $t) {
        $out .= '<tr><td>' . $e($t['type'] === 'catalog' ? aut_t('RkCatalog') : aut_t('RkList')) . '</td><td>'
            . $e($t['type'] === 'catalog' ? $t['season'] . ' · ' . $t['disc'] : $t['season'] . ' · ' . $t['name']) . '</td></tr>';
    }
    if (count($plan['todo']) > 40) $out .= '<tr><td colspan="2">' . $e(aut_t('RkMore', count($plan['todo']) - 40)) . '</td></tr>';
}
$out .= '</table>';

// The copy, per season and discipline.
$out .= '<table class="Tabella"><tr><th class="Title" colspan="7">' . $e(aut_t('RkCopy')) . '</th></tr>'
    . '<tr><th>' . $e(aut_t('RkColSeason')) . '</th><th>' . $e(aut_t('RkColCatalog')) . '</th><th>' . $e(aut_t('RkColLists')) . '</th><th>'
    . $e(aut_t('RkColRows')) . '</th><th>' . $e(aut_t('RkColFailed')) . '</th><th>' . $e(aut_t('RkColRead')) . '</th><th>' . $e(aut_t('RkColFfta')) . '</th></tr>';
$sum = bk_rk_summary();
$cats = array();
$rs = safe_r_sql("SELECT * FROM BookingRankCatalogs ORDER BY RqSeason DESC, RqDisc", false, true);
while ($rs && ($r = safe_fetch($rs))) $cats[(int) $r->RqSeason][$r->RqDisc] = $r;
$keys = array();
foreach ($cats as $s => $ds) foreach ($ds as $d => $_) $keys["$s|$d"] = array($s, $d);
foreach ($sum as $s => $ds) foreach ($ds as $d => $_) $keys["$s|$d"] = array($s, $d);
krsort($keys);
if (!$keys) $out .= '<tr><td colspan="7">' . $e(aut_t('RkEmpty')) . '</td></tr>';
foreach ($keys as $k) {
    $c = $cats[$k[0]][$k[1]] ?? null;
    $l = $sum[$k[0]][$k[1]] ?? null;
    $out .= '<tr><td>' . intval($k[0]) . ' · ' . $e($k[1]) . '</td><td>'
        . ($c ? ($c->RqStatus === 'ok' ? $e($when($c->RqReadAt)) : '<span class="fail">' . $e($c->RqError) . '</span>') : '—') . '</td>'
        . '<td class="num">' . ($l ? intval($l->nr) . ' / ' . intval($l->n) : '0') . '</td>'
        . '<td class="num">' . ($l ? number_format((int) $l->rows_, 0, ',', ' ') : '0') . '</td>'
        . '<td class="num">' . ($l && intval($l->nf) ? '<span class="fail">' . intval($l->nf) . '</span>' : '0') . '</td>'
        . '<td>' . $e($when($l->lastRead ?? '')) . '</td><td>' . $e($l && $l->lastFfta ? bk_mn_date($l->lastFfta) : '—') . '</td></tr>';
}
$out .= '</table>';

// Rankings whose last reading failed.
$rs = safe_r_sql("SELECT RlId, RlSeason, RlName, RlError, RlReadAt FROM BookingRankLists WHERE RlStatus = 'fail' ORDER BY RlSeason DESC, RlName LIMIT 50", false, true);
$fails = '';
while ($rs && ($r = safe_fetch($rs))) {
    $fails .= '<tr><td>' . intval($r->RlId) . '</td><td>' . intval($r->RlSeason) . ' · ' . $e($r->RlName) . '</td><td class="fail">' . $e($r->RlError) . '</td></tr>';
}
if ($fails !== '') $out .= '<table class="Tabella"><tr><th class="Title" colspan="3">' . $e(aut_t('RkFails')) . '</th></tr>' . $fails . '</table>';

// Journal of the runs.
$out .= '<table class="Tabella"><tr><th class="Title" colspan="3">' . $e(aut_t('RkJournal')) . '</th></tr>';
$rs = safe_r_sql("SELECT * FROM AuthJobs WHERE AjJob = 'rankings' ORDER BY AjId DESC LIMIT 30", false, true);
$any = false;
while ($rs && ($j = safe_fetch($rs))) {
    $any = true;
    $out .= '<tr><td style="white-space:nowrap">' . $e(aut_job_when($j->AjWhen)) . '</td><td>' . $e($j->AjStatus) . '</td><td>' . $e(aut_job_text($j)) . '</td></tr>';
}
if (!$any) $out .= '<tr><td colspan="3">' . $e(aut_t('RkNoJournal')) . '</td></tr>';
$out .= '</table></div>';

echo $out;
echo aut_adm_close();
include('Common/Templates/tail.php');
