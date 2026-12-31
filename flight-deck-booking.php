<?php
/**
 * Plugin Name:       Flight Deck Booking
 * Description:       Online booking for businesses with tasting rooms. Adds your Flight Deck booking form, or a button that opens it, to any page.
 * Version:           1.0.1
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Flight Deck
 * Author URI:        https://flightdeckbooking.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       flight-deck-booking
 *
 * @package FlightDeckBooking
 */

defined( 'ABSPATH' ) || exit;

define( 'FLIGHT_DECK_BOOKING_VERSION', '1.0.1' );

// Where Flight Deck runs. Only our own development overrides this, in wp-config.php.
if ( ! defined( 'FLIGHT_DECK_BOOKING_URL' ) ) {
	define( 'FLIGHT_DECK_BOOKING_URL', 'https://flightdeckbooking.com' );
}

require_once __DIR__ . '/includes/render.php';
require_once __DIR__ . '/includes/settings.php';
