<?php
// =============================================================================
// index.php — Vue commentateur des poules Round Robin (enjeux & classement live)
// Lecture seule. Auto-refresh AJAX sur action.php. Projections calculées en JS :
// rangs atteignables (au mieux / au pire), statuts qualif / relégation,
// détection des matchs décisifs du round en cours.
// =============================================================================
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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Poules — Vue commentateur</title>
<link rel="stylesheet" href="<?= $base ?>assets/poules.css?v=<?= $ver ?>">
</head>
<body>

<header class="pl-hdr">
    <div class="pl-hdr-name"><?= htmlspecialchars($compName) ?></div>
    <nav class="pl-tabs" id="pl-tabs"></nav>
    <div class="pl-hdr-right">
        <span id="pl-clock"></span>
        <button class="pl-gear" id="pl-gear" title="Réglages">⚙</button>
        <a class="pl-home" href="<?= $CFG->ROOT_DIR ?>Main.php" title="Menu ianseo">🏠</a>
    </div>
</header>

<div id="pl-prefs">
    <label>Places qualificatives <input type="number" id="pf-q" min="0" max="16"></label>
    <label>Nom de la phase suivante <input type="text" id="pf-qlabel"></label>
    <label>Places de relégation <input type="number" id="pf-r" min="0" max="16"></label>
    <label>Rafraîchir toutes les <input type="number" id="pf-refresh" min="3" max="120"> s</label>
    <label><input type="checkbox" id="pf-alt"> Alterner les épreuves (20 s)</label>
    <button type="button" class="pt-btn" id="pf-refs"><?= pl_t('ChooseRefs') ?></button>
</div>

<div class="pl-round" id="pl-round"></div>
<div class="pl-body">
    <div class="pl-card">
        <h2>Classement</h2>
        <div id="pl-standings"></div>
    </div>
    <div>
        <div class="pl-card" style="margin-bottom:14px">
            <h2><span id="pl-next-title">Prochain round</span>
                <button class="pl-sort" id="pl-sort" title="Changer l'ordre d'affichage des matchs"></button></h2>
            <div id="pl-next"></div>
        </div>
        <div class="pl-card">
            <h2>Derniers résultats</h2>
            <div id="pl-last"></div>
        </div>
    </div>
</div>
<div class="pl-foot" id="pl-foot"></div>

<script>window.PL = { cfg: <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?> };</script>
<script src="<?= $base ?>assets/poules.js?v=<?= $ver ?>"></script>
<script src="<?= $base ?>assets/team.js?v=<?= $ver ?>"></script>
</body>
</html>
