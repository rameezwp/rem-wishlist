<?php
/**
 * One property in the cards layout. Copy it to rem/wishlist/wishlist-card.php in your child theme to change it.
 *
 * @var WP_Post $property
 */
defined( 'ABSPATH' ) || exit;

$badge    = wp_strip_all_tags( (string) rem_get_field_value( rem_get_option( 'wl_card_badge', 'property_purpose' ), $property->ID ) );
$location = wp_strip_all_tags( (string) rem_get_field_value( rem_get_option( 'wl_card_location', 'property_city' ), $property->ID ) );
$facts    = $this->get_card_facts( $property->ID );
$agent    = get_the_author_meta( 'display_name', $property->post_author );
$title    = get_the_title( $property );
?>
<li class="rem-wl-card is-selected" data-id="<?php echo esc_attr( $property->ID ); ?>" data-agent="<?php echo esc_attr( $property->post_author ); ?>">
	<div class="rem-wl-photo">
		<?php echo get_the_post_thumbnail( $property->ID, 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
		<?php if ( $badge ) : ?><span class="rem-wl-badge"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
		<label class="rem-wl-pick"><input type="checkbox" class="property-check" checked value="<?php echo esc_attr( $property->ID ); ?>" aria-label="<?php
			/* translators: %s: property title */
			echo esc_attr( sprintf( __( 'Select %s', 'rem-wishlist' ), wp_strip_all_tags( $title ) ) ); ?>"></label>
	</div>
	<div class="rem-wl-body">
		<p class="rem-wl-price"><?php echo wp_kses_post( (string) rem_display_property_price( $property->ID ) ); ?></p>
		<?php if ( $facts ) : ?>
		<p class="rem-wl-facts"><?php foreach ( $facts as $fact ) : ?><span><b><?php echo esc_html( $fact['value'] ); ?></b> <?php echo esc_html( $fact['label'] ); ?></span><?php endforeach; ?></p>
		<?php endif; ?>
		<h3 class="rem-wl-title"><a href="<?php echo esc_url( get_permalink( $property ) ); ?>"><?php echo wp_kses_post( $title ); ?></a></h3>
		<?php if ( $location ) : ?><p class="rem-wl-location"><?php echo esc_html( $location ); ?></p><?php endif; ?>
		<div class="rem-wl-foot">
			<span><?php
				/* translators: %s: agent name */
				echo $agent ? esc_html( sprintf( __( 'Agent: %s', 'rem-wishlist' ), $agent ) ) : ''; ?></span>
			<button type="button" class="rem-wl-remove remove-property-btn" data-id="<?php echo esc_attr( $property->ID ); ?>" aria-label="<?php
				/* translators: %s: property title */
				echo esc_attr( sprintf( __( 'Remove %s', 'rem-wishlist' ), wp_strip_all_tags( $title ) ) ); ?>"><?php esc_html_e( 'Remove', 'rem-wishlist' ); ?></button>
		</div>
	</div>
</li>
