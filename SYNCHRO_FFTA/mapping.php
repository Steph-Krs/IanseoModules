<?php
/**
 * SYNCHRO_FFTA — matching engine of the competition types.
 *
 * Offers an ianseo type (ToType + sub-rule) for an extranet event, after the editable file
 * MAPPING_TYPES_COMPETITION.md (shipped in the module, see sfa_mapping_file_path()) and the real
 * French rules of ianseo (Modules/Sets/FR/sets.php).
 *
 * The offer is never forced: create.php preselects it in a list the organiser may correct. When in
 * doubt, "cannot be created" is answered rather than a guess.
 */
require_once __DIR__ . '/lib/lang.php';

/**
 * Is the BOOKING module (online entries, merged into AUTH) installed and active?
 * Detected by its file: BOOKING lives under Modules/Custom/AUTH/, out of the reach of
 * module_exists() (Modules/* only). Nothing is required: only whether it is there.
 */
function sfa_booking_present(): bool
{
    global $CFG;

    return !empty($CFG->USERAUTH)
        && is_file($CFG->DOCUMENT_PATH . 'Modules/Custom/AUTH/booking/admin/competition.php');
}

/** Drops the accents, upper-cases, squeezes the spaces. */
function sfa_normalize(string $s): string
{
    $s = strtr($s, [
        'À'=>'A','Â'=>'A','Ä'=>'A','Á'=>'A','Ã'=>'A','Å'=>'A','Ç'=>'C',
        'È'=>'E','É'=>'E','Ê'=>'E','Ë'=>'E','Î'=>'I','Ï'=>'I','Í'=>'I','Ì'=>'I',
        'Ô'=>'O','Ö'=>'O','Ó'=>'O','Ò'=>'O','Õ'=>'O','Ù'=>'U','Û'=>'U','Ü'=>'U','Ú'=>'U',
        'à'=>'A','â'=>'A','ä'=>'A','á'=>'A','ç'=>'C','è'=>'E','é'=>'E','ê'=>'E','ë'=>'E',
        'î'=>'I','ï'=>'I','ô'=>'O','ö'=>'O','ù'=>'U','û'=>'U','ü'=>'U',
    ]);
    $s = mb_strtoupper($s, 'UTF-8');

    return trim(preg_replace('/\s+/u', ' ', $s));
}

/** First token between backticks in a Markdown cell, or ''. */
function sfa_backtick(string $cell): string
{
    return preg_match('/`([^`]+)`/', $cell, $m) ? trim($m[1]) : '';
}

/**
 * Real French rules of ianseo, read (not run) in sets.php.
 * Returns ['types' => [ToType,...], 'rules' => [ToType => [key => 'SetFRxxx']]].
 * The d_SubRule the core form expects = key + 1 (see Tournament/index.php).
 */
function sfa_fr_sets(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $file  = $GLOBALS['CFG']->DOCUMENT_PATH . 'Modules/Sets/FR/sets.php';
    $src   = is_readable($file) ? file_get_contents($file) : '';
    // Comments out: block ones too, which may sit inside a list — « 50/*, 51*/ » made 50
    // unreadable and dropped Beursault from the types offered.
    $src   = preg_replace('~/\*.*?\*/~s', '', $src);
    $src   = preg_replace('~^\s*//.*$~m', '', $src);   // lines commented out are skipped
    $types = [];
    $rules = [];

    if (preg_match('/\$AllowedTypes\s*=\s*array\(([^)]*)\)/', $src, $m)) {
        foreach (preg_split('/\s*,\s*/', trim($m[1])) as $v) {
            if ($v !== '' && ctype_digit($v)) {
                $types[] = (int) $v;
            }
        }
    }

    // $SetType['FR']['rules']["3"]["12"]='SetFRTAE-Valides';
    if (preg_match_all(
        '/\$SetType\[\'FR\'\]\[\'rules\'\]\[\"?(\d+)\"?\]\[\"?(\d+)\"?\]\s*=\s*\'([^\']+)\'/',
        $src, $mm, PREG_SET_ORDER
    )) {
        foreach ($mm as $r) {
            $rules[(int) $r[1]][(int) $r[2]] = $r[3];
        }
    }

    return $cache = ['types' => $types, 'rules' => $rules];
}

/**
 * International set of ianseo ('default', Modules/Sets/FITA/sets.php): the types the French set
 * does not have (1440, field 24+24) are created with it, as the core page does when that set is
 * chosen. Same shape as sfa_fr_sets(). The file builds its lists in loops, so it is run, in a
 * scope of its own, with the type list it expects.
 */
function sfa_wa_sets(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = ['types' => [], 'rules' => []];
    $file  = $GLOBALS['CFG']->DOCUMENT_PATH . 'Modules/Sets/FITA/sets.php';
    if (!is_readable($file)) {
        return $cache;
    }
    $set = (function () use ($file) {
        $TourTypes = [];
        $q = safe_r_sql('SELECT TtId, TtType FROM TourTypes');
        while ($r = safe_fetch($q)) {
            $TourTypes[(string) $r->TtId] = $r->TtType;
        }
        $SetType = [];
        include $file;

        return $SetType['default'] ?? [];
    })();
    foreach (array_keys($set['types'] ?? []) as $t) {
        $cache['types'][] = (int) $t;
    }
    foreach ($set['rules'] ?? [] as $t => $list) {
        $cache['rules'][(int) $t] = array_values((array) $list);
    }

    return $cache;
}

/** Set a type is created with: the French one when it has the type, the international one otherwise. */
function sfa_type_rule(int $toType): string
{
    return in_array($toType, sfa_fr_sets()['types'], true) || !in_array($toType, sfa_wa_sets()['types'], true)
        ? 'FR' : 'default';
}

/** Sub-rules of a type, in the set it is created with: [key => 'SetXxx']. */
function sfa_type_rules(int $toType): array
{
    $sets = sfa_type_rule($toType) === 'FR' ? sfa_fr_sets() : sfa_wa_sets();

    return $sets['rules'][$toType] ?? [];
}

/** d_SubRule (the index the core form expects) of a sub-rule of a type, or 0. */
function sfa_subrule_index(int $toType, string $subRule): int
{
    foreach (sfa_type_rules($toType) as $key => $code) {
        if ($code === $subRule) {
            return $key + 1;
        }
    }

    return 0;
}

/** Splits the rows of a Markdown table, escaped pipes `\|` included. */
function sfa_md_rows(array $lines): array
{
    $rows = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] !== '|') {
            continue;
        }
        if (preg_match('/^\|[\s:|-]+\|?$/', $line)) {   // separator row ---|---
            continue;
        }
        $line  = str_replace('\\|', "\x01", $line);     // keeps the escaped pipes
        $cells = array_map(function ($c) {
            return trim(str_replace("\x01", '|', $c));
        }, explode('|', trim($line, '|')));
        $rows[] = $cells;
    }

    return $rows;
}

/**
 * Path of the mapping file. Shipped IN the module (not at the root of the project) and listed in
 * version.json files[]: a module update (admin/update.php) brings it again from GitHub on every
 * server, so a correction pushed to the repository reaches them all, with no copy by hand.
 */
function sfa_mapping_file_path(): string
{
    return __DIR__ . '/MAPPING_TYPES_COMPETITION.md';
}

/** Sections of the mapping file (by ## / ### heading). */
function sfa_mapping_sections(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $file = sfa_mapping_file_path();
    $cache = [];
    if (!is_readable($file)) {
        return $cache;
    }

    $cur = '';
    foreach (preg_split('/\R/', file_get_contents($file)) as $line) {
        if (preg_match('/^#{2,3}\s+(.*)$/', $line, $m)) {
            $cur = sfa_normalize($m[1]);
            $cache[$cur] = [];
        } elseif ($cur !== '') {
            $cache[$cur][] = $line;
        }
    }

    return $cache;
}

/** Extranet disciplines: [normalised label => discipline code]. */
function sfa_disciplines(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'DISCIPLINE') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $code = sfa_backtick($r[0] ?? '');
            $lib  = sfa_normalize($r[1] ?? '');
            if ($code !== '' && $lib !== '' && $code !== 'CODE') {
                $out[$lib] = $code;
            }
        }
        break;
    }

    return $out;
}

/** Rows of the mapping table §3: disc, format, champ, toType, sub. */
function sfa_base_rows(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'TABLEAU DE CORRESPONDANCE') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $disc = sfa_backtick($r[0] ?? '');
            if ($disc === '') {
                continue;   // heading, "add rows" line…
            }
            $out[] = [
                'disc'   => $disc,
                'fmt'    => sfa_normalize($r[1] ?? ''),
                'champ'  => sfa_backtick($r[2] ?? ''),
                'toType' => ctype_digit($r[3] ?? '') ? (int) $r[3] : 0,
                'sub'    => sfa_backtick($r[4] ?? ''),
            ];
        }
        break;
    }

    return $out;
}

/** Refining rules §3bis: [toType => [ ['re'=>regex, 'sub'=>SetFRxxx], ... ]]. */
function sfa_refine_rules(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (!preg_match('/^TYPE\s+(\d+)/', $title, $m)) {
            continue;
        }
        $toType = (int) $m[1];
        foreach (sfa_md_rows($lines) as $r) {
            $re  = sfa_backtick($r[1] ?? '');
            $sub = sfa_backtick($r[2] ?? '');
            if ($re !== '' && $sub !== '') {
                $out[$toType][] = ['re' => $re, 'sub' => $sub];
            }
        }
    }

    return $out;
}

/**
 * Offers an ianseo type for an extranet event.
 *
 * @param string $disciplineText the event page's discipline text (e.g. « Tir 3D — 1 X 24 CIBLES »)
 * @param string $formatText     format / characteristics label
 * @param string $typeEpreuve    event type (individual / team / championship…)
 * @param string $name           event name (for the regex refining)
 * @param bool   $valideParaTag  the event carries the « Valide + Para » tag: para sub-rule
 * @return array ['creatable'=>bool,'toType'=>int,'sub'=>string,'subIdx'=>int,'why'=>string]
 */
function sfa_propose(string $disciplineText, string $formatText, string $typeEpreuve, string $name, bool $valideParaTag = false): array
{
    $none = ['creatable' => false, 'toType' => 0, 'sub' => '', 'subIdx' => 0, 'why' => ''];

    // 1) Extranet discipline to code, by the longest label found in the text.
    $normDisc = sfa_normalize($disciplineText);
    $disc = '';
    $best = 0;
    foreach (sfa_disciplines() as $lib => $code) {
        if ($lib !== '' && strpos($normDisc, $lib) !== false && mb_strlen($lib) > $best) {
            $disc = $code;
            $best = mb_strlen($lib);
        }
    }
    if ($disc === '') {
        $why = is_readable(sfa_mapping_file_path())
            ? sfa_text('MapNoDisc')
            : sfa_text('MapNoFile', sfa_mapping_file_path());

        return $none + ['why' => $why];
    }

    // 2) Best row of §3 for this discipline (format + individual / team).
    $normFmt  = sfa_normalize($formatText . ' ' . $disciplineText);
    $isTeam   = strpos(sfa_normalize($typeEpreuve), 'EQUIPE') !== false;
    $row      = null;
    $rowScore = PHP_INT_MIN;
    foreach (sfa_base_rows() as $cand) {
        if ($cand['disc'] !== $disc) {
            continue;
        }
        $score = 0;
        if ($cand['fmt'] !== '' && strpos($normFmt, $cand['fmt']) !== false) {
            $score += mb_strlen($cand['fmt']);
        }
        $champTeam = ($cand['champ'] !== '' && $cand['champ'][0] === 'E');
        if ($champTeam === $isTeam) {
            $score += 5;
        } else {
            $score -= 50;   // a team row never goes to an individual event, nor the reverse
        }
        if ($score > $rowScore) {
            $rowScore = $score;
            $row = $cand;
        }
    }

    if ($row === null || $row['toType'] === 0) {
        return $none + ['why' => sfa_text('MapNoType')];
    }

    $toType = $row['toType'];
    $sub    = $row['sub'];

    // 3) Refining §3bis by the event name.
    foreach (sfa_refine_rules()[$toType] ?? [] as $rule) {
        if (@preg_match('/' . str_replace('/', '\/', $rule['re']) . '/iu', sfa_normalize($name))) {
            $sub = $rule['sub'];
            break;
        }
    }

    // 4) « Valide + Para » tag: the para sub-rule of the type (able-bodied and para together).
    // Such a competition is made as ONE ianseo competition with this rule.
    if ($valideParaTag) {
        $paraByType = [3 => 'SetFRTAE-Para', 6 => 'SetFrSelectifPara',
                       7 => 'SetFrSelectifPara', 8 => 'SetFrSelectifPara'];
        if (isset($paraByType[$toType]) && sfa_subrule_index($toType, $paraByType[$toType]) > 0) {
            $sub = $paraByType[$toType];
        }
    }

    $subIdx = $sub !== '' ? sfa_subrule_index($toType, $sub) : 0;

    return [
        'creatable' => true,
        'toType'    => $toType,
        'sub'       => $sub,
        'subIdx'    => $subIdx,
        'why'       => '',
    ];
}

/**
 * Discipline family per ToType, read in the « Famille » column of §2 (the ToType section).
 * Returns [ToType => 'TAE'|'18m'|'Campagne'|'3D'|'Beursault'|...].
 */
function sfa_session_families(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'TYPES DE COMPETITION') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $toType = sfa_backtick($r[0] ?? '');
            $fam    = sfa_backtick($r[3] ?? '');
            if (ctype_digit($toType) && $fam !== '') {
                $out[(int) $toType] = $fam;
            }
        }
        break;
    }

    return $out;
}

/**
 * Limits of the archers per target / group (§5.A), per discipline family.
 * Returns [family => ['min'=>int,'max'=>int,'default'=>int,'fixed'=>bool]].
 * `fixed` (min===max) marks a field shown greyed, with no choice (e.g. Beursault).
 */
function sfa_rythme_bounds(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'ARCHERS PAR CIBLE') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $fam = sfa_backtick($r[0] ?? '');
            if ($fam === '' || !ctype_digit($r[1] ?? '') || !ctype_digit($r[2] ?? '') || !ctype_digit($r[3] ?? '')) {
                continue;
            }
            $min = (int) $r[1];
            $max = (int) $r[2];
            $out[$fam] = ['min' => $min, 'max' => $max, 'default' => (int) $r[3], 'fixed' => $min === $max];
        }
        break;
    }

    return $out;
}

/**
 * Number of targets / groups allowed (§5.B), per discipline family.
 * Returns [family => ['mode'=>'stepper','default'=>int,'title'=>string,'unit'=>string]]
 *      or [family => ['mode'=>'toggle','off'=>int,'on'=>int,'title'=>…,'unit'=>…]].
 * 'title' = column title (targets or groups allowed), 'unit' = the unit in the singular, for the
 * "archers per target" or "archers per group" label.
 */
function sfa_pelotons_config(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'PELOTONS AUTORISES') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $fam  = sfa_backtick($r[0] ?? '');
            $mode = sfa_normalize($r[1] ?? '');
            if ($fam === '' || $mode === '') {
                continue;
            }
            $labels = [
                'title' => sfa_backtick($r[5] ?? '') ?: sfa_text('MapTargets'),
                'unit'  => sfa_backtick($r[6] ?? '') ?: sfa_text('MapTarget'),
            ];
            if (strpos($mode, 'STEPPER') !== false) {
                $out[$fam] = $labels + ['mode' => 'stepper',
                    'default' => ctype_digit($r[2] ?? '') ? (int) $r[2] : 24];
            } elseif (strpos($mode, 'TOGGLE') !== false) {
                $out[$fam] = $labels + [
                    'mode' => 'toggle',
                    'off'  => ctype_digit($r[3] ?? '') ? (int) $r[3] : 0,
                    'on'   => ctype_digit($r[4] ?? '') ? (int) $r[4] : 0,
                ];
            }
        }
        break;
    }

    return $out;
}

/**
 * Shooting rotation label (§5.D), for the schedule comment of a session.
 * Returns [family => [archers => 'AB-CD']], family '*' standing for every discipline.
 */
function sfa_rythme_labels(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'LIBELLE DU RYTHME') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $fam = sfa_backtick($r[0] ?? '');
            $lib = sfa_backtick($r[2] ?? '');
            if ($fam !== '' && $lib !== '' && ctype_digit($r[1] ?? '')) {
                $out[$fam][(int) $r[1]] = $lib;
            }
        }
        break;
    }

    return $out;
}

/**
 * Rotation label of a family and a number of archers per target: the family's row wins over the
 * generic '*' row. '' when unknown: the caller then leaves the mention out instead of inventing one.
 */
function sfa_rythme_label(string $family, int $archers): string
{
    $all = sfa_rythme_labels();

    return $all[$family][$archers] ?? $all['*'][$archers] ?? '';
}

/**
 * Known session lengths (§5.C), per family and number of archers per target.
 * Returns [family => [archers => minutes]]. Incomplete on purpose: a missing pair leaves the
 * length field free in the form, with no guessed value.
 */
function sfa_session_durations(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'DUREE DU DEPART') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $fam = sfa_backtick($r[0] ?? '');
            if ($fam === '' || !ctype_digit($r[1] ?? '') || !ctype_digit($r[2] ?? '')) {
                continue;
            }
            $out[$fam][(int) $r[1]] = (int) $r[2];
        }
        break;
    }

    return $out;
}

/**
 * Additional per-session questions (§5.E), by discipline family: one checkbox each, asked from the
 * given session order on, whose mention goes into the session comment.
 * Returns [family => [['key'=>, 'label'=>, 'on'=>, 'off'=>, 'from'=>int], …]].
 */
function sfa_session_options(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'QUESTIONS SUPPLEMENTAIRES') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $fam   = sfa_backtick($r[0] ?? '');
            $key   = sfa_backtick($r[1] ?? '');
            $label = trim($r[2] ?? '');
            if ($fam === '' || $label === '' || !preg_match('/^[A-Za-z0-9_]+$/', $key)) {
                continue;
            }
            $out[$fam][] = [
                'key'   => $key,
                'label' => $label,
                'on'    => trim($r[3] ?? ''),
                'off'   => trim($r[4] ?? ''),
                'from'  => max(1, (int) ($r[5] ?? 1)),
            ];
        }
        break;
    }

    return $out;
}

/**
 * Extranet disciplines as its search form offers them (§1), in file order:
 * [['value'=>code, 'label'=>…], …] — a list, not a map: numeric codes (« 1 », « 3 ») would be
 * reordered by JavaScript. Fallback of the discipline filter until the extranet page has been read.
 */
function sfa_discipline_options(): array
{
    $out = [];
    foreach (sfa_mapping_sections() as $title => $lines) {
        if (strpos($title, 'DISCIPLINE') === false) {
            continue;
        }
        foreach (sfa_md_rows($lines) as $r) {
            $code  = sfa_backtick($r[0] ?? '');
            $label = trim($r[1] ?? '');
            if ($code !== '' && $label !== '') {
                $out[] = ['value' => $code, 'label' => $label];
            }
        }
        break;
    }

    return $out;
}
