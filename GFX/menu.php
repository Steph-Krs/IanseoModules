<?php
/**
 * Modules menu entries of the broadcast graphics module.
 *
 * get_which_menu() includes this file on EVERY ianseo page, which is what makes it dangerous:
 * an error here takes the whole installation down. So it reads no table, writes nothing, and
 * only builds menu entries. The tables are created by the module's own pages (lib/boot.php).
 *
 * The control page works on the open competition, so its entries appear only when one is
 * open, for whoever may run the competition's outputs — the right the core asks for its result
 * screens and printouts.
 */

require_once __DIR__ . '/lib/lang.php';

$_gfx_url = $CFG->ROOT_DIR . 'Modules/Custom/' . basename(__DIR__) . '/';

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_gfx_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_gfx_h = is_file($_gfx_f) ? json_decode((string)@file_get_contents($_gfx_f), true) : null;
    $_gfx_age = is_array($_gfx_h) ? time() - (int)($_gfx_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_gfx_age > -86400 && $_gfx_age < 604800 && is_array($_gfx_h['ids'] ?? null) ? $_gfx_h['ids'] : [];
    unset($_gfx_f, $_gfx_h, $_gfx_age);
}
$_gfx_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

// $acl is not defined on every menu path; the pages check the right themselves in any case.
if (($_SESSION['TourId'] ?? 0) > 0
    && (!isset($acl) || !function_exists('subFeatureAcl') || subFeatureAcl($acl, AclOutput, '') >= AclReadWrite)) {
    if (!isset($ret['MODS']['GFX'])) $ret['MODS']['GFX'][] = gfx_text('ModuleName');
    $ret['MODS']['GFX'][] = gfx_text('MenuControl') . '|' . $_gfx_url . 'index.php';
    $ret['MODS']['GFX'][] = gfx_text('MenuSettings') . '|' . $_gfx_url . 'settings.php';
    $ret['MODS']['GFX'][] = gfx_text('MenuSetup') . '|' . $_gfx_url . 'setup.php';
}

// Updating or removing a module is for the server administrator. With an account module,
// AclRoot is granted to every signed-in organiser outside a competition, hence the additional
// AUTH_ROOT test read straight from the session, which keeps this module independent of any
// account module.
// The module's options (sharing between competitions, fixed outputs) are the administrator's too.
if ((!isset($acl) || !function_exists('subFeatureAcl') || subFeatureAcl($acl, AclRoot, '') >= AclReadWrite)
    && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
    if (!isset($ret['MODS']['GFX'])) $ret['MODS']['GFX'][] = gfx_text('ModuleName');
    $ret['MODS']['GFX'][] = gfx_text('MenuOptions') . '|' . $_gfx_url . 'options.php';
    if ($_gfx_upd) $ret['MODS']['GFX'][] = gfx_text('MenuUpdate') . '|' . $_gfx_url . 'admin/update.php';
}
unset($_gfx_url, $_gfx_upd);
