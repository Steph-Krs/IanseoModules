<?php
/**
 * Menu entries of the FFTA import module.
 *
 * get_which_menu() includes this file on EVERY ianseo page: an error here takes the whole
 * installation down. It reads no table of its own, writes nothing, and only adds entries.
 *
 * The import creates competitions: shown to whoever may create one, organisers included.
 */

// Switched off for the whole installation (AUTH module): no entry, no work.
if (in_array(basename(__DIR__), $GLOBALS['_custom_off'] ?? [], true)) return;

// Guarded: an update that brought this menu but not yet its libraries must not stop ianseo.
if (is_file(__DIR__ . '/lib/lang.php')) require_once __DIR__ . '/lib/lang.php';

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_ifa_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_ifa_h = is_file($_ifa_f) ? json_decode((string)@file_get_contents($_ifa_f), true) : null;
    $_ifa_age = is_array($_ifa_h) ? time() - (int)($_ifa_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_ifa_age > -86400 && $_ifa_age < 604800 && is_array($_ifa_h['ids'] ?? null) ? $_ifa_h['ids'] : [];
    unset($_ifa_f, $_ifa_h, $_ifa_age);
}

if (function_exists('ifa_text')) {
    $_ifa_url = $CFG->ROOT_DIR . 'Modules/Custom/IMPORT_FFTA/';
    // Same rule as lib/rights.php, on the rights already read for this menu.
    $_ifa_ok = empty($CFG->USERAUTH) || empty($_SESSION['AUTH_ENABLE']) ? subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
        : !empty($_SESSION['AUTH_ROOT']) || possibleFeature(AclRoot, AclReadWrite);
    if ($_ifa_ok) {
        if (!isset($ret['MODS']['IMPORT_FFTA'])) $ret['MODS']['IMPORT_FFTA'][] = ifa_text('MenuTitle');
        $ret['MODS']['IMPORT_FFTA'][] = ifa_text('MenuImport') . '|' . $_ifa_url . 'index.php';
        if (subFeatureAcl($acl, AclRoot, '') >= AclReadWrite && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))
                && !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true) && is_file(dirname(__DIR__) . '/_shared/update-ui.php')) {
            $ret['MODS']['IMPORT_FFTA'][] = ifa_text('MenuUpdate') . '|' . $_ifa_url . 'admin/update.php';
        }
    }
    unset($_ifa_url, $_ifa_ok);
}
