/**
 * The cells and counts a reading page leaves to improve the reading (lib/collect.php,
 * lib/tally.php): made small, sent several cards at once, and never in the way.
 *
 *   var keeper = OcrKept.create({url, csrf, webp, kind: 'Q' or 'D', phone, busy: function () { … }});
 *   keeper.card([function () { return {item, canvas}; }, …]);  // a card's cells, each drawn when its turn comes
 *   keeper.count('sheets', 1);
 *   keeper.hold();     // a sheet is being read or written: what is being sent waits
 *   keeper.refuse(on);
 *
 * What a scoring page sends of its own comes first: the pictures are cut out and coded while the
 * browser has nothing else to do, wait for a quiet moment, and a sending under way is given up when
 * a sheet comes. On a line that is slow, or that the device says is to be spared, no picture is sent
 * at all: the counts alone, a few hundred bytes. Whatever fails is dropped without a word.
 */
(function (root) {
    'use strict';

    var QUIET = 6000;         // ms without a sheet read nor written before a sending
    var CARDS = 6;            // cards waited for, at most, before one
    var SOON = 45000;         // ms the first card waits for others at most
    var HELD = 30;            // cards held at most (the oldest dropped first)
    var SLOW = 6000;          // ms a sending may take: more, and the pictures are over for this page
    var LAST = 60000;         // bytes a page being closed may still send
    var QUALITY = 0.8;

    function idle(fn) {
        if (root.requestIdleCallback) root.requestIdleCallback(fn, {timeout: 4000});
        else setTimeout(fn, 60);
    }

    /** A line to spare, as the device tells it (few browsers do; the time a sending takes tells the rest). */
    function spare() {
        var c = root.navigator && root.navigator.connection;
        return !!c && (c.saveData || /2g|3g/.test(c.effectiveType || ''));
    }

    /** A canvas as a small file: WebP where the browser makes it, else JPEG. -> a promise of a Blob. */
    function code(canvas, webp) {
        var as = function (type) { return new Promise(function (ok) { canvas.toBlob(ok, type, QUALITY); }); };
        return !webp ? as('image/jpeg') : as('image/webp').then(function (b) { return b && b.type === 'image/webp' ? b : as('image/jpeg'); });
    }

    function create(cfg) {
        var cards = [], counts = {}, timer = null, first = 0, last = 0, sending = null, off = false, noPictures = spare();

        function mine() {
            var d = cfg.phone ? 'phone' : 'pc', o = {}, any = Object.keys(counts).length;
            if (!any) return null;
            o[d] = {};
            o[d][cfg.kind] = counts;
            return o;
        }

        function count(name, n) {
            if (off || !(n > 0)) return;
            counts[name] = (counts[name] || 0) + Math.round(n);
            later();
        }

        /** A card's cells, drawn and coded one by one while the page is idle, then queued. */
        function card(draws) {
            if (off || noPictures || !draws.length) return;
            var out = [], next = function () {
                if (off) return;
                if (cfg.busy()) return setTimeout(function () { idle(next); }, 500);
                var draw = draws.shift(), o = draw ? draw() : null;
                if (!o) {
                    if (out.length) cards.push(out);
                    if (cards.length > HELD) cards.shift();
                    if (!first) first = Date.now();
                    return later();
                }
                code(o.canvas, cfg.webp).then(function (b) {
                    if (b) {
                        o.item.size = b.size;
                        out.push({item: o.item, blob: b});
                    }
                    idle(next);
                });
            };
            idle(next);
        }

        function later() {
            if (!timer && !off) timer = setTimeout(turn, 2000);
        }

        /** Every other second while something waits: sent once the page is quiet. */
        function turn() {
            timer = null;
            if (off || sending || !cards.length && !mine()) return;
            var now = Date.now(), quiet = !cfg.busy() && now - last > QUIET;
            if (quiet && (cards.length >= CARDS || first && now - first > SOON || !cards.length && now - last > SOON)) return send(false);
            later();
        }

        /** What waits, in one sending (ending: the page is closing, what it may still send). */
        function send(ending) {
            var lot = [], tally = mine(), room = LAST - 4000;
            if (off) return;
            while (cards.length) {
                var weight = cards[0].reduce(function (s, c) { return s + c.blob.size + 500; }, 0);
                if (ending && (room -= weight) < 0) break;
                lot.push(cards.shift());
            }
            if (!lot.length && !tally) return;
            // Every card's cells together, in the order of names drawn at random.
            var cells = [].concat.apply([], lot).sort(function (p, q) { return p.item.uid < q.item.uid ? -1 : 1; });
            var fd = new FormData(), started = Date.now(), stop = !ending && root.AbortController ? new AbortController() : null;
            fd.append('action', 'add');
            fd.append('csrf', cfg.csrf);
            fd.append('items', JSON.stringify(cells.map(function (c) { return c.item; })));
            if (tally) fd.append('tally', JSON.stringify(tally));
            if (cells.length) fd.append('pictures', new Blob(cells.map(function (c) { return c.blob; })), 'pictures');
            counts = {};
            first = 0;
            var again = function () {
                // Not received, as far as known: with the next ones.
                cards = lot.concat(cards).slice(-HELD);
                if (cards.length) first = first || started;
                var held = tally ? tally[cfg.phone ? 'phone' : 'pc'][cfg.kind] : {};
                Object.keys(held).forEach(function (k) { counts[k] = (counts[k] || 0) + held[k]; });
            };
            sending = {stop: stop};
            root.fetch(cfg.url, {method: 'POST', credentials: 'same-origin', body: fd, keepalive: ending, priority: 'low', signal: stop ? stop.signal : undefined})
                .then(function (r) {
                    sending = null;
                    if (!r.ok) return;
                    if (Date.now() - started > SLOW) quit();
                    later();
                }, function (e) {
                    sending = null;
                    if (e && e.name === 'AbortError') {
                        // Given up for a sheet; for the second time over a while, the line is slow.
                        if (Date.now() - started > SLOW) quit();
                        again();
                        later();
                    }
                });
        }

        /** No more pictures from this page. */
        function quit() {
            noPictures = true;
            cards = [];
        }

        /** A sheet comes, or is being written: the line is its own. */
        function hold() {
            last = Date.now();
            if (sending && sending.stop) sending.stop.abort();
        }

        function refuse(on) {
            off = on;
            cards = [];
            counts = {};
        }

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden' && !sending) send(true);
        });
        return {card: card, count: count, hold: hold, refuse: refuse};
    }

    root.OcrKept = {create: create};
})(window);
