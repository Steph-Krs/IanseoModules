<?php
/**
 * lib/adopt.php — registration data kept across a RE-IMPORT.
 *
 * Problem (Common/Fun_TourDelete.php:tour_import): re-importing a newer version of a competition
 * already there (SAME ToCode) DELETES the old tournament and creates a new one with a DIFFERENT
 * ToId. Every BK_ table is tied to the ToId → they are orphaned, and the online registrations
 * (Entries) disappear with the old tournament.
 *
 * Solution (same principle as PRONO): BookingCompetitions is anchored on the (stable) ToCode. When
 * the organiser opens the new version, bk_adopt_check() finds the orphan (same code, different
 * ToId) and bk_adopt():
 *   1. moves every table tied to the ToId from the old one to the new one;
 *   2. reconciles the registrations with the new import:
 *      - on both sides             → linked again (placement/departure of the NEW IMPORT);
 *        different category        → 'category' conflict (import kept, organiser decides);
 *      - only in booking           → INJECTED AGAIN into the new version;
 *      - only in the import        → captured (visible in the archer's space), WITHOUT
 *        payment information (BrByRole='IMPORT').
 *
 * ⚠️ Reuses bk_register() for the injection (tested write path, core recomputation hooks)
 * rather than creating an Entry by hand.
 */

if (defined('BK_ADOPT_LOADED')) return;
define('BK_ADOPT_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/registration.php';   // bk_register, bk_lookup_licence, bk_comp_finished
require_once __DIR__ . '/payment.php';        // bk_shp (points of sale follow a re-import)
require_once __DIR__ . '/orgwishes.php';      // wishes of the organiser's own entries

/** ToCode (stable) of a LIVE competition. '' when the tournament does not exist (any more). */
function bk_tour_code($tourId)
{
    $r = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = " . intval($tourId)));
    return $r ? trim((string) $r->ToCode) : '';
}

/**
 * Old orphan tournament matching this code (booking data of a previous version), or 0. The most
 * recent previous version is taken.
 *
 * Only a tournament that no longer exists is an orphan: a re-import deletes the old version. A
 * competition that still exists under another code was RENAMED by its organiser, and creating a
 * new one with the freed code is a deliberate fresh start — its settings must stay where they
 * are (real bug on the test server: a renamed example lost its settings to the new competition).
 *
 * Nor does the code say whose the data are: it is public, and free again once its competition is
 * deleted. Only what the owner of the new competition had is given back to them ($any: whoever had
 * it, the administrator's decision).
 */
function bk_adopt_orphan($newId, $code, $any = false)
{
    $newId = intval($newId);
    $code  = trim((string) $code);
    if ($code === '') return 0;
    $owner = $any ? null : bk_adopt_owner($code);
    $r = safe_fetch(safe_r_sql("SELECT BcTournament FROM BookingCompetitions
        LEFT JOIN Tournament ON ToId = BcTournament
        WHERE BcCode = " . StrSafe_DB($code) . " AND BcTournament <> $newId AND ToId IS NULL"
        . ($owner === null ? '' : " AND BcLastOwner IN ('', " . StrSafe_DB($owner) . ")") . "
        ORDER BY BcTournament DESC LIMIT 1"));
    return $r ? intval($r->BcTournament) : 0;
}

/**
 * Owner of the competition with this code, as BcLastOwner writes it. A competition just created by
 * an organiser is theirs, before the register says so (aut_adopt_claims, next request). null when
 * nobody is to be told from another: no accounts, or a competition the administrator or the server
 * console keeps without an owner.
 */
function bk_adopt_owner($code)
{
    global $CFG;
    if (empty($CFG->USERAUTH)) return null;
    $own = safe_fetch(safe_r_sql("SELECT AsOwnerRole, AsOwnerScope FROM AuthShare WHERE AsToCode = " . StrSafe_DB($code)));
    if ($own && $own->AsOwnerRole !== '') return $own->AsOwnerRole . ' ' . $own->AsOwnerScope;
    if (bk_adopt_is_admin()) return null;
    return ($_SESSION['AUTH_ROLE'] ?? '') . ' ' . ($_SESSION['AUTH_SCOPE'] ?? '');
}

/** The administrator of the server, or its console: the only ones to give the data to somebody else. */
function bk_adopt_is_admin()
{
    return !empty($_SESSION['AUTH_ROOT']) || aut_is_localhost();
}

/**
 * Keeps the re-import anchor in step with the live code: a competition renamed in ianseo must not
 * keep answering to its former code. Cheap (one indexed UPDATE that usually changes nothing).
 */
function bk_adopt_sync_codes()
{
    safe_w_sql("UPDATE BookingCompetitions
        INNER JOIN Tournament ON ToId = BcTournament
        SET BcCode = ToCode
        WHERE BcCode <> ToCode COLLATE utf8mb4_unicode_ci");
}

/** Does the competition (new ToId) already have booking data of its own? */
function bk_has_booking_data($tourId)
{
    $tourId = intval($tourId);
    $r = safe_fetch(safe_r_sql("SELECT
        (SELECT COUNT(*) FROM BookingCompetitions  WHERE BcTournament = $tourId)
      + (SELECT COUNT(*) FROM BookingRegistrations WHERE BrTournament = $tourId)
      + (SELECT COUNT(*) FROM BookingPayments      WHERE PyTournament = $tourId)
      + (SELECT COUNT(*) FROM BookingLedger        WHERE BlgTournament = $tourId) AS n"));
    return $r && intval($r->n) > 0;
}

/**
 * Cheap trigger, called when a competition is opened on the organiser side. Does nothing (one
 * indexed SELECT) while there is nothing to adopt. Starts the adoption ONLY when the new
 * competition has no booking data of its own yet and an orphan with the same code exists.
 * Keeps the report in the session for the admin page to show. Returns the report or null; data of
 * another owner: ['ok' => false, 'reason' => 'other_owner'], and nothing moves ($any: see bk_adopt_orphan).
 */
function bk_adopt_check($tourId, $any = false)
{
    bk_schema();
    $tourId = intval($tourId);
    if ($tourId <= 0) return null;
    bk_adopt_sync_codes();

    // Already has its own data? → either already adopted, or a competition not concerned.
    if (bk_has_booking_data($tourId)) return null;

    $code = bk_tour_code($tourId);
    if ($code === '') return null;
    if (!bk_adopt_orphan($tourId, $code, $any)) {
        return bk_adopt_orphan($tourId, $code, true) ? array('ok' => false, 'reason' => 'other_owner') : null;
    }

    $report = bk_adopt($tourId, $any);
    if ($report && !empty($report['ok'])) {
        $_SESSION['BK_ADOPT_REPORT'] = $report;
        bk_log('REIMPORT_ADOPT', 'tour=' . $tourId . ' from=' . $report['old']);
    }
    return $report;
}

/** Report of the last adoption (shown once by the admin page). */
function bk_adopt_report_pull()
{
    if (empty($_SESSION['BK_ADOPT_REPORT'])) return null;
    $r = $_SESSION['BK_ADOPT_REPORT'];
    unset($_SESSION['BK_ADOPT_REPORT']);
    return $r;
}

/** Records an inconsistency for the organiser to settle. */
function bk_reimport_conflict($tourId, $code, $licence, $name, $kind, $enId, $booking, $import)
{
    safe_w_sql("INSERT INTO BookingReimportConflicts SET
        RcTournament = " . intval($tourId) . ",
        RcCode = "     . StrSafe_DB((string) $code) . ",
        RcLicence = "  . StrSafe_DB((string) $licence) . ",
        RcName = "     . StrSafe_DB(mb_substr((string) $name, 0, 120)) . ",
        RcKind = "     . StrSafe_DB((string) $kind) . ",
        RcEnId = "     . intval($enId) . ",
        RcBooking = "  . StrSafe_DB(json_encode($booking, JSON_UNESCAPED_UNICODE)) . ",
        RcImport = "   . StrSafe_DB(json_encode($import, JSON_UNESCAPED_UNICODE)));
}

/** Unsettled inconsistencies of a competition (for the admin page). */
function bk_reimport_conflicts($tourId, $onlyOpen = true)
{
    bk_schema();
    $tourId = intval($tourId);
    $w = "RcTournament = $tourId" . ($onlyOpen ? " AND RcResolved = 0" : '');
    $out = array();
    $q = safe_r_sql("SELECT * FROM BookingReimportConflicts WHERE $w ORDER BY RcKind, RcName");
    while ($r = safe_fetch($q)) $out[] = $r;
    return $out;
}

/** Registrations captured from the import (entered outside the module, without payment). */
function bk_reimport_imported($tourId)
{
    bk_schema();
    $tourId = intval($tourId);
    $out = array();
    $q = safe_r_sql("SELECT BookingRegistrations.*, EnFirstName, EnName, EnDivision, EnClass
        FROM BookingRegistrations
        INNER JOIN Entries ON EnId = BrEnId
        WHERE BrTournament = $tourId AND BrByRole = 'IMPORT'
        ORDER BY EnFirstName, EnName");
    while ($r = safe_fetch($q)) $out[] = $r;
    return $out;
}

/**
 * Injects a booking registration (missing from the new import) into the new competition again,
 * through the standard write path. Keeps the original author, date and validation status.
 * Returns ['ok'=>bool, 'msg'=>...].
 */
function bk_adopt_reinject($newId, $reg)
{
    $lue = bk_lookup_licence($reg->BrLicence);
    if (!$lue) {
        return array('ok' => false, 'msg' => bk_t('AdLicUnknown'));
    }
    $by = array(
        'archer' => intval($reg->BrArcher),
        'role'   => (string) $reg->BrByRole,
        'who'    => (string) $reg->BrBy,
    );
    $opts = array(
        'face'   => intval($reg->BrFace),
        'letter' => (string) $reg->BrWantLetter,
        'with'   => (string) $reg->BrWantWith,
        'events' => (isset($reg->BrEvOpts) && $reg->BrEvOpts !== null) ? intval($reg->BrEvOpts) : null,
        'skip_capacity' => true,   // injection of a past registration: never refused by the admission check
    );
    $res = bk_register($newId, $lue, $reg->BrDivision, $reg->BrClass,
        intval($reg->BrSession), (string) $reg->BrRequest, $by, $opts);
    if (empty($res['ok'])) {
        return array('ok' => false, 'msg' => $res['msg'] ?? bk_t('AdFailed'));
    }
    $newEn = intval($res['enid']);
    // bk_register computed BrValidated again (validation mode) and set BrCreated=now: the
    // original values are restored, then the old orphan row is deleted.
    safe_w_sql("UPDATE BookingRegistrations SET
        BrValidated = " . intval($reg->BrValidated) . ",
        BrCreated = "   . StrSafe_DB((string) $reg->BrCreated) . "
        WHERE BrEnId = $newEn");
    safe_w_sql("DELETE FROM BookingRegistrations WHERE BrId = " . intval($reg->BrId));
    return array('ok' => true, 'enid' => $newEn);
}

/* ------------------------------------------------------------------ */
/* Settling the inconsistencies (admin/reimport.php page)             */
/* ------------------------------------------------------------------ */

/** Marks an inconsistency as settled. */
function bk_reimport_resolve($rcId)
{
    safe_w_sql("UPDATE BookingReimportConflicts SET RcResolved = 1 WHERE RcId = " . intval($rcId));
}

/**
 * Applies the category of the booking registration to the import's Entry ('category'
 * conflict). The import's PLACEMENT is kept (QuTarget unchanged) and only the category changes —
 * edited in place, like PopEdit.php, followed by the recomputation hooks.
 */
function bk_reimport_apply_booking($tourId, $rc)
{
    $tourId = intval($tourId);
    $enId   = intval($rc->RcEnId);
    $book   = json_decode((string) $rc->RcBooking, true);
    if (!$enId || !is_array($book) || empty($book['division']) || empty($book['class'])) {
        return array('ok' => false, 'msg' => bk_t('AdIncomplete'));
    }
    $division = (string) $book['division'];
    $class    = (string) $book['class'];

    return bk_with_tournament($tourId, function () use ($tourId, $enId, $division, $class) {
        $now = date('Y-m-d H:i:s');

        $r = safe_fetch(safe_r_sql("SELECT (DivAthlete AND ClAthlete) AS Athlete
            FROM Divisions INNER JOIN Classes ON DivTournament = ClTournament
            WHERE DivTournament = $tourId
              AND DivId = " . StrSafe_DB($division) . "
              AND ClId  = " . StrSafe_DB($class)));
        if (!$r || !$r->Athlete) return array('ok' => false, 'msg' => bk_t('AdBadCategory'));

        $face = 0;
        $all = getTargets(true);
        if (!empty($all[$division][$class])) {
            $ids  = array_map('intval', array_keys($all[$division][$class]));
            $face = $ids[0];
        }

        safe_w_sql("UPDATE Entries SET
            EnDivision = " . StrSafe_DB($division) . ",
            EnClass = "    . StrSafe_DB($class) . ",
            EnAgeClass = " . StrSafe_DB($class) . ",
            EnAthlete = 1,
            EnTargetFace = $face,
            EnMainInfoUpdate = '$now', EnTimestamp = '$now'
            WHERE EnId = $enId");

        $p = Params4Recalc($enId);
        if ($p !== false) {
            list($indF, $teamF, $country, $div, $cl, $subCl, $zero) = $p;
            RecalculateShootoffAndTeams($indF, $teamF, $country, $div, $cl, $subCl, $zero);
            $t = safe_fetch(safe_r_sql("SELECT ToNumDist FROM Tournament WHERE ToId = $tourId"));
            if ($t) for ($i = 0; $i < intval($t->ToNumDist); $i++) CalcQualRank($i, $div . $cl);
            MakeIndAbs();
        }
        checkAgainstLUE($enId);

        safe_w_sql("UPDATE BookingRegistrations SET
            BrDivision = " . StrSafe_DB($division) . ",
            BrClass = "    . StrSafe_DB($class) . ",
            BrFace = $face WHERE BrEnId = $enId");

        return array('ok' => true);
    });
}

/** Booking orphan row not injected yet (Entry gone) for a licence. */
function bk_reimport_orphan_row($tourId, $licence)
{
    $tourId = intval($tourId);
    return safe_fetch(safe_r_sql("SELECT BookingRegistrations.* FROM BookingRegistrations
        LEFT JOIN Entries ON EnId = BrEnId
        WHERE BrTournament = $tourId
          AND BrLicence = " . StrSafe_DB((string) $licence) . "
          AND BrByRole <> 'IMPORT'
          AND EnId IS NULL
        ORDER BY BrId LIMIT 1")) ?: null;
}

/** New try at injecting a 'reinject' conflict. */
function bk_reimport_retry($tourId, $rc)
{
    $reg = bk_reimport_orphan_row($tourId, $rc->RcLicence);
    if (!$reg) return array('ok' => false, 'msg' => bk_t('AdTraceGone'));
    return bk_adopt_reinject($tourId, $reg);
}

/** Gives up an injection: deletes the orphan trace. */
function bk_reimport_drop($tourId, $rc)
{
    $reg = bk_reimport_orphan_row($tourId, $rc->RcLicence);
    if ($reg) safe_w_sql("DELETE FROM BookingRegistrations WHERE BrId = " . intval($reg->BrId));
    return array('ok' => true);
}

/**
 * REMOVES a registration from the competition (Entry deleted from the ianseo core +
 * BookingRegistrations row). ADMINISTRATOR action (no archer authentication): only for the
 * re-import reconciliation. Follows bk_unregister exactly (deleteArcher + event promotion +
 * recomputation hooks), so rankings/teams are not left outdated.
 */
function bk_reimport_remove_entry($tourId, $enId)
{
    $tourId = intval($tourId);
    $enId   = intval($enId);
    if (!$enId) return array('ok' => false, 'msg' => bk_t('AdRegMissing'));
    require_once __DIR__ . '/sessionrules.php';
    bk_session_autoopen($tourId);   // the departure still full: what it opens stays open

    return bk_with_tournament($tourId, function () use ($tourId, $enId) {
        if (IsBlocked(BIT_BLOCK_PARTICIPANT)) return array('ok' => false, 'msg' => bk_t('AdLocked'));

        $old = safe_fetch(safe_r_sql("SELECT EnCode, EnDivision, " . implode(', ', bk_event_cols()) . "
            FROM Entries WHERE EnId = $enId AND EnTournament = $tourId"));
        if (!$old) { safe_w_sql("DELETE FROM BookingRegistrations WHERE BrEnId = $enId"); return array('ok' => true); }

        $p = Params4Recalc($enId);
        deleteArcher($enId);

        // The shoot that took part in the events is removed while another shoot with the same
        // weapon remains: the first remaining one of the competition takes them over, otherwise
        // the archer would leave the ranking while still registered (lib/registration.php).
        bk_events_after_removal($tourId, $old);

        if ($p !== false) {
            list($indF, $teamF, $country, $div, $cl, $subCl, $zero) = $p;
            RecalculateShootoffAndTeams($indF, $teamF, $country, $div, $cl, $subCl, $zero);
            $t = safe_fetch(safe_r_sql("SELECT ToNumDist FROM Tournament WHERE ToId = $tourId"));
            if ($t) for ($i = 0; $i < intval($t->ToNumDist); $i++) CalcQualRank($i, $div . $cl);
            MakeIndAbs();
        }

        safe_w_sql("DELETE FROM BookingRegistrations WHERE BrEnId = $enId");
        return array('ok' => true);
    });
}

/**
 * Applies a decision to a conflict depending on the SIDE chosen ('import' | 'booking').
 * Meaning per type:
 *   category    import → keep the import's category; booking → apply the licensee's.
 *   onlybooking import → REMOVE the registration (the import does not have it);
 *                booking → keep it (already injected again).
 *   onlyimport  import → keep the participant (already visible);
 *                booking → REMOVE them from the competition (Entry deleted).
 *   reinject    import → give up the trace; booking → try the injection again.
 * Returns ['ok'=>bool, 'msg'=>...]. Marks the conflict settled on success.
 */
function bk_reimport_apply($tourId, $rc, $side)
{
    $side = ($side === 'booking') ? 'booking' : 'import';
    $kind = (string) $rc->RcKind;
    $r = array('ok' => true);

    if ($kind === 'category') {
        if ($side === 'booking') $r = bk_reimport_apply_booking($tourId, $rc);
        // import → nothing to do (the import is already in place).
    } elseif ($kind === 'onlybooking') {
        if ($side === 'import') $r = bk_reimport_remove_entry($tourId, intval($rc->RcEnId));
        // booking → keep (already injected again).
    } elseif ($kind === 'onlyimport') {
        if ($side === 'booking') $r = bk_reimport_remove_entry($tourId, intval($rc->RcEnId));
        // import → keep (already captured).
    } elseif ($kind === 'reinject') {
        if ($side === 'booking') { $r = bk_reimport_retry($tourId, $rc); }
        else { $r = bk_reimport_drop($tourId, $rc); }
    }

    if (!empty($r['ok'])) bk_reimport_resolve(intval($rc->RcId));
    return $r;
}

/**
 * Global button: settles ALL the unsettled conflicts on the same side. Returns a report (handled,
 * removed, failures). May take a while with many deletions.
 */
function bk_reimport_bulk($tourId, $side)
{
    $out = array('done' => 0, 'removed' => 0, 'fail' => 0);
    foreach (bk_reimport_conflicts($tourId) as $rc) {
        $before = $rc->RcKind;
        $r = bk_reimport_apply($tourId, $rc, $side);
        if (!empty($r['ok'])) {
            $out['done']++;
            if (($side === 'import' && $before === 'onlybooking') ||
                ($side === 'booking' && $before === 'onlyimport')) $out['removed']++;
        } else {
            $out['fail']++;
        }
    }
    return $out;
}

/**
 * Every table of the module that carries a competition: [table => column], read from the schema
 * (bk_xfer_schema): one added later follows a re-import without being named here. BookingCompetitions
 * apart: it is the anchor. Accounts of the payments journal are licences, they follow as they are; an
 * account "#<EnId>" (participant without a licence) keeps the old EnId and shows apart, with its
 * payments. A promoted row of the waiting list points at an Entry of the old version: history.
 */
function bk_adopt_tables()
{
    require_once __DIR__ . '/transfer.php';
    $out = array();
    foreach (bk_xfer_schema() as $table => $cols) {
        if ($table === 'BookingCompetitions') continue;
        foreach ($cols as $c => $d) {
            if (!preg_match('/^[A-Z][a-z]+(Tournament|Tour)$/', $c) || !bk_xfer_is_int($d['type'])) continue;
            $out[$table] = $c;
            break;
        }
    }
    return $out;
}

/** Tables made again for the new version: what they say is about the participants of the old one. */
function bk_adopt_dropped()
{
    return array('BookingCheckEntries', 'BookingAutoPlaces', 'BookingFieldUndo', 'BookingReimportConflicts');
}

/** Remembers that competition $old is now $new, for the links already shared (public/boot.php). */
function bk_moved_note($old, $new, $code)
{
    $old = intval($old); $new = intval($new);
    if ($old <= 0 || $new <= 0 || $old === $new) return;
    safe_w_sql("UPDATE BookingMoved SET MvNew = $new WHERE MvNew = $old");
    safe_w_sql("REPLACE INTO BookingMoved SET MvOld = $old, MvNew = $new, MvCode = " . StrSafe_DB(mb_substr((string) $code, 0, 50)));
}

/** Present number of a competition known under $id, 0 when it never was imported again. */
function bk_moved_to($id)
{
    $r = safe_fetch(safe_r_sql("SELECT MvNew FROM BookingMoved INNER JOIN Tournament ON ToId = MvNew WHERE MvOld = " . intval($id)));
    return $r ? intval($r->MvNew) : 0;
}

/**
 * Adopts the booking data of a previous version into the new competition. Call only through
 * bk_adopt_check() (which ensures the preconditions). Returns a report.
 */
function bk_adopt($newId, $any = false)
{
    bk_schema();
    $newId = intval($newId);
    $code  = bk_tour_code($newId);
    if ($code === '') return array('ok' => false, 'reason' => 'no_code');

    $old = bk_adopt_orphan($newId, $code, $any);
    if (!$old) return array('ok' => false, 'reason' => 'no_orphan');

    // Guard: never overwrite booking data already on the new competition (ambiguous case: the
    // organiser would have set booking up again on the new import).
    if (bk_has_booking_data($newId)) {
        return array('ok' => false, 'reason' => 'target_has_data', 'old' => $old, 'new' => $newId);
    }

    $rep = array('ok' => true, 'old' => $old, 'new' => $newId, 'code' => $code,
        'relinked' => 0, 'reinjected' => 0, 'reinject_fail' => 0, 'imported' => 0,
        'category' => 0, 'payments' => 0);

    // How many payments moved (for the report).
    $p = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM BookingPayments WHERE PyTournament = $old"));
    $rep['payments'] = $p ? intval($p->n) : 0;

    // Points of sale (AUTH/shop) follow too, unless the new version already has stands or orders
    // of its own. Schema first: it may run DDL, which would end the transaction below.
    $shopMove = bk_shp() && !safe_fetch(safe_r_sql("SELECT 1 AS x FROM ShopStands WHERE SdTournament = $newId
        UNION SELECT 1 FROM ShopOrders WHERE ShTournament = $newId LIMIT 1"));
    $shopOld = $shopMove && safe_fetch(safe_r_sql("SELECT SgTournament FROM ShopSettings WHERE SgTournament = $old"));

    // ---- Phase A: move the tables tied to the ToId (old → new) ----
    $tables = bk_adopt_tables();   // read before the transaction
    safe_w_sql("START TRANSACTION");
    safe_w_sql("UPDATE BookingCompetitions SET BcTournament = $newId, BcCode = " . StrSafe_DB($code) . ", BcLastOwner = '' WHERE BcTournament = $old");
    // The settings of the old version win (its public key is the one printed on the posters): an
    // empty row made by a visit to the new version goes.
    if ($shopMove && $shopOld) safe_w_sql("DELETE FROM ShopSettings WHERE SgTournament = $newId");
    foreach ($tables as $tb => $col) {
        if (in_array($tb, bk_adopt_dropped(), true)) {
            safe_w_sql("DELETE FROM $tb WHERE $col = $old");
            continue;
        }
        // Points of sale of its own on the new version: those of the old one stay where they are,
        // but for the closings of the desk's till, which go with the payments journal (its lines
        // point to them: left behind, closed lines would vanish from the open till).
        if (strpos($tb, 'Shop') === 0 && !$shopMove && $tb !== 'ShopDeskCloses') continue;
        safe_w_sql("UPDATE IGNORE $tb SET $col = $newId WHERE $col = $old");
    }
    bk_moved_note($old, $newId, $code);
    safe_w_sql("COMMIT");
    // A former shop that was waiting on the old version (no longer in Tournament) moves now.
    if (bk_shp()) {
        require_once dirname(__DIR__, 2) . '/shop/lib/legacy.php';
        shp_legacy_migrate();
    }

    // ---- Phase B: reconcile the registrations with the new import ----

    // Booking registrations (now on the new ToId, but BrEnId still points to the deleted
    // Entries). Captured in an array: the loop changes the table.
    $regs = array();
    $q = safe_r_sql("SELECT * FROM BookingRegistrations WHERE BrTournament = $newId ORDER BY BrId");
    while ($r = safe_fetch($q)) $regs[] = $r;

    // Entries of the new import, indexed by licence (each one "to be claimed").
    $importByLic = array();
    $q = safe_r_sql("SELECT EnId, EnCode, EnDivision, EnClass, EnTargetFace,
                EnFirstName, EnName, QuSession, QuTarget
        /* ⚠ One of the few places of the module where Qualifications is LEFT joined, and it
           must stay so. Elsewhere the relation is 1:1 (INNER JOIN) because the core repairs
           it at the top of Partecipants/index.php — but here the competition HAS JUST been
           imported and that screen was never opened. An INNER JOIN would leave an archer
           without a placement row out of the per-licence index: the reconciliation would
           believe them absent in the import and inject a duplicate. */
        FROM Entries LEFT JOIN Qualifications ON QuId = EnId
        WHERE EnTournament = $newId");
    while ($e = safe_fetch($q)) {
        $lic = trim((string) $e->EnCode);
        $importByLic[$lic][] = array('e' => $e, 'claimed' => false);
    }

    // Matching, one booking registration at a time. Indexed straight into $importByLic (no
    // reference: `=& $importByLic[$lic]` would create a null entry for a missing licence, then
    // walked through as a new participant).
    foreach ($regs as $reg) {
        $lic = trim((string) $reg->BrLicence);
        $pickIdx = -1;

        if (!empty($importByLic[$lic])) {
            // Priority: same departure AND same bow; then same departure; then same bow; then
            // any unclaimed Entry of this licence.
            $prefs = array(
                function ($e) use ($reg) { return intval($e->QuSession) === intval($reg->BrSession) && (string) $e->EnDivision === (string) $reg->BrDivision; },
                function ($e) use ($reg) { return intval($e->QuSession) === intval($reg->BrSession); },
                function ($e) use ($reg) { return (string) $e->EnDivision === (string) $reg->BrDivision; },
                function ($e) { return true; },
            );
            foreach ($prefs as $ok) {
                foreach ($importByLic[$lic] as $i => $cand) {
                    if ($cand['claimed']) continue;
                    if ($ok($cand['e'])) { $pickIdx = $i; break; }
                }
                if ($pickIdx >= 0) break;
            }
        }

        if ($pickIdx >= 0) {
            $e = $importByLic[$lic][$pickIdx]['e'];
            $importByLic[$lic][$pickIdx]['claimed'] = true;
            $enId = intval($e->EnId);

            // Placement / departure: the NEW IMPORT decides (the snapshot is synchronised).
            $catDiff = ((string) $e->EnDivision !== (string) $reg->BrDivision)
                    || ((string) $e->EnClass    !== (string) $reg->BrClass);
            safe_w_sql("UPDATE BookingRegistrations SET
                BrEnId = $enId,
                BrDivision = " . StrSafe_DB((string) $e->EnDivision) . ",
                BrClass = "    . StrSafe_DB((string) $e->EnClass) . ",
                BrSession = "  . intval($e->QuSession) . ",
                BrFace = "     . intval($e->EnTargetFace) . "
                WHERE BrId = " . intval($reg->BrId));
            $rep['relinked']++;

            if ($catDiff) {
                // Same person + same departure, different category: the import is kept, the
                // organiser confirms on the dedicated page.
                $rep['category']++;
                bk_reimport_conflict($newId, $code, $lic,
                    trim($e->EnFirstName . ' ' . $e->EnName), 'category', $enId,
                    array('division' => $reg->BrDivision, 'class' => $reg->BrClass),
                    array('division' => $e->EnDivision, 'class' => $e->EnClass));
            }
        } else {
            // Missing from the import → injected into the new version (safe default: never lose
            // an online registration). Recorded as an 'onlybooking' conflict so the organiser
            // can KEEP it (default) or REMOVE it (the import does not have it).
            $res = bk_adopt_reinject($newId, $reg);
            if (!empty($res['ok'])) {
                $rep['reinjected']++;
                $nm = '';
                $ne = safe_fetch(safe_r_sql("SELECT EnFirstName, EnName FROM Entries WHERE EnId = " . intval($res['enid'])));
                if ($ne) $nm = trim($ne->EnFirstName . ' ' . $ne->EnName);
                bk_reimport_conflict($newId, $code, $lic, $nm, 'onlybooking', intval($res['enid']),
                    array('division' => $reg->BrDivision, 'class' => $reg->BrClass, 'session' => $reg->BrSession),
                    null);
            } else {
                $rep['reinject_fail']++;
                bk_reimport_conflict($newId, $code, $lic,
                    '', 'reinject', 0,
                    array('division' => $reg->BrDivision, 'class' => $reg->BrClass,
                          'session' => $reg->BrSession, 'msg' => $res['msg'] ?? ''),
                    null);
                // The old orphan row is kept for tracing / manual handling.
            }
        }
    }

    // Participants ONLY in the import (entered outside the module) → captured in the archer's
    // space (BrByRole='IMPORT'), without payment information (safe default: a participant is
    // never deleted without a decision). Recorded as 'onlyimport' conflicts so the organiser
    // can KEEP them (default) or REMOVE them from the competition ("booking side" choice).
    $now = date('Y-m-d H:i:s');
    foreach ($importByLic as $lic => $cands) {
        foreach ($cands as $cand) {
            if ($cand['claimed']) continue;
            $e = $cand['e'];
            safe_w_sql("INSERT INTO BookingRegistrations SET
                BrEnId = "     . intval($e->EnId) . ",
                BrTournament = $newId,
                BrArcher = 0,
                BrLicence = "  . StrSafe_DB((string) $e->EnCode) . ",
                BrByRole = 'IMPORT',
                BrBy = 'import',
                BrRequest = NULL,
                BrWantLetter = '', BrWantWith = '',
                BrValidated = 1,
                BrDivision = " . StrSafe_DB((string) $e->EnDivision) . ",
                BrClass = "    . StrSafe_DB((string) $e->EnClass) . ",
                BrSession = "  . intval($e->QuSession) . ",
                BrFace = "     . intval($e->EnTargetFace) . ",
                BrCreated = "  . StrSafe_DB($now));
            $rep['imported']++;
            bk_reimport_conflict($newId, $code, (string) $e->EnCode,
                trim($e->EnFirstName . ' ' . $e->EnName), 'onlyimport', intval($e->EnId),
                null,
                array('division' => $e->EnDivision, 'class' => $e->EnClass, 'session' => $e->QuSession));
        }
    }
    bk_org_wishes_adopt($newId);

    return $rep;
}
