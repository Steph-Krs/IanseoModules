<?php
/**
 * JSON: the reference competitions of the open competition.
 *
 * GET           the current settings, the competitions worth offering, and
 *               whether the viewer may change the settings
 * GET q=…       accessible competitions matching a name or code fragment
 * POST save     codes[] and current=0|1; needs the round-robin write right and
 *               the token handed out by the GET
 *
 * The only write of the module: one row of the core's ModulesParameters.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
CheckTourSession(true);
checkFullACL(AclRobin, '', AclReadOnly);
require_once __DIR__ . '/lib/refs.php';

$tourId = intval($_SESSION['TourId']);
$tourCode = (string)($_SESSION['TourCode'] ?? '');
if ($tourCode === '') {
    $r = safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId=$tourId"));
    $tourCode = $r ? (string)$r->ToCode : '';
}
$canEdit = hasFullACL(AclRobin, '', AclReadWrite);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['token'] ?? '');
    if (!$canEdit) JsonOut(['error' => 1, 'msg' => 'Forbidden']);
    if ($token === '' || !hash_equals((string)($_SESSION['_pl_refs_token'] ?? ''), $token)) {
        JsonOut(['error' => 1, 'msg' => 'Bad token']);
    }
    $codes = array_slice(array_map('strval', (array)($_POST['codes'] ?? [])), 0, 100);
    pl_refs_save($tourId, $codes, !empty($_POST['current']));
    JsonOut(['error' => 0]);
}

if (empty($_SESSION['_pl_refs_token'])) $_SESSION['_pl_refs_token'] = bin2hex(random_bytes(16));
$token = $_SESSION['_pl_refs_token'];
session_write_close();

$search = trim((string)($_GET['q'] ?? ''));
if ($search !== '') {
    JsonOut(['error' => 0, 'candidates' => mb_strlen($search) >= 2 ? pl_refs_candidates($tourId, $search) : []]);
}

$refs = pl_refs_effective($tourId, $tourCode);
JsonOut([
    'error'      => 0,
    'selected'   => array_values($refs['tours']),
    'current'    => $refs['current'],
    'saved'      => $refs['saved'],
    'candidates' => pl_refs_candidates($tourId),
    'canEdit'    => $canEdit,
    'token'      => $canEdit ? $token : '',
]);
