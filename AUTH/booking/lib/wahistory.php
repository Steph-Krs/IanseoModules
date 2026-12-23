<?php
/**
 * booking/lib/wahistory.php — the archer's World Archery results (public/stats-wa.php).
 *
 * The archer links their account to the World Archery athlete they are (search by name, any
 * country: the name may be written differently there and a licensee of the federation may shoot
 * for another country). A copy of what World Archery publishes on that athlete is kept in
 * BookingWaAthletes and fetched again on request: every competition (date, category, score,
 * ranks), the duels won and lost with their arrows, the qualification ends when published.
 *
 * World Archery gives neither the distance nor the face of a result. A result enters a federation
 * combination of the statistics only through a rule written by hand (lib/wa-rules.json): discipline
 * and category named, complete round, score possible, no "11" scoring. Never for the national
 * distinctions (badge false). A result the archer already has — shot on this server, or registered
 * in their federation record (scores shot abroad are often registered there) — is not counted
 * twice: the server's shoot stays as it is; the federation's keeps its place and its distinction
 * rights and receives the World Archery arrows (end by end, success zone).
 *
 * API checked 2026-12-03: ATHLETES/?Name=&Country= (search, a piece of the name; Id ignored),
 * ATHLETERESULTS/?Id= (one item per competition and category), ATHLETEMATCHES/?Id= (every match,
 * both sides, arrows), INDIVIDUALQUALIFICATIONARROWS/?CompId=&Id=&CatCode= (ends; CatCode required),
 * INDIVIDUALQUALIFICATIONS/?CompId=&CatCode=&Id= (GoldHeader "11" = the trial scoring with 11).
 */
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/other.php';      // bk_other_norm, bk_other_close, bk_wa_profile_url
require_once __DIR__ . '/palmares.php';   // bk_pal_birth_year

define('BK_WH_API', 'https://api.worldarchery.org/v3/');
define('BK_WH_REFRESH_HOURS', 24);

/** Is the table there (schema played)? Read with $force: a missing table never kills the page. */
function bk_wh_ready()
{
    static $ok = null;
    if ($ok === null) {
        $q = safe_r_sql("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingWaAthletes'", false, true);
        $ok = $q && safe_fetch($q) ? true : false;
    }
    return $ok;
}

/** One call to the API; the decoded answer, or null when World Archery cannot be reached. */
function bk_wh_get($path, array $params)
{
    if (!function_exists('curl_init')) return null;
    $ch = curl_init(BK_WH_API . $path . '?' . http_build_query($params));
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_ENCODING => '',
        CURLOPT_USERAGENT => 'ianseo-booking (statistics)'));
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || !$body) return null;
    $j = json_decode($body, true);
    return is_array($j) ? $j : null;
}

/** Several calls, $parallel at a time: [key => body] for those that answered 200. */
function bk_wh_many(array $urls, $parallel = 8)
{
    if (!function_exists('curl_multi_init') || !$urls) return array();
    $queue = $urls; $out = array(); $running = array();
    $mh = curl_multi_init();
    $add = function () use (&$queue, &$running, $mh) {
        reset($queue);
        $k = key($queue);
        $ch = curl_init($queue[$k]);
        unset($queue[$k]);
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'ianseo-booking (statistics)'));
        curl_multi_add_handle($mh, $ch);
        $running[(int) $ch] = array($ch, $k);
    };
    while ($queue && count($running) < $parallel) $add();
    do {
        curl_multi_exec($mh, $active);
        while ($info = curl_multi_info_read($mh)) {
            $ch = $info['handle'];
            $k = $running[(int) $ch][1];
            if (curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200) $out[$k] = (string) curl_multi_getcontent($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            unset($running[(int) $ch]);
            if ($queue) $add();
        }
        if ($active) curl_multi_select($mh, 1.0);
    } while ($active || $running);
    curl_multi_close($mh);
    return $out;
}

/**
 * Athletes World Archery may know under the name typed, in every country unless $noc is given.
 * The API finds a piece of a name: each word of what was typed is searched, then the matches
 * are kept when the family or the given name is close to one of those words (typos forgiven).
 * Ordered: both names close first, then the sex and the age of the account, then the name.
 * List of ['id', 'family', 'given', 'noc', 'sex' ('M'/'W'), 'age', 'score', 'ageOk'], or null
 * when World Archery cannot be reached. $sex 'M'/'W' or '', $birthYear 0 when unknown.
 */
function bk_wh_search($typed, $noc, $sex, $birthYear)
{
    $words = array_values(array_unique(array_filter(explode(' ', bk_other_norm($typed)), function ($w) {
        return mb_strlen($w) >= 2;
    })));
    if (!$words) return array();
    $noc = preg_match('/^[A-Z]{3}$/', (string) $noc) ? (string) $noc : '';
    // The API wants an exact piece: the words, then a few letters of the start and of the middle
    // of the long ones (a typo, a missing double letter, is still found and filtered below) —
    // three letters in one country, four in all of them, where three would bring thousands.
    $pieces = array_slice($words, 0, 3);
    $len = $noc !== '' ? 3 : 4;
    foreach ($words as $w) {
        if (mb_strlen($w) < 5) continue;
        $pieces[] = mb_substr($w, 0, $len);
        $pieces[] = mb_substr($w, 2, $len);
    }
    $items = array(); $reached = false;
    foreach (array_slice(array_values(array_unique($pieces)), 0, 7) as $w) {
        $p = array('Name' => $w, 'RBP' => 200);
        if ($noc !== '') $p['Country'] = $noc;
        $d = bk_wh_get('ATHLETES/', $p);
        if ($d === null) continue;
        $reached = true;
        foreach ((array) ($d['items'] ?? array()) as $it) {
            $id = (string) ($it['Id'] ?? '');
            if (ctype_digit($id)) $items[$id] = $it;
        }
    }
    if (!$reached) return null;
    $year = intval(date('Y'));
    $out = array();
    foreach ($items as $id => $it) {
        if ($noc !== '' && ($it['NOC'] ?? '') !== $noc) continue;
        $fam = (string) ($it['FName'] ?? ''); $giv = (string) ($it['GName'] ?? '');
        $famOk = false; $givOk = false;
        foreach ($words as $w) {
            if (bk_other_close($w, $fam)) $famOk = true;
            if (bk_other_close($w, $giv)) $givOk = true;
        }
        // A family name written as two words at World Archery ("DE LA TOUR"): the whole typed name.
        if (!$famOk && bk_other_close(implode(' ', $words), $fam)) $famOk = true;
        if (!$famOk && !$givOk) continue;
        $age = intval($it['Age'] ?? 0);
        $ageOk = $birthYear > 1900 && $age > 0 ? in_array($year - $age, array($birthYear, $birthYear + 1, $birthYear - 1), true) : null;
        $g = ($it['Gender'] ?? '') === 'W' ? 'W' : 'M';
        $score = ($famOk ? 2 : 0) + ($givOk ? 1 : 0) + ($sex !== '' && $sex === $g ? 1 : 0) + ($ageOk ? 1 : 0);
        $out[] = array('id' => intval($id), 'family' => trim($fam), 'given' => trim($giv), 'noc' => (string) ($it['NOC'] ?? ''),
                       'sex' => $g, 'age' => $age, 'score' => $score, 'ageOk' => $ageOk);
    }
    usort($out, function ($a, $b) {
        return $b['score'] - $a['score'] ?: strcmp(bk_other_norm($a['family'] . ' ' . $a['given']), bk_other_norm($b['family'] . ' ' . $b['given']));
    });
    return array_slice($out, 0, 40);
}

/** Value of an arrow as World Archery prints it ("X", "10", "M"…). */
function bk_wh_arrow_value($a)
{
    $a = mb_strtoupper(trim((string) $a));
    if ($a === 'X') return 10;
    return ctype_digit($a) ? intval($a) : 0;
}

/**
 * Everything World Archery publishes on an athlete, as kept: ['results' => list of ['comp',
 * 'name', 'place', 'date', 'dateTo', 'disc', 'level', 'cat', 'score', 'qrank', 'rank', 'won',
 * 'lost', 'arrows', 'ends' => [distance => [points per end]], 'qspread' / 'dspread' => [printed
 * value => arrows], 'gh' => what World Archery counts as gold ("10", "11"…)]], or null when it
 * cannot be reached. Individual results only.
 */
function bk_wh_fetch($waId)
{
    $waId = intval($waId);
    $res = bk_wh_get('ATHLETERESULTS/', array('Id' => $waId, 'RBP' => 1000));
    if ($res === null) return null;
    $matches = bk_wh_get('ATHLETEMATCHES/', array('Id' => $waId, 'RBP' => 3000));
    $wl = array(); $dsp = array();
    foreach ((array) ($matches['items'] ?? array()) as $m) {
        if (intval($m['IsTeam'] ?? 0)) continue;
        $k = intval($m['CompID'] ?? 0) . '|' . (string) ($m['Cat'] ?? '');
        foreach (array('Competitor1', 'Competitor2') as $c) {
            if (intval($m[$c]['Athlete']['Id'] ?? 0) !== $waId) continue;
            $other = $c === 'Competitor1' ? 'Competitor2' : 'Competitor1';
            if (!empty($m[$c]['WinLose'])) $wl[$k]['won'] = ($wl[$k]['won'] ?? 0) + 1;
            elseif (!empty($m[$other]['WinLose'])) $wl[$k]['lost'] = ($wl[$k]['lost'] ?? 0) + 1;
            foreach (array('Arr', 'ArrTB') as $f) {
                foreach (explode(',', (string) ($m[$c][$f] ?? '')) as $a) {
                    $a = mb_strtoupper(trim($a));
                    if ($a !== '') $dsp[$k][$a] = ($dsp[$k][$a] ?? 0) + 1;
                }
            }
        }
    }
    $list = array(); $urls = array();
    foreach ((array) ($res['items'] ?? array()) as $r) {
        if (intval($r['IsTeam'] ?? 0)) continue;
        $comp = intval($r['Id'] ?? 0);
        $cat = (string) ($r['Cat'] ?? '');
        if ($comp <= 0 || $cat === '') continue;
        $k = $comp . '|' . $cat;
        $list[$k] = array('comp' => $comp, 'name' => (string) ($r['Name'] ?? ''), 'place' => (string) ($r['CountryName'] ?? ''),
            'date' => (string) ($r['DFrom'] ?? ''), 'dateTo' => (string) ($r['DTo'] ?? ''), 'disc' => intval($r['ComDis'] ?? 0),
            'level' => (string) ($r['ComLevelDescr'] ?? ''), 'cat' => $cat, 'score' => intval($r['QuScore'] ?? 0),
            'qrank' => intval($r['QuRnk'] ?? 0), 'rank' => intval($r['Rnk'] ?? 0),
            'won' => intval($wl[$k]['won'] ?? 0), 'lost' => intval($wl[$k]['lost'] ?? 0),
            'arrows' => 0, 'ends' => array(), 'qspread' => array(), 'dspread' => $dsp[$k] ?? array(), 'gh' => '');
        // The ends are only of use where a rule may place the result: outdoor and indoor rounds.
        if (intval($r['QuScore'] ?? 0) > 0 && in_array(intval($r['ComDis'] ?? 0), array(1, 2), true)) {
            $urls[$k] = BK_WH_API . 'INDIVIDUALQUALIFICATIONARROWS/?' . http_build_query(array('CompId' => $comp, 'Id' => $waId, 'CatCode' => $cat));
        }
    }
    foreach (bk_wh_many($urls) as $k => $body) {
        $data = json_decode($body, true);
        $items = is_array($data) && isset($data['items']) && is_array($data['items']) && !isset($data['items']['error']) ? $data['items'] : array();
        usort($items, function ($a, $b) { return intval($a['Distance'] ?? 0) <=> intval($b['Distance'] ?? 0); });
        $d = 0;
        foreach ($items as $dist) {
            if ($list[$k]['gh'] === '') $list[$k]['gh'] = (string) ($dist['GoldHeader'] ?? '');
            $ends = (array) ($dist['Ends'] ?? array());
            usort($ends, function ($a, $b) { return intval($a['End'] ?? 0) <=> intval($b['End'] ?? 0); });
            $points = array();
            foreach ($ends as $e) {
                $arrows = (array) ($e['Arrows'] ?? array());
                if (!$arrows) continue;
                $points[] = array_sum(array_map('bk_wh_arrow_value', $arrows));
                $list[$k]['arrows'] += count($arrows);
                foreach ($arrows as $a) {
                    $a = mb_strtoupper(trim((string) $a));
                    if ($a !== '') $list[$k]['qspread'][$a] = ($list[$k]['qspread'][$a] ?? 0) + 1;
                }
            }
            if ($points) $list[$k]['ends'][++$d] = $points;
        }
    }
    // Arrows not published: the qualification list still tells how World Archery counted (GoldHeader).
    $q = array();
    foreach (array_keys($urls) as $k) {
        if ($list[$k]['gh'] !== '') continue;
        $q[$k] = BK_WH_API . 'INDIVIDUALQUALIFICATIONS/?' . http_build_query(array('CompId' => $list[$k]['comp'], 'CatCode' => $list[$k]['cat'], 'Id' => $waId, 'RBP' => 5));
    }
    foreach (bk_wh_many($q) as $k => $body) {
        $data = json_decode($body, true);
        foreach ((array) ($data['items'] ?? array()) as $it) if (is_array($it) && isset($it['GoldHeader'])) { $list[$k]['gh'] = (string) $it['GoldHeader']; break; }
    }
    return array('results' => array_values($list));
}

/** The World Archery athlete linked to a licence, with the copy of their results, or null. */
function bk_wh_link_get($licence)
{
    if (!bk_wh_ready()) return null;
    $q = safe_r_sql("SELECT * FROM BookingWaAthletes WHERE BxLicence = " . StrSafe_DB(bk_clean_licence($licence)), false, true);
    $r = $q ? safe_fetch($q) : null;
    if (!$r) return null;
    $data = json_decode((string) $r->BxData, true);
    return array('id' => intval($r->BxAthlete), 'name' => (string) $r->BxName, 'noc' => (string) $r->BxNoc, 'updated' => (string) $r->BxUpdated,
                 'results' => is_array($data) ? (array) ($data['results'] ?? array()) : array());
}

/** The World Archery athlete linked to a licence, WITHOUT the copy of their results (light: home page, profile), or null. */
function bk_wh_link_id($licence)
{
    // $force: the table not there yet gives false, without a look at the catalogue first.
    $q = safe_r_sql("SELECT BxAthlete, BxName, BxNoc FROM BookingWaAthletes WHERE BxLicence = " . StrSafe_DB(bk_clean_licence($licence)), false, true);
    $r = $q ? safe_fetch($q) : null;
    return $r ? array('id' => intval($r->BxAthlete), 'name' => (string) $r->BxName, 'noc' => (string) $r->BxNoc) : null;
}

/** Link a licence to a World Archery athlete (or refresh): fetched now. False when World Archery cannot be reached. */
function bk_wh_link($licence, $waId, $name, $noc)
{
    @set_time_limit(120);
    $data = bk_wh_fetch($waId);
    if ($data === null) return false;
    safe_w_sql("REPLACE INTO BookingWaAthletes SET BxLicence = " . StrSafe_DB(bk_clean_licence($licence)) . ", BxAthlete = " . intval($waId)
        . ", BxName = " . StrSafe_DB(mb_substr((string) $name, 0, 100)) . ", BxNoc = " . StrSafe_DB(mb_substr((string) $noc, 0, 5))
        . ", BxData = " . StrSafe_DB(json_encode($data, JSON_UNESCAPED_UNICODE)) . ", BxUpdated = NOW()");
    return true;
}

/** Remove the link of a licence and the copy of its results. */
function bk_wh_unlink($licence)
{
    safe_w_sql("DELETE FROM BookingWaAthletes WHERE BxLicence = " . StrSafe_DB(bk_clean_licence($licence)), false, array(1146));
}

/** May the results be fetched again now (once per BK_WH_REFRESH_HOURS)? */
function bk_wh_can_refresh($licence)
{
    $q = safe_r_sql("SELECT BxUpdated < DATE_SUB(NOW(), INTERVAL " . intval(BK_WH_REFRESH_HOURS) . " HOUR) AS old
        FROM BookingWaAthletes WHERE BxLicence = " . StrSafe_DB(bk_clean_licence($licence)), false, true);
    $r = $q ? safe_fetch($q) : null;
    return !$r || intval($r->old) === 1;
}

/** The rules of lib/wa-rules.json (none when the file cannot be read: nothing is placed). */
function bk_wh_rules()
{
    static $r = null;
    if ($r === null) {
        $j = json_decode((string) @file_get_contents(__DIR__ . '/wa-rules.json'), true);
        $r = is_array($j) ? $j : array();
    }
    return $r;
}

/** Face of a placed result for the success zone (assets/zone.js). */
function bk_wh_face(array $ffta)
{
    // Indoors a compound scores 10 only in the inner ring (bk_cs_face_kind, suffix 'co').
    if (($ffta['disc'] ?? '') === 'indoor') return ($ffta['bow'] ?? '') === 'CO' ? 'trico' : 'tri';
    return ($ffta['bow'] ?? '') === 'CO' ? 'wa5' : 'wa';
}

/**
 * Where a World Archery result goes: ['rule' => the rule, or null, 'why' => '' placed, or the
 * reason it is not: 'noscore', 'eleven' (scored with 11), 'excluded' (Vegas, online), 'norule'
 * (no verified rule for this discipline and category at this date), 'over' (more than the round's
 * maximum: an older or a double round), 'short' (fewer arrows than the round, or a score that a
 * shorter round could have made)].
 */
function bk_wh_place(array $res)
{
    if (intval($res['score'] ?? 0) <= 0) return array('rule' => null, 'why' => 'noscore');
    if (($res['gh'] ?? '') === '11' || isset($res['qspread']['11'])) return array('rule' => null, 'why' => 'eleven');
    $R = bk_wh_rules();
    $name = bk_other_norm($res['name'] ?? '');
    foreach ((array) ($R['exclude_names'] ?? array()) as $w) {
        $w = bk_other_norm($w);
        if ($w !== '' && preg_match('/\b' . preg_quote($w, '/') . '\b/', $name)) return array('rule' => null, 'why' => 'excluded');
    }
    // Arrows published that never score above 6: a field face, whatever the discipline says
    // (seen: World Games 2017, filed as outdoor archery).
    if (!empty($res['qspread']) && in_array(intval($res['disc'] ?? 0), array(1, 2), true)) {
        $top = 0;
        foreach (array_keys($res['qspread']) as $v) $top = max($top, bk_wh_arrow_value($v));
        if ($top <= 6) return array('rule' => null, 'why' => 'excluded');
    }
    $why = 'norule';
    foreach ((array) ($R['rules'] ?? array()) as $rule) {
        if (empty($rule['verified']) || intval($rule['disc'] ?? 0) !== intval($res['disc'] ?? 0)) continue;
        if (!in_array((string) $res['cat'], (array) ($rule['cats'] ?? array()), true)) continue;
        if (!empty($rule['from']) && $res['date'] < $rule['from']) continue;
        if (!empty($rule['to']) && $res['date'] > $rule['to']) continue;
        $max = intval($rule['max'] ?? 0);
        if ($max <= 0 || empty($rule['ffta'])) continue;
        // More than this round can score: a longer round may follow (1440 after 720, 48 targets after 24).
        if (intval($res['score']) > $max) { $why = 'over'; continue; }
        // Ends published on another number of distances: not this round (a double 720 is no 1440).
        if (!empty($rule['distances']) && !empty($res['ends']) && count((array) $res['ends']) !== intval($rule['distances'])) { $why = 'short'; continue; }
        // Ends published that do not add up to the score: World Archery's score is of another
        // round than its arrows (seen: World Games 2017, 347 for 72 arrows). Not placed.
        $sum = 0;
        foreach ((array) ($res['ends'] ?? array()) as $pts) $sum += array_sum($pts);
        if ($sum > 0 && intval($res['arrows'] ?? 0) === intval($rule['arrows'] ?? 0) && $sum !== intval($res['score'])) {
            return array('rule' => null, 'why' => 'short');
        }
        $arrows = intval($res['arrows'] ?? 0);
        $full = $arrows === intval($rule['arrows'] ?? 0) || intval($res['score']) * 2 > $max;
        if (!$full || $arrows > intval($rule['arrows'] ?? 0)) return array('rule' => null, 'why' => 'short');
        return array('rule' => $rule, 'why' => '');
    }
    return array('rule' => null, 'why' => $why);
}

/** Age class (U11…S3) of an archer born in $birthYear on $date, as the federation's set counts it; '' unknown. */
function bk_wh_age($date, $birthYear)
{
    if ($birthYear < 1900) return '';
    $season = bk_stats_season($date);
    $a = $season - $birthYear;
    if ($a <= 0) return '';
    return $a <= 10 ? 'U11' : ($a <= 12 ? 'U13' : ($a <= 14 ? 'U15' : ($a <= 17 ? 'U18' : ($a <= 20 ? 'U21' : ($a <= 39 ? 'S1' : ($a <= 59 ? 'S2' : 'S3'))))));
}

/**
 * Every World Archery result of a licence with its placement: list of ['res' => kept result,
 * 'why' => bk_wh_place() reason, 'round' => a round of lib/stats.php when placed].
 */
function bk_wh_results($licence)
{
    static $cache = array();
    if (isset($cache[$licence])) return $cache[$licence];
    $link = bk_wh_link_get($licence);
    if (!$link) return $cache[$licence] = array();
    $birth = bk_pal_birth_year($licence);
    $out = array();
    foreach ($link['results'] as $res) {
        $p = bk_wh_place($res);
        $round = null;
        if ($p['rule']) {
            $f = $p['rule']['ffta'];
            $sex = mb_substr((string) $res['cat'], -1) === 'W' ? 'F' : 'M';
            $age = bk_wh_age($res['date'], $birth);
            $arrows = intval($p['rule']['arrows']);
            $dist = intval($f['dist']);
            $ends = intval(ceil($arrows / ($f['disc'] === 'indoor' ? 3 : 6)));
            // A face that is a diameter (cm), or a key with its own label (field: 24 or 48 targets).
            $faceKey = (string) $f['face'];
            $face = ctype_digit($faceKey) ? intval($faceKey) : 0;
            $faceLabel = $face > 0 ? $face . ' cm' : bk_t((string) ($f['label'] ?? $faceKey));
            // Metres walked: one distance for a 720 or an indoor round; none known for a 1440 or a course.
            $walk = in_array($f['disc'], array('outdoor_int', 'indoor'), true) ? $ends * 2 * $dist : 0;
            $round = array(
                'tour' => 'wa' . intval($res['comp']), 'enid' => 0, 'code' => 'WA' . intval($res['comp']), 'name' => (string) $res['name'],
                'where' => (string) $res['place'], 'date' => (string) $res['date'], 'dateTo' => (string) ($res['dateTo'] ?: $res['date']),
                'disc' => (string) $f['disc'], 'bow' => (string) $f['bow'], 'bowName' => bk_t('WhBow' . $f['bow']),
                'cls' => $age !== '' ? $age . ($sex === 'F' ? 'F' : 'H') : '', 'clsName' => (string) $res['cat'],
                'age' => $age, 'sex' => $sex, 'dist' => $dist, 'distText' => $dist . 'm',
                'faceW' => $face, 'faceKey' => $faceKey, 'faceLabel' => $faceLabel, 'trispot' => $f['disc'] === 'indoor',
                'combo' => $f['disc'] . '|' . $f['bow'] . '|' . $dist . '|' . $faceKey,
                'score' => intval($res['score']), 'max' => intval($p['rule']['max']), 'best1' => 0, 'complete' => true,
                'rank' => intval($res['qrank']), 'arrows' => $arrows, 'walk' => $walk, 'honours' => null,
                // The federation accepts World Archery competitions for its distinctions, where the
                // distance and face are those of its round (ffta_badge of the rule).
                'src' => 'wa', 'conf' => 'exact', 'official' => true, 'badge' => !empty($p['rule']['ffta_badge']),
                'wa' => bk_wh_figures($res, $f),
            );
        }
        $out[] = array('res' => $res, 'why' => $p['why'], 'round' => $round);
    }
    return $cache[$licence] = $out;
}

/** What a shoot keeps of a World Archery result for its ends and success zones (lib/endstats.php). */
function bk_wh_figures(array $res, array $ffta)
{
    return array('comp' => intval($res['comp']), 'cat' => (string) $res['cat'], 'ends' => (array) ($res['ends'] ?? array()),
                 'qspread' => (array) ($res['qspread'] ?? array()), 'dspread' => (array) ($res['dspread'] ?? array()),
                 'face' => bk_wh_face($ffta), 'finalRank' => intval($res['rank'] ?? 0),
                 'won' => intval($res['won'] ?? 0), 'lost' => intval($res['lost'] ?? 0));
}

/**
 * The same shoot already known? A result of World Archery and a round of this server or of the
 * federation record are one shoot when they have the same score and the round's day falls within
 * the World Archery competition (a day of margin for time zones), in the same discipline.
 */
function bk_wh_same(array $round, array $res)
{
    // 'total': the rounds of one entry counted apart (bk_stats_groups), one result over there.
    if (!in_array(intval($res['score']), array(intval($round['score']), intval($round['total'] ?? -1)), true)) return false;
    $disc = array(1 => array('outdoor_int', 'outdoor_nat', 'other'), 2 => array('indoor', 'other'), 3 => array('field', 'other'), 4 => array('3d', 'other'));
    if (isset($disc[intval($res['disc'])]) && !in_array($round['disc'] ?? '', $disc[intval($res['disc'])], true)) return false;
    $from = date('Y-m-d', strtotime($res['date'] . ' -1 day'));
    $to = date('Y-m-d', strtotime(($res['dateTo'] ?: $res['date']) . ' +1 day'));
    return $round['date'] >= $from && $round['date'] <= $to;
}

/**
 * Merge the placed World Archery results into the rounds of the statistics ($rounds: this server's
 * and the federation's, lib/stats.php). A shoot of this server stays as it is (its arrows are
 * here). A federation round of the same shoot keeps its place and its distinction rights and
 * receives the World Archery arrows ('wa', 'waComp'). Any other placed result is added.
 * Returns [rounds, [comp|cat => 'local' | 'pal' | 'dup' | 'added']].
 */
function bk_wh_merge(array $rounds, $licence)
{
    $fate = array();
    foreach (bk_wh_results($licence) as $x) {
        $res = $x['res'];
        $k = intval($res['comp']) . '|' . $res['cat'];
        $done = false;
        foreach ($rounds as $i => $r) {
            if (!bk_wh_same($r, $res)) continue;
            if (($r['src'] ?? '') === 'pal' && empty($r['wa'])) {
                $ffta = $x['round'] ? array('disc' => $x['round']['disc'], 'bow' => $x['round']['bow']) : array('disc' => $r['disc'], 'bow' => $r['bow']);
                $rounds[$i]['wa'] = bk_wh_figures($res, $ffta);
                $fate[$k] = 'pal';
            } else {
                // A World Archery result already added: two events ranked on the same round (a
                // championship and its quota tournament).
                $src = $r['src'] ?? '';
                $fate[$k] = $src === 'pal' ? 'pal' : ($src === 'wa' ? 'dup' : 'local');
            }
            $done = true;
            break;
        }
        if ($done || !$x['round']) continue;
        $rounds[] = $x['round'];
        $fate[$k] = 'added';
    }
    return array($rounds, $fate);
}

/**
 * Face of any World Archery result for the success zone, placed or not: from its discipline and
 * category (indoor triple spot, field face, a 3D animal, compound outdoor on the reduced face).
 */
function bk_wh_face_of(array $res)
{
    $disc = intval($res['disc'] ?? 0);
    // bytes: a World Archery category code is ASCII
    $co = strtoupper(substr((string) ($res['cat'] ?? ''), 0, 1)) === 'C';
    if ($disc === 2) return $co ? 'trico' : 'tri';
    if ($disc === 3) return 'field';
    if ($disc === 4) return '3d';
    return $co ? 'wa5' : 'wa';
}

/**
 * Figures of World Archery arrows as lib/compstats.php gives them for a shoot of this server:
 * ['ends' => [distance => [points]], 'avg', 'arrows', 'spread', 'count'], from the ends and the
 * counts by printed value. Null when there is no arrow.
 */
function bk_wh_cs_figures(array $ends, array $counts)
{
    require_once __DIR__ . '/compstats.php';
    $total = array_sum($counts);
    if ($total <= 0 && !$ends) return null;
    $pts = 0;
    foreach ($counts as $v => $n) $pts += bk_wh_arrow_value($v) * $n;
    return array('ends' => $ends, 'avg' => $total ? round($pts / $total, 3) : null, 'arrows' => $total,
                 'spread' => bk_cs_spread_from_counts($counts), 'count' => 1);
}

/** One World Archery result of the athlete linked to a licence (competition id + category), or null. */
function bk_wh_result($licence, $comp, $cat)
{
    $link = bk_wh_link_get($licence);
    if (!$link) return null;
    foreach ($link['results'] as $r) if (intval($r['comp']) === intval($comp) && (string) $r['cat'] === (string) $cat) return $r;
    return null;
}

/** Has a World Archery result arrows to show (statistics page of the competition)? */
function bk_wh_has_arrows(array $res)
{
    return !empty($res['ends']) || !empty($res['qspread']) || !empty($res['dspread']);
}

/** Address of the statistics page of a World Archery result (public/stats-comp.php). */
function bk_wh_stats_url($comp, $cat)
{
    return bk_public_url('stats-comp.php?wa=' . intval($comp) . '&c=' . rawurlencode((string) $cat));
}
