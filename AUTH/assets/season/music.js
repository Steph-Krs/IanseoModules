/*
 * Music day, 21 June (engine: season.js); without a sound. A staff runs behind the page with its notes,
 * and the edge of the cards dances like the bars of an equaliser, higher where the pointer goes. A click
 * on the background scatters notes.
 */
AutSeason.add('music', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), notes = [], loose = [], BAR = 9, TEMPO = 1.95;
    var GLYPHS = [
        [18, 30, '<ellipse cx="6" cy="25" rx="5.4" ry="4" transform="rotate(-22 6 25)" fill="{c}"/><path d="M11 24V2" stroke="{c}" stroke-width="1.8"/><path d="M11 2Q12 8 16 11Q18 14 15.6 19Q16 13 11 11Z" fill="{c}"/>'],
        [30, 30, '<ellipse cx="6" cy="25" rx="5.4" ry="4" transform="rotate(-22 6 25)" fill="{c}"/><ellipse cx="22.6" cy="22" rx="5.4" ry="4" transform="rotate(-22 22.6 22)" fill="{c}"/><path d="M11 24V5L27.6 2V21" stroke="{c}" stroke-width="1.8" fill="none"/><path d="M11 5L27.6 2V7L11 10Z" fill="{c}"/>'],
        [14, 30, '<ellipse cx="6" cy="25" rx="5.4" ry="4" transform="rotate(-22 6 25)" fill="{c}"/><path d="M11 24V2" stroke="{c}" stroke-width="1.8"/>']
    ];
    var TONES = ['#e53977', '#7c4dff', '#1e88e5', '#00a88f', '#f39c12'], pics = [];
    GLYPHS.forEach(function (n) { TONES.forEach(function (c) { pics.push(S.pic(n[2].replace(/\{c\}/g, c), n[0], n[1])); }); });

    function line(x, now) { return S.h * .5 + Math.sin(x / 260 - now * .5) * S.h * .13 + Math.sin(x / 131 + now * .33) * S.h * .045; }
    function put(n, x) { n.x = x; n.l = Math.floor(S.rnd(0, 9)); n.p = pics[Math.floor(S.rnd(0, pics.length))]; n.s = S.rnd(.75, 1.05); n.dy = 0; n.v = 0; return n; }
    function resize() {
        var gap = S.w < 600 ? 74 : 92, n = Math.max(3, Math.round((S.w + 120) / gap * Math.max(.5, S.density)));
        notes.length = 0;
        for (var i = 0; i < n; i++) notes.push(put({}, i * (S.w + 120) / n));
    }
    function staff(dt, now) {
        var gap = S.w < 600 ? 10 : 13, k, x, p = S.ptr, near = p && performance.now() - p.t < 300;
        g.lineWidth = 1.2;
        g.strokeStyle = S.dark ? 'rgba(170,190,226,.34)' : 'rgba(84,110,160,.3)';
        for (k = -2; k <= 2; k++) {
            g.beginPath();
            for (x = -10; x <= S.w + 30; x += 30) g.lineTo(x, line(x, now) + k * gap * (1 + .16 * Math.sin(x / 300 + now * .4)));
            g.stroke();
        }
        var beat = Math.pow(1 - (now * TEMPO) % 1, 3);
        notes.forEach(function (n) {
            n.x -= 46 * dt;
            if (n.x < -40) put(n, n.x + S.w + 120);
            var y = line(n.x, now) + (n.l - 4) * gap / 2;
            if (near && Math.abs(p.x - S.sx - n.x) < 46 && Math.abs(p.y - S.sy - y - n.dy) < 46) n.v = (p.y - S.sy > y + n.dy ? -1 : 1) * 260;
            // Pulled back to its line like a string.
            n.v += -n.dy * 60 * dt; n.v *= Math.pow(.12, dt); n.dy += n.v * dt;
            S.draw(g, n.p, n.x, y + n.dy - 8, n.dy * .01, n.s * (1 + .1 * beat), S.dark ? .85 : .7);
        });
    }
    /** Bars on the edge of the cards: a shape that runs along the edge, on the beat. */
    function bars(now) {
        var p = S.ptr, near = p && performance.now() - p.t < 900, beat = Math.pow(1 - (now * TEMPO) % 1, 2);
        S.cards.forEach(function (c, n) {
            if (!S.seen(c) || c.w < 120) return;
            var b = S.strip(c, 26, 1), top = Math.max(4, Math.min(24, b.room + 2)), q = b.g, i, x, h;
            q.clearRect(0, 0, c.w, 27);
            for (i = 0, x = 14; x < c.w - 20; i++, x += BAR) {
                h = .12 + Math.max(0, Math.sin(i * .21 + now * 1.7 + n) * Math.sin(i * .057 - now * .9 + n * 2)) * (.35 + .65 * beat) + .14 * Math.abs(Math.sin(i * 1.7 + now * 6));
                if (near && Math.abs(p.y - c.y) < 60) h += .9 * Math.exp(-Math.pow((x + c.x - p.x) / 46, 2)) * (.6 + .4 * Math.sin(now * 14 + i));
                h = Math.max(1.6, Math.min(1, h) * top);
                q.fillStyle = 'hsla(' + (200 + (x / c.w * 170 + now * 14) % 170) + ',' + (S.dark ? '78%,66%' : '74%,56%') + ',.82)';
                q.fillRect(x, 26 - h, BAR - 3.4, h);
            }
        });
    }
    function frame(dt, now) {
        g.clearRect(0, 0, S.w, S.h);
        staff(dt, now);
        loose.forEach(function (n) { n.vy += 120 * dt; n.x += n.vx * dt; n.y += n.vy * dt; n.t -= dt; S.draw(g, n.p, n.x, n.y, n.vx * .003, n.s, Math.max(0, Math.min(1, n.t * 1.4))); });
        loose = loose.filter(function (n) { return n.t > 0; });
        bars(now);
        return loose.length > 0;
    }
    resize();
    return { frame: frame, resize: resize, tap: function (p) { for (var i = 0; i < 9 && loose.length < 50; i++) loose.push({ x: p.x, y: p.y, vx: S.rnd(-130, 130), vy: S.rnd(-210, -60), t: S.rnd(1, 1.9), s: S.rnd(.6, 1), p: pics[Math.floor(S.rnd(0, pics.length))] }); } };
});
