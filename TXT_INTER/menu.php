<?php
/**
 * Menu entries of the international TXT module.
 *
 * get_which_menu() includes this file on EVERY ianseo page: an error here takes
 * the whole installation down. It reads no table, writes nothing, and only adds
 * entries.
 *
 * The module creates competitions and reads the licence file of the whole
 * federation: administrator only, with or without a competition open. With an
 * account module, authCheckACL grants AclRoot to every signed-in organiser
 * outside a competition, hence the additional AUTH_ROOT test.
 */

// Guarded: an update that brought this menu but not yet its library must not stop ianseo.
if (is_file(__DIR__ . '/lib/lang.php')) require_once __DIR__ . '/lib/lang.php';

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_txi_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_txi_h = is_file($_txi_f) ? json_decode((string)@file_get_contents($_txi_f), true) : null;
    $_txi_age = is_array($_txi_h) ? time() - (int)($_txi_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_txi_age > -86400 && $_txi_age < 604800 && is_array($_txi_h['ids'] ?? null) ? $_txi_h['ids'] : [];
    unset($_txi_f, $_txi_h, $_txi_age);
}

if (function_exists('txi_text') && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
        && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
    $_txi_url = $CFG->ROOT_DIR . 'Modules/Custom/TXT_INTER/';
    if (!isset($ret['MODS']['TXT_INTER'])) $ret['MODS']['TXT_INTER'][] = txi_text('MenuTitle');
    $ret['MODS']['TXT_INTER'][] = txi_text('MenuExport') . '|' . $_txi_url . 'index.php';
    $ret['MODS']['TXT_INTER'][] = txi_text('MenuLicences') . '|' . $_txi_url . 'licences.php';
    if (!in_array(basename(__DIR__), $GLOBALS['_store_handled'], true) && is_file(dirname(__DIR__) . '/_shared/update-ui.php')) {
        $ret['MODS']['TXT_INTER'][] = txi_text('MenuUpdate') . '|' . $_txi_url . 'admin/update.php';
    }
    unset($_txi_url);
}
