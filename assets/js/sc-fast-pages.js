/**
 * A click on a link shows at once that something happens: a line at the top, and for the menu the next page's
 * name and shape. The page itself follows from the server. And the connection to the server stays open while
 * somebody is working. Nothing is changed here.
 */
(function () {
  'use strict';

  var MENUS = '#side-menu,#setup-menu,#sc-customer-sidebar';
  // These links bring a file, and this page stays.
  var FILES = /\.[a-z0-9]{2,5}$|(?:^|[\/_-])(?:pdf|e?mail|print|csv|zip|backup|download\w*|export\w*|preview\w*|file\w*)(?:[\/_-]|$)/i;
  // The page is still here after this long: it was a file after all, or the server does not answer.
  var GIVE_UP = 12000;
  var link = null, undo = null, timer = 0;

  function back() {
    clearTimeout(timer);
    if (undo) undo();
    undo = null;
  }

  function make(tag, name, inside) {
    var el = document.createElement(tag);
    if (name) el.className = name;
    (inside || []).forEach(function (child) { el.appendChild(child); });
    return el;
  }
  function times(count, what) { return Array.from({ length: count }, what); }
  function bar() { return make('i'); }

  /** The menu shows where it goes. */
  function mark(a) {
    if (a.closest('#sc-customer-sidebar')) {
      var old = document.querySelector('#sc-customer-sidebar [aria-current=page]');
      if (old) old.removeAttribute('aria-current');
      a.setAttribute('aria-current', 'page');
      return function () { a.removeAttribute('aria-current'); if (old) old.setAttribute('aria-current', 'page'); };
    }
    var item = a.closest('li'), was = item.classList.contains('active');
    var others = Array.from(item.closest(MENUS).querySelectorAll('li.active')).filter(function (li) { return !li.contains(item); });
    others.forEach(function (li) { li.classList.remove('active'); });
    item.classList.add('active');
    return function () { if (!was) item.classList.remove('active'); others.forEach(function (li) { li.classList.add('active'); }); };
  }

  /** The next page's name and shape, in place of this page. */
  function shape(a) {
    var place = document.querySelector('#wrapper > .content, #wrapper > #content');
    if (!place) return function () {};
    var text = a.querySelector('.menu-text, span') || a;
    var title = make('h4');
    title.textContent = text.textContent.trim();
    var waiting = make('div', 'sc-page-waiting', [
      title,
      make('div', 'sc-page-waiting-tools', times(3, bar)),
      make('div', 'sc-page-waiting-panel', times(9, function () { return make('div', '', times(5, bar)); }))
    ]);
    waiting.setAttribute('aria-busy', 'true');
    waiting.setAttribute('data-page-waiting', '');
    var top = window.scrollY;
    place.insertBefore(waiting, place.firstChild);
    place.classList.add('sc-waiting');
    window.scrollTo(0, 0);
    return function () { waiting.remove(); place.classList.remove('sc-waiting'); window.scrollTo(0, top); };
  }

  function show(a) {
    back();
    var line = make('div', 'sc-going'), steps = [function () { line.remove(); }];
    document.body.appendChild(line);
    if (a.closest(MENUS)) steps.push(mark(a), shape(a));
    undo = function () { steps.forEach(function (step) { step(); }); };
    timer = setTimeout(back, GIVE_UP);
  }

  // Last of all listeners, so a link that a script takes care of is not meant.
  window.addEventListener('click', function (event) {
    var a = event.target.closest && event.target.closest('a[href]');
    link = null;
    if (!a || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if ((a.target && a.target !== '_self') || a.hasAttribute('download')) return;
    if (a.origin !== location.origin || (!a.closest(MENUS) && FILES.test(a.pathname))) return;
    link = { a: a, at: Date.now() };
  });
  // Only when the page is really left: not for "#", and not when somebody stays because of unsaved work.
  window.addEventListener('beforeunload', function (event) {
    var going = link;
    link = null;
    if (!going || Date.now() - going.at > 1000) return;
    setTimeout(function () { if (!event.defaultPrevented && !event.returnValue) show(going.a); }, 0);
  });
  window.addEventListener('pageshow', function (event) { if (event.persisted) back(); });
  window.addEventListener('keydown', function (event) { if (event.key === 'Escape') back(); });

  /*
   * The hosting closes a connection after five quiet seconds, and a new one costs more than half a second at the
   * next click. So while somebody is here, a file of two letters is fetched whenever nearly four seconds went by
   * without an answer. No PHP runs for it.
   */
  var PING = document.currentScript && new URL('../ping.txt', document.currentScript.src);
  var QUIET = 3800;
  // Nothing moved, typed or touched for this long: the person is reading, or away.
  var AWAY = 60000;
  var answered = 0, there = 0, next = 0;

  function plan(wait) {
    clearTimeout(next);
    next = setTimeout(knock, wait);
  }
  function knock() {
    if (document.hidden || !navigator.onLine || Date.now() - there > AWAY) return;
    var quiet = Date.now() - answered;
    if (quiet < QUIET - 100) return plan(QUIET - quiet);
    answered = Date.now();
    // With the sign-in cookie, like the pages: the browser would open a connection of its own for it otherwise.
    fetch(PING, { cache: 'no-store', credentials: 'same-origin' }).then(function (answer) { return answer.text(); })
      .then(function () { plan(QUIET); }, function () { plan(QUIET * 4); });
  }
  function seen() {
    var now = Date.now();
    if (now - there < 500) return;
    there = now;
    // Back after a break: the connection is opened now, before the first click.
    if (now - answered > QUIET) knock();
  }
  if (PING && PING.origin === location.origin && window.fetch && window.PerformanceObserver && !(navigator.connection && navigator.connection.saveData)) {
    // Every answer counts, whoever asked for it. What came out of the browser's own memory does not.
    new PerformanceObserver(function (list) {
      if (!list.getEntries().some(function (entry) { return entry.transferSize > 0 && entry.name.indexOf(location.origin) === 0; })) return;
      answered = Date.now();
      plan(QUIET);
    }).observe({ type: 'resource' });
    ['pointermove', 'pointerdown', 'keydown', 'touchstart', 'wheel', 'focus'].forEach(function (name) {
      window.addEventListener(name, seen, { passive: true, capture: true });
    });
    document.addEventListener('visibilitychange', seen);
    seen();
  }
}());
