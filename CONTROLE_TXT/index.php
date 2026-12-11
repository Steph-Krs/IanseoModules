<?php
/**
 * Check of the FFTA results file of the open competition.
 *
 * Makes the file with the core's FFTA export, checks it, and lists what is wrong,
 * grouped by problem: where (line, archer), why, and the ianseo screen where the
 * organiser fixes it. Changes nothing.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

$PAGE_TITLE = ctx_text('PageTitle');
$JS_SCRIPT = ['<link rel="stylesheet" href="' . $CTX_ROOT . 'assets/style.css?v=' . ctx_version() . '">'];

if (!ctx_is_french()) {
    include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
    echo '<div id="ctx"><table class="Tabella"><tr><th class="Title">' . ctx_t('PageTitle') . '</th></tr>'
        . '<tr><td>' . ctx_t('NotFrench') . '</td></tr></table></div>';
    include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
    exit;
}

$levels = ctx_levels($CTX_TOUR);
$lev = ctx_requested_level($levels);
// Before any output: making the file releases and reopens the session.
$rep = ctx_run($CTX_TOUR, $lev);

include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

$out = '<div id="ctx">';

// Which file, and its verdict.
$out .= '<table class="Tabella"><tr><th class="Title" colspan="2">' . ctx_t('PageTitle') . '</th></tr>';
$out .= '<tr><th class="ctx-th">' . ctx_t('LevelLabel') . '</th><td><select onchange="location.href=\'?lev=\'+this.value">';
foreach ($levels as $l => $on) {
    if (!$on) continue;
    $out .= '<option value="' . $l . '"' . ($l === $lev ? ' selected' : '') . '>' . ctx_t('Level' . $l) . '</option>';
}
$out .= '</select></td></tr>';
$out .= '<tr><th class="ctx-th">' . ctx_t('FileName') . '</th><td>' . ctx_esc($rep['filename'] !== '' ? $rep['filename'] : '—') . '</td></tr>';
$out .= '<tr><th class="ctx-th">' . ctx_t('ArcherLines') . '</th><td>' . intval($rep['lines']) . '</td></tr>';
$c = $rep['counts'];
if ($c['error']) {
    $verdict = '<span class="ctx-verdict ctx-bad">' . ctx_t('VerdictErrors', $c['error']) . '</span>';
} elseif ($c['warning']) {
    $verdict = '<span class="ctx-verdict ctx-mid">' . ctx_t('VerdictWarnings', $c['warning']) . '</span>';
} else {
    $verdict = '<span class="ctx-verdict ctx-good">' . ctx_t('VerdictOk') . '</span>';
}
$out .= '<tr><th class="ctx-th">' . ctx_t('Verdict') . '</th><td>' . $verdict
    . ' <span class="ctx-counts">' . ctx_t('Counts', ['e' => $c['error'], 'w' => $c['warning'], 'i' => $c['info']]) . '</span></td></tr>';
$out .= '<tr><td colspan="2" class="ctx-note">' . ctx_t('ReadOnlyNote') . '</td></tr>';
$out .= '</table>';

// One block per problem, the most serious first; each folds under its title.
// Blocking problems start unfolded, the others folded.
$groups = [];
foreach ($rep['issues'] as $is) $groups[$is['code']][] = $is;

foreach ($groups as $code => $list) {
    $sev = $list[0]['severity'];
    $title = ctx_issue_texts($list[0])['title'];
    $screen = ctx_issue_screen($code);
    $out .= '<details class="ctx-issue ctx-' . $sev . '" id="ctx-' . $code . '"' . ($sev === 'error' ? ' open' : '') . '>';
    $out .= '<summary><span class="ctx-badge">' . ctx_t('Sev_' . $sev) . '</span> '
        . ctx_esc($title) . (count($list) > 1 ? ' <span class="ctx-n">(' . count($list) . ')</span>' : '') . '</summary>';
    $out .= '<table class="Tabella">';
    $fix = ctx_issue_texts(['code' => $code, 'params' => [], 'value' => '', 'line' => null, 'col' => null])['fix'];
    $out .= '<tr><td colspan="4" class="ctx-fix"><b>' . ctx_t('HowToFix') . '</b> ' . ctx_esc($fix);
    if ($screen) {
        $out .= ' <a href="' . ctx_esc($screen['url']) . '">' . ctx_t('OpenScreen', $screen['label']) . '</a>';
    }
    $out .= '</td></tr>';

    $rows = '';
    foreach ($list as $is) {
        $detail = ctx_issue_texts($is)['detail'];
        $who = $is['enid'] ? ($rep['archers'][$is['enid']] ?? null) : null;
        if (!$who && $detail === '' && !$is['line']) continue;
        $rows .= '<tr>'
            . '<td class="ctx-line">' . ($is['line'] ? ctx_t('LineN', $is['line']) : '') . '</td>'
            . '<td>' . ($who ? '<b>' . ctx_esc($who['name']) . '</b> ' . ctx_esc($who['licence'])
                . '<br><span class="ctx-sub">' . ctx_esc($who['club']) . '</span>' : '') . '</td>'
            . '<td>' . ($who ? ctx_t('SessionTarget', ['s' => $who['session'], 't' => $who['target']])
                . '<br><span class="ctx-sub">' . ctx_esc($who['cat']) . '</span>' : '') . '</td>'
            . '<td>' . ctx_esc($detail) . '</td>'
            . '</tr>';
    }
    if ($rows !== '') {
        $out .= '<tr><th>' . ctx_t('HeadLine') . '</th><th>' . ctx_t('HeadArcher') . '</th><th>'
            . ctx_t('HeadPlace') . '</th><th>' . ctx_t('HeadDetail') . '</th></tr>' . $rows;
    }
    $out .= '</table></details>';
}

$out .= '</div>';
echo $out;

include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
