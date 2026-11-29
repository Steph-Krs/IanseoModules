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
        if (subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
            && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
            $ret['MODS']['POULES'][] = pl_text('MenuUpdate') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/POULES/admin/update.php';
        }
    }
}
