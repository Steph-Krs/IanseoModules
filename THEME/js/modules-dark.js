/*
 * Dark twins for the colours of the custom modules.
 *
 * ianseo's own pages follow the palette through variables (css/dark.css). The modules in
 * Modules/Custom/ bring their own stylesheets, written for a white page: this script reads them in
 * the visitor's browser and adds, right after each one, a second sheet that holds the same selectors
 * with the colours turned dark. Nothing of a module is changed, no module has to know the theme, and
 * a module installed later is covered too.
 *
 * WHY A SECOND SHEET. It carries the media of the theme (screen, and only while the computer is dark
 * in automatic mode), so printouts and the light mode never see it, and it sits right after the
 * original, so the order of the rules is unchanged. For that, every colour declaration of a rule is
 * copied, even one that did not have to change: a rule that wins over another must still win.
 *
 * WHAT IS READ. On a page of a module: every stylesheet that is not ianseo's, and every style
 * attribute. On a page of ianseo: only what the modules add to it (their stylesheets, and what
 * stands outside #Content: the menu bar is where their code is printed). A style attribute is
 * answered by a rule on an attribute of our own (data-thm-i), never rewritten: scripts read
 * their own colours back.
 *
 * HOW A COLOUR TURNS. By its role (background, text, line, shadow), in the OKLCH space, where equal
 * steps look equal: a white card takes the card colour of the palette, tints keep their hue and
 * go dark, dark text goes light, strong colours that carry white text stay. A colour kept in a
 * variable may serve several roles: each role gets a variable of its own (--thmb-, --thmt-, --thml-).
 *
 * TO LEAVE SOMETHING ALONE (a sample of a colour, a drawing of a sheet of paper): data-thm="keep"
 * on the element; its style attribute and those inside it are not read.
 */
(function () {
    'use strict';

    var me = document.currentScript;
    if (!me || !window.CSSStyleSheet || !window.MutationObserver) return;
    var MEDIA = me.getAttribute('data-media') || 'screen';
    // Light mode of the computer and automatic mode: nothing to do until it turns dark.
    var os = window.matchMedia(MEDIA.replace('screen and ', ''));
    if (MEDIA !== 'screen' && !os.matches) {
        var later = function () { if (os.matches) { os.removeEventListener('change', later); start(); } };
        os.addEventListener('change', later);
        return;
    }
    start();

    function start() {
        var onModule = /\/Modules\/Custom\//i.test(location.pathname);
        if (/\/Modules\/Custom\/THEME\/index\.php/i.test(location.pathname)) return;   // the previews of the palettes

        /* ---------- Colours ---------- */

        var NAMED = new RegExp('^(aliceblue|antiquewhite|aqua|aquamarine|azure|beige|bisque|black|blanchedalmond|blue|blueviolet|brown|burlywood|cadetblue|chartreuse|chocolate|coral|cornflowerblue|cornsilk|crimson|cyan|dark[a-z]+|deeppink|deepskyblue|dimgr[ae]y|dodgerblue|firebrick|floralwhite|forestgreen|fuchsia|gainsboro|ghostwhite|gold|goldenrod|gr[ae]y|green|greenyellow|honeydew|hotpink|indianred|indigo|ivory|khaki|lavender|lavenderblush|lawngreen|lemonchiffon|light[a-z]+|lime|limegreen|linen|magenta|maroon|medium[a-z]+|midnightblue|mintcream|mistyrose|moccasin|navajowhite|navy|oldlace|olive|olivedrab|orange|orangered|orchid|pale[a-z]+|papayawhip|peachpuff|peru|pink|plum|powderblue|purple|rebeccapurple|red|rosybrown|royalblue|saddlebrown|salmon|sandybrown|seagreen|seashell|sienna|silver|skyblue|slateblue|slategr[ae]y|snow|springgreen|steelblue|tan|teal|thistle|tomato|turquoise|violet|wheat|white|whitesmoke|yellow|yellowgreen)$', 'i');
        // What a value is made of: strings, addresses and names of variables are passed over whole.
        var TOKEN = /"[^"]*"|'[^']*'|url\([^)]*\)|--[\w-]+|#[0-9a-f]{3,8}\b|\b(?:rgb|hsl)a?\([^()]*\)|[a-z][a-z-]*/gi;
        var HAS = /#[0-9a-f]{3}|rgb|hsl|gradient|var\(|(?:^|[\s,(:])(?:white|black|gr[ae]y|yellow|red|green|blue|navy|orange|pink|silver|beige|ivory|snow|gold|cornsilk|(?:light|dark|medium|pale)[a-z]+)/i;

        var pen = document.createElement('canvas').getContext('2d');
        function parse(s) {                                   // -> [r, g, b, a] or null
            pen.fillStyle = '#010203';
            pen.fillStyle = s;
            var v = pen.fillStyle, m;
            if (v === '#010203' && !/^#010203$/.test(s)) return null;
            if (v.charAt(0) === '#') return [1, 3, 5].map(function (i) { return parseInt(v.substr(i, 2), 16); }).concat(1);
            m = v.match(/[\d.]+/g);
            return m ? [+m[0], +m[1], +m[2], m[3] === undefined ? 1 : +m[3]] : null;
        }
        function lin(c) { c /= 255; return c <= .04045 ? c / 12.92 : Math.pow((c + .055) / 1.055, 2.4); }
        function gam(c) { c = c <= .0031308 ? 12.92 * c : 1.055 * Math.pow(c, 1 / 2.4) - .055; return Math.round(Math.max(0, Math.min(1, c)) * 255); }
        function toLch(p) {
            var r = lin(p[0]), g = lin(p[1]), b = lin(p[2]);
            var l = Math.cbrt(.4122214708 * r + .5363325363 * g + .0514459929 * b);
            var m = Math.cbrt(.2119034982 * r + .6806995451 * g + .1073969566 * b);
            var s = Math.cbrt(.0883024619 * r + .2817188376 * g + .6299787005 * b);
            var A = 1.9779984951 * l - 2.428592205 * m + .4505937099 * s, B = .0259040371 * l + .7827717662 * m - .808675766 * s;
            return [.2104542553 * l + .793617785 * m - .0040720468 * s, Math.sqrt(A * A + B * B), Math.atan2(B, A)];
        }
        function css(L, C, h, a) {
            for (;;) {                                        // out of the screen's range: less vivid
                var A = C * Math.cos(h), B = C * Math.sin(h);
                var l = Math.pow(L + .3963377774 * A + .2158037573 * B, 3), m = Math.pow(L - .1055613458 * A - .0638541728 * B, 3), s = Math.pow(L - .0894841775 * A - 1.291485548 * B, 3);
                var r = 4.0767416621 * l - 3.3077115913 * m + .2309699292 * s, g = -1.2684380046 * l + 2.6097574011 * m - .3413193965 * s, b = -.0041960863 * l - .7034186147 * m + 1.707614701 * s;
                if (C < .004 || (Math.min(r, g, b) > -.002 && Math.max(r, g, b) < 1.002)) break;
                C *= .9;
            }
            var v = gam(r) + ', ' + gam(g) + ', ' + gam(b);
            return a >= 1 ? 'rgb(' + v + ')' : 'rgba(' + v + ', ' + Math.round(a * 1000) / 1000 + ')';
        }

        var card = toLch(parse(me.getAttribute('data-card') || '#1A2027'));   // the palette's card: what white becomes
        var page = parse(me.getAttribute('data-page') || '#11151B');
        var ink = toLch(parse(me.getAttribute('data-ink') || '#E3E6EA'));     // and what black text becomes

        var ROLE = {
            // Backgrounds
            b: function (L, C, h, a) {
                if (a < .35 && L < .5) return css(1, 0, 0, Math.min(.3, a * 1.2));          // a veil that darkens: one that lightens
                if (a < .4 && L > .9) return null;                                          // a light veil over a strong colour
                if (L <= .56) return L < .24 && C < .04 && a >= .9 ? css(card[0] + .06, card[1], card[2], a) : null;
                if (C < .035) return css(Math.min(.44, card[0] + (1 - L) * 1.05), Math.max(card[1], C * .8), C < .012 ? card[2] : h, a);
                var strong = C > .11 && L < .8;
                return css(strong ? .56 - (L - .56) * .55 : Math.max(card[0] + .035, .56 - (L - .56) * .68), strong ? C * .85 : Math.min(.085, C * 1.05 + .012), h, a);
            },
            // Text
            t: function (L, C, h, a) {
                if (L >= .74) return null;
                if (C < .04) return css(L <= .36 ? ink[0] : Math.max(.7, ink[0] - (L - .36) * .62), Math.min(.03, C || ink[1]), C < .012 ? ink[2] : h, a);
                return css(Math.max(.755, .84 - Math.max(0, L - .3) * .2), Math.min(.125, C), h, a);
            },
            // Lines
            l: function (L, C, h, a) {
                if (a < .5) return L < .5 ? css(1, 0, 0, Math.min(.35, a * 1.3)) : null;
                if (C > .09 && L < .8) return css(Math.max(.6, Math.min(L, .7)), Math.min(.15, C), h, a);
                if (L > .62) return css(Math.min(.5, card[0] + .11 + (1 - L) * .75), C < .02 ? Math.max(card[1], .012) : Math.min(.07, C * 1.1), C < .012 ? card[2] : h, a);
                return css(.56, Math.min(C, .05), h, a);
            },
            // Shadows, and the rings drawn with them
            s: function (L, C, h, a) {
                if (L > .85) return a > .8 ? css(card[0], card[1], card[2], a) : null;
                if (a < .9 && (C < .12 || L < .4)) return 'rgba(0, 0, 0, ' + Math.min(.7, Math.round(a * 220) / 100) + ')';
                return ROLE.l(L, C, h, Math.max(a, .5));
            },
            // Drawings: fill and stroke
            f: function (L, C, h, a) {
                if (L > .9 && C < .04) return ROLE.b(L, C, h, a);
                return L < .6 ? ROLE.t(L, C, h, a) : null;
            }
        };
        var memo = {};
        function turn(token, role) {
            var k = role + token;
            if (k in memo) return memo[k];
            var p = parse(token), out = token;
            if (p && p[3] > 0) {
                var c = toLch(p);
                out = ROLE[role](c[0], c[1], c[2], p[3]) || token;
            }
            return (memo[k] = out);
        }
        var VARS = { b: '--thmb-', t: '--thmt-', l: '--thml-', s: '--thml-', f: '--thmt-' };

        /** A value with its colours turned for a role. Variables: their twin for that role first. */
        function value(v, role) {
            if (!HAS.test(v)) return v;
            var out = '', i = 0, m;
            TOKEN.lastIndex = 0;
            while ((m = TOKEN.exec(v))) {
                var t = m[0], r = t;
                if (t.charAt(0) === '#' || /^(rgb|hsl)a?\(/i.test(t) || NAMED.test(t)) r = turn(t, role);
                else if (t === 'var' && v.charAt(m.index + 3) === '(') {
                    var end = m.index + 4, depth = 1;
                    while (end < v.length && depth) { var ch = v.charAt(end++); if (ch === '(') depth++; else if (ch === ')') depth--; }
                    var inside = v.slice(m.index + 4, end - 1), comma = inside.indexOf(',');
                    var name = (comma < 0 ? inside : inside.slice(0, comma)).trim();
                    var rest = comma < 0 ? '' : ', ' + value(inside.slice(comma + 1).trim(), role);
                    r = 'var(' + VARS[role] + name.slice(2) + ', var(' + name + rest + '))';
                    out += v.slice(i, m.index) + r;
                    i = TOKEN.lastIndex = end;
                    continue;
                }
                out += v.slice(i, m.index) + r;
                i = m.index + t.length;
            }
            return out + v.slice(i);
        }

        /* ---------- Declarations ---------- */

        var PROPS = { 'background-color': 'b', 'background-image': 'b', 'color': 't', 'border-top-color': 'l', 'border-right-color': 'l', 'border-bottom-color': 'l',
            'border-left-color': 'l', 'outline-color': 'l', 'column-rule-color': 'l', 'text-decoration-color': 't', 'caret-color': 't', 'accent-color': 'l',
            'box-shadow': 's', 'text-shadow': 's', 'fill': 'f', 'stroke': 'f', '-webkit-text-fill-color': 't' };
        // A shorthand holding var() has no readable parts: it is copied whole.
        var SHORT = { 'background': ['b', 'background-color'], 'border': ['l', 'border-top-color'], 'border-top': ['l', 'border-top-color'], 'border-right': ['l', 'border-right-color'],
            'border-bottom': ['l', 'border-bottom-color'], 'border-left': ['l', 'border-left-color'], 'border-color': ['l', 'border-top-color'], 'outline': ['l', 'outline-color'],
            'border-inline': ['l', ''], 'border-block': ['l', ''], 'text-decoration': ['t', 'text-decoration-color'], 'column-rule': ['l', 'column-rule-color'] };
        var LAYOUT = /[{};]/;

        function absolute(v, base) {
            return base && v.indexOf('url(') >= 0 ? v.replace(/url\(\s*(["']?)([^"')]+)\1\s*\)/g, function (all, q, u) {
                if (/^(data:|#)/i.test(u)) return all;
                try { return 'url("' + new URL(u, base).href + '")'; } catch (e) { return all; }
            }) : v;
        }

        /** The colour declarations of a style, turned: '' when it has none. */
        function declarations(st, base, body, force) {
            var out = '', p, v, i, bg = null;
            function add(name, val) {
                if (val && !LAYOUT.test(val.replace(/url\("[^"]*"\)/g, ''))) out += name + ':' + val + (force || st.getPropertyPriority(name) ? ' !important' : '') + ';';
            }
            for (p in SHORT) {
                v = st.getPropertyValue(p);
                if (v && v.indexOf('var(') >= 0 && (!SHORT[p][1] || !st.getPropertyValue(SHORT[p][1]))) add(p, absolute(value(v, SHORT[p][0]), base));
            }
            for (p in PROPS) {
                v = st.getPropertyValue(p);
                if (!v) continue;
                if (p === 'background-color' && body) { bg = parse(v); if (bg && toLch(bg)[0] > .85) { add(p, 'rgb(' + page.slice(0, 3).join(', ') + ')'); continue; } }
                if (p === 'background-image' && force && v.indexOf('gradient') < 0) continue;
                if (force && !HAS.test(v)) continue;
                add(p, absolute(value(v, PROPS[p]), base));
            }
            for (i = 0; i < st.length; i++) {
                p = st[i];
                if (p.slice(0, 2) !== '--' || p.slice(0, 5) === '--thm') continue;
                v = st.getPropertyValue(p).trim();
                if (!v || !HAS.test(v) || LAYOUT.test(v)) continue;
                add('--thmb-' + p.slice(2), value(v, 'b'));
                add('--thmt-' + p.slice(2), value(v, 't'));
                add('--thml-' + p.slice(2), value(v, 'l'));
            }
            return out;
        }

        function rules(list, base) {
            var out = '', i, r, d;
            for (i = 0; i < list.length; i++) {
                r = list[i];
                if (r.type === 1) {                                                         // a style rule
                    d = declarations(r.style, base, /^\s*(html|body|:root)\s*(,|$)/i.test(r.selectorText) || /(^|,)\s*body\s*(,|$)/i.test(r.selectorText));
                    if (d) out += r.selectorText + '{' + d + '}\n';
                } else if (r.type === 4) {                                                  // @media
                    if (/\bprint\b/.test(r.media.mediaText) || /prefers-color-scheme/.test(r.media.mediaText)) continue;
                    d = rules(r.cssRules, base);
                    if (d) out += '@media ' + r.media.mediaText + '{' + d + '}\n';
                } else if (r.type === 12) {                                                 // @supports
                    d = rules(r.cssRules, base);
                    if (d) out += '@supports ' + r.conditionText + '{' + d + '}\n';
                } else if (r.type === 7) {                                                  // @keyframes
                    d = '';
                    for (var k = 0; k < r.cssRules.length; k++) d += r.cssRules[k].keyText + '{' + frame(r.cssRules[k].style, base) + '}';
                    if (HAS.test(r.cssText.replace(r.name, ''))) out += '@keyframes ' + r.name + '{' + d + '}\n';
                }
            }
            return out;
        }
        /** A step of an animation is redefined whole: everything it holds, colours turned. */
        function frame(st, base) {
            var out = '', i, p;
            for (i = 0; i < st.length; i++) {
                p = st[i];
                out += p + ':' + (PROPS[p] ? absolute(value(st.getPropertyValue(p), PROPS[p]), base) : st.getPropertyValue(p)) + ';';
            }
            return out;
        }

        /* ---------- Stylesheets ---------- */

        function ours(n) { return n.hasAttribute('data-thm'); }
        function wanted(n) {
            if (ours(n)) return false;
            if (/\bprint\b/.test(n.media || '') && !/\b(screen|all)\b/.test(n.media)) return false;
            if (n.tagName === 'LINK') return /(^|\s)stylesheet(\s|$)/i.test(n.rel) && /\/Modules\/Custom\/(?!THEME\/)/i.test(n.href);
            // A <style> of ianseo's own head is left to css/dark.css.
            return onModule || !document.head.contains(n) || n.hasAttribute('data-thm-late');
        }
        function sheet(n) {
            if (!wanted(n)) return;
            var list;
            try { list = n.sheet && n.sheet.cssRules; } catch (e) { return; }
            if (!list || !list.length) return;
            var text = rules(list, n.tagName === 'LINK' ? n.href : ''), twin = n._thm;
            if (text && n.media && !/^\s*(all|screen)\s*$/i.test(n.media)) text = '@media ' + n.media + '{' + text + '}';
            if (!twin) {
                if (!text) return;
                twin = n._thm = document.createElement('style');
                twin.setAttribute('data-thm', '');
                twin.media = MEDIA;
            }
            if (twin.textContent !== text) twin.textContent = text;
            if (n.parentNode && n.nextSibling !== twin) n.parentNode.insertBefore(twin, n.nextSibling);
        }
        function link(n) {
            sheet(n);
            if (n.tagName === 'LINK' && !n._thmOn) { n._thmOn = true; n.addEventListener('load', function () { sheet(n); }); }
        }

        /* ---------- Style attributes ---------- */

        var inline = document.createElement('style'), ids = {}, count = 0;
        inline.setAttribute('data-thm', '');
        inline.media = MEDIA;
        (document.head || document.documentElement).appendChild(inline);

        function skip(el) { return !!el.closest('[data-thm="keep"]') || (!onModule && !!el.closest('#Content, #TourInfo')); }
        function one(el) {
            var text = el.getAttribute('style') || '', bg = el.getAttribute('bgcolor') || '', id = '', key = text + '|' + bg;
            if ((bg || (text && HAS.test(text))) && !skip(el)) {
                if (!(key in ids)) {
                    var d = text ? declarations(el.style, '', false, true) : '';
                    if (bg && d.indexOf('background') < 0) d += 'background-color:' + turn(bg, 'b') + ' !important;';
                    ids[key] = '';
                    if (d) {
                        ids[key] = String(++count);
                        try { inline.sheet.insertRule('[data-thm-i="' + count + '"]{' + d + '}', inline.sheet.cssRules.length); } catch (e) { ids[key] = ''; }
                    }
                }
                id = ids[key];
            }
            if (id) { if (el.getAttribute('data-thm-i') !== id) el.setAttribute('data-thm-i', id); }
            else if (el.hasAttribute('data-thm-i')) el.removeAttribute('data-thm-i');
        }

        /* ---------- The page as it is built ---------- */

        function look(root, late) {
            if (root.nodeType !== 1) return;
            var list = root.querySelectorAll('style, link, [style], [bgcolor]'), i;
            for (i = -1; i < list.length; i++) {
                var n = i < 0 ? root : list[i];
                if (n.tagName === 'STYLE' || n.tagName === 'LINK') {
                    if (late && !ours(n)) n.setAttribute('data-thm-late', '');
                    link(n);
                } else if (n.style && (n.hasAttribute('style') || n.hasAttribute('bgcolor'))) one(n);
            }
        }
        look(document.documentElement, false);
        new MutationObserver(function (list) {
            var late = document.readyState !== 'loading';
            list.forEach(function (m) {
                if (m.type === 'attributes') { one(m.target); return; }
                if (m.target.tagName === 'STYLE') { link(m.target); return; }
                m.addedNodes.forEach(function (n) { look(n, late); });
            });
        }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'bgcolor'] });
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('style, link').forEach(link);
        });
    }
})();
