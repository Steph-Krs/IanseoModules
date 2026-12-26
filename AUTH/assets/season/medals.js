/*
 * The Olympic medals of the French archers, on their anniversary (engine: season.js; the page says whose
 * medal it is, season-lib.php). Confetti in the three colours and in the metal of the day; medals to roll
 * along the cards. A click on the background throws a handful of confetti.
 */
AutSeason.add('medals', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), fall = [], coins = [], burst = [], i, at;
    var METAL = { gold: ['#f2c230', '#b07a10', '#fbe08a'], silver: ['#c3cbd6', '#7d8896', '#f0f3f7'], bronze: ['#cf8a4e', '#8a4f22', '#eebb8c'] };
    var day = (S.more || '').split(',').filter(function (m) { return METAL[m]; });
    if (!day.length) day = ['gold', 'silver', 'bronze'];           // the preview: one of each

    function tones() {
        var t = S.dark ? ['#4f7ff0', '#f3f6fc', '#f0525e'] : ['#1f4fae', '#aab6cc', '#d92b3a'];
        day.forEach(function (m) { t.push(METAL[m][0], METAL[m][0]); });
        return t;
    }
    var ink = tones();
    function bit(f, anywhere) {
        f.x = S.rnd(0, S.w); f.y = anywhere ? S.rnd(0, S.h) : -12; f.v = S.rnd(24, 56); f.a = S.rnd(0, 6.3); f.w = S.rnd(1.6, 4); f.c = Math.floor(S.rnd(0, ink.length)); f.l = S.rnd(5, 9); f.star = f.c > 2 && Math.random() < .5;
        return f;
    }
    function resize() {
        var n = Math.round(Math.max(16, Math.min(70, S.w * S.h / 20000)) * S.density);
        while (fall.length < n) fall.push(bit({}, true));
        fall.length = n;
    }
    function paint(f, now, a) {
        g.save();
        g.translate(f.x, f.y); g.rotate(f.a + now * f.w * .3); g.scale(1, Math.cos(now * f.w + f.a));
        g.globalAlpha = a; g.fillStyle = ink[f.c] || ink[0];
        if (f.star) {
            g.beginPath();
            for (var k = 0; k < 10; k++) { var r = k % 2 ? f.l * .32 : f.l * .8; g.lineTo(Math.cos(k * .6283 - 1.57) * r, Math.sin(k * .6283 - 1.57) * r); }
            g.fill();
        } else g.fillRect(-f.l / 2, -f.l * .28, f.l, f.l * .56);
        g.restore();
    }
    /** A medal: a target and an arrow, in the metal. */
    function coin(m) {
        var c = METAL[m];
        return '<circle cx="14" cy="14" r="13.2" fill="' + c[0] + '" stroke="' + c[1] + '" stroke-width="1.2"/><circle cx="14" cy="14" r="10.4" fill="none" stroke="' + c[2] + '" stroke-width="1.2"/><g fill="none" stroke="' + c[1] + '" stroke-width="1.1"><circle cx="14" cy="14" r="6.6"/><circle cx="14" cy="14" r="3.4"/></g><circle cx="14" cy="14" r="1.2" fill="' + c[1] + '"/>'
            + '<path d="M14 14L21.4 6.6M19 6.4L21.6 6.4L21.6 9" stroke="' + c[1] + '" stroke-width="1.3" fill="none" stroke-linecap="round"/><path d="M5 9.4A10.4 10.4 0 0 1 9.4 4.8" stroke="#fff" stroke-width="1.8" opacity=".7" fill="none" stroke-linecap="round"/>';
    }
    for (i = 0; i < Math.min(9, Math.ceil(S.cards.length * .9)); i++) {
        if ((at = S.seat(28, 28, .55))) coins.push(S.sit(at, coin(day[i % day.length]), 28, 28, { r: 13.2, vx: 0, vy: 0, pivot: '50% 50%', rot: S.rnd(-.6, .6) }));
    }
    function frame(dt, now) {
        g.clearRect(0, 0, S.w, S.h);
        fall.forEach(function (f) { f.y += f.v * dt; f.x += Math.sin(now * .8 + f.a) * 18 * dt; paint(f, now, S.dark ? .8 : .68); if (f.y > S.h + 12) bit(f); });
        burst.forEach(function (f) { f.vy += 260 * dt; f.vx *= Math.pow(.4, dt); f.vy *= Math.pow(.6, dt); f.x += f.vx * dt; f.y += f.vy * dt; f.t -= dt; paint(f, now * 2, Math.max(0, Math.min(1, f.t))); });
        burst = burst.filter(function (f) { return f.t > 0; });
        var busy = burst.length > 0;
        coins.forEach(function (c) { if (!c.gone && S.roll(c, dt)) busy = true; });
        return busy;
    }
    function toss(x, y, n) {
        for (var k = 0; k < n * S.density && burst.length < 160; k++) { var f = bit({}); f.x = x; f.y = y; f.vx = S.rnd(-260, 260); f.vy = S.rnd(-420, -80); f.t = S.rnd(1.2, 2.4); burst.push(f); }
    }
    resize();
    // To begin with, a handful from each side.
    toss(0, S.h * .5, 34); toss(S.w, S.h * .5, 34);
    burst.forEach(function (f, k) { f.vx = Math.abs(f.vx) * (k < burst.length / 2 ? 1.5 : -1.5); });
    return { frame: frame, resize: resize, look: function () { ink = tones(); }, tap: function (p) { toss(p.x, p.y, 34); } };
});
