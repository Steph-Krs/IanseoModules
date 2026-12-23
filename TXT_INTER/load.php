<?php
/**
 * Between steps 1 and 2: download the competition, with its progress. What was
 * downloaded less than twelve hours ago is not asked for again, unless the user
 * wants it (fresh=1).
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

$id = intval($_GET['comp'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}
$d = empty($_GET['fresh']) ? txi_store_get('comp' . $id) : null;
if ($d && time() - $d['t'] < 43200 && !txi_wa_missing($d)) {
    header('Location: check.php?comp=' . $id);
    exit;
}

$PAGE_TITLE = txi_text('PageTitle');
$JS_SCRIPT = txi_head(['LoadError', 'LoadArchers']);
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');
echo '<div id="txi">' . txi_steps(1) . '<table class="Tabella"><tr><th class="Title">' . txi_t('LoadTitle') . '</th></tr>'
    . '<tr><td><div id="txi-load" data-comp="' . $id . '"' . (empty($_GET['fresh']) ? '' : ' data-fresh="1"') . '><b id="txi-load-name"></b><p id="txi-load-text">' . txi_t('LoadStart') . '</p>'
    . '<progress id="txi-load-bar" max="100"></progress></div>'
    . '<p id="txi-load-back" hidden><a class="txi-btn" href="index.php">' . txi_t('BackHome') . '</a></p></td></tr></table></div>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
