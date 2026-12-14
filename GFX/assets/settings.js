/*
 * GFX: the settings page.
 *
 * Links of the outputs, built from the address the video computer reaches ianseo at (which is
 * not always the one the operator's browser uses: "localhost" on the server itself means
 * nothing to another computer), the look with a sample, files, the connectors, the key.
 */
(function () {
    'use strict';

    var C = window.GFX_SET || {};
    var T = window.GFX_T || {};
    if (!C.key) return;

    function $(id) { return document.getElementById(id); }
    function tr(key) { return T[key] !== undefined ? T[key] : '[[' + key + ']]'; }
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    var toastTimer = 0;
    function toast(msg, bad) {
        var el = $('gfx-toast');
        if (!el) { el = document.createElement('div'); el.id = 'gfx-toast'; document.body.appendChild(el); }
        el.textContent = msg;
        el.className = 'gfx-toast show' + (bad ? ' bad' : '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.className = 'gfx-toast'; }, 2600);
    }

    function post(action, data) {
        var body = data instanceof FormData ? data : new FormData();
        if (!(data instanceof FormData)) Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
        body.append('csrf', C.token);
        return fetch(C.api + '?a=' + action, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.error) { toast(res.msg || tr('ErrAction'), true); throw new Error(res.msg); }
                if (res.msg) toast(res.msg);
                return res;
            });
    }

    /* Links of the outputs. */

    var hostKey = 'gfx-host-' + C.code;
    var host = localStorage.getItem(hostKey) || C.host;
    var https = localStorage.getItem(hostKey + '-s') ? localStorage.getItem(hostKey + '-s') === '1' : C.https;
    $('gfx-host').value = host;
    $('gfx-https').checked = https;

    function base() { return (https ? 'https://' : 'http://') + host; }
    function outLink(o, f) { return base() + C.out + '?k=' + C.key + '&o=' + o + (f && f !== '16x9' ? '&f=' + f : ''); }

    function renderLinks() {
        var rows = [
            ['LinkTv', outLink('tv'), '1920 × 1080'],
            ['LinkVenue', outLink('venue'), '1920 × 1080'],
            ['LinkScreen', outLink('screen'), '1920 × 1080'],
            ['LinkVertical', outLink('tv', '9x16'), '1080 × 1920'],
            ['Link4x5', outLink('tv', '4x5'), '1080 × 1350'],
            ['LinkSquare', outLink('tv', '1x1'), '1080 × 1080']
        ];
        $('gfx-links').innerHTML = rows.map(function (r, i) {
            return '<tr><th>' + esc(tr(r[0])) + '</th><td><small>' + esc(r[2]) + '</small></td>'
                + '<td><input type="text" readonly value="' + esc(r[1]) + '" size="70" id="gfx-l' + i + '"></td>'
                + '<td><button type="button" class="gfx-btn gfx-small" data-copy="gfx-l' + i + '">' + esc(tr('Copy')) + '</button> '
                + '<a class="gfx-btn gfx-small" target="_blank" rel="noopener" href="' + esc(r[1]) + '">' + esc(tr('Open')) + '</a></td></tr>';
        }).join('');
        Array.prototype.forEach.call(document.querySelectorAll('[data-copy]'), function (b) {
            b.addEventListener('click', function () {
                var inp = $(b.getAttribute('data-copy'));
                inp.select();
                (navigator.clipboard ? navigator.clipboard.writeText(inp.value) : Promise.reject()).then(function () { toast(tr('Copied')); },
                    function () { document.execCommand('copy'); toast(tr('Copied')); });
            });
        });
        var api = base() + C.root + 'Api/JSON/';
        if ($('gfx-jack-urls')) $('gfx-jack-urls').textContent = api + 'WindReceiver.php?CompCode=' + C.code + '&Speed=2.4&Unit=m/s&Direction=270\n'
            + api + 'TimingReceiver.php?CompCode=' + C.code + '&Msg=…';
    }
    $('gfx-host').addEventListener('input', function () {
        host = this.value.trim();
        localStorage.setItem(hostKey, host);
        renderLinks();
    });
    $('gfx-https').addEventListener('change', function () {
        https = this.checked;
        localStorage.setItem(hostKey + '-s', https ? '1' : '0');
        renderLinks();
    });
    renderLinks();

    /* Look. */

    var form = $('gfx-theme');
    function mediaOptions(kind, current) {
        var kinds = kind.split(',');
        return '<option value="">' + esc(tr(kind === 'font' ? 'NoFontFile' : 'NoImage')) + '</option>' + C.media.filter(function (m) { return kinds.indexOf(m.kind) >= 0; }).map(function (m) {
            return '<option value="' + esc(m.url) + '"' + (m.url === current ? ' selected' : '') + '>' + esc(m.name) + '</option>';
        }).join('');
    }
    function renderMediaSelects() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-media]'), function (sel) {
            sel.innerHTML = mediaOptions(sel.getAttribute('data-media'), C.theme[sel.name] || '');
        });
        // Partner logos: any number of the images sent, each ticked or not.
        var box = $('gfx-sponsors');
        if (!box) return;
        var on = C.theme.sponsors || [];
        var imgs = C.media.filter(function (m) { return m.kind === 'image'; });
        box.innerHTML = imgs.length ? imgs.map(function (m) {
            return '<label class="gfx-tog"><input type="checkbox" data-sponsor="' + esc(m.url) + '"' + (on.indexOf(m.url) >= 0 ? ' checked' : '') + '> ' + esc(m.name) + '</label>';
        }).join('') : '<i>' + esc(tr('NoImage')) + '</i>';
    }

    function demoUrl() {
        return C.out + '?k=' + C.demoKey + '&o=' + $('gfx-demo-o').value + '&m=pgm&preview=1&f=' + frameOf() + '&demo=' + encodeURIComponent($('gfx-demo').value) + '&r=' + Date.now();
    }
    // Only the television output comes in the shapes of social networks.
    function frameOf() { return $('gfx-demo-o').value === 'tv' ? $('gfx-demo-f').value : '16x9'; }
    function reloadDemo() {
        $('gfx-demo-f').disabled = $('gfx-demo-o').value !== 'tv';
        $('gfx-demo-frame').src = demoUrl();
        $('gfx-demo-mon').setAttribute('data-f', frameOf());
    }
    $('gfx-demo').addEventListener('change', reloadDemo);
    $('gfx-demo-f').addEventListener('change', reloadDemo);
    $('gfx-demo-o').addEventListener('change', reloadDemo);

    function fields(f) {
        var out = {};
        Array.prototype.forEach.call(f.elements, function (el) {
            if (el.getAttribute('data-sponsor') !== null) {
                out.sponsors = out.sponsors || [];
                if (el.checked) out.sponsors.push(el.getAttribute('data-sponsor'));
                return;
            }
            if (!el.name) return;
            out[el.name] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value;
        });
        return out;
    }
    // A box going from shared to its own copy, or back, changes the values the form shows:
    // the page is read again.
    function ownChanged(f) {
        var box = f.querySelector('[data-own]');
        return box && box.checked !== box.defaultChecked;
    }
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var again = ownChanged(form);
        post('theme', { theme: JSON.stringify(fields(form)) }).then(function (res) {
            if (again) { location.reload(); return; }
            C.theme = res.theme;
            reloadDemo();
        });
    });
    $('gfx-conn').addEventListener('submit', function (e) {
        e.preventDefault();
        var again = ownChanged(this);
        post('conn', { conn: JSON.stringify(fields(this)) }).then(function (res) {
            if (again) { location.reload(); return; }
            C.theme = res.theme;
            reloadDemo();
        });
    });

    /* Files. */

    function renderMedia() {
        $('gfx-media').innerHTML = C.media.length ? C.media.map(function (m) {
            var shown = m.kind === 'image' ? '<img src="' + esc(m.url) + '" alt="" style="max-height:2.5em;max-width:8em">' : esc(tr('Kind_' + m.kind));
            return '<tr><td>' + shown + '</td><td>' + esc(m.name) + (m.shared ? ' <small class="gfx-tag">' + esc(tr('SharedTag')) + '</small>' : '') + '</td><td><button type="button" class="gfx-btn gfx-small gfx-danger" data-del="' + esc(m.f) + '">' + esc(tr('Delete')) + '</button></td></tr>';
        }).join('') : '<tr><td><i>' + esc(tr('NoFiles')) + '</i></td></tr>';
        Array.prototype.forEach.call($('gfx-media').querySelectorAll('[data-del]'), function (b) {
            b.addEventListener('click', function () {
                if (!window.confirm(tr('ConfirmDelete'))) return;
                post('unmedia', { f: b.getAttribute('data-del') }).then(function (res) {
                    C.media = res.media;
                    C.theme = res.theme;
                    renderMedia();
                    renderMediaSelects();
                });
            });
        });
    }
    $('gfx-upload').addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        if (!this.file.value) return;
        post('upload', fd).then(function (res) {
            C.media = res.media;
            $('gfx-upload').reset();
            renderMedia();
            renderMediaSelects();
        });
    });

    /* Key. */

    $('gfx-newkey').addEventListener('click', function () {
        if (!window.confirm(tr('ConfirmNewKey'))) return;
        post('newkey', {}).then(function (res) {
            C.demoKey = res.key;
            if (!C.fixed) C.key = res.key;
            renderLinks();
            reloadDemo();
        });
    });

    renderMedia();
    renderMediaSelects();
    reloadDemo();
})();
