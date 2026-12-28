<?php
/**
 * admin/assistants.php — the assistants' service of the server: switched on or off, to whom, on which
 * address; every connection in use; the administrator's own bulletin (one colour by theme) for a
 * widget of their phone. No assistant ever reads the administrator's account nor the state of the server.
 *
 * Off until the administrator says otherwise. Switching it off cuts every connection at once.
 * Settings in mcp/lib/conf.php. Same guard as the other administration pages.
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
require_once(dirname(__DIR__) . '/adm-lib.php');
require_once(dirname(__DIR__) . '/mcp/lib/page.php');
require_once(dirname(__DIR__) . '/mcp/lib/people.php');
require_once(dirname(__DIR__) . '/mcp/lib/state.php');
require_once(dirname(__DIR__, 2) . '/_shared/update-lib.php');

upd_admin_guard();
mcp_schema();

$ok = $err = $newKey = '';
$me = mcp_signed('adm');
$here = 'Modules/Custom/AUTH/admin/assistants.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $act = (string) ($_POST['mcp_act'] ?? '');
    if (!aut_csrf_check()) {
        $err = aut_t('LoginSessionExpired');
    } elseif ($act === 'settings') {
        $was = mcp_conf();
        $new = array('on' => !empty($_POST['on']), 'host' => mb_strtolower(trim((string) ($_POST['host'] ?? ''))), 'root' => $CFG->ROOT_DIR,
            'archers' => !empty($_POST['archers']), 'organisers' => !empty($_POST['organisers']), 'results' => !empty($_POST['results']), 'org_mfa' => !empty($_POST['org_mfa']));
        if ($new['on'] && !mcp_host_ok($new['host'])) {
            $err = mcp_t('AdHostBad');
        } elseif (@file_put_contents(MCP_CONF, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
            $err = mcp_t('AdWriteErr', MCP_CONF);
        } else {
            if ($was['on'] && !$new['on']) mcp_revoke_all();
            if ($was['on'] !== $new['on']) mcp_log($new['on'] ? 'MCP_ON' : 'MCP_OFF', (string) ($_SESSION['AUTH_User'] ?? ''));
            CD_redirect($CFG->ROOT_DIR . $here . '?ok=1');
            die();
        }
    } elseif ($act === 'all') {
        mcp_revoke_all();
        mcp_log('MCP_REVOKE', 'all ' . ($_SESSION['AUTH_User'] ?? ''));
        $ok = mcp_t('AdAllCut');
    } elseif ($act === 'cutany') {
        if (mcp_revoke($_POST['id'] ?? 0)) { mcp_log('MCP_REVOKE', '#' . intval($_POST['id']) . ' ' . ($_SESSION['AUTH_User'] ?? '')); $ok = mcp_t('PgCutDone'); }
    } elseif ($act === 'again' && $me) {
        $_SESSION['AUT_NEXT'] = array('page' => 'admin/assistants.php', 'at' => time());
        CD_redirect($CFG->ROOT_DIR . 'Modules/Custom/AUTH/login.php?p=org');
        die();
    } elseif ($act === 'key' && $me) {
        if ($me['why'] !== '') $err = mcp_t($me['why'], mcp_conf()['host']);
        else {
            $newKey = mcp_key_new($me['id']);
            mcp_log('MCP_KEY', 'adm:' . $me['id']);
        }
    }
}

$conf = mcp_conf(true);
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
$box = function ($name, $on, $label, $help = '') use ($e) {
    return '<label class="opt"><input type="checkbox" name="' . $name . '" value="1"' . ($on ? ' checked' : '') . '> ' . $e($label) . '</label>'
        . ($help !== '' ? '<small>' . $e($help) . '</small>' : '');
};
$head = function ($t) use ($e) { return '<table class="Tabella"><tr><th class="Title">' . $e($t) . '</th></tr><tr><td class="in">'; };

$PAGE_TITLE = aut_t('MenuAssistantsAdmin');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
$out = aut_adm_open_plain('admin/assistants.php') . '<style>
#aut-mcp { max-width:980px; } #aut-mcp td.in { padding:10px 14px; font-size:14px; } #aut-mcp label.opt { display:block; margin:8px 0 1px; font-weight:bold; }
#aut-mcp small { color:var(--text-muted, #868e96); display:block; margin-left:24px; } #aut-mcp input[type=text] { width:320px; max-width:100%; padding:5px; }
#aut-mcp .msg { padding:9px 13px; border-radius:6px; margin:0 0 12px; } #aut-mcp .ok { background:var(--light-green, #d2f4cd); color:var(--dark-green, #04700a); }
#aut-mcp .err { background:var(--light-red, #FFA0A0); color:var(--dark-red, #E00000); } #aut-mcp .warn { border:1px solid #e0a800; }
#aut-mcp pre { overflow:auto; margin:8px 0; font-size:12px; white-space:pre-wrap; overflow-wrap:anywhere; } #aut-mcp table.list td, #aut-mcp table.list th { padding:5px 8px; }
#aut-mcp .dot { display:inline-block; width:11px; height:11px; border-radius:50%; margin-right:7px; vertical-align:-1px; }
</style><div id="aut-mcp">';
if (isset($_GET['ok']) && $err === '') $ok = mcp_t('AdSaved');
if ($ok !== '') $out .= '<div class="msg ok">' . $e($ok) . '</div>';
if ($err !== '') $out .= '<div class="msg err">' . $e($err) . '</div>';

/* ---- What is missing on the server ---- */
foreach ($conf['on'] ? mcp_state_problems() : array() as $p) {
    $out .= '<div class="msg warn">' . $e($p['text']) . ($p['fix'] !== '' ? '<pre>' . $e($p['fix']) . '</pre>' : '') . '</div>';
}

$waiting = $conf['on'] ? mcp_state_waiting() : array();
if ($waiting) $out .= '<p><small>' . $e(mcp_t('AdWaiting', implode(', ', $waiting))) . '</small></p>';

/* ---- Settings ---- */
// bytes: ASCII host name
$guess = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
$out .= '<form method="post" id="aut-mcp-form">' . aut_csrf_field() . '<input type="hidden" name="mcp_act" value="settings">' . $head(mcp_t('AdTitle'))
    . '<p>' . $e(mcp_t('AdIntro')) . '</p>' . $box('on', $conf['on'], mcp_t('AdOn'), mcp_t('AdOnHelp'))
    . '<label class="opt">' . $e(mcp_t('AdHost')) . ' <input type="text" name="host" value="' . $e($conf['host'] !== '' ? $conf['host'] : (mcp_host_ok($guess) ? $guess : '')) . '" placeholder="example.org"></label><small>' . $e(mcp_t('AdHostHelp')) . '</small>'
    . $box('archers', $conf['archers'], mcp_t('AdArchers'), mcp_t('AdArchersHelp'))
    . $box('organisers', $conf['organisers'], mcp_t('AdOrganisers'), mcp_t('AdOrganisersHelp'))
    . $box('org_mfa', $conf['org_mfa'], mcp_t('AdMfa'), mcp_t('AdMfaHelp'))
    . $box('results', $conf['results'], mcp_t('AdResults'), mcp_t('AdResultsHelp'))
    . '</td></tr></table></form>' . aut_adm_save('aut-mcp-form') . '<br>';

if ($conf['on']) {
    /* ---- Health bulletin, for the administrator alone ---- */
    require_once dirname(__DIR__) . '/mcp/lib/bulletin.php';
    mcp_bulletin_fresh();
    static $dot = array('green' => '#2e9e44', 'orange' => '#f08c00', 'red' => '#d6293e');
    $out .= $head(mcp_t('AdHealth')) . '<p>' . $e(mcp_t('AdHealthIntro')) . '</p><p>';
    foreach (mcp_bulletin()['themes'] as $t) {
        $out .= '<span style="white-space:nowrap;margin-right:18px"><span class="dot" data-thm="keep" style="background:' . $dot[$t['colour']] . '"></span>'
            . $e($t['name'] . ' — ' . mcp_t('Colour_' . $t['colour'])) . '</span> ';
    }
    $out .= '</p>';
    if ($me) {
        if ($newKey !== '') {
            $url = mcp_page('bulletin.php');
            $out .= '<div class="msg ok">' . $e(mcp_t('AdKeyNew')) . '<pre>' . $e($url . "\nAuthorization: Bearer " . $newKey) . '</pre>' . $e(mcp_t('AdKeyUrl'))
                . '<pre>' . $e($url . '?k=' . $newKey) . '</pre></div>';
        }
        $keys = mcp_list('key', $me['id']);
        foreach ($keys as $k) {
            $out .= '<form method="post">' . aut_csrf_field() . '<input type="hidden" name="mcp_act" value="cutany"><input type="hidden" name="id" value="' . intval($k->MgId) . '">'
                . $e(mcp_t('AdKeyOn', array('from' => aut_job_when($k->MgCreated, 'd/m/Y'), 'to' => aut_job_when($k->MgUntil, 'd/m/Y'),
                    'last' => $k->MgLastUse ? aut_job_when($k->MgLastUse) : '—'))) . ' <button type="submit">' . $e(mcp_t('PgCut')) . '</button></form>';
        }
        $act = $me['why'] === 'WhyFresh' || $me['why'] === 'WhyMfa' ? 'again' : 'key';
        $out .= '<form method="post">' . aut_csrf_field() . '<input type="hidden" name="mcp_act" value="' . $act . '"><p>'
            . ($act === 'again' ? $e(mcp_t($me['why'], $conf['host'])) . ' ' : '') . '<button type="submit">' . $e(mcp_t($act === 'again' ? 'PgAgain' : ($keys ? 'AdKeyRenew' : 'AdKeyMake'))) . '</button></p></form>';
    }
    $out .= '</td></tr></table><br>';

    /* ---- Every connection ---- */
    $list = mcp_list();
    $out .= $head(mcp_t('AdList')) . '<table class="Tabella list"><tr><th>' . $e(mcp_t('AdWho')) . '</th><th>' . $e(mcp_t('AdAssistant')) . '</th><th>' . $e(mcp_t('AdSince'))
        . '</th><th>' . $e(mcp_t('AdLast')) . '</th><th>' . $e(mcp_t('AdReads')) . '</th><th></th></tr>';
    foreach (array_slice($list, 0, 200) as $g) {
        $out .= '<tr><td>' . $e(mcp_state_owner($g)) . '</td><td>' . $e($g->MgSpace === 'key' ? mcp_t('AdKeyWord') : (mcp_clients()[$g->MgClient]['name'] ?? $g->MgClient)) . '</td><td>'
            . $e(aut_job_when($g->MgCreated, 'd/m/Y')) . '</td><td>' . $e($g->MgLastUse ? aut_job_when($g->MgLastUse) : '—') . '</td><td>' . intval($g->MgCalls)
            . '</td><td><form method="post" style="margin:0">' . aut_csrf_field() . '<input type="hidden" name="mcp_act" value="cutany"><input type="hidden" name="id" value="' . intval($g->MgId) . '">'
            . '<button type="submit">' . $e(mcp_t('PgCut')) . '</button></form></td></tr>';
    }
    if (!$list) $out .= '<tr><td colspan="6">' . $e(mcp_t('PgNone')) . '</td></tr>';
    $out .= '</table>';
    if ($list) $out .= '<form method="post">' . aut_csrf_field() . '<input type="hidden" name="mcp_act" value="all"><p><button type="submit">' . $e(mcp_t('AdCutAll')) . '</button></p></form>';
    $unknown = (string) (json_decode((string) GetParameter('AutMcpUnknown', false, ''), true)['who'] ?? '');
    if ($unknown !== '') $out .= '<p><small>' . $e(mcp_t('AdUnknown', $unknown)) . '</small></p>';
    $out .= '</td></tr></table>';
}
echo $out . '</div>' . aut_adm_close();
include('Common/Templates/tail.php');
