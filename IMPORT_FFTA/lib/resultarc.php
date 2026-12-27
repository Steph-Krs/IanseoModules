<?php
/**
 * Reader of a Result'Arc backup (ZIP).
 *
 * The backup holds one HFSQL file (WinDev) per table: RESULTARC/<n>/Engagement.fic and so on. The
 * records are read directly: fixed size, status byte (0x10 active, 0x80 deleted), counter on 2
 * bytes, date on 4, 0x00, mask of the empty fields, then the fields in little-endian order.
 *
 * The layout below was read in backups of version 10.03. Each file carries an identifier of its
 * layout: another version, with another layout, is refused instead of being misread.
 *
 * Every offset and length in this file is a number of bytes: the content is binary.
 */

/** Identifier of the database, common to every file of a backup. */
const IFA_RA_BASE = 'E9740388860A404DADD8A0174DE25394';

/** File => [identifier of its layout, size of a record, size of the mask]. */
const IFA_RA_FILES = [
    'competition' => ['DE99A9F21CD74E289453214F4238B772', 228, 3],
    'engagement' => ['FFF8F7F351AA4ED2AE925415BB7581F1', 209, 3],
    'cibles' => ['0E946FE18DF14E4BA6E7F74915189800', 42, 2],
    'resultat' => ['82B255745BFE4B7892DD43850CB131DC', 112, 4],
    'categorie_classement' => ['05DC95AAA79046FD8F9F77407B4DF0A2', 238, 2],
    'arbitre_competition' => ['2457AF622EEE4974A617F31322B49ADB', 77, 1],
];

const IFA_RA_DISCIPLINES = [3 => 'S', 15 => 'I', 14 => 'T', 16 => 'H', 8 => 'C', 6 => '3', 9 => 'B', 7 => 'N', 10 => 'J', 12 => 'P', 13 => 'L'];

const IFA_RA_BOWS = [1 => 'CL', 2 => 'CO', 3 => 'AD', 4 => 'AC', 5 => 'BB', 6 => 'TL'];

/** Category of Result'Arc => class of the TXT, when the code of the category does not tell. */
const IFA_RA_CLASSES = [0 => 'D', 18 => 'D', 1 => 'U11', 8 => 'U11', 2 => 'U13', 20 => 'U13', 3 => 'U15', 21 => 'U15', 4 => 'U18', 19 => 'U18',
    5 => 'U21', 11 => 'S1', 14 => 'S1', 12 => 'S2', 15 => 'S2', 13 => 'S3', 16 => 'S3', 50 => 'W1', 73 => 'W1', 51 => 'OP', 72 => 'OP', 53 => 'FED',
    71 => 'FED', 54 => 'CHA', 55 => 'CRI', 57 => 'HV1', 58 => 'HV2', 60 => 'HVL', 61 => 'SU1', 65 => 'SU2'];

/** Round of cibles.phase => match column of the TXT. */
const IFA_RA_PHASES = [2 => 0, 3 => 1, 4 => 2, 5 => 3, 6 => 4, 7 => 5, 8 => 6];

/**
 * Records of a file of the backup.
 *
 * Read from the end: the header has a variable size, the records are packed at the end of the file.
 *
 * @param string $b Content of the file.
 * @param string $table Key of IFA_RA_FILES.
 * @return array|null Fields of each record, mask removed. null when the layout is not the known one.
 */
function ifa_ra_records($b, $table) {
    list($id, $size, $mask) = IFA_RA_FILES[$table];
    if (strtoupper(substr($b, 0x14, 32)) !== IFA_RA_BASE || strtoupper(substr($b, 0x35, 32)) !== $id) return null; // bytes
    $out = [];
    for ($p = strlen($b) - $size; $p > 0x57; $p -= $size) { // bytes
        $t = unpack('V', $b, $p + 3)[1];
        if ($b[$p + 7] !== "\0" || $t < 978307200 || $t > 2000000000) break;
        if ($b[$p] === "\x10") $out[] = substr($b, $p + 8 + $mask, $size - 8 - $mask); // bytes
        elseif ($b[$p] !== "\x80") return null;
    }
    return array_reverse($out);
}

/** Text of a record: fixed length, ended by a zero byte. */
function ifa_ra_str($r, $at, $len) {
    $s = substr($r, $at, $len); // bytes
    $end = strpos($s, "\0");
    if ($end !== false) $s = substr($s, 0, $end); // bytes
    return trim(ifa_clean(mb_convert_encoding($s, 'UTF-8', 'Windows-1252')));
}

/** Number of a record, on 4 bytes. */
function ifa_ra_u32($r, $at) {
    return unpack('V', $r, $at)[1];
}

/** Number of a record, on 2 bytes. */
function ifa_ra_u16($r, $at) {
    return unpack('v', $r, $at)[1];
}

/**
 * Competitions of a backup, without the names of the archers: Result'Arc does not store them.
 *
 * @param string $zip Content of the archive.
 * @return array [competitions] (lib/model.php), or ['error' => language key, 'a' => value]
 */
function ifa_ra_parse($zip) {
    $list = ifa_zip_list($zip);
    if ($list === null) return ['error' => 'ErrZip'];
    $dirs = [];
    foreach ($list as $name => $e) {
        if (preg_match('~^(.*/)?([a-z_]+)\.fic$~', $name, $m) && isset(IFA_RA_FILES[$m[2]])) $dirs[$m[1]][$m[2]] = $e;
    }
    $out = [];
    foreach ($dirs as $files) {
        if (!isset($files['competition'])) continue;
        $t = [];
        foreach (array_keys(IFA_RA_FILES) as $table) {
            if (!isset($files[$table])) return ['error' => 'ErrBackup'];
            if ($files[$table][2] > IFA_ZIP_MAX) return ['error' => 'TooBig'];
            $raw = ifa_zip_get($zip, $files[$table]);
            if ($raw === null) return ['error' => 'ErrZip'];
            $t[$table] = ifa_ra_records($raw, $table);
            if ($t[$table] === null) return ['error' => 'ErrBackupVersion'];
        }
        foreach ($t['competition'] as $r) {
            $c = ifa_ra_competition($r, $t);
            if (isset($c['error'])) return $c;
            if ($c['rows']) $out[] = $c;
        }
    }
    if (!$dirs) return ['error' => 'ErrNotBackup'];
    return $out ?: ['error' => 'ErrEmpty'];
}

/**
 * One competition of the backup.
 *
 * @param string $r Its record.
 * @param array $t Records of every table.
 * @return array
 */
function ifa_ra_competition($r, $t) {
    $letter = IFA_RA_DISCIPLINES[ifa_ra_u32($r, 0)] ?? '?';
    if ($letter === 'N') return ['error' => 'ErrNature'];
    if (!isset(IFA_DISCIPLINES[$letter])) return ['error' => 'ErrDiscipline', 'a' => $letter];
    $id = ifa_ra_u32($r, 4);
    $date = [];
    foreach ([59, 68] as $at) $date[] = preg_match('/^(\d{4})(\d\d)(\d\d)$/', ifa_ra_str($r, $at, 8), $m) ? "$m[1]-$m[2]-$m[3]" : '';
    if ($date[0] === '') return ['error' => 'ErrBackupVersion'];
    $c = ['disc' => IFA_DISCIPLINES[$letter][0], 'para' => IFA_DISCIPLINES[$letter][1], 'level' => '', 'date' => $date[0], 'to' => max($date), 'venue' => ifa_ra_str($r, 8, 50),
        'name' => ifa_ra_str($r, 95, 50), 'organiser' => ifa_club_code(ifa_ra_str($r, 150, 7)), 'soft' => "Result'Arc", 'rows' => [], 'chief' => [], 'judges' => [],
        'flags' => true, 'notes' => []];

    foreach ($t['arbitre_competition'] as $a) {
        $lic = strtoupper(ifa_ra_str($a, 4, 50)); // bytes: ASCII code
        // Role 2 is a judge; the others (coach, organiser) are not written in the TXT as judges either.
        if (ifa_ra_u32($a, 56) !== 2 || !preg_match('/^\d{6,7}[A-Z]$/', $lic)) continue;
        $c[ord($a[55]) ? 'chief' : 'judges'][] = $lic;
    }

    $cats = [];
    foreach ($t['categorie_classement'] as $k) {
        $code = ifa_ra_str($k, 14, 20);
        $cls = preg_match('/^(U\d\d|S[123])[HFM]/', $code, $m) ? $m[1] : (IFA_RA_CLASSES[ifa_ra_u32($k, 8)] ?? null);
        $cats[ifa_ra_u32($k, 0)] = [$cls, $k[12], $code];
    }
    $rows = $where = [];
    foreach ($t['engagement'] as $e) {
        if (ifa_ra_u32($e, 4) !== $id) continue;
        $cat = $cats[ifa_ra_u32($e, 82)] ?? [null, '', '?'];
        if ($cat[0] === null) return ['error' => 'ErrClass', 'a' => $cat[2]];
        $o = ifa_row();
        $o['lic'] = strtoupper(ifa_ra_str($e, 8, 50)); // bytes: ASCII code
        $o['cls'] = $cat[0];
        $o['age'] = in_array($cat[0], IFA_AGES, true) ? $cat[0] : '';
        $o['sex'] = $cat[1] === 'F' ? 'F' : ($cat[1] === 'H' ? 'H' : '');
        $o['bow'] = in_array($cat[0], ['W1', 'HV1', 'HV2', 'SU1', 'SU2'], true) ? '' : (IFA_RA_BOWS[ifa_ra_u32($e, 59)] ?? 'CL');
        $o['session'] = max(1, ifa_ra_u32($e, 63));
        $o['shot'] = max(1, ifa_ra_u32($e, 73));
        $o['rank'] = ifa_ra_u32($e, 112);
        $o['final'] = ifa_ra_u32($e, 116);
        $o['dist'] = ifa_ra_u32($e, 120);
        $o['face'] = ifa_ra_u32($e, 124);
        $rows[ifa_ra_u32($e, 0)] = $o;
    }
    foreach ($t['cibles'] as $k) $where[ifa_ra_u32($k, 0)] = $k;
    $shot = $duels = [];
    foreach ($t['resultat'] as $s) {
        $k = $where[ifa_ra_u32($s, 4)] ?? null;
        $e = $k === null ? 0 : ifa_ra_u32($k, 8);
        if (!isset($rows[$e])) continue;
        $phase = ifa_ra_u32($k, 12);
        if ($phase === 1) {
            $o = &$rows[$e];
            $o['score'] = ifa_ra_u32($s, 8);
            $o['golds'] = ifa_ra_u32($s, 12);
            $o['xnines'] = ifa_ra_u32($s, 16);
            $o['d'] = [ifa_ra_u16($s, 36), ifa_ra_u16($s, 38), 0, 0];
            if (array_sum($o['d']) > $o['score']) $o['d'] = [0, 0, 0, 0];
            if (preg_match('/^(\d\d)([A-Z])/', substr($k, 16, 3), $m)) list(, $o['target'], $o['letter']) = [0, intval($m[1]), $m[2]]; // bytes
            unset($o);
            $shot[$e] = true;
        } elseif (isset(IFA_RA_PHASES[$phase])) {
            $i = IFA_RA_PHASES[$phase];
            $rows[$e]['duels'][$i] = ['s' => ifa_ra_u32($s, 8), 't' => ord($k[22]) ? '1' : '0', 'o' => ''];
            $duels[$i . '|' . ifa_ra_u32($k, 27)][] = $e;
        }
    }
    // Same round, same match number: the two opponents. Several categories may reuse a number.
    foreach ($duels as $k => $list) {
        $i = intval($k);
        foreach (ifa_ra_pairs($list, $rows, $i) as $p) {
            $rows[$p[0]]['duels'][$i]['with'] = $p[1];
            $rows[$p[1]]['duels'][$i]['with'] = $p[0];
        }
    }
    $keys = array_flip(array_keys(array_intersect_key($rows, $shot)));
    foreach (array_intersect_key($rows, $shot) as $o) {
        foreach ($o['duels'] as $i => $d) {
            // Index of the opponent in the list: a number, unlike the licence of the TXT.
            if (isset($d['with'], $keys[$d['with']])) $o['duels'][$i]['with'] = $keys[$d['with']];
            else unset($o['duels'][$i]['with']);
        }
        // Numbers out of reach: the fields are not where this version puts them.
        if (ifa_row_bad($o) !== '') return ['error' => 'ErrBackupVersion'];
        if (count($c['rows']) >= IFA_MAX_ROWS) return ['error' => 'TooBig'];
        $c['rows'][] = $o;
    }
    ifa_mark_out($c['rows']);
    return $c;
}

/**
 * Opponents among the archers who share a round and a match number.
 *
 * @param array $list Keys of $rows.
 * @param array $rows
 * @param int $i Round.
 * @return array Pairs of keys; an archer who cannot be paired for sure is left out.
 */
function ifa_ra_pairs($list, $rows, $i) {
    if (count($list) === 2) {
        list($a, $b) = $list;
        return $rows[$a]['duels'][$i]['t'] !== $rows[$b]['duels'][$i]['t'] ? [[$a, $b]] : [];
    }
    $by = $out = [];
    foreach ($list as $e) $by[$rows[$e]['cls'] . $rows[$e]['sex'] . $rows[$e]['bow']][] = $e;
    if (count($by) === 1) return [];
    foreach ($by as $sub) if (count($sub) === 2) $out = array_merge($out, ifa_ra_pairs($sub, $rows, $i));
    return $out;
}
