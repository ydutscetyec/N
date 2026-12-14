<?php
/**
 * Footer: site footer, floating controls, and the small scripts that drive
 * them.
 *
 * The theme toggle and back-to-top button live here rather than in the
 * header so they float above whatever page is rendered. Both have styling
 * in style.css already (.theme-toggle, .back-to-top) — the markup below is
 * what those rules attach to.
 */
?>
  <footer class="footer">
    <div class="container footer__grid">
      <div>
        <img src="<?php echo esc_url( get_template_directory_uri() . '/assets/ang-bantayog-seal.png' ); ?>" alt="" class="footer__seal" />
        <h2><?php bloginfo( 'name' ); ?></h2>
        <p><?php echo esc_html( get_bloginfo( 'description', 'display' ) ? get_bloginfo( 'description', 'display' ) : __( 'Opisyal na online publication ng South Cotabato.', 'ang-bantayog' ) ); ?></p>
      </div>
      <div>
        <h3><?php esc_html_e( 'Mga Seksyon', 'ang-bantayog' ); ?></h3>
        <a href="<?php echo esc_url( angbantayog_section_url( 'balita' ) ); ?>"><?php esc_html_e( 'Balita', 'ang-bantayog' ); ?></a>
        <a href="<?php echo esc_url( angbantayog_section_url( 'opinyon' ) ); ?>"><?php esc_html_e( 'Opinyon', 'ang-bantayog' ); ?></a>
        <a href="<?php echo esc_url( angbantayog_section_url( 'lathalain' ) ); ?>"><?php esc_html_e( 'Lathalain', 'ang-bantayog' ); ?></a>
        <a href="<?php echo esc_url( angbantayog_section_url( 'isports' ) ); ?>"><?php esc_html_e( 'Isports', 'ang-bantayog' ); ?></a>
        <a href="<?php echo esc_url( angbantayog_section_url( 'multimedia' ) ); ?>"><?php esc_html_e( 'Multimedia', 'ang-bantayog' ); ?></a>
      </div>

      <!-- Online Publication Tungkol -->
      <div class="footer__publication">
        <img class="footer__publication-img"
             src="<?php echo esc_url( get_template_directory_uri() . '/assets/online-publication-tungkol.gif' ); ?>"
             alt="<?php esc_attr_e( 'Online Publication Tungkol', 'ang-bantayog' ); ?>"
             loading="lazy" />
      </div>
    </div>
    <div class="footer__bottom">&copy; <span id="year"><?php echo esc_html( date_i18n( 'Y' ) ); ?></span> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'Lahat ng karapatan ay nakalaan.', 'ang-bantayog' ); ?></div>
  </footer>

  <!-- Floating rail. The music and theme buttons keep the ids and classes
       their scripts already bind to; only their look changes, which is why
       the overrides in style.css are scoped to .fab-rail rather than the
       buttons being rewritten. -->
  <nav class="fab-rail" aria-label="<?php esc_attr_e( 'Mga mabilisang kontrol', 'ang-bantayog' ); ?>">

    <button class="fab back-to-top" id="backToTop"
            aria-label="<?php esc_attr_e( 'Bumalik sa itaas', 'ang-bantayog' ); ?>">
      <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor"
           stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M12 19V5M6 11l6-6 6 6"/>
      </svg>
      <span class="fab__label" aria-hidden="true"><?php esc_html_e( 'Bumalik sa itaas', 'ang-bantayog' ); ?></span>
    </button>

    <a class="fab" href="<?php echo esc_url( angbantayog_about_url() ); ?>"
       aria-label="<?php esc_attr_e( 'Tungkol sa amin', 'ang-bantayog' ); ?>">
      <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor"
           stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <circle cx="12" cy="8.2" r="3.6"/>
        <path d="M4.8 20c.6-3.8 3.6-6 7.2-6s6.6 2.2 7.2 6"/>
      </svg>
      <span class="fab__label" aria-hidden="true"><?php esc_html_e( 'Tungkol sa amin', 'ang-bantayog' ); ?></span>
    </a>

    <?php get_template_part( 'bg-music' ); ?>

    <button type="button" class="fab" id="fabSearch"
            aria-label="<?php esc_attr_e( 'Maghanap', 'ang-bantayog' ); ?>">
      <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor"
           stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">
        <circle cx="10.8" cy="10.8" r="6.2"/>
        <path d="M15.4 15.4L20 20"/>
      </svg>
      <span class="fab__label" aria-hidden="true"><?php esc_html_e( 'Maghanap', 'ang-bantayog' ); ?></span>
    </button>

    <button type="button" class="fab theme-toggle" id="themeToggle"
            aria-label="<?php esc_attr_e( 'Palitan ang light at dark mode', 'ang-bantayog' ); ?>">
      <svg class="fab__sun" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor"
           stroke-width="1.7" stroke-linecap="round" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="4.2"/>
        <path d="M12 2.6v2.3M12 19.1v2.3M2.6 12h2.3M19.1 12h2.3M5.4 5.4l1.6 1.6M17 17l1.6 1.6M18.6 5.4L17 7M7 17l-1.6 1.6"/>
      </svg>
      <svg class="fab__moon" viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor"
           stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        <path d="M20 14.2A8.2 8.2 0 0 1 9.8 4a8.4 8.4 0 1 0 10.2 10.2z"/>
      </svg>
      <?php /* The label names what the click will do, not the mode you are in. */ ?>
      <span class="fab__label fab__label--to-dark" aria-hidden="true"><?php esc_html_e( 'Dark mode', 'ang-bantayog' ); ?></span>
      <span class="fab__label fab__label--to-light" aria-hidden="true"><?php esc_html_e( 'Light mode', 'ang-bantayog' ); ?></span>
    </button>


  </nav>

  <script>
  (function () {
    var root = document.documentElement;

    /* ---- Theme and back-to-top -----------------------------------------
       Both used to be wired up again here, on top of the handlers script.js
       already has. For back-to-top that was merely wasteful; for the theme
       it was a bug. One click ran both handlers, each flipping the mode
       from whatever the other had just set, so the theme ended where it
       started and the button appeared dead. script.js owns both now.
       -------------------------------------------------------------------- */

    /* ---- Balita tabs --------------------------------------------------- */
    function init() {
      document.querySelectorAll('.balita-tabs').forEach(function (tabs) {
        var buttons = tabs.querySelectorAll('.balita-tabs__btn');
        var panels  = tabs.querySelectorAll('.balita-tabs__panel');

        buttons.forEach(function (btn, idx) {
          btn.addEventListener('click', function () {
            buttons.forEach(function (b) { b.classList.remove('is-active'); });
            panels.forEach(function (p) { p.classList.remove('is-active'); p.hidden = true; });

            btn.classList.add('is-active');
            if (panels[idx]) {
              panels[idx].classList.add('is-active');
              panels[idx].hidden = false;
            }
          });
        });
      });
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', init);
    } else {
      init();
    }
  })();
  </script>

  <script>
  (function () {
    var KEY = 'angbantayog-theme';

    function applyTheme(theme) {
      var nodes = [document.documentElement, document.body];
      for (var i = 0; i < nodes.length; i++) {
        if (!nodes[i]) continue;
        if (theme === 'dark') nodes[i].setAttribute('data-theme', 'dark');
        else nodes[i].removeAttribute('data-theme');
      }
    }

    /* Apply saved choice on every page load */
    try {
      var saved = localStorage.getItem(KEY);
      if (saved) applyTheme(saved);
    } catch (e) {}

    function init() {
      var btn = document.getElementById('themeToggle');
      if (!btn) return;

      /* Cloning wipes ALL handlers the old script attached */
      var clone = btn.cloneNode(true);
      btn.parentNode.replaceChild(clone, btn);

      clone.addEventListener('click', function (e) {
        e.stopPropagation(); /* blocks any document-level handlers too */
        var isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        var next = isDark ? 'light' : 'dark';
        applyTheme(next);
        try { localStorage.setItem(KEY, next); } catch (err) {}
        clone.setAttribute('aria-pressed', isDark ? 'false' : 'true');
      });
    }

    /* Run AFTER the old script has attached, then double-check once more */
    window.addEventListener('load', function () {
      init();
      setTimeout(init, 400);
    });
  })();
  </script>

  <?php
  /* Woven side cloth. Last thing before wp_footer so it is created after the
     content it sits behind, and never delays it. */
  get_template_part( 'side-cloth' );
  ?>

  <?php wp_footer(); ?>
</body>
</html>