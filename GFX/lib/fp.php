<?php
/**
 * Fingerprints: what the output pages need on every poll.
 *
 * Kept apart from lib/data.php on purpose. Building a picture needs the core's ranking
 * libraries (Obj_RankFactory, arrow tables), about 15 ms just to load; telling an output page
 * "nothing new" needs none of them. api/state.php loads this file, compares, and loads
 * lib/data.php only when a picture must be rebuilt.
 *
 * Only plain, indexed queries here, and no core library.
 */

/**
 * Every match the scorers marked as live, in the order of the schedule.
 *
 * The core's getMatchLive() returns one of them with no order: with two matches live at once
 * (bronze and gold on two targets, two team matches), the picture could jump from one to the
 * other between two polls. Same query, sorted, and all of them for the control page.
 * Kept to indexed columns: it runs on every poll of every output.
 *
 * @param int $t
 * @return array list of ['t', 'e', 'm']
 */
function gfx_live_refs($t) {
    static $cache = [];
    $t = (int)$t;
    if (isset($cache[$t])) return $cache[$t];
    $q = safe_r_sql("(SELECT 0 AS Team, FinEvent AS Event, FinMatchNo AS MatchNo, FSScheduledDate AS Day, FSScheduledTime AS Hour
            FROM Finals USE INDEX (FinLive)
            LEFT JOIN FinSchedule ON FSTournament=FinTournament AND FSTeamEvent=0 AND FSEvent=FinEvent AND FSMatchNo=FinMatchNo
            WHERE FinLive='1' AND FinTournament={$t} AND FinMatchNo%2=0)
        UNION ALL
        (SELECT 1, TfEvent, TfMatchNo, FSScheduledDate, FSScheduledTime
            FROM TeamFinals USE INDEX (TfLive)
            LEFT JOIN FinSchedule ON FSTournament=TfTournament AND FSTeamEvent=1 AND FSEvent=TfEvent AND FSMatchNo=TfMatchNo
            WHERE TfLive='1' AND TfTournament={$t} AND TfMatchNo%2=0)
        UNION ALL
        (SELECT RrMatchTeam, RrMatchEvent, RrMatchMatchNo + RrMatchRound*100 + RrMatchGroup*10000 + RrMatchLevel*1000000,
                RrMatchScheduledDate, RrMatchScheduledTime
            FROM RoundRobinMatches
            WHERE RrMatchLive=1 AND RrMatchTournament={$t} AND RrMatchMatchNo%2=0)
        ORDER BY Day IS NULL, Day, Hour, Team, Event, MatchNo");
    $out = [];
    while ($r = safe_fetch($q)) {
        $out[] = ['t' => (int)$r->Team, 'e' => (string)$r->Event, 'm' => (int)$r->MatchNo];
    }
    return $cache[$t] = $out;
}

/**
 * The match the pictures follow when the operator chose "live": the first live one.
 *
 * @param int $t
 * @return array|null ['t' => team, 'e' => event, 'm' => match number of the left side]
 */
function gfx_live_ref($t) {
    $all = gfx_live_refs($t);
    return $all ? $all[0] : null;
}

/**
 * The match a picture is about: the live one, or the one the operator chose.
 *
 * @param int $t
 * @param array $p Item parameters: ref = 'live', or t/e/m.
 * @return array|null
 */
function gfx_ref($t, array $p) {
    if (($p['ref'] ?? 'live') === 'live') return gfx_live_ref($t);
    if (!isset($p['e'], $p['m'])) return null;
    $m = (int)$p['m'];
    return ['t' => empty($p['t']) ? 0 : 1, 'e' => (string)$p['e'], 'm' => $m <= 256 ? $m - $m % 2 : $m];
}


/**
 * Split a round-robin match number the way the core's getMatchLive() builds it.
 *
 * @param int $m
 * @return array level, group, round, match.
 */
function gfx_rr_split($m) {
    return [
        'level' => intdiv($m, 1000000),
        'group' => intdiv($m % 1000000, 10000),
        'round' => intdiv($m % 10000, 100),
        'match' => $m % 100,
    ];
}


/**
 * Fingerprint of a match: changes with every arrow, confirmation or live switch.
 *
 * @param int $t
 * @param array|null $ref
 * @return string
 */
function gfx_match_fp($t, $ref) {
    if (!$ref) return '-';
    $t = (int)$t;
    $e = StrSafe_DB($ref['e']);
    $m = (int)$ref['m'];
    if ($m > 256) {
        $s = gfx_rr_split($m);
        $sql = "SELECT GROUP_CONCAT(CONCAT_WS('/', RrMatchArrowstring, RrMatchTiebreak, RrMatchTbClosest, RrMatchSetPoints,
                RrMatchScore, RrMatchSetScore, RrMatchWinLose, RrMatchConfirmed, RrMatchShootFirst, RrMatchLive, RrMatchAthlete,
                RrMatchIrmType, RrMatchStatus) ORDER BY RrMatchMatchNo SEPARATOR '|') AS Fp
            FROM RoundRobinMatches
            WHERE RrMatchTournament={$t} AND RrMatchTeam=" . (int)$ref['t'] . " AND RrMatchEvent={$e}
              AND RrMatchLevel={$s['level']} AND RrMatchGroup={$s['group']} AND RrMatchRound={$s['round']}
              AND RrMatchMatchNo IN ({$s['match']}, " . ($s['match'] + 1) . ")";
    } elseif ($ref['t']) {
        $sql = "SELECT GROUP_CONCAT(CONCAT_WS('/', TfArrowstring, TfTiebreak, TfTbClosest, TfSetPoints, TfScore, TfSetScore,
                TfWinLose, TfConfirmed, TfShootFirst, TfLive, TfTeam, TfSubTeam, TfIrmType, TfStatus) ORDER BY TfMatchNo SEPARATOR '|') AS Fp
            FROM TeamFinals WHERE TfTournament={$t} AND TfEvent={$e} AND TfMatchNo IN ({$m}, " . ($m + 1) . ")";
    } else {
        $sql = "SELECT GROUP_CONCAT(CONCAT_WS('/', FinArrowstring, FinTiebreak, FinTbClosest, FinSetPoints, FinScore, FinSetScore,
                FinWinLose, FinConfirmed, FinShootFirst, FinLive, FinAthlete, FinIrmType, FinStatus) ORDER BY FinMatchNo SEPARATOR '|') AS Fp
            FROM Finals WHERE FinTournament={$t} AND FinEvent={$e} AND FinMatchNo IN ({$m}, " . ($m + 1) . ")";
    }
    $r = safe_fetch(safe_r_sql($sql));
    return md5($ref['t'] . $ref['e'] . $m . ($r ? (string)$r->Fp : ''));
}


/**
 * Fingerprint of everything about an event: brackets, final ranking, qualification ranking.
 *
 * @param int $t
 * @param int $team
 * @param string $event
 * @return string
 */
function gfx_event_fp($t, $team, $event) {
    $t = (int)$t;
    $e = StrSafe_DB($event);
    $r = safe_fetch(safe_r_sql("SELECT EvQualLastUpdate, EvFinalLastUpdate FROM Events
        WHERE EvTournament={$t} AND EvTeamEvent=" . (int)$team . " AND EvCode={$e}"));
    $tbl = $team ? "SELECT MAX(TfDateTime) AS Last FROM TeamFinals WHERE TfTournament={$t} AND TfEvent={$e}"
                 : "SELECT MAX(FinDateTime) AS Last FROM Finals WHERE FinTournament={$t} AND FinEvent={$e}";
    $f = safe_fetch(safe_r_sql($tbl));
    return md5(($r ? $r->EvQualLastUpdate . $r->EvFinalLastUpdate : '') . ($f ? $f->Last : ''));
}


/**
 * Fingerprint of the whole competition's matches, for the schedule picture.
 *
 * @param int $t
 * @return string
 */
function gfx_schedule_fp($t) {
    $t = (int)$t;
    $a = safe_fetch(safe_r_sql("SELECT MAX(FinDateTime) AS Last FROM Finals WHERE FinTournament={$t}"));
    $b = safe_fetch(safe_r_sql("SELECT MAX(TfDateTime) AS Last FROM TeamFinals WHERE TfTournament={$t}"));
    $c = safe_fetch(safe_r_sql("SELECT MAX(RrMatchDateTime) AS Last FROM RoundRobinMatches WHERE RrMatchTournament={$t}"));
    return md5(($a ? $a->Last : '') . ($b ? $b->Last : '') . ($c ? $c->Last : ''));
}


/**
 * Fingerprint of an item on air: what, besides the operator's own changes, can make it move.
 *
 * @param int $t
 * @param array $item
 * @return string
 */
function gfx_item_fp($t, array $item) {
    $p = (array)($item['p'] ?? []);
    switch ($item['g']) {
        case 'score': case 'present':
            return gfx_match_fp($t, gfx_ref($t, $p));
        case 'name': case 'bio': case 'stats':
            return !empty($p['side']) ? gfx_match_fp($t, gfx_ref($t, $p)) : '';
        case 'bracket': case 'ranking': case 'podium': case 'medals': case 'flags': case 'ceremony':
            return gfx_event_fp($t, (int)($p['t'] ?? 0), (string)($p['e'] ?? ''));
        case 'schedule':
            return gfx_schedule_fp($t);
        case 'officials':
            // Only the match it is about can change it; the rotation itself is saved with the texts.
            return $item['v'] === 'match' ? json_encode(gfx_ref($t, $p)) : '';
    }
    return '';
}
