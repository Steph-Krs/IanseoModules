<?php
/**
 * What the readers (lib/txt.php, lib/resultarc.php) hand over, whatever the file it came from.
 *
 * A competition:
 *   disc       letter of the discipline (S, T, C, 3, B), the para ones brought back to theirs
 *   para       bool, archers of the para variant present
 *   level      column 2 of the file (S selective, N national…)
 *   date, to   Y-m-d
 *   venue, name, organiser (7 characters or '')
 *   soft       software that wrote the file, as shown to the user
 *   rows       archers, see ifa_row()
 *   chief, judges  licences
 *   flags      bool, the tie-break column of the matches is a winner mark (1 / 0), not arrows
 *   notes      [language key => value], shown on the review card
 *
 * Matches are numbered as the columns of the file: 0 = 1/32, 1 = 1/16, 2 = 1/8, 3 = 1/4, 4 = 1/2,
 * 5 = bronze, 6 = gold.
 */

/** Discipline of the file => [discipline kept, para]. F and E are the outdoor letters used before 2019. */
const IFA_DISCIPLINES = ['S' => ['S', false], 'I' => ['S', true], 'T' => ['T', false], 'H' => ['T', true], 'F' => ['T', false],
    'E' => ['T', false], 'C' => ['C', false], '3' => ['3', false], 'B' => ['B', false]];

/** Categories used before the 2019 season => today's. */
const IFA_OLD_AGES = ['P' => 'U11', 'B' => 'U13', 'M' => 'U15', 'C' => 'U18', 'J' => 'U21', 'S' => 'S1', 'V' => 'S2', 'SV' => 'S3'];

/** Age categories, youngest first. */
const IFA_AGES = ['U11', 'U13', 'U15', 'U18', 'U21', 'S1', 'S2', 'S3'];

/** Para class of the file => bow styles of the French rules, the bow of the line being added when there is one. */
const IFA_PARA = ['OP' => 'OP*', 'FED' => 'FE*', 'CHA' => 'CH*', 'CRI' => 'CR*', 'HVL' => 'HL*', 'W1' => 'W1', 'HV1' => 'HV1', 'HV2' => 'HV2',
    'SU1' => 'SU1', 'SU2' => 'SU2'];

/** Rank written for an archer outside the ranking (second shot…). */
const IFA_OUT = 9000;

/** Most archers of one file: three times the largest competition met. */
const IFA_MAX_ROWS = 6000;

/**
 * Highest number a competition can give, well above the real ones (1 254 points in a round, 150 in a
 * match): beyond, the file is damaged, or its columns are not where they should be.
 */
const IFA_HIGHEST = ['score' => 3000, 'golds' => 500, 'xnines' => 500, 'honours' => 100, 'dist' => 200, 'face' => 250, 'target' => 999];

/** An archer of a competition, every field present. */
function ifa_row() {
    return ['lic' => '', 'last' => '', 'first' => '', 'age' => '', 'cls' => '', 'sex' => 'H', 'bow' => '', 'club' => '', 'clubcode' => '',
        'score' => 0, 'golds' => 0, 'xnines' => 0, 'honours' => 0, 'dist' => 0, 'face' => 0, 'rank' => 0, 'd' => [0, 0, 0, 0], 'duels' => [],
        'final' => 0, 'shot' => 1, 'session' => 1, 'target' => 0, 'letter' => '', 'out' => false, 'real' => '', 'part' => 0];
}

/** Whole number of a field, 0 when it is not one. */
function ifa_int($s) {
    return preg_match('/^\d{1,9}$/', (string)$s) ? intval($s) : 0;
}

/**
 * A number of the line that no competition can give, '' when they all make sense.
 *
 * @param array $r From ifa_row().
 * @return string
 */
function ifa_row_bad($r) {
    foreach (IFA_HIGHEST as $k => $max) if ($r[$k] > $max) return (string)$r[$k];
    foreach ($r['d'] as $v) if ($v > IFA_HIGHEST['score']) return (string)$v;
    foreach ($r['duels'] as $d) if ($d['s'] > 1000) return (string)$d['s'];
    return '';
}

/**
 * Text as ianseo can keep and show it: no control character, no tag, and none of the characters on
 * four bytes, which its connection to the database turns into question marks.
 */
function ifa_clean($s) {
    return (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F<>]|[\x{10000}-\x{10FFFF}]/u', '', $s);
}

/** Text for a column of 255 bytes (TINYTEXT): 200 accented letters may take more. */
function ifa_cut($s) {
    return mb_strcut(ifa_clean($s), 0, 255);
}

/** Text of a file, in UTF-8: Result'Arc writes Windows-1252, ianseo UTF-8. */
function ifa_utf8($s) {
    if (strncmp($s, "\xEF\xBB\xBF", 3) === 0) $s = substr($s, 3); // bytes: the byte order mark
    if (!mb_check_encoding($s, 'UTF-8')) return ifa_clean(mb_convert_encoding($s, 'UTF-8', 'Windows-1252'));
    // A file saved again on a Mac has its accents turned into control characters: Mac OS Roman 80 to 9F, in Unicode.
    $mac = explode(' ', 'C4 C5 C7 C9 D1 D6 DC E1 E0 E2 E4 E3 E5 E7 E9 E8 EA EB ED EC EE EF F1 F3 F2 F4 F6 F5 FA F9 FB FC');
    return ifa_clean(preg_replace_callback('/[\x{80}-\x{9F}]/u', function ($m) use ($mac) {
        return mb_chr(hexdec($mac[mb_ord($m[0]) - 128]));
    }, $s));
}

/** Text to compare: no accent, no case, no punctuation. */
function ifa_plain($s) {
    $s = mb_strtolower(strtr($s, ['É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'À' => 'a', 'Â' => 'a', 'à' => 'a', 'â' => 'a',
        'Î' => 'i', 'Ï' => 'i', 'î' => 'i', 'ï' => 'i', 'Ô' => 'o', 'ô' => 'o', 'Û' => 'u', 'Ù' => 'u', 'û' => 'u', 'ù' => 'u', 'Ç' => 'c', 'ç' => 'c']));
    return trim(preg_replace(['/[^a-z0-9]+/', '/\bst(e?)\b/'], [' ', 'saint$1'], $s));
}

/** Club or organiser number on 7 characters: a leading zero is sometimes lost. Never more than ianseo keeps (10). */
function ifa_club_code($s) {
    $s = strtoupper(trim($s)); // bytes: ASCII code
    return preg_match('/^\d{5,6}$/', $s) ? str_pad($s, 7, '0', STR_PAD_LEFT) : mb_substr($s, 0, 10); // bytes: digits only
}

/**
 * Mark the lines outside the ranking: a second shot, or the places 99999 of the file.
 *
 * @param array $rows
 */
function ifa_mark_out(&$rows) {
    $first = [];
    foreach ($rows as $r) {
        if (ifa_foreign($r['lic'])) continue;
        $k = $r['lic'] . '|' . $r['bow'] . '|' . $r['cls'];
        $first[$k] = min($first[$k] ?? 99, $r['shot']);
    }
    foreach ($rows as &$r) {
        $k = $r['lic'] . '|' . $r['bow'] . '|' . $r['cls'];
        $r['out'] = $r['rank'] >= IFA_OUT || $r['cls'] === 'D' || (isset($first[$k]) && $r['shot'] > $first[$k]);
    }
    unset($r);
}

/** Is it the number written for an archer who is not a French member? */
function ifa_foreign($lic) {
    return $lic === '' || preg_match('/^(9{6}|0+)$/', $lic) === 1;
}

/** Shooting category of a line, for the rankings and the matches: class, sex, bow, and distance and face on targets. */
function ifa_cat($disc, $r) {
    return $r['cls'] . '|' . $r['sex'] . '|' . $r['bow'] . '|' . ($disc === 'T' || $disc === 'S' ? $r['dist'] . '/' . $r['face'] : '');
}

/** Short label of a category, as the archers read it: S1HCL. */
function ifa_cat_label($cat) {
    $p = explode('|', $cat);
    return $p[0] . $p[1] . $p[2];
}
