<?php
/**
 * lib/postpone.php — moves a competition to other days (admin/postpone.php).
 *
 * The core only changes the two dates of the competition: its departures, programme, finals and
 * warm-ups stay on the old days, and so do the registration limits. Here one new first day moves all
 * of them by the same number of days, at the same times; the organiser may adjust the departures and
 * the limits typed before saving.
 *
 * Never touched: the participants, their targets, the payments and the orders themselves.
 *  - an opening already past stays where it is: moving it would close registrations that are open;
 *  - the limits left to their default follow the departures (lib/sessionrules.php);
 *  - French rules: a competition from September on counts in the next season, and the age bounds of
 *    its classes are written with that offset when it is created (Modules/Sets/FR/lib.php,
 *    $NextYearClass). Crossing 1 September moves the bounds the same way; the participants whose age
 *    no longer fits their class are listed, never changed.
 *
 * Everything is written in one transaction. Doing it again with the old day brings everything back.
 *
 * The site sends no e-mail: the archers registered before the change are told in their space, with the
 * days they knew and the new ones (bk_pp_notice).
 */

if (defined('BK_POSTPONE_LOADED')) return;
define('BK_POSTPONE_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/sessionrules.php';
require_once dirname(__DIR__, 2) . '/prefs-lib.php';

/** Limits of a departure: form key => column. */
function bk_pp_limits()
{
    return array('from' => 'BdOpenFrom', 'to' => 'BdOpenTo', 'mod' => 'BdModUntil', 'cancel' => 'BdCancelUntil');
}

/** A date and time as the database keeps it, from a form field or a column; '' when there is none. */
function bk_pp_stamp($v)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/', trim((string) $v), $m)) return '';
    if (!checkdate(intval($m[2]), intval($m[3]), intval($m[1])) || intval($m[4] ?? 0) > 23 || intval($m[5] ?? 0) > 59) return '';
    return $m[1] . '-' . $m[2] . '-' . $m[3] . ' ' . ($m[4] ?? '00') . ':' . ($m[5] ?? '00') . ':' . ($m[6] ?? '00');
}

/** The day of a date and time, 'Y-m-d'. */
function bk_pp_day($v)
{
    return mb_substr((string) $v, 0, 10);
}

/** Seconds from $a to $b, on the clock of the competition: UTC, so that no change of hour counts. */
function bk_pp_gap($a, $b)
{
    $utc = new DateTimeZone('UTC');
    return (new DateTime($b, $utc))->getTimestamp() - (new DateTime($a, $utc))->getTimestamp();
}

/** $v moved by $seconds, 'Y-m-d H:i:s'; '' stays ''. */
function bk_pp_move($v, $seconds)
{
    $v = bk_pp_stamp($v);
    if ($v === '') return '';
    $d = new DateTime($v, new DateTimeZone('UTC'));
    return $d->setTimestamp($d->getTimestamp() + intval($seconds))->format('Y-m-d H:i:s');
}

/** 1 when the classes of this competition carry the French offset of the next season. */
function bk_pp_next_season($locRule, $from)
{
    return (string) $locRule === 'FR' && intval(mb_substr((string) $from, 5, 2)) >= 9 ? 1 : 0;
}

/**
 * What the competition has today, for the page and for the writing: ['from', 'to' (days), 'rule'
 * (ToLocRule), 'level', 'now', 'ses' => [SesOrder => ['name', 'start' ('' = no time typed), 'taken',
 * 'locked', 'lim' => the limits typed, by key]], 'preorder', 'closed' => the registration is over,
 * 'counts' => [what follows by itself => how many]]. null when the competition is gone.
 */
function bk_pp_state($tourId)
{
    $tourId = intval($tourId);
    $t = safe_fetch(safe_r_sql("SELECT ToWhenFrom, ToWhenTo, ToLocRule FROM Tournament WHERE ToId = $tourId"));
    if (!$t || bk_pp_stamp($t->ToWhenFrom) === '') return null;
    $cfg = bk_comp_config($tourId);
    $level = intval($cfg->BcPublishLevel ?? 1);
    $rules = $level === 3 ? bk_session_rules($tourId) : array();
    $out = array('from' => bk_pp_day($t->ToWhenFrom), 'to' => bk_pp_day($t->ToWhenTo), 'rule' => (string) $t->ToLocRule,
        'level' => $level, 'now' => bk_comp_now($tourId), 'ses' => array(), 'preorder' => '', 'counts' => array());
    foreach (bk_comp_sessions_read($tourId) as $s) {
        $o = intval($s->SesOrder);
        $r = $rules[$o] ?? null;
        $lim = array();
        foreach (bk_pp_limits() as $k => $col) {
            if ($r && ($v = bk_pp_stamp($r->$col)) !== '') $lim[$k] = $v;
        }
        $out['ses'][$o] = array('name' => (string) $s->SesName, 'start' => bk_pp_stamp(bk_session_start($s)),
            'taken' => intval($s->Pris), 'locked' => $r && intval($r->BdState) === BK_SES_CLOSED, 'lim' => $lim);
    }
    $period = $level > 1 ? bk_comp_period($tourId, $cfg) : array('to' => '');
    $out['closed'] = $period['to'] !== '' && $period['to'] < $out['now'];
    $rs = safe_r_sql("SELECT SgPreorderUntil FROM ShopSettings WHERE SgTournament = $tourId", false, true);
    if ($rs && ($r = safe_fetch($rs))) $out['preorder'] = bk_pp_stamp($r->SgPreorderUntil);

    // How much follows by itself. The tables of the newest ianseo versions may be missing.
    foreach (array(
        'program' => "SELECT COUNT(*) AS N FROM Scheduler WHERE SchTournament = $tourId AND SchDay > 0",
        'finals'  => "SELECT COUNT(DISTINCT FSScheduledDate, FSScheduledTime) AS N FROM FinSchedule WHERE FSTournament = $tourId AND FSScheduledDate > 0",
        'warmup'  => "SELECT COUNT(DISTINCT FwDay, FwTime) AS N FROM FinWarmup WHERE FwTournament = $tourId AND FwDay > 0",
        'robin'   => "SELECT COUNT(DISTINCT RrMatchScheduledDate, RrMatchScheduledTime) AS N FROM RoundRobinMatches
                      WHERE RrMatchTournament = $tourId AND RrMatchScheduledDate > 0",
        'orders'  => "SELECT COUNT(*) AS N FROM ShopOrders WHERE ShTournament = $tourId AND ShWantedAt IS NOT NULL
                      AND ShStatus IN ('placed', 'preparing', 'ready')",
    ) as $k => $sql) {
        $rs = safe_r_sql($sql, false, true);
        $n = $rs && ($r = safe_fetch($rs)) ? intval($r->N) : 0;
        if ($n > 0) $out['counts'][$k] = $n;
    }
    return $out;
}

/** Why the dates cannot be moved, a language key, or '': data blocked by the organiser, or shooting has begun. */
function bk_pp_refusal($tourId)
{
    $tourId = intval($tourId);
    if (IsBlocked(BIT_BLOCK_TOURDATA)) return 'PpErrBlocked';
    $shot = safe_fetch(safe_r_sql("SELECT EnId FROM Entries INNER JOIN Qualifications ON QuId = EnId
        WHERE EnTournament = $tourId AND QuScore > 0 LIMIT 1"));
    return $shot ? 'PpErrScores' : '';
}

/** The new dates proposed for $newFrom, in the shape of the form (bk_pp_apply). */
function bk_pp_proposal($st, $newFrom)
{
    $gap = bk_pp_gap($st['from'], $newFrom);
    $in = array('from' => $newFrom, 'to' => bk_pp_day(bk_pp_move($st['to'], $gap)), 'ses' => array(), 'lim' => array(),
        'preorder' => bk_pp_move($st['preorder'], $gap));
    foreach ($st['ses'] as $o => $s) {
        if ($s['start'] !== '') $in['ses'][$o] = bk_pp_move($s['start'], $gap);
        foreach ($s['lim'] as $k => $v) $in['lim'][$o][$k] = bk_pp_keeps($st, $k, $v) ? $v : bk_pp_move($v, $gap);
    }
    return $in;
}

/** An opening already past: it stays where it is, whatever the new days. */
function bk_pp_keeps($st, $limit, $value)
{
    return $limit === 'from' && $value <= $st['now'];
}

/**
 * The form, checked and completed from what the competition has: a field missing or left empty takes
 * the date moved by the same number of days. Returns [dates, errors (displayable)].
 */
function bk_pp_read($tourId, $st, $post)
{
    $errors = array();
    $from = bk_pp_stamp($post['from'] ?? '');
    $last = date('Y-m-d', strtotime(bk_today() . ' +2 years'));
    if ($from === '' || bk_pp_day($from) < bk_today() || bk_pp_day($from) > $last) {
        return array(null, array(bk_t('PpErrRange', array('from' => bk_date_fr(bk_today()), 'to' => bk_date_fr($last)))));
    }
    $in = bk_pp_proposal($st, bk_pp_day($from));
    // The fields have no seconds: a date left as proposed keeps its own.
    $pick = function ($typed, $proposed) {
        $n = bk_pp_stamp($typed ?? '');
        return $n === '' || mb_substr($n, 0, 16) === mb_substr($proposed, 0, 16) ? $proposed : $n;
    };
    $to = bk_pp_stamp($post['to'] ?? '');
    if ($to !== '') $in['to'] = bk_pp_day($to);
    if ($in['to'] < $in['from']) $errors[] = bk_t('PpErrOrder');
    foreach ($in['ses'] as $o => $v) {
        $in['ses'][$o] = $v = $pick($post['ses'][$o] ?? '', $v);
        if ($in['to'] >= $in['from'] && (bk_pp_day($v) < $in['from'] || bk_pp_day($v) > $in['to'])) {
            $errors[] = bk_t('PpErrOut', array('dep' => bk_t('DepCap', $o), 'date' => bk_date_time($v)));
        }
    }
    foreach ($in['lim'] as $o => $lim) {
        foreach ($lim as $k => $v) $in['lim'][$o][$k] = $pick($post['lim'][$o][$k] ?? '', $v);
    }
    if ($in['preorder'] !== '') $in['preorder'] = $pick($post['preorder'] ?? '', $in['preorder']);
    if (!$errors) {
        $rows = $starts = array();
        foreach (array_keys($st['ses']) as $o) {
            $rows[$o] = $in['lim'][$o] ?? array();
            $starts[$o] = $in['ses'][$o] ?? $in['from'] . ' 00:00:00';   // no time typed: the first day
        }
        $errors = bk_session_dates_check($tourId, $rows, $starts);
    }
    if (!$errors && $in === bk_pp_proposal($st, $st['from'])) $errors[] = bk_t('PpErrSame');
    return array($in, $errors);
}

/**
 * Writes the new dates (bk_pp_read). Returns the participants whose age no longer fits their class
 * after a change of season: [['name', 'class']].
 */
function bk_pp_apply($tourId, $st, $in)
{
    $tourId = intval($tourId);
    $gap = bk_pp_gap($st['from'], $in['from']);
    $days = intval(round($gap / 86400));
    $order = $days >= 0 ? 'DESC' : 'ASC';   // the day is part of the key: the far end first
    $moved = function ($col, $type = 'date') use ($days) {
        return "$col = IF($col > 0, DATE_ADD($col, INTERVAL $days DAY), $col)";
    };
    $missing = array(0, 1146);   // a table this version of ianseo does not have
    $before = bk_pp_ages($tourId);

    safe_w_BeginTransaction();
    safe_w_sql("UPDATE Tournament SET ToWhenFrom = " . StrSafe_DB($in['from']) . ", ToWhenTo = " . StrSafe_DB($in['to']) . " WHERE ToId = $tourId");

    // Departures: each by its own gap, all its distances with it.
    foreach ($in['ses'] as $o => $new) {
        $o = intval($o);
        $sGap = bk_pp_gap($st['ses'][$o]['start'], $new);
        if (!$sGap) continue;
        $sDays = intval(round(bk_pp_gap(bk_pp_day($st['ses'][$o]['start']), bk_pp_day($new)) / 86400));
        $rs = safe_r_sql("SELECT SesDtStart, SesDtEnd FROM Session WHERE SesTournament = $tourId AND SesOrder = $o AND SesType = 'Q'");
        if ($r = safe_fetch($rs)) {
            $set = array();
            foreach (array('SesDtStart', 'SesDtEnd') as $c) if (bk_pp_dated($r->$c)) $set[] = "$c = " . StrSafe_DB(bk_pp_move($r->$c, $sGap));
            if ($set) safe_w_sql("UPDATE Session SET " . implode(', ', $set) . " WHERE SesTournament = $tourId AND SesOrder = $o AND SesType = 'Q'");
        }
        $rs = safe_r_sql("SELECT DiDistance, DiDay, DiStart, DiWarmStart FROM DistanceInformation
            WHERE DiTournament = $tourId AND DiSession = $o AND DiType = 'Q' AND DiDay > 0");
        while ($r = safe_fetch($rs)) {
            $first = intval($r->DiDistance) === 1;
            $timed = $first || (string) $r->DiStart > '00:00:00';
            $start = $timed ? bk_pp_move($r->DiDay . ' ' . $r->DiStart, $sGap) : bk_pp_move($r->DiDay, $sDays * 86400);
            $set = "DiDay = " . StrSafe_DB(bk_pp_day($start)) . ", DiStart = " . StrSafe_DB(mb_substr($start, 11));
            if ((string) $r->DiWarmStart > '00:00:00') $set .= ", DiWarmStart = " . StrSafe_DB(mb_substr(bk_pp_move($r->DiDay . ' ' . $r->DiWarmStart, $sGap), 11));
            safe_w_sql("UPDATE DistanceInformation SET $set WHERE DiTournament = $tourId AND DiSession = $o AND DiType = 'Q'
                AND DiDistance = " . intval($r->DiDistance));
        }
    }

    if ($days) {
        safe_w_sql("UPDATE Session SET " . $moved('SesDtStart') . ", " . $moved('SesDtEnd') . " WHERE SesTournament = $tourId AND SesType <> 'Q'");
        safe_w_sql("UPDATE DistanceInformation SET " . $moved('DiDay') . " WHERE DiTournament = $tourId AND DiType <> 'Q'");
        safe_w_sql("UPDATE Scheduler SET " . $moved('SchDay') . ", " . $moved('SchDateStart') . ", " . $moved('SchDateEnd')
            . " WHERE SchTournament = $tourId ORDER BY SchDay $order");
        safe_w_sql("UPDATE FinSchedule SET " . $moved('FSScheduledDate') . " WHERE FSTournament = $tourId");
        safe_w_sql("UPDATE FinWarmup SET " . $moved('FwDay') . " WHERE FwTournament = $tourId ORDER BY FwDay $order");
        safe_w_sql("UPDATE RoundRobinMatches SET " . $moved('RrMatchScheduledDate') . " WHERE RrMatchTournament = $tourId", false, $missing);
        safe_w_sql("UPDATE RoundRobinGroup SET " . $moved('RrGrDateTime') . " WHERE RrGrTournament = $tourId", false, $missing);
        safe_w_sql("UPDATE RoundRobinLevel SET " . $moved('RrLevDateTime') . " WHERE RrLevTournament = $tourId", false, $missing);
        safe_w_sql("UPDATE RunArcheryRank SET " . $moved('RarStartlist') . " WHERE RarTournament = $tourId", false, $missing);
        safe_w_sql("UPDATE ShopOrders SET ShWantedAt = DATE_ADD(ShWantedAt, INTERVAL $days DAY)
            WHERE ShTournament = $tourId AND ShWantedAt IS NOT NULL AND ShStatus IN ('placed', 'preparing', 'ready')", false, $missing);
    }
    if ($in['preorder'] !== '') {
        safe_w_sql("UPDATE ShopSettings SET SgPreorderUntil = " . StrSafe_DB($in['preorder']) . " WHERE SgTournament = $tourId", false, $missing);
    }
    bk_pp_apply_booking($tourId, $st, $in, $gap);

    // Season crossed: the age bounds take the offset the core gives them at the creation.
    $turn = bk_pp_next_season($st['rule'], $st['from']) - bk_pp_next_season($st['rule'], $in['from']);
    if ($turn) {
        safe_w_sql("UPDATE Classes SET ClAgeFrom = IF(ClAgeFrom IN (1, 127), ClAgeFrom, ClAgeFrom + ($turn)),
            ClAgeTo = IF(ClAgeTo IN (1, 127), ClAgeTo, ClAgeTo + ($turn)) WHERE ClTournament = $tourId");
    }
    safe_w_Commit();

    bk_rcache(null);
    bk_session_rules($tourId, true);
    bk_comp_period_sync($tourId);
    return array_values(array_diff_key(bk_pp_ages($tourId), $before));
}

/** Is this column a real date (ianseo writes 0000-00-00 for "none")? */
function bk_pp_dated($v)
{
    return bk_pp_stamp($v) !== '';
}

/** The registration dates: the limits typed on each departure, then the competition's own columns. */
function bk_pp_apply_booking($tourId, $st, $in, $gap)
{
    foreach ($in['lim'] as $o => $lim) {
        $set = array();
        foreach (bk_pp_limits() as $k => $col) if (isset($lim[$k])) $set[] = "$col = " . StrSafe_DB($lim[$k]);
        if ($set) safe_w_sql("UPDATE BookingSessionRules SET " . implode(', ', $set) . " WHERE BdTournament = $tourId AND BdSession = " . intval($o));
    }
    // Outside the detailed level, the limits kept for it are not shown: they move alike.
    if ($st['level'] !== 3) {
        foreach (bk_session_rules($tourId) as $o => $r) {
            $set = array();
            foreach (bk_pp_limits() as $k => $col) {
                $v = bk_pp_stamp($r->$col);
                if ($v !== '' && !bk_pp_keeps($st, $k, $v)) $set[] = "$col = " . StrSafe_DB(bk_pp_move($v, $gap));
            }
            if ($set) safe_w_sql("UPDATE BookingSessionRules SET " . implode(', ', $set) . " WHERE BdTournament = $tourId AND BdSession = " . intval($o));
        }
    }
    // NOW() with the competition open: the clock BrCreated is written with (bk_register).
    $r = safe_fetch(safe_r_sql("SELECT BcOpenFrom, BcOpenTo, BcShopUntil, BcEarlyOpen, BcEarlyFrom, BcAdvancedBackup, BcMoved, NOW() AS BkNow
        FROM BookingCompetitions WHERE BcTournament = $tourId"));
    if (!$r) return;
    $set = array();
    foreach (bk_pp_columns($st, $in, $gap, (array) $r) as $c => $v) $set[] = "$c = " . StrSafe_DB($v);
    // The detailed settings kept aside while the simple level is on.
    $snap = json_decode((string) $r->BcAdvancedBackup, true);
    if (is_array($snap)) {
        $snap = array_merge($snap, bk_pp_columns($st, $in, $gap, $snap));
        $set[] = "BcAdvancedBackup = " . StrSafe_DB(json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    if ($in['from'] !== $st['from']) {
        $moves = json_decode((string) $r->BcMoved, true) ?: array();
        $moves[] = array('from' => $st['from'], 'to' => $st['to'], 'at' => (string) $r->BkNow);
        $set[] = "BcMoved = " . StrSafe_DB(json_encode($moves));
    }
    if ($set) safe_w_sql("UPDATE BookingCompetitions SET " . implode(', ', $set) . " WHERE BcTournament = $tourId");
}

/**
 * The days a registration was made for, when the competition has moved since: ['from', 'to', 'at' =>
 * last change]. null when they have not changed for this archer (registered since, or moved back), and
 * once the competition has begun. $r: a row of bk_my_registrations or bk_authored_registrations.
 */
function bk_pp_was($r)
{
    $moves = json_decode((string) ($r->BcMoved ?? ''), true);
    $day = bk_pp_day($r->ToWhenFrom);
    if (!is_array($moves) || !$moves || $day <= bk_today()) return null;
    // An entry of the organiser carries its last change, not its creation: the first days announced.
    $since = (string) ($r->BrByRole ?? '') === 'IMPORT' ? '' : (string) $r->BrCreated;
    foreach ($moves as $m) {
        if ($since > $m['at']) continue;
        return $m['from'] === $day ? null : array('from' => $m['from'], 'to' => $m['to'], 'at' => $moves[count($moves) - 1]['at']);
    }
    return null;
}

/**
 * Registrations this archer made for others on the competitions that have moved and are to come: what
 * bk_pp_was() reads, for the home page (bk_authored_registrations() reads much more).
 */
function bk_pp_mates_moved($archer)
{
    $out = array();
    $rs = safe_r_sql("SELECT BrTournament, BrCreated, BcMoved, ToName, ToWhenFrom, ToWhenTo
        FROM BookingRegistrations
        INNER JOIN BookingCompetitions ON BcTournament = BrTournament AND BcMoved IS NOT NULL
        INNER JOIN Tournament ON ToId = BrTournament
        WHERE BrArcher = " . intval($archer->BaId) . " AND BrLicence <> " . StrSafe_DB(bk_clean_licence($archer->BaLicence)) . "
          AND ToWhenFrom > " . StrSafe_DB(bk_today()) . " ORDER BY ToWhenFrom, BrId");
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/** "Competition postponed", the days before and the days now (HTML). $r: a registration, $was: bk_pp_was(). */
function bk_pp_moved_html($r, $was)
{
    return '<b>' . bk_e(bk_t($was['from'] < bk_pp_day($r->ToWhenFrom) ? 'PpMovedLater' : 'PpMovedEarlier')) . '</b> '
        . bk_e(bk_t('PpMovedDates', array('old' => bk_date_range($was['from'], $was['to']), 'new' => bk_date_range($r->ToWhenFrom, $r->ToWhenTo)))
            . ' ' . bk_t('PpMovedKept'));
}

/**
 * What the archer reads above their registrations $regs on one competition that has moved: the days,
 * that there is nothing to do, and until when they may cancel (bk_change_window). '' when nothing moved.
 */
function bk_pp_notice($tourId, $regs)
{
    $was = null;
    foreach ($regs as $r) if ($was = bk_pp_was($r)) break;
    if (!$was) return '';
    $cfg = bk_comp_config($tourId);
    $until = '';
    foreach ($regs as $r) {
        if ((string) ($r->BrByRole ?? '') === 'IMPORT' && intval($cfg->BcOpen ?? 0) !== 1) continue;
        $w = bk_change_window($tourId, $cfg, intval(!empty($r->BrLicHold) ? $r->BrHoldSession : $r->QuSession))['cancel'];
        if ($w['ok'] && ($until === '' || $w['until'] < $until)) $until = $w['until'];
    }
    return '<div class="bk-msg bk-msg-warn bk-moved">' . bk_pp_moved_html($regs[0], $was) . ' '
        . bk_e($until !== '' ? bk_t('PpMovedUntil', bk_date_time($until)) : bk_t('PpMovedAsk')) . '</div>';
}

/** Has this archer opened "My registrations" since that change? Kept with their account (prefs-lib.php). */
function bk_pp_seen($archer, $at)
{
    return (aut_prefs_read($archer->BaPrefs ?? '')['moved'] ?? '') >= preg_replace('/\D/', '', $at);
}

/** The changes listed in $regs are seen: the home page stops telling them. Never while an administrator observes. */
function bk_pp_mark_seen($archer, $regs)
{
    $last = '';
    foreach ($regs as $r) if (($was = bk_pp_was($r)) && $was['at'] > $last) $last = $was['at'];
    if ($last === '' || !empty($archer->BK_IMP) || bk_pp_seen($archer, $last)) return;
    $new = aut_prefs_with($archer->BaPrefs ?? '', 'moved', preg_replace('/\D/', '', $last));
    if ($new === null) return;
    safe_w_sql("UPDATE BookingArchers SET BaPrefs = " . StrSafe_DB($new) . " WHERE BaId = " . intval($archer->BaId));
    $archer->BaPrefs = $new;
}

/** New values of the dated columns of BookingCompetitions among $row (the row, or the snapshot): only those that change. */
function bk_pp_columns($st, $in, $gap, $row)
{
    $out = array();
    $v = bk_pp_stamp($row['BcOpenFrom'] ?? '');
    if ($v !== '' && !bk_pp_keeps($st, 'from', $v)) $out['BcOpenFrom'] = bk_pp_move($v, $gap);
    // The simple level closes with the competition, whose length may have changed.
    $v = bk_pp_stamp($row['BcOpenTo'] ?? '');
    if ($v !== '') $out['BcOpenTo'] = bk_pp_day($v) === $st['to'] ? $in['to'] . ' ' . mb_substr($v, 11) : bk_pp_move($v, $gap);
    $v = bk_pp_stamp($row['BcShopUntil'] ?? '');
    if ($v !== '') $out['BcShopUntil'] = bk_pp_move($v, $gap);
    $early = json_decode((string) ($row['BcEarlyOpen'] ?? ''), true);
    if (is_array($early) && $early) {
        $first = '';
        foreach ($early as $i => $rule) {
            $f = bk_pp_stamp($rule['f'] ?? '');
            if ($f === '') continue;
            if (!bk_pp_keeps($st, 'from', $f)) $early[$i]['f'] = $f = bk_pp_move($f, $gap);
            if ($first === '' || $f < $first) $first = $f;
        }
        $out['BcEarlyOpen'] = json_encode($early, JSON_UNESCAPED_SLASHES);
        if ($first !== '') $out['BcEarlyFrom'] = $first;
    }
    return $out;
}

/** Participants whose age does not fit their age class today: [EnId => ['name', 'class']]. */
function bk_pp_ages($tourId)
{
    $out = array();
    $rs = safe_r_sql("SELECT EnId, EnFirstName, EnName, EnAgeClass
        FROM Entries
        INNER JOIN Tournament ON ToId = EnTournament
        INNER JOIN Classes ON ClTournament = EnTournament AND ClId = EnAgeClass
        WHERE EnTournament = " . intval($tourId) . " AND EnDob > 0 AND ClAthlete = 1
          AND YEAR(ToWhenTo) - YEAR(EnDob) NOT BETWEEN ClAgeFrom AND ClAgeTo
        ORDER BY EnFirstName, EnName");
    while ($r = safe_fetch($rs)) $out[intval($r->EnId)] = array('name' => trim($r->EnFirstName . ' ' . $r->EnName), 'class' => (string) $r->EnAgeClass);
    return $out;
}
