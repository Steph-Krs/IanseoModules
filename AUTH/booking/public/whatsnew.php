<?php
/**
 * booking/public/whatsnew.php — every "what's new" item for the archers (news-lib.php of AUTH),
 * those already opened, understood or hidden from the home box included.
 *
 * ?go=<id>  records the click ("discovered") and follows the item's link;
 * POST      "Understood" / hide the box (from the home page), CSRF checked.
 * During an administrator's observation nothing is recorded (the target is not the one clicking).
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__, 2) . '/news-lib.php';

$archer = bk_require_archer();
aut_news_schema();
$who = !empty($archer->BK_IMP) ? '' : 'A' . intval($archer->BaId);

if (isset($_GET['go'])) aut_news_follow(intval($_GET['go']), $who, bk_public_url('whatsnew.php'));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bk_csrf_check()) bk_redirect('index.php');
    aut_news_handle_post($who, bk_public_url());
}

bk_head(aut_t('NewsPageTitle'));
echo '<h1>' . bk_e(aut_t('NewsPageTitle')) . '</h1>'
    . '<p class="bk-hint">' . bk_e(aut_t('NewsPageIntroArcher')) . '</p>'
    . aut_news_page_html(aut_news_list('archer'), array(
        't'    => 'aut_t',
        'go'   => function ($id) { return bk_public_url('whatsnew.php?go=' . $id); },
        'date' => function ($d) { return bk_date_fr($d); },
    ));
bk_foot();
