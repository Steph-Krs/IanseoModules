<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Invitation (booking/lib/mandate.php): dates of the registration by departure, one or two kinds of
 * target butts, and the printout of the shots out of the events in the documents.
 */
final class InvitationTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/mandate.php')));
    }

    private function dates(int $tour): ?array
    {
        $last = TestDb::value("SELECT ToWhenTo FROM Tournament WHERE ToId = $tour");
        bk_session_rules($tour, true);
        return bk_mandate_reg_dates($tour, bk_comp_config($tour), bk_comp_sessions($tour), $last);
    }

    private function rule(int $tour, int $session, string $set): void
    {
        TestDb::exec("INSERT INTO BookingSessionRules SET BdTournament = $tour, BdSession = $session, $set");
    }

    public function testOpeningsLeftOutOncePast(): void
    {
        $tour = Fixtures::competition(2, '+30 days');
        Fixtures::booking($tour, 3);
        $past = date('Y-m-d H:i:s', strtotime('-5 days'));
        $this->rule($tour, 1, "BdState = 1, BdOpenFrom = '$past'");
        $this->rule($tour, 2, "BdState = 1, BdOpenFrom = '$past'");
        $this->assertSame(array('to', 'mod', 'cancel'), array_keys($this->dates($tour)['cols']));

        $soon = date('Y-m-d', strtotime('+5 days'));
        TestDb::exec("UPDATE BookingSessionRules SET BdOpenFrom = '$soon 06:00:00' WHERE BdTournament = $tour AND BdSession = 2");
        $d = $this->dates($tour);
        $this->assertSame(array('from', 'to', 'mod', 'cancel'), array_keys($d['cols']));
        $this->assertSame(bk_t('MnDatesOpened'), $d['rows'][0]['cells']['from']);
        $this->assertSame(date('d/m/Y', strtotime($soon)), $d['rows'][1]['cells']['from'][0]);
    }

    public function testClosedAndWaitingDepartures(): void
    {
        $tour = Fixtures::competition(2, '+30 days');
        Fixtures::booking($tour, 3);
        $this->rule($tour, 1, 'BdState = 0');
        $this->rule($tour, 2, 'BdState = 2, BdAfterSes = 1');
        $rows = $this->dates($tour)['rows'];
        $this->assertSame(bk_t('SesStClosed'), $rows[0]['note']);
        $this->assertSame(bk_t('AcSesAfterFull', 1), $rows[1]['cells']['from']);
    }

    public function testNoTableOnceOver(): void
    {
        $tour = Fixtures::competition(1, '-10 days');
        Fixtures::booking($tour, 3);
        $this->assertNull($this->dates($tour));
    }

    public function testOneOrTwoKindsOfButts(): void
    {
        $this->assertSame(array('foam', 'straw'), bk_butt_list('foam', 'straw'));
        $this->assertSame(array('straw'), bk_butt_list('', 'straw'));
        $this->assertSame(array('straw'), bk_butt_list('straw', 'straw'));
        $this->assertSame(array(), bk_butt_list('unknown', ''));
        // An invitation saved before the second list existed.
        $this->assertSame(array('foam'), bk_butt_of((object) array('BcMandate' => '{"butts":"foam"}')));
        $this->assertSame(0, substr_count(bk_butt_icons(array('foam')), 'clip-path'));
        $this->assertSame(2, substr_count(bk_butt_icons(array('foam', 'straw')), 'clip-path'));
    }

    public function testOtherShotsOnlyWhenThereAreSome(): void
    {
        $tour = Fixtures::competition(1, '-2 days');
        TestDb::exec("UPDATE Tournament SET ToLocRule = 'FR' WHERE ToId = $tour");
        $id = Fixtures::archer($tour, 1, 1, 'A');
        TestDb::exec("UPDATE Entries SET EnIndClEvent = 1, EnIndFEvent = 1, EnStatus = 0 WHERE EnId = $id");
        TestDb::exec("UPDATE Qualifications SET QuScore = 500, QuHits = 60 WHERE QuId = $id");
        $this->assertFalse(bk_has_other_shots($tour));
        TestDb::exec("UPDATE Entries SET EnIndFEvent = 0 WHERE EnId = $id");
        $this->assertTrue(bk_has_other_shots($tour));
    }
}
