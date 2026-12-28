<?php
/**
 * What this module keeps that may concern people, for the privacy page of the server's account
 * module (AUTH, legal-lib.php): any module may have such a file, none needs another.
 *
 * Returns the sections to show, in the visitor's language: [[title, text]…], plain text, none when
 * nothing is kept. Included from a public page: it defines nothing but the module's own functions
 * and reads two rows of the core's Parameters.
 */

// Opened by its own address: nothing to show.
if (!function_exists('safe_r_sql')) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/lib/lang.php';
require_once __DIR__ . '/lib/collect.php';
require_once __DIR__ . '/lib/capture.php';

// In a function: this file's variables are not its reader's.
return (function () {
    // Turned off, cells already kept are still there. The administrator's own tools (series capture,
    // recorded trials) keep whole scorecards for some days.
    $said = ocr_collect_on() || ocr_collect_folders() ? [ocr_text('PrivacyText', OCR_COLLECT_MONTHS)] : [];
    if (ocr_dev_shown()) $said[] = ocr_text('PrivacyCapture', OCR_CAPTURE_DAYS);
    return $said ? [[ocr_text('PrivacyTitle'), implode("\n", $said)]] : [];
})();
