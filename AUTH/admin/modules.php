<?php
/**
 * admin/modules.php — which of the other modules are switched on, on this server.
 *
 * A module switched off keeps its files, settings and tables: only its menus, its pages (gate.php)
 * and its scheduled tasks stop, and everything comes back when it is switched on again. The list is
 * kept in modules-off.local.json (modules-lib.php).
 *
 * The line of SYNCHRO_FFTA also holds the option "competitions created only through it" (lib.php:
 * aut_sfa_guard, aut_can_use_code), kept in the core's Parameters table, key SfaCreateOnly.
 *
 * Under the list, ISK Pro is opened to every organiser of the server or to none (isk-lib.php).
 *
 * Same guard as the update pages: AclRoot, plus the server administrator view when an account
 * is signed in.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
require_once(dirname(__DIR__) . '/adm-lib.php');
require_once(dirname(__DIR__) . '/modules-lib.php');
require_once(dirname(__DIR__, 2) . '/_shared/update-lib.php');

upd_admin_guard();

$modules = aut_modules_list();
$err = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!aut_csrf_check()) {
        $err = aut_t('LoginSessionExpired');
    } else {
        $shown = array_map('strval', (array) ($_POST['shown'] ?? array()));
        $on = array_map('strval', (array) ($_POST['on'] ?? array()));
        $off = $changed = array();
        foreach ($modules as $name => $m) {
            // A module installed since the page was displayed keeps its state.
            $now = in_array($name, $shown, true) ? !in_array($name, $on, true) : $m['off'];
            if ($now) $off[] = $name;
            if ($now !== $m['off']) $changed[] = $name . ' ' . ($now ? 'off' : 'on');
        }
        if (!aut_modules_off_save($off)) {
            $err = aut_t('ModErrList', aut_modules_off_file());
        } else {
            $who = (string) ($_SESSION['AUTH_User'] ?? '');
            foreach ($changed as $c) aut_log('MODULES_SET', mb_substr($c . ' ' . $who, 0, 64));
            if (!empty($_POST['create_shown'])) {
                $only = !empty($_POST['create_only']) ? '1' : '0';
                if ($only !== (GetParameter('SfaCreateOnly', false, '') === '1' ? '1' : '0')) {
                    SetParameter('SfaCreateOnly', $only);
                    aut_log('SFA_ONLY_SET', $who . ' ' . ($only === '1' ? 'on' : 'off'));
                }
            }
            $pro = !empty($_POST['isk_pro']);
            $done = empty($_POST['isk_shown']) || $pro === aut_isk_pro_open() || aut_isk_pro_set($pro);
            CD_redirect($CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/modules.php?' . ($done ? 'ok=1' : 'isk_err=1'));
            die();
        }
    }
}

$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };

$PAGE_TITLE = aut_t('MenuModules');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
echo aut_adm_open_plain('admin/modules.php');

// Colours from the core's variables (colors.css): the THEME module's dark mode follows them.
echo '<style>
#aut-mod { max-width:980px; }
#aut-mod .msg { padding:9px 13px; border-radius:6px; margin:0 0 12px; }
#aut-mod .ok { background:var(--light-green, #d2f4cd); color:var(--dark-green, #04700a); font-weight:bold; }
#aut-mod .err { background:var(--light-red, #FFA0A0); color:var(--dark-red, #E00000); font-weight:bold; }
#aut-mod .warn { border:1px solid #e0a800; }
#aut-mod pre { overflow:auto; margin:8px 0 0; font-size:12px; }
#aut-mod table.Tabella td { padding:6px 8px; vertical-align:top; }
#aut-mod td.c { text-align:center; white-space:nowrap; }
#aut-mod p { margin:4px 0 8px; font-size:14px; }
#aut-mod small { color:var(--text-muted, #868e96); }
#aut-mod tr.off b { color:var(--text-muted, #868e96); }
#aut-mod .opt { margin:8px 0 2px; }
#aut-mod .opt label { font-weight:bold; }
</style>' . "\n";

$out = '<div id="aut-mod">';
if (isset($_GET['ok']) && $err === '') $out .= '<div class="msg ok">' . $e(aut_t('SfaSaved')) . '</div>';
if (isset($_GET['isk_err']) && $err === '') $err = aut_t('IskProErr', aut_gate_file());
if ($err !== '') $out .= '<div class="msg err">' . $e($err) . '</div>';
if (aut_gate_needed() && !aut_gate_ready()) {
    $out .= '<div class="msg warn">' . $e(aut_t(aut_modules_off() ? 'ModErrGate' : 'HlIskPro', aut_gate_file())) . '<pre>' . $e(aut_gate_block()) . '</pre></div>';
}
$out .= '<form method="post" action="" id="aut-mod-form">' . aut_csrf_field()
    . '<table class="Tabella"><tr><th class="Title" colspan="4">' . $e(aut_t('MenuModules')) . '</th></tr>'
    . '<tr><td colspan="4"><p>' . $e(aut_t('ModLead')) . '</p><p>' . $e(aut_t('ModKept')) . '</p></td></tr>'
    . '<tr><th>' . $e(aut_t('ModOn')) . '</th><th>' . $e(aut_t('ModModule')) . '</th><th>' . $e(aut_t('ModVersion')) . '</th><th>' . $e(aut_t('ModState')) . '</th></tr>';
foreach ($modules as $name => $m) {
    $url = $CFG->ROOT_DIR . 'Modules/Custom/' . rawurlencode($name) . '/admin/update.php';
    $option = '';
    if ($name === 'SYNCHRO_FFTA' && aut_sfa_present()) {
        $option = '<div class="opt"><input type="hidden" name="create_shown" value="1">'
            . '<label><input type="checkbox" name="create_only" value="1"' . (aut_sfa_create_only() ? ' checked' : '') . '> ' . $e(aut_t('SfaBox')) . '</label><br>'
            . '<small>' . $e(aut_t('SfaNew')) . ' ' . $e(aut_t('SfaAdminKeeps')) . ' ' . $e(aut_t('SfaImport')) . ' ' . $e(aut_t('SfaUninstalled')) . '</small></div>';
    }
    $out .= '<tr' . ($m['off'] ? ' class="off"' : '') . '><td class="c"><input type="hidden" name="shown[]" value="' . $e($name) . '">'
        . '<input type="checkbox" name="on[]" id="aut-mod-' . $e($name) . '" value="' . $e($name) . '"' . ($m['off'] ? '' : ' checked') . '></td>'
        . '<td><label for="aut-mod-' . $e($name) . '"><b>' . $e($m['name']) . '</b>' . ($m['name'] !== $name ? ' <small>' . $e($name) . '</small>' : '') . '</label>'
        . ($m['text'] !== '' ? '<br>' . $e($m['text']) : '') . $option . '</td>'
        . '<td class="c">' . $e($m['version']) . '</td>'
        . '<td class="c">' . $e(aut_t($m['off'] ? 'ModIsOff' : 'ModIsOn'))
        . ($m['off'] && $m['update'] ? '<br><a href="' . $e($url) . '">' . $e(aut_t('MenuUpdate')) . '</a>' : '') . '</td></tr>';
}
if (!$modules) $out .= '<tr><td colspan="4">' . $e(aut_t('ModNone')) . '</td></tr>';
$out .= '</table><br><table class="Tabella"><tr><th class="Title">' . $e(aut_t('IskProTitle')) . '</th></tr>'
    . '<tr><td><input type="hidden" name="isk_shown" value="1"><div class="opt">'
    . '<label><input type="checkbox" name="isk_pro" value="1"' . (aut_isk_pro_open() ? ' checked' : '') . '> ' . $e(aut_t('IskProBox')) . '</label><br>'
    . '<small>' . $e(aut_t('IskProInfo')) . '</small></div></td></tr></table></form>' . aut_adm_save('aut-mod-form') . '</div>';
echo $out;

echo aut_adm_close();
include('Common/Templates/tail.php');
