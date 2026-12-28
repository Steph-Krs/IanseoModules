<?php
/**
 * lib/rank-source.php — reader of the national rankings the FFTA publishes on its public pages
 * (extranet.ffta.fr/iframe/classements…, no account needed). The only file that knows where the
 * rankings come from and what their pages look like: when the federation offers an API, it is
 * replaced here, and lib/rankings.php does not change.
 *
 * Two readings:
 *   bk_rs_list($season, $disc)  the rankings of a season and a discipline (one request);
 *   bk_rs_read($id)             the archers of one ranking (one request, up to 2 MB).
 *
 * Shape of the pages (checked on 2026-12-13, seasons 2023 to 2027 published):
 * - list: rows <tr data-href="/iframe/classements/{id}.html">, columns found by their header
 *   (name, [distance], discipline, sex, bow, age class): the outdoor and outdoor para lists carry
 *   a distance column the others do not;
 * - ranking: an update stamp "MAJ : dd-mm-yyyy hh:mm:ss", a title ending with the number of
 *   archers, then entry, quota, rank, licence, archer, [class], club code, club name, the scores
 *   S1, S2, [S3] and the average — the class column disappears when the ranking covers one age
 *   class, and the number of scores depends on the discipline: columns are found by their FORMAT
 *   (licence = 6-8 digits + a letter, club = 7 characters starting with a digit: Corsica writes
 *   052A005), never by their position.
 *
 * Politeness (the pages say "30 requests per minute"): the caller spaces its requests
 * (lib/rankings.php: 3 s) and stops at the first failure. Answers are gzip-compressed.
 */

if (!defined('BK_RS_BASE')) define('BK_RS_BASE', 'https://extranet.ffta.fr');

/** FFTA discipline codes read by this module (Beursault publishes no ranking). */
function bk_rs_disciplines()
{
    return array('S', 'T', 'C', '3', 'N', 'I', 'H');
}

/** GET (or POST when $post is an array). Returns ['ok', 'code', 'body', 'err']. */
function bk_rs_http($url, $post = null)
{
    if (!function_exists('curl_init')) return array('ok' => false, 'code' => 0, 'body' => '', 'err' => 'curl');
    $c = curl_init($url);
    curl_setopt_array($c, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_ENCODING       => '',
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_USERAGENT      => 'ianseo-booking (national rankings)',
        CURLOPT_SSL_VERIFYPEER => true,
    ));
    if (is_array($post)) {
        curl_setopt($c, CURLOPT_POST, true);
        curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($c);
    $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
    $err  = curl_errno($c) ? curl_error($c) : '';
    curl_close($c);
    if ($body === false || $err !== '') return array('ok' => false, 'code' => $code, 'body' => '', 'err' => $err !== '' ? $err : 'network');
    if ($code >= 400) return array('ok' => false, 'code' => $code, 'body' => '', 'err' => 'HTTP ' . $code);
    return array('ok' => true, 'code' => $code, 'body' => (string) $body, 'err' => '');
}

/** Text of a cell: tags removed, entities decoded, spaces collapsed. */
function bk_rs_text($html)
{
    $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', $t)));
}

/** Cells (td and th) of a row. */
function bk_rs_cells($tr)
{
    if (!preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#si', $tr, $m)) return array();
    return array_map('bk_rs_text', $m[1]);
}

/** "Homme" → H, "Femme" → F, "Mixte" → X. */
function bk_rs_sex($label)
{
    $l = mb_strtolower($label, 'UTF-8');
    if (mb_strpos($l, 'mixte') !== false) return 'X';
    if (mb_strpos($l, 'femme') !== false || mb_strpos($l, 'dame') !== false) return 'F';
    if (mb_strpos($l, 'homme') !== false) return 'H';
    return '';
}

/** One age class of the federation's wording ("Senior 2", "U18") in ianseo's code (S2, U18); '' if unknown. */
function bk_rs_class($label)
{
    $l = trim($label);
    if (preg_match('/^U\s?(11|13|15|18|21)$/i', $l, $m)) return 'U' . $m[1];
    if (preg_match('/^S(?:enior)?s?\s*([123])$/iu', $l, $m)) return 'S' . $m[1];
    return '';
}

/** Age classes of the column "Catégorie d'âge" ("U18 - U21", "Senior 1 - Senior 2 - Senior 3"). */
function bk_rs_classes($label)
{
    $out = array();
    foreach (preg_split('/\s+-\s+/u', trim($label)) as $p) {
        $c = bk_rs_class($p);
        if ($c !== '' && !in_array($c, $out, true)) $out[] = $c;
    }
    return $out;
}

/**
 * Bow of the column "Arme", as the division code of the French set of ianseo for the
 * discipline: in 3D and Nature the set names the bare bow CL and the bare compound CO
 * (Modules/Sets/FR/lib.php). '' when unknown (para "Toutes Armes"…).
 */
function bk_rs_bow($label, $disc)
{
    $l = mb_strtolower($label, 'UTF-8');
    $nu = mb_strpos($l, ' nu') !== false;
    if (in_array($disc, array('3', 'N'), true)) {
        if (mb_strpos($l, 'poulies') !== false) return $nu ? 'CO' : '';
        if (mb_strpos($l, 'chasse') !== false) return 'AC';
        if (mb_strpos($l, 'droit') !== false)  return 'AD';
        if (mb_strpos($l, 'libre') !== false)  return 'TL';
        if ($nu) return 'CL';
        return '';
    }
    if (mb_strpos($l, 'poulies') !== false)   return 'CO';
    if (mb_strpos($l, 'classique') !== false) return 'CL';
    if (mb_strpos($l, 'droit') !== false)     return 'AD';
    if ($nu) return 'BB';
    return '';
}

/** Para level at the start of a para ranking's name (OPEN, FEDERAL, W1…), '' otherwise. */
function bk_rs_para($name)
{
    $n = mb_strtoupper(trim($name), 'UTF-8');
    foreach (array('HV LIBRE', 'HV2-3', 'HV1', 'SUPPORT 1', 'SUPPORT 2', 'W1', 'OPEN', 'FEDERAL', 'FÉDÉRAL', 'CHALLENGE', 'CRITERIUM', 'CRITÉRIUM') as $k) {
        if (mb_strpos($n, $k) === 0) return str_replace(array('É'), array('E'), $k);
    }
    return '';
}

/** "70m - 122cm" → [70, 122]; [0, 0] if unreadable. */
function bk_rs_distance($label)
{
    if (preg_match('/(\d+)\s*m\s*-\s*(\d+)\s*cm/i', (string) $label, $m)) return array((int) $m[1], (int) $m[2]);
    return array(0, 0);
}

/**
 * Outdoor rankings: international (I) or national (N) round, from the bow, the classes and the
 * distance — the federation publishes both under the one code T. Bare bow: always national;
 * compound at 50 m or 40 m on 80 cm: international; recurve at 70 or 60 m on 122 cm, or 40 m on
 * 80 cm: international, 30 m on 80 cm only for U13, 20 m on 80 cm only for U11. Scratch rankings
 * are those of the international round. Outdoor para (H): national at 50 m on 122 cm, international
 * otherwise — used only to choose between two rankings of the same para class.
 */
function bk_rs_level($disc, $bow, $classes, $distance, $scratch)
{
    // Outdoor para: the national round is shot at 50 m on the 122 cm face, the international one
    // at another distance or on the 80 cm face (several para rankings come in both).
    if ($disc === 'H') {
        list($d, $f) = bk_rs_distance($distance);
        if ($d <= 0) return '';
        return ($d === 50 && $f === 122) ? 'N' : 'I';
    }
    if ($disc !== 'T') return '';
    if ($scratch) return 'I';
    list($d, $f) = bk_rs_distance($distance);
    if ($bow === 'BB') return 'N';
    if ($bow === 'CO') return ($f === 80 && ($d === 50 || $d === 40)) ? 'I' : 'N';
    if ($bow === 'CL') {
        if ($f === 122 && ($d === 70 || $d === 60)) return 'I';
        if ($f === 80 && $d === 40) return 'I';
        if ($f === 80 && $d === 30) return $classes === array('U13') ? 'I' : 'N';
        if ($f === 80 && $d === 20) return $classes === array('U11') ? 'I' : 'N';
        return 'N';
    }
    return 'N';
}

/**
 * Rankings of a season ($season = year the season ends) and an FFTA discipline. Returns
 * ['ok', 'err', 'lists' => [['id', 'name', 'sex', 'bowLabel', 'bow', 'classes' => [...],
 * 'scratch', 'para', 'distance', 'level'], …]]. A discipline with no ranking published is a
 * success with an empty list; a page announcing rankings and giving none is a failure (the page
 * changed).
 */
function bk_rs_list($season, $disc)
{
    $r = bk_rs_http(BK_RS_BASE . '/iframe/classements.html', array(
        'operation' => 'search', 'search[Annee]' => (int) $season, 'search[Type]' => 'I',
        'search[Sexe]' => 'all', 'search[Discipline]' => $disc, 'search[Catage]' => 'all',
        'search[Arme]' => 'all', 'search[Distance]' => 'all', 'StartGen' => 'Filtrer',
    ));
    if (!$r['ok']) return array('ok' => false, 'err' => $r['err'], 'lists' => array());
    return bk_rs_parse_list($r['body'], $disc);
}

/** The list page itself (split from bk_rs_list() to be tested on a saved page). */
function bk_rs_parse_list($html, $disc)
{
    $col = array('name' => 0, 'distance' => -1, 'sex' => 2, 'bow' => 3, 'cat' => 4);
    if (preg_match('#<thead>(.*?)</thead>#si', $html, $mh)) {
        foreach (bk_rs_cells($mh[1]) as $i => $t) {
            $t = mb_strtolower($t, 'UTF-8');
            if (mb_strpos($t, 'nom') === 0)           $col['name'] = $i;
            elseif (mb_strpos($t, 'distance') === 0)  $col['distance'] = $i;
            elseif (mb_strpos($t, 'sexe') === 0)      $col['sex'] = $i;
            elseif (mb_strpos($t, 'arme') === 0)      $col['bow'] = $i;
            elseif (mb_strpos($t, 'cat') === 0)       $col['cat'] = $i;
        }
    }
    $lists = array();
    if (preg_match_all('#<tr[^>]*data-href="/iframe/classements/(\d+)\.html"[^>]*>(.*?)</tr>#si', $html, $m, PREG_SET_ORDER)) {
        foreach ($m as $row) {
            $c = bk_rs_cells($row[2]);
            if (!isset($c[$col['name']], $c[$col['bow']], $c[$col['cat']])) continue;
            $name = $c[$col['name']];
            $dist = ($col['distance'] >= 0 && isset($c[$col['distance']])) ? $c[$col['distance']] : '';
            $bow  = bk_rs_bow($c[$col['bow']], $disc);
            $cls  = bk_rs_classes($c[$col['cat']]);
            $scr  = (bool) preg_match('/(^|\s)scratch(\s|$)/iu', $name);
            $lists[] = array(
                'id'       => (int) $row[1],
                'name'     => mb_substr($name, 0, 120),
                'sex'      => bk_rs_sex($c[$col['sex']] ?? ''),
                'bowLabel' => mb_substr($c[$col['bow']], 0, 40),
                'bow'      => $bow,
                'classes'  => $cls,
                'scratch'  => $scr,
                'para'     => in_array($disc, array('H', 'I'), true) ? bk_rs_para($name) : '',
                'distance' => mb_substr($dist, 0, 40),
                'level'    => bk_rs_level($disc, $bow, $cls, $dist, $scr),
            );
        }
    }
    // No ranking is an answer only when the page says so ("Résultats : 0"): a maintenance page, an
    // anti-robot page or an empty answer says nothing of the kind.
    if (!$lists && !(preg_match('/R.sultats\s*:\s*(\d+)/ui', $html, $mr) && (int) $mr[1] === 0)) {
        return array('ok' => false, 'err' => 'unreadable list page', 'lists' => array());
    }
    return array('ok' => true, 'err' => '', 'lists' => $lists);
}

/**
 * Archers of a ranking. Returns ['ok', 'err', 'updated' => 'Y-m-d H:i:s' (the federation's
 * "MAJ", '' if absent), 'announced' => archers in the title (0 if absent), 'rows' => [['rank',
 * 'licence', 'class', 'club', 's' => [S1, S2, S3…], 'avg'], …]]. Names are not kept.
 */
function bk_rs_read($id)
{
    $r = bk_rs_http(BK_RS_BASE . '/iframe/classements/' . (int) $id . '.html');
    if (!$r['ok']) return array('ok' => false, 'err' => $r['err'], 'updated' => '', 'announced' => 0, 'rows' => array());
    return bk_rs_parse_ranking($r['body']);
}

/** The ranking page itself (split from bk_rs_read() to be tested on a saved page). */
function bk_rs_parse_ranking($html)
{
    $upd = '';
    if (preg_match('/MAJ\s*:\s*(\d{2})-(\d{2})-(\d{4})\s+(\d{2}):(\d{2}):(\d{2})/', $html, $mu)) {
        $upd = "{$mu[3]}-{$mu[2]}-{$mu[1]} {$mu[4]}:{$mu[5]}:{$mu[6]}";
    }
    $announced = preg_match('/-\s*(\d+)\s+archers?\s*</u', $html, $ma) ? (int) $ma[1] : 0;

    $rows = array();
    if (preg_match_all('#<tr[^>]*>(.*?)</tr>#si', $html, $m)) {
        foreach ($m[1] as $tr) {
            if (stripos($tr, '<td') === false) continue;
            $c = bk_rs_cells($tr);
            $n = count($c);
            if ($n < 7) continue;
            $li = -1;
            foreach ($c as $i => $v) {
                if (preg_match('/^\d{6,8}[A-Za-z]$/', $v)) { $li = $i; break; }
            }
            if ($li < 1) continue;
            $ci = -1;
            for ($i = $li + 2; $i < $n - 1; $i++) {
                if (preg_match('/^[0-9][0-9A-Z]{6}$/i', $c[$i])) { $ci = $i; break; }
            }
            if ($ci < 0) continue;
            $nums = array();
            for ($k = $ci + 2; $k < $n; $k++) {
                $v = str_replace(',', '.', $c[$k]);
                if ($v !== '' && is_numeric($v)) $nums[] = $v + 0;
            }
            $avg = $nums ? array_pop($nums) : 0;
            $rank = ctype_digit($c[$li - 1]) ? (int) $c[$li - 1] : count($rows) + 1;
            $cls  = ($ci - $li === 3) ? bk_rs_class($c[$li + 2]) : '';
            $rows[] = array(
                'rank'    => $rank,
                'licence' => mb_strtoupper($c[$li], 'UTF-8'),
                'class'   => $cls,
                'club'    => mb_strtoupper($c[$ci], 'UTF-8'),
                's'       => array_map('intval', $nums),
                'avg'     => $avg,
            );
        }
    }
    if (!$rows) return array('ok' => false, 'err' => 'no archer read', 'updated' => $upd, 'announced' => $announced, 'rows' => array());
    return array('ok' => true, 'err' => '', 'updated' => $upd, 'announced' => $announced, 'rows' => $rows);
}
