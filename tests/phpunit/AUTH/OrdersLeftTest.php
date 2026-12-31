<?php
require_once __DIR__ . '/AuthTestCase.php';

/**
 * What is left to pay on an account, orders handed over told from those that wait; what the
 * organiser is told before they remove someone who paid; articles of a shop given back (AUTH 1.34.0).
 */
final class OrdersLeftTest extends AuthTestCase
{
    private const LIC = '9200101A';

    /** @var int */
    private $tour;

    /** @var int EnId of the registration, at 10 */
    private $entry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tour = Fixtures::competition();
        Fixtures::booking($this->tour, 2, 1);
        Fixtures::shop($this->tour);
        TestDb::exec("UPDATE BookingCompetitions SET BcFee = 10 WHERE BcTournament = {$this->tour}");
        $this->entry = Fixtures::archer($this->tour, 1, 0, '', array('licence' => self::LIC));
    }

    private function stand(string $kind): int
    {
        TestDb::exec("INSERT INTO ShopStands SET SdTournament = {$this->tour}, SdKind = '$kind', SdName = 'Stand', SdPrefix = 'A'");
        return (int) TestDb::value('SELECT LAST_INSERT_ID()');
    }

    /** An order of $qty articles on the archer's account. @return array{0: int, 1: int, 2: int} order, line, product */
    private function order(int $stand, string $status, int $qty, float $unit, ?int $stock = null): array
    {
        TestDb::exec("INSERT INTO ShopProducts SET SpTournament = {$this->tour}, SpStand = $stand, SpName = 'Article', SpPrice = $unit, SpStock = "
            . ($stock === null ? 'NULL' : $stock));
        $product = (int) TestDb::value('SELECT LAST_INSERT_ID()');
        $n = (int) TestDb::value("SELECT COUNT(*) + 1 FROM ShopOrders WHERE ShTournament = {$this->tour}");
        TestDb::exec("INSERT INTO ShopOrders SET ShTournament = {$this->tour}, ShStand = $stand, ShSeq = $n, ShNumber = 'A-00$n', ShCustKind = 'ARCHER',
            ShLicence = '" . self::LIC . "', ShStatus = '$status', ShPayMode = 'tab', ShPayState = 'tab', ShTotal = " . sprintf('%.2F', $qty * $unit) . ",
            ShIdem = UUID(), ShCreated = NOW()");
        $order = (int) TestDb::value('SELECT LAST_INSERT_ID()');
        TestDb::exec("INSERT INTO ShopOrderLines SET SnOrder = $order, SnProduct = $product, SnVariant = 0, SnLabel = 'Article', SnQty = $qty, SnUnit = $unit");
        return array($order, (int) TestDb::value('SELECT LAST_INSERT_ID()'), $product);
    }

    /** @return array<string,float> */
    private function left(): array
    {
        return bk_accounts($this->tour)[self::LIC]['left'];
    }

    private function paid(float $amount): void
    {
        bk_ledger_add($this->tour, self::LIC, 'payment', $amount, 'cash', '', '', 'Test');
    }

    // ---- What is left, and for what -----------------------------------------------------------------

    public function testServedAndWaitingOrdersAreToldApart(): void
    {
        $bar = $this->stand('bar');
        $this->order($bar, 'delivered', 1, 6);
        $this->order($bar, 'placed', 2, 6);
        $this->assertSame(array('reg' => 10.0, 'shop' => 18.0, 'served' => 6.0, 'waiting' => 12.0), $this->left());
    }

    public function testMoneyCountsOnRegistrationsThenOnServedOrders(): void
    {
        $bar = $this->stand('bar');
        $this->order($bar, 'delivered', 1, 6);
        $this->order($bar, 'placed', 2, 6);
        $this->paid(13);
        $this->assertSame(array('reg' => 0.0, 'shop' => 15.0, 'served' => 3.0, 'waiting' => 12.0), $this->left());
        $this->paid(3);
        $this->assertSame(array('reg' => 0.0, 'shop' => 12.0, 'served' => 0.0, 'waiting' => 12.0), $this->left());
        $this->paid(12);
        $this->assertSame(array('reg' => 0.0, 'shop' => 0.0, 'served' => 0.0, 'waiting' => 0.0), $this->left());
    }

    public function testCancelledOrdersAreNotLeftToPay(): void
    {
        $this->order($this->stand('bar'), 'cancelled', 1, 6);
        $this->assertSame(0.0, $this->left()['shop']);
    }

    // ---- Means of payment ---------------------------------------------------------------------------

    public function testEveryMeansWhenNothingNarrowsTheList(): void
    {
        $this->assertSame(bk_payment_methods(), bk_collect_methods($this->tour));
        $this->assertArrayNotHasKey('tab', shp_collect_methods($this->tour));
        $this->assertCount(count(shp_pay_methods()) - 1, shp_collect_methods($this->tour));
    }

    // ---- Removing someone who paid ------------------------------------------------------------------

    public function testMoneyOfAnAccountIsKnownBeforeItsRegistrationGoes(): void
    {
        $this->assertSame(array(), bk_accounts_money($this->tour));
        bk_ledger_waive($this->tour, self::LIC, 4, 'Volunteer', 'Test');
        $this->assertSame(array(), bk_accounts_money($this->tour), 'an offer is no money');
        $this->paid(6);
        $this->assertSame(array(self::LIC => 6.0), bk_accounts_money($this->tour));
        $q = bk_cancel_quote($this->tour, self::LIC, $this->entry);
        $this->assertSame(array(6.0, 6.0, 0.0), array($q['paid'], $q['hand'], $q['auto']));
        $this->assertStringContainsString('<li>', bk_unreg_quote_html($this->tour, $q));
    }

    public function testPurchasesKeepWhatWasPaid(): void
    {
        $this->order($this->stand('bar'), 'delivered', 1, 6);
        $this->paid(16);
        $q = bk_cancel_quote($this->tour, self::LIC, $this->entry);
        $this->assertSame(array(10.0, 6.0, 0.0), array($q['back'], $q['stay'], $q['shop']));
    }

    // ---- Articles given back ------------------------------------------------------------------------

    public function testAnArticleGivenBackLeavesTheOrderAndGoesBackToTheShelf(): void
    {
        [$order, $line, $product] = $this->order($this->stand('shop'), 'delivered', 3, 20, 5);
        $r = shp_order_return($order, array($line => 1));
        $this->assertSame(array(0, 'delivered', 40.0), array($r['error'], $r['status'], $r['total']));
        $this->assertSame(6, shp_stock_left($product, 0));
        $this->assertSame(40.0, $this->left()['served']);
        $r = shp_order_return($order, array($line => 2), false);
        $this->assertSame('cancelled', $r['status'], 'nothing left on it');
        $this->assertSame(6, shp_stock_left($product, 0), 'not put back in stock');
    }

    public function testOnlyWhatAShopHandedOverCanBeGivenBack(): void
    {
        [$bar, $barLine] = $this->order($this->stand('bar'), 'delivered', 1, 6);
        $this->assertSame('return', shp_order_return($bar, array($barLine => 1))['code'], 'food and drink');
        $shop = $this->stand('shop');
        [$waiting, $waitingLine] = $this->order($shop, 'placed', 1, 20);
        $this->assertSame('return', shp_order_return($waiting, array($waitingLine => 1))['code'], 'not handed over: cancelled instead');
        [$order, $line] = $this->order($shop, 'delivered', 1, 20);
        $this->assertSame('qty', shp_order_return($order, array($line => 2))['code'], 'more than bought');
        $this->assertSame('lines', shp_order_return($order, array())['code']);
        $this->assertSame('20.00', TestDb::value("SELECT ShTotal FROM ShopOrders WHERE ShId = $order"));
    }

    public function testTheOrganiserIsToldWhatToGiveBack(): void
    {
        [$order, $line] = $this->order($this->stand('shop'), 'delivered', 1, 20);
        $this->paid(30);
        $was = shp_order_row($order);
        shp_order_return($order, array($line => 1));
        $this->assertStringContainsString('20', shp_order_money_back($was, 0));
        $this->assertSame(-20.0, bk_account($this->tour, self::LIC)['remaining']);
    }
}
