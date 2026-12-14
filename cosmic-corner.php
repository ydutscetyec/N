<?php
/**
 * Cosmic Corner — interactive zodiac reading for the sidebar rail.
 *
 * Presentation only. Every reading lives in assets/cosmic-data.js, which
 * functions.php enqueues (deferred) wherever this part is used. Keeping them
 * apart means the wording can be rewritten without touching this markup, and
 * the markup can be restyled without risking the content.
 *
 * Para sa libangan at pagninilay lamang — hindi hula at hindi payong pang-eksperto.
 *
 * @package Ang_Bantayog
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ab_cosmic_year = (int) current_time( 'Y' );
$ab_cosmic_year = max( 2026, $ab_cosmic_year );
$ab_cosmic_mon  = (int) current_time( 'n' );

/* The sign list is duplicated here on purpose: the <select> has to render
   without JavaScript so the control is never an empty box, and so a reader
   with scripts off still sees that the feature exists. The readings stay
   in the data file. */
$ab_cosmic_signs = array(
	'aries'       => array( '♈︎', 'Aries', 'Mar 21 – Abr 19' ),
	'taurus'      => array( '♉︎', 'Taurus', 'Abr 20 – May 20' ),
	'gemini'      => array( '♊︎', 'Gemini', 'May 21 – Hun 20' ),
	'cancer'      => array( '♋︎', 'Cancer', 'Hun 21 – Hul 22' ),
	'leo'         => array( '♌︎', 'Leo', 'Hul 23 – Ago 22' ),
	'virgo'       => array( '♍︎', 'Virgo', 'Ago 23 – Set 22' ),
	'libra'       => array( '♎︎', 'Libra', 'Set 23 – Okt 22' ),
	'scorpio'     => array( '♏︎', 'Scorpio', 'Okt 23 – Nob 21' ),
	'sagittarius' => array( '♐︎', 'Sagittarius', 'Nob 22 – Dis 21' ),
	'capricorn'   => array( '♑︎', 'Capricorn', 'Dis 22 – Ene 19' ),
	'aquarius'    => array( '♒︎', 'Aquarius', 'Ene 20 – Peb 18' ),
	'pisces'      => array( '♓︎', 'Pisces', 'Peb 19 – Mar 20' ),
);

$ab_cosmic_months = array( 'Enero', 'Pebrero', 'Marso', 'Abril', 'Mayo', 'Hunyo', 'Hulyo', 'Agosto', 'Setyembre', 'Oktubre', 'Nobyembre', 'Disyembre' );

/* The eleven sections of a reading, in the order the spec asks for.
   key => [label, emoji]. The JS reads the same order from the DOM. */
$ab_cosmic_fields = array(
	'overall' => array( 'Pangkalahatan', '✦' ),
	'love'    => array( 'Pag-ibig', '♡' ),
	'career'  => array( 'Pag-aaral at Gawain', '✎' ),
	'money'   => array( 'Pananalapi', '₱' ),
	'health'  => array( 'Kalusugan', '✚' ),
	'do'      => array( 'Dapat Gawin', '✓' ),
	'avoid'   => array( 'Dapat Iwasan', '✕' ),
);
?>
<div class="rail-block cosmic" data-cosmic>

	<h3 class="rail-block__title cosmic__title">
		<?php esc_html_e( 'Cosmic Corner', 'ang-bantayog' ); ?> <span aria-hidden="true">✦</span>
	</h3>

	<!-- Celestial illustration. Inline SVG so it inherits the theme colours and
	     costs no request; decorative, so hidden from assistive tech. -->
	<svg class="cosmic__sky" viewBox="0 0 240 64" role="presentation" aria-hidden="true" focusable="false">
		<defs>
			<radialGradient id="cosmicGlow" cx="50%" cy="50%" r="50%">
				<stop offset="0%" stop-color="var(--lilac, #a273cc)" stop-opacity=".55"/>
				<stop offset="100%" stop-color="var(--lilac, #a273cc)" stop-opacity="0"/>
			</radialGradient>
		</defs>
		<circle cx="120" cy="34" r="30" fill="url(#cosmicGlow)"/>
		<path d="M120 16l3.1 9.6h10.1l-8.2 5.9 3.2 9.6-8.2-5.9-8.2 5.9 3.2-9.6-8.2-5.9h10.1z"
			fill="var(--brand, #67318d)" opacity=".92"/>
		<g fill="var(--lilac, #a273cc)">
			<circle cx="34" cy="20" r="1.8"/><circle cx="58" cy="42" r="1.2"/>
			<circle cx="80" cy="14" r="1.5"/><circle cx="96" cy="48" r="1.1"/>
			<circle cx="160" cy="18" r="1.4"/><circle cx="182" cy="44" r="1.7"/>
			<circle cx="206" cy="24" r="1.2"/><circle cx="46" cy="52" r="1"/>
			<circle cx="216" cy="50" r="1.3"/><circle cx="18" cy="38" r="1.1"/>
		</g>
		<path d="M14 30h26M200 38h26" stroke="var(--line, rgba(20,18,23,.12))" stroke-width="1"/>
	</svg>

	<p class="cosmic__lede"><?php esc_html_e( 'Ano kaya ang nakalaan sa iyo ng mga bituin?', 'ang-bantayog' ); ?></p>

	<!-- DAILY COSMIC MESSAGE -->
	<p class="cosmic__daily" data-cosmic-daily hidden>
		<span class="cosmic__daily-tag"><?php esc_html_e( 'Mensahe ngayong araw', 'ang-bantayog' ); ?></span>
		<span data-cosmic-daily-text></span>
	</p>

	<!-- PICKER -->
	<form class="cosmic__form" data-cosmic-form novalidate>
		<div class="cosmic__field cosmic__field--wide">
			<label for="cosmicSign"><?php esc_html_e( 'Iyong Sagisag', 'ang-bantayog' ); ?></label>
			<select id="cosmicSign" name="sign" data-cosmic-sign>
				<?php foreach ( $ab_cosmic_signs as $ab_key => $ab_sign ) : ?>
					<option value="<?php echo esc_attr( $ab_key ); ?>">
						<?php echo esc_html( $ab_sign[0] . '  ' . $ab_sign[1] . ' · ' . $ab_sign[2] ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="cosmic__field">
			<label for="cosmicMonth"><?php esc_html_e( 'Buwan', 'ang-bantayog' ); ?></label>
			<select id="cosmicMonth" name="month" data-cosmic-month>
				<?php foreach ( $ab_cosmic_months as $ab_i => $ab_month ) : ?>
					<option value="<?php echo esc_attr( $ab_i + 1 ); ?>"<?php selected( $ab_i + 1, $ab_cosmic_mon ); ?>>
						<?php echo esc_html( $ab_month ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>

		<div class="cosmic__field">
			<label for="cosmicYear"><?php esc_html_e( 'Taon', 'ang-bantayog' ); ?></label>
			<select id="cosmicYear" name="year" data-cosmic-year>
				<?php for ( $ab_y = 2026; $ab_y <= $ab_cosmic_year + 4; $ab_y++ ) : ?>
					<option value="<?php echo esc_attr( $ab_y ); ?>"<?php selected( $ab_y, $ab_cosmic_year ); ?>>
						<?php echo esc_html( $ab_y ); ?>
					</option>
				<?php endfor; ?>
			</select>
		</div>

		<button type="submit" class="cosmic__go" data-cosmic-go>
			<?php esc_html_e( 'Tingnan ang Kapalaran', 'ang-bantayog' ); ?>
		</button>
	</form>

	<!-- RESULT -->
	<div class="cosmic__result" data-cosmic-result hidden aria-live="polite">

		<div class="cosmic__head">
			<span class="cosmic__glyph" data-cosmic-glyph aria-hidden="true"></span>
			<span class="cosmic__who">
				<strong data-cosmic-name></strong>
				<small data-cosmic-when></small>
			</span>
			<button type="button" class="cosmic__fav" data-cosmic-fav
				aria-pressed="false" title="<?php esc_attr_e( 'Itabi ang sagisag na ito', 'ang-bantayog' ); ?>">
				<span aria-hidden="true">★</span>
				<span class="screen-reader-text"><?php esc_html_e( 'Itabi ang sagisag na ito', 'ang-bantayog' ); ?></span>
			</button>
		</div>

		<!-- Eleven sections: seven expandable readings, then four lucky facts. -->
		<div class="cosmic__sections">
			<?php foreach ( $ab_cosmic_fields as $ab_field => $ab_meta ) : ?>
				<details class="cosmic__sec" data-cosmic-sec="<?php echo esc_attr( $ab_field ); ?>"<?php echo 'overall' === $ab_field ? ' open' : ''; ?>>
					<summary>
						<span class="cosmic__sec-ico" aria-hidden="true"><?php echo esc_html( $ab_meta[1] ); ?></span>
						<span class="cosmic__sec-label"><?php echo esc_html( $ab_meta[0] ); ?></span>
					</summary>
					<p data-cosmic-text></p>
				</details>
			<?php endforeach; ?>
		</div>

		<ul class="cosmic__lucky">
			<li>
				<span class="cosmic__lucky-k"><?php esc_html_e( 'Kulay', 'ang-bantayog' ); ?></span>
				<span class="cosmic__lucky-v">
					<i class="cosmic__swatch" data-cosmic-swatch aria-hidden="true"></i>
					<span data-cosmic-color></span>
				</span>
			</li>
			<li>
				<span class="cosmic__lucky-k"><?php esc_html_e( 'Numero', 'ang-bantayog' ); ?></span>
				<span class="cosmic__lucky-v" data-cosmic-number></span>
			</li>
			<li>
				<span class="cosmic__lucky-k"><?php esc_html_e( 'Araw', 'ang-bantayog' ); ?></span>
				<span class="cosmic__lucky-v" data-cosmic-day></span>
			</li>
		</ul>

		<blockquote class="cosmic__aff">
			<span class="cosmic__lucky-k"><?php esc_html_e( 'Panata ngayong buwan', 'ang-bantayog' ); ?></span>
			<p data-cosmic-aff></p>
		</blockquote>

		<div class="cosmic__tools">
			<button type="button" data-cosmic-color-roll>
				<?php esc_html_e( 'Ibang kulay', 'ang-bantayog' ); ?>
			</button>
			<button type="button" data-cosmic-copy>
				<?php esc_html_e( 'Kopyahin', 'ang-bantayog' ); ?>
			</button>
			<button type="button" data-cosmic-share>
				<?php esc_html_e( 'Ibahagi', 'ang-bantayog' ); ?>
			</button>
		</div>

		<p class="cosmic__msg" data-cosmic-msg role="status" hidden></p>

		<button type="button" class="cosmic__again" data-cosmic-again>
			<?php esc_html_e( 'Pumili ng ibang sagisag', 'ang-bantayog' ); ?>
		</button>
	</div>

	<p class="cosmic__note">
		<?php esc_html_e( 'Para sa libangan at pagninilay lamang. Hindi ito hula, payong medikal, o payong pampinansyal.', 'ang-bantayog' ); ?>
	</p>
</div>
