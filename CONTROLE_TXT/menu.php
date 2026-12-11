<?php
/**
 * Menu entries of the TXT check.
 *
 * get_which_menu() includes this file on EVERY ianseo page: an error here takes
 * the whole installation down. It reads no table, writes nothing, and only adds
 * entries. The module has no table of its own.
 *
 * The check is offered with a competition open under the French rules, to whoever
 * may run the core's FFTA export.
 */

// Guarded: an update that brought this menu but not yet its library must not stop ianseo.
if (is_file(__DIR__ . '/lib/lang.php')) require_once __DIR__ . '/lib/lang.php';

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_ctx_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_ctx_h = is_file($_ctx_f) ? json_decode((string)@file_get_contents($_ctx_f), true) : null;
    $_ctx_age = is_array($_ctx_h) ? time() - (int)($_ctx_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_ctx_age > -86400 && $_ctx_age < 604800 && is_array($_ctx_h['ids'] ?? null) ? $_ctx_h['ids'] : [];
    unset($_ctx_f, $_ctx_h, $_ctx_age);
}
$_ctx_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

if (function_exists('ctx_text')) {
    $_ctx_entries = [];
    if (!empty($on) && intval($_SESSION['TourId'] ?? 0) > 0 && ($_SESSION['TourLocRule'] ?? '') === 'FR'
            && subFeatureAcl($acl, AclCompetition, 'cExport') >= AclReadOnly) {
        $_ctx_entries[] = ctx_text('MenuCheck') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/CONTROLE_TXT/index.php';
    }
    // Server administrator only. With an account module, authCheckACL grants
    // AclRoot to every signed-in organiser outside a competition, hence the
    // additional AUTH_ROOT test; without one, the classic ianseo rule.
    if ($_ctx_upd && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
            && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
        $_ctx_entries[] = ctx_text('MenuUpdate') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/CONTROLE_TXT/admin/update.php';
    }
    if ($_ctx_entries) {
        if (!isset($ret['MODS']['CONTROLE_TXT'])) $ret['MODS']['CONTROLE_TXT'][] = ctx_text('MenuTitle');
        foreach ($_ctx_entries as $_ctx_e) $ret['MODS']['CONTROLE_TXT'][] = $_ctx_e;
    }
    unset($_ctx_entries, $_ctx_e);
}
unset($_ctx_upd);
