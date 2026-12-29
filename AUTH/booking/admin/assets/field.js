/* Field constraints — distance range per target + faces allowed.
   Scope: #bkfield. No dependency. Texts come from the page (window.BKF.t).

   The scale is NOT metric: it lists the distances the competition really uses, evenly spaced.
   A target sits at one of these distances, never between two — hence the systematic snapping. */
(function () {
    'use strict';

    var B = window.BKF;
    if (!B || !document.getElementById('bkf-grid')) return;
    /** Text of the page (window.BKF.t), {$a} replaced by a. */
    function T(k, a) { var x = (B.t && B.t[k]) || k; return a === undefined ? x : String(x).split('{$a}').join(a); }

    var grid  = document.getElementById('bkf-grid');
    var axis  = document.getElementById('bkf-axis');
    var tools = document.getElementById('bkf-tools');
    // Two bars tell what was saved: the one of the whole departure, on top, and the one of the targets.
    var state = tools.querySelector('.bkf-state');
    var count = document.getElementById('bkf-count');
    var size  = document.getElementById('bkf-size');

    var caps  = B.caps || {};
    var STEPS = (B.steps || []).slice().sort(function (a, b) { return a - b; });
    var sel   = {};
    var H     = 120;

    // One colour per face (lib/caps.php bk_caps_faces), shared by the palette and the tags.
    var faceOf = {};
    B.faces.forEach(function (f) { faceOf[f.id] = f; });

    // Without a distance in metres (field course: TdDist = 0), the range makes no sense. The
    // editor is kept for the faces anyway — a dummy step is enough for the rendering, and the
    // page says so explicitly.
    var SANS_DIST = !STEPS.length;
    if (SANS_DIST) { STEPS = [0]; H = 0; }
    // One distance only: no range to choose, so no box — the axis is one line, level with the
    // numbers of the targets.
    var BOX = STEPS.length > 1;
    if (!BOX && !SANS_DIST) H = 16;

    /* ---------- discrete scale ---------- */

    function yOfIdx(i) {
        if (STEPS.length === 1) return Math.round(H / 2);
        return Math.round((1 - i / (STEPS.length - 1)) * H);
    }
    function yOf(m) {
        var i = STEPS.indexOf(m);
        return i < 0 ? yOfIdx(idxNear(m)) : yOfIdx(i);
    }
    /** Index of the declared distance closest to a value in metres. */
    function idxNear(m) {
        var best = 0, d = Infinity;
        STEPS.forEach(function (s, i) {
            var x = Math.abs(s - m);
            if (x < d) { d = x; best = i; }
        });
        return best;
    }
    /** Vertical position → declared distance (snapping). */
    function mOfY(y) {
        if (STEPS.length === 1) return STEPS[0];
        var r = 1 - Math.max(0, Math.min(1, y / H));
        return STEPS[Math.round(r * (STEPS.length - 1))];
    }

    function capOf(t) {
        var c = caps[t] || caps[String(t)];
        return {
            min: (c && +c.min) || 0, max: (c && +c.max) || 0, f: (c && c.f) || []
        };
    }
    function vide(c) { return !c.min && !c.max && !c.f.length; }

    /** Values shown: a target not set shows the full range, greyed. Without it there would be
        nothing to grab on a blank target — it could never be set by dragging. */
    function vue(c) {
        return {
            min: c.min || STEPS[0],
            max: c.max || STEPS[STEPS.length - 1],
            pose: !!(c.min || c.max)
        };
    }

    /* ---------- rendering ---------- */

    function renderAxis() {
        axis.innerHTML = '';
        axis.style.height = H + 'px';
        if (SANS_DIST) { axis.style.display = 'none'; return; }
        STEPS.forEach(function (m, i) {
            var g = document.createElement('div');
            g.className = 'bkf-gline';
            g.style.top = yOfIdx(i) + 'px';
            g.innerHTML = '<span>' + m + ' m</span>';
            axis.appendChild(g);
        });
    }

    function render() {
        var frag = document.createDocumentFragment();
        B.targets.forEach(function (t) {
            var c = capOf(t), v = vue(c), libre = vide(c);

            var card = document.createElement('div');
            card.className = 'bkf-target' + (libre ? ' bkf-target-free' : '') + (sel[t] ? ' bkf-sel' : '');
            card.setAttribute('data-t', t);

            if (BOX) {
                var box = document.createElement('div');
                box.className = 'bkf-box' + (v.pose ? '' : ' bkf-box-off');
                box.style.height = H + 'px';

                var yh = yOf(v.max), yl = yOf(v.min);
                var range = document.createElement('div');
                range.className = 'bkf-range';
                range.style.top = yh + 'px';
                range.style.height = Math.max(4, yl - yh) + 'px';
                box.appendChild(range);

                box.appendChild(handle('max', yOf(v.max), v.max));
                box.appendChild(handle('min', yOf(v.min), v.min));

                card.appendChild(box);
            }

            var no = document.createElement('div');
            no.className = 'bkf-target-no';
            no.textContent = t;
            card.appendChild(no);

            if (c.f.length) {
                var fl = document.createElement('div');
                fl.className = 'bkf-faces';
                c.f.forEach(function (id) {
                    var f = faceOf[id] || { label: '#' + id, short: '#' + id };
                    var s = document.createElement('span');
                    s.className = 'bkf-tag bkf-tag-f';
                    // Colours of the face, as its chip in the palette (lib/caps.php bk_face_tones).
                    if (f.fg) { s.style.setProperty('--fc', f.fg); s.style.setProperty('--fb', f.bg); s.style.setProperty('--fd', f.bd); }
                    // Narrow card: picture and size only, the name of the face in the tooltip.
                    // A peg: the tag is in its colour, its name only.
                    if (!f.peg && f.svg) {
                        var img = document.createElement('img');
                        img.className = 'bkf-face-ic';
                        img.src = B.img + f.svg;
                        img.width = 14; img.height = 14; img.alt = ''; img.draggable = false;
                        s.appendChild(img);
                    }
                    s.appendChild(document.createTextNode(f.tag || f.short || f.label));
                    s.title = T('FjClickRemove', f.name || f.label);
                    s.setAttribute('data-face', id);
                    s.setAttribute('data-target', t);
                    fl.appendChild(s);
                });
                card.appendChild(fl);
            }
            frag.appendChild(card);
        });
        grid.innerHTML = '';
        grid.appendChild(frag);
        majCount();
    }

    function handle(kind, y, val) {
        var h = document.createElement('div');
        h.className = 'bkf-h bkf-h-' + kind;
        h.style.top = y + 'px';
        h.setAttribute('data-h', kind);
        h.title = ({ min: T('FjMin'), max: T('FjMax') })[kind];
        h.innerHTML = '<i></i><b>' + val + '</b>';
        return h;
    }

    function majCount() {
        var n = Object.keys(sel).length;
        count.textContent = n === 0 ? T('FjSel0') : (n === 1 ? T('FjSel1') : T('FjSelN', n));
        count.className = 'bkf-count' + (n ? ' bkf-count-on' : '');
    }

    function flash(msg, err) {
        var bar = state;
        bar.textContent = msg;
        bar.className = 'bkf-state ' + (err ? 'bkf-state-err' : 'bkf-state-ok');
        clearTimeout(bar.wipe);   // the message before must not take this one away
        if (!err) bar.wipe = setTimeout(function () { bar.textContent = ''; bar.className = 'bkf-state'; }, 2500);
    }

    /** The message shows in the bar nearest to what was used. */
    ['mousedown', 'click', 'change'].forEach(function (n) {
        document.getElementById('bkfield').addEventListener(n, function (e) {
            var bar = document.querySelector((e.target.closest('.bkf-wrap') ? '.bkf-field' : '#bkf-tools') + ' .bkf-state');
            if (bar === state) return;
            state.textContent = '';
            state = bar;
        }, true);
    });

    /** Shows the page again with the settings just written, and the message with it. */
    function again(msg) {
        try { sessionStorage.setItem('bkf_msg', msg || ''); } catch (e) {}
        location.reload();
    }
    try {
        var told = sessionStorage.getItem('bkf_msg');
        sessionStorage.removeItem('bkf_msg');
        if (told) flash(told);
    } catch (e) {}

    /* ---------- server ---------- */

    function post(data, done) {
        var body = new URLSearchParams();
        body.append('bk_csrf', B.token);
        body.append('session', B.session);
        Object.keys(data).forEach(function (k) {
            if (Array.isArray(data[k])) {
                if (!data[k].length) body.append(k + '[]', '');      // explicit empty list
                else data[k].forEach(function (v) { body.append(k + '[]', v); });
            } else body.append(k, data[k]);
        });
        state.textContent = T('FjSaving'); state.className = 'bkf-state';
        return fetch(B.ajax, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: body.toString()
        }).then(function (r) { return r.json(); })
          .then(function (j) {
              if (!j || j.error !== 0) { flash((j && j.msg) || T('FjSaveFail'), true); return; }
              if (j.caps) caps = j.caps;
              if (j.events) { events = j.events; renderEvents(); }
              done && done(j);
              render();
          })
          .catch(function () { flash(T('FjServerDown'), true); });
    }

    /** Writes a batch of targets, keeping for each what is not changed. $patch: the same change for
     *  every target, or a function giving each target its own. ONE request for the whole batch:
     *  each answer recomputes the events of the departure, which costs (one request per target
     *  made removing a face from 60 selected targets crawl, target after target). */
    function ecrire(targets, patch) {
        if (!targets.length) return;
        var groupes = {};
        targets.forEach(function (t) {
            var c = capOf(t), v = vue(c);
            var p = typeof patch === 'function' ? patch(t) : patch;
            // A still blank target starts from the full range: setting one handle must give a
            // complete, consistent setting, not a half-defined range.
            var base = v.pose ? c : v;
            var o = {
                min: p.min !== undefined ? p.min : base.min,
                max: p.max !== undefined ? p.max : base.max,
                f:   p.f   !== undefined ? p.f   : c.f
            };
            if (o.min && o.max && o.min > o.max) { var x = o.min; o.min = o.max; o.max = x; }

            var k = o.min + '|' + o.max + '|' + o.f.slice().sort().join(',');
            (groupes[k] = groupes[k] || { v: o, t: [] }).t.push(t);
        });
        var list = Object.keys(groupes).map(function (k) {
            var g = groupes[k];
            return { t: g.t, min: g.v.min, max: g.v.max, f: g.v.f };
        });
        post({ action: 'batch', groups: JSON.stringify(list) }, function () {
            flash(targets.length > 1 ? T('FjSavedN', targets.length) : T('FjSaved1'));
        });
    }

    function cibles(t) {
        var s = Object.keys(sel).map(Number);
        return (s.length && s.indexOf(t) >= 0) ? s : [t];
    }

    /* ---------- dragging a handle ---------- */

    var dragH = null, selDrag = false, selAdd = true;

    grid.addEventListener('mousedown', function (e) {
        var h = e.target.closest('.bkf-h');
        if (h) {
            e.preventDefault(); e.stopPropagation();
            var card = h.closest('.bkf-target');
            dragH = { kind: h.getAttribute('data-h'), t: +card.getAttribute('data-t'),
                      box: h.parentNode, el: h, val: undefined };
            h.classList.add('bkf-h-drag');
            return;
        }
        if (e.target.closest('.bkf-tag')) return;
        var c2 = e.target.closest('.bkf-target');
        if (!c2) return;
        e.preventDefault();
        var t = +c2.getAttribute('data-t');
        selDrag = true; selAdd = !sel[t];
        if (!e.shiftKey && !e.ctrlKey && selAdd) sel = {};
        if (selAdd) sel[t] = true; else delete sel[t];
        render();
    });

    document.addEventListener('mousemove', function (e) {
        if (!dragH) return;
        var r = dragH.box.getBoundingClientRect();
        var m = mOfY(e.clientY - r.top);
        if (m === dragH.val) return;
        dragH.val = m;
        dragH.el.style.top = yOf(m) + 'px';
        var b = dragH.el.querySelector('b');
        if (b) b.textContent = m;
    });

    document.addEventListener('mouseup', function () {
        selDrag = false;
        if (!dragH) return;
        var d = dragH; dragH = null;
        d.el.classList.remove('bkf-h-drag');
        if (d.val === undefined) { render(); return; }   // a mere click, nothing to write
        var patch = {};
        patch[d.kind] = d.val;
        ecrire(cibles(d.t), patch);
    });

    grid.addEventListener('mouseover', function (e) {
        if (!selDrag || dragH) return;
        var card = e.target.closest('.bkf-target');
        if (!card) return;
        var t = +card.getAttribute('data-t');
        if (selAdd) sel[t] = true; else delete sel[t];
        render();
    });

    /* ---------- faces ---------- */

    var payload = null;

    document.querySelectorAll('#bkfield .bkf-chip-f').forEach(function (chip) {
        chip.addEventListener('dragstart', function (e) {
            payload = +chip.getAttribute('data-val');
            e.dataTransfer.effectAllowed = 'copy';
            e.dataTransfer.setData('text/plain', String(payload));
            chip.classList.add('bkf-chip-drag');
        });
        chip.addEventListener('dragend', function () { chip.classList.remove('bkf-chip-drag'); payload = null; });
        chip.addEventListener('click', function () {
            var s = Object.keys(sel).map(Number);
            if (!s.length) { flash(T('FjSelectFirst'), true); return; }
            ajoutFace(s, +chip.getAttribute('data-val'));
        });
    });

    function ajoutFace(targets, id) {
        ecrire(targets, function (t) {
            var f = capOf(t).f.slice();
            if (f.indexOf(id) < 0) f.push(id);
            return { f: f };
        });
    }

    grid.addEventListener('click', function (e) {
        var tag = e.target.closest('.bkf-tag');
        if (!tag) return;
        e.stopPropagation();
        var id = +tag.getAttribute('data-face');
        ecrire(cibles(+tag.getAttribute('data-target')), function (t) {
            return { f: capOf(t).f.filter(function (x) { return x !== id; }) };
        });
    });

    grid.addEventListener('dragover', function (e) {
        var c = e.target.closest('.bkf-target');
        if (!c) return;
        e.preventDefault();
        e.dataTransfer.dropEffect = 'copy';
        c.classList.add('bkf-over');
    });
    grid.addEventListener('dragleave', function (e) {
        var c = e.target.closest('.bkf-target');
        if (c) c.classList.remove('bkf-over');
    });
    grid.addEventListener('drop', function (e) {
        var card = e.target.closest('.bkf-target');
        if (!card) return;
        e.preventDefault();
        card.classList.remove('bkf-over');
        var id = payload || +(e.dataTransfer.getData('text/plain') || 0);
        if (id) ajoutFace(cibles(+card.getAttribute('data-t')), id);
    });

    /* ---------- toolbar ---------- */

    document.querySelectorAll('#bkfield [data-quick]').forEach(function (b) {
        b.addEventListener('click', function () {
            var s = Object.keys(sel).map(Number);
            if (!s.length) { flash(T('FjSelectFirst'), true); return; }
            var m = +b.getAttribute('data-quick');
            ecrire(s, { min: m, max: m });
        });
    });

    document.querySelectorAll('#bkfield [data-act]').forEach(function (b) {
        b.addEventListener('click', function () {
            var a = b.getAttribute('data-act');
            var s = Object.keys(sel).map(Number);

            if (a === 'all')  { B.targets.forEach(function (t) { sel[t] = true; }); render(); }
            if (a === 'none') { sel = {}; render(); }

            if (a === 'applyd') {
                if (!s.length) { flash(T('FjSelectFirst'), true); return; }
                var p = {};
                ['min', 'max'].forEach(function (k) {
                    var v = document.getElementById('bkf-' + k).value;
                    if (v !== '') p[k] = parseInt(v, 10);
                });
                if (!Object.keys(p).length) { flash(T('FjPickValue'), true); return; }
                ecrire(s, p);
            }
            if (a === 'clearsel') {
                if (!s.length) { flash(T('FjSelectFirst'), true); return; }
                // One request for the whole selection, as ecrire(): each answer recomputes the events.
                post({ action: 'batch', groups: JSON.stringify([{ t: s, min: 0, max: 0, f: [] }]) },
                    function () { flash(T('FjCleared', s.length)); });
            }
            if (a === 'clearall') {
                if (!confirm(T('FjClearAllConfirm'))) return;
                post({ action: 'clear' }, function (j) { again(j.msg); });
            }
            if (a === 'copy') {
                var to = b.getAttribute('data-other') || document.getElementById('bkf-copyto').value;
                if (!to) { flash(T('FjPickDest'), true); return; }
                if (!confirm(T('FjCopyConfirm', to))) return;
                post({ action: 'copy', to: to }, function (j) { flash(j.msg); });
            }
            if (a === 'copyfrom') {
                var from = b.getAttribute('data-other') || document.getElementById('bkf-copyfrom').value;
                if (!from) { flash(T('FjPickSrc'), true); return; }
                if (!confirm(T('FjCopyFromConfirm', from))) return;
                post({ action: 'copyfrom', from: from }, function (j) { again(j.msg); });
            }
        });
    });

    if (size) {
        // The display size is a preference: the departure tabs reload the page, so it is
        // remembered rather than starting from the default again.
        var KEY = 'bkf_size';
        try {
            var saved = parseInt(localStorage.getItem(KEY), 10);
            if (saved >= +size.min && saved <= +size.max) size.value = saved;
        } catch (e) {}
        // Below MINI px a face no longer fits with its picture and size: field.css shows a dot of its colour.
        var MINI = 48;
        var maj = function () {
            grid.style.setProperty('--bkf-w', size.value + 'px');
            grid.classList.toggle('bkf-mini', +size.value < MINI);
        };
        size.addEventListener('input', function () {
            maj();
            try { localStorage.setItem(KEY, size.value); } catch (e) {}
        });
        maj();
    }

    /* ---------- events of the departure (lib/field-events.php) ----------
       Those it can take, with their places on the empty departure, and those it cannot, with
       why; individual events and team events in two tabs. Sent by the page, then by every save. */

    var events = B.events || null;
    var evKind = 'ind';
    var evBox = document.getElementById('bkf-events');

    function esc(s) {
        return String(s === undefined || s === null ? '' : s).replace(/[&<>"]/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c];
        });
    }
    function why(e) {
        if (e.why === 'none') return T('FjEvWhyNone');
        if (e.why === 'dist') return T('FjEvWhyDist', e.dist);
        return T('FjEvWhyFace');
    }
    function renderEvents() {
        if (!evBox || !events) return;
        var team = events.team.ok.length + events.team.ko.length;
        var teamTab = evBox.querySelector('[data-kind="team"]');
        teamTab.hidden = !team;
        if (!team && evKind === 'team') evKind = 'ind';
        evBox.querySelectorAll('.bkf-ev-tab').forEach(function (b) { b.classList.toggle('bkf-ev-tab-on', b.getAttribute('data-kind') === evKind); });
        var cur = events[evKind];
        ['ok', 'ko'].forEach(function (k) {
            var box = evBox.querySelector('[data-list="' + k + '"]');
            evBox.querySelector('[data-n="' + k + '"]').textContent = '(' + cur[k].length + ')';
            if (!cur[k].length) {
                box.innerHTML = '<p class="bkf-ev-empty">' + esc(T(cur.ok.length + cur.ko.length ? (k === 'ok' ? 'FjEvNoneOk' : 'FjEvNoneKo') : 'FjEvEmpty')) + '</p>';
                return;
            }
            // One table, two rows per event (user's choice): code | distance | the places, or why
            // the distance fails; name | faces | why the face fails.
            box.innerHTML = '<table class="bkf-ev-table">' + cur[k].map(function (e) {
                var m1 = k === 'ok' ? '<span class="bkf-ev-places">' + esc(T('FjEvPlaces', e.places)) + '</span>'
                    : (e.why !== 'face' ? '<span class="bkf-ev-why">' + esc(why(e)) + '</span>' : '');
                var m2 = k === 'ko' && e.why === 'face' ? '<span class="bkf-ev-why">' + esc(why(e)) + '</span>' : '';
                return '<tbody class="bkf-ev-item"><tr><td class="bkf-ev-code">' + esc(e.code) + '</td><td class="bkf-ev-dist">' + esc(e.dist)
                    + '</td><td class="bkf-ev-msg">' + m1 + '</td></tr><tr><td class="bkf-ev-name">' + esc(e.name)
                    + '</td><td class="bkf-ev-faces">' + esc(e.faces) + '</td><td class="bkf-ev-msg">' + m2 + '</td></tr></tbody>';
            }).join('') + '</table>';
        });
    }
    if (evBox) {
        evBox.addEventListener('click', function (e) {
            var b = e.target.closest('.bkf-ev-tab');
            if (!b) return;
            evKind = b.getAttribute('data-kind');
            renderEvents();
        });
    }

    /* ---------- order of the placement ---------- */

    // Direction and wishes of this departure, order and direction of the criteria, order of the bows: each
    // change is saved at once, like the rest of the page.
    var ord = document.getElementById('bkf-order');
    function saveOrder() {
        var crit = [], bows = [];
        ord.querySelectorAll('.bkf-crit').forEach(function (li) {
            var s = li.querySelector('.bkf-crit-dir');
            crit.push(li.getAttribute('data-crit') + ':' + (s ? s.value : 1));
        });
        ord.querySelectorAll('.bkf-bow').forEach(function (b) { bows.push(b.getAttribute('data-bow')); });
        post({ action: 'order', crit: crit, bows: bows }, function () { flash(T('FjOrderSaved')); });
    }
    if (ord) {
        ord.addEventListener('change', function (e) {
            if (e.target.name === 'bkf-dir') post({ action: 'reverse', on: e.target.value }, function () { flash(T('FjOrderSaved')); });
            else if (e.target.classList.contains('bkf-wish')) post({ action: 'wish', wish: e.target.value, on: e.target.checked ? 1 : 0 }, function () { flash(T('FjWishSaved')); });
            else if (e.target.classList.contains('bkf-crit-dir')) saveOrder();
        });
        ord.addEventListener('click', function (e) {
            var b = e.target.closest('[data-mv],[data-order]');
            if (!b) return;
            if (b.getAttribute('data-order') === 'reset') {
                post({ action: 'order', reset: 1 }, function (j) { again(j.msg); });
                return;
            }
            var mv = b.getAttribute('data-mv');
            var item = b.closest(mv.indexOf('bow') === 0 ? '.bkf-bow' : '.bkf-crit');
            var up = mv === 'up' || mv === 'bow-up';
            var sib = up ? item.previousElementSibling : item.nextElementSibling;
            if (!sib) return;
            item.parentNode.insertBefore(up ? item : sib, up ? sib : item);
            saveOrder();
        });
    }

    renderAxis();
    render();
    renderEvents();
})();
