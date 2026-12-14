/*
 * GFX: the video computer setup page.
 *
 * Tabs for the systems and the operating systems (the one of this browser is opened first, the
 * chosen system is kept in the address so that a link can be sent to a volunteer), the address
 * the video computer reaches ianseo at — shared with the settings page — and the competition's
 * links built from it.
 */
(function () {
    'use strict';

    var C = window.GFX_SETUP || {};
    var T = window.GFX_T || {};
    var root = document.getElementById('gfx-app');
    if (!root) return;

    function $(id) { return document.getElementById(id); }
    function all(sel, el) { return Array.prototype.slice.call((el || root).querySelectorAll(sel)); }
    function tr(key) { return T[key] !== undefined ? T[key] : '[[' + key + ']]'; }
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    var toastTimer = 0;
    function toast(msg) {
        var el = $('gfx-toast');
        if (!el) { el = document.createElement('div'); el.id = 'gfx-toast'; document.body.appendChild(el); }
        el.textContent = msg;
        el.className = 'gfx-toast show';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.className = 'gfx-toast'; }, 2600);
    }

    /* Tabs. */

    function guessOs() {
        var ua = navigator.userAgent || '';
        if (/Mac/.test(ua)) return 'mac';
        if (/Linux|X11/.test(ua) && !/Android/.test(ua)) return 'linux';
        return 'win';
    }
    var os = guessOs();

    function showSystem(key) {
        if ((C.systems || []).indexOf(key) < 0) key = C.systems[0];
        all('.gfx-systabs button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-sys') === key); });
        all('.gfx-sys').forEach(function (s) { s.hidden = s.getAttribute('data-sys') !== key; });
        if (window.history && history.replaceState) history.replaceState(null, '', '#' + key);
        showOs(os);
    }

    function showOs(o) {
        os = o;
        all('.gfx-ostabs button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-os') === o); });
        all('.gfx-os').forEach(function (d) { d.hidden = d.getAttribute('data-os') !== o; });
    }

    all('.gfx-systabs button').forEach(function (b) {
        b.addEventListener('click', function () { showSystem(b.getAttribute('data-sys')); });
    });
    all('.gfx-ostabs button').forEach(function (b) {
        b.addEventListener('click', function () { showOs(b.getAttribute('data-os')); });
    });
    all('[data-goto]').forEach(function (el) {
        el.addEventListener('click', function () {
            showSystem(el.getAttribute('data-goto'));
            var tabs = root.querySelector('.gfx-systabs');
            if (tabs && tabs.scrollIntoView) tabs.scrollIntoView({ behavior: 'smooth' });
        });
    });

    /* Address of ianseo seen from the video computer, and the links built from it. */

    var hostKey = 'gfx-host-' + C.code;
    var host = localStorage.getItem(hostKey) || C.host;
    var https = localStorage.getItem(hostKey + '-s') ? localStorage.getItem(hostKey + '-s') === '1' : C.https;
    $('gfx-host').value = host;
    $('gfx-https').checked = https;

    function base() { return (https ? 'https://' : 'http://') + host; }

    var LINKS = {
        test: ['LinkTest', '&o=tv&demo=score:full,name:club,wind:wind', ''],
        tv: ['LinkTv', '&o=tv', '1920 × 1080'],
        venue: ['LinkVenue', '&o=venue', '1920 × 1080'],
        screen: ['LinkScreen', '&o=screen', '1920 × 1080'],
        '9x16': ['LinkVertical', '&o=tv&f=9x16', '1080 × 1920'],
        '4x5': ['Link4x5', '&o=tv&f=4x5', '1080 × 1350'],
        '1x1': ['LinkSquare', '&o=tv&f=1x1', '1080 × 1080']
    };

    function renderLinks() {
        if (!C.key) return;
        all('table[data-links]').forEach(function (table) {
            table.innerHTML = table.getAttribute('data-links').split(',').map(function (k) {
                var l = LINKS[k];
                var url = base() + C.out + '?k=' + C.key + l[1];
                return '<tr><th>' + esc(tr(l[0])) + '</th><td><small>' + esc(l[2]) + '</small></td>'
                    + '<td><input type="text" readonly value="' + esc(url) + '" size="64"></td>'
                    + '<td><button type="button" class="gfx-btn gfx-small" data-copy>' + esc(tr('Copy')) + '</button> '
                    + '<a class="gfx-btn gfx-small" target="_blank" rel="noopener" href="' + esc(url) + '">' + esc(tr('Open')) + '</a></td></tr>';
            }).join('');
        });
        all('[data-copy]').forEach(function (b) {
            b.addEventListener('click', function () {
                var inp = b.closest('tr').querySelector('input');
                inp.select();
                (navigator.clipboard ? navigator.clipboard.writeText(inp.value) : Promise.reject()).then(function () { toast(tr('Copied')); },
                    function () { document.execCommand('copy'); toast(tr('Copied')); });
            });
        });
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

    /* casparcg.config: the answers go to the server, the file comes back as a download. */

    all('form.gfx-caspar').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var q = new URLSearchParams(new FormData(form));
            q.set('a', 'caspar');
            q.set('host', host);
            q.set('https', https ? '1' : '');
            window.location.href = C.api + '?' + q.toString();
        });
    });

    renderLinks();
    showSystem((window.location.hash || '').replace('#', ''));
})();
