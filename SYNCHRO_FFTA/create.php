<?php
/**
 * SYNCHRO_FFTA — creation of a competition from an extranet event.
 *
 * No competition open. Lists the events of the federal calendar, checks the data, prefills the
 * fields and the assisted settings (sessions, targets, archers per target, scoring by phone);
 * create-run.php then creates the competition with the core functions.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
require_once(__DIR__ . '/ExtranetClient.php');
require_once(__DIR__ . '/mapping.php');
require_once(__DIR__ . '/lib/schema.php');
require_once(__DIR__ . '/lib/lang.php');

CheckTourSession(false);

// Right to create, as on the core page (Tournament/index.php): blocked only when AUTH is active
// AND the user lacks the right. On localhost (AUTH bypassed, AUTH_ENABLE empty), creating stays
// allowed, as the core's « New » menu entry.
$sfaAuthOn = !empty($CFG->USERAUTH) && !empty($_SESSION['AUTH_ENABLE']);
if ($sfaAuthOn && empty($_SESSION['AUTH_ROOT']) && !possibleFeature(AclRoot, AclReadWrite)) {
    CD_redirect($CFG->ROOT_DIR . 'noAccess.php');
    exit;
}

sfa_schema();

$AJAX = $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/ajax-create.php';
$RUN  = $CFG->ROOT_DIR . 'Modules/Custom/SYNCHRO_FFTA/create-run.php';
$BASE = ExtranetClient::BASE_PROD;   // creation: the federal calendar is read in production

// With BOOKING (online entries), the logical next step is opening the entries, not typing the
// participants — see create-finish.php for the redirection.
$BOOKING_ON = sfa_booking_present();

// Types and sub-rules offered: those of the French set, plus the types the mapping file sends to
// the international set (1440, field 24+24), which the French set does not have.
$offered = sfa_fr_sets()['types'];
foreach (sfa_base_rows() as $row) {
    if ($row['toType'] > 0 && sfa_type_rule($row['toType']) === 'default') {
        $offered[] = $row['toType'];
    }
}
$offered    = array_values(array_unique(array_map('intval', $offered)));
$typeLabels = [];
if ($offered) {
    $rs = safe_r_sql('SELECT TtId, TtType FROM TourTypes WHERE TtId IN (' . implode(',', $offered) . ') ORDER BY TtOrderBy');
    while ($r = safe_fetch($rs)) {
        $label = get_text($r->TtType, 'Tournament');
        $typeLabels[(int) $r->TtId] = sfa_type_rule((int) $r->TtId) === 'default' ? sfa_text('CrIntlSet', $label) : $label;
    }
}
// [ToType => [ ['idx'=>d_SubRule, 'label'=>...], ... ]]
$subMap = [];
foreach (array_keys($typeLabels) as $toType) {
    foreach (sfa_type_rules($toType) as $key => $code) {
        $subMap[$toType][] = ['idx' => $key + 1, 'label' => get_text($code, 'Install')];
    }
}

// Assisted sessions (§5 of MAPPING_TYPES_COMPETITION.md): limits and defaults per discipline
// family (TAE / 18m / Campagne / 3D / Beursault — para shares the family of its ToType).
$sesFamilies   = sfa_session_families();
$sesRythme     = sfa_rythme_bounds();
$sesPelotons   = sfa_pelotons_config();
$sesDurations  = sfa_session_durations();
$sesOptions    = sfa_session_options();   // §5.E: per-session questions of each family

// Discipline filter of the calendar: the file's disciplines (« all formulas » of each, the
// calendar's « X|all » values) until the extranet page gives its own detailed list.
$discOptions = '<option value="all">' . sfa_t('CrAll') . '</option>';
foreach (sfa_discipline_options() as $d) {
    $discOptions .= '<option value="' . sfa_e($d['value'] . '|all') . '">' . sfa_e($d['label']) . '</option>';
}

// Technical defaults: those of the last competition, or safe French values.
$def = ['cur' => 'EUR', 'lang' => '', 'chars' => 0, 'paper' => 0];
$rs = safe_r_sql("SELECT ToCurrency, ToPrintLang, ToPrintChars, ToPrintPaper
    FROM Tournament ORDER BY ToId DESC LIMIT 1");
if ($r = safe_fetch($rs)) {
    $def = ['cur' => $r->ToCurrency ?: 'EUR', 'lang' => $r->ToPrintLang,
            'chars' => (int) $r->ToPrintChars, 'paper' => (int) $r->ToPrintPaper];
}

// ISK modes available: the list ianseo builds (Api/*/ConfigOptions.php), which filters the Live
// mode (module_exists 'ISK-NG_Live'). Reused so it follows ianseo updates — never rewritten.
require_once($CFG->DOCUMENT_PATH . 'Common/Lib/Fun_Modules.php');
$IskType = [];
if (file_exists($CFG->DOCUMENT_PATH . 'Api/index.php') && function_exists('AvailableApis')) {
    foreach (AvailableApis() as $Api) {
        @include($CFG->DOCUMENT_PATH . 'Api/' . $Api . '/ConfigOptions.php');
    }
}
// Shared server (accounts module active): the modes its administrator opened to the organisers, as
// told by aut_isk_filter() when that module has it (ianseo loads it itself, no dependency on AUTH).
// Otherwise « none » and « lite » only. A closed mode saved anyway is switched back to lite when
// the competition is opened (aut_isk_enforce, AUTH).
if (!empty($CFG->USERAUTH)) {
    if (function_exists('aut_isk_filter')) {
        $IskType = aut_isk_filter($IskType);
    } else {
        unset($IskType['ng-pro'], $IskType['ng-live']);
    }
}
$ISK_CONFIG_URL = $CFG->ROOT_DIR . 'Tournament/index-getIskConfig.php';

// Notes under two fields of the Pro mode, naming the ianseo screens as its menus do.
$ISK_NOTES = json_encode([
    'UsePersonalDevices' => sfa_text('CrIskPersonal', [
        'page' => get_text('ISK-Configuration'),
        'col'  => get_text('UsePersonalDevices-Granted', 'Api'),
    ]),
    'LicenseNumber' => sfa_text('CrIskLicence', get_text('MenuLM_Competition Info')),
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

// Default of the ISK-NG « server URL » field (Lite / Pro): this ianseo server itself — nearly
// always right (the phone app talks to this same server). The organiser may change it.
$iskScheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$ISK_DEFAULT_URL = $iskScheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $CFG->ROOT_DIR;

$JS_TEXTS = sfa_js_texts([
    'DpRetryIn', 'DpTryAgainIn', 'DpBlocked', 'DpOffline', 'DpRetry', 'DpNeedBoth', 'DpConnecting',
    'DpError', 'DpClosed', 'DpColState', 'DpColDates', 'DpColName', 'DpColPlace', 'DpColOrg',
    'DpColCarac', 'DpParaGrouped', 'DpPara', 'CrAll', 'CrNeedsNet', 'CrRoleActive', 'CrSearch',
    'CrLevelFED', 'CrLevelLIG', 'CrLevelDEP', 'CrLevelCLU', 'CrLevelUsed', 'CrAnnounced',
    'CrUnreadable', 'CrNoneUpcoming', 'CrNone', 'CrPastHidden', 'CrDuels', 'CrTargets', 'CrTarget',
    'CrArchersPer', 'CrBis', 'CrDay', 'CrTimes', 'CrDesk', 'CrInspect', 'CrPractice', 'CrStart',
    'CrDuration', 'CrOptions', 'CrInspDuring', 'CrPracticeIn', 'CrEnds', 'CrDelSession',
    'CrChooseDisc', 'CrIskReset', 'CrNoVenue', 'CrVenueChanged', 'CrVenueOffered', 'CrGps',
    'CrMap', 'CrGpsLost', 'CrLoadingEvent', 'CrDayOne', 'CrDayRange', 'CrTypeMissing',
    'CrTypeAuto', 'CrTypeUnknown', 'CrTypeManual', 'CrWithDuels', 'CrExists', 'CrOpen',
    'CrExistsAlert', 'CrNeedType', 'CrCodeLong', 'CrNeedSession', 'CrIncomplete', 'CrTooLate',
    'CrNoWarmEnds',
]);

$PAGE_TITLE = sfa_text('CrPageTitle');
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
    #sfa { --bleu:#0254a8; --bleu-fonce:#01367c; --bleu-clair:#f0f4ff; --corail:#ff5043;
           --vert:#2ad56e; --gris:#4c4e50; --gris-clair:#7d8183; --bord:#d2d4d6; --fond:#f7f7f7; width:100%; }
    #sfa .card { border:1px solid var(--bord); border-radius:6px; background:#fff;
                 box-shadow:0 1px 3px rgba(0,0,0,.08); margin-bottom:16px; }
    #sfa .card > h3 { margin:0; padding:10px 14px; font-size:14px; color:#fff;
                      background:var(--bleu); border-radius:5px 5px 0 0; }
    #sfa .card > div { padding:14px; }
    #sfa .banner { background:var(--bleu-clair); border-left:4px solid var(--bleu); color:var(--gris);
                   border-radius:0 6px 6px 0; padding:10px 14px; margin-bottom:16px; font-size:13px; }
    #sfa .banner b { color:var(--bleu-fonce); }
    #sfa label { font-weight:600; color:var(--gris); }
    #sfa input[type=text], #sfa input[type=password], #sfa input[type=date], #sfa select, #sfa textarea {
        padding:7px 9px; border:1px solid var(--bord); border-radius:6px; font-size:13px; box-sizing:border-box; }
    #sfa input:focus, #sfa select:focus, #sfa textarea:focus {
        outline:none; border-color:var(--bleu); box-shadow:0 0 0 2px rgba(2,84,168,.15); }
    #sfa input[readonly] { background:#f2f2f2; color:var(--gris); cursor:default; }
    #sfa input[readonly]:focus { box-shadow:none; border-color:var(--bord); }
    #sfa button { border-radius:6px; border:1px solid var(--bord); background:var(--fond);
                  padding:8px 16px; font-size:13px; cursor:pointer; }
    #sfa button.primary { background:var(--bleu); border-color:var(--bleu); color:#fff; font-weight:600; }
    #sfa button.primary:hover { background:var(--bleu-fonce); }
    #sfa table.list { border-collapse:collapse; width:100%; font-size:12px; }
    #sfa table.list th { background:var(--bleu); color:#fff; padding:6px 8px; text-align:left; }
    #sfa table.list td { border-bottom:1px solid #e9e9e9; padding:6px 8px; vertical-align:top; }
    #sfa table.list tbody tr { cursor:pointer; }
    #sfa table.list tbody tr:hover td { background:var(--bleu-clair); }
    #sfa table.list tr.sel td { background:var(--bleu-clair); box-shadow:inset 3px 0 0 var(--bleu); }
    #sfa table.ses { border-collapse:collapse; width:100%; font-size:12px; margin-bottom:8px; }
    /* Headings on several lines if need be: the table must stay as narrow as possible so that
       the 2 columns fit side by side on a computer screen. */
    #sfa table.ses th { background:var(--bleu); color:#fff; padding:5px 6px; text-align:left; font-weight:600; }
    #sfa table.ses td { border-bottom:1px solid #e9e9e9; padding:5px 6px; vertical-align:middle; }
    #sfa .ses-step { display:inline-flex; align-items:center; gap:3px; white-space:nowrap; }
    #sfa .ses-step button { width:22px; height:22px; padding:0; line-height:1; font-size:14px; font-weight:bold; }
    #sfa .ses-step button:disabled { opacity:.35; cursor:default; }
    #sfa .ses-num { width:46px; text-align:center; padding:4px 2px; }
    #sfa .ses-day { width:128px; } #sfa .ses-dur { width:60px; text-align:center; }
    #sfa .ses-stack { display:flex; flex-direction:column; gap:4px; }
    /* Times stacked in one cell (desk, inspection, start), caption above the field: the table
       must stay narrow enough to never scroll sideways */
    #sfa .ses-h { display:flex; flex-direction:column; gap:1px; max-width:120px;
                  font-weight:400; font-size:11px; line-height:1.15; }
    #sfa .ses-h input { width:96px; }
    #sfa .ses-opt { font-weight:400; display:flex; align-items:flex-start; gap:4px; line-height:1.2; max-width:160px; }
    #sfa .ses-opt[hidden] { display:none; }
    #sfa #sfa-wait { position:sticky; top:4px; z-index:5; margin-bottom:16px; }
    #sfa .ses-bis-label { font-weight:400; display:flex; align-items:flex-start; gap:4px; margin-top:3px; line-height:1.2; }
    #sfa .ses-warm { display:block; font-size:11px; color:var(--gris); white-space:nowrap; padding-left:18px; }
    #sfa .ses-warmends { width:40px; }
    #sfa .ses-del { color:var(--corail); border-color:var(--corail); background:#fff; width:26px; height:26px; padding:0; line-height:1; }
    #sfa .ses-del:disabled { opacity:.35; cursor:default; }
    #sfa .pill { border:2px solid #aaa; background:#ddd; color:#333; border-radius:5px; padding:1px 6px; font-size:11px; font-weight:bold; }
    #sfa .pill.ok { background:#d2f4cd; border-color:#75ae77; color:#04ac0b; }
    #sfa .pill.ko { background:#ffd6db; border-color:#bb7575; color:#a80000; }
    #sfa .grid { display:grid; grid-template-columns:170px 1fr; gap:8px 12px; align-items:center; }
    #sfa .grid > label { text-align:right; }
    #sfa .grid2 { display:grid; grid-template-columns:150px 1fr; gap:8px 10px; align-items:center; }
    #sfa .cols2 { display:flex; gap:28px; flex-wrap:wrap; max-width:100%; }
    /* Competition data on the left, sessions on the right. The min-widths do the work: as soon as
       the 2 columns no longer fit side by side, flex-wrap stacks them — never a scroll bar,
       everything stays visible. min(): the minimum width gives way when the container is
       narrower, so nothing can overflow. */
    #sfa .col-base { flex:1 1 360px; min-width:min(340px, 100%); order:1; }
    #sfa .col-assist { flex:1 1 780px; min-width:min(780px, 100%); order:2; }
    /* Below this width, even stacked, the table no longer fits in columns: each session becomes a
       small card (caption + value per line), still with no sideways scrolling. */
    @media (max-width: 860px) {
        #sfa .col-base, #sfa .col-assist { flex-basis:auto; min-width:0; width:100%; }
        #sfa table.ses, #sfa table.ses tbody, #sfa table.ses tr, #sfa table.ses td { display:block; width:100%; }
        #sfa table.ses thead { display:none; }
        #sfa table.ses tr { border:1px solid var(--bord); border-radius:6px; padding:4px 8px; margin-bottom:10px; }
        #sfa table.ses td { display:flex; justify-content:space-between; align-items:center; gap:12px;
                            border-bottom:1px solid #f0f0f0; }
        #sfa table.ses tr td:last-child { border-bottom:0; justify-content:flex-end; }
        #sfa table.ses td::before { content:attr(data-label); font-weight:600; color:var(--gris); }
        #sfa table.ses td:last-child::before { content:none; }
    }
    #sfa .grid .full, #sfa .grid2 .full, #sfa .grid input, #sfa .grid2 input, #sfa .grid select, #sfa .grid2 select, #sfa .grid textarea { max-width:100%; box-sizing:border-box; }
    #sfa #IskConfig table { width:100%; }
    #sfa #IskConfig input[type=text], #sfa #IskConfig select { padding:5px 7px; }
    #sfa h4 { margin:0 0 8px; font-size:13px; color:var(--bleu-fonce); border-bottom:1px solid var(--bord); padding-bottom:4px; }
    #sfa .full { width:100%; }
    #sfa .err   { color:var(--corail); font-weight:600; font-size:13px; }
    #sfa .muted { color:var(--gris-clair); font-size:12px; }
    #sfa .warn  { background:#fff6d5; border:1px solid #e0a800; border-radius:4px; padding:.6em .9em; font-size:13px; }
    #sfa .login { max-width:420px; }
    #sfa-bar { position:fixed; top:4px; right:8px; z-index:99989; background:var(--bleu-fonce,#01367c);
               color:#fff; font:11px Verdana,Arial,sans-serif; border-radius:14px; padding:4px 12px;
               opacity:.94; box-shadow:0 1px 4px rgba(0,0,0,.3); display:none; }
    #sfa-bar select { font:11px Verdana,Arial,sans-serif; margin-left:6px; max-width:260px;
                      border-radius:8px; border:0; padding:1px 4px; background:#eef4fb; color:#01367c; }
    #sfa-bar a { color:#a7d6ff; text-decoration:none; margin-left:10px; cursor:pointer; }
    #sfa-bar a:hover { color:#fff; text-decoration:underline; }

    /* Loading mark: three bouncing dots (a fade when motion is reduced) */
    #sfa .sfa-dots { display:inline-flex; gap:6px; vertical-align:middle; margin-left:4px; }
    #sfa .sfa-dots i { width:8px; height:8px; border-radius:50%; background:var(--bleu); opacity:.4;
        animation:sfaBounce 1s ease-in-out infinite; }
    #sfa .sfa-dots i:nth-child(2){ animation-delay:.16s; }
    #sfa .sfa-dots i:nth-child(3){ animation-delay:.32s; }
    @keyframes sfaBounce { 0%,80%,100%{ transform:translateY(0); opacity:.4; } 40%{ transform:translateY(-7px); opacity:1; } }
    @keyframes sfaFade   { 0%,100%{ opacity:.3; } 50%{ opacity:1; } }
    @media (prefers-reduced-motion: reduce) {
        #sfa .sfa-dots i { animation-name:sfaFade; }   /* fade, no jump: stays visible */
    }
</style>

<?php
$err = !empty($_GET['err'])
    ? '<div class="warn" style="margin-bottom:16px"><b>' . sfa_t('CrNotCreated') . '</b> ' . sfa_e($_GET['err']) . '</div>'
    : '';

$isk = '';
if ($IskType) {
    $opts = '<option value="">— ' . sfa_t('CrNone2') . ' —</option>';
    foreach ($IskType as $val => $opt) {
        $opts .= '<option value="' . sfa_e($val) . '">' . sfa_e($opt) . '</option>';
    }
    $isk = '<h4 style="margin-top:18px">' . sfa_t('CrIskTitle') . '</h4>
        <div class="grid2">
          <label for="IskSelect">' . sfa_t('CrIskSystem') . '</label>
          <select name="Module[ISK-NG][Mode]" id="IskSelect" oldval="" onchange="ChangeIskConfig(this)">' . $opts . '</select>
        </div>
        <div id="ISK-Messages"></div>
        <!-- Fields of the mode, loaded from the core endpoint of ianseo (they follow its updates) -->
        <div id="IskConfig" style="margin-top:8px"></div>';
}

$types = '<option value="">— ' . sfa_t('CrChoose') . ' —</option>';
foreach ($typeLabels as $id => $lab) {
    $types .= '<option value="' . (int) $id . '">' . sfa_e($lab) . '</option>';
}

$submit = $BOOKING_ON
    ? '<button type="submit" class="primary">' . sfa_t('CrCreateBooking') . '</button>
        <span class="muted">' . sfa_t('CrCreateBookingHelp') . '</span>'
    : '<button type="submit" class="primary">' . sfa_t('CrCreateEntries') . '</button>
        <span class="muted">' . sfa_t('CrCreateEntriesHelp') . '</span>';

echo '<div id="sfa-bar">🔗 Extranet FFTA
    <select id="bar-role" style="display:none"></select>
    <a id="bar-logout">' . sfa_t('DpLogout') . '</a>
</div>

<div id="sfa">
  <div class="banner"><b>' . sfa_t('CrCalendar') . '</b> (' . sfa_e($BASE) . ') — ' . sfa_t('CrBanner') . '</div>

  <div class="warn" id="sfa-wait" style="display:none"></div>
  ' . $err . '

  <!-- Shown while the extranet session is being checked: the user is not led to believe a new
       sign-in is needed when a valid cookie exists. -->
  <div class="card login" id="checking">
    <h3>Extranet FFTA</h3>
    <div><p class="muted" style="margin:0">' . sfa_t('DpChecking') . '
      <span class="sfa-dots"><i></i><i></i><i></i></span></p></div>
  </div>

  <div class="card login" id="auth" style="display:none">
    <h3>' . sfa_t('DpLoginTitle') . '</h3>
    <div>
      <p class="muted" style="margin-top:0">' . sfa_t('DpLoginHelp') . '</p>
      <p><label for="u">' . sfa_t('DpUser') . '</label><br><input type="text" id="u" class="full" autocomplete="off"></p>
      <p><label for="p">' . sfa_t('DpPass') . '</label><br><input type="password" id="p" class="full" autocomplete="new-password"></p>
      <p><label for="o">' . sfa_t('CrMfa') . '
          <span id="mfa-i" title="' . sfa_t('CrMfaMore') . '"
                style="display:inline-block;width:16px;height:16px;line-height:16px;text-align:center;
                       border-radius:50%;background:var(--bleu);color:#fff;font-size:11px;font-style:italic;
                       cursor:pointer;font-family:serif">i</span>
          <small class="muted">— ' . sfa_t('DpOtpHint') . '</small></label><br>
        <input type="text" id="o" class="full" autocomplete="off" maxlength="8" inputmode="numeric" placeholder="' . sfa_t('DpOtpPh') . '">
        <span id="mfa-help" class="muted" style="display:none;margin-top:6px;background:var(--bleu-clair);
              border-left:3px solid var(--bleu);border-radius:0 4px 4px 0;padding:6px 8px">' . sfa_t('CrMfaHelp') . '</span></p>
      <p><button type="button" class="primary" id="btn-login">' . sfa_t('DpSignIn') . '</button> <span id="m1" class="muted"></span></p>
    </div>
  </div>

  <div class="card" id="list-card" style="display:none">
    <h3>' . sfa_t('CrYourEvents') . '</h3>
    <div>
      <p id="role-active" class="muted"></p>
      <p>
        <label for="from">' . sfa_t('DpFrom') . '</label>
        <input type="date" id="from">
        <label for="to">' . sfa_t('DpTo') . '</label>
        <input type="date" id="to">
        <label for="disc">' . sfa_t('CrDiscipline') . '</label>
        <select id="disc">' . $discOptions . '</select>
        <button type="button" id="btn-list">' . sfa_t('DpSearch') . '</button>
        <span id="m2" class="muted"></span>
      </p>
      <p class="muted">
        <label style="font-weight:400"><input type="checkbox" id="hide-past" checked> ' . sfa_t('CrHidePast') . '</label>
      </p>
      <div id="list-diag"></div>
      <div id="list"></div>
    </div>
  </div>

  <form class="card" id="review" style="display:none" method="post" action="' . sfa_e($RUN) . '">
    <h3>' . sfa_t('CrReview') . '</h3>
    <div>
      <input type="hidden" name="d_ToNameShort" id="f-short">
      <input type="hidden" name="d_ToIocCode" value="">
      <input type="hidden" name="d_ToCountry" value="FRA">
      <input type="hidden" name="d_ToTimeZone" id="f-tz">
      <input type="hidden" name="xx_ToCurrency" value="' . sfa_e($def['cur']) . '">
      <input type="hidden" name="xx_ToPrintLang" value="' . sfa_e($def['lang']) . '">
      <input type="hidden" name="xx_ToPrintChars" value="' . (int) $def['chars'] . '">
      <input type="hidden" name="xx_ToPaperSize" value="' . (int) $def['paper'] . '">
      <input type="hidden" name="xx_ToUseHHT" value="0">
      <input type="hidden" name="xx_ToWhenFromDay" id="f-fd">
      <input type="hidden" name="xx_ToWhenFromMonth" id="f-fm">
      <input type="hidden" name="xx_ToWhenFromYear" id="f-fy">
      <input type="hidden" name="xx_ToWhenToDay" id="f-td">
      <input type="hidden" name="xx_ToWhenToMonth" id="f-tm">
      <input type="hidden" name="xx_ToWhenToYear" id="f-ty">

      <div id="prop-note"></div>

      <div class="cols2">
      <div class="col-assist">
        <h4>' . sfa_t('CrSessions') . '</h4>
        <table class="ses" id="ses-table">
          <thead><tr>
            <th id="ses-th-pel">' . sfa_t('CrTargets') . '</th>
            <th id="ses-th-ath">' . sfa_t('CrArchersPer', sfa_text('CrTarget')) . '</th>
            <th>' . sfa_t('CrDay') . '</th>
            <th>' . sfa_t('CrTimes') . '</th>
            <th>' . sfa_t('CrDuration') . '</th>
            <th>' . sfa_t('CrOptions') . '</th>
            <th></th>
          </tr></thead>
          <tbody id="ses-body"></tbody>
        </table>
        <p class="muted" id="ses-hint" style="margin:6px 0">' . sfa_t('CrChooseDisc') . '</p>
        <button type="button" id="ses-add" disabled>+ ' . sfa_t('CrAddSession') . '</button>
        ' . $isk . '
      </div>

      <div class="col-base">
      <div class="grid">
        <label>' . sfa_t('CrCode') . '</label>
        <span><input type="text" name="d_ToCode" id="f-code" maxlength="8" size="10" readonly> <span id="code-warn" class="err"></span></span>

        <label for="f-name">' . sfa_t('DpName') . '</label>
        <textarea name="d_ToName" id="f-name" rows="2" class="full"></textarea>

        <label>' . sfa_t('CrOrganiser') . '</label>
        <input type="text" name="d_ToCommitee" id="f-commitee" maxlength="10" readonly>

        <label for="f-comdescr">' . sfa_t('CrStructure') . '</label>
        <input type="text" name="d_ToComDescr" id="f-comdescr" class="full">

        <label for="f-where">' . sfa_t('DpTown') . '</label>
        <input type="text" name="d_ToVenue" id="f-where" class="full">

        <label for="f-precis">' . sfa_t('CrVenue') . '</label>
        <span><input type="text" name="d_ToWhere" id="f-precis" class="full" required maxlength="255"
              placeholder="' . sfa_t('CrVenuePh') . '">
              <input type="hidden" name="sfa_eprv_id" id="f-eprv">
              <span id="f-venue-info" class="muted" style="display:block;margin-top:3px"></span></span>

        <label>' . sfa_t('DpDates') . '</label>
        <span id="f-dates-text" class="muted"></span>

        <label for="f-type">' . sfa_t('CrDiscipline') . '</label>
        <select name="d_ToType" id="f-type">' . $types . '</select>

        <label for="f-sub">' . sfa_t('CrSubRule') . '</label>
        <select name="d_SubRule" id="f-sub"><option value="">—</option></select>
      </div>
      </div><!-- /col-base -->
      </div><!-- /cols2 -->

      <p style="margin-top:14px">' . $submit . '</p>
    </div>
  </form>
</div>
';
?>

<script>
(function () {
    'use strict';
    var AJAX   = '<?= addslashes($AJAX) ?>';
    var SUBMAP = <?= json_encode($subMap, JSON_UNESCAPED_UNICODE) ?>;
    var AUTH_ON = <?= $sfaAuthOn ? 'true' : 'false' ?>;   // AUTH present: #sfa-bar hidden, role followed
    var SFA_T = <?= $JS_TEXTS ?>;
    // Sessions per discipline family (MAPPING_TYPES_COMPETITION.md §5).
    var FAMILIES  = <?= json_encode($sesFamilies, JSON_UNESCAPED_UNICODE) ?>;
    var RYTHME    = <?= json_encode($sesRythme, JSON_UNESCAPED_UNICODE) ?>;
    var PELOTONS  = <?= json_encode($sesPelotons, JSON_UNESCAPED_UNICODE) ?>;
    var DURATIONS = <?= json_encode($sesDurations, JSON_UNESCAPED_UNICODE) ?>;
    var OPTIONS   = <?= json_encode($sesOptions, JSON_UNESCAPED_UNICODE) ?>;
    var WARM_ENDS_DEFAULT = 3;   // practice ends, the usual value (may be changed per row)
    var $ = function (id) { return document.getElementById(id); };

    /** A text of the page; a is put in place of {$a}, or each a[k] in place of {$a[k]}. */
    function T(k, a) {
        var s = SFA_T[k] || k;
        if (a === undefined) { return s; }
        if (a !== null && typeof a === 'object') {
            Object.keys(a).forEach(function (n) { s = s.split('{$a[' + n + ']}').join(String(a[n])); });
            return s;
        }
        return s.split('{$a}').join(String(a));
    }

    function send(action, data) {
        var body = new URLSearchParams(Object.assign({sfa_action: action}, data || {}));
        return fetch(AJAX, {method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:body.toString()})
            .then(function (r) { return r.json(); });
    }

    /**
     * The FFTA site (or this server's pacing) may ask to wait: the delay is shown to the user and
     * the same request leaves again on its own. noRetry: actions never repeated blindly (login).
     */
    function post(action, data, noRetry) {
        return send(action, data).then(function (r) {
            if (r && r.wait > 0 && !noRetry) {
                return waitFor(r.wait, r.msg).then(function () { return post(action, data); });
            }
            return r;
        });
    }

    function waitFor(sec, text) {
        return new Promise(function (resolve) {
            var box = $('sfa-wait'), left = Math.max(1, parseInt(sec, 10) || 1);
            box.style.display = '';
            (function tick() {
                if (left <= 0) { box.style.display = 'none'; resolve(); return; }
                box.innerHTML = '⏳ ' + esc(text || '') + ' <b>' + esc(T('DpRetryIn', left)) + '</b>';
                left--;
                setTimeout(tick, 1000);
            })();
        });
    }
    function esc(s){ var d=document.createElement('div'); d.textContent=s==null?'':s; return d.innerHTML; }
    function msg(id,t,e){ var x=$(id); x.className=e?'err':'muted'; x.textContent=t||''; }
    // Loading mark: text and three bouncing dots.
    function dots(t){ return (t ? esc(t)+' ' : '') + '<span class="sfa-dots"><i></i><i></i><i></i></span>'; }
    function loadCard(t){ return '<p class="muted">' + dots(t) + '</p>'; }
    function msgLoad(id,t){ var x=$(id); x.className='muted'; x.innerHTML=dots(t); }

    function placeBar() {
        var bar=$('sfa-bar'), top=4;
        document.querySelectorAll('[id$="-bar"]').forEach(function(o){
            if(o!==bar && o.offsetParent!==null && getComputedStyle(o).position==='fixed')
                top=Math.max(top, o.getBoundingClientRect().bottom+4);
        });
        bar.style.top=top+'px';
    }

    // Default dates: today to today + 21 days
    (function(){
        var t=new Date(), iso=function(d){return d.toISOString().slice(0,10);};
        $('from').value = iso(new Date(t.getFullYear(), t.getMonth(), t.getDate()));
        $('to').value   = iso(new Date(t.getFullYear(), t.getMonth(), t.getDate()+21));
    })();

    /** Discipline filter: the extranet's own list replaces the file's one, selection kept. */
    function fillDisciplines(list) {
        if (!list || !list.length) return;
        var sel = $('disc'), cur = sel.value;
        sel.innerHTML = '<option value="all">' + esc(T('CrAll')) + '</option>';
        list.forEach(function (d) {
            var o = document.createElement('option');
            o.value = d.value; o.textContent = d.label; o.selected = (d.value === cur);
            sel.appendChild(o);
        });
    }

    /**
     * With AUTH, ITS bar (#aut-bar) already carries the role change: ours stays hidden and the
     * extranet role was aligned by the server (see ajax-create.php), with nothing to choose here.
     */
    function connected(roles, shared, disciplines) {
        fillDisciplines(disciplines);
        $('auth').style.display='none';
        $('list-card').style.display='';
        if (!AUTH_ON) {
            $('sfa-bar').style.display='block';
            $('bar-logout').style.display = shared ? 'none' : '';
            placeBar();
            if ((roles||[]).length>1) {
                var sel=$('bar-role'); sel.innerHTML='';
                roles.forEach(function(r){ var o=document.createElement('option');
                    o.value=r.value; o.textContent=r.label; o.selected=r.selected; sel.appendChild(o); });
                sel.style.display='inline-block';
            }
        }
        // Extranet role now active — shown even when AUTH hides the selector, to check that the
        // automatic matching chose the right level.
        var active = (roles||[]).filter(function(r){ return r.selected; })[0];
        $('role-active').textContent = active ? T('CrRoleActive', active.label) : '';
        search();
    }

    /** Check over: the waiting card is hidden and the right thing shown. */
    function doneChecking(showLogin) {
        $('checking').style.display = 'none';
        $('auth').style.display = showLogin ? '' : 'none';
    }

    post('status').then(function(r){
        if (r.ok && r.logged) { doneChecking(false); connected(r.roles, r.shared, r.disciplines); return; }
        // Offline or blocked: said plainly rather than a sign-in form that would fail and suggest a
        // credentials problem.
        if (r.ok && (r.offline || r.blocked)) { doneChecking(false); offlineNotice(r.msg, r.blocked); return; }
        doneChecking(true);   // no valid session: the form
    }).catch(function () { doneChecking(true); });

    /** "No connection" (or "access refused") notice at the top of the page, form hidden. */
    function offlineNotice(text, blocked) {
        $('checking').style.display = 'none';
        $('auth').style.display = 'none';
        $('list-card').style.display = 'none';
        $('review').style.display = 'none';
        var box = document.createElement('div');
        box.className = 'warn';
        box.style.cssText = 'border-left-color:#cc3333;background:#fdecea;margin-bottom:16px';
        box.innerHTML = '<b>' + esc(T(blocked ? 'DpBlocked' : 'DpOffline')) + '</b><br>'
            + esc(text || T('CrNeedsNet'))
            + '<br><button type="button" class="primary" style="margin-top:8px" '
            + 'onclick="location.reload()">' + esc(T('DpRetry')) + '</button>';
        $('sfa').insertBefore(box, $('sfa').firstChild);
    }

    // MFA « i »: shows or hides the explanation
    var mfaI = $('mfa-i');
    if (mfaI) mfaI.addEventListener('click', function () {
        var h = $('mfa-help');
        h.style.display = (h.style.display === 'block') ? 'none' : 'block';
    });

    $('btn-login').addEventListener('click', function(){
        var u=$('u').value.trim(), p=$('p').value, o=$('o').value.trim();
        if(!u||!p){ msg('m1',T('DpNeedBoth'),true); return; }
        msgLoad('m1',T('DpConnecting'));
        // Opens the Espace Dirigeant, then the extranet from it (r.ok = extranet, needed to create).
        // noRetry: credentials are never resent on their own after a delay.
        post('login',{sfa_user:u, sfa_pass:p, sfa_otp:o}, true).then(function(r){
            $('p').value=''; $('o').value='';
            if(r.wait){ msg('m1', r.msg+' '+T('DpTryAgainIn', r.wait), true); return; }
            if(!r.ok){ msg('m1',r.msg,true); return; }
            connected(r.roles, false, r.disciplines);
        }).catch(function(e){ msg('m1',T('DpError', e.message),true); });
    });

    $('bar-logout').addEventListener('click', function(){
        post('logout').then(function(){
            $('auth').style.display=''; $('list-card').style.display='none';
            $('review').style.display='none'; $('sfa-bar').style.display='none';
            msg('m1',T('DpClosed'));
        });
    });

    $('bar-role').addEventListener('change', function(){
        post('role',{sfa_role:this.value}).then(function(r){ if(r.ok) search(); else alert(r.msg); });
    });

    $('btn-list').addEventListener('click', search);
    $('disc').addEventListener('change', search);
    $('hide-past').addEventListener('change', function(){ renderList(lastEvents); });

    var lastEvents = [];

    // One search at a time: clicks during a search ask for ONE more search, not a burst.
    var searching = false, searchAgain = false;

    function search() {
        if (searching) { searchAgain = true; return; }
        searching = true;
        $('list').innerHTML=loadCard(T('CrSearch'));
        $('list-diag').innerHTML='';
        $('review').style.display='none';
        post('list',{sfa_from:$('from').value, sfa_to:$('to').value, sfa_disc:$('disc').value}).then(function(r){
            if(!r.ok){ $('list').innerHTML='<p class="err">'+esc(r.msg)+'</p>'; return; }
            fillDisciplines(r.disciplines);
            lastEvents = r.events||[];
            showListDiag(r.diag);
            renderList(lastEvents);
        }).catch(function(e){ $('list').innerHTML='<p class="err">'+esc(T('DpError', e.message))+'</p>'; })
        .then(function(){
            searching = false;
            if (searchAgain) { searchAgain = false; search(); }
        });
    }

    /**
     * Visible diagnosis: the level (search[Pers]) the extranet really used, and the number of
     * events it ANNOUNCES against the number the module could read. When they clearly differ, the
     * cause is not the role or level but a table built differently at that level — shown here,
     * without opening the browser's tools.
     */
    function showListDiag(d) {
        if (!d) { return; }
        var mismatch = d.raw_total !== null && d.raw_total > 0 && d.parsed === 0;
        var lvl = SFA_T['CrLevel' + d.pers] || d.pers || '—';
        var h = '<p class="muted">' + esc(T('CrLevelUsed', lvl))
              + (d.raw_total !== null ? ' · ' + esc(T('CrAnnounced', d.raw_total)) : '') + '</p>';
        if (mismatch) {
            h = '<p class="warn">⚠ ' + esc(T('CrUnreadable', {n: d.raw_total, level: lvl})) + '</p>' + h;
        }
        $('list-diag').innerHTML = h;
    }

    /** Last date of an event, or null. */
    function lastDate(ev) {
        var m = (ev.dates||'').match(/(\d{2})\/(\d{2})\/(\d{4})/g) || [];
        var max = null;
        m.forEach(function(d){ var p=d.split('/'); var dt=new Date(+p[2],p[1]-1,+p[0]);
            if(!max || dt>max) max=dt; });
        return max;
    }

    function renderList(events) {
        var today = new Date(); today.setHours(0,0,0,0);
        var hidePast = $('hide-past').checked;
        var shown = events.filter(function(ev){
            if(!hidePast) return true;
            var d = lastDate(ev);
            return !d || d >= today;
        });

        if(!shown.length){
            $('list').innerHTML = '<p class="muted">' + esc(T(hidePast && events.length ? 'CrNoneUpcoming' : 'CrNone')) + '</p>';
            return;
        }

        var hidden = events.length - shown.length;
        var note = hidden>0 ? '<p class="muted">'+esc(T('CrPastHidden', hidden))+'</p>' : '';

        var h=note+'<table class="list"><thead><tr>';
        ['DpColState', 'DpColDates', 'DpColName', 'DpColPlace', 'DpColOrg', 'DpColCarac'].forEach(function(k){
            h+='<th>'+esc(T(k))+'</th>';
        });
        h+='</tr></thead><tbody>';
        shown.forEach(function(ev){
            var pills=''; Object.keys(ev.pills).forEach(function(k){ pills+='<span class="pill '+ev.pills[k]+'">'+esc(k)+'</span> '; });
            // Calendar state: validated in green, postponed or cancelled in red.
            if(!pills && ev.etat){ pills='<span class="pill '+(/^valid/i.test(ev.etat)?'ok':'ko')+'">'+esc(ev.etat)+'</span>'; }
            var para = ev.para ? ' <span class="pill" title="'+esc(T('DpParaGrouped'))+'">＋ '+esc(T('DpPara'))+'</span>' : '';
            if(ev.duels){ para += ' <span class="pill">'+esc(T('CrDuels'))+'</span>'; }
            h+='<tr data-id="'+esc(ev.id)+'"><td>'+(pills||esc(ev.etat))+'</td><td>'+esc(ev.dates)+'</td>'
             +'<td>'+esc(ev.nom)+para+'</td><td>'+esc(ev.lieu)+'</td><td>'+esc(ev.organisateur)+'</td>'
             +'<td>'+esc(ev.carac)+'</td></tr>';
        });
        $('list').innerHTML=h+'</tbody></table>';
        $('list').querySelectorAll('tr[data-id]').forEach(function(tr){
            tr.addEventListener('click', function(){
                $('list').querySelectorAll('tr.sel').forEach(function(x){x.classList.remove('sel');});
                tr.classList.add('sel'); loadEvent(tr.getAttribute('data-id'));
            });
        });
    }

    function fillSubOptions(toType, selectIdx) {
        var sel=$('f-sub'); sel.innerHTML='<option value="">—</option>';
        (SUBMAP[toType]||[]).forEach(function(s){
            var o=document.createElement('option'); o.value=s.idx; o.textContent=s.label;
            if(selectIdx && String(s.idx)===String(selectIdx)) o.selected=true;
            sel.appendChild(o);
        });
    }
    // Sessions (one row each, driven by the discipline family — §5 of the mapping file:
    // FAMILIES / RYTHME / PELOTONS / DURATIONS)
    var sesIdx = 0;

    function familyFor(toType) { return FAMILIES[toType] || null; }
    function sesCurrentFamily() { return familyFor($('f-type').value); }

    /** Title of column 1 and unit (target / group) of the family — §5.B of the mapping file. */
    function sesLabels(fam) {
        var cfg = PELOTONS[fam] || {};
        return { title: cfg.title || T('CrTargets'), unit: cfg.unit || T('CrTarget') };
    }

    /** Outdoor and indoor are shot on targets, courses and Beursault in groups. */
    function sesApplyLabels(fam) {
        var l = sesLabels(fam);
        $('ses-th-pel').textContent = l.title;
        $('ses-th-ath').textContent = T('CrArchersPer', l.unit);
        // data-label: the captions used in card mode (narrow screen)
        $('ses-body').querySelectorAll('.ses-pel-cell').forEach(function (td) {
            td.setAttribute('data-label', l.title);
        });
        $('ses-body').querySelectorAll('.ses-ath-cell').forEach(function (td) {
            td.setAttribute('data-label', T('CrArchersPer', l.unit));
        });
    }

    /** Default day of the first session added on its own = first day of the competition. */
    function sesDefaultDay() {
        var y = $('f-fy').value, m = $('f-fm').value, d = $('f-fd').value;
        if (!y || !m || !d) return '';
        var pad = function (n) { return String(n).padStart(2, '0'); };
        return y + '-' + pad(m) + '-' + pad(d);
    }

    // Greyed (readonly) ONLY when the value really cannot be typed (the « bis groups » toggle has
    // only 2 values, Beursault archers per target is fixed) — otherwise a normal field that can be
    // typed in, like the length, besides the +/- buttons kept for quick entry.
    function pelotonsCellHtml(fam, val) {
        var cfg = PELOTONS[fam];
        if (cfg && cfg.mode === 'toggle') {
            var checked = (val === cfg.on);
            return '<input type="number" class="ses-num ses-pel" readonly value="' + (checked ? cfg.on : cfg.off) + '">'
                 + '<label class="ses-bis-label"><input type="checkbox" class="ses-pel-bis"' + (checked ? ' checked' : '') + '> ' + esc(T('CrBis')) + '</label>';
        }
        var def = cfg ? cfg.default : 24;
        var v = (val != null && !isNaN(val)) ? val : def;
        return '<span class="ses-step">'
             + '<button type="button" class="ses-pel-minus">−</button>'
             + '<input type="number" class="ses-num ses-pel" required min="1" value="' + v + '">'
             + '<button type="button" class="ses-pel-plus">+</button></span>';
    }

    function athCellHtml(fam, val) {
        var b = RYTHME[fam];
        if (b && b.fixed) {
            return '<input type="number" class="ses-num ses-ath" readonly value="' + b.min + '">';
        }
        var min = b ? b.min : 1, max = b ? b.max : null, def = b ? b.default : 4;
        var v = (val != null && !isNaN(val)) ? Math.min(Math.max(val, min), (max != null ? max : val)) : def;
        return '<span class="ses-step">'
             + '<button type="button" class="ses-ath-minus">−</button>'
             + '<input type="number" class="ses-num ses-ath" required min="' + min + '"' + (max != null ? ' max="' + max + '"' : '') + ' value="' + v + '">'
             + '<button type="button" class="ses-ath-plus">+</button></span>';
    }

    /** Wires the +/- buttons of a stepper AND typing in the field (no ceiling when max===null). */
    function wireStepper(scope, minusSel, plusSel, valSel, min, max, onChange) {
        var minus = scope.querySelector(minusSel), plus = scope.querySelector(plusSel), val = scope.querySelector(valSel);
        if (!minus || !plus || !val) return;
        function clamp(v) {
            v = parseInt(v, 10);
            if (isNaN(v)) v = (min != null ? min : 0);
            if (min != null) v = Math.max(v, min);
            if (max != null) v = Math.min(v, max);
            return v;
        }
        function refresh() {
            var v = parseInt(val.value, 10) || 0;
            minus.disabled = (min != null && v <= min);
            plus.disabled = (max != null && v >= max);
        }
        minus.addEventListener('click', function () {
            val.value = clamp((parseInt(val.value, 10) || 0) - 1); refresh(); if (onChange) onChange();
        });
        plus.addEventListener('click', function () {
            val.value = clamp((parseInt(val.value, 10) || 0) + 1); refresh(); if (onChange) onChange();
        });
        // Typing in the field (not readonly): clamped again on change, like the length.
        val.addEventListener('change', function () {
            val.value = clamp(val.value); refresh(); if (onChange) onChange();
        });
        refresh();
    }

    /** Builds or rebuilds the groups + archers cells of a row for a family. */
    function wirePelAthCell(tr, fam, pelVal, athVal) {
        var i = tr.dataset.idx;
        var pelTd = tr.querySelector('.ses-pel-cell'), athTd = tr.querySelector('.ses-ath-cell');
        pelTd.innerHTML = pelotonsCellHtml(fam, pelVal);
        athTd.innerHTML = athCellHtml(fam, athVal);

        var pelInput = pelTd.querySelector('.ses-pel'); pelInput.name = 'sfa_ses_cibles[' + i + ']';
        var athInput = athTd.querySelector('.ses-ath'); athInput.name = 'sfa_ses_rythme[' + i + ']';

        var pcfg = PELOTONS[fam];
        if (pcfg && pcfg.mode === 'toggle') {
            pelTd.querySelector('.ses-pel-bis').addEventListener('change', function () {
                pelInput.value = this.checked ? pcfg.on : pcfg.off;
            });
        } else {
            wireStepper(pelTd, '.ses-pel-minus', '.ses-pel-plus', '.ses-pel', 1, null);
        }
        var b = RYTHME[fam];
        if (!b || !b.fixed) {
            wireStepper(athTd, '.ses-ath-minus', '.ses-ath-plus', '.ses-ath', b ? b.min : 1, b ? b.max : null,
                function () { refreshDuration(tr); });
        }
    }

    /** Fills the length from DURATIONS[family][archers] — never once the user changed it by hand. */
    function refreshDuration(tr) {
        if (tr.dataset.durDirty === '1') return;
        var fam = sesCurrentFamily();
        var athInput = tr.querySelector('.ses-ath');
        if (!fam || !athInput) return;
        var mins = (DURATIONS[fam] || {})[parseInt(athInput.value, 10)];
        if (mins != null) { tr.querySelector('.ses-dur').value = mins; }
    }

    /**
     * Rows were added or removed: delete buttons, and the §5.E questions that depend on the
     * position (e.g. « Parcours repiqueté » is not asked for the first session). A question not
     * asked is disabled, so it is not sent; the server decides again from the order anyway.
     */
    function sesRowsChanged() {
        var rows = $('ses-body').querySelectorAll('tr');
        rows.forEach(function (tr, pos) {
            tr.querySelector('.ses-del').disabled = (rows.length <= 1);
            tr.querySelectorAll('.ses-fopt').forEach(function (cb) {
                var label = cb.closest('label');
                var asked = (pos + 1) >= parseInt(label.dataset.from, 10);
                label.hidden = !asked;
                cb.disabled = !asked;
            });
        });
    }

    /** §5.E checkboxes of a family for one row; checked = {key: true} to keep. */
    function wireFamOptions(tr, fam, checked) {
        var i = tr.dataset.idx;
        tr.querySelector('.ses-famopts').innerHTML = (OPTIONS[fam] || []).map(function (o) {
            return '<label class="ses-opt" data-from="' + esc(o.from) + '">'
                 + '<input type="checkbox" class="ses-fopt" data-key="' + esc(o.key) + '" value="1"'
                 + ' name="sfa_ses_opt[' + i + '][' + esc(o.key) + ']"' + (checked && checked[o.key] ? ' checked' : '') + '> '
                 + esc(o.label) + '</label>';
        }).join('');
    }

    function famOptionsChecked(tr) {
        var out = {};
        tr.querySelectorAll('.ses-fopt').forEach(function (cb) { if (cb.checked) out[cb.dataset.key] = true; });
        return out;
    }

    function removeSessionRow(tr) {
        if ($('ses-body').querySelectorAll('tr').length <= 1) return;   // at least 1 session
        tr.remove();
        sesRowsChanged();
    }

    function sesRowValues(tr) {
        return {
            pel: parseInt(tr.querySelector('.ses-pel').value, 10),
            ath: parseInt(tr.querySelector('.ses-ath').value, 10),
            day: tr.querySelector('.ses-day').value,
            desk: tr.querySelector('.ses-desk').value,
            insp: tr.querySelector('.ses-insp').value,
            warmTime: tr.querySelector('.ses-warmtime').value,
            time: tr.querySelector('.ses-time').value,
            dur: tr.querySelector('.ses-dur').value,
            inspTrain: tr.querySelector('.ses-insptrain').checked,
            train: tr.querySelector('.ses-train').checked,
            warm: tr.querySelector('.ses-warmends').value,
            opts: famOptionsChecked(tr)
        };
    }

    /** Shows a field with its `required`, or hides it without: see syncTimeCells(). */
    function showRequired(box, input, on) {
        box.style.display = on ? '' : 'none';
        if (on) { input.setAttribute('required', 'required'); }
        else    { input.removeAttribute('required'); }
    }

    /**
     * Each box ticked moves a time out of the « Horaires » column into the session comment:
     * inspection during the practice → no inspection time; practice within the session → no
     * practice time, but its number of ends. `required` follows the display — a required field
     * that is hidden would block the submission (the browser cannot point at it).
     */
    function syncTimeCells(tr) {
        var train = tr.querySelector('.ses-train').checked;
        var inspTrain = tr.querySelector('.ses-insptrain').checked;
        showRequired(tr.querySelector('.ses-warm'), tr.querySelector('.ses-warmends'), train);
        showRequired(tr.querySelector('.ses-h-warm'), tr.querySelector('.ses-warmtime'), !train);
        showRequired(tr.querySelector('.ses-h-insp'), tr.querySelector('.ses-insp'), !inspTrain);
    }

    /** Adds a session row. copyFrom (optional) = values of the previous row, taken as they are. */
    function addSessionRow(copyFrom) {
        var fam = sesCurrentFamily();
        if (!fam) return;
        var i = sesIdx++;
        var tr = document.createElement('tr');
        tr.dataset.idx = i;

        var day   = copyFrom ? copyFrom.day   : sesDefaultDay();
        var desk  = copyFrom ? copyFrom.desk  : '';
        var insp  = copyFrom ? copyFrom.insp  : '';
        var warmTime  = copyFrom ? copyFrom.warmTime  : '';
        var time  = copyFrom ? copyFrom.time  : '';
        var inspTrain = copyFrom ? copyFrom.inspTrain : true;
        var train = copyFrom ? copyFrom.train : (fam === 'TAE' || fam === '18m');
        var warm  = copyFrom ? copyFrom.warm  : WARM_ENDS_DEFAULT;
        var b = RYTHME[fam];
        var athDefault = copyFrom ? copyFrom.ath : (b ? b.default : 4);
        var durTable = DURATIONS[fam] || {};
        var dur = copyFrom ? copyFrom.dur : (durTable[athDefault] != null ? durTable[athDefault] : '');

        // Every field of a session is required: a competition cannot be created with an incomplete
        // session. data-label is used by the card display on phones.
        tr.innerHTML =
            '<td class="ses-pel-cell"></td>' +   // data-label set by sesApplyLabels()
            '<td class="ses-ath-cell"></td>' +
            '<td data-label="' + esc(T('CrDay')) + '"><input type="date" class="ses-day" required name="sfa_ses_day[' + i + ']" value="' + esc(day || '') + '"></td>' +
            // In the order of the day: desk, inspection, practice, start. Inspection and practice
            // only show when their box (Options column) says they have a time of their own.
            '<td data-label="' + esc(T('CrTimes')) + '"><div class="ses-stack">' +
                '<label class="ses-h">' + esc(T('CrDesk')) + ' <input type="time" class="ses-desk" required name="sfa_ses_greffe[' + i + ']" value="' + esc(desk || '') + '"></label>' +
                '<label class="ses-h ses-h-insp">' + esc(T('CrInspect')) + ' <input type="time" class="ses-insp" name="sfa_ses_inspect[' + i + ']" value="' + esc(insp || '') + '"></label>' +
                '<label class="ses-h ses-h-warm">' + esc(T('CrPractice')) + ' <input type="time" class="ses-warmtime" name="sfa_ses_warmtime[' + i + ']" value="' + esc(warmTime || '') + '"></label>' +
                '<label class="ses-h">' + esc(T('CrStart')) + ' <input type="time" class="ses-time" required name="sfa_ses_time[' + i + ']" value="' + esc(time || '') + '"></label>' +
            '</div></td>' +
            '<td data-label="' + esc(T('CrDuration')) + '"><input type="number" class="ses-dur" required min="1" name="sfa_ses_duration[' + i + ']" value="' + esc(dur) + '"></td>' +
            '<td data-label="' + esc(T('CrOptions')) + '"><div class="ses-stack">' +
                '<label class="ses-opt">' +
                    '<input type="hidden" name="sfa_ses_insptrain[' + i + ']" value="0">' +
                    '<input type="checkbox" name="sfa_ses_insptrain[' + i + ']" value="1" class="ses-insptrain"' + (inspTrain ? ' checked' : '') + '>' +
                    ' ' + esc(T('CrInspDuring')) + '</label>' +
                '<label class="ses-opt">' +
                    '<input type="hidden" name="sfa_ses_training[' + i + ']" value="0">' +
                    '<input type="checkbox" name="sfa_ses_training[' + i + ']" value="1" class="ses-train"' + (train ? ' checked' : '') + '>' +
                    ' ' + esc(T('CrPracticeIn')) + '</label>' +
                '<span class="ses-warm">' +
                    '<input type="number" class="ses-warmends" min="1" max="20" ' +
                        'name="sfa_ses_warmends[' + i + ']" value="' + esc(warm) + '"> ' + esc(T('CrEnds')) +
                '</span>' +
                '<span class="ses-famopts ses-stack"></span>' +
            '</div></td>' +
            '<td><button type="button" class="ses-del" title="' + esc(T('CrDelSession')) + '">✕</button></td>';

        wirePelAthCell(tr, fam, copyFrom ? copyFrom.pel : null, copyFrom ? copyFrom.ath : null);
        wireFamOptions(tr, fam, copyFrom ? copyFrom.opts : null);

        tr.querySelector('.ses-dur').addEventListener('input', function () { tr.dataset.durDirty = '1'; });
        tr.querySelector('.ses-del').addEventListener('click', function () { removeSessionRow(tr); });
        tr.querySelector('.ses-train').addEventListener('change', function () { syncTimeCells(tr); });
        tr.querySelector('.ses-insptrain').addEventListener('change', function () { syncTimeCells(tr); });
        syncTimeCells(tr);

        $('ses-body').appendChild(tr);
        $('ses-hint').style.display = 'none';
        sesRowsChanged();
        sesApplyLabels(fam);
    }

    $('ses-add').addEventListener('click', function () {
        var rows = $('ses-body').querySelectorAll('tr');
        var last = rows[rows.length - 1];
        addSessionRow(last ? sesRowValues(last) : null);
    });

    /** Called when the discipline changes: enables / disables « Add », clamps the existing rows
     * to the new limits, adds the first row when the table is empty. */
    function sesRefreshFamily() {
        var fam = sesCurrentFamily();
        $('ses-add').disabled = !fam;
        if (!fam) {
            $('ses-hint').textContent = T('CrChooseDisc');
            $('ses-hint').style.display = '';
            return;
        }
        var rows = Array.prototype.slice.call($('ses-body').querySelectorAll('tr'));
        if (!rows.length) { addSessionRow(null); return; }
        rows.forEach(function (tr) {
            var pelInput = tr.querySelector('.ses-pel'), athInput = tr.querySelector('.ses-ath');
            var pelVal = pelInput ? parseInt(pelInput.value, 10) : null;
            var athVal = athInput ? parseInt(athInput.value, 10) : null;
            wirePelAthCell(tr, fam, pelVal, athVal);
            wireFamOptions(tr, fam, famOptionsChecked(tr));
            refreshDuration(tr);
        });
        sesRowsChanged();
        sesApplyLabels(fam);
    }

    $('f-type').addEventListener('change', function () { fillSubOptions(this.value, ''); sesRefreshFamily(); });

    // Core ISK block: the fields of the mode come from the ianseo endpoint (index-getIskConfig.php),
    // so they follow the ianseo updates. ChangeIskConfig is global because the list calls it from
    // its onchange (as on the core page).
    var IskResetAlert = T('CrIskReset');
    var ISK_DEFAULT_URL = '<?= addslashes($ISK_DEFAULT_URL) ?>';
    // Federal server (accounts module): URL / security code / QR code stay prefilled and sent, but
    // are not shown — nothing the organiser has to choose ($CFG->USERAUTH, no dependency on AUTH).
    var ISK_HIDE_PREFILLED = <?= !empty($CFG->USERAUTH) ? 'true' : 'false' ?>;
    var ISK_NOTES = <?= $ISK_NOTES ?>;

    /**
     * Prefills the core ISK fields just loaded (empty for a competition that does not exist yet)
     * with safe values, so the organiser need not look for them:
     *  - server URL = this ianseo server itself (nearly always);
     *  - security code = a random 4-digit code, never 0000 (the core page empties it when saved);
     *  - QR code required = Yes (Lite mode only).
     * Never overwrites a value already there (fragment reloaded after a change).
     *
     * On a federal server (accounts module active), these 3 settings need not be shown: they are
     * always the same and the organiser has nothing to change. They are filled in, then only THEIR
     * ROW is hidden — the fields stay in the form and are sent, the core markup is unchanged.
     */
    function iskPrefillDefaults() {
        var url = $('IskConfig').querySelector('input[name="Module[ISK-NG][ServerUrl]"]');
        if (url && !url.value) { url.value = ISK_DEFAULT_URL; }

        var pin = $('IskConfig').querySelector('input[name="Module[ISK-NG][ServerUrlPin]"]');
        if (pin && !pin.value) { pin.value = String(1 + Math.floor(Math.random() * 9999)).padStart(4, '0'); }

        var qr = $('IskConfig').querySelector('select[name="Module[ISK-NG][ForceQRCodeScanning]"]');
        if (qr) { qr.value = '1'; }

        if (ISK_HIDE_PREFILLED) {
            [url, pin, qr].forEach(function (el) {
                var tr = el && el.closest('tr');
                if (tr) { tr.style.display = 'none'; }
            });
        }
    }

    /** Writes the module's notes under the fields of the Pro mode, in place of the core's own text. */
    function iskNotes() {
        Object.keys(ISK_NOTES).forEach(function (name) {
            var el = $('IskConfig').querySelector('[name="Module[ISK-NG][' + name + ']"]');
            var td = el && el.closest('td');
            if (!td) { return; }
            Array.from(td.childNodes).forEach(function (n) { if (n.nodeType === 3) { n.remove(); } });
            var note = document.createElement('div');
            note.className = 'muted';
            note.style.marginTop = '4px';
            note.textContent = ISK_NOTES[name];
            td.appendChild(note);
        });
    }

    window.ChangeIskConfig = function(){
        var sel = $('IskSelect'); if(!sel) return;
        var m = $('ISK-Messages');
        if(sel.value!==sel.getAttribute('oldval') && sel.getAttribute('oldval')!=='') {
            if(m) m.innerHTML='<div class="warn" style="margin:6px 0">'+IskResetAlert+'</div>';
        } else if(m){ m.innerHTML=''; }
        fetch('<?= addslashes($ISK_CONFIG_URL) ?>?api='+encodeURIComponent(sel.value), {credentials:'same-origin'})
            .then(function(r){ return r.json(); })
            .then(function(d){ $('IskConfig').innerHTML = d.html || ''; iskPrefillDefaults(); iskNotes(); })
            .catch(function(){ /* no ISK available: nothing to do */ });
    };

    // One event page at a time: only the LAST row clicked meanwhile is fetched next.
    var evLoading = false, evNext = null;
    // Competition of this server already carrying the code of the event shown ({id, name}), or null.
    var existing = null;

    // Venue offered by the extranet for the event shown, its coordinates, and why it is missing.
    var offeredVenue = '', venueGeo = null, venueMsg = '';

    /** Line under « Lieu précis »: where the venue comes from, and what changing it does. */
    function showVenueInfo() {
        var box = $('f-venue-info'), cur = ($('f-precis').value || '').trim();
        if (!offeredVenue) {
            box.textContent = T('CrNoVenue') + (venueMsg ? ' (' + venueMsg + ')' : '');
            return;
        }
        if (cur !== offeredVenue.trim()) {
            box.innerHTML = '<span class="err">' + esc(T('CrVenueChanged')) + '</span>';
            return;
        }
        var h = esc(T('CrVenueOffered'));
        if (venueGeo) {
            var lat = venueGeo.lat, lon = venueGeo.lon;
            h += ' ' + esc(T('CrGps', lat + ', ' + lon)) + ' — <a target="_blank" rel="noopener" href="'
               + 'https://www.openstreetmap.org/?mlat=' + encodeURIComponent(lat) + '&mlon=' + encodeURIComponent(lon)
               + '#map=17/' + encodeURIComponent(lat) + '/' + encodeURIComponent(lon) + '">' + esc(T('CrMap')) + '</a>.'
               + ' ' + esc(T('CrGpsLost'));
        }
        box.innerHTML = h;
    }
    $('f-precis').addEventListener('input', showVenueInfo);
    var TOUR_ON = '<?= addslashes($CFG->ROOT_DIR) ?>Common/TourOn.php?ToId=';

    function loadEvent(id) {
        $('review').style.display='';
        $('review').scrollIntoView({behavior:'smooth', block:'start'});   // takes the user to the creation block
        $('prop-note').innerHTML=loadCard(T('CrLoadingEvent'));
        if (evLoading) { evNext = id; return; }
        evLoading = true;
        existing = null;
        // « Valide + Para » tag of the row: grouped row, or the tag in the characteristics.
        var ev = lastEvents.filter(function(e){ return String(e.id)===String(id); })[0] || {};
        var vp = ev.para || /valide\s*\+\s*para/i.test(ev.carac||'');
        post('event',{sfa_id:id, sfa_vp: vp?1:0}).then(function(r){
            evLoading = false;
            if (evNext !== null) {
                var next = evNext; evNext = null;
                if (String(next) !== String(id)) { loadEvent(next); return; }
            }
            if(!r.ok){ $('prop-note').innerHTML='<p class="err">'+esc(r.msg)+'</p>'; return; }
            var pf=r.prefill, pr=r.proposal;

            $('f-code').value=pf.code; $('code-warn').textContent=pf.codeWarn||'';
            $('f-name').value=pf.name; $('f-short').value=(pf.name||'').slice(0,60);
            $('f-commitee').value=pf.commitee; $('f-comdescr').value=pf.comdescr;
            $('f-where').value=pf.where;
            $('f-eprv').value=pf.eprv||'';
            // Venue offered by the extranet, editable; its coordinates are kept only if it stays as is.
            offeredVenue = (r.venue && r.venue.text) || '';
            venueGeo = (r.venue && r.venue.lat !== null && r.venue.lon !== null) ? r.venue : null;
            venueMsg = (r.venue && r.venue.msg) || '';
            $('f-precis').value = offeredVenue;
            showVenueInfo();
            $('f-tz').value=pf.timezone||'';   // country = FRA in a hidden field, no visible field

            // Sessions belong to each event: the table starts empty again.
            $('ses-body').innerHTML=''; sesIdx=0;

            $('f-fy').value=pf.fromY; $('f-fm').value=pf.fromM; $('f-fd').value=pf.fromD;
            $('f-ty').value=pf.toY;   $('f-tm').value=pf.toM;   $('f-td').value=pf.toD;
            var pad=function(n){return String(n).padStart(2,'0');};
            var ds=pad(pf.fromD)+'/'+pad(pf.fromM)+'/'+pf.fromY, de=pad(pf.toD)+'/'+pad(pf.toM)+'/'+pf.toY;
            $('f-dates-text').textContent = (ds===de) ? T('CrDayOne', ds) : T('CrDayRange', {from: ds, to: de});

            $('f-type').value = pr.creatable ? pr.toType : '';
            // A type the list does not offer leaves the select empty without a word: say it.
            if(pr.creatable && $('f-type').value !== String(pr.toType)){
                pr = {creatable:false, why:T('CrTypeMissing', pr.toType)};
            }
            if(pr.creatable){
                fillSubOptions(pr.toType, pr.subIdx);
                $('prop-note').innerHTML='<p class="muted">'+esc(T('CrTypeAuto'))+'</p>';
            } else {
                $('f-type').value=''; fillSubOptions('', '');
                $('prop-note').innerHTML='<p class="warn">'+esc(pr.why||T('CrTypeUnknown'))
                    +' '+esc(T('CrTypeManual'))+'</p>';
            }
            if(r.event && r.event.duels){
                $('prop-note').innerHTML += '<p class="muted">'+esc(T('CrWithDuels'))+'</p>';
            }
            // Already created on this server: the code is unique, a second creation cannot work.
            existing = r.exists || null;
            if(existing){
                $('prop-note').innerHTML='<p class="warn">'+esc(T('CrExists', existing.name))
                    +' <a href="'+TOUR_ON+existing.id+'">'+esc(T('CrOpen'))+'</a></p>';
            }
            sesRefreshFamily();
        }).catch(function(e){
            evLoading = false; evNext = null;
            $('prop-note').innerHTML='<p class="err">'+esc(T('DpError', e.message))+'</p>';
        });
    }

    $('review').addEventListener('submit', function(e){
        if(existing){
            e.preventDefault();
            alert(T('CrExistsAlert', existing.name));
            return;
        }
        if(!$('f-type').value){ e.preventDefault(); alert(T('CrNeedType')); return; }
        if(($('f-code').value||'').length>8){
            e.preventDefault();
            alert(T('CrCodeLong'));
            return;
        }
        // Sessions: every row must be complete (required already covers the fields; this check
        // catches « no session » and doubles the browser's validation).
        var rows = $('ses-body').querySelectorAll('tr');
        if(!rows.length){
            e.preventDefault();
            alert(T('CrNeedSession'));
            return;
        }
        var incomplete = false, warmMissing = false, late = false;
        rows.forEach(function(tr){
            // Inspection and practice times only count when they are shown (see syncTimeCells).
            var times = ['.ses-desk'];
            if(!tr.querySelector('.ses-insptrain').checked) times.push('.ses-insp');
            if(!tr.querySelector('.ses-train').checked) times.push('.ses-warmtime');
            ['.ses-pel', '.ses-ath', '.ses-day', '.ses-time', '.ses-dur'].concat(times).forEach(function(sel){
                var el = tr.querySelector(sel);
                if(!el || String(el.value).trim() === '') incomplete = true;
            });
            // HH:MM strings compare in time order.
            var start = tr.querySelector('.ses-time').value;
            times.forEach(function(sel){
                var v = tr.querySelector(sel).value;
                if(v && start && v > start) late = true;
            });
            if(tr.querySelector('.ses-train').checked
               && String(tr.querySelector('.ses-warmends').value).trim() === '') warmMissing = true;
        });
        if(incomplete){
            e.preventDefault();
            alert(T('CrIncomplete'));
            return;
        }
        if(late){
            e.preventDefault();
            alert(T('CrTooLate'));
            return;
        }
        if(warmMissing){
            e.preventDefault();
            alert(T('CrNoWarmEnds'));
        }
    });

    window.addEventListener('resize', placeBar);
})();
</script>

<?php include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
