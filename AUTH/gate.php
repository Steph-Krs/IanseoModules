<?php
/**
 * gate.php — the modules of Custom/ switched off on this server (admin/modules.php).
 *
 * A module switched off keeps its files, settings and tables, but its pages answer "switched off",
 * its scheduled tasks stop and its menu entries go (modules-lib.php). The list is in
 * modules-off.local.json, in AUTH's folder on purpose: without AUTH, every module is on again.
 *
 * Loaded on every request from two places:
 *  - a marked block of Common/DebugOverrides.php (modules-lib.php writes it only while a module is
 *    off, or ISK Pro is open), which config.php includes before the session and the
 *    database: also the pages open without signing in, the phones' calls and the command line;
 *  - lib.php, whose request bootstrap calls aut_gate() again, should that block be missing.
 * So: definitions only, and nothing here may need the rest of ianseo.
 *
 * $GLOBALS['_custom_off'] holds the folder names. Any module may read it, without needing AUTH:
 *     if (in_array(basename(__DIR__), $GLOBALS['_custom_off'] ?? array(), true)) return;
 * at the top of its menu.php, and the same test before relying on another module.
 */

/** Where the list is kept. No file: every module is on. */
function aut_modules_off_file()
{
    return __DIR__ . '/modules-off.local.json';
}

/** May this folder name be in the list? Neither AUTH, which holds the switch, nor a shared folder. */
function aut_modules_off_name($name)
{
    return is_string($name) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/', $name) && strcasecmp($name, basename(__DIR__)) !== 0;
}

/** Folder names of the modules switched off, read once per request. */
function aut_modules_off()
{
    if (isset($GLOBALS['_custom_off']) && is_array($GLOBALS['_custom_off'])) return $GLOBALS['_custom_off'];
    $off = array();
    if (is_file(aut_modules_off_file())) {
        $json = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', (string) @file_get_contents(aut_modules_off_file())), true);
        foreach (is_array($json['off'] ?? null) ? $json['off'] : array() as $name) {
            if (aut_modules_off_name($name)) $off[$name] = $name;
        }
    }
    return $GLOBALS['_custom_off'] = array_values($off);
}

/** Is this module (its folder name) switched off? */
function aut_module_off($name)
{
    foreach (aut_modules_off() as $off) if (strcasecmp($off, (string) $name) === 0) return true;
    return false;
}

/** The module the running script belongs to: [folder name, path inside it], or ['', '']. */
function aut_gate_target()
{
    $run = (string) ($_SERVER['SCRIPT_FILENAME'] ?? '');
    $files = get_included_files();
    // As called and as resolved: a module may be a link, a command may be given a relative path.
    foreach (array($run, $run === '' ? '' : (string) realpath($run), (string) ($files[0] ?? '')) as $file) {
        if (preg_match('~^.*/Modules/Custom/([^/]+)/(.+)$~i', str_replace('\\', '/', $file), $m)) return array($m[1], $m[2]);
    }
    return array('', '');
}

/**
 * Stops a request made to a module switched off. Its update page stays open (it has its own check of
 * the administrator): a module switched off may still be brought up to date.
 */
function aut_gate()
{
    if (!empty($GLOBALS['_aut_gate_done'])) return;
    $GLOBALS['_aut_gate_done'] = true;
    // A phone calling (isk-lib.php): the rest of AUTH does not run there.
    if (preg_match('~/Api/ISK-NG/index\.php$~i', str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? '')))) {
        require_once __DIR__ . '/isk-lib.php';
        aut_isk_handshake();
        return;
    }
    if (!aut_modules_off()) return;
    list($name, $page) = aut_gate_target();
    if ($name === '' || !aut_module_off($name) || strcasecmp($page, 'admin/update.php') === 0) return;

    if (PHP_SAPI === 'cli') {
        // Silent in a scheduled task, whose journal would get a line at each run.
        if (function_exists('stream_isatty') && @stream_isatty(STDERR)) fwrite(STDERR, $name . ' is switched off on this server (AUTH, Active modules).' . PHP_EOL);
        exit(0);
    }
    $t = aut_gate_texts();
    http_response_code(403);
    header('Cache-Control: no-store');
    // A script of the page is waiting for data, not a visitor for a page.
    $dest = (string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '');
    if (strcasecmp((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'XMLHttpRequest') === 0
        || ($dest !== '' && !in_array($dest, array('document', 'iframe', 'frame', 'embed', 'object'), true))
        || strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') === 0) {
        // JsonOut() of the core is not loaded yet.
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('error' => 1, 'msg' => $t['ModClosed']));
        exit;
    }
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
    $home = preg_replace('~Modules/Custom/.*$~i', '', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="' . $e($t['code']) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>' . $e($t['ModClosedTitle']) . '</title>'
        . '<style>:root{color-scheme:light dark}body{font:16px/1.5 Arial,sans-serif;max-width:560px;margin:14vh auto 0;padding:0 20px}h1{font-size:22px}</style>'
        . '</head><body><h1>' . $e($t['ModClosedTitle']) . '</h1><p>' . $e($t['ModClosed']) . '</p>'
        . '<p><a href="' . $e($home === '' ? '/' : $home) . '">' . $e($t['ModBack']) . '</a></p></body></html>';
    exit;
}

/** AUTH's own strings for the visitor: ianseo's language cookie, then the browser, then English. */
function aut_gate_texts()
{
    $codes = array((string) ($_COOKIE['UseLanguage'] ?? ''));
    foreach (explode(',', (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')) as $part) $codes[] = trim($part);
    $codes[] = 'en';
    $lang = array();
    foreach ($codes as $code) {
        // bytes: a language code is ASCII by definition.
        $code = strtolower(mb_substr($code, 0, 2));
        if (!preg_match('/^[a-z]{2}$/', $code) || !is_file(__DIR__ . '/languages/' . $code . '.php')) continue;
        include __DIR__ . '/languages/' . $code . '.php';
        break;
    }
    return array('code' => $code) + $lang;
}
