<?php
/**
 * Search and social metadata. WordPress itself provides titles, canonical links on single pages and the XML sitemap.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

function lucena_meta_description(): string {
	$id = is_front_page() ? (int) get_option( 'page_on_front' ) : ( is_home() ? (int) get_option( 'page_for_posts' ) : ( is_singular() ? get_queried_object_id() : 0 ) );
	if ( $id && has_excerpt( $id ) ) {
		$text = get_post_field( 'post_excerpt', $id );
	} elseif ( is_single() ) {
		$text = wp_strip_all_tags( strip_shortcodes( excerpt_remove_blocks( get_post_field( 'post_content', $id ) ) ) );
	} elseif ( is_category() || is_tag() ) {
		$text = get_the_archive_description() ?: single_term_title( '', false ) . ' news from the City Government of Lucena.';
	} elseif ( $id && ! is_front_page() ) {
		$text = get_the_title( $id ) . '. Information from the City Government of Lucena, Quezon Province.';
	} else {
		$text = 'Official website of the City Government of Lucena, Quezon Province: services, news, offices and public documents.';
	}
	return wp_html_excerpt( trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $text ) ) ), 160, '…' );
}

function lucena_canonical(): string {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}
	if ( is_home() || is_archive() ) {
		return get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ), false );
	}
	return '';
}

/** Filtered lists and search results should not be indexed as separate pages. */
add_filter( 'wp_robots', static function ( $robots ) {
	$filtered = array_intersect( array( 'doc_q', 'doc_cat', 'doc_year', 'doc_page', 'sent' ), array_keys( $_GET ) ); // phpcs:ignore WordPress.Security.NonceVerification
	return $filtered || is_search() || is_date() || is_author() ? array( 'noindex' => true, 'follow' => true ) : $robots;
}, 20 );

add_action( 'wp_head', static function () {
	if ( is_404() || is_search() ) {
		return;
	}
	$title = wp_get_document_title();
	$text  = lucena_meta_description();
	$url   = lucena_canonical();
	$image = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : ( (int) lucena_setting( 'seal' ) ? wp_get_attachment_image_url( (int) lucena_setting( 'seal' ), 'large' ) : '' );
	echo '<meta name="description" content="' . esc_attr( $text ) . '">' . "\n";
	if ( ! is_singular() && $url ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '">' . "\n";
	}
	foreach ( array_filter( array( 'og:type' => is_single() ? 'article' : 'website', 'og:site_name' => 'City Government of Lucena', 'og:locale' => 'en_PH', 'og:title' => $title, 'og:description' => $text, 'og:url' => $url, 'og:image' => $image ) ) as $name => $value ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $name ), esc_attr( $value ) );
	}
	echo '<meta name="twitter:card" content="' . ( is_single() && $image ? 'summary_large_image' : 'summary' ) . '">' . "\n";

	$org = home_url( '/#organization' );
	$graph = array( array_filter( array(
		'@type'     => 'GovernmentOrganization',
		'@id'       => $org,
		'name'      => 'City Government of Lucena',
		'url'       => home_url( '/' ),
		'logo'      => $image && ! is_singular() ? $image : null,
		'telephone' => lucena_setting( 'phone' ),
		'email'     => lucena_setting( 'email' ),
		'address'   => array_filter( array( '@type' => 'PostalAddress', 'streetAddress' => preg_replace( '/\s*\R\s*/', ', ', lucena_setting( 'address' ) ), 'addressLocality' => 'Lucena City', 'addressRegion' => 'Quezon', 'addressCountry' => 'PH' ) ),
		'sameAs'    => lucena_setting( 'facebook' ) ? array( lucena_setting( 'facebook' ) ) : null,
	) ) );
	if ( is_front_page() ) {
		$graph[] = array( '@type' => 'WebSite', 'name' => 'City Government of Lucena', 'url' => home_url( '/' ), 'publisher' => array( '@id' => $org ) );
	} else {
		$items = array();
		foreach ( lucena_breadcrumbs() as $i => list( $label, $link ) ) {
			$items[] = array_filter( array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => $link ) );
		}
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $items );
	}
	if ( is_single() ) {
		$graph[] = array_filter( array( '@type' => 'NewsArticle', 'headline' => wp_html_excerpt( get_the_title(), 110 ), 'description' => $text, 'datePublished' => get_the_date( 'c' ), 'dateModified' => get_the_modified_date( 'c' ), 'mainEntityOfPage' => $url, 'image' => has_post_thumbnail() ? array( $image ) : null, 'author' => array( '@id' => $org ), 'publisher' => array( '@id' => $org ) ) );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}, 5 );

add_filter( 'wp_sitemaps_add_provider', static fn( $provider, $name ) => 'users' === $name ? false : $provider, 10, 2 );
