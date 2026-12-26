/*
 * What grows on the cards in spring (engine: season.js). Grass and flowers come up on their edge and
 * lean away from the pointer.
 *
 * spring   cherry petals on the wind, butterflies
 * easter   painted eggs that the pointer rolls: an egg that falls from high enough hatches; a rabbit
 *          looks over the edge, hides when the pointer comes, and leaves an egg behind
 * mayday   lily of the valley for good luck, and ladybirds that fly away
 */
(function () {
    'use strict';

    var GREEN = ['#5fa34a', '#79b85c', '#4a8a3f', '#8cc56b'];

    function grass(S, w, h) {
        var out = '', n = Math.round(w / 3.6);
        for (var i = 0; i < n; i++) {
            var x = 3 + (w - 6) * i / (n - 1), t = h * S.rnd(.35, .95) * (1 - Math.abs(i / (n - 1) - .5) * .7), d = (i / (n - 1) - .5) * 9 + S.rnd(-3, 3);
            out += '<path d="M' + x.toFixed(1) + ' ' + h + 'Q' + (x + d * .2).toFixed(1) + ' ' + (h - t * .6).toFixed(1) + ' ' + (x + d).toFixed(1) + ' ' + (h - t).toFixed(1)
                + '" stroke="' + GREEN[Math.floor(S.rnd(0, 4))] + '" stroke-width="2" stroke-linecap="round" fill="none"/>';
        }
        return out;
    }
    function petals(x, y, r, n, c, heart) {
        var out = '';
        for (var i = 0; i < n; i++) out += '<ellipse cx="' + x + '" cy="' + (y - r * .62).toFixed(1) + '" rx="' + (r * .34).toFixed(1) + '" ry="' + (r * .56).toFixed(1) + '" fill="' + c + '" stroke="rgba(90,60,90,.22)" stroke-width=".5" transform="rotate(' + (360 / n * i) + ' ' + x + ' ' + y + ')"/>';
        return out + '<circle cx="' + x + '" cy="' + y + '" r="' + (r * .3).toFixed(1) + '" fill="' + heart + '"/>';
    }
    function stem(x, h, top, c) { return '<path d="M' + x + ' ' + h + 'Q' + (x + 2) + ' ' + ((h + top) / 2) + ' ' + x + ' ' + top + '" stroke="' + (c || '#5fa34a') + '" stroke-width="1.7" fill="none"/>'; }
    function flower(S, kinds) {
        var k = kinds[Math.floor(S.rnd(0, kinds.length))];
        if (k === 'tulip') {
            var c = ['#e4506a', '#f2b632', '#b565c9', '#f08a4b'][Math.floor(S.rnd(0, 4))];
            return { w: 16, h: 28, svg: stem(8, 28, 11) + '<path d="M8 28Q1 22 2.4 14Q7 19 8 28Z" fill="#6fae55"/><path d="M3 4L5.6 6.4L8 2.6L10.4 6.4L13 4Q14 12 8 13Q2 12 3 4Z" fill="' + c + '"/>' };
        }
        if (k === 'daffodil') return { w: 18, h: 27, svg: stem(9, 27, 9) + petals(9, 8, 8, 6, '#fbe26a', '#f0932b') };
        return { w: 16, h: 20, svg: stem(8, 20, 7) + petals(8, 7, 6.8, 9, '#ffffff', '#f2c230') };
    }

    /** Grass and flowers: they come up one after the other. */
    function beds(S, many, kinds) {
        var list = [], late = 0;
        for (var i = 0; i < many; i++) {
            var f = kinds && i % 3 !== 0 ? flower(S, kinds) : { w: Math.round(S.rnd(26, 52)), h: Math.round(S.rnd(10, 15)) };
            if (!f.svg) f.svg = grass(S, f.w, f.h);
            var at = S.seat(f.w, f.h, .6);
            if (!at) continue;
            var it = S.sit(at, f.svg, f.w, f.h, { deep: 1.5, sy: 0 });
            it.grow = -(late += .12); it.a = S.rnd(0, 6.3); it.lean = 0; it.tall = f.h > 16 ? 1 : .45;
            list.push(it);
        }
        return function (dt, now) {
            list.forEach(function (it) {
                if (it.gone || !S.seen(it.c)) return;
                if (it.grow < 1) {
                    it.grow = Math.min(1, it.grow + dt * 1.3);
                    var q = Math.max(0, it.grow);
                    it.sy = q < 1 ? 1 + 2.2 * Math.pow(q - 1, 3) + 1.2 * Math.pow(q - 1, 2) : 1;
                }
                var p = S.ptr, to = 0;
                if (p && S.near(it, 12)) to = (it.c.x + it.x < p.x ? -.42 : .42);
                it.lean += (to - it.lean) * Math.min(1, dt * (to ? 12 : 3));
                it.rot = (Math.sin(now * 1.3 + it.a) * .06 + it.lean) * it.tall;
                S.put(it);
            });
        };
    }

    /** What drifts down behind the page. */
    function drift(S, pics, size, speed, alpha) {
        var list = [], g = S.back.getContext('2d');
        function one(f, anywhere) {
            f.x = S.rnd(-20, S.w + 20); f.y = anywhere ? S.rnd(0, S.h) : -14; f.v = S.rnd(.6, 1.4) * speed; f.a = S.rnd(0, 6.3); f.s = S.rnd(.55, 1.1); f.p = pics[Math.floor(S.rnd(0, pics.length))]; f.w = S.rnd(.8, 1.8);
            return f;
        }
        return {
            resize: function () {
                var n = Math.round(Math.max(8, Math.min(34, S.w * S.h / size)) * S.density);
                while (list.length < n) list.push(one({}, true));
                list.length = n;
            },
            frame: function (dt, now) {
                list.forEach(function (f) {
                    f.y += f.v * dt;
                    f.x += (14 + Math.sin(now * f.w + f.a) * 20) * dt;
                    S.draw(g, f.p, f.x, f.y, Math.sin(now * f.w * .8 + f.a) * 1.4 + f.a, f.s, alpha, f.s * Math.cos(now * f.w + f.a));
                    if (f.y > S.h + 14 || f.x > S.w + 30) one(f);
                });
            }
        };
    }

    /** Butterflies: from place to place, away from the pointer. */
    function butterflies(S, many) {
        var g = S.back.getContext('2d'), list = [], tones = ['#f08a4b', '#6aa7e8', '#f2c230', '#d673b8'];
        for (var i = 0; i < many; i++) list.push({ x: S.rnd(0, S.w), y: S.rnd(0, S.h), tx: S.rnd(0, S.w), ty: S.rnd(0, S.h), a: S.rnd(0, 6), c: tones[i % 4], s: S.rnd(.8, 1.25) });
        return function (dt, now) {
            var p = S.ptr;
            list.forEach(function (b) {
                var dx = b.tx - b.x, dy = b.ty - b.y, d = Math.sqrt(dx * dx + dy * dy) || 1, v = 46;
                if (d < 30 || Math.random() < dt * .15) { b.tx = S.rnd(0, S.w); b.ty = S.rnd(20, S.h); }
                if (p && performance.now() - p.t < 300 && Math.abs(p.x - S.sx - b.x) < 90 && Math.abs(p.y - S.sy - b.y) < 90) { b.tx = b.x + (b.x - p.x + S.sx) * 5; b.ty = b.y + (b.y - p.y + S.sy) * 5; v = 210; }
                b.x += dx / d * v * dt; b.y += dy / d * v * dt + Math.sin(now * 9 + b.a) * 26 * dt;
                var open = .25 + .75 * Math.abs(Math.sin(now * 11 + b.a)), dir = Math.atan2(dy, dx) + 1.5708;
                g.save();
                g.translate(b.x, b.y); g.rotate(dir); g.scale(b.s, b.s);
                g.globalAlpha = S.dark ? .85 : .75;
                g.fillStyle = b.c;
                [-1, 1].forEach(function (k) {
                    g.beginPath(); g.ellipse(k * 5 * open, -2.4, 5 * open, 5.4, k * .5, 0, 6.2832); g.fill();
                    g.beginPath(); g.ellipse(k * 3.8 * open, 4, 3.6 * open, 3.8, k * -.4, 0, 6.2832); g.fill();
                });
                g.fillStyle = S.dark ? '#e8dccb' : '#4a3a2c';
                g.fillRect(-.8, -5, 1.6, 11);
                g.restore();
            });
        };
    }

    var pink = ['#f7b8cf', '#f39ab9', '#fbd3e0'];
    function petal(S, c) { return S.pic('<path d="M7 12Q0 6 5 .6L7 2.6L9 .6Q14 6 7 12Z" fill="' + c + '" stroke="rgba(190,90,130,.35)" stroke-width=".6"/>', 14, 13); }

    /* ---------- Spring ---------- */

    AutSeason.add('spring', function (S) {
        var g = S.back.getContext('2d'), air = drift(S, pink.map(function (c) { return petal(S, c); }), 26000, 34, .8);
        var grow = beds(S, Math.min(34, S.cards.length * 4), ['daffodil', 'daisy', 'tulip']), fly = butterflies(S, S.w < 600 ? 2 : 4);
        // A twig in blossom lying on some of the cards.
        for (var i = 0; i < Math.min(5, S.cards.length); i++) {
            var at = S.seat(62, 20, .6);
            if (at) S.sit(at, '<path d="M1 18Q22 18 34 11Q46 5 60 6M30 13Q34 18 44 17" stroke="#8a5f45" stroke-width="2.3" fill="none" stroke-linecap="round"/>'
                + petals(16, 13, 6, 5, pink[0], '#e0607f') + petals(34, 8, 6.6, 5, pink[2], '#e0607f') + petals(50, 7, 5.6, 5, pink[1], '#d14f70') + '<circle cx="58" cy="5" r="2.4" fill="#f39ab9"/><circle cx="43" cy="16.4" r="2.2" fill="#f39ab9"/>', 62, 20, { deep: 2, sx: i % 2 ? -1 : 1 });
        }
        air.resize();
        return { resize: air.resize, frame: function (dt, now) { g.clearRect(0, 0, S.w, S.h); air.frame(dt, now); fly(dt, now); grow(dt, now); } };
    });

    /* ---------- 1 May ---------- */

    function lily() {
        var bells = '', at = [[17, 7, 1], [22, 9.5, 1.1], [26.4, 14, 1.15], [29, 19.6, 1.1], [30, 25.4, 1]];
        at.forEach(function (b) {
            bells += '<g transform="translate(' + b[0] + ' ' + b[1] + ') scale(' + b[2] + ')"><path d="M0 -2V0" stroke="#7ab061" stroke-width=".9"/><path d="M-2.7 1.6Q-2.7 -.4 0 -.4Q2.7 -.4 2.7 1.6Q2.7 3.7 3.7 4.8Q2.4 5.4 1.3 4.6Q0 5.8 -1.3 4.6Q-2.4 5.4 -3.7 4.8Q-2.7 3.7 -2.7 1.6Z" fill="#fff" stroke="#9fb6a0" stroke-width=".6"/></g>';
        });
        return '<path d="M12 38Q-3 24 4 5Q17 18 14 38Z" fill="#4f9147"/><path d="M12 38Q5 22 4 5" stroke="#7cbb68" stroke-width="1" fill="none"/>'
            + '<path d="M14 38Q12 14 17 5Q26 5 30 25" stroke="#6aa552" stroke-width="1.5" fill="none"/>' + bells
            + '<path d="M14 38Q14 27 27 28Q24 36 14 38Z" fill="#5da352"/>';
    }

    AutSeason.add('mayday', function (S) {
        var g = S.back.getContext('2d'), bugs = [], sprigs = [], next = 2, i;
        var bell = S.pic('<path d="M7 1V3" stroke="#7ab061" stroke-width="1.2"/><path d="M2.6 6.4Q2.6 2.6 7 2.6Q11.4 2.6 11.4 6.4Q11.4 10 13 12Q11 13 9.2 11.6Q7 13.6 4.8 11.6Q3 13 1 12Q2.6 10 2.6 6.4Z" fill="#ffffff" stroke="#93b094" stroke-width=".9"/>', 14, 14);
        var leaf = S.pic('<path d="M1 7Q8 -2 19 5Q10 14 1 7Z" fill="#8cc56b" opacity=".9"/><path d="M1 7Q10 5 18 5" stroke="#5fa34a" stroke-width=".8" fill="none"/>', 20, 13);
        var air = drift(S, [bell, bell, leaf], 40000, 26, .85);
        for (i = 0; i < Math.min(14, Math.ceil(S.cards.length * 1.8)); i++) {
            var at = S.seat(32, 38, .5);
            if (!at) continue;
            var it = S.sit(at, lily(), 32, 38, { deep: 1.5, sx: i % 2 ? -1 : 1, sy: 0 });
            it.grow = -i * .15; it.a = S.rnd(0, 6.3); it.q = 0; it.t = 0;
            sprigs.push(it);
        }
        var grow = beds(S, Math.min(20, S.cards.length * 2), null);

        function bug() {
            var at = S.seat(13, 10, .8);
            if (!at) return;
            var b = S.sit(at, '<g class="l" stroke="#2a2a2a" stroke-width="1"><path d="M3.5 8V10M6.5 8V10M9.5 8V10"/></g><circle cx="11" cy="6.4" r="2.2" fill="#2a2a2a"/><path d="M1 8.4Q1 2 6.4 2Q11 2 11 8.4Z" fill="#d8322f"/><circle cx="4" cy="6.4" r="1" fill="#2a2a2a"/><circle cx="7.6" cy="5" r="1" fill="#2a2a2a"/><circle cx="7.4" cy="7.6" r=".8" fill="#2a2a2a"/>', 13, 10);
            b.dir = Math.random() < .5 ? -1 : 1; b.sx = b.dir; b.pause = 0;
            bugs.push(b);
        }
        function walk(b, dt, now) {
            if (b.up) {                                     // gone: free in the page, up and away
                b.up += dt; b.x += b.dir * 60 * dt; b.y -= (60 + 160 * b.up) * dt; b.rot = -.5 * b.dir + Math.sin(now * 40) * .1;
                b.el.style.opacity = Math.max(0, 1 - b.up / 1.5);
                if (b.up > 1.5 || b.y < S.sy) b.drop(); else S.put(b);
                return;
            }
            if (S.near(b, 14)) { b.x += b.c.x; b.y = b.c.y; b.c = null; b.up = .01; return; }
            if ((b.pause -= dt) > 0) return;
            if (Math.random() < dt * .25) { b.pause = S.rnd(.6, 2.4); if (Math.random() < .3) b.dir = -b.dir; }
            b.sx = b.dir;
            b.x += b.dir * 11 * dt; b.rot = Math.sin(now * 16) * .05;
            if (b.x < 16 || b.x > b.c.w - 16) { b.dir = b.x < 16 ? 1 : -1; b.x = Math.max(16, Math.min(b.c.w - 16, b.x)); }
            S.put(b);
        }
        air.resize();
        return {
            resize: air.resize,
            frame: function (dt, now) {
                g.clearRect(0, 0, S.w, S.h);
                air.frame(dt, now);
                grow(dt, now);
                sprigs.forEach(function (it) {
                    if (it.gone || !S.seen(it.c)) return;
                    if (it.grow < 1) { it.grow = Math.min(1, it.grow + dt); var q = Math.max(0, it.grow); it.sy = 1 - Math.pow(1 - q, 3); }
                    if (S.near(it, 4) && it.q < .06) { it.q = .28; it.t = 0; }
                    it.t += dt; it.q *= Math.pow(.25, dt);
                    it.rot = Math.sin(now * 1.2 + it.a) * .04 + it.q * Math.sin(it.t * 11);
                    S.put(it);
                });
                if ((next -= dt) <= 0) { next = S.rnd(3, 7); bugs = bugs.filter(function (b) { return !b.gone; }); if (bugs.length < Math.min(4, S.cards.length)) bug(); }
                bugs.forEach(function (b) { if (!b.gone) walk(b, dt, now); });
                return bugs.some(function (b) { return !b.gone && b.up; });
            }
        };
    });

    /* ---------- Easter ---------- */

    AutSeason.add('easter', function (S) {
        var g = S.back.getContext('2d'), eggs = [], chicks = [], bits = [], over = null, rabbit = null, next = 2.5, i;
        var coats = [['#f2708c', '#ffe08a', '#ffffff'], ['#5aa9e6', '#ffffff', '#ffd166'], ['#8ac926', '#fff3b0', '#ff7096'], ['#b388eb', '#fdf0ff', '#72efdd'], ['#ffb347', '#fff', '#ef476f'], ['#4ecdc4', '#fff5cc', '#ff6b6b']];
        function shell(c, k) {
            var id = 'aut-egg' + k, in_ = '<path d="M10 .8C15 .8 18.8 8 18.8 13.8C18.8 19 15 22.4 10 22.4C5 22.4 1.2 19 1.2 13.8C1.2 8 5 .8 10 .8Z"';
            var deco = k % 3 === 0 ? '<path d="M0 10L3 7.6L6 10L9 7.6L12 10L15 7.6L18 10L21 7.6" stroke="' + c[1] + '" stroke-width="2" fill="none"/><path d="M0 16H20" stroke="' + c[2] + '" stroke-width="2.4"/>'
                : k % 3 === 1 ? '<circle cx="6" cy="8" r="1.7" fill="' + c[1] + '"/><circle cx="13" cy="6.6" r="1.7" fill="' + c[2] + '"/><circle cx="10" cy="12.4" r="2" fill="' + c[1] + '"/><circle cx="4" cy="15" r="1.7" fill="' + c[2] + '"/><circle cx="15.6" cy="14" r="1.7" fill="' + c[1] + '"/><circle cx="10" cy="19" r="1.6" fill="' + c[2] + '"/>'
                    : '<path d="M0 7H20M0 19H20" stroke="' + c[1] + '" stroke-width="2.2"/><path d="M0 13Q3.3 9.6 6.6 13T13.2 13T19.8 13" stroke="' + c[2] + '" stroke-width="2.2" fill="none"/>';
            return '<clipPath id="' + id + '">' + in_ + '/></clipPath>' + in_ + ' fill="' + c[0] + '"/><g clip-path="url(#' + id + ')">' + deco + '</g><ellipse cx="6.4" cy="7" rx="1.7" ry="3.2" fill="#fff" opacity=".45" transform="rotate(18 6.4 7)"/>' + in_ + ' fill="none" stroke="rgba(70,50,80,.35)" stroke-width=".8"/>';
        }
        /** An egg on a card; it stands a little lower or higher as it turns. */
        function egg(at) {
            if (!at) return null;
            var k = Math.floor(S.rnd(0, 6)), it = S.sit(at, shell(coats[k], k), 20, 23, { r: 10.4, vx: 0, vy: 0, pivot: '50% 50%', rot: S.rnd(-.25, .25) });
            it.k = k;
            eggs.push(it);
            return it;
        }
        function crack(it, speed) {
            if (speed < 210 || !it.c) return;
            var x = it.c.x + it.x, y = it.c.y - 9, c = coats[it.k];
            for (var n = 0; n < 12; n++) bits.push({ x: x, y: y, vx: S.rnd(-110, 110), vy: S.rnd(-190, -40), t: S.rnd(.5, .9), c: c[n % 3], r: S.rnd(1.6, 3.4), a: S.rnd(0, 6) });
            var ch = S.sit({ c: it.c, x: it.x, s: it.s }, '<path d="M7 16V19M11 16V19" stroke="#e0861c" stroke-width="1.4" stroke-linecap="round"/><circle cx="9" cy="10" r="7" fill="#ffd84d"/><circle cx="13" cy="6.4" r="5" fill="#ffe06b"/><path d="M17.4 5.6L21 7L17.4 8.4Z" fill="#f08a1c"/><circle cx="14.6" cy="5.4" r="1" fill="#2a2a2a"/><path d="M4 9Q8 7.4 9 12Q5 14 4 9Z" fill="#f5c531"/>', 21, 19);
            ch.dir = Math.random() < .5 ? -1 : 1; ch.life = S.rnd(6, 10); ch.a = 0;
            chicks.push(ch);
            it.drop();
        }
        function peep() {
            var at = null, n;
            for (n = 0; n < 12 && !(at && S.seen(at.c)); n++) at = S.seat(26, 32, .5);
            if (!at || !S.seen(at.c)) return;
            rabbit = S.sit(at, '<g class="in"><path d="M8 17Q2 2 7 1Q12 2 11.6 16Z" fill="#d9c7b8"/><path d="M8.4 14Q5.4 4 7.2 3.6Q9.6 4.6 10 14Z" fill="#f5b5c0"/>'
                + '<path class="ear" d="M18 17Q24 2 19 1Q14 2 14.4 16Z" fill="#d9c7b8"/><path class="ear" d="M17.6 14Q20.6 4 18.8 3.6Q16.4 4.6 16 14Z" fill="#f5b5c0"/>'
                + '<ellipse cx="13" cy="24" rx="10" ry="9.6" fill="#e6d8cb"/><circle cx="9" cy="22" r="1.4" fill="#2a2a2a"/><circle cx="17" cy="22" r="1.4" fill="#2a2a2a"/><path d="M11.4 25H14.6L13 26.8Z" fill="#e87f93"/>'
                + '<path d="M8.4 26.4L3 25.6M8.4 27.6L3.4 28.6M17.6 26.4L23 25.6M17.6 27.6L22.6 28.6" stroke="#a08e80" stroke-width=".7"/></g>', 26, 32, {});
            rabbit.el.style.overflow = 'hidden';
            rabbit.el.firstChild.style.overflow = 'hidden';
            rabbit.in_ = rabbit.el.querySelector('.in'); rabbit.t = 0; rabbit.up = 0; rabbit.stay = S.rnd(2.6, 5);
            rabbit.ears = rabbit.el.querySelectorAll('.ear');
            rabbit.in_.style.transform = 'translateY(33px)';
        }
        var grow = beds(S, Math.min(30, S.cards.length * 4), ['tulip', 'daisy', 'daffodil']), fly = butterflies(S, S.w < 600 ? 1 : 3);
        var air = drift(S, [petal(S, '#fbd3e0'), petal(S, '#fff3b0'), petal(S, '#cfe8ff')], 46000, 26, .75);
        for (i = 0; i < Math.min(12, Math.ceil(S.cards.length * 1.4)); i++) egg(S.seat(20, 23, .6));
        air.resize();

        function frame(dt, now) {
            g.clearRect(0, 0, S.w, S.h);
            air.frame(dt, now);
            fly(dt, now);
            grow(dt, now);
            var busy = false;
            eggs.slice().forEach(function (it) { if (S.roll(it, dt, crack)) busy = true; });
            eggs = eggs.filter(function (it) { return !it.gone; });
            chicks.forEach(function (c) {
                if (c.gone) return;
                c.life -= dt; c.a += dt;
                var hop = Math.max(0, Math.sin(c.a * 9)), run = S.near(c, 40);
                if (run) c.dir = S.ptr.x < c.c.x + c.x ? 1 : -1;
                c.sx = c.dir; c.y = -hop * 5; c.x += c.dir * hop * (run ? 90 : 34) * dt;
                if (c.x < 14 || c.x > c.c.w - 14) { c.dir = c.x < 14 ? 1 : -1; c.x = Math.max(14, Math.min(c.c.w - 14, c.x)); }
                if (c.life < .3) { c.sy = Math.max(0, c.life / .3); }
                if (c.life <= 0) { c.drop(); return; }
                S.put(c);
                busy = true;
            });
            chicks = chicks.filter(function (c) { return !c.gone; });
            if (rabbit && rabbit.gone) rabbit = null;
            if (rabbit) {
                rabbit.t += dt;
                var out = rabbit.t < rabbit.stay && !rabbit.scared;
                if (out && rabbit.t > .4 && S.near(rabbit, 46)) { rabbit.scared = true; out = false; }
                rabbit.up += ((out ? 1 : 0) - rabbit.up) * Math.min(1, dt * (rabbit.scared ? 22 : 9));
                rabbit.in_.style.transform = 'translateY(' + (33 - 33 * rabbit.up).toFixed(1) + 'px)';
                var tw = Math.max(0, Math.sin(now * 2.2) - .8) * Math.sin(now * 40) * 40;
                [].forEach.call(rabbit.ears, function (e) { e.setAttribute('transform', 'rotate(' + tw.toFixed(1) + ' 17 16)'); });
                busy = true;
                if (!out && rabbit.up < .02) {
                    var at = { c: rabbit.c, x: rabbit.x, s: rabbit.s };
                    rabbit.drop(); rabbit = null; next = S.rnd(5, 11);
                    if (eggs.length < 14) egg(at);
                }
            } else if ((next -= dt) <= 0) { next = 3; peep(); }
            if (bits.length || over) {
                if (!over) over = S.front().getContext('2d');
                over.clearRect(0, 0, S.w, S.h);
                bits.forEach(function (p) {
                    p.vy += 620 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.t -= dt; p.a += 9 * dt;
                    over.save(); over.translate(p.x - S.sx, p.y - S.sy); over.rotate(p.a);
                    over.globalAlpha = Math.max(0, Math.min(1, p.t * 3)); over.fillStyle = p.c;
                    over.beginPath(); over.moveTo(-p.r, p.r * .7); over.lineTo(0, -p.r); over.lineTo(p.r, p.r * .6); over.fill();
                    over.restore();
                });
                bits = bits.filter(function (p) { return p.t > 0; });
                if (!bits.length) { over.clearRect(0, 0, S.w, S.h); over = null; } else busy = true;
            }
            return busy;
        }
        return { frame: frame, resize: air.resize };
    });
})();
