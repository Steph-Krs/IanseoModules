<?php
/**
 * The page of the module: files on one side, the competitions found in them on the other, checked
 * by the user before anything is created. assets/app.js does the work, api.php reads the files.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

$url = $CFG->ROOT_DIR . 'Modules/Custom/IMPORT_FFTA/';
$asset = function ($file) use ($url) {
    // With its date: a browser never keeps a former one.
    return $url . 'assets/' . $file . '?v=' . intval(@filemtime(__DIR__ . '/assets/' . $file));
};
$texts = [];
foreach (['Reading', 'Checking', 'Creating', 'Create', 'Done', 'Open', 'Failed', 'NetError', 'Archers', 'Extra', 'Sessions', 'Matches', 'Calendar', 'Choose', 'Twin', 'TwinSame', 'SameEvent', 'Duplicate', 'TooBig',
    'Remove', 'Searching', 'SearchDone', 'SearchLogin', 'SearchError', 'Summary'] as $k) $texts[$k] = ifa_text($k);
$conf = ['api' => $url . 'api.php', 'max' => ifa_upload_limit(), 'search' => ifa_can_search() ? $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/' : '', 't' => $texts];

$PAGE_TITLE = ifa_text('PageTitle');
$JS_SCRIPT = ['<link rel="stylesheet" href="' . $asset('style.css') . '">',
    '<script>var IFA = ' . json_encode($conf, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>',
    '<script src="' . $asset('app.js') . '" defer></script>'];
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

$out = '<div id="ifa"><table class="Tabella"><tr><th class="Title">' . ifa_t('PageTitle') . '</th></tr>'
    . '<tr><td><p>' . ifa_t('Intro') . '</p>'
    . '<ul><li>' . ifa_t('IntroTxt') . '</li><li>' . ifa_t('IntroZip') . '</li></ul>'
    . '<label id="ifa-drop"><b>' . ifa_t('Drop') . '</b><br><input type="file" id="ifa-files" multiple accept=".txt,.zip"></label>'
    . '<p id="ifa-state" class="ifa-msg" role="status" hidden></p><div id="ifa-errors"></div></td></tr></table>';

// Licence file: the names of a backup come from it.
if (!safe_fetch(safe_r_sql("SELECT LueCode FROM LookUpEntries WHERE LueIocCode = 'FRA' LIMIT 1"))) $out .= '<p class="ifa-msg ifa-mid">' . ifa_t('NoLicences') . '</p>';

$out .= '<div id="ifa-found" hidden><table class="Tabella"><thead><tr><th class="Title" colspan="6">' . ifa_t('Found') . '</th></tr><tr>'
    . '<th><input type="checkbox" id="ifa-all" checked title="' . ifa_t('CheckAll') . '" aria-label="' . ifa_t('CheckAll') . '"></th><th>' . ifa_t('ColDate') . '</th><th>' . ifa_t('ColName') . '</th><th>' . ifa_t('ColCode') . '</th><th>'
    . ifa_t('ColContent') . '</th><th></th></tr></thead></table>'
    . '<div class="ifa-go">' . ($conf['search'] !== '' ? '<button type="button" id="ifa-search" hidden>' . ifa_t('Search') . '</button> ' : '')
    . '<button type="button" id="ifa-create" disabled>' . ifa_t('Create', 0) . '</button></div>'
    . '<p class="ifa-sub">' . ifa_t('Limits') . '</p></div></div>';
echo $out;
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
