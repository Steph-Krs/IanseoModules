<?php
/**
 * mcp/token.php — exchange of the authorisation code, then renewal of the tokens (OAuth 2.1, public
 * clients, PKCE). Every refusal about a code or a token is the same "invalid_grant".
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once __DIR__ . '/lib/conf.php';

if (!mcp_right_place()) mcp_send(404);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mcp_send(405, null, array('Allow: POST'));
$mcp_in = array();
foreach (array('grant_type', 'code', 'redirect_uri', 'client_id', 'code_verifier', 'refresh_token', 'resource') as $mcp_k) {
    $mcp_in[$mcp_k] = is_string($_POST[$mcp_k] ?? null) ? mb_substr($_POST[$mcp_k], 0, 600) : '';
}
$mcp_type = $mcp_in['grant_type'];
if (!in_array($mcp_type, array('authorization_code', 'refresh_token'), true)) mcp_send(400, array('error' => 'unsupported_grant_type'));
if (!mcp_token_ok($mcp_type === 'refresh_token' ? $mcp_in['refresh_token'] : $mcp_in['code'], $mcp_type === 'refresh_token' ? 'r' : 'c')) mcp_send(400, array('error' => 'invalid_grant'));

mcp_before_ianseo('token.php');
$SKIP_AUTH = 1;
require_once HTDOCS . '/config.php';
require_once __DIR__ . '/lib/grants.php';

if (!mcp_schema_ready()) mcp_send(503, array('error' => 'temporarily_unavailable'), array('Retry-After: 60'));
if ($mcp_type === 'authorization_code') {
    $mcp_client = mcp_client_key($mcp_in['client_id'], $mcp_in['redirect_uri']);
    $mcp_out = $mcp_client === '' ? '' : mcp_exchange_code($mcp_in['code'], $mcp_client, $mcp_in['redirect_uri'], $mcp_in['code_verifier'], $mcp_in['resource']);
} else {
    // The return address is not repeated here: the identifier alone names the assistant.
    $mcp_client = '';
    foreach (mcp_clients() as $mcp_k => $mcp_c) if (mcp_client_key($mcp_in['client_id'], $mcp_c['redirects'][0]) === (string) $mcp_k) $mcp_client = (string) $mcp_k;
    $mcp_out = $mcp_client === '' ? '' : mcp_exchange_refresh($mcp_in['refresh_token'], $mcp_client);
}
if ($mcp_out === 'slow') mcp_send(429, array('error' => 'temporarily_unavailable'), array('Retry-After: 60'));
mcp_send($mcp_out ? 200 : 400, $mcp_out ?: array('error' => 'invalid_grant'));
