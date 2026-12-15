<?php
/**
 * Ang Bantayog theme functions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ANGBANTAYOG_VERSION', '9.5' );

/**
 * Version a theme asset by its own modification time.
 *
 * The constant above never changes, so style.css?ver=9.5 stayed in every
 * visitor's cache forever and edits simply did not reach them until they
 * hard-reloaded. Keyed on filemtime, the URL changes the moment the file
 * does, and stays cacheable in between.
 */
function angbantayog_asset_version( $relative ) {
	$path = get_template_directory() . '/' . ltrim( $relative, '/' );
	return file_exists( $path ) ? (string) filemtime( $path ) : ANGBANTAYOG_VERSION;
}

/**
 * URL for a theme asset, stamped with the file's modification time.
 *
 * Images were being linked as bare URLs, so once a browser had cached one it
 * kept serving those bytes no matter how many times the file was replaced on
 * disk -- replacing patnugutan.gif changed nothing on screen until a hard
 * refresh. The ?v= stamp changes whenever the file does, so a new banner
 * appears the moment it is saved, and an unchanged one still caches forever.
 *
 * @param string $relative Path inside the theme, e.g. 'assets/patnugutan.gif'.
 * @return string
 */
function angbantayog_asset_url( $relative ) {
	$relative = ltrim( $relative, '/' );
	return add_query_arg(
		'v',
		angbantayog_asset_version( $relative ),
		get_template_directory_uri() . '/' . $relative
	);
}

/**
 * Theme setup
 */
function angbantayog_setup() {
	load_theme_textdomain( 'ang-bantayog', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'customize-selective-refresh-widgets' );

	set_post_thumbnail_size( 800, 500, true );
	add_image_size( 'angbantayog-featured', 1100, 620, true );
	add_image_size( 'angbantayog-wide', 700, 500, true );

	register_nav_menus( array(
		'primary' => __( 'Pangunahing Menu (Primary)', 'ang-bantayog' ),
	) );
}
add_action( 'after_setup_theme', 'angbantayog_setup' );

/**
 * Webfonts — Poppins (masthead, headlines, nav) and Inter (body). Poppins
 * is the geometric sans the SSLG banner is set in. The masthead weight is
 * pulled in separately, so a problem with that request cannot take the
 * body and headline faces down with it.
 */
function angbantayog_fonts() {
	wp_enqueue_style(
		'angbantayog-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400..700;1,400&family=Poppins:ital,wght@0,400;0,500;0,600;0,700;1,500&display=swap',
		array(),
		null
	);

	// The masthead weight, requested separately so a problem with this one
	// cannot take the body and headline fonts down with it. If it fails to
	// load, --masthead falls back to the Poppins above.
	wp_enqueue_style(
		'angbantayog-fonts-header',
		'https://fonts.googleapis.com/css2?family=Poppins:wght@800&display=swap',
		array(),
		null
	);
}
add_action( 'wp_enqueue_scripts', 'angbantayog_fonts', 5 );

/**
 * Resource hints for the font host.
 */
function angbantayog_font_preconnect( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type ) {
		$urls[] = array( 'href' => 'https://fonts.googleapis.com' );
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' => '' );
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'angbantayog_font_preconnect', 10, 2 );

/**
 * Enqueue styles and scripts
 */
function angbantayog_scripts() {
	wp_enqueue_style( 'ang-bantayog-style', get_stylesheet_uri(), array(), angbantayog_asset_version( 'style.css' ) );

	/* Cosmic Corner readings. 83 KB of pure data, so it is only queued on the
	   front page, where the widget renders.

	   It has to be a declared DEPENDENCY of script.js, not merely enqueued
	   alongside it: enqueue order alone does not guarantee print order, and
	   when this was a separate handle WordPress printed script.js first, so
	   window.ANGBANTAYOG_COSMIC did not exist yet and the Cosmic module bailed
	   out on every page load. Nor can it carry `defer` — a deferred script
	   runs after its non-deferred dependant, which recreates the same race. */
	$ab_script_deps = array();

	if ( is_front_page() ) {
		wp_enqueue_script(
			'ang-bantayog-cosmic-data',
			get_template_directory_uri() . '/assets/cosmic-data.js',
			array(),
			angbantayog_asset_version( 'assets/cosmic-data.js' ),
			true
		);
		$ab_script_deps[] = 'ang-bantayog-cosmic-data';
	}

	wp_enqueue_script( 'ang-bantayog-script', get_template_directory_uri() . '/script.js', $ab_script_deps, angbantayog_asset_version( 'script.js' ), true );

	// The weather banner polls this to refresh itself in place.
	wp_add_inline_script(
		'ang-bantayog-script',
		'window.angBantayogWeatherUrl = ' . wp_json_encode( esc_url_raw( rest_url( 'angbantayog/v1/weather' ) ) ) . ';',
		'before'
	);

	// So does the oil strip.
	wp_add_inline_script(
		'ang-bantayog-script',
		'window.angBantayogOilUrl = ' . wp_json_encode( esc_url_raw( rest_url( 'angbantayog/v1/oil' ) ) ) . ';',
		'before'
	);

	/* Live search. rest_url() is what builds this, not a hand-written path:
	   pretty permalinks are off on this install, so the real endpoint is
	   ?rest_route=/angbantayog/v1/search and a literal /wp-json/ URL would
	   404. The JS appends the term with URLSearchParams for the same reason. */
	wp_add_inline_script(
		'ang-bantayog-script',
		'window.angBantayogSearchUrl = ' . wp_json_encode( esc_url_raw( rest_url( 'angbantayog/v1/search' ) ) ) . ';',
		'before'
	);

}
add_action( 'wp_enqueue_scripts', 'angbantayog_scripts' );

/**
 * Register widget area
 */
function angbantayog_widgets_init() {
	register_sidebar( array(
		'name'          => __( 'Footer', 'ang-bantayog' ),
		'id'            => 'footer-1',
		'description'   => __( 'Widgets dito ay lalabas sa footer.', 'ang-bantayog' ),
		'before_widget' => '<div class="footer-widget">',
		'after_widget'  => '</div>',
		'before_title'  => '<h3>',
		'after_title'   => '</h3>',
	) );
}
add_action( 'widgets_init', 'angbantayog_widgets_init' );

/**
 * Fallback thumbnails
 */
function angbantayog_fallback_thumb( $index = 0 ) {
	$fallbacks = array(
		'article-1.svg', 'article-2.svg', 'article-3.svg',
		'article-4.svg', 'article-5.svg', 'article-6.svg',
	);
	$file = $fallbacks[ $index % count( $fallbacks ) ];
	return angbantayog_asset_url( 'assets/' . $file );
}

/**
 * Pull a YouTube video id out of a post's content.
 *
 * Reads the raw content rather than the filtered content: this runs for
 * every card on the homepage, and apply_filters('the_content') on a dozen
 * posts to find an eleven-character string is not a trade worth making.
 * Covers watch links, youtu.be, /embed/, /shorts/ and /live/.
 */
function angbantayog_youtube_id( $post_id ) {
	$content = get_post_field( 'post_content', $post_id );
	if ( ! $content ) {
		return '';
	}
	$pattern = '~(?:youtube(?:-nocookie)?\.com/(?:embed/|shorts/|live/|v/|watch\?(?:[^"\s]*&(?:amp;)?)?v=)|youtu\.be/)([A-Za-z0-9_-]{11})~i';
	if ( preg_match( $pattern, $content, $m ) ) {
		return $m[1];
	}
	return '';
}

/**
 * Poster frame for a YouTube video.
 *
 * maxresdefault only exists for videos uploaded above 720p, so the markup
 * carries hqdefault as a fallback and script.js swaps to it if the first
 * one 404s. hqdefault is the largest size YouTube generates for every
 * video without exception.
 */
function angbantayog_youtube_thumb( $video_id, $quality = 'maxresdefault' ) {
	return 'https://i.ytimg.com/vi/' . rawurlencode( $video_id ) . '/' . $quality . '.jpg';
}

/**
 * Print a post's thumbnail
 *
 * A video post usually has no featured image -- the writer pastes a
 * YouTube link and moves on -- so the poster frame is tried before the
 * generic fallback. That keeps Multimedia posts from showing a placeholder
 * everywhere they appear: the section, the landing page, the drift wall,
 * Mga Nakaligtaan.
 */
function angbantayog_post_thumb( $post_id, $size = 'angbantayog-featured', $fallback_index = 0, $alt = '' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		echo get_the_post_thumbnail( $post_id, $size, array( 'alt' => esc_attr( $alt ) ) );
		return;
	}

	$video = angbantayog_youtube_id( $post_id );
	if ( $video ) {
		printf(
			'<img src="%s" data-yt-fallback="%s" alt="%s" loading="lazy" />',
			esc_url( angbantayog_youtube_thumb( $video ) ),
			esc_url( angbantayog_youtube_thumb( $video, 'hqdefault' ) ),
			esc_attr( $alt ? $alt : get_the_title( $post_id ) )
		);
		return;
	}

	printf(
		'<img src="%s" alt="%s" loading="lazy" />',
		esc_url( angbantayog_fallback_thumb( $fallback_index ) ),
		esc_attr( $alt ? $alt : get_the_title( $post_id ) )
	);
}

/**
 * Estimated reading time
 */
function angbantayog_reading_time( $post_id ) {
	$content    = get_post_field( 'post_content', $post_id );
	$word_count = str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	$minutes    = max( 1, (int) ceil( $word_count / 200 ) );
	return sprintf( _n( '%d min read', '%d min read', $minutes, 'ang-bantayog' ), $minutes );
}

/**
 * Get ALL category labels for a post (excluding Uncategorized).
 * Returns an array of names so we can print multiple tags.
 */
function angbantayog_badge_labels( $post_id ) {
	$cats = get_the_category( $post_id );
	$labels = array();

	foreach ( $cats as $cat ) {
		if ( 'uncategorized' !== $cat->slug ) {
			$labels[] = esc_html( $cat->name );
		}
	}

	// Fallback to 'Balita' if no valid categories are found
	return ! empty( $labels ) ? $labels : array( __( 'Balita', 'ang-bantayog' ) );
}

/**
 * Fallback primary menu
 */
/**
 * Sub-sections that hang off a top-level nav item.
 *
 * Keyed by parent slug; each child is slug => label. The slugs are resolved
 * through angbantayog_section_url(), so they follow the same category lookup
 * as the rest of the nav.
 */
function angbantayog_nav_children( $slug ) {
	$map = array(
		'opinyon' => array(
			'editoryal' => __( 'Editoryal', 'ang-bantayog' ),
			'kolum'     => __( 'Kolum', 'ang-bantayog' ),
		),
	);

	$map = apply_filters( 'angbantayog_nav_children_map', $map );

	return isset( $map[ $slug ] ) ? $map[ $slug ] : array();
}

/**
 * Create the Opinyon sub-categories once, if they are not already there.
 *
 * after_switch_theme has long since fired on a live site, so this runs on
 * init behind an option flag rather than on activation.
 */
function angbantayog_ensure_nav_subcategories() {
	if ( '1' === get_option( 'angbantayog_nav_subcats_done' ) ) {
		return;
	}

	$parent = get_category_by_slug( 'opinyon' );
	if ( ! $parent ) {
		return; // Opinyon itself is missing; nothing sensible to parent to yet.
	}

	foreach ( array( 'editoryal' => 'Editoryal', 'kolum' => 'Kolum' ) as $slug => $name ) {
		if ( ! get_category_by_slug( $slug ) ) {
			wp_insert_term( $name, 'category', array(
				'slug'   => $slug,
				'parent' => $parent->term_id,
			) );
		}
	}

	update_option( 'angbantayog_nav_subcats_done', '1' );
}
add_action( 'init', 'angbantayog_ensure_nav_subcategories' );

/**
 * Is the reader currently inside this section?
 *
 * Matches the category archive itself, any of its sub-categories, a single
 * post filed under it, and the page of the same slug. Compares term IDs
 * rather than URLs, so it keeps working whatever the permalink structure is
 * -- including the ?cat=3 form you get before pretty permalinks are on.
 */
function angbantayog_is_section_current( $slug ) {
	if ( 'home' === $slug ) {
		return is_front_page();
	}
	if ( is_front_page() ) {
		return false;
	}
	if ( is_page() ) {
		return is_page( $slug );
	}

	$term_ids = array();

	if ( is_category() ) {
		$queried = get_queried_object();
		if ( $queried && isset( $queried->term_id ) ) {
			$term_ids[] = (int) $queried->term_id;
		}
	} elseif ( is_single() ) {
		foreach ( (array) get_the_category() as $cat ) {
			$term_ids[] = (int) $cat->term_id;
		}
	}

	if ( ! $term_ids ) {
		return false;
	}

	$section = get_category_by_slug( $slug );
	if ( ! $section ) {
		return false;
	}
	$section_id = (int) $section->term_id;

	foreach ( $term_ids as $term_id ) {
		if ( $term_id === $section_id ) {
			return true;
		}
		$ancestors = array_map( 'intval', get_ancestors( $term_id, 'category' ) );
		if ( in_array( $section_id, $ancestors, true ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Mark menu items built in Appearance > Menus as current.
 *
 * WordPress does this itself for items added as Category or Page objects,
 * but not for plain custom links, which is how most of these menus get put
 * together. This fills that gap by matching the item URL against the current
 * category, its ancestors, or the current page.
 */
function angbantayog_mark_current_menu_items( $classes, $item ) {
	$known = array( 'current-menu-item', 'current-menu-parent', 'current-menu-ancestor', 'current-cat', 'current-cat-parent' );
	foreach ( $known as $already ) {
		if ( in_array( $already, (array) $classes, true ) ) {
			return $classes;
		}
	}

	$url = isset( $item->url ) ? untrailingslashit( strtok( $item->url, '#' ) ) : '';
	if ( ! $url ) {
		return $classes;
	}

	$targets = array();

	if ( is_front_page() ) {
		$targets[] = untrailingslashit( home_url( '/' ) );
	} elseif ( is_page() ) {
		$targets[] = untrailingslashit( get_permalink( get_queried_object_id() ) );
	} else {
		$term_ids = array();
		if ( is_category() ) {
			$queried = get_queried_object();
			if ( $queried && isset( $queried->term_id ) ) {
				$term_ids[] = (int) $queried->term_id;
			}
		} elseif ( is_single() ) {
			foreach ( (array) get_the_category() as $cat ) {
				$term_ids[] = (int) $cat->term_id;
			}
		}
		foreach ( $term_ids as $term_id ) {
			$targets[] = untrailingslashit( get_category_link( $term_id ) );
			foreach ( get_ancestors( $term_id, 'category' ) as $ancestor_id ) {
				$targets[] = untrailingslashit( get_category_link( $ancestor_id ) );
			}
		}
	}

	if ( in_array( $url, $targets, true ) ) {
		$classes[] = 'active';
	}

	return $classes;
}
add_filter( 'nav_menu_css_class', 'angbantayog_mark_current_menu_items', 10, 2 );

/**
 * Cache key for the nav panels.
 *
 * The suffix is a schema version, not decoration. These entries are stored
 * for ten minutes, so when the shape of an entry changes, a site that
 * upgrades mid-window would otherwise read yesterday's shape back out and
 * fatal on the missing key -- which is exactly what happened when 'thumb'
 * became 'img'. Bump this whenever the array below gains or loses a key.
 */
// v3: entries that used to carry img => null now carry a poster frame.
// The key is versioned so a warm cache from the old shape is ignored
// rather than served for the next ten minutes.
define( 'ANGBANTAYOG_NAV_CACHE', 'angbantayog_nav_panels_v3' );

/**
 * Latest posts for a section's hover panel.
 *
 * Every page render draws the whole nav, so doing one WP_Query per section
 * on every request would add five queries to every page. The whole set is
 * cached in a single transient instead and rebuilt when a post changes.
 */
function angbantayog_nav_panel_posts( $slug, $limit = 3 ) {
	static $cache = null;

	if ( null === $cache ) {
		$cache = get_transient( ANGBANTAYOG_NAV_CACHE );
		if ( ! is_array( $cache ) ) {
			$cache = array();
		}
	}

	if ( isset( $cache[ $slug ] ) ) {
		return $cache[ $slug ];
	}

	$items = array();
	$term  = get_category_by_slug( $slug );

	if ( $term ) {
		$query = new WP_Query( array(
			'cat'                 => $term->term_id,
			'posts_per_page'      => $limit,
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		) );

		$n = 0;
		foreach ( $query->posts as $entry ) {
			// 'medium' rather than 'thumbnail': these are displayed around
			// 300px wide now, and 150px would be visibly soft. The markup is
			// built by hand so the URL can go in data-nav-src and be loaded
			// on demand -- see the deferred loader in script.js. The panel
			// lives in the DOM on every page, so eager images here would put
			// fifteen files on every page load for a menu most readers never
			// open.
			$thumb_id = get_post_thumbnail_id( $entry );
			$src      = $thumb_id ? wp_get_attachment_image_src( $thumb_id, 'medium' ) : false;

			if ( $src ) {
				$img = array( 'url' => $src[0], 'w' => $src[1], 'h' => $src[2] );
			} else {
				/*
				 * This panel builds its markup by hand, so it never saw the
				 * poster-frame fallback in angbantayog_post_thumb(). Multimedia
				 * posts are a pasted YouTube link with no featured image, which
				 * left the whole panel as three empty grey boxes.
				 */
				$video = angbantayog_youtube_id( $entry->ID );
				if ( $video ) {
					$img = array(
						'url'      => angbantayog_youtube_thumb( $video ),
						'w'        => 1280,
						'h'        => 720,
						'fallback' => angbantayog_youtube_thumb( $video, 'hqdefault' ),
					);
				} else {
					$img = array( 'url' => angbantayog_fallback_thumb( $n ), 'w' => 700, 'h' => 500 );
				}
			}

			$items[] = array(
				'title' => get_the_title( $entry ),
				'url'   => get_permalink( $entry ),
				'img'   => $img,
			);
			$n++;
		}
	}

	$cache[ $slug ] = $items;
	set_transient( ANGBANTAYOG_NAV_CACHE, $cache, 10 * MINUTE_IN_SECONDS );

	return $items;
}

/**
 * A usable title for a post that was published without one.
 *
 * A video post is often filed by pasting a YouTube link and saving, which
 * leaves the title empty; the card then renders as a blank box. WordPress
 * stores the oEmbed response in post meta, and YouTube's response carries
 * the video's own title, so that is read back rather than invented. Falls
 * back to a plain label when there is nothing to read.
 *
 * Deliberately does not call get_the_title(), which is filtered below and
 * would recurse.
 */
function angbantayog_entry_title( $post_id ) {
	foreach ( (array) get_post_meta( $post_id ) as $key => $values ) {
		if ( 0 !== strpos( $key, '_oembed_' ) ) {
			continue;
		}
		$html = is_array( $values ) ? reset( $values ) : $values;
		if ( is_string( $html ) && preg_match( '/title="([^"]+)"/', $html, $m ) ) {
			return wp_specialchars_decode( $m[1], ENT_QUOTES );
		}
	}
	return __( '(Walang pamagat)', 'ang-bantayog' );
}

/**
 * Give untitled posts something to show, everywhere at once.
 *
 * Hooking the_title covers every template and the nav panels in one go,
 * rather than patching each card. Front end only, and only real posts:
 * the editor must keep seeing an empty title as empty, or there is no
 * cue left that it needs filling in.
 */
function angbantayog_fallback_title( $title, $post_id = 0 ) {
	if ( '' !== trim( (string) $title ) || ! $post_id || is_admin() ) {
		return $title;
	}
	if ( 'post' !== get_post_type( $post_id ) ) {
		return $title;
	}
	return angbantayog_entry_title( $post_id );
}
add_filter( 'the_title', 'angbantayog_fallback_title', 10, 2 );

/**
 * One card in a nav panel.
 *
 * The image URL goes in data-nav-src rather than src; script.js swaps it in
 * on first hover. The panels are in the DOM on every page, so eager images
 * would be downloaded for a menu most readers never open.
 */
function angbantayog_nav_post_card( $entry ) {
	$media = '';

	if ( ! empty( $entry['img'] ) ) {
		$media = sprintf(
			'<img data-nav-src="%s"%s width="%d" height="%d" alt="" decoding="async">',
			esc_url( $entry['img']['url'] ),
			// maxresdefault does not exist for every video; script.js drops
			// to hqdefault when the first one 404s or comes back as a stub.
			empty( $entry['img']['fallback'] ) ? '' : sprintf( ' data-yt-fallback="%s"', esc_url( $entry['img']['fallback'] ) ),
			(int) $entry['img']['w'],
			(int) $entry['img']['h']
		);
	}

	return sprintf(
		'<a class="nav-post" href="%s"><span class="nav-post__media">%s</span><span class="nav-post__title">%s</span></a>',
		esc_url( $entry['url'] ),
		$media,
		esc_html( $entry['title'] )
	);
}

/**
 * Rebuild the panels when the posts behind them change.
 */
function angbantayog_flush_nav_panels() {
	delete_transient( ANGBANTAYOG_NAV_CACHE );
	delete_transient( 'angbantayog_nav_panels' ); // retired key, cleaned up on the way past
}
add_action( 'save_post', 'angbantayog_flush_nav_panels' );
add_action( 'deleted_post', 'angbantayog_flush_nav_panels' );
add_action( 'switch_theme', 'angbantayog_flush_nav_panels' );

function angbantayog_fallback_menu() {
	$links = array(
		array( 'slug' => 'home', 'label' => __( 'Home', 'ang-bantayog' ), 'url' => home_url( '/' ) ),
		array( 'slug' => 'balita', 'label' => __( 'Balita', 'ang-bantayog' ), 'url' => angbantayog_section_url( 'balita' ) ),
		array( 'slug' => 'opinyon', 'label' => __( 'Opinyon', 'ang-bantayog' ), 'url' => angbantayog_section_url( 'opinyon' ) ),
		array( 'slug' => 'lathalain', 'label' => __( 'Lathalain', 'ang-bantayog' ), 'url' => angbantayog_section_url( 'lathalain' ) ),
		array( 'slug' => 'isports', 'label' => __( 'Isports', 'ang-bantayog' ), 'url' => angbantayog_section_url( 'isports' ) ),
		array( 'slug' => 'multimedia', 'label' => __( 'Multimedia', 'ang-bantayog' ), 'url' => angbantayog_section_url( 'multimedia' ) ),
	);

	$about = angbantayog_about_page();
	$links[] = array(
		'slug'  => $about ? $about->post_name : 'tungkol-sa-amin',
		'label' => __( 'Tungkol Sa Amin', 'ang-bantayog' ),
		'url'   => angbantayog_about_url(),
	);

	echo '<ul id="mainMenu" class="nav__menu">';

	foreach ( $links as $link ) {
		$children    = angbantayog_nav_children( $link['slug'] );
		$groups      = array();
		$panel_posts = array();

		if ( $children ) {
			// A section with sub-sections shows a row per sub-section rather
			// than one shared set, so Editoryal and Kolum each have their own
			// stories. The parent is not queried in this case; its own posts
			// would largely repeat the children's.
			foreach ( $children as $child_slug => $child_label ) {
				$groups[] = array(
					'key'     => $child_slug,
					'label'   => $child_label,
					'url'     => angbantayog_section_url( $child_slug ),
					'current' => angbantayog_is_section_current( $child_slug ),
					'posts'   => angbantayog_nav_panel_posts( $child_slug ),
				);
			}
		} else {
			$panel_posts = angbantayog_nav_panel_posts( $link['slug'] );
		}

		$has_panel = $groups || $panel_posts;
		$classes   = array();

		if ( angbantayog_is_section_current( $link['slug'] ) ) {
			$classes[] = 'active';
		}
		if ( $has_panel ) {
			$classes[] = 'menu-item-has-children';
		}

		printf(
			'<li class="%s"><a href="%s">%s</a>',
			esc_attr( implode( ' ', $classes ) ),
			esc_url( $link['url'] ),
			esc_html( $link['label'] )
		);

		if ( $has_panel ) {
			printf( '<div class="nav-panel%s">', $groups ? ' nav-panel--split' : '' );

			if ( $groups ) {
				// Which sub-section is shown first: the one being read if the
				// reader is inside it, otherwise the first.
				$initial = 0;
				foreach ( $groups as $index => $group ) {
					if ( $group['current'] ) {
						$initial = $index;
						break;
					}
				}

				echo '<ul class="sub-menu">';
				foreach ( $groups as $index => $group ) {
					printf(
						'<li class="nav-group%s%s" data-pane="%s"><a href="%s">%s</a></li>',
						$group['current'] ? ' active' : '',
						$index === $initial ? ' is-active' : '',
						esc_attr( $group['key'] ),
						esc_url( $group['url'] ),
						esc_html( $group['label'] )
					);
				}
				echo '</ul>';

				echo '<div class="nav-panel__panes">';
				foreach ( $groups as $index => $group ) {
					printf(
						'<div class="nav-pane%s" data-pane="%s">',
						$index === $initial ? ' is-active' : '',
						esc_attr( $group['key'] )
					);

					if ( $group['posts'] ) {
						echo '<div class="nav-panel__posts">';
						foreach ( $group['posts'] as $entry ) {
							echo angbantayog_nav_post_card( $entry ); // phpcs:ignore WordPress.Security.EscapeOutput
						}
						echo '</div>';
					} else {
						printf(
							'<p class="nav-group__empty">%s</p>',
							esc_html__( 'Wala pang nailathala dito.', 'ang-bantayog' )
						);
					}

					echo '</div>';
				}
				echo '</div>';
			} elseif ( $panel_posts ) {
				echo '<div class="nav-panel__posts">';
				foreach ( $panel_posts as $entry ) {
					echo angbantayog_nav_post_card( $entry ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</div>';
			}

			echo '</div>';
		}

		echo '</li>';
	}

	echo '</ul>';
}

/**
 * Resolve a "section" to a category link
 */
function angbantayog_section_url( $slug ) {
	if ( 'multimedia' === $slug ) {
		$page = get_page_by_path( 'multimedia' );
		if ( $page ) {
			return get_permalink( $page );
        }
    }
    $term = get_category_by_slug( $slug );
    if ( $term ) {
        return get_category_link( $term );
    }
    return is_front_page() ? '#' . $slug : home_url( '/#' . $slug );
}

/**
 * Output the primary nav menu
 */
function angbantayog_primary_menu() {
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu( array(
			'theme_location' => 'primary',
			'container'      => false,
			'items_wrap'     => '<ul id="mainMenu" class="nav__menu">%3$s</ul>',
			'fallback_cb'    => 'angbantayog_fallback_menu',
		) );
	} else {
		angbantayog_fallback_menu();
	}
}

/**
 * Create starter content once
 */
function angbantayog_after_switch_theme() {
	$sections = array(
		'balita'     => 'Balita',
		'opinyon'    => 'Opinyon',
		'lathalain'  => 'Lathalain',
		'isports'    => 'Isports',
		'multimedia' => 'Multimedia',
	);
	foreach ( $sections as $slug => $name ) {
		if ( ! get_category_by_slug( $slug ) ) {
			wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		}
	}

	if ( ! get_page_by_path( 'tungkol-sa-amin' ) ) {
		$about_content = "<p><strong>ANG BANTAYOG</strong> ang opisyal na pampaaralang pahayagan ng Libertad National High School. Layunin nitong maghatid ng balita, opinyon, lathalain, isports, at multimedia content na malinaw, makabuluhan, at responsable.</p>";
		wp_insert_post( array(
			'post_title'    => 'Tungkol Sa Amin',
			'post_name'     => 'tungkol-sa-amin',
			'post_content'  => $about_content,
			'post_status'   => 'publish',
			'post_type'     => 'page',
			'page_template' => 'page-templates/template-about.php',
		) );
	}
}
add_action( 'after_switch_theme', 'angbantayog_after_switch_theme' );

/* -------------------------------------------------------------------------
   Homepage queries
   ------------------------------------------------------------------------- */

function angbantayog_feed( $count, $exclude = array(), $args = array() ) {
	return new WP_Query( wp_parse_args( $args, array(
		'posts_per_page'      => $count,
		'post__not_in'        => $exclude,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) ) );
}

function angbantayog_section_query( $slug, $count, $exclude = array() ) {
	return angbantayog_feed( $count, $exclude, array( 'category_name' => $slug ) );
}

function angbantayog_popular( $count, $exclude = array() ) {
	return angbantayog_feed( $count, $exclude, array(
		'orderby' => array( 'comment_count' => 'DESC', 'date' => 'DESC' ),
	) );
}

/**
 * Apply the reader's saved colour mode before the page paints.
 */
function angbantayog_theme_mode_boot() {
	?>
	<script>
	(function () {
		try {
			/* Light is the house style, so a visitor who has never chosen
			   gets light whatever their OS is set to. Anyone who presses
			   the toggle keeps their choice.

			   This must agree with DEFAULT_THEME in script.js. It used to
			   read prefers-color-scheme here while script.js hardcoded
			   dark, so on a light machine the page painted light and then
			   flipped to dark a moment later, which is exactly the flash
			   this inline script exists to prevent. */
			var saved = localStorage.getItem('angbantayog-theme');
			document.documentElement.setAttribute('data-theme', saved === 'dark' ? 'dark' : 'light');
		} catch (e) {}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'angbantayog_theme_mode_boot', 1 );

/*
 * The search form used to be hardcoded in a get_search_form filter here.
 * It has moved to searchform.php, which WordPress picks up on its own.
 *
 * The filter had to go rather than be edited: get_search_form() loads
 * searchform.php and THEN runs the filter over the result, so a filter
 * returning its own markup silently discards the template file. That is
 * exactly what it was doing -- the live-search markup was rendering and
 * then being thrown away before it reached the page.
 */

/* -------------------------------------------------------------------------
   Relative timestamps
   ------------------------------------------------------------------------- */
function angbantayog_relative_date( $the_date, $format, $post ) {
	if ( is_admin() || ! $post instanceof WP_Post ) {
		return $the_date;
	}
	if ( is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $the_date;
	}

	$posted = get_post_time( 'U', true, $post );
	$now    = current_time( 'timestamp', true );
	$diff   = $now - $posted;

	if ( $diff < 0 || $diff > WEEK_IN_SECONDS ) {
		return $the_date;
	}
	if ( $diff < MINUTE_IN_SECONDS ) {
		return __( 'Ngayon lang', 'ang-bantayog' );
	}
	if ( $diff < HOUR_IN_SECONDS ) {
		$mins = (int) floor( $diff / MINUTE_IN_SECONDS );
		return sprintf( _n( '%d minuto ang nakalipas', '%d minuto ang nakalipas', $mins, 'ang-bantayog' ), $mins );
	}
	if ( $diff < DAY_IN_SECONDS ) {
		$hours = (int) floor( $diff / HOUR_IN_SECONDS );
		return sprintf( _n( '%d oras ang nakalipas', '%d oras ang nakalipas', $hours, 'ang-bantayog' ), $hours );
	}
	$days = (int) floor( $diff / DAY_IN_SECONDS );
	if ( 1 === $days ) {
		return __( 'Kahapon', 'ang-bantayog' );
	}
	return sprintf( _n( '%d araw ang nakalipas', '%d araw ang nakalipas', $days, 'ang-bantayog' ), $days );
}
add_filter( 'get_the_date', 'angbantayog_relative_date', 10, 3 );

/* -------------------------------------------------------------------------
   Archive heading
   ------------------------------------------------------------------------- */
function angbantayog_archive_title( $title ) {
	if ( is_category() ) {
		return single_cat_title( '', false );
	}
	if ( is_tag() ) {
		return single_tag_title( '', false );
	}
	if ( is_author() ) {
		return get_the_author();
	}
	if ( is_search() ) {
		return sprintf( __( 'Resulta para sa &ldquo;%s&rdquo;', 'ang-bantayog' ), get_search_query() );
	}
	return $title;
}
add_filter( 'get_the_archive_title', 'angbantayog_archive_title' );

/* -------------------------------------------------------------------------
   Section identity
   ------------------------------------------------------------------------- */

/**
 * The top-level section the current view belongs to.
 *
 * Sub-sections resolve to their parent, so Editoryal and Kolum both answer
 * 'opinyon'. Without this they were strangers to the theme: the banner CSS
 * only knows the five top-level slugs, and header.php only hid the masthead
 * for those five, so a child category got the full masthead AND an empty
 * teal banner instead of looking like every other section page.
 *
 * Returns '' on the homepage, on pages, and anywhere with no category.
 */
function angbantayog_section_slug() {
	$term = null;

	if ( is_category() ) {
		$term = get_queried_object();
	} elseif ( is_singular( 'post' ) ) {
		$cats = get_the_category();
		if ( ! empty( $cats ) ) {
			$term = $cats[0];
		}
	}

	if ( ! $term || empty( $term->term_id ) ) {
		return '';
	}

	// get_ancestors() lists the nearest parent first, so the last entry is
	// the top-level section.
	$ancestors = get_ancestors( $term->term_id, 'category' );
	if ( ! empty( $ancestors ) ) {
		$top = get_term( end( $ancestors ), 'category' );
		if ( $top && ! is_wp_error( $top ) ) {
			return $top->slug;
		}
	}

	return $term->slug;
}

/**
 * Add section-<slug> to the body, on category archives as well as singles.
 *
 * style.css already styles the banner off body.section-<slug>; this is what
 * makes Editoryal and Kolum pick up the Opinyon banner.
 */
function angbantayog_section_body_class( $classes ) {
	$slug = angbantayog_section_slug();
	if ( $slug ) {
		$classes[] = 'section-' . sanitize_html_class( $slug );
	}
	return $classes;
}
add_filter( 'body_class', 'angbantayog_section_body_class' );

/* ==========================================================================
   Homepage Sections Selector (5 Checkboxes)
   ========================================================================== */

function angbantayog_add_homepage_meta_boxes() {
    add_meta_box(
        'angbantayog_homepage_sections',
        __( 'Homepage Sections', 'ang-bantayog' ),
        'angbantayog_homepage_meta_box_callback',
        'post',
        'side',
        'high'
    );
}
add_action( 'add_meta_boxes', 'angbantayog_add_homepage_meta_boxes' );

function angbantayog_homepage_meta_box_callback( $post ) {
    wp_nonce_field( 'angbantayog_homepage_sections', 'angbantayog_homepage_nonce' );
    
    $is_pangunahing = get_post_meta( $post->ID, '_angbantayog_pangunahing', true );
    $is_pinili = get_post_meta( $post->ID, '_angbantayog_pinili', true );
    $is_napapanahon = get_post_meta( $post->ID, '_angbantayog_napapanahon', true );
    $is_laganap = get_post_meta( $post->ID, '_angbantayog_laganap', true );
    $is_sikat = get_post_meta( $post->ID, '_angbantayog_sikat', true );
    ?>
    
    <p style="border-bottom:1px solid #ddd; padding-bottom:10px; margin-bottom:10px;">
        <label style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
            <input type="checkbox" name="angbantayog_pangunahing" value="1" <?php checked( $is_pangunahing, '1' ); ?> />
            <span>
                <strong><?php esc_html_e( 'Pangunahing Istorya', 'ang-bantayog' ); ?></strong>
                <br><small style="color:#666;"><?php esc_html_e( 'Hero slider (3 max)', 'ang-bantayog' ); ?></small>
            </span>
        </label>
        
        <label style="display:flex; align-items:center; gap:8px;">
            <input type="checkbox" name="angbantayog_pinili" value="1" <?php checked( $is_pinili, '1' ); ?> />
            <span>
                <strong><?php esc_html_e( 'Pinili ng Editor', 'ang-bantayog' ); ?></strong>
                <br><small style="color:#666;"><?php esc_html_e( 'Editor picks', 'ang-bantayog' ); ?></small>
            </span>
        </label>
    </p>
    
    <p style="border-bottom:1px solid #ddd; padding-bottom:10px; margin-bottom:10px;">
        <label style="display:flex; align-items:center; gap:8px; margin-bottom:10px;">
            <input type="checkbox" name="angbantayog_napapanahon" value="1" <?php checked( $is_napapanahon, '1' ); ?> />
            <span>
                <strong><?php esc_html_e( 'Napapanahon', 'ang-bantayog' ); ?></strong>
                <br><small style="color:#666;"><?php esc_html_e( 'Sidebar tab (Recent)', 'ang-bantayog' ); ?></small>
            </span>
        </label>
        
        <label style="display:flex; align-items:center; gap:8px;">
            <input type="checkbox" name="angbantayog_laganap" value="1" <?php checked( $is_laganap, '1' ); ?> />
            <span>
                <strong><?php esc_html_e( 'Laganap', 'ang-bantayog' ); ?></strong>
                <br><small style="color:#666;"><?php esc_html_e( 'Sidebar tab (Trending)', 'ang-bantayog' ); ?></small>
            </span>
        </label>
    </p>

    <p>
        <label style="display:flex; align-items:center; gap:8px;">
            <input type="checkbox" name="angbantayog_sikat" value="1" <?php checked( $is_sikat, '1' ); ?> />
            <span>
                <strong><?php esc_html_e( 'Kuwentong Sikat', 'ang-bantayog' ); ?></strong>
                <br><small style="color:#666;"><?php esc_html_e( 'Ranked list (5 max)', 'ang-bantayog' ); ?></small>
            </span>
        </label>
    </p>
    
    <?php
}

function angbantayog_save_homepage_meta( $post_id ) {
    if ( ! isset( $_POST['angbantayog_homepage_nonce'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['angbantayog_homepage_nonce'], 'angbantayog_homepage_sections' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $fields = array( 'pangunahing', 'pinili', 'napapanahon', 'laganap', 'sikat' );
    foreach ( $fields as $field ) {
        if ( isset( $_POST['angbantayog_' . $field] ) ) {
            update_post_meta( $post_id, '_angbantayog_' . $field, '1' );
        } else {
            delete_post_meta( $post_id, '_angbantayog_' . $field );
        }
    }
}
add_action( 'save_post', 'angbantayog_save_homepage_meta' );


function ang_bantayog_audio_player_scripts() {
    // Only load on single post pages
    if (is_single()) {
        // Enqueue the CSS
        wp_enqueue_style(
            'audio-player-style',
            get_template_directory_uri() . '/audio-player.css',
            array(),
            '1.0.0'
        );
        
        // Enqueue the JS
        wp_enqueue_script(
            'audio-player-script',
            get_template_directory_uri() . '/audio-player.js',
            array(),
            '1.0.0',
            true // Load in footer
        );
    }
}
add_action('wp_enqueue_scripts', 'ang_bantayog_audio_player_scripts');

/**
 * 1. Load Audio Player CSS and JS on Single Posts
 */
function ang_bantayog_load_audio_assets() {
    if ( is_single() ) {
        // Load CSS
        wp_enqueue_style( 
            'audio-player-style', 
            get_template_directory_uri() . '/audio-player.css', 
            array(), 
            '1.0.0' 
        );
        
        // Load JS (in footer)
        wp_enqueue_script( 
            'audio-player-script', 
            get_template_directory_uri() . '/audio-player.js', 
            array(), 
            '1.0.0', 
            true 
        );
    }
}
add_action( 'wp_enqueue_scripts', 'ang_bantayog_load_audio_assets' );


/**
 * 2. Automatically Inject Audio Player HTML into Post Content
 */
function ang_bantayog_auto_inject_player( $content ) {
    // Check if it's a single post, inside the loop, and the main query
    if ( is_single() && in_the_loop() && is_main_query() ) {
        
        // The HTML for the player
        $player_html = '<div id="audioPlayer" style="margin-bottom: 30px;"></div>';
        
        // Add the player BEFORE the content
        return $player_html . $content;
    }
    
    return $content;
}
add_filter( 'the_content', 'ang_bantayog_auto_inject_player' );

function ang_bantayog_responsivevoice() {
    if (is_single()) {
        wp_enqueue_script('responsivevoice', 'https://code.responsivevoice.org/responsivevoice.js', array(), null, true);
    }
}
add_action('wp_enqueue_scripts', 'ang_bantayog_responsivevoice');
/* -------------------------------------------------------------------------
   Document language
   ------------------------------------------------------------------------- */

/**
 * Serve the front end as Filipino.
 *
 * WordPress was emitting lang="en-US" on a paper written in Filipino, so
 * screen readers pronounced Tagalog with English phonetics and search
 * engines indexed it as English. Filtered here rather than switching the
 * site language in Settings, which would also translate the admin.
 */
function angbantayog_language_attributes( $output ) {
	if ( is_admin() ) {
		return $output;
	}
	if ( false === strpos( $output, 'lang=' ) ) {
		return trim( $output . ' lang="fil"' );
	}
	return preg_replace( '/lang="[^"]*"/', 'lang="fil"', $output );
}
add_filter( 'language_attributes', 'angbantayog_language_attributes' );

/* -------------------------------------------------------------------------
   Social sharing metadata
   ------------------------------------------------------------------------- */

/**
 * Open Graph, Twitter card and meta description tags.
 *
 * Without these, a story shared to Facebook -- which is how a school paper
 * actually travels -- showed up as a bare URL with no headline, image or
 * summary.
 */
function angbantayog_social_meta() {
	if ( is_admin() || is_feed() || is_404() ) {
		return;
	}

	$type  = 'website';
	$url   = home_url( '/' );
	$desc  = get_bloginfo( 'description' );
	$image = '';
	$title = wp_get_document_title();

	if ( is_singular() ) {
		$post_id = get_queried_object_id();
		$type    = 'article';
		$url     = get_permalink( $post_id );

		$excerpt = get_the_excerpt( $post_id );
		if ( ! $excerpt ) {
			$excerpt = wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $post_id ) ) );
		}
		$desc = wp_trim_words( $excerpt, 32, '...' );

		if ( has_post_thumbnail( $post_id ) ) {
			$src = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'angbantayog-featured' );
			if ( $src ) {
				$image = $src[0];
			}
		}
	} elseif ( is_category() || is_tag() ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) {
			$url  = get_term_link( $term );
			$term_desc = wp_strip_all_tags( term_description( $term ) );
			$desc = $term_desc ? $term_desc : sprintf(
				/* translators: %s: section name, e.g. Isports */
				__( 'Mga kuwento sa ilalim ng %s.', 'ang-bantayog' ),
				$term->name
			);
		}
	}

	if ( is_wp_error( $url ) || ! $url ) {
		$url = home_url( '/' );
	}
	if ( ! $desc ) {
		$desc = get_bloginfo( 'description' );
	}
	if ( ! $image ) {
		$image = get_template_directory_uri() . '/assets/ang-bantayog-seal.png';
	}

	$tags = array(
		array( 'name',     'description',      $desc ),
		array( 'property', 'og:site_name',     get_bloginfo( 'name' ) ),
		array( 'property', 'og:locale',        'fil_PH' ),
		array( 'property', 'og:type',          $type ),
		array( 'property', 'og:title',         $title ),
		array( 'property', 'og:description',   $desc ),
		array( 'property', 'og:url',           $url ),
		array( 'property', 'og:image',         $image ),
		array( 'name',     'twitter:card',     'summary_large_image' ),
		array( 'name',     'twitter:title',    $title ),
		array( 'name',     'twitter:description', $desc ),
		array( 'name',     'twitter:image',    $image ),
	);

	foreach ( $tags as $tag ) {
		list( $attr, $key, $value ) = $tag;
		if ( '' === $value ) {
			continue;
		}
		printf(
			"<meta %s=\"%s\" content=\"%s\" />\n",
			esc_attr( $attr ),
			esc_attr( $key ),
			esc_attr( $value )
		);
	}
}
add_action( 'wp_head', 'angbantayog_social_meta', 5 );

/* -------------------------------------------------------------------------
   Live weather
   -------------------------------------------------------------------------
   Replaces the static weather.gif, which had the day and every temperature
   baked into the image.

   Open-Meteo needs no API key and allows non-commercial use. The response is
   cached for 30 minutes, so the site makes about two calls an hour however
   much traffic it gets, and a failure is cached briefly too so a dead API is
   not retried on every page view. Anything unexpected in the response makes
   the whole thing return false and the template falls back to the GIF.
   ------------------------------------------------------------------------- */

if ( ! defined( 'ANGBANTAYOG_WEATHER_LAT' ) )   { define( 'ANGBANTAYOG_WEATHER_LAT', '6.6925' ); }
if ( ! defined( 'ANGBANTAYOG_WEATHER_LON' ) )   { define( 'ANGBANTAYOG_WEATHER_LON', '124.6764' ); }
if ( ! defined( 'ANGBANTAYOG_WEATHER_PLACE' ) ) { define( 'ANGBANTAYOG_WEATHER_PLACE', 'Tacurong City, Sultan Kudarat' ); }

/**
 * Cache key for the weather, keyed on the location it was fetched for.
 *
 * The cached payload carries the place name, so a bare key would keep
 * serving the old city for the rest of the cache window after these
 * constants change -- the same trap the nav panel cache fell into. Folding
 * the coordinates into the key makes a location change take effect on the
 * next page load.
 */
function angbantayog_weather_cache_key() {
	return 'angbantayog_weather_' . substr(
		md5( ANGBANTAYOG_WEATHER_LAT . '|' . ANGBANTAYOG_WEATHER_LON . '|' . ANGBANTAYOG_WEATHER_PLACE ),
		0,
		8
	);
}

/**
 * WMO weather code to a plain-language label and an icon group.
 */
function angbantayog_weather_code( $code ) {
	$code = (int) $code;

	$map = array(
		'clear'   => array( 'label' => 'Maaliwalas',           'codes' => array( 0 ) ),
		'partly'  => array( 'label' => 'Bahagyang maulap',     'codes' => array( 1, 2 ) ),
		'cloud'   => array( 'label' => 'Maulap',               'codes' => array( 3 ) ),
		'fog'     => array( 'label' => 'Mahamog',              'codes' => array( 45, 48 ) ),
		'drizzle' => array( 'label' => 'Ambon',                'codes' => array( 51, 53, 55, 56, 57 ) ),
		'rain'    => array( 'label' => 'Maulan',               'codes' => array( 61, 63, 65, 66, 67 ) ),
		'snow'    => array( 'label' => 'Niyebe',               'codes' => array( 71, 73, 75, 77, 85, 86 ) ),
		'shower'  => array( 'label' => 'Pabugso-bugsong ulan', 'codes' => array( 80, 81, 82 ) ),
		'storm'   => array( 'label' => 'Kulog at kidlat',      'codes' => array( 95, 96, 99 ) ),
	);

	foreach ( $map as $key => $entry ) {
		if ( in_array( $code, $entry['codes'], true ) ) {
			return array( 'icon' => $key, 'label' => $entry['label'] );
		}
	}

	return array( 'icon' => 'cloud', 'label' => 'Walang datos' );
}

/**
 * Inline SVG for a weather icon group.
 */
function angbantayog_weather_icon( $key ) {
	$sun   = '<circle cx="8" cy="8" r="4.1"/><g stroke-linecap="round"><path d="M8 1.1v1.6M8 13.3v1.6M1.1 8h1.6M13.3 8h1.6M3.1 3.1l1.1 1.1M11.8 11.8l1.1 1.1M12.9 3.1l-1.1 1.1M4.2 11.8l-1.1 1.1"/></g>';
	$cloud = '<path d="M7.2 19.5h9.6a3.9 3.9 0 0 0 .4-7.8 5.9 5.9 0 0 0-11.3-1.2 3.6 3.6 0 0 0 1.3 9z"/>';

	$shapes = array(
		'clear'   => '<g fill="none" stroke="currentColor" stroke-width="1.6" transform="translate(4 4)">' . $sun . '</g>',
		'partly'  => '<g fill="none" stroke="currentColor" stroke-width="1.5"><g transform="translate(1 0) scale(.78)">' . $sun . '</g>' . $cloud . '</g>',
		'cloud'   => '<g fill="none" stroke="currentColor" stroke-width="1.6">' . $cloud . '</g>',
		'fog'     => '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M3 9h18M5 13h14M3 17h18M7 21h10"/></g>',
		'drizzle' => '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">' . $cloud . '<path d="M9 21.5v1.2M15 21.5v1.2"/></g>',
		'rain'    => '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">' . $cloud . '<path d="M8.5 21.3l-.8 2.2M12 21.3l-.8 2.2M15.5 21.3l-.8 2.2"/></g>',
		'shower'  => '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">' . $cloud . '<path d="M8 21.2l-1.2 2.6M12.2 21.2L11 23.8M16.4 21.2l-1.2 2.6"/></g>',
		'snow'    => '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">' . $cloud . '<path d="M9 22.6h.01M12 23.4h.01M15 22.6h.01"/></g>',
		'storm'   => '<g fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round">' . $cloud . '<path d="M12.6 20.6l-2.4 3.1h2.6l-1.3 2.6"/></g>',
	);

	$shape = isset( $shapes[ $key ] ) ? $shapes[ $key ] : $shapes['cloud'];

	return '<svg class="wx-icon" viewBox="0 0 24 27" aria-hidden="true" focusable="false">' . $shape . '</svg>';
}

/**
 * Compass point for a bearing in degrees.
 */
function angbantayog_weather_bearing( $degrees ) {
	$points = array( 'N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW' );
	$index  = (int) round( ( (float) $degrees % 360 ) / 45 ) % 8;

	return $points[ $index ];
}

/**
 * Day name for a date Open-Meteo returned.
 *
 * Open-Meteo reports times in the requested timezone with no offset marker,
 * e.g. "2026-12-13T19:15". Feeding that to strtotime() makes PHP read it in
 * the server's timezone, and formatting it with wp_date() then shifts it
 * again -- two wrongs that can land a reading on the wrong day entirely.
 * Parsing the date part explicitly as UTC, at midday so no offset can cross
 * a boundary, keeps the calendar day exactly as sent.
 */
function angbantayog_weather_dayname( $text ) {
	if ( ! preg_match( '/^(\d{4}-\d{2}-\d{2})/', (string) $text, $match ) ) {
		return '';
	}

	$stamp = strtotime( $match[1] . ' 12:00:00 UTC' );
	if ( ! $stamp ) {
		return '';
	}

	$names = array( 'Linggo', 'Lunes', 'Martes', 'Miyerkules', 'Huwebes', 'Biyernes', 'Sabado' );

	return $names[ (int) gmdate( 'w', $stamp ) ];
}

/**
 * Full date for a reading, in Filipino.
 *
 * Parsed the same timezone-proof way as the day name: explicitly UTC, at
 * midday, so the calendar date is exactly the one Open-Meteo sent and no
 * server offset can nudge it either side of midnight.
 */
function angbantayog_weather_datetext( $text ) {
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', (string) $text, $match ) ) {
		return '';
	}

	$months = array(
		1 => 'Enero', 'Pebrero', 'Marso', 'Abril', 'Mayo', 'Hunyo',
		'Hulyo', 'Agosto', 'Setyembre', 'Oktubre', 'Nobyembre', 'Disyembre',
	);

	$month = (int) $match[2];
	if ( ! isset( $months[ $month ] ) ) {
		return '';
	}

	return sprintf( '%d %s %s', (int) $match[3], $months[ $month ], $match[1] );
}

/**
 * Clock time, reformatted straight from the string Open-Meteo sent.
 *
 * Not converted at all: the value is already local to the requested
 * timezone, so any conversion here would only move it off.
 */
function angbantayog_weather_clock( $text ) {
	if ( ! preg_match( '/T(\d{2}):(\d{2})/', (string) $text, $match ) ) {
		return '';
	}

	$hour   = (int) $match[1];
	$suffix = $hour >= 12 ? 'PM' : 'AM';
	$hour12 = $hour % 12;
	if ( 0 === $hour12 ) {
		$hour12 = 12;
	}

	return sprintf( '%d:%s %s', $hour12, $match[2], $suffix );
}

/**
 * Current conditions plus a short forecast, or false.
 */
function angbantayog_weather() {
	// A failure is cached as the string 'unavailable', not as false:
	// get_transient() returns false for "no such transient", so storing false
	// is indistinguishable from a miss and every page view would re-fetch --
	// with a 4 second timeout attached, on a site whose API is down.
	$cached = get_transient( angbantayog_weather_cache_key() );
	if ( 'unavailable' === $cached ) {
		return false;
	}
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$url = add_query_arg(
		array(
			'latitude'      => ANGBANTAYOG_WEATHER_LAT,
			'longitude'     => ANGBANTAYOG_WEATHER_LON,
			'current'       => 'temperature_2m,relative_humidity_2m,wind_speed_10m,wind_direction_10m,surface_pressure,weather_code',
			'daily'         => 'weather_code,temperature_2m_max,temperature_2m_min',
			'timezone'      => 'Asia/Manila',
			'forecast_days' => 6,
		),
		'https://api.open-meteo.com/v1/forecast'
	);

	// Short timeout: this runs while the page is being built, so a slow API
	// must not hold the homepage open.
	$response = wp_remote_get( $url, array( 'timeout' => 4 ) );

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		set_transient( angbantayog_weather_cache_key(), 'unavailable', 5 * MINUTE_IN_SECONDS );
		return false;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );

	// Everything below is checked rather than assumed; a shape change at the
	// far end should show the old banner, not a fatal error.
	if ( ! is_array( $body ) || empty( $body['current'] ) || empty( $body['daily']['time'] ) ) {
		set_transient( angbantayog_weather_cache_key(), 'unavailable', 5 * MINUTE_IN_SECONDS );
		return false;
	}

	$current = $body['current'];
	$daily   = $body['daily'];

	if ( ! isset( $current['temperature_2m'] ) ) {
		set_transient( angbantayog_weather_cache_key(), 'unavailable', 5 * MINUTE_IN_SECONDS );
		return false;
	}

	$days = array();

	// Skip index 0: that is today, already shown as the current reading.
	$count = count( $daily['time'] );
	for ( $i = 1; $i < $count && count( $days ) < 5; $i++ ) {
		$name = angbantayog_weather_dayname( $daily['time'][ $i ] );
		if ( ! $name ) {
			continue;
		}

		$days[] = array(
			'name' => $name,
			'high' => isset( $daily['temperature_2m_max'][ $i ] ) ? round( $daily['temperature_2m_max'][ $i ] ) : null,
			'low'  => isset( $daily['temperature_2m_min'][ $i ] ) ? round( $daily['temperature_2m_min'][ $i ] ) : null,
			'code' => isset( $daily['weather_code'][ $i ] ) ? (int) $daily['weather_code'][ $i ] : 3,
		);
	}

	$stamp_text = isset( $current['time'] ) ? $current['time'] : $daily['time'][0];

	$data = array(
		'place'    => ANGBANTAYOG_WEATHER_PLACE,
		'day'      => angbantayog_weather_dayname( $stamp_text ),
		'date'     => angbantayog_weather_datetext( $stamp_text ),
		'temp'     => round( $current['temperature_2m'] ),
		'code'     => isset( $current['weather_code'] ) ? (int) $current['weather_code'] : 3,
		'humidity' => isset( $current['relative_humidity_2m'] ) ? round( $current['relative_humidity_2m'] ) : null,
		'wind'     => isset( $current['wind_speed_10m'] ) ? round( $current['wind_speed_10m'] ) : null,
		'bearing'  => isset( $current['wind_direction_10m'] ) ? angbantayog_weather_bearing( $current['wind_direction_10m'] ) : null,
		'pressure' => isset( $current['surface_pressure'] ) ? round( $current['surface_pressure'], 1 ) : null,
		'updated'  => angbantayog_weather_clock( $stamp_text ),
		'days'     => $days,
	);

	// Open-Meteo refreshes about every 15 minutes, so caching longer than
	// that just serves stale readings for no saving.
	// Open-Meteo's current block moves every 15 minutes. Caching for 5 means
	// the banner picks a new reading up within minutes of it existing,
	// instead of adding up to another 15 on top.
	set_transient( angbantayog_weather_cache_key(), $data, 5 * MINUTE_IN_SECONDS );

	return $data;
}

/**
 * The whole weather banner, markup included.
 *
 * Shared by front-page.php and the REST route below, so the banner that
 * replaces itself every few minutes is built by the same code as the one
 * rendered with the page.
 */
function angbantayog_weather_banner_html() {
	$weather = angbantayog_weather();

	ob_start();

	if ( ! $weather ) :
		/*
		 * Deliberately not the old weather.gif: that image has a day and a
		 * temperature painted into it, so showing it here would serve readers
		 * invented weather as though it were a reading.
		 */
		?>
		<section class="weather-banner weather-banner--live" data-wx-banner aria-label="<?php esc_attr_e( 'Panahon ngayon', 'ang-bantayog' ); ?>">
			<div class="wx wx--empty">
				<div class="wx__now-col">
					<p class="wx__place">
						<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" class="wx__pin"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.6A2.6 2.6 0 1 1 14.6 9 2.6 2.6 0 0 1 12 11.6z" fill="currentColor"/></svg>
						<?php echo esc_html( ANGBANTAYOG_WEATHER_PLACE ); ?>
					</p>
					<p class="wx__when"><span class="wx__now" data-wx-clock></span></p>
					<p class="wx__label"><?php esc_html_e( 'Pansamantalang hindi makuha ang datos ng panahon.', 'ang-bantayog' ); ?></p>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	endif;

	$now = angbantayog_weather_code( $weather['code'] );
	?>
	<section class="weather-banner weather-banner--live" data-wx-banner aria-label="<?php esc_attr_e( 'Panahon ngayon', 'ang-bantayog' ); ?>">
		<div class="wx">
			<div class="wx__now-col">
				<p class="wx__place">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" class="wx__pin"><path d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.6A2.6 2.6 0 1 1 14.6 9 2.6 2.6 0 0 1 12 11.6z" fill="currentColor"/></svg>
					<?php echo esc_html( $weather['place'] ); ?>
				</p>

				<p class="wx__when">
					<span class="wx__now" data-wx-clock><?php
						echo esc_html( trim( sprintf( '%s, %s', $weather['day'], $weather['date'] ), ', ' ) );
					?></span>
				</p>

				<div class="wx__reading">
					<span class="wx__temp"><?php echo esc_html( $weather['temp'] ); ?>&deg;C</span>
					<?php echo angbantayog_weather_icon( $now['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>

				<p class="wx__label">
					<?php echo esc_html( $now['label'] ); ?>
					<?php
					/*
					 * No visible "measured at" stamp. Open-Meteo publishes its
					 * current block on a 15 minute interval, so that time is
					 * always a quarter hour behind the clock and reads as stale
					 * when it is simply how often the source updates. It stays
					 * in the title for anyone who wants it.
					 */
					?>
					<span class="wx__live" title="<?php
						/* translators: %s: clock time of the latest reading from the weather service */
						echo esc_attr( sprintf( __( 'Pinakabagong sukat ng serbisyo: %s', 'ang-bantayog' ), $weather['updated'] ) );
					?>"><?php esc_html_e( 'Live', 'ang-bantayog' ); ?></span>
				</p>

				<ul class="wx__stats">
					<?php if ( null !== $weather['humidity'] ) : ?>
						<li><span><?php esc_html_e( 'Halumigmig', 'ang-bantayog' ); ?></span><strong><?php echo esc_html( $weather['humidity'] ); ?>%</strong></li>
					<?php endif; ?>
					<?php if ( null !== $weather['wind'] ) : ?>
						<li><span><?php esc_html_e( 'Hangin', 'ang-bantayog' ); ?></span><strong><?php echo esc_html( $weather['wind'] ); ?> km/h</strong></li>
					<?php endif; ?>
					<?php if ( $weather['bearing'] ) : ?>
						<li><span><?php esc_html_e( 'Direksyon', 'ang-bantayog' ); ?></span><strong><?php echo esc_html( $weather['bearing'] ); ?></strong></li>
					<?php endif; ?>
					<?php if ( null !== $weather['pressure'] ) : ?>
						<li><span><?php esc_html_e( 'Presyon', 'ang-bantayog' ); ?></span><strong><?php echo esc_html( $weather['pressure'] ); ?> hPa</strong></li>
					<?php endif; ?>
				</ul>
			</div>

			<?php if ( $weather['days'] ) : ?>
				<ol class="wx__days">
					<?php foreach ( $weather['days'] as $day ) :
						$day_icon = angbantayog_weather_code( $day['code'] );
						?>
						<li class="wx__daycard">
							<span class="wx__dayname"><?php echo esc_html( $day['name'] ); ?></span>
							<?php echo angbantayog_weather_icon( $day_icon['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span class="wx__dayhigh"><?php echo esc_html( $day['high'] ); ?>&deg;</span>
							<span class="wx__daylow"><?php echo esc_html( $day['low'] ); ?>&deg;</span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
	</section>
	<?php

	return ob_get_clean();
}

/**
 * REST route the banner polls so it refreshes without a page reload.
 *
 * Reads through the same transient as the page render, so polling costs a
 * cache read, not an outbound request.
 */
function angbantayog_register_weather_route() {
	register_rest_route(
		'angbantayog/v1',
		'/weather',
		array(
			'methods'             => 'GET',
			'callback'            => 'angbantayog_weather_route',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'angbantayog_register_weather_route' );

function angbantayog_weather_route() {
	return new WP_REST_Response( array( 'html' => angbantayog_weather_banner_html() ), 200 );
}

/**
 * A column that shows one story at a time and slides to the next.
 *
 * Used by the Opinyon and Lathalain columns. Every post is rendered in the
 * same full-bleed .opinion-lead style and laid out in a flex track; the
 * script moves the track rather than swapping visibility, so the change
 * reads as a slide rather than a cut.
 */
function angbantayog_kolum_slider( $query, $empty_text, $interval = 3000 ) {
	if ( ! $query->have_posts() ) {
		printf( '<p class="empty">%s</p>', esc_html( $empty_text ) );
		return;
	}

	$slides = array();

	while ( $query->have_posts() ) {
		$query->the_post();
		ob_start();
		?>
		<article class="opinion-lead kolum-slide">
			<a class="opinion-lead__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php angbantayog_post_thumb( get_the_ID(), 'angbantayog-wide', 0, '' ); ?>
			</a>
			<div class="opinion-lead__body">
				<p class="tag-row">
					<?php foreach ( angbantayog_badge_labels( get_the_ID() ) as $label ) : ?>
						<span class="tag tag--solid"><?php echo esc_html( $label ); ?></span>
					<?php endforeach; ?>
				</p>
				<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
				<p class="byline"><?php echo esc_html( get_the_author() ); ?> &middot; <?php echo esc_html( get_the_date() ); ?></p>
			</div>
		</article>
		<?php
		$slides[] = ob_get_clean();
	}
	wp_reset_postdata();

	$count = count( $slides );
	?>
	<div class="kolum-slider" data-kolum-slider data-autoplay="<?php echo (int) $interval; ?>">
		<div class="kolum-slider__track">
			<?php echo implode( '', $slides ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</div>

		<?php if ( $count > 1 ) : ?>
			<div class="kolum-slider__dots">
				<?php for ( $i = 0; $i < $count; $i++ ) : ?>
					<button type="button" class="kolum-slider__dot<?php echo 0 === $i ? ' is-active' : ''; ?>" data-slide-to="<?php echo (int) $i; ?>">
						<span class="screen-reader-text"><?php
							/* translators: %d: story number within the slider */
							printf( esc_html__( 'Kuwento %d', 'ang-bantayog' ), (int) $i + 1 );
						?></span>
					</button>
				<?php endfor; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
   DRIFT WALL
   -------------------------------------------------------------------------
   A tilted 3D wall of article cards that drifts upward behind the rail,
   in the manner of the FloodSafe dashboard the design was taken from.

   The shape of it: a perspective container clips a stage that is far wider
   than the rail and rotated on two axes, so the columns recede and the
   cards at the edges are cut off mid-air. Each column carries its own
   track, its own duration and a negative animation-delay, which is what
   stops the three from marching in step and gives the scattered look.

   Each track holds its cards twice so the animation can loop by
   translating exactly -50% and land back where it started. Spacing is a
   margin on every card rather than a gap on the track: a gap leaves one
   fewer space than there are cards, so -50% lands half a gap short and the
   wall jumps once per loop.

   The second set is hidden from assistive tech and taken out of the tab
   order, since it is the same articles again.
   ------------------------------------------------------------------------- */

define( 'ANGBANTAYOG_DRIFT_COLS', 3 );

function angbantayog_drift_card( $item, $clone = false ) {
	$tab = $clone ? ' tabindex="-1"' : '';
	?>
	<article class="drift-card"<?php echo $clone ? ' data-clone="1" aria-hidden="true"' : ''; ?>>
		<a class="drift-card__media" href="<?php echo esc_url( $item['url'] ); ?>" tabindex="-1" aria-hidden="true">
			<?php echo $item['thumb']; // Built below; URL and alt already escaped. ?>
		</a>
		<div class="drift-card__body">
			<span class="drift-card__chip"><?php echo esc_html( $item['label'] ); ?></span>
			<h4 class="drift-card__title"><a href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $tab; ?>><?php echo esc_html( $item['title'] ); ?></a></h4>
		</div>
	</article>
	<?php
}

/**
 * @param WP_Query $query    Posts to put on the wall.
 * @param int      $per_card Seconds of drift per card. Holds the speed
 *                           steady: a column of three cards and one of six
 *                           should pass the eye at the same rate, so the
 *                           duration follows the card count.
 */
function angbantayog_drift_wall( $query, $per_card = 9 ) {
	if ( ! $query || ! $query->have_posts() ) {
		return;
	}

	$items = array();
	$i     = 0;

	while ( $query->have_posts() ) {
		$query->the_post();

		/*
		 * Eager, not lazy. These sit inside an overflow:hidden viewport, so
		 * a lazy thumbnail below the fold of the wall never loads until it
		 * is already on screen, and the card drifts in blank for a beat.
		 * "medium" caps at 300px, which is about right for a 190px column.
		 */
		if ( has_post_thumbnail( get_the_ID() ) ) {
			$thumb = get_the_post_thumbnail( get_the_ID(), 'medium', array(
				'alt'     => '',
				'loading' => 'eager',
			) );
		} else {
			$thumb = sprintf(
				'<img src="%s" alt="" loading="eager" />',
				esc_url( angbantayog_fallback_thumb( $i ) )
			);
		}

		// First category only. A post filed under three of them produces
		// "ISPORTS, KOLUM, OPINYON", which wraps to two lines and swamps a
		// 190px card.
		$labels = angbantayog_badge_labels( get_the_ID() );

		$items[] = array(
			'url'   => get_permalink(),
			'title' => get_the_title(),
			'label' => reset( $labels ),
			'thumb' => $thumb,
		);
		$i++;
	}
	wp_reset_postdata();

	// Deal the articles round-robin so neighbouring columns never show the
	// same story side by side.
	$cols    = ANGBANTAYOG_DRIFT_COLS;
	$buckets = array_fill( 0, $cols, array() );
	foreach ( $items as $n => $item ) {
		$buckets[ $n % $cols ][] = $item;
	}

	$col_w   = 190;
	$col_gap = 16;
	$stage_w = ( $cols * $col_w ) + ( ( $cols - 1 ) * $col_gap );

	// Depth per column, so the wall has thickness rather than reading as a
	// flat sheet that happens to be rotated.
	$depth = array( 26, 0, 18 );
	?>
	<div class="rail-block drift-wall">
		<h3 class="rail-block__title"><?php esc_html_e( 'Daloy ng Balita', 'ang-bantayog' ); ?></h3>
		<div class="drift-wall__viewport">
			<div class="drift-wall__stage" style="width: <?php echo (int) $stage_w; ?>px">
				<?php
				foreach ( $buckets as $c => $bucket ) :
					if ( empty( $bucket ) ) {
						continue;
					}
					// Prime numbers of seconds apart, so the columns take a
					// very long time to line back up with each other.
					$duration = max( 30, ( count( $bucket ) * (int) $per_card ) + ( $c * 7 ) );
					$delay    = -1 * round( $duration * $c / max( 1, $cols ), 1 );
					$left     = $c * ( $col_w + $col_gap );
					$z        = isset( $depth[ $c ] ) ? $depth[ $c ] : 0;
					?>
					<div class="drift-wall__col" style="left: <?php echo (int) $left; ?>px; width: <?php echo (int) $col_w; ?>px; transform: translateZ(<?php echo (int) $z; ?>px)">
						<div class="drift-wall__track" style="animation-duration: <?php echo (int) $duration; ?>s; animation-delay: <?php echo esc_attr( $delay ); ?>s">
							<?php
							foreach ( $bucket as $item ) {
								angbantayog_drift_card( $item, false );
							}
							foreach ( $bucket as $item ) {
								angbantayog_drift_card( $item, true );
							}
							?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
   MGA NAKALIGTAAN — pool for the stepping row
   ------------------------------------------------------------------------- */

define( 'ANGBANTAYOG_NAK_VISIBLE', 5 );    // cards across at desktop width
define( 'ANGBANTAYOG_NAK_MAX', 15 );       // enough to step through, small enough to ship

/**
 * Normalise a pool of posts for the sliding row.
 *
 * The row shows five and steps one at a time, wrapping, so the only hard
 * requirement is that there are at least five cards -- the clone set
 * covers the tail, and no short row can appear. A site with fewer than
 * five posts has its pool padded by wrapping around itself, since one
 * repeated card beats an empty section.
 *
 * @param array $pool Post objects, most wanted first.
 * @return array At least five post objects, or empty if there are none.
 */
function angbantayog_nak_pool( $pool ) {
	$want  = ANGBANTAYOG_NAK_VISIBLE;
	$total = count( $pool );

	if ( 0 === $total || $total >= $want ) {
		return $pool;
	}

	$padded = array();
	for ( $i = 0; $i < $want; $i++ ) {
		$padded[] = $pool[ $i % $total ];
	}
	return $padded;
}

/* -------------------------------------------------------------------------
   TUNGKOL SA AMIN — shared lookup
   -------------------------------------------------------------------------
   The page may have been created under either slug depending on how it was
   set up, so both are tried. The nav and the floating rail both need this,
   hence pulling it out of the nav builder.
   ------------------------------------------------------------------------- */

function angbantayog_about_page() {
	$about = get_page_by_path( 'about' );
	if ( ! $about ) {
		$about = get_page_by_path( 'tungkol-sa-amin' );
	}
	return $about;
}

function angbantayog_about_url() {
	$about = angbantayog_about_page();
	return $about ? get_permalink( $about ) : home_url( '/tungkol-sa-amin/' );
}

/* ============================================================
   PRESYO NG LANGIS (oil prices)

   Two halves, because they come from genuinely different worlds.

   World crude is live: Brent and WTI from AmericasOilWatch, a keyless
   JSON API, fetched server-side and cached. Their terms ask for
   attribution, so the strip carries a credit link -- do not remove it.

   Local pump prices are NOT live, and cannot be. The DOE publishes
   Philippine retail prices as weekly PDFs with no API, JSON or CSV
   behind them; the adjustment is announced Monday and takes effect
   Tuesday. So those are entered by an editor under Settings ->
   Presyo ng Langis, which is also simply what the paper already
   reports each week.
   ============================================================ */

const ANGBANTAYOG_OIL_OPTION = 'angbantayog_local_fuel';
const ANGBANTAYOG_OIL_CACHE  = 'angbantayog_crude_v1';

/**
 * Pull one benchmark from the API.
 *
 * @param string $slug 'wti' or 'brent'.
 * @return array|false
 */
function angbantayog_crude_one( $slug ) {
	$response = wp_remote_get(
		'https://americasoilwatch.com/api/v1/' . $slug,
		array( 'timeout' => 5, 'headers' => array( 'Accept' => 'application/json' ) )
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}

	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $body ) || ! isset( $body['priceUsd'] ) || ! is_numeric( $body['priceUsd'] ) ) {
		return false;
	}

	return array(
		'price'    => (float) $body['priceUsd'],
		'change'   => isset( $body['changePct'] ) && is_numeric( $body['changePct'] ) ? (float) $body['changePct'] : null,
		'observed' => isset( $body['observedAt'] ) ? (string) $body['observedAt'] : '',
		'contract' => isset( $body['contractLabel'] ) ? (string) $body['contractLabel'] : '',
		'status'   => isset( $body['quoteStatus'] ) ? (string) $body['quoteStatus'] : '',
	);
}

/**
 * Both benchmarks, cached.
 *
 * Fifteen minutes: their CDN caches for five, so anything shorter just
 * re-reads the same numbers, and "reasonable use" is a condition of the
 * key-free access. A failure is cached too, briefly -- otherwise every
 * visitor during an outage sits through a 5s timeout apiece.
 */
function angbantayog_crude_prices() {
	$cached = get_transient( ANGBANTAYOG_OIL_CACHE );
	if ( 'unavailable' === $cached ) {
		return false;
	}
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$data = array(
		'brent'   => angbantayog_crude_one( 'brent' ),
		'wti'     => angbantayog_crude_one( 'wti' ),
		'fetched' => time(),
	);

	// One of the two is enough to be worth showing; neither is a failure.
	if ( ! $data['brent'] && ! $data['wti'] ) {
		set_transient( ANGBANTAYOG_OIL_CACHE, 'unavailable', 5 * MINUTE_IN_SECONDS );
		return false;
	}

	set_transient( ANGBANTAYOG_OIL_CACHE, $data, 15 * MINUTE_IN_SECONDS );
	return $data;
}

/**
 * The locally entered pump prices.
 */
function angbantayog_local_fuel() {
	$saved = get_option( ANGBANTAYOG_OIL_OPTION, array() );
	return wp_parse_args(
		is_array( $saved ) ? $saved : array(),
		array(
			'area'      => 'SOCCSKSARGEN',
			'effective' => '',
			'gas'       => '',
			'gas_d'     => '',
			'diesel'    => '',
			'diesel_d'  => '',
			'kero'      => '',
			'kero_d'    => '',
		)
	);
}

/**
 * One price cell. $delta is the week-on-week change in pesos, or '' if
 * the editor left it blank.
 */
function angbantayog_fuel_cell( $label, $price, $delta ) {
	$has_price = '' !== trim( (string) $price );
	$has_delta = '' !== trim( (string) $delta ) && is_numeric( $delta );

	/* A change on its own is enough to render. The weekly adjustment is
	   what the paper actually reports -- "diesel down P4.00" -- and the
	   DOE sets it nationwide, so an editor can fill it in the moment it is
	   announced. The absolute pump price varies by region and means
	   hunting down the DOE's Mindanao PDF, which should not be the price
	   of showing this week's news. */
	if ( ! $has_price && ! $has_delta ) {
		return '';
	}

	$dir  = '';
	$mark = '';
	if ( $has_delta ) {
		$delta = (float) $delta;
		if ( $delta > 0 ) {
			$dir  = 'up';
			/* translators: %s: peso amount of the increase. */
			$mark = sprintf( __( 'taas ng %s', 'ang-bantayog' ), '₱' . number_format( abs( $delta ), 2 ) );
		} elseif ( $delta < 0 ) {
			$dir  = 'down';
			/* translators: %s: peso amount of the rollback. */
			$mark = sprintf( __( 'baba ng %s', 'ang-bantayog' ), '₱' . number_format( abs( $delta ), 2 ) );
		} else {
			$dir  = 'flat';
			$mark = __( 'walang galaw', 'ang-bantayog' );
		}
	}

	ob_start();
	?>
	<div class="oil__cell<?php echo $has_price ? '' : ' oil__cell--delta-only'; ?>">
		<span class="oil__label"><?php echo esc_html( $label ); ?></span>
		<?php if ( $has_price ) : ?>
			<span class="oil__value">&#8369;<?php echo esc_html( number_format( (float) $price, 2 ) ); ?></span>
		<?php endif; ?>
		<?php if ( $dir ) : ?>
			<span class="oil__delta oil__delta--<?php echo esc_attr( $dir ); ?>">
				<span aria-hidden="true"><?php echo 'up' === $dir ? '&#9650;' : ( 'down' === $dir ? '&#9660;' : '&#8212;' ); ?></span>
				<?php echo esc_html( $mark ); ?>
			</span>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * The strip. Shared by the template and the REST route so the two can
 * never drift apart -- the same arrangement the weather banner uses.
 */
function angbantayog_oil_strip_html() {
	$local = angbantayog_local_fuel();
	$crude = angbantayog_crude_prices();

	$cells  = angbantayog_fuel_cell( __( 'Gasolina', 'ang-bantayog' ), $local['gas'], $local['gas_d'] );
	$cells .= angbantayog_fuel_cell( __( 'Diesel', 'ang-bantayog' ), $local['diesel'], $local['diesel_d'] );
	$cells .= angbantayog_fuel_cell( __( 'Petrolyo', 'ang-bantayog' ), $local['kero'], $local['kero_d'] );

	// Nothing entered and no crude reachable: render nothing at all rather
	// than an empty bar taking up space on the front page.
	if ( '' === $cells && ! $crude ) {
		return '';
	}

	ob_start();
	?>
	<section class="oil" data-oil aria-label="<?php esc_attr_e( 'Presyo ng langis', 'ang-bantayog' ); ?>">
		<div class="container oil__inner">

			<div class="oil__head">
				<svg class="oil__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
					<path d="M3 21h11V4a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v17Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
					<path d="M5.5 6.5h6v4h-6z" fill="currentColor" opacity=".35"/>
					<path d="M14 8.5h2.6a1.4 1.4 0 0 1 1.4 1.4v7.2a1.8 1.8 0 0 0 3.6 0V11l-2.2-2.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
					<path d="M2 21h13" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
				</svg>
				<span class="oil__title"><?php esc_html_e( 'Presyo ng Langis', 'ang-bantayog' ); ?></span>
			</div>

			<?php if ( '' !== $cells ) : ?>
				<div class="oil__group oil__group--local">
					<p class="oil__group-title">
						<?php echo esc_html( $local['area'] ); ?>
						<?php if ( $local['effective'] ) : ?>
							<span class="oil__asof"><?php echo esc_html( $local['effective'] ); ?></span>
						<?php endif; ?>
					</p>
					<div class="oil__cells"><?php echo $cells; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above. ?></div>
				</div>
			<?php endif; ?>

			<?php if ( $crude ) : ?>
				<div class="oil__group oil__group--crude">
					<p class="oil__group-title">
						<span class="oil__live" aria-hidden="true"></span>
						<?php esc_html_e( 'Pandaigdigang krudo', 'ang-bantayog' ); ?>
						<span class="oil__asof"><?php esc_html_e( 'USD / bariles', 'ang-bantayog' ); ?></span>
					</p>
					<div class="oil__cells">
						<?php
						foreach ( array( 'brent' => 'Brent', 'wti' => 'WTI' ) as $key => $name ) :
							if ( empty( $crude[ $key ] ) ) {
								continue;
							}
							$row = $crude[ $key ];
							$dir = null === $row['change'] ? '' : ( $row['change'] > 0 ? 'up' : ( $row['change'] < 0 ? 'down' : 'flat' ) );
							?>
							<div class="oil__cell">
								<span class="oil__label"><?php echo esc_html( $name ); ?></span>
								<span class="oil__value">$<?php echo esc_html( number_format( $row['price'], 2 ) ); ?></span>
								<?php if ( $dir ) : ?>
									<span class="oil__delta oil__delta--<?php echo esc_attr( $dir ); ?>">
										<span aria-hidden="true"><?php echo 'up' === $dir ? '&#9650;' : ( 'down' === $dir ? '&#9660;' : '&#8212;' ); ?></span>
										<?php echo esc_html( number_format( abs( $row['change'] ), 2 ) ); ?>%
									</span>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>

			<p class="oil__credit">
				<?php if ( $crude ) : ?>
					<?php esc_html_e( 'Krudo:', 'ang-bantayog' ); ?>
					<a href="https://americasoilwatch.com" rel="noopener nofollow" target="_blank">AmericasOilWatch</a>.
				<?php endif; ?>
				<?php esc_html_e( 'Lokal na presyo: DOE, lingguhan.', 'ang-bantayog' ); ?>
			</p>

		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * REST: the strip's markup, so it can refresh without a page load.
 */
function angbantayog_register_oil_route() {
	register_rest_route(
		'angbantayog/v1',
		'/oil',
		array(
			'methods'             => 'GET',
			'callback'            => 'angbantayog_oil_route',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'angbantayog_register_oil_route' );

function angbantayog_oil_route() {
	return new WP_REST_Response( array( 'html' => angbantayog_oil_strip_html() ), 200 );
}

/* ---------- Settings -> Presyo ng Langis ---------- */

function angbantayog_oil_menu() {
	add_options_page(
		__( 'Presyo ng Langis', 'ang-bantayog' ),
		__( 'Presyo ng Langis', 'ang-bantayog' ),
		'manage_options',
		'angbantayog-oil',
		'angbantayog_oil_settings_page'
	);
}
add_action( 'admin_menu', 'angbantayog_oil_menu' );

function angbantayog_oil_register_setting() {
	register_setting(
		'angbantayog_oil',
		ANGBANTAYOG_OIL_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'angbantayog_oil_sanitize',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'angbantayog_oil_register_setting' );

/**
 * Prices are kept as strings, not floats: an empty field has to stay
 * empty so the strip can leave that fuel out, and 0.00 is a real value
 * (no change) that must survive a round trip.
 */
function angbantayog_oil_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$clean = array(
		'area'      => sanitize_text_field( $input['area'] ?? '' ),
		'effective' => sanitize_text_field( $input['effective'] ?? '' ),
	);

	foreach ( array( 'gas', 'diesel', 'kero' ) as $fuel ) {
		foreach ( array( $fuel, $fuel . '_d' ) as $field ) {
			$raw = isset( $input[ $field ] ) ? trim( (string) $input[ $field ] ) : '';
			$clean[ $field ] = ( '' === $raw || ! is_numeric( $raw ) ) ? '' : (string) (float) $raw;
		}
	}

	return $clean;
}

function angbantayog_oil_settings_page() {
	$v = angbantayog_local_fuel();
	$fuels = array(
		'gas'    => __( 'Gasolina (RON 91)', 'ang-bantayog' ),
		'diesel' => __( 'Diesel', 'ang-bantayog' ),
		'kero'   => __( 'Petrolyo / Kerosene', 'ang-bantayog' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Presyo ng Langis', 'ang-bantayog' ); ?></h1>

		<p style="max-width:40em">
			<?php esc_html_e( 'Ang pandaigdigang presyo ng krudo (Brent at WTI) ay kusang nag-a-update tuwing 15 minuto. Ang lokal na presyo sa ibaba ay manu-manong inilalagay, dahil ang DOE ay naglalabas ng lingguhang PDF lamang at walang awtomatikong pinagkukunan. Karaniwang inaanunsyo tuwing Lunes, epektibo tuwing Martes.', 'ang-bantayog' ); ?>
		</p>
		<p>
			<a href="https://doe.gov.ph/retail-pump-prices-mindanao" target="_blank" rel="noopener">
				<?php esc_html_e( 'DOE Mindanao pump prices', 'ang-bantayog' ); ?>
			</a>
		</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'angbantayog_oil' ); ?>
			<?php $n = ANGBANTAYOG_OIL_OPTION; ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ab-area"><?php esc_html_e( 'Lugar', 'ang-bantayog' ); ?></label></th>
					<td><input id="ab-area" class="regular-text" type="text" name="<?php echo esc_attr( $n ); ?>[area]" value="<?php echo esc_attr( $v['area'] ); ?>">
					<p class="description"><?php esc_html_e( 'Hal. SOCCSKSARGEN o Tacurong City', 'ang-bantayog' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="ab-eff"><?php esc_html_e( 'Petsa / linggo', 'ang-bantayog' ); ?></label></th>
					<td><input id="ab-eff" class="regular-text" type="text" name="<?php echo esc_attr( $n ); ?>[effective]" value="<?php echo esc_attr( $v['effective'] ); ?>">
					<p class="description"><?php esc_html_e( 'Hal. Disyembre 15, 2026', 'ang-bantayog' ); ?></p></td>
				</tr>
				<?php foreach ( $fuels as $key => $label ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $label ); ?></th>
						<td>
							<label><?php esc_html_e( 'Presyo kada litro', 'ang-bantayog' ); ?>
								&#8369; <input type="number" step="0.01" min="0" style="width:8em"
									name="<?php echo esc_attr( $n ); ?>[<?php echo esc_attr( $key ); ?>]"
									value="<?php echo esc_attr( $v[ $key ] ); ?>">
							</label>
							&nbsp;&nbsp;
							<label><?php esc_html_e( 'Taas / baba', 'ang-bantayog' ); ?>
								&#8369; <input type="number" step="0.01" style="width:8em"
									name="<?php echo esc_attr( $n ); ?>[<?php echo esc_attr( $key ); ?>_d]"
									value="<?php echo esc_attr( $v[ $key . '_d' ] ); ?>">
							</label>
							<p class="description"><?php esc_html_e( 'Sapat na ang "Taas / baba" kahit walang presyo — lalabas ang pagbabago mismo. Negatibo = rollback (hal. -4.00). Iwanang blangko ang dalawa upang itago ang gasolinang ito.', 'ang-bantayog' ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/* ============================================================
   LIVE SEARCH SUGGESTIONS

   A small endpoint of its own rather than core's /wp/v2/search,
   because the suggestions need a thumbnail, the category badges and
   -- importantly -- the same title fallback the rest of the theme
   uses. Several multimedia posts have no title in WordPress and
   core's search would return them as blank rows.
   ============================================================ */

const ANGBANTAYOG_SEARCH_MAX = 6;

function angbantayog_register_search_route() {
	register_rest_route(
		'angbantayog/v1',
		'/search',
		array(
			'methods'             => 'GET',
			'callback'            => 'angbantayog_search_route',
			'permission_callback' => '__return_true',
			'args'                => array(
				'q' => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'angbantayog_register_search_route' );

function angbantayog_search_route( WP_REST_Request $request ) {
	$term = trim( (string) $request->get_param( 'q' ) );

	// Two characters is the floor: a single letter matches most of the
	// archive and the dropdown becomes noise rather than a shortcut.
	if ( mb_strlen( $term ) < 2 ) {
		return new WP_REST_Response( array( 'items' => array(), 'term' => $term ), 200 );
	}

	$query = new WP_Query(
		array(
			's'                   => $term,
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => ANGBANTAYOG_SEARCH_MAX,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'orderby'             => 'relevance',
		)
	);

	$items = array();

	foreach ( $query->posts as $post ) {
		$thumb = '';
		if ( has_post_thumbnail( $post->ID ) ) {
			$thumb = (string) get_the_post_thumbnail_url( $post->ID, 'thumbnail' );
		} else {
			$video = function_exists( 'angbantayog_youtube_id' ) ? angbantayog_youtube_id( $post->ID ) : '';
			if ( $video ) {
				$thumb = angbantayog_youtube_thumb( $video, 'mqdefault' );
			}
		}

		/* get_the_title(), NOT angbantayog_entry_title(): that one is the
		   fallback path only -- it reads a video's name out of oEmbed meta
		   and returns "(Walang pamagat)" for everything else, so calling it
		   directly labelled every single result as untitled. get_the_title()
		   gives the real headline and already runs the same fallback through
		   the the_title filter, which applies here because a REST request is
		   not is_admin(). The explicit check below covers the case where that
		   filter is ever unhooked. */
		$title = wp_strip_all_tags( get_the_title( $post->ID ) );
		if ( '' === trim( $title ) ) {
			$title = wp_strip_all_tags( angbantayog_entry_title( $post->ID ) );
		}

		$items[] = array(
			'id'    => $post->ID,
			'title' => $title,
			'link'  => get_permalink( $post->ID ),
			'cats'  => implode( ', ', angbantayog_badge_labels( $post->ID ) ),
			'date'  => get_the_date( 'M j, Y', $post->ID ),
			'thumb' => $thumb,
		);
	}

	wp_reset_postdata();

	return new WP_REST_Response(
		array(
			'items' => $items,
			'term'  => $term,
			'all'   => get_search_link( $term ),
		),
		200
	);
}
