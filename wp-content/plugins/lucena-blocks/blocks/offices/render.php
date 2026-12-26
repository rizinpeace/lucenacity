<?php
/** Offices. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput
$offices = lucena_blocks_list( 'lucena_office', array( 'orderby' => 'title', 'order' => 'ASC' ) );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-offices' ) ); ?>>
	<div class="lc-wrap">
		<?php echo lucena_blocks_heading( $attributes['title'] ); ?>
		<?php if ( ! $offices ) : echo lucena_blocks_waiting( $attributes['needed'] ); else : ?>
		<?php echo lucena_blocks_filter( 'Find an office or service', count( $offices ) ); ?>
		<ul class="lc-offices__list" role="list">
			<?php
			foreach ( $offices as $office ) :
				$meta     = static fn( string $key ) => (string) get_post_meta( $office->ID, "ofc_$key", true );
				$services = lucena_blocks_lines( $meta( 'services' ) );
				$head     = $meta( 'head' ) ? esc_html( $meta( 'head' ) . ( $meta( 'head_title' ) ? ', ' . $meta( 'head_title' ) : '' ) ) : '';
				?>
			<li data-item id="office-<?php echo esc_attr( $office->post_name ); ?>">
				<details>
					<summary><span><strong><?php echo esc_html( get_the_title( $office ) ); ?></strong><?php echo $office->post_excerpt ? '<small>' . esc_html( $office->post_excerpt ) . '</small>' : ''; ?></span><?php echo lucena_icon( 'chevron' ); ?></summary>
					<div class="lc-offices__body">
						<?php echo $services ? '<div><p class="lc-offices__label">Services</p><ul class="lc-bullets"><li>' . implode( '</li><li>', array_map( 'esc_html', $services ) ) . '</li></ul></div>' : ''; ?>
						<?php echo lucena_blocks_facts( array( 'Head of office' => $head, 'Location' => esc_html( $meta( 'location' ) ), 'Phone' => lucena_blocks_tel( $meta( 'phone' ) ), 'Email' => lucena_blocks_mail( $meta( 'email' ) ) ) ) ?: lucena_needed( 'Office details needed' ); ?>
					</div>
				</details>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</div>
</section>
