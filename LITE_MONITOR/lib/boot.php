<?php
/**
 * Common start of every page and JSON endpoint of the module.
 *
 * The caller defines HTDOCS, then includes this file: competition session,
 * access check, tables, translations.
 */
if (!defined('HTDOCS')) die('HTDOCS undefined');

require_once(HTDOCS . '/config.php');

CheckTourSession(true);
// ISK Lite only, the way the core's own Results.php and FieldMonitor.php are
// ISK Pro / Live only: same check, same answer. With Pro or Live, the arrows
// wait in IskData before their import and the core has its own screens; the
// corrections, scorecard locks, session locks and Lite QR codes of this module
// would there contradict them.
if (!defined('ISK_NG_LITE_CODE')) require_once(HTDOCS . '/Api/ISK-NG/config_defines.php');
if (intval($_SESSION['UseApi'] ?? 0) !== ISK_NG_LITE_CODE) {
    if (defined('LMO_JSON')) JsonOut(['error' => 1, 'msg' => 'ISK Lite only']);
    CD_redirect($CFG->ROOT_DIR);
}
// The right of the core's field monitor; Results.php asks for more, as the core's.
checkFullACL(AclISKServer, 'iskUser', AclReadOnly);

require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/data.php';

lmo_schema();

$LMO_TOUR = intval($_SESSION['TourId']);
$LMO_ROOT = $CFG->ROOT_DIR . 'Modules/Custom/LITE_MONITOR/';

/**
 * Version of the module, appended to asset URLs so that a browser never runs
 * the script of a previous version after an update.
 *
 * @return string
 */
function lmo_version() {
    static $v = null;
    if ($v === null) {
        $j = json_decode((string)@file_get_contents(dirname(__DIR__) . '/version.json'), true);
        $v = (is_array($j) && !empty($j['version'])) ? (string)$j['version'] : '0';
    }
    return $v;
}

/**
 * Words of the core read by the script, so that its buttons and dialogs say
 * what the core's own screens say.
 *
 * @return array
 */
function lmo_core_texts() {
    return [
        'cancel'  => get_text('CmdCancel'),
        'confirm' => get_text('Confirm', 'Tournament'),
        'close'   => get_text('Close'),
        'barcode' => get_text('MenuLM_GetScoreBarcode'),
    ];
}
