=== REM - Wishlist ===
Contributors: Rameez_Iqbal
Donate link: https://www.paypal.me/webcodingplace
Tags: real estate, property, listings,  wp property, realty, real estate manager, properties, listing, wpml, property management system, wordpress real estate, real estate CMS, wp real estate, wp agent, German, Spanish, Russian, Arabic, Czech, Persian, Greek, Danish
Requires at least: 3.5
Tested up to: 7.2
Stable tag: 2.4
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Add listings into wishlist and bulk contact

== Description ==

Add listings into wishlist and bulk contact

== Changelog ==

= 2.4 – 26 December 26 =
- Feature Added: Property cards layout for the wishlist page, with photo, price, key facts and agent. The table stays the default. Change it in Settings > Wishlist or with [rem_wishlist layout="cards"]
- Feature Added: Small message with Undo after adding or removing a property. The popup is still available in Settings > Wishlist
- Feature Added: Shortcode [rem_wishlist_count] with a heart and the number of saved properties
- Feature Added: Select all properties. All properties are now selected when the page opens
- Feature Added: Friendly empty page with a button to browse properties, in the cards layout
- Feature Added: Templates can be changed in the child theme, in the folder rem/wishlist
- Enhancement: Logged in users see their saved hearts on every device
- Enhancement: Hearts are also marked in search results that load without a page refresh
- Enhancement: Labels, keyboard support and one clear result message in the cards layout
- Enhancement: Colors follow the main color in the Real Estate Manager settings
- Enhancement: One request less on every page
- POT updated
- Bug Fixed: The inquiry email had no property link and no contact details when the email markup setting was empty
- Bug Fixed: Placeholders with more than one word were cut
- Bug Fixed: Hearts did not work when the wishlist had properties saved as text and numbers
- Bug Fixed: Hearts on property cards were too small on single property pages
- Bug Fixed: Buttons keep their color on hover in themes such as Hello Elementor
- Bug Fixed: The table stayed on screen when all saved properties were deleted from the site
- Security: The inquiry form only writes to agents of published properties, and saving the wishlist to a profile is checked
- Developers: Filter rem_wishlist_card_facts

= 2.3 – 29 June 26 =
- Feature Added: Wishlist button design enhancements

= 2.2 – 8 April 25 =
- Bug Fixed: When multiple properties are selected, email takes title from the first property

= 2.1 – 25 March 25 =
- Feature Added: Customize fields on the wishlist page
- Feature Added: Customize email subject and markup
- Feature Added: Use dynamic tags for sender name, email, phone
- Feature Added: Use dynamic tags for property title and link
- Filter Hook Added: rem_wl_email_subject
- Filter Hook Added: rem_wl_email_message
- Filter Hook Added: rem_wl_email_headers
- POT updated

= 2.0 – 15 May 23 =
- Feature Added: Shortcode to display wishlist button [rem_wishlist_button]
- Bug Fixed: wishlist button not appearing
- POT updated

= 1.9 – 14 October 20 =
- Feature Added: Auto Updates Enabled
- Notice: API files removed
- Some other small fixed and enhancements
- POT updated

= 1.8 =

* Design Wishlist button on the single property page
* Bug fixed - Add closing p tag

= 1.7 =

* Wishlist button issue fixed
* New phone field Added to form
* loaded  design change

= 1.6 =

* Bug fixed - Design wishlist form checkbox

= 1.5 =

* Bug fixed - When user login all properties add to wishlist automatically

= 1.4 =

* Auto-update feature added
* Settings added for plugin labels
* Bug fixed

= 1.3 =

* Feature Added: Compatible with REM 10.7.0
* Feature Added: Admins can check the bookmarked listings of logged in users

= 1.2 =

* Bug Fixed: Translations not working
* Translation Added: Spanish (es_ES) added

= 1.1 =

* Bug Fixes and translation files added

= 1.0 =

* Initial Release