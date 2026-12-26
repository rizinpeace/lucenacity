<?php
/** Hero. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
$a   = $attributes;
$img = $a['imageId'] ? wp_get_attachment_image( (int) $a['imageId'], 'full', false, array( 'class' => 'lc-hero__img', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '(min-width: 1024px) 68vw, 100vw' ) ) : '';
// phpcs:disable WordPress.Security.EscapeOutput -- images, icons and URLs are escaped by their helpers.
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-hero' ) ); ?>>
	<?php echo $img ? '<div class="lc-hero__media">' . $img . '</div>' : ''; ?>
	<div class="lc-wrap lc-hero__in">
		<?php if ( $a['eyebrow'] ) : ?><p class="lc-hero__eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
		<h1><?php echo esc_html( $a['heading'] ); ?></h1>
		<?php if ( $a['text'] ) : ?><p class="lc-hero__text"><?php echo esc_html( $a['text'] ); ?></p><?php endif; ?>
		<?php if ( $a['buttonLabel'] || $a['button2Label'] ) : ?>
		<div class="lc-actions">
			<?php if ( $a['buttonLabel'] && $a['buttonUrl'] ) : ?><a class="lc-btn lc-btn--light" href="<?php echo lucena_url( $a['buttonUrl'] ); ?>"><?php echo esc_html( $a['buttonLabel'] ); ?></a><?php endif; ?>
			<?php if ( $a['button2Label'] && $a['button2Url'] ) : ?><a class="lc-btn lc-btn--outline" href="<?php echo lucena_url( $a['button2Url'] ); ?>"><?php echo esc_html( $a['button2Label'] ); ?></a><?php endif; ?>
		</div>
		<?php endif; ?>
		<?php echo $a['note'] ? lucena_needed( $a['note'] ) : ''; ?>
	</div>
</section>
