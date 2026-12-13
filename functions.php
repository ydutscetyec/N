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
 * Webfonts — Bitter (masthead), Archivo (nav), Source Serif 4 (headlines),
 * Inter (body). Bitter and Archivo are pulled in at the single weight each
 * is actually used at, so the header costs one small extra request.
 */
function angbantayog_fonts() {
	wp_enqueue_style(
		'angbantayog-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400..700;1,400&family=Source+Serif+4:opsz,wght@8..60,400..900&display=swap',
		array(),
		null
	);

	// Masthead and nav faces, requested separately so a problem with this
	// one cannot take the body and headline fonts down with it. If it fails
	// to load, --masthead and --nav fall back to Source Serif 4 and Inter.
	wp_enqueue_style(
		'angbantayog-fonts-header',
		'https://fonts.googleapis.com/css2?family=Archivo:wght@600;700&family=Bitter:wght@900&display=swap',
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
	wp_enqueue_script( 'ang-bantayog-script', get_template_directory_uri() . '/script.js', array(), angbantayog_asset_version( 'script.js' ), true );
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
	return get_template_directory_uri() . '/assets/' . $file;
}

/**
 * Print a post's thumbnail
 */
function angbantayog_post_thumb( $post_id, $size = 'angbantayog-featured', $fallback_index = 0, $alt = '' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		echo get_the_post_thumbnail( $post_id, $size, array( 'alt' => esc_attr( $alt ) ) );
	} else {
		printf(
			'<img src="%s" alt="%s" loading="lazy" />',
			esc_url( angbantayog_fallback_thumb( $fallback_index ) ),
			esc_attr( $alt ? $alt : get_the_title( $post_id ) )
		);
	}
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
define( 'ANGBANTAYOG_NAV_CACHE', 'angbantayog_nav_panels_v2' );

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

			$items[] = array(
				'title' => get_the_title( $entry ),
				'url'   => get_permalink( $entry ),
				'img'   => $src ? array(
					'url' => $src[0],
					'w'   => $src[1],
					'h'   => $src[2],
				) : null,
			);
		}
	}

	$cache[ $slug ] = $items;
	set_transient( ANGBANTAYOG_NAV_CACHE, $cache, 10 * MINUTE_IN_SECONDS );

	return $items;
}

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
			'<img data-nav-src="%s" width="%d" height="%d" alt="" decoding="async">',
			esc_url( $entry['img']['url'] ),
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

	$about = get_page_by_path( 'about' );
	if ( ! $about ) {
		$about = get_page_by_path( 'tungkol-sa-amin' );
	}
	$links[] = array(
		'slug'  => $about ? $about->post_name : 'tungkol-sa-amin',
		'label' => __( 'Tungkol Sa Amin', 'ang-bantayog' ),
		'url'   => $about ? get_permalink( $about ) : home_url( '/tungkol-sa-amin/' ),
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
			var saved = localStorage.getItem('angbantayog-theme');
			var dark = saved ? saved === 'dark'
				: (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
			document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
		} catch (e) {}
	})();
	</script>
	<?php
}
add_action( 'wp_head', 'angbantayog_theme_mode_boot', 1 );

/**
 * Point the theme's search form at real WordPress search
 */
function angbantayog_search_form( $form ) {
	return '<form class="search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">
		<input id="searchInput" type="search" name="s" value="' . get_search_query() . '" placeholder="Maghanap ng artikulo" aria-label="Search articles" />
	</form>';
}
add_filter( 'get_search_form', 'angbantayog_search_form' );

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
