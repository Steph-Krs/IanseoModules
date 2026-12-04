<?php
/**
 * booking/public/link-org.php — links this archer account to the organiser account signed in in
 * the same browser (AUTH space-lib.php), declines the offer for this visit, or removes the link.
 * POST only, CSRF checked; linking needs both sessions valid and the same person.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__, 2) . '/space-lib.php';

$archer = bk_require_archer();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !bk_csrf_check()) bk_redirect('index.php');

$act = (string) ($_POST['act'] ?? '');
if ($act === 'link') {
    $s = aut_space_link_offer($archer);
    if ($s) {
        aut_space_link($s->AuId, $archer->BaId);
        bk_log('ARCHER_LINK', $archer->BaLicence);
        if (function_exists('aut_log')) aut_log('ARCHER_LINK', mb_substr($s->AuUsername . ' ' . $archer->BaLicence, 0, 64));
        bk_redirect('index.php?linked=1');
    }
} elseif ($act === 'no') {
    $_SESSION['AUT_LINK_NO'] = 1;
} elseif ($act === 'unlink') {
    aut_space_unlink_archer($archer->BaId);
    bk_log('ARCHER_UNLINK', $archer->BaLicence);
    bk_redirect('security.php?unlinked=1');
}
bk_redirect('index.php');
