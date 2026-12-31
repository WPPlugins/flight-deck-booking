<?php
/**
 * Settings → Flight Deck.
 *
 * @package FlightDeckBooking
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'flight_deck_booking_add_page' );
add_action( 'admin_init', 'flight_deck_booking_register_settings' );
add_action( 'admin_init', 'flight_deck_booking_privacy_text' );
add_action( 'admin_enqueue_scripts', 'flight_deck_booking_settings_script' );
add_filter( 'plugin_action_links_flight-deck-booking/flight-deck-booking.php', 'flight_deck_booking_action_links' );

/**
 * Add the settings page.
 */
function flight_deck_booking_add_page() {
	add_options_page(
		__( 'Flight Deck Booking', 'flight-deck-booking' ),
		__( 'Flight Deck', 'flight-deck-booking' ),
		'manage_options',
		'flight-deck-booking',
		'flight_deck_booking_page'
	);
}

/**
 * Load the experience picker for the shortcodes, on our page only.
 *
 * @param string $page The current admin page.
 */
function flight_deck_booking_settings_script( $page ) {
	$winery = get_option( 'flight_deck_booking_winery', '' );
	if ( 'settings_page_flight-deck-booking' !== $page || '' === $winery ) {
		return;
	}
	wp_enqueue_script( 'flight-deck-booking-settings', plugins_url( 'includes/settings.js', __DIR__ ), array(), FLIGHT_DECK_BOOKING_VERSION, true );
	wp_add_inline_script(
		'flight-deck-booking-settings',
		'window.flightDeckBookingApi = ' . wp_json_encode( FLIGHT_DECK_BOOKING_URL . '/api/public/' . $winery ) . ';',
		'before'
	);
}

/**
 * Register the two settings.
 */
function flight_deck_booking_register_settings() {
	register_setting(
		'flight_deck_booking',
		'flight_deck_booking_winery',
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'flight_deck_booking_check_winery',
		)
	);
	register_setting(
		'flight_deck_booking',
		'flight_deck_booking_popup',
		array(
			'type'              => 'boolean',
			'default'           => false,
			'sanitize_callback' => 'rest_sanitize_boolean',
		)
	);
}

/**
 * Turn what was pasted into the business's short name, and check with Flight Deck that it exists.
 * A wrong link is refused and the old one kept. If Flight Deck can't be reached, it's saved unchecked.
 *
 * @param mixed $value What was typed or pasted.
 * @return string The value to save.
 */
function flight_deck_booking_check_winery( $value ) {
	static $checked = null; // WordPress runs this twice the first time a setting is saved.

	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return '';
	}
	$winery = flight_deck_booking_parse_winery( $value );
	if ( '' !== $winery && $winery === $checked ) {
		return $winery;
	}

	$old = get_option( 'flight_deck_booking_winery', '' );
	if ( '' === $winery ) {
		flight_deck_booking_notice( __( 'That doesn’t look like a Flight Deck booking link. In Flight Deck, copy it from Setup → Share & embed.', 'flight-deck-booking' ), 'error' );
		return $old;
	}

	$response = wp_remote_get( FLIGHT_DECK_BOOKING_URL . '/api/public/' . $winery, array( 'timeout' => 10 ) );
	$status   = wp_remote_retrieve_response_code( $response );
	if ( 404 === $status ) {
		/* translators: %s: the business's short name in its booking link. */
		flight_deck_booking_notice( sprintf( __( 'Flight Deck has no booking page called “%s”. Check the link and try again.', 'flight-deck-booking' ), $winery ), 'error' );
		return $old;
	}

	$checked = $winery;
	$info    = 200 === $status ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
	if ( isset( $info['name'] ) && is_string( $info['name'] ) ) {
		/* translators: %s: the business's name. */
		flight_deck_booking_notice( sprintf( __( 'Saved. Guests will book at %s.', 'flight-deck-booking' ), $info['name'] ), 'success' );
	} else {
		flight_deck_booking_notice( __( 'Saved, but Flight Deck couldn’t be reached to check the link. Open your booking page below to make sure it’s right.', 'flight-deck-booking' ), 'warning' );
	}
	return $winery;
}

/**
 * Show a message above the settings, when there is a settings screen to show it on.
 *
 * @param string $message Plain text.
 * @param string $type    error, warning or success.
 */
function flight_deck_booking_notice( $message, $type ) {
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( 'flight_deck_booking_winery', 'flight_deck_booking', esc_html( $message ), $type );
	}
}

/**
 * The settings page.
 */
function flight_deck_booking_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$winery = get_option( 'flight_deck_booking_winery', '' );
	$link   = '' === $winery ? '' : FLIGHT_DECK_BOOKING_URL . '/b/' . $winery;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Flight Deck Booking', 'flight-deck-booking' ); ?></h1>
		<form action="options.php" method="post">
			<?php settings_fields( 'flight_deck_booking' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="flight-deck-booking-winery"><?php esc_html_e( 'Your booking link', 'flight-deck-booking' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="flight-deck-booking-winery" name="flight_deck_booking_winery"
							value="<?php echo esc_attr( $link ); ?>" placeholder="<?php echo esc_attr( FLIGHT_DECK_BOOKING_URL . '/b/your-business' ); ?>">
						<p class="description">
							<?php esc_html_e( 'In Flight Deck, copy it from Setup → Share & embed.', 'flight-deck-booking' ); ?>
							<?php if ( '' !== $link ) : ?>
								<a href="<?php echo esc_url( $link ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open your booking page', 'flight-deck-booking' ); ?></a>
							<?php else : ?>
								<a href="<?php echo esc_url( FLIGHT_DECK_BOOKING_URL . '/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'No account yet? See Flight Deck', 'flight-deck-booking' ); ?></a>
							<?php endif; ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Menu links', 'flight-deck-booking' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="flight_deck_booking_popup" value="1" <?php checked( get_option( 'flight_deck_booking_popup' ) ); ?>>
							<?php esc_html_e( 'Open booking in a pop-up from any link to my booking page', 'flight-deck-booking' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'For a menu item or a button of your own that links to your booking link. This loads the booking script on every page. The Flight Deck block and shortcode don’t need it.', 'flight-deck-booking' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2><?php esc_html_e( 'Add booking to a page', 'flight-deck-booking' ); ?></h2>
		<p><?php esc_html_e( 'In the block editor, add the “Flight Deck Booking” block. In the classic editor or a page builder, use a shortcode:', 'flight-deck-booking' ); ?></p>
		<fieldset id="flight-deck-booking-experiences" hidden>
			<legend><strong><?php esc_html_e( 'Experiences to offer', 'flight-deck-booking' ); ?></strong></legend>
			<p class="description"><?php esc_html_e( 'This changes the shortcodes below, ready to copy. The block has the same choice in its settings.', 'flight-deck-booking' ); ?></p>
			<p><label><input type="radio" name="flight-deck-booking-offer" value="all" checked> <?php esc_html_e( 'All active experiences. New ones appear automatically.', 'flight-deck-booking' ); ?></label></p>
			<p><label><input type="radio" name="flight-deck-booking-offer" value="some"> <?php esc_html_e( 'Only the ones I choose', 'flight-deck-booking' ); ?></label></p>
			<div id="flight-deck-booking-choices" style="margin-inline-start: 24px" hidden></div>
		</fieldset>
		<p><code class="flight-deck-booking-shortcode">[flight_deck_booking]</code> <?php esc_html_e( 'shows the booking form.', 'flight-deck-booking' ); ?></p>
		<p><code class="flight-deck-booking-shortcode">[flight_deck_booking type="button" text="Book a tasting"]</code> <?php esc_html_e( 'shows a button that opens it in a pop-up.', 'flight-deck-booking' ); ?></p>
	</div>
	<?php
}

/**
 * Add a Settings link on the Plugins screen.
 *
 * @param array $links The plugin's links.
 * @return array
 */
function flight_deck_booking_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=flight-deck-booking' ) ) . '">' . esc_html__( 'Settings', 'flight-deck-booking' ) . '</a>' );
	return $links;
}

/**
 * Suggest wording for the site's privacy policy (Settings → Privacy).
 */
function flight_deck_booking_privacy_text() {
	wp_add_privacy_policy_content(
		__( 'Flight Deck Booking', 'flight-deck-booking' ),
		'<p>' . sprintf(
			/* translators: %s: link to Flight Deck's privacy policy. */
			esc_html__( 'We take reservations with Flight Deck. When you open a page with our booking form, your browser connects to Flight Deck, and the details you enter to book are sent to and stored by Flight Deck on our behalf. See the %s.', 'flight-deck-booking' ),
			'<a href="https://flightdeckbooking.com/privacy">' . esc_html__( 'Flight Deck privacy policy', 'flight-deck-booking' ) . '</a>'
		) . '</p>'
	);
}
