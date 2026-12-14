<?php
/**
 * The competition's broadcast setup: secret key, what is on air, look, saved texts.
 *
 * One row of GfxSetup per competition. What is on air is a small JSON document:
 *
 *   { "tv":     { "pgm": { zone: item }, "pvw": { zone: item } },
 *     "venue":  { "pgm": { … }, "pvw": { … } },   used only when not synchronised
 *     "screen": { "pgm": { … }, "pvw": { … } },   used only when not synchronised
 *     "sync":   { "venue": 1, "screen": 1 },       following the television (lib/view.php)
 *     "only":   { output: { "pgm": { "clip": item }, "pvw": { … } } },   a clip for one output
 *     "sel":    the match of the control page, "opts": score options shared by every output,
 *     "force":  { t, e, m, side } the winner the operator declares until the result is confirmed }
 *
 * An item is { "id": random, "g": graphic, "v": variant, "p": parameters }. A zone is a place
 * of the picture (score bar, lower third, full frame, corner, flags, clip, test pattern): two
 * items of the same zone replace each other, items of different zones stay together.
 *
 * Every change made by the operator raises GxsRevision; an output page compares it with the
 * revision it holds and asks for the pictures only when they moved. Wind and timing, written
 * every second by the core's notifications, have their own stamp (GxsLiveAt) so they do not
 * make the output pages reload anything else.
 */

/**
 * The places of the picture, in drawing order (the last one is on top).
 *
 * @return string[]
 */
function gfx_zones() {
    return ['full', 'score', 'lower', 'side', 'top', 'logo', 'corner', 'flags', 'clip', 'test'];
}

/**
 * Forms of the score bar: both sides, then each form for one side alone ("_l", "_r"). The mini
 * scores exist for both sides only. The winner is a badge on the row of a side, in every form
 * (onair.force, see api/control.php), not a form.
 *
 * @return string[]
 */
function gfx_score_forms() {
    $both = ['full', 'nobars', 'notime', 'names', 'recap'];
    $out = array_merge($both, ['mini', 'minitop']);
    foreach (['l', 'r'] as $side) {
        foreach ($both as $f) $out[] = $f . '_' . $side;
    }
    return $out;
}

/**
 * The graphics the module can put on air: zone, variants, and what they need to be built.
 *
 * "need" tells the control page which choice must be made first: a match, an archer, an
 * event, nothing. The same table drives the buttons of the control page and the checks of the
 * write endpoint, so a graphic cannot exist in one and not in the other.
 *
 * @return array Graphic key to ['zone' => …, 'v' => [variants], 'need' => …, 'live' => bool,
 *               'fam' => tab of the control page it belongs to, for gfx_admit()].
 */
function gfx_catalog() {
    return [
        // The bar's forms for both sides, then the same forms for one side alone ("_l", "_r").
        // See gfx_score_forms().
        'score'      => ['zone' => 'score',  'v' => gfx_score_forms(), 'need' => 'match', 'live' => true, 'fam' => 'score'],
        'present'    => ['zone' => 'full',   'v' => ['both'], 'need' => 'match', 'live' => false, 'fam' => 'competition'],
        'name'       => ['zone' => 'lower',  'v' => ['club', 'nameonly', 'event', 'title', 'medal', 'team'], 'need' => 'archer', 'live' => false, 'fam' => 'archers'],
        'bio'        => ['zone' => 'lower',  'v' => ['bio'], 'need' => 'archer', 'live' => false, 'fam' => 'archers'],
        'stats'      => ['zone' => 'lower',  'v' => ['stats'], 'need' => 'archer', 'live' => false, 'fam' => 'archers'],
        'comp'       => ['zone' => 'full',   'v' => ['title'], 'need' => '', 'live' => false, 'fam' => 'competition'],
        'schedule'   => ['zone' => 'full',   'v' => ['day'], 'need' => 'date', 'live' => false, 'fam' => 'competition'],
        'bracket'    => ['zone' => 'full',   'v' => ['8', '4', '2'], 'need' => 'event', 'live' => false, 'fam' => 'competition'],
        'ranking'    => ['zone' => 'full',   'v' => ['qual', 'final'], 'need' => 'event', 'live' => false, 'fam' => 'competition'],
        'ceremony'   => ['zone' => 'top',    'v' => ['title'], 'need' => 'event', 'live' => false, 'fam' => 'ceremony'],
        'podium'     => ['zone' => 'lower',  'v' => ['p3', 'p2', 'p1', 'all'], 'need' => 'event', 'live' => false, 'fam' => 'ceremony'],
        'medals'     => ['zone' => 'side',   'v' => ['list'], 'need' => 'event', 'live' => false, 'fam' => 'ceremony'],
        'presenters' => ['zone' => 'side',   'v' => ['list'], 'need' => '', 'live' => false, 'fam' => 'ceremony'],
        'flags'      => ['zone' => 'flags',  'v' => ['podium'], 'need' => 'event', 'live' => false, 'fam' => 'ceremony'],
        'officials'  => ['zone' => 'side',   'v' => ['match', 'pick'], 'need' => 'officials', 'live' => false, 'fam' => 'officials'],
        'officialsfull' => ['zone' => 'full', 'v' => ['judges', 'all'], 'need' => '', 'live' => false, 'fam' => 'officials'],
        'text'       => ['zone' => 'lower',  'v' => ['lower'], 'need' => 'text', 'live' => false, 'fam' => 'texts'],
        'textfull'   => ['zone' => 'full',   'v' => ['full'], 'need' => 'text', 'live' => false, 'fam' => 'texts'],
        'wind'       => ['zone' => 'corner', 'v' => ['wind'], 'need' => '', 'live' => true, 'fam' => 'corner'],
        'weather'    => ['zone' => 'corner', 'v' => ['weather'], 'need' => '', 'live' => true, 'fam' => 'corner'],
        'logo'       => ['zone' => 'logo',   'v' => ['cycle', 'comp', 'sponsor'], 'need' => '', 'live' => false, 'fam' => 'corner'],
        'clip'       => ['zone' => 'clip',   'v' => ['clip'], 'need' => 'media', 'live' => false, 'fam' => 'corner'],
        'test'       => ['zone' => 'test',   'v' => ['border', 'pattern', 'layout'], 'need' => '', 'live' => false, 'fam' => 'corner'],
    ];
}

/**
 * Skies of the weather picture. "none" shows the text alone: a place, a hall, a temperature.
 *
 * @return string[]
 */
function gfx_skies() {
    return ['sun', 'partly', 'cloud', 'overcast', 'drizzle', 'rain', 'showers', 'storm', 'snow', 'sleet', 'fog',
        'wind', 'sunwind', 'cloudwind', 'rainwind', 'night', 'hot', 'none'];
}

/**
 * Frames an output can have: television, then the shapes of social networks.
 *
 * @return array Format => [width, height] in pixels.
 */
function gfx_format_sizes() {
    return ['16x9' => [1920, 1080], '9x16' => [1080, 1920], '1x1' => [1080, 1080], '4x5' => [1080, 1350]];
}

/**
 * @return array
 */
function gfx_formats() {
    return array_keys(gfx_format_sizes());
}

/**
 * Default look of the pictures. Colours follow the federation's palette; everything can be
 * changed on the settings page.
 *
 * @return array
 */
function gfx_theme_defaults() {
    $lang = mb_substr(gfx_lang_code(), 0, 2);
    return [
        'lang'     => in_array($lang, gfx_languages(), true) ? $lang : 'en',
        'font'     => 'bahnschrift',
        'fontUrl'  => '',
        'c1'       => '#0254a8',   // main panel
        'c2'       => '#02215e',   // dark panel
        'c3'       => '#ffffff',   // text on panels
        'c4'       => '#ff5043',   // accent: set points, live marks
        'c5'       => '#f5b800',   // winner, gold
        'c6'       => '#a7d6ff',   // secondary text on panels
        'bg'       => '#000e26',   // background of the full screen display
        'screenBg' => '',          // image or video behind the full screen display
        'screenDim' => 30,         // darkening of that image or video, in %
        'radius'   => 6,
        'scale'    => 100,
        'mx'       => 5,
        'my'       => 5,
        'scorePos' => 'bottom',
        'nameFmt'  => 'FG',
        'flags'    => 1,
        'photos'   => 1,
        'anim'     => 'slide',
        'speed'    => 100,
        'logo'     => '',
        'sponsors' => [],          // partner logos, shown in turn
        'logoTime' => 8,           // seconds of the competition logo between two partners
        'sponsorTime' => 8,        // seconds of each partner logo
        'timing'   => '',
        'rows'     => 8,           // most lines of a page
        'balance'  => 1,           // share the lines out between the pages
        'pageTime' => 8,
        'conTiming' => 0,          // a timing system sends its time to ianseo
        'conWind'  => 0,           // a wind sensor sends its readings to ianseo
        'flagRise' => 20,
        'poll'     => 1000,
    ];
}

/**
 * Options shared by every output, as the operator last set them: the score's, and the logos
 * shown on their own.
 *
 * @return array
 */
function gfx_opts_defaults() {
    return [
        'title'   => 1,     // event and phase above the score
        'wind'    => 0,     // wind from the sensor beside the score
        'timer'   => 'auto',// auto | left | right | off
        'timing'  => 0,     // sponsor logo of the timing beside the timer
        'tips'    => 1,     // "match point", "shoot-off"
        'badge'   => 1,     // winner badge at the end of the match
        'closest' => 1,     // "closest to the centre" mark on shoot-off arrows
        'arrows'  => 'live',// live | complete | freeze
        'logoAuto' => 0,    // logos in their corner whenever nothing keeps them away
    ];
}

/**
 * Fill missing keys of a stored document from its defaults, dropping unknown ones.
 *
 * @param mixed $stored
 * @param array $defaults
 * @return array
 */
function gfx_merge($stored, array $defaults) {
    $out = $defaults;
    if (!is_array($stored)) return $out;
    foreach ($defaults as $k => $v) {
        if (array_key_exists($k, $stored)) $out[$k] = $stored[$k];
    }
    return $out;
}

/**
 * New secret key for the output links.
 *
 * @return string 32 hexadecimal characters.
 */
function gfx_new_key() {
    return bin2hex(random_bytes(16));
}

/**
 * Turn a database row into the setup document the pages work with.
 *
 * @param object $r
 * @return array
 */
function gfx_setup_row($r) {
    $onair = json_decode((string)$r->GxsOnAir, true);
    if (!is_array($onair)) $onair = [];
    foreach (gfx_outputs() as $o) {
        foreach (['pgm', 'pvw'] as $m) {
            if (!isset($onair[$o][$m]) || !is_array($onair[$o][$m])) $onair[$o][$m] = [];
            if (!isset($onair['only'][$o][$m]) || !is_array($onair['only'][$o][$m])) $onair['only'][$o][$m] = [];
        }
    }
    // In-Venue and Full Screen follow the television until the operator says otherwise.
    $sync = is_array($onair['sync'] ?? null) ? $onair['sync'] : [];
    $onair['sync'] = ['venue' => isset($sync['venue']) ? (int)!empty($sync['venue']) : 1,
                      'screen' => isset($sync['screen']) ? (int)!empty($sync['screen']) : 1];
    $onair['opts'] = gfx_merge($onair['opts'] ?? null, gfx_opts_defaults());
    $texts = json_decode((string)$r->GxsTexts, true);
    $texts = is_array($texts) ? $texts : [];
    // Outputs the control page shows: television alone until the operator ticks others.
    $used = array_values(array_intersect(gfx_outputs(), (array)($texts['outputs'] ?? [])));
    $texts['outputs'] = $used ?: ['tv'];
    $live  = json_decode((string)$r->GxsLive, true);
    return [
        'tour'   => (int)$r->GxsTournament,
        'key'    => (string)$r->GxsKey,
        'deckKey' => (string)$r->GxsDeckKey,
        'rev'    => (int)$r->GxsRevision,
        'onair'  => $onair,
        'theme'  => gfx_merge(json_decode((string)$r->GxsTheme, true), gfx_theme_defaults()),
        'texts'  => $texts,
        'live'   => is_array($live) ? $live : [],
        'liveAt' => (int)$r->GxsLiveAt,
    ];
}

/**
 * Columns read for a setup, in one place for both lookups.
 *
 * @return string
 */
function gfx_setup_columns() {
    return 'GxsTournament, GxsKey, GxsDeckKey, GxsRevision, GxsOnAir, GxsTheme, GxsTexts, GxsLive, GxsLiveAt';
}

/**
 * The setup of a competition, created on first use.
 *
 * @param int $tour Tournament.ToId.
 * @param bool $create Create the row when it does not exist yet.
 * @return array|null
 */
function gfx_setup($tour, $create = true) {
    $tour = (int)$tour;
    if ($tour <= 0) return null;
    $q = safe_r_sql("SELECT " . gfx_setup_columns() . " FROM GfxSetup WHERE GxsTournament={$tour}");
    $r = safe_fetch($q);
    if (!$r && $create) {
        safe_w_sql("INSERT IGNORE INTO GfxSetup (GxsTournament, GxsKey, GxsDeckKey, GxsOnAir, GxsTheme, GxsTexts, GxsUpdated)
            VALUES ({$tour}, " . StrSafe_DB(gfx_new_key()) . ", " . StrSafe_DB(gfx_new_key()) . ", '{}', '{}', '{}', NOW())");
        $q = safe_r_sql("SELECT " . gfx_setup_columns() . " FROM GfxSetup WHERE GxsTournament={$tour}");
        $r = safe_fetch($q);
    }
    return $r ? gfx_setup_row($r) : null;
}

/**
 * The setup an output link points to, or null for an unknown or malformed key. A fixed link
 * (lib/shared.php) points to the competition the operator put on the fixed outputs.
 *
 * @param string $key
 * @return array|null
 */
function gfx_setup_by_key($key) {
    $key = (string)$key;
    if (!preg_match('/^[a-f0-9]{32}$/', $key)) return null;
    $q = safe_r_sql("SELECT " . gfx_setup_columns() . " FROM GfxSetup WHERE GxsKey=" . StrSafe_DB($key));
    $r = safe_fetch($q);
    return $r ? gfx_setup_row($r) : gfx_fixed_setup($key, 'key');
}

/**
 * The setup a control button link (Stream Deck, Companion) points to.
 *
 * Its key is not the key of the output pages: an output link is typed into CasparCG or OBS and
 * may travel with their configuration, and must never be enough to change what is on air.
 *
 * @param string $key
 * @return array|null
 */
function gfx_setup_by_deck_key($key) {
    $key = (string)$key;
    if (!preg_match('/^[a-f0-9]{32}$/', $key)) return null;
    $q = safe_r_sql("SELECT " . gfx_setup_columns() . " FROM GfxSetup WHERE GxsDeckKey=" . StrSafe_DB($key));
    $r = safe_fetch($q);
    return $r ? gfx_setup_row($r) : gfx_fixed_setup($key, 'deckKey');
}

/**
 * Write part of a setup and raise its revision, so every output page picks the change up.
 *
 * @param int $tour
 * @param array $fields Any of onair, theme, texts, key, deckKey.
 */
function gfx_save($tour, array $fields) {
    $set = [];
    $map = ['onair' => 'GxsOnAir', 'theme' => 'GxsTheme', 'texts' => 'GxsTexts'];
    foreach ($map as $k => $col) {
        if (array_key_exists($k, $fields)) {
            $set[] = $col . '=' . StrSafe_DB(json_encode($fields[$k], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }
    if (!empty($fields['key'])) $set[] = 'GxsKey=' . StrSafe_DB($fields['key']);
    if (!empty($fields['deckKey'])) $set[] = 'GxsDeckKey=' . StrSafe_DB($fields['deckKey']);
    if (!$set) return;
    $set[] = 'GxsRevision=GxsRevision+1';
    $set[] = 'GxsUpdated=NOW()';
    safe_w_sql("UPDATE GfxSetup SET " . implode(', ', $set) . " WHERE GxsTournament=" . (int)$tour);
}

/**
 * Remember that an output page asked for news, at most once every five seconds.
 *
 * This is a write on a polled request, kept deliberately: it is what lets the control page
 * say "CasparCG is connected" or "the big screen stopped asking ten minutes ago". The time
 * kept in the page's session spares the database every poll but one in five.
 *
 * @param int $tour
 * @param string $output tv | venue | screen
 * @param string $mode pgm | pvw
 */
function gfx_seen_touch($tour, $output, $mode) {
    $now = (int)round(microtime(true) * 1000);
    $slot = 'GFX_SEEN_' . $tour . $output . $mode;
    if (!empty($_SESSION[$slot]) && $now - (int)$_SESSION[$slot] < 5000) return;
    $_SESSION[$slot] = $now;
    $addr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    safe_w_sql("REPLACE INTO GfxSeen (GxnTournament, GxnOutput, GxnMode, GxnAt, GxnAddress)
        VALUES (" . (int)$tour . ", " . StrSafe_DB($output) . ", " . StrSafe_DB($mode) . ", {$now}, " . StrSafe_DB($addr) . ")");
}

/**
 * When each output of a competition last asked for news.
 *
 * @param int $tour
 * @return array "tv-pgm" => ['ago' => seconds, 'addr' => address]
 */
function gfx_seen($tour) {
    $now = (int)round(microtime(true) * 1000);
    $out = [];
    $q = safe_r_sql("SELECT GxnOutput, GxnMode, GxnAt, GxnAddress FROM GfxSeen WHERE GxnTournament=" . (int)$tour);
    while ($r = safe_fetch($q)) {
        $out[$r->GxnOutput . '-' . $r->GxnMode] = ['ago' => max(0, (int)round(($now - (int)$r->GxnAt) / 1000)), 'addr' => $r->GxnAddress];
    }
    return $out;
}

/**
 * Keep a value from a list, or fall back to the first entry.
 *
 * @param mixed $value
 * @param array $allowed
 * @return mixed
 */
function gfx_pick($value, array $allowed) {
    return in_array($value, $allowed, true) ? $value : $allowed[0];
}

/**
 * The logos of the corner as a sequence the output page plays in turn, on the clock, so that
 * every output shows the same logo at the same time.
 *
 * comp: the competition's logo; sponsor: the partners one after the other; cycle: the
 * competition's logo between each partner. A sequence of one logo stays still.
 *
 * @param string $v comp | sponsor | cycle
 * @param array $theme
 * @param string $comp URL of the competition's logo.
 * @return array ['url' => the first logo, 'seq' => [[url, seconds], ...]]
 */
function gfx_logo_data($v, array $theme, $comp) {
    // The competition's logo ticked among the partners would come twice in a row.
    $partners = array_values(array_filter((array)($theme['sponsors'] ?? []), function ($u) use ($comp) { return $u && $u !== $comp; }));
    $ct = (int)($theme['logoTime'] ?? 8);
    $pt = (int)($theme['sponsorTime'] ?? 8);
    $seq = [];
    if ($v === 'comp' || ($v === 'cycle' && !$partners)) {
        if ($comp !== '') $seq[] = [$comp, $ct];
    } elseif ($v === 'sponsor' || $comp === '') {
        foreach ($partners as $u) $seq[] = [$u, $pt];
    } else {
        foreach ($partners as $u) {
            $seq[] = [$comp, $ct];
            $seq[] = [$u, $pt];
        }
    }
    return ['url' => $seq ? $seq[0][0] : '', 'seq' => $seq];
}

/**
 * Clean a look submitted by the settings page.
 *
 * @param array $in
 * @param array $current
 * @return array
 */
function gfx_theme_clean(array $in, array $current) {
    $t = $current;
    foreach (['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'bg'] as $c) {
        if (isset($in[$c]) && preg_match('/^#[0-9a-fA-F]{6}$/', (string)$in[$c])) $t[$c] = mb_strtolower((string)$in[$c]);
    }
    $ints = ['radius' => [0, 40], 'scale' => [50, 200], 'mx' => [0, 20], 'my' => [0, 20], 'speed' => [25, 300],
             'rows' => [3, 16], 'pageTime' => [3, 60], 'flagRise' => [3, 90], 'poll' => [500, 5000], 'screenDim' => [0, 80],
             'logoTime' => [2, 120], 'sponsorTime' => [2, 120]];
    foreach ($ints as $k => [$min, $max]) {
        if (isset($in[$k]) && is_numeric($in[$k])) $t[$k] = max($min, min($max, (int)$in[$k]));
    }
    if (isset($in['lang'])) $t['lang'] = gfx_pick((string)$in['lang'], gfx_languages());
    if (isset($in['font'])) $t['font'] = gfx_pick((string)$in['font'], array_keys(gfx_fonts()));
    if (isset($in['scorePos'])) $t['scorePos'] = gfx_pick((string)$in['scorePos'], ['bottom', 'top']);
    if (isset($in['nameFmt'])) $t['nameFmt'] = gfx_pick((string)$in['nameFmt'], ['FG', 'GF', 'IF']);
    if (isset($in['anim'])) $t['anim'] = gfx_pick((string)$in['anim'], ['slide', 'fade', 'none']);
    foreach (['flags', 'photos', 'balance', 'conTiming', 'conWind'] as $k) {
        if (isset($in[$k])) $t[$k] = empty($in[$k]) ? 0 : 1;
    }
    foreach (['logo', 'timing', 'fontUrl', 'screenBg'] as $k) {
        if (isset($in[$k])) $t[$k] = gfx_media_url_ok((string)$in[$k]) ? (string)$in[$k] : '';
    }
    if (isset($in['sponsors'])) {
        $list = is_array($in['sponsors']) ? $in['sponsors'] : [];
        $t['sponsors'] = array_slice(array_values(array_unique(array_filter(array_map('strval', $list), 'gfx_media_url_ok'))), 0, 20);
    }
    return $t;
}

/**
 * Fonts offered for the pictures. They are fonts every Windows already has, with fallbacks
 * for Linux and macOS: the output often runs on a computer without Internet access, where a
 * web font could not be downloaded. A font file can also be sent from the settings page.
 *
 * @return array Key to CSS font-family.
 */
function gfx_fonts() {
    return [
        'bahnschrift' => 'Bahnschrift, "DIN Alternate", "Roboto Condensed", "Arial Narrow", sans-serif',
        'segoe'       => '"Segoe UI", "Helvetica Neue", Roboto, Arial, sans-serif',
        'arial'       => 'Arial, "Helvetica Neue", Helvetica, sans-serif',
        'verdana'     => 'Verdana, "DejaVu Sans", sans-serif',
        'trebuchet'   => '"Trebuchet MS", "Lucida Grande", sans-serif',
        'georgia'     => 'Georgia, "DejaVu Serif", serif',
        'custom'      => 'GfxCustom, Bahnschrift, Arial, sans-serif',
    ];
}

/**
 * Folder of the files sent from the settings page, for one competition.
 *
 * @param int $tour
 * @return string Absolute path, without trailing slash.
 */
function gfx_media_dir($tour) {
    return dirname(__DIR__) . '/media/T' . (int)$tour;
}

/**
 * Is a value a link to a file of this module's media folder?
 *
 * Only such links are accepted for logos and fonts: the look is shown by every output page,
 * and a free address would let whoever edits it load anything into CasparCG.
 *
 * @param string $url
 * @return bool
 */
function gfx_media_url_ok($url) {
    if ($url === '') return true;
    return (bool)preg_match('#^' . preg_quote(gfx_url(), '#') . 'media/(T[0-9]+|shared)/[a-f0-9]{16}\.(png|jpe?g|webp|gif|mp4|webm|woff2?|ttf|otf)$#', $url);
}

/**
 * Kinds of file accepted from the settings page, by extension.
 *
 * SVG is left out on purpose: an SVG file can carry a script, and these files are served
 * from the same address as ianseo.
 *
 * @return array Extension to kind.
 */
function gfx_media_kinds() {
    return [
        'png' => 'image', 'jpg' => 'image', 'jpeg' => 'image', 'webp' => 'image', 'gif' => 'image',
        'mp4' => 'clip', 'webm' => 'clip',
        'woff2' => 'font', 'woff' => 'font', 'ttf' => 'font', 'otf' => 'font',
    ];
}

/**
 * Files uploaded on the settings page, with the names they had on the operator's computer.
 *
 * Files are stored under a random name (nobody can guess another competition's files); the
 * original name is kept in the saved texts, under "media".
 *
 * @param int $tour
 * @param array $setup
 * @return array List of ['f', 'name', 'kind', 'url'].
 */
function gfx_media_list($tour, array $setup) {
    $dir = gfx_media_dir($tour);
    $out = [];
    foreach ((array)($setup['texts']['media'] ?? []) as $one) {
        $f = (string)($one['f'] ?? '');
        if (!preg_match('/^[a-f0-9]{16}\.[a-z0-9]{2,5}$/', $f) || !is_file($dir . '/' . $f)) continue;
        $out[] = [
            'f'    => $f,
            'name' => (string)($one['n'] ?? $f),
            'kind' => (string)($one['k'] ?? 'image'),
            'url'  => gfx_url() . 'media/T' . (int)$tour . '/' . $f,
        ];
    }
    return $out;
}
