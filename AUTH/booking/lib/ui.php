<?php
/**
 * lib/ui.php — HTML shell of the archer space (public side).
 *
 * This space does NOT go through Common/Templates/head.php: that template renders the
 * organiser menu and expects an open competition. The page is therefore standalone, in the
 * colours of the charter (see CHARTE_GRAPHIQUE.md), with CSS scoped by #bk (no style shared
 * between modules). Texts: lib/lang.php (bk_t).
 */

if (defined('BK_UI_LOADED')) return;
define('BK_UI_LOADED', true);

require_once __DIR__ . '/lang.php';
require_once dirname(__DIR__, 2) . '/theme-lib.php';   // light or dark
require_once dirname(__DIR__, 2) . '/season-lib.php';  // seasonal decor

function bk_e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/**
 * Escaped text whose web addresses (http, https, www.) become links opening in a new tab: the
 * details the organiser types next to a means of payment (an online payment page, a pot…).
 * $esc: escaping of the text around and inside the links (bk_e by default; the PDF has its own).
 */
function bk_linkify($s, $esc = null)
{
    $s = (string) $s;
    $esc = $esc ?: 'bk_e';
    if (!preg_match_all('~\b(?:https?://|www\.)[^\s<>"]+~iu', $s, $m, PREG_OFFSET_CAPTURE)) return $esc($s);
    $out = ''; $pos = 0;
    foreach ($m[0] as $hit) {
        list($url, $at) = $hit;
        $url = rtrim($url, '.,;:!?)');   // trailing punctuation belongs to the sentence
        $href = stripos($url, 'www.') === 0 ? 'https://' . $url : $url;
        // bytes: preg offsets are byte offsets, so the cuts fall between characters
        $out .= $esc(substr($s, $pos, $at - $pos))
            . '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener nofollow">' . $esc($url) . '</a>';
        $pos = $at + strlen($url);   // bytes, as above
    }
    return $out . $esc(substr($s, $pos));   // bytes, as above
}

/**
 * Like bk_linkify(), plus e-mail addresses (mailto:, with $subject when given) and phone numbers
 * (tel:) — for the free texts the organiser types, read on screen and on a phone. French numbers
 * (01 23 45 67 89, 01.23.45.67.89, +33 1 23 45 67 89) and international ones written with "+".
 */
function bk_linkify_contact($s, $subject = '', $esc = null)
{
    $s = (string) $s;
    $esc = $esc ?: 'bk_e';
    $re = '~(?<mail>[A-Za-z0-9._%+\-]+@[A-Za-z0-9\-]+(?:\.[A-Za-z0-9\-]+)*\.[A-Za-z]{2,})'
        . '|(?<url>\b(?:https?://|www\.)[^\s<>"]+)'
        . '|(?<tel>(?<![\d+])(?:(?:\+33\s?|0)[1-9](?:[\s.\-]?\d{2}){4}|\+\d{1,3}(?:[\s.\-]?\d){7,12})(?!\d))~u';
    if (!preg_match_all($re, $s, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) return $esc($s);
    $out = ''; $pos = 0;
    foreach ($m as $hit) {
        list($txt, $at) = $hit[0];
        if (isset($hit['url']) && $hit['url'][1] >= 0 && $hit['url'][0] !== '') {
            $txt = rtrim($txt, '.,;:!?)');   // trailing punctuation belongs to the sentence
            $href = stripos($txt, 'www.') === 0 ? 'https://' . $txt : $txt;
            $a = '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener nofollow">';
        } elseif (isset($hit['mail']) && $hit['mail'][1] >= 0 && $hit['mail'][0] !== '') {
            $href = 'mailto:' . $txt . ($subject !== '' ? '?subject=' . rawurlencode($subject) : '');
            $a = '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">';
        } else {
            $a = '<a href="tel:' . htmlspecialchars(preg_replace('/[^\d+]/', '', $txt), ENT_QUOTES, 'UTF-8') . '">';
        }
        // bytes: preg offsets are byte offsets, so the cuts fall between characters
        $out .= $esc(substr($s, $pos, $at - $pos)) . $a . $esc($txt) . '</a>';
        $pos = $at + strlen($txt);   // bytes, as above
    }
    return $out . $esc(substr($s, $pos));   // bytes, as above
}

function bk_public_url($page = '')
{
    global $CFG;
    return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/public/' . $page;
}

/**
 * Absolute address of a public page for what leaves the server: invitation, its QR code, links
 * to copy, calendar file. Short form (https://host/competition.php?t=138) when the web server
 * says it redirects it — "SetEnv IANSEO_SHORT_URLS 1" next to the RewriteRules of
 * serveur/apache/ianseo-ssl.conf —, the module's own path otherwise (XAMPP, server not set up).
 * Navigation inside the module keeps bk_public_url(): the short forms are only redirections.
 */
function bk_share_url($page)
{
    global $CFG;
    static $short = array('competition.php' => 'competition.php', 'mandate.php' => 'invitation.php');
    // bytes: ASCII server variables
    $scheme = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
    // The Host header comes from the client: host name, port or IPv6 brackets only.
    $base = $scheme . '://' . (preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')) ?: 'localhost');
    $parts = explode('?', (string) $page, 2);
    $on = !empty($_SERVER['IANSEO_SHORT_URLS']) || !empty($_SERVER['REDIRECT_IANSEO_SHORT_URLS']) || getenv('IANSEO_SHORT_URLS');
    if ($on && isset($short[$parts[0]])) {
        return $base . $CFG->ROOT_DIR . $short[$parts[0]] . (isset($parts[1]) ? '?' . $parts[1] : '');
    }
    return $base . bk_public_url($page);
}

/** Navigation icon (inline SVG, stroke = current colour). On a phone the text label is
 *  hidden and only the icon stays, to fit the width. */
function bk_nav_icon($name)
{
    static $p = array(
        'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 9.5V20h14V9.5"/>',
        'cal'  => '<rect x="3" y="4.5" width="18" height="16" rx="2"/><path d="M3 9h18M8 2.5v4M16 2.5v4"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="M4 6h.01M4 12h.01M4 18h.01"/>',
        'club' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 19.5c0-3 2.7-5 5.5-5s5.5 2 5.5 5"/><path d="M16.5 5.6a3.2 3.2 0 010 5.6M17 14.6c2.3.5 3.5 2.2 3.5 4.4"/>',
        'out'  => '<path d="M15 4.5h4.5v15H15"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h9"/>',
        'flag' => '<path d="M5 21V4M5 4h11l-2 3.5L16 11H5"/>',
        'stat' => '<path d="M4 20V4M4 20h16"/><path d="M8 20v-5M13 20v-9M18 20v-3"/>',
        'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/>',
        'map'  => '<path d="M12 21s-6-5.3-6-10a6 6 0 1112 0c0 4.7-6 10-6 10z"/><circle cx="12" cy="11" r="2.2"/>',
        'link' => '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>',
        'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="11" r="2"/><path d="M5.5 16c.5-1.6 1.6-2.4 3-2.4s2.5.8 3 2.4M14 10h4M14 13.5h4"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 018 0v3"/>',
        'vol'  => '<path d="M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z"/>',
        'brief'=> '<rect x="3" y="7.5" width="18" height="12" rx="2"/><path d="M9 7.5V5.5h6v2M3 12.5h18"/>',
    );
    $inner = $p[$name] ?? '';
    return '<svg class="bk-nav-ic" width="17" height="17" viewBox="0 0 24 24" fill="none"'
         . ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"'
         . ' aria-hidden="true">' . $inner . '</svg>';
}

/**
 * Organiser space of the same person, in the account menu (AUTH space-lib.php): the ianseo
 * home when their organiser session of this browser is still valid, else the organiser sign-in
 * with the identifier filled in when an organiser account is linked to this archer. Nothing
 * otherwise, nor during an administrator's observation.
 */
function bk_org_space_url($archer)
{
    global $CFG;
    static $cache = array();
    $lib = dirname(__DIR__, 2) . '/space-lib.php';
    if (!$archer || !empty($archer->BK_IMP) || !is_file($lib)) return '';
    $id = intval($archer->BaId);
    if (isset($cache[$id])) return $cache[$id];
    require_once $lib;
    $url = '';
    if (aut_space_org_session()) {
        $url = $CFG->ROOT_DIR;
    } elseif ($org = aut_space_org_of_archer($id)) {
        $url = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/login.php?p=org&u=' . rawurlencode((string) $org->AuUsername);
    }
    return $cache[$id] = $url;
}

/**
 * Items of the archer's account menu, top to bottom: report, licence (profile for an archer
 * without an FFTA licence), volunteer space (only while one of their posts is open), organiser
 * space (bk_org_space_url), security, light or dark (a button: theme-lib.php), sign out. The same list feeds the menu under the name in
 * the top bar and the "Account" item of the phone bottom bar.
 */
function bk_account_items($archer)
{
    $items = array(array('url' => bk_public_url('tickets.php'), 'icon' => 'flag', 'label' => bk_t('NavReport'), 'title' => bk_t('NavReportTitle')));
    $items[] = array('url' => bk_public_url('profile.php'), 'icon' => 'user', 'label' => bk_t('OtProfileTitle'));
    if (($archer->BaKind ?? 'FFTA') !== 'OTHER') {
        $items[] = array('url' => bk_public_url('licence.php'), 'icon' => 'card', 'label' => bk_t('NavLicence'), 'blank' => true);
    }
    if (empty($archer->BK_IMP) && ($vol = bk_vol_competitions($archer))) {
        $items[] = array('url' => bk_vol_url($vol), 'icon' => 'vol', 'label' => bk_t('NavVolOpen'));
    }
    if (($org = bk_org_space_url($archer)) !== '') {
        $items[] = array('url' => $org, 'icon' => 'brief', 'label' => bk_t('NavOrgOpen'), 'title' => aut_t('BkOrgSpaceTitle'),
            'phone' => aut_t('BkOrgSpacePhone'));
    }
    $items[] = array('url' => bk_public_url('security.php'), 'icon' => 'lock', 'label' => bk_t('NavSecurity'));
    require_once dirname(__DIR__, 2) . '/mcp/lib/hooks.php';
    if (mcp_on('arch')) $items[] = array('url' => bk_public_url('assistants.php'), 'icon' => 'link', 'label' => bk_t('NavAssistants'));
    $items[] = array('html' => aut_theme_menu_item() . aut_season_menu_item());
    $items[] = array('url' => bk_public_url('logout.php'), 'icon' => 'out', 'label' => bk_t('NavLogout'));
    return $items;
}

/** Links of the account menu; $phone adds the phone-only line under a label. */
function bk_account_links(array $items, $phone)
{
    $html = '';
    foreach ($items as $it) {
        if (isset($it['html'])) { $html .= $it['html']; continue; }
        $html .= '<a href="' . bk_e($it['url']) . '"' . (isset($it['title']) ? ' title="' . bk_e($it['title']) . '"' : '')
            . (!empty($it['blank']) ? ' target="_blank" rel="noopener"' : '') . '>' . bk_nav_icon($it['icon'])
            . '<span>' . bk_e($it['label']) . ($phone && !empty($it['phone']) ? '<small>' . bk_e($it['phone']) . '</small>' : '')
            . "</span></a>\n";
    }
    return $html;
}

/** Opens and closes the account menus (top bar and phone bar): click, a touch beside, Escape. */
function bk_account_script()
{
    return '  <script>(function () { [].forEach.call(document.querySelectorAll("[data-bk-menu]"), function (b) {'
        . ' var p = document.getElementById(b.getAttribute("aria-controls"));'
        . ' function set(o) { p.classList.toggle("open", o); b.setAttribute("aria-expanded", o ? "true" : "false"); }'
        . ' b.addEventListener("click", function (e) { e.stopPropagation(); set(!p.classList.contains("open")); });'
        . ' document.addEventListener("click", function (e) { if (p.classList.contains("open") && !p.contains(e.target)) set(false); });'
        . ' document.addEventListener("keydown", function (e) { if (e.key === "Escape") set(false); }); }); })();</script>' . "\n";
}

/**
 * Page head. $layout:
 *  - 'card' : centred card (sign-in, errors);
 *  - 'page' : full width with the navigation bar (signed-in space).
 */
function bk_head($title, $layout = 'page', $meta = '')
{
    $archer = function_exists('bk_current_archer') ? bk_current_archer() : null;
    echo '<!DOCTYPE html>' . "\n" . '<html lang="' . bk_e(mb_substr(aut_lang_code(), 0, 2)) . '">' . "\n<head>\n"
        . '<meta charset="utf-8">' . "\n" . '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
        . '<title>' . bk_e($title) . ' — ' . bk_e(bk_t('ShellTitle')) . "</title>\n"
        . '<link rel="stylesheet" href="' . bk_e(bk_public_url('assets/bk.css')) . '?v=' . bk_e(bk_version()) . '">' . "\n" . $meta
        . aut_theme_css() . aut_theme_head() . aut_motion_head() . aut_season_head()
        . "</head>\n<body>\n" . '<div id="bk" class="bk-' . bk_e($layout) . '">' . "\n";

    // Maintenance coming: the same warning as on the organiser side, so that nobody loses a
    // registration being made. Function of the parent AUTH module, called IF it exists; it
    // returns an empty string while no window is planned or near.
    $mnt = function_exists('aut_maintenance_notice') ? aut_maintenance_notice() : '';
    if ($mnt !== '') echo '  <div class="bk-maint">⏳ ' . bk_e($mnt) . "</div>\n";

    if (function_exists('bk_impersonating') && ($imp = bk_impersonating())) {
        echo '  <div class="bk-imp">👁 ' . bk_e(bk_t('ImpView')) . ' — <b>' . bk_e((string) ($imp['label'] ?? '')) . '</b> — '
            . bk_e(bk_t('ImpReadOnly')) . ' <a class="bk-imp-x" href="'
            . bk_e($GLOBALS['CFG']->ROOT_DIR . 'Modules/Custom/AUTH/admin/impersonate.php?exit=1&aut_csrf='
                . rawurlencode((string) ($_SESSION['AUT_CSRF'] ?? '')))
            . '">' . bk_e(bk_t('ImpExit')) . "</a>\n  </div>\n";
    }

    if ($layout === 'page') {
        echo '  <header class="bk-top">' . "\n" . '    <a class="bk-brand" href="' . bk_e(bk_public_url()) . '">'
            . bk_e(bk_t('Brand')) . "</a>\n";
        if ($archer) {
            $acct = bk_account_items($archer);
            $link = function ($page, $icon, $title, $label, $class = '') {
                return '        <a' . ($class !== '' ? ' class="' . $class . '"' : '') . ' href="' . bk_e(bk_public_url($page))
                    . '" title="' . bk_e($title) . '">' . bk_nav_icon($icon) . '<span class="bk-nav-lab">' . bk_e($label) . "</span></a>\n";
            };
            echo '      <nav class="bk-nav">' . "\n"
                . $link('', 'home', bk_t('NavHome'), bk_t('NavHome'))
                . $link('calendar.php', 'cal', bk_t('NavCalendar'), bk_t('NavCalendar'))
                . $link('map.php', 'map', bk_t('NavMap'), bk_t('NavMap'))
                . $link('registrations.php', 'list', bk_t('NavMyRegs'), bk_t('NavMyRegs'))
                . $link('stats.php', 'stat', bk_t('NavStatsTitle'), bk_t('NavStats'))
                . (bk_is_manager() ? $link('club.php', 'club', bk_t('NavClub'), bk_t('NavClub')) : '')
                // The name opens the account menu: on hover (bk.css) or on a click (bk_account_script).
                . '        <div class="bk-acct"><button type="button" class="bk-who" data-bk-menu aria-haspopup="true" aria-expanded="false"'
                . ' aria-controls="bk-acct-pop">' . bk_nav_icon('user') . '<span>' . bk_e($archer->BaName . ' ' . $archer->BaFamilyName)
                . '</span><span class="bk-caret" aria-hidden="true">▾</span></button>' . "\n"
                . '          <div class="bk-acct-pop" id="bk-acct-pop"><div class="bk-acct-list">' . "\n"
                . bk_account_links($acct, false) . "          </div></div>\n        </div>\n"
                . "      </nav>\n";
        }
        echo "  </header>\n";
        if ($archer) echo bk_live_banner($archer);
        if ($archer) {
            $cur = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            $on = function ($f) use ($cur) { return $cur === $f ? ' on' : ''; };
            echo '  <nav class="bk-botnav" aria-label="' . bk_e(bk_t('NavAria')) . '">' . "\n"
                . '    <a class="bk-bn' . $on('index.php') . '" href="' . bk_e(bk_public_url()) . '">' . bk_nav_icon('home')
                . '<span>' . bk_e(bk_t('BotHome')) . "</span></a>\n"
                . '    <a class="bk-bn' . $on('registrations.php') . '" href="' . bk_e(bk_public_url('registrations.php')) . '">' . bk_nav_icon('list')
                . '<span>' . bk_e(bk_t('BotRegs')) . "</span></a>\n"
                . '    <a class="bk-bn bk-bn-center' . $on('calendar.php') . '" href="' . bk_e(bk_public_url('calendar.php')) . '">'
                . '<span class="bk-bn-ic">' . bk_nav_icon('cal') . '</span><span>' . bk_e(bk_t('NavCalendar')) . "</span></a>\n"
                . '    <a class="bk-bn' . (strpos($cur, 'stats') === 0 ? ' on' : '') . '" href="' . bk_e(bk_public_url('stats.php')) . '">' . bk_nav_icon('stat')
                . '<span>' . bk_e(bk_t('BotStats')) . "</span></a>\n"
                . '    <button type="button" class="bk-bn bk-bn-acct" data-bk-menu aria-haspopup="true" aria-expanded="false"'
                . ' aria-controls="bk-bn-pop">' . bk_nav_icon('user') . '<span>' . bk_e(bk_t('BotAccount')) . "</span></button>\n"
                . '    <div class="bk-bn-pop" id="bk-bn-pop">' . "\n" . bk_account_links($acct, true) . "    </div>\n"
                . "  </nav>\n" . bk_account_script() . aut_theme_script();
        }
    } else {
        echo aut_theme_corner() . aut_theme_script();
    }
    echo '  <main class="bk-main">' . "\n";
}

/**
 * Competitions the archer is registered in that take place today (local date of each one),
 * still reachable on the archer side.
 */
function bk_live_competitions($archer)
{
    if (empty($archer->BaLicence) || !function_exists('bk_clean_licence')) return array();
    require_once __DIR__ . '/clock.php';
    $today = bk_local_today_sql('ToTimeZone');
    $rs = safe_r_sql("SELECT DISTINCT ToId, ToName, ToWhenFrom
        FROM BookingRegistrations
        INNER JOIN Entries ON EnId = BrEnId
        INNER JOIN Tournament ON ToId = BrTournament
        INNER JOIN BookingCompetitions ON BcTournament = ToId
        WHERE BrLicence = " . StrSafe_DB(bk_clean_licence($archer->BaLicence)) . "
          AND BcOpen = 1 AND $today BETWEEN ToWhenFrom AND ToWhenTo
        ORDER BY ToWhenFrom, ToName", false, true);
    $out = array();
    while ($rs && ($r = safe_fetch($rs))) $out[] = $r;
    return $out;
}

/**
 * Competitions where the archer volunteers with a post open to them now (shop/lib/posts.php):
 * the quick access to the volunteer space. One guarded query for everybody else — the shop's
 * libraries load only for an archer of a team, and its tables may not exist yet.
 */
function bk_vol_competitions($archer)
{
    static $cache = array();
    $id = intval($archer->BaId ?? 0);
    if ($id <= 0) return array();
    if (isset($cache[$id])) return $cache[$id];
    // By the account, or by the licence for a volunteer the organiser added (shp_staff_archer_sql).
    $lic = bk_clean_licence($archer->BaLicence ?? '');
    $rs = safe_r_sql("SELECT SfId FROM ShopStaff WHERE SfKind = 'LICENSEE' AND SfStatus = 'active'
        AND (SfArcher = $id" . ($lic !== '' ? " OR (SfArcher = 0 AND SfLicence = " . StrSafe_DB($lic) . ")" : '') . ") LIMIT 1", false, true);
    if (!$rs || !safe_fetch($rs)) return $cache[$id] = array();
    require_once dirname(__DIR__, 2) . '/shop/lib/posts.php';
    return $cache[$id] = shp_archer_volunteer_tours($archer);
}

/** Address of the volunteer space for these competitions: the one, or the choice among them. */
function bk_vol_url(array $tours)
{
    global $CFG;
    return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/shop/staff/enter.php' . (count($tours) === 1 ? '?t=' . intval($tours[0]['tour']) : '');
}

/**
 * Banners closed by the archer ($kind: 'ids' competitions taking place, 'vol' volunteer space).
 * Kept in the PHP session with the sign-in they were closed in: the next sign-in has another
 * token, so the banners come back on their own.
 */
function bk_live_hidden($kind = 'ids')
{
    $h = $_SESSION['BK_LiveHidden'] ?? null;
    $tok = function_exists('bk_current_token_hash') ? bk_current_token_hash() : '';
    return (is_array($h) && $tok !== '' && ($h['tok'] ?? '') === $tok) ? array_map('intval', (array) ($h[$kind] ?? array())) : array();
}

function bk_live_hide(array $tourIds, $kind = 'ids')
{
    $tok = bk_current_token_hash();
    $tourIds = array_filter(array_map('intval', $tourIds), function ($x) { return $x > 0; });
    if ($tok === '' || !$tourIds) return;
    $h = $_SESSION['BK_LiveHidden'] ?? null;
    if (!is_array($h) || ($h['tok'] ?? '') !== $tok) $h = array('tok' => $tok);
    $h[$kind] = array_values(array_unique(array_merge(bk_live_hidden($kind), $tourIds)));
    $_SESSION['BK_LiveHidden'] = $h;
}

/**
 * Banner on every page of the archer space while one of their competitions takes place —
 * except on the pages of that competition (any page opened with its id: the competition
 * itself, its documents, a registration to it…), and once the archer closed it.
 *
 * Under it, the volunteer space while one of their posts is open (user's choice, 2026-10-12):
 * one banner, to the competition or to the choice among several — except on the home page,
 * which always shows the same link under the archer's name.
 */
function bk_live_banner($archer)
{
    $self = intval($_GET['t'] ?? $_POST['t'] ?? $_GET['comp'] ?? 0);
    $hidden = bk_live_hidden();
    $html = '';
    if (!defined('BK_VOL_BOX')) {
        $volHidden = bk_live_hidden('vol');
        $vol = array_values(array_filter(bk_vol_competitions($archer), function ($v) use ($volHidden) {
            return !in_array($v['tour'], $volHidden, true);
        }));
        if ($vol) {
            $html .= '  <div class="bk-live bk-live-vol" data-k="vol" data-t="' . implode(',', array_column($vol, 'tour')) . '"><a class="bk-live-a" href="'
                . bk_e(bk_vol_url($vol)) . '"><span>' . bk_e(bk_t('VolNow')) . '</span> <b>'
                . bk_e(count($vol) === 1 ? $vol[0]['name'] : bk_t('VolMany', count($vol))) . '</b><span class="bk-live-go">'
                . bk_e(bk_t(count($vol) === 1 ? 'LiveOpen' : 'VolChoose')) . ' →</span></a>'
                . '<button type="button" class="bk-live-x" title="' . bk_e(bk_t('LiveHide')) . '" aria-label="'
                . bk_e(bk_t('LiveHide')) . '">×</button></div>' . "\n";
        }
    }
    foreach (bk_live_competitions($archer) as $c) {
        $id = intval($c->ToId);
        if ($id === $self || in_array($id, $hidden, true)) continue;
        $html .= '  <div class="bk-live" data-t="' . $id . '"><a class="bk-live-a" href="'
            . bk_e(bk_public_url('competition.php?t=' . $id)) . '">'
            . '<span class="bk-live-dot" aria-hidden="true"></span><span>' . bk_e(bk_t('LiveNow')) . '</span> <b>'
            . bk_e($c->ToName) . '</b><span class="bk-live-go">' . bk_e(bk_t('LiveOpen')) . ' →</span></a>'
            . '<button type="button" class="bk-live-x" title="' . bk_e(bk_t('LiveHide')) . '" aria-label="'
            . bk_e(bk_t('LiveHide')) . '">×</button></div>' . "\n";
    }
    if ($html === '' || !function_exists('bk_csrf_token')) return $html;
    return $html . '  <script>
  document.querySelectorAll(".bk-live-x").forEach(function (b) {
    b.addEventListener("click", function () {
      var box = b.parentNode, f = new FormData();
      f.append("t", box.getAttribute("data-t"));
      f.append("k", box.getAttribute("data-k") || "");
      f.append("bk_csrf", ' . json_encode(bk_csrf_token()) . ');
      var gone = function () { box.parentNode.removeChild(box); };
      if (window.AutMotion) AutMotion.hide(box, gone); else gone();
      if (window.fetch) fetch(' . json_encode(bk_public_url('live-hide.php')) . ', { method: "POST", body: f, credentials: "same-origin" });
    });
  });
  </script>' . "\n";
}

/** Whether the page shows a folding discipline filter (bk_disc_fold_btn): bk_foot adds its script. */
function bk_disc_fold_used($set = false)
{
    static $used = false;
    if ($set) $used = true;
    return $used;
}

function bk_foot()
{
    if (bk_disc_fold_used()) {
        // Phone: the discipline chips fold behind their button (CSS in bk.css, class "open").
        echo '<script>[].forEach.call(document.querySelectorAll(".bk-disc-btn"), function (b) {'
            . ' b.addEventListener("click", function () { var open = b.closest(".bk-fold").classList.toggle("open");'
            . ' b.setAttribute("aria-expanded", open ? "true" : "false"); }); });</script>' . "\n";
    }
    // A label that wraps keeps its box as wide as the room it had, not as its longest line: the
    // buttons of the block titles are set to their widest line (measured line by line) — narrower,
    // or wider when a long word overflowed the squeezed box — and kept at that width.
    echo '<script>(function () { var bs = document.querySelectorAll(".bk-block-h .bk-btn"); if (!bs.length) return;'
        . ' function fit() { [].forEach.call(bs, function (b) { b.style.width = ""; b.style.flexShrink = ""; }); [].forEach.call(bs, function (b) {'
        . ' var r = document.createRange(); r.selectNodeContents(b); var ls = {};'
        . ' [].forEach.call(r.getClientRects(), function (c) { if (!c.width) return; var k = Math.round(c.top);'
        . ' ls[k] = ls[k] ? [Math.min(ls[k][0], c.left), Math.max(ls[k][1], c.right)] : [c.left, c.right]; });'
        . ' var k = Object.keys(ls); if (k.length < 2) return; var w = 0; k.forEach(function (t) { w = Math.max(w, ls[t][1] - ls[t][0]); });'
        . ' var cs = getComputedStyle(b); w += parseFloat(cs.paddingLeft) + parseFloat(cs.paddingRight)'
        . ' + parseFloat(cs.borderLeftWidth) + parseFloat(cs.borderRightWidth) + 1;'
        . ' if (Math.abs(w - b.getBoundingClientRect().width) > 1) { b.style.width = Math.ceil(w) + "px"; b.style.flexShrink = "0"; } }); }'
        . ' var q = 0; fit(); addEventListener("resize", function () { cancelAnimationFrame(q); q = requestAnimationFrame(fit); });'
        . ' if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit); })();</script>' . "\n";
    echo "  </main>\n</div>\n</body>\n</html>\n";
}

/** Version of the module — breaks the browser cache of the assets after an update. */
function bk_version()
{
    static $v = null;
    if ($v === null) {
        // The AUTH module's version.json: booking has had none of its own since it was merged
        // into AUTH, and reading that missing file gave "0" forever — stylesheets and scripts
        // then never changed address, and browsers kept the old ones after an update.
        $j = json_decode((string) @file_get_contents(dirname(__DIR__, 2) . '/version.json'), true);
        $v = (is_array($j) && !empty($j['version'])) ? $j['version'] : '0';
        // Plus the date of the latest script or stylesheet: Apache sends them without any cache
        // header, so a browser keeps a file as long as its address stays the same — a script
        // changed without a new version number (local work, a fix regrouped before publishing)
        // was never reloaded.
        $t = 0;
        foreach (array('/public/assets/', '/admin/assets/') as $dir) {
            foreach ((array) glob(dirname(__DIR__) . $dir . '*.{js,css}', GLOB_BRACE) as $f) $t = max($t, (int) @filemtime($f));
        }
        if ($t) $v .= '-' . base_convert((string) $t, 10, 36);
    }
    return $v;
}

/**
 * Is the signed-in archer the manager of a club? Decides whether the menu entry shows.
 * lib/club.php is loaded only if present: the shell must work on a page without it.
 */
function bk_is_manager()
{
    static $r = null;
    if ($r !== null) return $r;
    $r = false;
    $a = function_exists('bk_current_archer') ? bk_current_archer() : null;
    if ($a) {
        if (!function_exists('bk_manager_scopes')) {
            $f = __DIR__ . '/club.php';
            if (is_file($f)) require_once $f;
        }
        if (function_exists('bk_manager_scopes')) $r = (bool) bk_manager_scopes($a);
    }
    return $r;
}

/**
 * Title of the home page: a greeting that follows the time of day and the room on the screen. The
 * page is sent with the plain "Hello"; its script, run before anything is drawn, replaces it by one
 * of the greetings of the moment (HomeHi… texts, separated by " | ") that fits on one line. The time
 * is the visitor's own (overseas archers), and it changes from one hour and one day to the next.
 * Nothing is stored, nothing is asked of the server.
 */
function bk_greeting($name)
{
    $name = trim((string) $name);
    $html = '<h1>' . bk_t('HomeHello', bk_e($name)) . '</h1>';
    if ($name === '') return $html;
    $texts = array();
    foreach (array('Night', 'Early', 'Morning', 'Noon', 'Afternoon', 'Evening') as $slot) {
        $texts[] = explode(' | ', bk_t('HomeHi' . $slot, $name));
    }
    return $html . '<script>(function (h, t) {
  var d = new Date(), H = d.getHours(), day = Math.floor((d - d.getTimezoneOffset() * 60000) / 86400000);
  var list = t[H < 5 || H >= 22 ? 0 : H < 9 ? 1 : H < 12 ? 2 : H < 14 ? 3 : H < 18 ? 4 : 5], plain = h.textContent;
  h.style.whiteSpace = "nowrap";
  list = list.filter(function (s) { h.textContent = s; return h.scrollWidth <= h.clientWidth; });
  h.style.whiteSpace = "";
  // The space French puts before "?" and "!" never sends them to a line of their own.
  h.textContent = list.length ? list[(day + H) % list.length].replace(/ ([?!])/, "\u00a0$1") : plain;
})(document.currentScript.previousElementSibling, ' . json_encode($texts, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . ');</script>';
}

/** Short date, day first (2026-08-15 → 15/08/2026). */
function bk_date_fr($d)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', trim((string) $d), $m)) return '';
    return $m[3] . '/' . $m[2] . '/' . $m[1];
}

/** "15/08/2026 at 09:30" in the visitor's language; the date alone when there is no time (00:00). */
function bk_date_time($dt)
{
    $d = bk_date_fr($dt);
    if ($d === '' || !preg_match('/^\d{4}-\d{2}-\d{2}[ T](\d{2}):(\d{2})/', trim((string) $dt), $m)) return $d;
    if ($m[1] === '00' && $m[2] === '00') return $d;
    return bk_t('DateAt', array('date' => $d, 'time' => date(bk_t('TimeFormat'), mktime(intval($m[1]), intval($m[2]), 0, 1, 1, 2000))));
}

/** "on 15/08/2026" or "from 13/08/2026 to 16/08/2026", in the visitor's language. */
function bk_date_range($from, $to)
{
    $f = bk_date_fr($from);
    $t = bk_date_fr($to);
    if ($f === '' && $t === '') return '';
    if ($f === '' || $f === $t) return bk_t('DateOn', $f ?: $t);
    if ($t === '') return bk_t('DateOn', $f);
    return bk_t('DateFromTo', array('from' => $f, 'to' => $t));
}

function bk_msg($type, $text)
{
    return '<div class="bk-msg bk-msg-' . bk_e($type) . '">' . bk_e($text) . '</div>';
}

/** Redirects then ends the script (never any output before a header). */
function bk_redirect($page)
{
    header('Location: ' . bk_public_url($page));
    exit;
}

/**
 * "Seen from another account" (administrator, read only): refuses any write. Called by
 * public/boot.php on every POST during an observation. Renders a standalone message and
 * ends — no data is changed.
 */
function bk_impersonation_block()
{
    header('HTTP/1.1 403 Forbidden');
    $imp  = function_exists('bk_impersonating') ? bk_impersonating() : null;
    $back = htmlspecialchars((string) ($_SERVER['HTTP_REFERER'] ?? bk_public_url()), ENT_QUOTES, 'UTF-8');
    bk_head(bk_t('ImpBlockTitle'), 'card');
    echo '<div class="bk-msg bk-msg-err" style="text-align:center">👁 <b>' . bk_e(bk_t('ImpBlockHead')) . '</b><br>'
       . bk_t('ImpBlockText', bk_e((string) ($imp['label'] ?? bk_t('ImpThisArcher'))))
       . '<br><br><a class="bk-btn" href="' . $back . '">' . bk_e(bk_t('Back')) . '</a></div>';
    bk_foot();
    exit;
}

/**
 * A place in a page that another module of Custom/ may fill: its slots.php returns a function
 * ($name, $ctx) giving HTML, or ''. Nothing is shown when no module fills it.
 * $ctx: what the page knows that may help ('disc' => discipline, 'region' => league, 'tour').
 */
function bk_slot($name, array $ctx = array())
{
    static $fill = null;
    if ($fill === null) {
        $fill = array();
        foreach ((array) glob(dirname(__DIR__, 3) . '/*/slots.php') as $file) {
            if (aut_module_off(basename(dirname($file)))) continue;
            $fn = include $file;
            if (is_callable($fn)) $fill[] = $fn;
        }
    }
    $html = '';
    foreach ($fill as $fn) $html .= (string) $fn((string) $name, $ctx);
    return $html;
}

/** Requires a signed-in licensee; to the sign-in otherwise. Then the terms-of-use guard. */
function bk_require_archer()
{
    $a = bk_current_archer();
    if (!$a) {
        // Back to this page after signing in (a link given to the archers, such as the page of a
        // competition): AUTH's login.php reads it, see bk_next_after_login(). Only our own page
        // name and its query are kept — the address is rebuilt from them, never taken as is.
        $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && preg_match('/^[a-z0-9_-]+\.php$/i', $page)
            && !in_array($page, array('login.php', 'logout.php', 'index.php'), true) && mb_strlen($query) <= 300) {
            $_SESSION['BK_NEXT'] = array('page' => $page . ($query !== '' ? '?' . $query : ''), 'at' => time());
        }
        bk_redirect('login.php');
    }
    // Terms of use: acceptance required (timestamped, versioned), except on the acceptance page
    // itself (no loop). legal-lib.php lives in the parent AUTH module. Skipped during an
    // administrator's observation: they cannot accept anything for the licensee (POST blocked)
    // and would be stuck on legal-accept.php.
    if (empty($a->BK_IMP)
        && basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'legal-accept.php') {
        require_once dirname(__DIR__, 2) . '/legal-lib.php';
        // Only when the operator has set up the legal information (see the organiser guard).
        if (aut_legal_configured() && !aut_legal_archer_ok($a)) bk_redirect('legal-accept.php');
    }
    // Audience measurement (aggregated) — the archer is counted by identity, with no cookie.
    // stats-usage.php lives in the parent AUTH module; guarded and isolated.
    require_once dirname(__DIR__, 2) . '/stats-usage.php';
    if (empty($a->BK_IMP) && function_exists('aut_track')) aut_track('archer', $a->BaId);   // nothing counted while observing
    return $a;
}
