/* Moving a competition (admin/postpone.php). Display only: the server moves by itself whatever is
   missing (lib/postpone.php), so the page also works without this script.
   - A new first day moves every other new date by the same number of days, the ones already
     adjusted by hand included; an opening already past has no data-pp and stays.
   - A departure moved by hand to another day takes its own limits along; another time leaves them.
   - The day of the week next to each date, and the warning of another season (1 September). */
(function () {
  'use strict';
  var root = document.getElementById('bkpp');
  if (!root) return;
  var lang = root.getAttribute('data-lang') || undefined;

  function each(sel, fn) { Array.prototype.forEach.call(root.querySelectorAll(sel), fn); }
  /* Clock time read as UTC: a change of hour between the two dates must not count. */
  function stamp(v) { return v ? Date.parse(v.length === 10 ? v + 'T00:00:00Z' : v.slice(0, 16) + ':00Z') : NaN; }
  function iso(t, type) { return new Date(t).toISOString().slice(0, type === 'date' ? 10 : 16); }
  function move(input, gap) {
    var t = stamp(input.value);
    if (!isNaN(t)) input.value = iso(t + gap, input.type);
  }
  function weekday(v) {
    var t = stamp(v);
    if (isNaN(t)) return '';
    try { return new Date(t).toLocaleDateString(lang, { weekday: 'long', timeZone: 'UTC' }); } catch (e) { return ''; }
  }
  function season(v) { return parseInt(v.slice(0, 4), 10) + (parseInt(v.slice(5, 7), 10) >= 9 ? 1 : 0); }

  var first = root.querySelector('[data-pp="from"]');
  if (!first) { each('[data-pp-day]', function (s) { s.textContent = weekday(s.getAttribute('data-pp-day')); }); return; }
  var start = root.querySelector('[data-pp-day]').getAttribute('data-pp-day');

  function show() {
    each('[data-pp-day]', function (s) { s.textContent = weekday(s.getAttribute('data-pp-day')); });
    each('input[type="date"], input[type="datetime-local"]', function (i) {
      if (i.nextElementSibling) i.nextElementSibling.textContent = weekday(i.value);
    });
    var warn = root.querySelector('[data-pp-season]');
    if (warn && first.value) warn.hidden = season(first.value) === season(start);
  }

  root.addEventListener('change', function (e) {
    var kind = e.target.getAttribute('data-pp');
    var was = stamp((e.target.getAttribute('data-was') || '').replace(' ', 'T'));
    var now = stamp(e.target.value);
    if ((kind === 'from' || kind === 'ses') && !isNaN(was) && !isNaN(now)) {
      var gap = now - was;
      if (kind === 'from') {
        each('[data-pp]', function (i) {
          if (i === first) return;
          move(i, gap);
          if (i.getAttribute('data-pp') === 'ses') i.setAttribute('data-was', i.value);
        });
      } else {
        var o = e.target.name.replace(/\D/g, '');
        gap = Math.floor(now / 864e5) * 864e5 - Math.floor(was / 864e5) * 864e5;
        each('[data-pp="lim"][data-ses="' + o + '"]', function (i) { move(i, gap); });
      }
      e.target.setAttribute('data-was', e.target.value);
    }
    show();
  });
  show();
})();
