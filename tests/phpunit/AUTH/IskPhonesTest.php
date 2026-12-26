<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Scoring phones on a shared server (isk-lib.php): the modes open on the server, the phones of
 * another competition out of reach, and a phone that changes competition without its former target.
 */
final class IskPhonesTest extends AuthTestCase
{
    private $here;
    private $there;

    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('isk-lib.php', 'modules-lib.php')));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->here = Fixtures::competition(1);
        $this->there = Fixtures::competition(1);
        TestDb::exec('DELETE FROM IskDevices');
        foreach (array($this->here, $this->there) as $tour) $this->mode($tour, AUT_ISK_PRO, 'ng-pro');
    }

    protected function tearDown(): void
    {
        unset($_SESSION['UseApi'], $_SESSION['AUT_Flash'], $GLOBALS['_custom_off']);
        self::open('0');
        parent::tearDown();
    }

    private function code(int $tour): string
    {
        return (string) TestDb::value("SELECT ToCode FROM Tournament WHERE ToId=$tour");
    }

    private function mode(int $tour, int $api, string $mode): void
    {
        TestDb::exec("UPDATE Tournament SET ToOptions=" . TestDb::quote(serialize(array('UseApi' => $api, 'Other' => 'kept'))) . " WHERE ToId=$tour");
        setModuleParameter('ISK-NG', 'Mode', $mode, $tour);
    }

    /** The setting alone, without the block of Common/DebugOverrides.php. */
    private static function open(string $value): void
    {
        SetParameter('AutIskPro', $value);
    }

    private function phone(string $id, int $tour): void
    {
        TestDb::exec("INSERT INTO IskDevices SET IskDvDevice='$id', IskDvTournament=$tour, IskDvTarget='7', IskDvTargetReq='7', IskDvGroup=3, IskDvProActive=1,
            IskDvCode='0001', IskDvSchedKey='', IskDvAppVersion=12, IskDvSetup='', IskDvRunningConf='', IskDvExtra='', IskDvGps='', IskDvIpAddress='', IskDvLastSeen='2026-01-01'");
    }

    private function state(string $id): string
    {
        return implode('/', TestDb::row("SELECT IskDvTournament, IskDvTarget, IskDvGroup, IskDvProActive FROM IskDevices WHERE IskDvDevice='$id'"));
    }

    private static function scan(string $code, array $more = array()): stdClass
    {
        return (object) ($more + array('action' => 'handshake', 'uuid' => 'PHONE-1', 'iskType' => 12, 'tournament' => $code));
    }

    /* ---------- The mode ---------- */

    public function testProIsForAllOrForNone(): void
    {
        $modes = array('ng-lite' => 'Lite', 'ng-pro' => 'Pro', 'ng-live' => 'Live');
        TestDb::exec("DELETE FROM Parameters WHERE ParId='AutIskPro'");
        $this->assertFalse(aut_isk_pro_open());
        $this->assertNull(TestDb::value("SELECT ParValue FROM Parameters WHERE ParId='AutIskPro'"), 'reading must not write');
        $this->assertSame(array('ng-pro', 'ng-live'), aut_isk_blocked_modes());
        $this->assertSame(array('ng-lite' => 'Lite'), aut_isk_filter($modes));
        self::open('1');
        $this->assertTrue(aut_isk_pro_open());
        $this->assertSame(array('ng-live'), aut_isk_blocked_modes());
        $this->assertSame(array('ng-lite' => 'Lite', 'ng-pro' => 'Pro'), aut_isk_filter($modes));
    }

    public function testClosingProStopsEveryCompetitionInPro(): void
    {
        $GLOBALS['_custom_off'] = array();
        self::open('1');
        $this->mode($this->there, AUT_ISK_LIVE, 'ng-live');
        $this->assertTrue(aut_isk_pro_set(false));
        $this->assertFalse(aut_isk_pro_open());
        $this->assertSame(array('UseApi' => AUT_ISK_LITE, 'Other' => 'kept'), aut_isk_options($this->here));
        $this->assertSame('ng-lite', getModuleParameter('ISK-NG', 'Mode', '', $this->here));
        // Live, possible on the server console only, is not concerned.
        $this->assertSame(AUT_ISK_LIVE, aut_isk_options($this->there)['UseApi']);
    }

    public function testBackToLiteWhereThePhonesReadIt(): void
    {
        $_SESSION['TourId'] = $this->here;
        $_SESSION['TourCode'] = $this->code($this->here);
        $_SESSION['UseApi'] = AUT_ISK_PRO;
        $this->assertTrue(aut_isk_enforce());
        $this->assertSame(array('UseApi' => AUT_ISK_LITE, 'Other' => 'kept'), aut_isk_options($this->here));
        $this->assertSame('ng-lite', getModuleParameter('ISK-NG', 'Mode', '', $this->here));
        $this->assertSame(AUT_ISK_LITE, $_SESSION['UseApi']);
        $this->assertFalse(aut_isk_enforce());
        $this->assertSame(AUT_ISK_PRO, aut_isk_options($this->there)['UseApi']);
    }

    public function testOnceOpenProStaysButNotLive(): void
    {
        self::open('1');
        $_SESSION['TourId'] = $this->here;
        $_SESSION['TourCode'] = $this->code($this->here);
        $_SESSION['UseApi'] = AUT_ISK_PRO;
        $this->assertFalse(aut_isk_enforce());
        $this->mode($this->here, AUT_ISK_LIVE, 'ng-live');
        $_SESSION['UseApi'] = AUT_ISK_LIVE;
        $this->assertTrue(aut_isk_enforce());
        $this->assertSame(AUT_ISK_LITE, aut_isk_options($this->here)['UseApi']);
    }

    public function testTheModeOfTheCompetitionOpenBeforeIsIgnored(): void
    {
        // Right after a creation: the new competition has no ISK mode, the session still says Pro.
        TestDb::exec("UPDATE Tournament SET ToOptions='' WHERE ToId=" . $this->here);
        $_SESSION['TourId'] = $this->here;
        $_SESSION['TourCode'] = $this->code($this->here);
        $_SESSION['UseApi'] = AUT_ISK_PRO;
        $this->assertFalse(aut_isk_enforce());
        $this->assertSame(array(), aut_isk_options($this->here));
    }

    /* ---------- The phones ---------- */

    public function testPhonesOfACompetition(): void
    {
        $this->phone('PHONE-1', $this->here);
        $this->phone('PHONE-2', $this->there);
        $this->assertSame(array('PHONE-1'), aut_isk_devices_of($this->here, array('PHONE-1', 'PHONE-2', 'UNKNOWN')));
        $this->assertSame(array('PHONE-1' => $this->here, 'PHONE-2' => $this->there), aut_isk_devices_of(null, array('phone-1', 'PHONE-2')));
        $this->assertSame(array(), aut_isk_devices_of($this->here, array()));
    }

    public function testScansOfACall(): void
    {
        $one = json_encode(array('requests' => array(self::scan('ABC|1234'))));
        $want = array(array('device' => 'PHONE-1', 'code' => 'ABC', 'pin' => '1234'));
        $this->assertSame($want, aut_isk_scans(aut_isk_requests($one, null)));
        $this->assertSame($want, aut_isk_scans(aut_isk_requests('', json_encode(self::scan('ABC|1234')))));
        foreach (array('', '[]', '3', '{"requests":7}', '{"a":1}') as $body) $this->assertSame(array(), aut_isk_scans(aut_isk_requests($body, null)), $body);
        // Lite, for which the core forgets the target itself, and the calls that are no scan.
        $this->assertSame(array(), aut_isk_scans(array(self::scan('ABC', array('iskType' => 11)), (object) array('action' => 'update'), new stdClass())));
        $this->assertCount(1, aut_isk_scans(array(self::scan('ABC', array('action' => '../v1/HandShake')))));
    }

    public function testACallThatMovesThePhoneTwiceIsRefused(): void
    {
        $this->assertNull(aut_isk_scans(array(self::scan('ABC'), self::scan('DEF'))));
        $this->assertNull(aut_isk_scans(array((object) array('action' => 'manual', 'tocode' => 'DEF'), self::scan('ABC'))));
        $this->assertCount(2, aut_isk_scans(array(self::scan('ABC'), self::scan('abc'))));
    }

    public function testTheTargetStaysBehind(): void
    {
        $this->phone('PHONE-1', $this->there);
        $scan = array('device' => 'PHONE-1', 'code' => $this->code($this->here), 'pin' => null);
        $before = $this->there . '/7/3/1';

        // Refused by the core: nothing changes.
        aut_isk_forget_target(TestDb::link(), array('code' => 'NO-SUCH-CODE') + $scan);
        aut_isk_forget_target(TestDb::link(), array('pin' => '1234') + $scan);
        $this->mode($this->here, AUT_ISK_LITE, 'ng-lite');
        aut_isk_forget_target(TestDb::link(), $scan);
        $this->assertSame($before, $this->state('PHONE-1'));

        $this->mode($this->here, AUT_ISK_PRO, 'ng-pro');
        setModuleParameter('ISK-NG', 'ServerUrlPin', '1234', $this->here);
        aut_isk_forget_target(TestDb::link(), array('pin' => '9999') + $scan);
        $this->assertSame($before, $this->state('PHONE-1'));
        // The code of the competition it is already in: it keeps its target.
        aut_isk_forget_target(TestDb::link(), array('code' => $this->code($this->there)) + $scan);
        $this->assertSame($before, $this->state('PHONE-1'));

        aut_isk_forget_target(TestDb::link(), array('pin' => '1234') + $scan);
        $this->assertSame($this->there . '//0/0', $this->state('PHONE-1'));
    }

    /* ---------- The block of Common/DebugOverrides.php ---------- */

    public function testTheBlockIsNeededForProToo(): void
    {
        $GLOBALS['_custom_off'] = array();
        $this->assertFalse(aut_gate_needed());
        self::open('1');
        $this->assertTrue(aut_gate_needed());
    }
}
