<?php
/**
 * What the browser gets: the stylesheet, the settings of assets/app.js and the table it fills.
 *
 * Shared by the page of the module (index.php) and by its block in the import page of the AUTH
 * module (import-panel.php), which brings its own drop zone.
 */

/** Tags of the page's head. */
function ifa_page_head() {
    global $CFG;
    $url = $CFG->ROOT_DIR . 'Modules/Custom/IMPORT_FFTA/';
    $asset = function ($file) use ($url) {
        // With its date: a browser never keeps a former one.
        return $url . 'assets/' . $file . '?v=' . intval(@filemtime(dirname(__DIR__) . '/assets/' . $file));
    };
    $texts = [];
    foreach (['Reading', 'Checking', 'Creating', 'Create', 'Done', 'Open', 'Failed', 'NetError', 'Archers', 'Extra', 'Sessions', 'Matches', 'Calendar', 'Choose', 'Twin', 'TwinSame', 'SameEvent', 'Duplicate',
        'TooBig', 'Remove', 'Searching', 'SearchDone', 'SearchLogin', 'SearchError', 'Summary'] as $k) $texts[$k] = ifa_text($k);
    $conf = ['api' => $url . 'api.php', 'max' => ifa_upload_limit(), 'search' => ifa_can_search() ? $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/' : '', 't' => $texts];
    return ['<link rel="stylesheet" href="' . $asset('style.css') . '">',
        '<script>var IFA = ' . json_encode($conf, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>',
        '<script src="' . $asset('app.js') . '" defer></script>'];
}

/** Progress, errors, and the competitions found (hidden until there is one). */
function ifa_page_state() {
    return '<p id="ifa-state" class="ifa-msg" role="status" hidden></p><div id="ifa-errors"></div>';
}

function ifa_page_found() {
    // Licence file: the names of a backup come from it.
    $known = safe_fetch(safe_r_sql("SELECT LueCode FROM LookUpEntries WHERE LueIocCode = 'FRA' LIMIT 1"));
    return '<div id="ifa-found" hidden>' . ($known ? '' : '<p class="ifa-msg ifa-mid">' . ifa_t('NoLicences') . '</p>')
        . '<table class="Tabella"><thead><tr><th class="Title" colspan="6">' . ifa_t('Found') . '</th></tr><tr>'
        . '<th><input type="checkbox" id="ifa-all" checked title="' . ifa_t('CheckAll') . '" aria-label="' . ifa_t('CheckAll') . '"></th><th>' . ifa_t('ColDate') . '</th><th>' . ifa_t('ColName') . '</th><th>'
        . ifa_t('ColCode') . '</th><th>' . ifa_t('ColContent') . '</th><th></th></tr></thead></table>'
        . '<div class="ifa-go">' . (ifa_can_search() ? '<button type="button" id="ifa-search" hidden>' . ifa_t('Search') . '</button> ' : '')
        . '<button type="button" id="ifa-create" disabled>' . ifa_t('Create', 0) . '</button></div>'
        . '<p class="ifa-sub">' . ifa_t('Limits') . '</p></div>';
}
