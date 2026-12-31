<?php
/**
 * admin/postpone.php — moves the competition open in ianseo to other days. Organiser page
 * (ianseo template and ACL: the registrations and the data of the competition).
 *
 * The dates of today next to the new ones: choosing the new first day moves all the others by the
 * same number of days (assets/postpone.js), each of them can then be adjusted. What follows without
 * a field (programme, finals…) is counted. The writing and its rules: lib/postpone.php.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/adm-lib.php';   // frame of the organiser pages

CheckTourSession(true);
checkFullACL(AclParticipants, 'pEntries', AclReadWrite);
checkFullACL(AclCompetition, 'cData', AclReadWrite);

require_once dirname(__DIR__) . '/lib/schema.php';
require_once dirname(__DIR__) . '/lib/archer.php';   // bk_csrf_*
require_once dirname(__DIR__) . '/lib/ui.php';       // bk_e, dates
require_once dirname(__DIR__) . '/lib/postpone.php';

bk_schema();
$TOUR = intval($_SESSION['TourId']);
$SELF = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/postpone.php';
$backUrl = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/competition.php';

$st = bk_pp_state($TOUR);
$refusal = $st ? bk_pp_refusal($TOUR) : 'PpErrNoDate';
$errors = array();
$typed = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $refusal === '') {
    if (!bk_csrf_check()) {
        $errors[] = bk_t('SessionExpired');
    } else {
        list($in, $errors) = bk_pp_read($TOUR, $st, $_POST);
        if (!$errors) {
            $ages = bk_pp_apply($TOUR, $st, $in);
            if (function_exists('aut_log')) aut_log('COMP_POSTPONE', trim(($_SESSION['AUTH_User'] ?? '') . ' ' . $_SESSION['TourCode']));
            bk_pp_session($TOUR);
            $_SESSION['BK_PP_DONE'] = array('tour' => $TOUR, 'was' => array($st['from'], $st['to']), 'ages' => $ages);
            header('Location: ' . $SELF);
            exit;
        }
        $typed = $in;
    }
}

/** The dates of the competition that ianseo keeps in the session (its header, its own pages). */
function bk_pp_session($tourId)
{
    $t = safe_fetch(safe_r_sql("SELECT ToWhenFrom, ToWhenTo, DATE_FORMAT(ToWhenFrom, '" . get_text('DateFmtDB') . "') AS DtFrom,
        DATE_FORMAT(ToWhenTo, '" . get_text('DateFmtDB') . "') AS DtTo FROM Tournament WHERE ToId = " . intval($tourId)));
    if (!$t) return;
    foreach (array('From', 'To') as $side) {
        $old = (string) ($_SESSION['TourRealWhen' . $side] ?? '');
        $new = (string) $t->{'ToWhen' . $side};
        if (isset($_SESSION['ToWhen' . $side . 'UTS']) && bk_pp_dated($old)) $_SESSION['ToWhen' . $side . 'UTS'] += bk_pp_gap($old, $new);
        $_SESSION['TourRealWhen' . $side] = $new;
        $_SESSION['TourWhen' . $side] = $t->{'Dt' . $side};
    }
}

/** One line of the table: what, its date today, the field of the new one. $attr: extra attributes of the field. */
function bk_pp_row($label, $now, $type, $name, $value, $attr = '', $class = '')
{
    // bytes: ASCII dates
    $iso = $type === 'date' ? substr($value, 0, 10) : str_replace(' ', 'T', substr($value, 0, 16));
    return '<tr' . ($class !== '' ? ' class="' . $class . '"' : '') . '><td>' . $label . '</td><td class="sa-nowrap">' . bk_e(bk_date_time($now))
        . ' <span class="pp-day" data-pp-day="' . bk_e(bk_pp_day($now)) . '"></span></td><td class="sa-nowrap"><input type="' . $type . '" name="' . $name . '" value="'
        . bk_e($iso) . '" required' . $attr . '> <span class="pp-day"></span></td></tr>';
}

$h = '<div id="bkpp" data-lang="' . bk_e(mb_substr((string) SelectLanguage(), 0, 2)) . '">';

// Just moved: from when to when, and what is left to the organiser.
$done = $_SESSION['BK_PP_DONE'] ?? null;
unset($_SESSION['BK_PP_DONE']);
if ($st && is_array($done) && intval($done['tour'] ?? 0) === $TOUR) {
    $h .= '<div class="sa-msg sa-ok"><b>' . bk_e(bk_t('PpDone', array('old' => bk_date_range($done['was'][0], $done['was'][1]),
        'new' => bk_date_range($st['from'], $st['to'])))) . '</b></div><div class="sa-card"><h2>' . bk_e(bk_t('PpTodo')) . '</h2><ul class="pp-list">';
    if ($st['level'] > 1) {
        $until = array();
        foreach (bk_comp_period($TOUR)['ses'] as $o => $s) {
            $until[$s['state'] === BK_SES_CLOSED ? bk_t('PpLockedShort') : bk_date_time($s['cancel'])][] = bk_t('DepCap', $o);
        }
        $h .= '<li>' . bk_e(bk_t('PpTodoTell') . ($until ? ' ' . bk_t('PpTodoUntil') : '')) . '<ul class="pp-list">';
        foreach ($until as $when => $deps) $h .= '<li>' . bk_e(implode(', ', $deps) . ' — ' . $when) . '</li>';
        $h .= '</ul></li>';
    } else {
        $h .= '<li>' . bk_e(bk_t('PpTodoTell')) . '</li>';
    }
    $h .= '<li>' . bk_e(bk_t('PpTodoCalendar')) . '</li><li>' . bk_e(bk_t('PpTodoCheck')) . '</li>';
    if (!empty($done['ages'])) {
        $names = array();
        foreach ($done['ages'] as $a) $names[] = $a['name'] . ' (' . $a['class'] . ')';
        $h .= '<li><b>' . bk_e(bk_t('PpTodoAges')) . '</b> ' . bk_e(implode(', ', $names)) . '</li>';
    }
    $h .= '</ul></div>';
}
if ($errors) {
    $h .= '<div class="sa-msg sa-err"><ul>';
    foreach ($errors as $e) $h .= '<li>' . bk_e($e) . '</li>';
    $h .= '</ul></div>';
}

if ($refusal !== '') {
    $h .= '<div class="sa-msg sa-warn">' . bk_e(bk_t($refusal)) . '</div>';
} else {
    $val = $typed ?: bk_pp_proposal($st, $st['from']);
    $cols = array('from' => 'AcDatesColFrom', 'to' => 'AcDatesColTo', 'mod' => 'AcDatesColMod', 'cancel' => 'AcDatesColCancel');
    $rows = bk_pp_row('<b>' . bk_e(bk_t('PpFirst')) . '</b>', $st['from'], 'date', 'from', $val['from'],
            ' min="' . bk_e(bk_today()) . '" data-pp="from" data-was="' . bk_e($val['from']) . '"')
        . bk_pp_row('<b>' . bk_e(bk_t('PpLast')) . '</b>', $st['to'], 'date', 'to', $val['to'], ' data-pp="to"');
    $locked = $auto = false;
    foreach ($st['ses'] as $o => $s) {
        $label = '<b>' . bk_e(bk_t('DepCap', $o)) . '</b>' . ($s['name'] !== '' ? ' ' . bk_e($s['name']) : '')
            . ($s['locked'] ? ' <span class="sa-hint">(' . bk_e(bk_t('AcSesIsLocked')) . ')</span>' : '');
        $locked = $locked || $s['locked'];
        if ($s['start'] === '') {
            $rows .= '<tr class="pp-dep"><td>' . $label . '</td><td colspan="2" class="sa-hint">' . bk_e(bk_t('PpNoTime')) . '</td></tr>';
        } else {
            $rows .= bk_pp_row($label, $s['start'], 'datetime-local', 'ses[' . $o . ']', $val['ses'][$o],
                ' data-pp="ses" data-was="' . bk_e($val['ses'][$o]) . '"', 'pp-dep');
        }
        foreach ($cols as $k => $key) {
            if (!isset($s['lim'][$k])) {
                $auto = $auto || $k !== 'from';
                continue;
            }
            $rows .= bk_pp_row(bk_e(bk_t($key)), $s['lim'][$k], 'datetime-local', 'lim[' . $o . '][' . $k . ']', $val['lim'][$o][$k],
                bk_pp_keeps($st, $k, $s['lim'][$k]) ? '' : ' data-pp="' . ($k === 'from' ? 'open' : 'lim') . '" data-ses="' . $o . '"', 'pp-lim');
        }
    }
    if ($st['preorder'] !== '') {
        $rows .= bk_pp_row('<b>' . bk_e(bk_t('PpPreorder')) . '</b>', $st['preorder'], 'datetime-local', 'preorder', $val['preorder'], ' data-pp="open"', 'pp-dep');
    }

    $follow = '';
    foreach (array('program' => 'PpNProgram', 'finals' => 'PpNFinals', 'warmup' => 'PpNWarmup', 'robin' => 'PpNRobin', 'orders' => 'PpNOrders') as $k => $key) {
        if (isset($st['counts'][$k])) $follow .= '<li>' . bk_e(bk_t($key, $st['counts'][$k])) . '</li>';
    }
    if ($auto && $st['level'] > 1) $follow .= '<li>' . bk_e(bk_t('PpAuto')) . '</li>';

    $h .= '<form method="post" class="sa-card" onsubmit="return confirm(this.dataset.confirm)" data-confirm="' . bk_e(bk_t('PpConfirm')) . '">' . bk_csrf_field()
        . '<div class="bk-scroll"><table class="sa-table pp-table"><tr><th></th><th>' . bk_e(bk_t('PpColNow')) . '</th><th>' . bk_e(bk_t('PpColNew')) . '</th></tr>'
        . $rows . '</table></div>'
        . ($follow !== '' ? '<h3>' . bk_e(bk_t('PpFollow')) . '</h3><ul class="pp-list">' . $follow . '</ul>' : '')
        . '<p class="sa-hint">' . bk_e(bk_t('PpKeep')) . '</p>'
        . ($st['closed'] ? '<div class="sa-msg sa-warn">' . bk_e(bk_t('PpReopen')) . '</div>' : '')
        . ($locked ? '<div class="sa-msg sa-warn">' . bk_e(bk_t('PpLocked')) . '</div>' : '')
        . ($st['rule'] === 'FR' ? '<div class="sa-msg sa-warn" data-pp-season hidden>' . bk_e(bk_t('PpSeason')) . '</div>' : '')
        . '<button type="submit" class="sa-btn sa-primary">' . bk_e(bk_t('PpSave')) . '</button></form>';
}
$h .= '</div>';

$PAGE_TITLE = bk_t('PpTitle');
$v = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/version.json'), true)['version'] ?? '';
$JS_SCRIPT = aut_adm_assets(array('<script defer src="' . bk_e(aut_adm_url('booking/admin/assets/postpone.js') . '?v=' . rawurlencode($v)) . '"></script>'));
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
echo '<style>
#bkpp .pp-table { width:auto; }
#bkpp .pp-table td { padding:5px 14px 5px 6px; }
#bkpp .pp-dep td { border-top:1px solid #d2d4d6; }
#bkpp .pp-lim td:first-child { padding-left:22px; }
#bkpp .pp-day { color:#7d8183; font-size:12px; }
#bkpp .pp-list { margin:4px 0 8px; padding-left:20px; }
#bkpp h3 { margin:12px 0 2px; font-size:13px; }
#bkpp .bk-scroll { overflow-x:auto; }
</style>';
echo aut_adm_open('booking/admin/postpone.php', bk_t('PpTitle'), '<a class="sa-btn" href="' . bk_e($backUrl) . '">' . bk_e(bk_t('RiBack')) . '</a>',
    '', bk_e(bk_t('PpHelp'))) . $h . aut_adm_close();
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
