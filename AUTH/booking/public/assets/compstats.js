/*
 * public/stats-comp.php — the archer's statistics on one competition, drawn in the browser from the
 * figures the page carries (data-cs): points end by end (target by target on a course) against
 * the competition, the category and an archer picked in the list; success zone at the percentage
 * the archer sets, for the qualification and for the duels (assets/zone.js).
 */
(function () {
  var root = document.getElementById('bk-cs');
  if (!root) return;
  var D;
  try { D = JSON.parse(root.getAttribute('data-cs')); } catch (e) { return; }
  var T = D.t, S = D.series;
  var ORDER = ['me', 'comp', 'cat', 'pick'];   // colour follows the series, never its rank
  var shown = { me: true, comp: !!S.comp, cat: !!S.cat, pick: false };
  var NS = 'http://www.w3.org/2000/svg';

  function el(tag, attrs, parent) {
    var n = document.createElementNS(NS, tag);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(n);
    return n;
  }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function fmt(v, dec) {
    if (v === null || v === undefined) return '—';
    var p = Number(v).toFixed(dec === undefined ? 1 : dec).split('.');
    return p[0].replace(/\B(?=(\d{3})+(?!\d))/g, T.thousands) + (p[1] ? T.dec + p[1] : '');
  }
  function active() { return ORDER.filter(function (k) { return shown[k] && S[k]; }); }

  // ---- Points end by end: every distance in a row, a gap between two distances. ----
  var slots = [];   // {d, e, x}
  D.dists.forEach(function (dd, i) {
    if (i > 0) slots.push(null);
    for (var e = 0; e < dd.n; e++) slots.push({ d: dd.d, e: e, label: dd.label });
  });
  function val(k, s) {
    var ends = S[k] && S[k].ends && S[k].ends[s.d];
    var v = ends ? ends[s.e] : null;
    return v === undefined ? null : v;
  }

  var chart = document.getElementById('bk-cs-chart');
  var allSlots = slots, curDist = 0, dtabs = document.getElementById('bk-cs-dtabs');
  // On a phone, one distance at a time behind tabs (Series 1, Series 2…); every distance otherwise.
  function viewSlots() {
    var tabs = window.BkPhone && window.BkPhone() && D.dists.length > 1;
    if (dtabs) {
      dtabs.hidden = !tabs;
      if (tabs) window.BkTabs(dtabs, D.dists.map(function (dd, i) { return T.tab.replace('{$a}', i + 1); }), curDist,
        function (i) { curDist = i; drawChart(); });
    }
    if (!tabs) return allSlots;
    var d = D.dists[Math.min(curDist, D.dists.length - 1)].d;
    return allSlots.filter(function (s) { return s && s.d === d; });
  }
  function drawChart() {
    if (!chart) return;
    var slots = viewSlots();
    var W = Math.max(280, chart.clientWidth || 600), H = 260, L = 38, R = 10, Tp = 12, B = 30;
    chart.innerHTML = '';
    var keys = active(), lo = Infinity, hi = -Infinity;
    slots.forEach(function (s) {
      if (!s) return;
      keys.forEach(function (k) { var v = val(k, s); if (v !== null) { lo = Math.min(lo, v); hi = Math.max(hi, v); } });
    });
    if (hi === -Infinity) return;
    // The scale stops at the most an end of the distances shown can score (arrows per end × best arrow).
    var cap = 0, shownD = {};
    slots.forEach(function (s) { if (s) shownD[s.d] = true; });
    D.dists.forEach(function (dd) { if (shownD[dd.d] && dd.max) cap = Math.max(cap, dd.max); });
    var ax = window.BkAxis(lo, hi, cap), yMin = ax.min, yMax = ax.max;
    var n = slots.length, step = (W - L - R) / Math.max(1, n - 1);
    function X(i) { return L + (n === 1 ? (W - L - R) / 2 : i * step); }
    function Y(v) { return Tp + (H - Tp - B) * (1 - (v - yMin) / (yMax - yMin)); }
    var svg = el('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': root.querySelector('h2').textContent }, chart);

    // Recessive grid and axes, one line per graduation.
    ax.ticks.forEach(function (v) {
      var y = Y(v);
      el('line', { x1: L, x2: W - R, y1: y, y2: y, class: 'bk-cs-grid' }, svg);
      el('text', { x: L - 6, y: y + 4, class: 'bk-cs-axis', 'text-anchor': 'end' }, svg).textContent = fmt(v, 0);
    });
    var every = Math.max(1, Math.ceil(n / Math.floor((W - L - R) / 26)));
    slots.forEach(function (s, i) {
      if (!s || (s.e % every !== 0 && s.e !== 0)) return;
      el('text', { x: X(i), y: H - B + 16, class: 'bk-cs-axis', 'text-anchor': 'middle' }, svg).textContent = s.e + 1;
    });
    // Lines (2 px), markers; the archer's own line drawn last, on top.
    keys.slice().reverse().forEach(function (k) {
      var cls = 'bk-cs-s-' + k, d = '', pen = false;
      slots.forEach(function (s, i) {
        var v = s ? val(k, s) : null;
        if (v === null) { pen = false; return; }
        d += (pen ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(v).toFixed(1);
        pen = true;
      });
      el('path', { d: d, class: 'bk-cs-line ' + cls }, svg);
      slots.forEach(function (s, i) {
        var v = s ? val(k, s) : null;
        if (v !== null && k === 'me') el('circle', { cx: X(i), cy: Y(v), r: 4, class: 'bk-cs-dot ' + cls }, svg);
      });
    });

    // Hover: crosshair and the values of the end under the pointer.
    var cross = el('line', { y1: Tp, y2: H - B, class: 'bk-cs-cross', visibility: 'hidden' }, svg);
    var tip = document.createElement('div');
    tip.className = 'bk-cs-tip'; tip.hidden = true;
    chart.appendChild(tip);
    var hit = el('rect', { x: L - step / 2, y: Tp, width: W - L - R + step, height: H - Tp - B, fill: 'transparent' }, svg);
    function at(evt) {
      var r = svg.getBoundingClientRect(), px = (evt.touches ? evt.touches[0].clientX : evt.clientX) - r.left;
      var i = Math.round((px - L) / (step || 1));
      if (i < 0 || i >= n || !slots[i]) { leave(); return; }
      var s = slots[i];
      cross.setAttribute('x1', X(i)); cross.setAttribute('x2', X(i)); cross.setAttribute('visibility', 'visible');
      var h = '<b>' + esc(T.end.replace('{$a}', s.e + 1)) + '</b>' + (D.dists.length > 1 ? '<br><small>' + esc(s.label) + '</small>' : '');
      keys.forEach(function (k) {
        h += '<div><i class="bk-cs-sw bk-cs-s-' + k + '"></i>' + esc(S[k].name) + ' : <b>' + fmt(val(k, s), k === 'me' || k === 'pick' ? 0 : 1) + '</b></div>';
      });
      tip.innerHTML = h; tip.hidden = false;
      var left = Math.min(Math.max(0, X(i) + 12), W - tip.offsetWidth - 4);
      if (X(i) + 12 + tip.offsetWidth > W) left = Math.max(0, X(i) - 12 - tip.offsetWidth);
      tip.style.left = left + 'px'; tip.style.top = '8px';
    }
    function leave() { cross.setAttribute('visibility', 'hidden'); tip.hidden = true; }
    hit.addEventListener('mousemove', at);
    hit.addEventListener('touchstart', at, { passive: true });
    hit.addEventListener('touchmove', at, { passive: true });
    hit.addEventListener('mouseleave', leave);
  }

  // Legend: always there with two series or more; identity never by colour alone.
  function drawLegend() {
    var box = document.getElementById('bk-cs-legend'), keys = active();
    if (!box) return;
    box.innerHTML = keys.length < 2 ? '' : keys.map(function (k) {
      return '<span><i class="bk-cs-sw bk-cs-s-' + k + '"></i>' + esc(S[k].name)
        + (S[k].avg !== null ? ' <small>(' + fmt(S[k].avg, 2) + ' / ' + esc(T.pts) + ')</small>' : '') + '</span>';
    }).join('');
  }

  // ---- Success zones (assets/zone.js): the qualification, and the duels when the archer shot some. ----
  var zones = [];
  Array.prototype.forEach.call(root.querySelectorAll('.bk-zone-box'), function (b) {
    var kind = b.getAttribute('data-zone');
    var src = kind === 'd' ? D.duels : { face: D.face, series: S };
    if (!src || !window.BkZone) return;
    zones.push(window.BkZone(b, { face: src.face, series: src.series, order: ORDER, shown: function (k) { return shown[k]; },
      store: kind === 'd' ? 'bk_cs_zone_d' : 'bk_cs_zone', deerImg: D.deerImg, bslImg: D.bslImg, t: T, dec: T.dec,
      thousands: T.thousands, uid: 'bk-cs-z' + kind }));
  });
  function drawZone() { zones.forEach(function (r) { r(); }); }

  // ---- Table: a column for the archer picked. ----
  function tableColumn() {
    var tb = document.getElementById('bk-cs-table');
    if (!tb) return;
    Array.prototype.forEach.call(tb.querySelectorAll('.bk-cs-pickcol'), function (c) { c.parentNode.removeChild(c); });
    Array.prototype.forEach.call(tb.querySelectorAll('tr.bk-cs-dist th'), function (c) {
      if (!c.getAttribute('data-span')) c.setAttribute('data-span', c.colSpan);
      c.colSpan = parseInt(c.getAttribute('data-span'), 10);
    });
    if (!shown.pick || !S.pick) return;
    var head = tb.querySelector('thead tr'), th = document.createElement('th');
    th.className = 'num bk-cs-pickcol'; th.textContent = S.pick.name; head.appendChild(th);
    var i = 0;
    var flat = slots.filter(function (s) { return !!s; });
    Array.prototype.forEach.call(tb.querySelectorAll('tbody tr'), function (tr) {
      if (tr.classList.contains('bk-cs-dist')) { var c = tr.querySelector('th'); c.colSpan = c.colSpan + 1; return; }
      var td = document.createElement('td'), s = flat[i++];
      td.className = 'num bk-cs-pickcol'; td.textContent = s ? fmt(val('pick', s), 0) : '—';
      tr.appendChild(td);
    });
  }

  function redraw() { drawLegend(); drawChart(); drawZone(); tableColumn(); }

  Array.prototype.forEach.call(root.querySelectorAll('input[data-series]'), function (c) {
    c.addEventListener('change', function () { shown[c.getAttribute('data-series')] = c.checked; redraw(); });
  });
  var pick = document.getElementById('bk-cs-pick');
  if (pick) pick.addEventListener('change', function () {
    if (!pick.value) { shown.pick = false; S.pick = null; redraw(); return; }
    var x = new XMLHttpRequest();
    x.open('GET', D.cmpUrl + encodeURIComponent(pick.value));
    x.onload = function () {
      var j = null;
      try { j = JSON.parse(x.responseText); } catch (e) {}
      if (!j || j.error !== 0) { alert(j && j.msg ? j.msg : T.err); return; }
      S.pick = j.series; shown.pick = true; redraw();
    };
    x.send();
  });
  var rt;
  window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(drawChart, 150); });
  redraw();
})();
