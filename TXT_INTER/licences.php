<?php
/**
 * The federation's licence file: its state in ianseo, and the form that loads a
 * newer one.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

$msg = '';
$ok = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $up = $_FILES['licfile'] ?? null;
    if (!$up || $up['error'] !== UPLOAD_ERR_OK) {
        $msg = txi_text($up && in_array($up['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) ? 'LicTooBig' : 'LicNoFile');
    } else {
        $r = txi_licence_import($up['tmp_name']);
        $ok = !isset($r['error']);
        $msg = $ok ? txi_text('LicLoaded', number_format($r['n'], 0, ',', ' ')) : txi_text($r['error']);
    }
}
$st = txi_licence_state();

$PAGE_TITLE = txi_text('MenuLicences');
$JS_SCRIPT = txi_head(['LicWait']);
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
$out = '<div id="txi">';
if ($msg !== '') $out .= '<div class="txi-msg ' . ($ok ? 'txi-good' : 'txi-bad') . '">' . txi_esc($msg) . '</div>';
$out .= '<table class="Tabella"><tr><th class="Title">' . txi_t('MenuLicences') . '</th></tr><tr><td>'
    . ($st['n'] ? txi_t($st['date'] !== '' ? 'LicState' : 'LicStateNoDate', ['n' => number_format($st['n'], 0, ',', ' '),
        'd' => $st['date'] !== '' ? date('d/m/Y', strtotime($st['date'])) : '']) : txi_t('NoLicences')) . '</td></tr>'
    . '<tr><td><p>' . txi_t('LicHelp') . '</p><form method="post" enctype="multipart/form-data" id="txi-lic">'
    . '<input type="file" name="licfile" accept=".ffta" required> <input type="submit" value="' . txi_t('LicLoad') . '"> <span id="txi-lic-wait" class="txi-note"></span></form></td></tr>'
    . '<tr><td><a class="txi-btn" href="index.php">' . txi_t('BackHome') . '</a></td></tr></table></div>';
echo $out;
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
