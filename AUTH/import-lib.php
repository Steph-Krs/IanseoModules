<?php
/**
 * import-lib.php — the file of a competition (.ianseo), checked BEFORE ianseo reads it, then
 * imported with a way back.
 *
 * The core trusts the file: it rebuilds whatever it holds, writes the names of its columns into
 * the queries, and deletes the competition of the same code before writing the new one. Here the
 * file is read without any class, its version, tables, columns and values are compared to this
 * server, and the competition it replaces is put back when the import does not go to its end.
 *
 * Used by the import page of the module (import.php, import-api.php) and by the core's own page
 * (aut_import_guard, called at the start of every request). Including it does nothing.
 */

define('AUT_IC_MAX_FILE', 64 * 1024 * 1024);     // as uploaded
define('AUT_IC_MAX_DATA', 256 * 1024 * 1024);    // once uncompressed
define('AUT_IC_OLDEST', '2010-05-01 00:00:00');  // older files need conversions made for a private installation

/* ------------------------------------------------------------------ */
/* Reading and checking                                                */
/* ------------------------------------------------------------------ */

/** A refusal: key of the message, its value. */
function aut_ic_no($err, $a = null) {
    return array('ok' => false, 'err' => $err, 'a' => $a);
}

/**
 * Reads the file of a competition and checks it against this server. Returns
 *   ['ok' => true, 'gara' => the competition as ianseo expects it, 'auth' => the module's part or
 *    null, 'cleaned' => something was taken out, 'convert' => made by an older ianseo]
 * or ['ok' => false, 'err' => language key, 'a' => its value].
 */
function aut_ic_read($path) {
    aut_ic_memory();
    // bytes, down to gzuncompress: size and first bytes of a file
    $size = @filesize($path);
    if (!$size) return aut_ic_no('XferErrFile');
    if ($size > AUT_IC_MAX_FILE) return aut_ic_no('XferErrSize');
    $raw = (string) @file_get_contents($path);
    // bytes: the signature of a file, not text
    if (substr($raw, 0, 2) === 'PK' || $raw[0] !== "\x78") return aut_ic_no('IcErrKind');
    $plain = @gzuncompress($raw, AUT_IC_MAX_DATA);
    unset($raw);
    if ($plain === false) return aut_ic_no('XferErrFormat');
    // The core writes a few rows as plain objects (stdClass): the only class accepted, turned into
    // arrays below. Any other one comes out incomplete and is refused.
    $gara = @unserialize($plain, array('allowed_classes' => array('stdClass')));
    unset($plain);
    if (!is_array($gara) || !aut_ic_plain($gara)) return aut_ic_no('XferErrFormat');
    $t = $gara['Tournament'] ?? null;
    if (!is_array($t) || !is_scalar($t['ToCode'] ?? null) || trim((string) $t['ToCode']) === '') return aut_ic_no('XferErrFormat');

    $auth = null;
    if (isset($gara['AuthTransfer'])) {
        $auth = is_string($gara['AuthTransfer']) ? json_decode($gara['AuthTransfer'], true) : null;
        unset($gara['AuthTransfer']);
        if (!is_array($auth) || intval($auth['format'] ?? 0) !== 1 || !is_array($auth['tables'] ?? null)) return aut_ic_no('XferErrFormat');
    }

    // Version: the core refuses a newer one, and converts an older one.
    $ver = (string) ($t['ToDbVersion'] ?? '');
    $here = (string) GetParameter('DBUpdate');
    if (!preg_match('/^\d{4}-\d\d-\d\d( \d\d:\d\d:\d\d)?$/', $ver)) return aut_ic_no('XferErrFormat');
    if ($ver > $here) return aut_ic_no('IcErrNewer', substr($ver, 0, 10));   // bytes: an ASCII date
    if ($ver < AUT_IC_OLDEST) return aut_ic_no('IcErrOlder', substr($ver, 0, 10));   // bytes: an ASCII date

    $bad = aut_ic_shape($gara);
    if ($bad !== '') return aut_ic_no('IcErrShape', $bad);
    $clean = aut_ic_clean($gara);
    if ($clean === null) return aut_ic_no('XferErrFormat');

    // Columns, as they will be once converted: one this server does not have would stop the import
    // half-way.
    $seen = $gara;
    if ($ver < $here) {
        require_once('Common/UpdateTournament.inc.php');
        $seen = @UpdateTournament($seen);
        if (!is_array($seen) || !is_array($seen['Tournament'] ?? null)) return aut_ic_no('XferErrFormat');
    }
    $bad = aut_ic_unknown($seen);
    if ($bad) return aut_ic_no('IcErrColumns', implode(', ', array_slice($bad, 0, 5)));

    return array('ok' => true, 'gara' => $gara, 'auth' => $auth, 'cleaned' => $clean, 'convert' => $ver < $here);
}

/** Turns the plain objects into arrays, everywhere. False when another class is found. */
function aut_ic_plain(&$v, $depth = 0) {
    if (is_object($v)) {
        if (get_class($v) !== 'stdClass') return false;
        $v = (array) $v;
    }
    if (!is_array($v)) return true;
    if ($depth > 8) return false;
    foreach ($v as &$x) if (!aut_ic_plain($x, $depth + 1)) return false;
    unset($x);
    return true;
}

/** Every table a list of rows, every row named columns with one value each. Returns where it is not, or ''. */
function aut_ic_shape(array $gara) {
    $row = function ($name, $r) {
        if (!is_array($r) || !$r) return $name;
        foreach ($r as $c => $v) {
            if (!is_string($c) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $c)) return $name;
            if ($v !== null && !is_scalar($v)) return $name . '.' . $c;
        }
        return '';
    };
    foreach ($gara as $name => $rows) {
        if (!is_string($name) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name)) return '?';
        if ($name === 'Tournament') $rows = array($rows);
        if (!is_array($rows)) return $name;
        foreach ($rows as $r) if (($w = $row($name, $r)) !== '') return $w;
    }
    return '';
}

/**
 * Takes out what a file has no reason to bring here: the actions registered for the screens of the
 * former computer (they are registered again by the screens themselves), and the flags common to the
 * whole server, which become those of the competition. Returns whether something was taken out,
 * null when a stored setting holds anything but plain data.
 */
function aut_ic_clean(array &$gara) {
    $done = false;
    foreach ((array) ($gara['ModulesParameters'] ?? array()) as $i => $r) {
        if (strcasecmp((string) ($r['MpModule'] ?? ''), 'Jack') !== 0) continue;
        unset($gara['ModulesParameters'][$i]);
        $done = true;
    }
    foreach ((array) ($gara['Flags'] ?? array()) as $i => $r) {
        if (intval($r['FlTournament'] ?? 0) !== -1) continue;
        $gara['Flags'][$i]['FlTournament'] = 0;   // the core then writes that of the new competition
        $done = true;
    }
    foreach ($gara as $name => $rows) {
        foreach ($name === 'Tournament' ? array($rows) : $rows as $r) {
            foreach ($r as $v) {
                // Settings kept by the core as serialised arrays.
                if (!is_string($v) || !preg_match('/^(a|O|C|E|S):\+?\d/', $v)) continue;
                $x = @unserialize($v, array('allowed_classes' => array('stdClass')));
                if ($x !== false && !aut_ic_plain($x)) return null;
            }
        }
    }
    return $done;
}

/** Columns of the file that this server does not have, but those the core leaves aside: ["Table.Column", …]. */
function aut_ic_unknown(array $gara) {
    $aside = array('Countries.CoFlag', 'Countries.CoMail', 'Countries.CoNoPrint', 'Entries.EnWorldRank');
    $names = array_filter(array_keys($gara), function ($n) { return is_string($n) && preg_match('/^\w+$/', $n); });
    $have = array();
    $rs = safe_r_sql("SELECT TABLE_NAME AS T, COLUMN_NAME AS C FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (" . implode(',', array_map('StrSafe_DB', $names)) . ")");
    // bytes: table and column names are ASCII
    while ($r = safe_fetch($rs)) $have[strtolower($r->T)][strtolower($r->C)] = true;
    $out = array();
    foreach ($gara as $name => $rows) {
        $cols = $have[strtolower($name)] ?? null;   // bytes: an ASCII table name
        if ($cols === null) continue;               // a table this ianseo does not know: it ignores it
        foreach ($name === 'Tournament' ? array($rows) : (array) $rows as $r) {
            foreach (array_keys((array) $r) as $c) {
                if (!isset($cols[strtolower((string) $c)])) $out[$name . '.' . $c] = true;   // bytes: an ASCII column name
            }
        }
    }
    return array_values(array_diff(array_keys($out), $aside));
}

/* ------------------------------------------------------------------ */
/* What the file holds, what the server has                            */
/* ------------------------------------------------------------------ */

/** Facts of a competition read from a file, for the page to show before anything is written. */
function aut_ic_facts(array $read) {
    $t = $read['gara']['Tournament'];
    $ath = 0; $scored = 0;
    foreach ((array) ($read['gara']['Entries'] ?? array()) as $e) if (intval($e['EnAthlete'] ?? 0)) $ath++;
    foreach ((array) ($read['gara']['Qualifications'] ?? array()) as $q) if (intval($q['QuScore'] ?? 0) > 1) $scored++;
    $a = $read['auth']['tables'] ?? array();
    $n = function ($table) use ($a) { return count((array) ($a[$table]['rows'] ?? array())); };
    return array(
        'code'    => trim((string) $t['ToCode']),
        'name'    => (string) ($t['ToName'] ?? ''),
        'where'   => (string) ($t['ToWhere'] ?? ''),
        'org'     => trim((string) ($t['ToComDescr'] ?? '')),
        'from'    => substr((string) ($t['ToWhenFrom'] ?? ''), 0, 10),   // bytes: ASCII dates
        'to'      => substr((string) ($t['ToWhenTo'] ?? ''), 0, 10),     // bytes: ASCII dates
        'archers' => $ath,
        'scored'  => $scored,
        'photos'  => count((array) ($read['gara']['Photos'] ?? array())),
        'convert' => $read['convert'],
        'auth'    => $read['auth'] === null ? null
            : array('regs' => $n('BookingRegistrations'), 'pays' => $n('BookingLedger'), 'orders' => $n('ShopOrders')),
    );
}

/**
 * What would happen to code $code: ['state' => 'new' | 'replace' | 'no', 'why' => text of a refusal,
 * 'now' => facts of the competition it replaces, 'view' => on a refusal, the view of the same account
 * that may replace it (aut_ic_other_view)]. Nothing is claimed here.
 */
function aut_ic_code($code) {
    $code = trim((string) $code);
    $len = safe_fetch(safe_r_sql("SELECT CHARACTER_MAXIMUM_LENGTH AS N FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Tournament' AND COLUMN_NAME = 'ToCode'"));
    if ($len && mb_strlen($code) > intval($len->N)) return array('state' => 'no', 'why' => aut_t('IcCodeLong', intval($len->N)), 'now' => null);
    $id = safe_fetch(safe_r_sql("SELECT ToId, ToCode, ToName, ToWhenFrom, ToWhenTo FROM Tournament WHERE ToCode = " . StrSafe_DB($code)));
    if (!$id) {
        if (!aut_code_valid($code)) return array('state' => 'no', 'why' => aut_t('CodeChars', htmlspecialchars($code)), 'now' => null);
        if (aut_sfa_create_only() && !aut_sfa_is_admin()) return array('state' => 'no', 'why' => aut_t('SfaImportNew'), 'now' => null);
        return array('state' => 'new', 'why' => '', 'now' => null);
    }
    if (!aut_ic_may_replace($id->ToCode)) {
        $view = aut_ic_other_view($id->ToCode);
        if ($view) $why = aut_t('IcOtherView', htmlspecialchars($view['label']));
        else $why = aut_t(aut_ic_accounts() && aut_code_status($id->ToCode, '', '') === 'unowned' ? 'IcNotYoursAdmin' : 'IcNotYours');
        return array('state' => 'no', 'why' => $why, 'now' => null, 'view' => $view);
    }
    if (!aut_code_core_safe($id->ToCode)) return array('state' => 'no', 'why' => aut_t('CodeChars', htmlspecialchars($code)), 'now' => null);
    $n = intval($id->ToId);
    $c = safe_fetch(safe_r_sql("SELECT COUNT(*) AS N, COALESCE(SUM(QuScore > 1), 0) AS S FROM Entries
        INNER JOIN Qualifications ON QuId = EnId WHERE EnTournament = $n AND EnAthlete = 1"));
    $regs = safe_r_sql("SELECT COUNT(*) AS N FROM BookingRegistrations WHERE BrTournament = $n", false, true);
    $pays = safe_r_sql("SELECT COUNT(*) AS N FROM BookingLedger WHERE BlgTournament = $n", false, true);
    return array('state' => 'replace', 'why' => '', 'now' => array(
        'name'    => (string) $id->ToName,
        'from'    => substr((string) $id->ToWhenFrom, 0, 10),   // bytes: ASCII dates
        'to'      => substr((string) $id->ToWhenTo, 0, 10),     // bytes: ASCII dates
        'archers' => intval($c->N),
        'scored'  => intval($c->S),
        'regs'    => $regs ? intval(safe_fetch($regs)->N) : 0,
        'pays'    => $pays ? intval(safe_fetch($pays)->N) : 0,
    ));
}

/** May the user replace this competition of the server? Its owner, the administrator, or the local console. */
function aut_ic_may_replace($code) {
    if (!aut_ic_accounts()) return (bool) hasFullACL(AclRoot, '', AclReadWrite, getIdFromCode($code));
    if (!empty($_SESSION['AUTH_ROOT'])) return true;
    if (!empty($_SESSION['AUTH_RO'])) return false;
    return aut_code_status($code, $_SESSION['AUTH_ROLE'] ?? '', $_SESSION['AUTH_SCOPE'] ?? '') === 'own';
}

/**
 * Another view of the signed-in account that may replace this competition, ['i' => its number for
 * switch-view.php, 'label' => its name], or null. The rights stay those of the view in use: the page
 * only offers to switch. The owner's view comes before the administrator's (aut_user_views gives the
 * highest first). Nothing while the administrator observes somebody else's account.
 */
function aut_ic_other_view($code) {
    if (!aut_ic_accounts() || empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_IMPERSONATE']) || aut_vol_session()) return null;
    $u = aut_get_user($_SESSION['AUTH_User']);
    if (!$u) return null;
    foreach (array_reverse(aut_user_views($u), true) as $i => $v) {
        if ($v['role'] === AUT_ROLE_ADMIN || aut_code_status($code, $v['role'], $v['scope']) === 'own') {
            return array('i' => $i, 'label' => $v['label']);
        }
    }
    return null;
}

/** Are accounts in use for this request (no: the server console, or sign-in switched off)? */
function aut_ic_accounts() {
    global $CFG;
    return !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']) && !aut_is_localhost();
}

/** May the user import a competition at all? Same rule as creating one. */
function aut_ic_may() {
    if (!aut_ic_accounts()) return (bool) hasFullACL(AclRoot, '', AclReadWrite);
    return !empty($_SESSION['AUTH_ROOT']) || (bool) possibleFeature(AclRoot, AclReadWrite);
}

/* ------------------------------------------------------------------ */
/* Import                                                              */
/* ------------------------------------------------------------------ */

/**
 * Imports a competition that was read (aut_ic_read) under code $code. $withAuth: write the module's
 * part of the file. The competition of the same code, when there is one, is kept aside until the
 * new one is in place, and put back when it is not. Returns ['ok' => true, 'id' => new ToId,
 * 'auth' => report of the module's part or null, 'kept' => report of the data kept on the server or
 * null] or a refusal (aut_ic_no). Rights: the caller asked aut_ic_code() first.
 */
function aut_ic_run(array $read, $code, $withAuth) {
    @set_time_limit(300);
    aut_ic_memory();
    require_once('Common/Fun_TourDelete.php');
    if (aut_ic_accounts() && empty($_SESSION['AUTH_ROOT'])
        && !aut_can_use_code($code, $_SESSION['AUTH_ROLE'] ?? '', $_SESSION['AUTH_SCOPE'] ?? '', $_SESSION['AUTH_User'], true, $why)) {
        return aut_ic_no('ImportRefused', $why);
    }
    $gara = $read['gara'];
    $gara['Tournament']['ToCode'] = $code;
    $old = intval(getIdFromCode($code));
    aut_ic_safety($code, $old);
    $id = intval(tour_import(gzcompress(serialize($gara), 1), true));
    if (!$id) return aut_ic_no('XferErrVersion');
    aut_ic_booth($code);
    $GLOBALS['AUT_IC_DONE'] = true;

    $out = array('ok' => true, 'id' => $id, 'auth' => null, 'kept' => null);
    $lib = __DIR__ . '/booking/lib/';
    require_once $lib . 'transfer.php';
    require_once $lib . 'adopt.php';
    require_once $lib . 'archer.php';
    if ($withAuth && $read['auth'] !== null) {
        $map = bk_xfer_entry_map($gara, $id);
        $out['auth'] = $map === null ? array('ok' => false, 'msg' => 'XferErrMap') : bk_xfer_import($read['auth'], $id, $code, $map);
        if ($old && !empty($out['auth']['ok'])) {
            bk_moved_note($old, $id, $code);
            require_once $lib . 'survey.php';
            bk_survey_follow($old, $id);
        }
    } elseif ($old) {
        // The registrations and payments of the server go to the new version at once: the archers'
        // pages do not wait for the organiser to open one of theirs.
        $out['kept'] = bk_adopt_check($id);
    }
    aut_log('COMP_IMPORT', ($_SESSION['AUTH_User'] ?? '') . ' ' . $code . ($old ? ' (replaced)' : ''));
    return $out;
}

/** The accreditation booth keeps logs by code: those of the version replaced go (as the core's page does). */
function aut_ic_booth($code) {
    $list = GetParameter('AccBoothCodes');
    if (!$list || !in_array($code, explode(', ', $list), true)) return;
    require_once('Modules/AccreditationBooth/Lib.php');
    deleteAccLogs($code);
}

/** Largest file the page may send: that of the server, or of the module. */
function aut_ic_upload_limit() {
    $min = AUT_IC_MAX_FILE;
    foreach (array('upload_max_filesize', 'post_max_size') as $k) {
        $v = trim((string) ini_get($k));
        $u = array('k' => 1024, 'm' => 1048576, 'g' => 1073741824)[mb_strtolower(mb_substr($v, -1))] ?? 1;
        if (floatval($v) > 0) $min = min($min, intval(floatval($v) * $u));
    }
    return $min - 20000;   // the rest of the form
}

/** Room for a competition with its photos: the server's own limit is made for ordinary pages. */
function aut_ic_memory() {
    $now = (string) ini_get('memory_limit');
    $n = floatval($now) * (stripos($now, 'G') !== false ? 1024 : 1);
    if ($now !== '-1' && $n < 1024) @ini_set('memory_limit', '1024M');
}

/**
 * Way back. The core deletes the competition before writing the new one, and a failure in between
 * ends the request (an SQL error, no memory left): at the end of the request, when no competition
 * has this code any more, the version kept here is written back.
 */
function aut_ic_safety($code, $old) {
    if ($old <= 0) return;
    require_once('Common/Lib/Fun_Export.php');
    $copy = gzcompress(serialize(export_tournament($old, true)), 1);
    register_shutdown_function(function () use ($code, $copy) {
        if (!empty($GLOBALS['AUT_IC_DONE'])) return;
        aut_ic_memory();
        safe_w_Rollback();   // what the failed import had begun
        if (safe_fetch(safe_r_sql("SELECT ToId FROM Tournament WHERE ToCode = " . StrSafe_DB($code), false, true))) return;
        @set_time_limit(300);
        // Not before: the core's page includes this file itself, and could not do it twice.
        if (!function_exists('tour_import')) require_once('Common/Fun_TourDelete.php');
        $back = intval(tour_import($copy, true));
        $GLOBALS['AUT_IC_BACK'] = $back > 0;
        aut_log('COMP_IMPORT_BACK', ($_SESSION['AUTH_User'] ?? '') . ' ' . $code . ($back > 0 ? '' : ' FAILED'));
    });
}

/* ------------------------------------------------------------------ */
/* The core's own page                                                 */
/* ------------------------------------------------------------------ */

/** Address of the import page of the module. */
function aut_import_url() {
    global $CFG;
    return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/import.php';
}

/**
 * Tournament/TournamentImport.php: opening it leads to the import page of the module, which reads
 * every kind of file. A file still sent to it is checked here, before the core opens it.
 */
function aut_import_guard() {
    if (strcasecmp(aut_script_rel(), '/Tournament/TournamentImport.php') !== 0) return;
    $tmp = $_FILES['Gara']['tmp_name'] ?? '';
    if (!is_string($tmp) || $tmp === '') {
        CD_redirect(aut_import_url());
        die();
    }
    aut_ic_memory();
    $read = is_uploaded_file($tmp) ? aut_ic_read($tmp) : aut_ic_no('XferErrFile');
    if ($read['ok']) {
        $code = trim((string) $read['gara']['Tournament']['ToCode']);
        $s = aut_ic_code($code);
        if ($s['state'] === 'no') $read = aut_ic_no('ImportRefused', $s['why']);
    }
    if (!$read['ok']) {
        aut_flash_set(aut_t($read['err'], $read['a']));
        CD_redirect(aut_import_url());
        die();
    }
    if ($read['cleaned']) @file_put_contents($tmp, gzcompress(serialize($read['gara']), 1));
    aut_ic_safety($code, intval(getIdFromCode($code)));
}
