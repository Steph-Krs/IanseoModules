<?php
/**
 * tnm-schema.php — tables of the module, created by its configuration page (never by menu.php,
 * which only reads).
 *
 * Played once per session: the version in the flag makes it run again after an update. Each table
 * is created before any migration touches it, so a new installation goes to the end.
 */

const TNM_SCHEMA_VERSION = 1;

function tnm_schema()
{
    $flag = '_tnm_schema_v' . TNM_SCHEMA_VERSION;
    if (!empty($_SESSION[$flag])) return;

    // BcTournament/BvTournament mirror Tournament.ToId, which is INT UNSIGNED. They
    // must never be narrower than the column they copy — see the migration below.
    safe_r_sql("CREATE TABLE IF NOT EXISTS TNM_BsoConfig (
        BcTournament  INT UNSIGNED NOT NULL,
        BcEvent       VARCHAR(10) NOT NULL,
        BcBsoCount    SMALLINT    NOT NULL DEFAULT 10,
        BcStartTarget SMALLINT    NOT NULL DEFAULT 1,
        BcSchedule    TEXT,
        BcUpdated     DATETIME    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        BcSkipCheck   TINYINT(1)  NOT NULL DEFAULT 0,
        PRIMARY KEY (BcTournament, BcEvent)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    safe_r_sql("CREATE TABLE IF NOT EXISTS TNM_BsoVolee (
        BvTournament  INT UNSIGNED NOT NULL,
        BvEvent       VARCHAR(10) NOT NULL,
        BvRound       TINYINT     NOT NULL,
        BvTeam        INT         NOT NULL,
        BvTarget      SMALLINT,
        BvScore       SMALLINT,
        BvStatus      TINYINT,
        BvManual      TINYINT(1)  NOT NULL DEFAULT 0,
        BvUpdated     DATETIME    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        BvRank        TINYINT     NULL,
        PRIMARY KEY (BvTournament, BvEvent, BvRound, BvTeam)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // ── Migration: competition columns widened to INT UNSIGNED (1.0.20) ───────────
    // They used to be SMALLINT, i.e. 32 767 at most, on the assumption that a database
    // never holds that many competitions. It is the wrong assumption: Tournament.ToId
    // is an AUTO_INCREMENT counter, and a counter only ever goes up. Deleting rows does
    // not lower it, and a single INSERT carrying an explicit high ToId — a test bench
    // building a disposable competition, an import keeping the source ids — leaves it
    // above 32 767 for good.
    // What made this worth fixing rather than watching: ianseo runs without
    // STRICT_TRANS_TABLES, so MySQL/MariaDB does not reject the oversized value, it
    // silently clamps it to 32 767. And since the column is part of the primary key,
    // every competition past that point would quietly share one BSO configuration and
    // one set of ends.
    // Both tables are created just above, so information_schema always answers here.
    foreach (array('TNM_BsoConfig' => 'BcTournament', 'TNM_BsoVolee' => 'BvTournament') as $table => $col) {
        $rs = safe_r_sql("SELECT DATA_TYPE, COLUMN_TYPE FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . StrSafe_DB($table) . "
              AND COLUMN_NAME=" . StrSafe_DB($col));
        $row = safe_fetch($rs);
        if (!$row) continue;
        $has = strtolower($row->DATA_TYPE) . (stripos($row->COLUMN_TYPE, 'unsigned') !== false ? ' unsigned' : '');
        if ($has !== 'int unsigned') safe_r_sql("ALTER TABLE `$table` MODIFY `$col` INT UNSIGNED NOT NULL");
    }

    // ── Template for a future migration ───────────────────────────────────────────
    // $rs = safe_r_sql("SELECT 1 FROM information_schema.COLUMNS
    //     WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='TNM_BsoConfig' AND COLUMN_NAME='BcNewCol'");
    // if (!safe_fetch($rs))
    //     safe_r_sql("ALTER TABLE TNM_BsoConfig ADD COLUMN BcNewCol TINYINT NOT NULL DEFAULT 0");

    $_SESSION[$flag] = true;
}
