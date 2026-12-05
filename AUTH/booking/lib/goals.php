<?php
/**
 * booking/lib/goals.php — season goals of "Mon suivi": one goal per season and category, a
 * category being a discipline, a bow, a distance and a face (a peg), the combinations of the
 * statistics (lib/stats.php: key "disc|bow|dist|face"). Any category the French set offers to the
 * archer's age class can be chosen, shot before or not (goal-categories.json, built from the set:
 * see its "_source"). Each criterion is optional (0 / '' = not set):
 *
 * - the level of competition to take part in: a club competition, a departmental, regional or
 *   national championship — read from the competition's name, or ticked by the archer when the
 *   name does not tell (BgLevelDone);
 * - a number of competitions to shoot in the category;
 * - a score to reach (best round of the season) — in Beursault honours and points, kept as one
 *   number the way the federation's export writes it: honours × 1000 + points;
 * - a mean to reach over the 3 best complete rounds of the season (not in Beursault);
 * - in duels, an average per arrow and a share of matches won — duels of this server (Finals) and
 *   of World Archery when it publishes the arrows; none in nature and Beursault.
 *
 * Where the archer stands comes from the competitions known here: this server, the imported
 * federation record and World Archery, all merged by bk_stats_rounds(). Nothing is predicted.
 */
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/compstats.php';

const BK_GOAL_BEST_N = 3;

/** Competition levels, lowest first: club competition, departmental, regional, national championship. */
function bk_goal_levels()
{
    return array('S', 'D', 'R', 'F');
}

/** Disciplines of the goals, in the form's order. */
function bk_goal_discs()
{
    return array('indoor', 'outdoor_int', 'outdoor_nat', 'field', '3d', 'nature', 'beursault');
}

/** Categories of the French set: [disc => [bow => ['name', 'ages' => [age => [['dist', 'face', 'label']]]]]]. */
function bk_goal_catalog()
{
    static $cat = null;
    if ($cat === null) {
        $j = json_decode((string) @file_get_contents(__DIR__ . '/goal-categories.json'), true);
        $cat = is_array($j['disciplines'] ?? null) ? $j['disciplines'] : array();
    }
    return $cat;
}

/** Best value of one arrow in duels of a discipline; 0 = no duels. */
function bk_goal_duel_arrow_max($disc)
{
    $m = array('indoor' => 10, 'outdoor_int' => 10, 'outdoor_nat' => 10, 'field' => 6, '3d' => 11);
    return $m[$disc] ?? 0;
}

/** Whether a discipline counts its rounds in honours and points (Beursault). */
function bk_goal_is_bsl($disc)
{
    return $disc === 'beursault';
}

/** Parts of a category key: ['disc', 'bow', 'dist', 'face']. */
function bk_goal_key_parts($key)
{
    $p = explode('|', (string) $key) + array('', '', '0', '');
    return array('disc' => $p[0], 'bow' => $p[1], 'dist' => intval($p[2]), 'face' => (string) $p[3]);
}

/**
 * Names of a category: ['disc', 'bow', 'bowName', 'where'] — from the archer's rounds when they
 * shot it (the names of their competitions), otherwise from the set's catalogue.
 */
function bk_goal_describe($key, $combo = null)
{
    $p = bk_goal_key_parts($key);
    if ($combo) return array('disc' => $p['disc'], 'bow' => $p['bow'], 'bowName' => $combo['bowName'], 'where' => bk_stats_combo_where($combo));
    $bow = bk_goal_catalog()[$p['disc']][$p['bow']] ?? null;
    $label = '';
    if ($bow) {
        foreach ($bow['ages'] as $list) foreach ($list as $e) if ($e['dist'] === $p['dist'] && $e['face'] === $p['face']) { $label = $e['label']; break 2; }
    }
    $where = trim(($p['dist'] > 0 ? $p['dist'] . ' m' : '') . ($label !== '' ? ' · ' . $label : ''), ' ·');
    return array('disc' => $p['disc'], 'bow' => $p['bow'], 'bowName' => $bow ? $bow['name'] : $p['bow'], 'where' => $where);
}

/** "Discipline · Bow · 18 m · 40 cm". */
function bk_goal_name($key, $combo = null)
{
    $d = bk_goal_describe($key, $combo);
    return bk_t('DistDisc' . $d['disc']) . ' · ' . $d['bowName'] . ($d['where'] !== '' ? ' · ' . $d['where'] : '');
}

/**
 * Maximum score of a category: its latest round that knows it, otherwise the discipline's full
 * round; 0 when unknown (nature: the courses differ).
 */
function bk_goal_max($key, $combo = null)
{
    if ($combo) foreach (array_reverse($combo['rounds']) as $r) if (intval($r['max']) > 0) return intval($r['max']);
    $d = array('indoor' => 600, 'outdoor_int' => 720, 'outdoor_nat' => 720, 'field' => 432, '3d' => 528);
    return $d[bk_goal_key_parts($key)['disc']] ?? 0;
}

/** Federation season of today. */
function bk_goal_season_now()
{
    return bk_stats_season(gmdate('Y-m-d'));
}

/** "2026-2027" for season 2027. */
function bk_goal_season_label($season)
{
    return (intval($season) - 1) . '-' . intval($season);
}

/**
 * Age class of a licence in a season (the bounds of bk_age_class, the season being the year it
 * ends in), '' when the year of birth is unknown.
 */
function bk_goal_age($licence, $season)
{
    $y = bk_pal_birth_year($licence);
    if ($y <= 0) return '';
    $age = intval($season) - $y;
    foreach (array(10 => 'U11', 12 => 'U13', 14 => 'U15', 17 => 'U18', 20 => 'U21', 39 => 'S1', 59 => 'S2') as $max => $cls) {
        if ($age <= $max) return $cls;
    }
    return 'S3';
}

/**
 * Categories the form offers for these age classes ('' = unknown: all of them): [disc => [bow =>
 * ['name', 'ages' => [age => [['dist', 'face', 'label']]]]]] — plus $keep, keys of goals already
 * set, offered whatever the age (an older goal stays editable).
 */
function bk_goal_options(array $ages, array $keep = array())
{
    $out = array();
    $any = in_array('', $ages, true);
    foreach (bk_goal_catalog() as $disc => $bows) {
        foreach ($bows as $bow => $x) {
            foreach ($x['ages'] as $age => $list) {
                if (!$any && !in_array($age, $ages, true)) continue;
                $out[$disc][$bow]['name'] = $x['name'];
                $out[$disc][$bow]['ages'][$age] = $list;
            }
        }
    }
    foreach ($keep as $key => $combo) {
        $p = bk_goal_key_parts($key);
        $d = bk_goal_describe($key, $combo);
        $have = false;
        foreach ($out[$p['disc']][$p['bow']]['ages'] ?? array() as $list) {
            foreach ($list as $e) if ($e['dist'] === $p['dist'] && $e['face'] === $p['face']) $have = true;
        }
        if ($have) continue;
        $label = $combo ? (string) $combo['faceLabel'] : '';
        $out[$p['disc']][$p['bow']]['name'] = $out[$p['disc']][$p['bow']]['name'] ?? $d['bowName'];
        $out[$p['disc']][$p['bow']]['ages']['*'][] = array('dist' => $p['dist'], 'face' => $p['face'], 'label' => $label);
    }
    return $out;
}

/** Whether a key is one of bk_goal_options() (whatever the age). */
function bk_goal_offered($key, array $options)
{
    $p = bk_goal_key_parts($key);
    foreach ($options[$p['disc']][$p['bow']]['ages'] ?? array() as $list) {
        foreach ($list as $e) if ($e['dist'] === $p['dist'] && $e['face'] === $p['face']) return true;
    }
    return false;
}

/**
 * Level of a competition from its name: 'F' national championship, 'R' regional, 'D' departmental,
 * 'S' anything else. Organisers write the names by hand: the common forms only, the archer ticks the
 * level when theirs is not recognised.
 */
function bk_goal_comp_level($name)
{
    $n = mb_strtolower((string) $name);
    $n = strtr($n, array('é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e'));
    if (preg_match('/championnats? (de france|national)|\bcdf\b/u', $n)) return 'F';
    if (preg_match('/championnats? (regional|de (la )?region|de ligue)|\bc\.?r\.?\b/u', $n)) return 'R';
    if (preg_match('/championnats? (departemental|du departement|de departement)|\bc\.?d\.?\b/u', $n)) return 'D';
    return 'S';
}

/**
 * Duels of some rounds (their competition's matches): ['won', 'lost', 'arrows', 'points'] — those of
 * this server from Finals (a match counts once decided, a bye never), those of World Archery from the
 * copy of its results (arrows only when it publishes them).
 */
function bk_goal_duels(array $rounds)
{
    $out = array('won' => 0, 'lost' => 0, 'arrows' => 0, 'points' => 0);
    $enIds = array(); $seen = array();
    foreach ($rounds as $r) {
        if (!empty($r['enid'])) {
            $enIds[intval($r['enid'])] = true;
        } elseif (!empty($r['wa'])) {
            $k = $r['wa']['comp'] . '|' . $r['wa']['cat'];
            if (isset($seen[$k])) continue;
            $seen[$k] = true;
            $out['won'] += intval($r['wa']['won']);
            $out['lost'] += intval($r['wa']['lost']);
            foreach ((array) ($r['wa']['dspread'] ?? array()) as $v => $n) {
                $out['arrows'] += intval($n);
                $out['points'] += bk_wh_arrow_value($v) * intval($n);
            }
        }
    }
    if ($enIds) {
        $L = bk_cs_letters();
        $rs = safe_r_sql("SELECT me.FinAthlete, me.FinWinLose AS Won, op.FinWinLose AS OpWon, me.FinArrowstring, me.FinTiebreak
            FROM Finals me
            INNER JOIN Finals op ON op.FinTournament = me.FinTournament AND op.FinEvent = me.FinEvent AND op.FinMatchNo = (me.FinMatchNo ^ 1)
            WHERE me.FinAthlete IN (" . implode(',', array_keys($enIds)) . ") AND op.FinAthlete > 0");
        while ($m = safe_fetch($rs)) {
            if (intval($m->Won)) $out['won']++;
            elseif (intval($m->OpWon)) $out['lost']++;
            else continue;
            $s = (string) $m->FinArrowstring . (string) $m->FinTiebreak;
            // bytes: one ASCII letter per arrow
            for ($i = 0; $i < strlen($s); $i++) {
                if (!isset($L[$s[$i]])) continue;
                $out['arrows']++;
                $out['points'] += $L[$s[$i]][1];
            }
        }
    }
    return $out;
}

/** Value of a round for the score criterion: its score, honours × 1000 + points in Beursault. */
function bk_goal_round_value(array $r, $bsl)
{
    return $bsl ? intval($r['honours'] ?? 0) * 1000 + intval($r['score']) : intval($r['score']);
}

/** "12 honours · 34 points" for a Beursault value. */
function bk_goal_bsl_text($v)
{
    return bk_t('GoalBslValue', array('h' => intdiv(intval($v), 1000), 'p' => intval($v) % 1000));
}

/**
 * Where the archer stands in a category in a season: ['n' => complete rounds, 'comps' =>
 * competitions shot, 'best' (bk_goal_round_value), 'mean' => mean score of the BK_GOAL_BEST_N best
 * (of all when fewer), 'level' => highest level of competition shot ('' none) and the round,
 * 'duels' => bk_goal_duels()].
 */
function bk_goal_standing($key, $combo, $season)
{
    $season = intval($season);
    $bsl = bk_goal_is_bsl(bk_goal_key_parts($key)['disc']);
    $all = array();
    if ($combo) foreach ($combo['rounds'] as $r) if (bk_stats_season($r['date']) === $season) $all[] = $r;
    $done = array_values(array_filter($all, function ($r) { return $r['complete']; }));
    usort($done, function ($a, $b) { return $b['score'] - $a['score'] ?: strcmp($a['date'], $b['date']); });
    $top = array_slice($done, 0, BK_GOAL_BEST_N);
    $sum = 0; $best = 0;
    foreach ($top as $r) $sum += $r['score'];
    foreach ($done as $r) $best = max($best, bk_goal_round_value($r, $bsl));
    $comps = array(); $level = ''; $levelRound = null;
    $order = array_flip(bk_goal_levels());
    foreach ($all as $r) {
        $comps[$r['date'] . '|' . $r['name']] = true;
        $lv = bk_goal_comp_level($r['name']);
        if ($level === '' || $order[$lv] > $order[$level]) { $level = $lv; $levelRound = $r; }
    }
    return array('n' => count($done), 'comps' => count($comps), 'best' => $best, 'mean' => $top ? $sum / count($top) : 0,
                 'level' => $level, 'levelRound' => $levelRound, 'duels' => bk_goal_duel_arrow_max(bk_goal_key_parts($key)['disc']) ? bk_goal_duels($all) : null);
}

/** A number with the visitor's decimal separator: 548.33 → "548,33" (2 decimals, none when whole). */
function bk_goal_dec($v)
{
    $seps = bk_number_seps();
    return floor($v) == $v ? number_format($v, 0, $seps['dec'], '') : number_format($v, 2, $seps['dec'], '');
}

/**
 * Each criterion of a goal against the standing: [['id', 'label', 'have' (text), 'want' (text),
 * 'ok' (bool), 'pct' (0-100), 'note' (text)]], in the form's order.
 */
function bk_goal_criteria($g, array $st)
{
    $bsl = bk_goal_is_bsl(bk_goal_key_parts($g->BgCombo)['disc']);
    $pct = function ($have, $want) { return $want > 0 ? max(0, min(100, $have / $want * 100)) : 0; };
    $out = array();
    if ($g->BgLevel !== '') {
        $order = array_flip(bk_goal_levels());
        $ok = !empty($g->BgLevelDone) || ($st['level'] !== '' && $order[$st['level']] >= $order[$g->BgLevel]);
        $note = '';
        if (!empty($g->BgLevelDone)) $note = bk_t('GoalLevelTicked');
        elseif ($ok && $st['levelRound']) $note = $st['levelRound']['name'];
        $out[] = array('id' => 'level', 'label' => bk_t('GoalCLevel'), 'have' => '', 'want' => bk_t('GoalLvl' . $g->BgLevel),
                       'ok' => $ok, 'pct' => $ok ? 100 : 0, 'note' => $note);
    }
    if (intval($g->BgComps) > 0) {
        $out[] = array('id' => 'comps', 'label' => bk_t('GoalCComps'), 'have' => (string) $st['comps'], 'want' => (string) intval($g->BgComps),
                       'ok' => $st['comps'] >= intval($g->BgComps), 'pct' => $pct($st['comps'], intval($g->BgComps)), 'note' => '');
    }
    if (intval($g->BgScore) > 0) {
        $want = intval($g->BgScore);
        $out[] = array('id' => 'score', 'label' => bk_t('GoalCScore'),
                       'have' => $st['n'] ? ($bsl ? bk_goal_bsl_text($st['best']) : (string) $st['best']) : '—',
                       'want' => $bsl ? bk_goal_bsl_text($want) : (string) $want,
                       'ok' => $st['best'] >= $want,
                       // Beursault: the bar follows the honours, what ranks first.
                       'pct' => $bsl ? $pct(intdiv($st['best'], 1000), max(1, intdiv($want, 1000))) : $pct($st['best'], $want), 'note' => '');
    }
    if ((float) $g->BgMean > 0 && !$bsl) {
        $full = $st['n'] >= BK_GOAL_BEST_N;
        $out[] = array('id' => 'mean', 'label' => bk_t('GoalCMean', BK_GOAL_BEST_N), 'have' => $st['n'] ? bk_goal_dec(round($st['mean'], 2)) : '—',
                       'want' => bk_goal_dec((float) $g->BgMean), 'ok' => $full && round($st['mean'], 2) >= (float) $g->BgMean,
                       'pct' => $pct($st['mean'], (float) $g->BgMean), 'note' => $st['n'] && !$full ? bk_t('GoalMeanOver', $st['n']) : '');
    }
    $d = $st['duels'];
    if ($d !== null && (float) $g->BgArrow > 0) {
        $avg = $d['arrows'] ? $d['points'] / $d['arrows'] : 0;
        $out[] = array('id' => 'arrow', 'label' => bk_t('GoalCArrow'), 'have' => $d['arrows'] ? bk_goal_dec(round($avg, 2)) : '—',
                       'want' => bk_goal_dec((float) $g->BgArrow), 'ok' => $d['arrows'] > 0 && round($avg, 2) >= (float) $g->BgArrow,
                       'pct' => $pct($avg, (float) $g->BgArrow), 'note' => $d['arrows'] ? bk_t('GoalArrowsN', $d['arrows']) : '');
    }
    if ($d !== null && intval($g->BgWinPct) > 0) {
        $n = $d['won'] + $d['lost'];
        $p = $n ? $d['won'] / $n * 100 : 0;
        $out[] = array('id' => 'win', 'label' => bk_t('GoalCWin'), 'have' => $n ? intval(round($p)) . ' %' : '—', 'want' => intval($g->BgWinPct) . ' %',
                       'ok' => $n > 0 && $p >= intval($g->BgWinPct), 'pct' => $pct($p, intval($g->BgWinPct)),
                       'note' => $n ? bk_t('GoalWonLost', array('w' => $d['won'], 'l' => $d['lost'])) : '');
    }
    return $out;
}

// ---- Storage ----

/** Goals of a licence (one season, or all), newest season first. */
function bk_goal_list($licence, $season = null)
{
    bk_schema();
    $rs = safe_r_sql("SELECT * FROM BookingSeasonGoals WHERE BgLicence = " . StrSafe_DB($licence)
        . ($season !== null ? " AND BgSeason = " . intval($season) : '') . " ORDER BY BgSeason DESC, BgCombo");
    $out = array();
    while ($g = safe_fetch($rs)) $out[] = $g;
    return $out;
}

/**
 * A decimal number typed by a person, with a comma or a point ("548,5", "548.5", "9,25"), spaces
 * ignored; null when it is not one, 0 when empty.
 */
function bk_goal_parse_dec($s)
{
    $s = str_replace(array(' ', "\xc2\xa0", "\xe2\x80\xaf", ','), array('', '', '', '.'), trim((string) $s));
    if ($s === '') return 0.0;
    return preg_match('/^\d+(\.\d+)?$/', $s) ? (float) $s : null;
}

/**
 * Checks what the form sends. Returns [$data, $error]: $error = '' or a text key. $options =
 * bk_goal_options(); $combos = the archer's categories with rounds; the season may be the current
 * one or the next; at least one criterion.
 */
function bk_goal_read_form(array $in, array $options, array $combos)
{
    $disc = (string) ($in['disc'] ?? '');
    $key = $disc . '|' . (string) ($in['bow'] ?? '') . '|' . intval($in['dist'] ?? 0) . '|' . (string) ($in['face'] ?? '');
    if (!bk_goal_offered($key, $options)) return array(null, 'GoalErrCombo');
    $combo = $combos[$key] ?? null;
    $max = bk_goal_max($key, $combo);
    $bsl = bk_goal_is_bsl($disc);
    $season = intval($in['season'] ?? 0);
    $now = bk_goal_season_now();
    if ($season !== $now && $season !== $now + 1) return array(null, 'GoalErrSeason');
    $level = (string) ($in['level'] ?? '');
    if ($level !== '' && !in_array($level, bk_goal_levels(), true)) return array(null, 'GoalErrLevel');
    $comps = intval($in['comps'] ?? 0);
    if ($comps < 0 || $comps > 100) return array(null, 'GoalErrComps');
    if ($bsl) {
        $h = intval($in['bsl_h'] ?? 0); $p = intval($in['bsl_p'] ?? 0);
        if ($h < 0 || $h > 999 || $p < 0 || $p > 999) return array(null, 'GoalErrBsl');
        $score = $h * 1000 + $p;
        $mean = 0.0;
    } else {
        $score = intval($in['score'] ?? 0);
        $mean = bk_goal_parse_dec($in['mean'] ?? '');
        if ($mean === null) return array(null, 'GoalErrNumber');
        $mean = round($mean, 2);
        if ($score < 0 || $mean < 0 || ($max > 0 && ($score > $max || $mean > $max))) return array(null, 'GoalErrTarget');
        if ($score > 0 && $mean > $score) return array(null, 'GoalErrMeanScore');
    }
    $arrow = 0.0; $win = 0;
    $amax = bk_goal_duel_arrow_max($disc);
    if ($amax > 0) {
        $arrow = bk_goal_parse_dec($in['arrow'] ?? '');
        if ($arrow === null) return array(null, 'GoalErrNumber');
        $arrow = round($arrow, 2);
        if ($arrow > $amax) return array(null, 'GoalErrArrow');
        $win = intval($in['win'] ?? 0);
        if ($win < 0 || $win > 100) return array(null, 'GoalErrWin');
    }
    if ($level === '' && !$comps && !$score && !$mean && !$arrow && !$win) return array(null, 'GoalErrEmpty');
    return array(array('combo' => $key, 'season' => $season, 'level' => $level, 'levelDone' => $level !== '' && !empty($in['level_done']) ? 1 : 0,
                       'comps' => $comps, 'score' => $score, 'mean' => $mean, 'arrow' => $arrow, 'win' => $win, 'max' => $max), '');
}

/** Saves the goal of a season and category (creates it, or replaces what it holds). */
function bk_goal_save($licence, array $d)
{
    safe_w_sql("INSERT INTO BookingSeasonGoals SET BgLicence = " . StrSafe_DB($licence) . ", BgSeason = " . intval($d['season'])
        . ", BgCombo = " . StrSafe_DB($d['combo']) . ", BgLevel = " . StrSafe_DB($d['level']) . ", BgLevelDone = " . intval($d['levelDone'])
        . ", BgComps = " . intval($d['comps']) . ", BgScore = " . intval($d['score']) . ", BgMean = " . sprintf('%.2F', $d['mean'])
        . ", BgArrow = " . sprintf('%.2F', $d['arrow']) . ", BgWinPct = " . intval($d['win']) . ", BgMax = " . intval($d['max'])
        . ", BgCreated = NOW(), BgUpdated = NOW()"
        . " ON DUPLICATE KEY UPDATE BgLevel = VALUES(BgLevel), BgLevelDone = VALUES(BgLevelDone), BgComps = VALUES(BgComps),"
        . " BgScore = VALUES(BgScore), BgMean = VALUES(BgMean), BgArrow = VALUES(BgArrow), BgWinPct = VALUES(BgWinPct),"
        . " BgMax = VALUES(BgMax), BgUpdated = NOW()");
}

/** Deletes a goal of the licence. */
function bk_goal_delete($licence, $id)
{
    safe_w_sql("DELETE FROM BookingSeasonGoals WHERE BgId = " . intval($id) . " AND BgLicence = " . StrSafe_DB($licence));
}

/** Every goal of a licence (account deleted, person anonymised). */
function bk_goal_forget($licence)
{
    safe_w_sql("DELETE FROM BookingSeasonGoals WHERE BgLicence = " . StrSafe_DB($licence), false, array(1146));
}

// ---- Display ----

/**
 * Picture of a bow (booking/public/assets/bows/<name>.svg), '' when missing. In 3D and nature
 * the set's CL and CO are the bare recurve and the bare compound; AC, "arc chasse" in the set, is
 * the traditional bow (its new federation name).
 */
function bk_goal_bow_icon($disc, $bow, $size = 26)
{
    $bare = in_array($disc, array('3d', 'nature'), true);
    $m = array('CL' => $bare ? 'barebow' : 'recurve', 'CO' => $bare ? 'compound-bare' : 'compound', 'BB' => 'barebow',
               'AD' => 'longbow', 'TL' => 'free', 'AC' => 'traditional');
    $name = $m[$bow] ?? '';
    if ($name === 'compound-bare' && !is_file(dirname(__DIR__) . '/public/assets/bows/compound-bare.svg')) $name = 'compound';
    if ($name === '' || !is_file(dirname(__DIR__) . '/public/assets/bows/' . $name . '.svg')) return '';
    return '<img class="bk-bow-img" src="' . bk_e(bk_public_url('assets/bows/' . $name . '.svg')) . '?v=' . bk_e(bk_version()) . '" width="' . intval($size)
        . '" height="' . intval($size) . '" alt="" loading="lazy">';
}

/**
 * One goal as a row: the face and bow pictures, the category, then each criterion with where the
 * archer stands, and how many are met. Clicking it opens the goal in the form of goals.php: $edit
 * = 'form' on that page (the script fills the form in place), 'link' a link to it, 'detail' a link
 * to the category's statistics when the archer shot it (else to the form), 'none' read only.
 */
function bk_goal_row_html($g, array $combos, $edit = 'link')
{
    $c = $combos[$g->BgCombo] ?? null;
    $p = bk_goal_key_parts($g->BgCombo);
    $st = bk_goal_standing($g->BgCombo, $c, $g->BgSeason);
    $crit = bk_goal_criteria($g, $st);
    $met = count(array_filter($crit, function ($x) { return $x['ok']; }));
    $all = $crit && $met === count($crit);
    $name = bk_goal_name($g->BgCombo, $c);
    // 'detail': the category's statistics when the archer shot it (the home page), else the form.
    $href = $edit === 'detail' && $c ? bk_public_url('stats-detail.php?k=' . rawurlencode($g->BgCombo))
        : bk_public_url('goals.php?k=' . rawurlencode($g->BgCombo) . '&s=' . intval($g->BgSeason)) . '#bk-goal-form';
    $items = '';
    foreach ($crit as $x) {
        $items .= '<li class="' . ($x['ok'] ? 'ok' : '') . '"><span class="l">' . bk_e($x['label']) . '</span>'
            . '<span class="v">' . ($x['have'] !== '' ? '<b>' . bk_e($x['have']) . '</b> / ' : '') . bk_e($x['want']) . '</span>'
            . ($x['id'] !== 'level' ? '<span class="bk-goal-mini"><span style="width:' . number_format($x['pct'], 0) . '%"></span></span>' : '')
            . ($x['note'] !== '' ? '<small>' . bk_e($x['note']) . '</small>' : '') . '</li>';
    }
    return '<div class="bk-goal-row' . ($all ? ' ok' : '') . '" data-goal="' . bk_e($g->BgCombo . '|' . intval($g->BgSeason)) . '"'
        . ($edit === 'link' || $edit === 'detail' ? ' data-href="' . bk_e($href) . '"' : '')
        . ($edit !== 'none' ? ' tabindex="0" role="button" aria-label="' . bk_e(bk_t($edit === 'detail' && $c ? 'GoalSeeStats' : 'GoalEdit') . ' : ' . $name) . '"' : '') . '>'
        . '<div class="bk-goal-top"><span class="bk-goal-pics">' . bk_disc_icon(bk_stats_icon_key($p['disc']), 26) . bk_goal_bow_icon($p['disc'], $p['bow']) . '</span>'
        . '<span class="bk-goal-name">' . bk_e($name) . '</span>'
        . '<span class="bk-goal-count">' . bk_e(bk_t($all ? 'GoalAllMet' : 'GoalMet', array('k' => $met, 'n' => count($crit)))) . '</span></div>'
        . '<ul class="bk-goal-crit">' . $items . '</ul></div>';
}

/** Script that opens a goal row's link on click or Enter (stats.php, stats-detail.php, index.php). */
function bk_goal_rows_script()
{
    return '<script>(function () { document.querySelectorAll(".bk-goal-row[data-href]").forEach(function (r) {'
        . ' function go() { location.href = r.getAttribute("data-href"); }'
        . ' r.addEventListener("click", go); r.addEventListener("keydown", function (e) { if (e.key === "Enter") go(); }); }); })();</script>';
}

/**
 * The goals of the current season for a page of the archer space (home, Mon suivi): the rows, or
 * the invitation to set one; $title = the block's heading HTML, $edit = what a click on a row opens
 * (bk_goal_row_html). One goal per line on a narrow
 * screen, as many side by side as the width allows otherwise (stats.css).
 */
function bk_goal_block_html($licence, array $combos, $title, $edit = 'link')
{
    $now = bk_goal_season_now();
    $goals = bk_goal_list($licence, $now);
    $out = '<div class="bk-block-h bk-goal-h">' . $title
        . '<a class="bk-btn bk-btn-sm" href="' . bk_e(bk_public_url('goals.php')) . '">' . bk_e(bk_t('GoalManage')) . '</a></div>';
    if (!$goals) return $out . '<p class="bk-goal-invite">' . bk_e(bk_t('GoalInvite')) . '</p>';
    $out .= '<div class="bk-goal-list bk-goal-cols">';
    foreach ($goals as $g) $out .= bk_goal_row_html($g, $combos, $edit);
    return $out . '</div>' . bk_goal_rows_script();
}

/** The archer's categories with rounds: [key => combo] (bk_stats_combos() flattened). */
function bk_goal_history(array $byDisc)
{
    $out = array();
    foreach ($byDisc as $combos) foreach ($combos as $k => $c) $out[$k] = $c;
    return $out;
}
