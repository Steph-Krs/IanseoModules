<?php
// Included by the core on every ianseo page (get_which_menu): reads only, writes nothing, and every
// optional function is guarded, since a fatal error here would break the whole site.
// Switched off on this server (AUTH, Active modules): no entry.
if (in_array(basename(__DIR__), $GLOBALS['_custom_off'] ?? [], true)) return;

require_once __DIR__ . '/lib/lang.php';

// TXT results deposit, from an open competition: an entry of the Competition menu itself, right
// under the « Exports » sub-menu (same right), menu keys kept.
// The sub-menu is found by its key, or by its export links: a module included before this one may
// have renumbered the menu (AUTH does, when it hides the core's « New »), and the key is then gone.
if (!empty($on) && subFeatureAcl($acl, AclCompetition, 'cExport') >= AclReadOnly) {
    $sfaEntry = sfa_text('MenuDeposit') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/index.php';
    $sfaNew   = [];
    $sfaDone  = false;
    foreach (($ret['COMP'] ?? []) as $k => $v) {
        if (is_int($k)) {
            $sfaNew[] = $v;
        } else {
            $sfaNew[$k] = $v;
        }
        $sfaExports = ($k === 'EXPT');
        if (!$sfaExports && is_array($v)) {
            foreach ($v as $sfaItem) {
                if (is_string($sfaItem) && strpos($sfaItem, 'Tournament/TournamentExport.php') !== false) {
                    $sfaExports = true;
                    break;
                }
            }
        }
        if (!$sfaDone && $sfaExports) {
            $sfaNew[] = $sfaEntry;
            $sfaDone  = true;
        }
    }
    if (!$sfaDone) {
        $sfaNew[] = $sfaEntry;
    }
    $ret['COMP'] = $sfaNew;
    unset($sfaEntry, $sfaNew, $sfaDone, $sfaExports, $sfaItem);
}

// Creation from the extranet: outside any competition, wherever the core's « New » shows (localhost
// included). Hidden only when AUTH is active and the user has not the right.
if (empty($on)) {
    $sfaAuthOn = !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']);
    $sfaCanCreate = !$sfaAuthOn || !empty($_SESSION['AUTH_ROOT'])
        || possibleFeature(AclRoot, AclReadWrite)
        || (isset($acl) && subFeatureAcl($acl, AclRoot) == AclReadWrite);

    if ($sfaCanCreate) {
        $sfaEntry = sfa_text('MenuCreate') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/create.php';
        $sfaNewUrl = $CFG->ROOT_DIR . 'Tournament/index.php?New=';

        // Just BEFORE the « New » entry, menu keys kept.
        $sfaNew = [];
        $sfaDone = false;
        foreach (($ret['COMP'] ?? []) as $k => $v) {
            if (!$sfaDone && is_string($v) && strpos($v, $sfaNewUrl) !== false) {
                $sfaNew[] = $sfaEntry;
                $sfaDone = true;
            }
            if (is_int($k)) {
                $sfaNew[] = $v;
            } else {
                $sfaNew[$k] = $v;
            }
        }
        // No « New » (hidden, e.g. by AUTH when creation goes through this module only): the entry
        // takes its place, first of the sub-menu, just after the menu title.
        if (!$sfaDone) {
            $sfaNew = [];
            foreach (($ret['COMP'] ?? []) as $k => $v) {
                $isTitle = is_int($k) && is_string($v) && strpos($v, '|') === false && $v !== MENU_DIVIDER;
                if (!$sfaDone && !$isTitle) {
                    $sfaNew[] = $sfaEntry;
                    $sfaDone = true;
                }
                if (is_int($k)) {
                    $sfaNew[] = $v;
                } else {
                    $sfaNew[$k] = $v;
                }
            }
            if (!$sfaDone) {
                $sfaNew[] = $sfaEntry;
            }
        }
        $ret['COMP'] = $sfaNew;
    }
}

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_sfa_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_sfa_h = is_file($_sfa_f) ? json_decode((string)@file_get_contents($_sfa_f), true) : null;
    $_sfa_age = is_array($_sfa_h) ? time() - (int)($_sfa_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_sfa_age > -86400 && $_sfa_age < 604800 && is_array($_sfa_h['ids'] ?? null) ? $_sfa_h['ids'] : [];
    unset($_sfa_f, $_sfa_h, $_sfa_age);
}
$_sfa_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

// Administration of the module: « Modules » entry, for the administrator only. Without it the
// update page is reachable by its address only.
$sfaAuthOn  = !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']);
$sfaIsAdmin = (isset($acl) && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite)
              || (function_exists('possibleFeature') && possibleFeature(AclRoot, AclReadWrite));
if ($sfaAuthOn) {
    $sfaIsAdmin = $sfaIsAdmin && !empty($_SESSION['AUTH_ROOT']);
}
if ($sfaIsAdmin && $_sfa_upd) {
    if (!isset($ret['MODS']['SFA'])) {
        $ret['MODS']['SFA'][] = sfa_text('MenuModule');
    }
    $ret['MODS']['SFA'][] = sfa_text('MenuUpdate') . '|' . $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/admin/update.php';
}
unset($sfaAuthOn, $sfaIsAdmin, $_sfa_upd);

// Licence holders sync from the Espace Dirigeant: injected into LookupTableLoad.php. The included
// file guards itself (does nothing outside that page).
require_once(__DIR__ . '/licences-inject.php');
