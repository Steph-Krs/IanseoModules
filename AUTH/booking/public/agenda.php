<?php
/**
 * public/agenda.php — the archer's automatic calendar: turns on the subscription address
 * (lib/ics.php), shows how to add it (iPhone / Mac / Outlook through "webcal:", Google Calendar
 * through its own page, any other application by copying the address), changes it or turns it
 * off. The address itself is read by public/agenda-feed.php.
 *
 * Created on demand (a POST, never on display): the archer decides to have such an address. While
 * the administrator looks at the space (read only) the address is not shown.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/ics.php';

$archer = bk_require_archer();
$readonly = function_exists('bk_impersonating') && bk_impersonating();
$msg = '';
$err = '';

if (!$readonly && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $act = (string) ($_POST['act'] ?? '');
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif ($act === 'on' || $act === 'renew') {
        $archer->BaIcsKey = bk_ics_key_set($archer->BaId);
        bk_log($act === 'on' ? 'ICS_ON' : 'ICS_RENEW', $archer->BaLicence);
        $msg = bk_t($act === 'on' ? 'AgOnMsg' : 'AgRenewMsg');
    } elseif ($act === 'off') {
        bk_ics_key_off($archer->BaId);
        $archer->BaIcsKey = '';
        bk_log('ICS_OFF', $archer->BaLicence);
        $msg = bk_t('AgOffMsg');
    }
}

$key = (string) ($archer->BaIcsKey ?? '');

bk_head(bk_t('AgTitle'));
echo '<style>
#bk .ag-way { border-top:1px solid var(--bk-line2, #e3e8ee); padding:12px 0 4px; }
#bk .ag-way h2 { font-size:15px; margin:0 0 6px; }
#bk .ag-way .bk-btn { margin-top:0; }
#bk .ag-url { display:flex; gap:8px; align-items:center; }
#bk .ag-url input { flex:1 1 auto; min-width:0; font-family:monospace; font-size:12px; }
#bk .ag-manage { display:flex; flex-wrap:wrap; gap:10px; margin-top:6px; }
</style>';

$out = '<div class="bk-block" style="max-width:640px"><h1>' . bk_e(bk_t('AgTitle')) . '</h1>'
    . ($msg !== '' ? bk_msg('ok', $msg) : '') . ($err !== '' ? bk_msg('err', $err) : '')
    . '<p>' . bk_e(bk_t('AgIntro')) . '</p>';

if ($readonly) {
    $out .= bk_msg('err', bk_t('AgReadOnly'));
} elseif ($key === '') {
    $out .= '<p class="bk-hint">' . bk_e(bk_t('AgPrivacy')) . '</p>'
        . '<form method="post">' . bk_csrf_field() . '<input type="hidden" name="act" value="on">'
        . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('AgOn')) . '</button></form>';
} else {
    $feed = bk_ics_feed_url($key);
    $out .= '<div class="ag-way"><h2>' . bk_e(bk_t('AgAppleH')) . '</h2>'
        . '<a class="bk-btn bk-btn-primary" href="' . bk_e(bk_ics_webcal_url($key)) . '">' . bk_e(bk_t('AgSubscribe')) . '</a>'
        . '<p class="bk-hint">' . bk_e(bk_t('AgAppleHint')) . '</p></div>'
        . '<div class="ag-way"><h2>' . bk_e(bk_t('AgGoogleH')) . '</h2>'
        . '<a class="bk-btn" href="' . bk_e(bk_ics_google_url($key)) . '" target="_blank" rel="noopener noreferrer">' . bk_e(bk_t('AgGoogle')) . '</a>'
        . '<p class="bk-hint">' . bk_e(bk_t('AgGoogleHint')) . '</p></div>'
        . '<div class="ag-way"><h2>' . bk_e(bk_t('AgOtherH')) . '</h2>'
        . '<div class="ag-url"><input type="text" readonly value="' . bk_e($feed) . '" onfocus="this.select()" aria-label="' . bk_e(bk_t('AgOtherH')) . '">'
        . '<button type="button" class="bk-btn bk-btn-sm" data-url="' . bk_e($feed) . '" data-done="' . bk_e(bk_t('CopiedBtn')) . '"'
        . ' onclick="var b=this;navigator.clipboard.writeText(b.dataset.url).then(function(){var t=b.textContent;b.textContent=b.dataset.done;setTimeout(function(){b.textContent=t;},1500);});">'
        . bk_e(bk_t('CopyBtn')) . '</button></div>'
        . '<p class="bk-hint">' . bk_e(bk_t('AgOtherHint')) . '</p></div>'
        . '<div class="ag-way"><p class="bk-hint">' . bk_e(bk_t('AgDelay')) . '</p>'
        . '<p class="bk-hint">' . bk_e(bk_t('AgPrivacy')) . '</p></div>'
        . '<div class="ag-way"><h2>' . bk_e(bk_t('AgManageH')) . '</h2><div class="ag-manage">'
        . '<form method="post">' . bk_csrf_field() . '<input type="hidden" name="act" value="renew">'
        . '<button type="submit" class="bk-btn bk-btn-sm" data-confirm="' . bk_e(bk_t('AgRenewConfirm')) . '" onclick="return confirm(this.dataset.confirm)">'
        . bk_e(bk_t('AgRenew')) . '</button></form>'
        . '<form method="post">' . bk_csrf_field() . '<input type="hidden" name="act" value="off">'
        . '<button type="submit" class="bk-btn bk-btn-sm" data-confirm="' . bk_e(bk_t('AgOffConfirm')) . '" onclick="return confirm(this.dataset.confirm)">'
        . bk_e(bk_t('AgOff')) . '</button></form>'
        . '</div><p class="bk-hint">' . bk_e(bk_t('AgRenewHint')) . '</p></div>';
}
$out .= '<p class="bk-alt"><a href="' . bk_e(bk_public_url('registrations.php')) . '">' . bk_e(bk_t('NavMyRegs')) . '</a></p></div>';
echo $out;
bk_foot();
