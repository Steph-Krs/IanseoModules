<?php
/**
 * mcp/lib/state.php — is the service in order on this server? For the administrator's page and for the
 * "Server state" page. A check that cannot conclude is left out, never guessed.
 */
require_once __DIR__ . '/grants.php';
require_once __DIR__ . '/out.php';
require_once __DIR__ . '/people.php';
require_once __DIR__ . '/tools.php';

/** Name of the owner of a connection, for the administrator. */
function mcp_state_owner($g)
{
    if ($g->MgSpace === 'arch') {
        $a = safe_fetch(safe_r_sql("SELECT BaFamilyName, BaName, BaLicence FROM BookingArchers WHERE BaId = " . intval($g->MgAccount)));
        return $a ? $a->BaFamilyName . ' ' . $a->BaName . ' (' . $a->BaLicence . ')' : '—';
    }
    $u = safe_fetch(safe_r_sql("SELECT AuUsername, AuName FROM AuthUsers WHERE AuId = " . intval($g->MgAccount)));
    return ($u ? ($u->AuName ?: $u->AuUsername) : '—') . ($g->MgSpace === 'org' ? ' — ' . aut_owner_label($g->MgRole, $g->MgScope) : '');
}

/** Answer of the site to itself: [status, headers and body], or null when it cannot be asked. */
function mcp_state_ask($url, $post = null, array $headers = array())
{
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($url);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5, CURLOPT_HTTPHEADER => $headers));
    if ($post !== null) curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post));
    $r = curl_exec($ch);
    $code = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
    curl_close($ch);
    return $r === false || $code === 0 ? null : array($code, (string) $r);
}

/** What an account of the assistants can do: '' when it is as it should be, else 'login' or 'rights'. */
function mcp_state_account($space)
{
    global $CFG;
    $a = mcp_db_account($space);
    if (!$a) return 'login';
    try {
        $db = @mysqli_connect($CFG->R_HOST, $a[0], $a[1], $CFG->DB_NAME);
        if (!$db) return 'login';
        $bad = false;
        // Each of these must be refused by the database itself.
        foreach (array("SELECT AuPassword FROM AuthUsers LIMIT 1", "SELECT EnCode FROM Entries LIMIT 1", "SELECT EnDob FROM Entries LIMIT 1", "SELECT EdExtra FROM ExtraData LIMIT 1", "SELECT LueCode FROM LookUpEntries LIMIT 1",
            "UPDATE BookingCompetitions SET BcOpen = BcOpen WHERE 1 = 0") as $sql) {
            try { if (@mysqli_query($db, $sql)) $bad = true; } catch (\Throwable $e) { /* refused, as expected */ }
        }
        mysqli_close($db);
        return $bad ? 'rights' : '';
    } catch (\Throwable $e) {
        return 'login';
    }
}

/** Tools that wait for something to compare before they open: not a problem, said on the administrator's page. */
function mcp_state_waiting()
{
    $k = mcp_checked();
    $out = array();
    foreach ($k['known'] ? array('arch', 'org') : array() as $s) {
        if (mcp_on($s)) foreach (mcp_tools_written($s) as $n => $t) if (!in_array($n, $k['open'], true) && !in_array($n, $k['closed'], true)) $out[] = mcp_t('Tool_' . $n);
    }
    return $out;
}

/** Problems of the service, worst first: [['text', 'fix' => commands or '']]. */
function mcp_state_problems($network = true)
{
    $c = mcp_conf();
    $out = array();
    $add = function ($key, $fix = '', $a = null) use (&$out) { $out[] = array('text' => mcp_t($key, $a), 'fix' => $fix); };
    $install = "sudo install -m 0750 -o root -g root " . dirname(__DIR__, 2) . "/serveur/bin/ianseo-mcp-db /usr/local/bin/\nsudo ianseo-mcp-db";
    if ($c['archers'] || $c['organisers']) {
        if (stripos((string) safe_fetch(safe_r_sql("SELECT VERSION() AS v"))->v, 'mariadb') === false) $add('StNotMaria');
        else {
            $states = array_filter(array($c['archers'] ? mcp_state_account('arch') : '', $c['organisers'] ? mcp_state_account('org') : ''));
            if (in_array('rights', $states, true)) $add('StRights', $install);
            elseif ($states) $add('StAccounts', $install);
        }
        $k = mcp_checked();
        if (!$k['known']) $add('StNeverChecked', 'sudo -u www-data php ' . dirname(__DIR__, 2) . '/cron/assistants.php --check');
        elseif ($k['closed']) $add('StClosed', $install, implode(', ', array_map(function ($t) { return mcp_t('Tool_' . $t); }, $k['closed'])));
    }
    if (!$network) return $out;
    $fake = str_repeat('A', 22);
    $doc = mcp_state_ask(mcp_base() . '/.well-known/oauth-authorization-server');
    $call = mcp_state_ask(mcp_resource($fake), '{}', array('Content-Type: application/json', 'Authorization: Bearer iam_a_' . str_repeat('A', 43)));
    if ($doc && ($doc[0] !== 200 || strpos($doc[1], '"issuer":"' . mcp_base() . '"') === false) || $call && $call[0] !== 401) {
        $add('StAddresses', "RewriteRule ^/mcp/([A-Za-z0-9_-]{22})$ {$c['root']}Modules/Custom/AUTH/mcp/index.php?c=\$1 [END]\n"
            . "RewriteRule ^/\\.well-known/oauth-protected-resource/mcp/([A-Za-z0-9_-]{22})$ {$c['root']}Modules/Custom/AUTH/mcp/meta.php?doc=resource&c=\$1 [END]\n"
            . "RewriteRule ^/\\.well-known/oauth-authorization-server$ {$c['root']}Modules/Custom/AUTH/mcp/meta.php?doc=server [END]", $c['host']);
    } elseif ($call && strpos($call[1], 'invalid_token') === false) {
        $add('StNoToken', 'SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1');
    }
    if (!$doc && !$call) $add('StUnreachable', '', $c['host']);
    return $out;
}
