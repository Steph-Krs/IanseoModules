<?php
/**
 * Database schema of the international TXT module: one table.
 *
 * TxtInterLinks (Lk): which FFTA licence each World Archery athlete holds, so
 * that an archer recognised or chosen once is never asked again. An empty
 * licence means "leave this athlete out of the files" (no FFTA licence).
 *
 * Created when a page of the module opens, never from menu.php. The body is
 * gated by a session flag carrying the schema version.
 */

const TXI_SCHEMA_VERSION = 1;

/** Create the module's table if it is missing. */
function txi_schema() {
    $flag = '_txi_schema_v' . TXI_SCHEMA_VERSION;
    if (!empty($_SESSION[$flag])) return;
    safe_w_sql("CREATE TABLE IF NOT EXISTS TxtInterLinks (
        LkWaId    INT UNSIGNED NOT NULL,
        LkLicence VARCHAR(25)  NOT NULL DEFAULT '',
        LkManual  TINYINT UNSIGNED NOT NULL DEFAULT 0,
        LkUpdated DATETIME     NULL,
        PRIMARY KEY (LkWaId)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $_SESSION[$flag] = true;
}
