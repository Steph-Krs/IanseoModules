<?php
/**
 * Options of the module, for the server administrator: what the competitions share, and the
 * fixed outputs (lib/shared.php). Everything here applies to every competition of the
 * installation, and everything is off by default.
 *
 * A plain form posted to this page (anti-CSRF token): nothing is written on a GET.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/ui.php';
gfx_require_admin();

$msg = '';
$bad = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gfx_token_ok()) {
        $msg = gfx_text('ErrToken');
        $bad = true;
    } else {
        $conf = gfx_module_conf();
        $before = [$conf['share'], $conf['devices']];
        if (($_POST['a'] ?? '') === 'newkeys') {
            $conf['fixed']['key'] = gfx_new_key();
            $conf['fixed']['deckKey'] = gfx_new_key();
            $msg = gfx_text('NewKeyDone');
        } else {
            foreach (array_keys($conf['share']) as $k) $conf['share'][$k] = empty($_POST['share'][$k]) ? 0 : 1;
            $conf['fixed']['on'] = empty($_POST['fixed']) ? 0 : 1;
            $conf['devices'] = empty($_POST['devices']) ? 0 : 1;
            if ($conf['fixed']['on'] && ($conf['fixed']['key'] === '' || $conf['fixed']['deckKey'] === '')) {
                $conf['fixed']['key'] = gfx_new_key();
                $conf['fixed']['deckKey'] = gfx_new_key();
            }
            $msg = gfx_text('Saved');
        }
        gfx_store_put('store', 'module', $conf);
        // What every competition shows may have changed with what it shares.
        if ($before !== [$conf['share'], $conf['devices']]) gfx_shared_touch();
    }
}

$conf = gfx_module_conf();
$fixed = $conf['fixed'];
$PAGE_TITLE = gfx_text('OptionsTitle');
$JS_SCRIPT = ['<link rel="stylesheet" href="' . gfx_esc(gfx_asset('assets/regie.css')) . '">'];

include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';

$box = function ($name, $label, $on) {
    return '<label class="gfx-tog gfx-own"><input type="checkbox" name="' . gfx_esc($name) . '" value="1"' . ($on ? ' checked' : '') . '> ' . gfx_t($label) . '</label>';
};
$csrf = '<input type="hidden" name="csrf" value="' . gfx_esc(gfx_token()) . '">';

$html = '<div id="gfx-app" class="gfx-settings"><div class="gfx-top"><h1>' . gfx_t('OptionsTitle') . '</h1></div>';
if ($msg !== '') $html .= '<div class="gfx-' . ($bad ? 'warn' : 'shared') . '">' . gfx_esc($msg) . '</div>';
$html .= '<div class="gfx-warn">' . gfx_t('OptWarnShared') . '</div>';

$share = '';
foreach (['people', 'texts', 'files', 'conn', 'look'] as $k) $share .= $box('share[' . $k . ']', 'Share_' . $k, $conf['share'][$k]);
$form = '<form method="post" class="gfx-form">' . $csrf . '<input type="hidden" name="a" value="save">'
    . gfx_block('GrpShare', $share, 'NoteShare')
    . gfx_block('GrpFixed', $box('fixed', 'FixedOn', $fixed['on']), 'NoteFixed')
    . gfx_block('GrpDevices', $box('devices', 'DevicesOn', $conf['devices']), 'NoteDevices')
    . '<button type="submit" class="gfx-btn">' . gfx_t('SaveOptions') . '</button></form>';
$html .= $form;

if ($fixed['on']) {
    $base = gfx_abs_url();
    $rows = '';
    foreach ([['LinkTv', 'out.php?k=' . $fixed['key'] . '&o=tv'], ['LinkVenue', 'out.php?k=' . $fixed['key'] . '&o=venue'],
              ['LinkScreen', 'out.php?k=' . $fixed['key'] . '&o=screen'], ['FixedDeckLink', 'api/deck.php?k=' . $fixed['deckKey'] . '&a=state']] as $l) {
        $rows .= '<tr><th>' . gfx_t($l[0]) . '</th><td><input type="text" readonly size="80" value="' . gfx_esc($base . $l[1]) . '"></td></tr>';
    }
    $now = (int)$fixed['tour'] > 0 ? gfx_tour_label((int)$fixed['tour']) : gfx_text('FixedNone');
    $html .= gfx_block('FixedLinks', '<div class="gfx-fixed-note">' . gfx_t('FixedNow') . ' <b>' . gfx_esc($now) . '</b></div>'
        . '<table class="gfx-links">' . $rows . '</table>'
        . '<form method="post" class="gfx-form">' . $csrf . '<input type="hidden" name="a" value="newkeys">'
        . '<button type="submit" class="gfx-btn gfx-danger">' . gfx_t('NewFixedKeys') . '</button></form>', 'NoteFixedKeys');
}
$html .= '</div>';
echo $html;

include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
