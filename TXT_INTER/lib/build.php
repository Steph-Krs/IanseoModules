<?php
/**
 * From the French results of a World Archery competition to an ianseo
 * competition under the French rules, which the core's own FFTA export then
 * turns into the results file.
 *
 * Only what the export reads is written, straight from what World Archery
 * published: scores, golds, distances, faces, both places, duels. No ranking is
 * computed: with the French archers alone it would be wrong.
 *
 * - One individual event per World Archery category, so that each place and each
 *   duel stays in its own ranking.
 * - The opponents met in the duels are entered too, because the export names
 *   them; without any session, so that it writes no line for them.
 * - Duels start at the 1/32 final, the first one the file has columns for. The
 *   core would write an earlier one over the scores of the distances.
 */

/** ianseo type, session rule (position, name) and its para variant, by World Archery discipline. */
const TXI_TYPES = [
    1 => [3, [13, 'SetFRTAE-Valides'], [14, 'SetFRTAE-Para']],
    2 => [6, [1, 'SetFrSelectif'], [4, 'SetFrSelectifPara']],
    3 => [9, [1, 'SetFRDominical'], null],
    4 => [11, [1, 'SetFRDominical'], null],
];

/**
 * French bow style of each World Archery one. In 3D the French rules have their
 * own codes: CL is the barebow and TL the compound with every accessory
 * (correspondence confirmed by the federation, 2026-12-23).
 */
const TXI_BOWS = [
    1 => ['R' => 'CL', 'C' => 'CO', 'B' => 'BB'],
    2 => ['R' => 'CL', 'C' => 'CO', 'B' => 'BB'],
    3 => ['R' => 'CL', 'C' => 'CO', 'B' => 'BB', 'L' => 'AD'],
    4 => ['C' => 'TL', 'B' => 'CL', 'L' => 'AD', 'T' => 'AC', 'I' => 'AC'],
];

/** First match number of the 1/64 finals in ianseo's grid: from there on, no column in the file. */
const TXI_FIRST_MATCH_OUT = 128;

/** Letters of an arrow counted as golds and X/9 by the French rules, by discipline, as World Archery prints them. */
const TXI_COUNTED = [1 => [['10', 'X'], ['X']], 2 => [['10'], ['9']], 3 => [['6'], ['5']], 4 => [['11'], ['10']]];

/**
 * ianseo code of the competition made from a World Archery one.
 *
 * @param int $id
 * @return string
 */
function txi_code($id) {
    return 'WA' . intval($id);
}

/** Organiser of a competition abroad on the FFTA extranet: the export names the file after it. */
const TXI_ORGANISER = '0000000';

/**
 * The ianseo competition already made from a World Archery one.
 *
 * @param int $id
 * @return int ToId, 0 when there is none.
 */
function txi_tour($id) {
    $r = safe_fetch(safe_r_sql("SELECT ToId FROM Tournament WHERE ToCode = " . StrSafe_DB(txi_code($id))
        . " AND ToComDescr = 'World Archery' AND ToLocRule = 'FR'"));
    return $r ? intval($r->ToId) : 0;
}

/**
 * Read a World Archery category code.
 *
 * Today's codes (RM, CU21W, R50M, PRM, W1M, VI1) and the former ones (RJM, RCW,
 * RMM, RMO), still found on older competitions.
 *
 * @param string $code
 * @param int $disc World Archery discipline.
 * @return array|null ['div' => French bow style, 'age' => 'S1', 'U21', '50'…, 'para' => bool, 'sex' => 0|1|null]
 */
function txi_category($code, $disc) {
    if (preg_match('/^(?:W1|M?W1)([MW])O?$/', $code, $m)) {
        return isset(TXI_TYPES[$disc][2]) ? ['div' => 'W1', 'age' => 'S1', 'para' => true, 'sex' => $m[1] === 'W' ? 1 : 0] : null;
    }
    if (preg_match('/^VI([123]+)([MW])?$/', $code, $m)) {
        return isset(TXI_TYPES[$disc][2]) ? ['div' => $m[1] === '1' ? 'HV1' : 'HV2', 'age' => 'S1', 'para' => true,
            'sex' => isset($m[2]) ? ($m[2] === 'W' ? 1 : 0) : null] : null;
    }
    if (!preg_match('/^(P?)([RCBLTI])(U\d\d|50|J|C|M)?([MW])(O?)$/', $code, $m)) return null;
    $div = TXI_BOWS[$disc][$m[2]] ?? null;
    if ($div === null) return null;
    $para = $m[1] !== '' || $m[5] !== '';
    if ($para) {
        if (!isset(TXI_TYPES[$disc][2]) || !in_array($m[2], ['R', 'C'], true)) return null;
        $div = 'OP' . $div;
    }
    $old = ['J' => 'U21', 'C' => 'U18', 'M' => '50', '' => 'S1'];
    return ['div' => $div, 'age' => $old[$m[3]] ?? $m[3], 'para' => $para, 'sex' => $m[4] === 'W' ? 1 : 0];
}

/**
 * Golds and X/9 as the French rules count them.
 *
 * World Archery changed its columns in 2026: "X" and "10" apart outdoors, where
 * they used to be "10+X" and "X".
 *
 * @param array $a Archer of a kept competition.
 * @param int $disc
 * @return array|null [golds, xnines], null when the columns cannot be converted.
 */
function txi_golds($a, $disc) {
    $g = preg_split('/\s*\+\s*/', $a['gh'], -1, PREG_SPLIT_NO_EMPTY);
    $x = preg_split('/\s*\+\s*/', $a['xh'], -1, PREG_SPLIT_NO_EMPTY);
    $out = [];
    foreach (TXI_COUNTED[$disc] as $want) {
        if (!array_diff($want, $g) && !array_diff($g, $want)) $out[] = $a['gold'];
        elseif (!array_diff($want, $x) && !array_diff($x, $want)) $out[] = $a['xnine'];
        elseif (!array_intersect($g, $x) && !array_diff($want, array_merge($g, $x)) && count($want) === count($g) + count($x)) $out[] = $a['gold'] + $a['xnine'];
        else return null;
    }
    return $out;
}

/**
 * Club of the competition, created when needed.
 *
 * @param int $tid
 * @param string $code
 * @param string $name
 * @return int CoId.
 */
function txi_club($tid, $code, $name) {
    static $ids = [];
    if (isset($ids[$code])) return $ids[$code];
    safe_w_sql("INSERT INTO Countries SET CoTournament = $tid, CoCode = " . StrSafe_DB(mb_substr($code, 0, 10))
        . ", CoName = " . StrSafe_DB(mb_substr($name, 0, 30)) . ", CoNameComplete = " . StrSafe_DB(mb_substr($name, 0, 80)));
    return $ids[$code] = intval(safe_w_last_id());
}

/**
 * Write one entry and its qualification line.
 *
 * @param int $tid
 * @param array $e licence, ioc, family, given, sex, dob, div, cls, age, club, face, session, score, golds, xnines, dist
 * @return int EnId.
 */
function txi_entry($tid, $e) {
    $now = date('Y-m-d H:i:s');
    safe_w_sql("INSERT INTO Entries SET EnTournament = $tid, EnCode = " . StrSafe_DB($e['licence']) . ", EnIocCode = " . StrSafe_DB($e['ioc'])
        . ", EnFirstName = " . StrSafe_DB(mb_substr($e['family'], 0, 30)) . ", EnName = " . StrSafe_DB(mb_substr($e['given'], 0, 30))
        . ", EnSex = " . intval($e['sex']) . ", EnDob = " . StrSafe_DB($e['dob']) . ", EnDivision = " . StrSafe_DB($e['div'])
        . ", EnClass = " . StrSafe_DB($e['cls']) . ", EnAgeClass = " . StrSafe_DB($e['age']) . ", EnSubClass = '', EnAthlete = 1, EnCountry = " . intval($e['club'])
        . ", EnTargetFace = " . intval($e['face']) . ", EnStatus = 0, EnIndClEvent = 1, EnIndFEvent = 1, EnTeamClEvent = 0, EnTeamFEvent = 0,
        EnTeamMixEvent = 0, EnTimestamp = '$now', EnMainInfoUpdate = '$now'");
    $id = intval(safe_w_last_id());
    $dist = '';
    foreach ($e['dist'] as $i => $s) $dist .= ', QuD' . ($i + 1) . 'Score = ' . intval($s);
    safe_w_sql("INSERT INTO Qualifications SET QuId = $id, QuSession = " . intval($e['session']) . ", QuTarget = 0, QuLetter = '', QuScore = "
        . intval($e['score']) . ", QuGold = " . intval($e['golds']) . ", QuXnine = " . intval($e['xnines']) . $dist);
    return $id;
}

/**
 * Make the ianseo competition. A previous one made from the same World Archery
 * competition is replaced. The competition is opened.
 *
 * @param int $id World Archery identifier, already downloaded.
 * @return array ['tour' => ToId] or ['error' => language key]
 */
function txi_build($id) {
    global $CFG;
    @set_time_limit(300);
    $id = intval($id);
    $d = txi_store_get('comp' . $id);
    if (!$d || txi_wa_missing($d)) return ['error' => 'ErrExpired'];
    $comp = $d['comp'];
    $disc = $comp['disc'];

    // Who goes in, and how their category reads.
    $match = txi_match($d);
    $in = $report = $seen = $fresh = [];
    $report = ['left' => [], 'foreign' => [], 'category' => [], 'format' => [], 'golds' => [], 'nodist' => [], 'early' => 0];
    $para = false;
    foreach ($d['archers'] as $a) {
        $m = $match[$a['wa']];
        $name = $a['family'] . ' ' . $a['given'];
        if (!$m['row']) {
            // An archer of another country left out on purpose is nothing to report.
            if (empty($a['noc'])) $report['left'][] = $name;
            elseif ($m['state'] === 'ask') $report['foreign'][] = $name . ' (' . $a['noc'] . ')';
            continue;
        }
        if ($m['state'] === 'new') $fresh[$a['wa']] = $m['row']['licence'];
        $c = txi_category($a['cat'], $disc);
        if (!$c) {
            $report['category'][] = $name . ' (' . $a['cat'] . ')';
            continue;
        }
        $para = $para || $c['para'];
        // The same licence twice: another session, or the export would keep the first line only.
        $lic = $m['row']['licence'];
        $seen[$lic] = ($seen[$lic] ?? 0) + 1;
        $in[] = $a + ['c' => $c, 'row' => $m['row'], 'session' => $seen[$lic]];
    }
    if ($fresh) txi_links_save($fresh, false);
    if (!$in) return ['error' => 'ErrNobody'];

    require_once 'Common/Fun_ScriptsOnNewTour.inc.php';
    require_once 'Common/Fun_Sessions.inc.php';
    require_once 'Common/Fun_Various.inc.php';
    require_once 'Common/Fun_TourDelete.php';
    require_once 'Common/Lib/ArrTargets.inc.php';
    require_once 'Common/Lib/Fun_Phases.inc.php';
    require_once 'Tournament/Fun_ManSessions.inc.php';
    require_once 'Common/UpdatePreOpen.inc.php';

    if ($old = txi_tour($id)) tour_delete($old);
    $code = txi_code($id);
    if (safe_fetch(safe_r_sql("SELECT ToId FROM Tournament WHERE ToCode = " . StrSafe_DB($code)))) return ['error' => 'ErrCodeTaken'];

    list($type, $rule, $prule) = TXI_TYPES[$disc];
    if ($para) $rule = $prule;
    $place = $comp['place'] !== '' ? $comp['place'] : $comp['countryName'];
    // Written as the core's competition settings write a new competition (Tournament/index.php).
    safe_w_sql("INSERT INTO Tournament SET ToType = " . intval($type) . ", ToCode = " . StrSafe_DB($code)
        . ", ToName = " . StrSafe_DB(mb_substr($comp['name'], 0, 200)) . ", ToNameShort = " . StrSafe_DB(mb_substr($comp['name'], 0, 60))
        . ", ToIocCode = 'FRA', ToCommitee = " . StrSafe_DB(TXI_ORGANISER) . ", ToComDescr = 'World Archery', ToWhere = " . StrSafe_DB(mb_substr($place, 0, 100))
        . ", ToTimeZone = " . StrSafe_DB(date('P')) . ", ToWhenFrom = " . StrSafe_DB($comp['from']) . ", ToWhenTo = " . StrSafe_DB($comp['to'] !== '' ? $comp['to'] : $comp['from'])
        . ", ToCurrency = 'EUR', ToPrintLang = '', ToPrintChars = 0, ToPrintPaper = 0, ToUseHHT = 0"
        . ", ToDbVersion = " . StrSafe_DB(GetParameter('DBUpdate')) . ", ToTypeSubRule = " . StrSafe_DB($rule[1]) . ", ToLocRule = 'FR'"
        . ", ToIsORIS = '', ToVenue = " . StrSafe_DB(mb_substr($place, 0, 100)) . ", ToCountry = " . StrSafe_DB(mb_substr($comp['country'], 0, 3)));
    $tid = intval(safe_w_last_id());
    if (!$tid) return ['error' => 'ErrCreate'];
    $_SESSION['TourId'] = $tid;
    $_SESSION['TourCode'] = $code;
    // The French rules shift the ages from September on, reading these two.
    $_SESSION['TourRealWhenFrom'] = $comp['from'];
    $_SESSION['TourRealWhenTo'] = $comp['to'];
    GetSetupFile($tid, $type, 'FR', $rule[0], $rule[1]);

    safe_w_BeginTransaction();
    // Rules' own distances, before the real ones replace them.
    $ruleDist = [];
    $rs = safe_w_sql("SELECT TdClasses, Td1, Td2, Td3, Td4 FROM TournamentDistances WHERE TdTournament = $tid");
    while ($r = safe_fetch($rs)) $ruleDist[(string)$r->TdClasses] = array_values(array_filter([intval($r->Td1), intval($r->Td2), intval($r->Td3), intval($r->Td4)]));
    foreach (['Events' => 'Ev', 'EventClass' => 'Ec', 'Finals' => 'Fin', 'TeamFinals' => 'Tf', 'TournamentDistances' => 'Td', 'DistanceInformation' => 'Di'] as $table => $pre) {
        safe_w_sql("DELETE FROM $table WHERE {$pre}Tournament = $tid");
    }
    $classes = [];
    $rs = safe_w_sql("SELECT ClId, ClSex, ClAgeFrom, ClAgeTo FROM Classes WHERE ClTournament = $tid AND ClAthlete = 1");
    while ($r = safe_fetch($rs)) $classes[(string)$r->ClId] = $r;
    $faces = [];
    $maxFace = 0;
    $rs = safe_w_sql("SELECT TfId, TfName, TfW1 FROM TargetFaces WHERE TfTournament = $tid ORDER BY TfId");
    while ($r = safe_fetch($rs)) {
        $faces[intval($r->TfId)] = intval($r->TfW1);
        $maxFace = max($maxFace, intval($r->TfId));
    }
    require_once 'Partecipants/Fun_Targets.php';
    $targets = getTargets(true);

    // French archers.
    $target = in_array($disc, [1, 2], true);
    $year = intval(mb_substr($comp['to'] !== '' ? $comp['to'] : $comp['from'], 0, 4));
    $used = $events = $enIds = [];
    $nDist = $target ? 2 : 1;
    foreach ($in as $a) {
        $c = $a['c'];
        $row = $a['row'];
        $s = $row['sex'] ? 'F' : 'H';
        $age = $year - intval(mb_substr($row['dob'], 0, 4));
        $ageClass = '';
        foreach ($classes as $k => $cl) {
            // The French set also has "national" classes ending in M or W: other distances, not these archers'.
            if (preg_match('/^(U\d\d|S\d)' . $s . '$/', $k) && $age >= intval($cl->ClAgeFrom) && $age <= intval($cl->ClAgeTo)) $ageClass = $k;
        }
        $wanted = $c['age'] === '50' ? ($ageClass === 'S3' . $s ? 'S3' : 'S2') : $c['age'];
        // The para classes of the file come from the bow style: the archer keeps their own age class.
        $cls = $c['para'] && $ageClass !== '' ? $ageClass : $wanted . $s;
        if (!isset($classes[$cls])) $cls = 'S1' . $s;
        if ($ageClass === '') $ageClass = $cls;

        $cat = $c['div'] . $cls;
        if (!isset($used[$cat])) {
            // Distances and face of World Archery's format; the French rules' when it gives none.
            $f = $d['formats'][$a['cat']] ?? null;
            $dist = $f ? array_values(array_filter($f['dist'])) : [];
            $face = !empty($targets[$c['div']][$cls]) ? intval(array_key_first($targets[$c['div']][$cls])) : 0;
            if ($target && !$dist) {
                foreach ($ruleDist as $pattern => $list) {
                    if (preg_match('/^' . strtr(preg_quote($pattern, '/'), ['%' => '.*', '_' => '.']) . '$/', $cat)) $dist = $list;
                }
                $report['format'][$a['cat']] = $a['cat'];
            }
            if ($target && $f && $f['face'] > 0 && ($faces[$face] ?? 0) !== $f['face']) {
                $face = intval(array_search($f['face'], $faces, true));
                if (!$face) {
                    $face = ++$maxFace;
                    $faces[$face] = $f['face'];
                    safe_w_sql("INSERT INTO TargetFaces SET TfId = $face, TfTournament = $tid, TfName = " . StrSafe_DB($f['face'] . ' cm')
                        . ", TfClasses = " . StrSafe_DB($cat) . ", TfRegExp = '', TfT1 = 5, TfW1 = {$f['face']}, TfT2 = 5, TfW2 = {$f['face']}, TfDefault = ''");
                }
            }
            if (!$dist) $dist = [0];
            $used[$cat] = ['face' => $face];
            $nDist = max($nDist, count($dist));
            $td = '';
            foreach (array_slice($dist, 0, 8) as $i => $m) {
                $td .= ', Td' . ($i + 1) . ' = ' . StrSafe_DB($m ? $m . 'm-' . ($i + 1) : 'Parcours') . ', TdDist' . ($i + 1) . ' = ' . intval($m);
            }
            safe_w_sql("INSERT INTO TournamentDistances SET TdClasses = " . StrSafe_DB($cat) . ", TdType = " . intval($type) . ", TdTournament = $tid$td");
        }

        $golds = txi_golds($a, $disc);
        if (!$golds) $report['golds'][] = $a['family'] . ' ' . $a['given'];
        // Field and 3D: only part of the arrows is published, so the sums are kept when they make the score.
        $sums = $d['dist'][$a['wa'] . '|' . $a['cat']] ?? [];
        if (count($sums) > 4 || array_sum($sums) !== $a['score']) {
            $sums = [];
            if ($target) $report['nodist'][] = $a['family'] . ' ' . $a['given'];
        }
        $en = txi_entry($tid, ['licence' => $row['licence'], 'ioc' => 'FRA', 'family' => $row['family'], 'given' => $row['given'], 'sex' => $row['sex'],
            'dob' => $row['dob'], 'div' => $c['div'], 'cls' => $cls, 'age' => $ageClass, 'club' => txi_club($tid, $row['club'], $row['clubname']),
            'face' => $used[$cat]['face'], 'session' => $a['session'], 'score' => $a['score'], 'golds' => $golds[0] ?? 0, 'xnines' => $golds[1] ?? 0, 'dist' => $sums]);
        $enIds[$a['cat'] . '|' . $a['wa']] = $en;
        $events[$a['cat']]['classes'][$c['div'] . '|' . $cls] = 1;
        safe_w_sql("INSERT INTO Individuals SET IndId = $en, IndEvent = " . StrSafe_DB($a['cat']) . ", IndTournament = $tid, IndRank = "
            . intval($a['rank']) . ", IndRankFinal = " . intval($a['final']));
    }

    txi_build_duels($tid, $d, $enIds, $events, $report);

    // Events, sessions and settings, so that the competition also reads correctly in ianseo's own pages.
    $n = 0;
    foreach ($events as $ev => $e) {
        list($mode, $ends, $arrows, $so, $first) = $e['format'] ?? [0, 0, 0, 0, 0];
        safe_w_sql("INSERT INTO Events SET EvCode = " . StrSafe_DB($ev) . ", EvTeamEvent = 0, EvTournament = $tid, EvEventName = " . StrSafe_DB($ev)
            . ", EvProgr = " . (++$n) . ", EvFinalFirstPhase = " . intval($first) . ", EvNumQualified = " . ($first ? intval(numQualifiedByPhase($first)) : 0)
            . ", EvFirstQualified = 1, EvMatchMode = " . intval($mode) . ", EvFinEnds = $ends, EvFinArrows = $arrows, EvFinSO = $so, EvElimEnds = $ends, EvElimArrows = $arrows, EvElimSO = $so, EvCodeParent = ''");
        foreach (array_keys($e['classes']) as $pair) {
            list($div, $cls) = explode('|', $pair);
            safe_w_sql("INSERT INTO EventClass SET EcCode = " . StrSafe_DB($ev) . ", EcTeamEvent = 0, EcTournament = $tid, EcClass = "
                . StrSafe_DB($cls) . ", EcDivision = " . StrSafe_DB($div) . ", EcSubClass = '', EcNumber = 1");
        }
    }
    $per = [1 => 6, 2 => 3, 3 => 3, 4 => 2][$disc];
    $arrows = 0;
    foreach ($d['formats'] as $f) $arrows = max($arrows, $f['arrows']);
    if (!$arrows) $arrows = $disc === 2 ? 60 : 72;
    $sessions = max(array_column($in, 'session'));
    for ($s = 1; $s <= $sessions; $s++) {
        insertSession($tid, $s, 'Q', '', null, 4, 4, 1, 0);
        for ($i = 1; $i <= $nDist; $i++) {
            $ends = max(1, intval($arrows / $nDist / $per));
            safe_w_sql("REPLACE INTO DistanceInformation SET DiTournament = $tid, DiSession = $s, DiDistance = $i, DiType = 'Q', DiEnds = $ends, DiArrows = $per,
                DiMaxpoints = " . ($ends * $per * [1 => 10, 2 => 10, 3 => 6, 4 => 11][$disc]) . ", DiScoringEnds = $ends, DiDay = " . StrSafe_DB($comp['from']));
        }
    }
    safe_w_sql("UPDATE Tournament SET ToNumDist = $nDist, ToNumSession = $sessions WHERE ToId = $tid");
    safe_w_Commit();

    UpdatePreOpen($tid);
    txi_open($tid);
    $report['para'] = $para;
    $report['t'] = time();
    txi_store_set('report' . $id, $report);
    return ['tour' => $tid];
}

/**
 * Write the duels of the French archers, entering their opponents.
 *
 * @param int $tid
 * @param array $d Kept competition.
 * @param array $enIds "category|athlete" => EnId of the French archers entered.
 * @param array $events Gets the match format of each category.
 * @param array $report Gets the number of duels before the first column of the file.
 */
function txi_build_duels($tid, $d, $enIds, &$events, &$report) {
    $others = [];
    foreach ($d['matches'] as $m) {
        $ev = $m['Cat'];
        $sides = [];
        $mine = false;
        foreach (['Competitor1', 'Competitor2'] as $k) {
            $p = $m[$k] ?? [];
            $wa = intval($p['Athlete']['Id'] ?? 0);
            if (!$wa || !empty($p['Bye'])) continue 2;
            $sides[] = ['wa' => $wa, 'p' => $p];
            $mine = $mine || isset($enIds[$ev . '|' . $wa]);
        }
        if (!$mine) continue;
        $phase = intval($m['Phase'] ?? 0);
        $fmt = [intval($m['MatchMode'] ?? 0), intval($m['NumEnds'] ?? 0), intval($m['NumArrowsEnd'] ?? 0), intval($m['NumArrowsTB'] ?? 1)];
        $events[$ev]['format'] = array_merge($fmt, [max($phase, $events[$ev]['format'][4] ?? 0)]);
        if (max(intval($sides[0]['p']['MatchNo']), intval($sides[1]['p']['MatchNo'])) >= TXI_FIRST_MATCH_OUT) {
            $report['early']++;
            continue;
        }
        foreach ($sides as $side) {
            $key = $ev . '|' . $side['wa'];
            $p = $side['p'];
            if (!isset($enIds[$key]) && !isset($others[$key])) {
                $noc = (string)($p['Athlete']['NOC'] ?? '');
                list($div, $cls) = explode('|', array_key_first($events[$ev]['classes']));
                // No session, no face, no score: the export writes no line for them.
                $others[$key] = txi_entry($tid, ['licence' => '999999', 'ioc' => $noc !== 'FRA' ? $noc : '', 'family' => (string)($p['Athlete']['FName'] ?? ''),
                    'given' => (string)($p['Athlete']['GName'] ?? ''), 'sex' => 0, 'dob' => '0000-00-00', 'div' => $div, 'cls' => $cls, 'age' => $cls,
                    'club' => txi_club($tid, $noc, $noc), 'face' => 0, 'session' => 0, 'score' => 0, 'golds' => 0, 'xnines' => 0, 'dist' => []]);
            }
            $tie = '';
            foreach (preg_split('/\s*,\s*/', (string)($p['ArrTB'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $v) {
                $l = GetLetterFromPrint(str_replace('*', '', $v));
                if (trim((string)$l) !== '') $tie .= $l;
            }
            $score = intval($p['Score'] ?? 0);
            $sum = array_sum(array_map('intval', explode('|', (string)($p['SP'] ?? ''))));
            safe_w_sql("REPLACE INTO Finals SET FinEvent = " . StrSafe_DB($ev) . ", FinTournament = $tid, FinMatchNo = " . intval($p['MatchNo'])
                . ", FinAthlete = " . ($enIds[$key] ?? $others[$key]) . ", FinScore = " . ($fmt[0] === 1 ? $sum : $score) . ", FinSetScore = " . ($fmt[0] === 1 ? $score : 0)
                . ", FinSetPoints = " . StrSafe_DB(mb_substr((string)($p['SP'] ?? ''), 0, 36)) . ", FinTie = " . ($tie !== '' && !empty($p['WinLose']) ? 1 : 0)
                . ", FinTiebreak = " . StrSafe_DB(mb_substr($tie, 0, 10)) . ", FinWinLose = " . (empty($p['WinLose']) ? 0 : 1));
        }
    }
}

/**
 * Open a competition, keeping the module's schema marker the core throws away
 * with the rest of the session.
 *
 * @param int $tid
 */
function txi_open($tid) {
    CreateTourSession(intval($tid));
    $_SESSION['_txi_schema_v' . TXI_SCHEMA_VERSION] = true;
}
