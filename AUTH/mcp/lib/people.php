<?php
/**
 * mcp/lib/people.php — what the database lets a tool see.
 *
 * Tools run under a MySQL account of their own (serveur/bin/ianseo-mcp-db), one for the archers, one for
 * the organisers: it can only read, and has NO right on the tables that carry people. The rows a call
 * may see are read first under the usual account, then put in temporary tables of the same names, which
 * hide the real ones for this connection. The functions of the module run unchanged, and a mistake
 * in a tool cannot give someone else's row: the database does not have it to give.
 *
 *  archer     — their own rows, by their licence;
 *  organiser  — the rows of ONE competition of theirs, without names, birth dates nor licences (the
 *               same person keeps the same number, or an archer entered twice would go unseen).
 *
 * Needs MariaDB: MySQL cannot read a temporary table twice in one query.
 */

/** Tables that carry people => column holding their licence. */
const MCP_PEOPLE = array(
    'Entries' => 'EnCode', 'BookingRegistrations' => 'BrLicence', 'BookingArchers' => 'BaLicence', 'BookingWaitlist' => 'BwLicence',
    'BookingPalmares' => 'BpLicence', 'BookingSeasonGoals' => 'BgLicence', 'BookingWaAthletes' => 'BxLicence',
    'BookingRankEntries' => 'RkLicence', 'LookUpEntries' => 'LueCode',
);

/** Columns kept of the other participants of a competition, to count its places. */
const MCP_HEADS = 'EnId, EnTournament, EnAthlete, EnDivision, EnClass';

/** Statement that creates the temporary twin of a table: [statement, rows]. */
function mcp_twin($table, array $rows = array())
{
    $ddl = safe_fetch_assoc(safe_r_sql("SHOW CREATE TABLE $table"))['Create Table'];
    // Rows come incomplete on purpose: no uniqueness to respect, no reference to other tables.
    $ddl = preg_replace(array('/^CREATE TABLE/', '/,\s*CONSTRAINT [^\n]+/', '/\n(\s*)UNIQUE KEY/'), array('CREATE TEMPORARY TABLE', '', "\n$1KEY"), $ddl);
    return array($ddl, $rows);
}

/** Rows of a query, as arrays. */
function mcp_rows($sql)
{
    $out = array();
    $q = safe_r_sql($sql);
    while ($x = safe_fetch_assoc($q)) $out[] = $x;
    return $out;
}

/** The archer's own rows of the given tables; $tour > 0 adds the heads of that competition. */
function mcp_twins_of_archer(array $tables, $licence, $tour = 0)
{
    $lic = StrSafe_DB($licence);
    $out = array();
    foreach ($tables as $t) $out[$t] = mcp_twin($t, mcp_rows("SELECT * FROM $t WHERE " . MCP_PEOPLE[$t] . " = $lic"));
    if ($tour > 0) {
        if (!isset($out['Entries'])) $out['Entries'] = mcp_twin('Entries');
        $own = in_array('Entries', $tables, true) ? " AND EnCode <> $lic" : '';   // their own rows are there already
        foreach (mcp_rows("SELECT " . MCP_HEADS . " FROM Entries WHERE EnTournament = " . intval($tour) . $own) as $x) $out['Entries'][1][] = $x;
    }
    return $out;
}

/**
 * Tables a tool of the organisers may ask for, limited to one competition: 'tour' = its column, 'code' =
 * columns that hold a licence, 'keep' = the only other columns kept as they are. Everything else
 * takes its default value: a column added one day is left out, not let through.
 */
const MCP_TOUR_TWINS = array(
    'Entries' => array('tour' => 'EnTournament', 'code' => array('EnCode'), 'keep' => array('EnId', 'EnTournament', 'EnDivision', 'EnClass',
        'EnSubClass', 'EnAgeClass', 'EnCountry', 'EnIocCode', 'EnSubTeam', 'EnCountry2', 'EnCountry3', 'EnAthlete', 'EnSex', 'EnClassified',
        'EnWChair', 'EnSitting', 'EnIndClEvent', 'EnTeamClEvent', 'EnIndFEvent', 'EnTeamFEvent', 'EnTeamMixEvent', 'EnDoubleSpace', 'EnPays',
        'EnStatus', 'EnTargetFace', 'EnTimestamp')),
    'BookingRegistrations' => array('tour' => 'BrTournament', 'code' => array('BrLicence'), 'keep' => array('BrId', 'BrEnId', 'BrTournament',
        'BrByRole', 'BrWantLetter', 'BrValidated', 'BrDivision', 'BrClass', 'BrSession', 'BrFace', 'BrCreated', 'BrLicHold', 'BrHoldSession')),
    'BookingLedger' => array('tour' => 'BlgTournament', 'code' => array('BlgAccount'), 'keep' => array('BlgId', 'BlgTournament', 'BlgKind',
        'BlgAmount', 'BlgMethod', 'BlgGroup', 'BlgCancels', 'BlgCancelled', 'BlgOrder', 'BlgStand', 'BlgStatus', 'BlgWhen', 'BlgCreated')),
    'BookingPayments' => array('tour' => 'PyTournament', 'code' => array('PyLicence'), 'keep' => array('PyId', 'PyTournament', 'PyPaid', 'PyMethod',
        'PyPaidAt', 'PyLedger')),
    'ShopOrders' => array('tour' => 'ShTournament', 'code' => array('ShLicence'), 'keep' => array('ShId', 'ShTournament', 'ShStand', 'ShCustKind',
        'ShGuest', 'ShChannel', 'ShStatus', 'ShPayMode', 'ShPayState', 'ShTotal', 'ShPaid', 'ShCreated', 'ShLegacy')),
);

/**
 * Stand-in for a licence, always the same for the same one, in the shape of a licence (some functions
 * check it). The technical accounts of the journal (counter, guests, entry without a licence) are kept.
 */
function mcp_alias($code)
{
    static $seen = array();
    $code = trim((string) $code);
    if ($code === '' || preg_match('/^(C|G\d+|#\d+)$/D', $code)) return $code;
    $k = mb_strtoupper($code);
    if (!isset($seen[$k])) $seen[$k] = sprintf('%07dZ', count($seen) + 1);
    return $seen[$k];
}

/**
 * Names of the entries of a competition whose results are public: whole for adults, reduced to initials
 * for whoever is under 18 today, shoots in (or belongs to) an age class that ends before 18, or has no
 * birth date (nothing says they are an adult). Done here, before the change of account: the tool, and the database it reads, never hold a young archer's name.
 */
function mcp_public_names($tour)
{
    $young = array();
    foreach (mcp_rows("SELECT ClId, ClAgeTo FROM Classes WHERE ClTournament = " . intval($tour)) as $c) {
        if (intval($c['ClAgeTo']) > 0 && intval($c['ClAgeTo']) < 18) $young[(string) $c['ClId']] = true;
    }
    $limit = gmdate('Y-m-d', strtotime('-18 years'));
    return function (array $x) use ($young, $limit) {
        $minor = isset($young[(string) $x['EnClass']]) || isset($young[(string) $x['EnAgeClass']]) || (string) $x['EnDob'] < '1900' || (string) $x['EnDob'] > $limit;
        $n = array();
        foreach (array('EnFirstName', 'EnName') as $c) {
            $v = trim((string) $x[$c]);
            $n[$c] = $minor && $v !== '' ? mb_substr($v, 0, 1) . '.' : $v;
        }
        return $n + array('EnNameOrder' => $x['EnNameOrder']);
    };
}

/** Twins of the given tables for one competition, without anything that names a person. $names: with the names (published results). */
function mcp_twins_of_tour(array $tables, $tour, $names = false)
{
    $out = array();
    $named = $names ? mcp_public_names($tour) : null;
    foreach ($tables as $t) {
        $d = MCP_TOUR_TWINS[$t] ?? null;
        if (!$d) { $out[$t] = mcp_twin($t); continue; }   // empty twin: nothing of that table is needed
        $rows = array();
        foreach (mcp_rows("SELECT * FROM $t WHERE {$d['tour']} = " . intval($tour)) as $x) {
            $r = array_intersect_key($x, array_flip($d['keep']));
            foreach ($d['code'] as $c) $r[$c] = mcp_alias($x[$c]);
            if ($named && $t === 'Entries') $r = $named($x) + $r;
            $rows[] = $r;
        }
        $out[$t] = mcp_twin($t, $rows);
    }
    return $out;
}

/** Credentials of the account of a space, or null while serveur/bin/ianseo-mcp-db has not been run. */
function mcp_db_account($space)
{
    $c = (array) (aut_local_config()['mcp'] ?? array());
    $k = $space === 'arch' ? 'archer' : 'org';
    $u = (string) ($c[$k . '_user'] ?? '');
    $p = (string) ($c[$k . '_pass'] ?? '');
    return $u !== '' && $p !== '' ? array($u, $p) : null;
}

/** From here to the end of the request, the usual account writes nothing either (health of the server). */
function mcp_read_only()
{
    safe_r_sql("SET SESSION TRANSACTION READ ONLY");
    safe_w_sql("SET SESSION TRANSACTION READ ONLY");
}

/**
 * From here to the end of the request, both connections of the core belong to the account of the space:
 * temporary tables first (creating one is refused afterwards), then read only, no query over 3 seconds.
 */
function mcp_switch($space, array $twins, $full = false)
{
    global $CFG, $READ_CON, $WRIT_CON;
    // $full: the nightly comparison (cron/assistants.php), same steps under the usual account.
    $a = $full ? array($CFG->R_USER, $CFG->R_PASS) : mcp_db_account($space);
    if (!$a) return false;
    safe_close();
    $READ_CON = $WRIT_CON = '';
    list($CFG->R_USER, $CFG->R_PASS) = $a;
    list($CFG->W_USER, $CFG->W_PASS) = $a;
    foreach ($twins as $table => $d) {
        safe_r_sql($d[0]);
        $by = array();
        foreach ($d[1] as $x) $by[implode(',', array_keys($x))][] = '(' . implode(',', array_map(function ($v) { return $v === null ? 'NULL' : StrSafe_DB($v); }, $x)) . ')';
        foreach ($by as $cols => $vals) foreach (array_chunk($vals, 200) as $some) safe_r_sql("INSERT INTO $table ($cols) VALUES " . implode(',', $some));
    }
    safe_r_sql("SET SESSION max_statement_time = 3");
    safe_r_sql("SET SESSION TRANSACTION READ ONLY");
    safe_w_sql("SET SESSION max_statement_time = 3");
    safe_w_sql("SET SESSION TRANSACTION READ ONLY");
    if (function_exists('bk_rcache')) bk_rcache(null);   // nothing read under the other account is reused
    return true;
}
