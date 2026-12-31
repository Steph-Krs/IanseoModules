<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * A competition moved to other days (booking/lib/postpone.php): every planned date by the same
 * number of days, its registrations and the other competitions left alone.
 */
final class PostponeTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/competition.php', 'booking/lib/sessionrules.php',
            'booking/lib/postpone.php')));
    }

    /** Two departures, a programme on two consecutive days at the same time, a match and its warm-up. */
    private function competition(): int
    {
        $tour = Fixtures::competition(2, '+30 days');
        Fixtures::booking($tour, 3);
        $day = $this->day($tour);
        $next = date('Y-m-d', strtotime("$day +1 day"));
        TestDb::exec("UPDATE Tournament SET ToWhenTo = '$next', ToLocRule = '' WHERE ToId = $tour");
        foreach (array($day, $next) as $n => $d) {
            $ses = $n + 1;
            foreach (array(1 => '09:00:00', 2 => '10:30:00') as $dist => $start) {
                TestDb::exec("INSERT INTO DistanceInformation SET DiTournament = $tour, DiSession = $ses, DiDistance = $dist, DiType = 'Q',
                    DiEnds = 10, DiArrows = 3, DiDay = '$d', DiStart = '$start', DiWarmStart = '08:30:00'");
            }
            TestDb::exec("INSERT INTO Scheduler SET SchTournament = $tour, SchDay = '$d', SchStart = '08:00:00', SchOrder = 1, SchDuration = 30,
                SchTitle = 'T', SchSubTitle = '', SchText = '', SchTargets = '', SchLink = '', SchLocation = ''");
            TestDb::exec("INSERT INTO FinWarmup SET FwTournament = $tour, FwEvent = 'E', FwTeamEvent = 0, FwDay = '$d', FwTime = '13:00:00',
                FwDuration = 30, FwMatchTime = '13:30:00', FwTargets = '', FwOptions = ''");
        }
        TestDb::exec("INSERT INTO FinSchedule SET FSTournament = $tour, FSEvent = 'E', FSTeamEvent = 0, FSMatchNo = 0, FSScheduledDate = '$next', FSScheduledTime = '13:30:00'");
        return $tour;
    }

    private function day(int $tour): string
    {
        return mb_substr((string) TestDb::value("SELECT ToWhenFrom FROM Tournament WHERE ToId = $tour"), 0, 10);
    }

    /** Every planned date of the competition, one string. */
    private function dates(int $tour): string
    {
        $out = array();
        foreach (array("SELECT CONCAT(ToWhenFrom, '/', ToWhenTo) FROM Tournament WHERE ToId = $tour",
            "SELECT GROUP_CONCAT(CONCAT(DiSession, ':', DiDay, ' ', DiStart) ORDER BY DiSession, DiDistance) FROM DistanceInformation WHERE DiTournament = $tour",
            "SELECT GROUP_CONCAT(CONCAT(SchDay, ' ', SchStart) ORDER BY SchDay) FROM Scheduler WHERE SchTournament = $tour",
            "SELECT GROUP_CONCAT(CONCAT(FwDay, ' ', FwTime) ORDER BY FwDay) FROM FinWarmup WHERE FwTournament = $tour",
            "SELECT GROUP_CONCAT(CONCAT(FSScheduledDate, ' ', FSScheduledTime)) FROM FinSchedule WHERE FSTournament = $tour") as $sql) {
            $out[] = (string) TestDb::value($sql);
        }
        return implode(' | ', $out);
    }

    private function move(int $tour, string $day, array $post = array()): array
    {
        $st = bk_pp_state($tour);
        list($in, $errors) = bk_pp_read($tour, $st, array('from' => $day) + $post);
        if ($errors) return $errors;
        bk_pp_apply($tour, $st, $in);
        return array();
    }

    public function testEveryDateMovesAndComesBack(): void
    {
        $tour = $this->competition();
        $other = $this->competition();
        $day = $this->day($tour);
        $before = $this->dates($tour);
        $this->assertStringContainsString("1:$day 09:00:00,1:$day 10:30:00,2:", $before);
        $untouched = $this->dates($other);
        foreach (array(1, 45) as $n) {   // one day: the programme of the two days would meet on the way
            $new = date('Y-m-d', strtotime("$day +$n days"));
            $this->assertSame(array(), $this->move($tour, $new));
            $expected = preg_replace_callback('/\d{4}-\d{2}-\d{2}/', function ($m) use ($n) {
                return $m[0] < '1000' ? $m[0] : date('Y-m-d', strtotime("$m[0] +$n days"));
            }, $before);
            $this->assertSame($expected, $this->dates($tour));
            $this->assertSame(array(), $this->move($tour, $day));
            $this->assertSame($before, $this->dates($tour));
        }
        $this->assertSame($untouched, $this->dates($other));
    }

    public function testLimitsFollowAnOpeningPastStays(): void
    {
        $tour = $this->competition();
        $day = $this->day($tour);
        $open = date('Y-m-d 08:00:00', strtotime('-5 days'));
        $close = date('Y-m-d 20:00:00', strtotime("$day -3 days"));
        bk_session_rules_save($tour, array(1 => array('state' => 1, 'after' => 0, 'from' => $open, 'to' => $close, 'auto_after' => 1)));
        $this->assertSame(array(), $this->move($tour, date('Y-m-d', strtotime("$day +7 days"))));
        $r = bk_session_rules($tour, true)[1];
        $this->assertSame(array($open, date('Y-m-d H:i:s', strtotime("$close +7 days")), null), array($r->BdOpenFrom, $r->BdOpenTo, $r->BdCancelUntil));
    }

    public function testRefusesADepartureOutsideTheNewDays(): void
    {
        $tour = $this->competition();
        $day = $this->day($tour);
        $before = $this->dates($tour);
        $this->assertCount(1, $this->move($tour, date('Y-m-d', strtotime("$day +7 days")), array('ses' => array(1 => $day . 'T09:00'))));
        $this->assertCount(1, $this->move($tour, date('Y-m-d', strtotime('-1 day'))));
        $this->assertSame($before, $this->dates($tour));
    }

    /** Told to the archers registered before a change, with the days they knew; never to the others. */
    public function testArchersAreToldTheDaysTheyKnew(): void
    {
        $tour = $this->competition();
        $day = $this->day($tour);
        $end = date('Y-m-d', strtotime("$day +1 day"));
        $row = function (string $created, string $role = 'SELF') use ($tour) {
            return (object) (array('BrCreated' => $created, 'BrByRole' => $role) + (array) TestDb::row("SELECT BcMoved, ToWhenFrom, ToWhenTo
                FROM Tournament INNER JOIN BookingCompetitions ON BcTournament = ToId WHERE ToId = $tour"));
        };
        $before = date('Y-m-d H:i:s', strtotime('-2 days'));
        $after = date('Y-m-d H:i:s', strtotime('+2 days'));
        $this->assertNull(bk_pp_was($row($before)));

        $this->assertSame(array(), $this->move($tour, date('Y-m-d', strtotime("$day +7 days"))));
        $was = bk_pp_was($row($before));
        $this->assertSame(array($day, $end), array($was['from'], $was['to']));
        $this->assertNull(bk_pp_was($row($after)));
        // An entry of the organiser has no date of its own: always told.
        $this->assertSame($day, bk_pp_was($row($after, 'IMPORT'))['from']);

        // Moved twice: the first days for the first archers, then nothing once back on them.
        TestDb::exec("UPDATE BookingCompetitions SET BcMoved = REPLACE(BcMoved, '\"at\":\"', '\"at\":\"2000-01-01 00:00:00\",\"x\":\"') WHERE BcTournament = $tour");
        $this->assertSame(array(), $this->move($tour, date('Y-m-d', strtotime("$day +14 days"))));
        $this->assertSame($day, bk_pp_was($row('1999-12-31 00:00:00'))['from']);
        $this->assertSame(date('Y-m-d', strtotime("$day +7 days")), bk_pp_was($row($before))['from']);
        $this->assertSame(array(), $this->move($tour, $day));
        $this->assertNull(bk_pp_was($row('1999-12-31 00:00:00')));
    }

    /** French rules: from September the age bounds carry one year less; 1 and 127 never move. */
    public function testAgeBoundsFollowTheSeason(): void
    {
        $tour = $this->competition();
        $year = (int) date('Y') + 1;
        TestDb::exec("UPDATE Tournament SET ToLocRule = 'FR', ToWhenFrom = '$year-06-01', ToWhenTo = '$year-06-02' WHERE ToId = $tour");
        TestDb::exec("UPDATE DistanceInformation SET DiDay = '$year-06-01' WHERE DiTournament = $tour AND DiDay > 0");
        TestDb::exec("UPDATE Classes SET ClAgeFrom = 21, ClAgeTo = 127 WHERE ClTournament = $tour");
        $this->assertSame(array(), $this->move($tour, "$year-09-10"));
        $this->assertSame('20-127', (string) TestDb::value("SELECT CONCAT(ClAgeFrom, '-', ClAgeTo) FROM Classes WHERE ClTournament = $tour LIMIT 1"));
        $this->assertSame(array(), $this->move($tour, "$year-06-01"));
        $this->assertSame('21-127', (string) TestDb::value("SELECT CONCAT(ClAgeFrom, '-', ClAgeTo) FROM Classes WHERE ClTournament = $tour LIMIT 1"));
    }
}
