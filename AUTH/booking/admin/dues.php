<?php
/**
 * admin/dues.php — payments of the open competition (organiser).
 *
 * One account per participant, whatever the way they were registered (online or entered /
 * imported in ianseo): what is due according to the competition's tariff, plus the shop;
 * what was paid (journal BookingLedger: when, how much, how); what is left. Payments, refunds
 * and cancellations are journal lines, never edited nor deleted. A whole club can be settled
 * in one go. What is left can be offered ("Offer the rest", a 'waiver' line, no money). Receipt of an account and list of the accounts as PDF (core PDF class).
 * Refunds owed after an anonymisation (BookingRefunds) are shown at the top.
 * The food & shop stands write in the same journal: an archer's purchases are on their account;
 * the sales without a name (counter, visitors) make one summary line, opened on its own
 * accounts. A payment that did not go through (cheque refused) is recorded as rejected.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/adm-lib.php';   // frame of the organiser pages

CheckTourSession(true);
checkFullACL(AclParticipants, 'pEntries', AclReadWrite);

require_once dirname(__DIR__) . '/lib/schema.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/pricing.php';
require_once dirname(__DIR__) . '/lib/payment.php';
require_once dirname(__DIR__) . '/lib/archer.php';   // bk_csrf_*
require_once dirname(__DIR__) . '/lib/ui.php';       // bk_e, bk_date_fr
require_once dirname(__DIR__) . '/lib/adopt.php';    // bk_adopt_check

bk_schema();

$TOUR = intval($_SESSION['TourId']);
require_once dirname(__DIR__, 2) . '/pay-lib.php';
$CAN_WAIVE = aut_pay_allows($TOUR, 'waive');
// A newer version of this competition was imported: take the previous one's registrations
// and payments over BEFORE anything is written here (a journal line makes it "already used").
$adopted = bk_adopt_check($TOUR);
$WHO = (string) ($_SESSION['AUTH_User'] ?? bk_t('DuOrganiser'));
bk_money_tour($TOUR);   // amounts of this page in the competition's currency
$SELF = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/dues.php';
$methods = bk_payment_methods();       // every means: what the history may hold
$collect = bk_collect_methods($TOUR);  // those a payment may be recorded with
$ORDERS = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/shop/admin/orders.php';

function due_eur($n) { return bk_eur($n); }
/** An amount for an input field: 2 decimals, the language's separator, no grouping. */
function due_in($n) { return number_format((float) $n, 2, bk_number_seps()['dec'], ''); }
function due_hm($dt) { return preg_match('/ (\d{2}:\d{2})/', (string) $dt, $m) ? $m[1] : ''; }

/** Page URL with the given parameters (account, sort, message). */
function due_url($params = array())
{
    global $SELF;
    $q = http_build_query(array_filter($params, function ($v) { return $v !== '' && $v !== null; }));
    return $SELF . ($q !== '' ? '?' . $q : '');
}

/** May a payment be recorded with this means? None at all ('') may. */
function due_can_collect($method)
{
    global $collect;
    return (string) $method === '' || isset($collect[(string) $method]);
}

/** Link to the orders of an account on the page of the orders: $status '' all of them, 'open', 'delivered'. */
function due_orders_link($a, $label, $status = 'all', $q = null)
{
    global $ORDERS;
    // A visitor is found by their nickname, the counter by nothing: all its orders then.
    if ($q === null) $q = $a['licence'] !== '' ? $a['licence'] : ($a['account'] === 'C' || !empty($a['synthetic']) ? '' : $a['name']);
    return '<a href="' . bk_e($ORDERS . '?' . http_build_query(array_filter(array('status' => $status, 'q' => $q)))) . '">' . bk_e($label) . '</a>';
}

/** What is left to pay on the orders of an account, those handed over told from those that wait, under the amount left. */
function due_left_lines($a)
{
    $h = '';
    if ($a['left']['served'] > 0.005) $h .= '<br>' . due_orders_link($a, bk_t('DuLeftServed', due_eur($a['left']['served'])), 'delivered');
    if ($a['left']['waiting'] > 0.005) $h .= '<br>' . due_orders_link($a, bk_t('DuLeftWaiting', due_eur($a['left']['waiting'])), 'open');
    return $h === '' ? '' : '<span class="due-mut">' . $h . '</span>';
}

/** State shown for an account: 'wait' when nothing but orders not served yet is left to pay. */
function due_state($a)
{
    $s = bk_account_state($a);
    return ($s === 'due' || $s === 'partial') && $a['left']['waiting'] > 0.005 && $a['left']['waiting'] >= $a['remaining'] - 0.005 ? 'wait' : $s;
}

function due_state_label($state)
{
    return $state === 'wait' ? bk_t('DuStateWait') : bk_account_state_label($state);
}

/** Display name of an account. */
function due_name($a)
{
    if ($a['name'] !== '') return $a['name'];
    if ($a['account'] === 'ANON') return bk_t('DuAnon');
    return $a['licence'] !== '' ? $a['licence'] : bk_t('DuNoLicence');
}

// Mark of the forms of this display (bk_idem_of): a double click writes one line, not two.
$FORM = bin2hex(random_bytes(12));
function due_mark()
{
    global $FORM;
    return bk_csrf_field() . '<input type="hidden" name="form" value="' . $FORM . '">';
}

$accounts = bk_accounts($TOUR);

/** Is this journal line the record of a movement made through a payment provider? */
function due_ext_line($id)
{
    global $TOUR;
    return (bool) safe_fetch(safe_r_sql("SELECT BlgId FROM BookingLedger WHERE BlgId = " . intval($id) . " AND BlgTournament = $TOUR
        AND BlgProvider <> 'manual'"));
}

/** bk_accounts() row of an account that can be opened and written to (summary line excluded). */
function due_row($acc)
{
    global $accounts;
    if ($acc === BK_SHOP_SUMMARY) return null;
    return $accounts[$acc] ?? bk_accounts_tech($accounts, $acc);
}

// Writes: each one is a journal line; then back to the page (post/redirect/get).
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $act = (string) ($_POST['act'] ?? '');
    $acc = (string) ($_POST['acc'] ?? '');
    $form = (string) ($_POST['form'] ?? '');
    $back = array('a' => $acc, 'sort' => (string) ($_POST['sort'] ?? ''));
    $done = '';
    if (!bk_csrf_check()) {
        $done = 'csrf';
    } elseif (isset($_POST['refund_done'])) {
        bk_refund_done($TOUR, intval($_POST['refund_done']), $WHO);
        $done = 'refund_done';
    } elseif ($act === 'pay' || $act === 'refund') {
        $amount = bk_money_in($_POST['amount'] ?? '');
        if (!due_row($acc)) {
            $done = 'unknown';
        } elseif ($amount <= 0) {
            $done = 'amount';
        } elseif ($act === 'pay' && !due_can_collect($_POST['method'] ?? '')) {
            $done = 'means';
        } else {
            $note = trim((string) ($_POST['note'] ?? ''));
            $method = (string) ($_POST['method'] ?? '');
            $date = (string) ($_POST['date'] ?? '');
            $ref = bk_cheque_ref($method, $_POST['ref'] ?? '');
            $id = bk_ledger_add($TOUR, $acc, $act === 'pay' ? 'payment' : 'refund', $amount, $method,
                $date, $note !== '' ? $note : bk_t($act === 'pay' ? 'KindPayment' : 'KindRefund'), $WHO, 0,
                array('ref' => $ref, 'idem' => bk_idem_of($form, $act, $acc, $amount, $method, $date, $ref, $note)));
            $done = !$id ? 'amount' : (bk_ledger_existing() ? 'again' : $act);
        }
    } elseif ($act === 'waive' && $CAN_WAIVE) {
        // The rest as it stands now, not an amount sent by the page.
        $row = due_row($acc);
        $left = $row ? bk_account($TOUR, $acc)['remaining'] : 0.0;
        if (!$row) {
            $done = 'unknown';
        } elseif (trim((string) ($_POST['reason'] ?? '')) === '') {
            $done = 'waive_reason';
        } elseif ($left <= 0.005) {
            // Nothing left, because the first click has just offered it.
            $done = bk_ledger_by_idem($TOUR, bk_idem_of($form, 'waive', $acc)) ? 'again' : 'waive_none';
        } else {
            $ok = bk_ledger_waive($TOUR, $acc, $left, (string) $_POST['reason'], $WHO, 0, bk_idem_of($form, 'waive', $acc));
            $done = !$ok ? 'waive_none' : (bk_ledger_existing() ? 'again' : 'waive');
        }
    } elseif ($act === 'ext') {
        // An action of a payment provider (pay-lib.php): refund made through it…
        $done = '';
        foreach (aut_pay_ask('admin_post', $TOUR, $_POST, $WHO) as $r) {
            if (is_array($r)) $_SESSION['BK_DuesMsg'] = array(!empty($r['ok']) ? 'ok' : 'err', (string) ($r['msg'] ?? ''));
        }
    } elseif (($act === 'cancel' || $act === 'reject') && due_ext_line(intval($_POST['id'] ?? 0))) {
        // Money moved at the provider: the line follows it, never the other way round.
        $done = $act . '_no';
    } elseif ($act === 'cancel') {
        $done = bk_ledger_cancel($TOUR, intval($_POST['id'] ?? 0), $WHO) ? 'cancel' : 'cancel_no';
    } elseif ($act === 'reject') {
        $done = bk_ledger_reject($TOUR, intval($_POST['id'] ?? 0), $WHO) ? 'reject' : 'reject_no';
    } elseif ($act === 'club') {
        $amounts = array();
        $r = array('count' => 0, 'total' => 0.0, 'existing' => false);
        $means = due_can_collect($_POST['method'] ?? '');
        foreach ((array) ($_POST['amt'] ?? array()) as $k => $v) $amounts[(string) $k] = bk_money_in($v);
        if ($means) $r = bk_ledger_pay_club($TOUR, (string) ($_POST['club'] ?? ''), $amounts, (string) ($_POST['method'] ?? ''),
            (string) ($_POST['date'] ?? ''), (string) ($_POST['note'] ?? ''), $WHO, (string) ($_POST['ref'] ?? ''), $form);
        $back = array('sort' => (string) ($_POST['sort'] ?? ''), 'n' => $r['count'], 'tot' => $r['total']);
        $done = !$means ? 'means' : (!$r['count'] ? 'club_none' : ($r['existing'] ? 'again' : 'club'));
    }
    header('Location: ' . due_url($back + array('done' => $done)));
    exit;
}

// Treasurer's documents: the journal as CSV, the cheque deposit slip as PDF.
if (!empty($_GET['csv'])) {
    require_once dirname(__DIR__) . '/lib/ledger-export.php';
    bk_ledger_csv_send($TOUR, 'payments-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($_SESSION['TourCode'] ?? '')) . '.csv');
}
if (($_GET['pdf'] ?? '') === 'cheques') {
    require_once dirname(__DIR__) . '/lib/ledger-export.php';
    bk_ledger_pdf_send(bk_cheque_slip_pdf($TOUR), 'cheques-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($_SESSION['TourCode'] ?? '')) . '.pdf');
}

// PDF: receipt of one account, or the list.
if (($_GET['pdf'] ?? '') !== '') {
    require_once dirname(__DIR__) . '/lib/ledger-pdf.php';
    $acc = (string) ($_GET['a'] ?? '');
    if ($_GET['pdf'] === 'acc' && due_row($acc)) {
        $a = bk_account($TOUR, $acc);
        if ($a['name'] === '') $a['name'] = due_name(due_row($acc));
        bk_ledger_pdf_send(bk_ledger_pdf_build($TOUR, bk_t('ReceiptTitle'), function ($pdf) use ($a) {
            bk_ledger_pdf_account($pdf, $a);
        }), 'recu-' . $acc . '.pdf');
    }
    $list = array_filter($accounts, function ($a) { return $a['due'] > 0 || $a['moves'] > 0; });
    uasort($list, function ($x, $y) { return strcasecmp(due_name($x), due_name($y)); });
    foreach ($list as $k => $a) $list[$k]['name'] = due_name($a);
    bk_ledger_pdf_send(bk_ledger_pdf_build($TOUR, bk_t('Payments'), function ($pdf) use ($list) {
        bk_ledger_pdf_list($pdf, $list, bk_t('Payments'), bk_t('SituationOn', bk_now_local_text()));
    }, false), 'payments.pdf');
}

$messages = array(
    'csrf' => array('err', bk_t('SessionExpired')),
    'refund_done' => array('ok', bk_t('DuRefundDoneMsg')),
    'unknown' => array('err', bk_t('DuUnknownAcc')),
    'amount' => array('err', bk_t('DuBadAmount', due_in(12.5))),
    'means' => array('err', bk_t('DuBadMeans')),
    'pay' => array('ok', bk_t('DuPaySaved')),
    'refund' => array('ok', bk_t('DuRefundSaved')),
    'again' => array('ok', bk_t('DuAlready')),
    'cancel' => array('ok', bk_t('DuCancelled')),
    'waive' => array('ok', bk_t('DuWaiveSaved')),
    'waive_reason' => array('err', bk_t('DuWaiveNoReason')),
    'waive_none' => array('err', bk_t('DuWaiveNothing')),
    'cancel_no' => array('err', bk_t('DuAlreadyCancelled')),
    'reject' => array('ok', bk_t('DuRejected')),
    'reject_no' => array('err', bk_t('DuRejectNo')),
    'club' => array('ok', bk_t('DuClubSaved', array('n' => intval($_GET['n'] ?? 0), 'total' => due_eur((float) ($_GET['tot'] ?? 0))))),
    'club_none' => array('err', bk_t('DuClubNone')),
);
$msg = $messages[(string) ($_GET['done'] ?? '')] ?? null;
if (isset($_SESSION['BK_DuesMsg'])) { $msg = $_SESSION['BK_DuesMsg']; unset($_SESSION['BK_DuesMsg']); }

$sort = (string) ($_GET['sort'] ?? 'name');
if (!in_array($sort, array('name', 'club', 'due', 'remaining'), true)) $sort = 'name';
$rows = array_values(array_filter($accounts, function ($a) { return $a['due'] > 0 || $a['moves'] > 0 || $a['count'] > 0; }));
usort($rows, function ($x, $y) use ($sort) {
    if ($sort === 'due') return $y['due'] <=> $x['due'];
    if ($sort === 'remaining') return $y['remaining'] <=> $x['remaining'];
    if ($sort === 'club') return strcasecmp($x['club_code'] . due_name($x), $y['club_code'] . due_name($y));
    return strcasecmp(due_name($x), due_name($y));
});

$tot = array('due' => 0.0, 'paid' => 0.0, 'waived' => 0.0, 'remaining' => 0.0, 'over' => 0.0, 'ext_paid' => 0.0, 'waiting' => 0.0);
$clubs = array();   // club code => [name, count, total] of what is left to pay
$nOver = $nExt = $nWait = 0;   // accounts to give money back to, with a movement of a payment provider, with orders not served and not paid
foreach ($rows as $a) {
    $tot['due'] += $a['due']; $tot['paid'] += $a['paid']; $tot['waived'] += $a['waived']; $tot['ext_paid'] += $a['ext_paid'] ?? 0;
    if ($a['remaining'] < -0.005) $nOver++;
    if (!empty($a['ext'])) $nExt++;
    if ($a['left']['waiting'] > 0.005) { $nWait++; $tot['waiting'] += $a['left']['waiting']; }
    if ($a['remaining'] > 0) $tot['remaining'] += $a['remaining']; else $tot['over'] -= $a['remaining'];
    if ($a['remaining'] > 0.005 && $a['club_code'] !== '') {
        if (!isset($clubs[$a['club_code']])) $clubs[$a['club_code']] = array('name' => $a['club_name'], 'count' => 0, 'total' => 0.0);
        $clubs[$a['club_code']]['count']++;
        $clubs[$a['club_code']]['total'] += $a['remaining'];
    }
}
ksort($clubs);

// The warning of the menu follows what this page just read.
require_once dirname(__DIR__) . '/lib/targets.php';
bk_attention_money($TOUR, $nOver > 0);
$cfg = bk_comp_config($TOUR);
$noTariff = (float) $cfg->BcFee <= 0 && !bk_pricing_is_advanced(bk_pricing_norm($cfg->BcPricing ?? ''));
$tour = safe_fetch(safe_r_sql("SELECT ToName FROM Tournament WHERE ToId = $TOUR"));
$today = bk_today();

/**
 * Method options, $sel selected. A payment: the means the server allows. Money given back may
 * leave another way than it came: every means, the online one only when it is allowed.
 */
function due_methods($sel, $act = 'pay')
{
    global $methods, $collect;
    $h = '<option value="">—</option>';
    foreach ($act === 'pay' ? $collect : array_diff_key($methods, array('online' => 1)) + $collect as $k => $l) $h .= '<option value="' . bk_e($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . bk_e($l) . '</option>';
    return $h;
}

/** Cheque number of a payment (kept for a cheque only, bk_cheque_ref). */
function due_cheque_field()
{
    return '<label>' . bk_e(bk_t('DuChequeNo')) . ' <input type="text" name="ref" maxlength="30" size="10" autocomplete="off"'
        . ' placeholder="' . bk_e(bk_t('DuChequeNoPh')) . '"></label>';
}

/** Payment or refund form of an account. */
function due_form($act, $acc, $amount, $method, $sort, $label)
{
    global $today;
    return '<form method="post" class="due-form">' . due_mark()
        . '<input type="hidden" name="act" value="' . $act . '"><input type="hidden" name="acc" value="' . bk_e($acc) . '">'
        . '<input type="hidden" name="sort" value="' . bk_e($sort) . '">'
        . '<label>' . bk_e(bk_t('ColAmount')) . ' <input type="text" name="amount" inputmode="decimal" size="7" value="'
        . ($amount > 0 ? bk_e(due_in($amount)) : '') . '" required> ' . bk_e(bk_currency(bk_money_tour())) . '</label>'
        . '<label>' . bk_e(bk_t('ColMeans')) . ' <select name="method">' . due_methods($method, $act) . '</select></label>'
        . ($act === 'pay' ? due_cheque_field() : '')
        . '<label>' . bk_e(bk_t('ColDate')) . ' <input type="date" name="date" value="' . bk_e($today) . '" max="' . bk_e($today) . '"></label>'
        . '<label class="due-note">' . bk_e(bk_t('DuNote')) . ' <input type="text" name="note" maxlength="120" placeholder="' . bk_e(bk_t('DuNotePh')) . '"></label>'
        . '<button type="submit" class="due-btn' . ($act === 'refund' ? ' due-btn-warn' : '') . '">' . bk_e($label) . '</button></form>';
}

/** Small form acting on one journal line (cancel, reject), with a confirmation. */
function due_line_form($act, $acc, $id, $label, $confirm)
{
    return '<form method="post" style="display:inline-block;margin:1px 2px" onsubmit="return confirm('
        . htmlspecialchars(json_encode($confirm, JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ')">' . bk_csrf_field()
        . '<input type="hidden" name="act" value="' . $act . '"><input type="hidden" name="acc" value="' . bk_e($acc) . '">'
        . '<input type="hidden" name="id" value="' . intval($id) . '">'
        . '<button type="submit" class="due-btn due-btn-light due-btn-sm">' . bk_e($label) . '</button></form>';
}

/**
 * Who recorded a journal line: the organiser's name, or the volunteer of a stand (their
 * current label: a volunteer without a licence becomes "Volunteer no. X" once erased).
 */
function due_by($m, $standNames)
{
    $by = (string) $m->BlgBy;
    if (intval($m->BlgStaff) > 0 && function_exists('shp_staff_label')) $by = shp_staff_label(intval($m->BlgStaff));
    if (intval($m->BlgStand) > 0 && isset($standNames[intval($m->BlgStand)])) $by .= ' · ' . $standNames[intval($m->BlgStand)];
    return $by;
}

$PAGE_TITLE = bk_t('Payments');
$JS_SCRIPT = aut_adm_assets();
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

echo '<style>
#bkdue h2 { font-size:14px; color:#0254a8; margin:12px 0 6px; }
#bkdue .due-sub { color:#4c4e50; font-size:13px; margin:0 0 10px; }
#bkdue .due-kpis { display:grid; grid-template-columns:repeat(auto-fill, minmax(170px, 1fr)); gap:8px; margin:0 0 10px; }
#bkdue .due-kpi { background:#fff; border:1px solid #d2d4d6; border-top:3px solid #0254a8; border-radius:8px; padding:6px 10px;
    box-shadow:0 1px 3px rgba(0,0,0,.08); }
#bkdue .due-kpi b { display:block; font-size:17px; color:#01367c; }
#bkdue .due-kpi span { font-size:12px; color:#4c4e50; }
#bkdue .due-kpi.warn { border-top-color:#ff5043; }
#bkdue .due-kpi.warn b { color:#a32019; }
#bkdue .due-scroll { overflow-x:auto; }
#bkdue table { border-collapse:collapse; width:100%; font-size:13px; background:#fff; }
#bkdue th, #bkdue td { border:1px solid #d2d4d6; padding:4px 7px; text-align:left; vertical-align:top; }
#bkdue th { background:#f0f4ff; color:#01367c; white-space:nowrap; }
#bkdue th a { color:#01367c; text-decoration:none; }
#bkdue th a.on { text-decoration:underline; }
#bkdue .num { text-align:right; white-space:nowrap; }
#bkdue tr.tot td { background:#eef4fb; font-weight:700; color:#01367c; }
#bkdue .due-mut { font-size:12px; color:#7d8183; }
#bkdue .due-btn { padding:4px 10px; border:1px solid #0254a8; border-radius:5px; background:#0254a8; color:#fff;
    font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-block; }
#bkdue .due-btn-light { background:#fff; color:#0254a8; }
#bkdue .due-btn-warn { background:#c0392b; border-color:#c0392b; }
#bkdue .due-btn-sm { padding:3px 9px; font-size:12px; }
#bkdue .due-msg { padding:6px 10px; border-radius:6px; margin:0 0 10px; font-size:13px; }
#bkdue .due-msg-ok { background:#d2f4cd; border:1px solid #75ae77; color:#1d6b21; }
#bkdue .due-msg-err { background:#fdf0ef; border:1px solid #e8b4ae; color:#8b1a1a; }
#bkdue .due-msg-info { background:#fff8e1; border:1px solid #f0d58c; color:#6b5300; }
#bkdue .due-state { display:inline-block; padding:2px 8px; border-radius:10px; font-size:12px; font-weight:600; white-space:nowrap; }
#bkdue .st-due { background:#fdf0ef; color:#a32019; }
#bkdue .st-partial { background:#fff3d6; color:#8a5a00; }
#bkdue .st-wait { background:#e3edfb; color:#01367c; }
#bkdue .due-parts { margin:0 0 4px; padding-left:20px; font-size:13px; }
#bkdue .due-mut a { color:#0254a8; }
#bkdue .st-settled { background:#d2f4cd; color:#1d6b21; }
#bkdue .st-over { background:#e7defa; color:#5b2a9e; }
#bkdue .st-none { background:#eceff1; color:#4c4e50; }
#bkdue .due-filters { display:flex; flex-wrap:wrap; gap:8px; align-items:center; margin:0 0 10px; }
#bkdue .due-filters button { padding:5px 11px; border:1px solid #c9d6ee; border-radius:14px; background:#fff; cursor:pointer; font-size:13px; }
#bkdue .due-filters button.warn { border-color:#c0392b; color:#a32019; font-weight:600; }
#bkdue .due-filters button.on { background:#0254a8; border-color:#0254a8; color:#fff; }
#bkdue .due-filters input { padding:5px 9px; border:1px solid #d2d4d6; border-radius:6px; font-size:13px; min-width:220px; }
#bkdue .due-form { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; margin:6px 0; }
#bkdue .due-form label { display:flex; flex-direction:column; font-size:12px; color:#4c4e50; gap:2px; }
#bkdue .due-form input, #bkdue .due-form select { padding:5px 7px; border:1px solid #d2d4d6; border-radius:6px; font-size:13px; }
#bkdue .due-note input { width:180px; }
#bkdue details.due-box { border:1px solid #c9d6ee; border-radius:8px; padding:8px 12px; margin:0 0 12px; background:#fff; }
#bkdue details.due-box > summary { cursor:pointer; font-weight:600; color:#01367c; }
#bkdue .due-panel { border:2px solid #0254a8; border-radius:10px; padding:8px 12px; margin:0 0 12px; background:#fbfcff; }
#bkdue tr.is-cancelled td { color:#9a9ea1; text-decoration:line-through; }
#bkdue tr.is-cancelled td.keep { text-decoration:none; }
#bkdue tr.due-line td { border-top:none; border-bottom:none; font-size:12px; color:#4c4e50; padding-top:1px; padding-bottom:1px; }
</style>';

echo aut_adm_open('booking/admin/dues.php', bk_t('Payments'), '', '', bk_e(bk_t('DuFoot'))) . '<div id="bkdue"><p class="due-sub">' . bk_e($tour->ToName ?? '') . ' — '
    . bk_e(bk_t(count($rows) > 1 ? 'DuAccountsMany' : 'DuAccountsOne', count($rows))) . ' · ' . bk_e(bk_t('DuScope')) . '</p>';

if ($adopted && !empty($adopted['ok'])) {
    echo '<div class="due-msg due-msg-info">' . bk_t('DuAdopted', bk_e($CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/competition.php')) . '</div>';
}
if ($msg) echo '<div class="due-msg due-msg-' . ($msg[0] === 'ok' ? 'ok" data-sa-toast' : 'err"') . '>' . bk_e($msg[1]) . '</div>';

$cfgUrl = bk_e($CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/competition.php');
if (!bk_comp_payments_on($cfg)) {
    echo '<div class="due-msg due-msg-info">' . bk_t('DuPayOff', $cfgUrl) . '</div>';
} elseif ($noTariff) {
    echo '<div class="due-msg due-msg-info">' . bk_t('DuNoTariff', array('zero' => bk_e(due_eur(0)), 'url' => $cfgUrl)) . '</div>';
}

echo '<div class="due-kpis">'
    . '<div class="due-kpi"><b>' . due_eur($tot['due']) . '</b><span>' . bk_e(bk_t('TotalDue')) . '</span></div>'
    . '<div class="due-kpi"><b>' . due_eur($tot['paid'] - $tot['waived']) . '</b><span>' . bk_e(bk_t('DuCollected')
        . ($nExt ? ' — ' . bk_t('DuOnlinePart', due_eur($tot['ext_paid'])) : '')) . '</span></div>'
    . ($tot['waived'] > 0.005 ? '<div class="due-kpi"><b>' . due_eur($tot['waived']) . '</b><span>' . bk_e(bk_t('DuOffered')) . '</span></div>' : '')
    . '<div class="due-kpi' . ($tot['remaining'] > 0.005 ? ' warn' : '') . '"><b>' . due_eur($tot['remaining']) . '</b><span>' . bk_e(bk_t('DuToCollect')
        . ($tot['waiting'] > 0.005 ? ' — ' . bk_t('DuWaitPart', due_eur($tot['waiting'])) : '')) . '</span></div>'
    . ($tot['over'] > 0.005 ? '<div class="due-kpi warn"><b>' . due_eur($tot['over']) . '</b><span>' . bk_e(bk_t('DuOverToReturn')) . '</span></div>' : '')
    . '</div>';

// Refunds owed after the server removed a paid registration (anonymisation of a licensee,
// AUTH anonymise-lib.php). Club and amount only: the person has been anonymised.
$refunds = bk_refunds_of($TOUR);
if ($refunds) {
    $pending = array_filter($refunds, function ($f) { return !intval($f->BfDone); });
    echo '<div class="due-msg ' . ($pending ? 'due-msg-err' : 'due-msg-ok') . '">'
        . '<b>' . bk_e(bk_t($pending ? 'DuRefundToDo' : 'DuRefundsDone')) . '</b> — ' . bk_e(bk_t('DuRefundWhy'))
        . '<ul style="margin:6px 0 0 18px">';
    foreach ($refunds as $f) {
        $club = bk_e(trim($f->BfClubCode . ' ' . $f->BfClubName));
        // Who it was, unless the archer has been anonymised since (lib/clubmoves.php, anonymise-lib.php).
        $what = ($f->BfReason === 'CLUBMOVE' && $f->BfLabel !== ''
                ? bk_t('DuRefundLineMove', array('club' => $club, 'who' => bk_e($f->BfLabel), 'amount' => bk_e(due_eur($f->BfAmount))))
                : bk_t('DuRefundLine', array('club' => $club, 'amount' => bk_e(due_eur($f->BfAmount)))))
            . (isset($methods[$f->BfMethod]) ? ' (' . bk_e($methods[$f->BfMethod]) . ')' : '')
            . ' — ' . bk_e(bk_t('DuReportedOn', bk_date_fr($f->BfCreated)));
        if (intval($f->BfDone)) {
            echo '<li style="opacity:.75">' . $what . ' — ' . bk_e(bk_t('DuRefundedOn', bk_date_fr($f->BfDoneAt)))
                . ($f->BfDoneBy !== '' ? ' (' . bk_e($f->BfDoneBy) . ')' : '') . '</li>';
        } else {
            echo '<li>' . $what . ' <form method="post" style="display:inline"'
                . ' onsubmit="return confirm(' . htmlspecialchars(json_encode(bk_t('DuRefundConfirm'), JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ')">' . bk_csrf_field()
                . '<button type="submit" name="refund_done" value="' . intval($f->BfId) . '" class="due-btn due-btn-sm">'
                . bk_e(bk_t('DuRefundDoneBtn')) . '</button></form></li>';
        }
    }
    echo '</ul></div>';
}

// Detail of one account: what is due, line by line, and every movement.
$open = (string) ($_GET['a'] ?? '');
$standNames = array();
if (bk_shp()) foreach (shp_stands($TOUR, false) as $sid => $sd) $standNames[intval($sid)] = (string) $sd->SdName;
if ($open === BK_SHOP_SUMMARY && isset($accounts[$open])) {
    // Sales without a name: one line per visitor, and the counter.
    $sum = $accounts[$open];
    echo '<div class="due-panel" id="detail"><p style="float:right;margin:0"><a class="due-btn due-btn-light" href="'
        . bk_e(due_url(array('sort' => $sort))) . '">' . bk_e(bk_t('Close')) . '</a></p>'
        . aut_adm_title('h2', $sum['name'], bk_e(bk_t('DuShopNoAccountHint')), ' style="margin-top:0"')
        . '<div class="due-scroll"><table><tr><th>' . bk_e(bk_t('DuCustomer')) . '</th><th class="num">' . bk_e(bk_t('TotalDue')) . '</th>'
        . '<th class="num">' . bk_e(bk_t('ColPaid')) . '</th><th class="num">' . bk_e(bk_t('ColLeft')) . '</th><th>'
        . bk_e(bk_t('ColState')) . '</th><th></th></tr>';
    foreach ($sum['accounts'] as $k => $t) {
        $state = due_state($t);
        echo '<tr><td>' . bk_e(due_name($t)) . '</td><td class="num">' . due_eur($t['due']) . '</td>'
            . '<td class="num">' . due_eur($t['paid']) . '</td><td class="num"><b>' . due_eur($t['remaining']) . '</b>' . due_left_lines($t) . '</td>'
            . '<td><span class="due-state st-' . $state . '">' . bk_e(due_state_label($state)) . '</span></td>'
            . '<td><a class="due-btn due-btn-sm' . ($state === 'due' || $state === 'partial' ? '' : ' due-btn-light') . '" href="'
            . bk_e(due_url(array('a' => $k, 'sort' => $sort))) . '#detail">'
            . bk_e(bk_t(in_array($state, array('due', 'partial', 'wait'), true) ? 'DuCollect' : 'DuDetail')) . '</a></td></tr>';
    }
    echo '<tr class="tot"><td>' . bk_e(bk_t('SsTotal')) . '</td><td class="num">' . due_eur($sum['due']) . '</td>'
        . '<td class="num">' . due_eur($sum['paid']) . '</td><td class="num">' . due_eur($sum['remaining']) . '</td><td colspan="2"></td></tr>'
        . '</table></div></div>';
} elseif ($open !== '' && ($row = due_row($open))) {
    $acc = bk_account($TOUR, $open);
    $kinds = bk_ledger_kinds();
    $acc['left'] = $row['left'];
    $state = due_state($acc);
    echo '<div class="due-panel" id="detail"><p style="float:right;margin:0">'
        . '<a class="due-btn due-btn-light" href="' . bk_e(due_url(array('a' => $open, 'pdf' => 'acc'))) . '" target="_blank">'
        . '<img src="' . $CFG->ROOT_DIR . 'Common/Images/pdf_small.gif" alt="" style="vertical-align:middle"> ' . bk_e(bk_t('ReceiptTitle')) . '</a> '
        . '<a class="due-btn due-btn-light" href="' . bk_e(due_url(array('sort' => $sort))) . '">' . bk_e(bk_t('Close')) . '</a></p>'
        . '<h2 style="margin-top:0">' . bk_e(due_name($row)) . '</h2><p class="due-sub">'
        . bk_e(implode(' · ', array_filter(array($row['licence'] !== '' ? bk_t('LicenceX', $row['licence']) : '',
            trim($row['club_code'] . ' ' . $row['club_name']),
            $row['decl'] !== '' ? bk_t('DuPlanned', $row['decl']) : ''))))
        . '</p>';

    echo '<div class="due-scroll"><table><tr><th>' . bk_e(bk_t('DuConsumption')) . '</th><th class="num">' . bk_e(bk_t('ColAmount')) . '</th></tr>';
    foreach ($acc['registrations'] as $r) {
        echo '<tr><td><b>' . bk_e(bk_t('RegDepLine', intval($r['session']))) . '</b> — ' . bk_e($r['category'])
            . ' <span class="due-mut">(' . bk_e(bk_t($r['online'] ? 'DuOnline' : 'DuInIanseo')) . ')</span></td>'
            . '<td class="num"><b>' . due_eur($r['price']) . '</b></td></tr>';
        foreach ($r['lines'] as $l) {
            echo '<tr class="due-line"><td>&nbsp;&nbsp;&nbsp;' . bk_e($l['label']) . '</td><td class="num">' . due_eur($l['amount']) . '</td></tr>';
        }
    }
    $lastOrder = 0;
    foreach ($acc['shp_lines'] as $s) {
        if ($s['order'] !== $lastOrder) {
            $lastOrder = $s['order'];
            echo '<tr><td colspan="2"><b>' . due_orders_link($row, bk_t('DuShpLine', array('stand' => $s['stand'] !== '' ? $s['stand'] : bk_t('DuShpTitle'),
                'number' => $s['number'])), 'all', $s['number']) . '</b> <span class="due-state st-' . ($s['status'] === 'delivered' ? 'settled' : 'wait') . '">'
                . bk_e(shp_status_label($s['status'])) . '</span> <span class="due-mut">' . bk_e(bk_date_fr($s['date']) . ' ' . due_hm($s['date'])
                . ($s['tab'] ? ' · ' . bk_t('DuOnTab') : '')) . '</span></td></tr>';
        }
        echo '<tr class="due-line"><td>&nbsp;&nbsp;&nbsp;' . bk_e($s['label']) . ' <span class="due-mut">' . intval($s['qty']) . ' × '
            . due_eur($s['unit']) . '</span></td><td class="num">' . due_eur($s['amount']) . '</td></tr>';
    }
    if (!$acc['registrations'] && !$acc['shp_lines']) {
        echo '<tr><td colspan="2" class="due-mut">' . bk_e(bk_t('DuNothingDue')) . '</td></tr>';
    }
    echo '<tr class="tot"><td>' . bk_e(bk_t('TotalDue')) . '</td><td class="num">' . due_eur($acc['due']) . '</td></tr></table></div>';

    echo '<h2>' . bk_e(bk_t('DuHistory')) . '</h2>';
    if (!$acc['moves']) {
        echo '<p class="due-mut">' . bk_e(bk_t('DuNoMove')) . '</p>';
    } else {
        echo '<div class="due-scroll"><table><tr><th>' . bk_e(bk_t('ColDate')) . '</th><th>' . bk_e(bk_t('ColKind')) . '</th><th>'
            . bk_e(bk_t('ColMeans')) . '</th><th>' . bk_e(bk_t('ColLabel')) . '</th><th class="num">' . bk_e(bk_t('ColAmount')) . '</th><th>'
            . bk_e(bk_t('DuEnteredBy')) . '</th><th></th></tr>';
        $notes = aut_pay_line_notes($TOUR, $acc['moves'], true);
        foreach ($acc['moves'] as $m) {
            $cancelled = intval($m->BlgCancelled) > 0;
            $ext = (string) $m->BlgProvider !== 'manual';   // follows the provider: neither cancelled nor rejected by hand
            $note = $notes[intval($m->BlgId)] ?? array();
            echo '<tr' . ($cancelled ? ' class="is-cancelled"' : '') . '><td>' . bk_e(bk_date_fr($m->BlgWhen)) . '</td>'
                . '<td>' . bk_e($kinds[$m->BlgKind] ?? $m->BlgKind) . '</td>'
                . '<td>' . bk_e($methods[$m->BlgMethod] ?? '')
                . ($m->BlgMethod === 'cheque' && $m->BlgRef !== '' ? ' <span class="due-mut">' . bk_e(bk_t('DuChequeNoX', $m->BlgRef)) . '</span>' : '') . '</td>'
                . '<td>' . bk_e(($note['text'] ?? '') !== '' ? $note['text'] : $m->BlgLabel) . (intval($m->BlgGroup) ? ' <span class="due-mut">(' . bk_e(bk_t('DuGrouped')) . ')</span>' : '')
                . ((string) $m->BlgStatus === 'pending' ? ' <span class="due-mut">(' . bk_e(bk_t('CsvStatusPending')) . ')</span>' : '') . '</td>'
                . '<td class="num">' . due_eur($m->BlgAmount) . '</td>'
                . '<td class="keep due-mut">' . bk_e(due_by($m, $standNames)) . ' — ' . bk_e(bk_date_fr($m->BlgCreated) . ' ' . due_hm($m->BlgCreated)) . '</td>'
                . '<td class="keep">';
            if ($cancelled) {
                echo '<span class="due-mut">' . bk_e(bk_ledger_off_word($m)) . '</span>';
            } elseif ($ext) {
                echo $note['html'] ?? '';
            } elseif ($m->BlgKind !== 'cancel') {
                echo due_line_form('cancel', $open, $m->BlgId, bk_t('CancelBtn'), bk_t('DuCancelConfirm'));
                if ($m->BlgKind === 'payment' && $m->BlgStatus === 'done') {
                    echo due_line_form('reject', $open, $m->BlgId, bk_t($m->BlgMethod === 'cheque' ? 'DuRejectCheque' : 'DuRejectOther'),
                        bk_t('DuRejectConfirm'));
                }
            }
            echo '</td></tr>';
        }
        echo '<tr class="tot"><td colspan="4">' . bk_e(bk_t('TotalPaid')) . '</td><td class="num">' . due_eur($acc['paid']) . '</td><td colspan="2"></td></tr>'
            . ($acc['waived'] > 0.005 ? '<tr><td colspan="4" class="num due-mut">' . bk_e(bk_t('TotalWaived')) . '</td><td class="num due-mut">'
                . due_eur($acc['waived']) . '</td><td colspan="2"></td></tr>' : '')
            . '</table></div>';
    }

    echo '<p style="font-size:16px;margin:12px 0 4px"><span class="due-state st-' . $state . '">'
        . bk_e(due_state_label($state)) . '</span> '
        . ($state === 'over' ? bk_e(bk_t('DuOverX')) . ' <b>' . due_eur(-$acc['remaining']) . '</b>'
            : bk_e(bk_t('DuLeftX')) . ' <b>' . due_eur(max(0, $acc['remaining'])) . '</b>') . '</p>'
        . ($acc['left']['shop'] > 0.005 ? '<ul class="due-parts">'
            . ($acc['left']['reg'] > 0.005 ? '<li>' . bk_e(bk_t('DuLeftRegs', due_eur($acc['left']['reg']))) . '</li>' : '')
            . ($acc['left']['served'] > 0.005 ? '<li>' . due_orders_link($row, bk_t('DuLeftServed', due_eur($acc['left']['served'])), 'delivered') . '</li>' : '')
            . ($acc['left']['waiting'] > 0.005 ? '<li>' . due_orders_link($row, bk_t('DuLeftWaiting', due_eur($acc['left']['waiting'])), 'open') . '</li>' : '')
            . '</ul><p class="due-mut" style="margin:0 0 6px">' . bk_e(bk_t('DuLeftHint')) . '</p>' : '');
    $extHtml = implode('', aut_pay_ask('admin', $TOUR, $open));
    echo $extHtml;
    echo due_form('pay', $open, max(0, $acc['remaining']), $row['decl_method'], $sort, bk_t('DuCollect'));
    if ($CAN_WAIVE && $acc['remaining'] > 0.005) {
        // Offer the rest: settles the account without money (organising club, volunteer, judge…).
        echo '<details class="due-box" style="margin-top:8px"><summary>' . bk_e(bk_t('DuWaiveTitle')) . '</summary>'
            . '<p class="due-mut" style="margin:6px 0">' . bk_e(bk_t('DuWaiveHint')) . '</p>'
            . '<form method="post" class="due-form" onsubmit="return confirm('
            . htmlspecialchars(json_encode(bk_t('DuWaiveConfirm', due_eur($acc['remaining'])), JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ')">' . due_mark()
            . '<input type="hidden" name="act" value="waive"><input type="hidden" name="acc" value="' . bk_e($open) . '">'
            . '<input type="hidden" name="sort" value="' . bk_e($sort) . '">'
            . '<label class="due-note">' . bk_e(bk_t('DuWaiveReason')) . ' <input type="text" name="reason" maxlength="120" required placeholder="'
            . bk_e(bk_t('DuWaiveReasonPh')) . '"></label>'
            . '<button type="submit" class="due-btn due-btn-light">' . bk_e(bk_t('DuWaiveBtn', due_eur($acc['remaining']))) . '</button></form></details>';
    }
    if ($acc['paid'] > 0.005) {
        echo '<details class="due-box" style="margin-top:8px"' . ($state === 'over' && $extHtml === '' ? ' open' : '') . '><summary>' . bk_e(bk_t('DuRefund')) . '</summary>'
            . due_form('refund', $open, $state === 'over' ? -$acc['remaining'] : 0, '', $sort, bk_t('DuRefundSave'))
            . '</details>';
    }
    echo '</div>';
}

echo implode('', aut_pay_ask('admin', $TOUR, ''));

if (!$rows) {
    echo '<p class="due-mut"><i>' . bk_e(bk_t('DuNobody')) . '</i></p>';
} else {
    // Settle for a club: the organiser picks the club, then the amount of each archer —
    // prefilled with what each one still owes; or the registrations only; or a total shared
    // out (registrations first). One line per archer, tied by a group number.
    if ($clubs) {
        $clubSel = (string) ($_GET['club'] ?? '');
        $opts = '<option value="">' . bk_e(bk_t('ChooseDash')) . '</option>';
        foreach ($clubs as $code => $c) {
            $opts .= '<option value="' . bk_e($code) . '"' . ((string) $code === $clubSel ? ' selected' : '') . '>'
                . bk_e(trim($code . ' ' . $c['name']) . ' — ' . bk_t($c['count'] > 1 ? 'DuArchersMany' : 'DuArchersOne', intval($c['count']))
                . ', ' . due_eur($c['total'])) . '</option>';
        }
        echo '<details class="due-box" id="club"' . ($clubSel !== '' ? ' open' : '') . '><summary>' . bk_e(bk_t('DuClubTitle')) . '</summary>'
            . '<p class="due-mut" style="margin:6px 0">' . bk_e(bk_t('DuClubHint')) . '</p>'
            . '<form method="get" action="#club" class="due-form"><input type="hidden" name="sort" value="' . bk_e($sort) . '">'
            . '<label>' . bk_e(bk_t('Club')) . ' <select name="club" onchange="this.form.submit()">' . $opts . '</select></label>'
            . '<noscript><button type="submit" class="due-btn due-btn-light">' . bk_e(bk_t('DuShow')) . '</button></noscript></form>';
        if ($clubSel !== '' && isset($clubs[$clubSel])) {
            $members = array_filter($rows, function ($a) use ($clubSel) {
                return (string) $a['club_code'] === $clubSel && $a['remaining'] > 0.005;
            });
            $sum = array('rest' => 0.0, 'reg' => 0.0, 'shop' => 0.0);
            $lines = '';
            foreach ($members as $a) {
                $p = $a['left'];
                $sum['rest'] += $a['remaining']; $sum['reg'] += $p['reg']; $sum['shop'] += $p['shop'];
                $lines .= '<tr><td>' . bk_e(due_name($a)) . ($a['licence'] !== '' ? ' <span class="due-mut">' . bk_e($a['licence']) . '</span>' : '') . '</td>'
                    . '<td class="num">' . due_eur($a['remaining']) . '</td><td class="num">' . due_eur($p['reg']) . '</td>'
                    . '<td class="num">' . due_eur($p['shop']) . '</td>'
                    . '<td class="num"><input type="text" inputmode="decimal" size="7" class="due-amt" name="amt[' . bk_e($a['account']) . ']"'
                    . ' value="' . bk_e(due_in($a['remaining'])) . '" data-rest="' . $a['remaining'] . '"'
                    . ' data-reg="' . $p['reg'] . '" data-shop="' . $p['shop'] . '"> ' . bk_e(bk_currency($TOUR)) . '</td></tr>';
            }
            echo '<form method="post" id="due-club" onsubmit="return confirm(' . htmlspecialchars(json_encode(bk_t('DuClubConfirm'), JSON_UNESCAPED_UNICODE), ENT_QUOTES) . ')">' . due_mark()
                . '<input type="hidden" name="act" value="club"><input type="hidden" name="club" value="' . bk_e($clubSel) . '">'
                . '<input type="hidden" name="sort" value="' . bk_e($sort) . '">'
                . '<p class="due-fill" hidden>' . bk_e(bk_t('DuPrefill')) . ' '
                . '<button type="button" class="due-btn due-btn-light due-btn-sm" data-fill="rest">' . bk_e(bk_t('DuFillRest')) . '</button> '
                . '<button type="button" class="due-btn due-btn-light due-btn-sm" data-fill="reg">' . bk_e(bk_t('DuFillReg')) . '</button> '
                . '<button type="button" class="due-btn due-btn-light due-btn-sm" data-fill="none">' . bk_e(bk_t('DuFillNone')) . '</button>'
                . ' &nbsp; ' . bk_e(bk_t('DuSplitLabel')) . ' <input type="text" inputmode="decimal" size="8" id="due-club-total" aria-label="' . bk_e(bk_t('DuSplitAria')) . '"> '
                . bk_e(bk_currency($TOUR)) . ' <button type="button" class="due-btn due-btn-light due-btn-sm" id="due-club-split">' . bk_e(bk_t('DuSplit')) . '</button></p>'
                . '<div class="due-scroll"><table><tr><th>' . bk_e(bk_t('ColArcher')) . '</th><th class="num">' . bk_e(bk_t('DuLeftCol')) . '</th><th class="num">'
                . bk_e(bk_t('DuOfRegs')) . '</th><th class="num">' . bk_e(bk_t('DuOfShop')) . '</th><th class="num">' . bk_e(bk_t('DuCollectedCol')) . '</th></tr>' . $lines
                . '<tr class="tot"><td>' . bk_e(bk_t('SsTotal')) . '</td><td class="num">' . due_eur($sum['rest']) . '</td><td class="num">' . due_eur($sum['reg']) . '</td>'
                . '<td class="num">' . due_eur($sum['shop']) . '</td><td class="num" id="due-club-sum"></td></tr></table></div>'
                . '<p class="due-msg due-msg-info" id="due-club-warn" hidden></p>'
                . '<div class="due-form"><label>' . bk_e(bk_t('ColMeans')) . ' <select name="method">' . due_methods('') . '</select></label>'
                . due_cheque_field()
                . '<label>' . bk_e(bk_t('ColDate')) . ' <input type="date" name="date" value="' . bk_e($today) . '" max="' . bk_e($today) . '"></label>'
                . '<label class="due-note">' . bk_e(bk_t('DuNote')) . ' <input type="text" name="note" maxlength="80" placeholder="' . bk_e(bk_t('DuNoteClubPh')) . '"></label>'
                . '<button type="submit" class="due-btn">' . bk_e(bk_t('DuClubCollect')) . '</button></div>'
                . '<p class="due-mut">' . bk_e(bk_t('DuClubFoot')) . '</p></form>';
        } elseif ($clubSel !== '') {
            echo '<p class="due-mut">' . bk_e(bk_t('DuClubNothing')) . '</p>';
        }
        echo '</details>';
    }

    echo '<div class="due-filters" id="due-filters">'
        . '<button type="button" class="on" data-f="all">' . bk_e(bk_t('DuFAll')) . '</button>'
        . '<button type="button" data-f="open">' . bk_e(bk_t('StateDue')) . '</button>'
        . '<button type="button" data-f="settled">' . bk_e(bk_t('DuFSettled')) . '</button>'
        . '<button type="button" data-f="over"' . ($nOver ? ' class="warn"' : '') . '>' . bk_e(bk_t('DuFOver') . ($nOver ? ' (' . $nOver . ')' : '')) . '</button>'
        . ($nWait ? '<button type="button" data-f="wait">' . bk_e(bk_t('DuFWait') . ' (' . $nWait . ')') . '</button>' : '')
        . ($nExt ? '<button type="button" data-f="ext">' . bk_e(bk_t('PayOnline') . ' (' . $nExt . ')') . '</button>' : '')
        . '<input type="search" id="due-q" placeholder="' . bk_e(bk_t('DuSearchPh')) . '" aria-label="' . bk_e(bk_t('DuSearch')) . '">'
        . (bk_shp() && shp_settings($TOUR) ? '<a class="due-btn due-btn-light" style="margin-left:auto" href="' . bk_e($ORDERS . '?status=all') . '">' . bk_e(bk_t('DuOrders')) . '</a>'
            : '<span style="margin-left:auto"></span>')
        . '<a class="due-btn due-btn-light" href="' . bk_e(due_url(array('pdf' => 'list'))) . '" target="_blank">'
        . '<img src="' . $CFG->ROOT_DIR . 'Common/Images/pdf_small.gif" alt="" style="vertical-align:middle"> ' . bk_e(bk_t('DuList')) . '</a>'
        . '<a class="due-btn due-btn-light" href="' . bk_e(due_url(array('pdf' => 'cheques'))) . '" target="_blank">'
        . '<img src="' . $CFG->ROOT_DIR . 'Common/Images/pdf_small.gif" alt="" style="vertical-align:middle"> ' . bk_e(bk_t('DuSlip')) . '</a>'
        . '<a class="due-btn due-btn-light" href="' . bk_e(due_url(array('csv' => 1))) . '">' . bk_e(bk_t('DuCsv')) . '</a></div>';

    // Payer trust index (AUTH core): a badge beside the name, in its alert and block modes only.
    $trust = false;
    if (is_file(dirname(__DIR__, 2) . '/trust-lib.php')) {
        require_once dirname(__DIR__, 2) . '/trust-lib.php';
        $trust = !in_array(aut_trust_mode(), array('off', 'observe'), true);
        if ($trust) aut_trust_preload(array_values(array_filter(array_map(function ($a) { return aut_trust_subject($a['account']); }, $rows))));
    }
    $th = function ($key, $label, $num = false) use ($sort) {
        return '<th' . ($num ? ' class="num"' : '') . '><a class="' . ($sort === $key ? 'on' : '') . '" href="'
            . bk_e(due_url(array('sort' => $key))) . '">' . bk_e($label) . '</a></th>';
    };
    echo '<div class="due-scroll"><table id="due-table"><tr>' . $th('name', bk_t('ColArcher')) . $th('club', bk_t('Club'))
        . '<th class="num">' . bk_e(bk_t('ColDeps')) . '</th>' . $th('due', bk_t('TotalDue'), true) . '<th class="num">' . bk_e(bk_t('ColPaid')) . '</th>'
        . $th('remaining', bk_t('ColLeft'), true) . '<th>' . bk_e(bk_t('ColState')) . '</th><th></th></tr>';
    foreach ($rows as $a) {
        $state = due_state($a);
        $filter = in_array($state, array('due', 'partial'), true) ? 'open' : ($state === 'none' ? 'settled' : $state);
        if ($state !== 'wait' && $a['left']['waiting'] > 0.005) $filter .= ' wait';
        $search = mb_strtolower(due_name($a) . ' ' . $a['licence'] . ' ' . $a['club_code'] . ' ' . $a['club_name']);
        echo '<tr data-f="' . $filter . (!empty($a['ext']) ? ' ext' : '') . '" data-q="' . bk_e($search) . '"' . ($a['account'] === $open ? ' style="background:#eef4fb"' : '') . '>'
            . '<td>' . bk_e(due_name($a)) . ($a['licence'] !== '' ? ' <span class="due-mut">' . bk_e($a['licence']) . '</span>' : '')
            . ($trust ? aut_trust_badge($a['account'], $TOUR) : '')
            . ($a['decl'] !== '' ? '<br><span class="due-mut">' . bk_e(bk_t('DuPlannedShort', $a['decl'])) . '</span>' : '') . '</td>'
            . '<td>' . bk_e($a['club_name'] !== '' ? $a['club_name'] : $a['club_code']) . '</td>'
            . '<td class="num">' . ($a['count'] ? intval($a['count']) : '') . '</td>'
            . '<td class="num">' . due_eur($a['due']) . ($a['shop'] > 0 && $a['shop'] < $a['due'] - 0.004
                ? '<br><span class="due-mut">' . due_orders_link($a, bk_t($a['shp'] > 0 ? 'DuOfSalesX' : 'DuOfShopX', due_eur($a['shop']))) . '</span>' : '') . '</td>'
            . '<td class="num">' . due_eur($a['paid']) . '</td>'
            . '<td class="num"><b>' . due_eur($a['remaining']) . '</b>' . due_left_lines($a) . '</td>'
            . '<td><span class="due-state st-' . $state . '">' . bk_e(due_state_label($state)) . '</span></td>'
            . '<td><a class="due-btn due-btn-sm' . (in_array($state, array('due', 'partial', 'over'), true) ? '' : ' due-btn-light')
            . ($state === 'over' ? ' due-btn-warn' : '') . '" href="' . bk_e(due_url(array('a' => $a['account'], 'sort' => $sort))) . '#detail">'
            . bk_e(bk_t($state === 'over' ? 'DuRefund' : (in_array($state, array('due', 'partial', 'wait'), true) ? 'DuCollect' : 'DuDetail'))) . '</a></td></tr>';
    }
    echo '<tr class="tot"><td colspan="3">' . bk_e(bk_t(count($rows) > 1 ? 'TotalAccountsMany' : 'TotalAccountsOne', count($rows))) . '</td>'
        . '<td class="num">' . due_eur($tot['due']) . '</td><td class="num">' . due_eur($tot['paid']) . '</td>'
        . '<td class="num">' . due_eur($tot['remaining'] - $tot['over']) . '</td><td colspan="2"></td></tr></table></div>';
    $seps = bk_number_seps();
    $fmt = array('dec' => $seps['dec'], 'th' => $seps['thousands'], 'cur' => bk_currency($TOUR), 'over' => bk_t('DuSplitOver'));

    echo '<script>
(function () {
  var box = document.getElementById("due-filters"); if (!box) return;
  var rows = document.querySelectorAll("#due-table tr[data-f]");
  var q = document.getElementById("due-q"), f = "all";
  function apply() {
    var s = q.value.trim().toLowerCase();
    Array.prototype.forEach.call(rows, function (r) {
      var ok = (f === "all" || r.getAttribute("data-f").split(" ").indexOf(f) >= 0) && (s === "" || r.getAttribute("data-q").indexOf(s) >= 0);
      r.style.display = ok ? "" : "none";
    });
  }
  Array.prototype.forEach.call(box.querySelectorAll("button[data-f]"), function (b) {
    b.addEventListener("click", function () {
      Array.prototype.forEach.call(box.querySelectorAll("button[data-f]"), function (x) { x.classList.remove("on"); });
      b.classList.add("on"); f = b.getAttribute("data-f"); apply();
    });
  });
  q.addEventListener("input", apply);
})();
(function () {
  /* Club payment: prefill each archer\'s amount, share a total out (registrations first,
     then the shop, in the order of the list) and show the sum being recorded. */
  var form = document.getElementById("due-club"); if (!form) return;
  var inputs = form.querySelectorAll("input.due-amt");
  var sumCell = document.getElementById("due-club-sum"), warn = document.getElementById("due-club-warn");
  function num(v) { v = parseFloat(String(v || "").replace(/\s| |€/g, "").replace(",", ".")); return isNaN(v) ? 0 : v; }
  var F = ' . json_encode($fmt, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS) . ';
  function eur(n) {
    var p = Math.abs(n).toFixed(2).split(".");
    return (n < 0 ? "−" : "") + p[0].replace(/\\B(?=(\\d{3})+(?!\\d))/g, F.th) + F.dec + p[1] + " " + F.cur;
  }
  function put(inp, n) { inp.value = n > 0.004 ? n.toFixed(2).replace(".", F.dec) : ""; }
  function refresh() {
    var t = 0; Array.prototype.forEach.call(inputs, function (i) { t += num(i.value); });
    sumCell.textContent = eur(t);
  }
  form.querySelector(".due-fill").hidden = false;
  Array.prototype.forEach.call(form.querySelectorAll("button[data-fill]"), function (b) {
    b.addEventListener("click", function () {
      var k = b.getAttribute("data-fill");
      Array.prototype.forEach.call(inputs, function (i) { put(i, k === "none" ? 0 : num(i.getAttribute("data-" + k))); });
      warn.hidden = true; refresh();
    });
  });
  document.getElementById("due-club-split").addEventListener("click", function () {
    var left = num(document.getElementById("due-club-total").value);
    var got = []; Array.prototype.forEach.call(inputs, function () { got.push(0); });
    ["reg", "shop"].forEach(function (part) {
      Array.prototype.forEach.call(inputs, function (i, n) {
        var take = Math.min(left, num(i.getAttribute("data-" + part)));
        got[n] += take; left = Math.round((left - take) * 100) / 100;
      });
    });
    Array.prototype.forEach.call(inputs, function (i, n) { put(i, got[n]); });
    warn.hidden = left <= 0.004;
    warn.textContent = F.over.split("{$a}").join(eur(left));
    refresh();
  });
  form.addEventListener("input", function (e) { if (e.target.classList.contains("due-amt")) refresh(); });
  refresh();
})();
</script>';
}
// One click is enough: the button waits for the answer (given back when the browser returns to the page).
echo '<script>
(function () {
  var box = document.getElementById("bkdue");
  function set(on) { Array.prototype.forEach.call(box.querySelectorAll("form[method=post] button[type=submit]"), function (b) { b.disabled = on; }); }
  box.addEventListener("submit", function (e) { if (!e.defaultPrevented && e.target.method === "post") setTimeout(function () { set(true); }, 0); });
  window.addEventListener("pageshow", function () { set(false); });
})();
</script>';
echo '</div>' . aut_adm_close();
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
