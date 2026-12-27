<?php
/**
 * From the files sent by the page to one competition ready to be created: put together, completed
 * with the licence file, compared with the calendar and with the competitions of the server.
 */

/** Largest file accepted, in bytes: a real results file is under 1 MB, a real backup under 200 kB. */
const IFA_MAX_FILE = 10000000;
const IFA_MAX_TXT = 4000000;

/** ianseo category of each discipline (Tournament.ToCategory). */
const IFA_CATEGORIES = ['T' => 1, 'S' => 2, 'C' => 4, '3' => 8, 'B' => 16];

/** Discipline as named in the federation's calendar (FftaEvents.FeDiscipline). */
const IFA_CALENDAR = ['S' => '/\b(18|25)\s*m|salle/iu', 'T' => '/ext[ée]rieur/iu', 'C' => '/campagne/iu', '3' => '/\b3\s*D\b/iu', 'B' => '/beursault/iu'];

/**
 * Files of the request. Their content is read when needed (ifa_read): all of them together would take the memory of the page.
 *
 * @return array List of ['name' => …, 'path' => temporary file, 'error' => language key or '']
 */
function ifa_uploads() {
    $out = [];
    $f = $_FILES['files'] ?? null;
    if (!is_array($f) || !is_array($f['name'])) return $out;
    foreach ($f['name'] as $i => $name) {
        $big = in_array($f['error'][$i], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'][$i] > IFA_MAX_FILE;
        $ok = $f['error'][$i] === UPLOAD_ERR_OK && is_uploaded_file($f['tmp_name'][$i]);
        $out[] = ['name' => basename((string)$name), 'path' => $ok ? (string)$f['tmp_name'][$i] : '', 'error' => $big ? 'TooBig' : ($ok ? '' : 'ErrUpload')];
    }
    return $out;
}

/** Bytes one request may carry: the smallest limit of the server, with room for the rest of the form. */
function ifa_upload_limit() {
    $min = IFA_MAX_FILE;
    foreach (['upload_max_filesize', 'post_max_size'] as $k) {
        $v = trim((string)ini_get($k));
        $n = intval($v) * (['k' => 1024, 'm' => 1048576, 'g' => 1073741824][mb_strtolower(mb_substr($v, -1))] ?? 1);
        if ($n > 0) $min = min($min, $n);
    }
    return $min - 20000;
}

/**
 * Competitions of a file: a TXT holds one, a backup may hold several. What it holds decides, not its name.
 *
 * @param array $file From ifa_uploads(), or with its content already read ('raw').
 * @return array [competitions] or ['error' => language key, 'a' => value]
 */
function ifa_read($file) {
    if ($file['error'] !== '') return ['error' => $file['error']];
    $raw = $file['raw'] ?? (string)@file_get_contents($file['path']);
    if (strncmp($raw, "PK\x03\x04", 4) === 0) { // bytes: signature of a ZIP
        $out = ifa_ra_parse($raw);
        if (isset($out['error'])) return $out;
        foreach ($out as &$c) $c['kind'] = 'zip';
        return $out;
    }
    if (strlen($raw) > IFA_MAX_TXT) return ['error' => 'TooBig']; // bytes
    // A zero byte: a photo, a PDF, a spreadsheet, never a text.
    if (strpos($raw, "\0") !== false) return ['error' => 'ErrNotFfta'];
    $c = ifa_txt_parse($raw, $file['name']);
    return isset($c['error']) ? $c : [['kind' => 'txt'] + $c];
}

/**
 * One competition from the files chosen: archers able-bodied and para in two TXT, TXT and backup.
 *
 * @param array $files From ifa_uploads().
 * @param array $parts List of [file, competition of the file].
 * @return array Competition, or ['error' => language key, 'a' => value]
 */
function ifa_gather($files, $parts) {
    $txt = $zip = null;
    foreach ($parts as $p) {
        $list = isset($files[intval($p[0] ?? -1)]) ? ifa_read($files[intval($p[0])]) : ['error' => 'ErrUpload'];
        if (isset($list['error'])) return $list;
        $c = $list[intval($p[1] ?? 0)] ?? null;
        if (!$c) return ['error' => 'ErrUpload'];
        if ($c['kind'] === 'zip') $zip = $zip ?: $c;
        else $txt = $txt ? ifa_join($txt, $c) : $c;
    }
    if (!$txt && !$zip) return ['error' => 'ErrUpload'];
    if (!$txt) return $zip;
    return $zip ? ifa_enrich($txt, $zip) : $txt;
}

/**
 * Two TXT of the same competition: the able-bodied archers and the para ones. Some exports write
 * everybody in both: an archer is taken once.
 */
function ifa_join($a, $b) {
    foreach (['disc', 'date'] as $k) if ($a[$k] !== $b[$k]) return $a;
    $seen = [];
    foreach ($a['rows'] as $r) $seen[json_encode($r)] = true;
    foreach ($b['rows'] as $r) if (!isset($seen[json_encode($r)])) $a['rows'][] = $r;
    $a['para'] = $a['para'] || $b['para'];
    $a['flags'] = $a['flags'] && $b['flags'];
    foreach (['chief', 'judges'] as $k) $a[$k] = array_values(array_unique(array_merge($a[$k], $b[$k])));
    foreach ($b['notes'] as $k => $v) $a['notes'][$k] = ($a['notes'][$k] ?? 0) + $v;
    return $a;
}

/**
 * Add to a TXT what only the backup knows: opponents, targets, name and last day.
 *
 * @return array The competition of the TXT, untouched when the backup is another one.
 */
function ifa_enrich($txt, $zip) {
    $key = function ($r) {
        return $r['lic'] . '|' . $r['shot'] . '|' . $r['bow'] . '|' . $r['score'];
    };
    $at = $to = [];
    foreach ($txt['rows'] as $x => $r) $at[$key($r)] = $x;
    foreach ($zip['rows'] as $z => $r) if (isset($at[$key($r)])) $to[$z] = $at[$key($r)];
    // Lines corrected by hand in the TXT are allowed, another competition is not.
    if ($txt['disc'] !== $zip['disc'] || count($to) < 0.8 * count($txt['rows'])) {
        $txt['notes']['NoteOther'] = 1;
        return $txt;
    }
    foreach ($to as $z => $x) {
        $r = $zip['rows'][$z];
        $txt['rows'][$x]['target'] = $r['target'];
        $txt['rows'][$x]['letter'] = $r['letter'];
        foreach ($r['duels'] as $i => $d) {
            if (isset($d['with'], $to[$d['with']], $txt['rows'][$x]['duels'][$i])) $txt['rows'][$x]['duels'][$i]['with'] = $to[$d['with']];
        }
    }
    foreach (['name', 'to'] as $k) if ($zip[$k] !== '') $txt[$k] = $zip[$k];
    if ($txt['organiser'] === '') $txt['organiser'] = $zip['organiser'];
    $txt['kind'] = 'both';
    return $txt;
}

/**
 * Licence holders known by this ianseo.
 *
 * @param array $lics
 * @return array Licence => row of LookUpEntries
 */
function ifa_people($lics) {
    $out = [];
    foreach (array_chunk(array_unique($lics), 500) as $some) {
        $rs = safe_r_sql("SELECT LueCode, LueFamilyName, LueName, LueSex, LueCtrlCode, LueCountry, LueCoDescr, LueCoShort FROM LookUpEntries
            WHERE LueIocCode = 'FRA' AND LueCode IN (" . implode(',', array_map('StrSafe_DB', $some)) . ")");
        while ($r = safe_fetch($rs)) {
            if (!preg_match('/^(19|20)\d\d-\d\d-\d\d$/', (string)$r->LueCtrlCode)) $r->LueCtrlCode = '0000-00-00';
            $out[(string)$r->LueCode] = $out[(string)$r->LueCode] ?? $r;
        }
    }
    return $out;
}

/**
 * Complete the archers of a backup, which only has their licence numbers.
 *
 * @param array $c Competition.
 * @param array $people From ifa_people().
 * @return int Archers whose name is not known.
 */
function ifa_complete(&$c, $people) {
    $missing = [];
    list($y, $m) = array_map('intval', explode('-', $c['date']));
    $season = $y + ($m >= 9 ? 1 : 0);
    foreach ($c['rows'] as &$r) {
        $p = $people[$r['lic']] ?? null;
        if ($r['last'] === '') {
            if (!$p) $missing[$r['lic']] = 1;
            $r['last'] = $p ? mb_strtoupper((string)$p->LueFamilyName) : $r['lic'];
            $r['first'] = $p ? (string)$p->LueName : '';
            $r['club'] = $p ? ((string)$p->LueCoShort !== '' ? (string)$p->LueCoShort : (string)$p->LueCoDescr) : '';
            $r['clubcode'] = $p ? ifa_club_code((string)$p->LueCountry) : '';
        }
        if ($r['sex'] === '') $r['sex'] = $p && intval($p->LueSex) ? 'F' : 'H';
        if ($r['age'] === '') {
            $born = $p ? intval(mb_substr((string)$p->LueCtrlCode, 0, 4)) : 0;
            $r['age'] = 'S1';
            if ($born) foreach ([10 => 'U11', 12 => 'U13', 14 => 'U15', 17 => 'U18', 20 => 'U21', 39 => 'S1', 59 => 'S2', 200 => 'S3'] as $last => $age) {
                if ($season - $born <= $last) {
                    $r['age'] = $age;
                    break;
                }
            }
        }
    }
    unset($r);
    return count($missing);
}

/** Is the federation's calendar kept on this server (SYNCHRO_FFTA module)? */
function ifa_has_calendar() {
    static $has = null;
    if ($has === null) $has = safe_num_rows(safe_r_sql("SHOW TABLES LIKE 'FftaEvents'")) > 0;
    return $has;
}

/** May the calendar be asked again from the page? */
function ifa_can_search() {
    return ifa_has_calendar() && is_file(dirname(__DIR__, 2) . '/SYNCHRO_FFTA/module.json') && is_file(dirname(__DIR__, 2) . '/SYNCHRO_FFTA/ajax-create.php');
}

/**
 * Is it the same organiser? The calendar writes regions CR08 and committees 31000, the results
 * files 0800000 and 1131000.
 */
function ifa_same_org($calendar, $org) {
    if ($org === '') return false;
    $calendar = trim((string)$calendar);
    if (preg_match('/^CR(\d\d)$/', $calendar, $m)) return $org === $m[1] . '00000';
    if (preg_match('/^\d\d000$/', $calendar)) return mb_substr($org, -5) === $calendar;
    return ifa_club_code($calendar) === $org;
}

/**
 * The events of the federation's calendar which may be this competition.
 *
 * @param array $c
 * @return array Rows of FftaEvents by code: one when it is certain, several when the user has to choose.
 */
function ifa_calendar_events($c) {
    if (!ifa_has_calendar()) return [];
    $day = StrSafe_DB($c['date']);
    $rows = [];
    $rs = safe_r_sql("SELECT FeCode, FeName, FeOrgCode, FeOrgName, FeDateFrom, FeDateTo, FeDiscipline, FeCity, FeVenueCity FROM FftaEvents
        WHERE FeDateFrom <= $day AND FeDateFrom >= DATE_SUB($day, INTERVAL 10 DAY) AND (FeDateFrom = $day OR FeDateTo >= $day) AND FeCode <> ''");
    while ($r = safe_fetch($rs)) {
        if (preg_match('/loisir/iu', $r->FeDiscipline) || !preg_match(IFA_CALENDAR[$c['disc']], $r->FeDiscipline)) continue;
        $rows[$r->FeCode] = $r;
    }
    $keep = array_filter($rows, function ($r) use ($c) {
        return ifa_same_org($r->FeOrgCode, $c['organiser']);
    });
    // The organiser's number comes from the name of the file: it is lost when the file was renamed.
    // The town or the name of the organiser then decides.
    $venue = ifa_plain($c['venue']);
    if (!$keep && $venue !== '') {
        $keep = array_filter($rows, function ($r) use ($venue) {
            return in_array($venue, [ifa_plain($r->FeCity), ifa_plain($r->FeVenueCity), ifa_plain($r->FeOrgName)], true);
        });
    }
    // The para archers have an event of their own: the main one goes first, unless they are alone.
    $alone = !array_filter($c['rows'], function ($r) {
        return !isset(IFA_PARA[$r['cls']]);
    });
    $same = array_filter($keep, function ($r) use ($alone) {
        return (preg_match('/para/iu', $r->FeDiscipline) === 1) === $alone;
    });
    if ($same) $keep = $same;
    $first = array_filter($keep, function ($r) use ($c) {
        return substr((string)$r->FeDateFrom, 0, 10) === $c['date']; // bytes: ISO date
    });
    return $first ?: $keep;
}

/**
 * Competitions of this server which may be the same one.
 *
 * @param array $c
 * @param string $code Code proposed.
 * @return array List of [code, name, same code?]
 */
function ifa_twins($c, $code) {
    $org = $c['organiser'] !== '' ? " OR (ToWhenFrom = " . StrSafe_DB($c['date']) . " AND ToCategory = " . IFA_CATEGORIES[$c['disc']] . " AND LPAD(ToCommitee, 7, '0') = " . StrSafe_DB($c['organiser']) . ")" : '';
    $out = [];
    $rs = safe_r_sql("SELECT ToCode, ToName FROM Tournament WHERE ToCode = " . StrSafe_DB($code) . $org . " ORDER BY ToId LIMIT 5");
    while ($r = safe_fetch($rs)) $out[] = [(string)$r->ToCode, (string)$r->ToName, strcasecmp((string)$r->ToCode, $code) === 0];
    return $out;
}

/** Is this code free? */
function ifa_code_free($code) {
    return !safe_fetch(safe_r_sql("SELECT ToId FROM Tournament WHERE ToCode = " . StrSafe_DB($code)));
}

/**
 * Code of a competition out of the calendar: S260208, S260208B… A code of the calendar starts with F.
 *
 * @param array $c
 * @param array $taken Codes already proposed for the other files of the page.
 * @return string
 */
function ifa_new_code($c, $taken) {
    $base = ($c['disc'] === '3' ? 'D' : $c['disc']) . date('ymd', strtotime($c['date']));
    foreach (array_merge([''], range('B', 'Z')) as $end) {
        if (!in_array($base . $end, $taken, true) && ifa_code_free($base . $end)) return $base . $end;
    }
    return '';
}

/**
 * Settings proposed for a competition, and everything the user has to know before creating it.
 *
 * @param array $c Competition, from ifa_gather().
 * @param array $taken Codes already proposed.
 * @param string $chosen Code entered by the user: tells the event when several of the calendar fit.
 * @return array
 */
function ifa_review($c, $taken, $chosen = '') {
    $lics = array_column($c['rows'], 'lic');
    $people = ifa_people(array_merge($lics, $c['chief'], $c['judges']));
    $unnamed = ifa_complete($c, $people);
    $list = ifa_calendar_events($c);
    $fe = $list[$chosen] ?? (count($list) === 1 ? reset($list) : null);
    $org = $c['organiser'];
    if ($org === '' && $fe && !preg_match('/^0*$/', (string)$fe->FeOrgCode)) $org = ifa_club_code((string)$fe->FeOrgCode);
    $orgname = $fe ? (string)$fe->FeOrgName : '';
    if ($orgname === '' && $org !== '') {
        // Name of the organising club: in the file when one of its archers shot, or in the licence file.
        foreach ($c['rows'] as $r) if ($r['clubcode'] === $org && $r['club'] !== '') $orgname = $r['club'];
        if ($orgname === '' && ($r = safe_fetch(safe_r_sql("SELECT LueCoDescr FROM LookUpEntries WHERE LueCountry = " . StrSafe_DB($org) . " AND LueCoDescr <> '' LIMIT 1")))) $orgname = (string)$r->LueCoDescr;
    }
    $disc = ifa_text('Disc' . $c['disc']);
    $name = $fe ? (string)$fe->FeName : ($c['name'] !== '' ? $c['name'] : $disc . ($c['venue'] !== '' ? ' – ' . $c['venue'] : ''));
    $code = $fe ? (string)$fe->FeCode : ifa_new_code($c, $taken);
    $to = $fe && (string)$fe->FeDateTo >= $c['to'] ? substr((string)$fe->FeDateTo, 0, 10) : $c['to']; // bytes: ISO date

    $events = ifa_events($c);
    $matches = $refused = 0;
    $lost = [];
    foreach ($events as $e) {
        $matches += count($e['pairs']);
        $refused += $e['refused'];
        if ($e['refused']) $lost[] = implode(' + ', array_unique(array_map('ifa_cat_label', $e['cats'])));
    }
    $notes = [];
    foreach ($c['notes'] as $k => $v) $notes[] = ifa_text($k, $v);
    if ($refused) $notes[] = ifa_text('NoteRefused', ['n' => $refused, 'e' => implode(', ', $lost)]);
    if ($unnamed) $notes[] = ifa_text('NoteNames', $unnamed);
    if (!$fe && ifa_has_calendar()) $notes[] = ifa_text($list ? 'NoteChoice' : 'NoteCalendar');
    if ($code === '') $notes[] = ifa_text('ErrCode');
    return ['code' => $code, 'name' => $name, 'from' => $c['date'], 'to' => $to, 'venue' => $c['venue'], 'where' => $fe && (string)$fe->FeCity !== '' ? (string)$fe->FeCity : $c['venue'],
        'organiser' => $org, 'orgname' => $orgname, 'disc' => $disc . ($c['para'] ? ' – ' . ifa_text('Para') : ''), 'soft' => $c['soft'], 'kind' => $c['kind'],
        'archers' => count(array_unique(array_map(function ($r) {
            return ifa_foreign($r['lic']) ? $r['last'] . '|' . $r['first'] : $r['lic'];
        }, $c['rows']))), 'lines' => count($c['rows']), 'extra' => count(array_filter($c['rows'], function ($r) {
            return $r['out'];
        })), 'sessions' => max(array_column($c['rows'], 'session')), 'matches' => $matches, 'refused' => $refused, 'calendar' => $fe ? 1 : 0, 'notes' => $notes,
        'choices' => $fe ? [] : array_map(function ($r) {
            return [(string)$r->FeCode, (string)$r->FeName, substr((string)$r->FeDateTo, 0, 10)]; // bytes: ISO date
        }, array_values($list)),
        'twins' => ifa_twins($c, $code)];
}
