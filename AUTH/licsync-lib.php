<?php
/**
 * AUTH module — import of the FFTA licensee file (parametres_ianseo.ffta) into LookUpEntries.
 *
 * Shared by cron/sync-licences.php (night and morning runs) and the "Update now" button of
 * admin/config.php: same sign-in with the service account, same lock, same 90 % rule, same
 * statuses of the registrations, same journal lines. Import flow taken from the existing French
 * integration (FFTAAjax.php).
 *
 * Loaded only by those two callers: never from menu.php.
 */

require_once(__DIR__ . '/lib.php');
require_once(dirname(__DIR__, 3) . '/Common/Fun_FormatText.inc.php');
require_once(dirname(__DIR__, 3) . '/Common/Fun_Various.inc.php');
require_once(dirname(__DIR__, 3) . '/Common/Lib/Fun_DateTime.inc.php');

/** Stop of a run, with its result (fail / skip). */
class AutLicSyncStop extends Exception
{
    public $status;

    public function __construct($status, $msg)
    {
        parent::__construct($msg);
        $this->status = $status;
    }
}

/** True when the FFTA file is to be loaded automatically: box of the server settings page. */
function aut_licsync_enabled()
{
    $steps = (aut_local_config()['maintenance'] ?? array())['steps'] ?? array();
    return !is_array($steps) || !array_key_exists('licences', $steps) || !empty($steps['licences']);
}

/**
 * One synchronisation. $ifNew: morning run (see cron/sync-licences.php). $say(string) receives the
 * progress lines (English, as every command line journal). $user / $ip: the AuthLog entries. $force:
 * a file far shorter than the list in place is taken all the same (button of the settings page).
 * Returns ['status' => ok | warn | skip | fail | none, 'msg' => text]; none = nothing to do (morning
 * run before the publication, file of the day already in, or unchanged since the last import).
 */
function aut_licsync_run($ifNew, $say, $user = 'cron', $ip = 'cli', $force = false)
{
    $lock = fopen(__DIR__ . '/cron/.sync.lock', 'c');
    try {
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new AutLicSyncStop('fail', 'a synchronisation is already running.');
        }
        return aut_licsync_body($ifNew, $say, $user, $ip, $force);
    } catch (AutLicSyncStop $e) {
        if ($e->status === 'skip') {
            // Officers' space under maintenance: NOT a failure of the sync. Distinct log entry, no
            // needless alarm: the file of the day before stays in the database.
            $say('POSTPONED: ' . $e->getMessage());
            aut_log('LICSYNC_SKIP', $user, $ip);
            aut_job_log('licences', 'skip', 'JbLicSkip', $e->getMessage());
        } elseif ($e->status === 'short') {
            // The list in place stays: a short file would close the sign-in and the registration to
            // every archer missing from it.
            $say('REFUSED: ' . $e->getMessage());
            aut_log('LICSYNC_SHRINK', $user, $ip);
            aut_job_log('licences', 'fail', 'JbLicRefused', $GLOBALS['AUT_LIC_SHORT'] ?? array('n' => 0, 'b' => 0));
            return array('status' => 'fail', 'msg' => $e->getMessage());
        } else {
            $say('ERROR: ' . $e->getMessage());
            aut_log('LICSYNC_FAIL', $user, $ip);
            aut_job_log('licences', 'fail', 'JbLicFail', $e->getMessage());
        }
        return array('status' => $e->status, 'msg' => $e->getMessage());
    } finally {
        if ($lock) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}

function aut_licsync_body($ifNew, $say, $user, $ip, $force)
{
    // Hour the federation publishes its file of the day (local time of the server).
    $publishAt = (string) (aut_local_config()['licsync']['publish_at'] ?? '08:00');
    if (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $publishAt)) $publishAt = '08:00';
    $todayFile = aut_log_time('Y-m-d') . ' ' . $publishAt . ':00';   // the file of today, once published

    // Morning run: the file of the day is already in, or not published yet → nothing, silently.
    if ($ifNew) {
        if (aut_log_time('Y-m-d H:i:s') < $todayFile) return array('status' => 'none', 'msg' => '');
        if ((string) GetParameter('AutLicAt', false, '') >= $todayFile) return array('status' => 'none', 'msg' => '');
    }

    /* ---- Credentials of the service account ---- */
    $cfg = aut_local_config()['licsync'] ?? array();
    $username = $cfg['username'] ?? '';
    $password = $cfg['password'] ?? '';
    $otp      = $cfg['otp'] ?? '';
    $otpKey   = preg_replace('/[^A-Za-z2-7]/', '', (string) ($cfg['otp_secret'] ?? ''));
    if ($username === '' || $password === '') {
        throw new AutLicSyncStop('fail', 'credentials missing from config.local.json ("licsync" key).');
    }
    if ($otpKey !== '') {
        // The sign-in takes a few seconds: never start it at the very end of a 30 s step.
        if (time() % 30 > 22) sleep(31 - time() % 30);
        $otp = aut_totp_code($otpKey, intdiv(time(), 30));
    }

    /* ---- Sign-in + download ---- */
    $say('Signing in to the FFTA officers\' space…');
    $landing = '';
    $error = '';
    $errCode = '';
    $ckOut = null;
    $ch = aut_ffta_curl_login($username, $password, $otp, $landing, $error, $ckOut, $errCode);
    $password = '';
    $otp = '';
    if (!$ch) {
        if ($errCode === 'OUTAGE' || $errCode === 'NETWORK') throw new AutLicSyncStop('skip', $error);
        if ($errCode === 'MFA_NEEDED') $error .= ' Add "otp_secret" to the "licsync" key of config.local.json.';
        if ($errCode === 'MFA_BAD_CODE' && $otpKey !== '') $error .= ' Check "otp_secret" and the server clock (NTP).';
        throw new AutLicSyncStop('fail', $error);
    }

    $say('Signed in. Downloading parametres_ianseo.ffta…');
    curl_setopt_array($ch, array(
        CURLOPT_URL     => AUT_FFTA_BASE . '/ianseo/download/parametres_ianseo.ffta',
        CURLOPT_HTTPGET => true,
        CURLOPT_TIMEOUT => 120,
    ));
    $data = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);

    if (strpos($finalUrl, '/login') !== false) {
        throw new AutLicSyncStop('fail', 'session expired during the download (MFA on the service account without "otp_secret"?).');
    }
    if (!$data || $http !== 200) throw new AutLicSyncStop('fail', "download failed (HTTP $http).");
    // bytes: the size of a download
    $say('File received (' . number_format(strlen($data)) . ' bytes).');

    if ($u = @gzuncompress($data)) $data = $u;
    return aut_licsync_take($data, $ifNew, $say, $user, $ip, $force);
}

/** The file received: checked, loaded, then the statuses of the registrations (aut_licsync_run). */
function aut_licsync_take($data, $ifNew, $say, $user, $ip, $force)
{
    // The same file as the last one imported: the federation has not published a new one yet.
    $hash = md5($data);
    $same = $hash === (string) GetParameter('AutLicHash', false, '');
    if ($same && $ifNew) {
        $say('File unchanged since the last import: the federation has not published today\'s file yet.');
        return array('status' => 'none', 'msg' => '');
    }

    /* ---- Import (JSON or tab-separated 2.0 formats, as the FR set) ---- */
    $licCount = function () {
        $r = safe_fetch(safe_r_sql("SELECT COUNT(DISTINCT LueCode) AS n FROM LookUpEntries WHERE LueIocCode = 'FRA'"));
        return $r ? intval($r->n) : 0;
    };
    $before = $licCount();
    if ($same) {
        // Nothing new to import: the verdict on the file stays the one of its import.
        unset($data);
        $say('File unchanged since the last import: import skipped, statuses checked.');
        $after = $before;
        $fileOk = (string) GetParameter('AutLicFileOk', false, '') === '1';
    } else {
        $archers = json_decode($data);
        // Counted BEFORE anything is erased: an answer that can be read may still be cut short, or be
        // a message instead of the list. Under 90 % of the licensees in place, the list stays.
        $got = $archers !== null ? lic_count_json($archers) : lic_count_tabulated($data);
        if ($got === 0) throw new AutLicSyncStop('fail', 'no licensee in the file received.');
        if (!$force && $got < 0.9 * $before) {
            SetParameter('AutLicShort', (string) $got);
            $GLOBALS['AUT_LIC_SHORT'] = array('n' => $got, 'b' => $before);
            throw new AutLicSyncStop('short', "$got licensees in the file against $before in place: the list in place is kept.");
        }
        if ($archers !== null) {
            $n = lic_import_json($archers);
        } else {
            $n = lic_import_tabulated($data);
        }
        unset($data, $archers);
        $say(number_format($n) . ' licensees imported into LookUpEntries.');

        // The file is the licence: an archer missing from it has none today. A short file taken on
        // the administrator's word ($force) is not believed on that point the same day: it would suspend
        // registrations by the hundred (booking/lib/licences.php, licence-lib.php read this verdict).
        $after = $licCount();
        $fileOk = $after > 0 && ($before === 0 || $after >= 0.9 * $before);
        SetParameter('AutLicFileOk', $fileOk ? '1' : '0');
        SetParameter('AutLicShort', '');
        SetParameter('AutLicHash', $hash);
        // A file believed: the morning runs stop for today. A file cut short: they go on trying,
        // the federation may put a complete one back.
        if ($fileOk) SetParameter('AutLicAt', aut_log_time('Y-m-d H:i:s'));
        if (!$fileOk) {
            $say("WARNING: $after licensees against $before the day before: missing licences are not acted upon.");
            aut_log('LICSYNC_SHRINK', $user, $ip);
        }
    }

    /* ---- Update of the statuses for the competitions not over yet ---- */
    require_once(__DIR__ . '/booking/lib/licences.php');
    require_once(__DIR__ . '/booking/lib/clubmoves.php');
    bk_schema();   // lic_entries_check reads BookingRegistrations
    // Same state as the command line: no competition open (checkAgainstLUE reads ISORIS, the
    // registration swaps the competition session). The page's session comes back afterwards,
    // fatal error included.
    $saved = isset($_SESSION) && is_array($_SESSION) ? $_SESSION : array();
    $done = false;
    register_shutdown_function(function () use ($saved, &$done) {
        if (!$done) $_SESSION = $saved;
    });
    $_SESSION = array();
    $nComp = 0;
    $nHeld = 0;
    try {
        $q = safe_r_sql("SELECT ToId, ToCode, ToWhenTo >= CURDATE() AS NotOver FROM Tournament
            WHERE ToWhenTo >= DATE_SUB(CURDATE(), INTERVAL 2 DAY)");
        while ($t = safe_fetch($q)) {
            $nComp++;
            // First club of the file (competitions not started): before the statuses, so that the
            // comparison with the file below finds the club up to date.
            if ($fileOk && intval($t->NotOver)) {
                $cm = bk_club_daily($t->ToId);
                if ($cm['moved'] || $cm['held'] || $cm['cancelled'] || $cm['check']) {
                    $say("Clubs of {$t->ToCode}: {$cm['moved']} changed, {$cm['held']} suspended, {$cm['cancelled']} cancelled, "
                        . "{$cm['check']} to check, {$cm['refunds']} refund(s) to the old club.");
                }
            }
            lic_entries_check($t->ToId);
            $say("Statuses updated: {$t->ToCode}");
            // Licences missing from the file (competitions not started, FFTA numbers only).
            if ($fileOk && intval($t->NotOver)) {
                $res = bk_licence_daily($t->ToId);
                $nHeld += $res['suspended'];
                if ($res['suspended'] || $res['status'] || $res['back']) {
                    $say("Licences of {$t->ToCode}: {$res['suspended']} registration(s) suspended, "
                        . "{$res['status']} status set, {$res['back']} licence(s) back.");
                }
            }
        }
    } finally {
        $_SESSION = $saved;
        $done = true;
    }

    aut_log('LICSYNC_OK', $user, $ip);
    aut_job_log('licences', $fileOk ? 'ok' : 'warn', $fileOk ? 'JbLicOk' : 'JbLicShrink',
        array('n' => $after, 'b' => $before, 'c' => $nComp, 'h' => $nHeld));
    return array('status' => $fileOk ? 'ok' : 'warn', 'msg' => '');
}

/** Licensees of the JSON file: how many different licences, 0 when it is not a list of them. */
function lic_count_json($archers)
{
    if (!is_array($archers)) return 0;
    $seen = array();
    foreach ($archers as $r) {
        if (is_object($r) && isset($r->FamilyName) && (isset($r->WaId) || isset($r->Id))) $seen[(string) (isset($r->WaId) ? $r->WaId : $r->Id)] = true;
    }
    return count($seen);
}

/** The same for the tab-separated format: the first column of the lines after ENTRIES. */
function lic_count_tabulated($data)
{
    $parts = preg_split('/^ENTRIES\r?$/m', (string) $data, 2);
    if (count($parts) < 2 || !preg_match_all('/^([^\t\r\n]+)\t/m', $parts[1], $m)) return 0;
    return count(array_flip($m[1]));
}

function lic_import_json($archers)
{
    $ioc = 'FRA';
    // DELETE inside the transaction: until the COMMIT, a search sees the former list, complete
    // (InnoDB). Run before it, it left the list empty for the ~40 s of the import, which is why
    // the nightly maintenance used to close the site for it.
    safe_w_BeginTransaction();
    safe_w_sql("DELETE FROM LookUpEntries WHERE LueIocCode='$ioc'");
    $n = 0;
    foreach ($archers as $r) {
        $d = "LueCode="         . StrSafe_DB(isset($r->WaId) ? $r->WaId : $r->Id)
           . ", LueIocCode="    . StrSafe_DB($ioc)
           . ", LueFamilyName=" . StrSafe_DB($r->FamilyName)
           . ", LueName="       . StrSafe_DB($r->GivenName)
           . ", LueSex="        . ($r->Gender === 'M' ? 0 : 1)
           . ", LueClassified=" . (empty($r->Para) ? 0 : 1)
           . ", LueCtrlCode='"  . ConvertDateLoc($r->BirthDate) . "'"
           . ", LueCountry="    . StrSafe_DB($r->CountryCode)
           . ", LueCoDescr="    . StrSafe_DB($r->CountryName)
           . ", LueCoShort="    . StrSafe_DB($r->ShortCountryName)
           . ", LueNameOrder="  . intval($r->NameOrder)
           . ", LueStatus="     . intval($r->Status)
           . ", LueDefault=1";
        safe_w_sql("INSERT INTO LookUpEntries SET $d ON DUPLICATE KEY UPDATE $d");
        $n++;
    }
    safe_w_Commit();
    safe_w_sql("UPDATE LookUpPaths SET LupLastUpdate='" . date('Y-m-d H:i:s') . "' WHERE LupIocCode='$ioc'");
    return $n;
}

function lic_import_tabulated($data)
{
    $work = tempnam(sys_get_temp_dir(), 'lic_');
    file_put_contents($work, $data);
    $fp = fopen($work, 'r');
    if (!$fp) { @unlink($work); throw new AutLicSyncStop('fail', 'working file cannot be read.'); }
    $bad = function ($msg) use ($fp, $work) {
        fclose($fp);
        @unlink($work);
        return new AutLicSyncStop('fail', $msg);
    };

    $buf = fgets($fp);
    if (!preg_match('/VERSION: [0-9]+\.[0-9]+/', $buf)) throw $bad('invalid format (VERSION).');
    list(, $ver) = explode(':', $buf);
    if (trim($ver) !== '2.0') throw $bad('incompatible format version: ' . trim($ver));

    $buf = fgets($fp);
    if (!preg_match('/DATE: \d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $buf)) throw $bad('invalid date.');
    $date = str_replace('DATE: ', '', trim($buf));

    $buf = rtrim(fgets($fp));
    // bytes: an ASCII header of the federation file
    if (substr($buf, 0, 4) !== 'IOC:') throw $bad('IOC code missing.');
    $ioc = preg_replace('/[^A-Z0-9_]/', '', strtoupper(trim(str_replace('IOC:', '', $buf))));
    if (empty($ioc)) $ioc = 'FRA';

    $buf = fgets($fp);
    if (!preg_match('/CLUBS/', $buf)) throw $bad('CLUBS section missing.');

    // Inside the transaction, as in lic_import_json().
    safe_w_BeginTransaction();
    safe_w_sql("DELETE FROM LookUpEntries WHERE LueIocCode='$ioc'");

    $clubs = array();
    while (($buf = fgets($fp)) !== false) {
        // bytes: removes the line feed
        $buf = substr($buf, 0, -1);
        if ($buf === 'ENTRIES') break;
        $row = explode("\t", $buf);
        $clubs[$row[0]] = array($row[1] ?? '', $row[2] ?? '');
    }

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
        $c1  = $clubs[$row[9]  ?? ''] ?? array('', '');
        $c2  = $clubs[$row[10] ?? ''] ?? array('', '');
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
                StrSafe_DB($row[$i+1] ?? ''),
                StrSafe_DB($row[$i+2] ?? '')
            ));
        }
        $n++;
    }
    fclose($fp);
    @unlink($work);
    safe_w_Commit();

    safe_w_sql("INSERT INTO LookUpPaths SET LupIocCode='$ioc', LupLastUpdate='$date'"
             . " ON DUPLICATE KEY UPDATE LupLastUpdate='$date'");
    return $n;
}

/**
 * Passes the licence statuses on to the registrations of a competition. Left alone: 1 (written
 * by the online registration, until the check-in desk), 6, 7 and 8 — decisions of the organiser
 * or of the check-in desk (AUTH/shop/lib/desk.php), which the file of the night must not undo.
 * Left alone too: the online registrations SUSPENDED (licence or club, BrLicHold), which
 * booking/lib/licences.php puts back. On the day of the competition nothing puts them back (the
 * organiser is told): the status 0 written here would read as "checked in by the desk".
 */
function lic_entries_check($tid)
{
    $tid = intval($tid);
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
          AND NOT (EnStatus=6 OR EnStatus=7 OR EnStatus=1 OR EnStatus=8)
          AND EnId NOT IN (SELECT BrEnId FROM BookingRegistrations WHERE BrTournament=$tid AND BrLicHold IS NOT NULL)");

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
