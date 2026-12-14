<?php
/**
 * Common bootstrap of every page and endpoint of the broadcast graphics module.
 *
 * Finds the ianseo root by walking up to config.php instead of counting directory levels,
 * loads the module's libraries, and creates the tables if they are missing — one of the
 * places allowed to do so, menu.php is not.
 *
 * Access is NOT decided here. The control and settings pages call gfx_require_operator();
 * the output page and its polling endpoint are opened by CasparCG, OBS or a big screen with
 * no ianseo session at all: they set $SKIP_AUTH before including this file, and the secret
 * key of their link is the access.
 */

// Modules/ and Modules/Custom/ each hold a config.php that only relays to the real one,
// hence the Common/ folder that tells the ianseo root apart.
$_gfx_root = dirname(__DIR__);
while ($_gfx_root !== dirname($_gfx_root)
       && !(is_file($_gfx_root . '/config.php') && is_dir($_gfx_root . '/Common'))) {
    $_gfx_root = dirname($_gfx_root);
}
if (!defined('HTDOCS')) define('HTDOCS', $_gfx_root);
unset($_gfx_root);

require_once HTDOCS . '/config.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/store.php';
require_once __DIR__ . '/shared.php';
require_once __DIR__ . '/view.php';

gfx_schema();

/**
 * Web URL of the module folder, with a trailing slash.
 *
 * @return string
 */
function gfx_url() {
    global $CFG;
    return $CFG->ROOT_DIR . 'Modules/Custom/' . basename(dirname(__DIR__)) . '/';
}

/**
 * Absolute URL of the module folder, scheme and host included, for links that are typed
 * into another program (CasparCG, OBS) and therefore cannot be relative.
 *
 * @return string
 */
function gfx_abs_url() {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) $host = 'localhost';
    return ($https ? 'https://' : 'http://') . $host . gfx_url();
}

/**
 * Cache-busting suffix for a static asset of the module.
 *
 * @param string $rel Path relative to the module folder.
 * @return string Such as "/Modules/Custom/GFX/assets/out.js?v=1716903254".
 */
function gfx_asset($rel) {
    $t = @filemtime(dirname(__DIR__) . '/' . $rel);
    return gfx_url() . $rel . ($t ? '?v=' . $t : '');
}

/**
 * Stop unless the visitor may run the graphics of the open competition.
 *
 * Putting results on screen is an output of the competition: the right that fits is the one
 * ianseo asks for its printouts and result screens, AclOutput, read-write.
 */
function gfx_require_operator() {
    checkFullACL(AclOutput, '', AclReadWrite);
}

/**
 * Stop unless the visitor is the server administrator: the module's options apply to every
 * competition of the installation.
 *
 * AclRoot alone is not enough: with an account module, every signed-in organiser holds it
 * outside a competition, hence the AUTH_ROOT view read straight from the session (no
 * dependency on any account module; without one, the classic ianseo rights apply).
 */
function gfx_require_admin() {
    global $CFG;
    checkFullACL(AclRoot, '', AclReadWrite);
    if (trim((string)($_SESSION['AUTH_User'] ?? '')) !== '' && empty($_SESSION['AUTH_ROOT'])) {
        CD_redirect($CFG->ROOT_DIR . 'noAccess.php');
        die();
    }
}

/**
 * Anti-CSRF token shared by the forms and the write endpoints of the module.
 *
 * @return string
 */
function gfx_token() {
    if (empty($_SESSION['GFX_TOKEN'])) {
        $_SESSION['GFX_TOKEN'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['GFX_TOKEN'];
}

/**
 * Does the request carry the session's anti-CSRF token?
 *
 * @return bool
 */
function gfx_token_ok() {
    $t = (string)($_POST['csrf'] ?? $_GET['csrf'] ?? '');
    return $t !== '' && hash_equals(gfx_token(), $t);
}

/**
 * The operator's strings the browser side needs, published once per page as window.GFX_T.
 *
 * @return string A <script> element.
 */
function gfx_js_strings() {
    return '<script>window.GFX_T = '
        . json_encode(gfx_lang_all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . ';</script>';
}
