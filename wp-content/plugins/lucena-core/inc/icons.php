<?php
/**
 * One icon set for the whole site: 24px grid, 1.75 stroke.
 *
 * @package LucenaCore
 */

defined( 'ABSPATH' ) || exit;

function lucena_icon_paths(): array {
	return array(
		'home'      => '<path d="M4 11l8-7 8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
		'city'      => '<path d="M4 20V9l6-3v14M10 20V4l10 4v12M3 20h18M14 11h2M14 15h2"/>',
		'governance'=> '<path d="M3 9l9-5 9 5zM5 9v8M10 9v8M14 9v8M19 9v8M3 20h18"/>',
		'business'  => '<path d="M4 8h16v11H4zM9 8V5h6v3M4 13h16"/>',
		'more'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'search'    => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'back'      => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'pause'     => '<path d="M9 6v12M15 6v12"/>',
		'play'      => '<path d="M8 5.5v13l10-6.5z"/>',
		'chevron'   => '<path d="M6 9l6 6 6-6"/>',
		'close'     => '<path d="M6 6l12 12M18 6L6 18"/>',
		'document'  => '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>',
		'download'  => '<path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/>',
		'store'     => '<path d="M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0A2.7 2.7 0 0 0 20 9M9 20v-6h6v6"/>',
		'renew'     => '<path d="M20 12a8 8 0 1 1-2.6-5.9M20 4v4.5h-4.5"/>',
		'checklist' => '<path d="M4 6l1.5 1.5L8 5M4 12l1.5 1.5L8 11M4 18l1.5 1.5L8 17M12 6h8M12 12h8M12 18h8"/>',
		'charter'   => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3zM5 17a3 3 0 0 1 3-3h11M9 8h6"/>',
		'emergency' => '<path d="M12 3l9.5 17h-19zM12 10v4.5M12 17.3v.2"/>',
		'phone'     => '<path d="M5 4h4l1.5 5-2.3 1.6a12 12 0 0 0 5.2 5.2L15 13.500l5 1.500v4a1.500 1.500 0 0 1-1.500 1.500C10.500 20.500 3.500 13.500 3.500 5.500A1.500 1.500 0 0 1 5 4z"/>',
		'mail'      => '<path d="M3 6h18v12H3zM3 7l9 6.500L21 7"/>',
		'pin'       => '<path d="M12 21s7-6.200 7-11.500A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21z"/><circle cx="12" cy="9.500" r="2.500"/>',
		'clock'     => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7v5l3.500 2"/>',
		'megaphone' => '<path d="M4 10v4h3l9 4.500v-13L7 10zM7 14l1.500 5.500h2.500L9.500 15M19 9.500a3.500 3.500 0 0 1 0 5"/>',
		'pencil'    => '<path d="M4 20l1-4.500L16 4.500l3.500 3.500L8.500 19z"/>',
		'peso'      => '<path d="M8 20V4h5a4.500 4.500 0 0 1 0 9H8M5 7.500h14M5 10.500h14"/>',
		'gavel'     => '<path d="M13 4l6 6M10.500 6.500l6 6M12 5l-5 5 5 5 5-5M9.500 12.500L4 18l2 2 5.500-5.500M13 20h7"/>',
		'chart'     => '<path d="M4 20h16M7 16v-5M12 16V6M17 16V9"/>',
		'map'       => '<path d="M3 6l6-2 6 2 6-2v14l-6 2-6-2-6 2zM9 4v14M15 6v14"/>',
		'link'      => '<path d="M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1"/>',
	);
}

/** Inline SVG icon. Always decorative: pair it with visible or screen-reader text. */
function lucena_icon( string $name, int $size = 24 ): string {
	$paths = lucena_icon_paths();
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return sprintf( '<svg class="lc-icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>', $size, $paths[ $name ] );
}
