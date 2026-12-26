<?php
/** Feature panel. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$items = lucena_blocks_items( $attributes['items'] );
// phpcs:disable WordPress.Security.EscapeOutput
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-feature' ) ); ?>>
	<div class="lc-wrap"><div class="lc-feature__panel">
		<div class="lc-feature__lead">
			<h2><?php echo esc_html( $attributes['title'] ); ?></h2>
			<?php echo $attributes['text'] ? '<p>' . esc_html( $attributes['text'] ) . '</p>' : ''; ?>
			<?php echo $attributes['note'] ? lucena_needed( $attributes['note'] ) : ''; ?>
			<?php if ( $attributes['buttonLabel'] && $attributes['buttonUrl'] ) : ?><div class="lc-actions"><a class="lc-btn lc-btn--light" href="<?php echo lucena_url( $attributes['buttonUrl'] ); ?>"><?php echo esc_html( $attributes['buttonLabel'] ); ?></a></div><?php endif; ?>
		</div>
		<?php if ( $items ) : ?>
		<ul>
			<?php foreach ( $items as $item ) : ?>
			<li><a href="<?php echo lucena_url( (string) ( $item['url'] ?? '' ) ); ?>"><?php echo lucena_icon( (string) ( $item['icon'] ?? '' ), 26 ); ?><span><strong><?php echo esc_html( $item['label'] ); ?></strong><?php echo empty( $item['text'] ) ? '' : '<small>' . esc_html( $item['text'] ) . '</small>'; ?></span><?php echo lucena_icon( 'arrow', 22 ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</div></div>
</section>
