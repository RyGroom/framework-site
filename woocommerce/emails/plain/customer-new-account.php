<?php
/**
 * Customer new account email, plain text (Framework's own wording).
 * See ../customer-new-account.php.
 *
 * @package WooCommerce\Templates\Emails\Plain
 * @version 10.9.0
 */

defined( 'ABSPATH' ) || exit;

// Plain text: no HTML escaping (it would print &#039; for apostrophes).
/* translators: %s: customer first name */
echo ( $user_display_name ? sprintf( __( 'Hi %s,', 'framework' ), wp_strip_all_tags( $user_display_name ) ) : __( 'Hi,', 'framework' ) ) . "\n\n";

echo __( 'Thanks for starting your Framework subscription. Along with it we set up a billing account, where you can update your card, see your receipts, change your plan or cancel.', 'framework' ) . "\n\n";

echo __( 'You sign in to billing with this email address. It\'s separate from the Framework app, which you keep using as normal.', 'framework' ) . "\n\n";

if ( $password_generated && $set_password_url ) {
	echo __( 'Choose a password for billing here:', 'framework' ) . "\n\n";
	echo esc_url_raw( $set_password_url ) . "\n\n";
	echo __( 'You only need it when you come back to change your card or plan. If you skip it, "Forgot password" on the sign-in page works any time.', 'framework' ) . "\n\n";
} else {
	echo __( 'Your billing account:', 'framework' ) . "\n\n";
	echo esc_url_raw( wc_get_page_permalink( 'myaccount' ) ) . "\n\n";
}

echo __( 'Questions about your subscription? Just reply to this email.', 'framework' ) . "\n\n";

echo "Framework\n";
