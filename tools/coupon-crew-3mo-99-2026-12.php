<?php
/**
 * One-off (Dec 2026): a private coupon for the Crew plan at $99.99 a month
 * for three months, then the usual $149. Not advertised anywhere.
 *
 *   FW-CREW99-7WMKU   $49.01 off the Crew plan for 3 payments. After the
 *                     free first month those are months 2 to 4; full price
 *                     from month 5. A returning company (no free month) pays
 *                     $99.99 at checkout and for the next 2 months.
 *
 * Crew only (Individual is $69, already under $99.99). Extra logins stay
 * $15 each. Once per customer, no cap on total uses (set one in
 * WooCommerce → Marketing → Coupons if it's ever shared widely). The
 * checkout's top line names the lower price (inc/woocommerce-checkout.php).
 *
 * Run with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/framework/tools/coupon-crew-3mo-99-2026-12.php           (dry run)
 *   wp eval-file wp-content/themes/framework/tools/coupon-crew-3mo-99-2026-12.php apply     (create it)
 *
 * Safe to run twice: an existing code is left alone. Refuses if the Crew
 * product's price isn't $149 (the discount is a fixed amount off it).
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

$crew_id = wc_get_product_id_by_sku( 'framework-crew' );
if ( ! $crew_id ) {
    WP_CLI::error( 'No product with SKU framework-crew: nothing created.' );
}

$price = (float) wc_get_product( $crew_id )->get_regular_price();
if ( abs( $price - 149 ) > 0.001 ) {
    WP_CLI::error( "The Crew plan is $price, not 149: nothing created. Check the amount before running this." );
}

$target = 99.99;
$off    = round( $price - $target, 2 ); // 49.01
$code   = 'fw-crew99-7wmku';
if ( wc_get_coupon_id_by_code( $code ) ) {
    WP_CLI::success( 'Already exists: ' . strtoupper( $code ) . '. Nothing to do.' );
    return;
}

$say( '  create ' . strtoupper( $code ) . ": \$$off off per month (Crew \$$price -> \$$target), 3 payments, once per customer, on product ID $crew_id" );
if ( ! $apply ) {
    WP_CLI::success( '1 change to make. Run again with "apply" to save it.' );
    return;
}

$coupon = new WC_Coupon();
$coupon->set_code( $code );
$coupon->set_description( 'Crew at $99.99/month for 3 months (private, not advertised). Free first month, then 3 payments at $99.99; $149 from month 5.' );
$coupon->set_discount_type( 'recurring_fee' );
$coupon->set_amount( $off );
$coupon->set_individual_use( true );
$coupon->set_product_ids( [ $crew_id ] );
$coupon->set_usage_limit_per_user( 1 );
$coupon->update_meta_data( '_wcs_number_payments', '3' );
$coupon->save();

WP_CLI::success( 'Created ' . strtoupper( $code ) . '.' );
