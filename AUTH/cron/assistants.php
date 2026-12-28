<?php
/**
 * AUTH module — the assistants' service, on the command line.
 *
 *   --check             every tool, on well-filled samples, under its own database account and under the
 *                       usual one: same answer, or the tool is closed until it is. Every night, by
 *                       maintenance.php.
 *   --health            the server's own checks, brought down to colours and kept for the administrator's
 *                       widget (mcp/lib/bulletin.php). Every night too.
 *   --save-accounts     user, password, user, password on four lines of the standard input, written in
 *                       config.local.json (serveur/bin/ianseo-mcp-db)
 *   --forget-accounts   takes them out again
 *
 * Why compare: a right the account lacks does not always stop a page. Some reads of the module accept to
 * fail, and the answer is then WRONG without any error ("ranking not read yet" for a score that is there).
 */
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('Cron script: command line only.');
}

$SKIP_AUTH = 1;
if (!defined('HTDOCS')) define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/mcp/lib/grants.php');
require_once(dirname(__DIR__) . '/mcp/lib/rpc.php');
require_once(dirname(__DIR__) . '/config-lib.php');
$mode = (string) ($argv[1] ?? '');

/* ---- Accounts ---- */
if ($mode === '--save-accounts' || $mode === '--forget-accounts') {
    $err = '';
    $cfg = aut_cfg_read($err);
    if ($cfg === null) { fwrite(STDERR, $err . "\n"); exit(1); }
    unset($cfg['mcp']);
    if ($mode === '--save-accounts') {
        $in = array_map('trim', array(fgets(STDIN), fgets(STDIN), fgets(STDIN), fgets(STDIN)));
        foreach ($in as $v) if (!preg_match('/^[A-Za-z0-9_]{4,64}$/D', $v)) { fwrite(STDERR, "Four lines expected.\n"); exit(1); }
        $cfg['mcp'] = array('archer_user' => $in[0], 'archer_pass' => $in[1], 'org_user' => $in[2], 'org_pass' => $in[3]);
    }
    if (!aut_cfg_write($cfg, $err)) { fwrite(STDERR, $err . "\n"); exit(1); }
    exit(0);
}

/* ---- One answer, printed: a process of its own, for nothing read under an account to serve the other ---- */
if ($mode === '--one') {
    $q = json_decode((string) base64_decode((string) ($argv[2] ?? '')), true);
    if (!is_array($q) || !mcp_schema_ready()) exit(1);
    ob_start();
    $done = false;
    register_shutdown_function(function () use (&$done) {
        $said = trim(strip_tags((string) ob_get_clean()));
        if (!$done) echo 'STOPPED ' . mb_substr(preg_replace('/\s+/', ' ', $said), 0, 300);
    });
    $g = (object) ($q['grant'] + array('MgId' => 0, 'MgAccount' => 0, 'MgRole' => '', 'MgScope' => ''));
    $who = $g->MgSpace === 'arch' ? safe_fetch(safe_r_sql("SELECT BaId, BaLicence FROM BookingArchers WHERE BaId = " . intval($g->MgAccount))) : null;
    $file = $g->MgSpace === 'arch' ? 'archer' : 'organiser';
    require_once dirname(__DIR__) . '/mcp/lib/tools/' . $file . '.php';
    $tool = call_user_func('mcp_tools_of_' . $file)[$q['tool']];
    try {
        $out = mcp_tool_run(new McpCaller($g, $who), $tool, mcp_args_read($tool['args'], $q['args']), !empty($q['full']));
        unset($out['as_of']);
    } catch (McpRefusal $e) {
        $out = array('refused' => $e->getMessage());
    }
    $done = true;
    ob_clean();
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    ob_flush();
    exit(0);
}

if ($mode === '--health') {
    require_once dirname(__DIR__) . '/mcp/lib/bulletin.php';
    $CFG->ROOT_DIR = mcp_conf()['root'];   // worked out from the address asked, which there is not
    mcp_bulletin_refresh();
    exit(0);
}
if ($mode !== '--check') { fwrite(STDERR, "usage: assistants.php --check | --health\n"); exit(2); }
if (!mcp_schema_ready()) exit(1);

/* ---- Samples: archers and competitions that have something to say ---- */
// A sample that cannot be read is said: without it, its tool would wait for ever.
$rows = function ($sql) {
    $o = array();
    $q = safe_r_sql($sql, false, true);
    if (!$q) echo 'Sample not read: ' . mb_substr(preg_replace('/\s+/', ' ', $sql), 0, 160) . "\n";
    while ($q && ($r = safe_fetch($q))) $o[] = $r;
    return $o;
};
$cases = array();
if (mcp_db_account('arch')) {
    $archers = $rows("SELECT BaId, BaLicence, COUNT(*) AS n FROM BookingArchers INNER JOIN Entries ON EnCode = BaLicence COLLATE " . $rows("SELECT COLLATION_NAME AS c FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Entries' AND COLUMN_NAME = 'EnCode'")[0]->c . " WHERE BaActive = 1 GROUP BY BaId, BaLicence ORDER BY n DESC LIMIT 2");
    $archers = array_merge($archers, $rows("SELECT BaId FROM BookingArchers INNER JOIN BookingWaAthletes ON BxLicence = BaLicence COLLATE utf8mb4_unicode_ci WHERE BaActive = 1 LIMIT 1"));
    $open = $rows("SELECT BcTournament AS t FROM BookingCompetitions INNER JOIN Tournament ON ToId = BcTournament WHERE BcOpen = 1 ORDER BY (BcRankRules IS NOT NULL AND BcRankRules <> '') DESC, ToWhenFrom DESC LIMIT 2");
    foreach ($archers as $a) {
        $g = array('MgSpace' => 'arch', 'MgAccount' => intval($a->BaId));
        foreach (array('my_registrations' => array('when' => 'all'), 'my_results' => array(), 'my_progress' => array(), 'find_competitions' => array('from' => gmdate('Y-m-d', time() - 300 * 86400))) as $t => $args) $cases[] = array($t, $g, $args);
    }
    foreach ($archers ? $open : array() as $c) {
        $cases[] = array('get_competition', array('MgSpace' => 'arch', 'MgAccount' => intval($archers[0]->BaId)), array('id' => intval($c->t)));
    }
    // The minimum scores: a competition, a category and an archer for whom a result was found.
    require_once dirname(__DIR__) . '/booking/lib/minima.php';
    $ranked = $rows("SELECT BaId, BaLicence FROM BookingArchers INNER JOIN BookingRankEntries ON RkLicence = BaLicence COLLATE utf8mb4_unicode_ci WHERE BaActive = 1 GROUP BY BaId, BaLicence ORDER BY COUNT(*) DESC LIMIT 20");
    $found = 0;
    foreach ($ranked ? $rows("SELECT * FROM BookingCompetitions WHERE BcOpen = 1 AND BcRankRules <> '' ORDER BY BcTournament DESC LIMIT 5") : array() as $c) {
        $r = bk_mn_rules($c);
        foreach (array_keys($r ? $r['min'] : array()) as $k) foreach ($ranked as $a) {
            list($d, $cl) = explode('|', $k) + array('', '');
            if ($found >= 3 || empty(bk_mn_check(intval($c->BcTournament), $c, $a->BaLicence, $d, $cl)['best'])) continue;
            $found++;
            $cases[] = array('check_minimum', array('MgSpace' => 'arch', 'MgAccount' => intval($a->BaId)), array('id' => intval($c->BcTournament), 'division' => $d, 'class' => $cl));
        }
    }
}
if (mcp_db_account('org')) {
    $views = $rows("SELECT AsOwnerRole AS r, AsOwnerScope AS s, COUNT(*) AS n FROM AuthShare INNER JOIN Tournament ON ToCode = AsToCode COLLATE utf8mb4_unicode_ci
        WHERE AsOwnerRole <> '' GROUP BY AsOwnerRole, AsOwnerScope ORDER BY n DESC LIMIT 2");
    foreach ($views as $v) {
        $g = array('MgSpace' => 'org', 'MgRole' => $v->r, 'MgScope' => $v->s);
        $w = new McpCaller((object) ($g + array('MgAccount' => 0)), null);
        foreach (array('list_my_competitions' => array('when' => 'all'), 'season_statistics' => array('by' => 'club')) as $t => $args) $cases[] = array($t, $g, $args);
        $in = implode(',', $w->tours() ?: array(0));
        // The best filled one, the one with most payments, the one with most answers, one with rankings.
        $pick = array();
        foreach (array("SELECT EnTournament AS t FROM Entries WHERE EnTournament IN ($in) GROUP BY EnTournament ORDER BY COUNT(*) DESC LIMIT 1",
            "SELECT BlgTournament AS t FROM BookingLedger WHERE BlgTournament IN ($in) GROUP BY BlgTournament ORDER BY COUNT(*) DESC LIMIT 1",
            "SELECT BqTournament AS t FROM BookingSurveys WHERE BqTournament IN ($in) GROUP BY BqTournament ORDER BY COUNT(*) DESC LIMIT 1") as $sql) foreach ($rows($sql) as $r) $pick[intval($r->t)] = true;
        foreach (array_keys($pick) as $t) foreach (array('competition_overview', 'competition_checks', 'competition_payments', 'satisfaction_survey') as $n) $cases[] = array($n, $g, array('id' => $t));
        foreach ($rows("SELECT ToId, IndEvent FROM Tournament INNER JOIN BookingCompetitions ON BcTournament = ToId AND BcPublishLevel >= 2
            INNER JOIN Individuals ON IndTournament = ToId AND IndRank > 0 WHERE ToId IN ($in) AND ToOnlineId > 0 AND ToWhenTo < CURDATE() ORDER BY ToWhenFrom DESC LIMIT 1") as $r) {
            $cases[] = array('competition_results', $g, array('id' => intval($r->ToId)));
            foreach (array('qualification', 'final') as $ph) $cases[] = array('competition_results', $g, array('id' => intval($r->ToId), 'event' => $r->IndEvent, 'phase' => $ph));
        }
    }
}

$command = function (array $c, $full) {
    $cmd = escapeshellarg(PHP_BINARY) . ' -d display_startup_errors=0 ' . (getenv('MCP_PHP_ARGS') ?: '') . ' ' . escapeshellarg(__FILE__) . ' --one '
        . escapeshellarg(base64_encode(json_encode(array('tool' => $c[0], 'grant' => $c[1], 'args' => $c[2], 'full' => $full))));
    return $cmd . (DIRECTORY_SEPARATOR === '\\' ? ' 2>NUL' : ' 2>/dev/null');
};
require_once dirname(__DIR__) . '/mcp/lib/tools/organiser.php';   // loads the archer's too
$all = mcp_tools_of_organiser() + mcp_tools_of_archer();
$closed = $open = array();
$n = 0;
foreach (array_chunk($cases, 3) as $some) {
    // Six short processes at a time.
    $run = $said = array();
    foreach ($some as $i => $c) foreach (array(true, false) as $full) $run[] = array($i, popen($command($c, $full), 'r'));
    foreach ($run as $r) {
        $said[$r[0]][] = $r[1] ? trim((string) stream_get_contents($r[1])) : '';
        if ($r[1]) pclose($r[1]);
    }
    foreach ($some as $i => $c) {
        list($a, $b) = $said[$i];
        $n++;
        $same = $a === $b && strpos($a, 'STOPPED') !== 0 && $a !== '';
        if (!$same) $closed[$c[0]] = true;
        // The same nothing on both sides proves nothing: the part named by the tool must hold something.
        $proof = $all[$c[0]]['proof'] ?? '';
        $says = $same && $proof !== '' && !empty(json_decode($a, true)[$proof]);
        if ($says) $open[$c[0]] = true;
        if (getenv('MCP_VERBOSE') || !$same) {
            echo ($same ? ($says ? 'ok       ' : 'nothing  ') : 'DIFFERENT') . ' ' . $c[0] . ' ' . json_encode($c[2]) . ' ' . mb_strlen($a) . ' / ' . mb_strlen($b)
                . ($same ? '' : ' ' . (strpos($a, 'STOPPED') === 0 ? 'usual account: ' . mb_substr($a, 0, 300) : mb_substr($b, 0, 200))) . "\n";
        }
    }
}
// Nothing to compare (new server, no account): nothing is known, the service stays closed.
if ($n > 0) SetParameter('AutMcpCheck', json_encode(array('at' => time(), 'version' => mcp_version(), 'n' => $n, 'open' => array_keys(array_diff_key($open, $closed)), 'closed' => array_keys($closed))));
echo '[' . aut_log_time() . "] Assistants: $n answer(s) compared, " . ($closed ? 'CLOSED: ' . implode(', ', array_keys($closed)) : ($n > 0 ? 'all the same.' : 'nothing to compare.')) . "\n";
exit($closed ? 1 : 0);
