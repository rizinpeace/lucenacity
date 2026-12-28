<?php
/**
 * Layout blocks used by the theme's templates. They are not offered in the page editor.
 *
 * @package LucenaCity
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
	wp_register_script( 'lucena-city-editor', get_stylesheet_directory_uri() . '/assets/js/editor.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor' ), (string) filemtime( get_stylesheet_directory() . '/assets/js/editor.js' ), true );
	foreach ( array( 'site-header', 'site-footer', 'page-header', 'section-nav', 'article-header', 'article-footer', 'news-list', 'not-found' ) as $slug ) {
		register_block_type( "lucena-city/$slug", array(
			'api_version'     => 3,
			'title'           => ucwords( str_replace( '-', ' ', $slug ) ),
			'category'        => 'theme',
			'supports'        => array( 'inserter' => false, 'html' => false ),
			'editor_script'   => 'lucena-city-editor',
			'render_callback' => static function () use ( $slug ) {
				if ( ! lucena_theme_ready() ) {
					return '';
				}
				ob_start();
				call_user_func( 'lucena_render_' . str_replace( '-', '_', $slug ) );
				return ob_get_clean();
			},
		) );
	}
} );

// phpcs:disable WordPress.Security.EscapeOutput -- helpers used below return escaped HTML.

function lucena_brand( string $size = '' ): string {
	return '<a class="lc-brand' . $size . '" href="' . esc_url( home_url( '/' ) ) . '"' . ( is_front_page() ? ' aria-current="page"' : '' ) . '><img src="' . esc_url( lucena_seal_url( 'thumbnail' ) ) . '" alt="" width="52" height="52"><span>' . ( $size ? '<small>Republic of the Philippines</small><strong>City Government of Lucena</strong>' : '<strong>Lucena City</strong>' ) . '</span></a>';
}

function lucena_search_form( string $id ): string {
	return '<form class="lc-searchbox" role="search" aria-label="Website" action="' . esc_url( home_url( '/' ) ) . '" method="get"><label class="screen-reader-text" for="' . esc_attr( $id ) . '">Search the website</label><input id="' . esc_attr( $id ) . '" type="search" name="s" maxlength="100" value="' . esc_attr( get_search_query( false ) ) . '" placeholder="Search the website"><button type="submit" class="lc-iconbtn">' . lucena_icon( 'search' ) . '<span class="screen-reader-text">Search</span></button></form>';
}

/** The website search is off until it is turned on under Website Settings. */
function lucena_search_on(): bool {
	return '1' === lucena_setting( 'show_search' );
}

function lucena_render_site_header(): void {
	$search = lucena_search_on();
	?>
	<a class="lc-skip" href="#content">Skip to main content</a>
	<div class="lc-header">
		<div class="lc-wrap lc-header__in">
			<?php echo lucena_brand(); ?>
			<nav class="lc-nav" aria-label="Main"><?php echo lucena_desktop_menu(); ?></nav>
			<?php if ( $search ) : ?><button type="button" class="lc-iconbtn" data-open="lc-search" aria-haspopup="dialog"><?php echo lucena_icon( 'search' ); ?><span class="screen-reader-text">Search</span></button><?php endif; ?>
			<button type="button" class="lc-iconbtn lc-burger" data-open="lc-panel" aria-haspopup="dialog"><?php echo lucena_icon( 'more', 28 ); ?><span class="screen-reader-text">Menu</span></button>
			<a class="lc-btn lc-header__contact" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact us</a>
		</div>
	</div>
	<?php echo lucena_header_over() ? '' : lucena_announcement_bar(); // Over a hero, the hero block prints it. ?>
	<?php if ( $search ) : ?>
	<dialog class="lc-search" id="lc-search" aria-label="Search">
		<div class="lc-wrap lc-search__in"><?php echo lucena_search_form( 'lc-s' ); ?><button type="button" class="lc-iconbtn" data-close><?php echo lucena_icon( 'close' ); ?><span class="screen-reader-text">Close search</span></button></div>
	</dialog>
	<?php endif; ?>
	<dialog class="lc-panel" id="lc-panel" aria-labelledby="lc-panel-title">
		<div class="lc-panel__head"><h2 id="lc-panel-title">Menu</h2><button type="button" class="lc-iconbtn" data-close><?php echo lucena_icon( 'close' ); ?><span class="screen-reader-text">Close menu</span></button></div>
		<?php echo $search ? lucena_search_form( 'lc-s2' ) : ''; ?>
		<nav aria-label="Full menu"><?php echo lucena_panel_menu(); ?></nav>
		<a class="lc-btn lc-btn--wide" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact us</a>
	</dialog>
	<?php
}

function lucena_render_site_footer(): void {
	$phone    = lucena_setting( 'phone' );
	$email    = lucena_setting( 'email' );
	$hotlines = lucena_hotlines();
	$contact  = array_filter( array(
		array( 'pin', nl2br( esc_html( lucena_setting( 'address' ) ) ), 'Office address needed' ),
		array( 'phone', $phone ? '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>' : '', 'Phone number needed' ),
		array( 'mail', $email ? '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>' : '', 'Email address needed' ),
		array( 'clock', esc_html( lucena_setting( 'hours' ) ), 'Office hours needed' ),
	), static fn( $row ) => $row[1] || lucena_show_placeholders() );
	?>
	<div class="lc-footer">
		<div class="lc-wrap lc-footer__grid">
			<div class="lc-footer__id"><?php echo lucena_brand( ' lc-brand--light' ); ?>
				<?php if ( $contact ) : ?><h2 class="screen-reader-text">Contact details</h2><ul class="lc-footer__contact"><?php foreach ( $contact as $row ) { echo '<li>' . ( $row[1] ? lucena_icon( $row[0], 20 ) . '<span>' . $row[1] . '</span>' : lucena_needed( $row[2] ) ) . '</li>'; } ?></ul><?php endif; ?>
			</div>
			<nav aria-label="Footer"><h2>City Government</h2><ul><?php foreach ( lucena_menu_tree( 'footer' ) as $node ) { echo '<li>' . lucena_menu_link( $node ) . '</li>'; } ?></ul></nav>
			<div><h2>Emergency hotlines</h2>
				<?php if ( $hotlines ) : ?><ul><?php foreach ( $hotlines as list( $name, $number ) ) { printf( '<li><span>%s</span> <a href="tel:%s"><strong>%s</strong></a></li>', esc_html( $name ), esc_attr( preg_replace( '/[^\d+]/', '', $number ) ), esc_html( $number ) ); } ?></ul>
				<?php else : ?><p>Call <a href="tel:911"><strong>911</strong></a>, the national emergency number.</p><?php echo lucena_needed( 'City hotlines needed' ); ?><?php endif; ?>
			</div>
			<div><h2>Government links</h2><ul>
				<li><a href="https://www.gov.ph/">GOV.PH</a></li>
				<li><a href="https://www.officialgazette.gov.ph/">Official Gazette</a></li>
				<li><a href="https://fdpp.dilg.gov.ph/">Full Disclosure Policy Portal</a></li>
				<li><a href="https://www.foi.gov.ph/">Freedom of Information</a></li>
			</ul></div>
		</div>
		<div class="lc-wrap lc-footer__end"><p>© <?php echo esc_html( wp_date( 'Y' ) ); ?> City Government of Lucena</p></div>
	</div>
	<?php
	echo lucena_bottom_bar();
}

function lucena_breadcrumb_nav(): string {
	$html = '';
	foreach ( lucena_breadcrumbs() as list( $label, $url ) ) {
		$html .= $url ? '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>' : '<li aria-current="page">' . esc_html( $label ) . '</li>';
	}
	return '<nav class="lc-crumbs" aria-label="Breadcrumb"><ol>' . $html . '</ol></nav>';
}

function lucena_page_banner( string $title, string $text = '', string $extra = '' ): void {
	echo '<div class="lc-pagehead"><div class="lc-wrap">' . lucena_breadcrumb_nav() . '<h1>' . esc_html( $title ) . '</h1>' . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . $extra . '</div></div>';
}

function lucena_render_page_header(): void {
	$id = get_queried_object_id();
	lucena_page_banner( get_the_title( $id ), has_excerpt( $id ) ? get_the_excerpt( $id ) : '' );
}

/** Other pages in the same section, at the end of an inside page. */
function lucena_render_section_nav(): void {
	$id     = get_queried_object_id();
	$parent = wp_get_post_parent_id( $id );
	$pages  = $parent ? get_pages( array( 'parent' => $parent, 'sort_column' => 'menu_order' ) ) : array();
	if ( count( $pages ) < 2 ) {
		return;
	}
	echo '<nav class="lc-section lc-section--cream lc-also" aria-labelledby="lc-also"><div class="lc-wrap"><h2 id="lc-also">More in ' . esc_html( get_the_title( $parent ) ) . '</h2><ul>';
	foreach ( $pages as $page ) {
		echo $page->ID === $id ? '' : '<li><a href="' . esc_url( get_permalink( $page ) ) . '"><span>' . esc_html( get_the_title( $page ) ) . '</span>' . lucena_icon( 'arrow' ) . '</a></li>';
	}
	echo '</ul></div></nav>';
}

function lucena_render_not_found(): void {
	lucena_page_banner( 'We can’t find that page', 'It may have moved, or the address may be mistyped. ' . ( lucena_search_on() ? 'Try a search, or go back to the homepage.' : 'Use the menu, or go back to the homepage.' ), lucena_search_on() ? lucena_search_form( 'lc-404' ) : '' );
	echo '<div class="lc-wrap lc-section"><a class="lc-btn" href="' . esc_url( home_url( '/' ) ) . '">Go to the homepage</a></div>';
}

function lucena_story_card( WP_Post $post, bool $lead = false ): string {
	$cat = get_the_category( $post->ID );
	$pic = get_the_post_thumbnail( $post, $lead ? 'large' : 'medium_large', array( 'alt' => '', 'sizes' => $lead ? '(min-width: 1024px) 680px, 92vw' : '(min-width: 1024px) 390px, 92vw' ) );
	return '<article class="lc-story ' . ( $lead ? 'lc-story--wide' : 'lc-story--card' ) . '"><div class="lc-story__media' . ( $pic ? '' : ' is-empty' ) . '">' . $pic . '</div><div class="lc-story__body"><p class="lc-meta">' . ( 'post' === $post->post_type ? ( $cat ? '<span>' . esc_html( $cat[0]->name ) . '</span>' : '' ) . '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( 'F j, Y', $post ) ) . '</time>' : '<span>Page</span>' ) . '</p><h2><a href="' . esc_url( get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h2><p>' . esc_html( wp_trim_words( get_the_excerpt( $post ), $lead ? 36 : 22 ) ) . '</p></div></article>';
}

function lucena_render_news_list(): void {
	global $wp_query;
	$search = is_search();
	$news   = (int) get_option( 'page_for_posts' );
	$title  = $search ? 'Search results' : ( is_home() ? ( $news ? get_the_title( $news ) : 'News' ) : wp_strip_all_tags( get_the_archive_title() ) );
	$total  = (int) $wp_query->found_posts;
	$text   = $search ? sprintf( '%s for “%s”', sprintf( _n( '%s result', '%s results', $total, 'lucena-city' ), number_format_i18n( $total ) ), get_search_query( false ) ) : wp_strip_all_tags( is_home() ? ( $news ? get_post_field( 'post_excerpt', $news ) : '' ) : get_the_archive_description() );
	lucena_page_banner( $title, $text, $search ? lucena_search_form( 'lc-results' ) : '' );
	echo '<section class="lc-section lc-newslist"><div class="lc-wrap">';
	$cats = $search ? array() : get_categories( array( 'hide_empty' => true ) );
	if ( count( $cats ) > 1 ) {
		echo '<nav class="lc-chips" aria-label="News categories"><ul><li><a href="' . esc_url( $news ? get_permalink( $news ) : home_url( '/' ) ) . '"' . ( is_home() ? ' aria-current="page"' : '' ) . '>All</a></li>';
		foreach ( $cats as $cat ) {
			echo '<li><a href="' . esc_url( get_category_link( $cat ) ) . '"' . ( is_category( $cat->term_id ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $cat->name ) . '</a></li>';
		}
		echo '</ul></nav>';
	}
	$posts = $wp_query->posts;
	if ( ! $posts ) {
		echo '<p class="lc-empty">' . ( $search ? 'Nothing matched. Try fewer or different words.' : 'No news has been published yet.' ) . '</p>';
	} else {
		if ( ! $search && ! is_paged() ) {
			echo lucena_story_card( array_shift( $posts ), true );
		}
		echo '<div class="lc-cards">' . implode( '', array_map( 'lucena_story_card', $posts ) ) . '</div>';
		$links = paginate_links( array( 'mid_size' => 1, 'prev_text' => 'Previous', 'next_text' => 'Next' ) );
		echo $links ? '<nav class="lc-pages" aria-label="Pages">' . $links . '</nav>' : '';
	}
	echo '</div></section>';
}

function lucena_render_article_header(): void {
	$id  = get_queried_object_id();
	$cat = get_the_category( $id );
	echo '<div class="lc-articlehead"><div class="lc-wrap">' . lucena_breadcrumb_nav() . '<p class="lc-meta">' . ( $cat ? '<a href="' . esc_url( get_category_link( $cat[0] ) ) . '">' . esc_html( $cat[0]->name ) . '</a>' : '' ) . '<time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( get_the_date( 'F j, Y', $id ) ) . '</time></p><h1>' . esc_html( get_the_title( $id ) ) . '</h1>' . ( has_excerpt( $id ) ? '<p class="lc-lead">' . esc_html( get_the_excerpt( $id ) ) . '</p>' : '' ) . '</div></div>';
	if ( has_post_thumbnail( $id ) ) {
		$caption = get_the_post_thumbnail_caption( $id );
		echo '<figure class="lc-wrap lc-articleimg">' . get_the_post_thumbnail( $id, 'full', array( 'sizes' => '(min-width: 1240px) 1240px, 92vw', 'fetchpriority' => 'high', 'loading' => 'eager' ) ) . ( $caption ? '<figcaption>' . esc_html( $caption ) . '</figcaption>' : '' ) . '</figure>';
	}
}

function lucena_render_article_footer(): void {
	$id   = get_queried_object_id();
	$url  = rawurlencode( get_permalink( $id ) );
	$name = rawurlencode( html_entity_decode( get_the_title( $id ) ) );
	echo '<div class="lc-share"><h2>Share this article</h2><ul><li><a class="lc-btn lc-btn--soft" href="https://www.facebook.com/sharer/sharer.php?u=' . esc_attr( $url ) . '">Facebook</a></li><li><a class="lc-btn lc-btn--soft" href="https://x.com/intent/post?url=' . esc_attr( $url ) . '&amp;text=' . esc_attr( $name ) . '">X</a></li><li><a class="lc-btn lc-btn--soft" href="mailto:?subject=' . esc_attr( $name ) . '&amp;body=' . esc_attr( $url ) . '">Email</a></li><li><button type="button" class="lc-btn lc-btn--soft" data-copy="' . esc_url( get_permalink( $id ) ) . '" hidden>Copy link</button></li></ul><p role="status" class="screen-reader-text" data-copy-status></p></div>';
	$cats    = wp_get_post_categories( $id );
	$related = get_posts( array( 'category__in' => $cats, 'post__not_in' => array( $id ), 'posts_per_page' => 3, 'no_found_rows' => true ) );
	if ( $related ) {
		echo '<section class="lc-section lc-section--mist"><div class="lc-wrap"><div class="lc-head"><h2>Related news</h2></div><div class="lc-cards">' . str_replace( array( '<h2><a', '</a></h2>' ), array( '<h3><a', '</a></h3>' ), implode( '', array_map( 'lucena_story_card', $related ) ) ) . '</div></div></section>';
	}
}
