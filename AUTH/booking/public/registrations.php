<?php
/**
 * public/registrations.php — "My registrations": consultation and cancellation, waiting lists,
 * balance of each competition, registrations made for clubmates.
 *
 * ?t=<competition>: the same for ONE competition (button "My registrations" of its page), with
 * the very same cards (rg_card, rg_mates_card) kept open instead of folding.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/registration.php';
require_once dirname(__DIR__) . '/lib/targets.php';
require_once dirname(__DIR__) . '/lib/payment.php';
require_once dirname(__DIR__) . '/lib/mandate.php';   // bk_mandate_visible
require_once dirname(__DIR__) . '/lib/waitlist.php';
require_once dirname(__DIR__) . '/lib/events.php';   // tags of the events chosen
require_once dirname(__DIR__, 2) . '/shop/lib/link.php';   // shop of a competition
require_once dirname(__DIR__) . '/lib/comptheme.php';   // look of each competition
require_once dirname(__DIR__) . '/lib/postpone.php';   // competition moved to other days

$archer = bk_require_archer();

/**
 * The departure of one registration, its main information: "Departure 1 - 5D" once a target is
 * given (a registration waiting for validation, or held, has none to show).
 */
function rg_dep($r)
{
    $held = !empty($r->BrLicHold);
    $h = '<span class="bk-reg-dep"><span>' . bk_e(bk_t('DepCap', intval($held ? $r->BrHoldSession : $r->QuSession))) . '</span>';
    if (!$held && intval($r->BrValidated ?? 1) !== 0 && intval($r->QuTarget) > 0) {
        $tgt = intval($r->QuTarget) . $r->QuLetter;
        $h .= '<span class="bk-reg-tgt" title="' . bk_e(bk_t('TargetX', $tgt)) . '"><span class="bk-reg-sep">-</span>' . bk_e($tgt) . '</span>';
    }
    return $h . '</span>';
}

/** Who entered the registration (when not the archer) and when, in a small corner block. */
function rg_when($r, $withPerson)
{
    $by = '';
    if (!$withPerson) {
        $keys = array('MANAGER' => 'ByClub', 'CLUB' => 'ByClubmate', 'DELEG' => 'ByDelegate', 'IMPORT' => 'ByOrganiser');
        if (isset($keys[$r->BrByRole])) $by = '<span class="bk-reg-by">' . bk_e(bk_t($keys[$r->BrByRole])) . '</span>';
    }
    $ts = strtotime((string) ($r->BrCreated ?? ''));
    // An entry of the organiser has no hour of its own: the core notes its last change, on the server's clock.
    $hour = (string) ($r->BrByRole ?? '') === 'IMPORT' ? '' : '<span>' . date('H:i', $ts) . '</span>';
    $date = $ts ? '<span class="bk-reg-date" title="' . bk_e(bk_t('RegDateTip')) . '"><span>' . bk_e(date(bk_t('HomeDepDateFmt'), $ts))
        . '</span>' . $hour . '</span>' : '';
    return ($by . $date) === '' ? '' : '<span class="bk-reg-when">' . $by . $date . '</span>';
}

/** The tags of one registration: person (club tab), category, events, validation. */
function rg_tags($r, $withPerson = false)
{
    $h = '<p class="bk-tags">';
    if ($withPerson) {
        $h .= '<span class="bk-tag bk-tag-on">' . bk_e(trim($r->EnFirstName . ' ' . $r->EnName)) . '</span>'
            . '<span class="bk-tag">' . bk_e($r->EnCode) . '</span>';
    }
    $h .= '<span class="bk-tag">' . bk_e($r->DivDescription ?: $r->EnDivision) . '</span>'
        . '<span class="bk-tag">' . bk_e($r->ClDescription ?: $r->EnClass) . '</span>';
    // Registration suspended by the daily licence check (lib/licences.php): out of its departure
    // until the licence is in the federation file again.
    if (!empty($r->BrLicHold)) {
        // Its licence is missing, or its new club cannot be placed within the rule (lib/clubmoves.php).
        $club = (string) ($r->BrHoldReason ?? '') === 'club';
        return $h . '<span class="bk-tag bk-tag-wait" title="' . bk_e(bk_t($club ? 'ClubHeldTip' : 'LicHeldTip')) . '">'
            . bk_e(bk_t($club ? 'ClubHeldTag' : 'LicHeldTag')) . '</span></p>';
    }
    if (isset($r->EnIndClEvent) && intval($r->EnIndClEvent) === 0) {
        $h .= '<span class="bk-tag" title="' . bk_e(bk_t('OutOfEventsTip')) . '">' . bk_e(bk_t('OutOfEvents')) . '</span>';
    }
    // Events chosen (duels declined, team events), on the shoot that carries them.
    foreach (bk_ev_tags($r) as $evTag) $h .= '<span class="bk-tag">' . bk_e($evTag) . '</span>';
    if (isset($r->BrValidated) && intval($r->BrValidated) === 0) {
        $h .= '<span class="bk-tag bk-tag-wait">' . bk_e(bk_t('PendingVal')) . '</span>';
    }
    return $h . '</p>';
}

/**
 * One registration: departure, author and date, tags, then $mid (request, balance) and the
 * buttons $act. The places of these parts change with the width (bk.css).
 */
function rg_row($r, $withPerson, $act, $mid = '')
{
    return '<div class="bk-reg bk-reg-row">' . rg_dep($r) . rg_when($r, $withPerson) . rg_tags($r, $withPerson) . $mid
        . ($act !== '' ? '<div class="bk-reg-act">' . $act . '</div>' : '') . '</div>';
}

/** The archer's request to the organiser, when they wrote one. */
function rg_request($r)
{
    return trim((string) $r->BrRequest) !== '' ? '<p class="bk-org">' . bk_e(bk_t('RequestX', $r->BrRequest)) . '</p>' : '';
}

/** Link to change a registration (lib/modify.php), while the registration is open. */
function rg_modify_link($enId)
{
    return '<a class="bk-btn bk-reg-mod" href="' . bk_e(bk_public_url('register-comp.php?edit=' . intval($enId))) . '">' . bk_e(bk_t('RegModBtn')) . '</a>';
}

/**
 * Address the forms of this page post to: explicit, since posting back to "?ok=1…" would show
 * the registration confirmation again.
 */
function rg_action()
{
    global $onlyTour;
    return bk_e(bk_public_url('registrations.php' . ($onlyTour ? '?t=' . $onlyTour : '')));
}

/** Balance of an account (bk_due_total), computed once per display: buttons and balance both read it. */
function rg_due($t, $lic)
{
    static $seen = array();
    $k = intval($t) . '|' . $lic;
    return $seen[$k] ?? ($seen[$k] = bk_due_total($t, $lic));
}

/**
 * The "Change" and "Cancel" buttons of a registration, each while its deadline runs
 * (bk_change_window: by default until the registration closes / the eve of the competition, or
 * until the departure starts when the organiser allows it). '' when neither applies. Same rules as
 * bk_unregister: a suspended registration follows the departure it was taken from, an entry of the
 * organiser is left to them on a competition they did not publish.
 */
function rg_action_buttons($r, $own, $confirmKey, $labelKey)
{
    global $archer;
    static $cfgs = array();
    $t = intval($r->BrTournament);
    if (!isset($cfgs[$t])) $cfgs[$t] = bk_comp_config($t);
    $w = bk_change_window($t, $cfgs[$t], intval(!empty($r->BrLicHold) ? $r->BrHoldSession : $r->QuSession));
    $mine = (string) ($r->BrByRole ?? '') !== 'IMPORT' || intval($cfgs[$t]->BcOpen ?? 0) === 1;
    // The archer's own rows carry no licence (bk_my_registrations): it is theirs.
    $account = bk_account_key(bk_clean_licence($own ? $archer->BaLicence : $r->EnCode), $r->BrEnId);
    return ($w['modify']['ok'] && empty($r->BrLicHold) ? rg_modify_link($r->BrEnId) : '')
         . ($w['cancel']['ok'] && $mine ? rg_cancel_form($r->BrEnId, $confirmKey, $labelKey, rg_due($t, $account)['paid'] > 0.005) : '');
}

/**
 * Cancellation form of a registration. $paid: something was paid on its account; the amount given
 * back is then shown, and confirmed, on a card of its own (rg_cancel_card) instead of a question.
 */
function rg_cancel_form($enId, $confirmKey, $labelKey, $paid = false)
{
    return '<form class="bk-reg-cancel" method="post" action="' . rg_action() . '"'
        . ($paid ? '' : ' onsubmit="return confirm(' . bk_e(json_encode(bk_t($confirmKey), JSON_UNESCAPED_UNICODE)) . ')"') . '>'
        . bk_csrf_field() . '<input type="hidden" name="action" value="cancel"><input type="hidden" name="enid" value="' . intval($enId) . '">'
        . '<button type="submit" class="bk-btn bk-btn-danger">' . bk_e(bk_t($labelKey)) . '</button></form>';
}

/**
 * Before a registration of an account where money was received is cancelled: what goes back, how,
 * and the confirmation. $e: row of the registration; $q: bk_cancel_quote(); the form sends the
 * amount shown, asked again when it is no longer the right one ($changed).
 */
function rg_cancel_card($e, $q, $changed)
{
    bk_head(bk_t('CancelRegConfirm'), 'card');
    echo '<div class="bk-card"><h1>' . bk_e(bk_t('CancelRegConfirm')) . '</h1>' . ($changed ? bk_msg('err', bk_t('CancelChanged')) : '')
        . '<p><b>' . bk_e($e->ToName) . '</b><br>' . bk_e(trim($e->EnFirstName . ' ' . $e->EnName)
        . ($e->BkSession ? ' — ' . bk_t('DepCap', intval($e->BkSession)) : '')) . '</p>'
        . bk_cancel_quote_html(intval($e->EnTournament), $q)
        . '<form method="post" action="' . rg_action() . '" class="bk-cancel-act">' . bk_csrf_field()
        . '<input type="hidden" name="action" value="cancel"><input type="hidden" name="enid" value="' . intval($e->EnId) . '">'
        . '<input type="hidden" name="back" value="' . number_format($q['back'], 2, '.', '') . '">'
        . '<button type="submit" class="bk-btn bk-btn-danger">' . bk_e(bk_t('CancelConfirmBtn')) . '</button>'
        . '<a class="bk-btn" href="' . rg_action() . '">' . bk_e(bk_t('CancelKeepBtn')) . '</a></form></div>';
    bk_foot();
    exit;
}

/** Score sheet (when the organiser allows it) and, for one's own shoot with arrows, its statistics. */
function rg_doc_buttons($r, $own)
{
    $h = '';
    // Official score sheet: blank in advance when the organiser allows it, with the results from
    // the first score (bk_sheet_mode). A suspended registration has no departure.
    if (empty($r->BrLicHold) && !bk_sheet_no_target($r->ToType, $r->QuTarget)
            && bk_sheet_mode($r->BrTournament, $r->QuSession, !empty($r->BcAllowScoresheet),
                !empty($r->BkHasScore), $r->ToWhenFrom, $r->ToWhenTo) !== '') {
        $h .= '<a class="bk-btn" href="' . bk_e(bk_public_url('scoresheet-official.php?enid=' . intval($r->BrEnId)))
            . '" target="_blank" rel="noopener">' . bk_e(bk_t('Scoresheet')) . '</a>';
    }
    // Arrows scored: the statistics of this shoot (lib/compstats.php).
    if ($own && !empty($r->BkHasArrows)) {
        $h .= '<a class="bk-btn" href="' . bk_e(bk_public_url('stats-comp.php?e=' . intval($r->BrEnId))) . '">' . bk_e(bk_t('CsBtn')) . '</a>';
    }
    return $h;
}

/**
 * All the buttons of a registration, as two groups (documents, then change and cancel): each group
 * takes a line of its own on phones, where its buttons share the width and the height (bk.css).
 */
function rg_buttons($r, $own, $confirmKey, $labelKey)
{
    $h = '';
    foreach (array(rg_doc_buttons($r, $own), rg_action_buttons($r, $own, $confirmKey, $labelKey)) as $grp) {
        if ($grp !== '') $h .= '<div class="bk-reg-grp">' . $grp . '</div>';
    }
    return $h;
}

/** Share the participation: the icon on phones, the icon and a short label on computers. */
function rg_share($tourId)
{
    $tip = bk_e(bk_t('ShareTip'));
    return '<a class="bk-btn bk-share" href="' . bk_e(bk_public_url('share.php?t=' . intval($tourId))) . '" title="' . $tip . '" aria-label="' . $tip . '">'
        . '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">'
        . '<path d="M17 6 7 11.5M7 12.5 17 18" fill="none" stroke="currentColor" stroke-width="2.4"/>'
        . '<circle cx="18" cy="5" r="3.2" fill="currentColor"/><circle cx="6" cy="12" r="3.2" fill="currentColor"/>'
        . '<circle cx="18" cy="19" r="3.2" fill="currentColor"/></svg><span>' . bk_e(bk_t('ShareShort')) . '</span></a>';
}

/** Is the signed-in archer of age? (registering clubmates when one registration is the limit) */
function rg_adult()
{
    global $archer;
    static $adult = null;
    if ($adult === null) {
        $lue = bk_lookup_licence($archer->BaLicence);
        $adult = $lue ? bk_is_major($lue->LueCtrlCode) : false;
    }
    return $adult;
}

/**
 * Above the registrations of a competition: its documents, its survey and a new registration —
 * the latter while one may still be added (registration open; with one registration per
 * archer, only for clubmates, by an adult).
 */
function rg_top($t, $c, $regs, $svOpen)
{
    $h = '';
    $withArrows = false;   // arrows or a score: a statistics page or a score sheet to open
    foreach ($regs as $r0) if (!empty($r0->BkHasArrows) || !empty($r0->BkHasScore)) $withArrows = true;
    if (bk_docs_list($c, $t) || bk_dossard_available($c, $t) || !empty($c->BcAllowScoresheet) || $withArrows) {
        $h .= '<a class="bk-btn" href="' . bk_e(bk_public_url('documents.php?t=' . $t)) . '">' . bk_e(bk_t('DocsBtn')) . '</a>';
    }
    if (isset($svOpen[$t])) {
        $h .= '<a class="bk-btn bk-btn-primary" href="' . bk_e(bk_public_url('survey.php?t=' . $t)) . '">'
            . bk_e(bk_t(intval($svOpen[$t]->Answered) ? 'SurveyEditIcon' : 'SurveyGiveIcon')) . '</a>';
    }
    if (!empty($c->BcIsOpen) && !bk_is_finished($c->ToWhenTo)) {
        $single = !empty(bk_comp_config($t)->BcSingleReg);
        if (!$single || rg_adult()) {
            $h .= '<a class="bk-btn bk-btn-primary" href="' . bk_e(bk_public_url('register-comp.php?t=' . $t)) . '">'
                . bk_e(bk_t($single ? 'RegisterMate' : 'NewReg')) . '</a>';
        }
    }
    return $h === '' ? '' : '<div class="bk-reg-top">' . $h . '</div>';
}

/**
 * Below the registrations of a competition: what the archer owes, paid and has left, their
 * account and receipt, the shop, then the means of payment while something is to be paid.
 */
function rg_pay($t, $c, $archer)
{
    $lic   = bk_clean_licence($archer->BaLicence);
    $due   = rg_due($t, $lic);
    $paid  = $due['remaining'] <= 0.005;
    $free  = $due['total'] <= 0 && abs($due['paid']) < 0.005;
    $pastG = bk_is_finished($c->ToWhenTo);
    $known = !$pastG || bk_ledger_tracked($t);   // over and not recorded here: nothing is claimed
    $pay   = (!$free && !$paid && $known) ? bk_payinfo_get(bk_comp_config($t)) : array();
    $decl  = (!$free && !$paid) ? bk_payment_get($t, $archer->BaLicence) : null;

    $bal = '';
    if (!$free) {
        if ($known) {
            $p = bk_balance_parts($due, $t);
            $bal = '<p class="bk-due bk-reg-bal"><span>' . $p['due'] . '</span><span class="bk-bal-paid">' . $p['paid'] . '</span>'
                . '<span class="bk-bal-state">' . $p['state'] . '</span></p>';
        } else {
            $bal = '<p class="bk-due bk-reg-bal">' . bk_balance_line($due, false, $t) . '</p>';
        }
    }
    $btn = '<a class="bk-btn" href="' . bk_e(bk_public_url('receipt.php?comp=' . $t)) . '">' . bk_e(bk_t('AccountReceipt')) . '</a>';
    // Food & shop of the competition, as on its page.
    if (!$pastG && ($shpUrl = shp_public_links($t)['shop']) !== '') {
        $btn .= '<a class="bk-btn" href="' . bk_e($shpUrl) . '">' . bk_e(shp_t('ShCusBookingBtn')) . '</a>';
    }
    return '<div class="bk-reg-pay"><div class="bk-reg-paytop">' . $bal . '<div class="bk-reg-payact">' . $btn . '</div></div>'
        . bk_payinfo_box($pay, $decl) . '</div>';
}

/** Waiting lists of the archer (and of the clubmates they put on one). */
function rg_waits($waits, $archer)
{
    echo '<section class="bk-block bk-wait" style="margin-bottom:16px"><h2>' . bk_e(bk_t('WaitLists')) . '</h2>';
    foreach ($waits as $w) {
        $self = bk_clean_licence($w->BwLicence) === bk_clean_licence($archer->BaLicence);
        $who  = $self ? '' : ' — ' . bk_t('ForWhom', trim($w->LueFamilyName . ' ' . $w->LueName) . ' (' . $w->BwLicence . ')');
        $what = ($w->DivDescription ?: $w->BwDivision) . ', ' . ($w->ClDescription ?: $w->BwClass) . ', '
              . (intval($w->BwSession) ? bk_t('DepLower', intval($w->BwSession)) : bk_t('AnyDep'));
        echo '<div class="bk-reg"><p><b>' . bk_e($w->ToName) . '</b> <span class="bk-hint">'
            . bk_e(bk_date_range($w->ToWhenFrom, $w->ToWhenTo) . $who) . '</span></p><p class="bk-tags">'
            . '<span class="bk-tag">' . bk_e($what) . '</span>';
        if (intval($w->BwStatus) === 0) {
            echo '<span class="bk-tag bk-tag-wait">' . bk_e(bk_t('Position', bk_waitlist_position($w))) . '</span></p>'
                . '<form method="post" action="' . rg_action() . '" onsubmit="return confirm(' . bk_e(json_encode(bk_t('WaitLeaveConfirm'), JSON_UNESCAPED_UNICODE)) . ')">'
                . bk_csrf_field() . '<input type="hidden" name="action" value="leave_wait"><input type="hidden" name="w" value="' . intval($w->BwId) . '">'
                . '<button type="submit" class="bk-btn bk-btn-danger">' . bk_e(bk_t('WaitLeaveBtn')) . '</button></form>';
        } elseif (intval($w->BwStatus) === 1) {
            echo '<span class="bk-tag bk-tag-on">' . bk_e(bk_t('WaitGotTag')) . '</span></p><p class="bk-org">'
                . bk_e(bk_t($self ? 'WaitGotTextSelf' : 'WaitGotTextMate', array('date' => bk_date_fr($w->BwDone), 'dep' => intval($w->BwSession))))
                . '</p>';
        } else {
            echo '<span class="bk-tag">' . bk_e(bk_t('WaitRemovedTag')) . '</span></p><p class="bk-org">' . bk_e(bk_waitlist_note($w)) . '</p>';
        }
        echo '</div>';
    }
    echo '</section>';
}

/** Opening tag of a competition card ($hidden: a past one, shown by the filter of the list). */
function rg_article($t, $c, $hidden)
{
    $dd = bk_comp_discipline($c->ToType, $c->ToTypeSubRule, $c->ToTypeName);
    return '<article' . bk_ct_attrs($t, 'bk-item', true, $hidden ? 'display:none' : '')
        . ' data-past="' . (bk_is_finished($c->ToWhenTo) ? 1 : 0) . '" data-disc="' . bk_e($dd['key']) . '"><div class="bk-item-main">';
}

/** Title of a competition card. */
function rg_title($tag, $c, $iconSize)
{
    $dd = bk_comp_discipline($c->ToType, $c->ToTypeSubRule, $c->ToTypeName);
    return '<' . $tag . ' class="bk-item-h"><span class="bk-item-ic">' . bk_disc_icon($dd['key'], $iconSize) . '</span>'
        . bk_e($c->ToName) . '</' . $tag . '>';
}

/** Dates, place and, when given, number of departures of a competition. */
function rg_meta($c, $nb = 0)
{
    return '<p class="bk-meta"><span>' . bk_e(bk_date_range($c->ToWhenFrom, $c->ToWhenTo)) . '</span>'
        . ($c->ToWhere ? '<span>' . bk_e($c->ToWhere) . '</span>' : '')
        . ($nb ? '<span class="bk-code">' . bk_e(bk_t($nb > 1 ? 'DepCountMany' : 'DepCountOne', $nb)) . '</span>' : '') . '</p>';
}

/**
 * The archer's card of one competition — the same in "My registrations", where it folds ($folds),
 * and on registrations.php?t=, where it stays open. Sharing, documents and new registration, each
 * registration, balance and means of payment. $regs may be empty on ?t= (an account without an
 * online registration: entered by the organiser, or orders of the shop).
 */
function rg_card($t, $c, $regs, $archer, $svOpen, $folds)
{
    $nb = count($regs);
    $past = bk_is_finished($c->ToWhenTo);
    $h = rg_article($t, $c, $folds && $past) . rg_title('h2', $c, 24)
        . '<div class="bk-meta-row">' . ($nb ? rg_share($t) : '') . rg_meta($c, $nb) . '</div>' . bk_pp_notice($t, $regs) . '<div class="bk-item-body">';
    if ($nb) {
        $h .= rg_top($t, $c, $regs, $svOpen) . '<div class="bk-reg-list">';
        foreach ($regs as $r) $h .= rg_row($r, false, rg_buttons($r, true, 'CancelDepConfirm', 'CancelDepBtn'), rg_request($r));
        $h .= '</div>';
        if (empty($c->BcIsOpen) && !$past) $h .= '<p class="bk-hint">' . bk_e(bk_t('RegsClosed')) . '</p>';
        $h .= rg_pay($t, $c, $archer);
    } else {
        $due = rg_due($t, bk_clean_licence($archer->BaLicence));
        $h .= '<p class="bk-empty">' . bk_e(bk_t('NoRegsComp')) . '</p>';
        if ($due['total'] > 0 || abs($due['paid']) >= 0.005) $h .= rg_pay($t, $c, $archer);
    }
    return $h . '</div></div></article>';
}

/** The card of the registrations made for clubmates on one competition ("My club"). */
function rg_mates_card($t, $c, $regs)
{
    $unpaid = false;
    $h = rg_article($t, $c, false) . rg_title('h3', $c, 22) . rg_meta($c) . bk_pp_notice($t, $regs)
        . '<div class="bk-item-body"><div class="bk-reg-list">';
    foreach ($regs as $r) {
        $h .= rg_row($r, true, rg_buttons($r, false, 'CancelRegConfirm', 'CancelBtn'), rg_mate_balance($t, $r, $unpaid));
    }
    $h .= '</div>';
    $pay = $unpaid ? bk_payinfo_get(bk_comp_config($t)) : array();   // means accepted (competition level)
    if ($pay) $h .= '<div class="bk-payinfo"><b>' . bk_e(bk_t('PayMeansTitle')) . '</b>' . bk_paylist_html($pay) . '</div>';
    return $h . '</div></div></article>';
}

/** The cards of "My club" ($byTour: competition => registrations), with their explanation. */
function rg_mates($byTour)
{
    $h = '<section class="bk-authored"><p class="bk-hint" style="margin-top:0">' . bk_e(bk_t('ClubTabHint')) . '</p>'
        . '<div class="bk-authored-list">';
    foreach ($byTour as $t => $regs) $h .= rg_mates_card($t, $regs[0], $regs);
    return $h . '</div></section>';
}

/** Registrations grouped by competition: id => rows, in the order received. */
function rg_by_competition($rows)
{
    $out = array();
    foreach ($rows as $r) $out[intval($r->BrTournament)][] = $r;
    return $out;
}

/**
 * Page of ONE competition: its waiting rows, the archer's card and the card of the registrations
 * they made for clubmates, as in "My registrations".
 */
function rg_one_competition($tourId, $archer, $regs, $authored, $waits, $svOpen)
{
    $mine = rg_by_competition($regs)[$tourId] ?? array();
    $mates = rg_by_competition($authored)[$tourId] ?? array();
    $waits = array_values(array_filter($waits, function ($w) use ($tourId) { return intval($w->BwTournament) === $tourId; }));
    $c = $mine ? $mine[0] : ($mates ? $mates[0] : null);
    if (!$c) {
        $c = safe_fetch(safe_r_sql("SELECT ToName, ToWhere, ToWhenFrom, ToWhenTo, ToType, ToTypeSubRule, ToTypeName, BcOpen
            FROM Tournament INNER JOIN BookingCompetitions ON BcTournament = ToId WHERE ToId = $tourId"));
        // Nothing of theirs on a competition the organiser has not published: not even its name — but
        // for an account they have there (payments, orders of the shop).
        if ($c && intval($c->BcOpen) !== 1) {
            $due = rg_due($tourId, bk_clean_licence($archer->BaLicence));
            if ($due['total'] <= 0 && abs($due['paid']) < 0.005) $c = null;
        }
    }

    if ($c) {
        echo '<p class="bk-back"><a href="' . bk_e(bk_public_url('competition.php?t=' . $tourId)) . '">← '
            . bk_e($c->ToName . ' - ' . bk_t('CompInfoSuffix')) . '</a></p>';
    }
    if ($waits) rg_waits($waits, $archer);
    if ($c && ($mine || (!$mates && !$waits))) echo '<div class="bk-list">' . rg_card($tourId, $c, $mine, $archer, $svOpen, false) . '</div>';
    elseif (!$c) echo '<p class="bk-empty">' . bk_e(bk_t('NoRegsComp')) . '</p>';
    if ($mates) echo '<h2>' . bk_e(bk_t('NavClub')) . '</h2>' . rg_mates(array($tourId => $mates));
    echo '<p class="bk-alt" style="margin-top:18px"><a href="' . bk_e(bk_public_url('registrations.php')) . '">'
        . bk_e(bk_t('AllMyRegs')) . '</a></p>';
}

/** Balance of a registration made for a clubmate, with the means they declared; flags $unpaid. */
function rg_mate_balance($tourId, $r, &$unpaid)
{
    $dueA = rg_due($tourId, bk_clean_licence($r->BrLicence));
    if ($dueA['total'] > 0 && $dueA['remaining'] > 0.005) $unpaid = true;
    if ($dueA['total'] <= 0 && abs($dueA['paid']) < 0.005) return '';
    $pyA = bk_payment_get($tourId, $r->BrLicence);
    $declA = $pyA ? bk_payment_decl_label($pyA->PyDeclMethod ?? '', $pyA->PyDeclWhen ?? '') : '';
    return '<p class="bk-org">' . bk_balance_line($dueA, !bk_is_finished($r->ToWhenTo) || bk_ledger_tracked($tourId), $tourId)
        . ($declA ? '&nbsp;·&nbsp; ' . bk_t('ChoiceX', bk_e($declA)) : '') . '</p>';
}

$onlyTour = intval($_GET['t'] ?? 0);   // one competition only (see the head of this file)

$err = '';
$ok  = !empty($_GET['ok']) ? bk_t('RegSaved') : (!empty($_GET['wait']) ? bk_t('WaitSaved') : (!empty($_GET['mod']) ? bk_t('RegModSaved') : ''));
// Money given back by the change just made (register-comp.php), said once.
$okBack = $ok !== '' ? (string) ($_SESSION['BK_GiveBack'] ?? '') : '';
unset($_SESSION['BK_GiveBack']);

// Registration confirmed or changed: amount + means of payment of the competition just registered
// for, shown prominently (when the archer expects them).
$okDue = null; $okPay = array(); $okSubject = null;
$okTour = $onlyTour;
if ((!empty($_GET['ok']) || !empty($_GET['mod'])) && $okTour > 0) {
    // Group registration: ?s=<licence> names the clubmate registered. Someone else's details
    // are shown only after checking AGAIN that it is a clubmate of the signed-in archer
    // (guard against a forged ?s=).
    $okSubjectLic = bk_clean_licence($_GET['s'] ?? '');
    if ($okSubjectLic !== '' && $okSubjectLic !== bk_clean_licence($archer->BaLicence)) {
        $selfLue = bk_lookup_licence($archer->BaLicence);
        if ($selfLue) $okSubject = bk_lookup_clubmate($okSubjectLic, $selfLue->LueCountry, (string) $selfLue->LueIocCode);
        // Or an archer of another club who allows this one to register them.
        if (!$okSubject) {
            require_once dirname(__DIR__) . '/lib/delegates.php';
            if (bk_delegate_allows($okSubjectLic, $archer->BaLicence)) $okSubject = bk_lookup_licence($okSubjectLic);
        }
    }
    $okLic = $okSubject ? $okSubjectLic : $archer->BaLicence;
    $okDue = bk_due_total($okTour, $okLic);
    if ($okDue['remaining'] > 0.005) {
        $okPay = bk_payinfo_get(bk_comp_config($okTour));
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif (($_POST['action'] ?? '') === 'cancel') {
        $enid = intval($_POST['enid'] ?? 0);
        // Keep the competition BEFORE the removal: the row is gone afterwards.
        $rsT = safe_r_sql("SELECT EnId, EnTournament, EnTournament AS BrTournament, EnCode, EnFirstName, EnName, ToName,
                IF(BrLicHold IS NULL, QuSession, BrHoldSession) AS BkSession
            FROM Entries INNER JOIN Qualifications ON QuId = EnId INNER JOIN Tournament ON ToId = EnTournament
            LEFT JOIN BookingRegistrations ON BrEnId = EnId WHERE EnId = $enid");
        $rT  = safe_fetch($rsT);
        $acc = $rT ? bk_account_key(bk_clean_licence($rT->EnCode), $enid) : '';
        // Something was paid: told what goes back first, and nothing is written before they confirm.
        if ($rT && bk_unregister_check($enid, $archer->BaId, $archer->BaLicence)['ok']) {
            $quote = bk_cancel_quote(intval($rT->BrTournament), $acc, $enid);
            $seen = isset($_POST['back']) ? round((float) $_POST['back'], 2) : null;
            if ($quote['paid'] > 0.005 && ($seen === null || abs($seen - $quote['back']) > 0.005)) {
                rg_cancel_card($rT, $quote, $seen !== null);
            }
        }
        $res = bk_unregister($enid, $archer->BaId, $archer->BaLicence);
        if (!empty($res['ok'])) {
            bk_log('REG_CANCEL', $rT ? bk_clean_licence($rT->EnCode) : $archer->BaLicence);
            if ($rT) {
                // The departure left, never the others: some may be shooting, or have their score sheets printed.
                if ($res['session']) bk_replan_session(intval($rT->BrTournament), $res['session'], bk_comp_config(intval($rT->BrTournament)));
                bk_waitlist_process(intval($rT->BrTournament));   // the place goes to the waiting list
                $okBack = bk_give_back_text(intval($rT->BrTournament), bk_give_back(intval($rT->BrTournament), $acc, $archer->BaLicence));
            }
            $ok = bk_t('RegCancelled');
        } else {
            $err = $res['msg'] ?? bk_t('CancelFailed');
        }
    } elseif (($_POST['action'] ?? '') === 'leave_wait') {
        $wid = intval($_POST['w'] ?? 0);
        // Read before leaving: whose place it is (the journal names the archer concerned).
        $rW = safe_fetch(safe_r_sql("SELECT BwLicence FROM BookingWaitlist WHERE BwId = $wid"));
        if (bk_waitlist_leave($wid, $archer->BaId, $archer->BaLicence)) {
            bk_log('WAIT_LEAVE', $rW ? $rW->BwLicence : $archer->BaLicence);
            $ok = bk_t('WaitLeft');
        } else {
            $err = bk_t('WaitGone');
        }
    }
}

// Waiting lists of this archer (and those they put clubmates on): still waiting, or
// what happened since their last visit — then marked as seen.
$waits = bk_waitlist_for_archer($archer->BaId, $archer->BaLicence);

$regs = bk_my_registrations($archer->BaLicence);
// Open satisfaction surveys of this archer, one query for the whole page.
require_once dirname(__DIR__) . '/lib/survey.php';
$svOpen = bk_survey_open_for($archer->BaLicence);
// Registrations the archer made FOR clubmates (group).
$authored = bk_authored_registrations($archer->BaId, $archer->BaLicence);

// Every write of this request is done (cancellation, waiting list): the display may read each
// competition's setup and departures once (lib/competition.php, bk_rcache).
bk_rcache_scope(true);

bk_head(bk_t('NavMyRegs'));

if ($ok && $okDue && $okDue['remaining'] > 0.005) {
    require_once dirname(__DIR__, 2) . '/pay-lib.php';
    $okLink = aut_pay_online_link($okTour, bk_pay_ctx($okDue) + array('amount' => $okDue['remaining']));
    echo '<div class="bk-confirm"><p>'
        . (empty($_GET['ok']) ? '<b>' . bk_e($ok) . '</b>' . ($okBack !== '' ? ' ' . bk_e($okBack) : '') : ($okSubject ? bk_t('ConfirmSavedFor', bk_e(trim($okSubject->LueFamilyName . ' ' . $okSubject->LueName))) : bk_t('ConfirmSaved')))
        . ' ' . bk_t('ConfirmLeft', bk_e(bk_eur($okDue['remaining'], false, $okTour)))
        . ' <span class="bk-hint">' . bk_e(bk_t('ConfirmLeftHint')) . '</span></p>';
    if ($okLink !== '') {
        $okExtra = aut_pay_extra_text($okTour);
        echo '<p>' . $okLink . ($okExtra !== '' ? ' <span class="bk-hint">' . bk_e($okExtra) . '</span>' : '') . '</p>';
    }
    if ($okPay) echo '<p class="bk-confirm-h">' . bk_e(bk_t('PayMeans')) . '</p>' . bk_paylist_html($okPay);
    echo '</div>';
} elseif ($ok) {
    echo bk_msg('ok', $ok . ($okBack !== '' ? ' ' . $okBack : ''));
}
if (!empty($_GET['ok']) && $okTour > 0) {
    echo '<p class="bk-confirm-share"><a class="bk-btn bk-btn-primary" href="' . bk_e(bk_public_url('share.php?t=' . $okTour)) . '">'
        . bk_e(bk_t('ShareBig')) . '</a></p>';
}
echo $err ? bk_msg('err', $err) : '';

// Registrations cancelled since the last visit because the new club of the archer may not take
// part (lib/clubmoves.php): told once.
require_once dirname(__DIR__) . '/lib/clubmoves.php';
foreach (bk_club_notices($archer->BaLicence, true) as $n) {
    echo bk_msg('err', bk_t('ClubCancelNotice', array('tour' => $n['tour'], 'club' => $n['club'])));
}

if ($onlyTour > 0) {
    rg_one_competition($onlyTour, $archer, $regs, $authored, $waits, $svOpen);
    bk_foot();
    exit;
}

// Waiting lists.
if ($waits) {
    rg_waits($waits, $archer);
    bk_waitlist_mark_seen($archer->BaId, $archer->BaLicence);
}

bk_pp_mark_seen($archer, array_merge($regs, $authored));

if (!$regs && !$authored) {
    echo '<p class="bk-empty">' . bk_e(bk_t('NoRegs')) . ' <a href="' . bk_e(bk_public_url('calendar.php')) . '">'
        . bk_e(bk_t('SeeOpenComps')) . '</a>.</p>';
}
if ($authored) {
    echo '<div class="bk-tabs" id="bk-tabs" role="tablist">'
        . '<button type="button" class="bk-tab on" data-tab="mine">' . bk_e(bk_t('NavMyRegs')) . '</button>'
        . '<button type="button" class="bk-tab" data-tab="club">' . bk_e(bk_t('NavClub')) . ' <span class="bk-tab-count">' . count($authored) . '</span></button>'
        . '</div>';
}

echo '<div class="bk-tabpanel" data-panel="mine">';
if ($regs) {
    echo '<p style="margin:0 0 12px"><a class="bk-btn" href="' . bk_e(bk_public_url('agenda.php')) . '">' . bk_e(bk_t('AgendaAuto')) . '</a>'
        . ' <a class="bk-btn" href="' . bk_e(bk_public_url('calendar-ics.php')) . '">' . bk_e(bk_t('AgendaFile')) . '</a>'
        . ' <span class="bk-hint">' . bk_e(bk_t('AgendaHint')) . '</span></p>';
}
if (!$regs && $authored) echo '<p class="bk-empty">' . bk_e(bk_t('NoOwnRegs')) . '</p>';

if ($regs) {
    // One card per competition, one block per departure.
    $groups = array();
    foreach (rg_by_competition($regs) as $t => $rows) $groups[$t] = array('c' => $rows[0], 'regs' => $rows);
    // From the nearest date to the furthest, whatever the filter shown: upcoming ones (the one
    // under way included, it is not over) from the soonest, past ones from the latest.
    $upG = array(); $pastGroups = array();
    foreach ($groups as $t => $g) {
        if (bk_is_finished($g['c']->ToWhenTo)) $pastGroups[$t] = $g; else $upG[$t] = $g;
    }
    uasort($upG, function ($a, $b) { return strcmp($a['c']->ToWhenFrom, $b['c']->ToWhenFrom); });
    uasort($pastGroups, function ($a, $b) { return strcmp($b['c']->ToWhenFrom, $a['c']->ToWhenFrom); });
    $groups = $upG + $pastGroups;
    bk_ct_get(array_keys($groups));   // looks of all the cards, read at once
    // Disciplines present, for the filter.
    $labels = bk_disc_labels();
    $discList = array();
    foreach ($groups as $g0) {
        $dd0 = bk_comp_discipline($g0['c']->ToType, $g0['c']->ToTypeSubRule, $g0['c']->ToTypeName);
        $discList[$dd0['key']] = $labels[$dd0['key']] ?? $dd0['key'];
    }
    asort($discList);

    // Upcoming by default; past ones are a click away.
    echo '<div class="bk-reg-filters" id="bk-regfilters"><div class="bk-rf-status">'
        . '<button type="button" class="bk-rf-btn on" data-past="0">' . bk_e(bk_t('Upcoming')) . '</button>'
        . '<button type="button" class="bk-rf-btn" data-past="1">' . bk_e(bk_t('Past')) . '</button></div>';
    if (count($discList) > 1) {
        echo '<label class="bk-rf-disc">' . bk_e(bk_t('Discipline')) . ' <select id="bk-rf-discsel"><option value="all">' . bk_e(bk_t('All')) . '</option>';
        foreach ($discList as $dk => $dlab) echo '<option value="' . bk_e($dk) . '">' . bk_e($dlab) . '</option>';
        echo '</select></label>';
    }
    echo '</div><div class="bk-list">';

    foreach ($groups as $t => $g) echo rg_card($t, $g['c'], $g['regs'], $archer, $svOpen, true);
    echo '</div><p class="bk-empty" id="bk-reg-none"' . ($upG ? ' hidden' : '') . '>' . bk_e(bk_t('NoRegMatch')) . '</p>';
    ?>
  <script>
  (function () {
    var f = document.getElementById('bk-regfilters'); if (!f) return;
    var items = document.querySelectorAll('#bk .bk-list .bk-item');
    var none = document.getElementById('bk-reg-none');
    var status = '0', disc = 'all';   // upcoming at first, as rendered by the server
    function apply() {
      var shown = 0, set = function () {
        Array.prototype.forEach.call(items, function (a) {
          var ok = a.getAttribute('data-past') === status
                && (disc === 'all' || a.getAttribute('data-disc') === disc);
          a.style.display = ok ? '' : 'none'; if (ok) shown++;
        });
        if (none) none.hidden = shown > 0;
      };
      if (window.AutMotion) AutMotion.flip(items, set); else set();
    }
    Array.prototype.forEach.call(f.querySelectorAll('.bk-rf-btn'), function (b) {
      b.addEventListener('click', function () {
        Array.prototype.forEach.call(f.querySelectorAll('.bk-rf-btn'), function (x) { x.classList.remove('on'); });
        b.classList.add('on'); status = b.getAttribute('data-past'); apply();
      });
    });
    var sel = document.getElementById('bk-rf-discsel');
    if (sel) sel.addEventListener('change', function () { disc = this.value; apply(); });
  })();
  </script>
    <?php
}

// Accounts on competitions without an online registration of this archer (entered by the
// organiser in ianseo, shop only): their balance and receipt belong here too.
$regTours = array();
foreach ($regs as $r) $regTours[intval($r->BrTournament)] = true;
$others = bk_archer_accounts(bk_clean_licence($archer->BaLicence), $regTours);
if ($others) {
    echo '<section class="bk-block" style="margin-top:16px"><h2>' . bk_e(bk_t('OtherComps')) . '</h2>'
        . '<p class="bk-hint">' . bk_e(bk_t('OtherCompsHint')) . '</p>';
    foreach ($others as $x) {
        echo '<div class="bk-reg"><p><b>' . bk_e($x['ToName']) . '</b> <span class="bk-hint">'
            . bk_e(bk_date_range($x['ToWhenFrom'], $x['ToWhenTo']) . ($x['ToWhere'] ? ' — ' . $x['ToWhere'] : '')) . '</span></p>'
            . '<p class="bk-due">' . bk_balance_line(array('total' => $x['due'], 'paid' => $x['paid'], 'remaining' => $x['remaining'],
                'account' => bk_clean_licence($archer->BaLicence)),
                !$x['past'] || $x['tracked'], $x['ToId']) . '</p>'
            . '<p><a class="bk-btn" href="' . bk_e(bk_public_url('receipt.php?comp=' . $x['ToId'])) . '">' . bk_e(bk_t('AccountReceipt')) . '</a>'
            . (!$x['past'] && ($xl = shp_public_links($x['ToId'])['shop']) !== ''
                ? ' <a class="bk-btn" href="' . bk_e($xl) . '">' . bk_e(shp_t('ShCusBookingBtn')) . '</a>' : '')
            . '</p></div>';
    }
    echo '</section>';
}
// Payer trust index (AUTH core): the archer's own level and why, in its alert and block modes.
if (is_file(dirname(__DIR__, 2) . '/trust-lib.php')) {
    require_once dirname(__DIR__, 2) . '/trust-lib.php';
    $trustMe = aut_trust_archer_html(bk_clean_licence($archer->BaLicence));
    if ($trustMe !== '') echo '<section class="bk-block" style="margin-top:16px">' . $trustMe . '</section>';
}
echo '</div>';   // panel "mine"

if ($authored) {
    // Registrations made for clubmates — grouped by competition.
    $ag = rg_by_competition($authored);
    bk_ct_get(array_keys($ag));
    echo '<div class="bk-tabpanel" data-panel="club" hidden>' . rg_mates($ag) . '</div>';
    ?>
  <script>
  (function () {
    var tabs = document.getElementById('bk-tabs'); if (!tabs) return;
    var panels = document.querySelectorAll('#bk .bk-tabpanel');
    Array.prototype.forEach.call(tabs.querySelectorAll('.bk-tab'), function (b) {
      b.addEventListener('click', function () {
        var key = b.getAttribute('data-tab');
        Array.prototype.forEach.call(tabs.querySelectorAll('.bk-tab'), function (x) { x.classList.remove('on'); });
        b.classList.add('on');
        Array.prototype.forEach.call(panels, function (p) {
          var was = p.hidden;
          p.hidden = p.getAttribute('data-panel') !== key;
          if (was && !p.hidden && window.AutMotion) AutMotion.show(p);
        });
      });
    });
  })();
  </script>
    <?php
}
?>
<script>
// Competition cards that fold: closed by default (title and dates only), a click on the head
// shows everything. One by one.
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('#bk .bk-item'), function (it) {
    var h = it.querySelector('.bk-item-h'); if (!h) return;
    it.classList.add('bk-collapsible');
    var tog = document.createElement('span');
    tog.className = 'bk-item-toggle'; tog.setAttribute('aria-hidden', 'true'); tog.textContent = '⌄';
    h.appendChild(tog);
    function set(o) { it.classList.toggle('bk-open', o); }
    var open = false;
    function toggle() { open = !open; if (window.AutMotion) AutMotion.fold(it, set, open); else set(open); }
    h.addEventListener('click', toggle);
    var meta = it.querySelector('.bk-meta');
    if (meta) { meta.style.cursor = 'pointer'; meta.addEventListener('click', toggle); }
  });
})();
</script>
<?php bk_foot(); ?>
