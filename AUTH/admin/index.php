<?php
/**
 * AUTH module — management of the user accounts (ADMIN only).
 */
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
require_once(dirname(__DIR__) . '/adm-lib.php');   // navigation and save button of the organiser pages
require_once(dirname(__DIR__) . '/legal-lib.php');   // acceptance of the terms (columns + version)
require_once('Common/Fun_FormatText.inc.php');

checkFullACL(AclRoot, '', AclReadWrite);
// same lock as Update/index.php: reserved to the ADMIN account when the authentication is on
if (!empty($_SESSION['AUTH_ENABLE']) && empty($_SESSION['AUTH_ROOT'])) {
    CD_redirect($CFG->ROOT_DIR . 'noAccess.php');
    die();
}

aut_ensure_schema();
aut_legal_ensure_schema();   // AuCguVer/AuCguAt columns
// SSO accounts still under the default name, with a licence number as identifier: named from
// the licence file (the others are named at their next sign-in, from the officers' space).
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') aut_sso_names_refresh();

// Is the online registration (booking) installed? → "Archers" tab (BookingArchers accounts).
$hasArchers = (bool) safe_fetch(safe_r_sql("SELECT 1 FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingArchers'"));
// Active tab (the archer forms carry tab=archers → the page stays there after an action).
$activeTab = (($_REQUEST['tab'] ?? '') === 'archers' && $hasArchers) ? 'archers' : 'org';
if ($hasArchers && is_file(dirname(__DIR__) . '/booking/lib/ffta.php')) require_once(dirname(__DIR__) . '/booking/lib/ffta.php');

$msgOk = '';
$msgErr = '';
$tmpPwd = '';   // temporary password shown only once

function aut_admin_count() {
    $q = safe_r_sql("SELECT COUNT(*) AS n FROM AuthUsers WHERE AuRole='ADMIN' AND AuActive=1");
    $r = safe_fetch($q);
    return $r ? intval($r->n) : 0;
}

/** Meaning of an event code of a log ('org' = AuthLog, 'archers' = BookingLog), '' when unknown. */
function aut_journal_explain($tab, $ev) {
    $all = aut_lang_all('events');
    return (string) ($all[($tab === 'org' ? 'O_' : 'A_') . $ev] ?? '');
}

/** User cell of a log row; an action done for someone else ($row->by, archers' log): "author for archer". */
function aut_journal_who($row) {
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    $by = (string) ($row->by ?? '');
    return $by === '' ? $e($row->u) : $e($by) . ' ' . $e(aut_t('UsLogFor')) . ' ' . $e($row->u);
}

/** Renders a log (filter by event + user search + "load more" paging). */
function aut_journal_block($root, $title, $rows, $more, $events, $curEv, $curU, $off, $lim, $pEv, $pU, $pOff, $tab) {
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    $url = function ($ev, $u, $o) use ($root, $tab, $pEv, $pU, $pOff) {
        $a = array('tab' => $tab);
        if ($ev !== '') $a[$pEv] = $ev;
        if ($u  !== '') $a[$pU]  = $u;
        if ($o  > 0)    $a[$pOff] = $o;
        return $root . 'index.php?' . http_build_query($a);
    };
    $out = '<h3 style="margin:22px 0 8px; color:#01367c; font-size:15px;">' . $e($title) . "</h3>\n"
        . '<form method="get" action="' . $e($root) . 'index.php" style="margin:0 0 10px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">'
        . '<input type="hidden" name="tab" value="' . $e($tab) . '">'
        . '<label style="font-size:12px; color:#4c4e50;">' . $e(aut_t('UsLogEvent')) . '<br>'
        . '<select name="' . $e($pEv) . '" onchange="this.form.submit()">'
        . '<option value="">' . $e(aut_t('UsLogAll')) . '</option>';
    foreach ($events as $ev) {
        $out .= '<option value="' . $e($ev) . '"' . ($curEv === $ev ? ' selected' : '') . ' title="' . $e(aut_journal_explain($tab, $ev)) . '">' . $e($ev) . '</option>';
    }
    $out .= '</select></label>'
        . '<label style="font-size:12px; color:#4c4e50;">' . $e(aut_t('UsLogUser')) . '<br>'
        . '<input type="text" name="' . $e($pU) . '" value="' . $e($curU) . '" placeholder="' . $e(aut_t('UsLogUserPh')) . '" size="18">'
        . '</label>'
        . '<button type="submit">' . $e(aut_t('UsLogFilter')) . '</button>'
        . ($curEv !== '' || $curU !== '' ? '<a style="font-size:13px;" href="' . $e($url('', '', 0)) . '">' . $e(aut_t('UsLogReset')) . '</a>' : '')
        . "</form>\n"
        . '<table class="Tabella">'
        . '<tr><th class="Title w-20">' . $e(aut_t('UsLogDate')) . '</th><th class="Title w-20">' . $e(aut_t('UsLogUser'))
        . '</th><th class="Title w-20">IP</th><th class="Title w-40">' . $e(aut_t('UsLogEvent')) . "</th></tr>\n";
    foreach ($rows as $l) {
        $x = aut_journal_explain($tab, (string) $l->ev);
        $out .= '<tr><td>' . $e(aut_job_when($l->w, 'Y-m-d H:i:s')) . '</td><td>' . aut_journal_who($l) . '</td><td>' . $e($l->ip) . '</td><td>'
            . ($x !== '' ? '<span class="aut-ev" title="' . $e($x) . '">' . $e($l->ev) . '</span>' : $e($l->ev)) . "</td></tr>\n";
    }
    if (!count($rows)) $out .= '<tr><td colspan="4" class="Center">' . $e(aut_t('UsLogNone')) . "</td></tr>\n";
    // Meaning of every event of this log, folded away under the table.
    $legend = '';
    foreach ($events as $ev) {
        $x = aut_journal_explain($tab, $ev);
        if ($x !== '') $legend .= '<tr><td style="white-space:nowrap; vertical-align:top;"><b>' . $e($ev) . '</b></td><td>' . $e($x) . "</td></tr>\n";
    }
    $out .= "</table>\n"
        . ($legend !== '' ? '<details class="aut-ev-legend"><summary>' . $e(aut_t('UsLogLegend')) . '</summary><table class="Tabella">' . $legend . '</table></details>' : '')
        . '<div style="display:flex; gap:16px; align-items:center; margin:8px 0 0; font-size:13px;">'
        . ($off > 0 ? '<a href="' . $e($url($curEv, $curU, max(0, $off - $lim))) . '">← ' . $e(aut_t('UsLogNewer')) . '</a>' : '')
        . '<span style="color:#7d8183;">' . (count($rows) ? ($off + 1) . '–' . ($off + count($rows)) : '0') . '</span>'
        . ($more ? '<a href="' . $e($url($curEv, $curU, $off + $lim)) . '">' . $e(aut_t('UsLogOlder')) . ' →</a>' : '')
        . "</div>\n";
    return $out;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!aut_csrf_check()) {
        $msgErr = htmlspecialchars(aut_t('UsSessionExpired'));
    } else {
        $action = $_POST['action'] ?? '';
        $id = intval($_POST['id'] ?? 0);

        if ($action == 'create') {
            $username = trim($_POST['username'] ?? '');
            $role  = $_POST['role'] ?? AUT_ROLE_CLUB;
            $scope = in_array($role, array(AUT_ROLE_FED, AUT_ROLE_ADMIN)) ? '' : trim($_POST['scope'] ?? '');
            $name  = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            if (!preg_match('/^[0-9a-z._-]{3,64}$/i', $username)) {
                $msgErr = htmlspecialchars(aut_t('UsBadId'));
            } elseif (!array_key_exists($role, aut_roles())) {
                $msgErr = htmlspecialchars(aut_t('UsBadRole'));
            } elseif ($e = aut_scope_error($role, $scope)) {
                $msgErr = htmlspecialchars($e);
            } elseif (aut_get_user($username)) {
                $msgErr = htmlspecialchars(aut_t('UsIdTaken'));
            } else {
                $tmpPwd = aut_gen_password();
                safe_w_sql("INSERT INTO AuthUsers (AuUsername, AuPassword, AuName, AuEmail, AuRole, AuScope, AuMustChangePwd)
                    VALUES (" . StrSafe_DB($username) . "," . StrSafe_DB(password_hash($tmpPwd, PASSWORD_DEFAULT)) . ","
                    . StrSafe_DB($name) . "," . StrSafe_DB($email) . "," . StrSafe_DB($role) . "," . StrSafe_DB($scope) . ", 1)");
                aut_log('USER_CREATE', $username);
                $msgOk = aut_t('UsCreated', htmlspecialchars($username));
            }
        }

        if ($action == 'save' && $id) {
            $role  = $_POST['role'] ?? AUT_ROLE_CLUB;
            $scope = in_array($role, array(AUT_ROLE_FED, AUT_ROLE_ADMIN)) ? '' : trim($_POST['scope'] ?? '');
            $active = !empty($_POST['active']) ? 1 : 0;
            $q = safe_r_sql("SELECT * FROM AuthUsers WHERE AuId=$id");
            $u = safe_fetch($q);
            if (!$u) {
                $msgErr = htmlspecialchars(aut_t('UsNotFound'));
            } elseif (!array_key_exists($role, aut_roles())) {
                $msgErr = htmlspecialchars(aut_t('UsBadRole'));
            } elseif ($e = aut_scope_error($role, $scope)) {
                $msgErr = htmlspecialchars($e);
            } elseif ($u->AuRole == 'ADMIN' && $u->AuActive && ($role != 'ADMIN' || !$active) && aut_admin_count() <= 1) {
                $msgErr = htmlspecialchars(aut_t('UsLastAdmin'));
            } else {
                safe_w_sql("UPDATE AuthUsers SET
                    AuName="  . StrSafe_DB(trim($_POST['name'] ?? ''))  . ",
                    AuEmail=" . StrSafe_DB(trim($_POST['email'] ?? '')) . ",
                    AuRole="  . StrSafe_DB($role) . ",
                    AuScope=" . StrSafe_DB($scope) . ",
                    AuActive=$active
                    WHERE AuId=$id");
                if (!$active) aut_sessions_revoke($id);
                // A session keeps the view it was opened with (a structure of the officers' space):
                // another role or scope takes effect at once on the devices already signed in.
                elseif ($role !== $u->AuRole || $scope !== (string) $u->AuScope) {
                    safe_w_sql("UPDATE AuthSessions SET AsnRole = '', AsnScope = '' WHERE AsnUser = $id");
                }
                aut_log('USER_SAVE', $u->AuUsername);
                $msgOk = aut_t('UsSaved', htmlspecialchars($u->AuUsername));
            }
        }

        if ($action == 'resetpwd' && $id) {
            $q = safe_r_sql("SELECT * FROM AuthUsers WHERE AuId=$id");
            if ($u = safe_fetch($q)) {
                $tmpPwd = aut_gen_password();
                safe_w_sql("UPDATE AuthUsers SET AuPassword=" . StrSafe_DB(password_hash($tmpPwd, PASSWORD_DEFAULT))
                    . ", AuMustChangePwd=1 WHERE AuId=$id");
                aut_sessions_revoke($id);
                aut_log('USER_PWDRESET', $u->AuUsername);
                $msgOk = aut_t('UsPwdReset', htmlspecialchars($u->AuUsername));
            }
        }

        if ($action == 'reset2fa' && $id) {
            $q = safe_r_sql("SELECT * FROM AuthUsers WHERE AuId=$id");
            if ($u = safe_fetch($q)) {
                safe_w_sql("UPDATE AuthUsers SET AuTotpSecret='', AuTotpEnabled=0, AuTotpLastSlot=0 WHERE AuId=$id");
                aut_sessions_revoke($id);
                aut_log('TOTP_RESET', $u->AuUsername);
                $msgOk = aut_t('Us2faReset', htmlspecialchars($u->AuUsername));
            }
        }

        if ($action == 'killsessions' && $id) {
            $q = safe_r_sql("SELECT * FROM AuthUsers WHERE AuId=$id");
            if ($u = safe_fetch($q)) {
                aut_sessions_revoke($id);
                aut_log('SESSIONS_REVOKE', $u->AuUsername);
                $msgOk = aut_t('UsSessionsKilled', htmlspecialchars($u->AuUsername));
            }
        }

        if ($action == 'delete' && $id) {
            $q = safe_r_sql("SELECT * FROM AuthUsers WHERE AuId=$id");
            $u = safe_fetch($q);
            if (!$u) {
                $msgErr = htmlspecialchars(aut_t('UsNotFound'));
            } elseif ($u->AuRole == 'ADMIN' && $u->AuActive && aut_admin_count() <= 1) {
                $msgErr = htmlspecialchars(aut_t('UsLastAdmin'));
            } else {
                safe_w_sql("DELETE FROM AuthUsers WHERE AuId=$id");
                aut_sessions_revoke($id);
                aut_log('USER_DELETE', $u->AuUsername);
                $msgOk = aut_t('UsDeleted', htmlspecialchars($u->AuUsername));
            }
        }

        // ---- Actions on the ARCHER accounts (BookingArchers) ----
        require_once dirname(__DIR__) . '/mcp/lib/hooks.php';   // the assistants go with the sessions
        if ($hasArchers && strpos($action, 'archer_') === 0 && $id) {
            $r = safe_fetch(safe_r_sql("SELECT BaId, BaLicence, BaKind, BaCountry FROM BookingArchers WHERE BaId=$id"));
            if (!$r) {
                $msgErr = htmlspecialchars(aut_t('UsArcNotFound'));
            } else {
                $lic = htmlspecialchars($r->BaLicence);
                if ($action == 'archer_save') {
                    $active = !empty($_POST['active']) ? 1 : 0;
                    safe_w_sql("UPDATE BookingArchers SET BaActive=$active WHERE BaId=$id");
                    if (!$active) safe_w_sql("DELETE FROM BookingSessions WHERE BkArcher=$id");   // deactivation → sign-out
                    if (!$active) mcp_revoke_account(array('arch'), $id);
                    aut_log('ARCHER_SAVE', $r->BaLicence);
                    $msgOk = aut_t($active ? 'UsArcSaved' : 'UsArcSavedOff', $lic);
                } elseif ($action == 'archer_killsessions') {
                    safe_w_sql("DELETE FROM BookingSessions WHERE BkArcher=$id");
                    mcp_revoke_account(array('arch'), $id);
                    aut_log('ARCHER_SESSIONS', $r->BaLicence);
                    $msgOk = aut_t('UsArcSessionsKilled', $lic);
                } elseif ($action == 'archer_resetcgu') {
                    safe_w_sql("UPDATE BookingArchers SET BaCguVer='', BaCguAt=NULL WHERE BaId=$id");
                    aut_log('ARCHER_CGU_RESET', $r->BaLicence);
                    $msgOk = aut_t('UsArcCguReset', $lic);
                } elseif ($action == 'archer_reset2fa') {
                    // Lost phone: removes the 2FA + signs out (the archer can sign in again without
                    // a code, then turn it on again if they wish).
                    safe_w_sql("UPDATE BookingArchers SET BaTotpSecret='', BaTotpEnabled=0, BaTotpLastSlot=0 WHERE BaId=$id");
                    safe_w_sql("DELETE FROM BookingSessions WHERE BkArcher=$id");
                    mcp_revoke_account(array('arch'), $id);
                    aut_log('ARCHER_TOTP_RESET', $r->BaLicence);
                    $msgOk = aut_t('UsArc2faReset', $lic);
                } elseif ($action == 'archer_newpwd' && ($r->BaKind ?? '') === 'OTHER') {
                    // Archer without an FFTA licence who forgot their password: no contact is
                    // kept, so the administrator gives them a new one (shown once, here).
                    $pwd = substr(strtr(base64_encode(random_bytes(9)), '+/', 'xy'), 0, 12);   // bytes: ASCII
                    safe_w_sql("UPDATE BookingArchers SET BaPassword=" . StrSafe_DB(password_hash($pwd, PASSWORD_DEFAULT)) . " WHERE BaId=$id");
                    safe_w_sql("DELETE FROM BookingSessions WHERE BkArcher=$id");
                    mcp_revoke_account(array('arch'), $id);
                    aut_log('ARCHER_NEWPWD', $r->BaLicence);
                    $msgOk = aut_t('UsArcNewPwd', array('lic' => $lic, 'pwd' => $pwd));
                } elseif ($action == 'archer_delete') {
                    safe_w_sql("DELETE FROM BookingSessions WHERE BkArcher=$id");
                    mcp_forget_account('arch', $id);
                    // The federation record the archer imported (booking/lib/palmares.php); 1146
                    // tolerated: the table comes with the archer space's schema.
                    safe_w_sql("DELETE FROM BookingPalmares WHERE BpLicence=" . StrSafe_DB($r->BaLicence), false, array(1146));
                    // Its World Archery link and results (booking/lib/wahistory.php).
                    safe_w_sql("DELETE FROM BookingWaAthletes WHERE BxLicence=" . StrSafe_DB($r->BaLicence), false, array(1146));
                    safe_w_sql("DELETE FROM BookingDelegates WHERE BeLicence=" . StrSafe_DB($r->BaLicence) . " OR BeDelegate=" . StrSafe_DB($r->BaLicence), false, array(1146));
                    // Its season goals (booking/lib/goals.php).
                    safe_w_sql("DELETE FROM BookingSeasonGoals WHERE BgLicence=" . StrSafe_DB($r->BaLicence), false, array(1146));
                    if (($r->BaKind ?? '') === 'OTHER') {
                        // Its identity for the online registration (booking/lib/other.php).
                        safe_w_sql("DELETE FROM LookUpEntries WHERE LueCode=" . StrSafe_DB($r->BaLicence)
                            . " AND LueIocCode=" . StrSafe_DB($r->BaCountry) . " AND LueIocCode<>'FRA'");
                    }
                    safe_w_sql("DELETE FROM BookingArchers WHERE BaId=$id");
                    aut_log('ARCHER_DELETE', $r->BaLicence);
                    $msgOk = aut_t('UsArcDeleted', $lic);
                }
            }
        }
    }
}

$users = array();
$q = safe_r_sql("SELECT * FROM AuthUsers ORDER BY AuRole, AuScope, AuUsername");
while ($r = safe_fetch($q)) $users[] = $r;

$sessCount = array();
$q = safe_r_sql("SELECT AsnUser, COUNT(*) AS n FROM AuthSessions
    WHERE AsnLastSeen > DATE_SUB(NOW(), INTERVAL " . AUT_SESSION_IDLE_H . " HOUR) GROUP BY AsnUser");
while ($r = safe_fetch($q)) $sessCount[$r->AsnUser] = intval($r->n);

// ARCHER accounts (when the online registration is installed): one page at a time, searched and
// sorted here — every licensee of the federation may have one.
define('AUS_ARC_LIM', 50);
$arcCols = array('UsColLicence' => 'BaLicence', 'UsColName' => 'BaFamilyName, BaName', 'UsColClub' => 'BaClubCode', 'UsColEmail' => 'BaEmail',
    'UsColActive' => 'BaActive', 'UsColSessions' => 'Connected', 'UsColLastLogin' => 'BaLastLogin', 'UsColCgu' => 'BaCguAt');
$arcQ    = mb_substr(trim((string) ($_GET['aq'] ?? '')), 0, 60);
$arcSort = isset($arcCols[(string) ($_GET['as'] ?? '')]) ? (string) $_GET['as'] : 'UsColName';
$arcDesc = !empty($_GET['ad']);
$arcOff  = max(0, intval($_GET['ap'] ?? 0));
$arcAll  = $arcFound = 0;
$archers = array();
$arcSess = array();
if ($hasArchers) {
    $w = array('1=1');
    foreach (array_slice(preg_split('/\s+/u', $arcQ, -1, PREG_SPLIT_NO_EMPTY), 0, 4) as $x) {
        $like = StrSafe_DB('%' . addcslashes($x, '%_\\') . '%');
        $w[] = "(BaLicence LIKE $like OR BaFamilyName LIKE $like OR BaName LIKE $like OR BaClubCode LIKE $like OR BaClubName LIKE $like OR BaEmail LIKE $like)";
    }
    $w = implode(' AND ', $w);
    $arcAll = intval(safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM BookingArchers"))->n);
    $arcFound = $arcQ === '' ? $arcAll : intval(safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM BookingArchers WHERE $w"))->n);
    if ($arcOff >= $arcFound) $arcOff = 0;
    $by = array();
    foreach (explode(', ', $arcCols[$arcSort]) as $c) $by[] = "$c IS NULL, $c" . ($arcDesc ? ' DESC' : '');   // unknown always last
    $q = safe_r_sql("SELECT BookingArchers.*, COALESCE(Seen, 0) AS Connected FROM BookingArchers
        LEFT JOIN (SELECT BkArcher, COUNT(*) AS Seen FROM BookingSessions
            WHERE BkLastSeen > DATE_SUB(NOW(), INTERVAL 12 HOUR) GROUP BY BkArcher) AS Browsers ON BkArcher = BaId
        WHERE $w ORDER BY " . implode(', ', $by) . ", BaId LIMIT " . AUS_ARC_LIM . " OFFSET $arcOff");
    while ($r = safe_fetch($q)) { $archers[] = $r; $arcSess[intval($r->BaId)] = intval($r->Connected); }
}

// Logs per audience: org = AuthLog, archer = BookingLog. Can be filtered (event + search) + paged.
$LOG_LIM = 150;
$logFetch = function ($table, $p, $ev, $user, $off, $lim, $by = '') {
    $w = "1=1";
    if ($ev !== '')   $w .= " AND {$p}Event = " . StrSafe_DB($ev);
    if ($user !== '') {
        // Searching a licence also finds what it did for others ($by: the author column).
        $like = StrSafe_DB('%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $user) . '%');
        $w .= $by !== '' ? " AND ({$p}User LIKE $like OR $by LIKE $like)" : " AND {$p}User LIKE $like";
    }
    $rs = safe_r_sql("SELECT {$p}When AS w, {$p}User AS u, {$p}IP AS ip, {$p}Event AS ev" . ($by !== '' ? ", $by AS `by`" : '') . "
        FROM $table WHERE $w ORDER BY {$p}Id DESC LIMIT " . (intval($lim) + 1) . " OFFSET " . intval($off));
    $out = array(); while ($r = safe_fetch($rs)) $out[] = $r; return $out;
};
$logEvents = function ($table, $p) {
    $rs = safe_r_sql("SELECT DISTINCT {$p}Event AS ev FROM $table ORDER BY {$p}Event LIMIT 200");
    $out = array(); while ($r = safe_fetch($rs)) if ((string) $r->ev !== '') $out[] = $r->ev; return $out;
};

$oEv = trim((string) ($_GET['oev'] ?? '')); $oU = trim((string) ($_GET['ou'] ?? '')); $oOff = max(0, intval($_GET['ooff'] ?? 0));
$orgLogs = $logFetch('AuthLog', 'Al', $oEv, $oU, $oOff, $LOG_LIM);
$orgMore = count($orgLogs) > $LOG_LIM; if ($orgMore) array_pop($orgLogs);
$orgEvents = $logEvents('AuthLog', 'Al');

// Columns rather than the table alone: BlBy (the author) only exists once the booking schema ran.
$bkLogCols = $hasArchers ? safe_fetch(safe_r_sql("SELECT COUNT(*) AS n, SUM(COLUMN_NAME = 'BlBy') AS hasBy
    FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingLog'")) : null;
$hasBkLog = $bkLogCols && intval($bkLogCols->n) > 0;
$arcLogs = array(); $arcMore = false; $arcEvents = array();
$aEv = trim((string) ($_GET['aev'] ?? '')); $aU = trim((string) ($_GET['au'] ?? '')); $aOff = max(0, intval($_GET['aoff'] ?? 0));
if ($hasBkLog) {
    $arcLogs = $logFetch('BookingLog', 'Bl', $aEv, $aU, $aOff, $LOG_LIM, intval($bkLogCols->hasBy) ? 'BlBy' : '');
    $arcMore = count($arcLogs) > $LOG_LIM; if ($arcMore) array_pop($arcLogs);
    $arcEvents = $logEvents('BookingLog', 'Bl');
}

$roles = aut_roles();
$PAGE_TITLE = aut_t('UsTitle');
$JS_SCRIPT = aut_adm_assets(array(), false);
include('Common/Templates/head.php');
echo aut_adm_open_plain('admin/index.php');
?>
<style>
#aut-tabs { display:flex; flex-wrap:wrap; gap:6px; margin:6px 0 10px; }
#aut-tabs button { padding:6px 14px; border:1px solid #d2d4d6; border-radius:6px;
    background:#f7f7f7; color:#20263d; font-size:14px; cursor:pointer; }
#aut-tabs button:hover { background:#f0f4ff; border-color:#a7d6ff; }
#aut-tabs button.on { background:#0254a8; color:#fff; border-color:#0254a8; }
.aut-pane { display:none; }
.aut-pane.on { display:block; }
.aut-ev { border-bottom:1px dotted currentColor; cursor:help; }
.aut-ev-legend { margin:8px 0 0; }
.aut-ev-legend > summary { cursor:pointer; color:var(--header-dark, #01367c); }
.aut-ev-legend table { margin-top:6px; }
.aut-banner { padding:10px 14px; border-radius:6px; margin:0 0 14px; font-size:14px; }
.aut-banner.ok  { background:#e8f4e8; color:#1a5c1a; border:1px solid #9ccf9c; }
.aut-banner.err { background:#fde8e8; color:#8b1a1a; border:1px solid #e0a0a0; }
.aut-banner.pwd { background:#fff6df; color:#6b5a1a; border:1px solid #e6d18a; }
table.aut-acc th.aut-fold, table.aut-acc th.aut-sort { cursor:pointer; user-select:none; }
table.aut-acc th.aut-sort { white-space:nowrap; }
table.aut-acc .aut-fold-mark::before { content:'\25BE\00A0'; }
table.aut-acc.aut-folded .aut-fold-mark::before { content:'\25B8\00A0'; }
table.aut-acc.aut-folded > tbody + tbody { display:none; }
table.aut-acc th.aut-sort.asc::after, table.aut-acc th.aut-sort-srv.asc::after { content:'\00A0\25B2'; }
table.aut-acc th.aut-sort.desc::after, table.aut-acc th.aut-sort-srv.desc::after { content:'\00A0\25BC'; }
table.aut-acc th.aut-sort-srv { white-space:nowrap; }
table.aut-acc th.aut-sort-srv a { color:inherit; text-decoration:none; }
table.aut-acc th.aut-sort-srv a:hover { text-decoration:underline; }
.aut-pager { margin-left:14px; font-size:13px; }
</style>
<?php
$e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
// A button of a row's form, with a confirmation question in a data attribute (never in the
// script itself, where a name would have to be escaped for JavaScript too).
$btn = function ($form, $action, $label, $confirm = '', $title = '') use ($e) {
    return '<button form="' . $form . '" type="submit"' . ($action !== '' ? ' name="action" value="' . $action . '"' : '')
        . ($title !== '' ? ' title="' . $e($title) . '"' : '')
        . ($confirm !== '' ? ' data-confirm="' . $e($confirm) . '" onclick="return confirm(this.dataset.confirm);"' : '')
        . '>' . $e($label) . '</button>';
};
$cguCell = function ($ver, $at, $resetBtn) use ($e) {
    if (empty($at)) return null;
    $cur = ((string) $ver === (string) aut_legal_version());
    return '<span style="color:' . ($cur ? '#1a5c1a' : '#8a6d1a') . '" title="' . $e(aut_t('UsCguVersionTip', $ver)) . '">v' . $e($ver) . '<br>'
        . $e(aut_job_when($at)) . '</span>'
        . ($cur ? '' : '<br><small style="color:#8a6d1a">(' . $e(aut_t('UsCguAgain')) . ')</small>')
        . $resetBtn;
};
$view = function ($type, $field, $value, $title) use ($e, $CFG) {
    return '<form method="post" action="' . $CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/impersonate.php" style="display:inline;">'
        . aut_csrf_field()
        . '<input type="hidden" name="type" value="' . $type . '">'
        . '<input type="hidden" name="' . $field . '" value="' . $e($value) . '">'
        . '<button type="submit" title="' . $e($title) . '">👁 ' . $e(aut_t('UsView')) . '</button></form>';
};

if ($msgOk)  echo '<div class="aut-banner ok">' . $msgOk . '</div>';
if ($msgErr) echo '<div class="aut-banner err">' . $msgErr . '</div>';
if ($tmpPwd) {
    echo '<div class="aut-banner pwd">' . aut_t('UsTmpPwd', '<b style="font-family:monospace; font-size:16px;">' . htmlspecialchars($tmpPwd) . '</b>') . '</div>';
}

echo '<div id="aut-tabs">'
    . '<button type="button" data-pane="org" class="' . ($activeTab === 'org' ? 'on' : '') . '">🏹 ' . $e(aut_t('UsTabOrg', count($users))) . '</button>'
    . ($hasArchers ? '<button type="button" data-pane="archers" class="' . ($activeTab === 'archers' ? 'on' : '') . '">🎯 ' . $e(aut_t('UsTabArc', $arcAll)) . '</button>' : '')
    . "</div>\n";

// Account tables: the title row folds the table (to reach the log below), every column but
// Actions sorts the rows (script at the end of the page). Values that a cell does not show as
// plain text are given in data-sort; an empty data-sort always goes last.
$foldHead = function ($id, $cols, $label) use ($e) {
    return '<table class="Tabella aut-acc" id="' . $id . '">' . "\n"
        . '<tbody><tr><th class="Title aut-fold" colspan="' . $cols . '" title="' . $e(aut_t('UsFoldTip')) . '">'
        . '<span class="aut-fold-mark"></span>' . $e($label) . "</th></tr></tbody>\n";
};
$sortHead = function ($keys) use ($e) {
    $out = '<tr>';
    foreach ($keys as $k) {
        // Dates, counts and yes/no columns: the most useful order first is "latest / most / yes".
        $desc = in_array($k, array('UsColLastLogin', 'UsColCgu', 'UsColSessions', 'UsCol2fa', 'UsColActive'), true);
        $out .= $k === 'UsColActions' ? '<th class="Title">' . $e(aut_t($k)) . '</th>'
            : '<th class="Title aut-sort"' . ($desc ? ' data-first="desc"' : '') . ' title="' . $e(aut_t('UsSortTip')) . '">' . $e(aut_t($k)) . '</th>';
    }
    return $out . "</tr>\n";
};

/* ---- Organisers ---- */
echo '<div class="aut-pane' . ($activeTab === 'org' ? ' on' : '') . '" id="pane-org">' . "\n"
    . $foldHead('acc-org', 11, aut_t('UsOrgTitle'))
    . '<tbody><tr><td colspan="11" style="font-size:11px;">' . aut_t('UsOrgIntro') . "</td></tr>\n"
    . $sortHead(array('UsColId', 'UsColName', 'UsColEmail', 'UsColRole', 'UsColScope', 'UsColActive', 'UsCol2fa', 'UsColSessions', 'UsColLastLogin', 'UsColCgu', 'UsColActions'))
    . "</tbody>\n<tbody class=\"aut-rows\">\n";
foreach ($users as $u) {
    $isSso = ($u->AuPassword === '');
    $f = 'f' . $u->AuId;
    $name = $e($u->AuUsername);
    $roleOpts = '';
    foreach ($roles as $k => $lbl) $roleOpts .= '<option value="' . $k . '"' . ($u->AuRole == $k ? ' selected' : '') . '>' . $e($lbl) . '</option>';
    $cgu = $cguCell($u->AuCguVer ?? '', $u->AuCguAt ?? '', '');
    echo '<tr>'
        . '<td data-sort="' . $name . '"><b>' . $name . '</b>'
        . ($isSso ? ' <span style="background:#1a4f8b; color:#fff; font-size:9px; padding:1px 6px; border-radius:8px;">SSO</span>' : '')
        . '<form method="post" action="" id="' . $f . '">' . aut_csrf_field()
        . '<input type="hidden" name="id" value="' . $u->AuId . '"><input type="hidden" name="action" value="save"></form></td>'
        . '<td><input form="' . $f . '" type="text" name="name" size="16" value="' . $e($u->AuName) . '"></td>'
        . '<td><input form="' . $f . '" type="text" name="email" size="18" value="' . $e($u->AuEmail) . '"></td>'
        . '<td><select form="' . $f . '" name="role">' . $roleOpts . '</select></td>'
        . '<td><input form="' . $f . '" type="text" name="scope" size="8" value="' . $e($u->AuScope) . '"></td>'
        . '<td class="Center"><input form="' . $f . '" type="checkbox" name="active"' . ($u->AuActive ? ' checked' : '') . '></td>'
        . '<td class="Center" style="white-space:nowrap;" data-sort="' . ($u->AuTotpEnabled ? '1' : '') . '">' . ($u->AuTotpEnabled ? '✅ ' . $btn($f, 'reset2fa', aut_t('UsReset'), aut_t('UsConfirm2fa', $u->AuUsername)) : '—') . '</td>'
        . '<td class="Center" style="white-space:nowrap;" data-sort="' . ($sessCount[$u->AuId] ?? 0) . '">' . ($sessCount[$u->AuId] ?? 0)
        . (!empty($sessCount[$u->AuId]) ? ' ' . $btn($f, 'killsessions', aut_t('UsSignOut'), aut_t('UsConfirmSessions', $u->AuUsername)) : '') . '</td>'
        . '<td class="Center" data-sort="' . $e($u->AuLastLogin) . '">' . ($u->AuLastLogin ? $e(aut_job_when($u->AuLastLogin, 'Y-m-d H:i:s')) : '—') . '</td>'
        . '<td class="Center" style="white-space:nowrap; font-size:11px;" data-sort="' . $e($u->AuCguAt ?? '') . '">'
        . ($cgu !== null ? $cgu : '<span style="color:#a0006d">' . $e(aut_t('UsCguNotAccepted')) . '</span>') . '</td>'
        . '<td class="Center" style="white-space:nowrap;">'
        . $btn($f, '', aut_t('ShSave')) . ' '
        . (!$isSso ? $btn($f, 'resetpwd', aut_t('UsResetPwd'), aut_t('UsConfirmPwd', $u->AuUsername)) . ' ' : '')
        . $btn($f, 'delete', aut_t('UsDelete'), aut_t('UsConfirmDelete', $u->AuUsername))
        . ($u->AuRole != 'ADMIN' ? ' ' . $view('org', 'user', $u->AuUsername, aut_t('UsViewOrgTip')) : '')
        . "</td></tr>\n";
}
if (!count($users)) echo '<tr><td colspan="11" class="Center">' . $e(aut_t('UsNone')) . "</td></tr>\n";
echo "</tbody>\n<tbody>\n";

$roleOpts = '';
foreach ($roles as $k => $lbl) $roleOpts .= '<option value="' . $k . '">' . $e($lbl) . '</option>';
echo '<tr><th class="Title" colspan="11">' . $e(aut_t('UsCreate')) . "</th></tr>\n"
    . '<tr>'
    . '<td><input form="fnew" type="text" name="username" size="14" placeholder="' . $e(aut_t('UsPhId')) . '"></td>'
    . '<td><input form="fnew" type="text" name="name" size="16" placeholder="' . $e(aut_t('UsPhName')) . '"></td>'
    . '<td><input form="fnew" type="text" name="email" size="18" placeholder="' . $e(aut_t('UsPhEmail')) . '"></td>'
    . '<td><select form="fnew" name="role">' . $roleOpts . '</select></td>'
    . '<td><input form="fnew" type="text" name="scope" size="8" placeholder="' . $e(aut_t('UsPhScope')) . '"></td>'
    . '<td colspan="5" style="font-size:10px;">' . $e(aut_t('UsTmpPwdNote')) . '</td>'
    . '<td class="Center"><form method="post" action="" id="fnew">' . aut_csrf_field() . '<input type="hidden" name="action" value="create"></form>'
    . $btn('fnew', '', aut_t('UsCreateBtn')) . '</td>'
    . "</tr>\n</tbody>\n</table>\n";

echo aut_journal_block($CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/', aut_t('UsLogOrg'),
    $orgLogs, $orgMore, $orgEvents, $oEv, $oU, $oOff, $LOG_LIM, 'oev', 'ou', 'ooff', 'org');
echo "</div>\n";

/* ---- Archers ---- */
if ($hasArchers) {
    // Links of the list: the search, the order and the page travel in the address, so that an action
    // on an account comes back to the same place.
    $arcUrl = function ($sort, $desc, $off) use ($e, $arcQ) {
        return $e('?' . http_build_query(array_filter(array('tab' => 'archers', 'aq' => $arcQ, 'as' => $sort, 'ad' => $desc ? 1 : null, 'ap' => $off ?: null), 'strlen')));
    };
    $arcHead = '<tr>';
    foreach (array_keys($arcCols) as $k) {
        $on = $k === $arcSort;
        $first = in_array($k, array('UsColLastLogin', 'UsColCgu', 'UsColSessions', 'UsColActive'), true);   // latest, most, yes: first
        $arcHead .= '<th class="Title aut-sort-srv' . ($on ? ($arcDesc ? ' desc' : ' asc') : '') . '"><a href="' . $arcUrl($k, $on ? !$arcDesc : $first, 0)
            . '" title="' . $e(aut_t('UsSortTip')) . '">' . $e(aut_t($k)) . '</a></th>';
    }
    $arcHead .= '<th class="Title">' . $e(aut_t('UsColActions')) . "</th></tr>\n";
    $arcPager = ' <span class="aut-pager">' . ($arcOff > 0 ? '<a href="' . $arcUrl($arcSort, $arcDesc, max(0, $arcOff - AUS_ARC_LIM)) . '">← ' . $e(aut_t('UsPgPrev')) . '</a> ' : '')
        . $e(aut_t('UsPgOf', array('from' => $archers ? $arcOff + 1 : 0, 'to' => $arcOff + count($archers), 'n' => $arcFound)))
        . ($arcOff + count($archers) < $arcFound ? ' <a href="' . $arcUrl($arcSort, $arcDesc, $arcOff + AUS_ARC_LIM) . '">' . $e(aut_t('UsPgNext')) . ' →</a>' : '') . '</span>';
    echo '<div class="aut-pane' . ($activeTab === 'archers' ? ' on' : '') . '" id="pane-archers">' . "\n"
        . $foldHead('acc-arc', 9, aut_t('UsArcTitle'))
        . '<tbody><tr><td colspan="9" style="font-size:11px;">' . aut_t('UsArcIntro') . "</td></tr>\n"
        . '<tr><td colspan="9"><form method="get" action="" style="display:inline"><input type="hidden" name="tab" value="archers">'
        . '<input type="search" name="aq" size="30" maxlength="60" value="' . $e($arcQ) . '" placeholder="' . $e(aut_t('UsArcSearchPh')) . '" aria-label="' . $e(aut_t('UsArcSearchPh')) . '"> '
        . '<button type="submit">' . $e(aut_t('UsLogFilter')) . '</button></form>'
        . ($arcQ !== '' ? ' <a href="?tab=archers">' . $e(aut_t('UsLogReset')) . '</a>' : '') . $arcPager . "</td></tr>\n"
        . $arcHead . "</tbody>\n<tbody class=\"aut-rows\">\n";
    foreach ($archers as $a) {
        $aid = intval($a->BaId);
        $f = 'a' . $aid;
        $cgu = $cguCell($a->BaCguVer ?? '', $a->BaCguAt ?? '',
            '<br>' . $btn($f, 'archer_resetcgu', aut_t('UsReset'), aut_t('UsConfirmCgu', $a->BaLicence)));
        $aName = $e(trim($a->BaFamilyName . ' ' . $a->BaName));
        echo '<tr>'
            . '<td data-sort="' . $e($a->BaLicence) . '"><b>' . $e($a->BaLicence) . '</b>'
            . '<form method="post" action="" id="' . $f . '">' . aut_csrf_field()
            . '<input type="hidden" name="tab" value="archers"><input type="hidden" name="id" value="' . $aid . '"></form></td>'
            . '<td data-sort="' . $aName . '">' . ($aName ?: '—') . '</td>'
            . '<td data-sort="' . $e($a->BaClubCode) . '">' . ($e($a->BaClubCode) ?: '—') . '</td>'
            . '<td data-sort="' . $e($a->BaEmail) . '">' . ($e($a->BaEmail) ?: '—') . '</td>'
            . '<td class="Center"><input form="' . $f . '" type="checkbox" name="active"' . ($a->BaActive ? ' checked' : '') . '></td>'
            . '<td class="Center" style="white-space:nowrap;" data-sort="' . ($arcSess[$aid] ?? 0) . '">' . ($arcSess[$aid] ?? 0)
            . (!empty($arcSess[$aid]) ? ' ' . $btn($f, 'archer_killsessions', aut_t('UsSignOut'), aut_t('UsConfirmSessions', $a->BaLicence)) : '') . '</td>'
            . '<td class="Center" data-sort="' . $e($a->BaLastLogin) . '">' . ($a->BaLastLogin ? $e(aut_job_when($a->BaLastLogin, 'Y-m-d H:i:s')) : '—') . '</td>'
            . '<td class="Center" style="white-space:nowrap; font-size:11px;" data-sort="' . $e($a->BaCguAt ?? '') . '">'
            . ($cgu !== null ? $cgu : '<span style="color:#a0006d">' . $e(aut_t('UsCguNo')) . '</span>') . '</td>'
            . '<td class="Center" style="white-space:nowrap;">'
            . $btn($f, 'archer_save', aut_t('ShSave')) . ' '
            . $btn($f, 'archer_delete', aut_t('UsDelete'), aut_t('UsConfirmArcDelete', $a->BaLicence)) . ' '
            . $view('archer', 'licence', $a->BaLicence, aut_t('UsViewArcTip'))
            . (!empty($a->BaTotpEnabled) ? ' ' . $btn($f, 'archer_reset2fa', '🔒 ' . aut_t('UsReset2fa'), aut_t('UsConfirmArc2fa', $a->BaLicence), aut_t('UsReset2faTip')) : '')
            . (($a->BaKind ?? '') === 'OTHER' ? ' ' . $btn($f, 'archer_newpwd', aut_t('UsNewPwd'), aut_t('UsConfirmNewPwd', $a->BaLicence)) : '')
            . "</td></tr>\n";
    }
    if (!count($archers)) echo '<tr><td colspan="9" class="Center">' . $e(aut_t($arcQ !== '' ? 'UsArcNoMatch' : 'UsArcNone')) . "</td></tr>\n";
    echo "</tbody>\n</table>\n" . ($arcFound > AUS_ARC_LIM ? '<p>' . $arcPager . '</p>' : '');
    if ($hasBkLog) {
        echo aut_journal_block($CFG->ROOT_DIR . 'Modules/Custom/AUTH/admin/', aut_t('UsLogArc'),
            $arcLogs, $arcMore, $arcEvents, $aEv, $aU, $aOff, $LOG_LIM, 'aev', 'au', 'aoff', 'archers');
    }
    // Pages of the licensee space where no licence could be read (READ_NO_LICENCE,
    // READ_ACTION_NEEDED): metadata only, so that a change of the federation's pages shows here.
    $unexpected = function_exists('bk_ffta_unexpected_all') ? bk_ffta_unexpected_all() : array();
    if ($unexpected) {
        echo '<details class="aut-ev-legend"><summary>' . $e(aut_t('UsFftaPages', count($unexpected))) . '</summary>'
            . '<p style="font-size:11px; margin:6px 0;">' . $e(aut_t('UsFftaPagesHint')) . '</p>'
            . '<table class="Tabella"><tr><th class="Title">' . $e(aut_t('UsLogDate')) . '</th><th class="Title">' . $e(aut_t('UsLogEvent'))
            . '</th><th class="Title">' . $e(aut_t('UsFftaPath')) . '</th><th class="Title">' . $e(aut_t('UsFftaTitle'))
            . '</th><th class="Title">' . $e(aut_t('UsFftaForm')) . "</th></tr>\n";
        foreach ($unexpected as $p) {
            echo '<tr><td style="white-space:nowrap;">' . $e(aut_job_when('@' . intval($p['at'] ?? 0), 'Y-m-d H:i')) . '</td>'
                . '<td>' . $e(($p['stage'] ?? '') === 'action' ? 'READ_ACTION_NEEDED' : 'READ_NO_LICENCE') . '</td>'
                . '<td>' . $e($p['path'] ?? '') . '</td><td>' . $e($p['title'] ?? '') . '</td>'
                . '<td>' . $e(($p['action'] ?? '') . ' [' . implode(', ', (array) ($p['fields'] ?? array())) . ']') . "</td></tr>\n";
        }
        echo "</table></details>\n";
    }
    echo "</div>\n";
}

echo '<script>var AUT_TAB = ' . json_encode($activeTab) . ";</script>\n";
?>
<script>
(function () {
  var active = AUT_TAB;
  var tabs = [].slice.call(document.querySelectorAll('#aut-tabs button'));
  function show(p, moved) {
    if (!document.getElementById('pane-' + p)) p = 'org';
    [].forEach.call(document.querySelectorAll('.aut-pane'), function (x) { x.classList.toggle('on', x.id === 'pane-' + p); });
    tabs.forEach(function (t) { t.classList.toggle('on', t.getAttribute('data-pane') === p); });
    // The address keeps the search and the page of the list until another tab is chosen.
    if (moved) try { history.replaceState(null, '', location.pathname + '?tab=' + p); } catch (e) {}
  }
  tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.getAttribute('data-pane'), true); }); });
  show(active);
})();

// Account tables: fold from the title row, sort by any column. Both choices are remembered
// in this browser (per table); without storage the page simply starts unfolded and unsorted.
(function () {
  function load(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function save(k, v) { try { if (v === null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
  function key(td) {
    if (!td) return '';
    if (td.hasAttribute('data-sort')) return td.getAttribute('data-sort').trim();
    var c = td.querySelector('input[type=checkbox]');
    if (c) return c.checked ? '1' : '';
    c = td.querySelector('select');
    if (c) return c.selectedIndex >= 0 ? c.options[c.selectedIndex].text : '';
    c = td.querySelector('input[type=text]');
    if (c) return c.value.trim();
    return td.textContent.trim();
  }
  function cmp(a, b) {
    var na = Number(a), nb = Number(b);
    if (!isNaN(na) && !isNaN(nb)) return na - nb;
    return a.localeCompare(b, undefined, { numeric: true, sensitivity: 'base' });
  }
  [].forEach.call(document.querySelectorAll('table.aut-acc'), function (table) {
    var foldKey = 'aut_acc_fold_' + table.id, sortKey = 'aut_acc_sort_' + table.id;
    var body = table.querySelector('tbody.aut-rows');
    var heads = [].slice.call(table.querySelectorAll('th.aut-sort'));

    if (load(foldKey) === '1') table.classList.add('aut-folded');
    table.querySelector('th.aut-fold').addEventListener('click', function () {
      var folded = table.classList.toggle('aut-folded');
      save(foldKey, folded ? '1' : null);
    });

    function sortBy(th, dir) {
      var col = th.cellIndex, sign = dir === 'desc' ? -1 : 1;
      var rows = [].slice.call(body.rows).map(function (tr) { return { tr: tr, k: key(tr.cells[col]) }; });
      rows.sort(function (a, b) {
        if (a.k === '' || b.k === '') return a.k === b.k ? 0 : (a.k === '' ? 1 : -1);   // empty always last
        return sign * cmp(a.k, b.k);
      });
      var frag = document.createDocumentFragment();
      rows.forEach(function (r) { frag.appendChild(r.tr); });
      body.appendChild(frag);
      heads.forEach(function (h) { h.classList.remove('asc', 'desc'); });
      th.classList.add(dir);
      save(sortKey, col + ':' + dir);
    }
    heads.forEach(function (th) {
      th.addEventListener('click', function () {
        var dir = th.classList.contains('asc') ? 'desc' : th.classList.contains('desc') ? 'asc'
          : (th.getAttribute('data-first') || 'asc');
        sortBy(th, dir);
      });
    });
    var last = (load(sortKey) || '').split(':');
    heads.forEach(function (th) { if (String(th.cellIndex) === last[0] && /^(asc|desc)$/.test(last[1])) sortBy(th, last[1]); });
  });
})();
</script>
<?php
echo aut_adm_close();
include('Common/Templates/tail.php');
