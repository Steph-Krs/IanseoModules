<?php
/**
 * SYNCHRO_FFTA — deposit of the results file on the FFTA extranet (the « deposit » page).
 *
 * The matching extranet event is found on its own; the TXT made by ianseo's FFTA export is
 * deposited after confirmation, on the able-bodied and / or the para event.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/ExtranetClient.php');
require_once(__DIR__ . '/lib/lang.php');

CheckTourSession(true);
checkFullACL(AclCompetition, 'cExport', AclReadOnly);

$q    = safe_r_sql('SELECT ToName, ToCommitee, ToComDescr, ToWhere, ToVenue, ToWhenFrom, ToWhenTo
    FROM Tournament WHERE ToId=' . intval($_SESSION['TourId']));
$TOUR = safe_fetch($q);
// Town of the competition: ToVenue (used by the FFTA export) or else ToWhere, for a competition
// typed in by hand.
$TOUR->City = ($TOUR->ToVenue !== '') ? $TOUR->ToVenue : $TOUR->ToWhere;

$AJAX = $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/ajax.php';
$BASE = ExtranetClient::BASE_PROD;   // deposit checked: production extranet

// AUTH (accounts module) active: its bar (#aut-bar) handles the role changes; ours (#itxt-bar)
// must neither show nor offer a role selector. The extranet role then follows the AUTH view on its
// own (see ajax.php).
$AUTH_ON = !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']);

$JS_TEXTS = sfa_js_texts([
    'DpEventTitle', 'DpSignInFirst', 'DpRetryIn', 'DpTryAgainIn', 'DpBlocked', 'DpOffline', 'DpNeedsNet',
    'DpRetry', 'DpNeedBoth', 'DpConnecting', 'DpError', 'DpClosed', 'DpSearching', 'DpSearchShort',
    'DpCount', 'DpNoMatch', 'DpFDisc', 'DpFOrg', 'DpNoFilter', 'DpFiltered', 'DpAnd', 'DpHidden',
    'DpNothing', 'DpColState', 'DpColDates', 'DpColName', 'DpColPlace', 'DpColOrg', 'DpColCarac',
    'DpParaGrouped', 'DpPara', 'DpCurrent', 'DpDepositTitle', 'DpNobody', 'DpToDeposit', 'DpAbleLine',
    'DpParaLine', 'DpAbleEvent', 'DpAbleMissing', 'DpParaEvent', 'DpParaMissing', 'DpAbleWarn',
    'DpParaWarnHead', 'DpParaWarn', 'DpEmail', 'DpDeposit', 'DpTxtFrom', 'DpEmailNeeded', 'DpConfirm',
    'DpWorking', 'DpFailed', 'DpRejected', 'DpDone', 'DpReport', 'DpRejectedHead', 'DpRejectedText',
    'DpDepositFailed', 'DpAnyKo', 'DpNoReport', 'DpConcordance', 'DpAgrement', 'DpDate', 'DpPlace',
    'DpSideAble', 'DpSidePara',
]);

$PAGE_TITLE = sfa_text('DpPageTitle');
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
    /* ffta.fr palette: see CHARTE_GRAPHIQUE.md at the root of the project */
    #itxt { --bleu:#0254a8; --bleu-fonce:#01367c; --bleu-nuit:#082c7c; --bleu-clair:#f0f4ff;
            --corail:#ff5043; --vert:#2ad56e; --gris:#4c4e50; --gris-clair:#7d8183;
            --bord:#d2d4d6; --fond:#f7f7f7; width:100%; }

    #itxt .card { border:1px solid var(--bord); border-radius:6px; background:#fff;
                  box-shadow:0 1px 3px rgba(0,0,0,.08); margin-bottom:16px; }
    #itxt .card > h3 { margin:0; padding:10px 14px; font-size:14px; color:#fff;
                       background:var(--bleu); border-radius:5px 5px 0 0; }
    #itxt .card > div { padding:14px; }

    #itxt .banner { background:var(--bleu-clair); border-left:4px solid var(--bleu); color:var(--gris);
                    border-radius:0 6px 6px 0; padding:10px 14px; margin-bottom:16px; font-size:13px; }
    #itxt .banner b { color:var(--bleu-fonce); }

    #itxt .cols { display:flex; gap:16px; flex-wrap:wrap; }
    #itxt .cols > * { flex:1 1 380px; min-width:0; }

    #itxt label { font-weight:600; color:var(--gris); }
    #itxt input[type=text], #itxt input[type=password], #itxt input[type=email], #itxt input[type=date] {
        padding:7px 9px; border:1px solid var(--bord); border-radius:6px; font-size:13px; }
    #itxt input:focus { outline:none; border-color:var(--bleu); box-shadow:0 0 0 2px rgba(2,84,168,.15); }
    #itxt .full { width:100%; box-sizing:border-box; }

    #itxt button { border-radius:6px; border:1px solid var(--bord); background:var(--fond);
                   padding:8px 16px; font-size:13px; cursor:pointer; }
    #itxt button.primary { background:var(--bleu); border-color:var(--bleu); color:#fff; font-weight:600; }
    #itxt button.primary:hover { background:var(--bleu-fonce); }
    #itxt button:disabled { opacity:.5; cursor:not-allowed; }

    #itxt table.list { border-collapse:collapse; width:100%; font-size:12px; }
    #itxt table.list th { background:var(--bleu); color:#fff; padding:6px 8px; text-align:left; font-weight:600; }
    #itxt table.list td { border-bottom:1px solid #e9e9e9; padding:6px 8px; vertical-align:top; }
    #itxt table.list tbody tr { cursor:pointer; }
    #itxt table.list tbody tr:hover td { background:var(--bleu-clair); }
    #itxt table.list tr.best td { background:#e8f7ee; box-shadow:inset 3px 0 0 var(--vert); }
    #itxt table.list tr.sel  td { background:var(--bleu-clair); box-shadow:inset 3px 0 0 var(--bleu); }

    /* Pills: the extranet's own colours, kept on purpose */
    #itxt .pill { border:2px solid #aaa; background:#ddd; color:#333; border-radius:5px;
                  padding:1px 6px; font-size:11px; font-weight:bold; }
    #itxt .pill.ok { background:#d2f4cd; border-color:#75ae77; color:#04ac0b; }
    #itxt .pill.ko { background:#ffd6db; border-color:#bb7575; color:#a80000; }

    #itxt dl.kv { margin:0; font-size:13px; }
    #itxt dl.kv dt { float:left; clear:left; width:180px; text-align:right; margin-right:10px;
                     font-weight:600; color:var(--gris); }
    #itxt dl.kv dd { margin:0 0 5px 190px; }

    #itxt .chk { font-size:13px; margin:2px 0; }
    #itxt .chk .ok  { color:#1a9e52; font-weight:bold; }
    #itxt .chk .bad { color:var(--corail); font-weight:bold; }

    #itxt .warn  { background:#fff6d5; border:1px solid #e0a800; border-radius:4px; padding:.6em .9em; font-size:13px; }
    #itxt #itxt-wait { position:sticky; top:4px; z-index:5; margin-bottom:16px; }
    #itxt .err   { color:var(--corail); font-weight:600; font-size:13px; }
    #itxt .muted { color:var(--gris-clair); font-size:12px; }
    #itxt details > summary { cursor:pointer; color:var(--bleu); font-size:13px; font-weight:600; }
    #itxt details[open] { margin-top:10px; }
    #itxt .login { max-width:420px; }

    /* Session bar: convention shared with AUTH (#aut-bar), our own id */
    #itxt-bar { position:fixed; top:4px; right:8px; z-index:99989; background:var(--bleu-fonce, #01367c);
                color:#fff; font:11px Verdana,Arial,sans-serif; border-radius:14px; padding:4px 12px;
                opacity:.94; box-shadow:0 1px 4px rgba(0,0,0,.3); display:none; }
    #itxt-bar select { font:11px Verdana,Arial,sans-serif; margin-left:6px; max-width:260px;
                       border-radius:8px; border:0; padding:1px 4px; background:#eef4fb; color:#01367c; }
    #itxt-bar a { color:#a7d6ff; text-decoration:none; margin-left:10px; cursor:pointer; }
    #itxt-bar a:hover { color:#fff; text-decoration:underline; }

    /* Loading mark: three bouncing dots (a fade when motion is reduced) */
    #itxt .sfa-dots { display:inline-flex; gap:6px; vertical-align:middle; margin-left:4px; }
    #itxt .sfa-dots i { width:8px; height:8px; border-radius:50%; background:var(--bleu); opacity:.4;
        animation:sfaBounce 1s ease-in-out infinite; }
    #itxt .sfa-dots i:nth-child(2){ animation-delay:.16s; }
    #itxt .sfa-dots i:nth-child(3){ animation-delay:.32s; }
    @keyframes sfaBounce { 0%,80%,100%{ transform:translateY(0); opacity:.4; } 40%{ transform:translateY(-7px); opacity:1; } }
    @keyframes sfaFade   { 0%,100%{ opacity:.3; } 50%{ opacity:1; } }
    @media (prefers-reduced-motion: reduce) {
        #itxt .sfa-dots i { animation-name:sfaFade; }
    }
</style>

<?php
$fromDay = date('Y-m-d', strtotime($TOUR->ToWhenFrom . ' -1 day'));
$toDay   = date('Y-m-d', strtotime($TOUR->ToWhenTo . ' +1 day'));
$dates   = sfa_t('DpDatesRange', [
    'from' => date('d/m/Y', strtotime($TOUR->ToWhenFrom)),
    'to'   => date('d/m/Y', strtotime($TOUR->ToWhenTo)),
]);

echo '<div id="itxt-bar">🔗 Extranet FFTA
    <select id="bar-role" style="display:none"></select>
    <a id="bar-logout">' . sfa_t('DpLogout') . '</a>
</div>

<div id="itxt">

  <div class="banner"><b>Extranet FFTA</b> (' . sfa_e($BASE) . '). ' . sfa_t('DpBanner') . '</div>

  <div class="warn" id="itxt-wait" style="display:none"></div>

  <!-- Shown while the extranet session is being checked: the user is not led to believe a new
       sign-in is needed when a valid cookie exists. -->
  <div class="card login" id="checking">
    <h3>Extranet FFTA</h3>
    <div><p class="muted" style="margin:0">' . sfa_t('DpChecking') . '
      <span class="sfa-dots"><i></i><i></i><i></i></span></p></div>
  </div>

  <div class="card login" id="auth" style="display:none">
    <h3>' . sfa_t('DpLoginTitle') . '</h3>
    <div>
      <p class="muted" style="margin-top:0">' . sfa_t('DpLoginHelp') . '</p>
      <p><label for="u">' . sfa_t('DpUser') . '</label><br><input type="text" id="u" class="full" autocomplete="off"></p>
      <p><label for="p">' . sfa_t('DpPass') . '</label><br><input type="password" id="p" class="full" autocomplete="new-password"></p>
      <p><label for="o">' . sfa_t('DpOtp') . ' <small class="muted">— ' . sfa_t('DpOtpHint') . '</small></label><br>
        <input type="text" id="o" class="full" autocomplete="off" maxlength="8" inputmode="numeric" placeholder="' . sfa_t('DpOtpPh') . '"></p>
      <p><button type="button" class="primary" id="btn-login">' . sfa_t('DpSignIn') . '</button>
         <span id="m1" class="muted"></span></p>
    </div>
  </div>

  <div class="cols">
    <div class="card">
      <h3>' . sfa_t('DpTourTitle') . '</h3>
      <div>
        <dl class="kv">
          <dt>' . sfa_t('DpName') . '</dt><dd>' . sfa_e($TOUR->ToName) . '</dd>
          <dt>' . sfa_t('DpTown') . '</dt><dd>' . sfa_e($TOUR->City) . '</dd>
          <dt>' . sfa_t('DpOrganiser') . '</dt><dd>' . sfa_e($TOUR->ToCommitee . ' — ' . $TOUR->ToComDescr) . '</dd>
          <dt>' . sfa_t('DpDates') . '</dt><dd>' . $dates . '</dd>
        </dl>
        <div style="clear:both"></div>
      </div>
    </div>

    <div id="event-box">
      <div class="card"><h3>' . sfa_t('DpEventTitle') . '</h3>
        <div><p class="muted">' . sfa_t('DpSignInFirst') . '</p></div>
      </div>
    </div>
  </div>

  <div id="deposit"></div>

  <details id="manual" style="display:none">
    <summary>' . sfa_t('DpManual') . '</summary>
    <div class="card" style="margin-top:10px">
      <h3>' . sfa_t('DpEventsTitle') . '</h3>
      <div>
        <p>
          <label for="from">' . sfa_t('DpFrom') . '</label>
          <input type="date" id="from" value="' . $fromDay . '">
          <label for="to">' . sfa_t('DpTo') . '</label>
          <input type="date" id="to" value="' . $toDay . '">
          <button type="button" id="btn-list">' . sfa_t('DpSearch') . '</button>
          <span id="m3" class="muted"></span>
        </p>
        <p class="muted">
          <label style="font-weight:400"><input type="checkbox" id="f-disc" checked> ' . sfa_t('DpFilterDisc') . '</label>
          &nbsp;
          <label style="font-weight:400"><input type="checkbox" id="f-org" checked> ' . sfa_t('DpFilterOrg', $TOUR->ToCommitee) . '</label>
        </p>
        <div id="list"></div>
      </div>
    </div>
  </details>
</div>
';
?>

<script>
(function () {
    'use strict';
    var AJAX = '<?= addslashes($AJAX) ?>';
    var AUTH_ON = <?= $AUTH_ON ? 'true' : 'false' ?>;   // AUTH present: #itxt-bar hidden, role followed
    var SFA_T = <?= $JS_TEXTS ?>;
    var $ = function (id) { return document.getElementById(id); };

    /** A text of the page; a is put in place of {$a}. */
    function T(k, a) {
        var s = SFA_T[k] || k;
        return a === undefined ? s : s.split('{$a}').join(String(a));
    }

    function send(action, data) {
        var body = new URLSearchParams(Object.assign({itxt_action: action}, data || {}));
        return fetch(AJAX, {
            method: 'POST', credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: body.toString()
        }).then(function (r) { return r.json(); });
    }

    /**
     * The FFTA site (or this server's pacing) may ask to wait: the delay is shown to the user and
     * the same request leaves again on its own. noRetry: actions never repeated blindly (login,
     * deposit).
     */
    function post(action, data, noRetry) {
        return send(action, data).then(function (r) {
            if (r && r.wait > 0 && !noRetry) {
                return waitFor(r.wait, r.msg).then(function () { return post(action, data); });
            }
            return r;
        });
    }

    function waitFor(sec, text) {
        return new Promise(function (resolve) {
            var box = $('itxt-wait'), left = Math.max(1, parseInt(sec, 10) || 1);
            box.style.display = '';
            (function tick() {
                if (left <= 0) { box.style.display = 'none'; resolve(); return; }
                box.innerHTML = '⏳ ' + esc(text || '') + ' <b>' + esc(T('DpRetryIn', left)) + '</b>';
                left--;
                setTimeout(tick, 1000);
            })();
        });
    }

    /** Message of an answer that asks to wait, for the actions not retried on their own. */
    function waitText(r) {
        return r.msg + ' ' + T('DpTryAgainIn', r.wait);
    }

    function msg(id, text, isErr) {
        var e = $(id);
        e.className = isErr ? 'err' : 'muted';
        e.textContent = text || '';
    }

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : s;
        return d.innerHTML;
    }

    // Loading mark: text and three bouncing dots.
    function dots(t) { return (t ? esc(t) + ' ' : '') + '<span class="sfa-dots"><i></i><i></i><i></i></span>'; }
    function loadCard(t) { return '<p class="muted">' + dots(t) + '</p>'; }
    function msgLoad(id, t) { var x = $(id); x.className = 'muted'; x.innerHTML = dots(t); }
    function eventCard(inner) { return '<div class="card"><h3>' + esc(T('DpEventTitle')) + '</h3><div>' + inner + '</div></div>'; }

    /** Floating bars stack up: ours goes under those already there. */
    function placeBar() {
        var bar = $('itxt-bar'), top = 4;
        document.querySelectorAll('[id$="-bar"]').forEach(function (o) {
            if (o !== bar && o.offsetParent !== null &&
                getComputedStyle(o).position === 'fixed') {
                top = Math.max(top, o.getBoundingClientRect().bottom + 4);
            }
        });
        bar.style.top = top + 'px';
    }

    // Sign-in

    /**
     * Puts the page in the signed-in state: sign-in block hidden. With AUTH, ITS bar (#aut-bar)
     * already carries the role change: ours stays hidden and the extranet role was aligned by the
     * server (see ajax.php), with nothing to choose here.
     */
    function connected(roles, shared) {
        $('auth').style.display = 'none';

        if (!AUTH_ON) {
            $('itxt-bar').style.display = 'block';  // explicit 'block': the CSS rule says display:none
            placeBar();

            // Session opened by the ianseo sign-in (AUTH module): it is not ours, closing it here
            // would make no sense.
            $('bar-logout').style.display = shared ? 'none' : '';

            roles = roles || [];
            if (roles.length > 1) {
                var sel = $('bar-role');
                sel.innerHTML = '';
                roles.forEach(function (role) {
                    var o = document.createElement('option');
                    o.value = role.value;
                    o.textContent = role.label;
                    o.selected = role.selected;
                    sel.appendChild(o);
                });
                sel.style.display = 'inline-block';
            }
        }
        search();
    }

    /** Check over: the waiting card is hidden and the right thing shown. */
    function doneChecking(showLogin) {
        $('checking').style.display = 'none';
        $('auth').style.display = showLogin ? '' : 'none';
    }

    // Extranet session already open (password typed earlier in this ianseo session)?
    post('status').then(function (r) {
        if (r.ok && r.logged) { doneChecking(false); connected(r.roles, r.shared); return; }
        // Offline: said plainly rather than a sign-in form that would fail and suggest a
        // credentials problem.
        if (r.ok && (r.offline || r.blocked)) { doneChecking(false); offlineNotice(r.msg, r.blocked); return; }
        doneChecking(true);   // no valid session: the form
    }).catch(function () { doneChecking(true); });

    /** "No connection" (or "access refused") notice at the top of the page, form hidden. */
    function offlineNotice(text, blocked) {
        $('checking').style.display = 'none';
        $('auth').style.display = 'none';
        var box = document.createElement('div');
        box.className = 'warn';
        box.style.cssText = 'border-left-color:#cc3333;background:#fdecea;margin-bottom:16px';
        box.innerHTML = '<b>' + esc(T(blocked ? 'DpBlocked' : 'DpOffline')) + '</b><br>'
            + esc(text || T('DpNeedsNet'))
            + '<br><button type="button" class="primary" style="margin-top:8px" '
            + 'onclick="location.reload()">' + esc(T('DpRetry')) + '</button>';
        $('itxt').insertBefore(box, $('itxt').firstChild);
    }

    $('btn-login').addEventListener('click', function () {
        var u = $('u').value.trim(), p = $('p').value, o = $('o').value.trim();
        if (!u || !p) { msg('m1', T('DpNeedBoth'), true); return; }

        msgLoad('m1', T('DpConnecting'));
        post('login', {itxt_user: u, itxt_pass: p, itxt_otp: o}, true).then(function (r) {
            $('p').value = ''; $('o').value = '';
            if (r.wait) { msg('m1', waitText(r), true); return; }
            if (!r.ok) { msg('m1', r.msg, true); return; }
            connected(r.roles, false);
        }).catch(function (e) { msg('m1', T('DpError', e.message), true); });
    });

    $('bar-logout').addEventListener('click', function () {
        post('logout').then(function () {
            $('itxt-bar').style.display = 'none';
            $('auth').style.display = '';
            $('manual').style.display = 'none';
            $('deposit').innerHTML = '';
            $('event-box').innerHTML = eventCard('<p class="muted">' + esc(T('DpSignInFirst')) + '</p>');
            msg('m1', T('DpClosed'));
        });
    });

    // Role switched as soon as it changes, no button to confirm
    $('bar-role').addEventListener('change', function () {
        post('role', {itxt_role: this.value}).then(function (r) {
            if (r.ok) { search(); }
            else { alert(r.msg); }
        });
    });

    // Finding the event
    // One search at a time: filter changes during a search ask for ONE more search, not a burst.
    var searching = false, searchAgain = false;

    function search() {
        if (searching) { searchAgain = true; return; }
        searching = true;
        $('event-box').innerHTML = eventCard(loadCard(T('DpSearching')));
        $('deposit').innerHTML = '';
        msgLoad('m3', T('DpSearchShort'));

        post('list', {
            itxt_from:   $('from').value.trim(),
            itxt_to:     $('to').value.trim(),
            itxt_f_disc: $('f-disc').checked ? 1 : 0,
            itxt_f_org:  $('f-org').checked  ? 1 : 0
        }).then(function (r) {
            $('manual').style.display = '';
            if (!r.ok) { fail(r.msg); msg('m3', '', false); return; }

            lastEvents = r.events || [];
            msg('m3', T('DpCount', r.events.length));
            renderList(r.events, r.suggested, r.filters, r.total);

            if (r.suggested)               { loadEvent(r.suggested); }
            else if (r.events.length === 1) { loadEvent(r.events[0].id); }
            else {
                $('manual').setAttribute('open', 'open');
                fail(T('DpNoMatch'));
            }
        }).catch(function (e) { fail(T('DpError', e.message)); })
        .then(function () {
            searching = false;
            if (searchAgain) { searchAgain = false; search(); }
        });
    }

    function fail(text) {
        $('event-box').innerHTML = eventCard('<p class="err">' + esc(text) + '</p>');
    }

    $('btn-list').addEventListener('click', search);
    $('f-disc').addEventListener('change', search);
    $('f-org').addEventListener('change', search);

    function filterNote(f, total, shown) {
        if (!f) { return ''; }
        var active = [];
        if (f.discipline.on) { active.push(T('DpFDisc', f.discipline.label)); }
        if (f.agrement.on)   { active.push(T('DpFOrg', f.agrement.code)); }
        if (!active.length)  { return '<p class="muted">' + esc(T('DpNoFilter')) + '</p>'; }

        var n = T('DpFiltered', active.join(T('DpAnd')));
        if (total > shown) { n += ' ' + T('DpHidden', total - shown); }
        return '<p class="muted">' + esc(n) + '</p>';
    }

    var lastEvents = [];

    function renderList(events, suggested, filters, total) {
        var box = $('list');
        if (!events.length) {
            box.innerHTML = filterNote(filters, total, 0)
                + '<p class="muted">' + esc(T('DpNothing')) + '</p>';
            return;
        }

        var h = filterNote(filters, total, events.length) + '<table class="list"><thead><tr>';
        ['DpColState', 'DpColDates', 'DpColName', 'DpColPlace', 'DpColOrg', 'DpColCarac'].forEach(function (k) {
            h += '<th>' + esc(T(k)) + '</th>';
        });
        h += '</tr></thead><tbody>';
        events.forEach(function (ev) {
            var pills = '';
            Object.keys(ev.pills).forEach(function (k) {
                pills += '<span class="pill ' + ev.pills[k] + '">' + esc(k) + '</span> ';
            });
            var para = ev.para ? ' <span class="pill" title="' + esc(T('DpParaGrouped')) + '">＋ ' + esc(T('DpPara')) + '</span>' : '';
            h += '<tr data-id="' + esc(ev.id) + '"' + (ev.id === suggested ? ' class="best"' : '') + '>'
               + '<td>' + (pills || esc(ev.etat)) + '</td><td>' + esc(ev.dates) + '</td>'
               + '<td>' + esc(ev.nom) + para + '</td><td>' + esc(ev.lieu) + '</td>'
               + '<td>' + esc(ev.organisateur) + '</td><td>' + esc(ev.carac) + '</td></tr>';
        });
        box.innerHTML = h + '</tbody></table>';

        box.querySelectorAll('tr[data-id]').forEach(function (tr) {
            tr.addEventListener('click', function () {
                box.querySelectorAll('tr.sel').forEach(function (x) { x.classList.remove('sel'); });
                tr.classList.add('sel');
                loadEvent(tr.getAttribute('data-id'));
            });
        });
    }

    // Chosen event and deposit frame
    // One event page at a time: only the LAST row clicked meanwhile is fetched next.
    var evLoading = false, evNext = null;

    function loadEvent(id) {
        if (evLoading) { evNext = id; return; }
        evLoading = true;
        var ev = lastEvents.filter(function (e) { return String(e.id) === String(id); })[0] || {id: id, carac: ''};
        // A para event when its discipline (first in the characteristics) begins with "Para".
        // An able-bodied + para competition is grouped: the able-bodied row carries para_id.
        var isParaRow  = /^\s*para/i.test(ev.carac || '');
        var validesVid = isParaRow ? '' : String(ev.id);
        var paraVid    = isParaRow ? String(ev.id) : (ev.para_id ? String(ev.para_id) : '');

        post('event', {itxt_id: id}).then(function (r) {
            evLoading = false;
            if (evNext !== null) {
                var next = evNext; evNext = null;
                if (String(next) !== String(id)) { loadEvent(next); return; }
            }
            if (!r.ok) { fail(r.msg); return; }

            // The extranet's own labels, in the order the server picked them.
            var h = '<dl class="kv">';
            (r.shown || []).forEach(function (kv) {
                h += '<dt>' + esc(kv[0]) + '</dt><dd>' + esc(kv[1]) + '</dd>';
            });
            h += '</dl><div style="clear:both"></div>' + concordance(r.compare)
               + block(T('DpCurrent'), r.donnees, r.donnees_text);
            if (r.links.length) {
                h += '<p>';
                r.links.forEach(function (l) {
                    h += '<a href="' + esc(l.href) + '" target="_blank">' + esc(l.label || l.href) + '</a> ';
                });
                h += '</p>';
            }
            $('event-box').innerHTML = eventCard(h);

            renderDeposit(r, validesVid, paraVid);
        }).catch(function (e) {
            evLoading = false; evNext = null;
            fail(T('DpError', e.message));
        });
    }

    // Deposit frame: able-bodied and / or para side, after where the archers are in ianseo.
    function renderDeposit(r, validesVid, paraVid) {
        var c = r.counts || {valides: 0, para: 0};
        var email = (r.insert && r.insert.email) ? r.insert.email : '';
        var head = '<div class="card"><h3>' + esc(T('DpDepositTitle')) + '</h3><div>';

        if (c.valides === 0 && c.para === 0) {
            $('deposit').innerHTML = head + '<p class="err">' + esc(T('DpNobody')) + '</p></div></div>';
            return;
        }

        var warn = '', h = head;
        h += '<p><b>' + esc(T('DpToDeposit')) + '</b></p><ul style="margin:4px 0 10px">';
        if (c.valides > 0) {
            h += '<li>' + esc(T('DpAbleLine', c.valides)) + ' → '
               + (validesVid ? esc(T('DpAbleEvent')) : '<span class="err">' + esc(T('DpAbleMissing')) + '</span>') + '</li>';
            if (!validesVid) {
                warn += '<p class="warn">' + esc(T('DpAbleWarn')) + '</p>';
            }
        }
        if (c.para > 0) {
            h += '<li>' + esc(T('DpParaLine', c.para)) + ' → '
               + (paraVid ? esc(T('DpParaEvent')) : '<span class="err">' + esc(T('DpParaMissing')) + '</span>') + '</li>';
            if (!paraVid) {
                warn += '<p class="warn"><b>' + esc(T('DpParaWarnHead')) + '</b> ' + esc(T('DpParaWarn')) + '</p>';
            }
        }
        h += '</ul>' + warn;

        h += '<p><label for="mail">' + esc(T('DpEmail')) + '</label><br>'
           + '<input type="email" id="mail" style="width:340px" value="' + esc(email) + '"></p>';

        var canDeposit = (c.valides > 0 && validesVid) || (c.para > 0 && paraVid);
        h += '<p><button type="button" class="primary" id="btn-deposit"' + (canDeposit ? '' : ' disabled') + '>'
           + esc(T('DpDeposit')) + '</button> '
           + '<span class="muted">' + esc(T('DpTxtFrom')) + '</span></p>'
           + '<div id="dep-report"></div></div></div>';

        $('deposit').innerHTML = h;

        var btn = $('btn-deposit');
        if (btn) btn.addEventListener('click', function () {
            var mail = ($('mail').value || '').trim();
            if (!mail) { $('dep-report').innerHTML = '<p class="err">' + esc(T('DpEmailNeeded')) + '</p>'; return; }
            var sides = [];
            if (c.valides > 0 && validesVid) sides.push(T('DpSideAble'));
            if (c.para > 0 && paraVid) sides.push(T('DpSidePara'));
            if (!confirm(T('DpConfirm', sides.join(' + ')))) return;

            btn.disabled = true;
            $('dep-report').innerHTML = loadCard(T('DpWorking'));
            // noRetry: a deposit is never resent on its own after a delay.
            post('deposit', {
                itxt_email: mail,
                itxt_valides_vid: validesVid,
                itxt_para_vid: paraVid
            }, true).then(function (d) {
                btn.disabled = false;
                if (!d.ok) { $('dep-report').innerHTML = '<p class="err">' + esc(d.wait ? waitText(d) : d.msg) + '</p>'; return; }
                showReports(d.reports || {});
            }).catch(function (e) {
                btn.disabled = false;
                $('dep-report').innerHTML = '<p class="err">' + esc(T('DpError', e.message)) + '</p>';
            });
        });
    }

    function showReports(reports) {
        var h = '', anyKo = false;
        [['valides', 'DpSideAble'], ['para', 'DpSidePara']].forEach(function (s) {
            var rep = reports[s[0]];
            if (!rep) return;

            var ko = rep.ok && rep.ko;
            if (ko) anyKo = true;

            var head = !rep.ok ? '<span class="pill ko">' + esc(T('DpFailed')) + '</span>'
                     : ko      ? '<span class="pill ko">' + esc(T('DpRejected')) + '</span>'
                               : '<span class="pill ok">' + esc(T('DpDone')) + '</span>';

            h += '<div class="card" style="margin-top:10px' + (ko ? ';border:2px solid #cc3333' : '')
               + '"><h3' + (ko ? ' style="background:#cc3333"' : '') + '>' + esc(T('DpReport', T(s[1]))) + '</h3><div>';
            h += '<p>' + head + '</p>';
            if (ko) {
                h += '<p class="warn" style="border-left-color:#cc3333;background:#fdecea">'
                   + '<b>' + esc(T('DpRejectedHead')) + '</b> ' + esc(T('DpRejectedText')) + '</p>';
            }
            h += rep.ok ? (rep.report || '')
                        : ('<p class="err">' + esc(rep.wait ? waitText(rep) : (rep.msg || T('DpDepositFailed'))) + '</p>');
            h += '</div></div>';
        });

        if (anyKo) {
            h = '<div class="warn" style="border-left-color:#cc3333;background:#fdecea;font-weight:bold">'
              + esc(T('DpAnyKo')) + '</div>' + h;
        }
        $('dep-report').innerHTML = h || '<p class="muted">' + esc(T('DpNoReport')) + '</p>';
    }

    /**
     * A block of the extranet: label / value list when there is one (deposit already made), the
     * plain sentence otherwise (no file deposited yet).
     */
    function block(title, pairs, text) {
        var keys = pairs ? Object.keys(pairs) : [];
        if (!keys.length) {
            return '<p class="muted"><b>' + esc(title) + '</b> — ' + esc(text || '—') + '</p>';
        }

        var h = '<p style="margin-bottom:4px"><b>' + esc(title) + '</b></p><dl class="kv">';
        keys.forEach(function (k) {
            var v = pairs[k], cell = esc(v);
            if (/^État/i.test(k) && /\bOK\b|\bKO\b/.test(v)) {
                cell = '<span class="pill ' + (/\bOK\b/.test(v) ? 'ok' : 'ko') + '">' + esc(v) + '</span>';
            }
            h += '<dt>' + esc(k) + '</dt><dd>' + cell + '</dd>';
        });
        return h + '</dl><div style="clear:both"></div>';
    }

    /** ianseo against the extranet, on the points that make a TXT invalid. */
    function concordance(c) {
        if (!c) { return ''; }
        var norm = function (s) { return (s || '').toUpperCase(); };
        var rows = [
            ['DpAgrement', c.agrement.ianseo, c.agrement.extranet,
             c.agrement.ianseo && norm(c.agrement.extranet).indexOf(norm(c.agrement.ianseo)) !== -1],
            ['DpDate', c.date.ianseo, c.date.extranet,
             norm(c.date.extranet).indexOf(norm(c.date.ianseo)) !== -1],
            ['DpPlace', c.lieu.ianseo, c.lieu.extranet,
             norm(c.lieu.extranet).indexOf(norm(c.lieu.ianseo)) !== -1 ||
             norm(c.lieu.ianseo).indexOf(norm(c.lieu.extranet)) !== -1]
        ];

        var h = '<p style="margin-bottom:4px"><b>' + esc(T('DpConcordance')) + '</b></p>';
        rows.forEach(function (r) {
            h += '<p class="chk"><span class="' + (r[3] ? 'ok' : 'bad') + '">' + (r[3] ? '✓' : '✗')
               + '</span> ' + esc(T(r[0])) + ' — ianseo <b>' + esc(r[1] || '—')
               + '</b> · extranet <b>' + esc(r[2] || '—') + '</b></p>';
        });
        return h;
    }

    window.addEventListener('resize', placeBar);
})();
</script>

<?php include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
