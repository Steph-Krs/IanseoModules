<?php
/**
 * Page of the display levels: the choice of a level, and for the open
 * competition its steps, with what is done and the pages of ianseo each needs.
 *
 * Reads only: the choice itself is stored by set.php, the steps ticked by step.php.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/steps.php';

$acl = actualACL();
$now = bgn_current();
$names = bgn_levels();
$open = CheckTourSession();

/** The three levels as links, or as plain cards for a user who may not choose. */
function bgn_choice($current, $may, $all) {
    $html = '<div class="bgn-levels">';
    foreach (bgn_levels() as $level => $name) {
        $on = $level === $current;
        $body = '<span class="bgn-name">' . bgn_t('Level_' . $name) . '</span>'
            . ($all ? '' : '<span>' . bgn_t('About_' . $name) . '</span>');
        $class = 'bgn-level' . ($on ? ' bgn-current' : '');
        if ($may) {
            $html .= '<a class="' . $class . '"' . ($on ? ' aria-current="true"' : '') . ' href="'
                . bgn_esc(bgn_url() . 'set.php?level=' . $level . ($all ? '&all=1' : '') . '&t=' . bgn_token()) . '">' . $body . '</a>';
        } elseif ($on) {
            $html .= '<div class="' . $class . '">' . $body . '</div>';
        }
    }
    return $html . '</div>';
}

/** A page of ianseo, as a link. */
function bgn_link($entry) {
    return '<a href="' . bgn_esc($entry['url']) . '"' . ($entry['target'] !== '' ? ' target="' . bgn_esc($entry['target']) . '"' : '')
        . '>' . bgn_esc($entry['label']) . '</a>';
}

/** The box of a step, at the top right of its block. */
function bgn_check($step, $may) {
    $check = $step['check'];
    if ($check === null || !$may && !$check['on']) return '';
    return '<form class="bgn-check" method="post" action="' . bgn_esc(bgn_url() . 'step.php') . '">'
        . '<input type="hidden" name="t" value="' . bgn_token() . '">'
        . '<input type="hidden" name="tour" value="' . (int)$_SESSION['TourId'] . '">'
        . '<input type="hidden" name="step" value="' . $step['key'] . '">'
        . '<label><input type="checkbox" name="on" value="1"' . ($check['on'] ? ' checked' : '')
        . ($check['auto'] || !$may ? ' disabled' : '') . '> ' . bgn_t($check['text']) . '</label>'
        . ($check['auto'] || !$may ? '' : '<noscript><button type="submit">' . bgn_t('SetSave') . '</button></noscript>') . '</form>';
}

$PAGE_TITLE = bgn_text('ModuleName');
$JS_SCRIPT = ['<link href="' . bgn_esc(bgn_url() . 'assets/page.css') . '" rel="stylesheet" type="text/css">',
    '<script src="' . bgn_esc(bgn_url() . 'assets/steps.js') . '" defer></script>'];
$GLOBALS['_bgn_collect'] = true;   // menu.php leaves the entries of the complete menu
include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';
$entries = $GLOBALS['_bgn_entries'] ?? [];

$html = '<div id="bgn"><h1>' . bgn_t('ModuleName') . '</h1>';

$may = bgn_may_choose($acl);
$html .= bgn_choice($now['level'], $may, false);
if (!$may) $scope = 'ScopeAdmin';
elseif (bgn_account() === '') $scope = bgn_has_accounts() ? 'DefaultText' : 'ScopeInstallation';
else $scope = $now['own'] ? 'ScopeAccount' : 'ScopeDefault';
$html .= '<p class="bgn-hint">' . bgn_t($scope) . ' ' . bgn_t('ScopeRights') . '</p>';

if (bgn_may_set_everyone($acl)) $html .= '<p><a href="' . bgn_esc(bgn_url() . 'settings.php') . '">' . bgn_t('MenuSettings') . '</a></p>';

if (bgn_account() !== '' && bgn_may_set_everyone($acl)) {
    $html .= '<h2>' . bgn_t('DefaultTitle') . '</h2><p class="bgn-hint">' . bgn_t('DefaultText') . '</p>'
        . bgn_choice($now['everyone'], true, true);
}

// Run archery has rounds of its own, which these steps do not describe.
if ($open && (int)($_SESSION['TourType'] ?? 0) !== 48 && $entries) {
    $html .= '<h2>' . bgn_t('StepsTitle') . '</h2><ol class="bgn-steps">';
    $mayCheck = bgn_may_check($acl);
    foreach (bgn_steps($entries, bgn_counts((int)$_SESSION['TourId']), bgn_checked()) as $step) {
        $html .= '<li class="bgn-step bgn-' . ($step['state'] ?: 'none') . '"><div class="bgn-head"><h3>' . bgn_t('Step_' . $step['key']);
        if ($step['state'] !== '') $html .= '<span class="bgn-state">' . bgn_t('State_' . $step['state']) . '</span>';
        $html .= '</h3>' . bgn_check($step, $mayCheck) . '</div>';
        if ($step['folded']) {
            $html .= '</li>';
            continue;
        }
        $html .= '<p>' . bgn_t('StepText_' . $step['key']) . '</p>';
        $facts = [];
        foreach ($step['facts'] as $fact) $facts[] = bgn_t($fact[0], $fact[1]);
        if ($facts) $html .= '<p class="bgn-facts">' . implode(' · ', $facts) . '</p>';
        $html .= '<ul>';
        foreach ($step['links'] as $entry) $html .= '<li>' . bgn_link($entry) . '</li>';
        $html .= '</ul></li>';
    }
    $html .= '</ol>';
} elseif (!$open) {
    $html .= '<p>' . bgn_t('NoCompetition') . '</p>';
}

$hidden = [];
foreach (array_diff_key($entries, $GLOBALS['_bgn_shown'] ?? []) as $entry) $hidden[$entry['menu']][] = bgn_link($entry);
if ($hidden) {
    $html .= '<details class="bgn-hidden"><summary>' . bgn_t('HiddenTitle') . '</summary><p class="bgn-hint">' . bgn_t('HiddenText') . '</p><dl>';
    foreach ($hidden as $menu => $links) $html .= '<dt>' . bgn_esc($menu) . '</dt><dd>' . implode(' · ', $links) . '</dd>';
    $html .= '</dl></details>';
}

echo $html . '</div>';
include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
