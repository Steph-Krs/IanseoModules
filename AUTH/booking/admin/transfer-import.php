<?php
/**
 * admin/transfer-import.php — former import of a competition with its registration data. Every
 * import now goes through one page (AUTH/import.php): the bookmarks and links kept lead there.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
CD_redirect($CFG->ROOT_DIR . 'Modules/Custom/AUTH/import.php');
die();
