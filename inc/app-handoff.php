<?php
/**
 * One sign-in: the app hands its owner over to the store, already signed in.
 *
 * The app (App\Support\StoreHandoff) sends the browser to
 * /?framework_handoff=<payload>.<signature>, signed with a secret both sides
 * share (FRAMEWORK_HANDOFF_SECRET here, WOOCOMMERCE_HANDOFF_SECRET in the
 * app). The payload says which company, its store customer (when it has
 * one), the owner's email (only when it hasn't), where to go next, when it
 * expires and a one-time id. Nothing in it is a password or a hash.
 *
 * Store customers then never need a store password: the store's own sign-in
 * and lost-password pages send them through the app instead. Administrators
 * and shop managers are never signed in, changed or signed out by any of
 * this, and keep wp-login.php.
 *
 * With no secret set, none of this runs and the store behaves as before.
 */

defined( 'ABSPATH' ) || exit;

const FRAMEWORK_HANDOFF_PARAM = 'framework_handoff';

/** How long a used one-time id is remembered: longer than any token lives. */
const FRAMEWORK_HANDOFF_USED_TTL = 600;

/** The secret both sides share, or '' when the hand-off is off. */
function framework_handoff_secret(): string {
    $secret = defined( 'FRAMEWORK_HANDOFF_SECRET' ) ? (string) FRAMEWORK_HANDOFF_SECRET : '';

    return strlen( $secret ) >= 32 ? $secret : '';
}

function framework_handoff_enabled(): bool {
    return framework_handoff_secret() !== '';
}

/** Administrators and shop managers: never signed in, changed or signed out by a hand-off. */
function framework_handoff_is_privileged( $user ): bool {
    if ( ! $user instanceof WP_User || ! $user->exists() ) {
        return false;
    }

    return (bool) array_intersect( (array) $user->roles, [ 'administrator', 'shop_manager' ] )
        || user_can( $user, 'manage_options' )
        || user_can( $user, 'manage_woocommerce' );
}

function framework_handoff_b64url_decode( string $value ) {
    $value = strtr( $value, '-_', '+/' );
    $pad   = strlen( $value ) % 4;

    return base64_decode( $pad ? $value . str_repeat( '=', 4 - $pad ) : $value, true );
}

/**
 * The payload of a good token, or a reason it isn't one:
 * 'bad' (malformed or wrong signature), 'expired' or 'used'.
 * A good token is marked used here, so it works once.
 *
 * @return array|string
 */
function framework_handoff_read( string $token, ?int $now = null ) {
    $now   = $now ?? time();
    $parts = explode( '.', $token );
    if ( count( $parts ) !== 2 || $parts[0] === '' || $parts[1] === '' ) {
        return 'bad';
    }

    $expected = hash_hmac( 'sha256', $parts[0], framework_handoff_secret(), true );
    $given    = framework_handoff_b64url_decode( $parts[1] );
    if ( $given === false || ! hash_equals( $expected, $given ) ) {
        return 'bad';
    }

    $json    = framework_handoff_b64url_decode( $parts[0] );
    $payload = $json === false ? null : json_decode( $json, true );
    if ( ! is_array( $payload ) || ( $payload['v'] ?? null ) !== 1
        || ! is_int( $payload['c'] ?? null ) || $payload['c'] < 1
        || ! is_int( $payload['exp'] ?? null )
        || ! is_string( $payload['n'] ?? null ) || ! preg_match( '/^[0-9a-f]{32}$/', $payload['n'] )
        || ! is_string( $payload['go'] ?? null ) ) {
        return 'bad';
    }

    // Two minutes, plus a little for the clocks of two servers.
    if ( $payload['exp'] < $now - 10 || $payload['exp'] > $now + 300 ) {
        return 'expired';
    }

    $key = 'fw_handoff_' . $payload['n'];
    if ( get_transient( $key ) ) {
        return 'used';
    }
    set_transient( $key, 1, FRAMEWORK_HANDOFF_USED_TTL );

    return $payload;
}

/** A path on this site to go to next, or '' when it isn't one. */
function framework_handoff_go( $go ): string {
    if ( ! is_string( $go ) || $go === '' || strlen( $go ) > 2000 || $go[0] !== '/'
        || str_starts_with( $go, '//' ) || str_contains( $go, '\\' ) || preg_match( '/[\x00-\x1f\x7f]/', $go ) ) {
        return '';
    }

    return $go;
}

/**
 * The company an existing store user already buys for, from the reference
 * on their subscriptions: the first other company found, or 0.
 */
function framework_handoff_other_company( int $user_id, int $company_id ): int {
    if ( ! function_exists( 'wcs_get_users_subscriptions' ) ) {
        return 0;
    }

    foreach ( wcs_get_users_subscriptions( $user_id ) as $subscription ) {
        $ref = (string) $subscription->get_meta( FRAMEWORK_REF_PARAM );
        if ( preg_match( '/^(\d+)\./', $ref, $m ) && (int) $m[1] !== $company_id ) {
            return (int) $m[1];
        }
    }

    return 0;
}

function framework_handoff_log( string $message, array $context = [] ): void {
    if ( function_exists( 'wc_get_logger' ) ) {
        wc_get_logger()->warning( $message, array_merge( [ 'source' => 'framework-handoff' ], $context ) );
    }
}

/** Stops with a short page and a way back to the app. */
function framework_handoff_stop( string $message, int $status = 403 ): void {
    wp_die(
        '<p>' . esc_html( $message ) . '</p>',
        esc_html__( 'Billing', 'framework' ),
        [
            'response'  => $status,
            'link_url'  => esc_url( framework_app_url( '/settings?tab=account-billing' ) ),
            'link_text' => esc_html__( 'Back to Framework', 'framework' ),
        ]
    );
}

/**
 * Who to sign in for this payload: its linked customer, or the customer with
 * the owner's email, or a new one for a first purchase. Null with a reason
 * logged when it mustn't be anyone.
 *
 * @return WP_User|string a user, or 'privileged' / 'other-company' / 'missing'
 */
function framework_handoff_user( array $payload ) {
    $company  = (int) $payload['c'];
    $customer = is_int( $payload['cu'] ?? null ) ? (int) $payload['cu'] : 0;
    $email    = is_string( $payload['e'] ?? null ) ? sanitize_email( $payload['e'] ) : '';

    if ( $customer > 0 ) {
        $user = get_user_by( 'id', $customer );
    } elseif ( $email !== '' && is_email( $email ) ) {
        $user = get_user_by( 'email', $email );
        if ( ! $user ) {
            $id = wc_create_new_customer( $email, '', wp_generate_password( 32, true, true ) );
            if ( is_wp_error( $id ) ) {
                framework_handoff_log( 'Hand-off could not create a store customer.', [ 'company' => $company, 'error' => $id->get_error_code() ] );

                return 'missing';
            }
            $user = get_user_by( 'id', $id );
        }
    } else {
        $user = false;
    }

    if ( ! $user instanceof WP_User ) {
        return 'missing';
    }

    // Whatever way it was found: never an administrator or shop manager.
    if ( framework_handoff_is_privileged( $user ) ) {
        return 'privileged';
    }

    // Already buying for a different company: billing for this one needs a person.
    if ( framework_handoff_other_company( $user->ID, $company ) > 0 ) {
        return 'other-company';
    }

    return $user;
}

/** Remembers the company for checkout, the same cookies a link from the app sets. */
function framework_handoff_remember_company( array $payload, WP_User $user ): void {
    $ref = is_string( $payload['ref'] ?? null ) && preg_match( '/^\d+\.[0-9a-f]{32}$/', $payload['ref'] ) ? $payload['ref'] : '';
    if ( $ref === '' ) {
        return;
    }

    $expires = time() + DAY_IN_SECONDS;
    framework_set_ref_cookie( $ref, $expires );
    $returning = ! empty( $payload['ret'] );
    framework_set_ref_cookie( $returning ? '1' : '', $returning ? $expires : time() - HOUR_IN_SECONDS, FRAMEWORK_RETURNING_PARAM );
    framework_set_ref_cookie( $returning ? (string) $user->ID : '', $returning ? $expires : time() - HOUR_IN_SECONDS, FRAMEWORK_CUSTOMER_PARAM );
}

function framework_handle_handoff(): void {
    if ( ! isset( $_GET[ FRAMEWORK_HANDOFF_PARAM ] ) || ! framework_handoff_enabled() ) {
        return;
    }

    nocache_headers();
    if ( ! defined( 'DONOTCACHEPAGE' ) ) {
        define( 'DONOTCACHEPAGE', true );
    }

    // An administrator's own session is never touched.
    if ( framework_handoff_is_privileged( wp_get_current_user() ) ) {
        framework_handoff_log( 'Hand-off refused: this browser is signed in as a store administrator.', [ 'user' => get_current_user_id() ] );
        framework_handoff_stop( __( "You're signed in to the store as an administrator. Sign out of the store first, then try again from Framework.", 'framework' ) );
    }

    $payload = framework_handoff_read( (string) wp_unslash( $_GET[ FRAMEWORK_HANDOFF_PARAM ] ) );
    if ( ! is_array( $payload ) ) {
        framework_handoff_log( 'Hand-off refused: ' . $payload . ' link.' );
        framework_handoff_stop( __( 'This link has expired or was already used. Go back to Framework and try again.', 'framework' ) );
    }

    $go = framework_handoff_go( $payload['go'] );
    if ( $go === '' ) {
        framework_handoff_log( 'Hand-off refused: bad destination.', [ 'company' => $payload['c'] ] );
        framework_handoff_stop( __( 'This link has expired or was already used. Go back to Framework and try again.', 'framework' ) );
    }

    $user = framework_handoff_user( $payload );
    if ( ! $user instanceof WP_User ) {
        framework_handoff_log( 'Hand-off refused: ' . $user . '.', [ 'company' => $payload['c'], 'customer' => $payload['cu'] ?? null ] );
        framework_handoff_stop( $user === 'missing'
            ? __( "We couldn't find the billing account for this company. Contact us and we'll sort it out.", 'framework' )
            : __( 'Contact us to set up billing for this company.', 'framework' ) );
    }

    if ( get_current_user_id() !== $user->ID ) {
        wp_clear_auth_cookie();
        wp_set_current_user( $user->ID );
        wp_set_auth_cookie( $user->ID, false, is_ssl() );
    }

    framework_handoff_remember_company( $payload, $user );

    wp_safe_redirect( home_url( $go ) );
    exit;
}
// Before anything else reads the store cookies (the reference, at the default priority).
add_action( 'init', 'framework_handle_handoff', 1 );

// ── The store's own sign-in, for customers ─────────────────────────────────

/** Where the app sends a signed-in owner back here: billing, at this page. */
function framework_handoff_app_url( string $go ): string {
    return add_query_arg( 'go', rawurlencode( $go ), framework_app_url( '/billing/open' ) );
}

/** This request's path, relative to the site's home. */
function framework_handoff_here(): string {
    $home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
    $uri  = (string) wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' );
    if ( $home !== '' && $home !== '/' && str_starts_with( $uri, rtrim( $home, '/' ) ) ) {
        $uri = substr( $uri, strlen( rtrim( $home, '/' ) ) );
    }

    return framework_handoff_go( $uri ) !== '' ? $uri : '/my-account/';
}

// Signed out at My Account (or sent there by a store email): continue in the
// app, which signs them in here. The store login form is only for store admins.
add_filter( 'wc_get_template', function ( $template, $name ) {
    if ( $name === 'myaccount/form-login.php' && framework_handoff_enabled() ) {
        return get_template_directory() . '/woocommerce/myaccount/form-login-handoff.php';
    }

    return $template;
}, 10, 2 );

// No store password to lose: the lost-password page goes back to sign-in.
// Administrators reset theirs at wp-login.php, which this doesn't touch.
add_action( 'template_redirect', function (): void {
    if ( framework_handoff_enabled() && ! is_user_logged_in() && function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'lost-password' ) ) {
        wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
        exit;
    }
}, 5 );

// Customers don't keep a store password, so they can't set one in Account details.
add_action( 'template_redirect', function (): void {
    if ( ! framework_handoff_enabled() || ( $_POST['action'] ?? '' ) !== 'save_account_details' || framework_handoff_is_privileged( wp_get_current_user() ) ) {
        return;
    }
    unset( $_POST['password_current'], $_POST['password_1'], $_POST['password_2'], $_REQUEST['password_current'], $_REQUEST['password_1'], $_REQUEST['password_2'] );
}, 1 );

add_filter( 'body_class', function ( array $classes ): array {
    if ( framework_handoff_enabled() && is_user_logged_in() && ! framework_handoff_is_privileged( wp_get_current_user() ) ) {
        $classes[] = 'c-handoff-customer';
    }

    return $classes;
} );

// Nothing to set up: the store account comes with the app's sign-in.
add_filter( 'woocommerce_email_enabled_customer_new_account', function ( $enabled ) {
    return framework_handoff_enabled() ? false : $enabled;
} );
