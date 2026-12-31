=== Flight Deck Booking ===
Contributors: kaypro4
Tags: tasting room, booking, reservations, winery, brewery
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Online booking for businesses with tasting rooms. Add your Flight Deck booking form, or a button that opens it, to any page.

== Description ==

[Flight Deck](https://flightdeckbooking.com/) is online booking software for businesses with tasting rooms. This plugin puts your Flight Deck booking form on your WordPress site without pasting any code.

* **A block** for the block editor: show the booking form in the page, or a button that opens it in a pop-up.
* **A shortcode** for the classic editor and page builders.
* **Menu links**: optionally, any link to your booking page opens in a pop-up over your site.
* **Choose what to offer**: all your experiences, or just some of them on each page.
* **English, French and Spanish**: the form follows the guest's browser, or you can pick one.

You need a Flight Deck account, which is a paid service with a free trial. Sign up at [flightdeckbooking.com](https://flightdeckbooking.com/).

= Shortcode =

`[flight_deck_booking]` shows the booking form.

`[flight_deck_booking type="button" text="Book a tasting"]` shows a button that opens it.

Both also take:

* `experience`: offer only some of your experiences. Settings → Flight Deck has a picker that writes this for you. Leave it out to offer all of them.
* `lang`: `en`, `fr` or `es`.
* `business`: another business's booking link, if this site takes bookings for more than one.

== External services ==

This plugin connects to Flight Deck (https://flightdeckbooking.com), the reservation service that runs the booking form. The plugin does nothing without it.

* **When someone visits a page with the booking form or button** (or any page, if you turn on pop-ups for menu links), their browser loads the booking script from Flight Deck. Like any web request, this includes their IP address and browser details. The form then asks Flight Deck for your experiences and open times.
* **When a guest books**, what they enter (such as name, email, phone number, party size and notes) is sent to Flight Deck and stored there for your business.
* **When a Cloudflare bot check is on**, the form shows it from Flight Deck's site, and Cloudflare receives the visitor's IP address and browser details. See Cloudflare's [terms](https://www.cloudflare.com/website-terms/) and [privacy policy](https://www.cloudflare.com/privacypolicy/).
* **When you save your booking link**, your site asks Flight Deck whether that booking page exists. **When you edit a page with the block or open the plugin's settings**, your browser asks Flight Deck for the names of your experiences.

Flight Deck's [terms of service](https://flightdeckbooking.com/terms) and [privacy policy](https://flightdeckbooking.com/privacy).

== Installation ==

1. Install and activate the plugin.
2. In Flight Deck, open Setup → Share & embed and copy your booking link.
3. In WordPress, open Settings → Flight Deck, paste the link and save.
4. Edit a page and add the "Flight Deck Booking" block.

== Frequently Asked Questions ==

= Do I need a Flight Deck account? =

Yes. The plugin shows the booking form from your account.

= Can I offer only some experiences on a page? =

Yes. In the block's settings, pick "Only the ones I choose" and tick them. For a shortcode, do the same under Settings → Flight Deck and copy the shortcode it gives you.

= Do I need to edit WordPress when I add an experience? =

Not where you offer "All active experiences", which is the default: new ones appear on their own. Where you chose particular ones, tick the new one to add it.

= How do I change colors, hours or experiences? =

In Flight Deck. Changes show on your site without touching WordPress.

= Can I open booking from my menu? =

Yes. Add a menu item that links to your booking link, then tick "Open booking in a pop-up" under Settings → Flight Deck.

= Why does the editor show a box instead of the form? =

So that nobody makes a real booking while editing. Preview the page to see the form.

== Screenshots ==

1. The booking form in a page: guests pick a tasting, a day and a time without leaving your site.
2. Or a button that opens booking in a pop-up over the page.
3. On a phone, booking fills the screen: choose a tasting, pick a time, confirm.
4. The Flight Deck Booking block. Offer all your experiences on a page, or only the ones you choose.
5. Setup is one step: paste your booking link. Shortcodes are ready to copy for the classic editor and page builders.
6. Bookings arrive in your Flight Deck account, where staff check guests in.

== Changelog ==

= 1.0.1 =
* Clearer choice of what to offer: all active experiences, including ones you add later, or only the ones you choose.
* The shortcode's `winery` option is now `business`. The old name still works.

= 1.0.0 =
* First release.
