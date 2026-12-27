<?php
/**
 * SYNCHRO_FFTA — runs the assisted creation.
 *
 * Receives the #review form (basic data already checked against the extranet + assisted settings:
 * ISK, sessions, targets, rotation), creates the competition, then goes on to the entries.
 *
 * Rule: the ianseo core code is reused as MUCH as possible — GetSetupFile (distances / faces per
 * type), insertSession (sessions + targets + rotation + targets rebuilt),
 * setModuleParameter / Set_Tournament_Option (ISK), CreateTourSession (opening). Only the basic
 * INSERT is replicated from Tournament/index.php (stable schema) — to keep in step if ianseo adds
 * a column required at creation.
 * The free-text programme lines (registration desk, equipment inspection) are the other replicated
 * INSERT, from Scheduler/AjaxInsert.php (see sfa_schedule_text()).
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once($CFG->DOCUMENT_PATH . 'Common/Fun_ScriptsOnNewTour.inc.php');   // GetSetupFile
require_once($CFG->DOCUMENT_PATH . 'Common/Fun_Sessions.inc.php');
require_once($CFG->DOCUMENT_PATH . 'Common/Fun_Various.inc.php');            // calcMaxTeamPerson
require_once($CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Modules.php');            // setModuleParameter
require_once($CFG->DOCUMENT_PATH . 'Tournament/Fun_ManSessions.inc.php');    // insertSession
require_once($CFG->DOCUMENT_PATH . 'Scheduler/LibScheduler.php');           // InsertSched* (core programme)
require_once(__DIR__ . '/mapping.php');
require_once(__DIR__ . '/lib/schema.php');
require_once(__DIR__ . '/lib/events.php');

CheckTourSession(false);
sfa_schema();

$backTo = $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/create.php';

/** Back to the creation page with an error message. */
function sfa_fail(string $msg): void
{
    global $backTo;
    CD_redirect($backTo . '?err=' . rawurlencode($msg));
    exit;
}

/** HH:MM of a time field, or '' when the value is not a time. */
function sfa_hhmm(string $value): string
{
    return preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', trim($value), $m) ? $m[1] . ':' . $m[2] : '';
}

/**
 * Free-text line of the native programme (Scheduler, SchSesType 'Z'), written the way
 * Scheduler/AjaxInsert.php writes it. No core function creates such a line, and the session is
 * reset by TourOn.php before create-finish.php, so it is written here.
 */
function sfa_schedule_text(int $tid, string $day, string $hhmm, string $subTitle, string $text): void
{
    $dayDb   = StrSafe_DB($day);
    $startDb = StrSafe_DB($hhmm . ':00');
    $r = safe_fetch(safe_r_sql("SELECT MAX(SchOrder) AS MaxOrder FROM Scheduler
        WHERE SchTournament=$tid AND SchDay=$dayDb AND SchStart=$startDb"));
    $order = ($r ? (int) $r->MaxOrder : 0) + 1;

    safe_w_sql("INSERT INTO Scheduler SET SchUID=" . StrSafe_DB(md5(uniqid(mt_rand(), true)))
        . ", SchTournament=$tid, SchDay=$dayDb, SchStart=$startDb, SchDuration=0"
        . ", SchTitle='', SchSubTitle=" . StrSafe_DB($subTitle) . ", SchText=" . StrSafe_DB($text)
        . ", SchShift=NULL, SchOrder=$order, SchTargets='', SchLink='', SchLocation=''");
}

// Basic fields
$code    = trim((string) ($_POST['d_ToCode'] ?? ''));
$name    = trim($_POST['d_ToName'] ?? '');
$toType  = (int) ($_POST['d_ToType'] ?? 0);
$subIdx  = (int) ($_POST['d_SubRule'] ?? 0);
$fromY   = (int) ($_POST['xx_ToWhenFromYear'] ?? 0);
$fromM   = (int) ($_POST['xx_ToWhenFromMonth'] ?? 0);
$fromD   = (int) ($_POST['xx_ToWhenFromDay'] ?? 0);
$toY     = (int) ($_POST['xx_ToWhenToYear'] ?? 0);
$toM     = (int) ($_POST['xx_ToWhenToMonth'] ?? 0);
$toD     = (int) ($_POST['xx_ToWhenToDay'] ?? 0);

// Letters, digits, dot and hyphen: "_" and "%" are wildcards for ianseo, which finds competitions with LIKE.
if (!preg_match('/^[0-9a-z.-]{1,8}$/i', $code)) {
    sfa_fail(sfa_text('RunBadCode'));
}
if ($name === '' || $toType === 0 || $fromY === 0) {
    sfa_fail(sfa_text('RunNeedBasics'));
}

// Sessions: checked BEFORE the INSERT
// Every field of every session is required. The check comes before the competition is created:
// failing after the INSERT would leave a half-configured competition.
// Parallel arrays indexed by the same key (the row index of the page script).
$sesDays  = $_POST['sfa_ses_day']      ?? [];
$sesTimes = $_POST['sfa_ses_time']     ?? [];
$sesCible = $_POST['sfa_ses_cibles']   ?? [];
$sesAth   = $_POST['sfa_ses_rythme']   ?? [];
$sesDur   = $_POST['sfa_ses_duration'] ?? [];
$sesTrain = $_POST['sfa_ses_training'] ?? [];
$sesWarm  = $_POST['sfa_ses_warmends'] ?? [];
$sesDesk  = $_POST['sfa_ses_greffe']   ?? [];   // registration desk opening
$sesInsp  = $_POST['sfa_ses_inspect']  ?? [];   // equipment inspection, when it has its own time
$sesInspT = $_POST['sfa_ses_insptrain'] ?? [];  // 1 = inspection during the practice, no own time
$sesWarmT = $_POST['sfa_ses_warmtime'] ?? [];   // practice time, when it is not within the session
$sesOpt   = $_POST['sfa_ses_opt']      ?? [];   // [row => [key => 1]], questions of §5.E

if (!is_array($sesDays) || !count($sesDays)) {
    sfa_fail(sfa_text('RunNoSession'));
}
// HH:MM of each row, checked once and reused below: '' for a time that is not asked.
$times = [];
foreach ($sesDays as $i => $day) {
    $start = sfa_hhmm((string) ($sesTimes[$i] ?? ''));
    if ((int) ($sesCible[$i] ?? 0) <= 0 || (int) ($sesAth[$i] ?? 0) <= 0
        || (int) ($sesDur[$i] ?? 0) <= 0
        || !preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $day)) || $start === '') {
        sfa_fail(sfa_text('RunSessionFields'));
    }
    $train     = !empty($sesTrain[$i]);
    $inspTrain = !empty($sesInspT[$i]);
    $t = [
        'start' => $start,
        'desk'  => sfa_hhmm((string) ($sesDesk[$i] ?? '')),
        'insp'  => $inspTrain ? '' : sfa_hhmm((string) ($sesInsp[$i] ?? '')),
        'warm'  => $train ? '' : sfa_hhmm((string) ($sesWarmT[$i] ?? '')),
    ];
    if ($t['desk'] === '') {
        sfa_fail(sfa_text('RunNoDesk'));
    }
    if (!$inspTrain && $t['insp'] === '') {
        sfa_fail(sfa_text('RunNoInspect'));
    }
    // The practice is required in every discipline: within the session, or at its own time.
    if (!$train && $t['warm'] === '') {
        sfa_fail(sfa_text('RunNoPractice'));
    }
    foreach (['desk', 'insp', 'warm'] as $k) {
        if ($t[$k] !== '' && $t[$k] > $start) {
            sfa_fail(sfa_text('RunTooLate'));
        }
    }
    // The number of practice ends is required only when the practice is within the session.
    if ($train && (int) ($sesWarm[$i] ?? 0) <= 0) {
        sfa_fail(sfa_text('RunNoWarmEnds'));
    }
    $times[$i] = $t;
}

// A code already carried by a competition of this server, whoever created it: the INSERT would
// stop on the unique key with a raw database error (case seen after a creation was retried).
$q = safe_r_sql('SELECT ToName FROM Tournament WHERE ToCode=' . StrSafe_DB($code));
if ($r = safe_fetch($q)) {
    sfa_fail(sfa_text('RunExists', ['name' => $r->ToName, 'code' => $code]));
}

// Right to create (and, with AUTH, the claim on the code is recorded — as the core page does
// through possibleFeature).
$authOn = !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']);
if ($authOn && empty($_SESSION['AUTH_ROOT']) && !possibleFeature(AclRoot, AclReadWrite, $code)) {
    sfa_fail(sfa_text('RunNoRight'));
}

// Set and sub-rule: index (form) to code (stored), in the set the type is created with (French,
// or international for the types the French set does not have).
$rule    = sfa_type_rule($toType);
$subCode = sfa_type_rules($toType)[$subIdx - 1] ?? '';

$dbVer   = GetParameter('DBUpdate');
$tz      = trim($_POST['d_ToTimeZone'] ?? '+01:00');

// Basic INSERT (replicated from Tournament/index.php, stable schema)
$fromDate = sprintf('%04d-%02d-%02d', $fromY, $fromM, $fromD);
$toDate   = sprintf('%04d-%02d-%02d', $toY, $toM, $toD);

// ToWhere must NEVER be empty: a competition without a venue cannot be reached by the users
// (lists, booking…). When the organiser gave no exact venue (hall, ground), the town is used —
// never an empty field in the database.
$venue = trim($_POST['d_ToVenue'] ?? '');
$where = trim($_POST['d_ToWhere'] ?? '');
if ($where === '') {
    $where = $venue;
}

$Insert = "INSERT INTO Tournament SET "
    . "ToType="        . StrSafe_DB($toType)
    . ", ToCode="      . StrSafe_DB($code)
    . ", ToName="      . StrSafe_DB($name)
    . ", ToNameShort=" . StrSafe_DB(mb_substr($name, 0, 60))
    . ", ToIocCode="   . StrSafe_DB(trim($_POST['d_ToIocCode'] ?? ''))
    . ", ToCommitee="  . StrSafe_DB(trim($_POST['d_ToCommitee'] ?? ''))
    . ", ToComDescr="  . StrSafe_DB(trim($_POST['d_ToComDescr'] ?? ''))
    . ", ToWhere="     . StrSafe_DB($where)
    . ", ToTimeZone="  . StrSafe_DB($tz)
    . ", ToWhenFrom="  . StrSafe_DB($fromDate)
    . ", ToWhenTo="    . StrSafe_DB($toDate)
    . ", ToCurrency="  . StrSafe_DB($_POST['xx_ToCurrency'] ?? 'EUR')
    . ", ToPrintLang=" . StrSafe_DB($_POST['xx_ToPrintLang'] ?? '')
    . ", ToPrintChars=". StrSafe_DB((int) ($_POST['xx_ToPrintChars'] ?? 0))
    . ", ToPrintPaper=". (int) ($_POST['xx_ToPaperSize'] ?? 0)
    . ", ToUseHHT="    . (int) ($_POST['xx_ToUseHHT'] ?? 0)
    . ", ToDbVersion=" . StrSafe_DB($dbVer)
    . ", ToTypeSubRule=" . StrSafe_DB($subCode)
    . ", ToLocRule="   . StrSafe_DB($rule)
    . ", ToIsORIS="    . StrSafe_DB('')
    . ", ToVenue="     . StrSafe_DB($venue)
    . ", ToCountry="   . StrSafe_DB(trim($_POST['d_ToCountry'] ?? 'FRA'));

safe_w_sql($Insert);
$tid = safe_w_last_id();
if (!$tid) {
    sfa_fail(sfa_text('RunInsertFailed'));
}

// Calendar event behind this competition: its extranet coordinates stay only when the organiser
// kept the venue offered (lib/events.php). The event must be the one the code was built from.
$eprv = preg_replace('/\D/', '', (string) ($_POST['sfa_eprv_id'] ?? ''));
if ($eprv !== '' && ($ev = sfa_event_get((int) $eprv)) && $ev->FeCode === $code) {
    sfa_event_venue_decision((int) $eprv, (string) ($_POST['d_ToWhere'] ?? ''));
}

// Core set-up of the type (distances / faces / classes)
// The session is filled in for any internal need; the proper opening is done by TourOn.php at the
// end (core flow).
$_SESSION['TourId']           = $tid;
$_SESSION['TourCode']         = $code;
$_SESSION['TourRealWhenFrom'] = $fromDate;
$_SESSION['TourRealWhenTo']   = $toDate;

GetSetupFile($tid, $toType, $rule, $subIdx ?: 1, $subCode);
calcMaxTeamPerson([], true, $tid);

// Sessions (one session = one row, set in create.php after the discipline family — see
// MAPPING_TYPES_COMPETITION.md §5). Already checked above, before the INSERT.
//
// The real schedule of a session is NOT held by Session but by its FIRST DISTANCE
// (DistanceInformation: DiDay / DiStart / DiDuration / DiOptions) — where the Scheduler, the field
// displays and BOOKING read date, time, length and comment. Checked on a real, well-configured
// competition (ToId 181): SesDtStart / SesDtEnd are empty there and SesName holds a real session
// name (« HCL & FCO »), not a comment.
// So SesName stays empty (the organiser may name it) and the schedule is written with the core
// programme functions (Scheduler/LibScheduler.php), never with copied SQL.
$family  = sfa_session_families()[$toType] ?? '';
$options = sfa_session_options()[$family] ?? [];   // §5.E questions of this discipline

$order = 0;
foreach ($sesDays as $i => $day) {
    $order++;
    $day     = trim((string) $day);
    $time    = trim((string) $sesTimes[$i]);
    $archers = (int) $sesAth[$i];

    // SesType 'Q': insertSession updates ToNumSession, rebuilds the targets and creates / copies
    // the DistanceInformation rows of the session (needed just after).
    insertSession($tid, $order, 'Q', '', null, (int) $sesCible[$i], $archers, 1, 0);

    // Distance 1 = the whole session (ianseo convention, see the Scheduler and BOOKING).
    InsertSchedDate([$order => [1 => $day]]);
    InsertSchedTime([$order => [1 => $time]]);
    InsertSchedDuration([$order => [1 => (int) $sesDur[$i]]]);

    // Practice at its own time: the native warm-up of the distance (DiWarmStart / DiWarmDuration),
    // which the programme shows as such, running until the session starts. Set after the start,
    // which would otherwise move it.
    $warm = $times[$i]['warm'];
    if ($warm !== '') {
        [$sh, $sm] = explode(':', $times[$i]['start']);
        [$wh, $wm] = explode(':', $warm);
        InsertSchedTime([$order => [1 => $warm]], 'Warm');
        InsertSchedDuration([$order => [1 => ($sh * 60 + $sm) - ($wh * 60 + $wm)]], 'Warm');
    }

    // The programme is written in French whatever the user's language: it is the federal
    // programme of a French competition, and other modules read its wording (mandates).
    $comment = [];
    if (!empty($sesTrain[$i])) {
        // "Practice (3 ends) then qualification in AB-CD rotation" — the form organisers type (seen
        // on a real competition). The rotation label comes from §5.D of the mapping file; when it
        // is unknown for this number of archers, the mention is left out instead of invented.
        $rythme    = sfa_rythme_label($family, $archers);
        $volees    = (int) $sesWarm[$i];
        $comment[] = sfa_text($volees > 1 ? 'ProgPracticeN' : 'ProgPractice1', $volees, 'fr')
                   . ($rythme !== '' ? ' ' . sfa_text('ProgRotation', $rythme, 'fr') : '');
    } elseif ($warm !== '') {
        // The programme shows the comment of a session with a warm-up AS the warm-up line: it must
        // say what that line is.
        $comment[] = sfa_text('ProgPractice', null, 'fr');
    }
    if (!empty($sesInspT[$i])) {
        $comment[] = sfa_text('ProgInspectDuring', null, 'fr');
    }
    // §5.E questions: which ones apply is decided here from the discipline and the session order,
    // never from the form — only the ticked state comes from it.
    foreach ($options as $opt) {
        if ($order < $opt['from']) {
            continue;
        }
        $mention = !empty($sesOpt[$i][$opt['key']]) ? $opt['on'] : $opt['off'];
        if ($mention !== '') {
            $comment[] = $mention;
        }
    }
    if ($comment) {
        InsertSchedComment([$order => [1 => implode(' — ', $comment)]]);
    }
}

// ── Registration desk and equipment inspection: lines of the native programme ─
// Format agreed with the modules that read them (mandates): one line when both times are equal,
// the desk wording in SchSubTitle and the inspection wording in SchText; two lines otherwise,
// each wording keeping its own column. An inspection during the practice has no line of its own
// (it is in the session comment). A line shared by several sessions (same day, time and wording)
// is written once.
$deskLines = [];
foreach ($sesDays as $i => $day) {
    $day  = trim((string) $day);
    $desk = $times[$i]['desk'];
    $insp = $times[$i]['insp'];
    $deskText = sfa_text('ProgDesk', null, 'fr');
    $inspText = sfa_text('ProgInspect', null, 'fr');
    if ($insp === '') {
        $lines = [[$desk, $deskText, '']];
    } elseif ($desk === $insp) {
        $lines = [[$desk, $deskText, $inspText]];
    } else {
        $lines = [[$desk, $deskText, ''], [$insp, '', $inspText]];
    }
    foreach ($lines as [$hhmm, $subTitle, $text]) {
        $deskLines[$day . '|' . $hhmm . '|' . $subTitle . '|' . $text] = [$day, $hhmm, $subTitle, $text];
    }
}
foreach ($deskLines as [$day, $hhmm, $subTitle, $text]) {
    sfa_schedule_text($tid, $day, $hhmm, $subTitle, $text);
}

// Scoring by phone (ISK-NG)
// The form sends the core fields Module[ISK-NG][...] (block and fields drawn by ianseo). They are
// stored with setModuleParameter (generic, so it follows new ianseo fields), and the mode is
// mapped to UseApi as the core page does.
$isk = $_POST['Module']['ISK-NG'] ?? [];
$iskMode = $isk['Mode'] ?? '';
if (in_array($iskMode, ['ng-lite', 'ng-pro', 'ng-live'], true)) {
    // Pro without its licence number: kept in Pro, the organiser types the number later on the core
    // page (which itself goes back to Lite when saved without it).
    if (trim((string) ($isk['LicenseNumber'] ?? '')) === '') {
        unset($isk['LicenseNumber']);
    }

    foreach ($isk as $param => $value) {
        setModuleParameter('ISK-NG', $param, $value, $tid);
    }

    $apiType = ['ng-lite' => 11, 'ng-pro' => 12, 'ng-live' => 13];
    Set_Tournament_Option('UseApi', $apiType[$iskMode], false, $tid);
}

// Proper opening (core TourOn) then filling in (logos + bib)
// create-finish.php works out the next step itself (BOOKING or entries by hand) once its filling
// in is done — it cannot be done HERE: CheckTourSession(true) is true only once
// CreateTourSession() has run in TourOn.php.
CD_redirect($CFG->ROOT_DIR . 'Common/TourOn.php?ToId=' . $tid
    . '&BackTo=' . $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/create-finish.php');
exit;
