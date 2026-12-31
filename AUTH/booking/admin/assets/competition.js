/* Registration settings (admin/competition.php). Nothing is written while the organiser types:
   the save button of the page (fixed at the bottom right) sends the whole form.
   - Every level is in the page. Choosing one shows its settings at once ([data-lvl]), so it can be
     set up completely before saving puts it live; at levels 2 and 3 its parts are tabs
     ([data-tab]) — display only, every field stays in the form. The tab is kept per level for the
     visit (sessionStorage); an address ending in #tab=<name> opens that one (invitation page).
   - On a closed competition, the payments box shows the tariffs (saved with it).
   - Level 2 has its own fee field: it follows the one of the tariffs, and back.
   The explanations ("?") are the frame's (AUTH/assets/admin.js). */
(function () {
  'use strict';
  var root = document.getElementById('bkadm');
  var form = document.getElementById('bk-cfg');
  if (!root || !form) return;
  var current = form.getAttribute('data-level');
  var wait = document.getElementById('bk-lvl-wait');
  var KEY = 'bk-tab-' + (window.BK_TOUR || 0) + '-';

  function store(k, v) {
    try { sessionStorage.setItem(k, v); } catch (e) { /* private window */ }
  }
  function read(k) {
    try { return sessionStorage.getItem(k); } catch (e) { return null; }
  }
  function each(sel, fn, from) { Array.prototype.forEach.call((from || root).querySelectorAll(sel), fn); }

  /* ---- Levels and tabs ---- */
  function chosen() {
    var r = form.querySelector('input[name="level"]:checked');
    return r ? r.value : current;
  }

  function show() {
    var l = chosen();
    var other = l !== current;
    each('.bk-lvl', function (c) {
      var r = c.querySelector('input');
      c.classList.toggle('chosen', !!r && r.checked && other);
    });
    if (wait) wait.hidden = !other;
    var bar = null;
    each('[data-tabs]', function (b) {
      b.hidden = b.getAttribute('data-tabs') !== l;
      if (!b.hidden) bar = b;
    });
    var tab = null;
    if (bar) {
      var tabs = bar.querySelectorAll('.bk-tab');
      tab = read(KEY + l);
      if (!tab || !bar.querySelector('.bk-tab[data-tab="' + tab + '"]')) tab = tabs.length ? tabs[0].getAttribute('data-tab') : null;
      Array.prototype.forEach.call(tabs, function (t) {
        var on = t.getAttribute('data-tab') === tab;
        t.classList.toggle('on', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
      });
    }
    var pay = document.getElementById('bk-payments');
    each('[data-lvl]', function (p) {
      var vis = p.getAttribute('data-lvl').split(' ').indexOf(l) >= 0;
      var t = p.getAttribute('data-tab');
      if (vis && t && bar) vis = t.split(' ').indexOf(tab) >= 0;   // a block may sit in a tab of each level
      if (vis && t && l === '1' && t.split(' ').indexOf('tariffs') >= 0) vis = !!pay && pay.checked;
      p.hidden = !vis;
    });
  }

  form.addEventListener('change', function (e) {
    var t = e.target;
    if (t.name === 'level' || t.id === 'bk-payments') show();
  });
  root.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('.bk-tab') : null;
    if (!t) return;
    store(KEY + chosen(), t.getAttribute('data-tab'));
    show();
  });

  var asked = /^#tab=([a-z]+)$/.exec(location.hash);
  if (asked) store(KEY + chosen(), asked[1]);

  /* ---- The fee of level 2 and the one of the tariffs: one amount ---- */
  form.addEventListener('input', function (e) {
    if (!e.target.hasAttribute('data-fee')) return;
    each('[data-fee]', function (f) { if (f !== e.target) f.value = e.target.value; }, form);
  });
  /* The championship settings: one copy per level, one value */
  form.addEventListener('change', function (e) {
    var z = e.target.getAttribute('data-zone');
    if (!z) return;
    each('[data-zone="' + z + '"]', function (f) { if (f !== e.target) f.value = e.target.value; }, form);
  });

  show();
})();

/* Categories open to online registration (Restrictions, level 3), one grid per departure. The
   mouse paints: the first cell pressed decides (open or closed), every cell passed over while the
   button is down takes the same; a header switches its whole row or column, the two buttons every
   cell. A tab per departure; "take from" / "copy to" copy a grid onto another, in the page. The
   closed ones go in the hidden field of each departure, saved with the form (a change event: the
   save button lights up). */
(function () {
  'use strict';
  var box = document.getElementById('bk-cats');
  if (!box) return;
  var T = window.BK_T || {};
  var KEY = 'bk-cat-ses-' + (window.BK_TOUR || 0);
  var panes = Array.prototype.slice.call(box.querySelectorAll('.bk-cat-pane'));
  var paint = null;

  function cellsOf(p) { return Array.prototype.slice.call(p.querySelectorAll('td.bk-cat')); }
  function paneOf(ses) { return panes.filter(function (p) { return p.getAttribute('data-ses') === String(ses); })[0]; }
  function sync(p) {
    var closed = [], on = 0;
    cellsOf(p).forEach(function (c) { if (c.classList.contains('on')) on++; else closed.push(c.getAttribute('data-c')); });
    var input = p.querySelector('input[data-forbid]');
    input.value = closed.join(',');
    p.querySelector('.bk-cat-on').textContent = on;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }
  function set(p, list, open) { list.forEach(function (c) { c.classList.toggle('on', open); }); sync(p); }

  function show(ses) {
    if (!paneOf(ses)) ses = panes[0].getAttribute('data-ses');
    panes.forEach(function (p) { p.hidden = p.getAttribute('data-ses') !== String(ses); });
    Array.prototype.forEach.call(box.querySelectorAll('.bk-cat-tab'), function (t) {
      var on = t.getAttribute('data-ses') === String(ses);
      t.classList.toggle('on', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    try { localStorage.setItem(KEY, ses); } catch (e) { /* storage off: the first departure next time */ }
  }
  if (panes.length > 1) {
    var kept = null;
    try { kept = localStorage.getItem(KEY); } catch (e) { kept = null; }
    if (kept) show(kept);
  }

  function say(p, text, ko) {
    var m = p.querySelector('.bk-cat-msg');
    if (!m) return;
    m.textContent = text;
    m.classList.toggle('ko', !!ko);
  }
  // The grid of one departure onto another: every cell takes the state of the source one.
  function copy(p, way, fixed) {
    var other = fixed || p.querySelector('select[data-copy-sel="' + way + '"]').value;
    if (!other) { say(p, way === 'from' ? T.pickSrc : T.pickDest, true); return; }
    var src = way === 'from' ? paneOf(other) : p, dst = way === 'from' ? p : paneOf(other);
    if (!src || !dst) return;
    var open = {};
    cellsOf(src).forEach(function (c) { open[c.getAttribute('data-c')] = c.classList.contains('on'); });
    cellsOf(dst).forEach(function (c) { c.classList.toggle('on', !!open[c.getAttribute('data-c')]); });
    sync(dst);
    say(p, String(way === 'from' ? T.catsFrom : T.catsTo).replace('%s', other));
  }

  box.addEventListener('mousedown', function (e) {
    var c = e.target.closest('td.bk-cat');
    if (!c || e.button !== 0) return;
    e.preventDefault();
    paint = !c.classList.contains('on');
    set(c.closest('.bk-cat-pane'), [c], paint);
  });
  box.addEventListener('mouseover', function (e) {
    if (paint === null) return;
    var c = e.target.closest('td.bk-cat');
    if (c && c.classList.contains('on') !== paint) set(c.closest('.bk-cat-pane'), [c], paint);
  });
  document.addEventListener('mouseup', function () { paint = null; });

  box.addEventListener('click', function (e) {
    var t = e.target.closest('.bk-cat-tab');
    if (t) { show(t.getAttribute('data-ses')); return; }
    var p = e.target.closest('.bk-cat-pane');
    if (!p) return;
    var a = e.target.closest('[data-copy]');
    if (a) { copy(p, a.getAttribute('data-copy'), a.getAttribute('data-other')); return; }
    var b = e.target.closest('[data-cats], .bk-cat-h');
    if (!b) return;
    var cells = cellsOf(p);
    if (b.hasAttribute('data-cats')) { set(p, cells, b.getAttribute('data-cats') === '1'); return; }
    var row = b.getAttribute('data-row'), col = b.getAttribute('data-col');
    var list = cells.filter(function (c) { return row ? c.getAttribute('data-row') === row : c.getAttribute('data-col') === col; });
    set(p, list, !list.every(function (c) { return c.classList.contains('on'); }));
  });
})();

// Minima per event (Restrictions): an event split over several cells of the table (several bows,
// or classes not side by side) has one field per cell; they keep the same value.
(function () {
  var box = document.getElementById('bk-minima');
  if (!box) return;
  box.addEventListener('input', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('input[data-ev]')) return;
    box.querySelectorAll('input[data-ev]').forEach(function (o) {
      if (o !== f && o.getAttribute('data-ev') === f.getAttribute('data-ev')) o.value = f.value;
    });
  });
})();

// Early openings (Registration period): rows added and removed; the codes field only for the kind
// "codes typed". A new row starts at the date of the row above, or at the opening to everyone for
// the first one — the date it can only come before (lib/competition.php, bk_early_clean).
(function () {
  var box = document.getElementById('bk-early');
  var tpl = document.getElementById('bk-early-tpl');
  if (!box || !tpl) return;
  var rows = box.querySelector('.bk-early-rows');
  var next = rows.children.length;
  function sync(row) {
    var k = row.querySelector('[data-early-k]');
    var c = row.querySelector('[data-early-c]');
    if (k && c) c.hidden = k.value !== 'C';
  }
  box.addEventListener('change', function (e) {
    if (e.target.matches && e.target.matches('[data-early-k]')) sync(e.target.closest('.bk-early-row'));
  });
  box.addEventListener('click', function (e) {
    var del = e.target.closest('[data-early-del]');
    if (del) { del.closest('.bk-early-row').remove(); return; }
    if (!e.target.closest('[data-early-add]')) return;
    var wrap = document.createElement('div');
    wrap.innerHTML = tpl.innerHTML.replace(/__I__/g, String(next++));
    var row = wrap.firstElementChild;
    var last = rows.lastElementChild;
    var prev = last ? last.querySelector('[data-early-f]') : null;
    if (prev && prev.value) row.querySelector('[data-early-f]').value = prev.value;
    rows.appendChild(row);
    sync(row);
    var c = row.querySelector('[data-early-c]');
    if (c) c.focus();
  });
})();

// Departures of the registration period (admin/competition.php, bk_adm_session_rules):
//  - quick entry: each block of the first row (filled from the first departure by the server) goes
//    to every departure; an emptied date is not applied;
//  - a state "if session N is full" shows its note above the list and greys the opening date, "locked"
//    greys the four dates: they do not count for now, and stay editable;
//  - "waiting list for every registration" ticked greys and unticks "automatic validation after";
//    unticked, it ticks it again (the default; the organiser unticks it to validate by hand);
//  - the order of the dates is checked before sending (opening < closing <= change limit <=
//    cancel limit < start; an empty date is its default: the departure's limit), with the same
//    messages as the server, which checks again.
(function () {
  var form = document.getElementById('bk-cfg');
  var table = form && form.querySelector('.bk-sesrules');
  if (!table) return;
  var rows = Array.prototype.slice.call(table.querySelectorAll('[data-ses-row]'));
  var msgs = {};
  try { msgs = JSON.parse(table.getAttribute('data-ses-msg') || '{}'); } catch (e) { msgs = {}; }
  var box = form.querySelector('[data-ses-err]');

  function cell(row, col) { return row.querySelector('[data-ses-col="' + col + '"]'); }
  function src(col) { return table.querySelector('[data-ses-src="' + col + '"]'); }
  // $retick: the waiting-list box has just been unticked by the organiser (not on page load).
  function link(all, auto, retick) {
    if (!all || !auto) return;
    if (all.checked) auto.checked = false;
    else if (retick) auto.checked = true;
    auto.disabled = all.checked;
  }
  function grey(row, retick) { link(cell(row, 'wait_all'), cell(row, 'auto_after'), retick); }
  // "This session will open automatically", above a state "if session N is full" ("2:N"); dates that
  // do not count in the state chosen ("0": locked).
  function auto(row, sel) {
    var note = row.querySelector('[data-ses-auto]'), wait = sel.value.indexOf('2:') === 0;
    if (note) note.hidden = !wait;
    row.classList.toggle('bk-ses-lock', sel.value === '0');
    row.classList.toggle('bk-ses-wait1', wait);
  }
  function changed(el) { el.dispatchEvent(new Event('change', { bubbles: true })); }

  table.addEventListener('change', function (e) {
    if (e.target.matches('[data-ses-src="wait_all"]')) {
      link(e.target, src('auto_after'), true);
      return;
    }
    if (e.target.matches('[data-ses-src="state"]')) { auto(e.target.closest('tr'), e.target); return; }
    var row = e.target.closest('[data-ses-row]');
    if (row && e.target.matches('[data-ses-col="wait_all"]')) grey(row, true);
    if (row && e.target.matches('[data-ses-col="state"]')) auto(row, e.target);
  });
  table.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-ses-apply]');
    if (!btn) return;
    var col = btn.getAttribute('data-ses-apply');
    rows.forEach(function (r) {
      if (col === 'wait') {
        ['wait_all', 'auto_after'].forEach(function (c) {
          var dst = cell(r, c);
          dst.checked = src(c).checked;
          changed(dst);
        });
        grey(r, false);
        return;
      }
      (col === 'dates' ? ['from', 'to', 'mod', 'cancel'] : [col]).forEach(function (c) {
        var s = src(c), dst = cell(r, c);
        if (!s || !dst || (col === 'dates' && s.value === '')) return;
        // "If session N is full" is not offered on session N itself: it keeps its state.
        if (c === 'state' && !Array.prototype.some.call(dst.options, function (o) { return o.value === s.value; })) return;
        dst.value = s.value;
        changed(dst);
      });
    });
  });
  rows.forEach(function (r) { grey(r, false); auto(r, cell(r, 'state')); });
  if (src('state')) auto(src('state').closest('tr'), src('state'));

  function fill(t, v) {
    return String(t || '').replace('%dep%', v.dep || '').replace('%a%', v.a || '').replace('%b%', v.b || '').replace('%what%', v.what || '');
  }
  function show(v) { return v.replace('T', ' '); }
  function check() {
    var errs = [];
    rows.forEach(function (r) {
      var dep = r.getAttribute('data-dep'), lim = r.getAttribute('data-limit') || '', start = r.getAttribute('data-start') || '';
      var v = {};
      ['from', 'to', 'mod', 'cancel'].forEach(function (k) {
        var x = cell(r, k).value || '';
        v[k] = (x === '' && k !== 'from') ? lim : x;
      });
      if (v.from && v.to && v.from >= v.to) errs.push(fill(msgs.open, { dep: dep, a: show(v.from), b: show(v.to) }));
      if (v.to && v.mod && v.to > v.mod) errs.push(fill(msgs.mod, { dep: dep, a: show(v.to), b: show(v.mod) }));
      if (v.mod && v.cancel && v.mod > v.cancel) errs.push(fill(msgs.cancel, { dep: dep, a: show(v.mod), b: show(v.cancel) }));
      for (var i = 0, ks = ['to', 'mod', 'cancel']; i < ks.length; i++) {
        if (start && v[ks[i]] && v[ks[i]] >= start) {
          errs.push(fill(msgs.start, { dep: dep, what: msgs['col_' + ks[i]], b: show(start) }));
          break;
        }
      }
    });
    return errs;
  }
  form.addEventListener('submit', function (e) {
    var lvl = form.querySelector('input[name="level"]:checked');
    if (lvl && lvl.value !== '3') return;
    var errs = check();
    if (box) { box.hidden = !errs.length; box.textContent = errs.join(' '); }
    if (!errs.length) return;
    e.preventDefault();
    if (box && box.scrollIntoView) box.scrollIntoView({ block: 'center' });
  });
})();
