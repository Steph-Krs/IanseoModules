/*
 * 1 April (engine: season.js), the day the French stick paper fish on people's backs. A shoal swims
 * behind the page and swerves round the pointer; paper fish wriggle on the edge of the cards and hop
 * away when touched. A click on the background throws them some food.
 */
AutSeason.add('april', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), shoal = [], bubbles = [], food = [], paper = [], due = 0;
    var TONES = [['#f2845c', '#ffd2b0'], ['#4a9fe0', '#c9e6fb'], ['#f2b632', '#fdeab0'], ['#d85a8a', '#f9cadb'], ['#3fae8c', '#bfeadb']];

    // The body and the tail apart, so that the tail can beat.
    var body = TONES.map(function (c) {
        return S.pic('<path d="M1 11Q12 1 25 3.6Q34 5.6 37 11Q34 16.4 25 18.4Q12 21 1 11Z" fill="' + c[0] + '"/><path d="M8 13Q18 19 30 14Q24 19 16 18Q10 16.6 8 13Z" fill="' + c[1] + '" opacity=".8"/><path d="M17 3.8Q22 -1.4 28 4.4Z" fill="' + c[0] + '"/>'
            + '<path d="M26 6Q23.4 11 26 16" stroke="' + c[1] + '" stroke-width="1.2" fill="none"/><circle cx="31" cy="9.4" r="1.9" fill="#fff"/><circle cx="31.6" cy="9.4" r="1" fill="#20263d"/>', 38, 22);
    });
    var tail = TONES.map(function (c) { return S.pic('<path d="M13 8Q7 6 1 0Q3 8 1 16Q7 10 13 8Z" fill="' + c[0] + '"/>', 14, 16); });

    function resize() {
        var n = Math.round(Math.max(6, Math.min(20, S.w * S.h / 62000)) * S.density);
        while (shoal.length < n) shoal.push({ x: S.rnd(0, S.w), y: S.rnd(0, S.h), vx: S.rnd(-60, 60), vy: S.rnd(-12, 12), s: S.rnd(.55, 1.15), a: S.rnd(0, 6), c: shoal.length % 5, dir: 1 });
        shoal.length = n;
    }
    function swim(dt, now) {
        var p = S.ptr, near = p && performance.now() - p.t < 350, sum = 0;
        shoal.forEach(function (f) { sum += f.vx; });
        shoal.forEach(function (f) {
            var ax = (sum > 0 ? 1 : -1) * 14 + Math.sin(now * .23 + f.a) * 30, ay = Math.sin(now * .9 + f.a) * 26, best = null, d2 = 90000;
            food.forEach(function (c) { var dx = c.x - f.x, dy = c.y - f.y, d = dx * dx + dy * dy; if (d < d2) { d2 = d; best = c; } });
            if (best) {
                var d = Math.sqrt(d2) || 1;
                ax += (best.x - f.x) / d * 420; ay += (best.y - f.y) / d * 420;
                if (d < 16) best.t = 0;
            }
            if (near) {
                var x = f.x + S.sx - p.x, y = f.y + S.sy - p.y, q = x * x + y * y;
                if (q < 13000) { q = Math.sqrt(q) || 1; ax += x / q * 1500; ay += y / q * 1100; }
            }
            if (f.y < 60) ay += 60; else if (f.y > S.h - 50) ay -= 60;
            f.vx += ax * dt; f.vy += ay * dt;
            var v = Math.sqrt(f.vx * f.vx + f.vy * f.vy) || 1, to = Math.max(34, Math.min(v, 270) * Math.pow(.55, dt));
            f.vx *= to / v; f.vy = Math.max(-to * .6, Math.min(to * .6, f.vy * to / v));
            f.x += f.vx * dt; f.y += f.vy * dt;
            if (f.x < -50) f.x = S.w + 44; else if (f.x > S.w + 50) f.x = -44;
            // It turns round on itself rather than flipping at once.
            f.dir += ((f.vx > 0 ? 1 : -1) - f.dir) * Math.min(1, dt * 6);
            var k = Math.abs(f.dir) < .15 ? (f.dir < 0 ? -.15 : .15) : f.dir, tilt = Math.atan2(f.vy, Math.abs(f.vx) + 20), beat = Math.sin(now * (5 + to * .05) + f.a), al = S.dark ? .72 : .6;
            // Drawn head to the right, then mirrored: the pic is turned by its scale.
            S.draw(g, tail[f.c], f.x - k * 23 * f.s * Math.cos(tilt), f.y - 23 * f.s * Math.sin(tilt), k > 0 ? tilt : -tilt, k * f.s * (.72 + .28 * beat), al, f.s);
            S.draw(g, body[f.c], f.x, f.y, k > 0 ? tilt : -tilt, k * f.s, al, f.s);
            if (Math.random() < dt * .1 && bubbles.length < 40) bubbles.push({ x: f.x + k * 19 * f.s, y: f.y, r: S.rnd(1.2, 3.6), a: S.rnd(0, 6) });
        });
    }

    var CUT = '<path d="M9 9L1 2.4Q3.6 9 1 15.6Z" fill="#fff" stroke="#6b7a99" stroke-width="1" stroke-linejoin="round"/><path d="M8 9Q17 .6 27 2.6Q35 4.4 38 9Q35 13.6 27 15.4Q17 17.4 8 9Z" fill="#fff" stroke="#6b7a99" stroke-width="1" stroke-linejoin="round"/>'
        + '<path d="M28 4.6Q25.6 9 28 13.4" stroke="#6b7a99" stroke-width=".9" fill="none"/><circle cx="32" cy="7.6" r="1.3" fill="#6b7a99"/><path d="M34 11.4Q35.4 11 36 10" stroke="#6b7a99" stroke-width=".9" fill="none"/><g stroke="{c}" stroke-width="1.5" fill="none" stroke-linecap="round"><path d="M14 6.6Q16 9 14 11.4M18.4 5Q20.8 9 18.4 13M23 4.6Q25 9 23 13.4"/></g>';
    function stick() {
        var at = S.seat(40, 18, .6);
        if (!at) return;
        var it = S.sit(at, CUT.replace('{c}', TONES[Math.floor(S.rnd(0, 5))][0]), 40, 18, { deep: 1, sx: Math.random() < .5 ? -1 : 1 });
        it.a = S.rnd(0, 6); it.vx = 0; it.vy = 0;
        paper.push(it);
    }
    function flop(it, dt, now) {
        if (!S.seen(it.c)) return false;
        if (!it.y && !it.vy && S.near(it, 4)) { it.dir = S.ptr.x > it.c.x + it.x ? -1 : 1; it.sx = it.dir; it.vy = -S.rnd(130, 200); it.go = 3; }
        if (it.y || it.vy) {
            it.vy += 720 * dt; it.y += it.vy * dt; it.x += it.dir * 95 * dt;
            it.rot = it.dir * Math.max(-.5, Math.min(.5, it.vy * .003));
            it.x = Math.max(24, Math.min(it.c.w - 24, it.x));
            if (it.y >= 0) { it.y = 0; it.vy = 0; it.rot = 0; if (--it.go > 0) it.vy = -S.rnd(90, 150); }
            S.put(it);
            return true;
        }
        // Now and then, a wriggle.
        var w = Math.max(0, Math.sin(now * .8 + it.a) - .75) * 4;
        if (w || it.w) { it.w = w; it.rot = Math.sin(now * 26) * .09 * w; it.sy = 1 + Math.sin(now * 26 + 1) * .08 * w; S.put(it); }
        return false;
    }

    function frame(dt, now) {
        g.clearRect(0, 0, S.w, S.h);
        if (Math.random() < dt * .8 && bubbles.length < 40) bubbles.push({ x: S.rnd(0, S.w), y: S.h + 8, r: S.rnd(1.6, 5), a: S.rnd(0, 6) });
        g.lineWidth = 1.1; g.strokeStyle = S.dark ? 'rgba(170,206,240,.5)' : 'rgba(80,130,190,.42)';
        bubbles.forEach(function (b) { b.y -= (24 + b.r * 9) * dt; b.x += Math.sin(now * 2 + b.a) * 9 * dt; g.beginPath(); g.arc(b.x, b.y, b.r, 0, 6.2832); g.stroke(); });
        bubbles = bubbles.filter(function (b) { return b.y > -10; });
        g.fillStyle = S.dark ? '#d9a35c' : '#a8733a';
        food.forEach(function (c) { c.y += 20 * dt; c.t -= dt; g.beginPath(); g.arc(c.x, c.y, 2.4, 0, 6.2832); g.fill(); });
        food = food.filter(function (c) { return c.t > 0 && c.y < S.h; });
        swim(dt, now);
        if ((due -= dt) <= 0) { due = 3; paper = paper.filter(function (i) { return !i.gone; }); if (paper.length < Math.min(9, Math.ceil(S.cards.length * .9))) stick(); }
        var busy = false;
        paper.forEach(function (it) { if (!it.gone && flop(it, dt, now)) busy = true; });
        return busy || food.length > 0;
    }
    resize();
    for (var i = Math.min(9, Math.ceil(S.cards.length * .9)); i > 0; i--) stick();
    return { frame: frame, resize: resize, tap: function (p) { for (var i = 0; i < 6 && food.length < 40; i++) food.push({ x: p.x + S.rnd(-22, 22), y: p.y + S.rnd(-12, 12), t: 12 }); } };
});
