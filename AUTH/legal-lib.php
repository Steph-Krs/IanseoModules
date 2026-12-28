<?php
/**
 * legal-lib.php — legal notice, terms of use, privacy (GDPR) and cookies of the SERVER.
 *
 * A "shared" server may be run by anyone (federation, league, committee, club, private
 * person…). The legal texts must therefore ADAPT to the operator, and the author of the module
 * cannot be held liable for the use made of third-party servers. Hence:
 *  - the operator fills in their information on an administration page (admin/legal.php),
 *    stored in legal.local.json (NOT versioned);
 *  - the module GENERATES complete texts from that information, in the visitor's language
 *    (languages/<code>.php, keys Lg*), which the operator can read again and override;
 *  - a clear DISCLAIMER appears in the texts: the operator of the server alone is responsible.
 *
 * Loaded only by the pages that need it (legal pages, sign-in, acceptance page, terms guard)
 * — not globally, to weigh nothing.
 */

if (defined('AUT_LEGAL_LOADED')) return;
define('AUT_LEGAL_LOADED', true);

require_once __DIR__ . '/lang-lib.php';
require_once __DIR__ . '/names-lib.php';

/** Legal configuration file (not versioned, specific to each server). */
function aut_legal_file()
{
    return __DIR__ . '/legal.local.json';
}

/** Full legal configuration (with defaults). */
function aut_legal_conf()
{
    static $c = null;
    if ($c !== null) return $c;
    $c = array();
    $f = aut_legal_file();
    if (is_file($f)) {
        $j = json_decode((string) @file_get_contents($f), true);
        if (is_array($j)) $c = $j;
    }
    $c += array('version' => '1', 'updated' => '', 'operator' => array(), 'custom' => array());
    if (!is_array($c['operator'])) $c['operator'] = array();
    if (!is_array($c['custom']))   $c['custom']   = array();
    return $c;
}

/** Saves the legal configuration (overwrites). Returns true when written. */
function aut_legal_save($conf)
{
    $conf['updated'] = date('c');
    $ok = @file_put_contents(aut_legal_file(),
        json_encode($conf, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $ok !== false;
}

/** Current version of the terms of use (raise it to ask for the acceptance again). */
function aut_legal_version()
{
    $v = trim((string) (aut_legal_conf()['version'] ?? '1'));
    return $v !== '' ? $v : '1';
}

/** Operator fields (key => label + help) for the administration form. */
function aut_legal_fields()
{
    $out = array();
    foreach (array('site_name' => 'SiteName', 'name' => 'Name', 'status' => 'Status', 'siret' => 'Siret',
                   'address' => 'Address', 'email' => 'Email', 'phone' => 'Phone', 'publisher' => 'Publisher',
                   'dpo' => 'Dpo', 'host_name' => 'HostName', 'host_address' => 'HostAddress') as $k => $key) {
        $out[$k] = array(aut_t('LgF' . $key), aut_t('LgF' . $key . 'Help'));
    }
    return $out;
}

/** Legal statuses of the operator: stored code => translated label. */
function aut_legal_statuses()
{
    return array('person' => aut_t('AlStatusPerson'), 'association' => aut_t('AlStatusAssociation'),
        'company' => aut_t('AlStatusCompany'), 'public' => aut_t('AlStatusPublic'));
}

/**
 * Stored code of a status. Versions up to 1.1.16 stored the French words: they are read as the
 * matching code, and saved as such at the next save. Any other value is kept as it is.
 */
function aut_legal_status_code($v)
{
    $legacy = array('particulier' => 'person', "soci\u{e9}t\u{e9}" => 'company', 'structure publique' => 'public');
    return $legacy[$v] ?? $v;
}

/** Values of the operator (every key present, empty by default). */
function aut_legal_operator()
{
    $op = aut_legal_conf()['operator'];
    $out = array();
    foreach (array_keys(aut_legal_fields()) as $k) $out[$k] = trim((string) ($op[$k] ?? ''));
    $out['status'] = aut_legal_status_code($out['status']);
    return $out;
}

/**
 * Who a visitor contacts about the server itself (a licence it does not know, for instance): the
 * operator's name from the legal notice — never the organiser of a competition, who has no hand
 * on it — or "the administrator of this server" while the legal notice is not filled in.
 */
function aut_legal_contact()
{
    $name = aut_legal_operator()['name'];
    return $name !== '' ? $name : aut_t('LgContactAdmin');
}

/** Has the operator filled in the bare minimum (name + e-mail)? */
function aut_legal_configured()
{
    $op = aut_legal_operator();
    return $op['name'] !== '' && $op['email'] !== '';
}

/** Legal documents: key => [title, URL slug]. */
function aut_legal_docs()
{
    return array(
        'mentions'       => array(aut_t('LgDocMentions'), 'mentions-legales'),
        'cgu'            => array(aut_t('LgDocCgu'), 'cgu'),
        'confidentialite'=> array(aut_t('LgDocPrivacy'), 'confidentialite'),
        'cookies'        => array(aut_t('LgDocCookies'), 'cookies'),
    );
}

/** Slug → document key (for the URLs). */
function aut_legal_doc_by_slug($slug)
{
    foreach (aut_legal_docs() as $k => $d) if ($d[1] === $slug) return $k;
    return array_key_exists($slug, aut_legal_docs()) ? $slug : '';
}

/** Public URL of a legal document. */
function aut_legal_url($doc)
{
    global $CFG;
    $d = aut_legal_docs()[$doc] ?? null;
    $slug = $d ? $d[1] : $doc;
    return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/legal.php?doc=' . rawurlencode($slug);
}

/* ------------------------------------------------------------------ */
/* Rendering of the texts (editable override, otherwise generation)    */
/* ------------------------------------------------------------------ */

function _le($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/** Value of an operator field for the text (generic fallback when not filled in). */
function _lop($op, $key, $fallback = '')
{
    $v = trim((string) ($op[$key] ?? ''));
    return $v !== '' ? $v : $fallback;
}

/**
 * HTML of a legal document. When the operator typed a custom text (custom[$doc]), it is used
 * as is (turned into paragraphs), followed on the privacy page by what the other modules keep;
 * otherwise the text is GENERATED from the operator's information.
 */
function aut_legal_render($doc)
{
    $conf = aut_legal_conf();
    $custom = trim((string) ($conf['custom'][$doc] ?? ''));
    // what the other modules keep changes with the modules installed: said after a custom text too
    if ($custom !== '') return aut_legal_textify($custom) . ($doc === 'confidentialite' ? aut_legal_modules_html() : '');

    $op = aut_legal_operator();
    switch ($doc) {
        case 'mentions':        return aut_legal_gen_mentions($op);
        case 'cgu':             return aut_legal_gen_cgu($op);
        case 'confidentialite': return aut_legal_gen_confid($op);
        case 'cookies':         return aut_legal_gen_cookies($op);
    }
    return '<p>' . _le(aut_t('LgUnknownDoc')) . '</p>';
}

/** Free text → safe HTML (paragraphs / line breaks, everything escaped). */
function aut_legal_textify($txt)
{
    $blocks = preg_split('/\n{2,}/', trim((string) $txt));
    $h = '';
    foreach ($blocks as $b) {
        $b = trim($b);
        if ($b === '') continue;
        $h .= '<p>' . nl2br(_le($b)) . '</p>';
    }
    return $h ?: '<p></p>';
}

/** Shared disclaimer box (the operator is responsible; module provided "as is"). */
function aut_legal_disclaimer_html($op)
{
    return '<div class="lg-note"><p>' . aut_t('LgDisclaimer', _le(_lop($op, 'name', aut_t('LgOperatorFallback')))) . '</p></div>';
}

/** <h2> title then paragraph, both from the language files (texts with simple markup). */
function aut_legal_section($title, $text)
{
    return '<h2>' . _le(aut_t($title)) . '</h2><p>' . $text . '</p>';
}

/** <ul> of the given keys (texts with simple markup). */
function aut_legal_list($keys)
{
    $h = '<ul>';
    foreach ($keys as $k) $h .= '<li>' . aut_t($k) . '</li>';
    return $h . '</ul>';
}

function aut_legal_gen_mentions($op)
{
    $site = _lop($op, 'site_name', aut_t('LgMSiteFallback'));
    $name = _lop($op, 'name', aut_t('LgMNameFallback'));
    $pub  = _lop($op, 'publisher', $name);
    $h  = '<p>' . aut_t('LgMIntro', _le($site)) . '</p>';
    $h .= '<h2>' . _le(aut_t('LgMPublisherH')) . '</h2><ul>';
    $h .= '<li>' . aut_t('LgMOperator', _le($name)) . ($op['status'] !== '' ? ' (' . _le(aut_legal_statuses()[$op['status']] ?? $op['status']) . ')' : '') . '</li>';
    if ($op['siret'] !== '')   $h .= '<li>' . aut_t('LgMId', _le($op['siret'])) . '</li>';
    if ($op['address'] !== '') $h .= '<li>' . aut_t('LgMAddress', _le($op['address'])) . '</li>';
    if ($op['email'] !== '')   $h .= '<li>' . aut_t('LgMContact', '<a href="mailto:' . _le($op['email']) . '">' . _le($op['email']) . '</a>') . '</li>';
    if ($op['phone'] !== '')   $h .= '<li>' . aut_t('LgMPhone', _le($op['phone'])) . '</li>';
    $h .= '<li>' . aut_t('LgMDirector', _le($pub)) . '</li>';
    $h .= '</ul>';
    $h .= '<h2>' . _le(aut_t('LgMHostingH')) . '</h2>';
    if ($op['host_name'] !== '' || $op['host_address'] !== '') {
        $h .= '<p>' . _le(_lop($op, 'host_name', aut_t('LgMHostFallback'))) . ($op['host_address'] !== '' ? ' — ' . _le($op['host_address']) : '') . '</p>';
    } else {
        $h .= '<p>' . _le(aut_t('LgMHostMissing')) . '</p>';
    }
    $h .= aut_legal_section('LgMIpH', aut_t('LgMIp'));
    $h .= aut_legal_disclaimer_html($op);
    return $h;
}

function aut_legal_gen_cgu($op)
{
    $site = _lop($op, 'site_name', aut_t('LgCSiteFallback'));
    $name = _lop($op, 'name', aut_t('LgOperatorFallback'));
    $h  = '<p>' . aut_t('LgCIntro', array('site' => _le($site), 'name' => _le($name))) . '</p>';
    $h .= aut_legal_section('LgC1H', aut_t('LgC1'));
    $h .= aut_legal_section('LgC2H', aut_t('LgC2'));
    $h .= aut_legal_section('LgC3H', aut_t('LgC3'));
    $h .= aut_legal_section('LgC4H', aut_t('LgC4', _le(aut_legal_url('confidentialite'))));
    $h .= aut_legal_section('LgC5H', aut_t('LgC5'));
    $h .= aut_legal_section('LgC6H', aut_t('LgC6'));
    $h .= aut_legal_section('LgC7H', aut_t('LgC7'));
    $h .= aut_legal_section('LgC8H', aut_t('LgC8'));
    $h .= aut_legal_disclaimer_html($op);
    $h .= '<p class="lg-ver">' . _le(aut_t('LgCVersion', aut_legal_version())) . '</p>';
    return $h;
}

/**
 * What the other modules of Custom/ keep, each in its own words: a module concerned has a
 * privacy.php at its root, returning [[title, text]…] (plain text, in the visitor's language), none
 * when it keeps nothing. The page thus follows the modules of the server, without a change here nor
 * a new acceptance of the terms, which only refer to it. A module switched off is asked too: what it
 * kept is still there.
 */
function aut_legal_modules_html()
{
    $h = '';
    foreach ((array) glob(dirname(__DIR__) . '/*/privacy.php') as $file) {
        foreach (aut_legal_module_sections($file) as $s) {
            if (is_array($s) && isset($s[0], $s[1])) $h .= '<h2>' . _le($s[0]) . '</h2><p>' . nl2br(_le($s[1])) . '</p>';
        }
    }
    return $h;
}

/** The sections a module's privacy.php returns; none when the file fails (the page stays whole). */
function aut_legal_module_sections($file)
{
    try {
        $sections = include $file;
    } catch (Throwable $e) {
        return array();
    }
    return is_array($sections) ? $sections : array();
}

function aut_legal_gen_confid($op)
{
    $name = _lop($op, 'name', aut_t('LgOperatorFallback'));
    $dpo  = _lop($op, 'dpo', _lop($op, 'email', ''));
    $h  = '<p>' . aut_t('LgPIntro') . '</p>';
    $h .= aut_legal_section('LgPControllerH', $op['address'] !== ''
        ? aut_t('LgPControllerAddr', array('name' => _le($name), 'address' => _le($op['address'])))
        : aut_t('LgPController', _le($name)));
    $h .= '<h2>' . _le(aut_t('LgPDataH')) . '</h2>'
        . aut_legal_list(array('LgPData1', 'LgPData2', 'LgPData3', 'LgPData4', 'LgPData5'));
    $h .= '<p>' . aut_t('LgPPassword', _le(aut_legal_url('cookies'))) . '</p>';
    $h .= '<h2>' . _le(aut_t('LgPPurposeH')) . '</h2>'
        . aut_legal_list(array('LgPPurpose1', 'LgPPurpose2', 'LgPPurpose3', 'LgPPurpose4'));
    $h .= aut_legal_section('LgPRecipientsH', aut_t('LgPRecipients'));
    $h .= '<h2>' . _le(aut_t('LgPRetentionH')) . '</h2>'
        . aut_legal_list(array('LgPRetention1', 'LgPRetention2', 'LgPRetention3'));
    if (is_file(__DIR__ . '/trust-lib.php')) {   // payer trust index: described while it is computed
        require_once __DIR__ . '/trust-lib.php';
        $h .= aut_trust_privacy_html();
    }
    if (is_dir(__DIR__ . '/shop')) $h .= aut_legal_section('LgPShopH', aut_t('LgPShop'));   // food & shop
    // check-in desk and equipment check: decisions, draw weights, comments on a participant
    if (is_file(__DIR__ . '/shop/lib/desk.php')) $h .= aut_legal_section('LgPDeskH', aut_t('LgPDesk'));
    // archers without an FFTA licence (booking/lib/other.php): their own account, World Archery
    if (is_file(__DIR__ . '/booking/lib/other.php')) $h .= aut_legal_section('LgPOtherH', aut_t('LgPOther'));
    // map of the competitions: IGN tiles loaded by the visitor's browser (booking/lib/geo.php)
    if (is_file(__DIR__ . '/booking/public/map.php')) $h .= aut_legal_section('LgPMapH', aut_t('LgPMap'));
    // automatic calendar: the calendar application the archer chooses reads their competitions
    if (is_file(__DIR__ . '/booking/public/agenda-feed.php')) $h .= aut_legal_section('LgPIcsH', aut_t('LgPIcs'));
    if (is_file(__DIR__ . '/booking/public/stats-wa.php')) $h .= aut_legal_section('LgPWaH', aut_t('LgPWa'));
    // minimum scores: public national rankings copied for the categories concerned (booking/lib/rankings.php)
    if (is_file(__DIR__ . '/booking/lib/rankings.php')) $h .= aut_legal_section('LgPRankH', aut_t('LgPRank'));
    $h .= aut_legal_modules_html();
    $h .= aut_legal_section('LgPRightsH', aut_t('LgPRights', $dpo !== ''
        ? '<a href="mailto:' . _le($dpo) . '">' . _le($dpo) . '</a>'
        : _le(aut_t('LgPRightsOperator'))));
    if (is_file(__DIR__ . '/booking/public/delete-account.php')) $h .= '<p>' . aut_t('LgPSelfDelete') . '</p>';
    $h .= '<p>' . aut_t('LgPFederation') . '</p>';
    $h .= aut_legal_disclaimer_html($op);
    return $h;
}

function aut_legal_gen_cookies($op)
{
    $h  = '<p>' . aut_t('LgKIntro') . '</p>';
    $h .= '<h2>' . _le(aut_t('LgKUsedH')) . '</h2>'
        . aut_legal_list(is_dir(__DIR__ . '/shop') ? array('LgKSession', 'LgKAudience', 'LgKShop', 'LgKPrefs') : array('LgKSession', 'LgKAudience', 'LgKPrefs'));
    $h .= '<p>' . aut_t('LgKExempt') . '</p>';
    $h .= aut_legal_disclaimer_html($op);
    return $h;
}

/* ------------------------------------------------------------------ */
/* Acceptance of the terms of use (time-stamped + versioned)           */
/* ------------------------------------------------------------------ */

/** Schema: acceptance columns on AuthUsers (organisers). Idempotent. */
function aut_legal_ensure_schema()
{
    static $done = false;
    if ($done) return;
    $done = true;
    aut_table_names();
    $q = safe_r_sql("SHOW COLUMNS FROM AuthUsers LIKE 'AuCguVer'");
    if (!safe_fetch($q)) {
        safe_w_sql("ALTER TABLE AuthUsers
            ADD COLUMN AuCguVer VARCHAR(16) NOT NULL DEFAULT '' AFTER AuLastLogin,
            ADD COLUMN AuCguAt  DATETIME NULL AFTER AuCguVer");
    }
}

/** Has the organiser (AuthUsers.AuUsername) accepted the current version of the terms? */
function aut_legal_org_ok($username)
{
    aut_legal_ensure_schema();
    $r = safe_fetch(safe_r_sql("SELECT AuCguVer FROM AuthUsers WHERE AuUsername = " . StrSafe_DB($username)));
    return $r && (string) $r->AuCguVer === (string) aut_legal_version();
}

/** Records the acceptance by an organiser (server date/time + version). */
function aut_legal_org_record($username)
{
    aut_legal_ensure_schema();
    safe_w_sql("UPDATE AuthUsers SET AuCguVer = " . StrSafe_DB(aut_legal_version()) . ", AuCguAt = UTC_TIMESTAMP()
        WHERE AuUsername = " . StrSafe_DB($username));
}

/**
 * ARCHER side (BookingArchers): the column is created by the booking schema (bk_schema, v19).
 * The value already loaded on the archer object is read (bk_current_archer does SELECT a.*).
 */
function aut_legal_archer_ok($archer)
{
    return $archer && (string) ($archer->BaCguVer ?? '') === (string) aut_legal_version();
}

/** Records the acceptance by an archer (server date/time + version). */
function aut_legal_archer_record($archerId)
{
    safe_w_sql("UPDATE BookingArchers SET BaCguVer = " . StrSafe_DB(aut_legal_version()) . ", BaCguAt = UTC_TIMESTAMP()
        WHERE BaId = " . intval($archerId));
}
