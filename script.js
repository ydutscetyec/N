/**
 * Ang Bantayog front-end behaviour.
 * Theme mode, headline ticker, section sliders, sidebar tabs, nav, back-to-top.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  var STORAGE_KEY = 'angbantayog-theme';
  // Must match the inline boot script in functions.php, which sets the
  // attribute before first paint; a mismatch shows as a flash of the wrong
  // theme on load.
  var DEFAULT_THEME = 'light';

  /* ---------- Light / dark mode ------------------------------------------ */
  function applyTheme(mode) {
    root.setAttribute('data-theme', mode);
    var btn = document.querySelector('#themeToggle');
    if (btn) {
      var dark = mode === 'dark';
      btn.setAttribute('aria-pressed', String(dark));
      btn.setAttribute('title', dark ? 'Lumipat sa light mode' : 'Lumipat sa dark mode');
      var knob = btn.querySelector('.theme-toggle__knob');
      if (knob) knob.textContent = dark ? '☾' : '☀';
    }
  }

  function storedTheme() {
    try { return localStorage.getItem(STORAGE_KEY); } catch (e) { return null; }
  }

  function saveTheme(mode) {
    try { localStorage.setItem(STORAGE_KEY, mode); } catch (e) {}
  }

  /* Light is the house style, so a first-time visitor gets light regardless
     of their OS setting. Anyone who picks a mode keeps their choice. */
  applyTheme(storedTheme() || DEFAULT_THEME);

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('#themeToggle');
    if (!btn) return;
    var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    applyTheme(next);
    saveTheme(next);
  });

  document.addEventListener('DOMContentLoaded', function () {
    applyTheme(root.getAttribute('data-theme') || DEFAULT_THEME);

    /* ---------- Ticker: duplicate items so the loop has no gap ----------- */
    var track = document.querySelector('#daglianTrack');
    if (track && track.children.length) {
      var clone = track.cloneNode(true);
      while (clone.firstElementChild) track.appendChild(clone.firstElementChild);
    }

    /* Sliders now live in one shared implementation near the end of this
       file, so the lead, isports and column sliders all behave the same. */

    /* ---------- Sidebar tabs --------------------------------------------- */
    var tabs = document.querySelector('#sideTabs');
    if (tabs) {
      tabs.querySelectorAll('.tabs__btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          tabs.querySelectorAll('.tabs__btn').forEach(function (b) {
            var on = b === btn;
            b.classList.toggle('is-active', on);
            b.setAttribute('aria-selected', String(on));
          });
          tabs.querySelectorAll('.tabs__panel').forEach(function (panel) {
            var on = panel.id === btn.getAttribute('aria-controls');
            panel.classList.toggle('is-active', on);
            panel.hidden = !on;
          });
        });
      });
    }

    /* ---------- Nav + search --------------------------------------------- */
    var navToggle = document.querySelector('#navToggle');
    var mainMenu = document.querySelector('#mainMenu');
    if (navToggle && mainMenu) {
      navToggle.addEventListener('click', function () {
        var open = mainMenu.classList.toggle('open');
        navToggle.setAttribute('aria-expanded', String(open));
      });
    }

    /* ---------- Search panel ---------------------------------------------- */
    var searchToggle = document.querySelector('#searchToggle');
    var searchPanel = document.querySelector('#searchPanel');

    if (searchToggle && searchPanel) {
      var setSearch = function (open) {
        searchPanel.hidden = !open;
        searchToggle.setAttribute('aria-expanded', String(open));
        if (open) {
          var field = searchPanel.querySelector('input[type="search"]');
          if (field) field.focus();
        }
      };

      searchToggle.addEventListener('click', function (e) {
        e.stopPropagation();
        setSearch(searchPanel.hidden);
      });

      /* Clicks inside the panel are for using it, not dismissing it. */
      searchPanel.addEventListener('click', function (e) {
        e.stopPropagation();
      });

      /* Anywhere else on the page closes it. */
      document.addEventListener('click', function () {
        if (!searchPanel.hidden) setSearch(false);
      });

      /* Escape closes it and hands focus back to the button, so keyboard
         users are not dropped at the top of the document. */
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !searchPanel.hidden) {
          setSearch(false);
          searchToggle.focus();
        }
      });
    }

    /* ---------- Back to top ---------------------------------------------- */
    var backToTop = document.querySelector('#backToTop');
    if (backToTop) {
      window.addEventListener('scroll', function () {
        backToTop.classList.toggle('visible', window.scrollY > 500);
      }, { passive: true });
      backToTop.addEventListener('click', function () {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    }
  });
})();

/* -------------------------------------------------------------------------
   Scroll reveal
   -------------------------------------------------------------------------
   Rewritten. The previous version had three faults that together made
   scrolling feel broken:

   1. The observer removed .is-visible again whenever an element left the
      viewport, so all 126 of them re-animated every time they crossed an
      edge. Scrolling up and down made the page flicker continuously.
   2. threshold 0.15 is unreachable for any element taller than about 6.7
      viewports -- its intersection ratio maxes out at viewport/height. A
      long article could therefore never reveal and would stay invisible
      for good.
   3. The hidden state carried visibility:hidden !important unconditionally,
      so a JS error or a blocked script left a blank page.

   Now: a zero threshold so height cannot matter, generous margins so an
   element near an edge cannot flip state repeatedly, a narrower element
   list so nothing animates twice, and the hidden state scoped to
   .js-reveal, which only exists once this code has run. ------------------ */
document.addEventListener("DOMContentLoaded", function () {

    // Deliberately narrower than before. SECTION.container, 'main article',
    // '.post' and 'main p' wrapped elements that were already being revealed
    // in their own right, so a section faded in while its children faded in
    // separately, at different speeds.
    var elementsToReveal = Array.prototype.filter.call(
        document.querySelectorAll(
            // :not(.slide) -- slides are display:none until active and have
            // their own fade-in, so letting the reveal observer hold them at
            // opacity 0 would blank the hero each time the slider advances.
            'article.hero-card:not(.slide), article.pick-card, article.card, article.list-item, ' +
            'article.kolum-card, article.lente-card, article.opinion-lead, article.side-item, ' +
            'main h2, main h3, .article-content p, .entry-content p'
        ),
        function (el) {
            // Cards inside a column slider are moved off to the side by a
            // transform, so the observer reads them as out of view and would
            // hold them at opacity 0 -- the card would slide in blank.
            return !el.closest || !el.closest('[data-kolum-slider]');
        }
    );

    // No observer support, or nothing to animate: leave the page alone
    // entirely. .js-reveal is never added, so nothing is ever hidden.
    if (!('IntersectionObserver' in window) || !elementsToReveal.length) {
        return;
    }

    document.documentElement.classList.add('js-reveal');

    elementsToReveal.forEach(function (el) {
        var tag = el.tagName;
        el.classList.add(tag === 'P' || tag.charAt(0) === 'H' ? 'reveal-text' : 'reveal-up');
    });

    // Two-way: elements fade in on entry and back out on exit, so the effect
    // reads the same scrolling up as scrolling down. The original did this
    // too, but flickered -- that came from threshold 0.15 plus nested
    // wrappers, both fixed above, and from margins so tight that an element
    // sitting near an edge toggled repeatedly.
    //
    // The margins below are deliberately asymmetric and generous: an element
    // only fades out once it is well past an edge, which gives the hysteresis
    // that stops it flipping state while it hovers around the boundary.
    var revealObserver = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            entry.target.classList.toggle('is-visible', entry.isIntersecting);
        });
    }, {
        root: null,
        rootMargin: '-6% 0px -10% 0px',
        // Zero, not 0.15: an element's intersection ratio maxes out at
        // viewport / height, so 0.15 was unreachable for anything taller than
        // about 6.7 viewports and left long articles permanently hidden.
        threshold: 0
    });

    elementsToReveal.forEach(function (el) {
        revealObserver.observe(el);
    });
});
/* -------------------------------------------------------------------------
   Nav panel images
   -------------------------------------------------------------------------
   The hover panels are in the DOM on every page, so eager <img> tags would
   mean fifteen extra files on every page load for a menu most readers never
   open. Their URLs are parked in data-nav-src and swapped in on first hover.
   An idle pass after load covers readers who never hover and touch devices,
   without competing with anything that matters. -------------------------- */
(function () {
  'use strict';

  function fill(scope) {
    var imgs = scope.querySelectorAll('img[data-nav-src]');
    for (var i = 0; i < imgs.length; i++) {
      imgs[i].src = imgs[i].getAttribute('data-nav-src');
      imgs[i].removeAttribute('data-nav-src');
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    var items = document.querySelectorAll('.nav__menu > li.menu-item-has-children');

    Array.prototype.forEach.call(items, function (li) {
      var load = function () {
        fill(li);
        li.removeEventListener('pointerenter', load);
        li.removeEventListener('focusin', load);
      };
      li.addEventListener('pointerenter', load);
      li.addEventListener('focusin', load);
    });

    /* Sub-section switching: hovering Editoryal or Kolum swaps the stories
       beside it, so only one set shows at a time. Pointer and focus both
       drive it, so it works for keyboard users too. The server marks the
       initial pane -- the sub-section being read, or the first. */
    document.querySelectorAll('.nav-panel--split').forEach(function (panel) {
      var groups = panel.querySelectorAll('.nav-group[data-pane]');
      var panes  = panel.querySelectorAll('.nav-pane[data-pane]');
      if (groups.length < 2) { return; }

      function show(key) {
        for (var i = 0; i < groups.length; i++) {
          groups[i].classList.toggle('is-active', groups[i].getAttribute('data-pane') === key);
        }
        for (var j = 0; j < panes.length; j++) {
          panes[j].classList.toggle('is-active', panes[j].getAttribute('data-pane') === key);
        }
      }

      Array.prototype.forEach.call(groups, function (group) {
        var key = group.getAttribute('data-pane');
        group.addEventListener('pointerenter', function () { show(key); });
        group.addEventListener('focusin', function () { show(key); });
      });
    });

    window.addEventListener('load', function () {
      var idle = function () { fill(document); };
      if ('requestIdleCallback' in window) {
        requestIdleCallback(idle, { timeout: 4000 });
      } else {
        setTimeout(idle, 1500);
      }
    });
  });
})();

/* -------------------------------------------------------------------------
   Live clock on the weather banner
   -------------------------------------------------------------------------
   The server renders the date once, which then sits frozen for however long
   the weather cache lives. This replaces it with a ticking clock so the
   banner shows the reader's actual moment.

   Pinned to Asia/Manila rather than the device clock: it is the paper's
   local time, and a reader abroad should see the time where the news is,
   not their own. Day and month names are written out here rather than left
   to Intl, so they match the Filipino the rest of the banner uses whatever
   locale data the browser ships. ----------------------------------------- */
(function () {
  'use strict';

  var DAYS   = ['Linggo', 'Lunes', 'Martes', 'Miyerkules', 'Huwebes', 'Biyernes', 'Sabado'];
  var MONTHS = ['Enero', 'Pebrero', 'Marso', 'Abril', 'Mayo', 'Hunyo',
                'Hulyo', 'Agosto', 'Setyembre', 'Oktubre', 'Nobyembre', 'Disyembre'];

  document.addEventListener('DOMContentLoaded', function () {
    if (!document.querySelector('[data-wx-clock]')) { return; }

    var formatter;
    try {
      formatter = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Asia/Manila',
        weekday: 'short', year: 'numeric', month: 'numeric', day: 'numeric',
        hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: false
      });
    } catch (e) {
      return; // no Intl, or the zone is unknown: leave the server's text alone
    }

    var WEEKDAYS = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };

    function tick() {
      var parts = {};
      formatter.formatToParts(new Date()).forEach(function (part) {
        parts[part.type] = part.value;
      });

      var dayIndex = WEEKDAYS[(parts.weekday || '').slice(0, 3)];
      var hour24   = parseInt(parts.hour, 10);
      var suffix   = hour24 >= 12 ? 'PM' : 'AM';
      var hour12   = hour24 % 12;
      if (hour12 === 0) { hour12 = 12; }

      var text = (dayIndex === undefined ? '' : DAYS[dayIndex] + ', ')
        + parseInt(parts.day, 10) + ' '
        + MONTHS[parseInt(parts.month, 10) - 1] + ' '
        + parts.year + ' · '
        + hour12 + ':' + parts.minute + ':' + parts.second + ' ' + suffix;

      // Re-queried every tick on purpose: the weather banner swaps itself
      // out when it refreshes, so a list captured once would point at
      // detached nodes and the clock would silently freeze.
      var targets = document.querySelectorAll('[data-wx-clock]');
      for (var i = 0; i < targets.length; i++) {
        targets[i].textContent = text;
      }
    }

    tick();
    var timer = setInterval(tick, 1000);

    // No point running a clock nobody is looking at.
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        clearInterval(timer);
      } else {
        tick();
        timer = setInterval(tick, 1000);
      }
    });
  });
})();

/* -------------------------------------------------------------------------
   Weather banner self-refresh
   -------------------------------------------------------------------------
   Open-Meteo publishes its current reading on a 15 minute interval, so the
   freshest figure that exists is always a quarter hour mark. Reloading the
   page was the only way to pick up a new one; now the banner replaces
   itself, so a tab left open keeps showing the latest reading.

   The endpoint reads through the same transient as the page render, so a
   poll costs a cache read rather than an outbound request. Polling pauses
   while the tab is hidden and catches up when it comes back. ------------- */
(function () {
  'use strict';

  var EVERY = 5 * 60 * 1000;

  document.addEventListener('DOMContentLoaded', function () {
    var banner = document.querySelector('[data-wx-banner]');
    if (!banner || !window.fetch || !window.angBantayogWeatherUrl) { return; }

    var timer = null;
    var busy  = false;

    function refresh() {
      if (busy || document.hidden) { return; }
      busy = true;

      fetch(window.angBantayogWeatherUrl, { credentials: 'same-origin' })
        .then(function (response) {
          if (!response.ok) { throw new Error('bad status'); }
          return response.json();
        })
        .then(function (payload) {
          if (!payload || !payload.html) { return; }

          var holder = document.createElement('div');
          holder.innerHTML = payload.html;
          var fresh = holder.querySelector('[data-wx-banner]');
          var live  = document.querySelector('[data-wx-banner]');

          if (fresh && live && live.parentNode) {
            live.parentNode.replaceChild(fresh, live);
          }
        })
        .catch(function () {
          // Leave the last good banner on screen; try again next interval.
        })
        .then(function () { busy = false; });
    }

    function start() {
      stop();
      timer = setInterval(refresh, EVERY);
    }
    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    start();

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        stop();
      } else {
        refresh(); // catch up on whatever was missed while away
        start();
      }
    });
  });
})();


/* -------------------------------------------------------------------------
   Sliders
   -------------------------------------------------------------------------
   One implementation behind all four: Pangunahing Istorya, Isports, the
   Opinyon and Lathalain columns, and Mga Nakaligtaan.

   Two ways of moving, one set of rules. Most of them show a single panel
   at a time and step a whole panel. Mga Nakaligtaan shows five cards and
   steps by one, so the track carries the cards twice and the slider runs
   one position past the end before snapping silently back to the start,
   which is what makes the loop look endless rather than rewinding.

   Hover pauses every slider except that row. The others are one panel
   filling their box, so a pointer resting on them means the reader is
   looking at that panel. Mga Nakaligtaan is a full-width band near the
   foot of the page: scrolling down to watch it leaves the cursor on it
   by accident, and the row then sits there looking broken. It keeps its
   other pauses -- off-screen, background tab, keyboard focus.

   The lead and isports markup has slides as direct children of .slider,
   so the track is wrapped in here rather than in the template. The CSS
   keeps the old show-and-hide as the pre-script state and only switches
   to the track once .is-track is set, so nothing stacks up if the script
   fails.
   ------------------------------------------------------------------------- */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /**
   * Autoplay with the pause rules every slider shares.
   *
   * Hover and focus are tracked in flags rather than inferred from the
   * events. A dot or arrow click calls start(), and the pointer is by
   * definition already over the slider at that moment -- pointerenter
   * fired long ago and will not fire again -- so without the flags the
   * slider resumed advancing while the reader was still hovering it.
   *
   * Only keyboard focus pauses. A mouse click also fires focusin and
   * leaves that button focused, which would latch the pause for good
   * once the pointer moved away; :focus-visible is false for a plain
   * click and true when the reader tabbed in.
   */
  function autoplay(root, tick, delay, enabled, hoverPauses) {
    var timer = null, pointerIn = false, focusIn = false;
    if (hoverPauses === undefined) { hoverPauses = true; }

    function stop() { if (timer) { clearInterval(timer); timer = null; } }

    function start() {
      if (!enabled || reduceMotion || delay < 1000) { return; }
      if (pointerIn || focusIn || document.hidden) { return; }
      stop();
      timer = setInterval(tick, delay);
    }

    if (hoverPauses) {
      root.addEventListener('pointerenter', function () { pointerIn = true;  stop();  });
      root.addEventListener('pointerleave', function () { pointerIn = false; start(); });
    }
    root.addEventListener('focusin', function () {
      try { focusIn = !! root.querySelector(':focus-visible'); } catch (e) { focusIn = false; }
      if (focusIn) { stop(); }
    });
    root.addEventListener('focusout', function () { focusIn = false; start(); });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { stop(); } else { start(); }
    });

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (e) { if (e.isIntersecting) { start(); } else { stop(); } });
      }, { threshold: 0 }).observe(root);
    } else {
      start();
    }

    return { start: start, stop: stop };
  }

  function markDots(dots, active) {
    for (var d = 0; d < dots.length; d++) {
      dots[d].classList.toggle('is-active', d === active);
    }
  }

  /* Napapanahon / Laganap: show a couple of headlines at a time and rotate
     through the rest, so a short panel still surfaces every article.

     Paged cross-fade rather than a translate like buildStep: these items
     are stacked vertically and their heights vary with how many lines the
     headline wraps to, so sliding by a measured pixel step would drift.
     Pages are absolutely stacked and the wrapper is pinned to the tallest
     of them, which keeps the column from jumping as pages change. */
  function buildSideRotator(panel) {
    var perPage = parseInt(panel.getAttribute('data-side-rotator'), 10) || 2;
    var delay   = parseInt(panel.getAttribute('data-autoplay'), 10) || 0;
    var items   = Array.prototype.slice.call(panel.children).filter(function (el) {
      return el.classList && el.classList.contains('side-item');
    });
    // Nothing to rotate through: leave the markup exactly as the server sent it.
    if (items.length <= perPage) { return; }

    var wrap = document.createElement('div');
    wrap.className = 'side-rot';

    var pages = [];
    for (var i = 0; i < items.length; i += perPage) {
      var page = document.createElement('div');
      page.className = 'side-rot__page';
      items.slice(i, i + perPage).forEach(function (item) { page.appendChild(item); });
      wrap.appendChild(page);
      pages.push(page);
    }

    var nav = document.createElement('div');
    nav.className = 'side-rot__dots';
    var dots = pages.map(function (_, n) {
      var dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'side-rot__dot';
      dot.setAttribute('aria-label', 'Pahina ' + (n + 1) + ' ng ' + pages.length);
      nav.appendChild(dot);
      return dot;
    });

    panel.appendChild(wrap);
    panel.appendChild(nav);

    var index = 0;
    var parkTimer = null;

    function show(n, animate) {
      var previous = index;
      index = (n + pages.length) % pages.length;
      if (previous === index && animate) { return; }

      // A page still on its way out from the last tick: drop it now, or it
      // would sit at the bottom of the window forever.
      clearTimeout(parkTimer);
      pages.forEach(function (page) { page.classList.remove('is-out'); });

      pages.forEach(function (page, p) {
        var on = p === index;
        page.classList.toggle('is-on', on);
        // visibility, not display: a hidden page keeps its layout box so it
        // can still be measured, while dropping out of the tab order.
        page.setAttribute('aria-hidden', on ? 'false' : 'true');
      });

      if (animate && previous !== index) {
        pages[previous].classList.add('is-out');
        // Once it has left, strip the class. The parked state carries no
        // transition, so the page snaps back above the opening instantly
        // and invisibly, ready for its next turn. A timer rather than
        // transitionend: that event does not fire at all if the tab is
        // backgrounded mid-slide, and the page would never be reset.
        parkTimer = setTimeout(function () {
          pages[previous].classList.remove('is-out');
        }, 700);
      }

      markDots(dots, index);
    }

    /* Pin the wrapper to the tallest page. Measured, not guessed: a page
       holding two three-line headlines is far taller than one holding two
       one-liners, and letting the column resize under the reader is worse
       than a little dead space. */
    function sizeWrap() {
      var tallest = 0;
      pages.forEach(function (page) { tallest = Math.max(tallest, page.offsetHeight); });
      if (tallest > 0) { wrap.style.height = tallest + 'px'; }
    }

    var player = autoplay(panel, function () { show(index + 1, true); }, delay, pages.length > 1, true);

    dots.forEach(function (dot, n) {
      dot.addEventListener('click', function () { show(n, true); player.start(); });
    });

    var resizing;
    window.addEventListener('resize', function () {
      clearTimeout(resizing);
      resizing = setTimeout(sizeWrap, 150);
    });

    // First paint with transitions off, so the opening page is simply
    // present instead of sliding in while the reader is still arriving.
    wrap.classList.add('is-instant');
    show(0, false);
    void wrap.offsetHeight;
    wrap.classList.remove('is-instant');

    sizeWrap();
    // Thumbnails usually have no intrinsic size yet at DOMContentLoaded, so
    // the first measurement can be short. Take it again once they land.
    window.addEventListener('load', sizeWrap, { once: true });
  }

  /* One panel at a time: lead, isports, and the Opinyon/Lathalain columns. */
  function buildPanels(root, slides, track, dots, buttons) {
    var delay = parseInt(root.getAttribute('data-autoplay'), 10) || 0;
    var index = Math.max(0, Array.prototype.findIndex.call(slides, function (s) {
      return s.classList.contains('is-active');
    }));
    var player;

    function show(next) {
      index = (next + slides.length) % slides.length;
      track.style.transform = 'translateX(-' + (index * 100) + '%)';
      for (var i = 0; i < slides.length; i++) {
        slides[i].classList.toggle('is-active', i === index);
      }
      markDots(dots, index);
    }

    player = autoplay(root, function () { show(index + 1); }, delay, slides.length > 1);

    Array.prototype.forEach.call(dots, function (dot, position) {
      dot.addEventListener('click', function () { show(position); player.start(); });
    });
    Array.prototype.forEach.call(buttons, function (button) {
      button.addEventListener('click', function () {
        show(index + (button.getAttribute('data-dir') === 'prev' ? -1 : 1));
        player.start(); // a manual move earns a full interval, not the tail of one
      });
    });

    show(index);
  }

  /* Several cards visible, stepping one card: Mga Nakaligtaan. */
  function buildStep(root, track, dots) {
    var delay  = parseInt(root.getAttribute('data-autoplay'), 10) || 0;
    var stops  = dots.length;            // original cards; the rest are clones
    var index  = 0;
    var player;

    // Measured rather than calculated, so the gap and any rounding the
    // grid does are already accounted for.
    function step() {
      var cards = track.children;
      if (cards.length < 2) { return 0; }
      return cards[1].offsetLeft - cards[0].offsetLeft;
    }

    function place(i, instant) {
      if (instant) { track.style.transition = 'none'; }
      track.style.transform = 'translateX(-' + (i * step()) + 'px)';
      if (instant) {
        void track.offsetHeight;        // flush, so the next move animates
        track.style.transition = '';
      }
    }

    function go(i) {
      index = i;
      place(index, false);
      markDots(dots, index % stops);
    }

    function advance() {
      go(index + 1);
      if (index < stops) { return; }

      // Ran one past the last card. The clones mean this looks exactly
      // like the start, so once the animation lands, jump back to it with
      // no transition and the loop reads as endless.
      var guard;
      var settle = function (event) {
        // transitionend bubbles, and the cards carry their own reveal
        // transitions. Without this check a card finishing its fade
        // during the wrap fires this early and the row snaps back
        // mid-slide.
        if (event && (event.target !== track || event.propertyName !== 'transform')) { return; }
        clearTimeout(guard);
        track.removeEventListener('transitionend', settle);
        index = 0;
        place(0, true);
        markDots(dots, 0);
      };
      track.addEventListener('transitionend', settle);

      // If the transition never completes -- interrupted, or the tab was
      // backgrounded mid-slide -- the slider would be stranded one past
      // the end and the next step would scroll into empty space.
      guard = setTimeout(settle, 1200);
    }

    // false: see the note at the top of this file.
    player = autoplay(root, advance, delay, stops > 1, false);

    Array.prototype.forEach.call(dots, function (dot, position) {
      dot.addEventListener('click', function () { go(position); player.start(); });
    });

    // Card width is a fraction of the viewport, so the pixel offset for
    // the current position changes with it.
    var resizing;
    window.addEventListener('resize', function () {
      clearTimeout(resizing);
      resizing = setTimeout(function () { place(index, true); }, 120);
    });

    go(0);
  }

  document.addEventListener('DOMContentLoaded', function () {

    // Lead and Isports: slides sit directly in .slider, so wrap them.
    document.querySelectorAll('[data-slider-track]').forEach(function (root) {
      if (root.querySelectorAll(':scope > .slide').length < 1) { return; }

      var track = document.createElement('div');
      track.className = 'slider__track';
      while (root.firstChild) { track.appendChild(root.firstChild); }
      root.appendChild(track);
      root.classList.add('is-track');

      var name = root.getAttribute('data-slider-track');
      buildPanels(root, track.querySelectorAll('.slide'), track, [],
        document.querySelectorAll('.slider-btn[data-slider="' + name + '"]'));
    });

    // Columns: the track and dots are already in the markup.
    document.querySelectorAll('[data-kolum-slider]').forEach(function (root) {
      var track = root.querySelector('.kolum-slider__track');
      if (!track) { return; }
      buildPanels(root, track.children, track,
        root.querySelectorAll('.kolum-slider__dot'), []);
    });

    // Mga Nakaligtaan.
    document.querySelectorAll('[data-side-rotator]').forEach(buildSideRotator);

    document.querySelectorAll('[data-row-slider]').forEach(function (root) {
      var track = root.querySelector('.row-slider__track');
      if (!track) { return; }
      buildStep(root, track, root.querySelectorAll('.row-slider__dot'));
    });
  });
})();

/* -------------------------------------------------------------------------
   YouTube poster frames
   -------------------------------------------------------------------------
   Two jobs. First, maxresdefault only exists for videos uploaded above
   720p; YouTube answers the rest with a placeholder, so any image that
   fails or comes back at YouTube's 120x90 "no thumbnail" size is swapped
   for hqdefault, which exists for every video.

   Second, the Multimedia poster is a button, not a player. The iframe is
   built on click, so the homepage does not pull in the YouTube player for
   a video most readers never start.
   ------------------------------------------------------------------------- */
(function () {
  'use strict';

  function fallback(img) {
    var alt = img.getAttribute('data-yt-fallback');
    if (!alt || img.src === alt) { return; }
    img.removeAttribute('data-yt-fallback');
    img.src = alt;
  }

  document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('img[data-yt-fallback]').forEach(function (img) {
      img.addEventListener('error', function () { fallback(img); });

      // Two misses to catch. A missing maxresdefault is usually served as
      // a real 120x90 image rather than a 404, so it loads successfully
      // and never fires 'error'. And a thumbnail that did 404 has already
      // failed by the time this listener is attached, so the event is
      // long gone -- that one shows up as complete with no width.
      var check = function () {
        if (!img.naturalWidth || img.naturalWidth <= 120) { fallback(img); }
      };
      // Only check now if there is actually a src to have loaded. Nav panel
      // images hold their URL in data-nav-src and get it swapped in on
      // hover, so at this point they are "complete" with zero width --
      // checking them here would drop them to the fallback immediately and
      // defeat the deferred loading.
      if (img.complete && img.getAttribute('src')) {
        check();
      } else {
        img.addEventListener('load', check);
      }
    });

    document.querySelectorAll('.yt-facade').forEach(function (button) {
      button.addEventListener('click', function () {
        var id = button.getAttribute('data-yt');
        if (!id) { return; }

        var frame = document.createElement('iframe');
        frame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) +
                    '?autoplay=1&rel=0';
        frame.title = button.getAttribute('aria-label') || '';
        frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; ' +
                      'gyroscope; picture-in-picture; web-share';
        frame.allowFullscreen = true;
        frame.setAttribute('frameborder', '0');

        button.replaceWith(frame);
        frame.focus();
      });
    });
  });
})();

/* -------------------------------------------------------------------------
   Floating rail: search
   -------------------------------------------------------------------------
   The rail's search button drives the search box that already lives in the
   nav, rather than opening a second one. The nav is sticky, so the panel is
   on screen wherever the reader has scrolled to.
   ------------------------------------------------------------------------- */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var rail = document.getElementById('fabSearch');
    var nav  = document.getElementById('searchToggle');
    if (!rail || !nav) { return; }

    rail.addEventListener('click', function (event) {
      // script.js closes the panel on any click that reaches document.
      // nav.click() below stops its own synthetic event, but this real one
      // would carry on bubbling and shut the panel again immediately.
      event.stopPropagation();

      var open = nav.getAttribute('aria-expanded') === 'true';
      if (!open) { nav.click(); }

      // Focus the field rather than the button that opened it; the panel is
      // revealed by the click above, so this waits a frame for it to exist.
      requestAnimationFrame(function () {
        var panel = document.getElementById('searchPanel');
        var field = panel && panel.querySelector('input[type="search"], input[type="text"]');
        if (field) { field.focus(); }
      });
    });
  });
})();

/* ============================================================
   COSMIC CORNER
   Reads window.ANGBANTAYOG_COSMIC (assets/cosmic-data.js, enqueued as a
   dependency so it is always present before this runs) and drives the
   sidebar card. No network, no storage beyond one localStorage key for
   the saved signs.
   ============================================================ */
(function () {
  var root = document.querySelector('[data-cosmic]');
  if (!root) { return; }

  var DATA = window.ANGBANTAYOG_COSMIC;
  if (!DATA || !DATA.signs) {
    /* The data file should always be printed first (it is a declared
       dependency of this script), but a load-order slip is silent and
       indistinguishable from a working page, so wait for the rest of the
       document before giving up. If it still is not there the file really
       is missing, and the card is left as an inert picker rather than
       throwing on every click. */
    if (document.readyState !== 'complete') {
      window.addEventListener('load', function () {
        if (window.ANGBANTAYOG_COSMIC && window.ANGBANTAYOG_COSMIC.signs) { boot(); }
        else if (window.console) { console.warn('[Cosmic Corner] readings never loaded; card left inert.'); }
      }, { once: true });
    } else if (window.console) {
      console.warn('[Cosmic Corner] readings never loaded; card left inert.');
    }
    return;
  }

  boot();

  function boot() {
  DATA = window.ANGBANTAYOG_COSMIC;

  var FAV_KEY = 'ab-cosmic-favs';

  var form    = root.querySelector('[data-cosmic-form]');
  var selSign = root.querySelector('[data-cosmic-sign]');
  var selMon  = root.querySelector('[data-cosmic-month]');
  var selYear = root.querySelector('[data-cosmic-year]');
  var result  = root.querySelector('[data-cosmic-result]');
  var msgBox  = root.querySelector('[data-cosmic-msg]');
  var favBtn  = root.querySelector('[data-cosmic-fav]');

  var current = null;   // { sign, monthNum, year }
  var msgTimer = null;

  function byKey(key) {
    for (var i = 0; i < DATA.signs.length; i++) {
      if (DATA.signs[i].key === key) { return DATA.signs[i]; }
    }
    return null;
  }

  function favs() {
    try {
      var raw = window.localStorage.getItem(FAV_KEY);
      var list = raw ? JSON.parse(raw) : [];
      return Object.prototype.toString.call(list) === '[object Array]' ? list : [];
    } catch (e) {
      // Private mode, disabled storage, or corrupt JSON. Favourites are a
      // convenience, so a failure here must not break the reading.
      return [];
    }
  }

  function saveFavs(list) {
    try { window.localStorage.setItem(FAV_KEY, JSON.stringify(list)); }
    catch (e) { /* nothing to do; the card still works without it */ }
  }

  function say(text) {
    if (!msgBox) { return; }
    msgBox.textContent = text;
    msgBox.hidden = false;
    window.clearTimeout(msgTimer);
    msgTimer = window.setTimeout(function () { msgBox.hidden = true; }, 2600);
  }

  /* --- daily cosmic message, keyed to the date so it is the same all day --- */
  (function daily() {
    var box  = root.querySelector('[data-cosmic-daily]');
    var text = root.querySelector('[data-cosmic-daily-text]');
    if (!box || !text || !DATA.daily || !DATA.daily.length) { return; }
    var now = new Date();
    var idx = (now.getDate() + now.getMonth()) % DATA.daily.length;
    text.textContent = DATA.daily[idx];
    box.hidden = false;
  })();

  /* --- open on a saved sign, if there is one --- */
  (function restore() {
    var list = favs();
    if (list.length && selSign) {
      var last = list[list.length - 1];
      if (byKey(last)) { selSign.value = last; }
    }
  })();

  function overallText(sign, monthNum) {
    var mo = DATA.months[monthNum - 1];
    var reading = sign.months[String(monthNum)];
    if (!mo || !reading || !DATA.frames) { return ''; }
    return DATA.frames[reading.f]
      .replace('{setting}', mo.setting)
      .replace('{trait}', sign.trait)
      .replace('{theme}', mo.theme)
      .replace('{push}', mo.push);
  }

  function render(signKey, monthNum, year) {
    var sign = byKey(signKey);
    var reading = sign && sign.months[String(monthNum)];
    if (!reading) { return; }

    current = { sign: sign, monthNum: monthNum, year: year, reading: reading };

    root.querySelector('[data-cosmic-glyph]').textContent = sign.sym;
    root.querySelector('[data-cosmic-name]').textContent = sign.name;
    root.querySelector('[data-cosmic-when]').textContent =
      DATA.months[monthNum - 1].name + ' ' + year + ' · ' + sign.dates;

    // The seven readings. Section order lives in the DOM, so adding or
    // reordering one in cosmic-corner.php needs no change here.
    var secs = root.querySelectorAll('[data-cosmic-sec]');
    for (var i = 0; i < secs.length; i++) {
      var field = secs[i].getAttribute('data-cosmic-sec');
      var p = secs[i].querySelector('[data-cosmic-text]');
      if (p) { p.textContent = field === 'overall' ? overallText(sign, monthNum) : (reading[field] || ''); }
    }

    setColour(reading.color, reading.colorHex);
    root.querySelector('[data-cosmic-number]').textContent = reading.number;
    root.querySelector('[data-cosmic-day]').textContent = reading.day;
    root.querySelector('[data-cosmic-aff]').textContent = reading.aff;

    syncFav();

    result.hidden = false;
    if (form) { form.hidden = true; }

    // Restart the reveal animation on every render, including a re-reveal of
    // the same sign: removing the attribute and forcing a reflow is the only
    // reliable way to replay a CSS animation.
    result.removeAttribute('data-revealing');
    void result.offsetWidth;
    result.setAttribute('data-revealing', '');
  }

  function setColour(name, hex) {
    var swatch = root.querySelector('[data-cosmic-swatch]');
    var label  = root.querySelector('[data-cosmic-color]');
    if (label)  { label.textContent = name; }
    if (swatch) { swatch.style.background = hex; }
  }

  function syncFav() {
    if (!favBtn || !current) { return; }
    var on = favs().indexOf(current.sign.key) !== -1;
    favBtn.setAttribute('aria-pressed', on ? 'true' : 'false');
  }

  function plainText() {
    if (!current) { return ''; }
    var lines = [
      'COSMIC CORNER — ' + current.sign.name + ' ' + current.sign.sym,
      DATA.months[current.monthNum - 1].name + ' ' + current.year,
      ''
    ];
    var secs = root.querySelectorAll('[data-cosmic-sec]');
    for (var i = 0; i < secs.length; i++) {
      var label = secs[i].querySelector('.cosmic__sec-label');
      var p = secs[i].querySelector('[data-cosmic-text]');
      if (label && p && p.textContent) {
        lines.push(label.textContent.toUpperCase() + ': ' + p.textContent);
      }
    }
    lines.push('');
    lines.push('Kulay: ' + current.reading.color +
               ' · Numero: ' + current.reading.number +
               ' · Araw: ' + current.reading.day);
    lines.push('Panata: ' + current.reading.aff);
    lines.push('');
    lines.push('Para sa libangan lamang. — Ang Bantayog');
    return lines.join('\n');
  }

  /* --- controls --- */

  if (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      render(selSign.value, parseInt(selMon.value, 10), parseInt(selYear.value, 10));
    });
  }

  var again = root.querySelector('[data-cosmic-again]');
  if (again) {
    again.addEventListener('click', function () {
      result.hidden = true;
      result.removeAttribute('data-revealing');
      if (form) { form.hidden = false; }
      if (selSign) { selSign.focus(); }
    });
  }

  if (favBtn) {
    favBtn.addEventListener('click', function () {
      if (!current) { return; }
      var list = favs();
      var at = list.indexOf(current.sign.key);
      if (at === -1) {
        list.push(current.sign.key);
        say('Naitabi ang ' + current.sign.name + '.');
      } else {
        list.splice(at, 1);
        say('Inalis ang ' + current.sign.name + '.');
      }
      saveFavs(list);
      syncFav();
    });
  }

  var roll = root.querySelector('[data-cosmic-color-roll]');
  if (roll) {
    roll.addEventListener('click', function () {
      // A random colour drawn from every sign's palette, so it can differ
      // from the month's own without inventing values.
      var pool = [];
      for (var i = 0; i < DATA.signs.length; i++) {
        var ms = DATA.signs[i].months;
        for (var k in ms) {
          if (Object.prototype.hasOwnProperty.call(ms, k)) {
            pool.push([ms[k].color, ms[k].colorHex]);
          }
        }
      }
      if (!pool.length) { return; }
      var pickOne = pool[Math.floor(Math.random() * pool.length)];
      setColour(pickOne[0], pickOne[1]);
      say('Kulay ngayon: ' + pickOne[0]);
    });
  }

  var copyBtn = root.querySelector('[data-cosmic-copy]');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var text = plainText();
      if (!text) { return; }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(
          function () { say('Nakopya na.'); },
          function () { fallbackCopy(text); }
        );
      } else {
        fallbackCopy(text);
      }
    });
  }

  function fallbackCopy(text) {
    // execCommand is deprecated but it is the only thing that works on
    // http://localhost in some browsers, where the async clipboard API is
    // gated behind a secure context.
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.top = '-1000px';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    say(ok ? 'Nakopya na.' : 'Hindi makopya — piliin at kopyahin nang manu-mano.');
  }

  var shareBtn = root.querySelector('[data-cosmic-share]');
  if (shareBtn) {
    shareBtn.addEventListener('click', function () {
      if (!current) { return; }
      var payload = {
        title: 'Cosmic Corner — ' + current.sign.name,
        text: plainText(),
        url: window.location.href
      };
      if (navigator.share) {
        navigator.share(payload)['catch'](function () { /* dismissed */ });
      } else {
        // No Web Share (most desktop browsers): copying is the useful
        // equivalent, and saying so avoids a button that looks broken.
        var text = plainText();
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(
            function () { say('Nakopya — maaari mo nang i-paste.'); },
            function () { fallbackCopy(text); }
          );
        } else {
          fallbackCopy(text);
        }
      }
    });
  }
  }   /* end boot() */
})();

/* ============================================================
   WOVEN SIDE CLOTH
   Loads and starts the gutter ribbons after the page has finished
   loading, so a decoration never competes with the articles.
   ============================================================ */
(function () {
  var wrap = document.querySelector('[data-sidecloth]');
  if (!wrap) { return; }

  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var probe   = document.createElement('video');
  var canPlay = !!(probe.canPlayType && probe.canPlayType('video/webm; codecs="vp8"'));

  // These two never change for the life of the page, so the markup can go.
  if (reduced || !canPlay) {
    if (wrap.parentNode) { wrap.parentNode.removeChild(wrap); }
    return;
  }

  var vids    = Array.prototype.slice.call(wrap.querySelectorAll('.sidecloth__v'));
  var started = false;

  /* Width is NOT grounds for removing anything. Below 1200px the container
     loses its gutters and the stylesheet hides the strip, but the window
     can be widened afterwards -- and the Customizer renders the whole site
     in a 980px iframe. Tearing the markup out on a narrow first paint meant
     the cloth could never come back without a reload. So the width only
     decides whether the videos are playing. */
  function wide() {
    return !window.matchMedia || window.matchMedia('(min-width: 1200px)').matches;
  }

  function play(v) {
    var p = v.play();
    if (p && typeof p.catch === 'function') { p.catch(function () {}); }
  }

  /* Draw one frame small and look for transparent pixels. The file is
     same-origin, so the canvas is readable. Roughly 15% of the frame is
     transparent when the alpha survives; anything under 2% means it did
     not -- some browsers play VP8 but ignore the WebM alpha channel, which
     would paint two black bars down the page. Checked rather than assumed
     from the user agent. */
  function hasAlpha(video) {
    try {
      var c = document.createElement('canvas');
      c.width = 24;
      c.height = 96;
      var ctx = c.getContext('2d');
      if (!ctx) { return true; }
      ctx.clearRect(0, 0, c.width, c.height);
      ctx.drawImage(video, 0, 0, c.width, c.height);
      var d = ctx.getImageData(0, 0, c.width, c.height).data;
      var clear = 0;
      for (var i = 3; i < d.length; i += 4) { if (d[i] < 16) { clear++; } }
      return (clear / (d.length / 4)) > 0.02;
    } catch (e) {
      // Tainted or blocked canvas: assume the browser is fine rather than
      // throwing the decoration away on a security error.
      return true;
    }
  }

  function drop() {
    if (wrap.parentNode) { wrap.parentNode.removeChild(wrap); }
    vids = [];
  }

  function attach(v, src, after) {
    if (!src) { return; }

    v.addEventListener('loadeddata', function () {
      if (!hasAlpha(v)) { drop(); return; }

      var offset = parseFloat(v.getAttribute('data-offset') || '0');
      if (offset > 0 && isFinite(v.duration) && offset < v.duration) {
        // Stagger the two sides so they are not a mirrored pair in lockstep.
        try { v.currentTime = offset; } catch (e) {}
      }
      v.classList.add('is-live');
      if (after) { after(); }
    }, { once: true });

    v.addEventListener('error', function () { drop(); }, { once: true });

    v.muted = true;            // belt and braces; autoplay needs it
    v.src = src;
    v.load();
    play(v);
  }

  function start() {
    if (started || !vids.length) { return; }
    started = true;

    var src = vids[0].getAttribute('data-src');

    /* Fetched once into a blob, then both elements play that blob.

       Pointing two <video> elements at the same URL issues two separate
       requests: the first response has not finished when the second
       starts, so there is nothing to reuse and the page pulls 1.7MB for
       one 863KB file. Waiting for the first to report data does not help
       either -- loadeddata fires on the first frame, long before the
       response completes. A blob is the only way to guarantee one
       download without relying on the server's cache headers. */
    if (window.fetch && window.URL && URL.createObjectURL) {
      fetch(src, { credentials: 'same-origin' })
        .then(function (r) {
          if (!r.ok) { throw new Error('bad status'); }
          return r.blob();
        })
        .then(function (blob) {
          var object = URL.createObjectURL(blob);
          // Not revoked: both videos loop on it for the life of the page.
          vids.forEach(function (v) { attach(v, object); });
        })
        .catch(function () {
          // Network, CORS or memory trouble: fall back to the plain URL.
          // Two requests is worse than one, but no cloth is worse still.
          vids.forEach(function (v) { attach(v, src); });
        });
    } else {
      vids.forEach(function (v) { attach(v, src); });
    }

    // Two video decoders running forever is rude. Stop them whenever the
    // tab is in the background; the browser does not always do this itself.
    document.addEventListener('visibilitychange', sync);
  }

  // Playing only while it is actually on screen and wide enough to be seen.
  function sync() {
    if (!started) { return; }
    var on = wide() && !document.hidden;
    vids.forEach(function (v) { if (on) { play(v); } else { v.pause(); } });
  }

  function consider() {
    if (!wide()) { sync(); return; }
    if (started) { sync(); } else { start(); }
  }

  var resizing;
  window.addEventListener('resize', function () {
    clearTimeout(resizing);
    resizing = setTimeout(consider, 200);
  });

  if (document.readyState === 'complete') { consider(); }
  else { window.addEventListener('load', consider, { once: true }); }
})();

/* ============================================================
   PRESYO NG LANGIS
   Refreshes the crude half in place. The server caches the upstream
   call for 15 minutes, so polling faster than that only re-reads the
   same numbers; 5 minutes keeps the page current without hammering a
   key-free API whose terms ask for reasonable use.
   ============================================================ */
(function () {
  var strip = document.querySelector('[data-oil]');
  if (!strip || !window.fetch || !window.angBantayogOilUrl) { return; }

  var busy = false;

  function refresh() {
    // No point refreshing a strip nobody is looking at, and a backgrounded
    // tab should not keep polling for hours.
    if (busy || document.hidden) { return; }
    busy = true;
    strip.classList.add('is-updating');

    fetch(window.angBantayogOilUrl, { credentials: 'same-origin' })
      .then(function (response) {
        if (!response.ok) { throw new Error('bad status'); }
        return response.json();
      })
      .then(function (payload) {
        if (!payload || !payload.html) { return; }
        var holder = document.createElement('div');
        holder.innerHTML = payload.html;
        var fresh = holder.querySelector('[data-oil]');
        // An empty reply means the API is down and nothing was entered
        // locally. Leave the last good numbers up rather than blanking
        // the strip; they are captioned with their own timestamp.
        if (fresh && strip.parentNode) {
          strip.parentNode.replaceChild(fresh, strip);
          strip = fresh;
        }
      })
      .catch(function () { /* keep whatever is on screen */ })
      .then(function () {
        busy = false;
        strip.classList.remove('is-updating');
      });
  }

  setInterval(refresh, 5 * 60 * 1000);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) { refresh(); }
  });
})();

/* ============================================================
   LIVE SEARCH SUGGESTIONS
   Articles appear under the field as the reader types. Enhancement
   only: with this script absent the form still submits normally.
   ============================================================ */
(function () {
  var fields = document.querySelectorAll('[data-ab-search]');
  if (!fields.length || !window.fetch || !window.angBantayogSearchUrl) { return; }

  Array.prototype.forEach.call(fields, function (field) {
    var form    = field.closest('form');
    var list    = form && form.querySelector('.ab-search__results');
    var status  = form && form.querySelector('[data-ab-search-status]');
    if (!form || !list) { return; }

    var timer   = null;
    var pending = null;   // in-flight request, so a slow early one cannot
                          // land after a later, more specific one
    var items   = [];
    var active  = -1;
    var lastTerm = '';

    function say(text) { if (status) { status.textContent = text; } }

    function close() {
      list.hidden = true;
      list.innerHTML = '';
      items = [];
      active = -1;
      field.setAttribute('aria-expanded', 'false');
      field.removeAttribute('aria-activedescendant');
    }

    function highlight(n) {
      if (!items.length) { return; }
      // Wraps at both ends, so Up from the first lands on the last.
      active = (n + items.length) % items.length;
      items.forEach(function (row, i) {
        var on = i === active;
        row.classList.toggle('is-active', on);
        row.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      var row = items[active];
      field.setAttribute('aria-activedescendant', row.id);
      // Keep the highlighted row in view when arrowing past the fold.
      if (row.scrollIntoView) { row.scrollIntoView({ block: 'nearest' }); }
    }

    function render(payload) {
      list.innerHTML = '';
      items = [];
      active = -1;

      if (!payload.items || !payload.items.length) {
        var none = document.createElement('p');
        none.className = 'ab-search__none';
        none.textContent = 'Walang nahanap para sa “' + payload.term + '”.';
        list.appendChild(none);
        list.hidden = false;
        field.setAttribute('aria-expanded', 'true');
        say('Walang nahanap.');
        return;
      }

      payload.items.forEach(function (item, i) {
        var row = document.createElement('a');
        row.className = 'ab-search__hit';
        row.href = item.link;
        row.id = list.id + '-' + i;
        row.setAttribute('role', 'option');
        row.setAttribute('aria-selected', 'false');

        if (item.thumb) {
          var img = document.createElement('img');
          img.src = item.thumb;
          img.alt = '';
          img.loading = 'lazy';
          img.className = 'ab-search__thumb';
          row.appendChild(img);
        } else {
          var blank = document.createElement('span');
          blank.className = 'ab-search__thumb ab-search__thumb--blank';
          blank.setAttribute('aria-hidden', 'true');
          row.appendChild(blank);
        }

        var body = document.createElement('span');
        body.className = 'ab-search__hit-body';

        if (item.cats) {
          var cat = document.createElement('span');
          cat.className = 'ab-search__cat';
          cat.textContent = item.cats;
          body.appendChild(cat);
        }

        var title = document.createElement('span');
        title.className = 'ab-search__hit-title';
        // textContent, not innerHTML: titles come back as plain text and
        // must never be parsed as markup here.
        title.textContent = item.title;
        body.appendChild(title);

        if (item.date) {
          var date = document.createElement('span');
          date.className = 'ab-search__date';
          date.textContent = item.date;
          body.appendChild(date);
        }

        row.appendChild(body);
        list.appendChild(row);
        items.push(row);
      });

      if (payload.all) {
        var all = document.createElement('a');
        all.className = 'ab-search__all';
        all.href = payload.all;
        all.id = list.id + '-all';
        all.setAttribute('role', 'option');
        all.setAttribute('aria-selected', 'false');
        all.textContent = 'Tingnan ang lahat ng resulta';
        list.appendChild(all);
        items.push(all);
      }

      list.hidden = false;
      field.setAttribute('aria-expanded', 'true');
      say(payload.items.length + ' resulta.');
    }

    function look(term) {
      if (pending) { pending.abort(); pending = null; }

      if (term.length < 2) { close(); return; }

      var url = new URL(window.angBantayogSearchUrl, window.location.origin);
      // append, not set: rest_url() may already carry ?rest_route= when
      // pretty permalinks are off, and set() would not disturb it but
      // append keeps the intent obvious.
      url.searchParams.append('q', term);

      var controller = ('AbortController' in window) ? new AbortController() : null;
      pending = controller;

      list.classList.add('is-busy');

      fetch(url.toString(), {
        credentials: 'same-origin',
        signal: controller ? controller.signal : undefined
      })
        .then(function (r) { if (!r.ok) { throw new Error('bad status'); } return r.json(); })
        .then(function (payload) {
          // A reply for a term the reader has already typed past is stale.
          if (payload.term !== lastTerm) { return; }
          render(payload);
        })
        .catch(function () { /* aborted or offline: leave the list as it is */ })
        .then(function () {
          pending = null;
          list.classList.remove('is-busy');
        });
    }

    field.addEventListener('input', function () {
      var term = field.value.trim();
      lastTerm = term;
      clearTimeout(timer);
      // 220ms: long enough that a typed word is one request rather than
      // six, short enough to feel immediate.
      timer = setTimeout(function () { look(term); }, 220);
    });

    field.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') {
        close();
        return;
      }
      if (!items.length || list.hidden) { return; }

      if (event.key === 'ArrowDown') {
        event.preventDefault();
        highlight(active + 1);
      } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        highlight(active - 1);
      } else if (event.key === 'Enter' && active > -1) {
        // Only hijack Enter when a suggestion is actually highlighted;
        // otherwise the form submits to the full results page as usual.
        event.preventDefault();
        items[active].click();
      }
    });

    field.addEventListener('focus', function () {
      if (field.value.trim().length >= 2 && list.innerHTML) {
        list.hidden = false;
        field.setAttribute('aria-expanded', 'true');
      }
    });

    document.addEventListener('click', function (event) {
      if (!form.contains(event.target)) { close(); }
    });

    form.addEventListener('focusout', function () {
      // A tick later, so focus moving to a suggestion inside the form
      // does not read as leaving it.
      setTimeout(function () {
        if (!form.contains(document.activeElement)) { close(); }
      }, 0);
    });
  });
})();
