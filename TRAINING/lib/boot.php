<?php
/**
 * Common bootstrap of every page and endpoint of the training module.
 *
 * Finds the ianseo root by walking up to config.php instead of counting
 * directory levels, loads the module's libraries, and creates the tables if
 * they are missing — this is one of the places allowed to do so, menu.php is
 * not. Access control is decided by each page: trn_require_admin() for the
 * reference formats and the regular archers, trn_require_tour() for the pages
 * that work on the open competition.
 */

$_trn_root = dirname(__DIR__);
while ($_trn_root !== dirname($_trn_root)
       && !(is_file($_trn_root . '/config.php') && is_dir($_trn_root . '/Common'))) {
    $_trn_root = dirname($_trn_root);
}
if (!defined('HTDOCS')) define('HTDOCS', $_trn_root);
unset($_trn_root);

require_once HTDOCS . '/config.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/template.php';
require_once __DIR__ . '/archers.php';
require_once __DIR__ . '/entries.php';
require_once __DIR__ . '/teams.php';
require_once __DIR__ . '/duels.php';
require_once __DIR__ . '/transfer.php';
require_once __DIR__ . '/arrows.php';
require_once __DIR__ . '/ghosts.php';
require_once __DIR__ . '/live.php';
require_once __DIR__ . '/wa.php';
require_once __DIR__ . '/results.php';
require_once __DIR__ . '/waathletes.php';

trn_schema();
// A competition deleted from ianseo takes what the module kept about it (not on the live page's ticks).
if (empty($_POST['ajax'])) trn_purge_deleted();

/**
 * Web URL of the module folder, with a trailing slash.
 *
 * @return string
 */
function trn_url() {
    global $CFG;
    return $CFG->ROOT_DIR . 'Modules/Custom/' . basename(dirname(__DIR__)) . '/';
}

/**
 * Cache-busting URL of a static asset of the module.
 *
 * @param string $rel Path relative to the module folder.
 * @return string
 */
function trn_asset($rel) {
    $t = @filemtime(dirname(__DIR__) . '/' . $rel);
    return trn_url() . $rel . ($t ? '?v=' . $t : '');
}

/**
 * Stop unless the visitor may create competitions: the reference formats and
 * the regular archers belong to no competition, and creating a training is
 * creating a competition, so the right is the one ianseo asks for that.
 */
function trn_require_admin() {
    if (function_exists('possibleFeature') && possibleFeature(AclRoot, AclReadWrite)) return;
    checkFullACL(AclRoot, '', AclReadWrite);
}

/**
 * Stop unless a competition is open and the visitor may enter its scores.
 *
 * @return int The open competition.
 */
function trn_require_tour() {
    CheckTourSession(true);
    checkFullACL(AclQualification, '', AclReadWrite);
    return intval($_SESSION['TourId']);
}

/**
 * Anti-CSRF token shared by the forms of the module.
 *
 * @return string
 */
function trn_token() {
    if (empty($_SESSION['TRN_TOKEN'])) {
        $_SESSION['TRN_TOKEN'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['TRN_TOKEN'];
}

/**
 * Does the request carry the session's anti-CSRF token?
 *
 * @return bool
 */
function trn_token_ok() {
    $t = (string)($_POST['csrf'] ?? '');
    return $t !== '' && hash_equals(trn_token(), $t);
}

/**
 * Hidden field carrying the anti-CSRF token.
 *
 * @return string
 */
function trn_token_field() {
    return '<input type="hidden" name="csrf" value="' . trn_esc(trn_token()) . '">';
}

/**
 * Redirect to a page of the module and stop.
 *
 * @param string $page Page and query, relative to the module folder.
 */
function trn_redirect($page) {
    header('Location: ' . trn_url() . $page);
    exit;
}

/**
 * Keep a message for the next page.
 *
 * @param string $text Already translated text.
 * @param string $kind 'ok' or 'err'.
 */
function trn_flash($text, $kind = 'ok') {
    $_SESSION['TRN_FLASH'][] = [$kind, $text];
}

/**
 * The messages kept for this page, as HTML, and forget them.
 *
 * @return string
 */
function trn_flash_html() {
    $out = '';
    foreach ($_SESSION['TRN_FLASH'] ?? [] as $m) {
        $out .= '<div class="trn-msg trn-' . ($m[0] === 'err' ? 'err' : 'ok') . '">' . trn_esc($m[1]) . '</div>';
    }
    unset($_SESSION['TRN_FLASH']);
    return $out;
}

/**
 * Open a page of the module: core header, stylesheet, title.
 *
 * @param string $title Translated title.
 * @param array $scripts Extra module scripts, relative to the module folder.
 * @param string $beside HTML shown on the line of the title, to the right of it.
 * @param array|null $back [url, translated label] of the page one level up: an arrow left of the title.
 */
function trn_page_open($title, $scripts = [], $beside = '', $back = null) {
    global $CFG, $PAGE_TITLE, $JS_SCRIPT, $IncludeJquery;
    $PAGE_TITLE = $title;
    $JS_SCRIPT = ['<link rel="stylesheet" href="' . trn_esc(trn_asset('assets/training.css')) . '">'];
    $JS_SCRIPT[] = '<script>window.TRN_T = '
        . json_encode(trn_lang_all(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
        . ';</script>';
    foreach ($scripts as $s) {
        $JS_SCRIPT[] = '<script src="' . trn_esc(trn_asset($s)) . '"></script>';
    }
    $IncludeJquery = true;
    include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';
    echo '<div id="trn">';
    if ($beside !== '' || $back) {
        echo '<div class="trn-h1-line">' . ($back ? trn_back_link($back[0], $back[1]) : '') . '<h1>' . trn_esc($title) . '</h1>' . $beside . '</div>';
    } else {
        echo '<h1>' . trn_esc($title) . '</h1>';
    }
    echo trn_flash_html();
}

/**
 * Arrow back to the page one level up, its name in the tooltip (a symbol alone carries a translated title).
 *
 * @param string $url
 * @param string $label Translated.
 * @return string
 */
function trn_back_link($url, $label) {
    return '<a class="trn-back" href="' . trn_esc($url) . '" title="' . trn_esc($label) . '" aria-label="' . trn_esc($label) . '">'
        . '<svg viewBox="0 0 16 16" width="18" height="18" aria-hidden="true"><path d="M10.5 2.5 5 8l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>';
}

/**
 * A QR code as inline SVG, drawn by the encoder ianseo already ships with TCPDF: no service, nothing leaves.
 *
 * @param string $text
 * @param int $size Pixels.
 * @param string $label Translated, read by screen readers.
 * @return string Empty when the encoder is missing.
 */
function trn_qr_svg($text, $size, $label) {
    global $CFG;
    $file = $CFG->DOCUMENT_PATH . 'Common/tcpdf/include/barcodes/qrcode.php';
    if (!is_file($file)) return '';
    require_once $file;
    try {
        $arr = (new QRcode($text, 'M'))->getBarcodeArray();
    } catch (\Throwable $e) {
        return '';
    }
    if (empty($arr['num_rows']) || empty($arr['bcode'])) return '';
    $margin = 4;
    $dim = max($arr['num_rows'], $arr['num_cols']) + 2 * $margin;
    $path = '';
    for ($r = 0; $r < $arr['num_rows']; $r++) {
        for ($c = 0; $c < $arr['num_cols']; $c++) {
            if (!empty($arr['bcode'][$r][$c])) $path .= 'M' . ($c + $margin) . ' ' . ($r + $margin) . 'h1v1h-1z';
        }
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . intval($size) . '" height="' . intval($size) . '" viewBox="0 0 ' . $dim . ' ' . $dim
        . '" shape-rendering="crispEdges" role="img" aria-label="' . trn_esc($label) . '"><rect width="' . $dim . '" height="' . $dim
        . '" fill="#fff"/><path fill="#000" d="' . $path . '"/></svg>';
}

/**
 * Key of the phone view of a training's live page (watch.php): derived from a secret of the installation,
 * so that nothing is stored per training and a key opens that training only.
 *
 * @param int $tourId
 * @return string
 */
function trn_watch_key($tourId) {
    $secret = (string)GetParameter('TrnWatchSecret', false, '');
    if ($secret === '') {
        $secret = bin2hex(random_bytes(16));
        SetParameter('TrnWatchSecret', $secret);
    }
    // bytes: a hexadecimal digest, ASCII.
    return substr(hash_hmac('sha256', 'watch|' . intval($tourId), $secret), 0, 24);
}

/**
 * The QR code of the phone view with its explanation and its address, for the reminder to keep the live
 * page open (live page and dashboard).
 *
 * @param int $tourId
 * @return string Empty when the QR encoder is missing.
 */
function trn_watch_block($tourId) {
    $watch = trn_watch_url($tourId);
    $qr = trn_qr_svg($watch['url'], 170, trn_text('LivePhoneQr'));
    if ($qr === '') return '';
    return '<div class="trn-live-phone"><div class="trn-live-qr">' . $qr . '</div><div><p>' . trn_t('LivePhoneHelp') . '</p>'
        . '<p><a href="' . trn_esc($watch['url']) . '" target="_blank" rel="noopener">' . trn_esc($watch['url']) . '</a></p>'
        . ($watch['local'] ? '<p class="trn-msg trn-err">' . trn_t('LivePhoneLocal') . ' <a class="trn-btn" href="templates.php">' . trn_t('FormatsTitle') . '</a></p>' : '')
        . '</div></div>';
}

/**
 * Address of the phone view, as a phone of the training's network reaches it: the server address set for
 * ISK-Lite when there is one, else the address this page was opened with.
 *
 * @param int $tourId
 * @return array ['url', 'local' => true when the address only works on this computer]
 */
function trn_watch_url($tourId) {
    global $CFG;
    $base = trn_isk_url();
    if ($base === '') {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $CFG->ROOT_DIR;
    }
    $host = (string)parse_url($base, PHP_URL_HOST);
    $local = $host === 'localhost' || $host === '::1' || strncmp($host, '127.', 4) === 0;
    return ['url' => $base . 'Modules/Custom/TRAINING/watch.php?t=' . intval($tourId) . '&k=' . trn_watch_key($tourId), 'local' => $local];
}

/**
 * Close a page of the module.
 */
function trn_page_close() {
    global $CFG;
    echo '</div>';
    include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
}

/**
 * Date of the database in the format of the user's language.
 *
 * @param string $date Y-m-d.
 * @return string
 */
function trn_date($date) {
    $ts = strtotime((string)$date);
    if (!$ts || (string)$date === '0000-00-00') return '';
    return date(trn_text('DateFmt'), $ts);
}
