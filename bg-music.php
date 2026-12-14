<?php
/**
 * Ang Bantayog — site-wide background music (Tacurong City Hymn).
 *
 * Off by default. Every current browser blocks audio until the reader has
 * interacted with the page, so nothing plays until the speaker button is
 * tapped. Once it is on, the playback position is written to sessionStorage
 * and picked up by the next page, so the hymn carries on across navigation
 * instead of restarting from the top on every click.
 *
 * Expects: assets/tacurong-city-hymn.mp3
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ab_bgm_src = get_template_directory_uri() . '/assets/tacurong-city-hymn.mp3';
?>

<audio id="abBgm" loop preload="none" src="<?php echo esc_url( $ab_bgm_src ); ?>"></audio>

<button type="button" class="ab-bgm" id="abBgmToggle"
        aria-pressed="false"
        aria-label="<?php esc_attr_e( 'Buksan ang musika', 'ang-bantayog' ); ?>">
	<span class="ab-bgm__icon" aria-hidden="true">
		<svg viewBox="0 0 24 24" width="18" height="18" focusable="false">
			<path class="ab-bgm__horn" d="M4 9.5h3.2L12 5.4v13.2L7.2 14.5H4z"
			      fill="currentColor" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
			<g class="ab-bgm__waves" fill="none" stroke="currentColor"
			   stroke-width="1.8" stroke-linecap="round">
				<path d="M15.4 9.2a4 4 0 0 1 0 5.6"/>
				<path d="M18 6.8a7.6 7.6 0 0 1 0 10.4"/>
			</g>
			<g class="ab-bgm__cross" fill="none" stroke="currentColor"
			   stroke-width="1.8" stroke-linecap="round">
				<path d="M16.2 9.6l5 4.8"/>
				<path d="M21.2 9.6l-5 4.8"/>
			</g>
		</svg>
	</span>
	<span class="screen-reader-text"><?php esc_html_e( 'Musika', 'ang-bantayog' ); ?></span>
	<span class="fab__label" aria-hidden="true"><?php esc_html_e( 'Musika', 'ang-bantayog' ); ?></span>
</button>

<style id="ab-bgm-css">
.ab-bgm {
	position: fixed;
	right: 18px;
	bottom: 62px;              /* sits directly above .theme-toggle (bottom: 18px, height 34px) */
	z-index: 95;
	width: 38px;
	height: 38px;
	padding: 0;
	display: grid;
	place-items: center;
	border: 1px solid var(--line, rgba(0, 0, 0, .12));
	border-radius: 50%;
	background: #f7f5fa;
	color: #6a6460;
	box-shadow: var(--shadow, 0 2px 10px rgba(0, 0, 0, .12));
	cursor: pointer;
	font: inherit;
	opacity: 0;
	visibility: hidden;
	transition: color .25s ease, background-color .35s ease, transform .2s ease,
	            opacity .3s ease, visibility .3s ease;
}
[data-theme="dark"] .ab-bgm { background: #191522; color: #a39ab0; }

.ab-bgm:hover { transform: translateY(-2px); }
.ab-bgm:focus-visible { outline: 2px solid #9b6fc4; outline-offset: 3px; }

/* Off: muted horn with a cross. On: horn with sound waves, in brand gold. */
.ab-bgm .ab-bgm__waves { opacity: 0; }
.ab-bgm .ab-bgm__cross { opacity: 1; }
.ab-bgm.is-on { color: #9b6fc4; }
.ab-bgm.is-on .ab-bgm__waves { opacity: 1; }
.ab-bgm.is-on .ab-bgm__cross { opacity: 0; }

.ab-bgm__icon { display: block; line-height: 0; }

/* Hidden until the loader and intro are out of the way. */
.ab-bgm.is-ready { opacity: 1; visibility: visible; }

@media (max-width: 560px) {
	.ab-bgm { right: 14px; bottom: 58px; width: 34px; height: 34px; }
}
</style>

<script id="ab-bgm-js">
(function () {
	'use strict';

	var ON_KEY  = 'ab-bgm-on';
	var POS_KEY = 'ab-bgm-pos';
	var VOLUME  = 0.35;   // hymn sits under the reading, not over it
	var FADE_MS = 700;

	var audio = document.getElementById('abBgm');
	var btn   = document.getElementById('abBgmToggle');
	if (!audio || !btn) { return; }

	function read(k)    { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
	function write(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }

	function paint(on) {
		btn.classList.toggle('is-on', on);
		btn.setAttribute('aria-pressed', on ? 'true' : 'false');
		btn.setAttribute('aria-label', on ? 'Patayin ang musika' : 'Buksan ang musika');
	}

	/* ---- volume fade ---------------------------------------------------- */
	var fadeTimer = null;

	function fadeTo(target, done) {
		if (fadeTimer) { clearInterval(fadeTimer); fadeTimer = null; }
		var steps = Math.max(1, Math.round(FADE_MS / 50));
		var step  = (target - audio.volume) / steps;

		if (step === 0) {
			audio.volume = target;
			if (done) { done(); }
			return;
		}

		fadeTimer = setInterval(function () {
			var v = audio.volume + step;
			if ((step > 0 && v >= target) || (step < 0 && v <= target)) {
				clearInterval(fadeTimer);
				fadeTimer = null;
				audio.volume = Math.max(0, Math.min(1, target));
				if (done) { done(); }
			} else {
				audio.volume = Math.max(0, Math.min(1, v));
			}
		}, 50);
	}

	/* ---- resume where the previous page left off ------------------------ */
	var wantedPos = parseFloat(read(POS_KEY) || '0');

	audio.addEventListener('loadedmetadata', function () {
		if (wantedPos > 0 && isFinite(wantedPos) && isFinite(audio.duration) && wantedPos < audio.duration) {
			try { audio.currentTime = wantedPos; } catch (e) {}
		}
	}, { once: true });

	var lastSave = 0;
	audio.addEventListener('timeupdate', function () {
		var now = Date.now();
		if (now - lastSave > 1000) {
			lastSave = now;
			write(POS_KEY, String(audio.currentTime));
		}
	});
	window.addEventListener('pagehide', function () {
		write(POS_KEY, String(audio.currentTime));
	});

	/* ---- play / stop ----------------------------------------------------- */
	function armFirstGesture() {
		var opts = { once: true, passive: true };
		['pointerdown', 'keydown', 'touchstart'].forEach(function (ev) {
			document.addEventListener(ev, function () {
				if (read(ON_KEY) === '1') {
					var p = audio.play();
					if (p && typeof p.catch === 'function') { p.catch(function () {}); }
				}
			}, opts);
		});
	}

	function start(fromClick) {
		audio.volume = 0;
		var p = audio.play();
		if (p && typeof p.catch === 'function') {
			p.catch(function () {
				// Blocked. On a click this should never happen; on a fresh page
				// load it is the norm, so stay "on" and wait for any gesture.
				if (fromClick) {
					write(ON_KEY, '0');
					paint(false);
				} else {
					armFirstGesture();
				}
			});
		}
		fadeTo(VOLUME);
		write(ON_KEY, '1');
		paint(true);
	}

	function stop() {
		fadeTo(0, function () { audio.pause(); });
		write(ON_KEY, '0');
		paint(false);
	}

	btn.addEventListener('click', function () {
		if (btn.classList.contains('is-on')) { stop(); } else { start(true); }
	});

	/* ---- boot ------------------------------------------------------------ */
	// Show the button once the intro is done, so it does not sit over the video.
	function reveal() { btn.classList.add('is-ready'); }

	var intro = document.getElementById('abIntro');
	if (intro && !window.abIntroDone) {
		window.addEventListener('ab-intro-done', reveal, { once: true });
		setTimeout(reveal, 9000);   // belt and braces if the event never fires
	} else {
		reveal();
	}

	// Carried over from the previous page: keep going without asking again.
	if (read(ON_KEY) === '1') {
		paint(true);
		start(false);
	} else {
		paint(false);
	}
})();
</script>
