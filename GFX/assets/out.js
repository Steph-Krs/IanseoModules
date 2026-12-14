/*
 * GFX: the output page, for television (o=tv), the screens of the venue (o=venue) and a full
 * screen display (o=screen). The server sends each one its own pictures (lib/view.php); this
 * page draws them, with "r" naming the drawing when it is not the graphic's own.
 *
 * Loaded once, it asks api/state.php for news about once a second and keeps the pictures in
 * step: an item with a new id slides in (and the one it replaces slides out), an item whose
 * data changed is redrawn in place, without animation, except the new arrows that pop.
 *
 * Never blank on a network problem: when the server does not answer, the last pictures stay
 * on screen and the page keeps asking, a little less often. A program output that goes black
 * because of one lost request is the worst thing a graphics system can do.
 *
 * Every word shown on air comes from the "air" strings sent by the server, in the language
 * chosen for the pictures.
 */
(function () {
    'use strict';

    var CFG = window.GFX_OUT || {};
    var stage = document.getElementById('gfx-stage');
    var A = {};                 // on-air strings
    var theme = {};
    var opts = {};
    var live = {};
    var mwind = {};             // wind typed by the operator, for a venue without a sensor
    var fp = '';
    var clockOffset = 0;        // server time minus local time, ms
    var shown = {};             // zone -> {id, el, sig, data}
    var zonesEl = {};
    var failures = 0;
    var frozen = {};            // zone -> data kept while arrows are frozen

    if (!stage || !CFG.key) return;

    /* ------------------------------------------------------------ */
    /* Helpers                                                      */
    /* ------------------------------------------------------------ */

    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function t(key, a) {
        var s = A[key] !== undefined ? A[key] : key;
        return a === undefined ? s : s.replace('{$a}', a);
    }
    function now() { return Date.now() + clockOffset; }
    function flag(url) {
        if (!url || !theme.flags) return '';
        return '<span class="gfx-flag"><img src="' + esc(url) + '" alt=""></span>';
    }
    // In a list the flags make a column: every line keeps the place of one, even without a
    // flag, so that the names start at the same place.
    function slot(url) {
        if (!theme.flags) return '';
        return url ? flag(url) : '<span class="gfx-flag gfx-flag-none"></span>';
    }
    function nameHtml(side) {
        if (side.given && side.family && side.name.indexOf(side.family) === 0) {
            return '<b class="gfx-fam">' + esc(side.family) + '</b> ' + esc(side.name.slice(side.family.length).trim());
        }
        if (side.given && side.family && side.name.lastIndexOf(side.family) > 0) {
            var i = side.name.lastIndexOf(side.family);
            return esc(side.name.slice(0, i).trim()) + ' <b class="gfx-fam">' + esc(side.family) + '</b>';
        }
        return '<b class="gfx-fam">' + esc(side.name) + '</b>';
    }
    function arrowClass(a) {
        if (!a) return '';
        var n = a.n;
        if (a.v === 'M' || n === 0) return 'xm';
        if (n >= 9) return 'x10';
        if (n >= 7) return 'x8';
        if (n >= 5) return 'x6';
        if (n >= 3) return 'x4';
        return 'x2';
    }
    function dateRange(from, to) {
        var f = (from || '').slice(0, 10), u = (to || '').slice(0, 10);
        function fmt(d) {
            var p = d.split('-');
            return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : d;
        }
        if (!f) return '';
        return f === u || !u ? fmt(f) : fmt(f) + ' – ' + fmt(u);
    }

    /* ------------------------------------------------------------ */
    /* Look                                                         */
    /* ------------------------------------------------------------ */

    function applyTheme() {
        var s = stage.style;
        ['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'bg'].forEach(function (k) { if (theme[k]) s.setProperty('--' + k, theme[k]); });
        s.setProperty('--r', (theme.radius || 0) + 'px');
        s.setProperty('--mx', (theme.mx || 0) + '%');
        s.setProperty('--my', (theme.my || 0) + '%');
        s.setProperty('--spd', String((theme.speed || 100) / 100));
        s.fontSize = (20 * frame[2] * (theme.scale || 100) / 100) + 'px';
        s.fontFamily = (CFG.fonts && CFG.fonts[theme.font]) || '';
        document.body.style.setProperty('--bg', theme.bg || '#000');
        stage.classList.toggle('gfx-pos-top', theme.scorePos === 'top');
        background();
        ['slide', 'fade', 'none'].forEach(function (a) { stage.classList.toggle('gfx-anim-' + a, theme.anim === a); });
        var ff = document.getElementById('gfx-font');
        if (theme.font === 'custom' && theme.fontUrl) {
            if (!ff) { ff = document.createElement('style'); ff.id = 'gfx-font'; document.head.appendChild(ff); }
            ff.textContent = '@font-face{font-family:GfxCustom;src:url("' + theme.fontUrl.replace(/"/g, '') + '");}';
        }
    }

    // Behind the full screen display: a colour, an image or a video, darkened at will so that
    // the pictures stay readable over it.
    function background() {
        var bgl = document.getElementById('gfx-bgl');
        if (!bgl) return;
        var url = theme.screenBg || '';
        bgl.style.setProperty('--dim', String((theme.screenDim || 0) / 100));
        if (bgl.getAttribute('data-url') === url) return;
        bgl.setAttribute('data-url', url);
        if (!url) { bgl.innerHTML = ''; return; }
        if (/\.(mp4|webm)$/i.test(url)) {
            bgl.innerHTML = '<video src="' + esc(url) + '" autoplay muted loop playsinline></video>';
            var v = bgl.querySelector('video');
            if (v && v.play) v.play().catch(function () { /* stays on its first image */ });
        } else {
            bgl.innerHTML = '<img src="' + esc(url) + '" alt="">';
        }
    }

    // Size of the stage for the frame of this output, and how much bigger the text is there:
    // a vertical picture is watched on a phone, held at arm's length.
    var FRAMES = { '16x9': [1920, 1080, 1], '9x16': [1080, 1920, 1.2], '1x1': [1080, 1080, 1.05], '4x5': [1080, 1350, 1.1] };
    var frame = FRAMES[CFG.format] || FRAMES['16x9'];
    stage.style.width = frame[0] + 'px';
    stage.style.height = frame[1] + 'px';

    function fit() {
        var w = window.innerWidth, h = window.innerHeight;
        var k = Math.min(w / frame[0], h / frame[1]);
        stage.style.transform = 'translate(' + ((w - frame[0] * k) / 2) + 'px,' + ((h - frame[1] * k) / 2) + 'px) scale(' + k + ')';
    }

    // Where a vertical, a square or a 4:5 crop of the television picture would cut it.
    if (CFG.guides) {
        var g = document.createElement('div');
        g.className = 'gfx-guides';
        g.innerHTML = '<i class="g11" data-l="1:1"></i><i class="g45" data-l="4:5"></i><i class="g916" data-l="9:16"></i>';
        stage.appendChild(g);
    }

    function zoneEl(zone) {
        if (!zonesEl[zone]) {
            var el = document.createElement('div');
            el.className = 'gfx-z gfx-z-' + zone;
            zonesEl[zone] = el;
            stage.appendChild(el);
        }
        return zonesEl[zone];
    }

    /* ------------------------------------------------------------ */
    /* Score                                                        */
    /* ------------------------------------------------------------ */

    // End shown in the arrow boxes: the current one, or the next one once both sides finished.
    function shownEnd(m) {
        if (m.inSO) return 'so';
        return m.cur < 0 ? 0 : m.cur;
    }

    function arrowsHtml(m, side, prevSide) {
        var e = shownEnd(m), list, html = '';
        if (e === 'so') {
            list = side.so.slice(-Math.max(1, m.soArrows));
        } else {
            list = (side.ends[e] && side.ends[e].a) || [];
            if (opts.arrows === 'complete' && !m.endDone) list = list.map(function () { return null; });
        }
        var prev = [];
        if (prevSide) prev = e === 'so' ? prevSide.so.slice(-Math.max(1, m.soArrows)) : ((prevSide.ends[e] && prevSide.ends[e].a) || []);
        list.forEach(function (a, i) {
            var isNew = a && !(prev[i]);
            var cls = arrowClass(a) + (isNew ? ' nw' : '') + (e === 'so' && side.closest && i === list.length - 1 && opts.closest ? ' cl' : '');
            html += '<i class="' + cls + '">' + (a ? esc(a.v) : '') + '</i>';
        });
        return html;
    }

    function endsHtml(m, side) {
        var html = '';
        side.ends.forEach(function (e) {
            if (m.mode === 'S') {
                var cls = e.s === 2 ? 'on' : (e.s === 1 ? 'half' : '');
                html += '<i class="' + cls + '">' + (e.t === null ? '' : esc(e.t)) + '</i>';
            } else {
                html += '<i>' + (e.t === null ? '' : esc(e.t)) + '</i>';
            }
        });
        return html;
    }

    function endTotal(m, side) {
        var e = shownEnd(m);
        if (e === 'so') return side.so.reduce(function (s, a) { return s + (a ? a.n : 0); }, 0);
        var end = side.ends[e];
        return end && end.t !== null ? end.t : '';
    }

    // The timer, only when a timing system is connected (connectors of the settings page).
    function timerHtml(withSponsor) {
        var tm = live.timing;
        if (!theme.conTiming || !tm || opts.timer === 'off' || now() - tm.at > 4000) return '';
        var left = Math.max(0, tm.time - Math.floor((now() - tm.at) / 1000));
        var html = '<div class="sc-timer ' + esc(tm.color) + '">' + left + '</div>';
        if (withSponsor && opts.timing && theme.timing) html += '<div class="sc-sponsor"><img src="' + esc(theme.timing) + '" alt=""></div>';
        return html;
    }

    // The wind sensor's last reading, while it is fresh.
    function sensorWind() {
        var w = live.wind;
        return theme.conWind && w && now() - w.at <= 120000 ? w : null;
    }

    // The weather picture's wind: the sensor's, else the one typed with the weather.
    function windNow() {
        return sensorWind() || (mwind && mwind.speed !== undefined && mwind.speed !== '' ? mwind : null);
    }

    function windArrow(w) {
        if (w.dir === null || w.dir === undefined || w.dir === '') return '';
        return '<svg class="cr-arrow" viewBox="0 0 20 20" style="transform:rotate(' + (+w.dir || 0) + 'deg)">'
            + '<path d="M10 1 L15 12 L10 9 L5 12 Z" fill="currentColor"/></svg>';
    }

    // Wind beside the score: the sensor's alone, never the wind typed by hand.
    function sensorWindHtml() {
        var w = sensorWind();
        if (!w) return '';
        return '<span class="sc-wind">' + windArrow(w) + esc(w.speed) + ' ' + esc(w.unit) + '</span>';
    }

    // Who shoots now, for the dot beside the name: the timing side, else nobody.
    function shootingSide() {
        var tm = live.timing;
        if (!theme.conTiming || !tm || now() - tm.at > 4000) return '';
        if (opts.timer === 'left') return 'L';
        if (opts.timer === 'right') return 'R';
        return tm.side === 'Left' ? 'L' : (tm.side === 'Right' ? 'R' : '');
    }

    // A form of the score bar: its base, and the side it shows alone ('' for both).
    function scForm(v) {
        v = String(v || '');
        var i = v.indexOf('_');
        return i < 0 ? { b: v, one: '' } : { b: v.slice(0, i), one: v.slice(i + 1).toUpperCase() };
    }

    // What the last arrow of a side must score to win the match (computed by the server).
    function toWinText(s) {
        if (!s.toWin) return '';
        return s.toWin === 'hit' ? t('HitToWin') : t('ToWin', s.toWin);
    }

    // The message of the match: the arrow that can win it (k = that side), a shoot-off coming or
    // being shot (k = ''). Each output puts it where it has room (tipHtml()).
    function tipOf(m, one) {
        if (m.status === 'done' || !opts.tips) return null;
        var who = (one ? [one] : ['L', 'R']).filter(function (k) { return m[k].toWin; });
        if (who.length) {
            var s = m[who[0]];
            return { k: who[0], t: (s.family || s.name) + ' · ' + toWinText(s) };
        }
        var tied = m.mode === 'S' ? m.L.sets === m.R.sets : m.L.score === m.R.score;
        if (m.inSO || (m.endDone && m.cur === m.ends - 1 && tied)) return { k: '', t: t('ShootOff') };
        return null;
    }

    function tipHtml(m, one, cls) {
        var x = tipOf(m, one);
        return x ? '<div class="sc-tip' + (cls ? ' ' + cls : '') + '">' + esc(x.t) + '</div>' : '';
    }

    // When each side's score was last validated by the scorer (the end, or the whole match):
    // "Score confirmed" shows for two seconds from that moment. A side seen for the first time
    // only gives its state, so that opening an output never flashes an old confirmation.
    var confSeen = {};

    function confState(m, k) {
        var id = [m.team, m.event, m.phase, m.L.name, m.R.name, k].join('|');
        var ok = !!(m[k].endOk || m[k].confirmed), st = confSeen[id];
        if (!st) return (confSeen[id] = { ok: ok, at: 0 });
        if (ok && !st.ok) st.at = now();
        st.ok = ok;
        return st;
    }

    // The badge on the row of one side: "Winner" once the scorer confirmed the result, "Winner
    // (unofficial)" on the side the operator declared until then, else "Score confirmed" for two
    // seconds after the scorer validated it. Not when a winner badge is shown: that one dropping
    // its "unofficial" says it already, and the confirmation is then dropped for good.
    function sideBadge(m, k) {
        var st = confState(m, k), o = k === 'L' ? 'R' : 'L';
        var official = function (x) { return m.confirmed && m[x].winner && opts.badge; };
        var forced = function (x) { return !m.confirmed && m.force === x; };
        if (official(k) || official(o) || forced(k) || forced(o)) st.at = 0;
        if (official(k)) return { c: 'win', t: t('Winner') };
        if (forced(k)) return { c: 'unoff', t: t('WinnerUnofficial') };
        if (now() - st.at < 2000) return { c: 'conf', t: t('ScoreConfirmed') };
        return null;
    }

    function badgeHtml(m, k, cls) {
        var b = sideBadge(m, k);
        return b ? '<span class="' + cls + ' gfx-bdg-' + b.c + '" data-b="' + k + '-' + b.c + '" data-roll="w">' + esc(b.t) + '</span>' : '';
    }

    // Every end of one side, the set points marked, and the shoot-off once it started.
    function recapCells(m, s) {
        var html = '';
        s.ends.forEach(function (e) {
            var cls = m.mode === 'S' ? (e.s === 2 ? 'on' : (e.s === 1 ? 'half' : '')) : '';
            html += '<i class="' + cls + '">' + (e.t === null ? '' : esc(e.t)) + '</i>';
        });
        if (m.inSO) html += '<i class="so">' + esc(s.so.map(function (a) { return a ? a.v : ''; }).join(' ')) + (s.closest ? '+' : '') + '</i>';
        return '<div class="sc-rc">' + html + '</div>';
    }

    function recapLabels(m) {
        var html = '';
        for (var i = 0; i < m.ends; i++) html += '<i>' + esc(t('EndShort', i + 1)) + '</i>';
        if (m.inSO) html += '<i class="so">' + esc(t('ShootOffShort')) + '</i>';
        return '<div class="sc-rc">' + html + '</div>';
    }

    // What one form of the bar shows between the name and the total: the part that rolls up
    // and back when the bar changes form (see morph()).
    function scoreVar(m, s, ps, f) {
        if (f.b === 'recap') return recapCells(m, s);
        return (f.b === 'nobars' ? '' : '<div class="sc-ends">' + endsHtml(m, s) + '</div>')
            + '<div class="sc-arrows">' + arrowsHtml(m, s, ps) + '</div>'
            + '<div class="sc-endt">' + esc(endTotal(m, s)) + '</div>';
    }

    function scoreRow(m, key, prev, shooting, f) {
        var s = m[key], ps = prev ? prev[key] : null;
        var total = m.mode === 'S' ? s.sets : s.score;
        var prevTotal = ps ? (m.mode === 'S' ? ps.sets : ps.score) : total;
        var bdg = badgeHtml(m, key, 'sc-bdg');
        var head = '<div class="sc-row sc-' + key + (s.winner ? ' sc-win' : '') + (shooting === key ? ' sc-shoot' : '') + '" data-row="' + key + '">'
            + slot(s.flag)
            + '<div class="sc-name">' + nameHtml(s) + (bdg || (s.club ? '<small>' + esc(s.club) + '</small>' : (s.members.length ? '<small>' + esc(s.members.join(' · ')) + '</small>' : ''))) + '</div>';
        if (f.b === 'names') return head + '</div>';
        return head + '<div class="sc-var">' + scoreVar(m, s, ps, f) + '</div>'
            + '<div class="sc-tot' + (total !== prevTotal ? ' nw' : '') + '">' + esc(total) + '</div>'
            + '</div>';
    }

    function renderScore(item, prev) {
        var m = item.data, f = scForm(item.v);
        if (!m) return '';
        if (f.b === 'mini' || f.b === 'minitop') {
            var tl = m.mode === 'S' ? m.L.sets : m.L.score, tr = m.mode === 'S' ? m.R.sets : m.R.score;
            // The tip stands off the bar like a badge, over the archer it concerns (a shoot-off
            // over the phase); a badge already there wins.
            var tip = tipOf(m, ''), tipK = function (k) {
                return tip && tip.k === k ? '<div class="scm-bdg scm-tip sc-tip">' + esc(tip.t) + '</div>' : '';
            };
            // The badges stand off the bar: above the names at the bottom, below them at the top.
            return '<div class="scm' + (f.b === 'minitop' ? ' scm-top' : '') + '">'
                + '<div class="scm-t">' + esc(m.phaseLabel) + tipK('') + '</div>'
                + '<div class="scm-n">' + flag(m.L.flag) + '<b class="gfx-fam">' + esc(m.L.family || m.L.name) + '</b>' + (badgeHtml(m, 'L', 'scm-bdg') || tipK('L')) + '</div>'
                + '<div class="scm-s' + (m.L.winner ? ' w' : '') + '">' + esc(tl) + '</div>'
                + '<div class="scm-s' + (m.R.winner ? ' w' : '') + '">' + esc(tr) + '</div>'
                + '<div class="scm-n r">' + (badgeHtml(m, 'R', 'scm-bdg') || tipK('R')) + '<b class="gfx-fam">' + esc(m.R.family || m.R.name) + '</b>' + flag(m.R.flag) + '</div>'
                + '</div>';
        }
        var live = f.b === 'full' || f.b === 'nobars' || f.b === 'notime';
        var shooting = live ? shootingSide() : '';
        var rows = '';
        if (f.b === 'recap') {
            rows = '<div class="sc-row sc-hd" data-row="H">' + slot('') + '<div class="sc-name"></div><div class="sc-var">' + recapLabels(m) + '</div>'
                + '<div class="sc-tot"><small>' + esc(m.mode === 'S' ? t('Sets') : t('Total')) + '</small></div></div>';
        }
        (f.one ? [f.one] : ['L', 'R']).forEach(function (k) { rows += scoreRow(m, k, prev, shooting, f); });
        var side = '';
        if (live) {
            var timer = f.b === 'notime' ? '' : timerHtml(true);
            var wind = opts.wind ? sensorWindHtml() : '';
            if (timer || wind) side = '<div class="sc-side">' + timer + wind + '</div>';
        }
        // Above the bar like the event and phase, at its right end.
        var title = opts.title ? '<div class="sc-title"><span>' + esc(m.eventName) + '</span><b>' + esc(m.phaseLabel) + '</b></div>' : '';
        var tip = live ? tipHtml(m, f.one) : '';
        var top = title || tip ? '<div class="sc-top">' + title + tip + '</div>' : '';
        return '<div class="sc sc-f-' + f.b + (f.one ? ' sc-one' : '') + '">' + top + '<div class="sc-body"><div class="sc-rows">' + rows + '</div>' + side + '</div></div>';
    }

    function cardHtml(s, more) {
        var q = '';
        if (s.qualRank) q += '<div><b>' + esc(s.qualRank) + '</b>' + esc(t('QualRank')) + '</div>';
        if (s.qualScore) q += '<div><b>' + esc(s.qualScore) + '</b>' + esc(t('QualScore')) + '</div>';
        q += (more || '');
        return '<div class="pr-card">'
            + (s.photo ? '<img class="gfx-photo" src="' + esc(s.photo) + '" alt="">' : '')
            + flag(s.flag)
            + '<div class="pr-name">' + nameHtml(s) + '</div>'
            + (s.club ? '<div class="pr-club">' + esc(s.club) + '</div>' : '')
            + (s.members && s.members.length ? '<ul>' + s.members.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : '')
            + (q ? '<div class="pr-q">' + q + '</div>' : '')
            + '</div>';
    }

    // A list's title bar holds the logos in its middle when they are on (see fillSlots()).
    function head(title, sub, logos) {
        return '<div class="fp-head"><h1>' + esc(title) + '</h1>' + (logos ? slotHtml('logo') : '') + '<span>' + esc(sub || '') + '</span></div>';
    }

    function slotHtml(zone) {
        return '<div class="gfx-slot" data-z="' + zone + '"></div>';
    }

    function renderPresent(item) {
        var m = item.data;
        if (!m) return '';
        var body = cardHtml(m.L) + '<div class="pr-vs">' + esc(t('Versus')) + '</div>' + cardHtml(m.R);
        return '<div class="gfx-panel fp">' + head(m.eventName, m.phaseLabel) + '<div class="pr">' + body + '</div></div>';
    }

    // The scoreboard of the full screen display: the score, when there is no camera.
    function renderBoard(item, prev) {
        var m = item.data;
        if (!m) return '';
        // The badge of a side in a box of its own under its information (unrolled in height);
        // the arrow that can win the match takes the same box, never at the same time.
        var tip = tipOf(m, '');
        function boardBadge(k) {
            var b = sideBadge(m, k);
            if (b) return '<div class="vs-win gfx-fit gfx-bdg-' + b.c + '" data-b="' + k + '-' + b.c + '">' + esc(b.t) + '</div>';
            // In the archer's own panel, the name goes without saying.
            return tip && tip.k === k ? '<div class="vs-win vs-tip gfx-fit">' + esc(toWinText(m[k])) + '</div>' : '';
        }
        // The family name on one line, the given name under it; the club's logo on the line of
        // the total, on the inner side of the panel and as tall as the total.
        function side(k, cls) {
            var s = m[k], ps = prev ? prev[k] : null;
            var fam = s.family || s.name, given = s.family ? s.given || '' : '';
            return '<div class="vs-side gfx-panel ' + cls + (s.winner ? ' w' : '') + '">'
                + '<div class="vs-name"><b class="gfx-fam gfx-fit">' + esc(fam) + '</b>' + (given ? '<span class="vs-given gfx-fit">' + esc(given) + '</span>' : '') + '</div>'
                + '<div class="vs-club gfx-fit">' + esc(s.club || s.members.join(' · ')) + '</div>'
                + '<div class="vs-tot"><div class="vs-sets">' + esc(m.mode === 'S' ? s.sets : s.score) + '</div>' + flag(s.flag) + '</div>'
                + '<div class="sc-arrows">' + arrowsHtml(m, s, ps) + '</div>'
                + '<div class="sc-ends">' + endsHtml(m, s) + '</div>'
                + boardBadge(k)
                + '</div>';
        }
        // The title line holds the weather (or the wind) on its left and the logos on its right:
        // nothing between the panels but the timer, the names keep their width.
        return '<div class="vs"><div class="vs-head">' + slotHtml('corner') + '<div class="vs-ht">' + esc(m.eventName) + ' · <b>' + esc(m.phaseLabel) + '</b></div>' + slotHtml('logo') + '</div>'
            + '<div class="vs-main">' + side('L', 'l') + '<div class="vs-mid">' + timerHtml(true)
            + (opts.wind ? sensorWindHtml() : '') + (tip && !tip.k ? '<div class="sc-tip">' + esc(tip.t) + '</div>' : '') + '</div>' + side('R', 'r') + '</div></div>';
    }

    /* ------------------------------------------------------------ */
    /* Lower thirds                                                 */
    /* ------------------------------------------------------------ */

    function lower(kicker, h, s, s2, img, extra) {
        return '<div class="lt"><div class="lt-bar"></div><div class="lt-main gfx-panel">' + (img || '')
            + '<div class="lt-text">' + (kicker ? '<div class="lt-kicker">' + kicker + '</div>' : '')
            + '<div class="lt-h">' + h + '</div>'
            + (s ? '<div class="lt-s">' + s + '</div>' : '')
            + (s2 ? '<div class="lt-s2">' + s2 + '</div>' : '')
            + (extra || '') + '</div></div></div>';
    }

    function renderName(item) {
        var c = item.data;
        if (!c) return '';
        var img = (c.photo && theme.photos ? '<img class="lt-photo" src="' + esc(c.photo) + '" alt="">' : '') + flag(c.flag);
        var h = nameHtml(c);
        switch (item.v) {
            case 'nameonly': return lower('', h, '', '', img);
            case 'event': return lower('', h, esc(c.eventName), esc(c.club), img);
            case 'title': return lower('', h, esc(c.title || ''), esc(c.club), img);
            case 'medal':
                var medal = c.medal ? '<span class="gfx-medal gfx-medal-' + c.medal + '"></span>' + esc(t('Medal' + c.medal)) : '';
                return lower('', h, medal + (medal ? ' · ' : '') + esc(c.eventName), esc(c.club), img);
            case 'team':
                return lower(esc(c.eventName), '<b class="gfx-fam">' + esc(c.name) + '</b>', esc((c.members || []).join(' · ')), '', flag(c.flag));
        }
        return lower('', h, esc(c.club), '', img);
    }

    function renderBio(item) {
        var c = item.data;
        if (!c) return '';
        var lines = (c.bio || []).slice(0, 3).map(function (l) { return '<div>' + esc(l) + '</div>'; }).join('');
        return lower(esc(c.club), nameHtml(c), '', '', flag(c.flag), '<div class="lt-lines">' + lines + '</div>');
    }

    // The figures of an archer: qualification, matches won, average.
    function statFigures(c) {
        var st = c.stats || {}, list = [];
        if (c.qualRank) list.push([t('QualRank'), c.qualRank]);
        if (c.qualScore) list.push([t('QualScore'), c.qualScore]);
        if (st.played) list.push([t('MatchesWon'), st.won + ' / ' + st.played]);
        if (st.avg) list.push([t('ArrowAverage'), st.avg]);
        return list;
    }

    // On television, bottom left like the name: the name, a line of figures, the saved lines.
    function renderStats(item) {
        var c = item.data;
        if (!c) return '';
        var img = (c.photo && theme.photos ? '<img class="lt-photo" src="' + esc(c.photo) + '" alt="">' : '') + flag(c.flag);
        var figs = statFigures(c).map(function (x) { return '<span class="lt-fig"><b>' + esc(x[1]) + '</b> ' + esc(x[0]) + '</span>'; }).join('');
        var notes = (c.notes || []).filter(Boolean).map(function (l) { return '<div>' + esc(l) + '</div>'; }).join('');
        return lower(esc(c.club), nameHtml(c), figs, '', img, notes ? '<div class="lt-lines">' + notes + '</div>' : '');
    }

    // On the full screen display: the card of the match presentation, with the figures and
    // the saved lines.
    function renderStatsCard(item) {
        var c = item.data;
        if (!c) return '';
        var st = c.stats || {};
        var more = '';
        if (st.played) more += '<div><b>' + esc(st.won + ' / ' + st.played) + '</b>' + esc(t('MatchesWon')) + '</div>';
        if (st.avg) more += '<div><b>' + esc(st.avg) + '</b>' + esc(t('ArrowAverage')) + '</div>';
        var notes = (c.notes || []).filter(Boolean).map(function (l) { return '<div>' + esc(l) + '</div>'; }).join('');
        var card = cardHtml(c, more);
        if (notes) card = card.replace(/<\/div>$/, '<div class="pr-notes">' + notes + '</div></div>');
        return '<div class="gfx-panel fp">' + head(c.eventName || c.name, '') + '<div class="pr pr-one">' + card + '</div></div>';
    }

    // A line "Label | Text" shows as two columns: a post and a name, a time and a session…
    function textLine(l) {
        var i = l.indexOf('|');
        if (i < 0) return '<div class="tx-l">' + esc(l) + '</div>';
        return '<div class="tx-l tx-2"><span>' + esc(l.slice(0, i).trim()) + '</span><b>' + esc(l.slice(i + 1).trim()) + '</b></div>';
    }

    function renderText(item) {
        var d = item.data || {};
        var lines = (d.lines || []).slice(0, 6);
        var body = lines.length ? '<div class="tx' + (lines.length > 3 ? ' tx-cols' : '') + '">' + lines.map(textLine).join('') + '</div>' : '';
        return lower(esc(d.sub), esc(d.title), '', '', '', body);
    }

    function renderTextFull(item) {
        var d = item.data || {};
        return '<div class="gfx-panel tf"><h1>' + esc(d.title) + '</h1>' + (d.sub ? '<h2>' + esc(d.sub) + '</h2>' : '')
            + '<div class="tx tx-full">' + (d.lines || []).slice(0, 12).map(textLine).join('') + '</div></div>';
    }

    // One official: post above the name, country or club below.
    function officialHtml(o) {
        return '<div class="of-p">' + slot(o.flag) + '<div><div class="of-post">' + esc(o.post) + '</div>'
            + '<div class="of-n">' + nameHtml({ name: o.n, family: o.family, given: o.given }) + '</div>'
            + (o.club ? '<div class="of-c">' + esc(o.club) + '</div>' : '') + '</div></div>';
    }

    // A panel of the right side: a heading, then one line per person. Its bar is on the outer
    // side, the edge of the picture: the panel unrolls from it.
    function sidePanel(kicker, sub, rows) {
        return '<div class="sd"><div class="sd-main gfx-panel"><div class="sd-k">' + esc(kicker) + '</div>'
            + (sub ? '<div class="sd-sub">' + esc(sub) + '</div>' : '') + '<div class="sd-list">' + rows + '</div></div><div class="sd-bar"></div></div>';
    }

    function renderOfficials(item) {
        var d = item.data;
        if (!d || !d.list || !d.list.length) return '';
        if (item.v === 'match') return sidePanel(t('MatchOfficials'), [d.eventName, d.phase].filter(Boolean).join(' · '), d.list.map(officialHtml).join(''));
        return sidePanel(d.title || t('Officials'), '', d.list.map(officialHtml).join(''));
    }

    function renderOfficialsFull(item) {
        var d = item.data;
        if (!d || !d.groups || !d.groups.length) return '';
        var body = d.groups.map(function (g) {
            return '<div class="of-g"><h3>' + esc(t('OfficialsGroup_' + g.g)) + '</h3><div class="of of-grid">' + g.list.map(officialHtml).join('') + '</div></div>';
        }).join('');
        return '<div class="gfx-panel fp">' + head(t(d.which === 'judges' ? 'JudgesBoard' : 'Officials'), '') + body + '</div>';
    }

    // Top right, for the whole ceremony: what is being awarded.
    function renderCeremony(item) {
        var d = item.data || {};
        return '<div class="cm"><div class="cm-main gfx-panel"><div class="cm-k">' + esc(d.title || t('Ceremony')) + '</div><div class="cm-h">'
            + esc(d.eventName) + '</div></div><div class="cm-bar"></div></div>';
    }

    function renderPresenters(item) {
        var list = (item.data && item.data.list) || [];
        if (!list.length) return '';
        return sidePanel(t('Presenters'), '', list.map(function (p) {
            return '<div class="sd-p"><div class="sd-n">' + esc(p.name) + '</div>' + (p.title ? '<div class="sd-t">' + esc(p.title) + '</div>' : '') + '</div>';
        }).join(''));
    }

    /* ------------------------------------------------------------ */
    /* Full frame                                                   */
    /* ------------------------------------------------------------ */

    function renderComp(item) {
        var d = item.data || {};
        var logos = (d.logoL ? '<img src="' + esc(d.logoL) + '" alt="">' : '') + (d.logoR ? '<img src="' + esc(d.logoR) + '" alt="">' : '');
        return '<div class="gfx-panel vn">' + (logos ? '<div class="vn-logos">' + logos + '</div>' : '')
            + '<h1>' + esc(d.title) + '</h1>' + (d.sub ? '<h2>' + esc(d.sub) + '</h2>' : '')
            + '<div class="vn-date">' + esc(dateRange(d.from, d.to)) + '</div></div>';
    }

    // Lists longer than a page turn their pages by themselves, from the first one, from the
    // moment the list is shown. A page stays as long as it takes to read it: the "page time" of
    // the settings for a full page, less for a page with fewer lines. A bar under the list
    // shows the time left before the next page.
    var pagers = {};            // item id -> { p: page shown, at: when it was shown }

    function pageSecs(lines, per) {
        return Math.max(3, (theme.pageTime || 8) * (0.25 + 0.75 * lines / per));
    }

    // Balanced pages (setting "balance"): the number of lines is a maximum, and the lines are
    // shared out between the pages it takes, so that no page is left with one or two names.
    function page(rows, item) {
        var most = theme.rows || 8;
        var pages = Math.max(1, Math.ceil(rows.length / most));
        var per = theme.balance ? Math.max(1, Math.ceil(rows.length / pages)) : most;
        var lines = function (p) { return Math.min(per, rows.length - p * per); };
        if (item.p && item.p.page !== undefined && item.p.page !== '') {
            var fixed = Math.min(pages - 1, Math.max(0, +item.p.page));
            return { rows: rows.slice(fixed * per, fixed * per + per), per: Math.min(per, rows.length), label: pages > 1 ? t('PageN', (fixed + 1) + '/' + pages) : '', bar: '' };
        }
        var st = item.id ? pagers[item.id] : null;
        if (!st) {
            st = { p: 0, at: now() };
            if (item.id) pagers[item.id] = st;
        }
        if (st.p >= pages) { st.p = 0; st.at = now(); }
        if (pages > 1 && now() - st.at >= pageSecs(lines(st.p), most) * 1000) {
            st.p = (st.p + 1) % pages;
            st.at = now();
        }
        var p = st.p;
        var bar = pages > 1 && item.id ? '<div class="ls-bar" data-pg="' + esc(item.id) + '"><i style="animation-duration:' + pageSecs(lines(p), most).toFixed(2) + 's"></i></div>' : '';
        return { rows: rows.slice(p * per, p * per + per), per: Math.min(per, rows.length), label: pages > 1 ? t('PageN', (p + 1) + '/' + pages) : '', bar: bar };
    }

    // A list redrawn for news on the same page: its bar goes on from where it was.
    function syncBars(el) {
        Array.prototype.forEach.call(el.querySelectorAll('.ls-bar[data-pg]'), function (b) {
            var st = pagers[b.getAttribute('data-pg')];
            var i = b.firstChild;
            if (st && i) i.style.animationDelay = (-(now() - st.at) / 1000).toFixed(2) + 's';
        });
    }

    function renderRanking(item) {
        var d = item.data;
        if (!d) return '';
        var pg = page(d.rows || [], item);
        var body = pg.rows.map(function (r) {
            var club = Array.isArray(r.c) ? r.c.join(' · ') : r.c;
            return '<tr><td class="r">' + esc(r.r) + '</td><td class="f">' + slot(r.f) + '</td><td>' + esc(r.n) + '</td><td class="c">' + esc(club)
                + '</td><td class="s">' + esc(r.s) + '</td></tr>';
        }).join('');
        var sub = d.kind === 'final' ? t('FinalRanking') : t('QualRanking');
        return '<div class="gfx-panel fp">' + head(d.eventName, sub, true) + '<table class="ls" data-fit="' + pg.per + '">' + body + '</table>' + pg.bar + '<div class="ls-page">' + esc(pg.label) + '</div></div>';
    }

    function renderSchedule(item) {
        var d = item.data;
        if (!d) return '';
        var pg = page(d.rows || [], item);
        var body = pg.rows.map(function (r) {
            return '<tr class="' + esc(r.st) + '"><td class="r">' + esc(r.h) + '</td><td>' + esc(r.ev) + '</td><td class="c">' + esc(r.ph)
                + '</td><td>' + esc(r.L) + '</td><td class="c">' + esc(t('Versus')) + '</td><td>' + esc(r.R) + '</td><td class="s">'
                + esc(r.st === 'live' ? t('Live') : r.res) + '</td></tr>';
        }).join('');
        var when = dateRange(d.day, d.day) + (d.from || d.to ? ' · ' + (d.from || '…') + ' – ' + (d.to || '…') : '');
        return '<div class="gfx-panel fp">' + head(t('Schedule'), when, true) + '<table class="ls" data-fit="' + pg.per + '">' + body + '</table>' + pg.bar + '<div class="ls-page">' + esc(pg.label) + '</div></div>';
    }

    function bracketMatch(mm) {
        function line(s) {
            return '<div class="' + (s.w ? 'w' : '') + '">' + slot(s.f) + '<span class="br-n">' + esc(s.n) + '</span><b>' + esc(s.s) + (s.so ? '<small> (' + esc(s.so) + ')</small>' : '') + '</b></div>';
        }
        return '<div class="br-m">' + line(mm.L) + line(mm.R) + '</div>';
    }

    function bracketCols(d) {
        var cols = '', bronze = '', n = 0;
        (d.phases || []).forEach(function (p) {
            var content = p.matches.map(bracketMatch).join('');
            if (p.ph === 1) { bronze = '<div class="br-small"><h3>' + esc(p.label) + '</h3>' + content + '</div>'; return; }
            cols += '<div class="br-col" style="--i:' + (n++) + '"><h3>' + esc(p.label) + '</h3>' + content + (p.ph === 0 ? '%BRONZE%' : '') + '</div>';
        });
        return '<div class="br">' + cols.replace('%BRONZE%', bronze) + '</div>';
    }

    function renderBracket(item) {
        var d = item.data;
        if (!d) return '';
        return '<div class="gfx-panel fp">' + head(d.eventName, t('Bracket'), true) + bracketCols(d) + '</div>';
    }

    function renderMedals(item) {
        var d = item.data;
        if (!d || !d.list || !d.list.length) return '';
        return sidePanel(t('Medallists'), d.eventName, d.list.map(function (r) {
            return '<div class="sd-m"><span class="gfx-medal gfx-medal-' + r.r + '"></span>' + slot(r.f)
                + '<div><div class="sd-n">' + esc(r.n) + '</div><div class="sd-t">' + esc(r.c || r.m.join(' · ')) + '</div></div></div>';
        }).join(''));
    }

    var PODIUM = [2, 1, 3];

    // While the archers step on the podium: their name at the bottom, nothing in the middle of
    // the picture. One place at a time (third, second, first) or the three together.
    function renderPodium(item) {
        var d = item.data;
        if (!d || !d.list) return '';
        var want = { p3: 3, p2: 2, p1: 1 }[item.v];
        var list = d.list.filter(function (r) { return !want || r.r === want; });
        if (!list.length) return '';
        // The three together stand as on the podium seen from the front: second, first, third.
        if (!want) list = list.slice().sort(function (a, b) { return PODIUM.indexOf(a.r) - PODIUM.indexOf(b.r) || a.r - b.r; });
        return '<div class="pm' + (want ? '' : ' pm-all') + '">' + list.map(function (r) {
            return '<div class="pm-one gfx-panel pm-' + r.r + '"><span class="pm-medal">' + r.r + '</span>' + flag(r.f)
                + '<div class="pm-text"><div class="pm-k">' + esc(t('Medal' + r.r)) + '</div><div class="pm-n">' + esc(r.n) + '</div>'
                + '<div class="pm-c">' + esc(r.c || r.m.join(' · ')) + '</div></div></div>';
        }).join('') + '</div>';
    }

    /* ------------------------------------------------------------ */
    /* Flags, corner, clip, test                                    */
    /* ------------------------------------------------------------ */

    function renderFlags(item) {
        var d = item.data;
        if (!d) return '';
        var first = {};
        d.list.forEach(function (r) { if (!first[r.r]) first[r.r] = r; });
        // Poles 2 - 1 - 3, as the podium: the winner's in the middle and the highest.
        var html = '<div class="fl">';
        [2, 1, 3].forEach(function (rank) {
            var r = first[rank];
            if (!r) return;
            html += '<div class="fl-pole fl-p' + rank + '" data-rank="' + rank + '"><i></i><div class="fl-flag">'
                + (r.f ? '<img src="' + esc(r.f) + '" alt="">' : '<span>' + esc(r.c || r.n) + '</span>') + '</div></div>';
        });
        return html + '</div>';
    }

    // A flag moves along its pole by a transform (composed by the graphics card); its target
    // follows the step the operator chose. Lowered, it waits at the foot of its pole.
    function flagsStep(el, item) {
        var step = (item.p && item.p.step) || 'ready';
        var up = (item.p && item.p.up) || {};
        var dur = (theme.flagRise || 20);
        Array.prototype.forEach.call(el.querySelectorAll('.fl-pole'), function (pole) {
            var r = pole.getAttribute('data-rank');
            var f = pole.querySelector('.fl-flag');
            var raised = step === 'up' || (step === 'some' && up[r]);
            var top = pole.offsetHeight - f.offsetHeight;
            f.style.transitionDuration = (step === 'down' ? 3 : (r === '1' ? dur : dur * 0.92)) + 's';
            f.style.transform = 'translateY(' + (raised ? -top : 0) + 'px)';
        });
    }

    // The wind picture is the sensor's alone: the wind typed by hand goes with the weather.
    function renderWind() {
        var w = sensorWind();
        if (!w) return '';
        return '<div class="gfx-panel cr">' + windArrow(w) + '<div><div class="gfx-muted">' + esc(t('Wind')) + '</div><big>'
            + esc(w.speed) + '</big> ' + esc(w.unit) + '</div></div>';
    }

    // Weather symbols drawn from a few shapes, so that each stays readable at the size of a
    // corner. The skies themselves are listed by the server (gfx_skies).
    var SKY = (function () {
        var sun = '<circle cx="12" cy="12" r="4.6" fill="#f5c400"/><g stroke="#f5c400" stroke-width="1.6" stroke-linecap="round">'
            + '<path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6"/></g>';
        var smallSun = '<g transform="translate(-2.5,-3.5) scale(0.8)">' + sun + '</g>';
        var cloud = function (c) { return '<path d="M7 19h10.5a4 4 0 0 0 0-8 5.2 5.2 0 0 0-9.9 1.5A3.3 3.3 0 0 0 7 19z" fill="' + (c || '#fff') + '"/>'; };
        var drops = function (n, c) {
            var d = '';
            for (var i = 0; i < n; i++) d += '<path d="M' + (8 + i * 3.5) + ' 20.5l-1 2.4" stroke="' + (c || '#7fc4ff') + '" stroke-width="1.6" stroke-linecap="round"/>';
            return '<g transform="translate(0,-1)">' + d + '</g>';
        };
        var flakes = '<g fill="#fff"><circle cx="8.5" cy="21.5" r="1.1"/><circle cx="12.5" cy="22.6" r="1.1"/><circle cx="16.5" cy="21.5" r="1.1"/></g>';
        var bolt = '<path d="M12.5 15.5l-2.6 4.2h2.4l-1.4 3.6 4-5h-2.5l1.6-2.8z" fill="#f5c400"/>';
        var wind = function (y) {
            return '<g transform="translate(0,' + (y || 0) + ')" fill="none" stroke="#cfe6ff" stroke-width="1.6" stroke-linecap="round">'
                + '<path d="M3 9h11.5a2.5 2.5 0 1 0-2.4-3.2"/><path d="M3 13h15.5a2.5 2.5 0 1 1-2.4 3.2"/><path d="M3 17h7"/></g>';
        };
        var fog = '<g stroke="#cfd6de" stroke-width="1.6" stroke-linecap="round"><path d="M4 15h16M6 18h12M4 21h16"/></g>';
        var moon = '<path d="M15.5 3.5a8.5 8.5 0 1 0 5 13.2A7 7 0 0 1 15.5 3.5z" fill="#ffe9a8"/>';
        var hot = '<g transform="translate(3,0)"><rect x="7" y="3" width="4" height="12" rx="2" fill="#fff"/><circle cx="9" cy="17.5" r="3.6" fill="#ff5043"/><rect x="8.1" y="7" width="1.8" height="9" fill="#ff5043"/></g>';
        return {
            sun: sun, partly: smallSun + cloud(), cloud: cloud(), overcast: '<g transform="translate(-3,-3) scale(0.75)">' + cloud('#9aa6b2') + '</g>' + cloud('#c9d1d9'),
            drizzle: '<g transform="translate(0,-3)">' + cloud('#dfe5ea') + '</g>' + drops(2), rain: '<g transform="translate(0,-3)">' + cloud('#c9d1d9') + '</g>' + drops(3),
            showers: smallSun + '<g transform="translate(0,-3)">' + cloud() + '</g>' + drops(2), storm: '<g transform="translate(0,-4)">' + cloud('#9aa6b2') + '</g>' + bolt,
            snow: '<g transform="translate(0,-3)">' + cloud() + '</g>' + flakes, sleet: '<g transform="translate(0,-3)">' + cloud('#dfe5ea') + '</g>' + drops(1) + '<circle cx="15" cy="21.5" r="1.1" fill="#fff"/>',
            fog: '<g transform="translate(0,-6)">' + cloud('#dfe5ea') + '</g>' + fog, wind: wind(),
            sunwind: '<g transform="translate(-4,-4) scale(0.7)">' + sun + '</g>' + wind(4), cloudwind: '<g transform="translate(0,-6) scale(0.95)">' + cloud() + '</g>' + wind(6),
            rainwind: '<g transform="translate(0,-6)">' + cloud('#c9d1d9') + '</g>' + '<g transform="translate(-3,-1) skewX(-25)">' + drops(3) + '</g>',
            night: moon, hot: hot
        };
    })();

    function skyIcon(sky) {
        if (!SKY[sky]) return '';
        return '<svg class="cr-sky" viewBox="0 0 24 24">' + SKY[sky] + '</svg>';
    }

    function renderWeather(item) {
        var d = item.data || {};
        var w = windNow();
        var temp = d.temp !== undefined && d.temp !== '' ? '<big>' + esc(d.temp) + '°' + esc(d.unit || 'C') + '</big>' : '';
        var windLine = w ? '<div class="cr-w">' + windArrow(w) + esc(t('Wind')) + ' ' + esc(w.speed) + ' ' + esc(w.unit) + '</div>' : '';
        // Nothing typed and no wind: no empty frame on screen.
        if (!temp && !windLine && !String(d.text || '').trim()) return '';
        if ((d.sky || '') === 'none') {
            // Indoors: the place and, if wanted, the temperature, as text only.
            return '<div class="gfx-panel cr cr-text"><div>' + (d.text ? '<div class="cr-place">' + esc(d.text) + '</div>' : '') + temp + windLine + '</div></div>';
        }
        return '<div class="gfx-panel cr">' + skyIcon(d.sky || 'partly') + '<div>' + temp
            + (d.text ? '<div class="gfx-muted">' + esc(d.text) + '</div>' : '') + windLine + '</div></div>';
    }

    // The logos of the corner: all of them stacked, the one of the moment shown. Which one is
    // worked out from the clock shared with the server, so every output shows the same.
    function logoSeq(d) {
        if (d.seq && d.seq.length) return d.seq;
        return d.url ? [[d.url, 0]] : [];
    }

    function logoNow(seq) {
        var total = seq.reduce(function (a, s) { return a + Math.max(1, +s[1] || 0); }, 0);
        if (seq.length < 2 || !total) return seq.length ? seq[0][0] : '';
        var at = (now() / 1000) % total;
        for (var i = 0; i < seq.length; i++) {
            at -= Math.max(1, +seq[i][1] || 0);
            if (at < 0) return seq[i][0];
        }
        return seq[0][0];
    }

    // The drawing does not depend on the time (a redraw would cut the crossfade): turnLogos()
    // marks the logo of the moment.
    function renderLogo(item) {
        var seq = logoSeq(item.data || {});
        if (!seq.length) return '';
        var seen = {};
        var imgs = seq.filter(function (s) { return seen[s[0]] ? false : (seen[s[0]] = true); }).map(function (s) {
            return '<img src="' + esc(s[0]) + '" alt="" data-u="' + esc(s[0]) + '">';
        }).join('');
        return '<div class="cr-logo">' + imgs + '</div>';
    }

    // Between two polls, the logo of the moment changes on its own (a crossfade), in the corner
    // and in a list's title bar alike.
    function turnLogos(root) {
        var it = lastZones.logo;
        if (!it) return;
        var cur = logoNow(logoSeq(it.data || {}));
        Array.prototype.forEach.call((root || stage).querySelectorAll('.cr-logo img'), function (img) {
            img.classList.toggle('on', img.getAttribute('data-u') === cur);
        });
    }

    // A picture with room for the logos or the corner (a list's title bar, the middle of the
    // Full Screen scoreboard) draws them there; their own corner then stays empty, so nothing
    // overlaps. Filled again only when what they show changes: the crossfade goes on.
    function fillSlots(el) {
        Array.prototype.forEach.call(el.querySelectorAll('.gfx-slot'), function (box) {
            var z = box.getAttribute('data-z');
            var it = lastZones[z];
            var r = it ? (z === 'logo' ? renderLogo : renderers[it.r || it.g]) : null;
            var sig = it && r ? it.id + '|' + JSON.stringify(it.data || {}) + (z === 'corner' ? JSON.stringify(live.wind || null) + JSON.stringify(mwind) : '') : '';
            if (box.getAttribute('data-sig') === sig) return;
            box.setAttribute('data-sig', sig);
            box.innerHTML = sig ? r({ id: it.id, g: it.g, v: it.v, p: it.p || {}, data: it.data }) : '';
            box.parentNode.classList.toggle('gfx-slotted', box.innerHTML !== '');
            if (z === 'logo') turnLogos(box);
        });
    }

    // Which corners a picture on screen has taken in.
    function slotted(z) {
        return Object.keys(shown).some(function (k) {
            var box = shown[k].el.querySelector('.gfx-slot[data-z="' + z + '"]');
            return !!(box && box.innerHTML);
        });
    }

    function renderClip(item) {
        var d = item.data || {};
        return d.url ? '<video class="cl-video" src="' + esc(d.url) + '" autoplay playsinline' + (d.loop ? ' loop' : '') + '></video>' : '';
    }

    function renderTest(item) {
        // Filled with sample pictures once drawn (see layout()).
        if (item.v === 'layout') return '<div class="ts-layout"></div>';
        if (item.v === 'pattern') {
            var bars = ['#c0c0c0', '#c0c000', '#00c0c0', '#00c000', '#c000c0', '#c00000', '#0000c0', '#000'];
            return '<div class="ts-pattern">' + bars.map(function (c) { return '<i style="background:' + c + '"></i>'; }).join('')
                + '</div><div class="ts-label">1920 × 1080</div>';
        }
        return '<div class="ts-border"></div>';
    }


    /* ------------------------------------------------------------ */
    /* In-Venue bands and Full Screen cards                         */
    /* ------------------------------------------------------------ */

    // One band across the bottom third of the venue's screens, or one card in the middle of a
    // full screen display: the same drawing, bigger and with fewer details than on television.
    // Its bar is on the outer side, the panel unrolls from it as the lower thirds do.
    // right: what the title line holds on its right — true for the logos of a list (when they
    // are on), or the HTML of the match's tip.
    function band(kind, kicker, body, right) {
        var end = right === true ? slotHtml('logo') : right || '';
        var k = right !== undefined ? '<div class="bd-k bd-k-lg"><span>' + kicker + '</span>' + end + '</div>' : '<div class="bd-k">' + kicker + '</div>';
        return '<div class="bd bd-' + kind + '"><div class="bd-bar"></div><div class="bd-main gfx-panel">'
            + (kicker ? k : '') + body + '</div></div>';
    }

    function bandLine(h, s, img) {
        return '<div class="bd-flex">' + (img || '') + '<div class="bd-t"><div class="bd-h">' + h + '</div>'
            + (s ? '<div class="bd-s">' + s + '</div>' : '') + '</div></div>';
    }

    function cells(list) {
        return '<div class="bd-cells">' + list.join('') + '</div>';
    }

    // Cells in even rows: three at most a row, as many on each (4 = 2 + 2, 5 = 3 + 2), each cell
    // as wide as the others so the rows line up.
    function balanced(list) {
        var rows = Math.ceil(list.length / 3), per = Math.ceil(list.length / rows), html = '';
        for (var i = 0; i < list.length; i += per) html += '<div class="bd-gr">' + list.slice(i, i + per).join('') + '</div>';
        return '<div class="bd-grid" style="--per:' + per + '">' + html + '</div>';
    }

    // A name, a given name or a club too long for its line: the letters close up first (down to
    // -0.06em), then the text gets smaller (half its size at most), so it is read whole.
    function fitText(root) {
        if (!root.isConnected) return;
        Array.prototype.forEach.call(root.querySelectorAll('.gfx-fit'), function (x) {
            x.style.letterSpacing = '';
            x.style.fontSize = '';
            x.style.lineHeight = '';
            var avail = x.clientWidth;
            if (!avail || x.scrollWidth <= avail + 1) return;
            var cs = getComputedStyle(x), base = parseFloat(cs.fontSize), fs = base;
            var ls = (parseFloat(cs.letterSpacing) || 0) / base, n = Math.max(1, (x.textContent || '').length);
            var want = ls - (x.scrollWidth - avail) / base / n;
            if (want >= -0.06) { x.style.letterSpacing = want.toFixed(3) + 'em'; return; }
            // Smaller letters keep the height of their line: what is under them does not move.
            var h = x.offsetHeight;
            x.style.letterSpacing = '-0.06em';
            for (var i = 0; i < 3 && x.scrollWidth > avail && fs > base / 2; i++) {
                fs = Math.max(fs * avail / x.scrollWidth * 0.99, base / 2);
                x.style.fontSize = fs.toFixed(1) + 'px';
            }
            x.style.lineHeight = h + 'px';
        });
    }

    // A list that may be longer than the band: it scrolls up in a loop when it does not fit
    // (see scrollIfLong()), and stays still when it does.
    function rollBox(html) {
        return '<div class="bd-roll"><div class="bd-roll-in">' + html + '</div></div>';
    }

    function cell(k, n, c, lead) {
        return '<div class="bd-cell">' + (lead || '') + '<div>' + (k ? '<div class="bd-ck">' + k + '</div>' : '')
            + '<div class="bd-cn">' + n + '</div>' + (c ? '<div class="bd-cc">' + c + '</div>' : '') + '</div></div>';
    }

    // The form of the match band for a form of the television's score bar: the venue's band
    // has fewer forms (no timer of its own to hide, no mini score), the others give the full one.
    function bandForm(v) {
        var f = scForm(v);
        var b = { nobars: 'nobars', names: 'names', recap: 'recap' }[f.b] || 'full';
        return b + (f.one ? '_' + f.one.toLowerCase() : '');
    }

    // Qualification of one side, for the presentation of the match on the venue's screens; its
    // headings once, on a line of their own above the sides.
    function qualHtml(s) {
        return '<div class="bd-q"><span><b>' + esc(s.qualRank) + '</b></span><span><b>' + esc(s.qualScore) + '</b></span></div>';
    }

    function qualLabels() {
        return '<div class="bd-q"><span><small>' + esc(t('QualRank')) + '</small></span><span><small>' + esc(t('QualScore')) + '</small></span></div>';
    }

    // The match on the venue's screens: its presentation (one line per side with the
    // qualification), the names alone, and the forms of the score bar, all with the same rows
    // and the same parts, so that the band changes from one to the other without going out
    // (see morph()).
    function bandMatch(item, prev) {
        var m = item.data;
        if (!m || !m.L) return '';
        var f = scForm(item.g === 'score' ? bandForm(item.v) : 'present');
        var live = f.b === 'full' || f.b === 'nobars';
        var shooting = live ? shootingSide() : '';
        function row(k) {
            var s = m[k], ps = prev ? prev[k] : null;
            var total = m.mode === 'S' ? s.sets : s.score;
            var before = ps ? (m.mode === 'S' ? ps.sets : ps.score) : total;
            var win = live || f.b === 'recap' ? s.winner : false;
            var bdg = f.b === 'present' ? '' : badgeHtml(m, k, 'sc-bdg');
            var head = '<div class="bd-row' + (win ? ' w' : '') + (shooting === k ? ' sh' : '') + '" data-row="' + k + '">' + slot(s.flag)
                + '<div class="bd-n">' + nameHtml(s) + (bdg || '<small>' + esc(s.club || (s.members || []).join(' · ')) + '</small>') + '</div>';
            if (f.b === 'names') return head + '</div>';
            if (f.b === 'present') return head + '<div class="sc-var">' + qualHtml(s) + '</div></div>';
            var inner;
            if (f.b === 'recap') inner = recapCells(m, s);
            else inner = (f.b === 'full' ? '<div class="sc-ends">' + endsHtml(m, s) + '</div>' : '')
                + '<div class="sc-arrows">' + arrowsHtml(m, s, ps) + '</div><div class="bd-et">' + esc(endTotal(m, s)) + '</div>';
            return head + '<div class="sc-var">' + inner + '</div>'
                + '<div class="bd-tot' + (total !== before ? ' nw' : '') + '">' + esc(total) + '</div></div>';
        }
        var rows = '';
        if (f.b === 'recap') {
            rows = '<div class="bd-row bd-hd" data-row="H">' + slot('') + '<div class="bd-n"></div><div class="sc-var">' + recapLabels(m) + '</div>'
                + '<div class="bd-tot"><small>' + esc(m.mode === 'S' ? t('Sets') : t('Total')) + '</small></div></div>';
        }
        if (f.b === 'present' && (m.L.qualRank || m.L.qualScore || m.R.qualRank || m.R.qualScore)) {
            rows = '<div class="bd-row bd-hd" data-row="Q">' + slot('') + '<div class="bd-n"></div><div class="sc-var">' + qualLabels() + '</div></div>';
        }
        (f.one ? [f.one] : ['L', 'R']).forEach(function (k) { rows += row(k); });
        var timer = live ? timerHtml(false) : '';
        return band('match', esc(m.eventName) + ' · <b>' + esc(m.phaseLabel) + '</b>',
            '<div class="bd-flex"><div class="bd-rows">' + rows + '</div>'
            + (timer ? '<div class="bd-side">' + timer + '</div>' : '') + '</div>', live ? tipHtml(m, f.one) : '');
    }

    function bandName(item) {
        var c = item.data;
        if (!c) return '';
        var img = (c.photo && theme.photos ? '<img class="bd-photo" src="' + esc(c.photo) + '" alt="">' : '') + flag(c.flag);
        if (item.v === 'team') return band('name', esc(c.eventName), bandLine('<b class="gfx-fam">' + esc(c.name) + '</b>', esc((c.members || []).join(' · ')), flag(c.flag)));
        var kicker = '';
        if (item.v === 'event') kicker = esc(c.eventName);
        if (item.v === 'title') kicker = esc(c.title || '');
        if (item.v === 'medal' && c.medal) kicker = '<span class="gfx-medal gfx-medal-' + c.medal + '"></span>' + esc(t('Medal' + c.medal)) + ' · ' + esc(c.eventName);
        return band('name', kicker, bandLine(nameHtml(c), item.v === 'nameonly' ? '' : esc(c.club), img));
    }

    function bandBio(item) {
        var c = item.data;
        if (!c) return '';
        var lines = (c.bio || []).filter(Boolean).map(function (l) { return '<div>' + esc(l) + '</div>'; }).join('');
        var img = (c.photo && theme.photos ? '<img class="bd-photo" src="' + esc(c.photo) + '" alt="">' : '') + flag(c.flag);
        return band('bio', esc(c.club), bandLine(nameHtml(c), '', img) + (lines ? rollBox('<div class="bd-lines">' + lines + '</div>') : ''));
    }

    // The name as big as on the name band, the figures under it.
    function bandStats(item) {
        var c = item.data;
        if (!c) return '';
        var img = (c.photo && theme.photos ? '<img class="bd-photo" src="' + esc(c.photo) + '" alt="">' : '') + flag(c.flag);
        var list = statFigures(c).map(function (x) { return cell(esc(x[0]), esc(x[1])); });
        return band('stats', esc(c.eventName) + (c.club ? ' · ' + esc(c.club) : ''), bandLine(nameHtml(c), '', img) + cells(list));
    }

    function bandComp(item) {
        var d = item.data || {};
        var logo = d.logoL ? '<img class="bd-logo" src="' + esc(d.logoL) + '" alt="">' : '';
        return band('comp', esc(dateRange(d.from, d.to)), bandLine(esc(d.title), esc(d.sub), logo));
    }

    function bandCeremony(item) {
        var d = item.data || {};
        return band('ceremony', esc(d.title || t('Ceremony')), bandLine(esc(d.eventName), ''));
    }

    function medalCell(r) {
        return cell(esc(t('Medal' + r.r)), esc(r.n), esc(r.c || (r.m || []).join(' · ')),
            '<span class="pm-medal pm-' + r.r + '-m">' + r.r + '</span>' + slot(r.f));
    }

    // The medallists together. On the venue's screens: the first alone on the first line, in
    // the middle, then the second on the left and the third on the right of the second line.
    // On the full screen display: one under the other, in the order of the ranking.
    function medallists(list) {
        list = list.slice().sort(function (a, b) { return a.r - b.r; });
        if (CFG.output === 'screen') return '<div class="bd-pod bd-pod-list">' + list.map(medalCell).join('') + '</div>';
        var first = list.filter(function (r) { return r.r === 1; });
        var rest = list.filter(function (r) { return r.r !== 1; });
        return '<div class="bd-pod bd-pod-2l"><div class="bd-pod-1">' + first.map(medalCell).join('') + '</div>'
            + '<div class="bd-pod-23">' + rest.map(medalCell).join('') + '</div></div>';
    }

    function bandPodium(item) {
        var d = item.data;
        if (!d || !d.list) return '';
        var want = { p3: 3, p2: 2, p1: 1 }[item.v];
        var list = d.list.filter(function (r) { return !want || r.r === want; });
        if (!list.length) return '';
        return band('podium', esc(d.eventName), want ? cells(list.map(medalCell)) : medallists(list));
    }

    function bandPeople(item) {
        var d = item.data || {}, list = [], kicker = '';
        if (item.g === 'presenters') {
            kicker = esc(t('Presenters'));
            list = (d.list || []).map(function (p) { return cell('', esc(p.name), esc(p.title)); });
            if (list.length) return band('people', kicker, balanced(list));
        } else {
            var people = d.list || [];
            if (item.g === 'officialsfull') people = [].concat.apply([], (d.groups || []).map(function (g) { return g.list; }));
            kicker = item.g === 'officialsfull' ? esc(t(d.which === 'judges' ? 'JudgesBoard' : 'Officials'))
                : (item.v === 'match' ? esc(t('MatchOfficials')) + (d.phase ? ' · ' + esc(d.phase) : '') : esc(d.title || t('Officials')));
            list = people.map(function (o) {
                return cell(esc(o.post), nameHtml({ name: o.n, family: o.family, given: o.given }), esc(o.club), slot(o.flag));
            });
        }
        if (!list.length) return '';
        return band('people', kicker, rollBox(cells(list)));
    }

    function bandText(item) {
        var d = item.data || {};
        var lines = d.lines || [];
        var body = bandLine(esc(d.title), '');
        if (lines.length) body += rollBox('<div class="tx tx-cols bd-tx">' + lines.map(textLine).join('') + '</div>');
        return band('text', esc(d.sub), body);
    }

    // The whole day, one match a line; it scrolls when the band is too small for it.
    function bandSchedule(item) {
        var d = item.data;
        if (!d) return '';
        var rows = (d.rows || []).map(function (r) {
            return '<div class="bd-sch ' + esc(r.st) + '"><b>' + esc(r.h) + '</b><span class="bd-sch-ph">' + esc(r.ph) + '</span>'
                + '<span class="bd-sch-m">' + esc(r.L) + ' <span class="bd-vs">' + esc(t('Versus')) + '</span> ' + esc(r.R) + '</span>'
                + '<span class="bd-sch-ev">' + esc(r.ev) + '</span><i>' + esc(r.st === 'live' ? t('Live') : r.res) + '</i></div>';
        }).join('');
        return band('schedule', esc(t('Schedule')) + ' · ' + esc(dateRange(d.day, d.day)), rollBox(rows), true);
    }

    // The round being shot: the first one with a match not decided yet, else the last one.
    // The venue's bracket: the match of the moment, and the round before it for its two
    // archers; the final comes with the bronze match and the other way round. The match of the
    // moment is the one chosen on the control page or the live one (cur), else the first one
    // still to be shot.
    function bandBracket(item) {
        var d = item.data;
        if (!d || !d.phases || !d.phases.length) return '';
        var where = {};
        d.phases.forEach(function (p) {
            p.matches.forEach(function (mm) { where[mm.mn] = { p: p, mm: mm }; });
        });
        var cur = where[d.cur];
        if (!cur) {
            d.phases.slice().reverse().some(function (p) {
                return p.ph !== 1 && p.matches.some(function (mm) {
                    if (!mm.L.w && !mm.R.w) cur = { p: p, mm: mm };
                    return !!cur;
                });
            }) || (cur = where[0]);
        }
        if (!cur) return '';
        var a = cur.mm.mn, now = [cur];
        if (a === 0 && where[2]) now.push(where[2]);
        if (a === 2 && where[0]) now.unshift(where[0]);
        var before = (a < 4 ? [4, 6] : [2 * a, 2 * a + 2]).map(function (n) { return where[n]; }).filter(Boolean);
        var col = function (list, i, label) {
            return '<div class="br-col" style="--i:' + i + '">' + list.map(function (x, k) {
                return (label || !k ? '<h3>' + esc(x.p.label) + '</h3>' : '') + bracketMatch(x.mm);
            }).join('') + '</div>';
        };
        var cols = (before.length ? col(before, 0, false) : '') + col(now, before.length ? 1 : 0, true);
        return band('bracket', esc(d.eventName) + ' · <b>' + esc(cur.p.label) + '</b>', rollBox('<div class="bd-tree"><div class="br">' + cols + '</div></div>'), true);
    }

    function bandRanking(item) {
        var d = item.data;
        if (!d) return '';
        var sub = d.kind === 'final' ? t('FinalRanking') : t('QualRanking');
        return band('ranking', esc(d.eventName) + ' · ' + esc(sub), rollBox('<div class="bd-rk">' + (d.rows || []).map(function (r) {
            var club = Array.isArray(r.c) ? r.c.join(' · ') : r.c;
            return '<div><b>' + esc(r.r) + '</b>' + slot(r.f) + '<span class="bd-rk-n">' + esc(r.n) + '</span><small>' + esc(club) + '</small><i>' + esc(r.s) + '</i></div>';
        }).join('') + '</div>'), true);
    }

    var renderers = {
        score: renderScore, present: renderPresent,
        board: renderBoard, name: renderName, bio: renderBio, stats: renderStats, statscard: renderStatsCard, comp: renderComp,
        schedule: renderSchedule, bracket: renderBracket, ranking: renderRanking, ceremony: renderCeremony,
        podium: renderPodium, medals: renderMedals, presenters: renderPresenters, flags: renderFlags, text: renderText, textfull: renderTextFull,
        officials: renderOfficials, officialsfull: renderOfficialsFull,
        wind: renderWind, weather: renderWeather, logo: renderLogo, clip: renderClip, test: renderTest,
        'band-match': bandMatch, 'band-name': bandName, 'band-bio': bandBio, 'band-stats': bandStats,
        'band-comp': bandComp, 'band-ceremony': bandCeremony, 'band-podium': bandPodium,
        'band-people': bandPeople, 'band-text': bandText, 'band-schedule': bandSchedule, 'band-bracket': bandBracket,
        'band-ranking': bandRanking
    };

    /* ------------------------------------------------------------ */
    /* Showing and hiding                                           */
    /* ------------------------------------------------------------ */

    // A list sized for its place: the font is chosen so that a full page (the most lines a
    // page of this list has) fills the height the picture may take, and its widest line the
    // width, whatever the number of lines allowed in the settings and whatever the frame.
    function fitLists(el) {
        Array.prototype.forEach.call(el.querySelectorAll('table.ls[data-fit]'), function (tb) {
            var box = tb.closest('.fp'), room = box && box.parentElement;
            var n = tb.rows.length, want = +tb.getAttribute('data-fit');
            if (!box || !room || !n || !want) return;
            box.style.fontSize = '';
            var base = parseFloat(getComputedStyle(box).fontSize);
            var avail = room.clientHeight * 0.92;
            var other = box.scrollHeight - tb.offsetHeight;
            var need = other + tb.offsetHeight / n * want;
            // The widest line must fit too: the table's natural width against the panel's.
            var cs = getComputedStyle(box);
            var inner = box.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
            tb.style.width = 'auto';
            var wide = tb.offsetWidth;
            tb.style.width = '';
            if (!base || !avail || !need || !wide) return;
            var k = Math.max(0.45, Math.min(1.35, avail / need, inner / wide));
            if (Math.abs(k - 1) > 0.02) box.style.fontSize = (base * k).toFixed(2) + 'px';
        });
    }

    function settle(el) {
        fillSlots(el);
        tidyFlags(el);
        fitLists(el);
        fitText(el);
    }

    // A picture where nobody has a flag needs no column for them.
    function tidyFlags(el) {
        if (el.querySelector('.gfx-flag img')) return;
        Array.prototype.forEach.call(el.querySelectorAll('.gfx-flag-none'), function (x) { x.parentNode.removeChild(x); });
    }

    // When each picture was first shown here: its list scrolls from the top from that moment.
    var since = {};

    function scrollIfLong(el) {
        var id = el.getAttribute('data-id') || '';
        if (!since[id]) since[id] = now();
        Array.prototype.forEach.call(el.querySelectorAll('.bd-roll'), function (box) {
            var inner = box.querySelector('.bd-roll-in');
            var copy = box.querySelector('.bd-roll-copy');
            if (copy) copy.parentNode.removeChild(copy);
            box.classList.remove('on');
            inner.style.animation = '';
            if (inner.scrollHeight <= box.clientHeight + 2) return;
            copy = inner.cloneNode(true);
            copy.className = 'bd-roll-in bd-roll-copy';
            copy.setAttribute('aria-hidden', 'true');
            box.appendChild(copy);
            box.classList.add('on');
            var gap = parseFloat(getComputedStyle(stage).fontSize) * 1.5;
            var travel = inner.offsetHeight + gap;
            // About one and a half line of text a second, at the speed of the settings, after a
            // short stop on the first lines.
            var secs = travel / (parseFloat(getComputedStyle(stage).fontSize) * 1.6 * speed());
            var delay = 2.5 - (now() - since[id]) / 1000;
            if (delay < 0) delay = -((-delay) % secs);
            box.style.setProperty('--travel', travel + 'px');
            box.style.setProperty('--gap', gap + 'px');
            [inner, copy].forEach(function (x) {
                x.style.animation = 'gfx-roll ' + secs + 's linear ' + delay.toFixed(2) + 's infinite';
            });
        });
    }

    function leave(el) {
        // Shown again later, the same list starts again from its first page, from the top.
        var id = el.getAttribute('data-id');
        if (id) { delete since[id]; delete pagers[id]; }
        el.classList.add('gfx-leave');
        var v = el.querySelector('video');
        if (v) { try { v.pause(); } catch (e) { /* nothing to stop */ } }
        // Long enough for a panel to roll back into its bar, at the speed of the settings.
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 900 / speed());
    }

    // From one form of the score bar to another on the same match, the bar is not replaced:
    // what changes in a row rolls up, the total (or the sets) sliding over it towards the name,
    // a row that is not in the new form folds away, then the new part unrolls and a new row
    // opens. What stays the same does not move: from both sides to one, only the other row
    // folds. Title and names stay where they are. The match band of the venue changes form the
    // same way, from the presentation of the match to the names and the score.
    var SC_BASES = ['full', 'nobars', 'notime', 'names', 'recap', 'present'];

    function matchKey(d) {
        return d && d.L && d.R ? [d.eventName, d.phaseLabel, d.L.name, d.R.name].join('|') : '';
    }

    function formOf(x) {
        var r = x.r || x.g;
        if (r === 'score') return x.v;
        if (r === 'band-match') return x.g === 'score' ? bandForm(x.v) : (x.g === 'present' ? 'present' : '');
        return '';
    }

    function canMorph(cur, item, data) {
        var a = formOf(cur), b = formOf(item);
        return (cur.r || cur.g) === (item.r || item.g) && a !== b
            && SC_BASES.indexOf(scForm(a).b) >= 0 && SC_BASES.indexOf(scForm(b).b) >= 0
            && matchKey(cur.data) !== '' && matchKey(cur.data) === matchKey(data);
    }

    function speed() {
        return parseFloat(getComputedStyle(stage).getPropertyValue('--spd')) || 1;
    }

    // Close (open = false) or open an element along its width, or its height, from its own size
    // to nothing or back. Its inline style is what moves; it is removed once open again.
    function roll(el, open, dur, tall) {
        var cs = getComputedStyle(el);
        // A row folding in height fades too: its middle alone would otherwise stay visible.
        var props = tall ? ['height', 'minHeight', 'paddingTop', 'paddingBottom', 'borderTopWidth', 'opacity']
            : ['width', 'minWidth', 'paddingLeft', 'paddingRight'];
        var full = {}, none = {};
        props.forEach(function (k) { full[k] = cs[k]; none[k] = k === 'opacity' ? '0' : '0px'; });
        full[props[0]] = (tall ? el.offsetHeight : el.offsetWidth) + 'px';
        el.style.boxSizing = 'border-box';
        el.style.overflow = 'hidden';
        el.style.flexShrink = '0';
        props.forEach(function (k) { el.style[k] = (open ? none : full)[k]; });
        void el.offsetWidth;
        el.style.transition = props.map(function (k) {
            return k.replace(/[A-Z]/g, function (c) { return '-' + c.toLowerCase(); }) + ' ' + dur + 's cubic-bezier(.4, 0, .2, 1)';
        }).join(', ');
        props.forEach(function (k) { el.style[k] = (open ? full : none)[k]; });
    }

    function rowsOf(root) {
        var out = {};
        Array.prototype.forEach.call(root.querySelectorAll('[data-row]'), function (r) { out[r.getAttribute('data-row')] = r; });
        return out;
    }

    // Badges under or inside a score: the winner, the arrow that can win, the shoot-off. One that
    // appears unrolls, one that goes away folds, whether the bar changes form or is redrawn
    // for news (the end of the match). Told apart by their class and their place, not their
    // text: "10 to win" becoming "9 to win" is the same badge.
    var BADGE = '.sc-tip, .vs-win, .sc-bdg, .scm-bdg';

    // A badge of a side carries its side and kind (data-b): "unofficial" becoming "winner" is
    // another badge, the old one folds and the new one unrolls.
    function badgeSig(b) {
        if (b.getAttribute('data-b')) return 'b|' + b.getAttribute('data-b');
        return b.className + '|' + (b.parentNode ? b.parentNode.className.replace(/\s*\bw\b/, '') : '');
    }

    function badgesOf(root) {
        return Array.prototype.slice.call(root.querySelectorAll(BADGE));
    }

    // Badges of el that the new html does not have.
    function badgesLeaving(el, html) {
        var probe = document.createElement('div');
        probe.innerHTML = html;
        var keep = badgesOf(probe).map(badgeSig);
        return badgesOf(el).filter(function (b) { return keep.indexOf(badgeSig(b)) < 0; });
    }

    // After a redraw: unroll the badges that were not there before.
    function badgesCome(el, before, dur) {
        var come = badgesOf(el).filter(function (b) { return before.indexOf(badgeSig(b)) < 0; });
        come.forEach(function (b) { roll(b, true, dur, b.getAttribute('data-roll') !== 'w'); });
        return come;
    }

    // A redraw in place that takes a badge away: the badge folds first, then the news is drawn.
    function redrawBadges(zone, cur, html) {
        var spd = speed(), d1 = 0.3 / spd, d2 = 0.4 / spd;
        var before = badgesOf(cur.el).map(badgeSig);
        var leaving = theme.anim === 'none' ? [] : badgesLeaving(cur.el, html);
        var token = cur.morph = (cur.morph || 0) + 1;
        var alive = function () { return shown[zone] === cur && cur.morph === token; };
        var draw2 = function () {
            cur.el.classList.add('gfx-again');
            cur.el.innerHTML = cur.html;
            cur.pending = false;
            settle(cur.el);
            syncBars(cur.el);
            scrollIfLong(cur.el);
            if (theme.anim === 'none') { cur.busy = false; return; }
            var come = badgesCome(cur.el, before, d2);
            if (!come.length) { cur.busy = false; return; }
            setTimeout(function () {
                if (!alive()) return;
                come.forEach(function (b) { b.removeAttribute('style'); });
                cur.busy = false;
                if (cur.pending) { cur.pending = false; redrawBadges(zone, cur, cur.html); }
            }, d2 * 1000 + 50);
        };
        cur.html = html;
        cur.pending = false;
        cur.busy = true;
        if (!leaving.length) { draw2(); return; }
        leaving.forEach(function (b) { roll(b, false, d1, b.getAttribute('data-roll') !== 'w'); });
        setTimeout(function () { if (alive()) draw2(); }, d1 * 1000 + 60);
    }

    function morph(zone, cur, item, data, html) {
        var el = cur.el;
        el.classList.remove('gfx-v-' + cur.v);
        el.classList.add('gfx-v-' + item.v);
        el.setAttribute('data-id', item.id);
        cur.id = item.id;
        cur.g = item.g;
        cur.v = item.v;
        cur.data = data;
        cur.html = html;
        cur.pending = false;
        var token = cur.morph = (cur.morph || 0) + 1;
        if (theme.anim === 'none') { el.innerHTML = html; settle(el); return; }
        var spd = speed(), d1 = 0.35 / spd, d2 = 0.45 / spd;
        var probe = document.createElement('div');
        probe.innerHTML = html;
        var before = rowsOf(el), after = rowsOf(probe);
        // The same part, without the marks of a new arrow, so that a fresh arrow alone does not
        // count as a change of form.
        var bare = function (x) { return x ? x.innerHTML.replace(/ nw\b/g, '') : null; };
        var part = function (row, sel) { return row ? row.querySelector(sel) : null; };
        var VAR = '.sc-var', TOT = '.sc-tot, .bd-tot', SIDE = '.sc-side, .bd-side';
        var gone = [], open = {};
        Object.keys(before).forEach(function (k) {
            if (!after[k]) { roll(before[k], false, d1, true); gone.push(before[k]); return; }
            var va = part(before[k], VAR), vb = part(after[k], VAR);
            var ta = part(before[k], TOT), tb = part(after[k], TOT);
            var o = open[k] = {};
            if (va && bare(va) !== bare(vb)) { roll(va, false, d1); gone.push(va); }
            if (vb && bare(va) !== bare(vb)) o.v = true;
            if (ta && !tb) { roll(ta, false, d1); gone.push(ta); }
            if (tb && !ta) o.t = true;
        });
        var sa = el.querySelector(SIDE), sb = probe.querySelector(SIDE);
        if (sa && !sb) { roll(sa, false, d1); gone.push(sa); }
        var hadBadges = badgesOf(el).map(badgeSig);
        badgesLeaving(el, html).forEach(function (b) { roll(b, false, d1, b.getAttribute('data-roll') !== 'w'); gone.push(b); });
        cur.busy = true;
        var alive = function () { return shown[zone] === cur && cur.morph === token; };
        setTimeout(function () {
            if (!alive()) return;
            el.innerHTML = cur.html;
            settle(el);
            cur.pending = false;
            var come = [];
            var rows = rowsOf(el);
            Object.keys(rows).forEach(function (k) {
                if (!before[k]) { roll(rows[k], true, d2, true); come.push(rows[k]); return; }
                var o = open[k] || {};
                var v = o.v && part(rows[k], VAR), tt = o.t && part(rows[k], TOT);
                if (v) { roll(v, true, d2); come.push(v); }
                if (tt) { roll(tt, true, d2); come.push(tt); }
            });
            var side = !sa && el.querySelector(SIDE);
            if (side) { roll(side, true, d2); come.push(side); }
            come = come.concat(badgesCome(el, hadBadges, d2));
            setTimeout(function () {
                if (!alive()) return;
                come.forEach(function (e) { e.removeAttribute('style'); });
                cur.busy = false;
                if (cur.pending) { cur.pending = false; redrawBadges(zone, cur, cur.html); }
            }, d2 * 1000 + 50);
        }, gone.length ? d1 * 1000 + 60 : 0);
    }

    function draw(zone, item) {
        var cur = shown[zone];
        if (!item) {
            if (cur) { leave(cur.el); delete shown[zone]; }
            return;
        }
        var data = item.data;
        // Frozen arrows: keep showing the match as it was when the operator froze it.
        if (opts.arrows === 'freeze' && item.g === 'score' && cur && cur.id === item.id) {
            data = frozen[zone] || cur.data;
            frozen[zone] = data;
        } else {
            delete frozen[zone];
        }
        var view = { id: item.id, g: item.g, v: item.v, p: item.p, data: data };
        var r = item.r || item.g;
        var html = renderers[r] ? renderers[r](view, cur && cur.id === item.id ? cur.data : null) : '';
        if (cur && html && (cur.id !== item.id || cur.v !== item.v) && canMorph(cur, item, data)) {
            morph(zone, cur, item, data, html);
            return;
        }
        if (cur && cur.id === item.id) {
            if (cur.busy) {
                // Rolling from one form to another: the news waits for the end of the move.
                if (cur.html !== html) { cur.html = html; cur.pending = true; }
                cur.data = data;
                return;
            }
            if (cur.html !== html) {
                if (item.g === 'clip') return;
                // Redrawn in place: what animates on entrance (rounds of a bracket) stays put;
                // a badge that comes or goes unrolls or folds.
                redrawBadges(zone, cur, html);
            }
            cur.data = data;
            cur.g = item.g;
            cur.v = item.v;
            if (item.g === 'flags') flagsStep(cur.el, view);
            return;
        }
        if (cur) leave(cur.el);
        if (!html) { delete shown[zone]; return; }
        var el = document.createElement('div');
        // Graphic and variant as classes: a stylesheet can place or restyle one picture alone.
        el.className = 'gfx-item gfx-enter gfx-g-' + item.g + ' gfx-v-' + item.v + (item.r ? ' gfx-r-' + item.r : '');
        el.innerHTML = html;
        el.setAttribute('data-id', item.id);
        // A picture with a coloured bar comes in by its bar (see out.css).
        if (el.querySelector('.lt-bar, .sd-bar, .cm-bar, .bd-bar')) el.classList.add('gfx-barred');
        settle(el);
        zoneEl(zone).appendChild(el);
        fitText(el);
        shown[zone] = { id: item.id, g: item.g, v: item.v, r: item.r || '', el: el, data: data, html: html };
        scrollIfLong(el);
        // Two frames so the browser has drawn the starting position before moving.
        requestAnimationFrame(function () { requestAnimationFrame(function () { el.classList.remove('gfx-enter'); }); });
        if (item.g === 'flags') setTimeout(function () { flagsStep(el, view); }, 60);
        if (item.g === 'clip') {
            var vid = el.querySelector('video');
            if (vid && vid.play) vid.play().catch(function () { vid.muted = true; vid.play().catch(function () { /* stays still */ }); });
        }
    }

    var lastZones = {};

    function apply(res) {
        theme = res.theme || theme;
        A = res.air || A;
        opts = res.opts || opts;
        live = res.live || {};
        mwind = res.mwind || {};
        applyTheme();
        var zones = res.zones || {};
        // Pictures at the bottom move up above a score bar there; the ceremony title moves down
        // below a corner picture.
        var sc = zones.score && zones.score.data ? zones.score : null;
        stage.classList.toggle('gfx-has-score', !!sc && sc.v !== 'minitop');
        lastZones = zones;
        ['full', 'score', 'lower', 'side', 'top', 'band', 'logo', 'corner', 'flags', 'clip', 'test'].forEach(function (z) {
            draw(z, zones[z] || null);
        });
        Object.keys(shown).forEach(function (k) { fillSlots(shown[k].el); });
        var inLogo = slotted('logo'), inCorner = slotted('corner');
        stage.classList.toggle('gfx-in-logo', inLogo);
        stage.classList.toggle('gfx-in-corner', inCorner);
        stage.classList.toggle('gfx-has-corner', !!zones.corner && !inCorner);
        stage.classList.toggle('gfx-has-logo', !!zones.logo && !inLogo);
        turnLogos();
        measure();
        layout(res.layout || null);
    }

    // Positions test: every main picture of this output at once, outlined and named, drawn by
    // the same code and the same stylesheet as on air, so each falls exactly where it will.
    var LAY_COLOURS = ['#ffd400', '#00e5ff', '#ff4dd2', '#7cff4d', '#ff8a00', '#b39cff', '#ff5a5a', '#4dffd2', '#ffffff'];
    function layout(list) {
        var box = shown.test && shown.test.el.querySelector('.ts-layout');
        if (!box || !list) return;
        // Pictures that share a place share its outline: their names are set side by side.
        var inZone = {};
        box.innerHTML = list.map(function (s, i) {
            var r = s.r || s.g;
            var k = inZone[s.zone] = (inZone[s.zone] || 0) + 1;
            var html = renderers[r] ? renderers[r]({ g: s.g, v: s.v, p: s.p || {}, data: s.data }, null) : '';
            return '<div class="gfx-z gfx-z-' + esc(s.zone) + '"><div class="gfx-item gfx-lay gfx-g-' + esc(s.g) + ' gfx-v-' + esc(s.v)
                + '" style="--lay:' + LAY_COLOURS[i % LAY_COLOURS.length] + ';--k:' + (k - 1) + '">' + html
                + '<span class="ts-tag">' + esc(t(s.label)) + '</span></div></div>';
        }).join('');
        box.classList.toggle('gfx-has-score', !!box.querySelector('.gfx-z-score > .gfx-v-full'));
        box.classList.toggle('gfx-has-corner', !!box.querySelector('.gfx-z-corner > .gfx-item'));
        var sc = box.querySelector('.gfx-z-score > .gfx-v-full');
        var sd = box.querySelector('.gfx-z-side > .gfx-item');
        box.style.setProperty('--sch', sc ? sc.offsetHeight + 'px' : '0px');
        box.style.setProperty('--sdw', sd ? (sd.offsetWidth + 24) + 'px' : '0px');
    }

    // What sits beside a picture is measured, not guessed: a score bar grows with a title, a
    // shoot-off or a second line of names, and a picture above it must clear it.
    var watched = null;
    function measure() {
        var sc = shown.score && lastZones.score && lastZones.score.v !== 'minitop' ? shown.score.el : null;
        var sd = shown.side ? shown.side.el : null;
        var lg = shown.logo && !stage.classList.contains('gfx-in-logo') ? shown.logo.el : null;
        var cn = shown.corner && !stage.classList.contains('gfx-in-corner') ? shown.corner.el : null;
        stage.style.setProperty('--sch', sc ? sc.offsetHeight + 'px' : '0px');
        stage.style.setProperty('--sdw', sd ? (sd.offsetWidth + 24) + 'px' : '0px');
        // Top right, one under the other: the logos, the weather or the wind, a ceremony title.
        stage.style.setProperty('--lgh', lg ? lg.offsetHeight + 'px' : '0px');
        stage.style.setProperty('--cnh', (lg ? lg.offsetHeight : 0) + (cn ? cn.offsetHeight : 0) + 'px');
        // The score bar coming or going changes the room of a full-frame list.
        if (shown.full) { fitLists(shown.full.el); fitText(shown.full.el); }
        if (window.ResizeObserver) {
            if (!watched) watched = new ResizeObserver(function () { measure(); });
            watched.disconnect();
            [sc, sd, lg, cn].forEach(function (e) { if (e) watched.observe(e); });
        }
    }

    // Timer and page turns move between polls: redraw what depends on the clock.
    function tick() {
        turnLogos();
        Object.keys(lastZones).forEach(function (z) {
            var it = lastZones[z];
            if (!it || !shown[z] || shown[z].id !== it.id) return;
            if (['score', 'ranking', 'schedule'].indexOf(it.g) < 0) return;
            draw(z, it);
        });
    }

    function poll() {
        var url = CFG.state + '?k=' + encodeURIComponent(CFG.key) + '&o=' + CFG.output + '&m=' + CFG.mode
            + '&fp=' + encodeURIComponent(fp) + (CFG.preview ? '&preview=1' : '')
            + (CFG.demo ? '&demo=1&g=' + encodeURIComponent(CFG.demo) : '');
        var started = Date.now();
        fetch(url, { cache: 'no-store', credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                failures = 0;
                if (res.now) clockOffset = res.now - Math.round((started + Date.now()) / 2);
                if (res.error) return;
                if (!res.same) {
                    fp = res.fp || '';
                    apply(res);
                }
            })
            .catch(function () { failures++; })
            .then(function () {
                if (CFG.demo && fp === 'demo') return;
                var wait = (theme.poll || 1000) * Math.min(5, 1 + failures);
                setTimeout(poll, wait);
            });
    }

    window.addEventListener('resize', fit);
    // A font that arrives late changes the height of the lines: measure the lists again.
    if (document.fonts && document.fonts.addEventListener) {
        document.fonts.addEventListener('loadingdone', function () {
            Object.keys(shown).forEach(function (z) { scrollIfLong(shown[z].el); fitText(shown[z].el); });
        });
    }
    fit();
    poll();
    setInterval(tick, 1000);
})();
