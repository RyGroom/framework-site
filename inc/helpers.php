<?php

/**
 * Small helpers shared by the templates.
 */

/**
 * A URL in the Framework app — Site settings → App URL, plus a path.
 * framework_app_url( '/register' ) for sign-up; framework_app_url() is the
 * app's front door, which is its login form.
 */
function framework_app_url( string $path = '' ): string {
    $base = function_exists( 'get_field' ) ? (string) get_field( 'app_url', 'option' ) : '';
    $base = $base !== '' ? $base : 'http://localhost:8000';

    return rtrim( $base, '/' ) . ( $path !== '' ? '/' . ltrim( $path, '/' ) : '' );
}

/** The "Get started" button target — the app's sign-up page. */
function framework_signup_url(): string {
    return framework_app_url( '/register' );
}

/**
 * The iPhone app on the App Store. Change it with the
 * framework_app_store_url filter.
 */
function framework_app_store_id(): string {
    return (string) apply_filters( 'framework_app_store_id', '6844116664' );
}

function framework_app_store_url(): string {
    return (string) apply_filters(
        'framework_app_store_url',
        'https://apps.apple.com/us/app/framework-field-service/id' . framework_app_store_id()
    );
}

/**
 * The Android app on Google Play. Change it with the
 * framework_play_store_url filter.
 */
function framework_play_store_url(): string {
    return (string) apply_filters(
        'framework_play_store_url',
        'https://play.google.com/store/apps/details?id=app.theframework.android'
    );
}

/**
 * "Get it on Google Play" link, the Android twin of framework_app_store_link().
 * Google's official badge when it is in the theme (assets/img/google-play-badge.svg
 * or .png, from Google's badge page); until then a plain button in the site's
 * own style. iPhones don't see it, Android phones don't see the App Store one,
 * computers see both (_app-store.scss).
 *
 * @param string $context Extra class, e.g. 'is-on-navy' for the footer.
 */
function framework_play_store_link( string $context = '' ): string {
    $class = trim( 'c-appstore is-play ' . $context );
    $attrs = sprintf( ' href="%s" target="_blank" rel="noopener"', esc_url( framework_play_store_url() ) );

    foreach ( [ 'svg', 'png' ] as $ext ) {
        if ( file_exists( get_template_directory() . "/assets/img/google-play-badge.$ext" ) ) {
            return sprintf(
                '<a class="%s is-badge"%s><img src="%s" alt="%s" width="135" height="40"></a>',
                esc_attr( $class ),
                $attrs,
                esc_url( get_template_directory_uri() . "/assets/img/google-play-badge.$ext" ),
                esc_attr__( 'Get it on Google Play', 'framework' )
            );
        }
    }

    // Lucide "smartphone", stroke 1.5 (same as the iPhone button).
    $icon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>';

    return sprintf(
        '<a class="%s"%s>%s<span>%s</span></a>',
        esc_attr( $class ),
        $attrs,
        $icon,
        esc_html__( 'Get the Android app', 'framework' )
    );
}

/**
 * Both store links, App Store first: what every "get the app" spot prints.
 * Kept together, so a narrow row wraps the pair as one rather than splitting it.
 */
function framework_app_links( string $context = '' ): string {
    return '<span class="c-app-links">' . framework_app_store_link( $context ) . framework_play_store_link( $context ) . '</span>';
}

/**
 * "Get the app" card under a page's main button (account Overview, the page
 * after checkout): a title, a line on what it's for, both store badges, and
 * on computers the App Store QR code on the right (_app-store.scss).
 */
function framework_app_card(): string {
    return sprintf(
        '<div class="c-app-card"><div class="c-app-card__main"><p class="c-app-card__title">%s</p><p class="c-app-card__text">%s</p>%s</div>%s</div>',
        esc_html__( 'Get the Framework app', 'framework' ),
        esc_html__( 'Your crews see their day, clock in and finish jobs, even with no signal.', 'framework' ),
        framework_app_links(),
        framework_app_store_qr()
    );
}

/**
 * "Download on the App Store" link. Shows Apple's official badge when it is
 * in the theme (assets/img/app-store-badge.svg, black, from Apple's
 * marketing tools); until then a plain button in the site's own style.
 *
 * @param string $context Extra class, e.g. 'is-on-navy' for the footer.
 */
function framework_app_store_link( string $context = '' ): string {
    $badge = get_template_directory() . '/assets/img/app-store-badge.svg';
    $class = trim( 'c-appstore is-apple ' . $context );
    $attrs = sprintf( ' href="%s" target="_blank" rel="noopener"', esc_url( framework_app_store_url() ) );

    if ( file_exists( $badge ) ) {
        return sprintf(
            '<a class="%s is-badge"%s><img src="%s" alt="%s" width="120" height="40"></a>',
            esc_attr( $class ),
            $attrs,
            esc_url( get_template_directory_uri() . '/assets/img/app-store-badge.svg' ),
            esc_attr__( 'Download on the App Store', 'framework' )
        );
    }

    // Lucide "smartphone", stroke 1.5.
    $icon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/></svg>';

    return sprintf(
        '<a class="%s"%s>%s<span>%s</span></a>',
        esc_attr( $class ),
        $attrs,
        $icon,
        esc_html__( 'Get the iPhone app', 'framework' )
    );
}

/**
 * A button from an ACF link field (array return format). Prints nothing when
 * the link is empty, so templates can call it unconditionally.
 */
function framework_button( $link, string $classes = 'btn btn-primary' ): void {
    if ( empty( $link['url'] ) || empty( $link['title'] ) ) {
        return;
    }
    $target = ! empty( $link['target'] ) ? ' target="' . esc_attr( $link['target'] ) . '" rel="noopener"' : '';
    printf(
        '<a class="%s" href="%s"%s>%s</a>',
        esc_attr( $classes ),
        esc_url( $link['url'] ),
        $target,
        esc_html( $link['title'] )
    );
}

/**
 * QR code to the App Store listing (assets/img/app-store-qr.svg), for
 * computers only: someone finishing checkout on a laptop scans it with
 * their iPhone instead of opening the App Store web page. Shown by CSS on
 * wide screens with a mouse; hidden on phones, tablets and Android.
 */
function framework_app_store_qr(): string {
    $file = get_template_directory() . '/assets/img/app-store-qr.svg';
    if ( ! file_exists( $file ) ) {
        return '';
    }

    return sprintf(
        '<span class="c-appstore-qr"><img src="%s" alt="%s" width="72" height="72"><span>%s</span></span>',
        esc_url( get_template_directory_uri() . '/assets/img/app-store-qr.svg' ),
        esc_attr__( 'QR code for Framework on the App Store', 'framework' ),
        esc_html__( 'Scan with your iPhone camera', 'framework' )
    );
}

/**
 * Each phone sees its own store: mark the page before it paints, so Android
 * hides the App Store badge and QR code and iPhones hide the Google Play
 * badge (_app-store.scss). Computers show both.
 */
add_action( 'wp_head', static function (): void {
    echo "<script>(function(u,c){if(/Android/i.test(u)){c.add('is-android')}else if(/iPhone|iPad|iPod/i.test(u)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1)){c.add('is-ios')}})(navigator.userAgent,document.documentElement.classList)</script>\n";
}, 1 );

