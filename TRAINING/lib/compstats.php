<?php
/**
 * An archer's statistics on ONE competition or training: points end by end (target by target on
 * a field / 3D course), average arrow, spread of the arrows over the values, success zone,
 * compared with every archer of the competition, the category, or one archer picked.
 *
 * Read from the arrows ianseo keeps (Qualifications.QuD<n>Arrowstring, one letter per arrow, the
 * core's $LetterPoint giving its printed value, its points and its order). On a course
 * (Tournament.ToCategory 4 field, 8 3D) the core stores the arrows BY TARGET, whatever the target
 * the archer started from (Qualification/WriteScoreCard.php): position i is target i + 1.
 *
 * Simulated competitors write their arrows in the same columns, and only those already shown
 * (the pace of the training's archers): they take part in the comparisons as they are.
 *
 * Scores keyed in as totals only leave no arrows: nothing to show end by end (said on the page).
 */

require_once($CFG->DOCUMENT_PATH . 'Common/Lib/ArrTargets.inc.php');

/** Letter of an arrow => [printed value, points, order]. */
function trn_cs_letters() {
    static $map = null;
    if ($map !== null) return $map;
    $map = [];
    foreach (($GLOBALS['LetterPoint'] ?? []) as $l => $v) $map[(string)$l] = [(string)$v['P'], intval($v['N']), intval($v['W'])];
    return $map;
}

/** Columns read for a series of entries. */
function trn_cs_cols() {
    $c = [];
    for ($d = 1; $d <= 8; $d++) $c[] = "QuD{$d}Arrowstring";
    return 'EnId, EnTournament, EnCode, EnFirstName, EnName, EnDivision, EnClass, QuSession, QuTarget, QuScore, QuClRank, '
        . 'DivDescription, ClDescription, ' . implode(', ', $c);
}

/**
 * The entry $enId with what the page needs of its competition, or null.
 *
 * @param int $enId
 * @return object|null
 */
function trn_cs_entry($enId) {
    $r = safe_fetch(safe_r_sql("SELECT " . trn_cs_cols() . ", ToId, ToCode, ToName, ToWhenFrom, ToWhenTo,
            ToNumDist, ToCategory, ToType, ToTypeName, TfName, TfT1, TfT2, TfT3, TfT4, TfT5, TfT6, TfT7, TfT8
        FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        INNER JOIN Tournament ON ToId = EnTournament
        LEFT JOIN TargetFaces ON TfTournament = EnTournament AND TfId = EnTargetFace
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        WHERE EnId = " . intval($enId) . " AND EnAthlete = 1"));
    return $r ?: null;
}

/**
 * Ends and arrows per end of every distance of every session, as the core's score entry reads
 * them: [session][distance] => [ends, arrows per end].
 */
function trn_cs_layout($tourId) {
    $tourId = intval($tourId);
    $out = [];
    $rs = safe_r_sql("SELECT DiSession, DiDistance, DiEnds, DiArrows FROM DistanceInformation
        WHERE DiTournament = $tourId AND DiType = 'Q' AND DiEnds > 0 AND DiArrows > 0");
    while ($r = safe_fetch($rs)) $out[intval($r->DiSession)][intval($r->DiDistance)] = [intval($r->DiEnds), intval($r->DiArrows)];
    return $out;
}

/**
 * One entry read into ends: [distance => ['ends' => [points|null…], 'letters' => [letter => count]]];
 * an end with no arrow is null. Distances never shot are left out.
 */
function trn_cs_parse($row, $nDist, $layout) {
    $L = trn_cs_letters();
    $out = [];
    for ($d = 1; $d <= max(1, min(8, intval($nDist))); $d++) {
        $as = (string)($row->{"QuD{$d}Arrowstring"} ?? '');
        if (trim($as) === '') continue;
        $lay = $layout[intval($row->QuSession)][$d] ?? null;
        if (!$lay) {
            // Not described: ends of 6, which every outdoor round and most others use.
            // bytes: one ASCII letter per arrow
            $lay = [intval(ceil(strlen(rtrim($as)) / 6)), 6];
        }
        list($nEnds, $per) = $lay;
        $ends = [];
        $letters = [];
        for ($e = 0; $e < $nEnds; $e++) {
            // bytes: one ASCII letter per arrow
            $chunk = substr($as, $e * $per, $per);
            $pts = 0; $n = 0;
            // bytes: one ASCII letter per arrow
            for ($i = 0; $i < strlen($chunk); $i++) {
                $c = $chunk[$i];
                if (!isset($L[$c])) continue;
                $pts += $L[$c][1];
                $n++;
                $letters[$c] = ($letters[$c] ?? 0) + 1;
            }
            $ends[] = $n > 0 ? $pts : null;
        }
        $out[$d] = ['ends' => $ends, 'letters' => $letters, 'per' => $per];
    }
    return $out;
}

/**
 * Figures of one shoot or of a group: points per end (the average over the shoots that shot it),
 * average arrow, arrows counted, spread of the arrows by printed value ([v, w = order, p = share %, n = arrows]).
 */
function trn_cs_figures(array $parsed) {
    $L = trn_cs_letters();
    $sum = $cnt = $letters = [];
    foreach ($parsed as $p) {
        foreach ($p as $d => $one) {
            foreach ($one['ends'] as $e => $v) {
                if ($v === null) continue;
                $sum[$d][$e] = ($sum[$d][$e] ?? 0) + $v;
                $cnt[$d][$e] = ($cnt[$d][$e] ?? 0) + 1;
            }
            foreach ($one['letters'] as $c => $n) $letters[$c] = ($letters[$c] ?? 0) + $n;
        }
    }
    $ends = [];
    foreach ($sum as $d => $row) {
        $max = max(array_keys($row));
        for ($e = 0; $e <= $max; $e++) $ends[$d][$e] = isset($row[$e]) ? round($row[$e] / $cnt[$d][$e], 2) : null;
    }
    $arrows = array_sum($letters);
    $points = 0;
    $byValue = [];
    foreach ($letters as $c => $n) {
        $points += $L[$c][1] * $n;
        $k = $L[$c][0];
        if (!isset($byValue[$k])) $byValue[$k] = ['v' => $k, 'w' => $L[$c][2], 'n' => 0];
        $byValue[$k]['w'] = max($byValue[$k]['w'], $L[$c][2]);
        $byValue[$k]['n'] += $n;
    }
    usort($byValue, function ($a, $b) { return $b['w'] - $a['w']; });
    // n: the arrows of that value, shown next to the share in the success zone.
    foreach ($byValue as &$bv) $bv['p'] = $arrows ? round(100 * $bv['n'] / $arrows, 2) : 0;
    unset($bv);
    return ['ends' => $ends, 'avg' => $arrows ? round($points / $arrows, 3) : null, 'arrows' => $arrows,
        'spread' => $byValue, 'count' => count($parsed)];
}

/** Archers of competition $tourId with arrows ($where: more conditions on Entries). */
function trn_cs_entries($tourId, $where = '') {
    $tourId = intval($tourId);
    $have = [];
    // Each arrow string on its own: the core declares QuD5-8Arrowstring with their own collation,
    // a CONCAT of all eight has none and comparing it fails (error 1267).
    for ($d = 1; $d <= 8; $d++) $have[] = "TRIM(QuD{$d}Arrowstring) <> ''";
    $rs = safe_r_sql("SELECT " . trn_cs_cols() . " FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        WHERE EnTournament = $tourId AND EnAthlete = 1 AND (" . implode(' OR ', $have) . ")" . $where . "
        ORDER BY EnDivision, EnClass, EnFirstName, EnName");
    $out = [];
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/** Distances of the entry as labels ("Distance 1 - 70m"), from TournamentDistances. */
function trn_cs_dist_labels($row) {
    $out = [];
    $td = safe_fetch(safe_r_sql("SELECT * FROM TournamentDistances
        WHERE TdTournament = " . intval($row->EnTournament) . " AND " . StrSafe_DB($row->EnDivision . $row->EnClass) . " LIKE TdClasses
        ORDER BY LENGTH(REPLACE(REPLACE(TdClasses, '%', ''), '_', '')) DESC LIMIT 1"));
    for ($d = 1; $d <= 8; $d++) {
        $name = $td ? trim((string)($td->{'Td' . $d} ?? '')) : '';
        $out[$d] = trn_text('CsDistN', $d) . ($name !== '' ? ' - ' . $name : '');
    }
    return $out;
}

/**
 * The face drawn for the success zone, from the core's target type (Targets.TarId) of the face on
 * the first distance with arrows: 'wa' full 10 rings, 'wa5' rings 5-10, 'wa6' rings 6-10, 'tri'
 * triple spot, 'field' 6 rings, '3d' an animal, 'beursault', '' nothing drawn.
 */
function trn_cs_face_kind($row) {
    $cat = intval($row->ToCategory);
    if ($cat === 8) return '3d';
    if (intval($row->ToType) === 50) return 'beursault';
    if (intval($row->ToType) === 48) return '';
    $type = 0;
    for ($d = 1; $d <= 8 && !$type; $d++) {
        if (trim((string)($row->{"QuD{$d}Arrowstring"} ?? '')) !== '') $type = intval($row->{"TfT{$d}"} ?? 0);
    }
    if (!$type) return $cat === 4 ? 'field' : 'wa';
    $name = mb_strtolower((string)($row->TfName ?? ''));
    if (in_array($type, [2, 4], true)) {
        return (strpos($name, 'tri') !== false || strpos($name, 'spot') !== false || $name === '') ? 'tri' : 'wa6';
    }
    if (in_array($type, [9, 30, 32], true)) return 'wa5';
    if (in_array($type, [10, 29, 31], true)) return 'wa6';
    if (in_array($type, [1, 3, 5, 24, 25], true)) return 'wa';
    if ($type === 6) return 'field';
    if (in_array($type, [8, 18, 23], true)) return '3d';
    if ($type === 27) return 'beursault';
    return '';
}

/** One archer of the competition, for the comparison picked on the page. */
function trn_cs_one($tourId, $enId, $nDist, $layout) {
    $rows = trn_cs_entries($tourId, " AND EnId = " . intval($enId));
    if (!$rows) return null;
    $r = $rows[0];
    $f = trn_cs_figures([trn_cs_parse($r, $nDist, $layout)]);
    $f['name'] = trim($r->EnFirstName . ' ' . $r->EnName);
    return $f;
}

/**
 * Face kind of a core target type (Targets.TarId) for the success zone, as trn_cs_face_kind() reads it.
 *
 * @param int $type
 * @param int $category Tournament.ToCategory (4 field, 8 3D).
 * @param int $toType Tournament.ToType (50 beursault, 48 run).
 * @param string $name Name of the face, to tell a triple spot from a reduced face.
 * @return string
 */
function trn_cs_face_of_type($type, $category, $toType, $name = '') {
    $row = (object)['ToCategory' => $category, 'ToType' => $toType, 'TfName' => $name, 'QuD1Arrowstring' => 'x', 'TfT1' => intval($type)];
    return trn_cs_face_kind($row);
}

/**
 * Arrows shot in the individual duels by archers of a competition (match arrows and shoot-offs), as
 * letter counts: [EnId => [letter => count]].
 *
 * @param int $tourId
 * @param string $where More conditions on Finals.
 * @return array
 */
function trn_cs_duel_letters($tourId, $where = '') {
    $L = trn_cs_letters();
    $out = [];
    $rs = safe_r_sql("SELECT FinAthlete, FinArrowstring, FinTiebreak FROM Finals WHERE FinTournament = " . intval($tourId) . " AND FinAthlete > 0" . $where);
    while ($r = safe_fetch($rs)) {
        $s = (string)$r->FinArrowstring . (string)$r->FinTiebreak;
        // bytes: one ASCII letter per arrow
        for ($i = 0; $i < strlen($s); $i++) {
            $c = $s[$i];
            if (!isset($L[$c])) continue;
            $out[intval($r->FinAthlete)][$c] = ($out[intval($r->FinAthlete)][$c] ?? 0) + 1;
        }
    }
    return $out;
}

/**
 * Figures of the duel arrows of a group of archers (trn_cs_duel_letters() entries): the spread of their
 * arrows by value and their average, as trn_cs_figures() gives them.
 *
 * @param array $letterSets List of [letter => count].
 * @return array
 */
function trn_cs_duel_figures(array $letterSets) {
    $parsed = [];
    foreach ($letterSets as $l) $parsed[] = [1 => ['ends' => [], 'letters' => $l, 'per' => 1]];
    return trn_cs_figures($parsed);
}

/**
 * Face of the duels of an archer: the target type of the final phases of their individual event.
 *
 * @param object $row trn_cs_entry() row.
 * @return string
 */
function trn_cs_duel_face($row) {
    $t = safe_fetch(safe_r_sql("SELECT EvFinalTargetType FROM Individuals INNER JOIN Events ON EvTournament = IndTournament AND EvCode = IndEvent AND EvTeamEvent = 0
        WHERE IndId = " . intval($row->EnId) . " AND IndTournament = " . intval($row->EnTournament) . " AND EvFinalFirstPhase > 0 LIMIT 1"));
    return $t ? trn_cs_face_of_type(intval($t->EvFinalTargetType), intval($row->ToCategory), intval($row->ToType)) : trn_cs_face_kind($row);
}

/**
 * Spread of the arrows from counts by printed value ("X", "10", "M"…), ordered as the core orders the values
 * ($LetterPoint), for arrows read elsewhere (World Archery): [{v, w, n, p}].
 *
 * @param array $counts Printed value => arrows.
 * @return array
 */
function trn_cs_spread_from_counts(array $counts) {
    $order = [];
    foreach (trn_cs_letters() as $l) $order[$l[0]] = max($order[$l[0]] ?? 0, $l[2]);
    $total = array_sum($counts);
    $out = [];
    foreach ($counts as $v => $n) {
        $v = (string)$v;
        $out[] = ['v' => $v, 'w' => $order[$v] ?? (ctype_digit($v) ? intval($v) * 10 : 0), 'n' => intval($n), 'p' => $total ? round(100 * $n / $total, 2) : 0];
    }
    usort($out, function ($a, $b) { return $b['w'] - $a['w']; });
    return $out;
}

/**
 * Face kind of a World Archery result, from its discipline (ComDis: 1 outdoor, 2 indoor, 3 field, 4 3D) and
 * category: outdoor compound on the reduced 80 cm face, indoor on the triple spot.
 *
 * @param int $disc
 * @param string $cat Such as RM, CW, BU21M.
 * @return string
 */
function trn_cs_wa_face($disc, $cat) {
    if ($disc === 2) return 'tri';
    if ($disc === 3) return 'field';
    if ($disc === 4) return '3d';
    // bytes: a World Archery category code is ASCII.
    return strtoupper(substr((string)$cat, 0, 1)) === 'C' ? 'wa5' : 'wa';
}
