<?php
/**
 * Teams of the open training, composed or changed at any time: before the
 * qualification round, during it, or once it is over and the coach knows who
 * shot well. The team brackets are filled afterwards, on the ranking page.
 */

require_once __DIR__ . '/lib/boot.php';
$tourId = trn_require_tour();
$run = trn_run($tourId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!trn_token_ok()) {
        trn_flash(trn_text('ErrToken'), 'err');
        trn_redirect('teams.php');
    }
    // "Remove the team" on a saved team: removed at once (the browser asked for confirmation), the others as saved.
    $delKind = (string)($_POST['delete_kind'] ?? '');
    if ($delKind === 'team' || $delKind === 'mixed') {
        $keep = ['team' => [], 'mixed' => []];
        foreach (trn_teams($tourId) as $k => $teams) {
            foreach ($teams as $id => $t) {
                if ($k === $delKind && $id === intval($_POST['delete_id'] ?? 0)) continue;
                $keep[$k][] = ['id' => $id, 'name' => $t['name'], 'members' => $t['members']];
            }
        }
        trn_teams_save($tourId, $keep);
        if ($run && intval($run->RnQualSim)) trn_simulate_qualification($tourId);
        trn_flash(trn_text('TeamRemoved'));
        trn_redirect('teams.php');
    }
    $posted = trn_teams_from_post($_POST);
    // "Save the team" next to one team: only that one changes, the others stay as saved.
    $only = (string)($_POST['only_kind'] ?? '');
    if ($only === 'team' || $only === 'mixed') $posted = trn_teams_merge_one($tourId, $posted, $only, intval($_POST['only_idx'] ?? 0));
    trn_teams_save($tourId, $posted);
    if ($run && intval($run->RnQualSim)) trn_simulate_qualification($tourId);
    trn_flash(trn_text('Saved'));
    trn_redirect('teams.php');
}

$kinds = trn_team_kinds($tourId);
$people = $meta = [];
foreach (trn_entries($tourId) as $e) {
    $people[(string)$e->EnId] = trim($e->EnFirstName . ' ' . $e->EnName) . ' (' . $e->EnDivision . $e->EnClass . ')';
    $meta[(string)$e->EnId] = ['c' => $e->EnDivision . $e->EnClass, 'r' => $e->GhostKind === null ? 1 : 0];
}

trn_page_open(trn_text('TeamsTitleAll'), ['assets/training.js'], '', ['dashboard.php', trn_text('BackDashboard')]);

if (!$kinds['team'] && !$kinds['mixed']) {
    echo '<p class="trn-note">' . trn_t('TeamsNone') . '</p>';
} else {
    echo '<p class="trn-lead">' . trn_t('TeamsHelp') . '</p>';
    echo '<form method="post" id="trn-teams-form">' . trn_token_field()
        . '<input type="hidden" name="only_kind" value=""><input type="hidden" name="only_idx" value="">'
        . '<input type="hidden" name="delete_kind" value=""><input type="hidden" name="delete_id" value="">'
        . trn_teams_editor($kinds, trn_teams($tourId), $people, trn_team_events($tourId), $meta)
        . '<p class="trn-submit"><button type="submit" class="trn-btn trn-primary">' . trn_t('Save') . '</button></p></form>';
}

trn_page_close();
