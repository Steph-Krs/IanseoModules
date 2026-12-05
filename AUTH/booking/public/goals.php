<?php
/**
 * booking/public/goals.php — the competitor's season goals (lib/goals.php), part of "Mon suivi".
 *
 * The goals of the current season (and of the next one, set ahead) with where the archer stands,
 * then the form: one goal per season and category. The category is chosen in four lists —
 * discipline, bow, distance, face — offering what the French set gives to the archer's age class
 * in the season chosen (a goal already set stays offered whatever the age). Choosing a category and
 * a season shows the goal already set there; clicking a goal opens it in the form (?k = category,
 * ?s = season, for links from the other pages). Past seasons below, read only.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/goals.php';

$archer = bk_require_archer();
$lic = $archer->BaLicence;
$readonly = function_exists('bk_impersonating') && bk_impersonating();
$rounds = bk_stats_rounds($lic);
$combos = bk_goal_history(bk_stats_combos($rounds));
$now = bk_goal_season_now();
$ages = array($now => bk_goal_age($lic, $now), $now + 1 => bk_goal_age($lic, $now + 1));
$goals = bk_goal_list($lic);
$keep = array();
foreach ($goals as $g) $keep[$g->BgCombo] = $combos[$g->BgCombo] ?? null;
$options = bk_goal_options(array_values($ages), $keep);
$err = '';

if (!$readonly && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $act = (string) ($_POST['action'] ?? '');
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif ($act === 'save') {
        list($d, $e) = bk_goal_read_form($_POST, $options, $combos);
        if ($e !== '') {
            $err = bk_t($e);
        } else {
            bk_goal_save($lic, $d);
            bk_redirect('goals.php?saved=1');
        }
    } elseif ($act === 'delete') {
        bk_goal_delete($lic, intval($_POST['goal'] ?? 0));
        bk_redirect('goals.php');
    }
}

$bySeason = array(); $byKey = array();
foreach ($goals as $g) {
    $bySeason[intval($g->BgSeason)][] = $g;
    $byKey[$g->BgCombo . '|' . intval($g->BgSeason)] = array('id' => intval($g->BgId), 'level' => $g->BgLevel, 'levelDone' => intval($g->BgLevelDone),
        'comps' => intval($g->BgComps) ?: '', 'score' => intval($g->BgScore) ?: '',
        'bsl_h' => intval($g->BgScore) ? intdiv(intval($g->BgScore), 1000) : '', 'bsl_p' => intval($g->BgScore) ? intval($g->BgScore) % 1000 : '',
        'mean' => (float) $g->BgMean > 0 ? bk_goal_dec((float) $g->BgMean) : '', 'arrow' => (float) $g->BgArrow > 0 ? bk_goal_dec((float) $g->BgArrow) : '',
        'win' => intval($g->BgWinPct) ?: '');
}

bk_head(bk_t('GoalTitle'));
$out = '<link rel="stylesheet" href="' . bk_e(bk_public_url('assets/stats.css')) . '?v=' . bk_e(bk_version()) . '">'
    . '<a class="bk-sx-back" href="' . bk_e(bk_public_url('stats.php')) . '">← ' . bk_e(bk_t('NavStatsTitle')) . '</a>'
    . '<div class="bk-sx-head"><h1>' . bk_e(bk_t('GoalTitle')) . '</h1></div>'
    . '<p class="bk-goal-intro">' . bk_e(bk_t('GoalIntro')) . '</p>'
    . ($err !== '' ? bk_msg('err', $err) : '') . (!empty($_GET['saved']) ? bk_msg('ok', bk_t('GoalSaved')) : '');

// The current season and the next one: open to changes.
foreach (array($now + 1, $now) as $s) {
    if ($s !== $now && empty($bySeason[$s])) continue;
    $out .= '<h2 class="bk-stat-h">' . bk_e(bk_t('GoalSeason', bk_goal_season_label($s))) . '</h2>';
    if (empty($bySeason[$s])) {
        $out .= '<p class="bk-sx-msg">' . bk_e(bk_t('GoalNone')) . '</p>';
        continue;
    }
    $out .= '<div class="bk-goal-list bk-goal-cols">';
    foreach ($bySeason[$s] as $g) $out .= bk_goal_row_html($g, $combos, $readonly ? 'none' : 'form');
    $out .= '</div>';
}

if (!$options) {
    $out .= '<p class="bk-empty">' . bk_e(bk_t('GoalNoCombo')) . '</p>';
} elseif (!$readonly) {
    $season = intval($_POST['season'] ?? ($_GET['s'] ?? $now));
    if ($season !== $now && $season !== $now + 1) $season = $now;
    // The category shown first: the goal asked for (?k, or what a refused save sent). Otherwise the
    // form adds a goal: the latest category the archer shot, then the set's, that has no goal yet in
    // the season and is open to their age class then.
    $want = (string) ($_GET['k'] ?? '');
    if ($err !== '' && isset($_POST['disc'])) {
        $want = $_POST['disc'] . '|' . ($_POST['bow'] ?? '') . '|' . intval($_POST['dist'] ?? 0) . '|' . ($_POST['face'] ?? '');
    }
    if (!bk_goal_offered($want, $options)) {
        $free = function ($key) use ($options, $ages, $season, $byKey) {
            if (isset($byKey[$key . '|' . $season])) return false;
            $p = bk_goal_key_parts($key);
            foreach ($options[$p['disc']][$p['bow']]['ages'] ?? array() as $age => $list) {
                if ($ages[$season] !== '' && $age !== $ages[$season]) continue;
                foreach ($list as $e) if ($e['dist'] === $p['dist'] && $e['face'] === $p['face']) return true;
            }
            return false;
        };
        $cands = array();
        foreach (array_reverse($rounds) as $r) $cands[] = $r['combo'];
        foreach (bk_goal_discs() as $d) {
            foreach ($options[$d] ?? array() as $bow => $x) foreach ($x['ages'] as $list) foreach ($list as $e) $cands[] = $d . '|' . $bow . '|' . $e['dist'] . '|' . $e['face'];
        }
        $want = '';
        foreach ($cands as $k) if ($free($k)) { $want = $k; break; }
    }
    // Hints per category shot before: record, mean of the best rounds of the last season with any.
    $hist = array();
    foreach ($combos as $k => $c) {
        if (!bk_goal_offered($k, $options)) continue;
        $best = bk_stats_best($c['rounds']);
        $hist[$k] = array('max' => bk_goal_max($k, $c), 'rec' => $best ? intval($best['score']) : 0, 'mean' => '', 'season' => '');
        for ($s = $now; $s >= $now - 3; $s--) {
            $st = bk_goal_standing($k, $c, $s);
            if ($st['n']) { $hist[$k]['mean'] = bk_goal_dec(round($st['mean'], 2)); $hist[$k]['season'] = bk_goal_season_label($s); break; }
        }
    }
    $discs = array();
    foreach (bk_goal_discs() as $d) if (isset($options[$d])) $discs[$d] = array('name' => bk_t('DistDisc' . $d), 'max' => bk_goal_max($d . '||0|'),
        'arrow' => bk_goal_duel_arrow_max($d), 'bsl' => bk_goal_is_bsl($d), 'peg' => in_array($d, array('field', '3d', 'nature'), true));
    $sOpts = '';
    foreach (array($now, $now + 1) as $s) {
        $sOpts .= '<option value="' . $s . '"' . ($s === $season ? ' selected' : '') . '>' . bk_e(bk_goal_season_label($s)
            . ($ages[$s] !== '' ? ' (' . $ages[$s] . ')' : '')) . '</option>';
    }
    $lOpts = '<option value="">' . bk_e(bk_t('GoalLevelNone')) . '</option>';
    foreach (bk_goal_levels() as $lv) $lOpts .= '<option value="' . $lv . '">' . bk_e(bk_t('GoalLvl' . $lv)) . '</option>';
    $field = function ($id, $label, $input, $cls = '') {
        return '<div class="' . $cls . '" id="g-w-' . $id . '"><label for="g-' . $id . '">' . bk_e($label) . '</label>' . $input . '</div>';
    };
    $num = function ($id, $attrs) { return '<input type="number" id="g-' . $id . '" name="' . $id . '" ' . $attrs . '>'; };
    $dec = function ($id) { return '<input type="text" id="g-' . $id . '" name="' . $id . '" inputmode="decimal" autocomplete="off" data-dec>'; };

    $out .= '<div class="bk-sx-card bk-goal-new" id="bk-goal-form"><h2 id="g-title">' . bk_e(bk_t('GoalNew')) . '</h2>'
        . '<form method="post" class="bk-goal-form">' . bk_csrf_field() . '<input type="hidden" name="action" value="save">'
        . '<p class="bk-hint bk-goal-any">' . bk_e(bk_t('GoalAnyHint')) . '</p>'
        . '<h3>' . bk_e(bk_t('GoalCategory')) . '</h3><div class="bk-goal-grid5">'
        . $field('season', bk_t('GoalSeasonField'), '<select id="g-season" name="season">' . $sOpts . '</select>')
        . $field('disc', bk_t('GoalDisc'), '<select id="g-disc" name="disc"></select>')
        . $field('bow', bk_t('GoalBow'), '<select id="g-bow" name="bow"></select>')
        . $field('dist', bk_t('GoalDist'), '<select id="g-dist" name="dist"></select>')
        . $field('face', bk_t('GoalFace'), '<select id="g-face" name="face"></select>')
        . '</div><p class="bk-hint" id="g-agehint"></p>'
        . '<h3>' . bk_e(bk_t('GoalCompsTitle')) . '</h3><div class="bk-goal-grid4">'
        . $field('level', bk_t('GoalCLevel'), '<select id="g-level" name="level">' . $lOpts . '</select>'
            . '<label class="bk-goal-tick" id="g-tick"><input type="checkbox" id="g-level_done" name="level_done" value="1"> ' . bk_e(bk_t('GoalLevelDone')) . '</label>')
        . $field('comps', bk_t('GoalCComps'), $num('comps', 'min="0" max="100" inputmode="numeric"') . '<small class="bk-goal-fhint">' . bk_e(bk_t('GoalCompsHint')) . '</small>')
        . $field('score', bk_t('GoalCScore'), $num('score', 'min="0" inputmode="numeric"'))
        . $field('bsl', bk_t('GoalCScore'), '<span class="bk-goal-bsl"><input type="number" id="g-bsl_h" name="bsl_h" min="0" max="999" inputmode="numeric" aria-label="'
            . bk_e(bk_t('GoalBslHonours')) . '"><span>' . bk_e(bk_t('GoalBslHonours')) . '</span><input type="number" id="g-bsl_p" name="bsl_p" min="0" max="999" inputmode="numeric" aria-label="'
            . bk_e(bk_t('GoalBslPoints')) . '"><span>' . bk_e(bk_t('GoalBslPoints')) . '</span></span>')
        . $field('mean', bk_t('GoalCMean', BK_GOAL_BEST_N), $dec('mean'))
        . '</div><p class="bk-hint" id="g-sugg"></p>'
        . '<div id="g-duels"><h3>' . bk_e(bk_t('GoalDuelsTitle')) . '</h3><div class="bk-goal-grid4">'
        . $field('arrow', bk_t('GoalCArrow'), $dec('arrow'))
        . $field('win', bk_t('GoalCWinPct'), $num('win', 'min="0" max="100" inputmode="numeric"'))
        . '</div><p class="bk-hint">' . bk_e(bk_t('GoalDuelsHint')) . '</p></div>'
        . '<div class="bk-goal-acts"><button class="bk-btn bk-btn-go" id="g-save">' . bk_e(bk_t('GoalSave')) . '</button></div></form>'
        . '<form method="post" id="g-del" hidden onsubmit="return confirm(' . bk_e(json_encode(bk_t('GoalDeleteConfirm'))) . ')">'
        . bk_csrf_field() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="goal" id="g-del-id" value="">'
        . '<button class="bk-btn bk-btn-sm bk-btn-danger">' . bk_e(bk_t('GoalDelete')) . '</button></form></div>';

    $cfg = array('opts' => $options, 'discs' => $discs, 'ages' => $ages, 'goals' => (object) $byKey, 'hist' => (object) $hist,
        'want' => $want, 'keep' => $err !== '' ? array_intersect_key($_POST, array_flip(array('level', 'comps', 'score', 'bsl_h', 'bsl_p', 'mean', 'arrow', 'win'))) : null,
        'dec' => bk_number_seps()['dec'],
        'tx' => bk_ts(array('GoalSuggMax', 'GoalSuggRec', 'GoalSuggMean', 'GoalSuggArrow', 'GoalNew', 'GoalEditTitle', 'GoalSave', 'GoalUpdate',
                            'GoalAgeHint', 'GoalAgeUnknown', 'GoalDistNone', 'GoalFaceNone')));
    $out .= '<script>' . 'window.BK_GOAL = ' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>'
        . '<script src="' . bk_e(bk_public_url('assets/goals.js')) . '?v=' . bk_e(bk_version()) . '"></script>';
}

// Past seasons, read only: what was aimed at and where the season ended.
$past = array_filter(array_keys($bySeason), function ($s) use ($now) { return $s < $now; });
if ($past) {
    $out .= '<details class="bk-sd bk-goal-past"><summary><span class="bk-sd-t"><b>' . bk_e(bk_t('GoalPast')) . '</b></span></summary><div class="bk-goal-pastl">';
    foreach ($past as $s) {
        $out .= '<h3>' . bk_e(bk_t('GoalSeason', bk_goal_season_label($s))) . '</h3><div class="bk-goal-list bk-goal-cols">';
        foreach ($bySeason[$s] as $g) $out .= bk_goal_row_html($g, $combos, 'none');
        $out .= '</div>';
    }
    $out .= '</div></details>';
}

echo $out . '<p class="bk-hint" style="margin-top:12px">' . bk_e(bk_t('GoalDisclaimer', BK_GOAL_BEST_N)) . '</p>';
bk_foot();
