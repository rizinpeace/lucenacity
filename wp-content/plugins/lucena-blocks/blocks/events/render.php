<?php
/** Events. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput
$tag = '' === trim( $attributes['title'] ) ? 'h2' : 'h3';
$today  = wp_date( 'Ymd' );
$events = array_filter( lucena_blocks_list( 'lucena_event', array( 'orderby' => 'meta_value', 'meta_key' => 'evt_start', 'order' => 'ASC' ) ), static fn( $event ) => ( get_post_meta( $event->ID, 'evt_end', true ) ?: get_post_meta( $event->ID, 'evt_start', true ) ) >= $today ); // phpcs:ignore WordPress.DB.SlowDBQuery
$events = array_slice( $events, 0, max( 1, min( 24, (int) $attributes['count'] ) ) );
$zone   = wp_timezone();
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-events' ) ); ?>>
	<div class="lc-wrap">
		<?php echo lucena_blocks_heading( $attributes['title'] ); ?>
		<?php if ( ! $events ) : ?><p class="lc-empty">No upcoming events have been posted.</p><?php else : ?>
		<ul class="lc-events__list" role="list">
			<?php
			foreach ( $events as $event ) :
				$meta  = static fn( string $key ) => (string) get_post_meta( $event->ID, "evt_$key", true );
				$start = date_create_immutable_from_format( '!Ymd', $meta( 'start' ), $zone );
				$end   = date_create_immutable_from_format( '!Ymd', $meta( 'end' ), $zone );
				if ( ! $start ) {
					continue;
				}
				$when = wp_date( 'l, F j, Y', $start->getTimestamp() ) . ( $end && $end > $start ? ' to ' . wp_date( 'l, F j, Y', $end->getTimestamp() ) : '' );
				?>
			<li class="lc-event">
				<p class="lc-event__day" aria-hidden="true"><strong><?php echo wp_date( 'j', $start->getTimestamp() ); ?></strong><?php echo wp_date( 'M', $start->getTimestamp() ); ?></p>
				<div><<?php echo $tag; ?>><?php echo esc_html( get_the_title( $event ) ); ?></<?php echo $tag; ?>><p class="lc-event__when"><time datetime="<?php echo $start->format( 'Y-m-d' ); ?>"><?php echo esc_html( $when ); ?></time><?php echo $meta( 'time' ) ? ', ' . esc_html( $meta( 'time' ) ) : ''; ?></p>
				<?php echo $meta( 'venue' ) ? '<p>' . esc_html( $meta( 'venue' ) ) . '</p>' : ''; ?><?php echo $event->post_excerpt ? '<p>' . esc_html( $event->post_excerpt ) . '</p>' : ''; ?></div>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</div>
</section>
