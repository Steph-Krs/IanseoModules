<?php
/**
 * World Archery's public results API, and what the module keeps of its answers.
 *
 * Answers are kept in the system's temporary folder, never in the module's
 * folder, which the web server exposes: they hold dates of birth. Losing them
 * costs a new download, nothing else.
 */

const TXI_WA_API = 'https://api.worldarchery.org/v3/';

/** World Archery disciplines handled: outdoor target, indoor, field, 3D. */
const TXI_WA_DISCIPLINES = [1, 2, 3, 4];

/**
 * File keeping a document of the module.
 *
 * @param string $name Letters and digits.
 * @return string
 */
function txi_store_path($name) {
    $dir = rtrim(sys_get_temp_dir(), '/\\') . '/ianseo-txt-inter-' . md5(HTDOCS);
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    return $dir . '/' . preg_replace('/[^A-Za-z0-9_\-]/', '', $name) . '.json';
}

/**
 * Read a kept document.
 *
 * @param string $name
 * @param int $max_age Seconds, 0 for any age.
 * @return array|null
 */
function txi_store_get($name, $max_age = 0) {
    $f = txi_store_path($name);
    if (!is_file($f) || ($max_age && time() - filemtime($f) > $max_age)) return null;
    $d = json_decode((string)@file_get_contents($f), true);
    return is_array($d) ? $d : null;
}

/**
 * Keep a document, and drop the competitions left untouched for two months.
 *
 * @param string $name
 * @param array $data
 */
function txi_store_set($name, $data) {
    $f = txi_store_path($name);
    @file_put_contents($f, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
    foreach (glob(dirname($f) . '/comp*.json') ?: [] as $old) {
        if (time() - filemtime($old) > 60 * 86400) @unlink($old);
    }
}

/**
 * Several requests to the API, eight at a time, each tried twice.
 *
 * @param array $calls key => [path, params].
 * @param int $timeout Seconds per request.
 * @return array key => items of the answer, null when it could not be read.
 */
function txi_wa_many($calls, $timeout = 30) {
    $out = array_fill_keys(array_keys($calls), null);
    if (!function_exists('curl_multi_init')) return $out;
    for ($try = 0; $try < 2; $try++) {
        $queue = array_filter($calls, function ($k) use ($out) { return $out[$k] === null; }, ARRAY_FILTER_USE_KEY);
        if (!$queue) break;
        $mh = curl_multi_init();
        $running = [];
        $reached = false;
        do {
            while ($queue && count($running) < 8) {
                $k = array_key_first($queue);
                $ch = curl_init(TXI_WA_API . $queue[$k][0] . '?' . http_build_query($queue[$k][1]));
                unset($queue[$k]);
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'ianseo-txt-inter', CURLOPT_ENCODING => '']);
                curl_multi_add_handle($mh, $ch);
                $running[(int)$ch] = [$ch, $k];
            }
            curl_multi_exec($mh, $active);
            while ($info = curl_multi_info_read($mh)) {
                $ch = $info['handle'];
                $k = $running[(int)$ch][1];
                if (curl_getinfo($ch, CURLINFO_HTTP_CODE) > 0) $reached = true;
                if (curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200) {
                    $d = json_decode((string)curl_multi_getcontent($ch), true);
                    // "No result" comes as an error object in place of the list.
                    if (is_array($d) && isset($d['items'])) $out[$k] = is_array($d['items']) && !isset($d['items']['error']) ? $d['items'] : [];
                }
                curl_multi_remove_handle($mh, $ch);
                unset($running[(int)$ch]);
            }
            if ($running) curl_multi_select($mh, 0.5);
        } while ($running || $queue);
        curl_multi_close($mh);
        // Nothing answered at all: no network, a second round would only make the page wait.
        if (!$reached) break;
    }
    return $out;
}

/**
 * Competitions with results published over a period.
 *
 * @param string $from Y-m-d.
 * @param string $to Y-m-d.
 * @return array|null Newest first; null when World Archery cannot be reached.
 */
function txi_wa_list($from, $to) {
    $key = 'list_' . $from . '_' . $to;
    $kept = txi_store_get($key, 3600);
    if ($kept !== null) return $kept;
    $items = txi_wa_many(['l' => ['COMPETITIONS/', ['RBP' => 1000, 'WithResults' => 1, 'StartDate' => $from, 'EndDate' => $to]]])['l'];
    if ($items === null) return null;
    $out = [];
    foreach ($items as $c) {
        if (!empty($c['IsCancelled']) || !in_array(intval($c['ComDis'] ?? 0), TXI_WA_DISCIPLINES, true)) continue;
        $out[] = txi_wa_comp($c);
    }
    usort($out, function ($a, $b) { return strcmp($b['from'], $a['from']); });
    txi_store_set($key, $out);
    return $out;
}

/**
 * What the module uses of a competition of the API.
 *
 * @param array $c
 * @return array
 */
function txi_wa_comp($c) {
    return ['id' => intval($c['ID'] ?? 0), 'name' => trim((string)($c['Name'] ?? '')), 'place' => trim((string)($c['Place'] ?? '')),
        'country' => (string)($c['Country'] ?? ''), 'countryName' => (string)($c['CountryName'] ?? ''),
        'from' => (string)($c['DFrom'] ?? ''), 'to' => (string)($c['DTo'] ?? ''), 'disc' => intval($c['ComDis'] ?? 0)];
}

/**
 * How many French archers have a usable result in some competitions.
 *
 * A general ranking (indoor series) or a competition scored outside World
 * Archery's rounds (Vegas) names no way of counting the golds: it has no arrow,
 * no duel and no usable score, and counts as nothing.
 *
 * @param int[] $ids
 * @param array $ends id => last day, Y-m-d: an older result does not change any more.
 * @return array id => number, null when unknown.
 */
function txi_wa_french($ids, $ends) {
    $kept = txi_store_get('french') ?: [];
    $calls = $out = [];
    foreach ($ids as $id) {
        $k = $kept[$id] ?? null;
        $old = isset($ends[$id]) && strtotime($ends[$id]) < time() - 15 * 86400;
        if ($k && ($k['final'] || time() - $k['t'] < 3600)) $out[$id] = $k['n'];
        else $calls[$id] = ['INDIVIDUALQUALIFICATIONS/', ['CompId' => $id, 'Noc' => 'FRA', 'RBP' => -1]];
        if (isset($calls[$id])) $out[$id] = null;
        $final[$id] = $old;
    }
    if (!$calls) return $out;
    foreach (txi_wa_many($calls, 20) as $id => $items) {
        if ($items === null) continue;
        $n = 0;
        foreach ($items as $cat) {
            if ((string)($cat['GoldHeader'] ?? '') === '') continue;
            foreach ($cat['Results'] ?? [] as $r) if (intval($r['Score'] ?? 0) > 0) $n++;
        }
        $out[$id] = $n;
        $kept[$id] = ['n' => $n, 't' => time(), 'final' => $final[$id]];
    }
    txi_store_set('french', $kept);
    return $out;
}

/**
 * Download what World Archery publishes on the French archers of a competition,
 * except what takes one call per archer (txi_wa_details()).
 *
 * @param int $id
 * @return string '' when done, otherwise the language key of the reason.
 */
function txi_wa_load($id) {
    $id = intval($id);
    $fr = ['CompId' => $id, 'Noc' => 'FRA', 'RBP' => -1];
    $a = txi_wa_many([
        'comp'    => ['COMPETITIONS/', ['CompId' => $id, 'RBP' => -1]],
        'quals'   => ['INDIVIDUALQUALIFICATIONS/', $fr],
        'ranks'   => ['INDIVIDUALRANKINGS/', $fr],
        'matches' => ['INDIVIDUALMATCHES/', $fr],
        'formats' => ['COMPETITIONFORMATCOMPONENTS/', ['CompId' => $id]],
    ]);
    foreach ($a as $items) if ($items === null) return 'ErrApi';
    if (!$a['comp'] || intval($a['comp'][0]['ID'] ?? 0) !== $id) return 'ErrNoComp';
    $comp = txi_wa_comp($a['comp'][0]);
    if (!in_array($comp['disc'], TXI_WA_DISCIPLINES, true)) return 'ErrDiscipline';

    $archers = [];
    foreach ($a['quals'] as $cat) {
        if ((string)($cat['GoldHeader'] ?? '') === '') continue;
        foreach ($cat['Results'] ?? [] as $r) {
            $wa = intval($r['Athlete']['Id'] ?? 0);
            if (!$wa || intval($r['Score'] ?? 0) <= 0) continue;
            $archers[] = ['wa' => $wa, 'cat' => (string)$cat['Code'], 'family' => trim((string)($r['Athlete']['FName'] ?? '')),
                'given' => trim((string)($r['Athlete']['GName'] ?? '')), 'rank' => intval($r['Rnk'] ?? 0), 'final' => 0,
                'score' => intval($r['Score']), 'gold' => intval($r['Gold'] ?? 0), 'xnine' => intval($r['Xnine'] ?? 0),
                'gh' => (string)$cat['GoldHeader'], 'xh' => (string)($cat['XnineHeader'] ?? '')];
        }
    }
    if (!$archers) return 'ErrNoFrench';
    $final = [];
    foreach ($a['ranks'] as $cat) foreach ($cat['Results'] ?? [] as $r) $final[$cat['Code'] . '|' . intval($r['Athlete']['Id'] ?? 0)] = intval($r['Rnk'] ?? 0);
    foreach ($archers as $i => $x) $archers[$i]['final'] = $final[$x['cat'] . '|' . $x['wa']] ?? 0;

    // Qualification format of each individual category.
    $formats = [];
    foreach ($a['formats'] as $phase) {
        if (intval($phase['PhTypeId'] ?? 0) !== 1) continue;
        foreach ($phase['Events'] ?? [] as $e) {
            if (!empty($e['IsTeam'])) continue;
            $f = ['arrows' => intval($e['FmtArrowsNo'] ?? 0), 'dist' => [], 'face' => intval($e['FmtTargetFace'] ?? 0)];
            foreach ($e['FmtComponents'] ?? [] as $c) $f['dist'][] = intval($c['Distance'] ?? 0);
            if (!array_filter($f['dist']) && intval($e['FmtDistance'] ?? 0) > 0) $f['dist'] = [intval($e['FmtDistance']), intval($e['FmtDistance'])];
            $formats[(string)$e['EvCode']] = $f;
        }
    }
    $matches = [];
    foreach ($a['matches'] as $cat) {
        foreach ($cat['Matches'] ?? [] as $m) {
            $m['Cat'] = (string)$cat['Code'];
            $matches[] = $m;
        }
    }
    txi_store_set('comp' . $id, ['comp' => $comp, 'archers' => $archers, 'formats' => $formats, 'matches' => $matches,
        'bio' => [], 'sex' => [], 'dist' => [], 'asked' => [], 't' => time()]);
    return '';
}

/**
 * Archers of a kept competition whose details have not been asked for yet. The
 * date of birth is asked for as long as the licence is not known: a competition
 * may have been read when it was, and the licence have left the file since.
 *
 * @param array $d Kept competition.
 * @return string[] "WA identifier|category".
 */
function txi_wa_missing($d) {
    $settled = txi_settled(array_column($d['archers'], 'wa'));
    $out = [];
    foreach ($d['archers'] as $a) {
        $k = $a['wa'] . '|' . $a['cat'];
        if (empty($d['asked'][$k]) || (!array_key_exists($a['wa'], $settled) && !isset($d['sex'][$a['wa']]))) $out[] = $k;
    }
    return $out;
}

/**
 * Details taking one call per archer: scores per distance, and date of birth and
 * sex of those whose licence is not known yet.
 *
 * @param int $id
 * @param int $n Archers of this round.
 * @return array ['left' => archers still to ask for, 'total' => all of them] or ['error' => key].
 */
function txi_wa_details($id, $n = 24) {
    $d = txi_store_get('comp' . intval($id));
    if (!$d) return ['error' => 'ErrExpired'];
    $todo = array_slice(txi_wa_missing($d), 0, $n);
    $ids = array_unique(array_map('intval', $todo));
    $settled = txi_settled($ids);
    $calls = [];
    foreach ($todo as $k) {
        list($wa, $cat) = explode('|', $k, 2);
        // Field and 3D: World Archery publishes part of the arrows only, no score per distance to draw from them.
        if (empty($d['asked'][$k]) && in_array($d['comp']['disc'], [1, 2], true)) $calls['a|' . $k] = ['INDIVIDUALQUALIFICATIONARROWS/', ['CompId' => intval($id), 'Id' => $wa, 'CatCode' => $cat]];
        if (!array_key_exists($wa, $settled) && !isset($d['sex'][$wa])) $calls['b|' . $wa] = ['ATHLETEBIOGRAPHY/', ['Id' => $wa, 'Detailed' => 'false']];
    }
    $answers = txi_wa_many($calls, 20);
    // Connection lost on the way: stop there, rather than keep archers without date of birth nor distances.
    if ($answers && !array_filter($answers, 'is_array')) return ['error' => 'ErrApi'];
    foreach ($answers as $key => $items) {
        // bytes: the prefix is one ASCII letter and a bar.
        $k = substr($key, 2);
        if ($key[0] === 'b') {
            $dob = (string)($items[0]['DoB'] ?? '');
            $d['bio'][$k] = preg_match('/^[12]\d{3}-\d\d-\d\d$/', $dob) ? $dob : '';
            $d['sex'][$k] = ['M' => 0, 'F' => 1, 'W' => 1][mb_strtoupper((string)($items[0]['Gender'] ?? ''))] ?? -1;
            continue;
        }
        $sums = [];
        foreach ($items ?: [] as $dist) {
            $s = 0;
            foreach ($dist['Ends'] ?? [] as $e) foreach ((array)($e['Arrows'] ?? []) as $v) $s += txi_arrow_value($v);
            $sums[intval($dist['Distance'] ?? 0)] = $s;
        }
        ksort($sums);
        $d['dist'][$k] = array_values($sums);
    }
    foreach ($todo as $k) $d['asked'][$k] = 1;
    txi_store_set('comp' . intval($id), $d);
    return ['left' => count(txi_wa_missing($d)), 'total' => count($d['archers'])];
}

/**
 * Points of an arrow as World Archery prints it.
 *
 * @param string $a "X", "10", "9*", "M"…
 * @return int
 */
function txi_arrow_value($a) {
    $a = mb_strtoupper(trim(str_replace('*', '', (string)$a)));
    return $a === 'X' ? 10 : intval($a);
}
