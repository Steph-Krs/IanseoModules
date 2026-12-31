<?php
/**
 * lib/competition.php — opening of online registration, competition by competition.
 *
 * The FIELD setup is not here: it is already entered in ianseo (Session, DistanceInformation,
 * TargetFaces, TournamentDistances) and read as is. BookingCompetitions only holds what belongs
 * to online registration.
 *
 * ⚠️ Dates: NOW()/CURDATE() are NOT a clock shared by both faces — the MySQL connection is in
 * UTC on the archer pages and in the competition's zone on the organiser pages (real bug,
 * 2026-09-30). Any time typed by the organiser is compared with the competition's LOCAL
 * time: see lib/clock.php.
 */

if (defined('BK_COMP_LOADED')) return;
define('BK_COMP_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/agrements.php';

// What an archer does on a departure (register, change, cancel) stops this long before it starts:
// score sheets are printed and faces put up in that hour — after it, only the organiser, who is
// then aware of every last-minute change (user's rule). Used by lib/sessionrules.php too.
if (!defined('BK_ARCHER_CUTOFF_MIN')) define('BK_ARCHER_CUTOFF_MIN', 60);

/*
 * Early openings (level 3, "Registration period"; user's rule of 2026-12-20): each departure opens
 * to everyone at its own opening (lib/sessionrules.php, bk_comp_period), and EARLIER to some archers.
 * Each rule opens to more archers from its date on, and they add up: at a given time an archer may
 * register on a departure when it has opened, or when one of the rules already open names their
 * club. There is no end date of a rule: the closing of each departure is the same for all. They
 * replaced the geographic restriction of the registrations (BcRestrictKind / Code / To, converted
 * once by the schema, v53). Codes read and checked by lib/agrements.php.
 * BcEarlyOpen = JSON [{"k": "C" | "CD" | "CR", "c": codes, "f": "Y-m-d H:i:s"}]:
 *  - C:  approval numbers typed, separated by spaces — LLDDCCC a club, LLDD000 a whole department,
 *        LL00000 a whole region;
 *  - CD: the organiser's department ("LLDD" from its approval number), CR its region ("LL").
 * A code with % or _ is a LIKE pattern (old expert setting, converted as is).
 * BcEarlyFrom = the earliest date of the rules: what the SQL of the open state reads.
 */

/** Kinds of early opening offered: codes typed, the organiser's department and region (when it has an approval number). */
function bk_early_kinds($tourId)
{
    $out = array('C' => bk_t('AcEarlyKindC'));
    $dept = bk_scope_code('CD', $tourId);
    if ($dept !== '') {
        $out['CD'] = bk_t('AcEarlyKindCD', $dept);
        $out['CR'] = bk_t('AcEarlyKindCR', bk_region_name(bk_scope_code('CR', $tourId)));
    }
    return $out;
}

/** The early openings of a setup, as saved: [['k', 'c', 'f']] (only well-formed rules). */
function bk_early_rules($cfg)
{
    $raw = is_object($cfg) ? ($cfg->BcEarlyOpen ?? '') : (is_array($cfg) ? ($cfg['BcEarlyOpen'] ?? '') : '');
    $list = json_decode((string) $raw, true);
    $out = array();
    if (!is_array($list)) return $out;
    foreach ($list as $r) {
        if (!is_array($r) || !in_array($r['k'] ?? '', array('C', 'CD', 'CR'), true)) continue;
        $f = (string) ($r['f'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $f)) continue;
        $out[] = array('k' => $r['k'], 'c' => strtoupper(trim((string) ($r['c'] ?? ''))), 'f' => $f);   // bytes: ASCII codes
    }
    return $out;
}

/**
 * What a rule opens, as area atoms: 'R:LL' a region, 'D:LLDD' a department, 'C:LLDDCCC' a club,
 * 'P:pattern' an old LIKE pattern. Codes are ASCII.
 */
function bk_early_atoms($rule)
{
    $out = array();
    $codes = $rule['k'] === 'C' ? preg_split('/[\s,;]+/', $rule['c'], -1, PREG_SPLIT_NO_EMPTY) : array($rule['c']);
    foreach ($codes as $c) {
        if (strpbrk($c, '%_') !== false) $out[] = 'P:' . $c;
        // bytes, below: approval numbers are ASCII letters and digits
        elseif ($rule['k'] === 'CR' || preg_match('/^([0-9A-Z]{2})00000$/', $c, $m)) $out[] = 'R:' . ($rule['k'] === 'CR' ? substr($c, 0, 2) : $m[1]);
        elseif ($rule['k'] === 'CD' || preg_match('/^([0-9A-Z]{4})000$/', $c, $m)) $out[] = 'D:' . ($rule['k'] === 'CD' ? substr($c, 0, 4) : $m[1]);
        else $out[] = 'C:' . $c;
    }
    return $out;
}

/** An atom written as the organiser types it: a club, LLDD000 a department, LL00000 a region. */
function bk_early_atom_code($atom)
{
    // bytes, in this function: atoms are ASCII
    $v = substr($atom, 2);
    switch (substr($atom, 0, 1)) {
        case 'R': return $v . '00000';
        case 'D': return $v . '000';
    }
    return $v;
}

/** Does atom $a open everything atom $b opens? (a region holds its departments and clubs, a department its clubs) */
function bk_early_covers($a, $b)
{
    if ($a === $b) return true;
    // bytes: atoms are ASCII
    $ka = substr($a, 0, 1); $kb = substr($b, 0, 1);
    $va = substr($a, 2);    $vb = substr($b, 2);
    if ($ka === 'P' || $kb === 'P') return false;
    if ($ka === 'R') return ($kb === 'D' || $kb === 'C') && strncmp($vb, $va, 2) === 0;
    if ($ka === 'D') return $kb === 'C' && strncmp($vb, $va, 4) === 0;
    return false;
}

/** Is a club (approval number) in an area atom? */
function bk_early_atom_has($atom, $club)
{
    // bytes, in this whole function: atoms and approval numbers are ASCII
    $v = substr($atom, 2);
    switch (substr($atom, 0, 1)) {
        case 'R': return strncmp($club, $v, 2) === 0;
        case 'D': return strncmp($club, $v, 4) === 0;
        case 'C': return $club === $v;
    }
    // Old expert pattern (overseas, unusual areas): LIKE → regular expression.
    $re = '';
    foreach (str_split($v) as $ch) {   // bytes: an ASCII pattern
        if ($ch === '%')      $re .= '.*';
        elseif ($ch === '_')  $re .= '.';
        else                  $re .= preg_quote($ch, '/');
    }
    return (bool) preg_match('/^' . $re . '$/', $club);
}

/**
 * When a club may register on a departure opening to everyone at $openAll (its opening, '' = as
 * soon as published): that date, or the date of the earliest rule naming the club when it comes
 * before. '' = open from now on.
 */
function bk_early_club_from($cfg, $club, $openAll)
{
    $best = trim((string) $openAll);
    if ($best === '') return '';
    $club = strtoupper(trim((string) $club));   // bytes: an ASCII approval number
    foreach (bk_early_rules($cfg) as $r) {
        if ($r['f'] >= $best) continue;
        foreach (bk_early_atoms($r) as $a) {
            if (bk_early_atom_has($a, $club)) { $best = $r['f']; break; }
        }
    }
    return $best;
}

/** The registration's opening as the SQL of the open state reads it: the earliest early opening when it comes before the opening to everyone. */
function bk_comp_from_sql($alias = '')
{
    $a = $alias !== '' ? "$alias." : '';
    return "IF({$a}BcOpenFrom IS NOT NULL AND {$a}BcEarlyFrom IS NOT NULL AND {$a}BcEarlyFrom < {$a}BcOpenFrom, {$a}BcEarlyFrom, {$a}BcOpenFrom)";
}

/** Same in PHP, from a setup: '' = open from now on. (The departures: bk_session_states.) */
function bk_comp_general_from($cfg)
{
    $from = trim((string) ($cfg->BcOpenFrom ?? ''));
    $early = trim((string) ($cfg->BcEarlyFrom ?? ''));
    return ($from !== '' && $early !== '' && $early < $from) ? $early : $from;
}

/**
 * Early openings sent by the page — [i => ['k', 'c', 'f']] — checked: the JSON to save and its
 * earliest date, or the errors (displayable). $openAll: the latest opening of the departures to
 * everyone ('' = now), $close: their latest closing.
 * Refused (user's rule: no contradiction between rules): a date missing, at or after the opening
 * to everyone or the closing, a code that is not an approval number or that the federal data does
 * not know, and a rule — or a code of it —
 * that another rule already opens at the same date or earlier (it would open nothing more).
 */
function bk_early_clean($tourId, $in, $openAll, $close, &$errors)
{
    $errors = array();
    $rules = array();
    $kinds = bk_early_kinds($tourId);
    $n = 0;
    foreach ((array) $in as $r) {
        if (!is_array($r)) continue;
        $k = (string) ($r['k'] ?? '');
        $f = str_replace('T', ' ', trim((string) ($r['f'] ?? '')));
        $codes = strtoupper(trim((string) ($r['c'] ?? '')));   // bytes: approval numbers, checked ASCII below
        if ($k === 'C' && $codes === '' && $f === '') continue;   // a row added and left empty
        $n++;
        if (!isset($kinds[$k])) { $errors[] = bk_t('AcGeoNoOrg'); continue; }
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $f)) $f .= ':00';
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $f)) { $errors[] = bk_t('AcEarlyErrDate', $n); continue; }
        if ($k === 'C') {
            // Format and existence of each code (lib/agrements.php); an old expert pattern (with %
            // or _, converted from v52) is kept as is.
            $before = count($errors);
            $c = bk_agr_check($codes, $errors, bk_t('AcEarlyN', $n));
            if (count($errors) > $before) continue;
            if ($c === '') { $errors[] = bk_t('AcEarlyErrNoCode', $n); continue; }
        } else {
            // The organiser's own area, never typed: LLDD for its department, LL for its region.
            $org = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', bk_org_agrement($tourId)));   // ASCII: bytes are characters
            // bytes: an ASCII approval number
            $c = $k === 'CD' ? substr($org, 0, 4) : substr($org, 0, 2);
        }
        if (($openAll !== '' && $f >= $openAll) || ($close !== '' && $f >= $close)) { $errors[] = bk_t('AcEarlyErrAfter', $n); continue; }
        $rules[] = array('n' => $n, 'k' => $k, 'c' => $c, 'f' => $f);
    }
    // A rule, or a code of it, that another opens at the same date or earlier.
    foreach ($rules as $i => $r) {
        foreach (bk_early_atoms($r) as $atom) {
            foreach ($rules as $j => $o) {
                if ($i === $j || $o['f'] > $r['f'] || ($o['f'] === $r['f'] && $j > $i)) continue;
                foreach (bk_early_atoms($o) as $oa) {
                    if (!bk_early_covers($oa, $atom)) continue;
                    $errors[] = bk_t('AcEarlyErrUseless', array('n' => $r['n'], 'what' => bk_early_atom_code($atom), 'by' => $o['n']));
                    continue 3;
                }
            }
        }
    }
    if ($errors) return array('', '');
    $first = '';
    $save = array();
    foreach ($rules as $r) {
        $save[] = array('k' => $r['k'], 'c' => $r['c'], 'f' => $r['f']);
        if ($first === '' || $r['f'] < $first) $first = $r['f'];
    }
    return array($save ? json_encode($save, JSON_UNESCAPED_SLASHES) : '', $first);
}

/**
 * Code of a restriction, taken from the organiser's approval number (ToCommitee, LLDDCCC): its
 * department (positions 3-4) or its region (2 first characters). Nothing to type: the organiser's
 * own area is the only one that makes sense. '' = no restriction, or no usable approval number.
 */
function bk_scope_code($kind, $tourId)
{
    if ($kind !== 'CD' && $kind !== 'CR') return '';
    // bytes: approval numbers are ASCII letters and digits
    $org = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', bk_org_agrement($tourId)));
    // bytes: same ASCII code
    if (strlen($org) < 4 || !ctype_digit(substr($org, 0, 2))) return '';
    // bytes: same ASCII code
    return $kind === 'CD' ? substr($org, 2, 2) : substr($org, 0, 2);
}

/**
 * SQL fragment of the columns computed by MySQL. `o` = alias of BookingCompetitions.
 *  BcIsOpen  : registration is open right now
 *  BcAllOpen : the registration is open to everyone (its opening reached: the early openings are over)
 */
function bk_comp_calc_sql($alias = '')
{
    $a = $alias !== '' ? "$alias." : '';
    // The organiser typed these times in the competition's local time: compare them with
    // the competition's local "now", identical whatever the page (lib/clock.php).
    $now = bk_local_now_sql("(SELECT ToTimeZone FROM Tournament WHERE ToId = {$a}BcTournament)");
    $win = function ($from, $to) use ($now) {
        return "($from IS NULL OR $from <= $now) AND ($to IS NULL OR $to >= $now)";
    };
    // Opening: the earliest early opening when it comes first (who may register then is checked
    // archer by archer, bk_comp_archer_blocked).
    $from = bk_comp_from_sql($alias);
    $general = $win($from, "{$a}BcOpenTo");
    // Open = at least one departure open. At level 3 a departure may be closed or carry its own
    // dates (lib/sessionrules.php; "opens once another one is full" counts as open here,
    // the exact state is computed per departure). A competition without any departure yet
    // follows the general period.
    $open = $general;
    if (bk_session_rules_ready()) {
        $noSes = "NOT EXISTS (SELECT 1 FROM Session WHERE SesTournament = {$a}BcTournament AND SesType = 'Q')";
        // Start of a departure: the time of distance 1, else SesDtStart, else the competition's first
        // day at 00:00 (bk_session_start_at, same order).
        // DistanceInformation is joined (one row at most: its primary key) — the start is read six
        // times below.
        $start = "COALESCE(IF(DiDay > '0000-00-00', CONCAT(DiDay, ' ', DiStart), NULL),
                    IF(YEAR(SesDtStart) > 1900, SesDtStart, NULL),
                    (SELECT CONCAT(ToWhenFrom, ' 00:00:00') FROM Tournament WHERE ToId = SesTournament))";
        // Opening of the departure: its own, else the competition's (level 3: the earliest of its
        // departures, bk_comp_period_sync), brought forward by the early openings. Closing: its own,
        // else its default limit (an hour before it starts, the eve at 23:59 without a time) — below
        // level 3 the period of the level when earlier. Never once it has started.
        $sesFrom = "COALESCE(BdOpenFrom, {$a}BcOpenFrom)";
        $sesFrom = "IF({$a}BcEarlyFrom IS NOT NULL AND $sesFrom IS NOT NULL AND {$a}BcEarlyFrom < $sesFrom, {$a}BcEarlyFrom, $sesFrom)";
        $limit = "IF(TIME($start) <> '00:00:00', $start - INTERVAL " . intval(BK_ARCHER_CUTOFF_MIN) . " MINUTE, $start - INTERVAL 1 MINUTE)";
        $sesTo = "IF(BdOpenTo IS NOT NULL, BdOpenTo, IF({$a}BcPublishLevel <> 3 AND {$a}BcOpenTo IS NOT NULL AND {$a}BcOpenTo < $limit, {$a}BcOpenTo, $limit))";
        $open = "EXISTS (SELECT 1 FROM Session
                    LEFT JOIN DistanceInformation ON DiTournament = SesTournament AND DiSession = SesOrder
                         AND DiType = 'Q' AND DiDistance = 1
                    LEFT JOIN BookingSessionRules ON {$a}BcPublishLevel = 3
                         AND BdTournament = SesTournament AND BdSession = SesOrder
                    WHERE SesTournament = {$a}BcTournament AND SesType = 'Q' AND COALESCE(BdState, 1) <> 0
                      AND ($sesFrom IS NULL OR $sesFrom <= $now) AND $sesTo >= $now AND $start > $now)
                 OR ($noSes AND $general)";
    }
    return "({$a}BcOpen = 1 AND ($open)) AS BcIsOpen,
            ({$a}BcOpenFrom IS NULL OR {$a}BcOpenFrom <= $now) AS BcAllOpen";
}

/**
 * Does BookingSessionRules exist yet? Asked once per request from the catalogue, which never
 * fails: the open state is computed by every page, some of which may run before the schema of
 * this version (cron, a session started before the update).
 */
function bk_session_rules_ready()
{
    static $ready = null;
    if ($ready === null) {
        $r = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingSessionRules'"));
        $ready = $r && intval($r->n) > 0;
    }
    return $ready;
}

/** Default values of a competition never configured. */
function bk_comp_defaults($tourId)
{
    return (object) array(
        'BcTournament' => intval($tourId),
        'BcOpen' => 0, 'BcOpenFrom' => null, 'BcOpenTo' => null,
        'BcRestrictKind' => '', 'BcRestrictCode' => '', 'BcRestrictTo' => null, 'BcEarlyOpen' => null, 'BcEarlyFrom' => null, 'BcAllowClubs' => null,
        'BcCategories' => null,
        'BcMaxPerClubPerTarget' => 2, 'BcMinClubsPerSession' => 3, 'BcMinTargetsPerSession' => 6,
        'BcPlaceOrder' => null, 'BcPlaceReverse' => '', 'BcLockManual' => '', 'BcSkipLetter' => '', 'BcSkipWith' => '',
        'BcShowAssignment' => 0, 'BcShowGauges' => 1, 'BcAllowScoresheet' => 0,
        'BcWishLetter' => 1, 'BcWishWith' => 1, 'BcWishFree' => 1,
        'BcFee' => '0.00', 'BcPricing' => null, 'BcShopUntil' => null, 'BcExcludeStats' => 0,
        'BcPayInfo' => null, 'BcManualValidation' => 0, 'BcMandate' => null,
        'BcIanseoUrl' => null, 'BcShowProgram' => 0, 'BcShowParticipants' => 0, 'BcShowResults' => 0,
        'BcShowDossard' => 0, 'BcSurvey' => 1, 'BcWaitlist' => 1, 'BcSingleReg' => 0,
        'BcModUntilStart' => 0, 'BcCancelUntilStart' => 0,
        'BcPublishLevel' => 1, 'BcAdvancedBackup' => null, 'BcPayments' => 0, 'BcOfficial' => null, 'BcMoved' => null,
        'BcIsOpen' => 0, 'BcAllOpen' => 1,
    );
}

/**
 * "Detailed" setting columns of a competition — those that level 2 (simple publication) sets
 * by itself, and that are SAVED (snapshot) to be restored when going back to level 3 ("keep
 * but hide").
 */
function bk_comp_advanced_cols()
{
    // BcFee (base fee) is left out ON PURPOSE: a stable effective setting, also typed at level 2
    // ("To finish"), which the snapshot must not put back to its former value when going back
    // to level 3. Only the DETAILED tariff (BcPricing) is set aside by level 2, then restored.
    // BcMandate too: the invitation has its own page, whatever the level (1.26.0).
    return array('BcOpen', 'BcOpenFrom', 'BcOpenTo', 'BcRestrictKind', 'BcRestrictCode', 'BcRestrictTo', 'BcEarlyOpen', 'BcEarlyFrom', 'BcAllowClubs', 'BcCategories',
        'BcMaxPerClubPerTarget', 'BcMinClubsPerSession', 'BcMinTargetsPerSession', 'BcShowAssignment', 'BcShowGauges', 'BcAllowScoresheet',
        'BcWishLetter', 'BcWishWith', 'BcWishFree', 'BcPricing', 'BcManualValidation',
        'BcIanseoUrl', 'BcShowProgram', 'BcShowParticipants', 'BcShowResults',
        'BcShowDossard', 'BcSurvey', 'BcWaitlist', 'BcPayInfo', 'BcShopUntil', 'BcSingleReg',
        'BcModUntilStart', 'BcCancelUntilStart', 'BcRankRules');
}

/**
 * Address of the ianseo.net page of a competition — REBUILT, never typed.
 *
 * `Tournament.ToOnlineId` is the identifier given by ianseo.net together with the publication
 * codes (core: `CheckCredentials`); 0 = the competition is not published there, so no page
 * exists. Format taken from a competition really published (F26WFT1 → toId 27215). Returns
 * '' when there is nothing to offer.
 */
function bk_ianseo_url($tourId)
{
    static $memo = array();   // set by the core's publication, never during a request of the module
    $tourId = intval($tourId);
    if (!isset($memo[$tourId])) {
        $r = safe_fetch(safe_r_sql("SELECT ToOnlineId FROM Tournament WHERE ToId = " . $tourId));
        $id = $r ? intval($r->ToOnlineId) : 0;
        $memo[$tourId] = $id > 0 ? 'https://www.ianseo.net/Details.php?toId=' . $id : '';
    }
    return $memo[$tourId];
}

/**
 * Read cache of a page's DISPLAY. A page that lists several competitions asks the same things
 * again and again (setup, departures, first day) — up to four times per competition. Once every
 * write of the request is done (POST handled, waiting list served), the page calls
 * bk_rcache_scope(true): from then on the functions below answer each question once.
 *
 * Off by default, and only switched on by a page, never by a library: the departures carry the
 * places taken, and a registration written after a cached read would see a place still free.
 * Switching it on or off empties it. Each caller gets its own copy (objects cloned): a caller
 * that changes a field of its row changes nothing for the next one.
 */
function bk_rcache_scope($on = null)
{
    static $scope = false;
    if ($on !== null) {
        $scope = (bool) $on;
        bk_rcache(null);
    }
    return $scope;
}

/** $fn() once per $key while the display scope is on; $fn() every time otherwise. */
function bk_rcache($key, $fn = null)
{
    static $cache = array();
    if ($key === null) { $cache = array(); return null; }
    if (!bk_rcache_scope()) return $fn();
    if (!array_key_exists($key, $cache)) $cache[$key] = $fn();
    return bk_rcache_copy($cache[$key]);
}

/** Copy of a cached value: objects cloned, arrays copied element by element (keys kept). */
function bk_rcache_copy($v)
{
    if (is_object($v)) return clone $v;
    if (is_array($v)) return array_map('bk_rcache_copy', $v);
    return $v;
}

/** Setup of a competition (defaults if never saved). */
function bk_comp_config($tourId)
{
    bk_schema();
    $tourId = intval($tourId);
    return bk_rcache('config|' . $tourId, function () use ($tourId) {
        $q = safe_r_sql("SELECT *, " . bk_comp_calc_sql() . "
            FROM BookingCompetitions WHERE BcTournament = $tourId");
        $r = safe_fetch($q);
        return $r ?: bk_comp_defaults($tourId);
    });
}

/** First day of a competition, 'YYYY-MM-DD…' as stored ('' when the competition is gone). */
function bk_tour_when_from($tourId)
{
    $tourId = intval($tourId);
    return bk_rcache('whenfrom|' . $tourId, function () use ($tourId) {
        $t = safe_fetch(safe_r_sql("SELECT ToWhenFrom FROM Tournament WHERE ToId = $tourId"));
        return $t ? (string) $t->ToWhenFrom : null;
    });
}

/* ------------------------------------------------------------------ */
/* "Copy from…" — take the setup of another competition               */
/* ------------------------------------------------------------------ */

/**
 * SQL fragment limiting the competitions ACCESSIBLE to the current organiser (on the
 * Tournament alias $alias). Reads AUTH's session convention (no hard dependency): without
 * AUTH, or server administrator → everything; otherwise the AUTH_COMP list (exact codes or
 * LIKE patterns). Safe fallback: no access.
 */
function bk_copy_access_where($alias = '')
{
    $a = $alias !== '' ? "$alias." : '';
    if (empty($_SESSION['AUTH_ENABLE'])) return '1=1';     // localhost / single organiser
    if (!empty($_SESSION['AUTH_ROOT']))  return '1=1';     // server administrator (free field)
    $comp = $_SESSION['AUTH_COMP'] ?? array();
    if (!is_array($comp) || !$comp) return '1=0';
    $ors = array();
    foreach ($comp as $c) {
        $c = (string) $c;
        if ($c === '') continue;
        $ors[] = (strpos($c, '%') !== false || strpos($c, '_') !== false)
            ? "{$a}ToCode LIKE " . StrSafe_DB($c)
            : "{$a}ToCode = " . StrSafe_DB($c);
    }
    return $ors ? '(' . implode(' OR ', $ors) . ')' : '1=0';
}

/** Is the current organiser the server administrator? ("Copy" source = free field). */
function bk_copy_is_admin()
{
    return !empty($_SESSION['AUTH_ENABLE']) && !empty($_SESSION['AUTH_ROOT']);
}

/** Accessible competitions with a booking setup, except the current one. */
function bk_copy_sources($currentTour)
{
    bk_schema();
    $currentTour = intval($currentTour);
    $rs = safe_r_sql("SELECT ToId, ToCode, ToName, ToWhenFrom
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
        WHERE ToId <> $currentTour AND " . bk_copy_access_where() . "
        ORDER BY ToWhenFrom DESC, ToName LIMIT 500");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/**
 * Resolves a free entry of the administrator (competition code, or numeric id) to an
 * accessible ToId with a booking setup. Returns the id, or 0.
 */
function bk_copy_resolve($input, $currentTour)
{
    $input = trim((string) $input);
    if ($input === '') return 0;
    $currentTour = intval($currentTour);
    $where = bk_copy_access_where();
    if (ctype_digit($input)) {
        $r = safe_fetch(safe_r_sql("SELECT ToId FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
            WHERE ToId = " . intval($input) . " AND ToId <> $currentTour AND $where"));
        if ($r) return intval($r->ToId);
    }
    $r = safe_fetch(safe_r_sql("SELECT ToId FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
        WHERE ToCode = " . StrSafe_DB($input) . " AND ToId <> $currentTour AND $where
        ORDER BY ToWhenFrom DESC LIMIT 1"));
    return $r ? intval($r->ToId) : 0;
}

/**
 * Copies the booking setup of $srcTour to $destTour. REPLACES the settings (publication
 * level, registration, visibility, tariff, mandate, food & shop, field constraints). DATES keep
 * the same OFFSET from the start date. Not copied: identity (BcCode), geocoding (by venue), the
 * ianseo.net link and the official mark (each competition's own), the LOGOS — only the mandate's "which logos"
 * boxes are —, the openings of the food & shop, the registry and the judges (opened by hand).
 * $staff: also the licensed volunteers with their rights (shp_copy_staff), decided by this organiser.
 * Returns false, or the number of volunteers added (0 included: compare with === false).
 */
function bk_comp_copy_from($destTour, $srcTour, $staff = false)
{
    bk_schema();
    $destTour = intval($destTour); $srcTour = intval($srcTour);
    if ($destTour <= 0 || $srcTour <= 0 || $destTour === $srcTour) return false;

    $src = safe_fetch(safe_r_sql("SELECT BcTournament, ToWhenFrom AS SrcStart
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament WHERE BcTournament = $srcTour"));
    if (!$src) return false;                                   // the source has no booking setup
    $dst = safe_fetch(safe_r_sql("SELECT ToWhenFrom FROM Tournament WHERE ToId = $destTour"));
    if (!$dst) return false;

    safe_w_sql("INSERT IGNORE INTO BookingCompetitions (BcTournament) VALUES ($destTour)");

    $ss = StrSafe_DB($src->SrcStart);
    $ds = StrSafe_DB($dst->ToWhenFrom);
    // Same offset from the start date (e.g. "opens 30 days before, closes 2 days before").
    $remap = function ($col) use ($ss, $ds) {
        return "IF(s.$col IS NULL, NULL, DATE_ADD($ds, INTERVAL TIMESTAMPDIFF(SECOND, $ss, s.$col) SECOND))";
    };

    safe_w_sql("UPDATE BookingCompetitions d INNER JOIN BookingCompetitions s ON s.BcTournament = $srcTour SET
        d.BcOpen = s.BcOpen, d.BcPublishLevel = s.BcPublishLevel, d.BcAdvancedBackup = s.BcAdvancedBackup,
        d.BcOpenFrom = " . $remap('BcOpenFrom') . ", d.BcOpenTo = " . $remap('BcOpenTo') . ",
        d.BcRestrictKind = '', d.BcRestrictCode = '', d.BcRestrictTo = NULL, d.BcAllowClubs = s.BcAllowClubs,
        d.BcMaxPerClubPerTarget = s.BcMaxPerClubPerTarget, d.BcMinClubsPerSession = s.BcMinClubsPerSession,
        d.BcMinTargetsPerSession = s.BcMinTargetsPerSession, d.BcPlaceOrder = s.BcPlaceOrder, d.BcPlaceReverse = s.BcPlaceReverse, d.BcLockManual = s.BcLockManual,
        d.BcShowAssignment = s.BcShowAssignment, d.BcShowGauges = s.BcShowGauges, d.BcAllowScoresheet = s.BcAllowScoresheet,
        d.BcFee = s.BcFee, d.BcWishLetter = s.BcWishLetter, d.BcWishWith = s.BcWishWith, d.BcWishFree = s.BcWishFree,
        d.BcSkipLetter = s.BcSkipLetter, d.BcSkipWith = s.BcSkipWith,
        d.BcPricing = s.BcPricing, d.BcShopUntil = " . $remap('BcShopUntil') . ", d.BcExcludeStats = s.BcExcludeStats,
        d.BcPayInfo = s.BcPayInfo, d.BcManualValidation = s.BcManualValidation, d.BcMandate = s.BcMandate,
        d.BcShowProgram = s.BcShowProgram,
        d.BcShowParticipants = s.BcShowParticipants, d.BcShowResults = s.BcShowResults,
        d.BcShowDossard = s.BcShowDossard, d.BcSurvey = s.BcSurvey, d.BcWaitlist = s.BcWaitlist,
        d.BcSingleReg = s.BcSingleReg, d.BcPayments = s.BcPayments, d.BcCategories = s.BcCategories,
        d.BcModUntilStart = s.BcModUntilStart, d.BcCancelUntilStart = s.BcCancelUntilStart,
        d.BcRankRules = s.BcRankRules
        WHERE d.BcTournament = $destTour");

    // Early openings: their dates moved by the same offset (JSON, hence here).
    $er = safe_fetch(safe_r_sql("SELECT BcEarlyOpen FROM BookingCompetitions WHERE BcTournament = $srcTour"));
    $shift = strtotime((string) $dst->ToWhenFrom) - strtotime((string) $src->SrcStart);
    $early = array();
    $first = '';
    foreach (bk_early_rules($er) as $r) {
        $r['f'] = date('Y-m-d H:i:s', strtotime($r['f']) + $shift);
        if ($first === '' || $r['f'] < $first) $first = $r['f'];
        $early[] = $r;
    }
    safe_w_sql("UPDATE BookingCompetitions SET BcEarlyOpen = " . ($early ? StrSafe_DB(json_encode($early, JSON_UNESCAPED_SLASHES)) : 'NULL')
        . ", BcEarlyFrom = " . ($first === '' ? 'NULL' : StrSafe_DB($first)) . " WHERE BcTournament = $destTour");

    // Dates and waiting rules of each departure, its own dates moved by the same offset; then the
    // competition's own period follows them (lib/sessionrules.php). A departure locked on the source
    // is not on the new competition (user's rule: a new one starts by following its dates).
    $shiftCol = function ($col) use ($ss, $ds) {
        return "IF($col IS NULL, NULL, DATE_ADD($ds, INTERVAL TIMESTAMPDIFF(SECOND, $ss, $col) SECOND))";
    };
    safe_w_sql("DELETE FROM BookingSessionRules WHERE BdTournament = $destTour");
    safe_w_sql("INSERT INTO BookingSessionRules (BdTournament, BdSession, BdState, BdAfterSes, BdOpenFrom, BdOpenTo, BdModUntil, BdCancelUntil, BdWaitAll, BdAutoAfter)
        SELECT $destTour, BdSession, IF(BdState = 0, 1, BdState), BdAfterSes, " . $shiftCol('BdOpenFrom') . ", " . $shiftCol('BdOpenTo') . ",
            " . $shiftCol('BdModUntil') . ", " . $shiftCol('BdCancelUntil') . ", BdWaitAll, BdAutoAfter
        FROM BookingSessionRules WHERE BdTournament = $srcTour");
    require_once __DIR__ . '/sessionrules.php';
    bk_session_rules($destTour, true);
    bk_comp_period_sync($destTour);

    bk_comp_copy_shop($destTour, $srcTour);
    bk_comp_copy_caps($destTour, $srcTour);
    if (!$staff) return 0;
    // After the shop: the rights on a stand follow the stands just copied.
    require_once dirname(__DIR__, 2) . '/shop/lib/copy.php';
    return shp_copy_staff($destTour, $srcTour, shp_staff_by());
}

/**
 * Copies the points of sale (settings, stands, catalogue — AUTH/shop, which replaced the shop of
 * the online registration) when the source has some. The destination's are REPLACED, which the
 * shop refuses once the destination has orders: then nothing is copied. Returns the number of
 * products copied.
 */
function bk_comp_copy_shop($destTour, $srcTour)
{
    require_once dirname(__DIR__, 2) . '/shop/lib/copy.php';
    shp_schema();
    if (!safe_fetch(safe_r_sql("SELECT SdId FROM ShopStands WHERE SdTournament = " . intval($srcTour) . " LIMIT 1"))) return 0;
    $r = shp_copy_from($destTour, $srcTour);
    return empty($r['error']) ? intval($r['products']) : 0;
}

/**
 * Copies the field constraints. Distances = metres (portable). The FACES are mapped again BY
 * NAME (TfName): TfId values do not carry from one competition to another. A face missing at
 * the destination is skipped. REPLACES the existing constraints.
 */
function bk_comp_copy_caps($destTour, $srcTour)
{
    $destTour = intval($destTour); $srcTour = intval($srcTour);
    $srcName = array();                          // TfId (source) => TfName
    $rs = safe_r_sql("SELECT TfId, TfName FROM TargetFaces WHERE TfTournament = $srcTour");
    while ($r = safe_fetch($rs)) $srcName[(string) $r->TfId] = trim((string) $r->TfName);
    $destByName = array();                       // TfName => TfId (destination)
    $rs = safe_r_sql("SELECT TfId, TfName FROM TargetFaces WHERE TfTournament = $destTour");
    while ($r = safe_fetch($rs)) { $n = trim((string) $r->TfName); if ($n !== '' && !isset($destByName[$n])) $destByName[$n] = (string) $r->TfId; }

    $caps = array();
    $rs = safe_r_sql("SELECT * FROM BookingTargetCaps WHERE BtTournament = $srcTour");
    while ($r = safe_fetch($rs)) $caps[] = $r;

    safe_w_sql("DELETE FROM BookingTargetCaps WHERE BtTournament = $destTour");
    foreach ($caps as $c) {
        $ids = array();
        foreach (array_filter(explode(',', (string) $c->BtFaces), 'strlen') as $fid) {
            $name = $srcName[(string) intval($fid)] ?? '';
            if ($name !== '' && isset($destByName[$name])) $ids[] = $destByName[$name];
        }
        $faces = implode(',', array_values(array_unique($ids)));
        safe_w_sql("INSERT INTO BookingTargetCaps (BtTournament, BtSession, BtTarget, BtDistances, BtDistDef, BtDistMin, BtDistMax, BtFaces)
            VALUES ($destTour, " . intval($c->BtSession) . ", " . intval($c->BtTarget) . ", "
            . StrSafe_DB($c->BtDistances) . ", " . intval($c->BtDistDef) . ", "
            . intval($c->BtDistMin) . ", " . intval($c->BtDistMax) . ", " . StrSafe_DB($faces) . ")");
    }
    return count($caps);
}

/**
 * Is the competition over? (last day < today). YYYY-MM-DD string comparison, "today"
 * taken in the server's zone (bk_today) — date('Y-m-d') alone gave the UTC date, two
 * hours late every night. A finished competition cannot be registered for, even if its
 * registration window was left open beyond it (organiser's mistake).
 */
function bk_is_finished($toWhenTo)
{
    $d = substr((string) $toWhenTo, 0, 10);   // bytes: an ASCII date
    return $d !== '' && strpos($d, '0000') !== 0 && $d < bk_today();
}

/**
 * Has the competition started? (first day <= today, server's zone like bk_is_finished). From
 * then on an archer neither changes nor cancels a registration: the organiser has them on the
 * targets, whatever the registration window says.
 */
function bk_is_started($toWhenFrom)
{
    $d = substr((string) $toWhenFrom, 0, 10);   // bytes: an ASCII date
    return $d !== '' && strpos($d, '0000') !== 0 && $d <= bk_today();
}

/** Same, from a competition id (reads ToWhenFrom). */
function bk_comp_started($tourId)
{
    $rs = safe_r_sql("SELECT ToWhenFrom FROM Tournament WHERE ToId = " . intval($tourId));
    $r = safe_fetch($rs);
    return $r ? bk_is_started($r->ToWhenFrom) : false;
}

/** Same, from a competition id (reads ToWhenTo). */
function bk_comp_finished($tourId)
{
    $rs = safe_r_sql("SELECT ToWhenTo FROM Tournament WHERE ToId = " . intval($tourId));
    $r = safe_fetch($rs);
    return $r ? bk_is_finished($r->ToWhenTo) : false;
}

/** Saves the setup. $in: values already checked by the caller. */
function bk_comp_save($tourId, $in)
{
    bk_schema();
    $tourId = intval($tourId);

    $dt = function ($v) {
        $v = trim((string) $v);
        return $v === '' ? 'NULL' : StrSafe_DB(str_replace('T', ' ', $v));
    };

    $set = "BcOpen = "        . (empty($in['open']) ? 0 : 1)
        . ", BcRestrictKind = '', BcRestrictCode = '', BcRestrictTo = NULL"
        . ", BcMaxPerClubPerTarget = " . max(1, min(20, intval($in['max_club'] ?? 2)))
        . ", BcMinClubsPerSession = "  . max(1, min(50, intval($in['min_clubs'] ?? 3)))
        . ", BcMinTargetsPerSession = " . max(0, min(50, intval($in['min_targets'] ?? 6)))
        . ", BcShowGauges = "      . (empty($in['show_gauges']) ? 0 : 1)
        . ", BcAllowScoresheet = " . (empty($in['scoresheet']) ? 0 : 1)
        . ", BcExcludeStats = " . (empty($in['exclude_stats']) ? 0 : 1)
        . ", BcFee = " . StrSafe_DB(number_format((float) str_replace(',', '.', (string) ($in['fee'] ?? 0)), 2, '.', ''));

    // The competition's own period: at level 3 it follows its departures (bk_comp_period_sync).
    if (array_key_exists('from', $in)) $set .= ", BcOpenFrom = " . $dt($in['from']) . ", BcOpenTo = " . $dt($in['to'] ?? '');
    // Registration limited to some clubs, departments or regions: codes checked by bk_agr_check().
    if (array_key_exists('allow_clubs', $in)) {
        $set .= ", BcAllowClubs = " . (trim((string) $in['allow_clubs']) === '' ? 'NULL' : StrSafe_DB(trim((string) $in['allow_clubs'])));
    }
    // Early openings: JSON already checked by bk_early_clean(), with their earliest date.
    if (array_key_exists('early', $in)) {
        $json = trim((string) $in['early']);
        $set .= ", BcEarlyOpen = " . ($json === '' ? 'NULL' : StrSafe_DB($json))
              . ", BcEarlyFrom = " . $dt($json === '' ? '' : ($in['early_from'] ?? ''));
    }
    // ianseo.net link: the organiser no longer types an address, they only decide to show it
    // — the column is a DERIVED value, rebuilt at every save from ToOnlineId. Useful effect: a
    // competition imported again under another online id corrects itself at the first save.
    if (array_key_exists('ianseo_present', $in)) {
        $u = empty($in['show_ianseo']) ? '' : bk_ianseo_url($tourId);
        $set .= ", BcIanseoUrl = " . ($u === '' ? 'NULL' : StrSafe_DB($u));
    }
    // Official ianseo documents offered to the archers (opt-in), written only when the caller
    // showed the boxes (competition.php).
    if (array_key_exists('docs_present', $in)) {
        $set .= ", BcShowProgram = "      . (empty($in['show_program']) ? 0 : 1)
              . ", BcShowParticipants = " . (empty($in['show_participants']) ? 0 : 1)
              . ", BcShowResults = "      . (empty($in['show_results']) ? 0 : 1)
              . ", BcShowDossard = "      . (empty($in['show_dossard']) ? 0 : 1);
    }
    // Satisfaction survey: written only when the caller showed the checkbox (level 3).
    if (array_key_exists('survey', $in)) {
        $set .= ", BcSurvey = " . (empty($in['survey']) ? 0 : 1);
    }
    // One registration per archer: same rule.
    if (array_key_exists('single_reg', $in)) {
        $set .= ", BcSingleReg = " . (empty($in['single_reg']) ? 0 : 1);
    }

    // Detailed tariff: JSON already normalised by the caller, or NULL (single fee).
    if (array_key_exists('pricing', $in)) {
        $json = trim((string) $in['pricing']);
        $set .= ", BcPricing = " . ($json === '' ? 'NULL' : StrSafe_DB($json));
    }
    // Payment methods: JSON already built by the caller, or NULL (none).
    if (array_key_exists('payinfo', $in)) {
        $json = trim((string) $in['payinfo']);
        $set .= ", BcPayInfo = " . ($json === '' ? 'NULL' : StrSafe_DB($json));
    }
    // Minimum scores or ranks (lib/minima.php): JSON already cleaned by bk_mn_clean(), or NULL.
    if (array_key_exists('rank_rules', $in)) {
        $json = trim((string) $in['rank_rules']);
        $set .= ", BcRankRules = " . ($json === '' ? 'NULL' : StrSafe_DB($json));
    }
    // Categories closed to online registration: written only when the grid was there (level 3).
    if (array_key_exists('cat_forbid', $in)) {
        $list = bk_cat_clean($tourId, $in['cat_forbid']);
        $set .= ", BcCategories = " . ($list === '' ? 'NULL' : StrSafe_DB($list));
    }

    safe_w_sql("INSERT INTO BookingCompetitions SET BcTournament = $tourId, $set
        ON DUPLICATE KEY UPDATE $set");
    bk_cat_map($tourId, true);
}

/* ------------------------------------------------------------------ */
/* Categories open to online registration (level 3, Restrictions)      */
/* ------------------------------------------------------------------ */

/**
 * Categories closed to online registration (user's choice, 2026-10-14), departure by departure
 * (2026-10-15): a championship for some categories only, even when others share their distances
 * and faces, or the youth on one departure only.
 * BcCategories holds {"<SesOrder>": "DIV|CLS,…"} of the FORBIDDEN ones; a departure absent from it
 * (one added later) is open to all, NULL: everything open. A plain "DIV|CLS,…" list (first
 * version, one grid for the competition) stands for every departure.
 * Returns [SesOrder => ['DIV|CLS' => true]] for every departure of the competition.
 * Applied where the categories offered to an archer are computed (bk_reg_divisions,
 * bk_reg_classes, bk_reg_blocked): registration, club mate, waiting list. Never to what the
 * organiser enters in ianseo, nor to a re-import.
 */
function bk_cat_map($tourId, $fresh = false)
{
    static $cache = array();
    $tourId = intval($tourId);
    if (!$fresh && isset($cache[$tourId])) return $cache[$tourId];
    $rs = safe_r_sql("SELECT BcCategories FROM BookingCompetitions WHERE BcTournament = $tourId", false, true);
    $r = $rs ? safe_fetch($rs) : null;
    return $cache[$tourId] = bk_cat_decode($tourId, $r->BcCategories ?? '');
}

/** Departures (SesOrder) of a competition, those the grid is set for. */
function bk_cat_sessions($tourId)
{
    $out = array();
    $rs = safe_r_sql("SELECT SesOrder FROM Session WHERE SesTournament = " . intval($tourId) . " AND SesType = 'Q' ORDER BY SesOrder");
    while ($r = safe_fetch($rs)) $out[] = intval($r->SesOrder);
    return $out;
}

/** A value of BcCategories → [SesOrder => ['DIV|CLS' => true]] for every departure of the competition. */
function bk_cat_decode($tourId, $raw)
{
    $raw = trim((string) $raw);
    $per = null;
    if (strpos($raw, '{') === 0) {
        $per = json_decode($raw, true);
        if (!is_array($per)) $per = array();   // unreadable: everything open rather than a wrong grid
    }
    $out = array();
    foreach (bk_cat_sessions($tourId) as $o) $out[$o] = bk_cat_parse($per === null ? $raw : ($per[$o] ?? ''));
    return $out;
}

/**
 * Categories closed on a departure — ['DIV|CLS' => true]. $session 0, before a departure is
 * chosen: those closed on EVERY departure (a bow or a category open on one departure at least is
 * still offered; the departures closed to it are then greyed).
 */
function bk_cat_forbidden($tourId, $session = 0)
{
    $map = bk_cat_map($tourId);
    $session = intval($session);
    if ($session) return $map[$session] ?? array();
    $out = null;
    foreach ($map as $set) $out = $out === null ? $set : array_intersect_key($out, $set);
    return $out ?? array();
}

/** "DIV|CLS,…" → ['DIV|CLS' => true]. */
function bk_cat_parse($list)
{
    $out = array();
    foreach (explode(',', (string) $list) as $k) {
        $k = trim($k);
        if ($k !== '' && strpos($k, '|') !== false) $out[$k] = true;
    }
    return $out;
}

/** Is this category (bow, class) open to online registration — on this departure, or ($session 0) on one at least? */
function bk_cat_allowed($tourId, $division, $class, $session = 0)
{
    return !isset(bk_cat_forbidden($tourId, $session)[(string) $division . '|' . (string) $class]);
}

/**
 * The grid of the categories of a competition: the divisions of athletes (rows), their classes
 * (columns), each pair valid when the class takes this division (ClDivisionsAllowed, as the core),
 * and allowed or not. ['divs' => [[id, label]], 'classes' => [[id, label]], 'cells' => [DIV => [CLS => allowed]]]
 */
function bk_cat_grid($tourId, $forbidden = null)
{
    $tourId = intval($tourId);
    $divs = $classes = $cells = array();
    $rs = safe_r_sql("SELECT DivId, DivDescription FROM Divisions WHERE DivTournament = $tourId AND DivAthlete = 1 ORDER BY DivViewOrder, DivId");
    while ($r = safe_fetch($rs)) $divs[] = array((string) $r->DivId, (string) $r->DivDescription);
    $allowedDivs = array();
    $rs = safe_r_sql("SELECT ClId, ClDescription, ClDivisionsAllowed FROM Classes WHERE ClTournament = $tourId AND ClAthlete = 1 ORDER BY ClViewOrder, ClId");
    while ($r = safe_fetch($rs)) {
        $classes[] = array((string) $r->ClId, (string) $r->ClDescription);
        $a = trim((string) $r->ClDivisionsAllowed);
        $allowedDivs[(string) $r->ClId] = $a === '' ? null : array_map('trim', explode(',', $a));
    }
    // $forbidden: the set of a departure, or a list to show instead of the effective one; null:
    // the categories closed on every departure.
    if ($forbidden === null) $forbidden = bk_cat_forbidden($tourId);
    elseif (!is_array($forbidden)) $forbidden = bk_cat_parse($forbidden);
    foreach ($divs as $d) {
        foreach ($classes as $c) {
            $ok = $allowedDivs[$c[0]] === null || in_array($d[0], $allowedDivs[$c[0]], true);
            if ($ok) $cells[$d[0]][$c[0]] = !isset($forbidden[$d[0] . '|' . $c[0]]);
        }
    }
    return array('divs' => $divs, 'classes' => $classes, 'cells' => $cells);
}

/**
 * Forbidden categories sent by the page — [SesOrder => "DIV|CLS,…"], or one list for every
 * departure — → the value of BcCategories: the valid pairs and departures of the competition
 * only, the departures left open omitted; '' when everything is open.
 */
function bk_cat_clean($tourId, $in)
{
    $grid = bk_cat_grid($tourId, array());
    $out = array();
    foreach (bk_cat_sessions($tourId) as $o) {
        $list = is_array($in) ? (string) ($in[$o] ?? '') : (string) $in;
        $set = array();
        foreach (explode(',', $list) as $k) {
            $p = explode('|', trim($k));
            if (count($p) === 2 && isset($grid['cells'][$p[0]][$p[1]])) $set[$p[0] . '|' . $p[1]] = true;
        }
        if ($set) $out[$o] = implode(',', array_keys($set));
    }
    return $out ? json_encode($out, JSON_FORCE_OBJECT) : '';
}

/* ------------------------------------------------------------------ */
/* Publication level (bar of 3 levels)                                 */
/* ------------------------------------------------------------------ */

/** Snapshot of the detailed columns of a setup (for BcAdvancedBackup). */
function bk_comp_snapshot($cfg)
{
    $out = array();
    foreach (bk_comp_advanced_cols() as $c) {
        $out[$c] = is_object($cfg) ? ($cfg->$c ?? null) : ($cfg[$c] ?? null);
    }
    return $out;
}

/** Restores the detailed columns from a snapshot. */
function bk_comp_restore($tourId, $snap)
{
    if (!is_array($snap)) return;
    $parts = array();
    foreach (bk_comp_advanced_cols() as $c) {
        if (!array_key_exists($c, $snap)) continue;
        $v = $snap[$c];
        $parts[] = "$c = " . ($v === null ? 'NULL' : StrSafe_DB((string) $v));
    }
    if ($parts) {
        safe_w_sql("UPDATE BookingCompetitions SET " . implode(', ', $parts)
            . " WHERE BcTournament = " . intval($tourId));
    }
}

/**
 * Are the payments and the shop in use? Always on a competition open on this server (levels
 * 2 and 3); on a closed one (level 1, ianseo imports only) when the organiser ticked it.
 */
function bk_comp_payments_on($cfg)
{
    return intval($cfg->BcPublishLevel ?? 1) >= 2 || !empty($cfg->BcPayments);
}

/**
 * Writes settings that are edited outside level 3 (tariffs and payment methods of a closed
 * competition, shop deadline): the columns, and the level-2 snapshot when there is one —
 * otherwise going back to the detailed settings would restore the older values over them.
 */
function bk_comp_set_effective($tourId, $cols)
{
    $tourId = intval($tourId);
    if (!$cols) return;
    safe_w_sql("INSERT INTO BookingCompetitions (BcTournament) VALUES ($tourId) ON DUPLICATE KEY UPDATE BcTournament = BcTournament");
    $parts = array();
    foreach ($cols as $c => $v) $parts[] = "$c = " . ($v === null ? 'NULL' : StrSafe_DB((string) $v));
    safe_w_sql("UPDATE BookingCompetitions SET " . implode(', ', $parts) . " WHERE BcTournament = $tourId");
    $r = safe_fetch(safe_r_sql("SELECT BcAdvancedBackup FROM BookingCompetitions WHERE BcTournament = $tourId"));
    $snap = $r ? json_decode((string) $r->BcAdvancedBackup, true) : null;
    if (!is_array($snap)) return;
    foreach ($cols as $c => $v) if (array_key_exists($c, $snap)) $snap[$c] = $v;
    safe_w_sql("UPDATE BookingCompetitions SET BcAdvancedBackup = "
        . StrSafe_DB(json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . " WHERE BcTournament = $tourId");
}

/**
 * Applies the AUTO values of level 2 (simple publication): open from now to the end date
 * (included), no geographic restriction, automatic validation, base fee only, everything
 * visible and every document. Placement rules take the federal values (2 archers per club per
 * target, 3 clubs per departure). The invitation needs nothing here (bk_mandate_visible).
 */
function bk_comp_apply_auto($tourId)
{
    $tourId = intval($tourId);
    $t = safe_fetch(safe_r_sql("SELECT ToWhenTo, DATE_FORMAT(" . bk_local_now_sql()
        . ", '%Y-%m-%d %H:%i:%s') AS LocalNow FROM Tournament WHERE ToId = $tourId"));
    // bytes: ASCII dates.
    $end = ($t && substr((string) $t->ToWhenTo, 0, 4) > '0000')
        ? substr((string) $t->ToWhenTo, 0, 10) . ' 23:59:59' : '';
    // "Open from now", in the competition's local time like every other window time.
    $now = ($t && $t->LocalNow) ? (string) $t->LocalNow
        : (new DateTime('now', bk_server_tz()))->format('Y-m-d H:i:s');

    $set = "BcOpen = 1"
        . ", BcOpenFrom = " . StrSafe_DB($now)
        . ", BcOpenTo = " . ($end === '' ? 'NULL' : StrSafe_DB($end))
        . ", BcRestrictKind = '', BcRestrictCode = '', BcRestrictTo = NULL, BcEarlyOpen = NULL, BcEarlyFrom = NULL, BcAllowClubs = NULL, BcCategories = NULL"
        . ", BcManualValidation = 0"
        . ", BcMaxPerClubPerTarget = 2, BcMinClubsPerSession = 3, BcMinTargetsPerSession = 6"
        . ", BcShowGauges = 1, BcShowAssignment = 1, BcAllowScoresheet = 1"
        . ", BcShowProgram = 1, BcShowParticipants = 1, BcShowResults = 1, BcShowDossard = 1"
        . ", BcSurvey = 1"   // survey always offered at level 2: only level 3 can switch it off
        . ", BcWaitlist = 1" // same for the waiting list
        . ", BcSingleReg = 0" // and the limit to one registration (departure rules: level 3 only)
        . ", BcModUntilStart = 0, BcCancelUntilStart = 0" // changes and cancellations: the defaults
        // ianseo.net link offered when the competition is published there; nothing to show
        // otherwise. Rebuilt, as everywhere, from ToOnlineId.
        . ", BcIanseoUrl = " . (($u = bk_ianseo_url($tourId)) === '' ? 'NULL' : StrSafe_DB($u))
        . ", BcWishLetter = 1, BcWishWith = 1, BcWishFree = 1"
        . ", BcPricing = NULL, BcExcludeStats = 0"
        . ", BcRankRules = NULL";  // minima: level 3 only
    safe_w_sql("UPDATE BookingCompetitions SET $set WHERE BcTournament = $tourId");
}

/**
 * Changes the publication level and applies the transition:
 *  - 1: private (BcOpen=0, nothing left on the archer side);
 *  - 2: simple → snapshot of the detailed settings (if not done yet), then the AUTO values;
 *  - 3: detailed → restores the snapshot (if any) and empties it (the detailed settings of
 *       the form are then written by bk_comp_save).
 * The columns stay the EFFECTIVE setup read everywhere; BcAdvancedBackup keeps the detailed
 * settings while at level 2.
 */
function bk_comp_set_level($tourId, $level)
{
    bk_schema();
    $tourId = intval($tourId);
    $level  = in_array(intval($level), array(1, 2, 3), true) ? intval($level) : 1;

    // Make sure the row exists (changing nothing when it already does).
    safe_w_sql("INSERT INTO BookingCompetitions (BcTournament) VALUES ($tourId)
        ON DUPLICATE KEY UPDATE BcTournament = BcTournament");

    $cur = bk_comp_config($tourId);
    $hasBackup = trim((string) ($cur->BcAdvancedBackup ?? '')) !== '';

    if ($level == 2) {
        if (!$hasBackup) {
            $snap = json_encode(bk_comp_snapshot($cur), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            safe_w_sql("UPDATE BookingCompetitions SET BcAdvancedBackup = " . StrSafe_DB($snap)
                . " WHERE BcTournament = $tourId");
        }
        bk_comp_apply_auto($tourId);
        safe_w_sql("UPDATE BookingCompetitions SET BcPublishLevel = 2 WHERE BcTournament = $tourId");
    } elseif ($level == 3) {
        if ($hasBackup) {
            bk_comp_restore($tourId, json_decode($cur->BcAdvancedBackup, true));
            safe_w_sql("UPDATE BookingCompetitions SET BcAdvancedBackup = NULL WHERE BcTournament = $tourId");
        }
        // Level 3 is published, like level 2: BcOpen used to be left at the 0 of level 1 until the
        // form was saved once, so a competition without dates stayed closed although the page
        // says "without a date, registration is open from now on".
        safe_w_sql("UPDATE BookingCompetitions SET BcPublishLevel = 3, BcOpen = 1 WHERE BcTournament = $tourId");
    } else {
        safe_w_sql("UPDATE BookingCompetitions SET BcOpen = 0, BcPublishLevel = 1 WHERE BcTournament = $tourId");
    }
}

/**
 * May an archer of this club register? Returns '' if so, otherwise the reason (displayable):
 *  - the registration limited to some clubs, departments or regions (BcAllowClubs, Restrictions);
 *  - before a departure opens to everyone, only the clubs an early opening already names
 *    (bk_early_club_from). $session: that departure; 0 = any of them (blocked only when none is
 *    open to the club yet).
 *
 * $cfg must carry the computed columns (BcAllOpen), so come from bk_comp_config() or
 * bk_comp_calendar().
 */
function bk_comp_archer_blocked($cfg, $clubCode, $session = 0)
{
    $allow = trim((string) ($cfg->BcAllowClubs ?? ''));
    if ($allow !== '' && !bk_agr_has($allow, $clubCode)) return bk_t('BlockedAgr');
    if (!bk_early_rules($cfg) || (!$session && !empty($cfg->BcAllOpen))) return '';
    require_once __DIR__ . '/sessionrules.php';   // bk_comp_now, bk_comp_period
    $tourId = intval($cfg->BcTournament ?? 0);
    $now = bk_comp_now($tourId);
    if ($now === '') return '';
    $soon = '';
    foreach (bk_comp_period($tourId, $cfg)['ses'] as $o => $d) {
        if ($session && intval($o) !== intval($session)) continue;
        $from = bk_early_club_from($cfg, $clubCode, $d['from']);
        if ($from === '' || $from <= $now) return '';
        if ($soon === '' || $from < $soon) $soon = $from;
    }
    return $soon === '' ? '' : bk_t('BlockedEarly', bk_date_time($soon));
}

/**
 * Competitions shown in the public calendar.
 *
 * Only those PUBLISHED in the calendar (BcOpen=1) — an organiser who published nothing is
 * never there. Competitions OVER are shown as well as the coming ones: it is a real calendar.
 * Registration itself stays guarded apart (window BcIsOpen + competition over + geo/tariff).
 *
 * $filters: ['q' => text, 'from' => date, 'to' => date, 'type' => ToTypeName, 'disc', 'region']
 */
function bk_comp_calendar($filters = array())
{
    bk_schema();
    $w = array('BcOpen = 1');

    if (!empty($filters['q'])) {
        $q = StrSafe_DB('%' . trim($filters['q']) . '%');
        $w[] = "(ToName LIKE $q OR ToWhere LIKE $q OR ToComDescr LIKE $q)";
    }
    if (!empty($filters['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['from'])) {
        $w[] = "ToWhenTo >= " . StrSafe_DB($filters['from']);
    }
    if (!empty($filters['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['to'])) {
        $w[] = "ToWhenFrom <= " . StrSafe_DB($filters['to']);
    }
    if (!empty($filters['type'])) {
        $w[] = "ToTypeName = " . StrSafe_DB($filters['type']);
    }
    if (!empty($filters['disc'])) {
        if ($filters['disc'] === 'para') {
            $w[] = "ToTypeSubRule LIKE '%Para%'";
        } else {
            $types = bk_disc_types($filters['disc']);
            $w[] = $types ? "ToType IN (" . implode(',', array_map('intval', $types)) . ")" : "1=0";
        }
    }
    if (!empty($filters['region']) && preg_match('/^[0-9A-Za-z]{2}$/', (string) $filters['region'])) {
        $w[] = "LEFT(ToCommitee, 2) = " . StrSafe_DB($filters['region']);
    }

    $rs = safe_r_sql("SELECT ToId, ToCode, ToName, ToWhere, ToVenue, ToComDescr, ToCommitee,
                ToWhenFrom, ToWhenTo, ToTypeName, ToType, ToTypeSubRule, ToNumSession,
                BookingCompetitions.*, " . bk_comp_calc_sql() . "
        FROM BookingCompetitions
        INNER JOIN Tournament ON ToId = BcTournament
        WHERE " . implode(' AND ', $w) . "
        ORDER BY ToWhenFrom ASC, ToName ASC");

    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/** Competition types present in the calendar (for the filter). */
function bk_comp_types()
{
    bk_schema();
    $rs = safe_r_sql("SELECT DISTINCT ToTypeName
        FROM BookingCompetitions
        INNER JOIN Tournament ON ToId = BcTournament
        WHERE BcOpen = 1 AND ToTypeName <> ''
        ORDER BY ToTypeName");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r->ToTypeName;
    return $out;
}

/* ------------------------------------------------------------------ */
/* Disciplines (from ToType) & region (prefix of ToCommitee)           */
/* ------------------------------------------------------------------ */

/** Name of the league (region) from its 2-digit code; "Region NN" when unknown. */
function bk_region_name($code)
{
    $known = array('01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13', '35', '36', '37', '38', '39');
    return in_array((string) $code, $known, true) ? bk_t('Region' . $code) : bk_t('RegionN', $code);
}

/**
 * Is the competition overseas (DROM-TOM)? (from the organiser's agreement number, ToCommitee).
 * Mainland leagues go from 01 to 13 (Corsica = 05); overseas ones are ≥ 30 (35 Reunion,
 * 36 French Guiana, 37 Guadeloupe, 38 New Caledonia, 39 Martinique). Only these competitions
 * escape the federal placement rules (few clubs).
 */
function bk_is_dromtom($committee)
{
    $ll = substr(preg_replace('/\D/', '', (string) $committee), 0, 2);   // bytes: digits only
    return $ll !== '' && intval($ll) >= 30;
}

/**
 * Labels of the disciplines (internal key → displayed name). Official federation names — not
 * to be shortened (calendar, "My registrations", mandate).
 */
function bk_disc_labels()
{
    return array(
        'ext'       => bk_t('DiscExt'),
        'salle'     => bk_t('DiscIndoor'),
        'campagne'  => bk_t('DiscField'),
        'nature'    => bk_t('DiscNature'),
        '3d'        => bk_t('Disc3d'),
        'run'       => bk_t('DiscRun'),
        'beursault' => bk_t('DiscBeursault'),
    );
}

/** ianseo types (ToType) covered by a discipline — to filter the calendar. */
function bk_disc_types($key)
{
    $m = array(
        'ext'       => array(1, 2, 3, 4, 5),      // outdoor / FITA / 70 m
        'salle'     => array(6, 7, 8),            // indoor 18 m, 25 m, 25 m + 18 m
        'campagne'  => array(9),                  // field — ToType 9 = "Type_HF 12+12" (Hunter-Field = field)
        'nature'    => array(),                   // (by label, see bk_comp_discipline)
        '3d'        => array(11),
        'run'       => array(48),                 // Run Archery (TourType 48 in ianseo)
        'beursault' => array(50),
    );
    return $m[$key] ?? array();
}

/**
 * Discipline of a competition from ToType (falling back on the label), and whether it is a
 * Para event (ToTypeSubRule). Returns ['key', 'para'].
 */
function bk_comp_discipline($type, $subrule = '', $typeName = '')
{
    $type = intval($type);
    // ⚠️ ToType 9 = "Type_HF 12+12" (Hunter-Field) = FIELD, not outdoor: every field
    // competition carries this type (checked in the database). Taking it for 'ext' showed an
    // outdoor picture in the calendar AND applied the outdoor face sharing to a course (which
    // has no face but peg colours).
    $byType = array(
        1 => 'ext', 2 => 'ext', 3 => 'ext', 4 => 'ext', 5 => 'ext',
        // ToType 7 is "Type_Indoor 25" and 8 "Type_Indoor 25+18" (Modules/Sets/FR/Setup_7_FR.php):
        // indoor, not field — 7 was once taken for field, and 25 m competitions showed as such.
        6 => 'salle', 7 => 'salle', 8 => 'salle', 9 => 'campagne', 11 => '3d', 48 => 'run', 50 => 'beursault',
    );
    $key = $byType[$type] ?? '';
    if ($key === '') {
        // bytes: matching ASCII keywords in the type name; nothing to fold beyond ASCII.
        $n = strtolower($typeName . ' ' . $subrule);
        if     (strpos($n, 'beursault') !== false) $key = 'beursault';
        elseif (strpos($n, '3d') !== false)        $key = '3d';
        elseif (strpos($n, 'nature') !== false)    $key = 'nature';
        elseif (strpos($n, 'run') !== false)       $key = 'run';
        elseif (strpos($n, 'field') !== false || strpos($n, 'campagne') !== false) $key = 'campagne';
        elseif (strpos($n, 'indoor') !== false || strpos($n, 'salle') !== false)   $key = 'salle';
        else   $key = 'ext';
    }
    return array('key' => $key, 'para' => (bool) preg_match('/para/i', (string) $subrule));
}

/**
 * Disciplines and regions REALLY present in the open calendar (to offer useful filters
 * only). Returns ['disc' => [key => n], 'para' => bool, 'regions' => [code => n]].
 */
function bk_comp_facets()
{
    bk_schema();
    $rs = safe_r_sql("SELECT ToType, ToTypeName, ToTypeSubRule, ToCommitee
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
        WHERE BcOpen = 1");
    $disc = array(); $para = false; $regions = array();
    while ($r = safe_fetch($rs)) {
        $d = bk_comp_discipline($r->ToType, $r->ToTypeSubRule, $r->ToTypeName);
        $disc[$d['key']] = ($disc[$d['key']] ?? 0) + 1;
        if ($d['para']) $para = true;
        $code = strtoupper(substr((string) $r->ToCommitee, 0, 2));   // bytes: ASCII agreement number
        if (preg_match('/^[0-9]{2}$/', $code)) $regions[$code] = ($regions[$code] ?? 0) + 1;
    }
    ksort($regions);
    return array('disc' => $disc, 'para' => $para, 'regions' => $regions);
}

/** One open competition, for the detail page (null when missing/closed). */
function bk_comp_one($tourId)
{
    bk_schema();
    $tourId = intval($tourId);
    $rs = safe_r_sql("SELECT ToId, ToCode, ToName, ToWhere, ToComDescr, ToCommitee,
                ToWhenFrom, ToWhenTo, ToTypeName, ToType, ToTypeSubRule, ToNumSession,
                BookingCompetitions.*, " . bk_comp_calc_sql() . "
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
        WHERE BcTournament = $tourId AND BcOpen = 1");
    return safe_fetch($rs) ?: null;
}

/**
 * Discipline → ianseo face number (Common/Images/Targets/{id}.svg, the same pictures as
 * ISK-ng and PlanQualifs). The images come with the ianseo core, so they are always there.
 *
 * Surely identified: 1 = 10-zone colour face (WA), 20 = blue/white face (courses), 8 = animal,
 * 27 = Beursault. Indoor / Nature / Run are defaults to confirm. Can be changed without
 * touching the code: config.local.json → "disc_face": {"salle": 12, ...}.
 */
function bk_disc_face_id($key)
{
    static $map = null;
    if (is_null($map)) {
        $map = array(
            'ext'       => 1,    // 10-zone colour face (World Archery) — outdoor
            'salle'     => 2,    // 18 m face
            'campagne'  => 6,    // field course
            'nature'    => 12,   // animal — framed (see bk_disc_icon) to differ from 3D
            '3d'        => 8,    // animal
            'run'       => 19,   // run archery
            'beursault' => 27,   // Beursault target
        );
        $ov = function_exists('bk_local_config') ? (bk_local_config()['disc_face'] ?? array()) : array();
        foreach ($ov as $k => $v) {
            if (is_numeric($v)) $map[$k] = intval($v);
        }
    }
    return $map[$key] ?? 0;   // 0.svg = "unknown" face (fallback)
}

/**
 * COLOURABLE peg picture, for the FIELD PLAN of courses (field, 3D, nature): these
 * disciplines have no face changing with the category but PEG COLOURS (red, blue, white,
 * pink). Reusable brick — pass the regulation colour of the peg. (The CALENDAR keeps the
 * core's faces.)
 */
function bk_piquet_svg($color = '#0254a8', $size = 22)
{
    $s = intval($size);
    $c = htmlspecialchars($color, ENT_QUOTES);
    // Peg with a rounded top and a pointed base planted in the ground, + highlight.
    return '<svg class="bk-piquet" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" '
         . 'role="img" aria-hidden="true">'
         . '<ellipse cx="12" cy="20.2" rx="6.4" ry="1.8" fill="#d9d2c4"/>'
         . '<path d="M9 5.6a3 3 0 0 1 6 0v10.6l-3 4-3-4z" fill="' . $c . '" stroke="rgba(0,0,0,.28)" stroke-width=".6"/>'
         . '<path d="M10.3 6.4a1.3 1.3 0 0 1 1.2 0v9.2" stroke="rgba(255,255,255,.55)" stroke-width="1" fill="none" stroke-linecap="round"/>'
         . '</svg>';
}

/** Para colour of the federation (outline of the para badges). */
function bk_color_para() { return '#A0006D'; }

/**
 * Federation colour of a discipline (see CHARTE_GRAPHIQUE.md). $official=false (unofficial
 * competition) → charcoal. Para is an OUTLINE added on top (bk_color_para), not a fill.
 */
function bk_disc_color($key, $official = true)
{
    if (!$official) return '#37414a';                     // charcoal — unofficial
    switch ($key) {
        case 'ext': case 'salle':                 return '#3E62FF';   // targets (outdoor + 18 m)
        case 'campagne': case '3d': case 'nature': return '#157A32';   // courses (field/3D/nature)
        case 'beursault':                          return '#D04A0B';   // traditional (Beursault)
        case 'run':                                return '#0F857C';   // run archery
        default:                                   return '#37414a';   // unknown → charcoal
    }
}

/** Colour (hex) of a peg from its name ("Piquet Rouge/Bleu/Blanc/Rose" in the ianseo setup). */
function bk_peg_color($name)
{
    $n = mb_strtolower((string) $name, 'UTF-8');
    if (strpos($n, 'roug') !== false)  return '#d0342c';   // red
    if (strpos($n, 'bleu') !== false)  return '#2b6cb0';   // blue
    if (strpos($n, 'blanc') !== false) return '#c9ced6';   // white (light grey to stay visible)
    if (strpos($n, 'ros') !== false)   return '#e5679a';   // pink
    if (strpos($n, 'noir') !== false)  return '#333a44';   // black
    if (strpos($n, 'jaune') !== false) return '#e8c33a';   // yellow
    return '#7a8b3a';                                       // fallback (olive)
}

/** Picture of a discipline in the calendar: ianseo face image (ratio kept). */
function bk_disc_icon($key, $size = 22)
{
    global $CFG;
    $src = $CFG->ROOT_DIR . 'Common/Images/Targets/' . bk_disc_face_id($key) . '.svg';
    $img = '<img class="bk-disc-img" src="' . htmlspecialchars($src, ENT_QUOTES)
         . '" width="' . intval($size) . '" height="' . intval($size) . '" alt="" loading="lazy">';
    // Nature and 3D share animal faces: a rectangular frame marks nature.
    if ($key === 'nature') return '<span class="bk-disc-frame">' . $img . '</span>';
    return $img;
}

/** "Para" picture (wheelchair), small, on top of a tile. */
function bk_disc_icon_para($size = 16)
{
    return '<svg width="' . intval($size) . '" height="' . intval($size) . '" viewBox="0 0 24 24" '
        . 'fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">'
        . '<circle cx="9" cy="17.5" r="4"/><path d="M9 6.5v6.5h6l2.2 4.5"/>'
        . '<circle cx="10" cy="4" r="1.6" fill="currentColor" stroke="none"/></svg>';
}

/**
 * Target butts the organiser may name in the invitation (BcMandate 'butts' and 'butts2', user's
 * requests of 2026-12-18 and 2026-12-23): key => language key. Foam or straw, or one of their kinds.
 */
function bk_butt_kinds()
{
    return array(
        'foam'           => 'ButtFoam',
        'foam_strips'    => 'ButtFoamStrips',
        'foam_strips_color' => 'ButtFoamStripsColor',
        'foam_core'      => 'ButtFoamCore',
        'straw'          => 'ButtStraw',
        'strammit_board' => 'ButtStrammitBoard',
        'strammit_bands' => 'ButtStrammitBands',
        'straw_round'    => 'ButtStrawRound',
    );
}

// Halves of the picture of two kinds of butts: above and below the diagonal.
define('BK_BUTT_CLIP_1', 'clip-path:polygon(0 0,100% 0,0 100%)');
define('BK_BUTT_CLIP_2', 'clip-path:polygon(100% 0,100% 100%,0 100%)');

/** Kinds of butts by family, for the organiser's list: family language key => kinds. */
function bk_butt_groups()
{
    return array(
        'ButtFoam'  => array('foam', 'foam_strips', 'foam_strips_color', 'foam_core'),
        'ButtStraw' => array('straw', 'strammit_board', 'strammit_bands', 'straw_round'),
    );
}

/** The kinds of butts really chosen, in order, each once: [], [kind] or [kind, kind]. */
function bk_butt_list($first, $second)
{
    $out = array();
    foreach (array((string) $first, (string) $second) as $k) {
        if (isset(bk_butt_kinds()[$k]) && !in_array($k, $out, true)) $out[] = $k;
    }
    return $out;
}

/** Name of a list of kinds: "Foam", "Foam + Straw". */
function bk_butt_name($kinds)
{
    return implode(' + ', array_map(function ($k) { return bk_t(bk_butt_kinds()[$k]); }, $kinds));
}

/** Butts of a competition row (BookingCompetitions.BcMandate, already read): bk_butt_list(). */
function bk_butt_of($row)
{
    $raw = is_object($row) ? (string) ($row->BcMandate ?? '') : (string) $row;
    if ($raw === '' || strpos($raw, '"butts"') === false) return array();
    $m = json_decode($raw, true);
    return is_array($m) ? bk_butt_list($m['butts'] ?? '', $m['butts2'] ?? '') : array();
}

/**
 * Picture of the butts of a competition (bk_butt_list): that of its kind, or half of each, cut along
 * the diagonal. The halves are whole pictures laid on each other and clipped by CSS: a clip path of
 * SVG needs an id, which the pages showing several pictures would repeat.
 */
function bk_butt_icons($kinds, $size = 22, $title = '')
{
    if (count($kinds) < 2) return $kinds ? bk_butt_icon($kinds[0], $size, $title) : '';
    $half = function ($svg, $clip) {
        return str_replace('<svg class="bk-butt-ic"', '<svg style="grid-area:1/1;' . $clip . '"', $svg);
    };
    return '<span class="bk-butt-ic" style="display:inline-grid;line-height:0"'
        . ($title !== '' ? ' role="img" aria-label="' . htmlspecialchars($title, ENT_QUOTES) . '" title="' . htmlspecialchars($title, ENT_QUOTES) . '">' : ' aria-hidden="true">')
        . $half(bk_butt_icon($kinds[0], $size), BK_BUTT_CLIP_1) . $half(bk_butt_icon($kinds[1], $size), BK_BUTT_CLIP_2)
        . bk_butt_cut($size) . '</span>';
}

/** The line between the two halves of bk_butt_icons(). */
function bk_butt_cut($size, $attr = '')
{
    return '<svg style="grid-area:1/1"' . $attr . ' width="' . intval($size) . '" height="' . intval($size) . '" viewBox="0 0 24 24" aria-hidden="true">'
        . '<path d="M22.6 1.4L1.4 22.6" stroke="#fff" stroke-width="1.6"/></svg>';
}

/**
 * Picture of target butts: a square of the material, simplified like the other pictures of the
 * module — grey foam, straw, cardboard strammit (straw frame); strips of greys or of colours, a
 * core, bands or rings for the kinds. Foam strips are drawn inside the frame, which covers their
 * ends (no clip path: its id would be repeated by every picture of a page).
 * $title: tooltip and spoken name ('' = decorative).
 */
function bk_butt_icon($kind, $size = 22, $title = '')
{
    if (!isset(bk_butt_kinds()[$kind])) return '';
    $foam = array('#a3a9b0', '#6b7280');
    $straw = array('#dcbc62', '#a07f33');
    $card = '#968a78';
    $col = strpos($kind, 'foam') === 0 ? $foam : $straw;
    $in = '';
    if ($kind === 'straw_round') {
        $in = '<circle cx="12" cy="12" r="10.5" fill="' . $col[0] . '" stroke="' . $col[1] . '" stroke-width="1.2"/>';
        foreach (array(7.5, 4.8, 2.2) as $r) $in .= '<circle cx="12" cy="12" r="' . $r . '" fill="none" stroke="' . $col[1] . '" stroke-width="1"/>';
    } else {
        $fill = $kind === 'strammit_board' ? $card : $col[0];
        if ($kind === 'foam_strips' || $kind === 'foam_strips_color') {
            // 9 strips in a fixed irregular order (the same tone may come twice in a row): light,
            // middle and dark grey; the coloured foam puts white, dark grey and red in their place.
            $pal = $kind === 'foam_strips' ? array('#d3d7dc', '#a3a9b0', '#7c838c') : array('#ffffff', '#5f6670', '#e2453c');
            $tones = array();
            foreach (array(0, 2, 1, 1, 0, 2, 0, 1, 2) as $t) $tones[] = $pal[$t];
            $w = 18.8 / count($tones);
            foreach ($tones as $i => $t) {
                $in .= '<rect x="' . round(2.6 + $i * $w, 3) . '" y="2.6" width="' . round($w + 0.02, 3) . '" height="18.8" fill="' . $t . '"/>';
            }
            $fill = 'none';
        }
        $in .= '<rect x="2" y="2" width="20" height="20" rx="1.5" fill="' . $fill . '" stroke="' . $col[1] . '" stroke-width="1.2"/>';
        if ($kind === 'foam_core') {
            $in .= '<circle cx="12" cy="12" r="4.6" fill="#f2c230" stroke="#b8901c" stroke-width="0.9"/>';
        } elseif ($kind === 'strammit_bands') {
            foreach (array(5.2, 8.6, 12, 15.4, 18.8) as $y) $in .= '<path d="M3 ' . $y . 'h18" stroke="' . $card . '" stroke-width="1.3"/>';
        } elseif ($kind === 'straw') {
            $in .= '<path d="M5 6l3 1M10 5l2 2M15 6l3-1M6 11l3 1M13 11l3 1M7 16l2 2M12 17l3-1M17 15l1 2" stroke="' . $col[1] . '" stroke-width="0.8" stroke-linecap="round"/>';
        }
    }
    return '<svg class="bk-butt-ic" width="' . intval($size) . '" height="' . intval($size) . '" viewBox="0 0 24 24" fill="none"'
        . ($title !== '' ? ' role="img" aria-label="' . htmlspecialchars($title, ENT_QUOTES) . '"><title>' . htmlspecialchars($title, ENT_QUOTES) . '</title>' : ' aria-hidden="true">')
        . $in . '</svg>';
}

/**
 * Discipline filter of the calendar and the map, remembered for the next visit (cookie shared by
 * the two pages: the one chosen on either is found on the other). In the address, 'ALL' = "All",
 * so that "All" is remembered too (an absent parameter = keep the last choice). A remembered
 * discipline that no open competition has any more falls back on "All". Returns '' for "All".
 */
function bk_disc_filter(array $facets)
{
    $name = 'bk_disc';
    $ok = function ($d) use ($facets) { return $d === '' || $d === 'para' || isset($facets['disc'][$d]); };
    if (isset($_GET['disc'])) {
        // bytes: reduced to ASCII letters first
        $d = substr(preg_replace('/[^a-z_]/', '', strtolower((string) $_GET['disc'])), 0, 20);
        if ($d === 'all') $d = '';
        if (!$ok($d)) $d = '';
        @setcookie($name, $d === '' ? 'ALL' : $d, time() + 31536000, bk_public_url());
        return $d;
    }
    // bytes: our own ASCII value
    $d = substr(preg_replace('/[^a-z_]/', '', strtolower((string) ($_COOKIE[$name] ?? ''))), 0, 20);
    return ($d === 'all' || !$ok($d)) ? '' : $d;
}

/** Value of the discipline filter in an address: 'ALL' for "All" (bk_disc_filter). */
function bk_disc_param($disc)
{
    return $disc === '' ? 'ALL' : $disc;
}

/**
 * Button that unfolds the discipline filter on a phone (map.php, calendar.php). The page puts
 * it in the same container as the chips (.bk-cal-disc, id $chipsId) and gives that container
 * the class bk-fold; style in assets/bk.css, script added by bk_foot(). It carries the picture
 * of the chosen discipline, its tooltip names it.
 */
function bk_disc_fold_btn($disc, $chipsId)
{
    $labels = bk_disc_labels();
    $name = $disc === '' ? bk_t('All') : ($disc === 'para' ? bk_t('Para') : ($labels[$disc] ?? $disc));
    $icon = $disc === '' ? '' : ($disc === 'para' ? bk_disc_icon_para(16) : bk_disc_icon($disc, 16));
    bk_disc_fold_used(true);
    return '<button type="button" class="bk-dchip bk-disc-btn' . ($disc !== '' ? ' on' : '') . '" aria-expanded="false"'
        . ' aria-controls="' . htmlspecialchars($chipsId, ENT_QUOTES) . '" title="' . htmlspecialchars($name, ENT_QUOTES) . '">'
        . $icon . '<span class="bk-disc-lb">' . htmlspecialchars(bk_t('Discipline'), ENT_QUOTES) . '</span>'
        . '<span class="bk-caret" aria-hidden="true">▾</span></button>';
}

/**
 * Places per departure above which the organiser is warned (admin/competition.php). To
 * check a target number, the core builds one UNION branch per place of the departure
 * (createAvailableTargetSQL): 9 999 targets × 8 = 80 000 branches, up to 10 minutes per
 * archer on a MySQL 8 server. Same value as AUT_BIG_SESSION_PLACES (AUTH health-lib.php).
 */
if (!defined('BK_BIG_SESSION_PLACES')) define('BK_BIG_SESSION_PLACES', 5000);

/**
 * Capacity of a competition, departure by departure, read from the ianseo setup (Session)
 * and the real occupation (Qualifications).
 *
 * ⚠️ Qualifications has NO competition column: the count MUST go through a join on Entries
 * (EnTournament), otherwise it adds up the archers of every competition of the database.
 */
function bk_comp_sessions($tourId)
{
    $tourId = intval($tourId);
    return bk_rcache('sessions|' . $tourId, function () use ($tourId) { return bk_comp_sessions_read($tourId); });
}

/** bk_comp_sessions() itself, always from the database. */
function bk_comp_sessions_read($tourId)
{
    $tourId = intval($tourId);
    $rs = safe_r_sql("SELECT SesOrder, SesName, SesTar4Session, SesAth4Target,
                SesFirstTarget, SesDtStart,
                (SELECT CONCAT(DiDay, ' ', DiStart) FROM DistanceInformation
                   WHERE DiTournament = $tourId AND DiSession = SesOrder
                     AND DiType = 'Q' AND DiDistance = 1 LIMIT 1) AS SesStart,
                (SesTar4Session * SesAth4Target) AS Places,
                COALESCE(Taken, 0) AS Pris
        FROM Session
        /* Counted once for all the departures, from the participants of this competition: the
           optimiser may otherwise read those of every competition on the same departure number. */
        LEFT JOIN (SELECT QuSession AS TakenOn, COUNT(*) AS Taken
                     FROM Entries
                     STRAIGHT_JOIN Qualifications ON QuId = EnId
                    WHERE EnTournament = $tourId
                    GROUP BY QuSession) AS BkTaken ON TakenOn = SesOrder
        WHERE SesTournament = $tourId AND SesType = 'Q'
        ORDER BY SesOrder");
    $out = array();
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/**
 * Start date/time of a departure: the time of distance 1 (DistanceInformation, typed in
 * ManSessions_kiss.php) first, else SesDtStart. Returns 'YYYY-MM-DD HH:MM:SS' or ''.
 */
function bk_session_start($s)
{
    foreach (array($s->SesStart ?? '', $s->SesDtStart ?? '') as $v) {
        $v = trim((string) $v);
        if ($v !== '' && substr($v, 0, 10) !== '0000-00-00') return $v;   // bytes: ASCII date
    }
    return '';
}

/**
 * Format and duration of a departure, read from DistanceInformation. The duration is the
 * REAL value typed by the organiser (DistanceInformation.DiDuration, in minutes, carried by
 * distance 1 but standing for the whole departure — see Scheduler / ManSessions). NEVER
 * estimated: 'min'=0 when not typed. 'fmt' = ends×arrows (information).
 * Returns ['ends' => int, 'fmt' => '10×3 + 10×3', 'min' => int].
 */
function bk_session_format($tourId, $sessionOrder)
{
    $rs = safe_r_sql("SELECT DiDistance, DiEnds, DiArrows, DiDuration FROM DistanceInformation
        WHERE DiTournament = " . intval($tourId) . " AND DiSession = " . intval($sessionOrder) . "
          AND DiType = 'Q' ORDER BY DiDistance");
    $ends = 0; $fmt = array(); $min = 0;
    while ($r = safe_fetch($rs)) {
        $e = intval($r->DiEnds); $a = intval($r->DiArrows);
        if ($e > 0 && $a > 0) { $ends += $e; $fmt[] = $e . '×' . $a; }
        if (intval($r->DiDistance) === 1) $min = intval($r->DiDuration);   // duration of the whole departure
    }
    return array('ends' => $ends, 'fmt' => implode(' + ', $fmt), 'min' => max(0, $min));
}

/** Duration as 'Xh', 'XhYY' or 'Z min'. '' when 0. */
function bk_dur_hm($min)
{
    $min = intval($min);
    if ($min <= 0) return '';
    $h = intdiv($min, 60); $m = $min % 60;
    if ($h && $m) return $h . 'h' . sprintf('%02d', $m);
    if ($h) return $h . 'h';
    return $m . ' min';
}
