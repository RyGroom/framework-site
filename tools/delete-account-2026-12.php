<?php
/**
 * One-off content change (Dec 2026): the public account deletion page Google
 * Play (Data safety > "Delete account URL") and the App Store ask for.
 *
 *   - Page "Delete your account" at /delete-account (default page template),
 *     with a #some-data section for the separate "Delete data URL".
 *   - Footer legal menu: a "Delete account" link to it.
 *
 * From the WordPress root:
 *   wp eval-file wp-content/themes/framework/tools/delete-account-2026-12.php          (dry run)
 *   wp eval-file wp-content/themes/framework/tools/delete-account-2026-12.php apply    (make the changes)
 *
 * The page is created if /delete-account doesn't exist, or updated if the
 * first version of this script made it and nobody has edited it since (its
 * modified date still equals its created date). A hand-edited page is never
 * overwritten. Safe to run twice.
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

$say( $apply ? 'Applying.' : 'Dry run: nothing will be saved. Add "apply" to make the changes.' );

$p  = fn ( string $html ) => "<!-- wp:paragraph -->\n<p>$html</p>\n<!-- /wp:paragraph -->\n\n";
$h2 = fn ( string $text ) => "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$text</h2>\n<!-- /wp:heading -->\n\n";
$ol = fn ( array $items ) => "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">"
    . implode( '', array_map( fn ( $i ) => "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->", $items ) )
    . "</ol>\n<!-- /wp:list -->\n\n";
$ul = fn ( array $items ) => "<!-- wp:list -->\n<ul class=\"wp-block-list\">"
    . implode( '', array_map( fn ( $i ) => "<!-- wp:list-item -->\n<li>$i</li>\n<!-- /wp:list-item -->", $items ) )
    . "</ul>\n<!-- /wp:list -->\n\n";

$privacy = home_url( '/privacy/' );
$content =
    $p( 'This page explains how to delete an account in Framework, on the web at use.theframework.app or in the Framework app for iPhone and Android.' )

    . $h2( 'If you own the business account' )
    . $p( 'Deleting the account deletes the whole business, including every person on it. Only the account owner can do this.' )
    . $ol( [
        'Sign in at <a href="https://use.theframework.app">use.theframework.app</a> or in the Framework app.',
        'Go to <strong>Settings</strong>, then <strong>Account and billing</strong>.',
        'Optional: under <strong>Download your data</strong>, make a copy of your data first.',
        'Under <strong>Delete company account</strong>, tap <strong>Delete account</strong>, type your password and confirm.',
    ] )
    . $p( 'Any subscription is canceled at the same time, so you won’t be charged again.' )

    . $h2( 'If you’re a crew member or office user' )
    . $p( 'Your sign-in belongs to the business you work for. Ask the account owner to remove you on the <strong>People</strong> page, which turns off your sign-in. Or email <a href="mailto:support@theframework.app">support@theframework.app</a> from the address you sign in with, and we’ll handle it.' )

    . "<!-- wp:heading {\"anchor\":\"some-data\"} -->\n<h2 class=\"wp-block-heading\" id=\"some-data\">Delete some of your data, and keep your account</h2>\n<!-- /wp:heading -->\n\n"
    . $p( 'You don’t have to delete your account to remove data. Office users can delete records one at a time in Framework:' )
    . $ul( [
        '<strong>Clients, jobs, recurring jobs, invoices and expenses:</strong> open the record and choose Delete. They go to Trash for 30 days, then are permanently deleted. Invoices with payments recorded on them stay until the account is deleted.',
        '<strong>Client contacts, extra addresses and equipment:</strong> deleted right away.',
        '<strong>Photos and files:</strong> remove them from the job or client they’re attached to.',
        '<strong>People:</strong> the account owner can remove someone on the <strong>People</strong> page.',
    ] )
    . $p( 'To ask us to delete specific data, such as your own personal details, email <a href="mailto:support@theframework.app">support@theframework.app</a> from the address you sign in with and tell us what you’d like removed. If you’re a client or crew member of a business that uses Framework, that business controls your information, so we’ll pass your request to it or help it respond.' )

    . $h2( 'What is deleted, and when' )
    . $ul( [
        'The account locks right away. For 90 days the owner can sign in and restore it.',
        'After 90 days, we permanently delete all of the business’s data: people and their sign-ins, clients, jobs, schedules, time punches (including location), estimates, invoices, payment records, expenses, text message logs, photos, videos and files.',
        'Deleted data can remain in encrypted backups for up to 12 months, then it’s gone.',
    ] )

    . $h2( 'What we keep' )
    . $ul( [
        'For 7 years: a minimal record of the deleted account (business name, owner email, billing IDs and terms acceptance), and our own subscription billing records.',
        'Records already held by payment and messaging providers, such as Stripe, stay under their own policies.',
        'Deletion can be postponed while there’s an open payment dispute or a legal requirement.',
    ] )

    . $h2( 'For crew members who were removed' )
    . $p( 'When someone is removed from a business, their sign-in is turned off but their work records (such as hours and job notes) stay with that business, because the business needs them for payroll and its own records. They are deleted when the business account is deleted.' )

    . $p( 'Questions? Email <a href="mailto:support@theframework.app">support@theframework.app</a>. More detail is in our <a href="' . esc_url( $privacy ) . '">Privacy Policy</a>.' );

// --------------------------------------------------------------------------
// 1. The page
// --------------------------------------------------------------------------
$say( '' );
$say( 'Page:' );
$page = get_page_by_path( 'delete-account' );
if ( $page && str_contains( $page->post_content, 'id="some-data"' ) ) {
    $say( '  already done: /delete-account exists with the #some-data section' );
} elseif ( $page && $page->post_modified_gmt !== $page->post_date_gmt ) {
    $say( '  SKIPPED: /delete-account was edited after it was created, so it is left as is. Add the #some-data section by hand.' );
} elseif ( $page ) {
    // Made by the first version of this script and never edited since.
    $changes++;
    $say( '  update /delete-account to the current text (adds the #some-data section)' );
    if ( $apply ) {
        $result = wp_update_post( [
            'ID'           => $page->ID,
            'post_content' => wp_slash( $content ),
        ], true );
        if ( is_wp_error( $result ) ) {
            WP_CLI::error( 'Could not update the page: ' . $result->get_error_message() );
        }
    }
} else {
    $changes++;
    $say( '  create page "Delete your account" at /delete-account' );
    if ( $apply ) {
        $id = wp_insert_post( [
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Delete your account',
            'post_name'    => 'delete-account',
            'post_content' => wp_slash( $content ),
        ], true );
        if ( is_wp_error( $id ) ) {
            WP_CLI::error( 'Could not create the page: ' . $id->get_error_message() );
        }
    }
}

// --------------------------------------------------------------------------
// 2. Footer legal menu: "Delete account"
// --------------------------------------------------------------------------
$say( '' );
$say( 'Footer:' );
$locations = get_nav_menu_locations();
$menu_id   = $locations['legal'] ?? 0;
if ( ! $menu_id ) {
    $say( '  MISSING: no menu assigned to the "legal" footer location' );
} else {
    $url   = home_url( '/delete-account/' );
    $items = wp_get_nav_menu_items( $menu_id ) ?: [];
    $has   = array_filter( $items, fn ( $i ) => $i->title === 'Delete account' );
    if ( $has ) {
        $say( '  already done: "Delete account" link' );
    } else {
        $changes++;
        $say( "  add \"Delete account\" -> $url" );
        if ( $apply ) {
            wp_update_nav_menu_item( $menu_id, 0, [
                'menu-item-title'    => 'Delete account',
                'menu-item-url'      => $url,
                'menu-item-type'     => 'custom',
                'menu-item-status'   => 'publish',
                'menu-item-position' => count( $items ) + 1,
            ] );
        }
    }
}

$say( '' );
WP_CLI::success( $apply ? "$changes change(s) made." : "$changes change(s) to make. Run again with \"apply\" to save them." );
