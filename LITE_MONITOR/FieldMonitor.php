<?php
/**
 * Field monitor of ISK Pro / Live (Api/ISK-NG/FieldMonitor.php), for ISK Lite:
 * for a phone or a screen on the field. Choose the session and the
 * end; a target disappears once every result of the end is in.
 *
 * As the core's page, no menu: only the core's style sheets, the controller and
 * the blocks, built by assets/monitor.js from the JSON of action.php.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

$ver = rawurlencode(lmo_version());
$cfg = [
    'mode'   => 'field',
    'action' => $LMO_ROOT . 'action.php',
    'locale' => lmo_lang_code(),
    'L'      => lmo_lang_all(),
    'core'   => lmo_core_texts(),
];
$title = get_text('FieldMonitor', 'Api');

$html = '<!DOCTYPE html>' . "\n"
    . '<html lang="' . lmo_esc(lmo_lang_code()) . '">' . "\n"
    . '<head>' . "\n"
    . '<meta charset="utf-8">' . "\n"
    . '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
    . '<title>' . $title . '</title>' . "\n"
    . '<link href="' . $CFG->ROOT_DIR . 'Common/Styles/colors.css" rel="stylesheet" type="text/css">' . "\n"
    . '<link href="' . $CFG->ROOT_DIR . 'Common/Styles/Blue_screen.css" rel="stylesheet" type="text/css">' . "\n"
    . '<link href="' . $CFG->ROOT_DIR . 'Common/css/font-awesome.css" rel="stylesheet" type="text/css">' . "\n"
    . '<link href="' . $CFG->ROOT_DIR . 'Api/ISK-NG/isk.css" rel="stylesheet" type="text/css">' . "\n"
    . '<link href="' . $LMO_ROOT . 'assets/monitor.css?v=' . $ver . '" rel="stylesheet" type="text/css">' . "\n"
    . '<script>window.LMO = ' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>' . "\n"
    . '<script src="' . $LMO_ROOT . 'assets/monitor.js?v=' . $ver . '"></script>' . "\n"
    . '</head>' . "\n"
    . '<body>' . "\n"
    . '<div id="lmo" class="lmo-field-page">'
    . '<table class="Tabella mb-3"><tr><th class="Title">' . $title . '</th></tr></table>'
    . '<table class="Tabella">'
    . '<thead><tr><th colspan="5">' . get_text('Controller', 'Api') . '</th></tr><tr>'
    . '<th class="w-20">' . get_text('API-Group', 'Api') . '</th>'
    . '<th class="w-30">' . get_text('Session') . '</th>'
    . '<th class="w-15">' . get_text('Distance', 'Tournament') . '</th>'
    . '<th class="w-25">' . get_text('Volee', 'HTT') . '</th>'
    . '<th class="w-10">' . get_text('ScoringCount', 'Api') . '</th>'
    . '</tr></thead><tbody id="lmo-groups"></tbody></table>'
    . '<div id="lmo-containers"></div>'
    . '<div id="lmo-updated" class="lmo-hint"></div>'
    . '</div>' . "\n"
    . '</body>' . "\n" . '</html>' . "\n";

echo $html;
