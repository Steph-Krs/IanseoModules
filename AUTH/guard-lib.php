<?php
/**
 * guard-lib.php — what a signed-in request goes through before the page runs (called by
 * aut_request_bootstrap): the competition it works on, the owner of a competition it creates, who
 * may delete one, the name of a printout, the file of an import.
 *
 * Including it does nothing. The server console (localhost) keeps the classic ianseo behaviour:
 * only the check of an imported file runs there too.
 */

/* ------------------------------------------------------------------ */
/* Competition of the request                                          */
/* ------------------------------------------------------------------ */

/** Parameters by which the pages of ianseo receive a competition: name => 'id', 'code' or 'any'. */
function aut_tour_params() {
    return array('ToId' => 'id', 'TourId' => 'id', 'CompCode' => 'code', 'ToCode' => 'code', 'TourCode' => 'code', 'Tour' => 'any');
}

/** Codes of the competitions a parameter names: [] when it names none of this server. */
function aut_tour_param_codes($kind, $value) {
    if (!is_scalar($value) || trim((string) $value) === '') return array();
    $value = trim((string) $value);
    $w = array();
    if ($kind !== 'id') $w[] = 'ToCode = ' . StrSafe_DB($value);
    if ($kind !== 'code' && intval($value) > 0) $w[] = 'ToId = ' . intval($value);
    if (!$w) return array();
    $out = array();
    $rs = safe_r_sql("SELECT ToCode FROM Tournament WHERE " . implode(' OR ', $w));
    while ($r = safe_fetch($rs)) $out[] = (string) $r->ToCode;
    return $out;
}

/**
 * An organiser works on the competitions of their rights only (AUTH_COMP), whichever way one
 * comes in: opened in the session, or named by the address. Several pages of the core open the
 * competition they are given before asking for any right.
 *  - the session's competition is closed when it is not theirs, or no longer (a share withdrawn);
 *  - a request naming another one stops here. Common/TourOn.php keeps its own answer.
 * A competition that no longer exists is left to the core: a new import has just replaced it.
 */
function aut_tour_guard($u) {
    if (!empty($_SESSION['AUTH_ROOT'])) return;
    $script = aut_script_rel();
    $tid = intval($_SESSION['TourId'] ?? 0);
    if ($tid > 0) {
        $t = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = $tid"));
        if ($t && !aut_code_allowed($t->ToCode)) {
            aut_log('TOUR_CLOSED', $u->AuUsername . ' ' . $t->ToCode . ' ' . $script);
            EraseTourSession();   // empties the session but the account: the next request puts the rest back
            aut_tour_refuse();
        }
    }
    if (strcasecmp($script, '/Common/TourOn.php') === 0) return;
    foreach (aut_tour_params() as $name => $kind) {
        if (!isset($_REQUEST[$name])) continue;
        $codes = aut_tour_param_codes($kind, $_REQUEST[$name]);
        if (!$codes) continue;
        foreach ($codes as $c) if (aut_code_allowed($c)) continue 2;
        aut_log('TOUR_REFUSED', $u->AuUsername . ' ' . mb_substr($codes[0], 0, 20) . ' ' . $script);
        aut_tour_refuse();
    }
}

/** Is the request a page shown in a window (as opposed to a call made by a script)? */
function aut_is_page_request() {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== '') return false;
    $mode = (string) ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? '');
    if ($mode !== '') return $mode === 'navigate';
    return stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'text/html') !== false;
}

/** Ends a request on a competition the account has no right on: the home page, or a plain refusal. */
function aut_tour_refuse() {
    global $CFG;
    aut_flash_set(aut_t('TourNotYours'));
    if (aut_is_page_request()) {
        CD_redirect($CFG->ROOT_DIR . 'index.php');
        die();
    }
    http_response_code(403);
    JsonOut(array('error' => 1, 'msg' => aut_t('TourNotYours')));
}

/**
 * A competition created by this very request belongs to its author. The core, SYNCHRO_FFTA and the
 * imports ask for the code first (aut_can_use_code → AuthClaim); other modules create one and
 * open it at once: at the end of the request, the open competition is newer than any known at its
 * beginning. Opening an older one without an owner gives nothing: the administrator assigns it.
 *
 * These modules do not ask for the code: when the register still says another owner, it is the one of
 * a deleted competition (aut_can_use_code refuses the code of a living one), and it goes. A
 * competition that the request itself names existed before it: opened, not created.
 */
function aut_created_watch($u, $role, $scope) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || $role === '') return;
    $r = safe_fetch(safe_r_sql("SELECT MAX(ToId) AS Newest FROM Tournament"));
    $newest = intval($r->Newest ?? 0);
    $before = intval($_SESSION['TourId'] ?? 0);
    $user = (string) $u->AuUsername;
    $named = array_intersect_key($_REQUEST, aut_tour_params());
    register_shutdown_function(function () use ($newest, $before, $named, $user, $role, $scope) {
        $tid = intval($_SESSION['TourId'] ?? 0);
        if ($tid <= $newest || $tid === $before) return;
        $t = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = $tid", false, true));
        if (!$t || (string) $t->ToCode === '') return;
        foreach ($named as $name => $value) {
            if (in_array((string) $t->ToCode, aut_tour_param_codes(aut_tour_params()[$name], $value), true)) return;
        }
        $own = safe_fetch(safe_r_sql("SELECT AsOwnerRole, AsOwnerScope FROM AuthShare WHERE AsToCode = " . StrSafe_DB($t->ToCode), false, true));
        if ($own && $own->AsOwnerRole !== '') {
            if (strcasecmp($own->AsOwnerRole, $role) === 0 && strcasecmp($own->AsOwnerScope, $scope) === 0) return;
            aut_code_release($t->ToCode);
        }
        aut_owner_set($t->ToCode, $role, $scope, $user);
        aut_log('COMP_ADOPT', $user . ' ' . $t->ToCode);
    });
}

/** Writes the owner of a competition that has none yet. */
function aut_owner_set($code, $role, $scope, $user) {
    aut_code_last_owner($code);
    // The assignments of an ON DUPLICATE run left to right: AsOwnerRole, which the others read, last.
    safe_w_sql("INSERT INTO AuthShare (AsToCode, AsOwnerRole, AsOwnerScope, AsOwnerUser) VALUES ("
        . StrSafe_DB($code) . "," . StrSafe_DB($role) . "," . StrSafe_DB($scope) . "," . StrSafe_DB($user) . ")
        ON DUPLICATE KEY UPDATE
            AsOwnerScope=IF(AsOwnerRole='', VALUES(AsOwnerScope), AsOwnerScope),
            AsOwnerUser =IF(AsOwnerRole='', VALUES(AsOwnerUser),  AsOwnerUser),
            AsOwnerRole =IF(AsOwnerRole='', VALUES(AsOwnerRole),  AsOwnerRole)");
}

/* ------------------------------------------------------------------ */
/* Deletion of a competition                                           */
/* ------------------------------------------------------------------ */

/**
 * The core lets anyone who may write in a competition delete it: the archers, the scores, and then
 * the code, free for whoever takes it. Here, its owner or the administrator only — neither the
 * invited clubs nor the committees it is shared with — and from the page itself: the core accepts
 * any two identical control codes, so a link received would be enough.
 */
function aut_delete_guard($u, $role, $scope) {
    global $CFG;
    // The file really run, whatever the address looked like (case, doubled slashes, short name).
    $file = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
    if (strcasecmp(basename(realpath($file) ?: $file), 'TourDelete.php') !== 0) return;
    $t = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = " . intval($_SESSION['TourId'] ?? 0)));
    if (!$t) return;
    $own = !empty($_SESSION['AUTH_ROOT']) || aut_code_status($t->ToCode, $role, $scope) === 'own';
    // The core's own test: with it, the competition goes.
    $typed = $_REQUEST['InputCode'] ?? '';
    $sent = is_string($typed) && preg_match('/^[0-9A-F]{8}$/i', $typed) && $typed === ($_REQUEST['CtrlCode'] ?? '');
    if ($own && !$sent) return;
    if ($own && aut_same_site()) {
        aut_log('COMP_DELETE', $u->AuUsername . ' ' . $t->ToCode);
        return;
    }
    aut_log('COMP_DELETE_BLOCK', $u->AuUsername . ' ' . $t->ToCode);
    aut_flash_set(aut_t($own ? 'DeleteFromPage' : 'DeleteOwnerOnly'));
    CD_redirect($CFG->ROOT_DIR . 'Main.php');
    die();
}

/** Does the request come from a page of this server? Judged on what the browser says, when it says it. */
function aut_same_site() {
    $site = (string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '');
    if ($site !== '') return $site === 'same-origin';
    $from = parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_HOST);
    $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    return is_string($from) && is_string($host) && strcasecmp($from, $host) === 0;
}

/* ------------------------------------------------------------------ */
/* Name of a printout                                                  */
/* ------------------------------------------------------------------ */

/**
 * The printouts of the core take from the address the name of their file (ToFitarco) and what to
 * do with it (Dest). On a shared server a printout is shown or downloaded, never written: the name
 * loses its folder and ends in .pdf, Dest is one of the three that send it. The lists and the
 * results file, which only know how to write, lose the name: they are then downloaded. The one
 * use the core has of it, its temporary folder (Tournament/ExportAndSend.php), goes on.
 */
function aut_output_guard() {
    global $CFG;
    if (!isset($_REQUEST['ToFitarco']) && !isset($_REQUEST['Dest'])) return;
    $name = $_REQUEST['ToFitarco'] ?? null;
    $file = is_string($name) ? basename(str_replace('\\', '/', $name)) : '';
    $file = trim(preg_replace('/[^\w.\-]+/u', '_', $file), '.');
    if (is_string($name) && preg_match('/^[\w\-]+\.(pdf|lst|asc)$/', $file)) {
        $dir = realpath(dirname($name));
        if ($dir !== false && $dir === realpath($CFG->DOCUMENT_PATH . 'Tournament/TmpDownload')) return;
    }
    $writer = preg_match('~/(LST_Individual|LST_Team|ExportASC)\.php$~i', aut_script_rel());
    if ($name !== null) {
        if ($file === '' || $writer) $file = null;
        elseif (!preg_match('/\.pdf$/i', $file)) $file .= '.pdf';
    } else {
        $file = null;
    }
    $dest = $_REQUEST['Dest'] ?? null;
    if ($dest !== null && !in_array($dest, array('D', 'I', 'S'), true)) $dest = 'D';
    aut_request_put('ToFitarco', $file);
    aut_request_put('Dest', $dest);
}

/** Replaces a parameter wherever the page may read it; null removes it. */
function aut_request_put($name, $value) {
    if ($value === null) {
        unset($_REQUEST[$name], $_GET[$name], $_POST[$name]);
        return;
    }
    $_REQUEST[$name] = $value;
    if (isset($_GET[$name])) $_GET[$name] = $value;
    if (isset($_POST[$name])) $_POST[$name] = $value;
}
