<?php
/**
 * mcp/lib/tools/organiser.php — what the assistant of a club, a committee or the federation may read:
 * figures of the competitions their structure sees on the site. Never a name, a licence nor a birth
 * date; the names of the results only once the competition is over and published.
 *
 * The database account of these tools cannot read the columns that name a person. Where a function of
 * the module needs them, it works on a copy limited to the competition asked, without them (people.php).
 */
require_once __DIR__ . '/archer.php';   // common fields and words
require_once dirname(__DIR__, 3) . '/booking/lib/targets.php';
require_once dirname(__DIR__, 3) . '/booking/lib/payment.php';
require_once dirname(__DIR__, 3) . '/booking/lib/survey.php';

/** Under this number of persons, a figure points at somebody. */
const MCP_FEW = 5;

/** Rows of the competitions of the structure ($only: one of them), with their figures, by date. */
function mcp_org_rows(McpCaller $who, $only = 0)
{
    $ids = $only ? array($only) : $who->tours();
    if (!$ids) return array();
    $in = implode(',', array_map('intval', $ids));
    $n = array();
    $rs = safe_r_sql("SELECT EnTournament, COUNT(*) AS n FROM Entries WHERE EnTournament IN ($in) AND EnAthlete = 1 GROUP BY EnTournament");
    while ($r = safe_fetch($rs)) $n[intval($r->EnTournament)] = intval($r->n);
    $cap = array();
    $rs = safe_r_sql("SELECT SesTournament, COUNT(*) AS d, SUM(SesTar4Session * SesAth4Target) AS n FROM Session
        WHERE SesTournament IN ($in) AND SesType = 'Q' GROUP BY SesTournament");
    while ($r = safe_fetch($rs)) $cap[intval($r->SesTournament)] = array(intval($r->d), intval($r->n));
    $out = array();
    $rs = safe_r_sql("SELECT ToId, ToCode, ToName, ToWhere, ToVenue, ToComDescr, ToCommitee, ToWhenFrom, ToWhenTo, ToType, ToTypeSubRule, ToTypeName, BcPublishLevel
        FROM Tournament LEFT JOIN BookingCompetitions ON BcTournament = ToId WHERE ToId IN ($in) ORDER BY ToWhenFrom, ToId");
    while ($r = safe_fetch($rs)) {
        $r->N = $n[intval($r->ToId)] ?? 0;
        list($r->Departures, $r->Places) = $cap[intval($r->ToId)] ?? array(0, 0);
        $out[] = $r;
    }
    return $out;
}

/** Address of a page of the organiser for one competition: it opens it first. */
function mcp_org_page($tour = 0)
{
    return mcp_base() . mcp_conf()['root'] . ($tour ? 'Common/TourOn.php?ToId=' . intval($tour) : '');
}

function mcp_org_fields($r)
{
    static $level = array(1 => 'closed', 2 => 'simple', 3 => 'detailed');
    return mcp_some(mcp_comp_fields($r) + array('code' => mcp_clean($r->ToCode, 20), 'online_registration' => $level[intval($r->BcPublishLevel)] ?? null)
        + array('entries' => $r->N, 'departures' => $r->Departures, 'places' => $r->Places ?: null));
}

function mcp_list_my_competitions(McpCaller $who, array $a)
{
    $when = $a['when'] ?? 'upcoming';
    $today = bk_today();
    $rows = array_values(array_filter(mcp_org_rows($who), function ($r) use ($a, $when, $today) {
        $from = mb_substr((string) $r->ToWhenFrom, 0, 10);
        $over = bk_is_finished($r->ToWhenTo);
        $is = $over ? 'past' : ($from <= $today ? 'running' : 'upcoming');
        return ($when === 'all' || $when === $is) && (!isset($a['season']) || bk_stats_season($from) === $a['season'])
            && (!isset($a['discipline']) || mcp_comp_fields($r)['discipline'] === $a['discipline']);
    }));
    if ($when !== 'upcoming') $rows = array_reverse($rows);
    return mcp_paged($rows, $a['page'] ?? 1, 'mcp_org_fields') + array('page_url' => mcp_org_page());
}

/**
 * Entries of a competition counted along one line at a time: crossed, two of them could name someone.
 * $few: what counts fewer than MCP_FEW persons is put together, without its name.
 */
function mcp_count_by($tour, $what, $few = false)
{
    $by = array(
        'bow' => "COALESCE(NULLIF(DivDescription, ''), EnDivision)", 'category' => "COALESCE(NULLIF(ClDescription, ''), EnClass)",
        'sex' => "IF(EnSex = 1, 'women', 'men')", 'club' => "CONCAT(COALESCE(CoCode, ''), ' ', COALESCE(CoName, ''))",
        'department' => "MID(COALESCE(CoCode, ''), 3, 2)",
    );
    $out = array();
    $rs = safe_r_sql("SELECT {$by[$what]} AS k, COUNT(*) AS n FROM Entries
        LEFT JOIN Divisions ON DivTournament = EnTournament AND DivId = EnDivision
        LEFT JOIN Classes ON ClTournament = EnTournament AND ClId = EnClass
        LEFT JOIN Countries ON CoId = EnCountry
        WHERE EnTournament = " . intval($tour) . " AND EnAthlete = 1 GROUP BY k ORDER BY n DESC, k LIMIT " . MCP_ROWS);
    $rest = 0;
    while ($r = safe_fetch($rs)) {
        if ($few && intval($r->n) < MCP_FEW) $rest += intval($r->n);
        else $out[] = array('name' => mcp_clean($r->k, 80), 'entries' => intval($r->n));
    }
    if ($rest) $out[] = array('name' => 'others (fewer than ' . MCP_FEW . ' each)', 'entries' => $rest);
    return $out;
}

function mcp_competition_overview(McpCaller $who, array $a)
{
    $id = $a['id'];
    $rows = mcp_org_rows($who, $id);
    $cfg = bk_comp_config($id);
    $w = safe_fetch(safe_r_sql("SELECT COUNT(*) AS n FROM BookingWaitlist WHERE BwTournament = $id AND BwStatus = 0"));
    $deps = array();
    foreach (bk_comp_sessions_read($id) as $s) $deps[intval($s->SesOrder)] = array(intval($s->Places), intval($s->Pris));
    $departures = mcp_departures($id, $cfg);
    foreach ($departures as &$d) list($d['places'], $d['entries']) = $deps[$d['number']];
    unset($d);
    $comp = mcp_org_fields($rows[0]);
    $para = !empty($comp['para']);   // there, a category IS a disability: a small one would point at somebody's health
    return array('competition' => $comp, 'departures' => $departures, 'to_validate' => bk_pending_count($id), 'waiting' => intval($w->n),
        'by_bow' => mcp_count_by($id, 'bow', $para), 'by_category' => mcp_count_by($id, 'category', $para), 'by_sex' => mcp_count_by($id, 'sex'),
        'by_club' => mcp_count_by($id, 'club'), 'by_department' => mcp_count_by($id, 'department'), 'page_url' => mcp_org_page($id));
}

function mcp_competition_checks(McpCaller $who, array $a)
{
    $out = array();
    foreach (bk_rules_check($a['id'], bk_comp_config($a['id'])) as $d) {
        $club = function ($x) { return array('target' => intval($x['cible']), 'club' => mcp_clean($x['club'], 12)); };
        $out[] = mcp_some(array(
            'departure' => $d['depart'], 'all_right' => $d['ok'], 'entries' => $d['archers'], 'clubs' => $d['clubs'], 'clubs_required' => $d['minClubs'],
            'targets_with_two_or_more' => $d['remplies'], 'targets_required' => $d['minTargets'] ?: null, 'most_per_club_on_a_target' => $d['max'],
            'too_many_of_a_club' => array_map($club, $d['exces']), 'alone_on_target' => array_map('intval', $d['seuls']),
            'two_of_one_club_alone' => array_map($club, $d['paires']), // A target number and the public start list would name who shoots from a wheelchair: how many, not where.
            'wheelchair_places_taken' => count($d['fauteuil']) ?: null,
            'faces_that_cannot_share' => array_map('intval', $d['blasons']), 'without_a_target' => $d['nonPlaces'] ?: null,
            // Their keys name people: places and licences stay here, only their number goes out.
            'places_given_twice' => count($d['meme']) ?: null, 'archers_entered_twice' => count($d['doublons']) ?: null));
    }
    return array('departures' => $out, 'page_url' => mcp_org_page($a['id']));
}

/** Before the change of account: old "paid" ticks not taken over yet would be, by the function that sums. */
function mcp_payments_ready($tour)
{
    $rs = safe_r_sql("SELECT 1 AS x FROM BookingPayments WHERE PyTournament = " . intval($tour) . " AND PyPaid = 1 AND PyLedger = 0 LIMIT 1");
    if (safe_fetch($rs)) mcp_refuse('OpenPaymentsOnce');
}

function mcp_competition_payments(McpCaller $who, array $a)
{
    $sum = array('due' => 0.0, 'paid' => 0.0, 'remaining' => 0.0, 'offered' => 0.0);
    $clubs = array();
    foreach (bk_accounts($a['id']) as $x) {
        foreach (array('due' => 'due', 'paid' => 'paid', 'remaining' => 'remaining', 'offered' => 'waived') as $k => $f) $sum[$k] += (float) ($x[$f] ?? 0);
        if (!empty($x['synthetic'])) continue;
        $c = (string) $x['club_code'];
        if (!isset($clubs[$c])) $clubs[$c] = array('club' => mcp_clean($c, 12), 'name' => mcp_clean($x['club_name']), 'accounts' => 0, 'unpaid' => 0, 'remaining' => 0.0);
        $clubs[$c]['accounts']++;
        if ($x['remaining'] > 0.004) { $clubs[$c]['unpaid']++; $clubs[$c]['remaining'] = round($clubs[$c]['remaining'] + $x['remaining'], 2); }
    }
    usort($clubs, function ($x, $y) { return $y['remaining'] <=> $x['remaining'] ?: strcmp($x['club'], $y['club']); });
    // A club with a few accounts: its amount, not how many of them owe it.
    foreach ($clubs as &$c) if ($c['accounts'] < MCP_FEW) $c['accounts'] = $c['unpaid'] = null;
    unset($c);
    return array('totals' => array_map(function ($v) { return round($v, 2); }, $sum)) + mcp_paged($clubs, $a['page'] ?? 1, 'mcp_some') + array('page_url' => mcp_org_page($a['id']));
}

function mcp_season_statistics(McpCaller $who, array $a)
{
    $season = $a['season'] ?? bk_stats_season(bk_today());
    $by = $a['by'] ?? 'month';
    $all = array();
    foreach (mcp_org_rows($who) as $r) {
        $s = bk_stats_season(mb_substr((string) $r->ToWhenFrom, 0, 10));
        if ($s !== $season && $s !== $season - 1) continue;
        if (isset($a['discipline']) && mcp_comp_fields($r)['discipline'] !== $a['discipline']) continue;
        $k = $by === 'month' ? mb_substr((string) $r->ToWhenFrom, 0, 7) : ($by === 'discipline' ? mcp_comp_fields($r)['discipline']
            : ($by === 'department' ? mb_substr((string) $r->ToCommitee, 2, 2) : mcp_clean($r->ToCommitee . ' ' . $r->ToComDescr, 80)));
        foreach (array('total', 'k:' . (trim($k) !== '' ? $k : '?')) as $slot) {
            $x = &$all[$s][$slot];
            if (!$x) $x = array('competitions' => 0, 'entries' => 0, 'places' => 0, 'filled' => 0);
            $x['competitions']++;
            $x['entries'] += $r->N;
            // Filling: only where the number of places is known.
            if ($r->Places > 0) { $x['places'] += $r->Places; $x['filled'] += $r->N; }
            unset($x);
        }
    }
    $line = function ($x) {
        return mcp_some(array('competitions' => $x['competitions'], 'entries' => $x['entries'], 'places' => $x['places'] ?: null,
            'filled_percent' => $x['places'] > 0 ? intval(round($x['filled'] * 100 / $x['places'])) : null));
    };
    $zero = array('competitions' => 0, 'entries' => 0, 'places' => 0, 'filled' => 0);
    $rows = array();
    foreach ($all[$season] ?? array() as $slot => $x) if ($slot !== 'total') $rows[] = array($by => mb_substr($slot, 2)) + $line($x);
    usort($rows, function ($x, $y) use ($by) { return $by === 'month' ? strcmp($x['month'], $y['month']) : $y['entries'] <=> $x['entries']; });
    return array('season' => $season, 'this_season' => $line($all[$season]['total'] ?? $zero), 'season_before' => $line($all[$season - 1]['total'] ?? $zero),
        'by_' . $by => array_slice($rows, 0, MCP_ROWS), 'more' => count($rows) > MCP_ROWS, 'page_url' => mcp_org_page());
}

/** Averages alone, from five answers on: the survey is anonymous, its words and its order stay on the site. */
function mcp_satisfaction_survey(McpCaller $who, array $a)
{
    $id = $a['id'];
    $items = array();
    foreach (bk_survey_questions() as $part) foreach ($part['items'] as $i) $items[$i['col']] = $i;
    $sel = array('COUNT(*) AS n');
    foreach (array_keys($items) as $c) $sel[] = "COUNT($c) AS n_$c, AVG($c) AS a_$c";
    $r = safe_fetch(safe_r_sql("SELECT " . implode(', ', $sel) . " FROM BookingSurveys WHERE BqTournament = $id"));
    $out = array();
    if (intval($r->n) >= MCP_FEW) {
        foreach ($items as $c => $i) {
            if (intval($r->{'n_' . $c}) < MCP_FEW) continue;
            $out[] = array('question' => mcp_clean($i['label']), 'average_out_of_5' => round((float) $r->{'a_' . $c}, 2), 'answers' => intval($r->{'n_' . $c}));
        }
    }
    return array('answers' => intval($r->n) >= MCP_FEW ? intval($r->n) : null, 'fewer_than_five_answers' => intval($r->n) < MCP_FEW, 'items' => $out, 'page_url' => mcp_org_page($id));
}

/**
 * Results are read only once anybody can: over, published on the site (from level 2 on, the site shows its
 * results, bk_doc_on), and with a page on ianseo.net. That page alone proves nothing: the core
 * gives a competition its number before anything is sent.
 */
function mcp_results_ready($tour)
{
    if (!mcp_conf()['results']) mcp_refuse('ResultsClosed');
    if (bk_ianseo_url($tour) === '' || !bk_comp_finished($tour) || intval(bk_comp_config($tour)->BcPublishLevel ?? 0) < 2) mcp_refuse('ResultsNotPublic');
}

function mcp_competition_results(McpCaller $who, array $a)
{
    $id = $a['id'];
    $events = array();
    $rs = safe_r_sql("SELECT EvCode, EvEventName, EvFinalFirstPhase FROM Events WHERE EvTournament = $id AND EvTeamEvent = 0 AND EvCodeParent = '' ORDER BY EvProgr, EvCode");
    while ($r = safe_fetch($rs)) $events[(string) $r->EvCode] = $r;
    $links = array('ianseo_net' => bk_ianseo_url($id), 'page_url' => mcp_org_page($id));
    if (!isset($a['event'])) {
        $list = array();
        foreach ($events as $c => $e) $list[] = array('event' => $c, 'name' => mcp_clean($e->EvEventName), 'matches' => intval($e->EvFinalFirstPhase) > 0);
        return array('events' => array_slice($list, 0, 200)) + $links;
    }
    if (!isset($events[$a['event']])) mcp_refuse('NoSuchEvent');
    require_once 'Common/Lib/Obj_RankFactory.php';
    $final = ($a['phase'] ?? 'qualification') === 'final';
    $rk = Obj_RankFactory::create($final ? 'FinalInd' : 'Abs', array('tournament' => $id, 'dist' => 0,
        $final ? 'eventsR' : 'events' => array($a['event'])));   // the two classes of the core name it differently
    $rk->read();
    $data = $rk->getData();
    $rows = array();
    // The event asked and no other, whatever the class returned.
    foreach (array_intersect_key($data['sections'] ?? array(), array($a['event'] => true)) as $s) {
        foreach ($s['items'] ?? array() as $x) {
            // The names of the under 18 are initials already (people.php, mcp_public_names).
            $rows[] = mcp_some(array('rank' => intval($x['rank'] ?? $x['finRank'] ?? 0) ?: null,
                'name' => trim(mcp_clean($x['givenname'] ?? '', 40) . ' ' . mcp_clean($x['familyname'] ?? '', 40)),
                'club' => mcp_clean($x['countryName'] ?? '', 80), 'score' => is_numeric($x['score'] ?? null) ? $x['score'] + 0 : (is_numeric($x['qualScore'] ?? null) ? $x['qualScore'] + 0 : null),
                'tens' => isset($x['gold']) && is_numeric($x['gold']) ? $x['gold'] + 0 : null, 'x_or_nines' => isset($x['xnine']) && is_numeric($x['xnine']) ? $x['xnine'] + 0 : null));
        }
    }
    return array('event' => $a['event'], 'name' => mcp_clean($events[$a['event']]->EvEventName), 'phase' => $final ? 'final' : 'qualification')
        + mcp_paged($rows, $a['page'] ?? 1, 'mcp_some') + $links;
}

/** The tools of this space (../tools.php says what each entry means). */
function mcp_tools_of_organiser()
{
    $id = array('int', 1, 4294967295, true);
    $page = array('int', 1, 20);
    $disc = array('enum', array_keys(MCP_DISC));
    return array(
        'list_my_competitions' => array('space' => 'org', 'run' => 'mcp_list_my_competitions', 'proof' => 'items',
            'text' => 'Competitions the organiser\'s structure sees on the site, with dates, place, number of entries and places. Use their id in the other tools.',
            'args' => array('when' => array('enum', array('upcoming', 'running', 'past', 'all')), 'season' => array('int', 1990, 2100), 'discipline' => $disc, 'page' => $page)),
        'competition_overview' => array('space' => 'org', 'run' => 'mcp_competition_overview', 'tour' => true, 'proof' => 'by_bow',
            'text' => 'One competition in figures: departures and their filling, waiting list, entries by bow, category, sex, club and department. No names.',
            'args' => array('id' => $id)),
        'competition_checks' => array('space' => 'org', 'run' => 'mcp_competition_checks', 'tour' => true, 'people' => array('Entries', 'BookingRegistrations'), 'proof' => 'departures',
            'text' => 'Points to look at before a competition, departure by departure: clubs and targets required, archers alone on a target, too many of one club, faces that cannot share a target, entries without a target or entered twice. No names.',
            'args' => array('id' => $id)),
        'competition_payments' => array('space' => 'org', 'run' => 'mcp_competition_payments', 'tour' => true, 'before' => 'mcp_payments_ready', 'proof' => 'items',
            'people' => array('Entries', 'BookingRegistrations', 'BookingLedger', 'BookingPayments', 'ShopOrders', 'BookingArchers', 'LookUpEntries', 'ShopGuests'),
            'text' => 'Money of a competition: due, paid and remaining, in total and club by club. No individual account.',
            'args' => array('id' => $id, 'page' => $page)),
        'season_statistics' => array('space' => 'org', 'run' => 'mcp_season_statistics', 'proof' => 'by_club',
            'text' => 'Competitions, entries and filling of a season over every competition the structure sees, by month, discipline, department or club, with the season before. A season runs from September to August and is named after its second year.',
            'args' => array('season' => array('int', 1990, 2100), 'by' => array('enum', array('month', 'discipline', 'department', 'club')), 'discipline' => $disc)),
        'satisfaction_survey' => array('space' => 'org', 'run' => 'mcp_satisfaction_survey', 'tour' => true, 'proof' => 'items',
            'text' => 'Averages of the satisfaction survey of a competition, question by question, from five answers on. Written comments are only on the site.',
            'args' => array('id' => $id)),
        'competition_results' => array('space' => 'org', 'run' => 'mcp_competition_results', 'tour' => true, 'before' => 'mcp_results_ready', 'people' => array('Entries', 'ExtraData'), 'names' => true, 'open' => 'results', 'proof' => 'items',
            'text' => 'Results of a competition that is over and published: without an event, the list of events; with one, its qualification or final ranking. Archers under 18, or whose age is not known, are given by their initials.',
            'args' => array('id' => $id, 'event' => array('code', '/^[A-Za-z0-9_-]{1,10}$/D', 'Event code'), 'phase' => array('enum', array('qualification', 'final')), 'page' => $page)),
    );
}
