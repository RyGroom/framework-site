<?php
/**
 * One-off content change (Dec 9 2026): the FAQ question "Can I get my data
 * out?" read like a data breach. It becomes "Can I export all my data?",
 * which matches its answer (one zip of spreadsheets, receipts and photos).
 *
 * Run with WP-CLI from the WordPress root:
 *   wp eval-file wp-content/themes/framework/tools/faq-export-wording-2026-12.php           (dry run)
 *   wp eval-file wp-content/themes/framework/tools/faq-export-wording-2026-12.php apply     (make the changes)
 *
 * Changes any FAQ question (page builder meta sections_N_items_M_question)
 * whose text is exactly the old wording, on any page, so a question that
 * was reworded since is left alone. Safe to run twice.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit;
}

global $wpdb;

$apply = in_array( 'apply', $args ?? [], true );
$old   = 'Can I get my data out?';
$new   = 'Can I export all my data?';

$rows = $wpdb->get_results( $wpdb->prepare(
    "SELECT m.post_id, m.meta_key FROM {$wpdb->postmeta} m
     JOIN {$wpdb->posts} p ON p.ID = m.post_id
     WHERE p.post_type = 'page' AND m.meta_key REGEXP '^sections_[0-9]+_items_[0-9]+_question$' AND m.meta_value = %s",
    $old
) );

foreach ( $rows as $row ) {
    $slug = get_post_field( 'post_name', $row->post_id );
    WP_CLI::log( "  $slug {$row->meta_key}: \"$old\" -> \"$new\"" );
    if ( $apply ) {
        update_post_meta( (int) $row->post_id, $row->meta_key, $new );
    }
}

WP_CLI::log( '' );
WP_CLI::log( sprintf( '%s: %d to change.', $apply ? 'Applied' : 'Dry run', count( $rows ) ) );
if ( ! $apply && $rows ) {
    WP_CLI::log( 'Run again with "apply" to make the change.' );
}
