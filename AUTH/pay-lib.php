<?php
/**
 * AUTH module — means of payment and payment providers, shared by the online registration
 * (booking) and the food & shop (shop).
 *
 * Today every payment is MANUAL: cash, cheque, the club's card terminal, transfer… collected
 * by a person and recorded in the payments journal (BookingLedger). Nothing about a card ever
 * reaches this server, and nothing ever will: an online provider keeps the card on its own
 * pages and only tells the server "payment X of Y is done" (BlgProvider, BlgRef, BlgStatus).
 *
 * Providers are listed by aut_pay_providers(). 'manual' is built in. Any other one lives in its
 * own file, pay-provider.php, at the root of a module of Custom/: the file returns
 * ['code' => …, 'online' => bool, 'enabled' => bool] and defines its operations (functions
 * named aut_pay_<code>_<operation>). For an online provider:
 *
 *   available($tourId)
 *       Can the payers of this competition pay with it?
 *
 *   link($tourId, $ctx)
 *       HTML of the link that takes a payer to it, shown next to what they still owe. $ctx (all
 *       optional): 'regs' (false: the registrations are paid, only purchases are left),
 *       'accounts' (the licences concerned), 'amount' (what is left, to be written on the button
 *       at the top of a page).
 *
 *   offerable($tourId, $keys), info($tourId, $text) — optional
 *       The means of payment an organiser may offer, and the text shown with each.
 *
 *   allows($tourId, $feature) — optional
 *       Whether the organiser may use a feature of the accounts on this competition:
 *       'waive' (offer what is left on an account), 'free' (registrations offered in the tariff).
 *
 *   extra($tourId) — optional
 *       Text said to the archers wherever a price is shown: what paying this way adds to it.
 *
 *   refundable($tourId, $account, $regs), give_back($tourId, $account, $by) — optional
 *       A registration paid through the provider is cancelled, or its price goes down. The first
 *       tells, before the archer confirms, what it would give back by itself (['amount', 'text']) once
 *       the registrations of the account come to $regs; the second gives it back (['amount', 'failed']).
 *       It may be more than the account holds in excess: what is still owed for something else
 *       (food & shop) stays to be paid rather than being taken out of the refund. 'lost': what the
 *       provider never returns, which the archer bears unless give_back() is asked with a 4th
 *       argument, $bear = 'organiser': the archer then gets it too, at the organiser's charge.
 *
 *   shop_paid($tourId) — optional
 *       [account => what was paid through the provider for purchases (food & shop)], to tell what
 *       is left on the orders from what is left on the registrations.
 *
 *   notice($tourId, $about) — optional
 *       Text the organiser must read before they sell something: 'goods' (a point of sale of articles).
 *
 *   lines($tourId, $ids, $organiser) — optional
 *       What to say under journal lines of the provider: [BlgId => ['text' => plain text,
 *       'html' => the organiser's actions on it]]. The organiser never cancels such a line by hand:
 *       it would change the account without moving any money.
 *
 *   settings($tourId), settings_save($tourId, $post, $by) — optional
 *       Block of the tariffs tab of the competition's settings, inside the form of that page.
 *
 *   admin($tourId, $account), admin_post($tourId, $post, $by) — optional
 *       Block of the payments page: for one account, or for the whole competition ($account '').
 *       Its forms post act = 'ext'; the second handles them (['ok', 'msg']).
 *
 *   session($tourId, $account, $amount, array $orders, $returnUrl, $idem)
 *       Opens a payment on the provider's hosted page for $amount on journal account $account
 *       (and, for the shop, the orders paid by it). Writes a journal line BlgStatus = 'pending',
 *       BlgProvider = <code>, BlgRef = the provider's id of the payment, BlgIdem = $idem.
 *       Returns ['error' => 0, 'url' => page to send the payer to (or to show as a QR code)].
 *
 *   webhook($rawBody, array $headers)
 *       Called by the provider's server on a public address. Verifies the signature FIRST (the
 *       secret lives in config.local.json, never in the code nor in the repository), ignores an
 *       event already handled (its id is the idempotency key), then: payment completed → the
 *       pending line becomes 'done' and the shop orders are recomputed; payment failed → the
 *       pending line becomes 'failed'; refund → a 'refund' line; dispute → a 'reject' line
 *       (an incident of the payer trust index). Answers 2xx once recorded, and only then.
 *
 * Without such a file aut_pay_online_available() is false everywhere and no page offers to pay
 * online.
 */

if (defined('AUT_PAY_LOADED')) return;
define('AUT_PAY_LOADED', true);

require_once __DIR__ . '/lang-lib.php';

/**
 * Means of payment a person can collect, by context: 'booking' (payments page, registration
 * settings) or 'shop' (till of a stand). [code => label]. In the shop, 'online' (the
 * organiser's own online form, recorded by hand on the payments page) is not something a
 * volunteer collects, and 'tab' — "put it on my account", for a signed-in licensee — is
 * offered instead: it is not a payment, it moves the amount to the account, settled later.
 */
function aut_pay_methods($context = 'booking')
{
    $out = array(
        'cash' => aut_text('PayCash', null, 'booking'),
        'cheque' => aut_text('PayCheque', null, 'booking'),
        'cb' => aut_text('PayCard', null, 'booking'),
        'virement' => aut_text('PayTransfer', null, 'booking'),
        'online' => aut_text('PayOnline', null, 'booking'),
        'autre' => aut_text('PayOther', null, 'booking'),
    );
    if ($context === 'shop') {
        unset($out['online'], $out['virement']);
        $out['tab'] = aut_text('ShPayMethodTab', null, 'shop');
    }
    return $out;
}

/** Codes of the means that are real money collected (written to the journal). */
function aut_pay_ledger_method($code)
{
    return in_array((string) $code, array('cash', 'cheque', 'cb', 'virement', 'online', 'autre'), true);
}

/**
 * Registered payment providers: [code => ['online' => bool, 'enabled' => bool]]. 'manual' is
 * a person collecting the money; it is always there. The others are the pay-provider.php files
 * of the modules of Custom/, read once per request.
 */
function aut_pay_providers()
{
    static $out = null;
    if ($out !== null) return $out;
    $out = array('manual' => array('online' => false, 'enabled' => true));
    foreach ((array) glob(dirname(__DIR__) . '/*/pay-provider.php') as $file) {
        if (aut_module_off(basename(dirname($file)))) continue;
        $p = include $file;
        if (is_array($p) && preg_match('/^[a-z]{1,12}$/', (string) ($p['code'] ?? '')) && $p['code'] !== 'manual') {
            $out[$p['code']] = array('online' => !empty($p['online']), 'enabled' => !empty($p['enabled']));
        }
    }
    return $out;
}

/** Is $code a registered provider? (journal lines keep it in BlgProvider) */
function aut_pay_provider_ok($code)
{
    return isset(aut_pay_providers()[(string) $code]);
}

/**
 * Can the payers of competition $tourId pay online? Yes when an online provider enabled on the
 * server says so: it is the provider that knows whether the organising structure is connected to
 * it and whether the organiser agreed for this competition.
 */
function aut_pay_online_available($tourId)
{
    foreach (aut_pay_providers() as $code => $p) {
        $fn = 'aut_pay_' . $code . '_available';
        if ($p['online'] && $p['enabled'] && function_exists($fn) && $fn(intval($tourId))) return true;
    }
    return false;
}

/**
 * Means of payment an organiser may offer on competition $tourId, among $keys: all of them,
 * unless an enabled provider narrows the list (operation offerable($tourId, $keys)).
 */
function aut_pay_offerable($tourId, array $keys)
{
    foreach (aut_pay_providers() as $code => $p) {
        $fn = 'aut_pay_' . $code . '_offerable';
        if ($p['enabled'] && function_exists($fn)) $keys = array_values(array_intersect($keys, (array) $fn(intval($tourId), $keys)));
    }
    return $keys;
}

/**
 * Text an organiser wrote about a means of payment, as shown on competition $tourId: unchanged,
 * unless an enabled provider rewrites it (operation info($tourId, $text)).
 */
function aut_pay_info_text($tourId, $text)
{
    foreach (aut_pay_providers() as $code => $p) {
        $fn = 'aut_pay_' . $code . '_info';
        if ($p['enabled'] && function_exists($fn)) $text = (string) $fn(intval($tourId), $text);
    }
    return $text;
}

/**
 * May the organiser of competition $tourId use $feature ('waive', 'free')? Yes, unless an
 * enabled provider says no (operation allows($tourId, $feature)).
 */
function aut_pay_allows($tourId, $feature)
{
    foreach (aut_pay_providers() as $code => $p) {
        $fn = 'aut_pay_' . $code . '_allows';
        if ($p['enabled'] && function_exists($fn) && !$fn(intval($tourId), (string) $feature)) return false;
    }
    return true;
}

/**
 * HTML of the link to pay online what is left on competition $tourId, given by the first online
 * provider that offers it; '' when none does.
 */
function aut_pay_online_link($tourId, array $ctx = array())
{
    foreach (aut_pay_providers() as $code => $p) {
        $fn = 'aut_pay_' . $code . '_link';
        if (!$p['online'] || !$p['enabled'] || !function_exists($fn)) continue;
        $html = (string) $fn(intval($tourId), $ctx);
        if ($html !== '') return $html;
    }
    return '';
}

/** Answers of the enabled providers to an optional operation: [code => answer]. */
function aut_pay_ask($operation, ...$args)
{
    $out = array();
    foreach (aut_pay_providers() as $code => $p) {
        $fn = 'aut_pay_' . $code . '_' . $operation;
        if ($p['enabled'] && function_exists($fn)) $out[$code] = $fn(...$args);
    }
    return $out;
}

/** What paying online adds to the prices shown on competition $tourId, in words; '' for nothing. */
function aut_pay_extra_text($tourId)
{
    return trim(implode(' ', array_filter(aut_pay_ask('extra', intval($tourId)))));
}

/**
 * What would go back to the archer by itself once the registrations of the account come to $regs:
 * ['amount' => float, 'total' => the same with what the provider adds to it (its fees), 'lost' =>
 * what the provider never returns and 'total' leaves out, 'text' => what else to tell them].
 */
function aut_pay_refundable($tourId, $account, $regs)
{
    $out = array('amount' => 0.0, 'total' => 0.0, 'lost' => 0.0, 'text' => '');
    foreach (aut_pay_ask('refundable', intval($tourId), (string) $account, (float) $regs) as $r) {
        $out['amount'] = round($out['amount'] + (float) ($r['amount'] ?? 0), 2);
        $out['total'] = round($out['total'] + (float) ($r['card'] ?? $r['amount'] ?? 0), 2);
        $out['lost'] = round($out['lost'] + (float) ($r['lost'] ?? 0), 2);
        $out['text'] = trim($out['text'] . ' ' . (string) ($r['text'] ?? ''));
    }
    return $out;
}

/**
 * Something was cancelled: each provider gives back what was paid through it and is no longer
 * owed. $bear 'organiser': what the provider never returns is at the organiser's charge, not the
 * archer's. ['amount' => given back, 'total' => the same with what the provider adds,
 * 'failed' => something could not be].
 */
function aut_pay_give_back($tourId, $account, $by, $bear = '')
{
    $out = array('amount' => 0.0, 'total' => 0.0, 'failed' => false);
    foreach (aut_pay_ask('give_back', intval($tourId), (string) $account, (string) $by, $bear === 'organiser' ? 'organiser' : '') as $r) {
        $out['amount'] = round($out['amount'] + (float) ($r['amount'] ?? 0), 2);
        $out['total'] = round($out['total'] + (float) ($r['card'] ?? $r['amount'] ?? 0), 2);
        if (!empty($r['failed'])) $out['failed'] = true;
    }
    return $out;
}

/** What was paid through a provider for the purchases of each account: [account => amount]. */
function aut_pay_shop_paid($tourId)
{
    $out = array();
    foreach (aut_pay_ask('shop_paid', intval($tourId)) as $r) {
        foreach ((array) $r as $k => $v) $out[$k] = round(($out[$k] ?? 0.0) + (float) $v, 2);
    }
    return $out;
}

/** What the providers want the organiser to know before they sell ('goods'), plain text. */
function aut_pay_notice($tourId, $about)
{
    return trim(implode(' ', array_filter(aut_pay_ask('notice', intval($tourId), (string) $about))));
}

/** What the providers say under the journal lines $moves: [BlgId => ['text', 'html']]. */
function aut_pay_line_notes($tourId, $moves, $organiser = false)
{
    $ids = array();
    foreach ($moves as $m) if ((string) $m->BlgProvider !== 'manual') $ids[] = intval($m->BlgId);
    $out = array();
    if ($ids) foreach (aut_pay_ask('lines', intval($tourId), $ids, (bool) $organiser) as $r) $out += (array) $r;
    return $out;
}
