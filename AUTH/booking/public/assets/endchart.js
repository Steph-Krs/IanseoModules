/*
 * public/stats-detail.php — every shoot of the combination end by end (lib/endstats.php, data-ec): one
 * line per shoot, the average of the lines shown in a thick line, filters on the source, the dates and
 * the shoots themselves; under it the success zones of the qualification and of the duels of the shoots
 * shown (assets/zone.js). Sources are told apart by colour AND by stroke (dashes), never by colour alone.
 */
(function () {
  'use strict';
  var root = document.getElementById('bk-ec');
  if (!root) return;
  var D;
  try { D = JSON.parse(root.getAttribute('data-ec')); } catch (e) { return; }
  var T = D.t || {};
  var NS = 'http://www.w3.org/2000/svg';
  var SRC = {
    local: { label: T.srcLocal, color: '#2a78d6', dash: '' },
    wa: { label: T.srcWa, color: '#1baf7a', dash: '6 4' }
  };
  var srcOn = {}, picked = {}, dFrom = '', dTo = '', curDist = 0;
  D.shoots.forEach(function (s) { srcOn[s.src] = true; picked[s.id] = true; });

  function svgEl(tag, attrs, parent) {
    var n = document.createElementNS(NS, tag);
    Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (parent) parent.appendChild(n);
    return n;
  }
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text;
    return e;
  }
  function fmt(v, dec) {
    if (v === null || v === undefined) return '—';
    return Number(v).toFixed(dec === undefined ? 1 : dec).replace('.', T.dec || ',');
  }
  function sub(s, a) {
    Object.keys(a).forEach(function (k) { s = s.replace('{$a[' + k + ']}', a[k]); });
    return s.replace('{$a}', a.n !== undefined ? a.n : '');
  }
  function inDates(iso) { return (!dFrom || iso >= dFrom) && (!dTo || iso <= dTo); }
  function visible() { return D.shoots.filter(function (s) { return srcOn[s.src] && picked[s.id] && inDates(s.date); }); }

  // ---- Filters: the sources present (two or more), the dates, then one box per shoot. ----
  var filters = document.getElementById('bk-ec-filters');
  var srcs = Object.keys(SRC).filter(function (k) { return D.shoots.some(function (s) { return s.src === k; }); });
  if (srcs.length > 1) {
    srcs.forEach(function (k) {
      var lab = el('label'), box = el('input');
      box.type = 'checkbox'; box.checked = true;
      box.addEventListener('change', function () { srcOn[k] = box.checked; draw(); });
      lab.appendChild(box);
      lab.appendChild(document.createTextNode(' ' + SRC[k].label));
      filters.appendChild(lab);
    });
  }
  [['from', T.from], ['to', T.to]].forEach(function (d) {
    var lab = el('label', 'bk-ec-date'), inp = el('input');
    lab.appendChild(document.createTextNode(d[1] + ' '));
    inp.type = 'date';
    inp.addEventListener('change', function () { if (d[0] === 'from') dFrom = inp.value; else dTo = inp.value; draw(); });
    lab.appendChild(inp);
    filters.appendChild(lab);
  });
  var list = document.getElementById('bk-ec-list');
  D.shoots.slice().reverse().forEach(function (s) {
    var lab = el('label'), box = el('input');
    box.type = 'checkbox'; box.checked = true;
    box.addEventListener('change', function () { picked[s.id] = box.checked; draw(); });
    lab.appendChild(box);
    lab.appendChild(document.createTextNode(' ' + s.day + ' — ' + s.name + (s.score > 0 ? ' (' + s.score + ')' : '')));
    list.appendChild(lab);
  });

  // ---- Success zones of the shoots shown: their arrows added up value by value, on the face most shot. ----
  var zones = {};
  function zoneOf(kind, shoots) {
    var counts = {}, faces = {}, total = 0;
    shoots.forEach(function (s) {
      var z = s[kind];
      if (!z || !z.spread) return;
      z.spread.forEach(function (b) {
        if (!counts[b.v]) counts[b.v] = { v: b.v, w: b.w, n: 0 };
        counts[b.v].w = Math.max(counts[b.v].w, b.w);
        counts[b.v].n += b.n || 0;
        total += b.n || 0;
        if (z.face) faces[z.face] = (faces[z.face] || 0) + (b.n || 0);
      });
    });
    var spread = Object.keys(counts).map(function (k) { var b = counts[k]; b.p = total ? 100 * b.n / total : 0; return b; })
      .sort(function (a, b) { return b.w - a.w; });
    var face = '', best = -1;
    Object.keys(faces).forEach(function (f) { if (faces[f] > best) { best = faces[f]; face = f; } });
    return { spread: spread, face: face };
  }
  function drawZones(shoots) {
    if (!window.BkZone) return;
    [['qz', 'bk-ec-zq', 'bk_ec_zone'], ['dz', 'bk-ec-zd', 'bk_ec_zone_d']].forEach(function (k) {
      var box = document.getElementById(k[1]);
      if (!box) return;
      var z = zoneOf(k[0], shoots);
      if (!zones[k[0]]) {
        zones[k[0]] = { o: { face: z.face, series: { all: { name: T.all, spread: z.spread } }, order: ['all'], store: k[2],
          deerImg: D.deerImg, bslImg: D.bslImg, t: T, dec: T.dec, thousands: T.thousands, uid: k[1] } };
        zones[k[0]].redraw = window.BkZone(box, zones[k[0]].o);
      } else {
        zones[k[0]].o.face = z.face;
        zones[k[0]].o.series.all.spread = z.spread;
        zones[k[0]].redraw();
      }
    });
  }

  function drawLegend(shoots) {
    var box = document.getElementById('bk-ec-legend');
    box.textContent = '';
    Object.keys(SRC).forEach(function (k) {
      var n = shoots.filter(function (s) { return s.src === k; }).length;
      if (!n) return;
      var span = el('span'), sw = svgEl('svg', { width: 22, height: 8, 'aria-hidden': 'true' });
      svgEl('line', { x1: 0, x2: 22, y1: 4, y2: 4, stroke: SRC[k].color, 'stroke-width': 2, 'stroke-dasharray': SRC[k].dash }, sw);
      span.appendChild(sw);
      span.appendChild(document.createTextNode(SRC[k].label + ' (' + n + ')'));
      box.appendChild(span);
    });
    if (shoots.length) {
      var a = el('span'), sw2 = svgEl('svg', { width: 22, height: 8, 'aria-hidden': 'true' });
      svgEl('line', { x1: 0, x2: 22, y1: 4, y2: 4, stroke: 'currentColor', 'stroke-width': 3.5 }, sw2);
      a.appendChild(sw2);
      a.appendChild(document.createTextNode(T.avg));
      box.appendChild(a);
    }
  }

  var chart = document.getElementById('bk-ec-chart');
  function draw() {
    var shoots = visible();
    drawLegend(shoots);
    drawZones(shoots);
    chart.innerHTML = '';
    var withEnds = shoots.filter(function (s) { return s.dists.length; });
    if (!withEnds.length) { chart.appendChild(el('p', 'bk-hint', T.none)); return; }
    // Slots: each distance with the most ends any shoot shown has there, a gap between two distances.
    var maxEnds = {};
    withEnds.forEach(function (s) { s.dists.forEach(function (dd) { maxEnds[dd.d] = Math.max(maxEnds[dd.d] || 0, dd.n); }); });
    var slots = [], dlist = Object.keys(maxEnds).map(Number).sort(function (a, b) { return a - b; });
    // On a phone, one distance at a time behind tabs (Series 1, Series 2…).
    var tabs = window.BkPhone && window.BkPhone() && dlist.length > 1, dtabs = document.getElementById('bk-ec-dtabs');
    if (dtabs) {
      dtabs.hidden = !tabs;
      if (tabs) {
        curDist = Math.min(curDist, dlist.length - 1);
        window.BkTabs(dtabs, dlist.map(function (d, i) { return T.tab.replace('{$a}', i + 1); }), curDist, function (i) { curDist = i; draw(); });
      }
    }
    (tabs ? [dlist[curDist]] : dlist).forEach(function (d, i) {
      if (i > 0) slots.push(null);
      for (var e = 0; e < maxEnds[d]; e++) slots.push({ d: d, e: e });
    });
    function val(s, slot) {
      var ends = slot && s.ends[slot.d];
      var v = ends ? ends[slot.e] : null;
      return v === undefined ? null : v;
    }
    var avg = slots.map(function (slot) {
      if (!slot) return null;
      var sum = 0, n = 0;
      withEnds.forEach(function (s) { var v = val(s, slot); if (v !== null) { sum += v; n++; } });
      return n ? sum / n : null;
    });
    var lo = Infinity, hi = -Infinity;
    slots.forEach(function (slot) {
      withEnds.forEach(function (s) { var v = val(s, slot); if (v !== null) { lo = Math.min(lo, v); hi = Math.max(hi, v); } });
    });
    if (hi === -Infinity) { chart.appendChild(el('p', 'bk-hint', T.none)); return; }
    var W = Math.max(280, chart.clientWidth || 600), H = 280, L = 38, R = 10, Tp = 12, B = 30;
    // The scale stops at the most an end of the distances shown can score (arrows per end × best arrow).
    var cap = 0, shownD = {};
    slots.forEach(function (slot) { if (slot) shownD[slot.d] = true; });
    withEnds.forEach(function (s) { s.dists.forEach(function (dd) { if (shownD[dd.d] && dd.max) cap = Math.max(cap, dd.max); }); });
    var ax = window.BkAxis(lo, hi, cap), yMin = ax.min, yMax = ax.max;
    var n = slots.length, step = (W - L - R) / Math.max(1, n - 1);
    function X(i) { return L + (n === 1 ? (W - L - R) / 2 : i * step); }
    function Y(v) { return Tp + (H - Tp - B) * (1 - (v - yMin) / (yMax - yMin)); }
    var svg = svgEl('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': T.title }, chart);
    ax.ticks.forEach(function (v) {
      var y = Y(v);
      svgEl('line', { x1: L, x2: W - R, y1: y, y2: y, 'class': 'bk-cs-grid' }, svg);
      svgEl('text', { x: L - 6, y: y + 4, 'class': 'bk-cs-axis', 'text-anchor': 'end' }, svg).textContent = v;
    });
    var every = Math.max(1, Math.ceil(n / Math.floor((W - L - R) / 26)));
    slots.forEach(function (slot, i) {
      if (!slot || (slot.e % every !== 0 && slot.e !== 0)) return;
      svgEl('text', { x: X(i), y: H - B + 16, 'class': 'bk-cs-axis', 'text-anchor': 'middle' }, svg).textContent = slot.e + 1;
    });
    function path(values) {
      var d = '', pen = false;
      values.forEach(function (v, i) {
        if (v === null) { pen = false; return; }
        d += (pen ? 'L' : 'M') + X(i).toFixed(1) + ' ' + Y(v).toFixed(1);
        pen = true;
      });
      return d;
    }
    withEnds.forEach(function (s) {
      var p = svgEl('path', { d: path(slots.map(function (slot) { return slot ? val(s, slot) : null; })), fill: 'none',
        stroke: SRC[s.src].color, 'stroke-width': 1.5, 'stroke-opacity': 0.6, 'stroke-dasharray': SRC[s.src].dash }, svg);
      svgEl('title', {}, p).textContent = s.day + ' — ' + s.name;
    });
    svgEl('path', { d: path(avg), fill: 'none', stroke: 'currentColor', 'stroke-width': 3.5, 'class': 'bk-ec-avg' }, svg);

    // Hover: the average of the end and each shoot's points, highest first.
    var cross = svgEl('line', { y1: Tp, y2: H - B, 'class': 'bk-cs-cross', visibility: 'hidden' }, svg);
    var tip = el('div', 'bk-cs-tip');
    tip.hidden = true;
    chart.appendChild(tip);
    var hit = svgEl('rect', { x: L - step / 2, y: Tp, width: W - L - R + step, height: H - Tp - B, fill: 'transparent' }, svg);
    function at(evt) {
      var r = svg.getBoundingClientRect(), px = (evt.touches ? evt.touches[0].clientX : evt.clientX) - r.left;
      var i = Math.round((px - L) / (step || 1));
      if (i < 0 || i >= n || !slots[i]) { leave(); return; }
      cross.setAttribute('x1', X(i)); cross.setAttribute('x2', X(i)); cross.setAttribute('visibility', 'visible');
      var rows = withEnds.map(function (s) { return { s: s, v: val(s, slots[i]) }; }).filter(function (x) { return x.v !== null; })
        .sort(function (a, b) { return b.v - a.v; });
      tip.textContent = '';
      tip.appendChild(el('b', '', sub(T.end, { d: slots[i].d, e: slots[i].e + 1 })));
      tip.appendChild(el('div', '', T.avg + ' : ' + fmt(avg[i])));
      rows.slice(0, 12).forEach(function (x) { tip.appendChild(el('div', '', x.s.day + ' — ' + x.s.name + ' : ' + x.v)); });
      if (rows.length > 12) tip.appendChild(el('small', '', sub(T.more, { n: rows.length - 12 })));
      tip.hidden = false;
      var left = Math.min(Math.max(0, X(i) + 12), W - tip.offsetWidth - 4);
      if (X(i) + 12 + tip.offsetWidth > W) left = Math.max(0, X(i) - 12 - tip.offsetWidth);
      tip.style.left = left + 'px';
      tip.style.top = '8px';
    }
    function leave() { cross.setAttribute('visibility', 'hidden'); tip.hidden = true; }
    hit.addEventListener('mousemove', at);
    hit.addEventListener('touchstart', at, { passive: true });
    hit.addEventListener('touchmove', at, { passive: true });
    hit.addEventListener('mouseleave', leave);
  }
  var rt;
  window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(draw, 150); });
  draw();
})();
