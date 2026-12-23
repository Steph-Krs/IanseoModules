<?php
/**
 * Common start of every page and endpoint of the module.
 *
 * The caller defines HTDOCS (and TXI_JSON for the endpoint), then includes this
 * file: access check, translations, table, libraries.
 */
if (!defined('HTDOCS')) die('HTDOCS undefined');

require_once(HTDOCS . '/config.php');

// Creating competitions and reading every licence: the administrator's right. With an account
// module, AclRoot is granted to any organiser outside a competition, hence AUTH_ROOT.
$_txi_ok = hasFullACL(AclRoot, '', AclReadWrite) && (empty($_SESSION['AUTH_User']) || !empty($_SESSION['AUTH_ROOT']));
if (!$_txi_ok) {
    if (defined('TXI_JSON')) JsonOut(['error' => 1, 'msg' => 'Access denied']);
    header('Location: ' . $CFG->ROOT_DIR . 'noAccess.php');
    exit;
}
unset($_txi_ok);

require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/wa.php';
require_once __DIR__ . '/licences.php';
require_once __DIR__ . '/build.php';
require_once __DIR__ . '/export.php';

txi_schema();

$TXI_ROOT = $CFG->ROOT_DIR . 'Modules/Custom/TXT_INTER/';

/**
 * Version of the module, appended to asset URLs so that a browser never keeps
 * the files of a previous version.
 *
 * @return string
 */
function txi_version() {
    static $v = null;
    if ($v === null) {
        $j = json_decode((string)@file_get_contents(dirname(__DIR__) . '/version.json'), true);
        $v = (is_array($j) && !empty($j['version'])) ? (string)$j['version'] : '0';
    }
    return $v;
}

/**
 * Head entries of a page of the module: style, texts of the script, script.
 *
 * @param array $texts Language keys the script needs.
 * @return array For $JS_SCRIPT.
 */
function txi_head($texts = []) {
    global $TXI_ROOT;
    $t = [];
    foreach ($texts as $k) $t[$k] = txi_text($k);
    return ['<link rel="stylesheet" href="' . $TXI_ROOT . 'assets/style.css?v=' . txi_version() . '">',
        '<script>var TXI = ' . json_encode(['url' => $TXI_ROOT, 't' => $t], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>',
        '<script src="' . $TXI_ROOT . 'assets/app.js?v=' . txi_version() . '" defer></script>'];
}

/**
 * Dates of a competition, day first.
 *
 * @param string $from Y-m-d.
 * @param string $to Y-m-d.
 * @return string
 */
function txi_dates($from, $to) {
    $f = date('d/m/Y', strtotime($from));
    return $to === '' || $to === $from ? $f : $f . ' – ' . date('d/m/Y', strtotime($to));
}

/**
 * The three steps, the current one highlighted.
 *
 * @param int $n 1 to 3.
 * @return string HTML.
 */
function txi_steps($n) {
    $out = '<div class="txi-steps">';
    for ($i = 1; $i <= 3; $i++) $out .= '<span class="' . ($i === $n ? 'on' : ($i < $n ? 'done' : '')) . '">' . $i . '. ' . txi_t('Step' . $i) . '</span>';
    return $out . '</div>';
}
