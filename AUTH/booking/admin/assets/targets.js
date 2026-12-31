/* Registration state (admin/targets.php).
   - Block 1: a summary tab and one tab per departure; block 4: one tab per departure. The tab
     shown, the filters of the registrations and the folding of block 4 are kept for the visit
     (sessionStorage), and again after each action.
   - Actions (forms [data-tp]): sent through AJAX; the answer carries every block of the page,
     rendered by the server as on loading, and the label of the page in the menus (⚠️ / ⌛).
     Without this script, every form is an ordinary one.
   The explanations ("?") are the frame's (AUTH/assets/admin.js, delegated clicks). */
(function () {
  'use strict';
  var root = document.getElementById('bkadm');
  if (!root || !window.BK_TP) return;
  window.BK_TP_JS = true;
  var KEY = 'bk-tp-' + BK_TP.tour + '-';

  function store(k, v) {
    try { sessionStorage.setItem(KEY + k, v); } catch (e) { /* private window */ }
  }
  function read(k) {
    try { return sessionStorage.getItem(KEY + k); } catch (e) { return null; }
  }
  function each(sel, fn, from) { Array.prototype.forEach.call((from || root).querySelectorAll(sel), fn); }

  /* ---- State of the display, applied on loading and after each action ---- */
  function showTab(tab) {
    var box = document.getElementById('bk-tp-assign');
    if (!box) return;
    if (!tab || !box.querySelector('[data-tp-tab="' + tab + '"]')) tab = 'sum';
    each('[data-tp-tab]', function (t) {
      var on = t.getAttribute('data-tp-tab') === tab;
      t.classList.toggle('on', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    }, box);
    each('[data-tp-pane]', function (p) { p.hidden = p.getAttribute('data-tp-pane') !== tab; }, box);
  }
  function showSes(ses) {
    var box = document.getElementById('bk-places');
    if (!box) return;
    var tabs = box.querySelectorAll('.bk-tab[data-ses]');
    if (!tabs.length) return;
    if (!ses || !box.querySelector('.bk-tab[data-ses="' + ses + '"]')) ses = tabs[0].getAttribute('data-ses');
    Array.prototype.forEach.call(tabs, function (t) {
      var on = t.getAttribute('data-ses') === ses;
      t.classList.toggle('on', on);
      t.setAttribute('aria-selected', on ? 'true' : 'false');
    });
    each('.bk-cat-pane', function (p) { p.hidden = p.getAttribute('data-ses') !== ses; }, box);
  }
  var CLS = { ok: 'bk-hide-ok', wait: 'bk-hide-wait', free: 'bk-only-free' };
  function filters() {
    var box = document.getElementById('bk-tp-regs');
    if (!box) return;
    each('[data-tp-filter]', function (c) {
      var k = c.getAttribute('data-tp-filter');
      var kept = read('f-' + k);
      if (kept !== null) c.checked = kept === '1';
      // "ok" and "wait" show rows when ticked; "free" keeps only the free requests.
      box.classList.toggle(CLS[k], k === 'free' ? c.checked : !c.checked);
    }, box);
  }
  /* Block 4 comes empty (costly to compute): filled when opened, and again after an action that
     sent it back empty while it was open. */
  var loading = false;
  function loadPlaces() {
    var box = document.getElementById('bk-places');
    if (!box || !box.open || !box.hasAttribute('data-tp-lazy') || loading) return;
    loading = true;
    var url = location.pathname + '?part=places';
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var old = document.getElementById('bk-places');
        var html = j.blocks && j.blocks['bk-places'];
        if (old && html) {
          old.outerHTML = html;
          var now = document.getElementById('bk-places');
          if (now) now.open = true;
          showSes(read('ses'));
        }
      })
      .catch(function () { say(BK_TP.failed, true); })
      .then(function () { loading = false; });
  }
  function places() {
    var box = document.getElementById('bk-places');
    if (box && read('places') === '1') box.open = true;
    loadPlaces();
  }
  function apply() {
    showTab(read('tab'));
    showSes(read('ses'));
    filters();
    places();
  }

  root.addEventListener('click', function (e) {
    var t = e.target.closest ? e.target.closest('[data-tp-tab]') : null;
    if (t) {
      store('tab', t.getAttribute('data-tp-tab'));
      showTab(t.getAttribute('data-tp-tab'));
      return;
    }
    t = e.target.closest ? e.target.closest('#bk-places .bk-tab[data-ses]') : null;
    if (t) {
      store('ses', t.getAttribute('data-ses'));
      showSes(t.getAttribute('data-ses'));
    }
  });
  root.addEventListener('change', function (e) {
    var k = e.target.getAttribute && e.target.getAttribute('data-tp-filter');
    if (!k) return;
    store('f-' + k, e.target.checked ? '1' : '0');
    filters();
  });
  root.addEventListener('toggle', function (e) {
    if (e.target.id !== 'bk-places') return;
    store('places', e.target.open ? '1' : '0');
    loadPlaces();
  }, true);

  /* ---- Messages, floating like the frame's ---- */
  function say(text, bad) {
    var box = document.getElementById('bk-tp-msg');
    if (!box || !text) return;
    var m = document.createElement('div');
    m.className = 'sa-msg ' + (bad ? 'sa-err' : 'sa-ok') + ' sa-toast';
    m.textContent = text;
    box.appendChild(m);
    setTimeout(function () { m.remove(); }, bad ? 10000 : 6000);
  }

  /* ---- Label of the page in the module's menu and in the navigation of the frame ---- */
  function label(text) {
    Array.prototype.forEach.call(document.querySelectorAll('a[href*="booking/admin/targets.php"]'), function (a) {
      if (a.children.length === 0 && a.textContent.indexOf(BK_TP.base) === 0) a.textContent = text;
    });
  }

  /* ---- Question of the server before a removal (someone who paid): its form is one of the page's ---- */
  function question(html) {
    var box = document.createElement('dialog');
    box.className = 'bk-tp-ask';
    box.innerHTML = html;
    box.addEventListener('click', function (e) {
      if (e.target.closest && e.target.closest('[data-tp-close]')) { e.preventDefault(); box.close(); }
    });
    box.addEventListener('close', function () { box.remove(); });
    root.appendChild(box);
    box.showModal();
  }

  /* ---- Actions ---- */
  var busy = false;
  /* Sends an action and puts the blocks of the answer in place; $undo: when nothing came back. */
  function send(data, undo, done) {
    busy = true;
    data.append('ajax', '1');
    root.classList.add('bk-tp-busy');
    fetch(location.href, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.ask) {   // nothing done yet: the server asks something first
          undo();
          question(j.ask);
          return;
        }
        Object.keys(j.blocks || {}).forEach(function (id) {
          var old = document.getElementById(id);
          var html = j.blocks[id];
          if (old && html) {
            old.outerHTML = html;
          } else if (old) {
            old.remove();
          }
        });
        if (j.nav) label(j.nav);
        apply();
        if (done) done();
        say(j.msg, j.error !== 0);
      })
      .catch(function () {
        undo();
        say(BK_TP.failed, true);
      })
      .then(function () {
        busy = false;
        root.classList.remove('bk-tp-busy');
      });
  }
  root.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.hasAttribute || !f.hasAttribute('data-tp')) return;
    e.preventDefault();
    if (busy) return;
    var c = f.getAttribute('data-confirm');
    if (c && !window.confirm(c)) {
      // A box ticked by mistake goes back as it was.
      each('input[type="checkbox"]', function (b) { b.checked = !b.checked; }, f);
      return;
    }
    var data = new FormData(f);
    each('button, input', function (b) { b.disabled = true; }, f);
    var box = f.closest('dialog');
    send(data, function () { each('button, input', function (b) { b.disabled = false; }, f); if (box) box.close(); }, function () { if (box) box.close(); });
  });

  /* ---- Organiser's entries: wishes, duels and team events ---- */
  /* "Same target as" comes with its present choice only: the archers of the departure are added the
     first time it is reached, those of the archer's club first (as in the registration form). */
  function fill(sel) {
    var form = document.getElementById('bk-tp-org');
    if (!form || sel.getAttribute('data-full')) return;
    sel.setAttribute('data-full', '1');
    var list = JSON.parse(form.getAttribute('data-mates') || '{}')[sel.getAttribute('data-ses')] || [];
    var me = parseInt(sel.getAttribute('data-enid'), 10);
    var kept = sel.value;
    var club = sel.getAttribute('data-club');
    var seen = {};
    [true, false].forEach(function (mate) {
      list.forEach(function (m) {
        if (m[3] === me || seen[m[0]] || (m[2] === club) !== mate) return;
        seen[m[0]] = true;
        if (m[0] === kept) return;
        var o = document.createElement('option');
        o.value = m[0];
        o.textContent = mate ? m[1] : m[1] + ' — ' + m[2];
        sel.appendChild(o);
      });
    });
  }
  ['mousedown', 'touchstart', 'focusin'].forEach(function (ev) {
    root.addEventListener(ev, function (e) {
      if (e.target.getAttribute && e.target.getAttribute('data-tp-org') === 'with') fill(e.target);
    }, { passive: true });
  });
  root.addEventListener('change', function (e) {
    var s = e.target;
    var field = s.getAttribute && s.getAttribute('data-tp-org');
    var form = document.getElementById('bk-tp-org');
    if (!field || !form) return;
    var before = Array.prototype.filter.call(s.options, function (o) { return o.defaultSelected; })[0];
    function undo() { s.value = before ? before.value : ''; }
    if (busy) { undo(); return; }
    var data = new FormData(form);
    data.append('enid', s.getAttribute('data-enid'));
    data.append('field', field);
    data.append('value', s.value);
    send(data, undo, function () {
      var now = root.querySelector('[data-tp-org="' + field + '"][data-enid="' + s.getAttribute('data-enid') + '"]');
      if (now) now.focus({ preventScroll: true });
    });
  });

  apply();
})();
