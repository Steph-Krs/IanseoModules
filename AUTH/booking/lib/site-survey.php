<?php
/**
 * lib/site-survey.php — what the archers think of the ONLINE REGISTRATION itself: signing in,
 * finding a competition, registering, documents, statistics. Last part of the satisfaction
 * survey (public/survey.php), read by the server administrator (admin/feedback.php).
 *
 * - NOT the organiser's business: kept in tables of its own (BookingSiteSurveys, columns Bz*),
 *   without any competition, so it never travels with the export of a competition.
 * - ONCE PER SEASON and per archer (federation season, 1 September to 31 August), whatever the
 *   number of competitions shot: the same questions every week-end would tire everybody, and
 *   the most active archers would count ten times.
 * - WHEN: with the survey of a competition, hence to its archers only. The answer can be changed
 *   until that survey closes (BzClose), from the survey of any other competition too.
 * - ANONYMITY: as for the competition (lib/survey.php). The licence is only on the answer while it
 *   can be changed, then taken off by the nightly purge (bk_site_anonymise). Who has answered is
 *   kept apart (BookingSiteVoters, columns By*), without any date.
 * - READ OVER A PERIOD: an opinion counts in the month of the competition it was given with (BzMonth),
 *   so that what the archers think can be compared before and after a change of the site.
 */

require_once __DIR__ . '/clock.php';
require_once __DIR__ . '/lang.php';

if (!defined('BK_SITE_TEXT_MAX')) define('BK_SITE_TEXT_MAX', 2000);

/**
 * The questions, in the shape of a section of bk_survey_questions() plus 'choices' (one answer
 * among a few), mapped to BookingSiteSurveys columns.
 */
function bk_site_questions()
{
    return array(
        'title' => bk_t('SvSiteTitle'),
        'intro' => bk_t('SvSiteIntro'),
        'choices' => array(
            array('col' => 'BzWho', 'label' => bk_t('SvSiteWho'), 'options' => array(
                'self' => bk_t('SvSiteWhoSelf'), 'club' => bk_t('SvSiteWhoClub'), 'orga' => bk_t('SvSiteWhoOrga'))),
            array('col' => 'BzDevice', 'label' => bk_t('SvSiteDevice'), 'options' => array(
                'phone' => bk_t('SvSitePhone'), 'pc' => bk_t('SvSitePc'), 'tablet' => bk_t('SvSiteTablet'),
                'mix' => bk_t('SvSiteMix'))),
            array('col' => 'BzView', 'label' => bk_t('SvSiteView'), 'options' => array(
                'cal' => bk_t('SvSiteViewCal'), 'map' => bk_t('SvSiteViewMap'), 'both' => bk_t('SvSiteViewBoth'),
                'none' => bk_t('SvSiteViewNone'))),
        ),
        'items' => array(
            array('col' => 'BzLogin',    'label' => bk_t('SvSiteLogin')),
            array('col' => 'BzFind',     'label' => bk_t('SvSiteFind'), 'hint' => bk_t('SvSiteFindHint')),
            array('col' => 'BzRegister', 'label' => bk_t('SvSiteRegister'), 'hint' => bk_t('SvSiteRegisterHint')),
            array('col' => 'BzDocs',     'label' => bk_t('SvSiteDocs'), 'hint' => bk_t('SvSiteDocsHint')),
            array('col' => 'BzStats',    'label' => bk_t('SvSiteStats'), 'hint' => bk_t('SvSiteStatsHint')),
            array('col' => 'BzOverall',  'label' => bk_t('SvSiteOverall')),
        ),
        'texts' => array(
            array('col' => 'BzComment', 'label' => bk_t('SvSiteComment')),
        ),
    );
}

/**
 * Can this archer give or change an opinion on the site, from a survey open to them ($comp: 'comp'
 * of bk_survey_access)? ['ok' => bool, 'answer' => row|null]. Refused once the answer of the season
 * has been made anonymous: no second one.
 */
function bk_site_access($comp, $licence)
{
    $season = intval($comp->Season);
    $lic = StrSafe_DB(bk_clean_licence($licence));
    $row = safe_fetch(safe_r_sql("SELECT * FROM BookingSiteSurveys WHERE BzSeason = $season AND BzLicence = $lic")) ?: null;
    $ok = $row || !safe_fetch(safe_r_sql("SELECT 1 AS x FROM BookingSiteVoters WHERE BySeason = $season AND ByLicence = $lic"));
    return array('ok' => (bool) $ok, 'answer' => $row);
}

/**
 * Saves the opinion of the season from a POST array, and records in the roll that this archer has
 * given one. Emptied, it is removed and the archer leaves the roll. Only called after
 * bk_site_access() said ok. Returns 'saved' or 'empty'.
 */
function bk_site_save($comp, $licence, $post)
{
    $season = intval($comp->Season);
    $lic = StrSafe_DB(bk_clean_licence($licence));
    $q = bk_site_questions();
    $set = array(); $any = false;
    foreach ($q['choices'] as $c) {
        $v = $post[$c['col']] ?? '';
        $ok = is_string($v) && isset($c['options'][$v]);
        $set[$c['col']] = $ok ? StrSafe_DB($v) : 'NULL';
        $any = $any || $ok;
    }
    foreach ($q['items'] as $i) {
        $set[$i['col']] = bk_survey_rating($post[$i['col']] ?? null) ?? 'NULL';
        $any = $any || $set[$i['col']] !== 'NULL';
    }
    foreach ($q['texts'] as $t) {
        $v = bk_survey_text($post[$t['col']] ?? '', BK_SITE_TEXT_MAX);
        $set[$t['col']] = $v === '' ? 'NULL' : StrSafe_DB($v);
        $any = $any || $v !== '';
    }
    if (!$any) {
        safe_w_sql("DELETE FROM BookingSiteSurveys WHERE BzSeason = $season AND BzLicence = $lic");
        safe_w_sql("DELETE FROM BookingSiteVoters WHERE BySeason = $season AND ByLicence = $lic");
        return 'empty';
    }
    $upd = array();
    foreach ($set as $c => $v) $upd[] = "$c = $v";
    // Changed from the survey of a later competition, it is of that month: it speaks of the site then.
    $month = "DATE_FORMAT(" . StrSafe_DB($comp->ToWhenTo) . ", '%Y-%m-01')";
    $upd[] = "BzMonth = GREATEST(COALESCE(BzMonth, $month), $month)";
    // BzClose stays the one of the first survey: pushed back at each competition, the licence of
    // an archer who shoots every week-end would remain on the answer all season long.
    safe_w_sql("INSERT INTO BookingSiteSurveys (BzSeason, BzLicence, BzMonth, BzClose, " . implode(', ', array_keys($set)) . ")
        VALUES ($season, $lic, $month, " . StrSafe_DB($comp->CloseOn) . ", " . implode(', ', $set) . ")
        ON DUPLICATE KEY UPDATE " . implode(', ', $upd));
    safe_w_sql("INSERT IGNORE INTO BookingSiteVoters (BySeason, ByLicence) VALUES ($season, $lic)");
    return 'saved';
}

/** Months with at least one opinion: ['YYYY-MM' => [season, number of opinions]], in order. */
function bk_site_months()
{
    $out = array();
    $q = safe_r_sql("SELECT DATE_FORMAT(BzMonth, '%Y-%m') AS m, BzSeason, COUNT(*) AS n FROM BookingSiteSurveys
        WHERE BzMonth IS NOT NULL GROUP BY m, BzSeason ORDER BY m");
    while ($q && ($r = safe_fetch($q))) $out[$r->m] = array(intval($r->BzSeason), intval($r->n));
    return $out;
}

/** First and last month of a season: ['2026-09', '2027-08'] for 2027. */
function bk_site_season_span($season)
{
    return array((intval($season) - 1) . '-09', intval($season) . '-08');
}

/** The months from $from to $to, both included ('YYYY-MM'). */
function bk_site_month_list($from, $to)
{
    $out = array();
    for ($d = new DateTime($from . '-01'); $d->format('Y-m') <= $to; $d->modify('+1 month')) $out[] = $d->format('Y-m');
    return $out;
}

/** The period of the same length just before: a season is thus compared with the one before. */
function bk_site_span_before($from, $to)
{
    $n = count(bk_site_month_list($from, $to));
    return array((new DateTime($from . '-01'))->modify("-$n month")->format('Y-m'),
        (new DateTime($from . '-01'))->modify('-1 month')->format('Y-m'));
}

/**
 * Aggregated opinions of the months $from to $to ('YYYY-MM'), no identity anywhere: 'answers', 'q' and 'texts' as in
 * bk_survey_results(), 'choices' => [col => ['n' => answers, 'opt' => [option => count]]].
 */
function bk_site_results($from, $to)
{
    $q = bk_site_questions();
    $where = 'BzMonth BETWEEN ' . StrSafe_DB($from . '-01') . ' AND ' . StrSafe_DB($to . '-01');
    $out = bk_survey_aggregate('BookingSiteSurveys', $where, 'BzId',
        array_column($q['items'], 'col'), array_column($q['texts'], 'col'));
    $sel = array();
    foreach ($q['choices'] as $c) {
        foreach (array_keys($c['options']) as $o) $sel[] = "SUM({$c['col']} = " . StrSafe_DB($o) . ") AS {$c['col']}_$o";
    }
    $r = safe_fetch(safe_r_sql("SELECT " . implode(', ', $sel) . " FROM BookingSiteSurveys WHERE $where"));
    $out['choices'] = array();
    foreach ($q['choices'] as $c) {
        $opt = array();
        foreach (array_keys($c['options']) as $o) $opt[$o] = $r ? intval($r->{$c['col'] . '_' . $o}) : 0;
        $out['choices'][$c['col']] = array('n' => array_sum($opt), 'opt' => $opt);
    }
    return $out;
}

/**
 * Takes the licence off the opinions that can no longer be changed, and brings their date back to
 * the first of its month, too vague to point at a competition. A day's margin spares the time zones
 * overseas. Guarded: never fatal before the table exists. Called by bk_survey_anonymise() (nightly
 * purge).
 */
function bk_site_anonymise()
{
    $t = safe_fetch(safe_r_sql("SELECT 1 AS x FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'BookingSiteSurveys'", false, true));
    if (!$t) return;
    safe_w_sql("UPDATE BookingSiteSurveys SET BzLicence = CONCAT('#', BzId), BzClose = DATE_FORMAT(BzClose, '%Y-%m-01')
        WHERE BzLicence NOT LIKE '#%' AND BzClose < DATE_SUB(" . StrSafe_DB(bk_today()) . ", INTERVAL 1 DAY)");
}
