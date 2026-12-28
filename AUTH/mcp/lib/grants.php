<?php
/**
 * mcp/lib/grants.php — connections of the assistants: prepared on the site, joined once, used, cut.
 *
 * A connection has an address of its own (/mcp/<22 random characters>), shown to the person who prepares
 * it. The assistant must name that address when it asks for the agreement and at every call: a link
 * made from someone else's assistant carries another address, and is refused (authorize.php).
 *
 * Tokens are random, kept by their hash, and work at the address of their connection only.
 */
require_once __DIR__ . '/conf.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/hooks.php';

function mcp_hash($token) { return hash('sha256', (string) $token); }
function mcp_secret($kind) { return 'iam_' . $kind . '_' . mcp_b64(random_bytes(32)); }

/** Event in AUTH's log. None of these names is one the sign-in counters or fail2ban look for. */
function mcp_log($event, $who = '')
{
    aut_log($event, $who, $_SERVER['REMOTE_ADDR'] ?? '');
}

/* ---- Connections ---- */

/**
 * Prepares a connection and returns its row, or null when the account has as many as allowed. An
 * address prepared earlier and never joined gives way.
 */
function mcp_prepare($space, $account, $role = '', $scope = '')
{
    mcp_schema();
    $account = intval($account);
    $s = StrSafe_DB($space);
    safe_w_sql("UPDATE AuthMcpGrants SET MgState = 'off' WHERE MgSpace = $s AND MgAccount = $account AND MgState = 'wait'");
    if (count(mcp_list($space, $account)) >= MCP_MAX_GRANTS) return null;
    $address = mcp_b64(random_bytes(16));
    safe_w_sql("INSERT INTO AuthMcpGrants (MgSpace, MgAccount, MgAddress, MgRole, MgScope, MgLang, MgState, MgCreated, MgUntil) VALUES ("
        . "$s, $account, '$address', " . StrSafe_DB($role) . ", " . StrSafe_DB($scope) . ", " . StrSafe_DB(mb_substr(aut_lang_code(), 0, 5)) . ",
        'wait', UTC_TIMESTAMP(), UTC_TIMESTAMP() + INTERVAL " . MCP_PREPARE_S . " SECOND)");
    return mcp_grant_at($address);
}

/** Row of a connection by its address, with MgLive: neither cut nor over. */
function mcp_grant_at($address)
{
    if (!mcp_address_ok($address)) return null;
    return safe_fetch(safe_w_sql("SELECT *, (MgState <> 'off' AND MgUntil > UTC_TIMESTAMP()) AS MgLive
        FROM AuthMcpGrants WHERE MgAddress = '$address'")) ?: null;
}

/** Connections in use of an account ('' and 0: all of them), latest first. */
function mcp_list($space = '', $account = 0)
{
    $out = array();
    $rs = safe_r_sql("SELECT *, (SELECT COUNT(*) FROM AuthMcpCalls WHERE MlGrant = MgId) AS MgCalls FROM AuthMcpGrants
        WHERE MgState = 'on' AND MgUntil > UTC_TIMESTAMP()"
        . ($space !== '' ? " AND MgSpace = " . StrSafe_DB($space) . " AND MgAccount = " . intval($account) : '') . "
        ORDER BY MgCreated DESC, MgId DESC", false, true);
    while ($rs && ($r = safe_fetch($rs))) $out[] = $r;
    return $out;
}

/** Cuts one connection of an account (0: whoever holds it): its tokens are erased at once. */
function mcp_revoke($id, $space = '', $account = 0)
{
    $id = intval($id);
    safe_w_sql("UPDATE AuthMcpGrants SET MgState = 'off' WHERE MgId = $id AND MgState <> 'off'"
        . ($space !== '' ? " AND MgSpace = " . StrSafe_DB($space) . " AND MgAccount = " . intval($account) : ''));
    if (safe_w_affected_rows() < 1) return false;
    safe_w_sql("DELETE FROM AuthMcpTokens WHERE MkGrant = $id");
    return true;
}

/* ---- Codes and tokens ---- */

function mcp_token_add($grant, $kind, $seconds, $challenge = '', $redirect = '', $t = '')
{
    $t = $t !== '' ? $t : mcp_secret($kind);
    safe_w_sql("INSERT IGNORE INTO AuthMcpTokens (MkHash, MkGrant, MkKind, MkUntil, MkChallenge, MkRedirect) VALUES ('" . mcp_hash($t) . "', "
        . intval($grant) . ", '$kind', UTC_TIMESTAMP() + INTERVAL " . intval($seconds) . " SECOND, " . StrSafe_DB($challenge) . ", " . StrSafe_DB($redirect) . ")");
    return $t;
}

/**
 * The person agreed: the connection opens for this assistant. Returns the authorisation code, or ''
 * when the connection was joined or cut in the meantime.
 */
function mcp_grant_open($grant, $client, $challenge, $redirect)
{
    $id = intval($grant->MgId);
    safe_w_sql("UPDATE AuthMcpGrants SET MgState = 'on', MgClient = " . StrSafe_DB($client) . ", MgUntil = UTC_TIMESTAMP() + INTERVAL " . MCP_GRANT_D . " DAY
        WHERE MgId = $id AND MgState = 'wait' AND MgUntil > UTC_TIMESTAMP()");
    if (safe_w_affected_rows() !== 1) return '';
    return mcp_token_add($id, 'c', MCP_CODE_S, $challenge, $redirect);
}

/** New key of the administrator's phone widget: replaces the one before. Shown once, kept by its hash. */
function mcp_key_new($account)
{
    foreach (mcp_list('key', $account) as $g) mcp_revoke($g->MgId);
    $g = mcp_prepare('key', $account, AUT_ROLE_ADMIN);
    safe_w_sql("UPDATE AuthMcpGrants SET MgState = 'on', MgSeen = 1, MgUntil = UTC_TIMESTAMP() + INTERVAL " . MCP_KEY_D . " DAY WHERE MgId = " . intval($g->MgId));
    return mcp_token_add($g->MgId, 'h', MCP_KEY_D * 86400);
}

/** Row of a token with its connection, whatever its state: MkLive, MkAge (seconds since used). */
function mcp_token_row($token, $kind)
{
    if (!mcp_token_ok($token, $kind)) return null;
    return safe_fetch(safe_w_sql("SELECT AuthMcpTokens.*, AuthMcpGrants.*, (MkUntil > UTC_TIMESTAMP()) AS MkLive,
            TIMESTAMPDIFF(SECOND, MkUsedAt, UTC_TIMESTAMP()) AS MkAge, (MgState = 'on' AND MgUntil > UTC_TIMESTAMP()) AS MgLive
        FROM AuthMcpTokens INNER JOIN AuthMcpGrants ON MgId = MkGrant
        WHERE MkHash = '" . mcp_hash($token) . "' AND MkKind = '$kind'")) ?: null;
}

/** Claims a code or a refresh token: true for one caller only, whatever the number asking at once. */
function mcp_token_claim($row)
{
    safe_w_sql("UPDATE AuthMcpTokens SET MkUsedAt = UTC_TIMESTAMP() WHERE MkHash = '" . $row->MkHash . "' AND MkUsedAt IS NULL");
    return safe_w_affected_rows() === 1;
}

/**
 * Access and refresh tokens of a connection, as token.php answers them. $next: the refresh token to give
 * when it is already known (mcp_exchange_refresh). Each refresh token comes with a random value of its
 * own, from which the one after it is worked out.
 */
function mcp_tokens_issue($grant, $next = '')
{
    return array('access_token' => mcp_token_add($grant, 'a', MCP_ACCESS_S), 'token_type' => 'Bearer', 'expires_in' => MCP_ACCESS_S,
        'refresh_token' => mcp_token_add($grant, 'r', MCP_GRANT_D * 86400, mcp_b64(random_bytes(32)), '', $next), 'scope' => 'read offline_access');
}

/**
 * Exchange of the code. Returns the tokens, or '' (invalid_grant). A code that comes back cuts the
 * connection: somebody else holds it.
 */
function mcp_exchange_code($code, $client, $redirect, $verifier, $resource)
{
    $r = mcp_token_row($code, 'c');
    if (!$r || !$r->MgLive) return '';
    if ($r->MkUsedAt !== null) { mcp_reused($r); return ''; }
    if (!$r->MkLive || $r->MgClient !== $client || $r->MkRedirect !== $redirect) return '';
    // The address was already checked for the agreement; an assistant that repeats it here must not change it.
    if ($resource !== '' && $resource !== mcp_resource($r->MgAddress)) return '';
    if (!preg_match('/^[A-Za-z0-9._~-]{43,128}$/D', $verifier) || !hash_equals($r->MkChallenge, mcp_b64(hash('sha256', $verifier, true)))) return '';
    if (!mcp_token_claim($r)) { mcp_reused($r); return ''; }
    return mcp_tokens_issue($r->MkGrant);
}

/**
 * New tokens against a refresh token, good for one use. Returns the tokens, '' (invalid_grant) or 'slow'.
 *
 * The same one again within a minute is an answer that got lost, or two requests at once: it is served
 * again with the SAME refresh token as the first time, worked out from the old one and the random value
 * kept with it. A connection thus has one living refresh token: whoever copied one ends up using it after
 * its owner, or before, and the second of them cuts the connection.
 */
function mcp_exchange_refresh($token, $client)
{
    $r = mcp_token_row($token, 'r');
    if (!$r || !$r->MkLive || !$r->MgLive || $r->MgClient !== $client || mcp_who($r)['end']) return '';
    if ($r->MkUsedAt !== null && $r->MkAge > 60) { mcp_reused($r); return ''; }
    if (mcp_hit($r) === 'minute') return 'slow';
    if ($r->MkUsedAt === null) mcp_token_claim($r);   // lost to a twin request: that is the same minute
    $next = 'iam_r_' . mcp_b64(hash_hmac('sha256', $token, $r->MkChallenge, true));
    $n = mcp_token_row($next, 'r');
    if ($n && $n->MkUsedAt !== null) { mcp_reused($r); return ''; }   // its successor has served already
    return mcp_tokens_issue($r->MkGrant, $next);
}

/** A code or token used twice: the connection is cut, and its owner told on the site. */
function mcp_reused($r)
{
    mcp_revoke($r->MgId);
    safe_w_sql("UPDATE AuthMcpGrants SET MgSeen = 2 WHERE MgId = " . intval($r->MgId));
    mcp_log('MCP_REUSE', $r->MgSpace . ':' . $r->MgAccount);
}

/* ---- Who is calling ---- */

/**
 * What a connection may still do. ['end' => true]: over, the assistant must ask again. ['sleep' => key of
 * a text]: nothing is read until the person has been on the site. Otherwise 'who' => the account's row.
 * Rights are never taken from the connection alone: account, structure and terms are read again at
 * every call.
 */
function mcp_who($g)
{
    $end = array('end' => true, 'sleep' => '', 'who' => null);
    $ok = array('end' => false, 'sleep' => '', 'who' => null);
    require_once dirname(__DIR__, 2) . '/legal-lib.php';
    if ($g->MgSpace === 'arch') {
        if (!mcp_on('arch')) return $end;
        $a = safe_fetch(safe_r_sql("SELECT BaId, BaLicence, BaCguVer, TIMESTAMPDIFF(DAY, BaLastLogin, UTC_TIMESTAMP()) AS Away
            FROM BookingArchers WHERE BaId = " . intval($g->MgAccount) . " AND BaActive = 1"));
        if (!$a) return $end;
        $ok['who'] = $a;
        if ($a->Away === null || intval($a->Away) > MCP_SLEEP_ARCH) $ok['sleep'] = 'SleepAway';
        elseif (aut_legal_configured() && !aut_legal_archer_ok($a)) $ok['sleep'] = 'SleepTerms';
        return $ok;
    }
    $u = safe_fetch(safe_r_sql("SELECT AuthUsers.*, TIMESTAMPDIFF(DAY, AuLastLogin, UTC_TIMESTAMP()) AS Away
        FROM AuthUsers WHERE AuId = " . intval($g->MgAccount) . " AND AuActive = 1"));
    if (!$u) return $end;
    $ok['who'] = $u;
    if ($g->MgSpace === 'key') {   // the widget: the one thing an administrator's account may leave open
        return $u->AuRole === AUT_ROLE_ADMIN && $u->AuTotpEnabled ? $ok : $end;
    }
    if ($g->MgSpace !== 'org' || !mcp_on('org') || !in_array($g->MgRole, array(AUT_ROLE_CLUB, AUT_ROLE_CD, AUT_ROLE_CR, AUT_ROLE_FED), true)) return $end;
    $held = false;
    foreach (aut_user_views($u) as $v) if ($v['role'] === $g->MgRole && strcasecmp($v['scope'], $g->MgScope) === 0) $held = true;
    if (!$held) $ok['sleep'] = 'SleepView';
    elseif ($u->Away === null || intval($u->Away) > MCP_SLEEP_ORG) $ok['sleep'] = 'SleepAway';
    elseif ($u->AuMustChangePwd) $ok['sleep'] = 'SleepPassword';
    elseif (aut_legal_configured() && (string) ($u->AuCguVer ?? '') !== aut_legal_version()) $ok['sleep'] = 'SleepTerms';
    return $ok;
}

/* ---- Limits and record of the calls ---- */

/** Counts a request, whatever it asks. '' when it may go on, 'minute' or 'day' when the connection asked too much. */
function mcp_hit($g)
{
    $id = intval($g->MgId);
    $min = intdiv(time(), 60);
    safe_w_sql("UPDATE AuthMcpGrants SET MgDayCalls = IF(MgDay = UTC_DATE(), MgDayCalls + 1, 1), MgDay = UTC_DATE(),
        MgMinCalls = IF(MgMinute = $min, MgMinCalls + 1, 1), MgMinute = $min, MgLastUse = UTC_TIMESTAMP() WHERE MgId = $id");
    $r = safe_fetch(safe_w_sql("SELECT MgDayCalls, MgMinCalls FROM AuthMcpGrants WHERE MgId = $id"));
    if ($r && intval($r->MgDayCalls) === MCP_PER_DAY + 1) mcp_log('MCP_LIMIT', $g->MgSpace . ':' . $g->MgAccount);
    if (!$r || intval($r->MgMinCalls) > MCP_PER_MINUTE) return 'minute';
    return intval($r->MgDayCalls) > MCP_PER_DAY ? 'day' : '';
}

/**
 * Record of a call: a row before the tool runs, completed after it. The end is written by a connection of
 * its own, opened while the server's usual account is still in use: the tool runs under an account
 * that cannot write, and the core's connections are never given their rights back. The same connection
 * holds the lock that keeps a connection to two calls at a time (released when it closes).
 */
function mcp_call_start($g, $tool, $tour)
{
    global $CFG;
    safe_w_sql("INSERT INTO AuthMcpCalls (MlGrant, MlWhen, MlTool, MlTour) VALUES (" . intval($g->MgId) . ", UTC_TIMESTAMP(), "
        . StrSafe_DB(mb_substr($tool, 0, 40)) . ", " . intval($tour) . ")");
    $id = intval(safe_w_last_id());
    $db = @mysqli_connect($CFG->W_HOST, $CFG->W_USER, $CFG->W_PASS, $CFG->DB_NAME);
    if (!$db) return false;
    $GLOBALS['mcp_call'] = array('db' => $db, 'id' => $id, 'at' => microtime(true));
    foreach (array(1, 2) as $slot) {
        $r = mysqli_query($db, "SELECT GET_LOCK('aut_mcp_" . intval($g->MgId) . "_$slot', 0) AS ok");
        if ($r && ($x = mysqli_fetch_object($r)) && intval($x->ok) === 1) return true;
    }
    mcp_call_end('limit', 0);
    return false;
}

function mcp_call_end($result, $rows)
{
    $c = $GLOBALS['mcp_call'] ?? null;
    if (!$c) return;
    unset($GLOBALS['mcp_call']);
    mysqli_query($c['db'], "UPDATE AuthMcpCalls SET MlRows = " . intval($rows) . ", MlMs = " . intval((microtime(true) - $c['at']) * 1000)
        . ", MlResult = '" . preg_replace('/[^a-z]/', '', $result) . "' WHERE MlId = " . $c['id']);
    mysqli_close($c['db']);
}
