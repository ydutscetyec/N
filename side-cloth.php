<?php
/**
 * Ang Bantayog — woven side cloth.
 *
 * A looping kafngabal ribbon running down the left and right gutters, from a
 * transparent WebM. Purely decorative: aria-hidden, pointer-events none, and
 * behind every bit of content.
 *
 * It is NOT autoplay-attributed. The element starts empty (preload="none")
 * and script.js attaches the source and plays it after the window load event,
 * so a 863 KB decoration never competes with the articles for bandwidth.
 *
 * @package Ang_Bantayog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ab_cloth = get_template_directory_uri() . '/assets/sidecloth.webm';
?>
<div class="sidecloth" aria-hidden="true" data-sidecloth>
	<video class="sidecloth__v sidecloth__v--left"
	       data-src="<?php echo esc_url( $ab_cloth ); ?>"
	       muted loop playsinline disablepictureinpicture preload="none" tabindex="-1"></video>
	<video class="sidecloth__v sidecloth__v--right"
	       data-src="<?php echo esc_url( $ab_cloth ); ?>"
	       data-offset="7.5"
	       muted loop playsinline disablepictureinpicture preload="none" tabindex="-1"></video>
</div>
