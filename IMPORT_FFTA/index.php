<?php
/**
 * The page of the module: files on one side, the competitions found in them on the other, checked
 * by the user before anything is created. assets/app.js does the work, api.php reads the files.
 *
 * With the AUTH module, every import has one page, and this one leads to it (import-panel.php).
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/page.php';

if (is_file(dirname(__DIR__) . '/AUTH/import.php') && !in_array('AUTH', $GLOBALS['_custom_off'] ?? [], true)) {
    header('Location: ' . $CFG->ROOT_DIR . 'Modules/Custom/AUTH/import.php');
    exit;
}

$PAGE_TITLE = ifa_text('PageTitle');
$JS_SCRIPT = ifa_page_head();
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
echo '<div id="ifa"><table class="Tabella"><tr><th class="Title">' . ifa_t('PageTitle') . '</th></tr>'
    . '<tr><td><p>' . ifa_t('Intro') . '</p>'
    . '<ul><li>' . ifa_t('IntroTxt') . '</li><li>' . ifa_t('IntroZip') . '</li></ul>'
    . '<label id="ifa-drop"><b>' . ifa_t('Drop') . '</b><br><input type="file" id="ifa-files" multiple accept=".txt,.zip"></label>'
    . ifa_page_state() . '</td></tr></table>' . ifa_page_found() . '</div>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
