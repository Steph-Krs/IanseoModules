<?php
/**
 * lib/bib-colour.php — the default bib in the colour of the invitation.
 *
 * The bib given to a new competition by SYNCHRO_FFTA (assets/Dossard-A6-2027.ianseo) draws the
 * name of the competition, the club, the rules and the QR code in one fixed blue. That blue is
 * replaced by the colour of the invitation (lib/comptheme.php: the one the organiser chose, else
 * the one of the club's logo).
 *
 * What the organiser set by hand is never touched: only the elements still in the blue of the
 * template, or in the colour this file gave them last time (kept in ModulesParameters), follow.
 * With no colour chosen and no logo to read one from, the bib keeps, or takes back, that blue.
 *
 * Applied when the invitation is saved, when a bib is about to be shown or printed (public/bib.php,
 * and the bib pages of ianseo: aut_bib_guard in lib.php), and once a competition has been created
 * (after-create.php). One read when there is nothing to change.
 */

require_once __DIR__ . '/comptheme.php';

/** The blue of the template. */
define('BK_BIB_BLUE', '#082c7c');

/**
 * Shades of the bib for an invitation colour. 'main': the colour itself, darkened only until it
 * reads on white paper at 4.5:1. 'qr': darker, since a reader lights the code in red, where a red
 * or an orange is as bright as the paper: the red channel stays under 40%, and 7:1 on white.
 */
function bk_bib_shades($hex)
{
    $hex = strtolower((string) $hex);   // bytes: a colour code, checked as ASCII just below
    if (!preg_match('/^#[0-9a-f]{6}$/', $hex) || $hex === BK_CT_DEFAULT) return array('main' => BK_BIB_BLUE, 'qr' => BK_BIB_BLUE);
    $main = $hex;
    for ($r = 0.05; bk_ct_contrast($main, '#ffffff') < 4.5 && $r <= 0.95; $r += 0.05) $main = bk_ct_mix($hex, '#000000', $r);
    $qr = $main;
    // bytes: the red channel of a #rrggbb colour
    for ($r = 0.05; (hexdec(substr($qr, 1, 2)) > 102 || bk_ct_contrast($qr, '#ffffff') < 7) && $r <= 0.95; $r += 0.05) {
        $qr = bk_ct_mix($main, '#000000', $r);
    }
    return array('main' => $main, 'qr' => $qr);
}

/**
 * Gives the bibs of a competition the colour of its invitation. Returns the elements changed.
 * $color: that colour when the caller has just saved it (bk_ct_one() remembers the former one).
 */
function bk_bib_sync($tourId, $color = null)
{
    $t = intval($tourId);
    if ($t <= 0) return 0;
    $want = bk_bib_shades($color ?? bk_ct_one($t)['color']);
    $r = safe_fetch(safe_r_sql("SELECT MpValue FROM ModulesParameters
        WHERE MpModule = 'AUTH' AND MpParameter = 'BibColour' AND MpTournament = $t"));
    $last = $r ? array_filter(explode(',', (string) $r->MpValue), function ($c) { return (bool) preg_match('/^#[0-9a-f]{6}$/', $c); }) : array();
    $from = array_values(array_unique(array_merge(array(BK_BIB_BLUE), $last)));
    if (array_diff($from, $want) === array()) return 0;      // the blue, and it stays

    $like = array();
    foreach ($from as $c) $like[] = 'IceOptions LIKE ' . StrSafe_DB('%"' . $c . '"%');
    $rs = safe_r_sql("SELECT IceCardType, IceCardNumber, IceCardPage, IceOrder, IceType, IceOptions
        FROM IdCardElements WHERE IceTournament = $t AND (" . implode(' OR ', $like) . ")");
    $n = 0;
    while ($e = safe_fetch($rs)) {
        $o = @unserialize($e->IceOptions, array('allowed_classes' => false));
        if (!is_array($o)) continue;
        $to = $want[$e->IceType === 'AthQrCode' ? 'qr' : 'main'];
        $before = $o;
        foreach (array('Col', 'BackCol') as $k) {
            // bytes: a colour code, compared as ASCII
            if (isset($o[$k]) && in_array(strtolower((string) $o[$k]), $from, true)) $o[$k] = $to;
        }
        if ($o === $before) continue;
        safe_w_sql("UPDATE IdCardElements SET IceOptions = " . StrSafe_DB(serialize($o)) . "
            WHERE IceTournament = $t AND IceCardType = " . StrSafe_DB($e->IceCardType) . "
              AND IceCardNumber = " . intval($e->IceCardNumber) . " AND IceCardPage = " . intval($e->IceCardPage) . "
              AND IceOrder = " . intval($e->IceOrder) . " AND IceType = " . StrSafe_DB($e->IceType));
        $n++;
    }
    $now = implode(',', array_unique(array_values($want)));
    if ($n && $now !== implode(',', $last)) {
        safe_w_sql("INSERT INTO ModulesParameters SET MpModule = 'AUTH', MpParameter = 'BibColour', MpTournament = $t,
            MpValue = " . StrSafe_DB($now) . " ON DUPLICATE KEY UPDATE MpValue = " . StrSafe_DB($now));
    }
    return $n;
}
