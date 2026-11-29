<?php
// =============================================================================
// action.php — API AJAX du module POULES (lecture seule)
// Retourne classements + matchs des poules Round Robin équipes du tournoi courant.
// Les projections (rangs atteignables, enjeux) sont calculées côté client.
// =============================================================================
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(HTDOCS . '/Common/Lib/ArrTargets.inc.php');
CheckTourSession(true);
checkFullACL(AclRobin, '', AclReadOnly);

/**
 * One side of a match as the page reads it.
 *
 * ar: value of each arrow, null where the arrow is not shot yet, so that ends
 * stay aligned (arrows per end come with the level); ap: the same arrows as the
 * scorecard prints them (X, 10, M…); x: how many of them are X; ends: score of
 * each end; ep: set points of each end; so: won in a shoot-off; sor: shoot-off
 * arrows; tbp: those arrows as printed.
 *
 * @param object $row Row of RoundRobinMatches.
 * @param int $id
 * @return array
 */
function pl_match_side($row, $id) {
    global $LetterPoint;
    $decode = function ($s) use ($LetterPoint) {
        $values = [];
        $printed = [];
        // bytes: an arrow string holds one ASCII letter per arrow.
        $len = strlen((string)$s);
        for ($i = 0; $i < $len; $i++) {
            $l = strtoupper($s[$i]);
            if (!isset($LetterPoint[$l])) { $values[] = null; $printed[] = null; continue; }
            $values[] = (int)$LetterPoint[$l]['N'];
            $printed[] = (string)$LetterPoint[$l]['P'];
        }
        while ($values && end($values) === null) { array_pop($values); array_pop($printed); }
        return [$values, $printed];
    };
    [$ar, $ap] = $decode($row->ars);
    [, $tbp] = $decode($row->tbs);
    $x = count(array_keys($ap, 'X', true));
    $split = function ($s) {
        $s = trim((string)$s);
        return $s === '' ? [] : array_map('intval', explode('|', $s));
    };
    return [
        'id'   => $id,
        'sc'   => intval($row->sc),
        'st'   => intval($row->st),
        'wl'   => intval($row->wl),
        'irm'  => intval($row->irm),
        'ar'   => $ar,
        'ap'   => $ap,
        'x'    => $x,
        'tbp'  => $tbp,
        'ends' => $split($row->sp),
        'ep'   => $split($row->spe),
        'so'   => intval($row->tie),
        'sor'  => (int)preg_match_all('/\S/', (string)$row->tbs),
    ];
}

$tourId = intval($_SESSION['TourId']);

$out = [
    'tour'   => $_SESSION['TourNameSafe'] ?? '',
    'now'    => date('H:i:s'),
    'events' => [],
];

$levels = [];
$rs = safe_r_sql("SELECT L.RrLevEvent, L.RrLevLevel, L.RrLevName, L.RrLevWinPoints, L.RrLevTiePoints, L.RrLevMatchMode,
        L.RrLevTieBreakSystem, L.RrLevTieBreakSystem2, L.RrLevTieAllowed, L.RrLevEnds, L.RrLevArrows, E.EvEventName
    FROM RoundRobinLevel L
    INNER JOIN Events E ON E.EvTournament=L.RrLevTournament AND E.EvCode=L.RrLevEvent AND E.EvTeamEvent=L.RrLevTeam
    WHERE L.RrLevTournament=$tourId AND L.RrLevTeam=1
    ORDER BY L.RrLevEvent, L.RrLevLevel");
while ($r = safe_fetch($rs)) $levels[] = $r;

foreach ($levels as $lev) {
    $ev  = $lev->RrLevEvent;
    $lv  = intval($lev->RrLevLevel);
    $evQ = StrSafe_DB($ev);

    $groups = [];
    $rs = safe_r_sql("SELECT RrGrGroup, RrGrName FROM RoundRobinGroup
        WHERE RrGrTournament=$tourId AND RrGrTeam=1 AND RrGrEvent=$evQ AND RrGrLevel=$lv
        ORDER BY RrGrGroup");
    while ($g = safe_fetch($rs)) $groups[intval($g->RrGrGroup)] = $g->RrGrName;
    if (!$groups) $groups = [1 => ''];

    foreach ($groups as $grpNo => $grpName) {
        $teams = [];
        $rs = safe_r_sql("SELECT P.RrPartParticipant AS id, C.CoName, C.CoCode
            FROM RoundRobinParticipants P
            LEFT JOIN Countries C ON C.CoId=P.RrPartParticipant AND C.CoTournament=$tourId
            WHERE P.RrPartTournament=$tourId AND P.RrPartTeam=1
              AND P.RrPartEvent=$evQ AND P.RrPartLevel=$lv AND P.RrPartGroup=$grpNo");
        while ($t = safe_fetch($rs)) {
            $id = intval($t->id);
            if (!$id) continue;
            $teams[$id] = [
                'id' => $id, 'name' => $t->CoName ?: ('#' . $id), 'code' => $t->CoCode ?: '',
                'played' => 0, 'wins' => 0, 'losses' => 0, 'ties' => 0, 'pts' => 0,
                'sf' => 0, 'sa' => 0, 'scf' => 0, 'sca' => 0, 'remaining' => 0,
                'tb' => 0, 'tb2' => 0, // Σ des tie-breaks natifs par match (suivent le système configuré)
            ];
        }
        if (!$teams) continue;

        $raw = [];
        $rs = safe_r_sql("SELECT RrMatchRound r, RrMatchMatchNo n, RrMatchTarget tg,
                RrMatchScheduledDate d, RrMatchScheduledTime t,
                RrMatchAthlete id, RrMatchScore sc, RrMatchSetScore st,
                RrMatchWinLose wl, RrMatchRoundPoints rp, RrMatchIrmType irm,
                RrMatchTieBreaker mtb, RrMatchTieBreaker2 mtb2,
                RrMatchSetPointsByEnd spe, RrMatchSetPoints sp, RrMatchArrowstring ars,
                RrMatchTiebreak tbs, RrMatchTie tie
            FROM RoundRobinMatches
            WHERE RrMatchTournament=$tourId AND RrMatchTeam=1
              AND RrMatchEvent=$evQ AND RrMatchLevel=$lv AND RrMatchGroup=$grpNo
            ORDER BY RrMatchRound, RrMatchMatchNo");
        while ($m = safe_fetch($rs)) $raw[intval($m->r)][intval($m->n)] = $m;

        $matches      = [];
        $totalRounds  = 0;
        $currentRound = 0;
        foreach ($raw as $round => $rows) {
            $totalRounds = max($totalRounds, $round);
            ksort($rows);
            $rows = array_values($rows);
            for ($i = 0; $i + 1 < count($rows); $i += 2) {
                $a = $rows[$i];
                $b = $rows[$i + 1];
                $idA = intval($a->id);
                $idB = intval($b->id);
                if (!$idA || !$idB || !isset($teams[$idA]) || !isset($teams[$idB])) continue; // bye

                $done = intval($a->wl) || intval($b->wl) || intval($a->rp) || intval($b->rp)
                     || intval($a->irm) || intval($b->irm);
                $live = !$done && (intval($a->sc) > 0 || intval($b->sc) > 0
                     || trim($a->spe) !== '' || trim($b->spe) !== '');
                $state = $done ? 'done' : ($live ? 'live' : 'todo');

                if ($done) {
                    $tie = !intval($a->wl) && !intval($b->wl) && !intval($a->irm) && !intval($b->irm);
                    foreach ([[$a, $b], [$b, $a]] as [$me, $op]) {
                        $t = &$teams[intval($me->id)];
                        $t['played']++;
                        $t['pts'] += intval($me->rp);
                        if ($tie) $t['ties']++;
                        elseif (intval($me->wl)) $t['wins']++;
                        else $t['losses']++;
                        $t['sf']  += intval($me->st);
                        $t['sa']  += intval($op->st);
                        $t['scf'] += intval($me->sc);
                        $t['sca'] += intval($op->sc);
                        $t['tb']  += intval($me->mtb);
                        $t['tb2'] += intval($me->mtb2);
                        unset($t);
                    }
                } else {
                    $teams[$idA]['remaining']++;
                    $teams[$idB]['remaining']++;
                    if (!$currentRound) $currentRound = $round;
                }

                // volées déjà tirées (SetPointsByEnd = points de set par volée, séparés
                // par |) : sert au client à borner l'issue d'un match en cours
                $epA = trim($a->spe) !== '' ? count(array_filter(explode('|', $a->spe), 'strlen')) : 0;
                $epB = trim($b->spe) !== '' ? count(array_filter(explode('|', $b->spe), 'strlen')) : 0;

                $matches[] = [
                    // bytes: a TIME column, HH:MM:SS, ASCII digits only
                    'r' => $round, 'tg' => $a->tg, 'time' => substr($a->t, 0, 5), 'date' => $a->d,
                    'state' => $state, 'ep' => max($epA, $epB),
                    'a' => pl_match_side($a, $idA),
                    'b' => pl_match_side($b, $idB),
                ];
            }
        }

        $name = $lev->EvEventName;
        if (count($groups) > 1 && $grpName) $name .= ' — ' . $grpName;

        $out['events'][] = [
            'ev'           => $ev,
            'level'        => $lv,
            'group'        => $grpNo,
            'key'          => $ev . '-' . $lv . '-' . $grpNo,
            'name'         => $name,
            'winPts'       => intval($lev->RrLevWinPoints) ?: 2,
            'tiePts'       => intval($lev->RrLevTiePoints),
            'matchMode'    => intval($lev->RrLevMatchMode), // 1 = sets, 0 = cumul de points
            'tieSys'       => intval($lev->RrLevTieBreakSystem),
            'tieSys2'      => intval($lev->RrLevTieBreakSystem2),
            'tieAllowed'   => intval($lev->RrLevTieAllowed),
            'ends'         => intval($lev->RrLevEnds) ?: 4,
            'arrows'       => intval($lev->RrLevArrows) ?: 6, // arrows per end, whole team

            'teams'        => array_values($teams),
            'matches'      => $matches,
            'totalRounds'  => $totalRounds,
            'currentRound' => $currentRound,
        ];
    }
}

JsonOut($out);
