<?php
/**
 * admin/survey.php — results of the archers' satisfaction survey, for the competition
 * open in ianseo. Organiser page (ianseo template and ACL).
 *
 * Only aggregated figures and anonymous comments: nothing on this page tells who
 * answered what. Benchmark: average of the other competitions of the server (each one
 * weighs the same). Markup produced in PHP (no template alternation).
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');
require_once dirname(__DIR__, 2) . '/adm-lib.php';   // frame of the organiser pages

CheckTourSession(true);
checkFullACL(AclParticipants, 'pEntries', AclReadOnly);

require_once dirname(__DIR__) . '/lib/schema.php';
require_once dirname(__DIR__) . '/lib/archer.php';
require_once dirname(__DIR__) . '/lib/ui.php';
require_once dirname(__DIR__) . '/lib/survey.php';
require_once dirname(__DIR__) . '/lib/survey-ui.php';

bk_schema();

$TOUR = intval($_SESSION['TourId']);
$comp = bk_survey_access($TOUR, '')['comp'];
$res  = bk_survey_results($TOUR);
$part = bk_survey_participants($TOUR);
$bench = bk_survey_server_avg($TOUR);
$cfgUrl = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/competition.php';

$h = '<div id="bksv">';

// Status of the survey for this competition.
if ($comp) {
    $st = '';
    if (intval($comp->Level) < 2) {
        $st = bk_t('SvaClosedComp');
    } elseif (!intval($comp->SurveyOn)) {
        $st = bk_t('SvaOff', bk_e($cfgUrl));
    } elseif (!intval($comp->Started)) {
        $st = bk_t('SvaSoon', array('date' => bk_e(bk_date_fr($comp->OpenOn)), 'days' => intval(BK_SURVEY_DAYS)));
    } elseif (!intval($comp->Ended)) {
        $st = bk_t('SvaOpen', bk_e(bk_date_fr($comp->CloseOn)));
    } else {
        $st = bk_t('SvaClosed', array('since' => bk_e(bk_date_fr($comp->ClosedOn)), 'last' => bk_e(bk_date_fr($comp->CloseOn))));
    }
    $h .= '<div class="sv-status">' . $st . '</div>';
}

$rate = $part > 0 ? round(100 * $res['answers'] / $part) : 0;
$h .= '<div class="sv-cards">'
    . bk_sv_kpi(intval($res['answers']), bk_t('SvaAnswers'))
    . bk_sv_kpi(intval($part), bk_t('SvaRanked'))
    . bk_sv_kpi($rate . ' %', bk_t('SvaRate'))
    . '</div>';

if ($res['answers'] === 0) {
    $h .= '<p class="sv-empty">' . bk_e(bk_t('SvaNone')) . '</p>';
} else {
    $h .= bk_sv_legend($bench['comps'] > 0 ? bk_t('SvaBench', intval($bench['comps'])) : '');
    $n = 0;
    foreach (bk_survey_questions() as $sec) {
        $n++;
        $h .= '<h2>' . $n . ') ' . bk_e($sec['title']) . '</h2>'
            . bk_sv_ratings($sec['items'], $res['q'], $bench['avg'], bk_t('SvaOthers'))
            . bk_sv_comments($sec['texts'], $res['texts']);
    }
}
$h .= '</div>';

$PAGE_TITLE = bk_t('MnuSurvey');
$JS_SCRIPT = aut_adm_assets();
include('Common/Templates/head.php');
echo bk_sv_style();
echo aut_adm_open('booking/admin/survey.php', bk_t('MnuSurvey'), '', '', bk_e(bk_t('SvaAnon'))) . $h . aut_adm_close();
include('Common/Templates/tail.php');
