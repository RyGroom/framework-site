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
 * "Download on the App Store" link. Shows Apple's official badge when it is
 * in the theme (assets/img/app-store-badge.svg, black, from Apple's
 * marketing tools); until then a plain button in the site's own style.
 *
 * @param string $context Extra class, e.g. 'is-on-navy' for the footer.
 */
function framework_app_store_link( string $context = '' ): string {
    $badge = get_template_directory() . '/assets/img/app-store-badge.svg';
    $class = trim( 'c-appstore ' . $context );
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
