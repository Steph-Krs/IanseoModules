<?php
/**
 * booking/public/stats-wa.php — the archer's World Archery results (lib/wahistory.php).
 *
 * Not linked yet: a search by name, in every country unless one is chosen — the name may be
 * written differently at World Archery, and a licensee may shoot for another country. The archer
 * picks the athlete they are among the answers (kept in the session: nothing else can be linked).
 * Linked: every result World Archery publishes on that athlete, and what became of it in the
 * statistics — placed in a combination by a rule (lib/wa-rules.json), already there (this server,
 * or the federation record, which then gets the World Archery arrows), or why it is not placed.
 * Never a national distinction. An account made from a World Archery profile (archer without
 * federation licence, BaWaId) can only link that profile: no search. Each result with arrows
 * opens its own statistics page (stats-comp.php?wa=…).
 *
 * POST, CSRF on each: search, link, refresh (once a day), unlink. Each call to World Archery is
 * logged and a burst from one account or address is cut short.
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/stats.php';

$archer = bk_require_archer();
$lic = $archer->BaLicence;
bk_schema();
// An account made from a World Archery profile (lib/other.php, BaSource 'wa'): its athlete is known,
// it is the only one that can be linked — no search.
$ownWa = intval($archer->BaWaId ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bk_csrf_check()) bk_redirect('stats-wa.php?e=session');
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'unlink') {
        bk_wh_unlink($lic);
        bk_log('wa_unlink', $lic);
        bk_redirect('stats-wa.php?ok=unlink');
    }
    if (bk_too_many(array('wa_search', 'wa_link'), 30, $lic)) bk_redirect('stats-wa.php?e=many');
    if ($action === 'search') {
        if ($ownWa > 0) bk_redirect('stats-wa.php');
        // Started from "My profile": back there once the athlete is linked.
        if (($_POST['back'] ?? '') === 'profile') $_SESSION['BK_WA_BACK'] = 'profile'; else unset($_SESSION['BK_WA_BACK']);
        bk_log('wa_search', $lic);
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80);
        $noc = preg_match('/^[A-Z]{3}$/', (string) ($_POST['noc'] ?? '')) ? (string) $_POST['noc'] : '';
        $lue = bk_lookup_licence($lic);
        $sex = $lue ? (intval($lue->LueSex ?? 0) === 1 ? 'W' : 'M') : '';
        $found = bk_wh_search($name, $noc, $sex, bk_pal_birth_year($lic));
        if ($found === null) bk_redirect('stats-wa.php?e=net');
        $_SESSION['BK_WA_FOUND'] = array('name' => $name, 'noc' => $noc, 'list' => $found);
        bk_redirect('stats-wa.php?found=1');
    }
    if ($action === 'link' || $action === 'refresh') {
        $id = intval($_POST['id'] ?? 0);
        $pick = null;
        if ($action === 'refresh') {
            $link = bk_wh_link_get($lic);
            if (!$link) bk_redirect('stats-wa.php');
            if (!bk_wh_can_refresh($lic)) bk_redirect('stats-wa.php?e=soon');
            $pick = array('id' => $link['id'], 'name' => $link['name'], 'noc' => $link['noc']);
        } elseif ($ownWa > 0) {
            $pick = array('id' => $ownWa, 'name' => trim($archer->BaFamilyName . ' ' . $archer->BaName), 'noc' => (string) $archer->BaCountry);
        } else {
            // Only an athlete this archer was shown can be linked.
            foreach ((array) ($_SESSION['BK_WA_FOUND']['list'] ?? array()) as $f) {
                if (intval($f['id']) === $id) $pick = array('id' => $id, 'name' => trim($f['family'] . ' ' . $f['given']), 'noc' => $f['noc']);
            }
            if (!$pick) bk_redirect('stats-wa.php?e=pick');
        }
        bk_log('wa_link', $lic);
        if (!bk_wh_link($lic, $pick['id'], $pick['name'], $pick['noc'])) bk_redirect('stats-wa.php?e=net');
        unset($_SESSION['BK_WA_FOUND']);
        if (($_SESSION['BK_WA_BACK'] ?? '') === 'profile' || ($_POST['back'] ?? '') === 'profile') {
            unset($_SESSION['BK_WA_BACK']);
            bk_redirect('profile.php?wa=' . $action);
        }
        bk_redirect('stats-wa.php?ok=' . $action);
    }
    bk_redirect('stats-wa.php');
}

$link = bk_wh_link_get($lic);
$v = '?v=' . rawurlencode(bk_version());
$msgs = array('unlink' => 'WhOkUnlink', 'link' => 'WhOkLink', 'refresh' => 'WhOkRefresh');
$errs = array('session' => 'WhErrSession', 'many' => 'WhErrMany', 'net' => 'WhErrNet', 'pick' => 'WhErrPick', 'soon' => 'WhErrSoon');
$msg = is_string($_GET['ok'] ?? null) ? ($msgs[$_GET['ok']] ?? '') : '';
$err = is_string($_GET['e'] ?? null) ? ($errs[$_GET['e']] ?? '') : '';

bk_head(bk_t('WhTitle'));
$out = '<link rel="stylesheet" href="' . bk_e(bk_public_url('assets/stats.css') . $v) . '">'
    . '<a class="bk-sx-back" href="' . bk_e(bk_public_url('stats.php')) . '">← ' . bk_e(bk_t('NavStatsTitle')) . '</a>'
    . '<h1 class="bk-pal-h1">' . bk_e(bk_t('WhTitle')) . '</h1>'
    . '<p class="bk-pal-intro">' . bk_e(bk_t('WhIntro')) . '</p>'
    . ($msg !== '' ? bk_msg('ok', bk_t($msg)) : '')
    . ($err !== '' ? bk_msg('err', bk_t($err, BK_WH_REFRESH_HOURS)) : '');

$post = function ($action, $label, $cls, $extra = '', $confirm = '') {
    return '<form method="post" class="bk-wa-inline"' . ($confirm !== '' ? ' data-confirm="' . bk_e($confirm) . '" onsubmit="return confirm(this.dataset.confirm)"' : '')
        . '>' . bk_csrf_field() . '<input type="hidden" name="action" value="' . bk_e($action) . '">' . $extra
        . '<button type="submit" class="bk-btn bk-btn-sm ' . $cls . '">' . bk_e($label) . '</button></form>';
};

if ($link) {
    // ---- Linked: the athlete, then every result and what became of it ----
    $parts = explode(' ', $link['name'], 2);
    $profile = bk_wa_profile_url($link['id'], $parts[1] ?? '', $parts[0]);
    $out .= '<div class="bk-pal-have"><span>' . bk_e(bk_t('WhLinked', array('name' => $link['name'], 'noc' => $link['noc'], 'id' => $link['id'],
            'when' => bk_date_fr(substr($link['updated'], 0, 10))))) . ' <a href="' . bk_e($profile) . '" target="_blank" rel="noopener noreferrer">'   // bytes: ASCII date
        . bk_e(bk_t('WhProfile')) . '</a></span><span class="bk-wa-acts">'
        . (bk_wh_can_refresh($lic) ? $post('refresh', bk_t('WhRefresh'), 'bk-btn-primary') : '<small>' . bk_e(bk_t('WhRefreshLater', BK_WH_REFRESH_HOURS)) . '</small>')
        . $post('unlink', bk_t('WhUnlink'), 'bk-btn-danger', '', bk_t('WhUnlinkConfirm')) . '</span></div>';

    list($base, $pal) = bk_stats_base_rounds($lic);
    list(, $fate) = bk_wh_merge(array_merge($base, $pal), $lic);
    $rows = bk_wh_results($lic);
    usort($rows, function ($a, $b) { return strcmp($b['res']['date'], $a['res']['date']); });
    $placed = 0;
    foreach ($rows as $x) if (($fate[intval($x['res']['comp']) . '|' . $x['res']['cat']] ?? '') !== '') $placed++;
    $out .= '<p class="bk-hint">' . bk_e(bk_t('WhCount', array('n' => count($rows), 'in' => $placed))) . '</p>';
    if ($rows) {
        $disc = array(1 => 'WhDisc1', 2 => 'WhDisc2', 3 => 'WhDisc3', 4 => 'WhDisc4');
        $out .= '<div class="bk-sx-card"><div class="bk-sx-hist"><table class="bk-wa-table"><thead><tr>'
            . '<th>' . bk_e(bk_t('StatThDate')) . '</th><th>' . bk_e(bk_t('StatThComp')) . '</th><th>' . bk_e(bk_t('StatThCat')) . '</th>'
            . '<th class="num">' . bk_e(bk_t('StatThScore')) . '</th><th class="num">' . bk_e(bk_t('WhThQual')) . '</th>'
            . '<th class="num">' . bk_e(bk_t('WhThFinal')) . '</th><th class="num">' . bk_e(bk_t('WhThDuels')) . '</th>'
            . '<th>' . bk_e(bk_t('WhThStats')) . '</th></tr></thead><tbody>';
        foreach ($rows as $x) {
            $r = $x['res'];
            $k = intval($r['comp']) . '|' . $r['cat'];
            $f = $fate[$k] ?? '';
            if ($f === 'added') {
                $c = $x['round'];
                $where = bk_stats_combo_where(array('dist' => $c['dist'], 'faceLabel' => $c['faceLabel']));
                $state = '<a href="' . bk_e(bk_public_url('stats-detail.php?k=' . rawurlencode($c['combo']))) . '">'
                    . bk_e(bk_t('DistDisc' . $c['disc']) . ' · ' . $c['bowName'] . ' · ' . $where) . '</a>';
            } elseif ($f === 'pal') {
                $state = bk_e(bk_t('WhInPal'));
            } elseif ($f === 'local') {
                $state = bk_e(bk_t('WhInLocal'));
            } elseif ($f === 'dup') {
                $state = bk_e(bk_t('WhInDup'));
            } else {
                $whyKeys = array('noscore' => 'WhWhyNoscore', 'eleven' => 'WhWhyEleven', 'excluded' => 'WhWhyExcluded',
                                 'over' => 'WhWhyOver', 'short' => 'WhWhyShort');
                $state = '<span class="bk-wa-out">' . bk_e(bk_t($whyKeys[$x['why']] ?? 'WhWhyNorule')) . '</span>';
            }
            $out .= '<tr><td>' . bk_e(bk_date_fr($r['date'])) . '</td>'
                . '<td>' . (bk_wh_has_arrows($r) ? '<a href="' . bk_e(bk_wh_stats_url($r['comp'], $r['cat'])) . '">' . bk_e($r['name']) . '</a>' : bk_e($r['name'])) . '<br><small>' . bk_e(trim(bk_t($disc[intval($r['disc'])] ?? 'WhDisc0') . ' · ' . $r['level'] . ' · ' . $r['place'], ' ·')) . '</small></td>'
                . '<td>' . bk_e($r['cat']) . '</td>'
                . '<td class="num"><b>' . (intval($r['score']) > 0 ? intval($r['score']) : '—') . '</b></td>'
                . '<td class="num">' . (intval($r['qrank']) > 0 ? intval($r['qrank']) : '—') . '</td>'
                . '<td class="num">' . (intval($r['rank']) > 0 ? intval($r['rank']) : '—') . '</td>'
                . '<td class="num">' . (intval($r['won']) + intval($r['lost']) > 0 ? intval($r['won']) . ' – ' . intval($r['lost']) : '—') . '</td>'
                . '<td>' . $state . '</td></tr>';
        }
        $out .= '</tbody></table></div></div>';
    }
    $out .= '<p class="bk-hint">' . bk_e(bk_t('WhRulesHint')) . '</p>';
} elseif ($ownWa > 0) {
    // ---- Not linked, account made from a World Archery profile: that one, nothing to search ----
    $out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('WhSearchTitle')) . '</h2><p>' . bk_e(bk_t('WhOwnWa', $ownWa))
        . ' <a href="' . bk_e(bk_wa_profile_url($ownWa, $archer->BaName, $archer->BaFamilyName)) . '" target="_blank" rel="noopener noreferrer">'
        . bk_e(bk_t('WhProfile')) . '</a></p>' . $post('link', bk_t('WhReadMine'), 'bk-btn-primary') . '</div>';
} else {
    // ---- Not linked: search, then pick ----
    $lue = bk_lookup_licence($lic);
    $found = $_SESSION['BK_WA_FOUND'] ?? null;
    $name = $found['name'] ?? trim(($lue->LueFamilyName ?? $archer->BaFamilyName) . ' ' . ($lue->LueName ?? $archer->BaName));
    $noc = $found['noc'] ?? '';
    $opts = '<option value="">' . bk_e(bk_t('WhAllCountries')) . '</option>'
        . '<option value="FRA"' . ($noc === 'FRA' ? ' selected' : '') . '>' . bk_e(bk_t('WhFrance')) . '</option>';
    foreach (bk_other_countries() as $code => $label) {
        $opts .= '<option value="' . bk_e($code) . '"' . ($noc === $code ? ' selected' : '') . '>' . bk_e($label) . '</option>';
    }
    $out .= '<div class="bk-sx-card"><h2>' . bk_e(bk_t('WhSearchTitle')) . '</h2><p class="bk-hint" style="margin-top:0">' . bk_e(bk_t('WhSearchHint')) . '</p>'
        . '<form method="post" class="bk-wa-search">' . bk_csrf_field() . '<input type="hidden" name="action" value="search">'
        . '<label>' . bk_e(bk_t('WhName')) . ' <input type="text" name="name" maxlength="80" required value="' . bk_e($name) . '"></label>'
        . '<label>' . bk_e(bk_t('WhCountry')) . ' <select name="noc">' . $opts . '</select></label>'
        . '<button type="submit" class="bk-btn bk-btn-primary">' . bk_e(bk_t('WhSearch')) . '</button></form>';
    if ($found !== null) {
        if (!$found['list']) {
            $out .= '<p class="bk-empty">' . bk_e(bk_t('WhNone')) . '</p>';
        } else {
            $out .= '<div class="bk-sx-hist"><table class="bk-wa-table"><thead><tr><th>' . bk_e(bk_t('WhName')) . '</th><th>' . bk_e(bk_t('WhCountry')) . '</th>'
                . '<th class="num">' . bk_e(bk_t('WhAge')) . '</th><th></th></tr></thead><tbody>';
            foreach ($found['list'] as $f) {
                $out .= '<tr><td>' . bk_e($f['family'] . ' ' . $f['given']) . ' <small>(' . bk_e(bk_t($f['sex'] === 'W' ? 'WhSexW' : 'WhSexM')) . ')</small>'
                    . '<br><small><a href="' . bk_e(bk_wa_profile_url($f['id'], $f['given'], $f['family'])) . '" target="_blank" rel="noopener noreferrer">'
                    . bk_e(bk_t('WhProfile')) . '</a></small></td>'
                    . '<td>' . bk_e($f['noc']) . '</td>'
                    . '<td class="num">' . ($f['age'] > 0 ? intval($f['age']) : '—') . ($f['ageOk'] ? ' <span class="bk-wa-ok" title="' . bk_e(bk_t('WhAgeOk')) . '">✓</span>' : '') . '</td>'
                    . '<td>' . $post('link', bk_t('WhThisIsMe'), 'bk-btn-primary', '<input type="hidden" name="id" value="' . intval($f['id']) . '">',
                        bk_t('WhLinkConfirm', trim($f['family'] . ' ' . $f['given']))) . '</td></tr>';
            }
            $out .= '</tbody></table></div>';
        }
    }
    $out .= '</div>';
}
echo $out;
bk_foot();
