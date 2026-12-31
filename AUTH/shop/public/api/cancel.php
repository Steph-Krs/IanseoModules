<?php
/**
 * public/api/cancel.php — a customer cancels their own order (POST JSON).
 *
 * In:  {k, order: id}   Out: {error: 0, status: 'cancelled', back?: text} or {error: 1, code, msg, status?}
 * Only while the order is still "received" (articles reserved: until they are handed over) and
 * nothing is paid on it; the stock goes back to the shelf. The order must belong to the customer of this phone: any other id gets "not found".
 * An order put on a licensee's account may have been paid with that account: what was paid
 * through a provider goes back by itself, the organiser is told of the rest ('back'). An article
 * is refunded in full, at the organiser's charge (shp_stand_goods).
 */

require_once dirname(__DIR__) . '/boot.php';
require_once dirname(__DIR__, 2) . '/lib/public.php';

shp_api_guard(true);
$in = shp_json_in();
$tourId = shp_cus_api_tour($in['k'] ?? '');
$customer = shp_customer($tourId);
$o = $customer ? shp_order(intval($in['order'] ?? 0), $tourId) : null;
if (!$o || !shp_cus_owns($o, $customer)) shp_json_error('order', shp_t('ShErrOrder'), 404);

$res = shp_order_cancel(intval($o['id']), 0, true);
if ($res['error'] && ($res['code'] ?? '') === 'refund_first') $res['msg'] = shp_t('ShCusCancelPaid');
if (!$res['error'] && $o['pay_mode'] === 'tab' && $customer['kind'] === 'ARCHER') {
    require_once dirname(__DIR__, 2) . '/lib/pay.php';
    $back = bk_give_back_text($tourId, bk_give_back($tourId, $customer['licence'], $customer['licence'],
        shp_stand_goods($o['stand']) ? 'organiser' : ''));
    if ($back !== '') $res['back'] = $back;
}
shp_json($res);
