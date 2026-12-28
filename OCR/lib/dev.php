<?php
/**
 * The module's development tools, hidden unless the administrator turns them on
 * ("Become a developer", on the module's update page): the series capture, the cells
 * to check, and the reading page's trial options (record the trial, send the cells in
 * doubt). One setting for the whole installation, a row of the core's Parameters.
 *
 * They keep photos and videos, and show the cells of every competition: the administrator alone has
 * them, whatever the setting (on a computer without accounts nor access rules, whoever uses it).
 *
 * Read by menu.php, on every ianseo page: a read of a core table that does not stop on an
 * error, never a write.
 */

define('OCR_DEV_PARAM', 'OcrDevTools');
define('OCR_COLLECT_PARAM', 'OcrCollect');   // the cells kept to improve the reading (lib/collect.php)

/**
 * The module's two settings, in one read (menu.php asks for them on every page of the
 * administrator).
 *
 * @param bool $again Read afresh, one of them just written.
 * @return array ['dev' => string, 'collect' => string], '' when not set.
 */
function ocr_settings($again = false) {
    static $set = null;
    if ($set !== null && !$again) return $set;
    $set = ['dev' => '', 'collect' => ''];
    $names = [OCR_DEV_PARAM => 'dev', OCR_COLLECT_PARAM => 'collect'];
    $rs = safe_r_sql("SELECT ParId, ParValue FROM Parameters WHERE ParId IN ('" . implode("', '", array_keys($names)) . "')", false, true);
    while ($rs && ($r = safe_fetch($rs))) {
        if (isset($names[$r->ParId])) $set[$names[$r->ParId]] = (string)$r->ParValue;
    }
    return $set;
}

/**
 * Whether the visitor is this installation's administrator. An account module grants AclRoot to
 * every signed-in organiser outside a competition, hence AUTH_ROOT, read straight from the
 * session: this module depends on no account module.
 *
 * @return bool
 */
function ocr_is_admin() {
    if (!empty($_SESSION['AUTH_User'])) return !empty($_SESSION['AUTH_ROOT']);
    return hasFullACL(AclRoot, '', AclReadWrite);
}

/** Stop unless the visitor is the administrator. */
function ocr_require_admin() {
    if (!ocr_is_admin()) CD_redirect($GLOBALS['CFG']->ROOT_DIR . 'noAccess.php');
}

/** Whether the development tools are shown on this installation (menu.php asks who is looking itself). */
function ocr_dev_shown() {
    return ocr_settings()['dev'] === '1';
}

/**
 * Whether the development tools are shown on this installation, to this visitor.
 *
 * @return bool
 */
function ocr_dev_on() {
    return ocr_dev_shown() && ocr_is_admin();
}

/**
 * The development tools shown or hidden (the update page, for the administrator).
 *
 * @param bool $on
 */
function ocr_dev_set($on) {
    if ($on) {
        SetParameter(OCR_DEV_PARAM, '1');
    } else {
        DelParameter(OCR_DEV_PARAM);
    }
    ocr_settings(true);
}

/**
 * A development page opened while the tools are hidden (an old link, a bookmark): what to
 * do instead, and the end of the page.
 *
 * @param string $title The page's title.
 */
function ocr_require_dev($title) {
    global $CFG;
    ocr_require_admin();
    if (ocr_dev_on()) return;
    $PAGE_TITLE = $title;
    include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';
    echo '<div id="ocr" class="ocr-page"><h1>' . ocr_esc($title) . '</h1><p>' . ocr_t('DevOff') . '</p></div>';
    include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
    exit;
}
