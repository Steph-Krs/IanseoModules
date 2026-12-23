<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Official competitions (booking/lib/ffta-event.php): the FFTA calendar decides for those it knows,
 * the organiser for the others (not official unless chosen), and only the official ones count in the
 * archers' statistics (booking/lib/stats.php).
 */
final class OfficialCompetitionTest extends AuthTestCase
{
    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('booking/lib/stats.php')));
    }

    private function calendar(int $tour, string $discipline, string $format): void
    {
        static $id = 90000;
        $id++;
        TestDb::exec("INSERT INTO FftaEvents SET FeId = $id, FeCode = (SELECT ToCode FROM Tournament WHERE ToId = $tour),
            FeDiscipline = " . TestDb::quote($discipline) . ", FeFormat = " . TestDb::quote($format));
    }

    public function testNotOfficialUnlessChosen(): void
    {
        $tour = Fixtures::competition(1, '-10 days');
        $this->assertSame(array('on' => false, 'locked' => false), bk_official_state($tour));
        bk_official_save($tour, '1');
        $this->assertSame(array('on' => true, 'locked' => false), bk_official_state($tour));
        bk_official_save($tour, '0');
        $this->assertSame(array('on' => false, 'locked' => false), bk_official_state($tour));
    }

    public function testCalendarDecides(): void
    {
        foreach (array(
            array('Tir à 18m', '2X18M', true),
            array('Loisirs Débutant', 'Rencontre jeunes débutants', false),
            array('Tir Beursault', 'Loisir Beursault', false),
        ) as list($disc, $format, $official)) {
            $tour = Fixtures::competition(1, '-10 days');
            $this->calendar($tour, $disc, $format);
            // What is posted changes nothing, and what the calendar says is what is stored.
            bk_official_save($tour, $official ? '0' : '1');
            $this->assertSame(array('on' => $official, 'locked' => true), bk_official_state($tour), $disc);
            $this->assertSame($official ? 1 : 0, (int) TestDb::value("SELECT BcOfficial FROM BookingCompetitions WHERE BcTournament = $tour"));
        }
    }

    public function testStatisticsReadOfficialCompetitionsOnly(): void
    {
        $lic = '9300001K';
        $own = Fixtures::competition(1, '-30 days');
        $cal = Fixtures::competition(1, '-20 days');
        $fun = Fixtures::competition(1, '-10 days');
        $this->calendar($cal, 'Tir à 18m', '2X18M');
        $this->calendar($fun, 'Loisirs Confirmé', 'Autre');
        foreach (array($own, $cal, $fun) as $t) {
            Fixtures::booking($t);
            Fixtures::archer($t, 1, 1, 'A', array('licence' => $lic));
        }
        $tours = function () use ($lic) {
            return array_map(function ($r) { return (int) $r->ToId; }, bk_stats_entries($lic));
        };
        $this->assertSame(array($cal), $tours());
        bk_official_save($own, '1');
        $this->assertSame(array($own, $cal), $tours());
    }
}
