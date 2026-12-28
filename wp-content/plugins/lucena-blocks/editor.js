/* Editor controls for every Lucena block. Each block lists its fields; the preview is the real front-end output. */
( function ( wp, config ) {
	const { createElement: el, Fragment, useState } = wp.element;
	const { registerBlockType } = wp.blocks;
	const { InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } = wp.blockEditor;
	const { PanelBody, TextControl, TextareaControl, SelectControl, ToggleControl, RangeControl, Button, Disabled } = wp.components;
	const Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender;

	const LINK_HELP = 'A page on this site, such as /business/, or a full address starting with https://';
	const text = ( name, label, help ) => ( { name, label, help, type: 'text' } );
	const area = ( name, label, help ) => ( { name, label, help, type: 'area' } );
	const link = ( name, label ) => text( name, label, LINK_HELP );
	const number = ( name, label, min, max ) => ( { name, label, min, max, type: 'number' } );
	const items = ( fields, max ) => ( { name: 'items', type: 'items', fields, max } );
	const icon = { name: 'icon', label: 'Icon', type: 'icon' };
	const note = text( 'note', 'Staff note', 'Shown only while "content needed" labels are on.' );

	const heroFields = [ text( 'eyebrow', 'Small text above the headline' ), area( 'heading', 'Headline', 'Best under 70 characters.' ), area( 'text', 'Supporting text' ), { name: 'imageId', label: 'Photo', type: 'image', help: 'Landscape, at least 1920 pixels wide.' }, { name: 'focus', label: 'Part of the photo to keep in view', type: 'select', options: [ { label: 'Middle', value: '' }, { label: 'Top', value: 'top' }, { label: 'Bottom', value: 'bottom' } ] }, { name: 'overlay', label: 'Blue overlay on the photo', type: 'toggle', fallback: true, help: 'Turn off to show the photo in its own colours.' }, { name: 'center', label: 'Center the text', type: 'toggle' }, text( 'buttonLabel', 'First button' ), link( 'buttonUrl', 'First button link' ), text( 'button2Label', 'Second button' ), link( 'button2Url', 'Second button link' ) ];

	const blocks = {
		hero: [ ...heroFields, note, { name: 'autoplay', label: 'Change slides automatically', type: 'toggle', slider: true }, { ...number( 'seconds', 'Seconds on each slide', 5, 20 ), slider: true }, { name: 'controls', label: 'Show the arrows, dots and pause button', type: 'toggle', slider: true, help: 'When off, keep “Change slides automatically” on, or people using a mouse only see the first slide. Phones can still swipe. The buttons appear for people who move around with the keyboard.' }, { ...number( 'gap', 'Space above the project cards', 40, 240 ), spacing: true, help: 'In pixels, on a computer. Phones and tablets use a little over half. It shows on the page, not in this editor.' }, { name: 'slides', type: 'items', fields: heroFields, max: 5, titleKey: 'heading', one: 'slide', addFirst: true, help: 'Add slides to turn this into a slider. New slides appear below the first one. A slide with only a photo keeps the first slide’s words.' } ],
		'quick-links': [ text( 'title', 'Heading' ), items( [ text( 'label', 'Label' ), link( 'url', 'Link' ), icon ], 8 ) ],
		projects: [ text( 'title', 'Heading', 'Leave empty to show no heading.' ), number( 'count', 'How many to show', 3, 24 ) ],
		news: [ text( 'title', 'Heading' ), number( 'count', 'How many to show', 1, 7 ) ],
		'link-index': [ text( 'title', 'Heading' ), area( 'text', 'Introduction' ), { name: 'tone', label: 'Background', type: 'select', options: [ { label: 'Soft cream', value: 'cream' }, { label: 'White', value: 'white' } ] }, items( [ text( 'label', 'Label' ), text( 'text', 'Short description' ), link( 'url', 'Link' ) ], 10 ) ],
		'feature-panel': [ text( 'title', 'Heading' ), area( 'text', 'Text' ), text( 'buttonLabel', 'Button' ), link( 'buttonUrl', 'Button link' ), note, items( [ text( 'label', 'Label' ), text( 'text', 'Short description' ), link( 'url', 'Link' ), icon ], 6 ) ],
		'document-categories': [ text( 'title', 'Heading' ), area( 'text', 'Introduction' ), link( 'pageUrl', 'Page with the document library' ), { name: 'showSearch', label: 'Show the search box', type: 'toggle' } ],
		'document-library': [ text( 'title', 'Heading' ), number( 'perPage', 'Documents per page', 5, 50 ) ],
		officials: [ text( 'title', 'Heading' ), { name: 'branch', label: 'Who to show', type: 'select', options: [ { label: 'City Mayor', value: 'mayor' }, { label: 'City Vice Mayor', value: 'vice-mayor' }, { label: 'Sangguniang Panlungsod', value: 'sanggunian' }, { label: 'Other officials', value: 'other' } ] }, area( 'needed', 'What is still needed', 'One item per line. Shown only until the first official is added.' ) ],
		offices: [ text( 'title', 'Heading' ), area( 'needed', 'What is still needed', 'One item per line. Shown only until the first office is added.' ) ],
		events: [ text( 'title', 'Heading' ), number( 'count', 'How many to show', 1, 24 ) ],
		places: [ text( 'title', 'Heading' ), { name: 'kind', label: 'What to show', type: 'select', options: [ { label: 'Barangays', value: 'barangay' }, { label: 'Landmarks', value: 'landmark' } ] }, area( 'needed', 'What is still needed', 'One item per line. Shown only until the first place is added.' ) ],
		'contact-details': [ text( 'title', 'Heading' ) ],
		'contact-form': [ text( 'title', 'Heading' ), area( 'text', 'Introduction' ) ],
		'content-needed': [ text( 'title', 'Title' ), area( 'items', 'What is needed', 'One item per line.' ), text( 'source', 'Who will supply it' ) ],
	};

	function Field( { field, value, onChange } ) {
		const shared = { label: field.label, help: field.help, value: value ?? '', onChange, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };
		switch ( field.type ) {
			case 'area': return el( TextareaControl, { label: field.label, help: field.help, value: value ?? '', onChange, __nextHasNoMarginBottom: true } );
			case 'number': return el( RangeControl, { ...shared, min: field.min, max: field.max } );
			case 'toggle': return el( ToggleControl, { label: field.label, checked: !! ( value ?? field.fallback ), help: field.help, onChange, __nextHasNoMarginBottom: true } );
			case 'select': return el( SelectControl, { ...shared, options: field.options } );
			case 'icon': return el( SelectControl, { ...shared, options: [ { label: 'None', value: '' }, ...config.icons.map( ( name ) => ( { label: name, value: name } ) ) ] } );
			case 'image': return el( MediaUploadCheck, null, el( MediaUpload, { allowedTypes: [ 'image' ], value, onSelect: ( media ) => onChange( media.id ), render: ( { open } ) => el( 'div', null,
				el( Button, { variant: 'secondary', onClick: open }, value ? 'Replace photo' : 'Choose photo' ),
				value ? el( Button, { variant: 'link', isDestructive: true, onClick: () => onChange( 0 ) }, 'Remove photo' ) : null,
				el( 'p', { className: 'description' }, field.help ) ) } ) );
			default: return el( TextControl, shared );
		}
	}

	function AddItem( { field, value, onChange } ) {
		const list = Array.isArray( value ) ? value : [];
		return el( PanelBody, null,
			field.help ? el( 'p', null, field.help ) : null,
			el( Button, { variant: 'primary', disabled: list.length >= field.max, onClick: () => onChange( [ ...list, { [ field.titleKey || 'label' ]: '' } ] ) }, 'Add a ' + ( field.one || 'link' ) )
		);
	}

	/** Remembers its own open state, so it doesn't fold shut when the first letter of a title is typed. */
	function ItemPanel( { title, startOpen, children } ) {
		const [ opened, setOpened ] = useState( startOpen );
		return el( PanelBody, { title, opened, onToggle: () => setOpened( ! opened ) }, children );
	}

	function Items( { field, value, onChange } ) {
		const list = Array.isArray( value ) ? value : [];
		const replace = ( index, change ) => onChange( list.map( ( item, i ) => ( i === index ? { ...item, ...change } : item ) ) );
		const move = ( index, step ) => {
			const next = [ ...list ];
			[ next[ index ], next[ index + step ] ] = [ next[ index + step ], next[ index ] ];
			onChange( next );
		};
		const titleKey = field.titleKey || 'label';
		return el( Fragment, null,
			list.map( ( item, index ) => el( ItemPanel, { key: index, title: item[ titleKey ] || ( field.one ? 'Slide ' + ( index + 2 ) : 'New link' ), startOpen: ! item[ titleKey ] },
				field.fields.map( ( sub ) => el( 'div', { key: sub.name, style: { marginBottom: 16 } }, el( Field, { field: sub, value: item[ sub.name ], onChange: ( v ) => replace( index, { [ sub.name ]: v } ) } ) ) ),
				el( Button, { size: 'small', disabled: index === 0, onClick: () => move( index, -1 ) }, 'Move up' ),
				el( Button, { size: 'small', disabled: index === list.length - 1, onClick: () => move( index, 1 ) }, 'Move down' ),
				el( Button, { size: 'small', isDestructive: true, onClick: () => onChange( list.filter( ( _, i ) => i !== index ) ) }, 'Remove' )
			) ),
			field.addFirst ? null : el( AddItem, { field, value, onChange } )
		);
	}

	Object.entries( blocks ).forEach( ( [ slug, fields ] ) => {
		const name = 'lucena/' + slug;
		registerBlockType( name, {
			edit( { attributes, setAttributes } ) {
				const simple = fields.filter( ( f ) => f.type !== 'items' && ! f.slider && ! f.spacing );
				const spacing = fields.filter( ( f ) => f.spacing );
				const slider = fields.filter( ( f ) => f.slider );
				const row = ( field ) => el( 'div', { key: field.name, style: { marginBottom: 16 } }, el( Field, { field, value: attributes[ field.name ], onChange: ( v ) => setAttributes( { [ field.name ]: v } ) } ) );
				const list = fields.find( ( f ) => f.type === 'items' );
				return el( Fragment, null,
					el( InspectorControls, null,
						list?.addFirst ? el( AddItem, { field: list, value: attributes[ list.name ], onChange: ( v ) => setAttributes( { [ list.name ]: v } ) } ) : null,
						slider.length && attributes[ list.name ]?.length ? el( PanelBody, { title: 'Slider settings' }, slider.map( row ) ) : null,
						spacing.length ? el( PanelBody, { title: 'Spacing' }, spacing.map( row ) ) : null,
						el( PanelBody, list?.addFirst ? { title: 'First slide', key: attributes[ list.name ]?.length ? 'folded' : 'open', initialOpen: ! attributes[ list.name ]?.length } : { title: 'Content' }, simple.map( row ) ),
						list ? el( Items, { field: list, value: attributes[ list.name ], onChange: ( v ) => setAttributes( { [ list.name ]: v } ) } ) : null
					),
					el( 'div', useBlockProps(), el( Disabled, null, el( Preview, { block: name, attributes, httpMethod: 'POST', EmptyResponsePlaceholder: () => el( 'p', { className: 'lc-empty' }, 'Nothing to show yet. Add items in the panel on the right, or in the matching menu on the left of the dashboard.' ) } ) ) )
				);
			},
			save: () => null,
		} );
	} );
}( window.wp, window.lucenaBlocks || { icons: [] } ) );
