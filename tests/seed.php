<?php
/**
 * Fills a local or staging copy with the approved sitemap and labelled placeholders.
 * Run once on an empty site:  wp eval-file tests/seed.php /folder/with/photos
 * Add "samples" as a second argument for clearly marked layout samples (local testing only).
 */
defined( 'ABSPATH' ) || exit;
if ( get_page_by_path( 'the-city' ) ) {
	WP_CLI::error( 'This site already has pages. Nothing was changed.' );
}
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$photos  = rtrim( $args[0] ?? '', '/' );
$samples = 'samples' === ( $args[1] ?? '' );
$block   = static fn( string $name, array $attrs = array() ) => get_comment_delimited_block_content( $name, $attrs, '' );
$photo   = static function ( string $file, string $alt ) use ( $photos ) {
	if ( ! is_file( "$photos/$file" ) ) {
		return 0;
	}
	$tmp = wp_tempnam( $file );
	copy( "$photos/$file", $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), 0 );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
};
$page = static function ( string $title, string $slug, string $content, int $parent = 0, string $excerpt = '', int $order = 0 ) {
	return wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_parent' => $parent, 'post_excerpt' => $excerpt, 'menu_order' => $order ) ) );
};
$todo = static fn( string $items, string $source ) => $block( 'lucena/content-needed', array( 'items' => $items, 'source' => $source ) );

$ready = require dirname( __DIR__ ) . '/tools/page-content.php';
lucena_create_document_categories();
update_option( 'timezone_string', 'Asia/Manila' );
update_option( 'default_comment_status', 'closed' );
update_option( 'blog_public', '0' );
update_option( 'posts_per_page', 10 );
update_option( 'lucena_settings', lucena_sanitize_settings( array( 'show_placeholders' => '1' ) ) );
$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );

// Sections and pages from the content document.
$tree = array(
	'the-city'     => array( 'The City', array(
		'about'     => array( 'Lucena City', 'City profile text', 'City Government' ),
		'history'   => array( 'History', "City history text\nHistorical photographs", 'City Government' ),
		'economy'   => array( 'Economy', 'Economic profile with sources and dates', 'City Government' ),
		'geography' => array( 'Location and Geography', "Location and geography text\nOfficial map", 'City Government' ),
		'barangays' => array( 'Barangays', 'Official list of barangays with contact details', 'City Government' ),
		'landmarks' => array( 'Landmarks', "Approved list of landmarks\nPhotographs and descriptions", 'City Government' ),
	) ),
	'governance'   => array( 'Governance', array(
		'mission-vision' => array( 'Mission and Vision', 'Approved mission and vision statements', 'Office of the City Mayor' ),
		'mayor'          => array( 'City Mayor', "Approved name, title and biography\nOfficial photograph", 'Office of the City Mayor' ),
		'vice-mayor-and-sangguniang-panlungsod' => array( 'Vice Mayor and Sangguniang Panlungsod', "Approved names, titles and committees\nOfficial photographs", 'Sangguniang Panlungsod' ),
		'departments-and-offices' => array( 'Departments and Offices', 'Office names, heads, services, locations and contact details', 'City Government' ),
		'gad-corner'     => array( 'GAD Corner', 'Gender and Development programs, reports and contacts', 'City Government' ),
	) ),
	'business'     => array( 'Business', array(
		'why-invest'       => array( 'Why Invest in Lucena City', 'LEDIPO investment profile', 'LEDIPO' ),
		'permits'          => array( 'Business Application and Renewal', "Steps to register a new business\nSteps to renew a business permit\nList of requirements, fees and processing times", 'BPLO' ),
		'business-locator' => array( 'Business Locator', 'Confirmation of whether a locator exists, and its data or web address', 'BPLO' ),
		'online-payment'   => array( 'Online Payment', 'Confirmation of the official payment service and its web address', 'City Government' ),
	) ),
	'transparency' => array( 'Transparency', array() ),
);
$intro = array(
	'the-city'     => 'Get to know Lucena: its story, its barangays and its landmarks.',
	'governance'   => 'The people and offices that serve Lucena City.',
	'business'     => 'Start, renew and grow a business in Lucena City.',
	'transparency' => 'Budgets, bids, ordinances and other public documents of the City Government.',
);
$ids   = array();
$order = 0;
foreach ( $tree as $slug => list( $title, $children ) ) {
	$list          = array_map( static fn( $child, $row ) => array( 'label' => $row[0], 'url' => "/$slug/$child/" ), array_keys( $children ), $children );
	$content       = 'transparency' === $slug
		? $block( 'lucena/document-library' ) . $block( 'lucena/document-categories', array( 'title' => 'Browse by category', 'showSearch' => false ) )
		: $block( 'lucena/link-index', array( 'title' => 'In this section', 'items' => $list, 'tone' => 'white' ) );
	$ids[ $slug ] = $page( $title, $slug, $content, 0, $intro[ $slug ], ++$order );
	foreach ( $children as $child => $row ) {
		$ids[ "$slug/$child" ] = $page( $row[0], $child, $ready[ "$slug/$child" ] ?? $todo( $row[1], $row[2] ), $ids[ $slug ], '', ++$order );
	}
}
$ids['news']    = $page( 'News', 'news', '', 0, 'Announcements and stories from the City Government.' );
$ids['events']  = $page( 'Events', 'events', $ready['events'], 0, 'Public activities of the City Government.' );
$ids['contact'] = $page( 'Contact Us', 'contact', $ready['contact'], 0, 'Reach the City Government of Lucena.' );
$ids['privacy'] = $page( 'Privacy Notice', 'privacy-notice', $ready['privacy-notice'] );
$ids['access']  = $page( 'Accessibility', 'accessibility', $ready['accessibility'] );

$ids['home'] = $page( 'Home', 'home',
	$block( 'lucena/hero', array(
		'eyebrow' => 'Welcome to Lucena City', 'heading' => 'The only 1st class highly urbanized city (HUC) in CALABARZON',
		'imageId' => $photo( 'hall.jpg', 'The Lucena City Government Complex' ),
		'buttonLabel' => 'About the city', 'buttonUrl' => '/the-city/', 'button2Label' => 'Offices and departments', 'button2Url' => '/governance/departments-and-offices/',
		'note' => 'Headline and photo need city approval',
	) )
	. $block( 'lucena/projects' )
	. $block( 'lucena/news' )
	. $block( 'lucena/quick-links', array( 'items' => array(
		array( 'label' => 'Register or renew a business', 'url' => '/business/permits/', 'icon' => 'store' ),
		array( 'label' => 'Online payment', 'url' => '/business/online-payment/', 'icon' => 'peso' ),
		array( 'label' => 'Citizen’s Charter', 'url' => '/transparency/?doc_cat=citizens-charter#documents', 'icon' => 'charter' ),
		array( 'label' => 'Bids and awards', 'url' => '/transparency/?doc_cat=bids-and-awards#documents', 'icon' => 'gavel' ),
		array( 'label' => 'Ordinances', 'url' => '/transparency/?doc_cat=ordinances-and-resolutions#documents', 'icon' => 'document' ),
		array( 'label' => 'Offices', 'url' => '/governance/departments-and-offices/', 'icon' => 'governance' ),
	) ) )
	. $block( 'lucena/link-index', array( 'title' => 'Get to know Lucena City', 'text' => 'Its history, its economy, and the places and communities that make it home.', 'items' => array(
		array( 'label' => 'History', 'url' => '/the-city/history/' ), array( 'label' => 'Economy', 'url' => '/the-city/economy/' ), array( 'label' => 'Location and Geography', 'url' => '/the-city/geography/' ), array( 'label' => 'Barangays', 'url' => '/the-city/barangays/' ), array( 'label' => 'Landmarks', 'url' => '/the-city/landmarks/' ),
	) ) )
	. $block( 'lucena/feature-panel', array( 'title' => 'Why invest in Lucena City', 'text' => 'Find out about investing here, then see how to register or renew a business.', 'note' => 'LEDIPO investment profile needed', 'buttonLabel' => 'See the investment page', 'buttonUrl' => '/business/why-invest/', 'items' => array(
		array( 'label' => 'Business application and renewal', 'text' => 'New permits, renewals and requirements', 'url' => '/business/permits/', 'icon' => 'checklist' ),
		array( 'label' => 'Business locator', 'text' => 'Find registered businesses', 'url' => '/business/business-locator/', 'icon' => 'map' ),
		array( 'label' => 'Online payment', 'text' => 'Paying the City Government', 'url' => '/business/online-payment/', 'icon' => 'peso' ),
	) ) )
	. $block( 'lucena/document-categories', array( 'title' => 'Open to everyone', 'text' => 'Search the City Government’s public documents, or browse them by category.' ) )
);
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $ids['home'] );
update_option( 'page_for_posts', $ids['news'] );

// Flagship projects, named exactly as in the content document.
$projects = array(
	array( 'Sa Lucena, VIP Ka', 'The “Sa Lucena, VIP Ka!” program puts every Lucenahin first through accessible, efficient, and people-centered public service.', 'vip.jpg', 'Two women hold a certificate of recognition and give a thumbs up' ),
	array( 'MAMA' ),
	array( 'Traffic Rerouting Scheme', '', 'traffic.jpg', 'Traffic rerouting banner: Merchan Street is one way from Perez Street to Juarez Street, effective February 2, 2026' ),
	array( 'Kalsadamayan' ), array( 'People’s Day' ), array( 'Lucena Public Market Central Terminal/Paya' ), array( 'JourneyOfHope/DLL' ), array( 'Ligtas Boomtis' ), array( 'Boomerang' ), array( 'Emergency 911/Command Center' ),
);
foreach ( $projects as $i => $row ) {
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'lucena_project', 'post_status' => 'publish', 'post_title' => $row[0], 'post_excerpt' => $row[1] ?? '', 'menu_order' => $i + 1 ) ) );
	if ( ! empty( $row[2] ) ) {
		set_post_thumbnail( $id, $photo( $row[2], $row[3] ) );
	}
}

// Menus.
$menu = static function ( string $name, string $location ) {
	$id  = wp_create_nav_menu( $name );
	$all = get_theme_mod( 'nav_menu_locations', array() );
	set_theme_mod( 'nav_menu_locations', array( $location => $id ) + $all );
	return $id;
};
$item = static fn( int $menu_id, int $page_id, int $parent = 0, string $class = '', string $label = '' ) => wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $page_id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent, 'menu-item-classes' => $class, 'menu-item-title' => $label ) );
$main = $menu( 'Main menu', 'primary' );
foreach ( $tree as $slug => list( , $children ) ) {
	$top = $item( $main, $ids[ $slug ] );
	foreach ( array_keys( $children ) as $child ) {
		$item( $main, $ids[ "$slug/$child" ], $top );
	}
	if ( 'transparency' === $slug ) {
		foreach ( get_terms( array( 'taxonomy' => 'lucena_doc_category', 'hide_empty' => false, 'orderby' => 'term_id' ) ) as $term ) {
			wp_update_nav_menu_item( $main, 0, array( 'menu-item-type' => 'custom', 'menu-item-title' => $term->name, 'menu-item-url' => home_url( "/transparency/?doc_cat={$term->slug}#documents" ), 'menu-item-status' => 'publish', 'menu-item-parent-id' => $top ) );
		}
	}
}
$item( $main, $ids['news'] );
$bar = $menu( 'Phone bottom bar', 'mobile' );
$item( $bar, $ids['home'], 0, 'icon-home' );
$item( $bar, $ids['the-city'], 0, 'icon-city' );
$item( $bar, $ids['governance'], 0, 'icon-governance' );
$item( $bar, $ids['business'], 0, 'icon-business' );
$foot = $menu( 'Footer links', 'footer' );
foreach ( array( 'the-city', 'governance', 'business', 'transparency', 'news', 'events', 'contact', 'privacy', 'access' ) as $key ) {
	$item( $foot, $ids[ $key ] );
}
wp_delete_post( 1, true );

if ( $samples ) {
	$cats = array( wp_create_category( 'Announcements' ), wp_create_category( 'Community' ) );
	foreach ( range( 1, 13 ) as $n ) {
		$long = 1 === $n % 4 ? ' with a longer title that runs over two or three lines to test the layout' : '';
		wp_insert_post( array( 'post_status' => 'publish', 'post_title' => "Sample headline $n$long", 'post_content' => str_repeat( "<!-- wp:paragraph --><p>Sample text for checking the layout. It is not city news and will be replaced by an approved article.</p><!-- /wp:paragraph -->\n", 4 ), 'post_excerpt' => 'Sample summary for checking the layout. An approved article will replace it.', 'post_category' => array( $cats[ $n % 2 ] ), 'post_date' => gmdate( 'Y-m-d H:i:s', time() - $n * DAY_IN_SECONDS ) ) );
	}
}
flush_rewrite_rules();
WP_CLI::success( 'Pages, menus, projects and settings created.' );
