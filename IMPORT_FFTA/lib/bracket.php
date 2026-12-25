<?php
/**
 * From the archers of a file to the events and their matches.
 *
 * The TXT says neither which categories shot together nor where each match stood in the bracket;
 * Result'Arc does not even write the opponents. All of it is worked out here:
 *
 * - categories linked by a match, or whose ranks only make 1, 2, 3… once put together, are one event;
 * - without opponents, the bracket is the one of the ranks (1 against the last…), kept only when
 *   every match of the file finds its place in it, one winner and one loser each time, the winners
 *   going on and the losers stopping. No bracket, or two possible ones: the matches are left out and
 *   reported, never guessed.
 *
 * Archers are designated by their position in the list of rows.
 */

/** Largest number of brackets tried for one event. */
const IFA_TRIES = 4000;

/**
 * Seeds of a bracket in the order of ianseo's match numbers: 1, 8, 5, 4, 3, 6, 7, 2 for 8 archers.
 *
 * @param int $n Power of 2.
 * @return array
 */
function ifa_seeds($n) {
    $s = [1, 2];
    while (count($s) < $n) {
        $sum = 2 * count($s) + 1;
        $next = [];
        foreach ($s as $j => $a) {
            $next[] = $j % 2 ? $sum - $a : $a;
            $next[] = $j % 2 ? $a : $sum - $a;
        }
        $s = $next;
    }
    return $s;
}

/**
 * Are these ranks those of one ranking: 1, 2, 3…, equal ranks allowed, scores going down?
 *
 * @param array $rows
 * @param array $idx Archers.
 * @return int 0 when they are, the first missing rank when one is missing, -1 when they cannot be.
 */
function ifa_gap($rows, $idx) {
    usort($idx, function ($a, $b) use ($rows) {
        return $rows[$a]['rank'] - $rows[$b]['rank'] ?: $rows[$b]['score'] - $rows[$a]['score'];
    });
    $prev = null;
    foreach ($idx as $i => $x) {
        $r = $rows[$x];
        if ($prev !== null && $r['score'] > $prev['score']) return -1;
        if ($r['rank'] !== $i + 1 && !($prev !== null && $r['rank'] === $prev['rank'] && $r['score'] === $prev['score'])) return $r['rank'] > $i + 1 ? $i + 1 : -1;
        $prev = $r;
    }
    return 0;
}

/**
 * Sets of categories which, added to one, give a complete ranking.
 *
 * @param array $rows
 * @param array $atoms Key => archers.
 * @param array $set Keys gathered so far.
 * @param array $found Gets the complete sets.
 * @param int $budget Number of tries left.
 */
function ifa_covers($rows, $atoms, $set, &$found, &$budget) {
    if (--$budget < 0 || count($set) > 8) return;
    $all = [];
    foreach ($set as $k) $all = array_merge($all, $atoms[$k]);
    $gap = ifa_gap($rows, $all);
    if ($gap < 0) return;
    if ($gap === 0) {
        sort($set);
        $found[implode("\n", $set)] = $set;
        return;
    }
    foreach ($atoms as $k => $idx) {
        if (in_array($k, $set, true)) continue;
        foreach ($idx as $x) {
            // The missing rank, or a draw at the rank before it.
            if ($rows[$x]['rank'] === $gap || ($gap > 1 && $rows[$x]['rank'] < $gap && ifa_same_rank($rows, $all, $x))) {
                ifa_covers($rows, $atoms, array_merge($set, [$k]), $found, $budget);
                break;
            }
        }
    }
}

/** Does an archer of the list hold the same rank as this one, with the same score? */
function ifa_same_rank($rows, $all, $x) {
    foreach ($all as $y) if ($rows[$y]['rank'] === $rows[$x]['rank']) return $rows[$y]['score'] === $rows[$x]['score'];
    return false;
}

/**
 * Opponents named by the file, or by the backup.
 *
 * @param array $rows
 * @return array [round, archer, archer] list
 */
function ifa_known_pairs($rows) {
    $by = $out = $done = $known = [];
    foreach ($rows as $x => $r) {
        $known[$r['lic']] = true;
        foreach ($r['duels'] as $i => $d) if ($d['o'] !== '') $by[$i][ifa_foreign($r['lic']) ? '*' : $r['lic']][] = $x;
    }
    // A foreign archer is 999999 on their line, and may have a number of their own on the opponent's.
    $abroad = function ($lic) use ($known) {
        return ifa_foreign($lic) || !isset($known[$lic]);
    };
    foreach ($rows as $x => $r) {
        foreach ($r['duels'] as $i => $d) {
            if (isset($done[$i][$x])) continue;
            $y = $d['with'] ?? null;
            if ($y === null && $d['o'] !== '') {
                $c = [];
                foreach ($by[$i][$abroad($d['o']) ? '*' : $d['o']] ?? [] as $z) {
                    $back = $rows[$z]['duels'][$i]['o'];
                    $me = $back === $r['lic'] || ($abroad($back) && ifa_foreign($r['lic']));
                    if ($z !== $x && $me && !isset($done[$i][$z])) $c[] = $z;
                }
                if (count($c) > 1) {
                    $c = array_values(array_filter($c, function ($z) use ($rows, $r) {
                        return $rows[$z]['bow'] === $r['bow'];
                    }));
                }
                if (count($c) === 1) $y = $c[0];
            }
            if ($y === null || !isset($rows[$y]['duels'][$i])) continue;
            $done[$i][$x] = $done[$i][$y] = true;
            $out[] = [$i, $x, $y];
        }
    }
    return $out;
}

/**
 * Who won a match: what happened next first, then the places, the scores, the shoot-off.
 *
 * @param array $a Row.
 * @param array $b Row.
 * @param int $i Round.
 * @return int 1 when it is $a, -1 when it is $b, 0 when nothing tells.
 */
function ifa_winner($a, $b, $i) {
    if ($i === 4) {
        foreach ([6 => 1, 5 => -1] as $j => $w) {
            if (isset($a['duels'][$j]) !== isset($b['duels'][$j])) return isset($a['duels'][$j]) ? $w : -$w;
        }
    } elseif ($i < 4) {
        foreach (range($i + 1, 6) as $j) {
            if (isset($a['duels'][$j]) !== isset($b['duels'][$j])) return isset($a['duels'][$j]) ? 1 : -1;
        }
    }
    if ($a['final'] && $b['final'] && $a['final'] !== $b['final']) return $a['final'] < $b['final'] ? 1 : -1;
    list($x, $y) = [$a['duels'][$i], $b['duels'][$i]];
    if ($x['s'] !== $y['s']) return $x['s'] > $y['s'] ? 1 : -1;
    return ifa_arrows_sum($x['t']) <=> ifa_arrows_sum($y['t']);
}

/** Value of a shoot-off as written in the file, comparable: "10+" beats "10". */
function ifa_arrows_sum($t) {
    $n = 0;
    foreach (preg_split('/[^0-9XM+*]+/i', $t, -1, PREG_SPLIT_NO_EMPTY) as $v) {
        $n += stripos($v, 'x') === 0 ? 100 : intval($v) * 10; // bytes: position in ASCII text
        if (preg_match('/[+*]$/', $v)) $n++;
    }
    return $n;
}

/**
 * Bracket of an event whose opponents are unknown.
 *
 * @param array $rows
 * @param array $idx Archers of the event.
 * @return array|null [round, archer, archer] list, null when no bracket or several fit.
 */
function ifa_solve($rows, $idx) {
    usort($idx, function ($a, $b) use ($rows) {
        return $rows[$a]['rank'] - $rows[$b]['rank'] ?: $a - $b;
    });
    $first = 9;
    $last = $total = 0;
    $in = [];
    foreach ($idx as $p => $x) {
        foreach (array_keys($rows[$x]['duels']) as $i) $first = min($first, $i);
        if ($rows[$x]['duels']) {
            $in[$x] = true;
            $last = $p;
            $total += count($rows[$x]['duels']);
        }
    }
    if (!$in) return [];
    if ($first > 4) {
        // Finals only: the two of a same match.
        $out = [];
        foreach ([5, 6] as $i) {
            $two = [];
            foreach (array_keys($in) as $x) if (isset($rows[$x]['duels'][$i])) $two[] = $x;
            if (!$two) continue;
            if (count($two) !== 2 || $rows[$two[0]]['duels'][$i]['t'] === $rows[$two[1]]['duels'][$i]['t']) return null;
            $out[] = [$i, $two[0], $two[1]];
        }
        return $out;
    }
    $size = 64 >> $first;
    $list = array_slice($idx, 0, $last + 1);
    $absent = array_values(array_filter($list, function ($x) use ($in) {
        return !isset($in[$x]);
    }));

    // An archer who shot no match had either left before the draw, and the next ones moved up, or
    // kept their place, and the opponent went through.
    $cases = [];
    $n = count($absent);
    if ($n <= 6) for ($m = 0; $m < 1 << $n; $m++) $cases[] = $m;
    else $cases = [0, -1];
    $order = ifa_seeds($size);
    $best = [];
    $low = 99;
    $tries = IFA_TRIES;
    foreach ($cases as $m) {
        $kept = array_values(array_filter($list, function ($x) use ($absent, $in, $m) {
            return isset($in[$x]) || ($m < 0 || $m >> array_search($x, $absent, true) & 1);
        }));
        if (count($kept) > $size) continue;
        foreach (ifa_orders($rows, $kept, $tries) as $try) {
            $slots = [];
            foreach ($order as $s) $slots[] = $try[$s - 1] ?? null;
            $res = ifa_play($rows, $slots, $first, $total);
            if ($res === null || $res[1] > $low) continue;
            if ($res[1] < $low) $best = [];
            $low = $res[1];
            $key = [];
            foreach ($res[0] as $p) $key[] = $p[0] . ':' . min($p[1], $p[2]) . '-' . max($p[1], $p[2]);
            sort($key);
            $best[implode(' ', $key)] = $res[0];
        }
    }
    return count($best) === 1 ? reset($best) : null;
}

/**
 * Every order of the archers when some share a rank.
 *
 * @param array $rows
 * @param array $list Archers by rank.
 * @param int $tries Number of orders still allowed.
 * @return array
 */
function ifa_orders($rows, $list, &$tries) {
    $out = [[]];
    $n = count($list);
    for ($p = 0; $p < $n; $p = $q) {
        for ($q = $p; $q < $n && $rows[$list[$q]]['rank'] === $rows[$list[$p]]['rank'];) $q++;
        $perms = ifa_permutations(array_slice($list, $p, min(6, $q - $p)));
        $rest = array_slice($list, $p + min(6, $q - $p), max(0, $q - $p - 6));
        $next = [];
        foreach ($out as $o) foreach ($perms as $perm) if (count($next) < $tries) $next[] = array_merge($o, $perm, $rest);
        $out = $next;
    }
    $tries = max(1, $tries - count($out));
    return $out;
}

/** Every order of a few archers. */
function ifa_permutations($a) {
    if (count($a) < 2) return [$a];
    $out = [];
    foreach ($a as $k => $x) {
        $rest = $a;
        unset($rest[$k]);
        foreach (ifa_permutations(array_values($rest)) as $p) $out[] = array_merge([$x], $p);
    }
    return $out;
}

/**
 * Run a bracket and check it against the file.
 *
 * @param array $rows
 * @param array $slots Archer or null at each place of the first round.
 * @param int $first First round.
 * @param int $total Number of match results to explain.
 * @return array|null [matches, oddities], null when it contradicts the file.
 */
function ifa_play($rows, $slots, $first, $total) {
    $out = [];
    $odd = $seen = 0;
    $lost = [null, null];
    for ($i = $first; $i <= 4; $i++) {
        $next = $lost = [];
        for ($k = 0, $n = count($slots); $k < $n; $k += 2) {
            list($a, $b) = [$slots[$k], $slots[$k + 1]];
            $da = $a === null ? null : ($rows[$a]['duels'][$i] ?? null);
            $db = $b === null ? null : ($rows[$b]['duels'][$i] ?? null);
            if ($da && $db) {
                if ($da['t'] === $db['t']) return null;
                $w = $da['t'] === '1';
                if ($w ? $da['s'] < $db['s'] : $db['s'] < $da['s']) $odd++;
                $out[] = [$i, $a, $b];
                $seen += 2;
                $next[] = $w ? $a : $b;
                $lost[] = $w ? $b : $a;
            } elseif ($da || $db) {
                // Through without an opponent: written as a match won.
                if (($da ?: $db)['t'] !== '1') return null;
                if ($a !== null && $b !== null) $odd++;
                $seen++;
                $next[] = $da ? $a : $b;
                $lost[] = null;
            } elseif ($a !== null && $b !== null) {
                // Neither shot: only possible when one of them is out for good.
                $later = array_values(array_filter([$a, $b], function ($x) use ($rows, $i) {
                    return max(array_keys($rows[$x]['duels']) ?: [-1]) > $i;
                }));
                if (count($later) !== 1) return null;
                $odd++;
                $next[] = $later[0];
                $lost[] = null;
            } else {
                $next[] = $a ?? $b;
                $lost[] = null;
            }
        }
        if ($i < 4) foreach ($lost as $x) if ($x !== null && max(array_keys($rows[$x]['duels'])) > $i) return null;
        $slots = $next;
    }
    foreach ([[6, $slots], [5, $lost]] as list($i, $p)) {
        $d = [];
        foreach ($p as $x) if ($x !== null && isset($rows[$x]['duels'][$i])) $d[] = $x;
        $seen += count($d);
        if (count($d) === 2) {
            if ($rows[$d[0]]['duels'][$i]['t'] === $rows[$d[1]]['duels'][$i]['t']) return null;
            $w = $rows[$d[0]]['duels'][$i]['t'] === '1' ? 0 : 1;
            if ($rows[$d[$w]]['duels'][$i]['s'] < $rows[$d[1 - $w]]['duels'][$i]['s']) $odd++;
            if ($rows[$d[0]]['final'] && $rows[$d[1]]['final'] && $rows[$d[$w]]['final'] > $rows[$d[1 - $w]]['final']) return null;
            $out[] = [$i, $d[0], $d[1]];
        } elseif ($d && $rows[$d[0]]['duels'][$i]['t'] !== '1') return null;
    }
    return $seen === $total ? [$out, $odd] : null;
}

/**
 * Give each match its ianseo numbers, from the final down to the first round.
 *
 * @param array $rows
 * @param array $idx Archers of the event.
 * @param array $pairs [round, archer, archer] list.
 * @return array ['first' => first round, 'slots' => match number => archer, 'byes' => match number => archer, 'lost' => matches without a place]
 */
function ifa_place($rows, $idx, $pairs) {
    usort($idx, function ($a, $b) use ($rows) {
        return ($rows[$a]['rank'] ?: 9999) - ($rows[$b]['rank'] ?: 9999) ?: $a - $b;
    });
    $first = min(array_merge([4], array_column($pairs, 0)));
    $playing = [];
    foreach ($pairs as $p) $playing[$p[1]] = $playing[$p[2]] = true;
    $seed = array_flip(array_values(array_filter($idx, function ($x) use ($playing) {
        return isset($playing[$x]);
    })));
    // Place of each archer in the first round, 0 to size - 1: absent when the ranks do not make the bracket.
    $size = 64 >> $first;
    $at = array_flip(ifa_seeds($size));
    $home = [];
    foreach ($seed as $x => $s) $home[$x] = $at[$s + 1] ?? null;
    $side = function ($a, $b, $span) use ($home, $seed) {
        // True when $a goes to the upper half of this part of the bracket.
        if ($home[$a] !== null && $home[$b] !== null) {
            $x = intdiv($home[$a], $span) % 2;
            if ($x !== intdiv($home[$b], $span) % 2) return $x === 0;
        }
        return $seed[$a] < $seed[$b];
    };

    $by = $slots = $byes = [];
    foreach ($pairs as $p) $by[$p[0]][] = [$p[1], $p[2]];
    $lost = 0;
    foreach ($by[6] ?? [] as $n => $p) {
        if ($n) {
            $lost++;
            continue;
        }
        $up = $side($p[0], $p[1], $size / 2);
        $slots[0] = $up ? $p[0] : $p[1];
        $slots[1] = $up ? $p[1] : $p[0];
    }
    for ($i = 4; $i >= $first; $i--) {
        $n = 64 >> $i;
        $where = array_flip(array_filter($slots, function ($m) use ($n) {
            return $n === 4 ? $m < 2 : $m >= $n / 2 && $m < $n;
        }, ARRAY_FILTER_USE_KEY));
        $floating = [];
        $put = function ($p, $m) use (&$slots, $side, $size, $n) {
            $up = $side($p[0], $p[1], $size / $n);
            $slots[$m] = $up ? $p[0] : $p[1];
            $slots[$m + 1] = $up ? $p[1] : $p[0];
        };
        foreach ($by[$i] ?? [] as $p) {
            $w = ifa_winner($rows[$p[0]], $rows[$p[1]], $i) < 0 ? $p[1] : $p[0];
            $up = $where[$w] ?? null;
            if ($up === null) $floating[] = [$p, $w];
            else $put($p, $n === 4 ? 4 + 2 * $up : 2 * $up);
        }
        foreach ($floating as list($p, $w)) {
            // No next round to hang it on: its place by the ranks, else the first one free.
            $free = [];
            for ($m = $n; $m < 2 * $n; $m += 2) if (!isset($slots[$m]) && !isset($slots[$n === 4 ? $m / 2 - 2 : $m / 2])) $free[] = $m;
            if (!$free) {
                $lost++;
                continue;
            }
            $want = $home[$w] === null ? -1 : $n + 2 * intdiv($home[$w], 2 * $size / $n);
            $put($p, in_array($want, $free, true) ? $want : $free[0]);
        }
        // Archers of the next round who did not shoot this one: through without an opponent.
        foreach ($where as $x => $up) {
            $m = $n === 4 ? 4 + 2 * $up : 2 * $up;
            if (isset($slots[$m]) || isset($slots[$m + 1])) continue;
            $m += $home[$x] === null ? 0 : intdiv($home[$x], $size / $n) % 2;
            $slots[$m] = $x;
            $byes[$m] = $x;
        }
    }
    foreach ($by[5] ?? [] as $n => $p) {
        if ($n) {
            $lost++;
            continue;
        }
        $half = array_search($p[0], array_intersect_key($slots, [4 => 1, 5 => 1, 6 => 1, 7 => 1]), true);
        $up = $half === false ? $side($p[0], $p[1], $size / 2) : $half < 6;
        $slots[2] = $up ? $p[0] : $p[1];
        $slots[3] = $up ? $p[1] : $p[0];
    }
    // Finalists whose opponent did not come: the result of the match is written for them only.
    foreach ([4 => [0, 2], 6 => [1, 3]] as $m => list($up, $down)) {
        if (!isset($slots[$m]) && !isset($slots[$m + 1])) continue;
        list($a, $b) = [$slots[$m] ?? null, $slots[$m + 1] ?? null];
        foreach ([[6, $up], [5, $down]] as list($i, $to)) {
            foreach ([$a, $b] as $x) {
                if ($x === null || isset($slots[$to]) || !isset($rows[$x]['duels'][$i]) || in_array($x, [$slots[$to ^ 1] ?? null], true)) continue;
                $slots[$to] = $x;
                $byes[$to] = $x;
            }
        }
    }
    ksort($slots);
    return ['first' => $first, 'slots' => $slots, 'byes' => $byes, 'lost' => $lost];
}

/**
 * Events of a competition: which categories, which matches, at which place.
 *
 * @param array $c Competition (lib/model.php).
 * @return array List of ['cats' => keys of ifa_cat(), 'idx' => archers, 'pairs' => matches, 'place' => ifa_place() or null, 'refused' => match results left out]
 */
function ifa_events($c) {
    $rows = $c['rows'];
    $cats = $cat = $loose = [];
    foreach ($rows as $x => $r) {
        if ($r['out']) continue;
        $cat[$x] = ifa_cat($c['disc'], $r);
        // Counted, but without a rank: in the event of their category, whatever the ranks say.
        if ($r['rank'] < 1 && !$r['duels']) $loose[$cat[$x]][] = $x;
        else $cats[$cat[$x]][] = $x;
    }
    $pairs = array_values(array_filter(ifa_known_pairs($rows), function ($p) use ($cat) {
        return isset($cat[$p[1]], $cat[$p[2]]);
    }));

    // Categories linked by a match.
    $root = array_combine(array_keys($cats), array_keys($cats)) ?: [];
    $find = function ($k) use (&$root) {
        while ($root[$k] !== $k) $k = $root[$k];
        return $k;
    };
    foreach ($pairs as $p) $root[$find($cat[$p[1]])] = $find($cat[$p[2]]);
    $atoms = $linked = [];
    foreach ($cats as $k => $idx) $atoms[$find($k)] = array_merge($atoms[$find($k)] ?? [], $idx);
    foreach ($pairs as $p) $linked[$find($cat[$p[1]])] = true;

    // Categories whose ranks are only complete together. Those already complete are used last.
    $sets = $alone = $broken = [];
    foreach ($atoms as $k => $idx) {
        if (ifa_gap($rows, $idx) === 0) $alone[$k] = $idx;
        else $broken[$k] = $idx;
    }
    uasort($broken, function ($a, $b) {
        return count($b) - count($a);
    });
    $guess = !$pairs && $c['flags'];
    while ($broken) {
        $k = array_key_first($broken);
        $best = null;
        foreach ([$broken, $broken + $alone] as $pool) {
            $found = [];
            $budget = 3000;
            ifa_covers($rows, $pool, [$k], $found, $budget);
            uasort($found, function ($a, $b) use ($atoms, $rows, $alone) {
                return ifa_mix($a, $atoms, $rows, $alone) - ifa_mix($b, $atoms, $rows, $alone);
            });
            foreach ($found as $set) {
                $all = array_merge(...array_values(array_intersect_key($atoms, array_flip($set))));
                if ($best === null) $best = $set;
                if (!$guess || ifa_solve($rows, $all) !== null) {
                    $best = $set;
                    break 2;
                }
            }
            if ($best !== null) break;
        }
        $best = $best ?? [$k];
        $sets[] = $best;
        foreach ($best as $b) unset($broken[$b], $alone[$b]);
    }
    foreach ($alone as $k => $idx) $sets[] = [$k];
    $solved = $guess ? ifa_solve_all($rows, $atoms, $sets) : [];

    $events = [];
    foreach ($sets as $n => $set) {
        $e = ['cats' => [], 'idx' => [], 'pairs' => [], 'place' => null, 'refused' => 0];
        foreach ($set as $k) $e['idx'] = array_merge($e['idx'], $atoms[$k]);
        $total = 0;
        foreach ($e['idx'] as $x) {
            $e['cats'][$cat[$x]] = $cat[$x];
            $total += count($rows[$x]['duels']);
        }
        foreach (array_keys($e['cats']) as $k) {
            $e['idx'] = array_merge($e['idx'], $loose[$k] ?? []);
            unset($loose[$k]);
        }
        $e['cats'] = array_values($e['cats']);
        sort($e['cats']);
        if ($guess) $e['pairs'] = $solved[$n] ?? [];
        else foreach ($pairs as $p) if (in_array($p[1], $e['idx'], true)) $e['pairs'][] = $p;
        $e['refused'] = $total;
        if ($e['pairs']) {
            $e['place'] = ifa_place(ifa_reseed($rows, $e['idx']), $e['idx'], $e['pairs']);
            // A match won without an opponent has its place too: only the results without one are left out.
            foreach ($e['place']['slots'] as $m => $x) {
                $i = $m < 2 ? 6 : ($m < 4 ? 5 : 6 - intval(floor(log($m, 2) + 1e-9)));
                if (isset($rows[$x]['duels'][$i])) $e['refused']--;
            }
        }
        $events[] = $e;
    }
    foreach ($loose as $k => $idx) $events[] = ['cats' => [(string)$k], 'idx' => $idx, 'pairs' => [], 'place' => null, 'refused' => 0];
    usort($events, function ($a, $b) {
        return strcmp($a['cats'][0], $b['cats'][0]);
    });
    return $events;
}

/**
 * Rows to seed a bracket with: their ranks, or the order of the scores when the event puts
 * together categories ranked apart.
 *
 * @param array $rows
 * @param array $idx Archers of the event.
 * @return array
 */
function ifa_reseed($rows, $idx) {
    if (ifa_gap($rows, $idx) === 0) return $rows;
    $value = [];
    foreach ($idx as $x) $value[$x] = $rows[$x]['score'] * 1000000 + $rows[$x]['golds'] * 1000 + $rows[$x]['xnines'];
    foreach ($idx as $x) {
        $rows[$x]['rank'] = 1;
        foreach ($value as $v) if ($v > $value[$x]) $rows[$x]['rank']++;
        $rows[$x]['final'] = 0;
    }
    return $rows;
}

/**
 * Brackets of every group of categories. Groups with matches but no bracket of their own are then
 * tried two by two, three by three, men and women apart first: categories ranked apart sometimes
 * shot their matches together.
 *
 * @param array $rows
 * @param array $atoms Key => archers.
 * @param array $sets Groups of keys; merged groups replace theirs.
 * @return array Position of the group => matches.
 */
function ifa_solve_all($rows, $atoms, &$sets) {
    $out = $left = $idx = [];
    foreach ($sets as $n => $set) {
        $idx[$n] = array_merge(...array_values(array_intersect_key($atoms, array_flip($set))));
        $matches = ifa_gap($rows, $idx[$n]) === 0 ? ifa_solve($rows, $idx[$n]) : null;
        if ($matches) $out[$n] = $matches;
        elseif (array_filter(array_column(array_intersect_key($rows, array_flip($idx[$n])), 'duels'))) $left[] = $n;
    }
    foreach ([[2, 1], [3, 1], [2, 2], [3, 2]] as list($size, $sexes)) {
        $fits = [];
        foreach (count($left) <= 14 ? ifa_choose($left, $size) : [] as $try) {
            $bows = $sex = [];
            foreach ($try as $n) {
                $bows[$rows[$idx[$n][0]]['bow']] = 1;
                $sex[$rows[$idx[$n][0]]['sex']] = 1;
            }
            if (count($bows) > 1 || count($sex) > $sexes) continue;
            $all = array_merge(...array_map(function ($n) use ($idx) {
                return $idx[$n];
            }, $try));
            $matches = ifa_solve(ifa_reseed($rows, $all), $all);
            // Four archers at most: from the quarter-finals on, two brackets made by the scores can
            // both fit the results, and the wrong one would not show.
            if ($matches && min(array_column($matches, 0)) >= 4) $fits[] = [$try, $matches];
        }
        // A group that fits in two ways is left alone.
        $uses = array_count_values(array_merge([], ...array_column($fits, 0)));
        foreach ($fits as list($try, $matches)) {
            if (max(array_intersect_key($uses, array_flip($try))) > 1) continue;
            $to = $try[0];
            foreach (array_slice($try, 1) as $n) {
                $sets[$to] = array_merge($sets[$to], $sets[$n]);
                unset($sets[$n]);
            }
            $out[$to] = $matches;
            $left = array_values(array_diff($left, $try));
        }
    }
    return $out;
}

/** Every choice of $n values of a list. */
function ifa_choose($list, $n) {
    if ($n === 0) return [[]];
    $out = [];
    foreach ($list as $k => $x) foreach (ifa_choose(array_slice($list, $k + 1), $n - 1) as $rest) $out[] = array_merge([$x], $rest);
    return $out;
}

/** How unlikely a group of categories is: several bows, then several sexes, then categories complete without it. */
function ifa_mix($set, $atoms, $rows, $alone) {
    $bows = $sexes = [];
    foreach ($set as $k) {
        $bows[$rows[$atoms[$k][0]]['bow']] = 1;
        $sexes[$rows[$atoms[$k][0]]['sex']] = 1;
    }
    return 100 * count($bows) + 30 * count($sexes) + 10 * count(array_intersect_key($alone, array_flip($set))) + count($set);
}
