/*
 * Christmas (engine: season.js). Strings of lights along the cards, brighter where the pointer goes;
 * baubles to roll; stars behind the page, and now and then a sleigh. A click on the background lights a
 * star.
 */
AutSeason.add('christmas', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), stars = [], balls = [], sleigh = null, wait = 4, i, at;
    var HUES = [[4, 86, 56], [42, 98, 56], [146, 62, 42], [212, 88, 58], [300, 62, 60]], STEP = 22;

    function star(s, anywhere) { s.x = S.rnd(0, S.w); s.y = anywhere ? S.rnd(0, S.h) : -8; s.r = S.rnd(1.6, 4.4); s.a = S.rnd(0, 6.3); s.v = S.rnd(5, 15); return s; }
    function resize() {
        var n = Math.round(Math.max(14, Math.min(60, S.w * S.h / 22000)) * S.density);
        while (stars.length < n) stars.push(star({}, true));
        stars.length = n;
    }
    function spark(x, y, r, a) {
        g.globalAlpha = a;
        g.beginPath();
        g.moveTo(x, y - r * 1.7); g.quadraticCurveTo(x, y, x + r * 1.7, y); g.quadraticCurveTo(x, y, x, y + r * 1.7); g.quadraticCurveTo(x, y, x - r * 1.7, y); g.quadraticCurveTo(x, y, x, y - r * 1.7);
        g.fill();
    }

    /** The string of a card: a wire that sags between its hooks, a light at every step. */
    function lights(c, n, now) {
        var b = S.strip(c, 8, 11), q = b.g, p = S.ptr, near = p && performance.now() - p.t < 700 && Math.abs(p.y - c.y) < 60;
        var slot = Math.floor(now * 2.4 + n * .37);
        if (!b.fresh && b.slot === slot && !near && !b.lit) return;
        b.slot = slot; b.lit = near;
        var span = STEP * 4, many = Math.max(1, Math.round((c.w - 28) / span)), wide = (c.w - 28) / many, x, k, y;
        q.clearRect(0, 0, c.w, 19);
        q.strokeStyle = S.dark ? '#5f7f68' : '#3f6a4c'; q.lineWidth = 1.1;
        q.beginPath(); q.moveTo(14, 7);
        for (k = 0; k < many; k++) q.quadraticCurveTo(14 + (k + .5) * wide, 15, 14 + (k + 1) * wide, 7);
        q.stroke();
        for (k = 0; k < many * 4; k++) {
            var t = (k % 4 + .5) / 4;
            x = 14 + (Math.floor(k / 4) + t) * wide; y = 7 + 16 * t * (1 - t);
            var h = HUES[k % 5], on = (k + slot) % 3 ? 1 : .3;
            if (near) on = Math.max(on, 1.25 * Math.exp(-Math.pow((x + c.x - p.x) / 60, 2)) + .3);
            if (on > .5) { q.fillStyle = 'hsla(' + h[0] + ',' + h[1] + '%,' + h[2] + '%,' + (.2 * Math.min(1.3, on)).toFixed(2) + ')'; q.beginPath(); q.arc(x, y + 3.4, 5.4 * Math.min(1.25, on), 0, 6.2832); q.fill(); }
            q.fillStyle = S.dark ? '#86a08d' : '#4d6b57'; q.fillRect(x - 1.1, y - .4, 2.2, 2);
            q.fillStyle = 'hsl(' + h[0] + ',' + (on > .5 ? h[1] : h[1] * .6) + '%,' + (on > .5 ? h[2] + 6 : h[2] * .72) + '%)';
            q.beginPath(); q.ellipse(x, y + 4, 2, 2.9, 0, 0, 6.2832); q.fill();
        }
    }

    var team = null, dark = null;
    function silhouette() {
        dark = S.dark;
        var c = dark ? '#aebbe0' : '#33456e', deer = '';
        [52, 74, 96].forEach(function (x, k) {
            deer += '<g transform="translate(' + x + ' ' + (9 - k * 1.6) + ')"><ellipse cx="7" cy="9" rx="6.2" ry="3.1"/><path d="M11 8L14.6 2.6L18.6 3.6L18 5.2L15.4 5.6L13 10Z"/><path d="M14.8 3L13.2 -1.4M14 .6L11.6 -.6M15.6 2.8L16.4 -1.6M16 .4L18 -1.2" stroke="' + c + '" stroke-width=".9" fill="none"/>'
                + '<path d="M3 11L-.6 15.6L-3 14.4M4.6 11.6L3.4 16.6L.8 17M10 11.6L14.4 14L15.6 17M11.4 10.6L16.4 11.6L18.4 14" stroke="' + c + '" stroke-width="1.3" fill="none" stroke-linejoin="round"/><path d="M1 8L-1 6.4" stroke="' + c + '" stroke-width="1.4"/></g>';
        });
        team = S.pic('<g fill="' + c + '"><path d="M4 12Q3 6 7 6L9 14H25L28 9H33Q34 19 25 20H11Q5 20 4 12Z"/><path d="M2 23.6H31Q37 23 37 18" stroke="' + c + '" stroke-width="1.4" fill="none"/><path d="M12 20V23.6M24 20V23.6" stroke="' + c + '" stroke-width="1.2"/>'
            + '<path d="M13 14Q12 6 17 5.6Q22 6 21.6 14Z"/><circle cx="17.6" cy="3.6" r="2.7"/><path d="M15 2.4Q17 -2.4 21.6 .6L20.4 3Z"/><path d="M8 13Q5 2 11 3Q14 4 12.6 13Z"/><path d="M20 9L27 8.4" stroke="' + c + '" stroke-width="1.7"/>' + deer
            + '<path d="M27 8.6Q44 14 60 15Q84 10 108 12" stroke="' + c + '" stroke-width=".6" fill="none"/></g>', 120, 28);
    }

    function frame(dt, now) {
        if (dark !== S.dark) silhouette();
        g.clearRect(0, 0, S.w, S.h);
        g.fillStyle = S.dark ? '#ffe7a8' : '#d9a21c';
        stars.forEach(function (s) {
            s.y += s.v * dt;
            if (s.y > S.h + 8) star(s);
            var tw = .5 + .5 * Math.sin(now * 1.7 + s.a * 5);
            spark(s.x, s.y, s.r * (.7 + .4 * tw) * (1 + (s.boom || 0) * 3), Math.min(1, (S.dark ? .3 : .26) + .5 * tw + (s.boom || 0)));
            if (s.boom) s.boom = s.boom < .02 ? 0 : s.boom * Math.pow(.12, dt);
        });
        g.globalAlpha = 1;
        if (sleigh) {
            sleigh.t += dt;
            var q = sleigh.t / sleigh.d, x = -140 + (S.w + 280) * q, y = sleigh.y - Math.sin(q * 3.14) * 70, slope = -Math.cos(q * 3.14) * 220 / (S.w + 280), s = S.w < 600 ? .85 : 1.25;
            // Dust of stars behind it.
            if (Math.random() < dt * 26) sleigh.dust.push({ x: x - 60 * s, y: y + S.rnd(-2, 9), t: 1.6, r: S.rnd(.7, 2) });
            g.fillStyle = S.dark ? '#ffe7a8' : '#d9a21c';
            sleigh.dust.forEach(function (d) { d.t -= dt; d.y += 14 * dt; if (d.t > 0) spark(d.x, d.y, d.r, d.t / 1.6); });
            sleigh.dust = sleigh.dust.filter(function (d) { return d.t > 0; });
            S.draw(g, team, x, y, Math.atan(slope), s, S.dark ? .8 : .7);
            if (q >= 1) { sleigh = null; wait = S.rnd(22, 40); }
        } else if ((wait -= dt) <= 0) sleigh = { t: 0, d: Math.max(6, S.w / 105), y: S.rnd(S.h * .2, S.h * .5), dust: [] };
        S.cards.forEach(function (c, n) { if (S.seen(c) && c.w > 90) lights(c, n, now); });
        var busy = !!sleigh;
        balls.forEach(function (b) { if (!b.gone && S.roll(b, dt)) busy = true; });
        return busy;
    }
    ['#d8322f', '#d9a21c', '#2f7fd0', '#1f8a55', '#b5479f', '#d8322f', '#d9a21c'].slice(0, Math.ceil(S.cards.length * .8)).forEach(function (c) {
        if (!(at = S.seat(20, 20, .6))) return;
        balls.push(S.sit(at, '<circle cx="10" cy="10" r="9.4" fill="' + c + '"/><path d="M.8 11.6Q10 16.4 19.2 11.6" stroke="#fff" stroke-opacity=".75" stroke-width="1.6" fill="none"/><path d="M1.6 7.6Q10 12 18.4 7.6" stroke="#fff" stroke-opacity=".45" stroke-width="1" fill="none"/><rect x="8" y="-1.6" width="4" height="3" rx=".8" fill="#e8d08a"/><ellipse cx="6.6" cy="5.6" rx="2.2" ry="1.5" fill="#fff" opacity=".6" transform="rotate(-35 6.6 5.6)"/>', 20, 20,
            { r: 9.4, vx: 0, vy: 0, pivot: '50% 50%', rot: S.rnd(-.5, .5) }));
    });
    resize();
    return { frame: frame, resize: resize, look: function () { S.strips.forEach(function (b) { b.slot = -1; }); }, tap: function (p) { var s = stars[Math.floor(Math.random() * stars.length)]; s.x = p.x; s.y = p.y; s.boom = 1; } };
});
