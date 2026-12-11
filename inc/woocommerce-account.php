<?php
/**
 * The store's My Account in Framework's words: the tabs customers use, named
 * the way the app names things, a billing address only (nothing ships), and
 * an Overview (woocommerce/myaccount/dashboard.php) that shows the plan.
 * Looks: the "My Account" part of _woocommerce.scss.
 */

defined( 'ABSPATH' ) || exit;

/** Tab => label, in the order they show. Anything else a plugin adds stays, before Log out. */
function framework_account_tabs(): array {
    return [
        'dashboard'       => __( 'Overview', 'framework' ),
        'subscriptions'   => __( 'Subscription', 'framework' ),
        'orders'          => __( 'Payments', 'framework' ),
        'payment-methods' => __( 'Card', 'framework' ),
        'edit-address'    => __( 'Billing address', 'framework' ),
        'edit-account'    => __( 'Account', 'framework' ),
        'customer-logout' => __( 'Log out', 'framework' ),
    ];
}

// Downloads goes (nothing to download); the rest renamed and reordered.
add_filter( 'woocommerce_account_menu_items', function ( array $items ): array {
    unset( $items['downloads'] );
    $out = [];
    foreach ( framework_account_tabs() as $key => $label ) {
        if ( isset( $items[ $key ] ) ) {
            $out[ $key ] = $label;
        }
    }
    foreach ( $items as $key => $label ) {
        if ( ! isset( $out[ $key ] ) ) {
            $out[ $key ] = $label;
        }
    }
    if ( isset( $out['customer-logout'] ) ) {
        $logout = $out['customer-logout'];
        unset( $out['customer-logout'] );
        $out['customer-logout'] = $logout;
    }

    return $out;
}, 20 );

// Page titles match the tabs ("Payments", not "Orders").
foreach ( [ 'orders', 'payment-methods', 'edit-address', 'edit-account', 'subscriptions' ] as $framework_endpoint ) {
    add_filter( "woocommerce_endpoint_{$framework_endpoint}_title", function ( $title ) use ( $framework_endpoint ) {
        // A single address being edited keeps WooCommerce's own title.
        if ( $framework_endpoint === 'edit-address' && get_query_var( 'edit-address' ) ) {
            return $title;
        }

        return framework_account_tabs()[ $framework_endpoint ] ?? $title;
    }, 20 );
}

// Nothing ships: only the billing address.
add_filter( 'woocommerce_my_account_get_addresses', function ( $addresses ) {
    return is_array( $addresses ) ? array_intersect_key( $addresses, [ 'billing' => true ] ) : $addresses;
}, 20 );
add_filter( 'woocommerce_my_account_my_address_description', function (): string {
    return esc_html__( 'This goes on your receipts.', 'framework' );
} );

// Customers who come in from the app never have a store password, so
// WooCommerce's "temporary password" notice means nothing to them.
add_filter( 'get_user_option_default_password_nag', function ( $value ) {
    if ( function_exists( 'framework_handoff_enabled' ) && framework_handoff_enabled() && ! framework_handoff_is_privileged( wp_get_current_user() ) ) {
        return false;
    }

    return $value;
} );

// Phones: the tab strip scrolls sideways, so open it at the current tab.
add_action( 'wp_footer', function (): void {
    if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || ! is_user_logged_in() ) {
        return;
    }
    ?>
    <script>
    (function () {
        var ul = document.querySelector('.woocommerce-MyAccount-navigation ul');
        var on = ul && ul.querySelector('li.is-active');
        if (on && ul.scrollWidth > ul.clientWidth) { ul.scrollLeft = Math.max(0, on.offsetLeft - 16); }
    })();
    </script>
    <?php
} );

/**
 * The subscription to show on Overview: active first, then one ending or
 * paused, then the newest of the rest. Null with none.
 */
function framework_account_subscription(): ?WC_Subscription {
    if ( ! function_exists( 'wcs_get_users_subscriptions' ) ) {
        return null;
    }
    $rank = [ 'active' => 0, 'pending-cancel' => 1, 'on-hold' => 2, 'pending' => 3 ];
    $subs = array_values( wcs_get_users_subscriptions( get_current_user_id() ) );
    usort( $subs, function ( $a, $b ) use ( $rank ) {
        $ra = $rank[ $a->get_status() ] ?? 9;
        $rb = $rank[ $b->get_status() ] ?? 9;

        return $ra <=> $rb ?: $b->get_id() <=> $a->get_id();
    } );

    return $subs[0] ?? null;
}

/**
 * Apple's Smart App Banner ("Open / Get" bar in iPhone Safari) on the pages
 * only customers see: My Account and the page after checkout. Not on the
 * marketing pages, where a visitor without an account can't use the app yet.
 */
add_action( 'wp_head', static function (): void {
    if ( ! function_exists( 'is_account_page' ) ) {
        return;
    }
    if ( ! is_account_page() && ! is_order_received_page() ) {
        return;
    }
    printf( '<meta name="apple-itunes-app" content="app-id=%s">' . "\n", esc_attr( framework_app_store_id() ) );
}, 5 );

