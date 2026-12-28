<?php
/**
 * mcp/authorize.php — the agreement: an assistant asks, in the person's browser, to read their data.
 *
 * Order of the checks (an error before the third one is SHOWN, never sent back: the return address is not
 * trusted yet):
 *  1. the service is on, https, the one host name;
 *  2. the assistant and its return address are in the closed list, to the character;
 *  3. the request is complete (code, PKCE S256, state) and names the address of a connection;
 *  4. that connection was prepared on the site in the last quarter of an hour, by the account signed in
 *     here. A link made from somebody else's assistant carries another address: no button is shown.
 *
 * $SKIP_AUTH: the page serves the archers and the organisers, each by their own session. Never the server
 * administrator, whose account no assistant reads.
 */
// The fields of this page and nothing else reach the core, which has parameters of its own (language,
// debug, competition to open).
$_GET = array_intersect_key($_GET, array_flip(array('client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'resource', 'state', 'scope', 'r')));
$_POST = array_intersect_key($_POST, array_flip(array('r', 'yes', 'no', 'promise', 'aut_csrf')));
$_REQUEST = $_POST + $_GET;
$_SERVER['QUERY_STRING'] = '';
$SKIP_AUTH = 1;
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__) . '/lib.php';
require_once dirname(__DIR__) . '/theme-lib.php';
require_once dirname(__DIR__) . '/booking/lib/ui.php';
require_once dirname(__DIR__) . '/booking/lib/archer.php';
require_once __DIR__ . '/lib/page.php';

header("Content-Security-Policy: frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

/** The page: a title and its content, then stops. */
function mcp_show($title, $html, $status = 200)
{
    http_response_code($status);
    echo '<!DOCTYPE html><html lang="' . mcp_e(aut_lang_code()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . mcp_e($title) . '</title>' . mcp_css() . '<style>body { margin:0; font-family:Verdana,Arial,sans-serif; background:var(--bk-page, #eef2f6); color:var(--bk-text, #20263d); }'
        . '.mcp-card { max-width:520px; margin:32px auto; padding:20px 24px; background:var(--bk-card, #fff); border:1px solid var(--bk-line, #c9d4df); border-radius:10px; }'
        . '.mcp-card h1 { font-size:20px; margin:0 0 10px; color:var(--bk-title, #01367c); } .mcp-two { display:flex; gap:12px; margin-top:16px; } .mcp-two button { flex:1 1 0; }'
        . '.mcp-card label { display:flex; gap:9px; align-items:flex-start; margin:12px 0; }</style>' . aut_theme_css() . aut_theme_head()
        . '</head><body><div class="mcp mcp-card"><h1>' . mcp_e($title) . '</h1>' . $html . '</div></body></html>';
    exit;
}

/** Back to the assistant, whose return address was checked, with an answer. */
function mcp_back(array $req, array $answer)
{
    $sep = strpos($req['redirect_uri'], '?') === false ? '?' : '&';
    header('Location: ' . $req['redirect_uri'] . $sep . http_build_query($answer + array('state' => $req['state'], 'iss' => mcp_base())), true, 303);
    exit;
}

if (!mcp_right_place()) mcp_show(mcp_t('AzClosedT'), '<p>' . mcp_e(mcp_t('AzClosed')) . '</p>', 404);

/* ---- The request: from the assistant, or kept while the person signed in ---- */
$n = (string) ($_REQUEST['r'] ?? '');
if ($n !== '') {
    $req = $_SESSION['MCP_REQ'][$n] ?? null;
    if (!is_array($req) || time() - intval($req['at']) > 1800) mcp_show(mcp_t('AzExpiredT'), '<p>' . mcp_e(mcp_t('AzExpired')) . '</p>', 400);
} else {
    $req = array('at' => time());
    foreach (array('client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'resource', 'state') as $k) {
        $req[$k] = is_string($_GET[$k] ?? null) ? mb_substr($_GET[$k], 0, 1000) : '';
    }
    $req['client'] = mcp_client_key($req['client_id'], $req['redirect_uri']);
    if ($req['client'] === '') {
        // Which one it was, for the administrator's page: one value kept, nothing else of the request, and
        // written once an hour at most (anybody can ask).
        $u = parse_url($req['redirect_uri']);
        $last = mb_substr(preg_replace('~[^\x21-\x7E]~', '', ($u['host'] ?? '?') . ($u['path'] ?? '')), 0, 120);
        $kept = json_decode((string) GetParameter('AutMcpUnknown', false, ''), true);
        if (!is_array($kept) || $kept['who'] !== $last && time() - intval($kept['at']) > 3600) SetParameter('AutMcpUnknown', json_encode(array('at' => time(), 'who' => $last), JSON_UNESCAPED_SLASHES));
        mcp_show(mcp_t('AzUnknownT'), '<p>' . mcp_e(mcp_t('AzUnknown')) . '</p>', 400);
    }
    // bytes: an opaque ASCII value of the assistant
    if ($req['state'] === '' || strlen($req['state']) > 512) mcp_show(mcp_t('AzUnknownT'), '<p>' . mcp_e(mcp_t('AzUnknown')) . '</p>', 400);
    if ($req['response_type'] !== 'code') mcp_back($req, array('error' => 'unsupported_response_type'));
    if ($req['code_challenge_method'] !== 'S256' || !preg_match('/^[A-Za-z0-9_-]{43}$/D', $req['code_challenge'])) mcp_back($req, array('error' => 'invalid_request'));
    $base = mcp_resource('');
    // bytes: an ASCII address
    $req['address'] = strpos($req['resource'], $base) === 0 ? substr($req['resource'], strlen($base)) : '';
    if (!mcp_address_ok($req['address'])) mcp_back($req, array('error' => 'invalid_target'));
    $n = bin2hex(random_bytes(8));
    $_SESSION['MCP_REQ'] = array_slice((array) ($_SESSION['MCP_REQ'] ?? array()), -4, null, true) + array($n => $req);
}
$who = mcp_clients()[$req['client']]['name'];
$unprepared = '<p>' . mcp_e(mcp_t('AzNotPrepared', $who)) . '</p><p>' . mcp_e(mcp_t('AzHowTo')) . '</p>';

/* ---- The connection it names, and the person in front of the screen ---- */
$g = mcp_grant_at($req['address']);
if (!$g || !$g->MgLive || $g->MgState !== 'wait' || !in_array($g->MgSpace, array('arch', 'org'), true)) mcp_show(mcp_t('AzNotPreparedT'), $unprepared, 403);
$space = (string) $g->MgSpace;
// The core empties the session when a competition is opened: the archer's one is put back.
if ($space === 'arch' && empty($_SESSION['BK_Token']) && !empty($_SESSION['AUTH_Pwd'])) aut_space_restore_for_archer();
$me = mcp_signed($space);
if (!$me) {
    if (!empty($_SESSION['AUTH_IMPERSONATE'])) mcp_show(mcp_t('AzNotPreparedT'), $unprepared, 403);
    $next = array('page' => 'mcp/authorize.php?r=' . $n, 'at' => time());
    if ($space === 'arch') $_SESSION['BK_NEXT'] = $next; else $_SESSION['AUT_NEXT'] = $next;
    CD_redirect($CFG->ROOT_DIR . 'Modules/Custom/AUTH/login.php?p=' . ($space === 'arch' ? 'comp' : 'org'));
    die();
}
if ($me['id'] !== intval($g->MgAccount)) mcp_show(mcp_t('AzNotPreparedT'), $unprepared, 403);
// Prepared for one structure, and now looking at another: what is shown must be what will be read.
if ($space === 'org' && ($me['role'] !== (string) $g->MgRole || strcasecmp($me['scope'], (string) $g->MgScope) !== 0)) {
    mcp_show(mcp_t('AzNotPreparedT'), '<p>' . mcp_e(mcp_t('AzOtherView', aut_owner_label($g->MgRole, $g->MgScope))) . '</p>', 403);
}

$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!aut_csrf_check()) {
        $err = mcp_t('AzExpired');
    } elseif (!isset($_POST['yes'])) {
        unset($_SESSION['MCP_REQ'][$n]);
        mcp_revoke($g->MgId, $space, $me['id']);
        mcp_log('MCP_DENY', $space . ':' . $me['id']);
        mcp_back($req, array('error' => 'access_denied'));
    } elseif ($space === 'org' && empty($_POST['promise'])) {
        $err = mcp_t('AzPromiseNeeded');
    } else {
        $code = mcp_grant_open($g, $req['client'], $req['code_challenge'], $req['redirect_uri']);
        unset($_SESSION['MCP_REQ'][$n]);
        if ($code === '') mcp_show(mcp_t('AzNotPreparedT'), $unprepared, 403);
        mcp_log('MCP_GRANT', $space . ':' . $me['id'] . ' ' . $req['client']);
        mcp_back($req, array('code' => $code));
    }
}

/* ---- The question ---- */
$h = $err !== '' ? '<div class="mcp-note mcp-err">' . mcp_e($err) . '</div>' : '';
$h .= '<p>' . mcp_e(mcp_t('AzAccount', $me['name'] . ($space === 'org' ? ' — ' . $me['view'] : ''))) . '</p><p>' . mcp_e(mcp_t('AzReads')) . '</p><ul>';
foreach (mcp_reads($space, $me['view']) as $r) $h .= '<li>' . mcp_e($r) . '</li>';
$h .= '</ul><p>' . mcp_e(mcp_t('AzNever')) . '</p><p>' . mcp_e(mcp_t('PgCompanies')) . '</p>'
    . '<p>' . mcp_e(mcp_t('AzBack', array('host' => parse_url($req['redirect_uri'], PHP_URL_HOST), 'days' => MCP_GRANT_D))) . '</p>'
    . '<form method="post" action="authorize.php">' . aut_csrf_field() . '<input type="hidden" name="r" value="' . mcp_e($n) . '">'
    . ($space === 'org' ? '<label><input type="checkbox" name="promise" value="1"><span>' . mcp_e(mcp_t('AzPromise')) . '</span></label>' : '')
    . '<div class="mcp-two"><button type="submit" name="no" value="1" class="mcp-soft">' . mcp_e(mcp_t('AzNo')) . '</button>'
    . '<button type="submit" name="yes" value="1">' . mcp_e(mcp_t('AzYes')) . '</button></div></form>';
mcp_show(mcp_t('AzTitle', $who), $h);
