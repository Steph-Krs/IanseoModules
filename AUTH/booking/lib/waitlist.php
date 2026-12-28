<?php
/**
 * lib/waitlist.php — waiting list for full departures.
 *
 * An archer whose profile (weapon, category, target face) no longer fits a departure
 * joins the list through the NORMAL registration form: a full departure stays selectable,
 * and the form then queues instead of registering (register-comp.php), keeping every
 * choice made there — wishes and payment choice included. When a place frees for that
 * profile, the FIRST compatible archer of the list is registered automatically through
 * bk_register(): every rule of a normal registration applies (manual validation,
 * category, finished competition…). The archer is told on the site (home banner, "My
 * registrations"), never by e-mail; if they no longer want the place they cancel it like
 * any registration, which frees it for the next one.
 *
 * Fairness: a freed place goes to the list before anyone else — every direct registration
 * (archer, clubmate, club manager) serves the list first, under the competition's lock
 * (bk_register, bk_reg_modify, bk_reg_lock), and register-comp.php also does it before computing
 * the places it offers. A place freed while the list is being read goes to the first who can take
 * it: the list is read again from the top (bk_waitlist_pass), and a direct registration lets it be
 * served again before writing (bk_waitlist_moved). A participant removed or moved in ianseo's own screens serves it at the end of that
 * request (aut_waitlist_watch, AUTH lib.php).
 *
 * Places are looked for after an online cancellation, on the registration page, on the
 * archer's home page (lists they are on), on the organiser's page, after a removal in ianseo's
 * screens, and every 10 minutes by cron/waitlist.php (targets added in ianseo, anything else).
 *
 * Per departure (user's rules of 2026-12-21, lib/sessionrules.php, bk_waitlist_auto): the list
 * is always offered. While the departure takes registrations, a freed place goes to the list in
 * order of arrival. Once it has closed, the list is validated automatically until the change
 * limit of the departure when "automatic validation after the registration" is ticked
 * (BdAutoAfter, the default); otherwise the organiser validates by hand. A departure with
 * "waiting list for every registration" (BdWaitAll) puts every registration on the list and
 * never validates on its own: the organiser decides each one (bk_wait_validate / bk_wait_refuse,
 * the registration state page).
 */

if (defined('BK_WAITLIST_LOADED')) return;
define('BK_WAITLIST_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/registration.php';
require_once __DIR__ . '/targets.php';
require_once __DIR__ . '/payment.php';   // bk_payment_declare

/** Readings of the list in a row, while places keep moving under it. */
if (!defined('BK_WAIT_TURNS')) define('BK_WAIT_TURNS', 5);

/** Is the waiting list offered? Always, once the registration is published (rule of 2026-12-21). */
function bk_waitlist_on($cfg)
{
    return !empty($cfg->BcOpen);
}

/**
 * SQL condition: rows of this archer — about their licence, or put on the list by them
 * for a clubmate. An author id of 0 matches nothing: it is "no author", not an archer.
 */
function bk_waitlist_who_sql($archerId, $licence, $alias = '')
{
    $a = $alias !== '' ? $alias . '.' : '';
    return '(' . $a . 'BwLicence = ' . StrSafe_DB(bk_clean_licence($licence))
        . (intval($archerId) > 0 ? ' OR ' . $a . 'BwArcher = ' . intval($archerId) : '') . ')';
}

/**
 * Is this departure full for the profile? $session: a row of bk_comp_sessions(); $profileLeft:
 * places left for the profile (bk_profile_remaining, null = no constraint known).
 */
function bk_waitlist_full($session, $profileLeft)
{
    return intval($session->Places) - intval($session->Pris) <= 0 || ($profileLeft !== null && intval($profileLeft) < 1);
}

/** Declares the payment choice kept with a waiting row ("method|when"), once registered. */
function bk_waitlist_declare_payment($tourId, $w)
{
    $pc = explode('|', (string) $w->BwPayChoice, 2);
    if (count($pc) === 2) bk_payment_declare($tourId, $w->BwLicence, $pc[0], $pc[1]);
}

/** SQL expression: current local time of the competition (lib/clock.php). */
function bk_waitlist_now_sql($tourId)
{
    return bk_local_now_sql('(SELECT ToTimeZone FROM Tournament WHERE ToId = ' . intval($tourId) . ')');
}

/**
 * Joins the list. $session 0 = any departure. Same rules as a registration except that
 * the departure is full ($by as for bk_register; $wishes: letter, with, request, and pay
 * = the payment choice "method|when" of the form). ['ok' => bool, 'msg' => …].
 */
function bk_waitlist_join($tourId, $cfg, $lue, $division, $class, $face, $session, $by, $wishes)
{
    $tourId = intval($tourId);
    $session = intval($session);
    $lic = bk_clean_licence($lue->LueCode);
    if (!bk_waitlist_on($cfg)) {
        return array('ok' => false, 'msg' => bk_t('WlNone'));
    }
    $orders = array();
    foreach (bk_comp_sessions($tourId) as $s) {
        if (!$session || intval($s->SesOrder) === $session) $orders[] = intval($s->SesOrder);
    }
    if (!$orders) return array('ok' => false, 'msg' => bk_t('WlNoDep'));
    $err = '';
    foreach ($orders as $o) {
        $err = bk_reg_blocked($tourId, $cfg, $lic, $lue->LueCountry, $division, $class, $o, $lue, true);
        if ($err === '') break;
    }
    if ($err !== '') return array('ok' => false, 'msg' => $err);

    // No face chosen: that of the category. Left at 0, the row would ask for a whole target and
    // never be served.
    if (intval($face) <= 0) $face = bk_reg_default_face($tourId, $division, $class);

    $dup = safe_fetch(safe_r_sql("SELECT BwId FROM BookingWaitlist
        WHERE BwTournament = $tourId AND BwStatus = 0
          AND BwLicence = " . StrSafe_DB($lic) . " AND BwDivision = " . StrSafe_DB($division)));
    if ($dup) {
        return array('ok' => false, 'msg' => bk_t('WlAlready'));
    }
    safe_w_sql("INSERT INTO BookingWaitlist SET
        BwTournament = $tourId,
        BwLicence = "    . StrSafe_DB($lic) . ",
        BwArcher = "     . intval($by['archer'] ?? 0) . ",
        BwByRole = "     . StrSafe_DB($by['role'] ?? 'SELF') . ",
        BwBy = "         . StrSafe_DB(mb_substr((string) ($by['who'] ?? ''), 0, 64)) . ",
        BwDivision = "   . StrSafe_DB($division) . ",
        BwClass = "      . StrSafe_DB($class) . ",
        BwFace = "       . intval($face) . ",
        BwSession = $session,
        BwWantLetter = " . StrSafe_DB(bk_wish_letter($wishes['letter'] ?? '')) . ",
        BwWantWith = "   . StrSafe_DB(bk_clean_licence($wishes['with'] ?? '')) . ",
        BwRequest = "    . StrSafe_DB(mb_substr(trim((string) ($wishes['request'] ?? '')), 0, 2000)) . ",
        BwPayChoice = "  . StrSafe_DB(preg_match('/^[A-Za-z0-9_]{1,20}\|(before|onsite)$/', (string) ($wishes['pay'] ?? ''))
                                ? (string) $wishes['pay'] : '') . ",
        BwEvOpts = "     . (isset($wishes['events']) && $wishes['events'] !== null ? intval($wishes['events']) : 'NULL') . ",
        BwCreated = "    . bk_waitlist_now_sql($tourId));
    bk_attention_dirty($tourId);   // all waiting with places left: the organiser decides
    return array('ok' => true, 'msg' => '');
}

/** Events chosen with a waiting row (lib/events.php), or null when it predates the choice. */
function bk_waitlist_evopts($w)
{
    return (isset($w->BwEvOpts) && $w->BwEvOpts !== null) ? intval($w->BwEvOpts) : null;
}

/**
 * Closes a row that can no longer succeed; the archer sees why in "My registrations". The key of
 * the reason is kept, not its text: whoever serves the list does not read the archer's language.
 */
function bk_waitlist_close($id, $tourId, $key)
{
    safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 2, BwSeen = 0, BwNote = " . StrSafe_DB('@' . $key)
        . ", BwDone = " . bk_waitlist_now_sql($tourId) . " WHERE BwId = " . intval($id));
    bk_attention_dirty($tourId);
}

/** Why a row was closed, for the archer (rows closed by an earlier version hold the text itself). */
function bk_waitlist_note($w)
{
    $n = (string) $w->BwNote;
    return strncmp($n, '@', 1) === 0 ? bk_t(mb_substr($n, 1)) : $n; // bytes: an ASCII mark
}

/**
 * Registrations still waiting for the organiser's validation on a departure, for one
 * profile. Not placed yet, so the target-face capacity does not count them: without
 * this, a competition in manual validation would register the whole list at once.
 */
function bk_waitlist_pending($tourId, $session, $division, $class, $face)
{
    $r = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM BookingRegistrations
        WHERE BrTournament = " . intval($tourId) . " AND BrValidated = 0 AND BrSession = " . intval($session) . "
          AND BrDivision = " . StrSafe_DB($division) . " AND BrClass = " . StrSafe_DB($class) . "
          AND BrFace = " . intval($face)));
    return $r ? intval($r->n) : 0;
}

/**
 * Registers the first compatible archers of the list for every place freed. Returns the
 * number of archers registered. Cheap when nobody waits (one indexed query); under the
 * competition's registration lock (bk_reg_lock): no registration slips in meanwhile.
 */
function bk_waitlist_process($tourId)
{
    $done = bk_waitlist_process_run($tourId);
    // The organiser's flags (menu ⚠️ / ⌛): again after a registration, and on a passing look
    // once they are older than BK_ATT_TTL — what changed in ianseo's own screens, a cancellation.
    if ($done > 0 || bk_attention_old(bk_comp_config($tourId))) bk_attention_dirty($tourId);
    return $done;
}

/** bk_waitlist_process() without the organiser's flags. */
function bk_waitlist_process_run($tourId)
{
    $tourId = intval($tourId);
    bk_waitlist_saw($tourId, null);
    $rs = safe_r_sql("SELECT BwId FROM BookingWaitlist WHERE BwTournament = $tourId AND BwStatus = 0 LIMIT 1", false, true);
    if (!$rs || !safe_fetch($rs)) return 0;
    $cfg = bk_comp_config($tourId);
    if (empty($cfg->BcOpen) || bk_comp_finished($tourId)) return 0;
    // Departures whose list is served now: requests ($auto), registrations coming back after
    // their licence ($autoRet, lib/licences.php — they are registrations, not requests, so a
    // departure where everything waits for the organiser still takes them back).
    $auto = $autoRet = array();
    foreach (bk_session_states($tourId, $cfg) as $o => $st) {
        if (bk_waitlist_auto($tourId, $st)) $auto[$o] = true;
        if (bk_waitlist_auto($tourId, $st, true)) $autoRet[$o] = true;
    }
    if (!$autoRet) return 0;

    if (!bk_reg_lock($tourId)) return 0;   // a request held it for 15 s: the next look will do

    $done = 0;
    try {
        // Read again from the top when the places moved under it — a few times at most.
        for ($turn = 1; !bk_waitlist_pass($tourId, $cfg, $auto, $autoRet, $turn < BK_WAIT_TURNS, $done); $turn++);
    } finally {
        bk_reg_unlock($tourId);
    }
    return $done;
}

/** Places left on each departure, read now: departure => places. */
function bk_wait_state($tourId)
{
    $out = array();
    foreach (bk_comp_sessions_read($tourId) as $s) $out[intval($s->SesOrder)] = intval($s->Places) - intval($s->Pris);
    return $out;
}

/** What the last reading of the list by this request left behind (bk_wait_state); null: nobody waits. */
function bk_waitlist_saw($tourId, $state = false)
{
    static $saw = array();
    $tourId = intval($tourId);
    if ($state !== false) $saw[$tourId] = $state;
    return $saw[$tourId] ?? null;
}

/**
 * Has a place moved since the list was last read by this request? A cancellation does not wait for
 * the competition's lock, nor do ianseo's own screens: a direct registration that finds a place
 * asks this just before writing, and lets the list be served first when it is a new one.
 */
function bk_waitlist_moved($tourId)
{
    $saw = bk_waitlist_saw($tourId);
    return $saw !== null && $saw !== bk_wait_state($tourId);
}

/**
 * One reading of the list, in its order: registers those for whom there is a place, all judged on
 * one state of the places ($left). False when a place moved meanwhile while somebody had been
 * passed over: it may be for them, so the list is read again from the top before anyone further
 * down is served. $strict off: goes on regardless (last reading).
 */
function bk_waitlist_pass($tourId, $cfg, $auto, $autoRet, $strict, &$done)
{
    $rows = array();
    // Order of the list: date of the request — a registration coming back after its licence
    // carries the date of the original registration, so it comes before later requests.
    $q = safe_r_sql("SELECT * FROM BookingWaitlist WHERE BwTournament = $tourId AND BwStatus = 0"
        . (!$auto ? " AND BwReturn = 1" : '') . " ORDER BY BwCreated, BwId");
    while ($r = safe_fetch($q)) $rows[] = $r;
    $rows = bk_waitlist_minima_first($tourId, $cfg, $rows);
    $left = bk_wait_state($tourId);
    $rem = array();     // places left per departure and profile, for this reading
    $passed = false;    // somebody before is still waiting
    $moved = function () use ($tourId, $strict, &$left, &$passed) {
        return $strict && $passed && bk_wait_state($tourId) !== $left;
    };
    foreach ($rows as $w) {
        $o = intval($w->BwReturn)
            ? bk_waitlist_serve_return($tourId, $cfg, $w, $autoRet, $left, $rem, $moved)
            : bk_waitlist_serve($tourId, $cfg, $w, $auto, $left, $rem, $moved);
        if ($o === false) return false;
        if ($o > 0) {
            $left[$o]--;
            $rem = array();   // the capacity of every profile may have moved
            $done++;
        } else {
            $passed = true;
        }
    }
    bk_waitlist_saw($tourId, $left);
    return true;
}

/**
 * One request of the list: the departure it is registered on, 0 when it still waits (or is closed,
 * its category or its departure being gone), false when the places moved ($moved).
 */
function bk_waitlist_serve($tourId, $cfg, $w, $auto, $left, &$rem, $moved)
{
    $lue = bk_lookup_licence($w->BwLicence);
    if (!$lue) return 0;   // not in today's federal file: next time
    if (!array_key_exists($w->BwClass, bk_reg_classes($tourId, $lue->LueCtrlCode, $lue->LueSex, $w->BwDivision))) {
        bk_waitlist_close($w->BwId, $tourId, 'WlCatGone');
        return 0;
    }
    $taken = array();
    foreach (bk_reg_existing($tourId, $w->BwLicence) as $e) $taken[intval($e->QuSession)] = intval($e->EnId);
    if (intval($w->BwSession) && isset($taken[intval($w->BwSession)])) {
        // Already on the departure asked for: served, and stopped before the row said so — and
        // before the archer was given a target.
        safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 1, BwSeen = 0, BwEnId = " . $taken[intval($w->BwSession)]
            . ", BwDone = " . bk_waitlist_now_sql($tourId) . " WHERE BwId = " . intval($w->BwId));
        bk_replan_session($tourId, intval($w->BwSession), $cfg);
        return 0;
    }
    if ($taken && !empty($cfg->BcSingleReg)) {
        bk_waitlist_close($w->BwId, $tourId, 'WlSingleOnly');
        return 0;
    }
    $cands = array();
    foreach (intval($w->BwSession) ? array(intval($w->BwSession)) : array_keys($left) as $o) {
        if (!isset($taken[$o]) && isset($left[$o])) $cands[] = $o;
    }
    if (!$cands) {
        bk_waitlist_close($w->BwId, $tourId, 'WlAlreadyDep');
        return 0;
    }
    if (intval($w->BwFace) <= 0) {
        // Put on the list without a face by an earlier version (bk_waitlist_join).
        $w->BwFace = bk_reg_default_face($tourId, $w->BwDivision, $w->BwClass);
        if ($w->BwFace) safe_w_sql("UPDATE BookingWaitlist SET BwFace = $w->BwFace WHERE BwId = " . intval($w->BwId));
    }
    foreach ($cands as $o) {
        if (!isset($auto[$o]) || $left[$o] < 1) continue;   // closed, validated by the organiser, or full
        $k = $o . '|' . $w->BwDivision . '|' . $w->BwClass . '|' . intval($w->BwFace);
        if (!array_key_exists($k, $rem)) {
            $n = bk_with_tournament($tourId, function () use ($tourId, $o, $w) {
                return bk_profile_remaining($tourId, $o, $w->BwDivision, $w->BwClass, intval($w->BwFace));
            });
            $rem[$k] = ($n === null) ? null
                : intval($n) - bk_waitlist_pending($tourId, $o, $w->BwDivision, $w->BwClass, $w->BwFace);
        }
        if ($rem[$k] !== null && $rem[$k] < 1) continue;
        if (bk_reg_blocked($tourId, $cfg, $w->BwLicence, $lue->LueCountry, $w->BwDivision, $w->BwClass, $o, $lue, false, 0, true) !== '') continue;
        if ($moved()) return false;

        $res = bk_register($tourId, $lue, $w->BwDivision, $w->BwClass, $o, (string) $w->BwRequest,
            array('role' => $w->BwByRole, 'who' => $w->BwBy, 'archer' => intval($w->BwArcher)),
            array('face' => intval($w->BwFace), 'letter' => $w->BwWantLetter, 'with' => $w->BwWantWith, 'events' => bk_waitlist_evopts($w), 'from_wait' => true));
        if (empty($res['ok'])) continue;

        safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 1, BwSeen = 0, BwEnId = " . intval($res['enid'])
            . ", BwSession = $o, BwDone = " . bk_waitlist_now_sql($tourId) . " WHERE BwId = " . intval($w->BwId));
        bk_log('WAIT_PROMOTE', $w->BwLicence);
        bk_waitlist_declare_payment($tourId, $w);
        if (!empty($res['validated'])) bk_replan_session($tourId, $o, $cfg);
        return $o;
    }
    return 0;
}

/**
 * Minima on the waiting list (lib/minima.php, "wait" mode): the archers who reach the minimum
 * of their category come first, each group in the order of the list. Below the minimum, a row is
 * only served from the date the places open to everyone (bk_reg_blocked keeps it waiting before).
 * Registrations coming back after their licence keep their place: they are not requests.
 */
function bk_waitlist_minima_first($tourId, $cfg, $rows)
{
    if (!$rows || trim((string) ($cfg->BcRankRules ?? '')) === '') return $rows;
    require_once __DIR__ . '/minima.php';
    if (!bk_mn_wait_mode($cfg)) return $rows;
    $ok = $low = array();
    foreach ($rows as $w) {
        if (intval($w->BwReturn)) { $ok[] = $w; continue; }
        $c = bk_mn_check($tourId, $cfg, $w->BwLicence, $w->BwDivision, $w->BwClass);
        if ($c === null || $c['ok']) $ok[] = $w; else $low[] = $w;
    }
    return array_merge($ok, $low);
}

/**
 * Organiser's view: is this waiting archer below the minimum of their category? (badge)
 * null when the competition has no minimum or the row is not a request.
 */
function bk_waitlist_below_minimum($tourId, $cfg, $w)
{
    if (intval($w->BwReturn) || trim((string) ($cfg->BcRankRules ?? '')) === '') return null;
    require_once __DIR__ . '/minima.php';
    $c = bk_mn_check($tourId, $cfg, $w->BwLicence, $w->BwDivision, $w->BwClass);
    return $c === null ? null : !$c['ok'];
}

/**
 * A suspended registration whose licence is back (BwReturn, lib/licences.php): back into its
 * departure when it has room for its profile. Same answers as bk_waitlist_serve.
 */
function bk_waitlist_serve_return($tourId, $cfg, $w, $autoRet, $left, &$rem, $moved)
{
    require_once __DIR__ . '/licences.php';
    $enId = intval($w->BwEnId);
    $o = intval($w->BwSession);
    if ($o > 0 && !isset($autoRet[$o])) return 0;
    $reg = safe_fetch(safe_r_sql("SELECT BrLicHold, BrValidated, BrHoldReason FROM BookingRegistrations
        INNER JOIN Entries ON EnId = BrEnId AND EnTournament = " . intval($tourId) . " WHERE BrEnId = $enId"));
    if (!$reg || $reg->BrLicHold === null) {
        // Registration cancelled, or already back by another way: nothing left to serve.
        safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 2, BwSeen = 1 WHERE BwId = " . intval($w->BwId));
        return 0;
    }
    if (($left[$o] ?? 0) < 1) return 0;
    if ((string) $reg->BrHoldReason === 'club') {
        // Suspended for its new club: back only within the number of archers of a club per target.
        require_once __DIR__ . '/clubmoves.php';
        if ($moved()) return false;
        if (!bk_club_serve_return($tourId, $cfg, $w)) return 0;
        safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 1, BwSeen = 0, BwDone = " . bk_waitlist_now_sql($tourId)
            . " WHERE BwId = " . intval($w->BwId));
        bk_log('CLUB_RESTORE', $w->BwLicence);
        return $o;
    }
    $k = $o . '|' . $w->BwDivision . '|' . $w->BwClass . '|' . intval($w->BwFace);
    if (!array_key_exists($k, $rem)) {
        $n = bk_with_tournament($tourId, function () use ($tourId, $o, $w) {
            return bk_profile_remaining($tourId, $o, $w->BwDivision, $w->BwClass, intval($w->BwFace));
        });
        $rem[$k] = ($n === null) ? null : intval($n);
    }
    if ($rem[$k] !== null && $rem[$k] < 1) return 0;
    if ($moved()) return false;
    bk_licence_restore($tourId, $enId, $o);
    safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 1, BwSeen = 0, BwDone = " . bk_waitlist_now_sql($tourId)
        . " WHERE BwId = " . intval($w->BwId));
    bk_log('LIC_RESTORE', $w->BwLicence);
    if (intval($reg->BrValidated)) bk_replan_session($tourId, $o, $cfg);
    return $o;
}

/** Every competition with somebody waiting (cron/waitlist.php). Returns archers registered. */
function bk_waitlist_sweep()
{
    $t = safe_fetch(safe_r_sql("SELECT 1 AS x FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingWaitlist'", false, true));
    if (!$t) return 0;
    $done = 0;
    $rs = safe_r_sql("SELECT DISTINCT BwTournament FROM BookingWaitlist WHERE BwStatus = 0");
    $tours = array();
    while ($r = safe_fetch($rs)) $tours[] = intval($r->BwTournament);
    foreach ($tours as $t) $done += bk_waitlist_process($t);
    return $done;
}

/**
 * Lists of the competitions this archer waits on, at most once every 2 minutes per
 * competition and per browser (home page: frequent, and the archer is the one waiting).
 */
function bk_waitlist_process_for($archerId, $licence)
{
    $rs = safe_r_sql("SELECT DISTINCT BwTournament FROM BookingWaitlist WHERE BwStatus = 0
        AND " . bk_waitlist_who_sql($archerId, $licence), false, true);
    while ($rs && ($r = safe_fetch($rs))) {
        $t = intval($r->BwTournament);
        if (time() - intval($_SESSION['BK_WaitCheck'][$t] ?? 0) < 120) continue;
        $_SESSION['BK_WaitCheck'][$t] = time();
        bk_waitlist_process($t);
    }
}

/** Position of a waiting row among the rows of the same profile that come before it. */
function bk_waitlist_position($w)
{
    $s = intval($w->BwSession);
    $r = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM BookingWaitlist
        WHERE BwTournament = " . intval($w->BwTournament) . " AND BwStatus = 0
          AND (BwCreated < " . StrSafe_DB($w->BwCreated) . " OR (BwCreated = " . StrSafe_DB($w->BwCreated) . " AND BwId < " . intval($w->BwId) . "))
          AND BwDivision = " . StrSafe_DB($w->BwDivision) . " AND BwClass = " . StrSafe_DB($w->BwClass) . "
          AND BwFace = " . intval($w->BwFace) . ($s ? " AND (BwSession = 0 OR BwSession = $s)" : '')));
    return ($r ? intval($r->n) : 0) + 1;
}

/** SELECT part shared by the archer and organiser views (competition, weapon, category). */
function bk_waitlist_select_sql()
{
    return "SELECT BookingWaitlist.*, ToName, ToWhere, ToWhenFrom, ToWhenTo,
            DivDescription, ClDescription, LueFamilyName, LueName, LueCoDescr
        FROM BookingWaitlist
        INNER JOIN Tournament ON ToId = BwTournament
        LEFT JOIN Divisions ON DivTournament = BwTournament AND DivId = BwDivision" . bk_coll() . "
        LEFT JOIN Classes ON ClTournament = BwTournament AND ClId = BwClass" . bk_coll() . "
        LEFT JOIN LookUpEntries ON LueCode = BwLicence" . bk_coll();
}

/**
 * Rows to show an archer: what they (or a clubmate for them) wait for, and what happened
 * since their last look (registered, or closed). Competitions not over yet.
 */
function bk_waitlist_for_archer($archerId, $licence)
{
    $out = array();
    $rs = safe_r_sql(bk_waitlist_select_sql() . "
        WHERE " . bk_waitlist_who_sql($archerId, $licence) . "
          AND (BwStatus = 0 OR BwSeen = 0)
          AND ToWhenTo >= " . bk_local_today_sql('ToTimeZone') . "
        ORDER BY ToWhenFrom, BwCreated, BwId", false, true);
    while ($rs && ($r = safe_fetch($rs))) $out[] = $r;
    return $out;
}

/** The archer has seen what happened to their waiting rows. */
function bk_waitlist_mark_seen($archerId, $licence)
{
    safe_w_sql("UPDATE BookingWaitlist SET BwSeen = 1 WHERE BwStatus IN (1, 2) AND BwSeen = 0
        AND " . bk_waitlist_who_sql($archerId, $licence));
}

/** Leaves the list: only the archer concerned, or the one who put them on it. */
function bk_waitlist_leave($id, $archerId, $licence)
{
    $t = safe_fetch(safe_r_sql("SELECT BwTournament FROM BookingWaitlist WHERE BwId = " . intval($id)));
    safe_w_sql("DELETE FROM BookingWaitlist WHERE BwId = " . intval($id) . " AND BwStatus = 0
        AND " . bk_waitlist_who_sql($archerId, $licence));
    $ok = safe_w_affected_rows() > 0;
    if ($ok && $t) bk_attention_dirty($t->BwTournament);
    return $ok;
}

/** Organiser view: waiting rows in order, then the latest registered or closed ones. */
function bk_waitlist_of_tournament($tourId)
{
    $tourId = intval($tourId);
    $out = array('waiting' => array(), 'done' => array());
    $rs = safe_r_sql(bk_waitlist_select_sql() . " WHERE BwTournament = $tourId AND BwStatus = 0 ORDER BY BwCreated, BwId", false, true);
    while ($rs && ($r = safe_fetch($rs))) $out['waiting'][] = $r;
    $rs = safe_r_sql(bk_waitlist_select_sql() . " WHERE BwTournament = $tourId AND BwStatus IN (1, 2)
        ORDER BY BwDone DESC, BwId DESC LIMIT 20", false, true);
    while ($rs && ($r = safe_fetch($rs))) $out['done'][] = $r;
    return $out;
}

/** Organiser: removes a waiting archer from the list. */
function bk_waitlist_remove($tourId, $id)
{
    safe_w_sql("DELETE FROM BookingWaitlist WHERE BwId = " . intval($id) . " AND BwTournament = " . intval($tourId) . " AND BwStatus = 0");
    bk_attention_dirty($tourId);
}

/**
 * Organiser: registers a waiting archer now, on the departure chosen, even if it is full
 * (their decision, as when they add a participant in ianseo). ['ok', 'msg'].
 */
function bk_waitlist_register_now($tourId, $id, $session)
{
    $tourId = intval($tourId);
    $w = safe_fetch(safe_r_sql("SELECT * FROM BookingWaitlist WHERE BwId = " . intval($id) . "
        AND BwTournament = $tourId AND BwStatus = 0"));
    if (!$w) return array('ok' => false, 'msg' => bk_t('WlNotOnList'));
    // A suspended registration coming back after its licence: it IS a registration, put back
    // into the departure chosen (even full: the organiser's decision).
    if (intval($w->BwReturn)) {
        require_once __DIR__ . '/licences.php';
        $session = intval($session);
        if (bk_reg_session_left($tourId, $session) < 0) return array('ok' => false, 'msg' => bk_t('WlNoDep'));
        $reg = safe_fetch(safe_r_sql("SELECT BrValidated FROM BookingRegistrations WHERE BrEnId = " . intval($w->BwEnId)));
        if (!$reg) return array('ok' => false, 'msg' => bk_t('WlNotOnList'));
        bk_licence_restore($tourId, $w->BwEnId, $session);
        safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 1, BwSeen = 0, BwSession = $session, BwDone = "
            . bk_waitlist_now_sql($tourId) . " WHERE BwId = " . intval($w->BwId));
        if (intval($reg->BrValidated)) bk_replan_session($tourId, $session, bk_comp_config($tourId));
        return array('ok' => true, 'msg' => '');
    }
    $lue = bk_lookup_licence($w->BwLicence);
    if (!$lue) return array('ok' => false, 'msg' => bk_t('WlUnknownLic'));
    $session = intval($session);
    $cfg = bk_comp_config($tourId);
    // The organiser may register outside the registration window, the geographic restriction
    // and the categories closed online, as in ianseo's own screens: only the rules about the
    // archer and the departure stand (bk_register refuses a finished competition by itself).
    if (bk_reg_session_left($tourId, $session) < 0) {
        return array('ok' => false, 'msg' => bk_t('WlNoDep'));
    }
    if (!array_key_exists($w->BwClass, bk_reg_classes($tourId, $lue->LueCtrlCode, $lue->LueSex, $w->BwDivision, true))) {
        return array('ok' => false, 'msg' => bk_t('WlCatGone'));
    }
    foreach (bk_reg_existing($tourId, $w->BwLicence) as $e) {
        if (intval($e->QuSession) === $session) return array('ok' => false, 'msg' => bk_t('WlAlreadyDep'));
    }
    $res = bk_register($tourId, $lue, $w->BwDivision, $w->BwClass, $session, (string) $w->BwRequest,
        array('role' => $w->BwByRole, 'who' => $w->BwBy, 'archer' => intval($w->BwArcher)),
        array('face' => intval($w->BwFace), 'letter' => $w->BwWantLetter, 'with' => $w->BwWantWith, 'events' => bk_waitlist_evopts($w), 'skip_capacity' => true,
              'from_wait' => true));
    if (empty($res['ok'])) return array('ok' => false, 'msg' => $res['msg'] ?? bk_t('RegFailed'));
    safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 1, BwSeen = 0, BwEnId = " . intval($res['enid'])
        . ", BwSession = $session, BwDone = " . bk_waitlist_now_sql($tourId) . " WHERE BwId = " . intval($w->BwId));
    bk_waitlist_declare_payment($tourId, $w);
    if (!empty($res['validated'])) bk_replan_session($tourId, $session, $cfg);
    return array('ok' => true, 'msg' => '');
}

/* ------------------------------------------------------------------ */
/* Organiser's decisions (registration state page)                     */
/* ------------------------------------------------------------------ */

/**
 * Validates a waiting registration: the archer is registered on the departure ($session; 0 = the
 * one of the row, or the first one the row accepts) and placed by the automatic placement, even
 * if the departure is full — the organiser's decision. ['ok' => bool, 'msg' => …].
 */
function bk_wait_validate($tourId, $bwId, $session = 0)
{
    $tourId = intval($tourId);
    $session = intval($session);
    if (!$session) {
        $w = safe_fetch(safe_r_sql("SELECT BwSession FROM BookingWaitlist WHERE BwId = " . intval($bwId) . "
            AND BwTournament = $tourId AND BwStatus = 0"));
        if (!$w) return array('ok' => false, 'msg' => bk_t('WlNotOnList'));
        $session = intval($w->BwSession);
        if (!$session) {
            $s = bk_comp_sessions($tourId);
            $session = $s ? intval($s[0]->SesOrder) : 0;
        }
    }
    $res = bk_waitlist_register_now($tourId, $bwId, $session);
    if (!empty($res['ok'])) bk_log('WAIT_VALIDATE', '');
    return $res;
}

/**
 * Refuses a waiting registration: the row is closed, the archer sees why in "My registrations"
 * and may ask again (one open row per weapon only). ['ok' => bool, 'msg' => …].
 */
function bk_wait_refuse($tourId, $bwId)
{
    $tourId = intval($tourId);
    $w = safe_fetch(safe_r_sql("SELECT BwId, BwLicence, BwReturn FROM BookingWaitlist WHERE BwId = " . intval($bwId) . "
        AND BwTournament = $tourId AND BwStatus = 0"));
    if (!$w) return array('ok' => false, 'msg' => bk_t('WlNotOnList'));
    // A suspended registration coming back is not a request: the organiser removes it from the
    // participants instead (bk_reg_org_unregister).
    if (intval($w->BwReturn)) return array('ok' => false, 'msg' => bk_t('WlRefuseReturn'));
    bk_waitlist_close($w->BwId, $tourId, 'WlRefused');
    bk_log('WAIT_REFUSE', $w->BwLicence);
    return array('ok' => true, 'msg' => '');
}

/**
 * Is there a place right now for each waiting row of a departure? [BwId => bool], for the rows
 * asking this departure or any (BwSession 0). Each row is looked at on its own (the place it would
 * take if the organiser chose it), not in the order of the list. One read of the departure: its
 * places, then every profile measured against one context (bk_profile_ctx).
 */
function bk_wait_places($tourId, $session)
{
    $tourId = intval($tourId);
    $session = intval($session);
    $rows = array();
    $rs = safe_r_sql("SELECT BwId, BwDivision, BwClass, BwFace FROM BookingWaitlist
        WHERE BwTournament = $tourId AND BwStatus = 0 AND BwSession IN (0, $session)", false, true);
    while ($rs && ($r = safe_fetch($rs))) $rows[] = $r;
    if (!$rows) return array();
    $left = bk_reg_session_left($tourId, $session);
    $out = array();
    if ($left < 1) {
        foreach ($rows as $r) $out[intval($r->BwId)] = false;
        return $out;
    }
    $per = bk_with_tournament($tourId, function () use ($tourId, $session, $rows) {
        $ctx = bk_profile_ctx($tourId, $session);
        $memo = $res = array();
        foreach ($rows as $r) {
            $k = $r->BwDivision . '|' . $r->BwClass . '|' . intval($r->BwFace);
            if (!array_key_exists($k, $memo)) {
                $memo[$k] = $ctx === null ? null : bk_profile_left($ctx, $r->BwDivision, $r->BwClass, intval($r->BwFace));
            }
            $res[intval($r->BwId)] = $memo[$k];
        }
        return $res;
    });
    foreach ($rows as $r) {
        $p = $per[intval($r->BwId)] ?? null;
        $out[intval($r->BwId)] = $p === null || intval($p) > 0;
    }
    return $out;
}

// The lists of competitions over are dropped every night by aut_log_purge() (AUTH lib.php).
