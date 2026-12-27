<?php
/**
 * From the archers of a file to a competition of ianseo, under the French rules.
 *
 * Only what the file says is written: scores, golds, distances, places, matches. The core creates
 * the competition (divisions, classes, events, distances, faces) as it does for a new one, then the
 * categories really shot take their place in it.
 *
 * GetSetupFile() loads the rules with require_once: one competition per request.
 */

/** ianseo type, rule (position, name) and its para variant, by discipline. */
const IFA_TYPES = [
    'S' => [6, [1, 'SetFrSelectif'], [4, 'SetFrSelectifPara']],
    'T' => [3, [13, 'SetFRTAE-Valides'], [14, 'SetFRTAE-Para']],
    'C' => [9, [1, 'SetFRDominical'], null],
    '3' => [11, [1, 'SetFRDominical'], null],
    'B' => [50, [2, 'SetFrBeursault'], null],
];

/** Peg of the file (field, 3D) => word of the face name in the French rules. */
const IFA_PEGS = [1 => 'rouge', 2 => 'bleu', 3 => 'blanc', 4 => 'rose'];

/** Column and match number of the first slot of each round. */
const IFA_ROUND_SLOT = [6 => 0, 5 => 2, 4 => 4, 3 => 8, 2 => 16, 1 => 32, 0 => 64];

/** Highest number of sessions kept as written in the file. */
const IFA_MAX_SESSIONS = 20;

/** Does a category match one of the patterns of the core (SQL LIKE)? */
function ifa_like($pattern, $s) {
    return preg_match('/^' . strtr(preg_quote($pattern, '/'), ['%' => '.*', '_' => '.']) . '$/i', $s) === 1;
}

/** Round of a match number. */
function ifa_round_of($m) {
    foreach (IFA_ROUND_SLOT as $i => $from) if ($m >= $from && $m < ($from < 4 ? $from + 2 : 2 * $from)) return $i;
    return 0;
}

/** INSERT of a row given as column => value. */
function ifa_insert($table, $row) {
    $set = [];
    foreach ($row as $k => $v) $set[] = "$k = " . (is_int($v) ? $v : StrSafe_DB((string)$v));
    safe_w_sql("INSERT INTO $table SET " . implode(', ', $set));
    return intval(safe_w_last_id());
}

/** Rows of a query, read on the writing connection: the transaction is not committed yet. */
function ifa_all($sql) {
    $out = [];
    $rs = safe_w_sql($sql);
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/**
 * Create the competition.
 *
 * @param array $c Competition (lib/model.php), names completed.
 * @param array $meta code, name, venue, where, from, to, organiser, orgname, source
 * @param array $people Licence => row of LookUpEntries.
 * @return array ['tour' => ToId, 'refused' => match results left out] or ['error' => language key]
 */
function ifa_build($c, $meta, $people) {
    @set_time_limit(300);
    require_once 'Common/Fun_ScriptsOnNewTour.inc.php';
    require_once 'Common/Fun_Sessions.inc.php';
    require_once 'Common/Fun_Various.inc.php';
    require_once 'Common/Fun_Modules.php';
    require_once 'Common/Lib/ArrTargets.inc.php';
    require_once 'Common/Lib/Fun_Phases.inc.php';
    require_once 'Common/Lib/Obj_RankFactory.php';
    require_once 'Tournament/Fun_ManSessions.inc.php';
    require_once 'Common/UpdatePreOpen.inc.php';

    list($type, $rule, $prule) = IFA_TYPES[$c['disc']];
    if ($c['para'] && $prule) $rule = $prule;
    foreach (ifa_known_pairs($c['rows']) as list($i, $x, $y)) {
        foreach ([[$x, $y], [$y, $x]] as list($a, $b)) {
            $code = $c['rows'][$b]['duels'][$i]['o'];
            if (ifa_foreign($c['rows'][$a]['lic']) && !ifa_foreign($code)) $c['rows'][$a]['real'] = $code;
        }
    }
    $rows = $c['rows'];
    if ($c['disc'] === 'S') {
        // Indoor at 25 m, or 25 m then 18 m: types of their own.
        $far = count(array_filter($rows, function ($r) {
            return $r['dist'] === 25;
        }));
        if (2 * $far > count($rows)) $type = array_filter($rows, function ($r) {
            return $r['d'][2] || $r['d'][3];
        }) ? 8 : 7;
    }

    // One import at a time: two of them would wait for each other's lines in the core's tables.
    safe_w_sql("DO GET_LOCK(CONCAT('ifa_build_', DATABASE()), 60)");
    // Asked again once alone: another page may have created it while this one waited.
    if (ifa_all("SELECT ToId FROM Tournament WHERE ToCode = " . StrSafe_DB($meta['code']))) return ['error' => 'ErrCodeTaken', 'a' => $meta['code']];
    // Written as the core's competition settings write a new competition (Tournament/index.php).
    $tid = ifa_insert('Tournament', ['ToType' => $type, 'ToCode' => $meta['code'], 'ToName' => ifa_cut($meta['name']),
        'ToNameShort' => mb_substr(ifa_cut($meta['name']), 0, 60), 'ToIocCode' => 'FRA', 'ToCommitee' => mb_substr($meta['organiser'], 0, 10),
        'ToComDescr' => ifa_cut($meta['orgname']), 'ToWhere' => ifa_cut($meta['where']), 'ToVenue' => ifa_cut($meta['venue']),
        'ToTimeZone' => (new DateTime($meta['from'] . ' 12:00', new DateTimeZone('Europe/Paris')))->format('P'), 'ToWhenFrom' => $meta['from'], 'ToWhenTo' => $meta['to'],
        'ToCurrency' => 'EUR', 'ToPrintLang' => '', 'ToPrintChars' => 0, 'ToPrintPaper' => 0, 'ToUseHHT' => 0, 'ToDbVersion' => (string)GetParameter('DBUpdate'),
        'ToTypeSubRule' => $rule[1], 'ToLocRule' => 'FR', 'ToIsORIS' => '', 'ToCountry' => 'FRA']);
    if (!$tid) return ['error' => 'ErrCreate'];
    // An SQL error ends the script inside the core: nothing half made stays behind.
    $GLOBALS['_ifa_building'] = $tid;
    register_shutdown_function('ifa_build_undo');
    $before = [];
    foreach (['TourId', 'TourCode', 'TourRealWhenFrom', 'TourRealWhenTo'] as $k) $before[$k] = $_SESSION[$k] ?? null;
    $_SESSION['TourId'] = $tid;
    $_SESSION['TourCode'] = $meta['code'];
    // The French rules shift the ages from September on, reading these two.
    $_SESSION['TourRealWhenFrom'] = $meta['from'];
    $_SESSION['TourRealWhenTo'] = $meta['to'];
    GetSetupFile($tid, $type, 'FR', $rule[0], $rule[1]);

    safe_w_BeginTransaction();
    $places = ifa_build_places($tid, $type, $c['disc'], $rows);
    $sessions = ifa_build_sessions($tid, $meta['from'], $rows);
    $ids = ifa_build_entries($tid, $c['disc'], $rows, $places, $sessions, $people);
    $refused = ifa_build_events($tid, $c, $ids, $places);
    ifa_build_judges($tid, $c, $people);
    safe_w_Commit();
    // Where the competition comes from: read by the archers' history of the AUTH module.
    setModuleParameter('IMPORT_FFTA', 'Source', $meta['source'], $tid);

    // Place in the class, as after a score is typed. The places of the events are those of the file.
    Obj_RankFactory::create('DivClass', ['tournament' => $tid, 'dist' => 0])->calculate();
    UpdatePreOpen($tid);
    unset($GLOBALS['_ifa_building']);
    safe_w_sql("DO RELEASE_LOCK(CONCAT('ifa_build_', DATABASE()))");
    foreach ($before as $k => $v) {
        if ($v === null) unset($_SESSION[$k]);
        else $_SESSION[$k] = $v;
    }
    return ['tour' => $tid, 'refused' => $refused];
}

/** Delete the competition whose creation was cut short. */
function ifa_build_undo() {
    if (empty($GLOBALS['_ifa_building'])) return;
    $tid = intval($GLOBALS['_ifa_building']);
    unset($GLOBALS['_ifa_building']);
    safe_w_Rollback();
    require_once 'Common/Fun_TourDelete.php';
    tour_delete($tid);
}

/**
 * Division, class and face of each archer, creating what the rules do not have.
 *
 * @param int $tid
 * @param int $type ianseo type.
 * @param string $disc
 * @param array $rows Archers.
 * @return array Position of the archer => [division, class, face]
 */
function ifa_build_places($tid, $type, $disc, $rows) {
    $classes = $divs = $faces = $dists = [];
    foreach (ifa_all("SELECT ClId FROM Classes WHERE ClTournament = $tid AND ClAthlete = 1") as $r) $classes[(string)$r->ClId] = true;
    foreach (ifa_all("SELECT DivId FROM Divisions WHERE DivTournament = $tid AND DivAthlete = 1") as $r) $divs[(string)$r->DivId] = true;
    foreach (ifa_all("SELECT TfId, TfName, TfT1, TfW1 FROM TargetFaces WHERE TfTournament = $tid ORDER BY TfId") as $r) $faces[intval($r->TfId)] = $r;
    foreach (ifa_all("SELECT TdClasses, Td1, TdDist1, Td2, TdDist2, Td3, TdDist3, Td4, TdDist4 FROM TournamentDistances WHERE TdTournament = $tid") as $r) $dists[(string)$r->TdClasses] = $r;
    require_once 'Partecipants/Fun_Targets.php';
    $allowed = getTargets(true);

    // The combinations of the file, the most frequent first.
    $keys = [];
    foreach ($rows as $x => $r) {
        if (isset(IFA_PARA[$r['cls']])) {
            $div = str_replace('*', $r['bow'] === 'CO' ? 'CO' : 'CL', IFA_PARA[$r['cls']]);
            $age = $r['age'] !== '' ? $r['age'] : 'S1';
        } else {
            $div = $r['bow'] !== '' ? $r['bow'] : 'CL';
            $age = $r['cls'] === 'D' ? 'DEC' : $r['cls'];
        }
        $target = $disc === 'S' || $disc === 'T';
        $keys[implode('|', [$div, $age, $r['sex'], $target || $disc === 'C' || $disc === '3' ? $r['dist'] : 0, $target ? $r['face'] : 0])][] = $x;
    }
    uasort($keys, function ($a, $b) {
        return count($b) - count($a);
    });

    // Class of each one. Outdoors, the rules hold two sets: classes in H / F at the official
    // distances, classes in M / W at the "national" ones.
    $todo = $done = $used = [];
    foreach ($keys as $key => $list) {
        list($div, $age, $sex, $dist, $face) = explode('|', $key);
        foreach ($age === 'DEC' ? ['DEC'] : [$age . $sex, $age . ($sex === 'F' ? 'W' : 'M')] as $n => $cls) {
            if ($n && ($disc !== 'T' || !isset($classes[$cls]))) continue;
            $d = 0;
            foreach ($dists as $pattern => $r) if (ifa_like($pattern, $div . $cls)) $d = max($d, intval($r->TdDist1), intval($r->Td1));
            $f = 0;
            foreach (array_keys($allowed[$div][$cls] ?? []) as $id) if (intval($faces[$id]->TfW1) === intval($face)) $f = $f ?: $id;
            $todo[] = [($dist > 0 && $d !== intval($dist) ? 4 : 0) + ($face > 0 && !$f ? 2 : 0) + ($n && $dist == 0 ? 1 : 0), $n, $key, $div . '|' . $cls];
        }
    }
    usort($todo, function ($a, $b) {
        return $a[0] - $b[0] ?: $a[1] - $b[1];
    });
    foreach ([true, false] as $free) {
        // First each on a class of its own, then whoever remains on the closest one.
        foreach ($todo as list(, , $key, $pair)) {
            if (isset($done[$key]) || ($free && isset($used[$pair]))) continue;
            $done[$key] = $pair;
            $used[$pair] = $used[$pair] ?? $key;
        }
    }

    $out = [];
    foreach ($keys as $key => $list) {
        list(, $age, $sex, $dist, $width) = explode('|', $key);
        list($div, $cls) = explode('|', $done[$key]);
        if (!isset($divs[$div])) {
            ifa_insert('Divisions', ['DivId' => $div, 'DivTournament' => $tid, 'DivDescription' => $div, 'DivViewOrder' => 50 + count($divs), 'DivAthlete' => 1]);
            $divs[$div] = true;
        }
        if (!isset($classes[$cls])) {
            ifa_insert('Classes', ['ClId' => $cls, 'ClTournament' => $tid, 'ClDescription' => $cls, 'ClViewOrder' => 50 + count($classes), 'ClAgeFrom' => 1, 'ClAgeTo' => 100,
                'ClValidClass' => $cls, 'ClSex' => $sex === 'F' ? 1 : 0, 'ClAthlete' => 1, 'ClDivisionsAllowed' => '']);
            $classes[$cls] = true;
        }

        // Distance.
        $match = array_filter(array_keys($dists), function ($p) use ($div, $cls) {
            return ifa_like((string)$p, $div . $cls);
        });
        $first = $match ? $dists[reset($match)] : null;
        $wanted = ($disc === 'S' || $disc === 'T') ? intval($dist) : 0;
        if (!$first || ($wanted && $used[$done[$key]] === $key && max(intval($first->TdDist1), intval($first->Td1)) !== $wanted)) {
            foreach ($match as $p) ifa_split_distance($tid, $type, (string)$p, $dists, array_keys($divs), array_keys($classes), $div . $cls);
            $row = ['TdClasses' => $div . $cls, 'TdType' => $type, 'TdTournament' => $tid];
            foreach ([1, 2] as $i) {
                if ($i === 2 && $disc !== 'S' && $disc !== 'T') continue;
                $row["Td$i"] = $wanted ? $wanted . 'm-' . $i : ($first ? $first->{"Td$i"} : 'Parcours');
                $row["TdDist$i"] = $wanted;
            }
            ifa_insert('TournamentDistances', $row);
            $dists[$div . $cls] = (object)($row + ['Td3' => '', 'TdDist3' => 0, 'Td4' => '', 'TdDist4' => 0, 'Td2' => '', 'TdDist2' => 0]);
        }

        // Face: one of the category first, then any of the competition.
        $mine = array_keys($allowed[$div][$cls] ?? []);
        $face = $mine[0] ?? 0;
        $fits = function ($id) use ($faces, $width, $dist, $disc) {
            if ($disc === 'C' || $disc === '3') return isset(IFA_PEGS[$dist]) && mb_stripos($faces[$id]->TfName, IFA_PEGS[$dist]) !== false;
            return $width > 0 && intval($faces[$id]->TfW1) === intval($width);
        };
        $asked = $disc === 'C' || $disc === '3' ? isset(IFA_PEGS[$dist]) : $width > 0;
        if (!$face || ($asked && !$fits($face))) {
            $good = array_filter(array_merge($mine, array_keys($faces)), $fits);
            if ($good) {
                $face = reset($good);
            } elseif ($asked) {
                $base = $faces[$face ?: array_key_first($faces)] ?? null;
                $face = $faces ? max(array_keys($faces)) + 1 : 1;
                $name = $width > 0 ? $width . ' cm' : 'Piquet ' . IFA_PEGS[$dist];
                $w = $width > 0 ? intval($width) : ($base ? intval($base->TfW1) : 0);
                $t = $base ? intval($base->TfT1) : 5;
                ifa_insert('TargetFaces', ['TfId' => $face, 'TfTournament' => $tid, 'TfName' => $name, 'TfClasses' => $div . $cls, 'TfRegExp' => '', 'TfT1' => $t, 'TfW1' => $w,
                    'TfT2' => $t, 'TfW2' => $w, 'TfDefault' => '']);
                $faces[$face] = (object)['TfName' => $name, 'TfT1' => $t, 'TfW1' => $w];
            } elseif (!$face) {
                $face = array_key_first($faces) ?: 0;
            }
        }
        foreach ($list as $x) $out[$x] = [$div, $cls, $face];
    }
    return $out;
}

/**
 * Replace a distance pattern by one line per category, except one: two patterns matching the same
 * category would list its archers twice in the core's pages.
 */
function ifa_split_distance($tid, $type, $pattern, &$dists, $divs, $classes, $except) {
    $r = $dists[$pattern];
    safe_w_sql("DELETE FROM TournamentDistances WHERE TdTournament = $tid AND TdClasses = " . StrSafe_DB($pattern));
    unset($dists[$pattern]);
    if ($pattern === $except) return;
    foreach ($divs as $d) {
        foreach ($classes as $c) {
            if ($d . $c === $except || !ifa_like($pattern, $d . $c)) continue;
            $row = ['TdClasses' => $d . $c, 'TdType' => $type, 'TdTournament' => $tid];
            for ($i = 1; $i <= 4; $i++) {
                $row["Td$i"] = (string)$r->{"Td$i"};
                $row["TdDist$i"] = intval($r->{"TdDist$i"});
            }
            ifa_insert('TournamentDistances', $row);
            $dists[$d . $c] = (object)$row;
        }
    }
}

/**
 * Sessions and number of distances.
 *
 * @param int $tid
 * @param string $day Y-m-d
 * @param array $rows
 * @return array ['map' => number in the file => number kept, 'full' => distance => arrows, 'max' => most points of a distance]
 */
function ifa_build_sessions($tid, $day, $rows) {
    $t = ifa_all("SELECT ToNumDist, ToMaxDistScore FROM Tournament WHERE ToId = $tid")[0];
    $n = intval($t->ToNumDist);
    $need = 1;
    $seen = $size = $target = [];
    foreach ($rows as $r) {
        for ($i = 0; $i < 4; $i++) if ($r['d'][$i]) $need = max($need, $i + 1);
        $seen[$r['session']] = $r['session'];
        $size[$r['session']] = ($size[$r['session']] ?? 0) + 1;
        $target[$r['session']] = max($target[$r['session']] ?? 0, $r['target']);
    }
    ksort($seen);
    if (max($seen) > IFA_MAX_SESSIONS) $seen = array_combine(array_keys($seen), range(1, count($seen)));

    if ($need > $n) {
        // One more distance than the rules (field in two halves, four distances outdoors).
        $full = ifa_all("SELECT DiEnds, DiArrows FROM DistanceInformation WHERE DiTournament = $tid AND DiType = 'Q' AND DiSession = 1 ORDER BY DiDistance LIMIT 1")[0];
        $ends = $n === 1 ? max(1, intdiv(intval($full->DiEnds), $need)) : intval($full->DiEnds);
        if ($n === 1) safe_w_sql("UPDATE DistanceInformation SET DiEnds = $ends WHERE DiTournament = $tid AND DiType = 'Q'");
        for ($i = $n + 1; $i <= $need; $i++) {
            safe_w_sql("INSERT IGNORE INTO DistanceInformation SET DiTournament = $tid, DiSession = 1, DiDistance = $i, DiEnds = $ends, DiArrows = " . intval($full->DiArrows) . ", DiType = 'Q'");
            safe_w_sql("UPDATE TournamentDistances SET Td$i = Td1, TdDist$i = TdDist1 WHERE TdTournament = $tid AND Td$i = ''");
        }
        safe_w_sql("UPDATE Tournament SET ToNumDist = $need, ToMaxDistScore = " . ($n === 1 ? intdiv(intval($t->ToMaxDistScore), $need) : intval($t->ToMaxDistScore)) . " WHERE ToId = $tid");
    }
    for ($s = 1, $last = max($seen); $s <= $last; $s++) {
        $from = array_search($s, $seen, true);
        insertSession($tid, $s, 'Q', '', null, max(1, $target[$from] ?? 0, (int)ceil(($size[$from] ?? 0) / 4)), 4, 1, 0);
        // insertSession() copies the distances of the previous session with the reading connection,
        // which does not see this transaction.
        safe_w_sql("INSERT IGNORE INTO DistanceInformation (DiTournament, DiSession, DiDistance, DiEnds, DiArrows, DiType)
            SELECT DiTournament, $s, DiDistance, DiEnds, DiArrows, DiType FROM DistanceInformation AS First WHERE DiTournament = $tid AND DiType = 'Q' AND DiSession = 1");
    }
    safe_w_sql("UPDATE DistanceInformation SET DiDay = " . StrSafe_DB($day) . " WHERE DiTournament = $tid AND DiType = 'Q'");
    safe_w_sql("UPDATE Tournament SET ToNumSession = $last WHERE ToId = $tid");
    $arrows = [];
    foreach (ifa_all("SELECT DiDistance, DiEnds * DiArrows AS N FROM DistanceInformation WHERE DiTournament = $tid AND DiType = 'Q' AND DiSession = 1 ORDER BY DiDistance") as $r) $arrows[intval($r->DiDistance)] = intval($r->N);
    return ['map' => $seen, 'full' => $arrows, 'max' => intval(ifa_all("SELECT ToMaxDistScore FROM Tournament WHERE ToId = $tid")[0]->ToMaxDistScore)];
}

/**
 * Clubs, entries and qualification scores.
 *
 * @return array Position of the archer => EnId
 */
function ifa_build_entries($tid, $disc, $rows, $places, $sessions, $people) {
    $clubs = $codes = $ids = $foreign = [];
    $now = date('Y-m-d H:i:s');
    foreach ($rows as $x => $r) {
        // Compared as the database does, without case nor accents: a code is taken once in a competition.
        $club = $r['clubcode'] !== '' ? $r['clubcode'] : '|' . ifa_plain($r['club']);
        if (!isset($clubs[$club])) {
            $code = $r['clubcode'] !== '' ? $r['clubcode'] : mb_substr($r['club'], 0, 10);
            // Clubs without a number may start with the same letters.
            for ($n = 2; isset($codes['|' . ifa_plain($code)]); $n++) $code = mb_substr($r['club'], 0, 7) . $n;
            $codes['|' . ifa_plain($code)] = true;
            $clubs[$club] = ifa_insert('Countries', ['CoTournament' => $tid, 'CoCode' => $code, 'CoName' => mb_substr($r['club'], 0, 30),
                'CoNameComplete' => mb_substr($r['club'], 0, 80)]);
        }
        list($div, $cls, $face) = $places[$x];
        $p = $people[$r['lic']] ?? null;
        $out = ifa_foreign($r['lic']);
        if ($out) {
            // Written 999999 in the file: one code per person, or their matches could not be told apart.
            $who = $r['last'] . '|' . $r['first'] . '|' . $r['club'];
            $foreign[$who] = $foreign[$who] ?? ($r['real'] !== '' ? $r['real'] : 'ETR' . (count($foreign) + 1));
        }
        $age = $r['age'] !== '' && $r['cls'] !== 'D' ? $r['age'] . mb_substr($cls, -1) : $cls;
        $in = $r['out'] ? 0 : 1;
        $ids[$x] = ifa_insert('Entries', ['EnTournament' => $tid, 'EnCode' => mb_substr($out ? $foreign[$who] : $r['lic'], 0, 25), 'EnIocCode' => $out ? '' : 'FRA',
            'EnFirstName' => mb_substr($r['last'], 0, 30), 'EnName' => mb_substr($r['first'], 0, 30), 'EnSex' => $r['sex'] === 'F' ? 1 : 0, 'EnDob' => $p ? (string)$p->LueCtrlCode : '0000-00-00',
            'EnCtrlCode' => $p ? (string)$p->LueCtrlCode : '', 'EnDivision' => $div, 'EnClass' => $cls, 'EnAgeClass' => $age, 'EnSubClass' => '', 'EnAthlete' => 1, 'EnCountry' => $clubs[$club],
            'EnTargetFace' => $face, 'EnStatus' => 0, 'EnIndClEvent' => $in, 'EnIndFEvent' => $in, 'EnTeamClEvent' => 0, 'EnTeamFEvent' => 0, 'EnTeamMixEvent' => 0,
            'EnTimestamp' => $now, 'EnMainInfoUpdate' => $now]);
        $q = ['QuId' => $ids[$x], 'QuSession' => $sessions['map'][$r['session']], 'QuTarget' => $r['target'], 'QuLetter' => $r['letter'], 'QuScore' => $r['score'],
            'QuGold' => $r['golds'], 'QuXnine' => $r['xnines'], 'QuTimestamp' => $now];
        if ($r['target']) $q['QuTargetNo'] = $q['QuSession'] . str_pad($r['target'], 3, '0', STR_PAD_LEFT) . $r['letter']; // bytes: digits only
        $hits = 0;
        for ($i = 1; $i <= 4; $i++) {
            $d = $r['d'][$i - 1];
            if (!$d) continue;
            $n = $sessions['full'][$i] ?? 0;
            // The whole round written in one distance (more points than it can give).
            if ($i === 1 && $sessions['max'] && $d > $sessions['max'] && $d === $r['score']) $n = array_sum($sessions['full']);
            $q["QuD{$i}Score"] = $d;
            $q["QuD{$i}Hits"] = $n;
            $hits += $n;
        }
        if ($disc === 'B') {
            $q['QuArrow'] = $r['honours'];
        }
        $q['QuHits'] = $hits ?: ($r['score'] > 1 ? array_sum($sessions['full']) : 0);
        ifa_insert('Qualifications', $q);
    }
    return $ids;
}

/**
 * Events, places and matches.
 *
 * @return int Match results of the file that could not be placed in a bracket.
 */
function ifa_build_events($tid, $c, $ids, $places) {
    $rows = $c['rows'];
    $events = ifa_events($c);
    $own = $left = $codes = [];
    foreach (ifa_all("SELECT EcCode, EcDivision, EcClass FROM EventClass INNER JOIN Events ON EvTournament = EcTournament AND EvCode = EcCode AND EvTeamEvent = 0
            WHERE EcTournament = $tid AND EcTeamEvent = 0") as $r) {
        $own[(string)$r->EcCode][$r->EcDivision . '|' . $r->EcClass] = true;
    }
    foreach (ifa_all("SELECT EvCode FROM Events WHERE EvTournament = $tid AND EvTeamEvent = 0") as $r) $codes[(string)$r->EvCode] = true;

    // Each group keeps the event of the rules when it is the only one in it.
    $pairs = $claims = [];
    foreach ($events as $n => $e) {
        foreach ($e['idx'] as $x) $pairs[$n][$places[$x][0] . '|' . $places[$x][1]] = true;
        foreach ($own as $code => $has) if (array_intersect_key($pairs[$n], $has)) $claims[$code][$n] = !array_diff_key($pairs[$n], $has);
    }
    $refused = $order = 0;
    foreach (ifa_all("SELECT MAX(EvProgr) AS N FROM Events WHERE EvTournament = $tid AND EvTeamEvent = 0") as $r) $order = intval($r->N);
    $grids = [];
    foreach ($events as $n => $e) {
        $refused += $e['refused'];
        $base = $code = null;
        foreach ($claims as $k => $who) {
            if (!isset($who[$n])) continue;
            $base = $base ?? (string)$k;
            if (count($who) === 1 && $who[$n]) $code = (string)$k;
        }
        if ($code === null) {
            // Several categories together, or a category of its own that the rules put with others.
            $code = ifa_event_code($e['cats'], $codes);
            $codes[$code] = true;
            $row = $base !== null ? (array)ifa_all("SELECT * FROM Events WHERE EvTournament = $tid AND EvTeamEvent = 0 AND EvCode = " . StrSafe_DB($base))[0] : ['EvTournament' => $tid, 'EvTeamEvent' => 0,
                'EvElimEnds' => 5, 'EvElimArrows' => 3, 'EvElimSO' => 1, 'EvFinEnds' => 5, 'EvFinArrows' => 3, 'EvFinSO' => 1];
            $row['EvCode'] = $code;
            $row['EvEventName'] = mb_substr(implode(' + ', array_unique(array_map('ifa_cat_label', $e['cats']))), 0, 64);
            $row['EvProgr'] = ++$order;
            ifa_insert('Events', $row);
            foreach (array_keys($pairs[$n]) as $pair) {
                list($div, $cls) = explode('|', $pair);
                foreach ($own as $k => $has) {
                    if (!isset($has[$pair])) continue;
                    safe_w_sql("DELETE FROM EventClass WHERE EcTournament = $tid AND EcTeamEvent = 0 AND EcCode = " . StrSafe_DB((string)$k) . " AND EcDivision = " . StrSafe_DB($div) . " AND EcClass = " . StrSafe_DB($cls));
                    $left[$k] = ($left[$k] ?? 0) + 1;
                    unset($own[$k][$pair]);
                }
                ifa_insert('EventClass', ['EcCode' => $code, 'EcTeamEvent' => 0, 'EcTournament' => $tid, 'EcClass' => $cls, 'EcDivision' => $div, 'EcSubClass' => '', 'EcNumber' => 1]);
            }
        }
        foreach ($e['idx'] as $x) {
            $r = $rows[$x];
            ifa_insert('Individuals', ['IndId' => $ids[$x], 'IndEvent' => $code, 'IndTournament' => $tid, 'IndRank' => $r['rank'],
                'IndRankFinal' => $e['place'] || $r['final'] !== $r['rank'] ? $r['final'] : 0]);
        }
        if ($e['place']) $grids[$code] = $e;
    }
    // Events of the rules emptied of all their categories.
    foreach (array_keys($left) as $k) {
        if ($own[$k]) continue;
        safe_w_sql("DELETE FROM Events WHERE EvTournament = $tid AND EvTeamEvent = 0 AND EvCode = " . StrSafe_DB((string)$k));
        safe_w_sql("DELETE FROM Finals WHERE FinTournament = $tid AND FinEvent = " . StrSafe_DB((string)$k));
    }

    foreach ($grids as $code => $e) ifa_build_matches($tid, (string)$code, $e, $rows, $ids, $c['flags']);
    return $refused;
}

/**
 * Code of an event made of several categories: U18U21HCO, S1XBB… or EV1 when it would be too long.
 *
 * @param array $cats Keys of ifa_cat().
 * @param array $taken Codes in use.
 * @return string
 */
function ifa_event_code($cats, $taken) {
    $part = [[], [], []];
    foreach ($cats as $k) foreach (array_slice(explode('|', $k), 0, 3) as $i => $v) $part[$i][$v] = $v;
    $code = implode('', $part[0]) . (count($part[1]) > 1 ? 'X' : reset($part[1])) . (count($part[2]) > 1 ? '' : reset($part[2]));
    if (mb_strlen($code) <= 10 && !isset($taken[$code])) return $code;
    for ($n = 1; isset($taken["EV$n"]); $n++);
    return "EV$n";
}

/**
 * Bracket of an event.
 *
 * @param bool $flags The tie-break column marks the winner, it is not an arrow.
 */
function ifa_build_matches($tid, $code, $e, $rows, $ids, $flags) {
    $best = 0;
    $missing = false;
    foreach ($e['idx'] as $x) {
        foreach ($rows[$x]['duels'] as $d) $best = max($best, $d['s']);
        if ($rows[$x]['duels'] && !$rows[$x]['final']) $missing = true;
    }
    $sets = $best < 10;
    $first = 32 >> $e['place']['first'];
    $ev = StrSafe_DB($code);
    safe_w_sql("UPDATE Events SET EvFinalFirstPhase = $first, EvNumQualified = " . intval(numQualifiedByPhase($first)) . ", EvFirstQualified = 1, EvMatchMode = " . ($sets ? 1 : 0) . ", EvShootOff = 1
        WHERE EvTournament = $tid AND EvTeamEvent = 0 AND EvCode = $ev");
    // The rules prepared the grid of an event without matches.
    safe_w_sql("DELETE FROM Finals WHERE FinTournament = $tid AND FinEvent = $ev");
    CreateFinalsInd($tid, $ev);

    $slots = $e['place']['slots'];
    foreach ($slots as $m => $x) {
        $i = ifa_round_of($m);
        $y = $slots[$m ^ 1] ?? null;
        $d = $rows[$x]['duels'][$i] ?? null;
        $bye = $y === null;
        $win = $bye || !$d || ifa_winner($rows[$x], $rows[$y], $i) > 0;
        $tie = '';
        if ($d && !$flags && !$bye) {
            foreach (preg_split('/[^0-9XM+*]+/i', $d['t'], -1, PREG_SPLIT_NO_EMPTY) as $v) {
                $l = GetLetterFromPrint(str_replace('*', '', $v));
                if (trim((string)$l) !== '') $tie .= $l;
            }
        }
        $even = !$bye && $d && $d['s'] === ($rows[$y]['duels'][$i]['s'] ?? -1);
        $score = $d ? $d['s'] : 0;
        safe_w_sql("UPDATE Finals SET FinAthlete = {$ids[$x]}, " . ($sets ? 'FinSetScore' : 'FinScore') . " = $score, FinTie = " . ($bye ? 2 : ($win && ($even || $tie !== '') ? 1 : 0))
            . ", FinTiebreak = " . StrSafe_DB(mb_substr($tie, 0, 10)) . ", FinWinLose = " . ($win ? 1 : 0) . ", FinStatus = 1, FinConfirmed = 1
            WHERE FinTournament = $tid AND FinEvent = $ev AND FinMatchNo = " . intval($m));
    }
    if (!$missing) return;
    // The file gives no final place: those of the bracket, by the core.
    safe_w_Commit();
    $calc = ["$code@-3"];
    for ($p = $first; $p >= 4; $p >>= 1) $calc[] = "$code@$p";
    foreach (['@2', '@1', '@0'] as $p) $calc[] = $code . $p;
    Obj_RankFactory::create('FinalInd', ['tournament' => $tid, 'eventsC' => $calc])->calculate();
    safe_w_BeginTransaction();
    foreach ($e['idx'] as $x) {
        if ($rows[$x]['final']) safe_w_sql("UPDATE Individuals SET IndRankFinal = {$rows[$x]['final']} WHERE IndTournament = $tid AND IndEvent = $ev AND IndId = {$ids[$x]}");
    }
}

/** Judges of the header lines, the one in charge first. */
function ifa_build_judges($tid, $c, $people) {
    foreach ([[5, $c['chief']], [1, $c['judges']]] as list($type, $list)) {
        foreach (array_unique($list) as $lic) {
            $p = $people[$lic] ?? null;
            ifa_insert('TournamentInvolved', ['TiTournament' => $tid, 'TiType' => $type, 'TiCode' => mb_substr($lic, 0, 9), 'TiName' => $p ? (string)$p->LueFamilyName : $lic,
                'TiGivenName' => $p ? (string)$p->LueName : '', 'TiCountry' => 0, 'TiGender' => $p ? intval($p->LueSex) : 0]);
        }
    }
}
