/*
 * Live page of a training: asks the server every few seconds to move the
 * simulated competitors, then shows the matches under way and the
 * qualification rankings. Texts come from window.TRN_T.
 */
(function () {
    'use strict';
    var EVERY = 10000;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    function init() {
        var T = window.TRN_T || {};
        var status = document.getElementById('trn-live-status');
        if (!status) return;
        var duels = document.getElementById('trn-live-duels');
        var qual = document.getElementById('trn-live-qual');
        var busy = false;
        /* Phone view (watch.php): results only; the scorecard, the statistics and the delete buttons need
           the coach's ianseo session. */
        var watch = status.dataset.watch === '1';
        var last = null;
        var pickBox = document.getElementById('trn-live-events');
        /* What the coach ticked (1) or unticked (0); an event never touched follows its default:
           ticked when archers of the training take part in it. */
        var storeKey = 'trn-live-show-' + (status.dataset.tour || '0');
        var choice = {};
        var mine = {};
        var flags = {};
        try { choice = JSON.parse(window.localStorage.getItem(storeKey) || '{}') || {}; } catch (e) { choice = {}; }
        function save() {
            try { window.localStorage.setItem(storeKey, JSON.stringify(choice)); } catch (e) { /* private window: kept for this page only */ }
        }
        function ticked(key) { return choice[key] !== undefined ? choice[key] === 1 : !!mine[key]; }
        /* Format buttons (individual, team, mixed): they hide a whole format without touching the ticks. */
        var fmtKey = 'trn-live-fmt-' + (status.dataset.tour || '0');
        var fmtOff = {};
        var fmtOf = {};
        try { fmtOff = JSON.parse(window.localStorage.getItem(fmtKey) || '{}') || {}; } catch (e) { fmtOff = {}; }
        function shown(key) { return ticked(key) && !fmtOff[fmtOf[key] || 'I']; }
        /* Archers whose arrows went to the next distance too early: flagged in the rankings. */
        var skipIds = {};

        /* The events to tick, rebuilt only when the list of events changes. */
        function renderPicker(events) {
            events.forEach(function (e) { mine[e.key] = e.mine; fmtOf[e.key] = e.fmt || 'I'; });
            var keys = events.map(function (e) { return e.key + (e.mine ? '+' : ''); }).join('|');
            if (!pickBox || pickBox.dataset.keys === keys) return;
            pickBox.dataset.keys = keys;
            pickBox.textContent = '';
            events.forEach(function (ev) {
                var lab = el('label');
                var box = el('input');
                box.type = 'checkbox';
                box.checked = ticked(ev.key);
                box.addEventListener('change', function () {
                    choice[ev.key] = box.checked ? 1 : 0;
                    save();
                    if (last) render(last);
                });
                lab.appendChild(box);
                lab.appendChild(document.createTextNode(' ' + ev.label));
                pickBox.appendChild(lab);
            });
        }
        Array.prototype.forEach.call(document.querySelectorAll('#trn-live-pick [data-all]'), function (btn) {
            btn.addEventListener('click', function () {
                var on = btn.dataset.all === '1';
                if (last) last.events.forEach(function (ev) { choice[ev.key] = on ? 1 : 0; });
                save();
                Array.prototype.forEach.call(pickBox.querySelectorAll('input'), function (b) { b.checked = on; });
                if (last) render(last);
            });
        });
        function render(state) {
            /* Qualification in the order of the events' settings (the server sends them in it). */
            renderDuels((state.duels || []).filter(function (d) { return shown(d.key); }));
            duels.classList.toggle('trn-has-sim', (state.duels || []).some(function (d) {
                return d.phases.some(function (p) { return p.matches.some(function (m) { return m.a.sim || m.b.sim; }); });
            }));
            var q = [];
            (state.events || []).forEach(function (ev) {
                if (shown(ev.key) && state.qual && state.qual[ev.key]) q.push({ key: ev.key, label: ev.label, rows: state.qual[ev.key], cut: ev.cut || 0 });
            });
            /* The training's own archers stand out only among simulated competitors. */
            var sims = Object.keys(state.qual || {}).some(function (k) { return state.qual[k].some(function (a) { return a.sim; }); });
            qual.classList.toggle('trn-has-sim', sims);
            flags = state.flags || {};
            /* A format button for each format among the ticked events that have something to show. */
            var fmts = [];
            ['I', 'T', 'X'].forEach(function (f) {
                if ((state.events || []).some(function (ev) {
                    return fmtOf[ev.key] === f && ticked(ev.key)
                        && ((state.qual && state.qual[ev.key]) || (state.duels || []).some(function (d) { return d.key === ev.key; }));
                })) fmts.push(f);
            });
            renderQual(q, fmts);
        }
        function fmtButtons(fmts) {
            var bar = el('span', 'trn-live-fmts');
            var names = { I: 'LiveFmtInd', T: 'LiveFmtTeam', X: 'LiveFmtMixed' };
            fmts.forEach(function (f) {
                var b = el('button', 'trn-btn trn-live-fmt' + (fmtOff[f] ? '' : ' trn-on'), t(names[f]));
                b.type = 'button';
                b.setAttribute('aria-pressed', fmtOff[f] ? 'false' : 'true');
                b.dataset.fmt = f;
                b.addEventListener('click', function () {
                    if (fmtOff[f]) delete fmtOff[f]; else fmtOff[f] = 1;
                    try { window.localStorage.setItem(fmtKey, JSON.stringify(fmtOff)); } catch (e) { /* kept for this page only */ }
                    if (last) render(last);
                });
                bar.appendChild(b);
            });
            return bar;
        }

        function t(key, a) {
            var s = T[key] || key;
            if (a === undefined) return s;
            if (typeof a !== 'object') return s.replace('{$a}', a);
            Object.keys(a).forEach(function (k) { s = s.replace('{$a[' + k + ']}', a[k]); });
            return s;
        }
        function el(tag, cls, text) {
            var e = document.createElement(tag);
            if (cls) e.className = cls;
            if (text !== undefined) e.textContent = text;
            return e;
        }
        /* An archer's name opens their scorecard, every distance on one page, in a new tab:
           the live page keeps running. */
        function who(id, name) {
            if (!id || watch) return document.createTextNode(name);
            var a = el('a', 'trn-live-card', name);
            a.href = 'scorecard.php?en=' + id;
            a.target = '_blank';
            a.rel = 'noopener';
            a.title = t('LiveCardTitle');
            return a;
        }
        /* The archer's statistics on this competition (success zone, chart, comparisons), in a new tab. */
        function statsLink(id) {
            var a = el('a', 'trn-live-stats');
            a.href = 'stats.php?en=' + id;
            a.target = '_blank';
            a.rel = 'noopener';
            a.title = t('LiveStatsTitle');
            a.setAttribute('aria-label', t('LiveStatsTitle'));
            a.innerHTML = '<svg viewBox="0 0 12 12" width="12" height="12" aria-hidden="true">'
                + '<rect x="1" y="6" width="2.4" height="5"/><rect x="4.8" y="2" width="2.4" height="9"/><rect x="8.6" y="4" width="2.4" height="7"/></svg>';
            return a;
        }
        function badge(sim) {
            if (!sim) return null;
            return el('span', 'trn-badge', sim === 2 ? t('LiveWaBadge') : t('LiveSimBadge'));
        }

        /* The round shown in each bracket: chosen by the coach, else the round under way. */
        var roundSel = {};
        function roundForm(act, ev, phase, label, confirmKey, cls) {
            var f = el('form', 'trn-inline');
            f.method = 'post';
            [['csrf', status.dataset.csrf || ''], ['act', act], ['team', ev.team ? '1' : '0'], ['event', ev.code], ['phase', String(phase.phase)]].forEach(function (p) {
                var i = el('input');
                i.type = 'hidden';
                i.name = p[0];
                i.value = p[1];
                f.appendChild(i);
            });
            var b = el('button', 'trn-btn trn-btn-sm ' + (cls || ''), label);
            b.type = 'submit';
            f.appendChild(b);
            f.addEventListener('submit', function (e) {
                if (!window.confirm(t(confirmKey, { round: phase.label, event: ev.code }))) e.preventDefault();
            });
            return f;
        }
        function renderDuels(list) {
            duels.textContent = '';
            if (!list.length) return;
            duels.appendChild(el('h2', '', t('LiveDuels')));
            var grid = el('div', 'trn-live-grid');
            duels.appendChild(grid);
            list.forEach(function (ev) {
                var box = el('section', 'trn-step trn-duel-box');
                var phase = null;
                ev.phases.forEach(function (p) { if (p.phase === roundSel[ev.key]) phase = p; });
                if (!phase) ev.phases.forEach(function (p) { if (p.phase === ev.current) phase = p; });
                if (!phase) phase = ev.phases[0];
                /* Title, the actions of the round shown, then a button per round. */
                var head = el('div', 'trn-duel-head');
                head.appendChild(el('h3', '', ev.event));
                if (!watch && phase.sims) {
                    head.appendChild(roundForm('duels', ev, phase, t('LiveRoundPlay'), 'LiveRoundPlayConfirm', ''));
                    head.appendChild(roundForm('undo', ev, phase, t('LiveRoundUndo'), 'LiveRoundUndoConfirm', 'trn-danger'));
                }
                var tabs = el('span', 'trn-duel-tabs');
                ev.phases.forEach(function (p) {
                    var b = el('button', 'trn-btn trn-btn-sm trn-duel-tab' + (p === phase ? ' trn-on' : '') + (p.phase === ev.current ? ' trn-now' : ''), p.label);
                    b.type = 'button';
                    b.setAttribute('aria-pressed', p === phase ? 'true' : 'false');
                    if (p.held) b.title = t('LiveRoundHeld');
                    b.addEventListener('click', function () { roundSel[ev.key] = p.phase; if (last) render(last); });
                    tabs.appendChild(b);
                });
                head.appendChild(tabs);
                box.appendChild(head);
                if (phase.held && !watch) box.appendChild(el('p', 'trn-note', t('LiveRoundHeld')));
                var tab = el('table', 'Tabella trn-table');
                /* Matches of the training's archers first. */
                var realOf = function (m) { return (m.a.name && !m.a.sim ? 1 : 0) + (m.b.name && !m.b.sim ? 1 : 0); };
                phase.matches.slice().sort(function (x, y) { return realOf(y) - realOf(x) || x.m - y.m; }).forEach(function (m) {
                    var tr = el('tr', (realOf(m) ? 'trn-real-match' : '') + (m.over ? ' trn-match-over' : ''));
                    [m.a, m.b].forEach(function (s, i) {
                        /* The training's own archers stand out, as in the qualification. */
                        var td = el('td', (i ? '' : 'Right ') + (!s.name ? '' : (s.sim ? 'trn-sim' : 'trn-real')) + (s.win ? ' trn-win' : ''));
                        if (!s.name) {
                            td.textContent = '-';
                        } else {
                            td.appendChild(who(s.id, s.name));
                            td.appendChild(document.createTextNode(' '));
                            if (s.id && !watch) { td.appendChild(statsLink(s.id)); td.appendChild(document.createTextNode(' ')); }
                            var b = badge(s.sim ? 1 : 0);
                            if (b) td.appendChild(b);
                        }
                        tr.appendChild(td);
                        if (!i) {
                            /* The score opens the scorecard of this duel. */
                            var sc = el('td', 'Center');
                            if (watch || !m.a.name || !m.b.name) {
                                sc.textContent = m.a.score + ' - ' + m.b.score;
                            } else {
                                var a = el('a', 'trn-live-card', m.a.score + ' - ' + m.b.score);
                                a.href = 'duelcard.php?team=' + (ev.team ? 1 : 0) + '&event=' + encodeURIComponent(ev.code) + '&m=' + m.m;
                                a.target = '_blank';
                                a.rel = 'noopener';
                                a.title = t('LiveDuelCardTitle');
                                sc.appendChild(a);
                            }
                            tr.appendChild(sc);
                        }
                    });
                    tab.appendChild(tr);
                });
                box.appendChild(tab);
                grid.appendChild(box);
            });
        }
        function renderQual(groups, fmts) {
            qual.textContent = '';
            fmts = fmts || [];
            if (!groups.length && !fmts.length) return;
            var h2 = el('h2', 'trn-live-h2', t('LiveQual'));
            if (fmts.length) { h2.appendChild(document.createTextNode(' ')); h2.appendChild(fmtButtons(fmts)); }
            qual.appendChild(h2);
            if (!groups.length) return;
            var grid = el('div', 'trn-live-grid');
            qual.appendChild(grid);
            groups.forEach(function (g) {
                var box = el('section', 'trn-step');
                box.appendChild(el('h3', '', g.label));
                var tab = el('table', 'Tabella trn-table');
                var head = el('tr');
                [t('ColRank'), t('ColArcher'), t('FieldClub'), t('ColScore'), t('ColArrows')].forEach(function (h) { head.appendChild(el('th', '', h)); });
                tab.appendChild(head);
                /* The cut: a line under the last archer going on to the duels, when some stay out. */
                var cutAt = -1;
                if (g.cut && g.rows.length > g.cut) {
                    g.rows.forEach(function (a, i) { if (a.rank > 0 && a.rank <= g.cut) cutAt = i; });
                }
                g.rows.forEach(function (a, i) {
                    var tr = el('tr', (a.sim ? 'trn-sim' : 'trn-real') + (i === cutAt ? ' trn-cut' : ''));
                    if (i === cutAt) tr.title = t('LiveCut', g.cut);
                    tr.appendChild(el('td', 'Center', a.rank ? String(a.rank) : ''));
                    var name = el('td');
                    var indiv = g.key.charAt(0) === 'I' && a.id;
                    if (indiv && skipIds[a.id]) {
                        var w = el('span', 'trn-live-warn', '\u26A0');
                        w.title = t('SkipsWarn');
                        w.setAttribute('role', 'img');
                        w.setAttribute('aria-label', t('SkipsWarn'));
                        name.appendChild(w);
                        name.appendChild(document.createTextNode(' '));
                    }
                    name.appendChild(who(a.id, a.name));
                    name.appendChild(document.createTextNode(' '));
                    if (indiv && !watch) name.appendChild(statsLink(a.id));
                    var b = badge(a.sim);
                    if (b) name.appendChild(b);
                    tr.appendChild(name);
                    var club = el('td');
                    /* The country flag of a World Archery athlete, before its code. */
                    if (a.sim === 2 && flags[a.club]) {
                        var img = el('img', 'trn-flag');
                        img.src = flags[a.club];
                        img.alt = '';
                        club.appendChild(img);
                    }
                    club.appendChild(document.createTextNode(a.club));
                    tr.appendChild(club);
                    tr.appendChild(el('td', 'Right', String(a.score)));
                    tr.appendChild(el('td', 'Right', String(a.hits)));
                    tab.appendChild(tr);
                });
                box.appendChild(tab);
                grid.appendChild(box);
            });
        }

        /* Clears the wrong distance of this archer only; the page's own form carries the token. */
        function clearOne(s) {
            var src = document.querySelector('#trn-live-skips form');
            var tok = src ? src.querySelector('input[name=csrf]') : null;
            var f = el('form', 'trn-inline');
            f.method = 'post';
            [['csrf', tok ? tok.value : status.dataset.csrf], ['act', 'skips'], ['one', String(s.id)]].forEach(function (p) {
                var i = el('input');
                i.type = 'hidden';
                i.name = p[0];
                i.value = p[1];
                f.appendChild(i);
            });
            var b = el('button', 'trn-btn trn-danger trn-btn-sm', t('SkipsClearOne'));
            b.type = 'submit';
            f.appendChild(b);
            f.addEventListener('submit', function (e) {
                if (!window.confirm(t('SkipsConfirmOne', { name: s.name, dist: s.dist }))) e.preventDefault();
            });
            return f;
        }

        function tick() {
            if (busy) return;
            busy = true;
            var body = new FormData();
            body.append('ajax', '1');
            if (status.dataset.csrf) body.append('csrf', status.dataset.csrf);
            /* The query string carries the key of the phone view. */
            fetch(window.location.pathname + window.location.search, { method: 'POST', body: body, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    if (j.error) {
                        status.textContent = j.msg || t('LiveError');
                        status.className = 'trn-live-status trn-live-err';
                        return;
                    }
                    status.className = 'trn-live-status trn-live-ok';
                    status.textContent = t('LiveUpdated', { time: j.time, qual: j.tick.qual, duels: j.tick.duels });
                    last = j.state;
                    var pend = document.getElementById('trn-live-pending');
                    if (pend) {
                        pend.hidden = !j.state.pending;
                        pend.querySelector('span').textContent = t('SoPending', j.state.pending);
                    }
                    /* Arrows sent to a distance before the previous one is finished. */
                    var skips = document.getElementById('trn-live-skips');
                    if (skips) {
                        var list = j.state.skips || [];
                        skips.hidden = !list.length;
                        var ul = skips.querySelector('ul');
                        ul.textContent = '';
                        skipIds = {};
                        list.forEach(function (s) {
                            skipIds[s.id] = true;
                            /* The name opens the scorecard: the arrows on the wrong distance show at once. */
                            var li = el('li');
                            var text = t('SkipsLine', { target: s.target, name: '\u0001', dist: s.dist, hits: s.hits,
                                prev: s.prev, prevHits: s.prevHits, prevN: s.prevN });
                            var parts = text.split('\u0001');
                            li.appendChild(document.createTextNode(parts[0]));
                            if (parts.length > 1) {
                                li.appendChild(who(s.id, s.name));
                                li.appendChild(document.createTextNode(parts.slice(1).join(s.name)));
                            }
                            if (!watch) {
                                li.appendChild(document.createTextNode(' '));
                                li.appendChild(clearOne(s));
                            }
                            ul.appendChild(li);
                        });
                    }
                    renderPicker(j.state.events || []);
                    render(j.state);
                })
                .catch(function () {
                    status.className = 'trn-live-status trn-live-err';
                    status.textContent = t('LiveError');
                })
                .then(function () { busy = false; });
        }

        tick();
        window.setInterval(tick, EVERY);
    }
})();
