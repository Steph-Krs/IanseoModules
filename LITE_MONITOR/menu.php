<?php
/**
 * Menu entries of the field monitor.
 *
 * get_which_menu() includes this file on EVERY ianseo page: an error here takes
 * the whole installation down. So it reads no table at all, writes nothing, and
 * only adds entries. The module tables are created by lib/boot.php, the first
 * time one of its pages opens.
 *
 * The two screens exist for ISK Lite only, in its ISK menu, above the core's
 * "QR codes" entry and separated from it by a line: that menu is built by the
 * core before the menus of the modules. ISK Pro and Live have the core's own
 * screens under the same names, and without ISK there is no ISK menu at all:
 * nothing is added then. The Modules menu keeps the module's name and its
 * update page.
 */

// Switched off on this server (AUTH, Active modules): no entry.
if (in_array(basename(__DIR__), $GLOBALS['_custom_off'] ?? [], true)) return;

// Guarded: an update that brought this menu but not yet its library must not stop ianseo.
if (is_file(__DIR__ . '/lib/lang.php')) require_once __DIR__ . '/lib/lang.php';

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_lmo_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_lmo_h = is_file($_lmo_f) ? json_decode((string)@file_get_contents($_lmo_f), true) : null;
    $_lmo_age = is_array($_lmo_h) ? time() - (int)($_lmo_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_lmo_age > -86400 && $_lmo_age < 604800 && is_array($_lmo_h['ids'] ?? null) ? $_lmo_h['ids'] : [];
    unset($_lmo_f, $_lmo_h, $_lmo_age);
}
$_lmo_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

if (!empty($on) && function_exists('lmo_text') && intval($_SESSION['TourId'] ?? 0) > 0) {
    // Same names, same rights as the core's entries of ISK Pro / Live.
    $lmo_entries = [];
    if (subFeatureAcl($acl, AclISKServer, 'iskUser') == AclReadWrite) {
        $lmo_entries[] = get_text('ISK-Results') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/LITE_MONITOR/Results.php';
    }
    if (subFeatureAcl($acl, AclISKServer, 'iskUser') >= AclReadOnly) {
        $lmo_entries[] = get_text('FieldMonitor', 'Api') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/LITE_MONITOR/FieldMonitor.php|||_blank';
    }
    if ($lmo_entries) {
        if (intval($_SESSION['UseApi'] ?? 0) === (defined('ISK_NG_LITE_CODE') ? ISK_NG_LITE_CODE : 11) && !empty($ret['API'])) {
            $lmo_at = count($ret['API']);
            foreach ($ret['API'] as $lmo_i => $lmo_item) {
                if (is_string($lmo_item) && strpos($lmo_item, 'Api/ISK-NG/QRcodes.php') !== false) {
                    $lmo_at = $lmo_i;
                    break;
                }
            }
            $lmo_entries[] = MENU_DIVIDER;
            // Appended (no QR codes entry for this user): the line goes before them.
            if ($lmo_at === count($ret['API'])) {
                array_pop($lmo_entries);
                if (end($ret['API']) !== MENU_DIVIDER && count($ret['API']) > 1) array_unshift($lmo_entries, MENU_DIVIDER);
            }
            array_splice($ret['API'], $lmo_at, 0, $lmo_entries);
        }
    }
    unset($lmo_entries, $lmo_at, $lmo_i, $lmo_item);
    // Server administrator only. With an account module, authCheckACL grants
    // AclRoot to every signed-in organiser outside a competition, hence the
    // additional AUTH_ROOT test; without one, the classic ianseo rule.
    if ($_lmo_upd && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
        && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
        if (!isset($ret['MODS']['LITE_MONITOR'])) $ret['MODS']['LITE_MONITOR'][] = lmo_text('MenuTitle');
        $ret['MODS']['LITE_MONITOR'][] = lmo_text('MenuUpdate') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/LITE_MONITOR/admin/update.php';
    }
}
unset($_lmo_upd);
