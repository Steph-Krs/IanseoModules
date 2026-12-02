<?php
/**
 * The live page's engine: what moves the simulated competitors.
 *
 * Nothing in ianseo tells a module that a score has arrived (ISK-Lite, manual
 * entry), and menu.php may write nothing, so the simulated competitors move,
 * and the winners of the duels go on to the next round, only when a page of the
 * module calls trn_live_tick(): the live page does every few seconds, the
 * dashboard on each opening. The coach is told to keep the live page open.
 *
 * Next round: the core's evaluation of a match does not put the winner in the
 * next match; its entry screens do (Final/Individual/WriteScore_Bra.php), ISK
 * never. In every training, with or without simulated competitors, the winner
 * of each decided match is moved on here, and the byes of later rounds given.
 *
 * Qualification: lib/ghosts.php, at the pace of the real archer of the session
 * who has shot the most arrows.
 *
 * Duels: in every launched bracket, a match with a simulated side gets arrows
 * drawn once for that side (TrainingSimDuels):
 *   - a fictitious competitor shoots at its duel level;
 *   - a World Archery athlete or team shoots real arrows (lib/wa.php);
 *   - a team whose members are all fictitious shoots at their average level.
 * They are written through the core's own UpdateArrowString(), which totals the
 * match, decides it and moves the winner on (EvaluateMatch), exactly as a scorer
 * entering the arrows would. Against a real archer, the simulated side shows as
 * many arrows as its opponent has entered; between two simulated sides, the
 * match follows the real match of the same phase that has gone furthest, and is
 * played at once when no real archer is left in that phase. A shoot-off between
 * two simulated sides is settled the same way; against a real archer, an equal
 * arrow is left to the coach (closest to the centre, in the core's screen).
 */

/**
 * Load the core functions the matches need.
 */
function trn_live_require() {
    require_once 'Common/Lib/ArrTargets.inc.php';
    require_once 'Common/Lib/Fun_Phases.inc.php';
    require_once 'Common/Lib/Fun_Modules.php';
    require_once 'Final/Fun_ChangePhase.inc.php';
    require_once 'Final/Fun_MatchTotal.inc.php';
}

/**
 * Move every simulated competitor of the open competition.
 *
 * @param int $tourId Must be the open competition.
 * @param array|null $duelsNow ['team', 'event', 'phase']: the matches between two simulated sides of that round played to the end now.
 * @return array ['qual' => competitors moved, 'duels' => arrows written, 'busy' => another tick was running]
 */
function trn_live_tick($tourId, $duelsNow = null) {
    $tourId = intval($tourId);
    $out = ['qual' => 0, 'duels' => 0, 'busy' => false];
    $run = trn_run($tourId);
    if (!$run) return $out;
    $ghosts = (bool)safe_fetch(safe_r_sql("SELECT GhEntry FROM TrainingGhosts WHERE GhTournament = $tourId LIMIT 1"));

    // Two browsers on the live page must not write the same arrows twice.
    $lock = 'trn_live_' . $tourId;
    // A click of the coach waits for a tick under way elsewhere (a phone, another screen); the regular ticks do not.
    $got = safe_fetch(safe_r_sql("SELECT GET_LOCK(" . StrSafe_DB($lock) . ", " . ($duelsNow ? 15 : 0) . ") AS L"));
    if (!$got || intval($got->L) !== 1) {
        $out['busy'] = true;
        return $out;
    }
    if ($ghosts && !intval($run->RnQualSim)) {
        $out['qual'] = trn_ghost_qual_tick($tourId, intval($run->RnRevealAll) === 1);
    }
    trn_live_require();
    foreach (trn_duel_events($tourId) as $ev) {
        if (intval($ev->EvElimType) !== 0) continue;
        $now = $duelsNow && intval($duelsNow['team']) === intval($ev->EvTeamEvent) && (string)$duelsNow['event'] === (string)$ev->EvCode ? intval($duelsNow['phase']) : null;
        $out['duels'] += trn_live_event($tourId, intval($ev->EvTeamEvent), (string)$ev->EvCode, $now);
    }
    safe_r_sql("SELECT RELEASE_LOCK(" . StrSafe_DB($lock) . ")");
    return $out;
}

/**
 * Who is simulated in the brackets of an event: individual EnIds, or team CoIds,
 * with what drives their arrows.
 *
 * @param int $tourId
 * @param int $team
 * @return array id => ['kind' => 'level'|'wa', 'levels' => row, 'wa' => WA key]
 */
function trn_live_simulated($tourId, $team) {
    static $cache = [];
    $key = intval($tourId) . '|' . intval($team);
    if (isset($cache[$key])) return $cache[$key];
    $ghosts = trn_ghosts($tourId);
    // A score of a duel by points becomes an average per arrow on the arrows of the
    // archer's individual event, so that it also serves a phase or a team with other arrows.
    $ref = [];
    $rs = safe_r_sql("SELECT IndId, EvFinEnds * EvFinArrows AS N FROM Individuals
        INNER JOIN Events ON EvTournament = IndTournament AND EvCode = IndEvent AND EvTeamEvent = 0
        WHERE IndTournament = " . intval($tourId));
    while ($r = safe_fetch($rs)) $ref[intval($r->IndId)] = max(1, intval($r->N));
    foreach ($ghosts as $id => $g) {
        if (intval($g->GhDuelScore) > 0) {
            $g->PtsMean = floatval($g->GhDuelScore) / ($ref[$id] ?? 15);
            $g->PtsDelta = floatval($g->GhDuelScoreDelta) / ($ref[$id] ?? 15);
        } else {
            $g->PtsMean = floatval($g->GhDuelAvg);
            $g->PtsDelta = floatval($g->GhDuelAvgDelta);
        }
    }
    $out = [];
    if (!$team) {
        foreach ($ghosts as $id => $g) {
            $out[$id] = intval($g->GhKind) === 1
                ? ['kind' => 'wa', 'wa' => (string)$g->GhWaId, 'levels' => $g]
                : ['kind' => 'level', 'levels' => $g];
        }
        return $cache[$key] = $out;
    }
    // A team is simulated when every one of its members is.
    $members = [];
    $rs = safe_r_sql("SELECT EnId, EnCountry2, EnCountry3, CoCode FROM Entries
        LEFT JOIN Countries ON CoId = EnCountry AND CoTournament = EnTournament
        WHERE EnTournament = " . intval($tourId));
    while ($r = safe_fetch($rs)) {
        foreach ([intval($r->EnCountry2), intval($r->EnCountry3)] as $co) {
            if ($co) $members[$co][] = ['id' => intval($r->EnId), 'noc' => (string)$r->CoCode];
        }
    }
    foreach ($members as $co => $list) {
        $all = true;
        $wa = true;
        $nocs = [];
        foreach ($list as $m) {
            if (!isset($ghosts[$m['id']])) { $all = false; break; }
            if (intval($ghosts[$m['id']]->GhKind) !== 1) $wa = false;
            $nocs[$m['noc']] = true;
        }
        if (!$all) continue;
        if ($wa && count($nocs) === 1) {
            $out[$co] = ['kind' => 'wa', 'wa' => (string)array_key_first($nocs)];
            continue;
        }
        $avg = ['GhDuelAvg' => 0, 'GhDuelAvgDelta' => 0, 'PtsMean' => 0, 'PtsDelta' => 0];
        foreach ($list as $m) foreach ($avg as $k => $v) $avg[$k] += floatval($ghosts[$m['id']]->$k) / count($list);
        $out[$co] = ['kind' => 'level', 'levels' => (object)$avg];
    }
    return $cache[$key] = $out;
}

/**
 * The matches of an event, by phase.
 *
 * @param int $tourId
 * @param int $team
 * @param string $event
 * @return array phase => [matchNo => row (who, arrows, tiebreak, win, irm)]
 */
function trn_live_matches($tourId, $team, $event) {
    $p = $team ? 'Tf' : 'Fin';
    $who = $team ? 'TfTeam' : 'FinAthlete';
    $rs = safe_r_sql("SELECT {$p}MatchNo AS M, $who AS W, {$p}Arrowstring AS A, {$p}Tiebreak AS T, {$p}WinLose AS WL,
            {$p}IrmType AS IRM, GrPhase
        FROM " . ($team ? 'TeamFinals' : 'Finals') . " INNER JOIN Grids ON GrMatchNo = {$p}MatchNo
        WHERE {$p}Tournament = " . intval($tourId) . " AND {$p}Event = " . StrSafe_DB($event));
    $out = [];
    while ($r = safe_fetch($rs)) {
        $out[intval($r->GrPhase)][intval($r->M)] = (object)['who' => intval($r->W), 'a' => rtrim((string)$r->A),
            't' => rtrim((string)$r->T), 'win' => intval($r->WL), 'irm' => intval($r->IRM)];
    }
    krsort($out);
    return $out;
}

/**
 * Play what can be played in the brackets of one event.
 *
 * @param int $tourId
 * @param int $team
 * @param string $event
 * @param int|null $now A round (GrPhase) whose matches between two simulated sides are played to the end now, the
 *                      others left alone; null for the regular pass (held rounds wait, see trn_live_held()).
 * @return int Arrows written.
 */
function trn_live_event($tourId, $team, $event, $now = null) {
    if ($now !== null) trn_live_hold($tourId, $team, $event, $now, false);
    $held = trn_live_held($tourId);
    // Without simulated competitors, the pass still moves the winners on and gives the byes:
    // every training is played without a click between two rounds.
    $sim = trn_live_simulated($tourId, $team);
    $written = 0;
    // A decided match moves its winner on, which can open a match of the next phase:
    // read again until nothing moves (one pass per phase at most).
    for ($pass = 0; $pass < 10; $pass++) {
        $moved = 0;
        $all = trn_live_matches($tourId, $team, $event);
        foreach ($all as $phase => $rows) {
            if ($now !== null && $phase !== $now) continue;
            // A round held by the coach (its simulated matches cancelled): its simulated matches wait.
            $hold = $now === null && isset($held[$team . '|' . $event . '|' . $phase]);
            // A round starts once the previous one is over, as on a field (user's rule, 2026-12-02): a real
            // archer's duel still to shoot holds the next round, unless the coach plays it from its button.
            $prev = $phase >= 2 ? $phase * 2 : 2;
            if ($now === null && $phase < 64 && isset($all[$prev])) {
                foreach ($all[$prev] as $pm => $pr) {
                    if ($pm % 2 || !isset($all[$prev][$pm + 1])) continue;
                    $po = $all[$prev][$pm + 1];
                    if (($pr->who || $po->who) && !$pr->win && !$po->win && !$pr->irm && !$po->irm) { $hold = true; break; }
                }
            }
            // The furthest real match of the phase: the pace of the matches between two simulated sides.
            $pace = null;
            foreach ($now !== null ? [] : $rows as $m => $r) {
                if ($m % 2) continue;
                $o = $rows[$m + 1] ?? null;
                if (!$o || !$r->who || !$o->who) continue;
                foreach ([$r, $o] as $side) {
                    if (!isset($sim[$side->who])) $pace = max((int)$pace, strlen($side->a)); // bytes: arrow letters are ASCII.
                }
            }
            foreach ($rows as $m => $r) {
                if ($m % 2) continue;
                $o = $rows[$m + 1] ?? null;
                if (!$o) continue;
                if ($r->win || $o->win) {
                    // Decided: the winner must be in the next phase, whoever entered the arrows.
                    $winner = $r->win ? $r->who : $o->who;
                    $to = $phase >= 4 ? ($m >> 1) : ($phase === 2 ? ($m >> 1) - 2 : -1);
                    // Phases of the grid are powers of two (64 and 32 for the 1/48 and the 1/24).
                    $nextPhase = $phase >= 4 ? intdiv($phase, 2) : 0;
                    if ($winner && $to >= 0 && isset($all[$nextPhase][$to]) && $all[$nextPhase][$to]->who !== $winner) {
                        trn_live_move_on($tourId, $team, $event, $m);
                        $moved++;
                    }
                    continue;
                }
                if ($r->irm || $o->irm) continue;
                if (($r->who xor $o->who) && trn_live_bye($tourId, $team, $event, $m, $r->who ? $m : $m + 1)) {
                    $moved++;
                    continue;
                }
                if (!$r->who || !$o->who) continue;
                if (!isset($sim[$r->who]) && !isset($sim[$o->who])) continue;
                if ($hold && isset($sim[$r->who]) && isset($sim[$o->who])) continue;
                $w = trn_live_match($tourId, $team, $event, $phase, $m, $r, $o, $sim, $pace);
                if ($w) {
                    trn_live_move_on($tourId, $team, $event, $m);
                    $moved += $w;
                }
            }
        }
        $written += $moved;
        if (!$moved) break;
    }
    return $written;
}

/**
 * A competitor alone in a match of a later phase, whose opponent can no longer
 * come (every match that could send one is empty): the core moves byes on in
 * the first phase only, so the bye is given here, the way the core writes one.
 *
 * @param int $tourId
 * @param int $team
 * @param string $event
 * @param int $m Even match number.
 * @param int $lone Match number of the competitor.
 * @return bool True when the bye was given.
 */
function trn_live_bye($tourId, $team, $event, $m, $lone) {
    $p = $team ? 'Tf' : 'Fin';
    $who = $team ? 'TfTeam' : 'FinAthlete';
    $table = $team ? 'TeamFinals' : 'Finals';
    $empty = $lone === $m ? $m + 1 : $m;
    // Matches that could still send an opponent: the two feeding the empty slot, and theirs.
    $feed = [$empty];
    $any = false;
    for ($depth = 0; $depth < 7 && $feed; $depth++) {
        $next = [];
        foreach ($feed as $f) { $next[] = 2 * $f; $next[] = 2 * $f + 1; }
        $next = array_filter($next, function ($x) { return $x < 256; });
        if (!$next) break;
        $r = safe_fetch(safe_r_sql("SELECT COUNT(*) AS N, SUM($who > 0) AS W FROM $table
            WHERE {$p}Tournament = " . intval($tourId) . " AND {$p}Event = " . StrSafe_DB($event) . " AND {$p}MatchNo IN (" . implode(',', $next) . ")"));
        if (!$r || intval($r->N) === 0) break;
        if (intval($r->W) > 0) { $any = true; break; }
        $feed = $next;
    }
    if ($any || $empty < 2) return false;
    $now = date('Y-m-d H:i:s');
    safe_w_sql("UPDATE $table SET {$p}Tie = 2, {$p}WinLose = 1, {$p}DateTime = '$now'
        WHERE {$p}Tournament = " . intval($tourId) . " AND {$p}Event = " . StrSafe_DB($event) . " AND {$p}MatchNo = " . intval($lone));
    trn_live_move_on($tourId, $team, $event, $m);
    return true;
}

/**
 * Move the winner of a decided match on to the next phase, as the core's entry
 * screens do after each match (Final/Individual/WriteScore_Bra.php): the core's
 * own evaluation moves winners on by itself only from the semi-finals.
 *
 * @param int $tourId
 * @param int $team
 * @param string $event
 * @param int $m
 */
function trn_live_move_on($tourId, $team, $event, $m) {
    $p = $team ? 'Tf' : 'Fin';
    $r = safe_fetch(safe_r_sql("SELECT SUM({$p}WinLose) AS W FROM " . ($team ? 'TeamFinals' : 'Finals') . "
        WHERE {$p}Tournament = " . intval($tourId) . " AND {$p}Event = " . StrSafe_DB($event) . " AND {$p}MatchNo IN (" . intval($m) . ", " . (intval($m) + 1) . ")"));
    if (!$r || !intval($r->W)) return;
    if ($team) move2NextPhaseTeam(null, $event, $m, $tourId);
    else move2NextPhase(null, $event, $m, $tourId);
}

/**
 * Bring one match up to date.
 *
 * @param int $tourId
 * @param int $team
 * @param string $event
 * @param int $phase
 * @param int $m Even match number.
 * @param object $a Row of match $m.
 * @param object $b Row of match $m + 1.
 * @param array $sim From trn_live_simulated().
 * @param int|null $pace Arrows of the furthest real match of the phase, null when there is none.
 * @return int Arrows written.
 */
function trn_live_match($tourId, $team, $event, $phase, $m, $a, $b, $sim, $pace) {
    $par = getEventArrowsParams($event, $phase, $team, $tourId);
    $n = intval($par->ends) * intval($par->arrows);
    if ($n <= 0) return 0;
    $per = max(1, intval($par->arrows));
    $so = max(1, intval($par->so));
    $sides = [$m => $a, $m + 1 => $b];
    $drawn = [];
    foreach ($sides as $no => $s) {
        if (isset($sim[$s->who])) {
            $opp = $sides[$no % 2 ? $no - 1 : $no + 1];
            $drawn[$no] = trn_live_draw($tourId, $team, $event, $phase, $no, $s->who, $opp->who, $sim, $par);
        }
    }
    $written = 0;
    $write = function ($no, $string, $start, $end, $closest = 0) use ($event, $team, $tourId, &$written) {
        $written += $end - $start + 1;
        return UpdateArrowString($no, $event, $team, $string, $start, $end, $tourId, $closest);
    };

    if (count($drawn) === 1) {
        // Against a real archer: as many arrows as the opponent has entered.
        $no = array_key_first($drawn);
        $real = $sides[$no % 2 ? $no - 1 : $no + 1];
        $k = min($n, strlen($real->a)); // bytes: arrow letters are ASCII.
        // bytes: arrow letters are ASCII.
        $want = rtrim(substr($drawn[$no]['a'], 0, $k));
        if ($want !== $sides[$no]->a) $write($no, str_pad($want, $n), 1, $n);
        if ($k >= $n) {
            $kt = min(strlen($drawn[$no]['t']), strlen($real->t)); // bytes: arrow letters are ASCII.
            $wantT = rtrim(substr($drawn[$no]['t'], 0, $kt)); // bytes: arrow letters are ASCII.
            if ($wantT !== $sides[$no]->t && $wantT !== '') $write($no, $wantT, $n + 1, $n + strlen($wantT)); // bytes: arrow letters are ASCII.
        }
        return $written;
    }

    // Two simulated sides: end by end, up to the pace of the phase, until the match is decided.
    $target = $pace === null ? $n : min($n, intval(ceil($pace / $per)) * $per);
    $done = min(strlen($a->a), strlen($b->a)); // bytes: arrow letters are ASCII.
    $done -= $done % $per;
    for ($k = $done + $per; $k <= $target; $k += $per) {
        $write($m, str_pad(substr($drawn[$m]['a'], 0, $k), $n), 1, $n); // bytes: arrow letters are ASCII.
        if ($write($m + 1, str_pad(substr($drawn[$m + 1]['a'], 0, $k), $n), 1, $n)) return $written; // bytes: arrow letters are ASCII.
    }
    if ($target < $n) return $written;
    if (strlen($a->a) < $n || strlen($b->a) < $n) { // bytes: arrow letters are ASCII.
        // Ends written in this call: the match may be over already.
        $state = trn_live_matches($tourId, $team, $event)[$phase] ?? [];
        if (!empty($state[$m]->win) || !empty($state[$m + 1]->win)) return $written;
    }
    // Shoot-off, one round at a time; equal arrows: the closest drawn for the match decides.
    $rounds = intdiv(min(strlen($drawn[$m]['t']), strlen($drawn[$m + 1]['t'])), $so); // bytes: arrow letters are ASCII.
    for ($r = 1; $r <= $rounds; $r++) {
        $len = $r * $so;
        $ta = substr($drawn[$m]['t'], 0, $len); // bytes: arrow letters are ASCII.
        $tb = substr($drawn[$m + 1]['t'], 0, $len); // bytes: arrow letters are ASCII.
        $va = trn_letters_value(substr($ta, -$so)); // bytes: arrow letters are ASCII.
        $vb = trn_letters_value(substr($tb, -$so)); // bytes: arrow letters are ASCII.
        $ca = substr($drawn[$m]['c'], $len - 1, 1) === '1'; // bytes: flags are ASCII.
        $cb = substr($drawn[$m + 1]['c'], $len - 1, 1) === '1'; // bytes: flags are ASCII.
        $closest = $va !== $vb ? -1 : (($ca && !$cb) ? $m : (($cb && !$ca) ? $m + 1 : ($ca ? $m : $m + 1)));
        $write($m, $ta, $n + 1, $n + $len, $closest === $m ? 1 : 0);
        if ($write($m + 1, $tb, $n + 1, $n + $len, $closest === $m + 1 ? 1 : 0)) break;
    }
    return $written;
}

/**
 * The arrows of a simulated side in one match, drawn once and kept.
 *
 * @param int $tourId
 * @param int $team
 * @param string $event
 * @param int $phase
 * @param int $matchNo
 * @param int $who EnId or CoId.
 * @param int $oppWho
 * @param array $sim
 * @param object $par From getEventArrowsParams().
 * @return array ['a' => regular arrows, 't' => shoot-off arrows, 'c' => closest flags by round]
 */
function trn_live_draw($tourId, $team, $event, $phase, $matchNo, $who, $oppWho, $sim, $par) {
    $tourId = intval($tourId);
    $key = ['SdTournament' => $tourId, 'SdTeam' => intval($team), 'SdEvent' => StrSafe_DB($event), 'SdMatchNo' => intval($matchNo)];
    $where = implode(' AND ', array_map(function ($c, $v) { return "$c = $v"; }, array_keys($key), $key));
    $set = implode(', ', array_map(function ($c, $v) { return "$c = $v"; }, array_keys($key), $key));
    $row = safe_fetch(safe_r_sql("SELECT SdWho, SdArrows, SdTiebreak, SdClosest FROM TrainingSimDuels WHERE $where"));
    if ($row && intval($row->SdWho) === intval($who)) {
        return ['a' => (string)$row->SdArrows, 't' => (string)$row->SdTiebreak, 'c' => (string)$row->SdClosest];
    }

    $n = intval($par->ends) * intval($par->arrows);
    $so = max(1, intval($par->so));
    $tar = intval(safe_fetch(safe_r_sql("SELECT EvFinalTargetType FROM Events WHERE EvTournament = $tourId AND EvTeamEvent = " . intval($team)
        . " AND EvCode = " . StrSafe_DB($event)))->EvFinalTargetType ?? 0);
    $letters = trn_face_letters($tar);
    $rnd = trn_rng("D|$tourId|$team|$event|$matchNo|$who");
    $s = $sim[$who];
    $res = null;
    if ($s['kind'] === 'wa' && function_exists('trn_wa_match_arrows')) {
        $oppWa = isset($sim[$oppWho]) && $sim[$oppWho]['kind'] === 'wa' ? $sim[$oppWho]['wa'] : '';
        $res = trn_wa_match_arrows($tourId, $team, $event, $phase, $s['wa'], $oppWa, $n, $so * 3, $letters, $rnd, intval($par->arrows));
    }
    if (!$res) {
        $l = $s['levels'];
        $max = trn_face_max($letters);
        if (intval($par->EvMatchMode) === 1) {
            $mean = floatval($l->GhDuelAvg) + (2 * $rnd() - 1) * floatval($l->GhDuelAvgDelta);
        } else {
            $mean = floatval($l->PtsMean) + (2 * $rnd() - 1) * floatval($l->PtsDelta);
        }
        $mean = max(0, min($max, $mean));
        $values = array_keys(trn_face_by_value($letters));
        $tb = '';
        for ($i = 0; $i < $so * 3; $i++) {
            $tb .= trn_arrows_for_total($letters, 1, intval(round($mean + 1.2 * trn_rng_normal($rnd))), $rnd);
        }
        $res = ['a' => trn_arrows_for_total($letters, $n, intval(round($mean * $n)), $rnd), 't' => $tb, 'src' => 'level'];
    }
    // Closest to the centre on an equal shoot-off arrow: the real one when known, else drawn.
    $closest = '';
    for ($i = 0; $i < $so * 3; $i++) $closest .= isset($res['c'][$i]) ? $res['c'][$i] : ($rnd() < 0.5 ? '1' : '0');
    safe_w_sql("REPLACE INTO TrainingSimDuels SET $set, SdWho = " . intval($who) . ", SdSource = " . StrSafe_DB($res['src'])
        . ", SdArrows = " . StrSafe_DB($res['a']) . ", SdTiebreak = " . StrSafe_DB($res['t']) . ", SdClosest = " . StrSafe_DB($closest));
    return ['a' => $res['a'], 't' => $res['t'], 'c' => $closest];
}

/**
 * Where the training stands, for the live page.
 *
 * @param int $tourId
 * @return array
 */
function trn_live_state($tourId) {
    $tourId = intval($tourId);
    // Qualification by individual event (the same keys as the duels, so that one choice of
    // events serves both): the event ranking the core writes (IndRank).
    $out = ['events' => [], 'qual' => [], 'duels' => [], 'pending' => count(trn_shootoffs($tourId)), 'skips' => trn_qual_skips($tourId)];
    // Events with archers of the training: the ones a coach wants to see, ticked by default.
    $mine = [];
    $rs = safe_r_sql("SELECT DISTINCT IndEvent AS Ev FROM Individuals INNER JOIN Entries ON EnId = IndId AND EnTournament = IndTournament
        WHERE IndTournament = $tourId AND " . trn_not_ghost_sql($tourId));
    while ($r = safe_fetch($rs)) $mine['I' . $r->Ev] = true;
    $rs = safe_r_sql("SELECT DISTINCT TcEvent AS Ev FROM TeamComponent INNER JOIN Entries ON EnId = TcId AND EnTournament = TcTournament
        WHERE TcTournament = $tourId AND " . trn_not_ghost_sql($tourId));
    while ($r = safe_fetch($rs)) $mine['T' . $r->Ev] = true;
    // In the order of the events' settings, individual events first, as the core lists them.
    // The cut: last rank going on to the duels (plain brackets: the only ones the module launches).
    $rs = safe_r_sql("SELECT EvCode, EvEventName, EvTeamEvent, EvMixedTeam, EvFinalFirstPhase, EvElimType, EvNumQualified, EvFirstQualified FROM Events
        WHERE EvTournament = $tourId AND EvCodeParent = '' ORDER BY EvTeamEvent, EvProgr, EvCode");
    while ($r = safe_fetch($rs)) {
        $key = (intval($r->EvTeamEvent) ? 'T' : 'I') . $r->EvCode;
        $cut = intval($r->EvFinalFirstPhase) > 0 && intval($r->EvElimType) === 0 && intval($r->EvNumQualified) > 0
            ? max(1, intval($r->EvFirstQualified)) - 1 + intval($r->EvNumQualified) : 0;
        // fmt: the format a button of the live page shows or hides (I individual, T team, X mixed).
        $out['events'][] = ['key' => $key, 'mine' => isset($mine[$key]) ? 1 : 0, 'cut' => $cut,
            'fmt' => intval($r->EvTeamEvent) ? (intval($r->EvMixedTeam) ? 'X' : 'T') : 'I',
            'label' => $r->EvCode . ' - ' . $r->EvEventName . (intval($r->EvTeamEvent) ? ' (' . trn_text('LiveTeam') . ')' : '')];
    }
    // Country flags of the World Archery athletes (core Flags table), written out as the core
    // shows them (get_flag_ianseo(): TV/Photos/<code>-Fl-<country>.jpg, rewritten when the flag changed).
    global $CFG;
    $out['flags'] = [];
    $code = (string)safe_fetch(safe_r_sql("SELECT ToCode FROM Tournament WHERE ToId = $tourId"))->ToCode;
    $rs = safe_r_sql("SELECT FlCode, FlJPG, UNIX_TIMESTAMP(FlEntered) AS FlModded FROM Flags WHERE FlTournament = $tourId AND FlIocCode = 'FITA' AND FlJPG <> ''");
    while ($r = safe_fetch($rs)) {
        $img = 'TV/Photos/' . $code . '-Fl-' . $r->FlCode . '.jpg';
        $f = $CFG->DOCUMENT_PATH . $img;
        if (!is_file($f) || filemtime($f) < intval($r->FlModded)) {
            if (!@file_put_contents($f, base64_decode($r->FlJPG))) continue;
        }
        $out['flags'][$r->FlCode] = $CFG->ROOT_DIR . $img;
    }
    $rs = safe_r_sql("SELECT IndEvent, EnId, EnFirstName, EnName, QuScore, QuHits, IndRank, CoCode,
            (SELECT GhKind FROM TrainingGhosts WHERE GhEntry = EnId) AS Kind
        FROM Individuals
        INNER JOIN Entries ON EnId = IndId AND EnTournament = IndTournament
        INNER JOIN Qualifications ON QuId = EnId
        LEFT JOIN Countries ON CoId = EnCountry AND CoTournament = EnTournament
        WHERE IndTournament = $tourId
        ORDER BY IndEvent, IndRank = 0, IndRank, QuScore DESC, EnFirstName");
    while ($r = safe_fetch($rs)) {
        $out['qual']['I' . $r->IndEvent][] = [
            'id' => intval($r->EnId), 'name' => trim($r->EnFirstName . ' ' . $r->EnName), 'club' => (string)$r->CoCode,
            'score' => intval($r->QuScore), 'hits' => intval($r->QuHits), 'rank' => intval($r->IndRank),
            'sim' => $r->Kind === null ? 0 : (intval($r->Kind) === 1 ? 2 : 1),
        ];
    }

    // Team qualification, by team event: the ranking the core writes (Teams, TeFinEvent = 1). The
    // members in the archer column, the team's name (a country for World Archery teams) as the club.
    // A team with an archer of the training is real; otherwise it takes the kind of its members.
    $members = [];
    $rs = safe_r_sql("SELECT TcCoId, TcSubTeam, TcEvent, EnFirstName, (SELECT GhKind FROM TrainingGhosts WHERE GhEntry = EnId) AS Kind
        FROM TeamComponent INNER JOIN Entries ON EnId = TcId AND EnTournament = TcTournament
        WHERE TcTournament = $tourId AND TcFinEvent = 1 ORDER BY TcOrder");
    while ($r = safe_fetch($rs)) {
        $k = $r->TcEvent . '|' . $r->TcCoId . '|' . $r->TcSubTeam;
        $members[$k]['names'][] = (string)$r->EnFirstName;
        $kind = $r->Kind === null ? 0 : (intval($r->Kind) === 1 ? 2 : 1);
        $members[$k]['sim'] = min($members[$k]['sim'] ?? 2, $kind);
    }
    $rs = safe_r_sql("SELECT TeEvent, TeCoId, TeSubTeam, TeScore, TeHits, TeRank, CoName
        FROM Teams INNER JOIN Countries ON CoId = TeCoId AND CoTournament = TeTournament
        WHERE TeTournament = $tourId AND TeFinEvent = 1
        ORDER BY TeEvent, TeRank = 0, TeRank, TeScore DESC, CoName");
    while ($r = safe_fetch($rs)) {
        $m = $members[$r->TeEvent . '|' . $r->TeCoId . '|' . $r->TeSubTeam] ?? ['names' => [], 'sim' => 0];
        $out['qual']['T' . $r->TeEvent][] = [
            'id' => 0, 'name' => implode(', ', $m['names']), 'club' => (string)$r->CoName . (intval($r->TeSubTeam) ? ' ' . (intval($r->TeSubTeam) + 1) : ''),
            'score' => intval($r->TeScore), 'hits' => intval($r->TeHits), 'rank' => intval($r->TeRank), 'sim' => intval($m['sim']),
        ];
    }

    // Every round of every bracket, each match with its two sides: the coach looks at any round, under way
    // or over; 'current' = the first round with a match still to decide.
    $sims = [0 => trn_live_simulated($tourId, 0), 1 => trn_live_simulated($tourId, 1)];
    $held = trn_live_held($tourId);
    foreach (trn_duel_events($tourId) as $ev) {
        $team = intval($ev->EvTeamEvent);
        $p = $team ? 'Tf' : 'Fin';
        $name = $team
            ? "(SELECT CoName FROM Countries WHERE CoId = TfTeam)"
            : "(SELECT CONCAT(EnFirstName, ' ', EnName) FROM Entries WHERE EnId = FinAthlete)";
        $rs = safe_r_sql("SELECT {$p}MatchNo AS M, " . ($team ? 'TfTeam' : 'FinAthlete') . " AS W, $name AS N, {$p}Score AS S,
                {$p}SetScore AS SS, {$p}WinLose AS WL, {$p}Arrowstring AS A, GrPhase, EvMatchMode
            FROM " . ($team ? 'TeamFinals' : 'Finals') . "
            INNER JOIN Grids ON GrMatchNo = {$p}MatchNo
            INNER JOIN Events ON EvTournament = {$p}Tournament AND EvCode = {$p}Event AND EvTeamEvent = $team
            WHERE {$p}Tournament = $tourId AND {$p}Event = " . StrSafe_DB($ev->EvCode) . "
            ORDER BY GrPhase DESC, {$p}MatchNo");
        $rows = [];
        while ($r = safe_fetch($rs)) $rows[intval($r->M)] = $r;
        $phases = [];
        $current = null;
        $over = 0;
        foreach ($rows as $m => $r) {
            if ($m % 2 || !isset($rows[$m + 1])) continue;
            $o = $rows[$m + 1];
            $ph = intval($r->GrPhase);
            if (!isset($phases[$ph])) {
                $phases[$ph] = ['phase' => $ph, 'label' => trn_phase_label($ph, intval($ev->EvFinalFirstPhase)), 'matches' => [],
                    'held' => isset($held[$team . '|' . $ev->EvCode . '|' . $ph]) ? 1 : 0, 'sims' => 0];
            }
            if (!intval($r->W) && !intval($o->W)) continue;
            $side = function ($x) use ($sims, $team) {
                return ['id' => $team ? 0 : intval($x->W), 'name' => trim((string)$x->N), 'sim' => intval($x->W) && isset($sims[$team][intval($x->W)]) ? 1 : 0,
                    'score' => intval($x->EvMatchMode) ? intval($x->SS) : intval($x->S), 'win' => intval($x->WL),
                    'arrows' => strlen(rtrim((string)$x->A))]; // bytes: arrow letters are ASCII.
            };
            $decided = intval($r->WL) || intval($o->WL);
            if ($decided) $over++;
            if (!$decided && intval($r->W) && intval($o->W) && $current === null) $current = $ph;
            $a = $side($r);
            $b = $side($o);
            if ($a['sim'] && $b['sim']) $phases[$ph]['sims']++;
            $phases[$ph]['matches'][] = ['m' => $m, 'a' => $a, 'b' => $b, 'over' => $decided ? 1 : 0];
        }
        $phases = array_values(array_filter($phases, function ($x) { return $x['matches']; }));
        if ($phases) {
            if ($current === null) $current = end($phases)['phase'];
            $out['duels'][] = ['key' => ($team ? 'T' : 'I') . $ev->EvCode, 'code' => $ev->EvCode, 'event' => $ev->EvCode . ' - ' . $ev->EvEventName,
                'team' => $team, 'phases' => $phases, 'current' => $current, 'over' => $over];
        }
    }
    return $out;
}

/**
 * Archers of the training who have arrows on a distance while an earlier one is not
 * finished: with one QR code per distance, scanning the next distance's code by
 * mistake sends the arrows there (and the simulated competitors follow them). A
 * distance entered by totals, without arrows, counts as finished. Simulated
 * competitors are never listed: their arrows are the module's own.
 *
 * @param int $tourId
 * @return array List of ['id', 'name', 'target', 'dist' => distance shot too early, 'hits', 'prev' => unfinished distance, 'prevHits', 'prevN']
 */
function trn_qual_skips($tourId) {
    $tourId = intval($tourId);
    $n = [];
    $rs = safe_r_sql("SELECT DiSession, DiDistance, DiEnds * DiArrows AS N FROM DistanceInformation WHERE DiTournament = $tourId AND DiType = 'Q'");
    while ($r = safe_fetch($rs)) $n[intval($r->DiSession)][intval($r->DiDistance)] = intval($r->N);
    $cols = [];
    for ($d = 1; $d <= 8; $d++) $cols[] = "QuD{$d}Hits AS H$d, QuD{$d}Score AS S$d";
    $out = [];
    $rs = safe_r_sql("SELECT EnId, EnFirstName, EnName, QuSession, QuTargetNo, " . implode(', ', $cols) . "
        FROM Entries INNER JOIN Qualifications ON QuId = EnId
        WHERE EnTournament = $tourId AND QuHits > 0 AND " . trn_not_ghost_sql($tourId) . "
        ORDER BY QuTargetNo");
    while ($r = safe_fetch($rs)) {
        $ses = intval($r->QuSession);
        $open = 0;
        for ($d = 1; $d <= 8; $d++) {
            $need = $n[$ses][$d] ?? 0;
            if ($need <= 0) continue;
            $hits = intval($r->{'H' . $d});
            if ($open && $hits > 0) {
                // bytes: QuTargetNo is ASCII (session digit, target on three digits, letter).
                $out[] = ['id' => intval($r->EnId), 'name' => trim($r->EnFirstName . ' ' . $r->EnName), 'target' => ltrim(substr((string)$r->QuTargetNo, 1), '0'),
                    'dist' => $d, 'hits' => $hits, 'prev' => $open, 'prevHits' => intval($r->{'H' . $open}), 'prevN' => $n[$ses][$open]];
                break;
            }
            $done = $hits >= $need || ($hits === 0 && intval($r->{'S' . $d}) > 0);
            if (!$done && !$open) $open = $d;
        }
    }
    return $out;
}

/**
 * Remove the arrows shot too early (trn_qual_skips()) by the training's archers, as
 * the coach asked from the live page: only those distances of those archers, never a
 * simulated competitor. The ranking is then made again and the simulated competitors
 * go back to the pace of the arrows that remain.
 *
 * @param int $tourId Must be the open competition.
 * @param int $only One archer (EnId) only, 0 for all of them.
 * @return int Archers corrected.
 */
function trn_qual_skips_clear($tourId, $only = 0) {
    $tourId = intval($tourId);
    $skips = trn_qual_skips($tourId);
    if ($only > 0) $skips = array_values(array_filter($skips, function ($s) use ($only) { return $s['id'] === intval($only); }));
    foreach ($skips as $s) {
        $d = intval($s['dist']);
        // Two statements: MySQL does not promise the order of the assignments of an UPDATE with a join.
        safe_w_sql("UPDATE Qualifications INNER JOIN Entries ON EnId = QuId AND EnTournament = $tourId
            SET QuD{$d}Score = 0, QuD{$d}Gold = 0, QuD{$d}Xnine = 0, QuD{$d}Hits = 0, QuD{$d}Arrowstring = ''
            WHERE QuId = " . intval($s['id']) . " AND " . trn_not_ghost_sql($tourId));
        safe_w_sql("UPDATE Qualifications INNER JOIN Entries ON EnId = QuId AND EnTournament = $tourId
            SET QuScore = QuD1Score + QuD2Score + QuD3Score + QuD4Score + QuD5Score + QuD6Score + QuD7Score + QuD8Score,
                QuGold = QuD1Gold + QuD2Gold + QuD3Gold + QuD4Gold + QuD5Gold + QuD6Gold + QuD7Gold + QuD8Gold,
                QuXnine = QuD1Xnine + QuD2Xnine + QuD3Xnine + QuD4Xnine + QuD5Xnine + QuD6Xnine + QuD7Xnine + QuD8Xnine,
                QuHits = QuD1Hits + QuD2Hits + QuD3Hits + QuD4Hits + QuD5Hits + QuD6Hits + QuD7Hits + QuD8Hits,
                QuTimestamp = '" . date('Y-m-d H:i:s') . "'
            WHERE QuId = " . intval($s['id']) . " AND " . trn_not_ghost_sql($tourId));
    }
    if ($skips) {
        trn_recalc($tourId);
        trn_ghost_qual_tick($tourId, !empty(trn_run($tourId)->RnRevealAll));
    }
    return count($skips);
}

/**
 * Matches waiting for the coach: both sides have shot every arrow of the match
 * and there is no winner, so a shoot-off is to be entered, or the arrow closest
 * to the centre to be named when the shoot-off arrows are equal.
 *
 * @param int $tourId
 * @return array List of ['team', 'event', 'name', 'phase', 'm', 'so', 'letters' => face letter => label,
 *               'sides' => [matchNo => ['who', 'name', 'sim', 'tb' => letters, 'closest']]]
 */
function trn_shootoffs($tourId) {
    trn_live_require();
    global $LetterPoint;
    $tourId = intval($tourId);
    $out = [];
    foreach (trn_duel_events($tourId) as $ev) {
        if (intval($ev->EvElimType) !== 0) continue;
        $team = intval($ev->EvTeamEvent);
        $p = $team ? 'Tf' : 'Fin';
        $name = $team ? "(SELECT CoName FROM Countries WHERE CoId = TfTeam)" : "(SELECT CONCAT(EnFirstName, ' ', EnName) FROM Entries WHERE EnId = FinAthlete)";
        $rs = safe_r_sql("SELECT {$p}MatchNo AS M, " . ($team ? 'TfTeam' : 'FinAthlete') . " AS W, $name AS N, {$p}Arrowstring AS A,
                {$p}Tiebreak AS T, {$p}TbClosest AS C, {$p}WinLose AS WL, {$p}IrmType AS IRM, GrPhase, EvFinalTargetType
            FROM " . ($team ? 'TeamFinals' : 'Finals') . "
            INNER JOIN Grids ON GrMatchNo = {$p}MatchNo
            INNER JOIN Events ON EvTournament = {$p}Tournament AND EvCode = {$p}Event AND EvTeamEvent = $team
            WHERE {$p}Tournament = $tourId AND {$p}Event = " . StrSafe_DB($ev->EvCode));
        $rows = [];
        while ($r = safe_fetch($rs)) $rows[intval($r->M)] = $r;
        $sim = trn_live_simulated($tourId, $team);
        foreach ($rows as $m => $r) {
            if ($m % 2 || !isset($rows[$m + 1])) continue;
            $o = $rows[$m + 1];
            if (!intval($r->W) || !intval($o->W) || intval($r->WL) || intval($o->WL) || intval($r->IRM) || intval($o->IRM)) continue;
            $par = getEventArrowsParams($ev->EvCode, intval($r->GrPhase), $team, $tourId);
            $n = intval($par->ends) * intval($par->arrows);
            // bytes: arrow letters are ASCII.
            if ($n <= 0 || strlen(rtrim((string)$r->A)) < $n || strlen(rtrim((string)$o->A)) < $n) continue;
            $labels = [];
            foreach (trn_face_letters(intval($r->EvFinalTargetType)) as $l => $v) $labels[$l] = (string)$LetterPoint[$l]['P'];
            arsort($labels);
            $sides = [];
            foreach ([$m => $r, $m + 1 => $o] as $no => $x) {
                $sides[$no] = ['who' => intval($x->W), 'name' => trim((string)$x->N), 'sim' => isset($sim[intval($x->W)]),
                    'tb' => rtrim((string)$x->T), 'closest' => intval($x->C) === 1];
            }
            $out[] = ['team' => $team, 'event' => (string)$ev->EvCode, 'name' => $ev->EvCode . ' - ' . $ev->EvEventName,
                'phase' => intval($r->GrPhase), 'm' => $m, 'n' => $n, 'so' => max(1, intval($par->so)), 'letters' => $labels, 'sides' => $sides];
        }
    }
    return $out;
}

/**
 * Enter a shoot-off round and, when its arrows are equal, the arrow closest to
 * the centre, through the core's own UpdateArrowString(); the winner is then
 * moved on.
 *
 * @param int $tourId Must be the open competition.
 * @param int $team
 * @param string $event
 * @param int $m Even match number.
 * @param array $arrows matchNo => letters of the round (sides left out keep theirs).
 * @param int $closest Match number of the side closest to the centre, -1 for none.
 * @return bool True when the match is decided.
 */
function trn_shootoff_save($tourId, $team, $event, $m, $arrows, $closest) {
    trn_live_require();
    $tourId = intval($tourId);
    $m = intval($m) - intval($m) % 2;
    foreach (trn_shootoffs($tourId) as $s) {
        if ($s['team'] !== intval($team) || $s['event'] !== (string)$event || $s['m'] !== $m) continue;
        $n = $s['n'];
        $so = $s['so'];
        // The round being shot: the first one a side has not finished, else the last one.
        $lens = array_map(function ($x) { return strlen($x['tb']); }, $s['sides']); // bytes: arrow letters are ASCII.
        $round = max(1, intval(ceil(max($lens) / $so)));
        if (min($lens) >= $round * $so && $closest < 0) $round++;
        $start = ($round - 1) * $so;
        // The side closest to the centre is written last, so that the core clears the other one first.
        $order = array_keys($s['sides']);
        if ($closest === $order[0]) $order = array_reverse($order);
        foreach ($order as $no) {
            $given = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($arrows[$no] ?? '')));
            $mine = $s['sides'][$no]['tb'];
            // bytes: arrow letters are ASCII.
            $round_letters = $given !== '' ? substr($given, 0, $so) : substr($mine, $start, $so);
            if (strlen($round_letters) < $so && $no !== $closest) continue; // bytes: arrow letters are ASCII.
            $string = substr(str_pad(substr($mine, 0, $start), $start), 0, $start) . $round_letters; // bytes: arrow letters are ASCII.
            UpdateArrowString($no, $event, $team, $string, $n + 1, $n + strlen($string), $tourId, $no === $closest ? 1 : 0); // bytes: arrow letters are ASCII.
        }
        trn_live_move_on($tourId, $team, $event, $m);
        $p = $team ? 'Tf' : 'Fin';
        $r = safe_fetch(safe_r_sql("SELECT SUM({$p}WinLose) AS W FROM " . ($team ? 'TeamFinals' : 'Finals') . "
            WHERE {$p}Tournament = $tourId AND {$p}Event = " . StrSafe_DB($event) . " AND {$p}MatchNo IN ($m, " . ($m + 1) . ")"));
        return $r && intval($r->W) > 0;
    }
    return false;
}

/**
 * Name of a round as the coach knows it: 1/48, 1/24, 1/16… (the grid stores the 1/48 and the 1/24 as the
 * powers of two 64 and 32), semi-final, bronze and gold medal matches.
 *
 * @param int $grPhase Grids.GrPhase.
 * @param int $firstPhase Events.EvFinalFirstPhase.
 * @return string
 */
function trn_phase_label($grPhase, $firstPhase) {
    if ($grPhase === 0) return trn_text('PhaseGold');
    if ($grPhase === 1) return trn_text('PhaseBronze');
    $d = $grPhase;
    if ($grPhase === 64 && $firstPhase === 48) $d = 48;
    if ($grPhase === 32 && ($firstPhase === 24 || $firstPhase === 48)) $d = 24;
    return '1/' . $d;
}

/**
 * Rounds held by the coach (their simulated matches cancelled): "team|event|phase" => true, kept in the
 * core's module parameters of the competition.
 *
 * @param int $tourId
 * @return array
 */
function trn_live_held($tourId) {
    require_once 'Common/Lib/Fun_Modules.php';
    $list = getModuleParameter('TRAINING', 'HeldRounds', [], intval($tourId), true);
    return is_array($list) ? $list : [];
}

/**
 * Hold a round (its matches between two simulated sides wait) or release it.
 *
 * @param int $tourId
 * @param int $team
 * @param string $event
 * @param int $phase
 * @param bool $on
 */
function trn_live_hold($tourId, $team, $event, $phase, $on) {
    $list = trn_live_held($tourId);
    $k = intval($team) . '|' . $event . '|' . intval($phase);
    if ($on === isset($list[$k])) return;
    if ($on) $list[$k] = true; else unset($list[$k]);
    if ($list) setModuleParameter('TRAINING', 'HeldRounds', $list, intval($tourId));
    else delModuleParameter('TRAINING', 'HeldRounds', intval($tourId));
}

/**
 * Cancel the matches between two simulated sides of a round, as the coach asks from the live page: their
 * arrows go, their winners leave the next round, and the round is held until the coach plays it again.
 * A match whose winner has shot already in the next round is left as it is.
 *
 * @param int $tourId Must be the open competition.
 * @param int $team
 * @param string $event
 * @param int $phase Grids.GrPhase.
 * @return array ['done' => matches cancelled, 'kept' => matches left because the next round has started]
 */
function trn_live_undo($tourId, $team, $event, $phase) {
    trn_live_require();
    $tourId = intval($tourId);
    $team = $team ? 1 : 0;
    $phase = intval($phase);
    $p = $team ? 'Tf' : 'Fin';
    $tbl = $team ? 'TeamFinals' : 'Finals';
    $whoCol = $team ? 'TfTeam' : 'FinAthlete';
    $ev = StrSafe_DB($event);
    $sim = trn_live_simulated($tourId, $team);
    $out = ['done' => 0, 'kept' => 0];
    // The same lock as the ticks: a tick under way elsewhere must not write these matches again meanwhile.
    $lock = StrSafe_DB('trn_live_' . $tourId);
    safe_r_sql("SELECT GET_LOCK($lock, 15)");
    trn_live_hold($tourId, $team, $event, $phase, true);
    $all = trn_live_matches($tourId, $team, $event);
    $rows = $all[$phase] ?? [];
    foreach ($rows as $m => $r) {
        if ($m % 2 || !isset($rows[$m + 1])) continue;
        $o = $rows[$m + 1];
        if (!$r->who || !$o->who || !isset($sim[$r->who]) || !isset($sim[$o->who])) continue;
        if ($r->a === '' && $o->a === '' && $r->t === '' && $o->t === '' && !$r->win && !$o->win) continue;
        // Where its sides went: the winner one round on, and in a semi-final the loser to the bronze match.
        $slots = [];
        if ($phase >= 4) $slots[] = [intdiv($phase, 2), $m >> 1];
        if ($phase === 2) { $slots[] = [0, ($m >> 1) - 2]; $slots[] = [1, ($m >> 1)]; }
        $busy = false;
        foreach ($slots as $sl) {
            $x = $all[$sl[0]][$sl[1]] ?? null;
            $y = $all[$sl[0]][$sl[1] ^ 1] ?? null;
            if ($x && in_array($x->who, [$r->who, $o->who], true) && (($x->a !== '') || ($y && $y->a !== ''))) $busy = true;
        }
        if ($busy) { $out['kept']++; continue; }
        foreach ($slots as $sl) {
            safe_w_sql("UPDATE $tbl SET $whoCol = 0 WHERE {$p}Tournament = $tourId AND {$p}Event = $ev AND {$p}MatchNo = " . intval($sl[1])
                . " AND $whoCol IN (" . intval($r->who) . ', ' . intval($o->who) . ")");
        }
        safe_w_sql("UPDATE $tbl SET {$p}Arrowstring = '', {$p}Tiebreak = '', {$p}TbClosest = 0, {$p}TbDecoded = '', {$p}Score = 0, {$p}SetScore = 0,
                {$p}SetPoints = '', {$p}SetPointsByEnd = '', {$p}WinnerSet = 0, {$p}Tie = 0, {$p}WinLose = 0, {$p}Hits = 0, {$p}Golds = 0, {$p}XNines = 0,
                {$p}ArrowPosition = '', {$p}TiePosition = '', {$p}Status = 0, {$p}Confirmed = 0, {$p}DateTime = '" . date('Y-m-d H:i:s') . "'
            WHERE {$p}Tournament = $tourId AND {$p}Event = $ev AND {$p}MatchNo IN ($m, " . ($m + 1) . ")");
        // The arrows kept for the replay go too: played again, the match is drawn by the rules of now.
        safe_w_sql("DELETE FROM TrainingSimDuels WHERE SdTournament = $tourId AND SdTeam = $team AND SdEvent = $ev AND SdMatchNo IN ($m, " . ($m + 1) . ")");
        $out['done']++;
    }
    safe_r_sql("SELECT RELEASE_LOCK($lock)");
    if ($out['done']) {
        require_once 'Common/Lib/Obj_RankFactory.php';
        Obj_RankFactory::create($team ? 'FinalTeam' : 'FinalInd', ['eventsC' => [$event . '@-3']])->calculate();
    }
    return $out;
}

/**
 * Duels under way of the training's real archers (or teams): both sides known, no winner yet, at least one
 * side not simulated; for the printouts of the dashboard.
 *
 * @param int $tourId
 * @param int $team
 * @return array List of ['event', 'm' => even match number, 'phase' => GrPhase, 'label' => round, 'a', 'b' => names, 'target'].
 */
function trn_real_duels($tourId, $team) {
    trn_live_require();
    $tourId = intval($tourId);
    $team = $team ? 1 : 0;
    $p = $team ? 'Tf' : 'Fin';
    $sim = trn_live_simulated($tourId, $team);
    $nameOf = function ($col) use ($team) {
        return $team ? "(SELECT CoName FROM Countries WHERE CoId = $col)" : "(SELECT CONCAT(EnFirstName, ' ', EnName) FROM Entries WHERE EnId = $col)";
    };
    $out = [];
    foreach (trn_duel_events($tourId) as $ev) {
        if (intval($ev->EvTeamEvent) !== $team || intval($ev->EvElimType) !== 0 || !intval($ev->Launched)) continue;
        $who = $team ? 'TfTeam' : 'FinAthlete';
        $rs = safe_r_sql("SELECT a.{$p}MatchNo AS M, a.$who AS W1, b.$who AS W2, " . $nameOf('a.' . $who) . " AS N1, " . $nameOf('b.' . $who) . " AS N2, GrPhase, FSTarget
            FROM " . ($team ? 'TeamFinals' : 'Finals') . " a
            INNER JOIN " . ($team ? 'TeamFinals' : 'Finals') . " b ON b.{$p}Tournament = a.{$p}Tournament AND b.{$p}Event = a.{$p}Event AND b.{$p}MatchNo = a.{$p}MatchNo + 1
            INNER JOIN Grids ON GrMatchNo = a.{$p}MatchNo
            LEFT JOIN FinSchedule ON FSTournament = a.{$p}Tournament AND FSEvent = a.{$p}Event AND FSTeamEvent = $team AND FSMatchNo = a.{$p}MatchNo
            WHERE a.{$p}Tournament = $tourId AND a.{$p}Event = " . StrSafe_DB($ev->EvCode) . " AND a.{$p}MatchNo % 2 = 0
              AND a.$who > 0 AND b.$who > 0 AND a.{$p}WinLose = 0 AND b.{$p}WinLose = 0
            ORDER BY GrPhase DESC, a.{$p}MatchNo");
        while ($r = safe_fetch($rs)) {
            if (isset($sim[intval($r->W1)]) && isset($sim[intval($r->W2)])) continue;
            $out[] = ['event' => (string)$ev->EvCode, 'eventName' => (string)$ev->EvEventName, 'm' => intval($r->M), 'phase' => intval($r->GrPhase),
                'label' => trn_phase_label(intval($r->GrPhase), intval($ev->EvFinalFirstPhase)), 'a' => trim((string)$r->N1), 'b' => trim((string)$r->N2),
                'target' => ltrim((string)$r->FSTarget, '0')];
        }
    }
    return $out;
}

/**
 * The matches a competitor can shoot from a slot of the bracket to the end: the next round's slot is the
 * match number halved (the 1/48 and 1/24 are stored as 64 and 32), and from a semi-final both medal matches
 * (gold: (m >> 1) - 2 in round 0, bronze: m >> 1 in round 1), as the core moves winners and losers.
 *
 * @param int $phase Grids.GrPhase of the slot.
 * @param int $m Match number of the slot.
 * @return array List of ['phase', 'm'].
 */
function trn_duel_path($phase, $m) {
    $out = [];
    while ($phase >= 4) {
        $out[] = ['phase' => $phase, 'm' => $m];
        $m >>= 1;
        $phase = intdiv($phase, 2);
    }
    if ($phase === 2) {
        $out[] = ['phase' => 2, 'm' => $m];
        $out[] = ['phase' => 0, 'm' => ($m >> 1) - 2];
        $out[] = ['phase' => 1, 'm' => $m >> 1];
    } else {
        $out[] = ['phase' => $phase, 'm' => $m];
    }
    return $out;
}

/**
 * The QR sheets of the duels: one per real archer (or team) of each launched bracket, with every round
 * they can reach from their first duel, its target (FinSchedule) and its name.
 *
 * @param int $tourId
 * @return array List of ['team', 'event', 'eventName', 'name', 'rounds' => list of ['phase', 'm', 'label', 'target']].
 */
function trn_duel_qr_sheets($tourId) {
    $tourId = intval($tourId);
    $out = [];
    foreach (trn_duel_events($tourId) as $ev) {
        if (intval($ev->EvElimType) !== 0 || !intval($ev->Launched)) continue;
        $team = intval($ev->EvTeamEvent);
        $p = $team ? 'Tf' : 'Fin';
        $who = $team ? 'TfTeam' : 'FinAthlete';
        $sim = trn_live_simulated($tourId, $team);
        $targets = [];
        $rs = safe_r_sql("SELECT FSMatchNo, FSTarget FROM FinSchedule WHERE FSTournament = $tourId AND FSTeamEvent = $team AND FSEvent = " . StrSafe_DB($ev->EvCode));
        while ($r = safe_fetch($rs)) $targets[intval($r->FSMatchNo)] = ltrim((string)$r->FSTarget, '0');
        // Each competitor's first slot: the highest round they appear in.
        $first = [];
        $name = $team ? "(SELECT CoName FROM Countries WHERE CoId = TfTeam)" : "(SELECT CONCAT(EnFirstName, ' ', EnName) FROM Entries WHERE EnId = FinAthlete)";
        $rs = safe_r_sql("SELECT $who AS W, {$p}MatchNo AS M, GrPhase, $name AS N FROM " . ($team ? 'TeamFinals' : 'Finals') . "
            INNER JOIN Grids ON GrMatchNo = {$p}MatchNo
            WHERE {$p}Tournament = $tourId AND {$p}Event = " . StrSafe_DB($ev->EvCode) . " AND $who > 0 ORDER BY GrPhase DESC, {$p}MatchNo");
        while ($r = safe_fetch($rs)) {
            $w = intval($r->W);
            if (isset($sim[$w]) || isset($first[$w])) continue;
            $first[$w] = [intval($r->GrPhase), intval($r->M), trim((string)$r->N)];
        }
        uasort($first, function ($a, $b) { return strcmp($a[2], $b[2]); });
        foreach ($first as $f) {
            $rounds = [];
            foreach (trn_duel_path($f[0], $f[1]) as $st) {
                // A match is known by its even slot; the target is the same on both.
                $even = $st['m'] - $st['m'] % 2;
                $rounds[] = ['phase' => $st['phase'], 'm' => $even, 'label' => trn_phase_label($st['phase'], intval($ev->EvFinalFirstPhase)),
                    'target' => $targets[$st['m']] ?? ($targets[$even] ?? '')];
            }
            $out[] = ['team' => $team, 'event' => (string)$ev->EvCode, 'eventName' => (string)$ev->EvEventName, 'name' => $f[2], 'rounds' => $rounds];
        }
    }
    return $out;
}
