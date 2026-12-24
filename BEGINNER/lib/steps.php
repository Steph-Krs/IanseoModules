<?php
/**
 * The competition step by step: what has been done, read from the competition
 * itself, and the pages of ianseo each step needs. Reads only.
 *
 * The pages come from the complete menu (bgn_collect), so that they carry the
 * core's translations and stop at what the user may open.
 */

/** Entry of the menu for a path, with or without its query string. */
function bgn_find($entries, $path) {
    if (isset($entries[$path])) return $entries[$path];
    foreach ($entries as $full => $entry) {
        if (explode('?', $full, 2)[0] === $path) return $entry;
    }
    return null;
}

/** One row of numbers. */
function bgn_numbers($sql) {
    $row = safe_fetch(safe_r_sql($sql));
    return $row ? array_map('intval', (array)$row) : [];
}

/** What the open competition holds so far. */
function bgn_counts($tour) {
    $c = bgn_numbers("SELECT COUNT(*) AS sessions, IFNULL(SUM(SesTar4Session = 0), 0) AS sessionsEmpty
        FROM Session WHERE SesTournament = $tour AND SesType = 'Q'");
    $c += bgn_numbers("SELECT COUNT(*) AS staff FROM TournamentInvolved WHERE TiTournament = $tour");
    $c += bgn_numbers("SELECT COUNT(*) AS archers, IFNULL(SUM(QuTarget = 0), 0) AS unplaced,
            IFNULL(SUM(QuScore > 0 OR QuHits > 0 OR QuIrmType > 0), 0) AS scored
        FROM Entries INNER JOIN Qualifications ON EnId = QuId WHERE EnTournament = $tour AND EnAthlete = 1");

    // Final rounds: one event is over when its gold medal match has a winner.
    $c += ['finals' => 0, 'finalsOver' => 0, 'waiting' => [], 'duels' => 0, 'duelsReady' => 0, 'duelsBegun' => 0];
    if (!empty($_SESSION['MenuFinIDo']) || !empty($_SESSION['MenuFinTDo'])) {
        $rs = safe_r_sql("SELECT EvCode, EvTeamEvent, EvShootOff FROM Events
            WHERE EvTournament = $tour AND EvFinalFirstPhase > 0 ORDER BY EvTeamEvent, EvProgr");
        while ($row = safe_fetch($rs)) {
            if ((int)$row->EvShootOff) $c['finals']++;
            else $c['waiting'][] = $row->EvCode;
        }
        $c['finalsOver'] = bgn_numbers("SELECT COUNT(*) AS n FROM Finals
                WHERE FinTournament = $tour AND FinMatchNo IN (0, 1) AND FinWinLose = 1")['n']
            + bgn_numbers("SELECT COUNT(*) AS n FROM TeamFinals
                WHERE TfTournament = $tour AND TfMatchNo IN (0, 1) AND TfWinLose = 1")['n'];

        // The matches of an event are prepared once it has targets and times.
        $c['duels'] = $c['finals'] + count($c['waiting']);
        $rs = safe_r_sql("SELECT MAX(FSTarget <> '') AS targets, MAX(FSScheduledDate > 0 AND FSScheduledTime > 0) AS times
            FROM Events INNER JOIN FinSchedule ON FSEvent = EvCode AND FSTeamEvent = EvTeamEvent AND FSTournament = EvTournament
            WHERE EvTournament = $tour AND EvFinalFirstPhase > 0 GROUP BY EvTeamEvent, EvCode");
        while ($row = safe_fetch($rs)) {
            if ((int)$row->targets && (int)$row->times) $c['duelsReady']++;
            if ((int)$row->targets || (int)$row->times) $c['duelsBegun']++;
        }
    }

    $c += ['matches' => 0, 'matchesOver' => 0];
    if (!empty($_SESSION['HasRobin'])) {
        $r = bgn_numbers("SELECT IFNULL(SUM(RrMatchAthlete > 0), 0) AS sides, IFNULL(SUM(RrMatchWinLose = 1), 0) AS won
            FROM RoundRobinMatches WHERE RrMatchTournament = $tour");
        $c['matches'] = intdiv($r['sides'], 2);
        $c['matchesOver'] = $r['won'];
    }
    return $c;
}

/** Steps the organiser can tick, ianseo keeping no trace that would tell, and the text of each box. */
function bgn_checks() {
    return ['Entries' => 'CheckDone', 'Scorecards' => 'CheckDone', 'Duels' => 'CheckNoDuel', 'Publish' => 'CheckDone'];
}

/** Steps ticked in the open competition. Kept with it by the core: copied, exported and deleted together. */
function bgn_checked() {
    $checked = getModuleParameter('BEGINNER', 'Steps', []);
    return is_array($checked) ? array_values(array_intersect(array_keys(bgn_checks()), $checked)) : [];
}

/** May this user tick the steps? Whoever may change the open competition. */
function bgn_may_check($acl) {
    return !bgn_is_volunteer() && subFeatureAcl($acl, AclCompetition, 'cData') >= AclReadWrite;
}

/**
 * The steps of the open competition.
 *
 * 'state' is '' when nothing tells whether the step is done: better no answer than a guess.
 * 'check' is the box of the step: ticked by the organiser, or 'auto' when ianseo itself tells.
 *
 * @param array $checked Steps ticked by the organiser, as bgn_checked() returns them.
 * @return array List of ['key', 'state' => ''|'todo'|'doing'|'done', 'facts' => [[text key, value]],
 *               'check' => null|['text' => text key, 'on' => bool, 'auto' => bool], 'links' => entries,
 *               'folded' => bool, only the title is shown: there is nothing to do]
 */
function bgn_steps($entries, $c, $checked = []) {
    $shooting = $c['scored'] > 0;
    $steps = [];

    $facts = [['FactSessions', $c['sessions']]];
    if ($c['sessionsEmpty']) $facts[] = ['FactSessionsEmpty', $c['sessionsEmpty']];
    $facts[] = ['FactStaff', $c['staff']];
    $steps[] = ['key' => 'Prepare', 'facts' => $facts,
        'state' => $c['sessions'] && !$c['sessionsEmpty'] ? 'done' : 'todo',
        'pages' => ['Tournament/index.php', 'Tournament/ManSessions_kiss.php', 'Tournament/ManLogo.php',
            'Tournament/ManStaffField.php', 'Modules/RoundRobin/Setup.php', 'Scheduler/index.php']];

    $steps[] = ['key' => 'Entries', 'facts' => [['FactArchers', $c['archers']]],
        'state' => !$c['archers'] ? 'todo' : ($shooting ? 'done' : 'doing'),
        'pages' => ['Partecipants/LookupTableLoad.php', 'Partecipants/index.php', 'Partecipants/ListLoad.php',
            'Modules/Sets/FR/Modules/Verification/Verification.php']];

    $placed = $c['archers'] - $c['unplaced'];
    $steps[] = ['key' => 'Targets', 'facts' => $c['archers'] ? [['FactPlaced', $placed . ' / ' . $c['archers']]] : [],
        'state' => !$placed ? ($shooting ? '' : 'todo') : ($c['unplaced'] ? 'doing' : 'done'),
        'pages' => ['Modules/DragDropTarget/Qualification/index.php', 'Partecipants/PrintOut.php']];

    $steps[] = ['key' => 'Scorecards', 'facts' => [], 'state' => 'todo',
        'pages' => ['Qualification/PrintScore.php', 'Modules/Sets/FR/pdf/PrintScore.php', 'Api/ISK-NG/Devices.php',
            'Api/ISK-NG/QRcodes.php', 'Api/ISK-NG/TargetDistanceRequests.php', 'Api/ISK-NG/TargetRequests.php']];

    // Without final rounds there is nothing to prepare; pools have a step of their own.
    $individual = !empty($_SESSION['MenuFinIDo']);
    $team = !empty($_SESSION['MenuFinTDo']);
    $noDuel = !$individual && !$team;
    if (!$noDuel || empty($_SESSION['HasRobin'])) {
        // Some events never get matches, for want of archers: once finals are decided, the step is behind.
        $ready = $noDuel || $c['duels'] && $c['duelsReady'] >= $c['duels'] || $c['finalsOver'] > 0;
        $steps[] = ['key' => 'Duels', 'auto' => $noDuel,
            'facts' => [$noDuel ? ['FactNoFinals', ''] : ['FactDuels', $c['duelsReady'] . ' / ' . $c['duels']]],
            'state' => $ready ? 'done' : ($c['duelsBegun'] ? 'doing' : 'todo'),
            'pages' => array_merge(
                $individual || !$team ? ['Final/Individual/ManTarget.php', 'Final/Individual/ManSchedule.php'] : [],
                $team ? ['Final/Team/ManTarget.php', 'Final/Team/ManSchedule.php'] : [])];
    }

    // Validating the ranking closes the qualification round; without rounds after it, the last day does.
    $closed = $c['finals'] > 0 && !$c['waiting']
        || !empty($_SESSION['MenuRobinOn']) && empty($_SESSION['MenuRobin'])
        || (string)($_SESSION['TourRealWhenTo'] ?? '9999') < date('Y-m-d');
    $steps[] = ['key' => 'Qualification', 'facts' => $c['archers'] ? [['FactScored', $c['scored'] . ' / ' . $c['archers']]] : [],
        'state' => !$shooting ? 'todo' : ($closed ? 'done' : 'doing'),
        'pages' => ['Modules/Sets/FR/Modules/Bslt/index.php', 'Qualification/index_all.php', 'Modules/Barcodes/GetScoreBarCode.php',
            'Api/ISK-NG/Sessions.php', 'Api/ISK-NG/Results.php', 'Qualification/PrintOutAbs.php',
            'Modules/Sets/FR/Modules/AutresTirs/PrnAutresTirs.php']];

    if (!empty($_SESSION['MenuElimDo']) || !empty($_SESSION['MenuElimPoolDo'])) {
        $steps[] = ['key' => 'Eliminations', 'facts' => [], 'state' => '',
            'pages' => ['Final/Individual/AbsIndividual.php', 'Elimination/SetTarget.php', 'Elimination/PrintScore.php',
                'Elimination/index.php', 'Elimination/PrintOut.php']];
    }
    if (!empty($_SESSION['HasRobin'])) {
        $steps[] = ['key' => 'Robin', 'facts' => $c['matches'] ? [['FactMatches', $c['matchesOver'] . ' / ' . $c['matches']]] : [],
            'state' => !$c['matchesOver'] ? 'todo' : ($c['matchesOver'] < $c['matches'] ? 'doing' : 'done'),
            'pages' => ['Modules/RoundRobin/AbsRobin.php', 'Modules/RoundRobin/Grouping.php', 'Modules/RoundRobin/Targets.php',
                'Modules/RoundRobin/PrintScore.php', 'Modules/RoundRobin/InsertPoint.php', 'Modules/RoundRobin/PrintOut.php']];
    }
    if (!$noDuel && !in_array('Duels', $checked, true)) {
        $facts = [];
        if ($c['waiting']) $facts[] = ['FactShootOffs', implode(', ', $c['waiting'])];
        if ($c['finals']) $facts[] = ['FactFinals', $c['finalsOver'] . ' / ' . $c['finals']];
        $steps[] = ['key' => 'Finals', 'facts' => $facts,
            'state' => !$c['finals'] ? 'todo' : ($c['waiting'] || $c['finalsOver'] < $c['finals'] ? 'doing' : 'done'),
            'pages' => array_merge(
                $individual ? ['Final/Individual/AbsIndividual.php', 'Final/Individual/PrintScore.php',
                    'Final/Individual/InsertPoint_Bra.php'] : [],
                $team ? ['Final/Team/AbsTeam.php', 'Final/Team/PrintScore.php', 'Final/Team/InsertPoint_Bra.php'] : [],
                ['Final/PrintOut.php'])];
    }

    $steps[] = ['key' => 'Publish', 'facts' => [], 'state' => 'todo',
        'pages' => ['Tournament/SetCredentials.php', 'Tournament/UploadResults.php', 'Modules/Sets/FR/exports/',
            'Tournament/TournamentExport.php?Complete=1']];

    // A step the user has no page for is not theirs to follow.
    $checks = bgn_checks();
    foreach ($steps as $i => $step) {
        $step['check'] = null;
        $step['folded'] = false;
        if (isset($checks[$step['key']])) {
            // Entries are over once the shooting has begun; prepared matches do not mean "no matches".
            $auto = $step['auto'] ?? ($step['key'] !== 'Duels' && $step['state'] === 'done');
            $on = $auto || in_array($step['key'], $checked, true);
            $step['check'] = ['text' => $checks[$step['key']], 'on' => $on, 'auto' => $auto];
            if ($on) $step['state'] = 'done';
            $step['folded'] = $on && $step['key'] === 'Duels';
        }
        $links = [];
        foreach ($step['pages'] as $path) if ($entry = bgn_find($entries, $path)) $links[] = $entry;
        // "Printout" or "Results" say little out of their menu, nor twice in a step: name the menu too.
        $labels = array_count_values(array_column($links, 'label'));
        foreach ($links as $n => $entry) {
            if ($labels[$entry['label']] > 1 || mb_strpos($entry['url'], '/Api/') !== false) {
                $links[$n]['label'] = $entry['menu'] . ' › ' . $entry['label'];
            }
        }
        if ($links) $steps[$i] = array_diff_key($step, ['pages' => 0, 'auto' => 0]) + ['links' => $links];
        else unset($steps[$i]);
    }
    return array_values($steps);
}
