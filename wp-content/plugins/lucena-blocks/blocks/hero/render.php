<?php
/**
 * Hero. One slide by default; more slides turn it into a slider.
 *
 * @package LucenaBlocks
 */
defined( 'ABSPATH' ) || exit;
$keys   = array( 'eyebrow', 'heading', 'text', 'imageId', 'buttonLabel', 'buttonUrl', 'button2Label', 'button2Url' );
$blank  = array_fill_keys( $keys, '' );
$first  = array_intersect_key( $attributes, $blank ) + $blank;
$focus  = static fn( $value ) => in_array( $value, array( 'top', 'bottom' ), true ) ? $value : 'middle';
$slides = array( $first + array( 'focus' => $focus( $attributes['focus'] ), 'center' => ! empty( $attributes['center'] ), 'overlay' => ! empty( $attributes['overlay'] ), 'note' => $attributes['note'] ) );
foreach ( array_slice( is_array( $attributes['slides'] ) ? $attributes['slides'] : array(), 0, 5 ) as $extra ) {
	$extra = is_array( $extra ) ? $extra : array();
	$place = array( 'focus' => $focus( $extra['focus'] ?? '' ), 'center' => ! empty( $extra['center'] ), 'overlay' => ! empty( $extra['overlay'] ?? true ) );
	$extra = array_filter( array_intersect_key( $extra, $blank ), static fn( $value ) => is_scalar( $value ) && '' !== trim( (string) $value ) && 0 !== $value );
	if ( ! $extra ) {
		continue;
	}
	// A slide with only a photo keeps the first slide's words and buttons.
	$slides[] = array( 'imageId' ) === array_keys( $extra ) ? $extra + array( 'center' => $place['center'] || $slides[0]['center'] ) + $place + $slides[0] : $extra + $place + $blank + array( 'note' => '' );
}
$total   = count( $slides );
$many    = $total > 1;
$editing = wp_is_serving_rest_request(); // The editor shows every slide, one under the other.
$wrapper = array( 'class' => 'lc-hero' . ( $many ? ' lc-hero--slider' : '' ) . ( $many && empty( $attributes['controls'] ) ? ' lc-hero--bare' : '' ) . ( $editing ? ' is-editing' : '' ), 'style' => '--gap:' . max( 40, min( 240, (int) $attributes['gap'] ) ) . 'px' );
if ( $many ) {
	$wrapper += array( 'aria-roledescription' => 'carousel', 'aria-label' => 'Highlights', 'data-hero' => $attributes['autoplay'] ? (string) max( 5, min( 20, (int) $attributes['seconds'] ) ) : '0' );
}
// phpcs:disable WordPress.Security.EscapeOutput -- images, icons and URLs are escaped by their helpers.
?>
<section <?php echo get_block_wrapper_attributes( $wrapper ); ?>>
	<?php if ( ! $editing && function_exists( 'lucena_header_over' ) && lucena_header_over() ) : ?><div class="lc-hero__top"><?php echo lucena_announcement_bar(); ?></div><?php endif; ?>
	<?php
	foreach ( $slides as $i => $s ) :
		$img = $s['imageId'] ? wp_get_attachment_image( (int) $s['imageId'], 'full', false, array( 'class' => 'lc-hero__img is-' . $s['focus'], 'loading' => $i ? 'lazy' : 'eager', 'fetchpriority' => $i ? 'low' : 'high', 'decoding' => 'async', 'sizes' => '(min-width: 1024px) 68vw, 100vw' ) ) : '';
		$tag = $i ? 'h2' : 'h1';
		?>
	<div class="lc-hero__slide<?php echo ( $i ? '' : ' is-on' ) . ( $s['center'] ? ' is-center' : '' ) . ( $s['overlay'] ? '' : ' is-clear' ); ?>"<?php echo $many ? ' role="group" aria-roledescription="slide" aria-label="' . esc_attr( ( $i + 1 ) . ' of ' . $total ) . '"' : ''; ?>>
		<?php echo $img ? '<div class="lc-hero__media">' . $img . '</div>' : ''; ?>
		<div class="lc-wrap lc-hero__in">
			<?php if ( $s['eyebrow'] ) : ?><p class="lc-hero__eyebrow"><?php echo esc_html( $s['eyebrow'] ); ?></p><?php endif; ?>
			<?php echo $s['heading'] ? "<$tag class=\"lc-hero__title\">" . esc_html( $s['heading'] ) . "</$tag>" : ''; ?>
			<?php if ( $s['text'] ) : ?><p class="lc-hero__text"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
			<?php if ( ( $s['buttonLabel'] && $s['buttonUrl'] ) || ( $s['button2Label'] && $s['button2Url'] ) ) : ?>
			<div class="lc-actions">
				<?php if ( $s['buttonLabel'] && $s['buttonUrl'] ) : ?><a class="lc-btn lc-btn--light" href="<?php echo lucena_url( $s['buttonUrl'] ); ?>"><?php echo esc_html( $s['buttonLabel'] ); ?></a><?php endif; ?>
				<?php if ( $s['button2Label'] && $s['button2Url'] ) : ?><a class="lc-btn lc-btn--outline" href="<?php echo lucena_url( $s['button2Url'] ); ?>"><?php echo esc_html( $s['button2Label'] ); ?></a><?php endif; ?>
			</div>
			<?php endif; ?>
			<?php echo $s['note'] ? lucena_needed( $s['note'] ) : ''; ?>
		</div>
	</div>
	<?php endforeach; ?>
	<?php if ( $many && ! $editing ) : ?>
	<noscript><style>.lc-hero.lc-hero--slider{display:block}.lc-hero.lc-hero--slider>.lc-hero__slide{visibility:visible;opacity:1}</style></noscript>
	<div class="lc-hero__nav" hidden><div class="lc-wrap">
		<button type="button" class="lc-iconbtn" data-pause><?php echo '<span data-when="playing">' . lucena_icon( 'pause' ) . '</span><span data-when="paused">' . lucena_icon( 'play' ) . '</span>'; ?><span class="screen-reader-text" data-pause-label>Pause slides</span></button>
		<button type="button" class="lc-iconbtn lc-hero__arrow" data-step="-1"><?php echo lucena_icon( 'back' ); ?><span class="screen-reader-text">Previous slide</span></button>
		<div class="lc-hero__dots">
			<?php foreach ( $slides as $i => $s ) : ?><button type="button" data-go="<?php echo $i; ?>"<?php echo $i ? '' : ' aria-current="true"'; ?>><span class="screen-reader-text">Slide <?php echo $i + 1; ?></span></button><?php endforeach; ?>
		</div>
		<button type="button" class="lc-iconbtn lc-hero__arrow" data-step="1"><?php echo lucena_icon( 'arrow' ); ?><span class="screen-reader-text">Next slide</span></button>
		<p class="screen-reader-text" role="status" data-hero-status></p>
	</div></div>
	<?php endif; ?>
</section>
