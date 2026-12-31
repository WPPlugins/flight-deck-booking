/**
 * Settings → Flight Deck: pick which experiences the shortcodes offer.
 * If they can't be loaded, or there's only one, the plain shortcodes stay as they are.
 */
( function () {
	const box = document.getElementById( 'flight-deck-booking-experiences' );
	const choices = document.getElementById( 'flight-deck-booking-choices' );
	const codes = [ ...document.querySelectorAll( '.flight-deck-booking-shortcode' ) ];
	const plain = codes.map( ( code ) => code.textContent );

	function show( experiences ) {
		if ( experiences.length < 2 ) {
			return;
		}
		const inputs = experiences.map( ( e, i ) => {
			const input = document.createElement( 'input' );
			input.type = 'checkbox';
			input.value = e.id;
			input.checked = i === 0; // Choosing starts with one ticked, as in the block.
			const label = document.createElement( 'label' );
			label.append( input, ' ' + e.name );
			const row = document.createElement( 'p' );
			row.append( label );
			choices.append( row );
			return input;
		} );
		box.addEventListener( 'change', () => {
			const choosing = box.querySelector( 'input[value="some"]' ).checked;
			choices.hidden = ! choosing;
			const on = inputs.filter( ( input ) => input.checked );
			// At least one has to stay.
			inputs.forEach( ( input ) => ( input.disabled = on.length === 1 && input.checked ) );
			const ids = on.map( ( input ) => input.value ).join( ',' );
			const extra = choosing ? ' experience="' + ids + '"]' : ']';
			codes.forEach( ( code, i ) => ( code.textContent = plain[ i ].replace( /\]$/, extra ) ) );
		} );
		box.hidden = false;
	}

	window
		.fetch( window.flightDeckBookingApi )
		.then( ( r ) => ( r.ok ? r.json() : { experiences: [] } ) )
		.then( ( winery ) => show( winery.experiences ) )
		.catch( () => {} );
} )();
