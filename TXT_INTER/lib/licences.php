<?php
/**
 * FFTA licences: loading the federation's file into ianseo's own licence table
 * (LookUpEntries, as the core's "Lookup tables" page does), and finding which
 * licence each World Archery athlete holds.
 */

/**
 * State of the licence file in ianseo.
 *
 * @return array ['n' => licences, 'date' => last loading, '' when unknown]
 */
function txi_licence_state() {
    $n = safe_fetch(safe_r_sql("SELECT COUNT(*) AS N FROM LookUpEntries WHERE LueIocCode = 'FRA'"));
    $d = safe_fetch(safe_r_sql("SELECT LupLastUpdate FROM LookUpPaths WHERE LupIocCode = 'FRA'"));
    $date = $d && $d->LupLastUpdate && strpos((string)$d->LupLastUpdate, '0000') !== 0 ? (string)$d->LupLastUpdate : '';
    return ['n' => intval($n->N), 'date' => $date];
}

/**
 * Load the federation's licence file (parametres_ianseo.ffta: compressed JSON).
 * The current table is replaced only once the whole file has been read.
 *
 * @param string $file
 * @return array ['n' => licences loaded] or ['error' => language key].
 */
function txi_licence_import($file) {
    @ini_set('memory_limit', '1024M');
    @set_time_limit(300);
    $raw = (string)@file_get_contents($file);
    $plain = @gzuncompress($raw);
    $list = json_decode($plain !== false ? $plain : $raw);
    unset($raw, $plain);
    if (!is_array($list) || !$list || empty($list[0]->Id) || !isset($list[0]->FamilyName, $list[0]->BirthDate)) return ['error' => 'LicBadFile'];

    $rows = [];
    foreach ($list as $r) {
        if (empty($r->Id)) continue;
        $dob = preg_match('/^\d{4}-\d\d-\d\d/', (string)($r->BirthDate ?? ''), $m) ? $m[0] : '0000-00-00';
        // The file may hold a licence twice: the last line wins, as in the table.
        $rows[mb_strtoupper((string)$r->Id)] = '(' . StrSafe_DB($r->Id) . ", 'FRA', " . StrSafe_DB($r->FamilyName) . ', ' . StrSafe_DB($r->GivenName) . ', '
            . (($r->Gender ?? '') === 'M' ? 0 : 1) . ', ' . (empty($r->Para) ? 0 : 1) . ', ' . StrSafe_DB($dob) . ', '
            . StrSafe_DB($r->CountryCode ?? '') . ', ' . StrSafe_DB($r->CountryName ?? '') . ', ' . StrSafe_DB($r->ShortCountryName ?? '') . ', '
            . intval($r->NameOrder ?? 0) . ', ' . intval($r->Status ?? 0) . ', 1)';
    }
    $n = count($rows);
    safe_w_BeginTransaction();
    safe_w_sql("DELETE FROM LookUpEntries WHERE LueIocCode = 'FRA'");
    foreach (array_chunk($rows, 500) as $chunk) {
        safe_w_sql("REPLACE INTO LookUpEntries (LueCode, LueIocCode, LueFamilyName, LueName, LueSex, LueClassified, LueCtrlCode,
            LueCountry, LueCoDescr, LueCoShort, LueNameOrder, LueStatus, LueDefault) VALUES " . implode(', ', $chunk));
    }
    safe_w_sql("UPDATE LookUpPaths SET LupLastUpdate = " . StrSafe_DB(date('Y-m-d H:i:s')) . " WHERE LupIocCode = 'FRA'");
    safe_w_Commit();
    return ['n' => $n];
}

/**
 * A name reduced to capital letters and single spaces: accents, hyphens and
 * apostrophes are not written the same way on both sides.
 *
 * @param string $s
 * @return string
 */
function txi_fold($s) {
    // Named entities carry the base letter first: &eacute; &oelig; &ccedil;
    $s = htmlentities((string)$s, ENT_NOQUOTES | ENT_HTML5 | ENT_SUBSTITUTE, 'UTF-8');
    $s = preg_replace('/&([A-Za-z]{1,2})(?:acute|breve|caron|cedil|circ|dot|grave|lig|macr|ogon|ring|slash|strok|tilde|uml);/', '$1', $s);
    $s = preg_replace('/&[^;\s]+;/', ' ', $s);
    return trim(preg_replace('/[^A-Z]+/', ' ', mb_strtoupper($s)));
}

/**
 * Licences already chosen or recognised.
 *
 * @param int[] $ids World Archery identifiers.
 * @return array identifier => licence, '' for an athlete to leave out.
 */
function txi_links($ids) {
    $ids = array_filter(array_map('intval', $ids));
    if (!$ids) return [];
    $out = [];
    $rs = safe_r_sql("SELECT LkWaId, LkLicence FROM TxtInterLinks WHERE LkWaId IN (" . implode(',', $ids) . ")");
    while ($r = safe_fetch($rs)) $out[intval($r->LkWaId)] = (string)$r->LkLicence;
    return $out;
}

/**
 * Athletes needing no search: left out, or holding a known licence still in the file.
 *
 * @param int[] $ids World Archery identifiers.
 * @return array identifier => licence line, null for an athlete left out.
 */
function txi_settled($ids) {
    $links = txi_links($ids);
    $rows = txi_licence_rows(array_filter(array_values($links)));
    $out = [];
    foreach ($links as $wa => $lic) if ($lic === '' || isset($rows[$lic])) $out[$wa] = $rows[$lic] ?? null;
    return $out;
}

/**
 * Was this athlete left out of the files by the user?
 *
 * @param array $settled See txi_settled().
 * @param int $wa World Archery identifier.
 * @return bool
 */
function txi_left_out($settled, $wa) {
    return array_key_exists($wa, $settled) && $settled[$wa] === null;
}

/**
 * What differs between World Archery and a licence. Accents, capitals, hyphens
 * and spaces are only two ways of writing the same name.
 *
 * @param array $a 'family', 'given' of the athlete.
 * @param string $dob Of the athlete, '' when unknown.
 * @param int $sex Of the athlete, -1 when unknown.
 * @param array $r Licence line.
 * @return array Of 'family', 'given', 'dob', 'sex' => true
 */
function txi_diff($a, $dob, $sex, $r) {
    $out = [];
    foreach (['family', 'given'] as $k) {
        if (str_replace(' ', '', txi_fold($a[$k])) !== str_replace(' ', '', txi_fold($r[$k]))) $out[$k] = true;
    }
    if ($dob !== '' && $dob !== $r['dob']) $out['dob'] = true;
    if ($sex >= 0 && $sex !== $r['sex']) $out['sex'] = true;
    return $out;
}

/**
 * Remember licences.
 *
 * @param array $links identifier => licence, '' to leave the athlete out.
 * @param bool $manual Chosen by the user rather than recognised.
 */
function txi_links_save($links, $manual) {
    $rows = [];
    foreach ($links as $wa => $lic) $rows[] = '(' . intval($wa) . ', ' . StrSafe_DB($lic) . ', ' . ($manual ? 1 : 0) . ', NOW())';
    foreach (array_chunk($rows, 200) as $chunk) {
        safe_w_sql("REPLACE INTO TxtInterLinks (LkWaId, LkLicence, LkManual, LkUpdated) VALUES " . implode(', ', $chunk));
    }
}

/**
 * Lines of the licence file.
 *
 * @param string $where SQL condition.
 * @return array licence => ['licence', 'family', 'given', 'sex', 'dob', 'club', 'clubname', 'status']
 */
function txi_licence_query($where) {
    $out = [];
    $rs = safe_r_sql("SELECT LueCode, LueFamilyName, LueName, LueSex, LueCtrlCode, LueCountry, LueCoShort, LueCoDescr, LueStatus
        FROM LookUpEntries WHERE LueIocCode = 'FRA' AND ($where) ORDER BY LueDefault");
    while ($r = safe_fetch($rs)) {
        $out[mb_strtoupper((string)$r->LueCode)] = ['licence' => mb_strtoupper((string)$r->LueCode), 'family' => (string)$r->LueFamilyName, 'given' => (string)$r->LueName,
            'sex' => intval($r->LueSex), 'dob' => (string)$r->LueCtrlCode, 'club' => (string)$r->LueCountry,
            'clubname' => (string)$r->LueCoShort !== '' ? (string)$r->LueCoShort : (string)$r->LueCoDescr, 'status' => intval($r->LueStatus)];
    }
    return $out;
}

/**
 * Lines of the licence file, by licence.
 *
 * @param string[] $licences
 * @return array See txi_licence_query().
 */
function txi_licence_rows($licences) {
    if (!$licences) return [];
    return txi_licence_query('LueCode IN (' . implode(', ', array_map('StrSafe_DB', array_unique($licences))) . ')');
}

/**
 * Athletes bearing the name of a licence holder: a word of the family name in
 * common and the same beginning of the first name. Wide on purpose, the date of
 * birth decides next; it only spares a call for everybody else.
 *
 * @param array $archers 'wa', 'family', 'given'.
 * @return array identifier => true
 */
function txi_licensed_names($archers) {
    $words = $out = [];
    foreach ($archers as $a) {
        $given = mb_substr(txi_fold($a['given']), 0, 3);
        foreach (explode(' ', txi_fold($a['family'])) as $w) if (mb_strlen($w) > 1) $words[$w][$a['wa']] = $given;
    }
    if (!$words) return [];
    $rs = safe_r_sql("SELECT LueFamilyName, LueName FROM LookUpEntries WHERE LueIocCode = 'FRA'");
    while ($r = safe_fetch($rs)) {
        foreach (explode(' ', txi_fold($r->LueFamilyName)) as $w) {
            if (!isset($words[$w])) continue;
            $given = mb_substr(txi_fold($r->LueName), 0, 3);
            foreach ($words[$w] as $wa => $g) if ($g === $given) $out[$wa] = true;
        }
    }
    return $out;
}

/**
 * The licence of each athlete of a kept competition.
 *
 * Recognised without asking: a licence chosen or recognised before; the only
 * licence with the same date of birth and the same full name; failing that, the
 * only one with the same date of birth, the same sex and the same family name
 * (first name shortened, double name cut...). Everything else is proposed, never
 * decided: same date of birth and a close name, or same name with another date
 * of birth. An archer of another country is only ever proposed, with the
 * licences agreeing on name, sex and date of birth.
 *
 * @param array $d Kept competition.
 * @return array identifier => ['state' => 'known'|'new'|'ask'|'out', 'row' => licence line or null, 'proposals' => lines, 'lost' => licence no longer in the file]
 */
function txi_match($d) {
    $people = [];
    foreach ($d['archers'] as $a) $people[$a['wa']] = $a;
    $links = txi_links(array_keys($people));
    $settled = txi_settled(array_keys($people));
    $out = $dobs = $names = $open = [];
    foreach ($people as $wa => $a) {
        if (array_key_exists($wa, $settled)) {
            $out[$wa] = ['state' => $settled[$wa] ? 'known' : 'out', 'row' => $settled[$wa], 'proposals' => [], 'lost' => ''];
            continue;
        }
        $open[$wa] = $a;
        $dob = $d['bio'][$wa] ?? '';
        if ($dob !== '') $dobs[$dob] = StrSafe_DB($dob);
        $f = txi_fold($a['family']);
        if ($f !== '') $names[$f] = StrSafe_DB($f);
    }
    if (!$open) return $out;

    // One pass over the licences for everybody: hyphens and apostrophes as spaces, accents left to the collation.
    $where = [];
    if ($dobs) $where[] = 'LueCtrlCode IN (' . implode(', ', $dobs) . ')';
    if ($names) $where[] = "REPLACE(REPLACE(CONVERT(LueFamilyName USING utf8mb4), '-', ' '), '''', ' ') COLLATE utf8mb4_unicode_ci IN (" . implode(', ', $names) . ')';
    $byDob = $byName = [];
    foreach ($where ? txi_licence_query(implode(' OR ', $where)) : [] as $r) {
        $r['key'] = txi_fold($r['family']) . '|' . txi_fold($r['given']);
        $byDob[$r['dob']][] = $r;
        $byName[$r['key']][] = $r;
    }
    foreach ($open as $wa => $a) {
        $key = txi_fold($a['family']) . '|' . txi_fold($a['given']);
        $dob = $d['bio'][$wa] ?? '';
        $same = array_values(array_filter($byName[$key] ?? [], function ($r) use ($dob) { return $dob !== '' && $r['dob'] === $dob; }));
        $sex = $d['sex'][$wa] ?? -1;
        $abroad = ($a['noc'] ?? '') !== '';
        if (!$same || $abroad) {
            $same = array_values(array_filter($byDob[$dob] ?? [], function ($r) use ($a, $sex) { return $r['sex'] === $sex && txi_same_family($a, $r); }));
        }
        if ($abroad) {
            $out[$wa] = ['state' => 'ask', 'row' => null, 'proposals' => $same, 'lost' => $links[$wa] ?? ''];
            continue;
        }
        if (count($same) === 1) {
            $out[$wa] = ['state' => 'new', 'row' => $same[0], 'proposals' => [], 'lost' => ''];
            continue;
        }
        $prop = [];
        foreach ($byDob[$dob] ?? [] as $r) if (txi_close_names($key, $r['key'])) $prop[$r['licence']] = $r;
        foreach ($byName[$key] ?? [] as $r) $prop[$r['licence']] = $r;
        $out[$wa] = ['state' => 'ask', 'row' => null, 'proposals' => array_values($prop), 'lost' => $links[$wa] ?? ''];
    }
    return $out;
}

/**
 * Do an athlete and a licence bear the same family name? A word in common is
 * enough (double names, married names), and a misspelling is accepted.
 *
 * @param array $a 'family', 'given' of the athlete.
 * @param array $r 'family', 'given' of the licence.
 * @return bool
 */
function txi_same_family($a, $r) {
    $x = txi_fold($a['family']);
    $y = txi_fold($r['family']);
    // Family and first names swapped.
    if ($x === txi_fold($r['given']) && $y === txi_fold($a['given'])) return true;
    $shared = array_filter(array_intersect(explode(' ', $x), explode(' ', $y)), function ($w) { return mb_strlen($w) > 3; });
    similar_text($x, $y, $pct);
    return $x === $y || $shared || $pct >= 80;
}

/**
 * Are two folded names likely the same person's, once the date of birth agrees?
 *
 * @param string $a "FAMILY|GIVEN"
 * @param string $b
 * @return bool
 */
function txi_close_names($a, $b) {
    $wa = preg_split('/[ |]+/', $a, -1, PREG_SPLIT_NO_EMPTY);
    $wb = preg_split('/[ |]+/', $b, -1, PREG_SPLIT_NO_EMPTY);
    sort($wa);
    sort($wb);
    similar_text(implode(' ', $wa), implode(' ', $wb), $pct);
    // A shared word must be long enough to mean something ("DE", "LE"…).
    $shared = array_filter(array_intersect($wa, $wb), function ($w) { return mb_strlen($w) > 3; });
    return $pct >= 75 || (bool)$shared;
}
