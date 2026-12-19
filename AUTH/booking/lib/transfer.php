<?php
/**
 * lib/transfer.php — a competition moved to another server WITH the module's data.
 *
 * One file: the core's complete export (Common/Lib/Fun_Export.php, the same array as
 * Tournament/TournamentExport.php) plus a key AuthTransfer holding the module's data as JSON (never
 * PHP serialisation for our part). tour_import() ignores unknown keys: a server without the module
 * imports the file as a plain competition, and so does the core's import page here — hence the
 * module's own import page (admin/transfer-import.php), which runs the core's import then this one.
 *
 * Tables and columns are read from the schema at BOTH ends, never from a list frozen today:
 *   - bk_xfer_plan() names the tables tied to a competition and their internal links (shop,
 *     journal); any other table Booking* / Shop* / Auth* with a *Tournament column is found by the
 *     schema and carried too, unless bk_xfer_excluded() leaves it out;
 *   - columns are those of the source's schema, written only when the target has them;
 *   - links found by their name, whatever the table: *Tournament → new ToId, *EnId / *Entry → new
 *     EnId, *Archer → archer account found by licence (created when missing), an account
 *     "#<EnId>" in *Account / *Licence → "#<new EnId>".
 */

if (defined('BK_TRANSFER_LOADED')) return;
define('BK_TRANSFER_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/payment.php';   // bk_shp(): the shop's schema with its tables

define('BK_XFER_FORMAT', 1);
define('BK_XFER_KEY', 'AuthTransfer');
define('BK_XFER_MAX_FILE', 64 * 1024 * 1024);      // compressed file, as uploaded
define('BK_XFER_MAX_DATA', 256 * 1024 * 1024);     // once uncompressed

/**
 * Tables of a competition, in the order of the import (a table after those it points to).
 *   tour     : column of the ToId (absent: rows chosen through 'parent');
 *   pk       : auto-increment id, remapped (others pointing to it follow);
 *   parent   : [column, table] for a table without ToId (rows of the parent's ids);
 *   refs     : column => table whose id it holds (remapped; a table not yet imported or the table
 *              itself is settled in a second pass);
 *   need     : columns that must be remapped, or the row is dropped (a dangling link);
 *   code     : columns holding the competition's code;
 *   unique   : column unique on the WHOLE server => kind of value made again when already taken.
 */
function bk_xfer_plan()
{
    return array(
        'BookingCompetitions' => array('tour' => 'BcTournament', 'code' => array('BcCode')),
        'BookingSessionRules' => array('tour' => 'BdTournament'),
        'BookingTargetCaps'   => array('tour' => 'BtTournament'),
        'BookingAutoPlaces'   => array('tour' => 'BoTournament', 'need' => array('BoEnId')),
        'ShopSettings'        => array('tour' => 'SgTournament', 'unique' => array('SgPublicKey' => 'key')),
        'ShopStands'          => array('tour' => 'SdTournament', 'pk' => 'SdId'),
        'ShopStaff'           => array('tour' => 'SfTournament', 'pk' => 'SfId'),
        'ShopStaffStands'     => array('parent' => array('StStaff', 'ShopStaff'),
                                       'refs' => array('StStaff' => 'ShopStaff', 'StStand' => 'ShopStands'),
                                       'need' => array('StStaff', 'StStand')),
        'ShopGuests'          => array('tour' => 'SuTournament', 'pk' => 'SuId', 'unique' => array('SuTokenHash' => 'hash')),
        'ShopInvites'         => array('tour' => 'SqTournament', 'pk' => 'SqId', 'refs' => array('SqStaff' => 'ShopStaff'),
                                       'unique' => array('SqTokenHash' => 'hash')),
        'ShopProducts'        => array('tour' => 'SpTournament', 'pk' => 'SpId', 'refs' => array('SpStand' => 'ShopStands')),
        'ShopVariants'        => array('parent' => array('SwProduct', 'ShopProducts'), 'pk' => 'SwId',
                                       'refs' => array('SwProduct' => 'ShopProducts'), 'need' => array('SwProduct')),
        'ShopOrders'          => array('tour' => 'ShTournament', 'pk' => 'ShId',
                                       'refs' => array('ShStand' => 'ShopStands', 'ShGuest' => 'ShopGuests',
                                           'ShByStaff' => 'ShopStaff', 'ShPrepStaff' => 'ShopStaff', 'ShDelivStaff' => 'ShopStaff')),
        'ShopOrderLines'      => array('parent' => array('SnOrder', 'ShopOrders'), 'pk' => 'SnId',
                                       'refs' => array('SnOrder' => 'ShopOrders', 'SnProduct' => 'ShopProducts', 'SnVariant' => 'ShopVariants'),
                                       'need' => array('SnOrder')),
        'ShopStockMoves'      => array('tour' => 'SmTournament', 'pk' => 'SmId',
                                       'refs' => array('SmProduct' => 'ShopProducts', 'SmVariant' => 'ShopVariants',
                                           'SmOrder' => 'ShopOrders', 'SmStaff' => 'ShopStaff')),
        'ShopStaffLog'        => array('tour' => 'SjTournament', 'pk' => 'SjId', 'refs' => array('SjStaff' => 'ShopStaff')),
        'ShopDeskCloses'      => array('tour' => 'DcTournament', 'pk' => 'DcId'),
        'BookingShopItems'    => array('tour' => 'SiTournament', 'pk' => 'SiId'),
        'BookingShopVariants' => array('parent' => array('SvItem', 'BookingShopItems'), 'pk' => 'SvId',
                                       'refs' => array('SvItem' => 'BookingShopItems'), 'need' => array('SvItem')),
        'BookingShopOrders'   => array('tour' => 'SoTournament', 'pk' => 'SoId',
                                       'refs' => array('SoItem' => 'BookingShopItems', 'SoVariant' => 'BookingShopVariants')),
        'BookingRegistrations' => array('tour' => 'BrTournament', 'pk' => 'BrId', 'need' => array('BrEnId')),
        'BookingWaitlist'     => array('tour' => 'BwTournament', 'pk' => 'BwId'),
        'BookingPayments'     => array('tour' => 'PyTournament', 'pk' => 'PyId'),
        'BookingLedger'       => array('tour' => 'BlgTournament', 'pk' => 'BlgId',
                                       'refs' => array('BlgOrder' => 'ShopOrders', 'BlgStand' => 'ShopStands', 'BlgStaff' => 'ShopStaff',
                                           'BlgDeskClose' => 'ShopDeskCloses', 'BlgCancels' => 'BookingLedger', 'BlgCancelled' => 'BookingLedger')),
        'BookingRefunds'      => array('tour' => 'BfTournament', 'pk' => 'BfId'),
        'BookingSurveys'      => array('tour' => 'BqTournament', 'pk' => 'BqId'),
        'BookingSurveyVoters' => array('tour' => 'BvTournament'),
        'BookingChecks'       => array('tour' => 'CkTournament', 'refs' => array('CkStaff' => 'ShopStaff')),
        'BookingCheckLog'     => array('tour' => 'KlTournament', 'pk' => 'KlId', 'refs' => array('KlStaff' => 'ShopStaff')),
        'BookingCheckEntries' => array('tour' => 'CeTournament', 'need' => array('CeEntry')),
        'BookingClubMoves'    => array('tour' => 'BmvTournament', 'pk' => 'BmvId'),
        'BookingReimportConflicts' => array('tour' => 'RcTournament', 'pk' => 'RcId', 'code' => array('RcCode')),
        // The organiser's decisions on the payers of this competition (rows of TuTournament 0 are
        // the server's own, never carried).
        'AuthTrust'           => array('tour' => 'TuTournament', 'pk' => 'TuId'),
    );
}

/**
 * Tables with a *Tournament column that are NOT carried, and why:
 *   BookingFieldUndo  : one-step undo of the field plan, meaningless elsewhere;
 *   ShopPush          : phone subscriptions, signed with the server's own keys;
 *   ShopStaffSessions : open sessions of the volunteers;
 *   AuthTrustEvents   : worked out again by the server's maintenance from the journal.
 */
function bk_xfer_excluded()
{
    return array('BookingFieldUndo', 'ShopPush', 'ShopPushKeys', 'ShopStaffSessions', 'AuthTrustEvents');
}

/** Columns of the archer accounts made on the target for an author it does not know. */
function bk_xfer_archer_cols()
{
    return array('BaLicence', 'BaKind', 'BaFamilyName', 'BaName', 'BaClubCode', 'BaCountry', 'BaClubName',
        'BaSex', 'BaBirthYear', 'BaWaId', 'BaSource', 'BaWheelchair', 'BaDefaultBow');
}

/**
 * Schema of the candidate tables in ONE read: [table => [column => ['type', 'ai', 'gen']]], in the
 * columns' order. Only tables named exactly as asked (the server may hold older lowercase copies).
 */
function bk_xfer_schema()
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = array();
    $rs = safe_r_sql("SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, EXTRA FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME REGEXP '^(Booking|Shop|Auth)'
        ORDER BY TABLE_NAME, ORDINAL_POSITION");
    while ($r = safe_fetch($rs)) {
        $t = (string) $r->TABLE_NAME;
        if (!preg_match('/^(Booking|Shop|Auth)[A-Z]/', $t)) continue;
        $extra = strtolower((string) $r->EXTRA);   // bytes: ASCII schema keyword
        $cache[$t][(string) $r->COLUMN_NAME] = array(
            'type' => strtolower((string) $r->DATA_TYPE),   // bytes: ASCII schema keyword
            'ai'   => strpos($extra, 'auto_increment') !== false,
            'gen'  => strpos($extra, 'generated') !== false,
        );
    }
    return $cache;
}

/** Tables carried on THIS server: the plan, then those found by the schema. [table => plan]. */
function bk_xfer_tables()
{
    $schema = bk_xfer_schema();
    $out = array();
    foreach (bk_xfer_plan() as $t => $p) {
        if (isset($schema[$t])) $out[$t] = $p;
    }
    $skip = array_flip(bk_xfer_excluded());
    foreach ($schema as $t => $cols) {
        if (isset($out[$t]) || isset($skip[$t])) continue;
        $tour = '';
        $pk = '';
        foreach ($cols as $c => $d) {
            if ($tour === '' && preg_match('/Tournament$/', $c) && bk_xfer_is_int($d['type'])) $tour = $c;
            if ($d['ai']) $pk = $c;
        }
        if ($tour === '') continue;
        $out[$t] = array('tour' => $tour) + ($pk !== '' ? array('pk' => $pk) : array());
    }
    return $out;
}

function bk_xfer_is_int($type)
{
    return in_array($type, array('tinyint', 'smallint', 'mediumint', 'int', 'bigint'), true);
}

function bk_xfer_is_bin($type)
{
    return in_array($type, array('binary', 'varbinary', 'tinyblob', 'blob', 'mediumblob', 'longblob'), true);
}

/** How a column is remapped: 'tour', 'entry', 'archer', a table name, or '' (copied as it is). */
function bk_xfer_link($plan, $col, $type)
{
    if (isset($plan['refs'][$col])) return $plan['refs'][$col];
    if (!bk_xfer_is_int($type)) return '';
    if (preg_match('/Tournament$/', $col)) return 'tour';
    if (preg_match('/(EnId|Entry)$/', $col)) return 'entry';
    if (preg_match('/Archer$/', $col)) return 'archer';
    return '';
}

/* ------------------------------------------------------------------ */
/* Export                                                              */
/* ------------------------------------------------------------------ */

/** The module's data of a competition, ready for json_encode. */
function bk_xfer_export($tourId)
{
    bk_schema();
    bk_shp();
    $tourId = intval($tourId);
    $schema = bk_xfer_schema();
    $plan = bk_xfer_tables();
    $t = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = $tourId"));
    $ver = json_decode((string) @file_get_contents(dirname(__DIR__, 2) . '/version.json'), true);

    $out = array('format' => BK_XFER_FORMAT, 'module' => 'AUTH', 'version' => (string) ($ver['version'] ?? ''),
        'schema' => BK_SCHEMA_VERSION, 'code' => $t ? (string) $t->ToCode : '', 'tour' => $tourId,
        'tables' => array(), 'archers' => array(), 'share' => null);

    $archers = array();
    foreach ($plan as $table => $p) {
        $cols = array_keys(array_filter($schema[$table], function ($d) { return !$d['gen']; }));
        if (!empty($p['tour'])) {
            $where = "`{$p['tour']}` = $tourId";
        } else {
            list($col, $parent) = $p['parent'];
            $pp = $plan[$parent] ?? null;
            if (!$pp || empty($pp['pk']) || empty($pp['tour'])) continue;
            $where = "`$col` IN (SELECT `{$pp['pk']}` FROM `$parent` WHERE `{$pp['tour']}` = $tourId)";
        }
        $order = !empty($p['pk']) ? " ORDER BY `{$p['pk']}`" : '';
        $bin = array();
        foreach ($cols as $c) if (bk_xfer_is_bin($schema[$table][$c]['type'])) $bin[] = $c;
        $rows = array();
        $rs = safe_r_sql("SELECT `" . implode('`, `', $cols) . "` FROM `$table` WHERE $where$order");
        while ($r = safe_fetch_assoc($rs)) {
            $row = array();
            foreach ($cols as $c) {
                $v = $r[$c];
                if ($v !== null && in_array($c, $bin, true)) $v = base64_encode($v);
                $row[] = $v;
                if ($v !== null && intval($v) > 0 && bk_xfer_link($p, $c, $schema[$table][$c]['type']) === 'archer') {
                    $archers[intval($v)] = true;
                }
            }
            $rows[] = $row;
        }
        if ($rows) $out['tables'][$table] = array('cols' => $cols, 'bin' => $bin, 'rows' => $rows);
    }

    // Accounts pointed to (authors of a registration, volunteers): only what finds or makes them
    // again on the target — never a password, an e-mail or a second factor.
    if ($archers && isset($schema['BookingArchers'])) {
        $keep = array_values(array_intersect(bk_xfer_archer_cols(), array_keys($schema['BookingArchers'])));
        $rs = safe_r_sql("SELECT BaId, `" . implode('`, `', $keep) . "` FROM BookingArchers
            WHERE BaId IN (" . implode(',', array_map('intval', array_keys($archers))) . ")");
        while ($r = safe_fetch_assoc($rs)) {
            $id = intval($r['BaId']);
            unset($r['BaId']);
            $out['archers'][$id] = $r;
        }
    }

    // Sharing of the competition with the federal structures (the owner is the importer's).
    if ($t && isset($schema['AuthShare'])) {
        $s = safe_fetch_assoc(safe_r_sql("SELECT AsShareCD, AsShareCR, AsShareFED FROM AuthShare
            WHERE AsToCode = " . StrSafe_DB($t->ToCode)));
        $clubs = array();
        if (isset($schema['AuthShareClub'])) {
            $rs = safe_r_sql("SELECT AscScope FROM AuthShareClub WHERE AscToCode = " . StrSafe_DB($t->ToCode));
            while ($r = safe_fetch($rs)) $clubs[] = (string) $r->AscScope;
        }
        if ($s || $clubs) $out['share'] = array('flags' => $s ?: null, 'clubs' => $clubs);
    }
    return $out;
}

/** The whole file: the core's complete export plus the module's part. Gzipped serialised array. */
function bk_xfer_file($tourId)
{
    require_once 'Common/Lib/Fun_Export.php';
    $gara = export_tournament(intval($tourId), true);
    $gara[BK_XFER_KEY] = json_encode(bk_xfer_export($tourId),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    return gzcompress(serialize($gara), 9);
}

/* ------------------------------------------------------------------ */
/* Reading an uploaded file (untrusted)                                */
/* ------------------------------------------------------------------ */

/** True when an unserialised value holds an object anywhere (refused: arrays and scalars only). */
function bk_xfer_has_object($v)
{
    if (is_object($v)) return true;
    if (!is_array($v)) return false;
    foreach ($v as $x) {
        if (bk_xfer_has_object($x)) return true;
    }
    return false;
}

/**
 * Reads an uploaded file. Returns ['ok' => true, 'gara' => core array without our key, 'auth' =>
 * our part or null] or ['ok' => false, 'err' => language key].
 */
function bk_xfer_read($path)
{
    // bytes: a file size
    $size = @filesize($path);
    if (!$size) return array('ok' => false, 'err' => 'XferErrFile');
    if ($size > BK_XFER_MAX_FILE) return array('ok' => false, 'err' => 'XferErrSize');
    $raw = @file_get_contents($path);
    $plain = ($raw === false) ? false : @gzuncompress($raw, BK_XFER_MAX_DATA);
    unset($raw);
    if ($plain === false) return array('ok' => false, 'err' => 'XferErrFormat');
    $gara = @unserialize($plain, array('allowed_classes' => false));
    unset($plain);
    if (!is_array($gara) || empty($gara['Tournament']) || !is_array($gara['Tournament'])
        || !isset($gara['Tournament']['ToCode']) || !is_scalar($gara['Tournament']['ToCode'])) {
        return array('ok' => false, 'err' => 'XferErrFormat');
    }
    if (bk_xfer_has_object($gara)) return array('ok' => false, 'err' => 'XferErrFormat');

    $auth = null;
    if (isset($gara[BK_XFER_KEY])) {
        $auth = is_string($gara[BK_XFER_KEY]) ? json_decode($gara[BK_XFER_KEY], true) : null;
        unset($gara[BK_XFER_KEY]);
        if (!is_array($auth) || intval($auth['format'] ?? 0) !== BK_XFER_FORMAT || !is_array($auth['tables'] ?? null)) {
            return array('ok' => false, 'err' => 'XferErrFormat');
        }
    }
    return array('ok' => true, 'gara' => $gara, 'auth' => $auth);
}

/* ------------------------------------------------------------------ */
/* Import                                                              */
/* ------------------------------------------------------------------ */

/**
 * Old EnId => new EnId. tour_import() inserts Entries in the order of the file, one row at a time:
 * the new ids follow that order. Checked row by row (licence and names): any gap => null, nothing
 * of the module is written.
 */
function bk_xfer_entry_map(array $gara, $newTour)
{
    $old = array();
    foreach (($gara['Entries'] ?? array()) as $id => $e) {
        if (!is_array($e)) return null;
        $old[] = array(intval($e['EnId'] ?? $id), $e);
    }
    $new = array();
    $rs = safe_r_sql("SELECT EnId, EnCode, EnFirstName, EnName FROM Entries WHERE EnTournament = " . intval($newTour) . " ORDER BY EnId");
    while ($r = safe_fetch($rs)) $new[] = $r;
    if (count($old) !== count($new)) return null;
    $map = array();
    foreach ($new as $i => $n) {
        $e = $old[$i][1];
        foreach (array('EnCode', 'EnFirstName', 'EnName') as $k) {
            if (trim((string) ($e[$k] ?? '')) !== trim((string) $n->$k)) return null;
        }
        $map[$old[$i][0]] = intval($n->EnId);
    }
    return $map;
}

/** A value of the file, as SQL (scalars only; anything else is NULL). */
function bk_xfer_sql($v)
{
    if ($v === null || is_array($v) || is_object($v)) return 'NULL';
    if (is_bool($v)) $v = $v ? 1 : 0;
    return StrSafe_DB((string) $v);
}

/**
 * Writes the module's part of a file into the competition $newTour, just imported by the core.
 * $enMap from bk_xfer_entry_map(). Returns a report: ['ok', 'msg', 'rows' => [table => n],
 * 'dropped' => [table => n], 'missing' => [tables of the file this server does not have],
 * 'archers_new' => n].
 */
function bk_xfer_import(array $auth, $newTour, $newCode, array $enMap)
{
    bk_schema();
    bk_shp();
    if (function_exists('aut_ensure_schema')) aut_ensure_schema();
    $newTour = intval($newTour);
    $rep = array('ok' => false, 'msg' => '', 'rows' => array(), 'dropped' => array(), 'missing' => array(), 'archers_new' => 0);

    $schema = bk_xfer_schema();
    $plan = bk_xfer_tables();
    // A competition id never reused in practice; checked anyway, nothing is mixed.
    if (safe_fetch(safe_r_sql("SELECT 1 AS x FROM BookingCompetitions WHERE BcTournament = $newTour
        UNION ALL SELECT 1 FROM BookingRegistrations WHERE BrTournament = $newTour
        UNION ALL SELECT 1 FROM BookingLedger WHERE BlgTournament = $newTour LIMIT 1"))) {
        $rep['msg'] = 'XferErrBusy';
        return $rep;
    }

    // Tables of the file, in the order of the plan, then the others; only real tables of this server.
    $order = array();
    foreach (array_keys($plan) as $t) if (isset($auth['tables'][$t])) $order[] = $t;
    foreach (array_keys($auth['tables']) as $t) {
        if (!is_string($t) || in_array($t, $order, true)) continue;
        $rep['missing'][] = $t;
    }

    safe_w_sql("START TRANSACTION");

    // Accounts of the authors and volunteers: found by licence, made when missing.
    $archerMap = bk_xfer_archers((array) ($auth['archers'] ?? array()), $schema, $rep);

    $idMap = array();      // table => [old id => new id]
    $done = array();       // tables already written
    $later = array();      // [table, pk, new id, column, linked table, old value]
    foreach ($order as $table) {
        $p = $plan[$table];
        $block = $auth['tables'][$table];
        if (!is_array($block) || !is_array($block['cols'] ?? null) || !is_array($block['rows'] ?? null)) continue;
        $target = $schema[$table];
        $lower = array();
        foreach ($target as $c => $d) $lower[strtolower($c)] = $c;   // bytes: ASCII column names
        // Columns of the file that this server has (exact names of the target), by position.
        $cols = array();
        foreach (array_values($block['cols']) as $i => $c) {
            if (!is_string($c) || !isset($lower[strtolower($c)])) continue;   // bytes: ASCII column names
            $real = $lower[strtolower($c)];
            if ($target[$real]['gen']) continue;
            $cols[$i] = $real;
        }
        $bin = array_flip(array_map('strval', (array) ($block['bin'] ?? array())));
        $pk = $p['pk'] ?? '';
        $uniqueTaken = bk_xfer_unique_taken($table, (array) ($p['unique'] ?? array()), $block, $cols);
        $multi = array();
        $n = 0;
        $drop = 0;
        foreach ($block['rows'] as $row) {
            if (!is_array($row)) { $drop++; continue; }
            $set = array();
            $oldPk = 0;
            $pending = array();
            $skip = false;
            foreach ($cols as $i => $c) {
                $v = $row[$i] ?? null;
                if (is_array($v) || is_object($v)) $v = null;
                if ($v !== null && isset($bin[$c])) $v = base64_decode((string) $v, true);
                if ($v === false) $v = null;
                if ($c === $pk) { $oldPk = intval($v); continue; }
                $link = bk_xfer_link($p, $c, $target[$c]['type']);
                if ($link !== '' && $v !== null && intval($v) > 0) {
                    $old = intval($v);
                    if ($link === 'tour') {
                        $v = $newTour;
                    } elseif ($link === 'entry') {
                        $v = $enMap[$old] ?? 0;
                    } elseif ($link === 'archer') {
                        $v = $archerMap[$old] ?? 0;
                    } elseif (isset($done[$link]) && $link !== $table) {
                        $v = $idMap[$link][$old] ?? 0;
                    } else {
                        $pending[] = array($c, $link, $old);   // table not written yet, or itself
                        $v = 0;
                    }
                    if (intval($v) === 0 && in_array($c, (array) ($p['need'] ?? array()), true)) { $skip = true; break; }
                } elseif ($link === 'tour') {
                    $v = $newTour;
                } elseif (in_array($c, (array) ($p['code'] ?? array()), true)) {
                    $v = $newCode;
                } elseif (is_string($v) && preg_match('/(Account|Licence)$/', $c) && preg_match('/^#(\d+)$/', $v, $m)) {
                    // account of a participant without a licence: "#<EnId>"
                    if (isset($enMap[intval($m[1])])) $v = '#' . $enMap[intval($m[1])];
                }
                if (isset($p['unique'][$c]) && $v !== null && isset($uniqueTaken[(string) $v])) {
                    $v = ($p['unique'][$c] === 'key' && function_exists('shp_key_new')) ? shp_key_new() : hash('sha256', random_bytes(32));
                }
                $set['`' . $c . '`'] = bk_xfer_sql($v);
            }
            // A link required by the plan but absent from the file counts as dangling.
            foreach ((array) ($p['need'] ?? array()) as $c) {
                if (!in_array($c, $cols, true)) $skip = true;
            }
            if ($skip || !$set) { $drop++; continue; }
            if ($pk !== '') {
                safe_w_sql("INSERT INTO `$table` (" . implode(', ', array_keys($set)) . ") VALUES (" . implode(', ', $set) . ")");
                $newId = intval(safe_w_last_id());
                if ($oldPk > 0) $idMap[$table][$oldPk] = $newId;
                foreach ($pending as $x) $later[] = array($table, $pk, $newId, $x[0], $x[1], $x[2]);
            } else {
                $key = implode(', ', array_keys($set));
                $multi[$key][] = '(' . implode(', ', $set) . ')';
            }
            $n++;
        }
        foreach ($multi as $key => $values) {
            foreach (array_chunk($values, 200) as $chunk) {
                safe_w_sql("INSERT INTO `$table` ($key) VALUES " . implode(', ', $chunk));
            }
        }
        $done[$table] = true;
        $rep['rows'][$table] = $n;
        if ($drop) $rep['dropped'][$table] = $drop;
    }

    // Second pass: links to a table written after the row, or to the table itself (journal lines
    // that cancel one another).
    foreach ($later as $x) {
        list($table, $pk, $newId, $col, $link, $old) = $x;
        $to = intval($idMap[$link][$old] ?? 0);
        if ($to > 0) safe_w_sql("UPDATE `$table` SET `$col` = $to WHERE `$pk` = $newId");
    }

    bk_xfer_share($auth['share'] ?? null, $newCode, $schema);

    safe_w_sql("COMMIT");
    $rep['ok'] = true;
    return $rep;
}

/** Values of the server-wide unique columns already taken on this server: [value => true]. */
function bk_xfer_unique_taken($table, array $unique, array $block, array $cols)
{
    $taken = array();
    foreach ($unique as $col => $kind) {
        $i = array_search($col, $cols, true);
        if ($i === false) continue;
        $vals = array();
        foreach ($block['rows'] as $row) {
            if (is_array($row) && isset($row[$i]) && is_scalar($row[$i]) && $row[$i] !== '') $vals[] = StrSafe_DB((string) $row[$i]);
        }
        foreach (array_chunk(array_unique($vals), 500) as $chunk) {
            $rs = safe_r_sql("SELECT `$col` AS v FROM `$table` WHERE `$col` IN (" . implode(',', $chunk) . ")");
            while ($r = safe_fetch($rs)) $taken[(string) $r->v] = true;
        }
    }
    return $taken;
}

/**
 * Archer accounts of the file => accounts of this server, by licence. A licence unknown here gets
 * a minimal account (no password, no e-mail: the same as bk_provision_archer(), completed at the
 * archer's first sign-in). Returns [old BaId => new BaId].
 */
function bk_xfer_archers(array $archers, array $schema, array &$rep)
{
    $map = array();
    if (!$archers || !isset($schema['BookingArchers'])) return $map;
    $byLic = array();
    foreach ($archers as $old => $a) {
        if (!is_array($a)) continue;
        $lic = trim((string) ($a['BaLicence'] ?? ''));
        if ($lic === '' || intval($old) <= 0) continue;
        $byLic[$lic][] = intval($old);
    }
    if (!$byLic) return $map;
    $found = array();
    foreach (array_chunk(array_keys($byLic), 500) as $chunk) {
        $rs = safe_r_sql("SELECT BaId, BaLicence FROM BookingArchers WHERE BaLicence IN ("
            . implode(',', array_map('StrSafe_DB', array_map('strval', $chunk))) . ")");
        while ($r = safe_fetch($rs)) $found[mb_strtolower((string) $r->BaLicence)] = intval($r->BaId);
    }
    $keep = array_values(array_intersect(bk_xfer_archer_cols(), array_keys($schema['BookingArchers'])));
    foreach ($byLic as $lic => $olds) {
        $id = $found[mb_strtolower((string) $lic)] ?? 0;
        if (!$id) {
            $a = $archers[$olds[0]];
            $set = array("BaPassword = ''");
            foreach ($keep as $c) {
                if (array_key_exists($c, $a)) $set[] = "`$c` = " . bk_xfer_sql($a[$c]);
            }
            safe_w_sql("INSERT INTO BookingArchers SET " . implode(', ', $set));
            $id = intval(safe_w_last_id());
            $rep['archers_new']++;
        }
        foreach ($olds as $o) $map[$o] = $id;
    }
    return $map;
}

/** Sharing flags and club list of the code; the owner stays the one this server knows (or none). */
function bk_xfer_share($share, $code, array $schema)
{
    if (!is_array($share) || $code === '') return;
    $flags = is_array($share['flags'] ?? null) ? $share['flags'] : null;
    if ($flags && isset($schema['AuthShare'])) {
        $set = array();
        foreach (array('AsShareCD', 'AsShareCR', 'AsShareFED') as $c) {
            if (isset($schema['AuthShare'][$c]) && array_key_exists($c, $flags)) $set[$c] = intval($flags[$c]) ? 1 : 0;
        }
        if ($set) {
            $upd = array();
            foreach ($set as $c => $v) $upd[] = "`$c` = $v";
            safe_w_sql("INSERT INTO AuthShare (AsToCode, `" . implode('`, `', array_keys($set)) . "`) VALUES ("
                . StrSafe_DB($code) . ", " . implode(', ', $set) . ") ON DUPLICATE KEY UPDATE " . implode(', ', $upd));
        }
    }
    if (!empty($share['clubs']) && is_array($share['clubs']) && isset($schema['AuthShareClub'])) {
        foreach (array_slice($share['clubs'], 0, 500) as $scope) {
            if (!is_scalar($scope) || trim((string) $scope) === '') continue;
            safe_w_sql("INSERT IGNORE INTO AuthShareClub (AscToCode, AscScope) VALUES ("
                . StrSafe_DB($code) . ", " . StrSafe_DB(trim((string) $scope)) . ")");
        }
    }
}
