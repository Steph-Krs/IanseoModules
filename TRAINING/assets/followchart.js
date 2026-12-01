/*
 * followup.php?key=… — every shoot of an archer end by end, one line per shoot, drawn in the browser from
 * the figures the page carries (data-fc). Filters: kind of shoot (training, competition of the server),
 * situation (format, distances, face), dates and the shoots themselves; the average of the lines shown, thick;
 * the success zones of the qualification and of the duels of the shoots shown (assets/zone.js).
 * Kinds are told apart by colour AND by stroke (dashes), never by colour alone.
 */
(function () {
    'use strict';
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    function init() {
    var root = document.getElementById('trn-fc');
    if (!root) return;
    var D;
    try { D = JSON.parse(root.getAttribute('data-fc')); } catch (e) { return; }
    var T = window.TRN_T || {};
    var NS = 'http://www.w3.org/2000/svg';
    var SRC = {
        training: { label: 'FuSrcTraining', color: '#2a78d6', dash: '' },
        competition: { label: 'FuSrcCompetition', color: '#eb6834', dash: '6 4' },
        wa: { label: 'FuSrcWa', color: '#1baf7a', dash: '1.5 3' }
    };
    var srcOn = {};
    var picked = {};
    var sit = '';
    D.shoots.forEach(function (s) { srcOn[s.src] = true; picked[s.id] = true; });
    (D.points || []).forEach(function (p) { srcOn[p.src] = true; });

    function t(key, a) {
        var s = T[key] || key;
        if (a === undefined) return s;
        if (typeof a !== 'object') return s.replace('{$a}', a);
        Object.keys(a).forEach(function (k) { s = s.replace('{$a[' + k + ']}', a[k]); });
        return s;
    }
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
        if (v === null || v === undefined) return '-';
        return Number(v).toFixed(dec === undefined ? 1 : dec).replace('.', D.dec || '.');
    }
    var dFrom = '', dTo = '';
    function inDates(iso) { return (!dFrom || iso >= dFrom) && (!dTo || iso <= dTo); }
    function visible() {
        return D.shoots.filter(function (s) { return srcOn[s.src] && picked[s.id] && (sit === '' || s.sit === sit) && inDates(s.iso || ''); });
    }

    /* Filters: kinds present, situations present. */
    var filters = document.getElementById('trn-fc-filters');
    filters.appendChild(el('span', '', t('FuChartShow')));
    Object.keys(SRC).forEach(function (k) {
        if (!D.shoots.concat(D.points || []).some(function (s) { return s.src === k; })) return;
        var lab = el('label');
        var box = el('input');
        box.type = 'checkbox';
        box.checked = true;
        box.dataset.src = k;
        box.addEventListener('change', function () { srcOn[k] = box.checked; draw(); rowsOf(k); });
        lab.appendChild(box);
        lab.appendChild(document.createTextNode(' ' + t(SRC[k].label)));
        filters.appendChild(lab);
    });
    /* The same boxes show or hide the rows of that kind in the tables of the page (situations, history). */
    function rowsOf(k) {
        Array.prototype.forEach.call(document.querySelectorAll('#trn tr[data-src="' + k + '"]'), function (tr) { tr.hidden = !srcOn[k]; });
    }
    var sits = [];
    D.shoots.concat(D.points || []).forEach(function (s) { if (sits.indexOf(s.sit) < 0) sits.push(s.sit); });
    if (sits.length > 1) {
        var sel = el('select');
        sel.id = 'trn-fc-sit';
        sel.setAttribute('aria-label', t('FuChartSituation'));
        sel.appendChild(new Option(t('FuChartAllSituations'), ''));
        sits.forEach(function (x) { sel.appendChild(new Option(x, x)); });
        sel.addEventListener('change', function () { sit = sel.value; draw(); });
        filters.appendChild(sel);
    }
    /* One box per shoot, newest first (the order of the history). */
    /* Dates: World Archery results can go back many years; the coach keeps the period that matters. */
    [['from', 'FuChartFrom'], ['to', 'FuChartTo']].forEach(function (d) {
        var lab = el('label', 'trn-fc-date');
        lab.appendChild(document.createTextNode(t(d[1]) + ' '));
        var inp = el('input');
        inp.type = 'date';
        inp.dataset.date = d[0];
        inp.addEventListener('change', function () {
            if (d[0] === 'from') dFrom = inp.value; else dTo = inp.value;
            draw();
            datesOfRows();
        });
        lab.appendChild(inp);
        filters.appendChild(lab);
    });
    /* The dates hide the rows of the history out of the period too. */
    function datesOfRows() {
        Array.prototype.forEach.call(document.querySelectorAll('#trn tr[data-date]'), function (tr) {
            tr.classList.toggle('trn-out-of-dates', !inDates(tr.getAttribute('data-date')));
        });
    }
    var list = document.getElementById('trn-fc-list');
    D.shoots.forEach(function (s) {
        var lab = el('label');
        var box = el('input');
        box.type = 'checkbox';
        box.checked = true;
        box.dataset.id = s.id;
        box.addEventListener('change', function () { picked[s.id] = box.checked; draw(); });
        lab.appendChild(box);
        lab.appendChild(document.createTextNode(' ' + s.date + ' - ' + s.name + ' (' + s.score + ')'));
        lab.title = s.sit;
        list.appendChild(lab);
    });

    var chart = document.getElementById('trn-fc-chart');
    /* Success zones of the shoots shown (assets/zone.js): the arrows of every shoot added up, value by value;
       the face the most arrows were shot on. */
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
        if (!window.TrnZone) return;
        [['qz', 'trn-fc-zq', 'trn_fu_zone'], ['dz', 'trn-fc-zd', 'trn_fu_zone_d']].forEach(function (k) {
            var box = document.getElementById(k[1]);
            if (!box) return;
            var z = zoneOf(k[0], shoots);
            if (!zones[k[0]]) {
                zones[k[0]] = { o: { face: z.face, series: { all: { name: (D.zt || {}).all || '', spread: z.spread } }, order: ['all'], store: k[2],
                    deerImg: D.deerImg, bslImg: D.bslImg, t: D.zt || {}, dec: D.dec, uid: k[1] } };
                zones[k[0]].redraw = window.TrnZone(box, zones[k[0]].o);
            } else {
                zones[k[0]].o.face = z.face;
                zones[k[0]].o.series.all.spread = z.spread;
                zones[k[0]].redraw();
            }
        });
    }
    /* Average per arrow over time, one dot per shoot (score / arrows), with the filters of kind, situation and dates. */
    function drawAvg() {
        var box = document.getElementById('trn-fc-avg'), legend = document.getElementById('trn-fc-avglegend');
        if (!box) return;
        box.innerHTML = '';
        var pts = (D.points || []).filter(function (p) { return srcOn[p.src] !== false && picked[p.id] !== false && (sit === '' || p.sit === sit) && inDates(p.iso); });
        if (legend) {
            legend.textContent = '';
            Object.keys(SRC).forEach(function (k) {
                if (!pts.some(function (p) { return p.src === k; })) return;
                var span = el('span');
                var sw = svgEl('svg', { width: 10, height: 10, 'aria-hidden': 'true' });
                svgEl('circle', { cx: 5, cy: 5, r: 4, fill: SRC[k].color }, sw);
                span.appendChild(sw);
                span.appendChild(document.createTextNode(t(SRC[k].label)));
                legend.appendChild(span);
            });
        }
        if (pts.length < 2) { box.appendChild(el('p', 'trn-note', t('FuChartNone'))); return; }
        var vals = pts.map(function (p) { return p.v; });
        var lo = Math.floor(Math.min.apply(null, vals) * 2) / 2, hi = Math.ceil(Math.max.apply(null, vals) * 2) / 2;
        if (hi - lo < 0.5) hi = lo + 0.5;
        var W = Math.max(280, box.clientWidth || 640), H = 200, L = 40, R = 10, Tp = 10, B = 24;
        function X(i) { return L + (W - L - R) * (pts.length > 1 ? i / (pts.length - 1) : 0.5); }
        function Y(v) { return Tp + (H - Tp - B) * (1 - (v - lo) / (hi - lo)); }
        var svg = svgEl('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': t('ChartTitle') }, box);
        [lo, (lo + hi) / 2, hi].forEach(function (g) {
            svgEl('line', { x1: L, x2: W - R, y1: Y(g), y2: Y(g), 'class': 'trn-cs-grid' }, svg);
            svgEl('text', { x: L - 4, y: Y(g) + 4, 'text-anchor': 'end', 'class': 'trn-cs-axis' }, svg).textContent = fmt(g, 1);
        });
        svgEl('polyline', { points: pts.map(function (p, i) { return X(i).toFixed(1) + ',' + Y(p.v).toFixed(1); }).join(' '), 'class': 'trn-line' }, svg);
        pts.forEach(function (p, i) {
            var c = svgEl('circle', { cx: X(i), cy: Y(p.v), r: 4, fill: (SRC[p.src] || SRC.training).color, 'class': 'trn-dot' }, svg);
            svgEl('title', {}, c).textContent = p.date + ' - ' + p.name + ' - ' + p.score + ' (' + fmt(p.v, 2) + ')';
        });
        svgEl('text', { x: L, y: H - 6, 'class': 'trn-cs-axis' }, svg).textContent = pts[0].date;
        svgEl('text', { x: W - R, y: H - 6, 'text-anchor': 'end', 'class': 'trn-cs-axis' }, svg).textContent = pts[pts.length - 1].date;
    }
    function draw() {
        var shoots = visible();
        drawLegend(shoots);
        drawZones(shoots);
        drawAvg();
        chart.innerHTML = '';
        if (!shoots.length) { chart.appendChild(el('p', 'trn-note', t('FuChartNone'))); return; }
        /* Slots: each distance number with the most ends any shoot shown has there, a gap between distances. */
        var maxEnds = {};
        shoots.forEach(function (s) { s.dists.forEach(function (dd) { maxEnds[dd.d] = Math.max(maxEnds[dd.d] || 0, dd.n); }); });
        var slots = [];
        Object.keys(maxEnds).map(Number).sort(function (a, b) { return a - b; }).forEach(function (d, i) {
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
            shoots.forEach(function (s) { var v = val(s, slot); if (v !== null) { sum += v; n++; } });
            return n ? sum / n : null;
        });
        var lo = Infinity, hi = -Infinity;
        slots.forEach(function (slot) {
            shoots.forEach(function (s) { var v = val(s, slot); if (v !== null) { lo = Math.min(lo, v); hi = Math.max(hi, v); } });
        });
        if (hi === -Infinity) return;
        var W = Math.max(280, chart.clientWidth || 600), H = 280, L = 38, R = 10, Tp = 12, B = 30;
        var span = Math.max(1, hi - lo), yMin = Math.max(0, Math.floor(lo - span * 0.1)), yMax = Math.ceil(hi + span * 0.05);
        if (yMax === yMin) yMax = yMin + 1;
        var n = slots.length, step = (W - L - R) / Math.max(1, n - 1);
        function X(i) { return L + (n === 1 ? (W - L - R) / 2 : i * step); }
        function Y(v) { return Tp + (H - Tp - B) * (1 - (v - yMin) / (yMax - yMin)); }
        var svg = svgEl('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': t('FuChartTitle') }, chart);
        for (var k = 0; k <= 4; k++) {
            var v = yMin + (yMax - yMin) * k / 4, y = Y(v);
            svgEl('line', { x1: L, x2: W - R, y1: y, y2: y, 'class': 'trn-cs-grid' }, svg);
            svgEl('text', { x: L - 6, y: y + 4, 'class': 'trn-cs-axis', 'text-anchor': 'end' }, svg).textContent = Math.round(v);
        }
        var every = Math.max(1, Math.ceil(n / Math.floor((W - L - R) / 26)));
        slots.forEach(function (slot, i) {
            if (!slot || (slot.e % every !== 0 && slot.e !== 0)) return;
            svgEl('text', { x: X(i), y: H - B + 16, 'class': 'trn-cs-axis', 'text-anchor': 'middle' }, svg).textContent = slot.e + 1;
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
        shoots.forEach(function (s) {
            var p = svgEl('path', { d: path(slots.map(function (slot) { return slot ? val(s, slot) : null; })), fill: 'none',
                stroke: SRC[s.src].color, 'stroke-width': 1.5, 'stroke-opacity': 0.6, 'stroke-dasharray': SRC[s.src].dash,
                'class': 'trn-fc-line trn-fc-' + s.src }, svg);
            svgEl('title', {}, p).textContent = s.date + ' - ' + s.name;
        });
        svgEl('path', { d: path(avg), fill: 'none', stroke: 'currentColor', 'stroke-width': 3.5, 'class': 'trn-fc-avg' }, svg);

        /* Hover: the average of the end and each shoot's points, highest first. */
        var cross = svgEl('line', { y1: Tp, y2: H - B, 'class': 'trn-cs-cross', visibility: 'hidden' }, svg);
        var tip = el('div', 'trn-cs-tip');
        tip.hidden = true;
        chart.appendChild(tip);
        var hit = svgEl('rect', { x: L - step / 2, y: Tp, width: W - L - R + step, height: H - Tp - B, fill: 'transparent' }, svg);
        function at(evt) {
            var r = svg.getBoundingClientRect(), px = (evt.touches ? evt.touches[0].clientX : evt.clientX) - r.left;
            var i = Math.round((px - L) / (step || 1));
            if (i < 0 || i >= n || !slots[i]) { leave(); return; }
            cross.setAttribute('x1', X(i)); cross.setAttribute('x2', X(i)); cross.setAttribute('visibility', 'visible');
            var rows = shoots.map(function (s) { return { s: s, v: val(s, slots[i]) }; }).filter(function (x) { return x.v !== null; })
                .sort(function (a, b) { return b.v - a.v; });
            tip.textContent = '';
            tip.appendChild(el('b', '', t('FuChartEnd', { d: slots[i].d, e: slots[i].e + 1 })));
            tip.appendChild(el('div', '', t('FuChartAvg') + ' : ' + fmt(avg[i])));
            rows.slice(0, 12).forEach(function (x) { tip.appendChild(el('div', '', x.s.date + ' - ' + x.s.name + ' : ' + x.v)); });
            if (rows.length > 12) tip.appendChild(el('small', '', t('FuChartMore', rows.length - 12)));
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
    function drawLegend(shoots) {
        var box = document.getElementById('trn-fc-legend');
        box.textContent = '';
        Object.keys(SRC).forEach(function (k) {
            var n = shoots.filter(function (s) { return s.src === k; }).length;
            if (!n) return;
            var span = el('span');
            var sw = svgEl('svg', { width: 22, height: 8, 'aria-hidden': 'true' });
            svgEl('line', { x1: 0, x2: 22, y1: 4, y2: 4, stroke: SRC[k].color, 'stroke-width': 2, 'stroke-dasharray': SRC[k].dash }, sw);
            span.appendChild(sw);
            span.appendChild(document.createTextNode(t(SRC[k].label) + ' (' + n + ')'));
            box.appendChild(span);
        });
        if (shoots.length) {
            var a = el('span', 'trn-fc-avg-key');
            var sw2 = svgEl('svg', { width: 22, height: 8, 'aria-hidden': 'true' });
            svgEl('line', { x1: 0, x2: 22, y1: 4, y2: 4, stroke: 'currentColor', 'stroke-width': 3.5 }, sw2);
            a.appendChild(sw2);
            a.appendChild(document.createTextNode(t('FuChartAvg')));
            box.appendChild(a);
        }
    }
    var rt;
    window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(draw, 150); });
    draw();
    }
})();
