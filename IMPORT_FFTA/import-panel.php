<?php
/**
 * Block of this module in the import page of the AUTH module, when there is one: same script and same
 * table as index.php, the files being dropped on the page itself.
 *
 * Returns a function: null when the user may not create a competition, otherwise what the module
 * reads (kinds, intro), its tags (head), its block (html) and the function that receives the files
 * (feed). Opened on its own, this file does nothing.
 */
return function () {
    require_once __DIR__ . '/lib/lang.php';
    require_once __DIR__ . '/lib/rights.php';
    if (!ifa_may_create()) return null;
    require_once __DIR__ . '/lib/review.php';
    require_once __DIR__ . '/lib/page.php';
    return [
        'kinds' => ['txt', 'zip'],
        'intro' => [ifa_text('IntroTxt'), ifa_text('IntroZip')],
        'head' => ifa_page_head(),
        'html' => '<div id="ifa">' . ifa_page_state() . ifa_page_found() . '</div>',
        'feed' => 'IFA_PAGE.add',
    ];
};
