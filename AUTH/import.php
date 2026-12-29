<?php
/**
 * import.php — the one page to import a competition, whatever its file:
 *  - .ianseo, the export of ianseo, with or without the module's data (import-lib.php);
 *  - the files other modules know how to read: a module that has an import-panel.php brings its own
 *    block here (IMPORT_FFTA: results of the federation, Result'Arc backups).
 * Each file is read and checked first, shown as it will become, and written only once agreed to.
 *
 * It takes the place of Tournament/TournamentImport.php (aut_import_guard, menu.php) and of the
 * former booking/admin/transfer-import.php.
 *
 * Convention for a module (none requires another): Modules/Custom/<MODULE>/import-panel.php
 * returns a function giving null (this user may not) or
 *   ['kinds' => ['txt', 'zip'],     files it reads: txt = text, zip = archive
 *    'intro' => [text, …],          what it reads, one line each
 *    'head'  => [tag, …],           its stylesheet and scripts
 *    'html'  => its block,
 *    'feed'  => name of the global function that receives an array of File].
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/adm-lib.php';
require_once __DIR__ . '/import-lib.php';

if (!aut_ic_may()) {
    CD_redirect($CFG->ROOT_DIR . 'noAccess.php');
    die();
}

$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
$url = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/';
$asset = function ($file) use ($url) { return $url . 'assets/' . $file . '?v=' . intval(@filemtime(__DIR__ . '/assets/' . $file)); };

$panels = array();
foreach (glob(dirname(__DIR__) . '/*/import-panel.php') ?: array() as $f) {
    if (aut_module_off(basename(dirname($f)))) continue;
    $make = include $f;
    $p = is_callable($make) ? $make() : null;
    if (is_array($p) && !empty($p['kinds']) && !empty($p['feed'])) $panels[] = $p + array('intro' => array(), 'head' => array(), 'html' => '');
}
$kinds = array();
foreach ($panels as $p) $kinds = array_merge($kinds, (array) $p['kinds']);

$texts = array();
foreach (array('IcReading', 'IcImporting', 'IcImport', 'IcImported', 'IcOpen', 'IcRemove', 'IcFailed', 'IcNetError', 'IcTooBig', 'IcNoReader', 'IcColCode', 'IcNew', 'IcReplace',
    'IcReplaceOk', 'IcArchers', 'IcScored', 'IcPhotos', 'IcAuthHas', 'IcAuthNone', 'IcAuthTake', 'IcAuthKept', 'IcAuthNow', 'IcConvert', 'IcCleaned', 'IcSame',
    'IcSwitch', 'IcSwitched') as $k) $texts[$k] = aut_t($k);
$conf = array('api' => $url . 'import-api.php', 'view' => $url . 'switch-view.php', 'csrf' => aut_csrf_token(), 'max' => aut_ic_upload_limit(), 't' => $texts,
    'panels' => array_map(function ($p) { return array('kinds' => array_values((array) $p['kinds']), 'feed' => $p['feed']); }, $panels));

$PAGE_TITLE = aut_t('IcTitle');
$JS_SCRIPT = aut_adm_assets(array('<link rel="stylesheet" href="' . $asset('import.css') . '">'), false);
foreach ($panels as $p) $JS_SCRIPT = array_merge($JS_SCRIPT, (array) $p['head']);
$JS_SCRIPT[] = '<script>var AUT_IC = ' . json_encode($conf, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>';
$JS_SCRIPT[] = '<script src="' . $asset('import.js') . '" defer></script>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

$flash = aut_flash_get();
$out = '<div id="aut-ic"><table class="Tabella"><tr><th class="Title">' . $e(aut_t('IcTitle')) . '</th></tr><tr><td>'
    . '<p>' . $e(aut_t('IcIntro')) . '</p><ul><li>' . $e(aut_t('IcIntroIanseo')) . '</li>';
foreach ($panels as $p) foreach ((array) $p['intro'] as $line) $out .= '<li>' . $e($line) . '</li>';
$out .= '</ul>'
    . (aut_sfa_create_only() && !aut_sfa_is_admin() ? '<p class="ic-msg ic-mid">' . $e(aut_t('SfaImport')) . '</p>' : '')
    // The guard's reason is HTML already (aut_code_reason).
    . ($flash !== '' ? '<p class="ic-msg ic-bad">' . $flash . '</p>' : '')
    . '<label id="ic-drop"><b>' . $e(aut_t('IcDrop')) . '</b><br><input type="file" id="ic-files" multiple accept="'
    . $e(implode(',', array_merge(array('.ianseo'), array_map(function ($k) { return '.' . $k; }, array_unique($kinds))))) . '"></label>'
    . '<p id="ic-state" class="ic-msg" role="status" hidden></p><div id="ic-errors"></div>'
    . '<p class="ic-sub">' . $e(aut_t('IcSafe')) . '</p></td></tr></table><div id="ic-list"></div>';
foreach ($panels as $p) $out .= '<div class="ic-panel">' . $p['html'] . '</div>';
echo $out . '</div>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
