<?php
/**
 * AUTH module — from the organiser space to the archer space of the same person (space-lib.php).
 *
 * Archer session already open in this browser → the archer space. Otherwise, archer account
 * linked to this organiser account (or officers' space identifier = a licence number known to
 * the licence file, linked on the way) → an archer session is opened for it, without a sign-in to
 * the licensee space: the officers' space has just proved who this is. Otherwise → the licensee
 * sign-in; once both spaces are open, the archer home offers the link.
 *
 * Not during an observation from another account, never for a volunteer. An archer account with
 * the server's double authentication turned on keeps it: it goes through the sign-in page.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/space-lib.php');

$pub = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/public/';
$login = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/login.php?p=comp';
$token = (string) ($_GET['aut_csrf'] ?? '');
if (!aut_space_booking_present() || aut_imp_get() || $token === '' || !hash_equals(aut_csrf_token(), $token)) {
    CD_redirect($CFG->ROOT_DIR);
    die();
}
$s = aut_space_org_session();
if (!$s) { CD_redirect($login); die(); }

require_once(__DIR__ . '/booking/lib/schema.php');
require_once(__DIR__ . '/booking/lib/archer.php');
bk_schema();
if (bk_current_archer()) { CD_redirect($pub); die(); }

$archer = null;
if (intval($s->AuArcher) > 0) {
    $archer = bk_get_archer(intval($s->AuArcher));
} elseif (preg_match('/^[0-9]{6,7}[A-Za-z]$/', (string) $s->AuUsername) && (string) $s->AuPassword === '') {
    // Officers' space identifier = the licence: the federation proved both at once.
    $lue = bk_lookup_licence(mb_strtoupper((string) $s->AuUsername));
    $id = $lue ? bk_provision_archer($lue) : 0;
    $archer = $id ? bk_get_archer($id) : null;
    if ($archer) {
        aut_space_link($s->AuId, $archer->BaId);
        aut_log('ARCHER_LINK', mb_substr($s->AuUsername . ' ' . $archer->BaLicence, 0, 64));
    }
}
if (!$archer || !$archer->BaActive || !empty($archer->BaTotpEnabled)) { CD_redirect($login); die(); }

session_regenerate_id(true);
bk_session_open($archer);
mcp_signed_from(bk_current_token_hash(), $s->AsnId);   // hooks.php: loaded by bk_session_open
aut_space_remember_now();
bk_log('LOGIN_LINKED', $archer->BaLicence);
CD_redirect($pub);
die();
