<?php
/**
 * season-lib.php — the seasonal decor of AUTH's own pages (sign-in, archer space): snow in winter,
 * eggs at Easter, fireworks on 14 July… A few touches around the page, never on what is read or typed.
 *
 * A theme is one entry of aut_season_themes() (its label and its dates) and one script,
 * assets/season/<id>.js, or the script it shares with another theme ('file'), run by the engine they
 * all use (assets/season/season.js: canvases, cards of the page, pointer, loop). Nothing else to
 * touch to add one.
 *
 * Off by default. The administrator chooses (admin/season.php) between off, a trial that only a
 * server administrator sees, and everyone; and the dates of each theme. Setting kept in the core's
 * Parameters table, key AutSeason (JSON). Each visitor may hide the decor from the account menu:
 * a cookie of their browser, set only by that choice. A device asking for less motion gets none.
 *
 * Costs the server one primary key read per page, and only on the pages above.
 */

/**
 * The themes, in the order of the year. Dates: 'MM-DD', or 'E+n' / 'E-n' for n days after / before
 * Easter Sunday; an end before its start runs over new year. When several cover the same day, the
 * shortest wins. 'days' instead of dates: anniversaries, the same days every year. 'pages': only there.
 */
function aut_season_themes()
{
    return array(
        // Saint Sebastian, patron of the archers, 20 January: the companies celebrate on the closest Sunday.
        'sebastien' => array('label' => 'SeaSebastien', 'file' => 'arrows', 'from' => '01-17', 'to' => '01-23'),
        'candlemas' => array('label' => 'SeaCandlemas', 'file' => 'crepes', 'from' => '02-02', 'to' => '02-02'),
        'valentine' => array('label' => 'SeaValentine', 'file' => 'arrows', 'from' => '02-13', 'to' => '02-14'),
        'spring'    => array('label' => 'SeaSpring', 'file' => 'garden', 'from' => '03-20', 'to' => '03-26'),
        'april'     => array('label' => 'SeaApril', 'from' => '04-01', 'to' => '04-01'),
        'easter'    => array('label' => 'SeaEaster', 'file' => 'garden', 'from' => 'E-2', 'to' => 'E+1'),
        'mayday'    => array('label' => 'SeaMayDay', 'file' => 'garden', 'from' => '05-01', 'to' => '05-01'),
        'music'     => array('label' => 'SeaMusic', 'from' => '06-21', 'to' => '06-21'),
        'summer'    => array('label' => 'SeaSummer', 'from' => '06-21', 'to' => '06-27'),
        'july14'    => array('label' => 'SeaJuly14', 'file' => 'fireworks', 'from' => '07-13', 'to' => '07-14'),
        'medals'    => array('label' => 'SeaMedals', 'days' => array_keys(aut_season_medals()),
                             'pages' => array('/AUTH/login.php', '/booking/public/index.php')),
        'autumn'    => array('label' => 'SeaAutumn', 'from' => '09-22', 'to' => '09-28'),
        'halloween' => array('label' => 'SeaHalloween', 'from' => '10-25', 'to' => '10-31'),
        'snow'      => array('label' => 'SeaSnow', 'from' => '12-10', 'to' => '01-31'),
        'christmas' => array('label' => 'SeaChristmas', 'from' => '12-24', 'to' => '12-25'),
        'newyear'   => array('label' => 'SeaNewYear', 'file' => 'fireworks', 'from' => '12-31', 'to' => '01-02'),
    );
}

/**
 * Olympic medals of the French archers (1992, 2008, 2016, 2024), by day: year, metal, sentence of the
 * languages. Dates of the finals: World Archery and the Olympic results. Two of them fell on a 3 August.
 */
function aut_season_medals()
{
    return array(
        '07-29' => array(array(2024, 'silver', 'SeaMed2024Team')),
        '08-03' => array(array(1992, 'gold', 'SeaMed1992'), array(2024, 'bronze', 'SeaMed2024Ind')),
        '08-10' => array(array(2008, 'bronze', 'SeaMed2008')),
        '08-12' => array(array(2016, 'silver', 'SeaMed2016')),
    );
}

/** Easter Sunday of a year, 'Y-m-d' (Gregorian calendar, anonymous algorithm). */
function aut_season_easter($year)
{
    $y = (int) $year;
    $a = $y % 19;
    $b = intdiv($y, 100);
    $c = $y % 100;
    $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
    $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
    $m = intdiv($a + 11 * $h + 22 * $l, 451);
    $n = $h + $l - 7 * $m + 114;
    return sprintf('%04d-%02d-%02d', $y, intdiv($n, 31), $n % 31 + 1);
}

/** Is this a day a setting may hold ('MM-DD')? 29 February is refused: it does not come every year. */
function aut_season_valid_day($day)
{
    return (bool) preg_match('/^(\d{2})-(\d{2})$/', (string) $day, $m) && checkdate((int) $m[1], (int) $m[2], 2025);
}

/** A rule turned into a day of a year, 'Y-m-d'. */
function aut_season_day($rule, $year)
{
    if (preg_match('/^E([+-]\d+)$/', (string) $rule, $m)) {
        return date('Y-m-d', strtotime(aut_season_easter($year) . ' 12:00:00 UTC ' . $m[1] . ' days'));
    }
    return sprintf('%04d-%s', $year, $rule);
}

/** The settings: ['mode' => off | admin | all, 'themes' => [id => ['on' => bool, 'from', 'to']]]. */
function aut_season_settings($raw = null)
{
    // Empty default: GetParameter() writes a non-empty one.
    if ($raw === null) $raw = GetParameter('AutSeason', false, '');
    $j = json_decode((string) $raw, true);
    $mode = is_array($j) ? (string) ($j['mode'] ?? '') : '';
    $out = array('mode' => in_array($mode, array('admin', 'all'), true) ? $mode : 'off', 'themes' => array());
    foreach (aut_season_themes() as $id => $def) {
        $s = is_array($j['themes'][$id] ?? null) ? $j['themes'][$id] : array();
        $own = aut_season_valid_day($s['from'] ?? '') && aut_season_valid_day($s['to'] ?? '');
        $out['themes'][$id] = array('on' => !array_key_exists('on', $s) || !empty($s['on']))
            + (isset($def['days']) ? array('days' => $def['days'])
                : array('from' => $own ? $s['from'] : $def['from'], 'to' => $own ? $s['to'] : $def['to']));
    }
    return $out;
}

/** The period of a theme that starts in a given year: [first day, last day], 'Y-m-d'. */
function aut_season_period(array $t, $year)
{
    $a = aut_season_day($t['from'], $year);
    $b = aut_season_day($t['to'], $year);
    return array($a, $b < $a ? aut_season_day($t['to'], $year + 1) : $b);
}

/**
 * The theme of a day ('Y-m-d') according to the settings, '' when there is none. $page (path of a
 * script): leaves out the themes kept for other pages.
 */
function aut_season_of_day(array $settings, $day, $page = null)
{
    $best = ''; $len = PHP_INT_MAX;
    $y = (int) mb_substr($day, 0, 4);
    $defs = aut_season_themes();
    foreach ($settings['themes'] as $id => $t) {
        if (!$t['on']) continue;
        if ($page !== null && isset($defs[$id]['pages'])) {
            $here = array_filter($defs[$id]['pages'], function ($p) use ($page) { return mb_substr($page, -mb_strlen($p)) === $p; });
            if (!$here) continue;
        }
        if (isset($t['days'])) {
            if ($len > 0 && in_array(mb_substr($day, 5), $t['days'], true)) { $best = $id; $len = 0; }
            continue;
        }
        // The period that started this year, and the one started last year and running over new year.
        foreach (array($y - 1, $y) as $start) {
            list($a, $b) = aut_season_period($t, $start);
            $n = (int) round((strtotime($b . ' UTC') - strtotime($a . ' UTC')) / 86400);
            if ($day >= $a && $day <= $b && $n < $len) { $best = $id; $len = $n; }
        }
    }
    return $best;
}

/** The theme this visitor sees now on this page, '' for none. */
function aut_season_current()
{
    static $now = null;
    if ($now !== null) return $now;
    $set = aut_season_settings();
    if ($set['mode'] === 'off' || ($set['mode'] === 'admin' && empty($_SESSION['AUTH_ROOT']))) return $now = '';
    require_once __DIR__ . '/booking/lib/clock.php';
    return $now = aut_season_of_day($set, bk_today(), (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
}

/** Medals won on this day of the year, when the theme of the page is theirs. */
function aut_season_today_medals()
{
    if (aut_season_current() !== 'medals') return array();
    return aut_season_medals()[mb_substr(bk_today(), 5)] ?? array();
}

/** The script of a theme. */
function aut_season_file($id)
{
    return (aut_season_themes()[$id]['file'] ?? $id) . '.js';
}

/** Address of a script of the decor, changed with the file. */
function aut_season_asset($file)
{
    require_once __DIR__ . '/theme-lib.php';
    return aut_theme_asset('season/' . $file);
}

/** Cookie of the visitors who hid the decor: one per installation, like the one of the dark theme. */
function aut_season_cookie()
{
    global $CFG;
    return 'aut_decor_' . hash('crc32b', (string) ($_SERVER['HTTP_HOST'] ?? '') . '|' . (string) ($CFG->ROOT_DIR ?? '/'));
}

/** The engine, for a theme or, with none, waiting for a preview (admin/season.php). */
function aut_season_script($id)
{
    global $CFG;
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    return '<script defer id="aut-season" src="' . $e(aut_season_asset('season.js')) . '"'
        . ($id !== '' ? ' data-theme="' . $e($id) . '" data-src="' . $e(aut_season_asset(aut_season_file($id))) . '"' : '')
        . (($m = array_column(aut_season_today_medals(), 1)) ? ' data-more="' . $e(implode(',', $m)) . '"' : '')
        . ($id !== '' && aut_season_hidden() ? ' data-off="1"' : '')
        . ' data-cookie="' . $e(aut_season_cookie()) . '" data-path="' . $e($CFG->ROOT_DIR ?: '/') . '"'
        . ' data-secure="' . ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '') . '"></script>' . "\n";
}

/** Head of a page: nothing outside the periods. */
function aut_season_head()
{
    $id = aut_season_current();
    return $id === '' ? '' : aut_season_script($id);
}

/** Has this visitor hidden the decor? The choice of the archer signed in, else the one of this browser. */
function aut_season_hidden()
{
    require_once __DIR__ . '/prefs-lib.php';
    return (aut_archer_pref_get('decor') ?: ($_COOKIE[aut_season_cookie()] ?? '')) === 'off';
}

/**
 * Under the title of the page, on the anniversary of an Olympic medal: whose, and how long ago. It
 * comes and goes with the decor (season.js), and stays where the device asks for less motion.
 */
function aut_season_banner()
{
    $medals = aut_season_today_medals();
    if (!$medals) return '';
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    $year = (int) mb_substr(bk_today(), 0, 4);
    $tone = array('gold' => array('#f2c230', '#8f6206'), 'silver' => array('#ccd3dc', '#626d7b'), 'bronze' => array('#d4935a', '#7a431c'));
    $h = '<style>
.aut-md { margin: 0 0 14px; padding: 10px 14px; border: 1px solid var(--bk-line, #d6dde6); border-radius: 10px;
    background: var(--bk-card, #fff); color: var(--bk-text, #20263d); font-size: 14px; line-height: 1.4; }
.aut-md[hidden] { display: none; }
.auth-col .aut-md { width: 0; min-width: 100%; box-sizing: border-box; font-size: 13px; }   /* as wide as the sign-in card */
.aut-md p { display: flex; align-items: center; gap: 12px; margin: 0; }
.aut-md p + p { margin-top: 8px; }
.aut-md svg { flex: none; }
.aut-md b { display: block; color: var(--bk-title, #01367c); }
</style><div class="aut-md" data-aut-season' . (aut_season_hidden() ? ' hidden' : '') . '>';
    foreach ($medals as list($won, $metal, $key)) {
        list($c, $d) = $tone[$metal];
        // A medal of our own, with a target and an arrow: the Olympic emblems are protected.
        $h .= '<p><svg width="34" height="46" viewBox="0 0 34 46" aria-hidden="true" data-thm="keep"><path d="M6 0h7l7 20h-7z" fill="#1f4fae"/><path d="M28 0h-7l-7 20h7z" fill="#d92b3a"/>'
            . '<path d="M13 0h8l-4 12z" fill="#fff" stroke="#c9d1db" stroke-width=".6"/><circle cx="17" cy="31" r="13.5" fill="' . $c . '" stroke="' . $d . '" stroke-width="1.3"/>'
            . '<g fill="none" stroke="' . $d . '" stroke-width="1.1"><circle cx="17" cy="31" r="9.4"/><circle cx="17" cy="31" r="5.4"/></g><circle cx="17" cy="31" r="1.8" fill="' . $d . '"/>'
            . '<path d="M17 31l8-8M22 22.6h3.4V26" fill="none" stroke="' . $d . '" stroke-width="1.5" stroke-linecap="round"/></svg>'
            . '<span><b>' . $e(aut_t('SeaMedAgo', $year - $won)) . '</b>' . $e(aut_t($key)) . '</span></p>';
    }
    return $h . "</div>\n";
}

/** Entry of the account menu: hide or show the decor, '' outside the periods. */
function aut_season_menu_item()
{
    if (aut_season_current() === '') return '';
    $on = !aut_season_hidden();
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES); };
    return '<button type="button" class="aut-th-item aut-dc-item" data-aut-decor aria-pressed="' . ($on ? 'true' : 'false') . '">'
        . '<svg class="bk-nav-ic" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"'
        . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.5 3l2 5.9 5.9 2-5.9 2-2 5.9-2-5.9-5.9-2 5.9-2zM18.5 15v5M16 17.5h5"/></svg>'
        . '<span class="aut-dc-hide">' . $e(aut_t('SeaHide')) . '</span><span class="aut-dc-show">' . $e(aut_t('SeaShow')) . "</span></button>\n";
}
