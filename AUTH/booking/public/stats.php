<?php
/**
 * booking/public/stats.php — the competitor's statistics, overview.
 *
 * A few figures over every shot of THEIR licence on this server, then one folding block per
 * discipline listing its combinations (bow, distance, target face or peg): scores shot at another
 * distance or on another face do not compare, each combination has its own page
 * (stats-detail.php). Competitions with "No publication" (level 1, private to the organiser) and
 * those not started are left out (lib/stats.php). Unofficial data, federation record
 * (stats-import.php) and World Archery (stats-wa.php): notes at the top until dealt with, then at
 * the foot of the page.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/stats.php';
require_once dirname(__DIR__) . '/lib/goals.php';

$archer = bk_require_archer();
$rounds = bk_stats_rounds($archer->BaLicence);
$byDisc = bk_stats_combos($rounds);
$badges = bk_stats_badges($rounds);
$base = bk_public_url();

// Three notes: unofficial data, federation record, World Archery results. Each one stays at the top
// while it asks for something, and goes to the foot of the page once dealt with — the record
// imported, World Archery linked, the warning closed by its cross (cookie per archer, read here,
// so that it does not jump at the top first) — leaving the top to the figures.
$pal = bk_pal_status($archer->BaLicence);
$wa = bk_wh_link_get($archer->BaLicence);
$noteCookie = 'bk_stat_note_' . intval($archer->BaId);
$noteHidden = !empty($_COOKIE[$noteCookie]);
$done = intval($_GET['pal'] ?? -1);
$noteTxt = '<div class="bk-stat-note-txt">' . bk_t('StatNote')
    . ($noteHidden ? '' : '<button type="button" class="bk-stat-note-x" title="' . bk_e(bk_t('StatNoteHide')) . '" aria-label="'
        . bk_e(bk_t('StatNoteHide')) . '">×</button>') . '</div>';
$palTxt = '<div class="bk-stat-note-pal"><span>' . bk_e($pal ? bk_t('PalStatusShort', array('n' => $pal['n'], 'first' => $pal['first'], 'last' => $pal['last']))
        : bk_t('PalInvite')) . '</span>'
    . '<a class="bk-btn bk-btn-sm" href="' . bk_e(bk_public_url('stats-import.php')) . '">'
    . bk_e(bk_t($pal ? 'PalUpdateBtn' : 'PalImportBtn')) . '</a></div>';
// World Archery results (lib/wahistory.php): the athlete linked, or the invitation to link one.
$waTxt = '<div class="bk-stat-note-pal"><span>' . bk_e($wa
        ? bk_t('WhStatusShort', array('name' => $wa['name'], 'n' => count($wa['results']))) : bk_t('WhInvite')) . '</span>'
    . '<a class="bk-btn bk-btn-sm" href="' . bk_e(bk_public_url('stats-wa.php')) . '">' . bk_e(bk_t($wa ? 'WhSeeBtn' : 'WhLinkBtn')) . '</a></div>';
$top = ($noteHidden ? '' : $noteTxt) . ($pal ? '' : $palTxt) . ($wa ? '' : $waTxt);
$end = ($noteHidden ? $noteTxt : '') . ($pal ? $palTxt : '') . ($wa ? $waTxt : '');
$endBox = '<div class="bk-stat-note bk-stat-end" id="bk-stat-end"' . ($end === '' ? ' hidden' : '') . '>' . $end . '</div>'
    . ($noteHidden ? '' : '<script>(function () { var x = document.querySelector(".bk-stat-note-x"); if (!x) return;'
        . ' x.addEventListener("click", function () {'
        . ' document.cookie = ' . json_encode($noteCookie . '=1; max-age=31536000; path=' . bk_public_url() . '; SameSite=Lax') . ';'
        . ' var t = x.parentNode, top = t.parentNode, end = document.getElementById("bk-stat-end");'
        . ' x.parentNode.removeChild(x); end.insertBefore(t, end.firstChild); end.hidden = false;'
        . ' if (!top.children.length) top.parentNode.removeChild(top); }); })();</script>');

bk_head(bk_t('NavStatsTitle'));
$out = '<link rel="stylesheet" href="' . bk_e(bk_public_url('assets/stats.css')) . '?v=' . bk_e(bk_version()) . '">'
    . ($done >= 0 ? bk_msg('ok', bk_t('PalDone', $done)) : '')
    . ($top !== '' ? '<div class="bk-stat-note">' . $top . '</div>' : '')
    . bk_slot('stats', array('disc' => isset($rounds) && $rounds ? (string) end($rounds)['disc'] : ''));
if (!$rounds) {
    echo $out . '<p class="bk-empty">' . bk_e(bk_t('StatNone')) . ' <a href="' . bk_e(bk_public_url('calendar.php')) . '">'
        . bk_e(bk_t('SeeOpenComps')) . '</a>.</p>' . $endBox;
    bk_foot();
    exit;
}

$n = function ($v, $one, $many) { return bk_t($v > 1 ? $many : $one, $v); };
// Number of rounds; a competition of matches only has none.
$nr = function ($v) use ($n) { return $v > 0 ? $n($v, 'StatRoundN1', 'StatRoundN') : bk_t('StatNoScore'); };
$seps = bk_number_seps();
$num = function ($v, $dec = 0) use ($seps) { return number_format($v, $dec, $seps['dec'], $seps['thousands']); };
$card = function ($v, $label) { return '<div class="bk-stat-card"><div class="bk-stat-n">' . $v . '</div><div class="bk-stat-l">' . bk_e($label) . '</div></div>'; };

$tot = bk_stats_totals($rounds);
$nShot = count(array_filter($rounds, 'bk_stats_shot'));
$out .= '<div class="bk-stat-sum">'
    . $card($num($tot['tours']), bk_t($tot['tours'] > 1 ? 'StatComps' : 'StatComp'))
    . $card($num($nShot), bk_t($nShot > 1 ? 'StatRounds' : 'StatRound'))
    . $card($num($tot['arrows']), bk_t('StatArrows'))
    . ($tot['walk'] > 0 ? $card(bk_e(bk_t('StatKm', $num($tot['walk'] / 1000, 1))), bk_t('StatWalk')) : '')
    . $card($num(count($byDisc)), bk_t(count($byDisc) > 1 ? 'StatDiscs' : 'StatDisc'))
    // "on this server" no longer holds once the federation record is in.
    . $card(bk_e(substr($rounds[0]['date'], 0, 4)), bk_t($pal ? 'StatSinceAll' : 'StatSince'))   // bytes: ASCII date
    . '</div>';

// Season goals (goals.php): those of the current season, or the invitation to set one.
$out .= bk_goal_block_html($archer->BaLicence, bk_goal_history($byDisc), '<h2 class="bk-stat-h">'
    . bk_e(bk_t('GoalMine', bk_goal_season_label(bk_goal_season_now()))) . '</h2>');

$caret = '<svg class="bk-sd-caret" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
    . ' stroke-width="2.2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
$first = true;
foreach ($byDisc as $disc => $combos) {
    $all = array();
    foreach ($combos as $c) $all = array_merge($all, $c['rounds']);
    $t = bk_stats_totals($all);

    // The highest distinction of the most recent combination that has one.
    $top = '';
    foreach ($combos as $c) {
        $b = bk_stats_combo_badges($c, $badges);
        if ($b && ($lv = bk_stats_top($b))) {
            $top = bk_dist_visual($b['ctx'], $lv['id'], bk_t('DistLvl' . $lv['id']), $base, 38);
            break;
        }
    }

    $out .= '<details class="bk-sd"' . ($first ? ' open' : '') . '><summary>'
        . '<span class="bk-sd-ic">' . bk_disc_icon(bk_stats_icon_key($disc), 26) . '</span>'
        . '<span class="bk-sd-t"><b>' . bk_e(bk_t('DistDisc' . $disc)) . '</b><span>'
        . bk_e($nr(count(array_filter($all, 'bk_stats_shot'))) . ' · ' . $n($t['tours'], 'StatCompN1', 'StatCompN')) . '</span></span>'
        . '<span class="bk-sd-top">' . $top . '</span>' . $caret . '</summary><div class="bk-sd-list">';
    $first = false;

    foreach ($combos as $c) {
        $best = bk_stats_best($c['rounds']);
        $last = end($c['rounds']);
        $shot = array_values(array_filter($c['rounds'], 'bk_stats_shot'));
        $b = bk_stats_combo_badges($c, $badges);
        $lv = $b ? bk_stats_top($b) : null;
        $from = substr($c['rounds'][0]['date'], 0, 4); $to = substr($last['date'], 0, 4);   // bytes: ASCII dates
        $where = bk_stats_combo_where($c);
        // The bow's picture (lib/goals.php), when there is one for it.
        $bowPic = bk_goal_bow_icon($c['disc'], $c['bow'], 30);
        $out .= '<a class="bk-sd-combo" href="' . bk_e(bk_public_url('stats-detail.php?k=' . rawurlencode($c['key']))) . '">'
            . '<span class="bk-sd-main">' . ($bowPic !== '' ? '<span class="bk-sd-bow">' . $bowPic . '</span>' : '')
            . '<span class="bk-sd-txt"><b>' . bk_e($c['bowName']) . '</b>' . ($where !== '' ? ' <span class="w">' . bk_e($where) . '</span>' : '')
            . '<small>' . bk_e($nr(count($shot)) . ' · ' . ($from === $to ? $from : $from . ' – ' . $to)) . '</small></span></span>'
            . '<span class="bk-sd-num"><span class="v">' . ($best ? intval($best['score']) : '—') . '</span><span class="l">' . bk_e(bk_t('StatRecord')) . '</span></span>'
            . '<span class="bk-sd-num bk-sd-last"><span class="v">' . ($shot ? intval(end($shot)['score']) : '—') . '</span><span class="l">' . bk_e(bk_t('StatLast')) . '</span></span>'
            . '<span class="bk-sd-badge">' . ($lv ? bk_dist_visual($b['ctx'], $lv['id'], bk_t('DistLvl' . $lv['id']), $base, 40)
                : '<span class="bk-sd-none" title="' . bk_e(bk_t($b ? 'StatNoBadgeYet' : 'StatNoBadge')) . '">—</span>') . '</span>'
            . '<span class="bk-sd-go" aria-hidden="true">›</span></a>';
    }
    $out .= '</div></details>';
}

// World Archery awards (lib/wadist.php): one card per set where a round counted; otherwise a word
// when rounds would have read one but none was shot at a competition that counts.
$wad = bk_wad_awards($rounds);
$could = false;
foreach ($rounds as $r) if (bk_wad_ctx($r)) { $could = true; break; }
if ($wad || $could) {
    $out .= '<details class="bk-sd bk-wad"' . ($wad ? ' open' : '') . '><summary><span class="bk-sd-t"><b>' . bk_e(bk_t('WadTitle')) . '</b><span>'
        . bk_e(bk_t('WadSub')) . '</span></span>' . $caret . '</summary><div class="bk-wad-list">';
    if (!$wad) $out .= '<p class="bk-sx-msg">' . bk_e(bk_t('WadNone')) . '</p>';
    foreach ($wad as $w) {
        $out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_wad_set_name($w['disc'], $w['set'])) . ' <small>' . bk_e(bk_wad_text($w['ctx'])) . '</small></h2>'
            . bk_wad_card($w, $w['ctx'], $base, $w['age']) . '</div>';
    }
    $out .= '<p class="bk-hint">' . bk_e(bk_t('WadHint')) . '</p></div></details>';
}

// The last competitions, newest first, each opening its own statistics; its line in the history of
// its combination when only the score is known (a result imported from the federation record).
$out .= '<h2 class="bk-stat-h">' . bk_e(bk_t('StatRecent')) . '</h2><div class="bk-stat-list">';
foreach (array_slice(array_reverse($rounds), 0, 5) as $r) {
    $rk = $r['rank'];
    if (!bk_stats_shot($r)) $state = bk_e(bk_t('StatNoScore'));
    elseif (!$r['complete']) $state = bk_e(bk_t('StatIncomplete'));
    elseif ($rk > 0) $state = bk_t('StatRanked', $rk);
    // One of the rounds of a competition: the rank is that of their total.
    else $state = empty($r['part']) ? bk_e(bk_t('StatUnranked')) : '';
    $out .= '<a class="bk-stat-row" href="' . bk_e(bk_stats_comp_url($r) ?: bk_public_url('stats-detail.php?k=' . rawurlencode($r['combo'])) . '#' . bk_stats_row_id($r)) . '">'
        . '<span class="bk-stat-ic">' . bk_disc_icon(bk_stats_icon_key($r['disc']), 22) . '</span>'
        . '<div class="bk-stat-main"><div class="bk-stat-name">' . bk_e(bk_stats_round_name($r)) . '</div>'
        . '<div class="bk-stat-meta">' . bk_e(bk_date_range($r['date'], $r['dateTo'])) . ' · ' . bk_e(bk_t('DistDisc' . $r['disc']))
        . ($r['where'] !== '' ? ' · ' . bk_e($r['where']) : '') . '</div>'
        . '<span class="bk-stat-cat">' . bk_e(trim($r['bowName'] . ' / ' . $r['clsName'] . ($r['distText'] !== '' ? ' · ' . $r['dist'] . ' m' : ''), ' /')) . '</span></div>'
        . '<div class="bk-stat-res"><div class="bk-stat-score">' . (bk_stats_shot($r) ? intval($r['score']) : '—') . '</div>'
        . '<div class="bk-stat-rank">' . $state . '</div></div></a>';
}
echo $out . '</div><p class="bk-hint" style="margin-top:12px">' . bk_e(bk_t('StatHint')) . '</p>' . $endBox;
bk_foot();
