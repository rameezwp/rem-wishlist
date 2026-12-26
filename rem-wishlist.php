<?php 
/*
 * Plugin Name: REM - Wishlist
 * Plugin URI: https://wp-rem.com/addons/rem-wish-list/
 * Description: Add properties into wishlist and then bulk contact.
 * Version: 2.4
 * Author: WebCodingPlace
 * Author URI: https://webcodingplace.com/
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: rem-wishlist
 * Domain Path: /languages
*/
if( ! defined('ABSPATH' ) ){
	exit;
}

define( 'REM_WISHLIST_PATH', untrailingslashit(plugin_dir_path( __FILE__ )) );
define( 'REM_WISHLIST_VERSION', '2.4' );
define( 'REM_WISHLIST_URL', untrailingslashit(plugin_dir_url( __FILE__ )) );


class REM_WISHLIST {

	function __construct(){

		// adding wishlist button
        add_action( 'rem_single_property_page_slider', array($this, 'maybe_add_wishlist_button_in_single_property' ), 10, 1 );
        // contribute the wishlist button to the core property actions renderer
        add_filter( 'rem_property_action_buttons', array($this, 'add_wishlist_action_button'), 10, 3 );
        add_filter( 'rem_admin_settings_fields', array($this, 'wishlist_settings_menu') );
        // addning menu
        add_action( 'admin_menu', array( $this, 'menu_pages' ) );
        add_action( 'admin_enqueue_scripts', array($this, 'admin_scripts' ) );

		// shortcode for wishlist
		add_shortcode( 'rem_wishlist', array( $this, 'rem_wishlist') );

		// ajax calbackes
		add_action( 'wp_ajax_rem_get_wishlist_properties', array( $this, 'get_wishlist_properties' ) );
		add_action( 'wp_ajax_nopriv_rem_get_wishlist_properties', array( $this, 'get_wishlist_properties' ) );
		add_action( 'wp_ajax_rem_wishlist_properties_inquiry', array( $this, 'send_email_about_wishlist_properties' ) );
		add_action( 'wp_ajax_nopriv_rem_wishlist_properties_inquiry', array( $this, 'send_email_about_wishlist_properties' ) );
		add_action('wp_ajax_is_user_logged_in', array( $this, 'rem_ajax_check_user_logged_in') );
		add_action('wp_ajax_nopriv_is_user_logged_in', array( $this, 'rem_ajax_check_user_logged_in') );
		add_action('wp_ajax_wishlist_in_user_profile', array( $this, 'rem_adding_wishlist_property_in_profile') );
		
		// add scripts for plugin
		add_action( 'wp_enqueue_scripts', array( $this, 'load_frontend_scripts' ) );
		add_shortcode('rem_wishlist_button', array($this, 'add_wishlist_button_in_single_property' ) );
		add_shortcode('rem_wishlist_count', array($this, 'wishlist_count' ) );
	}

	/**
	 * Auto-injected button under the single-property gallery.
	 *
	 * Only fires for the default gallery placement. Templates that render their
	 * own actions (e.g. via rem_property_actions) can suppress it cleanly with
	 * the rem_wishlist_show_auto_single_button filter instead of unhooking.
	 */
	function maybe_add_wishlist_button_in_single_property( $property_id ) {
		if ( ! apply_filters( 'rem_wishlist_show_auto_single_button', true, $property_id ) ) {
			return;
		}
		$this->add_wishlist_button_in_single_property( $property_id );
	}

	function add_wishlist_button_in_single_property(  $property_id ) {

		if ($property_id == '') {
			global $post;
			if ( ! $post ) {
				return;
			}
			$property_id = $post->ID;
		}

		echo '<p class="text-right" style="margin-top: 5px;">';
		echo '<a href="#" title="'.rem_get_option('wl_added_tooltip', 'Add to wishlist').'" style="color: #777;" class="rem-wishlist-btn" data-id="'.$property_id.'" ><i class="far fa-heart"></i> '.rem_get_option('wl_added_tooltip', 'Add to wishlist');
		echo '</a>';
		echo '</p>';
	}

	/**
	 * Contribute the wishlist button to the core property actions renderer.
	 *
	 * @param array $buttons     Existing buttons keyed by name.
	 * @param int   $property_id Property post ID.
	 * @param array $args        Renderer args (context, etc.).
	 * @return array
	 */
	function add_wishlist_action_button( $buttons, $property_id, $args ) {
		$title = rem_get_option( 'wl_added_tooltip', __( 'Add to wishlist', 'real-estate-manager' ) );

		// Honour the renderer's label preference. When labels are off we render
		// an icon-only button and flag it so the wishlist JS doesn't append the
		// tooltip text on single property pages (data-wl-icon-only).
		$show_labels = ! empty( $args['labels'] );
		$label       = $show_labels ? ' <span class="rem-action-label">' . esc_html( $title ) . '</span>' : '';
		$icon_only   = $show_labels ? '' : ' data-wl-icon-only="1"';

		$buttons['wishlist'] = '<a href="#" class="rem-action-btn rem-wishlist-btn" title="' . esc_attr( $title ) . '" data-id="' . esc_attr( $property_id ) . '"' . $icon_only . '><i class="far fa-heart"></i>' . $label . '</a>';
		return $buttons;
	}

	function menu_pages(){
		add_submenu_page( 'edit.php?post_type=rem_property', 'Agents Wishlist', __( 'Agents Wishlist', 'real-estate-manager' ), 'manage_options', 'rem_wishlisted_property', array($this, 'render_wishlisting_page') );
	}

	function render_wishlisting_page(){
		include_once REM_WISHLIST_PATH. '/templates/wishlist-menu-page.php';
	}

    function admin_scripts($check){
    	
    	if ($check == 'rem_property_page_rem_wishlisted_property') {
    		wp_enqueue_style( 'rem-bootstrap', REM_URL . '/assets/admin/css/bootstrap.min.css' );
    		wp_enqueue_style( 'font-awesome-rem', REM_URL . '/assets/front/css/font-awesome.min.css' );
    	}
    }
	function rem_wishlist( $attrs = array() ) {

		$attrs = shortcode_atts( array(
			'layout'     => rem_get_option( 'wl_layout', 'table' ),
			'browse_url' => rem_get_option( 'wl_browse_url', '' ),
		), $attrs, 'rem_wishlist' );
		$layout = 'cards' === $attrs['layout'] ? 'cards' : 'table';
		$browse_url = $attrs['browse_url'];

		$fields = rem_get_option('wl_fields', 'thumbnail,property_title,property_type,property_status');
		$fields = array_map( 'trim', explode(",", $fields) );
		
        wp_enqueue_style( 'font-awesome-rem', REM_URL . '/assets/front/css/font-awesome.min.css' );
        if ( 'table' === $layout ) {
        	wp_enqueue_style( 'rem-bs', REM_URL . '/assets/admin/css/bootstrap.min.css' );
        }
		ob_start();
		include $this->locate_template( 'cards' === $layout ? 'wishlist-cards.php' : 'wishlist.php' );
		return ob_get_clean();
	}

	/**
	 * Templates can be copied to rem/wishlist/ in the child theme.
	 *
	 * @since 2.4
	 */
	function locate_template( $file ) {
		$in_theme = get_stylesheet_directory() . '/rem/wishlist/' . $file;
		return file_exists( $in_theme ) ? $in_theme : REM_WISHLIST_PATH . '/templates/' . $file;
	}

	/**
	 * Heart with the number of saved properties, for the header or a menu.
	 *
	 * @since 2.4
	 */
	function wishlist_count( $attrs = array() ) {
		$attrs = shortcode_atts( array(
			'label' => __( 'Favorites', 'rem-wishlist' ),
			'url'   => rem_get_option( 'wl_page_url', '' ),
			'icon'  => 'yes',
		), $attrs, 'rem_wishlist_count' );
		$count = count( $this->get_saved_ids() );
		$tag   = $attrs['url'] ? 'a' : 'span';
		$html  = '<' . $tag . ( $attrs['url'] ? ' href="' . esc_url( $attrs['url'] ) . '"' : '' ) . ' class="rem-wl-count">';
		if ( 'yes' === $attrs['icon'] ) {
			$html .= '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20.5S3.5 15.6 3.5 9.4A4.6 4.6 0 0 1 12 7a4.6 4.6 0 0 1 8.5 2.4c0 6.2-8.5 11.1-8.5 11.1z"/></svg>';
		}
		if ( '' !== $attrs['label'] ) {
			$html .= '<span class="rem-wl-count-label">' . esc_html( $attrs['label'] ) . '</span>';
		}
		return $html . '<b class="rem-wl-count-number"' . ( $count ? '' : ' hidden' ) . '>' . (int) $count . '</b></' . $tag . '>';
	}

	/** Property IDs from a request or from user meta, without empty and repeated values. */
	function clean_ids( $ids ) {
		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
		return array_slice( $ids, 0, 299 );
	}

	/** Properties saved in the profile of the logged in user. */
	function get_saved_ids() {
		return is_user_logged_in() ? $this->clean_ids( get_user_meta( get_current_user_id(), 'rem_wishlist_properties', true ) ) : array();
	}

	function load_frontend_scripts() {

		$popup = 'popup' === rem_get_option( 'wl_notice', 'small' );
		wp_enqueue_script( 'rem-sweet-alerts', REM_URL . '/assets/admin/js/sweetalert.min.js' , array('jquery'));
		wp_enqueue_style( 'rem-wishlist-css', REM_WISHLIST_URL . '/css/styles.css', array(), REM_WISHLIST_VERSION );
		$main = sanitize_hex_color( rem_get_option( 'rem_main_color', '#1FB7A6' ) );
		$main = $main ? $main : '#1FB7A6';
		wp_add_inline_style( 'rem-wishlist-css', ':root{--rem-wl-main:' . $main . ';--rem-wl-on-main:' . $this->readable_on( $main ) . '}' );
		wp_enqueue_script( 'rem-store2-script', REM_WISHLIST_URL . '/js/store2.js' , array('jquery') );
		wp_enqueue_script( 'rem-scripts', REM_WISHLIST_URL . '/js/scripts.js' , array('jquery', 'rem-store2-script'), REM_WISHLIST_VERSION );
		$localize_vars = array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'logged_in' => is_user_logged_in() ? 'yes' : '',
            'nonce' => is_user_logged_in() ? wp_create_nonce( 'rem-wishlist' ) : '',
            'saved_ids' => $this->get_saved_ids(),
            'notice' => $popup ? 'popup' : 'small',
            'browse' => __( 'Browse properties', 'rem-wishlist' ),
            'undo' => __( 'Undo', 'rem-wishlist' ),
            'empty_list_msg' => __('Your wishlist is empty.', "rem-wishlist"),
            'already_exist' => __('Your wishlist is empty.', "rem-wishlist"),
            'already_exist_title' => __("Already Added", "rem-wishlist"),
            'already_exist_text' => __("Property already added.", "rem-wishlist"),
            'removed_property_title' => rem_get_option( 'wl_removing_heading', "Removed" ),
            'removed_property_text' => rem_get_option( 'wl_removing_description', "Property removed from wishlist."),
            'add_property_title' => rem_get_option( 'wl_added_heading', 'Added'),
            'add_property_text' => rem_get_option('wl_added_description', 'Property added into wishlist.'),
            'icon_title_attr_remove' => rem_get_option('wl_removing_tooltip', 'Remove from wishlist.'),
            'icon_title_attr_added' => rem_get_option('wl_added_tooltip', 'Add to wishlist.'),
            'form_property_empty_title' => rem_get_option('wl_empty_heading', "Empty"),
            'form_property_empty_text' => rem_get_option( 'wl_empty_description', 'Please select properties to contact'),
            /* translators: 1: selected, 2: all */
            'selected' => __( '%1$d of %2$d selected', 'rem-wishlist' ),
            'ask_one' => __( 'Ask about 1 property', 'rem-wishlist' ),
            /* translators: %d: number of properties */
            'ask_many' => __( 'Ask about %d properties', 'rem-wishlist' ),
            'ask_none' => __( 'Select a property first', 'rem-wishlist' ),
            'agents_one' => __( 'Your message goes to 1 agent, with a link to each property you selected.', 'rem-wishlist' ),
            /* translators: %d: number of agents */
            'agents_many' => __( 'Your message goes to %d agents, with a link to each property you selected.', 'rem-wishlist' ),
            'agents_none' => __( 'Select at least one property to send a message.', 'rem-wishlist' ),
            'sending' => __( 'Sending...', 'rem-wishlist' ),
            'sent' => __( 'Your message was sent.', 'rem-wishlist' ),
            'send_failed' => __( 'Your message was not sent. Please try again.', 'rem-wishlist' ),
            /* translators: %s: property titles */
            'send_partly' => __( 'Your message was not sent for: %s. Please try again.', 'rem-wishlist' ),
        );
        wp_localize_script( 'rem-scripts', 'rem_wishlist_var', $localize_vars );
		
	}

	/** Black or white text, whichever is easier to read on this color. */
	function readable_on( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$light = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
			$c = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$light += $weight * ( $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 ) );
		}
		return $light > 0.25 ? '#1a1f1e' : '#ffffff';
	}

	/** Key facts for the wishlist card, such as 3 beds. */
	function get_card_facts( $property_id ) {
		$facts  = array();
		$fields = array_filter( array_map( 'trim', explode( ',', rem_get_option( 'wl_card_facts', 'property_bedrooms,property_bathrooms,property_area' ) ) ) );
		foreach ( $fields as $key ) {
			$value = wp_strip_all_tags( (string) rem_get_field_value( $key, $property_id ) );
			if ( '' === $value || '0' === $value ) {
				continue;
			}
			if ( 'property_bedrooms' === $key ) {
				$label = _n( 'bed', 'beds', (int) $value, 'rem-wishlist' );
			} elseif ( 'property_bathrooms' === $key ) {
				$label = 1.0 === (float) $value ? __( 'bath', 'rem-wishlist' ) : __( 'baths', 'rem-wishlist' );
			} elseif ( preg_match( '/(_|\b)area(_|\b)/', $key ) ) {
				// REM adds the unit after the number.
				$parts = explode( ' ', $value, 2 );
				$value = is_numeric( $parts[0] ) ? number_format_i18n( (float) $parts[0] ) : $parts[0];
				$label = isset( $parts[1] ) ? $parts[1] : '';
			} else {
				$label = rem_get_field_label( $key );
			}
			$facts[ $key ] = array( 'value' => $value, 'label' => $label );
		}
		return apply_filters( 'rem_wishlist_card_facts', $facts, $property_id );
	}

	function get_wishlist_properties() {
		$from_request = isset( $_REQUEST['property_ids'] );
		$prop_ids = $from_request ? $this->clean_ids( $_REQUEST['property_ids'] ) : $this->get_saved_ids();
		$layout = isset( $_REQUEST['layout'] ) && 'cards' === $_REQUEST['layout'] ? 'cards' : 'table';
		$html = '';
		$found = array();

		if ( $prop_ids ) {
			
			$fields = rem_get_option('wl_fields', 'thumbnail,property_title,property_type,property_status');
			$fields = array_map( 'trim', explode(",", $fields) );

			$args = array(
				'post_type' => 'rem_property',
				'post_status' => 'publish',
				'posts_per_page' => 299,
			    'post__in' => $prop_ids,
			    'orderby' => 'post__in',
			);

			$posts = get_posts($args);
			$template = $this->locate_template( 'cards' === $layout ? 'wishlist-card.php' : 'wishlist-single-row.php' );

			foreach ($posts as $property) {
				$found[] = $property->ID;
				ob_start();
				include $template;
				$html .= ob_get_clean();
			}
		}

		$resp = array("ids" => $found, "html"=>$html );
		wp_send_json( $resp );
	}

	function send_email_about_wishlist_properties(){

		$client_name = isset( $_POST['client_name'] ) ? sanitize_text_field( wp_unslash( $_POST['client_name'] ) ) : '';
		$client_phone = isset( $_POST['client_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['client_phone'] ) ) : '';
		$client_email = isset( $_POST['client_email'] ) ? sanitize_email( wp_unslash( $_POST['client_email'] ) ) : '';
		$client_message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		// These characters could change the sender address.
		$client_name = trim( str_replace( array( '<', '>', '"', ',', ';' ), ' ', $client_name ) );
			
		$ids = isset( $_POST['ids'] ) ? explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) : array();
		$wishlist_properties = array_slice( $this->clean_ids( $ids ), 0, 50 );
		$resp = array();
		if ( '' === $client_name || ! is_email( $client_email ) || '' === $client_message ) {
			wp_send_json( $resp );
		}

		// Without a template in the settings, the agent gets every detail.
		$default_message = "%message%\n\n" . __( 'Property', 'rem-wishlist' ) . ': <a href="%property_link%">%property_title%</a>' . "\n"
			. __( 'Name', 'rem-wishlist' ) . ": %name%\n" . __( 'Email', 'rem-wishlist' ) . ": %email%\n" . __( 'Phone', 'rem-wishlist' ) . ': %phone%';

		foreach ($wishlist_properties as $property_id) {
			// Only published properties, so the form cannot write to the author of any other content.
			if ( 'rem_property' !== get_post_type( $property_id ) || 'publish' !== get_post_status( $property_id ) ) {
				continue;
			}

			$message = rem_get_option( 'wl_email_mkp', $default_message );
			$message = nl2br(stripcslashes($message));
			$property_title = get_the_title( $property_id );

			$message = strtr( $message, array(
				'%property_link%'  => esc_url( get_permalink( $property_id ) ),
				'%property_title%' => $property_title,
				'%phone%'          => esc_html( $client_phone ),
				'%name%'           => esc_html( $client_name ),
				'%email%'          => esc_html( $client_email ),
				'%message%'        => nl2br( esc_html( $client_message ) ),
			) );

			$mail_status = $this->send_email_agent( $property_id, $client_name, $client_email, $message );
			
			$resp[$property_id] = array(
				'status' => $mail_status,
				'title'  => html_entity_decode( $property_title, ENT_QUOTES, 'UTF-8' ),
				/* translators: 1: property title, 2: Sent or Fail */
				'msg'	=> sprintf( __( 'Email for %1$s %2$s', 'rem-wishlist' ), esc_html( wp_strip_all_tags( $property_title ) ), $mail_status ),
			);
			
		}
		wp_send_json($resp);
	}

	function send_email_agent( $property_id, $client_name, $client_email, $message ){

		$property = get_post($property_id);
		$agent_id = $property->post_author;
        $agent_info = get_userdata($agent_id);
        if ( ! $agent_info ) {
        	return 'Fail';
        }
        $agent_email = $agent_info->user_email;

        $headers = array();
        $headers[] = "From: {$client_name} <{$client_email}>";
        $headers[] = "Content-Type: text/html";
        $headers[] = "MIME-Version: 1.0\r\n";

        $subject = rem_get_option('wl_email_sbj', 'Inquiry from %name%');

		$subject = str_replace("%name%", $client_name, $subject);
		$subject = str_replace("%email%", $client_email, $subject);

		$subject = apply_filters('rem_wl_email_subject', $subject);
		$message = apply_filters('rem_wl_email_message', $message);
		$headers = apply_filters('rem_wl_email_headers', $headers);
        
        if (wp_mail( $agent_email, $subject, $message, $headers )) {
            $resp = 'Sent';
        } else {
            $resp = 'Fail';
        }

        return $resp;
    }

    function rem_ajax_check_user_logged_in() {
	    echo is_user_logged_in()?  true: false;
	    die();
	}

	function rem_adding_wishlist_property_in_profile(){
		check_ajax_referer( 'rem-wishlist', 'nonce' );
		$property_ids = isset( $_POST['property_ids'] ) ? $this->clean_ids( $_POST['property_ids'] ) : array();
		update_user_meta( get_current_user_id(), "rem_wishlist_properties", $property_ids );
		wp_send_json_success();
	}
	function wishlist_settings_menu($settings){
	    $settings[] = array(
	        'panel_title'   =>  __( 'Wishlist', 'real-estate-manager' ),
	        'panel_name'   =>  'wishlist',
	        'icon'   		=>  '<span class="glyphicon glyphicon-heart"></span>',
	        'fields'        => $this->get_wishlist_fields(),
	    );

		return $settings;
	}
	function get_wishlist_fields(){
		$fields = array(

	            array(
	                'type' => 'select',
	                'name' => 'wl_layout',
	                'title' => __( 'Wishlist Page Layout', 'rem-wishlist' ),
	                'options' => array(
	                    'table' => __( 'Table', 'rem-wishlist' ),
	                    'cards' => __( 'Property Cards', 'rem-wishlist' ),
	                ),
	                'default' => 'table',
	                'help' => __( 'Cards show a large photo, the price and key facts. You can also use', 'rem-wishlist' ).' <code>[rem_wishlist layout="cards"]</code>',
	            ),

	            array(
	                'type' => 'select',
	                'name' => 'wl_notice',
	                'title' => __( 'Message After Adding or Removing', 'rem-wishlist' ),
	                'options' => array(
	                    'small' => __( 'Small message with Undo', 'rem-wishlist' ),
	                    'popup' => __( 'Popup', 'rem-wishlist' ),
	                ),
	                'default' => 'small',
	                'help' => __( 'The small message does not cover the page.', 'rem-wishlist' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_page_url',
	                'title' => __( 'Wishlist Page URL', 'rem-wishlist' ),
	                'help' => __( 'Link of the shortcode that shows a heart with the number of saved properties.', 'rem-wishlist' ).' <code>[rem_wishlist_count]</code>',
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_browse_url',
	                'title' => __( 'Browse Properties URL', 'rem-wishlist' ),
	                'help' => __( 'Shows a Browse properties button when the wishlist is empty.', 'rem-wishlist' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_card_badge',
	                'title' => __( 'Card Badge Field', 'rem-wishlist' ),
	                'default' => 'property_purpose',
	                'help' => __( 'Name of the field on the photo of a card.', 'rem-wishlist' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_card_facts',
	                'title' => __( 'Card Facts Fields', 'rem-wishlist' ),
	                'default' => 'property_bedrooms,property_bathrooms,property_area',
	                'help' => __( 'Comma separated list of field names below the price of a card.', 'rem-wishlist' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_card_location',
	                'title' => __( 'Card Location Field', 'rem-wishlist' ),
	                'default' => 'property_city',
	                'help' => __( 'Name of the field below the title of a card.', 'rem-wishlist' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_added_tooltip',
	                'title' => __( 'Add to Wishlist Button Title', 'real-estate-manager' ),
	                'help' => __( 'Provide button title text. Default value is "Add to wishlist"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_removing_tooltip',
	                'title' => __( 'Remove from wishlist button', 'real-estate-manager' ),
	                'help' => __( 'Provide button title text. Default value is "Remove from wishlist"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_added_heading',
	                'title' => __( 'Added Heading', 'real-estate-manager' ),
	                'help' => __( 'Provide heading text. Default  value is "Added".', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_added_description',
	                'title' => __( 'Added Description', 'real-estate-manager' ),
	                'help' => __( 'Provide Description text.Default value is "Property added into wishlist"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_removing_heading',
	                'title' => __( 'Remove Heading', 'real-estate-manager' ),
	                'help' => __( 'Provide heading text. Default value is "Removed"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_removing_description',
	                'title' => __( 'Remove Description', 'real-estate-manager' ),
	                'help' => __( 'Provide Description text. Default value is "Property removed from wishlist"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_inquiry_heading',
	                'title' => __( 'Inquiry from heading', 'real-estate-manager' ),
	                'help' => __( 'Provide from heading text. Default value is "Contact Agents"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_empty_heading',
	                'title' => __( 'Alert Title', 'real-estate-manager' ),
	                'help' => __( 'Provide alert title when no property is selected. Default value is "Empty"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_empty_description',
	                'title' => __( 'Alert Description', 'real-estate-manager' ),
	                'help' => __( 'Provide alert description text when no property is selected. Default value is "Please select properties to contact"', 'real-estate-manager' ),
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_fields',
	                'title' => __( 'Fields in Wishlist Page', 'real-estate-manager' ),
	                'help' => __( 'Provide comma separated list of field names to display those fields in the wishlist table', 'real-estate-manager' ),
	                'default'	=> 'thumbnail,property_title,property_type,property_status'
	            ),

	            array(
	                'type' => 'text',
	                'name' => 'wl_email_sbj',
	                'title' => __( 'Email Subject', 'real-estate-manager' ),
	                'help' => __( 'Provide subject for the contact email. You can use these shortcodes', 'real-estate-manager' ).'<code>%name%</code>,<code>%email%</code>',
	            ),

	            array(
	                'type' => 'textarea',
	                'name' => 'wl_email_mkp',
	                'title' => __( 'Email Content Markup', 'real-estate-manager' ),
	                'help' => __( 'Provide email markup. You can use these shortcodes.', 'real-estate-manager' ).' <code>%name%</code>, <code>%email%</code>, <code>%phone%</code>, <code>%message%</code>, <code>%property_title%</code>, <code>%property_link%</code>',
	            ),

	    );
		$fields = apply_filters( 'rem_wishlist_settings_field', $fields );
		return $fields;
	}
}
add_action('plugins_loaded', 'rem_wishlist_start');
function rem_wishlist_start() {
	if (defined('REM_PATH')) {
		require_once REM_PATH.'/inc/update/wp-package-updater/class-wp-package-updater.php';
		$wishlist_updater = new WP_Package_Updater(
			'https://kb.webcodingplace.com/',
			wp_normalize_path( __FILE__ ),
			wp_normalize_path( plugin_dir_path( __FILE__ ) )
		);
	}
	load_plugin_textdomain( 'rem-wishlist', FALSE, basename( dirname( __FILE__ ) ) . '/languages/' );
	return new REM_WISHLIST();
}
