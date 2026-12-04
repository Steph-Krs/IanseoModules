<?php
/**
 * AUTH module — image of a "what's new" item uploaded by the administrator. Public: the items are
 * shown to archers ($SKIP_AUTH space) and the images hold nothing private. Only the stored image
 * types are served, never sniffed by the browser.
 */
$SKIP_AUTH = 1;
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/news-lib.php');

$types = array('image/png', 'image/jpeg', 'image/gif', 'image/webp');
$id = intval($_GET['id'] ?? 0);
$q = ($id > 0 && aut_news_ready())
    ? safe_r_sql("SELECT NwImage, NwImageType, NwImageHash FROM AuthNews WHERE NwId = $id AND NwImageHash <> ''", false, true)
    : false;
$r = $q ? safe_fetch($q) : null;
if (!$r || !in_array($r->NwImageType, $types, true)) {
    header('HTTP/1.0 404 Not Found');
    exit;
}
header('Content-Type: ' . $r->NwImageType);
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'");
// The address carries the image's hash: a new image changes the address.
header('Cache-Control: public, max-age=' . (($_GET['v'] ?? '') === $r->NwImageHash ? 31536000 : 300));
echo $r->NwImage;
