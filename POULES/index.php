<?php
/**
 * Commentator view of the team round-robin pools: live standings, reachable
 * final ranks, statuses, stakes of the current round, team sheets and match
 * scorecards.
 *
 * This page only lays out the frame: the content is built by assets/poules.js
 * (pools) and assets/team.js (team sheet, scorecard, reference competitions)
 * from the JSON of action.php, potential.php and refs.php. It hands them the
 * endpoints, the language and every translated text.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once(HTDOCS . '/config.php');
CheckTourSession(true);
checkFullACL(AclRobin, '', AclReadOnly);
require_once __DIR__ . '/lib/lang.php';

$tourId   = intval($_SESSION['TourId']);
$compName = $_SESSION['TourNameSafe'] ?? '';
if (!$compName) {
    $rs = safe_r_sql("SELECT ToName FROM Tournament WHERE ToId=$tourId LIMIT 1");
    if ($r = safe_fetch($rs)) $compName = $r->ToName;
}
$base = $CFG->ROOT_DIR . 'Modules/Custom/POULES/';
$manifest = json_decode((string)@file_get_contents(__DIR__ . '/version.json'), true);
$ver = rawurlencode((string)($manifest['version'] ?? '0'));
$cfg = [
    'action'    => $base . 'action.php',
    'potential' => $base . 'potential.php',
    'refs'      => $base . 'refs.php',
    'locale'    => pl_lang_code(),
    'L'         => pl_lang_all(),
];

$html = '<!DOCTYPE html>' . "\n"
    . '<html lang="' . pl_esc(pl_lang_code()) . '">' . "\n"
    . '<head>' . "\n"
    . '<meta charset="utf-8">' . "\n"
    . '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
    . '<title>' . pl_t('PageTitle') . '</title>' . "\n"
    . '<link rel="stylesheet" href="' . $base . 'assets/poules.css?v=' . $ver . '">' . "\n"
    . '</head>' . "\n"
    . '<body>' . "\n";

$html .= '<header class="pl-hdr">'
    . '<div class="pl-hdr-name">' . pl_esc($compName) . '</div>'
    . '<nav class="pl-tabs" id="pl-tabs"></nav>'
    . '<div class="pl-hdr-right">'
    . '<span id="pl-clock"></span>'
    . '<button class="pl-gear" id="pl-gear" title="' . pl_t('Settings') . '">⚙</button>'
    . '<a class="pl-home" href="' . $CFG->ROOT_DIR . 'Main.php" title="' . pl_t('HomeTitle') . '">🏠</a>'
    . '</div></header>' . "\n";

$html .= '<div id="pl-prefs">'
    . '<label>' . pl_t('PrefQ') . ' <input type="number" id="pf-q" min="0" max="16"></label>'
    . '<label>' . pl_t('PrefQLabel') . ' <input type="text" id="pf-qlabel"></label>'
    . '<label>' . pl_t('PrefR') . ' <input type="number" id="pf-r" min="0" max="16"></label>'
    . '<label>' . pl_t('PrefRefresh') . ' <input type="number" id="pf-refresh" min="3" max="120"> ' . pl_t('SecondsUnit') . '</label>'
    . '<label><input type="checkbox" id="pf-alt"> ' . pl_t('PrefAlt') . '</label>'
    . '<button type="button" class="pt-btn" id="pf-refs">' . pl_t('ChooseRefs') . '</button>'
    . '</div>' . "\n";

$html .= '<div class="pl-round" id="pl-round"></div>'
    . '<div class="pl-body">'
    . '<div class="pl-card"><h2>' . pl_t('Standings') . '</h2><div id="pl-standings"></div></div>'
    . '<div>'
    . '<div class="pl-card" style="margin-bottom:14px"><h2><span id="pl-next-title">' . pl_t('RoundNext') . '</span>'
    . '<button class="pl-sort" id="pl-sort" title="' . pl_t('SortTitle') . '"></button></h2><div id="pl-next"></div></div>'
    . '<div class="pl-card"><h2>' . pl_t('LastResults') . '</h2><div id="pl-last"></div></div>'
    . '</div></div>'
    . '<div class="pl-foot" id="pl-foot"></div>' . "\n";

$html .= '<script>window.PL = { cfg: ' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ' };</script>' . "\n"
    . '<script src="' . $base . 'assets/poules.js?v=' . $ver . '"></script>' . "\n"
    . '<script src="' . $base . 'assets/team.js?v=' . $ver . '"></script>' . "\n"
    . '</body>' . "\n" . '</html>' . "\n";

echo $html;
