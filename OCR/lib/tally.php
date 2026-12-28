<?php
/**
 * Counts of how the reading does: sheets read, grids missed, archers not told, arrows the operator
 * had to correct, how long it took. The cells kept (lib/collect.php) only show the cards that could
 * be written: these tell what fails, where, and what to work on next.
 *
 * Numbers added up by month for the whole installation, by kind of device and of sheet: no picture,
 * no competition, no archer, no user. Kept with the cells, under the same switch and refusal: one
 * small JSON file a month (tally/<month>.json).
 */

/** What is counted. Shares: found of want, known and unsure of found, fixed and fixedsure of arrows. */
define('OCR_TALLY', ['sheets', 'none', 'want', 'found', 'known', 'code', 'header', 'place', 'unsure', 'arrows', 'sure',
    'fixed', 'fixedsure', 'fixedx', 'taken', 'numbers', 'numbersunsure', 'written', 'refused', 'reread',
    'auto', 'manual', 'video', 'file', 't1', 't2', 't5', 't10', 't20', 'tmore', 'net5', 'net15', 'net60', 'netmore', 'netfail']);

/** The folder of the counts: beside the cells kept. */
function ocr_tally_root() {
    return dirname(ocr_collect_root()) . '/tally';
}

/**
 * A page's counts added to the month's.
 *
 * @param array $counts {device: 'pc' or 'phone' => {kind: 'Q' or 'D' => {name => n}}}, known names only.
 */
function ocr_tally_add(array $counts) {
    $add = [];
    foreach (['pc', 'phone'] as $device) {
        foreach (['Q', 'D'] as $kind) {
            foreach (OCR_TALLY as $name) {
                $n = (int)($counts[$device][$kind][$name] ?? 0);
                if ($n > 0) $add[$device][$kind][$name] = min($n, 5000);
            }
        }
    }
    if (!$add) return;
    $dir = ocr_tally_root();
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return;
    $f = @fopen($dir . '/' . date('Y-m') . '.json', 'c+');
    if (!$f) return;
    flock($f, LOCK_EX);
    $held = json_decode((string)stream_get_contents($f), true);
    if (!is_array($held)) $held = [];
    foreach ($add as $device => $kinds) {
        foreach ($kinds as $kind => $names) {
            foreach ($names as $name => $n) $held[$device][$kind][$name] = (int)($held[$device][$kind][$name] ?? 0) + $n;
        }
    }
    ftruncate($f, 0);
    rewind($f);
    fwrite($f, json_encode($held));
    flock($f, LOCK_UN);
    fclose($f);
}

/** The months counted, the latest first. -> ['YYYY-MM' => {device => {kind => {name => n}}}] */
function ocr_tally_months() {
    $out = [];
    foreach (array_reverse(glob(ocr_tally_root() . '/*.json') ?: []) as $file) {
        $held = json_decode((string)@file_get_contents($file), true);
        if (is_array($held) && preg_match('/^\d{4}-\d{2}$/', basename($file, '.json'))) $out[basename($file, '.json')] = $held;
    }
    return $out;
}

/** The counts older than a month ('YYYY-MM'), removed. */
function ocr_tally_purge($limit) {
    foreach (glob(ocr_tally_root() . '/*.json') ?: [] as $file) {
        if (strcmp(basename($file, '.json'), $limit) < 0) @unlink($file);
    }
}

/** How long half of the sheets took at most, from the counts by length of time ('' without any). */
function ocr_tally_time(array $c) {
    $steps = ['t1' => 1, 't2' => 2, 't5' => 5, 't10' => 10, 't20' => 20, 'tmore' => 0];
    $all = 0;
    foreach ($steps as $name => $s) $all += (int)($c[$name] ?? 0);
    $sum = 0;
    foreach ($steps as $name => $s) {
        $sum += (int)($c[$name] ?? 0);
        if ($all && 2 * $sum >= $all) return $s ? '< ' . $s . ' s' : '> 20 s';
    }
    return '';
}

/** The counts of the last twelve months, for the administrator. -> HTML, '' without any. */
function ocr_tally_table() {
    $rows = '';
    foreach (array_slice(ocr_tally_months(), 0, 12, true) as $month => $devices) {
        foreach (['pc' => 'TallyPc', 'phone' => 'TallyPhone'] as $device => $label) {
            foreach (['Q' => 'TallyQ', 'D' => 'TallyD'] as $kind => $what) {
                $c = $devices[$device][$kind] ?? null;
                if (!$c) continue;
                $n = function ($k) use ($c) { return (int)($c[$k] ?? 0); };
                $share = function ($a, $b, $digits = 0) { return $b ? number_format(100 * $a / $b, $digits, ',', ' ') . ' %' : '-'; };
                $rows .= '<tr><td>' . $month . '</td><td>' . ocr_t($label) . '</td><td>' . ocr_t($what) . '</td><td>' . $n('sheets') . '</td><td>'
                    . $share($n('found'), $n('want')) . '</td><td>' . $share($n('known'), $n('found')) . '</td><td>'
                    . $share($n('sure'), $n('arrows')) . '</td><td>' . $share($n('fixed'), $n('arrows'), 2) . '</td><td>'
                    . $share($n('fixedsure'), $n('arrows'), 2) . '</td><td>' . ocr_tally_time($c) . '</td></tr>';
            }
        }
    }
    if ($rows === '') return '';
    $heads = '';
    foreach (['TallyMonth', 'TallyDevice', 'TallyKind', 'TallySheets', 'TallyFound', 'TallyKnown', 'TallySure', 'TallyFixed', 'TallyFixedSure', 'TallyTime'] as $key) {
        $heads .= '<th>' . ocr_t($key) . '</th>';
    }
    return '<details class="ocr-tally"><summary>' . ocr_t('TallyTitle') . '</summary><p class="ocr-hint">' . ocr_t('TallyHint') . '</p>'
        . '<div class="ocr-scroll"><table class="ocr-tally-table"><thead><tr>' . $heads . '</tr></thead><tbody>' . $rows . '</tbody></table></div></details>';
}
