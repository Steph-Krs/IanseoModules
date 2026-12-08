<?php
/**
 * Page of the core's PDF library that draws nothing and records the 2D codes
 * written on it: lets lib/qr.php read the content of the core's QR codes.
 */

require_once('Common/tcpdf/tcpdf.php');
require_once('Common/tcpdf/tcpdf_barcodes_2d.php');

/**
 * TCPDF page that draws nothing and keeps the 2D codes written on it.
 */
class LmoQrRecorder extends TCPDF {
    public $codes = [];

    public function write2DBarcode($code, $type, $x = null, $y = null, $w = null, $h = null, $style = array(), $align = '', $distort = false) {
        $this->codes[] = (string)$code;
    }

    public function Rect($x, $y, $w, $h, $style = '', $border_style = array(), $fill_color = array()) {
    }
}
