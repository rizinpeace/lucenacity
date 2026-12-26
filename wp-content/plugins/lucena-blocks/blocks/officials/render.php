<?php
/** Officials. @package LucenaBlocks */
defined( 'ABSPATH' ) || exit;
// phpcs:disable WordPress.Security.EscapeOutput
$tag = '' === trim( $attributes['title'] ) ? 'h2' : 'h3';
$people = lucena_blocks_list( 'lucena_official', array( 'meta_key' => 'off_branch', 'meta_value' => $attributes['branch'] ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
$solo = in_array( $attributes['branch'], array( 'mayor', 'vice-mayor' ), true );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'lc-section lc-people' ) ); ?>>
	<div class="lc-wrap">
		<?php echo lucena_blocks_heading( $attributes['title'] ); ?>
		<?php if ( ! $people ) : echo lucena_blocks_waiting( $attributes['needed'] ); else : ?>
		<ul class="lc-people__list<?php echo $solo ? ' is-solo' : ''; ?>" role="list">
			<?php
			foreach ( $people as $person ) :
				$meta  = static fn( string $key ) => (string) get_post_meta( $person->ID, "off_$key", true );
				$photo = get_the_post_thumbnail( $person, $solo ? 'large' : 'medium_large', array( 'alt' => '', 'sizes' => $solo ? '(min-width: 1024px) 480px, 92vw' : '(min-width: 768px) 290px, 44vw' ) );
				$lines = lucena_blocks_lines( $meta( 'committees' ) );
				$bio   = trim( $person->post_content );
				?>
			<li class="lc-person">
				<div class="lc-person__photo"><?php echo $photo ?: ( lucena_needed( 'Photo needed' ) ?: lucena_icon( 'governance', 48 ) ); ?></div>
				<div class="lc-person__body">
					<<?php echo $tag; ?>><?php echo esc_html( get_the_title( $person ) ); ?></<?php echo $tag; ?>>
					<p class="lc-person__role"><?php echo esc_html( $meta( 'position' ) ); ?></p>
					<?php echo $solo && $bio ? '<div class="lc-prose">' . wp_kses_post( has_blocks( $bio ) ? do_blocks( $bio ) : wpautop( $bio ) ) . '</div>' : ''; ?>
					<?php echo $lines ? '<details' . ( $solo ? ' open' : '' ) . '><summary>Committees<span class="screen-reader-text"> of ' . esc_html( get_the_title( $person ) ) . '</span></summary><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $lines ) ) . '</li></ul></details>' : ''; ?>
					<?php echo lucena_blocks_facts( array( 'Term' => esc_html( $meta( 'term' ) ), 'Email' => lucena_blocks_mail( $meta( 'email' ) ) ) ); ?>
				</div>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</div>
</section>
