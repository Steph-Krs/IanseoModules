<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * Articles of a shop are only reserved from a phone: never on account nor paid before the stand,
 * cancelled freely until handed over. Food and drink are ordered as before (AUTH 1.34.0).
 */
final class ShopReservationTest extends AuthTestCase
{
    private const LIC = '9200102B';

    /** @var int */
    private $tour;

    public static function setUpBeforeClass(): void
    {
        self::loadModule('AUTH', array_merge(self::LIBS, array('shop/lib/public.php', 'shop/lib/catalog-admin.php')));
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->tour = Fixtures::competition(2, '+9 days');
        Fixtures::booking($this->tour, 2, 1);
        Fixtures::shop($this->tour);
        TestDb::exec("UPDATE ShopSettings SET SgPreorders = 1, SgClients = 1, SgTab = 1, SgTrustGate = 0, SgGuests = 1
            WHERE SgTournament = {$this->tour}");
        Fixtures::archer($this->tour, 1, 0, '', array('licence' => self::LIC));
        shp_window($this->tour, true);
    }

    /** @return array{0: int, 1: int} stand, product */
    private function stand(string $kind, string $mode = 'direct', string $letter = 'A'): array
    {
        TestDb::exec("INSERT INTO ShopStands SET SdTournament = {$this->tour}, SdKind = '$kind', SdMode = '$mode', SdPayWhen = 'order',
            SdName = 'Stand', SdPrefix = '$letter', SdOnline = 1, SdOpen = 1, SdActive = 1");
        $stand = (int) TestDb::value('SELECT LAST_INSERT_ID()');
        TestDb::exec("INSERT INTO ShopProducts SET SpTournament = {$this->tour}, SpStand = $stand, SpName = 'Article', SpPrice = 20,
            SpStock = 5, SpPreorder = 1, SpOnsite = 1, SpActive = 1, SpAvailable = 1");
        return array($stand, (int) TestDb::value('SELECT LAST_INSERT_ID()'));
    }

    private function order(array $stand, string $channel, string $payMode): array
    {
        return shp_order_create($this->tour, $stand[0], array(array('product' => $stand[1], 'variant' => 0, 'qty' => 1)),
            array('kind' => 'ARCHER', 'licence' => self::LIC, 'label' => 'Archer'), array('channel' => $channel, 'pay_mode' => $payMode, 'staff' => 1));
    }

    private function today(): void
    {
        TestDb::exec("UPDATE Tournament SET ToWhenFrom = CURDATE(), ToWhenTo = DATE_ADD(CURDATE(), INTERVAL 1 DAY) WHERE ToId = {$this->tour}");
        shp_window($this->tour, true);
    }

    private function remaining(): float
    {
        return bk_account($this->tour, self::LIC)['remaining'];
    }

    public function testAnArticleIsNeverOwedBeforeTheStand(): void
    {
        $shop = $this->stand('shop');
        $before = $this->remaining();
        $r = $this->order($shop, 'preorder', 'tab');
        $this->assertSame(0, $r['error'], (string) ($r['msg'] ?? ''));
        $o = shp_order_row($r['order']);
        $this->assertSame(array('pickup', 'unpaid', 'placed'), array($o->ShPayMode, $o->ShPayState, $o->ShStatus));
        $this->assertSame($before, $this->remaining(), 'nothing owed, so nothing to pay online');
        $this->assertSame(4, shp_stock_left($shop[1], 0), 'kept for this customer');
        $this->assertSame('pay_first', shp_order_transition($r['order'], 'delivered')['code']);
        // At the stand, the volunteer may put it on the account: it was bought there.
        $this->assertSame(0, shp_pay_order($r['order'], 'tab', null, 0, '')['error']);
        $this->assertSame(0, shp_order_transition($r['order'], 'delivered')['error']);
        $this->assertSame($before + 20.0, $this->remaining());
    }

    public function testFoodIsStillPreOrderedOnTheAccount(): void
    {
        $bar = $this->stand('bar');
        $before = $this->remaining();
        $r = $this->order($bar, 'preorder', 'tab');
        $this->assertSame('tab', shp_order_row($r['order'])->ShPayMode);
        $this->assertSame($before + 20.0, $this->remaining());
        $this->assertSame('pay_mode', $this->order($bar, 'preorder', 'pickup')['code']);
    }

    public function testFromAPhoneOnTheDayToo(): void
    {
        $shop = $this->stand('shop');
        $bar = $this->stand('bar', 'direct', 'B');
        $this->today();
        foreach (array('now', 'tab', '') as $asked) {
            $this->assertSame('pickup', shp_order_row($this->order($shop, 'online', $asked)['order'])->ShPayMode, "asked: '$asked'");
        }
        $this->assertSame('now', shp_order_row($this->order($bar, 'online', '')['order'])->ShPayMode);
        $this->assertSame('tab', shp_order_row($this->order($bar, 'online', 'tab')['order'])->ShPayMode);
        TestDb::exec("INSERT INTO ShopGuests SET SuTournament = {$this->tour}, SuPseudo = 'Guest', SuTokenHash = '" . hash('sha256', 'x') . "', SuCreated = NOW()");
        $guest = (int) TestDb::value('SELECT LAST_INSERT_ID()');
        $r = shp_order_create($this->tour, $shop[0], array(array('product' => $shop[1], 'variant' => 0, 'qty' => 1)),
            array('kind' => 'GUEST', 'guest' => $guest), array('channel' => 'online', 'pay_mode' => 'now'));
        $this->assertSame('pickup', shp_order_row($r['order'])->ShPayMode, 'a visitor too');
    }

    public function testCancelledFreelyUntilHandedOver(): void
    {
        $shop = $this->stand('shop', 'prep');
        $bar = $this->stand('bar', 'prep', 'B');
        $this->today();
        $stands = shp_stands($this->tour, false);
        $view = function ($id) use ($stands) { return shp_cus_order_view(shp_order($id) + array('stand_name' => 'Stand'), $stands); };
        foreach (array(array(), array('preparing'), array('preparing', 'ready')) as $steps) {
            $id = $this->order($shop, 'online', '')['order'];
            foreach ($steps as $s) $this->assertSame(0, shp_order_transition($id, $s)['error']);
            $this->assertTrue($view($id)['reserve'] && $view($id)['can_cancel']);
            $this->assertSame(0, shp_order_cancel($id, 0, true)['error'], implode('+', $steps));
            $this->assertSame(5, shp_stock_left($shop[1], 0), 'back on the shelf');
        }
        $food = $this->order($bar, 'online', 'tab')['order'];
        $this->assertSame(0, shp_order_transition($food, 'preparing')['error']);
        $this->assertFalse($view($food)['can_cancel']);
        $this->assertFalse($view($food)['reserve']);
        $this->assertSame('started', shp_order_cancel($food, 0, true)['code']);
    }

    public function testSoldAtTheCounterAsBefore(): void
    {
        $shop = $this->stand('shop');
        $this->today();
        foreach (array('now', 'tab', 'pickup') as $mode) {
            $this->assertSame($mode, shp_order_row($this->order($shop, 'counter', $mode)['order'])->ShPayMode);
        }
    }

    public function testThePhoneIsToldHowToReserve(): void
    {
        $this->stand('shop');
        $this->stand('bar', 'direct', 'B');
        $byKind = function ($mode) {
            $out = array();
            foreach (shp_cus_catalog($this->tour, $mode, array('show' => true))['stands'] as $s) $out[$s['reserve'] ? 'shop' : 'bar'] = $s;
            return $out;
        };
        $pre = $byKind('preorder');
        $this->assertSame(array(array('pickup'), array('tab')), array($pre['shop']['pay'], $pre['bar']['pay']));
        $eve = bk_date_fr(date('Y-m-d', strtotime('+8 days')));
        $this->assertStringContainsString($eve, $pre['shop']['note'], 'no deadline set: until the eve');
        $this->assertStringContainsString($eve, $pre['bar']['note']);
        $day = $byKind('onsite');
        $this->assertSame(array(array('pickup'), array('now', 'tab')), array($day['shop']['pay'], $day['bar']['pay']));
        $this->assertSame('', $day['bar']['note']);
        $this->assertNotSame('', $day['shop']['note']);
    }

    public function testAShopIsAlwaysPaidAtTheStand(): void
    {
        $row = array('name' => 'S', 'mode' => 'direct', 'paywhen' => 'order', 'prepmin' => 3, 'parallel' => 1, 'active' => 1);
        $r = shp_stands_save($this->tour, array(array('kind' => 'shop', 'prefix' => 'S') + $row, array('kind' => 'bar', 'prefix' => 'B') + $row));
        $this->assertSame(array(), $r['errors']);
        $this->assertSame('pickup', TestDb::value("SELECT SdPayWhen FROM ShopStands WHERE SdTournament = {$this->tour} AND SdPrefix = 'S'"));
        $this->assertSame('order', TestDb::value("SELECT SdPayWhen FROM ShopStands WHERE SdTournament = {$this->tour} AND SdPrefix = 'B'"));
    }
}
