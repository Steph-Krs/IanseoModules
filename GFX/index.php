<?php
/**
 * Control page: what the operator uses during the finals.
 *
 * Two monitors side by side — preview and on air — and below them every picture the module can
 * show, grouped by subject. Clicking a picture prepares it in the preview; SEND puts the
 * preview on air. "Send directly" skips the preview for the operators who prefer it.
 *
 * The operator says which outputs are used (television, venue screens, full screen display):
 * the page then offers what those outputs show, and a button per output to drive it. Each
 * output keeps working from its link either way.
 *
 * The page needs nothing installed on the computer. Its markup is a skeleton; assets/regie.js
 * builds the controls from the competition's data (api/control.php).
 */

require_once __DIR__ . '/lib/boot.php';
gfx_require_operator();

$t = (int)($_SESSION['TourId'] ?? 0);
$setup = $t > 0 ? gfx_setup($t) : null;

$JS_SCRIPT = [
    '<link rel="stylesheet" href="' . gfx_esc(gfx_asset('assets/regie.css')) . '">',
    gfx_js_strings(),
    '<script>window.GFX_CTL = ' . json_encode([
        'api'   => gfx_url() . 'api/control.php',
        'out'   => gfx_url() . 'out.php',
        'token' => gfx_token(),
        'key'   => $setup ? $setup['key'] : '',
        'code'  => (string)($_SESSION['TourCode'] ?? ''),
        'mod'   => gfx_url(),
    ], JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>',
    '<script src="' . gfx_esc(gfx_asset('assets/regie.js')) . '" defer></script>',
];
$PAGE_TITLE = gfx_text('ControlTitle');

include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';

$html = '<div id="gfx-app">';
if (!$setup) {
    $html .= '<div class="gfx-empty">' . gfx_t('ErrNoCompetition') . '</div>';
} else {
    $html .= '<div class="gfx-top">'
        . '<h1>' . gfx_t('ControlTitle') . '</h1>'
        . '<div class="gfx-outputs" id="gfx-outputs"></div>'
        . '<label class="gfx-fmt">' . gfx_t('MonitorFormat') . ' <select id="gfx-fmt">'
        . '<option value="16x9">' . gfx_t('Format16x9') . '</option>'
        . '<option value="9x16">' . gfx_t('Format9x16') . '</option>'
        . '<option value="4x5">' . gfx_t('Format4x5') . '</option>'
        . '<option value="1x1">' . gfx_t('Format1x1') . '</option>'
        . '</select></label>'
        . '<label class="gfx-fmt"><input type="checkbox" id="gfx-guides"> ' . gfx_t('CropGuides') . '</label>'
        . '<details class="gfx-used" id="gfx-used"><summary>' . gfx_t('OutputsUsed') . '</summary><div id="gfx-used-body"></div></details>'
        . '<div class="gfx-chips" id="gfx-chips"></div>'
        . '<a class="gfx-link" href="' . gfx_esc(gfx_url() . 'settings.php') . '">' . gfx_t('MenuSettings') . '</a>'
        . '</div>'
        . '<div class="gfx-fixed" id="gfx-fixed"></div>'
        . '<div class="gfx-help">' . gfx_t('ControlHelp') . '</div>'
        . '<div class="gfx-monitors">'
        . '<div class="gfx-mon"><div class="gfx-mon-h gfx-pvw-h">' . gfx_t('Preview') . '</div><div class="gfx-screen"><iframe id="gfx-pvw" title="' . gfx_t('Preview') . '"></iframe></div></div>'
        . '<div class="gfx-mid">'
        . '<button type="button" class="gfx-take" id="gfx-take">' . gfx_t('Take') . '</button>'
        . '<button type="button" class="gfx-btn" id="gfx-swap" title="' . gfx_t('SwapHelp') . '">' . gfx_t('Swap') . '</button>'
        . '<button type="button" class="gfx-btn" id="gfx-clear-pvw">' . gfx_t('ClearPreview') . '</button>'
        . '<button type="button" class="gfx-btn gfx-danger" id="gfx-clear-all">' . gfx_t('ClearAll') . '</button>'
        . '<label class="gfx-direct"><input type="checkbox" id="gfx-direct"> ' . gfx_t('Direct') . '</label>'
        . '<div class="gfx-keys">' . gfx_t('Keys') . '</div>'
        . '</div>'
        . '<div class="gfx-mon"><div class="gfx-mon-h gfx-pgm-h">' . gfx_t('OnAir') . '</div><div class="gfx-screen"><iframe id="gfx-pgm" title="' . gfx_t('OnAir') . '"></iframe></div></div>'
        . '</div>'
        . '<div class="gfx-thumbs" id="gfx-thumbs"></div>'
        . '<div class="gfx-onair" id="gfx-onair"></div>'
        . '<div class="gfx-match" id="gfx-match"></div>'
        . '<div class="gfx-tabs" id="gfx-tabs"></div>'
        . '<div class="gfx-panes" id="gfx-panes"><div class="gfx-loading">' . gfx_t('Loading') . '</div></div>';
}
$html .= '</div>';
echo $html;

include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
