<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * State of a departure (booking/lib/sessionrules.php): following its dates, or locked by the
 * organiser — then the archers can neither register, change nor cancel, whatever the dates.
 */
final class SessionStateTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/competition.php', 'booking/lib/sessionrules.php',
            'booking/lib/registration.php', 'booking/lib/modify.php')));
    }

    private function competition(): int
    {
        $tour = Fixtures::competition(2, '+30 days');
        Fixtures::booking($tour, 3);
        return $tour;
    }

    private function save(int $tour, string $state, string $from = ''): void
    {
        list($s, $after) = bk_session_state_parse($state);
        bk_session_rules_save($tour, array(1 => array('state' => $s, 'after' => $after, 'from' => $from, 'auto_after' => 1)));
    }

    public function testFollowsItsDatesByDefault(): void
    {
        $tour = $this->competition();
        $this->assertSame(array('1', '1'), array_map(function ($st) { return bk_session_state_key($st['state'], $st['after']); },
            array_values(bk_session_states($tour, bk_comp_config($tour)))));
        $soon = date('Y-m-d H:i:00', strtotime('+5 days'));
        $this->save($tour, '1', $soon);
        $st = bk_session_states($tour, bk_comp_config($tour))[1];
        $this->assertSame(array(false, 'soon', $soon), array($st['open'], $st['why'], $st['fromAll']));
    }

    public function testAnEarlyOpeningIsNotAnOpeningToEveryone(): void
    {
        $tour = $this->competition();
        $soon = date('Y-m-d H:i:00', strtotime('+5 days'));
        $this->save($tour, '1', $soon);
        TestDb::exec("UPDATE BookingCompetitions SET BcEarlyFrom = '" . date('Y-m-d H:i:00', strtotime('-5 days')) . "' WHERE BcTournament = $tour");
        $st = bk_session_states($tour, bk_comp_config($tour))[1];
        $this->assertTrue($st['open']);
        $this->assertSame($soon, $st['fromAll']);
    }

    public function testLockedOverridesTheDates(): void
    {
        $tour = $this->competition();
        $w = bk_change_window($tour, bk_comp_config($tour), 1);
        $this->assertSame(array(true, true, false), array($w['modify']['ok'], $w['cancel']['ok'], $w['locked']));
        $this->save($tour, '0');
        $w = bk_change_window($tour, bk_comp_config($tour), 1);
        $this->assertSame(array(false, false, true), array($w['modify']['ok'], $w['cancel']['ok'], $w['locked']));
        $this->assertSame('closed', bk_session_states($tour, bk_comp_config($tour))[1]['why']);
        // The other departure is not concerned.
        $this->assertTrue(bk_change_window($tour, bk_comp_config($tour), 2)['cancel']['ok']);
    }

    public function testLockedRegistrationIsKept(): void
    {
        $tour = $this->competition();
        $id = Fixtures::archer($tour, 1, 1, 'A', array('licence' => '9400001L'));
        TestDb::exec("INSERT INTO BookingRegistrations SET BrTournament = $tour, BrEnId = $id, BrLicence = '9400001L', BrArcher = 0, BrByRole = 'ARCHER'");
        $this->save($tour, '0');
        $r = bk_unregister($id, 0, '9400001L');
        $this->assertSame(array(false, bk_t('RgDepLocked')), array($r['ok'], $r['msg']));
        $this->assertSame(1, (int) TestDb::value("SELECT COUNT(*) FROM Entries WHERE EnId = $id"));
    }
}
