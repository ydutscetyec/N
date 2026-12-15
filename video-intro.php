<?php
/**
 * Ang Bantayog — full-screen video intro.
 *
 * Plays once per visit, ahead of the light-sweep loader in loader.php. The
 * "seen" flag lives in sessionStorage, so it survives clicking around the
 * site and resets when the tab is closed.
 * When it finishes it fires an "ab-intro-done" event; the loader waits for
 * that before starting its own timer, so the two never overlap.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ab_intro_src = angbantayog_asset_url( 'assets/intro.mp4' );

/* There has never been an intro-poster.jpg in the theme, so this attribute
   was firing a 404 on every single page load. Emit it only if someone adds
   the file later. */
$ab_intro_poster = file_exists( get_template_directory() . '/assets/intro-poster.jpg' )
	? angbantayog_asset_url( 'assets/intro-poster.jpg' )
	: '';
?>

<div class="ab-intro" id="abIntro" role="presentation">
	<video class="ab-intro__vid" id="abIntroVid"
		autoplay muted playsinline preload="auto"
		<?php if ( $ab_intro_poster ) : ?>poster="<?php echo esc_url( $ab_intro_poster ); ?>"<?php endif; ?>>
		<source src="<?php echo esc_url( $ab_intro_src ); ?>" type="video/mp4">
	</video>
	<button type="button" class="ab-intro__skip" id="abIntroSkip">Laktawan</button>
</div>

<style id="ab-intro-css">
.ab-intro {
	position: fixed;
	inset: 0;
	z-index: 100000;            /* above .ab-load (99999) */
	background: #4a2368;
	overflow: hidden;
	transition: opacity .55s ease, visibility .55s ease;
}
.ab-intro.is-done {
	opacity: 0;
	visibility: hidden;
	pointer-events: none;
}
.ab-intro__vid {
	position: absolute;
	inset: 0;
	width: 100%;
	height: 100%;
	object-fit: cover;          /* fills any aspect ratio, crops rather than letterboxes */
	background: #4a2368;
}
.ab-intro__skip {
	position: absolute;
	right: 20px;
	top: 20px;
	z-index: 2;
	padding: 8px 18px;
	border-radius: 999px;
	border: 1px solid rgba(162, 115, 204, .3);
	background: rgba(0, 0, 0, .5);
	color: rgba(255, 255, 255, .6);
	font-family: "Inter", "Segoe UI", sans-serif;
	font-size: .6rem;
	font-weight: 800;
	letter-spacing: .16em;
	text-transform: uppercase;
	cursor: pointer;
	backdrop-filter: blur(8px);
	transition: all .3s ease;
}
.ab-intro__skip:hover {
	background: rgba(162, 115, 204, .2);
	color: #fff;
	border-color: #9b6fc4;
}
.admin-bar .ab-intro__skip { top: 52px; }

/* Readers who ask for less motion get no video at all. */
@media (prefers-reduced-motion: reduce) {
	.ab-intro { display: none; }
}
</style>

<script id="ab-intro-js">
(function () {
	'use strict';

	var HARD_CAP = 8000;   // never hold the page longer than this, whatever happens

	var root  = document.getElementById('abIntro');
	var vid   = document.getElementById('abIntroVid');
	var skip  = document.getElementById('abIntroSkip');
	var docEl = document.documentElement;

	if (!root) { return; }

	var SEEN_KEY = 'ab-intro-seen';

	function seen() {
		try { return sessionStorage.getItem(SEEN_KEY) === '1'; } catch (e) { return false; }
	}
	function markSeen() {
		try { sessionStorage.setItem(SEEN_KEY, '1'); } catch (e) {}
	}

	// Already played in this tab, so the reader is moving around inside the
	// site rather than arriving at it. Pull the overlay out before it paints
	// and tell the loader it has nothing to wait for.
	if (seen()) {
		window.abIntroDone = true;
		if (root.parentNode) { root.parentNode.removeChild(root); }
		return;
	}

	// Marked up front, not on finish: a reader who clicks a link halfway
	// through should not get the intro again on the next page.
	markSeen();

	var finished = false;
	var capTimer = null;

	// The loader script runs after this one, but finish() can fire synchronously
	// (reduced motion, missing element). A flag it can read avoids a deadlock
	// where it waits for an event that has already been dispatched.
	window.abIntroDone = false;

	function announce() {
		try {
			window.dispatchEvent(new CustomEvent('ab-intro-done'));
		} catch (e) {
			// Old browsers without the CustomEvent constructor.
			var ev = document.createEvent('Event');
			ev.initEvent('ab-intro-done', true, true);
			window.dispatchEvent(ev);
		}
	}

	function finish() {
		if (finished) { return; }
		finished = true;
		window.abIntroDone = true;
		if (capTimer) { clearTimeout(capTimer); }

		root.classList.add('is-done');
		announce();

		setTimeout(function () {
			if (root.parentNode) { root.parentNode.removeChild(root); }
		}, 600);
	}

	// Respect reduced-motion: skip straight past the video.
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (reduce) {
		finish();
		return;
	}

	docEl.classList.add('ab-load-lock');

	if (vid) {
		vid.addEventListener('ended', finish);
		vid.addEventListener('error', finish);     // missing or corrupt file — don't strand the reader

		// Chrome and Safari block autoplay unless the video is muted; it is,
		// but the promise can still reject (data saver, low power mode).
		var attempt = vid.play();
		if (attempt && typeof attempt.catch === 'function') {
			attempt.catch(finish);
		}
	} else {
		finish();
		return;
	}

	if (skip) { skip.addEventListener('click', finish); }
	window.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') { finish(); }
	});

	capTimer = setTimeout(finish, HARD_CAP);
})();
</script>
