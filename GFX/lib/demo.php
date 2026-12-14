<?php
/**
 * Sample data for every graphic, shaped exactly like the real data of lib/data.php.
 *
 * The settings page shows the look of the pictures with these, so a colour or a font can be
 * chosen before the competition has a single match — and so the output can be checked in
 * CasparCG or OBS during the installation, long before the first arrow.
 */

/**
 * One side of the sample match.
 *
 * @param string $family
 * @param string $given
 * @param string $club
 * @param array $ends Arrow values per end, as shown.
 * @param array $sets Set points won per end.
 * @param array $theme
 * @return array
 */
function gfx_demo_side($family, $given, $club, array $ends, array $sets, array $theme) {
    $n = gfx_person($family, $given, $theme['nameFmt']);
    $out = [];
    $score = 0;
    $won = 0;
    foreach ($ends as $e => $arrows) {
        $a = [];
        $t = 0;
        foreach ($arrows as $v) {
            $num = $v === 'X' ? 10 : ($v === 'M' ? 0 : (int)$v);
            $a[] = ['v' => (string)$v, 'n' => $num];
            $t += $num;
        }
        $shot = count($arrows);
        while (count($a) < 3) $a[] = null;
        $out[] = ['a' => $a, 'shot' => $shot, 't' => $shot ? $t : null, 's' => $shot === 3 ? $sets[$e] : null];
        $score += $t;
        if ($shot === 3) $won += $sets[$e];
    }
    return [
        'id' => 0, 'sub' => 0, 'name' => $n['full'], 'family' => $n['family'], 'given' => $n['given'], 'club' => $club,
        'code' => '', 'flag' => '', 'photo' => '', 'target' => '', 'qualRank' => '3', 'qualScore' => '662',
        'score' => $score, 'sets' => $won, 'ends' => $out, 'so' => [], 'closest' => false, 'winner' => false,
        'irm' => '', 'first' => 0, 'confirmed' => false, 'endOk' => false, 'members' => [],
    ];
}

/**
 * The sample match: a set system final in its fourth end.
 *
 * @param array $theme
 * @return array
 */
function gfx_demo_match(array $theme) {
    $L = gfx_demo_side('Dupont', 'Marie', 'Arc Club de Rennes', [['10', '9', '9'], ['X', '10', '9'], ['9', '8', '9'], ['10', '9']], [2, 2, 0, 0], $theme);
    $R = gfx_demo_side('Martin', 'Julie', 'Compagnie d\'Arc de Lyon', [['9', '9', '8'], ['10', '9', '9'], ['10', '9', '9'], ['10', '9', '9']], [0, 0, 2, 0], $theme);
    $empty = ['a' => [null, null, null], 'shot' => 0, 't' => null, 's' => null];
    $L['ends'][] = $empty;
    $R['ends'][] = $empty;
    // Her last arrow of the fourth end can win the match: "10 to win".
    $L['toWin'] = gfx_to_win($L, $R, 'S', ['ends' => 5, 'arrows' => 3, 'so' => 1], range(0, 10), 3, false);
    $R['toWin'] = '';
    $R['qualRank'] = '6';
    $R['qualScore'] = '655';
    return [
        'team' => 0, 'event' => 'DEMO', 'eventName' => gfx_air('DemoEvent', $theme['lang']), 'phase' => 0,
        'phaseLabel' => gfx_phase_label(0, $theme['lang']), 'mode' => 'S', 'ends' => 5, 'arrows' => 3, 'soArrows' => 1,
        'live' => true, 'cur' => 3, 'endDone' => false, 'inSO' => false, 'status' => 'live', 'when' => '14:30', 'confirmed' => false, 'force' => '',
        'L' => $L, 'R' => $R,
    ];
}

/**
 * Sample data of one graphic.
 *
 * @param string $g
 * @param string $v
 * @param array $theme
 * @return array
 */
function gfx_demo_data($g, $v, array $theme) {
    $lang = $theme['lang'];
    $m = gfx_demo_match($theme);
    $people = [
        ['Dupont', 'Marie', 'Arc Club de Rennes'], ['Martin', 'Julie', 'Compagnie d\'Arc de Lyon'],
        ['Bernard', 'Clara', 'Arc Club de Brest'], ['Petit', 'Laura', 'Arc Club de Lille'],
        ['Durand', 'Emma', 'Arc Club du Mans'], ['Leroy', 'Alice', 'Arc Club de Nancy'],
        ['Moreau', 'Lucie', 'Compagnie d\'Arc de Pau'], ['Simon', 'Jade', 'Arc Club de Dijon'],
        ['Laurent', 'Paul', ''], ['Garcia', 'Nora', ''], ['Roux', 'Hugo', ''],
    ];
    $name = function ($i) use ($people, $theme) { return gfx_person($people[$i][0], $people[$i][1], $theme['nameFmt'])['full']; };
    switch ($g) {
        case 'score': case 'present':
            return $m;
        case 'name': case 'bio': case 'stats':
            return [
                'key' => 'E0', 'team' => $v === 'team' ? 1 : 0, 'en' => 0,
                'name' => $v === 'team' ? 'Arc Club de Rennes' : $name(0), 'family' => 'DUPONT', 'given' => 'Marie',
                'club' => $people[0][2], 'code' => '', 'flag' => '', 'photo' => '',
                'members' => $v === 'team' ? [$name(0), $name(2), $name(4)] : [],
                'eventName' => gfx_air('DemoEvent', $lang), 'qualRank' => '3', 'qualScore' => '662', 'medal' => 1,
                'vs' => $name(1), 'title' => gfx_air('DemoTitle', $lang),
                'bio' => [gfx_air('DemoBio1', $lang), gfx_air('DemoBio2', $lang)], 'notes' => [gfx_air('DemoBio1', $lang)],
                'stats' => ['played' => 4, 'won' => 4, 'avg' => 9.21],
            ];
        case 'bracket':
            $mk = function ($mn, $a, $b, $sa, $sb) use ($name) {
                return ['mn' => $mn, 'L' => ['n' => $name($a), 'c' => '', 'f' => '', 's' => (string)$sa, 'so' => '', 'w' => $sa > $sb],
                        'R' => ['n' => $name($b), 'c' => '', 'f' => '', 's' => (string)$sb, 'so' => '', 'w' => $sb > $sa]];
            };
            return ['eventName' => gfx_air('DemoEvent', $lang), 'mode' => 'S', 'from' => 4, 'phases' => [
                ['ph' => 4, 'label' => gfx_phase_label(4, $lang), 'matches' => [$mk(8, 0, 7, 6, 2), $mk(10, 3, 4, 6, 4), $mk(12, 2, 5, 7, 3), $mk(14, 1, 6, 6, 0)]],
                ['ph' => 2, 'label' => gfx_phase_label(2, $lang), 'matches' => [$mk(4, 0, 3, 6, 4), $mk(6, 2, 1, 5, 6)]],
                ['ph' => 1, 'label' => gfx_phase_label(1, $lang), 'matches' => [$mk(2, 3, 2, 6, 5)]],
                ['ph' => 0, 'label' => gfx_phase_label(0, $lang), 'matches' => [$mk(0, 0, 1, 0, 0)]],
            ], 'cur' => 0];
        case 'ranking':
            $rows = [];
            foreach ($people as $i => $pp) {
                $rows[] = ['r' => (string)($i + 1), 'n' => $name($i), 'c' => $pp[2], 'f' => '', 's' => (string)(670 - $i * 4), 'g' => (string)(30 - $i), 'x' => (string)(12 - $i)];
            }
            return ['eventName' => gfx_air('DemoEvent', $lang), 'kind' => $v === 'final' ? 'final' : 'qual', 'team' => 0, 'rows' => $rows];
        case 'podium': case 'medals': case 'flags':
            return ['eventName' => gfx_air('DemoEvent', $lang), 'list' => [
                ['r' => 1, 'n' => $name(0), 'c' => $people[0][2], 'm' => [], 'code' => '', 'f' => ''],
                ['r' => 2, 'n' => $name(1), 'c' => $people[1][2], 'm' => [], 'code' => '', 'f' => ''],
                ['r' => 3, 'n' => $name(3), 'c' => $people[3][2], 'm' => [], 'code' => '', 'f' => ''],
            ]];
        case 'ceremony':
            return ['eventName' => gfx_air('DemoEvent', $lang), 'title' => ''];
        case 'schedule':
            $rows = [];
            foreach ([['10:00', 4, 0, 7], ['10:20', 4, 3, 4], ['11:00', 2, 0, 3], ['14:00', 1, 3, 2], ['14:30', 0, 0, 1]] as $k => $r) {
                $rows[] = ['h' => $r[0], 'ev' => gfx_air('DemoEvent', $lang), 'ph' => gfx_phase_label($r[1], $lang), 'L' => $name($r[2]), 'R' => $name($r[3]),
                    'st' => $k < 3 ? 'done' : ($k === 4 ? 'live' : ''), 'res' => $k < 3 ? '6-2' : ''];
            }
            return ['day' => date('Y-m-d'), 'from' => '', 'to' => '', 'rows' => $rows];
        case 'comp':
            return ['title' => gfx_air('DemoVenue', $lang), 'sub' => gfx_air('DemoPlace', $lang), 'from' => date('Y-m-d'), 'to' => date('Y-m-d', time() + 86400),
                'logoL' => $theme['logo'], 'logoR' => ''];
        case 'presenters':
            return ['list' => [['name' => $name(5), 'title' => gfx_air('DemoTitle', $lang)], ['name' => $name(6), 'title' => gfx_air('DemoTitle2', $lang)]]];
        case 'text': case 'textfull':
            return ['title' => gfx_air('DemoTextTitle', $lang), 'sub' => '', 'lines' => [gfx_air('DemoText1', $lang), gfx_air('DemoText2', $lang)]];
        case 'officials': case 'officialsfull':
            $line = get_text('LineJudge', 'Tournament', null, false, false, $lang, false);
            $target = get_text('TargetJudge', 'Tournament', null, false, false, $lang, false);
            $judge = get_text('Judge', 'Tournament', null, false, false, $lang, false);
            $people = [];
            $dosPost = get_text('Dos', 'Tournament', null, false, false, $lang, false);
            foreach ([[8, $line], [9, $target], [7, $dosPost], [10, $judge]] as $one) {
                $people[] = ['n' => $name($one[0]), 'family' => '', 'given' => '', 'club' => gfx_air('DemoPlace', $lang), 'flag' => '', 'post' => $one[1]];
            }
            if ($g === 'officialsfull') {
                $chair = get_text('ChairmanJudge', 'Tournament', null, false, false, $lang, false);
                $dos = get_text('Dos', 'Tournament', null, false, false, $lang, false);
                $board = [];
                foreach ([[8, $chair], [9, $judge], [10, $judge], [6, $judge]] as $one) {
                    $board[] = ['n' => $name($one[0]), 'family' => '', 'given' => '', 'club' => gfx_air('DemoPlace', $lang), 'flag' => '', 'post' => $one[1]];
                }
                return ['which' => $v, 'groups' => [['g' => 'judge', 'list' => $board],
                    ['g' => 'dos', 'list' => [['n' => $name(7), 'family' => '', 'given' => '', 'club' => '', 'flag' => '', 'post' => $dos]]]]];
            }
            return ['eventName' => gfx_air('DemoEvent', $lang), 'phase' => gfx_phase_label(0, $lang), 'title' => '', 'list' => array_slice($people, 0, 3)];
        case 'weather':
            return ['temp' => '21', 'unit' => 'C', 'sky' => 'sunwind', 'text' => gfx_air('DemoPlace', $lang), 'windSpeed' => '12', 'windUnit' => 'km/h', 'windDir' => 'SW'];
        case 'logo':
            return gfx_logo_data($v, $theme, $theme['logo']);
        case 'clip':
            return ['url' => '', 'loop' => false];
    }
    return [];
}

/**
 * Zones of a demonstration picture, from "graphic:variant,graphic:variant".
 *
 * @param string $list
 * @param array $theme
 * @return array
 */
function gfx_demo_zones($list, array $theme) {
    $catalog = gfx_catalog();
    $zones = [];
    foreach (explode(',', $list) as $one) {
        $parts = explode(':', $one);
        $g = $parts[0] ?? '';
        if (!isset($catalog[$g])) continue;
        $v = gfx_pick($parts[1] ?? '', $catalog[$g]['v']);
        $zones[$catalog[$g]['zone']] = ['id' => 'demo-' . $g . '-' . $v, 'g' => $g, 'v' => $v, 'p' => ['step' => 'up'], 'data' => gfx_demo_data($g, $v, $theme)];
    }
    return $zones;
}

/**
 * Sample wind and timing.
 *
 * @param int $now Milliseconds.
 * @return array
 */
function gfx_demo_live($now) {
    return [
        'wind'   => ['speed' => 2.4, 'dir' => 135, 'unit' => 'm/s', 'at' => $now],
        'timing' => ['time' => 14, 'side' => 'Left', 'color' => 'green', 'at' => $now],
    ];
}
