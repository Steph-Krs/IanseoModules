<?php
/**
 * admin/targets.php — target assignment and check of the rules. Markup produced in PHP.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/adm-lib.php';   // frame of the organiser pages

CheckTourSession(true);
checkFullACL(AclParticipants, 'pTarget', AclReadWrite);

require_once dirname(__DIR__) . '/lib/schema.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/registration.php';
require_once dirname(__DIR__) . '/lib/targets.php';
require_once dirname(__DIR__) . '/lib/compose.php';
require_once dirname(__DIR__) . '/lib/archer.php';
require_once dirname(__DIR__) . '/lib/ui.php';
// Payer trust index (AUTH core): badges and acceptances, shown in its alert and block modes only.
$trust = is_file(dirname(__DIR__, 2) . '/trust-lib.php');
if ($trust) require_once dirname(__DIR__, 2) . '/trust-lib.php';

bk_schema();

$TOUR = intval($_SESSION['TourId']);
$cfg  = bk_comp_config($TOUR);
$msg = ''; $err = '';

/** Report of an assignment, telling apart the causes of non-placement. */
function bk_assign_msg($prefix, $r)
{
    $m = $prefix . bk_t('TgPlaced', $r['places']);
    $free = intval($r['restants']) - intval($r['incompatibles']);
    if ($free > 0)               $m .= ', ' . bk_t('TgNoPlace', $free);
    if ($r['incompatibles'] > 0) $m .= ', ' . bk_t('TgIncompatible', $r['incompatibles']);
    if ($r['compromis'] > 0)     $m .= ', ' . bk_t('TgOverQuota', $r['compromis']);
    if (!empty($r['melanges']))  $m .= ', ' . bk_t('TgMixed', $r['melanges']);
    if (!empty($r['fauteuil']))  $m .= ', ' . bk_t('TgWheelFull', $r['fauteuil']);
    $m .= '.';
    if (!empty($r['voeux'])) {
        $m .= ' ' . bk_t('TgWishes', array('ok' => intval($r['voeuxOk']), 'all' => intval($r['voeux'])));
    }
    return $m;
}

/**
 * Block "Final composition" of one departure: options (GET), preview before / after target by
 * target, Apply (POST, with the fingerprint of the preview). Empty when no departure is asked.
 */
function bk_compose_section($tourId, $cfg, $ses, $form)
{
    if ($ses <= 0) return '';
    $read = bk_compose_read($tourId, $ses, $cfg);
    if ($read === null) return '';
    $mode = ($_GET['mode'] ?? 'free') === 'fixed' ? 'fixed' : 'free';
    $first = isset($_GET['first']) ? intval($_GET['first']) : $read['targets'][0];
    $out = '<div class="bk-sec" id="bk-compose">' . aut_adm_title('h2', bk_t('CpTitle', $ses), bk_e(bk_t('CpHint')));

    $radio = function ($v, $key) use ($mode) {
        return '<label style="display:block;margin:2px 0"><input type="radio" name="mode" value="' . $v . '"'
            . ($mode === $v ? ' checked' : '') . '> ' . bk_e(bk_t($key)) . '</label>';
    };
    $out .= '<form method="get" action="#bk-compose" style="margin:0 0 8px">'
        . '<input type="hidden" name="compose" value="' . intval($ses) . '">'
        . $radio('free', 'CpModeFree') . $radio('fixed', 'CpModeFixed')
        . '<label style="display:inline-block;margin:4px 0">' . bk_e(bk_t('CpFirst')) . ' <input type="number" name="first" value="' . intval($first) . '"'
        . ' min="' . intval($read['targets'][0]) . '" max="' . intval(end($read['targets'])) . '" style="width:60px"></label> '
        . '<button type="submit" class="bk-btn">' . bk_e(bk_t('CpPreview')) . '</button></form>';

    $undo = bk_compose_undo_info($tourId, $ses);
    if ($undo) {
        $when = DateTime::createFromFormat('Y-m-d H:i:s', $undo['when']);
        $out .= '<p class="bk-hint">' . bk_e(bk_t('CpUndoWhen', $when ? $when->format(bk_t('CpWhenFmt')) : $undo['when'])) . ' '
            . $form(array('action' => 'compose_undo', 'session' => $ses), bk_t('CpUndo'), 'bk-btn', bk_t('CpUndoConfirm', $ses)) . '</p>';
    }
    if (!$read['rows']) return $out . '<p class="bk-hint">' . bk_e(bk_t('CpNoArcher')) . '</p></div>';

    $plan = bk_compose_plan($read, $mode, $first);
    if ($mode === 'free') $first = $plan['first'];
    $faces = bk_caps_faces($tourId);
    $rows = bk_compose_rows($read, $plan, $faces);

    $span = function ($places) {
        $s = bk_compose_span($places);
        return $s['used'] ? bk_t('CpSpan', $s) : bk_t('CpSpanNone');
    };
    $moves = 0;
    foreach ($read['in']['archers'] as $a) {
        $id = intval($a['id']);
        if (($read['before'][$id] ?? null) != ($plan['places'][$id] ?? null)) $moves++;
    }
    $waiting = count($read['rows']) - count($read['in']['archers']) - count($read['in']['fixed']);
    $outBefore = 0;
    foreach ($read['in']['archers'] as $a) if (!isset($read['before'][intval($a['id'])])) $outBefore++;

    $out .= '<table class="bk-t"><tr><th></th><th>' . bk_e(bk_t('CpPlacement')) . '</th><th>' . bk_e(bk_t('TgPlacement')) . '</th></tr>'
        . '<tr><th>' . bk_e(bk_t('CpBefore')) . '</th><td>' . bk_e($span($read['before'])) . '</td><td>'
        . bk_e($outBefore ? bk_t('TgUnplaced', $outBefore) : bk_t('TgComplete')) . '</td></tr>'
        . '<tr><th>' . bk_e(bk_t('CpAfter')) . '</th><td>' . bk_e($span($plan['places'])) . '</td><td>'
        . bk_e($plan['unplaced'] ? bk_t('TgUnplaced', count($plan['unplaced'])) : bk_t('TgComplete')) . '</td></tr></table>';
    $notes = array(bk_t($moves ? 'CpMoves' : 'CpSame', $moves));
    if ($plan['unplaced']) $notes[] = bk_t('CpUnplaced', count($plan['unplaced']));
    if ($waiting > 0) $notes[] = bk_t('CpWaiting', $waiting);
    $out .= '<p class="bk-hint" style="color:#20263d">' . bk_e(implode(' ', $notes)) . '</p>';

    $cell = function ($part) use ($faces) {
        list($caps, $who) = $part;
        $w = array();
        foreach ($who as $lab => $n) $w[] = $n . ' ' . $lab;
        // A target of one distance (what the composition writes) reads "18 m", not a range.
        $label = $caps ? ($caps['min'] && $caps['min'] === $caps['max']
            ? bk_caps_label(array('def' => $caps['min'], 'min' => 0, 'max' => 0, 'f' => $caps['f']), $faces)
            : bk_caps_label($caps, $faces)) : '';
        return '<td>' . ($label !== '' ? bk_e($label) : '<span class="bk-empty-cell">—</span>') . '</td>'
            . '<td>' . ($w ? bk_e(implode(' · ', $w)) : '<span class="bk-empty-cell">—</span>') . '</td>';
    };
    $out .= '<table class="bk-t bk-plan"><tr><th rowspan="2">' . bk_e(bk_t('SsTarget')) . '</th>'
        . '<th colspan="2">' . bk_e(bk_t('CpBefore')) . '</th><th colspan="2">' . bk_e(bk_t('CpAfter')) . '</th></tr><tr>'
        . '<th>' . bk_e(bk_t('CpSetting')) . '</th><th>' . bk_e(bk_t('CpArchers')) . '</th>'
        . '<th>' . bk_e(bk_t('CpSetting')) . '</th><th>' . bk_e(bk_t('CpArchers')) . '</th></tr>';
    foreach ($rows as $t => $r) {
        $out .= '<tr' . ($r['changed'] ? ' style="background:#fffbe6"' : '') . '><td><b>' . intval($t) . '</b></td>'
            . $cell($r['before']) . $cell($r['after']) . '</tr>';
    }
    $out .= '</table>';

    if ($moves || ($mode === 'free' && json_encode($read['caps']) !== json_encode($plan['caps']))) {
        $confirm = bk_t($mode === 'free' ? 'CpApplyConfirmFree' : 'CpApplyConfirmFixed', $ses);
        $out .= '<form method="post" action="?compose=' . intval($ses) . '&amp;mode=' . $mode . '&amp;first=' . intval($first) . '#bk-compose"'
            . ' onsubmit="return confirm(' . htmlspecialchars(json_encode($confirm, JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ')">'
            . bk_csrf_field()
            . '<input type="hidden" name="action" value="compose"><input type="hidden" name="session" value="' . intval($ses) . '">'
            . '<input type="hidden" name="mode" value="' . $mode . '"><input type="hidden" name="first" value="' . intval($first) . '">'
            . '<input type="hidden" name="hash" value="' . bk_e(bk_compose_hash($read, $mode, $first)) . '">'
            . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('CpApply')) . '</button></form>';
    }
    return $out . '</div>';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif ($trust && in_array($_POST['action'] ?? '', array('trust_accept', 'trust_unaccept'), true)) {
        $r = aut_trust_org_post($TOUR, (string) ($_SESSION['AUTH_User'] ?? 'local'));
        $msg = $r['msg'];
        $err = $r['err'];
    } elseif (IsBlocked(BIT_BLOCK_PARTICIPANT)) {
        $err = bk_t('TgLocked');
    } else {
        $act = $_POST['action'] ?? '';
        $ses = intval($_POST['session'] ?? 0);
        if ($act === 'assign') {
            // "Reassign" = FREE every archer of the departure (online registrations and entries made
            // in ianseo alike), then assign again: otherwise an archer already placed does not move,
            // even when the target plan changed (bk_assign_session never moves a placed archer).
            $r = bk_replan_session($TOUR, $ses, $cfg, true);
            $msg = bk_assign_msg(bk_t('TgDepPrefix', $ses), $r);
        } elseif ($act === 'assign_all') {
            $r = bk_replan_all($TOUR, $cfg, true);
            $msg = bk_assign_msg('', $r);
        } elseif ($act === 'compose') {
            $r = bk_compose_apply($TOUR, $ses, $cfg, $_POST['mode'] ?? '', intval($_POST['first'] ?? 0), $_POST['hash'] ?? '');
            if (!empty($r['changed'])) {
                $err = bk_t('CpChanged');
            } else {
                $msg = bk_t('CpDone', array('dep' => $ses, 'n' => $r['places']))
                    . ($r['unplaced'] ? ' ' . bk_t('CpUnplaced', $r['unplaced']) : '');
            }
        } elseif ($act === 'compose_undo') {
            $r = bk_compose_undo($TOUR, $ses, $cfg);
            if ($r === null) $err = bk_t('CpUndoNone');
            else $msg = bk_t('CpUndone', array('dep' => $ses, 'n' => $r['restored'], 'm' => $r['placed']));
        } elseif ($act === 'clear') {
            $n = bk_clear_session($TOUR, $ses);
            $msg = bk_t('TgFreed', array('dep' => $ses, 'n' => $n));
        } elseif ($act === 'validate') {
            if (bk_validate_registration($TOUR, intval($_POST['enid'] ?? 0), $cfg)) {
                $msg = bk_t('TgValidated');
            } else {
                $err = bk_t('TgNotPending');
            }
        } elseif ($act === 'validate_all') {
            $n = bk_validate_all($TOUR, $cfg);
            $msg = bk_t('TgValidatedN', $n);
        }
    }
}

$sessions = bk_comp_sessions($TOUR);
$pending  = bk_pending_registrations($TOUR);
$controle = bk_rules_check($TOUR, $cfg);
$voir     = intval($_GET['plan'] ?? 0);
$plan     = $voir ? bk_session_plan($TOUR, $voir) : array();

// Wishes left by the archers: position, "same target as", free "Other request".
$requests = array();
$mates = array();   // licence => [session => entry], to check the "same target as" wishes
$rs = safe_r_sql("SELECT EnId, EnFirstName, EnName, EnCode, BrRequest, BrWantLetter, BrWantWith, BrCreated,
        QuSession, QuTarget, QuLetter
    FROM BookingRegistrations
    INNER JOIN Entries ON EnId = BrEnId AND EnTournament = $TOUR
    /* 1:1 with Entries → INNER JOIN, never LEFT + IS NULL. */
    INNER JOIN Qualifications ON QuId = EnId
    WHERE BrTournament = $TOUR AND (TRIM(COALESCE(BrRequest, '')) <> ''
        OR TRIM(COALESCE(BrWantLetter, '')) <> '' OR TRIM(COALESCE(BrWantWith, '')) <> '')
    ORDER BY QuSession, BrCreated, BrId");
while ($r = safe_fetch($rs)) {
    $requests[] = $r;
    $w = bk_clean_licence($r->BrWantWith ?? '');
    if ($w !== '') $mates[$w] = array();
}
if ($mates) {
    $in = array();
    foreach (array_keys($mates) as $l) $in[] = StrSafe_DB($l);
    $rs = safe_r_sql("SELECT EnId, EnCode, EnFirstName, EnName, QuSession, QuTarget
        FROM Entries INNER JOIN Qualifications ON QuId = EnId
        WHERE EnTournament = $TOUR AND EnCode IN (" . implode(',', $in) . ")");
    while ($r = safe_fetch($rs)) $mates[bk_clean_licence($r->EnCode)][intval($r->QuSession)] = $r;
}

$PAGE_TITLE = bk_t('MnuTargets');
$JS_SCRIPT = aut_adm_assets();
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
#bkadm .bk-sec { background:#fff; border:1px solid #d2d4d6; border-radius:8px;
    box-shadow:0 1px 3px rgba(0,0,0,.08); padding:10px 12px; margin:0 0 10px; }
#bkadm .bk-sec h2 { margin:0 0 6px; font-size:14px; color:#0254a8; }
#bkadm table.bk-t { border-collapse:collapse; font-size:13px; margin-bottom:6px; }
#bkadm table.bk-t th, #bkadm table.bk-t td { border:1px solid #d2d4d6; padding:3px 8px; text-align:left; }
#bkadm table.bk-t th { background:#f0f4ff; color:#01367c; }
#bkadm .bk-btn { padding:4px 10px; border:1px solid #d2d4d6; border-radius:5px;
    background:#f7f7f7; color:#20263d; font-family:inherit; font-size:13px; cursor:pointer; }
#bkadm .bk-btn-primary { background:#0254a8; border-color:#0254a8; color:#fff; font-weight:600; }
#bkadm .bk-btn-primary:hover { background:#01367c; }
#bkadm .bk-pill { display:inline-block; padding:1px 8px; border-radius:5px; font-size:12px; }
#bkadm .bk-pill-ok { background:#d2f4cd; border:1px solid #75ae77; color:#04ac0b; }
#bkadm .bk-pill-ko { background:#ffd6db; border:1px solid #bb7575; color:#a80000; }
#bkadm .bk-pill-warn { background:#fdf0e6; border:1px solid #cb8137; color:#cb8137; }
#bkadm .bk-hint { font-size:12px; color:#7d8183; margin:6px 0 0; }
#bkadm .bk-plan td { font-size:12px; }
#bkadm .bk-plan .bk-empty-cell { color:#c9ccce; }
#bkadm .bk-viol { margin:4px 0 0; padding-left:18px; font-size:12px; color:#a80000; }
#bkadm .bk-wish-ok { color:#04ac0b; font-weight:700; }
#bkadm .bk-wish-ko { color:#cb8137; font-weight:700; }
#bkadm .bk-sec-head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
#bkadm .bk-req-filter { font-size:13px; color:#20263d; cursor:pointer; }
#bkadm #bk-requests.bk-only-free tr[data-nofree] { display:none; }
</style>
<?php
/** One action form: hidden fields, a button, an optional confirmation. */
$form = function ($fields, $label, $class, $confirm = '', $style = 'display:inline') {
    $h = '<form method="post" style="' . $style . '"'
        . ($confirm !== '' ? ' onsubmit="return confirm(' . htmlspecialchars(json_encode($confirm, JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ')"' : '')
        . '>' . bk_csrf_field();
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . $k . '" value="' . bk_e($v) . '">';
    return $h . '<button type="submit" class="' . $class . '">' . bk_e($label) . '</button></form> ';
};
$th = function ($keys) {
    $h = '<tr>';
    foreach ($keys as $k) $h .= '<th>' . ($k === '' ? '' : bk_e(bk_t($k))) . '</th>';
    return $h . '</tr>';
};
$base = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/';

$out = aut_adm_open('booking/admin/targets.php', bk_t('MnuTargets')) . '<div id="bkadm">'
    . ($msg ? '<div class="sa-msg sa-ok" data-sa-toast>' . bk_e($msg) . '</div>' : '')
    . ($err ? '<div class="sa-msg sa-err">' . bk_e($err) . '</div>' : '');

if ($pending) {
    if ($trust && in_array(aut_trust_mode(), array('alert', 'block'), true)) {   // one query for the whole list
        $subjects = array();
        foreach ($pending as $p) $subjects[] = aut_trust_subject($p->EnCode);
        aut_trust_preload($subjects);
    }
    list($q, $h) = aut_adm_help(bk_e(bk_t('TgPendingHint')));
    $out .= '<div class="bk-sec" style="border-color:#cb8137"><h2 style="color:#cb8137">' . bk_e(bk_t('TgPendingTitle'))
        . ' <span class="bk-pill bk-pill-warn">' . count($pending) . '</span>' . $q . '</h2>' . $h . '<table class="bk-t">'
        . $th(array('ColArcher', 'Licence', 'SsCategory', 'Club', 'SsDeparture', ''));
    foreach ($pending as $p) {
        $out .= '<tr><td>' . bk_e(trim($p->EnFirstName . ' ' . $p->EnName)) . ($trust ? aut_trust_badge($p->EnCode, $TOUR) : '')
            . '</td><td>' . bk_e($p->EnCode) . '</td>'
            . '<td>' . bk_e(trim(($p->DivDescription ?: $p->EnDivision) . ' ' . ($p->ClDescription ?: $p->EnClass))) . '</td>'
            . '<td>' . bk_e($p->CoName ?: $p->CoCode) . '</td>'
            . '<td>' . ($p->QuSession ? bk_e(bk_t('DepCap', intval($p->QuSession))) : '—') . '</td>'
            . '<td>' . $form(array('action' => 'validate', 'enid' => intval($p->BrEnId)), bk_t('TgValidate'), 'bk-btn bk-btn-primary', '', 'margin:0') . '</td></tr>';
    }
    $out .= '</table>' . $form(array('action' => 'validate_all'), bk_t('TgValidateAll', count($pending)), 'bk-btn', bk_t('TgValidateAllConfirm'), 'margin:6px 0 0')
        . '</div>';
}
if ($trust) $out .= aut_trust_org_html($TOUR, bk_csrf_field());

$out .= '<div class="bk-sec">' . aut_adm_title('h2', bk_t('TgDepartures'), $sessions ? bk_e(bk_t('TgReassignHint')) : '');
if (!$sessions) {
    $out .= '<p class="bk-hint">' . bk_e(bk_t('TgNoSession')) . '</p>';
} else {
    $out .= '<table class="bk-t">' . $th(array('SsDeparture', 'TgPlaces', 'TgRegistered', 'TgPlacedCol', 'TgActions'));
    foreach ($sessions as $s) {
        $o = intval($s->SesOrder);
        $c = null;
        foreach ($controle as $x) if ($x['depart'] === $o) $c = $x;
        $registered = $c ? $c['archers'] : 0;
        $placed = $c ? $registered - $c['nonPlaces'] : 0;
        $out .= '<tr><td>' . $o . ($s->SesName ? ' — ' . bk_e($s->SesName) : '') . '</td><td>' . intval($s->Places) . '</td>'
            . '<td>' . $registered . '</td><td>' . $placed . ' / ' . $registered . '</td><td>'
            . $form(array('action' => 'assign', 'session' => $o), bk_t('TgReassign'), 'bk-btn bk-btn-primary')
            . $form(array('action' => 'clear', 'session' => $o), bk_t('TgClear'), 'bk-btn', bk_t('TgClearConfirm', $o))
            . '<a class="bk-btn" style="text-decoration:none;display:inline-block" href="?plan=' . $o . '">' . bk_e(bk_t('TgSeePlan')) . '</a> '
            . '<a class="bk-btn" style="text-decoration:none;display:inline-block" href="?compose=' . $o . '#bk-compose">' . bk_e(bk_t('CpButton')) . '</a> '
            . (bk_compose_undo_info($TOUR, $o) ? $form(array('action' => 'compose_undo', 'session' => $o), bk_t('CpUndo'), 'bk-btn', bk_t('CpUndoConfirm', $o)) : '')
            . '</td></tr>';
    }
    $out .= '</table>' . $form(array('action' => 'assign_all'), bk_t('TgReassignAll'), 'bk-btn bk-btn-primary', bk_t('TgReassignAllConfirm'), 'margin-top:8px');
    // The core's visual target plan (drag and drop), under its own name in every language. Same
    // conditions as its entry in the core's Participants menu (Modules/DragDropTarget/menu.php).
    if (is_file($CFG->DOCUMENT_PATH . 'Modules/DragDropTarget/Qualification/index.php') && empty($_SESSION['TourField3D'])) {
        $out .= '<a class="bk-btn" style="text-decoration:none;display:inline-block;margin-top:8px" href="'
            . bk_e($CFG->ROOT_DIR . 'Modules/DragDropTarget/Qualification/index.php') . '">' . bk_e(get_text('MenuLM_DragDropTarget')) . '</a>';
    }
}
$out .= '</div>' . bk_compose_section($TOUR, $cfg, intval($_GET['compose'] ?? 0), $form);

$out .= '<div class="bk-sec">' . aut_adm_title('h2', bk_t('TgRulesTitle'), $controle ? bk_t('TgRulesHint', array('max' => intval($cfg->BcMaxPerClubPerTarget),
    'clubs' => intval($cfg->BcMinClubsPerSession), 'targets' => intval($cfg->BcMinTargetsPerSession ?? 6))) : '');
if (!$controle) {
    $out .= '<p class="bk-hint">' . bk_e(bk_t('TgNobody')) . '</p>';
} else {
    $out .= '<table class="bk-t">' . $th(array('SsDeparture', 'TgArchers', 'TgClubs', 'TgPlacement', 'ColState'));
    foreach ($controle as $c) {
        $out .= '<tr><td>' . $c['depart'] . '</td><td>' . $c['archers'] . '</td>'
            . '<td>' . $c['clubs'] . ' <span class="bk-pill ' . ($c['clubsOk'] ? 'bk-pill-ok' : 'bk-pill-ko') . '">'
            . bk_e(bk_t('TgMinClubs', $c['minClubs'])) . '</span> <span class="bk-pill ' . ($c['targetsOk'] ? 'bk-pill-ok' : 'bk-pill-ko') . '">'
            . bk_e(bk_t('TgMinTargets', array('n' => $c['remplies'], 'min' => $c['minTargets']))) . '</span></td>'
            . '<td>' . bk_e($c['nonPlaces'] ? bk_t('TgUnplaced', $c['nonPlaces']) : bk_t('TgComplete')) . '</td><td>'
            . '<span class="bk-pill ' . ($c['ok'] ? 'bk-pill-ok' : 'bk-pill-ko') . '">' . bk_e(bk_t($c['ok'] ? 'TgCompliant' : 'TgToFix')) . '</span>';
        if ($c['exces']) {
            $out .= '<ul class="bk-viol">';
            foreach ($c['exces'] as $e) {
                $out .= '<li>' . bk_e(bk_t('TgTooMany', array('target' => intval($e['cible']), 'n' => intval($e['n']),
                    'club' => $e['club'], 'max' => $c['max']))) . '</li>';
            }
            $out .= '</ul>';
        }
        if (!empty($c['seuls']) || !empty($c['paires']) || !empty($c['fauteuil']) || !empty($c['blasons'])) {
            $out .= '<ul class="bk-viol">';
            foreach ($c['seuls'] as $t) $out .= '<li>' . bk_e(bk_t('TgAlone', intval($t))) . '</li>';
            foreach ($c['paires'] as $pr) $out .= '<li>' . bk_e(bk_t('TgSameClubPair', array('target' => intval($pr['cible']), 'club' => $pr['club']))) . '</li>';
            foreach ($c['fauteuil'] as $t) $out .= '<li>' . bk_e(bk_t('TgWheelTarget', intval($t))) . '</li>';
            foreach ($c['blasons'] as $t) $out .= '<li>' . bk_e(bk_t('TgFacesClash', intval($t))) . '</li>';
            $out .= '</ul>';
        }
        if ($c['doublons']) {
            $out .= '<ul class="bk-viol">';
            foreach ($c['doublons'] as $lic => $n) $out .= '<li>' . bk_e(bk_t('TgTwice', array('lic' => $lic, 'n' => intval($n)))) . '</li>';
            $out .= '</ul>';
        }
        $out .= '</td></tr>';
    }
    $out .= '</table>';
}
$out .= '</div>';

if ($requests) {
    list($q, $h) = aut_adm_help(bk_e(bk_t('TgRequestsHint')));
    $out .= '<div class="bk-sec" id="bk-requests"><div class="bk-sec-head"><h2>' . bk_e(bk_t('TgRequestsTitle')) . $q . '</h2>'
        . '<label class="bk-req-filter"><input type="checkbox" id="bk-req-free"> ' . bk_e(bk_t('TgOnlyFree')) . '</label></div>' . $h
        . '<table class="bk-t">' . $th(array('TgRegAt', 'ColArcher', 'Licence', 'SsDeparture', 'SsTarget', 'TgWishPos', 'TgWishWith', 'TgRequest'));
    // Information only: a wish the placement could not meet is not an error.
    $mark = function ($ok) {
        return $ok
            ? ' <span class="bk-wish-ok" title="' . bk_e(bk_t('TgWishOk')) . '">✔</span>'
            : ' <span class="bk-wish-ko" title="' . bk_e(bk_t('TgWishKo')) . '">✘</span>';
    };
    $dash = '<span class="bk-empty-cell">—</span>';
    foreach ($requests as $d) {
        $ses = intval($d->QuSession);
        $tgt = intval($d->QuTarget);
        $when = DateTime::createFromFormat('Y-m-d H:i:s', (string) $d->BrCreated);
        // bytes: target letters are ASCII
        $letter = strtoupper(trim((string) $d->BrWantLetter));
        $pos = $letter === '' ? '' : bk_e($letter) . $mark($tgt > 0 && strtoupper((string) $d->QuLetter) === $letter);
        $with = '';
        $w = bk_clean_licence($d->BrWantWith ?? '');
        if ($w !== '') {
            $m = $mates[$w][$ses] ?? ($mates[$w] ? reset($mates[$w]) : null);
            $with = $m ? bk_e(trim($m->EnFirstName . ' ' . $m->EnName)) : bk_e($w);
            $with .= $mark($m && intval($m->EnId) !== intval($d->EnId) && intval($m->QuSession) === $ses
                && $tgt > 0 && intval($m->QuTarget) === $tgt);
        }
        $out .= '<tr' . (trim((string) $d->BrRequest) === '' ? ' data-nofree="1"' : '') . '><td style="white-space:nowrap">' . bk_e($when ? $when->format(bk_t('CpWhenFmt')) : (string) $d->BrCreated) . '</td>'
            . '<td>' . bk_e(trim($d->EnFirstName . ' ' . $d->EnName)) . '</td><td>' . bk_e($d->EnCode) . '</td>'
            . '<td>' . ($ses ? bk_e(bk_t('DepCap', $ses)) : '—') . '</td>'
            . '<td>' . ($tgt > 0 ? bk_e($tgt . $d->QuLetter) : $dash) . '</td>'
            . '<td style="white-space:nowrap">' . $pos . '</td>'
            . '<td>' . $with . '</td>'
            . '<td>' . nl2br(bk_e((string) $d->BrRequest)) . '</td></tr>';
    }
    $out .= '</table></div>'
        // Only the archers who wrote a free request: the others hidden (display only).
        // The box can come back checked after a reload: applied once at load too.
        . '<script>(function () { var c = document.getElementById(\'bk-req-free\'), f = function () {'
        . ' document.getElementById(\'bk-requests\').classList.toggle(\'bk-only-free\', c.checked); };'
        . ' c.addEventListener(\'change\', f); f(); })();</script>';
}

if ($voir && $plan) {
    $letters = array();
    foreach ($plan as $c) foreach (array_keys($c) as $l) $letters[$l] = true;
    ksort($letters);
    $letters = array_keys($letters);
    $out .= '<div class="bk-sec"><h2>' . bk_e(bk_t('TgPlanTitle', $voir)) . '</h2><table class="bk-t bk-plan"><tr><th>' . bk_e(bk_t('SsTarget')) . '</th>';
    foreach ($letters as $l) $out .= '<th>' . bk_e($l) . '</th>';
    $out .= '</tr>';
    foreach ($plan as $target => $byLetter) {
        $out .= '<tr><td><b>' . intval($target) . '</b></td>';
        foreach ($letters as $l) {
            $a = $byLetter[$l] ?? null;
            $out .= $a
                ? '<td>' . bk_e($a->EnFirstName . ' ' . $a->EnName) . '<br><span style="color:#7d8183">' . bk_e($a->CoCode) . ' · ' . bk_e($a->EnDivision . $a->EnClass) . '</span></td>'
                : '<td class="bk-empty-cell">—</td>';
        }
        $out .= '</tr>';
    }
    $out .= '</table></div>';
}
echo $out . '</div>' . aut_adm_close();
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
