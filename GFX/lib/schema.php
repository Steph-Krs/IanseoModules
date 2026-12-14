<?php
/**
 * Database schema of the broadcast graphics module.
 *
 * Tables are created when a page of the module opens, never from menu.php. The body is gated
 * by a session flag carrying the schema version, so it costs one pass per session and replays
 * after an update of the module. It therefore runs on EVERY new session: anything added here
 * that rewrites existing rows must be gated on a column having just been created.
 *
 * Three tables, one prefix each, none shared with the core:
 *   GfxSetup  (Gxs) one row per competition: the secret keys of the output pages and of
 *                       the control buttons (Stream Deck), what is on air, the look, the
 *                       operator's saved texts and buttons, wind and timing;
 *   GfxSeen   (Gxn) when each output page last asked for news, so the control page can
 *                       tell the operator that CasparCG, OBS or the big screen is connected;
 *   GfxShared (Gxh) what the competitions of the installation share, and the module's options
 *                       (lib/shared.php), all off until the server administrator turns them on.
 *
 * GxsTournament and GxnTournament hold a Tournament.ToId and take its type, INT UNSIGNED: an
 * AUTO_INCREMENT counter can sit far above the number of competitions that exist, and a
 * narrower column truncates without a warning.
 */

const GFX_SCHEMA_VERSION = 2;

/**
 * Create the module's tables if they are missing.
 */
function gfx_schema() {
    $flag = '_gfx_schema_v' . GFX_SCHEMA_VERSION;
    if (!empty($_SESSION[$flag])) return;

    safe_w_sql("CREATE TABLE IF NOT EXISTS GfxSetup (
        GxsTournament INT UNSIGNED    NOT NULL,
        GxsKey        CHAR(32)        NOT NULL,
        GxsDeckKey    CHAR(32)        NOT NULL,
        GxsRevision   INT UNSIGNED    NOT NULL DEFAULT 1,
        GxsOnAir      MEDIUMTEXT      NULL,
        GxsTheme      TEXT            NULL,
        GxsTexts      MEDIUMTEXT      NULL,
        GxsLive       TEXT            NULL,
        GxsLiveAt     BIGINT UNSIGNED NOT NULL DEFAULT 0,
        GxsUpdated    DATETIME        NULL,
        PRIMARY KEY (GxsTournament),
        UNIQUE KEY GxsKey (GxsKey),
        UNIQUE KEY GxsDeckKey (GxsDeckKey)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    safe_w_sql("CREATE TABLE IF NOT EXISTS GfxSeen (
        GxnTournament INT UNSIGNED    NOT NULL,
        GxnOutput     VARCHAR(8)      NOT NULL,
        GxnMode       VARCHAR(3)      NOT NULL,
        GxnAt         BIGINT UNSIGNED NOT NULL DEFAULT 0,
        GxnAddress    VARCHAR(45)     NOT NULL DEFAULT '',
        PRIMARY KEY (GxnTournament, GxnOutput, GxnMode)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    safe_w_sql("CREATE TABLE IF NOT EXISTS GfxShared (
        GxhScope   VARCHAR(16)  NOT NULL,
        GxhKey     VARCHAR(80)  NOT NULL,
        GxhData    MEDIUMTEXT   NULL,
        GxhUpdated DATETIME     NULL,
        PRIMARY KEY (GxhScope, GxhKey)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $_SESSION[$flag] = true;
}
