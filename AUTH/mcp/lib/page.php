<?php
/**
 * mcp/lib/page.php — the connections on the site: seen, prepared and cut by the person they belong to.
 *
 * One panel for the pages of the archer and of the organiser; the administrator, whose account is never read
 * by an assistant, only has a key for a phone widget (admin/assistants.php). Preparing asks for a recent sign-in,
 * gives an address good for a quarter of an hour, and nothing more: the assistant then asks for the
 * agreement, shown by authorize.php.
 */
require_once __DIR__ . '/grants.php';
require_once __DIR__ . '/out.php';
require_once dirname(__DIR__, 2) . '/space-lib.php';

/**
 * The person signed in to a space ('arch', 'org', or 'adm': the administrator) in this browser, or null: ['id', 'name', 'role', 'scope', 'view', 'why' => key
 * of the reason a connection cannot be prepared, '' when it can]. An observation is nobody.
 */
function mcp_signed($space)
{
    if (!empty($_SESSION['AUTH_IMPERSONATE'])) return null;
    mcp_schema();
    if ($space === 'arch') {
        require_once dirname(__DIR__, 2) . '/booking/lib/registration.php';
        $a = bk_current_archer();
        if (!$a || !empty($a->BK_IMP)) return null;
        $out = array('id' => intval($a->BaId), 'name' => trim($a->BaName . ' ' . $a->BaFamilyName), 'role' => '', 'scope' => '', 'view' => '', 'why' => '');
        $s = safe_fetch(safe_w_sql("SELECT (BkAuthAt > UTC_TIMESTAMP() - INTERVAL " . MCP_FRESH_S . " SECOND) AS fresh FROM BookingSessions
            WHERE BkTokenHash = '" . bk_current_token_hash() . "'"));
        if (!mcp_on('arch')) $out['why'] = 'WhyClosed';
        elseif (!mcp_is_adult($a)) $out['why'] = 'WhyMinor';
        elseif (!$s || !$s->fresh) $out['why'] = 'WhyFresh';
        return $out;
    }
    $o = aut_space_org_session();
    if (!$o) return null;
    $role = $o->AsnRole !== '' ? $o->AsnRole : $o->AuRole;
    $scope = $o->AsnRole !== '' ? $o->AsnScope : $o->AuScope;
    $s = safe_fetch(safe_w_sql("SELECT AsnMfa, (AsnAuthAt > UTC_TIMESTAMP() - INTERVAL " . MCP_FRESH_S . " SECOND) AS fresh FROM AuthSessions WHERE AsnId = " . intval($o->AsnId)));
    $out = array('id' => intval($o->AuId), 'name' => (string) ($o->AuName ?: $o->AuUsername), 'role' => (string) $role, 'scope' => (string) $scope,
        'view' => aut_owner_label($role, $scope), 'why' => '');
    // The structure by its name, as the top bar shows it.
    foreach (aut_user_views(aut_get_user($o->AuUsername)) as $v) if ($v['role'] === $role && strcasecmp($v['scope'], $scope) === 0) $out['view'] = mcp_clean($v['label'], 80);
    if ($space === 'org') {
        if (!mcp_on('org')) $out['why'] = 'WhyClosed';
        elseif (!in_array($role, array(AUT_ROLE_CLUB, AUT_ROLE_CD, AUT_ROLE_CR, AUT_ROLE_FED), true)) $out['why'] = 'WhyAdminView';
    } else {
        if ($o->AuRole !== AUT_ROLE_ADMIN || $role !== AUT_ROLE_ADMIN) return null;
        if (!mcp_on()) $out['why'] = 'WhyClosed';
    }
    if ($out['why'] === '' && !$s->fresh) $out['why'] = 'WhyFresh';
    if ($out['why'] === '' && !$s->AsnMfa && ($space !== 'org' || mcp_conf()['org_mfa'])) $out['why'] = 'WhyMfa';
    return $out;
}

/** 18 or over: the birth date of the licence file, else the year given by an archer without a licence. */
function mcp_is_adult($archer)
{
    if (($archer->BaKind ?? 'FFTA') === 'OTHER') return intval($archer->BaBirthYear) > 1900 && intval($archer->BaBirthYear) < intval(gmdate('Y')) - 18;
    $l = bk_lookup_licence($archer->BaLicence);
    return $l && bk_is_major($l->LueCtrlCode ?? '');
}

/** What the connection of a space reads, one line each. */
function mcp_reads($space, $view = '')
{
    if ($space === 'arch') return array(mcp_t('ReadCalendar'), mcp_t('ReadMyRegs'), mcp_t('ReadMyScores'));
    return array_merge(array(mcp_t('ReadFigures', $view)), mcp_conf()['results'] ? array(mcp_t('ReadResults')) : array(), array(mcp_t('ReadNoNames')));
}

function mcp_e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Answers a form of the panel: [good news, error]. The caller has checked the form's token. $again: page of the sign-in. */
function mcp_panel_post($space, array $me, array $post)
{
    $act = (string) ($post['mcp_act'] ?? '');
    if ($act === 'cut') {
        if (!mcp_revoke($post['id'] ?? 0, $space, $me['id'])) return array('', '');
        mcp_log('MCP_REVOKE', $space . ':' . $me['id']);
        return array(mcp_t('PgCutDone'), '');
    }
    if ($act === 'prepare') {
        if ($me['why'] !== '') return array('', mcp_t($me['why'], mcp_conf()['host']));
        $g = mcp_prepare($space, $me['id'], $me['role'], $me['scope']);
        if (!$g) return array('', mcp_t('WhyMax', MCP_MAX_GRANTS));
        mcp_log('MCP_PREPARE', $space . ':' . $me['id']);
    }
    return array('', '');
}

function mcp_css()
{
    return '<style>
.mcp { max-width:760px; line-height:1.5; font-size:14px; }
.mcp h2 { font-size:16px; margin:20px 0 6px; }
.mcp ul, .mcp ol { margin:6px 0 10px; padding-left:22px; }
.mcp li { margin:3px 0; }
.mcp .mcp-note { padding:9px 13px; border-radius:6px; margin:10px 0; border:1px solid var(--bk-warn-bd, #e8cf9a); background:var(--bk-warn-bg, #fdf4e3); color:var(--bk-warn, #7a5b12); }
.mcp .mcp-ok { border-color:var(--bk-ok-bd, #b6dcb0); background:var(--bk-ok-bg, #e9f7e6); color:var(--bk-ok, #20601a); }
.mcp .mcp-err { border-color:var(--bk-err-bd, #e8b4b4); background:var(--bk-err-bg, #fde8e8); color:var(--bk-err, #8b1a1a); }
.mcp button { padding:9px 16px; border:0; border-radius:6px; background:var(--bk-fill, #1a4f8b); color:#fff; font-size:14px; font-weight:600; cursor:pointer; }
.mcp button.mcp-soft { background:none; border:1px solid var(--bk-line, #c9d4df); color:var(--bk-link, #1a4f8b); font-weight:normal; padding:6px 12px; font-size:13px; }
.mcp .mcp-url { display:flex; gap:8px; align-items:center; margin:8px 0; }
.mcp .mcp-url input { flex:1 1 auto; min-width:0; padding:8px; font-family:monospace; font-size:13px; border:1px solid var(--bk-line, #c9d4df); border-radius:6px; background:var(--bk-card, #fff); color:var(--bk-text, #20263d); }
.mcp .mcp-row { display:flex; gap:12px; align-items:center; justify-content:space-between; flex-wrap:wrap; padding:9px 0; border-top:1px solid var(--bk-line, #c9d4df); }
.mcp small { color:var(--bk-muted, #667); }
</style>';
}

/**
 * The panel of a space. $form: hidden fields of the page's forms (its token). $again: where the
 * "sign in again" button posts. $again is handled by the page, which knows its own session.
 */
function mcp_panel($space, array $me, $form, $ok = '', $err = '')
{
    $h = mcp_css() . '<div class="mcp">';
    if ($ok !== '') $h .= '<div class="mcp-note mcp-ok">' . mcp_e($ok) . '</div>';
    if ($err !== '') $h .= '<div class="mcp-note mcp-err">' . mcp_e($err) . '</div>';
    $h .= mcp_notice($space, $me['id'], true);
    $h .= '<p>' . mcp_e(mcp_t('PgIntro_' . $space)) . '</p><ul>';
    foreach (mcp_reads($space, $me['view']) as $r) $h .= '<li>' . mcp_e($r) . '</li>';
    $names = array_map(function ($c) { return $c['name']; }, array_values(mcp_clients()));
    $h .= '</ul><p>' . mcp_e(mcp_t('PgCompanies')) . ' ' . mcp_e(mcp_t('PgAccepted', implode(', ', $names))) . '</p>';

    $wait = safe_fetch(safe_w_sql("SELECT MgAddress, TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), MgUntil) AS s FROM AuthMcpGrants
        WHERE MgSpace = " . StrSafe_DB($space) . " AND MgAccount = " . intval($me['id']) . " AND MgState = 'wait' AND MgUntil > UTC_TIMESTAMP() ORDER BY MgId DESC LIMIT 1"));
    $button = function ($act, $label, $more = '', $class = '') use ($form) {
        return '<form method="post">' . $form . '<input type="hidden" name="mcp_act" value="' . $act . '">' . $more
            . '<button type="submit"' . ($class !== '' ? ' class="' . $class . '"' : '') . '>' . mcp_e($label) . '</button></form>';
    };
    if ($wait && $me['why'] !== 'WhyClosed') {
        $url = mcp_resource($wait->MgAddress);
        $h .= '<h2>' . mcp_e(mcp_t('PgReady', max(1, intdiv(intval($wait->s), 60)))) . '</h2>'
            . '<div class="mcp-url"><input type="text" readonly value="' . mcp_e($url) . '" onfocus="this.select()" aria-label="' . mcp_e(mcp_t('PgAddress')) . '">'
            . '<button type="button" class="mcp-soft" data-url="' . mcp_e($url) . '" data-done="' . mcp_e(mcp_t('PgCopied')) . '"'
            . ' onclick="var b=this;navigator.clipboard.writeText(b.dataset.url).then(function(){b.textContent=b.dataset.done;});">' . mcp_e(mcp_t('PgCopy')) . '</button></div>'
            . '<ol><li>' . mcp_e(mcp_t('PgStep1')) . '</li><li>' . mcp_e(mcp_t('PgStep2')) . '</li><li>' . mcp_e(mcp_t('PgStep3')) . '</li></ol>';
    } elseif ($me['why'] === '') {
        $h .= $button('prepare', mcp_t('PgPrepare'));
    } else {
        $h .= '<div class="mcp-note">' . mcp_e(mcp_t($me['why'], mcp_conf()['host'])) . '</div>';
        if ($me['why'] === 'WhyFresh' || $me['why'] === 'WhyMfa') $h .= $button('again', mcp_t('PgAgain'));
    }

    $h .= '<h2>' . mcp_e(mcp_t('PgList')) . '</h2>';
    $list = mcp_list($space, $me['id']);
    foreach ($list as $g) {
        $h .= '<div class="mcp-row"><span><b>' . mcp_e(mcp_clients()[$g->MgClient]['name'] ?? $g->MgClient) . '</b>'
            . ($space === 'org' ? ' — ' . mcp_e(aut_owner_label($g->MgRole, $g->MgScope)) : '') . '<br><small>'
            . mcp_e(mcp_t('PgSince', array('from' => aut_job_when($g->MgCreated, 'd/m/Y'), 'to' => aut_job_when($g->MgUntil, 'd/m/Y')))) . ' '
            . mcp_e($g->MgLastUse ? mcp_t('PgLast', array('when' => aut_job_when($g->MgLastUse), 'n' => intval($g->MgCalls))) : mcp_t('PgNever')) . '</small></span>'
            . $button('cut', mcp_t('PgCut'), '<input type="hidden" name="id" value="' . intval($g->MgId) . '">', 'mcp-soft') . '</div>';
    }
    if (!$list) $h .= '<p>' . mcp_e(mcp_t('PgNone')) . '</p>';
    return $h . '</div>';
}

/**
 * What the person has to know about their connections, once: one was joined, or one was cut because a
 * key came back. '' otherwise, and always on a server whose service is off (no query then).
 */
function mcp_notice($space, $account, $seen)
{
    if (!mcp_on()) return '';
    $w = "MgSpace = " . StrSafe_DB($space) . " AND MgAccount = " . intval($account) . " AND ((MgState = 'on' AND MgSeen = 0) OR MgSeen = 2)";
    $h = '';
    $rs = safe_r_sql("SELECT MgClient, MgSeen, MgCreated FROM AuthMcpGrants WHERE $w ORDER BY MgId", false, true);
    while ($rs && ($g = safe_fetch($rs))) {
        $h .= '<div class="mcp-note' . (intval($g->MgSeen) === 2 ? ' mcp-err' : '') . '">' . mcp_e(mcp_t(intval($g->MgSeen) === 2 ? 'NoteReuse' : 'NoteJoined',
            array('who' => mcp_clients()[$g->MgClient]['name'] ?? $g->MgClient, 'when' => aut_job_when($g->MgCreated)))) . '</div>';
    }
    if ($h !== '' && $seen) safe_w_sql("UPDATE AuthMcpGrants SET MgSeen = 1 WHERE $w");
    return $h;
}
