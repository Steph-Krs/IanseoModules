<?php
/**
 * Menu entries of the theme, and the theme itself on every page with a menu.
 *
 * get_which_menu() includes this file on EVERY ianseo page, which is what makes
 * it dangerous: an error here takes the whole installation down. So it reads no
 * table, writes nothing, and only reads the visitor's cookie, or the preference an
 * account module has already loaded with their account.
 *
 * The entries switch the mode straight from the menu; the palettes, which need
 * to be seen to be chosen, are on the module's page. Every visitor may choose:
 * it is a display preference kept by their own browser or account.
 *
 * The stylesheets are printed here, once per page, unless hook.php already adds
 * them to the page's head (pages without a menu enabled by the administrator):
 * the menu comes after the head, so this is the fallback, not the best place.
 */

// Switched off on this server (AUTH, Active modules): no entry, no colours.
if (in_array(basename(__DIR__), $GLOBALS['_custom_off'] ?? [], true)) return;

require_once __DIR__ . '/lib/lang.php';
require_once __DIR__ . '/lib/theme.php';

$_thm_url    = thm_url();
$_thm_choice = thm_choice();

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_thm_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_thm_h = is_file($_thm_f) ? json_decode((string)@file_get_contents($_thm_f), true) : null;
    $_thm_age = is_array($_thm_h) ? time() - (int)($_thm_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_thm_age > -86400 && $_thm_age < 604800 && is_array($_thm_h['ids'] ?? null) ? $_thm_h['ids'] : [];
    unset($_thm_f, $_thm_h, $_thm_age);
}
$_thm_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

if (!isset($ret['MODS']['THEME'])) $ret['MODS']['THEME'][] = thm_esc(thm_text('ModuleName'));
foreach (thm_modes() as $_thm_mode) {
    $ret['MODS']['THEME'][] = ($_thm_choice['mode'] === $_thm_mode ? '&#10003; ' : '')
        . thm_esc(thm_text('Mode_' . $_thm_mode)) . '|' . $_thm_url . 'set.php?mode=' . $_thm_mode;
}
$ret['MODS']['THEME'][] = thm_esc(thm_text('MenuColours')) . '|' . $_thm_url . 'index.php';

// Updating or removing a module is for the server administrator. With an
// account module, AclRoot is granted to every signed-in organiser outside a
// competition, hence the additional AUTH_ROOT test read straight from the
// session, which keeps this module independent of any account module.
if ($_thm_upd && isset($acl) && function_exists('subFeatureAcl') && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
    && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
    $ret['MODS']['THEME'][] = thm_esc(thm_text('MenuUpdate')) . '|' . $_thm_url . 'admin/update.php';
}
unset($_thm_url, $_thm_choice, $_thm_mode, $_thm_upd);

if (empty($GLOBALS['_thm_css_done'])) {
    $GLOBALS['_thm_css_done'] = true;
    if (!thm_hook_active()) echo thm_page_markup();
}
