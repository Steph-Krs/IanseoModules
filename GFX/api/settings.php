<?php
/**
 * Endpoint of the settings page.
 *
 * GET  caspar  casparcg.config to download (a file, not JSON).
 * POST theme   save the look.
 * POST upload  add a logo, a font or a clip to the competition's media folder.
 * POST unmedia remove one.
 * POST newkey  new secret key: every output link changes, the old ones stop working.
 * POST conn    connectors: timing system and wind sensor (the core's notifications for this
 *              competition), logos of the timing's and of the partner.
 *
 * What the competitions share (lib/shared.php) is written to the shared store instead of the
 * competition, unless the competition keeps its own copy (ownLook, ownConn).
 *
 * Uploaded files get a random name and only whitelisted extensions are kept: the folder is
 * served by the web server (CasparCG and OBS read the logos from it).
 */

require_once dirname(__DIR__) . '/lib/boot.php';
require_once dirname(__DIR__) . '/lib/caspar.php';
require_once dirname(__DIR__) . '/lib/jack.php';

gfx_require_operator();

$t = (int)($_SESSION['TourId'] ?? 0);
if ($t <= 0) JsonOut(['error' => 1, 'msg' => gfx_text('ErrNoCompetition')]);

$action = (string)($_REQUEST['a'] ?? '');
$setup = gfx_shared_apply(gfx_setup($t));

if ($action === 'caspar') {
    session_write_close();
    // With the fixed outputs on, one configuration serves every competition.
    $fixed = gfx_fixed_info($t);
    $xml = gfx_caspar_config(gfx_caspar_opts($_GET), $fixed ? $fixed['key'] : $setup['key']);
    header('Content-Type: application/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="casparcg.config"');
    header('Cache-Control: no-store');
    echo $xml;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !gfx_token_ok()) JsonOut(['error' => 1, 'msg' => gfx_text('ErrToken')]);

/**
 * Size limits by kind of file, in bytes.
 *
 * @return array
 */
function gfx_media_limits() {
    return ['image' => 8 * 1024 * 1024, 'font' => 4 * 1024 * 1024, 'clip' => 400 * 1024 * 1024];
}

/**
 * Save a look: the shared keys to the shared store, the rest to the competition.
 *
 * @param int $t
 * @param array $setup gfx_shared_apply()
 * @param array $theme The whole look, cleaned.
 * @param string $what look | conn: the box that was saved.
 * @param mixed $own The box's "own to this competition" value, null when it has none.
 * @return array The look as the competition now sees it.
 */
function gfx_theme_store($t, array $setup, array $theme, $what, $own) {
    $texts = $setup['ownTexts'];
    $flag = $what === 'look' ? 'ownLook' : 'ownConn';
    if ($own !== null && !empty($setup['shareConf']['share'][$what])) {
        $was = !empty($texts[$flag]);
        if ($own) $texts[$flag] = 1;
        else unset($texts[$flag]);
        // Back to the shared look: the box shows the shared values again, and the competition's
        // own values, still in the form, are not pushed to every other competition.
        if ($was && !$own) {
            gfx_save($t, ['texts' => $texts]);
            return gfx_shared_apply(gfx_setup($t))['theme'];
        }
        $setup['texts'] = $texts;
    }
    $keys = $what === 'look' ? gfx_look_keys() : gfx_conn_keys();
    $shared = gfx_shared_writes($setup, $what) ? $keys : [];
    if ($shared) gfx_shared_theme_put($theme, $shared);
    // Keys shared and not kept apart stay as the competition had them.
    $other = $what === 'look' ? 'conn' : 'look';
    $keep = array_merge($shared, gfx_shared_writes($setup, $other) ? ($other === 'look' ? gfx_look_keys() : gfx_conn_keys()) : []);
    $local = $setup['ownTheme'];
    foreach ($theme as $k => $v) {
        if (!in_array($k, $keep, true)) $local[$k] = $v;
    }
    gfx_save($t, ['theme' => $local, 'texts' => $texts]);
    return gfx_shared_apply(gfx_setup($t))['theme'];
}

switch ($action) {
    case 'theme':
        $in = json_decode((string)($_POST['theme'] ?? '{}'), true);
        $in = is_array($in) ? $in : [];
        $theme = gfx_theme_clean($in, $setup['theme']);
        $theme = gfx_theme_store($t, $setup, $theme, 'look', $in['ownLook'] ?? null);
        JsonOut(['error' => 0, 'msg' => gfx_text('Saved'), 'theme' => $theme]);
        break;

    case 'upload':
        $f = $_FILES['file'] ?? null;
        if (!$f || !is_uploaded_file($f['tmp_name'] ?? '') || (int)$f['error'] !== UPLOAD_ERR_OK) {
            JsonOut(['error' => 1, 'msg' => gfx_text('ErrUpload')]);
        }
        $ext = mb_strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        $kinds = gfx_media_kinds();
        if (!isset($kinds[$ext])) JsonOut(['error' => 1, 'msg' => gfx_text('ErrFileType')]);
        $kind = $kinds[$ext];
        if ((int)$f['size'] > gfx_media_limits()[$kind]) JsonOut(['error' => 1, 'msg' => gfx_text('ErrFileSize')]);
        if ($kind === 'image' && !@getimagesize($f['tmp_name'])) JsonOut(['error' => 1, 'msg' => gfx_text('ErrFileType')]);

        $toShared = !empty($setup['shareConf']['share']['files']);
        $dir = $toShared ? gfx_shared_media_dir() : gfx_media_dir($t);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) JsonOut(['error' => 1, 'msg' => gfx_text('ErrUpload')]);
        // An empty index page: the folder can be read file by file, not listed.
        foreach ([dirname($dir), $dir] as $d) {
            if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
        }
        $name = bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) JsonOut(['error' => 1, 'msg' => gfx_text('ErrUpload')]);

        $one = ['f' => $name, 'n' => mb_substr(basename((string)$f['name']), 0, 80), 'k' => $kind];
        if ($toShared) {
            $all = (array)(gfx_store()['media'] ?? []);
            $all[] = $one;
            gfx_store_put('store', 'media', $all);
        } else {
            $texts = $setup['ownTexts'];
            $texts['media'][] = $one;
            gfx_save($t, ['texts' => $texts]);
        }
        JsonOut(['error' => 0, 'msg' => gfx_text('Uploaded'), 'media' => gfx_media_all($t, gfx_shared_apply(gfx_setup($t)))]);
        break;

    case 'unmedia':
        $name = (string)($_POST['f'] ?? '');
        if (!preg_match('/^[a-f0-9]{16}\.[a-z0-9]{2,5}$/', $name)) JsonOut(['error' => 1, 'msg' => gfx_text('ErrAction')]);
        $drop = function ($list) use ($name) {
            return array_values(array_filter((array)$list, function ($m) use ($name) { return ($m['f'] ?? '') !== $name; }));
        };
        $inShared = false;
        foreach ((array)(gfx_store()['media'] ?? []) as $m) $inShared = $inShared || ($m['f'] ?? '') === $name;
        $texts = $setup['ownTexts'];
        $theme = $setup['ownTheme'];
        $keys = ['logo', 'timing', 'fontUrl', 'screenBg'];
        // A file going away leaves the list of partners too.
        $unlist = function (array $th, $url) use ($keys) {
            foreach ($keys as $k) {
                if (($th[$k] ?? '') === $url) $th[$k] = '';
            }
            if (isset($th['sponsors']) && is_array($th['sponsors'])) {
                $th['sponsors'] = array_values(array_diff($th['sponsors'], [$url]));
            }
            return $th;
        };
        if ($inShared) {
            // A shared file goes for every competition: the shared look stops pointing at it.
            gfx_store_put('store', 'media', $drop(gfx_store()['media']));
            $url = gfx_url() . 'media/shared/' . $name;
            $st = gfx_store()['theme'] ?? null;
            if (is_array($st)) gfx_store_put('store', 'theme', $unlist($st, $url));
            @unlink(gfx_shared_media_dir() . '/' . $name);
            gfx_shared_touch();
        } else {
            $texts['media'] = $drop($texts['media'] ?? []);
            $url = gfx_url() . 'media/T' . $t . '/' . $name;
            @unlink(gfx_media_dir($t) . '/' . $name);
        }
        gfx_save($t, ['texts' => $texts, 'theme' => $unlist($theme, $url)]);
        $setup = gfx_shared_apply(gfx_setup($t));
        JsonOut(['error' => 0, 'msg' => gfx_text('Deleted'), 'media' => gfx_media_all($t, $setup), 'theme' => $setup['theme']]);
        break;

    case 'newkey':
        gfx_save($t, ['key' => gfx_new_key()]);
        JsonOut(['error' => 0, 'msg' => gfx_text('NewKeyDone'), 'key' => gfx_setup($t)['key']]);
        break;

    case 'conn':
        $in = json_decode((string)($_POST['conn'] ?? '{}'), true);
        $in = is_array($in) ? $in : [];
        if (!$setup['shareConf']['devices']) unset($in['conTiming'], $in['conWind']);
        $theme = gfx_theme_clean(array_intersect_key($in, array_flip(gfx_conn_keys())), $setup['theme']);
        $theme = gfx_theme_store($t, $setup, $theme, 'conn', $in['ownConn'] ?? null);
        gfx_jack_register($t, 'Timing', !empty($theme['conTiming']));
        gfx_jack_register($t, 'Wind', !empty($theme['conWind']));
        JsonOut(['error' => 0, 'msg' => gfx_text('Saved'), 'theme' => $theme]);
        break;
}

JsonOut(['error' => 1, 'msg' => gfx_text('ErrAction')]);
