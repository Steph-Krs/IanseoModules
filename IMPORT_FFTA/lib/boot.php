<?php
/**
 * Common start of the page and of the endpoint of the module.
 *
 * The caller defines HTDOCS (and IFA_JSON for the endpoint), then includes this file: access check,
 * translations, libraries. The module has no table: the files stay in the browser, which sends them
 * again at each step.
 */
if (!defined('HTDOCS')) die('HTDOCS undefined');

require_once(HTDOCS . '/config.php');
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/rights.php';

if (!ifa_may_create()) {
    if (defined('IFA_JSON')) JsonOut(['error' => 1, 'msg' => ifa_text('ErrRight')]);
    header('Location: ' . $CFG->ROOT_DIR . 'noAccess.php');
    exit;
}

require_once __DIR__ . '/model.php';
require_once __DIR__ . '/txt.php';
require_once __DIR__ . '/zip.php';
require_once __DIR__ . '/resultarc.php';
require_once __DIR__ . '/bracket.php';
require_once __DIR__ . '/review.php';
