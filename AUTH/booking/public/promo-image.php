<?php
/**
 * public/promo-image.php — picture announcing a competition on the social networks (lib/promo.php).
 *
 * Read by the networks themselves (og:image of the invitation) and by the organiser's Invitation page.
 * Same guard as the invitation: only a competition whose invitation is public (bk_mandate_visible).
 * ?t= competition, p= announcement ('open', 'places', 'results', ''), f= 'wide' or 'square', l= language.
 */

// The texts are in the language of the address, whoever asks: a network sends none.
if (preg_match('/^[a-z]{2}$/', (string) ($_GET['l'] ?? ''))) $_COOKIE['UseLanguage'] = $_GET['l'];

require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/promo.php';

if (session_status() === PHP_SESSION_ACTIVE) session_write_close();

$tourId = intval($_GET['t'] ?? 0);
$cfg = $tourId ? bk_comp_config($tourId) : null;
$kind = in_array($_GET['p'] ?? '', array('open', 'places', 'results'), true) ? $_GET['p'] : '';
$png = $cfg && bk_mandate_visible($cfg)
    ? bk_promo_image($tourId, $cfg, $kind, ($_GET['f'] ?? '') === 'square' ? 'square' : 'wide') : '';
if ($png === '') { http_response_code(404); exit; }

header('Content-Type: image/png');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . strlen($png));   // bytes: the size of the file
header('Cache-Control: public, max-age=600');
echo $png;
