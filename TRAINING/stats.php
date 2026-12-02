<?php
/**
 * stats.php?en=<EnId> — an archer's statistics on one competition or training (lib/compstats.php):
 * points end by end (target by target on a course), average arrow, success zone at the percentage
 * the coach sets, spread of the arrows, compared with the competition, the category, or an archer
 * of the competition picked in a list (?cmp=<EnId>: that archer's figures, as JSON).
 *
 * Opened from the live page (an archer of the open competition) or from the archers' follow-up
 * (any shoot still in ianseo: the follow-up is for the administrator).
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/compstats.php';

$row = trn_cs_entry(intval($_GET['en'] ?? 0));
if ($row && intval($row->EnTournament) === intval($_SESSION['TourId'] ?? 0)) {
    CheckTourSession(true);
    checkFullACL(AclQualification, '', AclReadOnly);
} else {
    trn_require_admin();
}
$key = (string)($_GET['key'] ?? '');
$layout = $row ? trn_cs_layout($row->ToId) : [];
$nDist = $row ? intval($row->ToNumDist) : 0;

// An archer of the competition picked for comparison: their figures only.
if (isset($_GET['cmp'])) {
    $one = $row ? trn_cs_one($row->ToId, intval($_GET['cmp']), $nDist, $layout) : null;
    JsonOut($one ? ['error' => 0, 'msg' => '', 'series' => $one] : ['error' => 1, 'msg' => trn_text('CsNoStats')]);
}

if (!$row) {
    trn_page_open(trn_text('CsTitle'), [], '', ['followup.php', trn_text('BackFollowup')]);
    echo '<p class="trn-msg trn-err">' . trn_t('CsNoStats') . '</p>';
    trn_page_close();
    exit;
}

$tourId = intval($row->ToId);
$name = trim($row->EnFirstName . ' ' . $row->EnName);
$mine = trn_cs_parse($row, $nDist, $layout);
$me = trn_cs_figures([$mine]);
$me['name'] = $name;
$comp = $cat = $real = null;
$others = [];
// With simulated competitors, the training's real archers alone are a series of their own.
$ghosts = trn_ghosts($tourId);
if ($mine) {
    $pAll = $pCat = $pReal = [];
    foreach (trn_cs_entries($tourId) as $r) {
        $p = trn_cs_parse($r, $nDist, $layout);
        $pAll[] = $p;
        if (!isset($ghosts[intval($r->EnId)])) $pReal[] = $p;
        if ($r->EnDivision === $row->EnDivision && $r->EnClass === $row->EnClass) $pCat[] = $p;
        if (intval($r->EnId) !== intval($row->EnId)) {
            $others[] = ['id' => intval($r->EnId), 'name' => trim($r->EnFirstName . ' ' . $r->EnName),
                'cat' => trim(($r->DivDescription ?: $r->EnDivision) . ' ' . ($r->ClDescription ?: $r->EnClass))];
        }
    }
    $comp = trn_cs_figures($pAll);
    $comp['name'] = trn_text('CsComp');
    $cat = trn_cs_figures($pCat);
    $cat['name'] = trn_text('CsCat');
    if ($ghosts && $pReal) {
        $real = trn_cs_figures($pReal);
        $real['name'] = trn_text('CsReal');
    }
}

$field = in_array(intval($row->ToCategory), [4, 8], true);
$labels = trn_cs_dist_labels($row);
$dists = [];
foreach ($me['ends'] as $d => $ends) $dists[] = ['d' => $d, 'label' => $labels[$d], 'n' => count($ends)];
$dec = trn_text('DecimalSep');
$num = function ($v, $n = 1) use ($dec) {
    return $v === null ? '-' : number_format((float)$v, $n, $dec, ' ');
};

// The scorecard is printed by the core for the open competition only.
$open = intval($row->EnTournament) === intval($_SESSION['TourId'] ?? 0);
trn_page_open(trn_text('CsTitleOf', $name), [], '', $key !== '' ? ['followup.php?key=' . rawurlencode($key), trn_text('BackFollowup')] : ['live.php', trn_text('LiveTitle')]);
// Scorecards, printed by the core for the open competition only: the qualification, then each duel the
// archer has shot (an opponent known), in the order of the rounds.
$cards = '';
if ($open) {
    $cards = '<a class="trn-btn" href="scorecard.php?en=' . intval($row->EnId) . '" target="_blank" rel="noopener">' . trn_t('CsScorecardQual') . '</a>';
    $rs = safe_r_sql("SELECT a.FinEvent, a.FinMatchNo, GrPhase, EvFinalFirstPhase FROM Finals a
        INNER JOIN Finals b ON b.FinTournament = a.FinTournament AND b.FinEvent = a.FinEvent AND b.FinMatchNo = (a.FinMatchNo ^ 1) AND b.FinAthlete > 0
        INNER JOIN Grids ON GrMatchNo = a.FinMatchNo
        INNER JOIN Events ON EvTournament = a.FinTournament AND EvCode = a.FinEvent AND EvTeamEvent = 0
        WHERE a.FinTournament = $tourId AND a.FinAthlete = " . intval($row->EnId) . " ORDER BY a.FinEvent, GrPhase DESC");
    while ($r = safe_fetch($rs)) {
        $cards .= ' <a class="trn-btn" href="duelcard.php?team=0&amp;event=' . rawurlencode($r->FinEvent) . '&amp;m=' . intval($r->FinMatchNo) . '" target="_blank" rel="noopener">'
            . trn_t('CsScorecardDuel', ['round' => trn_phase_label(intval($r->GrPhase), intval($r->EvFinalFirstPhase)), 'event' => $r->FinEvent]) . '</a>';
    }
}
$out = ($cards !== '' ? '<p>' . $cards . '</p>' : '')
    . '<p class="trn-lead">' . trn_esc($row->ToName) . ' - ' . trn_esc(trn_date($row->ToWhenFrom))
    . ' - ' . trn_esc(($row->DivDescription ?: $row->EnDivision) . ' ' . ($row->ClDescription ?: $row->EnClass)) . '</p>';

// Headline figures.
$best = null;
foreach ($me['ends'] as $ends) foreach ($ends as $v) if ($v !== null && ($best === null || $v > $best)) $best = $v;
$out .= '<div class="trn-cs-sum">'
    . '<div class="trn-cs-card"><div class="trn-cs-n">' . intval($row->QuScore) . '</div><div class="trn-cs-l">' . trn_t('CsScore')
    . (intval($row->QuClRank) > 0 ? ' - ' . trn_t('CsRanked', intval($row->QuClRank)) : '') . '</div></div>'
    . '<div class="trn-cs-card"><div class="trn-cs-n">' . trn_esc($num($me['avg'], 2)) . '</div><div class="trn-cs-l">' . trn_t('CsAvgArrow')
    . ($cat && $cat['avg'] !== null ? ' - ' . trn_t('CsCatShort', $num($cat['avg'], 2)) : '') . '</div></div>'
    . '<div class="trn-cs-card"><div class="trn-cs-n">' . intval($me['arrows']) . '</div><div class="trn-cs-l">' . trn_t('CsArrows') . '</div></div>'
    . '<div class="trn-cs-card"><div class="trn-cs-n">' . ($best === null ? '-' : intval($best)) . '</div><div class="trn-cs-l">'
    . trn_t($field ? 'CsBestTarget' : 'CsBestEnd') . '</div></div></div>';

if (!$mine) {
    // Keyed in as totals, or nothing shot yet: no arrow to read.
    $out .= '<p class="trn-note">' . trn_t('CsTotalsOnly') . '</p>';
    echo $out;
    trn_page_close();
    exit;
}

// The duels: the archer's arrows, and the same groups as the qualification (competition, real archers, category).
$duels = null;
$sets = trn_cs_duel_letters($tourId);
if (!empty($sets[intval($row->EnId)])) {
    $catOf = [];
    $rs = safe_r_sql("SELECT EnId, EnDivision, EnClass FROM Entries WHERE EnTournament = $tourId");
    while ($r = safe_fetch($rs)) $catOf[intval($r->EnId)] = $r->EnDivision . '|' . $r->EnClass;
    $mineCat = $row->EnDivision . '|' . $row->EnClass;
    $dReal = $dCat = [];
    foreach ($sets as $id => $l) {
        if (!isset($ghosts[$id])) $dReal[] = $l;
        if (($catOf[$id] ?? '') === $mineCat) $dCat[] = $l;
    }
    $ds = ['me' => trn_cs_duel_figures([$sets[intval($row->EnId)]]), 'comp' => trn_cs_duel_figures(array_values($sets)),
        'real' => $ghosts && $dReal ? trn_cs_duel_figures($dReal) : null, 'cat' => trn_cs_duel_figures($dCat)];
    $ds['me']['name'] = $name;
    $ds['comp']['name'] = trn_text('CsComp');
    if ($ds['real']) $ds['real']['name'] = trn_text('CsReal');
    $ds['cat']['name'] = trn_text('CsCat');
    $duels = ['face' => trn_cs_duel_face($row), 'series' => $ds];
}

$data = [
    'field' => $field, 'face' => trn_cs_face_kind($row), 'dists' => $dists, 'duels' => $duels,
    'deerImg' => trn_asset('assets/target-3d.png'), 'bslImg' => trn_asset('assets/target-beursault.png'),
    'series' => ['me' => $me, 'comp' => $comp, 'real' => $real, 'cat' => $cat], 'others' => $others,
    'cmpUrl' => 'stats.php?en=' . intval($row->EnId) . '&cmp=',
    't' => ['end' => trn_text($field ? 'CsTargetN' : 'CsEndN'), 'pts' => trn_text('CsPoints'), 'zone' => trn_text('CsZoneResult'),
        'zoneNone' => trn_text('CsZoneNone'), 'miss' => trn_text('CsMiss'), 'err' => trn_text('CsNoStats'),
        'pct' => trn_text('CsZonePct'), 'spread' => trn_text('CsSpread'),
        'dec' => $dec, 'thousands' => ' '],
];

// Evolution, with what it can be compared with.
$cmp = '<div class="trn-cs-cmp"><span>' . trn_t('CsCompareWith') . '</span>'
    . '<label><input type="checkbox" data-series="comp" checked> ' . trn_t('CsComp') . ' <small>(' . trn_t('CsCount', intval($comp['count'])) . ')</small></label>'
    . ($real ? '<label><input type="checkbox" data-series="real" checked> ' . trn_t('CsReal') . ' <small>(' . trn_t('CsCount', intval($real['count'])) . ')</small></label>' : '')
    . '<label><input type="checkbox" data-series="cat" checked> ' . trn_t('CsCat') . ' <small>(' . trn_t('CsCount', intval($cat['count'])) . ')</small></label>';
if ($others) {
    $cmp .= '<select id="trn-cs-pick" aria-label="' . trn_t('CsChooseArcher') . '"><option value="">' . trn_t('CsChooseArcher') . '</option>';
    $grp = null;
    foreach ($others as $o) {
        if ($o['cat'] !== $grp) { $cmp .= ($grp !== null ? '</optgroup>' : '') . '<optgroup label="' . trn_esc($o['cat']) . '">'; $grp = $o['cat']; }
        $cmp .= '<option value="' . $o['id'] . '">' . trn_esc($o['name']) . '</option>';
    }
    $cmp .= '</optgroup></select>';
}
$cmp .= '</div>';
$out .= '<div id="trn-cs" data-cs="' . trn_esc(json_encode($data, JSON_UNESCAPED_UNICODE)) . '">'
    . '<section class="trn-step"><h2>' . trn_t($field ? 'CsEvolTargets' : 'CsEvolEnds') . '</h2>' . $cmp
    . '<div class="trn-cs-legend" id="trn-cs-legend"></div><div class="trn-cs-chart" id="trn-cs-chart"><p class="trn-note">' . trn_t('CsChartNoJs') . '</p></div></section>';

// Success zone and spread of the arrows: the qualification, and next to it the duels (assets/zone.js).
$out .= '<section class="trn-step"><h2>' . trn_t('CsZone') . '</h2><p class="trn-note">' . trn_t('CsZoneHint') . '</p><div class="trn-zones">'
    . '<div class="trn-zone-panel"><h3>' . trn_t('CsZoneQual') . '</h3><div class="trn-zone-box" data-zone="q"></div></div>'
    . ($duels ? '<div class="trn-zone-panel"><h3>' . trn_t('CsZoneDuels') . '</h3><div class="trn-zone-box" data-zone="d"></div></div>' : '')
    . '</div></section>';

// The chart's table (also what is read without script or colours).
$out .= '<section class="trn-step"><h2>' . trn_t('CsTable') . '</h2><table class="Tabella trn-table" id="trn-cs-table"><thead><tr><th>'
    . trn_t($field ? 'CsTargetCol' : 'CsEndCol') . '</th><th class="Right">' . trn_esc($name) . '</th>'
    . '<th class="Right">' . trn_t('CsComp') . '</th>' . ($real ? '<th class="Right">' . trn_t('CsReal') . '</th>' : '')
    . '<th class="Right">' . trn_t('CsCat') . '</th></tr></thead><tbody>';
foreach ($me['ends'] as $d => $ends) {
    if (count($me['ends']) > 1) $out .= '<tr class="trn-cs-dist"><th colspan="' . ($real ? 5 : 4) . '">' . trn_esc($labels[$d]) . '</th></tr>';
    foreach ($ends as $e => $v) {
        $out .= '<tr><td>' . ($e + 1) . '</td><td class="Right"><b>' . ($v === null ? '-' : intval($v)) . '</b></td>'
            . '<td class="Right">' . trn_esc($num($comp['ends'][$d][$e] ?? null)) . '</td>'
            . ($real ? '<td class="Right">' . trn_esc($num($real['ends'][$d][$e] ?? null)) . '</td>' : '')
            . '<td class="Right">' . trn_esc($num($cat['ends'][$d][$e] ?? null)) . '</td></tr>';
    }
}
$out .= '</tbody></table></section></div>'
    . '<script src="' . trn_esc(trn_asset('assets/zone.js')) . '"></script><script src="' . trn_esc(trn_asset('assets/compstats.js')) . '"></script>';
echo $out;
trn_page_close();
