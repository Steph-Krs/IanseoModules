<?php
/**
 * mcp/register.php — registration of an assistant by itself, asked by some of them.
 *
 * Closed: it only recognises an assistant of clients.json by its return addresses, answers the identifier
 * of the list, always the same, and writes nothing. Anybody else is refused.
 */
require_once __DIR__ . '/lib/conf.php';

if (!mcp_right_place()) mcp_send(404);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mcp_send(405, null, array('Allow: POST'));
$mcp_raw = (string) file_get_contents('php://input', false, null, 0, MCP_BODY_MAX + 1);
// bytes: size of the body as it came
$mcp_in = strlen($mcp_raw) > MCP_BODY_MAX ? null : json_decode($mcp_raw, true, 8);
$mcp_back = is_array($mcp_in) && is_array($mcp_in['redirect_uris'] ?? null) ? array_values(array_filter($mcp_in['redirect_uris'], 'is_string')) : array();
foreach ($mcp_back ? mcp_clients() : array() as $mcp_key => $mcp_client) {
    if (count($mcp_back) !== count($mcp_in['redirect_uris']) || array_diff($mcp_back, $mcp_client['redirects'])) continue;
    mcp_send(201, array('client_id' => 'iam-' . $mcp_key, 'client_name' => $mcp_client['name'], 'redirect_uris' => $mcp_back,
        'grant_types' => array('authorization_code', 'refresh_token'), 'response_types' => array('code'), 'token_endpoint_auth_method' => 'none',
        'scope' => 'read offline_access'));
}
// The return address of an assistant to add to the list is worth knowing: its host and path, no parameter.
// Once an hour: anybody can ask.
$mcp_url = parse_url((string) ($mcp_back[0] ?? ''));
$mcp_seen = sys_get_temp_dir() . '/auth-mcp-register-' . md5(__DIR__);
if ((!is_file($mcp_seen) || time() - intval(@filemtime($mcp_seen)) > 3600) && @touch($mcp_seen)) error_log('AUTH mcp register refused: ' . preg_replace('~[^\x21-\x7E]~', '', mb_substr(($mcp_url['host'] ?? '?') . ($mcp_url['path'] ?? ''), 0, 200)));
mcp_send(400, array('error' => 'invalid_redirect_uri', 'error_description' => 'This server only accepts the assistants of its own list.'));
