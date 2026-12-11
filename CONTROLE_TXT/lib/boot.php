<?php
/**
 * Common start of the page and of the JSON endpoint.
 *
 * The caller defines HTDOCS (and CTX_JSON for the endpoint), then includes this
 * file: competition session, access check, translations, check functions.
 * The module has no table: nothing to create.
 */
if (!defined('HTDOCS')) die('HTDOCS undefined');

require_once(HTDOCS . '/config.php');

CheckTourSession(true);
// The right of the core's FFTA export, which this check runs.
if (defined('CTX_JSON')) {
    if (!hasFullACL(AclCompetition, 'cExport', AclReadOnly)) JsonOut(['error' => 1, 'msg' => 'Access denied']);
} else {
    checkFullACL(AclCompetition, 'cExport', AclReadOnly);
}

require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/checks.php';
require_once __DIR__ . '/render.php';

$CTX_TOUR = intval($_SESSION['TourId']);
$CTX_ROOT = $CFG->ROOT_DIR . 'Modules/Custom/CONTROLE_TXT/';

/**
 * Is the open competition under the French rules? The FFTA export belongs to them.
 *
 * @return bool
 */
function ctx_is_french() {
    return ($_SESSION['TourLocRule'] ?? '') === 'FR';
}

/**
 * The level asked for, or the first one this competition has.
 *
 * @param array $levels From ctx_levels().
 * @return string
 */
function ctx_requested_level(array $levels) {
    $lev = (string)($_GET['lev'] ?? '');
    if (!empty($levels[$lev])) return $lev;
    foreach ($levels as $l => $on) {
        if ($on) return $l;
    }
    return 'S';
}

/**
 * Version of the module, appended to asset URLs so that a browser never keeps
 * the style sheet of a previous version.
 *
 * @return string
 */
function ctx_version() {
    static $v = null;
    if ($v === null) {
        $j = json_decode((string)@file_get_contents(dirname(__DIR__) . '/version.json'), true);
        $v = (is_array($j) && !empty($j['version'])) ? (string)$j['version'] : '0';
    }
    return $v;
}
