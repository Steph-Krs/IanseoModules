<?php
/**
 * Update / uninstall page of the field monitor. The whole behaviour is shared by
 * every module in _shared/update-ui.php.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
// Without the shared update library, this page cannot work: the module catalog when it is
// installed (it keeps modules up to date), otherwise the module's home page.
if (!is_file(dirname(__DIR__, 2) . '/_shared/update-ui.php')) {
    $_lmo_to = is_file(dirname(__DIR__, 2) . '/STORE/index.php') ? 'Modules/Custom/STORE/index.php#installed'
        : (is_file(dirname(__DIR__) . '/index.php') ? 'Modules/Custom/' . basename(dirname(__DIR__)) . '/' : '');
    header('Location: ' . $CFG->ROOT_DIR . $_lmo_to);
    exit;
}
require_once dirname(__DIR__, 2) . '/_shared/update-ui.php';
require_once dirname(__DIR__) . '/lib/lang.php';

// AclRoot alone is not enough with an account module: upd_admin_guard() also
// requires the server administrator view (AUTH_ROOT).
upd_admin_guard();

upd_render_common_page(dirname(__DIR__), [
    'h1'    => lmo_text('UpdateTitle'),
    'title' => lmo_text('UpdateTitle'),
    'back'  => ['url' => $CFG->ROOT_DIR . 'Modules/Custom/LITE_MONITOR/Results.php', 'label' => lmo_text('BackToDesk')],
]);
