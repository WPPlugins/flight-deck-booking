/**
 * The Flight Deck Booking block in the editor. Written without JSX, so it runs as it is: no build step.
 *
 * The editor shows a stand-in rather than the live form, so nobody makes a real booking while editing.
 */
( function ( blocks, blockEditor, components, element, i18n ) {
	const el = element.createElement;
	const { useEffect, useState } = element;
	const { __ } = i18n;
	const { url, winery, settingsUrl } = window.flightDeckBooking;

	/** The business's name and experiences: null while loading, false if they can't be loaded. */
	function useWinery() {
		const [ info, setInfo ] = useState( null );
		useEffect( () => {
			if ( ! winery ) {
				return;
			}
			let current = true;
			window
				.fetch( url + '/api/public/' + encodeURIComponent( winery ) )
				.then( ( r ) => ( r.ok ? r.json() : false ) )
				.catch( () => false )
				.then( ( data ) => current && setInfo( data ) );
			return () => {
				current = false;
			};
		}, [] );
		return info;
	}

	function Edit( { attributes, setAttributes } ) {
		const { type, experience, text, lang } = attributes;
		const info = useWinery();
		const experiences = info ? info.experiences : [];
		// An experience deleted in Flight Deck drops out here, as it does on the page.
		const listed = experiences.filter( ( e ) => experience.split( ',' ).includes( e.id ) );
		// Blank means all active ones, including any added later. Choosing starts with the first ticked,
		// so there's always at least one and the choice never means "all" by being empty.
		const choosing = listed.length > 0;
		const setChoosing = ( value ) => setAttributes( { experience: value === 'some' ? experiences[ 0 ].id : '' } );
		const toggle = ( id, on ) => {
			const ids = experiences
				.filter( ( e ) => ( e.id === id ? on : listed.includes( e ) ) )
				.map( ( e ) => e.id );
			setAttributes( { experience: ids.join( ',' ) } );
		};

		const controls = el(
			blockEditor.InspectorControls,
			null,
			el(
				components.PanelBody,
				{ title: __( 'Booking', 'flight-deck-booking' ) },
				el( components.SelectControl, {
					label: __( 'Show', 'flight-deck-booking' ),
					value: type,
					options: [
						{ value: 'form', label: __( 'The booking form', 'flight-deck-booking' ) },
						{ value: 'button', label: __( 'A button that opens it', 'flight-deck-booking' ) },
					],
					onChange: ( value ) => setAttributes( { type: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} ),
				type === 'button' &&
					el( components.TextControl, {
						label: __( 'Button text', 'flight-deck-booking' ),
						value: text,
						placeholder: __( 'Book a tasting', 'flight-deck-booking' ),
						onChange: ( value ) => setAttributes( { text: value } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
				el( components.SelectControl, {
					label: __( 'Language', 'flight-deck-booking' ),
					value: lang,
					options: [
						{ value: '', label: __( 'Match the guest’s browser', 'flight-deck-booking' ) },
						{ value: 'en', label: 'English' },
						{ value: 'fr', label: 'Français' },
						{ value: 'es', label: 'Español' },
					],
					onChange: ( value ) => setAttributes( { lang: value } ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
				} )
			),
			experiences.length > 1 &&
				el(
					components.PanelBody,
					{ title: __( 'Experiences', 'flight-deck-booking' ) },
					el( components.RadioControl, {
						label: __( 'Experiences to offer', 'flight-deck-booking' ),
						hideLabelFromVision: true,
						selected: choosing ? 'some' : 'all',
						options: [
							{
								value: 'all',
								label: __( 'All active experiences', 'flight-deck-booking' ),
								description: __( 'New ones appear here automatically.', 'flight-deck-booking' ),
							},
							{ value: 'some', label: __( 'Only the ones I choose', 'flight-deck-booking' ) },
						],
						onChange: setChoosing,
					} ),
					choosing &&
						el(
							'div',
							{ style: { marginTop: '16px' } },
							experiences.map( ( e ) =>
								el( components.CheckboxControl, {
									key: e.id,
									label: e.name,
									checked: listed.includes( e ),
									disabled: listed.length === 1 && listed.includes( e ), // At least one has to stay.
									onChange: ( on ) => toggle( e.id, on ),
									__nextHasNoMarginBottom: true,
								} )
							)
						)
				)
		);

		let body;
		if ( ! winery ) {
			body = el(
				components.Placeholder,
				{
					icon: 'calendar-alt',
					label: __( 'Flight Deck Booking', 'flight-deck-booking' ),
					instructions: settingsUrl
						? __( 'Add your booking link in the settings, then reload this page.', 'flight-deck-booking' )
						: __( 'Ask a site administrator to add your booking link under Settings → Flight Deck.', 'flight-deck-booking' ),
				},
				settingsUrl &&
					el(
						components.Button,
						{ variant: 'primary', href: settingsUrl, target: '_blank' },
						__( 'Open settings', 'flight-deck-booking' )
					)
			);
		} else if ( type === 'button' ) {
			body = el(
				'div',
				{ className: 'wp-block-button' },
				el(
					'span',
					{ className: 'wp-block-button__link wp-element-button' },
					text.trim() || __( 'Book a tasting', 'flight-deck-booking' )
				)
			);
		} else {
			const names = choosing ? listed.map( ( e ) => e.name ).join( ', ' ) : __( 'All active experiences', 'flight-deck-booking' );
			body = el(
				components.Placeholder,
				{
					icon: 'calendar-alt',
					label: ( info && info.name ) || __( 'Flight Deck Booking', 'flight-deck-booking' ),
					instructions: __( 'Guests see your booking form here. Preview the page to try it.', 'flight-deck-booking' ),
				},
				info === false
					? __( 'Your experiences couldn’t be loaded from Flight Deck. Check the booking link in Settings → Flight Deck.', 'flight-deck-booking' )
					: info && names
			);
		}

		return el( 'div', blockEditor.useBlockProps(), controls, body );
	}

	blocks.registerBlockType( 'flight-deck-booking/booking', {
		edit: Edit,
		save: () => null,
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
