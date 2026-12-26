<?php
/**
 * Database schema of the display levels module.
 *
 * Two tables, created when a page of the module opens, never from menu.php:
 *   BeginnerLevels     (Bgn) the level chosen by each account, and under the empty
 *                       name the default, for those who have not chosen;
 *   BeginnerPages (Bgp) the pages whose level the administrator has changed, and
 *                       only those: the others follow lib/pages.php, updates included.
 *
 * The body runs once per session, and again after an update of the module.
 */

const BGN_SCHEMA_VERSION = 2;

/** Create the module's tables if they are missing. */
function bgn_schema() {
    $flag = '_bgn_schema_v' . BGN_SCHEMA_VERSION;
    if (!empty($_SESSION[$flag])) return;

    safe_w_sql("CREATE TABLE IF NOT EXISTS BeginnerLevels (
        BgnUser    VARCHAR(64)      NOT NULL DEFAULT '',
        BgnLevel   TINYINT UNSIGNED NOT NULL DEFAULT 3,
        PRIMARY KEY (BgnUser)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    safe_w_sql("CREATE TABLE IF NOT EXISTS BeginnerPages (
        BgpPage    VARCHAR(190)     NOT NULL,
        BgpLevel   TINYINT UNSIGNED NOT NULL,
        PRIMARY KEY (BgpPage)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $_SESSION[$flag] = true;
}
