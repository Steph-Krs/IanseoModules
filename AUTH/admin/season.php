<?php
/**
 * admin/season.php — the seasonal decor of the sign-in page and of the archer space (season-lib.php):
 * off, a trial for the server administrators only, or everyone; the dates of each theme; and a
 * preview, which runs a theme on this very page without saving anything.
 *
 * Stored in the core's Parameters table, key AutSeason (JSON).
 *
 * Same guard as the update pages: AclRoot, plus the server administrator view when an account
 * is signed in.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
require_once(dirname(__DIR__) . '/adm-lib.php');
require_once(dirname(__DIR__) . '/season-lib.php');
require_once(dirname(__DIR__) . '/booking/lib/clock.php');
require_once(dirname(__DIR__, 2) . '/_shared/update-lib.php');

upd_admin_guard();

$themes = aut_season_themes();
$modes = array('off' => 'SeaModeOff', 'admin' => 'SeaModeAdmin', 'all' => 'SeaModeAll');
$err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!aut_csrf_check()) {
        $err = aut_t('LoginSessionExpired');
    } else {
        $mode = (string) ($_POST['mode'] ?? '');
        if (!isset($modes[$mode])) $mode = 'off';
        $save = array('mode' => $mode, 'themes' => array());
        foreach ($themes as $id => $def) {
            $p = is_array($_POST['t'][$id] ?? null) ? $_POST['t'][$id] : array();
            $row = array('on' => empty($p['on']) ? 0 : 1);
            if (isset($def['days'])) { $save['themes'][$id] = $row; continue; }   // anniversaries: no dates to choose
            $from = sprintf('%02d-%02d', intval($p['fm'] ?? 0), intval($p['fd'] ?? 0));
            $to = sprintf('%02d-%02d', intval($p['tm'] ?? 0), intval($p['td'] ?? 0));
            if (aut_season_valid_day($from) && aut_season_valid_day($to)) {
                // The dates of the module are not kept: they may change with a version.
                if ($from !== $def['from'] || $to !== $def['to']) $row += array('from' => $from, 'to' => $to);
            } elseif ($from !== '00-00' || $to !== '00-00') {
                $err = aut_t('SeaBadDate', aut_t($def['label']));
            }
            $save['themes'][$id] = $row;
        }
        if ($err === '') {
            SetParameter('AutSeason', json_encode($save));
            aut_log('SEASON_SET', mb_substr(($_SESSION['AUTH_User'] ?? '') . ' ' . $mode, 0, 64));
            CD_redirect($CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/season.php?ok=1');
            die();
        }
    }
}

$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
$set = aut_season_settings();
$now = aut_season_of_day($set, bk_today());

/** Two lists, day and month; empty: the dates of the module. */
$pick = function ($name, $day) use ($e) {
    $has = aut_season_valid_day($day);
    list($m, $d) = $has ? array_map('intval', explode('-', $day)) : array(0, 0);
    $h = '<select name="' . $e($name . 'd]') . '" aria-label="' . $e(aut_t('SeaDay')) . '"><option value="0">—</option>';
    for ($i = 1; $i <= 31; $i++) $h .= '<option' . ($i === $d ? ' selected' : '') . '>' . $i . '</option>';
    $h .= '</select> <select name="' . $e($name . 'm]') . '" aria-label="' . $e(aut_t('SeaMonth')) . '"><option value="0">—</option>';
    for ($i = 1; $i <= 12; $i++) {
        $h .= '<option value="' . $i . '"' . ($i === $m ? ' selected' : '') . '>' . $e(aut_text('MonthL' . $i, null, 'booking')) . '</option>';
    }
    return $h . '</select>';
};

/** A date in words; $day 'Y-m-d'. */
$long = function ($day) {
    list($y, $m, $d) = array_map('intval', explode('-', $day));
    return aut_text('DateLong', array('d' => $d, 'm' => aut_text('MonthL' . $m, null, 'booking'), 'y' => $y), 'booking');
};

/** The dates of a theme that follows Easter, the next time it comes. */
$easter = function (array $t) use ($long) {
    if (aut_season_valid_day($t['from']) && aut_season_valid_day($t['to'])) return null;
    $year = (int) mb_substr(bk_today(), 0, 4);
    $p = aut_season_period($t, $year);
    return array_map($long, $p[1] < bk_today() ? aut_season_period($t, $year + 1) : $p);
};

$PAGE_TITLE = aut_t('MenuSeason');
$JS_SCRIPT = aut_adm_assets(array(aut_season_script('')), false);
include('Common/Templates/head.php');
echo aut_adm_open_plain('admin/season.php');

// Colours from the core's variables (colors.css): the THEME module's dark mode follows them.
echo '<style>
#aut-sea { max-width:980px; }
#aut-sea .lead { font-size:14px; margin:0 0 12px; }
#aut-sea .msg { padding:9px 13px; border-radius:6px; margin:0 0 12px; font-weight:bold; }
#aut-sea .ok { background:var(--light-green, #d2f4cd); color:var(--dark-green, #04700a); }
#aut-sea .err { background:var(--light-red, #FFA0A0); color:var(--dark-red, #E00000); }
#aut-sea table.Tabella { margin:0 0 12px; }
#aut-sea table.Tabella td { padding:6px 8px; }
#aut-sea td.c { text-align:center; }
#aut-sea button { white-space:nowrap; }
#aut-sea label { display:block; padding:3px 0; }
#aut-sea small { color:var(--text-muted, #868e96); }
#aut-sea .now { font-weight:bold; }
#aut-sea .note { color:var(--text-muted, #868e96); font-size:13px; margin:0 0 14px; }
</style>' . "\n";

$out = '<div id="aut-sea">';
if (isset($_GET['ok']) && $err === '') $out .= '<div class="msg ok">' . $e(aut_t('SfaSaved')) . '</div>';
if ($err !== '') $out .= '<div class="msg err">' . $e($err) . '</div>';
$out .= '<form method="post" action="" id="aut-sea-form">' . aut_csrf_field()
    . '<table class="Tabella"><tr><th class="Title">' . $e(aut_t('MenuSeason')) . '</th></tr>'
    . '<tr><td><p class="lead">' . $e(aut_t('SeaLead')) . '</p>';
foreach ($modes as $k => $label) {
    $out .= '<label><input type="radio" name="mode" value="' . $k . '"' . ($set['mode'] === $k ? ' checked' : '') . '> ' . $e(aut_t($label)) . '</label>';
}
$out .= '</td></tr></table>'
    . '<table class="Tabella"><tr><th>' . $e(aut_t('SeaTheme')) . '</th><th>' . $e(aut_t('SeaOn')) . '</th><th>' . $e(aut_t('SeaFrom'))
    . '</th><th>' . $e(aut_t('SeaTo')) . '</th><th>' . $e(aut_t('SeaPreview')) . '</th></tr>';
foreach ($set['themes'] as $id => $t) {
    $n = 't[' . $id . '][';
    if (isset($t['days'])) {
        $list = array();
        foreach (aut_season_medals() as $day => $medals) {
            foreach ($medals as list($year, , $key)) $list[] = '<b>' . $e($long($year . '-' . $day)) . '</b> : ' . $e(aut_t($key));
        }
        $dates = '<td colspan="2">' . implode('<br>', $list) . '<br><small>' . $e(aut_t('SeaMedPages')) . '</small></td>';
    } else {
        $next = $easter($t);
        $dates = '';
        foreach (array('from', 'to') as $i => $k) {
            $dates .= '<td class="c">' . $pick($n . $k[0], $t[$k]) . ($next ? '<br><small>' . $e($next[$i]) . '</small>' : '') . '</td>';
        }
    }
    $out .= '<tr><td><b>' . $e(aut_t($themes[$id]['label'])) . '</b>'
        . ($id === $now ? ' <small class="now">' . $e(aut_t($set['mode'] === 'off' ? 'SeaNowOff' : 'SeaNow')) . '</small>' : '') . '</td>'
        . '<td class="c"><input type="checkbox" name="' . $e($n . 'on]') . '" value="1"' . ($t['on'] ? ' checked' : '') . ' aria-label="' . $e(aut_t('SeaOn')) . '"></td>'
        . $dates
        . '<td class="c"><button type="button" data-try="' . $e($id) . '" data-src="' . $e(aut_season_asset(aut_season_file($id))) . '">' . $e(aut_t('SeaTry')) . '</button></td></tr>';
}
$out .= '</table></form>'
    . '<p class="note">' . $e(aut_t('SeaNote')) . '</p>'
    . '<p class="note" id="aut-sea-still" hidden>' . $e(aut_t('SeaStill')) . '</p>'
    . aut_adm_save('aut-sea-form') . '</div>';
echo $out;

echo '<script>document.addEventListener("click", function (ev) {
    var b = ev.target.closest && ev.target.closest("[data-try]"), S = window.AutSeason;
    if (!b || !S) return;
    if (S.still()) { document.getElementById("aut-sea-still").hidden = false; return; }
    var on = b.getAttribute("aria-pressed") === "true";
    [].forEach.call(document.querySelectorAll("[data-try]"), function (o) { o.setAttribute("aria-pressed", "false"); o.textContent = ' . json_encode(aut_t('SeaTry'), JSON_HEX_TAG) . '; });
    if (on) { S.hide(); return; }
    b.setAttribute("aria-pressed", "true");
    b.textContent = ' . json_encode(aut_t('SeaStop'), JSON_HEX_TAG) . ';
    S.show(b.getAttribute("data-try"), b.getAttribute("data-src"));
});</script>' . "\n";

echo aut_adm_close();
include('Common/Templates/tail.php');
