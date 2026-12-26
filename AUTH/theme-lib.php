<?php
/**
 * theme-lib.php — light or dark look of AUTH's own pages: the sign-in page, the archer space, the
 * phone pages of the points of sale and the legal pages.
 *
 * These pages do not use ianseo's stylesheets, so this has nothing to do with the THEME module
 * (organiser screens): neither needs the other.
 *
 * HOW. The pages' stylesheets write every colour as var(--bk-<role>, <light colour>). In light,
 * nothing defines these variables: the pages are drawn with the light colours, exactly as before.
 * assets/dark.css gives them their dark values, and is linked with media="screen" in dark, or
 * only while the device is set to dark in automatic mode. So there is no script to wait for, no
 * flash of white, and nothing changes on paper.
 *
 * THE CHOICE. Automatic until the visitor uses the button. It is kept in a cookie of this
 * installation, "dark" or "light", written by the browser itself; choosing what the device already
 * shows goes back to automatic (cookie removed), so the page keeps following the device.
 * An archer signed in also has it kept with their account (prefs-lib.php), which then comes first, on
 * every device. The cookie goes on giving its look to the sign-in page of this one.
 */

require_once __DIR__ . '/prefs-lib.php';

/** Name of the cookie, one per installation: browsers do not tell ports apart. */
function aut_theme_cookie()
{
    global $CFG;
    return 'aut_theme_' . hash('crc32b', (string) ($_SERVER['HTTP_HOST'] ?? '') . '|' . (string) ($CFG->ROOT_DIR ?? '/'));
}

/** 'auto', 'light' or 'dark': the choice of the archer signed in, else the one of this browser. */
function aut_theme_mode()
{
    $v = aut_archer_pref_get('look');
    if ($v !== null) {
        if ($v !== ($_SESSION['BK_LOOK'] ?? '')) $_SESSION['BK_LOOK'] = $v;
    } elseif (!function_exists('bk_current_archer') && !empty($_SESSION['BK_Token'])) {
        $v = $_SESSION['BK_LOOK'] ?? '';   // legal pages: they do not load the accounts
    }
    if (!in_array($v, array('auto', 'light', 'dark'), true)) $v = $_COOKIE[aut_theme_cookie()] ?? '';
    return in_array($v, array('light', 'dark'), true) ? $v : 'auto';
}

/** Cookie of a few minutes: the button was used without being signed in. */
function aut_theme_new_cookie()
{
    return str_replace('aut_theme_', 'aut_theme_new_', aut_theme_cookie());
}

/** At sign-in: what was chosen on the sign-in page a moment ago is the latest choice, the account takes it. */
function aut_theme_adopt($archer)
{
    global $CFG;
    $new = aut_theme_new_cookie();
    if (empty($_COOKIE[$new])) return;
    $v = $_COOKIE[aut_theme_cookie()] ?? '';
    aut_archer_pref_set($archer, 'look', in_array($v, array('light', 'dark'), true) ? $v : 'auto');
    unset($_COOKIE[$new]);
    if (!headers_sent()) setcookie($new, '', array('expires' => 1, 'path' => $CFG->ROOT_DIR ?: '/', 'samesite' => 'Lax'));
}

/** Address of a file of AUTH/assets/, changed with the file. */
function aut_theme_asset($file)
{
    global $CFG;
    return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/assets/' . $file . '?v=' . base_convert((string) (int) @filemtime(__DIR__ . '/assets/' . $file), 10, 36);
}

/** Transitions of what unfolds, moves or appears on the archer pages (assets/motion.js). */
function aut_motion_head()
{
    return '<script defer src="' . htmlspecialchars(aut_theme_asset('motion.js'), ENT_QUOTES) . '"></script>' . "\n";
}

/** End of the head of a page: the dark stylesheet, after the page's own ones. */
function aut_theme_head()
{
    $mode = aut_theme_mode();
    $media = array('auto' => 'screen and (prefers-color-scheme: dark)', 'dark' => 'screen', 'light' => 'not all');
    $scheme = array('auto' => 'light dark', 'dark' => 'dark', 'light' => 'light');
    return '<meta name="color-scheme" id="aut-scheme" content="' . $scheme[$mode] . '">' . "\n"
        . '<link rel="stylesheet" id="aut-dark" href="' . htmlspecialchars(aut_theme_asset('dark.css'), ENT_QUOTES) . '" media="' . $media[$mode] . '">' . "\n";
}

/** The two drawings of the button, the one to show being chosen by the stylesheet (moon in light, sun in dark). */
function aut_theme_icons($size = 17)
{
    $svg = '<svg class="%s" width="' . intval($size) . '" height="' . intval($size) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>';
    return sprintf($svg, 'bk-nav-ic aut-th-l', '<path d="M20 14.2A8.2 8.2 0 119.8 4a6.6 6.6 0 0010.2 10.2z"/>')
        . sprintf($svg, 'bk-nav-ic aut-th-d', '<circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.3M12 19.2v2.3M4.2 4.2l1.7 1.7M18.1 18.1l1.7 1.7M2.5 12h2.3M19.2 12h2.3M4.2 19.8l1.7-1.7M18.1 5.9l1.7-1.7"/>');
}

/** Round button for the corner of a card (sign-in page). */
function aut_theme_corner()
{
    $l = htmlspecialchars(aut_t('ThToDark'), ENT_QUOTES);
    $d = htmlspecialchars(aut_t('ThToLight'), ENT_QUOTES);
    return '<button type="button" class="aut-th" data-aut-theme><span class="aut-th-l" title="' . $l . '"><span class="aut-th-sr">' . $l . '</span></span>'
        . '<span class="aut-th-d" title="' . $d . '"><span class="aut-th-sr">' . $d . '</span></span>' . aut_theme_icons(18) . "</button>\n";
}

/** Entry of an account menu, drawn like its links. */
function aut_theme_menu_item()
{
    return '<button type="button" class="aut-th-item" data-aut-theme>' . aut_theme_icons()
        . '<span class="aut-th-l">' . htmlspecialchars(aut_t('ThDark'), ENT_QUOTES) . '</span>'
        . '<span class="aut-th-d">' . htmlspecialchars(aut_t('ThLight'), ENT_QUOTES) . "</span></button>\n";
}

/** Look of the button in light (dark.css shows the other drawing), once per page. */
function aut_theme_css()
{
    return '<style>
.aut-th-d { display: none !important; }
.aut-th-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
button.aut-th { position: absolute; top: 12px; right: 12px; width: 34px; height: 34px; margin: 0; padding: 0; border: 1px solid var(--bk-line, #c9d4df);
    border-radius: 50%; background: var(--bk-soft, #f4f7fa); color: var(--bk-title, #1a4f8b); cursor: pointer; line-height: 0; }
button.aut-th:hover { background: var(--bk-sel, #eaf1fb); }
button.aut-th > span { position: absolute; inset: 0; border-radius: 50%; }
button.aut-th > svg { vertical-align: middle; pointer-events: none; }
</style>
';
}

/** Script of the buttons, once per page, after them. It also keeps the choices of an archer with their account. */
function aut_theme_script()
{
    global $CFG;
    $js = function ($v) { return json_encode($v, JSON_HEX_TAG); };
    $mine = aut_archer_pref_account()
        ? array('url' => ($CFG->ROOT_DIR ?: '/') . 'Modules/Custom/AUTH/booking/public/look.php', 'token' => bk_csrf_token()) : null;
    $attr = '; path=' . ($CFG->ROOT_DIR ?: '/') . '; SameSite=Lax' . ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '; Secure' : '');
    return '<script>(function () {
  var link = document.getElementById("aut-dark"), meta = document.getElementById("aut-scheme"), os = window.matchMedia("(prefers-color-scheme: dark)");
  var mine = ' . $js($mine) . ';
  function keep(k, v) {
    if (!mine) return;
    var f = new FormData();
    f.append("bk_csrf", mine.token); f.append("k", k); f.append("v", v);
    fetch(mine.url, { method: "POST", body: f, credentials: "same-origin", keepalive: true }).catch(function () {});
  }
  document.addEventListener("aut-decor", function (e) { keep("decor", e.detail ? "on" : "off"); });
  if (!link) return;
  function dark() { return window.matchMedia(link.media).matches; }
  // Listened to on the document, before the handlers of the page: a menu built later works too, and stays open.
  document.addEventListener("click", function (e) {
    if (!e.target.closest || !e.target.closest("[data-aut-theme]")) return;
    e.stopPropagation();
    var want = !dark(), auto = want === os.matches, v = want ? "dark" : "light";
    link.media = auto ? "screen and (prefers-color-scheme: dark)" : (want ? "screen" : "not all");
    if (meta) meta.content = auto ? "light dark" : v;
    document.cookie = ' . $js(aut_theme_cookie()) . ' + "=" + (auto ? "" : v) + "; max-age=" + (auto ? 0 : 34560000) + ' . $js($attr) . ';
    if (mine) keep("look", auto ? "auto" : v);
    else document.cookie = ' . $js(aut_theme_new_cookie()) . ' + "=1; max-age=900" + ' . $js($attr) . ';
    document.dispatchEvent(new CustomEvent("aut-theme", { detail: want }));
  }, true);
})();</script>
';
}
