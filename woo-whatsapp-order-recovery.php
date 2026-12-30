<?php
/**
 * Plugin Name:       Woo WhatsApp Order Recovery
 * Description:       Lets shoppers send their cart to the store on WhatsApp instead of abandoning checkout.
 * Version:           1.0.0
 * Author:            Muhammad Ibrahim
 * Author URI:        https://github.com/mibrahim-builds
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woo-whatsapp-order-recovery
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WWOR_OPTION', 'wwor_settings' );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

register_activation_hook( __FILE__, function () {
	if ( false === get_option( WWOR_OPTION ) ) {
		add_option( WWOR_OPTION, wwor_defaults() );
	}
} );

function wwor_defaults() {
	return array(
		'enabled'      => 1,
		'phone'        => '',
		'button_text'  => 'Order on WhatsApp instead',
		'show_on_cart' => 1,
		'show_on_checkout' => 1,
	);
}

function wwor_settings() {
	return wp_parse_args( (array) get_option( WWOR_OPTION, array() ), wwor_defaults() );
}

function wwor_clean_phone( $phone ) {
	return preg_replace( '/[^0-9]/', '', (string) $phone );
}

function wwor_sanitize( $input ) {
	return array(
		'enabled'          => empty( $input['enabled'] ) ? 0 : 1,
		'phone'            => wwor_clean_phone( $input['phone'] ?? '' ),
		'button_text'      => sanitize_text_field( $input['button_text'] ?? 'Order on WhatsApp instead' ),
		'show_on_cart'     => empty( $input['show_on_cart'] ) ? 0 : 1,
		'show_on_checkout' => empty( $input['show_on_checkout'] ) ? 0 : 1,
	);
}

add_action( 'admin_init', function () {
	register_setting( 'wwor_group', WWOR_OPTION, array( 'sanitize_callback' => 'wwor_sanitize' ) );
} );

add_action( 'admin_menu', function () {
	add_submenu_page( 'woocommerce', __( 'WhatsApp Recovery', 'woo-whatsapp-order-recovery' ), __( 'WhatsApp Recovery', 'woo-whatsapp-order-recovery' ), 'manage_woocommerce', 'woo-whatsapp-order-recovery', 'wwor_admin_page' );
} );

function wwor_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$s = wwor_settings();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Woo WhatsApp Order Recovery', 'woo-whatsapp-order-recovery' ); ?></h1>
		<p><?php esc_html_e( 'Many shoppers trust WhatsApp more than card checkout. This adds a button that sends the current cart items and total to your store number. The shopper presses send, so there is no spam and no WhatsApp API cost.', 'woo-whatsapp-order-recovery' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'wwor_group' ); ?>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><?php esc_html_e( 'Enabled', 'woo-whatsapp-order-recovery' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( WWOR_OPTION ); ?>[enabled]" value="1" <?php checked( $s['enabled'] ); ?>> <?php esc_html_e( 'Show button', 'woo-whatsapp-order-recovery' ); ?></label></td></tr>
				<tr><th scope="row"><label for="wwor-phone"><?php esc_html_e( 'Store WhatsApp number', 'woo-whatsapp-order-recovery' ); ?></label></th>
					<td><input id="wwor-phone" type="text" class="regular-text" name="<?php echo esc_attr( WWOR_OPTION ); ?>[phone]" value="<?php echo esc_attr( $s['phone'] ); ?>" placeholder="923001234567">
					<p class="description"><?php esc_html_e( 'Country code plus number, digits only. Example Pakistan: 923001234567.', 'woo-whatsapp-order-recovery' ); ?></p></td></tr>
				<tr><th scope="row"><label for="wwor-text"><?php esc_html_e( 'Button text', 'woo-whatsapp-order-recovery' ); ?></label></th>
					<td><input id="wwor-text" type="text" class="regular-text" name="<?php echo esc_attr( WWOR_OPTION ); ?>[button_text]" value="<?php echo esc_attr( $s['button_text'] ); ?>"></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Show on', 'woo-whatsapp-order-recovery' ); ?></th>
					<td>
						<label><input type="checkbox" name="<?php echo esc_attr( WWOR_OPTION ); ?>[show_on_cart]" value="1" <?php checked( $s['show_on_cart'] ); ?>> <?php esc_html_e( 'Cart page', 'woo-whatsapp-order-recovery' ); ?></label><br>
						<label><input type="checkbox" name="<?php echo esc_attr( WWOR_OPTION ); ?>[show_on_checkout]" value="1" <?php checked( $s['show_on_checkout'] ); ?>> <?php esc_html_e( 'Checkout page', 'woo-whatsapp-order-recovery' ); ?></label>
					</td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Build the WhatsApp message from plain item rows.
 * Kept separate from WooCommerce objects so it is easy to test.
 *
 * @param array  $items Each item: name, qty, line_total.
 * @param string $total Formatted cart total.
 * @param string $store Store name.
 */
function wwor_build_message( $items, $total, $store ) {
	$lines   = array();
	$lines[] = sprintf( 'Assalamualaikum %s, I want to order:', $store );
	foreach ( $items as $item ) {
		$lines[] = sprintf( '- %s x %d = %s', $item['name'], (int) $item['qty'], $item['line_total'] );
	}
	$lines[] = sprintf( 'Total: %s', $total );
	$lines[] = 'Please confirm availability and delivery.';
	return implode( "\n", $lines );
}

function wwor_cart_items() {
	$items = array();
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $items;
	}
	foreach ( WC()->cart->get_cart() as $row ) {
		$product = $row['data'] ?? null;
		if ( ! $product ) {
			continue;
		}
		$items[] = array(
			'name'       => wp_strip_all_tags( $product->get_name() ),
			'qty'        => (int) $row['quantity'],
			'line_total' => wp_strip_all_tags( wc_price( $row['line_total'] ) ),
		);
	}
	return $items;
}

function wwor_button_html() {
	$s     = wwor_settings();
	$phone = wwor_clean_phone( $s['phone'] );
	if ( ! $s['enabled'] || strlen( $phone ) < 10 ) {
		return '';
	}
	$items = wwor_cart_items();
	if ( ! $items ) {
		return '';
	}
	$total   = wp_strip_all_tags( WC()->cart->get_total() );
	$message = wwor_build_message( $items, $total, get_bloginfo( 'name' ) );
	$url     = 'https://wa.me/' . $phone . '?text=' . rawurlencode( $message );
	return sprintf(
		'<p class="wwor-wrap"><a class="button wwor-button" href="%s" target="_blank" rel="noopener noreferrer">%s</a></p>',
		esc_url( $url ),
		esc_html( $s['button_text'] )
	);
}

add_action( 'woocommerce_after_cart_totals', function () {
	if ( wwor_settings()['show_on_cart'] ) {
		echo wwor_button_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in builder.
	}
} );

add_action( 'woocommerce_review_order_after_submit', function () {
	if ( wwor_settings()['show_on_checkout'] ) {
		echo wwor_button_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in builder.
	}
} );

add_shortcode( 'whatsapp_order_button', 'wwor_button_html' );
