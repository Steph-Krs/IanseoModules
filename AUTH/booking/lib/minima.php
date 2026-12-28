<?php
/**
 * lib/minima.php — minimum scores or ranks an organiser asks for the individual events of a
 * competition (Restrictions tab, level 3), checked against the copy of the FFTA national rankings
 * (lib/rankings.php).
 *
 * BookingCompetitions.BcRankRules (JSON, NULL = none):
 *   {"on":1, "disc":"S"|"T"|"C"|"3"|"N", "crit":"best"|"avg" (|"rank"|"rankR"|"rankD", see BK_MN_RANKS),
 *    "prev":0|1, "scratch":0|1, "miss":"refuse"|"wait", "fill":"Y-m-d H:i:s"|"",
 *    "ev":{"EVENT CODE": value, …}}
 * best = best score of the ranking, avg = its average, rank* = national, regional or departmental
 * place (lower is better). The minimum is set per individual event, as the invitation shows them;
 * each category of the event (an event may group U18 and U21, or every age of a para class) is
 * compared to ITS national ranking (bk_rk_cat_min, bk_rk_cat_target). An event without a value has
 * no minimum.
 *
 * Seasons (user's rule, 2026-12-13): the score of the current season is compared to the minimum of
 * the category registered for. With "prev", the previous season counts too, compared to the
 * minimum of the category the archer had THEN — unless the category changed without any change of
 * distance or face (bk_rk_df), when it counts as if shot in the current category. One success is
 * enough. A previous category unknown (or without a minimum here): that result is ignored —
 * refuse rather than guess. Ranks are always compared within their own season and category.
 *
 * Archer below the minimum ("miss"): "refuse" = the registration is refused; "wait" = the archer
 * goes on the waiting list (lib/waitlist.php), where those who reach the minimum always come
 * first. From "fill" (local time of the competition) the places left are open to everyone, in the
 * order of the list; without it the organiser registers them by hand. "wait" needs the waiting
 * list: switched off by the organiser, the archer is refused.
 */

require_once __DIR__ . '/rankings.php';
require_once __DIR__ . '/competition.php';
require_once __DIR__ . '/lang.php';

/**
 * Ranks (national, regional, departmental) are not offered (user's choice, 2026-12-18): a place in
 * the ranking moves too much, even after the archer has paid. Their code stays, for later: setting
 * this to true puts them back in the organiser's list.
 */
if (!defined('BK_MN_RANKS')) define('BK_MN_RANKS', false);

/** Criteria offered, in the order of the organiser's list. A stored rank reads as 'best' while they are off. */
function bk_mn_crits()
{
    return BK_MN_RANKS ? array('best', 'avg', 'rank', 'rankR', 'rankD') : array('best', 'avg');
}

function bk_mn_is_rank($crit)
{
    return strpos($crit, 'rank') === 0;
}

/** Disciplines with national rankings this module reads (their para rankings included). */
function bk_mn_discs()
{
    return array('S', 'T', 'C', '3', 'N');
}

/**
 * Discipline of the national rankings of a competition: its kind of shooting, para flag left aside —
 * a French round "with para" mixes able-bodied categories (ranking of the discipline) and para
 * divisions (para rankings, bk_rk_div_target). '' when the federation publishes none.
 */
function bk_mn_comp_disc($tourId)
{
    $t = safe_fetch(safe_r_sql("SELECT ToType, ToTypeSubRule, ToTypeName FROM Tournament WHERE ToId = " . intval($tourId)));
    if (!$t) return '';
    $d = bk_comp_discipline($t->ToType, $t->ToTypeSubRule, $t->ToTypeName);
    $map = array('salle' => 'S', 'ext' => 'T', 'campagne' => 'C', '3d' => '3', 'nature' => 'N');
    return $map[$d['key']] ?? '';
}

/**
 * Rules of a competition, cleaned, or null when there is nothing to check. 'min' = the minimum of
 * each category ('DIV|CLS' => value), worked out from the events.
 */
function bk_mn_rules($cfg)
{
    $raw = trim((string) ($cfg->BcRankRules ?? ''));
    if ($raw === '') return null;
    $r = json_decode($raw, true);
    if (!is_array($r) || empty($r['on'])) return null;
    $disc = (string) ($r['disc'] ?? '');
    if (!in_array($disc, bk_mn_discs(), true)) return null;
    $crit = in_array($r['crit'] ?? '', bk_mn_crits(), true) ? $r['crit'] : 'best';
    $rules = array('on' => 1, 'disc' => $disc, 'crit' => $crit, 'prev' => empty($r['prev']) ? 0 : 1,
        'scratch' => empty($r['scratch']) ? 0 : 1, 'miss' => ($r['miss'] ?? '') === 'wait' ? 'wait' : 'refuse',
        'fill' => bk_mn_fill_clean($r['fill'] ?? ''), 'ev' => (array) ($r['ev'] ?? array()));
    $rules['min'] = bk_rk_cat_min(intval($cfg->BcTournament ?? 0), $rules);
    return $rules['min'] ? $rules : null;
}

/** 'Y-m-d H:i:s' of a date-time typed or stored, '' when empty or unreadable. */
function bk_mn_fill_clean($v)
{
    $v = trim(str_replace('T', ' ', (string) $v));
    if (!preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{2}):(\d{2})(?::\d{2})?$/', $v, $m)) return '';
    return $m[1] . ' ' . $m[2] . ':' . $m[3] . ':00';
}

/**
 * Individual events of a competition a minimum can be set for: [code => ['name', 'cats' =>
 * ['DIV|CLS' => ranking category]]] — those with at least one category that has a national ranking.
 */
function bk_mn_events($tourId)
{
    $tourId = intval($tourId);
    $disc = bk_mn_comp_disc($tourId);
    $out = array();
    if (!in_array($disc, bk_mn_discs(), true)) return $out;
    $rs = safe_r_sql("SELECT EvCode, EvEventName, EcDivision, EcClass FROM Events
        INNER JOIN EventClass ON EcTournament = EvTournament AND EcCode = EvCode AND EcTeamEvent = 0
        WHERE EvTournament = $tourId AND EvTeamEvent = 0 AND EvCodeParent = '' ORDER BY EvProgr, EvCode");
    while ($r = safe_fetch($rs)) {
        $tg = bk_rk_cat_target((string) $r->EcDivision, (string) $r->EcClass, $disc);
        if (!$tg) continue;
        $c = (string) $r->EvCode;
        if (!isset($out[$c])) $out[$c] = array('name' => (string) $r->EvEventName, 'cats' => array());
        $out[$c]['cats'][$r->EcDivision . '|' . $r->EcClass] = $tg;
    }
    return $out;
}

/**
 * Rules sent by the organiser's page → the value of BcRankRules ('' = none). $post: 'mn_on',
 * 'mn_crit', 'mn_prev', 'mn_scratch', 'mn_miss', 'mn_fill', 'mn' => [event code => value],
 * 'mn_shown' = the events the page showed ("CODE,CODE"). An event the page did not show (its
 * categories closed online) keeps the value it had: $prevRaw, the rules before.
 */
function bk_mn_clean($tourId, $post, $prevRaw = '')
{
    $disc = bk_mn_comp_disc($tourId);
    if (!in_array($disc, bk_mn_discs(), true)) return '';
    $crit = in_array($post['mn_crit'] ?? '', bk_mn_crits(), true) ? $post['mn_crit'] : 'best';
    $events = bk_mn_events($tourId);
    $shown = array_flip(array_filter(explode(',', (string) ($post['mn_shown'] ?? ''))));
    $prev = json_decode((string) $prevRaw, true);
    $ev = array();
    foreach ((array) (is_array($prev) ? ($prev['ev'] ?? array()) : array()) as $k => $v) {
        if (isset($events[(string) $k]) && !isset($shown[(string) $k]) && is_numeric($v) && $v > 0) $ev[(string) $k] = $v;
    }
    foreach ((array) ($post['mn'] ?? array()) as $k => $v) {
        $k = (string) $k;
        if (!isset($events[$k])) continue;
        $v = str_replace(',', '.', trim((string) $v));
        if ($v === '' || !is_numeric($v) || $v <= 0) { unset($ev[$k]); continue; }
        $v = bk_mn_is_rank($crit) ? max(1, (int) $v) : min(99999, round((float) $v, 2));
        $ev[$k] = floor($v) == $v ? (int) $v : $v;
    }
    if (!$ev && empty($post['mn_on'])) return '';
    return json_encode(array('on' => empty($post['mn_on']) ? 0 : 1, 'disc' => $disc, 'crit' => $crit,
        'prev' => empty($post['mn_prev']) ? 0 : 1, 'scratch' => empty($post['mn_scratch']) ? 0 : 1,
        'miss' => ($post['mn_miss'] ?? '') === 'wait' ? 'wait' : 'refuse', 'fill' => bk_mn_fill_clean($post['mn_fill'] ?? ''),
        'ev' => $ev));
}

/** Value of a ranking line for a criterion. */
function bk_mn_value($row, $crit)
{
    switch ($crit) {
        case 'avg':   return (float) $row->RkAvg;
        case 'rank':  return (int) $row->RkRank;
        case 'rankR': return (int) $row->RkRankR;
        case 'rankD': return (int) $row->RkRankD;
    }
    return max((int) $row->RkS1, (int) $row->RkS2, (int) $row->RkS3);
}

function bk_mn_pass($value, $thr, $crit)
{
    return bk_mn_is_rank($crit) ? ($value > 0 && $value <= $thr) : $value >= $thr;
}

/** Is result $a closer to its minimum than $b? (to say the best attempt) */
function bk_mn_closer($a, $b, $crit)
{
    if ($b === null) return true;
    $ra = bk_mn_is_rank($crit) ? $a['thr'] / max(1, $a['value']) : $a['value'] / max(0.01, $a['thr']);
    $rb = bk_mn_is_rank($crit) ? $b['thr'] / max(1, $b['value']) : $b['value'] / max(0.01, $b['thr']);
    return $ra > $rb;
}

/**
 * State of the rankings a need key uses: 'ok' (read), 'pending' (catalogue or a ranking not read
 * yet) or 'none' (the federation publishes no ranking for it). Also gives the date of the copy.
 */
function bk_mn_data_state($key, &$date)
{
    $p = explode('|', $key);
    $cat = bk_rk_catalog((int) $p[0], $p[1]);
    if (!$cat) return 'pending';
    // The last reading failed: the copy of the one before still answers.
    $lists = bk_rk_lists_for($key);
    if (!$lists) return $cat->RqStatus === 'ok' ? 'none' : 'pending';
    foreach ($lists as $l) {
        if ($l->RlReadAt === null) return 'pending';
        $d = $l->RlFftaUpdate !== null ? (string) $l->RlFftaUpdate : (string) $l->RlReadAt;
        if ($date === '' || $d < $date) $date = $d;
    }
    return 'ok';
}

/**
 * Checks the minimum of category $div|$cls for licence $licence. null when the category has no
 * minimum. Otherwise ['ok' => bool, 'pending' => bool, 'crit', 'thr', 'season', 'date' (copy of the
 * current season, federation time), 'best' => null | ['value', 'thr', 'season', 'class']
 * (the result retained, or the closest one when none is enough)].
 */
function bk_mn_check($tourId, $cfg, $licence, $div, $cls)
{
    $rules = bk_mn_rules($cfg);
    if (!$rules) return null;
    $thr = $rules['min'][$div . '|' . $cls] ?? 0;
    if ($thr <= 0) return null;
    $crit = $rules['crit'];
    $tg = bk_rk_cat_target($div, $cls, $rules['disc']);
    if (!$tg) return null;
    $suffix = mb_substr($cls, mb_strlen($tg['age']));
    $season = bk_rk_season_of((string) bk_tour_when_from($tourId));
    $out = array('ok' => false, 'pending' => false, 'crit' => $crit, 'thr' => $thr, 'season' => $season, 'date' => '', 'best' => null);

    $date = '';
    $states = array(bk_mn_data_state(bk_rk_target_key($season, $tg, $tg['age'], $rules['scratch']), $date));
    $out['date'] = $date;
    $seasons = array($season);
    if ($rules['prev']) {
        $seasons[] = $season - 1;
        foreach (array($tg['age'], bk_rk_age_below($tg['age'])) as $age) {
            if ($age === '') continue;
            $d = '';
            $states[] = bk_mn_data_state(bk_rk_target_key($season - 1, $tg, $age, $rules['scratch']), $d);
        }
    }
    foreach (bk_rk_archer($licence, $tg, $seasons, $rules['scratch']) as $row) {
        $age = (string) $row->RkClass;
        if ($age === '') continue;   // category unknown: ignored
        $rs = (int) $row->RkSeason;
        $t = 0;
        if ($rs === $season) {
            if ($age !== $tg['age']) continue;
            $t = $thr;
        } elseif ($age === $tg['age']) {
            $t = $thr;
        } else {
            $same = false;
            if (!bk_mn_is_rank($crit)) {
                $a = bk_rk_df($rs, $tg, $age);
                $b = bk_rk_df($season, $tg, $tg['age']);
                $same = $a !== null && $b !== null && $a === $b;
            }
            $t = $same ? $thr : ($rules['min'][$div . '|' . $age . $suffix] ?? 0);
        }
        if ($t <= 0) continue;
        $res = array('value' => bk_mn_value($row, $crit), 'thr' => $t, 'season' => $rs, 'class' => $age . $suffix);
        if (bk_mn_pass($res['value'], $t, $crit)) {
            if (!$out['ok'] || bk_mn_closer($res, $out['best'], $crit)) $out['best'] = $res;
            $out['ok'] = true;
        } elseif (!$out['ok'] && bk_mn_closer($res, $out['best'], $crit)) {
            $out['best'] = $res;
        }
    }
    if (!$out['ok'] && in_array('pending', $states, true)) $out['pending'] = true;
    return $out;
}

/**
 * Does an archer below the minimum go on the waiting list ("wait", the waiting list being offered)?
 * Otherwise the registration is refused.
 */
function bk_mn_wait_mode($cfg)
{
    $rules = bk_mn_rules($cfg);
    if (!$rules || $rules['miss'] !== 'wait') return false;
    require_once __DIR__ . '/waitlist.php';
    return bk_waitlist_on($cfg);
}

/** "wait" mode, and its date passed: the places left are open to everyone. */
function bk_mn_fill_open($tourId, $cfg)
{
    if (!bk_mn_wait_mode($cfg)) return false;
    $fill = bk_mn_rules($cfg)['fill'];
    if ($fill === '') return false;
    require_once __DIR__ . '/sessionrules.php';
    $now = bk_comp_now($tourId);
    return $now !== '' && $now >= $fill;
}

/**
 * Must this archer queue for the minimum (the form then puts them on the waiting list instead of
 * registering)? Only in "wait" mode, below the minimum, before the date the places open to all.
 */
function bk_mn_queue($tourId, $cfg, $licence, $div, $cls)
{
    if (!bk_mn_wait_mode($cfg) || bk_mn_fill_open($tourId, $cfg)) return false;
    $c = bk_mn_check($tourId, $cfg, $licence, $div, $cls);
    return $c !== null && !$c['ok'];
}

/** "a best score of at least 540", "one of the first 50 of the national ranking"… */
function bk_mn_what($crit, $thr)
{
    $k = array('best' => 'MnWhatBest', 'avg' => 'MnWhatAvg', 'rank' => 'MnWhatRank', 'rankR' => 'MnWhatRankR', 'rankD' => 'MnWhatRankD');
    return bk_t($k[$crit] ?? 'MnWhatBest', bk_mn_num($thr));
}

function bk_mn_num($v)
{
    return (floor($v) == $v) ? (string) (int) $v : number_format((float) $v, 2, ',', '');
}

/** Short form under a category or an event: "≥ 580", or "rank ≤ 50" for a ranking place. */
function bk_mn_short($crit, $thr)
{
    return bk_mn_is_rank($crit) ? bk_t('MnShortRank', bk_mn_num($thr)) : '≥ ' . bk_mn_num($thr);
}

/**
 * The minima of a competition for the event table of the invitation: ['by' => [event code => short
 * text], 'note' => what the figures mean], or null when there is none.
 */
function bk_mn_invitation($cfg)
{
    $rules = bk_mn_rules($cfg);
    if (!$rules) return null;
    $by = array();
    foreach ($rules['ev'] as $code => $v) {
        if (is_numeric($v) && $v > 0) $by[(string) $code] = bk_mn_short($rules['crit'], 0 + $v);
    }
    $what = array('best' => 'MnNoteBest', 'avg' => 'MnNoteAvg', 'rank' => 'MnNoteRank', 'rankR' => 'MnNoteRank', 'rankD' => 'MnNoteRank');
    return array('by' => $by, 'note' => bk_t($what[$rules['crit']] ?? 'MnNoteBest'));
}

/** Date of a copy for the archer: federation update time, "dd/mm/yyyy hh:mm". */
function bk_mn_date($dt)
{
    $ts = strtotime((string) $dt);
    return $ts ? date('d/m/Y H:i', $ts) : '';
}

/** What a retained result says: "552 (2027 season, U18H)". */
function bk_mn_result($best, $crit)
{
    return bk_t('MnResult', array('value' => bk_mn_num($best['value']), 'season' => $best['season'], 'class' => $best['class']));
}

/** What the check found, for the archer: what was asked, of when the copy is, and the best attempt. */
function bk_mn_found_text($c)
{
    if ($c['pending']) return bk_t('RgMinWait', bk_mn_what($c['crit'], $c['thr']));
    $msg = bk_t('RgMinNot', array('what' => bk_mn_what($c['crit'], $c['thr']), 'date' => bk_mn_date($c['date'])));
    return $msg . ' ' . ($c['best'] ? bk_t('RgMinMine', bk_mn_result($c['best'], $c['crit'])) : bk_t('RgMinAbsent'));
}

/**
 * Refusal message for bk_reg_blocked(), or '' when the minimum is reached (or there is none).
 * The archer can no longer read the ranking pages that are behind this: the message says what
 * was asked, what was found and of when the copy is. $forWait: joining the waiting list — in
 * "wait" mode the minimum does not stop that, it only keeps the archer behind those who reach it.
 * In "wait" mode, once the places are open to everyone, nobody is stopped.
 */
function bk_mn_blocked($tourId, $cfg, $licence, $div, $cls, $forWait = false)
{
    $c = bk_mn_check($tourId, $cfg, $licence, $div, $cls);
    if ($c === null || $c['ok']) return '';
    if (bk_mn_wait_mode($cfg) && ($forWait || bk_mn_fill_open($tourId, $cfg))) return '';
    return bk_mn_found_text($c);
}

/** Text of the "wait" mode for the archer: they queue, and when the places left open. */
function bk_mn_wait_text($cfg)
{
    $rules = bk_mn_rules($cfg);
    $fill = $rules ? $rules['fill'] : '';
    return $fill !== '' ? bk_t('MnWaitFill', bk_mn_date($fill)) : bk_t('MnWaitHand');
}
