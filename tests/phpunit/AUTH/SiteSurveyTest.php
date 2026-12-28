<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Satisfaction survey, part on the online registration (booking/lib/site-survey.php): one opinion
 * per archer and per season, kept apart from the competition, anonymous once it can no longer change.
 */
final class SiteSurveyTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/survey.php', 'booking/lib/transfer.php')));
    }

    /** A competition over since 5 days, and its ranked archer. */
    private function survey(string $licence): object
    {
        $tour = Fixtures::competition(1, '-6 days');
        Fixtures::booking($tour, 2);
        $id = Fixtures::archer($tour, 1, 1, 'A', array('licence' => $licence));
        TestDb::exec("UPDATE Qualifications SET QuScore = 500 WHERE QuId = $id");
        $acc = bk_survey_access($tour, $licence);
        $this->assertTrue($acc['ok'], $acc['reason']);
        return $acc['comp'];
    }

    public function testOneOpinionPerSeasonApartFromTheCompetition(): void
    {
        $comp = $this->survey('9000001A');
        $this->assertTrue(bk_site_access($comp, '9000001A')['ok']);
        $this->assertSame('empty', bk_site_save($comp, '9000001A', array('BzLogin' => 7, 'BzDevice' => 'fax')));
        $this->assertSame('saved', bk_site_save($comp, '9000001A', array('BzLogin' => 4, 'BzDevice' => 'phone')));

        $other = $this->survey('9000001A');
        $this->assertSame('4', (string) bk_site_access($other, '9000001A')['answer']->BzLogin);
        $this->assertSame('saved', bk_site_save($other, '9000001A', array('BzLogin' => 2, 'BzView' => 'map')));
        $this->assertSame(1, (int) TestDb::value('SELECT COUNT(*) FROM BookingSiteSurveys'));
        $this->assertSame(0, (int) TestDb::value('SELECT COUNT(*) FROM BookingSurveys'));

        $month = date('Y-m', strtotime('-5 days'));
        $this->assertSame(array($month => array(intval($comp->Season), 1)), bk_site_months());
        $this->assertSame(0, bk_site_results('2001-01', '2001-12')['answers']);
        $res = bk_site_results($month, $month);
        $this->assertSame(1, $res['answers']);
        $this->assertSame(2.0, $res['q']['BzLogin']['avg']);
        $this->assertSame(1, $res['choices']['BzView']['opt']['map']);
        $this->assertSame(0, $res['choices']['BzDevice']['n']);
    }

    public function testAnonymousThenNoSecondOpinion(): void
    {
        $comp = $this->survey('9000002B');
        bk_site_save($comp, '9000002B', array('BzOverall' => 5));
        bk_survey_anonymise();
        $this->assertSame('9000002B', TestDb::value('SELECT BzLicence FROM BookingSiteSurveys'), 'can still be changed');

        TestDb::exec('UPDATE BookingSiteSurveys SET BzClose = DATE_SUB(UTC_DATE(), INTERVAL 5 DAY)');
        bk_survey_anonymise();
        // bytes: ASCII mark and ASCII date
        $this->assertSame('#', substr((string) TestDb::value('SELECT BzLicence FROM BookingSiteSurveys'), 0, 1));
        $this->assertSame('01', substr((string) TestDb::value('SELECT BzClose FROM BookingSiteSurveys'), -2));
        $this->assertFalse(bk_site_access($comp, '9000002B')['ok']);
        $this->assertTrue(bk_site_access($comp, '9000003C')['ok']);
    }

    public function testComparedWithThePeriodJustBefore(): void
    {
        $this->assertSame(array('2025-09', '2026-08'), bk_site_season_span(2026));
        $this->assertSame(array('2024-09', '2025-08'), bk_site_span_before('2025-09', '2026-08'));
        $this->assertSame(array('2025-11', '2025-12'), bk_site_span_before('2026-01', '2026-02'));
    }

    public function testExportNamesNobody(): void
    {
        $comp = $this->survey('9000005E');
        bk_survey_save($comp->ToId, '9000005E', array('BqWelcome' => 3, 'BqCompIdeas' => 'More butts'));
        $tables = bk_xfer_export($comp->ToId)['tables'];
        $this->assertArrayNotHasKey('BookingSurveyVoters', $tables);
        $row = array_combine($tables['BookingSurveys']['cols'], $tables['BookingSurveys']['rows'][0]);
        $this->assertSame('#' . $row['BqId'], $row['BqLicence']);
        $this->assertNull($row['BqUpdated']);
        $this->assertSame('More butts', $row['BqCompIdeas']);
        $this->assertSame('9000005E', TestDb::value('SELECT BqLicence FROM BookingSurveys'), 'the server keeps it while open');
    }

    public function testSeasonStartsInSeptember(): void
    {
        $comp = $this->survey('9000004D');
        TestDb::exec("UPDATE Tournament SET ToWhenTo = '2026-08-31' WHERE ToId = " . intval($comp->ToId));
        $this->assertSame(2026, intval(bk_survey_access($comp->ToId, '')['comp']->Season));
        TestDb::exec("UPDATE Tournament SET ToWhenTo = '2026-09-01' WHERE ToId = " . intval($comp->ToId));
        $this->assertSame(2027, intval(bk_survey_access($comp->ToId, '')['comp']->Season));
    }
}
