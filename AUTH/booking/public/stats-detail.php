<?php
/**
 * booking/public/stats-detail.php — one combination of the competitor's statistics.
 *
 * A combination = a discipline, a bow, a distance and a target face (or a peg): the scores of
 * one page compare. Chart of every round, personal record, the next national and World Archery
 * distinctions and how far they are, the distinctions earned (both kinds mixed), a few figures, and
 * the history (the chart's table).
 * ?k = the combination key (lib/stats.php), checked against the archer's own rounds.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/stats.php';
require_once dirname(__DIR__) . '/lib/endstats.php';
require_once dirname(__DIR__) . '/lib/goals.php';

$archer = bk_require_archer();
$rounds = bk_stats_rounds($archer->BaLicence);
$byDisc = bk_stats_combos($rounds);
$key = (string) ($_GET['k'] ?? '');
$combo = null;
foreach ($byDisc as $combos) if (isset($combos[$key])) $combo = $combos[$key];
if (!$combo) bk_redirect('stats.php');

$badges = bk_stats_badges($rounds);
$b = bk_stats_combo_badges($combo, $badges);
$all = $combo['rounds'];
$done = array_values(array_filter($all, function ($r) { return $r['complete']; }));
$best = bk_stats_best($all);
$nShot = count(array_filter($all, 'bk_stats_shot'));
$last = end($all);
$base = bk_public_url();
$honours = $b && $b['measure'] === 'honours';
$seps = bk_number_seps();
$num = function ($v, $dec = 0) use ($seps) { return number_format($v, $dec, $seps['dec'], $seps['thousands']); };

$discName = bk_t('DistDisc' . $combo['disc']);
bk_head($discName);
$out = '<link rel="stylesheet" href="' . bk_e(bk_public_url('assets/stats.css')) . '?v=' . bk_e(bk_version()) . '">'
    . '<a class="bk-sx-back" href="' . bk_e(bk_public_url('stats.php')) . '">← ' . bk_e(bk_t('NavStatsTitle')) . '</a>';

$where = bk_stats_combo_where($combo);
$sex = $last['sex'] !== '' ? bk_t('StatSex' . $last['sex']) . ' - ' : '';
$out .= '<div class="bk-sx-head"><h1>' . bk_e($discName) . '</h1>'
    . '<div class="bk-sx-sub">' . bk_e($sex . $combo['bowName']) . ($where !== '' ? ' · <span>' . bk_e($where) . '</span>' : '') . '</div>'
    . '<div class="bk-sx-cat">' . bk_e(bk_t('StatLatestCat', $last['clsName'])) . '</div>'
    . (in_array($combo['disc'], bk_goal_discs(), true) ? '<a class="bk-btn bk-btn-sm bk-goal-set" href="' . bk_e(bk_public_url('goals.php?k=' . rawurlencode($combo['key']) . '&s=' . bk_goal_season_now() . '#bk-goal-form')) . '">'
        . bk_e(bk_t('GoalSet')) . '</a>' : '') . '</div>'
    . bk_slot('stats', array('disc' => (string) $combo['disc']));

// World Archery award set of the combination (lib/wadist.php), when its rounds can earn one.
$wctx = bk_wad_ctx($last);
$went = null;
$mine = 0;
if ($wctx) {
    $went = bk_wad_awards($rounds)[$wctx['disc'] . '|' . $wctx['set']] ?? null;
    $marks = bk_wad_marks(array_map(function ($r) { return $r['tour'] ?? 0; }, $all));
    foreach ($all as $r) if (bk_stats_shot($r) && bk_wad_eligible($r, $marks)) $mine++;
}

// ---- Distinctions earned, national and international mixed, the highest first (under the chart) ----
$sets = array();
if ($b && $b['earned']) $sets[] = array('ctx' => $b['ctx'], 'earned' => $b['earned'], 'honours' => $honours);
if ($went && $went['earned']) $sets[] = array('ctx' => $wctx, 'earned' => $went['earned']);
$tiles = bk_dist_tiles($sets, $base);
$earned = $tiles !== '' ? '<div class="bk-sx-card"><h2>' . bk_e(bk_t('StatEarned')) . '</h2>' . $tiles . '</div>' : '';

// ---- Chart and the distinctions earned; the record, the next distinction and the figures beside ----
$chart = bk_stats_chart($done, $b);
$out .= '<div class="bk-sx-grid" data-balance><div class="bk-sx-main"><div class="bk-sx-card"><h2>' . bk_e(bk_t('StatChartTitle')) . '</h2>'
    . ($chart !== '' ? $chart : '<p class="bk-sx-msg">' . bk_e(bk_t('StatChartNone')) . '</p>') . '</div>' . $earned
    . '</div><div class="bk-sx-side">';

if ($best) {
    $out .= '<div class="bk-sx-card bk-sx-rec"><h2>' . bk_e(bk_t('StatPB')) . '</h2>' . bk_stats_gauge($best['score'], $best['max'])
        . '<div class="n">' . bk_e(bk_stats_round_name($best)) . '</div>'
        . '<div class="m">' . bk_e(trim($best['where'] . ' · ' . bk_date_range($best['date'], $best['dateTo']), ' ·')) . '</div>';
    $series = 0;
    foreach ($done as $r) $series = max($series, $r['best1']);
    if ($series > 0) $out .= '<div class="s">' . bk_e(bk_t('StatBestSeries', $series)) . '</div>';
    $out .= '</div>';
}

// Goals of the current season on this combination (goals.php).
$sg = array_values(array_filter(bk_goal_list($archer->BaLicence, bk_goal_season_now()), function ($g) use ($key) { return $g->BgCombo === $key; }));
if ($sg) {
    $out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('GoalMine', bk_goal_season_label(bk_goal_season_now()))) . '</h2><div class="bk-goal-list bk-goal-side">';
    foreach ($sg as $g) $out .= bk_goal_row_html($g, array($key => $combo));
    $out .= '</div>' . bk_goal_rows_script() . '</div>';
}

$out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('StatNextPl')) . '</h2>'
    . bk_stats_next_all_html($b, $wctx, $went, $last['age'], $base, 80)
    . ($wctx ? '<p class="bk-hint">' . bk_e(bk_t($mine ? 'WadCount' : 'WadNoneHere', $mine)) . ' ' . bk_e(bk_t('WadHint')) . '</p>' : '')
    . '</div>';

// Figures: rounds, arrows, metres walked to fetch them, this season against the last one.
$tot = bk_stats_totals($all);
$season = bk_stats_season(bk_today());
$avg = function ($y) use ($done) {
    $s = array();
    foreach ($done as $r) if (bk_stats_season($r['date']) === $y) $s[] = $r['score'];
    return $s ? array('avg' => array_sum($s) / count($s), 'best' => max($s)) : null;
};
$now = $avg($season); $prev = $avg($season - 1);
$fig = function ($v, $l) { return '<div><dt>' . bk_e($l) . '</dt><dd>' . $v . '</dd></div>'; };
$out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('StatFigures')) . '</h2><dl class="bk-sx-figs">'
    . $fig($num($nShot), bk_t($nShot > 1 ? 'StatRounds' : 'StatRound'))
    . $fig($num($tot['arrows']), bk_t('StatArrows'))
    . ($tot['walk'] > 0 ? $fig(bk_e(bk_t('StatKm', $num($tot['walk'] / 1000, 2))), bk_t('StatWalk')) : '')
    . ($now ? $fig($num($now['avg'], 1), bk_t('StatSeasonAvg', $season)) . $fig(intval($now['best']), bk_t('StatSeasonBest', $season)) : '')
    . ($prev ? $fig($num($prev['avg'], 1), bk_t('StatSeasonAvg', $season - 1)) : '')
    . '</dl></div></div></div>';

// ---- End by end: every shoot whose arrows are known, and the success zones of those shown ----
$shoots = bk_es_shoots($all);
if ($shoots) {
    $hasDuels = false;
    foreach ($shoots as &$sh) { $sh['day'] = bk_date_fr($sh['date']); $hasDuels = $hasDuels || $sh['dz']; }
    unset($sh);
    $field = in_array($combo['disc'], array('field', '3d', 'nature'), true);
    $ec = array('shoots' => $shoots,
        'deerImg' => bk_public_url('assets/target-3d.png') . '?v=' . bk_version(),
        'bslImg' => bk_public_url('assets/target-beursault.png') . '?v=' . bk_version(),
        't' => array('title' => bk_t('EcTitle'), 'srcLocal' => bk_t('EcSrcLocal'), 'srcWa' => bk_t('EcSrcWa'),
            'from' => bk_t('EcFrom'), 'to' => bk_t('EcTo'), 'avg' => bk_t('EcAvg'), 'end' => bk_t($field ? 'EcTarget' : 'EcEnd'),
            'more' => bk_t('EcMore'), 'none' => bk_t('EcNone'), 'all' => bk_t('EcAll'), 'tab' => bk_t($field ? 'CsTabCourse' : 'CsTabSeries'),
            'zone' => bk_t('CsZoneResult'), 'zoneNone' => bk_t('CsZoneNone'), 'miss' => bk_t('CsMiss'),
            'pct' => bk_t('CsZonePct'), 'spread' => bk_t('CsSpread')) + $seps);
    $out .= '<div class="bk-sx-card" id="bk-ec" data-ec="' . bk_e(json_encode($ec, JSON_UNESCAPED_UNICODE)) . '"><h2>' . bk_e(bk_t('EcTitle')) . '</h2>'
        . '<p class="bk-hint" style="margin-top:0">' . bk_e(bk_t('EcHint')) . '</p>'
        . '<div class="bk-ec-filters" id="bk-ec-filters"></div>'
        . '<details class="bk-ec-pick"><summary>' . bk_e(bk_t('EcShoots', count($shoots))) . '</summary><div class="bk-ec-list" id="bk-ec-list"></div></details>'
        . '<div class="bk-tabs" id="bk-ec-dtabs" hidden></div>'
        . '<div class="bk-cs-legend" id="bk-ec-legend"></div><div class="bk-cs-chart" id="bk-ec-chart"><noscript><p class="bk-sx-msg">'
        . bk_e(bk_t('StatChartNoJs')) . '</p></noscript></div>'
        . '<h3>' . bk_e(bk_t('CsZone')) . '</h3><div class="bk-zones"><div class="bk-zone-panel">' . ($hasDuels ? '<h3>' . bk_e(bk_t('CsZoneQual')) . '</h3>' : '')
        . '<div id="bk-ec-zq"></div></div>'
        . ($hasDuels ? '<div class="bk-zone-panel"><h3>' . bk_e(bk_t('CsZoneDuels')) . '</h3><div id="bk-ec-zd"></div></div>' : '')
        . '</div></div>';
}

// ---- History: every round of the combination (the chart's table) ----
$out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('StatHistory')) . '</h2><div class="bk-sx-hist"><table><thead><tr>'
    . '<th>' . bk_e(bk_t('StatThDate')) . '</th><th>' . bk_e(bk_t('StatThComp')) . '</th><th>' . bk_e(bk_t('StatThCat')) . '</th>'
    . '<th class="num">' . bk_e(bk_t('StatThScore')) . '</th><th class="num">' . bk_e(bk_t('StatThRank')) . '</th></tr></thead><tbody>';
foreach (array_reverse($all) as $r) {
    $isRec = $best && $r === $best;
    // Imported from the federation record: said so, with what makes it count less.
    $from = array();
    if (bk_stats_part($r) !== '') $from[] = bk_stats_part($r);
    if ($r['src'] === 'pal') {
        $from[] = bk_t('StatFromPal');
        if (!in_array($r['conf'], array('exact', 'data'), true)) $from[] = bk_t('StatGuessed');
        if (!$r['official']) $from[] = bk_t('StatUnofficial');
        if (!empty($r['wa'])) $from[] = bk_t('StatWaArrows');
    } elseif ($r['src'] === 'wa') {
        $from[] = bk_t('StatFromWa') . ' · ' . $r['clsName'];
    }
    $out .= '<tr class="' . ($isRec ? 'rec' : '') . (!$r['complete'] ? ' inc' : '') . '">'
        . '<td>' . bk_e(bk_date_fr($r['date'])) . '</td>'
        // A shoot of this server: its own statistics (lib/compstats.php).
        . '<td>' . (!empty($r['enid']) ? '<a href="' . bk_e(bk_public_url('stats-comp.php?e=' . intval($r['enid']))) . '">' . bk_e($r['name']) . '</a>'
            : (!empty($r['wa']) ? '<a href="' . bk_e(bk_wh_stats_url($r['wa']['comp'], $r['wa']['cat'])) . '">' . bk_e($r['name']) . '</a>' : bk_e($r['name'])))
        . ($r['where'] !== '' ? '<br><small>' . bk_e($r['where']) . '</small>' : '')
        . ($from ? '<br><small class="pal">' . bk_e(implode(' · ', $from)) . '</small>' : '') . '</td>'
        . '<td>' . bk_e($r['clsName']) . '</td>'
        . '<td class="num"><b>' . (bk_stats_shot($r) ? intval($r['score']) : '—') . '</b>' . ($honours && $r['honours'] !== null ? '<br><small>' . bk_e(bk_t('DistHonours', $r['honours'])) . '</small>' : '')
        . ($isRec ? '<span class="tag">' . bk_e(bk_t('StatRecord')) . '</span>' : '')
        . (!$r['complete'] ? '<span class="tag">' . bk_e(bk_t(bk_stats_shot($r) ? 'StatIncomplete' : 'StatNoScore')) . '</span>' : '') . '</td>'
        . '<td class="num">' . ($r['rank'] > 0 ? bk_t('StatRanked', $r['rank']) : '—') . '</td></tr>';
}
$out .= '</tbody></table></div></div>'
    . '<p class="bk-hint" style="margin-top:12px">' . bk_e(bk_t('StatDetailHint')) . '</p>'
    . '<script src="' . bk_e(bk_public_url('assets/stats.js')) . '?v=' . bk_e(bk_version()) . '"></script>'
    . ($shoots ? '<script src="' . bk_e(bk_public_url('assets/zone.js')) . '?v=' . bk_e(bk_version()) . '"></script>'
        . '<script src="' . bk_e(bk_public_url('assets/endchart.js')) . '?v=' . bk_e(bk_version()) . '"></script>' : '');
echo $out;
bk_foot();
