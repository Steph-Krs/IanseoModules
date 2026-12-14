/*
 * GFX: the control page.
 *
 * Builds every control from the competition's data (api/control.php?a=boot), then follows the
 * state every two seconds: what is on air, which output pages are connected, which match the
 * scorers marked as live. A click on a picture button prepares the picture in the preview, a
 * Shift+click puts it on air (the "send directly" box swaps the two); clicking the button of a
 * picture already there takes it away, alone. SEND moves the preview to air, SWAP exchanges
 * the preview and the air.
 *
 * Three outputs: television, the venue's screens, a full screen display. The operator ticks
 * those in use; the page then shows only the pictures they can draw and a button per output.
 * The venue and the full screen follow the television unless unhooked: driving one of them then
 * drives the television too. Unhooked, each has its own preview and air.
 *
 * The "buttons" tab saves what is in the preview as numbered buttons, pressed from a Stream
 * Deck or Companion through their links (api/deck.php), or from the number keys of this page
 * (a FreeDeck sends keystrokes).
 *
 * Every word comes from window.GFX_T, published by the page in the operator's language.
 */
(function () {
    'use strict';

    var C = window.GFX_CTL || {};
    var T = window.GFX_T || {};
    var root = document.getElementById('gfx-app');
    if (!root || !C.key) return;

    var S = {
        boot: null,
        output: 'tv',
        direct: false,
        tab: 'score',
        match: { mode: 'live', t: 0, e: '', m: 0 },
        evFilter: '',
        found: null,            // archer found by name in the Archers tab: {en, label}
        event: null,
        day: '',
        status: null,
        form: {},
        format: '16x9',
        guides: false,
        offPick: {},
        rotaEvent: '',
        searchTimer: 0
    };

    /* ------------------------------------------------------------ */
    /* Helpers                                                      */
    /* ------------------------------------------------------------ */

    function tr(key, a) {
        var s = T[key] !== undefined ? T[key] : '[[' + key + ']]';
        if (a === undefined) return s;
        if (typeof a === 'object') {
            Object.keys(a).forEach(function (k) { s = s.split('{$a[' + k + ']}').join(a[k]); });
            return s;
        }
        return s.split('{$a}').join(a);
    }
    function esc(s) {
        return String(s === null || s === undefined ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function $(id) { return document.getElementById(id); }

    function api(action, data, method) {
        var url = C.api + '?a=' + action + '&o=' + S.output;
        var init = { credentials: 'same-origin', cache: 'no-store' };
        if (method === 'POST') {
            var body = new URLSearchParams();
            body.append('csrf', C.token);
            Object.keys(data || {}).forEach(function (k) {
                var v = data[k];
                body.append(k, typeof v === 'object' ? JSON.stringify(v) : v);
            });
            init.method = 'POST';
            init.body = body;
        } else if (data) {
            Object.keys(data).forEach(function (k) { url += '&' + k + '=' + encodeURIComponent(data[k]); });
        }
        return fetch(url, init).then(function (r) { return r.json(); }).then(function (res) {
            if (res.error) { toast(res.msg || tr('ErrAction'), true); throw new Error(res.msg); }
            return res;
        });
    }

    var toastTimer = 0;
    function toast(msg, bad) {
        var el = $('gfx-toast');
        if (!el) { el = document.createElement('div'); el.id = 'gfx-toast'; document.body.appendChild(el); }
        el.textContent = msg;
        el.className = 'gfx-toast show' + (bad ? ' bad' : '');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.className = 'gfx-toast'; }, 2600);
    }

    // Only television has other frames than 16:9 (social networks).
    function frameOf(o) { return o === 'tv' ? S.format : '16x9'; }

    function outUrl(mode, o) {
        o = o || S.output;
        return C.out + '?k=' + C.key + '&o=' + o + '&m=' + mode + '&f=' + frameOf(o) + '&preview=1' + (S.guides && o === 'tv' ? '&guides=1' : '');
    }

    function reloadMonitors() {
        $('gfx-pvw').src = outUrl('pvw');
        $('gfx-pgm').src = outUrl('pgm');
        root.querySelector('.gfx-monitors').setAttribute('data-f', frameOf(S.output));
        renderThumbs();
    }

    /* ------------------------------------------------------------ */
    /* Outputs                                                      */
    /* ------------------------------------------------------------ */

    var OUT_NAMES = { tv: 'OutputTv', venue: 'OutputVenue', screen: 'OutputScreen' };

    function used() {
        var list = (S.boot && S.boot.texts && S.boot.texts.outputs) || ['tv'];
        return (S.boot.outputs || ['tv']).filter(function (o) { return list.indexOf(o) >= 0; });
    }

    function synced(o) {
        var on = S.status && S.status.onair;
        return o !== 'tv' && !!(on && on.sync && on.sync[o]);
    }

    // The state the operator drives: the television's while the chosen output follows it.
    function lead() {
        var on = S.status && S.status.onair;
        if (!on) return null;
        return on[synced(S.output) ? 'tv' : S.output] || null;
    }

    // Pictures played on the chosen output alone (a clip).
    function onlyOf(o) {
        var on = S.status && S.status.onair;
        return (on && on.only && on.only[o]) || { pvw: {}, pgm: {} };
    }

    // Is a picture worth a button: at least one output in use can draw it.
    function useful(g, v) {
        var list = (S.boot.useful && S.boot.useful[g] && S.boot.useful[g][v]) || ['tv'];
        return used().some(function (o) { return list.indexOf(o) >= 0; });
    }

    function renderOutputs() {
        var list = used();
        var html = '';
        if (list.length > 1) {
            html = list.map(function (o) {
                return '<button type="button" data-o="' + o + '" class="' + (S.output === o ? 'on' : '') + '">' + esc(tr(OUT_NAMES[o]))
                    + (synced(o) ? ' <small>⇄</small>' : '') + '</button>';
            }).join('');
        }
        $('gfx-outputs').innerHTML = html;
        Array.prototype.forEach.call($('gfx-outputs').querySelectorAll('button'), function (b) {
            b.addEventListener('click', function () { setOutput(b.getAttribute('data-o')); });
        });

        var body = '<div class="gfx-used-l">' + S.boot.outputs.map(function (o) {
            return '<label class="gfx-tog"><input type="checkbox" data-use="' + o + '"' + (list.indexOf(o) >= 0 ? ' checked' : '') + '> ' + esc(tr(OUT_NAMES[o])) + '</label>';
        }).join('') + '</div>';
        S.boot.outputs.forEach(function (o) {
            if (o === 'tv') return;
            body += '<label class="gfx-tog"><input type="checkbox" data-sync="' + o + '"' + (synced(o) ? ' checked' : '') + '> '
                + esc(tr('FollowsTv', tr(OUT_NAMES[o]))) + '</label>';
        });
        $('gfx-used-body').innerHTML = body + '<div class="gfx-note">' + esc(tr('NoteOutputsUsed')) + '</div>';
        Array.prototype.forEach.call($('gfx-used-body').querySelectorAll('[data-use]'), function (c) {
            c.addEventListener('change', function () {
                var next = S.boot.outputs.filter(function (o) {
                    var x = $('gfx-used-body').querySelector('[data-use="' + o + '"]');
                    return x && x.checked;
                });
                if (!next.length) { c.checked = true; return; }
                saveTexts({ outputs: next }).then(function () {
                    if (used().indexOf(S.output) < 0) { setOutput(used()[0]); return; }
                    renderOutputs();
                    reloadMonitors();
                    renderAll();
                });
            });
        });
        Array.prototype.forEach.call($('gfx-used-body').querySelectorAll('[data-sync]'), function (c) {
            c.addEventListener('change', function () {
                api('sync', { which: c.getAttribute('data-sync'), on: c.checked ? 1 : 0 }, 'POST').then(function (res) {
                    setStatus(res);
                    renderOutputs();
                    renderAll();
                });
            });
        });
        $('gfx-fmt').disabled = S.output !== 'tv';
        $('gfx-guides').disabled = S.output !== 'tv' || S.format !== '16x9';
    }

    // What the other outputs in use show on air, small, under the monitors.
    function renderThumbs() {
        var others = used().filter(function (o) { return o !== S.output; });
        var el = $('gfx-thumbs');
        var want = others.join(',') + '|' + S.format;
        if (el.getAttribute('data-o') === want) return;
        el.setAttribute('data-o', want);
        el.innerHTML = others.map(function (o) {
            return '<div class="gfx-thumb"><div class="gfx-mon-h gfx-pgm-h">' + esc(tr(OUT_NAMES[o])) + ' · ' + esc(tr('OnAir')) + '</div>'
                + '<div class="gfx-screen"><iframe src="' + esc(outUrl('pgm', o)) + '" title="' + esc(tr(OUT_NAMES[o])) + '"></iframe></div></div>';
        }).join('');
    }

    /* ------------------------------------------------------------ */
    /* Selection: match, archer, event                              */
    /* ------------------------------------------------------------ */

    function matchParam() {
        if (S.match.mode === 'live') return { ref: 'live' };
        return { ref: 'pick', t: S.match.t, e: S.match.e, m: S.match.m };
    }

    // Who a button of the Archers tab is for: a side of the match (L, R) or the archer found
    // by name (E).
    function archerParam(who) {
        if (who === 'E') return S.found ? { en: S.found.en } : null;
        var p = matchParam();
        p.side = who;
        return p;
    }

    function currentMatch() {
        var ref = S.match.mode === 'live' ? (S.status && S.status.live) : S.match;
        if (!ref || !S.boot) return null;
        for (var i = 0; i < S.boot.matches.length; i++) {
            var m = S.boot.matches[i];
            if (m.t === ref.t && m.e === ref.e && m.m === ref.m) return m;
        }
        return null;
    }

    // The key under which bios and notes of an archer or a team are saved.
    function cardKey(who) {
        if (who === 'E') return S.found ? 'E' + S.found.en : '';
        var m = currentMatch();
        return m && m[who] ? m[who].k || '' : '';
    }

    function renderMatch() {
        var el = $('gfx-match');
        var live = S.status && S.status.live;
        var liveM = null;
        if (live && S.boot) S.boot.matches.forEach(function (m) { if (m.t === live.t && m.e === live.e && m.m === live.m) liveM = m; });
        var liveTxt = liveM ? esc(liveM.ev + ' · ' + liveM.ph + ' — ' + liveM.L.n + ' / ' + liveM.R.n) : '<i>' + esc(tr('NoLiveMatch')) + '</i>';
        // Several matches live at once: the first one in the schedule is followed; each can be picked.
        var lives = (S.status && S.status.lives) || [];
        if (lives.length > 1 && S.boot) {
            liveTxt += '<div class="gfx-lives"><b>' + esc(tr('SeveralLive', lives.length)) + '</b> ' + lives.map(function (r) {
                var mm = null;
                S.boot.matches.forEach(function (x) { if (x.t === r.t && x.e === r.e && x.m === r.m) mm = x; });
                return '<button type="button" class="gfx-btn gfx-small" data-live="' + r.t + '|' + esc(r.e) + '|' + r.m + '">'
                    + esc(mm ? mm.ev + ' · ' + mm.L.n + ' / ' + mm.R.n : r.e) + '</button>';
            }).join(' ') + '</div>';
        }

        var events = matchEvents();
        var evOpts = '<option value="">' + esc(tr('AllEvents')) + '</option>' + events.map(function (e) {
            return '<option value="' + esc(e.k) + '"' + (S.evFilter === e.k ? ' selected' : '') + '>' + esc(e.n) + '</option>';
        }).join('');
        var list = (S.boot ? S.boot.matches : []).filter(function (m) { return !S.evFilter || S.evFilter === m.t + '|' + m.e; });
        var mOpts = list.map(function (m) {
            var v = m.t + '|' + m.e + '|' + m.m;
            var sel = S.match.mode === 'pick' && S.match.t === m.t && S.match.e === m.e && S.match.m === m.m;
            var st = m.live ? ' ● ' : (m.done ? ' ✓ ' : ' ');
            return '<option value="' + esc(v) + '"' + (sel ? ' selected' : '') + '>' + esc((m.hour ? m.hour + ' ' : '') + m.ev + ' · ' + m.ph + st + m.L.n + ' – ' + m.R.n) + '</option>';
        }).join('');

        el.innerHTML = '<div class="gfx-step">1</div><div class="gfx-match-body">'
            + '<label class="gfx-radio"><input type="radio" name="gfx-mm" value="live"' + (S.match.mode === 'live' ? ' checked' : '') + '> <b>' + esc(tr('FollowLive')) + '</b></label> '
            + '<span class="gfx-live-name">' + liveTxt + '</span><br>'
            + '<label class="gfx-radio"><input type="radio" name="gfx-mm" value="pick"' + (S.match.mode === 'pick' ? ' checked' : '') + '> <b>' + esc(tr('PickMatch')) + '</b></label> '
            + '<select id="gfx-evf">' + evOpts + '</select> <select id="gfx-msel">' + mOpts + '</select> '
            + '</div>';

        Array.prototype.forEach.call(el.querySelectorAll('input[name=gfx-mm]'), function (r) {
            r.addEventListener('change', function () {
                S.match.mode = r.value;
                if (r.value === 'pick') pickFromSelect();
                renderAll();
            });
        });
        Array.prototype.forEach.call(el.querySelectorAll('[data-live]'), function (b) {
            b.addEventListener('click', function () {
                var p = b.getAttribute('data-live').split('|');
                S.match = { mode: 'pick', t: +p[0], e: p[1], m: +p[2] };
                renderAll();
            });
        });
        $('gfx-evf').addEventListener('change', function () { S.evFilter = this.value; keepSelection(); renderMatch(); });
        $('gfx-msel').addEventListener('change', function () { S.match.mode = 'pick'; pickFromSelect(); renderAll(); });
    }

    // Events that have matches, in the order of the events of the competition.
    function matchEvents() {
        var has = {};
        (S.boot ? S.boot.matches : []).forEach(function (m) { has[m.t + '|' + m.e] = m.ev; });
        var out = [];
        (S.boot ? S.boot.events : []).forEach(function (e) {
            var k = e.t + '|' + e.e;
            if (has[k] !== undefined) { out.push({ k: k, n: has[k] }); delete has[k]; }
        });
        Object.keys(has).forEach(function (k) { out.push({ k: k, n: has[k] }); });
        return out;
    }

    function pickFromSelect() {
        var v = ($('gfx-msel') && $('gfx-msel').value) || '';
        var p = v.split('|');
        if (p.length === 3) { S.match.t = +p[0]; S.match.e = p[1]; S.match.m = +p[2]; }
    }

    /* ------------------------------------------------------------ */
    /* Buttons                                                      */
    /* ------------------------------------------------------------ */

    // Is this picture in the preview or on air? Lights the button accordingly.
    // A button of the Archers tab only lights for its own archer.
    function sameArcher(it, who) {
        if (!who) return true;
        var p = it.p || {};
        if (who === 'E') return !!S.found && +p.en === S.found.en;
        return p.side === who && p.en === undefined;
    }

    function stateOf(g, v, who) {
        var st = lead();
        if (!st) return '';
        var on = '';
        ['pvw', 'pgm'].forEach(function (mode) {
            Object.keys(st[mode] || {}).forEach(function (z) {
                var it = st[mode][z];
                if (it && it.g === g && (v === undefined || it.v === v) && sameArcher(it, who)) on = mode;
            });
        });
        return on;
    }

    function btn(g, v, label, who) {
        if (!useful(g, v)) return '';
        var st = stateOf(g, v, who);
        return '<button type="button" class="gfx-g' + (st ? ' gfx-' + st : '') + '" data-g="' + g + '" data-v="' + esc(v) + '"'
            + (who ? ' data-who="' + who + '"' : '') + '>' + esc(label) + '</button>';
    }

    // A group left without any button by the outputs in use is not shown.
    function group(title, inner, note) {
        if (!/<button|<select|<textarea/.test(inner)) return '';
        return '<fieldset class="gfx-grp"><legend>' + esc(title) + '</legend>' + inner + (note ? '<div class="gfx-note">' + esc(note) + '</div>' : '') + '</fieldset>';
    }

    function eventSelect(id) {
        var opts = (S.boot ? S.boot.events : []).map(function (e) {
            var v = e.t + '|' + e.e;
            var sel = S.event && S.event.t === e.t && S.event.e === e.e;
            return '<option value="' + esc(v) + '"' + (sel ? ' selected' : '') + '>' + esc(e.n) + '</option>';
        }).join('');
        return '<label class="gfx-lbl">' + esc(tr('Event')) + ' <select id="' + id + '" class="gfx-evsel">' + opts + '</select></label>';
    }

    // Typed values survive a redraw of the panel: S.form keeps them by field id.
    function input(id, label, value, size) {
        if (Object.prototype.hasOwnProperty.call(S.form, id)) value = S.form[id];
        return '<label class="gfx-lbl">' + esc(label) + ' <input type="text" id="' + id + '" value="' + esc(value || '') + '" size="' + (size || 24) + '"></label>';
    }

    function timeInput(id, label) {
        var v = Object.prototype.hasOwnProperty.call(S.form, id) ? S.form[id] : '';
        return '<label class="gfx-lbl">' + esc(label) + ' <input type="time" id="' + id + '" value="' + esc(v) + '" data-keep></label>';
    }

    function numberInput(id, label, min, max) {
        var v = Object.prototype.hasOwnProperty.call(S.form, id) ? S.form[id] : '';
        return '<label class="gfx-lbl">' + esc(label) + ' <input type="number" id="' + id + '" value="' + esc(v) + '" min="' + min + '" max="' + max + '" style="width:4.5em" data-keep></label>';
    }

    var TABS = ['competition', 'archers', 'officials', 'score', 'ceremony', 'texts', 'corner', 'deck'];

    // Connectors and files of the settings page: what they make possible is offered only
    // when they are there.
    function hasTiming() { return !!(S.boot.theme && S.boot.theme.conTiming); }
    function hasWind() { return !!(S.boot.theme && S.boot.theme.conWind); }

    // Three columns, all about the score bar: the left side alone, both sides, the right side
    // alone. The options are under them, folded.
    function paneScore() {
        var o = (S.status && S.status.onair && S.status.onair.opts) || {};
        var m = currentMatch();
        function tog(k, label) {
            return '<label class="gfx-tog"><input type="checkbox" data-opt="' + k + '"' + (o[k] ? ' checked' : '') + '> ' + esc(label) + '</label>';
        }
        function sel(k, label, values) {
            return '<label class="gfx-lbl">' + esc(label) + ' <select data-opt="' + k + '">' + values.map(function (v) {
                return '<option value="' + v[0] + '"' + (o[k] === v[0] ? ' selected' : '') + '>' + esc(v[1]) + '</option>';
            }).join('') + '</select></label>';
        }
        function side(k) {
            var s = k.toLowerCase();
            return btn('score', 'full_' + s, tr('ScOneFull')) + btn('score', 'nobars_' + s, tr('ScOneNobars'))
                + (hasTiming() ? btn('score', 'notime_' + s, tr('ScOneNotime')) : '')
                + btn('score', 'names_' + s, tr('ScOneNames')) + btn('score', 'recap_' + s, tr('ScOneRecap')) + winButton(k);
        }
        function col(title, name, inner) {
            if (!/<button/.test(inner)) return '';
            return '<fieldset class="gfx-grp gfx-sccol"><legend>' + esc(title) + (name ? ' · <b class="gfx-arc-n">' + esc(name) + '</b>' : '') + '</legend>' + inner + '</fieldset>';
        }
        var both = btn('score', 'full', tr('G_score_full')) + btn('score', 'nobars', tr('G_score_nobars'))
            + (hasTiming() ? btn('score', 'notime', tr('G_score_notime')) : '')
            + btn('score', 'names', tr('G_score_names')) + btn('score', 'recap', tr('G_score_recap'))
            + btn('score', 'mini', tr('G_score_mini')) + btn('score', 'minitop', tr('G_score_minitop'));
        var options = tog('title', tr('OptTitle')) + tog('tips', tr('OptTips')) + tog('badge', tr('OptBadge')) + tog('closest', tr('OptClosest'))
            + (hasWind() ? tog('wind', tr('OptWind')) : '')
            + (hasTiming() && S.boot.theme.timing ? tog('timing', tr('OptTiming')) : '') + '<br>'
            + (hasTiming() ? sel('timer', tr('OptTimer'), [['auto', tr('TimerAuto')], ['left', tr('TimerLeft')], ['right', tr('TimerRight')], ['off', tr('TimerOff')]]) : '')
            + sel('arrows', tr('OptArrows'), [['live', tr('ArrowsLive')], ['complete', tr('ArrowsComplete')], ['freeze', tr('ArrowsFreeze')]]);
        return '<div class="gfx-sc3">' + col(tr('ScLeft'), m ? m.L.n : '', side('L')) + col(tr('ScBoth'), '', both) + col(tr('ScRight'), m ? m.R.n : '', side('R')) + '</div>'
            + '<div class="gfx-note">' + esc(tr('NoteScore')) + '</div>'
            + '<details class="gfx-grp gfx-scopts" id="gfx-scopts"' + (S.optsOpen ? ' open' : '') + '><summary>' + esc(tr('GrpScoreOptions')) + '</summary>'
            + options + '<div class="gfx-note">' + esc(tr('NoteOptions')) + '</div></details>';
    }

    // Every button of one archer: the two sides of the match side by side, each with its own
    // buttons, so that any picture of either archer is one click away.
    function archerColumn(who, heading, name) {
        var key = cardKey(who);
        // Another archer in this column (new match, another name found): what was typed for
        // the previous one is not carried over.
        S.arcKeys = S.arcKeys || {};
        if (S.arcKeys[who] !== key) { forgetArcherFields(who); S.arcKeys[who] = key; }
        var bios = (S.boot.texts.bios && S.boot.texts.bios[key]) || [];
        var notes = (S.boot.texts.stats && S.boot.texts.stats[key]) || [];
        // Lines shared by the competitions (licence or club code), unless kept apart here.
        var own = S.boot.share && S.boot.share.people && key
            ? '<label class="gfx-tog gfx-own"><input type="checkbox" data-own="' + esc(key) + '"' + (S.boot.texts.own && S.boot.texts.own[key] ? ' checked' : '')
                + '> ' + esc(tr('OwnHere')) + '</label>' : '';
        return '<fieldset class="gfx-grp gfx-arc" data-who="' + who + '"><legend>' + esc(heading) + ' · <b class="gfx-arc-n">' + esc(name) + '</b></legend>'
            + '<div class="gfx-sub">' + esc(tr('GrpName')) + '</div>'
            + btn('name', 'club', tr('G_name_club'), who) + btn('name', 'nameonly', tr('G_name_nameonly'), who) + btn('name', 'event', tr('G_name_event'), who)
            + btn('name', 'medal', tr('G_name_medal'), who) + btn('name', 'team', tr('G_name_team'), who)
            + '<div class="gfx-row">' + input('gfx-title-' + who, tr('CustomTitle'), '', 30) + btn('name', 'title', tr('G_name_title'), who) + '</div>'
            + '<div class="gfx-sub">' + esc(tr('GrpBio')) + '</div>' + own
            + input('gfx-bio1-' + who, tr('Line1'), bios[0], 40) + input('gfx-bio2-' + who, tr('Line2'), bios[1], 40) + input('gfx-bio3-' + who, tr('Line3'), bios[2], 40)
            + '<div class="gfx-row"><button type="button" class="gfx-btn gfx-small" data-save="bio" data-who="' + who + '">' + esc(tr('Save')) + '</button> ' + btn('bio', 'bio', tr('G_bio_bio'), who) + '</div>'
            + '<div class="gfx-sub">' + esc(tr('GrpStats')) + '</div>'
            + input('gfx-st1-' + who, tr('Line1'), notes[0], 40) + input('gfx-st2-' + who, tr('Line2'), notes[1], 40)
            + '<div class="gfx-row"><button type="button" class="gfx-btn gfx-small" data-save="stats" data-who="' + who + '">' + esc(tr('Save')) + '</button> ' + btn('stats', 'stats', tr('G_stats_stats'), who) + '</div>'
            + '</fieldset>';
    }

    function paneArchers() {
        var m = currentMatch();
        var found = S.found ? archerColumn('E', tr('OtherArcher'), S.found.label) : '';
        return '<div class="gfx-arcs">' + archerColumn('L', tr('LeftArcher'), m ? m.L.n : '—') + archerColumn('R', tr('RightArcher'), m ? m.R.n : '—') + '</div>'
            + '<fieldset class="gfx-grp"><legend>' + esc(tr('OtherArcher')) + '</legend><div class="gfx-search"><input type="search" id="gfx-q" placeholder="'
            + esc(tr('SearchArcher')) + '" value="' + esc(S.found ? S.found.label : '') + '"><div id="gfx-found"></div></div>'
            + '<div class="gfx-note">' + esc(tr('NoteOtherArcher')) + '</div></fieldset>'
            + (found ? '<div class="gfx-arcs">' + found + '</div>' : '');
    }

    function paneCompetition() {
        var tx = S.boot.texts.comp || {};
        var days = (S.boot.days || []).map(function (d) {
            return '<option value="' + d + '"' + (S.day === d ? ' selected' : '') + '>' + d.split('-').reverse().join('/') + '</option>';
        }).join('');
        return group(tr('GrpPresent'), btn('present', 'both', tr('G_present_both')))
            + group(tr('GrpCompTitle'), input('gfx-cpt', tr('Title'), tx.title, 34) + input('gfx-cps', tr('Subtitle'), tx.sub, 34)
                + '<button type="button" class="gfx-btn gfx-small" id="gfx-comp-save">' + esc(tr('Save')) + '</button> ' + btn('comp', 'title', tr('G_comp_title')), tr('NoteCompTitle'))
            + group(tr('GrpSchedule'), '<label class="gfx-lbl">' + esc(tr('Day')) + ' <select id="gfx-day">' + days + '</select></label>'
                + timeInput('gfx-from', tr('TimeFrom')) + timeInput('gfx-to', tr('TimeTo')) + btn('schedule', 'day', tr('G_schedule_day')), tr('NoteScheduleWindow'))
            + group(tr('GrpEventGraphics'), eventSelect('gfx-ev1') + '<br>'
                + btn('bracket', '8', tr('G_bracket_8')) + btn('bracket', '4', tr('G_bracket_4')) + btn('bracket', '2', tr('G_bracket_2')) + '<br>'
                + numberInput('gfx-top', tr('RankingTop'), 1, 64)
                + btn('ranking', 'qual', tr('G_ranking_qual')) + btn('ranking', 'final', tr('G_ranking_final')), tr('NotePages'));
    }

    var PRESENTERS = 4;

    function awarderOptions() {
        var list = (S.boot.awarders && S.boot.awarders.list) || {};
        return '<option value="">' + esc(tr('PickAwarder')) + '</option>' + Object.keys(list).map(function (id) {
            var a = list[id];
            return '<option value="' + esc(id) + '">' + esc(a.name + (a.title ? ' — ' + a.title : '')) + '</option>';
        }).join('');
    }

    function paneCeremony() {
        var pres = S.boot.texts.presenters || [];
        var hasAwarders = S.boot.awarders && Object.keys(S.boot.awarders.list || {}).length;
        var rows = '';
        for (var i = 0; i < PRESENTERS; i++) {
            rows += '<div>' + input('gfx-pn' + i, tr('PresenterName', i + 1), pres[i] && pres[i].name, 26) + input('gfx-pt' + i, tr('PresenterTitle'), pres[i] && pres[i].title, 34)
                + (hasAwarders ? '<select class="gfx-aw" data-row="' + i + '">' + awarderOptions() + '</select>' : '') + '</div>';
        }
        var ct = S.boot.texts.ceremony || tr('CeremonyDefault');
        return group(tr('GrpCeremony'), eventSelect('gfx-ev2') + input('gfx-ct', tr('CeremonyTitle'), ct, 30) + '<br>'
                + btn('ceremony', 'title', tr('G_ceremony_title')) + btn('medals', 'list', tr('G_medals_list')), tr('NoteCeremony'))
            + group(tr('GrpPodium'), btn('podium', 'p3', tr('G_podium_p3')) + btn('podium', 'p2', tr('G_podium_p2')) + btn('podium', 'p1', tr('G_podium_p1'))
                + btn('podium', 'all', tr('G_podium_all')), tr('NotePodium'))
            + group(tr('GrpPresenters'), rows
                + (hasAwarders ? '<button type="button" class="gfx-btn gfx-small" id="gfx-aw-event">' + esc(tr('AwardersOfEvent')) + '</button> ' : '')
                + '<button type="button" class="gfx-btn gfx-small" id="gfx-pres-save">' + esc(tr('Save')) + '</button> ' + btn('presenters', 'list', tr('G_presenters_list')),
                hasAwarders ? tr('NoteAwarders') : tr('NoteNoAwarders'))
            + (useful('flags', 'podium') ? group(tr('GrpFlags'),
                '<button type="button" class="gfx-g" data-fl="ready">' + esc(tr('FlagsReady')) + '</button>'
                + '<button type="button" class="gfx-g" data-fl="up">' + esc(tr('FlagsUp')) + '</button>'
                + '<button type="button" class="gfx-g" data-fl="3">' + esc(tr('FlagUpN', 3)) + '</button>'
                + '<button type="button" class="gfx-g" data-fl="2">' + esc(tr('FlagUpN', 2)) + '</button>'
                + '<button type="button" class="gfx-g" data-fl="1">' + esc(tr('FlagUpN', 1)) + '</button>'
                + '<button type="button" class="gfx-g" data-fl="down">' + esc(tr('FlagsDown')) + '</button>', tr('NoteFlags')) : '');
    }

    function paneTexts() {
        var free = S.boot.texts.free || [];
        var saved = free.map(function (f, i) {
            var label = f.title || (f.lines && f.lines[0]) || f.l1 || '…';
            return '<button type="button" class="gfx-saved" data-i="' + i + '">' + esc(label) + '</button><button type="button" class="gfx-x" data-del="' + i + '" title="' + esc(tr('Delete')) + '">×</button>';
        }).join('');
        var lines = Object.prototype.hasOwnProperty.call(S.form, 'gfx-tl') ? S.form['gfx-tl'] : '';
        return group(tr('GrpText'), input('gfx-tt', tr('Title'), '', 34) + input('gfx-ts', tr('Kicker'), '', 30) + '<br>'
                + '<label class="gfx-lbl gfx-block">' + esc(tr('TextLines')) + '<textarea id="gfx-tl" rows="5" cols="60">' + esc(lines) + '</textarea></label>'
                + btn('text', 'lower', tr('G_text_lower')) + btn('textfull', 'full', tr('G_textfull_full'))
                + '<button type="button" class="gfx-btn gfx-small" id="gfx-text-save">' + esc(tr('SaveForLater')) + '</button>', tr('NoteTextLines'))
            + group(tr('GrpSaved'), saved || '<i>' + esc(tr('NoSaved')) + '</i>');
    }

    function rotaKey(m) { return m.t + '|' + m.e + '|' + m.m; }

    // Officials offered for a post: judges and directors of shooting only (not the jury of
    // appeal nor the organising committee, who stay on the full board of officials).
    function judges() {
        return (S.boot.officials || []).filter(function (o) { return o.group === 'judge' || o.group === 'dos'; });
    }

    function officialOptions(sel) {
        return '<option value="0">—</option>' + judges().map(function (o) {
            return '<option value="' + o.id + '"' + (+sel === o.id ? ' selected' : '') + '>' + esc(o.n + (o.c ? ' (' + o.c + ')' : '')) + '</option>';
        }).join('');
    }

    function rotaSelects(m) {
        var cur = S.boot.rota[rotaKey(m)] || {};
        return Object.keys(S.boot.posts).map(function (k) {
            return '<label class="gfx-lbl">' + esc(S.boot.posts[k]) + ' <select class="gfx-rota-m" data-k="' + esc(rotaKey(m)) + '" data-post="' + k + '">' + officialOptions(cur[k]) + '</select></label>';
        }).join('');
    }

    function paneOfficials() {
        if (!judges().length) return group(tr('GrpOfficials'), '<i>' + esc(tr('NoOfficials')) + '</i>', tr('NoteNoOfficials'));
        var m = currentMatch();
        var html = group(tr('GrpMatchOfficials'), (m ? '<div class="gfx-note">' + esc(m.ev + ' · ' + m.ph + ' — ' + m.L.n + ' / ' + m.R.n) + '</div>' + rotaSelects(m)
                + '<br><button type="button" class="gfx-btn gfx-small gfx-rota-save" data-sel="select.gfx-rota-m">' + esc(tr('Save')) + '</button> ' : '<i>' + esc(tr('NoMatch')) + '</i><br>')
                + btn('officials', 'match', tr('G_officials_match')), tr('NoteMatchOfficials'));

        var picks = judges().map(function (o) {
            var p = S.offPick[o.id];
            var posts = '<option value="role">' + esc(o.role) + '</option>' + Object.keys(S.boot.posts).map(function (k) {
                return '<option value="' + k + '"' + (p && p.post === k ? ' selected' : '') + '>' + esc(S.boot.posts[k]) + '</option>';
            }).join('');
            return '<div class="gfx-off"><label><input type="checkbox" data-off="' + o.id + '"' + (p ? ' checked' : '') + '> ' + esc(o.n) + ' <small>' + esc(o.c) + '</small></label>'
                + '<select data-offpost="' + o.id + '">' + posts + '</select></div>';
        }).join('');
        html += group(tr('GrpPickOfficials'), input('gfx-oft', tr('Title'), tr('OfficialsDefault'), 30) + '<div class="gfx-offs">' + picks + '</div>'
                + btn('officials', 'pick', tr('G_officials_pick')) + ' <button type="button" class="gfx-btn gfx-small" id="gfx-off-none">' + esc(tr('UntickAll')) + '</button>', tr('NotePickOfficials'));

        html += group(tr('GrpOfficialsFull'), btn('officialsfull', 'judges', tr('G_officialsfull_judges')) + btn('officialsfull', 'all', tr('G_officialsfull_all')));

        // Rotation prepared in advance: every match of an event, a column per post.
        var evs = {};
        matchEvents().forEach(function (e) { evs[e.k] = e.n; });
        if (!S.rotaEvent || evs[S.rotaEvent] === undefined) S.rotaEvent = Object.keys(evs)[0] || '';
        var rows = (S.boot.matches || []).filter(function (x) { return x.t + '|' + x.e === S.rotaEvent; }).map(function (x) {
            return '<tr><td>' + esc((x.hour || '') + ' ' + x.ph) + '</td><td>' + esc(x.L.n + ' / ' + x.R.n) + '</td>' + Object.keys(S.boot.posts).map(function (k) {
                return '<td><select class="gfx-rota" data-k="' + esc(rotaKey(x)) + '" data-post="' + k + '">' + officialOptions((S.boot.rota[rotaKey(x)] || {})[k]) + '</select></td>';
            }).join('') + '</tr>';
        }).join('');
        var custom = '';
        for (var i = 1; i <= 4; i++) {
            custom += input('gfx-post' + i, tr('OtherPostN', i), (S.boot.texts.posts || {})['x' + i], 16);
        }
        html += group(tr('GrpRota'), '<label class="gfx-lbl">' + esc(tr('Event')) + ' <select id="gfx-rota-ev">' + Object.keys(evs).map(function (k) {
                    return '<option value="' + esc(k) + '"' + (k === S.rotaEvent ? ' selected' : '') + '>' + esc(evs[k]) + '</option>';
                }).join('') + '</select></label>'
                + '<div class="gfx-rota-wrap"><table class="gfx-rota-t"><tr><th></th><th></th>' + Object.keys(S.boot.posts).map(function (k) { return '<th>' + esc(S.boot.posts[k]) + '</th>'; }).join('') + '</tr>'
                + '<tr><td colspan="2"><i>' + esc(tr('RotaFillAll')) + '</i></td>' + Object.keys(S.boot.posts).map(function (k) {
                    return '<td><select class="gfx-rota-all" data-post="' + k + '"><option value=""></option>' + officialOptions('') + '</select></td>';
                }).join('') + '</tr>' + rows + '</table></div>'
                + '<button type="button" class="gfx-btn gfx-small gfx-rota-save" data-sel="select.gfx-rota">' + esc(tr('SaveRota')) + '</button>'
                + '<details class="gfx-posts"><summary>' + esc(tr('OtherPosts')) + '</summary>' + custom
                + '<button type="button" class="gfx-btn gfx-small" id="gfx-posts-save">' + esc(tr('Save')) + '</button></details>', tr('NoteRota'));
        return html;
    }

    function paneCorner() {
        var w = S.boot.texts.weather || {};
        function opts(list, cur, label) {
            return list.map(function (s) { return '<option value="' + esc(s) + '"' + (cur === s ? ' selected' : '') + '>' + esc(label ? label(s) : s) + '</option>'; }).join('');
        }
        var skies = opts(S.boot.skies || [], w.sky || 'partly', function (s) { return tr('Sky_' + s); });
        var units = opts(['C', 'F'], w.unit || 'C', function (u) { return '°' + u; });
        var wunits = opts(['km/h', 'm/s', 'kn', 'mph'], w.windUnit || 'km/h');
        var wdirs = opts(['', 'N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'], w.windDir || '', function (d) { return d ? tr('Dir_' + d) : '—'; });
        var clips = (S.boot.media || []).filter(function (f) { return f.kind === 'clip'; });
        var clipOpts = clips.map(function (f) { return '<option value="' + esc(f.url) + '">' + esc(f.name) + '</option>'; }).join('');
        var th = S.boot.theme || {};
        var partners = (th.sponsors || []).length, o = (S.status && S.status.onair && S.status.onair.opts) || {};
        // The wind picture is the wind sensor's alone: offered only when one is connected.
        var corner = hasWind() ? group(tr('GrpCorner'), btn('wind', 'wind', tr('G_wind_wind')), tr('NoteWind')) : '';
        var logos = (th.logo && partners ? btn('logo', 'cycle', tr('G_logo_cycle')) : '') + (th.logo ? btn('logo', 'comp', tr('G_logo_comp')) : '')
            + (partners ? btn('logo', 'sponsor', tr(partners > 1 ? 'G_logo_sponsors' : 'G_logo_sponsor')) : '');
        return corner
            + group(tr('GrpLogos'), (logos || '<i>' + esc(tr('NoLogos')) + '</i>') + '<br><label class="gfx-tog"><input type="checkbox" data-opt="logoAuto"'
                + (o.logoAuto ? ' checked' : '') + '> ' + esc(tr('LogoAuto')) + '</label>', tr('NoteLogos'))
            + group(tr('GrpWeather'), '<label class="gfx-lbl">' + esc(tr('Sky')) + ' <select id="gfx-wsky">' + skies + '</select></label>'
                + input('gfx-wt', tr('Temperature'), w.temp, 4) + '<select id="gfx-wu">' + units + '</select> '
                + input('gfx-wx', tr('WeatherText'), w.text, 24) + '<br>'
                + input('gfx-ws', tr('WindSpeed'), w.windSpeed, 4) + '<select id="gfx-wsu">' + wunits + '</select> '
                + '<label class="gfx-lbl">' + esc(tr('WindDir')) + ' <select id="gfx-wd">' + wdirs + '</select></label>'
                + '<button type="button" class="gfx-btn gfx-small" id="gfx-w-save">' + esc(tr('Save')) + '</button> '
                + (hasWeather(w) ? btn('weather', 'weather', tr('G_weather_weather')) : '<i>' + esc(tr('NoWeather')) + '</i>')
                + '<div class="gfx-meteo">' + input('gfx-wp', tr('MeteoPlace'), w.place, 22)
                + '<button type="button" class="gfx-btn gfx-small" id="gfx-w-meteo">' + esc(tr('MeteoGet')) + '</button> '
                + '<label class="gfx-tog"><input type="checkbox" id="gfx-w-auto"' + (w.auto ? ' checked' : '') + '> ' + esc(tr('MeteoAuto')) + '</label>'
                + (w.at ? '<div class="gfx-note">' + esc(tr('MeteoFrom', { p: (w.geo && w.geo.name) || '', h: new Date(w.at * 1000).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) })) + '</div>' : '')
                + '</div>', tr('NoteWeather'))
            + group(tr('GrpClip'), clips.length ? '<select id="gfx-clip">' + clipOpts + '</select> <label class="gfx-tog"><input type="checkbox" id="gfx-loop"> ' + esc(tr('Loop')) + '</label> ' + btn('clip', 'clip', tr('G_clip_clip'))
                + onlyButtons() : '<i>' + esc(tr('NoClip')) + '</i>', tr(used().length > 1 ? 'NoteClipOnly' : 'NoteClip'))
            + group(tr('GrpTest'), btn('test', 'border', tr('G_test_border')) + btn('test', 'pattern', tr('G_test_pattern')) + btn('test', 'layout', tr('G_test_layout')),
                tr('NoteTestLayout'));
    }

    // A clip on one output alone, the others keeping their pictures (synchronised or not).
    function onlyState(o) {
        var on = '';
        ['pvw', 'pgm'].forEach(function (mode) { if (onlyOf(o)[mode] && onlyOf(o)[mode].clip) on = mode; });
        return on;
    }

    function onlyButtons() {
        if (used().length < 2) return '';
        return '<br>' + used().map(function (o) {
            var st = onlyState(o);
            return '<button type="button" class="gfx-g' + (st ? ' gfx-' + st : '') + '" data-only="' + o + '">' + esc(tr('OnlyOutput', tr(OUT_NAMES[o]))) + '</button>';
        }).join('');
    }

    /* ------------------------------------------------------------ */
    /* Control buttons (Stream Deck, Companion, number keys)        */
    /* ------------------------------------------------------------ */

    // The server name set on the settings page wins: "localhost" in this browser is not an
    // address a Stream Deck on another computer can reach.
    function deckBase() {
        var hostKey = 'gfx-host-' + C.code;
        var host = localStorage.getItem(hostKey);
        if (!host) return S.boot.base;
        var https = localStorage.getItem(hostKey + '-s') === '1';
        return (https ? 'https://' : 'http://') + host + C.mod;
    }

    function deckLink(q) {
        // With the fixed outputs on, the buttons act on the competition put on them.
        return deckBase() + 'api/deck.php?k=' + (S.boot.fixed ? S.boot.fixed.deckKey : S.boot.deckKey) + q + (S.output !== 'tv' ? '&o=' + S.output : '');
    }

    function deckButtons() {
        return (S.boot.texts && S.boot.texts.deck) || {};
    }

    function deckIsOn(b) {
        var st = lead();
        if (!st || !b.items || !b.items.length) return false;
        return b.items.every(function (it) {
            var z = S.boot.catalog[it.g] && S.boot.catalog[it.g].zone;
            var on = z && st.pgm[z];
            return on && on.g === it.g && on.v === it.v && JSON.stringify(on.p || []) === JSON.stringify(it.p || []);
        });
    }

    function itemsLabel(items) {
        return items.map(function (it) { return tr('G_' + it.g + '_' + it.v); }).join(' + ');
    }

    function buttonLabel(b) {
        return b.label || (b.act ? tr('DeckAct_' + b.act) : itemsLabel(b.items));
    }

    function buttonWhat(b) {
        return b.act ? tr('DeckAct_' + b.act) : itemsLabel(b.items) + ' · ' + tr('DeckMode_' + b.mode);
    }

    function linkRow(label, url, extra) {
        return '<tr><td>' + label + '</td><td><input type="text" readonly class="gfx-dk-url" value="' + esc(url) + '"></td>'
            + '<td><button type="button" class="gfx-btn gfx-small" data-copy>' + esc(tr('Copy')) + '</button></td><td>' + (extra || '') + '</td></tr>';
    }

    function paneDeck() {
        var buttons = deckButtons();
        var pvw = (lead() && lead().pvw) || {};
        var pvwItems = Object.keys(pvw).map(function (z) { return pvw[z]; });
        var free = 1;
        while (buttons[free] && free < 30) free++;
        if (S.form['gfx-dk-n']) free = +S.form['gfx-dk-n'];
        var mode = S.form['gfx-dk-m'] || 'toggle';
        var nums = '';
        for (var n = 1; n <= 30; n++) nums += '<option value="' + n + '"' + (n === free ? ' selected' : '') + '>' + n + (buttons[n] ? ' · ' + esc(buttonLabel(buttons[n])) : '') + '</option>';
        var modes = ['toggle', 'air', 'pvw'].map(function (m) { return '<option value="' + m + '"' + (m === mode ? ' selected' : '') + '>' + esc(tr('DeckMode_' + m)) + '</option>'; }).join('');

        var act = S.form['gfx-dk-a'] || '';
        var acts = ['', 'swap', 'take', 'clearpvw', 'clearpgm'].map(function (a) {
            return '<option value="' + a + '"' + (a === act ? ' selected' : '') + '>' + esc(tr('DeckAct_' + (a || 'pictures'))) + '</option>';
        }).join('');
        var form = '<label class="gfx-lbl">' + esc(tr('DeckAction')) + ' <select id="gfx-dk-a">' + acts + '</select></label>';
        if (act) {
            form += '<br><label class="gfx-lbl">' + esc(tr('DeckNumber')) + ' <select id="gfx-dk-n">' + nums + '</select></label>'
                + input('gfx-dk-l', tr('DeckLabel'), '', 16)
                + '<button type="button" class="gfx-btn" id="gfx-dk-save">' + esc(tr('DeckSave')) + '</button>';
        } else {
            form += pvwItems.length
                ? '<p><b>' + esc(tr('DeckContent')) + ' :</b> ' + esc(itemsLabel(pvwItems)) + '</p>'
                    + '<label class="gfx-lbl">' + esc(tr('DeckNumber')) + ' <select id="gfx-dk-n">' + nums + '</select></label>'
                    + input('gfx-dk-l', tr('DeckLabel'), '', 16)
                    + '<label class="gfx-lbl">' + esc(tr('DeckMode')) + ' <select id="gfx-dk-m">' + modes + '</select></label>'
                    + '<button type="button" class="gfx-btn" id="gfx-dk-save">' + esc(tr('DeckSave')) + '</button>'
                : '<br><i>' + esc(tr('DeckPreviewEmpty')) + '</i>';
        }

        var rows = Object.keys(buttons).map(function (n) {
            var b = buttons[n];
            return '<tr data-deck="' + n + '" class="' + (deckIsOn(b) ? 'gfx-on' : '') + '"><td><b>' + n + '</b> ' + esc(b.label) + '<br><small>' + esc(buttonWhat(b)) + '</small></td>'
                + '<td><input type="text" readonly class="gfx-dk-url" value="' + esc(deckLink('&b=' + n)) + '"></td>'
                + '<td><button type="button" class="gfx-btn gfx-small" data-copy>' + esc(tr('Copy')) + '</button></td>'
                + '<td><button type="button" class="gfx-btn gfx-small" data-fire="' + n + '">' + esc(tr('DeckTry')) + '</button> '
                + '<button type="button" class="gfx-btn gfx-small gfx-danger" data-dkdel="' + n + '">' + esc(tr('Delete')) + '</button></td></tr>';
        }).join('');

        var fixed = [
            ['DeckA_take', '&a=take'], ['DeckAct_swap', '&a=swap'], ['DeckA_clear', '&a=clear'], ['DeckA_clearpvw', '&a=clear&m=pvw'],
            ['DeckA_clearscore', '&a=clear&z=score'], ['DeckA_clearlower', '&a=clear&z=lower'], ['DeckA_clearfull', '&a=clear&z=full'],
            ['FlagsUp', '&a=flags&step=up'], ['FlagUpN', '&a=flags&step=1', 1], ['FlagUpN', '&a=flags&step=2', 2], ['FlagUpN', '&a=flags&step=3', 3],
            ['FlagsDown', '&a=flags&step=down'], ['DeckA_state', '&a=state']
        ].map(function (f) { return linkRow(esc(tr(f[0], f[2])), deckLink(f[1])); }).join('');

        var how = tr('DeckHow').split('|').map(function (l) { return '<li>' + esc(l) + '</li>'; }).join('');

        return group(tr('GrpDeckNew'), form, tr('NoteDeckNew'))
            + group(tr('GrpDeckList'), rows ? '<table class="gfx-dk">' + rows + '</table>' : '<i>' + esc(tr('DeckNone')) + '</i>', tr('NoteDeckLive'))
            + group(tr('GrpDeckFixed'), '<table class="gfx-dk">' + fixed + '</table>')
            + group(tr('GrpDeckHow'), '<ol class="gfx-dk-how">' + how + '</ol>'
                + (S.boot.fixed ? '<div class="gfx-note">' + esc(tr('NoteDeckFixed')) + '</div>' : '') + '<button type="button" class="gfx-btn gfx-small" id="gfx-dk-key">' + esc(tr('DeckNewKey')) + '</button>', tr('DeckHostNote'));
    }

    function fire(n) {
        if (!deckButtons()[n]) return;
        api('fire', { n: n, sel: matchParam() }, 'POST').then(setStatus);
    }

    function wireDeck(el) {
        Array.prototype.forEach.call(el.querySelectorAll('[data-copy]'), function (b) {
            b.addEventListener('click', function () {
                var inp = b.closest('tr').querySelector('input');
                inp.select();
                (navigator.clipboard ? navigator.clipboard.writeText(inp.value) : Promise.reject()).then(function () { toast(tr('Copied')); },
                    function () { document.execCommand('copy'); toast(tr('Copied')); });
            });
        });
        Array.prototype.forEach.call(el.querySelectorAll('[data-fire]'), function (b) {
            b.addEventListener('click', function () { fire(+b.getAttribute('data-fire')); });
        });
        Array.prototype.forEach.call(el.querySelectorAll('[data-dkdel]'), function (b) {
            b.addEventListener('click', function () {
                var part = { deck: {} };
                part.deck[b.getAttribute('data-dkdel')] = null;
                saveTexts(part, tr('Deleted')).then(renderPane);
            });
        });
        var save = $('gfx-dk-save');
        if (save) save.addEventListener('click', function () {
            var n = +$('gfx-dk-n').value;
            if (deckButtons()[n] && !window.confirm(tr('DeckReplace', n))) return;
            var part = { deck: {} };
            var act = $('gfx-dk-a').value;
            if (act) {
                part.deck[n] = { label: $('gfx-dk-l').value, act: act };
            } else {
                var pvw = lead().pvw;
                part.deck[n] = {
                    label: $('gfx-dk-l').value, mode: $('gfx-dk-m').value,
                    items: Object.keys(pvw).map(function (z) { return { g: pvw[z].g, v: pvw[z].v, p: pvw[z].p || {} }; })
                };
            }
            ['gfx-dk-l', 'gfx-dk-n', 'gfx-dk-m', 'gfx-dk-a'].forEach(function (k) { delete S.form[k]; });
            saveTexts(part).then(renderPane);
        });
        ['gfx-dk-n', 'gfx-dk-m'].forEach(function (id) {
            var x = $(id);
            if (x) x.addEventListener('change', function () { S.form[id] = x.value; });
        });
        var dka = $('gfx-dk-a');
        if (dka) dka.addEventListener('change', function () { S.form['gfx-dk-a'] = dka.value; renderPane(); });
        var key = $('gfx-dk-key');
        if (key) key.addEventListener('click', function () {
            if (!window.confirm(tr('DeckNewKeyConfirm'))) return;
            api('newdeck', {}, 'POST').then(function (res) { S.boot.deckKey = res.deckKey; toast(res.msg); renderPane(); });
        });
    }

    var panes = { score: paneScore, archers: paneArchers, officials: paneOfficials, competition: paneCompetition, ceremony: paneCeremony, texts: paneTexts, corner: paneCorner, deck: paneDeck };

    function renderTabs() {
        $('gfx-tabs').innerHTML = '<div class="gfx-step">2</div>' + TABS.map(function (k) {
            return '<button type="button" data-tab="' + k + '" class="' + (S.tab === k ? 'on' : '') + '">' + esc(tr('Tab_' + k)) + '</button>';
        }).join('');
        Array.prototype.forEach.call($('gfx-tabs').querySelectorAll('button'), function (b) {
            b.addEventListener('click', function () { S.tab = b.getAttribute('data-tab'); renderAll(); });
        });
    }

    function renderPane() {
        var el = $('gfx-panes');
        var focus = document.activeElement && document.activeElement.id;
        el.innerHTML = panes[S.tab]();
        if (focus && $(focus)) $(focus).focus();
        wirePane(el);
        if (S.tab === 'deck') wireDeck(el);
    }

    function renderOnAir() {
        var st = lead();
        var html = '<div class="gfx-step">3</div>';
        if (synced(S.output)) html += '<div class="gfx-note">' + esc(tr('NoteSynced', { o: tr(OUT_NAMES[S.output]), tv: tr('OutputTv') })) + '</div>';
        ['pgm', 'pvw'].forEach(function (mode) {
            var items = st ? st[mode] || {} : {};
            var keys = Object.keys(items);
            var only = onlyOf(S.output)[mode] || {};
            html += '<div class="gfx-oa gfx-oa-' + mode + '"><b>' + esc(mode === 'pgm' ? tr('OnAir') : tr('Preview')) + '</b> ';
            if (!keys.length && !Object.keys(only).length) html += '<i>' + esc(tr('Nothing')) + '</i>';
            keys.forEach(function (z) {
                var it = items[z];
                html += '<span class="gfx-chip">' + esc(tr('G_' + it.g + '_' + it.v)) + ' <button type="button" data-clear="' + mode + '|' + z + '" title="' + esc(tr('Remove')) + '">×</button></span>';
            });
            Object.keys(only).forEach(function (z) {
                var it = only[z];
                html += '<span class="gfx-chip">' + esc(tr('OnlyOutput', tr(OUT_NAMES[S.output])) + ' · ' + tr('G_' + it.g + '_' + it.v))
                    + ' <button type="button" data-unonly="' + mode + '" title="' + esc(tr('Remove')) + '">×</button></span>';
            });
            html += '</div>';
        });
        $('gfx-onair').innerHTML = html;
        Array.prototype.forEach.call($('gfx-onair').querySelectorAll('[data-clear]'), function (b) {
            b.addEventListener('click', function () {
                var p = b.getAttribute('data-clear').split('|');
                api('clear', { m: p[0], z: p[1] }, 'POST').then(setStatus);
            });
        });
        Array.prototype.forEach.call($('gfx-onair').querySelectorAll('[data-unonly]'), function (b) {
            b.addEventListener('click', function () { cueOnly(S.output, b.getAttribute('data-unonly') === 'pgm', true); });
        });
    }

    function renderChips() {
        var seen = (S.status && S.status.seen) || {};
        var html = '';
        used().forEach(function (o) {
            var s = seen[o + '-pgm'];
            var ok = s && s.ago < 15;
            html += '<span class="gfx-conn ' + (ok ? 'ok' : 'ko') + '" title="' + esc(s ? tr('SeenAgo', { s: s.ago, addr: s.addr }) : tr('NeverSeen')) + '">'
                + esc(tr(OUT_NAMES[o])) + ' : ' + esc(ok ? tr('Connected') : tr('NotConnected')) + '</span>';
        });
        $('gfx-chips').innerHTML = html;
    }

    // What the operator chose survives a reload of the page: match, event filter, tab, output
    // and monitor format, kept in this browser for this competition.
    var SEL_KEY = 'gfx-sel-' + C.code;

    // Saved buttons follow the match the control page is on: the server is told when it changes.
    function sendSelection() {
        var sel = JSON.stringify(matchParam());
        if (sel === S.selSent) return;
        S.selSent = sel;
        api('sel', { sel: sel }, 'POST').catch(function () { S.selSent = ''; });
    }

    function keepSelection() {
        sendSelection();
        try {
            localStorage.setItem(SEL_KEY, JSON.stringify({ match: S.match, evFilter: S.evFilter, tab: S.tab, output: S.output, format: S.format, day: S.day }));
        } catch (e) { /* private browsing: nothing kept */ }
    }

    function restoreSelection() {
        var s = null;
        try { s = JSON.parse(localStorage.getItem(SEL_KEY) || 'null'); } catch (e) { s = null; }
        if (!s) return;
        if (s.match && s.match.mode === 'pick') {
            var found = S.boot.matches.some(function (m) { return m.t === s.match.t && m.e === s.match.e && m.m === s.match.m; });
            if (found) S.match = { mode: 'pick', t: s.match.t, e: s.match.e, m: s.match.m };
        }
        if (typeof s.evFilter === 'string' && matchEvents().some(function (e) { return e.k === s.evFilter; })) S.evFilter = s.evFilter;
        if (TABS.indexOf(s.tab) >= 0) S.tab = s.tab;
        if (used().indexOf(s.output) >= 0) S.output = s.output;
        if (['16x9', '9x16', '4x5', '1x1'].indexOf(s.format) >= 0) S.format = s.format;
        if (s.day && (S.boot.days || []).indexOf(s.day) >= 0) S.day = s.day;
    }

    function renderAll() {
        keepSelection();
        renderMatch();
        renderTabs();
        renderPane();
        renderOnAir();
        renderChips();
    }

    /* ------------------------------------------------------------ */
    /* Actions                                                      */
    /* ------------------------------------------------------------ */

    function setStatus(res) {
        var before = JSON.stringify(S.status && S.status.onair);
        var syncBefore = JSON.stringify(S.status && S.status.onair && S.status.onair.sync);
        S.status = res;
        // Another control page hooked or unhooked an output.
        if (JSON.stringify(res.onair && res.onair.sync) !== syncBefore) renderOutputs();
        if (JSON.stringify(res.onair) !== before) {
            renderOnAir();
            // The form of the buttons tab lists the preview: redraw it, unless the operator is typing.
            if (S.tab === 'deck' && !(document.activeElement && document.activeElement.id === 'gfx-dk-l')) renderPane();
            else refreshLights();
        }
        renderChips();
    }

    // Light the buttons of what is in the preview or on air, without redrawing the panel.
    // The winner the operator declares while the scorer has not confirmed the result: not a
    // picture, a badge on that side's row in every form of the score, lit while it is set.
    function forcedSide() {
        var f = S.status && S.status.onair && S.status.onair.force, m = currentMatch();
        return f && m && f.t === m.t && f.e === m.e && f.m === m.m ? f.side : '';
    }

    function winButton(k) {
        return '<button type="button" class="gfx-g gfx-winf' + (forcedSide() === k ? ' gfx-pgm' : '') + '" data-winf="' + k + '" title="'
            + esc(tr('WinForceHelp')) + '">' + esc(tr('ScOneWin')) + '</button>';
    }

    function refreshLights() {
        var el = $('gfx-panes');
        Array.prototype.forEach.call(el.querySelectorAll('button[data-winf]'), function (b) {
            b.classList.toggle('gfx-pgm', forcedSide() === b.getAttribute('data-winf'));
        });
        Array.prototype.forEach.call(el.querySelectorAll('button.gfx-g[data-g]'), function (b) {
            var st = stateOf(b.getAttribute('data-g'), b.getAttribute('data-v'), b.getAttribute('data-who') || '');
            b.classList.toggle('gfx-pvw', st === 'pvw');
            b.classList.toggle('gfx-pgm', st === 'pgm');
        });
        Array.prototype.forEach.call(el.querySelectorAll('button.gfx-g[data-only]'), function (b) {
            var st = onlyState(b.getAttribute('data-only'));
            b.classList.toggle('gfx-pvw', st === 'pvw');
            b.classList.toggle('gfx-pgm', st === 'pgm');
        });
        Array.prototype.forEach.call(el.querySelectorAll('tr[data-deck]'), function (tr_) {
            var b = deckButtons()[tr_.getAttribute('data-deck')];
            tr_.classList.toggle('gfx-on', !!b && deckIsOn(b));
        });
        var o = (S.status.onair && S.status.onair.opts) || {};
        Array.prototype.forEach.call(el.querySelectorAll('[data-opt]'), function (inp) {
            if (inp === document.activeElement) return;
            var k = inp.getAttribute('data-opt');
            if (inp.type === 'checkbox') inp.checked = !!o[k];
            else if (o[k] !== undefined) inp.value = o[k];
        });
    }

    function selectedEvent(id) {
        var el = $(id);
        if (!el || !el.value) return null;
        var p = el.value.split('|');
        return { t: +p[0], e: p[1] };
    }

    function paramsFor(g, v, who) {
        var need = S.boot.catalog[g].need;
        if (need === 'match') return matchParam();
        if (need === 'archer') {
            var p = archerParam(who || 'L');
            if (!p) { toast(tr('ChooseArcher'), true); return null; }
            if (g === 'name' && v === 'title') p.title = ($('gfx-title-' + who) && $('gfx-title-' + who).value) || '';
            return p;
        }
        if (need === 'event') {
            var ev = selectedEvent('gfx-ev1') || selectedEvent('gfx-ev2');
            if (!ev) { toast(tr('ChooseEvent'), true); return null; }
            S.event = ev;
            var q = { t: ev.t, e: ev.e };
            if (g === 'ceremony') q.title = ($('gfx-ct') && $('gfx-ct').value) || '';
            if (g === 'flags') q.step = 'ready';
            if (g === 'ranking' && $('gfx-top') && +$('gfx-top').value > 0) q.top = +$('gfx-top').value;
            return q;
        }
        if (need === 'date') {
            S.day = ($('gfx-day') && $('gfx-day').value) || '';
            if (!S.day) { toast(tr('ChooseDay'), true); return null; }
            return { day: S.day, from: ($('gfx-from') && $('gfx-from').value) || '', to: ($('gfx-to') && $('gfx-to').value) || '' };
        }
        if (need === 'text') {
            return { title: $('gfx-tt').value, sub: $('gfx-ts').value, lines: textLines() };
        }
        if (need === 'officials') {
            if (v === 'match') return matchParam();
            var off = judges().filter(function (o) { return S.offPick[o.id]; }).map(function (o) { return { id: o.id, post: S.offPick[o.id].post }; });
            if (!off.length) { toast(tr('ChooseOfficials'), true); return null; }
            return { title: $('gfx-oft').value, off: off };
        }
        if (need === 'media') {
            var c = $('gfx-clip');
            if (!c || !c.value) return null;
            return { url: c.value, loop: $('gfx-loop').checked ? 1 : 0 };
        }
        if (g === 'presenters') return { list: presentersFromForm() };
        if (g === 'comp') return { title: $('gfx-cpt').value, sub: $('gfx-cps').value };
        return {};
    }

    // A click prepares in the preview, Shift+click puts on air ("send directly" swaps the two).
    // Pressing again the button of a picture already there takes it away, and only it.
    function cue(g, v, shift, who) {
        var p = paramsFor(g, v, who);
        if (p === null) return;
        var air = !!shift !== !!S.direct;
        api('cue', { g: g, v: v, p: p, direct: air ? 1 : 0, toggle: 1 }, 'POST').then(function (res) {
            setStatus(res);
            var now = stateIn(g, v, air ? 'pgm' : 'pvw');
            toast(!now ? tr('Removed') : (air ? tr('SentOnAir') : tr('Prepared')));
        });
    }

    // The clip on one output alone: same clicks as any picture, on that output's own layer.
    function cueOnly(o, shift, remove) {
        var p = remove ? {} : paramsFor('clip', 'clip');
        if (p === null) return;
        var air = remove ? !!shift : !!shift !== !!S.direct;
        api('cue', { g: 'clip', v: 'clip', p: p, only: o, direct: air ? 1 : 0, toggle: 1, remove: remove ? 1 : 0 }, 'POST').then(function (res) {
            setStatus(res);
            toast(!onlyState(o) ? tr('Removed') : (air ? tr('SentOnAir') : tr('Prepared')));
        });
    }

    function stateIn(g, v, mode) {
        var st = lead();
        var items = (st && st[mode]) || {};
        return Object.keys(items).some(function (z) { return items[z] && items[z].g === g && items[z].v === v; });
    }

    function swap() {
        api('swap', {}, 'POST').then(function (res) { setStatus(res); toast(tr('Swapped')); });
    }

    function take() {
        api('take', {}, 'POST').then(function (res) { setStatus(res); toast(tr('SentOnAir')); });
    }

    function textLines() {
        return ($('gfx-tl') ? $('gfx-tl').value : '').split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
    }

    function presentersFromForm() {
        var list = [];
        for (var i = 0; i < PRESENTERS; i++) {
            var n = $('gfx-pn' + i), t = $('gfx-pt' + i);
            if (n && n.value.trim()) list.push({ name: n.value, title: t ? t.value : '' });
        }
        return list;
    }

    // Something to show: a temperature, a text or a wind (typed, or the sensor's).
    function hasWeather(w) {
        return ['temp', 'text', 'windSpeed'].some(function (k) { return String(w[k] || '').trim() !== ''; }) || hasWind();
    }

    function saveWeather(quiet) {
        return saveTexts({ weather: { temp: $('gfx-wt').value, unit: $('gfx-wu').value, sky: $('gfx-wsky').value, text: $('gfx-wx').value,
            windSpeed: $('gfx-ws').value, windUnit: $('gfx-wsu').value, windDir: $('gfx-wd').value,
            place: $('gfx-wp').value, auto: $('gfx-w-auto').checked ? 1 : 0 } }, quiet ? '' : null);
    }

    // The weather of the place, from the service (api "meteo"): asked by the operator, or every
    // quarter of an hour while "update on its own" is ticked. The fields show what came back.
    function meteo(force) {
        return api('meteo', { force: force ? 1 : 0 }, 'POST').then(function (res) {
            S.boot.texts.weather = res.weather;
            if (!res.fresh && !force) return;
            ['gfx-wt', 'gfx-wx', 'gfx-ws', 'gfx-wp'].forEach(function (k) { delete S.form[k]; });
            if (S.tab === 'corner') renderPane();
            if (force) toast(tr('MeteoDone'));
        }).catch(function () {});
    }

    function meteoTimer() {
        var w = (S.boot && S.boot.texts && S.boot.texts.weather) || {};
        if (w.auto && Date.now() / 1000 - (w.at || 0) >= 900) meteo(false);
    }

    function saveTexts(part, msg) {
        return api('texts', { texts: part }, 'POST').then(function (res) {
            S.boot.texts = res.texts;
            S.boot.officials = res.officials;
            S.boot.posts = res.posts;
            S.boot.rota = res.rota;
            if (msg !== '') toast(msg || tr('Saved'));
        });
    }

    // The flags only make sense on air: the first press puts them there for the chosen event,
    // the next ones move them without replaying their entrance.
    // Prepare puts the flags in the preview like any picture (Shift+click: on air). The other
    // buttons move the flags where they are: on air first, else in the preview, so that a
    // rehearsal in the preview never touches the programme.
    function flagsPatch(kind, shift) {
        var air = !!shift !== !!S.direct;
        var on = lead();
        var mode = kind === 'ready' ? (air ? 'pgm' : 'pvw') : (on.pgm.flags ? 'pgm' : (on.pvw.flags ? 'pvw' : (air ? 'pgm' : 'pvw')));
        var st = kind === 'ready' ? null : on[mode].flags;
        var p;
        if (kind === 'ready' || kind === 'up' || kind === 'down') p = { step: kind };
        else {
            var up = (st && st.p && st.p.step === 'some' && st.p.up) || {};
            up[kind] = true;
            p = { step: 'some', up: up };
        }
        if (st) {
            api('patch', { m: mode, z: 'flags', p: p }, 'POST').then(setStatus);
            return;
        }
        var q = paramsFor('flags', 'podium');
        if (q === null) return;
        Object.keys(p).forEach(function (k) { q[k] = p[k]; });
        api('cue', { g: 'flags', v: 'podium', p: q, direct: mode === 'pgm' ? 1 : 0 }, 'POST').then(function (res) {
            setStatus(res);
            toast(tr(mode === 'pgm' ? 'SentOnAir' : 'Prepared'));
        });
    }

    function forgetArcherFields(who) {
        ['gfx-title-', 'gfx-bio1-', 'gfx-bio2-', 'gfx-bio3-', 'gfx-st1-', 'gfx-st2-'].forEach(function (k) { delete S.form[k + who]; });
    }

    function wirePane(el) {
        Array.prototype.forEach.call(el.querySelectorAll('input[type=text], textarea'), function (inp) {
            inp.addEventListener('input', function () { S.form[inp.id] = inp.value; });
        });
        Array.prototype.forEach.call(el.querySelectorAll('button.gfx-g[data-g]'), function (b) {
            b.addEventListener('click', function (e) { cue(b.getAttribute('data-g'), b.getAttribute('data-v'), e.shiftKey, b.getAttribute('data-who') || ''); });
        });
        Array.prototype.forEach.call(el.querySelectorAll('button.gfx-g[data-only]'), function (b) {
            b.addEventListener('click', function (e) { cueOnly(b.getAttribute('data-only'), e.shiftKey); });
        });
        Array.prototype.forEach.call(el.querySelectorAll('input[data-keep]'), function (inp) {
            inp.addEventListener('input', function () { S.form[inp.id] = inp.value; });
        });
        Array.prototype.forEach.call(el.querySelectorAll('[data-opt]'), function (inp) {
            inp.addEventListener('change', function () {
                var o = {};
                o[inp.getAttribute('data-opt')] = inp.type === 'checkbox' ? (inp.checked ? 1 : 0) : inp.value;
                api('opts', { opts: o }, 'POST').then(setStatus);
            });
        });
        var scopts = $('gfx-scopts');
        if (scopts) scopts.addEventListener('toggle', function () { S.optsOpen = scopts.open; });
        Array.prototype.forEach.call(el.querySelectorAll('.gfx-evsel'), function (s) {
            s.addEventListener('change', function () { S.event = selectedEvent(s.id); });
            if (!S.event && s.value) S.event = selectedEvent(s.id);
        });
        var q = $('gfx-q');
        if (q) q.addEventListener('input', function () {
            clearTimeout(S.searchTimer);
            var v = q.value;
            S.searchTimer = setTimeout(function () {
                if (v.trim().length < 2) { $('gfx-found').innerHTML = ''; return; }
                api('search', { q: v }).then(function (res) {
                    $('gfx-found').innerHTML = res.list.map(function (a) {
                        return '<button type="button" data-en="' + a.en + '" data-n="' + esc(a.n) + '">' + esc(a.n) + ' <small>' + esc(a.c) + '</small></button>';
                    }).join('') || '<i>' + esc(tr('NoResult')) + '</i>';
                    Array.prototype.forEach.call($('gfx-found').querySelectorAll('button'), function (b) {
                        b.addEventListener('click', function () {
                            S.found = { en: +b.getAttribute('data-en'), label: b.getAttribute('data-n') };
                            renderPane();
                        });
                    });
                });
            }, 250);
        });
        var on = function (id, fn) { var x = $(id); if (x) x.addEventListener('click', fn); };
        Array.prototype.forEach.call(el.querySelectorAll('[data-save]'), function (b) {
            b.addEventListener('click', function () {
                var who = b.getAttribute('data-who'), what = b.getAttribute('data-save');
                var k = cardKey(who);
                if (!k) { toast(tr('ChooseArcher'), true); return; }
                var part = {};
                part[what === 'bio' ? 'bios' : 'stats'] = {};
                part[what === 'bio' ? 'bios' : 'stats'][k] = what === 'bio'
                    ? [$('gfx-bio1-' + who).value, $('gfx-bio2-' + who).value, $('gfx-bio3-' + who).value]
                    : [$('gfx-st1-' + who).value, $('gfx-st2-' + who).value];
                saveTexts(part);
            });
        });
        Array.prototype.forEach.call(el.querySelectorAll('input[data-own]'), function (b) {
            b.addEventListener('change', function () {
                var part = { own: {} };
                part.own[b.getAttribute('data-own')] = b.checked ? 1 : 0;
                saveTexts(part).then(function () { forgetArcherFields('L'); forgetArcherFields('R'); forgetArcherFields('E'); renderPane(); });
            });
        });
        Array.prototype.forEach.call(el.querySelectorAll('button[data-winf]'), function (b) {
            b.addEventListener('click', function () {
                if (!currentMatch()) { toast(tr('NoMatch'), true); return; }
                api('winforce', { side: b.getAttribute('data-winf'), sel: matchParam() }, 'POST').then(setStatus);
            });
        });
        on('gfx-comp-save', function () { saveTexts({ comp: { title: $('gfx-cpt').value, sub: $('gfx-cps').value } }); });
        on('gfx-pres-save', function () { saveTexts({ presenters: presentersFromForm(), ceremony: $('gfx-ct') ? $('gfx-ct').value : undefined }); });
        on('gfx-w-save', function () {
            saveWeather().then(function () {
                ['gfx-wt', 'gfx-wx', 'gfx-ws', 'gfx-wp'].forEach(function (k) { delete S.form[k]; });
                renderPane();
            });
        });
        on('gfx-w-meteo', function () {
            // The place typed is saved first: the service looks it up.
            saveWeather(true).then(function () { meteo(true); });
        });
        var auto = $('gfx-w-auto');
        if (auto) auto.addEventListener('change', function () { saveWeather(true).then(function () { if (auto.checked) meteo(false); }); });
        // Presenters entered in ianseo: one per row, or those ianseo gives the chosen event.
        Array.prototype.forEach.call(el.querySelectorAll('select.gfx-aw'), function (sel) {
            sel.addEventListener('change', function () {
                var a = S.boot.awarders.list[sel.value];
                if (!a) return;
                var i = sel.getAttribute('data-row');
                $('gfx-pn' + i).value = S.form['gfx-pn' + i] = a.name;
                $('gfx-pt' + i).value = S.form['gfx-pt' + i] = a.title;
                sel.value = '';
            });
        });
        on('gfx-aw-event', function () {
            var ev = selectedEvent('gfx-ev2');
            var ids = (ev && S.boot.awarders.events[ev.t + '|' + ev.e]) || [];
            if (!ids.length) { toast(tr('NoAwardersForEvent'), true); return; }
            for (var i = 0; i < PRESENTERS; i++) {
                var a = S.boot.awarders.list[ids[i]] || { name: '', title: '' };
                $('gfx-pn' + i).value = S.form['gfx-pn' + i] = a.name;
                $('gfx-pt' + i).value = S.form['gfx-pt' + i] = a.title;
            }
        });
        on('gfx-text-save', function () {
            var free = (S.boot.texts.free || []).slice();
            free.unshift({ title: $('gfx-tt').value, sub: $('gfx-ts').value, lines: textLines() });
            saveTexts({ free: free }).then(renderPane);
        });
        Array.prototype.forEach.call(el.querySelectorAll('[data-fl]'), function (b) {
            b.addEventListener('click', function (e) { flagsPatch(b.getAttribute('data-fl'), e.shiftKey); });
        });
        Array.prototype.forEach.call(el.querySelectorAll('.gfx-saved'), function (b) {
            b.addEventListener('click', function () {
                var f = S.boot.texts.free[+b.getAttribute('data-i')];
                S.form['gfx-tt'] = f.title; S.form['gfx-ts'] = f.sub;
                S.form['gfx-tl'] = (f.lines || [f.l1 || '', f.l2 || '']).filter(Boolean).join('\n');
                renderPane();
            });
        });
        Array.prototype.forEach.call(el.querySelectorAll('[data-del]'), function (b) {
            b.addEventListener('click', function () {
                var free = (S.boot.texts.free || []).slice();
                free.splice(+b.getAttribute('data-del'), 1);
                saveTexts({ free: free }, tr('Deleted')).then(renderPane);
            });
        });
        // Officials: ticked people and their posts, the rotation, the extra posts.
        Array.prototype.forEach.call(el.querySelectorAll('[data-off]'), function (c) {
            c.addEventListener('change', function () {
                var id = +c.getAttribute('data-off');
                if (c.checked) S.offPick[id] = { post: el.querySelector('[data-offpost="' + id + '"]').value };
                else delete S.offPick[id];
            });
        });
        Array.prototype.forEach.call(el.querySelectorAll('[data-offpost]'), function (sel) {
            sel.addEventListener('change', function () {
                var id = +sel.getAttribute('data-offpost');
                S.offPick[id] = { post: sel.value };
                el.querySelector('[data-off="' + id + '"]').checked = true;
            });
        });
        on('gfx-off-none', function () { S.offPick = {}; renderPane(); });
        Array.prototype.forEach.call(el.querySelectorAll('select.gfx-rota-all'), function (all) {
            all.addEventListener('change', function () {
                if (all.value === '') return;
                Array.prototype.forEach.call(el.querySelectorAll('select.gfx-rota[data-post="' + all.getAttribute('data-post') + '"]'), function (s) { s.value = all.value; });
                all.value = '';
                toast(tr('RotaFilled'));
            });
        });
        Array.prototype.forEach.call(el.querySelectorAll('.gfx-rota-save'), function (b) {
            b.addEventListener('click', function () {
                var rota = {};
                Array.prototype.forEach.call(el.querySelectorAll(b.getAttribute('data-sel')), function (sel) {
                    var k = sel.getAttribute('data-k');
                    rota[k] = rota[k] || {};
                    rota[k][sel.getAttribute('data-post')] = +sel.value;
                });
                saveTexts({ rota: rota }).then(renderPane);
            });
        });
        var rev = $('gfx-rota-ev');
        if (rev) rev.addEventListener('change', function () { S.rotaEvent = rev.value; renderPane(); });
        on('gfx-posts-save', function () {
            var posts = {};
            for (var i = 1; i <= 4; i++) posts['x' + i] = $('gfx-post' + i).value;
            saveTexts({ posts: posts }).then(renderPane);
        });
        var day = $('gfx-day');
        if (day) day.addEventListener('change', function () { S.day = day.value; keepSelection(); });
    }

    /* ------------------------------------------------------------ */
    /* Start                                                        */
    /* ------------------------------------------------------------ */

    function setOutput(o) {
        S.output = o;
        renderOutputs();
        reloadMonitors();
        renderAll();
    }

    // The list follows ianseo by itself: the names of the next round arrive once a match is
    // over. Redrawn only when it changed, so that an open list is not closed under the mouse.
    function loadMatches() {
        api('matches').then(function (res) {
            var same = JSON.stringify(res.matches) === JSON.stringify(S.boot.matches) && JSON.stringify(res.days) === JSON.stringify(S.boot.days);
            S.boot.matches = res.matches;
            S.boot.days = res.days;
            if (same) return;
            renderMatch();
            updateSides();
        }).catch(function () { /* next time */ });
    }

    // Names of the two sides may have changed; the rest of the panel is left as typed.
    function updateSides() {
        var m = currentMatch();
        ['L', 'R'].forEach(function (who) {
            var b = document.querySelector('.gfx-arc[data-who="' + who + '"] .gfx-arc-n');
            if (b) b.textContent = m && m[who] ? m[who].n : '—';
        });
    }

    function poll() {
        api('status').then(function (res) {
            var liveBefore = JSON.stringify(S.status && [S.status.live, S.status.lives]);
            setStatus(res);
            if (JSON.stringify([res.live, res.lives]) !== liveBefore) {
                // A match ended or started: the list (results, next round) is fetched at once.
                loadMatches();
                renderMatch();
                // Another match went live: the archers of the panel are other people now.
                if (S.match.mode === 'live' && S.tab === 'archers') renderPane();
            }
        }).catch(function () { /* next poll */ }).then(function () { setTimeout(poll, 2000); });
    }

    function keys(e) {
        var tag = (e.target && e.target.tagName) || '';
        if (tag === 'INPUT' || tag === 'SELECT' || tag === 'TEXTAREA') return;
        if (e.key === 'Enter') { e.preventDefault(); take(); }
        // Number keys press buttons 1 to 10: what a FreeDeck, or a Stream Deck set to send
        // keystrokes, can do with this page as the active window.
        var digit = /^(Digit|Numpad)([0-9])$/.exec(e.code || '');
        if (digit && !e.ctrlKey && !e.altKey && !e.metaKey) { e.preventDefault(); fire(+digit[2] || 10); }
        // Shift and the "< >" key (left of W on a European keyboard; Shift + "." gives ">" elsewhere).
        if (e.shiftKey && !e.ctrlKey && !e.altKey && (e.code === 'IntlBackslash' || e.key === '>')) { e.preventDefault(); swap(); }
        if (e.key === 'Escape' && e.shiftKey) { e.preventDefault(); api('clear', { m: 'pgm', z: '' }, 'POST').then(setStatus); }
        else if (e.key === 'Escape') { e.preventDefault(); api('clear', { m: 'pvw', z: '' }, 'POST').then(setStatus); }
    }

    // The fixed outputs (set by the server administrator): which competition they show, and
    // the button that puts this one on them.
    function renderFixed() {
        var el = $('gfx-fixed'), f = S.boot.fixed;
        if (!el) return;
        if (!f) { el.innerHTML = ''; el.className = 'gfx-fixed'; return; }
        el.className = 'gfx-fixed' + (f.here ? ' gfx-fixed-here' : '');
        el.innerHTML = f.here ? esc(tr('FixedHere'))
            : esc(tr('FixedOther')) + ' <b>' + esc(f.label || tr('FixedNone')) + '</b> '
                + '<button type="button" class="gfx-btn gfx-small" id="gfx-fixed-put">' + esc(tr('FixedPut')) + '</button>';
        var b = $('gfx-fixed-put');
        if (b) b.addEventListener('click', function () {
            if (!window.confirm(tr('ConfirmFixed'))) return;
            api('fixed', {}, 'POST').then(function (res) { S.boot.fixed = res.fixed; toast(res.msg); renderFixed(); renderPane(); });
        });
    }

    api('boot').then(function (res) {
        S.boot = res;
        S.status = res;
        renderFixed();
        if (res.days && res.days.length) {
            var today = new Date().toISOString().slice(0, 10);
            S.day = res.days.indexOf(today) >= 0 ? today : res.days[0];
        }
        $('gfx-take').addEventListener('click', take);
        $('gfx-swap').addEventListener('click', swap);
        $('gfx-clear-pvw').addEventListener('click', function () { api('clear', { m: 'pvw', z: '' }, 'POST').then(setStatus); });
        $('gfx-clear-all').addEventListener('click', function () {
            if (window.confirm(tr('ConfirmClearAll'))) api('clear', { m: 'pgm', z: '' }, 'POST').then(setStatus);
        });
        $('gfx-direct').addEventListener('change', function () {
            S.direct = this.checked;
            root.classList.toggle('gfx-is-direct', S.direct);
        });
        restoreSelection();
        if (used().indexOf(S.output) < 0) S.output = used()[0];
        $('gfx-fmt').value = S.format;
        $('gfx-fmt').addEventListener('change', function () { S.format = this.value; renderOutputs(); keepSelection(); reloadMonitors(); });
        $('gfx-guides').addEventListener('change', function () { S.guides = this.checked; reloadMonitors(); });
        document.addEventListener('keydown', keys);
        // The menu of the outputs used closes on a click anywhere else.
        document.addEventListener('click', function (e) {
            var d = $('gfx-used');
            if (d && d.open && !d.contains(e.target)) d.open = false;
        });
        setOutput(S.output);
        setInterval(loadMatches, 30000);
        setInterval(meteoTimer, 60000);
        setTimeout(meteoTimer, 3000);
        setTimeout(poll, 2000);
    });
})();
