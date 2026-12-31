<?php
/**
 * lib/payment.php — accounts and payments of a competition.
 *
 * An ACCOUNT is a competition and a licence ('#<EnId>' for a participant without one).
 * - DUE: every registration of that licence, whatever its origin (online registration or
 *   participant entered/imported in ianseo), priced by the tariff configured for the
 *   competition (base, category, departure, provenance, multi-registration rank), plus the
 *   shop orders, plus what was bought at the food & shop stands (shop/, "on my account"
 *   included) — one account per archer and per competition.
 * - PAID: the sum of the journal BookingLedger (payments, refunds, cancellations, rejected
 *   payments — signed), the payments taken at the stands included.
 * Sales without a name go to technical accounts: 'G<id>' (a guest known by a nickname) and
 * 'C' (counter, anonymous). The payments page shows them as one summary line.
 * - WAIVED: what the organiser offered ('waiver' lines, "Offer the rest"): it settles the
 *   account like a payment but is no money. It covers only what is due: when the due drops
 *   below the money really received, the surplus of an offer is never a refund to make.
 *   'paid' counts the money and the part of the offers in use; 'waived' is that part.
 * - REMAINING = due - paid; negative = paid too much, a refund to make.
 * The organiser manages it on admin/dues.php ("Paiements"); the archer sees it in "Mes
 * inscriptions", on the receipt (any time, with every line and movement) and, for a
 * competition over with something left to pay, on the home page.
 * BookingPayments keeps the archer's declared payment choice (PyDecl*). Its former "paid" tick
 * (PyPaid) is taken over once into the journal (bk_ledger_migrate).
 * No invoice: the legal elements (SIRET, address, VAT, sequential number) are not there.
 */

if (defined('BK_PAYMENT_LOADED')) return;
define('BK_PAYMENT_LOADED', true);

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/pricing.php';

define('BK_SHOP_SUMMARY', '*SHOP');   // key of the summary line of the accounts without a name

/**
 * Are the food & shop stands installed here? Loads their payment library when they are, after
 * their schema: the tables are created, and the former shop of the online registration moved
 * over (shp_schema, once per session), BEFORE any account is read — its orders now count from
 * there only. Never call it from a menu.php: it may write.
 */
function bk_shp()
{
    static $on = null;
    if ($on !== null) return $on;
    $file = dirname(__DIR__, 2) . '/shop/lib/pay.php';
    $on = is_file($file);
    if ($on) {
        require_once dirname(__DIR__, 2) . '/shop/lib/schema.php';
        shp_schema();
        require_once $file;
    }
    return $on;
}

/** Technical account of the food & shop: 'C' (counter, no name) or 'G<id>' (guest). */
function bk_account_is_tech($account)
{
    return (bool) preg_match('/^(C|G\d+)$/', (string) $account);
}

/** Means of payment offered. */
function bk_payment_methods()
{
    return array('cash' => bk_t('PayCash'), 'cheque' => bk_t('PayCheque'), 'virement' => bk_t('PayTransfer'),
        'cb' => bk_t('PayCard'), 'online' => bk_t('PayOnline'), 'autre' => bk_t('PayOther'));
}

/**
 * Means of payment a person may record as received on competition $tourId: those the server allows
 * (aut_pay_offerable), all of them when nothing narrows the list. Where the site has its own online
 * payment, which records itself, 'online' can only be the organiser's own form: it is named so.
 */
function bk_collect_methods($tourId)
{
    require_once dirname(__DIR__, 2) . '/pay-lib.php';
    $all = bk_payment_methods();
    $out = array_intersect_key($all, array_flip(aut_pay_offerable($tourId, array_keys($all))));
    if (isset($out['online']) && aut_pay_online_available($tourId)) $out['online'] = bk_t('PayOwnForm');
    return $out;
}

/** When a means of payment is available. */
function bk_payinfo_when_labels()
{
    return array('before' => bk_t('WhenBefore'), 'onsite' => bk_t('WhenOnsite'), 'both' => bk_t('WhenBoth'));
}

/**
 * Means of payment declared by the organiser (from the BcPayInfo JSON).
 * @return array of ['m', 'label', 'when', 'whenLabel', 'info']
 */
function bk_payinfo_get($cfg)
{
    $raw = json_decode((string) ($cfg->BcPayInfo ?? ''), true);
    if (!is_array($raw)) return array();
    require_once dirname(__DIR__, 2) . '/pay-lib.php';
    $tourId = intval($cfg->BcTournament ?? 0);
    $methods = bk_payment_methods();
    $offer = aut_pay_offerable($tourId, array_keys($methods));
    $whens = bk_payinfo_when_labels();
    $out = array();
    foreach ($raw as $r) {
        if (!is_array($r)) continue;
        $m = (string) ($r['m'] ?? '');
        if (!isset($methods[$m]) || !in_array($m, $offer, true)) continue;
        $when = (string) ($r['when'] ?? 'both');
        if (!isset($whens[$when])) $when = 'both';
        $out[] = array('m' => $m, 'label' => $methods[$m], 'when' => $when,
            'whenLabel' => $whens[$when], 'info' => aut_pay_info_text($tourId, (string) ($r['info'] ?? '')));
    }
    return $out;
}

/**
 * Payment choices offered to the competitor: each means allowed, as "before" and/or "on
 * site" depending on its availability. value = "means|when".
 */
function bk_payinfo_choices($payinfo)
{
    $out = array();
    foreach ($payinfo as $pi) {
        $whens = ($pi['when'] === 'both') ? array('before', 'onsite') : array($pi['when']);
        foreach ($whens as $w) {
            $out[] = array('value' => $pi['m'] . '|' . $w, 'm' => $pi['m'], 'when' => $w,
                'label' => $pi['label'] . ' (' . bk_t($w === 'before' ? 'WhenBeforeShort' : 'WhenOnsiteShort') . ')'
                    . ($pi['info'] !== '' ? ' — ' . $pi['info'] : ''));
        }
    }
    return $out;
}

/**
 * Archer side: due, paid and remaining of an account (bk_due_total), on one line, in the
 * currency of competition $tourId. $known false: competition over and its organiser records no
 * payment here (bk_ledger_tracked) — the amount only.
 */
function bk_balance_line($d, $known, $tourId, $link = true)
{
    if (!$known) return bk_t('BalanceUnknown', bk_e(bk_eur($d['total'], false, $tourId)));
    $p = bk_balance_parts($d, $tourId, $link);
    return bk_t('BalanceLine', array('due' => $p['dueAmt'], 'paid' => $p['paidAmt'], 'state' => $p['state']));
}

/**
 * The pieces of bk_balance_line(), for a layout of its own: amounts (escaped), the due and paid
 * labels, and the state (settled, overpaid, or what remains with the online payment link, unless
 * $link is false: the page already has it).
 */
function bk_balance_parts($d, $tourId, $link = true)
{
    $f = function ($v) use ($tourId) { return bk_e(bk_eur($v, false, $tourId)); };
    if ($d['remaining'] < -0.005) $st = '<span class="bk-tag">' . bk_t('BalanceOver', $f(-$d['remaining'])) . '</span>';
    elseif ($d['remaining'] <= 0.005) $st = '<span class="bk-tag bk-tag-on">' . bk_e(bk_t('StateSettled')) . '</span>';
    else {
        require_once dirname(__DIR__, 2) . '/pay-lib.php';
        $html = $link ? aut_pay_online_link($tourId, bk_pay_ctx($d)) : '';
        $st = '<span class="bk-due-wait">' . bk_t('BalanceLeft', $f($d['remaining'])) . '</span>' . ($html !== '' ? ' ' . $html : '');
    }
    return array('dueAmt' => $f($d['total']), 'paidAmt' => $f($d['paid']), 'state' => $st,
        'due' => bk_t('BalDue', $f($d['total'])), 'paid' => bk_t('BalPaid', $f($d['paid'])));
}

/** What the online payment link may need to know of an account (bk_due_total or bk_account row). */
function bk_pay_ctx($d)
{
    // What was paid counts on the registrations first (bk_account_left_parts).
    $ctx = isset($d['reg']) ? array('regs' => $d['reg'] - max(0.0, $d['paid']) > 0.005) : array();
    if (($d['account'] ?? '') !== '') $ctx['accounts'] = array($d['account']);
    return $ctx;
}

/**
 * Archer side: means of payment of a competition, as a list, their web addresses clickable;
 * the one chosen ($chosen) marked with $badge.
 */
function bk_paylist_html($pay, $chosen = null, $badge = '')
{
    $h = '<ul>';
    foreach ($pay as $pi) {
        $isChosen = $chosen ? $chosen($pi) : false;
        $h .= '<li' . ($isChosen ? ' class="bk-pay-chosen"' : '') . '>' . bk_e($pi['label'])
            . ' <span class="bk-hint">(' . bk_e($pi['whenLabel']) . ')</span>' . ($pi['info'] !== '' ? ' — ' . bk_linkify($pi['info']) : '');
        if ($isChosen) $h .= ' <span class="bk-pay-badge">' . bk_e($badge) . '</span>';
        $h .= '</li>';
    }
    return $h . '</ul>';
}

/**
 * Archer side: the "means of payment" box of one competition for the archer whose declaration is
 * $declRow (bk_payment_get), their choice marked. '' when there is nothing to pay.
 */
function bk_payinfo_box($pay, $declRow)
{
    if (!$pay) return '';
    $declM = $declRow ? (string) $declRow->PyDeclMethod : '';
    $declW = $declRow ? (string) $declRow->PyDeclWhen : '';
    $isChosen = function ($pi) use ($declM, $declW) {
        return $declM !== '' && $pi['m'] === $declM && ($pi['when'] === 'both' || $pi['when'] === $declW);
    };
    $badge = bk_t('YourChoiceBadge') . ($declW ? ' — ' . bk_t($declW === 'before' ? 'WhenBeforeShort' : 'WhenOnsiteShort') : '');
    $h = '<div class="bk-payinfo"><b>' . bk_e(bk_t('PayMeansTitle')) . '</b>' . bk_paylist_html($pay, $isChosen, $badge);
    if ($declM !== '' && !array_filter($pay, $isChosen)) {
        $h .= '<p class="bk-hint">' . bk_t('YourChoice', bk_e(bk_payment_decl_label($declM, $declW))) . '</p>';
    }
    return $h . '</div>';
}

/** Short label of a declared payment (means + when). '' when none. */
function bk_payment_decl_label($method, $when)
{
    if ($method === '') return '';
    $methods = bk_payment_methods();
    $lbl = $methods[$method] ?? $method;
    if ($when === 'before') $lbl .= ' (' . bk_t('WhenBeforeShort') . ')';
    elseif ($when === 'onsite') $lbl .= ' (' . bk_t('WhenOnsiteShort') . ')';
    return $lbl;
}

/**
 * Declaration of the competitor: means wished + when (before/onsite). Upsert, leaving what
 * the organiser records alone.
 */
function bk_payment_declare($tourId, $licence, $method, $when)
{
    bk_schema();
    $tourId = intval($tourId);
    $method = array_key_exists($method, bk_payment_methods()) ? $method : '';
    $when = in_array($when, array('before', 'onsite'), true) ? $when : '';
    $lic = StrSafe_DB($licence);
    safe_w_sql("INSERT INTO BookingPayments (PyTournament, PyLicence, PyDeclMethod, PyDeclWhen)
        VALUES ($tourId, $lic, " . StrSafe_DB($method) . ", " . StrSafe_DB($when) . ")
        ON DUPLICATE KEY UPDATE PyDeclMethod = " . StrSafe_DB($method) . ", PyDeclWhen = " . StrSafe_DB($when));
}

/** Builds the BcPayInfo JSON from the POST of the settings page ($_POST['pay']) of competition $tourId. */
function bk_payinfo_from_post($post, $tourId = 0)
{
    require_once dirname(__DIR__, 2) . '/pay-lib.php';
    $methods = bk_payment_methods();
    $offer = aut_pay_offerable(intval($tourId), array_keys($methods));
    $whens = bk_payinfo_when_labels();
    $out = array();
    foreach ((array) $post as $m => $row) {
        if (!isset($methods[$m]) || !in_array($m, $offer, true) || !is_array($row) || empty($row['on'])) continue;
        $when = (string) ($row['when'] ?? 'both');
        if (!isset($whens[$when])) $when = 'both';
        $out[] = array('m' => $m, 'when' => $when, 'info' => mb_substr(trim((string) ($row['info'] ?? '')), 0, 255));
    }
    return $out ? json_encode($out) : '';
}

/** Payment row of an archer on a competition, or null. */
function bk_payment_get($tourId, $licence)
{
    bk_schema();
    return safe_fetch(safe_r_sql("SELECT * FROM BookingPayments
        WHERE PyTournament = " . intval($tourId) . " AND PyLicence = " . StrSafe_DB($licence))) ?: null;
}

/** Is everything paid on this competition (nothing left, something was due or paid)? */
function bk_payment_is_paid($tourId, $licence)
{
    $a = bk_account($tourId, $licence);
    return $a['remaining'] <= 0.005;
}

/** Declared payment choices of a competition: [licence => BookingPayments row]. */
function bk_payment_map($tourId)
{
    bk_schema();
    $rs = safe_r_sql("SELECT * FROM BookingPayments WHERE PyTournament = " . intval($tourId));
    $out = array();
    while ($r = safe_fetch($rs)) $out[$r->PyLicence] = $r;
    return $out;
}

/* ------------------------------------------------------------------ */
/* Accounts                                                            */
/* ------------------------------------------------------------------ */

/** Account key of a participant: their licence, or '#<EnId>' without one. */
function bk_account_key($licence, $enId)
{
    $l = trim((string) $licence);
    return $l !== '' ? $l : '#' . intval($enId);
}

/** EnId of a '#<EnId>' account, 0 for a licence. */
function bk_account_enid($account)
{
    return preg_match('/^#(\d+)$/', (string) $account, $m) ? intval($m[1]) : 0;
}

/** Labels of the journal line kinds. */
function bk_ledger_kinds()
{
    return array('payment' => bk_t('KindPayment'), 'refund' => bk_t('KindRefund'), 'cancel' => bk_t('KindCancel'),
        'reject' => bk_t('KindReject'), 'waiver' => bk_t('KindWaiver'));
}

/**
 * Registrations charged by the tariff, grouped by account: [account => ['name', 'club_code',
 * 'club_name', 'licence', 'online' => bool, 'reg' => total, 'rows' => [['enid', 'session',
 * 'category', 'online', 'price', 'lines' => tariff detail]]]]. $account: one account, or null
 * for the whole competition (one query). $skip: an EnId left out, as if it were already cancelled.
 * $as: a registration counted as it would be once changed ('enid', 'division', 'class', 'session',
 * 'moved' => the change dates it from now, bk_reg_modify).
 *
 * The rank (multi-registration discount) follows the order: online registrations first, by
 * date — as bk_rank_map() has always done — then the participants entered in ianseo, by EnId.
 * Qualifications in LEFT JOIN on purpose: a competition just imported may lack the rows until
 * the core repairs them (Partecipants/index.php); its participants must still be charged.
 */
function bk_account_registrations($tourId, $account = null, $skip = 0, $as = array())
{
    $tourId = intval($tourId);
    $cfg = bk_comp_config($tourId);
    $pricing = bk_pricing_for($tourId, bk_pricing_norm($cfg->BcPricing ?? ''));
    $org = bk_pricing_has_free($pricing) ? bk_org_agrement($tourId) : '';
    $where = "EnTournament = $tourId AND EnAthlete = 1";
    if ($account !== null) {
        $id = bk_account_enid($account);
        $where .= $id ? " AND EnId = $id AND EnCode = ''" : " AND EnCode = " . StrSafe_DB($account);
    }
    if ($skip) $where .= " AND EnId <> " . intval($skip);
    $rs = safe_r_sql("SELECT EnId, EnCode, EnFirstName, EnName, EnDivision, EnClass, CoCode, CoName,
            QuSession, BrEnId, DivDescription, ClDescription
        FROM Entries
        LEFT JOIN Qualifications ON QuId = EnId
        LEFT JOIN Countries ON CoId = EnCountry
        LEFT JOIN BookingRegistrations ON BrEnId = EnId
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        WHERE $where
        ORDER BY (BrEnId IS NULL), " . (empty($as['moved']) ? '' : '(EnId = ' . intval($as['enid']) . '), ') . "BrCreated, BrId, EnId");
    $out = array();
    while ($r = safe_fetch($rs)) {
        if ($as && intval($as['enid']) === intval($r->EnId)) {
            $r->EnDivision = $as['division'];
            $r->EnClass = $as['class'];
            $r->QuSession = $as['session'];
        }
        $k = bk_account_key($r->EnCode, $r->EnId);
        if (!isset($out[$k])) {
            $out[$k] = array('name' => trim($r->EnFirstName . ' ' . $r->EnName), 'club_code' => (string) $r->CoCode,
                'club_name' => (string) $r->CoName, 'licence' => bk_account_enid($k) ? '' : $k,
                'online' => false, 'reg' => 0.0, 'rows' => array());
        }
        $calc = bk_price_calc($cfg->BcFee, $pricing, $r->EnDivision, $r->EnClass, intval($r->QuSession),
            bk_prov_tier($pricing, $r->CoCode), count($out[$k]['rows']) + 1, bk_free_reason($pricing, $r->CoCode, $org));
        $online = $r->BrEnId !== null;
        $out[$k]['rows'][] = array('enid' => intval($r->EnId), 'session' => intval($r->QuSession), 'online' => $online,
            'category' => ($r->DivDescription ?: $r->EnDivision) . ' / ' . ($r->ClDescription ?: $r->EnClass),
            'price' => $calc['total'], 'lines' => $calc['lines']);
        $out[$k]['reg'] = round($out[$k]['reg'] + $calc['total'], 2);
        if ($online) $out[$k]['online'] = true;
    }
    return $out;
}

/**
 * Takes over the former "paid" ticks of a competition (BookingPayments.PyPaid) into the
 * journal, once: one payment of what was due at that moment, with its method, date and
 * author. Each tick is claimed by an UPDATE before its line is written, so that two pages
 * opened at the same time cannot both write it.
 */
function bk_ledger_migrate($tourId)
{
    bk_schema();
    $tourId = intval($tourId);
    $rs = safe_r_sql("SELECT PyLicence, PyMethod, PyPaidAt, PyBy FROM BookingPayments
        WHERE PyTournament = $tourId AND PyPaid = 1 AND PyLedger = 0");
    $rows = array();
    while ($r = safe_fetch($rs)) $rows[] = $r;
    foreach ($rows as $r) {
        safe_w_sql("UPDATE BookingPayments SET PyLedger = 1 WHERE PyTournament = $tourId
            AND PyLicence = " . StrSafe_DB($r->PyLicence) . " AND PyLedger = 0");
        if (safe_w_affected_rows() < 1) continue;
        $due = bk_account_due($tourId, $r->PyLicence);
        // The tick covered the registrations and the former shop (now moved to the stands), not the stands.
        $ticked = round($due['due'] - $due['shp'] + $due['shop_old'], 2);
        if ($ticked <= 0) continue;
        bk_ledger_add($tourId, $r->PyLicence, 'payment', $ticked, (string) $r->PyMethod,
            bk_date_iso($r->PyPaidAt), bk_t('LedgerTakenOver'),
            (string) $r->PyBy);
    }
}

/**
 * What an account owes, without the journal: ['reg', 'shop' and 'shp' (food & shop: everything
 * that is not a registration), 'shop_old' (the part of 'shp' that came from the former shop of
 * the online registration), 'served' and 'waiting' (what the orders handed over, or not yet, do
 * not hold themselves), 'due', 'registrations' => […]].
 */
function bk_account_due($tourId, $account)
{
    $tech = bk_account_is_tech($account);
    $regs = $tech ? array() : bk_account_registrations($tourId, $account);
    $a = $regs[$account] ?? null;
    $o = bk_shp() ? shp_account_sums($tourId, $account) : array('due' => 0.0, 'served' => 0.0, 'waiting' => 0.0);
    $shp = $o['due'];
    $old = ($shp > 0 && !$tech) ? shp_account_legacy($tourId, $account) : 0.0;
    $reg = $a ? $a['reg'] : 0.0;
    return array('reg' => $reg, 'shop' => $shp, 'shop_old' => $old, 'shp' => $shp, 'served' => $o['served'], 'waiting' => $o['waiting'],
        'due' => round($reg + $shp, 2), 'registrations' => $a);
}

/** Display name of a technical account of the food & shop (nickname of a guest when still known). */
function bk_account_tech_name($tourId, $account)
{
    if ($account === 'C') return bk_t('DuCounterSales');
    $id = intval(substr((string) $account, 1));   // bytes: 'G' + digits
    $label = bk_shp() ? shp_guest_label($tourId, $id) : '';
    return $label !== '' ? $label : bk_t('DuGuestN', $id);
}

/**
 * Journal lines of an account, oldest first. Each line gets CounterKind: the kind of the line
 * that cancelled it ('cancel', or 'reject' for a payment that did not go through), '' if none.
 * An online payment given up ('failed') moved no money: it is not a movement of the account (the
 * CSV of the journal still has it, with its state).
 */
function bk_ledger_moves($tourId, $account)
{
    $out = array();
    $kinds = array();
    $rs = safe_r_sql("SELECT * FROM BookingLedger WHERE BlgTournament = " . intval($tourId) . "
        AND BlgAccount = " . StrSafe_DB($account) . " AND BlgStatus <> 'failed' ORDER BY BlgWhen, BlgId");
    while ($r = safe_fetch($rs)) { $out[] = $r; $kinds[intval($r->BlgId)] = (string) $r->BlgKind; }
    foreach ($out as $r) $r->CounterKind = intval($r->BlgCancelled) > 0 ? ($kinds[intval($r->BlgCancelled)] ?? 'cancel') : '';
    return $out;
}

/** Word marking a line that was cancelled or rejected ('' when neither). */
function bk_ledger_off_word($m)
{
    if (intval($m->BlgCancelled) <= 0) return '';
    return bk_t(($m->CounterKind ?? '') === 'reject' ? 'RejectedWord' : 'CancelledWord');
}

/**
 * One account: what is due (registrations with their tariff detail, food & shop lines), the
 * journal, and the totals. ['name', 'club_code', 'club_name', 'registrations' => rows,
 * 'shp_lines', 'reg', 'shop', 'shop_old', 'shp', 'due', 'moves', 'paid', 'remaining']. A payment
 * still pending at an online provider is listed, not counted.
 */
function bk_account($tourId, $account)
{
    bk_schema();
    $tourId = intval($tourId);
    bk_ledger_migrate($tourId);
    $d = bk_account_due($tourId, $account);
    $moves = bk_ledger_moves($tourId, $account);
    $kindOf = array();
    foreach ($moves as $m) $kindOf[intval($m->BlgId)] = (string) $m->BlgKind;
    $money = 0.0; $offered = 0.0;
    foreach ($moves as $m) {
        if ((string) $m->BlgStatus !== 'done') continue;
        // An offer and its cancellation are no money.
        $isOffer = $m->BlgKind === 'waiver' || ($kindOf[intval($m->BlgCancels)] ?? '') === 'waiver';
        if ($isOffer) $offered += (float) $m->BlgAmount; else $money += (float) $m->BlgAmount;
    }
    $waived = bk_waived_in_use($d['due'], $money, $offered);
    $paid = $money + $waived;
    $a = $d['registrations'];
    $tech = bk_account_is_tech($account);
    return array(
        'account' => $account, 'name' => $a ? $a['name'] : ($tech ? bk_account_tech_name($tourId, $account) : ''),
        'club_code' => $a ? $a['club_code'] : '',
        'club_name' => $a ? $a['club_name'] : '', 'registrations' => $a ? $a['rows'] : array(),
        'shp_lines' => bk_shp() ? shp_account_lines($tourId, $account) : array(),
        'reg' => $d['reg'], 'shop' => $d['shop'], 'shop_old' => $d['shop_old'], 'shp' => $d['shp'],
        'served' => $d['served'], 'waiting' => $d['waiting'], 'due' => $d['due'], 'moves' => $moves,
        'paid' => round($paid, 2), 'waived' => $waived, 'remaining' => round($d['due'] - $paid, 2),
    );
}

/**
 * What the cancellation of registration $enId changes for its account, told to the archer before
 * they confirm: ['paid' => money received on the account, 'back' => what would then go back to
 * them, 'auto' => the part a payment provider gives back by itself, 'total' => that part with the
 * fees given back with it, 'lost' => what the provider never returns and 'total' leaves out, 'hand' => the part the organiser gives back, 'shop' => what is then left
 * to pay on their purchases, 'kept' => what was paid and now goes to these purchases, 'stay' => all
 * that was paid and stays for them, 'text' => what the provider has to say]. The offers are no money: never owed back.
 */
function bk_cancel_quote($tourId, $account, $enId)
{
    $a = bk_account($tourId, $account);
    if ($a['paid'] - $a['waived'] <= 0.005) return bk_quote_share($tourId, $a, null);
    $left = bk_account_registrations($tourId, $account, $enId)[$account] ?? null;
    return bk_quote_share($tourId, $a, $left ? $left['reg'] : 0.0);
}

/**
 * What a change of registration $as (bk_account_registrations) does to an account where money was
 * received: bk_cancel_quote()'s keys, and 'old' / 'new' => total of its registrations before and
 * after, 'more' => what is then left to pay on them. null when the change moves no price, or
 * nothing was paid.
 */
function bk_modify_quote($tourId, $account, $as)
{
    $a = bk_account($tourId, $account);
    $new = bk_account_registrations($tourId, $account, 0, $as)[$account] ?? null;
    if (!$new || $a['paid'] <= 0.005 || abs($new['reg'] - $a['reg']) <= 0.005) return null;
    return array('old' => $a['reg'], 'new' => $new['reg']) + bk_quote_share($tourId, $a, $new['reg']);
}

/**
 * What goes back, by whom, and what is left to pay on account $a (bk_account) once its
 * registrations come to $reg; $reg null: no money was received, nothing moves. What was not paid
 * before is taken to be the purchases first, the registrations next.
 */
function bk_quote_share($tourId, $a, $reg)
{
    $out = array('paid' => round($a['paid'] - $a['waived'], 2), 'back' => 0.0, 'auto' => 0.0, 'total' => 0.0, 'lost' => 0.0, 'hand' => 0.0,
        'more' => 0.0, 'shop' => 0.0, 'kept' => 0.0, 'stay' => 0.0, 'text' => '');
    if ($reg === null) return $out;
    require_once dirname(__DIR__, 2) . '/pay-lib.php';
    $r = aut_pay_refundable($tourId, $a['account'], $reg);
    $out['auto'] = $r['amount'];
    $out['total'] = $r['total'];
    $out['lost'] = $r['lost'];
    $out['text'] = $r['text'];
    $out['hand'] = round(max(0.0, $out['paid'] - $r['amount'] - $reg - $a['shop']), 2);
    $out['back'] = round($out['auto'] + $out['hand'], 2);
    $before = min($a['shop'], max(0.0, $a['remaining']));
    $left = round(max(0.0, $reg + $a['shop'] - $a['paid'] + $r['amount']), 2);
    $out['shop'] = round(min($before, $left), 2);
    $out['kept'] = round($before - $out['shop'], 2);
    $out['more'] = round($left - $out['shop'], 2);
    $out['stay'] = round(min($a['shop'], max(0.0, $out['paid'] - $out['back'] - $reg)), 2);
    return $out;
}

/** The quote of a cancellation or of a change (bk_cancel_quote, bk_modify_quote) in sentences, as a list. */
function bk_cancel_quote_html($tourId, $q)
{
    $f = function ($v) use ($tourId) { return bk_e(bk_eur($v, false, $tourId)); };
    $l = array();
    if (isset($q['new'])) $l[] = bk_t('ModPriceNew', array('new' => $f($q['new']), 'old' => $f($q['old'])));
    if ($q['auto'] > 0.005) $l[] = bk_t('CancelBackAuto', $f($q['total']));
    if ($q['hand'] > 0.005) $l[] = bk_t('CancelBackHand', $f($q['hand']));
    if (isset($q['new']) && $q['more'] > 0.005) {
        require_once dirname(__DIR__, 2) . '/pay-lib.php';
        $l[] = bk_t(aut_pay_online_available($tourId) ? 'ModPriceMoreOnline' : 'ModPriceMore', $f($q['more']));
    }
    if ($q['text'] !== '') $l[] = bk_e($q['text']);
    if (!$l) $l[] = bk_t('CancelBackNone', $f($q['paid']));
    // The purchases are not cancelled with it: what is kept or still asked for them is said apart.
    if ($q['kept'] > 0.005) $l[] = bk_t('CancelShopKept', $f($q['kept']));
    if ($q['shop'] > 0.005) $l[] = bk_t('CancelShopLeft', $f($q['shop']));
    return '<ul class="bk-cancel-q"><li>' . implode('</li><li>', $l) . '</li></ul>';
}

/**
 * The quote of a removal by the organiser, in sentences said to them: what goes back on the card,
 * what they have to give back themselves, what is kept for the purchases.
 */
function bk_unreg_quote_html($tourId, $q)
{
    $f = function ($v) use ($tourId) { return '<b>' . bk_e(bk_eur($v, false, $tourId)) . '</b>'; };
    $l = array(bk_t('TpAskPaid', $f($q['paid'])));
    if ($q['auto'] > 0.005) $l[] = bk_t('TpAskOnline', $f($q['total'] + $q['lost']));
    if ($q['hand'] > 0.005) $l[] = bk_t('TpAskHand', $f($q['hand']));
    if ($q['back'] <= 0.005) $l[] = bk_t('TpAskNone');
    if ($q['stay'] > 0.005) $l[] = bk_t('TpAskKept', $f($q['stay']));
    if ($q['shop'] > 0.005) $l[] = bk_t('TpAskShop', $f($q['shop']));
    return '<ul><li>' . implode('</li><li>', $l) . '</li></ul>';
}

/**
 * After a cancellation or a change: what was paid through a provider goes back by itself, and the
 * organiser is told of the rest (menu, bk_attention_money). $bear 'organiser': what the provider
 * never returns is at the organiser's charge (aut_pay_give_back), the archer's otherwise. Returns
 * ['auto' => given back, fees included, 'hand' => left for the organiser, 'failed' => the provider
 * could not do it all and will be asked again].
 */
function bk_give_back($tourId, $account, $by, $bear = '')
{
    require_once dirname(__DIR__, 2) . '/pay-lib.php';
    require_once __DIR__ . '/targets.php';
    $r = aut_pay_give_back($tourId, $account, $by, $bear);
    $out = array('auto' => $r['total'], 'hand' => 0.0, 'failed' => $r['failed']);
    $a = bk_account($tourId, $account);
    if ($a['remaining'] < -0.005) $out['hand'] = -$a['remaining'];
    if ($out['hand'] > 0) bk_attention_money($tourId, true);
    return $out;
}

/** Sentence said to the archer once a paid registration is cancelled ($r: bk_give_back). '' when no money moves. */
function bk_give_back_text($tourId, $r)
{
    $t = array();
    if ($r['auto'] > 0.005) $t[] = bk_t('CancelledAuto', bk_eur($r['auto'], false, $tourId));
    if ($r['hand'] > 0.005) $t[] = bk_t('CancelledHand', bk_eur($r['hand'], false, $tourId));
    return implode(' ', $t);
}

/** The same said to the organiser, who has to give back what is left themselves. '' when no money moves. */
function bk_give_back_org_text($tourId, $r)
{
    $t = array();
    if ($r['auto'] > 0.005) $t[] = bk_t('DuBackAuto', bk_eur($r['auto'], false, $tourId));
    if ($r['hand'] > 0.005) $t[] = bk_t('DuUnregPaid', bk_eur($r['hand'], false, $tourId));
    if (!empty($r['failed'])) $t[] = bk_t('DuBackRetry');
    return implode(' ', $t);
}

/**
 * Who gave money for something on competition $tourId: [account => amount], the offers left out.
 * One query, for a page that must warn before it removes one of them.
 */
function bk_accounts_money($tourId)
{
    $tourId = intval($tourId);
    $out = array();
    $rs = safe_r_sql("SELECT BlgAccount, SUM(BlgAmount) AS Total FROM BookingLedger
        WHERE BlgTournament = $tourId AND BlgStatus = 'done' AND NOT " . bk_offer_sql($tourId) . " GROUP BY BlgAccount HAVING Total > 0.005");
    while ($r = safe_fetch($rs)) $out[(string) $r->BlgAccount] = round((float) $r->Total, 2);
    return $out;
}

/** SQL condition: a journal line that is an offer, or the cancellation of one (no money). */
function bk_offer_sql($tourId)
{
    return "(BlgKind = 'waiver' OR BlgCancels IN (SELECT BlgId FROM BookingLedger WHERE BlgTournament = " . intval($tourId) . " AND BlgKind = 'waiver'))";
}

/** Part of the offers that settles an account: what the money left unpaid, at most what was offered. */
function bk_waived_in_use($due, $money, $offered)
{
    return round(max(0.0, min((float) $offered, (float) $due - (float) $money)), 2);
}

/**
 * Every account of a competition, for the payments page: participants (any origin), food &
 * shop customers and accounts with journal lines. [account => ['account',
 * 'licence', 'name', 'club_code', 'club_name', 'count', 'online', 'reg', 'shop', 'shp', 'due',
 * 'paid', 'remaining', 'left' (what is left, by what it is for: bk_account_left_parts), 'moves',
 * 'ext' (movements made through a payment provider), 'ext_paid' (their sum), 'decl']]. A handful of queries whatever the size of the competition.
 *
 * The food & shop sales without a name (counter 'C', guests 'G<id>') are not listed one by
 * one: they make ONE summary line, key BK_SHOP_SUMMARY, 'synthetic' => true, its accounts
 * under 'accounts' (same fields each).
 */
function bk_accounts($tourId)
{
    bk_schema();
    $tourId = intval($tourId);
    bk_ledger_migrate($tourId);
    $out = array();
    $blank = array('licence' => '', 'name' => '', 'club_code' => '', 'club_name' => '', 'count' => 0,
        'online' => false, 'reg' => 0.0, 'shop' => 0.0, 'shp' => 0.0, 'paid' => 0.0, 'offered' => 0.0, 'waived' => 0.0,
        'served' => 0.0, 'waiting' => 0.0, 'moves' => 0, 'ext' => 0, 'ext_paid' => 0.0, 'decl' => '');
    foreach (bk_account_registrations($tourId) as $k => $a) {
        $out[$k] = array_merge($blank, array('account' => $k, 'licence' => $a['licence'], 'name' => $a['name'],
            'club_code' => $a['club_code'], 'club_name' => $a['club_name'], 'count' => count($a['rows']),
            'online' => $a['online'], 'reg' => $a['reg']));
    }
    // p: the money; w: the offers and their cancellations (bk_account).
    $offer = bk_offer_sql($tourId);
    $rs = safe_r_sql("SELECT BlgAccount AS k, SUM(IF(BlgStatus = 'done' AND NOT $offer, BlgAmount, 0)) AS p,
            SUM(IF(BlgStatus = 'done' AND $offer, BlgAmount, 0)) AS w, COUNT(*) AS n, SUM(BlgProvider <> 'manual') AS x,
            SUM(IF(BlgStatus = 'done' AND BlgProvider <> 'manual', BlgAmount, 0)) AS xp
        FROM BookingLedger WHERE BlgTournament = $tourId AND BlgStatus <> 'failed' GROUP BY BlgAccount");
    while ($r = safe_fetch($rs)) {
        if (!isset($out[$r->k])) {
            $out[$r->k] = array_merge($blank, array('account' => $r->k,
                'licence' => (bk_account_enid($r->k) || bk_account_is_tech($r->k)) ? '' : $r->k));
        }
        $out[$r->k]['paid'] = round((float) $r->p, 2);
        $out[$r->k]['offered'] = round((float) $r->w, 2);
        $out[$r->k]['moves'] = intval($r->n);
        $out[$r->k]['ext'] = intval($r->x);
        $out[$r->k]['ext_paid'] = round((float) $r->xp, 2);
    }
    $shpLabels = array();
    $online = false;   // someone with orders paid through a provider: it knows what for
    foreach (bk_shp() ? shp_accounts_due($tourId) : array() as $k => $s) {
        if (!isset($out[$k])) {
            $out[$k] = array_merge($blank, array('account' => $k, 'licence' => bk_account_is_tech($k) ? '' : $k));
        }
        $out[$k]['shp'] = $s['due'];
        $out[$k]['served'] = $s['served'];
        $out[$k]['waiting'] = $s['waiting'];
        if ($out[$k]['ext_paid'] > 0.005) $online = true;
        $out[$k]['shop'] = round($out[$k]['shop'] + $s['due'], 2);
        if ($s['label'] !== '') $shpLabels[$k] = $s['label'];
    }
    if ($online) require_once dirname(__DIR__, 2) . '/pay-lib.php';
    $online = $online ? aut_pay_shop_paid($tourId) : array();
    $decl = bk_payment_map($tourId);
    foreach ($out as $k => &$a) {
        if ($a['name'] === '' && bk_account_is_tech($k)) {
            $a['name'] = isset($shpLabels[$k]) ? $shpLabels[$k] : bk_account_tech_name($tourId, $k);
        }
        if ($a['name'] === '' && $a['licence'] !== '') {   // stands or journal only: name from the account or the federal file
            $n = safe_fetch(safe_r_sql("SELECT BaFamilyName AS f, BaName AS g, BaClubCode AS c FROM BookingArchers
                    WHERE BaLicence = " . StrSafe_DB($a['licence'])))
                ?: safe_fetch(safe_r_sql("SELECT LueFamilyName AS f, LueName AS g, LueCountry AS c FROM LookUpEntries
                    WHERE LueCode = " . StrSafe_DB($a['licence']) . " ORDER BY LueDefault DESC LIMIT 1"));
            if ($n) { $a['name'] = trim($n->f . ' ' . $n->g); $a['club_code'] = (string) $n->c; }
        }
        if ($a['name'] === '' && isset($shpLabels[$k])) $a['name'] = $shpLabels[$k];   // as typed at a stand
        $a['due'] = round($a['reg'] + $a['shop'], 2);
        $a['waived'] = bk_waived_in_use($a['due'], $a['paid'], $a['offered']);
        $a['paid'] = round($a['paid'] + $a['waived'], 2);
        $a['remaining'] = round($a['due'] - $a['paid'], 2);
        $a['left'] = bk_account_left_parts($a, $online[$k] ?? 0.0);
        $py = $decl[$k] ?? null;
        $a['decl'] = $py ? bk_payment_decl_label($py->PyDeclMethod ?? '', $py->PyDeclWhen ?? '') : '';
        $a['decl_method'] = $py ? (string) ($py->PyDeclMethod ?? '') : '';
    }
    unset($a);

    $tech = array();
    foreach ($out as $k => $a) {
        if (!bk_account_is_tech($k)) continue;
        $tech[$k] = $a;
        unset($out[$k]);
    }
    if ($tech) {
        uasort($tech, function ($x, $y) { return $y['remaining'] <=> $x['remaining'] ?: strcasecmp($x['name'], $y['name']); });
        $sum = array_merge($blank, array('account' => BK_SHOP_SUMMARY, 'synthetic' => true, 'name' => bk_t('DuShopNoAccount'),
            'decl_method' => '', 'due' => 0.0, 'remaining' => 0.0, 'accounts' => $tech,
            'left' => array('reg' => 0.0, 'shop' => 0.0, 'served' => 0.0, 'waiting' => 0.0)));
        foreach ($tech as $a) {
            foreach ($a['left'] as $f => $v) $sum['left'][$f] = round($sum['left'][$f] + $v, 2);
            foreach (array('shop', 'shp', 'due', 'paid', 'waived', 'remaining') as $f) $sum[$f] = round($sum[$f] + $a[$f], 2);
            $sum['moves'] += $a['moves'];
        }
        $out[BK_SHOP_SUMMARY] = $sum;
    }
    return $out;
}

/** Row of technical account $account in a bk_accounts() result, or null when it has no sale nor movement. */
function bk_accounts_tech($accounts, $account)
{
    return $accounts[BK_SHOP_SUMMARY]['accounts'][$account] ?? null;
}

/** State of an account: 'none' (nothing due nor paid), 'due', 'partial', 'settled', 'over' (to refund). */
function bk_account_state($a)
{
    if ($a['remaining'] < -0.005) return 'over';
    if ($a['remaining'] <= 0.005) return ($a['due'] > 0 || $a['paid'] > 0) ? 'settled' : 'none';
    return $a['paid'] > 0.005 ? 'partial' : 'due';
}

/** French label of an account state. */
function bk_account_state_label($state)
{
    $l = array('none' => bk_t('StateNone'), 'due' => bk_t('StateDue'), 'partial' => bk_t('StatePartial'),
        'settled' => bk_t('StateSettled'), 'over' => bk_t('StateOver'));
    return $l[$state] ?? $state;
}

/* ------------------------------------------------------------------ */
/* Journal                                                             */
/* ------------------------------------------------------------------ */

/**
 * Number of a cheque as typed (spaces and dashes allowed), kept for a cheque only: a number
 * typed before choosing another means would otherwise sit on a cash line. ASCII, 30 characters.
 */
function bk_cheque_ref($method, $ref)
{
    if ((string) $method !== 'cheque') return '';
    return mb_substr((string) preg_replace('/[^0-9A-Za-z]/', '', (string) $ref), 0, 30);
}

/** Amount typed by a person ("12,50", "12.5") → float, 0 when unreadable. */
function bk_money_in($v)
{
    $v = str_replace(array(' ', "\u{00A0}", '€'), '', str_replace(',', '.', trim((string) $v)));
    return preg_match('/^\d{1,6}(\.\d{1,2})?$/', $v) ? round((float) $v, 2) : 0.0;
}

/** Was the last bk_ledger_add() answered with a line that already existed (same key)? */
function bk_ledger_existing($set = null)
{
    static $existing = false;
    if ($set !== null) $existing = (bool) $set;
    return $existing;
}

/**
 * The idempotency key of a write sent by a form of the organiser: $form is the random mark of the page
 * shown (bk_csrf_token would be the same for the whole session), $what everything typed. The same form
 * sent twice, by a double click or a reload, gives the same key; anything changed gives another one.
 * '' without a mark (a page opened before an update): the write is then not protected, as before.
 */
function bk_idem_of($form, ...$what)
{
    if (!preg_match('/^[0-9a-f]{16,64}$/', (string) $form)) return '';
    $h = md5($form . '|' . implode('|', $what));
    // bytes: hexadecimal digits
    return substr($h, 0, 8) . '-' . substr($h, 8, 4) . '-' . substr($h, 12, 4) . '-' . substr($h, 16, 4) . '-' . substr($h, 20);
}

/** Journal line id of an idempotency key on a competition, 0 if none (write connection: fresh). */
function bk_ledger_by_idem($tourId, $idem)
{
    $r = safe_fetch(safe_w_sql("SELECT BlgId FROM BookingLedger WHERE BlgTournament = " . intval($tourId)
        . " AND BlgIdem = " . StrSafe_DB((string) $idem)));
    return $r ? intval($r->BlgId) : 0;
}

/**
 * Structure that receives the money of a competition: the owner scope of the competition in
 * the AUTH register (club, CD, CR, FED), '' when unknown. Kept on each line for the day the
 * money is collected online and paid out to that structure.
 */
function bk_ledger_benef($tourId)
{
    static $cache = array();
    $tourId = intval($tourId);
    if (!array_key_exists($tourId, $cache)) {
        $rs = safe_r_sql("SELECT AsOwnerScope FROM AuthShare
            INNER JOIN Tournament ON ToCode = AsToCode COLLATE utf8mb4_unicode_ci WHERE ToId = $tourId", false, true);
        $r = $rs ? safe_fetch($rs) : null;
        $cache[$tourId] = $r ? mb_substr((string) $r->AsOwnerScope, 0, 16) : '';
    }
    return $cache[$tourId];
}

/**
 * Writes a journal line. $kind 'payment', 'refund' or 'waiver' (amount given positive, stored
 * with its sign; a waiver is no money: no means of payment, bk_ledger_waive); $date 'YYYY-MM-DD' typed by the organiser ('' = now, local time of the competition).
 * $extra (all optional):
 *   order, stand, staff  food & shop order, stand and volunteer of the line
 *   provider, ref        'manual' (default) or an online provider, and its id of the payment
 *   status               'done' (default), 'pending' (online, not confirmed yet), 'failed'
 *   idem                 idempotency key (UUID) sent by a phone: the same key on the same
 *                        competition gives back the line written the first time, nothing new
 *   benef                receiving structure (default: owner of the competition)
 * Returns the line id, 0 when refused (unknown kind, amount out of range, malformed key).
 * bk_ledger_existing() then tells whether the line already existed.
 */
function bk_ledger_add($tourId, $account, $kind, $amount, $method, $date, $label, $by, $group = 0, array $extra = array())
{
    bk_schema();
    bk_ledger_existing(false);
    $tourId = intval($tourId);
    $amount = round((float) $amount, 2);
    if (!in_array($kind, array('payment', 'refund', 'waiver'), true) || $amount <= 0 || $amount > 999999) return 0;
    if ($kind === 'waiver') { $method = ''; $extra['ref'] = ''; }
    $idem = strtolower(trim((string) ($extra['idem'] ?? '')));   // bytes: a UUID is ASCII
    if ($idem !== '' && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $idem)) return 0;
    if ($idem !== '' && ($id = bk_ledger_by_idem($tourId, $idem))) {
        bk_ledger_existing(true);
        return $id;
    }
    $signed = $kind === 'refund' ? -$amount : $amount;
    $status = in_array($extra['status'] ?? '', array('pending', 'failed'), true) ? $extra['status'] : 'done';
    $provider = preg_match('/^[a-z]{1,12}$/', (string) ($extra['provider'] ?? '')) ? (string) $extra['provider'] : 'manual';
    $ref = mb_substr((string) preg_replace('/[^\x21-\x7E]/', '', (string) ($extra['ref'] ?? '')), 0, 80);
    $benef = array_key_exists('benef', $extra) ? mb_substr(trim((string) $extra['benef']), 0, 16) : bk_ledger_benef($tourId);
    // Re-import anchor (lib/adopt.php): a competition handled in ianseo only has no row yet,
    // and its payments would be left behind when a newer version of it is imported.
    safe_w_sql("INSERT IGNORE INTO BookingCompetitions (BcTournament, BcCode) SELECT ToId, ToCode FROM Tournament WHERE ToId = $tourId");
    // Reached while a page displays accounts (bk_ledger_migrate): the row may be new, so the
    // display cache (lib/competition.php) reads the setup again.
    if (function_exists('bk_rcache')) bk_rcache(null);
    $when =preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $dm) && checkdate((int) $dm[2], (int) $dm[3], (int) $dm[1])
        ? StrSafe_DB($date . ' 12:00:00')
        : bk_local_now_sql("(SELECT ToTimeZone FROM Tournament WHERE ToId = $tourId)");
    $ok = safe_w_sql("INSERT INTO BookingLedger SET BlgTournament = $tourId,
        BlgAccount = "  . StrSafe_DB(mb_substr((string) $account, 0, 25)) . ",
        BlgKind = "     . StrSafe_DB($kind) . ",
        BlgAmount = "   . StrSafe_DB(number_format($signed, 2, '.', '')) . ",
        BlgMethod = "   . StrSafe_DB(array_key_exists($method, bk_payment_methods()) ? $method : '') . ",
        BlgLabel = "    . StrSafe_DB(mb_substr(trim((string) $label), 0, 160)) . ",
        BlgGroup = "    . intval($group) . ",
        BlgClub = "     . StrSafe_DB(mb_substr(trim((string) ($extra['club'] ?? '')), 0, 16)) . ",
        BlgOrder = "    . intval($extra['order'] ?? 0) . ",
        BlgStand = "    . intval($extra['stand'] ?? 0) . ",
        BlgStaff = "    . intval($extra['staff'] ?? 0) . ",
        BlgProvider = " . StrSafe_DB($provider) . ",
        BlgRef = "      . StrSafe_DB($ref) . ",
        BlgStatus = "   . StrSafe_DB($status) . ",
        BlgIdem = "     . ($idem !== '' ? StrSafe_DB($idem) : 'NULL') . ",
        BlgBenef = "    . StrSafe_DB($benef) . ",
        BlgWhen = $when,
        BlgCreated = "  . bk_local_now_sql("(SELECT ToTimeZone FROM Tournament WHERE ToId = $tourId)") . ",
        BlgBy = "       . StrSafe_DB(mb_substr((string) $by, 0, 64)), false, $idem !== '' ? array(1062) : array());
    if (!$ok) {
        // The same key, written by a concurrent request that has just committed: its line.
        bk_ledger_existing(true);
        return bk_ledger_by_idem($tourId, $idem);
    }
    return intval(safe_w_last_id());
}

/**
 * Counter-line of a journal line, both kept: 'cancel' (an entry made by mistake — any line
 * but a cancellation) or 'reject' (a payment that did not go through: cheque refused, card
 * dispute — counted as an incident by the payer trust index). The line is locked while its
 * counter-line is written, so that two clicks cannot write two. Returns the new id, or 0.
 */
function bk_ledger_counter($tourId, $id, $by, $kind, $note = '', $staffId = 0)
{
    bk_schema();
    $tourId = intval($tourId);
    $cond = $kind === 'reject' ? "BlgKind = 'payment' AND BlgStatus = 'done'" : "BlgKind <> 'cancel'";
    $now = bk_local_now_sql("(SELECT ToTimeZone FROM Tournament WHERE ToId = $tourId)");
    safe_w_BeginTransaction();
    $l = safe_fetch(safe_w_sql("SELECT * FROM BookingLedger WHERE BlgId = " . intval($id) . "
        AND BlgTournament = $tourId AND BlgCancelled = 0 AND $cond FOR UPDATE"));
    if (!$l) {
        safe_w_Rollback();
        return 0;
    }
    $kinds = bk_ledger_kinds();
    $d = bk_date_iso($l->BlgWhen);
    $what = mb_strtolower($kinds[$l->BlgKind] ?? $l->BlgKind);
    if ($kind === 'reject') {
        $label = $d !== '' ? bk_t('LedgerRejectOf', bk_date_dmy($d)) : bk_t('LedgerReject');
    } else {
        $label = $d !== '' ? bk_t('LedgerCancelOf', array('kind' => $what, 'date' => bk_date_dmy($d))) : bk_t('LedgerCancel', $what);
    }
    $note = trim((string) $note);
    if ($note !== '') $label .= ' — ' . $note;
    safe_w_sql("INSERT INTO BookingLedger SET BlgTournament = $tourId,
        BlgAccount = "  . StrSafe_DB($l->BlgAccount) . ", BlgKind = " . StrSafe_DB($kind) . ",
        BlgAmount = "   . StrSafe_DB(number_format(-(float) $l->BlgAmount, 2, '.', '')) . ",
        BlgMethod = "   . StrSafe_DB($l->BlgMethod) . ",
        BlgLabel = "    . StrSafe_DB(mb_substr($label, 0, 160)) . ",
        BlgCancels = "  . intval($l->BlgId) . ",
        BlgClub = "     . StrSafe_DB($l->BlgClub) . ",
        BlgOrder = "    . intval($l->BlgOrder) . ",
        BlgStand = "    . intval($l->BlgStand) . ",
        BlgStaff = "    . intval($staffId) . ",
        BlgProvider = " . StrSafe_DB($l->BlgProvider) . ",
        BlgRef = "      . StrSafe_DB($l->BlgRef) . ",
        BlgBenef = "    . StrSafe_DB($l->BlgBenef) . ",
        BlgWhen = $now, BlgCreated = $now,
        BlgBy = "       . StrSafe_DB(mb_substr((string) $by, 0, 64)));
    $new = intval(safe_w_last_id());
    safe_w_sql("UPDATE BookingLedger SET BlgCancelled = $new WHERE BlgId = " . intval($l->BlgId));
    safe_w_Commit();
    // A line of a food & shop order: the order's payment state follows the journal.
    if (intval($l->BlgOrder) > 0 && bk_shp()) shp_order_pay_state(intval($l->BlgOrder));
    return $new;
}

/** Cancels a journal line (an entry made by mistake). Returns the new line id, or 0. */
function bk_ledger_cancel($tourId, $id, $by, $staffId = 0)
{
    return bk_ledger_counter($tourId, $id, $by, 'cancel', '', $staffId);
}

/**
 * A payment that did not go through (cheque refused by the bank, card dispute): its amount is
 * owed again, and the payer trust index counts it as an incident. Returns the new id, or 0.
 */
function bk_ledger_reject($tourId, $id, $by, $note = '', $staffId = 0)
{
    return bk_ledger_counter($tourId, $id, $by, 'reject', $note, $staffId);
}

/**
 * Offers what is left to pay on an account ("Offer the rest"): one 'waiver' line of $amount,
 * with the reason, required (volunteer, judge, mistake…). The line can be cancelled like any
 * other. $staffId: the volunteer at the check-in desk, 0 on the Payments page. Returns the
 * line id, 0 when refused (nothing to offer, no reason).
 */
function bk_ledger_waive($tourId, $account, $amount, $reason, $by, $staffId = 0, $idem = '')
{
    $reason = trim((string) $reason);
    if ($reason === '' || round((float) $amount, 2) <= 0) return 0;
    return bk_ledger_add($tourId, $account, 'waiver', $amount, '', '', bk_t('LedgerWaiver', mb_substr($reason, 0, 120)), $by, 0,
        array('staff' => intval($staffId), 'idem' => $idem));
}

/** 'YYYY-MM-DD…' → 'YYYY-MM-DD', '' when not a date. */
function bk_date_iso($d)
{
    return preg_match('/^(\d{4}-\d{2}-\d{2})/', (string) $d, $m) && $m[1] !== '0000-00-00' ? $m[1] : '';
}

/** 'YYYY-MM-DD…' → 'DD/MM/YYYY' (no dependency on lib/ui.php, loaded by public pages only). */
function bk_date_dmy($d)
{
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $d, $m) ? "$m[3]/$m[2]/$m[1]" : '';
}

/**
 * What is left to pay on an account (bk_accounts row, bk_account), by what it is for: ['reg' =>
 * registrations, 'shop' => food & shop, of which 'served' => orders handed over and 'waiting' =>
 * orders not served yet, which nobody has to have paid already].
 * Money collected on an order pays that order; $online, paid through a provider for purchases, pays
 * the orders; any other payment is not earmarked: it counts on the registrations first, then on the
 * orders, those handed over first.
 */
function bk_account_left_parts($a, $online = 0.0)
{
    $left = max(0.0, (float) $a['remaining']);
    $open = (float) $a['served'] + (float) $a['waiting'];
    $shop = min($left, max(0.0, $open - (float) $online));
    $served = min($shop, max(0.0, (float) $a['served'] - ($open - $shop)));
    return array('reg' => round($left - $shop, 2), 'shop' => round($shop, 2),
        'served' => round($served, 2), 'waiting' => round($shop - $served, 2));
}

/**
 * One payment for a club, of the amount the club pays: $amounts = [account => amount], each
 * account of that club getting a line of its amount (the whole remaining, the registrations
 * only, or anything the organiser typed), all tied by one group number. Accounts of another
 * club and amounts that are not positive are left out. $ref: the cheque number, on every line
 * of the group (one cheque: the deposit slip counts the group once). $form: mark of the form
 * (bk_idem_of): sent twice, the group is written once. Returns ['count', 'total', 'existing' =>
 * everything was already there].
 */
function bk_ledger_pay_club($tourId, $clubCode, $amounts, $method, $date, $note, $by, $ref = '', $form = '')
{
    // One group at a time: its number, and a second click waiting for the first one to end.
    safe_r_sql("SELECT GET_LOCK(CONCAT('bkledger:', DATABASE()), 15)");
    try {
        return bk_ledger_pay_club_run($tourId, $clubCode, $amounts, $method, $date, $note, $by, $ref, $form);
    } finally {
        safe_r_sql("SELECT RELEASE_LOCK(CONCAT('bkledger:', DATABASE()))");
    }
}

function bk_ledger_pay_club_run($tourId, $clubCode, $amounts, $method, $date, $note, $by, $ref, $form)
{
    $tourId = intval($tourId);
    $accounts = bk_accounts($tourId);
    $todo = array();
    foreach ((array) $amounts as $k => $v) {
        $v = round((float) $v, 2);
        if ($v > 0 && isset($accounts[$k]) && $accounts[$k]['club_code'] === (string) $clubCode) $todo[$k] = $v;
    }
    if (!$todo) return array('count' => 0, 'total' => 0.0, 'existing' => false);
    $g = safe_fetch(safe_r_sql("SELECT COALESCE(MAX(BlgGroup), 0) + 1 AS g FROM BookingLedger"));
    $group = $g ? intval($g->g) : 1;
    $label = bk_t('LedgerClub', $clubCode) . (trim((string) $note) !== '' ? ' — ' . trim((string) $note) : '');
    $total = 0.0; $count = 0; $again = 0;
    foreach ($todo as $k => $v) {
        if (!bk_ledger_add($tourId, $k, 'payment', $v, $method, $date, $label, $by, $group,
            array('club' => (string) $clubCode, 'ref' => bk_cheque_ref($method, $ref),
                  'idem' => bk_idem_of($form, 'club', $clubCode, $k, $v, $method, $date, $ref, $note)))) continue;
        if (bk_ledger_existing()) $again++;
        $total += $v; $count++;
    }
    return array('count' => $count, 'total' => round($total, 2), 'existing' => $count > 0 && $again === $count);
}

/**
 * What a club paid for an archer on a competition, its own lines and their counter-lines
 * (BlgClub) — what goes back to it when the archer changes club (lib/clubmoves.php).
 */
function bk_ledger_club_net($tourId, $account, $clubCode)
{
    $r = safe_fetch(safe_r_sql("SELECT COALESCE(SUM(BlgAmount), 0) AS n FROM BookingLedger
        WHERE BlgTournament = " . intval($tourId) . " AND BlgAccount = " . StrSafe_DB((string) $account) . "
          AND BlgClub = " . StrSafe_DB((string) $clubCode) . " AND BlgStatus = 'done'"));
    return $r ? round((float) $r->n, 2) : 0.0;
}

/**
 * Records a refund the organiser owes (BookingRefunds): money already paid was taken off by the
 * server. A licensee anonymised (ANONYMISE): club and amount only. An archer who changed club
 * (CLUBMOVE): their old club, and who it is about ($label).
 */
function bk_refund_add($tourId, $clubCode, $clubName, $amount, $method, $reason = 'ANONYMISE', $label = '')
{
    bk_schema();
    $tourId = intval($tourId);
    safe_w_sql("INSERT INTO BookingRefunds SET BfTournament = $tourId,
        BfClubCode = " . StrSafe_DB(mb_substr((string) $clubCode, 0, 16)) . ",
        BfClubName = " . StrSafe_DB(mb_substr((string) $clubName, 0, 80)) . ",
        BfAmount = "   . StrSafe_DB(number_format((float) $amount, 2, '.', '')) . ",
        BfMethod = "   . StrSafe_DB(array_key_exists($method, bk_payment_methods()) ? $method : '') . ",
        BfReason = "   . StrSafe_DB($reason) . ",
        BfLabel = "    . StrSafe_DB(mb_substr((string) $label, 0, 160)) . ",
        BfCreated = "  . bk_local_now_sql("(SELECT ToTimeZone FROM Tournament WHERE ToId = $tourId)"));
}

/** Refunds of a competition, the ones to make first. */
function bk_refunds_of($tourId)
{
    bk_schema();
    $out = array();
    $rs = safe_r_sql("SELECT * FROM BookingRefunds WHERE BfTournament = " . intval($tourId) . " ORDER BY BfDone, BfId");
    while ($r = safe_fetch($rs)) $out[] = $r;
    return $out;
}

/**
 * The organiser has refunded. The payment lines of the removed person stayed in the journal
 * under the anonymous code: the refund line goes there too, for what that account still
 * holds — nothing more if the organiser already recorded it from the account itself.
 */
function bk_refund_done($tourId, $id, $by)
{
    bk_schema();
    $tourId = intval($tourId);
    safe_w_sql("UPDATE BookingRefunds SET BfDone = 1, BfDoneBy = " . StrSafe_DB(mb_substr((string) $by, 0, 64)) . ",
        BfDoneAt = " . bk_local_now_sql("(SELECT ToTimeZone FROM Tournament WHERE ToId = $tourId)") . "
        WHERE BfId = " . intval($id) . " AND BfTournament = $tourId AND BfDone = 0");
    if (safe_w_affected_rows() < 1) return;
    $f = safe_fetch(safe_r_sql("SELECT * FROM BookingRefunds WHERE BfId = " . intval($id)));
    if (!$f || $f->BfReason !== 'ANONYMISE') return;
    $anon = defined('AUT_ANON_CODE') ? AUT_ANON_CODE : 'ANON';
    $a = bk_account($tourId, $anon);
    $amount = min((float) $f->BfAmount, -$a['remaining']);
    if ($amount > 0.005) {
        bk_ledger_add($tourId, $anon, 'refund', $amount, (string) $f->BfMethod, '',
            bk_t('LedgerAnonRefund', trim($f->BfClubCode . ' ' . $f->BfClubName)), $by);
    }
}

/**
 * What an archer owes on a competition and where they stand: ['reg', 'shop', 'total' (due),
 * 'count', 'paid', 'remaining']. Registrations of any origin, priced by the tariff, plus the
 * shop; minus the journal (bk_account).
 */
function bk_due_total($tourId, $licence)
{
    $a = bk_account($tourId, $licence);
    return array('reg' => $a['reg'], 'shop' => $a['shop'], 'total' => $a['due'], 'count' => count($a['registrations']),
        'paid' => $a['paid'], 'remaining' => $a['remaining'], 'account' => (string) $licence);
}

/**
 * Does the organiser record payments here (at least one journal line of a person's account
 * written outside the food & shop stands)? Without it, nothing is known of what was paid for
 * the registrations: a competition that is over is then not shown as owing anything — paid on
 * site and never recorded is the common case. The stands' lines do not tell: every sale there
 * is recorded, whatever the organiser does with the registrations.
 */
function bk_ledger_tracked($tourId)
{
    return (bool) safe_fetch(safe_r_sql("SELECT BlgId FROM BookingLedger WHERE BlgTournament = " . intval($tourId) . "
        AND BlgStand = 0 AND BlgOrder = 0 AND BlgStatus = 'done' AND BlgAccount <> 'C' AND BlgAccount NOT REGEXP '^G[0-9]+$' LIMIT 1"));
}

/**
 * Is the balance of an account (bk_account()) known? Yes while the competition is not over,
 * when the organiser records the payments here, or when the account holds nothing but food &
 * shop sales — those are all recorded, sale and payment.
 */
function bk_account_known($tourId, $a, $finished)
{
    if (!$finished) return true;
    if ($a['reg'] <= 0.004 && ($a['shop_old'] ?? 0) <= 0.004 && ($a['shp'] ?? 0) > 0.004) return true;
    return bk_ledger_tracked($tourId);
}

/**
 * Competitions where an archer has an account worth showing: something priced on a competition
 * that uses the payments (open on this server, or closed with the payments ticked), a shop
 * order, a food & shop order or a journal line. Newest first: ['ToId', 'ToName', 'ToWhere',
 * 'ToWhenFrom', 'ToWhenTo', 'past', 'tracked' (balance known, bk_account_known), 'due', 'paid',
 * 'remaining', 'payinfo']. $skip: [ToId => true] the caller already shows, not computed at all.
 */
function bk_archer_accounts($licence, $skip = array())
{
    bk_schema();
    $lic = trim((string) $licence);
    if ($lic === '' || bk_account_enid($lic) || bk_account_is_tech($lic)) return array();
    $l = StrSafe_DB($lic);
    $shp = bk_shp() ? " UNION SELECT ShTournament FROM ShopOrders WHERE ShLicence = $l AND ShCustKind = 'ARCHER' AND ShStatus <> 'cancelled'" : '';
    $rs = safe_r_sql("SELECT ToId, ToName, ToWhere, ToWhenFrom, ToWhenTo FROM Tournament
        WHERE ToId IN (
              SELECT EnTournament FROM Entries INNER JOIN BookingCompetitions ON BcTournament = EnTournament
               WHERE EnCode = $l AND EnAthlete = 1 AND (BcFee > 0 OR BcPricing IS NOT NULL)
                 AND (BcPublishLevel >= 2 OR BcPayments = 1)
              UNION SELECT BlgTournament FROM BookingLedger WHERE BlgAccount = $l$shp)
        ORDER BY ToWhenFrom DESC, ToId DESC");
    $tours = array();
    while ($r = safe_fetch($rs)) $tours[] = $r;
    $out = array();
    foreach ($tours as $t) {
        if (isset($skip[intval($t->ToId)])) continue;
        $a = bk_account(intval($t->ToId), $lic);
        if ($a['due'] <= 0 && !$a['moves']) continue;
        $out[] = array('ToId' => intval($t->ToId), 'ToName' => $t->ToName, 'ToWhere' => $t->ToWhere,
            'ToWhenFrom' => $t->ToWhenFrom, 'ToWhenTo' => $t->ToWhenTo, 'past' => bk_is_finished($t->ToWhenTo),
            'tracked' => bk_account_known(intval($t->ToId), $a, true),
            'due' => $a['due'], 'paid' => $a['paid'], 'remaining' => $a['remaining'],
            'payinfo' => bk_payinfo_get(bk_comp_config(intval($t->ToId))));
    }
    return $out;
}
