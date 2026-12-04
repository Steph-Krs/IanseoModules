<?php
/**
 * SYNCHRO_FFTA — the FFTA sessions (extranet + Espace Dirigeant), shared by every flow of the
 * module.
 *
 * Two DISTINCT spaces:
 *   - extranet   (extranet.ffta.fr)    → results deposit, creation: ExtranetClient
 *   - dirigeant  (dirigeant.ffta.fr)   → licence holders sync: DirigeantClient
 *
 * Since November 2026 the extranet has no sign-in form: it is entered from an Espace Dirigeant
 * session (ExtranetClient::openFrom()). Signing in therefore always opens the Espace Dirigeant
 * first, and an expired extranet session is reopened silently while the Espace Dirigeant one
 * lives (sfa_ext_session()) — credentials are asked only when both are over.
 *
 * Priority for each space: our own cookie → cookie published by AUTH (FFTA_*_COOKIE convention,
 * same server) → sign-in. Our own cookies are also PUBLISHED under the convention for the other
 * modules. Nothing is stored client side; only session cookies live, in 0600 files destroyed at
 * sign-out.
 */
require_once(__DIR__ . '/ExtranetClient.php');
require_once(__DIR__ . '/DirigeantClient.php');
require_once(__DIR__ . '/mapping.php');   // sfa_normalize(), used by sfa_auth_matching_role()
require_once(__DIR__ . '/lib/lang.php');

/**
 * Target base per space, both in PRODUCTION (validated):
 * 'ext' = extranet — competition creation (calendar) AND TXT results deposit, which share this
 *         single value since the deposit flow moved onto this file;
 * 'dir' = Espace Dirigeant.
 */
function sfa_base(string $space): string
{
    return $space === 'dir'
        ? DirigeantClient::BASE_PROD
        : ExtranetClient::BASE_PROD;
}

/** Keys of the convention (published by AUTH or by us), per space. */
function sfa_conv_keys(string $space): array
{
    return $space === 'dir'
        ? ['FFTA_DIRIGEANT_COOKIE', 'FFTA_DIRIGEANT_BASE']
        : ['FFTA_EXTRANET_COOKIE', 'FFTA_EXTRANET_BASE'];
}

// Our own cookie (made by a sign-in from our pages)

/**
 * File of our own cookie for a space, named after the PHP session id. The core empties $_SESSION
 * each time a competition is opened (CreateTourSession: only AUTH_User and AUTH_Pwd survive) — and
 * a creation ends by opening the new competition — but it keeps the session id: the cookie is found
 * again from it, and the session keys are put back (bug of 0.10.8: signing in again after each
 * creation). The session id is the secret of the visitor; only its hash names the file.
 */
function sfa_own_path(string $space): ?string
{
    $sid = session_id();
    if ($sid === '' || !preg_match('/^[a-z]+$/', $space)) return null;
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'sfa_' . $space . '_' . hash('sha256', 'sfa|' . $space . '|' . $sid);
}

/** Removes the cookie files of sessions gone for more than two days (signed out by expiry). */
function sfa_own_purge(): void
{
    foreach ((array) glob(rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'sfa_*') as $f) {
        if (is_file($f) && filemtime($f) < time() - 2 * 86400) @unlink($f);
    }
}

function sfa_own_cookie(string $space, bool $create = false): ?string
{
    $key = 'SFA_COOKIE_' . $space;
    if ($create) {
        sfa_own_cookie_destroy($space);
        sfa_own_purge();
        $f = sfa_own_path($space) ?? tempnam(sys_get_temp_dir(), 'sfa_' . $space . '_');
        @touch($f);
        @chmod($f, 0600);
        $_SESSION[$key] = $f;
        sfa_publish_own($space);

        return $f;
    }

    $f = $_SESSION[$key] ?? null;
    if ($f && file_exists($f)) return $f;
    // The session was emptied by the opening of a competition: same session id, same file.
    $f = sfa_own_path($space);
    if ($f && is_file($f) && filesize($f) > 0) {
        $_SESSION[$key] = $f;
        sfa_publish_own($space);
        return $f;
    }

    return null;
}

function sfa_own_cookie_destroy(string $space): void
{
    $key = 'SFA_COOKIE_' . $space;
    $f = $_SESSION[$key] ?? sfa_own_path($space);
    if ($f && file_exists($f)) {
        @unlink($f);
    }
    unset($_SESSION[$key]);

    // unpublished only when the convention pointed at OUR cookie (never AUTH's)
    [$ck, $bk] = sfa_conv_keys($space);
    if (($_SESSION[$ck] ?? null) === $f) {
        unset($_SESSION[$ck], $_SESSION[$bk]);
    }
}

/** Publishes our cookie under the convention (for the other modules), unless AUTH already did. */
function sfa_publish_own(string $space): void
{
    [$ck, $bk] = sfa_conv_keys($space);
    if (!empty($_SESSION[$ck]) && rtrim($_SESSION[$bk] ?? '', '/') === rtrim(sfa_base($space), '/')) {
        return;   // already published (by AUTH, most likely): not overwritten
    }
    $own = $_SESSION['SFA_COOKIE_' . $space] ?? null;
    if ($own && file_exists($own)) {
        $_SESSION[$ck] = $own;
        $_SESSION[$bk] = sfa_base($space);
    }
}

// Cookie published by another module (AUTH), when it is for the same server

function sfa_shared_cookie(string $space): ?string
{
    [$ck, $bk] = sfa_conv_keys($space);
    $c = $_SESSION[$ck] ?? '';
    $b = $_SESSION[$bk] ?? '';
    // not to be mistaken for our own publication
    if ($c !== '' && $c === ($_SESSION['SFA_COOKIE_' . $space] ?? null)) {
        return null;
    }

    return ($c !== '' && rtrim($b, '/') === rtrim(sfa_base($space), '/') && file_exists($c)) ? $c : null;
}

function sfa_any_cookie(string $space): ?string
{
    return sfa_own_cookie($space) ?? sfa_shared_cookie($space);
}

function sfa_is_shared(string $space): bool
{
    return sfa_own_cookie($space) === null && sfa_shared_cookie($space) !== null;
}

// One sign-in: opens both spaces, keeps both cookies

/**
 * Opens the extranet from an Espace Dirigeant session, in our own extranet cookie.
 * Returns ExtranetClient::openFrom()'s answer, plus 'client' when it succeeded.
 */
function sfa_ext_open(string $dirCookie): array
{
    $client = new ExtranetClient(sfa_own_cookie('ext', true), sfa_base('ext'));
    $r = $client->openFrom($dirCookie, sfa_base('dir'));
    if (!$r['ok']) {
        sfa_own_cookie_destroy('ext');

        return $r;
    }

    return $r + ['client' => $client];
}

/**
 * Signs in to the Espace Dirigeant (MFA included) and, when asked, opens the extranet from it.
 * The credentials are wiped here. Returns the state per requested space:
 * ['ext'=>['ok'=>,'msg'=>,'roles'=>], 'dir'=>['ok'=>,'msg'=>]].
 *
 * @param array $spaces subset of ['ext','dir'] (default: both). The Espace Dirigeant is signed in
 *                      to in every case: it is the only way into the extranet.
 */
function sfa_login(string $user, string $pass, string $otp = '', array $spaces = ['ext', 'dir']): array
{
    $res = [];

    $dir = new DirigeantClient(sfa_own_cookie('dir', true), sfa_base('dir'));
    $d = $dir->login($user, $pass, $otp);   // Fortify MFA handled
    if (!$d['ok']) {
        sfa_own_cookie_destroy('dir');
    }

    // bytes: every byte of the secrets is overwritten
    $user = str_repeat("\0", max(1, strlen($user)));
    $pass = str_repeat("\0", max(1, strlen($pass)));
    $otp  = str_repeat("\0", max(1, strlen($otp)));
    unset($user, $pass, $otp);

    if (in_array('dir', $spaces, true)) {
        $res['dir'] = $d;
    }
    if (in_array('ext', $spaces, true)) {
        if ($d['ok']) {
            $e = sfa_ext_open(sfa_own_cookie('dir'));
            unset($e['client']);
            $res['ext'] = $e;
        } else {
            $res['ext'] = $d;   // the Espace Dirigeant refusal says why
        }
    }

    return $res;
}

/**
 * Extranet session for a page, opened again through the Espace Dirigeant if needed:
 * [$res, $client, $shared]. $res = ExtranetClient::session($page) when a session lives, or the
 * reason it does not ('wait', 'offline', 'blocked' are passed on as they are: the session is not
 * dead then). $client is null when no session could be had.
 */
function sfa_ext_session(string $page = ExtranetClient::LIST_PAGE): array
{
    $f = sfa_any_cookie('ext');
    if ($f) {
        $shared = sfa_is_shared('ext');
        $client = new ExtranetClient($f, sfa_base('ext'));
        $res    = $client->session($page);
        if ($res['ok'] || !empty($res['wait']) || !empty($res['offline']) || !empty($res['blocked'])) {
            return [$res, $client, $shared];
        }
        if (!$shared) {
            sfa_own_cookie_destroy('ext');   // AUTH's cookie is not ours: never touched
        }
    }

    // No live extranet session: through the gateway, while an Espace Dirigeant session lives.
    $dir = sfa_any_cookie('dir');
    if (!$dir) {
        return [['ok' => false], null, false];
    }
    $r = sfa_ext_open($dir);
    if (!$r['ok']) {
        if (!empty($r['wait']) || !empty($r['offline']) || !empty($r['blocked'])) {
            return [$r, null, false];
        }

        return [['ok' => false], null, false];
    }
    $client = $r['client'];
    // The gateway lands on the home page: the page asked for gives its own context.
    $res = ($page === '/') ? ['ok' => true, 'roles' => $r['roles']] : $client->session($page);

    return [$res, $res['ok'] ? $client : null, false];
}

/** Destroys our cookies only (never AUTH's). */
function sfa_logout(): void
{
    sfa_own_cookie_destroy('ext');
    sfa_own_cookie_destroy('dir');
}

// Extranet role following the AUTH view (no choice to make on the page when AUTH is present)

/**
 * Is AUTH (the accounts module) active for this session? Same condition as the creation guard
 * (create.php / ajax-create.php): installed (USERAUTH) AND its bootstrap ran (AUTH_ENABLE), so
 * AUTH_ROLE / AUTH_SCOPE are in the session.
 */
function sfa_auth_present(): bool
{
    global $CFG;

    return !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']);
}

/**
 * Name of the active AUTH structure (role + scope), as known from dirigeant.ffta.fr (AUTH_VIEWS,
 * published by aut_session_apply — the same source of names as the extranet, both run by the
 * FFTA). AUTH's label is "Name (code)" for CD / CR / CLUB (aut_ffta_map_structure): the part in
 * brackets is dropped. '' when it cannot be told (no AUTH, no matching view).
 */
function sfa_auth_view_name(): string
{
    $role  = $_SESSION['AUTH_ROLE']  ?? '';
    $scope = (string) ($_SESSION['AUTH_SCOPE'] ?? '');
    foreach (($_SESSION['AUTH_VIEWS'] ?? []) as $v) {
        if (($v['role'] ?? '') === $role && (string) ($v['scope'] ?? '') === $scope) {
            return trim(preg_replace('/\s*\([^)]*\)\s*$/', '', (string) ($v['label'] ?? '')));
        }
    }

    return '';
}

/**
 * Extranet role value (chxMxDrx) matching the current AUTH view (AUTH_ROLE), or null without
 * AUTH or without a match among the roles offered.
 *
 * The extranet labels carry the LEVEL (federation, department, region, club) but no affiliation
 * number. For a level with a single candidate that is enough. For CLUB, one account may manage
 * SEVERAL clubs (real case: an account both "Gestionnaire Club Club Fédération" — a real
 * administrative structure, not a decoy to drop — AND manager of an archery club): the NAME of
 * the active AUTH structure (sfa_auth_view_name) decides, the only reliable signal since the
 * extranet gives no affiliation number in its labels.
 */
function sfa_auth_matching_role(array $roles): ?string
{
    $authRole = $_SESSION['AUTH_ROLE'] ?? '';
    $pattern  = [
        'FED'   => '/F[ée]d[ée]ration/iu',   // administrator view: the federation is the closest
        'ADMIN' => '/F[ée]d[ée]ration/iu',
        'CR'    => '/R[ée]gional|Ligue/iu',
        'CD'    => '/D[ée]partement(al)?/iu',
        'CLUB'  => '/Club/iu',
    ][$authRole] ?? null;

    if ($pattern === null) {
        return null;
    }

    $candidates = [];
    foreach ($roles as $r) {
        // "Mes informations personnelles": account management, not a level of the organisation.
        if (preg_match('/informations personnelles/iu', $r['label'])) {
            continue;
        }
        if (preg_match($pattern, $r['label'])) {
            $candidates[] = $r;
        }
    }

    if (!$candidates) {
        return null;
    }
    if (count($candidates) === 1) {
        return $candidates[0]['value'];
    }

    // Several candidates at one level (CLUB, typically): the name decides.
    $name = sfa_normalize(sfa_auth_view_name());
    if ($name !== '') {
        foreach ($candidates as $c) {
            if (strpos(sfa_normalize($c['label']), $name) !== false) {
                return $c['value'];
            }
        }
    }

    return $candidates[0]['value'];   // fallback: the first one when the name does not decide
}

/**
 * With AUTH, switches the extranet role to its current view (silently, nothing to choose) and
 * returns the roles as they are now. Without AUTH, or without a match, returns the roles given:
 * the selector of the page is then the only way.
 */
function sfa_sync_role_with_auth(ExtranetClient $client, array $roles): array
{
    if (!sfa_auth_present()) {
        return $roles;
    }
    $target = sfa_auth_matching_role($roles);
    if ($target === null) {
        return $roles;
    }

    $current = null;
    foreach ($roles as $r) {
        if (!empty($r['selected'])) {
            $current = $r['value'];
            break;
        }
    }
    if ($current === $target) {
        return $roles;
    }

    $sw = $client->switchRole($target);

    return !empty($sw['ok']) ? $sw['roles'] : $roles;
}

/**
 * A client ready for a space, from the session there is, or a JsonOut error.
 * 'ext' → ExtranetClient, 'dir' → DirigeantClient.
 */
function sfa_client(string $space)
{
    $f = sfa_any_cookie($space);
    if (!$f) {
        JsonOut([
            'error'   => 1,
            'ok'      => false,
            'msg'     => sfa_text($space === 'dir' ? 'ErrNoSessionDir' : 'ErrNoSessionExt'),
            'relogin' => true,
        ]);
    }

    return $space === 'dir'
        ? new DirigeantClient($f, sfa_base($space))
        : new ExtranetClient($f, sfa_base($space));
}
