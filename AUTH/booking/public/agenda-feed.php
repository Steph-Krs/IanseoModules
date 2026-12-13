<?php
/**
 * public/agenda-feed.php?k=<key> — the subscription a calendar application reads by itself
 * (Apple, Google, Outlook, ICSx⁵…), without any session nor cookie: the key of the address is the
 * only credential (lib/ics.php). Unknown, changed or turned-off key, or disabled account: 404.
 *
 * Read every few hours by every subscribed phone, so kept as light as possible:
 *  - no boot.php: no schema function (a calendar application never sends a cookie, each reading
 *    would be a new PHP session and would replay the whole schema), no archer session;
 *  - the PHP session the core opens anyway is never sent (no cookie) and is destroyed at the end;
 *  - one indexed lookup of the key, then the archer's registrations; 304 when unchanged.
 */
$SKIP_AUTH = 1;
// The core always starts a session (Common/Globals.inc.php): no cookie in, none out.
ini_set('session.use_cookies', '0');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_trans_sid', '0');

define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__) . '/lib/ics.php';

register_shutdown_function(function () {
    if (session_status() === PHP_SESSION_ACTIVE) { $_SESSION = array(); session_destroy(); }
});

$key = (string) ($_GET['k'] ?? '');
$row = null;
if (preg_match('/^[a-f0-9]{40}$/', $key)) {
    // $force: a server whose schema has not reached v48 yet answers 404, not an error page.
    $rs = safe_r_sql("SELECT BaLicence FROM BookingArchers
        WHERE BaIcsKey = " . StrSafe_DB($key) . " AND BaActive = 1 LIMIT 1", false, true);
    if ($rs) $row = safe_fetch($rs);
}
if (!$row) {
    header('HTTP/1.1 404 Not Found');
    header('Content-Type: text/plain; charset=utf-8');
    echo "Not found\n";
    exit;
}

$body = bk_ics_build($row->BaLicence, (string) ($_SERVER['HTTP_HOST'] ?? ''));
// DTSTAMP changes at every reading: the tag is computed without it.
$etag = '"' . md5(preg_replace('/^DTSTAMP:.*$/m', '', $body)) . '"';

header_remove('Expires');
header_remove('Last-Modified');
header_remove('Pragma');
header('Cache-Control: private, no-cache');
header('ETag: ' . $etag);
header('X-Robots-Tag: noindex');
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    header('HTTP/1.1 304 Not Modified');
    exit;
}
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="competitions.ics"');
echo $body;
