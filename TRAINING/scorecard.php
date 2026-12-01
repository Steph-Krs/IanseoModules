<?php
/**
 * Scorecard of one archer, every distance on one page, opened from the live page.
 *
 * An archer on a target gets the core's own printout ("Archer's scorecard with
 * all the distances on one page", Qualification/PDFScore.php, limited to them).
 * A simulated competitor has no target, and the core finds the archers of a
 * scorecard by their target: its card is drawn here with the core's ScorePDF,
 * laid out as the core lays out a personal scorecard.
 *
 * GET en = entry of the open competition.
 */

require_once __DIR__ . '/lib/boot.php';
$tourId = trn_require_tour();
require_once 'Common/pdf/ScorePDF.inc.php';

$enId = intval($_GET['en'] ?? 0);
$tour = safe_fetch(safe_r_sql("SELECT ToNumDist, ToCategory & 12 AS Field3D FROM Tournament WHERE ToId = $tourId"));
$entry = safe_fetch(safe_r_sql("SELECT EnId, QuSession, QuTarget FROM Entries INNER JOIN Qualifications ON QuId = EnId
    WHERE EnId = $enId AND EnTournament = $tourId"));
if (!$entry || !$tour) trn_redirect('live.php');
$nDist = max(1, min(8, intval($tour->ToNumDist)));
$field3d = intval($tour->Field3D) === 0 ? '' : (intval($tour->Field3D) === 4 ? 'FIELD' : '3D');

if (intval($entry->QuTarget) > 0) {
    $q = ['ScoreDraw' => 'Complete', 'ScoreHeader' => 1, 'ScoreLogos' => 1, 'ScoreFlags' => 1, 'ScorePageHeaderFooter' => 1,
        'ScoreFilled' => 1, 'PersonalScore' => 1, 'noEmpty' => 1, 'ScoreDist' => range(1, $nDist), 'Entry' => $enId,
        'x_Session' => intval($entry->QuSession), 'x_From' => intval($entry->QuTarget), 'x_To' => intval($entry->QuTarget)];
    if ($field3d !== '') $q['TourField3D'] = $field3d;
    header('Location: ' . $CFG->ROOT_DIR . 'Qualification/PDFScore.php?' . http_build_query($q));
    exit;
}

// The row the core's scorecard query gives for an archer (Common/Lib/ScorecardsLib.php), without the target.
$cols = $joins = [];
for ($d = 1; $d <= 8; $d++) {
    $cols[] = "QuD{$d}Arrowstring AS Arr$d, QuD{$d}Score AS QuD$d, QuD{$d}Gold AS QuGD$d, QuD{$d}XNine AS QuXD$d, Td$d AS D$d,
        d$d.DiEnds AS NumEnds$d, d$d.DiArrows AS NumArrows$d, d$d.DiScoringEnds AS ScoringEnds$d, d$d.DiScoringOffset AS ScoringOffset$d";
    $joins[] = "LEFT JOIN DistanceInformation d$d ON d$d.DiTournament = EnTournament AND d$d.DiType = 'Q' AND d$d.DiSession = QuSession AND d$d.DiDistance = $d";
}
$tot = ['0 AS Tot1'];
for ($d = 2; $d <= 8; $d++) $tot[] = implode('+', array_map(function ($i) { return "QuD{$i}Score"; }, range(1, $d - 1))) . " AS Tot$d";
$card = safe_fetch(safe_r_sql("SELECT '' AS tNo, 0 AS AtTarget, QuSession AS Session, EnCode, QuTimestamp, EnDob AS DoB, CoCode, CoName,
        CONCAT(EnFirstName, ' ', EnName) AS Ath, CONCAT(CoCode, ' - ', CoName) AS Noc, EnDivision AS `Div`, EnClass AS Cls, '' AS Email,
        CONCAT(EnDivision, ' ', EnClass) AS Cat, SesName,
        IF(TfGolds = '', ToGolds, TfGolds) AS Golds, IF(TfXNine = '', ToXNine, TfXNine) AS XNine,
        IF(TfGoldsChars = '', ToGoldsChars, TfGoldsChars) AS GoldsChars, IF(TfXNineChars = '', ToXNineChars, TfXNineChars) AS XNineChars,
        " . implode(', ', $cols) . ", " . implode(', ', $tot) . "
    FROM Entries
    INNER JOIN Qualifications ON QuId = EnId
    INNER JOIN Countries ON CoId = EnCountry AND CoTournament = EnTournament
    INNER JOIN Tournament ON ToId = EnTournament
    LEFT JOIN Session ON SesTournament = EnTournament AND SesOrder = QuSession AND SesType = 'Q'
    LEFT JOIN TargetFaces ON TfTournament = EnTournament AND TfId = EnTargetFace
    LEFT JOIN TournamentDistances ON TdType = ToType AND TdTournament = ToId AND CONCAT(TRIM(EnDivision), TRIM(EnClass)) LIKE TdClasses
    " . implode("\n", $joins) . "
    WHERE EnId = $enId AND EnTournament = $tourId"));
$card = (array)$card;
$card['SesName'] = (string)($card['SesName'] ?? '');
$card['PersonalScore'] = 1;
$dists = [];
for ($d = 1; $d <= $nDist; $d++) if (intval($card['NumEnds' . $d] ?? 0) > 0) $dists[] = $d;
if (!$dists) $dists = [1];

$pdf = new ScorePDF(true);
$pdf->Aruco = 0;
$pdf->ArucoSize = 0;
$pdf->ArucoType = 0;
$pdf->ArucoMarker = null;
$pdf->FillWithArrows = true;
$pdf->PrintBarcode = false;
$pdf->FullHeaderShow($field3d === '');
$pdf->LastUpdate = (string)($card['QuTimestamp'] ?? '');
$m = $pdf->getSideMargin();
$pageW = $pdf->GetPageWidth();
$pageH = $pdf->GetPageHeight();

if ($field3d !== '') {
    // Field and 3D: one portrait card a page, the whole width, as the core prints them.
    foreach ($dists as $d) {
        $pdf->AddPage();
        $pdf->DrawScoreField($m, $m, $pageW - 2 * $m, $pageH - 2 * $m, $d, $card, 0, 1);
    }
} else {
    // Target archery, the core's personal layout: up to three distances side by side on a
    // landscape page, four on a portrait page in two rows; beyond, four more on the next page.
    $head = $pdf->PrintFullHeader ? 10 : 0;
    $tens = $pdf->NoTensOnlyX ? 7 : 0;
    foreach (array_chunk($dists, 4) as $page) {
        $n = count($page);
        $origins = [];
        if ($n <= 2) {
            $x = 3 * $m;
            $h = $pageW - 2 * $m - $tens - $head;
            $w = ($pageH - 3 * $x) / 2;
            $origins = [[$x, $m], [2 * $x + $w, $m]];
        } elseif ($n === 3) {
            $h = $pageW - 2 * $m - $head;
            $w = ($pageH - 4 * $m) / 3;
            $origins = [[$m, $m], [2 * $m + $w, $m], [3 * $m + 2 * $w, $m]];
        } else {
            $w = ($pageW - 3 * $m) / 2;
            $h = ($pageH - 3 * $m - $tens) / 2;
            $x2 = 2 * $m + $w;
            $y2 = 2 * $m + $h - ($head ? $head + 5 : 0);
            $origins = [[$m, $m], [$x2, $m], [$m, $y2], [$x2, $y2]];
        }
        $pdf->AddPage($n <= 3 ? 'L' : 'P');
        foreach ($page as $i => $d) $pdf->DrawScoreNew($origins[$i][0], $origins[$i][1], $w, $h, $d, $card);
    }
}
$pdf->Output('scorecard-' . $enId . '.pdf', 'I');
