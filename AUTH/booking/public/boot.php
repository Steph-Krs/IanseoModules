<?php
/**
 * public/boot.php — bootstrap of the archer space (public side).
 *
 * $SKIP_AUTH bypasses the ORGANISER authentication bootstrap (config.php): these pages must
 * stay reachable by an anonymous archer — no allow-list to maintain elsewhere. Mechanism of
 * the ianseo core, already used by Api/ISK-NG.
 *
 * The price, accepted: these pages have NO ianseo ACL. Every read and write is therefore
 * guarded explicitly by bk_current_archer() and bk_csrf_check(), and limited to what the
 * signed-in licensee may see.
 */

$SKIP_AUTH = 1;

define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');

require_once dirname(__DIR__) . '/lib/schema.php';
require_once dirname(__DIR__) . '/lib/archer.php';
require_once dirname(__DIR__) . '/lib/ui.php';

bk_schema();

// A competition imported again has a new number: a link shared before (invitation, QR code,
// calendar) leads to the version in place.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && intval($_GET['t'] ?? 0) > 0
    && !safe_fetch(safe_r_sql("SELECT ToId FROM Tournament WHERE ToId = " . intval($_GET['t'])))) {
    require_once dirname(__DIR__) . '/lib/adopt.php';
    if ($bk_moved = bk_moved_to($_GET['t'])) {
        // bytes: the path of the request, up to its first "?"
        header('Location: ' . strtok((string) $_SERVER['REQUEST_URI'], '?') . '?' . http_build_query(array('t' => $bk_moved) + $_GET), true, 302);
        exit;
    }
    unset($bk_moved);
}

// The same person is also signed in as an organiser in this browser: their archer session,
// lost when the core emptied the PHP session (a competition was opened), is put back.
if (empty($_SESSION['BK_Token']) && !empty($_SESSION['AUTH_Pwd']) && is_file(dirname(__DIR__, 2) . '/space-lib.php')) {
    require_once dirname(__DIR__, 2) . '/space-lib.php';
    aut_space_restore_for_archer();
}

// "Seen from another account" (server administrator, READ ONLY): the single guard of the
// whole archer space. Any POST (so any write, the module's rule being "CSRF on every POST")
// is refused while the administrator looks at someone else's space.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && function_exists('bk_impersonating') && bk_impersonating()) {
    bk_impersonation_block();
}
