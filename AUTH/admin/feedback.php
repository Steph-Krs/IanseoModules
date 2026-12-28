<?php
/**
 * admin/feedback.php — what the archers think of the online registration (server administrator).
 *
 * Results of the last part of the satisfaction survey (booking/lib/site-survey.php) over a period
 * (?from=YYYY-MM&to=YYYY-MM, months of the competitions; the latest season by default), compared with
 * the period of the same length just before: what a change of the site did to the opinions. Only
 * aggregated figures and comments: nothing here tells who answered what. Read only. Markup in PHP.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
require_once(dirname(__DIR__) . '/adm-lib.php');   // navigation of the organiser pages

checkFullACL(AclRoot, '', AclReadWrite);
// same lock as admin/stats.php: reserved to the ADMIN account when the authentication is on
if (!empty($_SESSION['AUTH_ENABLE']) && empty($_SESSION['AUTH_ROOT'])) {
    CD_redirect($CFG->ROOT_DIR . 'noAccess.php');
    die();
}

require_once(dirname(__DIR__) . '/booking/lib/schema.php');
require_once(dirname(__DIR__) . '/booking/lib/ui.php');
require_once(dirname(__DIR__) . '/booking/lib/survey.php');
require_once(dirname(__DIR__) . '/booking/lib/survey-ui.php');

bk_schema();

$months = bk_site_months();
$label = function ($m) { $d = new DateTime($m . '-01'); return bk_t('Month' . $d->format('n')) . ' ' . $d->format('Y'); };

$h = '<div id="bksv"><div class="sv-status">' . bk_t('SvaSiteLead', intval(BK_SURVEY_DAYS)) . '</div>';
if (!$months) {
    $h .= '<p class="sv-empty">' . bk_e(bk_t('SvaNone')) . '</p>';
} else {
    $seasons = array();
    foreach ($months as $m) $seasons[$m[0]] = ($seasons[$m[0]] ?? 0) + $m[1];
    krsort($seasons);

    // The months offered: whole seasons, from the first opinion to the last. The latest season by default.
    $all = bk_site_month_list(bk_site_season_span(min(array_keys($seasons)))[0], bk_site_season_span(max(array_keys($seasons)))[1]);
    $from = $_GET['from'] ?? '';
    $to = $_GET['to'] ?? '';
    if (!in_array($from, $all, true) || !in_array($to, $all, true)) list($from, $to) = bk_site_season_span(key($seasons));
    if ($from > $to) list($from, $to) = array($to, $from);

    $sec = bk_site_questions();
    $res = bk_site_results($from, $to);
    $span = bk_site_span_before($from, $to);
    $before = bk_site_results($span[0], $span[1]);
    if (!$before['answers']) $before = null;

    $h .= '<form method="get" class="sv-seasons">' . bk_e(bk_t('SvaSiteSeason'));
    foreach ($seasons as $s => $n) {
        $r = bk_site_season_span($s);
        $h .= ' <a href="?from=' . $r[0] . '&amp;to=' . $r[1] . '"' . ($r === array($from, $to) ? ' class="on"' : '') . '>'
            . ($s - 1) . '-' . $s . ' (' . $n . ')</a>';
    }
    foreach (array('from' => $from, 'to' => $to) as $k => $cur) {
        $h .= ' <label>' . bk_e(bk_t($k === 'from' ? 'SvaSiteFrom' : 'SvaSiteTo')) . ' <select name="' . $k . '">';
        foreach ($all as $m) {
            $h .= '<option value="' . $m . '"' . ($m === $cur ? ' selected' : '') . '>' . bk_e($label($m))
                . (isset($months[$m]) ? ' (' . $months[$m][1] . ')' : '') . '</option>';
        }
        $h .= '</select></label>';
    }
    $h .= ' <button type="submit">' . bk_e(bk_t('Filter')) . '</button></form><div class="sv-cards">'
        . bk_sv_kpi($res['answers'], bk_t('SvaAnswers'))
        . bk_sv_kpi(bk_sv_avg($res['q']['BzOverall']['avg']) . ' <small>/5</small>', bk_t('SvaSiteOverall'))
        . bk_sv_kpi(count($res['texts']['BzComment']), bk_t('SvaSiteComments'))
        . '</div>';
    if (!$res['answers']) {
        $h .= '<p class="sv-empty">' . bk_e(bk_t('SvaSiteNone')) . '</p>';
    } else {
        $bench = $before ? array_map(function ($q) { return $q['avg']; }, $before['q']) : array();
        $h .= bk_sv_legend($before ? bk_t('SvaSiteBench', array('from' => $label($span[0]), 'to' => $label($span[1]), 'n' => $before['answers'])) : '')
            . bk_sv_ratings($sec['items'], $res['q'], $bench, bk_t('SvaSiteBefore'))
            . '<h2>' . bk_e(bk_t('SvaSiteHabits')) . '</h2>' . bk_sv_choices($sec['choices'], $res['choices'])
            . bk_sv_comments($sec['texts'], $res['texts']);
    }
}
$h .= '</div>';

$PAGE_TITLE = aut_t('MenuTitle') . ' — ' . aut_t('MenuFeedback');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
echo bk_sv_style() . aut_adm_open_plain('admin/feedback.php') . $h . aut_adm_close();
include('Common/Templates/tail.php');
