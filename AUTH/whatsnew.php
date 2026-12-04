<?php
/**
 * AUTH module — every "what's new" item for the organisers (news-lib.php), those opened,
 * understood or hidden from the box of the ianseo home page included.
 *
 * ?go=<id>  records the click ("discovered") and follows the item's link;
 * POST      "Understood" / hide the box (from the home page), CSRF checked.
 * During an observation from another account nothing is recorded.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/adm-lib.php');
require_once(__DIR__ . '/news-lib.php');

// Signed-in organisers, or the server console. Never a volunteer.
if ((empty($_SESSION['AUTH_User']) && !aut_is_localhost())
    || strpos((string) ($_SESSION['AUTH_User'] ?? ''), 'vol:') === 0) {
    CD_redirect($CFG->ROOT_DIR . 'noAccess.php');
    die();
}
aut_ensure_schema();
aut_news_schema();
$u = (aut_imp_get() || empty($_SESSION['AUTH_User'])) ? null : aut_get_user($_SESSION['AUTH_User']);
$who = $u ? 'U' . intval($u->AuId) : '';

if (isset($_GET['go'])) aut_news_follow(intval($_GET['go']), $who, $CFG->ROOT_DIR . 'Modules/Custom/AUTH/whatsnew.php');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!aut_csrf_check()) { CD_redirect($CFG->ROOT_DIR); die(); }
    aut_news_handle_post($who, $CFG->ROOT_DIR);
}

$PAGE_TITLE = aut_t('NewsPageTitle');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
echo aut_adm_open_plain('whatsnew.php')
    . '<table class="Tabella"><tr><th class="Title">' . htmlspecialchars(aut_t('NewsPageTitle')) . '</th></tr>'
    . '<tr><td>' . htmlspecialchars(aut_t('NewsPageIntroOrg')) . "</td></tr></table>\n"
    . aut_news_page_html(aut_news_list('org'), array(
        't'    => 'aut_t',
        'go'   => function ($id) use ($CFG) { return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/whatsnew.php?go=' . $id; },
        'date' => function ($d) { return (string) $d; },
    ));
include('Common/Templates/tail.php');
