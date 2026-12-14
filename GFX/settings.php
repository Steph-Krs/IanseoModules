<?php
/**
 * Settings page: connecting the outputs, the look of the pictures, files, wind and timing.
 *
 * Links of the three outputs, colours and fonts with a live sample, files, the connectors (timing,
 * wind sensor, partner logos): no configuration file to edit. How to prepare the video computer itself (CasparCG, OBS…) is on
 * setup.php. Settings belong to the
 * open competition, except what the server administrator chose to share between competitions
 * (options.php), with an "own to this competition" box where a competition may keep its own.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/jack.php';
require_once __DIR__ . '/lib/ui.php';
gfx_require_operator();

$t = (int)($_SESSION['TourId'] ?? 0);
$setup = $t > 0 ? gfx_shared_apply(gfx_setup($t)) : null;
$fixed = $setup ? gfx_fixed_info($t) : null;
$share = $setup ? $setup['shareConf']['share'] : [];

$JS_SCRIPT = [
    '<link rel="stylesheet" href="' . gfx_esc(gfx_asset('assets/regie.css')) . '">',
    gfx_js_strings(),
    '<script>window.GFX_SET = ' . json_encode([
        'api'    => gfx_url() . 'api/settings.php',
        'out'    => gfx_url() . 'out.php',
        'path'   => gfx_url(),
        'token'  => gfx_token(),
        // Links: the fixed ones when they are on; the sample always shows this competition.
        'key'    => $setup ? ($fixed ? $fixed['key'] : $setup['key']) : '',
        'demoKey' => $setup ? $setup['key'] : '',
        'fixed'  => $fixed ? 1 : 0,
        'theme'  => $setup ? $setup['theme'] : [],
        'media'  => $setup ? gfx_media_all($t, $setup) : [],
        'host'   => (string)($_SERVER['HTTP_HOST'] ?? ''),
        'https'  => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'code'   => (string)($_SESSION['TourCode'] ?? ''),
        'root'   => $CFG->ROOT_DIR,
    ], JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>',
    '<script src="' . gfx_esc(gfx_asset('assets/settings.js')) . '" defer></script>',
];
$PAGE_TITLE = gfx_text('SettingsTitle');

include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';

$html = '<div id="gfx-app" class="gfx-settings">';
if (!$setup) {
    $html .= '<div class="gfx-empty">' . gfx_t('ErrNoCompetition') . '</div>';
} else {
    $th = $setup['theme'];
    $html .= '<div class="gfx-top"><h1>' . gfx_t('SettingsTitle') . '</h1>'
        . '<a class="gfx-link" href="' . gfx_esc(gfx_url() . 'setup.php') . '">' . gfx_t('MenuSetup') . '</a> '
        . '<a class="gfx-link" href="' . gfx_esc(gfx_url() . 'index.php') . '">' . gfx_t('BackToControl') . '</a></div>';

    // 1. Links of the outputs.
    $links = '<div class="gfx-lbl">' . gfx_t('ServerAddress') . ' <input type="text" id="gfx-host" size="28"> '
        . '<label class="gfx-tog"><input type="checkbox" id="gfx-https"> https</label></div>'
        . '<div class="gfx-note">' . gfx_t('NoteServerAddress') . '</div>'
        . '<table class="gfx-links" id="gfx-links"></table>';
    if ($fixed) {
        $links = '<div class="gfx-note gfx-fixed-note">' . gfx_t('NoteFixedLinks') . ' <b>'
            . gfx_esc($fixed['label'] !== '' ? $fixed['label'] : gfx_text('FixedNone')) . '</b></div>' . $links;
    }
    $html .= gfx_block('GrpOutputs', $links, 'NoteOutputs');

    // "Own to this competition" box of a shared part, and the note that says it is shared.
    $own = function ($what, $flag) use ($share, $setup) {
        if (empty($share[$what])) return '';
        return '<div class="gfx-shared"><span class="gfx-note">' . gfx_t('SharedPart') . '</span> '
            . '<label class="gfx-tog"><input type="checkbox" name="' . $flag . '" value="1"' . (!empty($setup['ownTexts'][$flag]) ? ' checked' : '')
            . ' data-own="1"> ' . gfx_t('OwnHere') . '</label></div>';
    };

    // 2. Look.
    $langs = [];
    foreach (gfx_languages() as $l) $langs[$l] = gfx_text('Lang_' . $l);
    $fonts = [];
    foreach (array_keys(gfx_fonts()) as $f) $fonts[$f] = gfx_text('Font_' . $f);
    $num = function ($name, $label, $min, $max, $step = 1) use ($th) {
        return '<label class="gfx-lbl">' . gfx_t($label) . ' <input type="number" name="' . $name . '" value="' . (int)$th[$name] . '" min="' . $min . '" max="' . $max . '" step="' . $step . '" style="width:5em"></label>';
    };
    $color = function ($name) use ($th) {
        return '<label class="gfx-lbl gfx-color">' . gfx_t('Color_' . $name) . ' <input type="color" name="' . $name . '" value="' . gfx_esc($th[$name]) . '"></label>';
    };
    $look = '<form id="gfx-theme" class="gfx-form gfx-look"><div class="gfx-look-fields">' . $own('look', 'ownLook')
        . '<div><label class="gfx-lbl">' . gfx_t('AirLanguage') . ' ' . gfx_select('lang', $langs, $th['lang']) . '</label>'
        . '<label class="gfx-lbl">' . gfx_t('Font') . ' ' . gfx_select('font', $fonts, $th['font']) . '</label>'
        . '<label class="gfx-lbl">' . gfx_t('FontFile') . ' <select name="fontUrl" data-media="font"></select></label></div>'
        . '<div>' . $color('c1') . $color('c2') . $color('c3') . $color('c4') . $color('c5') . $color('c6') . $color('bg') . '</div>'
        . '<div>' . $num('scale', 'Scale', 50, 200, 5) . $num('radius', 'Radius', 0, 40) . $num('mx', 'MarginX', 0, 20) . $num('my', 'MarginY', 0, 20) . '</div>'
        . '<div><label class="gfx-lbl">' . gfx_t('ScorePos') . ' ' . gfx_select('scorePos', ['bottom' => gfx_text('PosBottom'), 'top' => gfx_text('PosTop')], $th['scorePos']) . '</label>'
        . '<label class="gfx-lbl">' . gfx_t('NameFmt') . ' ' . gfx_select('nameFmt', ['FG' => 'DUPONT Marie', 'GF' => 'Marie DUPONT', 'IF' => 'M. DUPONT'], $th['nameFmt']) . '</label>'
        . '<label class="gfx-tog"><input type="checkbox" name="flags" value="1"' . ($th['flags'] ? ' checked' : '') . '> ' . gfx_t('ShowFlags') . '</label>'
        . '<label class="gfx-tog"><input type="checkbox" name="photos" value="1"' . ($th['photos'] ? ' checked' : '') . '> ' . gfx_t('ShowPhotos') . '</label></div>'
        . '<div><label class="gfx-lbl">' . gfx_t('Animation') . ' ' . gfx_select('anim', ['slide' => gfx_text('AnimSlide'), 'fade' => gfx_text('AnimFade'), 'none' => gfx_text('AnimNone')], $th['anim']) . '</label>'
        . $num('speed', 'Speed', 25, 300, 5) . $num('flagRise', 'FlagRise', 3, 90) . '</div>'
        . '<div>' . $num('rows', 'Rows', 3, 16)
        . '<label class="gfx-tog"><input type="checkbox" name="balance" value="1"' . ($th['balance'] ? ' checked' : '') . '> ' . gfx_t('Balance') . '</label>'
        . $num('pageTime', 'PageTime', 3, 60) . $num('poll', 'Poll', 500, 5000, 100) . '</div>'
        . '<div><label class="gfx-lbl">' . gfx_t('LogoComp') . ' <select name="logo" data-media="image"></select></label></div>'
        . '<div><label class="gfx-lbl">' . gfx_t('ScreenBg') . ' <select name="screenBg" data-media="image,clip"></select></label>'
        . $num('screenDim', 'ScreenDim', 0, 80, 5) . '</div>'
        . '<div><button type="submit" class="gfx-btn">' . gfx_t('SaveLook') . '</button></div>'
        . '</div><div class="gfx-look-preview">'
        . '<label class="gfx-lbl">' . gfx_t('Sample') . ' <select id="gfx-demo">'
        . '<option value="score:full,name:club,wind:wind">' . gfx_t('SampleMatch') . '</option>'
        . '<option value="present:both">' . gfx_t('G_present_both') . '</option>'
        . '<option value="score:mini,officials:match">' . gfx_t('G_officials_match') . '</option>'
        . '<option value="text:lower">' . gfx_t('G_text_lower') . '</option>'
        . '<option value="bracket:4">' . gfx_t('G_bracket_4') . '</option>'
        . '<option value="ranking:final">' . gfx_t('G_ranking_final') . '</option>'
        . '<option value="schedule:day">' . gfx_t('G_schedule_day') . '</option>'
        . '<option value="ceremony:title,podium:p1,presenters:list">' . gfx_t('SampleCeremony') . '</option>'
        . '<option value="ceremony:title,medals:list">' . gfx_t('G_medals_list') . '</option>'
        . '<option value="flags:podium">' . gfx_t('GrpFlags') . '</option>'
        . '<option value="weather:weather,score:minitop">' . gfx_t('G_weather_weather') . '</option>'
        . '<option value="officialsfull:judges">' . gfx_t('G_officialsfull_judges') . '</option>'
        . '<option value="comp:title">' . gfx_t('G_comp_title') . '</option>'
        . '</select></label>'
        . '<label class="gfx-lbl">' . gfx_t('SampleOutput') . ' ' . gfx_select('', ['tv' => gfx_text('OutputTv'), 'venue' => gfx_text('OutputVenue'), 'screen' => gfx_text('OutputScreen')], 'tv', ' id="gfx-demo-o"') . '</label>'
        . '<label class="gfx-lbl">' . gfx_t('MonitorFormat') . ' ' . gfx_select('', ['16x9' => gfx_text('Format16x9'), '9x16' => gfx_text('Format9x16'), '4x5' => gfx_text('Format4x5'), '1x1' => gfx_text('Format1x1')], '16x9', ' id="gfx-demo-f"') . '</label>'
        . '<div class="gfx-monitors" id="gfx-demo-mon"><div class="gfx-screen"><iframe id="gfx-demo-frame" title="' . gfx_t('Sample') . '"></iframe></div></div>'
        . '</div></form>';
    $html .= gfx_block('GrpLook', $look, 'NoteLook');

    // 3. Files.
    $files = '<form id="gfx-upload" class="gfx-form"><input type="file" name="file" accept=".png,.jpg,.jpeg,.webp,.gif,.mp4,.webm,.woff2,.woff,.ttf,.otf"> '
        . '<button type="submit" class="gfx-btn">' . gfx_t('Upload') . '</button></form>'
        . '<table class="gfx-media" id="gfx-media"></table>';
    if (!empty($share['files'])) $files = '<div class="gfx-shared"><span class="gfx-note">' . gfx_t('SharedFiles') . '</span></div>' . $files;
    $html .= gfx_block('GrpFiles', $files, 'NoteFiles');

    // 4. Connectors: what comes from a device or a file. The control page offers what depends
    // on them only when they are set here.
    $box = function ($name, $label) use ($th) {
        return '<label class="gfx-tog"><input type="checkbox" name="' . $name . '" value="1"' . ($th[$name] ? ' checked' : '') . '> ' . gfx_t($label) . '</label>';
    };
    // Devices refused by the administrator (module options): their boxes give way to a note.
    $devices = !empty($setup['shareConf']['devices']);
    $conn = '<form id="gfx-conn" class="gfx-form">' . $own('conn', 'ownConn')
        . ($devices ? '<div>' . $box('conTiming', 'ConTiming') . '<label class="gfx-lbl">' . gfx_t('LogoTiming') . ' <select name="timing" data-media="image"></select></label></div>'
            . '<div>' . $box('conWind', 'ConWind') . '</div>'
            : '<div class="gfx-note">' . gfx_t('DevicesOff') . '</div>')
        . '<div><span class="gfx-lbl">' . gfx_t('LogoSponsors') . '</span><div class="gfx-checks" id="gfx-sponsors"></div></div>'
        . '<div>' . $num('logoTime', 'LogoTime', 2, 120) . $num('sponsorTime', 'SponsorTime', 2, 120) . '</div>'
        . ($devices ? '<div class="gfx-note">' . gfx_t('JackUrls') . '</div><pre class="gfx-pre" id="gfx-jack-urls"></pre>' : '')
        . '<div><button type="submit" class="gfx-btn">' . gfx_t('SaveConn') . '</button></div></form>';
    $html .= gfx_block('GrpConn', $conn, 'NoteConn');

    // 5. Key.
    $html .= gfx_block('GrpKey', '<button type="button" class="gfx-btn gfx-danger" id="gfx-newkey">' . gfx_t('NewKey') . '</button>', 'NoteKey');
}
$html .= '</div>';
echo $html;

include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
