<?php
/**
 * One-off (Dec 2026): Crew includes 4 logins instead of 6. Still $149 a
 * month, and still $15 a month for each extra login.
 *
 * Updates the wording stored in WordPress: the Pricing page's Crew card and
 * FAQ answers (ACF fields) and the price sentence in the Terms of Service.
 * The landing page (page-landing.php) and the app read the number from code.
 *
 * Run with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/framework/tools/crew-4-logins-2026-12.php           (dry run)
 *   wp eval-file wp-content/themes/framework/tools/crew-4-logins-2026-12.php apply     (make the changes)
 *
 * Text is only changed where it still says exactly what's expected, so a
 * later hand edit is never overwritten. Safe to run twice.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit;
}

$apply   = in_array( 'apply', $args ?? [], true );
$changes = 0;
$say     = function ( string $line ) {
    WP_CLI::log( $line );
};

$say( $apply ? 'Applying: Crew includes 4 logins.' : 'Dry run: nothing will be saved. Add "apply" to make the changes.' );
$say( '' );

// Whole field values (the Crew card's bullet).
$exact = [
    '6 logins, including yours' => '4 logins, including yours',
];
// Phrases inside longer text (FAQ answers, Terms).
$phrases = [
    'Crew includes 6 and each extra login'               => 'Crew includes 4 and each extra login',
    'The Crew plan is $149 per month for 6 user logins'  => 'The Crew plan is $149 per month for 4 user logins',
];

global $wpdb;
$pages = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status IN ('publish','draft','private')" );

foreach ( $pages as $page_id ) {
    $page_id = (int) $page_id;
    $title   = get_the_title( $page_id );

    // ACF fields (not the "_field" reference keys).
    foreach ( get_post_meta( $page_id ) as $key => $values ) {
        if ( str_starts_with( $key, '_' ) || ! is_string( $values[0] ?? null ) ) {
            continue;
        }
        $value = $values[0];
        $new   = $exact[ $value ] ?? strtr( $value, $phrases );
        if ( $new !== $value ) {
            $changes++;
            $say( "  $title ($page_id) $key: " . wp_trim_words( $value, 40 ) . ' -> ' . wp_trim_words( $new, 40 ) );
            if ( $apply ) {
                update_post_meta( $page_id, $key, wp_slash( $new ) );
            }
        }
    }

    // Body content (the Terms of Service).
    $content = get_post_field( 'post_content', $page_id, 'raw' );
    $updated = strtr( $content, $phrases );
    if ( $updated !== $content ) {
        $changes++;
        $say( "  $title ($page_id) content: Crew login sentence updated" );
        if ( $apply ) {
            wp_update_post( [ 'ID' => $page_id, 'post_content' => wp_slash( $updated ) ] );
        }
    }
}

// Anything that still says 6 logins needs a look by hand.
$left = $wpdb->get_results(
    "SELECT p.ID, p.post_title FROM {$wpdb->posts} p
     WHERE p.post_type = 'page' AND p.post_status IN ('publish','draft','private')
       AND ( p.post_content REGEXP '6 (user )?logins|includes 6|six logins'
          OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key NOT LIKE '\\_%' AND m.meta_value REGEXP '6 (user )?logins|includes 6|six logins' ) )"
);
if ( $apply ) {
    foreach ( $left as $row ) {
        $say( "  STILL MENTIONS 6 LOGINS (edit by hand): {$row->post_title} ({$row->ID})" );
    }
}

$say( '' );
if ( $apply ) {
    WP_CLI::success( "$changes change(s) made." );
} else {
    WP_CLI::success( "$changes change(s) to make. Run again with \"apply\" to save them." );
}
