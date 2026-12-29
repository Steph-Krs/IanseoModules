<?php
/**
 * admin/ajax-field.php — saves the field capabilities.
 *
 * Same guards as the page: open competition, right on the targets, anti-CSRF token. An AJAX
 * endpoint is no less exposed than a page.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');

CheckTourSession(true);
checkFullACL(AclParticipants, 'pTarget', AclReadWrite);

require_once dirname(__DIR__) . '/lib/schema.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/caps.php';
require_once dirname(__DIR__) . '/lib/field-events.php';
require_once dirname(__DIR__) . '/lib/archer.php';

bk_schema();

if (!bk_csrf_check()) JsonOut(array('error' => 1, 'msg' => bk_t('AdmBadToken')));

$TOUR = intval($_SESSION['TourId']);
$act  = (string) ($_POST['action'] ?? '');
$ses  = intval($_POST['session'] ?? 0);

// The departure must exist on THIS competition (never an arbitrary number).
$valid = false;
$capacity = array();
foreach (bk_comp_sessions($TOUR) as $s) {
    $o = intval($s->SesOrder);
    if ($o === $ses) $valid = true;
    $first = intval($s->SesFirstTarget) ?: 1;
    $capacity[$o] = array($first, $first + intval($s->SesTar4Session) - 1);
}
if (!$valid) JsonOut(array('error' => 1, 'msg' => bk_t('AdmUnknownDep')));

// 'set': one setting for a list of targets; 'batch': several such groups (JSON 'groups'), written
// together, so that the events of the departure are computed once for the whole change.
if ($act === 'set' || $act === 'batch') {
    $groups = array();
    if ($act === 'set') {
        $groups[] = array('t' => $_POST['targets'] ?? array(), 'f' => $_POST['f'] ?? array(),
            'min' => $_POST['min'] ?? 0, 'max' => $_POST['max'] ?? 0);
    } else {
        $groups = json_decode((string) ($_POST['groups'] ?? ''), true);
        if (!is_array($groups)) JsonOut(array('error' => 1, 'msg' => bk_t('FjSaveFail')));
    }

    // The faces must exist on the competition — never what the browser sends. Distances are
    // bounded integers (a range is not limited to the declared distances: a target may be set
    // beyond).
    $okF = array_keys(bk_caps_faces($TOUR));
    $borne = function ($v) { return max(0, min(500, intval($v))); };
    list($tmin, $tmax) = $capacity[$ses];
    $n = 0;
    foreach ($groups as $g) {
        if (!is_array($g)) continue;
        $f = array_values(array_intersect(array_map('intval', (array) ($g['f'] ?? array())), $okF));
        $dmin = $borne($g['min'] ?? 0);
        $dmax = $borne($g['max'] ?? 0);
        foreach (array_map('intval', (array) ($g['t'] ?? array())) as $t) {
            if ($t < $tmin || $t > $tmax) continue;
            bk_caps_set($TOUR, $ses, $t, $dmin, $dmax, $f);
            $n++;
        }
    }
    JsonOut(array('error' => 0, 'msg' => '', 'n' => $n, 'caps' => (object) bk_caps_get($TOUR, $ses),
        'events' => bk_field_events($TOUR, $ses)));
}

// The order and the wishes are kept on the competition's row of BookingCompetitions: that row counts as
// booking data of its own, after which a re-imported competition would no longer adopt its former
// registrations. The adoption therefore runs first (as on the payments page).
if (in_array($act, array('clear', 'copy', 'copyfrom', 'reverse', 'order', 'wish'), true)) {
    require_once dirname(__DIR__) . '/lib/adopt.php';
    bk_adopt_check($TOUR);
}

// Whole departure: order, direction, wishes, distances and faces. The page reloads when it is its own.
if ($act === 'clear') {
    bk_field_clear($TOUR, $ses);
    JsonOut(array('error' => 0, 'msg' => bk_t('FjDepCleared')));
}

if ($act === 'copy') {
    $to = intval($_POST['to'] ?? 0);
    if (!isset($capacity[$to]) || $to === $ses) {
        JsonOut(array('error' => 1, 'msg' => bk_t('AdmBadDestDep')));
    }
    bk_field_copy($TOUR, $ses, $to);
    JsonOut(array('error' => 0, 'msg' => bk_t('AdmCapsCopiedTo', $to)));
}

if ($act === 'copyfrom') {
    // Takes the settings of a SOURCE departure onto the CURRENT one ($ses).
    $from = intval($_POST['from'] ?? 0);
    if (!isset($capacity[$from]) || $from === $ses) {
        JsonOut(array('error' => 1, 'msg' => bk_t('AdmBadSrcDep')));
    }
    bk_field_copy($TOUR, $from, $ses);
    JsonOut(array('error' => 0, 'msg' => bk_t('AdmCapsCopiedFrom', $from)));
}

if ($act === 'reverse') {
    // This departure placed from its last target, or from target 1.
    bk_place_reverse_save($TOUR, $ses, !empty($_POST['on']));
    JsonOut(array('error' => 0, 'msg' => bk_t('FjOrderSaved')));
}

if ($act === 'wish') {
    // A wish the placement of this departure takes into account, or not.
    $wish = (string) ($_POST['wish'] ?? '');
    if (!in_array($wish, array('letter', 'with'), true)) JsonOut(array('error' => 1, 'msg' => bk_t('AdmUnknownAction')));
    bk_place_wish_save($TOUR, $ses, $wish, !empty($_POST['on']));
    JsonOut(array('error' => 0, 'msg' => bk_t('FjWishSaved')));
}

if ($act === 'order') {
    // Order of the criteria and of the bows of this departure. Only known criteria and
    // the divisions of the competition are kept (bk_place_order_save filters the rest).
    if (!empty($_POST['reset'])) {
        bk_place_order_save($TOUR, $ses, null, null);
        JsonOut(array('error' => 0, 'msg' => bk_t('FjOrderSaved')));
    }
    $crit = array();
    foreach ((array) ($_POST['crit'] ?? array()) as $c) {
        $p = explode(':', (string) $c, 2);
        $crit[] = array($p[0], intval($p[1] ?? 1));
    }
    $known = array_keys(bk_place_order($TOUR, null, $ses)['bows']);
    $bows = array_values(array_intersect(array_map('strval', (array) ($_POST['bows'] ?? array())), $known));
    bk_place_order_save($TOUR, $ses, $crit, $bows);
    JsonOut(array('error' => 0, 'msg' => bk_t('FjOrderSaved')));
}

JsonOut(array('error' => 1, 'msg' => bk_t('AdmUnknownAction')));
