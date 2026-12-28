<?php
/**
 * AUTH module — one person, two spaces: switching between the organiser space and the archer
 * space without signing in again.
 *
 * 1. Both sessions live side by side in the same PHP session (AUTH_User/AUTH_Pwd for the
 *    organiser, BK_Token for the archer). The core empties the PHP session each time a
 *    competition is opened (CreateTourSession keeps AUTH_User and AUTH_Pwd only), which used to
 *    sign the archer out. The archer session is therefore also remembered in the organiser's
 *    session row (AuthSessions.AsnBkSession = BookingSessions.BkId) and put back when its token
 *    is gone: a new token is drawn and the row's hash replaced (tokens are only ever stored
 *    hashed). Only the holder of the valid organiser session of this browser gets it back.
 * 2. An organiser account may be linked to an archer account (AuthUsers.AuArcher = BaId), so
 *    that the organiser opens their archer space without signing in to the licensee space:
 *    automatic when the officers' space identifier is the licence number itself, otherwise
 *    offered to the person once both spaces were open in the same browser and the archer's
 *    family name is in the organiser account's name (a shared club computer must not link two
 *    people). The person can remove the link from their archer space (Security).
 *    Never the other way round: the organiser rights come from the officers' space, read at each
 *    organiser sign-in.
 *
 * No dependency on lib.php: also loaded by the archer space ($SKIP_AUTH).
 */

if (defined('AUT_SPACE_LOADED')) return;
define('AUT_SPACE_LOADED', true);

/** Is a booking (archer space) installed next to AUTH? */
function aut_space_booking_present()
{
    return is_file(__DIR__ . '/booking/lib/archer.php');
}

/** Hash of the archer token of this PHP session, or ''. */
function aut_space_bk_hash()
{
    $t = (string) ($_SESSION['BK_Token'] ?? '');
    // bytes: tokens are ASCII hex
    return ($t !== '' && strlen($t) === 64 && ctype_xdigit($t)) ? hash('sha256', $t) : '';
}

/**
 * The organiser session of this PHP session, checked again (token, expiry, active account), or
 * null: AsnId, AsnBkSession, AsnRole, AsnScope, AuId, AuUsername, AuName, AuPassword, AuArcher, AuRole,
 * AuScope. Never a volunteer.
 */
function aut_space_org_session()
{
    $user = (string) ($_SESSION['AUTH_User'] ?? '');
    $token = (string) ($_SESSION['AUTH_Pwd'] ?? '');
    // bytes: tokens are ASCII hex
    if ($user === '' || strpos($user, 'vol:') === 0 || strlen($token) !== 64) return null;
    $abs = defined('AUT_SESSION_ABS_D') ? AUT_SESSION_ABS_D : 7;
    $idle = defined('AUT_SESSION_IDLE_H') ? AUT_SESSION_IDLE_H : 12;
    $q = safe_r_sql("SELECT AsnId, AsnBkSession, AsnRole, AsnScope, AuId, AuUsername, AuName, AuPassword, AuArcher, AuRole, AuScope
        FROM AuthSessions INNER JOIN AuthUsers ON AuId = AsnUser
        WHERE AsnTokenHash = '" . hash('sha256', $token) . "' AND AuUsername = " . StrSafe_DB($user) . " AND AuActive = 1
          AND AsnCreated >= DATE_SUB(NOW(), INTERVAL $abs DAY) AND AsnLastSeen >= DATE_SUB(NOW(), INTERVAL $idle HOUR)", false, true);
    return $q ? (safe_fetch($q) ?: null) : null;
}

/**
 * Gives this PHP session the archer session $bkId again, under a new token. False when that
 * session expired, was closed or its account disabled.
 */
function aut_space_restore($bkId)
{
    $bkId = intval($bkId);
    if ($bkId <= 0) return false;
    $abs = defined('BK_SESSION_ABS_D') ? BK_SESSION_ABS_D : 7;
    $idle = defined('BK_SESSION_IDLE_H') ? BK_SESSION_IDLE_H : 12;
    $q = safe_r_sql("SELECT BkId FROM BookingSessions INNER JOIN BookingArchers ON BaId = BkArcher
        WHERE BkId = $bkId AND BaActive = 1
          AND BkCreated >= DATE_SUB(NOW(), INTERVAL $abs DAY) AND BkLastSeen >= DATE_SUB(NOW(), INTERVAL $idle HOUR)", false, true);
    if (!$q || !safe_fetch($q)) return false;
    $token = bin2hex(random_bytes(32));
    safe_w_sql("UPDATE BookingSessions SET BkTokenHash = '" . hash('sha256', $token) . "', BkLastSeen = NOW() WHERE BkId = $bkId");
    $_SESSION['BK_Token'] = $token;
    $_SESSION['AUT_BK_BOUND'] = hash('sha256', $token);
    return true;
}

/**
 * Organiser page: remembers the archer session of this browser in the organiser session row,
 * or puts it back when the core emptied the PHP session. $asnId / $asnBk: the organiser
 * session row already read by the bootstrap. One query at most, none in the usual case.
 */
function aut_space_bind($asnId, $asnBk)
{
    if (!aut_space_booking_present()) return;
    $asnId = intval($asnId);
    $asnBk = intval($asnBk);
    $hash = aut_space_bk_hash();
    if ($hash !== '') {
        if (($_SESSION['AUT_BK_BOUND'] ?? '') === $hash) return;
        $q = safe_r_sql("SELECT BkId FROM BookingSessions WHERE BkTokenHash = '$hash'", false, true);
        $r = $q ? safe_fetch($q) : null;
        $bk = $r ? intval($r->BkId) : 0;
        if ($bk !== $asnBk) safe_w_sql("UPDATE AuthSessions SET AsnBkSession = " . ($bk ?: 'NULL') . " WHERE AsnId = $asnId");
        $_SESSION['AUT_BK_BOUND'] = $hash;
        return;
    }
    if ($asnBk > 0 && !aut_space_restore($asnBk)) {
        safe_w_sql("UPDATE AuthSessions SET AsnBkSession = NULL WHERE AsnId = $asnId");
    }
}

/** Archer page without an archer token: puts back the one remembered by the organiser session. */
function aut_space_restore_for_archer()
{
    if (!empty($_SESSION['BK_Token']) || empty($_SESSION['AUTH_Pwd'])) return;
    $s = aut_space_org_session();
    if ($s && intval($s->AsnBkSession) > 0 && !aut_space_restore(intval($s->AsnBkSession))) {
        safe_w_sql("UPDATE AuthSessions SET AsnBkSession = NULL WHERE AsnId = " . intval($s->AsnId));
    }
}

/** Remembers at once a just opened archer session in the organiser session row. */
function aut_space_remember_now()
{
    $s = aut_space_org_session();
    if ($s) {
        unset($_SESSION['AUT_BK_BOUND']);
        aut_space_bind($s->AsnId, $s->AsnBkSession);
    }
}

/** Words of a name for the comparison: lower case, no accents, in alphabetical order, one space between them. */
function aut_space_words($s)
{
    $s = mb_strtolower((string) $s, 'UTF-8');
    if (class_exists('Normalizer')) $s = preg_replace('/\p{Mn}/u', '', Normalizer::normalize($s, Normalizer::FORM_D));
    $w = preg_split('/[^\p{L}]+/u', $s, -1, PREG_SPLIT_NO_EMPTY);
    sort($w);
    return implode(' ', $w);
}

/**
 * May this organiser account be linked to this archer account without a second proof? Same
 * licence as the officers' space identifier (the federation proved both), or the very same name:
 * family name and given name, every word of them and no other, in any order. A family name found
 * inside a longer text is not enough: two people sharing a computer may share it.
 */
function aut_space_same_person($org, $archer)
{
    if (strcasecmp(trim((string) $org->AuUsername), trim((string) $archer->BaLicence)) === 0) return true;
    if (trim((string) ($archer->BaFamilyName ?? '')) === '' || trim((string) ($archer->BaName ?? '')) === '') return false;
    return aut_space_words($archer->BaFamilyName . ' ' . $archer->BaName) === aut_space_words($org->AuName ?? '');
}

/** The organiser account linked to an archer account, or null (AuId, AuUsername, AuName). */
function aut_space_org_of_archer($baId)
{
    $q = safe_r_sql("SELECT AuId, AuUsername, AuName FROM AuthUsers WHERE AuArcher = " . intval($baId) . " AND AuActive = 1 LIMIT 1", false, true);
    return $q ? (safe_fetch($q) ?: null) : null;
}

function aut_space_link($auId, $baId)
{
    safe_w_sql("UPDATE AuthUsers SET AuArcher = NULL WHERE AuArcher = " . intval($baId));
    safe_w_sql("UPDATE AuthUsers SET AuArcher = " . intval($baId) . " WHERE AuId = " . intval($auId));
}

function aut_space_unlink_archer($baId)
{
    safe_w_sql("UPDATE AuthUsers SET AuArcher = NULL WHERE AuArcher = " . intval($baId));
}

/**
 * Archer home: should the link be offered? Both spaces open in this browser, not linked yet,
 * same person (aut_space_same_person) and not declined during this visit. Returns the
 * organiser session row, or null.
 */
function aut_space_link_offer($archer)
{
    if (!empty($_SESSION['AUT_LINK_NO']) || !empty($archer->BK_IMP)) return null;
    $s = aut_space_org_session();
    if (!$s || intval($s->AuArcher) === intval($archer->BaId)) return null;
    return aut_space_same_person($s, $archer) ? $s : null;
}
