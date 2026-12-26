/* Site Editor placeholders for the theme's layout blocks. */
( function ( wp ) {
	const el = wp.element.createElement;
	[ 'site-header', 'site-footer', 'page-header', 'section-nav', 'article-header', 'article-footer', 'news-list', 'not-found' ].forEach( ( slug ) => {
		const title = slug.replace( /-/g, ' ' ).replace( /^\w/, ( c ) => c.toUpperCase() );
		wp.blocks.registerBlockType( 'lucena-city/' + slug, {
			title,
			category: 'theme',
			supports: { inserter: false, html: false },
			edit: () => el( 'div', wp.blockEditor.useBlockProps( { className: 'lc-empty' } ), title + ' (filled in automatically)' ),
			save: () => null,
		} );
	} );
}( window.wp ) );
