<?php
/**
 * Wishlist page, cards layout. Copy it to rem/wishlist/wishlist-cards.php in your child theme to change it.
 *
 * @var string $browse_url Page for the button on the empty wishlist.
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="rem-wl wishlist-box" data-layout="cards">
	<div class="rem-loading-img"></div>
	<div class="rem-wl-split" hidden>
		<div>
			<div class="rem-wl-top">
				<label><input type="checkbox" class="rem-wl-all" checked> <?php esc_html_e( 'Select all', 'rem-wishlist' ); ?></label>
				<span class="rem-wl-selected" aria-live="polite"></span>
			</div>
			<ul class="rem-wl-cards"></ul>
		</div>
		<form class="rem-wl-form" id="rem-wl-form">
			<input type="hidden" name="action" value="rem_wishlist_properties_inquiry">
			<h2><?php echo esc_html( rem_get_option( 'wl_inquiry_heading', __( 'Ask about these properties', 'rem-wishlist' ) ) ); ?></h2>
			<p class="rem-wl-agents"></p>
			<div><label for="rem-wl-name"><?php esc_html_e( 'Name', 'rem-wishlist' ); ?></label><input type="text" id="rem-wl-name" name="client_name" autocomplete="name" required></div>
			<div><label for="rem-wl-email"><?php esc_html_e( 'Email', 'rem-wishlist' ); ?></label><input type="email" id="rem-wl-email" name="client_email" autocomplete="email" required></div>
			<div><label for="rem-wl-phone"><?php esc_html_e( 'Phone (optional)', 'rem-wishlist' ); ?></label><input type="tel" id="rem-wl-phone" name="client_phone" autocomplete="tel"></div>
			<div><label for="rem-wl-message"><?php esc_html_e( 'Message', 'rem-wishlist' ); ?></label><textarea id="rem-wl-message" name="message" rows="4" required></textarea></div>
			<button type="submit" class="rem-wl-btn rem-wl-send"></button>
			<p class="rem-wl-result" role="status"></p>
		</form>
	</div>
	<div class="rem-wl-empty" hidden>
		<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 20.5S3.5 15.6 3.5 9.4A4.6 4.6 0 0 1 12 7a4.6 4.6 0 0 1 8.5 2.4c0 6.2-8.5 11.1-8.5 11.1z"/></svg>
		<h2><?php esc_html_e( 'No favorites yet', 'rem-wishlist' ); ?></h2>
		<p><?php esc_html_e( 'Select the heart on any property to save it here. You can then ask about several properties in one message.', 'rem-wishlist' ); ?></p>
		<?php if ( $browse_url ) : ?>
		<a class="rem-wl-btn" href="<?php echo esc_url( $browse_url ); ?>"><?php esc_html_e( 'Browse properties', 'rem-wishlist' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="rem-wl-mobile" hidden><span></span><a class="rem-wl-btn" href="#rem-wl-form"><?php esc_html_e( 'Ask about these', 'rem-wishlist' ); ?></a></div>
</div>
