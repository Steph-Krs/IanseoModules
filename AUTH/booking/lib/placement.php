<?php
/**
 * lib/placement.php — target assignment of a departure (pure: no database access).
 *
 * Rules (REGLES_PLACEMENT.md):
 *  - ORDER: the archers are sorted on the organiser's criteria — by default distance (shortest
 *    first), face (largest first, a single face before a reduced or triple one of the same size),
 *    bow (barebow, recurve, compound, then the other divisions), age (youngest first), sex (women
 *    first) — and the clubs alternate within one category;
 *  - the targets are taken in the order of the field, from target 1 or from the last one (setting
 *    of the departure);
 *  - the sorted list is CUT into targets as evenly as possible (dynamic programming), every target
 *    physically possible: one distance series, indoors the halves of the buttress (left A C,
 *    right B D, one family of faces per half), outdoors the sharing rules of
 *    lib/cohabitation.php, no 4 archers on the target of a wheelchair archer;
 *  - a recurve and a compound 40 triple face on one half only as a LAST RESORT, when somebody
 *    would otherwise be left without a target (bk_plan_session);
 *  - at least `minTargets` targets with 2 archers or more while the archers allow it (spread
 *    first, then complete);
 *  - club quota per target and no two archers of one club alone on a target: swaps with the
 *    nearest archer in the order, the one that changes the least important criterion first, so
 *    that categories are mixed as little as possible;
 *  - field settings of each target: distance range and the exact faces (TfId) it accepts;
 *  - the order of the faces comes before the wishes: two archers of two faces who ask for each other
 *    meet on the target between these two faces, or not at all (bk_plan_clusters);
 *  - archers already placed never move.
 */

if (defined('BK_PLACEMENT_LOADED')) return;
define('BK_PLACEMENT_LOADED', true);

require_once __DIR__ . '/cohabitation.php';

/** Target types of ianseo (Targets.TarId) of a reduced or triple face: indoor 6-10, outdoor compound. */
const BK_REDUCED_TYPES = array(2, 4, 9, 10, 32);

/** Criteria of the order, default order and direction (REGLES_PLACEMENT.md). */
const BK_PLACE_CRITERIA = array('dist', 'face', 'div', 'age', 'sex');

/** Default order of the bows; the other divisions follow in the order of ianseo. */
const BK_PLACE_BOWS = array('BB', 'CL', 'CO');

/** Changes weighed at most by one local improvement (bk_plan_improve). */
const BK_IMPROVE_MAX = 20000;

/** Where each value of bk_plan_tvec goes in the score of a plan (bk_plan_score). */
const BK_SCORE_TARGET = array(1, 2, 3, 5, 6);

/* ---- Families of faces -------------------------------------------------------------------- */

/**
 * Family of a face on ONE distance — what decides whether two faces can share a buttress.
 * $t: target type of ianseo (TargetFaces.TfT<n> = Targets.TarId), $w: diameter in cm. The type
 * decides; the name is only a fallback (type 0).
 *  indoors: '80' (whole buttress), '60', '60t' (60 triple), '40', 'tri' (40 triple), '?' unknown;
 *  outdoors: 'diameter|full' or 'diameter|reduit' (lib/cohabitation.php);
 *  other disciplines: '*' (no rule on faces).
 */
function bk_face_family($disc, $name, $t, $w)
{
    $t = intval($t);
    $w = intval($w);
    if ($disc === 'salle') {
        $triple = null;
        if ($t === 2 || $t === 4)      $triple = true;
        elseif ($t > 0)                $triple = false;
        else {
            $c = bk_face_class($name);
            if ($c['type'] === 'tri') $triple = true;
            elseif ($c['dia'] > 0)    $triple = false;
            $w = $c['dia'];
        }
        if ($triple === null || $w <= 0) return '?';
        if ($triple) return $w >= 60 ? '60t' : 'tri';
        if ($w >= 80) return '80';
        if ($w >= 60) return '60';
        return '40';
    }
    if ($disc === 'ext') {
        $c = bk_face_class($name);
        if ($t > 0 && $w > 0) {
            return $w . '|' . (in_array($t, BK_REDUCED_TYPES, true) || $c['type'] === 'reduit' ? 'reduit' : 'full');
        }
        if (trim((string) $name) === '') return '?';
        return bk_face_key($c);
    }
    return '*';
}

/**
 * Family at each distance. $tw = [[TfT1, TfW1], [TfT2, TfW2], …]; a distance without a type (0)
 * takes the family of the previous one.
 */
function bk_face_families($disc, $name, $tw, $nDist)
{
    $out = array();
    $nDist = max(1, intval($nDist));
    for ($i = 0; $i < $nDist; $i++) {
        $t = intval($tw[$i][0] ?? 0);
        $w = intval($tw[$i][1] ?? 0);
        if ($i > 0 && $t === 0) { $out[] = $out[$i - 1]; continue; }
        $out[] = bk_face_family($disc, $name, $t, $w);
    }
    return $out;
}

/** Size of a family for the order: [diameter, 1 if reduced or triple]. */
function bk_fam_size($fam)
{
    switch ((string) $fam) {
        case '80':  return array(80, 0);
        case '60':  return array(60, 0);
        case '60t': return array(60, 1);
        case '40':  return array(40, 0);
        case 'tri': return array(40, 1);
    }
    $p = explode('|', (string) $fam, 2);
    return array(intval($p[0]), in_array($p[1] ?? '', array('reduit', 'tri'), true) ? 1 : 0);
}

/** Letters of a rhythm, and the two halves of the buttress. */
function bk_rhythm_letters($rhythm)
{
    // Kept per rhythm: the planner asks hundreds of thousands of times per gauge.
    static $memo = array();
    $r = max(1, intval($rhythm));
    if (isset($memo[$r])) return $memo[$r];
    $l = array();
    for ($i = 0; $i < $r; $i++) $l[] = chr(65 + $i);
    return $memo[$r] = $l;
}

function bk_plan_halves($rhythm)
{
    static $memo = array();
    $r = intval($rhythm);
    if (isset($memo[$r])) return $memo[$r];
    $l = bk_rhythm_letters(min(4, $r));
    return $memo[$r] = array(array_values(array_intersect($l, array('A', 'C'))), array_values(array_intersect($l, array('B', 'D'))));
}

/** Does the buttress model of halves apply? */
function bk_plan_halves_model($disc, $rhythm)
{
    return $disc === 'salle' && intval($rhythm) <= 4;
}

/**
 * An archer in a wheelchair or with a bow stand takes two places on the target (regulations
 * B.1.2, as the user put it): A and B at rhythm ABC, A and C or B and D at rhythm ABCD — the
 * letter they shoot from and the one left empty beside them. [letter => partner], empty at the
 * other rhythms (AB: nothing changes; beyond 4, the former rule: never 4 archers on their target).
 */
function bk_wheel_pairs($rhythm)
{
    switch (intval($rhythm)) {
        case 3: return array('A' => 'B', 'B' => 'A');
        case 4: return array('A' => 'C', 'C' => 'A', 'B' => 'D', 'D' => 'B');
    }
    return array();
}

/**
 * Is a target possible on ONE distance? $byLetter: letter → family. $phys: letter → physical face
 * (type and diameter, bk_plan_norm), optional: indoors, one face per half of the buttress — two
 * triple faces of the same family but of two drawings (recurve, compound) never share a half, the
 * field team would put up the wrong one (user's rule, 2026-12-19). Returns
 * ['ok' => bool, 'mixed40tri' => bool, 'half' => int].
 * 'half': when that is all that stands in the way, the number of halves carrying a recurve and a
 * compound 40 triple face, else 0. The regulations allow it (REGLES_COHABITATION.md): the planner
 * takes it as a last resort (bk_plan_session, user's rule, 2026-12-28).
 */
function bk_target_layout($disc, $rhythm, $byLetter, $phys = null)
{
    // The answer depends on its arguments only (bk_cohabit_ok reads its settings once per
    // request): kept per request, the planner asks the same few layouts hundreds of thousands
    // of times per gauge.
    static $memo = array();
    $key = $disc . '|' . $rhythm . '|';
    $inline = $phys === null || array_keys($phys) === array_keys($byLetter);
    foreach ($byLetter as $l => $f) $key .= $l . '=' . $f . '=' . ($phys === null ? "\0" : ($inline ? $phys[$l] : '')) . ';';
    if (!$inline) $key .= '|' . json_encode($phys);
    if (isset($memo[$key])) return $memo[$key];
    if (count($memo) > 50000) $memo = array();
    return $memo[$key] = bk_target_layout_calc($disc, $rhythm, $byLetter, $phys);
}

/** bk_target_layout, computed. */
function bk_target_layout_calc($disc, $rhythm, $byLetter, $phys)
{
    $rhythm = max(1, intval($rhythm));
    $letters = bk_rhythm_letters($rhythm);
    foreach (array_keys($byLetter) as $l) {
        // bytes: target letters are ASCII
        if (!in_array(strtoupper((string) $l), $letters, true)) return array('ok' => false, 'mixed40tri' => false, 'half' => 0);
    }
    $fams = array_values($byLetter);
    if (!$fams) return array('ok' => true, 'mixed40tri' => false, 'half' => 0);
    if (count($fams) > $rhythm) return array('ok' => false, 'mixed40tri' => false, 'half' => 0);

    if ($disc === 'salle') {
        $same = count(array_unique($fams)) === 1 && ($phys === null || count(array_unique(array_values($phys))) <= 1);
        if (in_array('?', $fams, true)) return array('ok' => count($fams) === 1, 'mixed40tri' => false, 'half' => 0);
        if (in_array('80', $fams, true)) return array('ok' => $same, 'mixed40tri' => false, 'half' => 0);
        if ($rhythm > 4) return array('ok' => $same, 'mixed40tri' => false, 'half' => 0);
        $mixed = 0;
        foreach (bk_plan_halves($rhythm) as $half) {
            $in = array();
            $draw = array();
            // bytes: target letters are ASCII
            foreach ($byLetter as $l => $f) {
                if (!in_array(strtoupper((string) $l), $half, true)) continue;
                $in[$f] = true;
                if ($phys !== null) $draw[(string) ($phys[$l] ?? $f)] = true;
            }
            if (count($in) > 1) return array('ok' => false, 'mixed40tri' => false, 'half' => 0);
            if (count($draw) > 1) {
                // A 60 triple is shared by the two archers of the half: never two drawings.
                if (!isset($in['tri'])) return array('ok' => false, 'mixed40tri' => false, 'half' => 0);
                $mixed++;
            }
        }
        return array('ok' => !$mixed, 'mixed40tri' => in_array('40', $fams, true) && in_array('tri', $fams, true), 'half' => $mixed);
    }

    // Outdoors and the others: the faces sharing rules of lib/cohabitation.php.
    if (in_array('?', $fams, true)) return array('ok' => count($fams) === 1, 'mixed40tri' => false, 'half' => 0);
    $classes = array();
    foreach ($fams as $f) {
        $p = explode('|', (string) $f, 2);
        $classes[] = array('dia' => intval($p[0]), 'type' => (string) ($p[1] ?? ''));
    }
    return array('ok' => bk_cohabit_ok($classes, $disc, $rhythm), 'mixed40tri' => false, 'half' => 0);
}

/* ---- Context ------------------------------------------------------------------------------ */

/**
 * Normalised input. $in: disc, rhythm, targets (in the order of the field), reverse (from the last
 * target), maxPerClub, minTargets, caps [target => ['min', 'max', 'faces' => TfId[]]], order
 * [[criterion, 1|-1]…], bows [division => rank], fixed (archers already placed: + 't', 'l'),
 * archers (to place). An archer: id, dist (metres per series), fam (family, or one per distance),
 * face (TfId), club, wheelchair, with (id), letter, div, cls, age (ClAgeFrom, null = no age
 * range), sex (ClSex: 1 woman, 0 man, -1 mixed), fsize (optional: [diameter, reduced] per distance).
 * loose: a recurve and a compound 40 triple face may share a half (last resort, bk_plan_session).
 * apart, inside: how the "with someone" wishes gather the archers (bk_plan_session).
 */
function bk_plan_ctx($in)
{
    $disc   = (string) ($in['disc'] ?? 'ext');
    $rhythm = max(1, intval($in['rhythm'] ?? 4));
    static $uid = 0;
    $targets = array_values(array_map('intval', $in['targets'] ?? array()));
    if (!empty($in['reverse'])) $targets = array_reverse($targets);
    $ctx = array(
        'uid' => ++$uid,   // bk_plan_fit keeps its results per context
        'disc' => $disc, 'rhythm' => $rhythm, 'letters' => bk_rhythm_letters($rhythm),
        'halves' => bk_plan_halves_model($disc, $rhythm) ? bk_plan_halves($rhythm) : null,
        'loose' => !empty($in['loose']),
        'inside' => !empty($in['inside']),
        'max' => max(1, intval($in['maxPerClub'] ?? 99)),
        'minTargets' => max(0, intval($in['minTargets'] ?? 0)),
        'caps' => $in['caps'] ?? array(),
        'targets' => $targets,
        'crit' => bk_plan_criteria($in['order'] ?? null),
        'bows' => (array) ($in['bows'] ?? array()),
        'archers' => array(), 'fixed' => array(), 'cluster' => array(), 'cross' => array(),
    );
    foreach (($in['fixed'] ?? array()) as $f) {
        $f = bk_plan_norm($f);
        // bytes: target letters are ASCII
        $f['l'] = strtoupper((string) $f['l']);
        $f['t'] = intval($f['t']);
        $ctx['fixed'][$f['id']] = $f;
    }
    foreach (($in['archers'] ?? array()) as $a) {
        $a = bk_plan_norm($a);
        $a['key'] = bk_plan_key($ctx, $a);
        $ctx['archers'][$a['id']] = $a;
    }
    $fixedTargets = array();
    foreach ($ctx['fixed'] as $f) $fixedTargets[$f['t']] = true;
    $ctx['free'] = array_values(array_filter($targets, function ($t) use ($fixedTargets) { return !isset($fixedTargets[$t]); }));
    return $ctx;
}

/** One archer, normalised. */
function bk_plan_norm($a)
{
    $a['id']   = intval($a['id']);
    $a['dist'] = array_values(array_map('intval', (array) ($a['dist'] ?? array())));
    $a['dk']   = implode('-', $a['dist']);
    $a['fams'] = is_array($a['fam'] ?? null) ? array_values($a['fam'])
               : array_fill(0, max(1, count($a['dist'])), (string) ($a['fam'] ?? '?'));
    // Physical face at each distance (type + diameter, lib/caps.php): two drawings of one family
    // are two kinds of face. Absent (tests, probes): the family.
    $a['phys'] = isset($a['phys']) && is_array($a['phys']) ? array_values(array_map('strval', $a['phys'])) : $a['fams'];
    $a['fk']   = implode('/', $a['fams']) . ($a['phys'] !== $a['fams'] ? '#' . implode('/', $a['phys']) : '');
    $a['fsize'] = isset($a['fsize']) ? array_values($a['fsize']) : array_map('bk_fam_size', $a['fams']);
    $a['club'] = (string) ($a['club'] ?? '') !== '' ? (string) $a['club'] : '?';
    $a['face'] = intval($a['face'] ?? 0);
    $a['wheel'] = !empty($a['wheelchair']);
    // bytes: target letters are ASCII
    $a['letter'] = strtoupper(trim((string) ($a['letter'] ?? '')));
    $a['with'] = isset($a['with']) && $a['with'] !== null && $a['with'] !== '' ? intval($a['with']) : null;
    $a['div']  = (string) ($a['div'] ?? '');
    $a['cls']  = (string) ($a['cls'] ?? '');
    $a['age']  = isset($a['age']) && $a['age'] !== null ? intval($a['age']) : null;
    $a['sex']  = isset($a['sex']) && $a['sex'] !== null ? intval($a['sex']) : null;
    $a['cat']  = $a['div'] . '|' . $a['cls'] . '|' . $a['face'] . '|' . $a['fk'];
    return $a;
}

/** Criteria in the order given, each once, the missing ones appended in the default order. */
function bk_plan_criteria($order)
{
    $out = array();
    $seen = array();
    foreach ((array) $order as $c) {
        $k = is_array($c) ? (string) ($c[0] ?? '') : (string) $c;
        if (!in_array($k, BK_PLACE_CRITERIA, true) || isset($seen[$k])) continue;
        $seen[$k] = true;
        $out[] = array($k, is_array($c) && intval($c[1] ?? 1) < 0 ? -1 : 1);
    }
    foreach (BK_PLACE_CRITERIA as $k) if (!isset($seen[$k])) $out[] = array($k, 1);
    return $out;
}

/** Sort key of an archer: one value list per criterion, in the order of the criteria. */
function bk_plan_key($ctx, $a)
{
    $key = array();
    foreach ($ctx['crit'] as $c) {
        list($k, $d) = $c;
        switch ($k) {
            case 'dist':
                $key[] = array_map(function ($m) use ($d) { return $d * $m; }, $a['dist']);
                break;
            case 'face':
                // Largest first; at one size, the single face before the reduced or triple one.
                $v = array();
                foreach ($a['fsize'] as $s) { $v[] = -$d * intval($s[0]); $v[] = $d * intval($s[1]); }
                $key[] = $v;
                break;
            case 'div':
                $key[] = array(intval($ctx['bows'][$a['div']] ?? 1000), $a['div']);
                break;
            case 'age':
                // A class without an age range (discovery…) comes last, whatever the direction.
                $key[] = $a['age'] === null ? array(1, 0) : array(0, $d * $a['age']);
                break;
            case 'sex':
                if ($a['sex'] === 1)     $key[] = array(0, $d > 0 ? 0 : 1);
                elseif ($a['sex'] === 0) $key[] = array(0, $d > 0 ? 1 : 0);
                else                     $key[] = array(1, 0);
                break;
        }
    }
    return $key;
}

/** Compares two sort keys criterion by criterion. */
function bk_plan_cmp($ka, $kb)
{
    foreach ($ka as $i => $v) {
        $c = $v <=> ($kb[$i] ?? array());
        if ($c) return $c;
    }
    return 0;
}

/**
 * How far apart two archers are in the order: 0 same key, else the rank of the first criterion
 * that differs counted from the end (the least important criterion = 1). What a swap breaks.
 */
function bk_plan_gap($ctx, $x, $y)
{
    $kx = $ctx['archers'][$x]['key'];
    $ky = $ctx['archers'][$y]['key'];
    $n = count($kx);
    foreach ($kx as $i => $v) if (($v <=> ($ky[$i] ?? array())) !== 0) return $n - $i;
    return 0;
}

/* ---- Planner ------------------------------------------------------------------------------ */

/**
 * Plans the targets of a departure. Returns ['places' => [id => ['t', 'l']], 'unplaced' => ids,
 * 'overQuota', 'mixed40tri', 'mixedHalf', 'alone', 'sameClubPairs', 'wheelchairFull',
 * 'wishes' => [asked, kept]].
 * $quick (the gauge, which only counts who is left out): no local improvement (it never changes
 * that), and no second plan when the first one places everyone (no plan can do better on it).
 *
 * Last resort (user's rule, 2026-12-28): when somebody is left out, the same plan again where a
 * recurve and a compound 40 triple face may share a half of the buttress. An odd number of archers
 * on each side otherwise loses a place the regulations allow. Kept only when it leaves fewer
 * archers out; bk_plan_improve then clears every half that need not be mixed.
 *
 * A place prevails over a wish (2026-12-29): gathering the archers of a "with someone" wish can put
 * two faces on one target and lose the places beside them (a barebow archer asking for a recurve
 * one). When somebody is left out after all this, or a half is mixed, the same plans again without
 * gathering anybody ('apart').
 *
 * A place prevails over the order of the faces too: when somebody is still left out, a last plan brings
 * an archer beside the one of another face they asked for, wherever that one stands ('inside').
 */
function bk_plan_session($in, $quick = false)
{
    $res = bk_plan_session_mix($in, $quick);
    // The gauge only counts who is left out: a mixed half changes nothing to it.
    if (!$res['unplaced'] && ($quick || !$res['mixedHalf'])) return $res;
    if (!bk_plan_has_with($in)) return $res;
    $rank = function ($r) { return array(count($r['unplaced']), $r['mixedHalf']); };
    foreach (array('apart', 'inside') as $how) {
        if ($how === 'inside' && (!$res['unplaced'] || !bk_plan_has_with($in, true))) break;
        // Quick first: it tells who is left out, the local improvement never changes that.
        if (!$quick && !$res['mixedHalf']
            && count(bk_plan_session_mix(array($how => true) + $in, true)['unplaced']) >= count($res['unplaced'])) continue;
        $alt = bk_plan_session_mix(array($how => true) + $in, $quick);
        if (($rank($alt) <=> $rank($res)) < 0) $res = $alt;
    }
    return $res;
}

/** bk_plan_session, the archers gathered or not ('apart'): the strict plan, then the last resort. */
function bk_plan_session_mix($in, $quick)
{
    $res = bk_plan_session_rules($in, $quick);
    if (!$res['unplaced'] || !empty($in['loose']) || !bk_plan_two_triples($in)) return $res;
    $alt = bk_plan_session_rules(array('loose' => true) + $in, $quick);
    return count($alt['unplaced']) < count($res['unplaced']) ? $alt : $res;
}

/** Does an archer to place ask for the target of another one to place ($cross: of another face)? */
function bk_plan_has_with($in, $cross = false)
{
    $ids = array();
    foreach ($in['archers'] as $a) $ids[intval($a['id'])] = $cross ? bk_plan_norm($a)['fk'] : '';
    foreach ($in['archers'] as $a) {
        if (isset($a['with'], $ids[intval($a['with'])]) && (!$cross || $ids[intval($a['with'])] !== $ids[intval($a['id'])])) return true;
    }
    return false;
}

/** Does the departure carry 40 triple faces of two drawings, the only ones a half may mix? */
function bk_plan_two_triples($in)
{
    if (!bk_plan_halves_model((string) ($in['disc'] ?? 'ext'), max(1, intval($in['rhythm'] ?? 4)))) return false;
    $seen = array();
    foreach (array('archers', 'fixed') as $k) {
        foreach ($in[$k] ?? array() as $a) {
            if (!isset($a['phys']) || !in_array('tri', (array) ($a['fam'] ?? array()), true)) continue;
            $seen[implode('/', (array) $a['phys'])] = true;
            if (count($seen) > 1) return true;
        }
    }
    return false;
}

/** The plan of bk_plan_session, on the rules of $in as they are ('loose' or not). */
function bk_plan_session_rules($in, $quick)
{
    $res = bk_plan_session_one($in, false);
    if ($res['unplaced']) {
        // Someone left out: one more try with a run per face. Within one distance, the cut mixes
        // faces to keep nobody alone (an archer on a barebow face cut with two recurve archers
        // on a target both faces accept) — a seat of the half lost, which a full departure cannot
        // afford. Kept only when it leaves fewer archers out: nothing changes while all fit.
        $alt = bk_plan_session_one($in, true);
        if (count($alt['unplaced']) < count($res['unplaced'])) $res = $alt;
    }
    if ($quick && !$res['unplaced']) return $res;
    $ctx = bk_plan_ctx($in);
    $best = $quick ? $res['places'] : bk_plan_improve($ctx, $res['places']);
    // Targets partly held by archers who do not move: the cut only uses the free targets, so
    // their empty places were filled by leftovers only. Second plan with those places filled
    // first by archers of the same profile; the better of the two is kept (bk_plan_score).
    $pre = bk_plan_prefill($ctx, $in);
    if ($pre !== null) {
        $r2 = bk_plan_session_one($pre['in'], false);
        if ($r2['unplaced']) {
            $alt = bk_plan_session_one($pre['in'], true);
            if (count($alt['unplaced']) < count($r2['unplaced'])) $r2 = $alt;
        }
        $try = $pre['places'] + $r2['places'];
        if (!$quick) $try = bk_plan_improve($ctx, $try);
        if (bk_plan_vec_cmp(bk_plan_score($ctx, $try), bk_plan_score($ctx, $best)) < 0) $best = $try;
    }
    return bk_plan_result($ctx, $best);
}

/* ---- Choosing between plans ----------------------------------------------------------------- */

/**
 * How good a placement is, to choose between plans (smaller is better, read in order):
 * [archers left out, targets impossible (layout, settings: 1000 each) and halves mixing two
 * drawings of 40 triple faces (1 each, last resort), rules of the regulations broken (club
 * over its quota, archer alone, two of a club alone, place beside a wheelchair taken), targets used,
 * targets sharing two faces out of the order of the faces (bk_plan_face_breaks), 40 with a triple
 * face, targets carrying several kinds of face, − wishes kept, archers moved from $cur]. The
 * regulations come before the targets and the wishes (user's rule, 2026-12-19: "the regulations prevail
 * over the archers' wishes; only the field prevails over the regulations").
 * $cur: [id => ['t', 'l']] where the archers stand now (null: nobody stands anywhere yet).
 */
function bk_plan_score($ctx, $places, $cur = null)
{
    $v = array(0, 0, 0, 0, 0, 0, 0, 0, 0);
    foreach (array_keys($ctx['archers']) as $id) if (!isset($places[$id])) $v[0]++;
    $spans = array();
    foreach (bk_plan_occupants($ctx, $places) as $t => $here) {
        $tv = bk_plan_tvec($ctx, $t, $here);
        foreach (BK_SCORE_TARGET as $i => $k) $v[$k] += $tv[$i];
        $spans[$t] = bk_plan_face_span($ctx, $here);
    }
    $v[4] = bk_plan_face_breaks($ctx, $spans);
    $v[7] = -bk_plan_wishes($ctx, $places)['kept'];
    if ($cur) foreach ($ctx['archers'] as $id => $a) $v[8] += bk_plan_moved($cur, $places, $id);
    return $v;
}

/**
 * Rank of each face in the order of the organiser, per distance series: [dk => [face => rank]].
 * Null for a series whose order does not group the faces (age before face…): no order to keep.
 */
function bk_plan_face_ranks($ctx)
{
    static $memo = array(), $uid = null;
    if ($uid === $ctx['uid']) return $memo;
    $all = array_values($ctx['archers']);
    foreach ($ctx['fixed'] as $f) $all[] = $f + array('key' => bk_plan_key($ctx, $f));
    usort($all, function ($x, $y) { return bk_plan_cmp($x['key'], $y['key']); });
    $ranks = array();
    $last = array();
    foreach ($all as $a) {
        $dk = $a['dk'];
        if (!array_key_exists($dk, $ranks)) $ranks[$dk] = array();
        if ($ranks[$dk] === null || ($last[$dk] ?? null) === $a['fk']) continue;
        $last[$dk] = $a['fk'];
        if (isset($ranks[$dk][$a['fk']])) $ranks[$dk] = null;
        else $ranks[$dk][$a['fk']] = count($ranks[$dk]);
    }
    $uid = $ctx['uid'];
    return $memo = $ranks;
}

/**
 * First and last face of a target in the order of the faces, and whether its halves are the wrong
 * way round (the later face on A-C): [dk, rank, rank, bool]; null: no order to keep.
 */
function bk_plan_face_span($ctx, $here)
{
    if (!$here) return null;
    $ranks = bk_plan_face_ranks($ctx);
    $dk = reset($here)['dk'];
    if (empty($ranks[$dk])) return null;
    $r = array();
    foreach ($here as $l => $o) $r[$l] = $ranks[$dk][$o['fk']] ?? 0;
    $turned = false;
    if ($ctx['halves'] && count(array_unique($r)) > 1) {
        $left = array_intersect_key($r, array_flip($ctx['halves'][0]));
        $right = array_diff_key($r, $left);
        $turned = $left && $right && min($left) > max($right);
    }
    return array($dk, min($r), max($r), $turned);
}

/**
 * Targets mixing two faces elsewhere than where these faces meet on the field — a single face among
 * the targets of triple ones, brought there to keep a "with someone" wish — or with their halves the
 * wrong way round for a letter. The order of the faces comes before the wishes (user's rule,
 * 2027-01-01). $spans: [target => bk_plan_face_span()].
 */
function bk_plan_face_breaks($ctx, $spans)
{
    $mixed = false;
    foreach ($spans as $x) if ($x !== null && $x[1] !== $x[2]) { $mixed = true; break; }
    if (!$mixed) return 0;
    $seq = array();
    foreach ($ctx['targets'] as $t) if (isset($spans[$t])) $seq[$spans[$t][0]][] = $spans[$t];
    $n = 0;
    foreach ($seq as $list) {
        // A target entirely of a later face before it, or entirely of an earlier one after it.
        $bad = array();
        $max = -1;
        foreach ($list as $i => $x) {
            if ($x[3] || ($x[1] !== $x[2] && $max > $x[1])) $bad[$i] = true;
            $max = max($max, $x[1]);
        }
        $min = PHP_INT_MAX;
        for ($i = count($list) - 1; $i >= 0; $i--) {
            if ($list[$i][1] !== $list[$i][2] && $min < $list[$i][2]) $bad[$i] = true;
            $min = min($min, $list[$i][2]);
        }
        $n += count($bad);
    }
    return $n;
}

/** Compares two score vectors (bk_plan_score) in order: -1, 0 or 1. */
function bk_plan_vec_cmp($x, $y)
{
    foreach ($x as $i => $v) {
        $c = $v <=> $y[$i];
        if ($c) return $c;
    }
    return 0;
}

/** 1 when archer $id stands elsewhere in $places than in $cur (where they stood before), else 0. */
function bk_plan_moved($cur, $places, $id)
{
    if (!isset($cur[$id])) return 0;
    $p = $places[$id] ?? null;
    return ($p === null || intval($p['t']) !== intval($cur[$id]['t']) || (string) $p['l'] !== (string) $cur[$id]['l']) ? 1 : 0;
}

/**
 * One target in the score: [impossible, rules broken, used, 40 with a triple face, several kinds].
 * Impossible (1000; a half mixing two drawings of 40 triple faces: 1, whatever the rules in force,
 * so that a plan without any always wins): two distances, a letter the rhythm has not, the field settings, the faces, or somebody
 * on the place a wheelchair or a bow stand needs — never the price of not leaving an archer alone.
 */
function bk_plan_tvec($ctx, $t, $here)
{
    if (!$here) return array(0, 0, 0, 0, 0);
    $bad = 0;
    $half = 0;
    $first = reset($here);
    $kinds = array();
    foreach ($here as $l => $o) {
        $kinds[$o['fk']] = true;
        if ($o['dk'] !== $first['dk'] || !in_array((string) $l, $ctx['letters'], true) || !bk_plan_caps_ok($ctx, $t, $o)) $bad = 1;
    }
    if (!$bad) {
        for ($d = 0; $d < count($first['fams']); $d++) {
            $by = array(); $ph = array();
            foreach ($here as $l => $o) {
                $by[$l] = $o['fams'][$d] ?? $o['fams'][0];
                $ph[$l] = $o['phys'][$d] ?? ($o['phys'][0] ?? $by[$l]);
            }
            $r = bk_target_layout($ctx['disc'], $ctx['rhythm'], $by, $ph);
            if (!$r['ok'] && !$r['half']) { $bad = 1; break; }
            $half = max($half, $r['half']);
        }
    }
    $n = array();
    foreach ($here as $o) $n[$o['club']] = ($n[$o['club']] ?? 0) + 1;
    list($alone, $pair, $wheel) = bk_plan_target_issues($ctx, $here);
    if ($wheel) $bad = 1;
    $reg = $alone + $pair;
    foreach ($n as $c) $reg += max(0, $c - $ctx['max']);
    return array($bad ? 1000 : $half, $reg, 1, bk_plan_mixed40tri($here) ? 1 : 0, count($kinds) > 1 ? 1 : 0);
}

/**
 * Local improvement of a placement: an archer of $ctx['archers'] standing on a target with a
 * problem (impossible, a rule broken, 40 with a triple face, several kinds of face) moves to a free
 * place of a target in use, or swaps with any other archer of $ctx['archers'] (same target
 * included: the letters); the archers of its face on that target also move as one block (to free
 * places, or in exchange for a block of another face). Each step takes the change that improves
 * the score the most (bk_plan_score, counted on the targets touched), until none does. Archers already placed
 * ($ctx['fixed']) never move; no target is opened. A change that only keeps one more wish, or moves
 * fewer archers, stays within one target or one profile (bk_plan_gap = 0): a wish comes after the order.
 */
function bk_plan_improve($ctx, $places, $cur = null)
{
    if (!$places) return $places;
    $occ = bk_plan_occupants($ctx, $places);
    $tv = array();
    $spans = array();
    foreach ($occ as $t => $here) {
        $tv[$t] = bk_plan_tvec($ctx, $t, $here);
        $spans[$t] = bk_plan_face_span($ctx, $here);
    }
    $where = array();
    foreach ($ctx['fixed'] as $id => $f) $where[$id] = array('t' => $f['t'], 'l' => $f['l']);
    foreach ($places as $id => $p) $where[$id] = $p;
    // Part of the score two targets carry: their vectors, the wishes of their archers, the moves.
    $part = function ($occ, $where, $ts, $moved) use ($ctx, $cur, $places) {
        $v = array(0, 0, 0, 0, 0, 0, 0, 0, 0);
        $ids = array();
        foreach ($ts as $t) {
            $x = bk_plan_tvec($ctx, $t, $occ[$t] ?? array());
            foreach (BK_SCORE_TARGET as $i => $k) $v[$k] += $x[$i];
            foreach ($occ[$t] ?? array() as $o) $ids[$o['id']] = true;
        }
        foreach ($moved as $id) $ids[$id] = true;
        foreach (array_keys($ids) as $id) {
            if (!isset($ctx['archers'][$id])) continue;
            $a = $ctx['archers'][$id];
            if (($a['letter'] !== '' || $a['with'] !== null) && bk_plan_wish_met($ctx, $where, $id)) $v[7]--;
        }
        if ($cur) foreach ($moved as $id) $v[8] += bk_plan_moved($cur, $where, $id);
        return $v;
    };
    $total = bk_plan_score($ctx, $places, $cur);
    $evals = 0;
    for ($guard = 0; $guard < 100; $guard++) {
        $bad = array();
        foreach ($tv as $t => $x) if ($x[0] + $x[1] + $x[3] + $x[4] > 0) $bad[$t] = true;
        if (!$bad) break;
        $best = null; $bestV = $total;
        foreach ($places as $x => $px) {
            if (!isset($bad[$px['t']])) continue;
            $dk = $ctx['archers'][$x]['dk'];
            $tries = array();
            foreach ($occ as $t => $here) {
                if (!$here || reset($here)['dk'] !== $dk) continue;
                foreach ($ctx['letters'] as $l) if (!isset($here[$l])) $tries[] = array($x => array('t' => $t, 'l' => $l));
            }
            foreach ($places as $y => $py) if ($y !== $x && $ctx['archers'][$y]['dk'] === $dk) $tries[] = array($x => $py, $y => $px);
            // The two halves of its target exchanged (A with B, C with D).
            if ($spans[$px['t']][3] ?? false) {
                $turn = array();
                foreach ($occ[$px['t']] as $l => $o) $turn[$o['id']] = array('t' => $px['t'], 'l' => strtr((string) $l, 'ABCD', 'BADC'));
                if (!array_diff_key($turn, $places) && !array_diff(array_column($turn, 'l'), $ctx['letters'])) $tries[] = $turn;
            }
            // The archers of x's face on its target, as one block: to the free places of another
            // target, or in exchange for a block of another face of the same size. One archer at a
            // time cannot clear a target of a face (each step leaves two targets mixed).
            $fk = $ctx['archers'][$x]['fk'];
            $grp = array();
            foreach ($occ[$px['t']] as $l => $o) if (isset($places[$o['id']]) && $o['fk'] === $fk) $grp[$l] = $o['id'];
            if (count($grp) > 1) {
                foreach ($occ as $t => $here) {
                    if ($t === $px['t'] || !$here || reset($here)['dk'] !== $dk) continue;
                    $free = array();
                    foreach ($ctx['letters'] as $l) if (!isset($here[$l])) $free[] = $l;
                    if (count($free) >= count($grp)) {
                        $mv = array(); $i = 0;
                        foreach ($grp as $id) $mv[$id] = array('t' => $t, 'l' => $free[$i++]);
                        $tries[] = $mv;
                    }
                    $other = array();
                    foreach ($here as $l => $o) if (isset($places[$o['id']]) && $o['fk'] !== $fk) $other[$o['fk']][$l] = $o['id'];
                    foreach ($other as $blk) {
                        if (count($blk) !== count($grp)) continue;
                        $mv = array();
                        $la = array_keys($grp); $lb = array_keys($blk);
                        foreach (array_values($grp) as $i => $id) $mv[$id] = array('t' => $t, 'l' => $lb[$i]);
                        foreach (array_values($blk) as $i => $id) $mv[$id] = array('t' => $px['t'], 'l' => $la[$i]);
                        $tries[] = $mv;
                    }
                }
            }
            foreach ($tries as $mv) {
                // A bound on the work, the same for every run (the gauge replays it many times).
                if (++$evals > BK_IMPROVE_MAX) break 3;
                $ts = array();
                $occ2 = array();
                foreach ($mv as $id => $p) { $ts[$where[$id]['t']] = true; $ts[$p['t']] = true; }
                foreach (array_keys($ts) as $t) $occ2[$t] = $occ[$t] ?? array();
                foreach ($mv as $id => $p) unset($occ2[$where[$id]['t']][$where[$id]['l']]);
                foreach ($mv as $id => $p) $occ2[$p['t']][$p['l']] = $ctx['archers'][$id];
                $where2 = $where;
                foreach ($mv as $id => $p) $where2[$id] = $p;
                $before = $part($occ, $where, array_keys($ts), array_keys($mv));
                $after = $part($occ2, $where2, array_keys($ts), array_keys($mv));
                $v = $total;
                foreach ($v as $i => $n) $v[$i] = $n - $before[$i] + $after[$i];
                // The order of the faces is read on the whole field: only for a change that may
                // still win, and that puts other faces on the targets it touches.
                if (bk_plan_vec_cmp(array_slice($v, 0, 4), $bestV) > 0) continue;
                $spans2 = $spans;
                foreach ($occ2 as $t => $here) $spans2[$t] = bk_plan_face_span($ctx, $here);
                if ($spans2 !== $spans) $v[4] = bk_plan_face_breaks($ctx, $spans2);
                if (bk_plan_vec_cmp($v, $bestV) >= 0) continue;
                if (array_slice($v, 0, 7) === array_slice($total, 0, 7) && count($ts) > 1
                    && (count($mv) !== 2 || bk_plan_gap($ctx, $x, array_keys($mv)[1]) !== 0)) continue;
                $best = array($mv, $occ2, $where2);
                $bestV = $v;
            }
        }
        if ($best === null) break;
        list($mv, $occ2, $where2) = $best;
        foreach ($occ2 as $t => $here) {
            if ($here) { $occ[$t] = $here; $tv[$t] = bk_plan_tvec($ctx, $t, $here); $spans[$t] = bk_plan_face_span($ctx, $here); }
            else { unset($occ[$t], $tv[$t], $spans[$t]); }
        }
        foreach ($mv as $id => $p) $places[$id] = $p;
        $where = $where2;
        $total = $bestV;
    }
    return $places;
}

/**
 * Targets partly held by archers who do not move, filled first: each archer, in the order of the
 * criteria, takes a free place of such a target beside an archer of the same profile (distance,
 * face) when it costs nothing (club quota, 40 with a triple face). Returns null when there is no
 * such place, else ['in' => input with those archers fixed, 'places' => [id => ['t', 'l']]].
 */
function bk_plan_prefill($ctx, $in)
{
    if (!$ctx['fixed'] || !$ctx['archers']) return null;
    $occ = bk_plan_occupants($ctx, array());
    $open = array();
    foreach ($ctx['targets'] as $t) if (!empty($occ[$t]) && count($occ[$t]) < count($ctx['letters'])) $open[] = $t;
    if (!$open) return null;
    $places = array();
    foreach (bk_plan_order($ctx) as $id) {
        $a = $ctx['archers'][$id];
        foreach ($open as $t) {
            $same = false;
            foreach ($occ[$t] as $o) if ($o['dk'] === $a['dk'] && $o['fk'] === $a['fk']) { $same = true; break; }
            if (!$same) continue;
            foreach ($ctx['letters'] as $l) {
                $cost = bk_plan_slot_cost($ctx, $occ, $t, $l, $a);
                if ($cost === null || $cost[0] || $cost[1] || $cost[2]) continue;
                $places[$id] = array('t' => $t, 'l' => $l);
                $occ[$t][$l] = $a;
                continue 3;
            }
        }
    }
    if (!$places) return null;
    $in2 = $in;
    $in2['archers'] = array();
    foreach ($in['archers'] as $a) {
        $id = intval($a['id']);
        if (isset($places[$id])) $in2['fixed'][] = $a + $places[$id];
        else $in2['archers'][] = $a;
    }
    return array('in' => $in2, 'places' => $places);
}

/** One plan of bk_plan_session; $split: the cut never mixes two faces (TfId) on a target. */
function bk_plan_session_one($in, $split)
{
    $ctx = bk_plan_ctx($in);
    $ctx['split'] = $split;
    $places = array();
    if ($ctx['archers']) {
        $order = bk_plan_order($ctx);
        // Archers brought to the border between two faces (bk_plan_clusters) who do not end up on
        // one target left their place in the order for nothing: planned again without them.
        $aside = array();
        do {
            $seq = empty($in['apart']) ? bk_plan_clusters($ctx, $order, $aside) : $order;
            $plan = bk_plan_numbered($ctx, bk_plan_cut($ctx, $seq));
            $plan = bk_plan_swaps($ctx, $plan);
            $lost = array_diff_key($ctx['cross'], bk_plan_cross_kept($ctx, array_column($plan, 'ids')));
            $aside += $lost;
        } while ($lost);
        foreach ($plan as $c) {
            $fit = bk_plan_fit($ctx, $c['ids'], true);
            if ($fit === null) continue;   // never: every target of the plan was checked
            foreach ($fit['letters'] as $id => $l) $places[$id] = array('t' => $c['t'], 'l' => $l);
        }
        $places = bk_plan_leftovers($ctx, $places);
        $places = bk_plan_repair($ctx, $places);
        $places = bk_plan_wish_swaps($ctx, $places);
    }
    return bk_plan_result($ctx, $places);
}

/** The archers in the order of the criteria; within one key, the clubs in turn (the biggest first). */
function bk_plan_order($ctx)
{
    $ids = array_keys($ctx['archers']);
    usort($ids, function ($x, $y) use ($ctx) {
        return bk_plan_cmp($ctx['archers'][$x]['key'], $ctx['archers'][$y]['key']) ?: $x <=> $y;
    });
    $out = array();
    $run = array();
    foreach ($ids as $id) {
        if ($run && bk_plan_cmp($ctx['archers'][end($run)]['key'], $ctx['archers'][$id]['key']) !== 0) {
            $out = array_merge($out, bk_plan_alternate($ctx, $run));
            $run = array();
        }
        $run[] = $id;
    }
    return array_merge($out, bk_plan_alternate($ctx, $run));
}

/** One archer of each club in turn, the biggest clubs first. */
function bk_plan_alternate($ctx, $ids)
{
    $byClub = array();
    foreach ($ids as $id) $byClub[$ctx['archers'][$id]['club']][] = $id;
    if (count($byClub) < 2) return $ids;
    $rank = array_flip(array_keys($byClub));
    uksort($byClub, function ($x, $y) use ($byClub, $rank) {
        return (count($byClub[$y]) <=> count($byClub[$x])) ?: $rank[$x] <=> $rank[$y];
    });
    $out = array();
    while ($byClub) {
        foreach ($byClub as $c => $list) {
            $out[] = array_shift($byClub[$c]);
            if (!$byClub[$c]) unset($byClub[$c]);
        }
    }
    return $out;
}

/**
 * "With someone" wishes: the archers who asked for someone come right after them in the order
 * (same distance only), so that the cut keeps them on one target. The ANCHOR — the one the others
 * asked for — stays where the order put them: when the group does not fit on one target, the
 * askers end up with the person they asked for rather than together without them.
 *
 * Archers of two different faces (a barebow archer asking for a recurve one): a wish never changes
 * the order of the faces (user's rule, 2027-01-01). Both come to the border between their two faces,
 * the only place where one target may carry them — the first target of the triple faces, with the
 * last of the single ones — and the oldest wish is the nearest to it. Two faces that do not follow
 * each other in the order have no border: the wish is left aside, like the one of an archer of
 * $aside (bk_plan_session_one). $ctx['cross']: asker => anchor, for the archers brought there.
 */
function bk_plan_clusters(&$ctx, $seq, $aside = array())
{
    $ctx['cluster'] = array();
    $ctx['cross'] = array();
    $borders = array();
    $root = array();
    $find = function ($x) use (&$root) { while (isset($root[$x]) && $root[$x] !== $x) $x = $root[$x]; return $x; };
    foreach ($ctx['archers'] as $id => $a) {
        if (!isset($root[$id])) $root[$id] = $id;
        if ($a['with'] === null || !isset($ctx['archers'][$a['with']])) continue;
        if (!isset($root[$a['with']])) $root[$a['with']] = $a['with'];
        $ra = $find($id); $rb = $find($a['with']);
        if ($ra !== $rb) $root[$ra] = $rb;
    }
    $pos = array_flip($seq);
    $groups = array();
    foreach ($ctx['archers'] as $id => $a) $groups[$find($id)][] = $id;
    foreach ($groups as $ids) {
        if (count($ids) < 2) continue;
        $cited = array();
        foreach ($ids as $id) {
            $w = $ctx['archers'][$id]['with'];
            if ($w !== null) $cited[$w] = ($cited[$w] ?? 0) + 1;
        }
        uksort($cited, function ($x, $y) use ($cited, $pos) { return ($cited[$y] <=> $cited[$x]) ?: $pos[$x] <=> $pos[$y]; });
        $anchor = key($cited);
        $an = $ctx['archers'][$anchor];
        usort($ids, function ($x, $y) use ($ctx, $anchor, $pos) {
            $ax = $ctx['archers'][$x]['with'] === $anchor ? 0 : 1;
            $ay = $ctx['archers'][$y]['with'] === $anchor ? 0 : 1;
            return ($ax <=> $ay) ?: $pos[$x] <=> $pos[$y];
        });
        // As many as one target can take: the rhythm, and the club quota.
        $clubs = array($an['club'] => 1);
        $take = array();
        $cross = array();
        $other = null;   // the one other face of the group: a border is between two
        foreach ($ids as $id) {
            if ($id === $anchor) continue;
            $a = $ctx['archers'][$id];
            if ($a['dk'] !== $an['dk'] || count($take) + count($cross) + 1 >= $ctx['rhythm']) continue;
            if (($clubs[$a['club']] ?? 0) >= $ctx['max']) continue;
            if ($a['fk'] !== $an['fk'] && !$ctx['inside']) {
                if (isset($aside[$id]) || ($other !== null && $a['fk'] !== $other)) continue;
                if (bk_plan_face_border($ctx, $seq, $anchor, $a['fk']) === null) continue;
                $other = $a['fk'];
                $cross[] = $id;
            } else {
                $take[] = $id;
            }
            $clubs[$a['club']] = ($clubs[$a['club']] ?? 0) + 1;
        }
        if (!$take && !$cross) continue;
        foreach (array_merge(array($anchor), $take, $cross) as $id) $ctx['cluster'][$id] = $anchor;
        if ($cross) {
            foreach ($cross as $id) $ctx['cross'][$id] = $anchor;
            $since = min(array_map(function ($id) use ($ctx) { return $ctx['archers'][$id]['since'] ?? PHP_INT_MAX; }, $cross));
            $borders[] = array('since' => $since, 'anchor' => $anchor, 'take' => $take, 'cross' => $cross);
            continue;
        }
        $seq = array_values(array_diff($seq, $take));
        array_splice($seq, array_search($anchor, $seq, true) + 1, 0, $take);
        $pos = array_flip($seq);
    }
    // The newest first: each group comes right against the border, the oldest one in the end.
    usort($borders, function ($x, $y) { return ($y['since'] <=> $x['since']) ?: $y['anchor'] <=> $x['anchor']; });
    foreach ($borders as $g) {
        $at = bk_plan_face_border($ctx, $seq, $g['anchor'], $ctx['archers'][$g['cross'][0]]['fk']);
        if ($at === null) continue;
        $all = array_merge(array($g['anchor']), $g['take'], $g['cross']);
        $left = array_values(array_diff(array_slice($seq, 0, $at), $all));
        $right = array_values(array_diff(array_slice($seq, $at), $all));
        // The anchor against the border, then those of the same face who asked for them.
        $mid = $ctx['archers'][$seq[$at]]['fk'] === $ctx['archers'][$g['anchor']]['fk']
             ? array_merge($g['cross'], array($g['anchor']), $g['take'])
             : array_merge(array_reverse($g['take']), array($g['anchor']), $g['cross']);
        $seq = array_merge($left, $mid, $right);
    }
    return $seq;
}

/**
 * Where the face of archer $anchor meets the face $fk in the order, in the same distance series: the
 * position of the first archer after the border (the nearest to the anchor), null when they never do.
 */
function bk_plan_face_border($ctx, $seq, $anchor, $fk)
{
    $an = $ctx['archers'][$anchor];
    $from = array_search($anchor, $seq, true);
    $best = null;
    for ($i = 1; $i < count($seq); $i++) {
        $x = $ctx['archers'][$seq[$i - 1]];
        $y = $ctx['archers'][$seq[$i]];
        if ($x['dk'] !== $an['dk'] || $y['dk'] !== $an['dk']) continue;
        if (!($x['fk'] === $an['fk'] && $y['fk'] === $fk) && !($x['fk'] === $fk && $y['fk'] === $an['fk'])) continue;
        if ($best === null || abs($i - $from) < abs($best - $from)) $best = $i;
    }
    return $best;
}

/** The archers of $ctx['cross'] who stand with their anchor in one of the groups: [asker => anchor]. */
function bk_plan_cross_kept($ctx, $groups)
{
    if (!$ctx['cross']) return array();
    $at = array();
    foreach ($groups as $i => $ids) foreach ($ids as $id) $at[$id] = $i;
    $out = array();
    foreach ($ctx['cross'] as $id => $anchor) if (isset($at[$id], $at[$anchor]) && $at[$id] === $at[$anchor]) $out[$id] = $anchor;
    return $out;
}

/**
 * Cuts the order into targets: one run per distance series (consecutive archers), a number of
 * targets per run, then the best cut of each run. Returns [['dk' => series, 'ids' => [...]], …].
 */
function bk_plan_cut($ctx, $seq)
{
    $runs = array();
    foreach ($seq as $id) {
        $dk = $ctx['archers'][$id]['dk'];
        $rk = $dk . (empty($ctx['split']) ? '' : '#' . $ctx['archers'][$id]['face']);
        $last = count($runs) - 1;
        if ($last >= 0 && $runs[$last]['rk'] === $rk) $runs[$last]['ids'][] = $id;
        else $runs[] = array('dk' => $dk, 'rk' => $rk, 'ids' => array($id));
    }

    // Targets per run: the seats (one more beside each wheelchair archer from rhythm 3), the club
    // quota (a club of 6 at 2 per target needs 3 targets).
    foreach ($runs as &$r) {
        $n = count($r['ids']);
        $wheel = 0; $clubs = array();
        foreach ($r['ids'] as $id) {
            $a = $ctx['archers'][$id];
            if ($a['wheel']) $wheel++;
            $clubs[$a['club']] = ($clubs[$a['club']] ?? 0) + 1;
        }
        $seats = $n + ((bk_wheel_pairs($ctx['rhythm']) || $ctx['rhythm'] >= 4) ? $wheel : 0);
        $r['k'] = min($n, max(1, (int) ceil($seats / $ctx['rhythm']), (int) ceil(max($clubs) / $ctx['max'])));
    }
    unset($r);

    // At least `minTargets` targets of 2 archers or more: the busiest run is spread over one more
    // target, again and again, never down to a target of a single archer.
    $need = min($ctx['minTargets'], count($ctx['free']));
    for ($guard = 0; $guard < 500; $guard++) {
        $filled = 0; $total = 0;
        foreach ($runs as $r) { $filled += min($r['k'], intdiv(count($r['ids']), 2)); $total += $r['k']; }
        if ($filled >= $need || $total >= count($ctx['free'])) break;
        $best = null;
        foreach ($runs as $i => $r) {
            if (count($r['ids']) < 2 * ($r['k'] + 1)) continue;
            if ($best === null || count($r['ids']) / $r['k'] > count($runs[$best]['ids']) / $runs[$best]['k']) $best = $i;
        }
        if ($best === null) break;
        $runs[$best]['k']++;
    }

    $total = 0;
    foreach ($runs as $r) $total += $r['k'];
    $out = array();
    foreach ($runs as $r) {
        $cut = null;
        for ($k = $r['k']; $k <= count($r['ids']) && $cut === null; $k++) $cut = bk_plan_dp($ctx, $r['ids'], $k);
        if ($cut === null) continue;   // nothing possible: every archer of the run goes to the leftovers
        // A 40 with a triple face is a last resort: one more target when the field has it — unless
        // that target keeps together two archers who asked for it, without one target more.
        if ($cut['mix40tri'] && $total < count($ctx['free']) && !bk_plan_cross_kept($ctx, $cut['chunks'])) {
            $more = bk_plan_dp($ctx, $r['ids'], count($cut['chunks']) + 1);
            if ($more !== null && !$more['mix40tri']) { $cut = $more; $total++; }
        }
        foreach ($cut['chunks'] as $ids) $out[] = array('dk' => $r['dk'], 'ids' => $ids);
    }
    return $out;
}

/**
 * Best cut of a run of archers (in order) into exactly $k targets, or null when impossible.
 * Cost of a target: gap to the average size (squared), an archer alone, two families of faces
 * (a 40 with a triple face much more), each change of category inside, club over its quota, two
 * archers of one club alone; plus a "with someone" group split by the cut.
 * Returns ['chunks' => [[ids]…], 'mix40tri' => bool].
 */
function bk_plan_dp($ctx, $ids, $k)
{
    $n = count($ids);
    $R = min($ctx['rhythm'], count($ctx['letters']));
    if ($k < 1 || $k > $n || $k * $R < $n) return null;
    $avg = $n / $k;
    $INF = INF;

    $base = array();
    $chunk = function ($p, $i) use (&$base, $ctx, $ids, $n) {
        $key = $p . ':' . $i;
        if (isset($base[$key])) return $base[$key];
        $m = array_slice($ids, $p, $i - $p);
        $fit = bk_plan_fit($ctx, $m);
        if ($fit === null) return $base[$key] = array(INF, false);
        $s = count($m);
        $cost = 0;
        if ($s === 1 && $n > 1) $cost += 200;
        if ($fit['kinds'] > 1) $cost += 4;
        if ($fit['mix40tri']) $cost += 30;
        $cost += 100 * $fit['half'];   // last resort (bk_plan_session)
        $cats = array(); $clubs = array();
        foreach ($m as $id) {
            $a = $ctx['archers'][$id];
            $cats[$a['cat']] = true;
            $clubs[$a['club']] = ($clubs[$a['club']] ?? 0) + 1;
        }
        $cost += count($cats) - 1;
        foreach ($clubs as $c) $cost += 25 * max(0, $c - $ctx['max']);
        if ($s === 2 && count($clubs) === 1) $cost += 25;
        return $base[$key] = array($cost, $fit['mix40tri']);
    };
    $cut = function ($p) use ($ctx, $ids) {
        if ($p <= 0) return 0;
        $x = $ctx['cluster'][$ids[$p - 1]] ?? null;
        return ($x !== null && $x === ($ctx['cluster'][$ids[$p]] ?? null)) ? 3 : 0;
    };

    $best = array(0 => array(0 => 0.0));
    $from = array();
    for ($j = 1; $j <= $k; $j++) {
        for ($i = $j; $i <= min($n, $j * $R); $i++) {
            if ($n - $i > ($k - $j) * $R) continue;   // what is left would not fit
            for ($s = 1; $s <= min($R, $i - ($j - 1)); $s++) {
                $p = $i - $s;
                if (!isset($best[$j - 1][$p])) continue;
                list($c) = $chunk($p, $i);
                if ($c === $INF) continue;
                $v = $best[$j - 1][$p] + $c + 10 * ($s - $avg) * ($s - $avg) + $cut($p);
                if (!isset($best[$j][$i]) || $v < $best[$j][$i]) { $best[$j][$i] = $v; $from[$j][$i] = $p; }
            }
        }
    }
    if (!isset($best[$k][$n])) return null;
    $chunks = array();
    $mix = false;
    for ($j = $k, $i = $n; $j > 0; $j--) {
        $p = $from[$j][$i];
        array_unshift($chunks, array_slice($ids, $p, $i - $p));
        if ($chunk($p, $i)[1]) $mix = true;
        $i = $p;
    }
    return array('chunks' => $chunks, 'mix40tri' => $mix);
}

/**
 * Letters of a target for a group of archers, or null when the group cannot share a target: one
 * distance series, the rhythm, the wheelchair rule, indoors one family of faces per half (the
 * first family in the order on the left half), the sharing rules at every distance. Letter wishes
 * are kept when asked ($wishes) and possible, the oldest registration first. Returns ['letters' => [id => letter],
 * 'kinds' => families, 'mix40tri' => bool, 'half' => halves mixing two drawings (last resort)].
 */
function bk_plan_fit($ctx, $ids, $wishes = false)
{
    // Pure for a given context (the archers never change after bk_plan_ctx) and order of $ids:
    // the cut, the swaps and the repairs ask for the same groups again and again.
    static $memo = array(), $uid = null;
    if (!isset($ctx['uid'])) return bk_plan_fit_calc($ctx, $ids, $wishes);
    if ($uid !== $ctx['uid'] || count($memo) > 200000) { $memo = array(); $uid = $ctx['uid']; }
    $mk = ($wishes ? 'w' : '') . implode(',', $ids);
    if (array_key_exists($mk, $memo)) return $memo[$mk];
    return $memo[$mk] = bk_plan_fit_calc($ctx, $ids, $wishes);
}

/** bk_plan_fit, computed: one drawing per half, else two drawings of 40 triple faces if allowed. */
function bk_plan_fit_calc($ctx, $ids, $wishes)
{
    $r = bk_plan_fit_rules($ctx, $ids, $wishes, false);
    return $r === null && $ctx['loose'] ? bk_plan_fit_rules($ctx, $ids, $wishes, true) : $r;
}

/** bk_plan_fit on one rule. $mix: the archers are grouped by family of faces only. */
function bk_plan_fit_rules($ctx, $ids, $wishes, $mix)
{
    $n = count($ids);
    if (!$n) return array('letters' => array(), 'kinds' => 0, 'mix40tri' => false, 'half' => 0);
    if ($n > count($ctx['letters'])) return null;
    $A = array();
    $byKind = array();
    $dk = null;
    $wheel = false;
    foreach ($ids as $id) {
        $a = $ctx['archers'][$id] ?? $ctx['fixed'][$id];
        if ($dk === null) $dk = $a['dk'];
        elseif ($dk !== $a['dk']) return null;
        if ($a['wheel']) $wheel = true;
        $A[$id] = $a;
        $byKind[$mix ? implode('/', $a['fams']) : $a['fk']][] = $id;
    }
    // Regulations B.1.2: two places for an archer in a wheelchair or with a bow stand
    // (bk_wheel_pairs); beyond rhythm 4, never 4 archers on their target.
    $pairs = bk_wheel_pairs($ctx['rhythm']);
    if ($wheel && !$pairs && $n >= 4) return null;

    if ($ctx['halves']) {
        if (count($byKind) > 2) return null;
        $kinds = array_keys($byKind);
        $orients = count($kinds) === 1
            ? array(array($kinds[0] => $ctx['letters']))
            : array(array($kinds[0] => $ctx['halves'][0], $kinds[1] => $ctx['halves'][1]),
                    array($kinds[0] => $ctx['halves'][1], $kinds[1] => $ctx['halves'][0]));
    } else {
        $kinds = array_keys($byKind);
        $orients = array(array('*' => $ctx['letters']));
        $byKind = array('*' => $ids);
    }
    $kindOf = array();
    foreach ($byKind as $kind => $list) foreach ($list as $id) $kindOf[$id] = $kind;

    $best = null; $bestKept = -1;
    foreach ($orients as $o) {
        // The first wheelchair archer's letter is tried in turn (their wish first), so a wheelchair
        // archer never takes the letter another archer asked for when another one would do.
        $tries = array(null);
        if ($pairs && $wheel) {
            foreach (bk_plan_by_seniority($A, $ids) as $id) {
                if (!$A[$id]['wheel']) continue;
                $tries = array();
                foreach ($o[$kindOf[$id]] as $l) if (isset($pairs[$l])) $tries[] = $l;
                if (!$tries) continue 2;   // no place with a free neighbour in this orientation
                break;
            }
        }
        foreach ($tries as $firstWheel) {
            $r = bk_plan_fit_letters($A, $ids, $o, $kindOf, $byKind, $pairs, $wishes, $firstWheel);
            if ($r === null) continue;
            if ($r['kept'] > $bestKept) { $best = $r['letters']; $bestKept = $r['kept']; }
            if (!$wishes) break 2;
        }
        // The first face of the order keeps the left half whatever the letters asked for: the other
        // orientation only serves a wheelchair archer this one has no room for.
        if ($best !== null) break;
    }
    if ($best === null) return null;

    $mix40tri = false;
    $half = 0;
    $nd = count(reset($A)['fams']);
    for ($d = 0; $d < $nd; $d++) {
        $by = array(); $ph = array();
        foreach ($best as $id => $l) {
            $by[$l] = $A[$id]['fams'][$d] ?? $A[$id]['fams'][0];
            $ph[$l] = $A[$id]['phys'][$d] ?? $A[$id]['phys'][0];
        }
        $r = bk_target_layout($ctx['disc'], $ctx['rhythm'], $by, $ph);
        if (!$r['ok'] && !($mix && $r['half'])) return null;
        if ($r['mixed40tri']) $mix40tri = true;
        $half = max($half, $r['half']);
    }
    return array('letters' => $best, 'kinds' => count($kinds) + ($half ? 1 : 0), 'mix40tri' => $mix40tri, 'half' => $half);
}

/** Ids in order of seniority: the oldest registration first ('since'), then the id. */
function bk_plan_by_seniority($A, $ids)
{
    $ids = array_values($ids);
    usort($ids, function ($x, $y) use ($A) {
        return (($A[$x]['since'] ?? PHP_INT_MAX) <=> ($A[$y]['since'] ?? PHP_INT_MAX)) ?: $x <=> $y;
    });
    return $ids;
}

/**
 * One assignment of letters for bk_plan_fit, in one orientation ($o: kind => letters): wheelchair
 * archers first (their letter and the one beside it, $firstWheel for the first of them), then the
 * letter wishes in order of seniority, then the others on the outer letters of what is left.
 * Returns ['letters' => [id => letter], 'kept' => wishes kept] or null.
 */
function bk_plan_fit_letters($A, $ids, $o, $kindOf, $byKind, $pairs, $wishes, $firstWheel)
{
    $avail = array();
    foreach ($o as $kind => $ls) $avail[$kind] = array_values($ls);
    $free = function ($l) use (&$avail) {
        foreach ($avail as $ls) if (in_array($l, $ls, true)) return true;
        return false;
    };
    $drop = function ($l) use (&$avail) {
        foreach ($avail as $k => $ls) $avail[$k] = array_values(array_diff($ls, array($l)));
    };
    $letters = array(); $kept = 0;
    // The order only serves the wheelchair archers and the wishes: not sorted without them.
    $anyWheel = false;
    if ($pairs) foreach ($A as $x) if ($x['wheel']) { $anyWheel = true; break; }
    $order = ($wishes || $anyWheel) ? bk_plan_by_seniority($A, $ids) : array();

    if ($pairs) {
        $first = true;
        foreach ($order as $id) {
            if (!$A[$id]['wheel']) continue;
            $cands = array();
            if ($first && $firstWheel !== null) $cands[] = $firstWheel;
            else {
                if ($wishes && $A[$id]['letter'] !== '') $cands[] = $A[$id]['letter'];
                foreach ($avail[$kindOf[$id]] as $l) $cands[] = $l;
            }
            $first = false;
            $got = null;
            foreach ($cands as $l) {
                if (!in_array($l, $avail[$kindOf[$id]], true) || !isset($pairs[$l]) || !$free($pairs[$l])) continue;
                $got = $l;
                break;
            }
            if ($got === null) return null;
            $letters[$id] = $got;
            $drop($got);
            $drop($pairs[$got]);
            if ($wishes && $A[$id]['letter'] === $got) $kept++;
        }
    }
    if ($wishes) {
        foreach ($order as $id) {
            if (isset($letters[$id])) continue;
            $w = $A[$id]['letter'];
            if ($w === '' || !in_array($w, $avail[$kindOf[$id]], true)) continue;
            $letters[$id] = $w;
            $drop($w);
            $kept++;
        }
    }
    // The others on the outer letters of what is left, to leave room between them on the
    // shooting line: two archers on A-B-C take A and C (same rule as REPARTITION_EPREUVES).
    foreach ($byKind as $kind => $list) {
        $rest = array();
        foreach ($list as $id) if (!isset($letters[$id])) $rest[] = $id;
        $k = count($rest);
        if (!$k) continue;
        $left = $avail[$kind];
        if ($k > count($left)) return null;
        foreach ($rest as $j => $id) $letters[$id] = $left[$k > 1 ? (int) round($j * (count($left) - 1) / ($k - 1)) : 0];
    }
    return array('letters' => $letters, 'kept' => $kept);
}

/**
 * Field settings of a target for one archer: distance range, and the exact faces (TfId) the
 * target accepts. A setting NOT declared imposes nothing — never invent a constraint.
 */
function bk_plan_caps_ok($ctx, $t, $a)
{
    $c = $ctx['caps'][$t] ?? null;
    if (!$c) return true;
    foreach ($a['dist'] as $m) {
        if (!empty($c['min']) && $m < $c['min']) return false;
        if (!empty($c['max']) && $m > $c['max']) return false;
    }
    if (!empty($c['faces']) && $a['face'] > 0 && !in_array($a['face'], array_map('intval', $c['faces']), true)) return false;
    return true;
}

/**
 * The planned targets on the free targets of the departure, in the order of the field: each takes
 * the next free target whose settings accept all its archers (searching on, then from the start:
 * a target skipped for its settings serves later). A target RESERVED to some faces that accepts
 * the group is taken first: it can serve nobody else, and the organiser set it for them. A planned
 * target no target accepts is left out: its archers go to the leftovers.
 */
function bk_plan_numbered($ctx, $plan)
{
    $free = $ctx['free'];
    $n = count($free);
    $used = array();
    $pos = 0;
    $out = array();
    $reserved = array();
    foreach ($free as $idx => $t) if (!empty($ctx['caps'][$t]['faces'])) $reserved[$idx] = true;
    foreach ($plan as $c) {
        $found = null;
        foreach (array(true, false) as $onlyReserved) {
            if ($onlyReserved && !$reserved) continue;
            for ($k = 0; $k < $n && $found === null; $k++) {
                $idx = ($pos + $k) % $n;
                if (isset($used[$idx]) || ($onlyReserved && !isset($reserved[$idx]))) continue;
                $ok = true;
                foreach ($c['ids'] as $id) if (!bk_plan_caps_ok($ctx, $free[$idx], $ctx['archers'][$id])) { $ok = false; break; }
                if ($ok) $found = $idx;
            }
            if ($found !== null) break;
        }
        if ($found === null) continue;
        $used[$found] = true;
        $pos = $found + 1;
        $c['t'] = $free[$found];
        $out[] = $c;
    }
    return $out;
}

/** Problems of a group on one target: [archers over the club quota, two archers of one club alone]. */
function bk_plan_issues($ctx, $ids)
{
    $clubs = array();
    foreach ($ids as $id) {
        $c = ($ctx['archers'][$id] ?? $ctx['fixed'][$id])['club'];
        $clubs[$c] = ($clubs[$c] ?? 0) + 1;
    }
    $over = 0;
    foreach ($clubs as $n) $over += max(0, $n - $ctx['max']);
    return array($over, count($ids) === 2 && count($clubs) === 1 ? 1 : 0);
}

/**
 * Club quota, then no two archers of one club alone: an archer of the target at fault swaps with
 * an archer of another club on another target — the nearest in the order, the one changing the
 * least important criterion first. A swap is kept only when both targets stay possible (layout,
 * settings) and the problems go down.
 */
function bk_plan_swaps($ctx, $plan)
{
    $pos = array();
    $i = 0;
    foreach ($plan as $c) foreach ($c['ids'] as $id) $pos[$id] = $i++;
    for ($round = 0; $round < 20; $round++) {
        $plan = bk_plan_swap_one($ctx, $plan, $pos);
        $before = $plan;
        $plan = bk_plan_swap_two($ctx, $plan, $pos);
        if ($plan === $before) break;
    }
    // Back in the order on each target (letters follow the order).
    foreach ($plan as &$c) usort($c['ids'], function ($x, $y) use ($pos) { return $pos[$x] <=> $pos[$y]; });
    unset($c);
    return $plan;
}

/**
 * Can the two targets take these archers after a swap ($a2, $b2; $a, $b before)? A swap never
 * mixes one more half: that is only for the archers nobody else has room for.
 */
function bk_plan_swap_fits($ctx, $a2, $b2, $a, $b)
{
    $x = bk_plan_fit($ctx, $a2);
    if ($x === null) return false;
    $y = bk_plan_fit($ctx, $b2);
    if ($y === null) return false;
    if (!$x['half'] && !$y['half']) return true;
    return $x['half'] + $y['half'] <= (bk_plan_fit($ctx, $a)['half'] ?? 0) + (bk_plan_fit($ctx, $b)['half'] ?? 0);
}

/** Sum of the problems of two groups. */
function bk_plan_issues2($ctx, $a, $b)
{
    $x = bk_plan_issues($ctx, $a);
    $y = bk_plan_issues($ctx, $b);
    return array($x[0] + $y[0], $x[1] + $y[1]);
}

/**
 * bk_plan_issues() of a target whose archer of club $out is replaced by one of club $in
 * ($out !== $in), from its club counts $count and its current problems $is.
 */
function bk_plan_issues_swap($ctx, $count, $is, $out, $in, $n)
{
    $max = $ctx['max'];
    $over = $is[0] - ($count[$out] > $max ? 1 : 0) + (($count[$in] ?? 0) + 1 > $max ? 1 : 0);
    $pair = 0;
    if ($n === 2) {
        $clubs = count($count) - ($count[$out] === 1 ? 1 : 0) + (empty($count[$in]) ? 1 : 0);
        $pair = $clubs === 1 ? 1 : 0;
    }
    return array($over, $pair);
}

/** Single swaps (see bk_plan_swaps), as long as one lowers the problems. */
function bk_plan_swap_one($ctx, $plan, $pos)
{
    $sum = function ($x, $y) { return array($x[0] + $y[0], $x[1] + $y[1]); };
    for ($guard = 0; $guard < 1000; $guard++) {
        $best = null; $bestCost = null;
        // Problems and club counts of each target: the plan does not change during one pass.
        $iss = array(); $cnt = array();
        foreach ($plan as $ci => $c) {
            $iss[$ci] = bk_plan_issues($ctx, $c['ids']);
            $cnt[$ci] = array();
            foreach ($c['ids'] as $id) {
                $k = ($ctx['archers'][$id] ?? $ctx['fixed'][$id])['club'];
                $cnt[$ci][$k] = ($cnt[$ci][$k] ?? 0) + 1;
            }
        }
        foreach ($plan as $ci => $c) {
            $is = $iss[$ci];
            if (!$is[0] && !$is[1]) continue;
            $count = $cnt[$ci];
            foreach ($c['ids'] as $xi => $x) {
                $cx = $ctx['archers'][$x]['club'];
                if (!$is[1] && $count[$cx] <= $ctx['max']) continue;
                foreach ($plan as $cj => $d) {
                    if ($cj === $ci || $d['dk'] !== $c['dk']) continue;
                    $before = $sum($is, $iss[$cj]);
                    foreach ($d['ids'] as $yi => $y) {
                        $cy = $ctx['archers'][$y]['club'];
                        if ($cy === $cx) continue;
                        $cost = array(bk_plan_gap($ctx, $x, $y), abs($pos[$x] - $pos[$y]));
                        if ($bestCost !== null && $cost >= $bestCost) continue;
                        // Same as bk_plan_issues() on both targets after the swap (x <-> y,
                        // two different clubs), from the club counts.
                        if (($sum(bk_plan_issues_swap($ctx, $count, $iss[$ci], $cx, $cy, count($c['ids'])),
                                bk_plan_issues_swap($ctx, $cnt[$cj], $iss[$cj], $cy, $cx, count($d['ids']))) <=> $before) >= 0) continue;
                        $a2 = $c['ids']; $a2[$xi] = $y;
                        $b2 = $d['ids']; $b2[$yi] = $x;
                        if (!bk_plan_caps_ok($ctx, $c['t'], $ctx['archers'][$y]) || !bk_plan_caps_ok($ctx, $d['t'], $ctx['archers'][$x])) continue;
                        if (!bk_plan_swap_fits($ctx, $a2, $b2, $c['ids'], $d['ids'])) continue;
                        $best = array($ci, $xi, $cj, $yi);
                        $bestCost = $cost;
                    }
                }
            }
        }
        if ($best === null) break;
        list($ci, $xi, $cj, $yi) = $best;
        $x = $plan[$ci]['ids'][$xi];
        $plan[$ci]['ids'][$xi] = $plan[$cj]['ids'][$yi];
        $plan[$cj]['ids'][$yi] = $x;
    }
    return $plan;
}

/**
 * One swap of TWO archers of a club over its quota against two archers of another target: what
 * a single swap cannot do when a half of the buttress must change family (two 60s of one club
 * against two 40s of other clubs). Targets near in the order only (ten on each side).
 */
function bk_plan_swap_two($ctx, $plan, $pos)
{
    $keys = array_keys($plan);
    $best = null; $bestCost = null;
    $iss = array();
    foreach ($plan as $ci => $c) $iss[$ci] = bk_plan_issues($ctx, $c['ids']);
    foreach ($keys as $ri => $ci) {
        $c = $plan[$ci];
        $is = $iss[$ci];
        if (!$is[0]) continue;
        $count = array();
        foreach ($c['ids'] as $id) $count[$ctx['archers'][$id]['club']][] = $id;
        foreach ($count as $club => $ids) {
            if (count($ids) <= $ctx['max']) continue;
            for ($a = 0; $a < count($ids); $a++) for ($b = $a + 1; $b < count($ids); $b++) {
                $x1 = $ids[$a]; $x2 = $ids[$b];
                for ($rj = max(0, $ri - 10); $rj <= min(count($keys) - 1, $ri + 10); $rj++) {
                    $cj = $keys[$rj];
                    $d = $plan[$cj];
                    if ($cj === $ci || $d['dk'] !== $c['dk']) continue;
                    $before = array($is[0] + $iss[$cj][0], $is[1] + $iss[$cj][1]);
                    $n = count($d['ids']);
                    for ($p = 0; $p < $n; $p++) for ($q = $p + 1; $q < $n; $q++) {
                        $y1 = $d['ids'][$p]; $y2 = $d['ids'][$q];
                        if ($ctx['archers'][$y1]['club'] === $club || $ctx['archers'][$y2]['club'] === $club) continue;
                        $cost = array(max(bk_plan_gap($ctx, $x1, $y1), bk_plan_gap($ctx, $x2, $y2)), abs($pos[$x1] - $pos[$y1]));
                        if ($bestCost !== null && $cost >= $bestCost) continue;
                        $a2 = array_values(array_diff($c['ids'], array($x1, $x2)));
                        $a2[] = $y1; $a2[] = $y2;
                        $b2 = array_values(array_diff($d['ids'], array($y1, $y2)));
                        $b2[] = $x1; $b2[] = $x2;
                        if ((bk_plan_issues2($ctx, $a2, $b2) <=> $before) >= 0) continue;
                        if (!bk_plan_caps_ok($ctx, $c['t'], $ctx['archers'][$y1]) || !bk_plan_caps_ok($ctx, $c['t'], $ctx['archers'][$y2])
                            || !bk_plan_caps_ok($ctx, $d['t'], $ctx['archers'][$x1]) || !bk_plan_caps_ok($ctx, $d['t'], $ctx['archers'][$x2])) continue;
                        if (!bk_plan_swap_fits($ctx, $a2, $b2, $c['ids'], $d['ids'])) continue;
                        $best = array($ci, $a2, $cj, $b2);
                        $bestCost = $cost;
                    }
                }
            }
        }
    }
    if ($best !== null) {
        $plan[$best[0]]['ids'] = $best[1];
        $plan[$best[2]]['ids'] = $best[3];
    }
    return $plan;
}

/* ---- Leftovers, repairs, counters --------------------------------------------------------- */

/** Occupants of every target: [t => [letter => archer]] (archers already placed + $places). */
function bk_plan_occupants($ctx, $places)
{
    $occ = array();
    foreach ($ctx['fixed'] as $f) $occ[$f['t']][$f['l']] = $f;
    foreach ($places as $id => $p) $occ[$p['t']][$p['l']] = $ctx['archers'][$id];
    return $occ;
}

/**
 * Can archer $a go on target $t, letter $l, given its occupants? Returns null or [overQuota, mixes a
 * 40 and a triple face, mixes two drawings of 40 triple faces on a half (last resort: $ctx['loose'])].
 */
function bk_plan_slot_cost($ctx, $occ, $t, $l, $a)
{
    $here = $occ[$t] ?? array();
    if (isset($here[$l])) return null;
    $wheel = $a['wheel'];
    foreach ($here as $o) {
        if ($o['dk'] !== $a['dk']) return null;
        if ($o['wheel']) $wheel = true;
    }
    $pairs = bk_wheel_pairs($ctx['rhythm']);
    if ($pairs) {
        // The place beside a wheelchair archer stays empty; a wheelchair archer needs it free.
        if ($a['wheel'] && (!isset($pairs[$l]) || isset($here[$pairs[$l]]))) return null;
        foreach ($here as $ol => $o) if (!empty($o['wheel']) && ($pairs[$ol] ?? '') === $l) return null;
    } elseif ($wheel && count($here) + 1 >= 4) {
        return null;
    }
    if (!bk_plan_caps_ok($ctx, $t, $a)) return null;
    $mix = 0;
    $half = 0;
    foreach ($a['fams'] as $d => $f) {
        $by = array($l => $f);
        $ph = array($l => $a['phys'][$d] ?? $f);
        foreach ($here as $ol => $o) {
            $by[$ol] = $o['fams'][$d] ?? $o['fams'][0];
            $ph[$ol] = $o['phys'][$d] ?? ($o['phys'][0] ?? $by[$ol]);
        }
        $r = bk_target_layout($ctx['disc'], $ctx['rhythm'], $by, $ph);
        if (!$r['ok']) {
            if (!$ctx['loose'] || !$r['half']) return null;
            // A half already mixed costs nothing more to an archer going on the other one.
            unset($by[$l], $ph[$l]);
            if ($r['half'] > ($by ? bk_target_layout($ctx['disc'], $ctx['rhythm'], $by, $ph)['half'] : 0)) $half = 1;
        }
        if ($r['mixed40tri']) $mix = 1;
    }
    $club = 0;
    foreach ($here as $o) if ($o['club'] === $a['club']) $club++;
    return array($club >= $ctx['max'] ? 1 : 0, $mix, $half);
}

/**
 * Second pass: the archers the plan could not take go wherever they still can — a target
 * already in use first (archers already placed included), then an empty one in the order of
 * the field.
 */
function bk_plan_leftovers($ctx, $places)
{
    $occ = bk_plan_occupants($ctx, $places);
    foreach ($ctx['archers'] as $id => $a) {
        if (isset($places[$id])) continue;
        $best = null; $bestKey = null;
        foreach ($ctx['targets'] as $rank => $t) {
            if (empty($occ[$t])) continue;
            foreach ($ctx['letters'] as $l) {
                $cost = bk_plan_slot_cost($ctx, $occ, $t, $l, $a);
                if ($cost === null) continue;
                $key = array($cost[2], $cost[0], $cost[1], $rank, $l);
                if ($best === null || $key < $bestKey) { $best = array($t, $l); $bestKey = $key; }
            }
        }
        if ($best === null || $bestKey[0] || $bestKey[1]) {
            // No room within the quota on a target in use: the first empty target that takes them.
            foreach ($ctx['targets'] as $t) {
                if (!empty($occ[$t]) || bk_plan_slot_cost($ctx, $occ, $t, 'A', $a) === null) continue;
                $best = array($t, 'A');
                break;
            }
        }
        if ($best === null) continue;
        $places[$id] = array('t' => $best[0], 'l' => $best[1]);
        $occ[$best[0]][$best[1]] = $a;
    }
    return $places;
}

/**
 * Rules of the regulations (B.1.2) checked on every target, repaired once the plan is filled:
 * no archer ALONE on a target, not TWO archers of one club alone (they would mark each other's
 * scores), not 4 archers on a target where an archer in a WHEELCHAIR shoots. Moves only archers
 * this plan placed, one at a time, onto targets already in use, each move kept only when it does
 * not break a rule of higher priority (club quota, physical layout).
 */
function bk_plan_repair($ctx, $places)
{
    for ($guard = 0; $guard < 200; $guard++) {
        $occ = bk_plan_occupants($ctx, $places);
        $move = bk_plan_repair_one($ctx, $places, $occ);
        if ($move === null) break;
        list($id, $t, $l) = $move;
        $places[$id] = array('t' => $t, 'l' => $l);
    }
    return $places;
}

/** Problems of one target: [alone, same-club pair, no free place beside a wheelchair archer]. */
function bk_plan_target_issues($ctx, $here)
{
    $n = count($here);
    $alone = $n === 1 ? 1 : 0;
    $pair = 0;
    if ($n === 2) {
        $c = array_values(array_map(function ($o) { return $o['club']; }, $here));
        $pair = $c[0] === $c[1] ? 1 : 0;
    }
    $wheel = 0;
    $pairs = bk_wheel_pairs($ctx['rhythm']);
    foreach ($here as $l => $o) {
        if (empty($o['wheel'])) continue;
        if ($pairs ? (!isset($pairs[$l]) || isset($here[$pairs[$l]])) : $n >= 4) { $wheel = 1; break; }
    }
    return array($alone, $pair, $wheel);
}

/** The best single move that removes a problem without creating a worse one; null: none. */
function bk_plan_repair_one($ctx, $places, $occ)
{
    $before = bk_plan_repair_score($ctx, $occ);
    $best = null; $bestScore = $before;
    // Whether each target has a problem: $occ does not change in this pass.
    $bad = array();
    foreach ($occ as $t => $here) $bad[$t] = $here ? array_sum(bk_plan_target_issues($ctx, $here)) > 0 : false;
    foreach ($places as $id => $p) {
        $a = $ctx['archers'][$id];
        $issues = $bad[$p['t']];
        foreach (array_keys($occ) as $t) {
            if ($t === $p['t'] || empty($occ[$t])) continue;   // never open a new target to fix one
            if (!$issues && !$bad[$t]) continue;
            foreach ($ctx['letters'] as $l) {
                $occ2 = $occ;
                unset($occ2[$p['t']][$p['l']]);
                if (!$occ2[$p['t']]) unset($occ2[$p['t']]);
                $cost = bk_plan_slot_cost($ctx, $occ2, $t, $l, $a);
                if ($cost === null || $cost[0] || $cost[2]) continue;   // the club quota comes first
                $occ2[$t][$l] = $a;
                $score = bk_plan_repair_score($ctx, $occ2);
                if ($score < $bestScore) { $best = array($id, $t, $l); $bestScore = $score; }
            }
        }
    }
    return $best;
}

/** What the repair minimises, by priority: halves mixing two drawings (last resort only), quota, same-club pairs, archers alone, wheelchair, 40 + triple. */
function bk_plan_repair_score($ctx, $occ)
{
    $half = 0; $over = 0; $pairs = 0; $alone = 0; $wheel = 0; $mixed = 0;
    foreach ($occ as $here) {
        if (!$here) continue;
        $n = array();
        foreach ($here as $o) $n[$o['club']] = ($n[$o['club']] ?? 0) + 1;
        foreach ($n as $c) $over += max(0, $c - $ctx['max']);
        list($a, $p, $w) = bk_plan_target_issues($ctx, $here);
        $alone += $a; $pairs += $p; $wheel += $w;
        if (bk_plan_mixed40tri($here)) $mixed++;
        if ($ctx['loose']) $half += bk_plan_mixed_half($ctx, $here);
    }
    return array($half, $over, $pairs, $alone, $wheel, $mixed);
}

/** Does a target carry a 40 and a 40 triple at one of its distances? */
function bk_plan_mixed40tri($here)
{
    $first = reset($here);
    for ($d = 0; $d < count($first['fams']); $d++) {
        $f = array();
        foreach ($here as $o) $f[] = $o['fams'][$d] ?? $o['fams'][0];
        if (in_array('40', $f, true) && in_array('tri', $f, true)) return true;
    }
    return false;
}

/** Halves of a target carrying two drawings of 40 triple faces ($here: letter => archer). */
function bk_plan_mixed_half($ctx, $here)
{
    $half = 0;
    for ($d = 0; $d < count(reset($here)['fams']); $d++) {
        $by = array(); $ph = array();
        foreach ($here as $l => $o) {
            $by[$l] = $o['fams'][$d] ?? $o['fams'][0];
            $ph[$l] = $o['phys'][$d] ?? ($o['phys'][0] ?? $by[$l]);
        }
        $half = max($half, bk_target_layout($ctx['disc'], $ctx['rhythm'], $by, $ph)['half']);
    }
    return $half;
}

/**
 * Places a target can still take of one profile, around its occupants ($occ[$t]): archers of
 * that profile are added one by one while a letter accepts them (layout, settings, wheelchair
 * rule). The gauge of the registration and the places of an event come from here.
 */
function bk_plan_room($ctx, $occ, $t, $a)
{
    $a = bk_plan_norm($a);
    $n = 0;
    for ($guard = 0; $guard < count($ctx['letters']); $guard++) {
        $slot = null;
        foreach ($ctx['letters'] as $l) {
            $cost = bk_plan_slot_cost($ctx, $occ, $t, $l, $a);
            if ($cost === null) continue;
            $c = 2 * $cost[2] + $cost[1];
            if ($slot === null || $c < $slot[1]) $slot = array($l, $c);
        }
        if ($slot === null) break;
        $occ[$t][$slot[0]] = $a;
        $n++;
    }
    return $n;
}

/** Is the wish of archer $id met where everyone stands ($where: id => [t, l])? */
function bk_plan_wish_met($ctx, $where, $id)
{
    $a = $ctx['archers'][$id];
    if (!isset($where[$id])) return false;
    if ($a['letter'] !== '' && $where[$id]['l'] !== $a['letter']) return false;
    if ($a['with'] !== null && (!isset($where[$a['with']]) || $where[$a['with']]['t'] !== $where[$id]['t'])) return false;
    return true;
}

/** The wishes met, one 0/1 per archer with a wish, the oldest registration first. */
function bk_plan_wish_vector($ctx, $places)
{
    $where = array();
    foreach ($ctx['fixed'] as $id => $f) $where[$id] = array('t' => $f['t'], 'l' => $f['l']);
    foreach ($places as $id => $p) $where[$id] = $p;
    $ids = array();
    foreach ($ctx['archers'] as $id => $a) if ($a['letter'] !== '' || $a['with'] !== null) $ids[] = $id;
    $v = array();
    foreach (bk_plan_by_seniority($ctx['archers'], $ids) as $id) $v[] = bk_plan_wish_met($ctx, $where, $id) ? 1 : 0;
    return $v;
}

/** Can every archer on target $t stand where they are ($here: letter => archer)? */
function bk_plan_target_ok($ctx, $t, $here)
{
    $o = array();
    foreach ($here as $l => $a) {
        if (bk_plan_slot_cost($ctx, array($t => $o), $t, $l, $a) === null) return false;
        $o[$l] = $a;
    }
    return true;
}

/**
 * Last pass: the letter wishes still unmet, the oldest registration first. An archer takes the
 * letter asked for by swapping with the archer on it (same target), or with an archer of the
 * same profile on another target (same distance, face, bow, age, sex: the organiser's order is
 * untouched). A change is kept only when no rule gets worse (club quota, same-club pairs, archer
 * alone, wheelchair, 40 with triple) and the wishes met, read from the oldest, gain — a newer
 * wish never costs an older one. Archers already placed never move.
 */
function bk_plan_wish_swaps($ctx, $places)
{
    for ($guard = 0; $guard < 200; $guard++) {
        $occ = bk_plan_occupants($ctx, $places);
        $score = bk_plan_repair_score($ctx, $occ);
        $vec = bk_plan_wish_vector($ctx, $places);
        $done = false;
        $wishers = array();
        foreach ($ctx['archers'] as $id => $a) if ($a['letter'] !== '' && isset($places[$id]) && $places[$id]['l'] !== $a['letter']) $wishers[] = $id;
        foreach (bk_plan_by_seniority($ctx['archers'], $wishers) as $x) {
            $W = $ctx['archers'][$x]['letter'];
            if (!in_array($W, $ctx['letters'], true)) continue;
            $px = $places[$x];
            $moves = array();
            // Same target: take the letter, swapping with whoever stands on it (indoors, an archer
            // of the same face: the halves of a shared target stay in the order of the faces).
            $h = $occ[$px['t']][$W] ?? null;
            if ($h === null) $moves[] = array($x => array('t' => $px['t'], 'l' => $W));
            elseif (isset($places[$h['id']]) && (!$ctx['halves'] || $h['fk'] === $ctx['archers'][$x]['fk'])) $moves[] = array($x => array('t' => $px['t'], 'l' => $W), $h['id'] => $px);
            // Another target: swap with an archer of the same profile there.
            foreach ($places as $y => $py) {
                if ($y === $x || $py['t'] === $px['t'] || bk_plan_gap($ctx, $x, $y) !== 0) continue;
                $on = $occ[$py['t']][$W] ?? null;
                if ($on !== null && $on['id'] !== $y) continue;   // the letter is someone else's
                $moves[] = array($x => array('t' => $py['t'], 'l' => $W), $y => $px);
            }
            foreach ($moves as $mv) {
                $try = $places;
                foreach ($mv as $id => $p) $try[$id] = $p;
                $occ2 = bk_plan_occupants($ctx, $try);
                $ok = true;
                foreach ($mv as $p) if (!bk_plan_target_ok($ctx, $p['t'], $occ2[$p['t']])) { $ok = false; break; }
                if (!$ok) continue;
                if (bk_plan_repair_score($ctx, $occ2) > $score) continue;
                $vec2 = bk_plan_wish_vector($ctx, $try);
                $gain = 0;
                foreach ($vec as $i => $v) if ($vec2[$i] !== $v) { $gain = $vec2[$i] > $v ? 1 : -1; break; }
                if ($gain <= 0) continue;
                $places = $try;
                $done = true;
                break 2;
            }
        }
        if (!$done) break;
    }
    return $places;
}

/** Wishes asked and kept. */
function bk_plan_wishes($ctx, $places)
{
    $where = array();
    foreach ($ctx['fixed'] as $id => $f) $where[$id] = array('t' => $f['t'], 'l' => $f['l']);
    foreach ($places as $id => $p) $where[$id] = $p;
    $asked = 0; $kept = 0;
    foreach ($ctx['archers'] as $id => $a) {
        if ($a['letter'] === '' && $a['with'] === null) continue;
        $asked++;
        if (!isset($where[$id])) continue;
        $ok = true;
        if ($a['letter'] !== '' && $where[$id]['l'] !== $a['letter']) $ok = false;
        if ($a['with'] !== null && (!isset($where[$a['with']]) || $where[$a['with']]['t'] !== $where[$id]['t'])) $ok = false;
        if ($ok) $kept++;
    }
    return array('asked' => $asked, 'kept' => $kept);
}

function bk_plan_result($ctx, $places)
{
    $occ = bk_plan_occupants($ctx, $places);
    $touched = array();
    foreach ($places as $p) $touched[$p['t']] = true;
    $over = 0; $mixed = 0; $half = 0; $alone = 0; $pairs = 0; $wheel = 0;
    foreach (array_keys($touched) as $t) {
        list($ia, $ip, $iw) = bk_plan_target_issues($ctx, $occ[$t]);
        $alone += $ia; $pairs += $ip; $wheel += $iw;
        $n = array();
        foreach ($occ[$t] as $o) $n[$o['club']] = ($n[$o['club']] ?? 0) + 1;
        foreach ($n as $c) $over += max(0, $c - $ctx['max']);
        if (bk_plan_mixed40tri($occ[$t])) $mixed++;
        $half += bk_plan_mixed_half($ctx, $occ[$t]);
    }
    $unplaced = array();
    foreach (array_keys($ctx['archers']) as $id) if (!isset($places[$id])) $unplaced[] = $id;
    return array('places' => $places, 'unplaced' => $unplaced, 'overQuota' => $over,
                 'mixed40tri' => $mixed, 'mixedHalf' => $half, 'alone' => $alone, 'sameClubPairs' => $pairs,
                 'wheelchairFull' => $wheel, 'wishes' => bk_plan_wishes($ctx, $places));
}
