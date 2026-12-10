<?php
/**
 * One-off (Dec 2026): a private "3 months free" coupon, like the two in
 * pricing-2026-11.php and not advertised anywhere.
 *
 *   FW-3MO-4SVFF   100% off the next 2 renewals. With the free first month
 *                  that's three months free; a card is still taken at
 *                  checkout and charged from month 4.
 *
 * Works on any plan and any extra logins, once per customer, no cap on
 * total uses (set one in WooCommerce → Marketing → Coupons if it's ever
 * shared widely). A returning company gets no free first month, so for
 * them it's the first two months free instead (their checkout payment
 * counts as one of the two).
 *
 * Run with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/framework/tools/coupon-3-months-2026-12.php           (dry run)
 *   wp eval-file wp-content/themes/framework/tools/coupon-3-months-2026-12.php apply     (create it)
 *
 * Safe to run twice: an existing code is left alone.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit;
}

if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
    WP_CLI::error( 'WooCommerce is not active.' );
}

$apply = in_array( 'apply', $args ?? [], true );
$say   = function ( string $line ) {
    WP_CLI::log( $line );
};

$say( $apply ? 'Creating the coupon.' : 'Dry run: nothing will be saved. Add "apply" to create the coupon.' );

$product_ids = [];
foreach ( [ 'framework-individual', 'framework-crew', 'framework-extra-login' ] as $sku ) {
    $id = wc_get_product_id_by_sku( $sku );
    if ( ! $id ) {
        WP_CLI::error( "No product with SKU $sku: nothing created." );
    }
    $product_ids[] = $id;
}

$code = 'fw-3mo-4svff';
if ( wc_get_coupon_id_by_code( $code ) ) {
    WP_CLI::success( 'Already exists: ' . strtoupper( $code ) . '. Nothing to do.' );
    return;
}

$say( '  create ' . strtoupper( $code ) . ': 100% recurring, 2 renewals, once per customer, on product IDs ' . implode( ', ', $product_ids ) );
if ( ! $apply ) {
    WP_CLI::success( '1 change to make. Run again with "apply" to save it.' );
    return;
}

$coupon = new WC_Coupon();
$coupon->set_code( $code );
$coupon->set_description( 'Three months free (private, not advertised). Free first month + 2 free renewals; full price from month 4.' );
$coupon->set_discount_type( 'recurring_percent' );
$coupon->set_amount( 100 );
$coupon->set_individual_use( true );
$coupon->set_product_ids( $product_ids );
$coupon->set_usage_limit_per_user( 1 );
$coupon->update_meta_data( '_wcs_number_payments', '2' );
$coupon->save();

WP_CLI::success( 'Created ' . strtoupper( $code ) . '.' );
