<?php
/**
 * SYNCHRO_FFTA — licence holders sync injected into LookupTableLoad.php.
 *
 * Included by menu.php (itself loaded on every page). Active only on LookupTableLoad.php while its
 * download form shows: the « FRA » box is intercepted to run the authenticated sync of
 * licences-sync.php, streamed.
 *
 * Taken over from the former Import_licence_direct module (whose endpoint pointed at a missing
 * Modules/Sets/FR/FFTAAjax.php), fixed and integrated here.
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') !== 'LookupTableLoad.php') {
    return;
}
if (!empty($GLOBALS['_sfa_lic_inject_done'])) {
    return;
}
$GLOBALS['_sfa_lic_inject_done'] = true;

$__sfa_form = (
    empty($_REQUEST['Download'])           &&
    empty($_FILES['UploadedFile']['name']) &&
    empty($_REQUEST['Photo'])              &&
    empty($_REQUEST['Flags'])              &&
    empty($_REQUEST['Rank'])               &&
    empty($_REQUEST['Clubs'])              &&
    empty($_REQUEST['Records'])            &&
    empty($_REQUEST['Check'])
);
if (!$__sfa_form) {
    return;
}

require_once __DIR__ . '/lib/lang.php';
$__sfa_endpoint = $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/licences-sync.php';

ob_implicit_flush(false);   // no implicit flush while the page is captured
ob_start();

register_shutdown_function(function () use ($__sfa_endpoint) {
    $html = ob_get_clean();
    if ($html === false || $html === '') {
        return;
    }

    $url = addslashes($__sfa_endpoint);
    $T = [];
    foreach (['LiTitle', 'LiOnce', 'LiUser', 'LiPass', 'LiMfa', 'LiMfaMore', 'LiMfaEmpty', 'LiMfaPh', 'LiMfaHelp', 'LiCancel', 'LiSync'] as $k) {
        $T[$k] = sfa_t($k);
    }
    $T['LiMfaHelp'] = sfa_text('LiMfaHelp');   // carries its own <b> mark-up
    $js = sfa_js_texts(['LiNeedBoth', 'LiConnecting', 'LiError']);

    $injection = <<<INJECT

<!-- SYNCHRO_FFTA: licence holders sync (Espace Dirigeant) -->
<style>
  #ffta-dots{display:inline-flex;gap:5px;vertical-align:middle;margin-left:4px}
  #ffta-dots i{width:7px;height:7px;border-radius:50%;background:#0254a8;opacity:.4;
    animation:fftaBounce 1s ease-in-out infinite}
  #ffta-dots i:nth-child(2){animation-delay:.16s} #ffta-dots i:nth-child(3){animation-delay:.32s}
  @keyframes fftaBounce{0%,80%,100%{transform:translateY(0);opacity:.4}40%{transform:translateY(-6px);opacity:1}}
  @keyframes fftaFade{0%,100%{opacity:.3}50%{opacity:1}}
  @media (prefers-reduced-motion:reduce){#ffta-dots i{animation-name:fftaFade}}
</style>
<div id="ffta-modal"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);
            z-index:99999;align-items:center;justify-content:center">
  <div style="background:#fff;padding:2em;border-radius:8px;width:360px;
              box-shadow:0 4px 24px rgba(0,0,0,.35)">
    <h3 style="margin-top:0;color:#01367c">{$T['LiTitle']}</h3>
    <p style="color:#666;font-size:.9em;margin-bottom:1.2em">{$T['LiOnce']}</p>
    <div style="margin-bottom:.9em">
      <label style="display:block;margin-bottom:3px">{$T['LiUser']}</label>
      <input type="text" id="ffta-user" autocomplete="off"
             style="width:100%;box-sizing:border-box;padding:8px;
                    border:1px solid #ccc;border-radius:4px">
    </div>
    <div style="margin-bottom:.9em">
      <label style="display:block;margin-bottom:3px">{$T['LiPass']}</label>
      <input type="password" id="ffta-pass" autocomplete="new-password"
             style="width:100%;box-sizing:border-box;padding:8px;
                    border:1px solid #ccc;border-radius:4px">
    </div>
    <div style="margin-bottom:1.2em">
      <label style="display:block;margin-bottom:3px">
        {$T['LiMfa']}
        <span id="ffta-mfa-i" title="{$T['LiMfaMore']}"
              style="display:inline-block;width:16px;height:16px;line-height:16px;text-align:center;
                     border-radius:50%;background:#0254a8;color:#fff;font-size:11px;font-style:italic;
                     cursor:pointer;font-family:serif">i</span>
        <small style="color:#888">{$T['LiMfaEmpty']}</small>
      </label>
      <input type="text" id="ffta-otp" autocomplete="off"
             maxlength="8" inputmode="numeric" placeholder="{$T['LiMfaPh']}"
             style="width:100%;box-sizing:border-box;padding:8px;
                    border:1px solid #ccc;border-radius:4px">
      <div id="ffta-mfa-help" style="display:none;margin-top:6px;font-size:.8em;color:#555;
                  background:#eef4fb;border-left:3px solid #0254a8;border-radius:0 4px 4px 0;padding:6px 8px">
        {$T['LiMfaHelp']}
      </div>
    </div>
    <div id="ffta-err" style="color:#cc3333;margin-bottom:.8em;display:none"></div>
    <div style="display:flex;gap:.8em;justify-content:flex-end">
      <button type="button" id="ffta-cancel"
              style="padding:8px 18px;border:1px solid #ccc;
                     background:#f5f5f5;border-radius:4px;cursor:pointer">{$T['LiCancel']}</button>
      <button type="button" id="ffta-confirm"
              style="padding:8px 18px;background:#0254a8;color:#fff;
                     border:none;border-radius:4px;cursor:pointer">{$T['LiSync']}</button>
    </div>
  </div>
</div>

<div id="ffta-result"
     style="display:none;margin:1em 0;padding:1em;border:1px solid #ccc;
            background:#f9f9f9;font-family:monospace;white-space:pre-wrap"></div>

<script>
(function () {
    'use strict';
    var SFA_T = $js;
    function T(k) { return SFA_T[k] || k; }
    var ENDPOINT = '$url';
    var modal    = document.getElementById('ffta-modal');
    var result   = document.getElementById('ffta-result');
    var form     = document.getElementById('FrmDownload');
    var fraChk   = form ? form.querySelector('input[name="Download[FRA]"]') : null;

    if (!fraChk) return; // no FRA box on this page

    // MFA "i": folds and unfolds the explanation
    var iBtn = document.getElementById('ffta-mfa-i');
    if (iBtn) iBtn.addEventListener('click', function () {
        var h = document.getElementById('ffta-mfa-help');
        h.style.display = (h.style.display === 'block') ? 'none' : 'block';
    });

    form.addEventListener('submit', function (e) {
        if (!fraChk.checked) return; // another box: the page's own behaviour
        e.preventDefault();
        // An Espace Dirigeant session already there (AUTH, or a previous sign-in): sync at once,
        // without asking the credentials again.
        var body = new URLSearchParams({ffta_action: 'status'});
        fetch(ENDPOINT, {method: 'POST', credentials: 'same-origin',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: body.toString()})
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d && d.logged) { doSync('', '', ''); } else { openModal(); } })
        .catch(function () { openModal(); });
    });

    document.getElementById('ffta-cancel').addEventListener('click', clearClose);
    document.addEventListener('keydown', function (e) {
        if (modal.style.display !== 'none' && e.key === 'Escape') clearClose();
    });

    document.getElementById('ffta-confirm').addEventListener('click', function () {
        var u = document.getElementById('ffta-user').value.trim();
        var p = document.getElementById('ffta-pass').value;
        if (!u || !p) { showErr(T('LiNeedBoth')); return; }
        doSync(u, p, document.getElementById('ffta-otp').value.trim());
    });

    function openModal() {
        document.getElementById('ffta-user').value = '';
        document.getElementById('ffta-pass').value = '';
        document.getElementById('ffta-otp').value  = '';
        document.getElementById('ffta-err').style.display = 'none';
        result.style.display = 'none';
        modal.style.display  = 'flex';
        setTimeout(function(){ document.getElementById('ffta-user').focus(); }, 50);
    }

    function doSync(username, password, otp, force) {
        clearClose();
        form.insertAdjacentElement('afterend', result);
        result.style.display = 'block';
        result.innerHTML = '';
        var wait = document.createElement('span');
        wait.style.color = '#666';
        wait.textContent = T('LiConnecting');
        var dots = document.createElement('span');
        dots.id = 'ffta-dots';
        dots.innerHTML = '<i></i><i></i><i></i>';
        wait.appendChild(dots);
        result.appendChild(wait);

        var body = new URLSearchParams({
            ffta_action   : 'sync',
            ffta_username : username,
            ffta_password : password,
            ffta_otp      : otp,
            ffta_force    : force ? '1' : ''
        });
        username = ''; password = ''; otp = '';

        fetch(ENDPOINT, {
            method      : 'POST',
            credentials : 'same-origin',
            headers     : {'Content-Type': 'application/x-www-form-urlencoded'},
            body        : body.toString()
        })
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            result.innerHTML = '';
            var reader  = r.body.getReader();
            var decoder = new TextDecoder();
            function pump() {
                return reader.read().then(function (chunk) {
                    if (chunk.done) {
                        // File shorter than the list in place: taken anyway on request. The session just
                        // opened is reused, no credentials needed.
                        var again = document.getElementById('ffta-force');
                        if (again) again.addEventListener('click', function () { doSync('', '', '', true); });
                        return;
                    }
                    result.innerHTML += decoder.decode(chunk.value, {stream: true});
                    result.scrollTop = result.scrollHeight;
                    return pump();
                });
            }
            return pump();
        })
        .catch(function (err) {
            var b = document.createElement('b');
            b.style.color = '#cc3333';
            b.textContent = T('LiError') + ' ' + err.message;
            result.appendChild(b);
        });
    }

    function showErr(msg) {
        var e = document.getElementById('ffta-err');
        e.textContent   = msg;
        e.style.display = 'block';
    }

    function clearClose() {
        document.getElementById('ffta-user').value = '';
        document.getElementById('ffta-pass').value = '';
        document.getElementById('ffta-otp').value  = '';
        modal.style.display = 'none';
    }
})();
</script>
INJECT;

    if (strpos($html, '</body>') !== false) {
        echo str_replace('</body>', $injection . '</body>', $html);
    } else {
        echo $html . $injection;
    }
});
