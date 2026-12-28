<?php
/**
 * Data of the field monitor: progress of every target (qualification round) or
 * match (individual and team finals, round-robin pools) end by end, the scoring
 * devices registered by the core, and the arrival log of the ends.
 *
 * Everything comes from what the core already stores when a device or the
 * scoring desk sends arrows: Qualifications, Finals, TeamFinals,
 * RoundRobinMatches, IskDevices. No core table is written; the only write is the
 * module's own arrival log, LmEndLog.
 */

const LMO_NONE = 0;
const LMO_PART = 1;
const LMO_FULL = 2;

/**
 * Arrows of one end, padded with spaces where an arrow is missing.
 *
 * @param string $arrows Arrow string as stored by the core, one letter per arrow.
 * @param int $end 1-based.
 * @param int $perEnd
 * @return string
 */
function lmo_chunk($arrows, $end, $perEnd) {
    // bytes: an arrow string holds one ASCII letter per arrow.
    $padded = str_pad((string)$arrows, $end * $perEnd, ' ');
    // bytes: same arrow string, offsets counted in arrows.
    return substr($padded, ($end - 1) * $perEnd, $perEnd);
}

/**
 * State of an end: every arrow, some arrows, none.
 *
 * @param string $chunk Result of lmo_chunk().
 * @param int $perEnd
 * @return int LMO_FULL, LMO_PART or LMO_NONE.
 */
function lmo_chunk_state($chunk, $perEnd) {
    $shot = $perEnd - substr_count($chunk, ' ');
    if ($shot >= $perEnd) return LMO_FULL;
    return $shot > 0 ? LMO_PART : LMO_NONE;
}

/**
 * Unix time of a datetime written by the core or by this module, null when empty.
 *
 * Both write with PHP's date(), so PHP's clock is the one to compare with: the
 * MySQL clock of an ianseo connection is not always on the same time zone.
 *
 * @param string|null $dt
 * @return int|null
 */
function lmo_time($dt) {
    if (!$dt || $dt[0] === '0') return null;
    $t = strtotime($dt);
    return $t ? $t : null;
}

/**
 * Bring the arrival log up to date and return it.
 *
 * Only the ends that appear or change are written, in one statement; a refresh
 * where nothing moved writes nothing. A complete end that later loses arrows
 * keeps its row: the log tells when it arrived, the grid tells what it holds now.
 *
 * The log only knows what it saw arrive. The first time a ref is watched, a
 * row at end 0 records "watched since", and the ends already complete are
 * stored as backfilled: their time is when the page discovered them, not when
 * they arrived. Same for several ends of one ref appearing in one refresh. The
 * core's QuTimestamp cannot replace it: the ranking rewrites it for a whole
 * category at once.
 *
 * @param int $tour
 * @param string $kind Q, I, T or R.
 * @param array $items ref => [end => arrows of that complete end].
 * @param array $refs Every ref of the grid, complete ends or not.
 * @param int $now
 * @return array ref => [end => ['f' => first seen, 'l' => last change, 'c' => changes,
 *               'b' => backfilled]], end 0 excluded.
 */
function lmo_log_sync($tour, $kind, array $items, array $refs, $now) {
    $log = [];
    if (!$refs) return $log;
    $in = implode(',', array_map('StrSafe_DB', array_keys($refs)));
    $rs = safe_r_sql("SELECT LeRef, LeEnd, LeFirstSeen, LeLastChange, LeChanges, LeBackfill, LeArrows FROM LmEndLog
        WHERE LeTournament=$tour AND LeKind=" . StrSafe_DB($kind) . " AND LeRef IN ($in)");
    $stored = [];
    while ($r = safe_fetch($rs)) {
        $stored[$r->LeRef][(int)$r->LeEnd] = $r->LeArrows;
        if ((int)$r->LeEnd === 0) continue;
        $log[$r->LeRef][(int)$r->LeEnd] = [
            'f' => lmo_time($r->LeFirstSeen), 'l' => lmo_time($r->LeLastChange), 'c' => (int)$r->LeChanges,
            'b' => (int)$r->LeBackfill,
        ];
    }

    $stamp = date('Y-m-d H:i:s', $now);
    $row = function ($ref, $end, $backfill, $arrows) use ($tour, $kind, $stamp) {
        return '(' . $tour . ',' . StrSafe_DB($kind) . ',' . StrSafe_DB((string)$ref) . ',' . intval($end)
            . ",'$stamp','$stamp',0," . intval($backfill) . ',' . StrSafe_DB($arrows) . ')';
    };
    $values = [];
    foreach (array_keys($refs) as $ref) {
        $firstLook = !isset($stored[$ref]);
        if ($firstLook) $values[] = $row($ref, 0, 1, '');
        $ends = $items[$ref] ?? [];
        $fresh = 0;
        foreach ($ends as $end => $arrows) {
            if (!isset($stored[$ref][$end])) $fresh++;
        }
        foreach ($ends as $end => $arrows) {
            if (!isset($stored[$ref][$end])) {
                $backfill = ($firstLook || $fresh > 1) ? 1 : 0;
                $log[$ref][$end] = ['f' => $now, 'l' => $now, 'c' => 0, 'b' => $backfill];
            } elseif ($stored[$ref][$end] !== $arrows) {
                $backfill = $log[$ref][$end]['b'];
                $log[$ref][$end]['l'] = $now;
                $log[$ref][$end]['c']++;
            } else {
                continue;
            }
            $values[] = $row($ref, $end, $backfill, $arrows);
        }
    }
    if ($values) {
        // Assignments run left to right: LeArrows is compared before it is replaced.
        safe_w_sql("INSERT INTO LmEndLog (LeTournament, LeKind, LeRef, LeEnd, LeFirstSeen, LeLastChange, LeChanges, LeBackfill, LeArrows)
            VALUES " . implode(',', $values) . "
            ON DUPLICATE KEY UPDATE
                LeChanges=LeChanges+IF(LeArrows<>VALUES(LeArrows),1,0),
                LeLastChange=IF(LeArrows<>VALUES(LeArrows),VALUES(LeLastChange),LeLastChange),
                LeArrows=VALUES(LeArrows)");
    }
    return $log;
}

/**
 * Place every unit (target or match) against the rest of the field.
 *
 * The field end is the median number of completed ends among the units that
 * have started: one fast or one forgotten target does not move it. The time the
 * field reached that end is the moment half of the started units had it, read
 * from the arrival log; a late unit is late since then.
 *
 * Unit keys read: done (ends completed from the first), ends, decided (match
 * over before its last end), started, times (end => completion time).
 * Keys written: st (done, ok, late, silent, wait), behind, lateFor.
 *
 * @param array $units
 * @param int $now
 * @return array Summary of the field.
 */
function lmo_field(array &$units, $now) {
    $counts = [];
    foreach ($units as $u) {
        if ($u['started']) $counts[] = $u['decided'] ? $u['ends'] : $u['done'];
    }
    sort($counts);
    $field = $counts ? $counts[intdiv(count($counts) - 1, 2)] : 0;

    $reach = null;
    if ($field > 0) {
        $times = [];
        foreach ($units as $u) {
            if (!empty($u['times'][$field])) $times[] = $u['times'][$field];
        }
        sort($times);
        $need = intdiv(count($counts) + 1, 2);
        if (count($times) >= $need) $reach = $times[$need - 1];
    }

    $sum = ['field' => $field, 'reach' => $reach ? $now - $reach : null,
        'done' => 0, 'ok' => 0, 'late' => 0, 'silent' => 0, 'wait' => 0, 'maxEnds' => 0];
    foreach ($units as &$u) {
        $u['behind'] = 0;
        $u['lateFor'] = null;
        if ($u['decided'] || ($u['ends'] > 0 && $u['done'] >= $u['ends'])) {
            $u['st'] = 'done';
        } elseif ($field === 0) {
            $u['st'] = 'wait';
        } elseif ($u['done'] >= $field) {
            $u['st'] = 'ok';
        } else {
            $u['st'] = $u['started'] ? 'late' : 'silent';
            $u['behind'] = $field - $u['done'];
            $u['lateFor'] = $reach ? $now - $reach : null;
        }
        $sum[$u['st']]++;
        $sum['maxEnds'] = max($sum['maxEnds'], $u['ends']);
        unset($u['times']);
    }
    unset($u);
    return $sum;
}

/**
 * Scoring devices of the competition, with what the core knows of each one.
 *
 * In Lite mode the core stores the target a device scanned (IskDvTarget) and a
 * schedule key: "Q" + number of distances + session for the qualification round,
 * "I"/"T" (+ "R" for a pool) + date and time of the match slot.
 *
 * @param int $tour
 * @param int $now
 * @return array List of devices.
 */
function lmo_devices($tour, $now) {
    $apps = [11 => 'Lite', 12 => 'Pro', 13 => 'Live'];
    $list = [];
    $rs = safe_r_sql("SELECT IskDvDevice, IskDvCode, IskDvAppVersion, IskDvVersion, IskDvTarget, IskDvSchedKey,
            IskDvBattery, IskDvLastSeen, IskDvRunningConf, IskDvProActive
        FROM IskDevices
        WHERE IskDvTournament=$tour AND IskDvGroup>=0
        ORDER BY IskDvTarget+0, IskDvCode");
    while ($r = safe_fetch($rs)) {
        $kind = '';
        $ses = 0;
        $slot = '';
        if (preg_match('/^Q\d(\d+)$/', (string)$r->IskDvSchedKey, $m)) {
            $kind = 'Q';
            $ses = (int)$m[1];
        } elseif (preg_match('/^[IT]R?(?:(\d{4}-\d{2}-\d{2})(\d{2}:\d{2}:\d{2}))?$/', (string)$r->IskDvSchedKey, $m)) {
            // A match with no time in the schedule leaves the key without a slot.
            $kind = 'M';
            $slot = isset($m[2]) ? $m[1] . '|' . $m[2] : '';
        }
        $seen = lmo_time($r->IskDvLastSeen);
        $list[] = [
            'id'   => (string)$r->IskDvDevice,
            'code' => (string)$r->IskDvCode,
            'app'  => $apps[(int)$r->IskDvAppVersion] ?? (string)$r->IskDvAppVersion,
            'ver'  => (string)$r->IskDvVersion,
            'tgt'  => (int)$r->IskDvTarget,
            'kind' => $kind,
            'ses'  => $ses,
            'slot' => $slot,
            'bat'  => (int)$r->IskDvBattery,
            'seen' => $seen ? $now - $seen : null,
            'conf' => $r->IskDvRunningConf !== '' ? 1 : 0,
            'on'   => (int)$r->IskDvProActive,
        ];
    }
    return $list;
}

/**
 * Short form of a device for a grid row.
 *
 * @param array $d Item of lmo_devices().
 * @return array
 */
function lmo_device_short(array $d) {
    return ['code' => $d['code'], 'bat' => $d['bat'], 'seen' => $d['seen']];
}

/**
 * What a key of the core's session list names: "Q" + number of distances +
 * session for the qualification round, I / T / IR / TR + date + time for a match
 * slot (keys of getApiScheduledSessions()).
 *
 * @param string $key
 * @return array|null ['kind' => 'Q', 'ses'] or ['kind' => 'M', 'slot', 'only'].
 */
function lmo_key($key) {
    if (preg_match('/^Q\d(\d+)$/', $key, $m)) return ['kind' => 'Q', 'ses' => (int)$m[1]];
    if (preg_match('/^(I|T|IR|TR)(\d{4}-\d{2}-\d{2})(\d{2}:\d{2})(:\d{2})?$/', $key, $m)) {
        return ['kind' => 'M', 'slot' => $m[2] . '|' . $m[3] . ($m[4] ?? ':00'), 'only' => $m[1], 'time' => $m[3]];
    }
    return null;
}

/**
 * Sessions the monitor can show, one row of the controller each, as the core's
 * results screen lists them: same keys and descriptions, from
 * getApiScheduledSessions() (Common/Lib/CommonLib.php). Qualification sessions
 * come with their distances; match slots keep the core's split by type
 * (I individual, T team, IR / TR pools).
 *
 * "auto" names the rows that look active now: the last match slot already
 * started, unless the qualification round received arrows after it began.
 *
 * @param int $tour
 * @param int $now
 * @return array ['groups' => list, 'auto' => list of keys]
 */
function lmo_sequences($tour, $now) {
    require_once(HTDOCS . '/Common/Lib/CommonLib.php');

    $dists = [];
    $rs = safe_r_sql("SELECT DiSession, DiDistance FROM DistanceInformation
        WHERE DiTournament=$tour AND DiType='Q' AND DiEnds>0 ORDER BY DiSession, DiDistance");
    while ($r = safe_fetch($rs)) $dists[(int)$r->DiSession][] = (int)$r->DiDistance;

    $groups = [];
    $slots = [];
    foreach (getApiScheduledSessions(['TourId' => $tour, 'Type' => ['Q', 'I', 'T', 'R']]) as $key => $s) {
        $key = (string)$key;
        $k = lmo_key($key);
        if (!$k) continue;
        $g = ['gId' => $key, 'gSession' => (string)$s->Description, 'gDistances' => []];
        if ($k['kind'] === 'Q') {
            if (empty($dists[$k['ses']])) continue;
            $g['gName'] = (string)$k['ses'];
            foreach ($dists[$k['ses']] as $d) $g['gDistances'][] = ['value' => $d, 'text' => (string)$d];
        } else {
            $g['gName'] = $k['time'];
            $slots[$k['slot']][] = $key;
        }
        $groups[] = $g;
    }

    $lastSlot = null;
    foreach ($slots as $slot => $keys) {
        $t = lmo_time(str_replace('|', ' ', $slot));
        if ($t && $t <= $now && (!$lastSlot || $t >= $lastSlot['t'])) $lastSlot = ['keys' => $keys, 't' => $t];
    }
    $lastQ = null;
    $rs = safe_r_sql("SELECT QuSession, MAX(QuTimestamp) AS Last FROM Entries INNER JOIN Qualifications ON QuId=EnId
        WHERE EnTournament=$tour AND QuSession>0 GROUP BY QuSession ORDER BY Last DESC LIMIT 1");
    if ($r = safe_fetch($rs)) $lastQ = ['ses' => (int)$r->QuSession, 't' => lmo_time($r->Last)];

    $auto = [];
    if ($lastSlot && (!$lastQ || !$lastQ['t'] || $lastQ['t'] < $lastSlot['t'])) {
        $auto = $lastSlot['keys'];
    } else {
        foreach ($groups as $g) {
            $k = lmo_key($g['gId']);
            if ($k['kind'] === 'Q' && (!$lastQ || $k['ses'] === $lastQ['ses'])) {
                $auto = [$g['gId']];
                break;
            }
        }
        if (!$auto && $groups) $auto = [$groups[0]['gId']];
    }
    return ['groups' => $groups, 'auto' => $auto];
}

/**
 * Keys of the sessions locked through the core screen "Manage locked sessions"
 * (ISK-NG module parameter): a phone sending arrows for a locked key is turned
 * down by readJsonData(), whatever the app (Lite, Pro, Live).
 *
 * @param int $tour
 * @return array key => true
 */
function lmo_locked_keys($tour) {
    static $cache = [];
    if (!isset($cache[$tour])) {
        $cache[$tour] = array_fill_keys(array_map('strval', (array)getModuleParameter('ISK-NG', 'LockedSessions', [], $tour)), true);
    }
    return $cache[$tour];
}

/**
 * Lock entries of a grid, as the browser shows and toggles them.
 *
 * @param int $tour
 * @param array $keys key => label
 * @return array
 */
function lmo_lock_list($tour, array $keys) {
    $locked = lmo_locked_keys($tour);
    $out = [];
    foreach ($keys as $key => $label) $out[] = ['key' => (string)$key, 'name' => $label, 'on' => isset($locked[$key]) ? 1 : 0];
    return $out;
}

/**
 * Qualification grid of one session and distance: one row per target.
 *
 * @param int $tour
 * @param int $ses
 * @param int $dist 0 = the last distance that received arrows.
 * @param array $devices Result of lmo_devices().
 * @param int $now
 * @return array
 */
function lmo_grid_q($tour, $ses, $dist, array $devices, $now) {
    $numDist = 1;
    $isField = false;
    $rs = safe_r_sql("SELECT ToNumDist, ToCategory FROM Tournament WHERE ToId=$tour");
    if ($r = safe_fetch($rs)) {
        $numDist = max(1, min(8, (int)$r->ToNumDist));
        $isField = ((int)$r->ToCategory & 12) !== 0;
    }
    // Places on a target, as the session sets them: the core shows every one,
    // black when nobody shoots there.
    $places = 0;
    $rs = safe_r_sql("SELECT SesAth4Target FROM Session WHERE SesTournament=$tour AND SesType='Q' AND SesOrder=$ses");
    if ($r = safe_fetch($rs)) $places = min(26, max(0, (int)$r->SesAth4Target));

    $cols = [];
    for ($d = 1; $d <= $numDist; $d++) $cols[] = "QuD{$d}Arrowstring";
    $rs = safe_r_sql("SELECT EnId, EnFirstName, EnName, EnDivision, EnClass, QuTarget, QuLetter, QuIrmType, QuConfirm, "
        . implode(', ', $cols) . "
        FROM Entries INNER JOIN Qualifications ON QuId=EnId
        WHERE EnTournament=$tour AND QuSession=$ses AND QuTarget>0 AND EnStatus<=1
        ORDER BY QuTarget, QuLetter");
    $archers = [];
    $lastWithArrows = 1;
    while ($r = safe_fetch($rs)) {
        $archers[] = $r;
        for ($d = $numDist; $d > $lastWithArrows; $d--) {
            if (trim((string)$r->{"QuD{$d}Arrowstring"}) !== '') { $lastWithArrows = $d; break; }
        }
    }
    if ($dist < 1 || $dist > $numDist) $dist = $lastWithArrows;

    $ends = 0;
    $perEnd = 0;
    $rs = safe_r_sql("SELECT DiEnds, DiArrows FROM DistanceInformation
        WHERE DiTournament=$tour AND DiSession=$ses AND DiDistance=$dist AND DiType='Q'");
    if ($r = safe_fetch($rs)) {
        $ends = (int)$r->DiEnds;
        $perEnd = (int)$r->DiArrows;
    }
    $out = ['kind' => 'Q', 'ses' => $ses, 'dist' => $dist, 'numDist' => $numDist, 'ends' => $ends, 'arrows' => $perEnd];
    $out['locks'] = lmo_lock_list($tour, ["Q|$ses|$dist" => '']);
    if ($ends < 1 || $perEnd < 1) {
        $out['rows'] = [];
        $out['sum'] = lmo_field($out['rows'], $now);
        return $out;
    }

    $items = [];
    $refs = [];
    $targets = [];
    foreach ($archers as $r) {
        $ref = $r->EnId . '.' . $dist;
        $refs[$ref] = true;
        $arrows = (string)$r->{"QuD{$dist}Arrowstring"};
        $states = [];
        for ($e = 1; $e <= $ends; $e++) {
            $chunk = lmo_chunk($arrows, $e, $perEnd);
            $states[$e] = lmo_chunk_state($chunk, $perEnd);
            if ($states[$e] === LMO_FULL) $items[$ref][$e] = $chunk;
        }
        $t = (int)$r->QuTarget;
        if (!isset($targets[$t])) $targets[$t] = ['t' => $t, 'archers' => []];
        $targets[$t]['archers'][] = [
            'ref' => $ref,
            'l'   => (string)$r->QuLetter,
            'n'   => trim($r->EnFirstName . ' ' . $r->EnName),
            'c'   => trim($r->EnDivision . $r->EnClass),
            'irm' => (int)$r->QuIrmType,
            'st'  => $states,
            'v'   => ((int)$r->QuConfirm & (1 << $dist)) ? 1 : 0,
        ];
    }

    $log = lmo_log_sync($tour, 'Q', $items, $refs, $now);
    $edits = lmo_edits_replaced($tour, $dist, $archers, $perEnd);

    $devByTarget = [];
    foreach ($devices as $d) {
        if ($d['kind'] === 'Q' && $d['ses'] === $ses && $d['tgt'] > 0) $devByTarget[$d['tgt']][] = lmo_device_short($d);
    }

    $rows = [];
    foreach ($targets as $t => $target) {
        $required = array_filter($target['archers'], function ($a) { return $a['irm'] === 0; });
        if (!$required) $required = $target['archers'];
        $endStates = [];
        $times = [];
        $done = 0;
        $counting = true;
        $started = false;
        $last = null;
        $changes = 0;
        for ($e = 1; $e <= $ends; $e++) {
            $full = true;
            $any = false;
            $when = 0;
            foreach ($required as $a) {
                if ($a['st'][$e] !== LMO_FULL) $full = false;
                if ($a['st'][$e] !== LMO_NONE) $any = true;
                $entry = $log[$a['ref']][$e] ?? null;
                $f = ($entry && !$entry['b']) ? $entry['f'] : null;
                $when = ($when === null || $f === null) ? null : max($when, $f);
            }
            $endStates[$e] = $full ? LMO_FULL : ($any ? LMO_PART : LMO_NONE);
            if ($full && $when) $times[$e] = $when;
            if ($any) $started = true;
            if ($counting && $full) $done++; else $counting = false;
        }
        $letters = [];
        $modified = [];
        $byLetter = [];
        foreach ($target['archers'] as $a) $byLetter[$a['l']] = $a;
        for ($i = 0; $i < $places; $i++) {
            $l = chr(65 + $i);
            if (!isset($byLetter[$l])) $letters[$l] = ['l' => $l, 'e' => 0, 'st' => '', 'v' => 0];
        }
        foreach ($target['archers'] as $a) {
            foreach ($log[$a['ref']] ?? [] as $e => $entry) {
                if (!$entry['b'] || $entry['c']) $last = max((int)$last, (int)$entry['l']);
                $changes += $entry['c'];
                if ($entry['c']) $modified[] = ['l' => $a['l'], 'e' => $e, 'at' => $now - $entry['l']];
            }
            // st: state of every end, one digit each (2 all arrows, 1 some, 0 none).
            // e: someone shoots on this place (an archer under IRM does not, as in the core).
            $letters[$a['l']] = ['l' => $a['l'], 'e' => $a['irm'] ? 0 : 1, 'st' => implode('', $a['st']), 'v' => $a['v']];
        }
        ksort($letters);
        // Letters still owing arrows on the end the target is working on.
        $missing = [];
        if ($done < $ends) {
            foreach ($required as $a) {
                if ($a['st'][$done + 1] !== LMO_FULL) $missing[] = $a['l'];
            }
            if (count($missing) === count($required) && $endStates[$done + 1] === LMO_NONE) $missing = [];
        }
        $replaced = [];
        foreach ($target['archers'] as $a) {
            $enId = (int)strtok($a['ref'], '.');
            foreach ($edits[$enId] ?? [] as $e => $at) $replaced[] = ['l' => $a['l'], 'e' => $e];
        }
        $rows[] = [
            'label'   => $isField ? CheckBisTargets($t, $ends) . " ($t)" : (string)$t,
            't'       => $t,
            'ow'      => $replaced,
            'mod'     => $modified,
            'archers' => array_values($letters),
            'es'      => array_values($endStates),
            'ends'    => $ends,
            'done'    => $done,
            'decided' => false,
            'started' => $started,
            'times'   => $times,
            'miss'    => $missing,
            'age'     => $last ? $now - $last : null,
            'chg'     => $changes,
            'dev'     => $devByTarget[$t] ?? [],
        ];
    }
    if ($isField) {
        // Field and 3D: the core lists targets by the peg they start from.
        usort($rows, function ($x, $y) use ($ends) { return [($x['t'] - 1) % $ends, $x['t']] <=> [($y['t'] - 1) % $ends, $y['t']]; });
    }
    $out['sum'] = lmo_field($rows, $now);
    $out['rows'] = $rows;
    return $out;
}

/**
 * Match grid of one slot of the schedule: individual finals, team finals and
 * round-robin matches starting at that date and time, one row per match.
 *
 * @param int $tour
 * @param string $slot "YYYY-MM-DD|HH:MM:SS".
 * @param array $devices Result of lmo_devices().
 * @param int $now
 * @param string $only I, T, IR or TR: one type of match only, '' for all.
 * @return array
 */
function lmo_grid_m($tour, $slot, array $devices, $now, $only = '') {
    require_once(HTDOCS . '/Common/Lib/Fun_Phases.inc.php');
    $out = ['kind' => 'M', 'slot' => $slot, 'rows' => [], 'locks' => []];
    if (!preg_match('/^(\d{4}-\d{2}-\d{2})\|(\d{2}:\d{2}:\d{2})$/', $slot, $m)) {
        $out['sum'] = lmo_field($out['rows'], $now);
        return $out;
    }
    $date = $m[1];
    $time = $m[2];

    // One row of the core's list is one type of match: I, T, IR or TR.
    $want = function ($type) use ($only) { return $only === '' || $only === $type; };
    $sides = [];
    $rs = !$want('I') ? false : safe_r_sql("SELECT FinEvent AS Ev, FinMatchNo AS MatchNo, FinAthlete AS Who, FinArrowstring AS Arr,
            FinTiebreak AS Tb, FinWinLose AS Win, FinIrmType AS Irm, FinScore AS Score, FinSetScore AS SetScore,
            FSTarget AS Tgt, RIGHT(FSLetter, 1) AS Let, EvMatchMultipleMatches & GrBitPhase AS Multi,
            GrPhase AS Phase, EvMatchMode AS Mode, EvEventName AS EvName,
            EnFirstName AS FamName, EnName AS GivName
        FROM Finals
        INNER JOIN FinSchedule ON FSTournament=FinTournament AND FSEvent=FinEvent AND FSMatchNo=FinMatchNo AND FSTeamEvent=0
        INNER JOIN Grids ON GrMatchNo=FinMatchNo
        INNER JOIN Events ON EvTournament=FinTournament AND EvCode=FinEvent AND EvTeamEvent=0
        LEFT JOIN Entries ON EnId=FinAthlete
        WHERE FinTournament=$tour AND FSScheduledDate='$date' AND FSScheduledTime='$time'");
    while ($rs && ($r = safe_fetch($rs))) {
        $p = getEventArrowsParams($r->Ev, (int)$r->Phase, 0, $tour);
        $r->Ends = (int)$p->ends;
        $r->PerEnd = (int)$p->arrows;
        $r->SoArr = (int)$p->so;
        $r->Name = trim($r->FamName . ' ' . $r->GivName);
        $r->PhaseName = get_text($r->Phase . '_Phase');
        $sides['I|' . $r->Ev . '|' . intdiv((int)$r->MatchNo, 2)][(int)$r->MatchNo] = $r;
    }

    $rs = !$want('T') ? false : safe_r_sql("SELECT TfEvent AS Ev, TfMatchNo AS MatchNo, TfTeam AS Who, TfSubTeam AS SubTeam, TfArrowstring AS Arr,
            TfTiebreak AS Tb, TfWinLose AS Win, TfIrmType AS Irm, TfScore AS Score, TfSetScore AS SetScore,
            FSTarget AS Tgt, RIGHT(FSLetter, 1) AS Let, EvMatchMultipleMatches & GrBitPhase AS Multi,
            GrPhase AS Phase, EvMatchMode AS Mode, EvEventName AS EvName, CoName
        FROM TeamFinals
        INNER JOIN FinSchedule ON FSTournament=TfTournament AND FSEvent=TfEvent AND FSMatchNo=TfMatchNo AND FSTeamEvent=1
        INNER JOIN Grids ON GrMatchNo=TfMatchNo
        INNER JOIN Events ON EvTournament=TfTournament AND EvCode=TfEvent AND EvTeamEvent=1
        LEFT JOIN Countries ON CoId=TfTeam
        WHERE TfTournament=$tour AND FSScheduledDate='$date' AND FSScheduledTime='$time'");
    while ($rs && ($r = safe_fetch($rs))) {
        $p = getEventArrowsParams($r->Ev, (int)$r->Phase, 1, $tour);
        $r->Ends = (int)$p->ends;
        $r->PerEnd = (int)$p->arrows;
        $r->SoArr = (int)$p->so;
        $r->Name = trim($r->CoName . ($r->SubTeam > 0 ? ' ' . ($r->SubTeam + 1) : ''));
        $r->PhaseName = get_text($r->Phase . '_Phase');
        $sides['T|' . $r->Ev . '|' . intdiv((int)$r->MatchNo, 2)][(int)$r->MatchNo] = $r;
    }

    $pool = $only === 'IR' ? ' AND RrMatchTeam=0' : ($only === 'TR' ? ' AND RrMatchTeam=1' : '');
    $rs = ($only !== '' && $pool === '') ? false : safe_r_sql("SELECT RrMatchTeam AS Team, RrMatchEvent AS Ev, RrMatchLevel AS Lev, RrMatchGroup AS Grp,
            RrMatchRound AS Rnd, RrMatchMatchNo AS MatchNo, RrMatchAthlete AS Who, RrMatchSubTeam AS SubTeam,
            RrMatchArrowstring AS Arr, RrMatchTiebreak AS Tb, RrMatchWinLose AS Win, RrMatchIrmType AS Irm,
            RrMatchScore AS Score, RrMatchSetScore AS SetScore, RrMatchTarget AS Tgt, RIGHT(RrMatchTarget, 1) AS Let,
            RrGrArcherWaves AS Multi, RrLevSO AS SoArr,
            RrLevEnds AS Ends, RrLevArrows AS PerEnd, RrLevMatchMode AS Mode, RrLevName, EvEventName AS EvName,
            EnFirstName AS FamName, EnName AS GivName, CoName
        FROM RoundRobinMatches
        INNER JOIN RoundRobinLevel ON RrLevTournament=RrMatchTournament AND RrLevTeam=RrMatchTeam
            AND RrLevEvent=RrMatchEvent AND RrLevLevel=RrMatchLevel
        LEFT JOIN RoundRobinGroup ON RrGrTournament=RrMatchTournament AND RrGrTeam=RrMatchTeam AND RrGrEvent=RrMatchEvent
            AND RrGrLevel=RrMatchLevel AND RrGrGroup=RrMatchGroup
        INNER JOIN Events ON EvTournament=RrMatchTournament AND EvCode=RrMatchEvent AND EvTeamEvent=RrMatchTeam
        LEFT JOIN Entries ON RrMatchTeam=0 AND EnId=RrMatchAthlete
        LEFT JOIN Countries ON RrMatchTeam=1 AND CoId=RrMatchAthlete
        WHERE RrMatchTournament=$tour AND RrMatchScheduledDate='$date' AND RrMatchScheduledTime='$time'$pool");
    while ($rs && ($r = safe_fetch($rs))) {
        $r->Ends = (int)$r->Ends;
        $r->PerEnd = (int)$r->PerEnd;
        $r->SoArr = (int)$r->SoArr;
        $r->Name = $r->Team
            ? trim($r->CoName . ($r->SubTeam > 0 ? ' ' . ($r->SubTeam + 1) : ''))
            : trim($r->FamName . ' ' . $r->GivName);
        $r->PhaseName = trim($r->RrLevName . ' — ' . lmo_text('PoolGroupRound', ['g' => $r->Grp, 'r' => $r->Rnd]));
        $key = 'R|' . $r->Team . '|' . $r->Ev . '|' . $r->Lev . '|' . $r->Grp . '|' . $r->Rnd . '|' . intdiv((int)$r->MatchNo, 2);
        $sides[$key][(int)$r->MatchNo] = $r;
    }

    $devByTarget = [];
    foreach ($devices as $d) {
        if ($d['kind'] === 'M' && $d['slot'] === $slot && $d['tgt'] > 0) $devByTarget[$d['tgt']][] = lmo_device_short($d);
    }

    // Build the matches, then sync the log per kind (refs differ by kind).
    $matches = [];
    $items = ['I' => [], 'T' => [], 'R' => []];
    $refs = ['I' => [], 'T' => [], 'R' => []];
    foreach ($sides as $key => $pair) {
        if (count($pair) !== 2) continue;
        ksort($pair);
        list($a, $b) = array_values($pair);
        if (!$a->Who || !$b->Who) continue;
        $kind = $key[0];
        $ends = (int)$a->Ends;
        $perEnd = (int)$a->PerEnd;
        if ($ends < 1 || $perEnd < 1) continue;
        $ref = $kind === 'R'
            ? implode('|', [$a->Team, $a->Ev, $a->Lev, $a->Grp, $a->Rnd, $a->MatchNo])
            : $a->Ev . '|' . $a->MatchNo;
        $refs[$kind][$ref] = true;
        $es = [];
        $sa = [];
        $sb = [];
        $started = false;
        for ($e = 1; $e <= $ends; $e++) {
            $ca = lmo_chunk($a->Arr, $e, $perEnd);
            $cb = lmo_chunk($b->Arr, $e, $perEnd);
            $sa[] = lmo_chunk_state($ca, $perEnd);
            $sb[] = lmo_chunk_state($cb, $perEnd);
            $full = end($sa) === LMO_FULL && end($sb) === LMO_FULL;
            $any = end($sa) !== LMO_NONE || end($sb) !== LMO_NONE;
            $es[$e] = $full ? LMO_FULL : ($any ? LMO_PART : LMO_NONE);
            if ($full) $items[$kind][$ref][$e] = $ca . $cb;
            if ($any) $started = true;
        }
        // Shoot-off ends come after the regular ones, as the core counts them.
        $soEnds = 0;
        $so = (int)$a->SoArr;
        if ($so > 0) {
            // bytes: one ASCII letter per arrow.
            $soEnds = (int)ceil(max(strlen(rtrim((string)$a->Tb)), strlen(rtrim((string)$b->Tb))) / $so);
        }
        $pa = [];
        $pb = [];
        for ($e = 1; $e <= $ends; $e++) {
            $pa[] = lmo_print(lmo_chunk($a->Arr, $e, $perEnd));
            $pb[] = lmo_print(lmo_chunk($b->Arr, $e, $perEnd));
        }
        for ($e = 1; $e <= $soEnds; $e++) {
            $ca = lmo_chunk($a->Tb, $e, $so);
            $cb = lmo_chunk($b->Tb, $e, $so);
            $sa[] = lmo_chunk_state($ca, $so);
            $sb[] = lmo_chunk_state($cb, $so);
            $pa[] = lmo_print($ca);
            $pb[] = lmo_print($cb);
        }
        $setMode = (int)$a->Mode === 1;
        $matches[] = [
            'pa' => $pa, 'pb' => $pb, 'soEnds' => $soEnds,
            'kind' => $kind, 'ref' => $ref, 'a' => $a, 'b' => $b, 'es' => $es, 'sa' => $sa, 'sb' => $sb,
            'ends' => $ends, 'started' => $started || trim($a->Tb . $b->Tb) !== '',
            'decided' => (int)$a->Win === 1 || (int)$b->Win === 1 || (int)$a->Irm > 0 || (int)$b->Irm > 0,
            'score' => $setMode ? [(int)$a->SetScore, (int)$b->SetScore] : [(int)$a->Score, (int)$b->Score],
            'so' => trim($a->Tb . $b->Tb) !== '',
        ];
    }
    $log = [];
    foreach (['I', 'T', 'R'] as $kind) {
        $log[$kind] = lmo_log_sync($tour, $kind, $items[$kind], $refs[$kind], $now);
    }

    $rows = [];
    $lockKeys = [];
    foreach ($matches as $mt) {
        $done = 0;
        $counting = true;
        $times = [];
        $last = null;
        $changes = 0;
        $modified = [];
        foreach ($mt['es'] as $e => $st) {
            if ($counting && $st === LMO_FULL) $done++; else $counting = false;
            $entry = $log[$mt['kind']][$mt['ref']][$e] ?? null;
            if ($entry) {
                if ($st === LMO_FULL && !$entry['b']) $times[$e] = $entry['f'];
                if (!$entry['b'] || $entry['c']) $last = max((int)$last, (int)$entry['l']);
                $changes += $entry['c'];
                if ($entry['c']) $modified[] = ['l' => '', 'e' => $e, 'at' => $now - $entry['l']];
            }
        }
        // Target name and letters, as the field monitor of the core writes them.
        $ta = ltrim((string)$mt['a']->Tgt, '0');
        $tb = ltrim((string)$mt['b']->Tgt, '0');
        $label = $ta . ($tb !== '' && $tb !== $ta ? '-' . $tb : '');
        $la = (string)$mt['a']->Let;
        $lb = (string)$mt['b']->Let;
        $numeric = $la === '' || is_numeric($la);
        if ((int)$mt['a']->Multi) {
            if ($numeric) {
                $label .= ' AB';
            } elseif ($la === $lb) {
                $label .= ' ' . $la;
                $la = $ta;
                $lb = $tb;
            } else {
                $label .= ' ' . $la . $lb;
            }
        }
        if ($numeric) {
            $la = 'A';
            $lb = 'B';
        }
        $sides = [
            ['l' => $la, 'e' => 1, 'n' => (string)$mt['a']->Name, 'irm' => (int)$mt['a']->Irm, 'st' => implode('', $mt['sa']),
                'arr' => $mt['pa'], 'score' => $mt['score'][0]],
            ['l' => $lb, 'e' => 1, 'n' => (string)$mt['b']->Name, 'irm' => (int)$mt['b']->Irm, 'st' => implode('', $mt['sb']),
                'arr' => $mt['pb'], 'score' => $mt['score'][1]],
        ];
        $tgt = (int)$mt['a']->Tgt;
        // Same keys as GetLockableSessions() of the core.
        $lock = $mt['kind'] === 'R'
            ? implode('|', ['R', $mt['a']->Lev, $mt['a']->Grp, $mt['a']->Rnd, $mt['a']->Ev])
            : implode('|', [$mt['kind'], $mt['a']->Phase, $mt['a']->Ev]);
        $lockKeys[$lock] = (string)$mt['a']->EvName . ' — ' . (string)$mt['a']->PhaseName;
        $rows[] = [
            'label'   => $label !== '' ? $label : (string)$mt['a']->Tgt,
            'soEnds'  => $mt['soEnds'],
            't'       => $tgt,
            'type'    => $mt['kind'],
            'ev'      => (string)$mt['a']->Ev,
            'evName'  => (string)$mt['a']->EvName,
            'phase'   => (string)$mt['a']->PhaseName,
            'na'      => (string)$mt['a']->Name,
            'nb'      => (string)$mt['b']->Name,
            'archers' => $sides,
            'ow'      => [],
            'mod'     => $modified,
            'sa'      => $mt['sa'],
            'sb'      => $mt['sb'],
            'score'   => $mt['score'],
            'so'      => $mt['so'],
            'es'      => array_values($mt['es']),
            'ends'    => $mt['ends'],
            'done'    => $done,
            'decided' => $mt['decided'],
            'started' => $mt['started'],
            'times'   => $times,
            'miss'    => [],
            'age'     => $last ? $now - $last : null,
            'chg'     => $changes,
            'dev'     => $devByTarget[$tgt] ?? [],
            'lk'      => $lock,
        ];
    }
    ksort($lockKeys);
    $out['locks'] = lmo_lock_list($tour, $lockKeys);
    usort($rows, function ($x, $y) { return [$x['t'], $x['ev']] <=> [$y['t'], $y['ev']]; });
    $out['sum'] = lmo_field($rows, $now);
    $out['rows'] = $rows;
    return $out;
}

/**
 * Arrows of one end as the scorecard prints them ("X", "10", "M"…).
 *
 * @param string $chunk Arrow letters of the end, a space for an arrow not shot.
 * @return array One printed value per arrow, '' when not shot.
 */
function lmo_print($chunk) {
    require_once(HTDOCS . '/Common/Lib/ArrTargets.inc.php');
    global $LetterPoint;
    $out = [];
    // bytes: one ASCII letter per arrow.
    for ($i = 0, $n = strlen($chunk); $i < $n; $i++) {
        $l = $chunk[$i];
        $out[] = $l === ' ' ? '' : (string)($LetterPoint[$l]['P'] ?? $l);
    }
    return $out;
}

/**
 * Corrections made from this module that the end no longer holds.
 *
 * In ISK Lite the device is never told of a change made at the desk: it keeps
 * its own value and sends the whole distance of the archer again with every
 * sending, and the core re-imports any end that differs from the database. A
 * correction therefore lasts until the next sending of that archer, unless the
 * scorecard is validated or the session locked.
 *
 * @param int $tour
 * @param int $dist
 * @param array $archers Rows of the grid query (EnId and the arrow strings).
 * @param int $perEnd
 * @return array EnId => [end => time of the correction].
 */
function lmo_edits_replaced($tour, $dist, array $archers, $perEnd) {
    $out = [];
    if (!$archers) return $out;
    $byId = [];
    foreach ($archers as $r) $byId[(int)$r->EnId] = (string)$r->{"QuD{$dist}Arrowstring"};
    $rs = safe_r_sql("SELECT LdEntry, LdEnd, LdArrows, LdAt FROM LmEdit
        WHERE LdTournament=$tour AND LdDistance=$dist AND LdEntry IN (" . implode(',', array_keys($byId)) . ")");
    while ($r = safe_fetch($rs)) {
        $now = lmo_chunk($byId[(int)$r->LdEntry] ?? '', (int)$r->LdEnd, $perEnd);
        // bytes: one ASCII letter per arrow.
        if ($now !== str_pad($r->LdArrows, $perEnd, ' ')) $out[(int)$r->LdEntry][(int)$r->LdEnd] = lmo_time($r->LdAt);
    }
    return $out;
}

/**
 * Detail of one end of one target, for the correction window.
 *
 * @param int $tour
 * @param int $ses
 * @param int $dist
 * @param int $target
 * @param int $end
 * @param int $now
 * @return array
 */
function lmo_end_detail($tour, $ses, $dist, $target, $end, $now) {
    require_once(HTDOCS . '/Common/Lib/ArrTargets.inc.php');
    global $LetterPoint;

    $dist = max(1, min(8, $dist));
    $end = max(1, min(99, $end));
    $rs = safe_r_sql("SELECT EnId, EnFirstName, EnName, EnDivision, EnClass, QuLetter, QuIrmType, QuConfirm,
            QuD{$dist}Arrowstring AS Arr, DiEnds, DiArrows, TarDescr
        FROM Entries
        INNER JOIN Qualifications ON QuId=EnId
        INNER JOIN DistanceInformation ON DiTournament=EnTournament AND DiSession=QuSession AND DiDistance=$dist AND DiType='Q'
        LEFT JOIN TargetFaces ON TfTournament=EnTournament AND TfId=EnTargetFace
        LEFT JOIN Targets ON TarId=TfT{$dist}
        WHERE EnTournament=$tour AND QuSession=$ses AND QuTarget=$target AND EnStatus<=1
        ORDER BY QuLetter");
    $faces = [];
    $archers = [];
    $raw = [];
    $perEnd = 0;
    $ends = 0;
    while ($r = safe_fetch($rs)) {
        $perEnd = (int)$r->DiArrows;
        $ends = (int)$r->DiEnds;
        $descr = (string)$r->TarDescr;
        if (!isset($faces[$descr])) {
            $faces[$descr] = $descr !== '' ? (GetTarget($tour, $descr) ?: []) : (GetTarget($tour) ?: []);
        }
        $chunk = lmo_chunk($r->Arr, $end, $perEnd);
        $raw[(int)$r->EnId] = rtrim($chunk);
        $printed = lmo_print($chunk);
        $archers[] = [
            'id'     => (int)$r->EnId,
            'l'      => (string)$r->QuLetter,
            'n'      => trim($r->EnFirstName . ' ' . $r->EnName),
            'c'      => trim($r->EnDivision . $r->EnClass),
            'irm'    => (int)$r->QuIrmType,
            'arrows' => $printed,
            'total'  => (int)ValutaArrowString($chunk),
            'values' => array_values(array_map('strval', $faces[$descr])),
            'valid'  => ((int)$r->QuConfirm & (1 << $dist)) ? 1 : 0,
        ];
    }

    $devices = [];
    foreach (lmo_devices($tour, $now) as $d) {
        if ($d['kind'] === 'Q' && $d['ses'] === $ses && $d['tgt'] === $target) $devices[] = lmo_device_short($d) + ['app' => $d['app']];
    }

    $edits = [];
    if ($archers) {
        $ids = implode(',', array_map(function ($a) { return $a['id']; }, $archers));
        $rs = safe_r_sql("SELECT LdEntry, LdArrows, LdAt FROM LmEdit
            WHERE LdTournament=$tour AND LdDistance=$dist AND LdEnd=$end AND LdEntry IN ($ids)");
        while ($r = safe_fetch($rs)) $edits[(int)$r->LdEntry] = ['arrows' => $r->LdArrows, 'at' => lmo_time($r->LdAt)];
        foreach ($archers as &$a) {
            if (!isset($edits[$a['id']])) continue;
            $a['edit'] = date('H:i', $edits[$a['id']]['at']);
            $a['replaced'] = $raw[$a['id']] !== $edits[$a['id']]['arrows'] ? 1 : 0;
        }
        unset($a);
    }

    $locked = isset(lmo_locked_keys($tour)["Q|$ses|$dist"]);
    $label = (string)$target;
    $rs = safe_r_sql("SELECT ToCategory FROM Tournament WHERE ToId=$tour");
    if (($r = safe_fetch($rs)) && ((int)$r->ToCategory & 12) && $ends > 0) $label = CheckBisTargets($target, $ends) . " ($target)";
    $canEdit = hasFullACL(AclQualification, '', AclReadWrite) && !IsBlocked(BIT_BLOCK_QUAL);

    return [
        'ses' => $ses, 'dist' => $dist, 'target' => $target, 'end' => $end, 'ends' => $ends, 'perEnd' => $perEnd,
        'base' => ($end - 1) * $perEnd, 'archers' => $archers, 'devices' => $devices,
        'locked' => $locked ? 1 : 0, 'canEdit' => $canEdit ? 1 : 0,
        'label' => $label,
    ];
}

/**
 * Remember a correction just made from the correction window: what the end of
 * that archer holds now, read back from the database (never from the browser).
 *
 * @param int $tour
 * @param int $entry
 * @param int $dist
 * @param int $end
 * @param int $now
 * @return bool False when the archer is not in the open competition.
 */
function lmo_record_edit($tour, $entry, $dist, $end, $now) {
    $dist = max(1, min(8, $dist));
    $rs = safe_r_sql("SELECT QuD{$dist}Arrowstring AS Arr, DiArrows
        FROM Entries
        INNER JOIN Qualifications ON QuId=EnId
        INNER JOIN DistanceInformation ON DiTournament=EnTournament AND DiSession=QuSession AND DiDistance=$dist AND DiType='Q'
        WHERE EnId=$entry AND EnTournament=$tour");
    if (!($r = safe_fetch($rs)) || $end < 1 || $end > 99) return false;
    $arrows = rtrim(lmo_chunk($r->Arr, $end, (int)$r->DiArrows));
    safe_w_sql("REPLACE INTO LmEdit (LdTournament, LdEntry, LdDistance, LdEnd, LdArrows, LdAt)
        VALUES ($tour, $entry, $dist, $end, " . StrSafe_DB($arrows) . ", '" . date('Y-m-d H:i:s', $now) . "')");
    return true;
}

/**
 * Validate or unvalidate the scorecard of qualification archers for one
 * distance: the bit of the distance in QuConfirm, as the core's barcode check
 * of a scorecard sets it. readJsonData() of ISK-NG turns down any sending for a
 * validated scorecard, whatever the app: it is the only lock the core has
 * below a whole session. Changing an arrow of the scorecard drops it (core).
 *
 * Qualification only: validating a match decides it, which is not a lock.
 *
 * @param int $tour
 * @param int[] $ids EnId of the archers.
 * @param int $dist
 * @param bool $on
 * @return int[] EnId => 1 validated, 0 not, for the archers of the competition.
 */
function lmo_validate($tour, array $ids, $dist, $on) {
    $dist = max(1, min(8, (int)$dist));
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) return [];
    $bit = 1 << $dist;
    $list = implode(',', $ids);
    // Qualifications has no competition column: the join on Entries keeps the
    // update inside the open competition.
    safe_w_sql("UPDATE Qualifications INNER JOIN Entries ON EnId=QuId
        SET QuConfirm = " . ($on ? "QuConfirm | $bit" : "QuConfirm & ~$bit") . "
        WHERE EnTournament=$tour AND QuId IN ($list)");
    $out = [];
    $rs = safe_r_sql("SELECT QuId, QuConfirm FROM Qualifications INNER JOIN Entries ON EnId=QuId
        WHERE EnTournament=$tour AND QuId IN ($list)");
    while ($r = safe_fetch($rs)) $out[(int)$r->QuId] = ((int)$r->QuConfirm & $bit) ? 1 : 0;
    return $out;
}
