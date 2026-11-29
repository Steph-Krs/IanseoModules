<?php
/**
 * Potential of the teams of one pool, their clubs' past results and the earlier
 * meetings between them — everything the team sheet shows that does not come
 * from the pool itself.
 *
 * SOURCES. Only the reference competitions (lib/refs.php), and the open
 * competition's own qualification round when the setting says so. An archer is
 * followed by licence number, a club by its code, and only in the same bow
 * division: a recurve archer's compound scores say nothing about this team.
 *
 * Scores are compared per arrow (score / arrows), which keeps a 36-arrow and a
 * 72-arrow round on the same scale. The team potential is the mean of its best
 * archers' averages, as many archers as shoot in a team match.
 *
 * RANKINGS AND MATCHES COME FROM THE CORE'S Rank CLASSES (FinalTeam, Robin,
 * GridTeam), created through Obj_RankFactory so that each competition is read with
 * its own rule set's classes — the same ranks and results ianseo prints.
 *
 * NATIONAL RANKINGS ARE OPTIONAL: read from the REPARTITION_EPREUVES module's
 * tables when they exist, tested through information_schema first (another
 * module's tables may be absent, and a failing query ends the request).
 */

require_once __DIR__ . '/refs.php';

/**
 * Does a table exist in the current database?
 *
 * @param string $name
 * @return bool
 */
function pl_table_exists($name) {
    $q = safe_r_sql("SELECT 1 FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . StrSafe_DB($name) . " LIMIT 1", false, true);
    return $q && safe_fetch($q);
}

/**
 * Teams of one pool.
 *
 * @param int $tourId
 * @param string $event
 * @param int $level
 * @param int $group
 * @return array [CoId => ['id', 'code', 'name']]
 */
function pl_pool_teams($tourId, $event, $level, $group) {
    $out = [];
    $q = safe_r_sql("SELECT RrPartParticipant, CoCode, CoName FROM RoundRobinParticipants
        INNER JOIN Countries ON CoId=RrPartParticipant AND CoTournament=RrPartTournament
        WHERE RrPartTournament=" . (int)$tourId . " AND RrPartTeam=1 AND RrPartEvent=" . StrSafe_DB($event) . "
          AND RrPartLevel=" . (int)$level . " AND RrPartGroup=" . (int)$group . " AND RrPartSubTeam=0");
    while ($r = safe_fetch($q)) {
        $out[(int)$r->RrPartParticipant] = ['id' => (int)$r->RrPartParticipant, 'code' => (string)$r->CoCode, 'name' => (string)$r->CoName];
    }
    return $out;
}

/**
 * Archers who may shoot for each team: the club's entries whose division and
 * class the event admits, plus anyone declared in a team composition.
 *
 * @param int $tourId
 * @param string $event
 * @param array $teams From pl_pool_teams().
 * @return array [CoId => [EnId => archer]]
 */
function pl_pool_archers($tourId, $event, $teams) {
    if (!$teams) return [];
    $tourId = (int)$tourId;
    $ev = StrSafe_DB($event);
    $ids = implode(',', array_keys($teams));

    $declared = [];
    $q = safe_r_sql("SELECT TcCoId AS Co, TcId AS En FROM TeamComponent
        WHERE TcTournament=$tourId AND TcEvent=$ev AND TcSubTeam=0 AND TcCoId IN ($ids)
        UNION SELECT TfcCoId, TfcId FROM TeamFinComponent
        WHERE TfcTournament=$tourId AND TfcEvent=$ev AND TfcSubTeam=0 AND TfcCoId IN ($ids)");
    while ($r = safe_fetch($q)) $declared[(int)$r->En] = (int)$r->Co;

    $eligible = "EXISTS (SELECT 1 FROM EventClass WHERE EcTournament=EnTournament AND EcCode=$ev
        AND EcTeamEvent>0 AND EcDivision=EnDivision AND EcClass=EnClass)";
    $declaredIds = $declared ? implode(',', array_keys($declared)) : '0';

    $out = [];
    $q = safe_r_sql("SELECT EnId, EnCountry, EnCode, EnFirstName, EnName, EnDivision, EnClass, QuScore, QuHits
        FROM Entries INNER JOIN Qualifications ON QuId=EnId
        WHERE EnTournament=$tourId AND EnAthlete=1
          AND ((EnCountry IN ($ids) AND $eligible) OR EnId IN ($declaredIds))
        ORDER BY EnFirstName, EnName");
    while ($r = safe_fetch($q)) {
        $en = (int)$r->EnId;
        $co = $declared[$en] ?? (int)$r->EnCountry;
        if (!isset($teams[$co])) continue;
        $out[$co][$en] = [
            'id'       => $en,
            // EnFirstName holds the family name in ianseo, EnName the given name.
            'name'     => trim($r->EnFirstName . ' ' . $r->EnName),
            'licence'  => (string)$r->EnCode,
            'div'      => (string)$r->EnDivision,
            'cls'      => (string)$r->EnClass,
            'declared' => isset($declared[$en]),
            'curScore' => (int)$r->QuScore,
            'curHits'  => (int)$r->QuHits,
        ];
    }
    return $out;
}

/**
 * Qualification rounds of some archers in the reference competitions.
 *
 * @param array $licences [licence => division]
 * @param array $tours Resolved reference competitions.
 * @return array [licence => [round, …]] newest first.
 */
function pl_ref_rounds($licences, $tours) {
    if (!$licences || !$tours) return [];
    $lic = implode(',', array_map('StrSafe_DB', array_keys($licences)));
    $ids = implode(',', array_map(function ($t) { return (int)$t['id']; }, $tours));
    $byId = [];
    foreach ($tours as $t) $byId[$t['id']] = $t;

    $out = [];
    $q = safe_r_sql("SELECT EnCode, EnDivision, EnTournament, QuScore, QuHits, QuClRank
        FROM Entries INNER JOIN Qualifications ON QuId=EnId
        WHERE EnCode IN ($lic) AND EnTournament IN ($ids) AND QuHits>0 AND QuScore>=QuHits");
    while ($r = safe_fetch($q)) {
        $code = (string)$r->EnCode;
        if (($licences[$code] ?? '') !== (string)$r->EnDivision) continue;
        $t = $byId[(int)$r->EnTournament];
        $out[$code][] = [
            'tour'  => $t['code'],
            'name'  => $t['name'],
            'date'  => $t['date'],
            'score' => (int)$r->QuScore,
            'hits'  => (int)$r->QuHits,
            'avg'   => round($r->QuScore / $r->QuHits, 2),
            'rank'  => (int)$r->QuClRank,
        ];
    }
    foreach ($out as &$rounds) {
        usort($rounds, function ($a, $b) { return strcmp($b['date'], $a['date']); });
    }
    unset($rounds);
    return $out;
}

/**
 * National scratch rankings of some archers, outdoor and indoor, newest season.
 *
 * @param array $licences [licence => division]
 * @return array [licence => ['ti' => row|null, 's' => row|null]]
 */
function pl_national_ranks($licences) {
    if (!$licences || !pl_table_exists('REP_Rangs') || !pl_table_exists('REP_Classements')) return [];

    // Words of the bow type in the federation's ranking labels, such as
    // "Arc Classique" or "Arc Nu": data to match, not text shown to anyone.
    $bows = ['CL' => 'classique', 'CO' => 'poulies', 'BB' => 'nu', 'TR' => 'chasse', 'LB' => 'droit'];

    $list = implode(',', array_map('StrSafe_DB', array_keys($licences)));
    $q = safe_r_sql("SELECT CrLicence, CrRang, CrMoyenne, CcAnnee, CcDiscipline, CcArme, CcNbArchers
        FROM REP_Rangs INNER JOIN REP_Classements ON CcId=CrClassement
        WHERE CrLicence IN ($list) AND CcCategorie='Scratch' AND CcDiscipline IN ('TI','S')
        ORDER BY CcAnnee DESC, CrRang", false, true);
    if (!$q) return [];

    $out = [];
    while ($r = safe_fetch($q)) {
        $lic  = (string)$r->CrLicence;
        $disc = $r->CcDiscipline === 'TI' ? 'ti' : 's';
        if (isset($out[$lic][$disc])) continue;
        $bow = $bows[$licences[$lic] ?? ''] ?? '';
        if ($bow !== '' && mb_stripos((string)$r->CcArme, $bow) === false) continue;
        $out[$lic][$disc] = ['year' => (int)$r->CcAnnee, 'rank' => (int)$r->CrRang,
            'of' => (int)$r->CcNbArchers, 'avg' => (int)$r->CrMoyenne];
    }
    return $out;
}

/**
 * Team events of a competition with, for each, the main event it belongs to:
 * an event whose code extends another one (FCLof after FCL) is a later phase of
 * the same team competition.
 *
 * @param int $tourId
 * @param array|null $profile Division / class pairs to match (pl_event_profile()), null for all.
 * @param int $size Archers per team to match, 0 for any.
 * @return array [code => ['name', 'main' => code of the main event, 'robin' => bool]]
 */
function pl_team_events($tourId, $profile = null, $size = 0) {
    $rows = [];
    $q = safe_r_sql("SELECT EvCode, EvEventName, EvElimType, EvMaxTeamPerson FROM Events
        WHERE EvTournament=" . (int)$tourId . " AND EvTeamEvent=1 ORDER BY EvProgr, EvCode");
    while ($r = safe_fetch($q)) {
        $rows[$r->EvCode] = ['name' => (string)$r->EvEventName, 'main' => $r->EvCode, 'robin' => (int)$r->EvElimType === 5,
            'size' => (int)$r->EvMaxTeamPerson];
    }
    foreach ($rows as $code => &$e) {
        foreach (array_keys($rows) as $other) {
            if ($other !== $code && strpos($code, $other) === 0 && mb_strlen($other) < mb_strlen($e['main'])) {
                $e['main'] = $other;
            }
        }
    }
    unset($e);
    if ($profile === null) return $rows;

    // Keep the events of the same kind of team: a main event admitting one of the
    // division / class pairs of the pool's event, with as many archers per team (a
    // mixed pair says little about a team of three); its later phases follow it.
    $own = pl_event_profile($tourId);
    return array_filter($rows, function ($e) use ($own, $profile, $rows, $size) {
        if ($size && ($rows[$e['main']]['size'] ?? 0) !== $size) return false;
        return !empty(array_intersect_key($own[$e['main']] ?? [], $profile));
    });
}

/**
 * Division / class pairs admitted by the team events of a competition.
 *
 * @param int $tourId
 * @param string|null $event One event only.
 * @return array [event => ['DIV|CLASS' => true]], or the pairs of $event alone.
 */
function pl_event_profile($tourId, $event = null) {
    $out = [];
    $q = safe_r_sql("SELECT EcCode, EcDivision, EcClass FROM EventClass
        WHERE EcTournament=" . (int)$tourId . " AND EcTeamEvent>0"
        . ($event !== null ? " AND EcCode=" . StrSafe_DB($event) : ""));
    while ($r = safe_fetch($q)) $out[$r->EcCode][$r->EcDivision . '|' . $r->EcClass] = true;
    return $event !== null ? ($out[$event] ?? []) : $out;
}

/**
 * Matches of a competition between clubs of interest, from the Robin and
 * GridTeam rank classes.
 *
 * @param int $tourId
 * @param array $events From pl_team_events().
 * @param array $codes Club codes of interest, as keys.
 * @return array Entries of ['ev', 'stage', 'a', 'b', 'winner', 'sa', 'sb', 'pa', 'pb', 'arrA', 'arrB', 'so']
 */
function pl_ref_matches($tourId, $events, $codes) {
    global $CFG;
    require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Obj_RankFactory.php';
    $out = [];

    $robin = array_keys(array_filter($events, function ($e) { return $e['robin']; }));
    if ($robin) {
        $rank = Obj_RankFactory::create('Robin', ['tournament' => (int)$tourId, 'team' => 1, 'events' => $robin]);
        if ($rank) {
            $rank->OnlyMatch = true;
            $rank->read();
            $data = $rank->getData();
            foreach (($data['sections'] ?? []) as $ev => $section) {
                foreach (($section['levels'] ?? []) as $lvl) {
                    foreach (($lvl['matches'] ?? []) as $group) {
                        foreach (($group['rounds'] ?? []) as $round) {
                            foreach (($round['items'] ?? []) as $m) {
                                pl_add_match($out, $codes, $m, $events[$ev]['main'] ?? $ev, (string)($lvl['name'] ?? ''));
                            }
                        }
                    }
                }
            }
        }
    }

    $grid = array_keys(array_filter($events, function ($e) { return !$e['robin']; }));
    if ($grid) {
        $rank = Obj_RankFactory::create('GridTeam', ['tournament' => (int)$tourId, 'events' => $grid]);
        if ($rank) {
            $rank->read();
            $data = $rank->getData();
            foreach (($data['sections'] ?? []) as $ev => $section) {
                foreach (($section['phases'] ?? []) as $phase) {
                    foreach (($phase['items'] ?? []) as $m) {
                        pl_add_match($out, $codes, $m, $events[$ev]['main'] ?? $ev, (string)($phase['meta']['phaseName'] ?? ''));
                    }
                }
            }
        }
    }
    return $out;
}

/**
 * Keep one finished match when one of its clubs is of interest.
 *
 * @param array $out By reference.
 * @param array $codes Club codes of interest, as keys.
 * @param array $m Match item of a rank class.
 * @param string $ev Main event.
 * @param string $stage Level or phase name.
 */
function pl_add_match(&$out, $codes, $m, $ev, $stage) {
    $a = (string)($m['countryCode'] ?? '');
    $b = (string)($m['oppCountryCode'] ?? '');
    if ($a === '' || $b === '' || (!isset($codes[$a]) && !isset($codes[$b]))) return;
    $wa = (int)($m['winner'] ?? 0) === 1;
    $wb = (int)($m['oppWinner'] ?? 0) === 1;
    if (!$wa && !$wb) return;
    $out[] = [
        'ev'     => $ev,
        'stage'  => $stage,
        'a'      => $a,
        'b'      => $b,
        'winner' => $wa ? $a : $b,
        'sa'     => (int)($m['setScore'] ?? 0),
        'sb'     => (int)($m['oppSetScore'] ?? 0),
        'pa'     => (int)($m['score'] ?? 0),
        'pb'     => (int)($m['oppScore'] ?? 0),
        'arrA'   => (int)preg_match_all('/\S/', (string)($m['arrowstring'] ?? '')),
        'arrB'   => (int)preg_match_all('/\S/', (string)($m['oppArrowstring'] ?? '')),
        'so'     => (int)($m['tie'] ?? 0) === 1 || (int)($m['oppTie'] ?? 0) === 1,
    ];
}

/**
 * Final team ranks of the clubs of interest in a competition.
 *
 * @param int $tourId
 * @param array $events From pl_team_events().
 * @param array $codes Club codes of interest, as keys.
 * @return array [club code => [main event => rank]]
 */
function pl_ref_ranks($tourId, $events, $codes) {
    global $CFG;
    $main = array_values(array_unique(array_column($events, 'main')));
    if (!$main) return [];
    require_once $CFG->DOCUMENT_PATH . 'Common/Lib/Obj_RankFactory.php';
    $rank = Obj_RankFactory::create('FinalTeam', ['tournament' => (int)$tourId, 'eventsR' => $main]);
    if (!$rank) return [];
    $rank->read();
    $data = $rank->getData();
    $out = [];
    foreach (($data['sections'] ?? []) as $ev => $section) {
        if (!is_array($section)) continue;
        $count = 0;
        foreach (($section['items'] ?? []) as $item) {
            if ((int)($item['subteam'] ?? 0) !== 0) continue;
            $count++;
        }
        foreach (($section['items'] ?? []) as $item) {
            $code = (string)($item['countryCode'] ?? '');
            if ((int)($item['subteam'] ?? 0) !== 0 || !isset($codes[$code])) continue;
            $out[$code][$ev] = ['rank' => (int)$item['rank'], 'of' => $count];
        }
    }
    return $out;
}

/**
 * Everything the "Potential" tab and the match cards need for one pool.
 *
 * @param int $tourId
 * @param string $tourCode
 * @param string $event
 * @param int $level
 * @param int $group
 * @return array
 */
function pl_potential($tourId, $tourCode, $event, $level, $group) {
    $refs  = pl_refs_effective($tourId, $tourCode);
    $tours = array_values($refs['tours']);
    $teams = pl_pool_teams($tourId, $event, $level, $group);

    $maxPerson = 3;
    $q = safe_r_sql("SELECT EvMaxTeamPerson FROM Events WHERE EvTournament=" . (int)$tourId . " AND EvTeamEvent=1 AND EvCode=" . StrSafe_DB($event));
    if ($r = safe_fetch($q)) $maxPerson = max(1, (int)$r->EvMaxTeamPerson);

    $archers = pl_pool_archers($tourId, $event, $teams);
    $licences = [];
    foreach ($archers as $list) {
        foreach ($list as $a) {
            if ($a['licence'] !== '' && $a['licence'] !== 'ANON') $licences[$a['licence']] = $a['div'];
        }
    }
    $rounds   = pl_ref_rounds($licences, $tours);
    $national = pl_national_ranks($licences);

    $codes = [];
    foreach ($teams as $t) if ($t['code'] !== '') $codes[$t['code']] = $t['id'];

    // Past competitions of the clubs: final rank, match record, meetings.
    $history = [];
    $h2h = [];
    $profile = pl_event_profile($tourId, $event) ?: null;
    foreach ($tours as $t) {
        $events = pl_team_events($t['id'], $profile, $maxPerson);
        if (!$events) continue;
        $ranks = pl_ref_ranks($t['id'], $events, $codes);
        $matches = pl_ref_matches($t['id'], $events, $codes);

        $rec = [];
        foreach ($matches as $m) {
            foreach ([['a', 'b', 'pa', 'arrA'], ['b', 'a', 'pb', 'arrB']] as [$me, $op, $pts, $arr]) {
                $club = $m[$me];
                if (!isset($codes[$club])) continue;
                $key = $club . '|' . $m['ev'];
                if (!isset($rec[$key])) $rec[$key] = ['won' => 0, 'lost' => 0, 'score' => 0, 'arrows' => 0];
                $rec[$key][$m['winner'] === $club ? 'won' : 'lost']++;
                if ($m[$arr] > 0) { $rec[$key]['score'] += $m[$pts]; $rec[$key]['arrows'] += $m[$arr]; }
            }
            if (isset($codes[$m['a']]) && isset($codes[$m['b']])) {
                $pair = strcmp($m['a'], $m['b']) < 0 ? $m['a'] . '|' . $m['b'] : $m['b'] . '|' . $m['a'];
                $h2h[$pair][] = [
                    'tour' => $t['code'], 'name' => $t['name'], 'date' => $t['date'],
                    'event' => $events[$m['ev']]['name'] ?? $m['ev'], 'stage' => $m['stage'],
                    'a' => $m['a'], 'b' => $m['b'], 'winner' => $m['winner'],
                    'sa' => $m['sa'], 'sb' => $m['sb'], 'pa' => $m['pa'], 'pb' => $m['pb'], 'so' => $m['so'],
                ];
            }
        }

        foreach ($codes as $club => $coId) {
            $seen = [];
            foreach (($ranks[$club] ?? []) as $ev => $rk) $seen[$ev] = true;
            foreach (array_keys($rec) as $key) {
                [$c, $ev] = explode('|', $key, 2);
                if ($c === $club) $seen[$ev] = true;
            }
            foreach (array_keys($seen) as $ev) {
                $r = $rec[$club . '|' . $ev] ?? null;
                $history[$coId][] = [
                    'tour'  => $t['code'], 'name' => $t['name'], 'date' => $t['date'],
                    'event' => $events[$ev]['name'] ?? $ev,
                    'rank'  => $ranks[$club][$ev]['rank'] ?? 0,
                    'of'    => $ranks[$club][$ev]['of'] ?? 0,
                    'won'   => $r ? $r['won'] : 0,
                    'lost'  => $r ? $r['lost'] : 0,
                    'avg'   => ($r && $r['arrows']) ? round($r['score'] / $r['arrows'], 2) : null,
                ];
            }
        }
    }

    $out = [];
    foreach ($teams as $coId => $t) {
        $list = [];
        foreach (($archers[$coId] ?? []) as $a) {
            $own = $rounds[$a['licence']] ?? [];
            if ($refs['current'] && $a['curHits'] > 0 && $a['curScore'] >= $a['curHits']) {
                array_unshift($own, ['tour' => $tourCode, 'name' => '', 'date' => '', 'current' => true,
                    'score' => $a['curScore'], 'hits' => $a['curHits'],
                    'avg' => round($a['curScore'] / $a['curHits'], 2), 'rank' => 0]);
            }
            $score = array_sum(array_column($own, 'score'));
            $hits  = array_sum(array_column($own, 'hits'));
            $list[] = [
                'name'     => $a['name'],
                'cls'      => $a['cls'],
                'declared' => $a['declared'],
                'rounds'   => $own,
                'mean'     => $hits ? round($score / $hits, 2) : null,
                'best'     => $own ? max(array_column($own, 'avg')) : null,
                'nat'      => $national[$a['licence']] ?? null,
            ];
        }
        $means = array_values(array_filter(array_column($list, 'mean'), function ($v) { return $v !== null; }));
        rsort($means);
        $top = array_slice($means, 0, $maxPerson);
        $out[$coId] = [
            'code'      => $t['code'],
            'archers'   => $list,
            'potential' => $top ? round(array_sum($top) / count($top), 2) : null,
            'known'     => count($top),
            'history'   => $history[$coId] ?? [],
        ];
    }

    // Rank of each team's potential within the pool.
    $pot = array_filter(array_column($out, 'potential', 'code'), function ($v) { return $v !== null; });
    arsort($pot);
    $pos = 0;
    $rankOf = [];
    foreach ($pot as $code => $v) $rankOf[$code] = ++$pos;
    foreach ($out as &$t) $t['potRank'] = $rankOf[$t['code']] ?? 0;
    unset($t);

    // Most recent meeting first: the page quotes the first one as "last time".
    foreach ($h2h as &$list) {
        usort($list, function ($a, $b) { return strcmp($b['date'], $a['date']); });
    }
    unset($list);

    return [
        'error'     => 0,
        'refs'      => [
            'tours'   => $tours,
            'current' => $refs['current'],
            'saved'   => $refs['saved'],
        ],
        'maxPerson' => $maxPerson,
        'potCount'  => count($pot),
        'teams'     => $out ?: new stdClass(),
        'h2h'       => $h2h ?: new stdClass(),
    ];
}
