<?php
/**
 * Cells to check: the readings the page could not make sure of, a few dozen at a time,
 * each with the value read already typed in. The person checking corrects those that
 * are wrong and validates the whole lot with Enter; what they typed is what the reading
 * networks learn from next.
 *
 * For the administrator, with or without a competition open: the cells are those of every
 * competition. The cells left by the cards written (lib/collect.php) are turned on or off,
 * downloaded and removed here.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/collect.php';

ocr_require_admin();

$done = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $what = ocr_token_ok() ? (string)($_POST['collect'] ?? '') : '';
    if ($what === 'on' || $what === 'off') {
        ocr_collect_set($what === 'on');
        $done = ocr_t($what === 'on' ? 'CollectMsgOn' : 'CollectMsgOff');
    } elseif ($what === 'clear') {
        $n = 0;
        foreach (ocr_collect_folders() as $dir) $n += ocr_collect_remove($dir);
        $done = ocr_t('CollectMsgCleared', $n);
    } else {
        $done = ocr_t('ErrRequest');
    }
}
ocr_collect_purge();
$on = ocr_collect_on();
$kept = ocr_collect_count();

$PAGE_TITLE = ocr_text('VerifyTitle');
$JS_SCRIPT  = [
    '<link rel="stylesheet" href="' . ocr_esc(ocr_asset('assets/ocr.css')) . '">',
    ocr_js_strings(),
    '<script src="' . ocr_esc(ocr_asset('assets/js/verify.js')) . '"></script>',
];
include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';

$html  = '<div id="ocr" class="ocr-page" data-api="' . ocr_esc(ocr_url() . 'api/labels.php') . '"'
    . ' data-csrf="' . ocr_esc(ocr_token()) . '">';
$html .= '<h1>' . ocr_t('VerifyTitle') . '</h1>';
$html .= '<p class="ocr-lead">' . ocr_t('VerifyLead') . '</p>';
$html .= '<p class="ocr-hint">' . ocr_t('VerifyKeys') . '</p>';
$html .= '<form id="ocr-verify" class="ocr-card" autocomplete="off">';
$html .= '<div class="ocr-verify-head"><div class="ocr-counter" id="ocr-verify-count" role="status" aria-live="polite"></div>';
$html .= '<label class="ocr-verify-order">' . ocr_t('VerifyOrder') . ' <select id="ocr-verify-order">'
    . '<option value="doubt">' . ocr_t('VerifyOrderDoubt') . '</option>'
    . '<option value="sure">' . ocr_t('VerifyOrderSure') . '</option>'
    . '</select></label></div>';
$html .= '<div id="ocr-verify-cells" class="ocr-verify-cells"></div>';
$html .= '<div class="ocr-buttons"><button type="submit" class="ocr-btn ocr-btn-primary" id="ocr-verify-ok">'
    . ocr_t('VerifySave') . '</button></div>';
$html .= '</form>';

// The cells left by the cards written: their switch, their archive.
$button = function ($what, $key, $confirm = '') {
    return '<form method="post" class="ocr-inline"' . ($confirm !== '' ? ' onsubmit="return confirm(this.getAttribute(\'data-confirm\'))" data-confirm="' . ocr_t($confirm) . '"' : '') . '>'
        . '<input type="hidden" name="csrf" value="' . ocr_esc(ocr_token()) . '"><input type="hidden" name="collect" value="' . $what . '">'
        . '<button type="submit" class="ocr-btn">' . ocr_t($key) . '</button></form>';
};
$html .= '<section class="ocr-card" id="ocr-collect"><h2>' . ocr_t('CollectHeading') . '</h2>';
if ($done !== '') $html .= '<p class="ocr-msg ocr-msg-info">' . $done . '</p>';
$html .= '<p>' . ocr_t($on ? 'CollectStateOn' : 'CollectStateOff') . ' ' . ocr_t('CollectCount', $kept) . '</p>';
$html .= '<p class="ocr-hint">' . ocr_t('CollectHint', OCR_COLLECT_MONTHS) . '</p>';
$html .= '<div class="ocr-buttons">' . $button($on ? 'off' : 'on', $on ? 'CollectTurnOff' : 'CollectTurnOn');
if ($kept['cells'] || ocr_tally_months()) {
    $html .= '<a class="ocr-btn" href="' . ocr_esc(ocr_url() . 'api/collect.php?action=zip') . '">' . ocr_t('CollectZip') . '</a>';
}
// The cells alone: the counts stay, to tell one month from another.
if ($kept['cells']) $html .= $button('clear', 'CollectClear', 'CollectClearConfirm');
$html .= '</div>' . ocr_tally_table() . '</section></div>';
echo $html;

include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
