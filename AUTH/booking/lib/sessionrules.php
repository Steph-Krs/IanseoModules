<?php
/**
 * lib/sessionrules.php — the registration dates, all carried by the departures (ianseo Session).
 *
 * Rules of 2026-12-21: ONE source of dates, the departures' table. At level 3, per departure:
 *  - its state: following its dates (default; "open" below), locked — whatever its dates, the archers
 *    can neither register, change nor cancel —, or opening by itself once ONE other departure is full
 *    (BdAfterSes). That opening is WRITTEN (bk_session_autoopen: the state becomes "open"): a
 *    cancellation on the other departure never closes it again, only the organiser does;
 *  - four dates — opening, closing, change limit, cancel limit — with
 *    opening < closing <= change limit <= cancel limit < start (bk_session_dates_check). Empty:
 *    opening = as soon as published, the three others = the departure's limit
 *    (bk_session_limit_at: 1 h before it starts, or the eve at 23:59 when it has no time);
 *  - its waiting list: "waiting list for every registration" (BdWaitAll: the organiser validates
 *    each one) and "automatic validation after the registration closes" (BdAutoAfter, default on;
 *    always off with BdWaitAll) — lib/waitlist.php, bk_waitlist_auto.
 *
 * bk_comp_period() is the single reader: the dates of each departure, the competition's opening
 * (the earliest) and closing (the latest), cached per competition in the request. The competition's
 * own BcOpenFrom / BcOpenTo only follow the departures at level 3 (bk_comp_period_sync), for the
 * readers that compare in SQL (calendar, rankings, mandate deadline, shop). Below level 3 a
 * departure takes the general period, capped at its limit.
 *
 * The competition counts as open when at least one departure is (bk_comp_calc_sql, BcIsOpen);
 * bk_reg_blocked() refuses a registration or a waiting row on a departure that is not.
 *
 * Until when a registration is changed or cancelled by the archer: bk_change_window().
 */

if (defined('BK_SESSIONRULES_LOADED')) return;
define('BK_SESSIONRULES_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/clock.php';

define('BK_SES_CLOSED', 0);
define('BK_SES_OPEN', 1);
define('BK_SES_AFTER_FULL', 2);
// BK_ARCHER_CUTOFF_MIN: lib/competition.php (the SQL of BcIsOpen needs it too).

/** Rows of BookingSessionRules of a competition, by departure. $fresh: read again after a save. */
function bk_session_rules($tourId, $fresh = false)
{
    static $cache = array();
    $tourId = intval($tourId);
    if ($fresh) bk_period_forget($tourId);
    if (!$fresh && isset($cache[$tourId])) return $cache[$tourId];
    $out = array();
    if (bk_session_rules_ready()) {
        $rs = safe_r_sql("SELECT BdSession, BdState, BdAfterSes, BdOpenFrom, BdOpenTo, BdModUntil, BdCancelUntil, BdWaitAll, BdAutoAfter
            FROM BookingSessionRules WHERE BdTournament = $tourId", false, true);
        while ($rs && ($r = safe_fetch($rs))) $out[intval($r->BdSession)] = $r;
    }
    return $cache[$tourId] = $out;
}

/** Forgets the dates computed for a competition (bk_comp_period), after a save. */
function bk_period_forget($tourId)
{
    foreach (array_keys($GLOBALS['_bk_period'] ?? array()) as $k) {
        if (strpos($k, intval($tourId) . '|') === 0) unset($GLOBALS['_bk_period'][$k]);
    }
    unset($GLOBALS['_bk_first_day'][intval($tourId)]);
}

/**
 * THE dates of the registration, departure by departure — the only source (user's rule of
 * 2026-12-21: no general period any more, the competition opens with its first departure and closes
 * with its last). Every reader of "open / closed", of the change limits, of the waiting list rules
 * goes through here, the SQL of BcIsOpen (bk_comp_calc_sql) following the same rules.
 *
 * Returns ['from' => earliest opening ('' = open as soon as published), 'to' => latest closing,
 * 'ses' => [SesOrder => [
 *   'from'   => opening ('' = as soon as published; early openings not included),
 *   'to'     => closing, 'mod' => last change, 'cancel' => last cancellation ('Y-m-d H:i:s'),
 *   'start'  => its start, 'limit' => the default of the three limits (an hour before it starts,
 *               the eve at 23:59 without a time), 'own' => [key => true] for the dates typed,
 *   'state'  => BK_SES_*, 'after' => the departure whose filling opens it (BK_SES_AFTER_FULL),
 *   'waitAll' => every registration waits for the organiser,
 *   'autoAfter' => the list is still served on its own between the closing and the change limit,
 * ]]].
 * Level 3: the dates of BookingSessionRules, NULL = the default (opening: the competition's, i.e. as
 * soon as published). Below: the period set by the level (BcOpenFrom / BcOpenTo), the limits at
 * their default. Dates are cut a minute before the departure starts. Cached per request.
 */
function bk_comp_period($tourId, $cfg = null, $sessions = null)
{
    $tourId = intval($tourId);
    if ($cfg === null) $cfg = bk_comp_config($tourId);
    $lvl3 = intval($cfg->BcPublishLevel ?? 1) === 3;
    $genFrom = trim((string) ($cfg->BcOpenFrom ?? ''));
    $genTo = trim((string) ($cfg->BcOpenTo ?? ''));
    $key = $tourId . '|' . ($lvl3 ? 3 : 0) . '|' . $genFrom . '|' . $genTo;
    if (isset($GLOBALS['_bk_period'][$key])) return $GLOBALS['_bk_period'][$key];
    if ($sessions === null) $sessions = bk_comp_sessions($tourId);
    $rules = $lvl3 ? bk_session_rules($tourId) : array();
    $out = array('from' => null, 'to' => '', 'ses' => array());
    $orders = array();
    foreach ($sessions as $s) $orders[] = intval($s->SesOrder);
    foreach ($sessions as $s) {
        $o = intval($s->SesOrder);
        $r = $rules[$o] ?? null;
        $start = bk_session_start_at($tourId, $o, $s);
        $limit = bk_session_limit_at($tourId, $o, $s);
        $last = $start === '' ? '' : date('Y-m-d H:i:s', strtotime($start) - 60);
        $cap = function ($v) use ($last) { return ($v !== '' && $last !== '' && $v > $last) ? $last : $v; };
        $own = array();
        $val = function ($col) use ($r, &$own) {
            $v = $r ? trim((string) ($r->$col ?? '')) : '';
            if ($v !== '') $own[$col] = true;
            return $v;
        };
        if ($lvl3) {
            $from = $val('BdOpenFrom');
            if ($from === '') $from = $genFrom;
            $to = $val('BdOpenTo');
            $mod = $val('BdModUntil');
            $cancel = $val('BdCancelUntil');
        } else {
            $from = $genFrom;
            $to = ($genTo !== '' && $genTo < $limit) ? $genTo : '';
            $mod = $cancel = '';
        }
        $to = $cap($to !== '' ? $to : $limit);
        $mod = max($to, $cap($mod !== '' ? $mod : $limit));
        $cancel = max($mod, $cap($cancel !== '' ? $cancel : $limit));
        list($state, $after) = bk_session_state_of($r, $o, $orders);
        $out['ses'][$o] = array('from' => $from, 'to' => $to, 'mod' => $mod, 'cancel' => $cancel,
            'start' => $start, 'limit' => $limit,
            'own' => array('from' => isset($own['BdOpenFrom']), 'to' => isset($own['BdOpenTo']),
                           'mod' => isset($own['BdModUntil']), 'cancel' => isset($own['BdCancelUntil'])),
            'state' => $state, 'after' => $after,
            'waitAll' => $r && intval($r->BdWaitAll ?? 0) === 1,
            'autoAfter' => !$r || intval($r->BdAutoAfter ?? 1) === 1);
        if ($out['from'] === null || $from === '' || ($out['from'] !== '' && $from < $out['from'])) $out['from'] = $from;
        if ($to > $out['to']) $out['to'] = $to;
    }
    if ($out['from'] === null) $out['from'] = $genFrom;
    if ($out['to'] === '') $out['to'] = $genTo;
    return $GLOBALS['_bk_period'][$key] = $out;
}

/**
 * Writes the competition's own period from its departures (level 3): BcOpenFrom = the earliest
 * opening typed (NULL when a departure opens as soon as published), BcOpenTo = the latest closing.
 * They are what the SQL readers of the competition read (calendar, minima, shop, invitation): a
 * departure without dates of its own follows BcOpenFrom. Written only when it changed.
 */
function bk_comp_period_sync($tourId)
{
    $tourId = intval($tourId);
    $c = safe_fetch(safe_r_sql("SELECT BcPublishLevel, BcOpenFrom, BcOpenTo FROM BookingCompetitions WHERE BcTournament = $tourId"));
    if (!$c || intval($c->BcPublishLevel) !== 3) return;
    $rules = bk_session_rules($tourId);
    $sessions = bk_comp_sessions_read($tourId);
    if (!$sessions) return;
    $from = '';
    $typed = true;
    foreach ($sessions as $s) {
        $f = trim((string) ($rules[intval($s->SesOrder)]->BdOpenFrom ?? ''));
        if ($f === '') { $typed = false; break; }
        if ($from === '' || $f < $from) $from = $f;
    }
    if (!$typed) $from = '';
    $p = bk_comp_period($tourId, (object) array('BcPublishLevel' => 3, 'BcOpenFrom' => $from, 'BcOpenTo' => ''), $sessions);
    $to = (string) $p['to'];
    if ($from === trim((string) $c->BcOpenFrom) && $to === trim((string) $c->BcOpenTo)) return;
    safe_w_sql("UPDATE BookingCompetitions SET BcOpenFrom = " . ($from === '' ? 'NULL' : StrSafe_DB($from))
        . ", BcOpenTo = " . ($to === '' ? 'NULL' : StrSafe_DB($to)) . " WHERE BcTournament = $tourId");
    bk_period_forget($tourId);
}

/**
 * Opens for good the departures waiting for another one to be full, when it is: their state is
 * written "open" (user's rule of 2026-12-23), so that a place freed later on the other departure
 * changes nothing; only the organiser closes them again. Called when a registration is written,
 * before one is removed, and by bk_session_states() — what is typed in ianseo's own screens is seen
 * at the next look. Without any departure waiting: no query (the rules are cached). $sessions: fresh
 * rows of bk_comp_sessions() when the caller has them. True when something was opened.
 */
function bk_session_autoopen($tourId, $sessions = null)
{
    $tourId = intval($tourId);
    $wait = array();
    foreach (bk_session_rules($tourId) as $o => $r) {
        if (intval($r->BdState) === BK_SES_AFTER_FULL) $wait[$o] = intval($r->BdAfterSes);
    }
    if (!$wait) return false;
    if ($sessions === null) $sessions = bk_comp_sessions_read($tourId);
    $full = array();
    foreach ($sessions as $s) $full[intval($s->SesOrder)] = intval($s->Places) > 0 && intval($s->Pris) >= intval($s->Places);
    $open = array();
    foreach ($wait as $o => $after) if ($after !== $o && isset($full[$o]) && !empty($full[$after])) $open[] = "(BdSession = $o AND BdAfterSes = $after)";
    if (!$open) return false;
    // The departures' rules only live at level 3.
    $c = safe_fetch(safe_r_sql("SELECT BcPublishLevel FROM BookingCompetitions WHERE BcTournament = $tourId"));
    if (!$c || intval($c->BcPublishLevel) !== 3) return false;
    safe_w_sql("UPDATE BookingSessionRules SET BdState = " . BK_SES_OPEN . ", BdAfterSes = 0
        WHERE BdTournament = $tourId AND BdState = " . BK_SES_AFTER_FULL . " AND (" . implode(' OR ', $open) . ")");
    bk_session_rules($tourId, true);
    return true;
}

/**
 * State of every departure for the archers, now. $cfg: bk_comp_config(); $sessions:
 * bk_comp_sessions() when the caller has them. Returns [SesOrder => the dates of bk_comp_period +
 *   'open'  => bool: to someone at least (an early opening is enough),
 *   'from'  => opening applied, early openings comprised ('Y-m-d H:i:s' or null),
 *   'fromAll' => opening to everyone ('' = as soon as published),
 *   'why'   => '' (open) | 'comp' (competition not published) | 'closed' | 'after_full'
 *              (waits for departure 'after' to be full) | 'soon' (opens at 'from') | 'ended'
 * ]
 */
function bk_session_states($tourId, $cfg, $sessions = null)
{
    $tourId = intval($tourId);
    if ($sessions === null) $sessions = bk_comp_sessions($tourId);
    $per = bk_comp_period($tourId, $cfg, $sessions);
    if (in_array(BK_SES_AFTER_FULL, array_column($per['ses'], 'state'), true) && bk_session_autoopen($tourId, $sessions)) {
        $per = bk_comp_period($tourId, $cfg, $sessions);
    }
    $now = bk_comp_now($tourId);
    $published = intval($cfg->BcOpen ?? 0) === 1;
    $early = trim((string) ($cfg->BcEarlyFrom ?? ''));

    $out = array();
    foreach ($sessions as $s) {
        $o = intval($s->SesOrder);
        $d = $per['ses'][$o] ?? null;
        if (!$d) continue;
        $from = $d['from'];
        if ($from !== '' && $early !== '' && $early < $from) $from = $early;   // early openings comprised
        $state = $d['state'];
        $why = '';
        if (!$published) $why = 'comp';
        elseif ($state === BK_SES_CLOSED) $why = 'closed';
        elseif ($state === BK_SES_AFTER_FULL) $why = 'after_full';
        elseif ($from !== '' && $from > $now) $why = 'soon';
        elseif ($d['to'] < $now || ($d['start'] !== '' && $d['start'] <= $now)) $why = 'ended';
        $out[$o] = array_merge($d, array('open' => $why === '', 'from' => $from === '' ? null : $from, 'fromAll' => $d['from'], 'why' => $why,
                         'atStart' => !$d['own']['to']));
    }
    return $out;
}

/**
 * May the waiting list of a departure be served on its own now? $st: a row of bk_session_states().
 * While its registration is open; after its closing until its change limit when the organiser left
 * "automatic validation after the closing" on; never when every registration waits for the
 * organiser ($ignoreWaitAll: the registrations coming back after their licence, which are not
 * requests). User's rule of 2026-12-21.
 */
function bk_waitlist_auto($tourId, $st, $ignoreWaitAll = false)
{
    if (!$st || (!$ignoreWaitAll && !empty($st['waitAll']))) return false;
    if ($st['open']) return true;
    if ($st['why'] !== 'ended' || empty($st['autoAfter'])) return false;
    $now = bk_comp_now($tourId);
    return $now <= $st['mod'] && ($st['start'] === '' || $now < $st['start']);
}

/**
 * The competition's row with its first day only (->ToWhenFrom), or null when it is gone — what
 * the callers read straight from Tournament before; through the display cache of
 * lib/competition.php when it is loaded.
 */
function bk_tour_row_when_from($tourId)
{
    $tourId = intval($tourId);
    if (function_exists('bk_tour_when_from')) {
        $w = bk_tour_when_from($tourId);
        return $w === null ? null : (object) array('ToWhenFrom' => $w);
    }
    $t = safe_fetch(safe_r_sql("SELECT ToWhenFrom FROM Tournament WHERE ToId = $tourId"));
    return $t ?: null;
}

/** "Now" in the competition's local time, 'Y-m-d H:i:s' (lib/clock.php). */
function bk_comp_now($tourId)
{
    static $cache = array();
    $tourId = intval($tourId);
    if (!isset($cache[$tourId])) {
        $n = safe_fetch(safe_r_sql("SELECT DATE_FORMAT("
            . bk_local_now_sql("(SELECT ToTimeZone FROM Tournament WHERE ToId = $tourId)")
            . ", '%Y-%m-%d %H:%i:%s') AS N"));
        $cache[$tourId] = $n ? (string) $n->N : '';
    }
    return $cache[$tourId];
}

/**
 * Start of a departure, 'Y-m-d H:i:s': its time as the core keeps it (bk_session_start), else the
 * competition's first day at 00:00 — never later than the competition itself. $s: its row of
 * bk_comp_sessions() when the caller has it.
 */
function bk_session_start_at($tourId, $order, $s = null)
{
    $tourId = intval($tourId);
    if ($s === null) {
        foreach (bk_comp_sessions($tourId) as $x) if (intval($x->SesOrder) === intval($order)) $s = $x;
    }
    $v = $s ? bk_session_start($s) : '';
    // bytes: an ASCII date and time
    if ($v !== '') return strlen($v) === 16 ? $v . ':00' : $v;
    if (!isset($GLOBALS['_bk_first_day'][$tourId])) {   // forgotten with the period (bk_period_forget)
        $t = safe_fetch(safe_r_sql("SELECT ToWhenFrom FROM Tournament WHERE ToId = $tourId"));
        $GLOBALS['_bk_first_day'][$tourId] = $t ? substr((string) $t->ToWhenFrom, 0, 10) . ' 00:00:00' : '';   // bytes: ASCII date
    }
    return $GLOBALS['_bk_first_day'][$tourId];
}

/**
 * Default of the closing, change and cancel limits of departure $order: its start minus
 * BK_ARCHER_CUTOFF_MIN when its time is typed; the eve at 23:59 when it is not — a start at exactly
 * 00:00 counts as "no time", as everywhere in the module.
 */
function bk_session_limit_at($tourId, $order, $s = null)
{
    return bk_session_limit_of(bk_session_start_at($tourId, $order, $s));
}

/** The same default for a departure starting at $start ('Y-m-d H:i:s'). */
function bk_session_limit_of($start)
{
    if ($start === '') return '';
    // bytes: an ASCII date and time
    if (substr($start, 11, 8) === '00:00:00') return date('Y-m-d H:i:s', strtotime($start) - 60);
    return date('Y-m-d H:i:s', strtotime($start) - 60 * BK_ARCHER_CUTOFF_MIN);
}

/**
 * Until when the archer may change and cancel a registration on departure $order: its change and
 * cancel limits (bk_comp_period; by default an hour before it starts, the eve at 23:59 without a
 * time), whatever the closing of the registration. A departure locked by the organiser takes
 * neither. Returns ['modify' => ['ok' => bool, 'until' => 'Y-m-d H:i:s'], 'cancel' => [...],
 * 'locked' => bool, 'now' => …].
 * Locked participants, imports and suspended registrations are the callers' business.
 */
function bk_change_window($tourId, $cfg, $order)
{
    $tourId = intval($tourId);
    $now = bk_comp_now($tourId);
    $st = bk_session_states($tourId, $cfg)[intval($order)] ?? null;
    if (!$st) return array('modify' => array('ok' => false, 'until' => ''), 'cancel' => array('ok' => false, 'until' => ''), 'locked' => false, 'now' => $now);
    $locked = $st['state'] === BK_SES_CLOSED;
    $before = $st['start'] === '' || $now < $st['start'];
    $published = intval($cfg->BcOpen ?? 0) === 1;
    return array(
        'modify' => array('ok' => $published && $before && !$locked && $now <= $st['mod'], 'until' => $st['mod']),
        'cancel' => array('ok' => $before && !$locked && $now <= $st['cancel'], 'until' => $st['cancel']),
        'locked' => $locked, 'now' => $now);
}

/**
 * May a registration being changed move to departure $order? The departure must be open as for a
 * new registration — or only closed by its dates while its change limit is not reached.
 */
function bk_session_open_for_change($tourId, $cfg, $st)
{
    if (!empty($st['open'])) return true;
    if (($st['why'] ?? '') !== 'ended') return false;
    $now = bk_comp_now($tourId);
    return $now <= ($st['mod'] ?? '') && (($st['start'] ?? '') === '' || $now < $st['start']);
}

/**
 * The line under the registration button: until when the archer will be able to change and cancel
 * a registration on departure $order (the first one when 0). Plain text.
 */
function bk_change_note($tourId, $cfg, $order = 0)
{
    $per = bk_comp_period($tourId, $cfg);
    $d = $order ? ($per['ses'][intval($order)] ?? null) : (reset($per['ses']) ?: null);
    if (!$d) return '';
    $mod = bk_t('ChgUntilAt', bk_date_time($d['mod']));
    $cancel = bk_t('ChgUntilAt', bk_date_time($d['cancel']));
    return $mod === $cancel ? bk_t('RegChangeNoteSame', $mod) : bk_t('RegChangeNote', array('mod' => $mod, 'cancel' => $cancel));
}

/** Is this departure open to the registration now? (bk_session_open is the archers' sign-in.) */
function bk_session_is_open($tourId, $cfg, $order)
{
    $st = bk_session_states($tourId, $cfg);
    return !empty($st[intval($order)]['open']);
}

/** Why a departure is not open, for the archer ('' when it is). */
function bk_session_state_text($st)
{
    switch ($st['why'] ?? '') {
        case 'closed':     return bk_t('SesStClosed');
        case 'after_full': return bk_t('SesStAfterFull', intval($st['after'] ?? 0));
        case 'soon':       return bk_t('SesStSoon', bk_date_fr($st['from']) . ' ' . date(bk_t('TimeFormat'), strtotime($st['from'])));
        case 'ended':      return bk_t('SesStEnded');
        case 'comp':       return bk_t('SesStClosed');
    }
    return '';
}

/**
 * State of departure $o from its row of BookingSessionRules (or null): [BK_SES_*, the departure it
 * waits for]. Waiting for a departure that no longer exists in ianseo ($orders: the departures) means
 * closed, until the organiser chooses again.
 */
function bk_session_state_of($r, $o, $orders)
{
    $state = $r ? intval($r->BdState) : BK_SES_OPEN;
    if ($state !== BK_SES_AFTER_FULL) return array($state, 0);
    $after = intval($r->BdAfterSes);
    return ($after !== intval($o) && in_array($after, $orders, true)) ? array($state, $after) : array(BK_SES_CLOSED, 0);
}

/**
 * A departure's state as one value of the settings form: '0' closed, '1' open, '2:N' once departure
 * N is full — and back, [state, N].
 */
function bk_session_state_key($state, $after = 0)
{
    return intval($state) === BK_SES_AFTER_FULL ? BK_SES_AFTER_FULL . ':' . intval($after) : (string) intval($state);
}

function bk_session_state_parse($key)
{
    if (preg_match('/^2:(\d{1,3})$/', (string) $key, $m)) return array(BK_SES_AFTER_FULL, intval($m[1]));
    return array((string) $key === '0' ? BK_SES_CLOSED : BK_SES_OPEN, 0);
}

/**
 * Saves the departures' rules: $rows = [SesOrder => ['state', 'after', 'from', 'to', 'mod', 'cancel',
 * 'wait_all', 'auto_after']], dates 'Y-m-d H:i(:s)' or '' for the default. A departure with
 * nothing of its own needs no row. 'state_was' (form): the state the page showed — left unchanged by
 * the organiser, the state in the database wins, for a departure opened by itself meanwhile. Then the
 * competition's own period follows (bk_comp_period_sync).
 */
function bk_session_rules_save($tourId, $rows)
{
    $tourId = intval($tourId);
    $dt = function ($v) {
        $v = trim(str_replace('T', ' ', (string) $v));
        return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $v) ? StrSafe_DB($v) : 'NULL';
    };
    $cur = bk_session_rules($tourId, true);
    foreach ($rows as $o => $r) {
        $o = intval($o);
        if ($o < 1 || $o > 255) continue;
        $state = intval($r['state'] ?? BK_SES_OPEN);
        $after = intval($r['after'] ?? 0);
        if (isset($r['state_was']) && $r['state_was'] === bk_session_state_key($state, $after)) {
            $state = isset($cur[$o]) ? intval($cur[$o]->BdState) : BK_SES_OPEN;
            $after = isset($cur[$o]) ? intval($cur[$o]->BdAfterSes) : 0;
        }
        if (!in_array($state, array(BK_SES_CLOSED, BK_SES_OPEN, BK_SES_AFTER_FULL), true)) $state = BK_SES_OPEN;
        if ($state !== BK_SES_AFTER_FULL || $after < 1 || $after > 255 || $after === $o) $after = 0;
        if ($state === BK_SES_AFTER_FULL && !$after) $state = BK_SES_CLOSED;
        $d = array();
        foreach (array('from' => 'BdOpenFrom', 'to' => 'BdOpenTo', 'mod' => 'BdModUntil', 'cancel' => 'BdCancelUntil') as $k => $col) {
            $d[$col] = $dt($r[$k] ?? '');
        }
        $all = empty($r['wait_all']) ? 0 : 1;
        $auto = ($all || (array_key_exists('auto_after', $r) && empty($r['auto_after']))) ? 0 : 1;
        if ($state === BK_SES_OPEN && !$all && $auto && count(array_unique($d)) === 1 && reset($d) === 'NULL') {
            safe_w_sql("DELETE FROM BookingSessionRules WHERE BdTournament = $tourId AND BdSession = $o");
            continue;
        }
        $set = "BdState = $state, BdAfterSes = $after, BdWaitAll = $all, BdAutoAfter = $auto";
        foreach ($d as $col => $v) $set .= ", $col = $v";
        safe_w_sql("INSERT INTO BookingSessionRules SET BdTournament = $tourId, BdSession = $o, $set
            ON DUPLICATE KEY UPDATE $set");
    }
    bk_session_rules($tourId, true);
    bk_comp_period_sync($tourId);
}

/**
 * Checks the dates of the departures table (A3, user's rule): opening < closing <= change limit <=
 * cancel limit < start of the departure. $rows as bk_session_rules_save, '' = the default. Returns
 * the errors, each naming the departure and the rule broken (displayable). Also refused: departures
 * waiting for each other, which would never open. $starts: [SesOrder => start], for departures being
 * moved (lib/postpone.php); the others start as ianseo says.
 */
function bk_session_dates_check($tourId, $rows, $starts = array())
{
    $tourId = intval($tourId);
    $errors = array();
    $norm = function ($v) {
        $v = trim(str_replace('T', ' ', (string) $v));
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v)) $v .= ':00';
        return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v) ? $v : '';
    };
    foreach (bk_comp_sessions($tourId) as $s) {
        $o = intval($s->SesOrder);
        if (!isset($rows[$o])) continue;
        $r = $rows[$o];
        $start = $starts[$o] ?? bk_session_start_at($tourId, $o, $s);
        $limit = bk_session_limit_of($start);
        $v = array();
        foreach (array('from', 'to', 'mod', 'cancel') as $k) {
            $raw = trim((string) ($r[$k] ?? ''));
            $v[$k] = $norm($raw);
            if ($raw !== '' && $v[$k] === '') $errors[] = bk_t('AcDatesErrBad', bk_t('DepCap', $o));
            if ($k !== 'from' && $v[$k] === '') $v[$k] = $limit;
        }
        $dep = bk_t('DepCap', $o);
        $show = function ($x) { return bk_date_time($x); };
        if ($v['from'] !== '' && $v['to'] !== '' && $v['from'] >= $v['to']) {
            $errors[] = bk_t('AcDatesErrOpen', array('dep' => $dep, 'a' => $show($v['from']), 'b' => $show($v['to'])));
        }
        if ($v['to'] !== '' && $v['mod'] !== '' && $v['to'] > $v['mod']) {
            $errors[] = bk_t('AcDatesErrMod', array('dep' => $dep, 'a' => $show($v['to']), 'b' => $show($v['mod'])));
        }
        if ($v['mod'] !== '' && $v['cancel'] !== '' && $v['mod'] > $v['cancel']) {
            $errors[] = bk_t('AcDatesErrCancel', array('dep' => $dep, 'a' => $show($v['mod']), 'b' => $show($v['cancel'])));
        }
        foreach (array('to', 'mod', 'cancel') as $k) {   // bytes: ASCII keys, for ucfirst() below
            if ($start !== '' && $v[$k] !== '' && $v[$k] >= $start) {
                $errors[] = bk_t('AcDatesErrStart', array('dep' => $dep, 'what' => bk_t('AcDatesCol' . ucfirst($k)), 'b' => $show($start)));
                break;
            }
        }
    }
    foreach ($rows as $o => $r) {
        $seen = array();
        for ($x = intval($o); isset($rows[$x]) && intval($rows[$x]['state'] ?? 1) === BK_SES_AFTER_FULL && !isset($seen[$x]);
            $x = intval($rows[$x]['after'] ?? 0)) $seen[$x] = true;
        if (isset($seen[$x])) {
            ksort($seen);
            $errors[] = bk_t('AcSesErrLoop', implode(', ', array_keys($seen)));
            break;
        }
    }
    return $errors;
}
