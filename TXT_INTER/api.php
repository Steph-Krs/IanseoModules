<?php
/**
 * JSON endpoint of the module.
 *
 *   what=french  ids=1,2,3  number of French archers of each competition
 *   what=load    comp=ID    (POST) download a competition; fresh=1 reads the dates of birth again
 *   what=details comp=ID    (POST) download the details of the next archers
 */
define('HTDOCS', dirname(__DIR__, 3));
define('TXI_JSON', true);
require_once __DIR__ . '/lib/boot.php';

// World Archery's answer may take a while: never hold the session, which would block the other tabs.
session_write_close();

$what = (string)($_REQUEST['what'] ?? '');
$comp = intval($_REQUEST['comp'] ?? 0);
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

if ($what === 'french') {
    $ids = $ends = [];
    foreach (array_slice(explode(',', (string)($_GET['ids'] ?? '')), 0, 16) as $pair) {
        $p = explode(':', $pair);
        $id = intval($p[0]);
        if (!$id) continue;
        $ids[] = $id;
        if (preg_match('/^\d{4}-\d\d-\d\d$/', (string)($p[1] ?? ''))) $ends[$id] = $p[1];
    }
    JsonOut(['error' => 0, 'msg' => '', 'french' => (object)txi_wa_french($ids, $ends)]);
}
if ($what === 'load' && $post && $comp) {
    $err = txi_wa_load($comp, !empty($_POST['fresh']));
    if ($err !== '') JsonOut(['error' => 1, 'msg' => txi_text($err)]);
    $d = txi_store_get('comp' . $comp);
    JsonOut(['error' => 0, 'msg' => '', 'left' => count(txi_wa_missing($d)), 'total' => txi_wa_total($d), 'name' => $d['comp']['name']]);
}
if ($what === 'details' && $post && $comp) {
    $r = txi_wa_details($comp);
    if (isset($r['error'])) JsonOut(['error' => 1, 'msg' => txi_text($r['error'])]);
    JsonOut(['error' => 0, 'msg' => ''] + $r);
}
JsonOut(['error' => 1, 'msg' => 'Bad request']);
