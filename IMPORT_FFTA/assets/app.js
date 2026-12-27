/**
 * Page of the FFTA import: reads the files dropped, puts together those of a same competition, shows
 * what each one will become, then creates the checked ones one after the other.
 *
 * The files stay in the page and are sent again at each step: the server keeps nothing.
 *
 * Two homes: its own page (index.php), with its drop zone, or the import page of the AUTH module, which
 * hands the files over through IFA_PAGE.add (import-panel.php).
 */
(function () {
  'use strict';
  var T = IFA.t, groups = [], busy = 0, next = 1, waiting = [];
  var $ = function (id) { return document.getElementById(id); };

  /** Text with its values: {$a} or {$a[key]}, as in the language files. */
  function text(key, a) {
    var s = T[key] || key;
    if (a === undefined) return s;
    if (typeof a !== 'object') return s.split('{$a}').join(a);
    Object.keys(a).forEach(function (k) { s = s.split('{$a[' + k + ']}').join(a[k]); });
    return s;
  }

  /** Element with its text and attributes. */
  function el(tag, attrs, content) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k in e && k !== 'list') e[k] = attrs[k]; else e.setAttribute(k, attrs[k]);
    });
    [].concat(content === undefined ? [] : content).forEach(function (c) {
      e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
    });
    return e;
  }

  function state(msg, cls) {
    $('ifa-state').hidden = !msg;
    $('ifa-state').className = 'ifa-msg' + (cls ? ' ' + cls : '');
    $('ifa-state').textContent = msg || '';
  }

  function problem(name, msg) {
    $('ifa-errors').appendChild(el('p', { className: 'ifa-msg ifa-bad' }, [el('b', {}, name), ' – ' + msg]));
  }

  /** Request to the endpoint. The answer always has error and msg. */
  function call(what, files, data) {
    var form = new FormData();
    form.append('what', what);
    Object.keys(data || {}).forEach(function (k) { form.append(k, typeof data[k] === 'object' ? JSON.stringify(data[k]) : data[k]); });
    files.forEach(function (f) { form.append('files[]', f, f.name); });
    return fetch(IFA.api, { method: 'POST', body: form, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.text(); })
      .then(function (t) {
        try { return JSON.parse(t); } catch (e) { return { error: 1, msg: T.Failed }; }
      })
      .catch(function () { return { error: 1, msg: T.NetError }; });
  }

  /** Run a job for each item, one after the other. */
  function each(list, job) {
    return list.reduce(function (p, item, i) { return p.then(function () { return job(item, i); }); }, Promise.resolve());
  }

  function lock(on) {
    busy += on ? 1 : -1;
    refresh();
    if (!busy && waiting.length) add(waiting.splice(0));
  }

  function refresh() {
    var n = groups.filter(function (g) { return g.on && g.review && !g.done; }).length;
    $('ifa').setAttribute('aria-busy', busy > 0 ? 'true' : 'false');
    $('ifa-found').hidden = !groups.length;
    $('ifa-create').textContent = text('Create', n);
    $('ifa-create').disabled = busy > 0 || !n;
    if ($('ifa-files')) $('ifa-files').disabled = busy > 0;
    if ($('ifa-search')) {
      $('ifa-search').hidden = !groups.some(function (g) { return g.review && !g.done && !g.review.calendar && !g.review.choices.length; });
      $('ifa-search').disabled = busy > 0;
    }
    groups.forEach(function (g) {
      if (!g.box) return;
      g.box.checked = !!g.on;
      g.box.disabled = busy > 0 || !g.review || !!g.done;
    });
  }

  /* ---- Files ---------------------------------------------------------------------------- */

  function add(list) {
    var files = [].slice.call(list), packs = [], size = 0, touched = [];
    // Dropped on the page while the former ones are read: their turn comes (lock).
    if (busy) { waiting = waiting.concat(files); return; }
    $('ifa-errors').textContent = '';
    if (!files.length) return;
    files.forEach(function (f) {
      if (f.size > IFA.max) { problem(f.name, T.TooBig); return; }
      if (!packs.length || packs[packs.length - 1].length >= 8 || size + f.size > IFA.max) { packs.push([]); size = 0; }
      packs[packs.length - 1].push(f);
      size += f.size;
    });
    lock(true);
    each(packs, function (pack) {
      state(text('Reading', files.length));
      return call('read', pack).then(function (r) {
        if (r.error) { problem(pack.map(function (f) { return f.name; }).join(', '), r.msg); return; }
        r.files.forEach(function (x, i) {
          if (x.error) { problem(pack[i].name, x.error); return; }
          x.found.forEach(function (c, n) {
            var g = attach({ file: pack[i], part: n, c: c });
            if (g && touched.indexOf(g) < 0) touched.push(g);
          });
        });
      });
    }).then(function () { return preview(touched); }).then(function () {
      state('');
      lock(false);
    });
  }

  /**
   * Put a competition of a file with the others: a same competition may come in two TXT, one for
   * the para archers, and a backup.
   */
  function attach(item) {
    var c = item.c, slot = c.kind === 'zip' ? 'zip' : (c.para ? 'para' : 'txt'), twin = null, found;
    var near = groups.filter(function (g) { return !g.done && g.date === c.date && g.disc === c.disc; });
    if (groups.some(function (g) { return g.parts.some(function (p) { return p.c.sig === c.sig && p.c.kind === c.kind; }); })) {
      problem(item.file.name, T.Duplicate);
      return null;
    }
    found = near.filter(function (g) { return g.org === c.org; });
    // The organiser's number is in the name of a TXT: lost when the file was renamed.
    if (!found.length && near.length === 1 && (!c.org || !near[0].org)) found = near;
    if (found.length) {
      if (!found[0].slots[slot]) {
        found[0].slots[slot] = true;
        found[0].org = found[0].org || c.org;
        found[0].parts.push(item);
        return found[0];
      }
      twin = found[0];
    }
    var g = { id: next++, date: c.date, disc: c.disc, org: c.org, parts: [item], slots: {}, on: !twin, twin: !!twin };
    g.slots[slot] = true;
    groups.push(g);
    return g;
  }

  /** Files of a competition, and where it stands in each. */
  function payload(g) {
    var files = [];
    var parts = g.parts.map(function (p) {
      var i = files.indexOf(p.file);
      if (i < 0) i = files.push(p.file) - 1;
      return [i, p.part];
    });
    return { files: files, parts: parts };
  }

  function preview(list) {
    return each(list, function (g, i) {
      var p = payload(g);
      var taken = groups.filter(function (o) { return o !== g && o.review; }).map(function (o) { return o.review.code; });
      state(text('Checking', { n: i + 1, t: list.length }));
      return call('preview', p.files, { parts: p.parts, taken: taken }).then(function (r) {
        if (r.error) {
          problem(p.files.map(function (f) { return f.name; }).join(', '), r.msg);
          drop(g);
          return;
        }
        // What the user typed before a second reading of the files is kept.
        ['name', 'code', 'to'].forEach(function (k) { if (g.typed && g.typed[k] !== undefined) r.review[k] = g.typed[k]; });
        g.review = r.review;
        if (r.review.twins.length) g.on = false;
        draw(g);
      });
    });
  }

  function drop(g) {
    groups = groups.filter(function (o) { return o !== g; });
    if (g.row) g.row.remove();
    refresh();
  }

  /* ---- Table ----------------------------------------------------------------------------- */

  function day(iso) { return iso.split('-').reverse().join('/'); }

  function field(g, key, attrs) {
    var input = el('input', Object.assign({ type: 'text', value: g.review[key], 'data-key': key }, attrs));
    input.addEventListener('input', function () {
      g.typed = g.typed || {};
      g.typed[key] = g.review[key] = input.value;
    });
    return input;
  }

  /** Several events of the calendar fit: the code and the name follow the one chosen. */
  function choice(g) {
    var r = g.review, list = el('select', { className: 'ifa-choice', 'aria-label': T.Choose }, [el('option', { value: '' }, T.Choose)]
      .concat(r.choices.map(function (c) { return el('option', { value: c[0] }, c[0] + ' – ' + c[1]); })));
    var first = { code: r.code, name: r.name, to: r.to };
    list.value = r.choices.some(function (c) { return c[0] === r.code; }) ? r.code : '';
    list.addEventListener('change', function () {
      var c = r.choices.filter(function (x) { return x[0] === list.value; })[0];
      var set = c ? { code: c[0], name: c[1], to: c[2] > r.from ? c[2] : r.from } : first;
      g.typed = g.typed || {};
      Object.keys(set).forEach(function (k) {
        g.typed[k] = r[k] = set[k];
        g.row.querySelector('[data-key=' + k + ']').value = set[k];
      });
    });
    return list;
  }

  function draw(g) {
    var r = g.review, body = el('tbody'), names = payload(g).files.map(function (f) { return f.name; }).join(' + ');
    var notes = r.notes.slice(), facts = [text('Archers', r.archers)];
    if (r.sessions > 1) facts.push(text('Sessions', r.sessions));
    if (r.extra) facts.push(text('Extra', r.extra));
    if (r.matches) facts.push(text('Matches', r.matches));
    if (g.twin) notes.unshift(T.SameEvent);
    r.twins.forEach(function (t) { notes.unshift(text(t[2] ? 'Twin' : 'TwinSame', { code: t[0], name: t[1] })); });

    g.box = el('input', { type: 'checkbox', checked: !!g.on, 'aria-label': r.name });
    g.box.addEventListener('change', function () { g.on = g.box.checked; refresh(); });
    g.cell = el('td', { className: 'ifa-nowrap' }, el('button', { type: 'button', onclick: function () { if (!busy) drop(g); } }, T.Remove));
    body.appendChild(el('tr', {}, [
      el('td', { className: 'ifa-mid-cell' }, g.box),
      el('td', { className: 'ifa-nowrap' }, [day(r.from), ' – ', field(g, 'to', { type: 'date', min: r.from, 'aria-label': r.to })]),
      el('td', {}, [field(g, 'name', { className: 'ifa-name', maxLength: 200 }), el('div', { className: 'ifa-sub' },
        [r.disc, r.venue, r.orgname].filter(Boolean).join(' · '))]),
      el('td', {}, [field(g, 'code', { size: 9, maxLength: 8 }), r.calendar ? el('div', { className: 'ifa-tag' }, T.Calendar) : '', r.choices.length ? choice(g) : '']),
      el('td', {}, [facts.join(' · '), el('div', { className: 'ifa-sub' }, names + (r.soft ? ' (' + r.soft + ')' : ''))]),
      g.cell
    ]));
    if (notes.length) {
      body.appendChild(el('tr', {}, [el('td'), el('td', { colSpan: 5 }, el('ul', { className: 'ifa-notes' }, notes.map(function (n) { return el('li', {}, n); })))]));
    }
    if (g.row) g.row.replaceWith(body); else $('ifa-found').querySelector('table').appendChild(body);
    g.row = body;
    refresh();
  }

  function finish(g, content, cls) {
    g.cell.textContent = '';
    g.cell.appendChild(el('span', { className: cls }, content));
  }

  /* ---- Creation --------------------------------------------------------------------------- */

  function create() {
    var list = groups.filter(function (g) { return g.on && g.review && !g.done; }), ok = 0;
    lock(true);
    each(list, function (g, i) {
      var p = payload(g), r = g.review;
      state(text('Creating', { n: i + 1, t: list.length, name: r.name }));
      finish(g, '…', '');
      return call('import', p.files, { parts: p.parts, code: r.code, name: r.name, to: r.to }).then(function (x) {
        if (x.error) {
          finish(g, x.msg, 'ifa-tag ifa-bad');
          return;
        }
        ok++;
        g.done = true;
        g.on = false;
        [].forEach.call(g.row.querySelectorAll('input'), function (e) { e.disabled = true; });
        finish(g, [T.Done + ' ', el('a', { href: x.open }, T.Open)], 'ifa-tag');
      });
    }).then(function () {
      state(text('Summary', { n: ok, t: list.length }), ok === list.length ? 'ifa-good' : 'ifa-bad');
      lock(false);
    });
  }

  /* ---- Calendar of the federation: only when asked ----------------------------------------- */

  function ask(data, tries) {
    var form = new URLSearchParams(data);
    return fetch(IFA.search + 'ajax-create.php', { method: 'POST', body: form, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (!r.wait || tries >= 4) return r;
        return new Promise(function (go) { setTimeout(go, Math.min(r.wait, 30) * 1000); }).then(function () { return ask(data, tries + 1); });
      })
      .catch(function () { return { ok: false, msg: T.NetError }; });
  }

  function search() {
    var list = groups.filter(function (g) { return g.review && !g.done && !g.review.calendar && !g.review.choices.length; }), days = [], failed = '';
    list.forEach(function (g) { if (days.indexOf(g.date) < 0) days.push(g.date); });
    lock(true);
    state(T.Searching);
    ask({ sfa_action: 'status' }, 0).then(function (r) {
      if (!r.ok || !r.logged) {
        if (r.ok && !r.offline && !r.blocked) {
          $('ifa-errors').textContent = '';
          $('ifa-errors').appendChild(el('p', { className: 'ifa-msg ifa-mid' }, [T.SearchLogin + ' ', el('a', { href: IFA.search + 'create.php', target: '_blank' }, T.Open)]));
        } else {
          failed = r.msg || T.SearchError;
        }
        return null;
      }
      return each(days, function (d) {
        return failed ? null : ask({ sfa_action: 'list', sfa_from: d, sfa_to: d, sfa_disc: 'all' }, 0).then(function (x) {
          if (!x.ok) failed = x.msg || T.SearchError;
        });
      }).then(function () { return preview(list); });
    }).then(function () {
      var n = list.filter(function (g) { return g.review && (g.review.calendar || g.review.choices.length); }).length;
      if (failed) state(failed, 'ifa-bad'); else state(text('SearchDone', { n: n, t: list.length }), n === list.length ? 'ifa-good' : 'ifa-mid');
      lock(false);
    });
  }

  /* ---- Events ------------------------------------------------------------------------------- */

  if ($('ifa-drop')) {
    $('ifa-files').addEventListener('change', function () {
      add(this.files);
      this.value = '';
    });
    ['dragover', 'dragenter'].forEach(function (e) {
      $('ifa-drop').addEventListener(e, function (ev) { ev.preventDefault(); this.classList.add('on'); });
    });
    ['dragleave', 'drop'].forEach(function (e) {
      $('ifa-drop').addEventListener(e, function (ev) { ev.preventDefault(); this.classList.remove('on'); });
    });
    $('ifa-drop').addEventListener('drop', function (ev) { add(ev.dataTransfer.files); });
  }
  $('ifa-all').addEventListener('change', function () {
    var on = this.checked;
    groups.forEach(function (g) { if (!g.done && g.review) g.on = on && !g.twin && !g.review.twins.length; });
    refresh();
  });
  $('ifa-create').addEventListener('click', create);
  if ($('ifa-search')) $('ifa-search').addEventListener('click', search);
  window.IFA_PAGE = { add: add };
})();
