/*
 * Candlemas (engine: season.js), the day of the pancakes. They tumble behind the page; on the cards,
 * frying pans toss theirs, sooner when the pointer comes by, and sometimes miss: the pancake then hangs
 * over the edge for a while. A click on the background throws one up.
 */
AutSeason.add('candlemas', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), fall = [], air = [], pans = [], due = 0;
    var spots = '<g fill="#b9742a" opacity=".55"><circle cx="13" cy="12" r="3"/><circle cx="25" cy="10" r="2"/><circle cx="29" cy="20" r="3.2"/><circle cx="17" cy="24" r="3.6"/><circle cx="9" cy="21" r="1.8"/><circle cx="25" cy="30" r="2.2"/><circle cx="20" cy="17" r="1.6"/></g>';
    var cake = S.pic('<circle cx="20" cy="20" r="18.4" fill="#eab35a" stroke="#c98a35" stroke-width="1.6"/><circle cx="20" cy="20" r="15" fill="#f4c877"/>' + spots, 40, 40);
    var PAN = '<path d="M46 9L67 5.4Q70.4 5.2 70 7.6Q69.7 9 67.4 9.3L46 12.4Z" fill="#3b3f47"/><path d="M52 8.6L66 6.4" stroke="#717784" stroke-width="1"/>'
        + '<path d="M3 6H47L43.4 14Q42.4 16 40 16H10Q7.6 16 6.6 14Z" fill="#4c525d"/><path d="M3 6H47" stroke="#8a919e" stroke-width="1.6" stroke-linecap="round"/>'
        + '<g class="c"><ellipse cx="25" cy="5" rx="18" ry="2.5" fill="#f0bf69" stroke="#c98a35" stroke-width=".9"/><path d="M14 4.4h5M27 5.2h7" stroke="#b9742a" stroke-width="1" opacity=".6"/></g>';
    var DRAPE = '<path d="M1.5 4Q18 -.6 34.5 4L33.4 13Q28 17.6 24 13.4Q19 19.4 13 13.6Q7 17 2.8 12Z" fill="#f0bf69" stroke="#c98a35" stroke-width="1"/>'
        + '<path d="M8 6.6h4M18 5.6h5M26 9h3M14 11h3" stroke="#b9742a" stroke-width="1.4" opacity=".55" stroke-linecap="round"/>';

    function tumble(f, anywhere) {
        f.x = S.rnd(0, S.w); f.y = anywhere ? S.rnd(0, S.h) : -30; f.v = S.rnd(24, 46); f.s = S.rnd(.42, .95); f.a = S.rnd(0, 6.3); f.w = S.rnd(.9, 1.9); f.r = S.rnd(0, 6.3);
        return f;
    }
    function resize() {
        var n = Math.round(Math.max(6, Math.min(18, S.w * S.h / 68000)) * S.density);
        while (fall.length < n) fall.push(tumble({}, true));
        fall.length = n;
    }
    function lay() {
        var at = S.seat(70, 17, .55);
        if (!at) return;
        var it = S.sit(at, PAN, 70, 17, { deep: 1, pivot: '36% 100%' });
        it.cake = it.el.querySelector('.c'); it.wait = S.rnd(.8, 7); it.t = 0;
        pans.push(it);
    }
    /** The pan dips, throws, and catches the pancake a second later. */
    function toss(it) {
        it.t = .001;
        it.wait = S.rnd(5, 12);
    }
    function throwUp(x, y, h, end) { air.push({ x: x, y: y, y0: y, vy: -Math.sqrt(2 * 420 * h), a: 0, w: S.rnd(7, 10), vx: S.rnd(-5, 5), end: end }); }

    function frame(dt, now) {
        g.clearRect(0, 0, S.w, S.h);
        fall.forEach(function (f) {
            f.y += f.v * dt;
            f.x += Math.sin(now * .7 + f.a) * 10 * dt;
            S.draw(g, cake, f.x, f.y, f.r + now * .2, f.s, S.dark ? .55 : .5, f.s * Math.cos(now * f.w + f.a));
            if (f.y > S.h + 24) tumble(f);
        });
        if ((due -= dt) <= 0) { due = 2; pans = pans.filter(function (p) { return !p.gone; }); if (pans.length < Math.min(8, Math.ceil(S.cards.length * .7))) lay(); }

        var busy = air.length > 0;
        pans.forEach(function (it) {
            if (it.gone || !S.seen(it.c)) return;
            if (!it.t && !it.empty && ((it.wait -= dt) <= 0 || S.near(it, 4))) toss(it);
            if (it.t) {
                it.t += dt;
                var t = it.t;
                busy = true;
                it.rot = t < .18 ? .16 * t / .18 : t < .3 ? .16 - .42 * (t - .18) / .12 : -.26 * Math.exp(-6 * (t - .3)) * Math.cos((t - .3) * 14);
                if (t > .26 && !it.empty) {
                    it.empty = true;
                    it.cake.style.display = 'none';
                    var x = it.c.x + it.x - 9 * it.s, c = it.c;
                    throwUp(x, c.y - 14, S.rnd(60, 125), function (p) {
                        if (it.gone) return;
                        if (Math.random() < .22 && it.x > 120) {
                            // Missed: it hangs beside the pan, then slides off.
                            var d = S.sit({ c: c, x: it.x - 66 * it.s, s: it.s }, DRAPE, 36, 18, { deep: 13 });
                            d.life = S.rnd(6, 10);
                            it.wait = 1.5; it.back = 1.2;
                        } else { it.back = 0; it.bump = .25; }
                    });
                }
                S.put(it);
                if (t > 1.6) { it.t = 0; it.rot = 0; S.put(it); }
            }
            if (it.bump > 0 || it.back > 0) {
                busy = true;
                if (it.back > 0 && (it.back -= dt) <= 0) it.bump = .01;
                if (it.bump > 0) {
                    if (it.empty) { it.empty = false; it.cake.style.display = ''; }
                    it.bump -= dt; it.sy = 1 - .25 * Math.max(0, it.bump) / .25;
                    S.put(it);
                }
            }
        });
        S.items.slice().forEach(function (d) {
            if (d.life === undefined) return;
            d.life -= dt;
            if (d.life < .7) { d.y = 26 * Math.pow(1 - Math.max(0, d.life) / .7, 2); d.el.style.opacity = Math.max(0, d.life / .7); S.put(d); busy = true; }
            if (d.life <= 0) d.drop();
        });
        air.forEach(function (p) {
            p.vy += 420 * dt; p.y += p.vy * dt; p.x += p.vx * dt; p.a += p.w * dt;
            S.draw(g, cake, p.x - S.sx, p.y - S.sy, 0, .92, 1, .92 * (Math.abs(Math.cos(p.a)) < .12 ? .12 : Math.cos(p.a)));
            if (p.vy > 0 && p.y >= p.y0) { p.gone = true; if (p.end) p.end(p); }
        });
        air = air.filter(function (p) { return !p.gone; });
        return busy;
    }
    resize();
    for (var n = Math.min(8, Math.ceil(S.cards.length * .7)); n > 0; n--) lay();
    return {
        frame: frame, resize: resize,
        tap: function (p) { if (air.length < 8) { var q = { x: p.x + S.sx, y0: S.sy + S.h + 30 }; throwUp(q.x, q.y0, S.h - p.y + 30, null); } }
    };
});
