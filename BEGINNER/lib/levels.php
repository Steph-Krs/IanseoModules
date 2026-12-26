<?php
/**
 * The three display levels, where the chosen one is kept, and the menu filter.
 *
 * Loaded by menu.php on every ianseo page: functions only, no write, and the one
 * read of the module's table cannot be fatal.
 *
 * A level only decides what the menu SHOWS. Access rights stay those of ianseo: a
 * page left out of the menu still opens from a link or an address, and a page
 * the user may not open does not appear at any level.
 */

const BGN_NOVICE = 1;
const BGN_INTERMEDIATE = 2;
const BGN_EXPERT = 3;

/** Row of the table for those who have not chosen: the default of the installation. */
const BGN_EVERYONE = '';

/** @return array Level to the name used in the language files. */
function bgn_levels() {
    return [BGN_NOVICE => 'Novice', BGN_INTERMEDIATE => 'Intermediate', BGN_EXPERT => 'Expert'];
}

/** @return string Address of the module, ending with a slash. */
function bgn_url() {
    global $CFG;
    return $CFG->ROOT_DIR . 'Modules/Custom/' . basename(dirname(__DIR__)) . '/';
}

/**
 * Account of the user, '' without accounts. It is read from the session, where
 * an account module leaves it, so that this module depends on none.
 */
function bgn_account() {
    return (string)($_SESSION['AUTH_User'] ?? '');
}

/** The menu of a volunteer is already limited to their tasks by the account module. */
function bgn_is_volunteer() {
    return strpos(bgn_account(), 'vol:') === 0;
}

/** True when this ianseo has user accounts, each with a level of its own. */
function bgn_has_accounts() {
    global $CFG;
    return bgn_account() !== '' || !empty($CFG->USERAUTH);
}

/**
 * Cookie keeping the level of a browser, without accounts. It is named after the
 * installation, because browsers do not tell the ports of an address apart.
 */
function bgn_cookie_name() {
    global $CFG;
    return 'ianseo_level_' . hash('crc32b', (string)($_SERVER['HTTP_HOST'] ?? '') . '|' . (string)$CFG->ROOT_DIR);
}

/** Keeps the level of this browser, for about a year (browsers cap cookies at 400 days). */
function bgn_store_browser($level) {
    global $CFG;
    setcookie(bgn_cookie_name(), (string)$level, [
        'expires'  => time() + 400 * 86400,
        'path'     => (string)$CFG->ROOT_DIR,
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * May this user set the default level of the installation? The administrator, and
 * whoever has every right without an account: the local workstation. A visitor of
 * an online server who has not signed in has none.
 *
 * @param array $acl Rights as actualACL() returns them.
 */
function bgn_may_set_everyone($acl) {
    return subFeatureAcl($acl, AclRoot, '') >= AclReadWrite
        && (bgn_account() === '' || !empty($_SESSION['AUTH_ROOT']));
}

/** May this user change the level they are seeing? Not a visitor who has not signed in yet. */
function bgn_may_choose($acl) {
    if (bgn_is_volunteer()) return false;
    return bgn_account() !== '' || !bgn_has_accounts() || bgn_may_set_everyone($acl);
}

/**
 * Levels in force: 'everyone' (the default), 'own' (the account's, or without
 * accounts the browser's; 0 when not chosen) and 'level', the one to apply.
 * Expert until somebody chooses, so installing the module changes nothing.
 *
 * @param bool $fresh Read again, after a change made by this request.
 */
function bgn_current($fresh = false) {
    static $current = null;
    if ($current !== null && !$fresh) return $current;

    $account = bgn_account();
    $everyone = BGN_EXPERT;
    $own = 0;
    // Third argument: no table yet must not stop the page (see the module's notes on menu.php).
    $rs = safe_r_sql("SELECT BgnUser, BgnLevel FROM BeginnerLevels WHERE BgnUser IN ('', "
        . StrSafe_DB($account) . ")", false, true);
    while ($rs && ($row = safe_fetch($rs))) {
        $level = min(BGN_EXPERT, max(BGN_NOVICE, (int)$row->BgnLevel));
        if ((string)$row->BgnUser === BGN_EVERYONE) $everyone = $level;
        else $own = $level;
    }
    $kept = $account === '' ? ($_COOKIE[bgn_cookie_name()] ?? '') : '';
    if (is_string($kept) && isset(bgn_levels()[$kept])) $own = (int)$kept;
    return $current = ['everyone' => $everyone, 'own' => $own, 'level' => $own ?: $everyone];
}

/** Session token of the links that change the level. */
function bgn_token() {
    if (empty($_SESSION['BGN_TOKEN'])) $_SESSION['BGN_TOKEN'] = bin2hex(random_bytes(12));
    return $_SESSION['BGN_TOKEN'];
}

/** Default level of the pages of the core: path => level (see lib/pages.php). */
function bgn_page_levels() {
    static $levels = null;
    if ($levels === null) {
        require_once __DIR__ . '/pages.php';
        $levels = [];
        foreach (bgn_core_menus() as $menu) {
            foreach ($menu['pages'] as $path => $page) $levels[$path] = $page[0];
        }
    }
    return $levels;
}

/**
 * Levels the administrator has changed (settings.php): path => level. Read once per page, and only
 * when a level hides something.
 *
 * @param array $replace Levels to use instead of the stored ones.
 */
function bgn_custom_levels($replace = null) {
    static $levels = null;
    if ($replace !== null) $levels = $replace;
    if ($levels === null) {
        $levels = [];
        $rs = safe_r_sql("SELECT BgpPage, BgpLevel FROM BeginnerPages", false, true);
        while ($rs && ($row = safe_fetch($rs))) $levels[$row->BgpPage] = (int)$row->BgpLevel;
    }
    return $levels;
}

/**
 * Name of a page in the settings: its path, with the query string when the core uses it to tell two
 * pages apart. The other query strings (a competition, a token) are left out.
 *
 * @param array $page As bgn_relative() returns it.
 */
function bgn_page_key($page) {
    return isset(bgn_page_levels()[$page[1]]) ? $page[1] : $page[0];
}

/** This module's own pages: always in the menu, or there would be no way back. */
function bgn_is_own($path) {
    return mb_strpos($path, 'Modules/Custom/' . basename(dirname(__DIR__)) . '/') === 0;
}

/** Pages a novice is shown only once the competition has final rounds of that kind. */
function bgn_needs_finals($path) {
    $individual = !empty($_SESSION['MenuFinIDo']);
    $team = !empty($_SESSION['MenuFinTDo']);
    switch ($path) {
        case 'Final/Individual/ManTarget.php':
        case 'Final/Individual/ManSchedule.php':
            return !$individual;
        case 'Final/Team/ManTarget.php':
        case 'Final/Team/ManSchedule.php':
            return !$team;
        case 'Final/PrintOut.php':
            return !$individual && !$team;
    }
    return false;
}

/**
 * Address of a menu entry relative to the ianseo root.
 *
 * @return array [path, path with its query string], or null for an outside link.
 */
function bgn_relative($url) {
    global $CFG;
    $root = (string)$CFG->ROOT_DIR;
    if (mb_strpos($url, $root) !== 0) return null;
    $full = mb_substr($url, mb_strlen($root));
    return [explode('?', $full, 2)[0], $full];
}

/**
 * Is this menu entry ("Label|URL|||target") shown at this level?
 *
 * @param bool $core False in the menus of a module or of a national rule set, which only follow
 *                   the levels the administrator has set.
 */
function bgn_shows($entry, $level, $core = true) {
    if ($level >= BGN_EXPERT) return true;
    $parts = explode('|', $entry);
    // The core marks what waits for the organiser (shoot-offs, errors): never hidden.
    if (count($parts) < 2 || mb_strpos($parts[0], 'ShootOffMenu') !== false) return true;
    $page = bgn_relative($parts[1]);
    if ($page === null || bgn_is_own($page[0])) return true;
    $key = bgn_page_key($page);
    $needed = bgn_custom_levels()[$key] ?? ($core ? bgn_page_levels()[$key] ?? BGN_NOVICE : BGN_NOVICE);
    if ($needed > $level) return false;
    return !$core || $level > BGN_NOVICE || !bgn_needs_finals($page[0]);
}

/**
 * One menu, its submenus included, without what the level hides, nor the
 * separators and submenus this leaves with nothing to separate or to open.
 *
 * @param array $menu Title first, as the core builds it. Keys are kept.
 * @param bool $core Is this a menu of the core? See bgn_shows().
 * @param bool $coreSub The same for its submenus.
 */
function bgn_filter_menu($menu, $level, $core = true, $coreSub = true) {
    $out = [];
    $divider = null;   // key of a separator waiting for something after it
    $first = true;
    foreach ($menu as $key => $entry) {
        if ($first) {
            $first = false;
            $out[$key] = $entry;
            continue;
        }
        if ($entry === MENU_DIVIDER) {
            if (count($out) > 1 && $divider === null) $divider = $key;
            continue;
        }
        if (is_array($entry)) {
            // A submenu that already was only a title is not ours to judge.
            $had = count($entry);
            $entry = bgn_filter_menu($entry, $level, $coreSub, $coreSub);
            if ($had > 1 && count($entry) < 2) continue;
        } elseif (!bgn_shows((string)$entry, $level, $core)) {
            continue;
        }
        if ($divider !== null) {
            $out[$divider] = MENU_DIVIDER;
            $divider = null;
        }
        $out[$key] = $entry;
    }
    return $out;
}

/**
 * The whole menu at a level. The menus another module or a national rule set adds
 * for itself are left as they are, unless the administrator has set a level there.
 */
function bgn_filter($menus, $level) {
    if ($level >= BGN_EXPERT) return $menus;
    $core = ['COMP', 'PART', 'QUAL', 'ELIM', 'ELIMP', 'ROBIN', 'FINI', 'FINT', 'PRNT', 'HHT', 'API', 'MEDI', 'MODS', 'HELP'];
    foreach ($menus as $key => $menu) {
        if (!is_array($menu)) continue;
        $isCore = in_array($key, $core, true);
        // Under "Modules", each submenu belongs to a module.
        if ($isCore || bgn_custom_levels()) $menus[$key] = bgn_filter_menu($menu, $level, $isCore, $isCore && $key !== 'MODS');
    }
    return $menus;
}

/**
 * What is done to the complete menu.
 *
 * @param string $steps Entry of the steps, '' for none. They are also in the Competition menu, where
 *                      a beginner looks for them, but not for an expert, who has the menu of ianseo.
 * @return callable See BeginnerMenuEnd.
 */
function bgn_menu_work($level, $steps) {
    return static function ($menus) use ($level, $steps) {
        // The module's own pages link to entries of the complete menu.
        $collect = !empty($GLOBALS['_bgn_collect']);
        if ($collect) $GLOBALS['_bgn_entries'] = bgn_collect($menus);
        if ($steps !== '' && isset($menus['COMP'])) $menus['COMP'] = bgn_add_after($menus['COMP'], 'Main.php', $steps);
        $menus = bgn_filter($menus, $level);
        if ($collect) $GLOBALS['_bgn_shown'] = bgn_collect($menus);
        return $menus;
    };
}

/** A menu with an entry added after the one that opens $path; unchanged when it has none. */
function bgn_add_after($menu, $path, $entry) {
    $out = [];
    $added = false;
    foreach ($menu as $key => $item) {
        if (is_int($key)) $out[] = $item;
        else $out[$key] = $item;
        if ($added || !is_string($item)) continue;
        $page = bgn_relative(explode('|', $item)[1] ?? '');
        if ($page !== null && $page[0] === $path) {
            $out[] = $entry;
            $added = true;
        }
    }
    return $out;
}

/**
 * Entries of a complete menu, by address relative to the root: what the module's
 * page links to. Taken from the menu, they carry the core's own translations and
 * hold only what this user may open.
 *
 * @return array Path => ['label' => plain text, 'url' => address, 'target' => string,
 *               'menu' => title of its menu, 'page' => as bgn_relative() returns it]
 */
function bgn_collect($menus, $trail = '') {
    $found = [];
    foreach ($menus as $menu) {
        if (!is_array($menu)) continue;
        $title = trim(strip_tags(explode('|', (string)reset($menu))[0]));
        $rest = array_slice($menu, 1);
        foreach ($rest as $entry) {
            if (is_array($entry)) {
                foreach (bgn_collect([$entry], $title) as $path => $e) $found[$path] = $e;
                continue;
            }
            $parts = explode('|', (string)$entry);
            if (count($parts) < 2 || !($page = bgn_relative($parts[1]))) continue;
            $label = trim(html_entity_decode(strip_tags($parts[0]), ENT_QUOTES, 'UTF-8'));
            if ($trail !== '' && $title !== '' && $title !== $label) $label = $title . ' › ' . $label;
            $found[$page[1]] = ['label' => $label, 'url' => $parts[1], 'target' => $parts[4] ?? '',
                'menu' => $trail !== '' ? $trail : $title, 'page' => $page];
        }
    }
    return $found;
}
