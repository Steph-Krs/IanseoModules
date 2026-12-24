<?php
/**
 * lib/promo.php — announcing a competition on the social networks (organiser, Invitation page).
 *
 * No network lets a site publish for somebody. Facebook and LinkedIn only take a link: the text is copied,
 * their share window opens on the link of the public invitation, the organiser pastes. Instagram takes
 * nothing: text copied, picture downloaded. WhatsApp, X and e-mail open with the text already written.
 * The picture shown under a link comes from the page's Open Graph tags (bk_promo_meta).
 *
 * Three announcements: 'open' (registration open, or opening on a date), 'places' (places left) and
 * 'results' (results online). What is written always follows the real state: a link published last week
 * does not go on saying that places are left once the competition is full.
 *
 * The picture is drawn by the server (GD, fonts of the core) in the colour, template and logos of the
 * invitation: the networks read it without running any script. Nothing is stored but a copy in the
 * system temporary folder, named after everything it shows.
 */

if (defined('BK_PROMO_LOADED')) return;
define('BK_PROMO_LOADED', true);

require_once __DIR__ . '/mandate.php';
require_once __DIR__ . '/sessionrules.php';

/**
 * State of the registration for an announcement to everyone: ['state' => 'open' | 'soon' | 'closed',
 * 'from' => first opening to come, 'to' => latest closing, 'places' => [departure => ['left', 'start']]].
 * A departure open to some clubs only is not open yet; one that waits for another to be full is left out.
 */
function bk_promo_state($tourId, $cfg, $sessions = null)
{
    if ($sessions === null) $sessions = bk_comp_sessions($tourId);
    $now = bk_comp_now($tourId);
    $states = bk_session_states($tourId, $cfg, $sessions);
    $out = array('state' => 'closed', 'from' => '', 'to' => '', 'places' => array());
    foreach ($sessions as $s) {
        $o = intval($s->SesOrder);
        $st = $states[$o] ?? null;
        if (!$st || !in_array($st['why'], array('', 'soon'), true)) continue;
        if ($st['to'] > $out['to']) $out['to'] = $st['to'];
        if ($st['why'] === 'soon' || $st['fromAll'] > $now) {
            if ($out['from'] === '' || $st['fromAll'] < $out['from']) $out['from'] = $st['fromAll'];
            continue;
        }
        $out['state'] = 'open';
        $left = intval($s->Places) - intval($s->Pris);
        if ($left > 0) $out['places'][$o] = array('left' => $left, 'start' => bk_session_start($s));
    }
    if ($out['state'] === 'closed' && $out['from'] !== '') $out['state'] = 'soon';
    return $out;
}

/**
 * Results to announce? From the last day on (server's date, like bk_is_finished), once something was shot.
 * Callers put the answer in $state['results']: the invitation, read far more often, never needs it.
 */
function bk_promo_results($tourId, $toWhenTo)
{
    $d = mb_substr((string) $toWhenTo, 0, 10);
    if ($d === '' || $d > bk_today()) return false;
    return bk_has_results($tourId) || bk_has_ind_finals($tourId) || bk_has_team_finals($tourId)
        || bk_has_ind_pools($tourId) || bk_has_team_pools($tourId);
}

/** The line everything starts with, for an announcement ('open', 'places', 'results', '' = none asked). */
function bk_promo_hook($kind, $state)
{
    if ($kind === 'results' && !empty($state['results'])) return bk_t('PrHookResults');
    if ($state['state'] === 'open') return bk_t($kind === 'places' && $state['places'] ? 'PrHookPlaces' : 'PrHookOpen');
    if ($state['state'] === 'soon') return bk_t('PrHookSoon', bk_date_fr($state['from']));
    return bk_t('Mandate');
}

/** Public address for an announcement (the invitation, or the results); it carries the language of the preview. */
function bk_promo_url($tourId, $kind)
{
    return bk_share_url(($kind === 'results' ? 'documents.php' : 'mandate.php') . '?t=' . intval($tourId)
        . ($kind !== '' ? '&p=' . $kind . '&l=' . mb_substr(aut_lang_code(), 0, 2) : ''));
}

/** Address of the picture. $fmt: 'wide' (preview of a link) or 'square' (picture to share). */
function bk_promo_image_url($tourId, $kind, $fmt, $absolute = true)
{
    $page = 'promo-image.php?t=' . intval($tourId) . '&p=' . $kind . '&f=' . $fmt . '&l=' . mb_substr(aut_lang_code(), 0, 2);
    return $absolute ? bk_share_url($page) : bk_public_url($page);
}

/** First letter in capitals ("le 15/08/2026" → "Le 15/08/2026"). */
function bk_promo_ucfirst($s)
{
    return mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1);
}

/** The text to publish. $data: bk_mandate_data(). */
function bk_promo_text($tourId, $data, $state, $kind)
{
    $t = $data['tour'];
    $out = array(bk_promo_hook($kind, $state));
    if ($kind === 'places') {
        $numbers = !empty($data['cfg']->BcShowGauges);   // the organiser may keep the numbers to themselves
        foreach ($state['places'] as $o => $p) {
            $when = bk_date_time($p['start']);
            $label = bk_t('DepCap', $o) . ($when !== '' ? ' (' . $when . ')' : '');
            $out[] = '• ' . ($numbers ? bk_t('LabelColon', $label) . ' ' . bk_t($p['left'] > 1 ? 'PlacesMany' : 'PlacesOne', $p['left']) : $label);
        }
    }
    $out[] = '';
    $out[] = '🏹 ' . trim((string) $t->ToName);
    if ((string) $data['discLabel'] !== '') $out[] = '🎯 ' . $data['discLabel'];
    $out[] = '📅 ' . bk_promo_ucfirst(bk_date_range($t->ToWhenFrom, $t->ToWhenTo));
    if (trim((string) $t->ToWhere) !== '') $out[] = '📍 ' . trim((string) $t->ToWhere);
    if (trim((string) $t->ToComDescr) !== '') $out[] = '👥 ' . bk_t('OrganisedBy', trim((string) $t->ToComDescr));

    if ($kind === 'results') {
        return implode("\n", array_merge($out, array('', '👉 ' . bk_t('LabelColon', bk_t('PrResLink')) . ' ' . bk_promo_url($tourId, $kind))));
    }

    // The fee: one amount, or the lowest of the table of the invitation. Nothing at 0: more often a
    // tariff not typed than a free competition, and this text is made to go round.
    if (bk_mandate_has($data, 'fees')) {
        $all = array();
        foreach ($data['feeTable']['rows'] as $row) foreach ($row['cells'] as $c) $all[] = (float) $c;
        if ($all && max($all) > 0) {
            $out[] = '💶 ' . bk_t(min($all) < max($all) ? 'PrFeeFrom' : 'PrFee', bk_eur(min($all), false, $tourId));
        }
    }
    if ($state['state'] !== 'closed' && $state['to'] !== '') $out[] = '⏳ ' . bk_t('MnDeadline') . ' ' . bk_date_time($state['to']);
    $out[] = '';
    $out[] = '👉 ' . bk_t('LabelColon', bk_t($state['state'] === 'closed' ? 'Mandate' : 'PrLink')) . ' ' . bk_promo_url($tourId, $kind);
    return implode("\n", $out);
}

/** The short text for X: 280 characters at most, an emoji counting for 2 and any link for 23. $town: ToVenue. */
function bk_promo_short($data, $state, $kind, $town = '')
{
    $t = $data['tour'];
    $trim = function ($s, $n) { $s = trim((string) $s); return mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n - 1)) . '…' : $s; };
    $place = $trim(trim((string) $town) !== '' ? $town : $t->ToWhere, 50);
    return bk_promo_hook($kind, $state) . "\n🏹 " . $trim($t->ToName, 90)
        . "\n📅 " . bk_promo_ucfirst(bk_date_range($t->ToWhenFrom, $t->ToWhenTo)) . ($place !== '' ? "\n📍 " . $place : '');
}

/**
 * Open Graph tags of a public page (invitation, results): what a social network or a messaging application shows
 * under a link. $kind: the announcement the link comes from ('' = the plain link). $state: bk_promo_state().
 */
function bk_promo_meta($tourId, $t, $discLabel, $state, $kind)
{
    $title = bk_promo_hook($kind, $state) . ' — ' . $t->ToName;
    $desc = implode(' • ', array_filter(array((string) $discLabel,
        bk_date_range($t->ToWhenFrom, $t->ToWhenTo), trim((string) $t->ToWhere)), 'strlen'));
    $tags = array('og:type' => 'website', 'og:site_name' => bk_t('Brand'), 'og:title' => $title, 'og:description' => $desc,
        'og:url' => bk_promo_url($tourId, $kind));
    if (bk_promo_fonts()) {
        $tags += array('og:image' => bk_promo_image_url($tourId, $kind, 'wide'), 'og:image:type' => 'image/png',
            'og:image:width' => '1200', 'og:image:height' => '630', 'og:image:alt' => $title);
    }
    $h = '<meta name="description" content="' . bk_e($desc) . '"><meta name="twitter:card" content="summary_large_image">';
    foreach ($tags as $k => $v) $h .= '<meta property="' . $k . '" content="' . bk_e($v) . '">';
    return $h;
}

/**
 * Public page behind the link "Results online", for somebody who is not signed in: ianseo.net when the
 * competition has its page there, and the sign-in for the documents. Returns when there is nothing to show.
 */
function bk_promo_results_page($tourId)
{
    $cfg = $tourId ? bk_comp_config($tourId) : null;
    $t = $cfg && bk_mandate_visible($cfg) ? safe_fetch(safe_r_sql("SELECT ToName, ToWhere, ToWhenFrom, ToWhenTo, ToType, ToTypeName, ToTypeSubRule
        FROM Tournament WHERE ToId = " . intval($tourId))) : null;
    if (!$t || !bk_promo_results($tourId, $t->ToWhenTo)) return;
    $disc = bk_comp_discipline($t->ToType, $t->ToTypeSubRule, $t->ToTypeName);
    $state = array('state' => 'closed', 'results' => true);
    bk_head(bk_t('PrKindResults'), 'card', bk_promo_meta($tourId, $t, bk_disc_labels()[$disc['key']] ?? '', $state, 'results') . "\n");
    $url = bk_ianseo_url($tourId);
    echo '<div class="bk-card"><h1>' . bk_e(bk_t('PrKindResults')) . '</h1><p><b>' . bk_e($t->ToName) . '</b><br>'
        . bk_e(bk_promo_ucfirst(bk_date_range($t->ToWhenFrom, $t->ToWhenTo)))
        . (trim((string) $t->ToWhere) !== '' ? '<br>' . bk_e($t->ToWhere) : '') . '</p>'
        . ($url !== '' ? '<p><a class="bk-btn bk-btn-primary" href="' . bk_e($url) . '">' . bk_e(bk_t('PrResSee')) . '</a></p>' : '')
        . '<p>' . bk_e(bk_t('PrResSignHint')) . '</p><p><a class="bk-btn' . ($url === '' ? ' bk-btn-primary' : '') . '" href="'
        . bk_e(bk_public_url('documents.php?t=' . intval($tourId))) . '">' . bk_e(bk_t('PrResSign')) . '</a></p></div>';
    bk_foot();
    exit;
}

/* ================================================================== */
/* The picture                                                        */
/* ================================================================== */

/** [regular, bold] font files shipped with the core, or null: no picture then. */
function bk_promo_fonts()
{
    global $CFG;
    static $f = false;
    if ($f !== false) return $f;
    $f = null;
    if (!function_exists('imagettftext')) return $f;
    $dir = $CFG->DOCUMENT_PATH . 'Common/tcpdf/fonts/';
    foreach (array(array('Roboto-Regular', 'Roboto-Bold'), array('FreeSans', 'FreeSansBold'), array('arial', 'arialbd')) as $p) {
        if (is_file($dir . $p[0] . '.ttf') && is_file($dir . $p[1] . '.ttf')) return $f = array($dir . $p[0] . '.ttf', $dir . $p[1] . '.ttf');
    }
    return $f;
}

/** The picture of an announcement as PNG bytes, '' when it cannot be drawn. */
function bk_promo_image($tourId, $cfg, $kind, $fmt)
{
    $tourId = intval($tourId);
    $fonts = bk_promo_fonts();
    $t = $fonts ? safe_fetch(safe_r_sql("SELECT ToName, ToWhere, ToComDescr, ToWhenFrom, ToWhenTo, ToType, ToTypeName, ToTypeSubRule,
            MD5(ToImgL) AS SumL, MD5(ToImgR) AS SumR, MD5(ToImgB) AS SumB
        FROM Tournament WHERE ToId = $tourId")) : null;
    if (!$t) return '';
    $disc = bk_comp_discipline($t->ToType, $t->ToTypeSubRule, $t->ToTypeName);
    $m = bk_mandate_get($cfg);
    $state = bk_promo_state($tourId, $cfg);
    if ($kind === 'results') $state['results'] = bk_promo_results($tourId, $t->ToWhenTo);
    $c = array(
        'fmt'   => $fmt,
        'hook'  => bk_promo_hook($kind, $state),
        'name'  => trim((string) $t->ToName),
        'disc'  => (string) (bk_disc_labels()[$disc['key']] ?? ''),
        'dates' => bk_promo_ucfirst(bk_date_range($t->ToWhenFrom, $t->ToWhenTo)),
        'place' => trim((string) $t->ToWhere),
        'org'   => trim((string) $t->ToComDescr),
        'tpl'   => $m['share_template'],
        'pal'   => bk_mandate_palette($m['color']),
    );
    // Changing the drawing: raise the number, or the copies already made would go on being served.
    $file = rtrim(sys_get_temp_dir(), '/\\') . '/bk-promo-' . $tourId . '-'
        . md5('1|' . $t->SumL . $t->SumR . $t->SumB . json_encode($c, JSON_INVALID_UTF8_SUBSTITUTE)) . '.png';
    $png = is_file($file) ? (string) @file_get_contents($file) : '';
    if ($png !== '') return $png;

    $r = safe_fetch(safe_r_sql("SELECT ToImgL, ToImgB, ToImgR FROM Tournament WHERE ToId = $tourId"));
    $logos = array();
    foreach (array('ToImgL', 'ToImgB', 'ToImgR') as $k) {
        $im = (string) $r->$k !== '' ? @imagecreatefromstring($r->$k) : false;
        if ($im !== false) $logos[] = $im;
    }
    $im = bk_promo_draw($c, $logos, $fonts);
    ob_start();
    imagepng($im, null, 7);
    $png = (string) ob_get_clean();
    // Written aside then renamed: a network may ask for the same picture twice at once.
    $tmp = $file . '.' . getmypid();
    if (@file_put_contents($tmp, $png) !== false && !@rename($tmp, $file)) @unlink($tmp);
    return $png;
}

/** Lines of a text no wider than $max pixels, at most $n of them (the last one then ends with "…"). */
function bk_promo_wrap($text, $font, $px, $max, $n)
{
    $width = function ($s) use ($font, $px) { $b = imagettfbbox($px * 0.75, 0, $font, $s); return $b[2] - $b[0]; };
    $lines = array();
    $cur = '';
    foreach (preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $w) {
        $try = $cur === '' ? $w : $cur . ' ' . $w;
        if ($cur !== '' && $width($try) > $max) { $lines[] = $cur; $cur = $w; } else $cur = $try;
    }
    if ($cur !== '') $lines[] = $cur;
    $cut = count($lines) > $n;
    $lines = array_slice($lines, 0, $n);
    foreach ($lines as $i => $l) {
        $dots = $cut && $i === $n - 1;
        while (mb_strlen($l) > 1 && $width($l . ($dots ? '…' : '')) > $max) { $l = mb_substr($l, 0, -1); $dots = true; }
        $lines[$i] = $dots ? rtrim($l, ' ,;-') . '…' : $l;
    }
    return array($lines, $cut);
}

/** Draws the picture: logos on a white strip, then the texts, sized down together until they fit. */
function bk_promo_draw($c, $logos, $fonts)
{
    list($W, $H) = $c['fmt'] === 'square' ? array(1080, 1080) : array(1200, 630);
    $im = imagecreatetruecolor($W, $H);
    $col = function ($hex) use ($im) {
        // bytes: a #rrggbb colour is ASCII
        return imagecolorallocate($im, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));
    };
    // Towards the shade the text stays readable on: a light colour carries dark letters.
    $end = $c['pal']['on'] === '#ffffff' ? $c['pal']['dark'] : bk_ct_mix($c['pal']['primary'], '#ffffff', 0.45);
    $gradient = function ($y0, $y1) use ($im, $W, $c, $col, $end) {
        for ($y = $y0; $y < $y1; $y++) {
            imageline($im, 0, $y, $W, $y, $col(bk_ct_mix($c['pal']['primary'], $end, ($y - $y0) / max(1, $y1 - $y0))));
        }
    };
    $tpl = $c['tpl'];
    $pal = $c['pal'];
    $pad = (int) round($W * 0.06);
    imagefilledrectangle($im, 0, 0, $W, $H, $col($tpl === 'epure' ? '#ffffff' : $pal['light']));

    $top = 0;
    if ($logos) $top = (int) round($H * ($c['fmt'] === 'square' ? 0.15 : 0.22));
    if ($tpl === 'degrade') $gradient($top, $H);

    // The texts: [text, bold, size, lines at most, colour, space before]. "In": on the coloured area.
    $on = $pal['on'];
    $in = array('bandeau' => 1, 'moitie' => 2, 'degrade' => 9)[$tpl] ?? 0;
    $base = $c['fmt'] === 'square' ? 1080 : 960;
    $texts = array(
        array($c['hook'], 1, 0.080, 2, $pal['dark'], 0),
        array($c['name'], 1, 0.056, 3, $pal['dark'], 0.030),
        array($c['dates'], 1, 0.042, 2, $pal['dark'], 0.036),
        array($c['place'], 0, 0.036, 2, '#3a4256', 0.012),
        array($c['disc'], 0, 0.036, 1, '#3a4256', 0.012),
        array($c['org'], 0, 0.030, 1, '#3a4256', 0.022),
    );
    $edge = 0.034 * $base;   // room above and below the coloured area's texts
    for ($s = $c['fmt'] === 'square' ? 1.2 : 1.0; ; $s -= 0.05) {
        $rows = array();
        $h = 2 * $edge;
        $cut = false;
        foreach ($texts as $i => $x) {
            if ($x[0] === '') continue;
            $px = $x[2] * $base * $s;
            list($lines, $over) = bk_promo_wrap($x[0], $fonts[$x[1]], $px, $W - 2 * $pad, $x[3]);
            $cut = $cut || $over;
            $gap = $x[5] * $base * $s + ($i === $in && $in > 0 ? $edge : 0);
            $h += $gap + count($lines) * $px * 1.2;
            $rows[$i] = array('lines' => $lines, 'px' => $px, 'gap' => $gap, 'font' => $fonts[$x[1]], 'col' => $i < $in ? $on : $x[4]);
        }
        if (($h <= $H - $top && !$cut) || $s <= 0.6) break;
    }

    // What is left over goes between the texts, within reason, the whole being centred.
    $free = max(0, $H - $top - $h);
    $extra = min($free / (count($rows) + 1), 0.03 * $base);
    $inner = $free - $extra * (count($rows) - 1);
    $y = $top + $edge + $inner / 2;
    $area = $top;
    foreach ($rows as $i => &$r) {
        $y += $r['gap'] + ($i > 0 ? $extra : 0);
        $r['y'] = $y;
        $y += count($r['lines']) * $r['px'] * 1.2;
        if ($i < $in) $area = (int) round($y + $edge * 0.8);
    }
    unset($r);
    if ($tpl === 'bandeau') imagefilledrectangle($im, 0, $top, $W, $area, $col($pal['primary']));
    if ($tpl === 'moitie') $gradient($top, $area);
    foreach ($rows as $r) {
        foreach ($r['lines'] as $n => $l) {
            $b = imagettfbbox($r['px'] * 0.75, 0, $r['font'], $l);
            imagettftext($im, $r['px'] * 0.75, 0, (int) round(($W - $b[2] - $b[0]) / 2), (int) round($r['y'] + $r['px'] * (1.2 * $n + 0.955)),
                $col($r['col']), $r['font'], $l);
        }
    }

    if ($logos) {
        imagefilledrectangle($im, 0, 0, $W, $top - 1, $col('#ffffff'));
        // Same height for all; the widest (a row of sponsors) takes the width the others leave.
        $hh = $top * 0.74;
        $gap = $W * 0.04;
        $widths = array();
        foreach ($logos as $l) $widths[] = imagesx($l) * $hh / imagesy($l);
        $big = array_search(max($widths), $widths, true);
        $room = $W - 2 * $pad - $gap * (count($logos) - 1);
        $widths[$big] = min($widths[$big], max($room / count($logos), $room - array_sum($widths) + $widths[$big]));
        $k = min(1, $room / array_sum($widths));
        $space = count($logos) > 1 ? min($W * 0.12, ($room + $gap * (count($logos) - 1) - array_sum($widths) * $k) / (count($logos) - 1)) : 0;
        $x = ($W - array_sum($widths) * $k - $space * (count($logos) - 1)) / 2;
        foreach ($logos as $i => $l) {
            $w = $widths[$i] * $k;
            $lh = $w * imagesy($l) / imagesx($l);
            imagecopyresampled($im, $l, (int) round($x), (int) round(($top - $lh) / 2), 0, 0,
                max(1, (int) round($w)), max(1, (int) round($lh)), imagesx($l), imagesy($l));
            $x += $w + $space;
        }
        if ($tpl === 'epure') imagefilledrectangle($im, $pad, $top, $W - $pad, $top + 3, $col($pal['primary']));
    }
    if ($tpl === 'encadre') {
        $bw = (int) round($base * 0.014);
        foreach (array(array(0, 0, $W, $bw), array(0, $H - $bw, $W, $H), array(0, 0, $bw, $H), array($W - $bw, 0, $W, $H)) as $x) {
            imagefilledrectangle($im, $x[0], $x[1], $x[2], $x[3], $col($pal['primary']));
        }
    }
    return $im;
}

/* ================================================================== */
/* The block of the organiser's Invitation page                       */
/* ================================================================== */

/** Can the networks reach this server at the address the organiser is using? */
function bk_promo_host_public()
{
    $h = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (filter_var(trim($h, '[]'), FILTER_VALIDATE_IP)) {
        return (bool) filter_var(trim($h, '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
    return strpos($h, '.') !== false && !preg_match('/\.(local|lan|home)$/i', $h);
}

/** The folded block "Make the competition known". $settingsUrl: where the publication level is set. */
function bk_promo_html($tourId, $data, $settingsUrl)
{
    $head = '<details class="bk-sec bk-promo" id="bk-promo"><summary>📣 ' . bk_e(bk_t('PrTitle')) . '</summary>';
    if (!$data || !bk_mandate_visible($data['cfg'])) {
        return $head . '<p>' . bk_t('PrLevel1', bk_e($settingsUrl)) . '</p></details>';
    }
    $state = bk_promo_state($tourId, $data['cfg'], $data['sessions']);
    $state['results'] = bk_promo_results($tourId, $data['tour']->ToWhenTo);
    $first = $state['results'] && $state['state'] === 'closed' ? 'results' : 'open';
    $public = bk_promo_host_public();
    $img = (bool) bk_promo_fonts();
    // key => [name, what to do once it is open]
    $nets = array('fb' => array('Facebook', 'PrSayFb'), 'wa' => array('WhatsApp', 'PrSayWa'), 'ig' => array('Instagram', 'PrSayIg'),
        'x' => array('X (Twitter)', 'PrSayX'), 'li' => array('LinkedIn', 'PrSayLi'), 'mail' => array(bk_t('PrMail'), 'PrSayMail'));
    if (!$img) unset($nets['ig']);
    $conf = array('kinds' => array(), 'first' => $first, 'copied' => bk_t('PrCopied'), 'failed' => bk_t('PrCopyFailed'),
        'file' => bk_t('PrFileName') . '.png', 'say' => array());
    foreach ($nets as $k => $n) $conf['say'][$k] = bk_t($n[1]);
    $town = safe_fetch(safe_r_sql("SELECT ToVenue FROM Tournament WHERE ToId = " . intval($tourId)))->ToVenue ?? '';
    $pick = '';
    // key => [label, why it cannot be chosen]
    $kinds = array('open' => array(bk_t($state['state'] === 'soon' ? 'PrKindSoon' : 'PrKindOpen'), ''),
        'places' => array(bk_t('PrKindPlaces'), $state['places'] ? '' : bk_t('PrNoPlaces')),
        'results' => array(bk_t('PrKindResults'), $state['results'] ? '' : bk_t('PrNoResults')));
    foreach ($kinds as $k => list($label, $off)) {
        $pick .= '<label class="bk-check"><input type="radio" name="promo_kind" value="' . $k . '"' . ($k === $first ? ' checked' : '')
            . ($off !== '' ? ' disabled' : '') . '> ' . bk_e($label) . ($off !== '' ? ' <span class="bk-hint">(' . bk_e($off) . ')</span>' : '') . '</label>';
        if ($off === '') {
            $conf['kinds'][$k] = array('text' => bk_promo_text($tourId, $data, $state, $k),
                'wide' => bk_promo_image_url($tourId, $k, 'wide', false), 'square' => bk_promo_image_url($tourId, $k, 'square', false),
                'subject' => bk_promo_hook($k, $state) . ' — ' . trim((string) $data['tour']->ToName),
                // Facebook's share window answers with an error for a link it cannot open.
                'fb' => $public ? 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode(bk_promo_url($tourId, $k)) : 'https://www.facebook.com/',
                'li' => $public ? 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode(bk_promo_url($tourId, $k)) : 'https://www.linkedin.com/',
                'x' => 'https://x.com/intent/tweet?text=' . rawurlencode(bk_promo_short($data, $state, $k, $town)) . '&url=' . rawurlencode(bk_promo_url($tourId, $k)));
        }
    }
    $open = $conf['kinds'][$first];
    // Shown with the announcement it is about only.
    $for = function ($k) use ($first) { return ' data-for="' . $k . '"' . ($k === $first ? '' : ' hidden'); };
    $h = $head . '<p class="bk-hint">' . bk_e(bk_t('PrIntro')) . '</p>';
    if ($state['state'] === 'closed') $h .= '<div class="sa-msg sa-err"' . $for('open') . '>' . bk_e(bk_t('PrClosed')) . '</div>';
    if (!$public) $h .= '<div class="sa-msg sa-err">' . bk_e(bk_t('PrLocalHost')) . '</div>';
    $h .= '<div class="bk-promo-kinds">' . $pick . '</div>';
    if ($state['results']) $h .= '<p class="bk-hint"' . $for('results') . '>' . bk_e(bk_t(bk_ianseo_url($tourId) !== '' ? 'PrResIanseo' : 'PrResLicence')) . '</p>';
    $h .= '<div class="bk-promo-in"><div>'
        . '<label for="promo_text">' . bk_e(bk_t('PrText')) . '</label>'
        . '<textarea id="promo_text" rows="17">' . bk_e($open['text']) . '</textarea></div>';
    // Lazy: a folded block asks for no picture.
    if ($img) {
        $h .= '<div><label>' . bk_e(bk_t('PrPicture')) . '</label><img id="promo_img" loading="lazy" width="1200" height="630" src="'
            . bk_e($open['wide']) . '" alt="' . bk_e(bk_t('PrPicture')) . '"><p class="bk-hint">' . bk_e(bk_t('PrPictureHint')) . '</p></div>';
    }
    $h .= '</div><div class="bk-promo-act"><b>' . bk_e(bk_t('PrPublishOn')) . '</b>';
    foreach ($nets as $k => $n) {
        // The addresses are written by the script, from the text as it stands at the click.
        $h .= '<a class="bk-btn bk-btn-primary" data-net="' . $k . '" href="' . bk_e($open[$k] ?? ($k === 'ig' ? 'https://www.instagram.com/' : '#')) . '"'
            . ($k === 'mail' ? '' : ' target="_blank" rel="noopener noreferrer"') . '>' . bk_e($n[0]) . '</a>';
    }
    $h .= '</div><div class="bk-promo-act">'
        . '<button type="button" class="bk-btn" id="promo_share" hidden>' . bk_e(bk_t('PrShare')) . '</button> '
        . '<button type="button" class="bk-btn" id="promo_copy">' . bk_e(bk_t('PrCopy')) . '</button> '
        . ($img ? '<a class="bk-btn" id="promo_dl" href="' . bk_e($open['square']) . '" download="' . bk_e($conf['file']) . '">' . bk_e(bk_t('ShDownload')) . '</a>' : '')
        . '</div><p class="bk-promo-say" id="promo_say" role="status"></p>'
        . '<p class="bk-hint">' . bk_e(bk_t('PrSteps')) . '</p></details>';
    return $h . '<script>var BK_PROMO = ' . json_encode($conf, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) . ';</script>'
        . bk_promo_script();
}

/** Script of the block. */
function bk_promo_script()
{
    return <<<'JS'
<script>
(function () {
    var box = document.getElementById('bk-promo'), $ = function (id) { return document.getElementById(id); };
    var text = $('promo_text'), img = $('promo_img'), dl = $('promo_dl'), say = $('promo_say');
    var file = null, own = {}, kind = BK_PROMO.first;

    // Copied at once, within the click: the network opens in the same gesture, and a page that has
    // just lost the focus may not write to the clipboard any more. Works in http too.
    function copy(done, open) {
        var ok = false, tell = function (r) { say.textContent = r || open === true ? (typeof done === 'string' ? done : BK_PROMO.copied) : BK_PROMO.failed; };
        text.focus();
        text.setSelectionRange(0, text.value.length);
        try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
        if (!ok && navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text.value).then(function () { tell(true); }, function () { tell(false); });
            return;
        }
        tell(ok);
    }

    // Not wa.me, the short address: its redirection breaks the emoji.
    function address(net) {
        var k = BK_PROMO.kinds[kind], t = text.value;
        if (net === 'wa') return 'https://api.whatsapp.com/send?text=' + encodeURIComponent(t);
        if (net === 'mail') return 'mailto:?subject=' + encodeURIComponent(k.subject) + '&body=' + encodeURIComponent(t.replace(/\r?\n/g, '\r\n'));
        return k[net];
    }

    // The picture to share is fetched beforehand: a phone only opens its share menu within the click.
    function load() {
        file = null;
        if (!dl || !navigator.canShare || !navigator.share || !window.fetch || !box.open) return;
        var want = kind;
        fetch(BK_PROMO.kinds[kind].square, { credentials: 'same-origin' }).then(function (r) {
            if (!r.ok) throw new Error();
            return r.blob();
        }).then(function (b) {
            if (want !== kind) return;
            var f = new File([b], BK_PROMO.file, { type: 'image/png' });
            if (navigator.canShare({ files: [f] })) { file = f; $('promo_share').hidden = false; }
        }).catch(function () { /* the other buttons remain */ });
    }

    box.addEventListener('toggle', function () { if (box.open && !file) load(); });
    [].forEach.call(box.querySelectorAll('[name=promo_kind]'), function (r) {
        r.addEventListener('change', function () {
            own[kind] = text.value;   // what the organiser wrote is found again
            kind = r.value;
            text.value = own[kind] || BK_PROMO.kinds[kind].text;
            if (img) img.src = BK_PROMO.kinds[kind].wide;
            if (dl) dl.href = BK_PROMO.kinds[kind].square;
            say.textContent = '';
            [].forEach.call(box.querySelectorAll('[data-for]'), function (e) { e.hidden = e.getAttribute('data-for') !== kind; });
            load();
        });
    });
    $('promo_copy').addEventListener('click', copy);
    [].forEach.call(box.querySelectorAll('[data-net]'), function (a) {
        a.addEventListener('click', function () {
            var net = a.getAttribute('data-net');
            if (address(net)) a.href = address(net);
            if (net === 'wa' || net === 'x') say.textContent = BK_PROMO.say[net];   // text already there
            else copy(BK_PROMO.say[net], net === 'mail');   // copied too, for a computer without a mail program
            if (net === 'ig') dl.click();
        });
    });
    $('promo_share').addEventListener('click', function () {
        copy();   // some applications keep the picture only
        if (file) navigator.share({ files: [file], text: text.value }).catch(function () { /* closed */ });
    });
})();
</script>
JS;
}
