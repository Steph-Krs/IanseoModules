<?php
/**
 * public/complogo.php — the watermark of a competition's pages (lib/comptheme.php): the
 * organising club's logo, white made transparent, at most 360 × 240.
 *
 * Shown to a connected archer only, and only for a competition they may see (calendar, public
 * invitation, or their own participation): no picture of an unpublished competition goes out.
 * The rendering is kept in the system temporary folder (never in the module: Apache would
 * serve it), keyed by the picture itself; the address carries a version, so the browser keeps it.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/comptheme.php';

$tourId = intval($_GET['t'] ?? 0);
$archer = bk_current_archer();
if (!$tourId || !$archer || !bk_ct_allowed($tourId, $archer)) { http_response_code(404); exit; }

$bin = bk_ct_source($tourId);
if ($bin === '') { http_response_code(404); exit; }
// A right-hand logo shared by several organisers is not a club's (federation, event): an empty
// picture. Decided at each request, so that a logo shared later stops showing.
$blank = (bk_ct_one($tourId)['src'] === 'R' && bk_ct_shared($bin));
$key = md5($bin) . ($blank ? '-0' : '');
$tag = '"' . $key . '"';
header('Cache-Control: private, max-age=604800');
header('ETag: ' . $tag);
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $tag) { http_response_code(304); exit; }

$file = rtrim(sys_get_temp_dir(), '/\\') . '/bk-ct-' . $key . '.png';
$png = is_file($file) ? (string) @file_get_contents($file) : '';
if ($png === '') {
    $png = $blank ? bk_ct_blank() : bk_ct_render($bin);
    if ($png === '') { http_response_code(404); exit; }
    $tmp = $file . '.' . getmypid();
    if (@file_put_contents($tmp, $png) !== false) @rename($tmp, $file);
}
header('Content-Type: image/png');
header('X-Content-Type-Options: nosniff');
echo $png;
