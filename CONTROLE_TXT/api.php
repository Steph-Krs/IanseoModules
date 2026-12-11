<?php
/**
 * JSON access to the check, for other modules (GUIDE) and scripts.
 *
 *   GET ?lev=S|SP|N    checks the file of the open competition (default: the
 *                      first file this competition has);
 *   GET ?what=codes    every problem the check can report, with its texts.
 *
 * Answer: error (0 = success), msg, then the payload. Read only.
 */
define('HTDOCS', dirname(__DIR__, 3));
define('CTX_JSON', true);
require_once __DIR__ . '/lib/boot.php';

if (($_GET['what'] ?? '') === 'codes') {
    JsonOut(['error' => 0, 'msg' => '', 'version' => ctx_version(), 'codes' => ctx_catalogue_texts()]);
}

if (!ctx_is_french()) {
    JsonOut(['error' => 1, 'msg' => ctx_text('NotFrench')]);
}

$levels = ctx_levels($CTX_TOUR);
$lev = ctx_requested_level($levels);
$rep = ctx_report_texts(ctx_run($CTX_TOUR, $lev));

JsonOut(['error' => 0, 'msg' => '', 'version' => ctx_version(),
    'levels' => array_keys(array_filter($levels))] + $rep);
