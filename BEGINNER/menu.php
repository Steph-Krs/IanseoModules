<?php
/**
 * Menu entries of the display levels, and the filter of the ianseo menu.
 *
 * get_which_menu() includes this file on EVERY ianseo page, which is what makes
 * it dangerous: an error here takes the whole installation down. So it writes
 * nothing, and its one read cannot be fatal (see bgn_current()).
 *
 * The core includes the modules in alphabetical order: the filter itself runs after the last of them
 * (see lib/menu-end.php), so that it sees the entries they add around those of the core, and none of
 * them looks for an entry already hidden.
 */

// Switched off on this server (AUTH, Active modules): no entry.
if (in_array(basename(__DIR__), $GLOBALS['_custom_off'] ?? [], true)) return;

require_once __DIR__ . '/lib/lang.php';
require_once __DIR__ . '/lib/levels.php';

if (!bgn_is_volunteer()) {
    $_bgn_acl = isset($acl) ? $acl : [];
    $_bgn_now = bgn_current();
    $_bgn_url = bgn_url();

    // Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
    // trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
    if (!isset($GLOBALS['_store_handled'])) {
        $_bgn_f = dirname(__DIR__) . '/STORE/cache/handled.json';
        $_bgn_h = is_file($_bgn_f) ? json_decode((string)@file_get_contents($_bgn_f), true) : null;
        $_bgn_age = is_array($_bgn_h) ? time() - (int)($_bgn_h['t'] ?? 0) : PHP_INT_MAX;
        $GLOBALS['_store_handled'] = $_bgn_age > -86400 && $_bgn_age < 604800 && is_array($_bgn_h['ids'] ?? null) ? $_bgn_h['ids'] : [];
        unset($_bgn_f, $_bgn_h, $_bgn_age);
    }
    $_bgn_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
        && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

    $_bgn_names = bgn_levels();
    $_bgn_menu = [bgn_t('MenuTitle', bgn_text('Level_' . $_bgn_names[$_bgn_now['level']]))];
    if (bgn_may_choose($_bgn_acl)) {
        foreach ($_bgn_names as $_bgn_level => $_bgn_name) {
            $_bgn_menu[] = ($_bgn_now['level'] === $_bgn_level ? '&#10003; ' : '') . bgn_t('Level_' . $_bgn_name)
                . '|' . $_bgn_url . 'set.php?level=' . $_bgn_level . '&t=' . bgn_token();
        }
    }
    $_bgn_menu[] = bgn_t(!empty($on) ? 'MenuSteps' : 'MenuPage') . '|' . $_bgn_url . 'index.php';

    if (bgn_may_set_everyone($_bgn_acl)) $_bgn_menu[] = bgn_t('MenuSettings') . '|' . $_bgn_url . 'settings.php';

    // Updating or removing a module is for the server administrator. With an
    // account module, AclRoot is granted to every signed-in organiser outside a
    // competition, hence the additional AUTH_ROOT test read straight from the
    // session, which keeps this module independent of any account module.
    if ($_bgn_upd && function_exists('subFeatureAcl') && subFeatureAcl($_bgn_acl, AclRoot, '') >= AclReadWrite
        && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
        $_bgn_menu[] = bgn_t('MenuUpdate') . '|' . $_bgn_url . 'admin/update.php';
    }
    $ret['MODS']['BEGINNER'] = $_bgn_menu;

    // The filter waits for the entries of the other modules. An expert's menu is left alone.
    if ($_bgn_now['level'] < BGN_EXPERT || !empty($GLOBALS['_bgn_collect'])) {
        require_once __DIR__ . '/lib/menu-end.php';
        $_bgn_steps = !empty($on) && $_bgn_now['level'] < BGN_EXPERT && (int)($_SESSION['TourType'] ?? 0) !== 48
            ? bgn_t('MenuSteps') . '|' . $_bgn_url . 'index.php' : '';
        $ret[BeginnerMenuEnd::KEY] = new BeginnerMenuEnd($ret, bgn_menu_work($_bgn_now['level'], $_bgn_steps));
    }
    unset($_bgn_acl, $_bgn_now, $_bgn_url, $_bgn_upd, $_bgn_names, $_bgn_menu, $_bgn_level, $_bgn_name, $_bgn_steps);
}
