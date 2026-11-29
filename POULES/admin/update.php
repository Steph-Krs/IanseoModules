<?php
/**
 * Update / uninstall page of the commentator view. The whole behaviour is shared
 * by every module in _shared/update-ui.php.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/_shared/update-ui.php';
require_once dirname(__DIR__) . '/lib/lang.php';

// AclRoot alone is not enough with an account module: upd_admin_guard() also
// requires the server administrator view (AUTH_ROOT).
upd_admin_guard();

upd_render_common_page(dirname(__DIR__), [
    'h1'    => pl_text('UpdateTitle'),
    'title' => pl_text('UpdateTitle'),
    'back'  => ['url' => $CFG->ROOT_DIR . 'Modules/Custom/POULES/index.php', 'label' => pl_text('BackToView')],
]);
