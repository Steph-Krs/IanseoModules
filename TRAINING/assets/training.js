/*
 * Browser side of the training module: list filter, ticking, the team editor,
 * the ordering of the ranking page and the licence file search.
 * Texts come from window.TRN_T, published by the page in the user's language.
 */
(function () {
    'use strict';
    // The page loads this file in its head, before the body exists: wait for it.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    function init() {
        var T = window.TRN_T || {};
        function t(key, a) {
            var s = T[key] || key;
            return a === undefined ? s : s.replace('{$a}', a);
        }
        function all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
        function el(tag, cls, text) {
            var e = document.createElement(tag);
            if (cls) e.className = cls;
            if (text !== undefined) e.textContent = text;
            return e;
        }

        /* Highest qualification score of the category chosen for fictitious competitors. */
        all('.trn-qmax-src').forEach(function (sel) {
            var map = {};
            try { map = JSON.parse(sel.dataset.qmax || '{}'); } catch (e) { map = {}; }
            var out = sel.form ? sel.form.querySelector('.trn-qmax-out') : null;
            if (!out) return;
            var field = sel.form.querySelector('.trn-qmax-in');
            function show() {
                var max = map[sel.value];
                out.textContent = max !== undefined ? String(max) : '';
                if (field && max) field.max = String(max);
            }
            sel.addEventListener('change', show);
            show();
        });

        /* Filter of a list by typed text. */
        all('.trn-filter').forEach(function (input) {
            input.addEventListener('input', function () {
                var q = input.value.toLowerCase().trim();
                all(input.dataset.target + ' .trn-row').forEach(function (row) {
                    row.style.display = !q || row.textContent.toLowerCase().indexOf(q) >= 0 ? '' : 'none';
                });
            });
        });

        /* Tick everything visible. */
        all('.trn-check-all').forEach(function (box) {
            box.addEventListener('change', function () {
                all(box.dataset.target + ' input[type=checkbox]').forEach(function (c) {
                    if (c === box) return;
                    var row = c.closest('tr, label');
                    if (row && row.style.display === 'none') return;
                    c.checked = box.checked;
                });
                refresh();
            });
        });

        /* Tick a whole group of archers. */
        all('.trn-group-pick').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var rows = all('#trn-pick tr[data-groups]').filter(function (r) {
                    return (',' + r.dataset.groups + ',').indexOf(',' + btn.dataset.group + ',') >= 0;
                });
                var allOn = rows.every(function (r) { return r.querySelector('.trn-pick').checked; });
                rows.forEach(function (r) { r.querySelector('.trn-pick').checked = !allOn; });
                refresh();
            });
        });
        all('.trn-pick').forEach(function (c) { c.addEventListener('change', refresh); });

        /* Team editor. With the events of a competition (teams page): teams grouped by the event
           their archers can make up, each event with its own "add" button offering only the archers
           it admits; the training's archers first and tinted, the simulated ones after them. */
        var peopleNode = document.getElementById('trn-people');
        var people = peopleNode ? JSON.parse(peopleNode.textContent) : {};
        var metaNode = document.getElementById('trn-people-meta');
        var meta = metaNode ? JSON.parse(metaNode.textContent) : {};
        var picks = all('.trn-pick');
        var teamsForm = document.getElementById('trn-teams-form');

        function candidates() {
            if (!picks.length) return Object.keys(people);
            return picks.filter(function (c) { return c.checked; }).map(function (c) { return c.dataset.id; });
        }
        function sameTeam(a, b) {
            return a.name === b.name && a.members.slice().sort().join(',') === b.members.slice().sort().join(',');
        }

        var editors = all('.trn-teams').map(function (box) {
            var kind = box.dataset.kind;
            var teams = JSON.parse(box.dataset.teams || '[]');
            var events = JSON.parse(box.dataset.events || '[]');
            var saved = {};
            teams.forEach(function (tm) { saved[tm.id] = { name: tm.name, members: tm.members.slice() }; });
            var list = box.querySelector('.trn-team-list');
            var addAll = box.querySelector('.trn-team-add');
            var opened = {};

            function used(except) {
                var u = {};
                teams.forEach(function (tm, i) { if (i !== except) tm.members.forEach(function (m) { u[m] = true; }); });
                return u;
            }
            function fits(tm, ev) {
                if (!tm.members.length) return tm.ev === ev.code;
                return tm.members.every(function (m) { return !meta[m] || ev.cats.indexOf(meta[m].c) >= 0; });
            }
            function dirty(tm) {
                if (!tm.id || !saved[tm.id]) return tm.name !== '' || tm.members.length > 0;
                return !sameTeam(tm, saved[tm.id]);
            }

            /* The archers offered for a team: free, admitted by its event, the training's own first. */
            function picker(tm, cats) {
                var taken = used(-1);
                var sel = el('select');
                sel.appendChild(new Option(t('AddArcher'), ''));
                var keys = candidates().filter(function (k) {
                    return !taken[k] && (!cats || !meta[k] || cats.indexOf(meta[k].c) >= 0);
                });
                var byName = function (a, b) { return (people[a] || a).localeCompare(people[b] || b); };
                var real = keys.filter(function (k) { return meta[k] && meta[k].r; }).sort(byName);
                var sims = keys.filter(function (k) { return !(meta[k] && meta[k].r); }).sort(byName);
                function group(label, ks, cls) {
                    if (!ks.length) return;
                    var g = label ? el('optgroup') : sel;
                    if (label) g.label = label;
                    ks.forEach(function (k) {
                        var o = new Option(people[k] || k, k);
                        if (cls) o.className = cls;
                        g.appendChild(o);
                    });
                    if (label) sel.appendChild(g);
                }
                if (Object.keys(meta).length) {
                    group(t('TeamsRealArchers'), real, 'trn-opt-real');
                    group(t('TeamsSimArchers'), sims, '');
                } else {
                    group('', keys, '');
                }
                sel.addEventListener('change', function () {
                    if (sel.value) { tm.members.push(sel.value); render(); }
                });
                return sel;
            }

            function teamRow(tm, i, cats) {
                var row = el('div', 'trn-team');
                var label = el('label', 'trn-team-name', t(kind === 'team' ? 'TeamN' : 'MixedN', i + 1) + ' : ');
                var name = el('input');
                name.type = 'text';
                name.maxLength = 30;
                name.name = 'team_name[' + kind + '][' + i + ']';
                name.value = tm.name;
                name.placeholder = t(kind === 'team' ? 'TeamN' : 'MixedN', i + 1);
                label.appendChild(name);
                row.appendChild(label);

                var hidId = el('input');
                hidId.type = 'hidden';
                hidId.name = 'team_id[' + kind + '][' + i + ']';
                hidId.value = tm.id || 0;
                row.appendChild(hidId);
                var hidMem = el('input');
                hidMem.type = 'hidden';
                hidMem.name = 'team_members[' + kind + '][' + i + ']';
                hidMem.value = tm.members.join(',');
                row.appendChild(hidMem);

                tm.members.forEach(function (m) {
                    var chip = el('span', 'trn-chip' + (meta[m] && meta[m].r ? ' trn-chip-real' : ''), people[m] || m);
                    var x = el('button', 'trn-chip-x', '×');
                    x.type = 'button';
                    x.title = t('Remove');
                    x.addEventListener('click', function () {
                        tm.members = tm.members.filter(function (k) { return k !== m; });
                        render();
                    });
                    chip.appendChild(x);
                    row.appendChild(chip);
                });
                row.appendChild(picker(tm, cats));

                var del = el('button', 'trn-btn trn-danger', t('RemoveTeam'));
                del.type = 'button';
                /* On the teams page a saved team is removed at once, after confirmation; the changes not
                   saved on the other teams would be lost with the page, so the question says it. */
                del.addEventListener('click', function () {
                    if (!teamsForm) { teams.splice(i, 1); render(); return; }
                    var others = teams.some(function (o, j) { return j !== i && dirty(o); });
                    if (!window.confirm(t('RemoveTeamConfirm') + (others ? ' ' + t('RemoveTeamLoses') : ''))) return;
                    if (!tm.id) { teams.splice(i, 1); render(); return; }
                    teamsForm.elements.delete_kind.value = kind;
                    teamsForm.elements.delete_id.value = String(tm.id);
                    teamsForm.submit();
                });
                row.appendChild(del);

                /* Saves this team only; shown while it differs from what is saved. */
                if (teamsForm) {
                    var save = el('button', 'trn-btn trn-primary trn-team-save', t('SaveTeam'));
                    save.type = 'button';
                    save.hidden = !dirty(tm);
                    save.addEventListener('click', function () {
                        teamsForm.elements.only_kind.value = kind;
                        teamsForm.elements.only_idx.value = String(i);
                        teamsForm.submit();
                    });
                    row.appendChild(save);
                    name.addEventListener('input', function () { tm.name = name.value; save.hidden = !dirty(tm); });
                } else {
                    name.addEventListener('input', function () { tm.name = name.value; });
                }
                return row;
            }

            function render() {
                var allowed = {};
                candidates().forEach(function (k) { allowed[k] = true; });
                list.innerHTML = '';
                teams.forEach(function (tm) { tm.members = tm.members.filter(function (m) { return allowed[m]; }); });
                if (!events.length) {
                    teams.forEach(function (tm, i) { list.appendChild(teamRow(tm, i, null)); });
                    return;
                }
                if (addAll) addAll.hidden = true;
                var placed = {};
                /* One foldable block per event, all folded at first; a block keeps its state across redraws. */
                function block(key, label, count) {
                    var sec = el('details', 'trn-team-event');
                    sec.open = !!opened[key];
                    sec.addEventListener('toggle', function () { opened[key] = sec.open; });
                    var sum = el('summary', '', label + ' ');
                    sum.appendChild(el('span', 'trn-note', t('TeamsCount', count)));
                    sec.appendChild(sum);
                    return sec;
                }
                events.forEach(function (ev) {
                    var mine = [];
                    teams.forEach(function (tm, i) {
                        if (placed[i] || !fits(tm, ev)) return;
                        placed[i] = true;
                        tm.ev = ev.code;
                        mine.push(i);
                    });
                    var sec = block(ev.code, ev.label, mine.length);
                    mine.forEach(function (i) { sec.appendChild(teamRow(teams[i], i, ev.cats)); });
                    var add = el('button', 'trn-btn', t(kind === 'team' ? 'TeamAdd' : 'MixedAdd'));
                    add.type = 'button';
                    add.addEventListener('click', function () {
                        teams.push({ id: 0, name: '', members: [], ev: ev.code });
                        opened[ev.code] = true;
                        render();
                    });
                    sec.appendChild(add);
                    list.appendChild(sec);
                });
                var rest = [];
                teams.forEach(function (tm, i) { if (!placed[i]) rest.push(i); });
                if (rest.length) {
                    var other = block('', t('TeamsNoEvent'), rest.length);
                    rest.forEach(function (i) { other.appendChild(teamRow(teams[i], i, null)); });
                    list.appendChild(other);
                }
            }

            if (addAll) addAll.addEventListener('click', function () {
                teams.push({ id: 0, name: '', members: [] });
                render();
            });
            render();
            return render;
        });

        function refresh() {
            var n = picks.filter(function (c) { return c.checked; }).length;
            var count = document.getElementById('trn-count');
            if (count) count.textContent = t('CountPicked', n);
            editors.forEach(function (r) { r(); });
        }
        refresh();

        /* Foldable blocks: the one the address names opens. */
        if (window.location.hash.length > 1) {
            var target = document.getElementById(decodeURIComponent(window.location.hash.slice(1)));
            if (target && target.tagName === 'DETAILS') { target.open = true; target.scrollIntoView(); }
        }

        /* Ranking: drag and drop, arrows, and the qualified line. */
        all('.trn-sortable').forEach(function (ol) {
            var dragged = null;
            function mark() {
                var first = parseInt(ol.dataset.first, 10) || 1;
                var last = parseInt(ol.dataset.last, 10) || 0;
                all('li', ol).forEach(function (li, i) {
                    var rank = i + 1;
                    li.classList.toggle('trn-out', rank < first || rank > last);
                });
            }
            all('li', ol).forEach(function (li) {
                li.addEventListener('dragstart', function (ev) {
                    dragged = li;
                    li.classList.add('trn-dragging');
                    ev.dataTransfer.effectAllowed = 'move';
                    ev.dataTransfer.setData('text/plain', li.dataset.key);
                });
                li.addEventListener('dragend', function () { li.classList.remove('trn-dragging'); dragged = null; mark(); });
                li.addEventListener('dragover', function (ev) {
                    if (!dragged || dragged === li || dragged.parentNode !== ol) return;
                    ev.preventDefault();
                    var r = li.getBoundingClientRect();
                    ol.insertBefore(dragged, ev.clientY > r.top + r.height / 2 ? li.nextSibling : li);
                });
                li.querySelector('.trn-up').addEventListener('click', function () {
                    if (li.previousElementSibling) ol.insertBefore(li, li.previousElementSibling);
                    mark();
                });
                li.querySelector('.trn-down').addEventListener('click', function () {
                    if (li.nextElementSibling) ol.insertBefore(li.nextElementSibling, li);
                    mark();
                });
            });
            mark();
            var form = ol.nextElementSibling;
            if (form && form.classList.contains('trn-launch')) {
                form.addEventListener('submit', function () {
                    form.querySelector('input[name=order]').value = all('li', ol).map(function (li) { return li.dataset.key; }).join(',');
                });
            }
        });

        /*
         * Category from the date of birth, the rule of the core (Partecipants/Get-Classes.php):
         * age = year of the last day - year of birth, between the class bounds, for the archer's sex,
         * in the archer's bow (recurve when none). The recorded class is kept only when it fits.
         * Same algorithm as trn_default_category() on the server.
         */
        function fits(c, birth, sex, year) {
            if (c.sex !== -1 && c.sex !== sex) return false;
            if (!birth) return true;
            var age = year - birth;
            return age >= c.from && age <= c.to;
        }
        function defaultCategory(cats, birth, sex, div, cls, year) {
            if (!cats.length) return '';
            div = div || 'CL';
            var bows = [div, null];
            for (var b = 0; b < bows.length; b++) {
                var first = null;
                for (var i = 0; i < cats.length; i++) {
                    var c = cats[i];
                    if (bows[b] !== null && c.div !== bows[b]) continue;
                    if (!fits(c, birth, sex, year)) continue;
                    if (c.cls === cls) return c.div + '|' + c.cls;
                    if (!first) first = c;
                }
                if (first) return first.div + '|' + first.cls;
            }
            return '';
        }

        var catsNode = document.getElementById('trn-cats');
        var createForm = document.getElementById('trn-create');
        if (catsNode && createForm) {
            var cats = JSON.parse(catsNode.textContent);
            var days = parseInt(createForm.dataset.days, 10) || 1;
            var selects = all('select.trn-cat', createForm);
            selects.forEach(function (sel) { sel.addEventListener('change', function () { sel.dataset.touched = '1'; }); });
            var dateInput = createForm.elements.date;
            var fr = createForm.dataset.fr === '1';
            var recompute = function () {
                var d = new Date(dateInput.value + 'T12:00:00Z');
                if (isNaN(d.getTime())) return;
                // French rules: from September on, the next season (trn_season_year() on the server).
                var next = fr && d.getUTCMonth() >= 8 ? 1 : 0;
                d.setUTCDate(d.getUTCDate() + days - 1);
                var year = d.getUTCFullYear() + next;
                selects.forEach(function (sel) {
                    if (sel.dataset.touched) return;
                    var v = defaultCategory(cats, parseInt(sel.dataset.birth, 10) || 0, parseInt(sel.dataset.sex, 10) || 0,
                        sel.dataset.div, sel.dataset.cls, year);
                    if (v) sel.value = v;
                });
            };
            dateInput.addEventListener('change', recompute);
            recompute();
        }

        /* Class of the archer form, from the date of birth. */
        var classNode = document.getElementById('trn-classes');
        var archerForm = document.getElementById('trn-archer-form');
        function fillClass() {
            if (!classNode || !archerForm) return;
            var rules = JSON.parse(classNode.textContent);
            var f = archerForm.elements;
            if (!f.div.value) f.div.value = 'CL';
            var birth = parseInt((f.dob.value || '').slice(0, 4), 10) || 0;
            if (!birth) return;
            var sex = parseInt(f.sex.value, 10) || 0;
            var year = parseInt(archerForm.dataset.year, 10);
            var bowCats = rules.filter(function (r) {
                return !r.divs || (',' + r.divs + ',').indexOf(',' + f.div.value + ',') >= 0;
            }).map(function (r) { return { div: f.div.value, cls: r.cls, sex: r.sex, from: r.from, to: r.to }; });
            var v = defaultCategory(bowCats, birth, sex, f.div.value, f.cls.value, year);
            if (v) f.cls.value = v.split('|')[1];
        }
        if (archerForm) {
            ['dob', 'sex', 'div'].forEach(function (n) { archerForm.elements[n].addEventListener('change', fillClass); });
        }

        /* Licence file search, on the archers page. */
        var look = document.getElementById('trn-lookup');
        if (look) {
            var res = document.getElementById('trn-lookup-res');
            var form = document.getElementById('trn-archer-form');
            var timer = null;
            look.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    var q = look.value.trim();
                    res.innerHTML = '';
                    if (q.length < 2) return;
                    fetch('archers.php?lookup=' + encodeURIComponent(q), { credentials: 'same-origin' })
                        .then(function (r) { return r.json(); })
                        .then(function (j) {
                            res.innerHTML = '';
                            if (j.error !== 0 || !j.rows.length) { res.appendChild(el('p', 'trn-note', t('LookupNone'))); return; }
                            j.rows.forEach(function (row) {
                                var b = el('button', 'trn-btn trn-lookup-row',
                                    row.family + ' ' + row.given + ' - ' + row.code + ' - ' + row.clubname + ' (' + row.div + row.cls + ')');
                                b.type = 'button';
                                b.addEventListener('click', function () {
                                    Object.keys(row).forEach(function (k) {
                                        var f = form.elements[k];
                                        if (f) f.value = row[k];
                                    });
                                    fillClass();
                                    res.innerHTML = '';
                                    look.value = '';
                                });
                                res.appendChild(b);
                            });
                        })
                        .catch(function () { res.appendChild(el('p', 'trn-note', t('LookupNone'))); });
                }, 300);
            });
        }
    }
})();
