<?php
/**
 * mcp/lib/conf.php — settings of the assistants' service, and the checks made before ianseo is loaded.
 *
 * An assistant the user chose reads some data of the server through the Model Context Protocol (MCP).
 * Everything here runs WITHOUT ianseo nor the database: a request without a well-formed token costs the
 * server next to nothing and touches none of its data.
 *
 * Settings: mcp.local.json, next to config.local.json (never versioned, refused by Apache), written by
 * admin/assistants.php only. No file, or an unreadable one: the service is off.
 *   {"on": true, "host": "example.org", "root": "/", "archers": true, "organisers": false,
 *    "results": false, "org_mfa": true}
 */

if (!defined('MCP_CONF')) define('MCP_CONF', dirname(__DIR__, 2) . '/mcp.local.json');

const MCP_BODY_MAX   = 32768;    // bytes of a request
const MCP_ACCESS_S   = 3600;     // life of an access token
const MCP_CODE_S     = 60;       // life of an authorisation code
const MCP_PREPARE_S  = 900;      // time to join an assistant once the connection is prepared
const MCP_FRESH_S    = 900;      // age of the sign-in allowed to prepare a connection
const MCP_GRANT_D    = 180;      // life of a connection
const MCP_KEY_D      = 365;      // life of the key of the phone widget
const MCP_SLEEP_ORG  = 30;       // days without signing in before a connection sleeps
const MCP_SLEEP_ARCH = 90;
const MCP_MAX_GRANTS = 3;        // connections of an account
const MCP_PER_MINUTE = 30;
const MCP_PER_DAY    = 500;
const MCP_LOG_D      = 90;       // days the calls are kept
const MCP_ROWS       = 50;       // rows of an answer

/** Settings with their defaults; anything unreadable counts as switched off. */
function mcp_conf($fresh = false)
{
    static $conf = null;
    if ($conf !== null && !$fresh) return $conf;
    $j = is_file(MCP_CONF) ? json_decode((string) @file_get_contents(MCP_CONF), true) : null;
    $j = is_array($j) ? $j : array();
    $host = (string) ($j['host'] ?? '');
    $root = (string) ($j['root'] ?? '/');
    $conf = array(
        'on'         => !empty($j['on']) && mcp_host_ok($host),
        'host'       => mcp_host_ok($host) ? $host : '',
        'root'       => preg_match('~^/([A-Za-z0-9._-]+/)*$~D', $root) ? $root : '/',
        'archers'    => !empty($j['archers']),
        'organisers' => !empty($j['organisers']),
        'results'    => !empty($j['results']),
        'org_mfa'    => !isset($j['org_mfa']) || !empty($j['org_mfa']),
    );
    return $conf;
}

/** Host name alone, lower case, no port: assistants only call port 443. */
function mcp_host_ok($host)
{
    return (bool) preg_match('/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z][a-z0-9-]*$/D', (string) $host);
}

/** Is the service open: '' (at all, enough for the administrator's widget), to 'arch' or to 'org'? */
function mcp_on($space = '')
{
    $c = mcp_conf();
    if (!$c['on']) return false;
    if ($space === 'arch') return $c['archers'];
    if ($space === 'org') return $c['organisers'];
    return true;
}

function mcp_base()                { return 'https://' . mcp_conf()['host']; }
function mcp_resource($address)    { return mcp_base() . '/mcp/' . $address; }
function mcp_page($file)           { return mcp_base() . mcp_conf()['root'] . 'Modules/Custom/AUTH/mcp/' . $file; }
function mcp_address_ok($c)        { return is_string($c) && preg_match('/^[A-Za-z0-9_-]{22}$/D', $c); }
function mcp_token_ok($t, $kind)   { return is_string($t) && preg_match('/^iam_' . $kind . '_[A-Za-z0-9_-]{43}$/D', $t); }
function mcp_b64($bytes)           { return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '='); }

/** Assistants accepted by the server: key => name, ids, hosts, redirects (clients.json). */
function mcp_clients()
{
    static $list = null;
    if ($list === null) {
        $j = json_decode((string) @file_get_contents(dirname(__DIR__) . '/clients.json'), true);
        $list = is_array($j) ? $j : array();
    }
    return $list;
}

/**
 * Key of the accepted assistant asking with this identifier AND this return address, or ''. The return
 * address is compared as it stands: it is where the code goes. The identifier is one of the list, the
 * one register.php gave, or the https address of a document kept by the assistant's own site.
 */
function mcp_client_key($clientId, $redirect)
{
    foreach (mcp_clients() as $key => $c) {
        if (!in_array((string) $redirect, $c['redirects'], true)) continue;
        if ($clientId === 'iam-' . $key || in_array($clientId, $c['ids'], true)) return (string) $key;
        $u = parse_url((string) $clientId);
        if (is_array($u) && ($u['scheme'] ?? '') === 'https' && !isset($u['port']) && !isset($u['user']) && ($u['path'] ?? '/') !== '/'
            && in_array($u['host'] ?? '', $c['hosts'], true)) return (string) $key;
    }
    return '';
}

/** The request came over https to the one name the service answers to. */
function mcp_right_place()
{
    // bytes: ASCII server variables
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return $https !== '' && $https !== 'off' && mcp_conf()['on'] && ($host === mcp_conf()['host'] || $host === mcp_conf()['host'] . ':443');
}

/**
 * Sends an answer and stops. $body: array (JSON), string or null (nothing). Not the core's JsonOut(): the shape
 * of these answers belongs to the protocols, and it would open them to any site (Access-Control-Allow-Origin).
 */
function mcp_send($status, $body = null, array $headers = array())
{
    $GLOBALS['mcp_answered'] = true;
    while (ob_get_level() > 0) ob_end_clean();
    header_remove();
    http_response_code($status);
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    foreach ($headers as $h) header($h);
    if (is_array($body)) {
        header('Content-Type: application/json');
        $body = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    echo (string) $body;
    exit;
}

/** 401 of the entry point: the same answer whether the address exists or not. */
function mcp_send_401($address, $sent = false)
{
    mcp_send(401, null, array('WWW-Authenticate: Bearer resource_metadata="' . mcp_base()
        . '/.well-known/oauth-protected-resource/mcp/' . $address . '", scope="read"' . ($sent ? ', error="invalid_token"' : '')));
}

/** Bearer token of the request: PHP under Apache leaves it out of $_SERVER. */
function mcp_bearer()
{
    $h = function_exists('getallheaders') ? array_change_key_case((array) getallheaders(), CASE_LOWER) : array();
    $a = (string) ($h['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    return preg_match('/^Bearer +(\S+)$/iD', $a, $m) ? $m[1] : '';
}

/**
 * Prepares the loading of ianseo's config.php by a page of this folder that serves a machine: nothing of
 * the request reaches the core (its language, debug and competition parameters), no cookie is read nor
 * sent, and what the core may print on an error is held back. config.php itself must be included by the
 * page: its variables are global.
 */
function mcp_before_ianseo($script)
{
    $_GET = $_POST = $_COOKIE = $_REQUEST = $_FILES = array();
    $_SERVER['QUERY_STRING'] = '';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = mcp_conf()['root'] . 'Modules/Custom/AUTH/mcp/' . $script;
    ini_set('session.use_cookies', '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    set_time_limit(15);
    ob_start();
    register_shutdown_function(function () {
        if (session_status() === PHP_SESSION_ACTIVE) { $_SESSION = array(); session_destroy(); }
        if (!empty($GLOBALS['mcp_answered'])) return;
        // The core stops the page on a database error, and prints the query: only a number goes out.
        $ref = bin2hex(random_bytes(4));
        $said = trim(strip_tags((string) ob_get_contents()));
        $e = error_get_last();
        error_log('AUTH mcp ' . $ref . ' ' . mb_substr(preg_replace('/\s+/', ' ', $said . ' ' . ($e ? $e['message'] . ' ' . $e['file'] . ':' . $e['line'] : '')), 0, 600));
        if (function_exists('mcp_call_end')) mcp_call_end('error', 0);
        mcp_send(500, isset($GLOBALS['mcp_rpc_id'])
            ? array('jsonrpc' => '2.0', 'id' => $GLOBALS['mcp_rpc_id'], 'error' => array('code' => -32603, 'message' => 'Internal error ' . $ref))
            : array('error' => 'server_error', 'error_description' => 'Internal error ' . $ref));
    });
}
