<?php
/**
 * lib/admin-ui.php — pieces shared by the organiser pages of the points of sale (settings,
 * catalogue, posters): page assets, navigation, messages, form fields.
 *
 * These pages sit in the ianseo look (Common/Templates/head.php, ACL of the core, open
 * competition). That template reads global variables, so each page includes it itself, at the
 * top level of the script; the helpers here only prepare what goes before and after it.
 * Markup is produced in PHP; the page script (assets/admin.js) gets its texts from
 * data-* attributes written by the page.
 */

if (defined('SHP_ADMIN_UI_LOADED')) return;
define('SHP_ADMIN_UI_LOADED', true);

require_once __DIR__ . '/ui.php';   // shp_asset_url, shp_e
require_once dirname(__DIR__, 2) . '/adm-lib.php';   // frame shared by the organiser pages of AUTH

/** Stylesheets and scripts of the organiser pages, for $JS_SCRIPT: the shared frame of AUTH
 * (adm-lib.php) and the lines editing of the points of sale (assets/admin.js). */
function shp_adm_assets(array $extra = array())
{
    return aut_adm_assets(array_merge(array('<script defer src="' . shp_e(shp_asset_url('admin.js')) . '"></script>'), $extra));
}

/** Address of a page of the organiser side. */
function shp_adm_url($page)
{
    return shp_url('admin/' . $page);
}

/** Message kept across a redirect: $type ok / err / warn, $lines list of texts. */
function shp_adm_flash_set($type, $lines)
{
    $_SESSION['SHP_FLASH'] = array('type' => $type, 'lines' => array_values((array) $lines));
}

/** Messages to show now (and forget). */
function shp_adm_flash_take()
{
    $f = $_SESSION['SHP_FLASH'] ?? null;
    unset($_SESSION['SHP_FLASH']);
    return is_array($f) ? $f : null;
}

/**
 * A message block ($type ok, err, warn, info) with one or several lines. A confirmation (ok)
 * floats at the top right for a few seconds (assets/admin.js): the page does not move.
 */
function shp_adm_msg($type, $lines)
{
    $lines = array_values(array_filter((array) $lines, 'strlen'));
    if (!$lines) return '';
    $type = in_array($type, array('ok', 'err', 'warn', 'info'), true) ? $type : 'info';
    $html = '<div class="sa-msg sa-' . $type . '" role="' . ($type === 'err' ? 'alert' : 'status') . '"' . ($type === 'ok' ? ' data-sa-toast' : '') . '>';
    if (count($lines) === 1) return $html . shp_e($lines[0]) . '</div>';
    $html .= '<ul>';
    foreach ($lines as $l) $html .= '<li>' . shp_e($l) . '</li>';
    return $html . '</ul></div>';
}

/** A labelled field: $input is markup already escaped by the caller; $hint: its explanation,
    behind a "?" (aut_adm_help). */
function shp_adm_field($label, $input, $hint = '', $class = '')
{
    $q = $h = '';
    if ($hint !== '') list($q, $h) = aut_adm_help(shp_e($hint));
    return '<label class="sa-f' . ($class !== '' ? ' ' . $class : '') . '"><span>' . shp_e($label) . $q . '</span>' . $input . $h . '</label>';
}

/** A checkbox with its text; $hint: its explanation, behind a "?", out of the label (a click on
    the text must not tick the box). */
function shp_adm_check($name, $checked, $label, $hint = '', $extra = '')
{
    $q = $h = '';
    if ($hint !== '') list($q, $h) = aut_adm_help(shp_e($hint));
    $box = '<label class="sa-chk"><input type="checkbox" name="' . shp_e($name) . '" value="1"' . ($checked ? ' checked' : '') . $extra . '> '
        . '<span>' . shp_e($label) . $q . '</span></label>';
    return $h === '' ? $box : '<div class="sa-opt">' . $box . $h . '</div>';
}

/** <option> list: [value => label], $sel the selected value. */
function shp_adm_options(array $opts, $sel)
{
    $html = '';
    foreach ($opts as $v => $l) {
        $html .= '<option value="' . shp_e($v) . '"' . ((string) $v === (string) $sel ? ' selected' : '') . '>' . shp_e($l) . '</option>';
    }
    return $html;
}

/** What an organiser must know before they sell articles (a point of sale of kind 'shop'), as lines of plain text. */
function shp_goods_notice()
{
    return array(shp_t('ShSetGoods1'), shp_t('ShSetGoods2'), shp_t('ShSetGoods3'));
}

/** An amount for a text field: 2 decimals, the decimal separator of the language, no grouping; '' for null. */
function shp_adm_amount($v)
{
    if ($v === null || $v === '') return '';
    return number_format((float) $v, 2, bk_number_seps()['dec'], '');
}

/** datetime-local value from a DATETIME column ('' when empty). */
function shp_adm_datetime($v)
{
    $v = trim((string) $v);
    if ($v === '' || strpos($v, '0000') === 0) return '';
    return str_replace(' ', 'T', mb_substr($v, 0, 16));
}

/** Date for people (dd/mm/yyyy) from YYYY-MM-DD. */
function shp_adm_date($d)
{
    return bk_date_fr($d);
}
