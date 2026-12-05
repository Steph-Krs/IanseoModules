/*
 * Success zone: a face with the zone drawn on it, the share of arrows chosen by the archer (kept in this
 * browser), and the spread of the arrows by value, for one or several series. Used by stats-comp.php
 * (qualification and duels of one competition) and by stats-detail.php (every shoot of a combination
 * shown, end by end). window.BkZone(box, options) builds a panel in box and returns its redraw function.
 *
 * options: face ('wa', 'wa5', 'wa6', 'tri', 'field', '3d', 'beursault', ''), series {key: {name, spread:
 * [{v, w, p, n}]}}, order [keys], shown(key) -> bool, store (localStorage key of the percentage), deerImg,
 * bslImg, t {zone, zoneNone, miss, pct, spread}, dec, thousands, uid (unique id prefix).
 * The zone is the one of the first series of the order (the archer).
 */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  function el(tag, attrs, parent) {
    var n = document.createElementNS(NS, tag);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (parent) parent.appendChild(n);
    return n;
  }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function store(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  function read(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }

  // The face, what lies outside the zone faded. The kind comes from the core's target type
  // (lib/compstats.php, bk_cs_face_kind): full 10-ring face, reduced 5-X or 6-X face, triple spot,
  // field face, a 3D animal, or the beursault card; suffix 'co' = indoor compound (small 10).
  var WA = { 1: '#ffffff', 2: '#ffffff', 3: '#20263d', 4: '#20263d', 5: '#2f8fd8', 6: '#2f8fd8', 7: '#e2332d', 8: '#e2332d', 9: '#f5c400', 10: '#f5c400' };
  var FIELD = { 1: '#20263d', 2: '#20263d', 3: '#20263d', 4: '#20263d', 5: '#f5c400', 6: '#f5c400' };
  function zoneLimit(z, top) {
    if (z.v === 'X') return top + 1;
    if (z.v === 'M') return 0;
    return parseInt(z.v, 10) || 0;
  }
  // Rings first to top of a face of centre (cx, cy) and outer radius R; X = half the last ring.
  // co (indoor compound face, kind suffix 'co'): the 10 is that inner half, the rest of the recurve
  // 10 belongs to the 9 and its line is only drawn (the core's TarDummyLine).
  function rings(svg, cx, cy, R, first, top, colors, limit, co) {
    var n = top - first + 1, w = R / n;
    for (var k = first; k <= top; k++) {
      var inZone = k >= limit, dark = colors[k] === '#20263d';
      el('circle', { cx: cx, cy: cy, r: co && k === top ? w / 2 : w * (top + 1 - k), fill: colors[k], 'fill-opacity': inZone ? 1 : 0.22,
        stroke: dark ? '#ffffff' : '#20263d', 'stroke-width': 0.6, 'stroke-opacity': inZone ? 0.8 : 0.3 }, svg);
    }
    el('circle', { cx: cx, cy: cy, r: co ? w : w / 2, fill: 'none', stroke: '#20263d', 'stroke-width': 0.6,
      'stroke-opacity': co ? (top - 1 >= limit ? 0.8 : 0.3) : 1 }, svg);
    if (limit > 0) {
      var rz = limit > top || (co && limit === top) ? w / 2 : w * (top + 1 - Math.max(limit, first));
      el('circle', { cx: cx, cy: cy, r: rz, class: 'bk-cs-zline' }, svg);
    }
  }
  // A stag, as on a 3D course (drawing: assets/target-3d.png; its outline below, in the picture's
  // pixels): body 5, vital zone 8, circles 10 and 11; antlers and hooves score nothing (M).
  var DEER = {
    w: 440, h: 500, top: 120, bottom: 471,
    outline: 'M38.8 4.2L42.1 4.2L42.1 6.9L36.2 13.4L33 22.5L33.6 30.4L37.5 38.8L38.8 40.1L39.5 39.5L40.8 31.7'
      + 'L44.1 21.9L46.7 16.6L48.6 14.7L51.2 14.7L51.2 18.6L49.3 24.5L48 33L48 49.3L48.6 49.9L60.4 38.2'
      + 'L63 33.6L65.6 33.6L64.3 42.8L61 49.3L51.2 63L51.2 65.6L55.8 77.4L62.3 88.5L65 91.1L65.6 90.4'
      + 'L65 89.1L65 75.4L67.6 75.4L70.2 86.5L75.4 95.6L83.2 103.5L100.2 112.6L100.9 111.3L98.9 104.1'
      + 'L99.6 89.1L103.5 78L106.1 78L106.1 96.3L108.7 109.3L111.3 114.6L113.9 117.8L119.8 121.8'
      + 'L123.7 121.1L128.9 123.1L144.6 121.8L147.2 117.8L153.7 111.3L158.3 102.8L160.9 94.3L161.6 75.4'
      + 'L164.2 75.4L168.1 85.8L168.1 99.6L166.1 106.7L163.5 111.3L164.2 112.6L177.9 107.4L186.4 99.6'
      + 'L189 94.3L189.6 89.1L188.3 84.5L185.7 81.9L185.7 79.3L189.6 79.3L193.6 83.2L195.5 87.8'
      + 'L195.5 97.6L196.2 98.2L208.6 85.8L213.1 80L216.4 68.9L217.1 58.4L215.1 53.9L203.4 36.9'
      + 'L201.4 29.7L201.4 25.8L204 25.8L206.6 30.4L213.8 37.5L214.5 35.6L210.5 25.1L206 17.3L200.7 10.8'
      + 'L200.7 8.2L204.7 8.8L212.5 16L217.1 22.5L222.3 34.3L223.6 33L224.9 14L228.2 13.4L229.5 17.3'
      + 'L230.8 30.4L230.1 47.3L231.4 49.3L232.7 58.4L234 61.7L238.6 57.1L241.9 50.6L243.2 44.7'
      + 'L243.8 16.6L245.8 11.4L249.1 10.8L248.4 19.9L253 41.5L252.3 51.9L249.1 61L246.4 65L232.1 78.7'
      + 'L225.5 91.7L215.1 102.8L203.4 110.7L192.3 115.9L193.6 117.8L193.6 121.8L190.9 131.5L187.7 138.7'
      + 'L181.2 145.3L175.9 147.9L165.5 150.5L159 158.3L162.2 165.5L162.9 170.1L166.8 174.6L170.7 185.7'
      + 'L174 188.3L175.9 192.3L179.2 194.9L180.5 197.5L198.1 196.8L203.4 197.5L208.6 199.4L215.8 199.4'
      + 'L216.4 198.8L232.7 199.4L266.7 207.9L287.6 203.4L310.4 196.2L329.3 195.5L345 198.8L352.8 204'
      + 'L361.3 204L365.9 205.3L375 210.5L380.9 215.8L388.8 226.9L392 233.4L392.7 238L395.9 243.2'
      + 'L397.9 250.4L398.5 268L395.9 283L394 288.2L394 305.2L397.2 321.5L403.8 336.5L407.7 342.4'
      + 'L414.2 349.6L418.1 356.8L419.4 365.3L419.4 372.4L418.8 373.1L424 386.8L427.3 399.2L429.9 416.8'
      + 'L430.5 439L435.8 458L435.1 462.5L433.1 463.8L431.8 468.4L432.5 475.6L435.8 481.5L435.8 486.7'
      + 'L433.8 491.2L431.8 493.2L427.3 493.9L425.3 495.8L422.7 495.8L421.4 494.5L417.5 493.9L408.3 493.2'
      + 'L409 484.7L412.3 471.7L414.9 466.4L413.6 462.5L413.6 456.6L414.9 453.4L414.2 439.7L409 410.3'
      + 'L403.1 388.1L397.9 375.7L375.7 354.8L375 355.5L375 365.9L371.1 382.9L362.6 412.9L351.5 446.2'
      + 'L352.2 459.3L351.5 461.2L349.6 463.2L348.3 463.2L347 465.1L350.2 480.1L350.2 485.4L346.3 492.6'
      + 'L342.4 494.5L329.3 494.5L328.7 495.2L315 494.5L315.6 489.3L318.9 484.1L332 471L333.9 463.2'
      + 'L333.9 450.8L335.2 443.6L346.3 409.6L349.6 394L350.2 384.2L348.9 374.4L345 370.5L327.4 359.4'
      + 'L320.9 354.2L312.4 345.7L305.8 336.5L278.4 340.4L264.7 340.4L251 337.8L245.1 337.2L241.9 337.8'
      + 'L235.3 371.8L232.1 382.9L234 388.8L234 396.6L232.1 403.1L230.8 441.6L233.4 460.6L234 477.5'
      + 'L231.4 480.8L232.1 484.7L231.4 489.9L226.9 492.6L219 493.9L210.5 493.9L204 491.2L204 488'
      + 'L205.3 484.7L209.2 478.8L216.4 471.7L217.1 449.5L217.7 448.8L217.7 429.9L217.1 429.2L216.4 411.6'
      + 'L215.8 407L213.1 399.9L211.8 391.4L209.9 363.9L209.2 363.3L209.2 354.8L208.6 354.2L208.6 345'
      + 'L207.3 343.1L206.6 343.7L205.3 363.9L198.8 380.3L198.1 383.5L198.8 392L197.5 399.2L192.3 409.6'
      + 'L189.6 435.1L189 451.4L188.3 452.1L189 470.4L185.1 476.9L185.1 486L182.5 489.3L178.5 490.6'
      + 'L172.7 491.2L165.5 491.2L164.8 490.6L164.2 491.2L155.7 491.2L154.4 490.6L153.7 486L156.4 481.5'
      + 'L161.6 475.6L170.1 469.7L169.4 468.4L170.1 460.6L172.7 456.6L174 452.1L174.6 418.8L177.2 406.4'
      + 'L176.6 401.2L177.2 375.7L174 351.5L174 345.7L171.4 339.1L168.1 335.9L158.3 329.3L155 329.3'
      + 'L148.5 324.8L146.6 324.8L138.7 316.9L136.8 316.9L126.3 308.5L124.4 307.8L108.7 292.1L104.8 286.3'
      + 'L102.2 279.1L102.2 276.5L95 262.1L93 253.6L93 240.6L91.1 233.4L91.1 220.3L91.7 219.7L91.1 203.4'
      + 'L93.7 195.5L96.3 191.6L96.9 187L100.9 177.9L102.2 170.1L104.1 166.1L102.2 162.9L102.2 155'
      + 'L97.6 149.8L89.8 148.5L85.8 146.6L78.7 140L71.5 127.6L70.8 115.2L49.9 102.2L42.8 95L38.2 85.8'
      + 'L32.3 83.2L25.8 78L21.9 72.8L12.7 51.9L9.5 46.7L4.2 41.5L4.2 38.8L8.8 38.8L12.7 40.8L19.9 48.6'
      + 'L33 70.2L34.9 72.1L35.6 71.5L36.2 61.7L19.3 44.7L13.4 36.9L10.1 28.4L10.1 19.3L11.4 15.3'
      + 'L14.7 14.7L14 20.6L16 26.4L19.9 32.3L25.8 38.2L26.4 36.2L25.1 31.7L25.1 23.2L27.1 15.3L29.7 10.8'
      + 'L33 7.5Z',
    vital: 'M219 280 C219 262 241 254 263 256 C285 258 299 270 295 286 C291 302 271 300 255 304 C235 308 219 298 219 280 Z',
    cx: 265, cy: 278, r10: 11, r11: 4.5
  };
  var clipNo = 0;
  function deer(box, limit, img) {
    var g = DEER, svg = el('svg', { width: 220, height: Math.round(220 * g.h / g.w), viewBox: '0 0 ' + g.w + ' ' + g.h, role: 'img', class: 'bk-cs-target' }, box);
    var op = function (v) { return limit <= v ? 1 : 0.22; };
    var cid = 'bk-cs-body' + (++clipNo);
    var clip = el('clipPath', { id: cid }, el('defs', {}, svg));
    el('rect', { x: 0, y: g.top, width: g.w, height: g.bottom - g.top }, clip);
    el('rect', { x: 0, y: 0, width: g.w, height: g.h, rx: 6, fill: '#fbf8f2' }, svg);
    el('path', { d: g.outline, fill: '#d8b98a', 'fill-opacity': 0.75 * op(5), 'clip-path': 'url(#' + cid + ')' }, svg);
    if (img) el('image', { href: img, width: g.w, height: g.h }, svg);
    el('path', { d: g.vital, fill: '#b0824d', 'fill-opacity': 0.8 * op(8), stroke: '#3b2c1e', 'stroke-width': 1.2 }, svg);
    el('circle', { cx: g.cx, cy: g.cy, r: g.r10, fill: '#7a5530', 'fill-opacity': 0.9 * op(10), stroke: '#3b2c1e', 'stroke-width': 1.2 }, svg);
    el('circle', { cx: g.cx, cy: g.cy, r: g.r11, fill: '#4a3220', 'fill-opacity': op(11), stroke: '#3b2c1e', 'stroke-width': 1.2 }, svg);
    var line = limit > 10 ? ['circle', { cx: g.cx, cy: g.cy, r: g.r11 }] : limit > 8 ? ['circle', { cx: g.cx, cy: g.cy, r: g.r10 }]
      : limit > 5 ? ['path', { d: g.vital }] : limit > 0 ? ['path', { d: g.outline, 'clip-path': 'url(#' + cid + ')' }] : null;
    if (line) { line[1]['class'] = 'bk-cs-zline'; el(line[0], line[1], svg); }
  }
  // The beursault card (assets/target-beursault.png, 320 px): zone 4 the black centre, 3 up to the
  // thick ring, then 2 and 1 to the edge; the zones tinted under it.
  var BSL = { size: 320, cx: 160, cy: 159.5, r: { 4: 13, 3: 47, 2: 94, 1: 156 } };
  function beursault(box, limit, img) {
    var g = BSL, svg = el('svg', { width: 220, height: 220, viewBox: '0 0 ' + g.size + ' ' + g.size, role: 'img', class: 'bk-cs-target' }, box);
    el('rect', { x: 0, y: 0, width: g.size, height: g.size, rx: 6, fill: '#ffffff' }, svg);
    [1, 2, 3, 4].forEach(function (v) {
      el('circle', { cx: g.cx, cy: g.cy, r: g.r[v], fill: v >= limit && limit > 0 ? '#f5c400' : '#ffffff', 'fill-opacity': 0.35 + v * 0.08 }, svg);
    });
    if (img) el('image', { href: img, width: g.size, height: g.size }, svg);
    if (limit > 0 && limit <= 4) el('circle', { cx: g.cx, cy: g.cy, r: g.r[limit], class: 'bk-cs-zline' }, svg);
  }
  // A zone down to the misses covers the whole picture: overlay its whole rectangle.
  function missZone(box) {
    var svg = box.querySelector('svg'), vb = svg && svg.viewBox && svg.viewBox.baseVal;
    if (!vb) return;
    el('rect', { x: vb.x + 1.5, y: vb.y + 1.5, width: vb.width - 3, height: vb.height - 3, rx: 6, class: 'bk-cs-zline bk-cs-zall' }, svg);
  }

  window.BkZone = function (box, o) {
    var T = o.t || {};
    function fmt(v, dec) {
      if (v === null || v === undefined) return '-';
      var p = Number(v).toFixed(dec === undefined ? 1 : dec).split('.');
      return p[0].replace(/\B(?=(\d{3})+(?!\d))/g, o.thousands || ' ') + (p[1] ? (o.dec || ',') + p[1] : '');
    }
    function valueLabel(v) { return v === 'M' ? T.miss : v; }
    function active() { return o.order.filter(function (k) { return o.series[k] && (!o.shown || o.shown(k)); }); }
    var uid = o.uid || 'z';
    box.innerHTML = '<div class="bk-cs-zone"><label for="' + uid + '-pct">' + esc(T.pct) + '</label>'
      + '<input type="range" id="' + uid + '-pct" min="0" max="100" step="1" value="80"><output for="' + uid + '-pct">80 %</output></div>'
      + '<p class="bk-cs-zres" aria-live="polite"></p><div class="bk-cs-zbox"><div class="bk-cs-zface"></div>'
      + '<div class="bk-cs-spread"><h3>' + esc(T.spread) + '</h3><div class="bk-cs-bars"></div></div></div>';
    var pctIn = box.querySelector('input'), pctOut = box.querySelector('output'), res = box.querySelector('.bk-cs-zres');
    var faceBox = box.querySelector('.bk-cs-zface'), bars = box.querySelector('.bk-cs-bars');
    var saved = parseInt(read(o.store), 10);
    if (saved >= 0 && saved <= 100) pctIn.value = saved;

    // The smallest value reached by at least p % of the archer's arrows; how many arrows that is.
    function zone(p) {
      var me = o.series[o.order[0]], sp = (me && me.spread) || [], cum = 0, n = 0, total = 0;
      sp.forEach(function (b) { total += b.n || 0; });
      for (var i = 0; i < sp.length; i++) {
        cum += sp[i].p;
        n += sp[i].n || 0;
        if (cum >= p - 0.001) return { i: i, v: sp[i].v, w: sp[i].w, real: cum, n: n, total: total };
      }
      return sp.length ? { i: sp.length - 1, v: sp[sp.length - 1].v, w: sp[sp.length - 1].w, real: cum, n: n, total: total } : null;
    }
    function drawFace(z) {
      faceBox.innerHTML = '';
      if (!o.face || !z) return;
      var co = /co$/.test(o.face), face = o.face.replace(/co$/, '');
      if (face === '3d') deer(faceBox, zoneLimit(z, 11), o.deerImg);
      else if (face === 'beursault') beursault(faceBox, zoneLimit(z, 4), o.bslImg);
      else if (face === 'tri') {
        // Three faces of rings 6 to 10, one above the other, on their card.
        var svg3 = el('svg', { width: 92, height: 240, viewBox: '0 0 92 240', role: 'img', class: 'bk-cs-target' }, faceBox);
        el('rect', { x: 1, y: 1, width: 90, height: 238, rx: 3, fill: '#ffffff', stroke: '#c8cdd6' }, svg3);
        [41, 120, 199].forEach(function (cy) { rings(svg3, 46, cy, 38, 6, 10, WA, zoneLimit(z, 10), co); });
      } else {
        var svg = el('svg', { width: 200, height: 200, viewBox: '0 0 200 200', role: 'img', class: 'bk-cs-target' }, faceBox);
        if (face === 'field') rings(svg, 100, 100, 92, 1, 6, FIELD, zoneLimit(z, 6));
        else rings(svg, 100, 100, 92, face === 'wa5' ? 5 : (face === 'wa6' ? 6 : 1), 10, WA, zoneLimit(z, 10), co);
      }
      if (z.v === 'M') missZone(faceBox);
    }
    // Spread of the arrows by value, each series shown; the zone's values marked; share and number of arrows.
    function drawBars(z) {
      var keys = active(), values = [];
      keys.forEach(function (k) {
        (o.series[k].spread || []).forEach(function (b) { if (!values.some(function (x) { return x.v === b.v; })) values.push({ v: b.v, w: b.w }); });
      });
      values.sort(function (a, b) { return b.w - a.w; });
      values = values.filter(function (b) {
        return keys.some(function (k) { return (o.series[k].spread || []).some(function (x) { return x.v === b.v && x.p >= 0.05; }); });
      });
      var html = '';
      values.forEach(function (b) {
        var inZ = z && b.w >= z.w;
        html += '<div class="bk-cs-brow' + (inZ ? ' in' : '') + '"><span class="bk-cs-bv">' + esc(valueLabel(b.v)) + '</span><span class="bk-cs-bs">';
        keys.forEach(function (k) {
          var p = 0, n = 0;
          (o.series[k].spread || []).forEach(function (x) { if (x.v === b.v) { p = x.p; n = x.n || 0; } });
          var label = fmt(p, 1) + ' %' + (n ? ' (' + n + ')' : '');
          html += '<span class="bk-cs-b" title="' + esc(o.series[k].name) + ' : ' + esc(label) + '"><i class="bk-cs-s-' + k + '" style="width:' + Math.min(100, p) + '%"></i><em>' + esc(label) + '</em></span>';
        });
        html += '</span></div>';
      });
      bars.innerHTML = html;
    }
    function redraw() {
      var p = parseInt(pctIn.value, 10);
      pctOut.textContent = p + ' %';
      var z = zone(p);
      res.textContent = z ? T.zone.replace('{$a[pct]}', p).replace('{$a[ring]}', valueLabel(z.v)).replace('{$a[real]}', fmt(z.real, 1))
        .replace('{$a[n]}', z.n).replace('{$a[total]}', z.total) : T.zoneNone;
      drawFace(z);
      drawBars(z);
    }
    pctIn.addEventListener('input', function () { store(o.store, pctIn.value); redraw(); });
    redraw();
    return redraw;
  };

  // Scale of an end-by-end chart: whole-number graduations (1, 2, 5, 10… points apart, about six
  // of them) so that an end of 57 sits on the line written 57, a little room around the values,
  // never above `cap` (the most an end can score) nor below 0. {min, max, ticks: [values]}.
  window.BkAxis = function (lo, hi, cap) {
    var pad = Math.max(1, (hi - lo) * 0.1);
    var min = Math.max(0, Math.floor(lo - pad)), max = Math.ceil(hi + pad);
    if (cap && cap > 0) max = Math.min(max, cap);
    if (max <= min) max = min + 1;
    var raw = (max - min) / 6, step = 1;
    [1, 2, 5, 10, 20, 25, 50, 100, 200, 500].some(function (s) { step = s; return s >= raw; });
    min = Math.floor(min / step) * step;
    var top = Math.ceil(max / step) * step;
    max = cap && cap > 0 ? Math.min(top, cap) : top;
    if (max <= min) max = min + step;
    var ticks = [];
    for (var v = min; v <= max; v += step) ticks.push(v);
    if (ticks[ticks.length - 1] !== max) ticks.push(max);
    return { min: min, max: max, ticks: ticks };
  };

  // On a phone (the same width as the style sheet's), one thing at a time behind tabs.
  window.BkPhone = function () { return !!(window.matchMedia && window.matchMedia('(max-width: 640px)').matches); };

  // A row of tab buttons in bar: labels [text], the one shown `cur`, pick(index) when another is chosen.
  window.BkTabs = function (bar, labels, cur, pick) {
    bar.innerHTML = '';
    labels.forEach(function (l, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'bk-tab-b' + (i === cur ? ' on' : '');
      b.setAttribute('aria-pressed', i === cur ? 'true' : 'false');
      b.textContent = l;
      b.addEventListener('click', function () { if (i !== cur) pick(i); });
      bar.appendChild(b);
    });
  };

  // Success zones of the qualification and of the duels: two tabs on a phone, side by side
  // otherwise (the style sheet hides the bar and shows both panels on a wider screen).
  Array.prototype.forEach.call(document.querySelectorAll('.bk-zones'), function (box) {
    var panels = Array.prototype.filter.call(box.children, function (c) { return c.classList.contains('bk-zone-panel'); });
    if (panels.length < 2) return;
    var bar = document.createElement('div');
    bar.className = 'bk-tabs bk-ztabs';
    box.parentNode.insertBefore(bar, box);
    function show(i) {
      panels.forEach(function (p, k) { p.classList.toggle('on', k === i); });
      window.BkTabs(bar, panels.map(function (p) { var h = p.querySelector('h3'); return h ? h.textContent : ''; }), i, show);
    }
    show(0);
  });
})();
