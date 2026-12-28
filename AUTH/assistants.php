<?php
/**
 * assistants.php — the assistants an organiser lets read the figures of their structure's competitions:
 * prepare a connection, see the ones in use, cut them. A connection keeps the structure chosen in the
 * top bar when it was prepared. The panel is shared with the archers (mcp/lib/page.php).
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/adm-lib.php');
require_once(__DIR__ . '/mcp/lib/page.php');

// The bootstrap has checked the session; the server console has no account.
if (empty($_SESSION['AUTH_User'])) { CD_redirect($CFG->ROOT_DIR . 'noAccess.php'); die(); }
$ok = $err = '';
$me = mcp_signed('org');

if ($me && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!aut_csrf_check()) {
        $err = aut_t('LoginSessionExpired');
    } elseif (($_POST['mcp_act'] ?? '') === 'again') {
        $_SESSION['AUT_NEXT'] = array('page' => 'assistants.php', 'at' => time());
        CD_redirect($CFG->ROOT_DIR . 'Modules/Custom/AUTH/login.php?p=org');
        die();
    } else {
        list($ok, $err) = mcp_panel_post('org', $me, $_POST);
    }
}

$PAGE_TITLE = aut_t('MenuAssistants');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
echo aut_adm_open_plain('assistants.php') . '<table class="Tabella"><tr><th class="Title">' . $e(mcp_t('PgTitle')) . '</th></tr><tr><td style="padding:10px 14px">'
    . ($me ? mcp_panel('org', $me, aut_csrf_field(), $ok, $err) : $e(mcp_t('WhyObserve'))) . '</td></tr></table>' . aut_adm_close();
include('Common/Templates/tail.php');
