<?php
/**
 * admin/targets.php — registration state, one page for everything the organiser follows (user's
 * request, 2026-12-21): target assignment (a summary and one tab per departure), check of the
 * rules, registrations with the waiting lists, places left per category.
 *
 * Markup produced in PHP. The actions go through AJAX (assets/targets.js): the answer carries
 * every block of the page, rendered by the same functions as the page itself — one rendering
 * path, nothing rebuilt in JavaScript. Without the script, every action is an ordinary form.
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
require_once dirname(__DIR__) . '/lib/waitlist.php';
require_once dirname(__DIR__) . '/lib/places.php';   // places left per category
require_once dirname(__DIR__) . '/lib/archer.php';
require_once dirname(__DIR__) . '/lib/ui.php';
// Payer trust index (AUTH core): badges and acceptances, shown in its alert and block modes only.
$trust = is_file(dirname(__DIR__, 2) . '/trust-lib.php');
if ($trust) require_once dirname(__DIR__, 2) . '/trust-lib.php';

bk_schema();

$TOUR = intval($_SESSION['TourId']);
$cfg  = bk_comp_config($TOUR);
$msg = ''; $err = '';
$ask = '';   // question to answer before a removal (bk_tp_unreg_ask)
// Validating, refusing or removing a registration changes the participants: their own right.
$canRegs = hasFullACL(AclParticipants, 'pEntries', AclReadWrite);
$AJAX = !empty($_POST['ajax']);
$PART = ($_GET['part'] ?? '') === 'places';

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
 * The frame's "?" (aut_adm_help) with an id of its own: the blocks are rendered again after each
 * action, and a counter would hand out the ids of the page a second time. $html: markup.
 */
function bk_tp_help($key, $html)
{
    $id = 'bk-tp-h-' . $key;
    return array(
        '<button type="button" class="sa-q" aria-expanded="false" aria-controls="' . $id . '" title="' . bk_e(aut_t('AdmHelpQ')) . '">?</button>',
        '<span class="sa-help" id="' . $id . '" hidden>' . $html . '</span>',
    );
}

/** A heading with its "?" (bk_tp_help). */
function bk_tp_title($tag, $title, $key, $help)
{
    $q = $h = '';
    if ($help !== '') list($q, $h) = bk_tp_help($key, $help);
    return '<' . $tag . '>' . bk_e($title) . $q . '</' . $tag . '>' . $h;
}

/**
 * One action: hidden fields, a button, an optional confirmation (data-confirm, read by the
 * script and by the inline fallback). data-tp: sent through AJAX by assets/targets.js.
 */
function bk_tp_form($fields, $label, $class, $confirm = '', $style = 'display:inline')
{
    $h = '<form method="post" data-tp style="' . $style . '"'
        . ($confirm !== '' ? ' data-confirm="' . bk_e($confirm) . '" onsubmit="return window.BK_TP_JS ? true : confirm(this.dataset.confirm)"' : '')
        . '>' . bk_csrf_field();
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . bk_e($k) . '" value="' . bk_e($v) . '">';
    return $h . '<button type="submit" class="' . $class . '">' . bk_e($label) . '</button></form> ';
}

/** Progress bar and "n / of". */
function bk_tp_gauge($n, $of)
{
    $pc = $of > 0 ? min(100, round($n * 100 / $of)) : 0;
    return '<span class="bk-gauge-w"><span class="bk-gauge' . ($of > 0 && $n >= $of ? ' bk-gauge-full' : '') . '"><i style="width:' . $pc . '%"></i></span>'
        . intval($n) . ' / ' . intval($of) . '</span>';
}

/**
 * Block "Final composition" of one departure: options (GET), preview before / after target by
 * target, Apply (POST, with the fingerprint of the preview). Empty when no departure is asked.
 */
function bk_compose_section($tourId, $cfg, $ses)
{
    if ($ses <= 0) return '';
    $read = bk_compose_read($tourId, $ses, $cfg);
    if ($read === null) return '';
    $mode = ($_GET['mode'] ?? 'free') === 'fixed' ? 'fixed' : 'free';
    $first = isset($_GET['first']) ? intval($_GET['first']) : $read['targets'][0];
    $out = '<div class="bk-sec" id="bk-compose">' . bk_tp_title('h2', bk_t('CpTitle', $ses), 'compose', bk_e(bk_t('CpHint')));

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
            . bk_tp_form(array('action' => 'compose_undo', 'session' => $ses), bk_t('CpUndo'), 'bk-btn', bk_t('CpUndoConfirm', $ses)) . '</p>';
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
        $label = bk_caps_label($caps, $faces);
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
            . ' data-confirm="' . bk_e($confirm) . '" onsubmit="return confirm(this.dataset.confirm)">'
            . bk_csrf_field()
            . '<input type="hidden" name="action" value="compose"><input type="hidden" name="session" value="' . intval($ses) . '">'
            . '<input type="hidden" name="mode" value="' . $mode . '"><input type="hidden" name="first" value="' . intval($first) . '">'
            . '<input type="hidden" name="hash" value="' . bk_e(bk_compose_hash($read, $mode, $first)) . '">'
            . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('CpApply')) . '</button></form>';
    }
    return $out . '</div>';
}

/**
 * Everything the blocks show, read once: departures, check of the rules, waiting rows and where
 * each could go now, old registrations waiting for validation, online registrations and the
 * archers their "same target as" wishes name. Also the flags of the menu (⚠️ / ⌛).
 */
function bk_tp_data($tourId, $cfg)
{
    $tourId = intval($tourId);
    $d = array('sessions' => bk_comp_sessions($tourId), 'rules' => array());
    foreach (bk_rules_check($tourId, $cfg) as $rc) $d['rules'][intval($rc['depart'])] = $rc;
    $d['waitSes'] = bk_attention_wait_sessions($tourId);
    $d['pending'] = bk_pending_registrations($tourId);
    $d['verif'] = bk_tp_verification($tourId);
    $wl = bk_waitlist_of_tournament($tourId);
    $d['waiting'] = $wl['waiting'];

    // Online registrations; a suspended one (licence or club) is shown by its waiting row. An entry
    // of the organiser taken over from a new import has a row too ('IMPORT'): shown with those below.
    $d['regs'] = $d['org'] = array();
    $mates = array();   // licence => [session => entry], to check the "same target as" wishes
    $rs = safe_r_sql("SELECT BrEnId, BrByRole, BrCreated, BrValidated, BrRequest, BrWantLetter, BrWantWith, BrEvOpts,
            DivAthlete, ClAthlete, EnIndFEvent, EnTeamFEvent, EnTeamMixEvent,
            EnId, EnFirstName, EnName, EnCode, EnDivision, EnClass, DivDescription, ClDescription, CoCode, CoName,
            QuSession, QuTarget, QuLetter
        FROM BookingRegistrations
        INNER JOIN Entries ON EnId = BrEnId AND EnTournament = $tourId
        /* 1:1 with Entries → INNER JOIN, never LEFT + IS NULL. */
        INNER JOIN Qualifications ON QuId = EnId
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        LEFT JOIN Countries ON CoId = EnCountry
        WHERE BrTournament = $tourId AND COALESCE(BrLicHold, 0) = 0
        ORDER BY QuSession, BrCreated, BrId");
    while ($r = safe_fetch($rs)) {
        if ($r->BrByRole !== 'IMPORT') $d['regs'][] = $r;
        elseif (intval($r->DivAthlete) && intval($r->ClAthlete)) $d['org'][] = $r;
    }
    // The archers the organiser entered in ianseo (division and class of athletes, as in ianseo's own
    // page of divisions and classes), with the wishes noted for them (lib/orgwishes.php).
    $rs = safe_r_sql("SELECT 0 AS BrEnId, 'IMPORT' AS BrByRole, '' AS BrCreated, 1 AS BrValidated, '' AS BrRequest, NULL AS BrEvOpts,
            EnIndFEvent, EnTeamFEvent, EnTeamMixEvent,
            EnId, EnFirstName, EnName, EnCode, EnDivision, EnClass, DivDescription, ClDescription, CoCode, CoName,
            QuSession, QuTarget, QuLetter
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        INNER JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision AND DivAthlete = 1
        INNER JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass AND ClAthlete = 1
        LEFT JOIN Countries ON CoId = EnCountry
        LEFT JOIN BookingRegistrations ON BrEnId = EnId
        WHERE EnTournament = $tourId AND BrId IS NULL");
    $wishes = null;
    while ($r = safe_fetch($rs)) {
        if ($wishes === null) $wishes = bk_org_wishes($tourId);
        $r->BrWantLetter = $wishes[intval($r->EnId)]['letter'] ?? '';
        $r->BrWantWith = $wishes[intval($r->EnId)]['with'] ?? '';
        $d['org'][] = $r;
    }
    foreach (array_merge($d['regs'], $d['org']) as $r) {
        $w = bk_clean_licence($r->BrWantWith ?? '');
        if ($w !== '') $mates[$w] = array();
    }
    foreach ($d['waiting'] as $w) {
        $l = bk_clean_licence($w->BwWantWith ?? '');
        if ($l !== '') $mates[$l] = array();
    }
    if ($mates) {
        $in = array();
        foreach (array_keys($mates) as $l) $in[] = StrSafe_DB($l);
        $rs = safe_r_sql("SELECT EnId, EnCode, EnFirstName, EnName, QuSession, QuTarget
            FROM Entries INNER JOIN Qualifications ON QuId = EnId
            WHERE EnTournament = $tourId AND EnCode IN (" . implode(',', $in) . ")");
        while ($r = safe_fetch($rs)) $mates[bk_clean_licence($r->EnCode)][intval($r->QuSession)] = $r;
    }
    $d['mates'] = $mates;
    // Events with a choice at the registration, by category; the switches are read only if there are any.
    $d['duels'] = bk_ev_duel_cats($tourId);
    $d['teams'] = bk_ev_team_kinds($tourId);
    $d['switches'] = $d['duels'] || $d['teams'] ? bk_ev_switches($tourId) : array();
    $d['flags'] = bk_comp_finished($tourId) ? 0 : bk_attention_flags($d['rules'], $d['waitSes'], count($d['pending']));
    return $d;
}

/**
 * Block 1, "Target assignment": a summary tab (placed, the organiser's placements, actions) and a
 * tab per departure (its plan, the same actions); reassign everything and the core's visual
 * target plan under every tab.
 */
function bk_tp_block_assign($tourId, $cfg, $d)
{
    global $CFG;
    $out = '<div class="bk-sec" id="bk-tp-assign">' . bk_tp_title('h2', bk_t('TpAssignTitle'), 'assign', $d['sessions'] ? bk_e(bk_t('TgReassignHint')) : '');
    if (!$d['sessions']) return $out . '<p class="bk-hint">' . bk_e(bk_t('TgNoSession')) . '</p></div>';

    $locked = bk_place_locked($cfg);
    $manual = bk_place_manual_counts($tourId);
    $actions = function ($o) {
        return bk_tp_form(array('action' => 'assign', 'session' => $o), bk_t('TgReassign'), 'bk-btn bk-btn-primary')
            . bk_tp_form(array('action' => 'clear', 'session' => $o), bk_t('TgClear'), 'bk-btn', bk_t('TgClearConfirm', $o))
            . '<a class="bk-btn" href="?compose=' . $o . '#bk-compose">' . bk_e(bk_t('CpButton')) . '</a>';
    };

    list($lq, $lh) = bk_tp_help('lock', bk_e(bk_t('TgLockHint')));
    $tabs = '<button type="button" class="bk-tab on" data-tp-tab="sum" role="tab" aria-selected="true">' . bk_e(bk_t('TpSummary')) . '</button>';
    $sum = '<table class="bk-t"><tr><th>' . bk_e(bk_t('SsDeparture')) . '</th><th>' . bk_e(bk_t('TgPlacedCol')) . '</th><th>'
        . bk_e(bk_t('TgLockCol')) . $lq . '</th><th>' . bk_e(bk_t('TgActions')) . '</th></tr>';
    $panes = '';
    foreach ($d['sessions'] as $s) {
        $o = intval($s->SesOrder);
        $c = $d['rules'][$o] ?? null;
        $registered = $c ? intval($c['archers']) : 0;
        $placed = $c ? $registered - intval($c['nonPlaces']) : 0;
        $label = $o . ($s->SesName ? ' — ' . $s->SesName : '');
        $sum .= '<tr><td>' . bk_e($label) . '</td><td>' . bk_tp_gauge($placed, $registered) . '</td>'
            . '<td><form method="post" data-tp style="margin:0">' . bk_csrf_field()
            . '<input type="hidden" name="action" value="lock"><input type="hidden" name="session" value="' . $o . '">'
            . '<label style="cursor:pointer"><input type="checkbox" name="on" value="1"' . (in_array($o, $locked, true) ? ' checked' : '')
            . ' onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"> '
            . bk_e(bk_t('TgLockLabel', intval($manual[$o] ?? 0))) . '</label></form></td><td>' . $actions($o) . '</td></tr>';

        $tabs .= '<button type="button" class="bk-tab" data-tp-tab="' . $o . '" role="tab" aria-selected="false">' . bk_e(bk_t('DepCap', $o)) . '</button>';
        // The plan of the departure: target → letter → archer.
        $plan = bk_session_plan($tourId, $o);
        $pane = '<p class="bk-tp-acts">' . $actions($o) . '<span class="bk-tp-placed">' . bk_e(bk_t('TgPlacedCol')) . ' '
            . bk_tp_gauge($placed, $registered) . '</span></p>';
        if (!$plan) {
            $pane .= '<p class="bk-hint">' . bk_e(bk_t('TpPlanEmpty')) . '</p>';
        } else {
            $letters = array();
            foreach ($plan as $t) foreach (array_keys($t) as $l) $letters[$l] = true;
            ksort($letters);
            $letters = array_keys($letters);
            $pane .= '<table class="bk-t bk-plan"><tr><th>' . bk_e(bk_t('SsTarget')) . '</th>';
            foreach ($letters as $l) $pane .= '<th>' . bk_e($l) . '</th>';
            $pane .= '</tr>';
            foreach ($plan as $target => $byLetter) {
                $pane .= '<tr><td><b>' . intval($target) . '</b></td>';
                foreach ($letters as $l) {
                    $a = $byLetter[$l] ?? null;
                    $pane .= $a
                        ? '<td>' . bk_e($a->EnFirstName . ' ' . $a->EnName) . '<br><span class="bk-tp-sub">' . bk_e($a->CoCode) . ' · '
                            . bk_e($a->EnDivision . $a->EnClass) . '</span></td>'
                        : '<td class="bk-empty-cell">—</td>';
                }
                $pane .= '</tr>';
            }
            $pane .= '</table>';
        }
        $panes .= '<div class="bk-tp-pane" data-tp-pane="' . $o . '" hidden>' . $pane . '</div>';
    }
    $sum .= '</table>' . $lh;

    $foot = '<p class="bk-tp-foot">' . bk_tp_form(array('action' => 'assign_all'), bk_t('TgReassignAll'), 'bk-btn bk-btn-primary', bk_t('TgReassignAllConfirm'));
    // The core's visual target plan (drag and drop), under its own name in every language. Same
    // conditions as its entry in the core's Participants menu (Modules/DragDropTarget/menu.php).
    if (is_file($CFG->DOCUMENT_PATH . 'Modules/DragDropTarget/Qualification/index.php') && empty($_SESSION['TourField3D'])) {
        $foot .= '<a class="bk-btn" href="' . bk_e($CFG->ROOT_DIR . 'Modules/DragDropTarget/Qualification/index.php') . '">'
            . bk_e(get_text('MenuLM_DragDropTarget')) . '</a>';
    }
    $foot .= '</p>';

    return $out . '<div class="bk-tabs" role="tablist">' . $tabs . '</div>'
        . '<div class="bk-tp-pane" data-tp-pane="sum">' . $sum . '</div>' . $panes . $foot . '</div>';
}

/** Page of ianseo's own check of the participants (French set of rules), under the root of the site. */
const BK_TP_VERIF = 'Modules/Sets/FR/Modules/Verification/Verification';

/**
 * What that page finds wrong, read through its own class, so that both always say the same:
 * [departure => [text key => rows]]. null when ianseo does not offer it for this competition (same
 * condition as its menu, Modules/Sets/FR/menu.php) or no longer has it.
 */
function bk_tp_verification($tourId)
{
    global $CFG;
    $file = $CFG->DOCUMENT_PATH . BK_TP_VERIF . '.class.php';
    if (($_SESSION['TourLocRule'] ?? '') !== 'FR' || intval($_SESSION['TourId'] ?? 0) !== intval($tourId) || !is_file($file)) return null;
    require_once $file;
    if (!class_exists('Verification')) return null;
    $check = new Verification();
    $out = array();
    foreach (array('getAnomalies' => '', 'getDoublons' => 'TgVerifTwice', 'getObligatoires' => 'TgVerifCat',
                   'getCibles' => 'TgVerifTarget', 'getCiblesDupliquees' => 'TgVerifShared') as $read => $key) {
        $rs = method_exists($check, $read) ? $check->$read() : false;
        while ($rs && ($r = safe_fetch($rs))) {
            // The event switch: off on the first shoot may be the archer's choice, on again on a next one is not.
            $k = $key !== '' ? $key : (intval($r->FinaleInd ?? 0) ? 'TgVerifYes' : 'TgVerifNo');
            $ses = intval($r->Depart ?? 0);
            $out[$ses][$k] = ($out[$ses][$k] ?? 0) + 1;
        }
    }
    return $out;
}

/** The warning of a departure, a link to that page; what it found is in the tooltip. */
function bk_tp_verif_link($found)
{
    global $CFG;
    if (!$found) return '';
    $lines = array(bk_t('TgVerif'));
    foreach ($found as $k => $n) $lines[] = '• ' . bk_t($k, $n);
    return ' <a class="bk-tp-verif" href="' . bk_e($CFG->ROOT_DIR . BK_TP_VERIF . '.php') . '" title="' . bk_e(implode("\n", $lines)) . '">⚠️ ' . array_sum($found) . '</a>';
}

/** Block 2, "Check of the rules": occupancy, clubs, targets, places per target, verdict. */
function bk_tp_block_rules($tourId, $cfg, $d)
{
    $out = '<div class="bk-sec" id="bk-tp-rules">' . bk_tp_title('h2', bk_t('TgRulesTitle'), 'rules', bk_t('TgRulesHint', array(
        'max' => intval($cfg->BcMaxPerClubPerTarget), 'clubs' => intval($cfg->BcMinClubsPerSession),
        'targets' => intval($cfg->BcMinTargetsPerSession ?? 6))) . ($d['verif'] === null ? '' : ' ' . bk_e(bk_t('TgVerifHint'))));
    if (!$d['sessions']) return $out . '<p class="bk-hint">' . bk_e(bk_t('TgNoSession')) . '</p></div>';
    $pill = function ($ok, $text) {
        return '<span class="bk-pill ' . ($ok ? 'bk-pill-ok' : 'bk-pill-ko') . '">' . bk_e($text) . '</span>';
    };
    $out .= '<table class="bk-t"><tr><th>' . bk_e(bk_t('SsDeparture')) . '</th><th>' . bk_e(bk_t('AcOccupancy')) . '</th><th>'
        . bk_e(bk_t('TgClubs')) . '</th><th>' . bk_e(bk_t('AcTargets')) . '</th><th>' . bk_e(bk_t('AcPerTarget')) . '</th><th>'
        . bk_e(bk_t('ColState')) . '</th></tr>';
    foreach ($d['sessions'] as $s) {
        $o = intval($s->SesOrder);
        $c = $d['rules'][$o] ?? null;
        $verif = bk_tp_verif_link($d['verif'][$o] ?? array());
        unset($d['verif'][$o]);
        $out .= '<tr><td>' . bk_e($o . ($s->SesName ? ' — ' . $s->SesName : '')) . '</td>'
            . '<td>' . bk_tp_gauge(intval($s->Pris), intval($s->Places)) . '</td>';
        if (!$c) {   // nobody on the departure yet
            $out .= '<td>—</td><td>— / ' . intval($s->SesTar4Session) . '</td><td>' . intval($s->SesAth4Target) . '</td><td><span class="bk-hint">'
                . bk_e(bk_t('TgNobody')) . '</span>' . $verif . '</td></tr>';
            continue;
        }
        $out .= '<td>' . intval($c['clubs']) . ' ' . $pill($c['clubsOk'], bk_t('TgMinClubs', intval($c['minClubs']))) . '</td>'
            . '<td>' . intval($c['remplies']) . ' / ' . intval($s->SesTar4Session) . ' ' . $pill($c['targetsOk'], bk_t('TgMinClubs', intval($c['minTargets']))) . '</td>'
            . '<td>' . intval($s->SesAth4Target) . '</td><td>' . $pill($c['ok'], bk_t($c['ok'] ? 'TgCompliant' : 'TgToFix')) . $verif;
        $li = '';
        if (!$c['clubsOk']) $li .= '<li>' . bk_e(bk_t('AcLessClubs', intval($c['minClubs']))) . '</li>';
        if (!$c['targetsOk']) $li .= '<li>' . bk_e(bk_t('TgMinTargets', array('n' => intval($c['remplies']), 'min' => intval($c['minTargets'])))) . '</li>';
        foreach ($c['exces'] as $e) {
            $li .= '<li>' . bk_e(bk_t('TgTooMany', array('target' => intval($e['cible']), 'n' => intval($e['n']), 'club' => $e['club'], 'max' => $c['max']))) . '</li>';
        }
        if (intval($c['nonPlaces']) > 0) $li .= '<li>' . bk_e(bk_t('TgUnplaced', intval($c['nonPlaces']))) . '</li>';
        foreach ($c['seuls'] as $t) $li .= '<li>' . bk_e(bk_t('TgAlone', intval($t))) . '</li>';
        foreach ($c['paires'] as $pr) $li .= '<li>' . bk_e(bk_t('TgSameClubPair', array('target' => intval($pr['cible']), 'club' => $pr['club']))) . '</li>';
        foreach ($c['fauteuil'] as $t) $li .= '<li>' . bk_e(bk_t('TgWheelTarget', intval($t))) . '</li>';
        foreach ($c['blasons'] as $t) $li .= '<li>' . bk_e(bk_t('TgFacesClash', intval($t))) . '</li>';
        foreach ($c['meme'] as $place => $who) $li .= '<li>' . bk_e(bk_t('TgSamePlace', array('place' => $place, 'who' => implode(', ', $who)))) . '</li>';
        foreach ($c['doublons'] as $lic => $n) $li .= '<li>' . bk_e(bk_t('TgTwice', array('lic' => $lic, 'n' => intval($n)))) . '</li>';
        $out .= $li !== '' ? '<ul class="bk-viol">' . $li . '</ul>' : '';
        foreach ($c['moities'] as $t) $out .= '<div class="bk-hint">' . bk_e(bk_t('TgHalfMixed', intval($t))) . '</div>';
        $out .= '</td></tr>';
    }
    $out .= '</table>';
    // What is left: participants on no departure of the table.
    $rest = array();
    foreach ($d['verif'] ?? array() as $found) foreach ($found as $k => $n) $rest[$k] = ($rest[$k] ?? 0) + $n;
    if ($rest) $out .= '<p class="bk-hint">' . bk_e(bk_t('TgVerifNoSes')) . bk_tp_verif_link($rest) . '</p>';
    return $out . '</div>';
}

/**
 * Who takes part in the duels and the team events, for the table of the registrations. Returns
 * null when the competition offers none of them, else a function (category 'DIV|CLS', choices of
 * the archer or null, switches of their entry or null while they wait) => cell, on two lines at
 * most: the individual duels, then the team events. With an entry number ($enId, an organiser's entry),
 * yes / no lists instead, one per line. What differs from the default (duels: yes,
 * team: no) stands out; a "no" nobody asked for (outside the championship's area) does not.
 */
function bk_tp_duels_cell($d)
{
    $kinds = $d['duels'] ? array('ind' => true) : array();
    foreach ($d['teams'] as $k) $kinds += $k;
    if (!$kinds) return null;
    return function ($cat, $opts, $sw, $enId = 0) use ($d, $kinds) {
        $say = function ($label, $yes, $strong, $kind) use ($kinds, $enId) {
            if ($enId) {
                $h = '<label class="bk-tp-ev">' . (count($kinds) > 1 ? bk_e($label) . ' ' : '') . '<select data-tp-org="' . $kind . '" data-enid="' . intval($enId) . '"'
                    . (count($kinds) > 1 ? '' : ' aria-label="' . bk_e(bk_t('TgDuels')) . '"') . '>';
                foreach (array(1 => 'TgDuelYes', 0 => 'TgDuelNo') as $v => $k) $h .= '<option value="' . $v . '"' . ($yes === (bool) $v ? ' selected' : '') . '>' . bk_e(bk_t($k)) . '</option>';
                return $h . '</select></label>';
            }
            return (count($kinds) > 1 ? bk_e($label) . ' : ' : '')
                . '<span class="' . ($strong ? ($yes ? 'bk-ev-in' : 'bk-ev-out') : 'bk-tp-sub') . '">' . bk_e(bk_t($yes ? 'TgDuelYes' : 'TgDuelNo')) . '</span>';
        };
        $o = intval($opts);
        $lines = array();
        if (!empty($d['duels'][$cat])) {
            $yes = $sw ? intval($sw->EnIndFEvent) === 1 : !($o & BK_EV_NOFINALS);
            $lines[] = $say(bk_t('TgDuelInd'), $yes, !$yes && ($opts === null || ($o & BK_EV_NOFINALS)), 'ind');
        }
        $team = array();
        foreach (array('team' => array('EvTagTeam', 'EnTeamFEvent', BK_EV_TEAM), 'mix' => array('MnMixed', 'EnTeamMixEvent', BK_EV_MIX)) as $k => $x) {
            if (empty($d['teams'][$cat][$k])) continue;
            $yes = $sw ? intval($sw->{$x[1]}) === 1 : ($o & $x[2]) !== 0;
            $team[] = $say(bk_t($x[0]), $yes, $yes, $k);
        }
        if ($team) $lines[] = implode($enId ? '' : ' · ', $team);
        return implode($enId ? '' : '<br>', $lines);
    };
}

/**
 * The two wishes of an organiser's entry, as lists to choose from: [position, "same target as"].
 * The second one comes with its present choice only; the script fills it when it is opened, from the
 * archers of the departure (bk_tp_mates): written in every row, they would weigh far more than the table.
 */
function bk_tp_wish_edit($enId, $ses, $rhythm, $club, $letter, $with, $withName, $use)
{
    $open = function ($field, $title, $more = '') use ($enId, $ses, $use) {
        return '<select data-tp-org="' . $field . '" data-enid="' . intval($enId) . '" data-ses="' . intval($ses) . '"' . $more . ' aria-label="' . bk_e(bk_t($title)) . '"'
            . ($use[$field] ? '' : ' class="bk-tp-sub" title="' . bk_e(bk_t('TgWishOff')) . '"') . '><option value="">—</option>';
    };
    $letters = bk_org_letters($rhythm);
    if ($letter !== '' && !in_array($letter, $letters, true)) $letters[] = $letter;
    $pos = $open('letter', 'TgWishPos');
    foreach ($letters as $l) $pos .= '<option' . ($l === $letter ? ' selected' : '') . '>' . bk_e($l) . '</option>';
    $mate = $open('with', 'TgWishWith', ' data-club="' . bk_e($club) . '"');
    if ($with !== '') $mate .= '<option value="' . bk_e($with) . '" selected>' . bk_e($withName) . '</option>';
    return array($pos . '</select>', $mate . '</select>');
}

/** Archers of each departure for the "same target as" lists: {departure: [[licence, name, club, EnId]…]}, by name. */
function bk_tp_mates($tourId)
{
    $out = array();
    $rs = safe_r_sql("SELECT EnId, EnCode, EnFirstName, EnName, CoCode, CoName, QuSession
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        LEFT JOIN Countries ON CoId = EnCountry
        WHERE EnTournament = " . intval($tourId) . " AND EnAthlete = 1 AND EnCode <> '' AND QuSession > 0
        ORDER BY EnFirstName, EnName, EnId");
    while ($r = safe_fetch($rs)) {
        $out[intval($r->QuSession)][] = array(bk_clean_licence($r->EnCode), trim($r->EnFirstName . ' ' . $r->EnName), (string) ($r->CoName ?: $r->CoCode), intval($r->EnId));
    }
    return $out;
}

/**
 * Block 3, "Registrations": the online registrations, the organiser's own entries (after them in
 * each departure, their wishes and events open to change) and the waiting rows (yellow), filtered by
 * the boxes above the table (assets/targets.js), with the organiser's actions: remove a
 * registration (the archer may register again), validate or refuse a waiting one when a place is
 * free — "waiting for a place" otherwise, nothing to do.
 * Every row is written on two lines (date / time, name / first name, bow / class, departure /
 * target): the columns stay narrow enough for one screen.
 */
function bk_tp_block_regs($tourId, $cfg, $d, $canRegs)
{
    $items = array();
    foreach ($d['regs'] as $r) {
        $items[] = array('ses' => intval($r->QuSession) ?: 999, 'at' => (string) $r->BrCreated,
            'kind' => intval($r->BrValidated) ? 'reg' : 'pend', 'r' => $r);
    }
    foreach ($d['waiting'] as $w) {
        $items[] = array('ses' => intval($w->BwSession) ?: 999, 'at' => (string) $w->BwCreated, 'kind' => 'wait', 'r' => $w);
    }
    // The organiser's entries have no date: after the others of their departure, by name.
    usort($d['org'], function ($a, $b) {
        return strcasecmp($a->EnFirstName . ' ' . $a->EnName, $b->EnFirstName . ' ' . $b->EnName) ?: intval($a->EnId) <=> intval($b->EnId);
    });
    foreach ($d['org'] as $i => $r) {
        $items[] = array('ses' => intval($r->QuSession) ?: 999, 'at' => sprintf('z%06d', $i), 'kind' => 'org', 'r' => $r);
    }
    usort($items, function ($a, $b) {
        return $a['ses'] <=> $b['ses'] ?: strcmp($a['at'], $b['at']);
    });
    $nWait = count($d['waiting']) + count($d['pending']);

    $out = '<div class="bk-sec" id="bk-tp-regs"><div class="bk-sec-head">' . bk_tp_title('h2', bk_t('TgRequestsTitle'), 'regs', bk_e(bk_t('TgRequestsHint')))
        . '<span class="bk-tp-filters">'
        . '<label><input type="checkbox" data-tp-filter="ok" checked> ' . bk_e(bk_t('TpShowValid')) . ' (' . (count($d['regs']) - count($d['pending']) + count($d['org'])) . ')</label>'
        . '<label><input type="checkbox" data-tp-filter="wait" checked> ' . bk_e(bk_t('TpShowWait')) . ' (' . $nWait . ')</label>'
        . '<label><input type="checkbox" data-tp-filter="free"> ' . bk_e(bk_t('TgOnlyFree')) . '</label></span></div>';
    if (!$items) return $out . '<p class="bk-hint">' . bk_e(bk_t('TgNobody')) . '</p></div>';

    // Information only: a wish the placement could not meet is not an error.
    $mark = function ($ok) {
        return $ok
            ? ' <span class="bk-wish-ok" title="' . bk_e(bk_t('TgWishOk')) . '">✔</span>'
            : ' <span class="bk-wish-ko" title="' . bk_e(bk_t('TgWishKo')) . '">✘</span>';
    };
    $dash = '<span class="bk-empty-cell">—</span>';
    $mates = $d['mates'];
    $two = function ($a, $b) {
        return implode('<br>', array_map('bk_e', array_filter(array(trim((string) $a), trim((string) $b)), 'strlen')));   // bytes: empty or not
    };
    // A wish the organiser does not take into account: neither met nor unmet, greyed.
    $off = '<span class="bk-tp-sub" title="' . bk_e(bk_t('TgWishOff')) . '">';
    $duels = bk_tp_duels_cell($d);
    // A bow registered online too: its duels and team events are the archer's choice.
    $online = array();
    foreach ($d['regs'] as $r) $online[$r->EnCode . '|' . $r->EnDivision] = true;
    // Someone who gave money is not removed on a plain confirmation: the server asks about it (bk_tp_unreg_ask).
    require_once dirname(__DIR__) . '/lib/payment.php';
    $money = $canRegs ? bk_accounts_money($tourId) : array();
    $rhythm = array();
    foreach ($d['sessions'] as $s) $rhythm[intval($s->SesOrder)] = intval($s->SesAth4Target);
    $whenFmt = explode(' ', bk_t('CpWhenFmt'));   // the date first, the time last
    $cols = array('TgRegAt', 'ColArcher', 'Licence', 'Club', 'SsCategory', 'TgPlace', 'TgWishPos', 'TgWishWith', 'TgDuels', 'TgRequest', 'TgActions');
    if (!$duels) $cols = array_diff($cols, array('TgDuels'));
    $out .= '<table class="bk-t bk-tp-regt"><tr>';
    foreach ($cols as $k) $out .= '<th>' . bk_e(bk_t($k)) . '</th>';
    $out .= '</tr>';
    foreach ($items as $it) {
        $r = $it['r'];
        $wait = $it['kind'] === 'wait';
        if ($wait) {
            $name = trim($r->LueFamilyName . ' ' . $r->LueName);
            $name2 = $two($r->LueFamilyName, $r->LueName);
            $lic = $r->BwLicence;
            $club = (string) $r->LueCoDescr;
            $cat = $two($r->DivDescription ?: $r->BwDivision, $r->ClDescription ?: $r->BwClass);
            $ev = $duels ? $duels($r->BwDivision . '|' . $r->BwClass, $r->BwEvOpts ?? 0, null) : '';
            $ses = intval($r->BwSession);
            $tgt = 0; $tl = '';
            $letterW = $r->BwWantLetter; $withW = $r->BwWantWith; $req = (string) $r->BwRequest;
            $selfId = 0;
        } else {
            $name = trim($r->EnFirstName . ' ' . $r->EnName);
            $name2 = $two($r->EnFirstName, $r->EnName);
            $lic = $r->EnCode;
            $club = $r->CoName ?: $r->CoCode;
            $cat = $two($r->DivDescription ?: $r->EnDivision, $r->ClDescription ?: $r->EnClass);
            $bow = $r->EnCode . '|' . $r->EnDivision;
            $ev = $duels ? $duels($r->EnDivision . '|' . $r->EnClass, $r->BrEvOpts, $d['switches'][$bow] ?? $r,
                $it['kind'] === 'org' && $canRegs && empty($online[$bow]) ? intval($r->EnId) : 0) : '';
            $ses = intval($r->QuSession);
            $tgt = intval($r->QuTarget); $tl = (string) $r->QuLetter;
            $letterW = $r->BrWantLetter; $withW = $r->BrWantWith; $req = (string) $r->BrRequest;
            $selfId = intval($r->EnId);
        }
        $use = bk_place_wishes($cfg, $ses);
        // bytes: target letters are ASCII
        $letter = strtoupper(trim((string) $letterW));
        $pos = $letter === '' ? '' : (!$use['letter'] ? $off . bk_e($letter) . '</span>'
            : bk_e($letter) . ($wait ? '' : $mark($tgt > 0 && strtoupper($tl) === $letter)));
        $with = '';
        $wl = bk_clean_licence($withW ?? '');
        if ($wl !== '') {
            $m = $mates[$wl][$ses] ?? (!empty($mates[$wl]) ? reset($mates[$wl]) : null);
            $with = $m ? $two($m->EnFirstName, $m->EnName) : bk_e($wl);
            $withName = $m ? trim($m->EnFirstName . ' ' . $m->EnName) : $wl;
            $withOk = '';
            if (!$use['with']) {
                $with = $off . $with . '</span>';
            } elseif (!$wait) {
                $withOk = $mark($m && intval($m->EnId) !== $selfId && intval($m->QuSession) === $ses && $tgt > 0 && intval($m->QuTarget) === $tgt);
                $with .= $withOk;
            }
        }
        if ($it['kind'] === 'org' && $canRegs && isset($rhythm[$ses])) {
            $edit = bk_tp_wish_edit($selfId, $ses, $rhythm[$ses], (string) $club, $letter, $wl, $wl === '' ? '' : $withName, $use);
            $pos = $edit[0] . ($letter === '' || !$use['letter'] ? '' : $mark($tgt > 0 && strtoupper($tl) === $letter));   // bytes: ASCII letter
            $with = $edit[1] . ($wl === '' ? '' : $withOk);
        }
        $when = DateTime::createFromFormat('Y-m-d H:i:s', $it['at']);

        $act = '';
        if ($canRegs) {
            $paid = !$wait && isset($money[bk_account_key($r->EnCode, $r->EnId)]);
            if ($it['kind'] === 'reg' || $it['kind'] === 'org') {
                $act = bk_tp_form(array('action' => 'unreg', 'enid' => intval($r->EnId)), bk_t('TpUnreg'), 'bk-btn',
                    $paid ? '' : bk_t($it['kind'] === 'org' ? 'TpUnregConfirmOrg' : 'TpUnregConfirm', $name));
            } elseif ($it['kind'] === 'pend') {
                $act = bk_tp_form(array('action' => 'validate', 'enid' => intval($r->EnId)), bk_t('TpValidate'), 'bk-btn bk-btn-ok')
                    . bk_tp_form(array('action' => 'pend_refuse', 'enid' => intval($r->EnId)), bk_t('TpRefuse'), 'bk-btn bk-btn-ko',
                        $paid ? '' : bk_t('TpRefuseConfirm', $name));
            } elseif ($wait) {
                $to = intval($d['waitSes'][intval($r->BwId)] ?? 0);
                if ($to > 0) {
                    $act = bk_tp_form(array('action' => 'wait_ok', 'w' => intval($r->BwId), 'session' => $to), bk_t('TpValidate'), 'bk-btn bk-btn-ok')
                        . (intval($r->BwReturn) ? '' : bk_tp_form(array('action' => 'wait_no', 'w' => intval($r->BwId)), bk_t('TpRefuse'), 'bk-btn bk-btn-ko', bk_t('TpRefuseConfirm', $name)));
                } else {
                    $act = '<span class="bk-hint">' . bk_e(bk_t('TpWaitNoPlace')) . '</span>';
                }
            }
        }
        $below = $wait && bk_waitlist_below_minimum($tourId, $cfg, $r);
        if ($it['kind'] === 'org') $date = '<span class="bk-tp-sub">' . bk_e(bk_t('TgByOrg')) . '</span>';
        else $date = $when ? bk_e($when->format($whenFmt[0])) . '<div class="bk-tp-r">' . bk_e($when->format(end($whenFmt))) . '</div>' : bk_e($it['at']);
        $out .= '<tr data-k="' . ($it['kind'] === 'reg' || $it['kind'] === 'org' ? 'ok' : 'wait') . '"' . ($wait || $it['kind'] === 'pend' ? ' class="bk-tp-wait"' : '')
            . (trim($req) === '' ? ' data-nofree="1"' : '') . '>'
            . '<td class="bk-nw">' . $date . '</td>'
            . '<td class="bk-nw">' . $name2 . '</td><td>' . bk_e($lic) . '</td><td>' . bk_e($club) . '</td>'
            . '<td class="bk-nw">' . $cat . ($below ? ' <span class="bk-pill bk-pill-warn">' . bk_e(bk_t('AcWaitBelowMin')) . '</span>' : '') . '</td>'
            . '<td class="bk-nw">' . bk_e($ses ? bk_t('DepCap', $ses) : bk_t('AcAnyDep')) . '<div class="bk-tp-r">' . ($tgt > 0 ? '<b>' . bk_e($tgt . $tl) . '</b>' : $dash) . '</div></td>'
            . '<td class="bk-nw">' . $pos . '</td><td class="bk-nw">' . $with . '</td>'
            . ($duels ? '<td class="bk-nw">' . $ev . '</td>' : '')
            . '<td>' . nl2br(bk_e($req)) . '</td><td class="bk-tp-act">' . ($act !== '' ? $act : $dash) . '</td></tr>';
    }
    $out .= '</table>';
    if ($canRegs && $d['org']) {
        // What the script needs to fill the lists and send a choice.
        $out .= '<form method="post" id="bk-tp-org" hidden data-mates="' . bk_e(json_encode(bk_tp_mates($tourId), JSON_UNESCAPED_UNICODE)) . '">'
            . bk_csrf_field() . '<input type="hidden" name="action" value="org_set"></form>';
    }
    if ($canRegs && count($d['pending']) > 1) {
        $out .= bk_tp_form(array('action' => 'validate_all'), bk_t('TgValidateAll', count($d['pending'])), 'bk-btn', bk_t('TgValidateAllConfirm'), 'display:block;margin:6px 0 0');
    }
    return $out . '</div>';
}

/**
 * Block 4, "Places left per category" (lib/places.php), folded by default: the grid of the
 * Restrictions, read only — a tab per departure, a grey 0 when the category has no room left,
 * the categories not allowed on the departure left out, and when it was computed.
 */
function bk_tp_block_places($tourId, $full = false)
{
    if (!$full) {
        // Folded by default, and costly (one placement simulation per category, again after every
        // change of a placement): the block is filled only when opened (targets.js, ?part=places).
        if (!bk_comp_sessions($tourId)) return '';
        list($q, $h) = bk_tp_help('places', bk_e(bk_t('AcPlacesHint')));
        return '<details class="bk-sec" id="bk-places" data-tp-lazy="1"><summary><h2>' . bk_e(bk_t('AcPlacesTitle')) . $q . '</h2></summary>' . $h
            . '<p class="bk-hint"><a href="?places=1#bk-places">' . bk_e(bk_t('TpPlacesShow')) . '</a></p></details>';
    }
    $p = bk_places_grid($tourId);
    if (!$p['sessions']) return '';
    $many = count($p['sessions']) > 1;
    $tabs = $panes = '';
    $first = true;
    foreach ($p['sessions'] as $o => $s) {
        $cols = array();
        foreach ($s['cells'] as $row) foreach (array_keys($row) as $c) $cols[$c] = true;
        $head = '<tr><th class="bk-cat-corner"></th>';
        foreach ($p['classes'] as $c => $cl) if (isset($cols[$c])) $head .= '<th title="' . bk_e($cl) . '">' . bk_e($c) . '</th>';
        $rows = '';
        foreach ($p['divs'] as $dv => $dl) {
            if (empty($s['cells'][$dv])) continue;
            $rows .= '<tr><th title="' . bk_e($dl) . '">' . bk_e($dv) . ' <small>' . bk_e($dl) . '</small></th>';
            foreach ($p['classes'] as $c => $cl) {
                if (!isset($cols[$c])) continue;
                if (!isset($s['cells'][$dv][$c])) { $rows .= '<td class="bk-cat-na"></td>'; continue; }
                $n = intval($s['cells'][$dv][$c]);
                $rows .= '<td class="bk-pl' . ($n ? '' : ' zero') . '" title="' . bk_e($dl . ' — ' . $cl) . '">' . $n . '</td>';
            }
            $rows .= '</tr>';
        }
        $label = bk_t('DepCap', $o) . ($s['name'] !== '' ? ' — ' . $s['name'] : '');
        if ($many) {
            $tabs .= '<button type="button" class="bk-tab' . ($first ? ' on' : '') . '" data-ses="' . $o . '" role="tab" aria-selected="'
                . ($first ? 'true' : 'false') . '">' . bk_e($label) . '</button>';
        }
        $panes .= '<div class="bk-cat-pane" data-ses="' . $o . '"' . ($first ? '' : ' hidden') . '>'
            . ($rows === '' ? '<p class="bk-hint">' . bk_e(bk_t('AcPlacesNone')) . '</p>'
                : '<div class="bk-cat-scroll"><table class="bk-cats bk-places"><thead>' . $head . '</tr></thead><tbody>' . $rows . '</tbody></table></div>')
            . '</div>';
        $first = false;
    }
    list($q, $h) = bk_tp_help('places', bk_e(bk_t('AcPlacesHint')));
    return '<details class="bk-sec" id="bk-places"' . (!empty($_GET['places']) ? ' open' : '') . '><summary><h2>' . bk_e(bk_t('AcPlacesTitle')) . $q . '</h2></summary>' . $h
        . ($many ? '<div class="bk-tabs bk-tp-sestabs" role="tablist">' . $tabs . '</div>' : '') . $panes
        . ($p['at'] !== '' ? '<p class="bk-pl-at">' . bk_e(bk_t('AcPlacesAt', bk_date_time($p['at']))) . '</p>' : '')
        . '</details>';
}

/** The blocks of the page, in their order: [element id => markup]. */
function bk_tp_blocks($tourId, $cfg, $d, $canRegs)
{
    return array(
        'bk-tp-assign' => bk_tp_block_assign($tourId, $cfg, $d),
        'bk-compose'   => bk_compose_section($tourId, $cfg, intval($_GET['compose'] ?? 0)),
        'bk-tp-rules'  => bk_tp_block_rules($tourId, $cfg, $d),
        'bk-tp-regs'   => bk_tp_block_regs($tourId, $cfg, $d, $canRegs),
        // Without the script, ?places=1 shows the block computed.
        'bk-places'    => bk_tp_block_places($tourId, empty($_POST['ajax']) && !empty($_GET['places'])),
    );
}

/**
 * Removing someone who paid: what the organiser is told, and asked, before anything is removed.
 * Money received by hand is theirs to give back. Money paid online can go back at once: they say
 * who bears what the payment provider never returns, them or the archer; the answer stays in the
 * payments journal. null when nothing was paid.
 */
function bk_tp_unreg_ask($tourId, $act, $enId, $q, $say = '')
{
    if ($q === null || $q['paid'] <= 0.005) return null;
    $f = function ($v) use ($tourId) { return bk_e(bk_eur($v, false, $tourId)); };
    $r = safe_fetch(safe_r_sql("SELECT EnFirstName, EnName FROM Entries WHERE EnId = " . intval($enId) . " AND EnTournament = " . intval($tourId)));
    $h = '<h2>' . bk_e(bk_t($act === 'unreg' ? 'TpAskTitle' : 'TpAskTitleRefuse', $r ? trim($r->EnFirstName . ' ' . $r->EnName) : '')) . '</h2>'
        . ($say !== '' ? '<div class="sa-msg sa-err">' . bk_e($say) . '</div>' : '') . bk_unreg_quote_html($tourId, $q)
        . '<form method="post" data-tp data-tp-ask>' . bk_csrf_field() . '<input type="hidden" name="action" value="' . bk_e($act) . '">'
        . '<input type="hidden" name="enid" value="' . intval($enId) . '"><input type="hidden" name="sure" value="' . bk_e(bk_tp_unreg_mark($q)) . '">';
    if ($q['auto'] > 0.005) {
        $lost = $q['lost'] > 0.005;
        $opt = array('archer' => bk_t($lost ? 'TpAskArcher' : 'TpAskNow', $f($q['total'])));
        if ($lost) $opt['organiser'] = bk_t('TpAskOrganiser', array('back' => $f($q['total'] + $q['lost']), 'lost' => $f($q['lost'])));
        $opt['later'] = bk_t('TpAskLater');
        $h .= '<fieldset><legend>' . ($lost ? bk_t('TpAskWho', $f($q['lost'])) : bk_e(bk_t('TpAskCard'))) . '</legend>';
        foreach ($opt as $k => $label) $h .= '<label><input type="radio" name="bear" value="' . $k . '" required> <span>' . $label . '</span></label>';
        $h .= '<p class="bk-hint">' . bk_e(bk_t($lost ? 'TpAskKeep' : 'TpAskKeepCard')) . '</p></fieldset>';
    }
    return $h . '<p class="bk-tp-ask-go"><button type="submit" class="bk-btn bk-btn-ko">' . bk_e(bk_t($act === 'unreg' ? 'TpUnreg' : 'TpAskRefuse')) . '</button> '
        . '<a class="bk-btn" data-tp-close href="' . bk_e(strtok((string) $_SERVER['REQUEST_URI'], '?')) . '">' . bk_e(bk_t('TpAskCancel')) . '</a></p></form>';
}

/** The amounts said in that question: sent back with the answer, which stands for these amounts only. */
function bk_tp_unreg_mark($q)
{
    return implode('|', array_map(function ($k) use ($q) { return number_format($q[$k], 2, '.', ''); }, array('paid', 'total', 'lost', 'hand')));
}

/**
 * Removes a registration, or refuses one that waits: at once when nothing was paid, else once the
 * question of bk_tp_unreg_ask() is answered. Returns [message, error, question].
 */
function bk_tp_unreg($tourId, $act, $post)
{
    $enId = intval($post['enid'] ?? 0);
    $r = safe_fetch(safe_r_sql("SELECT EnCode FROM Entries WHERE EnId = $enId AND EnTournament = $tourId"));
    $account = $r ? bk_account_key($r->EnCode, $enId) : '';
    $q = $r ? bk_cancel_quote($tourId, $account, $enId) : null;
    $bear = (string) ($post['bear'] ?? '');
    $ask = null;
    if (!isset($post['sure'])) $ask = bk_tp_unreg_ask($tourId, $act, $enId, $q);
    elseif ($q && (string) $post['sure'] !== bk_tp_unreg_mark($q)) $ask = bk_tp_unreg_ask($tourId, $act, $enId, $q, bk_t('CancelChanged'));
    elseif ($q && $q['auto'] > 0.005 && !in_array($bear, array('archer', 'organiser', 'later'), true)) $ask = bk_tp_unreg_ask($tourId, $act, $enId, $q, bk_t('TpAskMissing'));
    if ($ask !== null) return array('', '', $ask);

    $own = $act === 'unreg' && bk_org_entry($tourId, $enId);
    $r = bk_reg_org_unregister($tourId, $enId);
    if (empty($r['ok'])) return array('', (string) $r['msg'], '');
    // Left for later: all of it is said, also what an unpaid purchase hides in the balance.
    $money = array('auto' => 0.0, 'hand' => max($r['over'], $q ? $q['back'] : 0.0));
    if ($money['hand'] > 0.005) bk_attention_money($tourId, true);
    if ($bear === 'archer' || $bear === 'organiser') {
        // The payment provider answers here: this browser's other pages are not held meanwhile.
        $by = (string) ($_SESSION['AUTH_User'] ?? bk_t('DuOrganiser'));
        session_write_close();
        $money = bk_give_back($tourId, $account, $by, $bear);
        @session_start();
    }
    return array(trim(bk_t($own ? 'TpUnregDoneOrg' : ($act === 'unreg' ? 'TpUnregDone' : 'TpRefused')) . ' ' . bk_give_back_org_text($tourId, $money)), '', '');
}

/** One action of the page (form or AJAX). Returns [message, error, question to ask first (markup)]. */
function bk_tp_action($tourId, &$cfg, $post, $canRegs)
{
    $act = (string) ($post['action'] ?? '');
    $ses = intval($post['session'] ?? 0);
    if ($act === 'lock') {
        // A setting, nothing moves: the next re-planning reads it. The adoption check first — the
        // row this may create would stop the adoption after a re-import.
        require_once dirname(__DIR__) . '/lib/adopt.php';
        bk_adopt_check($tourId);
        bk_place_lock_save($tourId, $ses, !empty($post['on']));
        bk_rcache(null);
        $cfg = bk_comp_config($tourId);
        return array(bk_t(!empty($post['on']) ? 'TgLockOn' : 'TgLockOff', $ses), '');
    }
    if (IsBlocked(BIT_BLOCK_PARTICIPANT)) return array('', bk_t('TgLocked'));
    $regActs = array('validate', 'validate_all', 'pend_refuse', 'unreg', 'wait_ok', 'wait_no', 'org_set');
    if (in_array($act, $regActs, true) && !$canRegs) return array('', bk_t('TpNoRight'));

    switch ($act) {
        case 'assign':
            // "Reassign" = plan every archer of the departure again (online registrations and entries
            // made in ianseo alike), except the organiser's own placements on a locked departure.
            return array(bk_assign_msg(bk_t('TgDepPrefix', $ses), bk_replan_session($tourId, $ses, $cfg, true)), '');
        case 'assign_all':
            return array(bk_assign_msg('', bk_replan_all($tourId, $cfg, true)), '');
        case 'compose':
            $r = bk_compose_apply($tourId, $ses, $cfg, $post['mode'] ?? '', intval($post['first'] ?? 0), $post['hash'] ?? '');
            if (!empty($r['changed'])) return array('', bk_t('CpChanged'));
            return array(bk_t('CpDone', array('dep' => $ses, 'n' => $r['places'])) . ($r['unplaced'] ? ' ' . bk_t('CpUnplaced', $r['unplaced']) : ''), '');
        case 'compose_undo':
            $r = bk_compose_undo($tourId, $ses, $cfg);
            if ($r === null) return array('', bk_t('CpUndoNone'));
            return array(bk_t('CpUndone', array('dep' => $ses, 'n' => $r['restored'], 'm' => $r['placed'])), '');
        case 'clear':
            return array(bk_t('TgFreed', array('dep' => $ses, 'n' => bk_clear_session($tourId, $ses))), '');
        case 'validate':
            if (bk_validate_registration($tourId, intval($post['enid'] ?? 0), $cfg)) return array(bk_t('TgValidated'), '');
            return array('', bk_t('TgNotPending'));
        case 'validate_all':
            return array(bk_t('TgValidatedN', bk_validate_all($tourId, $cfg)), '');
        case 'pend_refuse':
        case 'unreg':
            return bk_tp_unreg($tourId, $act, $post);
        case 'org_set':
            // A wish, or the duels and team events, of an organiser's entry.
            // The adoption check first: after a new import, the wish belongs in the row it gives the entry.
            require_once dirname(__DIR__) . '/lib/adopt.php';
            bk_adopt_check($tourId);
            $field = (string) ($post['field'] ?? '');
            $enId = intval($post['enid'] ?? 0);
            if (!in_array($field, array('letter', 'with'), true)) {
                $bad = bk_org_event_save($tourId, $enId, $field, !empty($post['value']));
                return $bad === '' ? array(bk_t('TpEvSaved'), '') : array('', $bad);
            }
            if (!bk_org_wish_save($tourId, $enId, $field, (string) ($post['value'] ?? ''))) return array('', bk_t('TpWishBad'));
            $r = safe_fetch(safe_r_sql("SELECT QuSession FROM Qualifications WHERE QuId = $enId"));
            return array(bk_t(bk_place_wishes($cfg, intval($r->QuSession ?? 0))[$field] ? 'TpWishSaved' : 'TpWishSavedOff'), '');
        case 'wait_ok':
            $r = bk_wait_validate($tourId, intval($post['w'] ?? 0), $ses);
            return !empty($r['ok']) ? array(bk_t('TpValidatedWait'), '') : array('', (string) $r['msg']);
        case 'wait_no':
            $r = bk_wait_refuse($tourId, intval($post['w'] ?? 0));
            return !empty($r['ok']) ? array(bk_t('TpRefused'), '') : array('', (string) $r['msg']);
    }
    return array('', '');
}

if ($PART) {
    // The places left by category, asked by the page when the block is opened: reads only.
    JsonOut(array('error' => 0, 'msg' => '', 'blocks' => array('bk-places' => bk_tp_block_places($TOUR, true))));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif ($trust && in_array($_POST['action'] ?? '', array('trust_accept', 'trust_unaccept'), true)) {
        $r = aut_trust_org_post($TOUR, (string) ($_SESSION['AUTH_User'] ?? 'local'));
        $msg = $r['msg'];
        $err = $r['err'];
    } else {
        $done = bk_tp_action($TOUR, $cfg, $_POST, $canRegs);
        list($msg, $err) = $done;
        $ask = (string) ($done[2] ?? '');
    }
}

// Nothing done yet: the question alone, the page stays as it is.
if ($AJAX && $ask !== '') JsonOut(array('error' => 0, 'msg' => '', 'ask' => $ask));

// Places freed in ianseo's own screens go to the waiting list as soon as the organiser looks here.
if (!$AJAX) bk_waitlist_process($TOUR);
$cfg = bk_comp_config($TOUR);
$data = bk_tp_data($TOUR, $cfg);
// Every write of the request is done: the flags of the menu are those just read (the passing
// computation planned by the writes is not needed any more).
bk_attention_save($TOUR, $data['flags']);
bk_attention_dirty($TOUR, false);

if ($AJAX) {
    JsonOut(array('error' => $err !== '' ? 1 : 0, 'msg' => $err !== '' ? $err : $msg,
        'blocks' => bk_tp_blocks($TOUR, $cfg, $data, $canRegs), 'nav' => aut_adm_state_label($data['flags'])));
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
#bkadm table.bk-t th, #bkadm table.bk-t td { border:1px solid #d2d4d6; padding:3px 8px; text-align:left; vertical-align:middle; }
#bkadm table.bk-t th { background:#f0f4ff; color:#01367c; }
#bkadm .bk-btn { display:inline-block; padding:4px 10px; border:1px solid #d2d4d6; border-radius:5px; text-decoration:none;
    background:#f7f7f7; color:#20263d; font-family:inherit; font-size:13px; cursor:pointer; margin:1px 0; }
#bkadm .bk-btn:hover { background:#f0f4ff; }
#bkadm .bk-btn-primary { background:#0254a8; border-color:#0254a8; color:#fff; font-weight:600; }
#bkadm .bk-btn-primary:hover { background:#01367c; }
#bkadm .bk-btn-ok { background:#d2f4cd; border-color:#75ae77; color:#035c07; }
#bkadm .bk-btn-ko { background:#ffd6db; border-color:#bb7575; color:#a80000; }
#bkadm .bk-btn[disabled] { opacity:.5; cursor:wait; }
#bkadm .bk-pill { display:inline-block; padding:1px 8px; border-radius:5px; font-size:12px; }
#bkadm .bk-pill-ok { background:#d2f4cd; border:1px solid #75ae77; color:#04ac0b; }
#bkadm .bk-pill-ko { background:#ffd6db; border:1px solid #bb7575; color:#a80000; }
#bkadm .bk-tp-verif { white-space:nowrap; text-decoration:none; font-weight:700; color:#cb8137; margin-left:4px; }
#bkadm .bk-tp-verif:hover { text-decoration:underline; }
#bkadm .bk-pill-warn { background:#fdf0e6; border:1px solid #cb8137; color:#cb8137; }
#bkadm .bk-hint { font-size:12px; color:#7d8183; margin:6px 0 0; }
#bkadm td .bk-hint { margin:0; }
#bkadm .bk-plan td { font-size:12px; }
#bkadm .bk-empty-cell { color:#c9ccce; }
#bkadm .bk-tp-sub { color:#7d8183; }
#bkadm .bk-viol { margin:4px 0 0; padding-left:18px; font-size:12px; color:#a80000; }
#bkadm .bk-wish-ok { color:#04ac0b; font-weight:700; }
#bkadm .bk-wish-ko { color:#cb8137; font-weight:700; }
#bkadm .bk-sec-head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
#bkadm .bk-gauge { display:inline-block; width:110px; height:9px; background:#e9ecef;
    border-radius:5px; overflow:hidden; vertical-align:middle; margin-right:7px; }
#bkadm .bk-gauge-w { white-space:nowrap; }
#bkadm .bk-gauge i { display:block; height:100%; background:#0254a8; }
#bkadm .bk-gauge-full i { background:#04ac0b; }
/* Tabs: the summary and one per departure (block 1), one per departure (places left). */
#bkadm .bk-tabs { display:flex; flex-wrap:wrap; gap:2px; margin:8px 0 8px; border-bottom:2px solid #0254a8; }
#bkadm .bk-tab { padding:5px 12px; border:1px solid #d2d4d6; border-bottom:0; border-radius:6px 6px 0 0; background:#f7f7f7;
    color:#20263d; font:inherit; font-size:13px; cursor:pointer; }
#bkadm .bk-tab:hover { background:#f0f4ff; }
#bkadm .bk-tab.on { background:#0254a8; border-color:#0254a8; color:#fff; font-weight:600; }
#bkadm .bk-tp-acts { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin:0 0 8px; }
#bkadm .bk-tp-placed { margin-left:auto; font-size:13px; }
#bkadm .bk-tp-foot { display:flex; flex-wrap:wrap; gap:6px; margin:8px 0 0; }
/* Registrations: the waiting ones in yellow, the filters above the table. */
#bkadm .bk-tp-filters { display:flex; flex-wrap:wrap; gap:14px; font-size:13px; }
#bkadm .bk-tp-filters label { cursor:pointer; }
#bkadm tr.bk-tp-wait td { background:#fff6cc; }
#bkadm td.bk-tp-act { white-space:nowrap; }
#bkadm table.bk-tp-regt { line-height:1.3; }
#bkadm table.bk-tp-regt th, #bkadm table.bk-tp-regt td { padding:3px 6px; }
#bkadm .bk-tp-regt td:nth-child(4) { min-width:130px; }
#bkadm .bk-tp-regt td.bk-nw { white-space:nowrap; }
#bkadm .bk-tp-r { text-align:right; }
#bkadm .bk-tp-regt select { font:inherit; font-size:12px; max-width:150px; padding:1px 2px; }
#bkadm .bk-tp-regt select[data-tp-org="letter"] { width:44px; }
#bkadm .bk-tp-ev { display:flex; justify-content:space-between; align-items:center; gap:6px; }
/* Validate above refuse: one waiting row must not widen the column of every other. */
#bkadm .bk-tp-regt td.bk-tp-act .bk-btn { display:block; width:100%; padding:2px 8px; }
#bkadm .bk-ev-out { color:#cb8137; font-weight:700; }
#bkadm .bk-ev-in { font-weight:700; }
#bkadm #bk-tp-regs.bk-hide-ok tr[data-k="ok"], #bkadm #bk-tp-regs.bk-hide-wait tr[data-k="wait"],
#bkadm #bk-tp-regs.bk-only-free tr[data-nofree] { display:none; }
/* Places left per category: folded, the grid of the Restrictions, read only. */
#bkadm details.bk-sec > summary { cursor:pointer; list-style-position:inside; }
#bkadm details.bk-sec > summary h2 { display:inline; }
#bkadm details.bk-sec[open] > summary { margin-bottom:6px; }
#bkadm .bk-cat-scroll { overflow-x:auto; }
#bkadm .bk-cats { border-collapse:separate; border-spacing:2px; font-size:11px; }
#bkadm .bk-cats th { font-weight:600; color:#01367c; white-space:nowrap; text-align:center; }
#bkadm .bk-cats tbody th small { display:block; font-weight:400; color:#5b6470; }
#bkadm .bk-cat-na { background:transparent; }
#bkadm .bk-pl { min-width:40px; padding:4px 6px; text-align:center; border-radius:4px; border:1px solid #c9daf0;
    background:#eaf1fb; color:#01367c; font-size:13px; font-weight:700; }
#bkadm .bk-pl.zero { background:#eceeef; border-color:#d2d4d6; color:#7d8183; font-weight:400; }
/* Question before the removal of someone who paid: a dialog, or a block at the top without the script. */
#bkadm .bk-tp-ask { background:#fff; border:2px solid #a80000; border-radius:10px; padding:12px 16px; max-width:620px; color:#20263d; font-size:13px; }
#bkadm dialog.bk-tp-ask { margin:auto; }
#bkadm dialog.bk-tp-ask::backdrop { background:rgba(0, 0, 0, .45); }
#bkadm div.bk-tp-ask { margin:0 0 12px; }
#bkadm .bk-tp-ask h2 { margin:0 0 8px; font-size:15px; color:#a80000; }
#bkadm .bk-tp-ask ul { margin:0 0 10px; padding-left:18px; }
#bkadm .bk-tp-ask li { margin:3px 0; }
#bkadm .bk-tp-ask fieldset { border:1px solid #d2d4d6; border-radius:8px; padding:6px 12px 8px; margin:0 0 10px; }
#bkadm .bk-tp-ask legend { font-weight:600; padding:0 4px; }
#bkadm .bk-tp-ask fieldset label { display:flex; gap:6px; align-items:flex-start; margin:6px 0; cursor:pointer; }
#bkadm .bk-tp-ask-go { margin:0; text-align:right; }
#bkadm .bk-pl-at { margin:6px 0 0; color:#5b6470; font-size:12px; }
</style>
<?php
$out = aut_adm_open('booking/admin/targets.php', bk_t('MnuTargets')) . '<div id="bkadm">'
    . '<div id="bk-tp-msg">' . ($msg ? '<div class="sa-msg sa-ok" data-sa-toast>' . bk_e($msg) . '</div>' : '')
    . ($err ? '<div class="sa-msg sa-err">' . bk_e($err) . '</div>' : '') . '</div>';
if ($ask !== '') $out .= '<div class="bk-tp-ask">' . $ask . '</div>';
if ($trust) {
    if (in_array(aut_trust_mode(), array('alert', 'block'), true) && $data['pending']) {   // one query for the whole list
        $subjects = array();
        foreach ($data['pending'] as $p) $subjects[] = aut_trust_subject($p->EnCode);
        aut_trust_preload($subjects);
    }
    $out .= aut_trust_org_html($TOUR, bk_csrf_field());
}
$out .= implode('', bk_tp_blocks($TOUR, $cfg, $data, $canRegs));
echo $out . '</div>' . aut_adm_close();

$jsT = array('tour' => $TOUR, 'failed' => bk_t('TpAjaxFailed'), 'base' => bk_t('MnuTargets'));
echo '<script>var BK_TP = ' . json_encode($jsT, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>';
echo '<script src="' . $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/assets/targets.js?v=' . bk_e(bk_version()) . '"></script>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
