/*
 * Team sheet of the commentator view: everything worth saying about one team.
 *
 * "In this pool" is computed from what action.php already sends (standings,
 * matches, arrows); "Potential" comes from potential.php, loaded once per pool
 * and kept a few minutes: the archers' past scores, the club's past results and
 * the earlier meetings of two teams, read only from the reference competitions
 * chosen for this competition (refs.php).
 *
 * Projections follow the rule of the rest of the page: never a false guarantee.
 */
(function () {
'use strict';

var PL = window.PL;
var CFG = PL.cfg;
var POT_TTL = 5 * 60 * 1000;

var pot = {};          // pool key → { data, at, loading }
var tab = 'pool';
var panel = null;

/* ── Text ─────────────────────────────────────────────────────────────────── */
function t(key, a) {
    var s = CFG.L[key];
    if (s == null) return '[[' + key + ']]';
    if (a == null) return s;
    if (typeof a !== 'object') return s.split('{$a}').join(String(a));
    Object.keys(a).forEach(function (k) { s = s.split('{$a[' + k + ']}').join(String(a[k])); });
    return s;
}
function esc(s) { return PL.esc(s); }
function num(v, d) {
    if (v == null || isNaN(v)) return '–';
    return Number(v).toLocaleString(CFG.locale, { minimumFractionDigits: d, maximumFractionDigits: d });
}
function signed(v, d) { return (v > 0 ? '+' : '') + num(v, d); }
function pct(n, d) {
    return d ? (n / d).toLocaleString(CFG.locale, { style: 'percent', maximumFractionDigits: 0 }) : '–';
}
function ord(n) { return PL.ordTxt(n); }
function plural(n, one, many) { return t(n === 1 ? one : many, n); }
function fmtDate(d) {
    if (!d) return '';
    var p = String(d).split('-');
    return p.length === 3 ? new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString(CFG.locale) : d;
}

/* ── Statistics of one team in the pool ───────────────────────────────────── */
function endsOf(side, E) {
    var out = [], ar = side.ar || [];
    for (var i = 0; i * E < ar.length; i++) {
        var sl = ar.slice(i * E, (i + 1) * E);
        if (sl.length < E || sl.some(function (v) { return v == null; })) break;
        out.push(sl.reduce(function (s, v) { return s + v; }, 0));
    }
    return out;
}

function teamStats(ev, a, id) {
    var E = ev.arrows || 6;
    var setMode = a.mode === 1;
    var s = {
        list: [], arrows: 0, score: 0, tens: 0, x: 0, low: 0,
        ends: 0, endScore: 0, best: null, worst: null,
        endW: 0, endT: 0, endL: 0, firstW: 0, firstN: 0,
        closeW: 0, closeL: 0, comeback: 0, blown: 0, soW: 0, soL: 0,
        setsFor: 0, setsAg: 0, ptsFor: 0, ptsAg: 0, done: 0
    };
    ev.matches.forEach(function (m) {
        var side = m.a.id === id ? 'a' : (m.b.id === id ? 'b' : null);
        if (!side) return;
        var me = m[side], op = m[side === 'a' ? 'b' : 'a'];
        var opp = a.byId[op.id];
        var row = { m: m, me: me, op: op, opp: opp, won: m.state === 'done' && !!me.wl, tie: false, avg: null };
        if (m.state === 'done' && !me.wl && !op.wl && !me.irm && !op.irm) row.tie = true;
        s.list.push(row);
        if (m.state === 'todo') return;

        var cnt = 0, sum = 0;
        (me.ar || []).forEach(function (v) {
            if (v == null) return;
            cnt++; sum += v;
            if (v >= 10) s.tens++;
            if (v <= 7) s.low++;
        });
        s.arrows += cnt; s.score += sum; s.x += me.x || 0;
        row.avg = cnt ? sum / cnt : null;

        var mine = endsOf(me, E), theirs = endsOf(op, E);
        mine.forEach(function (v, i) {
            s.ends++; s.endScore += v;
            if (!s.best || v > s.best.v) s.best = { v: v, opp: opp, r: m.r };
            if (!s.worst || v < s.worst.v) s.worst = { v: v, opp: opp, r: m.r };
            if (i < theirs.length) {
                if (v > theirs[i]) s.endW++; else if (v < theirs[i]) s.endL++; else s.endT++;
                if (i === 0) { s.firstN++; if (v > theirs[i]) s.firstW++; }
            }
        });

        if (m.state !== 'done') return;
        s.done++;
        s.setsFor += me.st; s.setsAg += op.st; s.ptsFor += me.sc; s.ptsAg += op.sc;
        var so = (me.sor || 0) + (op.sor || 0) > 0 || me.so || op.so;
        if (so) { if (me.wl) s.soW++; else if (op.wl) s.soL++; }
        var close = so || (setMode ? Math.abs(me.st - op.st) <= 2 : Math.abs(me.sc - op.sc) <= 3);
        if (close && !row.tie) { if (me.wl) s.closeW++; else s.closeL++; }

        // trailing or leading at some point before the end of the match
        var cm = setMode ? (me.ep || []) : mine, co = setMode ? (op.ep || []) : theirs;
        var n = Math.min(cm.length, co.length), am = 0, ao = 0, behind = false, ahead = false;
        for (var i = 0; i < n - 1; i++) {
            am += cm[i]; ao += co[i];
            if (am < ao) behind = true;
            if (am > ao) ahead = true;
        }
        if (me.wl && behind) s.comeback++;
        if (op.wl && ahead) s.blown++;
    });
    s.list.sort(function (x, y) { return x.m.r - y.m.r; });
    s.avg = s.arrows ? s.score / s.arrows : null;
    s.endAvg = s.ends ? s.endScore / s.ends : null;
    return s;
}

/* Rank of every team by points per arrow in this pool. */
function shootingRanks(ev, a) {
    var avg = {};
    a.teams.forEach(function (tm) { avg[tm.id] = { s: 0, n: 0 }; });
    ev.matches.forEach(function (m) {
        if (m.state === 'todo') return;
        [m.a, m.b].forEach(function (side) {
            if (!avg[side.id]) return;
            (side.ar || []).forEach(function (v) { if (v != null) { avg[side.id].s += v; avg[side.id].n++; } });
        });
    });
    var list = a.teams.filter(function (tm) { return avg[tm.id].n > 0; })
        .map(function (tm) { return { id: tm.id, v: avg[tm.id].s / avg[tm.id].n }; })
        .sort(function (x, y) { return y.v - x.v; });
    var out = {};
    list.forEach(function (x, i) { out[x.id] = { rank: i + 1, avg: x.v, of: list.length }; });
    return out;
}

/*
 * Fewest wins guaranteeing a final rank at or above `line`, whatever every other
 * result. Pessimistic: equal points count against the team, the other teams win
 * everything they still can, and the opponents the team beats are the ones whose
 * defeat matters least to it. Null when even winning everything is not enough.
 */
function winsNeeded(a, tm, line) {
    var mine = a.pending.filter(function (p) { return p.A === tm || p.B === tm; }).map(function (p) {
        var isA = p.A === tm;
        return { o: isA ? p.B : p.A, canW: isA ? p.canA : p.canB, canL: isA ? p.canB : p.canA };
    });
    var forced = mine.filter(function (x) { return !x.canL; }).length;
    var free = mine.filter(function (x) { return x.canW && x.canL; });
    var freeIds = {};
    free.forEach(function (x) { freeIds[x.o.id] = true; });
    for (var k = forced; k <= forced + free.length; k++) {
        var p = tm.pts + a.win * k, above = 0, zeroLoss = 0;
        a.teams.forEach(function (o) {
            if (o === tm) return;
            var up = o.maxPts >= p;
            if (up) above++;
            if (freeIds[o.id] && !(up && o.maxPts - a.win < p)) zeroLoss++;
        });
        above -= Math.max(0, (k - forced) - zeroLoss);
        if (1 + above <= line) return k;
    }
    return null;
}

function remainingOf(a, tm) {
    return a.pending.filter(function (p) { return p.A === tm || p.B === tm; }).length;
}

/* ── "In this pool" tab ───────────────────────────────────────────────────── */
function sayings(ev, a, tm) {
    var out = [], prefs = PL.prefs(), R = remainingOf(a, tm);
    var ql = prefs.qlabel;
    var need = function (k) {
        return { wins: plural(k, 'Wins1', 'WinsN'), left: plural(R, 'Left1', 'LeftN'), label: ql };
    };
    if (!R) {
        out.push({ t: t('SayDone', ord(tm.rank)) });
        return out;
    }
    if (a.Q > 0) {
        if (tm.qSecured) out.push({ t: t('SayQualified', ql) });
        else if (tm.qOut) out.push({ t: t('SayQualOut', ql) });
        else {
            var k = winsNeeded(a, tm, a.Q);
            if (k == null) out.push({ t: t('SayQualDepends', ql), hot: 1 });
            else out.push({ t: t(k === R ? 'SayQualAll' : 'SayQualWins', need(k)), hot: 1 });
        }
    }
    if (tm.firstSecured) out.push({ t: t('SayFirstSecured') });
    else if (tm.canWin) {
        var k1 = winsNeeded(a, tm, 1);
        out.push({ t: k1 == null ? t('SayFirstDepends') : t(k1 === R ? 'SayFirstAll' : 'SayFirstWins', need(k1)) });
    }
    if (prefs.r > 0) {
        if (tm.rDoomed) out.push({ t: t('SayRelegated'), hot: 1 });
        else if (tm.rRisk) {
            var k2 = winsNeeded(a, tm, a.safeLine);
            out.push({ t: k2 == null ? t('SaySafeDepends') : t(k2 === R ? 'SaySafeAll' : 'SaySafeWins', need(k2)), hot: 1 });
        }
    }
    return out;
}

function formHtml(s) {
    var seq = s.list.filter(function (x) { return x.m.state !== 'todo'; });
    if (!seq.length) return '';
    return '<span class="pt-form">' + seq.map(function (x) {
        var c = x.m.state === 'live' ? 'live' : (x.tie ? 't' : (x.won ? 'w' : 'l'));
        var l = x.m.state === 'live' ? '•' : t(x.tie ? 'FormT' : (x.won ? 'FormW' : 'FormL'));
        return '<i class="' + c + '" title="' + esc(t('RoundN', x.m.r) + ' · ' + (x.opp ? x.opp.name : '')) + '">' + esc(l) + '</i>';
    }).join('') + '</span>';
}

function streakText(s) {
    var done = s.list.filter(function (x) { return x.m.state === 'done' && !x.tie; });
    if (!done.length) return '';
    var last = done[done.length - 1].won, n = 0;
    for (var i = done.length - 1; i >= 0 && done[i].won === last; i--) n++;
    if (n < 2) return '';
    return plural(n, last ? 'StreakWin1' : 'StreakLoss1', last ? 'StreakWinN' : 'StreakLossN');
}

function kv(label, value) { return '<div><span>' + esc(label) + '</span><b>' + value + '</b></div>'; }

function scoreOf(a, me, op) {
    return a.mode === 1 ? me.st + '–' + op.st : me.sc + '–' + op.sc;
}

function poolTab(ev, a, tm) {
    var s = teamStats(ev, a, tm.id);
    var shoot = shootingRanks(ev, a);
    var h = '';

    h += '<p class="pt-big"><b>' + esc(ord(tm.rank)) + '</b> · ' + esc(t('PtsN', tm.pts)) + ' · ' +
         esc(t('RecordWL', { w: tm.wins, l: tm.losses })) + (tm.ties ? ' · ' + esc(t('TiesN', tm.ties)) : '') + '</p>';
    if (tm.best !== tm.worst) {
        h += '<p class="pt-muted">' + esc(t('CanFinish', ord(tm.best) + ' – ' + ord(tm.worst))) + ' · ' +
             esc(t('MaxPts', tm.maxPts)) + '</p>';
    }

    h += '<h4>' + esc(t('HStakes')) + '</h4>';
    sayings(ev, a, tm).forEach(function (x) { h += '<p class="pt-say' + (x.hot ? ' hot' : '') + '">' + esc(x.t) + '</p>'; });

    var form = formHtml(s);
    if (form) {
        h += '<h4>' + esc(t('HForm')) + '</h4><p>' + form + '</p>';
        var st = streakText(s);
        if (st) h += '<p class="pt-say">' + esc(st) + '</p>';
    }

    if (s.arrows) {
        h += '<h4>' + esc(t('HShooting')) + '</h4><div class="pt-kv">';
        h += kv(t('KAvgArrow'), num(s.avg, 2));
        if (s.endAvg != null) h += kv(t('KAvgEnd'), num(s.endAvg, 1));
        h += kv(t('KTens'), pct(s.tens, s.arrows) + (s.x ? ' <span class="pt-muted">(' + esc(t('XN', s.x)) + ')</span>' : ''));
        h += kv(t('KLow'), pct(s.low, s.arrows));
        if (s.best) h += kv(t('KBestEnd'), s.best.v + ' <span class="pt-muted">' + esc(s.best.opp ? s.best.opp.name : '') + '</span>');
        if (s.worst) h += kv(t('KWorstEnd'), s.worst.v + ' <span class="pt-muted">' + esc(s.worst.opp ? s.worst.opp.name : '') + '</span>');
        if (s.endW + s.endT + s.endL) h += kv(t('KEnds'), esc(t('EndsWTL', { w: s.endW, t: s.endT, l: s.endL })));
        if (s.firstN) h += kv(t('KFirstEnd'), pct(s.firstW, s.firstN));
        if (s.done) {
            h += a.mode === 1
                ? kv(t('KSets'), s.setsFor + '–' + s.setsAg)
                : kv(t('KPoints'), num(s.ptsFor / s.done, 0) + '–' + num(s.ptsAg / s.done, 0));
        }
        h += '</div>';

        var sh = shoot[tm.id];
        if (sh) {
            var gap = tm.rank - sh.rank;
            var key = gap >= 3 ? 'SayShootBetter' : (gap <= -3 ? 'SayShootWorse' : 'SayShootSame');
            var shootTxt = sh.rank === 1 ? t('BestAvg') : t('NthAvg', ord(sh.rank));
            h += '<p class="pt-say">' + esc(t(key, { shoot: shootTxt, rank: ord(tm.rank) })) + '</p>';
        }
    }

    if (s.done) {
        h += '<h4>' + esc(t('HCharacter')) + '</h4>';
        var any = false;
        if (s.closeW + s.closeL) { any = true; h += '<p class="pt-say">' + esc(t('SayClose', { w: s.closeW, l: s.closeL })) + '</p>'; }
        if (s.comeback) { any = true; h += '<p class="pt-say">' + esc(plural(s.comeback, 'SayComeback1', 'SayComebackN')) + '</p>'; }
        if (s.blown) { any = true; h += '<p class="pt-say">' + esc(plural(s.blown, 'SayBlown1', 'SayBlownN')) + '</p>'; }
        if (s.soW + s.soL) { any = true; h += '<p class="pt-say">' + esc(t('SayShootOff', { w: s.soW, l: s.soL })) + '</p>'; }
        if (!any) h += '<p class="pt-note">' + esc(t('NothingSpecial')) + '</p>';
    }

    var played = s.list.filter(function (x) { return x.m.state !== 'todo'; });
    if (played.length) {
        h += '<h4>' + esc(t('HPlayed')) + '</h4><table class="pt-tbl"><thead><tr><th>' + esc(t('ColRound')) +
             '</th><th>' + esc(t('ColOpponent')) + '</th><th>' + esc(t('ColScore')) + '</th><th>' + esc(t('ColAvg')) + '</th></tr></thead><tbody>';
        played.forEach(function (x) {
            var cls = x.m.state === 'live' ? '' : (x.tie ? '' : (x.won ? 'w' : 'l'));
            h += '<tr class="pl-open" data-match="' + x.m.r + ':' + x.m.a.id + ':' + x.m.b.id + '"><td>' + x.m.r + '</td><td>' + oppLink(x.opp) + '</td><td class="n ' + cls + '">' +
                 (x.m.state === 'live' ? '<span class="pl-live-dot"></span>' : '') + scoreOf(a, x.me, x.op) +
                 '</td><td class="n">' + num(x.avg, 2) + '</td></tr>';
        });
        h += '</tbody></table>';
    }

    var todo = s.list.filter(function (x) { return x.m.state === 'todo'; });
    if (todo.length) {
        h += '<h4>' + esc(t('HRemaining')) + '</h4><table class="pt-tbl"><thead><tr><th>' + esc(t('ColRound')) +
             '</th><th>' + esc(t('ColTime')) + '</th><th>' + esc(t('ColOpponent')) + '</th><th>' + esc(t('ColOppRank')) + '</th></tr></thead><tbody>';
        var sumRank = 0;
        todo.forEach(function (x) {
            sumRank += x.opp ? x.opp.rank : 0;
            h += '<tr><td>' + x.m.r + '</td><td>' + esc(x.m.time || '') + '</td><td>' + oppLink(x.opp) +
                 '</td><td class="n">' + (x.opp ? esc(ord(x.opp.rank)) + ' · ' + esc(t('PtsN', x.opp.pts)) : '') + '</td></tr>';
        });
        h += '</tbody></table>';
        var mean = sumRank / todo.length, mid = (a.N + 1) / 2;
        var key = mean < mid - a.N / 6 ? 'SayCalendarHard' : (mean > mid + a.N / 6 ? 'SayCalendarEasy' : 'SayCalendarMid');
        h += '<p class="pt-say">' + esc(t(key, num(mean, 1))) + '</p>';
    }
    return h;
}

function oppLink(o) {
    return o ? '<button type="button" class="pl-tlink" data-team="' + o.id + '">' + esc(o.name) + '</button>' : '?';
}

/* ── "Potential" tab ──────────────────────────────────────────────────────── */
function refsLine(d) {
    var names = d.refs.tours.map(function (x) { return x.name; });
    if (d.refs.current) names.unshift(t('ThisCompetition'));
    var h = '<div class="pt-refs">' + (names.length ? esc(t('BasedOn', names.join(' · '))) : esc(t('NoRefs'))) +
            ' <button type="button" class="pt-btn" data-refs="1">' + esc(t('ChooseRefs')) + '</button></div>';
    if (!d.refs.saved && d.refs.tours.length) h += '<p class="pt-note">' + esc(t('RefsSuggested')) + '</p>';
    return h;
}

function natText(n) {
    if (!n) return '';
    var parts = [];
    if (n.ti) parts.push(t('NatOutdoor', { rank: n.ti.rank, of: n.ti.of, avg: n.ti.avg }));
    if (n.s) parts.push(t('NatIndoor', { rank: n.s.rank, of: n.s.of, avg: n.s.avg }));
    return parts.join(' · ');
}

function potentialTab(ev, a, tm) {
    var entry = pot[ev.key];
    if (!entry || !entry.data) return '<p class="pt-note">' + esc(t('Loading')) + '</p>';
    var d = entry.data;
    if (d.error) return '<p class="pt-note">' + esc(d.msg || t('LoadError')) + '</p>';
    var td = d.teams[tm.id];
    var h = refsLine(d);
    if (!td) return h + '<p class="pt-note">' + esc(t('NoData')) + '</p>';

    h += '<h4>' + esc(t('HPotential')) + '</h4>';
    if (td.potential != null) {
        var key = td.known < d.maxPerson ? 'PotPartial' : 'PotFull';
        h += '<p class="pt-big"><b>' + num(td.potential, 2) + '</b> ' + esc(t('PerArrow')) + '</p>';
        h += '<p class="pt-say">' + esc(t(key, { n: td.known, of: d.maxPerson })) +
             (td.potRank ? ' ' + esc(t('PotRank', { rank: ord(td.potRank), of: d.potCount })) : '') + '</p>';
        var s = teamStats(ev, a, tm.id);
        if (s.avg != null) {
            var diff = s.avg - td.potential;
            var k2 = diff >= 0.1 ? 'SayAbovePot' : (diff <= -0.1 ? 'SayBelowPot' : 'SayAtPot');
            h += '<p class="pt-say' + (Math.abs(diff) >= 0.2 ? ' hot' : '') + '">' +
                 esc(t(k2, { avg: num(s.avg, 2), diff: signed(diff, 2) })) + '</p>';
        }
    } else {
        h += '<p class="pt-note">' + esc(t('PotUnknown')) + '</p>';
    }

    h += '<h4>' + esc(t('HArchers')) + '</h4>';
    if (!td.archers.length) h += '<p class="pt-note">' + esc(t('NoArchers')) + '</p>';
    td.archers.slice().sort(function (x, y) {
        return (y.declared - x.declared) || ((y.mean || 0) - (x.mean || 0));
    }).forEach(function (ar, i) {
        var head = (ar.declared ? '<span class="pt-star" title="' + esc(t('Declared')) + '">★</span> ' : '') +
                   '<b>' + esc(ar.name) + '</b> <span class="pt-muted">' + esc(ar.cls) + '</span> · ' +
                   (ar.mean != null ? esc(t('ArcherAvg', { mean: num(ar.mean, 2), best: num(ar.best, 2) })) : '<span class="pt-muted">' + esc(t('NoRounds')) + '</span>');
        var nat = natText(ar.nat);
        h += '<details class="pt-arch" data-k="ar' + i + '"><summary>' + head +
             (nat ? '<br><span class="pt-muted">' + esc(nat) + '</span>' : '') + '</summary>';
        if (ar.rounds.length) {
            h += '<table class="pt-tbl"><tbody>';
            ar.rounds.forEach(function (r) {
                h += '<tr><td>' + esc(r.current ? t('ThisCompetition') : r.name) + '<br><span class="pt-muted">' + esc(fmtDate(r.date)) +
                     '</span></td><td class="n">' + r.score + ' / ' + r.hits + '</td><td class="n">' + num(r.avg, 2) +
                     '</td><td class="n">' + (r.rank ? esc(ord(r.rank)) : '') + '</td></tr>';
            });
            h += '</tbody></table>';
        }
        h += '</details>';
    });

    h += '<h4>' + esc(t('HHistory')) + '</h4>';
    if (!td.history.length) h += '<p class="pt-note">' + esc(t('NoHistory')) + '</p>';
    else {
        h += '<table class="pt-tbl"><thead><tr><th>' + esc(t('ColCompetition')) + '</th><th>' + esc(t('ColRank')) +
             '</th><th>' + esc(t('ColRecord')) + '</th><th>' + esc(t('ColAvg')) + '</th></tr></thead><tbody>';
        td.history.forEach(function (x) {
            h += '<tr><td>' + esc(x.name) + '<br><span class="pt-muted">' + esc(x.event) + ' · ' + esc(fmtDate(x.date)) +
                 '</span></td><td class="n">' + (x.rank ? esc(ord(x.rank)) + (x.of ? ' / ' + x.of : '') : '–') +
                 '</td><td class="n">' + (x.won + x.lost ? esc(t('RecordWL', { w: x.won, l: x.lost })) : '–') +
                 '</td><td class="n">' + num(x.avg, 2) + '</td></tr>';
        });
        h += '</tbody></table>';
    }

    var meet = meetingsOf(d, tm.id, a);
    h += '<h4>' + esc(t('HMeetings')) + '</h4>';
    if (!meet.length) h += '<p class="pt-note">' + esc(t('NoMeetings')) + '</p>';
    meet.forEach(function (x) {
        h += '<p class="pt-say">' + oppLink(x.opp) + ' — ' + esc(t('MeetSummary', { n: x.list.length, w: x.w, l: x.l })) + '</p>';
        h += '<table class="pt-tbl"><tbody>';
        x.list.forEach(function (g) {
            var mine = g.a === td.code;
            var res = g.winner === td.code;
            var sc = (g.sa + g.sb) ? (mine ? g.sa + '–' + g.sb : g.sb + '–' + g.sa) : (mine ? g.pa + '–' + g.pb : g.pb + '–' + g.pa);
            h += '<tr><td>' + esc(g.name) + '<br><span class="pt-muted">' + esc(g.event) + (g.stage ? ' · ' + esc(g.stage) : '') +
                 '</span></td><td class="n ' + (res ? 'w' : 'l') + '">' + sc + (g.so ? ' ' + esc(t('SO')) : '') + '</td></tr>';
        });
        h += '</tbody></table>';
    });
    return h;
}

function codeOf(d, id) { return d.teams[id] ? d.teams[id].code : ''; }

function meetingsOf(d, id, a) {
    var me = codeOf(d, id), out = [];
    if (!me) return out;
    a.teams.forEach(function (o) {
        if (o.id === id) return;
        var oc = codeOf(d, o.id);
        if (!oc) return;
        var list = d.h2h[me < oc ? me + '|' + oc : oc + '|' + me];
        if (!list || !list.length) return;
        var w = list.filter(function (g) { return g.winner === me; }).length;
        out.push({ opp: o, list: list, w: w, l: list.length - w });
    });
    return out;
}

/* Earlier meetings line under a match card of the current round. */
PL.h2hHtml = function (a, m) {
    var ev = PL.ev, entry = ev && pot[ev.key];
    if (!entry || !entry.data || entry.data.error) return '';
    var d = entry.data, A = a.byId[m.a.id], B = a.byId[m.b.id];
    var ca = codeOf(d, m.a.id), cb = codeOf(d, m.b.id);
    if (!A || !B || !ca || !cb) return '';
    var list = d.h2h[ca < cb ? ca + '|' + cb : cb + '|' + ca];
    if (!list || !list.length) return '';
    var wa = list.filter(function (g) { return g.winner === ca; }).length;
    var last = list[0];
    var first = last.winner === last.a;
    var sc = (last.sa + last.sb)
        ? (first ? last.sa + '–' + last.sb : last.sb + '–' + last.sa)
        : (first ? last.pa + '–' + last.pb : last.pb + '–' + last.pa);
    var lastWinner = last.winner === ca ? A.name : B.name;
    return '<div class="pl-h2h">' + esc(t('H2HLine', {
        n: list.length, a: A.name, wa: wa, b: B.name, wb: list.length - wa,
        comp: last.name, winner: lastWinner, score: sc
    })) + '</div>';
};

/* ── Loading ──────────────────────────────────────────────────────────────── */
function ensurePot(key, force) {
    var e = pot[key];
    if (e && e.loading) return;
    if (e && e.data && !force && Date.now() - e.at < POT_TTL) return;
    pot[key] = { data: e ? e.data : null, at: e ? e.at : 0, loading: true };
    fetch(CFG.potential + '?key=' + encodeURIComponent(key), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { pot[key] = { data: d, at: Date.now(), loading: false }; PL.render(); })
        .catch(function () {
            pot[key] = { data: e ? e.data : { error: 1, msg: t('LoadError') }, at: Date.now(), loading: false };
            PL.render();
        });
}

/* ── Panel ────────────────────────────────────────────────────────────────── */
function buildPanel() {
    panel = document.createElement('aside');
    panel.id = 'pl-team';
    panel.hidden = true;
    panel.setAttribute('aria-live', 'polite');
    panel.innerHTML = '<div class="pt-head"><h3 id="pt-name"></h3>' +
        '<button type="button" class="pt-close" id="pt-close" title="' + esc(t('Close')) + '">✕</button></div>' +
        '<div class="pt-tabs"><button type="button" class="pt-tab" data-tab="pool">' + esc(t('TabPool')) + '</button>' +
        '<button type="button" class="pt-tab" data-tab="pot">' + esc(t('TabPotential')) + '</button></div>' +
        '<div class="pt-body" id="pt-body"></div>';
    document.body.appendChild(panel);
    document.getElementById('pt-close').onclick = closeTeam;
    panel.querySelectorAll('.pt-tab').forEach(function (b) {
        b.onclick = function () { tab = b.dataset.tab; document.getElementById('pt-body').scrollTop = 0; renderPanel(); };
    });
}

function renderPanel() {
    if (!panel || PL.selected == null) return;
    var ev = PL.ev, a = PL.a;
    var tm = a && a.byId[PL.selected];
    if (!tm) { closeTeam(); return; }
    document.getElementById('pt-name').innerHTML = esc(tm.name) +
        '<span class="pt-sub">' + esc(ev.name) + (tm.code ? ' · ' + esc(tm.code) : '') + '</span>';
    panel.querySelectorAll('.pt-tab').forEach(function (b) { b.classList.toggle('cur', b.dataset.tab === tab); });

    var body = document.getElementById('pt-body');
    var top = body.scrollTop, open = {};
    body.querySelectorAll('details[data-k]').forEach(function (x) { if (x.open) open[x.dataset.k] = true; });
    body.innerHTML = tab === 'pot' ? potentialTab(ev, a, tm) : poolTab(ev, a, tm);
    body.querySelectorAll('details[data-k]').forEach(function (x) { if (open[x.dataset.k]) x.open = true; });
    body.scrollTop = top;
}

function openTeam(id) {
    if (!panel) buildPanel();
    if (PL.selected !== id) tab = tab || 'pool';
    PL.selected = id;
    panel.hidden = false;
    document.getElementById('pt-body').scrollTop = 0;
    PL.render();
}

function closeTeam() {
    if (PL.selected == null) return;
    PL.selected = null;
    if (panel) panel.hidden = true;
    PL.render();
}
PL.closeTeam = closeTeam;

PL.onRender = function (ev) {
    ensurePot(ev.key);
    renderPanel();
    renderMatch();
};

/* ── Reference competitions dialog ────────────────────────────────────────── */
var dlg = null, dlgState = null;

function openRefs() {
    if (!dlg) {
        dlg = document.createElement('div');
        dlg.id = 'pl-refs';
        dlg.hidden = true;
        dlg.innerHTML = '<div class="pr-box" role="dialog" aria-modal="true" aria-labelledby="pr-title">' +
            '<h3 id="pr-title">' + esc(t('RefsTitle')) + '</h3><div class="pr-body" id="pr-body"></div>' +
            '<div class="pr-foot"><span class="pr-msg" id="pr-msg"></span>' +
            '<button type="button" class="pt-btn" id="pr-cancel">' + esc(t('Cancel')) + '</button>' +
            '<button type="button" class="pt-btn primary" id="pr-save">' + esc(t('Save')) + '</button></div></div>';
        document.body.appendChild(dlg);
        dlg.addEventListener('click', function (e) { if (e.target === dlg) closeRefs(); });
        document.getElementById('pr-cancel').onclick = closeRefs;
        document.getElementById('pr-save').onclick = saveRefs;
    }
    dlg.hidden = false;
    document.getElementById('pr-msg').textContent = '';
    document.getElementById('pr-body').innerHTML = '<p>' + esc(t('Loading')) + '</p>';
    fetch(CFG.refs, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.error) throw new Error(d.msg);
            dlgState = { canEdit: d.canEdit, token: d.token, picked: {}, known: {} };
            d.selected.forEach(function (x) { dlgState.picked[x.code] = true; dlgState.known[x.code] = x; });
            d.candidates.forEach(function (x) { dlgState.known[x.code] = x; });
            renderRefs(d);
        })
        .catch(function () { document.getElementById('pr-body').innerHTML = '<p>' + esc(t('LoadError')) + '</p>'; });
}

function refRow(x) {
    var meta = [fmtDate(x.date), x.type || '', x.clubs ? plural(x.clubs, 'SharedClubs1', 'SharedClubsN') : '']
        .filter(Boolean).join(' · ');
    return '<label><input type="checkbox" value="' + esc(x.code) + '"' + (dlgState.picked[x.code] ? ' checked' : '') +
           (dlgState.canEdit ? '' : ' disabled') + '><span>' + esc(x.name) + ' <span class="pr-meta">' + esc(x.code) +
           '</span><br><span class="pr-meta">' + esc(meta) + '</span></span><span></span></label>';
}

function renderRefs(d) {
    var h = '<p>' + esc(t('RefsLead')) + '</p>';
    if (!dlgState.canEdit) h += '<p class="pt-note">' + esc(t('RefsReadOnly')) + '</p>';
    h += '<label><input type="checkbox" id="pr-current"' + (d.current ? ' checked' : '') + (dlgState.canEdit ? '' : ' disabled') +
         '> ' + esc(t('RefsCurrent')) + '</label>';
    // ticked competitions first, with the details the candidate list carries
    var seen = {}, rows = [], cand = {};
    d.candidates.forEach(function (x) { cand[x.code] = x; });
    d.selected.map(function (x) { return cand[x.code] || x; }).concat(d.candidates).forEach(function (x) {
        if (!seen[x.code]) { seen[x.code] = true; rows.push(x); }
    });
    h += '<div class="pr-list" id="pr-list">' + (rows.length ? rows.map(refRow).join('') : '<p class="pt-note">' + esc(t('RefsNone')) + '</p>') + '</div>';
    if (dlgState.canEdit) {
        h += '<input type="search" class="pr-search" id="pr-search" placeholder="' + esc(t('RefsSearch')) + '">' +
             '<div class="pr-list" id="pr-found" hidden></div>';
    }
    document.getElementById('pr-body').innerHTML = h;
    document.getElementById('pr-save').hidden = !dlgState.canEdit;
    document.getElementById('pr-body').addEventListener('change', function (e) {
        if (e.target.type === 'checkbox' && e.target.value && e.target.id !== 'pr-current') {
            dlgState.picked[e.target.value] = e.target.checked;
            document.querySelectorAll('#pr-body input[value="' + CSS.escape(e.target.value) + '"]').forEach(function (c) { c.checked = e.target.checked; });
        }
    });
    var search = document.getElementById('pr-search'), timer = null;
    if (search) search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            var q = search.value.trim(), box = document.getElementById('pr-found');
            if (q.length < 2) { box.hidden = true; return; }
            fetch(CFG.refs + '?q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (r) {
                    (r.candidates || []).forEach(function (x) { dlgState.known[x.code] = x; });
                    box.innerHTML = (r.candidates || []).length ? r.candidates.map(refRow).join('') : '<p class="pt-note">' + esc(t('RefsNoMatch')) + '</p>';
                    box.hidden = false;
                });
        }, 300);
    });
}

function saveRefs() {
    if (!dlgState || !dlgState.canEdit) return;
    var body = new URLSearchParams();
    body.append('token', dlgState.token);
    body.append('current', document.getElementById('pr-current').checked ? '1' : '0');
    Object.keys(dlgState.picked).forEach(function (c) { if (dlgState.picked[c]) body.append('codes[]', c); });
    fetch(CFG.refs, { method: 'POST', credentials: 'same-origin', body: body })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (d.error) throw new Error(d.msg);
            closeRefs();
            Object.keys(pot).forEach(function (k) { pot[k].at = 0; });
            if (PL.ev) ensurePot(PL.ev.key, true);
        })
        .catch(function () { document.getElementById('pr-msg').textContent = t('SaveError'); });
}

function closeRefs() { if (dlg) dlg.hidden = true; }

/* ── Match scorecard ──────────────────────────────────────────────────────── */
var sheet = null, sheetKey = null;

function findMatch(key) {
    var ev = PL.ev;
    if (!ev || !key) return null;
    var p = key.split(':');
    var r = +p[0], ia = +p[1], ib = +p[2];
    for (var i = 0; i < ev.matches.length; i++) {
        var m = ev.matches[i];
        if (m.r === r && m.a.id === ia && m.b.id === ib) return m;
    }
    return null;
}

function arrowsHtml(printed, from, count) {
    var h = '';
    for (var i = from; i < from + count; i++) {
        var v = printed && i < printed.length ? printed[i] : null;
        if (v == null) { h += '<span>·</span>'; continue; }
        h += '<span class="' + (v === 'X' ? 'x' : (v === 'M' ? 'm' : '')) + '">' + esc(v) + '</span>';
    }
    return h;
}

function sumOf(values, from, count) {
    var s = 0, n = 0;
    for (var i = from; i < from + count && values && i < values.length; i++) {
        if (values[i] != null) { s += values[i]; n++; }
    }
    return n ? s : null;
}

function matchSheet(ev, a, m) {
    var A = a.byId[m.a.id], B = a.byId[m.b.id];
    var E = ev.arrows || 6, setMode = a.mode === 1;
    var lenA = (m.a.ar || []).length, lenB = (m.b.ar || []).length;
    var ends = Math.max(ev.ends || 4, Math.ceil(Math.max(lenA, lenB) / E));
    var state = m.state === 'live' ? '<span class="pl-live-dot"></span>' + esc(t('MatchLive'))
        : (m.state === 'done' ? esc(t('MatchDone')) : esc(t('MatchTodo')));
    var tg = (m.tg || '').replace(/^0+/, '') || m.tg;

    var h = '<p class="pt-muted">' + esc(t('RoundN', m.r)) + (tg ? ' · ' + esc(t('TargetN', tg)) : '') +
            (m.time ? ' · ' + esc(m.time) : '') + ' · ' + state + '</p>';
    var sa = setMode ? m.a.st : m.a.sc, sb = setMode ? m.b.st : m.b.sc;
    h += '<div class="ps-teams"><div class="ps-a"><div class="ps-n">' + oppLink(A) + '</div><div class="pt-muted">' +
         (A ? esc(ord(A.rank) + ' · ' + t('PtsN', A.pts)) : '') + '</div></div>' +
         '<div class="ps-mid"><span class="' + (m.a.wl ? 'win' : '') + '">' + (m.state === 'todo' ? '' : sa) + '</span>' +
         (m.state === 'todo' ? '<span class="pt-muted">' + esc(t('Versus')) + '</span>' : ' – ') +
         '<span class="' + (m.b.wl ? 'win' : '') + '">' + (m.state === 'todo' ? '' : sb) + '</span></div>' +
         '<div><div class="ps-n">' + oppLink(B) + '</div><div class="pt-muted">' +
         (B ? esc(ord(B.rank) + ' · ' + t('PtsN', B.pts)) : '') + '</div></div></div>';

    h += '<table class="ps-card"><thead><tr><th>' + esc(t('ColEnd')) + '</th><th>' + esc(t('ColArrows')) + '</th><th>' +
         esc(t('ColTotal')) + '</th><th>' + esc(setMode ? t('ColSetPts') : t('ColCumul')) + '</th><th>' +
         esc(setMode ? t('ColSetPts') : t('ColCumul')) + '</th><th>' + esc(t('ColTotal')) + '</th><th>' + esc(t('ColArrows')) + '</th></tr></thead><tbody>';
    var cumA = 0, cumB = 0, runA = 0, runB = 0;
    for (var i = 0; i < ends; i++) {
        var ta = sumOf(m.a.ar, i * E, E), tb = sumOf(m.b.ar, i * E, E);
        var midA, midB;
        if (setMode) {
            var pa = (m.a.ep || [])[i], pb = (m.b.ep || [])[i];
            if (pa != null) runA += pa;
            if (pb != null) runB += pb;
            midA = pa != null ? runA : ''; midB = pb != null ? runB : '';
        } else {
            if (ta != null) cumA += ta;
            if (tb != null) cumB += tb;
            midA = ta != null ? cumA : ''; midB = tb != null ? cumB : '';
        }
        var won = ta != null && tb != null ? (ta > tb ? 'a' : (tb > ta ? 'b' : '')) : '';
        h += '<tr><td class="lbl">' + (i + 1) + '</td>' +
             '<td class="arr">' + arrowsHtml(m.a.ap, i * E, E) + '</td>' +
             '<td class="tot' + (won === 'a' ? ' won' : '') + '">' + (ta != null ? ta : '') + '</td>' +
             '<td class="sp">' + midA + '</td><td class="sp">' + midB + '</td>' +
             '<td class="tot' + (won === 'b' ? ' won' : '') + '">' + (tb != null ? tb : '') + '</td>' +
             '<td class="arr">' + arrowsHtml(m.b.ap, i * E, E) + '</td></tr>';
    }
    var soA = m.a.tbp || [], soB = m.b.tbp || [];
    if (soA.length || soB.length) {
        var n = Math.max(soA.length, soB.length);
        h += '<tr><td class="lbl">' + esc(t('SO')) + '</td><td class="arr">' + arrowsHtml(soA, 0, n) + '</td>' +
             '<td class="tot' + (m.a.wl ? ' won' : '') + '"></td><td></td><td></td><td class="tot' + (m.b.wl ? ' won' : '') + '"></td>' +
             '<td class="arr">' + arrowsHtml(soB, 0, n) + '</td></tr>';
    }
    h += '<tr class="ps-sum"><td class="lbl">' + esc(t('ColTotal')) + '</td><td></td><td>' + (lenA ? m.a.sc : '') + '</td>' +
         '<td class="sp">' + (setMode && m.state !== 'todo' ? m.a.st : '') + '</td><td class="sp">' + (setMode && m.state !== 'todo' ? m.b.st : '') +
         '</td><td>' + (lenB ? m.b.sc : '') + '</td><td></td></tr></tbody></table>';

    var stat = function (side) {
        var v = (side.ar || []).filter(function (x) { return x != null; });
        if (!v.length) return '';
        var sum = v.reduce(function (s, x) { return s + x; }, 0);
        var tens = v.filter(function (x) { return x >= 10; }).length;
        return t('SheetStat', { avg: num(sum / v.length, 2), tens: tens, x: side.x || 0 });
    };
    var sA = stat(m.a), sB = stat(m.b);
    if (sA || sB) {
        h += '<div class="ps-teams pt-muted"><div class="ps-a">' + esc(sA) + '</div><div></div><div>' + esc(sB) + '</div></div>';
    }
    var h2h = PL.h2hHtml(a, m);
    if (h2h) h += h2h.replace('class="pl-h2h"', 'class="pt-say"');
    return h;
}

function openMatch(key) {
    if (!findMatch(key)) return;
    if (!sheet) {
        sheet = document.createElement('div');
        sheet.id = 'pl-sheet';
        sheet.hidden = true;
        sheet.innerHTML = '<div class="pr-box" role="dialog" aria-modal="true" aria-labelledby="ps-title">' +
            '<h3 id="ps-title"></h3><div class="pr-body" id="ps-body"></div>' +
            '<div class="pr-foot"><button type="button" class="pt-btn" id="ps-close">' + esc(t('Close')) + '</button></div></div>';
        document.body.appendChild(sheet);
        sheet.addEventListener('click', function (e) { if (e.target === sheet) closeMatch(); });
        document.getElementById('ps-close').onclick = closeMatch;
    }
    sheetKey = key;
    sheet.hidden = false;
    renderMatch();
}

function renderMatch() {
    if (!sheet || sheet.hidden) return;
    var m = findMatch(sheetKey);
    if (!m) { closeMatch(); return; }
    document.getElementById('ps-title').textContent = t('SheetTitle', PL.ev.name);
    document.getElementById('ps-body').innerHTML = matchSheet(PL.ev, PL.a, m);
}

function closeMatch() { if (sheet) sheet.hidden = true; sheetKey = null; }

/* ── Events ───────────────────────────────────────────────────────────────── */
document.addEventListener('click', function (e) {
    var link = e.target.closest('.pl-tlink');
    if (link) { closeMatch(); openTeam(+link.dataset.team); return; }
    if (e.target.closest('[data-refs]')) { openRefs(); return; }
    var card = e.target.closest('[data-match]');
    if (card) openMatch(card.dataset.match);
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-match]')) { openMatch(e.target.dataset.match); return; }
    if (e.key !== 'Escape') return;
    if (dlg && !dlg.hidden) closeRefs();
    else if (sheet && !sheet.hidden) closeMatch();
    else closeTeam();
});
var gearRefs = document.getElementById('pf-refs');
if (gearRefs) gearRefs.onclick = openRefs;
})();
