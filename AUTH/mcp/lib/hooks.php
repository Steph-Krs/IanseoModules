<?php
/**
 * mcp/lib/hooks.php — what the rest of AUTH calls about the assistants' connections: a sign-in, a
 * password changed, an account erased, the nightly purge, a copy of the database put back.
 *
 * Light, and silent on a server that never opened the service (no mcp.local.json): not one query. A
 * missing table or column is no error either (codes 1146, 1054).
 */
require_once __DIR__ . '/conf.php';

/**
 * Cuts every connection of an account: password changed, signed out everywhere, second factor changed,
 * account closed. $spaces: the spaces the account may hold ('arch', or 'org' and 'key').
 */
function mcp_revoke_account(array $spaces, $account)
{
    if (!is_file(MCP_CONF)) return;
    $in = implode(',', array_map('StrSafe_DB', $spaces));
    $soft = array(0, 1146);
    safe_w_sql("DELETE AuthMcpTokens FROM AuthMcpTokens INNER JOIN AuthMcpGrants ON MgId = MkGrant
        WHERE MgSpace IN ($in) AND MgAccount = " . intval($account), false, $soft);
    safe_w_sql("UPDATE AuthMcpGrants SET MgState = 'off' WHERE MgSpace IN ($in) AND MgAccount = " . intval($account), false, $soft);
}

/** Cuts everything: the switch of the administrator, or a copy of the database put back. */
function mcp_revoke_all()
{
    if (!is_file(MCP_CONF)) return;
    safe_w_sql("DELETE FROM AuthMcpTokens", false, array(0, 1146));
    safe_w_sql("UPDATE AuthMcpGrants SET MgState = 'off' WHERE MgState <> 'off'", false, array(0, 1146));
}

/** An account erased or anonymised: nothing of its connections stays. */
function mcp_forget_account($space, $account)
{
    if (!is_file(MCP_CONF)) return;
    $w = "MgSpace = " . StrSafe_DB($space) . " AND MgAccount = " . intval($account);
    foreach (array("DELETE AuthMcpTokens FROM AuthMcpTokens INNER JOIN AuthMcpGrants ON MgId = MkGrant WHERE $w",
        "DELETE AuthMcpCalls FROM AuthMcpCalls INNER JOIN AuthMcpGrants ON MgId = MlGrant WHERE $w",
        "DELETE FROM AuthMcpGrants WHERE $w") as $sql) safe_w_sql($sql, false, array(0, 1146));
}

/** Once a day, with the other logs of AUTH. */
function mcp_purge()
{
    if (!is_file(MCP_CONF)) return;
    $soft = array(0, 1146);
    safe_w_sql("DELETE FROM AuthMcpTokens WHERE MkUntil < UTC_TIMESTAMP() - INTERVAL 1 DAY LIMIT 20000", false, $soft);
    safe_w_sql("DELETE FROM AuthMcpCalls WHERE MlWhen < UTC_TIMESTAMP() - INTERVAL " . MCP_LOG_D . " DAY LIMIT 20000", false, $soft);
    safe_w_sql("DELETE FROM AuthMcpGrants WHERE MgUntil < UTC_TIMESTAMP() - INTERVAL " . MCP_LOG_D . " DAY
        OR (MgState = 'off' AND COALESCE(MgLastUse, MgCreated) < UTC_TIMESTAMP() - INTERVAL " . MCP_LOG_D . " DAY) LIMIT 20000", false, $soft);
}

/**
 * Somebody has just signed in: when (UTC), and whether a second factor was passed. Preparing a connection
 * asks for a recent sign-in. $space: 'arch' or 'org'.
 */
function mcp_signed_in($space, $tokenHash)
{
    if (!mcp_on() || !preg_match('/^[0-9a-f]{64}$/D', (string) $tokenHash)) return;
    if ($space === 'arch') {
        safe_w_sql("UPDATE BookingSessions SET BkAuthAt = UTC_TIMESTAMP() WHERE BkTokenHash = '$tokenHash'", false, array(0, 1054, 1146));
    } else {
        safe_w_sql("UPDATE AuthSessions SET AsnAuthAt = UTC_TIMESTAMP(), AsnMfa = " . (!empty($GLOBALS['AUT_MFA_DONE']) ? 1 : 0) . "
            WHERE AsnTokenHash = '$tokenHash'", false, array(0, 1054, 1146));
    }
}

/**
 * An archer session opened from the organiser's one of the same person (switch-space.php): nobody typed
 * anything, so it is as old as the sign-in it comes from. $asnId: row of the organiser session.
 */
function mcp_signed_from($tokenHash, $asnId)
{
    if (!mcp_on() || !preg_match('/^[0-9a-f]{64}$/D', (string) $tokenHash)) return;
    safe_w_sql("UPDATE BookingSessions SET BkAuthAt = (SELECT AsnAuthAt FROM AuthSessions WHERE AsnId = " . intval($asnId) . ")
        WHERE BkTokenHash = '$tokenHash'", false, array(0, 1054, 1146));
}

/**
 * Page an organiser comes back to after signing in, '' for the usual one: the agreement asked by an
 * assistant, or the page of the connections. Kept in the session, good once, for 30 minutes; only
 * these exact pages.
 */
function mcp_next_after_login()
{
    $n = $_SESSION['AUT_NEXT'] ?? null;
    unset($_SESSION['AUT_NEXT']);
    if (!is_array($n) || time() - intval($n['at'] ?? 0) > 1800) return '';
    $p = (string) ($n['page'] ?? '');
    return preg_match('#^(mcp/authorize\.php\?r=[a-f0-9]{16}|assistants\.php|admin/assistants\.php)$#D', $p) ? $p : '';
}
