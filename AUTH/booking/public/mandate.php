<?php
/**
 * public/mandate.php — the competition's mandate, for the archers.
 *
 * On screen: standalone document (bk_mandate_document, shared with the organiser's preview).
 * On paper (?pdf=1): the same content through the core's PDF classes (lib/mandate-pdf.php).
 * Public but limited: served only for a published competition (levels 2 and 3,
 * bk_mandate_visible). Logos go through public/tourlogo.php (same guard), not
 * Common/TourLogo.php (which needs an organiser session).
 *
 * ?p= and ?l= come with the links prepared for the social networks (lib/promo.php): the announcement,
 * and the language of its preview. A person keeps their own language.
 */

require_once dirname(__DIR__) . '/lib/share-lang.php';   // before boot.php
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/mandate.php';
require_once dirname(__DIR__) . '/lib/promo.php';

$tourId = intval($_GET['t'] ?? 0);
$cfg    = $tourId ? bk_comp_config($tourId) : null;

if (!$cfg || !bk_mandate_visible($cfg) || !($data = bk_mandate_data($tourId))) {
    bk_head(bk_t('Mandate'), 'card');
    echo '<div class="bk-card"><h1>' . bk_e(bk_t('MandateUnavailable')) . '</h1>'
       . bk_msg('err', bk_t('MandateNone'))
       . '<p class="bk-alt"><a href="' . bk_e(bk_public_url('calendar.php')) . '">' . bk_e(bk_t('BackCalendarPlain')) . '</a></p></div>';
    bk_foot();
    exit;
}

$m = bk_mandate_get($cfg);

// The places of the events the page could not show at once (gauges being recomputed).
if (!empty($_GET['places'])) bk_mandate_places_json($tourId, $data);

// bytes: an ASCII server variable
$scheme = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
$abs    = ($_SERVER['HTTP_HOST'] ?? '') ? $scheme . '://' . $_SERVER['HTTP_HOST'] : '';
$regUrl  = bk_share_url('competition.php?t=' . $tourId);
$shopUrl = bk_mandate_shop_url($tourId, $abs);

if (!empty($_GET['pdf'])) {
    require_once dirname(__DIR__) . '/lib/mandate-pdf.php';
    bk_mandate_pdf($tourId, $data, $m, array('regUrl' => $regUrl, 'shopUrl' => $shopUrl));
}

bk_mandate_document($data, $m, array(
    // Public side: logos through the limited public endpoint (no organiser session).
    'logo'    => function ($type, $w) use ($tourId, $CFG) {
        return $CFG->ROOT_DIR . 'Modules/Custom/AUTH/booking/public/tourlogo.php?t=' . $tourId
             . '&type=' . $type . '&w=' . intval($w);
    },
    'meta'    => bk_promo_meta($tourId, $data['tour'], $data['discLabel'], bk_promo_state($tourId, $cfg, $data['sessions']),
        in_array($_GET['p'] ?? '', array('open', 'places'), true) ? $_GET['p'] : ''),
    'regUrl'  => $regUrl,
    'shopUrl' => $shopUrl,
    'theme'   => true,
    'placesUrl' => bk_public_url('mandate.php?t=' . $tourId . '&places=1'),
    'toolbar' => '<a class="mn-print" href="' . bk_e(bk_public_url('mandate.php?t=' . $tourId . '&pdf=1')) . '" target="_blank" rel="noopener">'
               . '<img src="' . bk_e($CFG->ROOT_DIR . 'Common/Images/pdf.gif') . '" alt=""> ' . bk_e(bk_t('PrintOrPdf')) . '</a>'
               . '<a class="mn-close" href="' . bk_e(bk_public_url('competition.php?t=' . $tourId)) . '">' . bk_e(bk_t('Close')) . '</a>',
));
exit;
