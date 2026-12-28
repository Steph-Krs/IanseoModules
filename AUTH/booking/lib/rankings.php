<?php
/**
 * lib/rankings.php — copy of the FFTA national rankings the competitions of this server need
 * (minimum scores and ranks asked by an organiser, lib/minima.php).
 *
 * Three tables (schema v49):
 *   BookingRankCatalogs (Rq) which rankings a season and a discipline have, and when that was read;
 *   BookingRankLists    (Rl) one row per FFTA ranking (its id is the federation's);
 *   BookingRankEntries  (Rk) one row per archer of a ranking: licence, age class, club, national
 *                            rank, regional and departmental ranks (worked out here: rank among
 *                            the archers of the same ranking whose club number starts with the
 *                            same 2 digits — league — or 4 — league and department, standard
 *                            ties; checked against the federation's regional rank on 49 801 rows),
 *                            the scores of the ranking and their average. No name is kept.
 *
 * TARGETED reading, never the whole federation (bk_rk_plan()): only the rankings a competition
 * with minima needs — its season and the one before, its discipline, the bows, sexes and age
 * classes of its minima (plus the age class below, for the previous season) — from a few hours
 * before its registrations open until its last day. Nothing needed: nothing read. A ranking is
 * read again only once the federation may have updated it (config "rankings.slots", by default
 * 08:30 and 14:30, server time), and a season stops being read once frozen (16 October, 31 by
 * default to leave room for corrections: "rankings.freeze"). Three seasons are kept: the current
 * one and the two before.
 *
 * Settings (AUTH config.local.json → "rankings", all optional): "slots" ["HH:MM", …],
 * "lead_hours" 6, "freeze" "10-31", "max_per_run" 60, "pause" 3 (seconds between requests).
 */

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/rank-source.php';
require_once __DIR__ . '/competition.php';   // bk_comp_from_sql

/** Settings with their defaults. */
function bk_rk_cfg()
{
    static $c = null;
    if ($c !== null) return $c;
    $all = function_exists('aut_local_config') ? aut_local_config() : array();
    $r = (isset($all['rankings']) && is_array($all['rankings'])) ? $all['rankings'] : array();
    $slots = array();
    foreach ((array) ($r['slots'] ?? array('08:30', '14:30')) as $s) {
        if (is_string($s) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s)) $slots[] = $s;
    }
    sort($slots);
    $freeze = (isset($r['freeze']) && is_string($r['freeze']) && preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $r['freeze'])) ? $r['freeze'] : '10-31';
    $c = array(
        'slots'       => $slots ?: array('08:30', '14:30'),
        'lead_hours'  => max(0, min(72, (int) ($r['lead_hours'] ?? 6))),
        'freeze'      => $freeze,
        'max_per_run' => max(1, min(500, (int) ($r['max_per_run'] ?? 60))),
        'pause'       => max(1.0, min(30.0, (float) ($r['pause'] ?? 3))),
    );
    return $c;
}

/** FFTA season of a date (Y-m-d): named by the year it ends, from 1 September. */
function bk_rk_season_of($ymd)
{
    $y = (int) substr($ymd, 0, 4);   // bytes: ASCII date
    $m = (int) substr($ymd, 5, 2);   // bytes: ASCII date
    return $m >= 9 ? $y + 1 : $y;
}

/** Current season, server time. */
function bk_rk_season_now()
{
    return bk_rk_season_of((new DateTime('now', bk_server_tz()))->format('Y-m-d'));
}

/** Seasons kept: the current one and the two before. */
function bk_rk_seasons_kept()
{
    $s = bk_rk_season_now();
    return array($s, $s - 1, $s - 2);
}

/** UTC 'Y-m-d H:i:s' of a server-time date-time. */
function bk_rk_utc(DateTime $d)
{
    $u = clone $d;
    $u->setTimezone(new DateTimeZone('UTC'));
    return $u->format('Y-m-d H:i:s');
}

/** Last moment the federation may have updated its rankings (last slot passed), UTC. */
function bk_rk_last_slot_utc()
{
    $tz = bk_server_tz();
    $now = new DateTime('now', $tz);
    $best = null;
    foreach (array(0, 1) as $back) {
        $day = (clone $now)->modify("-$back day")->format('Y-m-d');
        foreach (bk_rk_cfg()['slots'] as $s) {
            $t = new DateTime("$day $s:00", $tz);
            if ($t <= $now && ($best === null || $t > $best)) $best = $t;
        }
        if ($best) break;
    }
    return bk_rk_utc($best ?: $now);
}

/** Moment season $season is frozen (the day after its freeze date, server time), UTC. */
function bk_rk_freeze_utc($season)
{
    $t = new DateTime(((int) $season) . '-' . bk_rk_cfg()['freeze'] . ' 00:00:00', bk_server_tz());
    $t->modify('+1 day');
    return bk_rk_utc($t);
}

/** Is season $season frozen now? */
function bk_rk_frozen($season)
{
    return gmdate('Y-m-d H:i:s') >= bk_rk_freeze_utc($season);
}

/** Moment from which a copy read at UTC $readAt is out of date ('' = never read: out of date). */
function bk_rk_stale($season, $readAt)
{
    if ($readAt === null || $readAt === '') return true;
    if (bk_rk_frozen($season)) return $readAt < bk_rk_freeze_utc($season);
    return $readAt < bk_rk_last_slot_utc();
}

/**
 * Discipline of a competition as an FFTA ranking code: S indoor, T outdoor, C field, 3, N
 * nature; I and H for their para versions. '' when the federation publishes no ranking for it
 * (beursault, run archery).
 */
function bk_rk_comp_disc($type, $subrule, $typeName)
{
    require_once __DIR__ . '/competition.php';
    $d = bk_comp_discipline($type, $subrule, $typeName);
    $map = array('salle' => 'S', 'ext' => 'T', 'campagne' => 'C', '3d' => '3', 'nature' => 'N');
    $c = $map[$d['key']] ?? '';
    if ($d['para'] && $c === 'S') return 'I';
    if ($d['para'] && $c === 'T') return 'H';
    return $c;
}

/**
 * Category of a class of the French set: ['age' => 'U18', 'sex' => 'H'|'F', 'level' => 'I'|'N'|'']
 * — the outdoor round is international with the H/F suffixes, national with M/W (the set's own
 * convention). null for a class without an age or a sex (DEC, mixed…).
 */
function bk_rk_class_parts($class, $disc)
{
    if (!preg_match('/^(U11|U13|U15|U18|U21|S1|S2|S3)([HFMW])$/', (string) $class, $m)) return null;
    $sex = ($m[2] === 'H' || $m[2] === 'M') ? 'H' : 'F';
    $level = '';
    if ($disc === 'T' || $disc === 'H') $level = ($m[2] === 'H' || $m[2] === 'F') ? 'I' : 'N';
    return array('age' => $m[1], 'sex' => $sex, 'level' => $level);
}

/**
 * Rankings a division of the French set is ranked in, for a competition of discipline $disc (S, T,
 * C, 3, N): ['disc', 'bow', 'para'], or null when the federation publishes none. Able-bodied bows
 * keep the competition's discipline. The para divisions of an indoor or outdoor round (a French
 * round "with para" mixes both) are in the para rankings — I indoor, H outdoor — named by their
 * para class and, for some, their bow ('' = all bows). Codes of Modules/Sets/FR/lib.php.
 */
function bk_rk_div_target($div, $disc)
{
    $able = in_array($disc, array('3', 'N'), true) ? array('CL', 'CO', 'AC', 'AD', 'TL') : array('CL', 'CO', 'BB', 'AD');
    if (in_array((string) $div, $able, true)) return array('disc' => $disc, 'bow' => (string) $div, 'para' => '');
    if ($disc !== 'S' && $disc !== 'T') return null;
    $para = array(
        'OPCL' => array('OPEN', 'CL'), 'OPCO' => array('OPEN', 'CO'),
        'FECL' => array('FEDERAL', 'CL'), 'FECO' => array('FEDERAL', 'CO'),
        'CHCL' => array('CHALLENGE', 'CL'), 'CHCO' => array('CHALLENGE', 'CO'),
        'CRCL' => array('CRITERIUM', 'CL'), 'CRCO' => array('CRITERIUM', 'CO'),
        'HLCL' => array('HV LIBRE', 'CL'), 'HLCO' => array('HV LIBRE', 'CO'),
        'HV1' => array('HV1', ''), 'HV2' => array('HV2-3', ''), 'W1' => array('W1', ''),
        'SU1' => array('SUPPORT 1', 'CL'), 'SU2' => array('SUPPORT 2', 'CL'),
    );
    if (!isset($para[$div])) return null;
    return array('disc' => $disc === 'S' ? 'I' : 'H', 'bow' => $para[$div][1], 'para' => $para[$div][0]);
}

/**
 * Ranking category of a category (division $div, class $cls) of a competition of discipline $disc:
 * ['disc', 'level', 'bow', 'sex', 'age', 'para'], or null when it has none (discovery, a class
 * without an age or a sex, a division without a ranking).
 */
function bk_rk_cat_target($div, $cls, $disc)
{
    $t = bk_rk_div_target($div, $disc);
    if (!$t) return null;
    $p = bk_rk_class_parts($cls, $t['disc']);
    if (!$p) return null;
    return array('disc' => $t['disc'], 'level' => $p['level'], 'bow' => $t['bow'], 'sex' => $p['sex'], 'age' => $p['age'], 'para' => $t['para']);
}

/** Need key of a ranking category for season $season and age class $age ('' = every age). */
function bk_rk_target_key($season, $tg, $age, $scratch)
{
    // Every para ranking is a scratch one ("OPEN Scratch…"), but those of the young are not: the
    // organiser's scratch option means nothing there.
    return bk_rk_need_key($season, $tg['disc'], $tg['level'], $tg['bow'], $tg['sex'], $age, $tg['para'] !== '' ? 0 : $scratch, $tg['para']);
}

/**
 * Minimum of every category of a competition, from the minima set per individual event
 * ($rules['ev']: event code => value): ['DIV|CLS' => value]. An event that groups several
 * categories gives its minimum to each of them — each is then compared to its own national
 * ranking. A category in two events with a minimum takes the stricter one.
 */
function bk_rk_cat_min($tourId, $rules)
{
    static $cache = array();
    $ev = array();
    foreach ((array) ($rules['ev'] ?? array()) as $code => $v) {
        if (is_numeric($v) && $v > 0) $ev[(string) $code] = 0 + $v;
    }
    if (!$ev) return array();
    $rank = strpos((string) ($rules['crit'] ?? ''), 'rank') === 0;
    $ck = intval($tourId) . '|' . ($rank ? 1 : 0) . '|' . json_encode($ev);
    if (isset($cache[$ck])) return $cache[$ck];
    $out = array();
    $rs = safe_r_sql("SELECT EcCode, EcDivision, EcClass FROM EventClass
        INNER JOIN Events ON EvTournament = EcTournament AND EvCode = EcCode AND EvTeamEvent = 0
        WHERE EcTournament = " . intval($tourId) . " AND EcTeamEvent = 0 AND EvCodeParent = ''");
    while ($r = safe_fetch($rs)) {
        if (!isset($ev[(string) $r->EcCode])) continue;
        $k = $r->EcDivision . '|' . $r->EcClass;
        $v = $ev[(string) $r->EcCode];
        $out[$k] = isset($out[$k]) ? ($rank ? min($out[$k], $v) : max($out[$k], $v)) : $v;
    }
    return $cache[$ck] = $out;
}

/** Age classes in order. */
function bk_rk_ages()
{
    return array('U11', 'U13', 'U15', 'U18', 'U21', 'S1', 'S2', 'S3');
}

/** Age class below $age ('' for U11). */
function bk_rk_age_below($age)
{
    $a = bk_rk_ages();
    $i = array_search($age, $a, true);
    return ($i === false || $i === 0) ? '' : $a[$i - 1];
}

/** Key of what a competition needs: season|disc|level|bow|sex|age|scratch|para. */
function bk_rk_need_key($season, $disc, $level, $bow, $sex, $age, $scratch, $para = '')
{
    return implode('|', array((int) $season, $disc, $level, $bow, $sex, $age, $scratch ? 1 : 0, $para));
}

/**
 * Competitions whose minima are switched on and which still accept registrations, or will soon.
 * Returns [ToId => ['rules' => [...], 'disc', 'season', 'name', 'opens' => local datetime|'',
 * 'ends' => Y-m-d]].
 */
function bk_rk_competitions($all = false)
{
    bk_schema();
    $lead = (int) bk_rk_cfg()['lead_hours'];
    $now = bk_local_now_sql('ToTimeZone');
    // The first archers registering are those of an early opening.
    $from = bk_comp_from_sql();
    $rs = safe_r_sql("SELECT BcTournament, BcRankRules, $from AS BcOpenFrom, ToName, ToCode, ToWhenFrom, ToWhenTo,
            ToType, ToTypeSubRule, ToTypeName,
            ($from IS NULL OR $from <= DATE_ADD($now, INTERVAL $lead HOUR)) AS Due
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
        WHERE BcOpen = 1 AND BcRankRules IS NOT NULL AND BcRankRules <> ''
          AND ToWhenTo >= DATE($now)");
    $out = array();
    while ($rs && ($r = safe_fetch($rs))) {
        $rules = json_decode((string) $r->BcRankRules, true);
        if (!is_array($rules) || empty($rules['on'])) continue;
        if (!$all && !intval($r->Due)) continue;
        $disc = (string) ($rules['disc'] ?? '');
        if (!in_array($disc, bk_rs_disciplines(), true)) $disc = bk_rk_comp_disc($r->ToType, $r->ToTypeSubRule, $r->ToTypeName);
        if ($disc === '') continue;
        $out[(int) $r->BcTournament] = array(
            'rules' => $rules, 'disc' => $disc, 'cats' => bk_rk_cat_min((int) $r->BcTournament, $rules), 'season' => bk_rk_season_of((string) $r->ToWhenFrom),
            'name' => (string) $r->ToName, 'code' => (string) $r->ToCode,
            'opens' => (string) $r->BcOpenFrom, 'ends' => (string) $r->ToWhenTo, 'due' => (bool) intval($r->Due),
        );
    }
    return $out;
}

/**
 * One competition with minima set, switched on or not, open or not — what bk_rk_competitions()
 * gives for it — or null when it has no minimum (the administrator's re-reading).
 */
function bk_rk_comp_one($tourId)
{
    bk_schema();
    $tourId = (int) $tourId;
    $r = safe_fetch(safe_r_sql("SELECT BcTournament, BcRankRules, " . bk_comp_from_sql() . " AS BcOpenFrom, ToName, ToCode, ToWhenFrom, ToWhenTo,
            ToType, ToTypeSubRule, ToTypeName
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament WHERE BcTournament = $tourId", false, true));
    if (!$r) return null;
    $rules = json_decode((string) $r->BcRankRules, true);
    if (!is_array($rules)) return null;
    $disc = (string) ($rules['disc'] ?? '');
    if (!in_array($disc, bk_rs_disciplines(), true)) $disc = bk_rk_comp_disc($r->ToType, $r->ToTypeSubRule, $r->ToTypeName);
    if ($disc === '') return null;
    $cats = bk_rk_cat_min($tourId, $rules);
    if (!$cats) return null;
    return array('rules' => $rules, 'disc' => $disc, 'cats' => $cats, 'season' => bk_rk_season_of((string) $r->ToWhenFrom),
        'name' => (string) $r->ToName, 'code' => (string) $r->ToCode, 'opens' => (string) $r->BcOpenFrom,
        'ends' => (string) $r->ToWhenTo, 'due' => true);
}

/**
 * Reads again, now, what one competition's minima need — the catalogues and every ranking, up to
 * date or not (the federation corrected a ranking, a doubt about the copy). Same politeness as the
 * scheduled runs: one request every "pause" seconds, at most "max_per_run", stop at the first
 * failure; what was read less than 10 minutes ago is not asked again. Under the lock of the
 * scheduled runs: refused while one reads ('busy'). Returns bk_rk_run()'s result plus 'busy' and
 * 'none' (nothing to read: no minimum).
 */
function bk_rk_reread($tourId, $say = null, $max = null)
{
    $out = array('catalogs' => 0, 'lists' => 0, 'rows' => 0, 'failed' => '', 'left' => 0, 'busy' => false, 'none' => false);
    $c = bk_rk_comp_one($tourId);
    if (!$c) { $out['none'] = true; return $out; }
    $lock = @fopen(dirname(__DIR__) . '/cron/.rankings.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) { $out['busy'] = true; return $out; }
    @set_time_limit(0);
    $cfg = bk_rk_cfg();
    if ($max === null) $max = $cfg['max_per_run'];
    $say = is_callable($say) ? $say : function ($s) {};
    $recent = gmdate('Y-m-d H:i:s', time() - 600);
    $kept = bk_rk_seasons_kept();
    $needs = array();
    foreach (bk_rk_comp_needs($c) as $k => $_) {
        if (in_array((int) strtok($k, '|'), $kept, true)) $needs[$k] = true;
    }
    $done = 0;
    $wait = function () use (&$done, $cfg) {
        if ($done > 0) usleep((int) ($cfg['pause'] * 1000000));
        $done++;
    };
    try {
        $cats = array();
        foreach ($needs as $k => $_) {
            $p = explode('|', $k);
            $cats[$p[0] . '|' . $p[1]] = array((int) $p[0], $p[1]);
        }
        foreach ($cats as $sd) {
            $cat = bk_rk_catalog($sd[0], $sd[1]);
            if ($cat && $cat->RqStatus === 'ok' && (string) $cat->RqReadAt >= $recent) continue;
            if ($done >= $max) { $out['left']++; continue; }
            $wait();
            $r = bk_rk_store_catalog($sd[0], $sd[1], bk_rs_list($sd[0], $sd[1]));
            $say("Catalogue {$sd[0]} {$sd[1]}: " . ($r['ok'] ? $r['lists'] . ' rankings' : 'FAILED (' . $r['err'] . ')'));
            if (!$r['ok']) { $out['failed'] = "catalogue {$sd[0]} {$sd[1]}: {$r['err']}"; return $out; }
            $out['catalogs']++;
        }
        $lists = array();
        foreach ($needs as $k => $_) {
            foreach (bk_rk_lists_for($k) as $id => $l) {
                if ($l->RlReadAt !== null && (string) $l->RlReadAt >= $recent && $l->RlStatus === 'ok') continue;
                $lists[$id] = $l;
            }
        }
        $i = 0;
        foreach ($lists as $id => $l) {
            if ($done >= $max) { $out['left'] = count($lists) - $i; break; }
            $i++;
            $wait();
            $r = bk_rk_store_list($id, bk_rs_read($id));
            $say("Ranking $id ({$l->RlSeason}, {$l->RlName}): " . ($r['ok'] ? $r['rows'] . ' archers' : 'FAILED (' . $r['err'] . ')'));
            if (!$r['ok']) { $out['failed'] = "ranking $id: {$r['err']}"; $out['left'] = count($lists) - $i; return $out; }
            $out['lists']++;
            $out['rows'] += $r['rows'];
        }
        return $out;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
        if (function_exists('aut_job_log') && !$out['none'] && !$out['busy']) {
            if ($out['failed'] !== '') aut_job_log('rankings', 'fail', 'JbRankFail', array('err' => $out['failed']));
            else aut_job_log('rankings', $out['left'] > 0 ? 'warn' : 'ok', 'JbRankReread',
                array('code' => $c['code'], 'lists' => $out['lists'], 'rows' => $out['rows'], 'left' => $out['left']));
        }
    }
}

/**
 * Needs of one competition: [need key => true] — every category of its events with a minimum
 * (an event grouping U18 and U21 needs both rankings), and with "previous season" the same
 * category and the age class below in the season before.
 */
function bk_rk_comp_needs($c)
{
    $needs = array();
    $rules = $c['rules'];
    $scratch = !empty($rules['scratch']);
    $prev = !empty($rules['prev']);
    foreach ((array) ($c['cats'] ?? array()) as $cat => $val) {
        $p = explode('|', (string) $cat);
        if (count($p) !== 2) continue;
        $tg = bk_rk_cat_target($p[0], $p[1], $c['disc']);
        if (!$tg) continue;
        $needs[bk_rk_target_key($c['season'], $tg, $tg['age'], $scratch)] = true;
        if ($prev) {
            foreach (array($tg['age'], bk_rk_age_below($tg['age'])) as $age) {
                if ($age !== '') $needs[bk_rk_target_key($c['season'] - 1, $tg, $age, $scratch)] = true;
            }
        }
    }
    return $needs;
}

/** Catalogue state of a season and a discipline (row or null). */
function bk_rk_catalog($season, $disc)
{
    $rs = safe_r_sql("SELECT * FROM BookingRankCatalogs WHERE RqSeason = " . (int) $season . " AND RqDisc = " . StrSafe_DB($disc), false, true);
    return $rs ? (safe_fetch($rs) ?: null) : null;
}

/** Does the catalogue of a season and a discipline need reading? Once a day, once when frozen. */
function bk_rk_catalog_stale($season, $disc)
{
    $c = bk_rk_catalog($season, $disc);
    if (!$c || $c->RqStatus !== 'ok') return true;
    if (bk_rk_frozen($season)) return (string) $c->RqReadAt < bk_rk_freeze_utc($season);
    return (string) $c->RqReadAt < gmdate('Y-m-d H:i:s', time() - 86400);
}

/**
 * Rankings of the catalogue matching a need key (age '' = every age class). Para: the rankings of
 * the para class, for the bow or for all bows, for the sex or mixed, scratch or not; when a para
 * class has rankings of both rounds for an age (outdoor: 70 m and 50 m…), the one of the round of
 * the category (its level) is kept.
 */
function bk_rk_lists_for($key)
{
    list($season, $disc, $level, $bow, $sex, $age, $scratch, $para) = array_pad(explode('|', $key), 8, '');
    $w = "RlSeason = " . (int) $season . " AND RlDisc = " . StrSafe_DB($disc);
    if ($para === '') {
        $w .= " AND RlLevel = " . StrSafe_DB($level) . " AND RlBow = " . StrSafe_DB($bow) . " AND RlSex = " . StrSafe_DB($sex)
            . " AND RlScratch = " . (int) $scratch . " AND RlPara = ''";
    } else {
        $w .= " AND RlPara = " . StrSafe_DB($para) . " AND RlBow IN (" . StrSafe_DB($bow) . ", '') AND RlSex IN (" . StrSafe_DB($sex) . ", 'X')";
    }
    if ($age !== '') $w .= " AND FIND_IN_SET(" . StrSafe_DB($age) . ", RlClasses) > 0";
    $rs = safe_r_sql("SELECT * FROM BookingRankLists WHERE $w", false, true);
    $out = array();
    while ($rs && ($r = safe_fetch($rs))) $out[(int) $r->RlId] = $r;
    if ($para !== '' && $level !== '') {
        // An age class covered by a ranking of the right round drops those of the other round.
        $good = array();
        foreach ($out as $r) if ((string) $r->RlLevel === $level) foreach (explode(',', (string) $r->RlClasses) as $a) $good[$a] = true;
        foreach ($out as $id => $r) {
            if ((string) $r->RlLevel === $level) continue;
            $ages = $age !== '' ? array($age) : explode(',', (string) $r->RlClasses);
            $covered = true;
            foreach ($ages as $a) if (!isset($good[$a])) $covered = false;
            if ($covered) unset($out[$id]);
        }
    }
    return $out;
}

/**
 * What a run would do: [['type' => 'catalog', 'season', 'disc'] | ['type' => 'list', 'id',
 * 'season', 'name', 'why'], …] in that order, catalogues first (they say which rankings exist),
 * plus 'needs' (need key => [ToId…]) and 'comps'. $comps: bk_rk_competitions() result.
 */
function bk_rk_plan($comps = null)
{
    if ($comps === null) $comps = bk_rk_competitions();
    $kept = bk_rk_seasons_kept();
    $needs = array();
    foreach ($comps as $tid => $c) {
        foreach (bk_rk_comp_needs($c) as $k => $_) {
            $season = (int) strtok($k, '|');
            if (!in_array($season, $kept, true)) continue;
            $needs[$k][] = $tid;
        }
    }
    $todo = array();
    $cats = array();
    foreach ($needs as $k => $_) {
        $p = explode('|', $k);
        $cats[$p[0] . '|' . $p[1]] = array((int) $p[0], $p[1]);
    }
    foreach ($cats as $sd) {
        if (bk_rk_catalog_stale($sd[0], $sd[1])) $todo[] = array('type' => 'catalog', 'season' => $sd[0], 'disc' => $sd[1]);
    }
    $seen = array();
    foreach ($needs as $k => $tids) {
        foreach (bk_rk_lists_for($k) as $id => $l) {
            if (isset($seen[$id])) continue;
            $seen[$id] = true;
            if (bk_rk_stale((int) $l->RlSeason, $l->RlReadAt === null ? '' : (string) $l->RlReadAt)) {
                $todo[] = array('type' => 'list', 'id' => $id, 'season' => (int) $l->RlSeason, 'name' => (string) $l->RlName,
                    'why' => $l->RlReadAt === null ? 'new' : 'update');
            }
        }
    }
    return array('todo' => $todo, 'needs' => $needs, 'comps' => $comps);
}

/**
 * Reads and stores the catalogue of a season and a discipline: new rankings added, those the
 * federation removed deleted with their archers once missing for three days — a bad day of the
 * federation's page must not empty the copy the minima are checked against. Returns ['ok', 'err',
 * 'lists' => n].
 */
function bk_rk_store_catalog($season, $disc, $res)
{
    $season = (int) $season;
    $sd = StrSafe_DB($disc);
    if (!$res['ok']) {
        safe_w_sql("INSERT INTO BookingRankCatalogs SET RqSeason = $season, RqDisc = $sd, RqReadAt = UTC_TIMESTAMP(), RqLists = 0,
                RqStatus = 'fail', RqError = " . StrSafe_DB(mb_substr($res['err'], 0, 250)) . "
            ON DUPLICATE KEY UPDATE RqStatus = 'fail', RqReadAt = UTC_TIMESTAMP(), RqError = VALUES(RqError)");
        return array('ok' => false, 'err' => $res['err'], 'lists' => 0);
    }
    $ids = array();
    foreach ($res['lists'] as $l) {
        $ids[] = (int) $l['id'];
        safe_w_sql("INSERT INTO BookingRankLists SET RlId = " . (int) $l['id'] . ", RlSeason = $season, RlDisc = $sd,
                RlLevel = " . StrSafe_DB($l['level']) . ", RlBow = " . StrSafe_DB($l['bow']) . ", RlBowLabel = " . StrSafe_DB($l['bowLabel']) . ",
                RlSex = " . StrSafe_DB($l['sex']) . ", RlClasses = " . StrSafe_DB(implode(',', $l['classes'])) . ",
                RlScratch = " . ($l['scratch'] ? 1 : 0) . ", RlPara = " . StrSafe_DB($l['para']) . ",
                RlDistance = " . StrSafe_DB($l['distance']) . ", RlName = " . StrSafe_DB($l['name']) . ", RlListedAt = UTC_TIMESTAMP()
            ON DUPLICATE KEY UPDATE RlSeason = VALUES(RlSeason), RlDisc = VALUES(RlDisc), RlLevel = VALUES(RlLevel), RlBow = VALUES(RlBow),
                RlBowLabel = VALUES(RlBowLabel), RlSex = VALUES(RlSex), RlClasses = VALUES(RlClasses), RlScratch = VALUES(RlScratch),
                RlPara = VALUES(RlPara), RlDistance = VALUES(RlDistance), RlName = VALUES(RlName), RlListedAt = VALUES(RlListedAt)");
    }
    $gone = "RlSeason = $season AND RlDisc = $sd AND RlListedAt < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)" . ($ids ? " AND RlId NOT IN (" . implode(',', $ids) . ")" : '');
    $rs = safe_r_sql("SELECT RlId FROM BookingRankLists WHERE $gone");
    $del = array();
    while ($rs && ($r = safe_fetch($rs))) $del[] = (int) $r->RlId;
    if ($del) {
        safe_w_sql("DELETE FROM BookingRankEntries WHERE RkList IN (" . implode(',', $del) . ")");
        safe_w_sql("DELETE FROM BookingRankLists WHERE RlId IN (" . implode(',', $del) . ")");
    }
    safe_w_sql("INSERT INTO BookingRankCatalogs SET RqSeason = $season, RqDisc = $sd, RqReadAt = UTC_TIMESTAMP(),
            RqLists = " . count($ids) . ", RqStatus = 'ok', RqError = ''
        ON DUPLICATE KEY UPDATE RqReadAt = UTC_TIMESTAMP(), RqLists = VALUES(RqLists), RqStatus = 'ok', RqError = ''");
    return array('ok' => true, 'err' => '', 'lists' => count($ids));
}

/**
 * Regional (2 first characters of the club number) and departmental (4) ranks of the rows of a
 * ranking, standard ties: 1 + the archers of the same area ranked strictly better.
 */
function bk_rk_area_ranks(array &$rows)
{
    foreach (array('rankR' => 2, 'rankD' => 4) as $field => $len) {
        $by = array();
        foreach ($rows as $i => $r) $by[substr($r['club'], 0, $len)][] = $i;   // bytes: ASCII club number
        foreach ($by as $idx) {
            usort($idx, function ($a, $b) use ($rows) { return $rows[$a]['rank'] <=> $rows[$b]['rank']; });
            $prevRank = null;
            $prevPlace = 0;
            foreach ($idx as $n => $i) {
                if ($rows[$i]['rank'] !== $prevRank) { $prevPlace = $n + 1; $prevRank = $rows[$i]['rank']; }
                $rows[$i][$field] = $prevPlace;
            }
        }
    }
}

/**
 * Stores what bk_rs_read() gave for ranking $id: its archers are replaced in one transaction
 * (a reader sees the former copy until the commit). A failed or suspicious reading keeps the
 * former copy. Returns ['ok', 'err', 'rows'].
 */
function bk_rk_store_list($id, $res)
{
    $id = (int) $id;
    $l = safe_fetch(safe_r_sql("SELECT * FROM BookingRankLists WHERE RlId = $id"));
    if (!$l) return array('ok' => false, 'err' => 'unknown ranking', 'rows' => 0);
    $err = '';
    if (!$res['ok']) $err = $res['err'];
    elseif ($res['announced'] > 0 && count($res['rows']) !== (int) $res['announced']) {
        $err = 'read ' . count($res['rows']) . ' of ' . $res['announced'] . ' archers';
    }
    if ($err !== '') {
        safe_w_sql("UPDATE BookingRankLists SET RlStatus = 'fail', RlError = " . StrSafe_DB(mb_substr($err, 0, 250)) . " WHERE RlId = $id");
        return array('ok' => false, 'err' => $err, 'rows' => 0);
    }
    $classes = $l->RlClasses === '' ? array() : explode(',', (string) $l->RlClasses);
    $rows = $res['rows'];
    foreach ($rows as &$r) {
        if ($r['class'] === '' && count($classes) === 1) $r['class'] = $classes[0];
    }
    unset($r);
    bk_rk_area_ranks($rows);

    $fix = (int) $l->RlSeason . ", " . StrSafe_DB($l->RlDisc) . ", " . StrSafe_DB($l->RlLevel) . ", " . StrSafe_DB($l->RlBow) . ", " . (int) $l->RlScratch;
    safe_w_sql("START TRANSACTION");
    safe_w_sql("DELETE FROM BookingRankEntries WHERE RkList = $id");
    foreach (array_chunk($rows, 500) as $chunk) {
        $vals = array();
        foreach ($chunk as $r) {
            $s = $r['s'];
            $vals[] = "($id, $fix, " . StrSafe_DB($r['licence']) . ", " . StrSafe_DB($r['class']) . ", " . StrSafe_DB($r['club']) . ", "
                . (int) $r['rank'] . ", " . (int) $r['rankR'] . ", " . (int) $r['rankD'] . ", "
                . (int) ($s[0] ?? 0) . ", " . (int) ($s[1] ?? 0) . ", " . (int) ($s[2] ?? 0) . ", " . round((float) $r['avg'], 2) . ")";
        }
        safe_w_sql("INSERT IGNORE INTO BookingRankEntries (RkList, RkSeason, RkDisc, RkLevel, RkBow, RkScratch, RkLicence, RkClass, RkClub,
                RkRank, RkRankR, RkRankD, RkS1, RkS2, RkS3, RkAvg) VALUES " . implode(',', $vals));
    }
    safe_w_sql("UPDATE BookingRankLists SET RlStatus = 'ok', RlError = '', RlReadAt = UTC_TIMESTAMP(), RlRows = " . count($rows)
        . ", RlFftaUpdate = " . ($res['updated'] === '' ? 'NULL' : StrSafe_DB($res['updated'])) . " WHERE RlId = $id");
    safe_w_sql("COMMIT");
    return array('ok' => true, 'err' => '', 'rows' => count($rows));
}

/** Seasons older than the three kept: removed. Returns the number of rankings removed. */
function bk_rk_purge()
{
    $min = min(bk_rk_seasons_kept());
    $rs = safe_r_sql("SELECT COUNT(*) AS n FROM BookingRankLists WHERE RlSeason < $min", false, true);
    $r = $rs ? safe_fetch($rs) : null;
    $n = $r ? (int) $r->n : 0;
    if ($n > 0) {
        safe_w_sql("DELETE FROM BookingRankEntries WHERE RkSeason < $min");
        safe_w_sql("DELETE FROM BookingRankLists WHERE RlSeason < $min");
    }
    safe_w_sql("DELETE FROM BookingRankCatalogs WHERE RqSeason < $min");
    return $n;
}

/**
 * One run: catalogues then rankings of the plan, one request every "pause" seconds, at most
 * "max_per_run" requests, stopping at the first failure (the former copies stay). $say: callable
 * for the command line, or null. $max: requests allowed (null = setting). Returns
 * ['catalogs' => n, 'lists' => n, 'rows' => n, 'failed' => '' | what failed, 'left' => n].
 */
function bk_rk_run($say = null, $max = null, $plan = null)
{
    $cfg = bk_rk_cfg();
    if ($max === null) $max = $cfg['max_per_run'];
    $out = array('catalogs' => 0, 'lists' => 0, 'rows' => 0, 'failed' => '', 'left' => 0, 'purged' => bk_rk_purge());
    $say = is_callable($say) ? $say : function ($s) {};
    $done = 0;
    $wait = function () use (&$done, $cfg) {
        if ($done > 0) usleep((int) ($cfg['pause'] * 1000000));
        $done++;
    };
    // Catalogues first: a new one may name rankings to read in the same run.
    if ($plan === null) $plan = bk_rk_plan();
    foreach ($plan['todo'] as $t) {
        if ($t['type'] !== 'catalog') continue;
        if ($done >= $max) break;
        $wait();
        $r = bk_rk_store_catalog($t['season'], $t['disc'], bk_rs_list($t['season'], $t['disc']));
        $say("Catalogue {$t['season']} {$t['disc']}: " . ($r['ok'] ? $r['lists'] . ' rankings' : 'FAILED (' . $r['err'] . ')'));
        if (!$r['ok']) { $out['failed'] = "catalogue {$t['season']} {$t['disc']}: {$r['err']}"; return $out; }
        $out['catalogs']++;
    }
    if ($out['catalogs'] > 0) $plan = bk_rk_plan($plan['comps']);
    $lists = array_values(array_filter($plan['todo'], function ($t) { return $t['type'] === 'list'; }));
    foreach ($lists as $i => $t) {
        if ($done >= $max) { $out['left'] = count($lists) - $i; break; }
        $wait();
        $r = bk_rk_store_list($t['id'], bk_rs_read($t['id']));
        $say("Ranking {$t['id']} ({$t['season']}, {$t['name']}): " . ($r['ok'] ? $r['rows'] . ' archers' : 'FAILED (' . $r['err'] . ')'));
        if (!$r['ok']) { $out['failed'] = "ranking {$t['id']}: {$r['err']}"; $out['left'] = count($lists) - $i - 1; return $out; }
        $out['lists']++;
        $out['rows'] += $r['rows'];
    }
    return $out;
}

/**
 * Lines of an archer in the stored rankings of a ranking category ($tg, bk_rk_cat_target), every
 * age class, for the seasons $seasons. Returns rows with the ranking's columns (RlName,
 * RlClasses, RlReadAt, RlFftaUpdate, RlDistance, RlSex) and the archer's (RkClass, RkRank…,
 * RkS1…, RkAvg).
 */
function bk_rk_archer($licence, $tg, $seasons, $scratch)
{
    if ($licence === '' || !$tg) return array();
    $ids = array();
    foreach ((array) $seasons as $season) {
        foreach (bk_rk_lists_for(bk_rk_target_key($season, $tg, '', $scratch)) as $id => $_) $ids[] = (int) $id;
    }
    if (!$ids) return array();
    $rs = safe_r_sql("SELECT BookingRankEntries.*, RlName, RlClasses, RlReadAt, RlFftaUpdate, RlDistance, RlSex, RlSeason
        FROM BookingRankEntries INNER JOIN BookingRankLists ON RlId = RkList
        WHERE RkLicence = " . StrSafe_DB(mb_strtoupper($licence, 'UTF-8')) . " AND RkList IN (" . implode(',', array_unique($ids)) . ")", false, true);
    $out = array();
    while ($rs && ($r = safe_fetch($rs))) $out[] = $r;
    return $out;
}

/**
 * Distance and face of an age class in a season: [distance in m, face in cm] (field: [peg
 * colour code, 0]), or null when unknown — then nobody can say the class did not change.
 * Outdoor: the federation's own ranking says it (its "Distance" column, per season); other
 * disciplines: lib/palmares-map.json (counts from the national result files, per season), when
 * one distance and face makes at least 90 % of the rounds of the class.
 */
function bk_rk_df($season, $tg, $age)
{
    $disc = $tg['disc'];
    $bow = $tg['bow'];
    if ($disc === 'T' || $disc === 'H') {
        foreach (bk_rk_lists_for(bk_rk_target_key($season, $tg, $age, 0)) as $l) {
            $df = bk_rs_distance((string) $l->RlDistance);
            if ($df[0] > 0) return $df;
        }
        return null;
    }
    static $map = null;
    if ($map === null) {
        $j = json_decode((string) @file_get_contents(__DIR__ . '/palmares-map.json'), true);
        $map = is_array($j) && isset($j['map']) ? $j['map'] : array();
    }
    $e = $map["$season|$disc|$age|$bow"] ?? null;
    if (!$e || empty($e['df'])) return null;
    $top = $e['df'][0];
    if ((float) ($top[2] ?? 0) < 90) return null;
    return array((int) $top[0], (int) $top[1]);
}

/** Summary per season and discipline, for the status page: [season][disc] => [...]. */
function bk_rk_summary()
{
    $out = array();
    $rs = safe_r_sql("SELECT RlSeason, RlDisc, COUNT(*) AS n, SUM(RlReadAt IS NOT NULL) AS nr, SUM(RlRows) AS rows_,
            SUM(RlStatus = 'fail') AS nf, MAX(RlReadAt) AS lastRead, MAX(RlFftaUpdate) AS lastFfta
        FROM BookingRankLists GROUP BY RlSeason, RlDisc ORDER BY RlSeason DESC, RlDisc", false, true);
    while ($rs && ($r = safe_fetch($rs))) $out[(int) $r->RlSeason][$r->RlDisc] = $r;
    return $out;
}
