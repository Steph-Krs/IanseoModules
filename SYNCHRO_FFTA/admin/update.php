<?php
// admin/update.php — update and uninstall of SYNCHRO_FFTA. The whole logic is shared in
// _shared/update-ui.php.
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/_shared/update-ui.php';
require_once dirname(__DIR__) . '/lib/lang.php';

// AclRoot alone is not enough with an accounts module: upd_admin_guard() also requires the server
// administrator view (AUTH_ROOT).
upd_admin_guard();

upd_render_common_page(dirname(__DIR__), [
    'h1'    => sfa_text('UpdH1'),
    'title' => sfa_text('UpdTitle'),
]);
