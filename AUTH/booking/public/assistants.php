<?php
/**
 * public/assistants.php — the assistants an archer lets read their data: prepare a connection, see
 * the ones in use, cut them. The panel is shared with the organisers (mcp/lib/page.php).
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__, 2) . '/mcp/lib/page.php';

$archer = bk_require_archer();
$ok = $err = '';
$me = mcp_signed('arch');

if ($me && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif (($_POST['mcp_act'] ?? '') === 'again') {
        // Signs this browser out, then back to this page once signed in.
        bk_logout();
        $_SESSION['BK_NEXT'] = array('page' => 'assistants.php', 'at' => time());
        bk_redirect('login.php');
    } else {
        list($ok, $err) = mcp_panel_post('arch', $me, $_POST);
    }
}

bk_head(mcp_t('PgTitle'));
$out = '<div class="bk-block"><h1>' . bk_e(mcp_t('PgTitle')) . '</h1>';
$out .= $me ? mcp_panel('arch', $me, bk_csrf_field(), $ok, $err) : bk_msg('err', mcp_t('WhyObserve'));
echo $out . '</div>';
bk_foot();
