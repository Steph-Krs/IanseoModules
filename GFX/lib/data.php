<?php
/**
 * What the pictures show, read from ianseo.
 *
 * Matches, brackets and rankings come from the core's Rank classes (Obj_RankFactory: GridInd,
 * GridTeam, Robin, Abs, AbsTeam, FinalInd, FinalTeam), the same objects the core's own JSON
 * interface and printouts use, so a rule change in ianseo reaches the screen without a line
 * changed here. Plain queries are kept for what is a listing, not a ranking: the matches the
 * operator can choose from, an archer's card, the fingerprints.
 *
 * A fingerprint is a short string that changes whenever what a picture shows may have
 * changed — the arrows of a match, the last update of a bracket. The output pages poll every
 * second; the fingerprint is what lets the server answer "nothing new" with one indexed read
 * instead of rebuilding a match each time.
 *
 * Everything returned is plain data. Names are formatted and phases named here, in the
 * language chosen for the pictures; how it looks is the output page's business.
 */

require_once HTDOCS . '/Common/Lib/Obj_RankFactory.php';
require_once HTDOCS . '/Common/Lib/ArrTargets.inc.php';
require_once HTDOCS . '/Common/Lib/Fun_Phases.inc.php';
require_once HTDOCS . '/Common/Lib/CommonLib.php';
require_once __DIR__ . '/fp.php';

/* ------------------------------------------------------------------ */
/* Small helpers                                                      */
/* ------------------------------------------------------------------ */

/**
 * A string shown on air, in the language of the pictures.
 *
 * @param string $key Key without its "Air" prefix.
 * @param string $lang
 * @param mixed $a
 * @return string
 */
function gfx_air($key, $lang, $a = null) {
    $all = gfx_lang_all($lang);
    $s = $all['Air' . $key] ?? $key;
    if ($a === null) return $s;
    return str_replace('{$a}', (string)$a, $s);
}

/**
 * The competition, as the pictures need it.
 *
 * @param int $t
 * @return array
 */
function gfx_tour($t) {
    static $cache = [];
    $t = (int)$t;
    if (isset($cache[$t])) return $cache[$t];
    $r = safe_fetch(safe_r_sql("SELECT ToCode, ToName, ToNameShort, ToWhere, ToVenue, ToWhenFrom, ToWhenTo
        FROM Tournament WHERE ToId={$t}"));
    return $cache[$t] = [
        'code'  => $r ? (string)$r->ToCode : '',
        'name'  => $r ? (string)$r->ToName : '',
        'short' => $r ? (string)$r->ToNameShort : '',
        'where' => $r ? (string)$r->ToWhere : '',
        'venue' => $r ? (string)$r->ToVenue : '',
        'from'  => $r ? (string)$r->ToWhenFrom : '',
        'to'    => $r ? (string)$r->ToWhenTo : '',
    ];
}

/**
 * Link to a picture the core already wrote in TV/Photos when the competition was opened:
 * club logos or flags ("Fl", by country code), archers' photos ("En", by EnId), the
 * competition's logos ("ToLeft", "ToRight").
 *
 * @param int $t
 * @param string $kind
 * @param string $id Empty for the competition's logos.
 * @return string URL, or '' when the picture does not exist.
 */
function gfx_pic($t, $kind, $id = '') {
    global $CFG;
    static $seen = [];
    $code = preg_replace('/[^a-z0-9_.-]/i', '', gfx_tour($t)['code']);
    $base = 'TV/Photos/' . $code . '-' . $kind . ($id !== '' ? '-' . preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$id) : '');
    if (isset($seen[$base])) return $seen[$base];
    foreach (['.jpg', '.png'] as $ext) {
        $file = $CFG->DOCUMENT_PATH . $base . $ext;
        if (is_file($file)) return $seen[$base] = $CFG->ROOT_DIR . $base . $ext . '?' . filemtime($file);
    }
    if ($kind === 'Fl') {
        $svg = 'TV/Photos/' . $code . '-FlSvg-' . preg_replace('/[^A-Za-z0-9_.-]/', '', (string)$id) . '.svg';
        if (is_file($CFG->DOCUMENT_PATH . $svg)) return $seen[$base] = $CFG->ROOT_DIR . $svg;
    }
    return $seen[$base] = '';
}

/**
 * A person's name in the format chosen for the pictures.
 *
 * In ianseo, EnFirstName is the FAMILY name and EnName the given name.
 *
 * @param string $family
 * @param string $given
 * @param string $fmt FG "DUPONT Marie", GF "Marie DUPONT", IF "M. DUPONT".
 * @return array full, family (upper case), given.
 */
function gfx_person($family, $given, $fmt) {
    $f = mb_strtoupper(trim((string)$family));
    $g = trim((string)$given);
    if ($fmt === 'GF') {
        $full = trim($g . ' ' . $f);
    } elseif ($fmt === 'IF') {
        $full = trim(($g !== '' ? mb_substr($g, 0, 1) . '. ' : '') . $f);
    } else {
        $full = trim($f . ' ' . $g);
    }
    return ['full' => $full, 'family' => $f, 'given' => $g];
}

/**
 * One arrow of an ianseo arrow string, as shown and as counted.
 *
 * @param string $c One letter of the string.
 * @return array|null ['v' => "X", 'n' => 10], or null when the arrow is not shot yet.
 */
function gfx_arrow($c) {
    global $LetterPoint;
    if ($c === '' || $c === ' ') return null;
    // bytes: arrow letters are ASCII by construction.
    $u = strtoupper($c);
    if (!isset($LetterPoint[$u])) return null;
    return ['v' => (string)$LetterPoint[$u]['P'], 'n' => (int)$LetterPoint[$u]['N']];
}

/**
 * Decode a slice of an arrow string.
 *
 * @param string $str
 * @param int $from
 * @param int $count
 * @return array List of gfx_arrow() results, null for arrows not shot.
 */
function gfx_arrows($str, $from, $count) {
    $out = [];
    for ($i = 0; $i < $count; $i++) {
        // bytes: one ASCII letter per arrow.
        $out[] = gfx_arrow(substr((string)$str, $from + $i, 1));
    }
    return $out;
}

/**
 * Name of a phase of a bracket, on air.
 *
 * @param int $phase 0 gold, 1 bronze, 2 semi-finals, 4 quarter-finals, 8, 16…
 * @param string $lang
 * @return string
 */
function gfx_phase_label($phase, $lang) {
    $phase = (int)$phase;
    if ($phase === 0) return gfx_air('PhaseGold', $lang);
    if ($phase === 1) return gfx_air('PhaseBronze', $lang);
    if ($phase === 2) return gfx_air('PhaseSemi', $lang);
    if ($phase === 4) return gfx_air('PhaseQuarter', $lang);
    return gfx_air('PhaseN', $lang, $phase);
}

/* ------------------------------------------------------------------ */
/* Matches                                                            */
/* ------------------------------------------------------------------ */

/**
 * One side of a match, from a Grid or Robin item of the core.
 *
 * @param array $i The item.
 * @param bool $opp Right side (keys prefixed "opp") or left side.
 * @param int $team
 * @param array $members Team members, already formatted.
 * @param int $t
 * @param array $par ends, arrows, so.
 * @param array $theme
 * @return array
 */
function gfx_side(array $i, $opp, $team, array $members, $t, array $par, array $theme) {
    // bytes: the keys of the core's items are ASCII identifiers.
    $g = function ($key, $def = '') use ($i, $opp) {
        $k = $opp ? 'opp' . ucfirst($key) : $key;
        return $i[$k] ?? $def;
    };
    $code = (string)$g('countryCode');
    if ($team) {
        $name = ['full' => (string)$g('countryName'), 'family' => (string)$g('countryName'), 'given' => ''];
        $id = (int)$g('teamId', 0);
        $photo = '';
    } else {
        $name = gfx_person($g('familyName'), $g('givenName'), $theme['nameFmt']);
        $id = (int)($opp ? ($i['oppId'] ?? $i['oppItemId'] ?? 0) : ($i['id'] ?? $i['itemId'] ?? 0));
        $photo = $theme['photos'] && $id ? gfx_pic($t, 'En', $id) : '';
    }

    $str  = (string)$g('arrowstring');
    $pts  = explode('|', (string)$g('setPoints'));
    $sets = explode('|', (string)$g('setPointsByEnd'));
    $ends = [];
    for ($e = 0; $e < $par['ends']; $e++) {
        $a = gfx_arrows($str, $e * $par['arrows'], $par['arrows']);
        $shot = 0;
        $sum = 0;
        foreach ($a as $x) {
            if ($x) { $shot++; $sum += $x['n']; }
        }
        $ends[] = [
            'a'    => $a,
            'shot' => $shot,
            't'    => $shot ? (isset($pts[$e]) && $pts[$e] !== '' ? (int)$pts[$e] : $sum) : null,
            's'    => $shot && isset($sets[$e]) && $sets[$e] !== '' ? (int)$sets[$e] : null,
        ];
    }
    $tb = (string)$g('tiebreak');
    // bytes: one ASCII letter per arrow.
    $so = gfx_arrows($tb, 0, strlen(rtrim($tb)));

    return [
        'id'        => $id,
        'sub'       => (int)$g('subTeam', 0),
        'name'      => $name['full'],
        'family'    => $name['family'],
        'given'     => $name['given'],
        'club'      => $team ? '' : (string)$g('countryName'),
        'code'      => $code,
        'flag'      => $theme['flags'] && $code !== '' ? gfx_pic($t, 'Fl', $code) : '',
        'photo'     => $photo,
        'target'    => ltrim((string)$g('target'), '0'),
        'qualRank'  => (string)$g('qualRank'),
        'qualScore' => (string)$g('qualScore'),
        'score'     => (int)$g('score', 0),
        'sets'      => (int)$g('setScore', 0),
        'ends'      => $ends,
        'so'        => $so,
        'closest'   => !empty($g('closest')) || !empty($g('tbClosest')),
        'winner'    => !empty($g('winner')),
        'irm'       => (string)$g('irmText'),
        'first'     => (int)$g('shootFirst', 0),
        'confirmed' => !empty($g('scoreConfirmed')),
        // The scorer validated the end of this side (spotting); back to 0 with the next arrow.
        'endOk'     => (int)$g('status', 0) === 3,
        'members'   => $members,
    ];
}

/**
 * Everything a picture can show about a match, from either side.
 *
 * @param array $item Core item.
 * @param array $base team, event, eventName, phase, phaseLabel, mode, par.
 * @param array $membersL
 * @param array $membersR
 * @param int $t
 * @param array $theme
 * @return array
 */
function gfx_match_norm(array $item, array $base, array $membersL, array $membersR, $t, array $theme) {
    $par = $base['par'];
    $L = gfx_side($item, false, $base['team'], $membersL, $t, $par, $theme);
    $R = gfx_side($item, true, $base['team'], $membersR, $t, $par, $theme);

    $cur = -1;
    for ($e = 0; $e < $par['ends']; $e++) {
        if ($L['ends'][$e]['shot'] || $R['ends'][$e]['shot']) $cur = $e;
    }
    $inSO = count($L['so']) > 0 || count($R['so']) > 0;
    $done = $L['winner'] || $R['winner'];
    $started = $cur >= 0 || $inSO;
    $endDone = $cur >= 0
        && $L['ends'][$cur]['shot'] >= $par['arrows'] && $R['ends'][$cur]['shot'] >= $par['arrows'];

    if (!$done) {
        $L['toWin'] = gfx_to_win($L, $R, $base['mode'], $par, (array)($base['vals'] ?? []), $cur, $inSO);
        $R['toWin'] = gfx_to_win($R, $L, $base['mode'], $par, (array)($base['vals'] ?? []), $cur, $inSO);
    }

    $when = '';
    if (!empty($item['scheduledTime'])) $when = mb_substr((string)$item['scheduledTime'], 0, 5);

    return [
        'team'       => $base['team'],
        'event'      => $base['event'],
        'eventName'  => $base['eventName'],
        'phase'      => $base['phase'],
        'phaseLabel' => $base['phaseLabel'],
        'mode'       => $base['mode'],
        'ends'       => $par['ends'],
        'arrows'     => $par['arrows'],
        'soArrows'   => $par['so'],
        'live'       => !empty($item['liveFlag']),
        'cur'        => $cur,
        'endDone'    => $endDone,
        'inSO'       => $inSO,
        'status'     => $done ? 'done' : ($started ? 'live' : 'pending'),
        // The result made official by the scorer: the winner badge loses its "unofficial".
        'confirmed'  => $L['confirmed'] && $R['confirmed'],
        'when'       => $when,
        'L'          => $L,
        'R'          => $R,
    ];
}

/**
 * What the last arrow of one side must score to win the match: the same rule as the core's
 * match summary (Api/JSON/MatchSummary.php), which keeps it to itself.
 *
 * Only for the arrow that can decide the match: this side has one arrow left in the end (in the
 * shoot-off), the other side has shot all of its arrows, and winning the end wins the match (set
 * system), or it is the last end (cumulative). A draw is enough when it brings the points to
 * win. The value is rounded up to a zone of the target face; a value above the best zone cannot
 * be scored, and a value any hit gives becomes "hit". The rule follows the event: set or
 * cumulative, ends, arrows, shoot-off arrows and target face.
 *
 * @param array $me gfx_side() of this side.
 * @param array $op gfx_side() of the other side.
 * @param string $mode S (sets) or C (cumulative).
 * @param array $par ends, arrows, so.
 * @param array $vals Values of the zones of the target face.
 * @param int $cur Index of the end being shot.
 * @param bool $inSO
 * @return string A value, "hit", or '' when this arrow cannot decide the match.
 */
function gfx_to_win(array $me, array $op, $mode, array $par, array $vals, $cur, $inSO) {
    $zones = array_values(array_unique(array_filter(array_map('intval', $vals), function ($v) { return $v > 0; })));
    sort($zones);
    if (!$zones) return '';
    $sum = function (array $list) {
        $s = 0;
        foreach ($list as $a) if ($a) $s += $a['n'];
        return $s;
    };
    if ($inSO) {
        $n = max(1, (int)$par['so']);
        $mine = count($me['so']);
        $theirs = count($op['so']);
        // The round being shot, and this side's last arrow of it.
        $round = intdiv(max($mine, $theirs) - 1, $n);
        if ($mine !== $round * $n + $n - 1 || $theirs < $round * $n + $n) return '';
        $need = $sum(array_slice($op['so'], $round * $n, $n)) - $sum(array_slice($me['so'], $round * $n, $n)) + 1;
    } else {
        if ($cur < 0) return '';
        $mine = $me['ends'][$cur]['shot'];
        if ($mine !== $par['arrows'] - 1 || $op['ends'][$cur]['shot'] < $par['arrows']) return '';
        $gap = $sum($op['ends'][$cur]['a']) - $sum($me['ends'][$cur]['a']);
        if ($mode === 'S') {
            // Set points of the ends both sides finished before this one.
            $points = 0;
            for ($e = 0; $e < $cur; $e++) $points += (int)$me['ends'][$e]['s'];
            $win = $par['ends'] + 1;
            if ($points + 1 >= $win) $need = $gap;
            elseif ($points + 2 >= $win) $need = $gap + 1;
            else return '';
        } else {
            if ($cur !== $par['ends'] - 1) return '';
            $total = 0;
            $theirs = 0;
            foreach ($me['ends'] as $x) $total += $sum($x['a']);
            foreach ($op['ends'] as $x) $theirs += $sum($x['a']);
            $need = $theirs - $total + 1;
        }
    }
    if ($need <= 0 || $need > end($zones)) return '';
    if ($need <= $zones[0]) return 'hit';
    foreach ($zones as $z) {
        if ($z >= $need) return (string)$z;
    }
    return '';
}

/**
 * Format the members of a team for the pictures.
 *
 * @param array $list Core athletes, any of the key spellings the classes use.
 * @param string $fmt
 * @return string[]
 */
function gfx_members(array $list, $fmt) {
    $out = [];
    foreach ($list as $a) {
        $fam = $a['familyName'] ?? $a['familyname'] ?? '';
        $giv = $a['givenName'] ?? $a['givenname'] ?? '';
        $out[] = gfx_person($fam, $giv, $fmt)['full'];
    }
    return $out;
}

/**
 * A match of a bracket or of a round robin, ready for the pictures.
 *
 * @param int $t
 * @param array|null $ref
 * @param array $theme
 * @return array|null
 */
function gfx_match($t, $ref, array $theme) {
    if (!$ref) return null;
    $lang = $theme['lang'];
    if ($ref['m'] > 256) return gfx_match_robin($t, $ref, $theme);

    $rank = Obj_RankFactory::create($ref['t'] ? 'GridTeam' : 'GridInd',
        ['tournament' => (int)$t, 'events' => $ref['e'], 'matchno' => $ref['m']]);
    if (!$rank) return null;
    $rank->read();
    $d = $rank->getData();
    foreach ($d['sections'] ?? [] as $ev => $sec) {
        foreach ($sec['phases'] ?? [] as $ph => $phase) {
            foreach ($phase['items'] ?? [] as $item) {
                $o = getEventArrowsParams($ev, $ph, $ref['t'], (int)$t);
                $par = ['ends' => (int)$o->ends, 'arrows' => (int)$o->arrows, 'so' => (int)$o->so];
                $mL = $mR = [];
                if ($ref['t']) {
                    $mL = gfx_members($sec['athletes'][$item['teamId'] ?? 0][$item['subTeam'] ?? 0] ?? [], $theme['nameFmt']);
                    $mR = gfx_members($sec['athletes'][$item['oppTeamId'] ?? 0][$item['oppSubTeam'] ?? 0] ?? [], $theme['nameFmt']);
                }
                return gfx_match_norm($item, [
                    'team'       => $ref['t'],
                    'event'      => (string)$ev,
                    'eventName'  => (string)($sec['meta']['eventName'] ?? $ev),
                    'phase'      => (int)$ph,
                    'phaseLabel' => gfx_phase_label($ph, $lang),
                    'mode'       => ($sec['meta']['matchMode'] ?? 0) == 1 ? 'S' : 'C',
                    'par'        => $par,
                    'vals'       => (array)($sec['meta']['targetTypeValues'] ?? []),
                ], $mL, $mR, $t, $theme);
            }
        }
    }
    return null;
}

/**
 * Members of a team in a round robin: the Robin class does not carry them.
 *
 * @param int $t
 * @param string $event
 * @param int $team Countries.CoId
 * @param int $sub
 * @param string $fmt
 * @return string[]
 */
function gfx_rr_members($t, $event, $team, $sub, $fmt) {
    $out = [];
    $q = safe_r_sql("SELECT EnFirstName, EnName FROM TeamFinComponent
        INNER JOIN Entries ON EnId=TfcId
        WHERE TfcTournament=" . (int)$t . " AND TfcEvent=" . StrSafe_DB($event)
        . " AND TfcCoId=" . (int)$team . " AND TfcSubTeam=" . (int)$sub . " ORDER BY TfcOrder");
    while ($r = safe_fetch($q)) $out[] = gfx_person($r->EnFirstName, $r->EnName, $fmt)['full'];
    return $out;
}

/**
 * A round-robin match, through the core's Robin class.
 *
 * @param int $t
 * @param array $ref
 * @param array $theme
 * @return array|null
 */
function gfx_match_robin($t, array $ref, array $theme) {
    $rank = Obj_RankFactory::create('Robin', ['tournament' => (int)$t, 'events' => [$ref['e']], 'matchno' => $ref['m'], 'team' => $ref['t']]);
    if (!$rank) return null;
    $rank->OnlyMatch = true;
    $rank->read();
    $d = $rank->getData();
    foreach ($d['sections'] ?? [] as $ev => $sec) {
        foreach ($sec['levels'] ?? [] as $lv) {
            foreach ($lv['matches'] ?? [] as $grp) {
                foreach ($grp['rounds'] ?? [] as $round) {
                    foreach ($round['items'] ?? [] as $item) {
                        $par = ['ends' => (int)$lv['ends'], 'arrows' => (int)$lv['arrows'], 'so' => (int)$lv['soNumArrows']];
                        $mL = $mR = [];
                        if ($ref['t']) {
                            $mL = gfx_rr_members($t, $ev, (int)($item['teamId'] ?? 0), (int)($item['subTeam'] ?? 0), $theme['nameFmt']);
                            $mR = gfx_rr_members($t, $ev, (int)($item['oppTeamId'] ?? 0), (int)($item['oppSubTeam'] ?? 0), $theme['nameFmt']);
                        }
                        $label = trim(($grp['name'] ?? '') . ' · ' . ($round['name'] ?? ''), ' ·');
                        return gfx_match_norm($item, [
                            'team'       => $ref['t'],
                            'event'      => (string)$ev,
                            'eventName'  => (string)($sec['meta']['eventName'] ?? $ev),
                            'phase'      => -1,
                            'phaseLabel' => $label !== '' ? $label : (string)($lv['name'] ?? ''),
                            'mode'       => ($sec['meta']['matchMode'] ?? 0) == 1 ? 'S' : 'C',
                            'par'        => $par,
                            'vals'       => (array)($sec['meta']['targetTypeValues'] ?? []),
                        ], $mL, $mR, $t, $theme);
                    }
                }
            }
        }
    }
    return null;
}

/**
 * Every match of the competition the operator can choose from, with names and state.
 *
 * A listing, read with plain queries: building each match through the Rank classes would
 * cost a class per event for a list that only needs names.
 *
 * @param int $t
 * @return array
 */
function gfx_matches($t) {
    $t = (int)$t;
    $fmt = 'FG';
    $lang = gfx_lang_code();
    $out = [];

    $add = function ($key, $row, $side, $base) use (&$out) {
        if (!isset($out[$key])) $out[$key] = $base + ['L' => ['n' => '', 'c' => ''], 'R' => ['n' => '', 'c' => '']];
        $out[$key][$side] = $row;
    };

    // Brackets, individual and team.
    $sql = "(SELECT 0 AS Team, FinEvent AS Ev, FinMatchNo AS MatchNo, GrPhase AS Phase, FinLive AS Live, FinWinLose AS Win,
                FinScore AS Score, FinSetScore AS SetScore, FinArrowstring AS Arr, EnFirstName AS Fam, EnName AS Giv, CoCode AS Code,
                CoName AS Club, 0 AS Sub, FSScheduledDate AS Day, FSScheduledTime AS Hour, EvEventName AS EvName, EvMatchMode AS MatchMode,
                EvProgr AS Progr, FinAthlete AS Id
            FROM Finals
            INNER JOIN Events ON EvTournament=FinTournament AND EvCode=FinEvent AND EvTeamEvent=0
            INNER JOIN Grids ON GrMatchNo=FinMatchNo
            LEFT JOIN Entries ON EnId=FinAthlete
            LEFT JOIN Countries ON CoId=EnCountry
            LEFT JOIN FinSchedule ON FSTournament=FinTournament AND FSEvent=FinEvent AND FSTeamEvent=0 AND FSMatchNo=FinMatchNo
            WHERE FinTournament={$t} AND EvFinalFirstPhase>0
              AND GrPhase <= IF(EvFinalFirstPhase IN (24, 48), EvFinalFirstPhase * 4 / 3, EvFinalFirstPhase))
        UNION ALL
        (SELECT 1, TfEvent, TfMatchNo, GrPhase, TfLive, TfWinLose, TfScore, TfSetScore, TfArrowstring, CoName, '', CoCode, '',
                TfSubTeam, FSScheduledDate, FSScheduledTime, EvEventName, EvMatchMode, EvProgr, TfTeam
            FROM TeamFinals
            INNER JOIN Events ON EvTournament=TfTournament AND EvCode=TfEvent AND EvTeamEvent=1
            INNER JOIN Grids ON GrMatchNo=TfMatchNo
            LEFT JOIN Countries ON CoId=TfTeam
            LEFT JOIN FinSchedule ON FSTournament=TfTournament AND FSEvent=TfEvent AND FSTeamEvent=1 AND FSMatchNo=TfMatchNo
            WHERE TfTournament={$t} AND EvFinalFirstPhase>0
              AND GrPhase <= IF(EvFinalFirstPhase IN (24, 48), EvFinalFirstPhase * 4 / 3, EvFinalFirstPhase))
        ORDER BY Team, Progr, Ev, Phase DESC, MatchNo";
    $q = safe_r_sql($sql);
    while ($r = safe_fetch($q)) {
        $m = (int)$r->MatchNo - ((int)$r->MatchNo % 2);
        $side = ((int)$r->MatchNo % 2) ? 'R' : 'L';
        $name = $r->Team ? trim($r->Fam . ((int)$r->Sub > 0 ? ' ' . ((int)$r->Sub + 1) : '')) : gfx_person($r->Fam, $r->Giv, $fmt)['full'];
        $add($r->Team . '|' . $r->Ev . '|' . $m, [
            'n' => (string)$name,
            'c' => $r->Team ? '' : (string)$r->Club,
            's' => (int)$r->MatchMode === 1 ? (int)$r->SetScore : (int)$r->Score,
            'w' => (int)$r->Win,
            'a' => trim((string)$r->Arr) !== '',
            'live' => (int)$r->Live,
            'k' => $r->Team ? 'T' . (int)$r->Id . '_' . (int)$r->Sub : 'E' . (int)$r->Id,
        ], $side, [
            't' => (int)$r->Team, 'e' => (string)$r->Ev, 'm' => $m, 'ev' => (string)$r->EvName,
            'ph' => gfx_phase_label((int)$r->Phase, $lang), 'phase' => (int)$r->Phase,
            'day' => (string)$r->Day, 'hour' => $r->Hour ? mb_substr((string)$r->Hour, 0, 5) : '',
        ]);
    }

    // Round robins: the match number is the one getMatchLive() builds.
    $sql = "SELECT RrMatchTeam, RrMatchEvent, RrMatchLevel, RrMatchGroup, RrMatchRound, RrMatchMatchNo, RrMatchLive,
            RrMatchWinLose, RrMatchScore, RrMatchSetScore, RrMatchArrowstring, RrMatchSubTeam, RrMatchScheduledDate,
            RrMatchScheduledTime, RrMatchAthlete, EvEventName, RrLevMatchMode, RrGrName, EnFirstName, EnName, CoName, CoCode
        FROM RoundRobinMatches
        INNER JOIN Events ON EvTournament=RrMatchTournament AND EvCode=RrMatchEvent AND EvTeamEvent=RrMatchTeam
        INNER JOIN RoundRobinLevel ON RrLevTournament=RrMatchTournament AND RrLevTeam=RrMatchTeam AND RrLevEvent=RrMatchEvent AND RrLevLevel=RrMatchLevel
        LEFT JOIN RoundRobinGroup ON RrGrTournament=RrMatchTournament AND RrGrTeam=RrMatchTeam AND RrGrEvent=RrMatchEvent
            AND RrGrLevel=RrMatchLevel AND RrGrGroup=RrMatchGroup
        LEFT JOIN Entries ON RrMatchTeam=0 AND EnId=RrMatchAthlete
        LEFT JOIN Countries ON CoId=IF(RrMatchTeam=0, EnCountry, RrMatchAthlete)
        WHERE RrMatchTournament={$t}
        ORDER BY RrMatchTeam, EvProgr, RrMatchEvent, RrMatchLevel, RrMatchGroup, RrMatchRound, RrMatchMatchNo";
    $q = safe_r_sql($sql);
    while ($r = safe_fetch($q)) {
        $no = (int)$r->RrMatchMatchNo;
        $m = ($no - $no % 2) + (int)$r->RrMatchRound * 100 + (int)$r->RrMatchGroup * 10000 + (int)$r->RrMatchLevel * 1000000;
        $side = ($no % 2) ? 'R' : 'L';
        $team = (int)$r->RrMatchTeam;
        $name = $team ? trim($r->CoName . ((int)$r->RrMatchSubTeam > 0 ? ' ' . ((int)$r->RrMatchSubTeam + 1) : '')) : gfx_person($r->EnFirstName, $r->EnName, $fmt)['full'];
        $add($team . '|' . $r->RrMatchEvent . '|' . $m, [
            'n' => (string)$name,
            'c' => $team ? '' : (string)$r->CoName,
            's' => (int)$r->RrLevMatchMode === 1 ? (int)$r->RrMatchSetScore : (int)$r->RrMatchScore,
            'w' => (int)$r->RrMatchWinLose,
            'a' => trim((string)$r->RrMatchArrowstring) !== '',
            'live' => (int)$r->RrMatchLive,
            'k' => $team ? 'T' . (int)$r->RrMatchAthlete . '_' . (int)$r->RrMatchSubTeam : 'E' . (int)$r->RrMatchAthlete,
        ], $side, [
            't' => $team, 'e' => (string)$r->RrMatchEvent, 'm' => $m, 'ev' => (string)$r->EvEventName,
            'ph' => trim(((string)$r->RrGrName) . ' · ' . gfx_text('RoundN', (int)$r->RrMatchRound), ' ·'), 'phase' => -1,
            'day' => (string)$r->RrMatchScheduledDate,
            'hour' => $r->RrMatchScheduledTime ? mb_substr((string)$r->RrMatchScheduledTime, 0, 5) : '',
        ]);
    }

    $list = [];
    foreach ($out as $m) {
        if ($m['L']['n'] === '' && $m['R']['n'] === '') continue;
        $m['live'] = !empty($m['L']['live']) || !empty($m['R']['live']);
        $m['done'] = !empty($m['L']['w']) || !empty($m['R']['w']);
        $m['started'] = !empty($m['L']['a']) || !empty($m['R']['a']);
        $m['o'] = count($list);
        $list[] = $m;
    }
    // Chronological order, as the operator lives the day: scheduled matches by day and time,
    // then those without a time in the order of the events. A stable sort keeps the bracket
    // order among matches shot at the same time.
    usort($list, function ($a, $b) {
        $da = $a['day'] !== '' && $a['day'] !== '0000-00-00' && $a['hour'] !== '';
        $db = $b['day'] !== '' && $b['day'] !== '0000-00-00' && $b['hour'] !== '';
        if ($da !== $db) return $da ? -1 : 1;
        if ($da && ($c = strcmp($a['day'] . $a['hour'], $b['day'] . $b['hour'])) !== 0) return $c;
        return $a['o'] <=> $b['o'];
    });
    foreach ($list as &$m) unset($m['o']);
    unset($m);
    return $list;
}

/**
 * Events that have finals or round robins, for the operator's choices.
 *
 * @param int $t
 * @return array
 */
function gfx_events($t) {
    $out = [];
    $q = safe_r_sql("SELECT EvCode, EvTeamEvent, EvEventName, EvFinalFirstPhase, EvElimType FROM Events
        WHERE EvTournament=" . (int)$t . " AND EvCodeParent='' ORDER BY EvTeamEvent, EvProgr");
    while ($r = safe_fetch($q)) {
        $out[] = ['t' => (int)$r->EvTeamEvent, 'e' => (string)$r->EvCode, 'n' => (string)$r->EvEventName, 'first' => (int)$r->EvFinalFirstPhase];
    }
    return $out;
}

/* ------------------------------------------------------------------ */
/* Brackets, rankings, podium                                         */
/* ------------------------------------------------------------------ */

/**
 * A bracket from a given phase to the final.
 *
 * @param int $t
 * @param int $team
 * @param string $event
 * @param int $from 8, 4 or 2.
 * @param array $theme
 * @return array|null
 */
function gfx_bracket($t, $team, $event, $from, array $theme) {
    $rank = Obj_RankFactory::create($team ? 'GridTeam' : 'GridInd', ['tournament' => (int)$t, 'events' => $event]);
    if (!$rank) return null;
    $rank->read();
    $d = $rank->getData();
    $sec = $d['sections'][$event] ?? null;
    if (!$sec) return null;
    $mode = ($sec['meta']['matchMode'] ?? 0) == 1 ? 'S' : 'C';
    $phases = [];
    foreach ($sec['phases'] ?? [] as $ph => $phase) {
        $ph = (int)$ph;
        if ($ph > $from) continue;
        $matches = [];
        foreach ($phase['items'] ?? [] as $i) {
            $one = function ($opp) use ($i, $team, $theme, $t, $mode) {
                // bytes: the keys of the core's items are ASCII identifiers.
                $g = function ($k, $def = '') use ($i, $opp) { $k = $opp ? 'opp' . ucfirst($k) : $k; return $i[$k] ?? $def; };
                $code = (string)$g('countryCode');
                return [
                    'n' => $team ? (string)$g('countryName') : gfx_person($g('familyName'), $g('givenName'), $theme['nameFmt'])['full'],
                    'c' => $code,
                    'f' => $theme['flags'] && $code !== '' ? gfx_pic($t, 'Fl', $code) : '',
                    's' => (string)($mode === 'S' ? $g('setScore') : $g('score')),
                    'so' => (string)$g('tiebreakDecoded'),
                    'w' => !empty($g('winner')),
                ];
            };
            // The match number of the left side, which tells the matches that fed it: 2n and
            // 2n + 2, except the final (0) and the bronze match (2), both fed by 4 and 6.
            $matches[] = ['mn' => (int)($i['matchNo'] ?? 0), 'L' => $one(false), 'R' => $one(true)];
        }
        $phases[] = ['ph' => $ph, 'label' => gfx_phase_label($ph, $theme['lang']), 'matches' => $matches];
    }
    return ['eventName' => (string)($sec['meta']['eventName'] ?? $event), 'mode' => $mode, 'from' => (int)$from, 'phases' => $phases];
}

/**
 * The side the operator declared the winner of a match while waiting for the scorer to confirm
 * the result ("Winner (unofficial)" badge).
 *
 * @param array $setup
 * @param array|null $ref gfx_ref()
 * @return string L, R or ''.
 */
function gfx_force_side(array $setup, $ref) {
    $f = $setup['onair']['force'] ?? null;
    if (!is_array($f) || !$ref) return '';
    return (int)$f['t'] === (int)$ref['t'] && (string)$f['e'] === (string)$ref['e'] && (int)$f['m'] === (int)$ref['m'] ? (string)$f['side'] : '';
}

/**
 * The match of a bracket the In-Venue band is about: the one chosen on the control page, or the
 * live one, when it is a match of this event.
 *
 * @param int $t
 * @param array $p Parameters of the bracket picture.
 * @param array $setup
 * @return int Match number of its left side, -1 when neither is in this event.
 */
function gfx_bracket_cur($t, array $p, array $setup) {
    $team = (int)($p['t'] ?? 0);
    $event = (string)($p['e'] ?? '');
    foreach ([$setup['onair']['sel'] ?? null, gfx_live_ref($t)] as $ref) {
        if (is_array($ref) && isset($ref['e'], $ref['m']) && (string)$ref['e'] === $event && (int)($ref['t'] ?? 0) === $team) {
            return (int)$ref['m'] - (int)$ref['m'] % 2;
        }
    }
    return -1;
}

/**
 * Qualification or final ranking of an event.
 *
 * @param int $t
 * @param int $team
 * @param string $event
 * @param string $kind qual | final
 * @param array $theme
 * @param int $top Only the first places, 0 for all.
 * @return array|null
 */
function gfx_ranking($t, $team, $event, $kind, array $theme, $top = 0) {
    $family = $kind === 'final' ? ($team ? 'FinalTeam' : 'FinalInd') : ($team ? 'AbsTeam' : 'Abs');
    $rank = Obj_RankFactory::create($family, ['tournament' => (int)$t, 'events' => $event]);
    if (!$rank) return null;
    $rank->read();
    $d = $rank->getData();
    $sec = $d['sections'][$event] ?? null;
    if (!$sec) return null;
    $rows = [];
    foreach ($sec['items'] ?? [] as $i) {
        if (count($rows) >= 64) break;
        // "The first X": by rank, so that a tie at the limit shows everyone sharing the place.
        if ($top > 0 && (int)($i['rank'] ?? 0) > $top && count($rows) >= $top) break;
        $code = (string)($i['countryCode'] ?? '');
        $name = $team ? (string)($i['countryName'] ?? '')
            : gfx_person($i['familyname'] ?? $i['familyName'] ?? '', $i['givenname'] ?? $i['givenName'] ?? '', $theme['nameFmt'])['full'];
        $rows[] = [
            'r' => (string)($i['rank'] ?? ''),
            'n' => $name,
            'c' => $team ? gfx_members($i['athletes'] ?? [], 'IF') : (string)($i['countryName'] ?? ''),
            'f' => $theme['flags'] && $code !== '' ? gfx_pic($t, 'Fl', $code) : '',
            's' => (string)($kind === 'final' ? ($i['qualRank'] ?? '') : ($i['score'] ?? $i['completeScore'] ?? '')),
            'g' => (string)($i['gold'] ?? ''),
            'x' => (string)($i['xnine'] ?? ''),
        ];
    }
    return [
        'eventName' => (string)($sec['meta']['descr'] ?? $sec['meta']['eventName'] ?? $event),
        'kind' => $kind,
        'team' => (int)$team,
        'rows' => $rows,
    ];
}

/**
 * The medallists of an event, best first; two bronze medals where the rules give two.
 *
 * @param int $t
 * @param int $team
 * @param string $event
 * @param array $theme
 * @return array|null
 */
function gfx_podium($t, $team, $event, array $theme) {
    $rank = Obj_RankFactory::create($team ? 'FinalTeam' : 'FinalInd', ['tournament' => (int)$t, 'events' => $event]);
    if (!$rank) return null;
    $rank->read();
    $d = $rank->getData();
    $sec = $d['sections'][$event] ?? null;
    if (!$sec) return null;
    $list = [];
    foreach ($sec['items'] ?? [] as $i) {
        $r = (int)($i['rank'] ?? 0);
        if ($r < 1 || $r > 3) continue;
        $code = (string)($i['countryCode'] ?? '');
        $list[] = [
            'r' => $r,
            'n' => $team ? (string)($i['countryName'] ?? '')
                : gfx_person($i['familyname'] ?? '', $i['givenname'] ?? '', $theme['nameFmt'])['full'],
            'c' => $team ? '' : (string)($i['countryName'] ?? ''),
            'm' => $team ? gfx_members($i['athletes'] ?? [], $theme['nameFmt']) : [],
            'code' => $code,
            'f' => $code !== '' ? gfx_pic($t, 'Fl', $code) : '',
        ];
    }
    usort($list, function ($a, $b) { return $a['r'] <=> $b['r']; });
    return ['eventName' => (string)($sec['meta']['descr'] ?? $event), 'list' => $list];
}

/* ------------------------------------------------------------------ */
/* Archers, schedule, competition                                     */
/* ------------------------------------------------------------------ */

/**
 * Archers matching a search, for the operator's lower thirds.
 *
 * @param int $t
 * @param string $text
 * @return array
 */
function gfx_search($t, $text) {
    $text = trim((string)$text);
    if (mb_strlen($text) < 2) return [];
    $like = StrSafe_DB('%' . $text . '%');
    $out = [];
    $q = safe_r_sql("SELECT EnId, EnFirstName, EnName, EnCode, CoName FROM Entries
        INNER JOIN Countries ON CoId=EnCountry
        WHERE EnTournament=" . (int)$t . " AND (EnFirstName LIKE {$like} OR EnName LIKE {$like} OR EnCode LIKE {$like} OR CoName LIKE {$like})
        ORDER BY EnFirstName, EnName LIMIT 25");
    while ($r = safe_fetch($q)) {
        $out[] = ['en' => (int)$r->EnId, 'n' => gfx_person($r->EnFirstName, $r->EnName, 'FG')['full'], 'c' => (string)$r->CoName, 'code' => (string)$r->EnCode];
    }
    return $out;
}

/**
 * The card of one archer or team, for name, bio and statistics pictures.
 *
 * Either a side of a match (p.side = L|R, with the match reference), or an archer found by the
 * search (p.en).
 *
 * @param int $t
 * @param array $p
 * @param array $setup
 * @return array|null
 */
function gfx_card($t, array $p, array $setup) {
    $theme = $setup['theme'];
    $card = null;
    if (!empty($p['side'])) {
        $m = gfx_match($t, gfx_ref($t, $p), $theme);
        if (!$m) return null;
        $side = $p['side'] === 'R' ? 'R' : 'L';
        $s = $m[$side];
        $other = $m[$side === 'L' ? 'R' : 'L'];
        $medal = 0;
        if ($m['status'] === 'done' && in_array($m['phase'], [0, 1], true)) {
            $medal = $m['phase'] === 0 ? ($s['winner'] ? 1 : 2) : ($s['winner'] ? 3 : 0);
        }
        $card = [
            'key' => ($m['team'] ? 'T' . $s['id'] . '_' . $s['sub'] : 'E' . $s['id']),
            'team' => $m['team'], 'en' => $m['team'] ? 0 : $s['id'],
            'name' => $s['name'], 'family' => $s['family'], 'given' => $s['given'], 'club' => $s['club'],
            'code' => $s['code'], 'flag' => $s['flag'], 'photo' => $s['photo'], 'members' => $s['members'],
            'eventName' => $m['eventName'], 'qualRank' => $s['qualRank'], 'qualScore' => $s['qualScore'], 'medal' => $medal,
            'vs' => $other['name'],
        ];
    } elseif (!empty($p['en'])) {
        $en = (int)$p['en'];
        $r = safe_fetch(safe_r_sql("SELECT EnId, EnFirstName, EnName, CoCode, CoName FROM Entries
            INNER JOIN Countries ON CoId=EnCountry WHERE EnId={$en} AND EnTournament=" . (int)$t));
        if (!$r) return null;
        $ev = safe_fetch(safe_r_sql("SELECT EvEventName, IndRank, IndRankFinal, IndScore FROM Individuals
            INNER JOIN Events ON EvTournament=IndTournament AND EvCode=IndEvent AND EvTeamEvent=0
            WHERE IndId={$en} AND IndTournament=" . (int)$t . " ORDER BY EvProgr LIMIT 1"));
        $n = gfx_person($r->EnFirstName, $r->EnName, $theme['nameFmt']);
        $final = $ev ? (int)$ev->IndRankFinal : 0;
        $card = [
            'key' => 'E' . $en, 'team' => 0, 'en' => $en,
            'name' => $n['full'], 'family' => $n['family'], 'given' => $n['given'], 'club' => (string)$r->CoName,
            'code' => (string)$r->CoCode, 'flag' => $theme['flags'] ? gfx_pic($t, 'Fl', (string)$r->CoCode) : '',
            'photo' => $theme['photos'] ? gfx_pic($t, 'En', $en) : '', 'members' => [],
            'eventName' => $ev ? (string)$ev->EvEventName : '', 'qualRank' => $ev ? (string)$ev->IndRank : '',
            'qualScore' => $ev ? (string)$ev->IndScore : '', 'medal' => $final >= 1 && $final <= 3 ? $final : 0, 'vs' => '',
        ];
    }
    if (!$card) return null;
    $card['title'] = (string)($p['title'] ?? '');
    $lines = gfx_people_lines($t, $setup, $card['key']);
    $card['bio'] = array_values(array_filter($lines['bios'], 'gfx_filled'));
    $card['notes'] = array_values(array_filter($lines['stats'], 'gfx_filled'));
    return $card;
}

/**
 * Figures of an archer or a team in this competition, for the statistics picture.
 *
 * @param int $t
 * @param array $card
 * @return array
 */
function gfx_card_stats($t, array $card) {
    $t = (int)$t;
    if ($card['team']) {
        if (!preg_match('/^T(\d+)_(\d+)$/', $card['key'], $mm)) return [];
        $sql = "SELECT TfWinLose AS Win, TfScore AS Score, TfHits AS Hits FROM TeamFinals
            WHERE TfTournament={$t} AND TfTeam=" . (int)$mm[1] . " AND TfSubTeam=" . (int)$mm[2] . " AND TfArrowstring<>''";
    } else {
        $sql = "SELECT FinWinLose AS Win, FinScore AS Score, FinHits AS Hits FROM Finals
            WHERE FinTournament={$t} AND FinAthlete=" . (int)$card['en'] . " AND FinArrowstring<>''";
    }
    $played = $won = $score = $hits = 0;
    $q = safe_r_sql($sql);
    while ($r = safe_fetch($q)) {
        $played++;
        if ((int)$r->Win) $won++;
        $score += (int)$r->Score;
        $hits += (int)$r->Hits;
    }
    return ['played' => $played, 'won' => $won, 'avg' => $hits ? round($score / $hits, 2) : null];
}

/**
 * Days that have matches, for the schedule picture.
 *
 * @param array $matches gfx_matches()
 * @return string[] Y-m-d
 */
function gfx_days(array $matches) {
    $days = [];
    foreach ($matches as $m) {
        if ($m['day'] !== '' && $m['day'] !== '0000-00-00') $days[$m['day']] = true;
    }
    ksort($days);
    return array_keys($days);
}

/**
 * The matches of one day, in time order, for the schedule picture.
 *
 * @param int $t
 * @param string $day Y-m-d
 * @param array $theme
 * @param string $from First time shown, H:i, '' for the start of the day.
 * @param string $to Last time shown, H:i, '' for the end of the day.
 * @return array
 */
function gfx_schedule($t, $day, array $theme, $from = '', $to = '') {
    $rows = [];
    foreach (gfx_matches($t) as $m) {
        if ($m['day'] !== $day) continue;
        if ($from !== '' && $m['hour'] !== '' && strcmp($m['hour'], $from) < 0) continue;
        if ($to !== '' && $m['hour'] !== '' && strcmp($m['hour'], $to) > 0) continue;
        $rows[] = [
            'h' => $m['hour'], 'ev' => $m['ev'],
            'ph' => $m['phase'] >= 0 ? gfx_phase_label($m['phase'], $theme['lang']) : $m['ph'],
            'L' => $m['L']['n'], 'R' => $m['R']['n'],
            'st' => $m['done'] ? 'done' : ($m['live'] ? 'live' : ''),
            'res' => $m['started'] ? $m['L']['s'] . '-' . $m['R']['s'] : '',
        ];
    }
    usort($rows, function ($a, $b) { return strcmp($a['h'], $b['h']); });
    return ['day' => $day, 'from' => $from, 'to' => $to, 'rows' => array_slice($rows, 0, 40)];
}

/**
 * The competition's title card.
 *
 * @param int $t
 * @param array $setup
 * @param array $p
 * @return array
 */
function gfx_comp_title($t, array $setup, array $p) {
    $tour = gfx_tour($t);
    $texts = $setup['texts']['comp'] ?? [];
    return [
        'title' => (string)($p['title'] ?? '') !== '' ? (string)$p['title'] : ((string)($texts['title'] ?? '') !== '' ? (string)$texts['title'] : $tour['name']),
        'sub'   => (string)($p['sub'] ?? '') !== '' ? (string)$p['sub'] : ((string)($texts['sub'] ?? '') !== '' ? (string)$texts['sub'] : trim($tour['venue'] . ' ' . $tour['where'])),
        'from'  => $tour['from'],
        'to'    => $tour['to'],
        'logoL' => $setup['theme']['logo'] !== '' ? $setup['theme']['logo'] : gfx_pic($t, 'ToLeft'),
        'logoR' => gfx_pic($t, 'ToRight'),
    ];
}

/* ------------------------------------------------------------------ */
/* Officials                                                          */
/* ------------------------------------------------------------------ */

/**
 * Officials declared in ianseo (Competition > Staff), with their function in the language of
 * the pictures. Judges first, then directors of shooting, jury, organising committee.
 *
 * @param int $t
 * @param string $lang Two-letter code of the pictures.
 * @param string $fmt Name format.
 * @return array id => ['id', 'n', 'family', 'given', 'c', 'club', 'flag', 'role', 'group', 'rank']
 */
function gfx_officials($t, $lang, $fmt = 'FG') {
    static $cache = [];
    $key = (int)$t . '|' . $lang . '|' . $fmt;
    if (isset($cache[$key])) return $cache[$key];
    $out = [];
    $q = safe_r_sql("SELECT TiId, TiName, TiGivenName, ItDescription, ItJudge, ItDoS, ItJury, ItOC, CoCode, CoName
        FROM TournamentInvolved
        INNER JOIN InvolvedType ON ItId=TiType
        LEFT JOIN Countries ON CoId=TiCountry
        WHERE TiTournament=" . (int)$t . "
        ORDER BY ItJudge=0, ItJudge, ItDoS=0, ItDoS, ItJury=0, ItJury, ItOC=0, ItOC, TiName, TiGivenName");
    while ($r = safe_fetch($q)) {
        $group = $r->ItJudge ? 'judge' : ($r->ItDoS ? 'dos' : ($r->ItJury ? 'jury' : 'oc'));
        $n = gfx_person((string)$r->TiName, (string)$r->TiGivenName, $fmt);
        $out[(int)$r->TiId] = [
            'id' => (int)$r->TiId, 'n' => $n['full'], 'family' => $n['family'], 'given' => $n['given'],
            'c' => (string)$r->CoCode, 'club' => (string)$r->CoName,
            'flag' => $r->CoCode ? gfx_pic($t, 'Fl', $r->CoCode) : '',
            'role' => get_text((string)$r->ItDescription, 'Tournament', null, false, false, $lang, false),
            'group' => $group,
        ];
    }
    return $cache[$key] = $out;
}

/**
 * Posts an official can hold during a match: the two ianseo knows (line and target judge), then
 * those the operator added (video judge, timekeeper…).
 *
 * @param array $setup
 * @param string $lang
 * @return array key => label
 */
function gfx_posts(array $setup, $lang) {
    $out = [
        'line'   => get_text('LineJudge', 'Tournament', null, false, false, $lang, false),
        'target' => get_text('TargetJudge', 'Tournament', null, false, false, $lang, false),
        'dos'    => get_text('Dos', 'Tournament', null, false, false, $lang, false),
    ];
    foreach ((array)($setup['texts']['posts'] ?? []) as $k => $label) {
        if (preg_match('/^x[1-4]$/', (string)$k) && trim((string)$label) !== '') $out[$k] = (string)$label;
    }
    return $out;
}

/**
 * Key of a match in the operator's rotation of officials.
 *
 * @param array $ref
 * @return string
 */
function gfx_rota_key(array $ref) {
    return (int)$ref['t'] . '|' . $ref['e'] . '|' . (int)$ref['m'];
}

/**
 * Line and target judges ianseo itself holds for matches (filled by an ODF import, for
 * instance): the default of the rotation.
 *
 * @param int $t
 * @return array rota key => ['line' => TiId, 'target' => TiId]
 */
function gfx_core_rota($t) {
    static $cache = [];
    $t = (int)$t;
    if (isset($cache[$t])) return $cache[$t];
    $out = [];
    $q = safe_r_sql("SELECT FSTeamEvent, FSEvent, FSMatchNo, FsLJudge, FsTJudge FROM FinSchedule
        WHERE FSTournament={$t} AND (FsLJudge>0 OR FsTJudge>0)");
    while ($r = safe_fetch($q)) {
        $m = (int)$r->FSMatchNo - (int)$r->FSMatchNo % 2;
        $k = (int)$r->FSTeamEvent . '|' . $r->FSEvent . '|' . $m;
        if ($r->FsLJudge > 0) $out[$k]['line'] = (int)$r->FsLJudge;
        if ($r->FsTJudge > 0) $out[$k]['target'] = (int)$r->FsTJudge;
    }
    $q = safe_r_sql("SELECT RrMatchTeam, RrMatchEvent, RrMatchLevel, RrMatchGroup, RrMatchRound, RrMatchMatchNo, RrMatchLJudge, RrMatchTJudge
        FROM RoundRobinMatches WHERE RrMatchTournament={$t} AND (RrMatchLJudge>0 OR RrMatchTJudge>0)");
    while ($r = safe_fetch($q)) {
        $no = (int)$r->RrMatchMatchNo;
        $m = ($no - $no % 2) + (int)$r->RrMatchRound * 100 + (int)$r->RrMatchGroup * 10000 + (int)$r->RrMatchLevel * 1000000;
        $k = (int)$r->RrMatchTeam . '|' . $r->RrMatchEvent . '|' . $m;
        if ($r->RrMatchLJudge > 0) $out[$k]['line'] = (int)$r->RrMatchLJudge;
        if ($r->RrMatchTJudge > 0) $out[$k]['target'] = (int)$r->RrMatchTJudge;
    }
    return $cache[$t] = $out;
}

/**
 * The whole rotation: ianseo's judges, overridden post by post by the operator's choices.
 * A post set to 0 by the operator is empty even when ianseo has someone there.
 *
 * @param int $t
 * @param array $setup
 * @return array rota key => post => TiId
 */
function gfx_rota($t, array $setup) {
    $out = gfx_core_rota($t);
    foreach ((array)($setup['texts']['rota'] ?? []) as $k => $posts) {
        foreach ((array)$posts as $post => $id) {
            if ((int)$id > 0) $out[$k][$post] = (int)$id;
            else unset($out[$k][$post]);
        }
    }
    return $out;
}

/**
 * People of a list of [post, official], ready for a picture.
 *
 * @param int $t
 * @param array $pairs list of ['post' => key or 'role', 'id' => TiId]
 * @param array $setup
 * @return array
 */
function gfx_officials_people($t, array $pairs, array $setup) {
    $theme = $setup['theme'];
    $all = gfx_officials($t, $theme['lang'], $theme['nameFmt']);
    $posts = gfx_posts($setup, $theme['lang']);
    $out = [];
    foreach ($pairs as $one) {
        $o = $all[(int)($one['id'] ?? 0)] ?? null;
        if (!$o) continue;
        $post = (string)($one['post'] ?? 'role');
        $o['post'] = $posts[$post] ?? $o['role'];
        $out[] = $o;
    }
    return $out;
}

/**
 * Officials of one match, in the order of the posts.
 *
 * @param int $t
 * @param array|null $ref
 * @param array $setup
 * @return array|null
 */
function gfx_match_officials($t, $ref, array $setup) {
    if (!$ref) return null;
    $rota = gfx_rota($t, $setup)[gfx_rota_key($ref)] ?? [];
    $pairs = [];
    foreach (array_keys(gfx_posts($setup, $setup['theme']['lang'])) as $post) {
        if (!empty($rota[$post])) $pairs[] = ['post' => $post, 'id' => $rota[$post]];
    }
    $ev = safe_fetch(safe_r_sql("SELECT EvEventName FROM Events WHERE EvTournament=" . (int)$t
        . " AND EvTeamEvent=" . (int)$ref['t'] . " AND EvCode=" . StrSafe_DB($ref['e'])));
    $phase = '';
    if ($ref['m'] <= 256) {
        $g = safe_fetch(safe_r_sql("SELECT GrPhase FROM Grids WHERE GrMatchNo=" . (int)$ref['m']));
        if ($g) $phase = gfx_phase_label((int)$g->GrPhase, $setup['theme']['lang']);
    }
    return [
        'eventName' => $ev ? (string)$ev->EvEventName : '',
        'phase' => $phase,
        'list' => gfx_officials_people($t, $pairs, $setup),
    ];
}

/**
 * Officials for a full-frame list, by group.
 *
 * @param int $t
 * @param array $setup
 * @param string $which judges (judges and directors of shooting) or all.
 * @return array
 */
function gfx_officials_board($t, array $setup, $which) {
    $theme = $setup['theme'];
    $groups = [];
    foreach (gfx_officials($t, $theme['lang'], $theme['nameFmt']) as $o) {
        if ($which === 'judges' && !in_array($o['group'], ['judge', 'dos'], true)) continue;
        $o['post'] = $o['role'];
        $groups[$o['group']][] = $o;
    }
    $out = [];
    foreach (['judge', 'dos', 'jury', 'oc'] as $g) {
        if (!empty($groups[$g])) $out[] = ['g' => $g, 'list' => $groups[$g]];
    }
    return ['which' => $which, 'groups' => $out];
}

/**
 * Lines of a free text: the operator's lines, or the two lines of older saved texts.
 *
 * @param array $p
 * @return array
 */
function gfx_text_lines(array $p) {
    $lines = isset($p['lines']) ? (array)$p['lines'] : [(string)($p['l1'] ?? ''), (string)($p['l2'] ?? '')];
    return array_values(array_filter(array_map('strval', $lines), 'gfx_filled'));
}

/* ------------------------------------------------------------------ */
/* Putting it together for an output page                             */
/* ------------------------------------------------------------------ */

/**
 * Build the data of an item on air.
 *
 * @param int $t
 * @param array $item
 * @param array $setup
 * @return array|null Null when there is nothing to show (no live match, unknown event…).
 */
function gfx_item_data($t, array $item, array $setup) {
    $theme = $setup['theme'];
    $p = (array)($item['p'] ?? []);
    switch ($item['g']) {
        case 'score': case 'present':
            $ref = gfx_ref($t, $p);
            $m = gfx_match($t, $ref, $theme);
            if ($m) $m['force'] = gfx_force_side($setup, $ref);
            return $m;
        case 'name': case 'bio':
            return gfx_card($t, $p, $setup);
        case 'stats':
            $card = gfx_card($t, $p, $setup);
            if ($card) $card['stats'] = gfx_card_stats($t, $card);
            return $card;
        case 'bracket':
            $br = gfx_bracket($t, (int)($p['t'] ?? 0), (string)($p['e'] ?? ''), (int)$item['v'], $theme);
            if ($br) $br['cur'] = gfx_bracket_cur($t, $p, $setup);
            return $br;
        case 'ranking':
            return gfx_ranking($t, (int)($p['t'] ?? 0), (string)($p['e'] ?? ''), $item['v'] === 'final' ? 'final' : 'qual', $theme, (int)($p['top'] ?? 0));
        case 'podium': case 'medals': case 'flags':
            return gfx_podium($t, (int)($p['t'] ?? 0), (string)($p['e'] ?? ''), $theme);
        case 'ceremony':
            $ev = safe_fetch(safe_r_sql("SELECT EvEventName FROM Events WHERE EvTournament=" . (int)$t
                . " AND EvTeamEvent=" . (int)($p['t'] ?? 0) . " AND EvCode=" . StrSafe_DB((string)($p['e'] ?? ''))));
            return ['eventName' => $ev ? (string)$ev->EvEventName : '', 'title' => (string)($p['title'] ?? $setup['texts']['ceremony'] ?? '')];
        case 'schedule':
            return gfx_schedule($t, (string)($p['day'] ?? ''), $theme, (string)($p['from'] ?? ''), (string)($p['to'] ?? ''));
        case 'comp':
            return gfx_comp_title($t, $setup, $p);
        case 'presenters':
            return ['list' => array_slice(array_values((array)($p['list'] ?? $setup['texts']['presenters'] ?? [])), 0, 4)];
        case 'text': case 'textfull':
            return ['title' => (string)($p['title'] ?? ''), 'sub' => (string)($p['sub'] ?? ''), 'lines' => gfx_text_lines($p)];
        case 'officials':
            if ($item['v'] === 'match') return gfx_match_officials($t, gfx_ref($t, $p), $setup);
            return ['title' => (string)($p['title'] ?? ''), 'list' => gfx_officials_people($t, (array)($p['off'] ?? []), $setup)];
        case 'officialsfull':
            return gfx_officials_board($t, $setup, $item['v']);
        case 'weather':
            return (array)($setup['texts']['weather'] ?? []);
        case 'wind':
            // The wind typed by the operator: shown when no sensor sends any.
            return gfx_manual_wind($setup);
        case 'logo':
            return gfx_logo_data($item['v'], $theme, $theme['logo'] !== '' ? $theme['logo'] : gfx_pic($t, 'ToLeft'));
        case 'clip':
            return ['url' => gfx_media_url_ok((string)($p['url'] ?? '')) ? (string)$p['url'] : '', 'loop' => !empty($p['loop'])];
        case 'test':
            return [];
    }
    return null;
}

/**
 * The wind the operator typed with the weather, for a venue without a sensor.
 *
 * @param array $setup
 * @return array Empty when nothing was typed; else speed, unit and dir (degrees, the way the
 *               wind blows from, like a sensor's).
 */
function gfx_manual_wind(array $setup) {
    $w = (array)($setup['texts']['weather'] ?? []);
    if (trim((string)($w['windSpeed'] ?? '')) === '') return [];
    $dirs = gfx_wind_dirs();
    $d = (string)($w['windDir'] ?? '');
    // The operator says where the wind comes from; the arrow shows where it blows.
    return ['speed' => (string)$w['windSpeed'], 'unit' => (string)($w['windUnit'] ?? 'km/h'), 'dir' => isset($dirs[$d]) ? ($dirs[$d] + 180) % 360 : null];
}

/**
 * Directions the operator can choose for the wind, with their angle in degrees.
 *
 * @return array
 */
function gfx_wind_dirs() {
    $out = [];
    foreach (['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'] as $i => $k) $out[$k] = $i * 45;
    return $out;
}

/**
 * Award presenters entered in ianseo (Competition > Awards), and those ianseo assigns to each
 * event, so that the operator picks them instead of typing them again.
 *
 * The core keeps each presenter as one text "Name, Title" (or "Name - Title") in the module
 * parameters of "Awards", and the presenters of an event as a serialised list in
 * Awards.AwAwarderGrouping, the same way its own ceremony screen reads them.
 *
 * @param int $t
 * @return array ['list' => [id => ['name', 'title']], 'events' => ['team|event' => [ids]]]
 */
function gfx_awarders($t) {
    $t = (int)$t;
    $list = [];
    foreach ((array)getModuleParameterLike('Awards', 'Aw-Awarder-1-%', $t) as $key => $val) {
        if (!preg_match('/(\d+)$/', (string)$key, $mm) || !is_string($val) || trim($val) === '') continue;
        $parts = preg_split('/[,\n]/', $val, 2);
        if (count($parts) < 2) $parts = explode(' - ', $val, 2);
        $list[(int)$mm[1]] = ['name' => trim((string)$parts[0]), 'title' => trim((string)($parts[1] ?? ''))];
    }
    ksort($list);
    $events = [];
    $q = safe_r_sql("SELECT AwEvent, AwTeam, AwAwarderGrouping FROM Awards WHERE AwTournament={$t} AND AwFinEvent=1 AND AwAwarderGrouping<>''");
    while ($r = safe_fetch($q)) {
        $grp = @unserialize((string)$r->AwAwarderGrouping, ['allowed_classes' => false]);
        if (!is_array($grp)) continue;
        $ids = [];
        foreach ($grp as $k => $id) {
            // Numeric keys are the medals; the other key is the special prize, not a presenter.
            if (is_numeric($k) && isset($list[(int)$id])) $ids[] = (int)$id;
        }
        if ($ids) $events[(int)$r->AwTeam . '|' . $r->AwEvent] = array_values(array_unique($ids));
    }
    return ['list' => $list, 'events' => $events];
}

/**
 * Is a saved line worth showing?
 *
 * @param mixed $s
 * @return bool
 */
function gfx_filled($s) {
    return trim((string)$s) !== '';
}
