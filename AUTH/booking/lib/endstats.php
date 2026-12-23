<?php
/**
 * booking/lib/endstats.php — every shoot of one combination, end by end (public/stats-detail.php,
 * assets/endchart.js): one line per shoot whose arrows are known, the average of the lines shown,
 * and the success zones of the qualification and of the duels of the shoots shown.
 *
 * A combination is one discipline, bow, distance and face (lib/stats.php): its shoots compare end
 * by end without any guess. Arrows come from this server (QuD<n>Arrowstring, Finals) and from World
 * Archery for a result placed in the combination (lib/wa.php); the federation record gives totals
 * only and draws no line.
 */
require_once __DIR__ . '/compstats.php';

/**
 * Letters of the duels of some entries (match arrows and shoot-offs): [EnId => [letter => count]].
 * EnId is unique over the whole server: no competition is needed.
 */
function bk_es_duel_letters(array $enIds)
{
    $ids = array_filter(array_map('intval', $enIds));
    if (!$ids) return array();
    $L = bk_cs_letters();
    $out = array();
    $rs = safe_r_sql("SELECT FinAthlete, FinArrowstring, FinTiebreak FROM Finals WHERE FinAthlete IN (" . implode(',', $ids) . ")");
    while ($r = safe_fetch($rs)) {
        $s = (string) $r->FinArrowstring . (string) $r->FinTiebreak;
        // bytes: one ASCII letter per arrow
        for ($i = 0; $i < strlen($s); $i++) {
            $c = $s[$i];
            if (isset($L[$c])) $out[intval($r->FinAthlete)][$c] = ($out[intval($r->FinAthlete)][$c] ?? 0) + 1;
        }
    }
    return $out;
}

/**
 * The shoots of a combination with their ends, oldest first: [{id, src, date, name, score, dists
 * [{d, n}], ends {d: [points|null]}, qz {face, spread} | null, dz {face, spread} | null}].
 * $rounds = the combination's rounds (lib/stats.php), each one of this server or placed from World
 * Archery ('wa' => lib/wa.php figures).
 */
function bk_es_shoots(array $rounds)
{
    $ids = array();
    foreach ($rounds as $r) if (($r['src'] ?? '') === 'local' && !empty($r['enid'])) $ids[] = intval($r['enid']);
    $rows = array();
    $info = array();
    if ($ids) {
        $cols = array();
        for ($d = 1; $d <= 8; $d++) $cols[] = "QuD{$d}Arrowstring, TfT{$d}";
        $rs = safe_r_sql("SELECT EnId, EnTournament, QuSession, ToId, ToNumDist, ToCategory, ToType, TfName, " . implode(', ', $cols) . "
            FROM Entries
            INNER JOIN Qualifications ON QuId = EnId
            INNER JOIN Tournament ON ToId = EnTournament
            LEFT JOIN TargetFaces ON TfTournament = ToId AND TfId = EnTargetFace
            WHERE EnId IN (" . implode(',', array_unique($ids)) . ")");
        while ($x = safe_fetch($rs)) $rows[intval($x->EnId)] = $x;
        $info = bk_stats_distinfo(array_map(function ($x) { return $x->ToId; }, $rows));
    }
    $duels = bk_es_duel_letters(array_keys($rows));

    $out = array();
    foreach ($rounds as $i => $r) {
        $shoot = array('id' => 's' . $i, 'src' => 'local', 'date' => $r['date'], 'name' => bk_stats_round_name($r), 'score' => intval($r['score']),
                       'dists' => array(), 'ends' => array(), 'qz' => null, 'dz' => null);
        if (!empty($r['wa'])) {
            // Placed from World Archery, or a federation result that World Archery details.
            $w = $r['wa'];
            $shoot['src'] = 'wa';
            $nEnds = 0;
            foreach ((array) ($w['ends'] ?? array()) as $pts) $nEnds += count($pts);
            $per = $nEnds > 0 ? intval(round(array_sum((array) ($w['qspread'] ?? array())) / $nEnds)) : 0;
            foreach ((array) ($w['ends'] ?? array()) as $d => $pts) {
                $shoot['ends'][intval($d)] = array_values($pts);
                $shoot['dists'][] = array('d' => intval($d), 'n' => count($pts), 'max' => bk_cs_end_top($per, $w['face']));
            }
            if (!empty($w['qspread'])) $shoot['qz'] = array('face' => $w['face'], 'spread' => bk_cs_spread_from_counts($w['qspread']));
            if (!empty($w['dspread'])) $shoot['dz'] = array('face' => $w['face'], 'spread' => bk_cs_spread_from_counts($w['dspread']));
        } elseif (($r['src'] ?? '') === 'local' && isset($rows[intval($r['enid'])])) {
            $row = $rows[intval($r['enid'])];
            $parsed = bk_cs_parse($row, intval($row->ToNumDist), $info[intval($row->ToId)] ?? array());
            // Only the distances of this round (an entry may give two rounds), numbered from 1.
            $mine = array();
            $n = 0;
            $face = bk_cs_face_kind($row);
            foreach ((array) ($r['dists'] ?? array_keys($parsed)) as $d) {
                $n++;
                if (!isset($parsed[$d])) continue;
                $mine[$n] = $parsed[$d];
                $shoot['ends'][$n] = $parsed[$d]['ends'];
                $shoot['dists'][] = array('d' => $n, 'n' => count($parsed[$d]['ends']), 'max' => bk_cs_end_top($parsed[$d]['per'], $face));
            }
            if ($mine) {
                $f = bk_cs_figures(array($mine));
                $shoot['qz'] = array('face' => $face, 'spread' => $f['spread']);
            }
            if (!empty($r['duels']) && !empty($duels[intval($r['enid'])])) {
                $row->EnId = intval($r['enid']);
                $f = bk_cs_duel_figures(array($duels[intval($r['enid'])]));
                $shoot['dz'] = array('face' => bk_cs_duel_face($row), 'spread' => $f['spread']);
            }
        }
        if ($shoot['ends'] || $shoot['qz'] || $shoot['dz']) $out[] = $shoot;
    }
    return $out;
}
