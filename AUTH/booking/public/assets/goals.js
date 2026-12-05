// booking/public/goals.php — the goal form: the category in four lists (discipline, bow, distance,
// face) narrowed to what the French set gives the archer's age class in the season chosen, the goal
// already set on that category and season loaded in place, the fields of the discipline (honours
// and points in Beursault, no duels in nature and Beursault), decimals typed with a comma or a point
// shown with the page's separator. Data: window.BK_GOAL (goals.php).
(function () {
    var G = window.BK_GOAL;
    if (!G) return;
    var $ = function (id) { return document.getElementById(id); };
    var sea = $('g-season'), disc = $('g-disc'), bow = $('g-bow'), dist = $('g-dist'), face = $('g-face');
    var fields = ['level', 'comps', 'score', 'bsl_h', 'bsl_p', 'mean', 'arrow', 'win'];
    var keep = G.keep;   // what was typed, after a refused save

    function fill(t, o) {
        return t.replace(/\{\$a\[(\w+)\]\}/g, function (m, k) { return o[k]; }).replace(/\{\$a\}/g, o.v);
    }
    function key() { return [disc.value, bow.value, dist.value, face.value].join('|'); }
    // Entries of a discipline and bow open in the season chosen ('*' = a goal already set).
    function entries(d, b) {
        var x = (G.opts[d] || {})[b], age = G.ages[sea.value] || '', out = [];
        if (!x) return out;
        Object.keys(x.ages).forEach(function (a) {
            if (age === '' || a === age || a === '*') x.ages[a].forEach(function (e) { out.push(e); });
        });
        return out;
    }
    function setOptions(sel, list, value) {
        sel.innerHTML = '';
        list.forEach(function (o) {
            var op = document.createElement('option');
            op.value = o[0]; op.textContent = o[1];
            sel.appendChild(op);
        });
        if (list.some(function (o) { return o[0] === value; })) sel.value = value;
    }
    function fillDiscs(value) {
        var list = [];
        Object.keys(G.discs).forEach(function (d) {
            if (Object.keys(G.opts[d] || {}).some(function (b) { return entries(d, b).length; })) list.push([d, G.discs[d].name]);
        });
        setOptions(disc, list, value);
    }
    function fillBows(value) {
        var list = [];
        Object.keys(G.opts[disc.value] || {}).forEach(function (b) { if (entries(disc.value, b).length) list.push([b, G.opts[disc.value][b].name]); });
        setOptions(bow, list, value);
    }
    function fillDists(value) {
        var seen = {}, list = [];
        entries(disc.value, bow.value).forEach(function (e) {
            if (seen[e.dist]) return;
            seen[e.dist] = 1;
            list.push([String(e.dist), e.dist > 0 ? e.dist + ' m' : G.tx.GoalDistNone]);
        });
        list.sort(function (a, b) { return a[0] - b[0]; });
        setOptions(dist, list, value);
        $('g-w-dist').hidden = list.length === 1 && list[0][0] === '0';
    }
    function fillFaces(value) {
        var seen = {}, list = [];
        entries(disc.value, bow.value).forEach(function (e) {
            if (String(e.dist) !== dist.value || seen[e.face]) return;
            seen[e.face] = 1;
            list.push([e.face, e.label || G.tx.GoalFaceNone]);
        });
        setOptions(face, list, value);
        $('g-w-face').hidden = list.length === 1 && list[0][0] === '';
    }
    // Lists from the discipline down, keeping each value when it is still offered.
    function cascade(from, want) {
        var p = want ? want.split('|') : [disc.value, bow.value, dist.value, face.value];
        if (from <= 0) fillDiscs(p[0]);
        if (from <= 1) fillBows(p[1]);
        if (from <= 2) fillDists(p[2]);
        if (from <= 3) fillFaces(p[3]);
        show();
    }

    function decText(v) {
        var s = String(v).replace(/[\s  ]/g, '').replace(',', '.');
        if (s === '' || !/^\d+(\.\d+)?$/.test(s)) return String(v).trim();
        var n = Math.round(parseFloat(s) * 100) / 100;
        return String(n).replace('.', G.dec);
    }

    function show() {
        var k = key(), d = G.discs[disc.value] || {}, g = G.goals[k + '|' + sea.value], h = G.hist[k];
        if (keep) {
            fields.forEach(function (f) { if ($('g-' + f)) $('g-' + f).value = keep[f] || ''; });
            keep = null;
        } else {
            fields.forEach(function (f) { if ($('g-' + f)) $('g-' + f).value = g ? g[f] : ''; });
            $('g-level_done').checked = !!(g && g.levelDone);
        }
        $('g-tick').hidden = !$('g-level').value;
        $('g-w-score').hidden = !!d.bsl;
        $('g-w-bsl').hidden = !d.bsl;
        $('g-w-mean').hidden = !!d.bsl;
        $('g-duels').hidden = !d.arrow;
        var max = (h && h.max) || d.max || '';
        $('g-score').max = max; $('g-score').min = 0;
        var p = [];
        if (max) p.push(fill(G.tx.GoalSuggMax, { v: max }));
        if (h && h.rec) p.push(fill(G.tx.GoalSuggRec, { v: h.rec }));
        if (h && h.mean) p.push(fill(G.tx.GoalSuggMean, { v: h.mean, s: h.season }));
        $('g-sugg').textContent = p.join(' · ');
        $('g-arrow').setAttribute('placeholder', d.arrow ? fill(G.tx.GoalSuggArrow, { v: d.arrow }) : '');
        var age = G.ages[sea.value] || '';
        $('g-agehint').textContent = age ? fill(G.tx.GoalAgeHint, { v: age }) : G.tx.GoalAgeUnknown;
        $('g-title').textContent = g ? G.tx.GoalEditTitle : G.tx.GoalNew;
        $('g-save').textContent = g ? G.tx.GoalUpdate : G.tx.GoalSave;
        $('g-del').hidden = !g;
        $('g-del-id').value = g ? g.id : '';
        document.querySelectorAll('.bk-goal-row').forEach(function (r) { r.classList.toggle('cur', r.getAttribute('data-goal') === k + '|' + sea.value); });
    }

    sea.addEventListener('change', function () { cascade(0); });
    disc.addEventListener('change', function () { cascade(1); });
    bow.addEventListener('change', function () { cascade(2); });
    dist.addEventListener('change', function () { cascade(3); });
    face.addEventListener('change', show);
    $('g-level').addEventListener('change', function () { $('g-tick').hidden = !this.value; });
    document.querySelectorAll('input[data-dec]').forEach(function (i) {
        i.addEventListener('blur', function () { i.value = decText(i.value); });
    });

    // A goal of the current or next season opens in the form.
    document.querySelectorAll('.bk-goal-row[role=button]').forEach(function (r) {
        function open() {
            var k = r.getAttribute('data-goal'), cut = k.lastIndexOf('|'), s = k.slice(cut + 1);
            if (![].some.call(sea.options, function (o) { return o.value === s; })) return;
            sea.value = s;
            cascade(0, k.slice(0, cut));
            $('bk-goal-form').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        r.addEventListener('click', open);
        r.addEventListener('keydown', function (e) { if (e.key === 'Enter') open(); });
    });

    cascade(0, G.want);
})();
