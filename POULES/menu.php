<?php
/**
 * Modules menu entries of the commentator view.
 *
 * get_which_menu() includes this file on EVERY ianseo page: an error here takes
 * the whole installation down. So it only reads a core table (RoundRobinLevel,
 * always present), once per page, writes nothing, and only adds entries. The
 * entry shows while the open competition has team round-robin pools.
 */

// Guarded: an update that brought this menu but not yet its library must not stop ianseo.
if (is_file(__DIR__ . '/lib/lang.php')) require_once __DIR__ . '/lib/lang.php';

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_pl_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_pl_h = is_file($_pl_f) ? json_decode((string)@file_get_contents($_pl_f), true) : null;
    $_pl_age = is_array($_pl_h) ? time() - (int)($_pl_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_pl_age > -86400 && $_pl_age < 604800 && is_array($_pl_h['ids'] ?? null) ? $_pl_h['ids'] : [];
    unset($_pl_f, $_pl_h, $_pl_age);
}
$_pl_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

if (!empty($on) && function_exists('pl_text') && (subFeatureAcl($acl, AclRobin, '') >= AclReadOnly)
    && intval($_SESSION['TourId'] ?? 0) > 0) {
    if (!array_key_exists('_poules_has_rr', $GLOBALS)) {
        $GLOBALS['_poules_has_rr'] = false;
        $_pl_tid = intval($_SESSION['TourId']);
        $_pl_rs  = safe_r_sql("SELECT 1 FROM RoundRobinLevel
            WHERE RrLevTournament=$_pl_tid AND RrLevTeam=1 LIMIT 1", false, true);
        if ($_pl_rs && safe_fetch($_pl_rs)) $GLOBALS['_poules_has_rr'] = true;
        unset($_pl_tid, $_pl_rs);
    }
    if ($GLOBALS['_poules_has_rr']) {
        if (!isset($ret['MODS']['POULES'])) $ret['MODS']['POULES'][] = pl_text('MenuTitle');
        $ret['MODS']['POULES'][] = pl_text('MenuView') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/POULES/index.php';
        // Server administrator only. With an account module, authCheckACL grants
        // AclRoot to every signed-in organiser outside a competition, hence the
        // additional AUTH_ROOT test; without one, the classic ianseo rule.
        if ($_pl_upd && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
            && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
            $ret['MODS']['POULES'][] = pl_text('MenuUpdate') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/POULES/admin/update.php';
        }
    }
}
unset($_pl_upd);
