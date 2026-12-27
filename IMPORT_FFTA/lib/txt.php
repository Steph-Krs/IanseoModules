<?php
/**
 * Reader of the FFTA results file (TXT), whichever software wrote it.
 *
 * Header lines (VERSION, RARBITRES, ARBITRES, ENTRAINEURS), then one line of 51 to 54 columns per
 * archer, separated by tabs. The last columns may carry the answer of the federation's server.
 */

/**
 * @param string $raw Content of the file.
 * @param string $name Its name, which holds the organiser's number.
 * @return array A competition (lib/model.php), or ['error' => language key, 'a' => value].
 */
function ifa_txt_parse($raw, $name) {
    $lines = preg_split('/\r\n|\n|\r/', ifa_utf8($raw));
    $c = ['disc' => '', 'para' => false, 'level' => '', 'date' => '', 'to' => '', 'venue' => '', 'name' => '', 'organiser' => '', 'soft' => '',
        'rows' => [], 'chief' => [], 'judges' => [], 'flags' => false, 'notes' => []];
    $letters = $unknown = $dates = $venues = $seen = [];
    $teams = $untimed = 0;
    $noSession = false;
    foreach ($lines as $at => $line) {
        $f = array_map('trim', explode("\t", $line));
        if (preg_match('/^VERSION/', $f[0])) {
            $v = preg_replace('/\s+/', ' ', $f[1] ?? '');
            $c['soft'] = preg_match('/^[0-9.]+$/', $v) ? "Result'Arc $v" : ($v !== '' ? 'ianseo ' . $v : '');
            continue;
        }
        if ($f[0] === 'RARBITRES' || $f[0] === 'ARBITRES') {
            $k = $f[0] === 'ARBITRES' ? 'judges' : 'chief';
            foreach (array_slice($f, 1) as $l) if (preg_match('/^\d{6,7}[A-Z]$/i', $l)) $c[$k][] = mb_strtoupper($l);
            continue;
        }
        if (count($f) < 40 || !preg_match('/^[A-Z0-9]$/', $f[0]) || !preg_match('/^[A-Z]?$/', $f[1])) continue;
        $f += array_fill(0, 54, '');
        if ($f[2] === 'E') {
            $teams++;
            continue;
        }
        if (!preg_match('~^(\d\d)/(\d\d)/(\d{4})$~', $f[19], $m) || !checkdate(intval($m[2]), intval($m[1]), intval($m[3]))) {
            $untimed++;
            continue;
        }
        $letters[$f[0]] = ($letters[$f[0]] ?? 0) + 1;
        $dates["$m[3]-$m[2]-$m[1]"] = ($dates["$m[3]-$m[2]-$m[1]"] ?? 0) + 1;
        if ($f[20] !== '') $venues[$f[20]] = ($venues[$f[20]] ?? 0) + 1;
        if ($c['level'] === '') $c['level'] = $f[1];

        $r = ifa_row();
        $r['lic'] = preg_replace('/[^0-9A-Z]/', '', mb_strtoupper($f[3]));
        $r['last'] = $f[4];
        $r['first'] = $f[5];
        $cls = ifa_txt_class($f[7] !== '' ? $f[7] : $f[6]);
        // The former para class SUP has its number in the bow column: SUP1, SUP2.
        if ($f[7] === 'SUP' && preg_match('/^SUP([12])/', $f[9], $m)) $cls = 'SU' . $m[1];
        $age = ifa_txt_class($f[6]);
        if ($cls === null) {
            $unknown[$f[7]] = $f[7];
            continue;
        }
        $r['cls'] = $cls;
        $r['age'] = in_array($age, IFA_AGES, true) ? $age : (in_array($cls, IFA_AGES, true) ? $cls : 'S1');
        $r['sex'] = $f[8] === 'F' ? 'F' : 'H';
        // The core writes the W1 and visually impaired archers as 1F, 1H, 2F, 2H.
        $r['bow'] = preg_match('/^[A-Z]{2}$/', $f[9]) ? $f[9] : '';
        $r['club'] = $f[11];
        $r['clubcode'] = ifa_club_code($f[12]);
        if ($f[0] === 'B') {
            // Beursault: hits and points in one number, 38115 for 38 hits and 115 points. Below 10
            // hits some files pad the points on two digits: the two columns apart decide.
            $r['score'] = ifa_int($f[13]) % 1000;
            $r['honours'] = intdiv(ifa_int($f[13]), 1000);
            if ($f[22] !== '' && $f[23] !== '' && preg_match('/^' . ifa_int($f[22]) . '0*' . ifa_int($f[23]) . '$/', $f[13])) {
                $r['score'] = ifa_int($f[23]);
                $r['honours'] = ifa_int($f[22]);
            }
            $r['golds'] = ifa_int($f[16]);
            $r['xnines'] = ifa_int($f[15]);
            $r['d'][0] = ifa_int($f[23]) ?: $r['score'];
        } else {
            $r['score'] = ifa_int($f[13]);
            $r['golds'] = ifa_int($f[15]);
            $r['xnines'] = ifa_int($f[16]);
            for ($i = 0; $i < 4; $i++) $r['d'][$i] = ifa_int($f[22 + $i]);
        }
        $r['dist'] = ifa_int($f[17]);
        $r['face'] = ifa_int($f[18]);
        $r['rank'] = ifa_int($f[21]);
        for ($i = 0; $i < 7; $i++) {
            if ($f[26 + 3 * $i] === '' && $f[28 + 3 * $i] === '') continue;
            $r['duels'][$i] = ['s' => ifa_int($f[26 + 3 * $i]), 't' => $f[27 + 3 * $i], 'o' => ifa_int($f[28 + 3 * $i]) === 0 && preg_match('/^0*$/', $f[28 + 3 * $i]) ? '' : mb_strtoupper($f[28 + 3 * $i])];
        }
        $r['final'] = ifa_int($f[47]) >= IFA_OUT ? 0 : ifa_int($f[47]);
        $r['shot'] = max(1, ifa_int($f[50]));
        $r['session'] = ifa_int($f[51]);
        if ($r['session'] < 1 || $r['session'] > 99) {
            $noSession = true;
            $r['session'] = 0;
        }
        // The same line twice: one and the same archer, kept once.
        $same = md5($line);
        if (isset($seen['#' . $same])) continue;
        $seen['#' . $same] = 1;
        if (($bad = ifa_row_bad($r)) !== '') return ['error' => 'ErrValue', 'a' => ['n' => $at + 1, 'v' => $bad]];
        if (count($c['rows']) >= IFA_MAX_ROWS) return ['error' => 'TooBig'];
        $c['rows'][] = $r;
    }
    if ($unknown) return ['error' => 'ErrClass', 'a' => implode(', ', array_filter($unknown, 'strlen')) ?: '?'];
    if (!$letters) return ['error' => $teams ? 'ErrTeams' : 'ErrNotFfta'];
    foreach (array_keys($letters) as $l) {
        $l = (string)$l;
        if ($l === 'N') return ['error' => 'ErrNature'];
        if (!isset(IFA_DISCIPLINES[$l])) return ['error' => 'ErrDiscipline', 'a' => $l];
        if ($c['disc'] !== '' && $c['disc'] !== IFA_DISCIPLINES[$l][0]) return ['error' => 'ErrMixed'];
        $c['disc'] = IFA_DISCIPLINES[$l][0];
        $c['para'] = $c['para'] || IFA_DISCIPLINES[$l][1];
    }
    if (!$c['rows']) return ['error' => 'ErrEmpty'];
    arsort($dates);
    arsort($venues);
    $c['date'] = (string)array_key_first($dates);
    $c['to'] = $c['date'];
    $c['venue'] = (string)(array_key_first($venues) ?? '');
    if (preg_match('/^A[A-Z0-9](\d{3}[\dAB]\d{3})(?!\d)/i', basename($name), $m)) $c['organiser'] = $m[1] === '0000000' ? '' : mb_strtoupper($m[1]);
    if ($teams) $c['notes']['NoteTeams'] = $teams;
    if ($noSession) ifa_txt_sessions($c['rows']);
    if ($noSession && max(array_column($c['rows'], 'session')) > 1) $c['notes']['NoteSessions'] = 1;

    // The para classes tell a para archer, whatever the letter of the file.
    $ties = [];
    foreach ($c['rows'] as $r) {
        if (isset(IFA_PARA[$r['cls']])) $c['para'] = true;
        foreach ($r['duels'] as $d) if ($d['t'] !== '') $ties[$d['t']] = 1;
    }
    $c['flags'] = $ties && !array_diff(array_map('strval', array_keys($ties)), ['0', '1']);
    ifa_mark_out($c['rows']);
    return $c;
}

/**
 * Shooting class of the file, in today's codes.
 *
 * @param string $s
 * @return string|null null when unknown: the file is not a results file of the federation.
 */
function ifa_txt_class($s) {
    $s = strtoupper($s); // bytes: ASCII code
    if (isset(IFA_OLD_AGES[$s])) return IFA_OLD_AGES[$s];
    if (in_array($s, IFA_AGES, true) || isset(IFA_PARA[$s])) return $s;
    // Discovery and beginners, in every form met: not in the federation's rankings.
    return in_array($s, ['D', 'DEC', 'DB', 'F1', 'F2'], true) ? 'D' : null;
}

/**
 * Sessions of a file written with 51 columns, which has none: each shot of an archer is in another
 * one, in the order of the shot numbers.
 *
 * @param array $rows
 */
function ifa_txt_sessions(&$rows) {
    $of = [];
    foreach ($rows as $x => $r) $of[$r['lic'] . (ifa_foreign($r['lic']) ? '|' . $r['last'] . '|' . $r['first'] : '')][] = $x;
    foreach ($of as $list) {
        usort($list, function ($a, $b) use ($rows) {
            return $rows[$a]['shot'] - $rows[$b]['shot'] ?: $rows[$a]['rank'] - $rows[$b]['rank'] ?: $a - $b;
        });
        foreach ($list as $n => $x) $rows[$x]['session'] = $n + 1;
    }
}
