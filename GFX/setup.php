<?php
/**
 * Video computer setup: how to make the computer that shows the graphics work, system by system.
 *
 * Written for any organiser, from a national final with a TV truck to a club event with a big
 * screen: which system for which need, then a tab per system (CasparCG, OBS, a browser, vMix,
 * button boxes) with, for each operating system, the official downloads and the steps, and the
 * competition's own links ready to paste. The systems come from lib/systems.php: adding one is
 * a table entry and its texts, nothing to change here.
 */

require_once __DIR__ . '/lib/boot.php';
require_once __DIR__ . '/lib/caspar.php';
require_once __DIR__ . '/lib/ui.php';
require_once __DIR__ . '/lib/systems.php';
gfx_require_operator();

$t = (int)($_SESSION['TourId'] ?? 0);
$setup = $t > 0 ? gfx_setup($t) : null;
$systems = gfx_systems();

$JS_SCRIPT = [
    '<link rel="stylesheet" href="' . gfx_esc(gfx_asset('assets/regie.css')) . '">',
    gfx_js_strings(),
    '<script>window.GFX_SETUP = ' . json_encode([
        'api'   => gfx_url() . 'api/settings.php',
        'out'   => gfx_url() . 'out.php',
        // With the fixed outputs on, the links follow the competition put on them.
        'key'   => $setup ? (gfx_fixed_info($t)['key'] ?? $setup['key']) : '',
        'host'  => (string)($_SERVER['HTTP_HOST'] ?? ''),
        'https' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'code'  => (string)($_SESSION['TourCode'] ?? ''),
        'systems' => array_keys($systems),
    ], JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>',
    '<script src="' . gfx_esc(gfx_asset('assets/setup.js')) . '" defer></script>',
];
$PAGE_TITLE = gfx_text('SetupTitle');

include $CFG->DOCUMENT_PATH . 'Common/Templates/head.php';

/**
 * The competition's own links or tools shown in a system's tab.
 *
 * @param string[] $links
 * @param bool $hasSetup A competition is open.
 * @return string
 */
function gfx_setup_links(array $links, $hasSetup) {
    if (!$hasSetup) return '<div class="gfx-note">' . gfx_t('SetupNoCompetition') . '</div>';
    $html = '';
    $rows = array_values(array_diff($links, ['caspar', 'control']));
    if ($rows) $html .= '<table class="gfx-links" data-links="' . gfx_esc(implode(',', $rows)) . '"></table>';
    if (in_array('caspar', $links, true)) {
        $modes = array_combine(gfx_caspar_modes(), gfx_caspar_modes());
        $html .= '<form class="gfx-form gfx-caspar">'
            . '<label class="gfx-lbl">' . gfx_t('CasparUse') . ' ' . gfx_select('test', ['0' => gfx_text('CasparCard'), '1' => gfx_text('CasparTest')], '0') . '</label>'
            . '<label class="gfx-lbl">' . gfx_t('VideoMode') . ' ' . gfx_select('mode', $modes, '1080i5000') . '</label>'
            . '<label class="gfx-lbl">' . gfx_t('Keyer') . ' ' . gfx_select('keyer', [
                'default' => gfx_text('KeyerDefault'), 'external' => gfx_text('KeyerExternal'),
                'external_separate_device' => gfx_text('KeyerSeparate'), 'internal' => gfx_text('KeyerInternal')], 'default') . '</label>'
            . '<br><input type="hidden" name="tv" value="0"><label class="gfx-tog"><input type="checkbox" name="tv" value="1" checked> ' . gfx_t('OutputTv') . '</label> '
            . '<label class="gfx-lbl">' . gfx_t('CardOutput') . ' <input type="number" name="device" value="1" min="1" max="8" style="width:4em"></label>'
            . '<label class="gfx-lbl">' . gfx_t('KeyOutput') . ' <input type="number" name="keyDevice" value="2" min="1" max="8" style="width:4em"></label><br>'
            . '<label class="gfx-tog"><input type="checkbox" name="venue" value="1"> ' . gfx_t('OutputVenue') . '</label> '
            . '<label class="gfx-lbl">' . gfx_t('CardOutput') . ' <input type="number" name="venueDevice" value="3" min="1" max="8" style="width:4em"></label>'
            . '<label class="gfx-lbl">' . gfx_t('KeyOutput') . ' <input type="number" name="venueKey" value="4" min="1" max="8" style="width:4em"></label><br>'
            . '<label class="gfx-tog"><input type="checkbox" name="full" value="1"> ' . gfx_t('OutputScreen') . '</label> '
            . '<label class="gfx-lbl">' . gfx_t('ScreenNumber') . ' <input type="number" name="monitor" value="2" min="1" max="4" style="width:4em"></label>'
            . '<div class="gfx-note">' . gfx_t('NoteCasparOutputs') . '</div>'
            . '<button type="submit" class="gfx-btn">' . gfx_t('DownloadCaspar') . '</button>'
            . '</form>';
    }
    if (in_array('control', $links, true)) {
        $html .= '<a class="gfx-btn" href="' . gfx_esc(gfx_url() . 'index.php') . '">' . gfx_t('OpenControl') . '</a>';
    }
    return $html;
}

/**
 * One system: what for, what it needs, then one part per operating system.
 *
 * @param string $key
 * @param array $sys
 * @param bool $hasSetup
 * @return string
 */
function gfx_setup_system($key, array $sys, $hasSetup) {
    $dl = gfx_downloads();
    $html = '<section class="gfx-sys" data-sys="' . gfx_esc($key) . '" hidden>'
        . '<p class="gfx-sys-use">' . gfx_t('SysUse_' . $key) . '</p>'
        . '<p><b>' . gfx_t('SetupNeed') . '</b> ' . gfx_t('SysNeed_' . $key) . '</p>'
        . '<div class="gfx-ostabs">';
    foreach (gfx_os_list() as $os) {
        $html .= '<button type="button" data-os="' . $os . '">' . gfx_t('Os_' . $os) . '</button>';
    }
    $html .= '</div>';
    foreach (gfx_os_list() as $os) {
        $part = $sys['os'][$os] ?? ['none' => 'SetupNotAvailable'];
        $html .= '<div class="gfx-os" data-os="' . $os . '" hidden>';
        if (isset($part['none'])) {
            $html .= '<div class="gfx-none">' . gfx_t($part['none']);
            if (!empty($part['goto'])) {
                $html .= ' <button type="button" class="gfx-btn gfx-small" data-goto="' . gfx_esc($part['goto']) . '">' . gfx_t('Sys_' . $part['goto']) . '</button>';
            }
            $html .= '</div></div>';
            continue;
        }
        $html .= '<div class="gfx-dl"><b>' . gfx_t('SetupDownloads') . '</b> ';
        foreach ($part['dl'] as $d) {
            $html .= '<a class="gfx-btn gfx-small" target="_blank" rel="noopener" href="' . gfx_esc($dl[$d]) . '">' . gfx_t('Dl_' . $d) . '</a> ';
        }
        $html .= '</div>' . gfx_steps([$part['install'], $sys['steps']]) . '</div>';
    }
    return $html . gfx_block('SetupMyLinks', gfx_setup_links($sys['links'], $hasSetup)) . '</section>';
}

$html = '<div id="gfx-app" class="gfx-setup">'
    . '<div class="gfx-top"><h1>' . gfx_t('SetupTitle') . '</h1>'
    . '<a class="gfx-link" href="' . gfx_esc(gfx_url() . 'settings.php') . '">' . gfx_t('MenuSettings') . '</a> '
    . '<a class="gfx-link" href="' . gfx_esc(gfx_url() . 'index.php') . '">' . gfx_t('BackToControl') . '</a></div>'
    . '<div class="gfx-help">' . gfx_t('SetupIntro') . '</div>';

// Which system for which need.
$choose = '<table class="gfx-choose">';
foreach (array_keys($systems) as $key) {
    $choose .= '<tr data-goto="' . gfx_esc($key) . '"><th>' . gfx_t('Sys_' . $key) . '</th><td>' . gfx_t('SysUse_' . $key) . '</td></tr>';
}
$html .= gfx_block('GrpChoose', $choose . '</table>', 'NoteChoose');

// The address the video computer reaches ianseo at, and a link to check it.
$server = '<div class="gfx-lbl">' . gfx_t('ServerAddress') . ' <input type="text" id="gfx-host" size="28"> '
    . '<label class="gfx-tog"><input type="checkbox" id="gfx-https"> https</label></div>'
    . '<div class="gfx-note">' . gfx_t('NoteServerAddress') . '</div>'
    . ($setup ? '<table class="gfx-links" data-links="test"></table>' : '<div class="gfx-note">' . gfx_t('SetupNoCompetition') . '</div>');
$html .= gfx_block('GrpServer', $server, 'NoteServer');

// Rights each computer needs. The core's own words name the right and the menu, so that they
// match the access page in the installed language. Output pages and button links check no
// right at all (their key is the access), hence "none" for the video computer.
$core = [
    'feature' => get_text('AclOutput', 'Tournament'),
    'level'   => get_text('ACLReadWrite', 'Tournament'),
    'menu'    => get_text('MenuLM_Competition') . ' > ' . get_text('MenuLM_Security') . ' > ' . get_text('MenuLM_Lock manage'),
];
$rights = '<table class="gfx-choose gfx-rights"><tr><th>' . gfx_t('RightsWho') . '</th><th>' . gfx_t('RightsWhat') . '</th></tr>'
    . '<tr><th>' . gfx_t('RightsVideo') . '</th><td>' . gfx_t('RightsVideoNone') . '</td></tr>'
    . '<tr><th>' . gfx_t('RightsControl') . '</th><td><b>' . gfx_t('RightsControlNeed', $core) . '</b></td></tr>'
    . '<tr><th>' . gfx_t('RightsDeck') . '</th><td>' . gfx_t('RightsDeckNone') . '</td></tr></table>'
    . '<ul class="gfx-rights-how"><li>' . gfx_t('RightsHowIp', $core) . '</li><li>' . gfx_t('RightsHowAccount')
    . '</li><li>' . gfx_t('RightsLocal') . '</li></ul>';
$html .= gfx_block('GrpRights', $rights);

// One tab per system.
$html .= '<div class="gfx-tabs gfx-systabs">';
foreach (array_keys($systems) as $key) {
    $html .= '<button type="button" data-sys="' . gfx_esc($key) . '">' . gfx_t('Sys_' . $key) . '</button>';
}
$html .= '</div>';
foreach ($systems as $key => $sys) $html .= gfx_setup_system($key, $sys, (bool)$setup);

$html .= '</div>';
echo $html;

include $CFG->DOCUMENT_PATH . 'Common/Templates/tail.php';
