<?php
/**
 * admin/transfer-import.php — "Import of a competition with AUTH": the file of
 * admin/transfer-export.php (lib/transfer.php). The core imports the competition (tour_import, the
 * same guards as Tournament/TournamentImport.php), then the module writes its data into it.
 *
 * The file is untrusted: size bounded, decompression bounded, unserialize without any class and
 * refused when it holds an object, the module's part read as JSON, tables and columns limited to
 * those of this server's schema.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/adm-lib.php';   // frame of the organiser pages (and lib.php)
require_once dirname(__DIR__) . '/lib/transfer.php';
require_once dirname(__DIR__) . '/lib/archer.php';   // bk_csrf_*
require_once dirname(__DIR__) . '/lib/ui.php';       // bk_e

$err = '';
$rep = null;     // report of a finished import
$newId = 0;
$newCode = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $tmp = (string) ($_FILES['Gara']['tmp_name'] ?? '');
    if (!bk_csrf_check()) {
        $err = bk_e(bk_t('SessionExpired'));
    } elseif ($tmp === '' || !is_uploaded_file($tmp)) {
        $err = bk_e(aut_t('XferErrFile'));
    } else {
        ini_set('memory_limit', '1024M');
        $read = bk_xfer_read($tmp);
        if (!$read['ok']) {
            $err = bk_e(aut_t($read['err']));
        } else {
            $gara = $read['gara'];
            $auth = $read['auth'];
            $newCode = trim((string) ($_POST['code'] ?? ''));
            if ($newCode === '') $newCode = trim((string) $gara['Tournament']['ToCode']);
            $len = safe_fetch(safe_r_sql("SELECT CHARACTER_MAXIMUM_LENGTH AS n FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Tournament' AND COLUMN_NAME = 'ToCode'"));
            // bytes: the code is checked to be ASCII first
            if (!preg_match('/^[A-Za-z0-9_\-]+$/', $newCode) || strlen($newCode) > ($len ? intval($len->n) : 8)) {
                $err = bk_e(aut_t('XferErrCode'));
            }
        }
        if ($err === '') {
            // Same guards as the core's import page, on the code that will be used.
            $existing = getIdFromCode($newCode);
            if ($existing) checkFullACL(AclRoot, '', AclReadWrite, true, $existing);
            if (!empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']) && empty($_SESSION['AUTH_ROOT'])
                && !possibleFeature(AclRoot, AclReadWrite, $newCode)) {
                $why = aut_flash_get();
                // the guard's reason is HTML already (aut_acl_possible)
                $err = $why !== '' ? $why : bk_e(aut_t('XferErrRefused'));
            }
        }
        if ($err === '') {
            include_once('Common/Fun_TourDelete.php');
            $gara['Tournament']['ToCode'] = $newCode;
            $newId = intval(tour_import(gzcompress(serialize($gara), 1), true));
            if (!$newId) {
                $err = bk_e(aut_t('XferErrVersion'));
            } else {
                // As the core's page: the accreditation booth's logs of this code go.
                $accCodes = GetParameter('AccBoothCodes');
                if ($accCodes && in_array($newCode, explode(', ', $accCodes))) {
                    require_once('Modules/AccreditationBooth/Lib.php');
                    deleteAccLogs($newCode);
                }
                $rep = array('core' => true, 'auth' => null, 'why' => '');
                if ($auth === null) {
                    $rep['why'] = aut_t('XferNoAuth');
                } else {
                    $map = bk_xfer_entry_map($gara, $newId);
                    if ($map === null) {
                        $rep['why'] = aut_t('XferPartial', aut_t('XferErrMap'));
                    } else {
                        $r = bk_xfer_import($auth, $newId, $newCode, $map);
                        if ($r['ok']) $rep['auth'] = $r;
                        else $rep['why'] = aut_t('XferPartial', aut_t($r['msg']));
                    }
                }
            }
        }
    }
}

$PAGE_TITLE = aut_t('XferTitle');
$JS_SCRIPT = aut_adm_assets();
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
#bkadm { max-width: 100%; }
#bkadm .bk-sec { background:#fff; border:1px solid #d2d4d6; border-radius:8px;
    box-shadow:0 1px 3px rgba(0,0,0,.08); padding:10px 12px; margin:0 0 10px; }
#bkadm .bk-hint { margin:2px 0 10px; font-size:12px; color:#7d8183; }
#bkadm table.bk-t { border-collapse:collapse; font-size:13px; }
#bkadm table.bk-t th, #bkadm table.bk-t td { border:1px solid #d2d4d6; padding:4px 8px; text-align:left; }
#bkadm table.bk-t th { background:#f0f4ff; color:#01367c; }
#bkadm table.bk-t td.n { text-align:right; }
#bkadm .bk-row { display:flex; flex-wrap:wrap; gap:8px 14px; align-items:center; margin:6px 0; font-size:13px; }
#bkadm .bk-btn { padding:4px 10px; border:1px solid #0254a8; border-radius:5px; background:#0254a8; color:#fff;
    font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block; }
#bkadm .bk-btn:hover { background:#01367c; border-color:#01367c; }
#bkadm details.bk-fold > summary { cursor:pointer; font-weight:600; color:#0254a8; margin:4px 0; }
#bkadm p { font-size:13px; margin:4px 0; }
</style>
<?php
$out = aut_adm_open('booking/admin/transfer-import.php', aut_t('XferTitle'), '', '', bk_e(aut_t('XferHelp')))
    . '<div id="bkadm">'
    . ($err !== '' ? '<div class="sa-msg sa-err">' . $err . '</div>' : '');

if ($rep) {
    $out .= '<div class="bk-sec"><p><b>' . bk_e(aut_t('XferDoneCore', $newCode)) . '</b></p>';
    if ($rep['why'] !== '') $out .= '<p>' . bk_e($rep['why']) . '</p>';
    if ($rep['auth']) {
        $a = $rep['auth'];
        $out .= '<p>' . bk_e(aut_t('XferDoneAuth', array_sum($a['rows']))) . '</p>';
        if ($a['archers_new']) $out .= '<p>' . bk_e(aut_t('XferArchersNew', $a['archers_new'])) . '</p>';
        if ($a['dropped']) $out .= '<p>' . bk_e(aut_t('XferDropped', array_sum($a['dropped']))) . '</p>';
        if ($a['missing']) $out .= '<p>' . bk_e(aut_t('XferMissing', implode(', ', $a['missing']))) . '</p>';
        $out .= '<details class="bk-fold"><summary>' . bk_e(aut_t('XferDetail')) . '</summary><table class="bk-t"><tr><th>'
            . bk_e(aut_t('XferColTable')) . '</th><th>' . bk_e(aut_t('XferColRows')) . '</th></tr>';
        foreach ($a['rows'] as $tb => $n) {
            $out .= '<tr><td>' . bk_e($tb) . '</td><td class="n">' . intval($n)
                . (!empty($a['dropped'][$tb]) ? ' (−' . intval($a['dropped'][$tb]) . ')' : '') . '</td></tr>';
        }
        $out .= '</table></details>';
    }
    $out .= '<div class="bk-row"><a class="bk-btn" href="' . bk_e($CFG->ROOT_DIR . 'Common/TourOn.php?ToId=' . $newId
        . '&BackTo=' . $CFG->ROOT_DIR . 'Main.php') . '">' . bk_e(aut_t('XferOpen')) . '</a></div></div>';
} else {
    $out .= '<div class="bk-sec"><p>' . bk_e(aut_t('XferIntro')) . '</p>'
        . '<form method="post" enctype="multipart/form-data">' . bk_csrf_field()
        . '<div class="bk-row"><label>' . bk_e(aut_t('XferFile')) . ' <input type="file" name="Gara" accept=".ianseo" required></label></div>'
        . '<div class="bk-row"><label>' . bk_e(aut_t('XferNewCode')) . ' <input type="text" name="code" maxlength="50" size="12"'
        . ' value="' . bk_e((string) ($_POST['code'] ?? '')) . '"></label><span class="bk-hint">' . bk_e(aut_t('XferNewCodeHint')) . '</span></div>'
        . '<div class="bk-row"><button class="bk-btn">' . bk_e(aut_t('XferSubmit')) . '</button></div>'
        . '</form></div>';
}

echo $out . '</div>' . aut_adm_close();
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
