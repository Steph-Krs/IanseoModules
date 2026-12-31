<?php
/**
 * public/competition.php — detail of an open competition (from the calendar, or the link given
 * by the organiser).
 *
 * Name, dates, discipline, organiser, venue, fee, and the DEPARTURES with their date/time and
 * the places left. Registration button (the registration flow checks everything again on the
 * server: this screen informs).
 *
 * For an archer registered (or who registered clubmates): their account on this competition —
 * balance, means of payment, receipt, survey — and the buttons to their registrations here
 * (registrations.php?t=), the documents (score sheets included) and the food & shop.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/registration.php';
require_once dirname(__DIR__) . '/lib/pricing.php';
require_once dirname(__DIR__) . '/lib/mandate.php';   // bk_mandate_visible
require_once dirname(__DIR__) . '/lib/payment.php';
require_once dirname(__DIR__, 2) . '/pay-lib.php';
require_once dirname(__DIR__) . '/lib/sessionrules.php';
require_once dirname(__DIR__) . '/lib/ffta-event.php';   // itinerary links
require_once dirname(__DIR__) . '/lib/comptheme.php';   // look of each competition
require_once dirname(__DIR__) . '/lib/postpone.php';   // competition moved to other days

$archer = bk_require_archer();

$tourId = intval($_GET['t'] ?? 0);
$embed  = !empty($_GET['embed']);           // fragment (preview) asked by the calendar
$c = $tourId ? bk_comp_one($tourId) : null;

if (!$c) {
    if ($embed) { echo bk_msg('err', bk_t('CompClosedMsg')); exit; }
    bk_head(bk_t('CompTitle'), 'card');
    echo '<div class="bk-card"><h1>' . bk_e(bk_t('CompUnavailable')) . '</h1>' . bk_msg('err', bk_t('CompClosedMsg'))
       . '<p class="bk-alt"><a href="' . bk_e(bk_public_url('calendar.php')) . '">' . bk_e(bk_t('BackCalendar')) . '</a></p></div>';
    bk_foot();
    exit;
}

bk_money_tour($tourId);   // amounts of this page in its currency

// Club of the archer (read again from the licence file) for the eligibility.
$club = $archer->BaClubCode;
$adult = false;
$q = safe_r_sql("SELECT LueCountry, LueCtrlCode FROM LookUpEntries
    WHERE LueCode = " . StrSafe_DB($archer->BaLicence) . " ORDER BY LueDefault DESC LIMIT 1");
if ($r = safe_fetch($q)) { $club = $r->LueCountry; $adult = bk_is_major($r->LueCtrlCode); }

$blocked  = bk_comp_archer_blocked($c, $club);
$sessions = bk_comp_sessions($tourId);
$sesStates = bk_session_states($tourId, $c, $sessions);
$dd       = bk_comp_discipline($c->ToType, $c->ToTypeSubRule, $c->ToTypeName);
$labels   = bk_disc_labels();

$mine = 0; $mineRows = array();
foreach (bk_my_registrations($archer->BaLicence) as $r) {
    if (intval($r->BrTournament) === $tourId) { $mine++; $mineRows[] = $r; }
}
$mates = 0; $mateRows = array();
foreach (bk_authored_registrations($archer->BaId, $archer->BaLicence) as $r) {
    if (intval($r->BrTournament) === $tourId) { $mates++; $mateRows[] = $r; }
}

/** Date and time of a departure, '' when missing. */
function bk_comp_dt($v)
{
    $v = trim((string) $v);
    if ($v === '' || strpos($v, '0000') === 0) return '';
    $ts = strtotime($v);
    return $ts ? bk_t('DateAt', array('date' => date('d/m/Y', $ts), 'time' => date(bk_t('TimeFormat'), $ts))) : '';
}

if (!$embed) {
    bk_head($c->ToName);
    echo '<p class="bk-back"><a href="' . bk_e(bk_public_url('calendar.php')) . '">' . bk_e(bk_t('BackCalendar')) . '</a></p>';
}

echo '<div' . bk_ct_attrs($tourId, 'bk-detail') . '><div class="bk-detail-head">'
    . '<span class="bk-detail-ic">' . bk_disc_icon($dd['key'], 34) . ($dd['para'] ? bk_disc_icon_para(18) : '')
    . (($butt = bk_butt_of($c)) ? bk_butt_icons($butt, 26, bk_t('ButtsLabel') . ' ' . bk_butt_name($butt)) : '') . '</span><div>'
    . '<h1>' . bk_e($c->ToName) . '</h1><p class="bk-detail-sub">'
    . '<span>' . bk_e(($labels[$dd['key']] ?? '') . ($dd['para'] ? ' — ' . bk_t('Para') : '')) . '</span>'
    . '<span>' . bk_e(bk_date_range($c->ToWhenFrom, $c->ToWhenTo)) . '</span>'
    . ($c->ToWhere ? '<span>' . bk_e($c->ToWhere) . '</span>' : '') . '</p>'
    . ($c->ToComDescr ? '<p class="bk-org">' . bk_e(bk_t('OrganisedBy', $c->ToComDescr)) . '</p>' : '')
    . bk_itinerary_html($tourId)
    . '</div></div>';

echo bk_pp_notice($tourId, $mineRows ?: $mateRows);

if ($blocked) {
    echo bk_msg('err', $blocked);
}

echo bk_slot('competition', array('disc' => (string) $dd['key'], 'tour' => $tourId,
    'region' => mb_substr(preg_replace('/\D/', '', (string) ($c->ToCommitee ?? '')), 0, 2)));
echo '<h2>' . bk_e(bk_t('Departures')) . '</h2>';
if (!$sessions) {
    echo '<p class="bk-hint">' . bk_e(bk_t('NoDepYet')) . '</p>';
} else {
    echo '<ul class="bk-dep-list">';
    foreach ($sessions as $s) {
        $pl = intval($s->Places); $pr = intval($s->Pris);
        $left = max(0, $pl - $pr);
        $pc = $pl > 0 ? min(100, round($pr * 100 / $pl)) : 0;
        $dt = bk_comp_dt(bk_session_start($s));
        $st = $sesStates[intval($s->SesOrder)] ?? array('open' => true);
        $shut = $st['open'] ? '' : bk_session_state_text($st);
        echo '<li class="bk-dep' . ($left === 0 ? ' bk-dep-full' : '') . ($shut !== '' ? ' bk-dep-shut' : '') . '"><div class="bk-dep-main">'
            . '<b>' . bk_e(bk_t('DepCap', intval($s->SesOrder))) . ($s->SesName ? ' — ' . bk_e($s->SesName) : '') . '</b>'
            . ($dt ? '<span class="bk-dep-dt">' . bk_e($dt) . '</span>' : '') . '</div>';
        if ($shut !== '') {
            echo '<span class="bk-dep-state">' . bk_e($shut) . '</span>';
        } elseif (!empty($c->BcShowGauges)) {
            echo '<div class="bk-dep-gauge"><span class="bk-gauge' . ($left === 0 ? ' bk-gauge-full' : '') . '"><i style="width:' . $pc . '%"></i></span>'
                . '<span class="bk-dep-num">' . bk_e(bk_t($left > 1 ? 'PlacesMany' : 'PlacesOne', $left)) . '</span></div>';
        }
        // End of the registrations for this departure (its own date, the general one, or one hour
        // before it starts), under its gauge.
        if ($shut === '' && ($close = bk_comp_dt($st['to'] ?? '')) !== '') {
            echo '<span class="bk-dep-close">' . bk_e(bk_t('MnDeadline') . ' ' . $close) . '</span>';
        }
        echo '</li>';
    }
    echo '</ul>';
}

// The archer's account on this competition, and what is left on those of the clubmates they
// registered: something to pay online is offered right under the head buttons.
$lic = bk_clean_licence($archer->BaLicence);
$due = bk_due_total($tourId, $lic);
$over = bk_is_finished($c->ToWhenTo);
$payTop = '';
if (!$over && aut_pay_online_available($tourId)) {
    $rest = max(0.0, $due['remaining']);
    $regRest = !empty(bk_pay_ctx($due)['regs']);
    $accounts = array($lic);
    $seenMates = array($lic => true);
    foreach ($mateRows as $r) {
        $ml = bk_clean_licence($r->BrLicence);
        if ($ml === '' || isset($seenMates[$ml])) continue;
        $seenMates[$ml] = true;
        $md = bk_due_total($tourId, $ml);
        $rest += max(0.0, $md['remaining']);
        $regRest = $regRest || !empty(bk_pay_ctx($md)['regs']);
        $accounts[] = $ml;
    }
    if ($rest > 0.005) {
        $payTop = aut_pay_online_link($tourId, array('regs' => $regRest, 'accounts' => $accounts, 'amount' => round($rest, 2)));
    }
}

echo '<div class="bk-detail-act">';
$cp = bk_pricing_public(bk_pricing_get($c));   // free registrations: only said to the archers concerned, when they register
$priced = bk_pricing_is_advanced($cp) || (float) $c->BcFee > 0;
if (bk_pricing_is_advanced($cp)) {
    // The fixed prices (base, then "Young tariff: …" per category rule); the other adjustments
    // (origin, several sessions, session chosen) are too many to detail here.
    foreach (bk_price_cat_lines($c->BcFee, $cp) as $line) {
        echo '<p class="bk-fee">' . bk_e(bk_t('LabelColon', $line['label'])) . ' ' . bk_e(bk_eur($line['amount'])) . '</p>';
    }
    if (bk_pricing_has_adjust($cp)) echo '<p class="bk-hint">' . bk_e(bk_t('FeeAdjustOther')) . '</p>';
} elseif ((float) $c->BcFee > 0) {
    echo '<p class="bk-fee">' . bk_e(bk_t('Fee', bk_eur($c->BcFee))) . '</p>';
}
if ($priced && !$over && ($extraText = aut_pay_extra_text($tourId)) !== '') echo '<p class="bk-hint">' . bk_e($extraText) . '</p>';
echo $payTop;
$regs  = ($mine + $mates) > 0 ? '<a class="bk-btn" href="' . bk_e(bk_public_url('registrations.php?t=' . $tourId)) . '">' . bk_e(bk_t('NavMyRegs')) . '</a>' : '';
$toReg = bk_e(bk_public_url('register-comp.php?t=' . $tourId));
if ($over) {
    echo '<p class="bk-tag">' . bk_e(bk_t('CompOver')) . '</p>' . $regs;
} elseif ($blocked) {
    // Why (clubs allowed, early openings): the archer knows whether to wait or not.
    echo '<p class="bk-hint">' . bk_e($blocked) . '</p>' . ($regs !== '' ? ' ' . $regs : '');
} elseif ($mine > 0) {
    // One registration per archer: nothing more for them, only clubmates (adults register them).
    echo '<p class="bk-tag bk-tag-on">' . bk_e(bk_t('AlreadyIn')) . ($mine > 1 ? ' (' . $mine . ')' : '') . '</p>'
        . (empty($c->BcSingleReg) ? '<a class="bk-btn bk-btn-primary" href="' . $toReg . '">' . bk_e(bk_t('AddReg')) . '</a> '
            : ($adult ? '<a class="bk-btn" href="' . $toReg . '">' . bk_e(bk_t('RegisterMate')) . '</a> ' : ''))
        . $regs;
} else {
    echo '<a class="bk-btn bk-btn-primary" href="' . $toReg . '">' . bk_e(bk_t('RegisterBtn')) . '</a>' . ($regs !== '' ? ' ' . $regs : '');
}
$scoresheets = false;
foreach (array_merge($mineRows, $mateRows) as $r) {
    if (empty($r->BrLicHold) && !bk_sheet_no_target($r->ToType, $r->QuTarget)
            && bk_sheet_mode($tourId, $r->QuSession, !empty($c->BcAllowScoresheet), !empty($r->BkHasScore),
                $r->ToWhenFrom, $r->ToWhenTo) !== '') { $scoresheets = true; break; }
}
// The archer's statistics of this competition are in its documents too (lib/compstats.php).
require_once dirname(__DIR__) . '/lib/compstats.php';
if (bk_docs_list($c, $tourId) || (bk_dossard_available($c, $tourId) && ($mine + $mates) > 0) || $scoresheets
    || bk_cs_mine($tourId, $archer->BaLicence)) {
    echo ' <a class="bk-btn" href="' . bk_e(bk_public_url('documents.php?t=' . $tourId)) . '">' . bk_e(bk_t('DocsBtn')) . '</a>';
}
// Food & shop of the competition, when the organiser switched it on.
if (!$over && is_file(dirname(__DIR__) . '/../shop/lib/link.php')) {
    require_once dirname(__DIR__) . '/../shop/lib/link.php';
    $shpLinks = shp_public_links($tourId);
    if ($shpLinks['shop'] !== '') {
        echo ' <a class="bk-btn" href="' . bk_e($shpLinks['shop']) . '">' . bk_e(shp_t('ShCusBookingBtn')) . '</a>';
    }
}
echo '</div>';

// The archer's account on this competition: what they owe, how to pay it, the receipt, the
// survey once it is over.
$free = $due['total'] <= 0 && abs($due['paid']) < 0.005;
require_once dirname(__DIR__) . '/lib/survey.php';
$sv = bk_survey_open_for($archer->BaLicence)[$tourId] ?? null;
if ($mine > 0 || !$free || $sv) {
    $known = !$over || bk_ledger_tracked($tourId);
    $paid  = $due['remaining'] <= 0.005;
    echo '<section class="bk-comp-acc"><h2>' . bk_e(bk_t('AccountTitle')) . '</h2>';
    if (!$free) echo '<p class="bk-due">' . bk_balance_line($due, $known, $tourId, $payTop === '') . '</p>';
    if (!$free && !$paid && $known) {
        echo bk_payinfo_box(bk_payinfo_get(bk_comp_config($tourId)), bk_payment_get($tourId, $archer->BaLicence));
    }
    echo '<p class="bk-comp-acc-act"><a class="bk-btn" href="' . bk_e(bk_public_url('receipt.php?comp=' . $tourId)) . '">'
        . bk_e(bk_t('AccountReceipt')) . '</a>';
    if ($sv) {
        echo ' <a class="bk-btn bk-btn-primary" href="' . bk_e(bk_public_url('survey.php?t=' . $tourId)) . '">'
            . bk_e(bk_t(intval($sv->Answered) ? 'SurveyEditIcon' : 'SurveyGiveIcon')) . '</a>';
    }
    echo '</p></section>';
}
echo '</div>';
if (!$embed) bk_foot();
