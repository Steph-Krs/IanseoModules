<?php
/**
 * What the competitions of this installation can share, and the fixed outputs.
 *
 * Both are switched on by the server administrator on the module's options page (options.php),
 * and are off by default: on a server where several organisers each run their own competition,
 * sharing lets one organiser's look or texts appear in another's pictures.
 *
 * GfxShared (Gxh) holds, by scope:
 *   store  module  the options: what is shared, and the fixed outputs;
 *          theme   the shared look and connectors (keys of gfx_look_keys() and gfx_conn_keys());
 *          free    the shared saved texts;
 *          media   the shared files, stored once in media/shared/;
 *   people E:<licence> or T:<club code>:<team number>, the bio and statistics lines of an archer
 *          or a team, found again in every competition by their licence or their club.
 *
 * A competition keeps its own copy wherever it asks to ("Own to this competition" boxes, kept in
 * its texts: own[card key], ownLook, ownConn), and wherever nothing was shared yet — turning
 * sharing on never hides what a competition already had.
 *
 * Output pages: a shared change raises the revision of every competition (gfx_shared_touch()),
 * so the polls that find nothing new still cost one query, the setup's.
 */

/**
 * Keys of the look that are not the competition's own: everything but its logo and the
 * connectors.
 *
 * @return string[]
 */
function gfx_look_keys() {
    return array_values(array_diff(array_keys(gfx_theme_defaults()), array_merge(gfx_conn_keys(), ['logo'])));
}

/**
 * Keys of the look set in the connectors box.
 *
 * @return string[]
 */
function gfx_conn_keys() {
    return ['conTiming', 'conWind', 'timing', 'sponsors', 'logoTime', 'sponsorTime'];
}

/**
 * @return array
 */
function gfx_module_defaults() {
    return [
        'share' => ['people' => 0, 'texts' => 0, 'files' => 0, 'conn' => 0, 'look' => 0],
        'fixed' => ['on' => 0, 'key' => '', 'deckKey' => '', 'tour' => 0],
        // The wind sensor and the timing system may send to the competitions. The core's
        // receivers take a reading for any competition code without a password: on a server
        // shared between organisers, anyone could send false readings to anyone's competition.
        'devices' => 1,
    ];
}

/**
 * The rows of the "store" scope, read once per request.
 *
 * @param bool $fresh Read again (after a write).
 * @return array Key => decoded document.
 */
function gfx_store($fresh = false) {
    static $rows = null;
    if ($rows !== null && !$fresh) return $rows;
    $rows = [];
    $q = safe_r_sql("SELECT GxhKey, GxhData FROM GfxShared WHERE GxhScope='store'");
    while ($r = safe_fetch($q)) {
        $d = json_decode((string)$r->GxhData, true);
        if (is_array($d)) $rows[$r->GxhKey] = $d;
    }
    return $rows;
}

/**
 * The module's options.
 *
 * @return array
 */
function gfx_module_conf() {
    $def = gfx_module_defaults();
    $in = gfx_store()['module'] ?? [];
    return [
        'share' => array_map('intval', gfx_merge($in['share'] ?? null, $def['share'])),
        'fixed' => gfx_merge($in['fixed'] ?? null, $def['fixed']),
        'devices' => isset($in['devices']) ? (int)!empty($in['devices']) : $def['devices'],
    ];
}

/**
 * Is anything shared?
 *
 * @param array $conf
 * @return bool
 */
function gfx_sharing(array $conf) {
    return (bool)array_filter($conf['share']);
}

/**
 * Write one document of the shared store.
 *
 * @param string $scope store | people
 * @param string $key
 * @param array|null $data null removes it.
 */
function gfx_store_put($scope, $key, $data) {
    if ($data === null) {
        safe_w_sql("DELETE FROM GfxShared WHERE GxhScope=" . StrSafe_DB($scope) . " AND GxhKey=" . StrSafe_DB($key));
    } else {
        safe_w_sql("REPLACE INTO GfxShared (GxhScope, GxhKey, GxhData, GxhUpdated) VALUES (" . StrSafe_DB($scope) . ", "
            . StrSafe_DB($key) . ", " . StrSafe_DB(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . ", NOW())");
    }
    if ($scope === 'store') gfx_store(true);
}

/**
 * Make every output page read its pictures again: something they all may show has changed.
 */
function gfx_shared_touch() {
    safe_w_sql("UPDATE GfxSetup SET GxsRevision=GxsRevision+1");
}

/**
 * A setup as the competition sees it: its own documents, with what is shared on top.
 *
 * @param array $setup gfx_setup()
 * @return array
 */
function gfx_shared_apply(array $setup) {
    $conf = gfx_module_conf();
    $setup['shareConf'] = $conf;
    // What the competition itself holds, for the writes: shared parts must not land in it.
    $setup['ownTexts'] = $setup['texts'];
    $setup['ownTheme'] = $setup['theme'];
    if (!$conf['devices']) {
        $setup['theme']['conTiming'] = 0;
        $setup['theme']['conWind'] = 0;
    }
    if (!gfx_sharing($conf)) return $setup;
    $st = gfx_store();
    $tx = $setup['texts'];
    if (isset($st['theme'])) {
        $keys = [];
        if ($conf['share']['look'] && empty($tx['ownLook'])) $keys = gfx_look_keys();
        if ($conf['share']['conn'] && empty($tx['ownConn'])) $keys = array_merge($keys, gfx_conn_keys());
        foreach ($keys as $k) {
            if (array_key_exists($k, $st['theme'])) $setup['theme'][$k] = $st['theme'][$k];
        }
        if (!$conf['devices']) {
            $setup['theme']['conTiming'] = 0;
            $setup['theme']['conWind'] = 0;
        }
    }
    if ($conf['share']['texts'] && isset($st['free'])) $setup['texts']['free'] = $st['free'];
    return $setup;
}

/**
 * Should a write of the look, or of the connectors, go to the shared store?
 *
 * @param array $setup gfx_shared_apply()
 * @param string $what look | conn
 * @return bool
 */
function gfx_shared_writes(array $setup, $what) {
    $conf = $setup['shareConf'] ?? gfx_module_conf();
    $own = $what === 'look' ? 'ownLook' : 'ownConn';
    return !empty($conf['share'][$what]) && empty($setup['texts'][$own]);
}

/**
 * Keep keys of a look in the shared store.
 *
 * @param array $theme
 * @param string[] $keys
 */
function gfx_shared_theme_put(array $theme, array $keys) {
    $cur = gfx_store()['theme'] ?? [];
    foreach ($keys as $k) {
        if (array_key_exists($k, $theme)) $cur[$k] = $theme[$k];
    }
    gfx_store_put('store', 'theme', $cur);
    gfx_shared_touch();
}

/**
 * Folder of the shared files.
 *
 * @return string
 */
function gfx_shared_media_dir() {
    return dirname(__DIR__) . '/media/shared';
}

/**
 * Shared files, as gfx_media_list() gives them.
 *
 * @return array
 */
function gfx_shared_media_list() {
    $dir = gfx_shared_media_dir();
    $out = [];
    foreach ((array)(gfx_store()['media'] ?? []) as $one) {
        $f = (string)($one['f'] ?? '');
        if (!preg_match('/^[a-f0-9]{16}\.[a-z0-9]{2,5}$/', $f) || !is_file($dir . '/' . $f)) continue;
        $out[] = ['f' => $f, 'name' => (string)($one['n'] ?? $f), 'kind' => (string)($one['k'] ?? 'image'),
                  'url' => gfx_url() . 'media/shared/' . $f, 'shared' => 1];
    }
    return $out;
}

/**
 * Files a competition can use: the shared ones (when files are shared), then its own.
 *
 * @param int $tour
 * @param array $setup
 * @return array
 */
function gfx_media_all($tour, array $setup) {
    $conf = $setup['shareConf'] ?? gfx_module_conf();
    return array_merge($conf['share']['files'] ? gfx_shared_media_list() : [], gfx_media_list($tour, $setup));
}

/**
 * The key an archer or a team has in every competition, from its key in this one.
 *
 * @param int $tour
 * @param string $key E<EnId> or T<CoId>_<team number>
 * @return string|null Null when there is nothing to find it again by (no licence, no club code).
 */
function gfx_people_key($tour, $key) {
    $tour = (int)$tour;
    if (preg_match('/^E(\d+)$/', $key, $m)) {
        $r = safe_fetch(safe_r_sql("SELECT EnCode FROM Entries WHERE EnId=" . (int)$m[1] . " AND EnTournament={$tour}"));
        return $r && trim((string)$r->EnCode) !== '' ? 'E:' . trim((string)$r->EnCode) : null;
    }
    if (preg_match('/^T(\d+)_(\d+)$/', $key, $m)) {
        $r = safe_fetch(safe_r_sql("SELECT CoCode FROM Countries WHERE CoId=" . (int)$m[1] . " AND CoTournament={$tour}"));
        return $r && trim((string)$r->CoCode) !== '' ? 'T:' . trim((string)$r->CoCode) . ':' . (int)$m[2] : null;
    }
    return null;
}

/**
 * Shared lines of one archer or team, or null when none were shared.
 *
 * @param string $pkey gfx_people_key()
 * @return array|null ['bios' => [...], 'stats' => [...]]
 */
function gfx_people_get($pkey) {
    $r = safe_fetch(safe_r_sql("SELECT GxhData FROM GfxShared WHERE GxhScope='people' AND GxhKey=" . StrSafe_DB($pkey)));
    $d = $r ? json_decode((string)$r->GxhData, true) : null;
    return is_array($d) ? $d : null;
}

/**
 * The bio and statistics lines of one card, shared or own.
 *
 * @param int $tour
 * @param array $setup gfx_shared_apply()
 * @param string $key Card key.
 * @return array ['bios' => [...], 'stats' => [...]]
 */
function gfx_people_lines($tour, array $setup, $key) {
    $own = ['bios' => (array)($setup['texts']['bios'][$key] ?? []), 'stats' => (array)($setup['texts']['stats'][$key] ?? [])];
    $conf = $setup['shareConf'] ?? gfx_module_conf();
    if (!$conf['share']['people'] || !empty($setup['texts']['own'][$key])) return $own;
    $pkey = gfx_people_key($tour, $key);
    $d = $pkey ? gfx_people_get($pkey) : null;
    return $d ? ['bios' => (array)($d['bios'] ?? []), 'stats' => (array)($d['stats'] ?? [])] : $own;
}

/**
 * The texts of the control page with the shared lines of every archer and team of the
 * competition: two queries, whatever the number of archers.
 *
 * @param int $tour
 * @param array $setup gfx_shared_apply()
 * @return array Texts.
 */
function gfx_people_overlay($tour, array $setup) {
    $texts = $setup['texts'];
    $conf = $setup['shareConf'] ?? gfx_module_conf();
    if (!$conf['share']['people']) return $texts;
    $tour = (int)$tour;
    $found = [];
    $q = safe_r_sql("SELECT EnId, GxhData FROM Entries INNER JOIN GfxShared ON GxhScope='people'
        AND GxhKey COLLATE utf8mb4_unicode_ci = CONCAT('E:', TRIM(EnCode)) WHERE EnTournament={$tour} AND EnCode<>''");
    while ($r = safe_fetch($q)) $found['E' . $r->EnId] = $r->GxhData;
    $q = safe_r_sql("SELECT DISTINCT TeCoId, TeSubTeam, GxhData FROM Teams INNER JOIN Countries ON CoId=TeCoId
        INNER JOIN GfxShared ON GxhScope='people' AND GxhKey COLLATE utf8mb4_unicode_ci = CONCAT('T:', TRIM(CoCode), ':', TeSubTeam)
        WHERE TeTournament={$tour}");
    while ($r = safe_fetch($q)) $found['T' . $r->TeCoId . '_' . $r->TeSubTeam] = $r->GxhData;
    foreach ($found as $key => $json) {
        if (!empty($texts['own'][$key])) continue;
        $d = json_decode((string)$json, true);
        if (!is_array($d)) continue;
        $texts['bios'][$key] = (array)($d['bios'] ?? []);
        $texts['stats'][$key] = (array)($d['stats'] ?? []);
    }
    return $texts;
}

/**
 * Save the lines of the cards: to the shared store for every card that is not kept apart in
 * this competition, to the competition otherwise. "own" turns a card's copy on or off; turned
 * on, the copy starts from the shared lines.
 *
 * @param int $tour
 * @param array $setup gfx_shared_apply()
 * @param array $in Cleaned input: bios, stats, own.
 * @param array $texts The competition's texts, already cleaned (own lines saved there).
 * @return array The competition's texts to store.
 */
function gfx_people_save($tour, array $setup, array $in, array $texts) {
    $conf = $setup['shareConf'] ?? gfx_module_conf();
    if (!$conf['share']['people']) return $texts;
    $orig = $setup['texts'];
    foreach ((array)($in['own'] ?? []) as $key => $on) {
        if (!preg_match('/^(E\d+|T\d+_\d+)$/', (string)$key)) continue;
        if ($on) {
            if (empty($orig['own'][$key])) {
                $now = gfx_people_lines($tour, $setup, $key);
                foreach (['bios', 'stats'] as $kind) {
                    if ($now[$kind]) $texts[$kind][$key] = $now[$kind];
                }
            }
            $texts['own'][$key] = 1;
        } else {
            unset($texts['own'][$key]);
        }
    }
    foreach (['bios', 'stats'] as $kind) {
        foreach ((array)($in[$kind] ?? []) as $key => $lines) {
            if (!empty($texts['own'][$key])) continue;
            $pkey = gfx_people_key($tour, (string)$key);
            if (!$pkey) continue;
            $d = gfx_people_get($pkey) ?? ['bios' => [], 'stats' => []];
            $d[$kind] = $texts[$kind][$key] ?? [];
            gfx_store_put('people', $pkey, $d['bios'] || $d['stats'] ? $d : null);
            // The competition's copy would come back if sharing were turned off: keep it equal.
            if (isset($orig[$kind][$key]) || isset($texts[$kind][$key])) {
                if ($d[$kind]) $texts[$kind][$key] = $d[$kind];
                else unset($texts[$kind][$key]);
            }
        }
    }
    return $texts;
}

/**
 * The setup a fixed link points to: the competition the operator put on the fixed outputs.
 *
 * @param string $key
 * @param string $which key | deckKey
 * @return array|null
 */
function gfx_fixed_setup($key, $which) {
    $f = gfx_module_conf()['fixed'];
    if (empty($f['on']) || (string)$f[$which] === '' || !hash_equals((string)$f[$which], (string)$key) || (int)$f['tour'] <= 0) return null;
    $setup = gfx_setup((int)$f['tour'], false);
    if ($setup) $setup['fixed'] = 1;
    return $setup;
}

/**
 * The name of a competition, for the operator.
 *
 * @param int $tour
 * @return string
 */
function gfx_tour_label($tour) {
    $r = safe_fetch(safe_r_sql("SELECT ToCode, ToName FROM Tournament WHERE ToId=" . (int)$tour));
    return $r ? $r->ToCode . ' — ' . $r->ToName : '';
}

/**
 * What the control and settings pages show of the fixed outputs.
 *
 * @param int $tour The open competition.
 * @return array|null Null when the fixed outputs are off.
 */
function gfx_fixed_info($tour) {
    $f = gfx_module_conf()['fixed'];
    if (empty($f['on'])) return null;
    return ['key' => $f['key'], 'deckKey' => $f['deckKey'], 'here' => (int)$f['tour'] === (int)$tour,
            'label' => (int)$f['tour'] > 0 ? gfx_tour_label((int)$f['tour']) : ''];
}
