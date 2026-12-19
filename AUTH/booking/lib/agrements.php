<?php
/**
 * lib/agrements.php — approval numbers typed by an organiser: ONE reader and checker, shared by the
 * early openings (lib/competition.php), the registration limited to some clubs (BcAllowClubs) and
 * the free clubs of the tariffs.
 *
 * An FFTA approval number is LLDDCCC: league, department, club. Typed separated by spaces (commas
 * and semicolons are read too):
 *  - a club: its number, e.g. 0760171;
 *  - a whole department: LLDD000, e.g. 0878000 for the department 78 (league 08);
 *  - a whole region: LL00000, e.g. 0900000 for the region 09.
 * Each code must exist in the federal data of the server (LookUpEntries: a club with this number,
 * or at least one club in the department or the region): a typo is refused, naming the code. A
 * department or region typed alone ("78") gets the right form suggested. An old pattern with % or _
 * (expert setting converted from the geographic restriction) is kept as is, unchecked.
 */

if (defined('BK_AGR_LOADED')) return;
define('BK_AGR_LOADED', true);

/** The codes of a text, upper case, in the order typed, without duplicates. */
function bk_agr_split($text)
{
    $out = array();
    // bytes: approval numbers are ASCII, anything else is refused by bk_agr_check
    foreach (preg_split('/[\s,;]+/', strtoupper(trim((string) $text)), -1, PREG_SPLIT_NO_EMPTY) as $c) $out[$c] = true;
    return array_keys($out);
}

/**
 * Checks a text of codes. Returns the codes kept, separated by a space ('' when none), and appends
 * the errors (displayable, each one naming its code) to $errors, prefixed by $prefix ("Early
 * opening 2:"…). Nothing is kept when there is an error.
 */
function bk_agr_check($text, &$errors, $prefix = '')
{
    $codes = bk_agr_split($text);
    if (!$codes) return '';
    $pre = $prefix !== '' ? $prefix . ' ' : '';
    $club = $dept = $region = $short = array();
    $errs = array();
    foreach ($codes as $c) {
        if (preg_match('/^[0-9A-Z]*[%_][0-9A-Z%_]*$/', $c)) continue;              // old pattern, kept
        if (preg_match('/^[0-9A-Z]{2}$/', $c)) { $short[] = $c; continue; }         // "78", "09"
        if (!preg_match('/^[0-9A-Z]{7}$/', $c)) { $errs[$c] = $pre . bk_t('AgrErrFormat', $c); continue; }
        // bytes, below: ASCII approval numbers
        if (substr($c, 2) === '00000') $region[substr($c, 0, 2)] = $c;
        elseif (substr($c, 4) === '000') $dept[substr($c, 0, 4)] = $c;
        else $club[$c] = $c;
    }
    // One read of the federal data for every code typed (indexed on LueCountry).
    $where = array();
    if ($club) $where[] = 'LueCountry IN (' . implode(',', array_map('StrSafe_DB', array_keys($club))) . ')';
    if ($dept) $where[] = 'LEFT(LueCountry, 4) IN (' . implode(',', array_map('StrSafe_DB', array_keys($dept))) . ')';
    if ($region) $where[] = 'LEFT(LueCountry, 2) IN (' . implode(',', array_map('StrSafe_DB', array_keys($region))) . ')';
    if ($short) {
        $in = implode(',', array_map('StrSafe_DB', $short));
        $where[] = "SUBSTRING(LueCountry, 3, 2) IN ($in) OR LEFT(LueCountry, 2) IN ($in)";
    }
    $seen = array();
    if ($where) {
        $rs = safe_r_sql("SELECT DISTINCT LueCountry FROM LookUpEntries WHERE LueCountry <> '' AND (" . implode(' OR ', $where) . ")");
        while ($r = safe_fetch($rs)) {
            $v = strtoupper((string) $r->LueCountry);   // bytes: ASCII approval number
            $lldd = substr($v, 0, 4);                   // bytes: ASCII approval number
            $seen['C:' . $v] = true;
            $seen['D:' . $lldd] = true;
            $seen['R:' . substr($v, 0, 2)] = true;      // bytes: ASCII approval number
            $seen['S:' . substr($v, 2, 2)] = $lldd . '000';   // bytes: ASCII approval number
        }
    }
    foreach ($club as $c) if (!isset($seen['C:' . $c])) $errs[$c] = $pre . bk_t('AgrErrUnknown', $c);
    foreach ($dept as $k => $c) if (!isset($seen['D:' . $k])) $errs[$c] = $pre . bk_t('AgrErrUnknownDept', $c);
    foreach ($region as $k => $c) if (!isset($seen['R:' . $k])) $errs[$c] = $pre . bk_t('AgrErrUnknownRegion', $c);
    foreach ($short as $c) {
        $d = $seen['S:' . $c] ?? '';
        $rg = isset($seen['R:' . $c]) ? $c . '00000' : '';
        if ($d !== '' && $rg !== '') $errs[$c] = $pre . bk_t('AgrErrShortBoth', array('code' => $c, 'dept' => $d, 'region' => $rg));
        elseif ($d !== '') $errs[$c] = $pre . bk_t('AgrErrShortDept', array('code' => $c, 'dept' => $d));
        elseif ($rg !== '') $errs[$c] = $pre . bk_t('AgrErrShortRegion', array('code' => $c, 'region' => $rg));
        else $errs[$c] = $pre . bk_t('AgrErrFormat', $c);
    }
    if ($errs) {
        foreach ($codes as $c) if (isset($errs[$c])) $errors[] = $errs[$c];   // in the order typed
        return '';
    }
    return implode(' ', $codes);
}

/** Does a list of codes (as kept by bk_agr_check) take in the club $club (approval number)? */
function bk_agr_has($text, $club)
{
    $club = strtoupper(trim((string) $club));   // bytes: an ASCII approval number
    if ($club === '') return false;
    if (!function_exists('bk_early_atoms')) require_once __DIR__ . '/competition.php';
    foreach (bk_early_atoms(array('k' => 'C', 'c' => (string) $text)) as $a) {
        if (bk_early_atom_has($a, $club)) return true;
    }
    return false;
}

/** Example shown in an empty field of codes: a club, a department, a region, in their real form. */
function bk_agr_placeholder()
{
    return bk_t('AgrPh');
}
