<?php
/**
 * Endpoint of the cells kept to improve the reading (lib/collect.php).
 *
 *   POST action=add  items=<JSON>  pictures=<file: the cells' pictures, one after the other>
 *                    tally=<JSON>  csrf=<token>   -> {added}: cells of cards written, and the page's
 *                                                    counts (lib/tally.php), from whoever may enter scores
 *   POST action=refuse  on=0|1     csrf=<token>      kept no more for the open competition, or again
 *   GET  action=zip                               every cell kept, one archive (not JSON):
 *                                                    the administrator only
 *
 * Nothing goes to the database.
 */

require_once dirname(__DIR__) . '/lib/boot.php';
require_once dirname(__DIR__) . '/lib/collect.php';

$JSON = ['error' => 1, 'msg' => ''];
$action = (string)($_REQUEST['action'] ?? '');

if ($action === 'zip') {
    if (!ocr_is_admin()) {
        $JSON['msg'] = ocr_text('AdminOnly');
        JsonOut($JSON);
    }
    session_write_close();
    if (ocr_collect_zip()) exit;
    $JSON['msg'] = ocr_text(ocr_collect_folders() || ocr_tally_months() ? 'ErrZip' : 'CollectNone');
    JsonOut($JSON);
}

if (!in_array($action, ['add', 'refuse'], true) || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !ocr_token_ok()) {
    $JSON['msg'] = ocr_text('ErrRequest');
    JsonOut($JSON);
}
if (!ocr_can_write()) {
    $JSON['msg'] = ocr_text('ErrAccess');
    JsonOut($JSON);
}
if ($action === 'refuse') {
    ocr_collect_refuse(!empty($_POST['on']));
    $JSON['error'] = 0;
    JsonOut($JSON);
}
// The token is checked: the session is no longer needed, other pages may run.
session_write_close();

$JSON['error'] = 0;
$JSON['added'] = 0;
// Turned off or refused since the page opened: nothing kept, nothing to tell.
if (ocr_collect_on() && !ocr_collect_refused()) {
    ocr_collect_purge();
    $items = json_decode((string)($_POST['items'] ?? ''), true);
    $sent = $_FILES['pictures']['tmp_name'] ?? '';
    if (is_array($items) && $items && $sent !== '' && is_uploaded_file($sent)) {
        $JSON['added'] = ocr_collect_add($items, (string)file_get_contents($sent));
    }
    $tally = json_decode((string)($_POST['tally'] ?? ''), true);
    if (is_array($tally)) ocr_tally_add($tally);
}
JsonOut($JSON);
