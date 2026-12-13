/**
 * Ang Bantayog front-end behaviour.
 * Theme mode, headline ticker, section sliders, sidebar tabs, nav, back-to-top.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  var STORAGE_KEY = 'angbantayog-theme';
  var DEFAULT_THEME = 'dark';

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

  /* Dark is the house style, so a first-time visitor gets dark regardless of
     their OS setting. Anyone who picks a mode keeps their choice. */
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

    /* ---------- Sliders --------------------------------------------------- */
    /* A track advances on its own when it carries data-autoplay="<ms>".
       Only the lead slider does at the moment; add the attribute to any
       other track to opt it in. */
    var autoTimers = {};
    var reduceMotion = window.matchMedia
      && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function sliderGo(name, step) {
      var wrap = document.querySelector('[data-slider-track="' + name + '"]');
      if (!wrap) return;
      var slides = Array.prototype.slice.call(wrap.querySelectorAll('.slide'));
      if (slides.length < 2) return;
      var current = slides.findIndex(function (s) { return s.classList.contains('is-active'); });
      if (current < 0) current = 0;
      var next = (current + step + slides.length) % slides.length;
      slides[current].classList.remove('is-active');
      slides[next].classList.add('is-active');
    }

    function stopAuto(name) {
      if (autoTimers[name]) {
        clearInterval(autoTimers[name]);
        autoTimers[name] = null;
      }
    }

    function startAuto(track) {
      var name  = track.getAttribute('data-slider-track');
      var delay = parseInt(track.getAttribute('data-autoplay'), 10);
      // Honour the reader's motion preference, and never set a runaway timer.
      if (reduceMotion || !delay || delay < 1000) return;
      if (track.querySelectorAll('.slide').length < 2) return;
      stopAuto(name);
      autoTimers[name] = setInterval(function () { sliderGo(name, 1); }, delay);
    }

    document.querySelectorAll('.slider-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var name = btn.getAttribute('data-slider');
        sliderGo(name, btn.getAttribute('data-dir') === 'prev' ? -1 : 1);
        // Give the reader the full interval again after a manual move,
        // rather than yanking the slide away a moment later.
        var track = document.querySelector('[data-slider-track="' + name + '"]');
        if (track && track.hasAttribute('data-autoplay')) { startAuto(track); }
      });
    });

    document.querySelectorAll('[data-slider-track][data-autoplay]').forEach(function (track) {
      var name = track.getAttribute('data-slider-track');

      track.addEventListener('pointerenter', function () { stopAuto(name); });
      track.addEventListener('pointerleave', function () { startAuto(track); });
      track.addEventListener('focusin', function () { stopAuto(name); });
      track.addEventListener('focusout', function () { startAuto(track); });

      // Don't cycle a slider nobody can see.
      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) { startAuto(track); } else { stopAuto(name); }
          });
        }, { threshold: 0 }).observe(track);
      } else {
        startAuto(track);
      }
    });

    // Or while the tab is in the background.
    document.addEventListener('visibilitychange', function () {
      document.querySelectorAll('[data-slider-track][data-autoplay]').forEach(function (track) {
        if (document.hidden) {
          stopAuto(track.getAttribute('data-slider-track'));
        } else {
          startAuto(track);
        }
      });
    });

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
   Opinyon / Lathalain column sliders
   -------------------------------------------------------------------------
   One story visible per column, advancing on its own. The track is moved
   with a transform rather than slides being shown and hidden, so it reads
   as a slide. Pauses on hover and focus, while scrolled out of view, and
   while the tab is in the background; a dot click restarts the interval
   rather than letting the next slide arrive a moment later. ------------- */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var sliders = document.querySelectorAll('[data-kolum-slider]');
    if (!sliders.length) { return; }

    var reduceMotion = window.matchMedia
      && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    Array.prototype.forEach.call(sliders, function (slider) {
      var track = slider.querySelector('.kolum-slider__track');
      if (!track) { return; }

      var slides = track.children;
      var dots   = slider.querySelectorAll('.kolum-slider__dot');
      var delay  = parseInt(slider.getAttribute('data-autoplay'), 10) || 3000;
      var index  = 0;
      var timer  = null;

      if (slides.length < 2) { return; }

      function show(next) {
        index = (next + slides.length) % slides.length;
        track.style.transform = 'translateX(-' + (index * 100) + '%)';
        for (var i = 0; i < dots.length; i++) {
          dots[i].classList.toggle('is-active', i === index);
        }
      }

      function stop() {
        if (timer) { clearInterval(timer); timer = null; }
      }

      function start() {
        if (reduceMotion) { return; }
        stop();
        timer = setInterval(function () { show(index + 1); }, delay);
      }

      Array.prototype.forEach.call(dots, function (dot, position) {
        dot.addEventListener('click', function () {
          show(position);
          start();
        });
      });

      slider.addEventListener('pointerenter', stop);
      slider.addEventListener('pointerleave', start);
      slider.addEventListener('focusin', stop);
      slider.addEventListener('focusout', start);

      document.addEventListener('visibilitychange', function () {
        if (document.hidden) { stop(); } else { start(); }
      });

      if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) { start(); } else { stop(); }
          });
        }, { threshold: 0 }).observe(slider);
      } else {
        start();
      }

      show(0);
    });
  });
})();
