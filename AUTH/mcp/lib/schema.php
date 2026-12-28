<?php
/**
 * mcp/lib/schema.php — tables of the assistants' connections.
 *
 *  AuthMcpGrants — one row per connection: who (archer, organiser with ONE of their structures, server
 *                  administrator's phone widget), what may be read, its own address, until when.
 *  AuthMcpTokens — codes and tokens, by their SHA-256 only: a copy of the database opens nothing.
 *  AuthMcpCalls  — what was read and when; never the question asked nor the answer.
 *
 * All the dates are UTC, written and compared with UTC_TIMESTAMP(): NOW() follows the time zone of the
 * competition open in the session.
 */
require_once dirname(__DIR__, 2) . '/lib.php';
require_once dirname(__DIR__, 2) . '/booking/lib/schema.php';   // bk_colonne

if (!defined('MCP_SCHEMA_VERSION')) define('MCP_SCHEMA_VERSION', 1);

function mcp_schema()
{
    $flag = '_mcp_schema_v' . MCP_SCHEMA_VERSION;
    if (!empty($_SESSION[$flag])) return;
    $opt = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    // MgSpace: arch, org or key (phone widget). MgState: wait (prepared, not joined yet),
    // on, off. MgAddress is compared as it stands, hence its collation.
    safe_w_sql("CREATE TABLE IF NOT EXISTS AuthMcpGrants (
        MgId       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        MgSpace    VARCHAR(4)   NOT NULL,
        MgAccount  INT UNSIGNED NOT NULL,
        MgAddress  CHAR(22) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        MgRole     VARCHAR(8)   NOT NULL DEFAULT '',
        MgScope    VARCHAR(16)  NOT NULL DEFAULT '',
        MgClient   VARCHAR(32)  NOT NULL DEFAULT '',
        MgLang     VARCHAR(5)   NOT NULL DEFAULT 'en',
        MgState    VARCHAR(4)   NOT NULL DEFAULT 'wait',
        MgCreated  DATETIME     NOT NULL,
        MgUntil    DATETIME     NOT NULL,
        MgLastUse  DATETIME     NULL,
        MgSeen     TINYINT      NOT NULL DEFAULT 0,
        MgDay      DATE         NULL,
        MgDayCalls INT UNSIGNED NOT NULL DEFAULT 0,
        MgMinute   INT UNSIGNED NOT NULL DEFAULT 0,
        MgMinCalls INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY MgAddressIdx (MgAddress),
        KEY MgAccountIdx (MgSpace, MgAccount)
    )$opt");

    // MkKind: c (authorisation code), a (access), r (refresh), h (widget).
    safe_w_sql("CREATE TABLE IF NOT EXISTS AuthMcpTokens (
        MkHash      CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
        MkGrant     INT UNSIGNED NOT NULL,
        MkKind      CHAR(1)      NOT NULL,
        MkUntil     DATETIME     NOT NULL,
        MkUsedAt    DATETIME     NULL,
        MkChallenge VARCHAR(64)  NOT NULL DEFAULT '',
        MkRedirect  VARCHAR(255) NOT NULL DEFAULT '',
        KEY MkGrantIdx (MkGrant),
        KEY MkUntilIdx (MkUntil)
    )$opt");

    safe_w_sql("CREATE TABLE IF NOT EXISTS AuthMcpCalls (
        MlId     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        MlGrant  INT UNSIGNED NOT NULL,
        MlWhen   DATETIME     NOT NULL,
        MlTool   VARCHAR(40)  NOT NULL,
        MlTour   INT UNSIGNED NOT NULL DEFAULT 0,
        MlRows   INT UNSIGNED NOT NULL DEFAULT 0,
        MlMs     INT UNSIGNED NOT NULL DEFAULT 0,
        MlResult VARCHAR(8)   NOT NULL DEFAULT '',
        KEY MlGrantIdx (MlGrant, MlWhen),
        KEY MlWhenIdx (MlWhen)
    )$opt");

    // When this very session signed in (UTC) and whether a second factor was passed: preparing a
    // connection asks for a recent sign-in. Written at sign-in, only while the service is on.
    bk_colonne('AuthSessions', 'AsnAuthAt', 'DATETIME NULL');
    bk_colonne('AuthSessions', 'AsnMfa', 'TINYINT NOT NULL DEFAULT 0');
    bk_colonne('BookingSessions', 'BkAuthAt', 'DATETIME NULL');

    $_SESSION[$flag] = true;
}

/** What the tables of the whole module are at: written once they are known to be up to date. */
function mcp_schema_mark()
{
    require_once dirname(__DIR__, 2) . '/shop/lib/schema.php';
    return 'bk' . BK_SCHEMA_VERSION . '-shp' . SHP_SCHEMA_VERSION . '-mcp' . MCP_SCHEMA_VERSION . '-' . MCP_AUTH_SCHEMA;
}

/** Session flags of the schema functions of AUTH, as lib.php and names-lib.php name them. */
const MCP_AUTH_SCHEMA = '_aut_schema_v13';

/**
 * An assistant never sends a cookie: each call is a new PHP session, in which every schema function
 * would run whole (350 queries). Their flags are set beforehand once a mark in Parameters says the
 * tables are up to date; after an update of the module, the first call brings them up to date itself.
 */
function mcp_schema_ready()
{
    $flags = array('_aut_names_v1', MCP_AUTH_SCHEMA, '_aut_news_schema_v2', '_aut_stats_schema_v3', '_mcp_schema_v' . MCP_SCHEMA_VERSION);
    $mark = mcp_schema_mark();
    $flags[] = '_bk_schema_v' . BK_SCHEMA_VERSION;
    $flags[] = '_shp_schema_v' . SHP_SCHEMA_VERSION;
    if (GetParameter('AutMcpSchema', false, '') !== $mark) {
        $r = safe_fetch(safe_w_sql("SELECT GET_LOCK('aut_mcp_schema', 10) AS ok"));
        if (!$r || intval($r->ok) !== 1) return false;
        aut_table_names();
        aut_ensure_schema();
        bk_schema();
        shp_schema();
        mcp_schema();
        SetParameter('AutMcpSchema', $mark);
        safe_w_sql("DO RELEASE_LOCK('aut_mcp_schema')");
    }
    foreach ($flags as $f) $_SESSION[$f] = true;
    return true;
}
