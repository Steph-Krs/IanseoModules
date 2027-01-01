<?php
/**
 * lib/schema.php — creation and migration of the BK_* tables.
 *
 * Collation: utf8mb4_unicode_ci. The ianseo tables may be in utf8mb4_0900_ai_ci or _as_ci
 * depending on the server; any join between a VARCHAR column of here and a VARCHAR column of
 * ianseo carries COLLATE utf8mb4_unicode_ci on the BK_ side, otherwise MySQL 8 gives error 1267.
 *
 * Migration rule (lesson of REPARTITION_EPREUVES): a bk_colonne($table, …) is ALWAYS placed
 * AFTER the CREATE TABLE IF NOT EXISTS of $table, even when the table seems "surely there
 * already" — otherwise the ALTER fails on a new installation and stops the whole function.
 */

if (!defined('BK_SCHEMA_VERSION')) define('BK_SCHEMA_VERSION', 65);

// Every library of the module loads this file: the right "now" and the texts come with it.
require_once __DIR__ . '/clock.php';
require_once __DIR__ . '/lang.php';
require_once dirname(__DIR__, 2) . '/names-lib.php';

/** Collation suffix to put after a BK_ column joined to an ianseo one. */
function bk_coll()
{
    return ' COLLATE utf8mb4_unicode_ci ';
}

/** Adds a column when missing (MySQL < 8.0.29 has no ADD COLUMN IF NOT EXISTS). */
function bk_colonne($table, $colonne, $definition)
{
    // Never fatal: on a missing table the ALTER would kill the whole schema function
    // (safe_error exits). Returning false self-heals: the body replays next session.
    $t = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . StrSafe_DB($table)));
    if (!$t || intval($t->n) === 0) return false;
    $rs = safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = " . StrSafe_DB($table) . "
          AND COLUMN_NAME = " . StrSafe_DB($colonne));
    $r = $rs ? safe_fetch($rs) : null;
    if ($r && intval($r->n) === 0) {
        safe_w_sql("ALTER TABLE `$table` ADD COLUMN `$colonne` $definition");
        return true;
    }
    return false;
}

/** Adds an index when missing ($definition: "KEY name (cols)" or "UNIQUE KEY …"); never fatal. */
function bk_index($table, $name, $definition)
{
    $t = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . StrSafe_DB($table)));
    if (!$t || intval($t->n) === 0) return false;
    $r = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . StrSafe_DB($table) . "
          AND INDEX_NAME = " . StrSafe_DB($name)));
    if ($r && intval($r->n) === 0) {
        safe_w_sql("ALTER TABLE `$table` ADD $definition");
        return true;
    }
    return false;
}

/** Creates the tables when needed. Idempotent, guarded by a session flag. */
function bk_schema()
{
    aut_table_names();   // before any CREATE: see names-lib.php
    $flag = '_bk_schema_v' . BK_SCHEMA_VERSION;
    if (!empty($_SESSION[$flag])) return;

    // Licensee accounts. Empty BaPassword = SSO account (sentinel for the relay to the licensee
    // space, same convention as AuthUsers.AuPassword).
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingArchers (
        BaId         INT AUTO_INCREMENT PRIMARY KEY,
        BaLicence    VARCHAR(25)  NOT NULL,
        BaPassword   VARCHAR(255) NOT NULL DEFAULT '',
        BaEmail      VARCHAR(128) NOT NULL DEFAULT '',
        BaFamilyName VARCHAR(60)  NOT NULL DEFAULT '',
        BaName       VARCHAR(30)  NOT NULL DEFAULT '',
        BaClubCode   VARCHAR(10)  NOT NULL DEFAULT '',
        BaActive     TINYINT      NOT NULL DEFAULT 1,
        BaLastLogin  DATETIME     NULL,
        BaCreated    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY BaLicenceIdx (BaLicence)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v18: Exalto id ("personne_id") read on the home page of the licensee space at sign-in —
    // needed for the URL of the licence certificate (…/pdf/p/{id}/{season}). It is NOT the
    // licence number (they differ). A plain internal federation id, not a secret; never hard
    // coded (captured for each archer).
    bk_colonne('BookingArchers', 'BaExaltoId', "VARCHAR(16) NOT NULL DEFAULT '' AFTER BaLicence");

    // v19: timestamped + versioned acceptance of the terms of use (BaCguVer = accepted
    // version; BaCguAt = date/time). Asked again when the version changes (legal-lib.php).
    bk_colonne('BookingArchers', 'BaCguVer', "VARCHAR(16) NOT NULL DEFAULT '' AFTER BaExaltoId");
    bk_colonne('BookingArchers', 'BaCguAt',  "DATETIME NULL AFTER BaCguVer");

    // OPTIONAL 2FA (TOTP), turned on by the licensee from their space (never forced). Same
    // scheme as AuthUsers (standalone copy, see lib/totp.php). Reset by the administrator
    // (lost phone) from the Accounts page.
    bk_colonne('BookingArchers', 'BaTotpSecret',   "VARCHAR(64) NOT NULL DEFAULT '' AFTER BaActive");
    bk_colonne('BookingArchers', 'BaTotpEnabled',  "TINYINT NOT NULL DEFAULT 0 AFTER BaTotpSecret");
    bk_colonne('BookingArchers', 'BaTotpLastSlot', "BIGINT NOT NULL DEFAULT 0 AFTER BaTotpEnabled");

    // v59: display preferences of the archer, found again on any device (prefs-lib.php).
    bk_colonne('BookingArchers', 'BaPrefs', "VARCHAR(1000) NOT NULL DEFAULT ''");

    // Token sessions: only the HASH is stored (a PHP session dump gives no reusable secret).
    // Same principle as AuthSessions.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingSessions (
        BkId        INT AUTO_INCREMENT PRIMARY KEY,
        BkArcher    INT      NOT NULL,
        BkTokenHash CHAR(64) NOT NULL,
        BkCreated   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        BkLastSeen  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        BkIP        VARCHAR(45)  NOT NULL DEFAULT '',
        BkUA        VARCHAR(160) NOT NULL DEFAULT '',
        UNIQUE KEY BkTokenIdx (BkTokenHash),
        KEY BkArcherIdx (BkArcher)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Log: also used against brute force and enumeration (creating an account queries the
    // licensee base — to protect as much as the sign-in itself).
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingLog (
        BlId    INT AUTO_INCREMENT PRIMARY KEY,
        BlWhen  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        BlUser  VARCHAR(64) NOT NULL DEFAULT '',
        BlIP    VARCHAR(45) NOT NULL DEFAULT '',
        BlEvent VARCHAR(32) NOT NULL,
        KEY BlWhenIdx (BlWhen),
        KEY BlUserIdx (BlUser)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v55 — who acted, when it is not the archer concerned (an organiser, a clubmate).
    bk_colonne('BookingLog', 'BlBy', "VARCHAR(64) NOT NULL DEFAULT '' AFTER BlUser");

    // Opening of the registration per competition. The FIELD settings (targets, departures,
    // distances, faces, rhythm) are NOT copied here: they are read from Session /
    // DistanceInformation / TargetFaces / TournamentDistances.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingCompetitions (
        BcTournament   INT NOT NULL PRIMARY KEY,
        BcOpen         TINYINT  NOT NULL DEFAULT 0,
        BcOpenFrom     DATETIME NULL,
        BcOpenTo       DATETIME NULL,
        BcRestrictKind VARCHAR(4)  NOT NULL DEFAULT '',
        BcRestrictCode VARCHAR(16) NOT NULL DEFAULT '',
        BcRestrictTo   DATETIME NULL,
        BcMaxPerClubPerTarget TINYINT NOT NULL DEFAULT 2,
        BcMinClubsPerSession  TINYINT NOT NULL DEFAULT 3,
        BcShowAssignment TINYINT NOT NULL DEFAULT 0,
        BcShowGauges     TINYINT NOT NULL DEFAULT 1,
        BcAllowScoresheet TINYINT NOT NULL DEFAULT 0,
        BcFee          DECIMAL(6,2) NOT NULL DEFAULT 0,
        BcUpdated      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Wishes offered to the archer when registering (set by the organiser). Default: all three
    // (v54, user's choice; before: the position on the target only).
    bk_colonne('BookingCompetitions', 'BcWishLetter', "TINYINT NOT NULL DEFAULT 1 AFTER BcAllowScoresheet");
    bk_colonne('BookingCompetitions', 'BcWishWith',   "TINYINT NOT NULL DEFAULT 1 AFTER BcWishLetter");
    bk_colonne('BookingCompetitions', 'BcWishFree',   "TINYINT NOT NULL DEFAULT 1 AFTER BcWishWith");

    // v4: advanced tariff (JSON). Empty = flat fee BcFee (original behaviour). Structure:
    // categories[] (fixed price per bow/class), departures{} (Δ per departure), prov{} (local
    // Δ department/league), rank{} (decreasing Δ for several registrations).
    bk_colonne('BookingCompetitions', 'BcPricing', "LONGTEXT NULL AFTER BcFee");

    // v5: shop (a generalised refreshment stall: souvenirs, accommodation, access…). The
    // shop's own deadline; empty = follows the opening of the registration.
    bk_colonne('BookingCompetitions', 'BcShopUntil', "DATETIME NULL AFTER BcPricing");

    // v6: leave a competition out of the competitor statistics (test / unofficial
    // competition). Default 0 = shown in the statistics.
    bk_colonne('BookingCompetitions', 'BcExcludeStats', "TINYINT NOT NULL DEFAULT 0 AFTER BcShopUntil");

    // v8: means of payment offered by the organiser (JSON). Empty = none.
    // Each entry: {m: means, when: before/onsite/both, info: text}.
    bk_colonne('BookingCompetitions', 'BcPayInfo', "LONGTEXT NULL AFTER BcExcludeStats");

    // v10: manual validation of the registrations. 0 = automatic (as before); 1 = each
    // registration must be validated by the organiser before placement.
    bk_colonne('BookingCompetitions', 'BcManualValidation', "TINYINT NOT NULL DEFAULT 0 AFTER BcPayInfo");

    // v11: competition mandate (JSON) — template, colour and free text blocks.
    // Empty = never set up (the generator then offers its defaults).
    bk_colonne('BookingCompetitions', 'BcMandate', "LONGTEXT NULL AFTER BcManualValidation");

    // v12: visibility of the mandate to the archers, no longer read since 1.26.0 (the publication
    // level alone decides, bk_mandate_visible); the next column is placed after it.
    bk_colonne('BookingCompetitions', 'BcShowMandate', "TINYINT NULL AFTER BcMandate");

    // v13: competition documents the archers may read. Link to the public ianseo.net page
    // (derived from ToOnlineId; empty = no link).
    bk_colonne('BookingCompetitions', 'BcIanseoUrl', "VARCHAR(255) NULL AFTER BcShowMandate");

    // v14: official ianseo documents offered to the archers (the organiser opts in; served
    // through a limited relay that generates the official PDF). 0 = hidden (default).
    bk_colonne('BookingCompetitions', 'BcShowProgram',      "TINYINT NOT NULL DEFAULT 0 AFTER BcIanseoUrl");
    bk_colonne('BookingCompetitions', 'BcShowParticipants', "TINYINT NOT NULL DEFAULT 0 AFTER BcShowProgram");
    bk_colonne('BookingCompetitions', 'BcShowResults',      "TINYINT NOT NULL DEFAULT 0 AFTER BcShowParticipants");

    // Bib: the archer prints their bib (Qualification badge) from the Documents page. Opt-in
    // like the other documents, but served PER ARCHER (each archer prints only their bib and
    // those they registered). ON by default at level 2.
    bk_colonne('BookingCompetitions', 'BcShowDossard',      "TINYINT NOT NULL DEFAULT 0 AFTER BcShowResults");

    // v15: publication level (3-level bar — ergonomic redesign).
    // 1 = no publication (private to the organiser); 2 = simple publication (all automatic);
    // 3 = advanced (everything adjustable). Default 1 (nothing published without an explicit
    // action). BcAdvancedBackup: JSON snapshot of the advanced settings, kept while the
    // competition is at level 2, restored on going back to level 3 ("keep but hide" the
    // advanced settings). The columns stay the EFFECTIVE settings.
    bk_colonne('BookingCompetitions', 'BcPublishLevel',  "TINYINT NOT NULL DEFAULT 1 AFTER BcShowResults");
    bk_colonne('BookingCompetitions', 'BcAdvancedBackup', "LONGTEXT NULL AFTER BcPublishLevel");
    // Migration: competitions already OPEN before the 3-level bar had been set up by hand →
    // level 3 (advanced). Idempotent (no row matches any more once migrated: level 2 sets
    // BcPublishLevel=2, level 1 BcOpen=0).
    safe_w_sql("UPDATE BookingCompetitions SET BcPublishLevel = 3 WHERE BcOpen = 1 AND BcPublishLevel = 1");

    // v16: stable anchor for re-imports. ianseo re-imports an existing competition (same
    // ToCode) by DELETING the old tournament and creating a new one with a DIFFERENT ToId
    // (Common/Fun_TourDelete.php) → every BK_ table (tied to the ToId) is orphaned and the
    // online registrations disappear. The ToCode (stable from one version to the next, like
    // PRONO_Config.PaCfTourCode) is therefore kept to reconnect the data to the new
    // competition. See lib/adopt.php. Filled while the competition is alive; the orphan of a
    // re-import made BEFORE v16 (original Tournament deleted) has no anchor and stays manual —
    // no consequence, the logic looks forward.
    $newCode = bk_colonne('BookingCompetitions', 'BcCode', "VARCHAR(20) NOT NULL DEFAULT '' AFTER BcTournament");
    safe_w_sql("UPDATE BookingCompetitions
        INNER JOIN Tournament ON ToId = BcTournament
        SET BcCode = ToCode
        WHERE BcCode = ''");
    if ($newCode) safe_w_sql("ALTER TABLE BookingCompetitions ADD KEY BcCodeIdx (BcCode)");
    // v65: owner ("CLUB 0123456", "-" = none) of a competition deleted from the server whose code was
    // taken again: only they bring its registrations back (lib/adopt.php). '' = the register of AUTH
    // still says it. Deleted before this version and already forgotten by the register: nobody's.
    if (bk_colonne('BookingCompetitions', 'BcLastOwner', "VARCHAR(30) NOT NULL DEFAULT '' AFTER BcCode")
        && safe_fetch(safe_r_sql("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'AuthShare'"))) {
        safe_w_sql("UPDATE BookingCompetitions
            LEFT JOIN Tournament ON ToId = BcTournament
            LEFT JOIN AuthShare ON AsToCode COLLATE utf8mb4_unicode_ci = BcCode COLLATE utf8mb4_unicode_ci
            SET BcLastOwner = '-'
            WHERE BcCode <> '' AND ToId IS NULL AND AsToCode IS NULL");
    }

    // v17: coordinates of the competition for the MAP (geocoded once from the town ToVenue
    // through the Base Adresse Nationale, then cached). BcGeoSrc = the geocoded value (town) →
    // geocoded again when it changes. NULL = not geocoded yet.
    bk_colonne('BookingCompetitions', 'BcLat',    "DECIMAL(9,6) NULL AFTER BcAdvancedBackup");
    bk_colonne('BookingCompetitions', 'BcLng',    "DECIMAL(9,6) NULL AFTER BcLat");
    bk_colonne('BookingCompetitions', 'BcGeoSrc', "VARCHAR(160) NULL AFTER BcLng");

    // v20: satisfaction survey offered to the archers after the competition. On by
    // default (existing competitions included); forced on at level 2; only a level-3
    // organiser can switch it off. See lib/survey.php.
    bk_colonne('BookingCompetitions', 'BcSurvey', "TINYINT NOT NULL DEFAULT 1 AFTER BcShowDossard");
    // v22: waiting list offered when a departure is full (lib/waitlist.php). Same rule as
    // the survey: always on at level 2, a checkbox at level 3.
    bk_colonne('BookingCompetitions', 'BcWaitlist', "TINYINT NOT NULL DEFAULT 1 AFTER BcSurvey");

    // A registration = one ianseo Entries row + this tracking row (who registered, when, with
    // which special requests). Entries has no notion of who made a registration.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingRegistrations (
        BrId         INT AUTO_INCREMENT PRIMARY KEY,
        BrEnId       INT NOT NULL,
        BrTournament INT NOT NULL,
        BrArcher     INT NOT NULL DEFAULT 0,
        BrLicence    VARCHAR(25) NOT NULL DEFAULT '',
        BrByRole     VARCHAR(8)  NOT NULL DEFAULT 'SELF',
        BrBy         VARCHAR(64) NOT NULL DEFAULT '',
        BrRequest    TEXT NULL,
        BrCreated    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY BrEnIdx (BrEnId),
        KEY BrTourIdx (BrTournament),
        KEY BrArcherIdx (BrArcher)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v47: the archer's registrations are looked up by licence on nearly every page of the archer
    // space (bk_my_registrations): without this index, a scan of every registration of the server
    // (measured: 108 ms per call with 60,000 registrations, 16 ms with the index).
    bk_index('BookingRegistrations', 'BrLicenceIdx', 'KEY BrLicenceIdx (BrLicence)');

    // v3: STRUCTURED wishes, used by the automatic placement (BrRequest stays the free
    // comment, read by the organiser only).
    bk_colonne('BookingRegistrations', 'BrWantLetter', "VARCHAR(2)  NOT NULL DEFAULT '' AFTER BrRequest");
    bk_colonne('BookingRegistrations', 'BrWantWith',   "VARCHAR(25) NOT NULL DEFAULT '' AFTER BrWantLetter");

    // v10: manual validation. BrValidated=1 by default (automatic, as before); in manual mode
    // the new registration arrives at 0 and is NOT placed until the organiser validates it.
    bk_colonne('BookingRegistrations', 'BrValidated', "TINYINT NOT NULL DEFAULT 1 AFTER BrWantWith");

    // v16: snapshot of the registration, to INJECT it AGAIN into a new version of the
    // competition after a re-import (the original Entry is deleted and created again with
    // another EnId — see lib/adopt.php). Filled at registration (bk_register); filled back here
    // from the Entries/Qualifications still there for the registrations already stored.
    $newSnap = bk_colonne('BookingRegistrations', 'BrDivision', "VARCHAR(8) NOT NULL DEFAULT '' AFTER BrValidated");
    bk_colonne('BookingRegistrations', 'BrClass',   "VARCHAR(8) NOT NULL DEFAULT '' AFTER BrDivision");
    bk_colonne('BookingRegistrations', 'BrSession', "SMALLINT NOT NULL DEFAULT 0 AFTER BrClass");
    bk_colonne('BookingRegistrations', 'BrFace',    "INT NOT NULL DEFAULT 0 AFTER BrSession");
    if ($newSnap) {
        safe_w_sql("UPDATE BookingRegistrations
            INNER JOIN Entries ON EnId = BrEnId
            INNER JOIN Qualifications ON QuId = EnId
            SET BrDivision = EnDivision,
                BrClass    = EnClass,
                BrFace     = EnTargetFace,
                BrSession  = QuSession
            WHERE BrDivision = ''");
    }

    // Technical possibilities of the field, target by target and departure by departure.
    // A target WITHOUT a row here is not constrained (everything allowed): the default
    // behaviour, which lets a competition never set up behave exactly as before this table.
    // BtFaces: list of TargetFaces.TfId separated by commas. Empty = all.
    // Distances: a RANGE per target (min..max) plus a default distance, in metres — a target
    // moves between two physical bounds on the field. 0 = not set, so no constraint.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingTargetCaps (
        BtTournament INT NOT NULL,
        BtSession    SMALLINT NOT NULL,
        BtTarget     SMALLINT NOT NULL,
        BtDistances  VARCHAR(120) NOT NULL DEFAULT '',
        BtFaces      VARCHAR(120) NOT NULL DEFAULT '',
        BtUpdated    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (BtTournament, BtSession, BtTarget)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v3: the range replaces the list of distances (BtDistances becomes unused but stays —
    // dropping it would lose the settings of an installation that has not replayed the data
    // migration yet).
    bk_colonne('BookingTargetCaps', 'BtDistDef', "SMALLINT NOT NULL DEFAULT 0 AFTER BtDistances");
    bk_colonne('BookingTargetCaps', 'BtDistMin', "SMALLINT NOT NULL DEFAULT 0 AFTER BtDistDef");
    $bkNewMax = bk_colonne('BookingTargetCaps', 'BtDistMax', "SMALLINT NOT NULL DEFAULT 0 AFTER BtDistMin");
    if ($bkNewMax) {
        // Old lists taken over: the range becomes [min, max] of the declared values, the
        // default the smallest. Gated on the creation of the column → runs only once for the
        // whole installation.
        safe_w_sql("UPDATE BookingTargetCaps SET
            BtDistMin = CAST(SUBSTRING_INDEX(BtDistances, ',', 1) AS UNSIGNED),
            BtDistMax = CAST(SUBSTRING_INDEX(BtDistances, ',', -1) AS UNSIGNED),
            BtDistDef = CAST(SUBSTRING_INDEX(BtDistances, ',', 1) AS UNSIGNED)
            WHERE BtDistances <> ''");
    }

    // Standalone fallback when AUTH is absent: who may register for which club.
    // With AUTH, the scope comes from the session (AUTH_ROLE/AUTH_SCOPE).
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingClubManagers (
        BmId      INT AUTO_INCREMENT PRIMARY KEY,
        BmArcher  INT NOT NULL,
        BmClub    VARCHAR(16) NOT NULL,
        BmCreated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY BmPairIdx (BmArcher, BmClub)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v5 — Shop. Items grouped in free sections (Refreshments, Souvenirs…). Empty SiOptionName
    // = simple item; otherwise variants in BookingShopVariants (own stock per variant). Stock 0 =
    // unlimited; SiMaxPerPerson 0 = unlimited.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingShopItems (
        SiId           INT AUTO_INCREMENT PRIMARY KEY,
        SiTournament   INT NOT NULL,
        SiSection      VARCHAR(60)  NOT NULL DEFAULT '',
        SiLabel        VARCHAR(120) NOT NULL DEFAULT '',
        SiDescription  VARCHAR(255) NOT NULL DEFAULT '',
        SiPrice        DECIMAL(7,2) NOT NULL DEFAULT 0,
        SiStock        INT NOT NULL DEFAULT 0,
        SiMaxPerPerson INT NOT NULL DEFAULT 0,
        SiOptionName   VARCHAR(40)  NOT NULL DEFAULT '',
        SiOrder        SMALLINT NOT NULL DEFAULT 0,
        SiActive       TINYINT  NOT NULL DEFAULT 1,
        SiUpdated      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY SiTourIdx (SiTournament)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Variants of an item (size, menu…), each with its stock. SvStock 0 = unlimited.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingShopVariants (
        SvId    INT AUTO_INCREMENT PRIMARY KEY,
        SvItem  INT NOT NULL,
        SvLabel VARCHAR(80) NOT NULL DEFAULT '',
        SvStock INT NOT NULL DEFAULT 0,
        SvOrder SMALLINT NOT NULL DEFAULT 0,
        KEY SvItemIdx (SvItem)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Shop orders: quantity per (competition, licence, item, variant). SoVariant = 0 for an
    // item without variants. Editable while the shop is open.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingShopOrders (
        SoId         INT AUTO_INCREMENT PRIMARY KEY,
        SoTournament INT NOT NULL,
        SoLicence    VARCHAR(25) NOT NULL DEFAULT '',
        SoItem       INT NOT NULL,
        SoVariant    INT NOT NULL DEFAULT 0,
        SoQty        INT NOT NULL DEFAULT 0,
        SoUpdated    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY SoUnique (SoTournament, SoLicence, SoItem, SoVariant),
        KEY SoTourIdx (SoTournament)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v7 — payment of an archer on a competition, one row per (competition, licence). Since
    // v25 it only holds the payment choice the archer declared (PyDecl*): what was paid lives
    // in the journal BookingLedger, and the former "paid" tick (PyPaid) is taken over there.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingPayments (
        PyId         INT AUTO_INCREMENT PRIMARY KEY,
        PyTournament INT NOT NULL,
        PyLicence    VARCHAR(25) NOT NULL DEFAULT '',
        PyPaid       TINYINT NOT NULL DEFAULT 0,
        PyMethod     VARCHAR(16) NOT NULL DEFAULT '',
        PyPaidAt     DATETIME NULL,
        PyBy         VARCHAR(64) NOT NULL DEFAULT '',
        PyUpdated    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY PyUnique (PyTournament, PyLicence),
        KEY PyTourIdx (PyTournament)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v9: the competitor's declaration at registration — means wished + when (before/onsite).
    // Informs the organiser; separate from the PyMethod they validate.
    bk_colonne('BookingPayments', 'PyDeclMethod', "VARCHAR(16) NOT NULL DEFAULT '' AFTER PyMethod");
    bk_colonne('BookingPayments', 'PyDeclWhen', "VARCHAR(8) NOT NULL DEFAULT '' AFTER PyDeclMethod");

    // v16: inconsistencies found during a competition re-import, to be settled by the
    // organiser on a dedicated page (lib/adopt.php records them, admin/reimport.php settles
    // them). RcKind:
    //   'category'  same licence + same departure, but a DIFFERENT category (bow/class)
    //               between the booking registration and the import → the import is kept by
    //               default, the organiser confirms;
    //   'reinject'  booking registration missing from the import, injection impossible
    //               (licence unknown to the federation file, departure gone…) → to handle;
    //   'imported'  participant in the import but unknown to booking (entered outside the
    //               module) → made visible in their space, WITHOUT payment information.
    // RcBooking / RcImport: JSON snapshot of each version for display.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingReimportConflicts (
        RcId         INT AUTO_INCREMENT PRIMARY KEY,
        RcTournament INT NOT NULL,
        RcCode       VARCHAR(20) NOT NULL DEFAULT '',
        RcLicence    VARCHAR(25) NOT NULL DEFAULT '',
        RcName       VARCHAR(120) NOT NULL DEFAULT '',
        RcKind       VARCHAR(16) NOT NULL DEFAULT '',
        RcEnId       INT NOT NULL DEFAULT 0,
        RcBooking    LONGTEXT NULL,
        RcImport     LONGTEXT NULL,
        RcResolved   TINYINT NOT NULL DEFAULT 0,
        RcCreated    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY RcTourIdx (RcTournament),
        KEY RcOpenIdx (RcTournament, RcResolved)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v20: one row per answer to the satisfaction survey. Ratings 1-5 (NULL = not
    // answered: nothing is mandatory), three free texts. BqLicence identifies the
    // archer only while the survey is open (no double answers, answers can be
    // edited); it is then replaced by "#<BqId>" every night (aut_log_purge).
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingSurveys (
        BqId          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BqTournament  INT UNSIGNED NOT NULL,
        BqLicence     VARCHAR(25)  NOT NULL,
        BqWelcome     TINYINT NULL,
        BqAccess      TINYINT NULL,
        BqBar         TINYINT NULL,
        BqBarValue    TINYINT NULL,
        BqVenue       TINYINT NULL,
        BqFacilities  TINYINT NULL,
        BqOrgComment  TEXT NULL,
        BqOrgIdeas    TEXT NULL,
        BqDuration    TINYINT NULL,
        BqSchedule    TINYINT NULL,
        BqResults     TINYINT NULL,
        BqAnimation   TINYINT NULL,
        BqCompComment TEXT NULL,
        BqCreated     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        BqUpdated     DATETIME NULL,
        UNIQUE KEY BqTourLicence (BqTournament, BqLicence)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v21: who has answered, kept APART from the answers (an electoral roll next to the
    // ballot box). Never detached: it is what guarantees ONE answer per archer and per
    // competition for good — even once the answers are anonymised, if the dates are
    // changed and the window reopens, or after a re-import. Deliberately no timestamp
    // and no auto-increment: nothing (order, time) can link a row here to an answer.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingSurveyVoters (
        BvTournament INT UNSIGNED NOT NULL,
        BvLicence    VARCHAR(25)  NOT NULL,
        PRIMARY KEY (BvTournament, BvLicence)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Answers given before this table existed (idempotent: IGNORE on the primary key).
    safe_w_sql("INSERT IGNORE INTO BookingSurveyVoters (BvTournament, BvLicence)
        SELECT BqTournament, BqLicence FROM BookingSurveys WHERE BqLicence NOT LIKE '#%'");

    // v61: opinion of the archers on the ONLINE REGISTRATION itself (lib/site-survey.php): asked at the
    // end of the survey, once per season, read by the server administrator only. In tables of
    // its own, without any competition: it never travels with the export of a competition, which its
    // organiser may open. Bz* is the answer (BzClose: last day it can be changed, then the licence
    // is taken off it), By* the roll of who has answered, apart, like BookingSurveyVoters above.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingSiteSurveys (
        BzId       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BzSeason   SMALLINT UNSIGNED NOT NULL,
        BzLicence  VARCHAR(25) NOT NULL,
        BzWho      VARCHAR(8) NULL,
        BzDevice   VARCHAR(8) NULL,
        BzView     VARCHAR(8) NULL,
        BzLogin    TINYINT NULL,
        BzFind     TINYINT NULL,
        BzRegister TINYINT NULL,
        BzDocs     TINYINT NULL,
        BzStats    TINYINT NULL,
        BzOverall  TINYINT NULL,
        BzComment  TEXT NULL,
        BzClose    DATE NOT NULL,
        UNIQUE KEY BzSeasonLicence (BzSeason, BzLicence)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingSiteVoters (
        BySeason  SMALLINT UNSIGNED NOT NULL,
        ByLicence VARCHAR(25) NOT NULL,
        PRIMARY KEY (BySeason, ByLicence)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v62: month of the competition an opinion was given with (its first day), to read the opinions
    // over a period. The month only: the day would point at the competition, hence at its archers.
    if (bk_colonne('BookingSiteSurveys', 'BzMonth', "DATE NULL AFTER BzSeason")) {
        safe_w_sql("UPDATE BookingSiteSurveys SET BzMonth = DATE_FORMAT(DATE_SUB(BzClose, INTERVAL 30 DAY), '%Y-%m-01')");
    }
    // v62: the improvements wished for are asked about the competition too, not only its organisation.
    bk_colonne('BookingSurveys', 'BqCompIdeas', "TEXT NULL AFTER BqCompComment");

    // v22: waiting list. A departure full for an archer's profile (weapon, category,
    // target face): the archer queues, and the first compatible one is registered
    // automatically when a place frees (lib/waitlist.php). Kept apart from Entries on
    // purpose: a queued archer must not appear in the organiser's lists and prints.
    // BwStatus: 0 waiting, 1 registered (BwEnId), 2 closed (can no longer succeed, BwNote).
    // BwSession 0 = any of the departures. BwSeen: the archer has seen the notice.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingWaitlist (
        BwId         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BwTournament INT UNSIGNED NOT NULL,
        BwLicence    VARCHAR(25)  NOT NULL,
        BwArcher     INT NOT NULL DEFAULT 0,
        BwByRole     VARCHAR(8)   NOT NULL DEFAULT 'SELF',
        BwBy         VARCHAR(64)  NOT NULL DEFAULT '',
        BwDivision   VARCHAR(8)   NOT NULL DEFAULT '',
        BwClass      VARCHAR(8)   NOT NULL DEFAULT '',
        BwFace       INT NOT NULL DEFAULT 0,
        BwSession    SMALLINT NOT NULL DEFAULT 0,
        BwWantLetter VARCHAR(2)   NOT NULL DEFAULT '',
        BwWantWith   VARCHAR(25)  NOT NULL DEFAULT '',
        BwRequest    TEXT NULL,
        BwPayChoice  VARCHAR(32)  NOT NULL DEFAULT '',
        BwCreated    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        BwStatus     TINYINT NOT NULL DEFAULT 0,
        BwEnId       INT UNSIGNED NOT NULL DEFAULT 0,
        BwDone       DATETIME NULL,
        BwNote       VARCHAR(120) NOT NULL DEFAULT '',
        BwSeen       TINYINT NOT NULL DEFAULT 0,
        KEY BwQueueIdx (BwTournament, BwStatus, BwId),
        KEY BwLicenceIdx (BwLicence),
        KEY BwArcherIdx (BwArcher)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v23: payment choice made on the registration form ("method|when"), declared when
    // the archer is registered from the list.
    bk_colonne('BookingWaitlist', 'BwPayChoice', "VARCHAR(32) NOT NULL DEFAULT '' AFTER BwRequest");

    // v24: refunds the organiser owes, when a registration already paid is removed by the
    // server (anonymisation of a licensee, AUTH anonymise-lib.php). No name and no licence on
    // purpose — the person has just been anonymised: the club and the amount are what the
    // organiser needs to find the payment. BfDone: the organiser has refunded.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingRefunds (
        BfId         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BfTournament INT UNSIGNED NOT NULL,
        BfClubCode   VARCHAR(16)  NOT NULL DEFAULT '',
        BfClubName   VARCHAR(80)  NOT NULL DEFAULT '',
        BfAmount     DECIMAL(8,2) NOT NULL DEFAULT 0,
        BfMethod     VARCHAR(16)  NOT NULL DEFAULT '',
        BfReason     VARCHAR(16)  NOT NULL DEFAULT 'ANONYMISE',
        BfCreated    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        BfDone       TINYINT NOT NULL DEFAULT 0,
        BfDoneAt     DATETIME NULL,
        BfDoneBy     VARCHAR(64)  NOT NULL DEFAULT '',
        KEY BfTourIdx (BfTournament, BfDone)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v25: payment journal (lib/payment.php). One row per movement on an account — a
    // competition and a licence ('#<EnId>' for a participant without licence). BlgAmount
    // is SIGNED, its effect on what has been paid: payment > 0, refund < 0, cancel =
    // minus the line it cancels (BlgCancels; the cancelled line gets BlgCancelled). Lines
    // are never deleted nor edited: a mistake is cancelled, the history stays whole.
    // BlgGroup ties the lines of one club payment. BlgWhen: date of the payment as entered;
    // BlgCreated: when it was recorded.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingLedger (
        BlgId         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BlgTournament INT UNSIGNED NOT NULL,
        BlgAccount    VARCHAR(25)  NOT NULL,
        BlgKind       VARCHAR(12)  NOT NULL DEFAULT 'payment',
        BlgAmount     DECIMAL(9,2) NOT NULL DEFAULT 0,
        BlgMethod     VARCHAR(16)  NOT NULL DEFAULT '',
        BlgLabel      VARCHAR(160) NOT NULL DEFAULT '',
        BlgGroup      INT UNSIGNED NOT NULL DEFAULT 0,
        BlgCancels    INT UNSIGNED NOT NULL DEFAULT 0,
        BlgCancelled  INT UNSIGNED NOT NULL DEFAULT 0,
        BlgWhen       DATETIME NULL,
        BlgCreated    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        BlgBy         VARCHAR(64)  NOT NULL DEFAULT '',
        KEY BlgAccountIdx (BlgTournament, BlgAccount)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // The former "paid" tick (PyPaid) becomes a journal line (bk_ledger_migrate, which needs
    // the pricing engine, hence not here); PyLedger marks the ticks already taken over.
    bk_colonne('BookingPayments', 'PyLedger', "TINYINT NOT NULL DEFAULT 0 AFTER PyBy");

    // v26 — a CLOSED competition (level 1) may still use the payments and the shop: imports
    // from ianseo only, with tariffs and an account per participant. Existing closed ones that
    // already have a shop or payments get it on, so that nothing they hold disappears from the
    // menus (once: only when the column is new).
    if (bk_colonne('BookingCompetitions', 'BcPayments', "TINYINT NOT NULL DEFAULT 0 AFTER BcPublishLevel")) {
        safe_w_sql("UPDATE BookingCompetitions SET BcPayments = 1 WHERE BcPublishLevel = 1 AND (
              BcTournament IN (SELECT SiTournament FROM BookingShopItems)
           OR BcTournament IN (SELECT BlgTournament FROM BookingLedger)
           OR BcTournament IN (SELECT PyTournament FROM BookingPayments WHERE PyPaid = 1))");
    }

    // v28 — the points of sale (AUTH/shop) write into the same journal, so that an archer has one
    // account per competition (registrations + refreshments + shop). BlgOrder/BlgStand/BlgStaff:
    // the shop order, stand and volunteer of a line. BlgProvider/BlgRef/BlgStatus: ready for an
    // online payment provider (a reference only, never card data; 'pending' until confirmed).
    // BlgIdem: idempotency key of a request sent from a phone. BlgBenef: the structure that
    // receives the money (owner of the competition).
    bk_colonne('BookingLedger', 'BlgOrder',    "INT UNSIGNED NOT NULL DEFAULT 0 AFTER BlgCancelled");
    bk_colonne('BookingLedger', 'BlgStand',    "INT UNSIGNED NOT NULL DEFAULT 0 AFTER BlgOrder");
    bk_colonne('BookingLedger', 'BlgStaff',    "INT UNSIGNED NOT NULL DEFAULT 0 AFTER BlgStand");
    bk_colonne('BookingLedger', 'BlgProvider', "VARCHAR(12) NOT NULL DEFAULT 'manual' AFTER BlgStaff");
    bk_colonne('BookingLedger', 'BlgRef',      "VARCHAR(80) NOT NULL DEFAULT '' AFTER BlgProvider");
    bk_colonne('BookingLedger', 'BlgStatus',   "VARCHAR(10) NOT NULL DEFAULT 'done' AFTER BlgRef");
    bk_colonne('BookingLedger', 'BlgIdem',     "CHAR(36) NULL AFTER BlgStatus");
    bk_colonne('BookingLedger', 'BlgBenef',    "VARCHAR(16) NOT NULL DEFAULT '' AFTER BlgIdem");
    // Indexes checked on their own, not with the column: a failure between the two would
    // otherwise leave the column without its index for good. Several NULL keys are allowed by a
    // UNIQUE index: lines written without a key do not collide.
    bk_index('BookingLedger', 'BlgIdemIdx', 'UNIQUE KEY BlgIdemIdx (BlgTournament, BlgIdem)');
    bk_index('BookingLedger', 'BlgOrderIdx', 'KEY BlgOrderIdx (BlgOrder)');

    // v29 — opening of each departure (ianseo Session) to the registration, at level 3
    // (lib/sessionrules.php). BdState: 1 open, 0 closed, 2 opens once another departure is full
    // (BdAfterSes, v57). BdOpenFrom / BdOpenTo replace, each on its own, the general period for this
    // departure; NULL = the general one. No row = open over the general period.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingSessionRules (
        BdTournament INT UNSIGNED NOT NULL,
        BdSession    TINYINT UNSIGNED NOT NULL,
        BdState      TINYINT NOT NULL DEFAULT 1,
        BdOpenFrom   DATETIME NULL,
        BdOpenTo     DATETIME NULL,
        BdUpdated    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (BdTournament, BdSession)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v30 — a first build of v29 created the columns as Bsr… ("Bs" is a core prefix): renamed
    // in place, rows kept. CREATE TABLE IF NOT EXISTS above leaves such a table untouched.
    $old = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingSessionRules' AND COLUMN_NAME = 'BsrTournament'"));
    if ($old && intval($old->n) > 0) {
        safe_w_sql("ALTER TABLE BookingSessionRules
            CHANGE BsrTournament BdTournament INT UNSIGNED NOT NULL,
            CHANGE BsrSession    BdSession    TINYINT UNSIGNED NOT NULL,
            CHANGE BsrState      BdState      TINYINT NOT NULL DEFAULT 1,
            CHANGE BsrOpenFrom   BdOpenFrom   DATETIME NULL,
            CHANGE BsrOpenTo     BdOpenTo     DATETIME NULL,
            CHANGE BsrUpdated    BdUpdated    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
    }
    // v30 — level 3 left BcOpen at 0 until its form was first saved (bk_comp_set_level). Level 3
    // always publishes, so this state only comes from that bug: repaired, idempotent.
    safe_w_sql("UPDATE BookingCompetitions SET BcOpen = 1 WHERE BcPublishLevel = 3 AND BcOpen = 0");
    // v29 — at most one registration per archer on the competition, whatever the departure.
    bk_colonne('BookingCompetitions', 'BcSingleReg', "TINYINT NOT NULL DEFAULT 0 AFTER BcWaitlist");

    // v31 — daily licence check (lib/licences.php). A registration whose licence is no longer in
    // the federation file is suspended: out of its departure (BrHoldSession keeps it), no target,
    // status 5, kept for when the licence is taken. BwReturn: a waiting row that brings such a
    // registration back (BwEnId) instead of creating one.
    bk_colonne('BookingRegistrations', 'BrLicHold',     "DATETIME NULL AFTER BrCreated");
    bk_colonne('BookingRegistrations', 'BrHoldSession', "SMALLINT NOT NULL DEFAULT 0 AFTER BrLicHold");
    bk_colonne('BookingWaitlist', 'BwReturn', "TINYINT NOT NULL DEFAULT 0 AFTER BwEnId");

    // v32 — archers without an FFTA licence (lib/other.php): own account, signed in with an
    // identifier "COUNTRY-licence" or "WA-id" (BaLicence) and a password (BaPassword). BaKind
    // 'FFTA' (federal sign-in, identity from the federation file) or 'OTHER'. BaSource 'fed' when
    // the identity comes from a foreign federation file (v33), 'wa' from World Archery (BaWaId;
    // names, sex and country then not editable), 'own' when typed.
    bk_colonne('BookingArchers', 'BaKind',      "VARCHAR(8) NOT NULL DEFAULT 'FFTA' AFTER BaLicence");
    bk_colonne('BookingArchers', 'BaCountry',   "VARCHAR(3) NOT NULL DEFAULT '' AFTER BaClubCode");
    bk_colonne('BookingArchers', 'BaClubName',  "VARCHAR(80) NOT NULL DEFAULT '' AFTER BaCountry");
    bk_colonne('BookingArchers', 'BaSex',       "TINYINT NOT NULL DEFAULT 0 AFTER BaClubName");
    bk_colonne('BookingArchers', 'BaBirthYear', "SMALLINT NOT NULL DEFAULT 0 AFTER BaSex");
    bk_colonne('BookingArchers', 'BaWaId',      "INT UNSIGNED NOT NULL DEFAULT 0 AFTER BaBirthYear");
    bk_colonne('BookingArchers', 'BaSource',    "VARCHAR(4) NOT NULL DEFAULT '' AFTER BaWaId");
    bk_index('BookingArchers', 'BaWaIdx', 'KEY BaWaIdx (BaWaId)');

    // v33 — licensee files published by some foreign federations (lib/fedlic.php), loaded each
    // night (cron/sync-fed.php). Whole files, archives (status 9) included: such an archer gets an
    // account but cannot register. BflSource = the file (BALT holds three countries).
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingFedLicences (
        BflCountry    VARCHAR(3)  NOT NULL,
        BflCode       VARCHAR(25) NOT NULL,
        BflSource     VARCHAR(5)  NOT NULL,
        BflFamilyName VARCHAR(60) NOT NULL DEFAULT '',
        BflName       VARCHAR(30) NOT NULL DEFAULT '',
        BflSex        TINYINT     NOT NULL DEFAULT 0,
        BflBirth      DATE        NULL,
        BflClub       VARCHAR(10) NOT NULL DEFAULT '',
        BflClubName   VARCHAR(80) NOT NULL DEFAULT '',
        BflClubShort  VARCHAR(30) NOT NULL DEFAULT '',
        BflStatus     TINYINT     NOT NULL DEFAULT 0,
        BflValidUntil DATE        NULL,
        PRIMARY KEY (BflCountry, BflCode),
        KEY BflSourceIdx (BflSource)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v34 — state of each file, for the administrator (admin/config.php): last check and last
    // load (UTC), licences loaded, 'ok' / 'short' (refused: under 90 % of the day before,
    // BfsPending licences — the administrator may force it) / 'fail' / 'nourl'.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingFedSources (
        BfsSource   VARCHAR(5)   NOT NULL PRIMARY KEY,
        BfsChecked  DATETIME     NULL,
        BfsLoaded   DATETIME     NULL,
        BfsCount    INT UNSIGNED NOT NULL DEFAULT 0,
        BfsPending  INT UNSIGNED NOT NULL DEFAULT 0,
        BfsState    VARCHAR(8)   NOT NULL DEFAULT '',
        BfsFileDate VARCHAR(19)  NOT NULL DEFAULT '',
        BfsMessage  VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v35 — check-in desk (shop/desk, shop/lib/desk.php). Decisions per archer, keyed by their
    // account (licence, '#<EnId>' without one) so that they survive a re-import: CkDivision ''
    // = documents (registry), a division = equipment of that weapon; CkState 1 accepted,
    // 2 refused, no row = not seen yet.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingChecks (
        CkTournament INT UNSIGNED NOT NULL,
        CkAccount    VARCHAR(25)  NOT NULL,
        CkDivision   VARCHAR(4)   NOT NULL DEFAULT '',
        CkState      TINYINT      NOT NULL DEFAULT 0,
        CkStaff      INT UNSIGNED NOT NULL DEFAULT 0,
        CkWhen       DATETIME     NULL,
        PRIMARY KEY (CkTournament, CkAccount, CkDivision)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v35 — EnStatus of a participant before the desk first changed it, to give it back when a
    // decision is undone. One row per Entries row, written once.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingCheckEntries (
        CeEntry      INT UNSIGNED NOT NULL PRIMARY KEY,
        CeTournament INT UNSIGNED NOT NULL,
        CeWas        TINYINT UNSIGNED NOT NULL DEFAULT 0,
        KEY CeTourIdx (CeTournament)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // v35 — journal of the desk, never changed: decisions (ok, ko, undo), draw weights measured
    // (power, in pounds) and notes. KlDivision as in BookingChecks; KlPost = the desk post that
    // wrote it (reg, equip). KlIdem: key sent by the phone, a line resent is written once.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingCheckLog (
        KlId         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        KlTournament INT UNSIGNED NOT NULL,
        KlAccount    VARCHAR(25)  NOT NULL,
        KlDivision   VARCHAR(4)   NOT NULL DEFAULT '',
        KlPost       VARCHAR(5)   NOT NULL DEFAULT '',
        KlKind       VARCHAR(5)   NOT NULL DEFAULT '',
        KlPower      DECIMAL(5,1) NULL,
        KlText       VARCHAR(500) NOT NULL DEFAULT '',
        KlStaff      INT UNSIGNED NOT NULL DEFAULT 0,
        KlBy         VARCHAR(64)  NOT NULL DEFAULT '',
        KlWhen       DATETIME     NULL,
        KlIdem       CHAR(36)     NULL,
        KEY KlAccountIdx (KlTournament, KlAccount),
        UNIQUE KEY KlIdemIdx (KlTournament, KlIdem)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v36 — categories closed to online registration (level 3, Restrictions): "DIV|CLS" of the
    // FORBIDDEN ones, comma separated; NULL = every category allowed — a division or class added
    // later in ianseo is allowed until the organiser says otherwise.
    bk_colonne('BookingCompetitions', 'BcCategories', "TEXT NULL AFTER BcRestrictTo");

    // v37 — the archer's federation record, imported by the archer (lib/palmares.php): one row
    // per round, the extranet's labels as they are (the placement — distance, face — is worked
    // out when read, so a better table places old imports again). BpSeason = the heading's year;
    // BpScratch = the round counts in a scratch ranking (shot at the adult distance).
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingPalmares (
        BpId         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BpLicence    VARCHAR(25)  NOT NULL,
        BpSeason     SMALLINT UNSIGNED NOT NULL,
        BpDiscipline VARCHAR(100) NOT NULL DEFAULT '',
        BpCategory   VARCHAR(160) NOT NULL DEFAULT '',
        BpDate       DATE         NOT NULL,
        BpEvent      VARCHAR(200) NOT NULL DEFAULT '',
        BpRank       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        BpScore      INT UNSIGNED NOT NULL DEFAULT 0,
        BpOfficial   TINYINT      NOT NULL DEFAULT 0,
        BpCounted    TINYINT      NOT NULL DEFAULT 1,
        BpScratch    TINYINT      NOT NULL DEFAULT 0,
        BpImported   DATETIME     NOT NULL,
        KEY BpLicenceIdx (BpLicence, BpSeason)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v38 — the club of the registered archers follows the federation file (lib/clubmoves.php).
    // BlgClub: the club that paid a journal line for the archer (club payments), so that what an
    // old club paid can go back to it. The club payments already recorded were all made by the
    // archer's club of today — nobody changed club before: given that club, and their counter-
    // lines the club of the line they cancel (once, when the column is new). BrHoldReason: why a
    // registration is suspended — '' its licence, 'club' too many archers of its new club per
    // target. BfLabel: who a refund is about, when the person is still known. BookingClubMoves:
    // every change and its result (moved, held, back, cancel, check), what goes back to the old
    // club; BmvSeen: the archer saw that the registration was cancelled.
    if (bk_colonne('BookingLedger', 'BlgClub', "VARCHAR(16) NOT NULL DEFAULT '' AFTER BlgGroup")) {
        safe_w_sql("UPDATE BookingLedger
            INNER JOIN Entries ON EnTournament = BlgTournament AND EnCode = BlgAccount COLLATE utf8mb4_unicode_ci
            INNER JOIN Countries ON CoId = EnCountry
            SET BlgClub = CoCode WHERE BlgGroup > 0 AND BlgClub = ''");
        safe_w_sql("UPDATE BookingLedger cl INNER JOIN BookingLedger og ON og.BlgId = cl.BlgCancels
            SET cl.BlgClub = og.BlgClub WHERE cl.BlgCancels > 0 AND cl.BlgClub = '' AND og.BlgClub <> ''");
    }
    bk_colonne('BookingRegistrations', 'BrHoldReason', "VARCHAR(8) NOT NULL DEFAULT '' AFTER BrHoldSession");
    bk_colonne('BookingRefunds', 'BfLabel', "VARCHAR(160) NOT NULL DEFAULT '' AFTER BfReason");
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingClubMoves (
        BmvId         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BmvTournament INT UNSIGNED NOT NULL,
        BmvEnId       INT UNSIGNED NOT NULL,
        BmvLicence    VARCHAR(25)  NOT NULL DEFAULT '',
        BmvName       VARCHAR(100) NOT NULL DEFAULT '',
        BmvFrom       VARCHAR(16)  NOT NULL DEFAULT '',
        BmvFromName   VARCHAR(80)  NOT NULL DEFAULT '',
        BmvTo         VARCHAR(16)  NOT NULL DEFAULT '',
        BmvToName     VARCHAR(80)  NOT NULL DEFAULT '',
        BmvRefund     DECIMAL(9,2) NOT NULL DEFAULT 0,
        BmvResult     VARCHAR(8)   NOT NULL DEFAULT 'moved',
        BmvWhen       DATETIME     NOT NULL,
        BmvSeen       TINYINT      NOT NULL DEFAULT 0,
        KEY BmvTourIdx (BmvTournament),
        KEY BmvLicIdx (BmvLicence)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v39 — placement by face (lib/placement.php, REGLES_PLACEMENT.md): targets with 2 archers
    // or more, at least, per departure (rule of the regulations, 6); order of the criteria and of
    // the bows (JSON, NULL = defaults); departures placed from their last target ("2,3").
    bk_colonne('BookingCompetitions', 'BcMinTargetsPerSession', "TINYINT NOT NULL DEFAULT 6 AFTER BcMinClubsPerSession");
    bk_colonne('BookingCompetitions', 'BcPlaceOrder', "TEXT NULL");
    bk_colonne('BookingCompetitions', 'BcPlaceReverse', "VARCHAR(255) NOT NULL DEFAULT ''");

    // v40 — the archer shoots in a wheelchair or with a bow stand: two places on the target
    // (lib/placement.php). Kept on the account so it is not asked at every registration; each
    // registration copies it to ianseo's own field (Entries.EnWChair).
    bk_colonne('BookingArchers', 'BaWheelchair', "TINYINT NOT NULL DEFAULT 0");

    // v42 — events chosen by the archer (lib/events.php): duels declined, team / mixed team
    // events (bit set BK_EV_*, NULL = registered before the choice existed: kept as it is), with
    // the registration and with the waiting row; a championship may keep its individual and its
    // team events to the organiser's department ('D') or region ('R').
    bk_colonne('BookingRegistrations', 'BrEvOpts', "TINYINT NULL");
    bk_colonne('BookingWaitlist', 'BwEvOpts', "TINYINT NULL");
    bk_colonne('BookingCompetitions', 'BcFinalsZone', "CHAR(1) NOT NULL DEFAULT ''");
    bk_colonne('BookingCompetitions', 'BcTeamsZone', "CHAR(1) NOT NULL DEFAULT ''");

    // v43 — options of level 3: the archer may change (BcModUntilStart) and cancel
    // (BcCancelUntilStart) a registration until their departure starts, instead of the
    // defaults (change: until the registration closes; cancel: until the eve of the competition).
    bk_colonne('BookingCompetitions', 'BcModUntilStart', "TINYINT NOT NULL DEFAULT 0");
    bk_colonne('BookingCompetitions', 'BcCancelUntilStart', "TINYINT NOT NULL DEFAULT 0");

    // v44 — final composition of a departure (lib/compose.php): what it replaced, to undo it
    // (field settings and places, JSON). One row per departure: the last composition only. Not
    // moved by a re-import: the places name EnIds of the old version.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingFieldUndo (
        BuTournament INT UNSIGNED NOT NULL,
        BuSession    SMALLINT NOT NULL,
        BuMode       VARCHAR(8) NOT NULL DEFAULT '',
        BuWhen       DATETIME NOT NULL,
        BuData       MEDIUMTEXT NOT NULL,
        PRIMARY KEY (BuTournament, BuSession)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v45 — the archer's World Archery results (lib/wahistory.php): the athlete they linked their
    // licence to, and a copy of what World Archery publishes on them (JSON), fetched on request.
    // BxAthlete = World Archery's athlete id, a plain number of their own.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingWaAthletes (
        BxLicence  VARCHAR(25)  NOT NULL PRIMARY KEY,
        BxAthlete  INT UNSIGNED NOT NULL,
        BxName     VARCHAR(100) NOT NULL DEFAULT '',
        BxNoc      VARCHAR(5)   NOT NULL DEFAULT '',
        BxData     MEDIUMTEXT   NOT NULL,
        BxUpdated  DATETIME     NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v46 — season goals of "Mon suivi" (lib/goals.php): one per season and combination of the
    // statistics (BgCombo = its key, lib/stats.php), each criterion optional (0 / '' = not set):
    // level of competition (BgLevel: S club competition, D departmental, R regional, F national
    // championship; BgLevelDone = ticked by the archer when no competition name tells it), number
    // of competitions, best score, mean of the 3 best rounds, average per arrow and share of
    // matches won (%) in duels. BgScore in Beursault = honours × 1000 + points, the single number of
    // the federation's export (Modules/Sets/FR/exports). BgMax = maximum score when saved.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingSeasonGoals (
        BgId        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        BgLicence   VARCHAR(25)  NOT NULL,
        BgSeason    SMALLINT UNSIGNED NOT NULL,
        BgCombo     VARCHAR(80)  NOT NULL,
        BgLevel     CHAR(1)      NOT NULL DEFAULT '',
        BgLevelDone TINYINT      NOT NULL DEFAULT 0,
        BgComps     TINYINT UNSIGNED NOT NULL DEFAULT 0,
        BgScore     INT UNSIGNED NOT NULL DEFAULT 0,
        BgMean      DECIMAL(6,2) NOT NULL DEFAULT 0,
        BgArrow     DECIMAL(4,2) NOT NULL DEFAULT 0,
        BgWinPct    TINYINT UNSIGNED NOT NULL DEFAULT 0,
        BgMax       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        BgCreated   DATETIME     NOT NULL,
        BgUpdated   DATETIME     NOT NULL,
        UNIQUE KEY BgGoalIdx (BgLicence, BgSeason, BgCombo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v48 — automatic calendar (lib/ics.php): the key of the archer's subscription address, ''
    // when they have not turned it on. Read by public/agenda-feed.php at each reading of a
    // calendar application: indexed.
    bk_colonne('BookingArchers', 'BaIcsKey', "VARCHAR(40) NOT NULL DEFAULT ''");
    bk_index('BookingArchers', 'BaIcsKeyIdx', 'INDEX BaIcsKeyIdx (BaIcsKey)');

    // v49 — minima of a competition (lib/minima.php) and the copy of the FFTA national rankings
    // they are checked against (lib/rankings.php): which rankings a season and a discipline have,
    // one row per ranking (RlId = the federation's own id), one row per archer of a ranking (no
    // name). BcRankRules: the organiser's settings (JSON, NULL = no minima), level 3 only.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingRankCatalogs (
        RqSeason  SMALLINT UNSIGNED NOT NULL,
        RqDisc    CHAR(1)      NOT NULL,
        RqReadAt  DATETIME     NOT NULL,
        RqLists   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RqStatus  VARCHAR(8)   NOT NULL DEFAULT '',
        RqError   VARCHAR(255) NOT NULL DEFAULT '',
        PRIMARY KEY (RqSeason, RqDisc)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingRankLists (
        RlId         INT UNSIGNED NOT NULL PRIMARY KEY,
        RlSeason     SMALLINT UNSIGNED NOT NULL,
        RlDisc       CHAR(1)      NOT NULL,
        RlLevel      CHAR(1)      NOT NULL DEFAULT '',
        RlBow        VARCHAR(4)   NOT NULL DEFAULT '',
        RlBowLabel   VARCHAR(40)  NOT NULL DEFAULT '',
        RlSex        CHAR(1)      NOT NULL DEFAULT '',
        RlClasses    VARCHAR(40)  NOT NULL DEFAULT '',
        RlScratch    TINYINT      NOT NULL DEFAULT 0,
        RlPara       VARCHAR(16)  NOT NULL DEFAULT '',
        RlDistance   VARCHAR(40)  NOT NULL DEFAULT '',
        RlName       VARCHAR(120) NOT NULL DEFAULT '',
        RlListedAt   DATETIME     NOT NULL,
        RlReadAt     DATETIME     NULL,
        RlFftaUpdate DATETIME     NULL,
        RlRows       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RlStatus     VARCHAR(8)   NOT NULL DEFAULT '',
        RlError      VARCHAR(255) NOT NULL DEFAULT '',
        KEY RlFindIdx (RlSeason, RlDisc, RlBow, RlSex)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingRankEntries (
        RkList    INT UNSIGNED NOT NULL,
        RkSeason  SMALLINT UNSIGNED NOT NULL,
        RkDisc    CHAR(1)      NOT NULL,
        RkLevel   CHAR(1)      NOT NULL DEFAULT '',
        RkBow     VARCHAR(4)   NOT NULL DEFAULT '',
        RkScratch TINYINT      NOT NULL DEFAULT 0,
        RkLicence VARCHAR(10)  NOT NULL,
        RkClass   VARCHAR(4)   NOT NULL DEFAULT '',
        RkClub    VARCHAR(8)   NOT NULL DEFAULT '',
        RkRank    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RkRankR   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RkRankD   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RkS1      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RkS2      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RkS3      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        RkAvg     DECIMAL(7,2) NOT NULL DEFAULT 0,
        PRIMARY KEY (RkList, RkLicence),
        KEY RkLicenceIdx (RkLicence, RkSeason)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    bk_colonne('BookingCompetitions', 'BcRankRules', "TEXT NULL");

    // v50 — "My profile" (public/profile.php, lib/delegates.php). BookingDelegates: licence numbers an
    // archer allows to register them, whatever their club (a coach of another club): BeLicence = the
    // archer who allows, BeDelegate = the licence allowed. BaDefaultBow: kind of bow the registration
    // form starts on (bk_bow_kind keys), '' = none.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingDelegates (
        BeLicence  VARCHAR(25) NOT NULL,
        BeDelegate VARCHAR(25) NOT NULL,
        BeCreated  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (BeLicence, BeDelegate),
        KEY BeDelegateIdx (BeDelegate)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    bk_colonne('BookingArchers', 'BaDefaultBow', "VARCHAR(16) NOT NULL DEFAULT ''");

    // v51 — BaWishOpen: the archer accepts "same target as" requests from archers of other clubs
    // (registration form, when the organiser enables BcWishWith). 0 = only their own club.
    bk_colonne('BookingArchers', 'BaWishOpen', "TINYINT NOT NULL DEFAULT 0");

    // v52 — BcLockManual: departures ("2,3") where no re-planning moves the organiser's own
    // placements. BookingAutoPlaces: the place the module last gave an archer (QuTargetNo form),
    // to tell its placements from the organiser's (bk_place_manual). No row: an online
    // registration counts as placed by the module, an organiser's entry as placed by hand.
    bk_colonne('BookingCompetitions', 'BcLockManual', "VARCHAR(255) NOT NULL DEFAULT ''");
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingAutoPlaces (
        BoEnId       INT UNSIGNED NOT NULL,
        BoTournament INT UNSIGNED NOT NULL,
        BoTargetNo   VARCHAR(16)  NOT NULL DEFAULT '',
        PRIMARY KEY (BoEnId),
        KEY BoTournamentIdx (BoTournament)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v53 — early openings (lib/competition.php) replace the geographic restriction of the
    // registrations: "the area from the opening, everyone from BcRestrictTo" becomes "everyone from
    // BcRestrictTo, the area earlier, from the old opening". Converted once, when the column is created.
    $early = bk_colonne('BookingCompetitions', 'BcEarlyOpen', "TEXT NULL");
    bk_colonne('BookingCompetitions', 'BcEarlyFrom', "DATETIME NULL");
    if ($early) bk_early_migrate();

    // v54 — "on the same target as" and the free request offered by default (user's choice): the
    // column default only, for the rows created from now on; a competition already set keeps its
    // choice. Checked first, so a replay changes nothing.
    $wd = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingCompetitions'
          AND COLUMN_NAME IN ('BcWishWith', 'BcWishFree') AND COLUMN_DEFAULT IN ('0', '\'0\'')"));
    if ($wd && intval($wd->n) > 0) {
        safe_w_sql("ALTER TABLE BookingCompetitions ALTER COLUMN BcWishWith SET DEFAULT 1, ALTER COLUMN BcWishFree SET DEFAULT 1");
    }

    // v55 — the departures' table is the only source of dates (lib/sessionrules.php): four dates per
    // departure (NULL = its default, an hour before it starts or the eve at 23:59), and its waiting
    // list rules. BcAllowClubs: registration limited to some clubs, departments or regions
    // (lib/agrements.php). BookingSessionRules was created at v29, above. The data is moved once,
    // when the first column is created.
    $v55 = bk_colonne('BookingSessionRules', 'BdModUntil', "DATETIME NULL AFTER BdOpenTo");
    bk_colonne('BookingSessionRules', 'BdCancelUntil', "DATETIME NULL AFTER BdModUntil");
    bk_colonne('BookingSessionRules', 'BdWaitAll', "TINYINT NOT NULL DEFAULT 0 AFTER BdCancelUntil");
    bk_colonne('BookingSessionRules', 'BdAutoAfter', "TINYINT NOT NULL DEFAULT 1 AFTER BdWaitAll");
    bk_colonne('BookingCompetitions', 'BcAllowClubs', "TEXT NULL AFTER BcEarlyFrom");
    // v57 — BdState 2 opens the departure once ONE given departure (BdAfterSes) is full, no longer
    // "the earlier ones", and the opening is written (bk_session_autoopen). Read by
    // bk_session_rules(), hence before the v55 move below. Existing rows, once: the closest earlier
    // departure not closed; without any, the old rule had it open at once.
    if (bk_colonne('BookingSessionRules', 'BdAfterSes', "TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER BdState")) {
        bk_session_after_migrate();
    }
    if ($v55) bk_period_migrate();

    // v58 — official competition or not (lib/ffta-event.php): 1 / 0 as chosen by the organiser, NULL =
    // never chosen (not official). Only the official ones count in the archers' statistics. The
    // FFTA calendar, when it knows the competition, decides instead.
    bk_colonne('BookingCompetitions', 'BcOfficial', "TINYINT NULL");

    // v56 — what the organiser should look at, for the menu (lib/targets.php, bk_attention_*): a
    // departure to fix (1), a waiting registration that can be validated now (2), and when it was
    // computed (UTC). Written by the paths that change it, read by the menu with the query it
    // already makes: never computed on a page outside the module.
    bk_colonne('BookingCompetitions', 'BcAttention', "TINYINT NOT NULL DEFAULT 0");
    bk_colonne('BookingCompetitions', 'BcAttentionAt', "DATETIME NULL");

    // v60 — former numbers of a competition imported again (lib/adopt.php): a link already shared
    // (?t=) leads to the version in place (public/boot.php).
    $first = !safe_fetch(safe_r_sql("SELECT 1 AS x FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingMoved'"));
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingMoved (
        MvOld  INT UNSIGNED NOT NULL PRIMARY KEY,
        MvNew  INT UNSIGNED NOT NULL,
        MvCode VARCHAR(50)  NOT NULL DEFAULT '',
        MvWhen DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY MvNew (MvNew)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if ($first) {
        // Former v41, once: it reads every registration of the server, and this function runs again
        // at the first page of every visitor. Online registrations written without their lookup
        // table (EnIocCode empty), whose licence the FFTA export wrote as 999999: registration.php
        // has written it ever since.
        safe_w_sql("UPDATE Entries
            INNER JOIN BookingRegistrations ON BrEnId = EnId AND BrTournament = EnTournament
            INNER JOIN Tournament ON ToId = EnTournament
            SET EnIocCode = ToIocCode, EnTimestamp = EnTimestamp
            WHERE EnIocCode = '' AND ToIocCode <> ''");
    }

    // v63 — departures ("2,3") where the placement does not take a wish into account: the letter,
    // the "same target as" (organiser's choice, bk_place_wishes). Default: none, both count everywhere.
    // BcWishLetter / BcWishWith said whether the archers were offered them: no longer read since v55.
    bk_colonne('BookingCompetitions', 'BcSkipLetter', "VARCHAR(255) NOT NULL DEFAULT ''");
    bk_colonne('BookingCompetitions', 'BcSkipWith', "VARCHAR(255) NOT NULL DEFAULT ''");
    // BookingOrgWishes: the same two wishes for an archer the organiser entered in ianseo, who has no
    // online registration to hold them (lib/orgwishes.php). Licence, bow and departure: to find the
    // archer again in a new import of the competition.
    safe_w_sql("CREATE TABLE IF NOT EXISTS BookingOrgWishes (
        OwEnId       INT UNSIGNED NOT NULL,
        OwTournament INT UNSIGNED NOT NULL,
        OwLicence    VARCHAR(25)  NOT NULL DEFAULT '',
        OwDivision   VARCHAR(8)   NOT NULL DEFAULT '',
        OwSession    SMALLINT     NOT NULL DEFAULT 0,
        OwLetter     VARCHAR(2)   NOT NULL DEFAULT '',
        OwWith       VARCHAR(25)  NOT NULL DEFAULT '',
        PRIMARY KEY (OwEnId),
        KEY OwTournamentIdx (OwTournament)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // v64 — days the competition was announced on before each postponement (JSON list, the oldest
    // first: from, to, at): what the archers registered by then are told (lib/postpone.php, bk_pp_was).
    bk_colonne('BookingCompetitions', 'BcMoved', "TEXT NULL");

    $_SESSION[$flag] = true;
}

/** v57: the departure whose filling opens each departure left on "once the earlier ones are full". */
function bk_session_after_migrate()
{
    $closed = array();
    $rows = array();
    $rs = safe_r_sql("SELECT BdTournament, BdSession, BdState FROM BookingSessionRules WHERE BdState IN (0, 2)");
    while ($r = safe_fetch($rs)) {
        if (intval($r->BdState) === 0) $closed[intval($r->BdTournament)][intval($r->BdSession)] = true;
        else $rows[] = $r;
    }
    foreach ($rows as $r) {
        $t = intval($r->BdTournament);
        $o = intval($r->BdSession);
        $after = 0;
        $q = safe_r_sql("SELECT SesOrder FROM Session WHERE SesTournament = $t AND SesType = 'Q' AND SesOrder < $o ORDER BY SesOrder");
        while ($s = safe_fetch($q)) if (!isset($closed[$t][intval($s->SesOrder)])) $after = intval($s->SesOrder);
        safe_w_sql("UPDATE BookingSessionRules SET " . ($after ? "BdAfterSes = $after" : "BdState = 1")
            . " WHERE BdTournament = $t AND BdSession = $o");
    }
}

/**
 * v55: the general period and the old boxes as dates of each departure, for every competition not
 * over that has (or had, set aside by level 2) the detailed settings. Per departure, a date left to
 * its default takes the general one when there was one; the change limit is the departure's closing
 * (the old cap at the competition's first day was the bug reported on 2026-12-21) or its default
 * with "until 1 h before"; the cancel limit the eve of the competition at 23:59, or its default; the
 * manual validation becomes "waiting list for every registration" on every departure. The waiting
 * list is always offered from now on.
 */
function bk_period_migrate()
{
    require_once __DIR__ . '/competition.php';
    require_once __DIR__ . '/sessionrules.php';
    safe_w_sql("UPDATE BookingCompetitions SET BcWaitlist = 1");
    $rs = safe_r_sql("SELECT BcTournament, BcPublishLevel, BcOpenFrom, BcOpenTo, BcModUntilStart, BcCancelUntilStart,
            BcManualValidation, BcAdvancedBackup, ToWhenFrom
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
        WHERE ToWhenTo >= CURDATE() AND (BcPublishLevel = 3 OR BcAdvancedBackup IS NOT NULL)");
    $comps = array();
    while ($r = safe_fetch($rs)) $comps[] = $r;
    foreach ($comps as $c) {
        $t = intval($c->BcTournament);
        $v = (array) $c;
        if (intval($c->BcPublishLevel) !== 3) {
            $b = json_decode((string) $c->BcAdvancedBackup, true);
            if (!is_array($b)) continue;
            foreach (array('BcOpenFrom', 'BcOpenTo', 'BcModUntilStart', 'BcCancelUntilStart', 'BcManualValidation') as $k) {
                if (array_key_exists($k, $b)) $v[$k] = $b[$k];
            }
        }
        $genFrom = trim((string) $v['BcOpenFrom']);
        $genTo = trim((string) $v['BcOpenTo']);
        // bytes: an ASCII date
        $eve = date('Y-m-d H:i:s', strtotime(substr((string) $c->ToWhenFrom, 0, 10) . ' 00:00:00') - 60);
        $rules = bk_session_rules($t, true);
        $rows = array();
        foreach (bk_comp_sessions($t) as $s) {
            $o = intval($s->SesOrder);
            $r = $rules[$o] ?? null;
            $start = bk_session_start_at($t, $o, $s);
            $limit = bk_session_limit_at($t, $o, $s);
            $from = $r && trim((string) $r->BdOpenFrom) !== '' ? (string) $r->BdOpenFrom : $genFrom;
            $to = $r && trim((string) $r->BdOpenTo) !== '' ? (string) $r->BdOpenTo : $genTo;
            if ($to !== '' && ($start === '' || $to >= $start || $to >= $limit)) $to = '';   // at its default, or past it
            $close = $to !== '' ? $to : $limit;
            $mod = empty($v['BcModUntilStart']) && $to !== '' ? $to : '';
            $cancel = '';
            if (empty($v['BcCancelUntilStart'])) {
                $cancel = max($mod !== '' ? $mod : $close, min($limit, $eve));
                if ($cancel === $limit) $cancel = '';
            }
            $rows[$o] = array('state' => $r ? intval($r->BdState) : BK_SES_OPEN,
                'after' => $r ? intval($r->BdAfterSes) : 0, 'from' => $from, 'to' => $to,
                'mod' => $mod, 'cancel' => $cancel, 'wait_all' => empty($v['BcManualValidation']) ? 0 : 1, 'auto_after' => 1);
        }
        if ($rows) bk_session_rules_save($t, $rows);
    }
}

/** v53: every old registration restriction (columns and level-3 copies kept aside) as an early opening. */
function bk_early_migrate()
{
    $now = safe_fetch(safe_r_sql("SELECT NOW() AS n"))->n;
    $rs = safe_r_sql("SELECT BcTournament, BcOpenFrom, BcOpenTo, BcRestrictKind, BcRestrictCode, BcRestrictTo,
            BcAdvancedBackup, ToCommitee, ToWhenTo
        FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament
        WHERE BcRestrictKind IN ('CD', 'CR') OR BcAdvancedBackup LIKE '%\"BcRestrictKind\":\"C%'");
    while ($r = safe_fetch($rs)) {
        $end = $r->ToWhenTo . ' 23:59:59';
        $set = array();
        if ($r->BcRestrictKind === 'CD' || $r->BcRestrictKind === 'CR') {
            $c = bk_early_convert((array) $r, $r->ToCommitee, $end, $now);
            $set[] = "BcOpenFrom = " . ($c['BcOpenFrom'] === null ? 'NULL' : StrSafe_DB($c['BcOpenFrom']));
            $set[] = "BcEarlyOpen = " . ($c['BcEarlyOpen'] === null ? 'NULL' : StrSafe_DB($c['BcEarlyOpen']));
            $set[] = "BcEarlyFrom = " . ($c['BcEarlyFrom'] === null ? 'NULL' : StrSafe_DB($c['BcEarlyFrom']));
            $set[] = "BcRestrictKind = '', BcRestrictCode = '', BcRestrictTo = NULL";
        }
        $b = json_decode((string) $r->BcAdvancedBackup, true);
        if (is_array($b) && in_array($b['BcRestrictKind'] ?? '', array('CD', 'CR'), true)) {
            $b = array_merge($b, bk_early_convert($b, $r->ToCommitee, $end, $now));
            $b['BcRestrictKind'] = ''; $b['BcRestrictCode'] = ''; $b['BcRestrictTo'] = null;
            $set[] = "BcAdvancedBackup = " . StrSafe_DB(json_encode($b, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
        if ($set) safe_w_sql("UPDATE BookingCompetitions SET " . implode(', ', $set) . " WHERE BcTournament = " . intval($r->BcTournament));
    }
}

/**
 * One old restriction ($s: BcOpenFrom, BcOpenTo, BcRestrictKind, BcRestrictCode, BcRestrictTo) as
 * the new columns: BcOpenFrom (opening to everyone), BcEarlyOpen, BcEarlyFrom.
 */
function bk_early_convert($s, $org, $end, $now)
{
    $from = (string) ($s['BcOpenFrom'] ?? '');
    $all = (string) ($s['BcRestrictTo'] ?? '');
    if ($all === '') $all = (string) ($s['BcOpenTo'] ?? '') !== '' ? (string) $s['BcOpenTo'] : $end;
    $f = $from !== '' ? $from : $now;
    if ($f >= $all) return array('BcOpenFrom' => $all, 'BcEarlyOpen' => null, 'BcEarlyFrom' => null);
    // bytes, below: approval numbers and area codes are ASCII
    $org = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $org));
    $code = strtoupper(trim((string) ($s['BcRestrictCode'] ?? '')));
    $kind = (string) $s['BcRestrictKind'];
    if (strpbrk($code, '%_') !== false)                                   $rule = array('k' => 'C', 'c' => $code);
    // bytes, the two lines below: ASCII approval number
    elseif ($kind === 'CD' && $code !== '' && substr($org, 2, 2) === $code) $rule = array('k' => 'CD', 'c' => substr($org, 0, 4));
    elseif ($kind === 'CR' && $code !== '' && substr($org, 0, 2) === $code) $rule = array('k' => 'CR', 'c' => $code);
    elseif ($kind === 'CR' && $code !== '')                                $rule = array('k' => 'C', 'c' => $code . '00000');
    elseif ($code !== '')                                                  $rule = array('k' => 'C', 'c' => '__' . $code . '%');
    else return array('BcOpenFrom' => $from === '' ? null : $from, 'BcEarlyOpen' => null, 'BcEarlyFrom' => null);
    $rule['f'] = $f;
    return array('BcOpenFrom' => $all, 'BcEarlyOpen' => json_encode(array($rule), JSON_UNESCAPED_SLASHES), 'BcEarlyFrom' => $f);
}
