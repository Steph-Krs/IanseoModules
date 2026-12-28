<?php
/**
 * mcp/index.php — where the assistants call: POST https://<host>/mcp/<address of the connection>
 * (serveur/apache/ianseo-ssl.conf turns that address into ?c=). See lib/rpc.php for the protocol.
 *
 * Nothing of ianseo is loaded, and nothing of the request read, before a well-formed token came to the
 * right place. The core's configuration is included here and not in a function: its variables are global.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once __DIR__ . '/lib/conf.php';

$mcp_address = (string) ($_GET['c'] ?? '');
if (!mcp_right_place() || !mcp_address_ok($mcp_address)) mcp_send(404);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mcp_send(405, null, array('Allow: POST'));
if (($_SERVER['HTTP_ORIGIN'] ?? mcp_base()) !== mcp_base()) mcp_send(403);
$mcp_token = mcp_bearer();
if (!mcp_token_ok($mcp_token, 'a')) mcp_send_401($mcp_address, $mcp_token !== '');
if (!preg_match('~^application/json\s*(;|$)~i', (string) ($_SERVER['CONTENT_TYPE'] ?? ''))) mcp_send(415);
$mcp_raw = (string) file_get_contents('php://input', false, null, 0, MCP_BODY_MAX + 1);
// bytes: size of the body as it came
if (strlen($mcp_raw) > MCP_BODY_MAX) mcp_send(413);

mcp_before_ianseo('index.php');
$SKIP_AUTH = 1;
require_once HTDOCS . '/config.php';
require_once __DIR__ . '/lib/grants.php';
require_once __DIR__ . '/lib/rpc.php';

if (!mcp_schema_ready()) mcp_send(503, null, array('Retry-After: 60'));
$mcp_grant = mcp_token_row($mcp_token, 'a');
if (!$mcp_grant || !$mcp_grant->MkLive || !$mcp_grant->MgLive || $mcp_grant->MgAddress !== $mcp_address) mcp_send_401($mcp_address, true);
$_COOKIE['UseLanguage'] = mb_strtoupper($mcp_grant->MgLang);   // texts of the answers
mcp_rpc($mcp_grant, $mcp_raw);
