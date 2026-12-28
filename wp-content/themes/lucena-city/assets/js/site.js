/* Lucena City front-end behaviour. No dependencies; every feature degrades to plain HTML. */
( () => {
	const root = document.documentElement;
	const $$ = ( selector, scope = document ) => [ ...scope.querySelectorAll( selector ) ];
	const still = matchMedia( '(prefers-reduced-motion: reduce)' );
	const store = ( area, key, value ) => {
		try {
			return value === undefined ? window[ area ].getItem( key ) : window[ area ].setItem( key, value );
		} catch ( e ) {
			return null;
		}
	};

	/* Seal loader: leaves when the page is ready, never later than 2.5 seconds. */
	const whenSealDone = new Promise( ( resolve ) => {
		if ( ! root.classList.contains( 'lc-loading' ) ) {
			resolve();
			return;
		}
		const finish = () => {
			if ( root.classList.contains( 'lc-loading' ) ) {
				root.classList.add( 'lc-loaded' );
				setTimeout( () => { root.classList.remove( 'lc-loading', 'lc-loaded' ); resolve(); }, 320 );
			}
		};
		const ready = () => setTimeout( finish, Math.max( 0, 900 - performance.now() ) );
		if ( document.readyState === 'complete' ) { ready(); } else { addEventListener( 'load', ready, { once: true } ); }
		setTimeout( finish, Math.max( 0, 2500 - performance.now() ) );
	} );

	/* Dialogs: menu panel, search and welcome message. Focus handling and Escape come from <dialog>. */
	const closeDialog = ( dialog ) => {
		if ( ! dialog.open || dialog.classList.contains( 'is-closing' ) ) { return; }
		if ( still.matches ) { dialog.close(); return; }
		dialog.classList.add( 'is-closing' );
		setTimeout( () => { dialog.classList.remove( 'is-closing' ); dialog.close(); }, 200 );
	};
	const setup = () => {
		$$( 'dialog' ).forEach( ( dialog ) => {
			dialog.addEventListener( 'cancel', ( e ) => { e.preventDefault(); closeDialog( dialog ); } );
			dialog.addEventListener( 'close', () => root.classList.remove( 'lc-locked' ) );
			dialog.addEventListener( 'click', ( e ) => {
				if ( e.target === dialog || e.target.closest( '[data-close]' ) ) { closeDialog( dialog ); }
			} );
		} );
		$$( '[data-open]' ).forEach( ( button ) => button.addEventListener( 'click', () => {
			root.classList.add( 'lc-locked' );
			document.getElementById( button.dataset.open ).showModal();
		} ) );

		/* Desktop submenus. */
		const tops = $$( '.lc-nav button[aria-controls]' );
		const shut = ( except ) => tops.forEach( ( b ) => b !== except && b.setAttribute( 'aria-expanded', 'false' ) );
		tops.forEach( ( button ) => {
			const item = button.parentElement;
			button.addEventListener( 'click', () => {
				shut( button );
				button.setAttribute( 'aria-expanded', String( button.getAttribute( 'aria-expanded' ) !== 'true' ) );
			} );
			item.addEventListener( 'keydown', ( e ) => {
				if ( e.key === 'Escape' && button.getAttribute( 'aria-expanded' ) === 'true' ) { shut(); button.focus(); }
			} );
			item.addEventListener( 'focusout', ( e ) => { if ( e.relatedTarget && ! item.contains( e.relatedTarget ) ) { button.setAttribute( 'aria-expanded', 'false' ); } } );
		} );
		document.addEventListener( 'click', ( e ) => { if ( ! e.target.closest( '.lc-nav' ) ) { shut(); } } );

		/* The header over the hero turns white as soon as the page moves. */
		const header = document.querySelector( '.lc-over .lc-header' );
		const main = document.getElementById( 'content' );
		if ( header && main ) {
			const paint = () => header.classList.toggle( 'is-solid', main.getBoundingClientRect().top < header.getBoundingClientRect().top - 8 );
			addEventListener( 'scroll', paint, { passive: true } );
			addEventListener( 'resize', paint );
			paint();
		}

		/* Hero slider. Waits while someone points at or tabs to a slide's button, or has a dialog open; never moves by itself with reduced motion. */
		$$( '[data-hero]' ).forEach( ( hero ) => {
			const slides = $$( '.lc-hero__slide', hero );
			const dots = $$( '[data-go]', hero );
			const nav = hero.querySelector( '.lc-hero__nav' );
			const pause = hero.querySelector( '[data-pause]' );
			const status = hero.querySelector( '[data-hero-status]' );
			const seconds = Number( hero.dataset.hero );
			const bare = hero.classList.contains( 'lc-hero--bare' ); // Buttons hidden: pointing at the words holds the slide, and a swipe stops the slider.
			if ( ! nav ) { return; }
			let now = 0, waited = 0, paused = ! seconds || still.matches, cleanup;
			nav.hidden = false;
			pause.hidden = ! seconds;
			const showState = () => {
				pause.classList.toggle( 'is-paused', paused );
				pause.querySelector( '[data-pause-label]' ).textContent = paused ? 'Play slides' : 'Pause slides';
			};
			const go = ( to, byHand ) => {
				const next = ( to + slides.length ) % slides.length;
				waited = 0;
				if ( next === now ) { return; }
				clearTimeout( cleanup );
				slides.forEach( ( slide, i ) => {
					slide.classList.toggle( 'was-on', i === now );
					slide.classList.toggle( 'is-on', i === next );
				} );
				dots.forEach( ( dot, i ) => { if ( i === next ) { dot.setAttribute( 'aria-current', 'true' ); } else { dot.removeAttribute( 'aria-current' ); } } );
				hero.classList.add( 'is-moved' );
				now = next;
				cleanup = setTimeout( () => slides.forEach( ( slide ) => slide.classList.remove( 'was-on' ) ), 750 );
				if ( byHand ) { status.textContent = 'Slide ' + ( now + 1 ) + ' of ' + slides.length + ': ' + ( slides[ now ].querySelector( '.lc-hero__title' )?.textContent || '' ); }
			};
			dots.forEach( ( dot, i ) => dot.addEventListener( 'click', () => go( i, true ) ) );
			$$( '[data-step]', hero ).forEach( ( button ) => button.addEventListener( 'click', () => go( now + Number( button.dataset.step ), true ) ) );
			pause.addEventListener( 'click', () => { paused = ! paused; waited = 0; showState(); } );
			let startX = null, startY = 0;
			hero.addEventListener( 'touchstart', ( e ) => { startX = e.touches.length === 1 ? e.touches[ 0 ].clientX : null; startY = e.touches[ 0 ].clientY; }, { passive: true } );
			hero.addEventListener( 'touchend', ( e ) => {
				if ( startX === null ) { return; }
				const x = e.changedTouches[ 0 ].clientX - startX;
				if ( Math.abs( x ) > 45 && Math.abs( x ) > 1.5 * Math.abs( e.changedTouches[ 0 ].clientY - startY ) ) {
					go( now + ( x < 0 ? 1 : -1 ), true );
					if ( bare ) { paused = true; showState(); }
				}
				startX = null;
			}, { passive: true } );
			showState();
			if ( seconds ) {
				whenSealDone.then( () => setInterval( () => {
					const busy = paused || document.hidden || root.classList.contains( 'lc-locked' ) || hero.querySelector( '.lc-hero__slide a:hover, .lc-hero__slide :focus-visible' ) || ( bare && hero.querySelector( '.lc-hero__in > :hover' ) );
					waited = busy ? 0 : waited + 1;
					if ( waited >= seconds ) { go( now + 1 ); }
				}, 1000 ) );
			}
		} );

		/* Project slider arrows. The list also scrolls by touch, wheel and arrow keys. */
		$$( '[data-slider]' ).forEach( ( section ) => {
			const list = section.querySelector( '.lc-slider' );
			const nav = section.querySelector( '.lc-slider__nav' );
			const prev = nav.querySelector( '[data-prev]' );
			const next = nav.querySelector( '[data-next]' );
			const update = () => {
				const max = list.scrollWidth - list.clientWidth;
				nav.hidden = max < 8;
				prev.setAttribute( 'aria-disabled', String( list.scrollLeft < 8 ) );
				next.setAttribute( 'aria-disabled', String( list.scrollLeft > max - 8 ) );
			};
			const go = ( direction ) => {
				const step = list.children[ 1 ] ? list.children[ 1 ].offsetLeft - list.children[ 0 ].offsetLeft : list.clientWidth;
				list.scrollBy( { left: direction * step * Math.max( 1, Math.floor( list.clientWidth / step ) - 1 ), behavior: still.matches ? 'auto' : 'smooth' } );
			};
			prev.addEventListener( 'click', () => go( -1 ) );
			next.addEventListener( 'click', () => go( 1 ) );
			list.addEventListener( 'scroll', update, { passive: true } );
			new ResizeObserver( update ).observe( list );
			update();
		} );

		/* Narrow long lists of offices, barangays and landmarks. */
		$$( '[data-filter]' ).forEach( ( box ) => {
			const input = box.querySelector( 'input' );
			const status = box.querySelector( '[role="status"]' );
			const list = $$( '[data-item]', box.parentElement );
			const plain = ( text ) => text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase();
			const texts = list.map( ( item ) => plain( item.textContent ) );
			box.hidden = false;
			input.addEventListener( 'input', () => {
				const words = plain( input.value ).split( /\s+/ ).filter( Boolean );
				let shown = 0;
				list.forEach( ( item, i ) => {
					item.hidden = ! words.every( ( word ) => texts[ i ].includes( word ) );
					shown += item.hidden ? 0 : 1;
				} );
				status.textContent = words.length ? ( shown ? shown + ' of ' + list.length + ' shown' : 'Nothing matched. Try another word.' ) : '';
			} );
		} );

		/* Contact form: send without leaving the page. If anything fails here, the normal form still works. */
		document.querySelector( '[data-focus]' )?.focus();
		$$( '[data-message-form]' ).forEach( ( form ) => {
			const button = form.querySelector( '[type="submit"]' );
			const alertBox = form.querySelector( '[role="alert"]' );
			const setError = ( name, text ) => {
				const field = form.querySelector( '[data-field="' + name + '"]' );
				if ( ! field ) { return; }
				const message = field.querySelector( '.lc-error' );
				message.textContent = text || '';
				message.hidden = ! text;
				const control = field.querySelector( 'input, select, textarea' );
				if ( text ) { control.setAttribute( 'aria-invalid', 'true' ); } else { control.removeAttribute( 'aria-invalid' ); }
			};
			const say = ( text ) => { alertBox.textContent = text; alertBox.hidden = ! text; };
			form.addEventListener( 'input', ( e ) => { const field = e.target.closest( '[data-field]' ); if ( field ) { setError( field.dataset.field, '' ); } } );
			form.addEventListener( 'submit', async ( e ) => {
				e.preventDefault();
				if ( button.getAttribute( 'aria-disabled' ) === 'true' ) { return; }
				button.setAttribute( 'aria-disabled', 'true' );
				button.textContent = 'Sending…';
				say( '' );
				try {
					const response = await fetch( form.action, { method: 'POST', body: new FormData( form ), headers: { Accept: 'application/json' }, credentials: 'same-origin' } );
					const result = await response.json();
					if ( result.ok && result.next ) { location.assign( result.next ); return; }
					$$( '[data-field]', form ).forEach( ( field ) => setError( field.dataset.field, result.errors[ field.dataset.field ] ) );
					say( result.errors.form || 'Please check the marked fields. Nothing has been sent yet.' );
					( form.querySelector( '[aria-invalid="true"]' ) || alertBox ).focus();
				} catch ( error ) {
					say( 'We could not confirm that your message was sent. Check your connection and try again. What you typed is still here.' );
					alertBox.focus();
				}
				button.removeAttribute( 'aria-disabled' );
				button.textContent = 'Send message';
			} );
		} );

		/* Copy link. */
		$$( '[data-copy]' ).forEach( ( button ) => {
			if ( ! navigator.clipboard ) { return; }
			button.hidden = false;
			button.addEventListener( 'click', async () => {
				const status = document.querySelector( '[data-copy-status]' );
				try {
					await navigator.clipboard.writeText( button.dataset.copy );
					button.textContent = 'Link copied';
					status.textContent = 'Link copied';
				} catch ( e ) {
					status.textContent = 'The link could not be copied';
				}
			} );
		} );

		/* Reveal on scroll. Only things still below the screen are hidden, so nothing flashes or gets stuck. */
		if ( ! still.matches && 'IntersectionObserver' in window ) {
			const targets = $$( '.lc-head, .lc-quick__grid > li, .lc-project, .lc-story, .lc-index li, .lc-feature__panel, .lc-cats__grid > li, .lc-doc, .lc-todo, .lc-person, .lc-event, .lc-also li' ).filter( ( n ) => n.getBoundingClientRect().top > innerHeight );
			const seen = new IntersectionObserver( ( entries ) => entries.forEach( ( entry ) => {
				if ( entry.isIntersecting || entry.boundingClientRect.top < 0 ) {
					entry.target.classList.add( 'is-in' );
					seen.unobserve( entry.target );
				}
			} ), { rootMargin: '0px 0px -6% 0px' } );
			targets.forEach( ( node ) => {
				const order = [ ...node.parentElement.children ].indexOf( node );
				node.style.setProperty( '--lc-delay', Math.min( order, 5 ) * 60 + 'ms' );
				node.classList.add( 'lc-reveal' );
				node.addEventListener( 'transitionend', () => node.classList.remove( 'lc-reveal', 'is-in' ), { once: true } );
				seen.observe( node );
			} );
		}

		/* Welcome message. */
		const popup = document.getElementById( 'lc-popup' );
		if ( popup ) {
			const { id, frequency, end } = popup.dataset;
			const key = 'lcPopup-' + id;
			const today = new Intl.DateTimeFormat( 'en-CA', { timeZone: 'Asia/Manila' } ).format( new Date() ).replace( /-/g, '' );
			const area = frequency === 'session' ? 'sessionStorage' : 'localStorage';
			const last = Number( store( area, key ) || 0 );
			const wait = { day: 864e5, week: 6048e5 }[ frequency ] || Infinity;
			if ( ( ! end || today <= end ) && ( ! last || Date.now() - last > wait ) ) {
				whenSealDone.then( () => setTimeout( () => {
					if ( document.querySelector( 'dialog[open]' ) ) { return; }
					store( area, key, String( Date.now() ) );
					root.classList.add( 'lc-locked' );
					popup.showModal();
					popup.querySelector( '#lc-popup-title' ).focus();
				}, 500 ) );
			}
		}
	};
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', setup ); } else { setup(); }
} )();
