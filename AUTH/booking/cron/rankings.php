<?php
/**
 * booking/cron/rankings.php — copy of the FFTA national rankings the competitions with minimum
 * scores need (command line; lib/rankings.php).
 *
 * Reads only what an upcoming competition with minima needs, a few hours before its registrations
 * open and until its last day, and only once the federation may have updated a ranking: most runs
 * read nothing and send nothing. Every 30 minutes:
 *   serveur/cron/ianseo-rankings → /etc/cron.d/ianseo-rankings
 * Silent unless something was read or failed (then one line in the log and one in the job journal
 * of the server settings page).
 *
 *   --plan     show what would be read, read nothing
 *   --all      also the competitions whose registrations open later than "rankings.lead_hours"
 *   --max=N    at most N requests to the federation in this run (default "rankings.max_per_run")
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('Cron script: command line only.');
}

$SKIP_AUTH = 1;
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/lib.php';
aut_table_names();
require_once dirname(__DIR__, 2) . '/backup-lib.php';
// Never during the nightly window (core files and tables being updated) or a restore.
if (aut_backup_night_running()) exit(0);
$_SESSION = array();
require_once dirname(__DIR__) . '/lib/rankings.php';

$opts = getopt('', array('plan', 'all', 'max:'));
$planOnly = isset($opts['plan']);
$max = isset($opts['max']) ? max(1, (int) $opts['max']) : null;

$lock = @fopen(__DIR__ . '/.rankings.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    if ($planOnly) echo "Another run is reading the rankings.\n";
    exit(0);
}
@set_time_limit(0);

$plan = bk_rk_plan(bk_rk_competitions(isset($opts['all'])));
if ($planOnly) {
    echo count($plan['comps']) . " competition(s) with minima, " . count($plan['needs']) . " need(s).\n";
    foreach ($plan['comps'] as $tid => $c) {
        echo "  #$tid {$c['code']} season {$c['season']} {$c['disc']}" . ($c['due'] ? '' : ' (registrations open later)') . "\n";
    }
    foreach ($plan['needs'] as $k => $tids) {
        echo "  need $k: " . count(bk_rk_lists_for($k)) . " ranking(s) known\n";
    }
    if (!$plan['todo']) echo "Nothing to read.\n";
    foreach ($plan['todo'] as $t) {
        echo $t['type'] === 'catalog' ? "  read catalogue {$t['season']} {$t['disc']}\n" : "  read ranking {$t['id']} ({$t['season']}, {$t['name']}, {$t['why']})\n";
    }
    exit(0);
}
if (!$plan['todo']) {
    bk_rk_purge();
    exit(0);
}

$say = function ($s) { echo '[' . aut_log_time() . '] Rankings: ' . $s . "\n"; };
$res = bk_rk_run($say, $max, $plan);
if ($res['failed'] !== '') {
    aut_job_log('rankings', 'fail', 'JbRankFail', array('err' => $res['failed']));
    exit(1);
}
if ($res['lists'] > 0 || $res['catalogs'] > 0) {
    aut_job_log('rankings', $res['left'] > 0 ? 'warn' : 'ok', 'JbRankOk', array('lists' => $res['lists'], 'rows' => $res['rows'], 'left' => $res['left']));
}
exit(0);
