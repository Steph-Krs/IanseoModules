<?php
/**
 * import-api.php — endpoint of the import page (import.php) for the .ianseo files. The page keeps
 * the file and sends it again at each step: the server keeps nothing.
 *
 *   what=read     file, code (optional)          what the file holds, what would happen to its code,
 *                                               the view of the account that may replace it
 *   what=import   file, code, auth, replace      import it
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/import-lib.php';

$fail = function ($key, $a = null) { JsonOut(array('error' => 1, 'msg' => html_entity_decode(strip_tags(aut_t($key, $a)), ENT_QUOTES, 'UTF-8'))); };

// A form of another site cannot set this header, nor know the token.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest' || !aut_csrf_check()) $fail('LoginSessionExpired');
if (!aut_ic_may()) $fail('XferErrRefused');

$tmp = $_FILES['file']['tmp_name'] ?? '';
if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) $fail('XferErrFile');
$read = aut_ic_read($tmp);
if (!$read['ok']) $fail($read['err'], $read['a']);

$facts = aut_ic_facts($read);
$code = trim((string) ($_POST['code'] ?? ''));
if ($code === '') $code = $facts['code'];
$state = aut_ic_code($code);
$plain = function ($s) { return html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8'); };

if (($_POST['what'] ?? '') === 'read') {
    JsonOut(array('error' => 0, 'msg' => '', 'facts' => $facts, 'code' => $code, 'state' => $state['state'], 'why' => $plain($state['why']),
        'now' => $state['now'], 'view' => $state['view'] ?? null, 'cleaned' => $read['cleaned']));
}

if (($_POST['what'] ?? '') === 'import') {
    if ($state['state'] === 'no') $fail('ImportRefused', $state['why']);
    // Something appeared on the server since the page was shown: said again, never replaced unseen.
    if ($state['state'] === 'replace' && empty($_POST['replace'])) JsonOut(array('error' => 2, 'msg' => aut_t('IcNowThere')));

    // An SQL error of the core prints its own page and ends the request: the answer stays JSON, and
    // says whether the former version is back. Registered first, it runs after aut_ic_safety().
    ob_start();
    $GLOBALS['AUT_IC_OPEN'] = true;
    register_shutdown_function(function () {
        if (empty($GLOBALS['AUT_IC_OPEN'])) return;
        // Last of the list: the way back registered during the import has run by then.
        register_shutdown_function(function () {
            while (ob_get_level()) ob_end_clean();
            if (!headers_sent()) http_response_code(200);
            JsonOut(array('error' => 1, 'msg' => aut_t(!empty($GLOBALS['AUT_IC_BACK']) ? 'IcFailedBack' : 'IcFailed')));
        });
    });
    $r = aut_ic_run($read, $code, !empty($_POST['auth']));
    $GLOBALS['AUT_IC_OPEN'] = false;
    while (ob_get_level()) ob_end_clean();
    if (!$r['ok']) $fail($r['err'], $r['a']);

    $notes = array();
    if ($r['auth'] !== null) {
        if (empty($r['auth']['ok'])) $notes[] = aut_t('XferPartial', aut_t($r['auth']['msg']));
        else {
            $notes[] = aut_t('XferDoneAuth', array_sum($r['auth']['rows']));
            if ($r['auth']['archers_new']) $notes[] = aut_t('XferArchersNew', $r['auth']['archers_new']);
            if ($r['auth']['dropped']) $notes[] = aut_t('XferDropped', array_sum($r['auth']['dropped']));
            if ($r['auth']['missing']) $notes[] = aut_t('XferMissing', implode(', ', $r['auth']['missing']));
        }
    } elseif (!empty($r['kept']['ok'])) {
        $notes[] = aut_t('IcKept', intval($r['kept']['relinked']));
        $odd = intval($r['kept']['category']) + intval($r['kept']['reinjected']) + intval($r['kept']['reinject_fail']) + intval($r['kept']['imported']);
        if ($odd) $notes[] = aut_t('IcKeptOdd', $odd);
    }
    JsonOut(array('error' => 0, 'msg' => '', 'notes' => array_map($plain, $notes),
        'open' => $CFG->ROOT_DIR . 'Common/TourOn.php?ToId=' . $r['id'] . '&BackTo=' . $CFG->ROOT_DIR . 'Main.php'));
}
$fail('XferErrRefused');
