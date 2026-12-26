/*
 * Short transitions of the archer pages: what unfolds, moves or appears does it in a fraction of a
 * second instead of jumping. The browser does it all; the server sends one small file, kept by the
 * browser.
 *
 * The blocks <details> need nothing. A page script calls AutMotion for the rest, and works the same
 * without it: every function applies the change itself, at once when the device asks for less motion.
 *
 *   fold(box, set, open)   a block whose height changes; set(true / false) unfolds or folds it for real
 *   resize(box, change)    a box whose content is replaced
 *   flip(items, change)    items that change place, come or go (filters)
 *   show(el)               something that has just appeared
 *   hide(el, done)         something about to go: done() removes it; stop(el) calls it off
 *   out(items, dir)        a content that leaves for another (a month for the next one: dir 1, for the one
 *   come(items, dir)       before: -1), then the new one; both return a promise, kept when they are over
 */
(function () {
    'use strict';

    var still = window.matchMedia('(prefers-reduced-motion: reduce)');
    var EASE = 'cubic-bezier(.2,.7,.2,1)';
    var can = !!Element.prototype.animate;

    function off() { return still.matches || !can; }
    /** The larger the way, the longer, within limits: nobody waits for a page. */
    function time(px) { return Math.round(150 + Math.min(150, Math.abs(px) / 3)); }

    /** Height of a box from what it was to what it is; end() runs even when another change takes over. */
    function grow(box, from, to, end) {
        var clip = box.style.overflow;
        box.style.overflow = 'hidden';
        box.style.overflow = 'clip';        // where it exists: no new formatting context, so no jump of the margins
        var a = box.animate([{ height: from + 'px' }, { height: to + 'px' }], { duration: time(to - from), easing: EASE });
        box.autRun = a;
        a.onfinish = a.oncancel = function () {
            if (box.autRun !== a) return;
            box.autRun = null;
            box.style.overflow = clip;
            if (end) end();
        };
    }
    function height(box) { return box.getBoundingClientRect().height; }
    /** Stops the change under way; the box keeps the height it has reached in the next one. */
    function halt(box) {
        var a = box.autRun, h = height(box);
        if (a) { a.onfinish = a.oncancel = null; a.cancel(); box.autRun = null; box.style.overflow = ''; }
        return h;
    }

    function fold(box, set, open) {
        box.autOpen = open;
        if (off()) { set(open); return; }
        var from = halt(box), to;
        box.classList.toggle('aut-folding', !open);
        set(open);
        to = height(box);
        if (Math.abs(to - from) < 2) { box.classList.remove('aut-folding'); return; }
        if (!open) set(true);               // still there while it folds
        grow(box, from, to, function () {
            box.classList.remove('aut-folding');
            if (!open) set(false);
        });
    }
    function resize(box, change) {
        if (off()) { change(); return; }
        var from = halt(box), to;
        change();
        to = height(box);
        if (Math.abs(to - from) > 2) grow(box, from, to);
    }

    /** In view, or close to it: the rest of a long list needs no transition. */
    function near(r) { return r.height > 0 && r.bottom > -200 && r.top < window.innerHeight + 200; }

    function flip(items, change) {
        items = [].slice.call(items);
        if (off()) { change(); return; }
        var was = items.map(function (el) { var r = el.getBoundingClientRect(); return near(r) ? r.top : null; });
        change();
        items.map(function (el) { var r = el.getBoundingClientRect(); return near(r) ? r.top : null; }).forEach(function (top, i) {
            if (top === null) return;
            if (was[i] === null) show(items[i]);
            else if (Math.abs(was[i] - top) > 1) {
                items[i].animate([{ transform: 'translateY(' + (was[i] - top) + 'px)' }, { transform: 'none' }], { duration: time(was[i] - top), easing: EASE });
            }
        });
    }
    function show(el) {
        if (!el || off()) return;
        el.animate([{ opacity: 0, transform: 'translateY(6px)' }, { opacity: 1, transform: 'none' }], { duration: 180, easing: EASE });
    }
    /** Folds away and fades; for a window over the page (float), it only fades. */
    function hide(el, done, float) {
        if (el.autOut) return;
        if (off()) { done(); return; }
        var h = height(el), st = getComputedStyle(el), to = { opacity: 0 }, from = { opacity: 1 };
        if (!float) {
            el.style.overflow = 'hidden';
            ['marginTop', 'marginBottom', 'paddingTop', 'paddingBottom'].forEach(function (k) { from[k] = st[k]; to[k] = '0px'; });
            from.height = h + 'px'; to.height = '0px'; from.minHeight = to.minHeight = '0px';
        }
        var a = el.autOut = el.animate([from, to], { duration: float ? 130 : time(h), easing: float ? 'ease-in' : EASE, fill: 'forwards' });
        a.onfinish = function () { el.autOut = null; done(); a.cancel(); };
    }
    function stop(el) {
        var a = el.autOut;
        if (!a) return;
        el.autOut = null;
        a.onfinish = null;
        a.cancel();
    }

    function side(items, from, to, time, ease) {
        if (off()) return Promise.resolve();
        return new Promise(function (done) {
            var opt = { duration: time, easing: ease, fill: to.opacity ? 'none' : 'forwards' };
            [].forEach.call(items, function (el) { el.animate([from, to], opt); });
            setTimeout(done, time);
        });
    }
    var here = { opacity: 1, transform: 'none' };
    function aside(px) { return { opacity: 0, transform: 'translateX(' + px + 'px)' }; }
    function out(items, dir) { return side(items, here, aside(-44 * dir), 130, 'ease-in'); }
    function come(items, dir) { return side(items, aside(60 * dir), here, 260, EASE); }

    window.AutMotion = { fold: fold, resize: resize, flip: flip, show: show, hide: hide, stop: stop, out: out, come: come };

    // Every block <details> of the page.
    document.addEventListener('click', function (e) {
        var s = e.target.closest && e.target.closest('summary'), d = s && s.parentNode;
        if (!d || d.tagName !== 'DETAILS' || e.defaultPrevented || off()) return;
        if (e.target !== s && e.target.closest('a,button,input,select,textarea,label')) return;
        e.preventDefault();
        fold(d, function (o) { d.open = o; }, d.autRun ? !d.autOpen : !d.open);
    });
})();
