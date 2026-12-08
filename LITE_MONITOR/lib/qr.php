<?php
/**
 * QR code of one target, as the core prints it for ISK Lite
 * (Api/ISK-NG/TargetDistanceRequests.php, menu "TargetScoring-Printout").
 *
 * The content of the code is never rebuilt here: the core's own
 * DrawQRCode_ISK_Lite() draws it on a page that only records what it is given.
 * Server address, competition code, PIN and forced scanning therefore follow
 * the core, whatever its next version puts in the code.
 */

/**
 * Whether the QR codes of the targets can be shown: same conditions as the
 * core's page that prints them.
 *
 * @return bool
 */
function lmo_qr_allowed() {
    if (!defined('ISK_NG_LITE_CODE')) require_once(HTDOCS . '/Api/ISK-NG/config_defines.php');
    return intval($_SESSION['UseApi'] ?? 0) === ISK_NG_LITE_CODE
        && hasFullACL(AclISKServer, 'iskUser', AclReadWrite);
}

/**
 * QR code of a qualification target for one session and one distance.
 *
 * @param int $tour
 * @param int $ses Session number (SesOrder).
 * @param int $dist
 * @param int $target
 * @return array|null ['svg', 'label'], null if the session, distance or target does not exist.
 */
function lmo_qr($tour, $ses, $dist, $target) {
    $rs = safe_r_sql("SELECT SesFirstTarget, SesTar4Session, ToNumDist FROM Session INNER JOIN Tournament ON SesTournament=ToId
        WHERE SesTournament=$tour AND SesType='Q' AND SesOrder=$ses");
    $r = safe_fetch($rs);
    if (!$r || $dist < 1 || $dist > (int)$r->ToNumDist || $target < (int)$r->SesFirstTarget
        || $target > (int)$r->SesFirstTarget + (int)$r->SesTar4Session - 1) {
        return null;
    }
    // TCPDF only now: the grids, polled every few seconds, load this file too.
    require_once __DIR__ . '/qr-recorder.php';
    require_once(HTDOCS . '/Api/ISK-NG/DrawQRCode.php');
    $page = new LmoQrRecorder();
    DrawQRCode_ISK_Lite($page, 1, 1, $ses, $dist, $target);
    if (!$page->codes) return null;
    $code = new TCPDF2DBarcode($page->codes[0], 'QRCODE,L');
    $svg = $code->getBarcodeSVGcode(6, 6, 'black');
    // Inline in the page: drop the XML prolog and the DOCTYPE of a standalone file.
    $svg = substr($svg, strpos($svg, '<svg')); // bytes: offset found by strpos()
    // Scaled by the page (viewBox in place of a fixed size), without the copy of the content.
    $svg = preg_replace('/<svg width="(\d+)" height="(\d+)"/', '<svg viewBox="0 0 $1 $2" shape-rendering="crispEdges"', $svg, 1);
    $svg = preg_replace('#<desc>.*?</desc>\s*#s', '', $svg, 1);
    return [
        'svg'   => $svg,
        // The caption of the core's printout, in its words.
        'label' => get_text('Session') . ' ' . $ses . ' - ' . get_text('IskTargetTitle', 'Api', $target)
            . ', ' . get_text('DistanceNum', 'Api', $dist),
    ];
}
