<?php
/**
 * Update screen of the Interactive Guide module: the engine files listed in
 * version.json files[], synced as a set together with the shared _shared/
 * library. The whole behaviour is shared by every module in
 * _shared/update-ui.php.
 *
 * The courses are not handled here any more. They are shipped with the module
 * in content-dist/ and copied into content/ by lib/guide-courses.inc.php, and
 * the administration home (admin/index.php) is where they are checked online,
 * merged or replaced. That keeps them reachable on a server where the module
 * catalogue keeps the module up to date and this page does not exist.
 */

// Walk up to the ianseo root instead of counting directory levels, so the module
// keeps working if it is installed somewhere other than Modules/Custom/.
$_guide_root = __DIR__;
while ($_guide_root !== dirname($_guide_root) && !is_file($_guide_root . '/config.php')) {
    $_guide_root = dirname($_guide_root);
}
define('HTDOCS', $_guide_root);
unset($_guide_root);

require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__) . '/lib/guide-lib.inc.php';

// Without the shared update library this page cannot work: the module catalogue
// when it is installed (it keeps modules up to date), otherwise the module's
// administration, where the courses are updated.
if (!is_file(dirname(__DIR__, 2) . '/_shared/update-ui.php')) {
    $_guide_to = is_file(dirname(__DIR__, 2) . '/STORE/index.php')
        ? guide_url(dirname(__DIR__, 2) . '/STORE') . 'index.php#installed'
        : guide_url(dirname(__DIR__)) . 'admin/';
    header('Location: ' . $_guide_to);
    exit;
}
require_once dirname(__DIR__, 2) . '/_shared/update-ui.php';

guide_check_admin();

upd_render_common_page(dirname(__DIR__), [
    'h1'   => guide_text('UpdTitle'),
    'back' => ['url' => guide_url(dirname(__DIR__)) . 'admin/', 'label' => guide_text('AdmBackAdmin')],
]);
