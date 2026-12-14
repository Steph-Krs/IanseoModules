<?php
/**
 * Output page: the pictures themselves, for CasparCG (fill and key over SDI), OBS (browser
 * source) or a screen.
 *
 * Three outputs (lib/view.php): o=tv the broadcast graphics, o=venue the graphics of the
 * screens of the venue, both over a camera; o=screen a full screen display, with its own
 * background, for a screen without camera.
 *
 * Opened by its secret link with no ianseo session ($SKIP_AUTH) and none of ianseo's page
 * furniture. The page is loaded ONCE for the whole competition: assets/out.js then asks
 * api/state.php for news about once a second and animates the pictures in and out without
 * ever reloading a page, which would stall the picture.
 *
 * The stage is 1920 × 1080 and scales to the window, so the same link works at any size: in
 * CasparCG's 1080 channel, in an OBS source, in the thumbnails of the control page. The same
 * pictures also come in the shapes of social networks (f=9x16, 1x1, 4x5): the operator plays
 * them once, each output lays them out for its own frame.
 *
 * Parameters: k key, o tv|venue|screen, m pgm|pvw, f 16x9|9x16|1x1|4x5 (television only), preview=1 (control page
 * thumbnails: not counted as a connected output), guides=1 (crop guides over a 16:9 preview),
 * demo=graphic:variant,… (sample data, settings page).
 */

$SKIP_AUTH = true;
require_once __DIR__ . '/lib/boot.php';
session_write_close();

$setup = gfx_setup_by_key((string)($_GET['k'] ?? ''));
$output = gfx_pick((string)($_GET['o'] ?? 'tv'), gfx_outputs());
$mode = gfx_pick((string)($_GET['m'] ?? 'pgm'), ['pgm', 'pvw']);
// The screens of a venue are 16:9; the shapes of social networks are a television matter.
$format = $output === 'tv' ? gfx_pick((string)($_GET['f'] ?? '16x9'), gfx_formats()) : '16x9';
$demo = preg_replace('/[^a-z0-9:,_]/', '', (string)($_GET['demo'] ?? ''));

$config = [
    'state'   => gfx_url() . 'api/state.php',
    'key'     => $setup ? $setup['key'] : '',
    'output'  => $output,
    'mode'    => $mode,
    'preview' => !empty($_GET['preview']),
    'format'  => $format,
    'guides'  => !empty($_GET['preview']) && !empty($_GET['guides']) && $format === '16x9',
    'demo'    => $demo,
    'fonts'   => gfx_fonts(),
];

$html = '<!DOCTYPE html>'
    . '<html lang="en" class="gfx-out-html"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<meta name="robots" content="noindex, nofollow">'
    . '<title>' . gfx_t('OutTitle') . '</title>'
    . '<link rel="stylesheet" href="' . gfx_esc(gfx_asset('assets/out.css')) . '">'
    . '<script>window.GFX_OUT = ' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>'
    . '<script src="' . gfx_esc(gfx_asset('assets/out.js')) . '" defer></script>'
    . '</head><body class="gfx-out gfx-o-' . $output . ' gfx-f-' . $format . ($format !== '16x9' ? ' gfx-narrow' : '') . ($config['preview'] ? ' gfx-preview' : '') . '">'
    . ($output === 'screen' ? '<div id="gfx-bgl" class="gfx-bgl"></div>' : '')
    . '<div id="gfx-stage" class="gfx-stage">'
    . ($setup ? '' : '<div class="gfx-nolink">' . gfx_t('ErrLink') . '</div>')
    . '</div></body></html>';

echo $html;
