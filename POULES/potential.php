<?php
/**
 * JSON: potential, club history and earlier meetings of the teams of one pool.
 *
 * Read only. Called once per pool when the commentator view needs it, then kept
 * by the page for a few minutes: none of this changes during the pool.
 *
 * GET key = "<event>-<level>-<group>", as action.php names each pool.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
CheckTourSession(true);
checkFullACL(AclRobin, '', AclReadOnly);
require_once __DIR__ . '/lib/potential.php';

$tourId = intval($_SESSION['TourId']);
$tourCode = (string)($_SESSION['TourCode'] ?? '');
if ($tourCode === '') {
    $r = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId=$tourId"));
    $tourCode = $r ? (string)$r->ToCode : '';
}
// Reading several competitions takes a moment: let the viewer's other pages through.
session_write_close();

if (!preg_match('/^(.+)-(\d+)-(\d+)$/', (string)($_GET['key'] ?? ''), $m)) {
    JsonOut(['error' => 1, 'msg' => 'Bad pool key']);
}

JsonOut(pl_potential($tourId, $tourCode, $m[1], (int)$m[2], (int)$m[3]));
