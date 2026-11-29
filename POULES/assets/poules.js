/*
 * Commentator view of team round-robin pools: live standings, reachable final
 * ranks, statuses and the stakes of each match of the current round.
 *
 * Read only: polls action.php, which sends raw aggregates and matches; every
 * projection is computed here. Texts come from the module's language files
 * through PL.cfg.L (index.php). The team sheet and the match scorecard live in
 * team.js, which hooks in through window.PL.
 */
(function () {
'use strict';
var PL = window.PL = window.PL || {};
var CFG = PL.cfg;
var ACTION = CFG.action;

/* ── Text ─────────────────────────────────────────────────────────────────── */
function t(key, a) {
    var s = CFG.L[key];
    if (s == null) return '[[' + key + ']]';
    if (a == null) return s;
    if (typeof a !== 'object') return s.split('{$a}').join(String(a));
    Object.keys(a).forEach(function (k) { s = s.split('{$a[' + k + ']}').join(String(a[k])); });
    return s;
}
var LANG = String(CFG.locale || 'en').slice(0, 2);

/* Ordinal of a rank, written the way each language writes it (a team is
   feminine in French and Italian, masculine in Spanish). */
function ordParts(n) {
    switch (LANG) {
        case 'fr': return [n, n === 1 ? 're' : 'e'];
        case 'en':
            var m100 = n % 100, m10 = n % 10;
            return [n, (m100 >= 11 && m100 <= 13) ? 'th' : (m10 === 1 ? 'st' : (m10 === 2 ? 'nd' : (m10 === 3 ? 'rd' : 'th')))];
        case 'es': return [n, '.º'];
        case 'it': return [n, 'ª'];
        default: return [n + '.', ''];
    }
}
function ord(n) { var p = ordParts(n); return p[0] + (p[1] ? '<sup>' + p[1] + '</sup>' : ''); }
function ordTxt(n) { var p = ordParts(n); return p[0] + p[1]; }

/* ── Preferences ──────────────────────────────────────────────────────────── */
var DEFAULTS = { q: 4, qlabel: t('DefaultQLabel'), r: 0, refresh: 10, alt: false, sortTarget: false };
var prefs = DEFAULTS;
try { prefs = Object.assign({}, DEFAULTS, JSON.parse(localStorage.getItem('poules_prefs') || '{}')); }
catch (e) {}
function savePrefs() { try { localStorage.setItem('poules_prefs', JSON.stringify(prefs)); } catch (e) {} }

var state = null;      // last server answer
var curKey = new URLSearchParams(location.search).get('ev') || null;

function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

/* ── Analysis of one pool ─────────────────────────────────────────────────── */
function analyze(ev) {
    var win = ev.winPts || 2;
    var E = ev.ends || 4; // ends per match
    var T = ev.teams.map(function (tm) { return Object.assign({}, tm); });
    // tb / tb2 come from the server: sum of ianseo's own per-match tie-breaks,
    // which follow the configured system (sets or cumulative points)
    T.sort(function (x, y) {
        return (y.pts - x.pts) || (y.tb - x.tb) || (y.tb2 - x.tb2) || x.name.localeCompare(y.name);
    });
    T.forEach(function (tm, i) { tm.rank = i + 1; });

    var N = T.length;
    var Q = Math.min(prefs.q, N);
    var safeLine = N - Math.min(prefs.r, N);

    // Refined by the tie-break (set difference, system 5, set matches without
    // draws): a match can only end 6-0…5-4 (teams) or 6-0…6-5 (individuals), so
    // the winner gains +1 to +6 of difference and the loser −1 to −6. For a match
    // IN PROGRESS, the sets already won narrow these bounds (current gap ± 2 ×
    // ends left) and can settle the outcome before the end: those certainties
    // enter the projections.
    var refine = (ev.matchMode === 1 && ev.tieSys === 5 && !ev.tieAllowed);
    var byIdT = {};
    T.forEach(function (tm) { byIdT[tm.id] = tm; });

    var pending = [];
    ev.matches.forEach(function (m) {
        if (m.state === 'done') return;
        var A = byIdT[m.a.id], B = byIdT[m.b.id];
        if (!A || !B) return;
        var r = Math.max(0, E - (m.ep || 0)); // ends left
        var d = (m.a.st || 0) - (m.b.st || 0); // current set gap
        var p = {
            A: A, B: B,
            canA: !refine || d + 2 * r >= 0,   // level at the end → shoot-off → possible
            canB: !refine || 2 * r - d >= 0,
            minA: Math.max(1, d - 2 * r), maxA: Math.min(6, Math.max(1, d + 2 * r)),
            minB: Math.max(1, -d - 2 * r), maxB: Math.min(6, Math.max(1, 2 * r - d))
        };
        if (!p.canA && !p.canB) { p.canA = p.canB = true; } // inconsistent data: open everything
        pending.push(p);
    });
    var allDone = pending.length === 0;

    // Per team: wins still possible / already certain (matches in progress that
    // are settled), and bounds of the final difference.
    T.forEach(function (tm) { tm.winnable = 0; tm.certain = 0; tm._tbUp = 0; tm._tbDn = 0; });
    pending.forEach(function (p) {
        if (p.canA) { p.A.winnable++; p.A._tbUp += p.maxA; } else { p.A._tbUp -= p.minB; }
        if (p.canB) { p.A._tbDn -= p.maxB; } else { p.A.certain++; p.A._tbDn += p.minA; }
        if (p.canB) { p.B.winnable++; p.B._tbUp += p.maxB; } else { p.B._tbUp -= p.minA; }
        if (p.canA) { p.B._tbDn -= p.maxA; } else { p.B.certain++; p.B._tbDn += p.minB; }
    });
    T.forEach(function (tm) {
        tm.maxPts = tm.pts + win * tm.winnable;
        tm.minPts = tm.pts + win * tm.certain;
        tm.maxTb  = tm.tb + tm._tbUp;
        tm.minTb  = tm.tb + tm._tbDn;
    });

    // Best reachable rank: the team wins everything it still can (by the widest
    // margin); the contenders lose everything they can; only the matches BETWEEN
    // contenders (open outcome) are enumerated.
    function bestRankOf(tm) {
        var alwaysAbove = 0, contenders = [];
        T.forEach(function (o) {
            if (o === tm) return;
            if (o.minPts > tm.maxPts) alwaysAbove++;
            else if (o.maxPts >= tm.maxPts) contenders.push(o);
        });
        var simple = 1 + alwaysAbove + (allDone ? T.filter(function (o) {
            return o !== tm && o.pts === tm.maxPts && o.rank < tm.rank;
        }).length : 0);
        if (!refine) return simple;

        var cid = {};
        contenders.forEach(function (o) { cid[o.id] = true; });
        var base = {};
        contenders.forEach(function (o) { base[o.id] = { w: 0, tb: o.tb }; });
        var free = [];
        pending.forEach(function (p) {
            var isA = !!cid[p.A.id], isB = !!cid[p.B.id];
            if (p.A === tm || p.B === tm) {
                var tIsA = (p.A === tm);
                var o = tIsA ? p.B : p.A;
                if (!cid[o.id]) return;
                var tCan = tIsA ? p.canA : p.canB;
                if (tCan) base[o.id].tb -= tIsA ? p.maxA : p.maxB;      // the team wins big
                else { base[o.id].w++; base[o.id].tb += tIsA ? p.minB : p.minA; }
                return;
            }
            if (isA && isB) {
                if (p.canA && p.canB) { free.push(p); return; }
                if (p.canA) { base[p.A.id].w++; base[p.A.id].tb += p.minA; base[p.B.id].tb -= p.maxA; }
                else        { base[p.B.id].w++; base[p.B.id].tb += p.minB; base[p.A.id].tb -= p.maxB; }
                return;
            }
            if (isA) { if (p.canB) base[p.A.id].tb -= p.maxB; else { base[p.A.id].w++; base[p.A.id].tb += p.minA; } }
            else if (isB) { if (p.canA) base[p.B.id].tb -= p.maxA; else { base[p.B.id].w++; base[p.B.id].tb += p.minB; } }
        });
        if (free.length > 12) return simple; // too early in the pool: simple bound

        var best = Infinity, n = free.length;
        for (var mask = 0; mask < (1 << n); mask++) {
            var addW = {}, addTb = {};
            contenders.forEach(function (o) { addW[o.id] = 0; addTb[o.id] = 0; });
            for (var i = 0; i < n; i++) {
                var f = free[i];
                if ((mask >> i) & 1) { addW[f.A.id]++; addTb[f.A.id] += f.minA; addTb[f.B.id] -= f.maxA; }
                else                 { addW[f.B.id]++; addTb[f.B.id] += f.minB; addTb[f.A.id] -= f.maxB; }
            }
            var above = alwaysAbove;
            for (var j = 0; j < contenders.length; j++) {
                var o = contenders[j];
                var pp = o.pts + win * (base[o.id].w + addW[o.id]);
                if (pp > tm.maxPts) above++;
                else if (pp === tm.maxPts) {
                    var tbMin = base[o.id].tb + addTb[o.id];
                    if (tbMin > tm.maxTb) above++;
                    else if (tbMin === tm.maxTb && allDone && o.rank < tm.rank) above++;
                }
            }
            if (above + 1 < best) best = above + 1;
            if (best === alwaysAbove + 1) break;
        }
        return best;
    }

    T.forEach(function (tm) {
        // worst rank (pessimistic: the team loses everything it can lose, the
        // others win everything they can win)
        var worst = 1;
        T.forEach(function (o) {
            if (o === tm) return;
            if (o.maxPts > tm.minPts) worst++;
            else if (o.maxPts === tm.minPts) {
                if (o.remaining === 0 && tm.remaining === 0) { if (o.rank < tm.rank) worst++; }
                else if (!refine || o.maxTb >= tm.minTb) worst++;
            }
        });
        tm.best = bestRankOf(tm);
        tm.worst = worst;
        tm.qSecured = Q > 0 && tm.worst <= Q;
        tm.qOut     = Q > 0 && tm.best > Q;
        tm.qRace    = Q > 0 && !tm.qSecured && !tm.qOut;
        tm.rDoomed  = prefs.r > 0 && tm.best > safeLine;
        tm.rRisk    = prefs.r > 0 && !tm.rDoomed && tm.worst > safeLine;
        tm.canWin   = tm.best === 1;
        tm.firstSecured = tm.worst === 1;
    });
    var byId = {};
    T.forEach(function (tm) { byId[tm.id] = tm; });
    return { teams: T, byId: byId, N: N, Q: Q, safeLine: safeLine, win: win, pending: pending,
             mode: ev.matchMode, tieSys: ev.tieSys, tieSys2: ev.tieSys2 };
}

/* Is the team sure to finish at or above `line` if it beats opp? */
function securedIfWin(a, tm, opp, line) {
    if (line <= 0 || tm.remaining === 0) return false;
    var pw = tm.pts + a.win;
    var worst = 1;
    a.teams.forEach(function (o) {
        if (o === tm) return;
        var oMax = (o === opp) ? o.maxPts - a.win : o.maxPts;
        if (oMax >= pw) worst++;
    });
    return worst <= line;
}

/* ── Stakes of a match of the current round ───────────────────────────────── */
function matchStakes(a, m) {
    var A = a.byId[m.a.id], B = a.byId[m.b.id];
    var out = [], imp = 0, ql = prefs.qlabel;
    if (!A || !B) return { labels: out, imp: 0 };

    if (A.qRace && B.qRace) { out.push({ t: t('StakeDuelQ', ql), hot: 1 }); imp += 3; }
    else if (A.qRace) { out.push({ t: t('StakePlaysQ', { team: A.name, label: ql }), hot: 1 }); imp += 2; }
    else if (B.qRace) { out.push({ t: t('StakePlaysQ', { team: B.name, label: ql }), hot: 1 }); imp += 2; }

    if (A.qRace && securedIfWin(a, A, B, a.Q)) { out.push({ t: t('StakeQIfWin', A.name) }); imp += 1; }
    if (B.qRace && securedIfWin(a, B, A, a.Q)) { out.push({ t: t('StakeQIfWin', B.name) }); imp += 1; }

    if (prefs.r > 0) {
        if (A.rRisk && B.rRisk) { out.push({ t: t('StakeDuelR'), hot: 1 }); imp += 3; }
        else if (A.rRisk) { out.push({ t: t('StakePlaysR', A.name), hot: 1 }); imp += 2; }
        else if (B.rRisk) { out.push({ t: t('StakePlaysR', B.name), hot: 1 }); imp += 2; }
        if (A.rRisk && securedIfWin(a, A, B, a.safeLine)) { out.push({ t: t('StakeRIfWin', A.name) }); imp += 1; }
        if (B.rRisk && securedIfWin(a, B, A, a.safeLine)) { out.push({ t: t('StakeRIfWin', B.name) }); imp += 1; }
    }

    if ((A.canWin && !A.firstSecured) || (B.canWin && !B.firstSecured)) {
        out.push({ t: t('StakeFirst') }); imp += 1;
    }
    return { labels: out, imp: imp };
}

/* ── Rendering ────────────────────────────────────────────────────────────── */
function teamLink(id, name) {
    return '<button type="button" class="pl-tlink" data-team="' + id + '">' + esc(name) + '</button>';
}

function badge(cls, key) { return '<span class="badge ' + cls + '">' + esc(t(key)) + '</span>'; }

function badgeHtml(tm) {
    var b = [];
    if (tm.firstSecured) b.push(badge('b-first', 'BadgeFirst'));
    if (tm.qSecured) b.push(badge('b-q', 'BadgeQualified'));
    else if (tm.qRace) b.push(badge('b-run', 'BadgeRace'));
    if (tm.rDoomed) b.push(badge('b-rel', 'BadgeRelegated'));
    else if (tm.rRisk) b.push(badge('b-thr', 'BadgeThreat'));
    if (!b.length && tm.qOut) b.push(badge('b-out', 'BadgeOut'));
    return b.join(' ');
}

/* label of a tie-break criterion for the ianseo system configured */
function tieLabel(sys, mode) {
    if (sys === 1) return t(mode ? 'TbSetsWon' : 'TbEndsWon');
    if (sys === 2) return t(mode ? 'TbSetsPlus' : 'TbEndsPlus');
    if (sys === 3) return t('TbScore');
    if (sys === 5) return t('TbDiff');
    return t('TbOther');
}
function tieVal(sys, v) { return (sys === 5 && v > 0 ? '+' : '') + v; }

function renderStandings(a) {
    var h = '<table class="pl-std"><thead><tr>' +
        '<th></th><th style="text-align:left">' + esc(t('ColTeam')) + '</th><th>' + esc(t('ColPlayed')) +
        '</th><th>' + esc(t('ColWon')) + '</th><th>' + esc(t('ColLost')) + '</th>' +
        '<th>' + esc(t('ColPts')) + '</th>' +
        '<th title="' + esc(t('Tb1Title')) + '">' + esc(tieLabel(a.tieSys, a.mode)) + '</th>' +
        '<th title="' + esc(t('Tb2Title')) + '">' + esc(tieLabel(a.tieSys2, a.mode)) + '</th>' +
        '<th>' + esc(t('ColMax')) + '</th><th>' + esc(t('ColCanFinish')) + '</th><th></th>' +
        '</tr></thead><tbody>';
    a.teams.forEach(function (tm) {
        var cls = [];
        if (a.Q > 0 && tm.rank <= a.Q) cls.push('z-q');
        if (prefs.r > 0 && tm.rank > a.safeLine) cls.push('z-r');
        if (a.Q > 0 && tm.rank === a.Q) cls.push('sep-q');
        if (prefs.r > 0 && tm.rank === a.safeLine + 1) cls.push('sep-r');
        var range = (tm.best === tm.worst) ? ord(tm.best) : ord(tm.best) + ' – ' + ord(tm.worst);
        if (PL.selected === tm.id) cls.push('pl-sel');
        h += '<tr class="' + cls.join(' ') + '">' +
            '<td class="rg">' + tm.rank + '</td>' +
            '<td class="nm">' + teamLink(tm.id, tm.name) + '</td>' +
            '<td>' + tm.played + '</td><td>' + tm.wins + '</td><td>' + tm.losses + '</td>' +
            '<td class="pts">' + tm.pts + '</td>' +
            '<td>' + tieVal(a.tieSys, tm.tb) + '</td>' +
            '<td>' + tieVal(a.tieSys2, tm.tb2) + '</td>' +
            '<td style="color:#7d8183">' + tm.maxPts + '</td>' +
            '<td class="range">' + range + '</td>' +
            '<td style="text-align:left">' + badgeHtml(tm) + '</td>' +
            '</tr>';
    });
    h += '</tbody></table>';
    document.getElementById('pl-standings').innerHTML = h;
}

function teamCell(a, m, side, cssSide) {
    var tm = a.byId[m[side].id];
    var name = tm ? tm.name : '?';
    var sub = tm ? ordTxt(tm.rank) + ' · ' + t('PtsN', tm.pts) : '';
    return '<div class="' + cssSide + '"><div class="tn">' + (tm ? teamLink(tm.id, name) : esc(name)) + '</div>' +
           '<div class="tsub">' + esc(sub) + '</div></div>';
}

function matchHtml(a, m, withStakes) {
    var live = m.state === 'live';
    var done = m.state === 'done';
    // set matches: set points (the arrow total says little); cumulative
    // matches: the points scored
    var sA = a.mode ? m.a.st : m.a.sc;
    var sB = a.mode ? m.b.st : m.b.sc;
    var mid;
    if (done) {
        var wa = m.a.wl ? 'win' : 'lose', wb = m.b.wl ? 'win' : 'lose';
        mid = '<span class="' + wa + '">' + sA + '</span> – <span class="' + wb + '">' + sB + '</span>';
    } else if (live) {
        mid = '<span class="pl-live-dot"></span>' + sA + ' – ' + sB;
    } else {
        mid = '<span class="vs">' + esc(t('VsShort')) + '</span>';
    }
    var h = '<div class="pl-match' + (live ? ' live' : '') + ' pl-open' +
        '" data-match="' + m.r + ':' + m.a.id + ':' + m.b.id + '" tabindex="0">' +
        '<div class="tgt">' + esc(t('TargetLbl')) + '<br><b>' + esc((m.tg || '').replace(/^0+/, '') || m.tg) + '</b></div>' +
        teamCell(a, m, 'a', 'tA') +
        '<div class="mid">' + mid + '</div>' +
        teamCell(a, m, 'b', 'tB');
    if (withStakes) {
        var s = matchStakes(a, m);
        var inner;
        if (!s.labels.length) inner = '<span class="e e-none">' + esc(t('StakeNone')) + '</span>';
        else inner = s.labels.map(function (l) {
            return '<span class="e' + (l.hot ? ' e-hot' : '') + '">' + (l.hot ? '🔥 ' : '') + esc(l.t) + '</span>';
        }).join('');
        h += '<div class="pl-enjeu">' + inner + '</div>';
        if (PL.h2hHtml) h += PL.h2hHtml(a, m);
        h += '</div>';
        return { html: h, imp: s.imp };
    }
    h += '</div>';
    return { html: h, imp: 0 };
}

function render() {
    if (!state || !state.events.length) {
        document.getElementById('pl-round').textContent = t('NoPools');
        return;
    }
    // event tabs
    var tabs = document.getElementById('pl-tabs');
    tabs.innerHTML = '';
    state.events.forEach(function (ev) {
        var b = document.createElement('button');
        b.className = 'pl-tab' + (ev.key === curKey ? ' cur' : '');
        b.textContent = ev.name;
        b.onclick = function () { curKey = ev.key; if (PL.closeTeam) PL.closeTeam(); render(); };
        tabs.appendChild(b);
    });
    var ev = null;
    state.events.forEach(function (e) { if (e.key === curKey) ev = e; });
    if (!ev) { ev = state.events[0]; curKey = ev.key; render(); return; }

    var a = analyze(ev);
    PL.ev = ev; PL.a = a;

    // round banner
    var rh;
    if (!ev.currentRound) {
        rh = '<b>' + esc(t('PoolDone')) + '</b> <span class="fin">' +
             esc(a.Q > 0 ? t('FinalTopN', { n: a.Q, label: prefs.qlabel }) : t('FinalOnly')) + '</span>';
    } else {
        var nexts = ev.matches.filter(function (m) { return m.r === ev.currentRound; });
        var time = nexts.length ? nexts[0].time : '';
        var liveCount = nexts.filter(function (m) { return m.state === 'live'; }).length;
        rh = '<b>' + esc(t('RoundOf', { r: ev.currentRound, n: ev.totalRounds })) + '</b>' +
             (liveCount ? '<span><span class="pl-live-dot"></span>' + esc(t(liveCount === 1 ? 'LiveCount1' : 'LiveCountN', liveCount)) + '</span>'
                        : (time ? '<span>' + esc(t('StartAt', time)) + '</span>' : '')) +
             (a.Q > 0 ? '<span class="fin">' + esc(t('TopNGo', { n: a.Q, label: prefs.qlabel })) + '</span>' : '') +
             (prefs.r > 0 ? '<span class="fin">' + esc(t('BottomNOut', prefs.r)) + '</span>' : '');
    }
    document.getElementById('pl-round').innerHTML = rh;

    renderStandings(a);

    // current / next round, sorted by decreasing stake
    var nextBox = document.getElementById('pl-next');
    var title = document.getElementById('pl-next-title');
    var sortBtn = document.getElementById('pl-sort');
    if (ev.currentRound) {
        var cur = ev.matches.filter(function (m) { return m.r === ev.currentRound; });
        var anyLive = cur.some(function (m) { return m.state === 'live'; });
        title.textContent = t(anyLive ? 'RoundLive' : 'RoundNext') + ' ' + t(prefs.sortTarget ? 'SortedByTarget' : 'SortedByStake');
        sortBtn.style.display = '';
        sortBtn.textContent = '⇄ ' + t(prefs.sortTarget ? 'SortByStake' : 'SortByTarget');
        var rendered = cur.map(function (m) { return { m: m, r: matchHtml(a, m, true) }; });
        if (prefs.sortTarget) {
            rendered.sort(function (x, y) {
                return (parseInt(x.m.tg, 10) || 0) - (parseInt(y.m.tg, 10) || 0);
            });
        } else {
            rendered.sort(function (x, y) { return y.r.imp - x.r.imp; });
        }
        nextBox.innerHTML = rendered.map(function (x) { return x.r.html; }).join('') ||
            '<div class="pl-empty">' + esc(t('NoMatch')) + '</div>';
    } else {
        sortBtn.style.display = 'none';
        title.textContent = t('RoundLive');
        nextBox.innerHTML = '<div class="pl-empty">' + esc(t('AllDone')) + '</div>';
    }

    // last results: last round entirely shot
    var lastRound = 0;
    for (var r = ev.totalRounds; r >= 1; r--) {
        var ms = ev.matches.filter(function (m) { return m.r === r; });
        if (ms.length && ms.every(function (m) { return m.state === 'done'; })) { lastRound = r; break; }
    }
    var lastBox = document.getElementById('pl-last');
    if (lastRound) {
        var ms2 = ev.matches.filter(function (m) { return m.r === lastRound; });
        lastBox.innerHTML = '<div class="pl-empty" style="padding:8px 12px 0">' + esc(t('RoundN', lastRound)) + '</div>' +
            ms2.map(function (m) { return matchHtml(a, m, false).html; }).join('');
    } else {
        lastBox.innerHTML = '<div class="pl-empty">' + esc(t('NoRoundDone')) + '</div>';
    }

    document.getElementById('pl-foot').textContent = t('Foot', { time: state.now, s: prefs.refresh });
    if (PL.onRender) PL.onRender(ev, a);
}

/* ── Loading cycle ────────────────────────────────────────────────────────── */
function load() {
    fetch(ACTION, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { state = d; render(); })
        .catch(function () { /* keep what is shown */ });
}
var refreshTimer = null, altTimer = null;
function arm() {
    if (refreshTimer) clearInterval(refreshTimer);
    refreshTimer = setInterval(load, Math.max(3, prefs.refresh) * 1000);
    if (altTimer) clearInterval(altTimer);
    if (prefs.alt) altTimer = setInterval(function () {
        // a team sheet open pins the pool it belongs to
        if (!state || state.events.length < 2 || PL.selected) return;
        var idx = state.events.findIndex(function (e) { return e.key === curKey; });
        curKey = state.events[(idx + 1) % state.events.length].key;
        render();
    }, 20000);
}

/* ── Settings ─────────────────────────────────────────────────────────────── */
var panel = document.getElementById('pl-prefs');
document.getElementById('pl-gear').onclick = function () { panel.classList.toggle('open'); };
document.getElementById('pl-sort').onclick = function () {
    prefs.sortTarget = !prefs.sortTarget;
    savePrefs(); render();
};
function bindPref(id, key, isNum, isBool) {
    var el = document.getElementById(id);
    if (isBool) el.checked = !!prefs[key]; else el.value = prefs[key];
    el.onchange = function () {
        prefs[key] = isBool ? el.checked : (isNum ? parseInt(el.value, 10) || 0 : el.value);
        savePrefs(); arm(); render();
    };
}
bindPref('pf-q', 'q', true);
bindPref('pf-qlabel', 'qlabel');
bindPref('pf-r', 'r', true);
bindPref('pf-refresh', 'refresh', true);
bindPref('pf-alt', 'alt', false, true);

setInterval(function () {
    document.getElementById('pl-clock').textContent = new Date().toLocaleTimeString(CFG.locale);
}, 1000);

PL.t = t; PL.esc = esc; PL.ord = ord; PL.ordTxt = ordTxt; PL.prefs = function () { return prefs; };
PL.render = render;
PL.state = function () { return state; };
load();
arm();
})();
