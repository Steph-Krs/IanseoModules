<?php
/**
 * isk-lib.php — the scoring phones (ISK) on a server shared by several organisers.
 *
 * ianseo keeps ONE list of phones for the whole server (table IskDevices): its "Devices" screen
 * shows, takes and deletes them all, whoever they belong to. Here each competition has its own:
 *  - a phone belongs to the competition whose QR code it scanned last. Only the accounts of that
 *    competition see it and act on it, the administrator included (aut_isk_devices_guard);
 *  - a phone arriving from another competition in ISK Pro comes without its former target: it
 *    writes no score before the organiser has given it one (aut_isk_handshake);
 *  - the administrator opens ISK Pro to every organiser of the server, or to none (page
 *    admin/modules.php, aut_isk_pro_set). ISK Live stays closed: on an online server, ianseo
 *    revoked the licences of its socket server. A competition found in a closed mode goes back
 *    to Lite (aut_isk_enforce).
 * The server console (localhost) keeps ianseo as it is, Live included.
 *
 * Definitions only. aut_isk_handshake() runs from gate.php, before the session and the database
 * functions of ianseo exist: it uses nothing else of AUTH.
 */

/** Values of ToOptions['UseApi'], which the phones and the menus read (Api/ISK-NG/config_defines.php). */
const AUT_ISK_LITE = 11;
const AUT_ISK_PRO  = 12;
const AUT_ISK_LIVE = 13;

/* ------------------------------------------------------------------ */
/* Which modes are open on this server                                  */
/* ------------------------------------------------------------------ */

/** Is ISK Pro open on this server, to every organiser? Closed until the administrator opens it. */
function aut_isk_pro_open()
{
    // No default given to GetParameter(): it would write it.
    return GetParameter('AutIskPro', false, '') === '1';
}

/**
 * Opens ISK Pro to every organiser, or closes it to all.
 * @return bool False when it cannot be opened: without the block of Common/DebugOverrides.php, a
 *              phone would keep the target it had in another competition.
 */
function aut_isk_pro_set($on)
{
    require_once __DIR__ . '/modules-lib.php';
    if ($on && !(aut_gate_install(true) && aut_gate_ready())) return false;
    SetParameter('AutIskPro', $on ? '1' : '0');
    aut_log('ISK_PRO_SET', mb_substr(($_SESSION['AUTH_User'] ?? '') . ' ' . ($on ? 'on' : 'off'), 0, 64));
    if (!$on) {
        // The phones stop at once, without waiting for someone to open each competition.
        $tours = array();
        $q = safe_r_sql("SELECT ToId FROM Tournament WHERE ToOptions LIKE '%UseApi%'");
        while ($r = safe_fetch($q)) $tours[] = $r->ToId;
        foreach ($tours as $tour) if (intval(aut_isk_options($tour)['UseApi'] ?? 0) === AUT_ISK_PRO) aut_isk_to_lite($tour);
    }
    aut_gate_install(aut_gate_needed());
    return true;
}

/** Modes closed on this server. */
function aut_isk_blocked_modes()
{
    return aut_isk_pro_open() ? array('ng-live') : array('ng-pro', 'ng-live');
}

/** Removes the forbidden modes from an $IskType list (key => label). */
function aut_isk_filter($iskType)
{
    if (!is_array($iskType)) return $iskType;
    foreach (aut_isk_blocked_modes() as $m) unset($iskType[$m]);
    return $iskType;
}

/** Options of a competition (Tournament.ToOptions), read from the database. */
function aut_isk_options($tourId)
{
    $r = safe_fetch(safe_r_sql("SELECT ToOptions FROM Tournament WHERE ToId=" . intval($tourId)));
    $options = $r && $r->ToOptions ? @unserialize($r->ToOptions) : array();
    return is_array($options) ? $options : array();
}

/**
 * Puts a competition back to ISK Lite, in the two places ianseo keeps the mode: the one its
 * competition page shows and the one the phones and the menus read. Not Set_Tournament_Option(),
 * which would copy the options of that competition into the session, even with another one open.
 */
function aut_isk_to_lite($tourId)
{
    $tourId = intval($tourId);
    $options = aut_isk_options($tourId);
    $options['UseApi'] = AUT_ISK_LITE;
    safe_w_sql("UPDATE Tournament SET ToOptions=" . StrSafe_DB(serialize($options)) . " WHERE ToId=$tourId");
    if (intval($_SESSION['TourId'] ?? 0) === $tourId) $_SESSION['UseApi'] = AUT_ISK_LITE;
    setModuleParameter('ISK-NG', 'Mode', 'ng-lite', $tourId);
}

/**
 * The open competition is in a mode closed on this server (imported so, or chosen before Pro was
 * closed): back to Lite, and the organiser is told. The mode is in the session, which ianseo
 * reads again from the database on every page: a query only for a competition in Pro.
 */
function aut_isk_enforce()
{
    $mode = intval($_SESSION['UseApi'] ?? 0);
    if ($mode !== AUT_ISK_PRO && $mode !== AUT_ISK_LIVE) return false;
    if ($mode === AUT_ISK_PRO && aut_isk_pro_open()) return false;
    // Right after a creation, the session still has the mode of the competition open before.
    if (intval(aut_isk_options($_SESSION['TourId'])['UseApi'] ?? 0) !== $mode) return false;
    aut_isk_to_lite($_SESSION['TourId']);
    $name = $mode === AUT_ISK_PRO ? 'Pro' : 'Live';
    aut_log('ISK_DOWNGRADE', 'tour=' . intval($_SESSION['TourId']) . ' from=' . $name);
    // A message already waiting (an import refused) is not replaced.
    if (($_SESSION['AUT_Flash'] ?? '') === '') aut_flash_set(aut_t('IskDowngraded', $name));
    return true;
}

/* ------------------------------------------------------------------ */
/* ianseo's screens                                                     */
/* ------------------------------------------------------------------ */

/** Called by the request bootstrap, before the code of the page. Never on the server console. */
function aut_isk_guard()
{
    if (intval($_SESSION['TourId'] ?? 0) <= 0) return;
    if (!aut_imp_get()) aut_isk_enforce();   // an observation writes nothing
    aut_isk_devices_guard(intval($_SESSION['TourId']));
}

/** ianseo's "Devices" screen and its data, limited to the phones of the open competition. */
function aut_isk_devices_guard($tour)
{
    $script = mb_strtolower(aut_script_rel());
    if ($script === '/api/isk-ng/devices.php') {
        aut_isk_devices_page($tour);
    } elseif ($script === '/api/isk-ng/devices-action.php') {
        aut_isk_devices_data($tour);
    }
}

/** The three functions of the page that work on the whole table: export, delete all, import. */
function aut_isk_devices_page($tour)
{
    global $CFG;
    $import = !empty($_FILES['devices']);
    if (!isset($_REQUEST['export']) && !isset($_REQUEST['delete']) && !$import) return;
    // ianseo sends these two cases away itself.
    if (intval($_SESSION['UseApi'] ?? 0) !== AUT_ISK_PRO || !hasFullACL(AclISKServer, 'iskManagement', AclReadWrite)) return;

    if (isset($_REQUEST['export'])) {
        $list = array();
        $q = safe_r_sql("SELECT IskDvDevice, IskDvGroup, IskDvVersion, IskDvAppVersion, IskDvCode, IskDvTarget, IskDvTargetReq, IskDvAuthRequest, IskDvProActive
            FROM IskDevices WHERE IskDvTournament=$tour");
        while ($r = safe_fetch($q)) $list[] = $r;
        if ($list) {
            JsonOut($list, false, 'Content-disposition: attachment; filename=devices-' . $_SESSION['TourCode'] . '-'
                . $_SERVER['SERVER_NAME'] . '-' . date('Ymd\THis') . '.json');
        }
    } elseif (isset($_REQUEST['delete'])) {
        safe_w_sql("DELETE FROM IskDevices WHERE IskDvTournament=$tour");
    } else {
        // The file names the phones, and even the columns to write: it could take those of others.
        aut_flash_set(aut_t('IskNoImport'));
    }
    CD_redirect($CFG->ROOT_DIR . 'Api/ISK-NG/Devices.php');
    die();
}

/**
 * The data of the screen, called by its script every few seconds and at each click. The core acts on
 * any phone it is given, checks the mode nowhere, and lists the whole server.
 */
function aut_isk_devices_data($tour)
{
    // The screen exists in Pro only; its data answered in Lite too.
    if (intval($_SESSION['UseApi'] ?? 0) !== AUT_ISK_PRO) JsonOut(array('error' => true));

    // Phones this session has released (green dot of the screen) and nobody has taken since: still
    // shown, so that a wrong click can be undone.
    $free = array();
    foreach (aut_isk_devices_of(0, (array) ($_SESSION['AUT_IskFreed'] ?? array())) as $id) $free[$id] = true;

    $asked = array();
    foreach (array_merge(array($_REQUEST['deviceId'] ?? ''), array_values((array) ($_REQUEST['deviceList'] ?? array()))) as $id) {
        if ($id === '') continue;
        // Stricter than the core, whose test lets a final line feed through.
        if (!is_string($id) || !preg_match('/\A[0-9A-Z\-]+\z/i', $id)) JsonOut(array('error' => true));
        $asked[] = $id;
    }
    foreach (aut_isk_devices_of(null, $asked) as $id => $row) {
        if ($row === $tour) continue;
        if ($row !== 0 || !isset($free[$id])) JsonOut(array('error' => true));
    }
    if (($_REQUEST['Action'] ?? '') === 'tCompetition') {
        foreach (array_keys(aut_isk_devices_of(null, $asked)) as $id) $free[$id] = true;
        $_SESSION['AUT_IskFreed'] = array_map('strval', array_keys($free));
    }

    // Objects, not arrays: an empty {} must not come back as [].
    ob_start(function ($out) use ($free) {
        $data = json_decode($out);
        if (!is_object($data)) {
            $out = '{"error":true}';   // unreadable: nothing rather than everything
        } elseif (isset($data->Devices)) {
            $groups = array();
            $data->Devices = array_values(array_filter((array) $data->Devices, function ($d) use ($free, &$groups) {
                if (empty($d->tTourId) && !isset($free[$d->tDevice])) return false;
                return $groups[$d->tGId] = true;
            }));
            $data->Groups = array_values(array_filter((array) ($data->Groups ?? array()), function ($g) use ($groups) {
                return isset($groups[$g->gId]);
            }));
            $out = json_encode($data);
        }
        header('Content-Length: ' . strlen($out));   // bytes: HTTP header
        return $out;
    });
}

/**
 * Among these phones, those of a competition (0: attached to none) as a list of ids; with null, all
 * those the server knows, as id => competition.
 */
function aut_isk_devices_of($tour, array $ids)
{
    if (!$ids) return array();
    $q = safe_r_sql("SELECT IskDvDevice, IskDvTournament FROM IskDevices
        WHERE IskDvDevice IN (" . implode(',', array_map('StrSafe_DB', $ids)) . ")" . ($tour === null ? '' : ' AND IskDvTournament=' . intval($tour)));
    $out = array();
    while ($r = safe_fetch($q)) {
        if ($tour === null) $out[$r->IskDvDevice] = intval($r->IskDvTournament); else $out[] = $r->IskDvDevice;
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/* The phones' own calls (Api/ISK-NG/index.php)                         */
/* ------------------------------------------------------------------ */

/** The requests of a call, read the way the core does. */
function aut_isk_requests($body, $field)
{
    $data = json_decode((string) $body);
    if (isset($data->requests)) {
        $data = $data->requests;
    } elseif ($data === null && is_string($field)) {
        $data = json_decode($field);
    } else {
        return array();
    }
    return array_values(array_filter(is_array($data) ? $data : array($data), 'is_object'));
}

/**
 * The scans in ISK Pro of a call: [['device', 'code', 'pin' (null: none given)]…]. Null when the same
 * call also sends a phone somewhere else, which the app never does: a target could come along.
 */
function aut_isk_scans(array $requests)
{
    $scans = array();
    $codes = array();
    $moves = false;
    foreach ($requests as $req) {
        // The core makes a file name of it.
        $action = is_string($req->action ?? null) ? mb_strtolower(basename(str_replace('\\', '/', $req->action))) : '';
        if ($action === 'manual') $moves = true;
        if ($action !== 'handshake') continue;
        $target = explode('|', is_scalar($req->tournament ?? null) ? (string) $req->tournament : '', 2);
        $code = trim($target[0]);
        $codes[mb_strtolower($code)] = true;
        if (intval($req->iskType ?? 0) !== AUT_ISK_PRO || $code === '' || !is_scalar($req->uuid ?? null)) continue;
        $scans[] = array('device' => (string) $req->uuid, 'code' => $code, 'pin' => $target[1] ?? null);
    }
    return $scans && ($moves || count($codes) > 1) ? null : $scans;
}

/**
 * Before the core attaches a phone to another competition: takes away the target and the group it had
 * in the former one. The core forgets them in Lite, not in Pro, where scanning the code twice was then
 * enough to score on the target of the same number, without the organiser.
 * Only when the core is about to accept the scan: refused, the phone stays where it is, untouched.
 */
function aut_isk_handshake()
{
    global $CFG;
    $scans = aut_isk_scans(aut_isk_requests(@file_get_contents('php://input'), $_REQUEST['requests'] ?? null));
    if ($scans === null) {
        // JsonOut() of the core is not loaded yet.
        header('Access-Control-Allow-Origin: *');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => true, 'errorMsg' => 'Validation failed', 'responses' => array()));
        exit;
    }
    if (!$scans) return;
    // A connection of its own: those of the core are opened after this file.
    $db = @mysqli_connect($CFG->W_HOST, $CFG->W_USER, $CFG->W_PASS, $CFG->DB_NAME);
    if (!$db) return;
    mysqli_set_charset($db, 'utf8');   // the core's, for the same comparisons
    foreach ($scans as $scan) aut_isk_forget_target($db, $scan);
    mysqli_close($db);
}

/** One scan: the conditions of index.php and v1/handshake.php of the core, then the reset. */
function aut_isk_forget_target($db, array $scan)
{
    $str = function ($s) use ($db) { return "'" . mysqli_real_escape_string($db, $s) . "'"; };
    $q = mysqli_query($db, "SELECT ToId, ToOptions, MpValue FROM Tournament
        LEFT JOIN ModulesParameters ON MpTournament=ToId AND MpModule='ISK-NG' AND MpParameter='ServerUrlPin'
        WHERE ToCode=" . $str($scan['code']));
    $r = $q ? mysqli_fetch_object($q) : null;
    if (!$r) return;
    $options = @unserialize((string) $r->ToOptions, array('allowed_classes' => false));
    if (intval($options['UseApi'] ?? 0) !== AUT_ISK_PRO) return;
    if ($scan['pin'] !== null) {
        if ($r->MpValue === null) return;
        $pin = @unserialize($r->MpValue, array('allowed_classes' => false));
        if ($scan['pin'] != ($pin === false ? $r->MpValue : $pin)) return;
    }
    mysqli_query($db, "UPDATE IskDevices SET IskDvTarget='', IskDvTargetReq='', IskDvGroup=0, IskDvAuthRequest=0, IskDvProActive=0
        WHERE IskDvDevice=" . $str($scan['device']) . " AND IskDvTournament!=" . intval($r->ToId));
}
