<?php
/** Barangays or landmarks. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput
$tag = '' === trim( $attributes['title'] ) ? 'h2' : 'h3';
$landmark = 'landmark' === $attributes['kind'];
$places   = lucena_blocks_list( 'lucena_place', array( 'meta_key' => 'plc_type', 'meta_value' => $landmark ? 'landmark' : 'barangay' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-places' ) ); ?>>
	<div class="lc-wrap">
		<?php echo lucena_blocks_heading( $attributes['title'] ); ?>
		<?php if ( ! $places ) : echo lucena_blocks_waiting( $attributes['needed'] ); else : ?>
		<?php echo lucena_blocks_filter( $landmark ? 'Find a landmark' : 'Find a barangay', count( $places ) ); ?>
		<ul class="<?php echo $landmark ? 'lc-landmarks' : 'lc-barangays'; ?>" role="list">
			<?php
			foreach ( $places as $place ) :
				$meta  = static fn( string $key ) => (string) get_post_meta( $place->ID, "plc_$key", true );
				$photo = $landmark ? get_the_post_thumbnail( $place, 'medium_large', array( 'sizes' => '(min-width: 768px) 390px, 92vw' ) ) : '';
				$map   = $meta( 'map' ) ? '<a href="' . esc_url( $meta( 'map' ) ) . '">Open map<span class="screen-reader-text"> for ' . esc_html( get_the_title( $place ) ) . '</span></a>' : '';
				?>
			<li class="lc-place" data-item>
				<?php echo $landmark ? '<div class="lc-place__photo">' . ( $photo ?: lucena_needed( 'Photo needed' ) ) . '</div>' : ''; ?>
				<<?php echo $tag; ?>><?php echo esc_html( get_the_title( $place ) ); ?></<?php echo $tag; ?>>
				<?php echo $place->post_excerpt ? '<p>' . esc_html( $place->post_excerpt ) . '</p>' : ''; ?>
				<?php echo lucena_blocks_facts( array( 'Address' => esc_html( $meta( 'address' ) ), 'Phone' => lucena_blocks_tel( $meta( 'phone' ) ), 'Map' => $map ) ); ?>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</div>
</section>
