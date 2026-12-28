<?php
/**
 * lib/comptheme.php — the look of ONE competition on the archer's pages (its page, the calendar
 * preview, the map bubble, registration, my registrations, documents, account, statistics).
 *
 * Two things only, kept discreet on purpose (institutional rendering, nothing that changes the
 * meaning of a control from one competition to another):
 *  - the colour of the INVITATION: accent stripe, title and a light tint behind the head.
 *    Buttons, tags and links keep the colours of the site. It is the one the organiser chose
 *    (BcMandate → color); while the default is kept, the dominant colour of the organising
 *    club's logo (bk_ct_logo_color()); with no logo or no usable colour, no inline colour at all.
 *  - the ORGANISING CLUB's logo as a faint watermark on the right of the head: the club logo of
 *    the federal cache (AuthClubLogos, approval number = ToCommitee), otherwise the right-hand
 *    logo uploaded in ianseo (ToImgR, the left one is almost always the federation's) unless the
 *    organiser unticked it in the invitation. Served by public/complogo.php, white turned into
 *    transparency.
 *
 * Contrast: the title shade is darkened until it reads at 4.5:1 on the tint (WCAG AA), and the
 * stripe until it shows on white — a pale invitation colour (yellow) stays legible.
 */

define('BK_CT_DEFAULT', '#0254a8');

/** Cards of the dark look: --bk-card in assets/dark.css. */
define('BK_CT_DARK_CARD', '#1a2029');

/** Relative luminance of a #rrggbb colour (WCAG 2). */
function bk_ct_lum($hex)
{
    $l = 0;
    foreach (array(1 => 0.2126, 3 => 0.7152, 5 => 0.0722) as $pos => $w) {
        // bytes: a #rrggbb colour is ASCII
        $c = hexdec(substr($hex, $pos, 2)) / 255;
        $c = $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
        $l += $w * $c;
    }
    return $l;
}

function bk_ct_contrast($a, $b)
{
    $x = bk_ct_lum($a); $y = bk_ct_lum($b);
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
}

/** $hex mixed towards $target (#000000 / #ffffff) by $ratio (0..1). */
function bk_ct_mix($hex, $target, $ratio)
{
    $out = '#';
    foreach (array(1, 3, 5) as $pos) {
        // bytes: a #rrggbb colour is ASCII
        $c = hexdec(substr($hex, $pos, 2));
        $t = hexdec(substr($target, $pos, 2));
        $out .= sprintf('%02x', (int) round($c + ($t - $c) * $ratio));
    }
    return $out;
}

/** Palette of a competition: accent (stripe), dark (titles), light (tint). */
function bk_ct_palette($hex)
{
    $hex = strtolower((string) $hex);   // bytes: a colour code, checked as ASCII just below
    if (!preg_match('/^#[0-9a-f]{6}$/', $hex)) $hex = BK_CT_DEFAULT;
    $light = bk_ct_mix($hex, '#ffffff', 0.90);
    $pri = $hex;
    for ($r = 0.1; bk_ct_contrast($pri, '#ffffff') < 2.2 && $r <= 0.9; $r += 0.1) $pri = bk_ct_mix($hex, '#000000', $r);
    $dark = bk_ct_mix($hex, '#000000', 0.30);
    for ($r = 0.35; bk_ct_contrast($dark, $light) < 4.5 && $r <= 0.95; $r += 0.05) $dark = bk_ct_mix($hex, '#000000', $r);
    return array('pri' => $pri, 'dark' => $dark, 'light' => $light);
}

/**
 * The same palette for the dark look (theme-lib.php): the tint sinks into the dark card, the
 * stripe is lightened until it shows (3:1), the title until it reads (6:1) on the tint and on the
 * bare card alike (a very dark colour gives a tint darker than the card).
 */
function bk_ct_palette_dark($hex)
{
    $hex = strtolower((string) $hex);   // bytes: a colour code, checked as ASCII just below
    if (!preg_match('/^#[0-9a-f]{6}$/', $hex)) $hex = BK_CT_DEFAULT;
    $light = bk_ct_mix(BK_CT_DARK_CARD, $hex, 0.16);
    $pri = $hex;
    for ($r = 0.1; bk_ct_contrast($pri, $light) < 3 && $r <= 0.9; $r += 0.1) $pri = bk_ct_mix($hex, '#ffffff', $r);
    $dark = bk_ct_mix($hex, '#ffffff', 0.45);
    for ($r = 0.5; min(bk_ct_contrast($dark, $light), bk_ct_contrast($dark, BK_CT_DARK_CARD)) < 6 && $r <= 0.95; $r += 0.05) $dark = bk_ct_mix($hex, '#ffffff', $r);
    return array('pri' => $pri, 'dark' => $dark, 'light' => $light);
}

/**
 * Background of the title rows of the official printouts, under their BLACK text: the invitation
 * colour, lightened until black reads on it at 12:1 (the grey of ianseo gives 16:1), whatever the
 * organiser chose. A colour already almost white is deepened instead, or the band would vanish.
 */
function bk_ct_band($hex)
{
    $hex = strtolower((string) $hex);   // bytes: a colour code, checked as ASCII just below
    if (!preg_match('/^#[0-9a-f]{6}$/', $hex)) $hex = BK_CT_DEFAULT;
    $band = bk_ct_mix($hex, '#ffffff', 0.30);
    for ($r = 0.35; bk_ct_contrast($band, '#000000') < 12 && $r <= 0.95; $r += 0.05) $band = bk_ct_mix($hex, '#ffffff', $r);
    for ($r = 0.05; bk_ct_contrast($band, '#ffffff') < 1.25 && $r <= 0.5; $r += 0.05) $band = bk_ct_mix($hex, '#000000', $r);
    return $band;
}

/**
 * A picture opened with GD, false when it cannot be. ianseo keeps a logo of 256 KB at most, but of
 * any dimensions: a plain one of 4000 × 4000 passes, and opening it took all the memory of the page
 * — one logo, and the calendar of every archer was an error. What it needs is worked out from its
 * head, before opening it.
 */
function bk_img_open($bin)
{
    $s = $bin !== '' ? @getimagesizefromstring($bin) : false;
    if (!$s) return false;
    // Bytes a pixel at the peak, as measured, and what is left to the rest of the page: a PNG is held
    // twice while it is opened, then gives half back.
    $px = 4.3;
    $rest = 8388608;
    if ($s[2] === IMAGETYPE_PNG) {
        // bytes: the colour type, in the head of the file
        $px = in_array(ord($bin[25]), array(0, 3), true) ? 2.2 : 8.5;
        $rest = 2097152;
    }
    $m = (string) ini_get('memory_limit');
    $max = (int) $m * (stripos($m, 'G') ? 1073741824 : (stripos($m, 'M') ? 1048576 : (stripos($m, 'K') ? 1024 : 1)));
    if ($max > 0 && $s[0] * $s[1] * $px + $rest > $max - memory_get_usage(true)) return false;
    return @imagecreatefromstring($bin);
}

/**
 * Dominant colour of a picture as '#rrggbb', white and transparency left out; '' when nothing
 * usable remains. The hues count first (weighted by their saturation): the black outline or
 * lettering of a logo must not win over its colour. A logo with no hue at all gives its dark tone.
 */
function bk_ct_dominant($bin)
{
    $im = bk_img_open($bin);
    if ($im === false) return '';
    $w = imagesx($im); $h = imagesy($im);
    $s = min(1, 64 / max(1, $w), 64 / max(1, $h));
    $nw = max(1, (int) round($w * $s)); $nh = max(1, (int) round($h * $s));
    $small = imagecreatetruecolor($nw, $nh);
    imagealphablending($small, false);
    imagefill($small, 0, 0, imagecolorallocatealpha($small, 255, 255, 255, 127));
    imagecopyresampled($small, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($im);
    $bins = array(); $all = 0; $hued = 0;
    $dark = array(0, 0, 0, 0);
    for ($y = 0; $y < $nh; $y++) {
        for ($x = 0; $x < $nw; $x++) {
            $c = imagecolorat($small, $x, $y);
            if ((($c >> 24) & 0x7f) > 63) continue;
            $r = ($c >> 16) & 0xff; $g = ($c >> 8) & 0xff; $b = $c & 0xff;
            $max = max($r, $g, $b); $min = min($r, $g, $b);
            $sat = $max ? ($max - $min) / $max : 0;
            if ($max > 215 && $sat < 0.18) continue;      // white and near-white greys
            $all++;
            if ($sat >= 0.3 && $max >= 60) {
                $d = $max - $min;
                $hue = $max === $r ? fmod(($g - $b) / $d + 6, 6) : ($max === $g ? ($b - $r) / $d + 2 : ($r - $g) / $d + 4);
                $k = ((int) ($hue * 4)) % 24;             // 24 slices of 15 degrees
                if (!isset($bins[$k])) $bins[$k] = array(0, 0, 0, 0);
                $bins[$k][0] += $sat * $r; $bins[$k][1] += $sat * $g; $bins[$k][2] += $sat * $b; $bins[$k][3] += $sat;
                $hued++;
            } elseif ($max < 130) {
                $dark[0] += $r; $dark[1] += $g; $dark[2] += $b; $dark[3]++;
            }
        }
    }
    imagedestroy($small);
    if ($hued && $hued >= 0.08 * $all) {
        // The strongest hue with its two neighbours: a colour split over two slices keeps its weight.
        $best = -1; $score = 0;
        foreach ($bins as $k => $v) {
            $n = $v[3] + ($bins[($k + 1) % 24][3] ?? 0) + ($bins[($k + 23) % 24][3] ?? 0);
            if ($n > $score) { $score = $n; $best = $k; }
        }
        $sum = array(0, 0, 0, 0);
        foreach (array($best, ($best + 1) % 24, ($best + 23) % 24) as $k) {
            if (isset($bins[$k])) foreach ($sum as $i => $v) $sum[$i] = $v + $bins[$k][$i];
        }
    } elseif ($all && $dark[3] >= 0.08 * $all) {
        $sum = $dark;
    } else {
        return '';
    }
    $hex = sprintf('#%02x%02x%02x', (int) round($sum[0] / $sum[3]), (int) round($sum[1] / $sum[3]), (int) round($sum[2] / $sum[3]));
    // The default blue means "not chosen": a logo of that very blue simply keeps the site's look.
    return $hex === BK_CT_DEFAULT ? '' : $hex;
}

/**
 * Dominant colour of a logo, computed once per picture and kept in the system temporary folder.
 * $src: 'club' (federal cache) or 'R' (right-hand ianseo logo, unusable when several organisers
 * share it); $hash identifies the picture; $load returns it and is only called on a miss.
 */
function bk_ct_logo_color($src, $hash, callable $load)
{
    if (!function_exists('imagecreatefromstring')) return '';
    // bytes: $hash is a hexadecimal hash, and the cached value is a short ASCII string
    $file = rtrim(sys_get_temp_dir(), '/\\') . '/bk-ct-col-' . $src . '-' . preg_replace('/[^0-9a-f]/i', '', $hash) . '.txt';
    // Whether a right-hand logo is shared may change: that verdict is taken again after a day.
    if (is_file($file) && ($src !== 'R' || time() - (int) @filemtime($file) < 86400)) {
        $v = (string) @file_get_contents($file);
        if ($v === '-') return '';
        if (preg_match('/^#[0-9a-f]{6}$/', $v)) return $v;
    }
    $bin = (string) $load();
    $color = ($bin === '' || ($src === 'R' && bk_ct_shared($bin))) ? '' : bk_ct_dominant($bin);
    $tmp = $file . '.' . getmypid();
    if (@file_put_contents($tmp, $color === '' ? '-' : $color) !== false) @rename($tmp, $file);
    return $color;
}

/** Colour chosen in the invitation settings (a BcMandate value), '' when none is. */
function bk_ct_mandate($raw)
{
    $color = '';
    $j = trim((string) $raw) !== '' ? json_decode((string) $raw, true) : null;
    if (is_array($j)) {
        $c = strtolower((string) ($j['color'] ?? ''));   // bytes: a colour code, checked as ASCII just below
        if (preg_match('/^#[0-9a-f]{6}$/', $c) && $c !== BK_CT_DEFAULT) $color = $c;
    }
    return $color;
}

/**
 * Look of the competitions $ids, read in one go: [ToId => ['color' => '#…' or '', 'pal' => palette
 * or null, 'auto' => colour of the logo or '' (what applies with no chosen colour), 'logo' => URL
 * or '', 'src' => 'club' / 'R' / '']]. Remembered for the request.
 */
function bk_ct_get($ids)
{
    static $known = array();
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
    $todo = array_values(array_diff($ids, array_keys($known)));
    if ($todo) {
        $rows = array(); $codes = array();
        $rs = safe_r_sql("SELECT ToId, ToCommitee, LENGTH(ToImgR) AS LenR, BcMandate,
                IF(LENGTH(ToImgR) > 0, MD5(ToImgR), '') AS HashR
            FROM Tournament LEFT JOIN BookingCompetitions ON BcTournament = ToId
            WHERE ToId IN (" . implode(',', $todo) . ")");
        while ($r = safe_fetch($rs)) {
            $rows[] = $r;
            $code = trim((string) $r->ToCommitee);
            if ($code !== '') $codes[$code] = StrSafe_DB($code);
        }
        // The club logo cache is created on demand by AUTH: read with $force, absent = no logo.
        $club = array();
        if ($codes) {
            $q = safe_r_sql("SELECT LgCode, LgHash FROM AuthClubLogos
                WHERE LgCode IN (" . implode(',', $codes) . ") AND LgMissing = 0 AND LgBytes > 0", false, true);
            if ($q) while ($l = safe_fetch($q)) $club[(string) $l->LgCode] = (string) $l->LgHash;
        }
        foreach ($todo as $t) $known[$t] = array('color' => '', 'pal' => null, 'auto' => '', 'logo' => '', 'src' => '');
        foreach ($rows as $r) {
            $color = bk_ct_mandate($r->BcMandate);
            $code = trim((string) $r->ToCommitee);
            $src = ''; $ver = '';
            // bytes: LgHash is a hexadecimal hash
            if ($code !== '' && isset($club[$code])) { $src = 'club'; $ver = 'c' . substr($club[$code], 0, 10); }
            elseif (intval($r->LenR) > 0) { $src = 'R'; $ver = 'r' . intval($r->LenR); }
            $t = intval($r->ToId);
            $auto = '';
            if ($src === 'club') {
                $auto = bk_ct_logo_color('club', $club[$code], function () use ($code) {
                    $l = safe_fetch(safe_r_sql("SELECT LgJpg FROM AuthClubLogos WHERE LgCode = " . StrSafe_DB($code), false, true));
                    return $l ? $l->LgJpg : '';
                });
            } elseif ($src === 'R') {
                $auto = bk_ct_logo_color('R', (string) $r->HashR, function () use ($t) {
                    $l = safe_fetch(safe_r_sql("SELECT ToImgR FROM Tournament WHERE ToId = $t"));
                    return $l ? $l->ToImgR : '';
                });
            }
            if ($color === '') $color = $auto;
            $known[$t] = array(
                'color' => $color,
                'pal'   => $color !== '' ? bk_ct_palette($color) : null,
                'auto'  => $auto,
                'logo'  => $src !== '' ? bk_public_url('complogo.php?t=' . $t . '&v=' . $ver) : '',
                'src'   => $src,
            );
        }
    }
    $out = array();
    foreach ($ids as $t) $out[$t] = $known[$t];
    return $out;
}

function bk_ct_one($tourId)
{
    $t = intval($tourId);
    return bk_ct_get(array($t))[$t] ?? array('color' => '', 'pal' => null, 'auto' => '', 'logo' => '', 'src' => '');
}

/** Inline CSS custom properties of a competition, for both looks ('' when it keeps the site's own). */
function bk_ct_vars($tourId, $withLogo = true)
{
    $ct = bk_ct_one($tourId);
    $s = '';
    if ($ct['pal']) $s .= '--ct-pri:' . $ct['pal']['pri'] . ';--ct-dark:' . $ct['pal']['dark'] . ';--ct-light:' . $ct['pal']['light'] . ';';
    if ($ct['pal']) {
        $dk = bk_ct_palette_dark($ct['color']);
        $s .= '--ctd-pri:' . $dk['pri'] . ';--ctd-dark:' . $dk['dark'] . ';--ctd-light:' . $dk['light'] . ';';
    }
    if ($withLogo && $ct['logo'] !== '') $s .= '--ct-logo:url("' . $ct['logo'] . '");';
    return $s;
}

/** Look of a competition for the map's script (null when it keeps the site's look). */
function bk_ct_map_item($ct)
{
    if (!$ct || (!$ct['pal'] && $ct['logo'] === '')) return null;
    $out = array('logo' => $ct['logo']);
    if ($ct['pal']) $out += $ct['pal'] + array('dk' => bk_ct_palette_dark($ct['color']));
    return $out;
}

/**
 * Attributes to add to the element that carries the competition's look: its classes and its
 * style. $wm: the element also shows the watermark (only when there is a logo). $style: the
 * element's own inline style, kept in the same attribute.
 */
function bk_ct_attrs($tourId, $classes, $wm = true, $style = '')
{
    $ct = bk_ct_one($tourId);
    $cls = trim($classes . ' bk-ct' . ($wm && $ct['logo'] !== '' ? ' bk-ct-wm' : ''));
    $vars = bk_ct_vars($tourId, $wm) . $style;
    return ' class="' . bk_e($cls) . '"' . ($vars !== '' ? ' style="' . bk_e($vars) . '"' : '');
}

/**
 * Whether the connected archer may see the logo of a competition: one shown on the calendar or
 * whose invitation is public, or one where they (or a clubmate they registered) take part.
 */
function bk_ct_allowed($tourId, $archer)
{
    $t = intval($tourId);
    if (!$t || !$archer) return false;
    $cfg = safe_fetch(safe_r_sql("SELECT BcOpen, BcPublishLevel
        FROM BookingCompetitions WHERE BcTournament = $t"));
    if ($cfg && intval($cfg->BcOpen) === 1) return true;
    if ($cfg) {
        require_once __DIR__ . '/mandate.php';
        if (bk_mandate_visible($cfg)) return true;
    }
    $lic = StrSafe_DB((string) $archer->BaLicence);
    if (safe_fetch(safe_r_sql("SELECT EnId FROM Entries WHERE EnTournament = $t AND EnCode = $lic LIMIT 1"))) return true;
    return (bool) safe_fetch(safe_r_sql("SELECT BrId FROM BookingRegistrations
        WHERE BrTournament = $t AND BrArcher = " . intval($archer->BaId) . " LIMIT 1"));
}

/** Image of the watermark: the source picture (binary) or '' — same choice as bk_ct_get(). */
function bk_ct_source($tourId)
{
    $t = intval($tourId);
    $ct = bk_ct_one($t);
    if ($ct['src'] === 'club') {
        $r = safe_fetch(safe_r_sql("SELECT LgJpg FROM AuthClubLogos INNER JOIN Tournament
            ON LgCode = ToCommitee COLLATE utf8mb4_unicode_ci
            WHERE ToId = $t AND LgMissing = 0 AND LgBytes > 0", false, true));
        return $r ? (string) $r->LgJpg : '';
    }
    if ($ct['src'] === 'R') {
        $r = safe_fetch(safe_r_sql("SELECT ToImgR FROM Tournament WHERE ToId = $t"));
        return $r ? (string) $r->ToImgR : '';
    }
    return '';
}

/**
 * Whether a right-hand ianseo logo is NOT a club's: the same picture used by several organisers
 * (left or right) is the federation's or an event's (real case: the federation logo put on the
 * right). Reads every competition's logos: called once per picture, the verdict is kept.
 */
function bk_ct_shared($bin)
{
    $b = StrSafe_DB($bin);
    $r = safe_fetch(safe_r_sql("SELECT COUNT(DISTINCT ToCommitee) AS n FROM Tournament
        WHERE ToImgR = $b OR ToImgL = $b"));
    return $r && intval($r->n) > 1;
}

/** A fully transparent 1 × 1 PNG. */
function bk_ct_blank()
{
    $im = imagecreatetruecolor(1, 1);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    imagesetpixel($im, 0, 0, imagecolorallocatealpha($im, 255, 255, 255, 127));
    ob_start();
    imagepng($im);
    imagedestroy($im);
    return (string) ob_get_clean();
}

/**
 * The watermark itself (PNG): at most 360 × 240, white made transparent (colour to alpha), so
 * that a logo flattened on white (the federal cache is JPEG) leaves no white box over the tint.
 * '' when the picture cannot be read.
 */
function bk_ct_render($bin)
{
    $im = bk_img_open($bin);
    if ($im === false) return '';
    $w = imagesx($im); $h = imagesy($im);
    $s = min(1, 360 / max(1, $w), 240 / max(1, $h));
    $nw = max(1, (int) round($w * $s)); $nh = max(1, (int) round($h * $s));
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
    imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imagedestroy($im);
    for ($y = 0; $y < $nh; $y++) {
        for ($x = 0; $x < $nw; $x++) {
            $c = imagecolorat($out, $x, $y);
            $a0 = ($c >> 24) & 0x7f;
            if ($a0 === 127) continue;
            $r = ($c >> 16) & 0xff; $g = ($c >> 8) & 0xff; $b = $c & 0xff;
            $a = max(255 - $r, 255 - $g, 255 - $b) / 255;
            if ($a <= 0.02) { imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, 255, 255, 255, 127)); continue; }
            $f = function ($v) use ($a) { return max(0, min(255, (int) round(255 - (255 - $v) / $a))); };
            $op = (1 - $a0 / 127) * $a;
            imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $f($r), $f($g), $f($b), (int) round(127 * (1 - $op))));
        }
    }
    ob_start();
    imagepng($out, null, 9);
    imagedestroy($out);
    return (string) ob_get_clean();
}
