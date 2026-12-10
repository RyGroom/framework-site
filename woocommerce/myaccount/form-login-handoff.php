<?php
/**
 * My Account, signed out, when the app signs customers in here
 * (inc/app-handoff.php). Store admins use wp-login.php.
 *
 * @package Framework
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="c-handoff-login">
	<h2 class="c-handoff-login__title"><?php esc_html_e( 'Billing', 'framework' ); ?></h2>
	<p class="c-handoff-login__text"><?php esc_html_e( 'Your billing account opens from Framework. Sign in there with your usual email and password, and you come straight back here.', 'framework' ); ?></p>
	<p><a class="btn btn-primary" href="<?php echo esc_url( framework_handoff_app_url( framework_handoff_here() ) ); ?>"><?php esc_html_e( 'Continue in Framework', 'framework' ); ?></a></p>
	<p class="c-handoff-login__admin"><a href="<?php echo esc_url( wp_login_url( wc_get_page_permalink( 'myaccount' ) ) ); ?>"><?php esc_html_e( 'Store admin sign-in', 'framework' ); ?></a></p>
</div>
