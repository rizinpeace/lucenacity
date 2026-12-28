/* Browser checks for the local copy. Usage: node tests/qa.js [base URL]. QA_SIZES=320,768 runs the layout checks for those widths only. Needs playwright and axe-core. */
const { chromium } = require( 'playwright' );
const axePath = require.resolve( 'axe-core/axe.min.js', { paths: [ process.cwd(), process.env.QA_MODULES || '.' ] } );
const base = ( process.argv[ 2 ] || 'http://localhost:8080' ).replace( /\/$/, '' );
const sizes = [ [ 320, 568 ], [ 375, 812 ], [ 430, 932 ], [ 768, 1024 ], [ 1024, 768 ], [ 1366, 768 ], [ 1440, 900 ], [ 1920, 1080 ] ];
const pages = [ '/', '/transparency/', '/transparency/?doc_q=zzzz', '/news/', '/sample-headline-2/', '/the-city/', '/business/permits/', '/?s=sample', '/contact/', '/events/', '/governance/mayor/', '/governance/vice-mayor-and-sangguniang-panlungsod/', '/governance/departments-and-offices/', '/the-city/barangays/', '/the-city/landmarks/', '/privacy-notice/', '/no-such-page/' ];
const only = process.env.QA_SIZES?.split( ',' ).map( Number );
const results = [];
const check = ( name, ok, detail = '' ) => results.push( { name, ok: !! ok, detail } );

( async () => {
	const browser = await chromium.launch();
	const open = async ( width, height, options = {} ) => {
		const context = await browser.newContext( { viewport: { width, height }, ...options } );
		const page = await context.newPage();
		page.problems = [];
		page.on( 'pageerror', ( e ) => page.problems.push( e.message ) );
		page.on( 'console', ( m ) => m.type() === 'error' && ! /404/.test( m.text() ) && page.problems.push( m.text() ) );
		return page;
	};
	const links = new Set();

	// Layout, images, console and accessibility at every size.
	await Promise.all( sizes.filter( ( [ w ] ) => ! only || only.includes( w ) ).map( async ( [ width, height ] ) => {
		const page = await open( width, height, { reducedMotion: 'reduce' } );
		for ( const path of pages ) {
			await page.goto( base + path );
			await page.keyboard.press( 'Escape' );
			await page.waitForTimeout( path === '/' ? 700 : 50 );
			if ( path === '/' ) { await page.keyboard.press( 'Escape' ); }
			const layout = await page.evaluate( async () => {
				for ( let y = 0; y < document.body.scrollHeight; y += 700 ) { scrollTo( 0, y ); await new Promise( ( r ) => setTimeout( r, 20 ) ); }
				scrollTo( 0, document.body.scrollHeight );
				const visible = ( n ) => n.checkVisibility( { visibilityProperty: true } ) && ! n.closest( '.screen-reader-text, .lc-skip, dialog:not([open])' );
				const all = [ ...document.querySelectorAll( 'main *, footer *, .lc-header *' ) ].filter( visible );
				return {
					overflow: document.documentElement.scrollWidth - innerWidth,
					clipped: all.filter( ( n ) => ! n.closest( '.lc-slider, svg, .lc-hero__media' ) && n.getBoundingClientRect().right > innerWidth + 1 ).map( ( n ) => n.className || n.tagName ).slice( 0, 3 ),
					spill: all.filter( ( n ) => /^(H1|H2|H3|P|A|BUTTON|STRONG)$/.test( n.tagName ) && n.scrollWidth > n.clientWidth + 2 && getComputedStyle( n ).display !== 'inline' ).map( ( n ) => n.textContent.trim().slice( 0, 40 ) ).slice( 0, 3 ),
					broken: [ ...document.images ].filter( ( i ) => i.complete && ! i.naturalWidth ).map( ( i ) => i.src ),
					h1: document.querySelectorAll( 'h1' ).length,
					small: all.filter( ( n ) => n.matches( 'button, .lc-btn, summary, select, input:not([type=checkbox]), .lc-check, .lc-tabs a' ) && ! n.closest( '.lc-hp' ) && ( n.getBoundingClientRect().height < 44 || n.getBoundingClientRect().width < 24 ) ).map( ( n ) => n.className || n.tagName ).slice( 0, 3 ),
					header: [ ...document.querySelectorAll( '.lc-header__in > *, .lc-header li, .lc-header .lc-btn' ) ].filter( visible ).some( ( n ) => n.getBoundingClientRect().height > n.closest( '.lc-header' ).clientHeight - 6 || ( n.matches( '.lc-btn' ) && n.getBoundingClientRect().height > 52 ) ),
					links: [ ...document.links ].map( ( a ) => a.href ),
				};
			} );
			layout.links.forEach( ( l ) => links.add( l.split( '#' )[ 0 ] ) );
			const at = `${ width } ${ path }`;
			check( `no sideways scroll ${ at }`, layout.overflow <= 0 && ! layout.clipped.length, JSON.stringify( [ layout.overflow, layout.clipped ] ) );
			check( `text fits its box ${ at }`, ! layout.spill.length, layout.spill.join( ' | ' ) );
			check( `header fits on one line ${ at }`, ! layout.header );
			check( `images load ${ at }`, ! layout.broken.length, layout.broken.join() );
			check( `one h1 ${ at }`, layout.h1 === 1, layout.h1 );
			check( `controls are 44px tall ${ at }`, ! layout.small.length, layout.small.join() );
			if ( [ 320, 768, 1440 ].includes( width ) ) {
				// The pinned header and bottom bar cover whatever scrolls behind them; unpin them so axe measures the links themselves.
				await page.addStyleTag( { content: '.lc-header{position:relative!important}.lc-tabs{position:static!important}' } );
				await page.addScriptTag( { path: axePath } );
				const found = await page.evaluate( () => window.axe.run( document, { runOnly: [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice' ] } ).then( ( r ) => r.violations.map( ( v ) => v.id + ': ' + v.nodes.slice( 0, 2 ).map( ( n ) => n.target.join( ' ' ) + ' ' + ( n.any[ 0 ]?.message || '' ) ).join( ' ; ' ) ) ) );
				check( `axe ${ at }`, ! found.length, found.join( '\n      ' ) );
			}
		}
		check( `no console errors ${ width }`, ! page.problems.length, page.problems.join() );
		await page.context().close();
	} ) );

	if ( process.env.QA_SIZES ) { finish(); }

	// Every internal link answers.
	const request = ( await browser.newContext() ).request;
	const internal = [ ...links ].filter( ( l ) => l.startsWith( base ) && ! /no-such-page/.test( l ) );
	const bad = [];
	for ( let i = 0; i < internal.length; i += 6 ) {
		await Promise.all( internal.slice( i, i + 6 ).map( async ( l ) => { const r = await request.get( l ); if ( ! r.ok() ) { bad.push( `${ r.status() } ${ l }` ); } } ) );
	}
	check( `internal links work (${ internal.length })`, ! bad.length, bad.join( '\n      ' ) );

	// Interactions.
	const active = ( p ) => p.evaluate( () => document.activeElement.id || document.activeElement.textContent.trim().slice( 0, 40 ) );
	const popupOpen = ( p ) => p.evaluate( () => !! document.querySelector( '#lc-popup[open]' ) );
	await Promise.all( [
		( async () => {
			const p = await open( 1440, 900 );
			await p.goto( base, { waitUntil: 'commit' } );
			await p.waitForSelector( '.lc-loader', { state: 'attached' } );
			check( 'seal loader shows on first visit', await p.evaluate( () => document.documentElement.classList.contains( 'lc-loading' ) ) );
			const hasPopup = await p.waitForSelector( '#lc-popup[open]', { timeout: 6000 } ).then( () => true, () => false );
			check( 'welcome message opens', hasPopup );
			check( 'seal loader is gone before the message opens', await p.evaluate( () => ! document.documentElement.classList.contains( 'lc-loading' ) ) );
			check( 'focus moves into the message', await active( p ) === 'lc-popup-title', await active( p ) );
			for ( let i = 0; i < 8; i++ ) { await p.keyboard.press( 'Tab' ); }
			check( 'focus stays out of the page behind', await p.evaluate( () => document.activeElement === document.body || !! document.activeElement.closest( '#lc-popup' ) ) );
			await p.keyboard.press( 'Escape' );
			await p.waitForTimeout( 400 );
			check( 'Escape closes the message', ! await popupOpen( p ) );
			check( 'page scrolls again after closing', await p.evaluate( () => ! document.documentElement.classList.contains( 'lc-locked' ) ) );
			await p.reload();
			check( 'loader does not repeat in the same visit', await p.evaluate( () => ! document.documentElement.classList.contains( 'lc-loading' ) ) );
			await p.waitForTimeout( 1500 );
			check( 'weekly message does not repeat', ! await popupOpen( p ) );
			await p.evaluate( () => { const k = Object.keys( localStorage ).find( ( x ) => x.startsWith( 'lcPopup' ) ); localStorage.setItem( k, Date.now() - 8 * 864e5 ); } );
			await p.reload();
			check( 'message returns after a week', await p.waitForSelector( '#lc-popup[open]', { timeout: 4000 } ).then( () => true, () => false ) );
			await p.click( '#lc-popup .lc-btn--ghost' );
			await p.waitForTimeout( 400 );
			await p.keyboard.press( 'Tab' );
			// Keyboard path from the top of a fresh page.
			await p.goto( base + '/the-city/' );
			await p.keyboard.press( 'Tab' );
			check( 'skip link is first', await active( p ) === 'Skip to main content', await active( p ) );
			await p.focus( '.lc-nav button' );
			await p.keyboard.press( 'Enter' );
			check( 'submenu opens by keyboard', await p.isVisible( '.lc-sub' ) );
			await p.keyboard.press( 'Tab' );
			check( 'submenu link gets focus', /overview/.test( await active( p ) ), await active( p ) );
			await p.keyboard.press( 'Escape' );
			await p.waitForTimeout( 400 );
			check( 'Escape closes the submenu and returns focus', ! await p.isVisible( '.lc-sub' ) && await active( p ) === 'The City' );
			check( 'search and phone menu buttons stay hidden on desktop', await p.locator( '[data-open="lc-search"]' ).count() === 0 && ! await p.isVisible( '.lc-burger' ) );
			await p.goto( base + '/?s=sample' );
			check( 'site search works', /result/.test( await p.textContent( '.lc-pagehead' ) ) );
			await p.goto( base );
			const headerColor = () => p.evaluate( () => getComputedStyle( document.querySelector( '.lc-header' ) ).backgroundColor );
			check( 'header is see-through at the top', await headerColor() === 'rgba(0, 0, 0, 0)', await headerColor() );
			await p.evaluate( () => scrollTo( { top: 300, behavior: 'instant' } ) );
			await p.waitForTimeout( 500 );
			check( 'header is white after scrolling', await headerColor() === 'rgb(255, 255, 255)', await headerColor() );
			await p.evaluate( () => scrollTo( { top: 0, behavior: 'instant' } ) );
			await p.waitForTimeout( 500 );
			check( 'header is see-through again at the top', await headerColor() === 'rgba(0, 0, 0, 0)' );
			const before = await p.evaluate( () => document.querySelector( '.lc-slider' ).scrollLeft );
			await p.click( '[data-next]' );
			await p.waitForTimeout( 900 );
			check( 'project arrows move the row', await p.evaluate( () => document.querySelector( '.lc-slider' ).scrollLeft ) > before );
			await p.evaluate( async () => { for ( let y = 0; y < document.body.scrollHeight; y += 400 ) { scrollTo( 0, y ); await new Promise( ( r ) => setTimeout( r, 60 ) ); } } );
			await p.waitForTimeout( 1200 );
			check( 'nothing stays hidden after scrolling', await p.evaluate( () => [ ...document.querySelectorAll( '.lc-reveal' ) ].filter( ( n ) => +getComputedStyle( n ).opacity < 1 && ! n.closest( '.lc-slider' ) ).length ) === 0 );
		} )(),
		( async () => {
			const p = await open( 375, 812, { hasTouch: true, isMobile: true } );
			await p.goto( base + '/governance/mayor/' );
			check( 'bottom bar marks the current section', await p.textContent( '.lc-tabs .is-active' ).then( ( t ) => /Governance/.test( t ) ) );
			check( 'search is hidden on phones', await p.locator( '[data-open="lc-search"], #lc-panel .lc-searchbox' ).count() === 0 );
			await p.click( '.lc-burger' );
			check( 'menu opens from the top right', await p.isVisible( '#lc-panel' ) );
			await p.click( '#lc-panel summary >> text=Business' );
			await p.click( '#lc-panel a >> text=Online Payment' );
			await p.waitForURL( /online-payment/ );
			check( 'menu links work', true );
			await p.goto( base + '/transparency/' );
			await p.selectOption( '#doc_year', { index: 1 } );
			await p.click( '.lc-filters .lc-btn' );
			await p.waitForURL( /doc_year=20/ );
			const year = await p.inputValue( '#doc_year' );
			const years = await p.$$eval( '.lc-doc dl', ( d ) => d.map( ( x ) => x.textContent.match( /Year(\d+)/ )?.[ 1 ] || x.textContent.match( /(\d{4})/ )[ 1 ] ) );
			check( 'year filter only shows that year', years.length && years.every( ( y ) => y === year ), years.join() );
			await p.goto( base + '/transparency/?doc_q=Sample&doc_page=2' );
			check( 'page 2 keeps the search', await p.inputValue( '#doc_q' ) === 'Sample' && await p.locator( '.lc-pages .current' ).textContent() === '2' );
			await p.goto( base + '/transparency/?doc_q=%22%3E%3Cscript%3Ealert(1)%3C/script%3E&doc_year[]=1&doc_cat=%27%20OR%201' );
			check( 'odd input is made safe', ! /<script>alert/.test( await p.content() ) );
		} )(),
		( async () => {
			const p = await open( 1440, 900, { reducedMotion: 'reduce' } );
			await p.goto( base );
			check( 'no loader or reveal with reduced motion', await p.evaluate( () => ! document.documentElement.classList.contains( 'lc-loading' ) && ! document.querySelector( '.lc-reveal' ) ) );
			const q = await open( 1440, 900, { javaScriptEnabled: false } );
			await q.goto( base );
			check( 'page is readable without JavaScript', await q.isVisible( '.lc-cats h2' ) && ! await q.isVisible( '.lc-loader' ) );
		} )(),
		( async () => {
			const p = await open( 1440, 900 );
			const at = ( q ) => q.evaluate( () => [ ...document.querySelectorAll( '.lc-hero__slide' ) ].findIndex( ( n ) => n.classList.contains( 'is-on' ) ) );
			await p.addInitScript( () => { sessionStorage.setItem( 'lcSeal', '1' ); } );
			await p.goto( base );
			await p.waitForSelector( '#lc-popup[open]', { timeout: 6000 } ).catch( () => {} );
			check( 'hero waits behind the welcome message', await at( p ) === 0 );
			await p.keyboard.press( 'Escape' );
			await p.waitForTimeout( 7200 );
			check( 'hero moves by itself', await at( p ) === 1, await at( p ) );
			check( 'only one hero slide can be reached', await p.evaluate( () => [ ...document.querySelectorAll( '.lc-hero__slide' ) ].filter( ( n ) => getComputedStyle( n ).visibility === 'visible' ).length ) === 1 );
			await p.click( '[data-pause]' );
			const held = await at( p );
			await p.waitForTimeout( 6200 );
			check( 'pause stops the hero', await at( p ) === held && await p.textContent( '[data-pause-label]' ) === 'Play slides' );
			await p.click( '[data-go="2"]' );
			check( 'dots choose a slide and announce it', await at( p ) === 2 && /^Slide 3 of 3/.test( await p.textContent( '[data-hero-status]' ) ) );
			await p.focus( '[data-step="1"]' );
			await p.keyboard.press( 'Enter' );
			check( 'next goes round to the first slide', await at( p ) === 0 );
			await p.click( '[data-step="-1"]' );
			check( 'previous goes to the last slide', await at( p ) === 2 );
			check( 'photo-only slide keeps the first headline', await p.evaluate( () => { const t = document.querySelectorAll( '.lc-hero__title' ); return t[ 0 ].textContent === t[ 2 ].textContent; } ) );
			check( 'hero keeps its height', await p.evaluate( () => new Set( [ ...document.querySelectorAll( '.lc-hero__slide' ) ].map( ( n ) => Math.round( n.offsetHeight ) ) ).size ) === 1 );
		} )(),
		( async () => {
			const p = await open( 375, 812, { hasTouch: true, isMobile: true, reducedMotion: 'reduce' } );
			await p.goto( base );
			await p.waitForTimeout( 900 );
			await p.keyboard.press( 'Escape' );
			const swipe = ( from, to, dy = 0 ) => p.evaluate( ( [ a, b, d ] ) => { const h = document.querySelector( '[data-hero]' ); const t = ( x, y ) => new Touch( { identifier: 1, target: h, clientX: x, clientY: y } ); h.dispatchEvent( new TouchEvent( 'touchstart', { touches: [ t( a, 300 ) ], changedTouches: [ t( a, 300 ) ] } ) ); h.dispatchEvent( new TouchEvent( 'touchend', { touches: [], changedTouches: [ t( b, 300 + d ) ] } ) ); return [ ...h.querySelectorAll( '.lc-hero__slide' ) ].findIndex( ( n ) => n.classList.contains( 'is-on' ) ); }, [ from, to, dy ] );
			check( 'swipe left shows the next slide', await swipe( 300, 100 ) === 1 );
			check( 'swipe right goes back', await swipe( 100, 300 ) === 0 );
			check( 'scrolling down does not change the slide', await swipe( 200, 140, 200 ) === 0 );
			await p.waitForTimeout( 6500 );
			check( 'hero stays still with reduced motion', await p.evaluate( () => document.querySelector( '.lc-hero__slide' ).classList.contains( 'is-on' ) ) );
		} )(),
	] ).catch( ( e ) => check( 'interaction script finished', false, e.message.slice( 0, 400 ) ) );

	await browser.close();
	finish();
} )();

function finish() {
	const failed = results.filter( ( r ) => ! r.ok );
	failed.forEach( ( r ) => console.log( `FAIL ${ r.name }\n      ${ r.detail }` ) );
	console.log( `${ results.length - failed.length } of ${ results.length } checks passed` );
	process.exit( failed.length ? 1 : 0 );
}
