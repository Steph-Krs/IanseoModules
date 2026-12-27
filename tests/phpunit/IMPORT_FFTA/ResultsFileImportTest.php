<?php
/**
 * Import of an FFTA results file (IMPORT_FFTA module): reading, brackets worked out without the
 * opponents, event of the calendar, and the competition created by the core's own rules.
 * Invented archers only.
 */
final class ResultsFileImportTest extends IanseoTestCase
{
    /** Winners of the eight-archer bracket below, by round: ranks, best first. */
    private const WINNERS = array(3 => array(1, 5, 3, 2), 4 => array(5, 2), 5 => array(3), 6 => array(2));
    private const FINAL = array(1 => 4, 2 => 1, 3 => 3, 4 => 5, 5 => 2, 6 => 6, 7 => 7, 8 => 8);

    public static function setUpBeforeClass(): void
    {
        self::loadModule('IMPORT_FFTA', array('lib/lang.php', 'lib/rights.php', 'lib/model.php', 'lib/txt.php', 'lib/zip.php', 'lib/resultarc.php', 'lib/bracket.php', 'lib/review.php', 'lib/build.php'));
    }

    /** A line of the file; $set gives columns by number. */
    private static function line(int $n, array $set = array()): string
    {
        $f = array_replace(array_fill(0, 52, ''), array(0 => 'S', 1 => 'S', 2 => 'I', 3 => sprintf('990%04dZ', $n), 4 => 'ESSAI' . $n, 5 => 'Zoé', 6 => 'S1', 7 => 'S1', 8 => 'H', 9 => 'CL',
            11 => 'ESSAIVILLE', 12 => '9999999', 13 => 580 - $n, 14 => 0, 15 => 20, 16 => 10, 17 => 18, 18 => 40, 19 => '20/12/2025', 20 => 'Essaiville', 21 => $n, 22 => 290, 23 => 290 - $n,
            47 => $n, 48 => 1, 50 => 1, 51 => 1), $set);
        return implode("\t", $f);
    }

    /** The bracket of eight archers, opponents left out as Result'Arc does. */
    private static function bracket(array $flip = array()): string
    {
        $play = array(3 => range(1, 8), 4 => self::WINNERS[3], 5 => array(1, 3), 6 => self::WINNERS[4]);
        $out = array("VERSION :\t10.03");
        foreach (range(1, 8) as $n) {
            $set = array(47 => self::FINAL[$n]);
            if (self::FINAL[$n] === 5) $set[47] = 5;
            foreach ($play as $round => $in) {
                if (!in_array($n, $in, true)) continue;
                $won = in_array($n, self::WINNERS[$round], true) !== isset($flip["$round:$n"]);
                $set[26 + 3 * $round] = $won ? 6 : 2;
                $set[27 + 3 * $round] = $won ? 1 : 0;
            }
            $out[] = self::line($n, $set);
        }
        return implode("\r\n", $out);
    }

    /** The competition of a file, as the page's endpoint reads it. */
    private static function read(string $raw): array
    {
        return ifa_gather(array(array('name' => 'AS9999999.TXT', 'raw' => $raw, 'error' => '')), array(array(0, 0)));
    }

    public function testReadingAFile(): void
    {
        $c = ifa_txt_parse(mb_convert_encoding(self::bracket(), 'Windows-1252', 'UTF-8'), 'AS9999999 (2).TXT');
        $this->assertArrayNotHasKey('error', $c);
        $this->assertSame(array('S', '2025-12-20', 'Essaiville', '9999999', "Result'Arc 10.03", true),
            array($c['disc'], $c['date'], $c['venue'], $c['organiser'], $c['soft'], $c['flags']));
        $this->assertCount(8, $c['rows']);
        $this->assertSame(array('9900001Z', 'Zoé', 579, 18, 40, 1), array($c['rows'][0]['lic'], $c['rows'][0]['first'], $c['rows'][0]['score'], $c['rows'][0]['dist'], $c['rows'][0]['face'], $c['rows'][0]['rank']));
    }

    public function testFilesRefused(): void
    {
        $this->assertSame('ErrNotFfta', ifa_txt_parse('hello', 'x.txt')['error']);
        $this->assertSame('ErrTeams', ifa_txt_parse(self::line(1, array(2 => 'E')), 'x.txt')['error']);
        $this->assertSame('ErrNature', ifa_txt_parse(self::line(1, array(0 => 'N')), 'x.txt')['error']);
        $this->assertSame('ErrMixed', ifa_txt_parse(self::line(1) . "\n" . self::line(2, array(0 => 'T')), 'x.txt')['error']);
        $this->assertSame(array('error' => 'ErrClass', 'a' => 'XYZ'), ifa_txt_parse(self::line(1, array(7 => 'XYZ')), 'x.txt'));
        $this->assertSame('ErrZip', ifa_ra_parse('not a backup')['error']);
    }

    /** An archive holding one file, as it is: no extension needed. */
    private static function zip(string $name, string $data, ?int $crc = null): string
    {
        $crc = $crc ?? crc32($data);
        $n = strlen($data); // bytes, as everywhere in an archive
        $local = "PK\x03\x04" . pack('vvvvvVVVvv', 20, 0, 0, 0, 33, $crc, $n, $n, strlen($name), 0) . $name . $data;
        $dir = "PK\x01\x02" . pack('vvvvvvVVVvvvvvVV', 20, 20, 0, 0, 0, 33, $crc, $n, $n, strlen($name), 0, 0, 0, 0, 0, 0) . $name;
        return $local . $dir . "PK\x05\x06" . pack('vvvvVVv', 0, 0, 1, 1, strlen($dir), strlen($local), 0);
    }

    public function testDamagedFilesRefused(): void
    {
        $ask = function (string $raw) {
            return ifa_read(array('name' => 'AS9999999.TXT', 'raw' => $raw, 'error' => ''));
        };
        $this->assertSame('ErrNotFfta', $ask(self::line(1) . "\0")['error'], 'not a text');
        $this->assertSame('TooBig', $ask(str_repeat('x', IFA_MAX_TXT + 1))['error']);
        $this->assertSame(array('error' => 'ErrValue', 'a' => array('n' => 2, 'v' => '999999999')), $ask(self::line(1) . "\n" . self::line(2, array(13 => '999999999'))));
        $this->assertSame('ErrValue', $ask(self::line(1, array(26 => '5000')))['error'], 'points of a match');
        $this->assertSame('ErrUpload', ifa_read(array('name' => 'x', 'path' => '', 'error' => 'ErrUpload'))['error']);
    }

    public function testArchiveChecked(): void
    {
        $get = function (string $zip) {
            return ifa_zip_get($zip, ifa_zip_list($zip)['a.fic']);
        };
        $this->assertSame('hello', $get(self::zip('A.FIC', 'hello')));
        $this->assertNull($get(self::zip('A.FIC', 'hello', 12345)), 'content which is not the one packed');
        $this->assertSame('ErrNotBackup', ifa_ra_parse(self::zip('notes.txt', 'hello'))['error']);
        $this->assertSame('ErrBackupVersion', ifa_ra_parse(self::zip('RESULTARC/1/Competition.fic', 'hello'))['error'], 'not the layout known');
    }

    public function testTextsAsIanseoKeepsThem(): void
    {
        $c = ifa_txt_parse(self::line(1, array(4 => "ES<b>SAI\x07", 5 => "Zoé \u{1F3F9}")), 'AS9999999.TXT');
        $this->assertSame(array('ESbSAI', 'Zoé'), array($c['rows'][0]['last'], $c['rows'][0]['first']));
        // 200 letters of two bytes do not fit in the column.
        $this->assertSame(127, mb_strlen(ifa_cut(str_repeat('é', 200))));
    }

    public function testOpponentsWorkedOutFromTheRanks(): void
    {
        $e = ifa_events(ifa_txt_parse(self::bracket(), 'AS9999999.TXT'));
        $this->assertCount(1, $e);
        $this->assertSame(0, $e[0]['refused']);
        $pairs = array_map(function ($p) { return $p[0] . ':' . min($p[1], $p[2]) . '-' . max($p[1], $p[2]); }, $e[0]['pairs']);
        sort($pairs);
        // Positions in the file, from 0: 1 against 8, 4 against 5, 3 against 6, 2 against 7…
        $this->assertSame(array('3:0-7', '3:1-6', '3:2-5', '3:3-4', '4:0-4', '4:1-2', '5:0-2', '6:1-4'), $pairs);
    }

    public function testMatchesWhichDoNotFitAreLeftOut(): void
    {
        // Two winners in the same quarter-final.
        $e = ifa_events(ifa_txt_parse(self::bracket(array('3:8' => 1)), 'AS9999999.TXT'));
        $this->assertSame(array(), $e[0]['pairs']);
        $this->assertSame(16, $e[0]['refused']);
    }

    public function testOrganiserOfTheCalendar(): void
    {
        $this->assertTrue(ifa_same_org('0668187', '0668187'));
        $this->assertTrue(ifa_same_org('668187', '0668187'));
        $this->assertTrue(ifa_same_org('CR08', '0800000'));
        $this->assertTrue(ifa_same_org('31000', '1131000'));
        $this->assertFalse(ifa_same_org('31000', '1131001'));
        $this->assertFalse(ifa_same_org('0', ''));
    }

    public function testCompetitionCreated(): void
    {
        $file = self::bracket() . "\r\n" . self::line(1, array(13 => 500, 21 => 99999, 22 => 250, 23 => 250, 47 => 99999, 50 => 2, 51 => 2));
        // Clubs without a number: same first letters for two of them, the first one written in two ways.
        foreach (array(20 => 'ARCHERS DE X', 21 => 'Archers de Y', 22 => 'archers de x') as $n => $club) $file .= "\r\n" . self::line($n, array(11 => $club, 12 => '', 21 => 99999, 47 => 99999));
        $c = self::read($file);
        $r = ifa_review($c, array());
        $this->assertSame(array('S251220', 11, 12, 4, 2, 8, 0), array($r['code'], $r['archers'], $r['lines'], $r['extra'], $r['sessions'], $r['matches'], $r['refused']));
        $done = ifa_build($c, $r + array('source' => 'txt'), array());
        $tour = (int) ($done['tour'] ?? 0);
        $this->assertGreaterThan(0, $tour);

        $this->assertSame('FR', TestDb::value("SELECT ToLocRule FROM Tournament WHERE ToId = $tour"));
        $rows = TestDb::rows("SELECT EnCode, EnDivision, EnClass, QuSession, QuScore, QuD1Score, IndRank, IndRankFinal FROM Entries
            INNER JOIN Qualifications ON EnId = QuId LEFT JOIN Individuals ON IndId = EnId WHERE EnTournament = $tour ORDER BY EnId");
        $this->assertCount(12, $rows);
        $this->assertEquals(array('EnCode' => '9900002Z', 'EnDivision' => 'CL', 'EnClass' => 'S1H', 'QuSession' => 1, 'QuScore' => 578, 'QuD1Score' => 290, 'IndRank' => 2, 'IndRankFinal' => 1), $rows[1]);
        // The second shot is kept, out of the ranking.
        $this->assertEquals(array(2, 500, null), array($rows[8]['QuSession'], $rows[8]['QuScore'], $rows[8]['IndRank']));

        $final = TestDb::rows("SELECT FinMatchNo, EnCode, FinSetScore, FinWinLose FROM Finals INNER JOIN Entries ON EnId = FinAthlete WHERE FinTournament = $tour AND FinMatchNo < 2 ORDER BY FinSetScore DESC");
        $this->assertEquals(array(array('9900002Z', 6, 1), array('9900005Z', 2, 0)), array_map(function ($f) {
            return array($f['EnCode'], $f['FinSetScore'], $f['FinWinLose']);
        }, $final));
        $clubs = TestDb::rows("SELECT CoCode, CoName FROM Countries WHERE CoTournament = $tour AND CoName LIKE 'archers%' ORDER BY CoId");
        $this->assertEquals(array(array('CoCode' => 'ARCHERS DE', 'CoName' => 'ARCHERS DE X'), array('CoCode' => 'Archers2', 'CoName' => 'Archers de Y')), $clubs);
        // Read by the archers' history of the AUTH module.
        $this->assertSame('txt', getModuleParameter('IMPORT_FFTA', 'Source', '', $tour));
    }

    public function testSeveralEventsOfTheCalendar(): void
    {
        foreach (array(1 => 'F9000001', 2 => 'F9000002') as $id => $code) {
            TestDb::exec("INSERT INTO FftaEvents SET FeId = " . (99990 + $id) . ", FeCode = '$code', FeName = 'Salle $id', FeOrgCode = '9999999', FeOrgName = 'ESSAIVILLE',
                FeDateFrom = '2025-12-20', FeDateTo = '2025-12-21', FeDiscipline = 'Tir à 18m'");
        }
        $c = self::read(self::bracket());
        $r = ifa_review($c, array());
        $this->assertSame(array(0, 2), array($r['calendar'], count($r['choices'])));
        $r = ifa_review($c, array(), 'F9000002');
        $this->assertSame(array(1, 'F9000002', 'Salle 2', '2025-12-21'), array($r['calendar'], $r['code'], $r['name'], $r['to']));
        $r = ifa_review(array('organiser' => '') + $c, array('S251220'));
        $this->assertSame(2, count($r['choices']), 'file renamed: the town decides');
    }
}
