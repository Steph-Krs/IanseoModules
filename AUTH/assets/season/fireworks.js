/*
 * Fireworks (engine: season.js), behind the page, bursting away from the cards and the texts; small
 * fountains of sparks on the edge of the cards, which is what a page full of cards, or a phone, has room
 * for. A click on the background launches a rocket.
 *
 * newyear   all colours, and now and then the figures of the year
 * july14    blue, white and red; the display team crosses the sky, small flags wave on the cards
 */
(function () {
'use strict';

function show(S, o) {
    var rockets = [], sparks = [], fountains = [], bits = [], wait = .4, next = 1.4, shot = 0, calm = true, over = null;
    var back = S.back.getContext('2d');
    var hues = o.hues;

    // In December, the year that comes.
    var d = new Date(), year = String(d.getFullYear() + (d.getMonth() === 11 ? 1 : 0));

    /** WHITE: a hue of its own, silver on a light page. */
    function colour(h, a, light) {
        if (h === WHITE) return S.dark ? 'rgba(255,255,255,' + a + ')' : 'rgba(' + (light ? '176,186,204' : '132,144,168') + ',' + a + ')';
        return 'hsla(' + h + ',' + (S.dark ? '96%,' + (light || 66) + '%' : '88%,' + (light ? 52 : 46) + '%') + ',' + a + ')';
    }

    /** Share of the surroundings of a point taken by a card or a text. */
    function taken(x, y, r) {
        var n = 0, i, k, c, all = S.cards.concat(S.texts);
        for (i = 0; i < 9; i++) {
            var px = x + S.sx + (i % 3 - 1) * r, py = y + S.sy + (Math.floor(i / 3) - 1) * r;
            for (k = 0; k < all.length; k++) {
                c = all[k];
                if (px > c.x && px < c.x + c.w && py > c.y && py < c.y + c.h) { n++; break; }
            }
        }
        return n / 9;
    }
    /** Of a few points drawn at random, the one that shows best. */
    function spot(wide) {
        var best = null, m = 2;
        for (var i = 0; i < 24 && m > 0; i++) {
            var x = S.rnd(S.w * .05, S.w * .95), y = S.rnd(S.h * .12, S.h * .6), v = taken(x, y, wide ? 120 : 90);
            if (v < m) { m = v; best = { x: x, y: y, busy: v }; }
        }
        return best;
    }

    function launch(x, y, figures) {
        if (rockets.length > 5) return;
        var x0 = x + S.rnd(-40, 40);
        rockets.push({ x: x0, y: S.h + 5, x0: x0, tx: x, ty: y, h: hues[shot++ % hues.length], t: 0, d: S.rnd(.75, 1.05), figures: figures });
    }

    /** The figures as points, read once from a drawing of them. */
    var points = null;
    function digits() {
        if (points) return points;
        var c = document.createElement('canvas'), g = c.getContext('2d'), x, y;
        points = [];
        c.width = 220; c.height = 70;
        g.font = '700 64px sans-serif';
        g.textAlign = 'center';
        g.textBaseline = 'middle';
        g.fillText(year, 110, 36);
        var px = g.getImageData(0, 0, 220, 70).data;
        for (y = 2; y < 70; y += 5) for (x = 2; x < 220; x += 5) if (px[(y * 220 + x) * 4 + 3] > 120) points.push([x - 110, y - 35]);
        return points;
    }

    function burst(r) {
        var i, n, a, v, room = Math.round(620 * S.density) - sparks.length;
        if (r.figures) {
            // They open quickly, then stay in place long enough to be read.
            digits().slice(0, Math.max(0, room)).forEach(function (p) {
                sparks.push({ x: r.x, y: r.y, vx: p[0] * 9.2, vy: p[1] * 9.2, h: r.h, t: 2.6, l: 2.6, r: 1.5, g: 5, k: .004 });
            });
            return;
        }
        n = Math.max(0, Math.min(room, Math.round((S.w < 600 ? 60 : 110) * S.density)));
        v = S.rnd(210, 330) * (S.w < 600 ? .7 : 1);
        for (i = 0; i < n; i++) {
            a = i / n * 6.2832 + S.rnd(-.06, .06);
            var s = v * (i % 3 ? 1 : .52) * S.rnd(.86, 1.05), l = S.rnd(1.2, 2.1);
            sparks.push({ x: r.x, y: r.y, vx: Math.cos(a) * s, vy: Math.sin(a) * s, h: i % 3 ? r.h : o.mix(r.h), t: l, l: l, r: S.rnd(1.1, 2), g: 62, k: .17 });
        }
    }

    function dot(g, x, y, r, c) { g.fillStyle = c; g.beginPath(); g.arc(x, y, r, 0, 6.2832); g.fill(); }
    function streak(g, x, y, vx, vy, w, c) { g.strokeStyle = c; g.lineWidth = w; g.beginPath(); g.moveTo(x, y); g.lineTo(x - vx, y - vy); g.stroke(); }

    /* ---------- Sky ---------- */

    function sky(dt) {
        wait -= dt;
        if (wait <= 0) {
            wait = S.rnd(1.5, 4.2);
            var figures = o.figures && shot % 6 === 2 && S.w > 360, p = spot(figures);
            // Nothing to see behind a page covered with cards: fewer rockets.
            if (p.busy > .7) wait *= 1.8;
            launch(p.x, p.y, figures && p.busy < .25);
        }
        if (!rockets.length && !sparks.length && !(o.planes && o.planes.busy())) {
            if (!calm) { back.clearRect(0, 0, S.w, S.h); calm = true; }
            return;
        }
        calm = false;
        // The image before fades instead of being wiped: that makes the trails.
        back.globalCompositeOperation = 'destination-out';
        back.fillStyle = 'rgba(0,0,0,' + Math.min(1, dt * (S.dark ? 9 : 13)) + ')';
        back.fillRect(0, 0, S.w, S.h);
        back.globalCompositeOperation = S.dark ? 'lighter' : 'source-over';
        back.lineCap = 'round';
        rockets.forEach(function (r) {
            r.t += dt;
            var q = Math.min(1, r.t / r.d), e = 1 - (1 - q) * (1 - q), y = r.y, x = r.x;
            r.x = r.x0 + (r.tx - r.x0) * e;
            r.y = S.h + 5 + (r.ty - S.h - 5) * e;
            streak(back, r.x, r.y, r.x - x, r.y - y, 2.2, colour(r.h, .9));
            if (q >= 1) { r.gone = true; burst(r); }
        });
        rockets = rockets.filter(function (r) { return !r.gone; });
        sparks.forEach(function (p) {
            var drag = Math.pow(p.k, dt), life, x = p.x, y = p.y;
            p.vx *= drag;
            p.vy = p.vy * drag + p.g * dt;
            p.x += p.vx * dt;
            p.y += p.vy * dt;
            p.t -= dt;
            life = p.t / p.l;
            if (life <= 0) return;
            // Towards the end they twinkle.
            var a = Math.min(1, life * 1.9) * (life < .4 ? .55 + .45 * Math.random() : 1);
            streak(back, p.x, p.y, p.x - x, p.y - y, p.r * 1.5, colour(p.h, a, life > .75 ? 82 : 0));
        });
        sparks = sparks.filter(function (p) { return p.t > 0; });
        if (o.planes) { back.globalCompositeOperation = 'source-over'; o.planes.draw(back, dt); }
    }

    /* ---------- Edge of the cards ---------- */

    function edges(dt) {
        next -= dt;
        if (next <= 0) {
            next = S.rnd(1.6, 4);
            var seen = S.cards.filter(function (c) { return c.y > S.sy + 60 && c.y < S.sy + S.h - 90 && c.w > 60; });
            if (seen.length) {
                var c = seen[Math.floor(Math.random() * seen.length)];
                fountains.push({ c: c, x: S.rnd(24, c.w - 24), t: S.rnd(1.6, 2.8), h: hues[Math.floor(Math.random() * 3)] });
            }
        }
        if (!fountains.length && !bits.length) return;
        if (!over) over = S.front().getContext('2d');
        over.clearRect(0, 0, S.w, S.h);
        fountains.forEach(function (f) {
            f.t -= dt;
            f.due = (f.due || 0) + dt * 75 * S.density;
            var x = f.c.x + f.x, y = f.c.y;
            for (; f.due > 1; f.due--) {
                var l = S.rnd(.35, .75);
                bits.push({ x: x, y: y, vx: S.rnd(-62, 62), vy: S.rnd(-165, -70), h: f.h === WHITE ? WHITE : f.h + S.rnd(-12, 12), t: l, l: l });
            }
            dot(over, x - S.sx, y - S.sy, 5, colour(f.h, .25));
            dot(over, x - S.sx, y - S.sy, 2, colour(f.h, .9, 85));
        });
        fountains = fountains.filter(function (f) { return f.t > 0; });
        bits.forEach(function (p) {
            p.vy += 330 * dt;
            p.x += p.vx * dt;
            p.y += p.vy * dt;
            p.t -= dt;
            if (p.t > 0) streak(over, p.x - S.sx, p.y - S.sy, p.vx * .035, p.vy * .035, 1.4, colour(p.h, Math.min(1, p.t / p.l * 1.5)));
        });
        bits = bits.filter(function (p) { return p.t > 0; });
        if (!fountains.length && !bits.length) over.clearRect(0, 0, S.w, S.h);
    }

    function frame(dt, now) {
        if (o.planes) o.planes.move(dt);
        sky(dt);
        edges(dt);
        if (o.flags) o.flags(dt, now);
        return rockets.length + sparks.length + fountains.length + bits.length > 0 || !!(o.planes && o.planes.busy());
    }

    return { frame: frame, tap: function (p) { launch(p.x, Math.max(40, p.y), false); }, resize: function () { calm = false; } };
}

var WHITE = -1;

AutSeason.add('newyear', function (S) {
    return show(S, { hues: [44, 205, 338, 152, 268, 18], mix: function (h) { return (h + 40) % 360; }, figures: true });
});

/* ---------- 14 July ---------- */

/** Eight planes in a wedge, trailing the three colours: drawn behind the page, like all the rest of the sky. */
function team(S) {
    var on = false, x = 0, y = 0, dir = 1, wait = 5, bank = 0, body = null, tint = null;
    // Place of each plane in the wedge, behind the first and to the side; and its colour.
    var wedge = [[0, 0, 1], [26, -11, 1], [26, 11, 1], [52, -22, 0], [52, 22, 2], [78, -33, 0], [78, 33, 2], [52, 0, 1]];
    function pics() {
        tint = S.dark;
        var c = S.dark ? '#cfd8e8' : '#3a4a68';
        body = S.pic('<path d="M22 5L15 3.9L9 .4H6.6L9.6 4L3.6 4.1L1.4 2H0L1 5L0 8H1.4L3.6 5.9L9.6 6L6.6 9.6H9L15 6.1Z" fill="' + c + '"/>', 22, 10);
    }
    pics();
    return {
        busy: function () { return on; },
        move: function (dt) {
            if (tint !== S.dark) pics();
            if (!on) {
                if ((wait -= dt) > 0) return;
                on = true; dir = Math.random() < .5 ? 1 : -1;
                x = dir > 0 ? -40 : S.w + 40; y = S.rnd(S.h * .14, S.h * .5); bank = S.rnd(-.05, .02);
            }
            x += dir * Math.max(300, S.w * .34) * dt;
            y += bank * Math.max(300, S.w * .34) * dt;
            if (dir > 0 ? x > S.w + 760 : x < -760) { on = false; wait = S.rnd(14, 26); }
        },
        draw: function (g, dt) {
            if (!on) return;
            var k = S.w < 600 ? .62 : 1, long = 620 * k;
            // The canvas keeps a fading print of the image before: the smoke is laid down lightly each time.
            var light = S.dark ? ['86,132,255', '245,248,255', '255,84,92'] : ['36,84,190', '168,178,198', '222,44,56'];
            [0, 1, 2].forEach(function (c) {
                var side = (c - 1) * 21 * k, tail = x - dir * long, from = x - dir * 34 * k;
                var ink = g.createLinearGradient(tail, 0, from, 0);
                ink.addColorStop(0, 'rgba(' + light[c] + ',0)');
                ink.addColorStop(.75, 'rgba(' + light[c] + ',' + (S.dark ? .1 : .13) + ')');
                ink.addColorStop(1, 'rgba(' + light[c] + ',' + (S.dark ? .2 : .26) + ')');
                g.fillStyle = ink;
                g.beginPath();
                var yT = y - bank * long, yF = y - bank * 34 * k;
                g.moveTo(from, yF + side - 4 * k);
                g.quadraticCurveTo((from + tail) / 2, (yF + yT) / 2 + side - 12 * k, tail, yT + side * 1.5 - 17 * k);
                g.lineTo(tail, yT + side * 1.5 + 17 * k);
                g.quadraticCurveTo((from + tail) / 2, (yF + yT) / 2 + side + 12 * k, from, yF + side + 4 * k);
                g.fill();
            });
            wedge.forEach(function (p) { S.draw(g, body, x - dir * p[0] * k, y - bank * p[0] + p[1] * k, dir > 0 ? bank : 3.1416 + bank, k); });
        }
    };
}

/** Small flags planted on the cards; they flap harder when the pointer passes. */
function flags(S) {
    var due = 0;
    function plant() {
        var at = S.seat(30, 34, .5);
        if (!at) return;
        var it = S.sit(at, '<path d="M3 34V2" stroke="#8a6a3c" stroke-width="1.8" stroke-linecap="round"/><circle cx="3" cy="1.8" r="1.7" fill="#d9a928"/>'
            + '<g><path class="f" d="M4 4h8v15h-8z" fill="#1f4fae"/><path class="f" d="M12 4h8v15h-8z" fill="#ffffff"/><path class="f" d="M20 4h8v15h-8z" fill="#d92b3a"/></g>', 30, 34, { deep: 1 });
        it.f = it.el.querySelectorAll('.f'); it.a = S.rnd(0, 6); it.gust = 0;
    }
    /** A stripe between two heights that follow the wave. */
    function edge(it, x, now) { return Math.sin(now * (3.2 + it.gust * 5) - x * .3 + it.a) * (x - 4) / 24 * (1.7 + it.gust * 1.6); }
    return function (dt, now) {
        if ((due -= dt) <= 0) { due = 3; for (var n = S.items.length; n < Math.min(12, Math.ceil(S.cards.length * 1.3)); n++) plant(); }
        S.items.forEach(function (it) {
            if (!it.f || !S.seen(it.c)) return;
            it.gust = S.near(it, 14) ? 1 : it.gust * Math.pow(.25, dt);
            for (var i = 0; i < 3; i++) {
                var a = 4 + i * 8, b = a + 8, ya = edge(it, a, now), yb = edge(it, b, now), m = edge(it, a + 4, now) * 2 - (ya + yb) / 2;
                it.f[i].setAttribute('d', 'M' + a + ' ' + (4 + ya).toFixed(1) + 'Q' + (a + 4) + ' ' + (4 + m).toFixed(1) + ' ' + b + ' ' + (4 + yb).toFixed(1) + 'V' + (19 + yb).toFixed(1)
                    + 'Q' + (a + 4) + ' ' + (19 + m).toFixed(1) + ' ' + a + ' ' + (19 + ya).toFixed(1) + 'Z');
            }
        });
    };
}

AutSeason.add('july14', function (S) {
    return show(S, { hues: [222, WHITE, 354], mix: function (h) { return h === WHITE ? 222 : WHITE; }, planes: team(S), flags: flags(S) });
});
})();
