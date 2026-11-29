<?php
/**
 * One-off content change (Nov 28 2026): the privacy policy names Google
 * Analytics, Google Ads and Microsoft Clarity, which Tag Manager now loads
 * (inc/google-tag.php and the app). Changes:
 *  - "Cookies and device storage": the "We don't use advertising or
 *    analytics cookies…" sentence becomes what is used, where, and how to
 *    opt out.
 *  - "How we use information": "we don't use it for third-party
 *    advertising" becomes that we advertise Framework with Google Ads.
 *  - Website visitors row: mentions the cookies.
 *  - Two provider rows after Anthropic: Google, and Microsoft Clarity.
 *  - "Last updated" becomes the day this is applied.
 *
 * Run with WP-CLI from the WordPress root (on the server, with PHP 8.4):
 *   wp eval-file wp-content/themes/framework/tools/privacy-analytics-2026-11.php           (dry run)
 *   wp eval-file wp-content/themes/framework/tools/privacy-analytics-2026-11.php apply     (make the change)
 *
 * Text is matched, not markup: the live page stores bare text (WordPress
 * adds the <p> on display), the local copy has <p> tags. If the two
 * required sentences aren't found, nothing changes. Safe to run twice.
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

if ( str_contains( $content, 'Microsoft Clarity' ) ) {
    WP_CLI::success( 'Already done: the policy names Microsoft Clarity.' );
    return;
}

$apos = "(?:'|&#8217;|&#039;|’)";

$cookies_pattern = '~We don' . $apos . 't use advertising or analytics cookies[^<\n]*~u';
$cookies_text    = 'Our website, and the app' . "'" . 's sign-in and sign-up pages, use cookies from Google Analytics, Google Ads and Microsoft Clarity. They measure visits, show where sign-up gets stuck, and measure our own ads. '
    . 'Office pages in the app use Google Analytics too, with page addresses reduced to the kind of page and no names, emails or record details. Crew pages and pages for our Customers' . "'" . ' clients use none of these. '
    . 'Visitors in the European Economic Area, the UK, Switzerland and Quebec aren' . "'" . 't tracked with these cookies. '
    . 'You can opt out with <a href="https://tools.google.com/dlpage/gaoptout" target="_blank" rel="noopener">Google' . "'" . 's opt-out add-on</a> and turn off ad personalization in <a href="https://myadcenter.google.com/" target="_blank" rel="noopener">My Ad Center</a>.';

$ads_pattern = '~We don' . $apos . 't sell personal information, and we don' . $apos . 't use it for third-party advertising\.~u';
$ads_text    = 'We don' . "'" . 't sell personal information. We use Google Ads to advertise Framework and measure those ads, as described in &quot;Cookies and device storage&quot; above.';

$visitors_old = 'Technical details, and anything sent through the contact form';
$visitors_new = 'Technical details, analytics and advertising cookies (see &quot;Cookies and device storage&quot;), and anything sent through the contact form';

$anthropic_row = '#<tr>\s*<td>Anthropic</td>.*?</tr>#s';
$new_rows      = "\n<tr>\n<td>Google Analytics and Google Ads</td>\n<td>Measuring visits to our website and sign-up pages, and measuring our own ads</td>\n"
    . "<td>Pages visited, clicks, browser and device details, approximate location from IP address, ad click IDs, and a hashed email when a subscription starts</td>\n</tr>"
    . "\n<tr>\n<td>Microsoft Clarity</td>\n<td>Seeing where visitors get stuck on our website and sign-up pages</td>\n"
    . "<td>Clicks, scrolling and pointer movement with typed text masked, plus browser and device details</td>\n</tr>";

$date_pattern = '#Last updated: [A-Z][a-z]+ \d{1,2}, \d{4}#';
$new_date     = 'Last updated: ' . wp_date( 'F j, Y' );

if ( ! preg_match( $cookies_pattern, $content ) ) {
    WP_CLI::error( 'The "We don\'t use advertising or analytics cookies" sentence wasn\'t found (edited since?). Nothing changed.' );
}
if ( ! preg_match( $ads_pattern, $content ) ) {
    WP_CLI::error( 'The "we don\'t use it for third-party advertising" sentence wasn\'t found (edited since?). Nothing changed.' );
}

$updated = preg_replace( $cookies_pattern, $cookies_text, $content, 1 );
$updated = preg_replace( $ads_pattern, $ads_text, $updated, 1 );
WP_CLI::log( '  Cookies and device storage: names Google Analytics, Google Ads and Microsoft Clarity' );
WP_CLI::log( '  How we use information: Google Ads sentence' );

if ( str_contains( $updated, $visitors_old ) ) {
    $updated = str_replace( $visitors_old, $visitors_new, $updated );
    WP_CLI::log( '  Website visitors row: mentions the cookies' );
} else {
    WP_CLI::warning( 'Website visitors row not found, left as is.' );
}

if ( preg_match( $anthropic_row, $updated ) ) {
    $updated = preg_replace( $anthropic_row, '$0' . $new_rows, $updated, 1 );
    WP_CLI::log( '  Providers: Google and Microsoft Clarity rows added after Anthropic' );
} else {
    WP_CLI::warning( 'Anthropic provider row not found, so the Google and Clarity rows were not added. Add them by hand.' );
}

$was     = preg_match( $date_pattern, $updated, $m ) ? $m[0] : null;
$updated = preg_replace( $date_pattern, $new_date, $updated, 1 );
WP_CLI::log( $was ? '  ' . $was . ' → ' . substr( $new_date, 14 ) : '  No "Last updated" line found, left as is' );

if ( ! $apply ) {
    WP_CLI::log( 'Dry run. Add "apply" to make the change.' );
    return;
}

wp_update_post( [ 'ID' => $page->ID, 'post_content' => $updated ] );
WP_CLI::success( 'Privacy policy updated (page ' . $page->ID . ').' );
