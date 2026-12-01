<?php
/**
 * World Archery results of an archer of the follow-up (validated by the user, 2026-12-02): the coach links
 * the archer to a World Archery athlete once, and the follow-up adds what World Archery publishes on them —
 * every competition (date, category, qualification score and rank, final rank), the duels won and lost,
 * and the qualification ends when they are published.
 *
 * API (checked 2026-12-02): ATHLETES/?Name=&Country= (search; Id is ignored there), ATHLETERESULTS/?Id=
 * (one item per competition and category), ATHLETEMATCHES/?Id= (every match with its two sides),
 * INDIVIDUALQUALIFICATIONARROWS/?CompId=&Id=&CatCode= (the ends, one call per competition). A copy is
 * kept in TrainingWaAthletes and read from there; "Refresh" fetches again.
 */

/**
 * Athletes World Archery knows by that name (and country): family name first, then the whole name.
 *
 * @param string $name
 * @param string $noc Three letters, or empty.
 * @return array|null List of ['id', 'name', 'noc', 'age', 'gender'], null when World Archery cannot be reached.
 */
function trn_wa_athlete_search($name, $noc) {
    $name = trim((string)$name);
    if (mb_strlen($name) < 2) return [];
    $noc = mb_strtoupper(trim((string)$noc));
    $tries = [$name];
    $parts = preg_split('/\s+/', $name);
    if (count($parts) > 1) $tries[] = $parts[0];
    $out = [];
    $reached = false;
    foreach ($tries as $q) {
        $p = ['Name' => $q, 'RBP' => 60];
        if ($noc !== '') $p['Country'] = $noc;
        $d = trn_wa_get('ATHLETES/', $p);
        if ($d === null) continue;
        $reached = true;
        foreach ((array)($d['items'] ?? []) as $a) {
            $id = intval($a['Id'] ?? 0);
            if ($id <= 0 || isset($out[$id])) continue;
            if ($noc !== '' && strcasecmp((string)($a['NOC'] ?? ''), $noc) !== 0) continue;
            $out[$id] = ['id' => $id, 'name' => trim(($a['FName'] ?? '') . ' ' . ($a['GName'] ?? '')), 'noc' => (string)($a['NOC'] ?? ''),
                'age' => intval($a['Age'] ?? 0), 'gender' => (string)($a['Gender'] ?? '')];
        }
        if ($out) break;
    }
    return $reached ? array_values($out) : null;
}

/**
 * Value of an arrow as World Archery writes it ("X", "10", "M"…).
 *
 * @param string $a
 * @return int
 */
function trn_wa_arrow_value($a) {
    $a = mb_strtoupper(trim((string)$a));
    if ($a === 'X') return 10;
    return ctype_digit($a) ? intval($a) : 0;
}

/**
 * Everything World Archery publishes on an athlete, as the follow-up uses it.
 *
 * @param int $waId
 * @return array|null ['results' => list of ['comp', 'name', 'date', 'dis', 'level', 'cat', 'score', 'qrank', 'rank', 'won', 'lost',
 *                    'disc', 'arrows', 'ends' => [distance => [points per end]], 'qspread' / 'dspread' => [printed value => arrows]
 *                    of the qualification / of the duels]], null when World Archery cannot be reached.
 */
function trn_wa_athlete_fetch($waId) {
    $waId = intval($waId);
    $res = trn_wa_get('ATHLETERESULTS/', ['Id' => $waId, 'RBP' => 1000]);
    if ($res === null) return null;
    $matches = trn_wa_get('ATHLETEMATCHES/', ['Id' => $waId, 'RBP' => 3000]);
    // Duels won and lost, individual only, by competition and category.
    $wl = [];
    $dsp = [];
    foreach ((array)($matches['items'] ?? []) as $m) {
        if (intval($m['IsTeam'] ?? 0)) continue;
        $k = intval($m['CompID'] ?? 0) . '|' . (string)($m['Cat'] ?? '');
        foreach (['Competitor1', 'Competitor2'] as $c) {
            if (intval($m[$c]['Athlete']['Id'] ?? 0) !== $waId) continue;
            $other = $c === 'Competitor1' ? 'Competitor2' : 'Competitor1';
            if (!empty($m[$c]['WinLose'])) $wl[$k]['won'] = ($wl[$k]['won'] ?? 0) + 1;
            elseif (!empty($m[$other]['WinLose'])) $wl[$k]['lost'] = ($wl[$k]['lost'] ?? 0) + 1;
            // The athlete's duel arrows, shoot-off included ("8,10,X,…").
            foreach (['Arr', 'ArrTB'] as $f) {
                foreach (explode(',', (string)($m[$c][$f] ?? '')) as $a) {
                    $a = mb_strtoupper(trim($a));
                    if ($a === '') continue;
                    $dsp[$k][$a] = ($dsp[$k][$a] ?? 0) + 1;
                }
            }
        }
    }
    $list = [];
    $urls = [];
    foreach ((array)($res['items'] ?? []) as $r) {
        if (intval($r['IsTeam'] ?? 0)) continue;
        $comp = intval($r['Id'] ?? 0);
        $cat = (string)($r['Cat'] ?? '');
        if ($comp <= 0) continue;
        $k = $comp . '|' . $cat;
        $list[$k] = ['comp' => $comp, 'name' => (string)($r['Name'] ?? ''), 'date' => (string)($r['DFrom'] ?? ''),
            'dis' => (string)($r['ComDisDescr'] ?? ''), 'level' => (string)($r['ComLevelDescr'] ?? ''), 'cat' => $cat,
            'score' => intval($r['QuScore'] ?? 0), 'qrank' => intval($r['QuRnk'] ?? 0), 'rank' => intval($r['Rnk'] ?? 0),
            'won' => intval($wl[$k]['won'] ?? 0), 'lost' => intval($wl[$k]['lost'] ?? 0), 'arrows' => 0, 'ends' => [],
            'disc' => intval($r['ComDis'] ?? 0), 'qspread' => [], 'dspread' => $dsp[$k] ?? []];
        if (intval($r['QuScore'] ?? 0) > 0) {
            $urls['k' . count($urls)] = [$k, TRN_WA_API . 'INDIVIDUALQUALIFICATIONARROWS/?' . http_build_query(['CompId' => $comp, 'Id' => $waId, 'CatCode' => $cat])];
        }
    }
    // The ends, eight calls at a time.
    $bodies = trn_http_many(array_map(function ($u) { return $u[1]; }, $urls));
    foreach ($urls as $uk => $u) {
        $data = json_decode((string)($bodies[$uk] ?? ''), true);
        $items = is_array($data) && isset($data['items']) && is_array($data['items']) && !isset($data['items']['error']) ? $data['items'] : [];
        usort($items, function ($a, $b) { return intval($a['Distance'] ?? 0) <=> intval($b['Distance'] ?? 0); });
        $d = 0;
        foreach ($items as $dist) {
            $ends = (array)($dist['Ends'] ?? []);
            usort($ends, function ($a, $b) { return intval($a['End'] ?? 0) <=> intval($b['End'] ?? 0); });
            $points = [];
            foreach ($ends as $e) {
                $arrows = (array)($e['Arrows'] ?? []);
                if (!$arrows) continue;
                $points[] = array_sum(array_map('trn_wa_arrow_value', $arrows));
                $list[$u[0]]['arrows'] += count($arrows);
                foreach ($arrows as $a) {
                    $a = mb_strtoupper(trim((string)$a));
                    if ($a !== '') $list[$u[0]]['qspread'][$a] = ($list[$u[0]]['qspread'][$a] ?? 0) + 1;
                }
            }
            if ($points) $list[$u[0]]['ends'][++$d] = $points;
        }
    }
    return ['results' => array_values($list)];
}

/**
 * The World Archery athlete linked to an archer of the follow-up, with the copy of their results.
 *
 * @param string $key trn_archer_key().
 * @return array|null ['id', 'name', 'noc', 'updated', 'results']
 */
function trn_wa_athlete($key) {
    $r = safe_fetch(safe_r_sql("SELECT * FROM TrainingWaAthletes WHERE WkKey = " . StrSafe_DB($key)));
    if (!$r) return null;
    $data = json_decode((string)$r->WkData, true);
    return ['id' => intval($r->WkAthlete), 'name' => (string)$r->WkName, 'noc' => (string)$r->WkNoc, 'updated' => (string)$r->WkUpdated,
        'results' => is_array($data) ? (array)($data['results'] ?? []) : []];
}

/**
 * Link an archer of the follow-up to a World Archery athlete (or refresh the link): their results are fetched now.
 *
 * @param string $key
 * @param int $waId
 * @param string $name
 * @param string $noc
 * @return bool False when World Archery cannot be reached (nothing is written).
 */
function trn_wa_athlete_link($key, $waId, $name, $noc) {
    @set_time_limit(120);
    $data = trn_wa_athlete_fetch($waId);
    if ($data === null) return false;
    safe_w_sql("REPLACE INTO TrainingWaAthletes SET WkKey = " . StrSafe_DB(mb_substr($key, 0, 100)) . ", WkAthlete = " . intval($waId)
        . ", WkName = " . StrSafe_DB(mb_substr($name, 0, 100)) . ", WkNoc = " . StrSafe_DB(mb_substr($noc, 0, 5))
        . ", WkData = " . StrSafe_DB(json_encode($data, JSON_UNESCAPED_UNICODE)) . ", WkUpdated = NOW()");
    return true;
}

/**
 * Remove the link of an archer (and the copy of their World Archery results).
 *
 * @param string $key
 */
function trn_wa_athlete_unlink($key) {
    safe_w_sql("DELETE FROM TrainingWaAthletes WHERE WkKey = " . StrSafe_DB($key));
}

/**
 * The World Archery results of an archer as lines of the follow-up (Kind 'wa'), and their ends by line.
 *
 * @param string $key
 * @return array ['lines' => lines like trn_archer_history(), 'ends' => [index of the line => [distance => points per end]]]
 */
function trn_wa_history($key) {
    $a = trn_wa_athlete($key);
    $out = ['lines' => [], 'ends' => []];
    if (!$a) return $out;
    foreach ($a['results'] as $r) {
        $out['lines'][] = ['Kind' => 'wa', 'Tournament' => intval($r['comp']), 'Entry' => 0, 'Code' => 'WA' . intval($r['comp']),
            'Name' => (string)$r['name'], 'Date' => (string)$r['date'], 'Format' => 'World Archery - ' . (string)$r['dis'],
            'TypeName' => '', 'Key' => $key, 'Licence' => '', 'Family' => '', 'Given' => '',
            'Division' => (string)$r['cat'], 'Class' => '', 'Distances' => '', 'Face' => '', 'Sim' => 0,
            'Score' => intval($r['score']), 'Golds' => 0, 'XNine' => 0, 'Arrows' => intval($r['arrows']),
            'QualRank' => intval($r['qrank']), 'Event' => (string)$r['cat'], 'FinalRank' => intval($r['rank']),
            'Won' => intval($r['won']), 'Lost' => intval($r['lost']), 'WaEnds' => (array)$r['ends'],
            'WaDisc' => intval($r['disc'] ?? 0), 'WaQSpread' => (array)($r['qspread'] ?? []), 'WaDSpread' => (array)($r['dspread'] ?? [])];
    }
    return $out;
}
