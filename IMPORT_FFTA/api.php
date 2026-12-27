<?php
/**
 * JSON endpoint of the module. Every action gets the files themselves (files[]), kept by the page.
 *
 *   what=read     files[]                      competitions found in each file
 *   what=preview  files[], parts, taken        settings proposed for one competition, and warnings
 *   what=import   files[], parts, code, name, to   create it
 *
 * parts is a JSON list of [file, competition of the file]: a competition may come from two TXT
 * (able-bodied and para archers) and a Result'Arc backup.
 */
define('HTDOCS', dirname(__DIR__, 3));
define('IFA_JSON', true);
require_once __DIR__ . '/lib/boot.php';

// A form of another site cannot set this header: nothing is created without the page.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') JsonOut(['error' => 1, 'msg' => 'Bad request']);

$what = (string)($_POST['what'] ?? '');
$files = ifa_uploads();
if (!$files) JsonOut(['error' => 1, 'msg' => ifa_text('ErrUpload')]);

if ($what === 'read') {
    session_write_close();
    $out = [];
    foreach ($files as $f) {
        $list = ifa_read($f);
        if (isset($list['error'])) {
            $out[] = ['error' => ifa_text($list['error'], $list['a'] ?? null)];
            continue;
        }
        $found = [];
        foreach ($list as $c) {
            $found[] = ['kind' => $c['kind'], 'disc' => $c['disc'], 'para' => $c['para'], 'date' => $c['date'], 'org' => $c['organiser'], 'sig' => md5(json_encode([$c['disc'], $c['date'], $c['rows']]))];
        }
        $out[] = ['found' => $found];
    }
    JsonOut(['error' => 0, 'msg' => '', 'files' => $out]);
}

$parts = json_decode((string)($_POST['parts'] ?? ''), true);
$c = ifa_gather($files, is_array($parts) ? array_slice($parts, 0, 3) : []);
if (isset($c['error'])) JsonOut(['error' => 1, 'msg' => ifa_text($c['error'], $c['a'] ?? null)]);

if ($what === 'preview') {
    session_write_close();
    $taken = json_decode((string)($_POST['taken'] ?? ''), true);
    JsonOut(['error' => 0, 'msg' => '', 'review' => ifa_review($c, is_array($taken) ? array_map('strval', array_filter($taken, 'is_scalar')) : [])]);
}

if ($what === 'import') {
    $code = trim((string)($_POST['code'] ?? ''));
    // Neither % nor _: the core compares the codes as SQL patterns, where they stand for any character.
    if (!preg_match('/^[0-9a-z][0-9a-z.-]{0,7}$/i', $code)) JsonOut(['error' => 1, 'msg' => ifa_text('ErrCode')]);
    if (!ifa_code_free($code)) JsonOut(['error' => 1, 'msg' => ifa_text('ErrCodeTaken', $code)]);
    if (!ifa_may_create($code)) JsonOut(['error' => 1, 'msg' => ifa_text('ErrRight')]);
    // The core works through the session: nothing of it is kept, and the other tabs are not held.
    session_write_close();

    $r = ifa_review($c, [], $code);
    $name = trim(ifa_clean((string)($_POST['name'] ?? '')));
    if ($name !== '') $r['name'] = $name;
    $to = (string)($_POST['to'] ?? '');
    if (preg_match('/^\d{4}-\d\d-\d\d$/', $to) && $to >= $r['from'] && $to <= date('Y-m-d', strtotime($r['from'] . ' +30 days'))) $r['to'] = $to;
    $r['code'] = $code;
    $r['source'] = $c['kind'];
    $people = ifa_people(array_merge(array_column($c['rows'], 'lic'), $c['chief'], $c['judges']));
    ifa_complete($c, $people);
    require_once __DIR__ . '/lib/build.php';
    $done = ifa_build($c, $r, $people);
    if (isset($done['error'])) JsonOut(['error' => 1, 'msg' => ifa_text($done['error'], $done['a'] ?? null)]);
    JsonOut(['error' => 0, 'msg' => '', 'code' => $code, 'name' => $r['name'], 'open' => $CFG->ROOT_DIR . 'Common/TourOn.php?ToId=' . $done['tour']]);
}
JsonOut(['error' => 1, 'msg' => 'Bad request']);
