<?php
/**
 * Search form with live suggestions.
 *
 * Replaces core's default form so the field can carry the combobox
 * wiring the dropdown needs. Everything here works without JavaScript:
 * with scripts off it is an ordinary search form that submits to the
 * results page, and the listbox below simply stays empty.
 *
 * @package Ang_Bantayog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ab_sf_id = wp_unique_id( 'ab-search-' );
?>
<form role="search" method="get" class="ab-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="<?php echo esc_attr( $ab_sf_id ); ?>">
		<?php esc_html_e( 'Maghanap ng balita', 'ang-bantayog' ); ?>
	</label>

	<div class="ab-search__row">
		<input
			type="search"
			id="<?php echo esc_attr( $ab_sf_id ); ?>"
			class="ab-search__field"
			name="s"
			value="<?php echo esc_attr( get_search_query() ); ?>"
			placeholder="<?php esc_attr_e( 'Maghanap ng balita…', 'ang-bantayog' ); ?>"
			autocomplete="off"
			data-ab-search
			role="combobox"
			aria-expanded="false"
			aria-autocomplete="list"
			aria-controls="<?php echo esc_attr( $ab_sf_id ); ?>-list"
		>
		<button type="submit" class="ab-search__go">
			<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor"
			     stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
				<circle cx="10.8" cy="10.8" r="6.2"/><path d="M15.4 15.4L20 20"/>
			</svg>
			<span class="screen-reader-text"><?php esc_html_e( 'Maghanap', 'ang-bantayog' ); ?></span>
		</button>
	</div>

	<!-- Filled by script.js. aria-live is off: the status line below does the
	     announcing, so the whole list is not read out on every keystroke. -->
	<div class="ab-search__results"
	     id="<?php echo esc_attr( $ab_sf_id ); ?>-list"
	     role="listbox"
	     aria-label="<?php esc_attr_e( 'Mga mungkahi', 'ang-bantayog' ); ?>"
	     hidden></div>

	<p class="screen-reader-text" data-ab-search-status role="status" aria-live="polite"></p>
</form>
