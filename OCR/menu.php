<?php
/**
 * Menu entries of the scorecard reader.
 *
 * get_which_menu() includes this file on EVERY ianseo page, which is what makes
 * it dangerous: an error here takes the whole installation down. So it reads the
 * module's two rows of the core's Parameters at most, in one query, for the
 * administrator only (lib/dev.php), writes nothing, and only adds entries.
 *
 * Reading a card is entering its scores: the reading pages are in the core's own score
 * entry menus (qualification, individual and team matches, round robin), after its barcode
 * check, for whoever may enter those scores. The Modules menu holds only what belongs to
 * the administrator: the series capture, the cells to check, the update.
 */

// Switched off on this server (AUTH, Active modules): no entry.
if (in_array(basename(__DIR__), $GLOBALS['_custom_off'] ?? [], true)) return;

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

if (!empty($on) && isset($acl) && function_exists('subFeatureAcl')) {
    $_ocr_url = $CFG->ROOT_DIR . 'Modules/Custom/' . basename(__DIR__) . '/';

    if (intval($_SESSION['TourId'] ?? 0) > 0) {
        // Menu => [the right its scores ask for, the page]. The pool matches (ELIMP) are entered with
        // the individual ones; the French D1 (SetFRChampsD1DNAP) has a menu of its own, round robin or
        // team matches according to the season's rules.
        $_ocr_d1 = json_encode($ret['SetFRChampsD1DNAP']['SCOR'] ?? '');
        foreach ([
            'QUAL'  => [AclQualification, 'qualification.php'],
            'ELIMP' => [AclIndividuals, 'duels.php?type=I'],
            'FINI'  => [AclIndividuals, 'duels.php?type=I'],
            'FINT'  => [AclTeams, 'duels.php?type=T'],
            'ROBIN' => [AclRobin, 'duels.php?type=R'],
            'SetFRChampsD1DNAP' => strpos($_ocr_d1, 'GetRobin') === false
                ? [AclTeams, 'duels.php?type=T'] : [AclRobin, 'duels.php?type=R'],
        ] as $_ocr_k => $_ocr_to) {
            if (empty($ret[$_ocr_k])) continue;
            $_ocr_right = subFeatureAcl($acl, $_ocr_to[0], '');
            $_ocr_item = ocr_text('MenuRead') . '|' . $_ocr_url . $_ocr_to[1];
            if ($_ocr_right >= AclReadWrite && !empty($ret[$_ocr_k]['SCOR'])) {
                $ret[$_ocr_k]['SCOR'][] = $_ocr_item;
            } elseif ($_ocr_right >= AclReadOnly) {
                // Who may only look has no score entry menu: cards are read there to be compared.
                $ret[$_ocr_k][] = $_ocr_item;
            }
        }
        unset($_ocr_d1, $_ocr_k, $_ocr_to, $_ocr_right, $_ocr_item);
    }

    // For the server administrator. With an account module, AclRoot is granted to every signed-in
    // organiser outside a competition, hence the additional AUTH_ROOT test read straight from the
    // session, which keeps this module independent of any account module.
    if (subFeatureAcl($acl, AclRoot, '') >= AclReadWrite && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
        $_ocr_items = [];
        if (function_exists('ocr_settings')) {
            $_ocr_dev = ocr_dev_shown();
            // The series capture stores its photos by competition.
            if ($_ocr_dev && intval($_SESSION['TourId'] ?? 0) > 0) $_ocr_items[] = ocr_text('MenuCapture') . '|' . $_ocr_url . 'capture.php';
            // The cells to check: also where the cards written leave some (lib/collect.php: always
            // offered on a server with accounts, its switch is on that page).
            if ($_ocr_dev || !empty($CFG->USERAUTH) || ocr_settings()['collect'] === '1') {
                $_ocr_items[] = ocr_text('MenuVerify') . '|' . $_ocr_url . 'verify.php';
            }
            unset($_ocr_dev);
        }
        if (!in_array(basename(__DIR__), $GLOBALS['_store_handled'], true) && is_file(dirname(__DIR__) . '/_shared/update-ui.php')) {
            $_ocr_items[] = ocr_text('MenuUpdate') . '|' . $_ocr_url . 'admin/update.php';
        }
        if ($_ocr_items) {
            if (!isset($ret['MODS']['OCR'])) $ret['MODS']['OCR'][] = ocr_text('ModuleName');
            $ret['MODS']['OCR'] = array_merge($ret['MODS']['OCR'], $_ocr_items);
        }
        unset($_ocr_items);
    }
    unset($_ocr_url);
}
