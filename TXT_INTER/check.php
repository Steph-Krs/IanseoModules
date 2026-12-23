<?php
/**
 * Step 2: which licence for each archer. Only the archers the module could not
 * recognise are asked for; the others are listed, and can be corrected. Every
 * choice is remembered for the next competitions.
 */
define('HTDOCS', dirname(__DIR__, 3));
require_once __DIR__ . '/lib/boot.php';

$id = intval($_REQUEST['comp'] ?? 0);
$d = txi_store_get('comp' . $id);
if (!$d || txi_wa_missing($d)) {
    header('Location: load.php?comp=' . $id);
    exit;
}

$bad = [];
$err = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // pick[athlete] = proposed licence, '-' to leave out, 'other' to use the number typed in lic[athlete].
    $people = array_flip(array_column($d['archers'], 'wa'));
    $links = [];
    $typed = [];
    foreach ((array)($_POST['pick'] ?? []) as $wa => $v) {
        $v = (string)$v;
        if (!isset($people[$wa])) continue;
        if ($v === '-') $links[$wa] = '';
        elseif ($v === 'other') $typed[$wa] = (string)($_POST['lic'][$wa] ?? '');
        elseif ($v !== '') $typed[$wa] = $v;
    }
    foreach ((array)($_POST['lic'] ?? []) as $wa => $v) {
        if (!isset($people[$wa]) || isset($_POST['pick'][$wa])) continue;
        if (trim((string)$v) === '') $links[$wa] = '';
        else $typed[$wa] = (string)$v;
    }
    foreach ($typed as $wa => $v) $typed[$wa] = preg_replace('/[^0-9A-Z]/', '', mb_strtoupper($v));
    $rows = txi_licence_rows(array_filter($typed));
    foreach ($typed as $wa => $v) {
        if (isset($rows[$v])) $links[$wa] = $v;
        else $bad[$wa] = $v;
    }
    if ($links) txi_links_save($links, true);
    if (!$bad) {
        $r = txi_build($id);
        if (!isset($r['error'])) {
            header('Location: file.php?comp=' . $id);
            exit;
        }
        $err = txi_text($r['error']);
    } else {
        $err = txi_text('ErrLicence', implode(', ', array_map(function ($v) { return $v !== '' ? $v : '—'; }, $bad)));
    }
}

$match = txi_match($d);
$groups = ['ask' => [], 'abroad' => [], 'ok' => [], 'out' => []];
$seen = [];
foreach ($d['archers'] as $a) {
    if (isset($seen[$a['wa']])) continue;
    $seen[$a['wa']] = true;
    $s = $match[$a['wa']]['state'];
    if ($s === 'ask' && !empty($a['noc'])) $s = 'abroad';
    $groups[isset($groups[$s]) ? $s : 'ok'][] = $a;
}

// What differs from the licence; in the long list, those archers come first.
$diff = function ($a, $r) use ($d) {
    return $r ? txi_diff($a, $d['bio'][$a['wa']] ?? '', $d['sex'][$a['wa']] ?? -1, $r) : [];
};
$same = $other = [];
$anyDiff = false;
foreach ($groups['ok'] as $a) {
    if ($diff($a, $match[$a['wa']]['row'])) $other[] = $a;
    else $same[] = $a;
}
$groups['ok'] = array_merge($other, $same);

$c = $d['comp'];
$PAGE_TITLE = txi_text('PageTitle');
$JS_SCRIPT = txi_head();
include($CFG->DOCUMENT_PATH . 'Common/Templates/head.php');

// Escaped text, in orange when it differs between World Archery and the licence.
$mark = function ($html, $on) use (&$anyDiff) {
    $anyDiff = $anyDiff || $on;
    return $on ? '<span class="txi-diff">' . $html . '</span>' : $html;
};
$who = function ($a, $x) use ($d, $mark) {
    $dob = $d['bio'][$a['wa']] ?? '';
    return '<b>' . $mark(txi_esc(mb_strtoupper($a['family'])), isset($x['family'])) . ' ' . $mark(txi_esc($a['given']), isset($x['given'])) . '</b><br><span class="txi-sub">'
        . txi_esc((!empty($a['noc']) ? $a['noc'] . ' · ' : '') . $a['cat']) . '</span>'
        . ($dob !== '' ? '<span class="txi-sub"> · </span>' . $mark('<span class="txi-sub">' . txi_t('BornOn', date('d/m/Y', strtotime($dob))) . '</span>', isset($x['dob'])) : '')
        . (isset($x['sex']) ? ' ' . $mark(txi_t('Sex' . $d['sex'][$a['wa']]), true) : '')
        . '<span class="txi-sub"> · <a href="https://www.worldarchery.sport/profile/' . $a['wa'] . '" target="_blank" rel="noopener noreferrer">' . txi_t('WaProfile') . '</a></span>';
};
$line = function ($r, $x) use ($mark) {
    return txi_esc($r['licence']) . ' — ' . $mark(txi_esc($r['family']), isset($x['family'])) . ' ' . $mark(txi_esc($r['given']), isset($x['given'])) . ' '
        . $mark('<span class="txi-sub">' . txi_t('BornOn', date('d/m/Y', strtotime($r['dob']))) . '</span>', isset($x['dob']))
        . (isset($x['sex']) ? ' ' . $mark(txi_t('Sex' . $r['sex']), true) : '') . '<span class="txi-sub"> · ' . txi_esc($r['clubname']) . '</span>';
};

$out = '<div id="txi">' . txi_steps(2);
if ($err !== '') $out .= '<div class="txi-msg txi-bad">' . txi_esc($err) . '</div>';
$out .= '<form method="post" id="txi-check"><input type="hidden" name="comp" value="' . $id . '">';
$out .= '<table class="Tabella"><tr><th class="Title" colspan="2">' . txi_esc($c['name']) . '</th></tr>'
    . '<tr><td colspan="2">' . txi_esc(txi_dates($c['from'], $c['to']) . ' · ' . $c['place'] . ' · ' . txi_text('Disc' . $c['disc'])) . ' · '
    . txi_t('NArchers', count(array_filter($d['archers'], function ($a) { return empty($a['noc']); }))) . ' · <a href="load.php?comp=' . $id . '&amp;fresh=1">' . txi_t('Reload') . '</a></td></tr>';
$intro = $out;
$out = '';

foreach (['ask' => 'Ask', 'abroad' => 'Abroad'] as $g => $text) {
    if (!$groups[$g]) continue;
    $out .= '<tr><th colspan="2">' . txi_t($text . 'Title', count($groups[$g])) . '</th></tr><tr><td colspan="2" class="txi-note">' . txi_t($text . 'Help') . '</td></tr>';
    foreach ($groups[$g] as $a) {
        $m = $match[$a['wa']];
        $n = $a['wa'];
        $out .= '<tr class="txi-ask"><td>' . $who($a, count($m['proposals']) === 1 ? $diff($a, $m['proposals'][0]) : []) . ($m['lost'] !== '' ? '<br><span class="txi-sub txi-warn">' . txi_t('LostLicence', $m['lost']) . '</span>' : '') . '</td><td>';
        foreach ($m['proposals'] as $r) {
            $out .= '<label><input type="radio" name="pick[' . $n . ']" value="' . txi_esc($r['licence']) . '"> ' . $line($r, $diff($a, $r)) . '</label>';
        }
        if (!$m['proposals']) $out .= '<div class="txi-sub">' . txi_t('NoProposal') . '</div>';
        $out .= '<label><input type="radio" name="pick[' . $n . ']" value="other"> ' . txi_t('OtherLicence')
            . ' <input type="text" name="lic[' . $n . ']" size="10" value="' . txi_esc($bad[$n] ?? '') . '" class="txi-other"></label>'
            . '<label><input type="radio" name="pick[' . $n . ']" value="-"> ' . txi_t($g === 'abroad' ? 'LeaveOutAbroad' : 'LeaveOut') . '</label></td></tr>';
    }
}
if (!$d['archers']) {
    $out .= '<tr><td colspan="2" class="txi-bad">' . txi_t('ErrNoFrench') . ' <a href="index.php">' . txi_t('BackHome') . '</a></td></tr>';
} elseif (!$groups['ask'] && !$groups['abroad']) {
    $out .= '<tr><td colspan="2"><span class="txi-good">' . txi_t('AllFound') . '</span></td></tr>';
}
$out .= '</table>';

if ($d['archers']) $out .= '<p class="txi-go"><input type="submit" value="' . txi_t('MakeFile') . '">' . ($groups['ask'] || $groups['abroad'] ? ' <span class="txi-note">' . txi_t('AskSkip') . '</span>' : '')
    . (txi_tour($id) ? '<br><span class="txi-note">' . txi_t('WillReplace') . '</span>' : '') . '</p>';

foreach (['ok' => 'OkTitle', 'out' => 'OutTitle'] as $g => $title) {
    if (!$groups[$g]) continue;
    $out .= '<details' . ($bad && $g === 'ok' ? ' open' : '') . '><summary>' . txi_t($title, count($groups[$g]))
        . ($g === 'ok' && $other ? ' <span class="txi-diff">' . txi_t('NDiff', count($other)) . '</span>' : '') . '</summary><table class="Tabella"><tr><th>'
        . txi_t('ColWa') . '</th><th>' . txi_t('ColLicence') . '</th><th>' . txi_t('ColFfta') . '</th></tr>'
        . '<tr><td colspan="3" class="txi-note">' . txi_t($g . 'Help') . '</td></tr>';
    foreach ($groups[$g] as $a) {
        $r = $match[$a['wa']]['row'];
        $x = $diff($a, $r);
        $out .= '<tr><td>' . $who($a, $x) . '</td><td><input type="text" size="10" name="lic[' . $a['wa'] . ']" value="' . txi_esc($bad[$a['wa']] ?? ($r['licence'] ?? '')) . '" data-was="'
            . txi_esc($r['licence'] ?? '') . '"></td><td>' . ($r ? $line($r, $x) : '') . '</td></tr>';
    }
    $out .= '</table></details>';
}
echo $intro . ($anyDiff ? '<tr><td colspan="2"><span class="txi-diff">' . txi_t('DiffHelp') . '</span></td></tr>' : '') . $out . '</form></div>';
include($CFG->DOCUMENT_PATH . 'Common/Templates/tail.php');
