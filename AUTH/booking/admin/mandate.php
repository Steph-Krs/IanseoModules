<?php
/**
 * admin/mandate.php — competition mandate generator (organiser).
 *
 * Three roles:
 *  1. Settings page (ianseo look): style (template, colour), then the content in the order of the
 *     invitation — what comes from the competition, with a tick or a cross and the page that sets
 *     it, and the free texts. At the right, the summary: what the invitation holds, in its style,
 *     redrawn as the settings change; it stays on screen, and each line leads to its field.
 *  2. Preview (?print=1): standalone HTML document in the chosen colours. The rendering itself
 *     lives in bk_mandate_document() (lib), shared with the public view the archers read.
 *  3. Paper (?pdf=1): the same content through the core's PDF classes (lib/mandate-pdf.php).
 *
 * Above the settings, folded: the announcement for the social networks (lib/promo.php).
 *
 * For a computer, in the frame shared by AUTH's organiser pages (adm-lib.php): preview and PDF at
 * the right of the title, ONE save button fixed at the bottom right.
 */
define('HTDOCS', dirname(__DIR__, 5));
require_once(HTDOCS . '/config.php');

CheckTourSession(true);
checkFullACL(AclParticipants, 'pEntries', AclReadWrite);

require_once dirname(__DIR__) . '/lib/schema.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/mandate.php';
require_once dirname(__DIR__) . '/lib/bib-colour.php';
require_once dirname(__DIR__) . '/lib/promo.php';     // announcement on the social networks
require_once dirname(__DIR__) . '/lib/archer.php';   // bk_csrf_*
require_once dirname(__DIR__) . '/lib/ui.php';       // bk_e, bk_date_*
require_once dirname(__DIR__, 2) . '/adm-lib.php';   // frame of the organiser pages

bk_schema();

$TOUR = intval($_SESSION['TourId']);
$cfg  = bk_comp_config($TOUR);
$msg  = '';
$err  = '';
$self = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/mandate.php';
$settingsUrl = $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/admin/competition.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!bk_csrf_check()) {
        $err = bk_t('SessionExpired');
    } else {
        $data = bk_mandate_from_post($_POST);
        // The picker shows the automatic colour: left as it is, nothing is chosen, and the
        // invitation keeps following the club's logo.
        $auto = bk_ct_one($TOUR)['auto'];
        if ($auto !== '' && $data['color'] === $auto) $data['color'] = BK_CT_DEFAULT;
        bk_mandate_save($TOUR, $data);
        $cfg = bk_comp_config($TOUR);
        bk_bib_sync($TOUR, bk_mandate_get($cfg)['color']);   // the default bib takes the colour
        $msg = bk_t('AmSaved');
    }
}

$m    = bk_mandate_get($cfg);
$data = bk_mandate_data($TOUR);

/* ================================================================== */
/* Preview and PDF — the shared renderings do the work (lib)          */
/* ================================================================== */
// bytes: an ASCII server variable
$scheme = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
$abs    = ($_SERVER['HTTP_HOST'] ?? '') ? $scheme . '://' . $_SERVER['HTTP_HOST'] : '';
$pdfIcon = '<img src="' . bk_e($CFG->ROOT_DIR . 'Common/Images/pdf.gif') . '" alt=""> ';
if (!empty($_GET['pdf']) && $data) {
    require_once dirname(__DIR__) . '/lib/mandate-pdf.php';
    bk_mandate_pdf($TOUR, $data, $m, array(
        'regUrl'  => bk_share_url('competition.php?t=' . $TOUR),
        'shopUrl' => bk_mandate_shop_url($TOUR, $abs),
    ));
}
if (!empty($_GET['print']) && $data) {
    // The places of the events the preview could not show at once (gauges being recomputed).
    if (!empty($_GET['places'])) bk_mandate_places_json($TOUR, $data);
    bk_mandate_document($data, $m, array(
        // Organiser: ianseo session open → logos through TourLogo.php.
        'logo'    => function ($type, $w) use ($CFG) {
            return $CFG->ROOT_DIR . 'Common/TourLogo.php?Type=' . $type . '&W=' . intval($w);
        },
        'regUrl'  => bk_share_url('competition.php?t=' . $TOUR),
        'shopUrl' => bk_mandate_shop_url($TOUR, $abs),
        'placesUrl' => $self . '?print=1&places=1',
        'toolbar' => '<a class="mn-print" href="' . bk_e($self) . '?pdf=1" target="_blank" rel="noopener">' . $pdfIcon . bk_e(bk_t('PrintOrPdf')) . '</a>'
                   . '<a class="mn-close" href="' . bk_e($self) . '">' . bk_e(bk_t('AmBackSettings')) . '</a>',
    ));
    exit;
}

/* ================================================================== */
/* Settings page                                                      */
/* ================================================================== */
$PAGE_TITLE = bk_t('MnuMandate');
$JS_SCRIPT = aut_adm_assets();
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
?>
<style>
#bkadm .bk-sec { background:#fff; border:1px solid #d2d4d6; border-radius:8px;
    box-shadow:0 1px 3px rgba(0,0,0,.08); padding:10px 12px; margin:0 0 10px; }
#bkadm .bk-sec h2 { margin:0 0 6px; font-size:14px; color:#0254a8; }
#bkadm label { display:block; font-size:13px; font-weight:600; color:#01367c; margin:6px 0 2px; }
#bkadm select, #bkadm textarea, #bkadm input[type=text] { width:100%; max-width:520px; padding:4px 6px;
    border:1px solid #cfd3d6; border-radius:5px; font:inherit; font-size:13px; }
#bkadm textarea { min-height:60px; resize:vertical; }
#bkadm .bk-check { display:flex; align-items:center; gap:6px; font-weight:400; margin:3px 0; }
#bkadm .bk-check input { width:auto; }
#bkadm .bk-hint { font-size:12px; color:#7d8183; margin:4px 0 0; }
#bkadm .bk-btn { padding:4px 10px; border:1px solid #d2d4d6; border-radius:5px;
    background:#f7f7f7; color:#20263d; font-family:inherit; font-size:13px; cursor:pointer; text-decoration:none;
    display:inline-block; }
#bkadm .bk-btn-primary { background:#0254a8; border-color:#0254a8; color:#fff; font-weight:600; }
#bkadm .bk-item { padding:6px 0; }
#bkadm .bk-item + .bk-item { border-top:1px solid #eef1f7; }
#bkadm .bk-item-h { font-size:13px; font-weight:600; color:#01367c; margin:0 0 3px; }
#bkadm .bk-item-n { display:inline-block; min-width:18px; margin-right:6px; padding:0 4px; border-radius:9px;
    background:#eef1f7; color:#4c4e50; font-size:11px; text-align:center; }
#bkadm .bk-item textarea { margin-top:3px; }
#bkadm .bk-item.bk-flash, #bkadm .bk-fact.bk-flash { background:#fff8e1; }
#bkadm .bk-fact { display:flex; align-items:baseline; gap:6px; margin:3px 0; font-size:13px; }
#bkadm .bk-fact-s { flex:0 0 18px; text-align:center; }
#bkadm .bk-fact-t { flex:1; min-width:0; }
#bkadm .bk-fact-t a { color:#0254a8; font-weight:600; }
#bkadm .bk-fact-v { color:#4c4e50; }
#bkadm .bk-fact.no .bk-fact-v { color:#a80000; }
#bkadm .bk-req { font-size:11px; color:#7d8183; white-space:nowrap; }
#bkadm .bk-two { display:flex; flex-wrap:wrap; gap:2px 28px; }
#bkadm .bk-two > div { flex:1 1 240px; min-width:0; }
#bkadm .bk-color-row { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
#bkadm .bk-butts { display:grid; grid-template-columns:minmax(0, 1fr) 28px minmax(0, 1fr); gap:2px 8px; align-items:end; max-width:660px; }
#bkadm .bk-butts select:last-of-type { grid-column:3; }
#bkadm #bk-butt-pic { display:grid; width:28px; height:28px; line-height:0; }
#bkadm #bk-butt-pic > span { grid-area:1/1; }
#bkadm #bk-butt-pic > [hidden] { display:none; }
#bkadm input[type=color] { width:48px; height:34px; padding:0; border:1px solid #cfd3d6; border-radius:6px; cursor:pointer; }
#bkadm .bk-swatch { width:26px; height:26px; border-radius:6px; border:1px solid rgba(0,0,0,.15); cursor:pointer; }
/* The settings and, at the right, the summary: it stays in view down to the end of the page, hence
   its height, that of the scrolling area of ianseo (#Content) less the margins, and the bottom margin. */
#bkadm .bk-split { display:grid; grid-template-columns:minmax(0, 1fr) 330px; gap:12px; align-items:start; }
#bkadm .bk-sum { position:sticky; top:10px; max-height:calc(100vh - 170px); overflow-y:auto; margin:0; }
#bkadm .bk-sum-pub { font-size:12px; margin:0 0 8px; overflow-wrap:anywhere; }
#bkadm .bk-sum-pub p { margin:0; }
/* The sheet: the look of the invitation in small (bk_mandate_document), --k-* set by the script. */
#bkadm .ms { --k-pri:#0254a8; --k-ink:#0254a8; --k-dark:#013b76; --k-light:#e6eef6; --k-on:#fff;
    background:#fff; border:1px solid #d2d4d6; box-shadow:0 1px 6px rgba(0,0,0,.14); padding:10px 12px; font-size:12px; line-height:1.35; }
#bkadm .ms-head { display:flex; align-items:center; gap:8px; margin:0 0 6px; }
#bkadm .ms-head b { flex:1; text-align:center; font-size:17px; color:var(--k-dark); }
#bkadm .ms .ms-logo { display:inline-block; line-height:0; }
#bkadm .ms-head img { max-width:64px; max-height:34px; object-fit:contain; }
#bkadm .ms-foot { text-align:center; margin:8px 0 0; padding:6px 0 0; border-top:1px solid #e3e6ea; }
#bkadm .ms-foot img { max-width:100%; max-height:34px; object-fit:contain; }
#bkadm .ms a { display:block; text-decoration:none; color:var(--k-ink); }
#bkadm .ms a:hover, #bkadm .ms a:focus { text-decoration:underline; }
#bkadm .ms a.off { color:#a2a6a9; }
#bkadm .ms-h { font-weight:700; margin:5px 0 1px; padding:0 0 1px; border-bottom:2px solid var(--k-pri); }
#bkadm .ms-h.off { border-color:#d2d4d6; }
#bkadm .ms-i { padding:0 0 0 12px; }
#bkadm .ms.tpl-moderne { border-left:7px solid var(--k-pri); }
#bkadm .ms.tpl-moderne .ms-head b { text-align:left; font-size:19px; }
#bkadm .ms.tpl-bandeau .ms-head { background:var(--k-pri); margin:-10px -12px 8px; padding:8px 12px; }
#bkadm .ms.tpl-bandeau .ms-head b { color:var(--k-on); }
#bkadm .ms.tpl-bandeau .ms-head img { background:#fff; border-radius:4px; padding:2px; }
#bkadm .ms.tpl-bandeau .ms-h { border-bottom-width:3px; }
#bkadm .ms.tpl-encadre { border:3px solid var(--k-pri); }
#bkadm .ms.tpl-encadre .ms-h { border:0; border-left:4px solid var(--k-pri); background:var(--k-light); padding:1px 6px; border-radius:0 3px 3px 0; }
#bkadm .ms.tpl-encadre .ms-h.off { background:#f4f5f6; border-color:#d2d4d6; }
#bkadm .ms.tpl-ligne .ms-h { border-bottom-width:1px; text-transform:uppercase; letter-spacing:.08em; font-size:11px; }
#bkadm .ms.tpl-compact { font-size:11.5px; line-height:1.25; padding:7px 9px; }
#bkadm .ms.tpl-compact .ms-head b { font-size:14px; }
#bkadm .ms.tpl-compact .ms-h { margin-top:3px; }
/* Announcement for the social networks (lib/promo.php) */
#bkadm .bk-promo > summary { cursor:pointer; font-size:14px; font-weight:600; color:#0254a8; }
#bkadm .bk-promo[open] > summary { margin:0 0 6px; }
#bkadm .bk-promo-kinds { display:flex; flex-wrap:wrap; gap:0 20px; margin:6px 0; }
#bkadm .bk-promo-in { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:4px 16px; align-items:start; }
#bkadm .bk-promo textarea { max-width:none; }
#bkadm .bk-promo img { display:block; width:100%; height:auto; border:1px solid #d2d4d6; border-radius:5px; }
#bkadm .bk-promo-act { display:flex; flex-wrap:wrap; align-items:center; gap:8px; margin:10px 0 4px; }
#bkadm .bk-promo-say { margin:4px 0; min-height:18px; font-size:13px; font-weight:600; color:#1a5c1a; }
#bkadm .bk-promo [hidden] { display:none; }
@media (max-width:900px) { #bkadm .bk-promo-in { grid-template-columns:minmax(0, 1fr); } }
@media (min-width:901px) { #bkadm { margin-bottom:-60px; } }
@media (max-width:900px) {
  #bkadm .bk-split { grid-template-columns:minmax(0, 1fr); }
  #bkadm .bk-sum { position:static; max-height:none; }
}
</style>
<?php
$select = function ($name, $list, $current) {
    $o = '';
    foreach ($list as $k => $lab) $o .= '<option value="' . bk_e($k) . '"' . ($current === $k ? ' selected' : '') . '>' . bk_e($lab) . '</option>';
    return '<select id="' . $name . '" name="' . $name . '">' . $o . '</select>';
};

// Preview and PDF at the right of the title.
$acts = '<a class="sa-btn" href="' . bk_e($self) . '?print=1" target="_blank" rel="noopener">' . bk_e(bk_t('AmPreview')) . '</a>'
    . '<a class="sa-btn" href="' . bk_e($self) . '?pdf=1" target="_blank" rel="noopener"><img src="' . bk_e($CFG->ROOT_DIR . 'Common/Images/pdf_small.gif')
    . '" alt="" width="16" height="16"> ' . bk_e(bk_t('PrintOrPdf')) . '</a>';
$out = aut_adm_open('booking/admin/mandate.php', bk_t('MnuMandate'), $acts, '', bk_t('AmIntro')) . '<div id="bkadm">'
    . ($msg ? '<div class="sa-msg sa-ok" data-sa-toast>' . bk_e($msg) . '</div>' : '')
    . ($err ? '<div class="sa-msg sa-err">' . bk_e($err) . '</div>' : '')
    . bk_ffta_warning_html($TOUR);

// Style: templates and colour.
$swatches = '';
$auto = bk_ct_one($TOUR)['auto'];
$proposed = array('#0254a8', '#c0392b', '#1a8a3f', '#7d3c98', '#d35400', '#00838f', '#e67e22', '#f1c40f', '#20263d');
// With a logo colour, the first swatch is that colour ("automatic") and the blue stays offered,
// one unit off the value that means "not chosen".
if ($auto !== '') array_splice($proposed, 0, 1, array($auto, '#0254a9'));
foreach ($proposed as $sw) {
    $title = $sw === $auto ? bk_t('AmColourAuto') : $sw;
    $swatches .= '<span class="bk-swatch" data-thm="keep" style="background:' . bk_e($sw) . '" data-c="' . bk_e($sw) . '" title="' . bk_e($title) . '"></span>';
}
list($qTpl, $hTpl) = aut_adm_help(bk_e(bk_t('AmTplMandateHint')));
list($qShare, $hShare) = aut_adm_help(bk_e(bk_t('AmTplShareHint')));
list($qCol, $hCol) = aut_adm_help(bk_e(bk_t('AmColourHint') . ' ' . bk_t('AmColourAutoHint')));
$out .= bk_promo_html($TOUR, $data, $settingsUrl)
    . '<div class="bk-split"><form method="post" id="bk-mandate">' . bk_csrf_field()
    . '<div class="bk-sec"><h2>' . bk_e(bk_t('AmTplTitle')) . '</h2><div class="bk-two">'
    . '<div><label for="template">' . bk_e(bk_t('AmTplMandate')) . $qTpl . '</label>' . $select('template', bk_mandate_templates(), $m['template'])
    . $hTpl . '</div>'
    . '<div><label for="share_template">' . bk_e(bk_t('AmTplShare')) . $qShare . '</label>' . $select('share_template', bk_share_templates(), $m['share_template'])
    . $hShare . '</div></div>'
    . '<label for="color">' . bk_e(bk_t('AmColour')) . $qCol . '</label>' . $hCol . '<div class="bk-color-row">'
    . '<input type="color" id="color" name="color" value="' . bk_e($m['color']) . '">'
    . '<input type="text" id="colorhex" value="' . bk_e($m['color']) . '" maxlength="7" style="width:110px; font-family:monospace" aria-label="' . bk_e(bk_t('AmHex')) . '">'
    . '<span style="font-size:12px; color:#7d8183">' . bk_e(bk_t('AmFreeChoice')) . '</span>' . $swatches . '</div>';
echo $out;
?>
  <script>
  (function () {
    var col = document.getElementById('color'), hex = document.getElementById('colorhex');
    function norm(v){ v = (v || '').trim(); if (v && v[0] !== '#') v = '#' + v; return v; }
    col.addEventListener('input', function () { hex.value = col.value; });
    hex.addEventListener('input', function () { var v = norm(hex.value); if (/^#[0-9a-fA-F]{6}$/.test(v)) col.value = v; });
    hex.addEventListener('blur', function () { hex.value = col.value; });
    Array.prototype.forEach.call(document.querySelectorAll('.bk-swatch'), function (s) {
      s.addEventListener('click', function () { 
        col.value = s.getAttribute('data-c');
        col.dispatchEvent(new Event('input', { bubbles: true }));   // the code, the summary, the save button
      });
    });
  })();
  </script>
<?php
// The content, in the order of the invitation (bk_mandate_layout): what comes from the competition,
// with the page that sets it, and the texts of the organiser. The same walk fills the summary.
$root  = $CFG->ROOT_DIR;
$level = intval($cfg->BcPublishLevel ?? 1);
$public = bk_mandate_visible($cfg);
// Where the tariffs and the registration are set depends on the level: the tab of the page to open.
$feesUrl = $settingsUrl . ($level === 3 ? '#tab=tariffs' : ($level === 2 ? '#tab=fin' : '#bk-payments'));
$payUrl  = $settingsUrl . ($level === 3 ? '#tab=tariffs' : ($level === 1 ? '#bk-payments' : ''));

$value = function ($k) use ($data, $cfg, $level, $TOUR) {
    switch ($k) {
        case 'categories': return $data['format'];
        case 'sessions':
            $l = array();
            foreach ($data['sessions'] as $s) $l[] = bk_t('DepCap', intval($s->SesOrder));
            $miss = bk_mandate_sessions_missing($data);
            if ($miss) return bk_t('AmSesMissing', implode(', ', $miss));
            return implode(', ', $l);
        case 'staff':
            $l = array();
            foreach ($data['staff'] as $s) if ($s['judge']) $l = array_merge($l, $s['names']);
            return implode(', ', $l);
        case 'fees':
            if (!bk_mandate_has($data, 'fees')) return '';
            if ($data['feeAdvanced']) return bk_t('AmFeesDetailed');
            return $data['fee'] > 0 ? bk_eur($data['fee'], false, $TOUR) : rtrim(bk_t('MnFree'), '.');
        case 'payment':
            if ($data['pay']) return implode(', ', array_column($data['pay'], 'label'));
            return $level === 2 ? bk_t('AmPayLevel3') : '';
        case 'shop':     return implode(', ', array_column($data['shop'], 'label'));
        case 'register': return $level >= 2 ? '' : bk_t('AmRegLevel');
    }
    return '';
};
// The automatic informations: label, page that sets them. The team events are a second line.
$facts = array(
    'categories' => array(bk_t('AmType'), $root . 'Tournament/index.php'),
    'sessions'   => array(bk_t('AmSessions'), $root . 'Tournament/ManSessions_kiss.php'),
    'program'    => array(bk_t('MnProgram'), $root . 'Scheduler/index.php'),
    'staff'      => array(bk_t('AmJudges'), $root . 'Tournament/ManStaffField.php'),
    'shop'       => array(bk_t('AmShopItems'), $root . 'Modules/Custom/AUTH/shop/admin/index.php'),
    'fees'       => array(bk_t('MnFeesTitle'), $feesUrl),
    'payment'    => array(bk_t('PayMeansTitle'), $payUrl),
    'register'   => array(bk_t('Brand'), $settingsUrl . ($level === 3 ? '#tab=period' : '')),
    'events'     => array(bk_t('MnEventsInd'), $root . 'Final/Individual/ListEvents.php'),
    'events2'    => array(bk_t('MnEventsTeam'), $root . 'Final/Team/ListEvents.php'),
);
$optional = bk_mandate_optional();
$nEvents = array('events' => 0, 'events2' => 0);
foreach ($data ? $data['events'] : array() as $e) $nEvents[$e['team'] ? 'events2' : 'events']++;
$okMark = '<span title="' . bk_e(bk_t('AmOk')) . '">✅</span>';
$koMark = '<span title="' . bk_e(bk_t('AmMissing')) . '">❌</span>';

/** State of an information: complete, printed in the invitation, mandatory. */
$state = function ($k) use ($data, $optional, $nEvents) {
    if (!$data) return array('ok' => false, 'has' => false, 'req' => !in_array($k, $optional, true));
    if (isset($nEvents[$k])) {
        // Individual or team: a competition may have only one of the two.
        $any = (bool) bk_mandate_complete($data, 'events');
        return array('ok' => $nEvents[$k] > 0 || !$any && bk_mandate_complete($data, 'events'), 'has' => $nEvents[$k] > 0, 'req' => !$any);
    }
    $ok = (bool) bk_mandate_complete($data, $k);
    // Other officials may be printed without any judge: the line speaks of the judges.
    return array('ok' => $ok, 'has' => $k === 'staff' ? $ok : bk_mandate_has($data, $k), 'req' => !in_array($k, $optional, true));
};

$fact = function ($k) use ($facts, $state, $value, $nEvents, $optional, $okMark, $koMark, $m) {
    list($label, $url) = $facts[$k];
    $st = $state($k);
    $val = isset($nEvents[$k]) ? ($nEvents[$k] > 0 ? (string) $nEvents[$k] : '') : ($st['has'] || !$st['ok'] ? $value($k) : '');
    if (in_array($k, $optional, true)) {
        $mark = '<input type="checkbox" name="show_' . $k . '" value="1" title="' . bk_e(bk_t('AmShowAuto')) . '" aria-label="'
            . bk_e(bk_t('AmShowAuto')) . '"' . (!empty($m['show'][$k]) ? ' checked' : '') . '>';
    } else {
        $mark = $st['ok'] ? $okMark : ($st['req'] ? $koMark : '');
    }
    if (!$st['ok'] && $val === '') $val = bk_t($st['req'] ? 'AmMissing' : 'AmNothing');
    return '<div class="bk-fact' . (!$st['ok'] && $st['req'] ? ' no' : '') . '" id="fact_' . $k . '"><span class="bk-fact-s">' . $mark . '</span>'
        . '<span class="bk-fact-t"><a href="' . bk_e($url) . '">' . bk_e($label) . '</a>'
        . ($val !== '' ? ' <span class="bk-fact-v">— ' . bk_e($val) . '</span>' : '') . '</span>'
        . (in_array($k, $optional, true) || !$st['ok'] && !$st['req'] ? '' : '<span class="bk-req">' . bk_e(bk_t('AmRequired')) . '</span>') . '</div>';
};

/**
 * One line of the summary. $on: printed in the invitation, or the name of the field that decides
 * (the script reads it, $has being what the competition provides); $ko: mandatory and missing.
 */
$line = function ($cls, $label, $href, $on, $ko = false, $field = '', $has = true) use ($koMark) {
    return '<a class="' . $cls . ($on ? '' : ' off') . '" href="' . bk_e($href) . '"'
        . ($field !== '' ? ' data-field="' . $field . '"' . ($has ? '' : ' data-none="1"') : ' data-on="' . ($on ? 1 : 0) . '"') . '>'
        . ($ko ? $koMark . ' ' : '') . bk_e($label) . '</a>';
};
$autoLine = function ($cls, $k, $label = null) use ($facts, $state, $optional, $line, $m) {
    $st = $state($k);
    $opt = in_array($k, $optional, true);
    return $line($cls, $label ?? $facts[$k][0], $facts[$k][1], $st['has'] && (!$opt || !empty($m['show'][$k])), !$st['ok'] && $st['req'],
        $opt ? 'show_' . $k : '', $st['has']);
};

$out = '</div><div class="bk-sec">' . aut_adm_title('h2', bk_t('AmContentTitle'), bk_e(bk_t('AmContentHint')));
$sum = '';
$n = 0;
foreach (bk_mandate_layout() as $item => $it) {
    $title = bk_mandate_item_title($item);
    $out .= '<div class="bk-item" id="item_' . $item . '"><div class="bk-item-h"><span class="bk-item-n">' . (++$n) . '</span>' . bk_e($title) . '</div>';
    // Text first, as in the invitation (the food, then the products to order).
    if ($it['free'] !== '') {
        $k = $it['free'];
        $out .= '<textarea id="block_' . bk_e($k) . '" name="block_' . bk_e($k) . '" maxlength="4000" aria-label="'
            . bk_e($title) . '">' . bk_e($m['blocks'][$k] ?? '') . '</textarea>';
    }
    foreach ($it['auto'] as $k) $out .= $fact($k) . ($k === 'events' ? $fact('events2') : '');
    // Target butts (optional), with their picture next to the list.
    if ($item === 'format') {
        // One kind or two: the picture between the labels then takes half of each (bk_butt_icons).
        $select = function ($name) use ($m) {
            $opts = '<option value="">' . bk_e(bk_t('ButtsNone')) . '</option>';
            foreach (bk_butt_groups() as $gKey => $kinds) {
                $opts .= '<optgroup label="' . bk_e(bk_t($gKey)) . '">';
                foreach ($kinds as $bk) {
                    $opts .= '<option value="' . bk_e($bk) . '"' . ($m[$name] === $bk ? ' selected' : '') . '>' . bk_e(bk_t(bk_butt_kinds()[$bk])) . '</option>';
                }
                $opts .= '</optgroup>';
            }
            return '<select id="' . $name . '" name="' . $name . '">' . $opts . '</select>';
        };
        $pics = '';
        foreach (array_keys(bk_butt_kinds()) as $bk) $pics .= '<span data-butt="' . bk_e($bk) . '" hidden>' . bk_butt_icon($bk, 28) . '</span>';
        $out .= '<div class="bk-butts"><label for="butts">' . bk_e(bk_t('ButtsN', 1)) . '</label>'
            . '<span id="bk-butt-pic">' . $pics . '<span data-cut hidden>' . bk_butt_cut(28) . '</span></span>'
            . '<label for="butts2">' . bk_e(bk_t('ButtsN', 2)) . '</label>' . $select('butts') . $select('butts2') . '</div>'
            . '<script>(function () { var a = document.getElementById("butts"), b = document.getElementById("butts2"), p = document.getElementById("bk-butt-pic");'
            . ' function show() { var mix = a.value && b.value && a.value !== b.value, one = a.value || b.value;'
            . ' p.querySelector("[data-cut]").hidden = !mix;'
            . ' [].forEach.call(p.querySelectorAll("[data-butt]"), function (e) { var k = e.getAttribute("data-butt");'
            . ' e.hidden = k !== one && !(mix && k === b.value);'
            . ' e.style.cssText = !mix || e.hidden ? "" : k === a.value ? "' . BK_BUTT_CLIP_1 . '" : "' . BK_BUTT_CLIP_2 . '"; }); }'
            . ' a.addEventListener("change", show); b.addEventListener("change", show); show(); })();</script>';
    }
    $out .= '</div>';

    // Summary: a heading per item, its informations under it. The payment and the registration go
    // under the tariffs (user's layout). A heading with lines is lit by them (script).
    $subs = '';
    if ($it['free'] !== '') {
        $subs .= $line('ms-i', bk_t('AmWords'), '#block_' . $it['free'], ($m['blocks'][$it['free']] ?? '') !== '', false, 'block_' . $it['free']);
    }
    if ($item === 'format') {
        $subs .= $autoLine('ms-i', 'categories') . $autoLine('ms-i', 'sessions') . $line('ms-i', bk_t('ButtsTitle'), '#butts', $m['butts'] !== '', false, 'butts butts2');
    } elseif ($item === 'staff' || $item === 'catering') {
        foreach ($it['auto'] as $k) $subs .= $autoLine('ms-i', $k);
    } elseif ($item === 'events') {
        $subs .= $autoLine('ms-i', 'events') . $autoLine('ms-i', 'events2');
    }
    if ($item === 'payment' || $item === 'register') {
        $sum .= $autoLine('ms-i', $item);
    } elseif ($subs === '') {
        $sum .= $autoLine('ms-h', $item, $title);
    } else {
        $sum .= $line('ms-h', $title, '#item_' . $item, $item === 'staff' && $data && bk_mandate_has($data, 'staff')) . $subs;
    }
}

$img = function ($type, $w) use ($CFG) {
    $t = bk_e(bk_t('AmSumLogo'));
    return '<a class="ms-logo" href="' . bk_e($CFG->ROOT_DIR . 'Tournament/ManLogo.php') . '" title="' . $t . '"><img src="'
        . bk_e($CFG->ROOT_DIR . 'Common/TourLogo.php?Type=' . $type . '&W=' . $w) . '" alt="' . $t . '"></a>';
};
$has = function ($k) use ($data) { return $data && intval($data['tour']->{'Has' . $k}) > 0; };
$out .= '</div></form><aside class="bk-sec bk-sum" id="bk-sum">'
    . aut_adm_title('h2', bk_t('AmSumTitle'), bk_t('AmSumHint', bk_e($root . 'Tournament/ManLogo.php')))
    . '<div class="bk-sum-pub">' . ($public
        ? '<p>' . bk_e(bk_t('AcInvLink')) . '<br>' . bk_copy_link_html(bk_mandate_public_url($TOUR)) . '</p>'
        : '<p>' . bk_t('AmSumLevel1', bk_e($settingsUrl)) . '</p>') . '</div>'
    . '<div class="ms tpl-' . bk_e($m['template']) . '" id="bk-ms"><div class="ms-head">' . ($has('L') ? $img('L', 200) : '')
    . '<b>' . bk_e(bk_t('Mandate')) . '</b>' . ($has('R') ? $img('R', 200) : '') . '</div>'
    . $sum . ($has('B') ? '<div class="ms-foot">' . $img('B', 600) . '</div>' : '') . '</div></aside></div>';
echo $out;
?>
  <script>
  /* The summary follows the form: template, colour (same shades as bk_mandate_palette), and what is
     printed or not. A line that has a field here goes to it; the others open their page. */
  (function () {
    var form = document.getElementById('bk-mandate'), ms = document.getElementById('bk-ms');
    var lines = Array.prototype.slice.call(ms.querySelectorAll('a:not(.ms-logo)'));
    function rgb(h) { return [1, 3, 5].map(function (i) { return parseInt(h.substr(i, 2), 16); }); }
    function css(c) { return 'rgb(' + c.join(',') + ')'; }
    function mix(c, t, r) { return c.map(function (v) { return Math.round(v + (t - v) * r); }); }
    function lum(c) {
      var l = c.map(function (v) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); });
      return 0.2126 * l[0] + 0.7152 * l[1] + 0.0722 * l[2];
    }
    function contrast(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
    // The colour itself, darkened only as far as it takes to be read on that background.
    function readable(c, from, bg) {
      var r = from, out = mix(c, 0, r);
      while (contrast(out, bg) < 4.5 && r < 0.95) { r += 0.05; out = mix(c, 0, r); }
      return out;
    }
    function style() {
      var c = rgb(form.elements.color.value), light = mix(c, 255, 0.9);
      ms.style.setProperty('--k-pri', css(c));
      ms.style.setProperty('--k-light', css(light));
      ms.style.setProperty('--k-ink', css(readable(c, 0, light)));
      ms.style.setProperty('--k-dark', css(readable(c, 0.3, light)));
      ms.style.setProperty('--k-on', 0.299 * c[0] + 0.587 * c[1] + 0.114 * c[2] > 150 ? '#20263d' : '#fff');
      ms.className = 'ms tpl-' + form.elements.template.value;
    }
    function used(a) {
      var names = (a.getAttribute('data-field') || '').split(' '), f = form.elements[names[0]];
      if (names[1]) return names.some(function (n) { return form.elements[n].value !== ''; });
      if (!f) return a.getAttribute('data-on') === '1';
      if (a.hasAttribute('data-none')) return false;
      return f.type === 'checkbox' ? f.checked : f.value.trim() !== '';
    }
    function content() {
      var head = null, lit = false, own = true;
      function close() { if (head && !own) head.classList.toggle('off', !lit); }
      lines.forEach(function (a) {
        var on = used(a);
        if (a.classList.contains('ms-h')) { close(); head = a; lit = used(a); own = a.getAttribute('href').indexOf('#item_') !== 0; if (!own) return; }
        else lit = lit || on;
        a.classList.toggle('off', !on);
      });
      close();
    }
    function refresh() { style(); content(); }
    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    ms.addEventListener('click', function (e) {
      var a = e.target.closest('a'), h = a ? a.getAttribute('href') : '';
      if (h.charAt(0) !== '#') return;
      var f = document.getElementById(h.slice(1));
      if (!f) return;
      e.preventDefault();
      f.scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (f.focus) f.focus({ preventScroll: true });
      var box = f.closest('.bk-item');
      box.classList.add('bk-flash');
      setTimeout(function () { box.classList.remove('bk-flash'); }, 1500);
    });
    refresh();
  })();
  </script>
<?php
echo aut_adm_save('bk-mandate') . '</div>' . aut_adm_close();
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
