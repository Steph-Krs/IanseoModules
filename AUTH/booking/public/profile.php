<?php
/**
 * public/profile.php — "My profile", for every account.
 *
 * - Identity. An archer WITHOUT an FFTA licence (lib/other.php) edits it here: the club, unless
 *   taken from a federation file; names, sex, birth year and country when they were typed (an
 *   identity taken from World Archery or from a federation file stays as it is; a file's is
 *   refreshed each night); and the password. An FFTA licensee only reads it: it is the
 *   federation's.
 * - Default bow (lib/delegates.php): the registration form starts on it, for the archer and for
 *   whoever registers them.
 * - Shooting on my target (BaWishOpen): archers of other clubs may ask for the same target as the
 *   archer in the registration form (their own club always may), when the organiser offers it.
 * - Who may register me (lib/delegates.php): licences of any club the archer allows; the list of
 *   those who allow the archer is shown below.
 * - World Archery: the athlete linked for the statistics (lib/wahistory.php), or the search to link
 *   one — the search and the pick are those of stats-wa.php, which comes back here.
 *
 * Blocks are written once, in the phone order; a script deals them into two or three columns on
 * a wider screen (bk_profile_layout), the order of each column being the user's choice.
 * POST, CSRF on each; nothing is written during an administrator's observation.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/other.php';
require_once dirname(__DIR__) . '/lib/delegates.php';
require_once dirname(__DIR__) . '/lib/wahistory.php';

$archer = bk_require_archer();
bk_schema();
$isOther = ($archer->BaKind ?? 'FFTA') === 'OTHER';
$lic = bk_clean_licence($archer->BaLicence);

$readonly = function_exists('bk_impersonating') && bk_impersonating();
$fromWa = $isOther && $archer->BaSource === 'wa';
$fromFed = $isOther && $archer->BaSource === 'fed';
$locked = $fromWa || $fromFed;
$ok = ''; $err = '';

if (!$readonly && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } elseif ($action === 'bow') {
        bk_default_bow_set($archer->BaId, (string) ($_POST['bow'] ?? ''));
        bk_redirect('profile.php?ok=bow');
    } elseif ($action === 'wish_open') {
        bk_wish_open_set($archer->BaId, !empty($_POST['open']));
        bk_redirect('profile.php?ok=wo#bk-wo');
    } elseif ($action === 'dlg_add') {
        if (bk_too_many(array('DLG_ADD'), 30, $lic)) {
            $err = bk_t('TooManyTries');
        } else {
            $why = bk_delegate_add($lic, (string) ($_POST['licence'] ?? ''));
            bk_log('DLG_ADD', $lic);
            if ($why === '') bk_redirect('profile.php?ok=dlg#bk-dlg');
            $err = bk_t($why, BK_DELEGATES_MAX);
        }
    } elseif ($action === 'dlg_del') {
        bk_delegate_remove($lic, (string) ($_POST['licence'] ?? ''));
        bk_log('DLG_DEL', $lic);
        bk_redirect('profile.php?ok=dlgdel#bk-dlg');
    } elseif ($isOther && $action === 'password') {
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['password'] ?? '');
        if (bk_too_many(array('PWD_FAIL'), BK_MAX_LOGIN_FAIL, $archer->BaLicence)) {
            $err = bk_t('TooManyTries');
        } elseif (!password_verify($cur, $archer->BaPassword)) {
            bk_log('PWD_FAIL', $archer->BaLicence);
            $err = bk_t('OtPwdCurrentBad');
        } elseif (mb_strlen($new) < 8) {
            $err = bk_t('OtPwdShort');
        } elseif ($new !== (string) ($_POST['password2'] ?? '')) {
            $err = bk_t('OtPwdDiffer');
        } else {
            safe_w_sql("UPDATE BookingArchers SET BaPassword = " . StrSafe_DB(password_hash($new, PASSWORD_DEFAULT))
                . " WHERE BaId = " . intval($archer->BaId) . " AND BaKind = 'OTHER'");
            // The other signed-in devices are closed: the old password no longer opens anything.
            safe_w_sql("DELETE FROM BookingSessions WHERE BkArcher = " . intval($archer->BaId)
                . " AND BkTokenHash <> " . StrSafe_DB(bk_current_token_hash()));
            bk_assistants_cut($archer->BaId);
            bk_log('PWD_CHANGE', $archer->BaLicence);
            $ok = bk_t('OtPwdChanged');
        }
    } elseif ($isOther && $action === 'profile' && !$fromFed) {
        $in = array(
            'club'    => trim((string) ($_POST['club'] ?? '')),
            'family'  => $locked ? $archer->BaFamilyName : trim((string) ($_POST['family'] ?? '')),
            'given'   => $locked ? $archer->BaName : trim((string) ($_POST['given'] ?? '')),
            'sex'     => $locked ? intval($archer->BaSex) : (intval($_POST['sex'] ?? 0) ? 1 : 0),
            'year'    => $locked ? intval($archer->BaBirthYear) : intval($_POST['year'] ?? 0),
            'country' => $locked ? $archer->BaCountry : (string) ($_POST['country'] ?? ''),
        );
        $err = bk_other_validate($in, false);
        if ($err === '' && !$locked) {
            $dup = bk_other_duplicate($in + array('licence' => '', 'wa' => 0), $archer->BaId);
            if ($dup !== '') $err = bk_other_dup_message($dup);
        }
        if ($err === '') {
            bk_other_update($archer, $in);
            $archer = bk_get_archer($archer->BaId);
            $ok = bk_t('OtSaved');
        }
    }
}
$oks = array('bow' => 'PrBowSaved', 'wo' => 'WoSaved', 'dlg' => 'DlgAdded', 'dlgdel' => 'DlgRemoved', 'link' => 'WhOkLink', 'refresh' => 'WhOkRefresh');
foreach (array('ok', 'wa') as $q) {
    $v = is_string($_GET[$q] ?? null) ? $_GET[$q] : '';
    if ($ok === '' && isset($oks[$v])) $ok = bk_t($oks[$v]);
}

$form = function ($action, $inner) {
    return '<form method="post" action="">' . bk_csrf_field() . '<input type="hidden" name="action" value="' . bk_e($action) . '">' . $inner . '</form>';
};

bk_head(bk_t('OtProfileTitle'));
$out = '<div class="bk-other bk-profile"><h1>' . bk_e(bk_t('OtProfileTitle')) . '</h1>'
    . ($ok !== '' ? bk_msg('ok', $ok) : '') . ($err !== '' ? bk_msg('err', $err) : '')
    . '<div class="bk-pgrid" id="bk-pgrid">';

// ---- Identity ----
if ($isOther) {
    $dis = ($locked || $readonly) ? ' disabled' : '';
    list($yFrom, $yTo) = bk_other_year_range();
    $opt = '';
    foreach (bk_other_countries() as $k => $v) $opt .= '<option value="' . bk_e($k) . '"' . ($archer->BaCountry === $k ? ' selected' : '') . '>' . bk_e($v) . '</option>';
    $out .= '<section class="bk-block" id="bk-id"><h2>' . bk_e(bk_t('PrIdentity')) . '</h2>'
        . '<p class="bk-hint">' . bk_e(bk_t('OtProfileLicence', $archer->BaLicence)) . '</p>'
        . ($fromFed ? '<p class="bk-hint">' . bk_e(bk_t('OtProfileFromFed')) . '</p>' : '')
        . ($fromWa ? '<p class="bk-hint">' . bk_e(bk_t('OtProfileFromWa')) . ' <a href="'
            . bk_e(bk_wa_profile_url($archer->BaWaId, $archer->BaName, $archer->BaFamilyName)) . '" target="_blank" rel="noopener noreferrer">'
            . bk_e(bk_t('OtWaPage')) . ' ↗</a></p>' : '')
        . $form('profile',
            '<label for="family">' . bk_e(bk_t('OtFamily')) . '</label><input type="text" id="family" name="family" value="' . bk_e($archer->BaFamilyName) . '" maxlength="60"' . $dis . '>'
            . '<label for="given">' . bk_e(bk_t('OtGiven')) . '</label><input type="text" id="given" name="given" value="' . bk_e($archer->BaName) . '" maxlength="30"' . $dis . '>'
            . '<label for="sex">' . bk_e(bk_t('OtSex')) . '</label><select id="sex" name="sex"' . $dis . '>'
            . '<option value="0"' . (!intval($archer->BaSex) ? ' selected' : '') . '>' . bk_e(bk_t('OtMan')) . '</option>'
            . '<option value="1"' . (intval($archer->BaSex) ? ' selected' : '') . '>' . bk_e(bk_t('OtWoman')) . '</option></select>'
            . '<label for="year">' . bk_e(bk_t('OtYear')) . '</label><input type="number" id="year" name="year" value="' . intval($archer->BaBirthYear) . '" min="' . $yFrom . '" max="' . $yTo . '"' . $dis . '>'
            . '<label for="country">' . bk_e(bk_t('OtCountry')) . '</label><select id="country" name="country"' . $dis . '>' . $opt . '</select>'
            . '<label for="club">' . bk_e(bk_t('OtClub')) . '</label><input type="text" id="club" name="club" value="' . bk_e($archer->BaClubName) . '" maxlength="80" required' . ($readonly || $fromFed ? ' disabled' : '') . '>'
            . ($readonly || $fromFed ? '' : '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('OtSave')) . '</button>'))
        . '</section>';
} else {
    // The federation's identity, read only: licence, name, club.
    $lue = bk_lookup_licence($lic);
    $out .= '<section class="bk-block" id="bk-id"><h2>' . bk_e(bk_t('PrIdentity')) . '</h2><div class="bk-idcard">'
        . '<p>' . bk_e($archer->BaLicence) . '</p>'
        . '<p><b>' . bk_e(trim(mb_strtoupper((string) $archer->BaFamilyName, 'UTF-8') . ' ' . bk_name_title($archer->BaName))) . '</b></p>'
        . '<p>' . bk_e($lue ? trim($lue->LueCoDescr . ' - ' . $lue->LueCountry, ' -') : (string) $archer->BaClubCode) . '</p></div>'
        . '<p class="bk-hint">' . bk_e(bk_t('PrIdentityFfta')) . '</p></section>';
}

// ---- Default bow ----
$bow = bk_default_bow($lic);
$bowOpts = '<option value="">' . bk_e(bk_t('PrBowNone')) . '</option>';
foreach (bk_bow_kinds() as $k => $key) $bowOpts .= '<option value="' . bk_e($k) . '"' . ($bow === $k ? ' selected' : '') . '>' . bk_e(bk_t($key)) . '</option>';
$out .= '<section class="bk-block" id="bk-bow"><h2>' . bk_e(bk_t('PrBowTitle')) . '</h2>'
    . '<p class="bk-hint">' . bk_e(bk_t('PrBowHint')) . '</p>'
    . $form('bow', '<label for="bow">' . bk_e(bk_t('PrBowLabel')) . '</label><select id="bow" name="bow"' . ($readonly ? ' disabled' : '') . '>' . $bowOpts . '</select>'
        . ($readonly ? '' : '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('OtSave')) . '</button>'))
    . '</section>';

// ---- Shooting on my target ----
$out .= '<section class="bk-block" id="bk-wo"><h2>' . bk_e(bk_t('WoTitle')) . '</h2>'
    . $form('wish_open', '<label class="bk-check"><input type="checkbox" name="open" value="1"'
        . (bk_wish_open($archer->BaId) ? ' checked' : '') . ($readonly ? ' disabled' : '') . '> ' . bk_e(bk_t('WoLabel')) . '</label>'
        . '<p class="bk-hint">' . bk_e(bk_t('WoHint')) . '</p>'
        . ($readonly ? '' : '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('OtSave')) . '</button>'))
    . '</section>';

// ---- Who may register me ----
$dlg = bk_delegates_of($lic);
$out .= '<section class="bk-block" id="bk-dlg"><h2>' . bk_e(bk_t('DlgTitle')) . '</h2>'
    . '<p class="bk-hint">' . bk_e(bk_t('DlgHint')) . '</p>';
if ($dlg) {
    $out .= '<ul class="bk-dlg-list">';
    foreach ($dlg as $l => $name) {
        $out .= '<li><span>' . bk_e($name !== '' ? $name . ' (' . $l . ')' : $l) . '</span>'
            . ($readonly ? '' : '<form method="post" action="" data-confirm="' . bk_e(bk_t('DlgRemoveConfirm', $name !== '' ? $name : $l)) . '" onsubmit="return confirm(this.dataset.confirm)">'
                . bk_csrf_field() . '<input type="hidden" name="action" value="dlg_del"><input type="hidden" name="licence" value="' . bk_e($l) . '">'
                . '<button type="submit" class="bk-btn bk-btn-sm bk-btn-danger">' . bk_e(bk_t('DlgRemove')) . '</button></form>')
            . '</li>';
    }
    $out .= '</ul>';
} else {
    $out .= '<p class="bk-empty">' . bk_e(bk_t('DlgNone')) . '</p>';
}
if (!$readonly && count($dlg) < BK_DELEGATES_MAX) {
    $out .= $form('dlg_add', '<label for="dlglic">' . bk_e(bk_t('LicenceNumber')) . '</label><div class="bk-dlg-add">'
        . '<input type="text" id="dlglic" name="licence" maxlength="25" autocomplete="off" required placeholder="' . bk_e(bk_t('ExampleX', '0123456A')) . '">'
        . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('DlgAdd')) . '</button></div>');
}
$by = bk_delegators_of($lic);
if ($by) {
    $out .= '<h3>' . bk_e(bk_t('DlgByTitle')) . '</h3><p class="bk-hint">' . bk_e(bk_t('DlgByHint')) . '</p><ul class="bk-dlg-list">';
    foreach ($by as $l => $name) $out .= '<li><span>' . bk_e($name . ' (' . $l . ')') . '</span></li>';
    $out .= '</ul>';
}
$out .= '</section>';

// ---- World Archery ----
$wa = bk_wh_link_id($lic);
$out .= '<section class="bk-block" id="bk-wa"><h2>' . bk_e(bk_t('PrWaTitle')) . '</h2>';
if ($wa) {
    $parts = explode(' ', $wa['name'], 2);
    $out .= '<p>' . bk_t('PrWaLinked', array('id' => intval($wa['id']), 'name' => bk_e($wa['name']), 'noc' => bk_e($wa['noc']))) . '</p>'
        . '<p class="bk-actions"><a class="bk-btn" href="' . bk_e(bk_wa_profile_url($wa['id'], $parts[1] ?? '', $parts[0])) . '" target="_blank" rel="noopener noreferrer">'
        . bk_e(bk_t('OtWaPage')) . ' ↗</a> <a class="bk-btn" href="' . bk_e(bk_public_url('stats-wa.php')) . '">' . bk_e(bk_t('PrWaManage')) . '</a></p>';
} elseif (intval($archer->BaWaId ?? 0) > 0) {
    // Account made from a World Archery profile: that athlete only (stats-wa.php reads them).
    $out .= '<p>' . bk_e(bk_t('WhOwnWa', intval($archer->BaWaId))) . '</p>'
        . ($readonly ? '' : '<form method="post" action="' . bk_e(bk_public_url('stats-wa.php')) . '">' . bk_csrf_field()
            . '<input type="hidden" name="action" value="link"><input type="hidden" name="back" value="profile">'
            . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('WhReadMine')) . '</button></form>');
} else {
    $name = trim($archer->BaFamilyName . ' ' . $archer->BaName);
    $opts = '<option value="">' . bk_e(bk_t('WhAllCountries')) . '</option><option value="FRA">' . bk_e(bk_t('WhFrance')) . '</option>';
    foreach (bk_other_countries() as $code => $label) $opts .= '<option value="' . bk_e($code) . '">' . bk_e($label) . '</option>';
    $out .= '<p class="bk-hint">' . bk_e(bk_t('PrWaHint')) . '</p>'
        . ($readonly ? '' : '<form method="post" action="' . bk_e(bk_public_url('stats-wa.php')) . '">' . bk_csrf_field()
            . '<input type="hidden" name="action" value="search"><input type="hidden" name="back" value="profile">'
            . '<label for="waname">' . bk_e(bk_t('WhName')) . '</label><input type="text" id="waname" name="name" maxlength="80" required value="' . bk_e($name) . '">'
            . '<label for="wanoc">' . bk_e(bk_t('WhCountry')) . '</label><select id="wanoc" name="noc">' . $opts . '</select>'
            . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('WhSearch')) . '</button></form>');
}
$out .= '</section>';

// ---- Password (archer without an FFTA licence) and deletion ----
if ($isOther && !$readonly) {
    $out .= '<section class="bk-block" id="bk-pwd"><h2>' . bk_e(bk_t('OtPwdTitle')) . '</h2>' . $form('password',
        '<label for="current">' . bk_e(bk_t('OtPwdCurrent')) . '</label><input type="password" id="current" name="current" autocomplete="current-password" required>'
        . '<label for="password">' . bk_e(bk_t('OtPassword')) . '</label><input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>'
        . '<label for="password2">' . bk_e(bk_t('OtPassword2')) . '</label><input type="password" id="password2" name="password2" autocomplete="new-password" minlength="8" required>'
        . '<button type="submit" class="bk-btn">' . bk_e(bk_t('OtPwdChange')) . '</button>') . '</section>';
}
$out .= '</div>' . bk_profile_layout()
    . ($isOther ? '<p class="bk-hint" style="margin-top:20px">' . bk_e(bk_t('OtKeepNote')) . '</p>' : '')
    . '<p><a class="bk-btn bk-btn-danger" href="' . bk_e(bk_public_url('delete-account.php')) . '">' . bk_e(bk_t('DelTitle')) . '</a></p></div>';
echo $out;
bk_foot();

/**
 * Columns of the blocks on a wider screen (user's layout): two columns from 641 px, three from
 * 1200 px, like the home page; one column = the phone order, as written. Inline and right after
 * the blocks, so the page does not jump once shown.
 */
function bk_profile_layout()
{
    return '<script>(function () {
  var g = document.getElementById("bk-pgrid"), cur = 0;
  var L = { 2: [["bk-id", "bk-bow", "bk-wa", "bk-pwd"], ["bk-wo", "bk-dlg"]],
            3: [["bk-id", "bk-wa", "bk-pwd"], ["bk-wo", "bk-bow"], ["bk-dlg"]] };
  var order = [].slice.call(g.children);
  function lay() {
    var n = window.matchMedia("(min-width:1200px)").matches ? 3 : (window.matchMedia("(min-width:641px)").matches ? 2 : 1);
    if (n === cur) return; cur = n;
    order.forEach(function (b) { g.appendChild(b); });
    [].slice.call(g.querySelectorAll(".bk-pcol")).forEach(function (c) { c.remove(); });
    g.className = "bk-pgrid" + (n > 1 ? " bk-pgrid-cols" : "");
    if (n === 1) return;
    L[n].forEach(function (ids) {
      var c = document.createElement("div"); c.className = "bk-pcol";
      ids.forEach(function (id) { var b = document.getElementById(id); if (b) c.appendChild(b); });
      g.appendChild(c);
    });
  }
  lay(); window.addEventListener("resize", lay);
})();</script>';
}
