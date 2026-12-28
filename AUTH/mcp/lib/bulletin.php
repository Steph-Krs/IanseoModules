<?php
/**
 * mcp/lib/bulletin.php — the server's health in one colour per theme, for the administrator's phone.
 *
 * Colours and dates only, on purpose. The "Server state" page names versions, open flaws, paths and
 * missing protections: outside, that is a plan of attack. So updates, protections and settings make ONE theme,
 * green or orange, which does not say which of them it is about: orange there means "go and see the page".
 *
 * Whoever asks for the bulletin (the widget) only READS. Nights, backups, licences and room are
 * a few light reads. The checks of the server itself write a test file and ask the site its own pages:
 * they are run by the nightly maintenance and by the administrator's own pages, and kept in Parameters.
 * "settings" looks at the PHP of the web server, which the command line does not share: only a page works
 * it out, and the night leaves it as it is.
 */
require_once __DIR__ . '/schema.php';
require_once dirname(__DIR__, 2) . '/health-lib.php';
require_once dirname(__DIR__, 2) . '/backup-lib.php';

const BULLETIN_OLD_H = 54;  // two nights missed: a colour kept for longer says nothing any more
const BULLETIN_S = 21600;   // 6 h: age from which the administrator's page runs the checks again

/** The worst of several colours; null ones do not count. */
function mcp_worst(...$colours)
{
    $order = array('green' => 0, 'orange' => 1, 'red' => 2);
    $worst = null;
    foreach ($colours as $c) if ($c !== null && ($worst === null || $order[$c] > $order[$worst])) $worst = $c;
    return $worst;
}

/** Colour of an age in hours: fine up to $ok, late up to $late. */
function mcp_age_colour($hours, $ok, $late)
{
    return $hours <= $ok ? 'green' : ($hours <= $late ? 'orange' : 'red');
}

/** Latest line of a job of the nightly log: [status, hours], or null. */
function mcp_last_job($job)
{
    $r = safe_fetch(safe_r_sql("SELECT AjStatus, TIMESTAMPDIFF(MINUTE, AjWhen, UTC_TIMESTAMP()) / 60 AS h FROM AuthJobs
        WHERE AjJob = " . StrSafe_DB($job) . " AND AjStatus <> 'skip' ORDER BY AjId DESC LIMIT 1"));
    return $r ? array((string) $r->AjStatus, (float) $r->h) : null;
}

/** Colour of a nightly job: failed or missing for two nights is red. */
function mcp_job_colour($job)
{
    if (!$job) return 'red';
    return mcp_worst(mcp_age_colour($job[1], 30, 54), $job[0] === 'ok' ? 'green' : 'orange');
}

/** What the server does by itself, read now. Themes that do not apply to this server are left out. */
function mcp_bulletin_live()
{
    $all = aut_local_config();
    $m = (array) ($all['maintenance'] ?? array());
    $steps = (array) ($m['steps'] ?? array());
    $out = array();
    if (trim((string) ($m['on'] ?? '')) !== '') {
        $out['night'] = mcp_job_colour(mcp_last_job('maintenance'));
        if (!empty($steps['licences'])) $out['licences'] = mcp_job_colour(mcp_last_job('licences'));
    }
    $c = aut_backup_config($all);
    if (!$c['enabled']) {
        $out['backups'] = 'red';
    } else {
        $last = array();
        foreach (aut_backup_list($c['dir']) as $b) if (!isset($last[$b['kind']])) $last[$b['kind']] = (time() - $b['time']) / 3600;
        $online = $c['remote'] !== '' ? mcp_last_job('online-backup') : null;
        $out['backups'] = mcp_worst(isset($last['db']) ? mcp_age_colour($last['db'], 30, 54) : 'red',
            aut_backup_live_late($last['live'] ?? null) ? 'orange' : null, $online && $online[0] !== 'ok' ? 'orange' : null);
    }
    $free = null;
    foreach (array_filter(array($GLOBALS['CFG']->DOCUMENT_PATH, $c['dir'])) as $d) {
        $f = @disk_free_space($d);
        $t = @disk_total_space($d);
        if ($f !== false && $t > 0) $free = $free === null ? $f / $t : min($free, $f / $t);
    }
    if ($free !== null) $out['room'] = $free < 0.05 ? 'red' : ($free < 0.15 ? 'orange' : 'green');
    return $out;
}

/** What was kept of the checks of the server: theme => [colour, time]. */
function mcp_bulletin_kept()
{
    $k = json_decode((string) GetParameter('AutMcpHealth', false, ''), true);
    return array_filter(is_array($k) ? $k : array(), function ($x) { return is_array($x) && count($x) === 2; });
}

/** Colour of the settings, from the lines of the "Server state" page ($checks). */
function mcp_bulletin_settings(array $checks)
{
    foreach ($checks as $i) if ($i['level'] === 'warn') return 'orange';
    return 'green';
}

/** Colour of a question the site asks its own web server: the doors that hand a file out, or null when nobody answered. */
function mcp_bulletin_doors($open)
{
    return $open === null ? 'orange' : ($open ? 'red' : 'green');
}

/** Keeps new colours, with the time they were worked out. */
function mcp_bulletin_keep(array $colours)
{
    $kept = mcp_bulletin_kept();
    foreach ($colours as $k => $colour) $kept[$k] = array($colour, time());
    SetParameter('AutMcpHealth', json_encode($kept));
}

/** Runs the checks of the server and keeps their colours. Never called for the widget. */
function mcp_bulletin_refresh()
{
    $sec = aut_health_php_flaws();
    $flaws = $sec ? aut_health_flaws_item($sec, '') : null;
    $rs = safe_r_sql("SELECT 1 AS x FROM AuthLog WHERE AlEvent = 'MCP_REUSE' AND AlWhen > UTC_TIMESTAMP() - INTERVAL 3 DAY LIMIT 1", false, true);
    $reuse = $rs && safe_fetch($rs);
    $new = array(
        'updates' => mcp_worst('green', $flaws && $flaws['level'] === 'warn' ? 'orange' : null, aut_health_stale_files() ? 'orange' : null),
        'security' => mcp_worst($reuse ? 'orange' : 'green', mcp_bulletin_doors(aut_health_open_files()), mcp_bulletin_doors(aut_health_open_media())),
    );
    if (php_sapi_name() !== 'cli') $new['settings'] = mcp_bulletin_settings(aut_health_checks());
    mcp_bulletin_keep($new);
}

/** For the administrator's own page: the checks again when they are missing or old. */
function mcp_bulletin_fresh()
{
    $kept = mcp_bulletin_kept();
    foreach (array('updates', 'security', 'settings') as $k) {
        if (time() - intval($kept[$k][1] ?? 0) > BULLETIN_S) { mcp_bulletin_refresh(); return; }
    }
}

/**
 * The bulletin: ['overall' => colour, 'themes' => [['id', 'name', 'colour', 'checked_at']], 'as_of'], names in the
 * language of the request, dates in UTC. Reads only.
 */
function mcp_bulletin()
{
    $all = array();
    foreach (mcp_bulletin_live() as $k => $colour) $all[$k] = array($colour, time());
    // Green only when every check said so, and lately. Its date is the one of the checks of the night, not of
    // the settings, which only a page looks at.
    $kept = mcp_bulletin_kept();
    $at = min(intval($kept['updates'][1] ?? 0), intval($kept['security'][1] ?? 0));
    $all['site'] = array($at > time() - BULLETIN_OLD_H * 3600 && !array_diff(array_column($kept, 0), array('green')) ? 'green' : 'orange', $at);
    $themes = $colours = array();
    foreach (array('night', 'backups', 'licences', 'room', 'site') as $k) {
        if (!isset($all[$k])) continue;
        $colours[] = $all[$k][0];
        $themes[] = array('id' => $k, 'name' => mcp_t('Theme' . mb_convert_case($k, MB_CASE_TITLE)), 'colour' => $all[$k][0], 'checked_at' => $all[$k][1] ? gmdate('Y-m-d\TH:i:s\Z', $all[$k][1]) : null);
    }
    return array('overall' => mcp_worst(...$colours), 'themes' => $themes, 'as_of' => gmdate('Y-m-d\TH:i:s\Z'));
}
