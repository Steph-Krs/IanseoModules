<?php
/**
 * Tables of the field monitor.
 *
 * Called by lib/boot.php only, never by menu.php. Guarded by a session flag so
 * that it costs one check per session; the version in the flag name replays the
 * body after an update of the module. The body therefore runs again on every
 * new session: it only holds idempotent statements.
 */

const LMO_SCHEMA_VERSION = 1;

/**
 * Create the module tables when they are missing.
 *
 * LmEndLog keeps, for every end, when it was complete for the first time and
 * when it last changed. The core only keeps the time of the last change of an
 * archer (QuTimestamp), which tells neither the pace of a target nor the
 * corrections made afterwards.
 *
 * End 0 of a ref marks when the module started watching it; LeBackfill flags
 * ends found already complete, whose time is not an arrival time.
 *
 * LeKind: Q qualification (LeRef = "EnId.distance"), I individual final,
 * T team final (LeRef = "event|matchno"), R round-robin match
 * (LeRef = "team|event|level|group|round|matchno").
 */
function lmo_schema() {
    $flag = '_lmo_schema_v' . LMO_SCHEMA_VERSION;
    if (!empty($_SESSION[$flag])) return;

    safe_w_sql("CREATE TABLE IF NOT EXISTS LmEndLog (
        LeTournament INT UNSIGNED NOT NULL,
        LeKind CHAR(1) NOT NULL,
        LeRef VARCHAR(40) NOT NULL,
        LeEnd TINYINT UNSIGNED NOT NULL,
        LeFirstSeen DATETIME NOT NULL,
        LeLastChange DATETIME NOT NULL,
        LeChanges SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        LeBackfill TINYINT UNSIGNED NOT NULL DEFAULT 0,
        LeArrows VARCHAR(12) NOT NULL DEFAULT '',
        PRIMARY KEY (LeTournament, LeKind, LeRef, LeEnd)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Corrections made from this module: what the end held right after the
    // correction. The grid compares it with what the end holds now, which shows
    // a correction replaced afterwards, most often by the device sending its own
    // value again.
    safe_w_sql("CREATE TABLE IF NOT EXISTS LmEdit (
        LdTournament INT UNSIGNED NOT NULL,
        LdEntry INT UNSIGNED NOT NULL,
        LdDistance TINYINT UNSIGNED NOT NULL,
        LdEnd TINYINT UNSIGNED NOT NULL,
        LdArrows VARCHAR(12) NOT NULL DEFAULT '',
        LdAt DATETIME NOT NULL,
        PRIMARY KEY (LdTournament, LdEntry, LdDistance, LdEnd)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $_SESSION[$flag] = true;
}
