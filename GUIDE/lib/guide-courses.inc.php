<?php
/**
 * Courses shipped with the Interactive Guide module.
 *
 * Two folders, two owners:
 *   - content-dist/ is the module's: listed in version.json files[], so every
 *     module update replaces it, whether it comes from the module catalogue or
 *     from the update page. Nothing ever edits it on a server.
 *   - content/ is the installation's: the catalogue and the editors read and
 *     write it, and no update ever touches it as a whole.
 *
 * Shipped courses are copied from the first into the second. The rule is that a
 * course the organiser has changed, created or deleted on this server is never
 * overwritten or brought back without them asking. To tell an untouched course
 * from a changed one, content/.shipped records the fingerprint of every course
 * as it was written there; a file whose fingerprint still matches is untouched.
 *
 * What happens by itself, on the first module page opened after an update:
 *   - a shipped course that was never installed here is copied;
 *   - a newer version of an untouched course replaces it.
 * Everything else — a newer version of a changed course, a deleted course — is
 * offered on the administration home and waits for the administrator.
 *
 * The same rules apply to the courses fetched online from the module's
 * repository (administration home, "check online").
 *
 * Never loaded by menu.php: this file writes to disk and to the module's tables.
 */

/** Folder of the shipped courses, with a trailing slash. */
function guide_dist_dir() {
    return dirname(__DIR__) . '/content-dist/';
}

/** Record of what was copied into content/: fingerprint and version per course. */
function guide_dist_state_file() {
    return guide_content_dir() . '.shipped';
}

/**
 * Fingerprint of a course file.
 *
 * Line endings are normalised first: a course that went through a Windows
 * checkout or an editor that rewrites them is still the same course.
 *
 * @param string $raw File content.
 * @return string
 */
function guide_course_hash($raw) {
    return sha1(str_replace("\r\n", "\n", (string)$raw));
}

/**
 * Is version $a strictly newer than version $b?
 *
 * version_compare() handles X.Y.Z properly; a string comparison would rank 1.10
 * below 1.9.
 */
function guide_version_newer($a, $b) {
    return version_compare((string)$a, (string)$b, '>');
}

/**
 * Courses found in a folder, keyed by the id declared inside each file.
 *
 * Keyed by id, not by filename: renaming a file must not look like deleting one
 * course and adding another.
 *
 * @param string $dir Folder with a trailing slash.
 * @return array id => ['file' => absolute path, 'version', 'hash', 'title']
 */
function guide_course_scan($dir) {
    $out = [];
    foreach (glob($dir . '*.json') ?: [] as $f) {
        $raw = (string)@file_get_contents($f);
        $d   = json_decode($raw, true);
        if (!is_array($d) || empty($d['id']) || !is_string($d['id'])) continue;
        $out[$d['id']] = [
            'file'    => $f,
            'version' => (string)($d['version'] ?? '1.0'),
            'hash'    => guide_course_hash($raw),
            'title'   => $d['title'] ?? $d['id'],
        ];
    }
    return $out;
}

/** @return array ['dist' => signature, 'courses' => [id => ['file', 'version', 'hash']]] */
function guide_dist_state_load() {
    $s = json_decode((string)@file_get_contents(guide_dist_state_file()), true);
    if (!is_array($s)) $s = [];
    return [
        'dist'    => (string)($s['dist'] ?? ''),
        'courses' => is_array($s['courses'] ?? null) ? $s['courses'] : [],
    ];
}

/** @return bool False when content/ cannot be written. */
function guide_dist_state_save(array $state) {
    ksort($state['courses']);
    // An empty list would be written [] and read back as a list: keep it an object.
    if (!$state['courses']) $state['courses'] = new stdClass();
    $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return @file_put_contents(guide_dist_state_file(), $json . "\n") !== false;
}

/**
 * Fingerprints of every course the module has shipped in the past.
 *
 * An installation that predates content/.shipped has no record of what it was
 * given. A course whose fingerprint is one of these was taken unchanged from the
 * module at some point, so it is untouched and can follow the shipped version;
 * any other fingerprint means it was changed here.
 *
 * @return array id => [fingerprints]
 */
function guide_dist_history() {
    static $h = null;
    if ($h === null) {
        $f = __DIR__ . '/guide-course-history.php';
        $h = is_file($f) ? (array)(include $f) : [];
    }
    return $h;
}

/**
 * What content-dist/ holds right now: names, sizes and dates of its files.
 *
 * Recorded in content/.shipped after each pass. Keyed on the folder rather than
 * on the module version, so that a pass that found content-dist/ missing or
 * half written (an interrupted update) is replayed once the files are there.
 *
 * @return string
 */
function guide_dist_signature() {
    $parts = [];
    foreach (glob(guide_dist_dir() . '*.json') ?: [] as $f) {
        $parts[] = basename($f) . ':' . (int)@filesize($f) . ':' . (int)@filemtime($f);
    }
    return md5(implode('|', $parts));
}

/**
 * Where one course stands against a source of courses (shipped or online).
 *
 * @param array      $src   ['version', 'hash'] of the source course.
 * @param array|null $loc   The installed course, from guide_course_scan(), or null.
 * @param array|null $rec   What content/.shipped says was written, or null.
 * @param string     $id    Course id, for the history of fingerprints.
 * @return string new | removed | same | current | update | modified | modified_update
 */
function guide_course_status(array $src, $loc, $rec, $id) {
    if ($loc === null) return $rec === null ? 'new' : 'removed';
    if ($loc['hash'] === $src['hash']) return 'same';

    $untouched = $rec !== null
        ? $loc['hash'] === ($rec['hash'] ?? '')
        : in_array($loc['hash'], guide_dist_history()[$id] ?? [], true);

    if ($untouched) {
        // Only ever forwards: an older source (a module update behind a course
        // already taken online) does not bring a course back down.
        return guide_version_newer($src['version'], $loc['version']) ? 'update' : 'current';
    }
    $base = $rec !== null ? ($rec['version'] ?? $loc['version']) : $loc['version'];
    return guide_version_newer($src['version'], $base) ? 'modified_update' : 'modified';
}

/**
 * Write a course into content/ and record it as untouched.
 *
 * @param array      $state  State from guide_dist_state_load(), updated in place.
 * @param string     $id     Course id.
 * @param string     $raw    File content, written verbatim: re-encoding a base64
 *                           image for nothing is expensive.
 * @param string     $name   Filename it is shipped under.
 * @param array|null $loc    Installed course, if any: its file is the one replaced.
 * @return bool
 */
function guide_course_write(array &$state, $id, $raw, $name, $loc) {
    $dir = guide_content_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return false;

    if ($loc !== null) {
        $target = $loc['file'];
    } else {
        $target = $dir . basename($name);
        // A local course already carries this filename: the shipped one goes
        // beside it rather than over it.
        if (is_file($target)) $target = $dir . preg_replace('/[^A-Za-z0-9_\-]/', '', $id) . '.json';
        if (is_file($target)) return false;
    }
    if (@file_put_contents($target, $raw) === false) return false;

    $d = json_decode($raw, true);
    $newVer = (string)($d['version'] ?? '1.0');
    if ($loc !== null && guide_version_newer($newVer, $loc['version'])) guide_course_obsolete($id, $newVer);

    $state['courses'][$id] = ['file' => basename($target), 'version' => $newVer, 'hash' => guide_course_hash($raw)];
    return true;
}

/**
 * A course that gained a new version invalidates the badge of anyone who
 * completed the previous one: they are marked obsolete so the catalogue can
 * invite them to run it again.
 */
function guide_course_obsolete($id, $version) {
    if (!guide_tables_ready()) return;
    guide_try_write("UPDATE GuideProgress
        SET GpStatus='obsolete', GpUpdatedAt=" . StrSafe_DB(date('Y-m-d H:i:s')) . "
        WHERE GpFormId=" . StrSafe_DB($id) . "
        AND GpStatus='termine'
        AND GpFormVer != " . StrSafe_DB($version));
}

/**
 * Bring content/ in line with content-dist/, within the rules at the top.
 *
 * Called by the module's pages and endpoints after guide_ensure_schema(). Costs
 * almost nothing once done: a session flag; without it (new session, or a
 * competition opened, which empties the session), one stat per shipped file
 * compared with the signature recorded in content/.shipped.
 */
function guide_courses_sync() {
    $sig  = guide_dist_signature();
    $flag = '_guide_courses_' . $sig;
    if (!empty($_SESSION[$flag])) return;

    $state = guide_dist_state_load();
    if ($state['dist'] === $sig && is_dir(guide_content_dir())) {
        $_SESSION[$flag] = true;
        return;
    }

    guide_courses_apply(guide_dist_sources(), 'auto', $state);
    $state['dist'] = $sig;
    if (guide_dist_state_save($state)) $_SESSION[$flag] = true;
}

/**
 * The shipped courses, in the shape guide_courses_apply() takes.
 *
 * @return array id => ['name', 'version', 'hash', 'title', 'raw' => callable]
 */
function guide_dist_sources() {
    $out = [];
    foreach (guide_course_scan(guide_dist_dir()) as $id => $c) {
        $file = $c['file'];
        $out[$id] = [
            'name'    => basename($file),
            'version' => $c['version'],
            'hash'    => $c['hash'],
            'title'   => $c['title'],
            'raw'     => function () use ($file) { return @file_get_contents($file); },
        ];
    }
    return $out;
}

/**
 * Apply a set of source courses to content/.
 *
 *   auto    : new courses and newer versions of untouched ones (the automatic pass);
 *   merge   : the same, asked for by the administrator;
 *   replace : every source course is written, changed or not, deleted or not,
 *             and the installed courses the source does not carry are deleted.
 *
 * @param array  $sources From guide_dist_sources() or guide_online_sources().
 * @param string $mode    auto | merge | replace
 * @param array  $state   Updated in place; the caller saves it.
 * @return array ['added', 'updated', 'skipped', 'deleted', 'failed'] counts.
 */
function guide_courses_apply(array $sources, $mode, array &$state) {
    $res   = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'deleted' => 0, 'failed' => 0];
    $local = guide_course_scan(guide_content_dir());

    foreach ($sources as $id => $src) {
        $loc    = $local[$id] ?? null;
        $rec    = $state['courses'][$id] ?? null;
        $status = guide_course_status($src, $loc, $rec, $id);

        if ($status === 'same' || ($status === 'current' && $rec === null && $mode !== 'replace')) {
            // Identical, or known from the history: recorded as untouched from now on.
            $state['courses'][$id] = ['file' => basename($loc['file']), 'version' => $loc['version'], 'hash' => $loc['hash']];
            continue;
        }
        // new and update are taken in every mode; anything the administrator
        // changed, deleted or holds at another version only by "replace".
        if (!in_array($status, ['new', 'update'], true) && $mode !== 'replace') {
            if ($status !== 'current') $res['skipped']++;
            continue;
        }
        $raw = ($src['raw'])();
        if (!is_string($raw) || $raw === '' || !guide_course_write($state, $id, $raw, $src['name'], $loc)) {
            $res['failed']++;
            continue;
        }
        $res[$loc === null ? 'added' : 'updated']++;
    }

    if ($mode === 'replace') {
        foreach ($local as $id => $loc) {
            if (isset($sources[$id])) continue;
            if (@unlink($loc['file'])) {
                unset($state['courses'][$id]);
                $res['deleted']++;
            }
        }
    }

    // A course the module no longer ships and that is gone from content/ has
    // nothing left to remember. Only on the shipped set: an online listing that
    // came back short says nothing about what the module ships.
    if ($mode === 'auto') {
        foreach (array_keys($state['courses']) as $id) {
            if (!isset($sources[$id]) && !isset($local[$id])) unset($state['courses'][$id]);
        }
    }
    return $res;
}

/**
 * Take one source course as it is, over whatever is installed.
 *
 * @return bool
 */
function guide_course_take(array $sources, $id, array &$state) {
    if (!isset($sources[$id])) return false;
    $local = guide_course_scan(guide_content_dir());
    $raw   = ($sources[$id]['raw'])();
    return is_string($raw) && $raw !== ''
        && guide_course_write($state, $id, $raw, $sources[$id]['name'], $local[$id] ?? null);
}

/**
 * Every source course with its status, for the administration home.
 *
 * @return array id => source fields + ['status', 'local_version']
 */
function guide_courses_report(array $sources) {
    $state = guide_dist_state_load();
    $local = guide_course_scan(guide_content_dir());
    $out   = [];
    foreach ($sources as $id => $src) {
        $loc = $local[$id] ?? null;
        $out[$id] = $src + [
            'status'        => guide_course_status($src, $loc, $state['courses'][$id] ?? null, $id),
            'local_version' => $loc['version'] ?? null,
        ];
    }
    return $out;
}

/**
 * How an installed course relates to the shipped ones: 'shipped' (untouched),
 * 'modified' (changed here) or 'local' (created here, or no longer shipped).
 *
 * @return array id => origin
 */
function guide_courses_origin() {
    $state = guide_dist_state_load();
    $out   = [];
    foreach (guide_course_scan(guide_content_dir()) as $id => $loc) {
        $rec = $state['courses'][$id] ?? null;
        $out[$id] = $rec === null ? 'local' : ($rec['hash'] === $loc['hash'] ? 'shipped' : 'modified');
    }
    return $out;
}

/* =======================================================================
 * Online check
 *
 * The courses published on the module's repository, found through the
 * repository's version.json: its files[] lists content-dist/, so there is no
 * call to the GitHub API (60 an hour without a token) and a private repository
 * only needs the token of module.json.
 * =====================================================================*/

/** module.json, completed with defaults. */
function guide_module_config() {
    $cfg = json_decode((string)@file_get_contents(dirname(__DIR__) . '/module.json'), true);
    return array_merge(['github_url' => '', 'github_branch' => 'main', 'github_path' => '', 'github_token' => ''],
        is_array($cfg) ? $cfg : []);
}

/** Raw base URL of the module in its repository, or '' when module.json names none. */
function guide_online_base(array $cfg) {
    if (!preg_match('|github\.com/([^/\s]+)/([^/\s]+?)(?:\.git)?(?:/.*)?$|i', (string)$cfg['github_url'], $m)) return '';
    $path = trim((string)$cfg['github_path'], '/');
    return 'https://raw.githubusercontent.com/' . $m[1] . '/' . rtrim($m[2], '/') . '/'
         . ((string)$cfg['github_branch'] !== '' ? $cfg['github_branch'] : 'main')
         . ($path !== '' ? '/' . $path : '');
}

/**
 * Download one file of the repository.
 *
 * raw.githubusercontent.com answers a missing file with the text "404: Not
 * Found": the status of the last response decides, never the body.
 *
 * @return string|false
 */
function guide_online_get($url, $token) {
    $headers = "User-Agent: ianseo-custom-module/1.0\r\n";
    if ($token !== '') $headers .= "Authorization: token $token\r\n";
    $ctx = stream_context_create(['http' => ['header' => $headers, 'timeout' => 15, 'ignore_errors' => true]]);

    $body = @file_get_contents($url, false, $ctx);
    $hdr  = function_exists('http_get_last_response_headers')
        ? (array)http_get_last_response_headers()
        : (isset($http_response_header) ? $http_response_header : []);
    $code = 0;
    foreach ($hdr as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string)$h, $mm)) $code = (int)$mm[1];
    }
    return ($body === false || $code >= 400) ? false : $body;
}

/**
 * The courses published online, in the shape guide_courses_apply() takes.
 *
 * Each file is downloaded once and kept for the rest of the request: the status
 * needs its fingerprint, and the action that follows needs its content.
 *
 * @param string $error Set to a translated message on failure.
 * @return array|null id => source, or null on failure.
 */
function guide_online_sources(&$error) {
    $cfg  = guide_module_config();
    $base = guide_online_base($cfg);
    if ($base === '') { $error = guide_text('ShipOnlineNoSource'); return null; }

    $token = (string)$cfg['github_token'];
    $man   = json_decode((string)guide_online_get($base . '/version.json', $token), true);
    if (!is_array($man) || !is_array($man['files'] ?? null)) {
        $error = guide_text('ShipOnlineUnreachable', $base);
        return null;
    }

    $out = [];
    foreach ($man['files'] as $rel) {
        if (!is_string($rel) || !preg_match('#^content-dist/[A-Za-z0-9_\-\.]+\.json$#', $rel)) continue;
        $raw = guide_online_get($base . '/' . $rel, $token);
        $d   = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($d) || empty($d['id']) || !is_string($d['id'])) continue;
        $out[$d['id']] = [
            'name'    => basename($rel),
            'version' => (string)($d['version'] ?? '1.0'),
            'hash'    => guide_course_hash($raw),
            'title'   => $d['title'] ?? $d['id'],
            'raw'     => function () use ($raw) { return $raw; },
        ];
    }
    return $out;
}

/* =======================================================================
 * Update entry
 * =====================================================================*/

/**
 * Should the administration offer the module's own update page?
 *
 * Not when the module catalogue keeps the module up to date (STORE/cache/
 * handled.json, trusted for 7 days, contract of the catalogue), and not when
 * the shared update library the page is built on is missing.
 */
function guide_update_page_offered() {
    $custom = dirname(__DIR__, 2);
    $f = $custom . '/STORE/cache/handled.json';
    $h = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
    $age = is_array($h) ? time() - (int)($h['t'] ?? 0) : PHP_INT_MAX;
    $ids = ($age > -86400 && $age < 604800 && is_array($h['ids'] ?? null)) ? $h['ids'] : [];

    return !in_array(basename(dirname(__DIR__)), $ids, true)
        && is_file($custom . '/_shared/update-ui.php');
}
