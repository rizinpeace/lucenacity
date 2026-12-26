<?php
/** Link list. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$items = lucena_blocks_items( $attributes['items'] );
$tone  = 'white' === $attributes['tone'] ? '' : ' lc-section--cream';
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-index' . $tone ) ); ?>>
	<div class="lc-wrap lc-index__grid">
		<?php echo lucena_blocks_heading( $attributes['title'], $attributes['text'] ); ?>
		<ul>
			<?php foreach ( $items as $item ) : ?>
			<li><a href="<?php echo lucena_url( (string) ( $item['url'] ?? '' ) ); ?>"><span><strong><?php echo esc_html( $item['label'] ); ?></strong><?php echo empty( $item['text'] ) ? '' : '<small>' . esc_html( $item['text'] ) . '</small>'; ?></span><?php echo lucena_icon( 'arrow', 28 ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
