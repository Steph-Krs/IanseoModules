<?php
/**
 * Coaches' follow-up of the archers: every shoot of an archer on this server,
 * trainings and real competitions, and their World Archery results when the
 * archer is linked to an athlete (lib/waathletes.php), grouped by situation
 * (kind, format, distances, face), with the trend of the average per arrow,
 * every shoot end by end, and CSV exports.
 *
 * POST act=wa_link (wa, wa_name, wa_noc) / wa_refresh / wa_unlink, with key: the World Archery link.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/compstats.php';
trn_require_admin();

trn_archive_refresh();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $key = (string)($_POST['key'] ?? '');
    if (!trn_token_ok() || $key === '') {
        trn_flash(trn_text('ErrToken'), 'err');
        trn_redirect('followup.php');
    }
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'wa_link' || $act === 'wa_refresh') {
        $linked = trn_wa_athlete($key);
        $id = $act === 'wa_link' ? intval($_POST['wa'] ?? 0) : intval($linked['id'] ?? 0);
        $ok = $id > 0 && trn_wa_athlete_link($key, $id, $act === 'wa_link' ? (string)($_POST['wa_name'] ?? '') : (string)$linked['name'],
            $act === 'wa_link' ? (string)($_POST['wa_noc'] ?? '') : (string)$linked['noc']);
        trn_flash(trn_text($ok ? 'WaLinked' : 'WaErrApi', count(trn_wa_athlete($key)['results'] ?? [])), $ok ? 'ok' : 'err');
    } elseif ($act === 'wa_unlink') {
        trn_wa_athlete_unlink($key);
        trn_flash(trn_text('WaUnlinked'));
    }
    trn_redirect('followup.php?key=' . rawurlencode($key));
}

$csv = (string)($_GET['csv'] ?? '');
if ($csv === 'run') {
    $tourId = intval($_SESSION['TourId'] ?? 0);
    if ($tourId > 0) {
        $code = (string)safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = $tourId"))->ToCode;
        $lines = trn_results_rows("EnTournament = $tourId AND " . trn_not_ghost_sql($tourId));
        $run = trn_run($tourId);
        foreach ($lines as &$l) { $l['Kind'] = $run ? 'training' : 'competition'; $l['Format'] = $run ? (string)$run->TmName : get_text($l['TypeName'], 'Tournament'); }
        unset($l);
        trn_csv_out($lines, 'training-' . $code);
    }
}
if ($csv === 'all') {
    $lines = [];
    $rs = safe_r_sql("SELECT * FROM TrainingResults ORDER BY RsDate, RsTournament, RsFamily, RsGiven");
    while ($r = safe_fetch($rs)) {
        $l = ['Kind' => 'training'];
        foreach ((array)$r as $k => $v) $l[mb_substr($k, 2)] = $v;
        $lines[] = $l;
    }
    trn_csv_out($lines, 'trainings-' . date('Ymd'));
}
$key = (string)($_GET['key'] ?? '');
if ($csv === 'archer' && $key !== '') {
    trn_csv_out(trn_archer_history($key), 'archer-' . $key);
}

/**
 * Average per arrow of a result, or null when it says nothing (simulated round, no score).
 */
$perArrow = function ($h) {
    if (intval($h['Sim'] ?? 0) || intval($h['Score']) <= 0 || intval($h['Arrows']) <= 0) return null;
    return intval($h['Score']) / intval($h['Arrows']);
};
$num = function ($v, $dec = 2) {
    return $v === null ? '' : number_format($v, $dec, trn_text('DecimalSep'), '');
};

if ($key !== '') {
    $history = trn_archer_history($key);
    // The name and licence of the archer come from a shoot on this server (World Archery lines carry none).
    $first = null;
    foreach ($history as $h) if ($h['Kind'] !== 'wa') { $first = $h; break; }
    $name = $first ? trim($first['Family'] . ' ' . $first['Given']) : $key;
    trn_page_open(trn_text('FollowupOf', $name), ['assets/zone.js', 'assets/followchart.js'], '', ['followup.php', trn_text('BackFollowup')]);
    if ($history) echo '<p><a class="trn-btn" href="followup.php?csv=archer&amp;key=' . rawurlencode($key) . '">' . trn_t('CsvArcher') . '</a></p>';
    if ($first && $first['Licence'] !== '') echo '<p class="trn-note">' . trn_t('FieldCode') . ' ' . trn_esc($first['Licence']) . '</p>';

    // World Archery: the athlete linked to the archer, or the search to link one.
    $wa = trn_wa_athlete($key);
    $hidden = trn_token_field() . '<input type="hidden" name="key" value="' . trn_esc($key) . '">';
    echo '<details class="trn-step trn-fold" id="trn-wa"' . (isset($_GET['wa_q']) ? ' open' : '') . '><summary><h2>' . trn_t('WaFuTitle') . '</h2> <span class="trn-note">'
        . ($wa ? trn_t('WaFuLinked', ['name' => $wa['name'], 'noc' => $wa['noc'], 'n' => count($wa['results'])]) : trn_t('WaFuNone')) . '</span></summary>';
    if ($wa) {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', trn_wa_fold($wa['name'])), '-');
        echo '<p>' . trn_t('WaFuLinked', ['name' => $wa['name'], 'noc' => $wa['noc'], 'n' => count($wa['results'])])
            . ' <a href="https://www.worldarchery.sport/' . (trn_lang_code() === 'fr' ? 'fr/' : '') . 'profile/' . intval($wa['id']) . '/' . trn_esc($slug) . '/biography" target="_blank" rel="noopener noreferrer">'
            . trn_t('WaFuProfile') . '</a> <span class="trn-note">' . trn_t('WaFuUpdated', trn_esc(trn_date(mb_substr($wa['updated'], 0, 10)))) . '</span></p>'
            . '<form method="post" class="trn-inline">' . $hidden . '<input type="hidden" name="act" value="wa_refresh"><button type="submit" class="trn-btn">' . trn_t('WaFuRefresh') . '</button></form> '
            . '<form method="post" class="trn-inline" onsubmit="return confirm(this.dataset.confirm)" data-confirm="' . trn_esc(trn_text('WaFuUnlinkConfirm')) . '">' . $hidden
            . '<input type="hidden" name="act" value="wa_unlink"><button type="submit" class="trn-btn trn-danger">' . trn_t('WaFuUnlink') . '</button></form>';
    } else {
        $q = isset($_GET['wa_q']) ? (string)$_GET['wa_q'] : ($first ? trim($first['Family'] . ' ' . $first['Given']) : '');
        $noc = isset($_GET['wa_noc']) ? (string)$_GET['wa_noc'] : 'FRA';
        echo '<p class="trn-note">' . trn_t('WaFuHelp') . '</p><form method="get" class="trn-toolbar"><input type="hidden" name="key" value="' . trn_esc($key) . '">'
            . '<input type="search" name="wa_q" size="30" value="' . trn_esc($q) . '" aria-label="' . trn_t('ColName') . '"> '
            . '<input type="text" name="wa_noc" size="4" maxlength="3" value="' . trn_esc($noc) . '" aria-label="' . trn_t('WaCountry') . '" title="' . trn_t('WaCountry') . '"> '
            . '<button type="submit" class="trn-btn">' . trn_t('Search') . '</button></form>';
        if (isset($_GET['wa_q'])) {
            $found = trn_wa_athlete_search($q, $noc);
            if ($found === null) {
                echo '<p class="trn-msg trn-err">' . trn_t('WaErrApi') . '</p>';
            } elseif (!$found) {
                echo '<p class="trn-note">' . trn_t('WaFuNoAthlete') . '</p>';
            } else {
                echo '<table class="Tabella trn-table"><tr><th>' . trn_t('ColArcher') . '</th><th>' . trn_t('WaCountry') . '</th><th>' . trn_t('WaFuAge') . '</th><th></th></tr>';
                foreach ($found as $a) {
                    echo '<tr><td>' . trn_esc($a['name']) . '</td><td>' . trn_esc($a['noc']) . '</td><td class="Center">' . ($a['age'] ?: '') . '</td><td>'
                        . '<form method="post" class="trn-inline">' . $hidden . '<input type="hidden" name="act" value="wa_link"><input type="hidden" name="wa" value="' . intval($a['id']) . '">'
                        . '<input type="hidden" name="wa_name" value="' . trn_esc($a['name']) . '"><input type="hidden" name="wa_noc" value="' . trn_esc($a['noc']) . '">'
                        . '<button type="submit" class="trn-btn trn-primary">' . trn_t('WaFuLink') . '</button></form></td></tr>';
                }
                echo '</table><p class="trn-note">' . trn_t('WaFuSlow') . '</p>';
            }
        }
    }
    echo '</details>';
    if (!$history) {
        echo '<p class="trn-note">' . trn_t('FollowupNone') . '</p>';
        trn_page_close();
        exit;
    }

    // By situation.
    echo '<h2>' . trn_t('SituationsTitle') . '</h2>';
    echo '<table class="Tabella trn-table"><tr><th>' . trn_t('ColKind') . '</th><th>' . trn_t('ColFormat') . '</th><th>' . trn_t('CsvDistances')
        . '</th><th>' . trn_t('CsvFace') . '</th><th>' . trn_t('ColShoots') . '</th><th>' . trn_t('ColAvg') . '</th><th>' . trn_t('ColPerArrow')
        . '</th><th>' . trn_t('ColBest') . '</th><th>' . trn_t('ColLast') . '</th><th>' . trn_t('ColDuels') . '</th></tr>';
    foreach (trn_situations($history) as $s) {
        echo '<tr data-src="' . trn_esc($s['kind']) . '"><td>' . trn_esc(trn_kind_label($s['kind'])) . '</td><td>' . trn_esc($s['format'])
            . '</td><td>' . trn_esc($s['distances']) . '</td><td>' . trn_esc($s['face']) . '</td><td class="Center">' . intval($s['n'])
            . '</td><td class="Right">' . $num($s['avg'], 1) . '</td><td class="Right">' . $num($s['perArrow'])
            . '</td><td class="Right">' . ($s['best'] ?: '') . '</td><td class="Right">' . ($s['last'] ?? '')
            . '</td><td class="Center">' . ($s['won'] + $s['lost'] ? intval($s['won']) . ' - ' . intval($s['lost']) : '') . '</td></tr>';
    }
    echo '</table>';

    // End by end, every shoot still in ianseo with its arrows (an archived training keeps only its totals),
    // drawn by assets/followchart.js: one line per shoot, filters by kind, situation and shoot, the average.
    $shoots = [];
    $layouts = [];
    foreach ($history as $h) {
        // A World Archery result: its ends and its arrows by value as World Archery published them.
        if ($h['Kind'] === 'wa') {
            if (empty($h['WaEnds']) && empty($h['WaQSpread']) && empty($h['WaDSpread'])) continue;
            $dists = [];
            $ends = [];
            $sum = 0;
            foreach ((array)$h['WaEnds'] as $d => $pts) { $dists[] = ['d' => intval($d), 'n' => count($pts)]; $ends[intval($d)] = $pts; $sum += array_sum($pts); }
            $face = trn_cs_wa_face(intval($h['WaDisc']), (string)$h['Division']);
            $shoots[] = ['id' => 'wa' . intval($h['Tournament']) . $h['Division'], 'src' => 'wa', 'date' => trn_date($h['Date']), 'iso' => mb_substr((string)$h['Date'], 0, 10),
                'name' => (string)$h['Name'], 'sit' => trim($h['Format'] . ' - ' . $h['Division'], ' -'), 'dists' => $dists, 'ends' => $ends,
                'avg' => intval($h['Arrows']) ? round($sum / intval($h['Arrows']), 3) : null, 'score' => intval($h['Score']),
                'qz' => ['face' => $face, 'spread' => trn_cs_spread_from_counts((array)$h['WaQSpread'])],
                'dz' => ['face' => $face, 'spread' => trn_cs_spread_from_counts((array)$h['WaDSpread'])]];
            continue;
        }
        $en = intval($h['Entry']);
        if ($en <= 0 || intval($h['Sim'] ?? 0)) continue;
        $tid = intval($h['Tournament']);
        $row = trn_cs_entry($en);
        if (!$row || intval($row->EnTournament) !== $tid) continue;
        if (!isset($layouts[$tid])) $layouts[$tid] = trn_cs_layout($tid);
        $parsed = trn_cs_parse($row, intval($row->ToNumDist), $layouts[$tid]);
        $duel = trn_cs_duel_letters($tid, " AND FinAthlete = $en")[$en] ?? [];
        if (!$parsed && !$duel) continue;
        $fig = trn_cs_figures($parsed ? [$parsed] : []);
        $dists = [];
        foreach ($fig['ends'] as $d => $ends) $dists[] = ['d' => $d, 'n' => count($ends)];
        $shoots[] = ['id' => $en, 'src' => $h['Kind'], 'date' => trn_date($h['Date']), 'iso' => mb_substr((string)$h['Date'], 0, 10), 'name' => (string)$h['Name'],
            'sit' => trim($h['Format'] . ' - ' . $h['Distances'] . ($h['Face'] !== '' ? ' - ' . $h['Face'] : ''), ' -'),
            'dists' => $dists, 'ends' => $fig['ends'], 'avg' => $fig['avg'], 'score' => intval($h['Score']),
            'qz' => ['face' => trn_cs_face_kind($row), 'spread' => $fig['spread']],
            'dz' => ['face' => $duel ? trn_cs_duel_face($row) : '', 'spread' => $duel ? trn_cs_duel_figures([$duel])['spread'] : []]];
    }
    // Average per arrow over time, one dot per shoot: drawn by assets/followchart.js, so that the filters apply.
    $avgPoints = [];
    foreach (array_reverse($history) as $h) {
        $v = $perArrow($h);
        if ($v === null) continue;
        // id: the same as the shoot of the chart, so that unticking a shoot takes its dot away too.
        $avgPoints[] = ['id' => $h['Kind'] === 'wa' ? 'wa' . intval($h['Tournament']) . $h['Division'] : intval($h['Entry']), 'iso' => mb_substr((string)$h['Date'], 0, 10), 'date' => trn_date($h['Date']), 'name' => (string)$h['Name'],
            'src' => $h['Kind'], 'score' => intval($h['Score']), 'v' => round($v, 3),
            'sit' => $h['Kind'] === 'wa' ? trim($h['Format'] . ' - ' . $h['Division'], ' -') : trim($h['Format'] . ' - ' . $h['Distances'] . ($h['Face'] !== '' ? ' - ' . $h['Face'] : ''), ' -')];
    }
    if ($shoots || $avgPoints) {
        $zt = ['zone' => trn_text('CsZoneResult'), 'zoneNone' => trn_text('CsZoneNone'), 'miss' => trn_text('CsMiss'),
            'pct' => trn_text('CsZonePct'), 'spread' => trn_text('CsSpread'), 'all' => trn_text('FuZoneAll')];
        echo '<h2>' . trn_t('FuChartTitle') . '</h2><section class="trn-step" id="trn-fc" data-fc="'
            . trn_esc(json_encode(['shoots' => $shoots, 'points' => $avgPoints, 'dec' => trn_text('DecimalSep'), 'zt' => $zt,
                'deerImg' => trn_asset('assets/target-3d.png'), 'bslImg' => trn_asset('assets/target-beursault.png')], JSON_UNESCAPED_UNICODE)) . '">'
            . '<p class="trn-note">' . trn_t('FuChartHelp') . '</p>'
            . '<div class="trn-cs-cmp" id="trn-fc-filters"></div>'
            . '<details class="trn-fc-pick"><summary class="trn-btn">' . trn_t('FuChartShoots') . '</summary><div class="trn-columns" id="trn-fc-list"></div></details>'
            . '<div class="trn-cs-legend" id="trn-fc-legend"></div><div class="trn-cs-chart" id="trn-fc-chart"><p class="trn-note">' . trn_t('CsChartNoJs') . '</p></div>'
            . '</section>'
            // Success zone of the shoots shown: the qualification, and next to it the duels.
            . '<section class="trn-step"><h2>' . trn_t('FuZoneTitle') . '</h2><p class="trn-note">' . trn_t('CsZoneHint') . '</p><div class="trn-zones">'
            . '<div class="trn-zone-panel"><h3>' . trn_t('CsZoneQual') . '</h3><div class="trn-zone-box" id="trn-fc-zq"></div></div>'
            . '<div class="trn-zone-panel"><h3>' . trn_t('CsZoneDuels') . '</h3><div class="trn-zone-box" id="trn-fc-zd"></div></div></div></section>'
            . '<h2>' . trn_t('ChartTitle') . '</h2><section class="trn-step"><div class="trn-cs-legend" id="trn-fc-avglegend"></div><div class="trn-cs-chart" id="trn-fc-avg"></div></section>';
    }

    // Every shoot.
    echo '<h2>' . trn_t('HistoryTitle') . '</h2>';
    echo '<table class="Tabella trn-table"><tr><th>' . trn_t('ColDate') . '</th><th>' . trn_t('ColName') . '</th><th>' . trn_t('ColKind')
        . '</th><th>' . trn_t('ColCategory') . '</th><th>' . trn_t('CsvDistances') . '</th><th>' . trn_t('CsvScore') . '</th><th>'
        . trn_t('ColPerArrow') . '</th><th>' . trn_t('CsvQualRank') . '</th><th>' . trn_t('CsvFinalRank') . '</th><th>' . trn_t('ColDuels') . '</th></tr>';
    // Shoots still in ianseo (a training deleted since keeps its archived line): their statistics can be opened.
    $alive = [];
    $pairsIn = [];
    foreach ($history as $h) if (intval($h['Entry']) > 0) $pairsIn[] = '(' . intval($h['Entry']) . ',' . intval($h['Tournament']) . ')';
    if ($pairsIn) {
        $rs = safe_r_sql("SELECT EnId FROM Entries WHERE (EnId, EnTournament) IN (" . implode(',', array_unique($pairsIn)) . ")");
        while ($r = safe_fetch($rs)) $alive[intval($r->EnId)] = true;
    }
    foreach ($history as $h) {
        $title = trn_esc($h['Name']);
        if (isset($alive[intval($h['Entry'])]) && !intval($h['Sim'] ?? 0)) {
            $title = '<a href="stats.php?en=' . intval($h['Entry']) . '&amp;key=' . rawurlencode($key) . '" title="' . trn_t('FollowupStatsTitle') . '">' . $title . '</a>';
        }
        echo '<tr data-src="' . trn_esc($h['Kind']) . '" data-date="' . trn_esc(mb_substr((string)$h['Date'], 0, 10)) . '"><td>' . trn_esc(trn_date($h['Date'])) . '</td><td>' . $title . ' <span class="trn-note">' . trn_esc($h['Format']) . '</span></td>'
            . '<td>' . trn_esc(trn_kind_label($h['Kind'])) . (intval($h['Sim'] ?? 0) ? ' <span class="trn-badge">' . trn_t('DuelsOnly') . '</span>' : '') . '</td>'
            . '<td>' . trn_esc($h['Division'] . $h['Class']) . '</td><td>' . trn_esc($h['Distances']) . '</td>'
            . '<td class="Right">' . (intval($h['Sim'] ?? 0) ? '' : intval($h['Score'])) . '</td><td class="Right">' . $num($perArrow($h)) . '</td>'
            . '<td class="Center">' . (intval($h['QualRank']) ?: '') . '</td><td class="Center">' . (intval($h['FinalRank']) ?: '') . '</td>'
            . '<td class="Center">' . (intval($h['Won']) + intval($h['Lost']) ? intval($h['Won']) . ' - ' . intval($h['Lost']) : '') . '</td></tr>';
    }
    echo '</table>';
    trn_page_close();
    exit;
}

// List of the archers.
$q = trim((string)($_GET['q'] ?? ''));
trn_page_open(trn_text('FollowupTitle'));
echo '<p class="trn-lead">' . trn_t('FollowupLead') . '</p>';
echo '<form method="get" class="trn-toolbar"><input type="search" name="q" size="30" value="' . trn_esc($q) . '" placeholder="' . trn_t('LookupPlaceholder')
    . '"> <button type="submit" class="trn-btn">' . trn_t('Search') . '</button> <a class="trn-btn" href="followup.php?csv=all">' . trn_t('CsvAll') . '</a></form>';

$people = [];   // key => ['name', 'club', 'trainings', 'competitions', 'last']
$add = function ($key, $name, $club) use (&$people) {
    if (!isset($people[$key])) $people[$key] = ['name' => $name, 'club' => $club, 'trainings' => 0, 'competitions' => 0, 'last' => ''];
};
if ($q !== '') {
    if (mb_strlen($q) >= 2) {
        $like = StrSafe_DB($q . '%');
        $rs = safe_r_sql("SELECT DISTINCT EnCode, EnFirstName, EnName FROM Entries
            WHERE EnAthlete = 1 AND (EnCode = " . StrSafe_DB($q) . " OR EnFirstName LIKE $like OR EnName LIKE $like)
            ORDER BY EnFirstName, EnName LIMIT 60");
        while ($r = safe_fetch($rs)) $add(trn_archer_key($r->EnCode, $r->EnFirstName, $r->EnName), trim($r->EnFirstName . ' ' . $r->EnName), '');
        $rs = safe_r_sql("SELECT DISTINCT RsKey, RsFamily, RsGiven FROM TrainingResults
            WHERE RsLicence = " . StrSafe_DB($q) . " OR RsFamily LIKE $like OR RsGiven LIKE $like LIMIT 60");
        while ($r = safe_fetch($rs)) $add($r->RsKey, trim($r->RsFamily . ' ' . $r->RsGiven), '');
    }
} else {
    foreach (trn_archers(true) as $a) $add(trn_archer_key($a->ArCode, $a->ArFamilyName, $a->ArGivenName), trim($a->ArFamilyName . ' ' . $a->ArGivenName), $a->ArClubCode);
    $rs = safe_r_sql("SELECT RsKey, MAX(RsFamily) AS F, MAX(RsGiven) AS G FROM TrainingResults GROUP BY RsKey");
    while ($r = safe_fetch($rs)) $add($r->RsKey, trim($r->F . ' ' . $r->G), '');
}

if ($people) {
    $keys = array_map('strval', array_keys($people));
    $in = implode(',', array_map('StrSafe_DB', $keys));
    $rs = safe_r_sql("SELECT RsKey, COUNT(*) AS N, MAX(RsDate) AS D FROM TrainingResults WHERE RsKey IN ($in) GROUP BY RsKey");
    while ($r = safe_fetch($rs)) { $people[$r->RsKey]['trainings'] = intval($r->N); $people[$r->RsKey]['last'] = (string)$r->D; }
    $codes = [];
    foreach ($keys as $k) if (strncmp($k, 'L:', 2) === 0) $codes[] = StrSafe_DB(mb_substr($k, 2));
    if ($codes) {
        $rs = safe_r_sql("SELECT EnCode, COUNT(*) AS N, MAX(ToWhenFrom) AS D FROM Entries INNER JOIN Tournament ON ToId = EnTournament
            WHERE EnCode IN (" . implode(',', $codes) . ") AND EnTournament NOT IN (SELECT RnTournament FROM TrainingRuns)
            GROUP BY EnCode");
        while ($r = safe_fetch($rs)) {
            $k = 'L:' . $r->EnCode;
            $people[$k]['competitions'] = intval($r->N);
            if ((string)$r->D > $people[$k]['last']) $people[$k]['last'] = (string)$r->D;
        }
    }
    uasort($people, function ($a, $b) { return strcmp($a['name'], $b['name']); });
    echo '<table class="Tabella trn-table"><tr><th>' . trn_t('ColArcher') . '</th><th>' . trn_t('FieldClub') . '</th><th>' . trn_t('ColTrainings')
        . '</th><th>' . trn_t('ColCompetitions') . '</th><th>' . trn_t('ColLastShoot') . '</th><th></th></tr>';
    foreach ($people as $k => $p) {
        echo '<tr><td>' . trn_esc($p['name']) . '</td><td>' . trn_esc($p['club']) . '</td><td class="Center">' . ($p['trainings'] ?: '')
            . '</td><td class="Center">' . ($p['competitions'] ?: '') . '</td><td>' . trn_esc(trn_date($p['last'])) . '</td>'
            . '<td><a class="trn-btn" href="followup.php?key=' . rawurlencode($k) . '">' . trn_t('Open') . '</a></td></tr>';
    }
    echo '</table>';
} else {
    echo '<p class="trn-note">' . trn_t($q !== '' ? 'LookupNone' : 'FollowupEmpty') . '</p>';
}
trn_page_close();
