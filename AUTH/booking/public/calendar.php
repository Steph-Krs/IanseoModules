<?php
/**
 * public/calendar.php — calendar of the open competitions, as a monthly GRID.
 *
 * Density kept under control by a filter: discipline (picture) + region (by default the
 * licensee's). The grid only shows what an organiser explicitly opened (bk_comp_calendar);
 * eligibility is checked again at registration (this screen informs, it does not allow).
 */
require_once __DIR__ . '/boot.php';
require_once dirname(__DIR__) . '/lib/competition.php';
require_once dirname(__DIR__) . '/lib/registration.php';

$archer = bk_require_archer();

// Region of the licensee (first 2 digits of their club's agreement number), read again from
// the licence file (they may have changed club).
$club = $archer->BaClubCode;
$q = safe_r_sql("SELECT LueCountry FROM LookUpEntries
    WHERE LueCode = " . StrSafe_DB($archer->BaLicence) . " ORDER BY LueDefault DESC LIMIT 1");
if ($r = safe_fetch($q)) $club = $r->LueCountry;
$archerRegion = strtoupper(substr((string) $club, 0, 2));   // bytes: ASCII agreement number

$facets = bk_comp_facets();
$labels = bk_disc_labels();

// Active filters: discipline (remembered, shared with the map) and region (below).
$disc = bk_disc_filter($facets);

// Region: the choice is remembered for the next visit (cookie). Default = the licensee's
// region AS LONG AS no choice was made here. Sentinel 'ALL' = "All" (different from "not
// chosen yet") so that "All" can be remembered — it used to fall back on the licensee's
// region as soon as a competition was open there.
$rcookie = 'bk_cal_region';
if (isset($_GET['region'])) {
    // bytes: a region code is ASCII digits
    $raw = strtoupper(trim((string) $_GET['region']));
    // bytes: reduced to ASCII letters and digits first.
    $region = ($raw === 'ALL' || $raw === '') ? '' : substr(preg_replace('/[^0-9A-Za-z]/', '', $raw), 0, 2);
    @setcookie($rcookie, ($region === '' ? 'ALL' : $region), time() + 31536000, $CFG->ROOT_DIR ?: '/');
    $_COOKIE[$rcookie] = $region === '' ? 'ALL' : $region;
} elseif (!empty($_COOKIE[$rcookie])) {
    $raw = strtoupper(substr((string) $_COOKIE[$rcookie], 0, 3));   // bytes: our own ASCII value
    $region = ($raw === 'ALL') ? '' : substr($raw, 0, 2);
} else {
    $region = $archerRegion;
    // First visit, region without any open competition → All (no silent emptiness).
    if ($region !== '' && !isset($facets['regions'][$region])) $region = '';
}
$regionParam = $region === '' ? 'ALL' : $region;   // value passed in the URLs

// Competitions matching the filters (all dates), sorted by date
$comps = bk_comp_calendar(array('disc' => $disc, 'region' => $region));

// Competitions this archer already booked (badge on the tile)
$already = array();
foreach (bk_my_registrations($archer->BaLicence) as $r) $already[intval($r->BrTournament)] = true;

// Month shown: the current one, or the month of the first competition to come
$today = bk_today();   // server-zone date (date() alone is UTC on these pages)
$ym = (new DateTime($today))->format('Y-m');
if (isset($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $_GET['month'])) {
    $ym = $_GET['month'];
} else {
    foreach ($comps as $c) {
        // bytes: ASCII dates.
        if (substr($c->ToWhenTo, 0, 10) >= $today) {
            $m = substr($c->ToWhenFrom, 0, 7);
            if ($m > $ym) $ym = $m;
            break;
        }
    }
}
$firstTs     = strtotime($ym . '-01');
$daysInMonth = (int) date('t', $firstTs);
$leading     = ((int) date('N', $firstTs)) - 1;     // 0 = Monday
$monthName = function ($ts) { return bk_t('Month' . (int) date('n', $ts)); };

// Competitions per day of the month (YYYY-MM-DD string comparison)
$byDay = array();
foreach ($comps as $c) {
    $from = substr($c->ToWhenFrom, 0, 10);   // bytes: ASCII dates
    $to   = substr($c->ToWhenTo, 0, 10);
    for ($d = 1; $d <= $daysInMonth; $d++) {
        $day = sprintf('%s-%02d', $ym, $d);
        if ($day >= $from && $day <= $to) $byDay[$d][] = $c;
    }
}
$shownThisMonth = 0;
foreach ($byDay as $l) $shownThisMonth += count($l);   // >0 = at least one competition this month

// Rendered as a GRID OF CELLS + bars on top: a competition over several days spans from its
// first to its last cell. Each row is complete (Monday→Sunday): days of the neighbouring
// months are shown (faded) to fill the row. cellDate: date Y-m-d at the 0-based position of
// the grid (date arithmetic, safe across daylight saving — never adding 86400 s).
$totalCells = $leading + $daysInMonth;
$weeks = (int) ceil($totalCells / 7);
$cellDate = function ($pos) use ($ym, $leading) {
    $off = $pos - $leading;
    return date('Y-m-d', strtotime("$ym-01 " . ($off >= 0 ? '+' : '') . $off . ' days'));
};

/** Keeps the filters while changing one parameter. */
function bk_cal_url($over = array())
{
    global $disc, $regionParam, $ym;
    $p = array('disc' => $disc, 'month' => $ym);
    foreach ($over as $k => $v) if ($k !== 'region') $p[$k] = $v;
    $p['disc'] = bk_disc_param((string) $p['disc']);   // always passed, so that "All" is remembered
    $p = array_filter($p, function ($v) { return $v !== '' && $v !== null; });
    // The region is ALWAYS passed (sentinel 'ALL' = All) so that it can be remembered.
    $reg = array_key_exists('region', $over) ? (string) $over['region'] : $regionParam;
    $p['region'] = $reg === '' ? 'ALL' : $reg;
    return bk_public_url('calendar.php') . '?' . http_build_query($p);
}

$prevYm = date('Y-m', strtotime($ym . '-01 -1 month'));
$nextYm = date('Y-m', strtotime($ym . '-01 +1 month'));

bk_head(bk_t('CalTitle'));

// Filters: discipline chips, region list. On a phone the chips fold behind a button next to the
// region (bk_disc_fold_btn), so that the grid comes up the page.
echo '<div class="bk-cal-filters bk-fold"><div class="bk-cal-disc" id="bk-cal-disc">'
    . '<a class="bk-dchip' . ($disc === '' ? ' on' : '') . '" href="' . bk_e(bk_cal_url(array('disc' => ''))) . '">' . bk_e(bk_t('All')) . '</a>';
foreach ($labels as $k => $lab) {
    if (empty($facets['disc'][$k])) continue;
    echo '<a class="bk-dchip' . ($disc === $k ? ' on' : '') . '" href="' . bk_e(bk_cal_url(array('disc' => $k))) . '">'
        . bk_disc_icon($k, 18) . '<span>' . bk_e($lab) . '</span></a>';
}
if (!empty($facets['para'])) {
    echo '<a class="bk-dchip' . ($disc === 'para' ? ' on' : '') . '" href="' . bk_e(bk_cal_url(array('disc' => 'para'))) . '">'
        . bk_disc_icon_para(18) . '<span>' . bk_e(bk_t('Para')) . '</span></a>';
}
echo '</div><label class="bk-cal-region">' . bk_e(bk_t('Region')) . ' <select onchange="location.href=this.value">'
    . '<option value="' . bk_e(bk_cal_url(array('region' => 'ALL'))) . '"' . ($region === '' ? ' selected' : '') . '>' . bk_e(bk_t('All')) . '</option>';
if ($region !== '' && !isset($facets['regions'][$region])) {
    echo '<option value="' . bk_e(bk_cal_url(array('region' => $region))) . '" selected>'
        . bk_e($region . ' — ' . bk_region_name($region)) . ' (0)</option>';
}
foreach ($facets['regions'] as $code => $n) {
    echo '<option value="' . bk_e(bk_cal_url(array('region' => $code))) . '"' . ($region === $code ? ' selected' : '') . '>'
        . bk_e($code . ' — ' . bk_region_name($code)) . ' (' . $n . ')</option>';
}
echo '</select></label>' . bk_disc_fold_btn($disc, 'bk-cal-disc') . '</div>';

// The map of the competitions to come, same discipline (the phone bottom bar has no room for it):
// in the month navigation on a computer, on the line of the hint under it on a phone (bk.css).
$mapBtn = function ($cls) use ($disc) {
    return '<a class="bk-btn bk-cal-mapbtn ' . $cls . '" href="' . bk_e(bk_public_url('map.php') . '?disc=' . rawurlencode(bk_disc_param($disc)))
        . '" title="' . bk_e(bk_t('CalMapTitle')) . '">' . bk_nav_icon('map') . '<span>' . bk_e(bk_t('NavMap')) . '</span></a>';
};

// Month navigation. The month shown opens a month / year picker for quick moves (script below);
// its links are real ones, rebuilt by the script when the year changes.
$pickYear = substr($ym, 0, 4);   // bytes: a Y-m date is ASCII
$pick = '<div class="bk-cal-pick" id="bk-cal-pick" role="dialog" aria-label="' . bk_e(bk_t('CalPickMonth')) . '" hidden'
    . ' data-url="' . bk_e(bk_cal_url(array('month' => '__YM__'))) . '" data-ym="' . bk_e($ym) . '"'
    // bytes: a Y-m-d date is ASCII
    . ' data-now="' . bk_e(substr($today, 0, 7)) . '">'
    . '<div class="bk-cal-pick-head">'
    . '<button type="button" data-y="-1" title="' . bk_e(bk_t('CalPrevYear')) . '" aria-label="' . bk_e(bk_t('CalPrevYear')) . '">‹</button>'
    . '<b class="bk-cal-pick-y">' . bk_e($pickYear) . '</b>'
    . '<button type="button" data-y="1" title="' . bk_e(bk_t('CalNextYear')) . '" aria-label="' . bk_e(bk_t('CalNextYear')) . '">›</button>'
    . '</div><div class="bk-cal-pick-grid">';
for ($mo = 1; $mo <= 12; $mo++) {
    $mm = sprintf('%02d', $mo);
    $pick .= '<a data-m="' . $mm . '" class="' . ($pickYear . '-' . $mm === $ym ? 'on' : '') . '"'
        . ' href="' . bk_e(bk_cal_url(array('month' => $pickYear . '-' . $mm))) . '">' . bk_e(bk_t('Month' . $mo)) . '</a>';
}
$pick .= '</div></div>';
echo bk_slot('calendar', array('disc' => (string) ($disc ?? ''), 'region' => (string) ($region ?? '')));
// Three columns, the outer two of equal width: the month stays in the middle of the page whatever
// stands on its right (map button and next month).
echo '<div class="bk-cal-nav">'
    . '<div class="bk-cal-nav-l"><a class="bk-btn" href="' . bk_e(bk_cal_url(array('month' => $prevYm))) . '">← ' . bk_e($monthName(strtotime($prevYm . '-01'))) . '</a></div>'
    . '<div class="bk-cal-titlebox"><button type="button" class="bk-cal-title" id="bk-cal-pick-btn" aria-haspopup="dialog"'
    . ' aria-expanded="false" aria-controls="bk-cal-pick" title="' . bk_e(bk_t('CalPickMonth')) . '">'
    . '<span class="bk-cal-when"><span class="bk-cal-year">' . bk_e($pickYear) . '</span>' . bk_e($monthName($firstTs))
    . ' <span class="bk-caret" aria-hidden="true">▾</span></span></button>' . $pick . '</div>'
    . '<div class="bk-cal-nav-r">' . $mapBtn('bk-cal-map-pc')
    . '<a class="bk-btn" href="' . bk_e(bk_cal_url(array('month' => $nextYm))) . '">' . bk_e($monthName(strtotime($nextYm . '-01'))) . ' →</a></div>'
    . '</div>';

// Hint line: its message on the left, the map button on the right on a phone.
$hintRow = function ($msg) use ($mapBtn) {
    return '<div class="bk-cal-hintrow' . ($msg === '' ? ' bk-cal-hintrow-empty' : '') . '">'
        . ($msg !== '' ? '<p class="bk-hint">' . bk_e($msg) . '</p>' : '<span></span>') . $mapBtn('bk-cal-map-ph') . '</div>';
};
if (!$comps) {
    echo $hintRow('') . '<p class="bk-empty">' . bk_e(bk_t('CalNone')) . '</p>';
} else {
    echo $hintRow($shownThisMonth ? '' : bk_t('CalNothingMonth'));
    echo '<div class="bk-cal-month"><div class="bk-cal-dows">';
    for ($j = 1; $j <= 7; $j++) echo '<div class="bk-cal-dow">' . bk_e(bk_t('Dow' . $j)) . '</div>';
    echo '</div>';
    for ($w = 0; $w < $weeks; $w++) {
        // Dates of the 7 columns of the week (neighbouring months included).
        $colDate = array();
        for ($col = 1; $col <= 7; $col++) $colDate[$col] = $cellDate($w * 7 + ($col - 1));
        // Competition segments present in this week (limited to its 7 cells).
        $segs = array();
        foreach ($comps as $c) {
            $from = substr($c->ToWhenFrom, 0, 10);   // bytes: ASCII dates
            $to   = substr($c->ToWhenTo, 0, 10);
            $sc = null; $ec = null;
            for ($col = 1; $col <= 7; $col++) {
                $d = $colDate[$col];
                if ($d >= $from && $d <= $to) { if ($sc === null) $sc = $col; $ec = $col; }
            }
            if ($sc === null) continue;
            $segs[] = array('c' => $c, 'sc' => $sc, 'len' => $ec - $sc + 1,
                'contl' => ($from < $colDate[$sc]), 'contr' => ($to > $colDate[$ec]));
        }
        // Lanes (stacking without overlapping columns): they decide the height of the cells.
        usort($segs, function ($a, $b) { return $a['sc'] - $b['sc']; });
        $lanes = array();
        foreach ($segs as &$sg) {
            $end = $sg['sc'] + $sg['len'] - 1; $put = null;
            foreach ($lanes as $li => $occ) {
                $ok = true;
                foreach ($occ as $r) if (!($sg['sc'] > $r[1] || $end < $r[0])) { $ok = false; break; }
                if ($ok) { $put = $li; break; }
            }
            if ($put === null) { $put = count($lanes); $lanes[$put] = array(); }
            $lanes[$put][] = array($sg['sc'], $end); $sg['lane'] = $put;
        }
        unset($sg);

        echo '<div class="bk-cal-week" style="--lanes:' . intval(count($lanes)) . '"><div class="bk-cal-cells">';
        for ($col = 1; $col <= 7; $col++) {
            $d = $colDate[$col];
            $inMonth = (substr($d, 0, 7) === $ym);   // bytes: ASCII date
            $we = in_array((int) date('N', strtotime($d)), array(6, 7));
            $cls = ($inMonth ? '' : ' bk-cal-other') . ($d === $today ? ' bk-cal-today' : ($we ? ' bk-cal-we' : ''));
            echo '<div class="bk-cal-cell' . $cls . '"><span class="bk-cal-num">' . (int) substr($d, 8, 2) . '</span></div>';
        }
        echo '</div>';
        if ($segs) {
            echo '<div class="bk-cal-overlay">';
            foreach ($segs as $sg) {
                $c = $sg['c'];
                $dd  = bk_comp_discipline($c->ToType, $c->ToTypeSubRule, $c->ToTypeName);
                // The town alone: the place and the name are too long for a bar (both in the title).
                $lab = trim((string) $c->ToVenue) ?: (trim((string) $c->ToWhere) ?: $c->ToName);
                echo '<a class="bk-cal-comp bk-cal-bar' . ($sg['len'] === 1 ? ' bk-cal-single' : '')
                    . (isset($already[intval($c->ToId)]) ? ' bk-cal-in' : '') . ($sg['contl'] ? ' bk-cal-contl' : '')
                    . ($sg['contr'] ? ' bk-cal-contr' : '') . '"'
                    . ' style="grid-column: ' . intval($sg['sc']) . ' / span ' . intval($sg['len']) . '; grid-row: ' . (intval($sg['lane']) + 1) . '"'
                    . ' href="' . bk_e(bk_public_url('competition.php?t=' . intval($c->ToId))) . '"'
                    . ' title="' . bk_e($c->ToName . ' — ' . $c->ToWhere) . '">'
                    . '<span class="bk-cal-ic">' . bk_disc_icon($dd['key'], 16) . ($dd['para'] ? bk_disc_icon_para(12) : '')
                    . (($butt = bk_butt_of($c)) ? bk_butt_icons($butt, 13, bk_butt_name($butt)) : '') . '</span>'
                    . '<span class="bk-cal-loc">' . bk_e($lab) . '</span></a>';
            }
            echo '</div>';
        }
        echo '</div>';
    }
    echo '</div><p class="bk-hint" id="bk-cal-foot">' . bk_e(bk_t('CalClickHint'))
        . ($region !== '' || $disc !== ''
            ? ' <a href="' . bk_e(bk_cal_url(array('disc' => '', 'region' => ''))) . '">' . bk_e(bk_t('CalSeeAll')) . '</a>.' : '')
        . '</p>';
}

echo '<div id="bk-preview" class="bk-modal" hidden><div class="bk-modal-backdrop" data-close></div>'
    . '<div class="bk-modal-sheet" role="dialog" aria-modal="true" aria-label="' . bk_e(bk_t('CompDetailAria')) . '">'
    . '<button type="button" class="bk-modal-x" data-close aria-label="' . bk_e(bk_t('Close')) . '">×</button>'
    . '<div class="bk-modal-body"></div>'
    . '<div class="bk-modal-hint" aria-hidden="true"><span>' . bk_e(bk_t('ScrollMore')) . '</span></div></div></div>';
?>
<script>
// Month / year picker under the month shown: a year chosen with the arrows, then a month. Everything is
// looked up when it is used: another month brings another picker (below).
(function () {
  var year = 0;
  function box() { return document.getElementById('bk-cal-pick'); }
  function draw() {
    var pick = box(), url = pick.getAttribute('data-url'), cur = pick.getAttribute('data-ym'), now = pick.getAttribute('data-now');
    pick.querySelector('.bk-cal-pick-y').textContent = year;
    Array.prototype.forEach.call(pick.querySelectorAll('[data-m]'), function (a) {
      var ym = year + '-' + a.getAttribute('data-m');
      a.href = url.replace('__YM__', ym);
      a.classList.toggle('on', ym === cur);
      a.classList.toggle('now', ym === now);
    });
  }
  function open(yes) {
    if (yes) { year = parseInt(box().getAttribute('data-ym').slice(0, 4), 10); draw(); }
    box().hidden = !yes;
    document.getElementById('bk-cal-pick-btn').setAttribute('aria-expanded', yes ? 'true' : 'false');
  }
  document.addEventListener('click', function (e) {
    var pick = box(), t = e.target, y;
    if (!pick || !t.closest) return;
    if (t.closest('#bk-cal-pick-btn')) open(pick.hidden);
    else if ((y = t.closest('#bk-cal-pick [data-y]'))) { year += parseInt(y.getAttribute('data-y'), 10); draw(); }
    else if (!pick.hidden && !t.closest('#bk-cal-pick')) open(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && box() && !box().hidden) { open(false); document.getElementById('bk-cal-pick-btn').focus(); }
  });
})();
// Another month: the same address, read in the background, and only the grid, its title and the links
// change, so that the month slides to the next one. The cells are kept and filled again. Months already
// seen are not asked again during the visit. Without all this, or when anything fails, the links load the page.
(function () {
  var month = document.querySelector('.bk-cal-month');
  if (!month || !window.fetch || !window.DOMParser || !window.Promise || !(window.history && history.pushState)) return;
  var shown = location.pathname + location.search, wanted = '', run = 0, seen = {};
  var one = function (q, d) { return (d || document).querySelector(q); };
  var all = function (q, d) { return Array.prototype.slice.call((d || document).querySelectorAll(q)); };
  function moving() { return all('.bk-cal-num, .bk-cal-overlay', month).concat(all('.bk-cal-when')); }
  function load(url) {
    if (seen[url]) return Promise.resolve(seen[url]);
    return fetch(url, { credentials: 'same-origin' }).then(function (r) {
      if (!r.ok) throw 0;
      return r.text();
    }).then(function (html) {
      var d = new DOMParser().parseFromString(html, 'text/html');
      if (!one('.bk-cal-month', d) || !one('#bk-cal-pick', d)) throw 0;       // signed out meanwhile…
      return (seen[url] = d);
    });
  }
  function fill(d) {
    var focus = document.activeElement, back = '';
    if (focus && focus.closest('.bk-cal-nav')) {
      back = focus.closest('.bk-cal-nav-l') ? '.bk-cal-nav-l a' : (focus.closest('.bk-cal-nav-r') ? '.bk-cal-nav-r a:last-child' : '#bk-cal-pick-btn');
    }
    ['.bk-cal-disc', '.bk-cal-region', '.bk-cal-nav', '.bk-cal-hintrow', '#bk-cal-foot'].forEach(function (q) {
      var a = one(q), b = one(q, d);
      if (!a || !b) return;
      if (q === '.bk-cal-hintrow') a.className = b.className;
      a.innerHTML = b.innerHTML;
    });
    var was = all('.bk-cal-week', month), is = all('.bk-cal-week', d);
    is.forEach(function (w, i) {
      if (!was[i]) { month.appendChild(document.importNode(w, true)); return; }
      var cells = all('.bk-cal-cell', was[i]), over = one('.bk-cal-overlay', was[i]), next = one('.bk-cal-overlay', w);
      was[i].style.cssText = w.style.cssText;
      all('.bk-cal-cell', w).forEach(function (c, j) { cells[j].className = c.className; cells[j].innerHTML = c.innerHTML; });
      if (over) was[i].removeChild(over);
      if (next) was[i].appendChild(document.importNode(next, true));
    });
    was.slice(is.length).forEach(function (w) { month.removeChild(w); });
    if (back && one(back)) one(back).focus({ preventScroll: true });
  }
  function go(url, push) {
    var M = window.AutMotion, n = ++run, dir, path = url.replace(/^https?:\/\/[^\/]+/, '').replace(/#.*$/, '');
    dir = ((path.match(/[?&]month=(\d{4}-\d{2})/) || [])[1] || '') < one('#bk-cal-pick').getAttribute('data-ym') ? -1 : 1;
    wanted = path;
    month.setAttribute('aria-busy', 'true');
    month.classList.add('bk-cal-run');
    Promise.all([load(path), M ? M.out(moving(), dir) : 0]).then(function (r) {
      if (n !== run) return;
      var change = function () { fill(r[0]); };
      if (M) M.resize(month, function () { M.flip(all('.bk-cal-dows, .bk-cal-week', month), change); }); else change();
      shown = path; wanted = '';
      if (push) history.pushState({ bkMonth: 1 }, '', path);
      month.removeAttribute('aria-busy');
      return M ? M.come(moving(), dir) : 0;
    }).then(function () { if (n === run) month.classList.remove('bk-cal-run'); })
      .catch(function () { if (n === run) { if (push) location.href = url; else location.reload(); } });
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('.bk-cal-nav-l a, .bk-cal-nav-r a:last-child, .bk-cal-pick-grid a');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button) return;
    e.preventDefault();
    if (a.getAttribute('href') !== wanted) go(a.getAttribute('href'), true);
  });
  // Back and forward: the address has already changed. The preview below has its own entries, on the same address.
  window.addEventListener('popstate', function () {
    var here = location.pathname + location.search;
    if (here !== (wanted || shown)) go(here, false);
  });
})();
(function () {
  var modal = document.getElementById('bk-preview');
  if (!modal || !window.fetch) return;                 // fallback: the tiles stay links
  var body = modal.querySelector('.bk-modal-body'),
      sheet = modal.querySelector('.bk-modal-sheet'), last = null;
  var LOAD = '<p class="bk-hint">' + <?= json_encode(bk_e(bk_t('Loading')), JSON_UNESCAPED_UNICODE) ?> + '</p>';
  // Scroll hint: shown while there is content below the visible area;
  // hidden once at the bottom.
  function updateHint() {
    var more = sheet.scrollHeight - sheet.clientHeight - sheet.scrollTop > 8;
    sheet.classList.toggle('bk-can-scroll', more);
  }
  sheet.addEventListener('scroll', updateHint);
  window.addEventListener('resize', updateHint);
  var M = window.AutMotion || null;                    // transitions (assets/motion.js), when they are there
  document.addEventListener('DOMContentLoaded', function () { M = window.AutMotion || null; });
  function hide() {
    var end = function () { modal.hidden = true; body.innerHTML = ''; sheet.classList.remove('bk-can-scroll'); };
    document.body.classList.remove('bk-modal-open');
    if (M) M.hide(modal, end, true); else end();
    if (last && last.focus) last.focus();
  }
  function show(url) {
    var sep = url.indexOf('?') >= 0 ? '&' : '?';
    if (M) M.stop(modal);
    last = document.activeElement; body.innerHTML = LOAD; modal.hidden = false;
    document.body.classList.add('bk-modal-open');
    fetch(url + sep + 'embed=1', { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { if (!r.ok) throw 0; return r.text(); })
      .then(function (html) {
        var fill = function () { body.innerHTML = html; sheet.scrollTop = 0; };
        if (M) M.resize(sheet, fill); else fill();
        updateHint();
        setTimeout(updateHint, 400);                   // once the window has grown to its height
      })
      .catch(function () { window.location.replace(url); });               // fallback: full page
  }
  // The open preview is a history entry of the calendar itself (calendar.php#c<id>): the
  // phone's back button closes it, and coming back from a page opened from it (documents…)
  // reopens it. The entry keeps the calendar's address on purpose: with the competition's
  // address, a browser that reloads that entry puts the competition page in the document the
  // calendar entry shares, and the next back only changed the address bar.
  var hist = !!(window.history && history.pushState);
  function close() { if (hist && history.state && history.state.bkComp) history.back(); else hide(); }
  window.addEventListener('popstate', function (e) {
    if (e.state && e.state.bkComp) show(e.state.bkComp); else if (!modal.hidden) hide();
  });
  if (hist && history.state && history.state.bkComp && modal.hidden) show(history.state.bkComp);
  modal.addEventListener('click', function (e) { if (e.target.hasAttribute('data-close')) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) close(); });
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('.bk-cal-comp');
    if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;   // new tab: let it go
    e.preventDefault();
    var url = a.getAttribute('href'), id = (url.match(/[?&]t=(\d+)/) || [])[1] || '';
    if (hist) history.pushState({ bkComp: url }, '', location.pathname + location.search + '#c' + id);
    show(url);
  });
})();
</script>
<?php bk_foot(); ?>
