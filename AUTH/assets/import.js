/**
 * Import page of AUTH (import.php): tells the files apart by what they hold, shows what each .ianseo
 * would become, imports the ones agreed to, and hands the other files to the modules that read them.
 */
(function () {
  'use strict';
  var T = AUT_IC.t, items = [], busy = 0;
  var $ = function (id) { return document.getElementById(id); };

  /** Text with its values: {$a} or {$a[key]}, as in the language files. */
  function text(key, a) {
    var s = T[key] || key;
    if (a === undefined) return s;
    if (typeof a !== 'object') return s.split('{$a}').join(a);
    Object.keys(a).forEach(function (k) { s = s.split('{$a[' + k + ']}').join(a[k]); });
    return s;
  }

  /** Element with its properties and content (texts are never read as HTML). */
  function el(tag, props, content) {
    var e = document.createElement(tag);
    Object.keys(props || {}).forEach(function (k) { if (k in e) e[k] = props[k]; else e.setAttribute(k, props[k]); });
    [].concat(content === undefined ? [] : content).forEach(function (c) {
      if (c === '' || c === null) return;
      e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
    });
    return e;
  }

  function state(msg, cls) {
    $('ic-state').hidden = !msg;
    $('ic-state').className = 'ic-msg' + (cls ? ' ' + cls : '');
    $('ic-state').textContent = msg || '';
  }

  function problem(name, msg) {
    $('ic-errors').appendChild(el('p', { className: 'ic-msg ic-bad' }, [el('b', {}, name), ' – ' + msg]));
  }

  function lock(on) {
    busy += on ? 1 : -1;
    $('ic-files').disabled = busy > 0;
    items.forEach(function (it) { if (it.button) it.button.disabled = busy > 0 || !ready(it); });
  }

  function call(it, what, data) {
    var form = new FormData();
    form.append('what', what);
    form.append('aut_csrf', AUT_IC.csrf);
    Object.keys(data || {}).forEach(function (k) { form.append(k, data[k]); });
    form.append('file', it.file, it.file.name);
    return fetch(AUT_IC.api, { method: 'POST', body: form, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (t) { try { return JSON.parse(t); } catch (e) { return { error: 1, msg: T.IcFailed }; } })
      .catch(function () { return { error: 1, msg: T.IcNetError }; });
  }

  /** ianseo, zip or txt, from the first bytes: the name of a file says nothing sure. */
  function kind(file) {
    return file.slice(0, 4).arrayBuffer().then(function (b) {
      var x = new Uint8Array(b);
      if (x[0] === 0x78) return 'ianseo';
      return x[0] === 0x50 && x[1] === 0x4b ? 'zip' : 'txt';
    });
  }

  function each(list, job) {
    return list.reduce(function (p, x) { return p.then(function () { return job(x); }); }, Promise.resolve());
  }

  function add(list) {
    var files = [].slice.call(list), other = {};
    $('ic-errors').textContent = '';
    if (!files.length || busy) return;
    lock(true);
    each(files, function (f) {
      if (f.size > AUT_IC.max) { problem(f.name, T.IcTooBig); return null; }
      return kind(f).then(function (k) {
        if (k !== 'ianseo') {
          var p = AUT_IC.panels.filter(function (x) { return x.kinds.indexOf(k) >= 0; })[0];
          if (!p) { problem(f.name, T.IcNoReader); return null; }
          (other[p.feed] = other[p.feed] || []).push(f);
          return null;
        }
        state(text('IcReading', f.name));
        var it = { file: f };
        return look(it, '').then(function (ok) { if (ok) { items.push(it); draw(it); } });
      });
    }).then(function () {
      state('');
      lock(false);
      Object.keys(other).forEach(function (name) {
        var feed = name.split('.').reduce(function (o, k) { return o && o[k]; }, window);
        if (typeof feed === 'function') feed(other[name]);
      });
    });
  }

  /** Reads the file, under the code asked for. */
  function look(it, code) {
    return call(it, 'read', { code: code }).then(function (r) {
      if (r.error) { problem(it.file.name, r.msg); return false; }
      it.r = r;
      return true;
    });
  }

  function ready(it) {
    return !it.done && it.r.state !== 'no';
  }

  function day(iso) { return iso.split('-').reverse().join('/'); }

  function when(x) { return x.from === x.to ? day(x.from) : day(x.from) + ' – ' + day(x.to); }

  function draw(it) {
    var r = it.r, f = r.facts, body = el('tbody'), notes = [], facts = [text('IcArchers', f.archers)];
    if (f.scored) facts.push(text('IcScored', f.scored));
    if (f.photos) facts.push(text('IcPhotos', f.photos));
    facts.push(f.auth ? text('IcAuthHas', f.auth) : T.IcAuthNone);
    if (f.convert) notes.push(T.IcConvert);
    if (r.cleaned) notes.push(T.IcCleaned);

    var code = el('input', { type: 'text', className: 'ic-code', value: r.code, maxLength: 20, 'aria-label': T.IcColCode });
    code.addEventListener('change', function () {
      if (busy || code.value.trim() === r.code) return;
      lock(true);
      look(it, code.value.trim()).then(function () { draw(it); lock(false); });
    });
    var left = [el('div', {}, el('b', {}, f.name)), el('div', { className: 'ic-sub' }, [when(f), f.where, f.org].filter(Boolean).join(' · ')),
      el('div', {}, facts.join(' · ')), el('div', { className: 'ic-sub' }, it.file.name)];
    notes.forEach(function (n) { left.push(el('div', { className: 'ic-sub' }, n)); });

    var right = [el('div', {}, [T.IcColCode + ' ', code])];
    if (r.state === 'no') right.push(el('p', { className: 'ic-msg ' + (r.view ? 'ic-mid' : 'ic-bad') }, r.why));
    if (r.view) right.push(el('button', { type: 'button', onclick: function () { turn(r.view); } }, text('IcSwitch', r.view.label)));
    if (r.state === 'new') right.push(el('p', {}, T.IcNew));
    if (r.state === 'replace') {
      var n = r.now, same = n.name === f.name && n.from === f.from;
      right.push(el('p', { className: 'ic-msg ic-mid' }, [el('b', {}, T.IcReplace), ' ' + n.name + ' (' + when(n) + ') · ' + text('IcArchers', n.archers)
        + (n.scored ? ' · ' + text('IcScored', n.scored) : '') + (same ? '' : ' — ' + T.IcSame)]));
    }
    if (f.auth) {
      it.auth = el('input', { type: 'checkbox', checked: true });
      right.push(el('label', { className: 'ic-check' }, [it.auth, ' ' + T.IcAuthTake]));
      if (r.now && (r.now.regs || r.now.pays)) right.push(el('p', { className: 'ic-msg ic-mid' }, text('IcAuthNow', r.now)));
    } else if (r.now && (r.now.regs || r.now.pays)) {
      right.push(el('p', {}, text('IcAuthKept', r.now)));
    }
    // Over a competition of the server, the button says so: pressing it is the agreement.
    it.button = el('button', { type: 'button', disabled: busy > 0 || !ready(it) }, r.state === 'replace' ? T.IcReplaceOk : T.IcImport);
    it.button.addEventListener('click', function () { run(it); });
    it.cell = el('td', { className: 'ic-act' }, [it.button, ' ', el('button', { type: 'button', onclick: function () { if (!busy) drop(it); } }, T.IcRemove)]);
    body.appendChild(el('tr', {}, [el('td', {}, left), el('td', {}, right), it.cell]));
    var table = el('table', { className: 'Tabella' }, body);
    if (it.table) it.table.replaceWith(table); else $('ic-list').appendChild(table);
    it.table = table;
  }

  /** Switches to another view of the account, then asks again about every file still to import. */
  function turn(view) {
    if (busy) return;
    lock(true);
    var form = new FormData();
    form.append('view', view.i);
    form.append('aut_csrf', AUT_IC.csrf);
    // The answer is a redirection to the home page: not followed, the files stay in this page.
    fetch(AUT_IC.view, { method: 'POST', body: form, credentials: 'same-origin', redirect: 'manual' })
      .catch(function () { return null; })
      .then(function () {
        return each(items.filter(function (it) { return !it.done; }), function (it) {
          return look(it, it.r.code).then(function () { draw(it); });
        });
      })
      .then(function () {
        lock(false);
        // Still offered the same view: the switch did not take place (sign-in ended, network).
        if (items.some(function (it) { return !it.done && it.r.view && it.r.view.i === view.i; })) {
          state(T.IcNetError, 'ic-bad');
          return;
        }
        state(text('IcSwitched', view.label));
        var bar = document.querySelector('#aut-bar select[name=view]');
        if (bar) { bar.selectedIndex = view.i; bar.dataset.cur = view.i; }
      });
  }

  function drop(it) {
    items = items.filter(function (x) { return x !== it; });
    it.table.remove();
  }

  function run(it) {
    if (busy || !ready(it)) return;
    lock(true);
    state(text('IcImporting', it.r.facts.name));
    call(it, 'import', { code: it.r.code, auth: it.auth && it.auth.checked ? 1 : 0, replace: it.r.state === 'replace' ? 1 : 0 }).then(function (r) {
      state('');
      if (r.error === 2) {
        problem(it.file.name, r.msg);
        return look(it, it.r.code).then(function () { draw(it); });
      }
      if (r.error) { problem(it.file.name, r.msg); return null; }
      it.done = true;
      [].forEach.call(it.table.querySelectorAll('input'), function (x) { x.disabled = true; });
      it.cell.textContent = '';
      it.cell.appendChild(el('span', { className: 'ic-tag' }, T.IcImported));
      it.cell.appendChild(document.createTextNode(' '));
      it.cell.appendChild(el('a', { href: r.open }, T.IcOpen));
      if (r.notes.length) it.table.tBodies[0].appendChild(el('tr', {}, el('td', { colSpan: 3 }, el('ul', {}, r.notes.map(function (n) { return el('li', {}, n); })))));
      return null;
    }).then(function () { lock(false); });
  }

  $('ic-files').addEventListener('change', function () {
    add(this.files);
    this.value = '';
  });
  ['dragover', 'dragenter'].forEach(function (n) {
    $('ic-drop').addEventListener(n, function (ev) { ev.preventDefault(); this.classList.add('on'); });
  });
  ['dragleave', 'drop'].forEach(function (n) {
    $('ic-drop').addEventListener(n, function (ev) { ev.preventDefault(); this.classList.remove('on'); });
  });
  $('ic-drop').addEventListener('drop', function (ev) { add(ev.dataTransfer.files); });
}());
