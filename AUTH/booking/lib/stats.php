<?php
/**
 * booking/lib/stats.php — the archer's statistics.
 *
 * Every shot of the archer's licence on THIS server, and those of the federation record they
 * imported (lib/palmares.php), sorted by discipline and by combination — bow, distance, target
 * face or peg — since scores shot at different distances or on different faces do not compare;
 * and the national distinctions they earn (lib/distinctions.php).
 *
 * Read only. Left out: competitions that are not official (bk_official_only, lib/ffta-event.php),
 * those with "No publication" (level 1, private to the organiser) and those not started yet. A
 * "shot" is one official round: a 25 m + 18 m competition gives two, and so does a youth national or
 * a championship ranked on two rounds (bk_stats_groups).
 */
require_once __DIR__ . '/distinctions.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/ffta-event.php';   // official competitions
require_once __DIR__ . '/palmares.php';
require_once __DIR__ . '/wahistory.php';
require_once __DIR__ . '/wadist.php';

/** Disciplines of the statistics, in display order. */
function bk_stats_disc_keys()
{
    return array('indoor', 'outdoor_int', 'outdoor_nat', 'outdoor_1440', 'field', '3d', 'nature', 'beursault', 'run', 'other');
}

/** Calendar discipline of a statistics discipline, for its picture (bk_disc_icon). */
function bk_stats_icon_key($disc)
{
    $m = array('indoor' => 'salle', 'outdoor_int' => 'ext', 'outdoor_nat' => 'ext', 'outdoor_1440' => 'ext', 'field' => 'campagne',
               '3d' => '3d', 'nature' => 'nature', 'beursault' => 'beursault', 'run' => 'run');
    return $m[$disc] ?? 'ext';
}

/**
 * Age class and sex of a class code of the federation's set: S1H → ['age' => 'S1', 'sex' => 'M',
 * 'nat' => false]. M / W are the national-distance classes (S1M, U18W), H / F the international
 * ones. Null for anything else (discovery, arrow and feather tests, officials).
 */
function bk_stats_class($cls)
{
    if (!preg_match('/^(U11|U13|U15|U18|U21|S1|S2|S3)([HFMW])$/', (string) $cls, $m)) return null;
    return array('age' => $m[1], 'sex' => in_array($m[2], array('H', 'M'), true) ? 'M' : 'F',
                 'nat' => in_array($m[2], array('M', 'W'), true));
}

/** Federation season of a date (it starts on 1 September and bears the next year's number). */
function bk_stats_season($date)
{
    if (!preg_match('/^(\d{4})-(\d{2})/', (string) $date, $m)) return 0;
    return intval($m[2]) >= 9 ? intval($m[1]) + 1 : intval($m[1]);
}

/**
 * Discipline of one round. $max = the round's maximum score: the badges count full rounds only
 * (60 arrows indoors, 72 outdoors, 144 for a 1440), anything else (a mixed-team trophy over 36
 * arrows…) is "other".
 */
function bk_stats_disc($r, $cls, $max)
{
    $type = intval($r->ToType);
    // The 1440 round (four distances, 144 arrows): what the World Archery Star awards read. The
    // federation's set has no 1440: such a competition uses the international classes.
    if ($type === 1 && $max === 1440) return 'outdoor_1440';
    if (!$cls) return 'other';
    if (in_array($type, array(6, 7, 8), true)) return $max === 600 ? 'indoor' : 'other';
    if (in_array($type, array(1, 2, 3, 4, 5), true)) {
        if ($type !== 3 || $max !== 720) return 'other';
        return $cls['nat'] ? 'outdoor_nat' : 'outdoor_int';
    }
    $map = array('campagne' => 'field', '3d' => '3d', 'nature' => 'nature', 'beursault' => 'beursault', 'run' => 'run');
    $d = bk_comp_discipline($type, (string) $r->ToTypeSubRule, (string) $r->ToTypeName);
    return $map[$d['key']] ?? 'other';
}

/**
 * Maximum score of one official round of a discipline, what the national distinctions are written
 * for; 0 when there is none to hold to.
 */
function bk_stats_official_max($disc)
{
    $m = array('indoor' => 600, 'outdoor_int' => 720, 'outdoor_nat' => 720, 'outdoor_1440' => 1440,
               'field' => 432, '3d' => 528, 'nature' => 735);
    return $m[$disc] ?? 0;
}

/** Metres of distance $d of an entry: the figure entered, else the one its label starts with ("60m-3"). */
function bk_stats_metres($r, $d)
{
    $m = intval($r->{'TdDist' . $d});
    if ($m <= 0 && preg_match('/^(\d+)\s*m/i', (string) $r->{'Td' . $d}, $mm)) $m = intval($mm[1]);
    return $m;
}

/**
 * Distances of each official round of an entry: [[1, 2], [3, 4]]… The federation ranks its youth
 * nationals and some championships on the sum of two official rounds, entered as extra distances of
 * one competition (four of 36 arrows outdoors, two courses in field and 3D): each round counts on
 * its own. Only what makes whole official rounds is cut, the two distances of a round being the same
 * one in metres: a 1440 (90, 70, 50, 30 m) or any other format stays in one piece.
 */
function bk_stats_groups($r)
{
    $nd = max(1, min(8, intval($r->ToNumDist)));
    $type = intval($r->ToType);
    if ($type === 8 && $nd >= 4) return array(array(1, 2), array(3, 4));
    $whole = array(range(1, $nd));
    $target = in_array($type, array(3, 6, 7), true);
    if ($target) $round = $type === 3 ? 720 : 600;
    elseif (in_array($type, array(1, 2, 4, 5), true)) return $whole;
    else $round = bk_stats_official_max(bk_stats_disc($r, bk_stats_class($r->EnClass), 0));
    $one = intval($r->ToMaxDistScore);
    if ($round <= 0 || $one <= 0 || $round % $one !== 0) return $whole;
    $per = intdiv($round, $one);
    if ($nd <= $per || $nd % $per !== 0) return $whole;
    $groups = array_chunk(range(1, $nd), $per);
    $any = false;
    foreach ($groups as $i => $g) {
        $shot = false;
        foreach ($g as $d) if (intval($r->{'QuD' . $d . 'Score'}) > 0) $shot = true;
        $any = $any || $shot;
        if (!$target || (!$shot && $i > 0)) continue;
        $m = array_unique(array_map(function ($d) use ($r) { return bk_stats_metres($r, $d); }, $g));
        if (count($m) !== 1 || reset($m) <= 0) return $whole;
    }
    // Keyed in as a total only: nothing says which round scored what.
    if (!$any && intval($r->QuScore) > 0 && empty($r->BkNoScore)) return $whole;
    return $groups;
}

/** Was this round really shot? False for a competition of matches only (bk_stats_flag_no_score). */
function bk_stats_shot(array $r)
{
    return $r['shot'] ?? true;
}

/** "Round 2", "Course 2" when the competition counts several rounds of one combination, else ''. */
function bk_stats_part(array $r)
{
    if (empty($r['part'])) return '';
    return bk_t(in_array($r['disc'], array('field', '3d', 'nature'), true) ? 'CsTabCourse' : 'StatPart', $r['part']);
}

/** Name of the competition of a round, with its part when it counts several. */
function bk_stats_round_name(array $r)
{
    $p = bk_stats_part($r);
    return $r['name'] . ($p !== '' ? ' · ' . $p : '');
}

/** Name of the line of a round in the history of its combination (public/stats-detail.php). */
function bk_stats_row_id(array $r)
{
    return 'r' . hash('crc32b', $r['date'] . '|' . bk_stats_round_name($r) . '|' . $r['score']);
}

/** Statistics page of the competition of a round (public/stats-comp.php), '' when only its score is known. */
function bk_stats_comp_url(array $r)
{
    if (!empty($r['enid'])) return bk_public_url('stats-comp.php?e=' . intval($r['enid']));
    return empty($r['wa']) ? '' : bk_wh_stats_url($r['wa']['comp'], $r['wa']['cat']);
}

/** Ends and arrows of each distance, per competition and departure: [tour][session][distance]. */
function bk_stats_distinfo(array $tourIds)
{
    $out = array();
    $ids = array_filter(array_map('intval', $tourIds));
    if (!$ids) return $out;
    $rs = safe_r_sql("SELECT DiTournament, DiSession, DiDistance, DiEnds, DiArrows FROM DistanceInformation
        WHERE DiType = 'Q' AND DiTournament IN (" . implode(',', $ids) . ")");
    while ($d = safe_fetch($rs)) {
        $out[intval($d->DiTournament)][intval($d->DiSession)][intval($d->DiDistance)] = array(intval($d->DiEnds), intval($d->DiArrows));
    }
    return $out;
}

/**
 * Most points one arrow can score, by ianseo type: estimates the arrows of a finished round when
 * the competition has no ends × arrows (DistanceInformation). Field 6, 3D 11, Beursault 4,
 * nature 17.5 (two arrows per target, 20 then 15 at best), target archery 10.
 */
function bk_stats_arrow_max($type)
{
    $m = array(9 => 6, 11 => 11, 50 => 4, 51 => 17.5);
    return $m[intval($type)] ?? 10;
}

/**
 * Entries of a licence in the official competitions, with what a round needs, oldest first.
 * $upcoming = false: competitions already started and published (not level 1, private to the
 * organiser); true: those not over, whatever their publication — the archer is registered, they
 * know them.
 */
function bk_stats_entries($licence, $upcoming = false)
{
    $sel = array();
    for ($d = 1; $d <= 8; $d++) $sel[] = "QuD{$d}Score, QuD{$d}Hits, Td{$d}, TdDist{$d}, TfW{$d}, TfT{$d}";
    // Distances by category: the same LIKE match as the core (Common/Lib/Fun_Scheduler.php).
    $rs = safe_r_sql("SELECT ToId, ToCode, ToName, ToWhere, ToWhenFrom, ToWhenTo, ToType, ToTypeName, ToTypeSubRule,
                ToNumDist, ToMaxDistScore, EnId, EnDivision, EnClass, EnSex, DivDescription, ClDescription,
                QuSession, QuScore, QuHits, QuClRank, QuIrmType, QuArrow, QuD1Arrowstring, TdClasses, TfName, BcOfficial, " . implode(', ', $sel) . "
        FROM Entries
        INNER JOIN Tournament ON ToId = EnTournament
        /* Qualifications is 1:1 with Entries (the core repairs the relation at the top of
           Partecipants/index.php) → INNER JOIN, never LEFT + IS NULL. */
        INNER JOIN Qualifications ON QuId = EnId
        LEFT JOIN Divisions ON DivTournament = ToId AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = ToId AND ClId = EnClass
        LEFT JOIN BookingCompetitions ON BcTournament = ToId
        LEFT JOIN TournamentDistances ON TdTournament = ToId AND TdType = ToType
             AND CONCAT(TRIM(EnDivision), TRIM(EnClass)) LIKE TdClasses
        LEFT JOIN TargetFaces ON TfTournament = ToId AND TfId = EnTargetFace
        WHERE EnCode = " . StrSafe_DB($licence) . " AND EnAthlete = 1"
          . ($upcoming ? '' : " AND COALESCE(BcPublishLevel, 2) <> 1") . "
        ORDER BY ToWhenFrom, ToId, EnId");

    $today = bk_today();
    $rows = array();
    while ($r = safe_fetch($rs)) {
        // Server-zone date, compared as strings.
        $from = substr((string) $r->ToWhenFrom, 0, 10); $to = substr((string) $r->ToWhenTo, 0, 10);   // bytes: ASCII dates
        if ($upcoming ? $to < $today : $from > $today) continue;
        // Two distance patterns may match one category: keep the most specific.
        $spec = strlen(str_replace(array('%', '_'), '', (string) $r->TdClasses));   // bytes: ASCII pattern
        $id = intval($r->EnId);
        if (!isset($rows[$id]) || $spec > $rows[$id][0]) $rows[$id] = array($spec, $r);
    }
    $rows = bk_official_only(array_map(function ($x) { return $x[1]; }, array_values($rows)));
    if (!$upcoming) bk_stats_flag_no_score($rows);
    return $rows;
}

/**
 * Marks (BkNoScore) the entries of a competition of matches only: the DR and D2 finals have no
 * qualification, their fictitious ranking comes from a score of 1, or from the arrows declared shot
 * with no score. The archer was there (the competition counts, it shows in their history) but there
 * is no score nor arrow to read. A score of 0 says so only when nobody of the division has one:
 * otherwise the archer did not shoot.
 */
function bk_stats_flag_no_score(array $rows)
{
    $ask = array();
    foreach ($rows as $r) {
        if (trim((string) $r->QuD1Arrowstring) !== '' || intval($r->QuIrmType) > 0) continue;
        if (intval($r->QuScore) === 1) $r->BkNoScore = true;
        elseif (intval($r->QuScore) === 0 && intval($r->QuHits) > 0) $ask[intval($r->ToId)][] = $r;
    }
    if (!$ask) return;
    $scored = array();
    $rs = safe_r_sql("SELECT DISTINCT EnTournament, EnDivision FROM Entries
        INNER JOIN Qualifications ON QuId = EnId
        WHERE EnTournament IN (" . implode(',', array_keys($ask)) . ") AND EnAthlete = 1 AND QuScore > 1");
    while ($s = safe_fetch($rs)) $scored[intval($s->EnTournament) . '|' . $s->EnDivision] = true;
    foreach ($ask as $tour => $list) {
        foreach ($list as $r) if (!isset($scored[$tour . '|' . $r->EnDivision])) $r->BkNoScore = true;
    }
}

/**
 * Rounds of one entry (bk_stats_entries): one, or one per official round (bk_stats_groups; a
 * 25 m + 18 m competition is two separate indoor rounds). $info = bk_stats_distinfo(). Rounds not
 * shot (score 0) are left out, unless $all (a registration to come).
 */
function bk_stats_entry_rounds($r, array $info, $all = false)
{
    $out = array();
    $groups = bk_stats_groups($r);
    $two = intval($r->ToType) === 8 && count($groups) > 1;   // two distances, two combinations
    $noScore = !empty($r->BkNoScore);
    $cls = bk_stats_class($r->EnClass);
    $perArrow = bk_stats_arrow_max($r->ToType);
    foreach ($groups as $g) {
        $score = 0; $complete = true; $best1 = 0; $planned = 0; $hits = 0; $walkFull = 0;
        foreach ($g as $d) {
            $s = intval($r->{'QuD' . $d . 'Score'});
            $score += $s;
            $best1 = max($best1, $s);
            // Complete = every distance shot in full. Under a tenth of its maximum, a distance is
            // an unfinished entry or a test (a real 36-arrow distance scores more than 36).
            if ($s <= 0 || $s < intval($r->ToMaxDistScore) / 10) $complete = false;
            $di = $info[intval($r->ToId)][intval($r->QuSession)][$d] ?? null;
            // Arrows of the distance: as planned by the organiser, or estimated from its maximum.
            $arr = $di ? $di[0] * $di[1] : intval(round(intval($r->ToMaxDistScore) / $perArrow));
            $planned += $arr;
            // Arrows counted (scored arrow by arrow) but fewer than planned: the round is not over.
            $h = intval($r->{'QuD' . $d . 'Hits'});
            $hits += $h;
            if ($h > 0 && $h < $arr) $complete = false;
            $m = bk_stats_metres($r, $d);
            // Walked to the target and back after each end (3 arrows indoors, 6 outdoors when unknown).
            $ends = $di ? $di[0] : intval(ceil($arr / (in_array(intval($r->ToType), array(6, 7, 8), true) ? 3 : 6)));
            $walkFull += $ends * 2 * $m;
        }
        // Scores keyed in as a total only: nothing per distance, the total is the round.
        if ($score === 0 && count($groups) === 1 && intval($r->QuScore) > 0) {
            $score = intval($r->QuScore); $best1 = 0;
            $complete = $score >= count($g) * intval($r->ToMaxDistScore) / 10;
        }
        if ($noScore) {
            if ($out) break;   // one line for the competition
            $score = 0; $best1 = 0; $hits = 0;
        } elseif ($score <= 0 && (!$all || ($out && !$two))) {
            continue;   // did not shoot
        }
        if (intval($r->QuIrmType) > 0 || $score <= 0) $complete = false;

        $first = $g[0];
        $max = count($g) * intval($r->ToMaxDistScore);
        $disc = bk_stats_disc($r, $cls, $max);
        // Face of the second round: that of the first one when the organiser set only two distances.
        $fd = !$two && intval($r->{'TfW' . $first}) <= 0 ? $groups[0][0] : $first;
        $dist = bk_stats_metres($r, $first);
        if (in_array($disc, array('field', '3d', 'nature'), true)) { $dist = 0; $walkFull = 0; }   // pegs, not one distance
        $faceW = intval($r->{'TfW' . $fd});
        $peg = in_array(intval($r->{'TfT' . $fd}), array(6, 8, 33), true) || stripos((string) $r->TfName, 'piquet') === 0;
        if ($peg) {
            // bytes: a hash of the face name, used as an ASCII key
            $faceKey = 'p' . substr(md5(mb_strtolower(trim((string) $r->TfName), 'UTF-8')), 0, 6);
            $faceLabel = trim((string) $r->TfName);
        } elseif ($disc === 'beursault' || $faceW <= 0) {
            $faceKey = ''; $faceLabel = '';
        } else {
            $faceKey = (string) $faceW; $faceLabel = $faceW . ' cm';
        }
        $off = bk_stats_official_max($disc);
        if ($off > 0 && $max > $off) {
            // Several courses keyed in as one total: not to compare with one course.
            $faceKey .= 'x'; $faceLabel = trim($faceLabel . ' · ' . bk_t('PalCourses', intdiv($max, $off)), ' ·');
        }
        $honours = null;
        if ($disc === 'beursault') {
            // Honours = arrows in the scoring zones. The core's Beursault entry
            // (Modules/Sets/FR/Modules/Bslt) keeps their count in QuArrow; scored arrow by arrow,
            // a miss is "A" in the arrow string and a hit any other letter (Targets 27: B-E = 1-4).
            if (intval($r->QuArrow) > 0) {
                $honours = intval($r->QuArrow);
            } else {
                $as = rtrim((string) $r->QuD1Arrowstring);
                if ($as !== '') $honours = strlen(str_replace(array('A', ' '), '', $as));   // bytes: ASCII arrow string
            }
        }
        // Arrows shot: all those planned once the round is finished, those counted otherwise.
        $arrows = $complete ? $planned : min($hits, $planned);
        $bow = (string) $r->EnDivision;
        $out[] = array(
            'tour' => intval($r->ToId), 'enid' => intval($r->EnId), 'code' => (string) $r->ToCode, 'name' => (string) $r->ToName,
            // Distances of the entry this round is made of (lib/endstats.php reads their arrows).
            'dists' => $g, 'split' => count($groups) > 1,
            'where' => (string) $r->ToWhere, 'date' => substr((string) $r->ToWhenFrom, 0, 10),   // bytes: ASCII date
            'dateTo' => substr((string) $r->ToWhenTo, 0, 10),   // bytes: ASCII date
            'disc' => $disc, 'bow' => $bow, 'bowName' => (string) ($r->DivDescription ?: $bow),
            'cls' => (string) $r->EnClass, 'clsName' => (string) ($r->ClDescription ?: $r->EnClass),
            // Sex of the class, else of the entry (a 1440 with the international classes).
            'age' => $cls['age'] ?? '', 'sex' => $cls['sex'] ?? (intval($r->EnSex) === 1 ? 'F' : 'M'),
            'dist' => $dist, 'distText' => $dist > 0 ? $dist . 'm' : '',
            'faceW' => $faceW, 'faceKey' => $faceKey, 'faceLabel' => $faceLabel,
            // A triple face (TrgIndSmall / TrgCOIndSmall): what the 18 m stars accept besides the 40 cm face.
            'trispot' => in_array(intval($r->{'TfT' . $fd}), array(2, 4), true),
            'combo' => $disc . '|' . $bow . '|' . $dist . '|' . $faceKey,
            'score' => $score, 'max' => $max, 'best1' => count($g) > 1 ? $best1 : 0,
            'complete' => $complete, 'rank' => count($groups) === 1 && !$noScore ? intval($r->QuClRank) : 0,
            'arrows' => $arrows, 'walk' => $planned > 0 ? intval(round($walkFull * $arrows / $planned)) : 0,
            'honours' => $honours, 'shot' => !$noScore,
            // The entry's duels go with one round only (lib/endstats.php).
            'duels' => !$two,
            // Shot on this server (lib/palmares.php gives 'pal' rounds the same keys).
            'src' => 'local', 'conf' => 'exact', 'official' => true, 'badge' => true,
        );
    }
    if ($two || count($groups) < 2) return $out;
    // Ranked on the sum of its rounds: the rank is that of a round only when it was shot alone.
    $n = count($out);
    if ($n === 1) {
        $out[0]['rank'] = $noScore ? 0 : intval($r->QuClRank);
        return $out;
    }
    $sum = array_sum(array_column($out, 'score'));
    foreach ($out as $i => $x) {
        $out[$i]['part'] = $i + 1;
        $out[$i]['total'] = $sum;   // what the federation record or World Archery may give instead
        $out[$i]['duels'] = $i === $n - 1;
    }
    // Field: World Archery has an Arrowhead of its own for two courses (48 targets), lib/wadist.php.
    if ($n === 2 && $out[0]['disc'] === 'field' && $out[0]['complete'] && $out[1]['complete']) {
        $out[1]['both'] = array('score' => $sum, 'max' => $out[0]['max'] + $out[1]['max']);
    }
    return $out;
}

/**
 * Every round of a licence shot on this server, oldest first (competitions started and published).
 * $own = true: without the competitions brought back from a results file.
 */
function bk_stats_local_rounds($licence, $own = false)
{
    $rows = bk_stats_entries($licence);
    if ($own && $rows) {
        $files = bk_stats_from_file(array_map(function ($r) { return $r->ToId; }, $rows));
        $rows = array_filter($rows, function ($r) use ($files) { return !isset($files[intval($r->ToId)]); });
    }
    $info = bk_stats_distinfo(array_map(function ($r) { return $r->ToId; }, $rows));
    $out = array();
    foreach ($rows as $r) $out = array_merge($out, bk_stats_entry_rounds($r, $info));
    return $out;
}

/**
 * Among these competitions, those created from a results file or a backup by the IMPORT_FFTA
 * module: [ToId => true]. The mark is a core setting of the competition: nothing of that module is
 * needed here, and it follows the competition from one server to another.
 */
function bk_stats_from_file(array $tourIds)
{
    $out = array();
    $ids = array_unique(array_filter(array_map('intval', $tourIds)));
    if (!$ids) return $out;
    $rs = safe_r_sql("SELECT MpTournament FROM ModulesParameters
        WHERE MpModule = 'IMPORT_FFTA' AND MpParameter = 'Source' AND MpTournament IN (" . implode(',', $ids) . ")");
    while ($r = safe_fetch($rs)) $out[intval($r->MpTournament)] = true;
    return $out;
}

/**
 * Rounds of this server, without those the archer's own federation record replaces: a competition
 * brought back from a results file gives way to it, one run on this server never does. Each round of
 * the record stands for one round of the same days and discipline: the same score first (or the
 * total of an entry), then any other. What the record does not have stays.
 * $files = bk_stats_from_file().
 */
function bk_stats_record_first(array $local, array $pal, array $files)
{
    // The lines of the record which are competitions run here replace nothing.
    $here = bk_pal_local_keys(array_filter($local, function ($r) use ($files) { return !isset($files[$r['tour']]); }));
    $pal = array_filter($pal, function ($p) use ($here) { return !isset($here[$p['date'] . '|' . $p['score']]); });
    $family = function ($r) { return explode('_', $r['disc'])[0]; };   // outdoor_int and outdoor_nat are one day of shooting
    $entries = array();
    foreach ($local as $i => $r) if (isset($files[$r['tour']])) $entries[$r['enid']][] = $i;
    foreach (array(true, false) as $same) {
        foreach ($entries as $e => $list) {
            foreach ($list as $n => $i) {
                $r = $local[$i];
                foreach ($pal as $k => $p) {
                    if ($p['date'] < $r['date'] || $p['date'] > $r['dateTo']) continue;
                    $all = $same && !empty($r['total']) && $p['score'] === $r['total'];
                    // The same score needs no more: the record of a para archer has no discipline.
                    if (!$all && ($same ? $p['score'] !== $r['score'] : $family($p) !== $family($r))) continue;
                    unset($pal[$k]);
                    foreach ($all ? $list : array($n => $i) as $m => $x) unset($local[$x], $entries[$e][$m]);
                    if ($all) continue 3;
                    break;
                }
            }
        }
    }
    return array_values($local);
}

/**
 * [rounds of this server, rounds of the federation record not already among them] (same day and
 * same score = the same shoot): what World Archery results are compared with.
 */
function bk_stats_base_rounds($licence)
{
    $pal = bk_pal_rounds($licence);
    $out = bk_stats_local_rounds($licence);
    $files = $pal ? bk_stats_from_file(array_column($out, 'tour')) : array();
    if ($files) $out = bk_stats_record_first($out, $pal, $files);
    $known = bk_pal_local_keys($out);
    $pal = array_values(array_filter($pal, function ($r) use ($known) {
        return !isset($known[$r['date'] . '|' . $r['score']]);
    }));
    return array($out, $pal);
}

/**
 * Every round of a licence, oldest first: those shot on this server, and those of the
 * federation record the archer imported (lib/palmares.php) — but for a day and a score already
 * here: a competition of this server is never counted twice, and its own figures (distance,
 * face, arrows) are the precise ones, unless it was only brought back from a results file
 * (bk_stats_record_first) — then the World Archery results placed by a rule (lib/wahistory.php),
 * merged the same way.
 */
function bk_stats_rounds($licence)
{
    static $cache = array();
    if (isset($cache[$licence])) return $cache[$licence];
    list($out, $pal) = bk_stats_base_rounds($licence);
    $n = count($out) + count($pal);
    // World Archery (lib/wahistory.php): a shoot already here is not counted twice.
    list($out, ) = bk_wh_merge(array_merge($out, $pal), $licence);
    if ($pal || count($out) > $n) {
        // Stable: rounds of one day keep their order.
        $i = 0;
        foreach ($out as &$r) $r['_i'] = $i++;
        unset($r);
        usort($out, function ($a, $b) { return strcmp($a['date'], $b['date']) ?: $a['_i'] - $b['_i']; });
        foreach ($out as &$r) unset($r['_i']);
        unset($r);
    }
    return $cache[$licence] = $out;
}

/**
 * Distinction context of the archer's next competition (not over, the one under way included):
 * ['ctx', 'round'] from the first of its entries that can earn one, or null — no registration,
 * or a discipline, bow or class without national distinction.
 */
function bk_stats_upcoming_ctx($licence)
{
    $rows = bk_stats_entries($licence, true);
    if (!$rows) return null;
    $tour = intval($rows[0]->ToId);
    $rows = array_values(array_filter($rows, function ($r) use ($tour) { return intval($r->ToId) === $tour; }));
    $info = bk_stats_distinfo(array($tour));
    foreach ($rows as $r) {
        foreach (bk_stats_entry_rounds($r, $info, true) as $x) {
            if ($ctx = bk_stats_round_ctx($x)) return array('ctx' => $ctx, 'round' => $x);
        }
    }
    return null;
}

/**
 * Rounds grouped by discipline then combination, most recent activity first:
 * [disc => [combo => ['key', 'disc', 'bow', 'bowName', 'dist', 'faceLabel', 'rounds' => [...]]]].
 */
function bk_stats_combos(array $rounds)
{
    $out = array();
    foreach ($rounds as $r) {
        $c = &$out[$r['disc']][$r['combo']];
        if (!$c) $c = array('key' => $r['combo'], 'disc' => $r['disc'], 'bow' => $r['bow'], 'rounds' => array());
        // The latest names win (a division renamed, a face relabelled), those of this server first:
        // a World Archery result has no division of its own.
        if (($r['src'] ?? '') !== 'wa' || empty($c['bowName'])) {
            $c['bowName'] = $r['bowName']; $c['dist'] = $r['dist']; $c['faceLabel'] = $r['faceLabel'];
        }
        $c['rounds'][] = $r;
        unset($c);
    }
    $last = function ($c) { return end($c['rounds'])['date']; };
    foreach ($out as $d => $combos) {
        uasort($combos, function ($a, $b) use ($last) { return strcmp($last($b), $last($a)); });
        $out[$d] = $combos;
    }
    uksort($out, function ($a, $b) use ($out, $last) {
        $la = max(array_map($last, $out[$a])); $lb = max(array_map($last, $out[$b]));
        return strcmp($lb, $la) ?: array_search($a, bk_stats_disc_keys()) - array_search($b, bk_stats_disc_keys());
    });
    return $out;
}

/** Best complete round of a list (the earliest on a tie: the record was set then), or null. */
function bk_stats_best(array $rounds)
{
    $best = null;
    foreach ($rounds as $r) if ($r['complete'] && (!$best || $r['score'] > $best['score'])) $best = $r;
    return $best;
}

/** Key of a distinction context. */
function bk_stats_ctx_key(array $ctx)
{
    return $ctx['disc'] . '|' . $ctx['set'] . '|' . $ctx['col'] . '|' . $ctx['text'];
}

/** Distinction context of a round (complete or not), or null. */
function bk_stats_round_ctx(array $r)
{
    return $r['age'] !== '' ? bk_dist_context($r['disc'], $r['bow'], $r['age'], $r['distText']) : null;
}

/**
 * Distinctions earned, per context, from complete rounds in date order. A level is earned by the
 * first round reaching its threshold where the level is open (age class, target face:
 * bk_dist_level_open); reaching a level directly earns the ones below it too. Returns
 * [ctxKey => ['ctx', 'measure', 'ladder', 'earned' => [level => round], 'bestFor' => [level =>
 * best value where the level is open], 'age' => age class of the latest round, 'next']].
 */
function bk_stats_badges(array $rounds)
{
    $out = array();
    foreach ($rounds as $r) {
        // An imported round counts only when official and placed for sure (lib/palmares.php).
        // Nor a total of several courses: the thresholds are those of one official round.
        $off = bk_stats_official_max($r['disc']);
        if ($off > 0 && $r['max'] > $off) continue;
        if (!$r['complete'] || empty($r['badge']) || !($ctx = bk_stats_round_ctx($r))) continue;
        $k = bk_stats_ctx_key($ctx);
        if (!isset($out[$k])) {
            $out[$k] = array('ctx' => $ctx, 'measure' => bk_dist_measure($ctx), 'ladder' => bk_dist_ladder($ctx),
                             'earned' => array(), 'bestFor' => array());
        }
        $out[$k]['age'] = $r['age'];
        $v = $out[$k]['measure'] === 'honours' ? $r['honours'] : $r['score'];
        if ($v === null) continue;
        foreach ($out[$k]['ladder'] as $lv) {
            if (!bk_dist_level_open($lv, $r['age'], $r['faceW'], !empty($r['trispot']))) continue;
            $out[$k]['bestFor'][$lv['id']] = max($out[$k]['bestFor'][$lv['id']] ?? 0, $v);
            if (!isset($out[$k]['earned'][$lv['id']]) && $v >= $lv['score']) $out[$k]['earned'][$lv['id']] = $r;
        }
    }
    foreach ($out as $k => $b) $out[$k]['next'] = bk_stats_next_of($b, $b['age']);
    return $out;
}

/**
 * Next level to reach in a context entry for an archer of this age class: the first not earned
 * and open to the class, or null (all earned, or the next ones closed to the class).
 */
function bk_stats_next_of(array $b, $age)
{
    foreach ($b['ladder'] as $lv) {
        if (!isset($b['earned'][$lv['id']]) && bk_dist_level_for_age($lv, $age)) return $lv;
    }
    return null;
}

/** First level of a context entry not earned and closed to this age class, or null. */
function bk_stats_closed_of(array $b, $age)
{
    foreach ($b['ladder'] as $lv) {
        if (!isset($b['earned'][$lv['id']]) && !bk_dist_level_for_age($lv, $age)) return $lv;
    }
    return null;
}

/** Highest level earned in a context entry of bk_stats_badges(), or null. */
function bk_stats_top(array $b)
{
    $top = null;
    foreach ($b['ladder'] as $lv) if (isset($b['earned'][$lv['id']])) $top = $lv;
    return $top;
}

/**
 * Entry of bk_stats_badges() for a context, one with nothing earned when none was reached yet;
 * $age = the archer's age class now (the next competition's), when it may differ from that of
 * the latest round (a new season).
 */
function bk_stats_ctx_badges(array $ctx, array $badges, $age = null)
{
    $b = $badges[bk_stats_ctx_key($ctx)] ?? array('ctx' => $ctx, 'measure' => bk_dist_measure($ctx),
        'ladder' => bk_dist_ladder($ctx), 'earned' => array(), 'bestFor' => array(), 'age' => '');
    if ($age !== null) $b['age'] = $age;
    $b['next'] = bk_stats_next_of($b, $b['age']);
    return $b;
}

/** Context entry of a combination: that of its latest round, or null. */
function bk_stats_combo_badges(array $combo, array $badges)
{
    $last = end($combo['rounds']);
    $ctx = bk_stats_round_ctx($last);
    return $ctx ? bk_stats_ctx_badges($ctx, $badges, $last['age']) : null;
}

/**
 * The next distinction of a context entry: its picture, name, score to reach and what else it
 * requires, the bar of the best score so far, how much is missing — or that every one is earned,
 * or that the next ones open to other age classes only. $base = address of booking/public/,
 * $h = height of the picture.
 */
function bk_stats_next_html(array $b, $base, $h = 80)
{
    if (!$b['next']) {
        $closed = bk_stats_closed_of($b, $b['age']);
        return '<p class="bk-sx-msg">' . bk_e($closed
            ? bk_t('StatNextClosed', array('name' => bk_t('DistLvl' . $closed['id']), 'ages' => implode(', ', $closed['ages']), 'age' => $b['age']))
            : bk_t('StatAllEarned')) . '</p>';
    }
    $nx = $b['next'];
    $honours = $b['measure'] === 'honours';
    $have = intval($b['bestFor'][$nx['id']] ?? 0);
    $pct = $nx['score'] > 0 ? min(100, $have / $nx['score'] * 100) : 0;
    $name = bk_t('DistLvl' . $nx['id']);
    $seps = bk_number_seps();
    return '<div class="bk-sx-next"><span class="bk-sx-next-pic">' . bk_dist_visual($b['ctx'], $nx['id'], $name, $base, $h) . '</span>'
        . '<div class="bk-sx-next-t"><b>' . bk_e($name) . '</b><span class="o">' . bk_e(bk_t($honours ? 'DistHonours' : 'DistPts', $nx['score']))
        . ($nx['face'] ? ' · ' . bk_e(bk_t($nx['trispot'] ? 'DistFaceOrTri' : 'DistFace', $nx['face'])) : '') . '</span>'
        . '<div class="bk-sx-bar" style="--c:' . bk_e(bk_dist_level_color($nx['id'])) . '"><span style="width:' . number_format($pct, 1, '.', '') . '%"></span></div>'
        . '<div class="bk-sx-pct">' . bk_e($have > 0
            ? bk_t('StatProgress', array('have' => $have, 'pct' => number_format($pct, 1, $seps['dec'], $seps['thousands']), 'left' => $nx['score'] - $have))
            : bk_t('StatProgressNone')) . '</div></div></div>';
}

/**
 * The next distinctions of a combination: the national one (bk_stats_next_html), then the World
 * Archery one of the same round's award set. $b = national context entry or null, $wctx = World
 * Archery context (bk_wad_ctx) or null, $went = its entry of bk_wad_awards() or null.
 * $waOnlyWhenDone (home page): the World Archery one only once no national level is left to reach
 * at this age class. The national "all earned" message gives way to a World Archery award to reach.
 */
function bk_stats_next_all_html($b, $wctx, $went, $age, $base, $h = 80, $waOnlyWhenDone = false)
{
    $wa = $wctx ? bk_wad_next_html($went, $wctx, $base, $age, $h) : '';
    if (!$b) return '<p class="bk-sx-msg">' . bk_e(bk_t('StatNoBadge')) . '</p>' . $wa;
    if ($b['next'] && $waOnlyWhenDone) $wa = '';
    $quiet = !$b['next'] && $wa !== '' && !bk_stats_closed_of($b, $b['age']);
    return ($quiet ? '' : bk_stats_next_html($b, $base, $h)) . $wa;
}

/** Arrows shot and metres walked to fetch them, over a list of rounds. */
function bk_stats_totals(array $rounds)
{
    $t = array('arrows' => 0, 'walk' => 0, 'tours' => array());
    foreach ($rounds as $r) { $t['arrows'] += $r['arrows']; $t['walk'] += $r['walk']; $t['tours'][$r['tour']] = true; }
    $t['tours'] = count($t['tours']);
    return $t;
}

/** "70 m · 122 cm", "Piquet rouge", "18 m · 40 cm": what tells a combination apart. */
function bk_stats_combo_where(array $c)
{
    $p = array();
    if ($c['dist'] > 0) $p[] = $c['dist'] . ' m';
    if ($c['faceLabel'] !== '') $p[] = $c['faceLabel'];
    return implode(' · ', $p);
}

/**
 * Chart of a combination: one point per complete round (date → value), the distinction
 * thresholds in the colour of the badge, the record labelled. The data only: assets/stats.js
 * draws it at the width of the screen and lets the archer zoom on a period (drag across it,
 * pinch, the buttons), the scale of the scores following what is shown. Every value is also in
 * the history table under it.
 *   $rounds  complete rounds of the combination, oldest first
 *   $b       its distinction context (bk_stats_combo_badges), or null
 */
function bk_stats_chart(array $rounds, $b)
{
    $honours = $b && $b['measure'] === 'honours';
    $pts = array(); $perDay = array();
    foreach ($rounds as $r) {
        $v = $honours ? $r['honours'] : $r['score'];
        if ($v === null) continue;
        $pts[] = array('r' => $r, 'v' => $v);
        $perDay[$r['date']] = ($perDay[$r['date']] ?? 0) + 1;
    }
    if (!$pts) return '';

    // Rounds of one day share it out (milliseconds since 1970): zooming in separates them.
    $data = array(); $seen = array(); $best = 0;
    foreach ($pts as $i => $p) {
        $r = $p['r'];
        $k = $seen[$r['date']] = ($seen[$r['date']] ?? -1) + 1;
        $t = (strtotime($r['date'] . ' 00:00:00 UTC') + ($k + 0.5) / $perDay[$r['date']] * 86400) * 1000;
        if ($p['v'] > $pts[$best]['v']) $best = $i;
        $pal = ($r['src'] ?? '') === 'pal';
        $wa = ($r['src'] ?? '') === 'wa';
        $data[] = array('t' => $t, 'v' => $p['v'], 'id' => bk_round_ref($r), 'n' => bk_stats_round_name($r), 'w' => $r['where'],
                        'd' => bk_date_range($r['date'], $r['dateTo']),
                        'k' => $r['rank'] > 0 ? strip_tags(bk_t('StatRanked', $r['rank'])) : '',
                        'o' => $pal ? bk_t('StatFromPal') : ($wa ? bk_t('StatFromWa') : ''), 'p' => $pal ? 1 : 0);
    }
    $data[$best]['rec'] = 1;

    // Thresholds: those earned and those open to the archer's age class (an 18 m star is no
    // target for a U15). key = label priority: the next level, then the highest earned.
    $lines = array();
    if ($b) {
        $top = bk_stats_top($b);
        foreach ($b['ladder'] as $lv) {
            $done = isset($b['earned'][$lv['id']]);
            if (!$done && !bk_dist_level_for_age($lv, $b['age'])) continue;
            $next = ($b['next']['id'] ?? '') === $lv['id'];
            $lines[] = array('v' => $lv['score'], 'c' => bk_dist_level_color($lv['id']), 'n' => bk_t('DistLvl' . $lv['id']),
                             's' => $done ? 'done' : ($next ? 'next' : 'todo'),
                             'key' => $next ? 2 : (($top && $top['id'] === $lv['id']) ? 1 : 0));
        }
    }
    $cfg = array('pts' => $data, 'lines' => $lines, 'tx' => array(
        'rec' => bk_t('StatRecordShort', '{v}'), 'aria' => bk_t('StatChartAria', count($data)),
        'day' => bk_t('HomeDepDateFmt')));

    $btn = function ($act, $label, $title) {
        return '<button type="button" class="bk-chart-b" data-act="' . $act . '" title="' . bk_e($title) . '" aria-label="' . bk_e($title) . '" disabled>'
            . bk_e($label) . '</button>';
    };
    return '<figure class="bk-chart" data-chart="' . bk_e(json_encode($cfg, JSON_UNESCAPED_UNICODE)) . '">'
        . '<div class="bk-chart-bar">' . $btn('prev', '‹', bk_t('StatZoomPrev')) . $btn('out', '−', bk_t('StatZoomOut'))
        . $btn('in', '+', bk_t('StatZoomIn')) . $btn('next', '›', bk_t('StatZoomNext'))
        . '<button type="button" class="bk-chart-b bk-chart-all" data-act="all" disabled>' . bk_e(bk_t('StatZoomAll')) . '</button>'
        . '<span class="bk-chart-period"></span></div>'
        . '<div class="bk-chart-plot"></div><div class="bk-chart-tip" hidden></div>'
        . '<figcaption class="bk-chart-hint">' . bk_e(bk_t('StatZoomHint')) . '</figcaption>'
        . '<noscript><p class="bk-sx-msg">' . bk_e(bk_t('StatChartNoJs')) . '</p></noscript></figure>';
}

/** Ring gauge of a score out of its maximum (the record); the score alone when the maximum is unknown. */
function bk_stats_gauge($score, $max)
{
    $r = 58; $c = 2 * M_PI * $r;
    $frac = $max > 0 ? max(0, min(1, $score / $max)) : 0;
    return '<svg class="bk-ring" viewBox="0 0 150 150" role="img" aria-label="' . bk_e($max > 0 ? $score . ' / ' . $max : $score) . '">'
        . '<circle cx="75" cy="75" r="' . $r . '" class="gt"/>'
        . '<circle cx="75" cy="75" r="' . $r . '" class="gv" stroke-dasharray="' . number_format($frac * $c, 1, '.', '') . ' '
        . number_format($c, 1, '.', '') . '" transform="rotate(-90 75 75)"/>'
        . '<text x="75" y="80" text-anchor="middle" class="gs">' . intval($score) . '</text>'
        . ($max > 0 ? '<text x="75" y="104" text-anchor="middle" class="gm">/ ' . intval($max) . '</text>' : '') . '</svg>';
}
