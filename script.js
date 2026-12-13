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
    document.querySelectorAll('.slider-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var name = btn.getAttribute('data-slider');
        var wrap = document.querySelector('[data-slider-track="' + name + '"]');
        if (!wrap) return;
        var slides = Array.prototype.slice.call(wrap.querySelectorAll('.slide'));
        if (slides.length < 2) return;
        var current = slides.findIndex(function (s) { return s.classList.contains('is-active'); });
        if (current < 0) current = 0;
        var step = btn.getAttribute('data-dir') === 'prev' ? -1 : 1;
        var next = (current + step + slides.length) % slides.length;
        slides[current].classList.remove('is-active');
        slides[next].classList.add('is-active');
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

   Now: reveal once then unobserve, a zero threshold with a bottom margin so
   height cannot matter, and the hidden state scoped to .js-reveal, which
   only exists once this code has run. ------------------------------------ */
document.addEventListener("DOMContentLoaded", function () {

    // Deliberately narrower than before. SECTION.container, 'main article',
    // '.post' and 'main p' wrapped elements that were already being revealed
    // in their own right, so a section faded in while its children faded in
    // separately, at different speeds.
    var elementsToReveal = document.querySelectorAll(
        'article.hero-card, article.pick-card, article.card, article.list-item, ' +
        'article.kolum-card, article.lente-card, article.opinion-lead, article.side-item, ' +
        'main h2, main h3, .article-content p, .entry-content p'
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

    var revealObserver = new IntersectionObserver(function (entries, obs) {
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;              // never re-hide: that was the flicker
            }
            entry.target.classList.add('is-visible');
            obs.unobserve(entry.target);
        });
    }, {
        root: null,
        // Trigger as soon as any part crosses 12% above the bottom edge.
        // A zero threshold means element height is irrelevant, which is what
        // fixes the tall-element case.
        rootMargin: '0px 0px -12% 0px',
        threshold: 0
    });

    elementsToReveal.forEach(function (el) {
        revealObserver.observe(el);
    });
});