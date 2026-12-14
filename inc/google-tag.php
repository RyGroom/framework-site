<?php
/**
 * Google Tag Manager. Off until the container ID is set in wp-config.php:
 *
 *   define( 'FRAMEWORK_GTM_ID', 'GTM-XXXXXXX' );
 *
 * One container serves this site and the app (use.theframework.app). The
 * GA4, Google Ads and Clarity tags are all set up inside it, so changing
 * them needs no code. The event names pushed here are a contract with the
 * container (see the CoWork analytics brief): don't rename them alone.
 *
 * Consent: every visitor starts denied, everywhere. The CookieYes banner
 * loads right after the defaults and before GTM, and grants analytics or
 * advertising only when the visitor accepts them. Its site key goes in
 * wp-config.php:
 *
 *   define( 'FRAMEWORK_COOKIEYES_ID', '<key from CookieYes>' );
 *
 * Without it there's no banner, so nothing is ever granted. In the GTM
 * container every tag also requires consent (analytics_storage, or
 * ad_storage for Ads), so nothing is sent before Accept, not even Google's
 * cookieless pings. The app (use.theframework.app) has no banner of its
 * own: it reads the choice made here from the cookieyes-consent cookie.
 *
 * Events pushed from here:
 *  - purchase, once per order on order-received. Its value is the
 *    subscription's monthly price (the order itself is $0 in the free
 *    month), with the SHA-256 of the email for Ads enhanced conversions.
 *  - generate_lead, when the contact form sends.
 */

defined( 'ABSPATH' ) || exit;

/** The CookieYes banner script, or '' when its key isn't set. */
function framework_cookieyes_tag(): string {
    $key = defined( 'FRAMEWORK_COOKIEYES_ID' ) ? (string) FRAMEWORK_COOKIEYES_ID : '';
    if ( ! preg_match( '/^[A-Za-z0-9]+$/', $key ) ) {
        return '';
    }

    return '<script id="cookieyes" type="text/javascript" src="https://cdn-cookieyes.com/client_data/' . $key . '/script.js"></script>' . "\n" . framework_cookieyes_style();
}

/**
 * "Cookie settings": reopens the consent choices (CookieYes opens them from
 * any element with the cky-banner-element class). It stands in for
 * CookieYes' floating button, which is hidden (it sat over the phone's
 * sticky buttons). '' when CookieYes is off.
 */
function framework_cookie_settings_button( string $class = '' ): string {
    if ( framework_cookieyes_tag() === '' ) {
        return '';
    }

    return '<button type="button" class="cky-banner-element c-cookie-settings' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">'
        . esc_html__( 'Cookie settings', 'framework' ) . '</button>';
}

// At the end of the footer's legal links.
add_filter( 'wp_nav_menu_items', function ( string $items, $args ): string {
    if ( ( $args->theme_location ?? '' ) !== 'legal' ) {
        return $items;
    }
    $button = framework_cookie_settings_button();

    return $button === '' ? $items : $items . '<li class="menu-item">' . $button . '</li>';
}, 10, 2 );

/**
 * The banner in the site's colors. CookieYes' free plan only offers its
 * own color themes, and its banner is plain page markup with inline
 * colors, so these override them. Accept and Reject stay equal.
 */
function framework_cookieyes_style(): string {
    return '<style id="cky-brand">' . <<<'CSS'
.cky-consent-bar,.cky-preference-center{background-color:#ffffff!important;border:1px solid rgba(22,42,72,.16)!important;border-radius:0!important;color:#18202b!important;font-family:"Barlow",system-ui,sans-serif!important}
.cky-title,.cky-notice-des,.cky-notice-des p,.cky-preference-title,.cky-preference-content-wrapper,.cky-accordion-btn,.cky-accordion-header-des,.cky-accordion-header-des p,.cky-audit-table,[data-cky-tag="powered-by"]{color:#18202b!important}
.cky-title,.cky-preference-title{font-family:"Barlow Condensed",system-ui,sans-serif!important;font-weight:700!important;letter-spacing:0!important;text-transform:none!important}
.cky-notice-des a,.cky-preference-content-wrapper a,.cky-show-desc-btn,.cky-show-desc-btn:hover{color:#174ca8!important}
.cky-btn{border-radius:0!important;font-family:"Barlow",system-ui,sans-serif!important;font-weight:600!important;letter-spacing:0!important;text-transform:none!important}
.cky-btn-accept,.cky-btn-reject{background-color:#1f5fd1!important;border-color:#1f5fd1!important;color:#ffffff!important;opacity:1!important}
.cky-btn-accept:hover,.cky-btn-reject:hover{background-color:#174ca8!important;border-color:#174ca8!important}
.cky-btn-customize,.cky-btn-preferences{background-color:#ffffff!important;border-color:rgba(24,32,43,.25)!important;color:#18202b!important;opacity:1!important}
.cky-btn-customize:hover,.cky-btn-preferences:hover{background-color:#f4f6f9!important}
.cky-audit-table{background-color:#f4f6f9!important;border-color:rgba(22,42,72,.16)!important;border-radius:0!important}
.cky-switch input:checked{background-color:#163a78!important}
.cky-horizontal-separator,.cky-accordion,.cky-footer-shadow{border-color:rgba(22,42,72,.16)!important}
.cky-btn-revisit-wrapper{display:none!important}
CSS
        . "</style>\n";
}

/** The container ID, or '' when it isn't set (or isn't a GTM ID). */
function framework_gtm_id(): string {
    $id = defined( 'FRAMEWORK_GTM_ID' ) ? (string) FRAMEWORK_GTM_ID : '';

    return preg_match( '/^GTM-[A-Z0-9]+$/', $id ) ? $id : '';
}

/**
 * Consent defaults + the GTM loader, or '' when GTM is off. The /start/
 * landing page (page-landing.php) prints this itself: it has no wp_head.
 */
function framework_gtag_snippet(): string {
    $id = framework_gtm_id();
    if ( $id === '' ) {
        return '';
    }

    $denied = [ 'ad_storage' => 'denied', 'ad_user_data' => 'denied', 'ad_personalization' => 'denied', 'analytics_storage' => 'denied', 'wait_for_update' => 500 ];

    return "<script>\n"
        . "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}\n"
        . "gtag('consent','default'," . wp_json_encode( $denied ) . ");\n"
        . "</script>\n"
        . framework_cookieyes_tag()
        . "<script>\n"
        . "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer'," . wp_json_encode( $id ) . ");\n"
        . "</script>\n";
}

add_action( 'wp_head', function (): void {
    echo framework_gtag_snippet(); // phpcs:ignore WordPress.Security.EscapeOutput -- built from a validated ID
}, 1 );

// Contact form (Contact Form 7): a successful send is a lead.
add_action( 'wp_footer', function (): void {
    if ( framework_gtm_id() === '' ) {
        return;
    }
    echo "<script>document.addEventListener('wpcf7mailsent',function(){window.dataLayer=window.dataLayer||[];dataLayer.push({event:'generate_lead',form_name:'contact'});});</script>\n";
} );

// The purchase, once per order (a reload of the page doesn't count it twice).
add_action( 'woocommerce_thankyou', function ( $order_id ): void {
    $order = $order_id ? wc_get_order( $order_id ) : null;
    if ( framework_gtm_id() === '' || ! $order || $order->has_status( 'failed' ) || $order->get_meta( '_framework_ads_conversion_sent' ) ) {
        return;
    }

    $subscription = function_exists( 'framework_order_subscription' ) ? framework_order_subscription( $order ) : null;
    $value        = (float) $order->get_total();
    if ( $subscription ) {
        $value = max( $value, (float) $subscription->get_total() );
    }

    $items = [];
    foreach ( ( $subscription ?: $order )->get_items() as $item ) {
        $product = $item->get_product();
        $qty     = max( 1, (int) $item->get_quantity() );
        $items[] = [
            'item_id'   => $product ? (string) $product->get_sku() : '',
            'item_name' => (string) $item->get_name(),
            'price'     => round( (float) $item->get_total() / $qty, 2 ),
            'quantity'  => $qty,
        ];
    }

    $email = strtolower( trim( (string) $order->get_billing_email() ) );

    $entry = [
        'event'     => 'purchase',
        'ecommerce' => [
            'transaction_id' => (string) $order->get_order_number(),
            'value'          => round( $value, 2 ),
            'currency'       => $order->get_currency(),
            'items'          => $items,
        ],
        // Flat copies for the Ads conversion tag's variables.
        'transaction_id' => (string) $order->get_order_number(),
        'value'          => round( $value, 2 ),
        'currency'       => $order->get_currency(),
        'user_data'      => $email !== '' ? [ 'sha256_email_address' => hash( 'sha256', $email ) ] : new stdClass(),
    ];

    printf(
        "<script>window.dataLayer=window.dataLayer||[];dataLayer.push({ecommerce:null});dataLayer.push(%s);</script>\n",
        wp_json_encode( $entry )
    );

    $order->update_meta_data( '_framework_ads_conversion_sent', time() );
    $order->save();
}, 5 );
