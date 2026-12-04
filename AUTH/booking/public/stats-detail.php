<?php
/**
 * booking/public/stats-detail.php — one combination of the competitor's statistics.
 *
 * A combination = a discipline, a bow, a distance and a target face (or a peg): the scores of
 * one page compare. Chart of every round, personal record, the next national distinction and
 * how far it is, the distinctions earned, a few figures, and the history (the chart's table).
 * ?k = the combination key (lib/stats.php), checked against the archer's own rounds.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/stats.php';
require_once dirname(__DIR__) . '/lib/endstats.php';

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
$last = end($all);
$base = bk_public_url();
$honours = $b && $b['measure'] === 'honours';
$seps = bk_number_seps();
$num = function ($v, $dec = 0) use ($seps) { return number_format($v, $dec, $seps['dec'], $seps['thousands']); };
$pts = function ($v) use ($honours) { return bk_t($honours ? 'DistHonours' : 'DistPts', $v); };

$discName = bk_t('DistDisc' . $combo['disc']);
bk_head($discName);
$out = '<link rel="stylesheet" href="' . bk_e(bk_public_url('assets/stats.css')) . '?v=' . bk_e(bk_version()) . '">'
    . '<a class="bk-sx-back" href="' . bk_e(bk_public_url('stats.php')) . '">← ' . bk_e(bk_t('NavStatsTitle')) . '</a>';

$where = bk_stats_combo_where($combo);
$sex = $last['sex'] !== '' ? bk_t('StatSex' . $last['sex']) . ' - ' : '';
$out .= '<div class="bk-sx-head"><h1>' . bk_e($discName) . '</h1>'
    . '<div class="bk-sx-sub">' . bk_e($sex . $combo['bowName']) . ($where !== '' ? ' · <span>' . bk_e($where) . '</span>' : '') . '</div>'
    . '<div class="bk-sx-cat">' . bk_e(bk_t('StatLatestCat', $last['clsName'])) . '</div></div>'
    . bk_slot('stats', array('disc' => (string) $combo['disc']));

// ---- Distinctions earned, the highest first (under the chart) ----
$earned = '';
if ($b && $b['earned']) {
    $earned = '<div class="bk-sx-card"><h2>' . bk_e(bk_t('StatEarned')) . '</h2><div class="bk-sx-earned">';
    foreach (array_reverse($b['ladder']) as $lv) {
        if (!isset($b['earned'][$lv['id']])) continue;
        $r = $b['earned'][$lv['id']];
        $name = bk_t('DistLvl' . $lv['id']);
        $earned .= '<div class="bk-sx-e" title="' . bk_e($r['name'] . ' — ' . bk_date_fr($r['date'])) . '"><div class="p">'
            . bk_dist_visual($b['ctx'], $lv['id'], $name, $base, 80) . '</div>'
            . '<b>' . bk_e($name) . '</b>' . bk_e($pts($lv['score'])) . ' <span class="ok" aria-hidden="true">✓</span>'
            . '<div>' . bk_e(bk_t('StatEarnedOn', bk_date_fr($r['date']))) . '</div></div>';
    }
    $earned .= '</div></div>';
}

// ---- Chart and the distinctions earned; the record, the next distinction and the figures beside ----
$chart = bk_stats_chart($done, $b);
$out .= '<div class="bk-sx-grid"><div class="bk-sx-main"><div class="bk-sx-card"><h2>' . bk_e(bk_t('StatChartTitle')) . '</h2>'
    . ($chart !== '' ? $chart : '<p class="bk-sx-msg">' . bk_e(bk_t('StatChartNone')) . '</p>') . '</div>' . $earned
    . '</div><div class="bk-sx-side">';

if ($best) {
    $out .= '<div class="bk-sx-card bk-sx-rec"><h2>' . bk_e(bk_t('StatPB')) . '</h2>' . bk_stats_gauge($best['score'], $best['max'])
        . '<div class="n">' . bk_e($best['name']) . '</div>'
        . '<div class="m">' . bk_e(trim($best['where'] . ' · ' . bk_date_range($best['date'], $best['dateTo']), ' ·')) . '</div>';
    $series = 0;
    foreach ($done as $r) $series = max($series, $r['best1']);
    if ($series > 0) $out .= '<div class="s">' . bk_e(bk_t('StatBestSeries', $series)) . '</div>';
    $out .= '</div>';
}

$out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('StatNext')) . '</h2>';
$out .= ($b ? bk_stats_next_html($b, $base, 80) : '<p class="bk-sx-msg">' . bk_e(bk_t('StatNoBadge')) . '</p>') . '</div>';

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
    . $fig($num(count($all)), bk_t(count($all) > 1 ? 'StatRounds' : 'StatRound'))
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

// ---- World Archery award of the combination (lib/wadist.php), when its rounds can earn one ----
$wctx = bk_wad_ctx($last);
if ($wctx) {
    $wad = bk_wad_awards($rounds);
    $went = $wad[$wctx['disc'] . '|' . $wctx['set']] ?? null;
    $marks = bk_wad_marks(array_map(function ($r) { return $r['tour'] ?? 0; }, $all));
    $mine = 0;
    foreach ($all as $r) if (bk_wad_eligible($r, $marks)) $mine++;
    $out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('WadCardTitle', bk_wad_set_name($wctx['disc'], $wctx['set']))) . '</h2>'
        . bk_wad_card($went, $wctx, $base, $last['age'])
        . '<p class="bk-hint">' . bk_e(bk_t($mine ? 'WadCount' : 'WadNoneHere', $mine)) . ' ' . bk_e(bk_t('WadHint')) . '</p></div>';
}

// ---- History: every round of the combination (the chart's table) ----
$out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('StatHistory')) . '</h2><div class="bk-sx-hist"><table><thead><tr>'
    . '<th>' . bk_e(bk_t('StatThDate')) . '</th><th>' . bk_e(bk_t('StatThComp')) . '</th><th>' . bk_e(bk_t('StatThCat')) . '</th>'
    . '<th class="num">' . bk_e(bk_t('StatThScore')) . '</th><th class="num">' . bk_e(bk_t('StatThRank')) . '</th></tr></thead><tbody>';
foreach (array_reverse($all) as $r) {
    $isRec = $best && $r === $best;
    // Imported from the federation record: said so, with what makes it count less.
    $from = array();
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
        . '<td class="num"><b>' . intval($r['score']) . '</b>' . ($honours && $r['honours'] !== null ? '<br><small>' . bk_e(bk_t('DistHonours', $r['honours'])) . '</small>' : '')
        . ($isRec ? '<span class="tag">' . bk_e(bk_t('StatRecord')) . '</span>' : '')
        . (!$r['complete'] ? '<span class="tag">' . bk_e(bk_t('StatIncomplete')) . '</span>' : '') . '</td>'
        . '<td class="num">' . ($r['rank'] > 0 ? bk_t('StatRanked', $r['rank']) : '—') . '</td></tr>';
}
$out .= '</tbody></table></div></div>'
    . '<p class="bk-hint" style="margin-top:12px">' . bk_e(bk_t('StatDetailHint')) . '</p>'
    . '<script src="' . bk_e(bk_public_url('assets/stats.js')) . '?v=' . bk_e(bk_version()) . '"></script>'
    . ($shoots ? '<script src="' . bk_e(bk_public_url('assets/zone.js')) . '?v=' . bk_e(bk_version()) . '"></script>'
        . '<script src="' . bk_e(bk_public_url('assets/endchart.js')) . '?v=' . bk_e(bk_version()) . '"></script>' : '');
echo $out;
bk_foot();
