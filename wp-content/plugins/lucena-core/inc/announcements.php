<?php
/**
 * Announcement bar and welcome pop-up.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

/** Newest announcement of a kind that is inside its date window (site time zone). */
function lucena_active_announcement( string $display ): ?WP_Post {
	$today  = current_datetime()->format( 'Ymd' );
	$window = static fn( string $key, string $compare ) => array(
		'relation' => 'OR',
		array( 'key' => $key, 'compare' => 'NOT EXISTS' ),
		array( 'key' => $key, 'value' => '' ),
		array( 'key' => $key, 'value' => $today, 'compare' => $compare, 'type' => 'NUMERIC' ),
	);
	$posts = get_posts( array(
		'post_type'      => 'lucena_announcement',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array( 'key' => 'ann_display', 'value' => $display ),
			$window( 'ann_start', '<=' ),
			$window( 'ann_end', '>=' ),
		),
	) );
	return $posts[0] ?? null;
}

function lucena_announcement_bar(): string {
	$post = lucena_active_announcement( 'bar' );
	if ( ! $post ) {
		return '';
	}
	$link   = (string) get_post_meta( $post->ID, 'ann_link', true );
	$button = (string) get_post_meta( $post->ID, 'ann_button', true );
	$html   = '<section class="lc-announce" aria-label="' . esc_attr__( 'Announcement', 'lucena-core' ) . '"><div class="lc-wrap lc-announce__in">' . lucena_icon( 'megaphone', 20 ) . '<p>' . esc_html( get_the_title( $post ) );
	if ( $link ) {
		$html .= ' <a href="' . lucena_url( $link ) . '">' . esc_html( $button ? $button : __( 'Read more', 'lucena-core' ) ) . '</a>';
	}
	return $html . '</p></div></section>';
}

add_action( 'wp_footer', static function () {
	if ( ! is_front_page() ) {
		return;
	}
	$post = lucena_active_announcement( 'popup' );
	if ( ! $post ) {
		return;
	}
	$meta  = static fn( string $key ) => (string) get_post_meta( $post->ID, $key, true );
	$photo = get_the_post_thumbnail( $post, 'medium_large', array( 'class' => 'lc-popup__photo', 'sizes' => '(min-width: 720px) 300px, 120px' ) );
	?>
	<dialog class="lc-popup" id="lc-popup" aria-labelledby="lc-popup-title"
		data-id="<?php echo esc_attr( $post->ID . '-' . get_post_modified_time( 'U', true, $post ) ); ?>"
		data-frequency="<?php echo esc_attr( $meta( 'ann_frequency' ) ?: 'week' ); ?>"
		data-end="<?php echo esc_attr( $meta( 'ann_end' ) ); ?>">
		<div class="lc-popup__in<?php echo $photo ? ' has-photo' : ''; ?>">
			<?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<div class="lc-popup__body">
				<?php if ( $meta( 'ann_label' ) ) : ?><p class="lc-eyebrow"><?php echo esc_html( $meta( 'ann_label' ) ); ?></p><?php endif; ?>
				<h2 id="lc-popup-title" tabindex="-1"><?php echo esc_html( get_the_title( $post ) ); ?></h2>
				<div class="lc-popup__text"><?php echo wp_kses_post( has_blocks( $post ) ? do_blocks( $post->post_content ) : wpautop( $post->post_content ) ); ?></div>
				<?php if ( $meta( 'ann_signature' ) ) : ?><p class="lc-popup__sign"><?php echo esc_html( $meta( 'ann_signature' ) ); ?></p><?php endif; ?>
				<div class="lc-actions">
					<?php if ( $meta( 'ann_link' ) ) : ?><a class="lc-btn" href="<?php echo lucena_url( $meta( 'ann_link' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>"><?php echo esc_html( $meta( 'ann_button' ) ?: __( 'Read more', 'lucena-core' ) ); ?></a><?php endif; ?>
					<button type="button" class="lc-btn lc-btn--ghost" data-close><?php esc_html_e( 'Continue to the website', 'lucena-core' ); ?></button>
				</div>
			</div>
		</div>
		<button type="button" class="lc-iconbtn lc-popup__x" data-close aria-label="<?php esc_attr_e( 'Close message', 'lucena-core' ); ?>"><?php echo lucena_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</dialog>
	<?php
} );
