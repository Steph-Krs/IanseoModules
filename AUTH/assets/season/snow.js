/*
 * Snow (engine: season.js). Flakes fall behind the page and settle on top of its cards. The pointer
 * sweeps that snow: it gathers into balls that roll, grow with what they roll over, sometimes break
 * up under their own weight, and fall from the edge onto the card below.
 */
AutSeason.add('snow', function (S) {
    'use strict';
    var COL = 3, UP = 30, DOWN = 7, SIDE = 4;      // px: width of a column of snow; the strip around the edge of a card
    var flakes = [], beds = [], balls = [], bits = [], wind = 0, ptr = null, ink = {}, sprites = [], dusted = 0;
    var back = S.back.getContext('2d'), over = null;

    /* ---------- Colours ---------- */

    function look() {
        ink = S.dark
            ? { flake: '226,236,250', far: .34, near: .8, top: '#f4f8ff', low: '#b9cbe4', line: 'rgba(160,184,216,.55)', mark: 'rgba(120,146,184,.55)' }
            // On a light page white would not show: the flakes turn bluish, the snow gets an outline.
            : { flake: '128,160,206', far: .3, near: .62, top: '#ffffff', low: '#c6d7ee', line: 'rgba(146,172,210,.75)', mark: 'rgba(138,166,206,.7)' };
        // One soft dot per size, drawn once: cheaper than an arc per flake and per image.
        sprites = [1.1, 1.7, 2.4, 3.3].map(function (r) {
            var c = document.createElement('canvas'), n = Math.ceil(r * 2 + 2), g;
            c.width = c.height = n * S.dpr;
            g = c.getContext('2d');
            g.scale(S.dpr, S.dpr);
            var d = g.createRadialGradient(n / 2, n / 2, 0, n / 2, n / 2, r);
            d.addColorStop(0, 'rgba(' + ink.flake + ',1)');
            d.addColorStop(.6, 'rgba(' + ink.flake + ',.9)');
            d.addColorStop(1, 'rgba(' + ink.flake + ',0)');
            g.fillStyle = d;
            g.fillRect(0, 0, n, n);
            return { c: c, n: n, r: r };
        });
        beds.forEach(function (b) { b.dirty = true; });
    }

    /* ---------- Flakes ---------- */

    function flake(f, anywhere) {
        f.k = Math.floor(Math.pow(Math.random(), 1.6) * 4);         // mostly small ones, far away
        f.x = S.rnd(-30, S.w + 30);
        f.y = anywhere ? S.rnd(-10, S.h) : S.rnd(-40, -8);
        f.v = 22 + f.k * 15 + S.rnd(0, 14);
        f.a = S.rnd(0, 6.3);
        f.s = S.rnd(.5, 1.3);
        return f;
    }
    function resize() {
        var n = Math.round(Math.max(26, Math.min(130, S.w * S.h / 10500)) * S.density);
        while (flakes.length < n) flakes.push(flake({}, true));
        flakes.length = n;
        beds.forEach(place);
    }

    /* ---------- Snow lying on the cards ---------- */

    /** The bed of snow of a card, made when its edge first comes into view. */
    function bedOf(c) {
        if (!c.bed) {
            c.bed = { card: c, h: null, w: 0, max: 0, cv: null, dirty: false, seed: Math.random() * 99 };
            beds.push(c.bed);
        }
        if (Math.abs(c.bed.w - c.w) > 1) shape(c.bed);
        return c.bed;
    }
    /** Columns of a bed for the width of its card: rounded corners, and room for the snow above it. */
    function shape(b) {
        var c = b.card, n = Math.max(4, Math.round(c.w / COL)), old = b.h, r = parseFloat(getComputedStyle(c.el).borderTopLeftRadius) || 0;
        b.w = c.w;
        b.r = Math.min(r, 26);
        // Never over what stands above the card: the space there gives the depth.
        var room = 40, p = c.el.previousElementSibling, q;
        if (p && (q = p.getBoundingClientRect()).height && q.left < c.x - S.sx + c.w && q.right > c.x - S.sx) room = Math.min(room, c.y - S.sy - q.bottom);
        if (room < 0) room = 40;                                    // side by side, not above
        b.max = Math.max(4, Math.min(15, room - 1, 5 + c.w / 40));
        b.h = new Float32Array(n);
        b.cap = new Float32Array(n);
        for (var i = 0; i < n; i++) {
            var x = i * COL, e = Math.min(x, c.w - x), t = Math.min(1, e / (12 + b.r));
            var wave = .8 + .13 * Math.sin(x / 47 + b.seed) + .07 * Math.sin(x / 17 + b.seed * 3);
            b.cap[i] = b.max * wave * Math.sqrt(t * (2 - t));
            if (old) b.h[i] = Math.min(b.cap[i], old[Math.min(old.length - 1, Math.floor(i * old.length / n))]);
        }
        if (!b.cv) {
            b.cv = document.createElement('canvas');
            b.cv.style.cssText = 'position:absolute;pointer-events:none';
            S.layer.appendChild(b.cv);
        }
        b.cv.width = Math.round((c.w + 2 * SIDE) * S.dpr);
        b.cv.height = (UP + DOWN) * S.dpr;
        b.cv.style.width = (c.w + 2 * SIDE) + 'px';
        b.cv.style.height = (UP + DOWN) + 'px';
        place(b);
        b.dirty = true;
    }
    function place(b) {
        if (!b.cv) return;
        b.cv.style.display = b.card.w ? '' : 'none';
        b.cv.style.transform = 'translate(' + (b.card.x - SIDE) + 'px,' + (b.card.y - UP) + 'px)';
    }
    /** Depth of the rounded corner at x. */
    function corner(b, x) {
        var e = Math.min(x, b.w - x);
        if (e >= b.r) return 0;
        e = b.r - Math.max(0, e);
        return b.r - Math.sqrt(b.r * b.r - e * e);
    }
    /** Lays an area of snow (px²) around x: what does not hold there slides to the sides. */
    function lay(b, x, area) {
        var i = Math.max(0, Math.min(b.h.length - 1, Math.round(x / COL))), add = area / COL, k, j;
        for (k = 0; k < 60 && add > .02; k++) {
            j = i + (k % 2 ? 1 : -1) * Math.ceil(k / 2);
            if (j < 0 || j >= b.h.length) continue;
            var room = Math.min(add, Math.max(0, b.cap[j] * 1.15 - b.h[j]), .3 + add * .3);
            b.h[j] += room;
            add -= room;
        }
        b.dirty = true;
    }
    /** Steep slopes give way, and what is left of the bumps softens. */
    function settle(b) {
        var h = b.h, n = h.length, i, d, was = h[0], own;
        for (i = 1; i < n; i++) {
            d = h[i] - h[i - 1];
            if (d > 1.2) { h[i] -= (d - 1.2) * .45; h[i - 1] += (d - 1.2) * .45; } else if (d < -1.2) { h[i] += (-d - 1.2) * .45; h[i - 1] -= (-d - 1.2) * .45; }
        }
        for (i = 1; i < n - 1; i++) { own = h[i]; h[i] += ((was + h[i + 1]) / 2 - own) * .3; was = own; }
    }
    function drawBed(b) {
        var g = b.cv.getContext('2d'), n = b.h.length, i, x, y;
        b.dirty = false;
        g.setTransform(S.dpr, 0, 0, S.dpr, 0, 0);
        g.clearRect(0, 0, b.w + 2 * SIDE, UP + DOWN);
        var paint = g.createLinearGradient(0, UP - b.max, 0, UP + 5);
        paint.addColorStop(0, ink.top);
        paint.addColorStop(1, ink.low);
        g.fillStyle = paint;
        g.strokeStyle = ink.line;
        g.lineWidth = 1;
        // One shape per stretch of snow: a sweep leaves bare places between them.
        for (i = 0; i < n; i++) {
            if (b.h[i] < .06) continue;
            var a = i, deep = 0;
            while (i < n && b.h[i] >= .06) deep = Math.max(deep, b.h[i++]);
            // Too thin to show yet: a dashed line otherwise, for the first seconds.
            if (deep < .5) continue;
            var z = i - 1, top = [];
            for (var j = a; j <= z; j++) { x = Math.min(b.w, j * COL); top.push([SIDE + x, UP + corner(b, x) - b.h[j]]); }
            g.beginPath();
            g.moveTo(top[0][0] - 1.5, UP + corner(b, a * COL) + .5);
            for (j = 0; j < top.length - 1; j++) g.quadraticCurveTo(top[j][0], top[j][1], (top[j][0] + top[j + 1][0]) / 2, (top[j][1] + top[j + 1][1]) / 2);
            g.lineTo(top[top.length - 1][0] + 1.5, UP + corner(b, z * COL) + .5);
            // Underneath, the snow hangs a little over the edge.
            for (j = z; j >= a; j -= 2) {
                x = Math.min(b.w, j * COL);
                y = Math.min(4, b.h[j] * .42) * (.55 + .45 * Math.sin(x / 9 + b.seed));
                g.lineTo(SIDE + x, UP + corner(b, x) + Math.max(0, y));
            }
            g.closePath();
            g.fill();
            // The outline follows the top only.
            g.beginPath();
            g.moveTo(top[0][0] - 1.5, UP + corner(b, a * COL) + .5);
            for (j = 0; j < top.length - 1; j++) g.quadraticCurveTo(top[j][0], top[j][1], (top[j][0] + top[j + 1][0]) / 2, (top[j][1] + top[j + 1][1]) / 2);
            g.lineTo(top[top.length - 1][0] + 1.5, UP + corner(b, z * COL) + .5);
            g.stroke();
        }
    }

    /* ---------- Balls ---------- */

    function radius(area) { return Math.sqrt(area / Math.PI); }
    function ball(x, y, area, vx, vy, card) {
        // Some hold together for long, others break up early.
        var b = { x: x, y: y, m: area, r: radius(area), vx: vx, vy: vy, turn: S.rnd(0, 6), card: card || null, end: S.rnd(11, 25), rest: 0 };
        if (balls.length < 24) balls.push(b);
        return b;
    }
    function crumbs(x, y, n, push) {
        for (var i = 0; i < n && bits.length < 160; i++) bits.push({ x: x + S.rnd(-6, 6), y: y + S.rnd(-5, 3), vx: S.rnd(-70, 70) + push * .4, vy: S.rnd(-120, -10), r: S.rnd(.8, 2.4), t: S.rnd(.5, 1.1) });
    }
    /** A ball gives its snow back: to the card it is on, or as a few crumbs in the air. */
    function crumble(b) {
        crumbs(b.x, b.y, Math.min(26, 6 + Math.round(b.r * 1.3)), b.vx);
        if (b.card && b.card.bed) {
            var w = b.r * 2.2;
            for (var i = 0; i < 14; i++) lay(b.card.bed, b.x - b.card.x + (S.rnd(-w, w) + S.rnd(-w, w)) / 2, b.m * .055);
            for (i = 0; i < 6; i++) settle(b.card.bed);
        }
        b.gone = true;
    }
    function roll(b, dt) {
        var c = b.card, bed = c && c.bed;
        if (bed) {
            b.x += b.vx * dt;
            b.vx *= Math.pow(.22, dt);
            b.turn += b.vx * dt / Math.max(3, b.r);
            var x = b.x - c.x;
            if (x < -b.r * .3 || x > c.w + b.r * .3) { b.card = null; b.vy = 10; return; }      // over the edge
            var i0 = Math.max(0, Math.round((x - b.r * .7) / COL)), i1 = Math.min(bed.h.length - 1, Math.round((x + b.r * .7) / COL)), got = 0;
            if (Math.abs(b.vx) > 14) {
                for (var i = i0; i <= i1; i++) { var t = bed.h[i] * Math.min(1, 9 * dt); bed.h[i] -= t; got += t * COL; }
                if (got > .01) { b.m += got; b.r = radius(b.m); bed.dirty = true; }
                b.rest = 0;
            } else b.rest += dt;
            var under = bed.h[Math.max(0, Math.min(bed.h.length - 1, Math.round(x / COL)))] || 0;
            b.y = c.y + corner(bed, x) - b.r - under * .35;
            if (b.r > b.end) crumble(b);
            // Left alone, it sinks into the snow around it.
            if (b.rest > 14) { lay(bed, x, b.m * dt * .5); b.m *= 1 - dt * .5; b.r = radius(b.m); if (b.r < 1.8) b.gone = true; }
            return;
        }
        var y0 = b.y + b.r;
        b.vy += 900 * dt;
        b.x += b.vx * dt;
        b.y += b.vy * dt;
        b.turn += b.vx * dt / Math.max(3, b.r);
        for (var k = 0; k < S.cards.length; k++) {
            var d = S.cards[k];
            if (b.x < d.x || b.x > d.x + d.w || y0 > d.y || b.y + b.r < d.y) continue;
            b.card = d;
            bedOf(d);
            b.y = d.y - b.r;
            crumbs(b.x, d.y, 4, 0);
            if (b.vy > 330 && Math.random() < .45 + b.r / 40) { crumble(b); return; }
            b.vy = 0;
            b.vx *= .7;
            return;
        }
        if (b.y - b.r > S.sy + S.h + 30 || b.x < -60 || b.x > S.w + S.sx + 60) b.gone = true;
    }
    function drawBalls() {
        over.clearRect(0, 0, S.w, S.h);
        balls.forEach(function (b) {
            var x = b.x - S.sx, y = b.y - S.sy, g = over.createRadialGradient(x - b.r * .35, y - b.r * .4, b.r * .1, x, y, b.r);
            g.addColorStop(0, ink.top);
            g.addColorStop(1, ink.low);
            over.fillStyle = g;
            over.strokeStyle = ink.line;
            over.lineWidth = 1;
            over.beginPath();
            over.arc(x, y, b.r, 0, 6.2832);
            over.fill();
            over.stroke();
            if (b.r < 4) return;
            // A few marks that turn with it: without them it would seem to slide.
            over.strokeStyle = ink.mark;
            for (var k = 0; k < 3; k++) {
                over.beginPath();
                over.arc(x, y, b.r * (.35 + k * .2), b.turn + k * 2.2, b.turn + k * 2.2 + .9);
                over.stroke();
            }
        });
        over.fillStyle = S.dark ? ink.top : 'rgb(' + ink.flake + ')';
        bits.forEach(function (p) {
            over.globalAlpha = Math.min(1, p.t * 2);
            over.beginPath();
            over.arc(p.x - S.sx, p.y - S.sy, p.r, 0, 6.2832);
            over.fill();
        });
        over.globalAlpha = 1;
    }

    /* ---------- Pointer ---------- */

    function move(p) {
        var q = ptr;
        ptr = p;
        if (!q || p.t - q.t > 160) return;
        var dt = Math.max(.008, (p.t - q.t) / 1000), vx = Math.max(-900, Math.min(900, (p.x - q.x) / dt)), dir = vx < 0 ? -1 : 1;
        // A ball in the way is pushed.
        balls.forEach(function (b) {
            var x0 = Math.min(q.x, p.x) - b.r - 5, x1 = Math.max(q.x, p.x) + b.r + 5;
            if (b.x > x0 && b.x < x1 && Math.abs(p.y - b.y) < b.r + 16 && Math.abs(vx) > 20) { b.vx = b.vx * .3 + vx * .75; b.rest = 0; if (!b.card) b.vy -= 60; }
        });
        beds.forEach(function (b) {
            var c = b.card, lo = Math.min(q.y, p.y), hi = Math.max(q.y, p.y);
            if (!b.h || hi < c.y - b.max - 8 || lo > c.y + 9) return;
            var a = Math.max(0, Math.floor((Math.min(q.x, p.x) - c.x - 5) / COL)), z = Math.min(b.h.length - 1, Math.ceil((Math.max(q.x, p.x) - c.x + 5) / COL)), got = 0;
            if (a > z) return;
            for (var i = a; i <= z; i++) { got += b.h[i] * COL; b.h[i] = 0; }
            if (got < 1.5) return;
            b.dirty = true;
            var x = Math.max(c.x + 2, Math.min(c.x + c.w - 2, p.x + dir * 6));
            for (var k = 0; k < balls.length; k++) {
                var o = balls[k];
                if (o.card === c && Math.abs(o.x - x) < o.r + 22) {
                    o.m += got; o.r = radius(o.m); o.rest = 0;
                    if (dir > 0 ? o.x < x : o.x > x) o.x = x;
                    o.vx = o.vx * .4 + vx * .6;
                    return;
                }
            }
            if (got > 5) ball(x, c.y, got, vx * .6, 0, c); else crumbs(x, c.y - 2, 2, vx);
        });
    }

    /* ---------- Loop ---------- */

    function frame(dt, now) {
        var i, k, f, c;
        wind = 9 * Math.sin(now / 11) + 5 * Math.sin(now / 3.7);
        back.clearRect(0, 0, S.w, S.h);
        for (i = 0; i < flakes.length; i++) {
            f = flakes[i];
            var y0 = f.y + S.sy, sp = sprites[f.k];
            f.y += f.v * dt;
            f.x += (wind * (.4 + f.k * .3) + Math.sin(now * f.s + f.a) * 9) * dt;
            // The near ones settle on the cards, one in two: the others go on behind them.
            if (f.k > 1) for (k = 0; k < S.cards.length; k++) {
                c = S.cards[k];
                if (y0 < c.y && f.y + S.sy >= c.y && f.x + S.sx > c.x && f.x + S.sx < c.x + c.w && Math.random() < .5) {
                    lay(bedOf(c), f.x + S.sx - c.x, 5 + f.k * 4);
                    f.y = S.h + 99;
                    break;
                }
            }
            if (f.y > S.h + 8) { flake(f); continue; }
            back.globalAlpha = f.k > 1 ? ink.near : ink.far + f.k * .12;
            back.drawImage(sp.c, f.x - sp.n / 2, f.y - sp.n / 2, sp.n, sp.n);
        }
        back.globalAlpha = 1;

        if (S.moved) beds.forEach(place);

        // Fine powder on every edge in view, less and less as it fills up.
        dusted += dt;
        if (dusted > .25) {
            for (k = 0; k < S.cards.length; k++) {
                c = S.cards[k];
                if (c.y < S.sy - 20 || c.y > S.sy + S.h + 10 || !c.w) continue;
                var b = bedOf(c);
                for (i = 0; i < b.h.length; i++) b.h[i] += Math.max(0, b.cap[i] - b.h[i]) * .017 * dusted * S.rnd(.2, 1.8);
                settle(b);
                b.dirty = true;
            }
            beds = beds.filter(function (b) {
                if (S.cards.indexOf(b.card) >= 0) { place(b); return true; }
                b.card.bed = null;                                  // its card is gone
                if (b.cv) b.cv.remove();
                return false;
            });
            dusted = 0;
        }

        if (balls.length || bits.length) {
            if (!over) over = S.front().getContext('2d');
            balls.forEach(function (b) { roll(b, dt); });
            balls = balls.filter(function (b) { return !b.gone; });
            bits.forEach(function (p) { p.vy += 620 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.t -= dt; });
            bits = bits.filter(function (p) { return p.t > 0; });
            drawBalls();
        }
        beds.forEach(function (b) { if (b.dirty && b.cv && b.card.y > S.sy - 40 && b.card.y < S.sy + S.h + 40) drawBed(b); });
        return balls.length > 0 || bits.length > 0;
    }

    look();
    resize();
    return { frame: frame, resize: resize, move: move, look: look };
});
