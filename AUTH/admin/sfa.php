<?php
/**
 * admin/sfa.php — moved: the option "competitions created only through SYNCHRO_FFTA" is now on the
 * line of that module, in admin/modules.php. Kept because an update never deletes a file.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');

CD_redirect($CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/modules.php');
die();
