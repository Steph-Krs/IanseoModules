<?php
/**
 * lib/registration.php — creating and deleting a registration.
 *
 * Writes into the ianseo CORE tables (Entries, Qualifications, Countries) following exactly the
 * path of Partecipants/PopEdit.php, recomputation hooks included. Any difference would leave
 * rankings and teams outdated.
 *
 * A booking registration = one Entries row + one Qualifications row (1:1 by QuId=EnId, like the
 * core) + one BookingRegistrations row that records the author (Entries has no notion of who made a
 * registration).
 */

if (defined('BK_REG_LOADED')) return;
define('BK_REG_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/sessionrules.php';   // bk_session_states
require_once __DIR__ . '/archer.php';   // bk_lookup_licence, bk_clean_licence
require_once __DIR__ . '/events.php';   // duels and team events chosen by the archer

// Core ianseo functions used to write a registration and start the recomputations. Loaded by
// relative path: config.php adds htdocs to the include_path, so these files include each
// other normally.
require_once('Common/Fun_FormatText.inc.php');              // AdjustCaseTitle
require_once('Common/Fun_Various.inc.php');                 // checkAgainstLUE
require_once('Partecipants/Fun_Targets.php');               // getTargets
require_once('Partecipants/Fun_Partecipants.local.inc.php');// Params4Recalc, RecalculateShootoffAndTeams
require_once('Qualification/Fun_Qualification.local.inc.php');// CalcQualRank, MakeIndAbs

/**
 * Runs $fn with the ianseo competition session set to $tourId, then PUTS the session BACK in
 * its original state.
 *
 * Needed: the core's recomputation functions (RecalculateShootoffAndTeams, CalcQualRank,
 * MakeIndAbs…) read $_SESSION['TourId'] and the like. But the licensee space has no open
 * competition — and the browser may also carry an organiser's session on ANOTHER competition.
 *
 * ⚠️ CreateTourSession() EMPTIES $_SESSION (Globals.inc.php): it would erase the archer's session
 * token. The WHOLE session is therefore saved and restored as is — also through
 * register_shutdown_function, so a fatal error never leaves the archer signed out nor an
 * organiser with the wrong competition open.
 */
function bk_with_tournament($tourId, $fn)
{
    $saved = $_SESSION;
    $done  = false;

    register_shutdown_function(function () use ($saved, &$done) {
        if (!$done) $_SESSION = $saved;   // filet en cas d'erreur fatale
    });

    try {
        CreateTourSession(intval($tourId));
        // The core emptied the session, with the "schema already checked" markers of the modules
        // (_bk_schema_v47, _aut_names_v1, _shp_schema_v12…): without them every schema function
        // called by $fn ran its whole body again — 28 CREATE TABLE and a hundred catalogue reads
        // on each display of the registration form. The tables did not change meanwhile.
        foreach ($saved as $k => $v) {
            if (is_string($k) && preg_match('/^_[a-z]+_(?:[a-z]+_)?(?:schema|names)_v\d+$/', $k)) $_SESSION[$k] = $v;
        }
        return $fn();
    } finally {
        $_SESSION = $saved;
        $done = true;
    }
}

/* ------------------------------------------------------------------ */
/* Categories offered                                                  */
/* ------------------------------------------------------------------ */

/**
 * Bows (divisions) open to athletes on this competition — without those whose every category
 * is closed to online registration on every departure (bk_cat_forbidden).
 */
function bk_reg_divisions($tourId)
{
    $rs = safe_r_sql("SELECT DivId, DivDescription FROM Divisions
        WHERE DivTournament = " . intval($tourId) . " AND DivAthlete = 1
        ORDER BY DivViewOrder, DivId");
    $out = array();
    while ($r = safe_fetch($rs)) $out[$r->DivId] = $r->DivDescription;
    if (bk_cat_forbidden($tourId)) {
        $grid = bk_cat_grid($tourId);
        foreach (array_keys($out) as $d) {
            if (!in_array(true, $grid['cells'][$d] ?? array(), true)) unset($out[$d]);
        }
    }
    return $out;
}

/**
 * Categories (classes) open to this archer for this bow.
 *
 * Rule of the ianseo core (Partecipants/Get-Classes.php, Participants/lib.php): the age is the
 * YEAR the competition ends minus the YEAR of birth — never the age reached on today's date.
 * The categories closed to online registration are left out, unless $all (to tell "your
 * category is not open here" from "no category for your age").
 */
function bk_reg_classes($tourId, $dob, $sex, $division, $all = false)
{
    $tourId = intval($tourId);
    $sex    = intval($sex) ? 1 : 0;

    $rs = safe_r_sql("SELECT ClId, ClDescription, ClAgeFrom, ClAgeTo
        FROM Classes
        INNER JOIN Tournament ON ToId = ClTournament
        WHERE ClTournament = $tourId
          AND ClAthlete = 1
          AND ClSex IN (-1, $sex)
          AND (YEAR(ToWhenTo) - YEAR(" . StrSafe_DB($dob) . ")) BETWEEN ClAgeFrom AND ClAgeTo
          AND (ClDivisionsAllowed = '' OR FIND_IN_SET(" . StrSafe_DB($division) . ", ClDivisionsAllowed))
        ORDER BY (ClAgeTo - ClAgeFrom) ASC, ClId");   // the most specific first
    $out = array();
    while ($r = safe_fetch($rs)) {
        // Open on one departure at least: the departures closed to it are greyed further on.
        if (!$all && !bk_cat_allowed($tourId, $division, $r->ClId)) continue;
        $out[$r->ClId] = $r->ClDescription;
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/* Group registration (a licensee registers a club mate)               */
/* ------------------------------------------------------------------ */

/**
 * Is the licensee an ADULT? (18 years reached on today's date.)
 *
 * Only an adult may register other licensees. $dob as YYYY-MM-DD (LueCtrlCode); today's date
 * is the server zone's (bk_today()).
 */
function bk_is_major($dob)
{
    $dob = trim((string) $dob);
    if ($dob === '' || $dob === '0000-00-00') return false;
    $r = safe_fetch(safe_r_sql("SELECT (" . StrSafe_DB($dob)
        . " <= DATE_SUB(" . StrSafe_DB(bk_today()) . ", INTERVAL 18 YEAR)) AS major"));
    return $r ? (bool) intval($r->major) : false;
}

/**
 * Resolves a club mate from a typed licence number, limited to the connected archer's club.
 * Returns the federation record (LookUpEntries) or null.
 *
 * null when: empty licence, licence unknown to the federation file, OR archer of another club —
 * in all these cases "nothing must happen" (business rule: a third party outside one's own club
 * is never registered).
 */
function bk_lookup_clubmate($licence, $selfClubCode, $selfIoc = '')
{
    // bytes: licence numbers and club codes are ASCII letters and digits
    $selfClubCode = strtoupper(trim((string) $selfClubCode));
    if ($selfClubCode === '') return null;
    // An archer without an FFTA licence types the number of a clubmate: their identifier is
    // "COUNTRY-number" (lib/other.php), found in the federation file when they have no account.
    $licence = bk_clean_licence($licence);
    if ($selfIoc !== '' && $selfIoc !== 'FRA' && strpos($licence, '-') === false) $licence = $selfIoc . '-' . $licence;

    $lue = bk_lookup_licence($licence);
    if (!$lue) return null;
    // bytes: licence numbers and club codes are ASCII letters and digits
    if (strtoupper(trim((string) $lue->LueCountry)) !== $selfClubCode) return null;
    return $lue;
}

/**
 * DISTINCT club mates already registered by this archer, restricted to those STILL in their club
 * today. Feeds the drop-down of the group registration (shortcut to a licensee already
 * registered). The club check is DONE AGAIN here (`bk_lookup_clubmate`): an archer who changed
 * club during the season can no longer be registered. Returns [licence => "Name Given name"].
 */
function bk_authored_clubmates($archerId, $selfLicence, $selfClubCode)
{
    $archerId = intval($archerId);
    if ($archerId <= 0 || trim((string) $selfClubCode) === '') return array();

    $selfLic = bk_clean_licence($selfLicence);
    $rs = safe_r_sql("SELECT DISTINCT BrLicence FROM BookingRegistrations
        WHERE BrArcher = $archerId AND BrLicence <> " . StrSafe_DB($selfLic));
    $out = array();
    while ($r = safe_fetch($rs)) {
        $mate = bk_lookup_clubmate($r->BrLicence, $selfClubCode);   // checks the current club again
        if ($mate) $out[$mate->LueCode] = trim($mate->LueFamilyName . ' ' . $mate->LueName);
    }
    asort($out);
    return $out;
}

/**
 * Registrations an archer made FOR OTHER licensees (group registration) — so they can follow
 * and cancel them from "My registrations". Leaves out their own registrations (BrLicence =
 * their licence).
 */
function bk_authored_registrations($archerId, $selfLicence)
{
    bk_schema();
    $archerId = intval($archerId);
    if ($archerId <= 0) return array();

    $rs = safe_r_sql("SELECT BrId, BrEnId, BrTournament, BrLicence, BrCreated, BrValidated, BrLicHold, BrHoldSession, BrHoldReason,
                EnFirstName, EnName, EnCode, EnDivision, EnClass, EnIndClEvent, EnIndFEvent, EnTeamFEvent, EnTeamMixEvent,
                QuSession, QuTarget, QuLetter,
                DivDescription, ClDescription,
                ToName, ToWhere, ToVenue, ToWhenFrom, ToWhenTo,
                ToType, ToTypeName, ToTypeSubRule,
                BcShowAssignment, BcAllowScoresheet, BcMoved, " . bk_comp_calc_sql() . ",
                (QuScore > 0 OR QuHits > 0) AS BkHasScore
        FROM BookingRegistrations
        INNER JOIN Entries        ON EnId = BrEnId
        INNER JOIN Qualifications ON QuId = EnId
        INNER JOIN Tournament     ON ToId = BrTournament
        LEFT  JOIN Divisions      ON DivTournament = ToId AND DivId = EnDivision
        LEFT  JOIN Classes        ON ClTournament  = ToId AND ClId  = EnClass
        LEFT  JOIN BookingCompetitions ON BcTournament = ToId
        WHERE BrArcher = $archerId
          AND BrLicence <> " . StrSafe_DB(bk_clean_licence($selfLicence)) . "
        ORDER BY ToWhenFrom DESC, BrTournament, IF(QuSession > 0, QuSession, BrHoldSession), EnFirstName, EnName");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/* ------------------------------------------------------------------ */
/* Checks                                                              */
/* ------------------------------------------------------------------ */

/** Existing registrations of this licence on this competition. */
function bk_reg_existing($tourId, $licence)
{
    $rs = safe_r_sql("SELECT EnId, EnDivision, EnClass, QuSession
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        WHERE EnTournament = " . intval($tourId) . "
          AND EnCode = " . StrSafe_DB($licence) . "
          AND EnAthlete = 1");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/**
 * The face of a category when nobody chose one (registered by a club manager): the first the
 * registration form offers, 0 when the category has none.
 */
function bk_reg_default_face($tourId, $division, $class)
{
    require_once __DIR__ . '/caps.php';
    return intval(bk_with_tournament($tourId, function () use ($tourId, $division, $class) {
        return array_key_first(bk_caps_face_choices($tourId, $division, $class));
    }));
}

/** Places left on a departure (0 when the departure does not exist). */
function bk_reg_session_left($tourId, $order)
{
    foreach (bk_comp_sessions($tourId) as $s) {
        if (intval($s->SesOrder) === intval($order)) {
            return max(0, intval($s->Places) - intval($s->Pris));
        }
    }
    return -1;   // unknown departure
}

/**
 * Every rule to pass before registering. Returns '' when all is well, otherwise the reason of
 * the refusal (a displayable message).
 *
 * Checked again by the server when writing: the calendar informs, it does not authorise.
 */
function bk_reg_blocked($tourId, $cfg, $licence, $clubCode, $division, $class, $sessionOrder, $lue = null, $ignoreFull = false, $except = 0, $fromWait = false)
{
    // $ignoreFull: every rule but "this departure is full" — used to join the waiting list.
    // $except: the registration being changed (bk_reg_modify), which does not count against itself.
    // $fromWait: the waiting list serving a row (bk_waitlist_process) — a departure whose
    // registration has closed still takes it while its list is validated automatically
    // (bk_waitlist_auto, until its change limit).
    $except = intval($except);
    $others = array_values(array_filter(bk_reg_existing($tourId, $licence), function ($e) use ($except) {
        return intval($e->EnId) !== $except;
    }));
    $stayOn = false;   // the registration changed keeps its departure: its place is already its own
    if ($except) {
        foreach (bk_reg_existing($tourId, $licence) as $e) {
            if (intval($e->EnId) === $except && intval($e->QuSession) === intval($sessionOrder)) $stayOn = true;
        }
    }
    // A registration being changed after its departure closed, until its change limit:
    // bk_reg_modifiable() already decided; the departure itself is checked below.
    if (empty($cfg->BcIsOpen) && !$except && !$fromWait) return bk_t('ClubRegsNotOpen');

    // A finished competition can no longer be registered for, even if the registration window
    // was left open past its date.
    if (bk_comp_finished($tourId)) return bk_t('RgFinished');

    // "Non-practising" licence (LueStatus = 9, e.g. officer/treasurer): can NOT register for a
    // competition (but may register others — the AUTHOR registers, not the SUBJECT; here
    // $lue = the subject). Applies to self-registration as to a club mate's registration whose
    // subject would be non-practising.
    if ($lue && intval($lue->LueStatus) === 9) {
        return bk_t('RgNoPractice');
    }

    $geo = bk_comp_archer_blocked($cfg, $clubCode, intval($sessionOrder));
    if ($geo !== '') return $geo;

    // A category closed to online registration by the organiser (Restrictions, level 3), on
    // every departure or on this one.
    if ($class !== '' && !bk_cat_allowed($tourId, $division, $class)) return bk_t('RgCatClosed');
    if ($class !== '' && $sessionOrder && !bk_cat_allowed($tourId, $division, $class, $sessionOrder)) return bk_t('RgCatClosedDep');

    if (!array_key_exists($division, bk_reg_divisions($tourId))) {
        return bk_t('RgBadBow');
    }

    // The category must be one that age and sex allow — checked HERE and not only when the
    // form is shown: a forged POST must not register an adult in a youth category.
    if ($lue) {
        $classes = bk_reg_classes($tourId, $lue->LueCtrlCode, $lue->LueSex, $division);
        if (!array_key_exists($class, $classes)) {
            return bk_t('RgBadAge');
        }
    }

    // Minimum score or rank asked for the category (lib/minima.php). A registration being changed
    // that keeps its category is not checked again: the copy of the rankings may have moved since.
    // Joining the waiting list ($ignoreFull) is allowed below the minimum when the organiser chose
    // the waiting list for it; the place itself is only given once the minimum is met, or from
    // the date the places left open to everyone.
    if ($class !== '' && trim((string) ($cfg->BcRankRules ?? '')) !== '') {
        $keep = false;
        foreach (bk_reg_existing($tourId, $licence) as $e) {
            if ($except && intval($e->EnId) === $except && $e->EnDivision === $division && $e->EnClass === $class) $keep = true;
        }
        if (!$keep) {
            require_once __DIR__ . '/minima.php';
            $mn = bk_mn_blocked($tourId, $cfg, $licence, $division, $class, $ignoreFull && !$except);
            if ($mn !== '') return $mn;
        }
    }

    // One registration per archer (option of level 3): any entry of this licence counts, made
    // here or typed by the organiser in ianseo.
    if (!empty($cfg->BcSingleReg) && $others) return bk_t('RgSingleOnly');

    // Departure closed, not open yet or waiting for another one to be full (lib/sessionrules.php) —
    // the waiting list included.
    $st = bk_session_states($tourId, $cfg);
    if (isset($st[intval($sessionOrder)]) && !$st[intval($sessionOrder)]['open']
        && !($except && bk_session_open_for_change($tourId, $cfg, $st[intval($sessionOrder)]))
        && !($fromWait && bk_waitlist_auto($tourId, $st[intval($sessionOrder)], true))) {
        return bk_t('RgDepClosed') . ' ' . bk_session_state_text($st[intval($sessionOrder)]);
    }

    $left = bk_reg_session_left($tourId, $sessionOrder);
    if ($left < 0)  return bk_t('WlNoDep');
    if ($left === 0 && !$ignoreFull && !$stayOn) return bk_t('RgDepFull');

    // Rule: never two shoots for one archer on the same departure.
    foreach ($others as $e) {
        if (intval($e->QuSession) === intval($sessionOrder)) {
            return bk_t('RgAlreadyDep');
        }
    }

    // The competition may be locked by the organiser.
    if (bk_with_tournament($tourId, function () { return IsBlocked(BIT_BLOCK_PARTICIPANT); })) {
        return bk_t('RgLocked');
    }

    return '';
}

/* ------------------------------------------------------------------ */
/* Writing                                                             */
/* ------------------------------------------------------------------ */

/** Resolves (or creates) the club in Countries — taken from PopEdit.php. */
function bk_reg_club_id($tourId, $code, $name)
{
    $tourId = intval($tourId);
    $code = mb_convert_case(trim((string) $code), MB_CASE_UPPER, 'UTF-8');
    if ($code === '') return 0;

    $rs = safe_r_sql("SELECT CoId FROM Countries
        WHERE CoCode = " . StrSafe_DB($code) . " AND CoTournament = $tourId");
    if ($r = safe_fetch($rs)) {
        $coId = intval($r->CoId);
    } else {
        safe_w_sql("INSERT INTO Countries (CoTournament, CoCode) VALUES ($tourId, " . StrSafe_DB($code) . ")");
        $coId = intval(safe_w_last_id());
    }
    if (trim((string) $name) !== '') {
        safe_w_sql("UPDATE Countries SET CoName = " . StrSafe_DB(AdjustCaseTitle($name))
            . " WHERE CoId = $coId AND CoTournament = $tourId");
    }

    // Club logo: as soon as a club enters a competition, its logo (ianseo flag) is set from the
    // shared cache, so the core's printouts have it at once without waiting for the nightly
    // cron. Purely LOCAL (no network access), and fully isolated: it can never make the
    // registration fail.
    $lg = dirname(__DIR__, 2) . '/logos-lib.php';
    if (is_file($lg)) {
        require_once $lg;
        if (function_exists('aut_logos_ensure_club')) aut_logos_ensure_club($tourId, $code);
    }
    return $coId;
}

/* ------------------------------------------------------------------ */
/* Several shoots of one archer with one weapon                        */
/* ------------------------------------------------------------------ */

// Rule (user's, corrected 2026-11-16): with a given weapon, only the FIRST shoot of the competition
// carries the events (duels, team events); every shoot keeps "Tir Ind." (EnIndClEvent) on — five
// switches at 0 break ianseo. "First" is in the order of the competition, not of the
// registrations: registered on departure 2, then adding departure 1, it is departure 1 that
// carries them. Another weapon has its own events. The switches are put in order by
// bk_events_normalise (lib/events.php).

/** Event switches of Entries. */
function bk_event_cols()
{
    return array('EnIndClEvent', 'EnTeamClEvent', 'EnIndFEvent', 'EnTeamFEvent', 'EnTeamMixEvent');
}

/**
 * Shoots of an archer with a weapon, in the order of the competition: departure start (date
 * and time, when the organiser gave one), then departure number. Qualifications in LEFT JOIN
 * on purpose: an entry just imported may not have its row yet (the core adds it when the
 * participants screen is opened); it then counts as a shoot without departure, last.
 */
function bk_shoots_in_order($tourId, $code, $division)
{
    $out = array();
    $rs = safe_r_sql("SELECT EnId, " . implode(', ', bk_event_cols()) . "
        FROM Entries
        LEFT JOIN Qualifications ON QuId = EnId
        LEFT JOIN Session ON SesTournament = EnTournament AND SesOrder = QuSession AND SesType = 'Q'
        WHERE EnTournament = " . intval($tourId) . " AND EnCode = " . StrSafe_DB($code) . "
          AND EnDivision = " . StrSafe_DB($division) . " AND EnAthlete = 1
        ORDER BY (QuSession IS NULL OR QuSession = 0), (SesDtStart IS NULL OR SesDtStart < '1000-01-01'),
                 SesDtStart, QuSession, EnId");
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/** Sets the event switches of a shoot of competition $tourId (array col => 0/1). */
function bk_event_flags_set($tourId, $enId, $flags)
{
    $set = array();
    foreach (bk_event_cols() as $c) $set[] = "$c = " . (empty($flags[$c]) ? 0 : 1);
    safe_w_sql("UPDATE Entries SET " . implode(', ', $set) . ", EnTimestamp = '" . date('Y-m-d H:i:s') . "'
        WHERE EnId = " . intval($enId) . " AND EnTournament = " . intval($tourId));
}

/**
 * A shoot is removed ($old: its EnCode, EnDivision and switches, read before removal): what it
 * carried goes to the first remaining shoot of the competition with the same weapon — otherwise
 * the archer would leave the events while still registered. Recalculates what changed; to call
 * with the competition's session open. Returns [EnId => switches changed].
 */
function bk_events_after_removal($tourId, $old)
{
    if (!$old || (string) ($old->EnCode ?? '') === '') return array();
    $shoots = bk_shoots_in_order($tourId, $old->EnCode, $old->EnDivision);
    if (!$shoots) return array();
    $carry = array();
    foreach (bk_ev_carry_cols() as $c) {
        $carry[$c] = intval($old->$c ?? 0);
        foreach ($shoots as $s) if (intval($s->$c) === 1) $carry[$c] = 1;
    }
    $changed = bk_events_normalise($tourId, $old->EnCode, $old->EnDivision, $carry);
    if ($changed) bk_events_recalc($tourId, $changed);
    return $changed;
}

/**
 * One registration at a time per competition: a named MySQL lock, re-entrant for the same
 * connection (the waiting list registers under the lock of the registration that served it).
 * Without it, two requests could both find the last place free, or the same archer twice on a
 * departure (the waiting list and a direct registration at the same moment). False after 15 s.
 */
function bk_reg_lock($tourId)
{
    $r = safe_fetch(safe_r_sql("SELECT GET_LOCK(CONCAT('bkreg:', DATABASE(), ':', " . intval($tourId) . "), 15) AS l"));
    return $r && intval($r->l) === 1;
}

function bk_reg_unlock($tourId)
{
    safe_r_sql("SELECT RELEASE_LOCK(CONCAT('bkreg:', DATABASE(), ':', " . intval($tourId) . "))");
}

/**
 * Does the archer shoot in a wheelchair or with a bow stand (two places on the target)? Read from
 * their account; 0 without one. Copied to ianseo's own field (EnWChair) by every registration.
 */
function bk_wheelchair_get($licence)
{
    $r = safe_fetch(safe_r_sql("SELECT BaWheelchair FROM BookingArchers WHERE BaLicence = " . StrSafe_DB(bk_clean_licence($licence))));
    return ($r && intval($r->BaWheelchair) > 0) ? 1 : 0;
}

/** Keeps the choice on the archer's account, when they have one (not asked again next time). */
function bk_wheelchair_set($licence, $on)
{
    safe_w_sql("UPDATE BookingArchers SET BaWheelchair = " . ($on ? 1 : 0) . "
        WHERE BaLicence = " . StrSafe_DB(bk_clean_licence($licence)));
}

/**
 * Removal by the organiser of a registration, online or entered by them in ianseo (registration state
 * page): the participant goes, its online trace too — the archer may register again — and the waiting list takes the
 * place. Not bound by the archer's limits. ['ok' => bool, 'msg' => …, 'over' => paid by the archer and now to give back].
 */
function bk_reg_org_unregister($tourId, $enId)
{
    $tourId = intval($tourId);
    $enId = intval($enId);
    $r = safe_fetch(safe_r_sql("SELECT EnCode AS BrLicence, BrId, DivAthlete, ClAthlete FROM Entries
        LEFT JOIN BookingRegistrations ON BrEnId = EnId AND BrTournament = EnTournament
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        WHERE EnId = $enId AND EnTournament = $tourId"));
    // Officials and staff are not on that page: they leave from ianseo's own list.
    if (!$r || (!$r->BrId && !(intval($r->DivAthlete) && intval($r->ClAthlete)))) return array('ok' => false, 'msg' => bk_t('RgModMissing'));
    if (!bk_reg_lock($tourId)) return array('ok' => false, 'msg' => bk_t('RegBusy'));
    try {
        if (!bk_reg_remove($tourId, $enId)) return array('ok' => false, 'msg' => bk_t('RgLocked'));
    } finally {
        bk_reg_unlock($tourId);
    }
    bk_log('ORG_UNREGISTER', $r->BrLicence);
    require_once __DIR__ . '/waitlist.php';
    bk_waitlist_process($tourId);
    // Money received for it: whether and how it goes back is the organiser's decision here.
    require_once __DIR__ . '/payment.php';
    $over = max(0.0, -bk_account($tourId, bk_account_key($r->BrLicence, $enId))['remaining']);
    if ($over > 0.005) bk_attention_money($tourId, true);
    return array('ok' => true, 'msg' => '', 'over' => $over);
}

/** The position an archer asks for on their target, as sent by a form: a letter or two, nothing else. */
function bk_wish_letter($v)
{
    // bytes: only ASCII letters are left
    return substr(preg_replace('/[^A-Z]/', '', strtoupper((string) $v)), 0, 2);
}

/**
 * Registers an archer. Returns ['ok'=>true, 'enid'=>N] or ['ok'=>false, 'msg'=>…].
 *
 * $lue     : LookUpEntries record (federation identity)
 * $by      : ['role'=>'SELF'|'MANAGER', 'who'=>identifier, 'archer'=>BaId]
 * $opts    : face, letter, with, wheelchair (default: the archer's account); events (choices
 *            BK_EV_*, lib/events.php; absent or null: those of the archer's other shoots with
 *            this weapon, else the defaults — duels yes, team events no); skip_capacity
 *            (re-import, organiser registering by hand from the waiting list); from_wait (the
 *            waiting list serving one of its rows)
 *
 * Under the competition's lock (bk_reg_lock): a direct registration first lets the waiting list
 * take the places freed (whoever freed them: an archer, the organiser in ianseo), then the
 * departure is checked again — never two shoots of one archer on it, never over its places.
 */
function bk_register($tourId, $lue, $division, $class, $sessionOrder, $request, $by, $opts = array())
{
    $tourId = intval($tourId);

    // Last guard: every registration path goes through here. Never a write on a finished
    // competition, whatever happened upstream.
    if (bk_comp_finished($tourId)) {
        return array('ok' => false, 'msg' => bk_t('RgFinished'));
    }

    // Last "non-practising" guard (LueStatus = 9): the subject can never be registered for a
    // competition, whatever the path (self-registration or group registration).
    if (intval($lue->LueStatus ?? 0) === 9) {
        return array('ok' => false, 'msg' => bk_t('RgNoPractice'));
    }

    // Payer trust index: a registration is paid later, it is credit. A club officer registers
    // on the club's account. Not for the callers that pass skip_capacity: the injection of a
    // past registration (re-import) and the organiser registering by hand from the waiting
    // list — neither is a request for credit by the archer.
    if (empty($opts['skip_capacity']) && is_file(dirname(__DIR__, 2) . '/trust-lib.php')) {
        require_once dirname(__DIR__, 2) . '/trust-lib.php';
        $gate = aut_trust_gate($lue->LueCode, $tourId, 'registration', ($by['role'] ?? '') === 'MANAGER' ? (string) $lue->LueCountry : '');
        if (empty($gate['allow'])) return array('ok' => false, 'msg' => $gate['msg']);
    }

    if (!bk_reg_lock($tourId)) return array('ok' => false, 'msg' => bk_t('RegBusy'));
    try {
        // Neither the waiting list itself nor the organiser: the list comes first.
        $direct = empty($opts['from_wait']) && empty($opts['skip_capacity']);
        $mineOn = function () use ($tourId, $lue, $sessionOrder) {
            foreach (bk_reg_existing($tourId, $lue->LueCode) as $e) {
                if (intval($e->QuSession) === intval($sessionOrder)) return true;
            }
            return false;
        };
        $wasOn = $mineOn();
        if ($direct) {
            require_once __DIR__ . '/waitlist.php';
            bk_waitlist_process($tourId);
        }
        if ($mineOn()) {
            // The waiting list has just given this archer the place they came for.
            return array('ok' => false, 'msg' => bk_t($wasOn ? 'RgAlreadyDep' : 'RgFromWait'));
        }
        // One registration per archer (option of level 3), asked again once alone: two requests on
        // two departures may have come at the same moment.
        if (empty($opts['skip_capacity']) && !empty(bk_comp_config($tourId)->BcSingleReg) && bk_reg_existing($tourId, $lue->LueCode)) {
            return array('ok' => false, 'msg' => bk_t('RgSingleOnly'));
        }
        // A departure where every registration waits for the organiser (BdWaitAll): only the
        // waiting list registers on it — the form puts the archer on it (register-comp.php).
        if ($direct) {
            $rules = bk_session_rules($tourId);
            if (!empty($rules[intval($sessionOrder)]->BdWaitAll)) return array('ok' => false, 'msg' => bk_t('RgDepWaitAll'));
        }
        for ($turn = 1; ; $turn++) {
            if (empty($opts['skip_capacity']) && bk_reg_session_left($tourId, $sessionOrder) < 1) {
                return array('ok' => false, 'msg' => bk_t('RgDepFull'));
            }
            $res = bk_register_write($tourId, $lue, $division, $class, $sessionOrder, $request, $by,
                $opts + array('list_first' => $direct && $turn < BK_WAIT_TURNS));
            if (empty($res['again'])) break;
            // A place freed since the list was served: it is the list's, served again first.
            bk_waitlist_process($tourId);
            if ($mineOn()) return array('ok' => false, 'msg' => bk_t('RgFromWait'));
        }
        // The last place of a departure may open another one, for good (lib/sessionrules.php).
        if (!empty($res['ok'])) bk_session_autoopen($tourId);
        // Registered directly: the archer's waiting request for this departure (or for any) is
        // met — it would otherwise register them a second time later.
        if (!empty($res['ok']) && empty($opts['from_wait'])) {
            safe_w_sql("UPDATE BookingWaitlist SET BwStatus = 2, BwSeen = 0, BwNote = '@WlServedDirect'
                WHERE BwTournament = $tourId AND BwStatus = 0 AND BwReturn = 0
                  AND BwLicence = " . StrSafe_DB(bk_clean_licence($lue->LueCode)) . " AND BwDivision = " . StrSafe_DB($division) . "
                  AND BwSession IN (0, " . intval($sessionOrder) . ")");
        }
        return $res;
    } finally {
        bk_reg_unlock($tourId);
    }
}

/** The write of a registration (bk_register, under the competition's lock). */
function bk_register_write($tourId, $lue, $division, $class, $sessionOrder, $request, $by, $opts)
{
    return bk_with_tournament($tourId, function () use ($tourId, $lue, $division, $class, $sessionOrder, $request, $by, $opts) {

        $now  = date('Y-m-d H:i:s');
        $coId = bk_reg_club_id($tourId, $lue->LueCountry, $lue->LueCoDescr);
        // Archer of another federation (lib/other.php): their country as club 2.
        $co2 = (($lue->LueIocCode ?? '') !== 'FRA' && !empty($lue->LueCountry2))
            ? bk_reg_club_id($tourId, $lue->LueCountry2, $lue->LueCoDescr2) : 0;

        // EnAthlete: derived from the division and the class, like PopEdit.php.
        $rs = safe_r_sql("SELECT (DivAthlete AND ClAthlete) AS Athlete
            FROM Divisions INNER JOIN Classes ON DivTournament = ClTournament
            WHERE DivTournament = $tourId
              AND DivId = " . StrSafe_DB($division) . "
              AND ClId  = " . StrSafe_DB($class));
        $r = safe_fetch($rs);
        $athlete = ($r && $r->Athlete) ? 1 : 0;
        if (!$athlete) return array('ok' => false, 'msg' => bk_t('RgBadCategory'));

        // Target face: the one the archer chose when it is among those the settings allow for
        // their category, otherwise the first offered (getTargets sorts from the most specific
        // to the most generic).
        $face = 0;
        $all = getTargets(true);
        if (!empty($all[$division][$class])) {
            $ids  = array_map('intval', array_keys($all[$division][$class]));
            $want = intval($opts['face'] ?? 0);
            $face = ($want && in_array($want, $ids, true)) ? $want : $ids[0];
        }

        // Wheelchair or bow stand: the choice made with this registration, else the account's.
        $wheel = isset($opts['wheelchair']) ? (!empty($opts['wheelchair']) ? 1 : 0) : bk_wheelchair_get($lue->LueCode);

        // Admission check (faces sharing a target): the field plan defines what is technically
        // possible. When no target of this departure can take this profile any more (bow +
        // category + face), the registration is REFUSED — otherwise the archer could never be
        // placed. bk_profile_remaining lives in targets.php (loaded as soon as there is
        // placement); without it, nothing is blocked.
        if (empty($opts['skip_capacity']) && function_exists('bk_profile_remaining')) {
            $rem = bk_profile_remaining($tourId, $sessionOrder, $division, $class, $face, $wheel);
            if ($rem !== null && $rem < 1) {
                return array('ok' => false, 'full' => true, 'msg' => bk_t('RgProfileFull'));
            }
        }
        if (!empty($opts['list_first']) && bk_waitlist_moved($tourId)) return array('ok' => false, 'again' => true);

        // Events (lib/events.php): what the archer chose, within what the category is offered
        // and the championship's area. Inserted with "Tir Ind." alone; bk_events_normalise then
        // gives the choices to the first shoot of the competition with this weapon.
        $offer = bk_ev_offer($tourId, $division, $class, $lue->LueCountry);
        $evOpts = (isset($opts['events']) && $opts['events'] !== null) ? bk_ev_opts_clean($offer, $opts['events']) : null;
        $sameBow = bk_shoots_in_order($tourId, $lue->LueCode, $division);
        if ($evOpts !== null) {
            $carry = bk_ev_flags($offer, $evOpts);
        } elseif ($sameBow) {
            $carry = null;   // kept as the other shoots carry them
        } else {
            $carry = bk_ev_flags($offer, 0);
        }

        // Lookup table the archer comes from (EnIocCode), always written, as the core's entry form
        // does (PopEdit.php: the table chosen). An empty one is not "the competition's": the FFTA
        // export (Modules/Sets/FR/exports) writes the licence only for EnIocCode = 'FRA' and
        // 999999 otherwise — real case, every online registration lost its licence in the TXT.
        $to = safe_fetch(safe_r_sql("SELECT ToIocCode, ToNumDist FROM Tournament WHERE ToId = $tourId"));
        $ioc = (string) ($lue->LueIocCode ?: ($to ? $to->ToIocCode : ''));

        // Wishes (position, same target as, other request): offered to every archer.
        $wLetter = bk_wish_letter($opts['letter'] ?? '');
        $wWith   = bk_clean_licence($opts['with'] ?? '');
        $wReq    = mb_substr(trim((string) $request), 0, 2000);

        // Validation by the organiser goes through the waiting list (BdWaitAll, lib/waitlist.php):
        // a registration written is always validated. BrValidated = 0 is left only by the former
        // "validate each registration by hand" option (schema v55), handled on the organiser's page.
        $validated = 1;

        $sql = "EnTournament = $tourId,
            EnDivision = "   . StrSafe_DB($division) . ",
            EnClass = "      . StrSafe_DB($class) . ",
            EnAthlete = $athlete,
            EnSubClass = " . StrSafe_DB($lue->LueSubClass ?: '') . ",
            EnAgeClass = " . StrSafe_DB($class) . ",
            EnCountry = $coId,
            EnCountry2 = " . intval($co2) . ",
            EnDob = "     . StrSafe_DB($lue->LueCtrlCode ?: '0000-00-00') . ",
            EnCode = "    . StrSafe_DB($lue->LueCode) . ",
            EnName = "      . StrSafe_DB(AdjustCaseTitle($lue->LueName)) . ",
            EnFirstName = " . StrSafe_DB(AdjustCaseTitle($lue->LueFamilyName)) . ",
            EnSex = " . (intval($lue->LueSex) ? 1 : 0) . ",
            EnTargetFace = $face,
            EnWChair = $wheel,
            EnStatus = 1,
            EnIocCode = " . StrSafe_DB($ioc) . ",
            EnIndClEvent = 1, EnTeamClEvent = 0,
            EnIndFEvent = 0, EnTeamFEvent = 0, EnTeamMixEvent = 0";

        // The three rows of a registration together or not at all: a stop in between left a
        // participant nobody saw, still owing the entry fee. The recalculations come after: the
        // core reads through its other connection, which does not see a transaction in progress.
        safe_w_BeginTransaction();
        safe_w_sql("INSERT INTO Entries SET EnTimestamp = '$now', EnMainInfoUpdate = '$now', $sql");
        $enId = intval(safe_w_last_id());
        if (!$enId) {
            safe_w_Rollback();
            return array('ok' => false, 'msg' => bk_t('RegFailed'));
        }
        // Matching Qualifications row (1:1, QuId = EnId), with the departure.
        safe_w_sql("INSERT INTO Qualifications (QuId, QuSession, QuTarget, QuLetter) VALUES ($enId, "
            . intval($sessionOrder) . ", 0, '')");
        // Booking tracking (author, special requests).
        safe_w_sql("INSERT INTO BookingRegistrations SET
            BrEnId = $enId,
            BrTournament = $tourId,
            BrArcher = " . intval($by['archer'] ?? 0) . ",
            BrLicence = " . StrSafe_DB($lue->LueCode) . ",
            BrByRole = "  . StrSafe_DB($by['role'] ?? 'SELF') . ",
            BrBy = "      . StrSafe_DB(mb_substr((string) ($by['who'] ?? ''), 0, 64)) . ",
            BrRequest = " . StrSafe_DB($wReq) . ",
            BrWantLetter = " . StrSafe_DB($wLetter) . ",
            BrWantWith = "   . StrSafe_DB($wWith) . ",
            BrValidated = $validated,
            BrDivision = " . StrSafe_DB($division) . ",
            BrClass = "    . StrSafe_DB($class) . ",
            BrSession = "  . intval($sessionOrder) . ",
            BrFace = $face,
            BrEvOpts = " . ($evOpts === null ? 'NULL' : intval($evOpts)));
        safe_w_Commit();

        // The events go to the first shoot of the competition with this weapon — this one, or
        // an earlier departure registered before.
        if ($carry === null) {
            $carry = array_fill_keys(bk_ev_carry_cols(), 0);
            foreach ($sameBow as $sb) foreach (bk_ev_carry_cols() as $c) if (intval($sb->$c) === 1) $carry[$c] = 1;
            $carry = bk_ev_constrain($offer, $carry);
        }
        $changed = bk_events_normalise($tourId, $lue->LueCode, $division, $carry);

        // Core recalculation hooks, as Partecipants/PopEdit.php does — without them rankings
        // and teams stay out of date. Then those of the event switches changed on the other
        // shoots (as the core's event access screen does).
        $p = Params4Recalc($enId);
        if ($p !== false) {
            list($indF, $teamF, $country, $div, $cl, $subCl, $zero) = $p;
            RecalculateShootoffAndTeams($indF, $teamF, $country, $div, $cl, $subCl, $zero);
            if ($to) for ($i = 0; $i < intval($to->ToNumDist); $i++) CalcQualRank($i, $div . $cl);
        }
        if ($changed) bk_events_recalc($tourId, $changed);
        MakeIndAbs();
        checkAgainstLUE($enId);

        if ($evOpts !== null) bk_events_store_opts($tourId, $lue->LueCode, $division, $evOpts);

        $first = $sameBow ? bk_shoots_in_order($tourId, $lue->LueCode, $division) : array();
        $ev = (!$first || intval($first[0]->EnId) === $enId) ? 1 : 0;
        return array('ok' => true, 'enid' => $enId, 'event' => $ev, 'validated' => $validated);
    });
}

/**
 * Cancels a registration. Accepts ONLY registrations made through booking (in
 * BookingRegistrations): an archer must never be able to delete a participant entered by the
 * organiser. Allowed when the registration is the archer's ($licence) OR when they are its
 * AUTHOR (group registration made for a club mate, BrArcher = $archerId).
 * Returns ['ok' => true, 'session' => the departure left (0: it was suspended)] or ['ok' => false,
 * 'msg' => …]. The caller places THAT departure again (bk_replan_session): on the others nobody moves.
 */
function bk_unregister($enId, $archerId, $licence, $force = false)
{
    $c = bk_unregister_check($enId, $archerId, $licence, $force);
    if (!$c['ok']) return $c;
    if (!bk_reg_remove($c['tour'], intval($enId))) return array('ok' => false, 'msg' => bk_t('RgLocked'));
    return array('ok' => true, 'session' => $c['session']);
}

/**
 * May this archer cancel this registration now? The rules of bk_unregister(), without writing
 * anything: ['ok' => true, 'tour', 'licence' => the archer registered, 'session' => its departure
 * (0: suspended)] or ['ok' => false, 'msg' => …].
 */
function bk_unregister_check($enId, $archerId, $licence, $force = false)
{
    // $force: the archer deletes their account (lib/other.php, bk_other_self_delete) — their
    // registration goes even once the registration is closed; a competition whose participants
    // the organiser locked still keeps it.
    $enId = intval($enId);
    $archerId = intval($archerId);

    $rs = safe_r_sql("SELECT BrTournament, BrLicence, BrArcher, BrByRole, BrLicHold, BrHoldSession, EnTournament
        FROM BookingRegistrations
        INNER JOIN Entries ON EnId = BrEnId
        WHERE BrEnId = $enId");
    $r = safe_fetch($rs);
    // A participation the organiser entered in ianseo: the archer cancels it under the same rules
    // as an online registration (user's rule) — the organiser keeps every right in ianseo.
    $org = false;
    if (!$r) {
        $r = bk_reg_org_row($enId, $licence);
        $org = (bool) $r;
    }
    if (!$r) return array('ok' => false, 'msg' => bk_t('RgModMissing'));
    $isOwn    = bk_clean_licence($r->BrLicence) === bk_clean_licence($licence);
    // An entry of the organiser (taken over at a re-import, or read live) has no author.
    $isAuthor = (string) $r->BrByRole !== 'IMPORT' && $archerId > 0 && intval($r->BrArcher) === $archerId;
    if (!$isOwn && !$isAuthor) {
        return array('ok' => false, 'msg' => bk_t('NotYourReg'));
    }

    $tourId = intval($r->BrTournament);
    // Until when (bk_change_window): the cancel limit of the departure (by default 1 h before it
    // starts, or the eve at 23:59 for a departure without a time) — whatever its closing says.
    // Deleting one's account follows the same limit: what has started stays.
    $cfg    = bk_comp_config($tourId);
    // Out of its departure while suspended (lib/licences.php): the limit is that of the departure kept.
    // An entry of the organiser: only on a competition they published, as for a change — on a closed
    // one that only uses the payments, the archers registered nothing here.
    if ($org && intval($cfg->BcOpen ?? 0) !== 1) return array('ok' => false, 'msg' => bk_t('RgLocked'));
    $ses    = safe_fetch(safe_r_sql("SELECT QuSession FROM Qualifications WHERE QuId = $enId"));
    $dep    = $ses ? intval($ses->QuSession) : 0;
    $w      = bk_change_window($tourId, $cfg, !empty($r->BrLicHold) ? intval($r->BrHoldSession) : $dep);
    // $force: the account goes, a locked departure does not hold its registration.
    $held = $w['locked'] && !($force && $w['now'] <= $w['cancel']['until']);
    if ($held) return array('ok' => false, 'msg' => bk_t('RgDepLocked'));
    if (!$w['locked'] && !$w['cancel']['ok']) {
        return array('ok' => false, 'msg' => bk_t(bk_comp_started($tourId) ? 'RgStarted' : 'RgCancelClosed'));
    }
    return array('ok' => true, 'tour' => $tourId, 'licence' => (string) $r->BrLicence, 'session' => $dep);
}

/**
 * Removes a participant from the competition, as the core does (events taken over by the next
 * shoot of the archer, ranks recalculated), with its online registration when it has one. False when
 * the organiser locked the participants.
 */
function bk_reg_remove($tourId, $enId)
{
    $tourId = intval($tourId);
    $enId = intval($enId);
    bk_session_autoopen($tourId);   // the departure still full: what it opens stays open
    $ok = (bool) bk_with_tournament($tourId, function () use ($enId, $tourId) {
        if (IsBlocked(BIT_BLOCK_PARTICIPANT)) return false;

        // Keep the bow and the event flags BEFORE deletion: when the registration carrying the
        // event is deleted while the archer keeps other shoots with the same bow, one of them
        // must take it over, otherwise they would vanish from the ranking while still
        // registered.
        $rs = safe_r_sql("SELECT EnCode, EnDivision, " . implode(', ', bk_event_cols()) . " FROM Entries WHERE EnId = $enId");
        $old = safe_fetch($rs);

        $p = Params4Recalc($enId);
        // Together or not at all: interrupted, the registration is still whole and can be cancelled again.
        safe_w_BeginTransaction();
        deleteArcher($enId);
        safe_w_sql("DELETE FROM BookingRegistrations WHERE BrEnId = $enId AND BrTournament = $tourId");
        safe_w_sql("DELETE FROM BookingOrgWishes WHERE OwEnId = $enId AND OwTournament = $tourId");
        safe_w_Commit();

        // The first remaining shoot of the competition takes the events over.
        bk_events_after_removal($tourId, $old);

        if ($p !== false) {
            list($indF, $teamF, $country, $div, $cl, $subCl, $zero) = $p;
            RecalculateShootoffAndTeams($indF, $teamF, $country, $div, $cl, $subCl, $zero);
            $rs = safe_r_sql("SELECT ToNumDist FROM Tournament WHERE ToId = $tourId");
            if ($t = safe_fetch($rs)) {
                for ($i = 0; $i < intval($t->ToNumDist); $i++) CalcQualRank($i, $div . $cl);
            }
            MakeIndAbs();
        }
        return true;
    });
    if ($ok) {
        // The organiser's flags (menu ⚠️ / ⌛): a target may now hold an archer alone, a place is free.
        require_once __DIR__ . '/targets.php';
        bk_attention_dirty($tourId);
    }
    return $ok;
}

/**
 * A participation the organiser entered in ianseo (no BookingRegistrations row) for the licence
 * $licence, shaped like a row of BookingRegistrations joined to Entries and Qualifications
 * (BrByRole 'IMPORT', no author, validated, no wish; BkOrgEntry = 1) — so that the archer changes
 * and cancels it under the same rules as an online registration. Only on a competition the archer
 * sees in their space (bk_my_registrations). Nothing is written into BookingRegistrations: the
 * module keeps leaving the organiser's entries alone (placement, licence check, club moves).
 * null when $enId is not such an entry of this licence.
 */
function bk_reg_org_row($enId, $licence)
{
    $r = safe_fetch(safe_r_sql("SELECT EnId AS BrEnId, EnTournament AS BrTournament, EnCode AS BrLicence,
            0 AS BrArcher, 'IMPORT' AS BrByRole, NULL AS BrLicHold, 1 AS BrValidated,
            '' AS BrRequest, '' AS BrWantLetter, '' AS BrWantWith, NULL AS BrEvOpts, 1 AS BkOrgEntry,
            EnCode, EnDivision, EnClass, EnTargetFace, EnWChair, " . implode(', ', bk_event_cols()) . ",
            QuSession, QuTarget, QuLetter
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        INNER JOIN BookingCompetitions ON BcTournament = EnTournament
        LEFT JOIN BookingRegistrations ON BrEnId = EnId
        WHERE EnId = " . intval($enId) . " AND EnAthlete = 1 AND BrEnId IS NULL
          AND EnCode = " . StrSafe_DB(bk_clean_licence($licence)) . "
          AND (BcPublishLevel >= 2 OR BcPayments = 1)"));
    return $r ?: null;
}

/**
 * Registrations of an archer (all competitions), the most recent first.
 *
 * Besides the online registrations (BookingRegistrations), the participations the organiser
 * entered in ianseo itself (participants list, import…) for this licence are listed too, as
 * BrByRole='IMPORT' rows (shown "by the organiser"; the archer changes and cancels them under the
 * same rules as their online registrations — bk_reg_org_row). They are READ LIVE from Entries,
 * never written into BookingRegistrations: a row
 * there means "online registration handled by the module" for the placement, the licence check,
 * the club moves and the trust index, which must keep leaving the organiser's entries alone.
 * Reading live also follows a change of departure or a deletion made in ianseo at once. Only
 * for competitions the archer can see in their space (same rule as bk_archer_accounts).
 */
function bk_my_registrations($licence)
{
    bk_schema();
    $clean = bk_clean_licence($licence);
    return bk_rcache('myregs|' . $clean, function () use ($clean) { return bk_my_registrations_read($clean); });
}

/** bk_my_registrations() itself, always from the database. */
function bk_my_registrations_read($licence)
{
    $lic = StrSafe_DB(bk_clean_licence($licence));
    // BkHasArrows tests each arrow string on its own: the core declares QuD5-8Arrowstring with their
    // own collation, so a CONCAT of all eight has none and comparing it fails (MySQL error 1267).
    $cols = "EnDivision, EnClass, EnIndClEvent, EnIndFEvent, EnTeamFEvent, EnTeamMixEvent, EnTargetFace,
                QuSession, QuTarget, QuLetter,
                DivDescription, ClDescription,
                ToName, ToWhere, ToVenue, ToWhenFrom, ToWhenTo,
                ToType, ToTypeName, ToTypeSubRule,
                BcShowAssignment, BcAllowScoresheet, BcFee, BcMandate, BcIanseoUrl,
                (QuScore > 0 OR QuHits > 0) AS BkHasScore,
                BcShowProgram, BcShowParticipants, BcShowResults, BcPublishLevel, BcMoved,
                (TRIM(QuD1Arrowstring) <> '' OR TRIM(QuD2Arrowstring) <> '' OR TRIM(QuD3Arrowstring) <> ''
                    OR TRIM(QuD4Arrowstring) <> '' OR TRIM(QuD5Arrowstring) <> '' OR TRIM(QuD6Arrowstring) <> ''
                    OR TRIM(QuD7Arrowstring) <> '' OR TRIM(QuD8Arrowstring) <> '') AS BkHasArrows,
                " . bk_comp_calc_sql();
    $joins = "INNER JOIN Qualifications ON QuId = EnId
        LEFT  JOIN Divisions      ON DivTournament = ToId AND DivId = EnDivision
        LEFT  JOIN Classes        ON ClTournament  = ToId AND ClId  = EnClass";
    $rs = safe_r_sql("(SELECT BrId, BrEnId, BrTournament, BrRequest, BrCreated, BrByRole,
                BrWantLetter, BrWantWith, BrValidated, BrLicHold, BrHoldSession, BrHoldReason,
                IF(QuSession > 0, QuSession, BrHoldSession) AS BkDepOrder,
                $cols
        FROM BookingRegistrations
        INNER JOIN Entries        ON EnId = BrEnId
        INNER JOIN Tournament     ON ToId = BrTournament
        $joins
        LEFT  JOIN BookingCompetitions ON BcTournament = ToId
        WHERE BrLicence = $lic)
      UNION ALL
        (SELECT NULL, EnId, EnTournament, NULL, EnTimestamp, 'IMPORT',
                '', '', 1, NULL, 0, '',
                QuSession,
                $cols
        FROM Entries
        INNER JOIN Tournament     ON ToId = EnTournament
        $joins
        INNER JOIN BookingCompetitions ON BcTournament = ToId
        LEFT  JOIN BookingRegistrations ON BrEnId = EnId
        WHERE EnCode = $lic AND EnAthlete = 1 AND BrEnId IS NULL
          AND (BcPublishLevel >= 2 OR BcPayments = 1))
        ORDER BY ToWhenFrom DESC, BrTournament, BkDepOrder, BrCreated");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}
