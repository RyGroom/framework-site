<?php
/**
 * One-off (Dec 2026): two private coupons that lower the Crew plan's price
 * for three months, then it's the usual $149. Not advertised anywhere.
 *
 *   FW-CREW99-7WMKU   Crew at $99 a month for 3 payments ($50 off each).
 *   FW-CREW69-4L3T3   Crew at $69 a month for 3 payments ($80 off each).
 *
 * After the free first month those are months 2 to 4; full price from
 * month 5. A returning company (no free month) pays the lower price at
 * checkout and for the next 2 months.
 *
 * Crew only (Individual is already $69). Extra logins stay $15 each. Once
 * per customer, no cap on total uses (set one in WooCommerce → Marketing →
 * Coupons if it's ever shared widely). The checkout's top line names the
 * lower price (inc/woocommerce-checkout.php).
 *
 * Run with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/framework/tools/coupon-crew-3mo-2026-12.php           (dry run)
 *   wp eval-file wp-content/themes/framework/tools/coupon-crew-3mo-2026-12.php apply     (create them)
 *
 * Safe to run twice. A code that already exists with a different amount and
 * has never been used is corrected; one that's been used is left alone and
 * reported. Refuses if the Crew product's price isn't $149 (the discounts
 * are a fixed amount off it).
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit;
}

if ( ! function_exists( 'wc_get_product_id_by_sku' ) ) {
    WP_CLI::error( 'WooCommerce is not active.' );
}

$apply   = in_array( 'apply', $args ?? [], true );
$changes = 0;
$say     = function ( string $line ) {
    WP_CLI::log( $line );
};

$say( $apply ? 'Creating the coupons.' : 'Dry run: nothing will be saved. Add "apply" to create the coupons.' );

$crew_id = wc_get_product_id_by_sku( 'framework-crew' );
if ( ! $crew_id ) {
    WP_CLI::error( 'No product with SKU framework-crew: nothing created.' );
}

$price = (float) wc_get_product( $crew_id )->get_regular_price();
if ( abs( $price - 149 ) > 0.001 ) {
    WP_CLI::error( "The Crew plan is $price, not 149: nothing created. Check the amounts before running this." );
}

$coupons = [
    'fw-crew99-7wmku' => 99,
    'fw-crew69-4l3t3' => 69,
];

foreach ( $coupons as $code => $target ) {
    $off   = round( $price - $target, 2 );
    $label = strtoupper( $code );

    if ( $id = wc_get_coupon_id_by_code( $code ) ) {
        $coupon = new WC_Coupon( $id );
        if ( abs( (float) $coupon->get_amount() - $off ) < 0.001 ) {
            $say( "  $label already exists at \$$off off. Nothing to do." );
            continue;
        }
        if ( $coupon->get_usage_count() > 0 ) {
            WP_CLI::warning( "$label exists at \${$coupon->get_amount()} off and has been used: left alone. Change it by hand if needed." );
            continue;
        }
        $changes++;
        $say( "  update $label: \${$coupon->get_amount()} off -> \$$off off (Crew \$$target/month), never used" );
        if ( $apply ) {
            $coupon->set_amount( $off );
            $coupon->set_description( "Crew at \$$target/month for 3 months (private, not advertised). Free first month, then 3 payments at \$$target; \$149 from month 5." );
            $coupon->save();
        }
        continue;
    }

    $changes++;
    $say( "  create $label: \$$off off per month (Crew \$$price -> \$$target), 3 payments, once per customer, on product ID $crew_id" );
    if ( ! $apply ) {
        continue;
    }

    $coupon = new WC_Coupon();
    $coupon->set_code( $code );
    $coupon->set_description( "Crew at \$$target/month for 3 months (private, not advertised). Free first month, then 3 payments at \$$target; \$149 from month 5." );
    $coupon->set_discount_type( 'recurring_fee' );
    $coupon->set_amount( $off );
    $coupon->set_individual_use( true );
    $coupon->set_product_ids( [ $crew_id ] );
    $coupon->set_usage_limit_per_user( 1 );
    $coupon->update_meta_data( '_wcs_number_payments', '3' );
    $coupon->save();
}

if ( ! $changes ) {
    WP_CLI::success( 'Nothing to do.' );
} elseif ( $apply ) {
    WP_CLI::success( "$changes change(s) saved." );
} else {
    WP_CLI::success( "$changes change(s) to make. Run again with \"apply\" to save them." );
}
