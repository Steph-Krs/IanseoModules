<?php
/**
 * Start-up shared by the pages of the module: the ianseo configuration, the
 * strings, the levels, and the module's table. Never loaded by menu.php, which
 * must not write anything.
 */

// Modules/ and Modules/Custom/ each hold a config.php that only relays to the
// real one, hence the Common/ folder that tells the ianseo root apart.
$_bgn_root = dirname(__DIR__);
while ($_bgn_root !== dirname($_bgn_root)
       && !(is_file($_bgn_root . '/config.php') && is_dir($_bgn_root . '/Common'))) {
    $_bgn_root = dirname($_bgn_root);
}
define('HTDOCS', $_bgn_root);
unset($_bgn_root);

require_once HTDOCS . '/config.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/levels.php';
require_once __DIR__ . '/schema.php';
bgn_schema();
