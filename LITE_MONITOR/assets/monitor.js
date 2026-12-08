/*
 * Lite Monitor: the results screen (Results.php) and the field monitor
 * (FieldMonitor.php) of ISK Pro / Live, for every way of scoring.
 *
 * The markup, classes and behaviour follow the core's Api/ISK-NG/Results.js and
 * FieldMonitor.js, with the core's style sheet (isk.css): one controller row per
 * session, as the core lists them, each with its own distance and end, then one
 * table of blocks per session shown. Data come from action.php instead of the
 * core's Results-action.php, which reads the temporary table of ISK Pro.
 *
 * window.LMO holds the configuration written by the page: mode (results or
 * field), endpoints, the module's strings (L) and the core's (core).
 */
(function () {
    'use strict';

    var C = window.LMO || {};
    var L = C.L || {};
    var K = C.core || {};
    var FIELD = C.mode === 'field';

    var DEFAULTS = { refresh: 10, silent: 10, battery: 20, sound: false };
    var settings = loadSettings();
    // Not kept between visits: the page always opens on every target.
    var hideDone = false;
    var sel = loadSel();
    var data = null;
    var timer = null;
    var behindBefore = null;
    // The list of sessions is asked for on the first display, then about once a
    // minute and on Reload: it costs the server more than the rest.
    var listAge = 0;

    function t(key, a) {
        var s = L[key];
        if (s === undefined) return '[[' + key + ']]';
        if (a === undefined || a === null) return s;
        if (typeof a !== 'object') return s.split('{$a}').join(String(a));
        Object.keys(a).forEach(function (k) { s = s.split('{$a[' + k + ']}').join(String(a[k])); });
        return s;
    }

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function dur(sec) {
        if (sec === null || sec === undefined) return t('Never');
        if (sec < 60) return t('DurSec', Math.max(0, sec));
        var m = Math.floor(sec / 60);
        if (m < 60) return t('DurMin', m);
        var h = Math.floor(m / 60);
        m = m % 60;
        return t('DurHour', { h: h, m: (m < 10 ? '0' : '') + m });
    }

    function loadSettings() {
        var s = {};
        try { s = JSON.parse(localStorage.getItem('lmo.settings') || '{}') || {}; } catch (e) { s = {}; }
        Object.keys(DEFAULTS).forEach(function (k) { if (s[k] === undefined) s[k] = DEFAULTS[k]; });
        return s;
    }

    function saveSettings() {
        try { localStorage.setItem('lmo.settings', JSON.stringify(settings)); } catch (e) { /* private mode */ }
    }

    // Rows shown, with their distance and end: {key: {s: 1|0, d: distance, e: end}},
    // kept for the browser tab as the core's selectedGroups.
    function loadSel() {
        try { return JSON.parse(sessionStorage.getItem('lmo.sel') || 'null'); } catch (e) { return null; }
    }

    function saveSel() {
        try { sessionStorage.setItem('lmo.sel', JSON.stringify(sel)); } catch (e) { /* private mode */ }
    }

    function post(url, params, cb) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function () {
            var res = null;
            try { res = JSON.parse(xhr.responseText); } catch (e) { res = null; }
            cb(res);
        };
        xhr.onerror = function () { cb(null); };
        xhr.send(Object.keys(params).map(function (k) {
            return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
        }).join('&'));
    }

    function get(params, cb) {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', C.action + '?' + Object.keys(params).map(function (k) {
            return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]);
        }).join('&'), true);
        xhr.onload = function () {
            var res = null;
            try { res = JSON.parse(xhr.responseText); } catch (e) { res = null; }
            cb(res && res.error === 0 ? res : null);
        };
        xhr.onerror = function () { cb(null); };
        xhr.send(null);
    }

    function el(id) { return document.getElementById(id); }

    function setHtml(id, html) {
        var e = el(id);
        if (e) e.innerHTML = html;
    }

    /* ---------- refresh loop ---------- */

    function schedule() {
        clearTimeout(timer);
        timer = setTimeout(load, Math.max(5, settings.refresh || 10) * 1000);
    }

    function load(withList) {
        clearTimeout(timer);
        var want = {};
        Object.keys(sel || {}).forEach(function (k) { if (sel[k].s) want[k] = { d: sel[k].d || 0 }; });
        var params = { what: 'grids', sel: JSON.stringify(want) };
        var every = Math.max(1, Math.round(60 / Math.max(5, settings.refresh || 10)));
        if (withList || !data || listAge >= every) { params.list = 1; listAge = 0; } else listAge++;
        if (sel === null) params.auto = 1;
        post(C.action, params, function (res) {
            if (!res || res.error !== 0) {
                setHtml('lmo-updated', '<span class="lmo-err">' + esc(t('LoadError')) + '</span>');
            } else {
                if (!res.groups && data) { res.groups = data.groups; res.auto = data.auto; }
                if (sel === null) {
                    // First visit in this tab: show what is shooting now.
                    sel = {};
                    res.auto.forEach(function (k) { sel[k] = { s: 1, d: 0, e: 0 }; });
                    saveSel();
                }
                data = res;
                render();
                refreshDetail();
                setHtml('lmo-updated', esc(t('Updated', new Date().toLocaleTimeString(C.locale))));
            }
            schedule();
        });
    }

    /* ---------- blocks ---------- */

    function maxEnds(g) {
        var max = (g.sum && g.sum.maxEnds) || 0;
        (g.rows || []).forEach(function (r) {
            (r.archers || []).forEach(function (a) { max = Math.max(max, (a.st || '').length); });
        });
        return Math.max(1, max);
    }

    // End shown for a row: chosen by hand, the field end + 1 to start with.
    function getEnd(key, g) {
        var s = sel[key] || {};
        var max = maxEnds(g);
        var e = parseInt(s.e, 10) || 0;
        if (!e) e = Math.min(((g.sum && g.sum.field) || 0) + 1, (g.sum && g.sum.maxEnds) || max);
        return Math.max(1, Math.min(max, e));
    }

    function setEnd(key, e) {
        var g = data && data.grids[key];
        if (!g) return;
        sel[key].e = Math.max(1, Math.min(maxEnds(g), e));
        saveSel();
        render();
    }

    // Colour of a place on the end shown: Let-1 every arrow, Let-2 some, nothing
    // none, letBlack nobody (devicesRenderer() of the core).
    function letterColor(a, e) {
        if (!a.e) return 0;
        var st = (a.st || '').charAt(e - 1);
        return st === '2' ? 1 : (st === '1' ? 2 : 255);
    }

    function letterHtml(a, e) {
        var c = letterColor(a, e);
        return '<div class="devLetter let_' + esc(a.l) + (c ? ' Let-' + c : ' letBlack') + '">' + esc(a.l) + '</div>';
    }

    function deviceClass(d) {
        return d.seen !== null && d.seen <= settings.silent * 60 ? 'resConnected' : 'resDisconnected';
    }

    // [1, 2, 3, 5] -> "1–3, 5"
    function endRanges(list) {
        list = list.slice().sort(function (x, y) { return x - y; }).filter(function (v, k, l) { return !k || l[k - 1] !== v; });
        var out = [];
        for (var i = 0; i < list.length; i++) {
            var j = i;
            while (j + 1 < list.length && list[j + 1] === list[j] + 1) j++;
            out.push(list[i] + (j > i ? '–' + list[j] : ''));
            i = j;
        }
        return out.join(', ');
    }

    function blockState(r, e) {
        var present = r.archers.filter(function (a) { return a.e; });
        var later = {};
        var missing = {};
        var received = 0;
        var color = 0;
        present.forEach(function (a) {
            var st = a.st || '';
            color = Math.max(color, letterColor(a, e));
            if (st.charAt(e - 1) === '2') received++;
            for (var k = 0; k < st.length; k++) {
                var n = k + 1;
                if (n > e && st.charAt(k) !== '0') later[n] = true;
                if (n < e && st.charAt(k) !== '2') (missing[n] = missing[n] || []).push(a.l);
            }
        });
        // Ends still owed, every one named (in ranges): "1–5, 7".
        var miss = Object.keys(missing).map(Number);
        return {
            counted: present.length, received: received, color: color,
            later: Object.keys(later).map(Number), missing: miss,
            complete: present.length > 0 && received === present.length
        };
    }

    // Notes of a block: what the end shown does not say by itself. Each one is
    // a short value (end numbers, letters) and a label: on the block the value
    // alone, on one line so that the block keeps the core's size ("! 2"); in
    // the tooltip and the detail window "value : label" ("! 2 : No result").
    function notesList(g, r, e, info) {
        var notes = [];
        var icon = function (name) { return '<i class="fa fa-' + name + '"></i>'; };
        var add = function (cls, ico, v, label, why) { notes.push({ cls: cls, ico: ico ? icon(ico) : '', v: v, l: label, x: why || '' }); };
        if (r.lk && lockedKeys(g)[r.lk]) add('lmo-n-lock', 'lock', '', t('LockOn'));
        // Other ends listed as the core lists them.
        if (info.later.length) add('lmo-n-later', '', info.later.join(', '), t('LaterEnds'));
        if (info.missing.length) add('lmo-n-miss', 'circle-exclamation', endRanges(info.missing), t('MissingPrev'));
        var mods = (r.mod || []).filter(function (m) { return m.e < e; });
        if (mods.length) add('lmo-n-mod', 'pen', endRanges(mods.map(function (m) { return m.e; })), t('ModifiedPrev'), t('ModifiedTitle'));
        if (r.ow && r.ow.length) add('lmo-owtxt', 'triangle-exclamation', endRanges(r.ow.map(function (o) { return o.e; })), t('Overwritten'), t('OwTitle'));
        var locked = r.archers.filter(function (a) { return a.v; }).map(function (a) { return a.l; });
        if (locked.length) add('lmo-n-valid', 'lock', locked.join(' '), t('ValidatedLetters'));
        return notes;
    }

    function noteText(n) {
        return (n.v ? n.v + ' : ' : '') + n.l + (n.x ? ' — ' + n.x : '');
    }

    function notesHtml(notes) {
        return notes.map(function (n) {
            return '<span class="' + n.cls + '" title="' + esc(noteText(n)) + '">' + n.ico + esc(n.v) + '</span>';
        }).join(' ');
    }

    function notesTitle(notes) {
        return notes.map(noteText).join('\n');
    }

    // The same notes with their label, for the detail window.
    function notesFull(notes) {
        if (!notes.length) return '';
        return '<div class="lmo-info lmo-notes">' + notes.map(function (n) {
            return '<div class="' + n.cls + '"' + (n.x ? ' title="' + esc(n.x) + '"' : '') + '>' + n.ico
                + esc((n.v ? n.v + ' : ' : '') + n.l) + '</div>';
        }).join('') + '</div>';
    }

    function lockedKeys(g) {
        var out = {};
        (g.locks || []).forEach(function (k) { if (k.on) out[k.key] = true; });
        return out;
    }

    function phonesHtml(r) {
        return r.dev.map(function (d) {
            return '<i class="fa fa-mobile-screen fa-lg ' + deviceClass(d) + '" title="' + esc(d.code) + '"></i>';
        }).join('');
    }

    // One block, as Results.js (scoring desk) or FieldMonitor.js (field) draws it.
    function blockHtml(key, g, r, idx, e, info) {
        var cls = ['resTarget'];
        if (!FIELD) cls.push('lmo-target');
        if (r.dev.length) cls.push(r.dev.some(function (d) { return deviceClass(d) === 'resConnected'; }) ? 'resConnected' : 'resDisconnected');
        if (info.later.length) cls.push('Let-O');
        if (r.decided) cls.push('Let-F');
        var letters = r.archers.map(function (a) { return letterHtml(a, e); }).join('');
        var list = notesList(g, r, e, info);
        var notes = '<div class="notice" title="' + esc(notesTitle(list)) + '">' + (notesHtml(list) || '&nbsp;') + '</div>';
        var attr = ' data-g="' + esc(key) + '" data-k="' + idx + '"';
        if (FIELD) {
            return '<div class="' + cls.join(' ') + '"' + attr + '>'
                + '<div class="devHeaderSmall">' + esc(r.label) + '</div>'
                + '<div class="devBody">' + letters + '</div>' + notes + '</div>';
        }
        var qr = g.kind === 'Q' && data.canQr
            ? '<i class="fa fa-qrcode fa-lg mr-2" data-act="qr" title="' + esc(t('QrTitle')) + '"></i>' : '';
        return '<div class="' + cls.join(' ') + '"' + attr + '>'
            + '<div class="devHeader Let-' + (info.color || 255) + '">' + esc(r.label) + '</div>'
            + '<div class="devBody"><div class="targetInfoImg"><div class="deviceInfoImg">' + phonesHtml(r) + '</div>' + qr
            + '<i class="fa fa-circle-info fa-lg" title="' + esc(t('DetailTitle')) + '"></i></div>' + letters + '</div>'
            + '<div class="devFooter">' + notes + '</div></div>';
    }

    /* ---------- controller and tables ---------- */

    // Size of the blocks, kept per row as the core does, in seven even steps of
    // 10 % around 80 % (the core's steps, 50 to 150 %, are uneven and start
    // too large for these blocks). Step 0 is the default.
    var ZOOM_MIN = -3;
    var ZOOM_MAX = 3;

    function zoomOf(key) {
        var z = parseInt(sessionStorage.getItem('lmo.zoom.' + key), 10);
        return isNaN(z) ? 0 : Math.max(ZOOM_MIN, Math.min(ZOOM_MAX, z));
    }

    function zoomStyle(key) {
        return 'font-size:' + (80 + 10 * zoomOf(key)) + '%';
    }

    function setViewSize(key, up) {
        var z = Math.max(ZOOM_MIN, Math.min(ZOOM_MAX, zoomOf(key) + (up ? 1 : -1)));
        sessionStorage.setItem('lmo.zoom.' + key, String(z));
        var list = document.querySelector('.lmo-list[data-g="' + cssEsc(key) + '"]');
        if (list) list.setAttribute('style', zoomStyle(key));
    }

    function cssEsc(s) {
        return String(s).replace(/["\\]/g, '\\$&');
    }

    function fieldText(sum) {
        if (!sum || !sum.field) return t('FieldNone');
        var s = t('FieldEnd', { e: sum.field, n: sum.maxEnds });
        if (sum.reach !== null && sum.reach !== undefined) s += ' — ' + t('FieldSince', dur(sum.reach));
        return s;
    }

    function distSelect(gr, g) {
        var dists = gr.gDistances || [];
        if (!dists.length) return '';
        var cur = parseInt((sel[gr.gId] || {}).d, 10) || 0;
        var h = '';
        if (dists.length > 1) {
            h += '<option value="0">' + esc(t('Auto') + (g && g.dist && !cur ? ' (' + g.dist + ')' : '')) + '</option>';
        }
        dists.forEach(function (d) {
            h += '<option value="' + d.value + '"' + (String(d.value) === String(cur) || dists.length === 1 ? ' selected' : '') + '>' + esc(d.text) + '</option>';
        });
        return '<select class="' + (FIELD ? 'w-80' : 'w-100') + ' distanceSelector" data-act="dist">' + h + '</select>';
    }

    function lockCell(key, g) {
        var locks = (g && g.locks) || [];
        if (!locks.length) return '';
        var any = locks.some(function (k) { return k.on; });
        var h = any ? '<i class="fa fa-lock lmo-n-lock mr-2" title="' + esc(t('LockOn')) + '"></i>' : '';
        if (!data.canLock) return h + '<span class="lmo-note" title="' + esc(t('LockNoRight')) + '">' + esc(any ? t('LockOn') : t('LockOff')) + '</span>';
        return h + '<input class="w-80 iskButton" type="button" data-act="lock" data-want="' + (any ? '0' : '1') + '" value="'
            + esc(any ? t('Unlock') : t('Lock')) + '"' + (locks.length > 1 ? ' title="' + esc(t('LockSlot')) + '"' : '') + '>';
    }

    // End in progress: the least advanced end begun and still owing a result;
    // when no end is half done, the first one owing a result; the last one when
    // all is in. Matches over do not count.
    function currentEnd(g, max) {
        var begun = 0;
        var first = 0;
        for (var e = 1; e <= max; e++) {
            var got = 0;
            var owed = 0;
            (g.rows || []).forEach(function (r) {
                if (r.decided) return;
                (r.archers || []).forEach(function (a) {
                    if (!a.e) return;
                    var st = (a.st || '').charAt(e - 1);
                    if (st !== '2') owed++;
                    if (st === '1' || st === '2') got++;
                });
            });
            if (owed && got && !begun) begun = e;
            if (owed && !first) first = e;
        }
        return begun || first || max;
    }

    function render() {
        var groups = data.groups || [];
        var body = '';
        var tables = '';
        var behind = [];
        var live = {};
        groups.forEach(function (gr) {
            var key = gr.gId;
            var s = sel[key] = sel[key] || { s: 0, d: 0, e: 0 };
            var g = s.s ? data.grids[key] : null;
            var on = !!(s.s && g);
            var e = g ? getEnd(key, g) : 1;
            var max = g ? maxEnds(g) : 1;
            var cntS = 0;
            var cntT = 0;
            var blocks = '';
            if (g) {
                (g.rows || []).forEach(function (r, idx) {
                    r.archers = r.archers || [];
                    r.dev = r.dev || [];
                    var info = blockState(r, e);
                    if (!r.decided) { cntS += info.received; cntT += info.counted; }
                    if (r.st === 'late' || r.st === 'silent') behind.push(key + '|' + idx);
                    // The field monitor hides every target complete or over, as the core does;
                    // the scoring desk only when asked.
                    if ((FIELD || hideDone) && (info.complete || r.decided)) return;
                    blocks += blockHtml(key, g, r, idx, e, info);
                });
            }
            var all = cntT > 0 && cntS === cntT;
            var counter = '<div class="' + (all ? 'cntScoreComplete' : 'cntStillToScore') + '">' + cntS + ' / ' + cntT + '</div>';
            var cur = g ? currentEnd(g, max) : e;
            var jump = on && cur !== e
                ? '<input class="w-100 iskButton lmo-next" type="button" data-act="current" data-e="' + cur + '" value="' + esc(t('GoCurrent')) + '">' : '';
            live[key] = { cnt: on ? counter : '', jump: jump };
            var row = '<tr data-g="' + esc(key) + '">';
            if (FIELD) {
                row += '<th class="deviceGroupSmaller"><i class="fa-solid fa-down-left-and-up-right-to-center mr-3" data-act="zoom" data-up="0"></i>'
                    + esc(gr.gName) + '<i class="fa-solid fa-up-right-and-down-left-from-center ml-3" data-act="zoom" data-up="1"></i></th>';
            } else {
                row += '<th class="deviceGroup">' + esc(gr.gName) + '</th>';
            }
            row += '<td><input type="checkbox" class="groupSelector mr-2" data-act="show"' + (s.s ? ' checked' : '') + '>'
                + '<span class="sessionName">' + esc(gr.gSession) + '</span>'
                + (on && !FIELD ? '<div class="lmo-field">' + esc(fieldText(g.sum)) + '</div>' : '') + '</td>';
            row += '<td>' + (on ? distSelect(gr, g) : '') + '</td>';
            var endInput = '<input class="' + (FIELD ? 'w-40' : 'w-100') + ' endSelector" type="number" data-act="end" min="1" max="' + max + '" value="' + e + '">';
            if (FIELD) {
                row += '<td>' + (on ? '<div class="buttonBox">' + endInput
                    + '<input class="ml-3 w-20 iskButton iskButtonBigText" type="button" data-act="step" data-up="0" value="-">'
                    + '<input class="w-20 ml-3 iskButton iskButtonBigText" type="button" data-act="step" data-up="1" value="+"></div>' : '') + '</td>';
                row += '<td class="Center lmo-cnt">' + (on ? counter : '') + '</td>';
            } else {
                // The end in progress is offered when another one is shown, never taken.
                row += '<td>' + (on ? endInput + '<span class="lmo-jump">' + jump + '</span>' : '') + '</td>';
                row += '<td class="Center lmo-cnt">' + (on ? counter : '') + '</td>';
                row += '<td class="Center">' + (on ? '<input class="w-30 iskButton" type="button" data-act="zoom" data-up="0" value="-">'
                    + '<input class="w-30 iskButton" type="button" data-act="zoom" data-up="1" value="+">' : '') + '</td>';
                row += '<td class="Center">' + (on ? lockCell(key, g) : '') + '</td>';
            }
            body += row + '</tr>';
            if (on) {
                tables += '<table class="Tabella"><tr><th class="deviceGroup w-5">' + esc(gr.gName) + '</th>'
                    + '<td class="w-95 zoomClass lmo-list" style="' + zoomStyle(key) + '" data-g="' + esc(key) + '">'
                    + (blocks || '<p class="lmo-empty">' + esc((g.rows || []).length ? t('AllHidden') : t('NoRows')) + '</p>')
                    + '</td></tr></table>';
            }
        });
        // A refresh must not take an end or a distance away while it is typed in.
        var groupsBody = el('lmo-groups');
        var active = document.activeElement;
        var typing = groupsBody && active && groupsBody.contains(active) && (active.tagName === 'SELECT'
            || (active.tagName === 'INPUT' && active.type === 'number'));
        if (!typing) {
            setHtml('lmo-groups', body || '<tr><td colspan="9" class="lmo-empty">' + esc(t('NoData')) + '</td></tr>');
        } else {
            // While an end is typed in: only what follows from it, the counter and the jump.
            Object.keys(live).forEach(function (key) {
                var tr = groupsBody.querySelector('tr[data-g="' + cssEsc(key) + '"]');
                if (!tr) return;
                var c = tr.querySelector('.lmo-cnt');
                var j = tr.querySelector('.lmo-jump');
                if (c) c.innerHTML = live[key].cnt;
                if (j) j.innerHTML = live[key].jump;
            });
        }
        setHtml('lmo-containers', tables);
        if (!FIELD) {
            beepIfNewlyBehind(behind);
            renderDevices(data.devices || []);
        }
    }

    function beepIfNewlyBehind(list) {
        var now = {};
        var fresh = false;
        list.forEach(function (k) {
            now[k] = true;
            if (behindBefore && !behindBefore[k]) fresh = true;
        });
        // Never on the first display: only a target that falls behind while watched.
        if (fresh && settings.sound) beep();
        behindBefore = now;
    }

    function beep() {
        try {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            var ctx = new Ctx();
            var o = ctx.createOscillator();
            var g = ctx.createGain();
            o.frequency.value = 880;
            g.gain.value = 0.15;
            o.connect(g);
            g.connect(ctx.destination);
            o.start();
            o.stop(ctx.currentTime + 0.25);
        } catch (e) { /* no audio */ }
    }

    // Controller: one listener for every row, the rows being redrawn at each refresh.
    function onController(ev) {
        var target = ev.target;
        var act = target.getAttribute && target.getAttribute('data-act');
        var tr = target.closest ? target.closest('tr[data-g]') : null;
        if (!act || !tr) return;
        var key = tr.getAttribute('data-g');
        var s = sel[key] = sel[key] || { s: 0, d: 0, e: 0 };
        var g = data && data.grids[key];
        if (ev.type === 'change') {
            if (act === 'show') { s.s = target.checked ? 1 : 0; saveSel(); behindBefore = null; load(); }
            if (act === 'dist') { s.d = parseInt(target.value, 10) || 0; s.e = 0; saveSel(); load(); }
            if (act === 'end') setEnd(key, parseInt(target.value, 10) || 1);
            return;
        }
        if (act === 'step' && g) setEnd(key, getEnd(key, g) + (target.getAttribute('data-up') === '1' ? 1 : -1));
        if (act === 'current' && g) setEnd(key, parseInt(target.getAttribute('data-e'), 10) || 1);
        if (act === 'zoom') setViewSize(key, target.getAttribute('data-up') === '1');
        if (act === 'lock' && g) {
            setLocks(g.locks.map(function (k) { return k.key; }), target.getAttribute('data-want') === '1', target);
        }
    }

    /*
     * Locking a whole session uses the core's own switch (Api/ISK-NG/
     * Sessions-Toggle.php, the screen "Manage locked sessions" of ISK Lite): a
     * phone sending arrows for a locked session is turned down and keeps them;
     * once unlocked, its next sending brings them in. The switch inverts the
     * state, so the state is read again just before, and only the keys not yet
     * in the wanted state are sent.
     */
    function setLocks(keys, want, btn) {
        var go = function () {
            if (btn) btn.disabled = true;
            get({ what: 'locks' }, function (res) {
                if (!res) { window.alert(t('LockFailed')); load(); return; }
                var now = {};
                res.locked.forEach(function (k) { now[k] = true; });
                var todo = keys.filter(function (k) { return !!now[k] !== want; });
                var failed = false;
                (function next(i) {
                    if (i >= todo.length) {
                        if (failed) window.alert(t('LockFailed'));
                        load();
                        return;
                    }
                    post(C.lock, { key: todo[i] }, function (r) {
                        if (!r || r.error || !r.status || (r.status[todo[i]] === 1) !== want) failed = true;
                        next(i + 1);
                    });
                })(0);
            });
        };
        if (!want) { go(); return; }
        ask(t('LockTitle'), esc(t('LockConfirm')), go);
    }

    /* ---------- core dialogs ---------- */

    // Confirmation in the core's dialog (as truncateGroupData() of Results.js),
    // a plain confirm() without jQuery.
    function ask(title, html, onYes) {
        if (window.jQuery && window.jQuery.confirm) {
            window.jQuery.confirm({
                title: title, content: html, boxWidth: '50%', useBootstrap: false, type: 'red',
                escapeKey: true, backgroundDismiss: true,
                buttons: {
                    cancel: { text: K.cancel, btnClass: 'btn-blue' },
                    ok: { text: K.confirm, btnClass: 'btn-red', action: function () { onYes(); } }
                }
            });
            return;
        }
        var tmp = document.createElement('div');
        tmp.innerHTML = html;
        if (window.confirm(title + '\n\n' + (tmp.textContent || ''))) onYes();
    }

    /* ---------- detail window ---------- */

    /*
     * Opened by a click on a block, as the detail window of Results.js: the block
     * in large with the devices of the target, one row per archer with the arrows
     * of the end shown. Qualification: arrows can be corrected (through the core's
     * Qualification/UpdateArrow.php) and the scorecards locked, which validates
     * them. Matches: read only, and never validated from here (that would decide
     * them). A click outside closes the window, unless arrows were changed and not
     * saved: then the closing is asked first.
     */
    var dialog = null;
    var editing = null;
    var actions = {};

    // Buttons of the window, found by one listener on the page: the core's
    // dialog inserts its content when it is ready, not when it is asked.
    document.addEventListener('click', function (ev) {
        var b = ev.target.closest ? ev.target.closest('#lmo-detail [data-act]') : null;
        if (b && actions[b.getAttribute('data-act')]) actions[b.getAttribute('data-act')](b, el('lmo-detail'));
    });
    document.addEventListener('change', function (ev) {
        var s = ev.target.closest ? ev.target.closest('#lmo-detail select.lmo-arrow') : null;
        if (s && actions.arrow) actions.arrow(s, el('lmo-detail'));
    });

    function closeDetail() {
        var d = dialog;
        dialog = null;
        editing = null;
        if (d && d.close) d.close();
    }

    function isDirty() {
        return !!editing && editing.archers.some(function (a) {
            return a.cur && a.cur.some(function (v, i) { return v !== a.arrows[i]; });
        });
    }

    // Closing asked by the window itself (outside click, Escape, Close).
    function tryClose() {
        if (!isDirty()) { closeDetail(); return true; }
        ask(t('UnsavedTitle'), esc(t('UnsavedText')), closeDetail);
        return false;
    }

    function showDialog(html, acts) {
        actions = acts;
        var content = '<div id="lmo-detail">' + html + '</div>';
        if (dialog && dialog.setContent) { dialog.setContent(content); return; }
        if (window.jQuery && window.jQuery.confirm) {
            dialog = window.jQuery.confirm({
                columnClass: 'detailbox', title: '', content: content,
                escapeKey: 'cancel', backgroundDismiss: 'cancel',
                buttons: { cancel: { isHidden: true, action: function () { return tryClose(); } } },
                onDestroy: function () { if (dialog === this) { dialog = null; editing = null; } }
            });
            return;
        }
        var m = document.createElement('div');
        m.id = 'lmo-modal';
        m.className = 'lmo-modal';
        m.innerHTML = '<div class="lmo-modal-box detailbox">' + content + '</div>';
        document.body.appendChild(m);
        m.addEventListener('click', function (ev) { if (ev.target === m) tryClose(); });
        dialog = {
            close: function () { if (m.parentNode) m.parentNode.removeChild(m); },
            setContent: function (h) { m.firstChild.innerHTML = h; }
        };
    }

    function detailFrame(cls, header, body, footer) {
        return '<table style="width:100%"><tr><td><div class="' + cls + '" style="margin:auto;display:block;">'
            + '<div class="devHeader">' + header + '</div>'
            + '<div class="devBody">' + body + '</div>'
            + '<div class="devFooter" style="padding:0.25em; font-size:1em">' + footer + '</div>'
            + '</div></td></tr></table>';
    }

    function devicesHtml(list) {
        return list.map(function (d) {
            return '<div class="deviceInfo"><i class="fa fa-mobile-screen fa-lg ' + deviceClass(d) + '"></i>' + esc(d.code)
                + (d.bat ? ' · ' + Math.abs(d.bat) + '%' : '') + ' · ' + esc(dur(d.seen)) + '</div>';
        }).join('');
    }

    function blockClass(key, idx) {
        var b = document.querySelector('.lmo-target[data-g="' + cssEsc(key) + '"][data-k="' + idx + '"]');
        return b ? b.className.replace('lmo-target', '').trim() : 'resTarget';
    }

    // QR code of a target for the session and the distance shown, as the core
    // prints it for ISK Lite: the phone scans it from the screen. Over the
    // detail window when opened from there; a click anywhere else closes it.
    var qrCache = {};

    function openQr(ses, dist, target) {
        var k = ses + '|' + dist + '|' + target;
        if (qrCache[k]) { showQr(qrCache[k]); return; }
        get({ what: 'qr', ses: ses, dist: dist, target: target }, function (res) {
            if (!res) { window.alert(t('LoadError')); return; }
            qrCache[k] = res;
            showQr(res);
        });
    }

    function showQr(q) {
        var content = '<div class="lmo-qr">' + q.svg + '</div>';
        if (window.jQuery && window.jQuery.dialog) {
            window.jQuery.dialog({ title: esc(q.label), content: content, columnClass: 'lmo-qrbox', backgroundDismiss: true });
            return;
        }
        var m = document.createElement('div');
        m.className = 'lmo-modal';
        m.innerHTML = '<div class="lmo-modal-box lmo-qrbox"><div class="lmo-qr-title">' + esc(q.label) + '</div>' + content + '</div>';
        document.body.appendChild(m);
        m.addEventListener('click', function () { if (m.parentNode) m.parentNode.removeChild(m); });
    }

    function openDetail(key, idx) {
        var g = data && data.grids[key];
        var r = g && (g.rows || [])[idx];
        if (!r) return;
        var e = getEnd(key, g);
        if (g.kind === 'Q') {
            get({ what: 'end', ses: g.ses, dist: g.dist, target: r.t, end: e }, function (res) {
                if (!res) { window.alert(t('LoadError')); return; }
                res.archers.forEach(function (a) { a.cur = a.arrows.slice(); a.got = []; });
                editing = res;
                editing.key = key;
                editing.idx = idx;
                renderQualDetail();
            });
        } else {
            renderMatchDetail(key, r, idx, e);
        }
    }

    function renderMatchDetail(key, r, idx, e) {
        var rows = r.archers.map(function (a) {
            var arr = (a.arr || [])[e - 1] || [];
            return '<div class="detailRow">' + letterHtml(a, e)
                + '<div class="detailName mr-1">' + esc(a.n) + '</div>'
                + arr.map(function (v) { return '<div class="detailLetter' + (v === '' ? '' : ' Let-1') + '">' + (v === '' ? '&nbsp;' : esc(v)) + '</div>'; }).join('')
                + '<div class="detailLetter lmo-total">' + esc(String(a.score)) + '</div></div>';
        }).join('');
        var head = esc(r.label) + '<div class="lmo-detail-sub">' + esc((r.evName || r.ev) + ' — ' + r.phase)
            + (e > r.ends ? ' — ' + esc(t('SoEnd', e - r.ends)) : '') + '</div>' + devicesHtml(r.dev);
        var notes = notesFull(notesList(data.grids[key], r, e, blockState(r, e)));
        showDialog(detailFrame(blockClass(key, idx), head, '<p class="lmo-info">' + esc(t('MatchReadOnly')) + '</p>' + notes + rows,
            '<div class="Button ButtonClose" data-act="close">' + esc(K.close) + '</div>'), { close: tryClose });
    }

    // Colour of an arrow: received (blue), corrected here and kept (green
    // edges), correction since replaced by the device (red edges), arrived
    // while the window is open (yellow, as the arrows waiting in ISK Live, but
    // already recorded), changed in this window and not saved yet (orange).
    // Classes of isk.css.
    function arrowClass(a, i) {
        if (a.cur[i] !== a.arrows[i]) return 'Let-O';
        if (a.got[i]) return 'Let-3';
        if (a.cur[i] === '') return '';
        return 'Let-1' + (a.replaced ? ' Bot-9' : (a.edit ? ' Bot-4' : ''));
    }

    function legendHtml() {
        return '<div class="lmo-legend">' + [['Let-1', 'ArrowReceived'], ['Let-1 Bot-4', 'ArrowCorrected'],
            ['Let-1 Bot-9', 'ArrowReplaced'], ['Let-3', 'ArrowArrived'], ['Let-O', 'ArrowPending']].map(function (x) {
            return '<span><span class="lmo-swatch ' + x[0] + '"></span>' + esc(t(x[1])) + '</span>';
        }).join('') + '</div>';
    }

    // The phone would replace a correction only on a scorecard it may still send:
    // not when the session is locked, nor when the scorecard is locked (saving
    // locks again the scorecards that were).
    function phoneWarn(d) {
        return d.devices.length > 0 && !d.locked && d.archers.some(function (a) {
            return !a.valid && a.cur.some(function (v, i) { return v !== a.arrows[i]; });
        });
    }

    function arrowTitle(a, i) {
        if (!a.got[i] || a.cur[i] === a.arrows[i]) return a.got[i] ? ' title="' + esc(t('ArrowArrived')) + '"' : '';
        return ' title="' + esc(t('ArrowArrivedOver', a.arrows[i] === '' ? '—' : a.arrows[i])) + '"';
    }

    // While the window is open, the arrows that arrive are recorded by the core
    // as usual; the window takes them in at each refresh and shows them in
    // yellow, so that nobody types over a value without seeing it. A cell
    // changed by hand keeps its value (its tooltip gives the one received).
    function refreshDetail() {
        var d = editing;
        if (!d || d.saving) return;
        // An answer read before one of our own writes would bring back the old state.
        var writes = d.writes || 0;
        get({ what: 'end', ses: d.ses, dist: d.dist, target: d.target, end: d.end }, function (res) {
            if (!res || editing !== d || d.saving || (d.writes || 0) !== writes) return;
            var changed = false;
            var byId = {};
            d.archers.forEach(function (a) { byId[a.id] = a; });
            res.archers.forEach(function (na) {
                var a = byId[na.id];
                if (!a) return;
                na.arrows.forEach(function (v, i) {
                    if (v === a.arrows[i]) return;
                    if (a.cur[i] === a.arrows[i]) a.cur[i] = v;
                    a.arrows[i] = v;
                    a.got[i] = true;
                    changed = true;
                });
                ['total', 'valid', 'edit', 'replaced', 'irm'].forEach(function (k) {
                    if (String(na[k] || '') !== String(a[k] || '')) { a[k] = na[k]; changed = true; }
                });
            });
            if (res.locked !== d.locked || JSON.stringify(res.devices) !== JSON.stringify(d.devices)) changed = true;
            d.locked = res.locked;
            d.devices = res.devices;
            if (!changed && !d.stale) return;
            // Not under the hand of someone choosing a value: at the next change instead.
            var focus = document.activeElement;
            if (focus && focus.closest && focus.closest('#lmo-detail select')) { d.stale = true; return; }
            renderQualDetail();
        });
    }

    function renderQualDetail() {
        editing.stale = false;
        var d = editing;
        var r = data.grids[d.key].rows[d.idx];
        var warn = [];
        if (d.locked) warn.push('<p class="lmo-info">' + esc(t('InfoLocked')) + '</p>');
        if (d.archers.some(function (a) { return a.valid; })) warn.push('<p class="lmo-info">' + esc(t('InfoValidated')) + '</p>');
        if (!d.canEdit) warn.push('<p class="lmo-info">' + esc(t('EditNoRight')) + '</p>');
        warn.push(notesFull(notesList(data.grids[d.key], r, d.end, blockState(r, d.end))));
        var rows = d.archers.map(function (a, ai) {
            var place = r.archers.filter(function (x) { return x.l === a.l; })[0] || { l: a.l, e: a.irm ? 0 : 1, st: '' };
            var h = '<div class="detailRow' + (a.irm ? ' lmo-irmrow' : '') + '">' + letterHtml(place, d.end)
                + '<div class="detailName mr-1">' + esc(a.n) + '<br><small>' + esc(a.c)
                + (a.edit ? ' — ' + esc(t('EditedAt', a.edit)) : '')
                + (a.replaced ? ' — <span class="lmo-owtxt">' + esc(t('EditReplaced')) + '</span>' : '') + '</small></div>';
            a.cur.forEach(function (v, i) {
                var opts = '<option value=""></option>' + a.values.map(function (x) {
                    return '<option' + (String(x) === v ? ' selected' : '') + '>' + esc(x) + '</option>';
                }).join('');
                // A value not on the face (other face, old entry) stays selectable as it is.
                if (v !== '' && a.values.indexOf(v) < 0) opts += '<option selected>' + esc(v) + '</option>';
                h += '<div class="detailLetter ' + arrowClass(a, i) + '"' + arrowTitle(a, i) + '><select class="lmo-arrow" data-a="' + ai + '" data-i="' + i + '"'
                    + (d.canEdit ? '' : ' disabled') + '>' + opts + '</select></div>';
            });
            h += '<div class="detailLetter lmo-total">' + a.total + '</div>';
            if (d.canEdit && !a.irm) {
                h += '<div class="Button lmo-valid' + (a.valid ? ' lmo-valid-on' : '') + '" data-act="valid" data-a="' + ai + '">'
                    + (a.valid ? '<i class="fa fa-lock mr-1"></i>' + esc(t('Unlock')) : esc(t('Lock'))) + '</div>';
            }
            return h + '</div>';
        }).join('');
        var head = esc(d.label || r.label) + devicesHtml(r.dev);
        var foot = '<span id="lmo-edit-msg"></span>';
        // Said only once something is changed: before, there is nothing the phone could replace.
        if (d.devices.length) {
            foot = '<p class="lmo-warn" id="lmo-phone-warn"' + (phoneWarn(d) ? '' : ' style="display:none"') + '>'
                + esc(t('WarnPhone', { code: d.devices.map(function (x) { return x.code; }).join(', ') })) + '</p>' + foot;
        }
        if (d.canEdit) {
            var allValid = d.archers.filter(function (a) { return !a.irm; }).every(function (a) { return a.valid; });
            foot += '<div class="Button" data-act="save" id="lmo-save"' + (isDirty() ? '' : ' style="display:none"') + '>' + esc(t('EditSave')) + '</div>'
                + '<div class="Button" data-act="target" data-want="' + (allValid ? '0' : '1') + '">'
                + esc(allValid ? t('UnlockTarget') : t('LockTarget')) + '</div>';
        }
        if (data.canQr) foot += '<div class="Button" data-act="qr" title="' + esc(t('QrTitle')) + '"><i class="fa fa-qrcode mr-1"></i>' + esc(t('QrButton')) + '</div>';
        foot += '<div class="Button ButtonClose" data-act="close">' + esc(K.close) + '</div>';
        var grid = data.grids[d.key];
        showDialog(detailFrame(blockClass(d.key, d.idx), head, warn.join('') + rows + legendHtml(), foot), {
            close: tryClose,
            qr: function () { openQr(grid.ses, grid.dist, r.t); },
            arrow: function (s, root) {
                var a = d.archers[parseInt(s.getAttribute('data-a'), 10)];
                var i = parseInt(s.getAttribute('data-i'), 10);
                a.cur[i] = s.value;
                if (d.stale) { renderQualDetail(); return; }
                s.parentNode.className = 'detailLetter ' + arrowClass(a, i);
                var save = root.querySelector('#lmo-save');
                if (save) save.style.display = isDirty() ? '' : 'none';
                var pw = root.querySelector('#lmo-phone-warn');
                if (pw) pw.style.display = phoneWarn(d) ? '' : 'none';
            },
            save: function (b, root) { saveEditor(root); },
            target: function (b) {
                askLock(d.archers.filter(function (a) { return !a.irm; }), b.getAttribute('data-want') === '1');
            },
            valid: function (b) {
                var a = d.archers[parseInt(b.getAttribute('data-a'), 10)];
                askLock([a], !a.valid);
            }
        });
    }

    // Locking a scorecard validates it, as reading its barcode does: said
    // before it is done, with what follows for the check of the scorecards.
    function askLock(list, on) {
        var d = editing;
        if (!list.length) return;
        var who = list.length === 1 ? list[0].n : t('TheTarget', d.label || '');
        var args = { who: who, d: d.dist, menu: K.barcode };
        ask(on ? t(list.length === 1 ? 'LockSheetTitle' : 'LockTargetTitle') : t(list.length === 1 ? 'UnlockSheetTitle' : 'UnlockTargetTitle'),
            esc(t(on ? 'LockSheetText' : 'UnlockSheetText', args)), function () { setValid(list, on); });
    }

    // Validate or unvalidate scorecards: the core then refuses any sending of
    // the phone for that distance, until unvalidated (or an arrow is changed).
    function setValid(list, on, cb) {
        var d = editing;
        if (!list.length) { if (cb) cb(true); return; }
        d.writes = (d.writes || 0) + 1;
        post(C.action, { what: 'valid', ids: list.map(function (a) { return a.id; }).join(','), dist: d.dist, on: on ? 1 : 0 }, function (res) {
            if (!res || res.error) {
                if (cb) cb(false); else window.alert(t('EditFailed'));
                return;
            }
            d.archers.forEach(function (a) { if (res.state[a.id] !== undefined) a.valid = res.state[a.id]; });
            load();
            if (cb) cb(true); else if (editing === d) renderQualDetail();
        });
    }

    function saveEditor(root) {
        var d = editing;
        var changes = [];
        d.archers.forEach(function (a) {
            a.cur.forEach(function (v, i) { if (v !== a.arrows[i]) changes.push({ a: a, i: i, v: v }); });
        });
        var msg = root.querySelector('#lmo-edit-msg');
        if (!changes.length) return;
        msg.textContent = t('EditSaving');
        d.saving = true;
        d.writes = (d.writes || 0) + 1;
        var touched = {};
        var failed = false;
        // A correction drops the validation of the scorecard (core): the archers
        // locked before are locked again once the arrows are written.
        var wasValid = d.archers.filter(function (a) { return a.valid; });
        // One arrow per call to the core's own scoring endpoint, as its scoring
        // screen does; the rankings are recalculated with the last arrow only.
        (function next(k) {
            if (k >= changes.length) return remember(Object.keys(touched));
            var c = changes[k];
            post(C.score, {
                Id: c.a.id, Dist: d.dist, Index: d.base + c.i, Point: c.v,
                NoRecalc: k < changes.length - 1 ? 1 : ''
            }, function (res) {
                if (!res || res.error) failed = true;
                else { touched[c.a.id] = true; c.a.arrows[c.i] = c.v; }
                next(k + 1);
            });
        })(0);

        function remember(ids) {
            (function rec(k) {
                if (k >= ids.length) {
                    var again = wasValid.filter(function (a) { return touched[a.id]; });
                    setValid(again, true, function (ok) {
                        d.saving = false;
                        if (failed || !ok) msg.textContent = t('EditFailed');
                        else closeDetail();
                        load();
                    });
                    return;
                }
                post(C.action, { what: 'edited', entry: ids[k], dist: d.dist, end: d.end }, function () { rec(k + 1); });
            })(0);
        }
    }

    /* ---------- devices ---------- */

    function deviceAlert(d) {
        var out = [];
        if (d.seen !== null && d.seen > settings.silent * 60) out.push(t('DevSilent'));
        if (d.bat > 0 && d.bat < settings.battery) out.push(t('DevLow'));
        return out;
    }

    function deviceWhere(d) {
        if (d.kind === 'Q') return t('DevQ', { s: d.ses, t: d.tgt });
        if (d.kind === 'M' && !d.slot) return t('DevMNoSlot', d.tgt);
        if (d.kind === 'M') return t('DevM', { slot: d.slot.replace('|', ' ').substring(0, 16), t: d.tgt });
        return d.tgt ? t('DevTarget', d.tgt) : t('DevUnassigned');
    }

    function renderDevices(list) {
        if (!list.length) {
            setHtml('lmo-devices', '<p class="lmo-empty">' + esc(t('DevNone')) + '</p>');
            return;
        }
        var h = '<table class="Tabella lmo-table"><tr>'
            + ['DevCode', 'DevApp', 'DevVersion', 'DevWhere', 'DevBattery', 'DevSeen', 'DevConf', 'ColState'].map(function (k) {
                return '<th class="Title">' + esc(t(k)) + '</th>';
            }).join('') + '</tr>';
        list.forEach(function (d) {
            var alerts = deviceAlert(d);
            h += '<tr class="' + (alerts.length ? 'lmo-st-late' : '') + '">'
                + '<td class="lmo-tgt">' + esc(d.code) + '</td>'
                + '<td>' + esc(d.app) + '</td>'
                + '<td>' + esc(d.ver) + '</td>'
                + '<td>' + esc(deviceWhere(d)) + '</td>'
                + '<td>' + (d.bat ? Math.abs(d.bat) + '%' + (d.bat < 0 ? ' ' + esc(t('DevCharging')) : '') : esc(t('Never'))) + '</td>'
                + '<td>' + esc(d.seen === null ? t('Never') : t('Ago', dur(d.seen))) + '</td>'
                + '<td>' + esc(d.conf ? t('DevConfOk') : t('DevConfUnknown')) + '</td>'
                + '<td>' + esc(alerts.join(', ')) + '</td></tr>';
        });
        setHtml('lmo-devices', h + '</table>');
    }

    /* ---------- start ---------- */

    function bindSettings() {
        var map = { 'lmo-refresh': 'refresh', 'lmo-silent': 'silent', 'lmo-battery': 'battery' };
        Object.keys(map).forEach(function (id) {
            var e = el(id);
            if (!e) return;
            e.value = settings[map[id]];
            e.addEventListener('change', function () {
                var v = parseInt(e.value, 10);
                if (!isNaN(v)) { settings[map[id]] = v; saveSettings(); }
            });
        });
        var hide = el('lmo-hide');
        if (hide) {
            hide.checked = false;
            hide.addEventListener('change', function () { hideDone = hide.checked; if (data) render(); });
        }
        var snd = el('lmo-sound');
        if (snd) {
            snd.checked = !!settings.sound;
            snd.addEventListener('change', function () { settings.sound = snd.checked; saveSettings(); if (snd.checked) beep(); });
        }
    }

    function start() {
        var groupsBody = el('lmo-groups');
        if (!groupsBody) return;
        groupsBody.addEventListener('click', onController);
        groupsBody.addEventListener('change', onController);
        if (!FIELD) {
            bindSettings();
            el('lmo-containers').addEventListener('click', function (ev) {
                var b = ev.target.closest ? ev.target.closest('.lmo-target') : null;
                if (!b) return;
                var key = b.getAttribute('data-g');
                var idx = parseInt(b.getAttribute('data-k'), 10);
                var g = data && data.grids[key];
                if (ev.target.closest('[data-act="qr"]') && g && g.rows[idx]) openQr(g.ses, g.dist, g.rows[idx].t);
                else openDetail(key, idx);
            });
        }
        load();
    }

    // The core template loads page scripts in <head>, before the frame exists.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
