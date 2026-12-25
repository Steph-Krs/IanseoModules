<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Competitions brought back from a results file (IMPORT_FFTA module) in the archer's statistics:
 * the federation record the archer imported goes first, a competition run on this server does not
 * give way (booking/lib/stats.php, bk_stats_record_first).
 */
final class ResultsFileTest extends AuthTestCase
{
    private const LIC = '9400001R';

    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/stats.php')));
    }

    /** An official competition where the archer shot these scores, one per departure. */
    private function shoot(string $from, bool $file, int ...$scores): int
    {
        $tour = Fixtures::competition(count($scores), $from);
        Fixtures::booking($tour);
        bk_official_save($tour, '1');
        TestDb::exec("UPDATE Tournament SET ToMaxDistScore = 300 WHERE ToId = $tour");
        TestDb::exec("UPDATE TargetFaces SET TfT1 = 1, TfW1 = 40, TfT2 = 1, TfW2 = 40 WHERE TfTournament = $tour");
        TestDb::exec("INSERT INTO TournamentDistances SET TdClasses = '%', TdType = 6, TdTournament = $tour, Td1 = '18m-1', Td2 = '18m-2', TdDist1 = 18, TdDist2 = 18");
        foreach ($scores as $i => $score) {
            $en = Fixtures::archer($tour, $i + 1, 1, 'A', array('licence' => self::LIC));
            $one = intdiv($score, 2);
            TestDb::exec("UPDATE Qualifications SET QuScore = $score, QuHits = 60, QuD1Score = $one, QuD1Hits = 30, QuD2Score = " . ($score - $one) . ", QuD2Hits = 30 WHERE QuId = $en");
        }
        if ($file) TestDb::exec("INSERT INTO ModulesParameters SET MpModule = 'IMPORT_FFTA', MpParameter = 'Source', MpTournament = $tour, MpValue = 'txt'");
        return $tour;
    }

    /** A line of the federation record: 18 m, 40 cm face. */
    private function record(string $day, int $score): void
    {
        TestDb::exec("INSERT INTO BookingPalmares SET BpLicence = '" . self::LIC . "', BpSeason = " . date('Y', strtotime($day)) . ", BpDiscipline = 'Tir Salle',
            BpCategory = 'Senior 1 Homme Classique 2026', BpDate = '" . date('Y-m-d', strtotime($day)) . "', BpEvent = 'Record $score', BpRank = 1, BpScore = $score, BpOfficial = 1, BpCounted = 1, BpScratch = 0, BpImported = NOW()");
    }

    /** Rounds as "source score", in the order of the page. */
    private function rounds(): array
    {
        list($here, $record) = bk_stats_base_rounds(self::LIC);
        return array_map(function ($r) { return $r['src'] . ' ' . $r['score']; }, array_merge($here, $record));
    }

    public function testWithoutRecordTheFileCounts(): void
    {
        $this->shoot('-30 days', true, 540);
        $this->assertSame(array('local 540'), $this->rounds());
    }

    public function testRecordReplacesTheFile(): void
    {
        $this->shoot('-30 days', true, 540);
        $this->record('-30 days', 540);
        $this->assertSame(array('pal 540'), $this->rounds());
    }

    public function testRecordWithAnotherScoreReplacesTheFile(): void
    {
        $this->shoot('-30 days', true, 540);
        $this->record('-29 days', 541);
        $this->assertSame(array('pal 541'), $this->rounds());
    }

    public function testCompetitionRunHereKeepsItsPlace(): void
    {
        $this->shoot('-30 days', false, 540);
        $this->record('-30 days', 540);
        $this->assertSame(array('local 540'), $this->rounds());
    }

    public function testRoundsTheRecordDoesNotHaveStay(): void
    {
        $this->shoot('-30 days', true, 540, 551);
        $this->shoot('-10 days', true, 530);
        $this->record('-30 days', 551);
        $this->assertSame(array('local 540', 'local 530', 'pal 551'), $this->rounds());
    }

    public function testRecordOfACompetitionRunHereReplacesNothing(): void
    {
        $this->shoot('-30 days', false, 540);
        $this->shoot('-30 days', true, 551);
        $this->record('-30 days', 540);
        $this->assertSame(array('local 540', 'local 551'), $this->rounds());
    }

    public function testPreviewOfTheRecordLeavesTheFileOut(): void
    {
        $this->shoot('-30 days', true, 540);
        $this->shoot('-10 days', false, 530);
        $this->assertCount(2, bk_stats_local_rounds(self::LIC));
        $this->assertSame(array(530), array_column(bk_stats_local_rounds(self::LIC, true), 'score'));
    }
}
