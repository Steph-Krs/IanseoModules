<?php
/**
 * Cells kept to improve the reading: when a card is written into ianseo, the page sends the
 * few cells its reading hesitated on, or got wrong, with the value the operator settled on.
 * On a server several organisers share, this is what the networks learn from next.
 *
 * Nothing kept tells whose card it was: a cell's picture shows figures of the table only (the
 * page blanks whatever lies outside its cells: the printed names, the signatures), its name is
 * drawn at random by the page, and neither the archer, the target, the competition nor the time
 * is sent or noted (the month only, for what is old to go).
 *
 * Stored in the module's data/ folder (refused over HTTP; an update leaves it alone), not in the
 * temporary directory a server empties. One folder a month, laid out as those of the cells to
 * check (lib/labels.php): items.jsonl, labels.jsonl, and the pictures. Beside them, the month's
 * counts (lib/tally.php).
 *
 * On by default where the installation has user accounts, off elsewhere: on a computer of its own,
 * nobody would ever use them. The administrator turns it on or off (verify.php), and an organiser
 * may refuse it for their competition (the reading pages).
 */

require_once __DIR__ . '/dev.php';
require_once __DIR__ . '/labels.php';
require_once __DIR__ . '/tally.php';

define('OCR_COLLECT_SENT', 200);         // cells of one sending (several cards), at most
define('OCR_COLLECT_MONTHS', 24);        // kept that many months
define('OCR_COLLECT_PICTURE', 32768);    // bytes of a cell's picture, at most (2 KB as the pages make them)
define('OCR_COLLECT_INDEX', 25000000);   // bytes of the lists, all months: some 70,000 cells, 150 MB of pictures

/**
 * Whether the cards written on this installation leave cells to learn from.
 *
 * @return bool
 */
function ocr_collect_on() {
    global $CFG;
    $set = ocr_settings()['collect'];
    if ($set === '1' || $set === '0') return $set === '1';
    return !empty($CFG->USERAUTH);
}

/**
 * Turned on or off by the administrator.
 *
 * @param bool $on
 */
function ocr_collect_set($on) {
    SetParameter(OCR_COLLECT_PARAM, $on ? '1' : '0');
    ocr_settings(true);
}

/**
 * Whether the open competition's organiser refused it (a parameter of the competition: refused
 * for whoever reads its cards, on any device).
 *
 * @return bool
 */
function ocr_collect_refused() {
    return (string)getModuleParameter('OCR', 'NoKeep', '') === '1';
}

/**
 * Refused, or allowed again, for the open competition.
 *
 * @param bool $refuse
 */
function ocr_collect_refuse($refuse) {
    if ($refuse) setModuleParameter('OCR', 'NoKeep', '1');
    else delModuleParameter('OCR', 'NoKeep');
}

/**
 * The folder holding every month: the module's data/, or the temporary directory where the
 * module's own folder cannot be written.
 *
 * @return string Absolute path, without a trailing slash.
 */
function ocr_collect_root() {
    $data = dirname(__DIR__) . '/data';
    if (is_dir($data . '/cells') || is_writable(is_dir($data) ? $data : dirname($data))) return $data . '/cells';
    return dirname(ocr_label_root()) . '/cells';
}

/** The months kept, oldest first. -> [absolute path] */
function ocr_collect_folders() {
    return array_values(array_filter(glob(ocr_collect_root() . '/*', GLOB_ONLYDIR) ?: [], function ($dir) {
        return (bool)preg_match('/^\d{4}-\d{2}$/', basename($dir));
    }));
}

/** This month's folder, created. '' when it cannot be. */
function ocr_collect_dir() {
    $root = ocr_collect_root();
    $dir = $root . '/' . date('Y-m');
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return '';
    // The refusal over HTTP goes with the folder, even one made again by hand.
    if (!is_file(dirname($root) . '/.htaccess')) @file_put_contents(dirname($root) . '/.htaccess', "Require all denied\n");
    return $dir;
}

/**
 * A cell's picture as it is kept: its pixels, nothing else of the file sent.
 *
 * WebP (what most browsers make: half a JPEG's weight): the chunk of the picture alone, in a file
 * of its own; not coded again, which would cost it some of its quality. JPEG (the others): made
 * again from its pixels.
 *
 * @param string $file The file sent.
 * @return array|null [extension, file], or null for what is no small picture.
 */
function ocr_collect_picture($file) {
    // bytes: the size and the parts of a file, not text
    if ($file === '' || strlen($file) > OCR_COLLECT_PICTURE) return null;
    // bytes: a WebP file's signature
    if (substr($file, 0, 4) === 'RIFF' && substr($file, 8, 4) === 'WEBP') {
        $pixels = '';
        // bytes: its chunks, one after the other: a name (4), a length (4), the data, padded to be even
        for ($at = 12; $at + 8 <= strlen($file); $at += 8 + $n + $n % 2) {
            $n = unpack('V', substr($file, $at + 4, 4))[1];
            if (substr($file, $at, 4) === 'VP8 ') $pixels = substr($file, $at + 8, $n);
        }
        // bytes: the same, for the file written
        $n = strlen($pixels);
        $file = 'RIFF' . pack('V', 12 + $n + $n % 2) . 'WEBPVP8 ' . pack('V', $n) . $pixels . ($n % 2 ? "\0" : '');
    }
    $info = @getimagesizefromstring($file);
    if (!$info || $info[0] < 8 || $info[1] < 8 || $info[0] > 1200 || $info[1] > 400) return null;
    if ($info[2] === IMAGETYPE_WEBP) return ['webp', $file];
    $img = $info[2] === IMAGETYPE_JPEG ? @imagecreatefromstring($file) : false;
    if (!$img) return null;
    ob_start();
    $ok = imagejpeg($img, null, 85);
    $out = (string)ob_get_clean();
    imagedestroy($img);
    return $ok ? ['jpg', $out] : null;
}

/**
 * Cells of cards written. Each: {uid (drawn at random by the page), kind, key, line ('total'
 * or ''), label, allowed, face (the values printed on the target face), reading: [[value, p]…],
 * got (the arrow written into ianseo), want (a number: what the arrows make), box, size (of its
 * picture, in bytes)}, and value when it is sure: chosen by the operator (by 'op'), or held by
 * ianseo before the reading ('db'). Without one, the cell waits on the page of the cells to check.
 *
 * @param string $pictures The cells' pictures, one after the other, in their order.
 * @return int Cells added.
 */
function ocr_collect_add(array $items, $pictures) {
    $size = 0;
    foreach (ocr_collect_folders() as $month) $size += (int)@filesize($month . '/items.jsonl');
    $dir = $size < OCR_COLLECT_INDEX ? ocr_collect_dir() : '';
    if ($dir === '') return 0;
    // The first of the month: a file's own date would tell when the card was read.
    $when = strtotime(date('Y-m-01 00:00:00'));
    $added = $at = 0;
    $lines = $labels = '';
    foreach (array_slice($items, 0, OCR_COLLECT_SENT) as $it) {
        if (!is_array($it)) break;
        // bytes: this cell's picture, in the pictures sent
        $bytes = substr($pictures, $at, max(0, (int)($it['size'] ?? 0)));
        // bytes: where the next one starts
        $at += strlen($bytes);
        $uid = ocr_label_uid($it['uid'] ?? '');
        if ($uid === '') continue;
        // The card read again on the same page (imported, then validated): its value only.
        if (ocr_label_picture($dir, $uid) === '') {
            $picture = ocr_collect_picture($bytes);
            if (!$picture) continue;
            $file = $dir . '/' . $uid . '.' . $picture[0];
            if (@file_put_contents($file, $picture[1]) === false) continue;
            @touch($file, $when);
            $lines .= json_encode(ocr_collect_item($uid, $it, $picture[0])) . "\n";
            $added++;
        }
        $value = array_key_exists('value', $it) ? ocr_label_value($it['value']) : null;
        if ($value !== null) {
            $labels .= json_encode(['uid' => $uid, 'value' => $value, 'by' => ($it['by'] ?? '') === 'db' ? 'db' : 'op']) . "\n";
        }
    }
    foreach (['items' => $lines, 'labels' => $labels] as $name => $text) {
        if ($text === '') continue;
        @file_put_contents($dir . '/' . $name . '.jsonl', $text, FILE_APPEND | LOCK_EX);
        @touch($dir . '/' . $name . '.jsonl', $when);
    }
    return $added;
}

/** A cell as it is listed: known keys only, each held to its form. */
function ocr_collect_item($uid, array $it, $ext) {
    $item = ocr_label_item($uid, $it);
    unset($item['enId'], $item['dist'], $item['time']);
    $item['line'] = $item['line'] === 'total' ? 'total' : '';
    $item['ext'] = $ext;
    $item['face'] = [];
    foreach (array_slice((array)($it['face'] ?? []), 0, 16) as $v) {
        $v = ocr_label_value($v);
        if ($v !== null && $v !== '') $item['face'][] = $v;
    }
    if (isset($it['got'])) $item['got'] = (string)ocr_label_value($it['got']);
    if (isset($it['want']) && is_numeric($it['want'])) $item['want'] = (int)$it['want'];
    $item['ver'] = ocr_version();
    return $item;
}

/** The module's version: which networks read the cell. */
function ocr_version() {
    $v = json_decode((string)@file_get_contents(dirname(__DIR__) . '/version.json'), true);
    return is_array($v) ? (string)($v['version'] ?? '') : '';
}

/** Remove the months kept longer than the retention period. */
function ocr_collect_purge() {
    $limit = date('Y-m', strtotime(date('Y-m-01') . ' -' . OCR_COLLECT_MONTHS . ' months'));
    foreach (ocr_collect_folders() as $dir) {
        if (strcmp(basename($dir), $limit) < 0) ocr_collect_remove($dir);
    }
    ocr_tally_purge($limit);
}

/** Remove a month's cells. -> pictures removed */
function ocr_collect_remove($dir) {
    $n = 0;
    foreach (glob($dir . '/*') ?: [] as $file) {
        if (@unlink($file) && !preg_match('/\.jsonl$/', $file)) $n++;
    }
    @rmdir($dir);
    return $n;
}

/** What is kept so far. -> ['cells' => n, 'sure' => n (with a value)] */
function ocr_collect_count() {
    $cells = $sure = 0;
    foreach (ocr_collect_folders() as $dir) {
        $cells += count(ocr_label_lines($dir . '/items.jsonl'));
        $sure += count(ocr_label_done($dir));
    }
    return ['cells' => $cells, 'sure' => $sure];
}

/** Every cell kept and the counts, as one ZIP archive sent to the browser. False when it cannot be built. */
function ocr_collect_zip() {
    $dirs = ocr_collect_folders();
    if (!$dirs && !ocr_tally_months() || !class_exists('ZipArchive')) return false;
    @set_time_limit(0);
    $tmp = tempnam(sys_get_temp_dir(), 'ocr');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) return false;
    foreach ($dirs as $dir) {
        foreach (glob($dir . '/*') ?: [] as $file) {
            $name = basename($dir) . '/' . basename($file);
            $zip->addFile($file, $name);
            // A picture does not compress: stored as it is, the archive is built at once.
            if (!preg_match('/\.jsonl$/', $file)) $zip->setCompressionName($name, ZipArchive::CM_STORE);
        }
    }
    foreach (glob(ocr_tally_root() . '/*.json') ?: [] as $file) $zip->addFile($file, 'tally/' . basename($file));
    if (!$zip->close()) return false;
    // A download given up half-way must not leave the archive behind.
    ignore_user_abort(true);
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="ocr-cells-' . date('Y-m-d') . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    return true;
}

/**
 * What the reading pages say of it, under their lead, and the box to refuse it for this
 * competition. '' where nothing is kept.
 *
 * @return string HTML.
 */
function ocr_collect_notice() {
    if (!ocr_collect_on() || !ocr_can_write()) return '';
    return '<p class="ocr-hint ocr-kept">' . ocr_t('CollectNotice') . ' <label><input type="checkbox" id="ocr-refuse"'
        . (ocr_collect_refused() ? ' checked' : '') . '> ' . ocr_t('CollectRefuse') . '</label></p>';
}
