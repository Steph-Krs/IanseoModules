/*
 * Halloween (engine: season.js). Pumpkins light up on the cards and follow the pointer with their eyes;
 * bats fly behind the page and scatter when it comes close; in the margins, a spider hangs from its
 * thread and climbs back up. A click on the background sends out a flight of bats.
 */
AutSeason.add('halloween', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), bats = [], heads = [], due = 0, spider = null, ghost = null, haunt = 9;

    /* ---------- Pumpkins ---------- */

    var FACES = [
        { eyes: [[13, 17], [27, 17]], cut: '<path d="M8 20L13 12L18 20Z"/><path d="M22 20L27 12L32 20Z"/><path d="M18.4 23.6L20 20.8L21.6 23.6Z"/><path d="M8 25Q20 35 32 25L29.4 30L27 27.8L24 32L21 29L18.4 32.4L15 28.4L12.4 31Z"/>' },
        { eyes: [[13, 17], [27, 17]], cut: '<circle cx="13" cy="17" r="4.6"/><circle cx="27" cy="17" r="4.6"/><path d="M12 26Q20 24 28 26Q28 33 20 33Q12 33 12 26Z"/>' },
        { eyes: [[13, 18], [27, 18]], cut: '<path d="M7.6 13L18.4 17.6Q17 22 12.6 21.6Q8 20.6 7.6 13Z"/><path d="M32.4 13L21.6 17.6Q23 22 27.4 21.6Q32 20.6 32.4 13Z"/><path d="M9 26L13 28L16 25.6L20 28.4L24 25.6L27 28L31 26Q28 33.6 20 33.6Q12 33.6 9 26Z"/>' }
    ];
    function pumpkin(at) {
        if (!at) return;
        var f = FACES[Math.floor(S.rnd(0, 3))], it = S.sit(at, '<path d="M19 7Q18 1.6 23.6 .6L25 3Q22 3.8 22.4 7.4Z" fill="#5d7a35"/>'
            + '<ellipse cx="9.4" cy="21.6" rx="8.4" ry="12.4" fill="#d9660f"/><ellipse cx="30.6" cy="21.6" rx="8.4" ry="12.4" fill="#d9660f"/>'
            + '<ellipse cx="14.4" cy="21.4" rx="8.6" ry="14" fill="#ee7d1b"/><ellipse cx="25.6" cy="21.4" rx="8.6" ry="14" fill="#ee7d1b"/><ellipse cx="20" cy="21.2" rx="7.6" ry="14.6" fill="#f8923a"/>'
            + '<g fill="#5a2407">' + f.cut + '</g><g class="lit" fill="#ffd54a">' + f.cut + '</g><g class="eye" fill="#3a1602"><circle cx="' + f.eyes[0][0] + '" cy="' + f.eyes[0][1] + '" r="1.7"/><circle cx="' + f.eyes[1][0] + '" cy="' + f.eyes[1][1] + '" r="1.7"/></g>', 40, 36, { deep: 1 });
        it.lit = it.el.querySelector('.lit'); it.eye = it.el.querySelector('.eye'); it.a = S.rnd(0, 60); it.on = -S.rnd(0, 2.5); it.vy = 0; it.ex = it.ey = 0;
        heads.push(it);
    }
    function glow(it, dt, now) {
        if (!S.seen(it.c)) return false;
        it.on = Math.min(1, it.on + dt * 1.5);
        // A candle: slow breath, quick flickers.
        var k = Math.max(0, it.on) * (.8 + .12 * Math.sin(now * 3 + it.a) + .1 * Math.sin(now * 13 + it.a * 2) * Math.sin(now * 5.3 + it.a));
        it.lit.style.opacity = k.toFixed(2);
        var p = S.ptr, tx = Math.sin(now * .5 + it.a) * 1.4, ty = 0;
        if (p && performance.now() - p.t < 4000) {
            var dx = p.x - it.c.x - it.x, dy = p.y - it.c.y + 18, d = Math.sqrt(dx * dx + dy * dy) || 1;
            tx = dx / d * 2.3; ty = dy / d * 1.6;
        }
        it.ex += (tx - it.ex) * Math.min(1, dt * 9); it.ey += (ty - it.ey) * Math.min(1, dt * 9);
        it.eye.setAttribute('transform', 'translate(' + it.ex.toFixed(1) + ' ' + it.ey.toFixed(1) + ')');
        if (!it.y && !it.vy && S.near(it, 2)) { it.vy = -190; it.spin = S.rnd(-.3, .3); }
        if (!it.y && !it.vy) return false;
        it.vy += 760 * dt; it.y += it.vy * dt;
        it.rot = it.spin * Math.min(1, -it.y / 20);
        if (it.y >= 0) { it.y = 0; it.rot = 0; it.vy = it.vy > 90 ? -it.vy * .35 : 0; }
        S.put(it);
        return true;
    }

    /* ---------- Bats ---------- */

    function bat(x, y) { return { x: x, y: y, vx: S.rnd(-70, 70), vy: S.rnd(-40, 40), s: S.rnd(.55, 1.25), a: S.rnd(0, 6.3), w: S.rnd(9, 13), out: 0 }; }
    function resize() {
        var n = Math.round(Math.max(5, Math.min(15, S.w * S.h / 85000)) * S.density);
        while (bats.length < n) bats.push(bat(S.rnd(0, S.w), S.rnd(0, S.h * .8)));
        bats.length = Math.min(bats.length, n);
    }
    function drawBat(b, now) {
        var f = Math.sin(now * b.w + b.a), t = b.s * 13, up = -f * 7 * b.s;
        g.globalAlpha = S.dark ? .75 : .5;
        g.fillStyle = S.dark ? '#8f7fc0' : '#3b2a57';
        g.beginPath();
        g.moveTo(b.x, b.y - 3 * b.s);
        [1, -1].forEach(function (k) {
            var x = b.x + k * t * (1.05 - .18 * f), y = b.y + up;
            if (k > 0) {
                g.quadraticCurveTo(b.x + t * .5, b.y - 7 * b.s + up * .8, x, y);
                g.quadraticCurveTo(b.x + t * .78, b.y + 1.5 * b.s + up * .5, b.x + t * .6, b.y + 4 * b.s + up * .35);
                g.quadraticCurveTo(b.x + t * .4, b.y + 1.5 * b.s, b.x + 2 * b.s, b.y + 5 * b.s);
                g.lineTo(b.x - 2 * b.s, b.y + 5 * b.s);
            } else {
                g.quadraticCurveTo(b.x - t * .4, b.y + 1.5 * b.s, b.x - t * .6, b.y + 4 * b.s + up * .35);
                g.quadraticCurveTo(b.x - t * .78, b.y + 1.5 * b.s + up * .5, x, y);
                g.quadraticCurveTo(b.x - t * .5, b.y - 7 * b.s + up * .8, b.x, b.y - 3 * b.s);
            }
        });
        g.fill();
        g.beginPath();
        g.moveTo(b.x - 2.6 * b.s, b.y - 2 * b.s); g.lineTo(b.x - 2 * b.s, b.y - 6.4 * b.s); g.lineTo(b.x, b.y - 3.6 * b.s); g.lineTo(b.x + 2 * b.s, b.y - 6.4 * b.s); g.lineTo(b.x + 2.6 * b.s, b.y - 2 * b.s);
        g.fill();
        g.globalAlpha = 1;
    }
    function flight(dt, now) {
        var p = S.ptr, near = p && performance.now() - p.t < 350;
        bats.forEach(function (b) {
            b.vx += Math.sin(now * .9 + b.a * 3) * 60 * dt; b.vy += Math.cos(now * 1.3 + b.a * 5) * 60 * dt;
            if (near) {
                var dx = b.x + S.sx - p.x, dy = b.y + S.sy - p.y, d = dx * dx + dy * dy;
                if (d < 14000) { d = Math.sqrt(d) || 1; b.vx += dx / d * 900 * dt; b.vy += dy / d * 900 * dt; }
            }
            var v = Math.sqrt(b.vx * b.vx + b.vy * b.vy) || 1, to = b.out > 0 ? 330 : Math.max(55, Math.min(v, 300) * Math.pow(.4, dt));
            b.out -= dt;
            b.vx *= to / v; b.vy *= to / v;
            b.x += b.vx * dt; b.y += b.vy * dt;
            if (b.x < -30) b.x = S.w + 28; else if (b.x > S.w + 30) b.x = -28;
            if (b.y < 20) b.vy += 160 * dt; else if (b.y > S.h * .92) b.vy -= 160 * dt;
            drawBat(b, now);
        });
        bats = bats.filter(function (b) { return !b.extra || (b.extra -= dt) > 0; });
    }

    /* ---------- Moon, mist, ghost, spider ---------- */

    function sky(now) {
        var r = Math.min(78, S.w * .12), x = S.w - r * 1.6, y = r * 1.5 + 30, k = g.createRadialGradient(x, y, r * .6, x, y, r * 2.1);
        k.addColorStop(0, S.dark ? 'rgba(255,214,140,.2)' : 'rgba(255,170,70,.28)');
        k.addColorStop(1, 'rgba(255,190,100,0)');
        g.fillStyle = k; g.fillRect(x - r * 2.2, y - r * 2.2, r * 4.4, r * 4.4);
        g.fillStyle = S.dark ? 'rgba(255,226,170,.34)' : 'rgba(255,178,84,.42)';
        g.beginPath(); g.arc(x, y, r, 0, 6.2832); g.fill();
        for (var i = 0; i < 3; i++) {
            var mx = ((now * (9 + i * 5) + i * 700) % (S.w + 900)) - 450, my = S.h - 26 - i * 22, m = g.createRadialGradient(0, 0, 0, 0, 0, 1);
            m.addColorStop(0, S.dark ? 'rgba(150,140,190,.17)' : 'rgba(120,100,160,.15)');
            m.addColorStop(1, 'rgba(140,120,180,0)');
            g.save(); g.translate(mx, my); g.scale(430, 60); g.fillStyle = m; g.fillRect(-1, -1, 2, 2); g.restore();
        }
    }
    var sheet = S.pic('<path d="M4 44V20Q4 2 20 2Q36 2 36 20V44Q32 38 28 44Q24 50 20 44Q16 38 12 44Q8 50 4 44Z" fill="#ffffff" stroke="#8d86a8" stroke-width="1.4"/><ellipse cx="14" cy="18" rx="2.6" ry="3.8" fill="#3b3352"/><ellipse cx="26" cy="18" rx="2.6" ry="3.8" fill="#3b3352"/><ellipse cx="20" cy="27" rx="3" ry="4" fill="#3b3352"/>', 40, 50);
    function boo(dt, now) {
        if (!ghost) {
            if ((haunt -= dt) > 0) return;
            var left = Math.random() < .5;
            ghost = { x: left ? -40 : S.w + 40, y: S.rnd(S.h * .2, S.h * .7), d: left ? 1 : -1 };
        }
        ghost.x += ghost.d * 52 * dt;
        S.draw(g, sheet, ghost.x, ghost.y + Math.sin(now * 1.7) * 16, Math.sin(now * 1.3) * .12, 1, S.dark ? .38 : .62);
        if (ghost.x < -60 || ghost.x > S.w + 60) { ghost = null; haunt = S.rnd(16, 30); }
    }
    function hang(dt, now) {
        if (!spider) {
            // Only where nothing stands in the way of its thread.
            for (var n = 0; n < 6; n++) {
                var x = Math.random() < .5 ? S.rnd(18, S.w * .2) : S.rnd(S.w * .8, S.w - 18), free = true;
                for (var y = 60; y < S.h * .55; y += 24) if (S.busy(x, y)) { free = false; break; }
                if (free) { spider = { x: x, y: -20, to: S.rnd(S.h * .22, S.h * .5), wait: 0 }; break; }
            }
            if (!spider) spider = { none: 6 };
        }
        if (spider.none !== undefined) { if ((spider.none -= dt) < 0) spider = null; return; }
        var p = S.ptr, scared = p && performance.now() - p.t < 400 && Math.abs(p.x - S.sx - spider.x) < 80 && Math.abs(p.y - S.sy - spider.y) < 90;
        if (scared) spider.wait = 2.5;
        spider.wait -= dt;
        spider.y += ((spider.wait > 0 ? -24 : spider.to + Math.sin(now * .8) * 14) - spider.y) * Math.min(1, dt * (spider.wait > 0 ? 6 : .9));
        var sx = spider.x + Math.sin(now * 1.1) * 3, c = S.dark ? '#a99bd0' : '#4a3a66';
        g.strokeStyle = c; g.fillStyle = c; g.lineWidth = .8; g.globalAlpha = .75;
        g.beginPath(); g.moveTo(spider.x, 0); g.lineTo(sx, spider.y); g.stroke();
        g.lineWidth = 1.3;
        for (var i = 0; i < 4; i++) [-1, 1].forEach(function (k) {
            var b = Math.sin(now * 5 + i) * 1.2;
            g.beginPath(); g.moveTo(sx, spider.y + 5); g.quadraticCurveTo(sx + k * 9, spider.y - 6 + i * 5 + b, sx + k * (11 + i % 2), spider.y + 3 + i * 5.4 + b); g.stroke();
        });
        g.beginPath(); g.ellipse(sx, spider.y + 9, 5, 6.4, 0, 0, 6.2832); g.fill();
        g.beginPath(); g.arc(sx, spider.y + 1.6, 3.2, 0, 6.2832); g.fill();
        g.globalAlpha = 1;
    }

    function frame(dt, now) {
        g.clearRect(0, 0, S.w, S.h);
        sky(now);
        boo(dt, now);
        hang(dt, now);
        flight(dt, now);
        if ((due -= dt) <= 0) { due = 2.5; heads = heads.filter(function (h) { return !h.gone; }); if (heads.length < Math.min(9, Math.ceil(S.cards.length * .9))) pumpkin(S.seat(40, 36, .5)); }
        var busy = false;
        heads.forEach(function (h) { if (!h.gone && glow(h, dt, now)) busy = true; });
        return busy || bats.length > 0;
    }
    for (var i = Math.min(9, Math.ceil(S.cards.length * .9)); i > 0; i--) pumpkin(S.seat(40, 36, .5));
    resize();
    return {
        frame: frame, resize: resize,
        tap: function (p) { for (var i = 0; i < 9 && bats.length < 40; i++) { var b = bat(p.x, p.y), a = S.rnd(0, 6.3); b.vx = Math.cos(a) * 300; b.vy = Math.sin(a) * 300; b.out = .7; b.extra = S.rnd(3, 6); bats.push(b); } }
    };
});
