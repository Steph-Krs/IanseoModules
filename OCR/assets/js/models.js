/**
 * The reading networks: the format they are kept in (assets/model/<name>.bin), and their download.
 *
 * On a slow line, the networks are what weighs: they come down once for the whole page, whatever
 * the number of workers (each is handed a copy), at a low priority, and the browser keeps them for
 * the next visits. Nothing of a scorecard is read on the server.
 *
 * A file: 'OCRN', the length of the description (4 bytes, little endian), the description (JSON:
 * the network's layers, their weights told by {at, n, k}), then the weights on 16 bits (little
 * endian), each worth its number times the step k of its table. Half the size of single precision,
 * a third of what it is as text, and the same readings.
 *
 * Browser, worker and Node alike, no dependency.
 */
(function (root, factory) {
    var api = factory();
    if (typeof module === 'object' && module.exports) module.exports = api;
    else root.OcrModels = api;
})(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    var NAMES = ['text', 'arrow', 'digit', 'number'];   // in the order they are of use
    var STORE = 'ocr-networks';
    var TRIES = 4, WAIT = 1500;                         // downloads tried, and ms before the next (twice longer each time)

    /** A file's network, as the readers load it (recognizer.js, text.js): its weights as numbers. */
    function decode(buffer) {
        var view = new DataView(buffer), i;
        if (view.getUint32(0, true) !== 0x4e52434f) throw new Error('not a network');
        var n = view.getUint32(4, true), head = new Uint8Array(buffer, 8, n), text = '';
        for (i = 0; i < n; i++) text += String.fromCharCode(head[i]);
        var doc = JSON.parse(decodeURIComponent(escape(text))), base = 8 + n + n % 2;
        doc.layers.forEach(function (l) {
            ['W', 'b'].forEach(function (key) {
                var t = l[key];
                if (!t) return;
                var out = new Float32Array(t.n);
                for (var j = 0, at = base + 2 * t.at; j < t.n; j++, at += 2) out[j] = view.getInt16(at, true) * t.k;
                l[key] = out;
            });
        });
        return doc;
    }

    /** A network (its weights as Float32Array) as a file. -> Uint8Array (the tools' side). */
    function encode(doc) {
        var tables = [], at = 0;
        // First in the description, for the server to read it off the file's first bytes (lib/boot.php):
        // the file's name for the browsers, which keep it until the weights change.
        var plain = Object.assign({id: ''}, doc, {layers: doc.layers.map(function (l) {
            var o = Object.assign({}, l);
            ['W', 'b'].forEach(function (key) {
                if (!l[key]) return;
                var top = 0, k, q = new Int16Array(l[key].length);
                l[key].forEach(function (v) { top = Math.max(top, Math.abs(v)); });
                k = top / 32767 || 1;
                l[key].forEach(function (v, i) { q[i] = Math.round(v / k); });
                o[key] = {at: at, n: q.length, k: k};
                at += q.length;
                tables.push(q);
            });
            return o;
        })});
        var id = [0x811c9dc5, 0x9e3779b9].map(function (h) {
            tables.forEach(function (q) { for (var i = 0; i < q.length; i++) h = Math.imul(h ^ (q[i] & 0xffff), 0x01000193) >>> 0; });
            return ('0000000' + h.toString(16)).slice(-8);
        });
        plain.id = id.join('');
        var head = unescape(encodeURIComponent(JSON.stringify(plain))), n = head.length, out = new Uint8Array(8 + n + n % 2 + 2 * at);
        var view = new DataView(out.buffer), i, p = 8 + n + n % 2;
        view.setUint32(0, 0x4e52434f, true);
        view.setUint32(4, n, true);
        for (i = 0; i < n; i++) out[8 + i] = head.charCodeAt(i);
        tables.forEach(function (q) { for (i = 0; i < q.length; i++, p += 2) view.setInt16(p, q[i], true); });
        return out;
    }

    /** The networks' own store in this browser (https only), or null: the browser's cache then does. */
    function store() {
        try {
            return typeof caches === 'undefined' ? Promise.resolve(null) : caches.open(STORE).then(null, function () { return null; });
        } catch (e) {
            return Promise.resolve(null);
        }
    }

    /** One file, from the store or the server; told as it comes: got(bytes so far, bytes in all). */
    function one(cache, url, got) {
        var fresh = function (left, wait) {
            return fetch(url, {credentials: 'same-origin', priority: 'low'}).then(function (r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                var total = +r.headers.get('Content-Length') || 0, kept = cache ? r.clone() : null;
                var body = !r.body || !r.body.getReader || !total ? r.arrayBuffer() : (function () {
                    var reader = r.body.getReader(), parts = [], n = 0;
                    return (function next() {
                        return reader.read().then(function (o) {
                            if (!o.done) {
                                parts.push(o.value);
                                n += o.value.length;
                                got(n, total);
                                return next();
                            }
                            var all = new Uint8Array(n), at = 0;
                            parts.forEach(function (p) { all.set(p, at); at += p.length; });
                            return all.buffer;
                        });
                    })();
                })();
                return body.then(function (b) {
                    got(b.byteLength, b.byteLength);
                    if (kept) cache.put(url, kept).then(null, function () { return null; });
                    return b;
                });
            }).then(null, function (e) {
                if (left <= 1) throw e;
                // A line that drops: tried again, rather than a page that cannot read.
                return new Promise(function (ok) { setTimeout(ok, wait); }).then(function () { return fresh(left - 1, wait * 2); });
            });
        };
        if (!cache) return fresh(TRIES, WAIT);
        return cache.match(url).then(function (r) { return r ? r.arrayBuffer() : null; }, function () { return null; }).then(function (b) {
            if (!b || !b.byteLength) return fresh(TRIES, WAIT);
            got(b.byteLength, b.byteLength);
            return b;
        });
    }

    /**
     * The networks, each once. urls: {arrow, digit, number, text} (a missing one left out).
     * progress(share), from 0 to 1. -> a promise of {name: ArrayBuffer}.
     */
    function download(urls, progress) {
        var names = NAMES.filter(function (n) { return urls[n]; }), share = {}, out = {};
        var told = function (name, a, b) {
            share[name] = b ? a / b : 0;
            if (progress) progress(names.reduce(function (s, n) { return s + (share[n] || 0); }, 0) / names.length);
        };
        return store().then(function (cache) {
            return Promise.all(names.map(function (n) {
                return one(cache, urls[n], function (a, b) { told(n, a, b); }).then(function (b) { out[n] = b; });
            })).then(function () {
                if (cache) tidy(cache, names.map(function (n) { return urls[n]; }));
                return out;
            });
        });
    }

    /** The networks of an older version of the module, dropped from the store. */
    function tidy(cache, urls) {
        var keep = urls.map(function (u) { return new URL(u, self.location.href).href; });
        cache.keys().then(function (list) {
            list.forEach(function (q) { if (keep.indexOf(q.url) < 0) cache.delete(q); });
        }).then(null, function () { return null; });
    }

    return {decode: decode, encode: encode, download: download};
});
