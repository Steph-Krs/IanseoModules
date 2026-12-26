<?php
/**
 * AUTH module — menu.php
 * Included on EVERY page by get_which_menu() (Common/Menu.php).
 * Adds the menu entries + the user bar (signed in / sign out).
 */

require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/adm-lib.php');   // sections of the organiser side (functions only)

$_aut_on     = !empty($CFG->USERAUTH);
// A volunteer in ianseo's own screens (vol-lib.php): ianseo's menus cut to their groups, their own
// bar, nothing of the organiser's side.
$_aut_vol    = $_aut_on && aut_vol_session();
$_aut_logged = $_aut_on && !empty($_SESSION['AUTH_User']) && !$_aut_vol;
$_aut_root   = !empty($_SESSION['AUTH_ROOT']);
// Module admin: ADMIN account signed in, or a context without authentication (local console / dev)
$_aut_admin  = $_aut_root
    || (empty($_SESSION['AUTH_ENABLE']) && isset($acl) && subFeatureAcl($acl, AclRoot, '') == AclReadWrite);

/* ---- Menus: the sections of the organiser side (adm-lib.php), in the order they are used. The
       competition's — online registration | check-in, judges, food & shop, volunteers — in a tab of
       their own just before Modules (user's request, 2026-11-16); the accounts of the server stay
       under Modules, separated from the other modules. The pages show the same sections in their
       navigation. ---- */
if ($_aut_vol) {
    // What the menus hold so far (the core's, its modules', the sets'); the modules after this one
    // are cut in the browser by the bar's script.
    $ret = aut_vol_menu($ret);
} else {
    $_aut_can = function ($f, $sub, $lvl) use ($acl) {
        return isset($acl) && function_exists('subFeatureAcl') && subFeatureAcl($acl, $f, $sub) >= $lvl;
    };
    $_aut_others = count(array_filter(glob(dirname(__DIR__) . '/*/menu.php') ?: array(), function ($f) {
        return !aut_module_off(basename(dirname($f)));
    })) > 1;
    $_aut_tour = !empty($on) ? intval($_SESSION['TourId'] ?? 0) : 0;
    // Read once for both menus (two guarded reads of the competition's settings each time otherwise).
    $_aut_secs = aut_adm_sections($_aut_can, $_aut_tour, $_aut_admin, $_aut_logged);
    foreach (aut_adm_menu($_aut_can, $_aut_tour, $_aut_admin, $_aut_logged, $_aut_others, $_aut_secs) as $_aut_k => $_aut_v) {
        if (is_int($_aut_k)) $ret['MODS'][] = $_aut_v; else $ret['MODS'][$_aut_k] = $_aut_v;
    }
    $_aut_tab = aut_adm_tab($_aut_can, $_aut_tour, $_aut_admin, $_aut_logged, $_aut_secs);
    if ($_aut_tab) {
        // Same level as the core's tabs, right before Modules.
        $_aut_menus = array();
        foreach ($ret as $_aut_k => $_aut_v) {
            if ($_aut_k === 'MODS') $_aut_menus['AUT_COMP'] = $_aut_tab;
            $_aut_menus[$_aut_k] = $_aut_v;
        }
        if (!isset($_aut_menus['AUT_COMP'])) $_aut_menus['AUT_COMP'] = $_aut_tab;
        $ret = $_aut_menus;
    }
    unset($_aut_can, $_aut_others, $_aut_k, $_aut_v, $_aut_tour, $_aut_tab, $_aut_menus, $_aut_secs);
}

/* ---- Competitions created only through SYNCHRO_FFTA (option, lib.php): the core's "New" is
       hidden for everyone but the administrator (the guard of lib.php refuses it anyway).
       SYNCHRO_FFTA's own entry, placed before "New" when there is one, then ends the menu. ---- */
if (!empty($ret['COMP']) && is_array($ret['COMP']) && aut_sfa_create_only() && !$_aut_admin) {
    $ret['COMP'] = array_values(array_filter($ret['COMP'], function ($item) {
        return !is_string($item) || strpos($item, 'Tournament/index.php?New=') === false;
    }));
}

/* ---- ianseo's Quick Setup: closed to the accounts (aut_quick_setup_guard in lib.php), so its
       entry goes too. The server's console keeps both. ---- */
if ($_aut_on && !aut_is_localhost() && !empty($ret['MODS']) && is_array($ret['MODS'])) {
    $ret['MODS'] = array_filter($ret['MODS'], function ($item) {
        return !is_string($item) || strpos($item, 'Tournament/SetupDefaults.php') === false;
    });
}

/* ---- Export and import of a competition WITH the module's data (booking/lib/transfer.php):
       "Export with AUTH" right after the Set's "Export for FFTA" (end of the Exports sub-menu
       otherwise), "Import of a competition with AUTH" right after the core's import. The sub-menu
       is found by its links: a module before may have renumbered the menu. Menu keys kept. ---- */
if (!$_aut_vol && !empty($ret['COMP']) && is_array($ret['COMP'])) {
    $_aut_xdir = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/';
    if (!empty($on) && empty($_SESSION['AUTH_RO']) && isset($acl)
        && subFeatureAcl($acl, AclCompetition, 'cExport') >= AclReadWrite) {
        foreach ($ret['COMP'] as $_aut_k => $_aut_v) {
            if (!is_array($_aut_v)) continue;
            $_aut_at = -1;
            $_aut_is = false;
            foreach ($_aut_v as $_aut_i => $_aut_item) {
                if (!is_string($_aut_item)) continue;
                if (strpos($_aut_item, 'Tournament/TournamentExport.php') !== false) $_aut_is = true;
                if (strpos($_aut_item, 'Modules/Sets/FR/exports/') !== false) $_aut_at = $_aut_i;
            }
            if (!$_aut_is) continue;
            $_aut_entry = aut_t('XferMenuExport') . '|' . $_aut_xdir . 'transfer-export.php';
            if ($_aut_at >= 0) {
                array_splice($_aut_v, $_aut_at + 1, 0, array($_aut_entry));
            } else {
                $_aut_v[] = $_aut_entry;
            }
            $ret['COMP'][$_aut_k] = $_aut_v;
            break;
        }
    }
    $_aut_new = array();
    foreach ($ret['COMP'] as $_aut_k => $_aut_v) {
        if (is_int($_aut_k)) $_aut_new[] = $_aut_v; else $_aut_new[$_aut_k] = $_aut_v;
        if (is_string($_aut_v) && strpos($_aut_v, 'Tournament/TournamentImport.php') !== false) {
            $_aut_new[] = aut_t('XferMenuImport') . '|' . $_aut_xdir . 'transfer-import.php';
        }
    }
    $ret['COMP'] = $_aut_new;
    unset($_aut_xdir, $_aut_k, $_aut_v, $_aut_at, $_aut_is, $_aut_i, $_aut_item, $_aut_entry, $_aut_new);
}

/* ---- Modules switched off on this server (admin/modules.php): what they add to the menus is taken
       away once they all have been included. ---- */
if (aut_modules_off()) {
    require_once __DIR__ . '/modules-lib.php';
    aut_modules_menu($ret);
}

/* ---- User bar (once per page) ---- */
if (!empty($GLOBALS['_aut_bar_done'])) return;
$GLOBALS['_aut_bar_done'] = true;

/* ISK policy of an online server: ng-pro / ng-live revoke the ianseo licence → the open
   competition is brought back to "lite" when such a mode was saved (import or core page).
   Server safety net; the UI also hides the choice (below + SYNCHRO_FFTA). */
if ($_aut_on) aut_isk_enforce();

$_aut_close = function ($top) {
    return '<span onclick="this.parentNode.remove()" title="' . htmlspecialchars(aut_t('BarClose'))
        . '" style="position:absolute; top:' . $top . 'px; right:12px; cursor:pointer; font-weight:bold;">✕</span>';
};

/* ---- "From another account" view (impersonation): permanent, clearly visible banner while
       the admin observes an account, with a one-click exit. ---- */
if ($_aut_on && ($_aut_imp = aut_imp_get())) {
    $_aut_impx = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/impersonate.php?exit=1&aut_csrf='
        . rawurlencode(aut_csrf_token());
    echo '<style>#aut-imp{position:fixed;top:6px;left:50%;transform:translateX(-50%);z-index:99998;'
        . 'background:#5b2a86;color:#fff;font:12px Verdana,Arial,sans-serif;padding:5px 14px;'
        . 'border-radius:14px;box-shadow:0 2px 8px rgba(0,0,0,.3);opacity:.96;}'
        . '#aut-imp a{color:#fff;font-weight:bold;margin-left:12px;background:rgba(255,255,255,.2);'
        . 'padding:1px 10px;border-radius:10px;text-decoration:none;}</style>'
        . '<div id="aut-imp">👁 ' . htmlspecialchars(aut_t('BarImpView')) . ' — <b>'
        . htmlspecialchars((string) ($_aut_imp['label'] ?? '')) . '</b> — ' . htmlspecialchars(aut_t('BarReadOnly'))
        . '<a href="' . htmlspecialchars($_aut_impx) . '">' . htmlspecialchars(aut_t('BarQuit')) . '</a></div>';
    unset($_aut_imp, $_aut_impx);
}

if ($_aut_vol) {
    echo aut_vol_bar();
} elseif ($_aut_logged) {
    $_aut_r = $CFG->ROOT_DIR;
    $_aut_views = $_SESSION['AUTH_VIEWS'] ?? array();
    $_aut_curRole  = $_SESSION['AUTH_ROLE'] ?? '';
    $_aut_curScope = $_SESSION['AUTH_SCOPE'] ?? '';
    echo '<style>
#aut-bar { position:fixed; top:4px; right:8px; z-index:99990; background:#1a4f8b; color:#fff;
    font:11px Verdana,Arial,sans-serif; border-radius:14px; padding:4px 12px; opacity:.92;
    box-shadow:0 1px 4px rgba(0,0,0,.3); }
#aut-bar a { color:#cfe0f5; text-decoration:none; margin-left:10px; }
#aut-bar a:hover { color:#fff; text-decoration:underline; }
#aut-bar select { font:11px Verdana,Arial,sans-serif; margin-left:6px; max-width:230px;
    border-radius:8px; border:0; padding:1px 4px; background:#eef4fb; color:#14396b; }
/* Folded (choice of the user): only the account, the rest unfolds when pointed at. */
#aut-bar.aut-folded { cursor:pointer; opacity:.8; }
#aut-bar.aut-folded .aut-bar-more { display:none; }
/* Tickets still to handle (admins): stays visible when the bar is folded. */
#aut-bar a.aut-tk-badge { display:inline-block; min-width:16px; margin-left:6px; padding:0 5px; border-radius:9px;
    background:#d62d20; color:#fff; font-weight:bold; text-align:center; line-height:16px; }
#aut-bar a.aut-tk-badge:hover { color:#fff; text-decoration:none; background:#b0170c; }
#aut-warn { position:fixed; top:30px; right:8px; z-index:99990; background:#8b1a1a; color:#fff;
    font:11px Verdana,Arial,sans-serif; border-radius:4px; padding:4px 12px; }
#aut-warn a { color:#ffd7d7; }
/* Organiser signed in: hide the ianseo presentation block of the home page. */
.WhatIanseoDoes { display:none !important; }
</style>
';
    // Tickets not handled yet (new or in progress), for the administrators: a read guarded by
    // $force — a missing table must never take the whole site down from the menu.
    $_aut_tk = '';
    if ($_aut_root) {
        $_aut_q = safe_r_sql("SELECT COUNT(*) AS n FROM AuthTickets WHERE TkStatus IN ('new', 'in_progress')", false, true);
        $_aut_n = ($_aut_q && ($_aut_r1 = safe_fetch($_aut_q))) ? intval($_aut_r1->n) : 0;
        if ($_aut_n > 0) {
            $_aut_tk = '<a class="aut-tk-badge" href="' . $_aut_r . 'Modules/Custom/AUTH/admin/tickets.php" title="'
                . htmlspecialchars(aut_t('BarTicketsOpen', $_aut_n)) . '">' . $_aut_n . '</a>';
        }
        unset($_aut_q, $_aut_n, $_aut_r1);
    }
    echo '<div id="aut-bar">👤 ' . htmlspecialchars($_SESSION['AUTH_User']) . $_aut_tk . '<span class="aut-bar-more">' . "\n";
    unset($_aut_tk);
    if (count($_aut_views) > 1) {
        // view switched on the fly
        $_aut_curIdx = 0;
        foreach ($_aut_views as $_aut_i => $_aut_v) {
            if (strcasecmp($_aut_v['role'], $_aut_curRole) === 0 && strcasecmp($_aut_v['scope'], $_aut_curScope) === 0) { $_aut_curIdx = $_aut_i; break; }
        }
        echo '<form method="post" action="' . $_aut_r . 'Modules/Custom/AUTH/switch-view.php" style="display:inline;">'
            . aut_csrf_field()
            . '<select name="view" data-cur="' . $_aut_curIdx . '" data-confirm="' . htmlspecialchars(aut_t('BarSwitchConfirm')) . '"'
            . ' onchange="if(confirm(this.dataset.confirm)){this.form.submit();}else{this.selectedIndex=this.dataset.cur;}">';
        foreach ($_aut_views as $_aut_i => $_aut_v) {
            echo '<option value="' . $_aut_i . '"' . ($_aut_i == $_aut_curIdx ? ' selected' : '') . '>'
                . htmlspecialchars($_aut_v['label']) . '</option>';
        }
        echo "</select></form>\n";
    } else {
        echo ' — ' . htmlspecialchars((aut_roles()[$_aut_curRole] ?? '') . ($_aut_curScope !== '' ? ' ' . $_aut_curScope : '')) . "\n";
    }
    echo '<a href="' . $_aut_r . 'Modules/Custom/AUTH/">' . htmlspecialchars(aut_t('BarShare')) . "</a>\n"
        . '<a href="' . $_aut_r . 'Modules/Custom/AUTH/tickets.php" title="' . htmlspecialchars(aut_t('BarReportTitle')) . '">'
        . htmlspecialchars(aut_t('BarReport')) . "</a>\n";
    if ($_aut_root) {
        echo '<a href="' . $_aut_r . 'Modules/Custom/AUTH/admin/">' . htmlspecialchars(aut_t('BarAccounts')) . "</a>\n";
    }
    // The same person's archer space, without signing in again when possible (space-lib.php).
    if (!aut_imp_get() && is_file(__DIR__ . '/booking/lib/archer.php')) {
        echo '<a href="' . $_aut_r . 'Modules/Custom/AUTH/switch-space.php?aut_csrf=' . rawurlencode(aut_csrf_token()) . '" title="'
            . htmlspecialchars(aut_t('BarArcherSpaceTitle')) . '">' . htmlspecialchars(aut_t('BarArcherSpace')) . "</a>\n";
    }
    if (!aut_imp_get()) {
        echo '<a href="' . $_aut_r . 'Modules/Authentication/Setup2FA.php" title="' . htmlspecialchars(aut_t('Bar2faTitle')) . "\">2FA</a>\n";
    }
    if (empty($_SESSION['AUTH_SSO'])) {
        echo '<a href="' . $_aut_r . 'Modules/Authentication/ChangePassword.php">' . htmlspecialchars(aut_t('BarPassword')) . "</a>\n";
    }
    echo '<a href="' . $_aut_r . 'Modules/Authentication/LogOut.php">' . htmlspecialchars(aut_t('BarLogout')) . "</a>\n"
        . "</span></div>\n"
        // Folds 2 seconds after the pointer left it (and after the page opened); unfolds when
        // pointed at, focused or touched. Never while pointed at or while one of its fields is in
        // use (view list): it looks again 2 seconds later.
        . '<script>(function(){var b=document.getElementById("aut-bar");if(!b)return;var t=null;'
        . 'function fold(){if(b.matches(":hover")||b.contains(document.activeElement)){later();return;}b.classList.add("aut-folded");}'
        . 'function later(){clearTimeout(t);t=setTimeout(fold,2000);}'
        . 'function open(){clearTimeout(t);b.classList.remove("aut-folded");}'
        . 'b.addEventListener("mouseenter",open);b.addEventListener("mouseleave",later);'
        . 'b.addEventListener("focusin",open);b.addEventListener("focusout",later);'
        . 'b.addEventListener("click",function(){if(b.classList.contains("aut-folded")){open();later();}});'
        . "later();})();</script>\n";
    unset($_aut_r, $_aut_views, $_aut_curRole, $_aut_curScope, $_aut_curIdx, $_aut_i, $_aut_v);
}

/* ---- Imminent maintenance: banner for EVERYONE (not only the admins), during the minutes
       before the nightly window. See aut_maintenance_notice() — silent while nothing is
       scheduled. ---- */
if ($_aut_on && function_exists('aut_maintenance_notice')
        && ($_aut_mnt = aut_maintenance_notice()) !== '') {
    echo '<div id="aut-mnt" style="position:fixed; top:0; left:0; right:0; z-index:99999;'
        . ' background:#8a4b00; color:#fff; font:13px Verdana,Arial,sans-serif; text-align:center;'
        . ' padding:7px 34px 7px 12px; box-shadow:0 2px 6px rgba(0,0,0,.3);">'
        . '⏳ ' . htmlspecialchars($_aut_mnt) . $_aut_close(5) . '</div>';
    unset($_aut_mnt);
}

/* ---- Flash message (e.g. import refused) — shown once ---- */
if ($_aut_on) {
    $_aut_flash = aut_flash_get();
    if ($_aut_flash !== '') {
        echo '<div id="aut-flash" style="position:fixed; top:40px; left:50%; transform:translateX(-50%);'
            . ' z-index:99995; max-width:640px; background:#fde8e8; border:2px solid #c0392b; color:#8b1a1a;'
            . ' font:13px Verdana,Arial,sans-serif; border-radius:6px; padding:12px 40px 12px 16px;'
            . ' box-shadow:0 4px 16px rgba(0,0,0,.25);">'
            . $_aut_flash . $_aut_close(8) . '</div>';
    }
    unset($_aut_flash);
}

/* ---- Competition form: live check of the code + the entry given back after a server
       refusal (aut_guard_tournament_save) ---- */
if ($_aut_logged && empty($_SESSION['AUTH_ROOT'])
    && strcasecmp(aut_script_rel(), '/Tournament/index.php') === 0) {
    $_aut_blk = $_SESSION['AUT_SaveBlock'] ?? null;
    unset($_SESSION['AUT_SaveBlock']);
    echo '<script>var AUT_CODE = ' . json_encode(array(
        'cur'   => $_SESSION['TourCode'] ?? '',
        'url'   => $CFG->ROOT_DIR . 'Modules/Custom/AUTH/check-code.php',
        'taken' => aut_t('CodeTaken'),
        'other' => aut_t('CodeTakenChoose'),
        'blk'   => $_aut_blk ? array('data' => $_aut_blk['data'], 'msg' => $_aut_blk['msg']) : null,
    )) . ";</script>\n";
    echo <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    var codeEl = document.querySelector('input[name="d_ToCode"]');
    if (!codeEl) return;
    var curCode = AUT_CODE.cur;

    var msgEl = document.createElement('div');
    msgEl.style.cssText = 'display:none; margin-top:3px; padding:5px 8px; border-radius:4px;'
        + ' background:#fde8e8; border:1px solid #c0392b; color:#8b1a1a; font:11px Verdana,sans-serif;'
        + ' max-width:420px;';
    codeEl.parentNode.appendChild(msgEl);

    var codeFree = null;   // null = not checked yet
    function showMsg(t) { msgEl.textContent = t; msgEl.style.display = t ? 'block' : 'none'; }
    function checkCode() {
        var v = codeEl.value.trim();
        if (!v || (curCode && v.toLowerCase() === curCode.toLowerCase())) { codeFree = true; showMsg(''); return; }
        fetch(AUT_CODE.url + '?code=' + encodeURIComponent(v), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (j) { codeFree = !!j.free; showMsg(j.free ? '' : (j.msg || AUT_CODE.taken)); })
            .catch(function () { codeFree = null; showMsg(''); });   // when in doubt, the server guard decides
    }
    codeEl.addEventListener('change', checkCode);
    codeEl.addEventListener('keyup', function () { codeFree = null; });
    if (codeEl.form) {
        codeEl.form.addEventListener('submit', function (e) {
            if (codeFree === false) {
                e.preventDefault();
                showMsg(msgEl.textContent || AUT_CODE.other);
                codeEl.focus(); codeEl.select();
            }
        });
    }
    if (AUT_CODE.blk) {
        /* server refusal: the entry is given back, the user only changes the code */
        var blkData = AUT_CODE.blk.data;
        var applyBlk = function () {
            for (var k in blkData) {
                var el = document.querySelector('[name="' + k + '"]');
                if (!el) continue;
                if (el.type === 'checkbox') { el.checked = blkData[k] !== '' && blkData[k] !== '0'; }
                else { el.value = blkData[k]; }
            }
        };
        applyBlk();
        ['d_Rule', 'd_ToType'].forEach(function (n) {   // runs the dependent lists again
            var el = document.querySelector('[name="' + n + '"]');
            if (el) el.dispatchEvent(new Event('change', { bubbles: true }));
        });
        setTimeout(applyBlk, 600);
        showMsg(AUT_CODE.blk.msg);
        codeFree = false;
        codeEl.focus(); codeEl.select();
    }
});
</script>

JS;
    unset($_aut_blk);
}

/* ---- ISK policy: removes the forbidden modes (pro/live) from the selector of the competition
       page. The server enforcement (aut_isk_enforce) stays the safety net. ---- */
if ($_aut_on && strcasecmp(aut_script_rel(), '/Tournament/index.php') === 0) {
    echo '<script>var AUT_ISK_BLOCKED = ' . json_encode(array_values(aut_isk_blocked_modes())) . ";</script>\n";
    echo <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    var blocked = AUT_ISK_BLOCKED;
    var sel = document.getElementById('IskSelect');
    if (!sel) return;
    blocked.forEach(function (v) {
        var o = sel.querySelector('option[value="' + v + '"]');
        if (o) o.remove();
    });
    if (blocked.indexOf(sel.value) >= 0) {           // a forbidden mode was saved
        var lite = sel.querySelector('option[value="ng-lite"]');
        sel.value = lite ? 'ng-lite' : '';
        sel.dispatchEvent(new Event('change', { bubbles: true }));
    }
});
</script>

JS;
}

/* ---- Language page (ianseo core, not editable): everyone chooses their language there; the
       update of the language packs is the administrator's (refused by aut_is_admin_only_script),
       its buttons are taken out for the others. ---- */
if ($_aut_on && !$_aut_admin && strcasecmp(aut_script_rel(), '/Language/index.php') === 0) {
    echo <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('input[onclick*="updateAllLanguages"], input[id^="lang="]').forEach(function (b) { b.remove(); });
    document.querySelectorAll('a[href*="FindLanguage"], select[name="UpdateLanguage"]').forEach(function (a) {
        var tr = a.closest('tr');
        if (tr) tr.remove();
    });
});
</script>

JS;
}

/* ---- Import page of a competition (ianseo core, not editable): warns that a competition set
       up outside this server is not guaranteed to work. The ISK Pro/Live case is reported AFTER
       the import (flash of aut_isk_enforce, "when detected"). ---- */
if ($_aut_on && strcasecmp(aut_script_rel(), '/Tournament/TournamentImport.php') === 0) {
    // A file of "Export with AUTH" imported here would lose the module's data: the way to the
    // module's import is given just under the warning.
    echo '<script>var AUT_IMPORT_WARN = ' . json_encode(aut_t('ImportWarn') . '<br><br>'
        . aut_t('XferImportNote', $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/transfer-import.php')) . ";</script>\n";
    echo <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('form[enctype="multipart/form-data"]');
    if (!form) return;
    var box = document.createElement('div');
    box.style.cssText = 'max-width:640px; margin:14px auto; text-align:left; background:#fff8e1;'
        + ' border:1px solid #e0a800; border-radius:6px; padding:12px 16px; color:#5b4300;'
        + ' font:13px Verdana,Arial,sans-serif; line-height:1.5;';
    box.innerHTML = AUT_IMPORT_WARN;
    form.parentNode.insertBefore(box, form);
});
</script>

JS;
}

/* ---- Home page of a competition (ianseo core, not editable): join the core's list of anomalies
       (licence-lib.php, read only — menu.php writes nothing), competitions not over only:
       - archers without an active licence today;
       - archers without an FFTA licence registered online: nobody checked their identity;
       - archers refused at the check-in desk (documents or equipment). ---- */
if (!$_aut_vol && strcasecmp(aut_script_rel(), '/Main.php') === 0 && intval($_SESSION['TourId'] ?? 0) > 0 && empty($_REQUEST['New'])) {
    require_once(__DIR__ . '/licence-lib.php');
    $_aut_t = intval($_SESSION['TourId']);
    $_aut_rs = safe_r_sql("SELECT ToId FROM Tournament WHERE ToId = $_aut_t AND ToWhenTo >= CURDATE()", false, true);
    $_aut_rows = array();
    if ($_aut_rs && safe_fetch($_aut_rs)) {
        $_aut_link = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/competition.php';
        $_aut_n = count(aut_lic_absent($_aut_t));
        if ($_aut_n > 0) $_aut_rows[] = array('msg' => aut_t('LicMainAnomaly'), 'count' => aut_t('LicMainCount', $_aut_n), 'link' => $_aut_link);
        $_aut_n = count(aut_lic_foreign($_aut_t));
        if ($_aut_n > 0) $_aut_rows[] = array('msg' => aut_t('ForMainAnomaly'), 'count' => aut_t('ForMainCount', $_aut_n), 'link' => $_aut_link);
        $_aut_n = aut_lic_club_moves($_aut_t);
        if ($_aut_n > 0) $_aut_rows[] = array('msg' => aut_t('ClubMainAnomaly'), 'count' => aut_t('ClubMainCount', $_aut_n), 'link' => $_aut_link);
        $_aut_n = aut_lic_desk_refused($_aut_t);
        if ($_aut_n > 0) $_aut_rows[] = array('msg' => aut_t('DeskMainAnomaly'), 'count' => aut_t('DeskMainCount', $_aut_n),
            'link' => $CFG->ROOT_DIR . 'Modules/Custom/AUTH/shop/desk/list.php?f=ko');
    }
    if ($_aut_rows) {
        echo '<script>var AUT_LIC_ANOM = ' . json_encode(array(
            'rows'  => $_aut_rows,
            'title' => get_text('Anomalies', 'Errors'),
            'after' => get_text('TourIsOris', 'Tournament'),
        ), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ";</script>\n";
        echo <<<'JS'
<script>
document.addEventListener('DOMContentLoaded', function () {
    var d = AUT_LIC_ANOM, table = null;
    // Cards since ianseo rev 127: the core's alert block, or the same one built where it goes.
    var grid = document.querySelector('.ti-wrap > .ti-grid');
    if (grid) {
        var list = document.querySelector('.ti-wrap > .ti-alert ul');
        if (!list) {
            var box = document.createElement('div'), h = document.createElement('h3');
            box.className = 'ti-alert';
            h.innerHTML = '<i class="fa fa-exclamation-triangle"></i> ';
            h.appendChild(document.createTextNode(d.title));
            list = document.createElement('ul');
            box.appendChild(h); box.appendChild(list);
            grid.parentNode.insertBefore(box, grid);
        }
        d.rows.forEach(function (x) {
            var li = document.createElement('li'), b = document.createElement('strong'), a = document.createElement('a');
            b.textContent = x.msg; a.href = x.link;
            a.innerHTML = '<i class="fa fa-link"></i> '; a.appendChild(document.createTextNode(x.count));
            li.appendChild(b); li.appendChild(document.createTextNode(' ')); li.appendChild(a);
            list.appendChild(li);
        });
        return;
    }
    // Before: the competition's table, the one holding the line "ORIS" (the banner above is a Tabella too).
    document.querySelectorAll('table.Tabella').forEach(function (t) {
        if (!table) t.querySelectorAll('th').forEach(function (th) { if (th.textContent.trim() === d.after) table = t; });
    });
    if (!table) return;
    var rows = d.rows.map(function (x) {
        var row = document.createElement('tr');
        row.className = 'Dsq text-white';
        var c1 = document.createElement('td'); c1.className = 'Bold'; c1.textContent = x.msg;
        var c2 = document.createElement('td'); c2.className = 'TargetKo';
        var a = document.createElement('a'); a.href = x.link; a.style.color = 'inherit';
        a.innerHTML = '<i class="fa fa-link mr-2"></i>'; a.appendChild(document.createTextNode(x.count));
        c2.appendChild(a); row.appendChild(c1); row.appendChild(c2);
        return row;
    });
    var dsq = table.querySelectorAll('tr.Dsq');
    if (dsq.length) {
        var ref = dsq[dsq.length - 1].nextSibling, parent = dsq[dsq.length - 1].parentNode;
        rows.forEach(function (r) { parent.insertBefore(r, ref); });
        return;
    }
    // No anomaly block yet: the core's one is built after the line "ORIS".
    var anchor = null;
    table.querySelectorAll('tr').forEach(function (tr) { var th = tr.querySelector('th'); if (th && th.textContent.trim() === d.after) anchor = tr; });
    if (!anchor) return;
    var mk = function (html, cls) { var tr = document.createElement('tr'); tr.className = cls; tr.innerHTML = html; return tr; };
    var head = mk('<td class="Center Bold" colspan="2"></td>', 'Dsq text-white'); head.firstChild.textContent = d.title;
    var nodes = [mk('<td colspan="2"></td>', 'Divider'), head].concat(rows, [mk('<td colspan="2"></td>', 'Divider')]);
    var at = anchor.nextSibling;
    nodes.forEach(function (n) { anchor.parentNode.insertBefore(n, at); });
});
</script>

JS;
    }
    unset($_aut_t, $_aut_rs, $_aut_n, $_aut_rows, $_aut_link);
}

/* ---- What's new for the organisers (news-lib.php), on the ianseo home page in place of the
       presentation block hidden above. Reads only, guarded (aut_news_ready + $force): nothing
       shows while the tables do not exist yet (created by the organiser pages). ---- */
if ($_aut_logged && !$_aut_vol && strcasecmp(aut_script_rel(), '/index.php') === 0) {
    require_once(__DIR__ . '/news-lib.php');
    if (aut_news_ready()) {
        $_aut_q = aut_imp_get() ? false : safe_r_sql("SELECT AuId FROM AuthUsers WHERE AuUsername = " . StrSafe_DB($_SESSION['AUTH_User']), false, true);
        $_aut_u = $_aut_q ? safe_fetch($_aut_q) : null;
        $_aut_who = $_aut_u ? 'U' . intval($_aut_u->AuId) : '';
        $_aut_page = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/whatsnew.php';
        $_aut_css = aut_news_assets();   // first: the box then leaves them out of the template
        $_aut_html = $_aut_who !== '' ? aut_news_box_html(aut_news_box_items('org', $_aut_who), array(
            't'    => 'aut_t',
            'go'   => function ($id) use ($_aut_page) { return $_aut_page . '?go=' . $id; },
            'post' => $_aut_page,
            'csrf' => array('aut_csrf', aut_csrf_token()),
            'all'  => $_aut_page,
        )) : '';
        // Always a way to every item, even once the box is hidden or emptied.
        $_aut_latest = array_slice(aut_news_list('org'), 0, 3);
        if ($_aut_latest) {
            $_aut_html .= '<div class="aut-news-mini"><b>' . htmlspecialchars(aut_t('NewsPageTitle')) . '</b> · ';
            $_aut_t = array();
            foreach ($_aut_latest as $_aut_n) $_aut_t[] = htmlspecialchars(aut_news_text($_aut_n)[0]);
            $_aut_html .= implode(' · ', $_aut_t) . ' — <a href="' . htmlspecialchars($_aut_page) . '">'
                . htmlspecialchars(aut_t('NewsAllLink')) . '</a></div>';
        }
        if ($_aut_html !== '') {
            // The style and the script of the box stay outside the template (a template's scripts never run).
            echo $_aut_css
                . '<style>.aut-news-mini { margin:0 0 14px; font-size:13px; } .aut-news-mini a { color:#0254a8; }</style>'
                . '<template id="aut-news-tpl">' . $_aut_html . '</template>'
                . '<script>document.addEventListener("DOMContentLoaded", function () {'
                . 'var t = document.getElementById("aut-news-tpl"), w = document.querySelector(".WhatIanseoDoes");'
                . 'if (!t || !w) return; var d = document.createElement("div"); d.id = "aut-news-home";'
                . 'd.appendChild(t.content.cloneNode(true)); w.parentNode.insertBefore(d, w);'
                . 'if (window.autNewsLayout) window.autNewsLayout(true); });</script>' . "\n";
        }
        unset($_aut_q, $_aut_u, $_aut_who, $_aut_page, $_aut_css, $_aut_html, $_aut_latest, $_aut_t, $_aut_n);
    }
}

// admin warning (ADMIN account signed in OR localhost browsing): deployed files missing or
// different from dist/ (e.g. after an update of the module/ianseo)
if ($_aut_on && $_aut_admin) {
    $_aut_w = array();
    $_aut_st = aut_dist_status();
    if (!$_aut_st['deployed'] || $_aut_st['drift']) {
        $_aut_w[] = htmlspecialchars(aut_t('WarnRedeploy')) . ' — '
            . '<a href="' . $CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/deploy.php">' . htmlspecialchars(aut_t('MenuDeploy')) . '</a>';
    }
    // A failed or missing night (backup, updates) must not go unnoticed until the day a
    // restore is needed. Read-only and guarded (aut_backup_alerts passes $force).
    require_once(__DIR__ . '/backup-lib.php');
    foreach (aut_backup_alerts() as $_aut_a) {
        $_aut_w[] = htmlspecialchars($_aut_a) . ' — <a href="' . $CFG->ROOT_DIR
            . 'Modules/Custom/AUTH/admin/config.php">' . htmlspecialchars(aut_t('MenuConfig')) . '</a>';
    }
    if ($_aut_w) {
        echo '<style>#aut-warn { position:fixed; top:30px; right:8px; z-index:99990; background:#8b1a1a;'
            . ' color:#fff; font:11px Verdana,Arial,sans-serif; border-radius:4px; padding:4px 12px;'
            . ' max-width:560px; line-height:1.5; }'
            . ' #aut-warn a { color:#ffd7d7; }</style>'
            . '<div id="aut-warn">⚠ ' . implode('<br>⚠ ', $_aut_w) . '</div>';
    }
    unset($_aut_st, $_aut_w, $_aut_a);
}

/* ---- New version of the module: a line on the ianseo home page for the administrator, with a
       link to the update page (_shared/notice-lib.php). Reads one row of Parameters; the network
       is only reached by the browser, once the page has loaded. Switched off on the update page.
       An older _shared without it shows nothing. ---- */
if (is_file(dirname(__DIR__) . '/_shared/notice-lib.php')) {
    require_once dirname(__DIR__) . '/_shared/notice-lib.php';
    if (function_exists('upd_notice_menu')) upd_notice_menu(__DIR__, isset($acl) ? $acl : array());
}
unset($_aut_on, $_aut_vol, $_aut_logged, $_aut_root, $_aut_admin, $_aut_close);
