<?php
// Update entry: none when the module catalog keeps this module up to date (STORE/cache/handled.json,
// trusted for 7 days), the shared update page otherwise, nothing when neither is installed.
if (!isset($GLOBALS['_store_handled'])) {
    $_exl_f = dirname(__DIR__) . '/STORE/cache/handled.json';
    $_exl_h = is_file($_exl_f) ? json_decode((string)@file_get_contents($_exl_f), true) : null;
    $_exl_age = is_array($_exl_h) ? time() - (int)($_exl_h['t'] ?? 0) : PHP_INT_MAX;
    $GLOBALS['_store_handled'] = $_exl_age > -86400 && $_exl_age < 604800 && is_array($_exl_h['ids'] ?? null) ? $_exl_h['ids'] : [];
    unset($_exl_f, $_exl_h, $_exl_age);
}
$_exl_upd = !in_array(basename(__DIR__), $GLOBALS['_store_handled'], true)
    && is_file(dirname(__DIR__) . '/_shared/update-ui.php');

// ── Menu ianseo — module EXPORT_LISTE ─────────────────────────────────────────
// Entrée visible seulement si une compétition est ouverte et que l'utilisateur a
// l'accès en lecture aux participants.
if (!empty($on) && !empty($_SESSION['TourId'])
    && subFeatureAcl($acl, AclParticipants, 'pEntries') >= AclReadOnly) {

    if (!isset($ret['MODS']['EXPORTLISTE']))
        $ret['MODS']['EXPORTLISTE'][] = 'Export liste';
    $ret['MODS']['EXPORTLISTE'][] = 'Export participants (format import)'
        . '|' . $CFG->ROOT_DIR . 'Modules/Custom/EXPORT_LISTE/index.php';

    // Réservé à l'administrateur. Avec AUTH actif, authCheckACL accorde AclRoot à tout
    // organisateur connecté hors compétition → exiger en plus la vue Administrateur
    // serveur (AUTH_ROOT). Sans AUTH ($_SESSION['AUTH_User'] absent), comportement
    // ianseo classique.
    if ($_exl_upd && subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
        && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']))) {
        $ret['MODS']['EXPORTLISTE'][] = 'Mise à jour module'
            . '|' . $CFG->ROOT_DIR . 'Modules/Custom/EXPORT_LISTE/admin/update.php';
    }
}
unset($_exl_upd);
