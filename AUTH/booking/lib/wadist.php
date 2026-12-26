<?php
/**
 * booking/lib/wadist.php — the World Archery performance awards of an archer (Target, Silver Target,
 * Star, Silver Star, Arrowhead), worked out from the rounds of the statistics (lib/stats.php).
 *
 * Scores, rounds and pictures are in booking/distinctions/rules.json (disciplines wa_*, each column
 * saying which rounds it reads: 'match') and looks.json, edited like the national ones.
 *
 * Which rounds count (World Archery Rulebook, Book 2, 6.3.2: tournaments recognised by World
 * Archery): a World Archery result (lib/wahistory.php, every competition there is on its calendar),
 * a federation record round that World Archery details, a competition of this server declared on the
 * international calendar with this award — the "Distinction" the extranet shows, read by SYNCHRO_FFTA
 * into FftaEvents.FeDistinction (Target, Star, Arrow head) — and the national competitions, all
 * declared to World Archery (user, 2026-12-04): national championships, TNJ, D1, DR and D2 finals,
 * and the French Tour (WFT, user, 2026-12-23),
 * recognised by their name (bk_wad_national), on this server or in the federation record. Nothing
 * else: a round of a competition that was not declared earns nothing, whatever its score.
 * "Pro-First" is a national challenge, not an international award (user, 2026-12-03).
 *
 * One award of each level per set, whatever the round (6.2.3: a white Target earned indoors is not
 * earned again outdoors); reaching a level directly gives those below, as for the national badges.
 */
require_once __DIR__ . '/distinctions.php';
require_once __DIR__ . '/ffta-event.php';

/** The award discipline of rules.json that reads a statistics discipline, or ''. */
function bk_wad_disc_of($statsDisc)
{
    $m = array('outdoor_int' => 'wa_target', 'indoor' => 'wa_target', 'outdoor_1440' => 'wa_star', 'field' => 'wa_arrowhead');
    return $m[$statsDisc] ?? '';
}

/** What the extranet writes on a competition declared for an award discipline (folded). */
function bk_wad_mark_of($waDisc)
{
    $m = array('wa_target' => 'target', 'wa_star' => 'star', 'wa_arrowhead' => 'arrowhead');
    return $m[$waDisc] ?? '';
}

/** "Arrow head", "Target, DR"… → ['arrowhead', 'target', 'dr']: letters only, lower case. */
function bk_wad_fold_marks($text)
{
    $out = array();
    foreach (preg_split('/[,;\/]+/', (string) $text) as $p) {
        $p = preg_replace('/[^a-z]/', '', mb_strtolower($p));
        if ($p !== '') $out[] = $p;
    }
    return $out;
}

/**
 * Awards declared for the competitions of this server, from FftaEvents (SYNCHRO_FFTA), read only if
 * the table exists: [ToId => [folded marks]].
 */
function bk_wad_marks(array $tourIds)
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $tourIds))));
    if (!$ids || !bk_ffta_ready()) return array();
    $out = array();
    $rs = safe_r_sql("SELECT ToId, FeDistinction FROM Tournament" . bk_ffta_join_sql() . "
        WHERE ToId IN (" . implode(',', $ids) . ") AND FeDistinction IS NOT NULL AND FeDistinction <> ''", false, true);
    while ($rs && ($r = safe_fetch($rs))) $out[intval($r->ToId)] = bk_wad_fold_marks($r->FeDistinction);
    return $out;
}

/**
 * Is this the name of a national competition (all declared to World Archery)? Names are typed freely
 * by the organisers, abbreviated or not, with the town before or after: national championships, TNJ,
 * D1, French Tour (WFT), DR and D2 finals. A DR or D2 stage that is not the final does not count, nor a national
 * championship of another federation (university, school, adapted sport, company). Checked against
 * every name of the record imports and competitions of the development base (2026-12-04).
 */
function bk_wad_national($name)
{
    $n = mb_strtoupper(preg_replace('/\s+/u', ' ', (string) $name));
    if (preg_match('/\b(FFSU|UNSS|FFSA|SPORT ADAPT|ENTREPRISE|CORPO)/u', $n)) return false;
    return (bool) preg_match('/CHAMPIONNATS? DE FRANCE|\bCHPTS? DE FRANCE|\bCHP DE FRANCE|\bCF JEUNES\b|\bTNJ ?[0-9]?\b|TOURNOI NATIONAL JEUNES?\b|\bD1\b|\bWFT ?[0-9]?\b|\bFRENCH TOUR\b|FINALE (NATIONALE )?(DES |DE LA |DU )?(DR|D2)\b/u', $n);
}

/** Does a round count for the World Archery awards of its discipline? $marks = bk_wad_marks(). */
function bk_wad_eligible(array $r, array $marks)
{
    $src = $r['src'] ?? '';
    if ($src === 'wa' || ($src === 'pal' && !empty($r['wa']))) return true;
    // A record round: official, counted and placed with certainty, as for the national badges.
    if ($src === 'pal') return !empty($r['badge']) && bk_wad_national($r['name'] ?? '');
    if ($src !== 'local' || !is_numeric($r['tour'] ?? '')) return false;
    if (bk_wad_national($r['name'] ?? '')) return true;
    $mark = bk_wad_mark_of(bk_wad_disc_of($r['disc']));
    return $mark !== '' && in_array($mark, $marks[intval($r['tour'])] ?? array(), true);
}

/** Does a column (rules.json 'match' + 'bows') read this round? */
function bk_wad_col_reads(array $col, array $r)
{
    if (!in_array((string) $r['bow'], (array) ($col['bows'] ?? array()), true)) return false;
    $m = (array) ($col['match'] ?? array());
    if (isset($m['disc']) && !in_array($r['disc'], (array) $m['disc'], true)) return false;
    if (isset($m['dist']) && !in_array(intval($r['dist']), array_map('intval', (array) $m['dist']), true)) return false;
    if (isset($m['sex']) && !in_array((string) $r['sex'], (array) $m['sex'], true)) return false;
    if (isset($m['max']) && !in_array(intval($r['max']), array_map('intval', (array) $m['max']), true)) return false;
    if (isset($m['dist_by_sex'])) {
        $d = (array) ($m['dist_by_sex'][(string) $r['sex']] ?? array());
        if (!in_array(intval($r['dist']), array_map('intval', $d), true)) return false;
    }
    if (isset($col['ages']) && ($r['age'] ?? '') !== '' && !in_array($r['age'], (array) $col['ages'], true)) return false;
    return true;
}

/** Award context of a round (eligible or not): ['disc', 'set', 'col', 'text'], or null. */
function bk_wad_ctx(array $r)
{
    $disc = bk_wad_disc_of($r['disc'] ?? '');
    if ($disc === '') return null;
    foreach (bk_dist_sets($disc) as $set) {
        foreach ((array) ($set['columns'] ?? array()) as $colId => $col) {
            if (is_array($col) && bk_wad_col_reads($col, $r)) {
                return array('disc' => $disc, 'set' => (string) ($set['id'] ?? ''), 'col' => (string) $colId, 'text' => (string) ($col['text'] ?? ''));
            }
        }
    }
    return null;
}

/** May an archer of this age class earn this level (unknown age: no restriction)? */
function bk_wad_level_open(array $lv, $age)
{
    return !$lv['ages'] || (string) $age === '' || in_array((string) $age, $lv['ages'], true);
}

/**
 * The awards of a list of rounds (oldest first), per set: [disc|set => ['disc', 'set', 'earned' =>
 * [level => round], 'ctx' => context of the latest eligible round, 'age', 'best' => [column =>
 * best score], 'rounds' => number of eligible rounds]].
 */
function bk_wad_awards(array $rounds)
{
    $marks = bk_wad_marks(array_map(function ($r) { return $r['tour'] ?? 0; }, $rounds));
    $out = array();
    // Two field courses of one competition: their total too, for the award over 48 targets. Read
    // before the last course, whose own context stays the one the next award is given in.
    $read = array();
    foreach ($rounds as $r) {
        if (!empty($r['both'])) $read[] = array('ref' => bk_round_ref($r), 'part' => 0) + $r['both'] + $r;
        $read[] = $r;
    }
    foreach ($read as $r) {
        if (empty($r['complete']) || !bk_wad_eligible($r, $marks) || !($ctx = bk_wad_ctx($r))) continue;
        $k = $ctx['disc'] . '|' . $ctx['set'];
        if (!isset($out[$k])) $out[$k] = array('disc' => $ctx['disc'], 'set' => $ctx['set'], 'earned' => array(), 'best' => array(), 'rounds' => 0);
        $out[$k]['ctx'] = $ctx;
        $out[$k]['age'] = $r['age'] ?? '';
        $out[$k]['rounds']++;
        $out[$k]['best'][$ctx['col']] = max($out[$k]['best'][$ctx['col']] ?? 0, intval($r['score']));
        foreach (bk_dist_ladder($ctx) as $lv) {
            if (!bk_wad_level_open($lv, $r['age'] ?? '')) continue;
            if (!isset($out[$k]['earned'][$lv['id']]) && intval($r['score']) >= $lv['score']) $out[$k]['earned'][$lv['id']] = $r;
        }
    }
    return $out;
}

/** Next level to reach in a context (its column's scores), for an archer of this age class, or null. */
function bk_wad_next(array $ctx, array $earned, $age)
{
    foreach (bk_dist_ladder($ctx) as $lv) {
        if (!isset($earned[$lv['id']]) && bk_wad_level_open($lv, $age)) return $lv;
    }
    return null;
}

/** What a context's text says to an archer: "70m", "1440", or "24 targets" for a field column. */
function bk_wad_text(array $ctx)
{
    return ctype_digit((string) $ctx['text']) && $ctx['disc'] === 'wa_arrowhead' ? bk_t('WadTargets', $ctx['text']) : (string) $ctx['text'];
}

/** Name of an award set ("Target", "Silver Star — recurve"…). */
function bk_wad_set_name($disc, $set)
{
    return bk_t('WadSet' . $disc . '_' . $set);
}

/**
 * Short reference of a round, the same on the chart's point and on the tiles of the distinctions it
 * earned: hovering one highlights the other (assets/stats.js).
 */
function bk_round_ref(array $r)
{
    if (!empty($r['ref'])) return $r['ref'];
    // bytes: an md5 is ASCII hex
    return substr(md5(($r['tour'] ?? '') . '|' . ($r['date'] ?? '') . '|' . ($r['dist'] ?? '') . '|' . ($r['score'] ?? '')
        . (empty($r['part']) ? '' : '|' . $r['part'])), 0, 12);
}

/**
 * One distinction earned, national or World Archery, always in four lines: name, level (score and
 * distance, or targets), date, competition. $ctx = its context, $lv = its level of
 * bk_dist_ladder($ctx), $r = the round that earned it.
 */
function bk_dist_tile(array $ctx, array $lv, array $r, $base, $honours = false)
{
    $name = bk_t('DistLvl' . $lv['id']);
    $text = bk_wad_text($ctx);
    return '<div class="bk-sx-e" tabindex="0" data-round="' . bk_e(bk_round_ref($r)) . '" title="' . bk_e($r['name'] . ' — ' . bk_date_fr($r['date'])) . '"><div class="p">'
        . bk_dist_visual($ctx, $lv['id'], $name, $base, 80) . '</div><b>' . bk_e($name) . '</b>'
        . '<div>' . bk_e(bk_t($honours ? 'DistHonours' : 'DistPts', $lv['score']) . ($text !== '' ? ' · ' . $text : ''))
        . ' <span class="ok" aria-hidden="true">✓</span></div>'
        . '<div>' . bk_e(bk_t('StatEarnedOn', bk_date_fr($r['date']))) . '</div>'
        . '<div class="bk-sx-where">' . bk_e(bk_stats_round_name($r)) . '</div></div>';
}

/**
 * Tiles of the distinctions earned, national and World Archery mixed, the highest level first (score
 * to reach in the context given). $sets = list of [ctx, earned => [level => round], honours]. A World
 * Archery award is earned once for its whole set, on any of its rounds: its tile tells the score and
 * distance of the round that earned it (a Target earned indoors shows 18 m, not 70 m).
 */
function bk_dist_tiles(array $sets, $base)
{
    $items = array();
    foreach ($sets as $i => $s) {
        foreach (bk_dist_ladder($s['ctx']) as $lv) {
            if (!isset($s['earned'][$lv['id']])) continue;
            $r = $s['earned'][$lv['id']];
            $ctx = $s['ctx'];
            $shown = $lv;
            if (strpos($ctx['disc'], 'wa_') === 0 && ($rc = bk_wad_ctx($r)) && $rc['col'] !== $ctx['col']) {
                foreach (bk_dist_ladder($rc) as $l) if ($l['id'] === $lv['id']) { $ctx = $rc; $shown = $l; }
            }
            $items[] = array(intval($lv['score']), $i, bk_dist_tile($ctx, $shown, $r, $base, !empty($s['honours'])));
        }
    }
    usort($items, function ($a, $b) { return $b[0] <=> $a[0] ?: $a[1] <=> $b[1]; });
    return $items ? '<div class="bk-sx-earned">' . implode('', array_column($items, 2)) . '</div>' : '';
}

/**
 * The next World Archery award of a set, with how far the best score is from it, or '' when every
 * level open to the age class is earned. $entry = one of bk_wad_awards() or null (nothing earned
 * yet), $ctx = the context it is read in (the combination's, or the latest round's).
 */
function bk_wad_next_html($entry, array $ctx, $base, $age, $h = 80)
{
    $nx = bk_wad_next($ctx, $entry['earned'] ?? array(), $age);
    if (!$nx) return '';
    $have = intval($entry['best'][$ctx['col']] ?? 0);
    $pct = $nx['score'] > 0 ? min(100, $have / $nx['score'] * 100) : 0;
    $name = bk_t('DistLvl' . $nx['id']);
    $seps = bk_number_seps();
    return '<div class="bk-sx-next"><span class="bk-sx-next-pic">' . bk_dist_visual($ctx, $nx['id'], $name, $base, $h) . '</span>'
        . '<div class="bk-sx-next-t"><b>' . bk_e($name) . '</b><span class="o">' . bk_e(bk_t('DistPts', $nx['score'])) . ' · ' . bk_e(bk_wad_text($ctx)) . '</span>'
        . '<div class="bk-sx-bar" style="--c:var(--bk-acc, #01367c)"><span style="width:' . number_format($pct, 1, '.', '') . '%"></span></div>'
        . '<div class="bk-sx-pct">' . bk_e($have > 0
            ? bk_t('StatProgress', array('have' => $have, 'pct' => number_format($pct, 1, $seps['dec'], $seps['thousands']), 'left' => max(0, $nx['score'] - $have)))
            : bk_t('StatProgressNone')) . '</div></div></div>';
}

/**
 * Card body of one award set (page of the statistics): the awards earned, then the next one.
 * $entry = one of bk_wad_awards() or null, $ctx = the context the next award is read in.
 */
function bk_wad_card($entry, array $ctx, $base, $age)
{
    $next = bk_wad_next_html($entry, $ctx, $base, $age);
    return bk_dist_tiles(array(array('ctx' => $ctx, 'earned' => $entry['earned'] ?? array())), $base)
        . ($next !== '' ? $next : '<p class="bk-sx-msg">' . bk_e(bk_t('StatAllEarned')) . '</p>');
}
