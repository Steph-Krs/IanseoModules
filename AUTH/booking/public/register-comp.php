<?php
/**
 * public/register-comp.php — registration of a licensee for a competition.
 *
 * Every rule is checked again HERE, on the server, when writing: the calendar informs, it
 * does not allow. A public page can trust nothing the browser sends back.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/registration.php';
require_once dirname(__DIR__) . '/lib/pricing.php';
require_once dirname(__DIR__) . '/lib/caps.php';
require_once dirname(__DIR__) . '/lib/targets.php';
require_once dirname(__DIR__) . '/lib/documents.php';   // bk_doc_distances
require_once dirname(__DIR__) . '/lib/payment.php';     // means of payment
require_once dirname(__DIR__, 2) . '/pay-lib.php';      // what paying online adds to a price
require_once dirname(__DIR__) . '/lib/waitlist.php';
require_once dirname(__DIR__) . '/lib/events.php';
require_once dirname(__DIR__) . '/lib/modify.php';
require_once dirname(__DIR__) . '/lib/delegates.php';  // registrations allowed by archers of other clubs, default bow
require_once dirname(__DIR__) . '/lib/comptheme.php';   // look of each competition

$archer = bk_require_archer();

$tourId = intval($_GET['t'] ?? $_POST['t'] ?? 0);

// ?edit=<EnId>: the same form changes an existing online registration (lib/modify.php) — its
// own or one made for a clubmate, until the registration closes. Filled in from it on the first
// display; never a waiting list, and the registration does not count against itself.
$editId = intval($_GET['edit'] ?? $_POST['edit'] ?? 0);
$editRow = null;
if ($editId) {
    list($editRow, $editWhy) = bk_reg_modifiable($editId, $archer);
    if (!$editRow) {
        bk_head(bk_t('RegModTitle'), 'card');
        echo '<div class="bk-card"><h1>' . bk_e(bk_t('RegModImpossible')) . '</h1>' . bk_msg('err', $editWhy)
           . '<p class="bk-alt"><a href="' . bk_e(bk_public_url('registrations.php')) . '">' . bk_e(bk_t('NavMyRegs')) . '</a></p></div>';
        bk_foot();
        exit;
    }
    $tourId = intval($editRow->BrTournament);
}
$cfg    = bk_comp_config($tourId);
bk_money_tour($tourId);   // amounts of this page in its currency

/** Stops with a card "registration not possible". */
function bk_reg_stop($msg, $back = true)
{
    bk_head(bk_t('RegTitle'), 'card');
    echo '<div class="bk-card"><h1>' . bk_e(bk_t('RegImpossible')) . '</h1>' . bk_msg('err', $msg)
       . ($back ? '<p class="bk-alt"><a href="' . bk_e(bk_public_url('calendar.php')) . '">' . bk_e(bk_t('BackCalendarPlain')) . '</a></p>' : '')
       . '</div>';
    bk_foot();
    exit;
}

// A competition not open cannot be registered for, even by direct address.
// A change was already allowed by bk_reg_modifiable (it may outlive the registration window).
if (!$tourId || (empty($cfg->BcIsOpen) && !$editRow)) bk_reg_stop(bk_t('RegNotOpen'));

// First display of a change: the form starts from the registration as it is.
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($editRow && !$isPost) {
    $carrier = bk_shoots_in_order($tourId, $editRow->EnCode, $editRow->EnDivision);
    $evNow = $editRow->BrEvOpts !== null ? intval($editRow->BrEvOpts) : bk_ev_opts_from_entry($carrier ? $carrier[0] : $editRow);
    $_POST = array('division' => $editRow->EnDivision, 'class' => $editRow->EnClass, 'face' => intval($editRow->EnTargetFace),
        'session' => intval($editRow->QuSession), 'letter' => $editRow->BrWantLetter, 'with' => $editRow->BrWantWith,
        'request' => $editRow->BrRequest, 'wheelchair' => intval($editRow->EnWChair) > 0 ? 1 : '',
        'ev_nofinals' => ($evNow & BK_EV_NOFINALS) ? 1 : '', 'ev_team' => ($evNow & BK_EV_TEAM) ? 1 : '', 'ev_mix' => ($evNow & BK_EV_MIX) ? 1 : '');
    $isPost = true;   // the form is shown as if it had come back with these values
}

$rs = safe_r_sql("SELECT ToId, ToName, ToWhere, ToWhenFrom, ToWhenTo, ToType FROM Tournament WHERE ToId = $tourId");
$tour = safe_fetch($rs);

// Competition over: no registration, even if the window was left open.
if ($tour && bk_is_finished($tour->ToWhenTo)) bk_reg_stop(bk_t('RegOver'));

// A place freed since the last look belongs to the waiting list, not to whoever opens
// this page first: the list is served BEFORE the places offered below are counted.
bk_waitlist_process($tourId);

// Federal identity of the SIGNED-IN archer: source of their club (which limits the group
// registration) and of their age (only an adult registers someone else).
$selfLue = bk_lookup_licence($archer->BaLicence);
if (!$selfLue) {
    // Gone from the licence file since the sign-in: the operator is named, not the organiser.
    require_once dirname(__DIR__, 2) . '/legal-lib.php';
    bk_reg_stop(bk_t('LicenceUnknown', aut_legal_contact()), false);
}

// Group registration: an ADULT licensee may register a clubmate of THEIR club by typing
// their licence number. The SUBJECT of the registration is the signed-in archer by default
// ("self" mode); it becomes the clubmate found ("club" mode) as soon as a valid licence of
// their club is given. The rest of the page works on $lue (the subject) and $subjectLicence.
$canGroup   = bk_is_major($selfLue->LueCtrlCode);
$groupMode  = false;
$lue        = $selfLue;
$clubErr    = '';
$reqSubject = bk_clean_licence($_POST['subject'] ?? $_GET['subject'] ?? '');
if ($editRow) {
    // A change: the subject is the registration's archer (bk_reg_modifiable checked the right).
    $reqSubject = '';
    if (bk_clean_licence($editRow->BrLicence) !== bk_clean_licence($archer->BaLicence)) {
        $mateLue = bk_lookup_licence($editRow->BrLicence);
        if (!$mateLue) bk_reg_stop(bk_t('RgModNoLicence'));
        $groupMode = true;
        $lue = $mateLue;
    }
}
if ($reqSubject !== '' && $reqSubject !== bk_clean_licence($archer->BaLicence)) {
    if (!$canGroup) {
        $clubErr = bk_t('OnlyAdultGroup');
    } else {
        $mate = bk_lookup_clubmate($reqSubject, $selfLue->LueCountry, (string) $selfLue->LueIocCode);
        // Or an archer of any club who allows this one to register them (their profile, lib/delegates.php).
        if (!$mate && bk_delegate_allows($reqSubject, $archer->BaLicence)) $mate = bk_lookup_licence($reqSubject);
        if ($mate && bk_clean_licence($mate->LueCode) === bk_clean_licence($archer->BaLicence)) $mate = $lue;   // their own number
        elseif ($mate) { $groupMode = true; $lue = $mate; }
        else $clubErr = bk_t('MateUnknown');
    }
}
$subjectLicence = bk_clean_licence($lue->LueCode);
// Registered by someone of another club they allowed (lib/delegates.php): its own author role.
// bytes: club codes are ASCII
$otherClub = $groupMode && strtoupper(trim((string) $lue->LueCountry)) !== strtoupper(trim((string) $selfLue->LueCountry));
$byRole = $groupMode ? ($otherClub ? 'DELEG' : 'CLUB') : 'SELF';

// Clubmates already registered by this archer and STILL in their club (shortcut of the
// group registration). The club is checked again: an archer who changed club is gone.
$mates = $canGroup ? bk_authored_clubmates($archer->BaId, $archer->BaLicence, $selfLue->LueCountry) : array();
// And those who allow this archer to register them, already registered by them or not.
if ($canGroup) {
    $mates += bk_delegators_of($archer->BaLicence);
    unset($mates[bk_clean_licence($archer->BaLicence)]);
    asort($mates);
}

$divisions = bk_reg_divisions($tourId);
$division  = (string) ($_POST['division'] ?? $_GET['division'] ?? '');
// First display: the default bow of the archer registered (their profile), when this competition has it.
if ($division === '') $division = bk_bow_division($divisions, bk_default_bow($subjectLicence));
if ($division === '' || !isset($divisions[$division])) $division = (string) array_key_first($divisions);

$classes = $division !== '' ? bk_reg_classes($tourId, $lue->LueCtrlCode, $lue->LueSex, $division) : array();
$class   = (string) ($_POST['class'] ?? '');
if ($class === '' || !isset($classes[$class])) $class = (string) array_key_first($classes);

$sessions = bk_comp_sessions($tourId);
$sesStates = bk_session_states($tourId, $cfg, $sessions);   // open, closed, waiting for another one to be full…
$sessionOrder = intval($_POST['session'] ?? 0);
$request = trim((string) ($_POST['request'] ?? ''));

// Faces really possible for this category, from the competition setup — never a free list.
// Their sizes (cm) are kept too, to show them under the category.
// SPECIFIC gauge too (below): places left PER DEPARTURE for this PROFILE (bow type + category +
// face chosen), on top of the overall gauge. 0 ⇒ the departure is full for this profile and the
// registration is refused there (admission check, face sharing). Both in ONE opening of the
// competition: CreateTourSession costs and writes (options of the competition, flags) each time.
// Two places on the target for a wheelchair or a bow stand: the gauge counts them, or the archer
// would read "2 places", be refused when sending, and never be offered the waiting list.
$wheel = $isPost ? !empty($_POST['wheelchair']) : bk_wheelchair_get($subjectLicence) > 0;
$facesDispo = array();
$faceSizes  = array();
$curFace = 0;
$profileLeft = array();
$faceNever = array();   // departures none of whose targets takes this face: no use waiting for one
if ($division !== '' && $class !== '') {
    $fi = bk_with_tournament($tourId, function () use ($tourId, $division, $class, $sessions, $editId, $wheel) {
        $raw = bk_caps_faces_for($tourId, $division, $class);
        $sizes = array();
        foreach ($raw as $f) if (intval($f['cm']) > 0) $sizes[intval($f['cm'])] = true;
        krsort($sizes);
        $choices = bk_caps_face_choices($tourId, $division, $class, $raw ?: null);
        $cur = 0;
        if ($choices) {
            $want = intval($_POST['face'] ?? 0);
            $cur = ($want && isset($choices[$want])) ? $want : intval(array_key_first($choices));
        }
        $left = $never = array();
        if ($cur > 0) {
            foreach ($sessions as $s) {
                $o = intval($s->SesOrder);
                $ctx = bk_profile_ctx($tourId, $o, $editId);
                $left[$o] = $ctx === null ? null : bk_profile_left($ctx, $division, $class, $cur, $wheel);
                if ($left[$o] === 0 && bk_profile_never($ctx, $division, $class, $cur)) $never[$o] = true;
            }
        }
        return array('choices' => $choices, 'sizes' => array_keys($sizes), 'cur' => $cur, 'left' => $left, 'never' => $never);
    });
    $facesDispo  = $fi['choices'];
    $faceSizes   = $fi['sizes'];
    $curFace     = $fi['cur'];
    $profileLeft = $fi['left'];
    $faceNever   = $fi['never'];
}

// Distances of the category (lets the archer check outdoor I / outdoor N). Only DISTINCT
// distances (a competition often declares the same metres in two blocks D1/D2).
$catDists = ($division !== '' && $class !== '' && !empty($tour->ToType))
    ? bk_doc_distances($tourId, $tour->ToType, $division, $class) : array();
$catMetres = array();
foreach ($catDists as $d) if (intval($d['metres']) > 0) $catMetres[intval($d['metres'])] = true;
krsort($catMetres);
$catMetres = array_keys($catMetres);

// Registrations this archer already has on this competition: to offer another departure and
// announce the effect on the events.
$mine = array_values(array_filter(bk_reg_existing($tourId, $subjectLicence), function ($d) use ($editId) {
    return intval($d->EnId) !== $editId;   // a change: the registration itself is not "another one"
}));
$mineSessions = array();
foreach ($mine as $d) $mineSessions[intval($d->QuSession)] = true;
// One registration per archer (option): this subject already has theirs.
$singleDone = !empty($cfg->BcSingleReg) && $mine;

// Waiting list (lib/waitlist.php): with the list on, a departure full for this profile
// stays selectable and the same form puts the archer on its list instead of registering.
// One waiting request per weapon: a departure of a weapon already waited for is not offered.
// A change: only while the registration is open, and only after the archer confirmed giving up
// their place (bk_reg_modify_to_wait).
$waitOn = bk_waitlist_on($cfg) && (!$editRow || !empty($cfg->BcIsOpen));
$myWait = array();   // weapon => waiting row of the subject of this form
foreach (bk_waitlist_for_archer($archer->BaId, $archer->BaLicence) as $w) {
    if (intval($w->BwTournament) === $tourId && intval($w->BwStatus) === 0
        && bk_clean_licence($w->BwLicence) === $subjectLicence) $myWait[$w->BwDivision] = $w;
}
$sessionFull = array();   // departure => full for this profile
// A departure where every registration waits for the organiser (BdWaitAll): the form always puts
// the archer on its list, as for a full departure.
$sesRules = bk_session_rules($tourId);
$waitAllDep = array();
foreach ($sessions as $s) {
    $o = intval($s->SesOrder);
    $waitAllDep[$o] = !empty($sesRules[$o]->BdWaitAll);
    $sessionFull[$o] = $waitAllDep[$o] || bk_waitlist_full($s, $profileLeft[$o] ?? null);
}

// Tariff: origin and rank are fixed for this registration (the club and the number of
// registrations already made do not depend on the form); only category and departure change
// the price, computed again live on the browser side.
$pricing  = bk_pricing_for($tourId, bk_pricing_get($cfg));
$provTier = bk_prov_tier($pricing, $lue->LueCountry);
$nextRank = count($mine) + 1;
if ($editRow) {
    // Its own rank among the archer's registrations, as the amount due counts it.
    foreach (bk_account_registrations($tourId, $subjectLicence) as $accOne) {
        foreach ($accOne['rows'] as $i => $accRow) if ($accRow['enid'] === $editId) $nextRank = $i + 1;
    }
}
$provDelta = $provTier === 'dept' ? (float) $pricing['prov']['dept']
           : ($provTier === 'region' ? (float) $pricing['prov']['region'] : 0.0);
$rankDelta = 0.0; $rankTh = 0;
foreach ($pricing['rank'] as $th => $d) {
    $th = (int) $th;
    if ($nextRank >= $th && $th > $rankTh) { $rankTh = $th; $rankDelta = (float) $d; }
}
$freeReason = bk_free_reason($pricing, $lue->LueCountry, bk_org_agrement($tourId));
$calc = bk_price_calc($cfg->BcFee, $pricing, $division, $class, $sessionOrder, $provTier, $nextRank, $freeReason);
$showPrice = ((float) $cfg->BcFee > 0) || bk_pricing_is_advanced($pricing);

// Payment choices offered to the competitor (means + when), when there is a fee.
$payChoices = array(); $payDecl = '';
if ($showPrice) {
    $payChoices = bk_payinfo_choices(bk_payinfo_get($cfg));
    if ($payChoices) {
        $pRow = bk_payment_get($tourId, $subjectLicence);
        if ($pRow && $pRow->PyDeclMethod !== '') $payDecl = $pRow->PyDeclMethod . '|' . $pRow->PyDeclWhen;
    }
}

// Archers already registered, for the wish "on the same target as…": those of the subject's club,
// and those of other clubs who accept such requests (BaWishOpen, set on their profile).
$clubmates = array();
$club = (string) $lue->LueCountry;
$rs = safe_r_sql("SELECT EnCode, EnFirstName, EnName, QuSession, CoName,
        " . ($club !== '' ? "CoCode = " . StrSafe_DB($club) : "0") . " AS Mate
    FROM Entries
    INNER JOIN Qualifications ON QuId = EnId
    INNER JOIN Countries ON CoId = EnCountry
    LEFT JOIN BookingArchers ON BaLicence = EnCode" . bk_coll() . "
    WHERE EnTournament = " . intval($tourId) . " AND EnAthlete = 1
      AND EnCode <> '' AND EnCode <> " . StrSafe_DB($subjectLicence) . "
      AND (" . ($club !== '' ? "CoCode = " . StrSafe_DB($club) . " OR " : "") . "BaWishOpen = 1)
    ORDER BY EnFirstName, EnName, QuSession");
// One line per shoot: an archer on two departures is offered twice.
while ($r = safe_fetch($rs)) { $r->Rank = count($clubmates); $clubmates[] = $r; }
/**
 * Order of the "same target as" list for the departure chosen: club then other clubs on that
 * departure, then club then other clubs on the other departures (by departure), each by name
 * (Rank = order of the query). Same order as the script of the page (bk-with-order).
 */
function bk_with_sort(array $rows, $ses)
{
    $key = function ($r) use ($ses) {
        $here = !$ses || intval($r->QuSession) === $ses;
        return array(($here ? 0 : 2) + (intval($r->Mate) ? 0 : 1), $here ? 0 : intval($r->QuSession));
    };
    $tagged = array();
    foreach ($rows as $r) $tagged[] = array($key($r), $r->Rank, $r);
    usort($tagged, function ($a, $b) { return [$a[0], $a[1]] <=> [$b[0], $b[1]]; });
    return array_column($tagged, 2);
}
$clubmates = bk_with_sort($clubmates, $sessionOrder);
// Only an archer offered above, shooting on the departure chosen, may be asked for; a
// registration being changed keeps its wish.
$wantWith = (string) ($_POST['with'] ?? '');
$wantOk = false;
foreach ($clubmates as $c) {
    if ((string) $c->EnCode === $wantWith && intval($c->QuSession) === $sessionOrder) $wantOk = true;
}
if ($wantWith !== '' && !$wantOk && !($editRow && $wantWith === (string) $editRow->BrWantWith)) {
    $wantWith = '';
}

// Letters available on this departure (A, B, C… from SesAth4Target).
$letters = array();
foreach ($sessions as $s) {
    if (intval($s->SesOrder) === $sessionOrder || (!$sessionOrder && !$letters)) {
        for ($i = 0; $i < intval($s->SesAth4Target); $i++) $letters[] = chr(65 + $i);
    }
}

$err = '';
$askWait = 0;   // a change that no longer fits: position it would take on the waiting list
$askPrice = null;   // a change of the price of a paid registration: what it does (bk_modify_quote)
$geo = bk_comp_archer_blocked($cfg, $lue->LueCountry);

// Events offered to the category (lib/events.php): boxes kept from the form, or — a new shoot
// with a weapon already registered — the choices that shoot carries.
$evOffer = ($division !== '' && $class !== '') ? bk_ev_offer($tourId, $division, $class, $lue->LueCountry, $cfg) : null;
if ($isPost) {
    $evOpts = bk_ev_opts_post($_POST);
} else {
    $evOpts = 0;
    $sameBow = bk_shoots_in_order($tourId, $subjectLicence, $division);
    if ($sameBow) $evOpts = bk_ev_opts_from_entry($sameBow[0]);
}
if ($evOffer) $evOpts = bk_ev_opts_clean($evOffer, $evOpts);

// Minimum of the category not reached, and the organiser sends those archers to the waiting
// list (lib/minima.php, "wait" mode): every departure joins the list, places left or not.
$mnCheck = null;
$mnQueue = false;
$mnRules = null;   // read once for the list of the categories
if ($class !== '' && $division !== '' && trim((string) ($cfg->BcRankRules ?? '')) !== '') {
    require_once dirname(__DIR__) . '/lib/minima.php';
    $mnRules = bk_mn_rules($cfg);
    $mnCheck = bk_mn_check($tourId, $cfg, $subjectLicence, $division, $class);
    $mnQueue = !$editRow && $mnCheck !== null && !$mnCheck['ok'] && bk_mn_queue($tourId, $cfg, $subjectLicence, $division, $class);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['go'] ?? '') === '1') {
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif ($class === '' || $division === '') {
        $err = bk_t('ChooseWeaponCat');
    } elseif ((string) ($_POST['class'] ?? '') !== $class) {
        // The category posted is not in the allowed list: it is not replaced silently, the
        // archer is told (forged POST or stale form).
        $err = bk_t('CatNotForAge');
    } elseif ((string) ($_POST['division'] ?? '') !== $division) {
        // The bow as well: closed by the organiser while the form was open.
        $err = bk_t('RgBadBow');
    } elseif ($clubErr !== '') {
        // The clubmate asked for cannot be registered (any more): never the author in their place.
        $err = $clubErr;
        $clubErr = '';
    } elseif ($groupMode && !$canGroup && !$editRow) {
        // Guard on the write side: a forged POST must not get round the age rule.
        $err = bk_t('OnlyAdultGroup');
    } elseif ($editRow) {
        // Change of an existing registration: every rule again, in lib/modify.php.
        $modNew = array(
            'division' => $division, 'class' => $class, 'session' => $sessionOrder,
            'face' => intval($_POST['face'] ?? 0), 'wheelchair' => !empty($_POST['wheelchair']),
            'events' => $evOpts, 'letter' => (string) ($_POST['letter'] ?? ''),
            'with' => $wantWith, 'request' => $request,
        );
        $modAcc = bk_account_key(bk_clean_licence($editRow->EnCode), $editId);
        if (!empty($_POST['wait_ok'])) {
            // Confirmed: the registration is given up for the waiting list.
            $res = bk_reg_modify_to_wait($editId, $archer, array('face' => $curFace) + $modNew,
                array('role' => $byRole, 'who' => $archer->BaLicence, 'archer' => $archer->BaId), $payDecl);
            if (!empty($res['ok'])) {
                bk_log('REG_MODIFY_WAIT', $subjectLicence);
                $_SESSION['BK_GiveBack'] = bk_give_back_text($tourId, bk_give_back($tourId, $modAcc, $archer->BaLicence));
                bk_redirect('registrations.php?wait=1&t=' . $tourId);
            }
            $err = $res['msg'] ?? bk_t('RegFailed');
        } else {
            // Something was paid and the price changes: told first, nothing is written before they
            // confirm. A change the rules refuse goes on to the refusal.
            $face = intval($_POST['face'] ?? 0);
            $modAs = array('enid' => $editId, 'division' => $division, 'class' => $class, 'session' => $sessionOrder,
                'moved' => $division !== (string) $editRow->EnDivision || $class !== (string) $editRow->EnClass
                    || $sessionOrder !== intval($editRow->QuSession) || ($face && $face !== intval($editRow->EnTargetFace))
                    || !empty($_POST['wheelchair']) !== (intval($editRow->EnWChair) > 0));
            $askPrice = bk_modify_quote($tourId, $modAcc, $modAs);
            if ($askPrice && ((string) ($_POST['price_ok'] ?? '') === number_format($askPrice['new'], 2, '.', '')
                || bk_reg_blocked($tourId, $cfg, $subjectLicence, $lue->LueCountry, $division, $class, $sessionOrder, $lue, true, $editId) !== '')) {
                $askPrice = null;
            }
        }
        if (empty($_POST['wait_ok']) && !$askPrice) {
            $res = bk_reg_modify($editId, $archer, $modNew);
            if (!empty($res['ok'])) {
                bk_log('REG_MODIFY', $subjectLicence);
                bk_reg_modify_after($tourId, $res);
                // Cheaper than what was already paid: the difference goes back.
                $_SESSION['BK_GiveBack'] = bk_give_back_text($tourId, bk_give_back($tourId, $modAcc, $archer->BaLicence));
                bk_redirect('registrations.php?mod=1&t=' . $tourId
                    . ($groupMode ? '&s=' . rawurlencode($subjectLicence) : ''));
            }
            // No place for this change: nothing is written, the archer is asked first.
            if (!empty($res['full']) && $waitOn && bk_reg_modify_wait_blocked($editRow, $modNew) === '') {
                $askWait = bk_reg_modify_wait_position($tourId, array('face' => $curFace) + $modNew);
            } else {
                $err = $res['msg'] ?? bk_t('RegFailed');
            }
        }
    } elseif (!empty($faceNever[$sessionOrder])) {
        $err = bk_t('RgFaceNever');
    } elseif ($waitOn && (!empty($sessionFull[$sessionOrder]) || $mnQueue)) {
        // Full departure, or minimum not reached in "wait" mode: the SERVER decides to queue,
        // from the state seen after the list was served above — never the label of the button,
        // which is only a display.
        // Wheelchair / bow stand kept on the account: the waiting list registers with it later.
        bk_wheelchair_set($subjectLicence, !empty($_POST['wheelchair']));
        $res = bk_waitlist_join($tourId, $cfg, $lue, $division, $class, $curFace, $sessionOrder,
            array('role' => $byRole, 'who' => $archer->BaLicence, 'archer' => $archer->BaId),
            array('letter' => $_POST['letter'] ?? '', 'with' => $wantWith, 'request' => $request,
                  'pay' => $_POST['pay_choice'] ?? '', 'events' => $evOpts));
        if (!empty($res['ok'])) {
            bk_log('WAIT_JOIN', $subjectLicence);
            bk_waitlist_process($tourId);   // a place may have freed meanwhile: then registered at once
            bk_redirect('registrations.php?wait=1&t=' . $tourId);
        }
        $err = $res['msg'];
    } else {
        $err = bk_reg_blocked($tourId, $cfg, $subjectLicence, $lue->LueCountry,
            $division, $class, $sessionOrder, $lue);
        if ($err === '') {
            bk_wheelchair_set($subjectLicence, !empty($_POST['wheelchair']));
            $res = bk_register($tourId, $lue, $division, $class, $sessionOrder, $request, array(
                'role'   => $byRole,
                'who'    => $archer->BaLicence,   // author of the registration
                'archer' => $archer->BaId,
            ), array(
                'face'   => intval($_POST['face'] ?? 0),
                'letter' => (string) ($_POST['letter'] ?? ''),
                'with'   => $wantWith,
                'wheelchair' => !empty($_POST['wheelchair']),
                'events' => $evOpts,
            ));
            if (!empty($res['ok'])) {
                bk_log('REG_NEW', $subjectLicence);
                // Means of payment wished, given to the SUBJECT (amount due of their account)
                // — informs the organiser, also for a group registration.
                if (!empty($_POST['pay_choice'])) {
                    $pc = explode('|', (string) $_POST['pay_choice'], 2);
                    if (count($pc) === 2) bk_payment_declare($tourId, $subjectLicence, $pc[0], $pc[1]);
                }
                // Placement only when the registration is validated (automatic). With manual
                // validation, the placement waits for the organiser.
                if (!empty($res['validated'])) {
                    bk_replan_session($tourId, $sessionOrder, $cfg);
                }
                bk_redirect('registrations.php?ok=1&t=' . $tourId
                    . ($groupMode ? '&s=' . rawurlencode($subjectLicence) : ''));
            }
            $err = $res['msg'] ?? bk_t('RegFailed');
        }
    }
}

$mateName = trim($lue->LueFamilyName . ' ' . $lue->LueName);
$sel = function ($on) { return $on ? ' selected' : ''; };

bk_head(bk_t($editRow ? 'RegModTitle' : 'RegTitle'));
echo '<div' . bk_ct_attrs($tourId, 'bk-block', true, 'margin-bottom:16px') . '><h2>' . bk_e($tour->ToName) . '</h2><p class="bk-meta">'
    . '<span>' . bk_e(bk_date_range($tour->ToWhenFrom, $tour->ToWhenTo)) . '</span>'
    . ($tour->ToWhere ? '<span>' . bk_e($tour->ToWhere) . '</span>' : '') . '</p></div>';

if ($geo !== '') {
    echo bk_msg('err', $geo);
    bk_foot();
    exit;
}
echo ($err ? bk_msg('err', $err) : '') . ($clubErr ? bk_msg('err', $clubErr) : '');
if ($askPrice) {
    // Nothing written yet either: same way.
    echo '<div class="bk-block bk-modwait" style="margin-bottom:16px;border-left:4px solid var(--bk-err-bd, #c0392b)"><h2>' . bk_e(bk_t('ModPriceTitle')) . '</h2>'
        . bk_cancel_quote_html($tourId, $askPrice)
        . '<p style="display:flex;flex-wrap:wrap;gap:10px">'
        . '<button type="submit" form="bkreg" name="price_ok" value="' . number_format($askPrice['new'], 2, '.', '') . '" class="bk-btn bk-btn-primary">'
        . bk_e(bk_t('ModPriceGo')) . '</button>'
        . '<a class="bk-btn" href="' . bk_e(bk_public_url('registrations.php?t=' . $tourId)) . '">' . bk_e(bk_t('RegModWaitKeep')) . '</a></p></div>';
}
if ($askWait) {
    // Nothing written yet: the button sends the form below again (form attribute) with the confirmation.
    echo '<div class="bk-block bk-modwait" style="margin-bottom:16px;border-left:4px solid var(--bk-err-bd, #c0392b)"><h2>' . bk_e(bk_t('RegModWaitTitle')) . '</h2>'
        . '<p>' . bk_t($groupMode ? 'RegModWaitMate' : 'RegModWaitSelf', array('dep' => intval($sessionOrder), 'pos' => intval($askWait))) . '</p>'
        . (($waitQuote = bk_cancel_quote($tourId, $modAcc, $editId))['paid'] > 0.005 ? bk_cancel_quote_html($tourId, $waitQuote) : '')
        . '<p style="display:flex;flex-wrap:wrap;gap:10px">'
        . '<button type="submit" form="bkreg" name="wait_ok" value="1" class="bk-btn bk-btn-primary">' . bk_e(bk_t('RegModWaitGo')) . '</button>'
        . '<a class="bk-btn" href="' . bk_e(bk_public_url('registrations.php?t=' . $tourId)) . '">' . bk_e(bk_t('RegModWaitKeep')) . '</a></p></div>';
}

// Who is registered.
echo '<div class="bk-block"><h2>' . bk_e(bk_t($groupMode ? 'RegClubMate' : 'YourInfo')) . '</h2><dl class="bk-dl">'
    . '<dt>' . bk_e(bk_t('Licence')) . '</dt><dd>' . bk_e($lue->LueCode) . '</dd>'
    . '<dt>' . bk_e(bk_t('FullName')) . '</dt><dd>' . bk_e($lue->LueFamilyName) . ' ' . bk_e($lue->LueName) . '</dd>'
    . '<dt>' . bk_e(bk_t('BornOn')) . '</dt><dd>' . bk_e(bk_date_fr($lue->LueCtrlCode)) . '</dd>'
    . '<dt>' . bk_e(bk_t('Club')) . '</dt><dd>' . bk_e($lue->LueCoDescr) . '</dd></dl>'
    // Two places on the target: sent with the registration form below (form attribute), kept
    // on the account so it is ticked already next time.
    . (!$singleDone && $geo === ''
        ? '<label class="bk-chk" style="display:flex;gap:8px;align-items:center;margin:10px 0 0;font-weight:600"><input type="checkbox" name="wheelchair" value="1" form="bkreg"'
          . ($wheel ? ' checked' : '')
          . '> ' . bk_e(bk_t('RegWheelchair')) . '</label><p class="bk-hint">' . bk_e(bk_t('RegWheelchairHint')) . '</p>'
        : '');
if ($editRow) {
    echo '<p class="bk-hint">' . bk_e(bk_t('RegModHint')) . '</p>';
} elseif ($groupMode) {
    echo '<p class="bk-hint">' . bk_e(bk_t($otherClub ? 'GroupHintDlg' : 'GroupHint', $archer->BaLicence)) . '</p>'
        . '<p><a class="bk-btn" href="' . bk_e(bk_public_url('register-comp.php?t=' . $tourId)) . '">' . bk_e(bk_t('BackOwnReg')) . '</a></p>';
} else {
    echo '<p class="bk-hint">' . bk_e(bk_t('InfoFromFile')) . '</p>';
}
if ($canGroup && !$editRow) {
    echo '<details class="bk-group-switch"' . ((($clubErr || $singleDone) && !$groupMode) ? ' open' : '') . '><summary>'
        . bk_e(bk_t($groupMode ? 'RegisterOtherMate' : 'RegisterMate')) . '</summary><div class="bk-group-body">';
    if ($mates) {
        echo '<label for="matesel">' . bk_e(bk_t('MateAlready')) . '</label>'
            . '<select id="matesel" data-base="' . bk_e(bk_public_url('register-comp.php?t=' . $tourId . '&subject=')) . '"'
            . ' onchange="if(this.value){location.href=this.getAttribute(\'data-base\')+encodeURIComponent(this.value);}">'
            . '<option value="">' . bk_e(bk_t('Choose')) . '</option>';
        foreach ($mates as $lic => $name) {
            echo '<option value="' . bk_e($lic) . '"' . $sel($groupMode && $lic === $subjectLicence) . '>'
                . bk_e($name) . ' (' . bk_e($lic) . ')</option>';
        }
        echo '</select><p class="bk-hint" style="margin-bottom:8px">' . bk_e(bk_t('OrNewLicence')) . '</p>';
    } else {
        echo '<p class="bk-hint">' . bk_t('MateHint') . '</p>';
    }
    echo '<form method="get" action="' . bk_e(bk_public_url('register-comp.php')) . '" class="bk-group-form">'
        . '<input type="hidden" name="t" value="' . intval($tourId) . '">'
        . '<label for="subjlic">' . bk_e(bk_t('LicenceNumber')) . '</label>'
        . '<input type="text" id="subjlic" name="subject" placeholder="' . bk_e(bk_t('ExampleX', $archer->BaLicence)) . '" autocomplete="off" required>'
        . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('Continue')) . '</button></form></div></details>';
}
echo '</div>';

if ($singleDone) {
    // Only a clubmate can still be registered, through the box above.
    echo '<div class="bk-block" style="margin-top:14px"><h2>' . bk_e($groupMode ? $mateName : bk_t('YourReg')) . '</h2>'
        . '<p class="bk-blocked">' . bk_e(bk_t($groupMode ? 'SingleDoneMate' : 'SingleDoneSelf')) . '</p>'
        . '<p><a class="bk-btn" href="' . bk_e(bk_public_url('registrations.php?t=' . $tourId)) . '">' . bk_e(bk_t('NavMyRegs')) . '</a></p></div>';
    bk_foot();
    exit;
}

if (intval($lue->LueStatus) === 9) {
    // Licence without practice: no registration for this subject.
    echo '<div class="bk-block" style="margin-top:14px"><h2>' . bk_e($groupMode ? $mateName : bk_t('YourReg')) . '</h2>'
        . '<p class="bk-blocked">' . bk_t(($groupMode ? 'NoPracticeMate' : 'NoPracticeSelf')
            . (($lue->LueIocCode ?? 'FRA') !== 'FRA' ? 'Other' : '')) . '</p></div>';
    bk_foot();
    exit;
}

echo '<form method="post" class="bk-block" style="margin-top:14px" id="bkreg">' . bk_csrf_field()
    . '<input type="hidden" name="t" value="' . intval($tourId) . '"><input type="hidden" name="go" value="1">'
    . ($groupMode && !$editRow ? '<input type="hidden" name="subject" value="' . bk_e($subjectLicence) . '">' : '')
    . ($editRow ? '<input type="hidden" name="edit" value="' . $editId . '">' : '')
    . '<h2>' . bk_e($groupMode ? bk_t($editRow ? 'RegModOf' : 'TheirReg', $mateName) : bk_t('YourReg')) . '</h2>';

// Bow type and category: a change reloads the form (the categories depend on the bow type).
echo '<label for="division">' . bk_e(bk_t('Weapon')) . '</label>'
    . '<select id="division" name="division" onchange="this.form.go.value=\'0\';this.form.submit()">';
foreach ($divisions as $k => $lab) echo '<option value="' . bk_e($k) . '"' . $sel($division === (string) $k) . '>' . bk_e($lab) . '</option>';
echo '</select><label for="class">' . bk_e(bk_t('Category')) . '</label>';
if (!$classes) {
    // Closed by the organiser, or none for this age: not the same answer.
    $closed = $division !== '' && bk_reg_classes($tourId, $lue->LueCtrlCode, $lue->LueSex, $division, true);
    echo '<p class="bk-blocked">' . bk_e(bk_t($closed ? 'RgCatClosed' : 'NoCatForAge')) . '</p>';
} else {
    echo '<select id="class" name="class" onchange="this.form.go.value=\'0\';this.form.submit()">';
    foreach ($classes as $k => $lab) {
        // The minimum of each category, beside its name.
        $min = $mnRules['min'][$division . '|' . $k] ?? 0;
        if ($min > 0) $lab .= ' (' . bk_mn_short($mnRules['crit'], $min) . ')';
        echo '<option value="' . bk_e($k) . '"' . $sel($class === (string) $k) . '>' . bk_e($lab) . '</option>';
    }
    echo '</select><p class="bk-hint">' . bk_e(bk_t('CatFromBirth')) . '</p>';
    // Minimum score or rank asked for this category (lib/minima.php): said before the archer sends.
    $mn = $mnCheck;
    if ($mn !== null && $mn['ok']) {
        echo '<p class="bk-note">' . bk_e(bk_t('MnFormOk', array('what' => bk_mn_what($mn['crit'], $mn['thr']), 'res' => bk_mn_result($mn['best'], $mn['crit'])))) . '</p>';
    } elseif ($mn !== null && $mnQueue) {
        echo '<p class="bk-note">' . bk_e(($mn['pending'] ? bk_t('MnQueuePending', bk_mn_what($mn['crit'], $mn['thr'])) : bk_mn_found_text($mn))
            . ' ' . bk_t($groupMode ? 'MnQueueMate' : 'MnQueueSelf') . ' ' . bk_mn_wait_text($cfg)) . '</p>';
    } elseif ($mn !== null) {
        $mnMsg = bk_mn_blocked($tourId, $cfg, $subjectLicence, $division, $class);
        if ($mnMsg !== '') echo '<p class="bk-blocked">' . bk_e($mnMsg) . '</p>';
    }
    if ($catMetres || $faceSizes) {
        echo '<p class="bk-catinfo">'
            . ($catMetres ? '<b>' . bk_e(bk_t('DistanceLbl')) . '</b> ' . bk_e(implode(' / ', array_map(function ($m) { return $m . ' m'; }, $catMetres))) : '')
            . ($faceSizes ? ($catMetres ? ' &nbsp;—&nbsp; ' : '') . '<b>' . bk_e(bk_t('FaceLbl')) . '</b> '
                . bk_e(implode(' / ', array_map(function ($cm) { return $cm . ' cm'; }, $faceSizes))) : '')
            . '</p>';
    }
}

// Face: chosen among those the setup plans for the category. A change reloads the form:
// the gauge "places for your face" per departure depends on it, computed on the server.
if (count($facesDispo) > 1) {
    echo '<label for="face">' . bk_e(bk_t('FaceType')) . '</label>'
        . '<select id="face" name="face" onchange="this.form.go.value=\'0\';this.form.submit()">';
    foreach ($facesDispo as $id => $lab) {
        echo '<option value="' . intval($id) . '"' . $sel(intval($_POST['face'] ?? 0) === intval($id)) . '>' . bk_e($lab) . '</option>';
    }
    echo '</select><p class="bk-hint">' . bk_e(bk_t('FaceTypeHint')) . '</p>';
} elseif ($facesDispo) {
    echo '<label>' . bk_e(bk_t('Face')) . '</label><p class="bk-fixed">' . bk_e(reset($facesDispo))
        . ' <span class="bk-hint">' . bk_e(bk_t('FaceForCat')) . '</span></p>';
}

// Waiting rows of this archer on this competition (one per weapon).
foreach ($myWait as $w) {
    $what = ($w->DivDescription ?: $w->BwDivision) . ', '
        . (intval($w->BwSession) ? bk_t('DepLower', intval($w->BwSession)) : bk_t('AnyDep'));
    echo '<p class="bk-note">' . bk_t($groupMode ? 'WaitOnListMate' : 'WaitOnListYou',
        array('what' => bk_e($what), 'pos' => bk_waitlist_position($w))) . '</p>';
}

// Departures, with what is left of each one.
$free = 0; $waitable = 0; $selWait = false; $selWaitAll = false;
echo '<label for="session">' . bk_e(bk_t('DepartureLbl')) . '</label><select id="session" name="session" required>'
    . '<option value="">' . bk_e(bk_t('Choose')) . '</option>';
foreach ($sessions as $s) {
    $o = intval($s->SesOrder);
    $left = max(0, intval($s->Places) - intval($s->Pris));
    if ($editRow && intval($editRow->QuSession) === $o) $left++;   // its own place
    $taken = isset($mineSessions[$o]);
    // Specific gauge: places for THIS profile. null = no constraint known.
    $pl = array_key_exists($o, $profileLeft) ? $profileLeft[$o] : null;
    $profFull = ($pl !== null && $pl < 1);
    // Departure closed, not open yet or waiting for another one to be full (lib/sessionrules.php), or not
    // open yet to the archer's club (early openings).
    $shut = isset($sesStates[$o]) && !$sesStates[$o]['open']
        && !($editRow && bk_session_open_for_change($tourId, $cfg, $sesStates[$o]));
    $clubShut = !$shut ? bk_comp_archer_blocked($cfg, $lue->LueCountry, $o) : '';
    if ($clubShut !== '') $shut = true;
    $waitAll = $waitAllDep[$o] && !($editRow && intval($editRow->QuSession) === $o);
    // Category closed to online registration on this departure (Restrictions, by departure).
    $catShut = $class !== '' && !bk_cat_allowed($tourId, $division, $class, $o);
    $avail = ($left > 0 && !$taken && !$profFull && !$shut && !$catShut && !$waitAll);
    // Minimum not reached ("wait" mode): a departure with places only takes the waiting list.
    $mnWaitDep = $mnQueue && $avail;
    if ($mnWaitDep) $avail = false;
    // Full departure: selectable when the waiting list is on and this weapon is not already
    // waited for — the form then joins the list (data-wait, script below).
    $never = !empty($faceNever[$o]) && !$taken;
    $wait = !$avail && !$taken && !$shut && !$catShut && !$never && $waitOn && !isset($myWait[$division]);
    if ($avail) $free++;
    if ($wait) $waitable++;
    if ($wait && $sessionOrder === $o) $selWait = true;
    if ($wait && $waitAll && $sessionOrder === $o) $selWaitAll = true;

    $label = bk_t('DepCap', $o) . ($s->SesName ? ' — ' . $s->SesName : '');
    $ss = bk_session_start($s);
    if ($ss !== '') {
        $hm = substr($ss, 11, 5);   // bytes: ASCII time
        $label .= ' (' . (($hm !== '' && $hm !== '00:00')
            ? bk_t('DateAt', array('date' => bk_date_fr($ss), 'time' => date(bk_t('TimeFormat'), strtotime($ss))))
            : bk_date_fr($ss)) . ')';
    }
    if ($taken) {
        $state = bk_t('StAlready');
    } elseif ($clubShut !== '') {
        $state = $clubShut;
    } elseif ($shut) {
        $state = bk_session_state_text($sesStates[$o]);
    } elseif ($catShut) {
        $state = bk_t('StCatClosed');
    } elseif ($never) {
        $state = bk_t('StFaceNever');
    } elseif ($waitAll) {
        $state = bk_t('StWaitAll') . ($wait ? '' : ' · ' . bk_t('StWaitAlready'));
    } elseif ($mnWaitDep) {
        $state = bk_t($left > 1 ? 'PlacesMany' : 'PlacesOne', $left) . ' · '
            . bk_t($wait ? 'StWaitMin' : 'StWaitAlready');
    } elseif (!$avail) {
        $state = bk_t($left === 0 ? 'StFull' : 'StFullFace');
        if ($wait) $state .= ' · ' . bk_t('StWait');
        elseif ($waitOn && isset($myWait[$division])) $state .= ' · ' . bk_t('StWaitAlready');
    } else {
        $state = bk_t($left > 1 ? 'PlacesMany' : 'PlacesOne', $left);
        if ($pl !== null) $state .= ' · ' . bk_t('StForFace', intval($pl));
    }
    echo '<option value="' . $o . '"' . ((!$avail && !$wait) ? ' disabled' : '') . ($wait ? ' data-wait="1"' : '')
        . ($wait && $waitAll ? ' data-waitall="1"' : '')
        . $sel($sessionOrder === $o) . '>' . bk_e($label . ' — ' . $state) . '</option>';
}
echo '</select>';
if (!$free && !$waitable) {
    echo '<p class="bk-blocked">' . bk_e(bk_t('NoDepAvail')) . '</p>';
} else {
    echo '<p class="bk-hint">' . bk_e(bk_t('ForFaceHint') . ' ' . bk_t($waitable ? 'ForFaceWait' : 'ForFaceNoWait')) . '</p>';
}

// Shown when the departure chosen is full (script below; rendered visible already when the
// page comes back with such a departure selected, so it also reads without script).
echo '<div class="bk-note" id="bk-wait-note"' . ($selWait && !$selWaitAll ? '' : ' hidden') . '>'
    . bk_t($editRow ? 'RegModWaitNote' : ($mnQueue ? ($groupMode ? 'MnWaitNoteMate' : 'MnWaitNoteSelf') : ($groupMode ? 'WaitNoteMate' : 'WaitNoteSelf'))) . '</div>'
    . '<div class="bk-note" id="bk-waitall-note"' . ($selWaitAll ? '' : ' hidden') . '>' . bk_e(bk_t('WaitAllNote')) . '</div>';

// Extra shoot: with the same weapon, only the first shoot OF THE COMPETITION counts for its
// ranking (lib/registration.php, bk_events_to_first_shoot) — an earlier departure added
// later takes the ranking over from the one already registered.
if ($mine) {
    $sameWeapon = array();
    foreach ($mine as $d) if ((string) $d->EnDivision === (string) $division) $sameWeapon[] = intval($d->QuSession);
    sort($sameWeapon);
    $n = count($mine);
    echo '<div class="bk-note">' . bk_t(($groupMode ? 'ExtraMate' : 'ExtraSelf') . ($n > 1 ? 'Many' : 'One'), $n) . ' ';
    if ($sameWeapon) {
        $last = array_pop($sameWeapon);
        echo bk_t($groupMode ? 'ExtraSameMate' : 'ExtraSameSelf', array(
            'weapon' => bk_e($divisions[$division] ?? $division),
            'where'  => $sameWeapon ? bk_t('AtDeps', array('list' => implode(', ', $sameWeapon), 'last' => $last)) : bk_t('AtDep', $last),
            'then'   => $sameWeapon ? bk_t('ThenOthersWill') : bk_t('ThenDepWill', $last),
        ));
    } else {
        echo bk_e(bk_t('ExtraOtherWeapon'));
    }
    echo '</div>';
}

// Events of the category: duels (taken part in by default), team events (not by default).
if ($evOffer) echo bk_ev_form_html($evOffer, $evOpts, $groupMode);

// Wishes, offered to every archer.
// An entry of the organiser keeps the organiser's placement: no wish to offer (nothing would keep it).
if (!($editRow && !empty($editRow->BkOrgEntry))) {
    echo '<fieldset class="bk-wishes"><legend>' . bk_e(bk_t('MyWishes')) . ' <span class="bk-opt">' . bk_e(bk_t('Optional')) . '</span></legend>';
    echo '<label for="letter">' . bk_e(bk_t('WishLetter')) . '</label><select id="letter" name="letter">'
        . '<option value="">' . bk_e(bk_t('NoMatter')) . '</option>';
    foreach ($letters as $L) echo '<option value="' . bk_e($L) . '"' . $sel(($_POST['letter'] ?? '') === $L) . '>' . bk_e($L) . '</option>';
    echo '</select>';
    echo '<label for="with">' . bk_e(bk_t('WishWith')) . '</label>';
    if ($clubmates) {
        echo '<select id="with" name="with"><option value="">' . bk_e(bk_t('NoMatter')) . '</option>';
        foreach ($clubmates as $c) {
            $other = intval($c->Mate) ? '' : ' — ' . $c->CoName;
            $cs = intval($c->QuSession);
            // Another departure than the one chosen: shown, greyed, not selectable.
            $away = $sessionOrder && $cs !== $sessionOrder;
            echo '<option value="' . bk_e($c->EnCode) . '" data-ses="' . $cs . '" data-mate="' . (intval($c->Mate) ? 1 : 0) . '" data-n="' . intval($c->Rank) . '"'
                . ($away ? ' disabled' : $sel($wantWith === $c->EnCode && (!$sessionOrder || $cs === $sessionOrder))) . '>'
                . bk_e($c->EnFirstName . ' ' . $c->EnName . $other) . ' (' . bk_e(bk_t('DepLower', $cs)) . ')</option>';
        }
        echo '</select><p class="bk-hint">' . bk_e(bk_t('WishWithHint')) . '</p>';
    } else {
        echo '<p class="bk-fixed bk-hint">' . bk_e(bk_t('WishNoMate')) . '</p><input type="hidden" name="with" value="">';
    }
    echo '<label for="request">' . bk_e(bk_t('WishFree')) . '</label>'
        . '<textarea id="request" name="request" rows="2" maxlength="2000" placeholder="' . bk_e(bk_t('WishFreePh')) . '">'
        . bk_e($request) . '</textarea><p class="bk-hint">' . bk_e(bk_t('WishFreeHint')) . '</p>';
    echo '<p class="bk-hint">' . bk_e(bk_t('WishPlaceHint')) . '</p>';
    echo '</fieldset>';
}

// Tariff, recomputed live by the script below.
if ($showPrice) {
    echo '<div class="bk-price" id="bk-price"><h3>' . bk_e(bk_t('Tariff')) . '</h3>'
        . '<table class="bk-price-t"><tbody id="bk-price-lines">';
    foreach ($calc['lines'] as $i => $ln) {
        echo '<tr><td>' . bk_e($ln['label']) . '</td><td class="bk-price-num">' . bk_e(bk_eur($ln['amount'], $i > 0)) . '</td></tr>';
    }
    echo '</tbody></table><p class="bk-price-tot">' . bk_e(bk_t('TotalLbl')) . ' <b id="bk-price-total">'
        . bk_e(bk_eur($calc['total'])) . '</b></p><p class="bk-hint">' . bk_e(bk_t('PriceEstimate')) . '</p>'
        . (($extraText = aut_pay_extra_text($tourId)) !== '' ? '<p class="bk-hint">' . bk_e($extraText) . '</p>' : '') . '</div>';
}

if ($payChoices && !$editRow) {
    echo '<fieldset class="bk-wishes"><legend>' . bk_e(bk_t('Payment')) . ' <span class="bk-opt">' . bk_e(bk_t('Optional')) . '</span></legend>'
        . '<p class="bk-hint">' . bk_e(bk_t('PayHint')) . '</p>'
        . '<label for="pay_choice">' . bk_e(bk_t('PayChoiceLbl')) . '</label><select id="pay_choice" name="pay_choice">'
        . '<option value="">' . bk_e(bk_t('PayLater')) . '</option>';
    foreach ($payChoices as $pc) echo '<option value="' . bk_e($pc['value']) . '"' . $sel($payDecl === $pc['value']) . '>' . bk_e($pc['label']) . '</option>';
    echo '</select>';
    // A list cannot hold links: the means whose details carry a web address (online payment
    // page, pot…) are repeated below it, clickable.
    $payLinks = array_filter(bk_payinfo_get($cfg), function ($pi) { return bk_linkify($pi['info']) !== bk_e($pi['info']); });
    if ($payLinks) echo '<div class="bk-payinfo">' . bk_paylist_html($payLinks) . '</div>';
    echo '</fieldset>';
}

$chgNotes = array(0 => bk_change_note($tourId, $cfg));
foreach ($sessions as $s) $chgNotes[intval($s->SesOrder)] = bk_change_note($tourId, $cfg, intval($s->SesOrder));
$lblReg  = bk_t($editRow ? 'RegModSave' : ($groupMode ? 'ConfirmMate' : 'ConfirmSelf'));
$lblWait = $editRow ? $lblReg : bk_t($groupMode ? 'WaitJoinMate' : 'WaitJoinSelf');
echo '<button type="submit" class="bk-btn bk-btn-primary" id="bk-submit" data-reg="' . bk_e($lblReg)
    . '" data-wait="' . bk_e($lblWait) . '"' . ((!$classes || (!$free && !$waitable)) ? ' disabled' : '') . '>'
    . bk_e($selWait ? $lblWait : $lblReg) . '</button>'
    // Until when this registration can be changed and cancelled (lib/sessionrules.php): the limits
    // of the departure chosen (script below), those of the first one before a choice.
    . '<p class="bk-hint" id="bk-chg-note" data-notes="' . bk_e(json_encode($chgNotes)) . '">'
    . bk_e($chgNotes[$sessionOrder] ?? $chgNotes[0]) . '</p></form>';
?>
<script>
// Full departure chosen: the button says what will happen (the server decides anyway).
(function () {
  var sel = document.getElementById('session'), btn = document.getElementById('bk-submit'),
      note = document.getElementById('bk-wait-note'), noteAll = document.getElementById('bk-waitall-note'),
      chg = document.getElementById('bk-chg-note'), notes = {};
  if (!sel || !btn) return;
  try { notes = JSON.parse(chg ? chg.getAttribute('data-notes') : '{}') || {}; } catch (e) { notes = {}; }
  function upd() {
    var o = sel.options[sel.selectedIndex], wait = !!(o && o.getAttribute('data-wait')),
        all = !!(o && o.getAttribute('data-waitall'));
    btn.textContent = btn.getAttribute(wait ? 'data-wait' : 'data-reg');
    if (note) note.hidden = !wait || all;
    if (noteAll) noteAll.hidden = !all;
    if (chg) chg.textContent = notes[sel.value] || notes[0] || '';
  }
  sel.addEventListener('change', upd);
  upd();
})();
// "Same target as": archers of the departure chosen first (club, then other clubs), those of
// the other departures after them, greyed and not selectable (same order as bk_with_sort).
(function () {
  var ses = document.getElementById('session'), w = document.getElementById('with');
  if (!ses || !w) return;
  var opts = [];
  for (var i = 1; i < w.options.length; i++) opts.push({ o: w.options[i], n: parseInt(w.options[i].getAttribute('data-n'), 10) || 0 });
  function order() {
    var cur = parseInt(ses.value, 10) || 0;
    opts.forEach(function (x) {
      var s = parseInt(x.o.getAttribute('data-ses'), 10) || 0, here = !cur || s === cur;
      x.k = [(here ? 0 : 2) + (x.o.getAttribute('data-mate') === '1' ? 0 : 1), here ? 0 : s, x.n];
      x.o.disabled = !here;
      if (!here && x.o.selected) w.value = '';
    });
    opts.slice().sort(function (a, b) {
      for (var j = 0; j < 3; j++) if (a.k[j] !== b.k[j]) return a.k[j] - b.k[j];
      return 0;
    }).forEach(function (x) { w.appendChild(x.o); });
  }
  ses.addEventListener('change', order);
  order();
})();
</script>
<?php if ($showPrice): ?>
<script>
var BK_PRICE = <?= json_encode(array(
    'base'      => (float) $cfg->BcFee,
    'cats'      => array_map(function ($c) {
                       return array('label' => $c['label'], 'div' => $c['div'],
                                    'cls' => $c['cls'], 'price' => (float) $c['price']);
                   }, $pricing['categories']),
    'deps'      => (object) $pricing['departures'],
    'prov'      => $provDelta,
    'provLabel' => $provTier === 'dept' ? bk_t('PriceDept') : ($provTier === 'region' ? bk_t('PriceRegion') : ''),
    'rank'      => $rankDelta,
    'rankLabel' => $rankTh > 0 ? bk_t('PriceRank', $nextRank) : '',
    'freeLabel' => $freeReason !== '' ? bk_t($freeReason === 'org' ? 'PriceFreeOrg' : 'PriceFreeClub') : '',
    // Texts of the visitor's language, number separators of the core, currency of the competition.
    't'         => array('base' => bk_t('PriceBase'), 'cat' => bk_t('PriceCat'), 'catNamed' => bk_t('PriceCatNamed'),
                         'dep' => bk_t('DepCap'), 'cur' => bk_currency($tourId)) + bk_number_seps(),
), JSON_UNESCAPED_UNICODE) ?>;
(function () {
  var f = document.getElementById('bkreg'); if (!f) return;
  var T = BK_PRICE.t;
  function esc(s){ return String(s).replace(/[&<>"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  // As the server (bk_eur): number with the separators of the language, a space, the currency.
  function eur(n, signed){
    var s = n < 0 ? '−' : (signed ? '+' : ''), p = Math.abs(n).toFixed(2).split('.');
    return s + p[0].replace(/\B(?=(\d{3})+(?!\d))/g, T.thousands) + T.dec + p[1] + ' ' + T.cur;
  }
  function calc() {
    var div = f['division'] ? f['division'].value : '',
        cls = f['class'] ? f['class'].value : '',
        ses = f['session'] ? f['session'].value : '';
    var base = BK_PRICE.base, label = T.base;
    for (var i = 0; i < BK_PRICE.cats.length; i++) {
      var c = BK_PRICE.cats[i];
      var okD = !c.div.length || c.div.indexOf(div) >= 0;
      var okC = !c.cls.length || c.cls.indexOf(cls) >= 0;
      if (okD && okC) { base = c.price; label = c.label ? T.catNamed.replace('{$a}', c.label) : T.cat; break; }
    }
    var lines = [[label, base, false]], total = base;
    if (ses && BK_PRICE.deps[ses] !== undefined) { lines.push([T.dep.replace('{$a}', ses), BK_PRICE.deps[ses], true]); total += BK_PRICE.deps[ses]; }
    if (BK_PRICE.prov) { lines.push([BK_PRICE.provLabel, BK_PRICE.prov, true]); total += BK_PRICE.prov; }
    if (BK_PRICE.rank) { lines.push([BK_PRICE.rankLabel, BK_PRICE.rank, true]); total += BK_PRICE.rank; }
    total = Math.max(0, total);
    if (BK_PRICE.freeLabel && total > 0) { lines.push([BK_PRICE.freeLabel, -total, true]); total = 0; }
    var html = '';
    for (var j = 0; j < lines.length; j++) html += '<tr><td>' + esc(lines[j][0]) + '</td><td class="bk-price-num">' + eur(lines[j][1], lines[j][2]) + '</td></tr>';
    var body = document.getElementById('bk-price-lines'); if (body) body.innerHTML = html;
    var tot = document.getElementById('bk-price-total'); if (tot) tot.textContent = eur(total, false);
  }
  ['class', 'session'].forEach(function (n) { if (f[n]) f[n].addEventListener('change', calc); });
  calc();
})();
</script>
<?php endif; ?>
<?php bk_foot(); ?>
