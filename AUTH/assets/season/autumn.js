/*
 * Autumn (engine: season.js). Leaves fall behind the page; some lie down on the cards, and the pointer
 * blows them away. Mushrooms on the edges, chestnuts to roll, and a hedgehog that curls up when the
 * pointer comes.
 */
AutSeason.add('autumn', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), over = null, air = [], lying = [], blown = [], nuts = [], hog = null, wait = 3, due = 0;
    var TONES = ['#d9622b', '#c23b22', '#e39b2d', '#b5782f', '#8f9a3a'];
    var SHAPES = [
        // maple, oak, beech
        '<path d="M14 27V19L6 21L7.6 17L1 13L4 11.6L2.4 7L7 8L8.4 5.6L11.4 9.4L10.6 3L13 4.4L14 .8L15 4.4L17.4 3L16.6 9.4L19.6 5.6L21 8L25.6 7L24 11.6L27 13L20.4 17L22 21L14.4 19V27Z" fill="{c}"/><path d="M14 27V8M14 18L6.6 12M14 18L21.4 12" stroke="rgba(70,30,10,.4)" stroke-width=".9" fill="none"/>',
        '<path d="M14 27Q13 24 13 22Q8 23 8.6 19Q4 18.6 6.4 14.6Q3 12 7 9.6Q6 5.6 10.4 6Q11 1 14 1Q17 1 17.6 6Q22 5.6 21 9.6Q25 12 21.6 14.6Q24 18.6 19.4 19Q20 23 15 22Q15 24 14 27Z" fill="{c}"/><path d="M14 26V5" stroke="rgba(70,30,10,.4)" stroke-width=".9"/>',
        '<path d="M14 27Q4 18 7 9Q9 3 14 1Q19 3 21 9Q24 18 14 27Z" fill="{c}"/><path d="M14 27V3M14 20L8.4 15M14 20L19.6 15M14 14L9 9.6M14 14L19 9.6" stroke="rgba(70,30,10,.4)" stroke-width=".9" fill="none"/>'
    ];
    var arts = [], pics;
    TONES.forEach(function (c, i) { [0, 1, 2].forEach(function (k) { if ((i + k) % 2 === 0 || k === 0) arts.push(SHAPES[k].replace('{c}', c)); }); });
    pics = arts.map(function (a) { return S.pic(a, 28, 28); });

    function leaf(f, anywhere) {
        f.x = S.rnd(-30, S.w); f.y = anywhere ? S.rnd(0, S.h) : S.rnd(-60, -18); f.v = S.rnd(26, 52); f.s = S.rnd(.4, .95); f.a = S.rnd(0, 6.3); f.w = S.rnd(.8, 1.6); f.k = Math.floor(S.rnd(0, arts.length));
        return f;
    }
    function resize() {
        var n = Math.round(Math.max(9, Math.min(34, S.w * S.h / 34000)) * S.density);
        while (air.length < n) air.push(leaf({}, true));
        air.length = n;
    }
    /** A leaf that comes down on a card stays there. */
    function lie(c, x, f) {
        if (lying.length >= Math.min(26, S.cards.length * 4) || x < 18 || x > c.w - 18 || S.room(c, x, 22) < 7) return false;
        var it = S.sit({ c: c, x: x, s: f.s * .8 }, arts[f.k], 28, 28, { pivot: '50% 50%', deep: 12, sy: .42, rot: 0 });
        it.k = f.k;
        lying.push(it);
        return true;
    }
    function mushroom() {
        var at = S.seat(24, 22, .55), red = Math.random() < .5;
        if (!at) return;
        var it = S.sit(at, '<path d="M9 21Q10.4 15 9 10H15Q13.8 15 15 21Q12 22.6 9 21Z" fill="#f3e6d0" stroke="#c9b08c" stroke-width=".7"/><path d="M1 12Q2 2 12 2Q22 2 23 12Q12 15.4 1 12Z" fill="' + (red ? '#cf3a2c' : '#a9713c') + '"/>'
            + (red ? '<g fill="#fff6ea"><circle cx="7" cy="8" r="1.7"/><circle cx="13" cy="5.4" r="1.9"/><circle cx="18" cy="9.4" r="1.5"/><circle cx="12" cy="10.6" r="1.2"/></g>' : '<path d="M5 8Q8 4.4 12 4.4" stroke="#d3a06a" stroke-width="1.4" fill="none" stroke-linecap="round"/>'), 24, 22, { deep: 1.5, sy: 0 });
        it.grow = -S.rnd(0, 2);
    }
    function nut() {
        var at = S.seat(16, 15, .7);
        if (at) nuts.push(S.sit(at, '<circle cx="8" cy="8" r="7.4" fill="#7a3b1a"/><path d="M2 5.6Q8 9 14 5.6Q12 .8 8 .7Q4 .8 2 5.6Z" fill="#d9b98c"/><ellipse cx="5.4" cy="10" rx="1.4" ry="2.4" fill="#fff" opacity=".28"/>', 16, 16, { r: 7.4, vx: 0, vy: 0, pivot: '50% 50%', rot: S.rnd(0, 6) }));
    }
    var SPINES = '';
    for (var i = 0; i < 9; i++) SPINES += '<path d="M' + (3 + i * 2.2) + ' ' + (14 - 9 * Math.sin((i + 1) / 10 * 3.14)).toFixed(1) + 'l' + (-1.6 + i * .15).toFixed(1) + ' -4.4l3 3.4Z"/>';
    function walker() {
        var at = null;
        for (var n = 0; n < 12 && !(at && S.seen(at.c)); n++) at = S.seat(32, 20, .6);
        if (!at || !S.seen(at.c)) return;
        var dir = at.x > at.c.w / 2 ? -1 : 1;
        hog = S.sit(at, '<g class="w"><path class="ft" d="M8 17V20M12 17V20M18 17V20M22 17V20" stroke="#8a6446" stroke-width="2" stroke-linecap="round"/><path d="M20 9Q28 10 31 15Q28 18 20 18Z" fill="#dcb892"/><circle cx="31" cy="15" r="1.4" fill="#2a2a2a"/><circle cx="25.6" cy="12.6" r="1" fill="#2a2a2a"/><path d="M2 18Q1 5 13 5Q23 5 23 18Z" fill="#7a5a44"/><g fill="#5d4333">' + SPINES + '</g></g>'
            + '<g class="z" style="display:none"><circle cx="14" cy="11.4" r="8.6" fill="#7a5a44"/><g fill="#5d4333">' + [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10].map(function (k) { return '<path d="M12.6 3.4L14 -.8L15.4 3.4Z" transform="rotate(' + (k * 32.7) + ' 14 11.4)"/>'; }).join('') + '</g></g>', 34, 20, { sx: dir });
        hog.dir = dir; hog.ball = 0; hog.life = S.rnd(9, 16); hog.sy = 0;
    }
    function stroll(dt, now) {
        if (S.near(hog, 34)) hog.ball = 2.2;
        var was = hog.curled;
        hog.curled = (hog.ball -= dt) > 0;
        if (was !== hog.curled) { hog.el.querySelector('.w').style.display = hog.curled ? 'none' : ''; hog.el.querySelector('.z').style.display = hog.curled ? '' : 'none'; }
        if (!hog.curled) {
            hog.life -= dt;
            hog.x += hog.dir * 15 * dt;
            hog.y = -Math.abs(Math.sin(now * 8)) * .9;
            hog.el.querySelector('.ft').setAttribute('transform', 'translate(' + (Math.sin(now * 16) * 1.1).toFixed(1) + ' 0)');
            if (hog.x < 24 || hog.x > hog.c.w - 24) { hog.dir = hog.x < 24 ? 1 : -1; hog.x = Math.max(24, Math.min(hog.c.w - 24, hog.x)); }
            hog.sx = hog.dir;
        }
        hog.sy = Math.max(0, Math.min(1, hog.sy + dt * (hog.life < .4 ? -3 : 3)));
        if (hog.life <= 0 && !hog.sy) { hog.drop(); hog = null; wait = S.rnd(10, 20); } else S.put(hog);
    }

    function frame(dt, now) {
        var wind = 16 + 14 * Math.sin(now / 5), busy = false;
        g.clearRect(0, 0, S.w, S.h);
        air.forEach(function (f) {
            var y0 = f.y + S.sy, side = Math.sin(now * f.w + f.a), k, c;
            f.y += f.v * (1 - .45 * Math.abs(side)) * dt;
            f.x += (wind * f.s + side * 44) * dt;
            if (f.s > .55) for (k = 0; k < S.cards.length; k++) {
                c = S.cards[k];
                if (y0 < c.y && f.y + S.sy >= c.y && f.x + S.sx > c.x && f.x + S.sx < c.x + c.w && Math.random() < .45 && lie(c, f.x + S.sx - c.x, f)) { f.y = S.h + 99; break; }
            }
            if (f.y > S.h + 20 || f.x > S.w + 40) { leaf(f); return; }
            S.draw(g, pics[f.k], f.x, f.y, side * .9 + f.a, f.s, S.dark ? .8 : .72, f.s * (.35 + .65 * Math.abs(Math.cos(now * f.w * .7 + f.a))));
        });

        lying.forEach(function (it) {
            if (it.gone) return;
            var p = S.ptr;
            if (!S.near(it, 10) || Math.abs(p.vx) + Math.abs(p.vy) < 60) return;
            blown.push({ x: it.c.x + it.x, y: it.c.y - 6, vx: p.vx * S.rnd(.25, .55), vy: -S.rnd(60, 170), a: S.rnd(0, 6), w: S.rnd(-7, 7), t: 2.4, s: it.s, k: it.k });
            it.drop();
        });
        if (blown.length || over) {
            if (!over) over = S.front().getContext('2d');
            over.clearRect(0, 0, S.w, S.h);
            blown.forEach(function (b) {
                b.vy += 170 * dt; b.vx *= Math.pow(.35, dt); b.vy *= Math.pow(.5, dt);
                b.x += b.vx * dt; b.y += b.vy * dt; b.a += b.w * dt; b.t -= dt;
                S.draw(over, pics[b.k], b.x - S.sx, b.y - S.sy, b.a, b.s, Math.max(0, Math.min(1, b.t)), b.s * Math.cos(b.t * 6));
            });
            blown = blown.filter(function (b) { return b.t > 0; });
            if (!blown.length) { over.clearRect(0, 0, S.w, S.h); over = null; }
            busy = true;
        }
        if ((due -= dt) <= 0) { due = 1; lying = lying.filter(function (i) { return !i.gone; }); nuts = nuts.filter(function (i) { return !i.gone; }); }
        nuts.forEach(function (n) { if (!n.gone && S.roll(n, dt)) busy = true; });
        S.items.forEach(function (it) { if (it.grow === undefined || it.grow >= 1 || !S.seen(it.c)) return; it.grow = Math.min(1, it.grow + dt); it.sy = 1 - Math.pow(1 - Math.max(0, it.grow), 3); S.put(it); });
        if (hog && hog.gone) hog = null;
        if (hog) { stroll(dt, now); busy = true; } else if ((wait -= dt) <= 0) { wait = 4; walker(); }
        return busy;
    }
    resize();
    for (i = Math.min(8, S.cards.length); i > 0; i--) mushroom();
    for (i = Math.min(7, Math.ceil(S.cards.length * .8)); i > 0; i--) nut();
    return { frame: frame, resize: resize };
});
