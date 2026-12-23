/* International TXT: counts of the list, progress of the download, choices of the check page. */
(function () {
    'use strict';
    function $(id) { return document.getElementById(id); }
    function t(k, a) { return String(TXI.t[k] || k).replace('{$a}', a === undefined ? '' : a); }
    function call(params, post) {
        var body = new URLSearchParams(params);
        return fetch(TXI.url + 'api.php' + (post ? '' : '?' + body), post ? { method: 'POST', body: body } : {})
            .then(function (r) { return r.json(); });
    }

    // Step 1: French archers of each competition, a few at a time; competitions without any are hidden,
    // unless the box is ticked.
    var rows = Array.prototype.slice.call(document.querySelectorAll('.txi-comp'));
    function show() {
        var f = $('txi-filter').value.toLowerCase(), all = $('txi-all').checked, seen = 0;
        rows.forEach(function (r) {
            var on = (all || r.dataset.none !== '1') && r.textContent.toLowerCase().indexOf(f) >= 0;
            r.hidden = !on;
            if (on) seen++;
        });
        $('txi-empty').hidden = seen > 0;
    }
    function count(queue, failed) {
        $('txi-progress').textContent = queue.length ? t('Counting', queue.length) : (failed ? t('CountFailed', failed) : '');
        if (!queue.length) return;
        var part = queue.slice(0, 8);
        call({ what: 'french', ids: part.map(function (r) { return r.dataset.id + ':' + r.dataset.end; }).join(',') }).then(function (j) {
            part.forEach(function (r) {
                var n = j.error ? null : j.french[r.dataset.id];
                if (n === null || n === undefined) { failed++; n = '?'; }
                r.querySelector('.txi-count').textContent = n;
                if (n === 0) r.dataset.none = '1';
            });
        }, function () { failed += part.length; }).then(function () {
            show();
            count(queue.slice(8), failed);
        });
    }
    if (rows.length) {
        $('txi-filter').addEventListener('input', show);
        $('txi-all').addEventListener('change', show);
        $('txi-filter').form.addEventListener('submit', function (e) { e.preventDefault(); });
        count(rows, 0);
    }

    // Download of a competition.
    var load = $('txi-load');
    if (load) {
        var fail = function (msg) {
            $('txi-load-text').textContent = msg || t('LoadError');
            $('txi-load-text').className = 'txi-warn';
            $('txi-load-bar').hidden = true;
            $('txi-load-back').hidden = false;
        };
        var step = function (j) {
            if (j.error) return fail(j.msg);
            if (j.name) $('txi-load-name').textContent = j.name;
            $('txi-load-text').textContent = t('LoadArchers', (j.total - j.left) + ' / ' + j.total);
            $('txi-load-bar').value = Math.round(100 * (j.total - j.left) / j.total);
            if (!j.left) { location.replace(TXI.url + 'check.php?comp=' + load.dataset.comp); return; }
            return call({ what: 'details', comp: load.dataset.comp }, true).then(step);
        };
        call({ what: 'load', comp: load.dataset.comp, fresh: load.dataset.fresh || '' }, true).then(step).catch(function () { fail(); });
    }

    // Step 2: typing a licence ticks its choice; only what changed is sent (hundreds of archers).
    var check = $('txi-check');
    if (check) {
        check.querySelectorAll('.txi-other').forEach(function (i) {
            i.addEventListener('input', function () { i.closest('label').querySelector('input[type=radio]').checked = true; });
        });
        check.addEventListener('submit', function () {
            check.querySelectorAll('input[data-was]').forEach(function (i) { i.disabled = i.value.trim() === i.dataset.was; });
            check.querySelectorAll('.txi-other').forEach(function (i) { i.disabled = !i.closest('label').querySelector('input[type=radio]').checked; });
            check.querySelector('input[type=submit]').disabled = true;
        });
    }

    var lic = $('txi-lic');
    if (lic) lic.addEventListener('submit', function () { $('txi-lic-wait').textContent = t('LicWait'); });
})();
