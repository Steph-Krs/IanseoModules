<?php
/**
 * lib/survey-ui.php — results of a satisfaction survey, shown the same way on the organiser's page
 * (admin/survey.php) and on the administrator's one (../admin/feedback.php): average, spread of
 * the ratings, comments. Markup produced in PHP (no template alternation).
 */

/** Average 1-5 → "4.2" (decimal separator of the language) and a colour class. */
function bk_sv_avg($v)
{
    return $v === null ? '—' : number_format($v, 1, bk_number_seps()['dec'], '');
}
function bk_sv_tone($v)
{
    if ($v === null) return 'sv-none';
    return $v >= 4 ? 'sv-good' : ($v >= 3 ? 'sv-mid' : 'sv-low');
}

/** A key figure and what it is. $value: HTML. */
function bk_sv_kpi($value, $label)
{
    return '<div class="sv-kpi"><div class="sv-kv">' . $value . '</div><div class="sv-kl">' . bk_e($label) . '</div></div>';
}

/** The key of the colours, to go on with what the averages are compared to. */
function bk_sv_legend($bench = '')
{
    return '<p class="sv-legend">' . bk_e(bk_t('SvaLegend')) . ' '
        . '<span class="sv-sw sv-c1"></span>1 <span class="sv-sw sv-c2"></span>2 <span class="sv-sw sv-c3"></span>3 '
        . '<span class="sv-sw sv-c4"></span>4 <span class="sv-sw sv-c5"></span>5'
        . ($bench !== '' ? ' — ' . bk_e($bench) : '.')
        . '</p>';
}

/**
 * The ratings of a section, one line each. $items: 'items' of the section; $q: 'q' of
 * bk_survey_aggregate(); $bench: [col => average to compare with, or null], named $benchLabel.
 */
function bk_sv_ratings($items, $q, $bench, $benchLabel)
{
    $h = '<div class="sv-list">';
    foreach ($items as $it) {
        $r = $q[$it['col']];
        $h .= '<div class="sv-row"><div class="sv-lab">' . bk_e($it['label'])
            . (!empty($it['hint']) ? '<span>' . bk_e($it['hint']) . '</span>' : '')
            . (!empty($it['low']) ? '<span>' . bk_e(bk_t('SvaScale', $it['low'])) . '</span>' : '') . '</div>'
            . '<div class="sv-avg ' . bk_sv_tone($r['avg']) . '">' . bk_sv_avg($r['avg']) . '<small>/5</small></div>'
            . '<div class="sv-dist">';
        if ($r['n'] > 0) {
            $h .= '<div class="sv-bar">';
            for ($v = 1; $v <= 5; $v++) {
                $c = $r['dist'][$v];
                if ($c === 0) continue;
                $w = round(100 * $c / $r['n'], 1);
                $h .= '<span class="sv-c' . $v . '" style="width:' . $w . '%" title="' . $c . ' × ' . $v . '/5">'
                    . ($w >= 8 ? $c : '') . '</span>';
            }
            $h .= '</div>';
        }
        $b = $bench[$it['col']] ?? null;
        $h .= '<div class="sv-sub">' . bk_e(bk_t($r['n'] > 1 ? 'SvaNAnswers' : 'SvaNAnswer', intval($r['n'])))
            . ($b !== null ? ' · ' . bk_e($benchLabel) . ' <b>' . bk_sv_avg($b) . '</b>' : '') . '</div>'
            . '</div></div>';
    }
    return $h . '</div>';
}

/**
 * The questions with one answer among a few: each option with its share of the answers, in the order
 * of the form. $choices: 'choices' of bk_site_questions(); $counts: 'choices' of bk_site_results().
 */
function bk_sv_choices($choices, $counts)
{
    $h = '<div class="sv-list">';
    foreach ($choices as $ch) {
        $r = $counts[$ch['col']];
        $h .= '<div class="sv-row sv-ch"><div class="sv-lab">' . bk_e($ch['label'])
            . '<span>' . bk_e(bk_t($r['n'] > 1 ? 'SvaNAnswers' : 'SvaNAnswer', $r['n'])) . '</span></div><div class="sv-opts">';
        foreach ($ch['options'] as $k => $lab) {
            $pc = $r['n'] > 0 ? round(100 * $r['opt'][$k] / $r['n']) : 0;
            $h .= '<div class="sv-opt"><span>' . bk_e($lab) . '</span><span class="sv-track"><span style="width:' . $pc . '%"></span></span>'
                . '<b>' . $pc . ' %</b><small>' . $r['opt'][$k] . '</small></div>';
        }
        $h .= '</div></div>';
    }
    return $h . '</div>';
}

/** The free texts of a section. $lists: 'texts' of bk_survey_aggregate(). */
function bk_sv_comments($texts, $lists)
{
    $h = '';
    foreach ($texts as $tx) {
        $list = $lists[$tx['col']];
        if (!$list) continue;
        $h .= '<h3>' . bk_e($tx['label']) . ' <span class="sv-count">(' . count($list) . ')</span></h3><div class="sv-texts">';
        foreach ($list as $t) $h .= '<blockquote>' . nl2br(bk_e($t)) . '</blockquote>';
        $h .= '</div>';
    }
    return $h;
}

/** Style of the page, under #bksv. */
function bk_sv_style()
{
    return <<<'CSS'
<style>
#bksv { padding:0 0 30px; color:#20263d; }
#bksv h2 { font-size:14px; color:#0254a8; margin:14px 0 6px; }
#bksv h3 { font-size:13px; color:#01367c; margin:10px 0 4px; }
#bksv .sv-status { font-size:13px; background:#eef4fb; border:1px solid #cddff2; border-radius:6px; padding:6px 10px; margin:0 0 10px; }
#bksv .sv-cards { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 8px; }
#bksv .sv-kpi { flex:1 1 150px; background:#fff; border:1px solid #d2d4d6; border-top:3px solid #0254a8; border-radius:8px; padding:6px 10px;
  box-shadow:0 1px 3px rgba(0,0,0,.08); }
#bksv .sv-kv { font-size:20px; font-weight:700; color:#01367c; line-height:1.1; }
#bksv .sv-kl { font-size:13px; color:#33506f; }
#bksv .sv-empty, #bksv .sv-note { font-size:13px; color:#7d8183; font-style:italic; }
#bksv .sv-legend { font-size:12px; color:#4c4e50; margin:6px 0 0; }
#bksv .sv-sw { display:inline-block; width:11px; height:11px; border-radius:2px; vertical-align:-1px; margin:0 2px 0 6px; }
#bksv .sv-list { display:flex; flex-direction:column; gap:5px; }
#bksv .sv-row { display:grid; grid-template-columns:minmax(180px, 2fr) 78px minmax(200px, 3fr); gap:12px; align-items:center;
  background:#fff; border:1px solid #e1e7ee; border-radius:8px; padding:5px 10px; }
#bksv .sv-lab { font-size:13.5px; font-weight:600; color:#1f3b5a; }
#bksv .sv-lab span { display:block; font-weight:400; font-size:11.5px; color:#7d8183; margin-top:2px; }
#bksv .sv-avg { font-size:19px; font-weight:700; text-align:center; }
#bksv .sv-avg small { font-size:12px; font-weight:400; color:#7d8183; margin-left:2px; }
#bksv .sv-good { color:#1c7a3a; } #bksv .sv-mid { color:#a86b00; } #bksv .sv-low { color:#b3261e; } #bksv .sv-none { color:#aab4bf; }
#bksv .sv-bar { display:flex; height:20px; border-radius:5px; overflow:hidden; background:#eef2f6; }
#bksv .sv-bar span { display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; color:#fff; }
#bksv .sv-c1 { background:#c8453b; } #bksv .sv-c2 { background:#e3843a; } #bksv .sv-c3 { background:#d8b43a; }
#bksv .sv-c4 { background:#7fb65a; } #bksv .sv-c5 { background:#2f9a57; }
#bksv .sv-sub { font-size:11.5px; color:#7d8183; margin-top:4px; }
#bksv .sv-count { font-weight:400; color:#7d8183; font-size:12px; }
#bksv .sv-texts blockquote { margin:0 0 8px; padding:8px 12px; background:#f7f9fb; border-left:4px solid #9dbbe0;
  border-radius:0 6px 6px 0; font-size:13px; color:#2b3a4a; }
#bksv .sv-kv small { font-size:12px; font-weight:400; color:#7d8183; }
#bksv .sv-seasons { font-size:13px; margin:0 0 8px; }
#bksv .sv-seasons a { display:inline-block; padding:2px 10px; margin:0 2px; border:1px solid #c9d4df; border-radius:14px; color:#33506f; text-decoration:none; }
#bksv .sv-seasons a.on { background:#0254a8; border-color:#0254a8; color:#fff; }
#bksv .sv-seasons label { margin-left:10px; }
#bksv .sv-seasons select { font-size:13px; padding:1px 4px; }
#bksv .sv-row.sv-ch { grid-template-columns:minmax(180px, 2fr) minmax(280px, 3.6fr); }
#bksv .sv-opts { display:flex; flex-direction:column; gap:3px; }
#bksv .sv-opt { display:grid; grid-template-columns:minmax(120px, 190px) 1fr 48px 34px; gap:8px; align-items:center; font-size:12.5px; color:#33506f; }
#bksv .sv-opt b, #bksv .sv-opt small { text-align:right; }
#bksv .sv-opt small { color:#7d8183; }
#bksv .sv-track { height:12px; border-radius:6px; overflow:hidden; background:#eef2f6; }
#bksv .sv-track span { display:block; height:100%; background:#0254a8; }
@media (max-width:700px) { #bksv .sv-row { grid-template-columns:1fr 70px; } #bksv .sv-dist { grid-column:1 / -1; } }
</style>

CSS;
}
