<?php
/**
 * One-off content change (Dec 1 2026): analytics and ad cookies now wait for
 * the cookie banner (CookieYes) everywhere, not only in Europe. Changes:
 *  - "Cookies and device storage": the sentence saying visitors in the EEA,
 *    UK, Switzerland and Quebec aren't tracked becomes that nothing runs
 *    until you accept in the banner, and the app follows that choice.
 *  - "Last updated" becomes the day this is applied.
 *
 * Run with WP-CLI from the WordPress root (on the server, with PHP 8.4):
 *   wp eval-file wp-content/themes/framework/tools/privacy-consent-2026-12.php           (dry run)
 *   wp eval-file wp-content/themes/framework/tools/privacy-consent-2026-12.php apply     (make the change)
 *
 * Text is matched, not markup. If the sentence isn't found, nothing changes.
 * Safe to run twice.
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    exit;
}

$apply = in_array( 'apply', $args ?? [], true );

$pages = get_posts( [ 'post_type' => 'page', 'name' => 'privacy', 'post_status' => [ 'publish', 'private', 'draft' ], 'numberposts' => 1 ] );
if ( ! $pages ) {
    WP_CLI::error( "No page with the slug 'privacy'." );
}
$page    = $pages[0];
$content = str_replace( "\r\n", "\n", $page->post_content );

if ( str_contains( $content, 'until you accept them in the cookie banner' ) ) {
    WP_CLI::success( 'Already done: the policy mentions the cookie banner.' );
    return;
}

$apos    = "(?:'|&#8217;|&#039;|’)";
$pattern = '~Visitors in the European Economic Area, the UK, Switzerland and Quebec aren' . $apos . 't tracked with these cookies\.~u';
$text    = 'None of these cookies are set, and nothing is sent to Google or Microsoft, until you accept them in the cookie banner on our website. The app follows the choice you make there. You can change your choice at any time with the cookie settings button.';

if ( ! preg_match( $pattern, $content ) ) {
    WP_CLI::error( 'The "Visitors in the European Economic Area… aren\'t tracked" sentence wasn\'t found (edited since?). Nothing changed.' );
}

$updated = preg_replace( $pattern, $text, $content, 1 );
WP_CLI::log( '  Cookies and device storage: cookies wait for the banner' );

$date_pattern = '#Last updated: [A-Z][a-z]+ \d{1,2}, \d{4}#';
$new_date     = 'Last updated: ' . wp_date( 'F j, Y' );
$was          = preg_match( $date_pattern, $updated, $m ) ? $m[0] : null;
$updated      = preg_replace( $date_pattern, $new_date, $updated, 1 );
WP_CLI::log( $was ? '  ' . $was . ' → ' . substr( $new_date, 14 ) : '  No "Last updated" line found, left as is' );

if ( ! $apply ) {
    WP_CLI::log( 'Dry run. Add "apply" to make the change.' );
    return;
}

wp_update_post( [ 'ID' => $page->ID, 'post_content' => $updated ] );
WP_CLI::success( 'Privacy policy updated (page ' . $page->ID . ').' );
