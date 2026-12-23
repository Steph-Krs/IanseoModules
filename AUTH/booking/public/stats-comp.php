<?php
/**
 * public/stats-comp.php — the archer's statistics on one competition (lib/compstats.php): points
 * end by end (target by target on a course), average arrow, success zones of the qualification
 * and of the duels at the percentage the archer sets, spread of the arrows.
 *
 *   ?e=<EnId>         a shoot of this server: compared with the competition, the category, or an
 *                     archer of the competition picked in a list (?cmp=<EnId>: that archer's figures,
 *                     as JSON) — once the results are public (competition over, or results shown by
 *                     the organiser), the same results ianseo publishes.
 *   ?wa=<id>&c=<cat>  a World Archery result of the athlete the archer linked (lib/wahistory.php),
 *                     hosted here or not: the archer's own arrows only, never the other athletes —
 *                     nothing is fetched on people who are not on this server.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/compstats.php';
require_once dirname(__DIR__) . '/lib/wahistory.php';
require_once dirname(__DIR__) . '/lib/comptheme.php';   // look of each competition

$archer = bk_require_archer();
$num = function ($v, $dec = 1) {
    $s = bk_number_seps();
    return $v === null ? '—' : number_format((float) $v, $dec, $s['dec'], $s['thousands']);
};
$fail = function () {
    bk_head(bk_t('CsTitle'), 'card');
    echo '<div class="bk-card"><h1>' . bk_e(bk_t('CsTitle')) . '</h1>' . bk_msg('err', bk_t('CsNoStats'))
        . '<p class="bk-alt"><a href="' . bk_e(bk_public_url('stats.php')) . '">' . bk_e(bk_t('NavStatsTitle')) . '</a></p></div>';
    bk_foot();
    exit;
};

// What the page shows, from either source.
$V = array('comp' => null, 'cat' => null, 'others' => array(), 'canCmp' => false, 'cmpUrl' => '', 'duels' => null, 'extra' => '', 'wa' => false);

if (isset($_GET['wa'])) {
    // ---- A World Archery result ----
    $res = bk_wh_result($archer->BaLicence, intval($_GET['wa']), (string) ($_GET['c'] ?? ''));
    if (!$res) $fail();
    $face = bk_wh_face_of($res);
    $me = bk_wh_cs_figures((array) ($res['ends'] ?? array()), (array) ($res['qspread'] ?? array()));
    $place = bk_wh_place($res);
    // Arrows per end: World Archery gives the arrows by value and the ends, not their size.
    $nEnds = 0;
    foreach ((array) ($res['ends'] ?? array()) as $pts) $nEnds += count($pts);
    $per = $nEnds > 0 && $me ? intval(round($me['arrows'] / $nEnds)) : 0;
    $V['per'] = array();
    foreach (array_keys((array) ($res['ends'] ?? array())) as $d) $V['per'][$d] = $per;
    $dist = $place['rule'] ? intval($place['rule']['ffta']['dist']) : 0;
    $labels = array();
    for ($d = 1; $d <= 8; $d++) $labels[$d] = bk_t('CsDistN', $d) . ($dist > 0 ? ' — ' . $dist . ' m' : '');
    $disc = array(1 => 'ext', 2 => 'salle', 3 => 'campagne', 4 => '3d');
    if (!empty($res['dspread'])) {
        $dm = bk_wh_cs_figures(array(), (array) $res['dspread']);
        $dm['name'] = bk_t('CsMe');
        $V['duels'] = array('face' => $face, 'series' => array('me' => $dm));
    }
    $wl = intval($res['won']) + intval($res['lost']);
    if ($wl > 0 || intval($res['rank']) > 0) {
        $V['extra'] = '<div class="bk-stat-card"><div class="bk-stat-n">' . ($wl > 0 ? intval($res['won']) . ' – ' . intval($res['lost']) : '—') . '</div>'
            . '<div class="bk-stat-l">' . bk_e(bk_t('CsWaDuels')) . (intval($res['rank']) > 0 ? ' · ' . bk_e(bk_t('CsWaFinal', intval($res['rank']))) : '') . '</div></div>';
    }
    $V += array('title' => (string) $res['name'], 'dates' => bk_date_range($res['date'], $res['dateTo'] ?: $res['date']),
        'catLabel' => $res['cat'] . ' · World Archery', 'icon' => $disc[intval($res['disc'])] ?? 'ext',
        'score' => intval($res['score']), 'rank' => intval($res['qrank']), 'field' => in_array(intval($res['disc']), array(3, 4), true),
        'labels' => $labels, 'me' => $me, 'face' => $face, 'back' => bk_public_url('stats-wa.php'));
    $V['wa'] = true;
} else {
    // ---- A shoot of this server ----
    $row = bk_cs_entry(intval($_GET['e'] ?? 0), $archer->BaLicence);
    $canCmp = $row ? bk_cs_can_compare($row) : false;
    $layout = $row ? bk_cs_layout($row->ToId) : array();
    $nDist = $row ? intval($row->ToNumDist) : 0;
    // An archer of the competition picked for comparison: their figures only.
    if (isset($_GET['cmp'])) {
        if (!$row || !$canCmp) JsonOut(array('error' => 1, 'msg' => bk_t('CsNoCompare')));
        $one = bk_cs_one($row->ToId, intval($_GET['cmp']), $nDist, $layout);
        JsonOut($one ? array('error' => 0, 'msg' => '', 'series' => $one) : array('error' => 1, 'msg' => bk_t('CsNoStats')));
    }
    if (!$row) $fail();
    $tourId = intval($row->ToId);
    $mine = bk_cs_parse($row, $nDist, $layout);
    $me = $mine ? bk_cs_figures(array($mine)) : null;
    $V['per'] = array();
    foreach ($mine as $d => $one) $V['per'][$d] = intval($one['per']);
    if ($canCmp && $mine) {
        $pAll = $pCat = array();
        foreach (bk_cs_entries($tourId) as $r) {
            $p = bk_cs_parse($r, $nDist, $layout);
            $pAll[] = $p;
            if ($r->EnDivision === $row->EnDivision && $r->EnClass === $row->EnClass) $pCat[] = $p;
            if (intval($r->EnId) !== intval($row->EnId)) {
                $V['others'][] = array('id' => intval($r->EnId), 'name' => trim($r->EnFirstName . ' ' . $r->EnName),
                    'cat' => trim(($r->DivDescription ?: $r->EnDivision) . ' ' . ($r->ClDescription ?: $r->EnClass)));
            }
        }
        $V['comp'] = bk_cs_figures($pAll);
        $V['comp']['name'] = bk_t('CsComp');
        $V['cat'] = bk_cs_figures($pCat);
        $V['cat']['name'] = bk_t('CsCat');
    }
    // The duels: the archer's arrows, and once the results are public the competition and the category.
    $sets = bk_cs_duel_letters($tourId, $canCmp ? '' : " AND FinAthlete = " . intval($row->EnId));
    if (!empty($sets[intval($row->EnId)])) {
        $ds = array('me' => bk_cs_duel_figures(array($sets[intval($row->EnId)])), 'comp' => null, 'cat' => null);
        $ds['me']['name'] = bk_t('CsMe');
        if ($canCmp) {
            $catOf = array();
            $rs = safe_r_sql("SELECT EnId, EnDivision, EnClass FROM Entries WHERE EnTournament = $tourId");
            while ($r = safe_fetch($rs)) $catOf[intval($r->EnId)] = $r->EnDivision . '|' . $r->EnClass;
            $mineCat = $row->EnDivision . '|' . $row->EnClass;
            $dCat = array();
            foreach ($sets as $id => $l) if (($catOf[$id] ?? '') === $mineCat) $dCat[] = $l;
            $ds['comp'] = bk_cs_duel_figures(array_values($sets));
            $ds['comp']['name'] = bk_t('CsComp');
            $ds['cat'] = bk_cs_duel_figures($dCat);
            $ds['cat']['name'] = bk_t('CsCat');
        }
        $V['duels'] = array('face' => bk_cs_duel_face($row), 'series' => $ds);
    }
    // A score of 1 is the fictitious ranking of a competition of matches only (lib/stats.php).
    $noScore = intval($row->QuScore) <= 1 && empty($me['arrows']);
    $dd = bk_comp_discipline($row->ToType, $row->ToTypeSubRule, $row->ToTypeName);
    $V += array('title' => (string) $row->ToName, 'dates' => bk_date_range($row->ToWhenFrom, $row->ToWhenTo),
        'catLabel' => ($row->DivDescription ?: $row->EnDivision) . ' · ' . ($row->ClDescription ?: $row->EnClass), 'icon' => $dd['key'],
        'score' => $noScore ? 0 : intval($row->QuScore), 'rank' => $noScore ? 0 : intval($row->QuClRank), 'field' => in_array(intval($row->ToCategory), array(4, 8), true),
        'labels' => bk_cs_dist_labels($row), 'me' => $me, 'face' => bk_cs_face_kind($row), 'back' => bk_public_url('stats.php'));
    $V['canCmp'] = $canCmp;
    $V['cmpUrl'] = bk_public_url('stats-comp.php?e=' . intval($row->EnId) . '&cmp=');
}

$me = $V['me'] ?: array('ends' => array(), 'avg' => null, 'arrows' => 0, 'spread' => array(), 'count' => 0);
$me['name'] = bk_t('CsMe');
$comp = $V['comp']; $cat = $V['cat']; $field = $V['field']; $labels = $V['labels'];
$hasEnds = (bool) $me['ends'];
$dists = array();
foreach ($me['ends'] as $d => $ends) {
    $dists[] = array('d' => $d, 'label' => $labels[$d] ?? bk_t('CsDistN', $d), 'n' => count($ends),
                     'max' => bk_cs_end_top($V['per'][$d] ?? 0, $V['face']));
}

bk_head(bk_t('CsTitle'));
$out = '<link rel="stylesheet" href="' . bk_e(bk_public_url('assets/stats.css')) . '?v=' . bk_e(bk_version()) . '">'
    . '<p class="bk-back"><a href="' . bk_e($V['back']) . '">← ' . bk_e(bk_t($V['wa'] ? 'WhTitle' : 'NavStatsTitle')) . '</a></p>'
    . '<div' . ($V['wa'] || empty($tourId) ? ' class="bk-detail"' : bk_ct_attrs($tourId, 'bk-detail')) . '><div class="bk-detail-head"><span class="bk-detail-ic">' . bk_disc_icon($V['icon'], 34) . '</span><div>'
    . '<h1>' . bk_e(bk_t('CsTitle')) . '</h1><p class="bk-detail-sub"><span>' . bk_e($V['title']) . '</span>'
    . '<span>' . bk_e($V['dates']) . '</span><span>' . bk_e($V['catLabel']) . '</span></p></div></div>';

// Headline figures.
$best = null;
foreach ($me['ends'] as $ends) foreach ($ends as $v) if ($v !== null && ($best === null || $v > $best)) $best = $v;
$out .= '<div class="bk-stat-sum">'
    . '<div class="bk-stat-card"><div class="bk-stat-n">' . ($V['score'] > 0 ? $V['score'] : '—') . '</div><div class="bk-stat-l">' . bk_e(bk_t('CsScore'))
    . ($V['rank'] > 0 ? ' · ' . bk_t('StatRanked', $V['rank']) : '') . '</div></div>'
    . '<div class="bk-stat-card"><div class="bk-stat-n">' . bk_e($num($me['avg'], 2)) . '</div><div class="bk-stat-l">' . bk_e(bk_t('CsAvgArrow'))
    . ($cat && $cat['avg'] !== null ? ' · ' . bk_e(bk_t('CsCatShort', $num($cat['avg'], 2))) : '') . '</div></div>'
    . '<div class="bk-stat-card"><div class="bk-stat-n">' . intval($me['arrows']) . '</div><div class="bk-stat-l">' . bk_e(bk_t('CsArrows')) . '</div></div>'
    . '<div class="bk-stat-card"><div class="bk-stat-n">' . ($best === null ? '—' : intval($best)) . '</div><div class="bk-stat-l">'
    . bk_e(bk_t($field ? 'CsBestTarget' : 'CsBestEnd')) . '</div></div>' . $V['extra'] . '</div>';

if (!$hasEnds && !$V['duels']) {
    // Keyed in as totals, or arrows World Archery did not publish: nothing to read.
    $out .= '<p class="bk-note">' . bk_e(bk_t($V['wa'] ? 'CsWaNoArrows' : 'CsTotalsOnly')) . '</p></div>';
    echo $out;
    bk_foot();
    exit;
}

$data = array(
    'field' => $field, 'face' => $V['face'], 'dists' => $dists, 'duels' => $V['duels'],
    'deerImg' => bk_public_url('assets/target-3d.png') . '?v=' . bk_version(),
    'bslImg' => bk_public_url('assets/target-beursault.png') . '?v=' . bk_version(),
    'series' => array('me' => $me, 'comp' => $comp, 'cat' => $cat), 'others' => $V['others'], 'cmpUrl' => $V['cmpUrl'],
    't' => array('end' => bk_t($field ? 'CsTargetN' : 'CsEndN'), 'pts' => bk_t('CsPoints'), 'zone' => bk_t('CsZoneResult'),
        'zoneNone' => bk_t('CsZoneNone'), 'miss' => bk_t('CsMiss'), 'err' => bk_t('CsNoStats'), 'mine' => bk_t('CsMe'),
        'pct' => bk_t('CsZonePct'), 'spread' => bk_t('CsSpread'), 'tab' => bk_t($field ? 'CsTabCourse' : 'CsTabSeries')) + bk_number_seps(),
);

// Evolution, with what it can be compared with.
if ($V['canCmp']) {
    $cmp = '<div class="bk-cs-cmp"><span>' . bk_e(bk_t('CsCompareWith')) . '</span>'
        . '<label><input type="checkbox" data-series="comp" checked> ' . bk_e(bk_t('CsComp')) . ' <small>(' . bk_e(bk_t('CsCount', intval($comp['count']))) . ')</small></label>'
        . '<label><input type="checkbox" data-series="cat" checked> ' . bk_e(bk_t('CsCat')) . ' <small>(' . bk_e(bk_t('CsCount', intval($cat['count']))) . ')</small></label>';
    if ($V['others']) {
        $cmp .= '<select id="bk-cs-pick" aria-label="' . bk_e(bk_t('CsChooseArcher')) . '"><option value="">' . bk_e(bk_t('CsChooseArcher')) . '</option>';
        $grp = null;
        foreach ($V['others'] as $o) {
            if ($o['cat'] !== $grp) { $cmp .= ($grp !== null ? '</optgroup>' : '') . '<optgroup label="' . bk_e($o['cat']) . '">'; $grp = $o['cat']; }
            $cmp .= '<option value="' . $o['id'] . '">' . bk_e($o['name']) . '</option>';
        }
        $cmp .= '</optgroup></select>';
    }
    $cmp .= '</div>';
} else {
    $cmp = '<p class="bk-hint">' . bk_e(bk_t($V['wa'] ? 'CsWaNoCompare' : 'CsNoCompare')) . '</p>';
}
$out .= '<div id="bk-cs" data-cs="' . bk_e(json_encode($data, JSON_UNESCAPED_UNICODE)) . '">';
if ($hasEnds) {
    $out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t($field ? 'CsEvolTargets' : 'CsEvolEnds')) . '</h2>' . $cmp
        . '<div class="bk-tabs" id="bk-cs-dtabs" hidden></div>'
        . '<div class="bk-cs-legend" id="bk-cs-legend"></div><div class="bk-cs-chart" id="bk-cs-chart"><p class="bk-hint">' . bk_e(bk_t('CsChartNoJs')) . '</p></div></div>';
} else {
    $out .= '<p class="bk-note">' . bk_e(bk_t('CsWaNoQualArrows')) . '</p>';
}

// Success zone and spread of the arrows: the qualification, and next to it the duels (assets/zone.js).
$two = $hasEnds && $V['duels'];
$out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('CsZone')) . '</h2><p class="bk-hint" style="margin-top:0">' . bk_e(bk_t('CsZoneHint')) . '</p><div class="bk-zones">'
    . ($me['spread'] ? '<div class="bk-zone-panel">' . ($two ? '<h3>' . bk_e(bk_t('CsZoneQual')) . '</h3>' : '') . '<div class="bk-zone-box" data-zone="q"></div></div>' : '')
    . ($V['duels'] ? '<div class="bk-zone-panel"><h3>' . bk_e(bk_t('CsZoneDuels')) . '</h3><div class="bk-zone-box" data-zone="d"></div></div>' : '')
    . '</div></div>';

// The chart's table (also what is read without script or colours).
if ($hasEnds) {
    $out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('CsTable')) . '</h2><div class="bk-sx-hist"><table id="bk-cs-table"><thead><tr><th>'
        . bk_e(bk_t($field ? 'CsTargetCol' : 'CsEndCol')) . '</th><th class="num">' . bk_e(bk_t('CsMe')) . '</th>'
        . ($comp ? '<th class="num">' . bk_e(bk_t('CsComp')) . '</th><th class="num">' . bk_e(bk_t('CsCat')) . '</th>' : '')
        . '</tr></thead><tbody>';
    foreach ($me['ends'] as $d => $ends) {
        if (count($me['ends']) > 1) $out .= '<tr class="bk-cs-dist"><th colspan="' . ($comp ? 4 : 2) . '">' . bk_e($labels[$d] ?? bk_t('CsDistN', $d)) . '</th></tr>';
        foreach ($ends as $e => $v) {
            $out .= '<tr><td>' . ($e + 1) . '</td><td class="num"><b>' . ($v === null ? '—' : intval($v)) . '</b></td>'
                . ($comp ? '<td class="num">' . bk_e($num($comp['ends'][$d][$e] ?? null)) . '</td><td class="num">' . bk_e($num($cat['ends'][$d][$e] ?? null)) . '</td>' : '')
                . '</tr>';
        }
    }
    $out .= '</tbody></table></div></div>';
}
$out .= '</div></div>'
    . '<script src="' . bk_e(bk_public_url('assets/zone.js')) . '?v=' . bk_e(bk_version()) . '"></script>'
    . '<script src="' . bk_e(bk_public_url('assets/compstats.js')) . '?v=' . bk_e(bk_version()) . '"></script>';
echo $out;
bk_foot();
