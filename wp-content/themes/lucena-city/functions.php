<?php
/**
 * Lucena City theme.
 *
 * @package LucenaCity
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/navigation.php';
require_once __DIR__ . '/inc/blocks.php';

/** The theme's layout relies on helpers in the Lucena Core plugin. */
function lucena_theme_ready(): bool {
	return function_exists( 'lucena_icon' );
}
add_action( 'admin_notices', static function () {
	if ( ! lucena_theme_ready() ) {
		echo '<div class="notice notice-error"><p>The Lucena City theme needs the <strong>Lucena Core</strong> plugin. Please activate it.</p></div>';
	}
} );

add_action( 'after_setup_theme', static function () {
	register_nav_menus( array(
		'primary' => 'Main menu (desktop, and the More panel on phones)',
		'mobile'  => 'Phone bottom bar (up to 4 items)',
		'footer'  => 'Footer links',
	) );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/main.css' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
	remove_action( 'wp_footer', 'the_block_template_skip_link' );
} );

add_action( 'wp_enqueue_scripts', static function () {
	$dir = get_stylesheet_directory();
	wp_enqueue_style( 'lucena-city', get_stylesheet_directory_uri() . '/assets/css/main.css', array(), (string) filemtime( "$dir/assets/css/main.css" ) );
	wp_enqueue_script( 'lucena-city', get_stylesheet_directory_uri() . '/assets/js/site.js', array(), (string) filemtime( "$dir/assets/js/site.js" ), array( 'strategy' => 'defer', 'in_footer' => false ) );
}, 20 );

/** Image address for the seal: the one chosen in Website Settings, otherwise the interim copy taken from the mockup. */
function lucena_seal_url( string $size = 'medium' ): string {
	$logo = function_exists( 'lucena_setting' ) ? (int) lucena_setting( 'seal' ) : 0;
	$url  = $logo ? wp_get_attachment_image_url( $logo, $size ) : '';
	return $url ? $url : get_stylesheet_directory_uri() . '/assets/img/seal-interim' . ( 'thumbnail' === $size ? '-144' : '' ) . '.webp';
}

/** Preload the two weights used above the fold, and decide early whether to show the seal loader. */
add_action( 'wp_head', static function () {
	foreach ( array( 400, 600 ) as $weight ) {
		printf( '<link rel="preload" href="%s/assets/fonts/poppins-latin-%d-normal.woff2" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_stylesheet_directory_uri() ), (int) $weight );
	}
	printf( '<link rel="icon" href="%s">' . "\n", esc_url( get_stylesheet_directory_uri() . '/assets/img/seal-interim.png' ) );
	echo '<meta name="theme-color" content="#0C1670">' . "\n";
	if ( is_front_page() ) {
		// Once per visit, never with reduced motion, and only when session storage works.
		echo "<script>try{if(!sessionStorage.getItem('lcSeal')&&!matchMedia('(prefers-reduced-motion: reduce)').matches){sessionStorage.setItem('lcSeal','1');document.documentElement.classList.add('lc-loading')}}catch(e){}</script>\n";
	}
}, 2 );

/** The header lies over the hero when a page opens with one. */
function lucena_header_over(): bool {
	$post = is_front_page() && is_singular() ? get_queried_object() : null;
	return $post instanceof WP_Post && str_starts_with( ltrim( $post->post_content ), '<!-- wp:lucena/hero' );
}
add_filter( 'body_class', static fn( $classes ) => lucena_header_over() ? array_merge( $classes, array( 'lc-over' ) ) : $classes );

add_action( 'wp_body_open', static function () {
	if ( is_front_page() ) {
		printf( '<div class="lc-loader" aria-hidden="true"><div class="lc-loader__seal"><svg viewBox="0 0 160 160" fill="none"><circle class="lc-loader__track" cx="80" cy="80" r="74"/><circle class="lc-loader__ring" cx="80" cy="80" r="74"/></svg><img src="%s" alt="" width="124" height="124"></div></div>', esc_url( lucena_seal_url() ) );
	}
}, 1 );

/** The parent theme's patterns don't follow the city's design, so keep them out of the inserter. */
add_action( 'init', static function () {
	foreach ( WP_Block_Patterns_Registry::get_instance()->get_all_registered() as $pattern ) {
		if ( str_starts_with( $pattern['name'], 'twentytwentyfive/' ) ) {
			unregister_block_pattern( $pattern['name'] );
		}
	}
}, 20 );
remove_theme_support( 'core-block-patterns' );

add_filter( 'excerpt_length', static fn() => 28 );
add_filter( 'excerpt_more', static fn() => '…' );
add_filter( 'get_the_archive_title_prefix', '__return_empty_string' );
