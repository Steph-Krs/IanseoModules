/*
 * Summer (engine: season.js). The sun, gulls and the sea behind the page; on the cards, beach balls to
 * push, a parasol, a sand castle. A click on the background makes a splash.
 */
AutSeason.add('summer', function (S) {
    'use strict';
    var g = S.back.getContext('2d'), gulls = [], balls = [], drops = [], i, at;

    for (i = 0; i < 4; i++) gulls.push({ x: S.rnd(0, S.w), y: S.rnd(.08, .55), v: S.rnd(24, 52) * (i % 2 ? 1 : -1), s: S.rnd(.7, 1.3), a: S.rnd(0, 6) });

    function sun(now) {
        var r = Math.min(70, S.w * .11), x = S.w - r * 1.35, y = r * 1.4 + 44, k = g.createRadialGradient(x, y, r * .5, x, y, r * 3.4);
        k.addColorStop(0, S.dark ? 'rgba(255,176,72,.26)' : 'rgba(255,206,84,.42)');
        k.addColorStop(1, 'rgba(255,200,90,0)');
        g.fillStyle = k; g.fillRect(x - r * 3.4, y - r * 3.4, r * 6.8, r * 6.8);
        g.fillStyle = S.dark ? 'rgba(255,190,92,.42)' : 'rgba(255,205,70,.8)';
        g.save(); g.translate(x, y); g.rotate(now * .06);
        for (var n = 0; n < 12; n++) {
            var long = r * (1.52 + .1 * Math.sin(now * 1.4 + n * 2));
            g.rotate(.5236);
            g.beginPath(); g.moveTo(-r * .13, r * 1.16); g.lineTo(0, long); g.lineTo(r * .13, r * 1.16); g.fill();
        }
        g.beginPath(); g.arc(0, 0, r, 0, 6.2832); g.fill();
        g.restore();
    }
    /** Three swells at the foot of the window. */
    function sea(now) {
        [[62, 26, .5, 11], [44, 34, .8, 8], [24, 46, 1.2, 6]].forEach(function (w, n) {
            var base = S.h - w[0];
            g.fillStyle = S.dark ? 'rgba(' + ['38,96,150', '44,116,170', '56,140,190'][n] + ',.34)' : 'rgba(' + ['120,190,232', '92,172,224', '66,152,212'][n] + ',.36)';
            g.beginPath(); g.moveTo(0, S.h);
            for (var x = 0; x <= S.w + 24; x += 24) g.lineTo(x, base + Math.sin(x / (90 + w[1]) + now * w[2]) * w[3] + Math.sin(x / 47 - now * w[2] * 1.4) * w[3] * .35);
            g.lineTo(S.w, S.h); g.fill();
        });
    }
    function gull(b, dt, now) {
        b.x += b.v * dt;
        if (b.x < -50) b.x = S.w + 40; else if (b.x > S.w + 50) b.x = -40;
        // A few wingbeats, then it glides.
        var beat = Math.max(0, Math.sin(now * .5 + b.a)), f = beat > .35 ? Math.sin(now * 8 + b.a) * 6 * beat : -1.5, y = b.y * S.h + Math.sin(now * .7 + b.a) * 12, s = b.s;
        g.strokeStyle = S.dark ? 'rgba(214,226,244,.62)' : 'rgba(74,98,132,.6)'; g.lineWidth = 2 * s; g.lineCap = 'round'; g.lineJoin = 'round';
        g.beginPath(); g.moveTo(b.x - 17 * s, y - f * s * .6 + 2 * s); g.quadraticCurveTo(b.x - 9 * s, y - (6 + f) * s, b.x, y); g.quadraticCurveTo(b.x + 9 * s, y - (6 + f) * s, b.x + 17 * s, y - f * s * .6 + 2 * s); g.stroke();
    }

    for (i = Math.min(8, Math.ceil(S.cards.length * .9)); i > 0; i--) {
        if (!(at = S.seat(26, 26, .55))) continue;
        balls.push(S.sit(at, '<circle cx="13" cy="13" r="12.4" fill="#fff"/><path d="M13 13L13 .6A12.4 12.4 0 0 1 23.7 6.8Z" fill="#ef4b4b"/><path d="M13 13L23.7 19.2A12.4 12.4 0 0 1 13 25.4Z" fill="#2f8fdd"/><path d="M13 13L2.3 19.2A12.4 12.4 0 0 1 2.3 6.8Z" fill="#f7c531"/><circle cx="13" cy="13" r="2.6" fill="#fff"/><circle cx="13" cy="13" r="12.4" fill="none" stroke="rgba(40,70,110,.35)" stroke-width=".9"/><ellipse cx="8.4" cy="6.6" rx="3" ry="1.7" fill="#fff" opacity=".6" transform="rotate(-38 8.4 6.6)"/>', 26, 26,
            { r: 12.4, vx: 0, vy: 0, pivot: '50% 50%', rot: S.rnd(0, 6) }));
    }
    var SETS = [
        [52, 46, '<path d="M27 46L25 6" stroke="#b98a55" stroke-width="2.2"/><path d="M1 22Q6 3 25 3Q44 3 51 19Q45 15.4 39 20Q32 14.6 26 20.6Q19 15.6 13 21.4Q7 17.6 1 22Z" fill="#fff"/><path d="M1 22Q6 3 25 3Q15 9 13 21.4Q7 17.6 1 22Z" fill="#ef5b5b"/><path d="M25 3Q36 7 39 20Q32 14.6 26 20.6Q24 9 25 3Z" fill="#ef5b5b"/><circle cx="25" cy="2.6" r="1.6" fill="#ef5b5b"/>'],
        [46, 28, '<path d="M2 28V17H6V14H9V17H13V14H16V17H18V9H21V6H25V9H28V17H30V14H33V17H37V14H40V17H44V28Z" fill="#e7c584" stroke="#c79c53" stroke-width=".9"/><path d="M19 28V23Q23 18.6 27 23V28Z" fill="#a97b3c"/><path d="M23 6V0" stroke="#8a6a3c" stroke-width="1"/><path class="fl" d="M23 0L31 2L23 4Z" fill="#2f8fdd"/><path d="M9 21H12M34 21H37" stroke="#a97b3c" stroke-width="1.6"/>'],
        [22, 12, '<path d="M11 0L13.4 4.4L21 4L15.4 7.6L18.6 12L11 9.6L3.4 12L6.6 7.6L1 4L8.6 4.4Z" fill="#f58a5b" stroke="#d4683a" stroke-width=".7" stroke-linejoin="round"/>']
    ];
    for (i = 0; i < Math.min(9, S.cards.length); i++) {
        var set = SETS[i % 3];
        if ((at = S.seat(set[0], set[1], .5))) S.sit(at, set[2], set[0], set[1], { deep: 1.5 });
    }

    function frame(dt, now) {
        g.clearRect(0, 0, S.w, S.h);
        sun(now);
        gulls.forEach(function (b) { gull(b, dt, now); });
        sea(now);
        var busy = false;
        balls.forEach(function (b) { if (!b.gone && S.roll(b, dt)) busy = true; });
        if (drops.length) {
            g.fillStyle = S.dark ? 'rgba(140,200,240,.8)' : 'rgba(60,150,214,.75)';
            drops.forEach(function (p) { p.vy += 640 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.t -= dt; g.beginPath(); g.arc(p.x, p.y, p.r * Math.max(0, Math.min(1, p.t * 3)), 0, 6.2832); g.fill(); });
            drops = drops.filter(function (p) { return p.t > 0; });
            busy = true;
        }
        return busy;
    }
    return { veil: false, frame: frame, tap: function (p) { for (var n = 0; n < 26 && drops.length < 120; n++) drops.push({ x: p.x, y: p.y, vx: S.rnd(-130, 130), vy: S.rnd(-330, -90), r: S.rnd(1.4, 3.8), t: S.rnd(.5, 1) }); } };
});
