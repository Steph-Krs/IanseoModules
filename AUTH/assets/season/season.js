/*
 * Seasonal decor: the engine shared by the themes (season-lib.php).
 *
 * It gives a theme what it needs and nothing else: the size of the window, two canvases, the cards of
 * the page, drawings to lay on their edge, the pointer, a loop. The script of a theme calls
 * AutSeason.add(id, factory); factory(S) returns { frame(dt, now), resize(), move(p), tap(p), look(),
 * stop(), veil }, all optional but frame, whose return value true asks for the full rate (60 images a
 * second instead of 30). What is drawn on S.back fades behind the texts of the page, unless veil is false.
 *
 *   S.back    canvas behind the page: seen between the cards, never over them
 *   S.front() canvas over the page, created on the first call, for what falls or flies about
 *   S.layer   element in the page's own coordinates, over the cards, for what lies on them: it scrolls
 *             with the page
 *   S.cards   boxes of the page: [{ el, x, y, w, h }] in page coordinates
 *   S.texts   the same for the texts that stand outside the boxes, right on the background
 *   S.moved   true during an image where a card has moved (a block unfolds, the window changes)
 *   S.sit()   a drawing on the edge of a card: it follows the card and scrolls with the page
 *   S.roll()  one of them, round, that the pointer pushes along the edge until it falls
 *   S.strip() a canvas along the edge of a card, for what covers its whole width
 *   S.pic()   a drawing for the canvases, turned into pixels once; S.draw() lays it down
 *   S.ptr     the pointer: { x, y, vx, vy, t } in page coordinates, null before it has moved
 *   S.more    what the page says of the day (data-more of the script tag), for the themes that want it
 *
 * Everything lets the pointer through. The loop stops when the tab is hidden, the density drops when
 * the device is slow, and nothing starts when the device asks for less motion.
 */
(function () {
    'use strict';

    var me = document.currentScript || document.getElementById('aut-season');
    var still = window.matchMedia('(prefers-reduced-motion: reduce)');
    var themes = {}, wanted = '', live = null, raf = 0, last = 0, skipped = false, unrest = false, slow = 0, frames = 0;
    var S = window.AutSeason = { w: 0, h: 0, sx: 0, sy: 0, top: 0, dpr: 1, cards: [], texts: [], items: [], strips: [], ptr: null, dark: false, density: 1, moved: false };

    S.rnd = function (a, b) { return a + Math.random() * (b - a); };

    S.add = function (id, factory) { themes[id] = factory; if (wanted === id) begin(id); };

    /* ---------- Page ---------- */

    function isDark() {
        var l = document.getElementById('aut-dark');
        if (l) return window.matchMedia(l.media).matches;
        // Elsewhere (administration): from the page's own background.
        var c = (getComputedStyle(document.body).backgroundColor.match(/[\d.]+/g) || [255, 255, 255]).map(Number);
        return c.length < 4 || c[3] > 0 ? (c[0] * .3 + c[1] * .59 + c[2] * .11) < 90 : false;
    }

    function root() { return document.querySelector('.bk-main, .page, #Content') || document.body; }

    function canvas(z, host) {
        var c = document.createElement('canvas');
        c.setAttribute('aria-hidden', 'true');
        c.className = 'aut-dc';
        c.style.cssText = 'position:fixed;left:0;top:0;width:100%;height:100%;pointer-events:none;z-index:' + z;
        (host || document.body).appendChild(c);
        fit(c);
        return c;
    }
    function fit(c) {
        c.width = Math.round(S.w * S.dpr);
        c.height = Math.round(S.h * S.dpr);
        c.getContext('2d').setTransform(S.dpr, 0, 0, S.dpr, 0, 0);
    }
    S.front = function () { return S.over || (S.over = canvas(6)); };

    function box(el) { return { el: el, x: 0, y: 0, w: 0, h: 0 }; }
    function speaks(el) {
        for (var n = el.firstChild; n; n = n.nextSibling) if (n.nodeType === 3 && n.data.trim()) return true;
        return false;
    }

    /** The boxes of the page: the outermost elements with a background of their own; and the texts beside them. */
    function findCards() {
        var out = [], queue = [].slice.call(root().children), seen = 0;
        S.texts = [];
        while (queue.length && out.length < 40 && seen++ < 900) {
            var el = queue.shift();
            if (/^(SCRIPT|STYLE|TEMPLATE|SVG|CANVAS|IMG|LINK)$/i.test(el.tagName) || el.closest('.aut-dc')) continue;
            var r = el.getBoundingClientRect();
            if (!r.width || !r.height) continue;
            var st = getComputedStyle(el), bg = st.backgroundColor.match(/[\d.]+/g) || [0, 0, 0, 0];
            if (st.position === 'fixed' || st.position === 'sticky') continue;
            if ((bg.length < 4 || +bg[3] > .5) && r.width >= 130 && r.height >= 34) { out.push(box(el)); continue; }
            if (speaks(el)) {
                // The words themselves: a title is as wide as the page, its text is not.
                var t = box(el);
                t.words = document.createRange();
                t.words.selectNodeContents(el);
                S.texts.push(t);
                continue;
            }
            queue.push.apply(queue, el.children);
        }
        return out;
    }
    /** Reads the place of some boxes again; true when one of them has moved. */
    function place(list) {
        var moved = false;
        for (var i = 0; i < list.length; i++) {
            var c = list[i], r = (c.words || c.el).getBoundingClientRect(), x = r.left + S.sx, y = r.top + S.sy;
            if (Math.abs(x - c.x) < .5 && Math.abs(y - c.y) < .5 && Math.abs(r.width - c.w) < .5 && Math.abs(r.height - c.h) < .5) continue;
            c.x = x; c.y = y; c.w = r.width; c.h = r.height;
            moved = true;
        }
        return moved;
    }
    function measure() {
        S.sx = window.pageXOffset; S.sy = window.pageYOffset;
        S.top = root().getBoundingClientRect().top + S.sy;
        place(S.cards.concat(S.texts));
    }
    /** Cards come and go (folded blocks, filters): the ones already there are kept, with what lies on them. */
    function refresh() {
        var known = S.cards;
        S.cards = findCards().map(function (n) {
            for (var i = 0; i < known.length; i++) if (known[i].el === n.el) return known[i];
            return n;
        });
        measure();
        S.items.slice().forEach(function (it) { if (it.c && S.cards.indexOf(it.c) < 0) it.drop(); else S.put(it); });
        S.strips = S.strips.filter(function (b) {
            if (S.cards.indexOf(b.c) >= 0) { lie(b); return true; }
            b.c.strip = null;
            b.cv.parentNode.removeChild(b.cv);
            return false;
        });
    }

    /* ---------- Drawings ---------- */

    /** Height free above the edge of a card, around x (from its left): up to 90 px. */
    S.room = function (c, x, w) {
        var a = c.x + x - w / 2, b = a + w, free = Math.min(90, c.y - S.top + 6);
        S.cards.concat(S.texts).forEach(function (o) {
            if (o !== c && o.w && o.x < b && o.x + o.w > a && o.y < c.y - 1) free = Math.min(free, c.y - o.y - o.h - (o.words ? 9 : 0));
        });
        return Math.max(0, free);
    };
    /** A free place on the edge of a card for a drawing of w x h: { c, x, s }, s being the scale that fits; or null. */
    S.seat = function (w, h, least) {
        for (var n = 0; n < 30; n++) {
            var c = S.cards[Math.floor(Math.random() * S.cards.length)];
            if (!c || c.w < w + 44) continue;
            var x = S.rnd(w / 2 + 16, c.w - w / 2 - 16), s = Math.min(1, (S.room(c, x, w) + 8) / h);
            if (s < (least || .55)) continue;
            if (S.items.every(function (o) { return o.c !== c || Math.abs(o.x - x) > (o.w * o.s + w) / 2 + 5; })) return { c: c, x: x, s: s };
        }
        return null;
    };
    /** Lays a drawing (SVG) on a card: x from its left; deep: how far it goes below the edge; hang: held by its top. */
    S.sit = function (at, svg, w, h, opt) {
        var el = document.createElement('div'), it = { c: at.c, x: at.x, y: at.y || 0, w: w, h: h, s: at.s || 1, deep: 0, rot: 0, sx: 1, sy: 1, el: el };
        for (var k in opt || {}) it[k] = opt[k];
        el.innerHTML = S.svg(svg, w, h);
        el.style.cssText = 'position:absolute;left:0;top:0;width:' + w + 'px;height:' + h + 'px;line-height:0;will-change:transform;transform-origin:'
            + (it.pivot || (it.hang ? '50% 0' : '50% 100%'));
        it.drop = function () {
            it.gone = true;
            if (el.parentNode) el.parentNode.removeChild(el);
            S.items = S.items.filter(function (o) { return o !== it; });
        };
        S.items.push(it);
        S.put(it);
        S.layer.appendChild(el);
        return it;
    };
    /** Puts a drawing where it is now: on its card, or free in the page (c null: x and y are the page's). */
    S.put = function (it) {
        var c = it.c, x = (c ? c.x : 0) + it.x - it.w / 2, y = (c ? c.y + it.y : it.y) + it.deep * it.s - (it.hang ? 0 : it.h);
        if (it.r) y += it.h / 2 * (1 - it.s);               // round: it turns and shrinks around its centre
        it.el.style.display = c && !c.w ? 'none' : '';
        it.el.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px) rotate(' + it.rot.toFixed(3) + 'rad) scale(' + (it.s * it.sx).toFixed(3) + ',' + (it.s * it.sy).toFixed(3) + ')';
    };
    /**
     * One image of a round drawing (sit() with r: its radius, vx: 0). On a card it rolls and slows down;
     * past the end of the edge it falls, onto a card below (land(it, speed) is told) or out of the page.
     */
    S.roll = function (it, dt, land) {
        var r = it.r * it.s, c = it.c, k;
        if (c && !it.vx && !it.vy && !it.y) return false;
        it.x += it.vx * dt;
        it.rot += it.vx * dt / r;
        if (c) {
            it.vx *= Math.pow(.3, dt);
            if (Math.abs(it.vx) < 5) it.vx = 0;
            if (it.y || it.vy) {                            // hopping on its card
                it.vy += 900 * dt;
                it.y += it.vy * dt;
                if (it.y >= 0) { it.y = 0; it.vy = it.vy > 70 ? -it.vy * .38 : 0; }
            }
            if (it.x < -r * .25 || it.x > c.w + r * .25) { it.x += c.x; it.y += c.y; it.c = null; it.vy = Math.min(0, it.vy || 0); }
        } else {
            var y0 = it.y;
            it.vy = (it.vy || 0) + 900 * dt;
            it.y += it.vy * dt;
            for (k = 0; k < S.cards.length; k++) {
                c = S.cards[k];
                if (!c.w || it.x < c.x || it.x > c.x + c.w || y0 > c.y || it.y < c.y) continue;
                var v = it.vy;
                it.c = c; it.x -= c.x; it.y = 0;
                it.vy = v > 90 ? -v * .3 : 0;
                it.vx *= .8;
                if (land) land(it, v);
                break;
            }
            if (!it.c && (it.y - it.h > S.sy + S.h || it.y > document.documentElement.scrollHeight - 2 || it.x < 10 || it.x > S.w - 10)) { it.drop(); return true; }
        }
        if (!it.gone) S.put(it);
        return true;
    };
    /** The pointer against the round drawings. */
    function push(p) {
        S.items.forEach(function (it) {
            if (!it.r || it.vx === undefined || Math.abs(p.vx) < 15) return;
            var r = it.r * it.s, x = (it.c ? it.c.x : 0) + it.x, y = (it.c ? it.c.y : 0) + it.y - r;
            var a = Math.min(p.x, p.x0) - r - 5, b = Math.max(p.x, p.x0) + r + 5;
            if (x < a || x > b || Math.abs(p.y - y) > r + 14) return;
            it.vx = it.vx * .3 + Math.max(-520, Math.min(520, p.vx * .7));
            if (p.vy < -250 && it.c && !it.y) it.vy = Math.max(-260, p.vy * .4);
        });
    }
    /** Is the pointer, moved lately, within d of the top of a drawing? */
    S.near = function (it, d) {
        var p = S.ptr;
        if (!p || performance.now() - p.t > 400) return false;
        return Math.abs(p.x - (it.c ? it.c.x : 0) - it.x) < d + it.w * it.s / 2 && Math.abs(p.y - (it.c ? it.c.y : 0) - it.y + it.h * it.s / 2) < d + it.h * it.s / 2;
    };
    function lie(b) {
        b.cv.style.display = b.c.w ? '' : 'none';
        b.cv.style.transform = 'translate(' + b.c.x + 'px,' + (b.c.y - b.up) + 'px)';
    }
    /** The canvas along the edge of a card, up px above it and down px below: { cv, g, w, room, fresh }; fresh after a change of width. */
    S.strip = function (c, up, down) {
        var b = c.strip;
        if (!b) {
            b = c.strip = { c: c, w: 0, up: up, cv: document.createElement('canvas') };
            b.cv.style.cssText = 'position:absolute;left:0;top:0;pointer-events:none';
            S.layer.appendChild(b.cv);
            S.strips.push(b);
        }
        b.fresh = Math.abs(b.w - c.w) > 1;
        if (b.fresh) {
            b.w = c.w;
            b.room = Math.min(up, S.room(c, c.w / 2, c.w));
            b.cv.width = Math.round(c.w * S.dpr);
            b.cv.height = (up + down) * S.dpr;
            b.cv.style.width = c.w + 'px';
            b.cv.style.height = (up + down) + 'px';
            b.g = b.cv.getContext('2d');
            b.g.setTransform(S.dpr, 0, 0, S.dpr, 0, 0);
            lie(b);
        }
        return b;
    };
    /** Is the edge of a card in the window? */
    S.seen = function (c) { return c.w > 0 && c.y > S.sy - 20 && c.y < S.sy + S.h + 20; };
    S.svg = function (inner, w, h) { return '<svg xmlns="http://www.w3.org/2000/svg" width="' + w + '" height="' + h + '" viewBox="0 0 ' + w + ' ' + h + '" style="overflow:visible">' + inner + '</svg>'; };
    S.pic = function (svg, w, h) {
        var p = { w: w, h: h, cv: null }, im = new Image();
        im.onload = function () {
            p.cv = document.createElement('canvas');
            p.cv.width = Math.ceil(w * S.dpr); p.cv.height = Math.ceil(h * S.dpr);
            p.cv.getContext('2d').drawImage(im, 0, 0, p.cv.width, p.cv.height);
        };
        im.src = 'data:image/svg+xml,' + encodeURIComponent(S.svg(svg, w, h));
        return p;
    };
    /** Draws a pic centred on x, y; sy: its height, for what turns over in the air. */
    S.draw = function (g, p, x, y, rot, s, alpha, sy) {
        if (!p.cv) return;
        var cos = Math.cos(rot || 0), sin = Math.sin(rot || 0), k = S.dpr, a = s === undefined ? 1 : s, b = sy === undefined ? a : sy;
        g.globalAlpha = alpha === undefined ? 1 : alpha;
        g.setTransform(cos * a * k, sin * a * k, -sin * b * k, cos * b * k, x * k, y * k);
        g.drawImage(p.cv, -p.w / 2, -p.h / 2, p.w, p.h);
        g.setTransform(k, 0, 0, k, 0, 0);
        g.globalAlpha = 1;
    };
    /** Is a point of the window over a card or a text? */
    S.busy = function (x, y) {
        x += S.sx; y += S.sy;
        return S.cards.concat(S.texts).some(function (c) { return x > c.x && x < c.x + c.w && y > c.y && y < c.y + c.h; });
    };

    function resize() {
        S.w = document.documentElement.clientWidth; S.h = window.innerHeight;
        S.dpr = Math.min(2, window.devicePixelRatio || 1);
        if (!live) return;
        fit(S.back);
        if (S.over) fit(S.over);
        measure();
        if (live.resize) live.resize();
    }

    /** A text that stands right on the background stays easy to read: what passes behind it fades. */
    function veil() {
        var g = S.back.getContext('2d'), far = 9000;
        g.save();
        g.globalCompositeOperation = 'destination-out';
        g.shadowColor = 'rgba(0,0,0,.7)';
        g.shadowBlur = 9 * S.dpr;
        g.shadowOffsetX = far * S.dpr;                      // the soft shadow alone, of a box drawn outside
        S.texts.forEach(function (t) {
            var y = t.y - S.sy;
            if (t.w && y < S.h && y + t.h > 0) g.fillRect(t.x - S.sx - 3 - far, y - 2, t.w + 6, t.h + 4);
        });
        g.restore();
    }

    /* ---------- Loop ---------- */

    function tick(now) {
        raf = requestAnimationFrame(tick);
        if (!last) last = now;
        var t0 = performance.now();
        S.sx = window.pageXOffset; S.sy = window.pageYOffset;
        // Read at every image: what lies on a card moves with it, in the same image.
        S.moved = place(S.cards);
        if (S.moved) { S.items.forEach(S.put); S.strips.forEach(lie); unrest = true; }
        else if (unrest) { unrest = false; refresh(); }     // it has settled: other cards may have come
        else if (skipped && now - last < 30) return;        // 30 images a second are enough for what drifts
        var dt = Math.min(.05, (now - last) / 1000);
        last = now;
        skipped = live.frame(dt, now / 1000) !== true;
        if (live.veil !== false) veil();
        // A slow device: fewer things to draw, then nothing at all.
        slow += performance.now() - t0;
        if (++frames >= 90) {
            if (slow / frames > 9) { S.density *= .5; if (S.density < .2) { end(); return; } if (live.resize) live.resize(); }
            slow = frames = 0;
        }
    }
    function run(on) {
        cancelAnimationFrame(raf); raf = 0; last = 0;
        if (on && live && !document.hidden) raf = requestAnimationFrame(tick);
    }

    /* ---------- Start and stop ---------- */

    var on = {
        resize: function () { resize(); },
        visibilitychange: function () { run(true); },
        move: function (e) {
            var p = e.touches ? e.touches[0] : e, q = S.ptr, t = performance.now(), dt;
            if (!live || !p) return;
            p = { x: p.clientX + window.pageXOffset, y: p.clientY + window.pageYOffset, t: t, vx: 0, vy: 0 };
            if (q && t - q.t < 160) {
                dt = Math.max(.008, (t - q.t) / 1000);
                p.vx = Math.max(-900, Math.min(900, (p.x - q.x) / dt));
                p.vy = Math.max(-900, Math.min(900, (p.y - q.y) / dt));
            }
            p.x0 = q && t - q.t < 160 ? q.x : p.x;
            S.ptr = p;
            push(p);
            if (live.move) live.move(p);
        },
        tap: function (e) {
            if (live && live.tap && !e.target.closest('a,button,input,select,textarea,label,summary,[role=button]')) live.tap({ x: e.clientX, y: e.clientY });
        },
        look: function () { setTimeout(function () { S.dark = isDark(); if (live && live.look) live.look(); }, 0); }
    };
    var timer = 0;

    function begin(id) {
        if (live || still.matches || !themes[id]) return;
        S.w = document.documentElement.clientWidth; S.h = window.innerHeight;
        S.dpr = Math.min(2, window.devicePixelRatio || 1);
        S.dark = isDark();
        S.density = 1;
        // Under the content: inside it where it paints a background of its own (ianseo's own pages).
        S.back = canvas(-1, getComputedStyle(root()).zIndex !== 'auto' ? root() : null);
        S.layer = document.createElement('div');
        S.layer.className = 'aut-dc';
        S.layer.setAttribute('aria-hidden', 'true');
        S.layer.setAttribute('data-thm', 'keep');
        S.layer.style.cssText = 'position:absolute;left:0;top:0;width:0;height:0;pointer-events:none;z-index:5';
        document.body.appendChild(S.layer);
        S.cards = [];
        S.items = [];
        S.strips = [];
        S.ptr = null;
        refresh();
        live = themes[id](S);
        window.addEventListener('resize', on.resize);
        document.addEventListener('visibilitychange', on.visibilitychange);
        window.addEventListener('mousemove', on.move, { passive: true });
        window.addEventListener('touchmove', on.move, { passive: true });
        window.addEventListener('click', on.tap);
        document.addEventListener('aut-theme', on.look);
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', on.look);
        timer = setInterval(function () { if (!document.hidden) refresh(); }, 1200);
        run(true);
    }
    function end() {
        wanted = '';
        if (!live) return;
        run(false);
        clearInterval(timer);
        window.removeEventListener('resize', on.resize);
        document.removeEventListener('visibilitychange', on.visibilitychange);
        window.removeEventListener('mousemove', on.move);
        window.removeEventListener('touchmove', on.move);
        window.removeEventListener('click', on.tap);
        document.removeEventListener('aut-theme', on.look);
        if (live.stop) live.stop();
        live = null;
        S.over = null;
        S.items = [];
        S.strips = [];
        [].forEach.call(document.querySelectorAll('.aut-dc'), function (n) { n.parentNode.removeChild(n); });
    }
    /** Shows a theme, loading its script the first time; end() before another one. */
    S.show = function (id, src) {
        end();
        wanted = id;
        if (themes[id]) { begin(id); return; }
        var s = document.createElement('script');
        s.src = src;
        document.head.appendChild(s);
    };
    S.hide = end;
    S.still = function () { return still.matches; };

    /* ---------- The visitor's choice ---------- */

    var css = document.createElement('style');
    css.textContent = '@media print{.aut-dc{display:none!important}}'
        + '[data-aut-decor][aria-pressed=true] .aut-dc-show,[data-aut-decor][aria-pressed=false] .aut-dc-hide{display:none}';
    document.head.appendChild(css);

    var id = me && me.getAttribute('data-theme'), cookie = me && me.getAttribute('data-cookie');
    S.more = (me && me.getAttribute('data-more')) || '';
    var off = !!me && me.getAttribute('data-off') === '1';
    [].forEach.call(document.querySelectorAll('[data-aut-decor]'), function (b) { if (still.matches) b.hidden = true; });
    document.addEventListener('click', function (e) {
        if (!id || !e.target.closest || !e.target.closest('[data-aut-decor]')) return;
        e.stopPropagation();
        var show = off;
        off = !show;
        document.cookie = cookie + '=' + (show ? '' : 'off') + '; max-age=' + (show ? 0 : 34560000) + '; path=' + me.getAttribute('data-path')
            + '; SameSite=Lax' + (me.getAttribute('data-secure') ? '; Secure' : '');
        [].forEach.call(document.querySelectorAll('[data-aut-decor]'), function (b) { b.setAttribute('aria-pressed', show ? 'true' : 'false'); });
        [].forEach.call(document.querySelectorAll('[data-aut-season]'), function (b) { b.hidden = !show; });
        if (show) S.show(id, me.getAttribute('data-src')); else end();
        document.dispatchEvent(new CustomEvent('aut-decor', { detail: show }));   // kept with the account (theme-lib.php)
    }, true);

    if (id && !off && !still.matches) {
        var go = function () { S.show(id, me.getAttribute('data-src')); };
        // After the page itself: the decor never delays it.
        if (document.readyState === 'complete') go(); else window.addEventListener('load', go);
    }
})();
