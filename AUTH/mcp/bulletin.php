<?php
/**
 * mcp/bulletin.php — the health bulletin for a widget on the administrator's phone (JSON).
 *
 *   GET bulletin.php with "Authorization: Bearer <key>", or bulletin.php?k=<key> for the widgets that
 *   only take an address. Optional &lang=fr.
 *
 * The key (admin/assistants.php) opens these colours and nothing else: neither the assistants' address, nor their
 * tokens, nor a page of the site. That is why it may travel in an address, which no token of an assistant
 * ever does. A key that is wrong, cut or over gets one and the same answer.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once __DIR__ . '/lib/conf.php';
$mcp_key = mcp_bearer() ?: (string) ($_GET['k'] ?? '');
$mcp_lang = preg_match('/^[a-z]{2}$/D', (string) ($_GET['lang'] ?? '')) ? (string) $_GET['lang'] : '';
if (!mcp_right_place()) mcp_send(404);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') mcp_send(405, null, array('Allow: GET'));
if (!mcp_token_ok($mcp_key, 'h')) mcp_send(401, null, array('WWW-Authenticate: Bearer'));

mcp_before_ianseo('bulletin.php');
$SKIP_AUTH = 1;
require_once HTDOCS . '/config.php';
require_once __DIR__ . '/lib/grants.php';
require_once __DIR__ . '/lib/out.php';
require_once __DIR__ . '/lib/people.php';
require_once __DIR__ . '/lib/bulletin.php';

if (!mcp_schema_ready()) mcp_send(503, null, array('Retry-After: 60'));
$mcp_row = mcp_token_row($mcp_key, 'h');
if (!$mcp_row || !$mcp_row->MkLive || !$mcp_row->MgLive || mcp_who($mcp_row)['end']) mcp_send(401, null, array('WWW-Authenticate: Bearer'));
if (mcp_hit($mcp_row) !== '') mcp_send(429, null, array('Retry-After: 60'));
$_COOKIE['UseLanguage'] = mb_strtoupper($mcp_lang ?: $mcp_row->MgLang);
mcp_read_only();
mcp_send(200, mcp_bulletin());
