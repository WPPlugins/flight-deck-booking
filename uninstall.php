<?php
/**
 * Remove the plugin's settings when it's deleted.
 *
 * @package FlightDeckBooking
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'flight_deck_booking_winery' );
delete_option( 'flight_deck_booking_popup' );
