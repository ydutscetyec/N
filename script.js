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
   One implementation for all three: Pangunahing Istorya, Isports, and the
   Opinyon / Lathalain columns. They used to differ -- the first two swapped
   .is-active and cross-faded, the columns moved a flex track -- so the same
   gesture looked like a cut in one place and a slide in another.

   The lead and isports markup has slides as direct children of .slider, so
   the track is wrapped in here rather than in the template. The CSS keeps
   the old show-and-hide as the pre-script state and only switches to the
   track once .is-track is set, so nothing stacks up if the script fails.
   ------------------------------------------------------------------------- */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function build(root, slides, track, dots, buttons) {
    var delay = parseInt(root.getAttribute('data-autoplay'), 10) || 0;
    var index = Math.max(0, Array.prototype.findIndex.call(slides, function (s) {
      return s.classList.contains('is-active');
    }));
    var timer = null;

    // Tracked explicitly rather than inferred. A dot or arrow click calls
    // start(), and the pointer is by definition already over the slider at
    // that moment -- pointerenter fired long ago and will not fire again --
    // so without these the slider resumed advancing while the reader was
    // still hovering it, right after they had chosen a slide.
    var pointerIn = false;
    var focusIn   = false;

    function show(next) {
      index = (next + slides.length) % slides.length;
      track.style.transform = 'translateX(-' + (index * 100) + '%)';

      for (var i = 0; i < slides.length; i++) {
        // Kept in sync for anything else keying off it, and so the
        // no-script state stays truthful.
        slides[i].classList.toggle('is-active', i === index);
      }
      for (var d = 0; d < dots.length; d++) {
        dots[d].classList.toggle('is-active', d === index);
      }
    }

    function stop() {
      if (timer) { clearInterval(timer); timer = null; }
    }

    function start() {
      if (reduceMotion || delay < 1000 || slides.length < 2) { return; }
      if (pointerIn || focusIn || document.hidden) { return; }
      stop();
      timer = setInterval(function () { show(index + 1); }, delay);
    }

    Array.prototype.forEach.call(dots, function (dot, position) {
      dot.addEventListener('click', function () { show(position); start(); });
    });

    Array.prototype.forEach.call(buttons, function (button) {
      button.addEventListener('click', function () {
        show(index + (button.getAttribute('data-dir') === 'prev' ? -1 : 1));
        start(); // a manual move earns a full interval, not the tail of one
      });
    });

    root.addEventListener('pointerenter', function () { pointerIn = true;  stop();  });
    root.addEventListener('pointerleave', function () { pointerIn = false; start(); });
    // Only keyboard focus pauses. A mouse click on a dot or arrow also
    // fires focusin and leaves that button focused, so treating any focus
    // as a pause left the slider frozen for good once the pointer moved
    // away. :focus-visible is false for a plain mouse click and true when
    // the reader tabbed in, which is exactly the distinction wanted.
    root.addEventListener('focusin', function () {
      try {
        focusIn = !! root.querySelector(':focus-visible');
      } catch (e) {
        focusIn = false;
      }
      if (focusIn) { stop(); }
    });
    root.addEventListener('focusout', function () { focusIn = false; start(); });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { stop(); } else { start(); }
    });

    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) { start(); } else { stop(); }
        });
      }, { threshold: 0 }).observe(root);
    } else {
      start();
    }

    show(index);
  }

  document.addEventListener('DOMContentLoaded', function () {

    // Lead and Isports: slides sit directly in .slider, so wrap them.
    document.querySelectorAll('[data-slider-track]').forEach(function (root) {
      var slides = root.querySelectorAll(':scope > .slide');
      if (slides.length < 1) { return; }

      var track = document.createElement('div');
      track.className = 'slider__track';
      while (root.firstChild) { track.appendChild(root.firstChild); }
      root.appendChild(track);
      root.classList.add('is-track');

      var name = root.getAttribute('data-slider-track');
      build(
        root,
        track.querySelectorAll('.slide'),
        track,
        [],
        document.querySelectorAll('.slider-btn[data-slider="' + name + '"]')
      );
    });

    // Track-and-dots sliders: the markup already has both, so there is
    // nothing to wrap. The Opinyon and Lathalain columns slide one card at
    // a time; Mga Nakaligtaan slides a whole row of five, but the motion,
    // timing and pause rules are the same.
    [
      ['[data-kolum-slider]', '.kolum-slider__track', '.kolum-slider__dot'],
      ['[data-row-slider]',   '.row-slider__track',   '.row-slider__dot']
    ].forEach(function (config) {
      document.querySelectorAll(config[0]).forEach(function (root) {
        var track = root.querySelector(config[1]);
        if (!track) { return; }
        build(root, track.children, track, root.querySelectorAll(config[2]), []);
      });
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
      if (img.complete) { check(); } else { img.addEventListener('load', check); }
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
