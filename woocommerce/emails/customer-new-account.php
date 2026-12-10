<?php
/**
 * Customer new account email (Framework's own wording).
 *
 * Sent when checkout makes the store account that holds a company's
 * subscription. WooCommerce's stock wording is one of the most copied
 * "your account has been created" emails around, which Gmail files as spam,
 * so this says plainly what the account is for (billing, not the app) and
 * leads with words, not a bare link.
 *
 * Based on WooCommerce templates/emails/customer-new-account.php.
 *
 * @package WooCommerce\Templates\Emails
 * @version 10.9.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

$framework_account_url = wc_get_page_permalink( 'myaccount' );
?>

<p><?php echo $user_display_name ? sprintf( esc_html__( 'Hi %s,', 'framework' ), esc_html( $user_display_name ) ) : esc_html__( 'Hi,', 'framework' ); ?></p>

<p><?php esc_html_e( 'Thanks for starting your Framework subscription. Along with it we set up a billing account, where you can update your card, see your receipts, change your plan or cancel.', 'framework' ); ?></p>

<p><?php esc_html_e( 'You sign in to billing with this email address. It\'s separate from the Framework app, which you keep using as normal.', 'framework' ); ?></p>

<?php if ( $password_generated && $set_password_url ) : ?>
	<p><a href="<?php echo esc_url( $set_password_url ); ?>"><strong><?php esc_html_e( 'Choose a password for billing', 'framework' ); ?></strong></a></p>
	<p><?php esc_html_e( 'You only need it when you come back to change your card or plan. If you skip it, "Forgot password" on the sign-in page works any time.', 'framework' ); ?></p>
<?php else : ?>
	<p><a href="<?php echo esc_url( $framework_account_url ); ?>"><strong><?php esc_html_e( 'Go to your billing account', 'framework' ); ?></strong></a></p>
<?php endif; ?>

<p><?php esc_html_e( 'Questions about your subscription? Just reply to this email.', 'framework' ); ?></p>

<?php
// No "additional content" from the email settings: this email's wording is all here.
do_action( 'woocommerce_email_footer', $email );
