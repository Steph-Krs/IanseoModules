<?php
/**
 * Modules menu entries of the scorecard reader.
 *
 * get_which_menu() includes this file on EVERY ianseo page, which is what makes
 * it dangerous: an error here takes the whole installation down. So it reads one
 * row of the core's Parameters at most (lib/dev.php, the development tools shown or
 * not), writes nothing, and only adds entries. The module works on the open
 * competition, so its entries appear while one is open, for whoever may see the
 * qualification round — the right the core's own scorecard check asks for.
 */

require_once __DIR__ . '/lib/lang.php';
// Guarded: an update that brought this menu but not yet its library must not stop ianseo.
if (is_file(__DIR__ . '/lib/dev.php')) require_once __DIR__ . '/lib/dev.php';

// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_ocr_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_ocr_h = is_file($_ocr_f) ? json_decode((string)@file_get_contents($_ocr_f), true) : null;
    $_ocr_age = is_array($_ocr_h) ? time() - (int)($_ocr_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_ocr_age > -86400 && $_ocr_age < 604800 && is_array($_ocr_h['ids'] ?? null) ? $_ocr_h['ids'] : [];
    unset($_ocr_f, $_ocr_h, $_ocr_age);
}
$_ocr_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

// The duels: for whoever may see a kind of match (brackets, individual or team; round robin).
$_ocr_duels = isset($acl) && function_exists('subFeatureAcl')
    && max(subFeatureAcl($acl, AclIndividuals, ''), subFeatureAcl($acl, AclTeams, ''), subFeatureAcl($acl, AclRobin, '')) >= AclReadOnly;
if (!empty($on) && intval($_SESSION['TourId'] ?? 0) > 0 && isset($acl) && function_exists('subFeatureAcl')
    && (subFeatureAcl($acl, AclQualification, '') >= AclReadOnly || $_ocr_duels)) {
    $_ocr_url = $CFG->ROOT_DIR . 'Modules/Custom/' . basename(__DIR__) . '/';

    if (!isset($ret['MODS']['OCR'])) $ret['MODS']['OCR'][] = ocr_text('ModuleName');
    if (subFeatureAcl($acl, AclQualification, '') >= AclReadOnly) {
        $ret['MODS']['OCR'][] = ocr_text('MenuQualification') . '|' . $_ocr_url . 'qualification.php';
    }
    if ($_ocr_duels) $ret['MODS']['OCR'][] = ocr_text('MenuDuels') . '|' . $_ocr_url . 'duels.php';
    // The development tools, when the administrator has shown them: the series capture
    // stores photos on the server, the cells to check are typed in, both need the right to
    // write scores.
    if (function_exists('ocr_dev_on') && subFeatureAcl($acl, AclQualification, '') >= AclReadWrite && ocr_dev_on()) {
        $ret['MODS']['OCR'][] = ocr_text('MenuCapture') . '|' . $_ocr_url . 'capture.php';
        $ret['MODS']['OCR'][] = ocr_text('MenuVerify') . '|' . $_ocr_url . 'verify.php';
    }

    // Updating or removing a module is for the server administrator. With an
    // account module, AclRoot is granted to every signed-in organiser outside a
    // competition, hence the additional AUTH_ROOT test read straight from the
    // session, which keeps this module independent of any account module.
    if ($_ocr_upd && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
        && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
        $ret['MODS']['OCR'][] = ocr_text('MenuUpdate') . '|' . $_ocr_url . 'admin/update.php';
    }
    unset($_ocr_url);
}
unset($_ocr_duels, $_ocr_upd);
