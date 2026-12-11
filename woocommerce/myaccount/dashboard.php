<?php
/**
 * My Account > Overview: the plan, what's next, and the way back to the app.
 * Replaces WooCommerce's "Hello … (not …? Log out)" page. The subscription
 * picked is framework_account_subscription() (inc/woocommerce-account.php).
 *
 * @package framework
 */

defined( 'ABSPATH' ) || exit;

$subscription = framework_account_subscription();
$first_name   = trim( (string) wp_get_current_user()->first_name );
?>
<div class="c-account-overview">
    <p class="c-account-hello">
        <?php
        echo esc_html( $first_name !== ''
            /* translators: %s: first name */
            ? sprintf( __( 'Hi %s. Your billing for Framework lives here.', 'framework' ), $first_name )
            : __( 'Your billing for Framework lives here.', 'framework' ) );
        ?>
    </p>

    <?php if ( $subscription ) :
        $plan   = '';
        $extras = 0;
        foreach ( $subscription->get_items() as $item ) {
            $product = $item->get_product();
            $sku     = $product ? $product->get_sku() : '';
            if ( $sku === 'framework-extra-login' ) {
                $extras += (int) $item->get_quantity();
            } elseif ( $plan === '' ) {
                $plan = $item->get_name();
            }
        }
        $status = $subscription->get_status();
        $next   = $subscription->get_time( 'next_payment', 'site' );
        $end    = $subscription->get_time( 'end', 'site' );
        $card   = preg_replace( '/^Via\s+/i', '', wp_strip_all_tags( (string) $subscription->get_payment_method_to_display( 'customer' ) ) );
        $status_text = [
            'active'         => __( 'Active', 'framework' ),
            /* translators: %s: date */
            'pending-cancel' => $end ? sprintf( __( 'Cancelled, ends %s', 'framework' ), date_i18n( 'M j, Y', $end ) ) : __( 'Cancelled', 'framework' ),
            'on-hold'        => __( 'On hold', 'framework' ),
            'pending'        => __( 'Waiting for payment', 'framework' ),
            'cancelled'      => __( 'Cancelled', 'framework' ),
            'expired'        => __( 'Ended', 'framework' ),
        ][ $status ] ?? wcs_get_subscription_status_name( $status );
        $is_live = in_array( $status, [ 'active', 'pending-cancel', 'on-hold' ], true );
        ?>
        <section class="c-account-card" aria-labelledby="c-account-plan">
            <div class="c-account-card__head">
                <h2 class="c-account-card__title" id="c-account-plan">
                    <?php
                    /* translators: %s: plan name, e.g. Crew */
                    echo esc_html( sprintf( __( '%s plan', 'framework' ), $plan !== '' ? $plan : __( 'Framework', 'framework' ) ) );
                    ?>
                </h2>
                <span class="c-account-status is-<?php echo esc_attr( $status ); ?>"><span class="sq" aria-hidden="true"></span><?php echo esc_html( $status_text ); ?></span>
            </div>
            <dl class="c-account-facts">
                <?php if ( $extras > 0 ) : ?>
                    <div><dt><?php esc_html_e( 'Extra logins', 'framework' ); ?></dt><dd><?php echo esc_html( number_format_i18n( $extras ) ); ?></dd></div>
                <?php endif; ?>
                <?php if ( $status === 'active' && $next ) : ?>
                    <div>
                        <dt><?php esc_html_e( 'Next payment', 'framework' ); ?></dt>
                        <dd>
                            <?php
                            $amount = (float) $subscription->get_total();
                            echo esc_html( date_i18n( 'M j, Y', $next ) . ' · ' . ( $amount > 0 ? html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ) ) : __( 'Free', 'framework' ) ) );
                            ?>
                        </dd>
                    </div>
                <?php endif; ?>
                <?php if ( $card !== '' && $is_live ) : ?>
                    <div><dt><?php esc_html_e( 'Card', 'framework' ); ?></dt><dd><?php echo esc_html( $card ); ?></dd></div>
                <?php endif; ?>
            </dl>
            <div class="c-account-actions">
                <a class="button" href="<?php echo esc_url( $subscription->get_view_order_url() ); ?>"><?php esc_html_e( 'Subscription details', 'framework' ); ?></a>
                <?php if ( $is_live && wc_get_account_endpoint_url( 'payment-methods' ) && array_key_exists( 'payment-methods', wc_get_account_menu_items() ) ) : ?>
                    <a class="button" href="<?php echo esc_url( wc_get_account_endpoint_url( 'payment-methods' ) ); ?>"><?php esc_html_e( 'Update card', 'framework' ); ?></a>
                <?php endif; ?>
            </div>
        </section>
        <p class="c-account-note"><?php esc_html_e( 'To change your plan or add logins, go to Settings, Account and billing in Framework.', 'framework' ); ?></p>
    <?php else : ?>
        <section class="c-account-card">
            <h2 class="c-account-card__title"><?php esc_html_e( 'No subscription yet', 'framework' ); ?></h2>
            <p class="c-account-note"><?php esc_html_e( 'Start your free month from the plans page.', 'framework' ); ?></p>
            <div class="c-account-actions">
                <a class="button" href="<?php echo esc_url( home_url( '/pricing/' ) ); ?>"><?php esc_html_e( 'See plans', 'framework' ); ?></a>
            </div>
        </section>
    <?php endif; ?>

    <p class="c-account-back">
        <a class="button alt" href="<?php echo esc_url( framework_app_url() ); ?>"><?php esc_html_e( 'Open Framework', 'framework' ); ?></a>
        <?php echo framework_app_store_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?>
        <?php echo framework_app_store_qr(); // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped ?>
    </p>
</div>
<?php
// Kept for plugins that add to the dashboard.
do_action( 'woocommerce_account_dashboard' );
