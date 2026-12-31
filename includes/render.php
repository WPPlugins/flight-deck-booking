<?php
/**
 * The booking form and button: the block, the shortcode and the script behind them.
 *
 * @package FlightDeckBooking
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'flight_deck_booking_register' );
add_action( 'wp_enqueue_scripts', 'flight_deck_booking_enqueue_site_wide' );

/**
 * Register the script, the block and the shortcode.
 */
function flight_deck_booking_register() {
	// The booking form itself is part of the Flight Deck service, so it loads from there. It has no
	// version here because Flight Deck updates it in place, with a short cache time.
	wp_register_script(
		'flight-deck-booking-widget',
		FLIGHT_DECK_BOOKING_URL . '/widget.js',
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);

	wp_register_script(
		'flight-deck-booking-editor',
		plugins_url( 'block/editor.js', __DIR__ ),
		array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
		FLIGHT_DECK_BOOKING_VERSION,
		true
	);
	wp_set_script_translations( 'flight-deck-booking-editor', 'flight-deck-booking' );
	wp_add_inline_script(
		'flight-deck-booking-editor',
		'window.flightDeckBooking = ' . wp_json_encode(
			array(
				'url'         => FLIGHT_DECK_BOOKING_URL,
				'winery'      => get_option( 'flight_deck_booking_winery', '' ),
				'settingsUrl' => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=flight-deck-booking' ) : '',
			)
		) . ';',
		'before'
	);

	register_block_type( dirname( __DIR__ ) . '/block', array( 'render_callback' => 'flight_deck_booking_render_block' ) );
	add_shortcode( 'flight_deck_booking', 'flight_deck_booking_shortcode' );
}

/**
 * Load the script on every page, if the owner asked for that, so menu links open the pop-up.
 */
function flight_deck_booking_enqueue_site_wide() {
	if ( get_option( 'flight_deck_booking_popup' ) && get_option( 'flight_deck_booking_winery' ) ) {
		wp_enqueue_script( 'flight-deck-booking-widget' );
	}
}

/**
 * The block.
 *
 * @param array $attributes Block attributes.
 * @return string HTML.
 */
function flight_deck_booking_render_block( $attributes ) {
	$html = flight_deck_booking_html( $attributes );
	return '' === $html ? '' : '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
}

/**
 * The shortcode: [flight_deck_booking type="form|button" experience="id,id" text="Book a tasting" lang="fr"].
 * Without experience, guests choose from all of them.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string HTML.
 */
function flight_deck_booking_shortcode( $atts ) {
	return flight_deck_booking_html(
		shortcode_atts(
			array(
				'business'   => '',
				'winery'     => '', // What business was called in 1.0.0.
				'type'       => 'form',
				'experience' => '',
				'text'       => '',
				'lang'       => '',
			),
			$atts,
			'flight_deck_booking'
		)
	);
}

/**
 * The booking form, or a button that opens it.
 *
 * Both work without the script: the button is a link to the business's booking page on Flight Deck,
 * and the form has the same link inside, which the form covers once it loads.
 *
 * @param array $args business, type, experience, text and lang. All optional.
 * @return string HTML.
 */
function flight_deck_booking_html( $args ) {
	// The widget and the saved setting say "winery" for any business, from when Flight Deck was only for wineries.
	$business = $args['business'] ?? '';
	$winery   = flight_deck_booking_parse_winery( '' === $business ? ( $args['winery'] ?? '' ) : $business );
	if ( '' === $winery ) {
		$winery = get_option( 'flight_deck_booking_winery', '' );
	}
	if ( '' === $winery ) {
		// Only people who can fix it see that something is missing.
		return current_user_can( 'edit_posts' )
			? '<p>' . esc_html__( 'Flight Deck Booking: add your booking link under Settings → Flight Deck to show the booking form here. Visitors don’t see this message.', 'flight-deck-booking' ) . '</p>'
			: '';
	}

	$experience = preg_replace( '/[^A-Za-z0-9_,-]/', '', $args['experience'] ?? '' );
	$experience = 'all' === $experience ? '' : $experience; // Flight Deck's own embed code says "all".
	$lang       = in_array( $args['lang'] ?? '', array( 'en', 'fr', 'es' ), true ) ? $args['lang'] : '';
	$text       = trim( $args['text'] ?? '' );
	$text       = '' === $text ? __( 'Book a tasting', 'flight-deck-booking' ) : $text;

	$query = array();
	if ( '' !== $experience ) {
		$query['experience'] = $experience;
	}
	if ( '' !== $lang ) {
		$query['lang'] = $lang;
	}
	$link = add_query_arg( $query, FLIGHT_DECK_BOOKING_URL . '/b/' . $winery );

	wp_enqueue_script( 'flight-deck-booking-widget' );

	if ( 'button' === ( $args['type'] ?? '' ) ) {
		wp_enqueue_style( 'wp-block-button' ); // The theme's own button look.
		return sprintf(
			'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="%s">%s</a></div>',
			esc_url( $link ),
			esc_html( $text )
		);
	}

	// api-base is explicit because plugins that combine scripts change where the script loads from.
	return sprintf(
		'<flight-deck winery="%s"%s api-base="%s"%s><a href="%s">%s</a></flight-deck>',
		esc_attr( $winery ),
		'' === $experience ? '' : ' experience="' . esc_attr( $experience ) . '"',
		esc_url( FLIGHT_DECK_BOOKING_URL ),
		'' === $lang ? '' : ' lang="' . esc_attr( $lang ) . '"',
		esc_url( $link ),
		esc_html( $text )
	);
}

/**
 * The business's short name from whatever was pasted: the booking link, the embed code or the name itself.
 *
 * @param mixed $value What was typed or pasted.
 * @return string The short name, or '' if there isn't one in it.
 */
function flight_deck_booking_parse_winery( $value ) {
	$value = is_string( $value ) ? strtolower( trim( $value ) ) : '';
	if ( preg_match( '~/b/([a-z0-9-]+)~', $value, $m ) || preg_match( '~winery=["\']([a-z0-9-]+)["\']~', $value, $m ) ) {
		return $m[1];
	}
	return preg_match( '~^[a-z0-9-]+$~', $value ) ? $value : '';
}
