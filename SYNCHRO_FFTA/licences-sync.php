<?php
/**
 * Modules/Custom/SYNCHRO_FFTA/licences-sync.php
 * Sync of the licence holders from the FFTA Espace Dirigeant
 * (dirigeant.ffta.fr → parametres_ianseo.ffta → table LookUpEntries).
 *
 * Called only by the script injected into LookupTableLoad.php (licences-inject.php). A space
 * DISTINCT from the extranet (see ExtranetClient.php): here it is the Espace Dirigeant.
 *
 * Reuses an Espace Dirigeant session cookie when there is one (AUTH's, through the
 * FFTA_DIRIGEANT_* convention, or one of our own already open): no credentials are asked then.
 * Otherwise, sign-in (with MFA through AUTH when present — DirigeantClient).
 */

if (empty($_POST['ffta_action']) || !in_array($_POST['ffta_action'], ['sync', 'status'], true)) {
    http_response_code(405); exit;
}

chdir(dirname(dirname(dirname(dirname(__FILE__)))));

require_once('config.php');
require_once('Common/Fun_FormatText.inc.php');
require_once('Common/Fun_Various.inc.php');
require_once('Common/Lib/Fun_DateTime.inc.php');
require_once('Common/CheckPictures.php');
require_once(__DIR__ . '/session.php');
require_once(__DIR__ . '/lib/lang.php');

CheckTourSession(true);
checkFullACL(AclParticipants, 'pAdvancedTarget', AclReadWrite);

// One licence list serves every competition of the server: with accounts, the page this comes from is
// the administrator's, and so is this endpoint (same test as the update entry of menu.php).
if (!empty($_SESSION['AUTH_User']) && empty($_SESSION['AUTH_ROOT'])) {
    http_response_code(403);
    exit;
}

// Status: is an Espace Dirigeant session already there?
if ($_POST['ffta_action'] === 'status') {
    while (ob_get_level()) ob_end_clean();   // nothing before the JSON
    $f = sfa_any_cookie('dir');
    $logged = $f && (new DirigeantClient($f, sfa_base('dir')))->session();
    JsonOut(['error' => 0, 'msg' => '', 'ok' => true, 'logged' => (bool) $logged]);
}

// Same memory limit as LookupTableLoad.php.
ini_set('memory_limit', '512M');

// Credentials (if any) copied, then wiped out of $_POST.
$_ffta_username = $_POST['ffta_username'] ?? '';
$_ffta_password = $_POST['ffta_password'] ?? '';
$_ffta_otp      = $_POST['ffta_otp']      ?? '';
$_ffta_force    = !empty($_POST['ffta_force']);   // a file shorter than the list in place, taken anyway

foreach (['ffta_username', 'ffta_password', 'ffta_otp'] as $k) {
    if (isset($_POST[$k])) {
        // bytes: the memory of the secret is overwritten byte for byte
        $_POST[$k] = str_repeat("\0", max(1, strlen($_POST[$k])));
        unset($_POST[$k]);
    }
}

// Streamed straight out: no JSON, no buffer.
while (ob_get_level()) ob_end_clean();

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');    // turns nginx buffering off, if present
ob_implicit_flush(true);

// First padding, to get through the smallest buffers on the way.
echo str_repeat(' ', 1024);
flush();

_sfa_lic_run($_ffta_username, $_ffta_password, $_ffta_otp, $_ffta_force);

// The local copies are wiped out after use.
// bytes: the memory of the secrets is overwritten byte for byte
$n = strlen($_ffta_username); $_ffta_username = str_repeat("\0", max(1,$n)); unset($_ffta_username, $n);
// bytes: same
$n = strlen($_ffta_password); $_ffta_password = str_repeat("\0", max(1,$n)); unset($_ffta_password, $n);
// bytes: same
$n = strlen($_ffta_otp);      $_ffta_otp      = str_repeat("\0", max(1,$n)); unset($_ffta_otp, $n);

exit;


// Functions

/** One line of the streamed log. */
function _sfa_lic_say(string $html): void
{
    echo $html . '<br>';
    flush();
}

/** An error line of the streamed log. */
function _sfa_lic_err(string $text): void
{
    echo '<b style="color:red">' . sfa_e($text) . '</b>';
    flush();
}

function _sfa_lic_run(string $username, string $password, string $otp = '', bool $force = false): void {

    // Credentials given: sign in to the Espace Dirigeant (MFA through AUTH when present).
    if ($username !== '' && $password !== '') {
        _sfa_lic_say(sfa_t('LsStep1'));
        $res = sfa_login($username, $password, $otp, ['dir']);
        if (empty($res['dir']['ok'])) {
            _sfa_lic_err($res['dir']['msg'] ?? sfa_text('LsRefused'));
            return;
        }
    }

    // Reuses the Espace Dirigeant session (the one just opened, AUTH's, or a former one of the module).
    $cookie = sfa_any_cookie('dir');
    if (!$cookie) {
        _sfa_lic_err(sfa_text('LsNoSession'));
        return;
    }

    _sfa_lic_say(sfa_t('LsStep2'));
    $dl = (new DirigeantClient($cookie, sfa_base('dir')))->downloadLicences();
    if (!$dl['ok']) {
        _sfa_lic_err(sfa_text('LsDownloadFailed', $dl['error']));
        if (!empty($dl['relogin'])) echo '<br>' . sfa_t('LsExpired');
        flush();
        return;
    }

    // bytes: the size of a file
    $size = strlen($dl['body']);
    _sfa_lic_say(sfa_t('LsStep3', number_format($size)));

    $tmpFile = tempnam(sys_get_temp_dir(), 'ffta_imp_');
    chmod($tmpFile, 0600);
    file_put_contents($tmpFile, $dl['body']);
    unset($dl);

    register_shutdown_function(function () use ($tmpFile) {
        if (file_exists($tmpFile)) @unlink($tmpFile);
    });

    _ffta_import($tmpFile, $force);

    if (file_exists($tmpFile)) @unlink($tmpFile);
}

/** Licensees of the JSON file: how many different licences, 0 when it is not a list of them. */
function _ffta_count_json($archers): int
{
    $seen = [];
    foreach (is_array($archers) ? $archers : [] as $r) {
        if (is_object($r) && isset($r->FamilyName) && (isset($r->WaId) || isset($r->Id))) {
            $seen[(string) ($r->WaId ?? $r->Id)] = true;
        }
    }

    return count($seen);
}

/**
 * Asked before anything is erased: is the file received worth the list in place? One that can be read
 * may still have been cut short, or be a message instead of the list. Under 90 % of the licensees in
 * place, the list stays, and the user may ask for the file anyway (the list shrinks for good reasons
 * too, at the start of a season).
 */
function _ffta_refuse(int $n, string $ioc, bool $force): bool
{
    if ($n === 0) {
        _sfa_lic_err(sfa_text('LsEmpty'));
        return true;
    }
    $r = safe_fetch(safe_r_sql("SELECT COUNT(DISTINCT LueCode) AS N FROM LookUpEntries WHERE LueIocCode=" . StrSafe_DB($ioc)));
    $now = $r ? (int) $r->N : 0;
    if ($force || $n >= 0.9 * $now) {
        return false;
    }
    _sfa_lic_err(sfa_text('LsShort', ['n' => number_format($n), 'b' => number_format($now)]));
    // Its click is set by the page (licences-inject.php).
    echo '<br><button type="button" id="ffta-force">' . sfa_t('LsForce', number_format($n)) . '</button>';
    flush();

    return true;
}

function _ffta_import(string $file, bool $force): void {
    $data = file_get_contents($file);
    if (!$data) {
        _sfa_lic_err(sfa_text('LsReadTmp'));
        return;
    }
    if ($u = @gzuncompress($data)) $data = $u;

    $archers = json_decode($data);
    if ($archers !== null) {
        unset($data);
        _ffta_importJson($archers, $force);
    } else {
        _ffta_importTabulated($data, $force);
        unset($data);
    }
}

function _ffta_importJson($archers, bool $force): void {
    $ioc = 'FRA';
    if (_ffta_refuse(_ffta_count_json($archers), $ioc, $force)) return;
    _sfa_lic_say(sfa_t('LsStep4'));
    $n = 0;
    // The licence list of a country is shared by every competition: replaced as a whole, in one
    // transaction. Until its end, everyone still finds the former list, and a stop leaves it there.
    safe_w_BeginTransaction();
    safe_w_sql("DELETE FROM LookUpEntries WHERE LueIocCode='$ioc'");
    foreach ($archers as $r) {
        $d = "LueCode="         . StrSafe_DB(isset($r->WaId) ? $r->WaId : $r->Id)
           . ", LueIocCode="    . StrSafe_DB($ioc)
           . ", LueFamilyName=" . StrSafe_DB($r->FamilyName)
           . ", LueName="       . StrSafe_DB($r->GivenName)
           . ", LueSex="        . ($r->Gender === 'M' ? 0 : 1)
           . ", LueClassified=" . (empty($r->Para) ? 0 : 1)
           . ", LueCtrlCode="   . StrSafe_DB(ConvertDateLoc($r->BirthDate))
           . ", LueCountry="    . StrSafe_DB($r->CountryCode)
           . ", LueCoDescr="    . StrSafe_DB($r->CountryName)
           . ", LueCoShort="    . StrSafe_DB($r->ShortCountryName)
           . ", LueNameOrder="  . intval($r->NameOrder)
           . ", LueStatus="     . intval($r->Status)
           . ", LueDefault=1";
        safe_w_sql("INSERT INTO LookUpEntries SET $d ON DUPLICATE KEY UPDATE $d");
        if (($n++ % 100) === 0) { echo '- '; flush(); }
        if ($n % 5000 === 0)    { echo '<br>'; flush(); }
    }
    safe_w_Commit();
    safe_w_sql("UPDATE LookUpPaths SET LupLastUpdate='" . date('Y-m-d H:i:s')
             . "' WHERE LupIocCode='$ioc'");
    echo '<br>';
    _sfa_lic_say(sfa_t('LsImported', number_format($n)));
    _ffta_entriesCheck();
    echo sfa_t('LsStep6'); flush();
}

function _ffta_importTabulated(string $data, bool $force): void {
    // Names and dates of birth: never in a folder of the site, which the web server would hand out.
    $work = tempnam(sys_get_temp_dir(), 'ffta_tab_');
    @chmod($work, 0600);
    file_put_contents($work, $data);

    $fp = @fopen($work, 'r');
    if (!$fp) {
        _sfa_lic_err(sfa_text('LsOpenWork'));
        return;
    }

    $buf = fgets($fp);
    if (!preg_match('/VERSION: [0-9]+\.[0-9]+/', $buf)) {
        fclose($fp); @unlink($work);
        _sfa_lic_err(sfa_text('LsBadVersion')); return;
    }
    [, $ver] = explode(':', $buf);
    if (trim($ver) !== '2.0') {
        fclose($fp); @unlink($work);
        _sfa_lic_err(sfa_text('LsWrongVersion', trim($ver))); return;
    }

    $buf = fgets($fp);
    if (!preg_match('/DATE: \d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $buf)) {
        fclose($fp); @unlink($work);
        _sfa_lic_err(sfa_text('LsBadDate')); return;
    }
    $date = str_replace('DATE: ', '', trim($buf));

    $buf = rtrim(fgets($fp));
    // bytes: an ASCII header of the file
    if (substr($buf, 0, 4) !== 'IOC:') {
        fclose($fp); @unlink($work);
        _sfa_lic_err(sfa_text('LsNoIoc')); return;
    }
    $ioc = preg_replace('/[^A-Z0-9_]/', '', strtoupper(trim(str_replace('IOC:', '', $buf))));
    if (empty($ioc)) $ioc = 'FRA';

    $buf = fgets($fp);
    if (!preg_match('/CLUBS/', $buf)) {
        fclose($fp); @unlink($work);
        _sfa_lic_err(sfa_text('LsNoClubs')); return;
    }

    // The licensees: the first column of the lines after ENTRIES.
    $parts = preg_split('/^ENTRIES\r?$/m', $data, 2);
    preg_match_all('/^([^\t\r\n]+)\t/m', $parts[1] ?? '', $m);
    if (_ffta_refuse(count(array_flip($m[1])), $ioc, $force)) {
        fclose($fp); @unlink($work);
        return;
    }
    unset($parts, $m, $data);

    // Replaced as a whole, in one transaction (see _ffta_importJson()).
    safe_w_BeginTransaction();
    safe_w_sql("DELETE FROM LookUpEntries WHERE LueIocCode='$ioc'");

    $clubs = [];
    while (($buf = fgets($fp)) !== false) {
        // bytes: drops the line feed, one byte
        $buf = substr($buf, 0, -1);
        if ($buf === 'ENTRIES') break;
        $row = explode("\t", $buf);
        $clubs[$row[0]] = [$row[1] ?? '', $row[2] ?? ''];
    }

    _sfa_lic_say(sfa_t('LsStep4'));
    $tpl = "INSERT IGNORE INTO LookUpEntries SET "
         . "LueCode=%s, LueIocCode=" . StrSafe_DB($ioc)
         . ", LueFamilyName=%s, LueName=%s, LueSex=%d, LueCtrlCode=%s"
         . ", LueCountry=%s, LueCoDescr=%s, LueCoShort=%s"
         . ", LueCountry2=%s, LueCoDescr2=%s, LueCoShort2=%s"
         . ", LueDivision=%s, LueStatus=%d, LueStatusValidUntil=%s"
         . ", LueClass=%s, LueSubClass=%s, LueDefault=%s";

    $n = 0;
    while (($buf = fgets($fp)) !== false) {
        $row = explode("\t", rtrim($buf));
        $c1  = $clubs[$row[9]  ?? ''] ?? ['', ''];
        $c2  = $clubs[$row[10] ?? ''] ?? ['', ''];
        for ($i = 11; $i < count($row); $i += 3) {
            safe_w_sql(sprintf($tpl,
                StrSafe_DB($row[0]),
                StrSafe_DB($row[2]), StrSafe_DB($row[3]),
                intval($row[4]), StrSafe_DB($row[5] ?? ''),
                StrSafe_DB($row[9]),
                StrSafe_DB($c1[0]), StrSafe_DB($c1[1] ?: $c1[0]),
                StrSafe_DB($row[10] ?? ''),
                StrSafe_DB($c2[0]), StrSafe_DB($c2[1] ?: $c2[0]),
                StrSafe_DB($row[6]   ?? ''),
                intval($row[7]       ?? 0),
                StrSafe_DB($row[8]   ?? ''),
                StrSafe_DB($row[$i]  ?? ''),
                StrSafe_DB($row[$i+1]?? ''),
                StrSafe_DB($row[$i+2]?? '')
            ));
        }
        if (($n++ % 100) === 0) { echo '- '; flush(); }
        if ($n % 5000 === 0)    { echo '<br>'; flush(); }
    }
    fclose($fp);
    @unlink($work);
    safe_w_Commit();

    safe_w_sql("INSERT INTO LookUpPaths SET LupIocCode='$ioc', LupLastUpdate='$date'"
             . " ON DUPLICATE KEY UPDATE LupLastUpdate='$date'");
    echo '<br>';
    _sfa_lic_say(sfa_t('LsImported', number_format($n)));
    _ffta_entriesCheck();
    echo sfa_t('LsStep6'); flush();
}

function _ffta_entriesCheck(): void {
    if (IsBlocked(BIT_BLOCK_PARTICIPANT)) return;
    _sfa_lic_say(sfa_t('LsStep5'));
    $tid = StrSafe_DB($_SESSION['TourId']);
    $now = date('Y-m-d H:i:s');

    safe_w_sql("UPDATE Entries
        INNER JOIN Tournament ON EnTournament=ToId
        INNER JOIN LookUpEntries ON EnCode=LueCode
            AND LueIocCode=IF(EnIocCode!='',EnIocCode,ToIocCode)
        SET EnTimestamp=IF(EnStatus!=IF(ToWhenTo>LueStatusValidUntil
                AND LueStatusValidUntil<>'0000-00-00',5,LueStatus),'$now',EnTimestamp),
            EnStatus=IF(ToWhenTo>LueStatusValidUntil
                AND LueStatusValidUntil<>'0000-00-00',5,LueStatus),
            EnNameOrder=LueNameOrder, EnClassified=LueClassified
        WHERE EnTournament=$tid
          AND NOT (EnStatus=6 OR EnStatus=7 OR EnStatus=1)");

    safe_w_sql("UPDATE Entries
        INNER JOIN Tournament ON EnTournament=ToId
        INNER JOIN LookUpEntries ON EnCode=LueCode
            AND LueIocCode=IF(EnIocCode!='',EnIocCode,ToIocCode)
            AND EnClass=LueClass
            AND EnDivision=IF(ToIocCode='ITA_i',LueDivision,EnDivision)
        SET EnSubClass=LueSubClass,
            EnTimestamp=IF(EnSubClass=LueSubClass,EnTimestamp,'$now')
        WHERE EnTournament=$tid");

    safe_w_sql("UPDATE Entries
        INNER JOIN LookUpPaths ON EnIocCode=LupIocCode
        SET EnLueTimeStamp=LupLastUpdate
        WHERE EnTournament=$tid");

    $rs = safe_r_SQL("SELECT EnId FROM Entries WHERE EnTournament=$tid");
    while ($r = safe_fetch($rs)) checkAgainstLUE($r->EnId);
}
