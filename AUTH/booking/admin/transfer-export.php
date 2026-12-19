<?php
/**
 * admin/transfer-export.php — "Export with AUTH": the open competition, with the module's data, in
 * one file for another server (lib/transfer.php). Personal data and payments: the administrator
 * or the owner of the competition only — never a volunteer, a read-only view or a structure the
 * competition is merely shared with.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/lib.php';

CheckTourSession(true);
checkFullACL(AclCompetition, 'cExport', AclReadWrite);

require_once dirname(__DIR__) . '/lib/transfer.php';

$TOUR = intval($_SESSION['TourId']);
$t = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = $TOUR"));
if (!$t) {
    CD_redirect($CFG->ROOT_DIR);
    exit;
}

if (!empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE'])) {
    $allowed = !aut_vol_session() && empty($_SESSION['AUTH_RO'])
        && (!empty($_SESSION['AUTH_ROOT'])
            || aut_code_status((string) $t->ToCode, (string) ($_SESSION['AUTH_ROLE'] ?? ''), (string) ($_SESSION['AUTH_SCOPE'] ?? '')) === 'own');
    if (!$allowed) {
        aut_flash_set(aut_t('XferExportRefused'));
        CD_redirect($CFG->ROOT_DIR . 'Main.php');
        exit;
    }
}

ini_set('memory_limit', '1024M');
$file = bk_xfer_file($TOUR);
// bytes: a file name made of the competition code, reduced to safe ASCII
$name = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) $t->ToCode) . '-AUTH.ianseo';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $name . '"');
// bytes: length of a binary body
header('Content-Length: ' . strlen($file));
echo $file;
exit;
