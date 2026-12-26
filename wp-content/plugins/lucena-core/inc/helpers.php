<?php
/**
 * Shared helpers.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

/** Read one website setting. */
function lucena_setting( string $key, string $fallback = '' ): string {
	$all = get_option( 'lucena_settings', array() );
	return isset( $all[ $key ] ) && '' !== $all[ $key ] ? (string) $all[ $key ] : $fallback;
}

/** Whether "Content needed" labels are visible (staging only). */
function lucena_show_placeholders(): bool {
	return '1' === lucena_setting( 'show_placeholders' );
}

/** A visible label for content the city still has to supply. Empty on the public site. */
function lucena_needed( string $what ): string {
	return lucena_show_placeholders()
		? '<span class="lc-needed">' . lucena_icon( 'pencil' ) . '<span>' . esc_html( $what ) . '</span></span>'
		: '';
}

/** Turn a stored link into a full URL. Accepts "/path/", "#anchor", tel:, mailto: and full URLs. */
function lucena_url( string $url ): string {
	$url = trim( $url );
	if ( str_starts_with( $url, '/' ) && ! str_starts_with( $url, '//' ) ) {
		return esc_url( home_url( $url ) );
	}
	return esc_url( $url );
}

/** Breadcrumb trail as [label, url] pairs. The last item has no URL. */
function lucena_breadcrumbs(): array {
	$trail = array( array( __( 'Home', 'lucena-core' ), home_url( '/' ) ) );
	$news  = (int) get_option( 'page_for_posts' );
	if ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_queried_object_id() ) ) as $id ) {
			$trail[] = array( get_the_title( $id ), get_permalink( $id ) );
		}
		$trail[] = array( get_the_title( get_queried_object_id() ), '' );
	} elseif ( is_search() ) {
		$trail[] = array( __( 'Search', 'lucena-core' ), '' );
	} elseif ( is_404() ) {
		$trail[] = array( __( 'Page not found', 'lucena-core' ), '' );
	} elseif ( is_home() ) {
		$trail[] = array( $news ? get_the_title( $news ) : __( 'News', 'lucena-core' ), '' );
	} else {
		if ( $news ) {
			$trail[] = array( get_the_title( $news ), get_permalink( $news ) );
		}
		$trail[] = array( is_singular() ? get_the_title( get_queried_object_id() ) : wp_strip_all_tags( get_the_archive_title() ), '' );
	}
	return $trail;
}

/**
 * Hosting caches pages for a week unless told otherwise, which would hide new announcements.
 * Let the CDN keep a page for one minute and make browsers check for updates.
 */
add_action( 'send_headers', static function () {
	if ( ! is_user_logged_in() && ! headers_sent() ) {
		header( 'Cache-Control: public, max-age=0, s-maxage=60, must-revalidate' );
	}
} );
