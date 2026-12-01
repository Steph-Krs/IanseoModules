<?php
/**
 * qrduels.php — the ISK QR codes of the duels, printed once when the brackets start (user's request,
 * 2026-12-02): one sheet per real archer or team, with a code for every round they can reach, from their
 * first duel to the medal matches; the archer keeps the sheet from start to end. Every match of a launched
 * bracket has its target from the launch (trn_duel_targets()), so a code scanned later finds its match.
 *
 * The codes are drawn by the core's function (Api/<ISK>/DrawQRCode.php, stage MI / MT as on the core's duel
 * scorecards) on the core's PDF class: a phone scans exactly what it would scan on the scorecard.
 */

require_once __DIR__ . '/lib/boot.php';
$tourId = trn_require_tour();
trn_live_require();
require_once 'Common/pdf/IanseoPdf.php';

$api = '';
foreach (AvailableApis() as $a) {
    $mode = getModuleParameter($a, 'Mode');
    if (!$mode || strpos($mode, 'live') !== false) continue;
    $api = $a;
    break;
}
$sheets = trn_duel_qr_sheets($tourId);
if ($api === '' || !$sheets || !is_file($CFG->DOCUMENT_PATH . 'Api/' . $api . '/DrawQRCode.php')) {
    trn_flash(trn_text($api === '' ? 'QrDuelsNoIsk' : 'DuelCardsNone'), 'err');
    trn_redirect('dashboard.php');
}
require_once 'Api/' . $api . '/DrawQRCode.php';
$draw = 'DrawQRCode_' . preg_replace('/[^a-z0-9]/i', '_', $api);

$pdf = new IanseoPdf(trn_text('QrDuelsTitle'));
$pdf->SetAutoPageBreak(false);
// Three codes per row: big enough to scan from a phone; a sheet holds the eight rounds of a 1/48.
$cols = 3;
$left = 15;
$w = ($pdf->getPageWidth() - 2 * $left) / $cols;
$h = 50;
foreach ($sheets as $sh) {
    $pdf->AddPage();
    $pdf->SetFont($pdf->FontStd, 'B', 14);
    $pdf->SetXY($left, 38);
    $pdf->Cell(0, 7, $sh['name'], 0, 1, 'L');
    $pdf->SetFont($pdf->FontStd, '', 10);
    $pdf->SetX($left);
    $pdf->Cell(0, 5, $sh['event'] . ' - ' . $sh['eventName'], 0, 1, 'L');
    $pdf->SetX($left);
    $pdf->SetFont($pdf->FontStd, 'I', 8);
    $pdf->MultiCell(0, 4, trn_text('QrSheetKeep'), 0, 'L');
    foreach ($sh['rounds'] as $i => $r) {
        $x = $left + ($i % $cols) * $w;
        $y = 62 + intdiv($i, $cols) * $h;
        $draw($pdf, $x + ($w - 25) / 2, $y, $sh['event'], $r['m'], $r['phase'], 0, $sh['team'] ? 'MT' : 'MI');
        $pdf->SetFont($pdf->FontStd, 'B', 10);
        $pdf->SetXY($x, $y + 27);
        $pdf->Cell($w, 5, $r['label'], 0, 2, 'C');
        $pdf->SetFont($pdf->FontStd, '', 8);
        $pdf->Cell($w, 4, $r['target'] !== '' ? trn_text('QrDuelsTarget', $r['target']) : '', 0, 2, 'C');
    }
}
$pdf->Output('qr-duels.pdf', 'I');
