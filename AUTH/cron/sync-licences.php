<?php
/**
 * AUTH module — synchronisation of the FFTA licences by cron (command line only).
 *
 * Downloads parametres_ianseo.ffta from the officers' space with a service account
 * (config.local.json → "licsync") and imports it into LookUpEntries. The organisers thus
 * never have to synchronise by themselves: the licensee lookup database is kept up to date
 * on the server side.
 *
 * The work itself is in licsync-lib.php, shared with the "Update now" button of admin/config.php.
 *
 * Run every night by cron/maintenance.php (03:15), and in the morning by serveur/cron/ianseo-licences
 * with --if-new: the federation publishes its file ONCE a day, at 08:00 (config.local.json →
 * licsync.publish_at). The night alone would leave up to two days between a licence taken and
 * the server knowing it — the archer arriving at the check-in desk the morning after included.
 *
 *   --if-new  morning run: nothing at all once the file of the day is in (imported after
 *             publish_at today); otherwise the file is downloaded, and imported only when it
 *             changed — several runs a morning cost one download each until the federation
 *             publishes.
 *
 * Without --if-new (the night): a file identical to the last one imported is not imported again
 * (about 50 s of writes saved), the statuses of the registrations are checked all the same.
 *
 * config.local.json (chmod 600):
 *   { "licsync": { "username": "service-account", "password": "…", "otp_secret": "" } }
 *
 * otp_secret: the base32 key shown under the QR code when MFA is enabled on the officers'
 * space; the cron computes the code of the moment from it. Needs the server clock in sync (NTP).
 * The older "otp" key (a fixed code) is still read, but a time-based code expires in 30 s.
 */

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('Cron script: command line only.');
}

$SKIP_AUTH = 1;   // no web bootstrap in CLI
define('HTDOCS', dirname(__DIR__, 4));
require_once(HTDOCS . '/config.php');
require_once(dirname(__DIR__) . '/lib.php');
aut_table_names();   // module updated since the last page opened: see names-lib.php
require_once(dirname(__DIR__) . '/licsync-lib.php');

ini_set('memory_limit', '512M');

$ifNew = in_array('--if-new', $argv ?? array(), true);
// The morning runs follow the box of the server settings page, like the night (which does not
// call this script at all when it is unticked).
if ($ifNew && !aut_licsync_enabled()) exit(0);

// LOCAL time (ianseo forces PHP to UTC) — see aut_log_time().
$res = aut_licsync_run($ifNew, function ($msg) { echo '[' . aut_log_time() . '] ' . $msg . "
"; });
if ($res['status'] === 'fail') exit(1);
if ($res['status'] === 'ok' || $res['status'] === 'warn') {
    // Log retention (canonical daily job). The bootstrap also does it at most once a day.
    if (function_exists('aut_log_purge')) {
        aut_log_purge();
        echo '[' . aut_log_time() . '] Logs purged (retention).' . "
";
    }
    echo '[' . aut_log_time() . '] Synchronisation done.' . "
";
}
exit(0);
