<?php
/**
 * mcp/lib/tools/archer.php — what an archer's assistant may read: the calendar of the site, and the
 * archer's own registrations, rounds, goals and minimum scores. Read only: to act, the link of the page.
 *
 * No tool takes a person as an argument. The functions are those of the archer's pages, so that an
 * assistant never sees more than the archer does.
 */
require_once dirname(__DIR__, 3) . '/booking/lib/competition.php';
require_once dirname(__DIR__, 3) . '/booking/lib/sessionrules.php';
require_once dirname(__DIR__, 3) . '/booking/lib/registration.php';
require_once dirname(__DIR__, 3) . '/booking/lib/waitlist.php';
require_once dirname(__DIR__, 3) . '/booking/lib/pricing.php';
require_once dirname(__DIR__, 3) . '/booking/lib/minima.php';
require_once dirname(__DIR__, 3) . '/booking/lib/stats.php';
require_once dirname(__DIR__, 3) . '/booking/lib/goals.php';
require_once dirname(__DIR__, 3) . '/booking/lib/ui.php';

/** Disciplines as an assistant names them => the calendar's own key and the statistics' ones. */
const MCP_DISC = array(
    'outdoor' => array('ext', array('outdoor_int', 'outdoor_nat')), 'indoor' => array('salle', array('indoor')),
    'field' => array('campagne', array('field')), 'nature' => array('nature', array('nature')), '3d' => array('3d', array('3d')),
    'run' => array('run', array('run')), 'beursault' => array('beursault', array('beursault')),
);

/** The assistant's word for a key of the calendar or of the statistics. */
function mcp_disc_word($key)
{
    foreach (MCP_DISC as $word => $k) if ($k[0] === $key || in_array($key, $k[1], true)) return $word;
    return '';
}

/** Common fields of a competition ($r: a row holding the columns of Tournament). */
function mcp_comp_fields($r)
{
    $d = bk_comp_discipline($r->ToType, $r->ToTypeSubRule ?? '', $r->ToTypeName ?? '');
    return array(
        'id' => intval($r->ToId ?? $r->BrTournament ?? 0), 'name' => mcp_clean($r->ToName), 'place' => mcp_clean($r->ToWhere ?? ''),
        'town' => mcp_clean($r->ToVenue ?? ''), 'organiser' => mcp_clean($r->ToComDescr ?? ''),
        'starts' => mcp_when($r->ToWhenFrom), 'ends' => mcp_when($r->ToWhenTo),
        'discipline' => mcp_disc_word($d['key']), 'para' => $d['para'] ?: null,
    );
}

/** State of the registration of a competition of the calendar, from the columns its query works out. */
function mcp_registration_state($r)
{
    if (bk_is_finished($r->ToWhenTo)) return array('registration' => 'over');
    if (!empty($r->BcIsOpen)) return array('registration' => 'open', 'open_to_some_clubs_only' => empty($r->BcAllOpen) ?: null);
    $from = array_filter(array(trim((string) ($r->BcOpenFrom ?? '')), trim((string) ($r->BcEarlyFrom ?? ''))));
    $from = $from ? min($from) : '';
    $soon = $from > (new DateTime('now', bk_server_tz()))->format('Y-m-d H:i:s');
    return array('registration' => $soon ? 'soon' : 'closed', 'opens' => $soon ? mcp_when($from) : null);
}

/**
 * Departures of a competition with their registration dates. bk_session_states() is left alone: it may
 * open a departure on its own, which is a write. Same rule here, without that.
 */
function mcp_departures($tour, $c)
{
    $sessions = bk_comp_sessions_read($tour);
    $per = bk_comp_period($tour, $c, $sessions);
    $now = bk_comp_now($tour);
    $early = trim((string) ($c->BcEarlyFrom ?? ''));
    $out = array();
    foreach ($sessions as $s) {
        $o = intval($s->SesOrder);
        $d = $per['ses'][$o] ?? null;
        if (!$d) continue;
        $from = $d['from'];
        if ($from !== '' && $early !== '' && $early < $from) $from = $early;
        $open = intval($c->BcOpen ?? 0) === 1 && $d['state'] === BK_SES_OPEN && ($from === '' || $from <= $now)
            && $d['to'] >= $now && ($d['start'] === '' || $d['start'] > $now);
        $f = bk_session_format($tour, $o);
        $out[] = mcp_some(array(
            'number' => $o, 'name' => mcp_clean($s->SesName, 60), 'starts' => mcp_when($d['start']), 'ends_and_arrows' => $f['fmt'] ?? '',
            'minutes' => $f['min'] ?: null, 'registration_open' => $open, 'registration_closes' => mcp_when($d['to']),
            'waits_until_departure_is_full' => $d['state'] === BK_SES_AFTER_FULL ? intval($d['after']) : null,
            'places_left' => !empty($c->BcShowGauges) ? max(0, intval($s->Places) - intval($s->Pris)) : null,
        ));
    }
    return $out;
}

function mcp_find_competitions(McpCaller $who, array $a)
{
    $from = $a['from'] ?? bk_today();
    $far = date('Y-m-d', strtotime($from . ' +400 days'));
    $to = min($a['to'] ?? $far, $far);
    $rows = bk_comp_calendar(array('from' => $from, 'to' => $to, 'disc' => MCP_DISC[$a['discipline'] ?? ''][0] ?? '',
        'region' => $a['region'] ?? '', 'q' => isset($a['text']) ? addcslashes($a['text'], '%_\\') : ''));
    $out = array();
    foreach ($rows as $r) {
        $dept = mb_strtoupper(mb_substr((string) $r->ToCommitee, 2, 2));
        $state = mcp_registration_state($r);
        if (isset($a['department']) && $dept !== mb_strtoupper($a['department'])) continue;
        if (!empty($a['open_only']) && $state['registration'] !== 'open') continue;
        $out[] = array($r, $dept, $state);
    }
    return mcp_paged($out, $a['page'] ?? 1, function ($x) {
        list($r, $dept, $state) = $x;
        return mcp_some(mcp_comp_fields($r) + array('region' => mb_substr((string) $r->ToCommitee, 0, 2), 'department' => $dept) + $state + array(
            'latitude' => is_numeric($r->BcLat ?? null) && $r->BcLat ? round((float) $r->BcLat, 3) : null,
            'longitude' => is_numeric($r->BcLng ?? null) && $r->BcLng ? round((float) $r->BcLng, 3) : null,
            'page' => bk_share_url('competition.php?t=' . intval($r->ToId))));
    }) + array('page_url' => bk_share_url('calendar.php'));
}

function mcp_get_competition(McpCaller $who, array $a)
{
    $id = $a['id'];
    $c = bk_comp_one($id);
    $rules = bk_mn_rules($c);
    $min = array();
    foreach ($rules ? $rules['min'] : array() as $k => $v) {
        list($div, $cls) = explode('|', $k) + array('', '');
        $min[] = array('division' => $div, 'class' => $cls, 'minimum' => $v);
    }
    $price = bk_price_min($c->BcFee, bk_pricing_get($c));
    return array('competition' => mcp_some(mcp_comp_fields($c) + mcp_registration_state($c) + array(
        'departures' => mcp_departures($id, $c),
        'price_from' => is_numeric($price) && $price > 0 ? round((float) $price, 2) : null,
        'minimum_criterion' => $min ? $rules['crit'] : null, 'minimum_scores' => array_slice($min, 0, 200),
        'invitation' => intval($c->BcPublishLevel) >= 2 ? bk_share_url('mandate.php?t=' . $id) : null,
        'ianseo_net' => bk_ianseo_url($id),
    )), 'page_url' => bk_share_url('competition.php?t=' . $id));
}

function mcp_my_registrations(McpCaller $who, array $a)
{
    $when = $a['when'] ?? 'upcoming';
    $rows = array();
    foreach (bk_my_registrations_read($who->licence) as $r) $rows[] = array($r, null);
    foreach (bk_waitlist_for_archer($who->id, $who->licence) as $w) {
        // The list also holds what the archer asked for a clubmate: that is somebody else's.
        if (intval($w->BwStatus) === 0 && strcasecmp(trim($w->BwLicence), $who->licence) === 0) $rows[] = array($w, bk_waitlist_position($w));
    }
    $rows = array_values(array_filter($rows, function ($x) use ($when) {
        return $when === 'all' || bk_is_finished($x[0]->ToWhenTo) === ($when === 'past');
    }));
    return mcp_paged($rows, $a['page'] ?? 1, function ($x) {
        list($r, $rank) = $x;
        $wait = $rank !== null;
        $tour = intval($wait ? $r->BwTournament : $r->BrTournament);
        $dep = intval($wait ? $r->BwSession : ($r->BkDepOrder ?? $r->QuSession));
        $per = bk_is_finished($r->ToWhenTo) ? null : (bk_comp_period($tour)['ses'][$dep] ?? null);
        $checked = !$wait && empty($r->BrLicHold) && intval($r->BrValidated ?? 1) !== 0;
        return mcp_some(array(
            'competition' => mcp_some(array('id' => $tour, 'name' => mcp_clean($r->ToName), 'place' => mcp_clean($r->ToWhere),
                'starts' => mcp_when($r->ToWhenFrom), 'ends' => mcp_when($r->ToWhenTo))),
            'category' => trim(mcp_clean($r->DivDescription ?? '') . ' ' . mcp_clean($r->ClDescription ?? '')),
            'departure' => $dep ?: null, 'departure_starts' => $per ? mcp_when($per['start']) : null,
            'state' => $wait ? 'waiting_list' : (!empty($r->BrLicHold) ? 'suspended' : ($checked ? 'registered' : 'waiting_validation')),
            'waiting_rank' => $rank,
            'target' => $checked && intval($r->QuTarget) > 0 ? intval($r->QuTarget) . $r->QuLetter : null,
            'change_until' => $per && !$wait ? mcp_when($per['mod']) : null, 'cancel_until' => $per && !$wait ? mcp_when($per['cancel']) : null,
            'page' => bk_share_url('competition.php?t=' . $tour)));
    }) + array('page_url' => bk_share_url('registrations.php'));
}

/** The archer's rounds, latest first, for a season and a discipline when given. */
function mcp_rounds(McpCaller $who, array $a)
{
    $keep = isset($a['discipline']) ? MCP_DISC[$a['discipline']][1] : null;
    return array_values(array_filter(array_reverse(bk_stats_rounds($who->licence)), function ($r) use ($a, $keep) {
        return (!$keep || in_array($r['disc'], $keep, true)) && (!isset($a['season']) || bk_stats_season($r['date']) === $a['season']);
    }));
}

function mcp_round_fields(array $r)
{
    static $src = array('local' => 'this_server', 'pal' => 'federation', 'wa' => 'world_archery');
    return mcp_some(array(
        'date' => $r['date'], 'competition' => mcp_clean($r['name']), 'place' => mcp_clean($r['where'] ?? ''), 'discipline' => mcp_disc_word($r['disc']),
        'bow' => mcp_clean($r['bowName']), 'category' => mcp_clean($r['clsName'] ?? $r['cls'] ?? ''), 'distance' => $r['distText'] ?? '',
        'face' => mcp_clean($r['faceLabel'] ?? ''), 'score' => !empty($r['shot']) || !isset($r['shot']) ? intval($r['score']) : null,
        'maximum' => intval($r['max'] ?? 0) ?: null, 'arrows' => intval($r['arrows'] ?? 0) ?: null,
        'average_per_arrow' => !empty($r['arrows']) && $r['score'] > 0 ? round($r['score'] / $r['arrows'], 2) : null,
        'complete' => !empty($r['complete']), 'rank' => intval($r['rank'] ?? 0) ?: null, 'source' => $src[$r['src'] ?? ''] ?? ''));
}

function mcp_my_results(McpCaller $who, array $a)
{
    return mcp_paged(mcp_rounds($who, $a), $a['page'] ?? 1, 'mcp_round_fields') + array('page_url' => bk_share_url('stats.php'));
}

function mcp_my_progress(McpCaller $who, array $a)
{
    $rounds = array_reverse(mcp_rounds($who, $a));   // date order again: a distinction goes to the first round that earns it
    $season = bk_goal_season_now();
    $now = bk_stats_totals(array_filter($rounds, function ($r) use ($season) { return bk_stats_season($r['date']) === $season; }));
    $bests = $won = $next = $goals = array();
    $combos = bk_goal_history(bk_stats_combos($rounds));
    foreach ($combos as $c) if ($b = bk_stats_best($c['rounds'])) $bests[] = mcp_round_fields($b);
    foreach (bk_stats_badges($rounds) as $b) {
        $of = array('discipline' => mcp_disc_word($b['ctx']['disc']), 'distance' => (string) $b['ctx']['text']);
        foreach ($b['earned'] as $lv => $r) $won[] = mcp_some(array('name' => bk_t('DistLvl' . $lv)) + $of + array('earned_on' => $r['date'], 'score' => intval($r['score'])));
        if ($nx = $b['next']) {
            $have = intval($b['bestFor'][$nx['id']] ?? 0);
            $next[] = mcp_some(array('name' => bk_t('DistLvl' . $nx['id'])) + $of + array('counts' => $b['measure'] === 'honours' ? 'honours' : 'points',
                'needed' => intval($nx['score']), 'best_so_far' => $have ?: null, 'missing' => max(0, intval($nx['score']) - $have)));
        }
    }
    foreach (bk_goal_list($who->licence, $season) as $g) {
        if (isset($a['discipline']) && mcp_disc_word(bk_goal_key_parts($g->BgCombo)['disc']) !== $a['discipline']) continue;
        $crit = array();
        foreach (bk_goal_criteria($g, bk_goal_standing($g->BgCombo, $combos[$g->BgCombo] ?? null, $g->BgSeason)) as $x) {
            $crit[] = mcp_some(array('what' => mcp_clean($x['label']), 'now' => (string) $x['have'], 'goal' => (string) $x['want'],
                'percent' => intval($x['pct']), 'reached' => (bool) $x['ok']));
        }
        $goals[] = array('category' => mcp_clean(bk_goal_name($g->BgCombo, $combos[$g->BgCombo] ?? null)), 'criteria' => $crit);
    }
    return array('season' => $season, 'season_competitions' => intval($now['tours']), 'season_arrows' => intval($now['arrows']),
        'best_rounds' => array_slice($bests, 0, MCP_ROWS), 'distinctions' => array_slice(array_reverse($won), 0, MCP_ROWS),
        'next_distinctions' => $next, 'goals' => $goals, 'page_url' => bk_share_url('stats.php'));
}

function mcp_check_minimum(McpCaller $who, array $a)
{
    $c = bk_comp_config($a['id']);
    $r = bk_mn_check($a['id'], $c, $who->licence, $a['division'], $a['class']);
    $page = array('page_url' => bk_share_url('competition.php?t=' . $a['id']));
    if ($r === null) return array('required' => false) + $page;
    $b = $r['best'];
    return mcp_some(array('required' => true, 'criterion' => $r['crit'], 'minimum' => $r['thr'], 'reached' => $r['ok'],
        'rankings_not_read_yet' => $r['pending'] ?: null, 'rankings_date' => mcp_when($r['date']),
        'best' => $b ? array('value' => $b['value'], 'minimum_for_it' => $b['thr'], 'season' => $b['season'], 'class' => $b['class']) : null)) + $page;
}

/** The tools of this space (../tools.php says what each entry means). */
function mcp_tools_of_archer()
{
    $page = array('int', 1, 20);
    $disc = array('enum', array_keys(MCP_DISC));
    return array(
        'find_competitions' => array('space' => 'arch', 'run' => 'mcp_find_competitions', 'proof' => 'items',
            'text' => 'Archery competitions of the site\'s calendar, by dates, discipline, region, department or words. Gives dates, place, whether registration is open, and the link of the page where the archer registers. Does not register anybody.',
            'args' => array('from' => array('date'), 'to' => array('date'), 'discipline' => $disc, 'region' => array('code', '/^[0-9]{2}$/D', 'Two digits of the regional committee'),
                'department' => array('code', '/^[0-9][0-9AB]$/Di', 'French department, two characters'), 'text' => array('text', 60), 'open_only' => array('bool'), 'page' => $page)),
        'get_competition' => array('space' => 'arch', 'run' => 'mcp_get_competition', 'proof' => 'competition', 'tour' => true, 'heads' => true,
            'text' => 'One competition of the calendar in detail: departures with times, places left when shown, registration dates, lowest price, minimum scores asked, links to the invitation and to the registration page.',
            'args' => array('id' => array('int', 1, 4294967295, true))),
        'my_registrations' => array('space' => 'arch', 'run' => 'mcp_my_registrations', 'proof' => 'items', 'people' => array('Entries', 'BookingRegistrations', 'BookingWaitlist', 'LookUpEntries'),
            'text' => 'The archer\'s own registrations and waiting lists: competition, departure, state, target once given, and until when they may change or cancel on the site.',
            'args' => array('when' => array('enum', array('upcoming', 'past', 'all')), 'page' => $page)),
        'my_results' => array('space' => 'arch', 'run' => 'mcp_my_results', 'proof' => 'items', 'people' => array('Entries', 'BookingArchers', 'LookUpEntries', 'BookingPalmares', 'BookingWaAthletes'),
            'text' => 'The archer\'s own qualification rounds, latest first: date, competition, bow, distance, score, average. A season runs from September to August and is named after its second year.',
            'args' => array('season' => array('int', 1990, 2100), 'discipline' => $disc, 'page' => $page)),
        'my_progress' => array('space' => 'arch', 'run' => 'mcp_my_progress', 'proof' => 'best_rounds', 'people' => array('Entries', 'BookingArchers', 'LookUpEntries', 'BookingPalmares', 'BookingWaAthletes', 'BookingSeasonGoals'),
            'text' => 'The archer\'s own best rounds, distinctions earned and next to reach with the points missing, and goals of the season with their progress.',
            'args' => array('discipline' => $disc)),
        'check_minimum' => array('space' => 'arch', 'run' => 'mcp_check_minimum', 'proof' => 'best', 'tour' => true, 'people' => array('BookingRankEntries'),
            'text' => 'Whether the archer has the minimum score a competition asks for a category (division and class codes given by get_competition), and the result retained.',
            'args' => array('id' => array('int', 1, 4294967295, true), 'division' => array('code', '/^[A-Za-z0-9_-]{1,10}$/D', 'Division code', true), 'class' => array('code', '/^[A-Za-z0-9_-]{1,10}$/D', 'Class code', true))),
    );
}
