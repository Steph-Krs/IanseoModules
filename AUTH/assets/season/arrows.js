/*
 * Arrows (engine: season.js), for two days of the year.
 *
 * sebastien   Saint Sebastian, patron of the archers: arrows stick in the edge of the cards and quiver
 *             when the pointer comes by; on one of them stands the wooden bird of the companies' shoot,
 *             and who hits it is king for the year. A click on the background: an arrow in its target.
 * valentine   Hearts rise behind the page; Cupid, hovering over a card, shoots at them and then goes to
 *             another one. A click on the background: he shoots there.
 */
(function () {
    'use strict';

    var ARROW = '<path d="M9 5H56" stroke="#8a5a2b" stroke-width="2.2" stroke-linecap="round"/><path d="M9 4.4H56" stroke="#d9a35c" stroke-width=".8"/>'
        + '<path d="M55 2.2L64 5L55 7.8Z" fill="#8f99a8"/><path d="M55 2.2L64 5H55Z" fill="#c9d1dc"/>'
        + '<path d="M6 5L1 .6H12L18 5Z" fill="{a}"/><path d="M6 5L1 9.4H12L18 5Z" fill="{b}"/><circle cx="5" cy="5" r="1.7" fill="#f4e3b5" stroke="#8a5a2b" stroke-width=".6"/>';
    function arrow(a, b) { return ARROW.replace('{a}', a).replace('{b}', b); }

    /** An arrow in the air: straight, a little lower at the end than it aimed. */
    function flight(x0, y0, x1, y1, t, pic, end) { return { x0: x0, y0: y0, x1: x1, y1: y1, t: 0, d: t, pic: pic, end: end, a: Math.atan2(y1 - y0, x1 - x0) }; }
    function fly(S, g, f, dt) {
        f.t += dt;
        var q = Math.min(1, f.t / f.d), x = f.x0 + (f.x1 - f.x0) * q, y = f.y0 + (f.y1 - f.y0) * q;
        // Its point is at x, y.
        S.draw(g, f.pic, x - Math.cos(f.a) * f.pic.w / 2, y - Math.sin(f.a) * f.pic.w / 2, f.a);
        if (q >= 1) { f.gone = true; if (f.end) f.end(x, y); }
    }

    /* ---------- Saint Sebastian ---------- */

    AutSeason.add('sebastien', function (S) {
        var g = S.back.getContext('2d'), over = null;
        var pairs = [['#c62828', '#f2b632'], ['#1f5fae', '#f5f5f5'], ['#2e7d4f', '#f2b632'], ['#c62828', '#f5f5f5']];
        var arts = pairs.map(function (p) { return arrow(p[0], p[1]); }), pics = arts.map(function (a) { return S.pic(a, 65, 10); });
        var feather = ['#c62828', '#d99a1c', '#1f5fae', '#2e7d4f'].map(function (c) {
            return S.pic('<path d="M2 7Q10 -1 27 3Q18 12 6 9Z" fill="' + c + '" opacity=".85"/><path d="M0 8.5Q12 6 25 3.6" stroke="#fff" stroke-opacity=".75" fill="none"/>', 28, 12);
        });
        var fl = [], air = [], stuck = [], aims = [], bits = [], bird = null, wait = 1, shot = 0;

        function plume(f, anywhere) {
            f.x = S.rnd(0, S.w); f.y = anywhere ? S.rnd(0, S.h) : -14; f.v = S.rnd(16, 30); f.a = S.rnd(0, 6.3); f.p = feather[Math.floor(S.rnd(0, 4))]; f.s = S.rnd(.55, 1);
            return f;
        }
        function resize() {
            var n = Math.round(Math.max(6, Math.min(20, S.w * S.h / 60000)) * S.density);
            while (fl.length < n) fl.push(plume({}, true));
            fl.length = n;
        }

        /** The bird of the shoot, painted wood on its pole; the crown shows when it is hit. */
        function perch() {
            var best = null, n, at;
            for (n = 0; n < 8; n++) { at = S.seat(34, 52, .5); if (at && S.seen(at.c) && (!best || at.s > best.s)) best = at; }
            if (!best) return;
            bird = S.sit(best, '<path d="M17 52V24" stroke="#7a5230" stroke-width="2.6"/><path d="M11 52H23" stroke="#7a5230" stroke-width="2.4" stroke-linecap="round"/>'
                + '<g class="b"><path d="M3 22L12 17L10 25Z" fill="#c62828"/><path d="M1 18L12 15.5L11 21Z" fill="#1f5fae"/>'
                + '<path d="M9 20Q10 11 20 11Q24 11 26 14Q27 24 17 25Q11 25 9 20Z" fill="#2e8b57"/><path d="M12 18Q17 14 21 19Q17 24 12 18Z" fill="#f2b632"/>'
                + '<circle cx="24" cy="13" r="4.6" fill="#2e8b57"/><path d="M27.6 11.4L33 13.6L27.4 15Z" fill="#e0861c"/><circle cx="25" cy="12.2" r="1" fill="#1b1b1b"/></g>'
                + '<g class="k" style="display:none"><path d="M19 8.6L18 2L21.5 5L24 .8L26.5 5L30 2L29 8.6Z" fill="#f2b632" stroke="#b07a10" stroke-width=".7"/></g>', 34, 52);
            bird.turn = 0;
        }
        function crown() {
            bird.turn = 1.7; bird.king = 9;
            bird.el.querySelector('.k').style.display = '';
            for (var i = 0; i < 26 * S.density; i++) {
                bits.push({ x: bird.c.x + bird.x, y: bird.c.y - 34 * bird.s, vx: S.rnd(-120, 120), vy: S.rnd(-210, -40), t: S.rnd(.7, 1.4), c: ['#f2b632', '#c62828', '#1f5fae'][i % 3], r: S.rnd(1, 2.3) });
            }
        }

        function shoot() {
            var i = shot++ % 4, left = Math.random() < .5, at, x, y;
            // One arrow in four for the bird.
            if (bird && !bird.gone && S.seen(bird.c) && shot % 4 === 0 && !(bird.king > 0)) {
                x = bird.c.x + bird.x - S.sx; y = bird.c.y - S.sy - 33 * bird.s;
                air.push(flight(left ? -40 : S.w + 40, y - S.rnd(60, 160), x, y, .5, pics[i], function () { if (!bird.gone) crown(); }));
                return;
            }
            at = S.seat(50, 14, .5);
            if (!at || !S.seen(at.c)) return;
            // As steep as the space above the card allows.
            var room = S.room(at.c, at.x + (left ? -20 : 20), 60), a = Math.asin(Math.max(.2, Math.min(.8, (room + 9) / 62)));
            if (!left) a = Math.PI - a;
            x = at.c.x + at.x - S.sx; y = at.c.y - S.sy + 2;
            var far = Math.max(S.w, S.h) * .8, c = at.c;
            air.push(flight(x - Math.cos(a) * far, y - Math.sin(a) * far, x, y, .5, pics[i], function () {
                if (S.cards.indexOf(c) < 0 || !c.w) return;
                var it = S.sit({ c: c, x: at.x - 32 }, arts[i], 65, 10, { pivot: '100% 50%', deep: 7, rot: a, w: 65 });
                it.a = a; it.q = .16; it.t = 0;
                stuck.push(it);
                if (stuck.length > Math.max(4, Math.min(14, S.cards.length * 2))) stuck.shift().out = .6;
            }));
        }

        function frame(dt, now) {
            g.clearRect(0, 0, S.w, S.h);
            fl.forEach(function (f) {
                f.y += f.v * dt;
                f.x += Math.sin(now * .9 + f.a) * 16 * dt;
                S.draw(g, f.p, f.x, f.y, Math.sin(now * 1.1 + f.a) * .7, f.s, S.dark ? .75 : .6);
                if (f.y > S.h + 14) plume(f);
            });
            aims.forEach(function (m) {
                m.t -= dt;
                var r = 26 * Math.min(1, (4 - m.t) * 7), a = Math.min(1, m.t * 1.5), x = m.x - S.sx, y = m.y - S.sy;
                g.globalAlpha = Math.max(0, a);
                ['#f7f7f7', '#2b2b2b', '#2f9fd8', '#e0403a', '#f6d13a'].forEach(function (c, k) {
                    g.fillStyle = c; g.beginPath(); g.arc(x, y, r * (1 - k * .2), 0, 6.2832); g.fill();
                    if (!k) { g.strokeStyle = 'rgba(90,100,120,.6)'; g.lineWidth = 1; g.stroke(); }
                });
                g.globalAlpha = 1;
                if (m.hit) S.draw(g, m.pic, x - Math.cos(m.a) * 30, y - Math.sin(m.a) * 30, m.a + .1 * Math.exp(-6 * (m.hit += dt)) * Math.sin(m.hit * 70), 1, Math.max(0, a));
            });
            aims = aims.filter(function (m) { return m.t > 0; });

            wait -= dt;
            if (wait <= 0) { shoot(); wait = stuck.length < 5 && shot < 30 ? S.rnd(.25, .7) : S.rnd(2, 4.5); }
            air.forEach(function (f) { fly(S, g, f, dt); });
            air = air.filter(function (f) { return !f.gone; });

            var busy = air.length > 0;
            stuck.forEach(function (it) { if (S.near(it, 4) && it.q < .02) { it.q = .1; it.t = 0; } });
            S.items.slice().forEach(function (it) {
                if (it.out) { it.out -= dt; it.el.style.opacity = Math.max(0, it.out / .6); if (it.out <= 0) it.drop(); }
                if (!it.q) return;
                it.t += dt;
                it.q *= Math.pow(.02, dt);
                if (it.q < .003) it.q = 0;
                it.rot = it.a + it.q * Math.sin(it.t * 62);
                S.put(it);
                busy = true;
            });
            stuck = stuck.filter(function (it) { return !it.gone; });
            if (bird && bird.gone) bird = null;
            if (bird) {
                if (bird.turn > 0) { bird.turn -= dt; var b = bird.el.querySelector('.b'); b.style.transformOrigin = '17px 20px'; b.style.transform = bird.turn > 0 ? 'scaleX(' + Math.cos((1.7 - bird.turn) * (1.7 - bird.turn + 6) * 2.2).toFixed(2) + ')' : ''; busy = true; }
                if (bird.king > 0 && (bird.king -= dt) <= 0) bird.el.querySelector('.k').style.display = 'none';
            } else if (now % 4 < .05) perch();
            if (bits.length || over) {
                if (!over) over = S.front().getContext('2d');
                over.clearRect(0, 0, S.w, S.h);
                bits.forEach(function (p) {
                    p.vy += 420 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.t -= dt;
                    over.globalAlpha = Math.max(0, Math.min(1, p.t * 2)); over.fillStyle = p.c;
                    over.fillRect(p.x - S.sx, p.y - S.sy, p.r * 1.6, p.r);
                });
                over.globalAlpha = 1;
                bits = bits.filter(function (p) { return p.t > 0; });
                if (!bits.length) over = null; else busy = true;
            }
            return busy;
        }
        function tap(p) {
            if (aims.length > 5) return;
            var i = shot++ % 4, left = p.x > S.w / 2, m = { x: p.x + S.sx, y: p.y + S.sy, t: 4, pic: pics[i], hit: 0 };
            aims.push(m);
            var f = flight(left ? -40 : S.w + 40, p.y - 120, p.x + S.rnd(-5, 5), p.y + S.rnd(-5, 5), .45, pics[i], function () { m.hit = .001; });
            m.a = f.a;
            air.push(f);
        }
        resize();
        perch();
        return { frame: frame, resize: resize, tap: tap };
    });

    /* ---------- Saint Valentine ---------- */

    /** Cupid, 128 x 120, looking to the right; the class names are what moves: wings, arm and bow, string, arrow, elbow. */
    var CUPID = '<g class="cw"><path d="M50 60C46 34 22 16 4 22C7 29 11 32 16 34C9 35 6 38 5 43C11 48 18 49 23 48C18 51 16 55 17 60C28 68 42 67 51 63Z" fill="#ffffff" stroke="#a9b8d2" stroke-width="2" stroke-linejoin="round"/><path d="M16 34C26 36 35 42 41 50M23 48C30 49 36 52 41 56" stroke="#c3cfe2" stroke-width="2" fill="none" stroke-linecap="round"/></g>'
        + '<path d="M58 92C50 99 42 101 32 99" stroke="#f3bf98" stroke-width="12" stroke-linecap="round" fill="none"/><path d="M34 99L27 103" stroke="#f3bf98" stroke-width="10" stroke-linecap="round"/>'
        + '<path d="M66 92C68 101 64 107 56 110" stroke="#f9d0ac" stroke-width="13" stroke-linecap="round" fill="none"/><path d="M57 110L62 114" stroke="#f9d0ac" stroke-width="10" stroke-linecap="round"/>'
        + '<path d="M50 60C46 74 45 86 47 97C56 103 70 103 79 96C80 82 78 70 74 58C66 53 56 53 50 60Z" fill="#fdfbff" stroke="#c9b8cf" stroke-width="1.6"/>'
        + '<path d="M47 82C57 87 69 86 79 80L79.5 86C69 92 57 93 46.5 88Z" fill="#e53958"/>'
        + '<circle cx="68" cy="36" r="18.5" fill="#f9d0ac"/>'
        + '<path d="M50 42C44 38 45 30 50 28C48 20 55 14 61 17C64 9 75 9 78 15C85 13 91 20 87 26C83 24 78 24 75 27C70 24 64 26 62 31C58 31 56 35 57 40C55 43 52 43 50 42Z" fill="#e9b13c" stroke="#c98a24" stroke-width="1.4" stroke-linejoin="round"/>'
        + '<path d="M56 24C58 21 62 21 64 23M70 18C73 16 77 18 78 21" stroke="#c98a24" stroke-width="1.6" fill="none" stroke-linecap="round"/>'
        + '<ellipse cx="73" cy="37" rx="2" ry="2.7" fill="#3a2a24"/><path d="M80.5 37.5Q83 34.5 85.5 37" stroke="#3a2a24" stroke-width="2" fill="none" stroke-linecap="round"/>'
        + '<circle cx="69" cy="44" r="3.4" fill="#f38a8a" opacity=".6"/><circle cx="83.5" cy="43" r="2.7" fill="#f38a8a" opacity=".6"/><path d="M74 45Q78 49 81.5 45" stroke="#a8503f" stroke-width="2" fill="none" stroke-linecap="round"/>'
        + '<g class="ca"><path class="cs" d="M98 32L98 64L98 96" stroke="#8f8a80" stroke-width="1.4" fill="none"/>'
        + '<path d="M98 32C95 28 99 25 102 28M98 32C117 42 117 86 98 96M98 96C95 100 99 103 102 100" stroke="#b9771f" stroke-width="4" fill="none" stroke-linecap="round"/><path d="M99 33C116 43 116 85 99 95" stroke="#f0bf62" stroke-width="1.4" fill="none"/>'
        + '<path class="cb" d="M58 66L70 73L96 64" stroke="#f3bf98" stroke-width="8.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'
        + '<path d="M70 65L110 64" stroke="#f9d0ac" stroke-width="9" stroke-linecap="round"/><circle cx="110" cy="64" r="5.6" fill="#f9d0ac"/>'
        + '<g class="cr"><path d="M0 64H40" stroke="#a8713a" stroke-width="2.6"/><path d="M50 64C43 70 37 69 37 65.8C37 64.5 38 64 39.5 64C38 64 37 63.5 37 62.2C37 59 43 58 50 64Z" fill="#e53958"/><path d="M0 64L-5 59H5L10 64L5 69H-5Z" fill="#f2708c"/><circle cx="1" cy="64" r="4.6" fill="#f3bf98"/></g></g>'
        + '<path d="M62 58C70 54 79 58 80 65C76 72 66 72 61 69Z" fill="#fdfbff" stroke="#c9b8cf" stroke-width="1.6"/>';

    AutSeason.add('valentine', function (S) {
        var g = S.back.getContext('2d'), over = null;
        function heart(a, b) {
            return '<path d="M15 26C5 19 1 14 1 8.5C1 4 4.4 1 8.2 1C11 1 13.6 2.5 15 5C16.4 2.5 19 1 21.8 1C25.6 1 29 4 29 8.5C29 14 25 19 15 26Z" fill="' + a + '"/>'
                + '<path d="M5 9.5C5 6.4 6.8 4.6 9 4.4" stroke="' + b + '" stroke-width="2.2" stroke-linecap="round" fill="none" opacity=".9"/>';
        }
        var arts = [heart('#e53958', '#ffc2cc'), heart('#f2708c', '#ffe0e6'), heart('#c2185b', '#f7a8c4')], pics = arts.map(function (a) { return S.pic(a, 30, 27); });
        var shaft = S.pic(arrow('#f2708c', '#ffffff').replace(/<path d="M55 2.2L64 5L55 7.8Z"[^>]*\/><path[^>]*\/>/, '<path d="M64 5C59 9.6 55 9 55 6.6C55 5.4 56 5 57 5C56 5 55 4.6 55 3.4C55 1 59 .4 64 5Z" fill="#e53958"/>'), 65, 10);
        var up = [], bits = [], air = [], wait = 2.5, cu = null, look = 0;

        function rise(h, anywhere) {
            h.x = S.rnd(0, S.w); h.y = anywhere ? S.rnd(0, S.h) : S.h + 24; h.s = S.rnd(.35, 1.15); h.v = 16 + h.s * 26; h.a = S.rnd(0, 6.3); h.p = pics[Math.floor(S.rnd(0, 3))]; h.dx = 0;
            return h;
        }
        function resize() {
            var n = Math.round(Math.max(8, Math.min(26, S.w * S.h / 48000)) * S.density);
            while (up.length < n) up.push(rise({}, true));
            up.length = n;
        }
        function burst(x, y, n) {
            for (var i = 0; i < n * S.density && bits.length < 90; i++) bits.push({ x: x, y: y, vx: S.rnd(-120, 120), vy: S.rnd(-160, 40), t: S.rnd(.6, 1.2), s: S.rnd(.16, .36), p: pics[i % 3] });
        }
        /** An arrow from x0, y0 to x, y in d seconds: it goes through and on to the end of the window. */
        function loose(x0, y0, x, y, d, h) {
            air.push(flight(x0, y0, x, y, d, shaft, function (px, py) {
                burst(px, py, 12);
                if (h) rise(h);
                var far = x > x0 ? S.w + 90 : -90;
                air.push(flight(px, py, far, py + (y - y0) * (far - px) / (x - x0), Math.abs(far - px) / Math.abs(x - x0) * d, shaft));
            }));
        }
        /** Where a heart will be in t seconds. */
        function later(h, t) { return h.y - h.v * t; }

        /* Cupid: he comes over a card that has room above it, or beside the cards, never on a text; draws, shoots, leaves. */
        var W = 80, H = 75, U = W / 128;
        /** Room for him on the background, away from the cards and the texts; placed from the first card. */
        function spot() {
            var c = S.cards.filter(S.seen)[0], n, x, y, m = 12;
            for (n = 0; c && n < 40; n++) {
                x = S.sx + S.rnd(m, S.w - W - m); y = S.sy + S.rnd(Math.max(m, S.top - S.sy + m), S.h - H - 80);
                if (S.w > W + 2 * m && !S.cards.concat(S.texts).some(function (o) { return o.w && o.x < x + W + m && o.x + o.w > x - m && o.y < y + H + m && o.y + o.h > y - m; })) {
                    return { c: c, x: x + W / 2 - c.x, y: y + H - c.y, s: 1 };
                }
            }
            return null;
        }
        function perch() {
            var best = null, n, at, free = spot();
            for (n = 0; n < 12; n++) { at = S.seat(W, H, .5); if (at && S.seen(at.c) && (!best || at.s > best.s)) best = at; }
            if (free && (!best || best.s < .95 || Math.random() < .5)) best = free;
            if (!best) return;
            var it = S.sit(best, '<g transform="scale(' + U + ')">' + CUPID + '</g>', W, H), q = function (c) { return it.el.querySelector('.' + c); };
            cu = { it: it, base: it.s, y: it.y, at: 0, idle: 0, a: 0, left: Math.round(S.rnd(2, 4)), wing: q('cw'), arm: q('ca'), string: q('cs'), arrow: q('cr'), elbow: q('cb') };
            it.sx = best.c.x + best.x > S.w / 2 ? -1 : 1;
            it.cupid = true;
            it.s = 0;
            pose(0);
        }
        /** Bow drawn from 0 to 1; the arrow is hidden just after the shot. */
        function pose(k, gone) {
            var x = 96 - 17 * k;
            cu.string.setAttribute('d', 'M98 32L' + (gone ? 98 : x) + ' 64L98 96');
            cu.elbow.setAttribute('d', 'M58 66L' + (70 - 24 * k) + ' 73L' + x + ' 64');
            cu.arrow.setAttribute('transform', 'translate(' + x + ' 0)');
            cu.arrow.style.visibility = gone ? 'hidden' : '';
        }
        /** From his shoulder to a point of the window: where he is, and the angle of his arm, seen from his side. */
        function aim(x, y) {
            var it = cu.it, u = U * cu.base, sx = it.c.x + it.x - S.sx + it.sx * 4 * u, sy = it.c.y + it.y - S.sy - 56 * u;
            return { x: sx, y: sy, u: u, a: Math.atan2(y - sy, (x - sx) * it.sx) };
        }
        /** Someone to shoot at: h, a heart, or a point. False when he would have to twist his neck. */
        function target(x, y, h) {
            if (!cu || cu.shot || cu.off || cu.at < .4) return false;
            var it = cu.it, old = it.sx, o;
            it.sx = x < it.c.x + it.x - S.sx ? -1 : 1;
            o = aim(x, y);
            if (Math.abs(o.a) > 1.1 || Math.abs(x - o.x) < 90) { it.sx = old; return false; }
            cu.shot = { x: x, y: y, h: h, t: 0, d: Math.max(.16, Math.min(.6, Math.sqrt((x - o.x) * (x - o.x) + (y - o.y) * (y - o.y)) / 1100)) };
            return true;
        }
        function out(it) { var y = it.c.y + it.y - S.sy; return !it.c.w || y < 30 || y > S.h + 20; }
        function cupid(dt, now) {
            if (cu && cu.it.gone) cu = null;                // his card has gone
            if (!cu) { if ((look -= dt) <= 0) { look = 1.5; perch(); } return false; }
            var it = cu.it, m = cu.shot, k = 0;
            cu.at += dt;
            if (!cu.off && !m && (cu.left <= 0 || S.near(it, 2) || out(it))) cu.off = .3;
            if (cu.off) {
                cu.off -= dt;
                if (cu.off <= 0) { it.drop(); cu = null; look = S.rnd(.2, .8); return true; }
            }
            it.s = cu.base * (cu.off ? cu.off / .3 : Math.min(1, cu.at / .3));
            it.el.style.opacity = it.s / cu.base;
            it.y = cu.y - 2 + 2 * Math.sin(now * 2.2);
            if (m) {
                m.t += dt;
                var hy = m.h ? later(m.h, Math.max(0, .75 - m.t) + m.d) : m.y, o = aim(m.x, hy);
                if (!m.gone) {
                    k = Math.min(1, m.t / .6);
                    cu.a += (o.a - cu.a) * Math.min(1, dt * 9);
                    if (m.t >= .75) {
                        cu.a = o.a;
                        m.gone = true;
                        // From the point of the arrow on his bow.
                        loose(o.x + it.sx * Math.cos(o.a) * 61 * o.u, o.y + Math.sin(o.a) * 61 * o.u, m.x, hy, m.d, m.h);
                    }
                }
                pose(m.gone ? 0 : k, m.gone);
                if (m.t > 1.25) { cu.shot = null; cu.left--; pose(0); }
            } else cu.a *= Math.pow(.05, dt);
            cu.arm.setAttribute('transform', 'rotate(' + (cu.a * 57.3).toFixed(1) + ' 68 64)');
            cu.wing.setAttribute('transform', 'rotate(' + (10 * Math.sin(now * 15)).toFixed(1) + ' 50 60)');
            S.put(it);
            return !!m || !!cu.off || cu.at < .4;
        }
        /** Nobody to draw the bow: the arrow comes from the side of the window. */
        function aside(x, y, h) {
            if (h) y = later(h, .55);
            loose(x > S.w / 2 ? -30 : S.w + 30, y + S.rnd(-90, 90), x, y, .55, h);
        }
        // A few on the cards: they beat, and jump when the pointer comes.
        function sit() {
            var at = S.seat(24, 22, .6);
            if (!at) return;
            var i = Math.floor(S.rnd(0, 3)), it = S.sit(at, '<g transform="scale(.8)">' + arts[i] + '</g>', 24, 22, { deep: 1 });
            it.a = S.rnd(0, 6); it.base = it.s; it.vy = 0;
        }
        var many = Math.min(9, Math.ceil(S.cards.length * .8));
        for (var n = 0; n < many; n++) sit();

        function frame(dt, now) {
            g.clearRect(0, 0, S.w, S.h);
            var p = S.ptr, busy = air.length + bits.length > 0;
            up.forEach(function (h) {
                h.y -= h.v * dt;
                h.x += (Math.sin(now * .8 + h.a) * 12 + h.dx) * dt;
                h.dx *= Math.pow(.2, dt);
                if (p && performance.now() - p.t < 300) {
                    var dx = h.x + S.sx - p.x, dy = h.y + S.sy - p.y, d2 = dx * dx + dy * dy;
                    if (d2 < 6400) h.dx += (dx < 0 ? -1 : 1) * 420 * dt;
                }
                S.draw(g, h.p, h.x, h.y, Math.sin(now * .8 + h.a) * .22, h.s, (S.dark ? .35 : .28) + h.s * .45);
                if (h.y < -30) rise(h);
            });
            if (cupid(dt, now)) busy = true;
            wait -= dt;
            if (wait <= 0) {
                wait = S.rnd(3, 6);
                var free = up.filter(function (h) { return h.s > .5 && h.y > 70 && h.y < S.h - 60 && h.x > 60 && h.x < S.w - 60 && !S.busy(h.x, h.y); });
                if (cu) {
                    if (free.some(function (h) { return target(h.x, later(h, 1), h); })) cu.idle = 0;
                    else {
                        // The hearts are all behind the cards: one for the pleasure, straight ahead, where it shows.
                        var o = aim(0, 0), side = o.x > S.w / 2 ? -1 : 1, x = o.x + side * S.rnd(150, 380), y = o.y + S.rnd(-10, 10);
                        wait = 1;
                        if (++cu.idle > 2 && !S.busy(x, y) && target(x, y)) { cu.idle = 0; wait = S.rnd(3, 6); }
                    }
                } else if (free.length) aside(free[0].x, 0, free[0]);
            }
            air.slice().forEach(function (f) { fly(S, g, f, dt); });
            air = air.filter(function (f) { return !f.gone; });
            bits.forEach(function (b) { b.vy += 150 * dt; b.x += b.vx * dt; b.y += b.vy * dt; b.t -= dt; S.draw(g, b.p, b.x, b.y, 0, b.s, Math.max(0, Math.min(1, b.t * 1.6))); });
            bits = bits.filter(function (b) { return b.t > 0; });
            S.items.forEach(function (it) {
                if (it.cupid) return;
                if (!it.y && !it.vy && S.near(it, 6)) { it.vy = -170; burst(it.c.x + it.x - S.sx, it.c.y - S.sy - 14, 5); }
                if (it.y || it.vy) { it.vy += 700 * dt; it.y += it.vy * dt; if (it.y >= 0) { it.y = 0; it.vy = it.vy > 80 ? -it.vy * .4 : 0; } busy = true; }
                // Two beats, then a rest.
                var t = (now * 1.05 + it.a) % 1, k = t < .14 ? Math.sin(t / .14 * 3.14) : t > .22 && t < .36 ? .6 * Math.sin((t - .22) / .14 * 3.14) : 0;
                if (!it.y && !it.vy && !k && !it.k) return;
                it.k = k;
                it.s = it.base * (1 + .13 * k);
                S.put(it);
            });
            return busy;
        }
        resize();
        return { frame: frame, resize: resize, tap: function (p) { if (!target(p.x, p.y)) aside(p.x, p.y); } };
    });
})();
