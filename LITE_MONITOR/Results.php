<?php
/**
 * Results screen of ISK Pro / Live (Api/ISK-NG/Results.php), for ISK Lite: one controller row per session as the core lists them, then one table
 * of blocks per session shown, with the arrows, the correction and the locks of
 * a target in its detail window.
 *
 * The page lays out the frame the core's page does; assets/monitor.js builds the
 * rows and the blocks from the JSON of action.php and refreshes them.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';
checkFullACL(AclISKServer, 'iskUser', AclReadWrite);

$ver = rawurlencode(lmo_version());
$cfg = [
    'mode'   => 'results',
    'action' => $LMO_ROOT . 'action.php',
    'score'  => $CFG->ROOT_DIR . 'Qualification/UpdateArrow.php',
    'lock'   => $CFG->ROOT_DIR . 'Api/ISK-NG/Sessions-Toggle.php',
    'locale' => lmo_lang_code(),
    'L'      => lmo_lang_all(),
    'core'   => lmo_core_texts(),
];

$PAGE_TITLE = get_text('ISK-Results');
$IncludeJquery = true;
$IncludeFA = true;
$JS_SCRIPT = [
    '<link rel="stylesheet" href="' . $CFG->ROOT_DIR . 'Api/ISK-NG/isk.css">',
    '<link rel="stylesheet" href="' . $LMO_ROOT . 'assets/monitor.css?v=' . $ver . '">',
    '<script>window.LMO = ' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>',
    '<script src="' . $LMO_ROOT . 'assets/monitor.js?v=' . $ver . '"></script>',
];

include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

// Same frame and words as the core's page. Its import columns are left out: in
// Lite the arrows are imported as they arrive. The lock column is the module's.
$html = '<div id="lmo" class="lmo-desk">'
    . '<table class="Tabella mb-3">'
    . '<tr><th class="Title" colspan="3">' . get_text('ISK-Configuration') . '</th></tr>'
    . '<tr><td class="w-30"><a target="_blank" href="' . $LMO_ROOT . 'FieldMonitor.php">' . get_text('FieldMonitor', 'Api') . '</a></td>'
    . '<td><details class="lmo-settings"><summary>' . lmo_t('Settings') . '</summary><div>'
    . '<label>' . lmo_t('Refresh') . ' <input type="number" id="lmo-refresh" min="5" max="120"> ' . lmo_t('Seconds') . '</label>'
    . '<label>' . lmo_t('SilentAfter') . ' <input type="number" id="lmo-silent" min="1" max="120"> ' . lmo_t('Minutes') . '</label>'
    . '<label>' . lmo_t('BatteryLow') . ' <input type="number" id="lmo-battery" min="5" max="90"> %</label>'
    . '<label><input type="checkbox" id="lmo-sound"> ' . lmo_t('Sound') . '</label>'
    . '</div></details></td>'
    . '<td class="w-20 Right"><span id="lmo-updated"></span></td></tr>'
    . '</table>'
    . '<table class="Tabella">'
    . '<thead><tr><th colspan="7">' . get_text('Controller', 'Api') . '</th></tr><tr>'
    . '<th class="w-5">' . get_text('API-Group', 'Api') . '</th>'
    . '<th class="w-35">' . get_text('Session') . '</th>'
    . '<th class="w-5">' . get_text('Distance', 'Tournament') . '</th>'
    . '<th class="w-5">' . get_text('Volee', 'HTT') . '</th>'
    . '<th class="w-5">' . get_text('ScoringCount', 'Api') . '</th>'
    . '<th class="w-5">' . get_text('ViewSize', 'Api') . '</th>'
    . '<th class="w-10">' . lmo_t('ColLock') . '</th>'
    . '</tr></thead><tbody id="lmo-groups"></tbody></table>'
    . '<div class="lmo-options"><label><input type="checkbox" id="lmo-hide"> ' . lmo_t('HideDone') . '</label>'
    . ' <span class="lmo-hint">' . lmo_t('ClickHint') . '</span></div>'
    . '<div id="lmo-containers"></div>'
    . '<div class="footer mt-5" style="display:flex; flex-wrap: wrap">';
// Legend of the core's page, without the colours of its temporary table (ISK Pro).
foreach (['Let-1', 'Let-2', 'Let-O', 'Let-G', 'Let-F'] as $l) {
    $html .= '<div class="d-inline-block m-2 mx-5"><span class="' . $l . ' mr-2" style="padding:0 1em;">&nbsp;&nbsp;</span>'
        . get_text('Desc-' . $l, 'Api') . '</div>';
}
$html .= '</div>'
    . '<h3 class="lmo-h3">' . lmo_t('Devices') . '</h3>'
    . '<div id="lmo-devices"></div>'
    . '<p class="lmo-note">' . lmo_t('ReadOnlyNote') . '</p>'
    . '</div>';
echo $html;

include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
