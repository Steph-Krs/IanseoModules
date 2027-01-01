<?php
/**
 * lib/doc-pdf.php — the official ianseo printouts offered to the archers, with their title rows in
 * the colour of the invitation instead of grey.
 *
 * The core draws everything: its data functions, its PDF classes and its chunks (PdfChunkLoader,
 * so the French versions apply too). The classes below only change the default FILL colour, which
 * is the background of the title rows. No file of the core is modified or copied.
 *
 * Text, lines and layout stay those of the core: the fill must therefore suit BLACK text, which is
 * what bk_ct_band() (lib/comptheme.php) guarantees.
 */

require_once 'Common/pdf/ResultPDF.inc.php';
require_once 'Common/Fun_FormatText.inc.php';
require_once 'Common/OrisFunctions.php';
require_once 'Common/pdf/PdfChunkLoader.php';

trait BkTintedFill
{
    protected $bkTint = '';

    /** $tint: '#rrggbb', '' = the grey of the core. $args: those of the core's class. */
    public function __construct($tint, ...$args)
    {
        // Before the parent: it sets the default colours, and may already open the first page.
        $this->bkTint = preg_match('/^#[0-9a-f]{6}$/', (string) $tint) ? $tint : '';
        parent::__construct(...$args);
    }

    public function SetDefaultColor()
    {
        parent::SetDefaultColor();
        if ($this->bkTint === '') return;
        list($r, $g, $b) = sscanf($this->bkTint, '#%2x%2x%2x');
        $this->SetFillColor($r, $g, $b);
    }
}

class BkResultPdf extends ResultPDF { use BkTintedFill; }

/**
 * Draws one document ('draw' key of bk_doc_defs) and returns its PDF, not sent yet. Runs in the
 * limited context of bk_doc_relay(): open competition, options in $_REQUEST.
 * $PdfData, $rankData, $pdf and $isCompleteResultBook are the names the core's chunks expect.
 */
function bk_doc_draw($doc, $tint)
{
    global $CFG;
    $root = $CFG->DOCUMENT_PATH;

    switch ($doc) {
        case 'program':       // Scheduler/PrnScheduler.php, which would also erase the organiser's page breaks
            require_once 'Common/Lib/Fun_Scheduler.php';
            require_once 'Common/Lib/Fun_Modules.php';
            $schedule = new Scheduler();
            $schedule->Finalists = true;
            $breaks = (string) getModuleParameter('Schedule', 'PageBreaks', '');
            if ($breaks !== '') $schedule->PageBreaks = explode(',', $breaks);
            // Same preparation as Scheduler::getSchedulePDF() when it creates the document itself.
            // OrisPDF.inc.php forces English on all the printouts of the request unless their
            // language is set already: it is loaded here only, after the Scheduler, which sets it.
            require_once 'Common/pdf/OrisPDF.inc.php';
            $pdf = new class($tint, 'C08', 'Schedule') extends OrisPDF { use BkTintedFill; };
            $pdf->startPageGroup();
            $schedule->getSchedulePDF($pdf);
            return $pdf;

        case 'fop':           // Scheduler/index.php?fop=1, every day and every place
            require_once 'Common/Lib/Fun_Scheduler.php';
            require_once 'Common/Lib/Fun_Modules.php';
            return (new Scheduler())->FOP(false);

        case 'participants':          // Partecipants/PrnCountry.php
            $PdfData = getStartListByCountries(false, false, false);
            $pdf = new BkResultPdf($tint, $PdfData->Description);
            require PdfChunkLoader('Country.inc.php');
            return $pdf;

        case 'participants_target':   // Partecipants/PrnSession.php
            $PdfData = getStartList();
            $pdf = new BkResultPdf($tint, $PdfData->Description);
            require PdfChunkLoader('StartList.inc.php');
            return $pdf;

        case 'pools':                 // Modules/RoundRobin/PdfRobin.php
            $options = array('team' => $_REQUEST['team'],
                'includeTeamRank' => in_array($_SESSION['TourLocSubRule'], array('SetFRD12023', 'SetFRD12026'), true));
            if (!empty($_REQUEST['Event'])) $options['events'] = $_REQUEST['Event'];
            $PdfData = getRobin($options, false, true, true, true);
            $rankData = $PdfData->rankData;
            $pdf = new BkResultPdf($tint, get_text('ResultsRobin', 'Tournament'));
            require PdfChunkLoader('RobinResults.inc.php');
            return $pdf;
    }

    // The other documents are put together by the core from pages that accept a PDF already open.
    $isCompleteResultBook = true;
    switch ($doc) {
        case 'qualifications':        // Qualification/PrnCompleteAbs.php
            $pdf = new BkResultPdf($tint, get_text('ResultClass', 'Tournament'));
            include $root . 'Qualification/PrnIndividualAbs.php';
            $pdf->SetXY(10, $pdf->GetY() + 5);
            include $root . 'Qualification/PrnTeamAbs.php';
            $pdf->DrawShootOffLegend();
            return $pdf;

        case 'other_shots':           // same title as the page itself
            $pdf = new BkResultPdf($tint, get_text('ResultIndClass', 'Tournament') . ' - Autres Tirs');
            include $root . 'Modules/Sets/FR/Modules/AutresTirs/PrnAutresTirs.php';
            return $pdf;

        default:                      // Final/Individual/PrnIndividual.php, Final/Team/PrnTeam.php
            $dir = $root . 'Final/' . ($doc === 'duels_team' ? 'Team/' : 'Individual/');
            $pdf = new BkResultPdf($tint, get_text('BrakRank'));
            include $dir . 'PrnBracket.php';
            $pdf->AddPage();
            include $dir . 'PrnRanking.php';
            return $pdf;
    }
}
