<?php
/**
 * Ang Bantayog — light sweep loader
 *
 * Colours come from the brand variables in style.css. --brand, --brand-deep,
 * --lilac and --lilac-lit are NOT remapped by [data-theme="dark"], so the
 * splash looks the same in light and dark mode, which is what you want for
 * a masthead. Every var carries a literal fallback: if style.css is slow or
 * missing, a transparent full-screen overlay would be worse than a wrong
 * colour.
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="ab-load" id="abLoad" role="status" aria-live="polite" aria-label="Naglo-load ang Ang Bantayog">

  <div class="ab-load__bg" aria-hidden="true"></div>

  <button type="button" class="ab-load__skip" id="abLoadSkip">Laktawan</button>

  <div class="ab-load__stage">
    <div class="ab-load__content">
      <!-- The text that gets highlighted -->
      <span class="ab-load__word">SDOSC Updates</span>
      
      <div class="ab-load__rule" aria-hidden="true"></div>
      
      <!-- Subtle progress bar -->
      <div class="ab-load__bar" aria-hidden="true"><i id="abLoadBar"></i></div>
    </div>
  </div>

</div>

<style id="ab-load-css">
/* Base Overlay */
.ab-load {
  position: fixed;
  inset: 0;
  z-index: 99999;
  background: var(--brand-deep, #4a2368);
  overflow: hidden;
  transition: opacity .45s ease, visibility .45s ease;
}
.ab-load.is-done { opacity: 0; visibility: hidden; pointer-events: none; }

html.ab-load-lock, body.ab-load-lock { overflow: hidden; }

/* Lit from the middle like the masthead, falling off to near-black maroon. */
.ab-load__bg {
  position: absolute;
  inset: 0;
  z-index: 1;
  background: radial-gradient(circle at 50% 42%,
    #a81825 0%,
    var(--brand-deep, #4a2368) 52%,
    #39090f 100%);
}

/* Layout */
.ab-load__stage {
  position: absolute;
  inset: 0;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 24px;
  text-align: center;
  z-index: 4;
}

.ab-load__content {
  display: flex;
  flex-direction: column;
  align-items: center;
  width: 100%;
}

/* Kicker */
.ab-load__kicker {
  display: block;
  font-family: var(--nav, "Archivo", "Segoe UI", system-ui, sans-serif);
  font-size: clamp(.8rem, 2vw, 1rem);
  font-weight: 700;
  letter-spacing: .8em;
  text-transform: uppercase;
  color: var(--lilac, #a273cc);
  margin-bottom: 10px;
  opacity: 0;
  animation: fadeUp .4s ease .06s forwards;
}

/* ========================================== */
/* LIGHT SWEEP                                */
/* ========================================== */
.ab-load__word {
  display: block;
  /* Same face as the real masthead, so the splash reads as the nameplate
     rather than as a different brand. */
  font-family: var(--masthead, "Bitter", Georgia, serif);
  font-size: clamp(2.2rem, 9vw, 5.4rem);
  font-weight: 900;
  line-height: 1;
  letter-spacing: -.03em;

  /* Resting state stays clearly legible: the old .12 alpha was tuned for a
     near-black backdrop and all but disappeared against maroon. The sweep
     adds shine on top rather than being the only thing that reveals the
     word. */
  color: rgba(246, 244, 242, .34);

  background: linear-gradient(
    120deg,
    rgba(246, 244, 242, .34) 0%,
    rgba(246, 244, 242, .34) 35%,
    #fff6e0 50%,              /* warm highlight, not clinical white */
    rgba(246, 244, 242, .34) 65%,
    rgba(246, 244, 242, .34) 100%
  );
  background-size: 200% 100%;
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;

  animation: ab-light-sweep 1.6s infinite ease-in-out;
  filter: drop-shadow(0 0 20px rgba(162, 115, 204, .12));
}

/* Gold glow as the light crosses, picking up --lilac. */
@keyframes ab-light-sweep {
  0% {
    background-position: 150% 0;
    filter: drop-shadow(0 0 0 rgba(162, 115, 204, 0));
  }
  50% {
    filter: drop-shadow(0 0 30px rgba(162, 115, 204, .55));
  }
  100% {
    background-position: -150% 0;
    filter: drop-shadow(0 0 0 rgba(162, 115, 204, 0));
  }
}
/* ========================================== */

/* Gold Rule Line */
.ab-load__rule {
  width: min(300px, 60vw);
  height: 1px;
  margin: 30px auto 0;
  background: linear-gradient(90deg, transparent, var(--lilac, #a273cc), transparent);
  opacity: 0;
  animation: fadeUp .4s ease .14s forwards;
}

/* Progress Bar */
.ab-load__bar {
  width: min(250px, 50vw);
  height: 2px;
  margin: 20px auto 0;
  background: rgba(246, 244, 242, .16);
  border-radius: 999px;
  overflow: hidden;
  opacity: 0;
  animation: fadeUp .4s ease .22s forwards;
}

.ab-load__bar i {
  display: block;
  height: 100%;
  width: 0%;
  background: var(--lilac, #a273cc);
  border-radius: 999px;
  box-shadow: 0 0 10px var(--lilac, #a273cc);
}

@keyframes fadeUp {
  from { opacity: 0; transform: translateY(20px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Skip Button */
.ab-load__skip {
  position: absolute;
  right: 20px;
  top: 20px;
  z-index: 5;
  padding: 8px 18px;
  border-radius: 999px;
  border: 1px solid rgba(162, 115, 204, .38);
  background: rgba(57, 9, 15, .55);
  color: rgba(246, 244, 242, .75);
  font-family: var(--nav, "Archivo", "Segoe UI", system-ui, sans-serif);
  font-size: .6rem;
  font-weight: 700;
  letter-spacing: .16em;
  text-transform: uppercase;
  cursor: pointer;
  backdrop-filter: blur(8px);
  transition: background-color .3s ease, color .3s ease, border-color .3s ease;
}

.ab-load__skip:hover {
  background: rgba(162, 115, 204, .18);
  color: #fff6e0;
  border-color: var(--lilac, #a273cc);
}
.ab-load__skip:focus-visible { outline: 2px solid var(--lilac, #a273cc); outline-offset: 3px; }

.admin-bar .ab-load__skip { top: 52px; }

/* While the video intro is still running the loader sits behind it; freeze its
   entrance animations so the fade-in actually plays when it is revealed. */
.ab-load.is-waiting .ab-load__word,
.ab-load.is-waiting .ab-load__kicker,
.ab-load.is-waiting .ab-load__rule,
.ab-load.is-waiting .ab-load__bar { animation-play-state: paused; }

@media (prefers-reduced-motion: reduce) {
  .ab-load { transition: opacity .2s ease; }
  .ab-load__word {
    animation: none;
    background-position: center;
    color: #f7f5fa;
    -webkit-text-fill-color: #f7f5fa;
    filter: none;
  }
  .ab-load__kicker, .ab-load__rule, .ab-load__bar { animation: none; opacity: 1; }
}
</style>

<script id="ab-load-js">
(function () {
  'use strict';

  // How long the loader holds before it starts fading (ms). This is the
  // one number to change: 500 felt clipped, the original 1200 dragged.
  // The light sweep is a 1.6s cycle whose glow peaks halfway, so 900 lands
  // the brightest moment just before the fade begins.
  var LOAD_DURATION    = 900;
  var ONCE_PER_SESSION = false; // Set to true if you only want it to show once per tab session

  var root   = document.getElementById('abLoad');
  var bar    = document.getElementById('abLoadBar');
  var skip   = document.getElementById('abLoadSkip');
  var docEl  = document.documentElement;

  var SEEN_KEY = 'ab-load-seen';

  function seen() {
    if (!ONCE_PER_SESSION) return false;
    try { return sessionStorage.getItem(SEEN_KEY) === '1'; } catch (e) { return false; }
  }
  function markSeen() {
    try { sessionStorage.setItem(SEEN_KEY, '1'); } catch (e) {}
  }

  if (seen()) {
    root.parentNode && root.parentNode.removeChild(root);
    return;
  }

  docEl.classList.add('ab-load-lock');
  document.body && document.body.classList.add('ab-load-lock');

  var started  = performance.now();
  var finished = false;

  function frame(now) {
    var elapsed = now - started;
    var p = Math.min(elapsed / LOAD_DURATION, 1);

    // Smooth progress bar
    if (bar) bar.style.width = (p * 100).toFixed(1) + '%';

    if (p < 1) {
      requestAnimationFrame(frame);
    } else {
      dismiss();
    }
  }

  function dismiss() {
    if (finished) return;
    finished = true;
    markSeen();
    root.classList.add('is-done');
    docEl.classList.remove('ab-load-lock');
    document.body && document.body.classList.remove('ab-load-lock');
    setTimeout(function () {
      root.parentNode && root.parentNode.removeChild(root);
    }, 450); // must match the CSS opacity transition above
  }

  skip.addEventListener('click', dismiss);
  window.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') dismiss();
  });

  // The video intro, when present, holds the loader back so the two never
  // animate at the same time. No intro on the page: start straight away.
  var intro = document.getElementById('abIntro');

  function start() {
    root.classList.remove('is-waiting');
    started = performance.now();
    requestAnimationFrame(frame);
  }

  if (intro && !window.abIntroDone) {
    root.classList.add('is-waiting');
    window.addEventListener('ab-intro-done', start, { once: true });
  } else {
    start();
  }
})();
</script>