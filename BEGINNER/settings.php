<?php
/**
 * What novice and intermediate show: the administrator picks, page by page, the first level that
 * has it in its menu. Expert always is the whole menu of ianseo, and has no setting.
 *
 * Only the differences with lib/pages.php are stored, so the other pages keep following the module.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/pages.php';

if (!bgn_may_set_everyone(actualACL())) {
    header('Location: ' . bgn_url() . 'index.php');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $done = '';
    if (hash_equals(bgn_token(), (string)($_POST['t'] ?? ''))) {
        $done = '?saved=1';
        if (!empty($_POST['reset'])) {
            safe_w_sql("DELETE FROM BeginnerPages");
        } else {
            $defaults = bgn_page_levels();
            $changed = $restored = [];
            foreach ((array)($_POST['page'] ?? []) as $path => $level) {
                $path = (string)$path;
                $level = (int)$level;
                if (mb_strlen($path) > 190 || !preg_match('#^[\w./?=&%-]+$#', $path) || !isset(bgn_levels()[$level])) continue;
                if ($level === ($defaults[$path] ?? BGN_NOVICE)) $restored[] = StrSafe_DB($path);
                else $changed[] = '(' . StrSafe_DB($path) . ', ' . $level . ')';
            }
            // Pages that were not on the form (a module or a rule set not in this menu) keep their level.
            if ($restored) safe_w_sql("DELETE FROM BeginnerPages WHERE BgpPage IN (" . implode(', ', $restored) . ")");
            if ($changed) {
                safe_w_sql("INSERT INTO BeginnerPages (BgpPage, BgpLevel) VALUES " . implode(', ', $changed)
                    . " ON DUPLICATE KEY UPDATE BgpLevel = VALUES(BgpLevel)");
            }
        }
    }
    header('Location: ' . bgn_url() . 'settings.php' . $done);
    exit;
}

/** Text of the core from a "key|file" of lib/pages.php. */
function bgn_core_text($key) {
    $parts = explode('|', $key);
    return trim(html_entity_decode(strip_tags(get_text($parts[0], $parts[1] ?? 'Common')), ENT_QUOTES, 'UTF-8'));
}

/** One page: its name and the three levels. */
function bgn_setting($path, $label, $default, $custom) {
    $level = $custom[$path] ?? $default;
    $html = '<tr' . ($level !== $default ? ' class="bgn-changed"' : '') . '><th scope="row">' . bgn_esc($label);
    if ($level !== $default) $html .= ' <small>' . bgn_t('SetDefault', bgn_text('Level_' . bgn_levels()[$default])) . '</small>';
    $html .= '</th>';
    foreach (bgn_levels() as $value => $name) {
        $html .= '<td><input type="radio" name="page[' . bgn_esc($path) . ']" value="' . $value . '"'
            . ($value === $level ? ' checked' : '') . ' aria-label="' . bgn_esc($label . ' : ' . bgn_text('Level_' . $name)) . '"></td>';
    }
    return $html . '</tr>';
}

/** One menu, as a table folded until it is needed, open when something was changed in it. */
function bgn_setting_table($title, $rows, $changed) {
    $html = '<details class="bgn-menu"' . ($changed ? ' open' : '') . '><summary>' . bgn_esc($title)
        . ($changed ? '<span class="bgn-state">' . bgn_t('SetChanged', $changed) . '</span>' : '')
        . '</summary><table><thead><tr><td></td>';
    foreach (bgn_levels() as $name) $html .= '<th scope="col">' . bgn_t('Level_' . $name) . '</th>';
    return $html . '</tr></thead><tbody>' . $rows . '</tbody></table></details>';
}

$defaults = bgn_page_levels();
$custom = [];   // a stored level that has become the default of the module is no longer a change
foreach (bgn_custom_levels() as $path => $level) {
    if ($level !== ($defaults[$path] ?? BGN_NOVICE)) $custom[$path] = $level;
}

$PAGE_TITLE = bgn_text('SetTitle');
$JS_SCRIPT = ['<link href="' . bgn_esc(bgn_url() . 'assets/page.css') . '" rel="stylesheet" type="text/css">'];
$GLOBALS['_bgn_collect'] = true;   // menu.php leaves the entries of the complete menu
include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';

// Pages the module does not know: other modules, national rule sets, new pages of the core. Their
// names come from the menu, so only those of the present menu can be listed.
$others = [];
$names = [];
foreach ($GLOBALS['_bgn_entries'] ?? [] as $entry) {
    if (bgn_is_own($entry['page'][0])) continue;
    $path = bgn_page_key($entry['page']);
    if (isset($defaults[$path])) {
        $names[$path] = $entry['label'];
        continue;
    }
    $label = $others[$entry['menu']][$path] ?? '';
    $others[$entry['menu']][$path] = $label === '' ? $entry['label'] : $label . ' / ' . $entry['label'];
}

$html = '<div id="bgn"><h1>' . bgn_t('SetTitle') . '</h1>';
if (!empty($_GET['saved'])) $html .= '<p class="bgn-saved" role="status">' . bgn_t('SetSaved') . '</p>';
$html .= '<p>' . bgn_t('SetLead') . '</p><p class="bgn-hint">' . bgn_t('SetNotes') . '</p>'
    . '<form method="post" action=""><input type="hidden" name="t" value="' . bgn_token() . '">';

$listed = [];
foreach (bgn_core_menus() as $menu) {
    $rows = '';
    $changed = 0;
    foreach ($menu['pages'] as $path => $page) {
        $listed[$path] = true;
        // A page without a key of the core has its name in the menu only.
        $label = $page[1] !== '' ? bgn_core_text($page[1]) : ($names[$path] ?? $path);
        $rows .= bgn_setting($path, $label, $page[0], $custom);
        if (isset($custom[$path])) $changed++;
    }
    $title = $menu['menu'] ? implode(' › ', array_map('bgn_core_text', $menu['menu'])) : bgn_text('SetNational');
    $html .= bgn_setting_table($title, $rows, $changed);
}

$html .= '<h2>' . bgn_t('SetOthers') . '</h2><p class="bgn-hint">' . bgn_t(CheckTourSession() ? 'SetOthersText' : 'SetOthersOpen') . '</p>';
foreach ($others as $menu => $pages) {
    $rows = '';
    $changed = 0;
    foreach ($pages as $path => $label) {
        $listed[$path] = true;
        $rows .= bgn_setting($path, $label, BGN_NOVICE, $custom);
        if (isset($custom[$path])) $changed++;
    }
    $html .= bgn_setting_table($menu, $rows, $changed);
}

// Changed pages that are not in the present menu: shown by address rather than forgotten.
$rows = '';
$absent = array_diff_key($custom, $listed);
foreach ($absent as $path => $level) $rows .= bgn_setting($path, $path, BGN_NOVICE, $custom);
if ($rows !== '') $html .= bgn_setting_table(bgn_text('SetAbsent'), $rows, count($absent));

$html .= '<p class="bgn-actions"><button type="submit">' . bgn_t('SetSave') . '</button>';
if ($custom) $html .= ' <button type="submit" name="reset" value="1">' . bgn_t('SetReset') . '</button>';
$html .= '</p></form><p><a href="' . bgn_esc(bgn_url() . 'index.php') . '">' . bgn_t('BackToPage') . '</a></p></div>';

echo $html;
include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
