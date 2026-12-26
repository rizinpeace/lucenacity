<?php
/**
 * Menus. Built from Appearance > Menus so staff can edit them.
 *
 * @package LucenaCity
 */

defined( 'ABSPATH' ) || exit;

/** Menu items for a location as a two-level tree. */
function lucena_menu_tree( string $location ): array {
	$locations = get_nav_menu_locations();
	$items     = empty( $locations[ $location ] ) ? array() : wp_get_nav_menu_items( $locations[ $location ] );
	if ( ! $items ) {
		return array();
	}
	_wp_menu_item_classes_by_context( $items );
	$tree = array();
	foreach ( $items as $item ) {
		$node = array(
			'label'    => $item->title,
			'url'      => $item->url,
			'text'     => $item->description,
			'icon'     => '',
			'current'  => (bool) $item->current,
			'inside'   => $item->current || $item->current_item_ancestor || $item->current_item_parent,
			'children' => array(),
		);
		foreach ( (array) $item->classes as $class ) {
			if ( str_starts_with( (string) $class, 'icon-' ) ) {
				$node['icon'] = substr( $class, 5 );
			}
		}
		if ( $item->menu_item_parent && isset( $tree[ $item->menu_item_parent ] ) ) {
			$tree[ $item->menu_item_parent ]['children'][ $item->ID ] = $node;
			$tree[ $item->menu_item_parent ]['inside'] = $tree[ $item->menu_item_parent ]['inside'] || $node['current'];
		} elseif ( ! $item->menu_item_parent ) {
			$tree[ $item->ID ] = $node;
		}
	}
	return $tree;
}

function lucena_menu_link( array $node, string $class = '' ): string {
	return sprintf( '<a%s href="%s"%s>%s</a>', $class ? ' class="' . esc_attr( $class ) . '"' : '', esc_url( $node['url'] ), $node['current'] ? ' aria-current="page"' : '', esc_html( $node['label'] ) );
}

/** Desktop menu: each section opens with a button, so it works by click, touch and keyboard. */
function lucena_desktop_menu(): string {
	$html = '';
	foreach ( lucena_menu_tree( 'primary' ) as $id => $node ) {
		if ( ! $node['children'] ) {
			$html .= '<li>' . lucena_menu_link( $node, 'lc-nav__top' . ( $node['inside'] ? ' is-active' : '' ) ) . '</li>';
			continue;
		}
		$html .= sprintf( '<li class="has-sub"><button type="button" class="lc-nav__top%s" aria-expanded="false" aria-controls="lc-sub-%d">%s%s</button>', $node['inside'] ? ' is-active' : '', $id, esc_html( $node['label'] ), lucena_icon( 'chevron', 18 ) );
		$html .= sprintf( '<div class="lc-sub%s" id="lc-sub-%d"><a class="lc-sub__all" href="%s"%s>%s overview%s</a><ul>', count( $node['children'] ) > 6 ? ' lc-sub--wide' : '', $id, esc_url( $node['url'] ), $node['current'] ? ' aria-current="page"' : '', esc_html( $node['label'] ), lucena_icon( 'arrow', 18 ) );
		foreach ( $node['children'] as $child ) {
			$html .= '<li>' . lucena_menu_link( $child ) . '</li>';
		}
		$html .= '</ul></div></li>';
	}
	return $html ? '<ul class="lc-nav__list">' . $html . '</ul>' : '';
}

/** Phone panel: the same menu as expandable groups. */
function lucena_panel_menu(): string {
	$html = '';
	foreach ( lucena_menu_tree( 'primary' ) as $node ) {
		if ( ! $node['children'] ) {
			$html .= '<li>' . lucena_menu_link( $node, 'lc-panel__link' ) . '</li>';
			continue;
		}
		$html .= '<li><details' . ( $node['inside'] ? ' open' : '' ) . '><summary>' . esc_html( $node['label'] ) . lucena_icon( 'chevron', 22 ) . '</summary><ul><li><a href="' . esc_url( $node['url'] ) . '"' . ( $node['current'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $node['label'] ) . ' overview</a></li>';
		foreach ( $node['children'] as $child ) {
			$html .= '<li>' . lucena_menu_link( $child ) . '</li>';
		}
		$html .= '</ul></details></li>';
	}
	return $html ? '<ul class="lc-panel__menu">' . $html . '</ul>' : '';
}

function lucena_bottom_bar(): string {
	$html = '';
	foreach ( array_slice( lucena_menu_tree( 'mobile' ), 0, 4 ) as $node ) {
		// A section tab stays lit on its inside pages.
		$path   = (string) wp_parse_url( $node['url'], PHP_URL_PATH );
		$here   = (string) wp_parse_url( home_url( add_query_arg( array() ) ), PHP_URL_PATH );
		$inside = $node['current'] || ( strlen( $path ) > 1 && str_starts_with( $here, $path ) );
		$html  .= sprintf( '<li><a href="%s"%s%s>%s<span>%s</span></a></li>', esc_url( $node['url'] ), $inside ? ' class="is-active"' : '', $node['current'] ? ' aria-current="page"' : '', lucena_icon( $node['icon'] ?: 'document' ), esc_html( $node['label'] ) );
	}
	return '<nav class="lc-tabs" aria-label="Quick navigation"><ul>' . $html . '<li><button type="button" data-open="lc-panel" aria-haspopup="dialog">' . lucena_icon( 'more' ) . '<span>More</span></button></li></ul></nav>';
}
