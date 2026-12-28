<?php
/**
 * mcp/meta.php — the two public documents by which an assistant learns how to ask for the agreement:
 *   /.well-known/oauth-protected-resource/mcp/<address>   (?doc=resource&c=<address>)
 *   /.well-known/oauth-authorization-server               (?doc=server)
 * Fixed answers: no database, nothing about the address asked for, whether it exists or not.
 */
require_once __DIR__ . '/lib/conf.php';

$mcp_doc = (string) ($_GET['doc'] ?? '');
$mcp_address = (string) ($_GET['c'] ?? '');
if (!mcp_right_place()) mcp_send(404);
if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', array('GET', 'HEAD'), true)) mcp_send(405, null, array('Allow: GET'));
if ($mcp_doc === 'resource' && mcp_address_ok($mcp_address)) {
    mcp_send(200, array('resource' => mcp_resource($mcp_address), 'authorization_servers' => array(mcp_base()), 'scopes_supported' => array('read'),
        'bearer_methods_supported' => array('header'), 'resource_name' => mcp_conf()['host']));
}
if ($mcp_doc === 'server') {
    mcp_send(200, array('issuer' => mcp_base(), 'authorization_endpoint' => mcp_page('authorize.php'), 'token_endpoint' => mcp_page('token.php'),
        'registration_endpoint' => mcp_page('register.php'), 'response_types_supported' => array('code'), 'response_modes_supported' => array('query'),
        'grant_types_supported' => array('authorization_code', 'refresh_token'), 'code_challenge_methods_supported' => array('S256'),
        'token_endpoint_auth_methods_supported' => array('none'), 'scopes_supported' => array('read', 'offline_access'),
        'client_id_metadata_document_supported' => true, 'authorization_response_iss_parameter_supported' => true));
}
mcp_send(404);
