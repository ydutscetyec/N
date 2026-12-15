<?php
/**
 * Template Name: Homepage
 * Description: A dense, multi-column news portal homepage for Ang Bantayog.
 */

get_header();

$used = array();

/**
 * Collect post IDs from a query so later sections can exclude them.
 */
function angbantayog_mark_used( $query, &$used ) {
	if ( $query && ! empty( $query->posts ) ) {
		$used = array_merge( $used, wp_list_pluck( $query->posts, 'ID' ) );
	}
}

/**
 * Pull the first oEmbed iframe out of a post's content.
 */
function angbantayog_first_embed( $post_id ) {
	$content = apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) );
	if ( preg_match( '/<iframe[^>]*>.*?<\/iframe>/is', $content, $m ) ) {
		return $m[0];
	}
	return '';
}

/* -------------------------------------------------------------------------
   QUERIES
   ------------------------------------------------------------------------- */

$daglian = angbantayog_feed( 5 );

/** PANGUNAHING ISTORYA (Manual Selection) */
$lead = new WP_Query( array(
	'posts_per_page' => 3,
	'meta_key'       => '_angbantayog_pangunahing',
	'meta_value'     => '1',
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );
angbantayog_mark_used( $lead, $used );

/** PINILI NG EDITOR (Manual Selection) */
$picks = new WP_Query( array(
	'posts_per_page' => 2,
	'meta_key'       => '_angbantayog_pinili',
	'meta_value'     => '1',
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );
angbantayog_mark_used( $picks, $used );

/** KUWENTONG SIKAT (Manual Selection) */
/* Six, not five: the column is stretched to match the height of the lead
   slider beside it, and five stories leave 121px of it empty. A sixth fills
   that with an actual story instead of padding. WP_Query simply returns
   fewer if fewer are ticked. */
$sikat = new WP_Query( array(
	'posts_per_page' => 6,
	'meta_key'       => '_angbantayog_sikat',
	'meta_value'     => '1',
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );

$balita = angbantayog_section_query( 'balita', 5 );
angbantayog_mark_used( $balita, $used );

$lente = angbantayog_section_query( 'multimedia', 1 );
angbantayog_mark_used( $lente, $used );

/** DRIFT WALL — the sidebar marquee beside Multimedia. Deliberately not
 *  marked used: it is a repeat-friendly block, and claiming a dozen posts
 *  here would starve Mga Nakaligtaan further down the page. */
$drift = angbantayog_feed( 12, $used );
if ( $drift->post_count < 5 ) {
	// A young site runs out of unused posts quickly, and a four-card wall
	// loops too obviously, so fall back to the full recent feed.
	$drift = angbantayog_feed( 12 );
}

/** OPINYON — includes parent "Opinyon" plus child categories "Editoryal" and "Kolumn" */
$opinyon_parent = get_category_by_slug( 'opinyon' );
$opinyon_cat_ids = array();
if ( $opinyon_parent ) {
	$opinyon_cat_ids[] = $opinyon_parent->term_id;
	$opinyon_children = get_categories( array(
		'parent'     => $opinyon_parent->term_id,
		'hide_empty' => false,
	) );
	foreach ( $opinyon_children as $child ) {
		$opinyon_cat_ids[] = $child->term_id;
	}
}
$opinyon = new WP_Query( array(
	'posts_per_page' => 4,
	'category__in'   => $opinyon_cat_ids,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );
angbantayog_mark_used( $opinyon, $used );

$lathalain = angbantayog_section_query( 'lathalain', 5 );
angbantayog_mark_used( $lathalain, $used );

$isports = angbantayog_section_query( 'isports', 3 );
angbantayog_mark_used( $isports, $used );

/** NAPAPANAHON (Manual Selection) */
$bago = new WP_Query( array(
	'posts_per_page' => 4,
	'meta_key'       => '_angbantayog_napapanahon',
	'meta_value'     => '1',
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );

/** LAGANAP (Manual Selection) */
$laganap = new WP_Query( array(
	'posts_per_page' => 4,
	'meta_key'       => '_angbantayog_laganap',
	'meta_value'     => '1',
	'orderby'        => 'date',
	'order'          => 'DESC',
	'no_found_rows'  => true,
) );

$latest = angbantayog_feed( 5 );

/** Anything the page has not shown yet. */
/**
 * MGA NAKALIGTAAN — rows of five that slide to the next five.
 *
 * Stories not already used higher up come first, then the pool is topped
 * up from the rest: this only used to fall back when nothing at all was
 * left, so a site with a dozen posts showed two cards in a five-column
 * row and three holes. A story the reader has already scrolled past
 * beats a gap.
 */
$nak_pool = angbantayog_feed( ANGBANTAYOG_NAK_MAX, $used )->posts;
if ( count( $nak_pool ) < ANGBANTAYOG_NAK_MAX ) {
	$nak_pool = array_merge(
		$nak_pool,
		angbantayog_feed( ANGBANTAYOG_NAK_MAX - count( $nak_pool ), wp_list_pluck( $nak_pool, 'ID' ) )->posts
	);
}
$nak_pool  = angbantayog_nak_pool( $nak_pool );
$nak_steps = count( $nak_pool ) > ANGBANTAYOG_NAK_VISIBLE ? count( $nak_pool ) : 0;
?>

<main class="home">

	<?php
	/*
	 * The homepage had no <h1> at all -- every section is an <h2>, so search
	 * engines and screen readers had nothing naming the page. The masthead
	 * shows this text already, so it is hidden visually rather than repeated.
	 */
	?>
	<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?> &mdash; <?php bloginfo( 'description' ); ?></h1>

	<!-- DAGLIAN (Breaking News Ticker) -->
	<section class="daglian" aria-label="<?php esc_attr_e( 'Pinakabagong balita', 'ang-bantayog' ); ?>">
		<div class="container daglian__inner">
			<span class="daglian__tag"><?php esc_html_e( 'DAGLIAN', 'ang-bantayog' ); ?></span>
			<div class="daglian__viewport">
				<div class="daglian__track" id="daglianTrack">
					<?php if ( $daglian->have_posts() ) : while ( $daglian->have_posts() ) : $daglian->the_post(); ?>
						<a class="daglian__item" href="<?php the_permalink(); ?>">
							<span class="daglian__dot" aria-hidden="true"></span>
							<?php the_title(); ?>
						</a>
					<?php endwhile; wp_reset_postdata(); else : ?>
						<span class="daglian__item"><?php esc_html_e( 'Maligayang pagdating sa digital home ng ANG BANTAYOG.', 'ang-bantayog' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<!-- LEAD GRID (Pangunahing Istorya, Pinili ng Editor, Kuwentong Sikat) -->
	<section class="container lead-grid" aria-label="<?php esc_attr_e( 'Mga pangunahing kuwento', 'ang-bantayog' ); ?>">

		<div class="lead-main">
			<div class="band-head">
				<h2><?php esc_html_e( 'Pangunahing Istorya', 'ang-bantayog' ); ?></h2>
				<div class="slider-nav">
					<button class="slider-btn" data-slider="lead" data-dir="prev" aria-label="<?php esc_attr_e( 'Naunang kuwento', 'ang-bantayog' ); ?>">&#8249;</button>
					<button class="slider-btn" data-slider="lead" data-dir="next" aria-label="<?php esc_attr_e( 'Susunod na kuwento', 'ang-bantayog' ); ?>">&#8250;</button>
				</div>
			</div>
			<div class="slider" data-slider-track="lead" data-autoplay="6000">
				<?php if ( $lead->have_posts() ) : $i = 0; while ( $lead->have_posts() ) : $lead->the_post(); ?>
					<article class="hero-card slide<?php echo 0 === $i ? ' is-active' : ''; ?>">
						<a class="hero-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php angbantayog_post_thumb( get_the_ID(), 'angbantayog-featured', $i, '' ); ?>
						</a>
						<div class="hero-card__body">
							<p class="tag-row">
								<?php foreach ( angbantayog_badge_labels( get_the_ID() ) as $label ) : ?>
									<span class="tag tag--solid"><?php echo esc_html( $label ); ?></span>
								<?php endforeach; ?>
								<span class="tag"><?php esc_html_e( 'Pangunahing Istorya', 'ang-bantayog' ); ?></span>
							</p>
							<h3 class="hero-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p class="byline"><?php echo esc_html( get_the_author() ); ?> &middot; <?php echo esc_html( get_the_date() ); ?> &middot; <?php echo esc_html( angbantayog_reading_time( get_the_ID() ) ); ?></p>
						</div>
					</article>
				<?php $i++; endwhile; wp_reset_postdata(); else : ?>
					<article class="hero-card slide is-active">
						<div class="hero-card__media"><img src="<?php echo esc_url( angbantayog_fallback_thumb( 0 ) ); ?>" alt="" /></div>
						<div class="hero-card__body">
							<p class="tag-row"><span class="tag tag--solid"><?php esc_html_e( 'Balita', 'ang-bantayog' ); ?></span></p>
							<h3 class="hero-card__title"><?php esc_html_e( 'Wala pang nailathalang kuwento', 'ang-bantayog' ); ?></h3>
							<p class="byline"><?php esc_html_e( 'I-check ang "Pangunahing Istorya" sa post editor para lumabas dito.', 'ang-bantayog' ); ?></p>
						</div>
					</article>
				<?php endif; ?>
			</div>
		</div>

		<div class="lead-picks">
			<div class="band-head"><h2><?php esc_html_e( 'Mga Pinili ng Editor', 'ang-bantayog' ); ?></h2></div>
			<?php if ( $picks->have_posts() ) : $i = 1; while ( $picks->have_posts() ) : $picks->the_post(); ?>
				<article class="pick-card">
					<a class="pick-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
						<?php angbantayog_post_thumb( get_the_ID(), 'angbantayog-wide', $i, '' ); ?>
					</a>
					<div class="pick-card__body">
						<p class="tag-row">
							<?php foreach ( angbantayog_badge_labels( get_the_ID() ) as $label ) : ?>
								<span class="tag tag--solid"><?php echo esc_html( $label ); ?></span>
							<?php endforeach; ?>
							<span class="tag"><?php esc_html_e( 'Pinili ng Editor', 'ang-bantayog' ); ?></span>
						</p>
						<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<p class="byline"><?php echo esc_html( get_the_author() ); ?> &middot; <?php echo esc_html( get_the_date() ); ?></p>
					</div>
				</article>
			<?php $i++; endwhile; wp_reset_postdata(); else : ?>
				<article class="pick-card pick-card--empty">
					<div class="pick-card__body">
						<h3><?php esc_html_e( 'Wala pang pinili ang editor', 'ang-bantayog' ); ?></h3>
						<p class="byline"><?php esc_html_e( 'I-check ang "Pinili ng Editor" sa post editor para lumabas dito.', 'ang-bantayog' ); ?></p>
					</div>
				</article>
			<?php endif; ?>
		</div>

		<div class="lead-sikat">
			<div class="band-head"><h2><?php esc_html_e( 'Kuwentong Sikat', 'ang-bantayog' ); ?></h2></div>
			<ol class="rank-list">
				<?php if ( $sikat->have_posts() ) : $i = 1; while ( $sikat->have_posts() ) : $sikat->the_post(); ?>
					<li class="rank">
						<span class="rank__num" aria-hidden="true"><?php echo esc_html( $i ); ?></span>
						<a class="rank__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
							<?php /* shown at 62px -- 'thumbnail' is a core size, always generated, so this needs no regeneration */ ?>
							<?php angbantayog_post_thumb( get_the_ID(), 'thumbnail', $i, '' ); ?>
						</a>
						<div class="rank__body">
							<p class="eyebrow"><?php echo esc_html( implode( ', ', angbantayog_badge_labels( get_the_ID() ) ) ); ?></p>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						</div>
					</li>
				<?php $i++; endwhile; wp_reset_postdata(); else : ?>
					<li class="rank rank--empty"><?php esc_html_e( 'I-check ang "Kuwentong Sikat" sa post editor para lumabas dito.', 'ang-bantayog' ); ?></li>
				<?php endif; ?>
			</ol>
		</div>

	</section>

	<!-- BALITA SECTION -->
	<section class="container band" id="balita">
		<div class="band-head">
			<h2><?php esc_html_e( 'Balita', 'ang-bantayog' ); ?></h2>
			<a class="band-more" href="<?php echo esc_url( angbantayog_section_url( 'balita' ) ); ?>"><?php esc_html_e( 'Tingnan lahat', 'ang-bantayog' ); ?></a>
		</div>
		<div class="card-row">
			<?php if ( $balita->have_posts() ) : $i = 0; while ( $balita->have_posts() ) : $balita->the_post(); ?>
				<article class="card">
					<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
						<?php angbantayog_post_thumb( get_the_ID(), 'angbantayog-wide', $i, '' ); ?>
						<span class="tag tag--solid tag--pinned"><?php esc_html_e( 'Balita', 'ang-bantayog' ); ?></span>
					</a>
					<h3 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<p class="byline"><?php echo esc_html( get_the_author() ); ?> &middot; <?php echo esc_html( get_the_date() ); ?></p>
				</article>
			<?php $i++; endwhile; wp_reset_postdata(); else : ?>
				<p class="empty"><?php esc_html_e( 'Wala pang artikulo sa Balita. Gumawa ng post at itakda ang category nito sa "Balita".', 'ang-bantayog' ); ?></p>
			<?php endif; ?>
		</div>
	</section>

	<!-- PORTAL (Multimedia, Opinyon, Lathalain, Isports) -->
	<div class="container portal">

		<div class="portal__main">

			<!-- MULTIMEDIA -->
			<section class="band band--first" id="multimedia">
				<div class="band-head">
					<h2><?php esc_html_e( 'Multimedia', 'ang-bantayog' ); ?></h2>
					<a class="band-more" href="<?php echo esc_url( angbantayog_section_url( 'multimedia' ) ); ?>"><?php esc_html_e( 'Lahat', 'ang-bantayog' ); ?></a>
				</div>
				<?php if ( $lente->have_posts() ) : while ( $lente->have_posts() ) : $lente->the_post(); ?>
					<?php
					$video    = angbantayog_youtube_id( get_the_ID() );
					$embed    = $video ? '' : angbantayog_first_embed( get_the_ID() );
					$is_short = false !== strpos( get_post_field( 'post_content', get_the_ID() ), '/shorts/' );
					?>
					<article class="lente-card">
						<?php if ( $video ) : ?>
							<?php
							/*
							 * The poster frame, not the player. The embed used to load on
							 * every homepage view, which pulls in the YouTube player for a
							 * video most readers never press play on; this loads one image
							 * instead and swaps in the iframe on click.
							 */
							?>
							<div class="lente-card__embed<?php echo $is_short ? ' lente-card__embed--portrait' : ''; ?>">
								<button type="button" class="yt-facade" data-yt="<?php echo esc_attr( $video ); ?>"
									aria-label="<?php echo esc_attr( sprintf( __( 'Panoorin: %s', 'ang-bantayog' ), get_the_title() ) ); ?>">
									<img src="<?php echo esc_url( angbantayog_youtube_thumb( $video ) ); ?>"
										data-yt-fallback="<?php echo esc_url( angbantayog_youtube_thumb( $video, 'hqdefault' ) ); ?>"
										alt="" />
									<span class="play" aria-hidden="true"></span>
								</button>
							</div>
						<?php elseif ( $embed ) : ?>
							<div class="lente-card__embed<?php echo $is_short ? ' lente-card__embed--portrait' : ''; ?>">
								<?php echo wp_kses_post( $embed ); ?>
							</div>
						<?php else : ?>
							<a class="lente-card__media" href="<?php the_permalink(); ?>">
								<?php angbantayog_post_thumb( get_the_ID(), 'angbantayog-featured', 4, '' ); ?>
								<span class="play" aria-hidden="true"></span>
							</a>
						<?php endif; ?>
						<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<p class="byline"><?php echo esc_html( get_the_author() ); ?> &middot; <?php echo esc_html( get_the_date() ); ?></p>
					</article>
				<?php endwhile; wp_reset_postdata(); else : ?>
					<article class="lente-card">
						<div class="lente-card__media">
							<img src="<?php echo esc_url( angbantayog_fallback_thumb( 4 ) ); ?>" alt="" />
							<span class="play" aria-hidden="true"></span>
						</div>
						<h3><?php esc_html_e( 'Wala pang multimedia na nailathala', 'ang-bantayog' ); ?></h3>
						<p class="byline"><?php esc_html_e( 'Itakda ang category ng isang post sa "Multimedia" para lumabas ito rito.', 'ang-bantayog' ); ?></p>
					</article>
				<?php endif; ?>
			</section>

			<!-- OPINYON & LATHALAIN GRID -->
			<section class="kolum-grid">

				<div class="kolum" id="opinyon">
					<div class="band-head">
						<h2><?php esc_html_e( 'Opinyon', 'ang-bantayog' ); ?></h2>
						<a class="band-more" href="<?php echo esc_url( angbantayog_section_url( 'opinyon' ) ); ?>"><?php esc_html_e( 'Lahat', 'ang-bantayog' ); ?></a>
					</div>
					<?php
					angbantayog_kolum_slider(
						$opinyon,
						__( 'Wala pang opinyon na nailathala.', 'ang-bantayog' )
					);
					?>
				</div>

				<div class="kolum" id="lathalain">
					<div class="band-head">
						<h2><?php esc_html_e( 'Lathalain', 'ang-bantayog' ); ?></h2>
						<a class="band-more" href="<?php echo esc_url( angbantayog_section_url( 'lathalain' ) ); ?>"><?php esc_html_e( 'Lahat', 'ang-bantayog' ); ?></a>
					</div>
					<?php
					angbantayog_kolum_slider(
						$lathalain,
						__( 'Wala pang lathalain na nailathala.', 'ang-bantayog' )
					);
					?>
				</div>

				<!-- TABS (Napapanahon & Laganap) -->
				<div class="tabs" id="sideTabs">
					<div class="tabs__bar" role="tablist">
						<button class="tabs__btn is-active" role="tab" aria-selected="true" aria-controls="tab-bago" id="btn-bago"><?php esc_html_e( 'Napapanahon', 'ang-bantayog' ); ?></button>
						<button class="tabs__btn" role="tab" aria-selected="false" aria-controls="tab-laganap" id="btn-laganap"><?php esc_html_e( 'Laganap', 'ang-bantayog' ); ?></button>
					</div>
					<div class="tabs__panel is-active" id="tab-bago" role="tabpanel" aria-labelledby="btn-bago" data-side-rotator="2" data-autoplay="4500">
						<?php if ( $bago->have_posts() ) : $i = 1; while ( $bago->have_posts() ) : $bago->the_post(); ?>
							<article class="side-item">
								<a class="side-item__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php angbantayog_post_thumb( get_the_ID(), 'thumbnail', $i, '' ); ?></a>
								<div>
									<p class="eyebrow"><?php echo esc_html( implode( ', ', angbantayog_badge_labels( get_the_ID() ) ) ); ?></p>
									<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
								</div>
							</article>
						<?php $i++; endwhile; wp_reset_postdata(); else : ?>
							<p class="empty"><?php esc_html_e( 'I-check ang "Napapanahon" sa post editor para lumabas dito.', 'ang-bantayog' ); ?></p>
						<?php endif; ?>
					</div>
					<div class="tabs__panel" id="tab-laganap" role="tabpanel" aria-labelledby="btn-laganap" data-side-rotator="2" data-autoplay="4500" hidden>
						<?php if ( $laganap->have_posts() ) : $i = 2; while ( $laganap->have_posts() ) : $laganap->the_post(); ?>
							<article class="side-item">
								<a class="side-item__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php angbantayog_post_thumb( get_the_ID(), 'thumbnail', $i, '' ); ?></a>
								<div>
									<p class="eyebrow"><?php echo esc_html( implode( ', ', angbantayog_badge_labels( get_the_ID() ) ) ); ?></p>
									<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
								</div>
							</article>
						<?php $i++; endwhile; wp_reset_postdata(); else : ?>
							<p class="empty"><?php esc_html_e( 'I-check ang "Laganap" sa post editor para lumabas dito.', 'ang-bantayog' ); ?></p>
						<?php endif; ?>
					</div>
				</div>

			</section>

			<!-- WEATHER BANNER -->
			<?php
			/*
			 * Markup lives in angbantayog_weather_banner_html() so the REST
			 * route can return exactly the same thing: the banner refreshes
			 * itself in place without this template and the endpoint drifting
			 * apart.
			 */
			echo angbantayog_weather_banner_html(); // phpcs:ignore WordPress.Security.EscapeOutput
			?>

			<!-- OIL PRICE STRIP -->
			<?php
			/* Same arrangement as the weather banner above: the markup lives
			   in a function so the REST route serves exactly the same thing
			   and the two cannot drift apart. Returns an empty string when
			   there is nothing to show. */
			echo angbantayog_oil_strip_html(); // phpcs:ignore WordPress.Security.EscapeOutput
			?>

			<!-- ISPORTS -->
			<section class="band" id="isports">
				<div class="band-head">
					<h2><?php esc_html_e( 'Isports', 'ang-bantayog' ); ?></h2>
					<div class="slider-nav">
						<button class="slider-btn" data-slider="isports" data-dir="prev" aria-label="<?php esc_attr_e( 'Naunang kuwento', 'ang-bantayog' ); ?>">&#8249;</button>
						<button class="slider-btn" data-slider="isports" data-dir="next" aria-label="<?php esc_attr_e( 'Susunod na kuwento', 'ang-bantayog' ); ?>">&#8250;</button>
					</div>
				</div>
				<div class="slider" data-slider-track="isports">
					<?php if ( $isports->have_posts() ) : $i = 0; while ( $isports->have_posts() ) : $isports->the_post(); ?>
						<article class="hero-card hero-card--wide slide<?php echo 0 === $i ? ' is-active' : ''; ?>">
							<a class="hero-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
								<?php angbantayog_post_thumb( get_the_ID(), 'angbantayog-featured', $i + 3, '' ); ?>
							</a>
							<div class="hero-card__body">
								<p class="tag-row"><span class="tag tag--solid"><?php esc_html_e( 'Isports', 'ang-bantayog' ); ?></span></p>
								<h3 class="hero-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
								<p class="byline"><?php echo esc_html( get_the_author() ); ?> &middot; <?php echo esc_html( get_the_date() ); ?></p>
							</div>
						</article>
					<?php $i++; endwhile; wp_reset_postdata(); else : ?>
						<article class="hero-card hero-card--wide slide is-active">
							<div class="hero-card__media"><img src="<?php echo esc_url( angbantayog_fallback_thumb( 3 ) ); ?>" alt="" /></div>
							<div class="hero-card__body">
								<p class="tag-row"><span class="tag tag--solid"><?php esc_html_e( 'Isports', 'ang-bantayog' ); ?></span></p>
								<h3 class="hero-card__title"><?php esc_html_e( 'Wala pang balitang isports', 'ang-bantayog' ); ?></h3>
							</div>
						</article>
					<?php endif; ?>
				</div>
			</section>

			<!-- PATNUGUTAN GIF BANNER -->
			<section class="patnugutan-banner" aria-label="<?php esc_attr_e( 'Patnugutan', 'ang-bantayog' ); ?>">
				<div class="container">
					<img src="<?php echo esc_url( angbantayog_asset_url( 'assets/patnugutan.gif' ) ); ?>" 
						 alt="<?php esc_attr_e( 'Patnugutan - Ang Bantayog', 'ang-bantayog' ); ?>" 
						 loading="lazy" 
						 class="patnugutan__image" />
				</div>
			</section>

		</div>

		<!-- SIDEBAR (Karagdagang Basahin) -->
		<aside class="portal__side" aria-label="<?php esc_attr_e( 'Karagdagang basahin', 'ang-bantayog' ); ?>">
			<div class="portal__rail">

				<!-- DRIFT WALL -->
			<?php angbantayog_drift_wall( $drift ); ?>

			<!-- PROMO BLOCK -->
				<div class="promo">
					<img class="promo__seal" src="<?php echo esc_url( angbantayog_asset_url( 'assets/ang-bantayog-seal.png' ) ); ?>" alt="" />
					<p class="promo__kicker"><?php esc_html_e( 'Tinig ng mag-aaral', 'ang-bantayog' ); ?></p>
					<blockquote class="promo__quote"><?php esc_html_e( 'Ang pahayagan ng paaralan ay hindi palamuti. Ito ay boses, tala, at tungkulin.', 'ang-bantayog' ); ?></blockquote>
					<a class="promo__dspc" href="<?php echo esc_url( angbantayog_section_url( 'opinyon' ) ); ?>">
						<img src="<?php echo esc_url( angbantayog_asset_url( 'assets/dspc-na.gif' ) ); ?>" 
							alt="<?php esc_attr_e( 'DSPC Na!', 'ang-bantayog' ); ?>" 
							loading="lazy" />
					</a>
				</div>

				<!-- HANAPIN ANG SALITA (Word Search) -->
				<div class="rail-block hanapin-salita">
					<h3 class="rail-block__title"><?php esc_html_e( 'Hanapin ang Salita', 'ang-bantayog' ); ?></h3>
					<a href="<?php echo esc_url( angbantayog_asset_url( 'assets/hanapin-salita.gif' ) ); ?>" 
						class="hanapin-salita__image" 
						target="_blank" 
						rel="noopener">
						<img src="<?php echo esc_url( angbantayog_asset_url( 'assets/hanapin-salita.gif' ) ); ?>" 
							 alt="<?php esc_attr_e( 'Hanapin ang Salita - Word Search Puzzle', 'ang-bantayog' ); ?>" 
							 loading="lazy" />
					</a>
				</div>

				<!-- CURRENCY EXCHANGE WIDGET -->
				<div class="rail-block currency-exchange">
					<h3 class="rail-block__title" style="margin-bottom: 15px;">💱 Currency Exchange</h3>
					
					<?php /* Styling lives in style.css section 27, built from the theme
					   variables so dark mode and the per-section accent come free. */ ?>

					<div class="exchange-grid">
						<div class="input-group">
							<label for="amount">Amount</label>
							<input type="number" id="amount" value="1" min="0" step="any">
						</div>
						<div class="input-group">
							<label for="fromCurrency">From</label>
							<select id="fromCurrency">
								<option value="USD" selected>USD · Dolyar</option>
								<option value="PHP">PHP · Piso</option>
								<option value="EUR">EUR · Euro</option>
								<option value="JPY">JPY · Yen</option>
								<option value="SGD">SGD · Dolyar SG</option>
							</select>
						</div>
						<div class="input-group">
							<label for="toCurrency">To</label>
							<select id="toCurrency">
								<option value="USD">USD · Dolyar</option>
								<option value="PHP" selected>PHP · Piso</option>
								<option value="EUR">EUR · Euro</option>
								<option value="JPY">JPY · Yen</option>
								<option value="SGD">SGD · Dolyar SG</option>
							</select>
						</div>
						<button id="convertBtn" class="convert-btn">Convert</button>
					</div>

					<div id="resultDisplay" class="result-display">
						<span class="loading">Fetching live rates...</span>
					</div>
					<p id="updateInfo" class="update-info">Rates update in real-time</p>

					<script>
					document.addEventListener('DOMContentLoaded', () => {
						const amountInput = document.getElementById('amount');
						const fromSelect = document.getElementById('fromCurrency');
						const toSelect = document.getElementById('toCurrency');
						const convertBtn = document.getElementById('convertBtn');
						const resultDisplay = document.getElementById('resultDisplay');
						const updateInfo = document.getElementById('updateInfo');

						let exchangeRates = {};
						const baseCurrency = 'USD';

						async function fetchRates() {
							resultDisplay.innerHTML = '<span class="loading">Fetching live rates...</span>';
							try {
								const response = await fetch(`https://api.exchangerate-api.com/v4/latest/${baseCurrency}`);
								const data = await response.json();
								exchangeRates = data.rates;
								
								const now = new Date();
								updateInfo.textContent = `Updated: ${now.toLocaleTimeString()}`;
								convertCurrency();
							} catch (error) {
								resultDisplay.innerHTML = '<span style="color:red; font-size:0.8rem;">Error fetching rates.</span>';
							}
						}

						function convertCurrency() {
							const amount = parseFloat(amountInput.value);
							const from = fromSelect.value;
							const to = toSelect.value;

							if (isNaN(amount) || amount <= 0) {
								resultDisplay.innerHTML = '<span style="font-size:0.9rem;">Enter amount</span>';
								return;
							}

							if (!exchangeRates[from] || !exchangeRates[to]) return;

							const amountInBase = amount / exchangeRates[from];
							const convertedAmount = amountInBase * exchangeRates[to];
							const rate = (1 / exchangeRates[from]) * exchangeRates[to];

							resultDisplay.innerHTML = `
								<div class="result-amount">${convertedAmount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${to}</div>
								<div class="result-rate">1 ${from} = ${rate.toFixed(4)} ${to}</div>
							`;
						}

						convertBtn.addEventListener('click', convertCurrency);
						amountInput.addEventListener('input', convertCurrency);
						fromSelect.addEventListener('change', convertCurrency);
						toSelect.addEventListener('change', convertCurrency);

						fetchRates();
						setInterval(fetchRates, 600000); // Update every 10 minutes
					});
					</script>
				</div>
				<!-- END CURRENCY EXCHANGE WIDGET -->

				<!-- COSMIC CORNER -->
				<?php get_template_part( 'cosmic-corner' ); ?>
				<!-- END COSMIC CORNER -->

			</div>
		</aside>

	</div>

	<!-- NAKALIGTAAN (Missed Articles) -->
	<section class="container band" id="nakaligtaan"<?php echo $nak_steps ? ' data-row-slider data-autoplay="3000"' : ''; ?>>
		<div class="band-head">
			<h2><?php esc_html_e( 'Mga Nakaligtaan', 'ang-bantayog' ); ?></h2>
			<?php if ( $nak_steps ) : ?>
				<div class="row-slider__dots">
					<?php for ( $n = 0; $n < $nak_steps; $n++ ) : ?>
						<button type="button" class="row-slider__dot<?php echo 0 === $n ? ' is-active' : ''; ?>"
							data-slide-to="<?php echo (int) $n; ?>"
							aria-label="<?php echo esc_attr( sprintf( __( 'Artikulo %d', 'ang-bantayog' ), $n + 1 ) ); ?>"></button>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $nak_pool ) : ?>
			<div class="row-slider">
				<div class="row-slider__track">
					<?php
					global $post;
					$i = 0;
					/*
					 * Twice through when the row slides: the second set is what
					 * fills the view as the last cards step off, so the wrap has
					 * nothing to rewind past. Hidden from assistive tech and out
					 * of the tab order, being the same articles again.
					 */
					$passes = $nak_steps ? 2 : 1;
					for ( $pass = 0; $pass < $passes; $pass++ ) :
						$clone = ( $pass > 0 );
						foreach ( $nak_pool as $entry ) :
							$post = $entry;
							setup_postdata( $post );
							?>
							<article class="card"<?php echo $clone ? ' data-clone="1" aria-hidden="true"' : ''; ?>>
								<a class="card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
									<?php angbantayog_post_thumb( get_the_ID(), 'angbantayog-wide', $i + 2, '' ); ?>
									<span class="tag tag--solid tag--pinned"><?php echo esc_html( implode( ', ', angbantayog_badge_labels( get_the_ID() ) ) ); ?></span>
								</a>
								<h3 class="card__title"><a href="<?php the_permalink(); ?>"<?php echo $clone ? ' tabindex="-1"' : ''; ?>><?php the_title(); ?></a></h3>
								<p class="byline"><?php echo esc_html( get_the_author() ); ?> &middot; <?php echo esc_html( get_the_date() ); ?></p>
							</article>
							<?php
							$i++;
						endforeach;
					endfor;
					wp_reset_postdata();
					?>
				</div>
			</div>
		<?php else : ?>
			<p class="empty"><?php esc_html_e( 'Wala pang ibang artikulo.', 'ang-bantayog' ); ?></p>
		<?php endif; ?>
	</section>

</main>

<?php get_footer(); ?>