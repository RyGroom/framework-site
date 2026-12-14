<?php

/**
 * Checkout and order-received presentation (CHECKOUT_FIXES.md, frames 72g/72h).
 *
 * Checkout is WooCommerce's Checkout block, so it's shaped from here rather
 * than by template overrides: the page title and a "$0.00 today" line come
 * from the cart, the block's wording is overridden through WordPress's
 * script translations, a small checkout filter renames the plan line and the
 * button, Stripe's card fields get the site's look through the gateway's
 * appearance setting, and the rest is CSS (_woocommerce.scss). Payment
 * processing is untouched. Order received is a template override
 * (woocommerce/checkout/thankyou.php) using the helpers at the bottom.
 */

/**
 * The subscription in the cart, for the header line, button and terms.
 *
 * @return array{name:string, trial:bool, trial_text:string, today:string, recurring:string, first_charge:?int}|null
 */
function framework_checkout_plan(): ?array {
    if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() || ! class_exists( 'WC_Subscriptions_Product' ) ) {
        return null;
    }

    foreach ( WC()->cart->get_cart() as $item ) {
        $product = $item['data'] ?? null;
        if ( ! $product || ! WC_Subscriptions_Product::is_subscription( $product ) ) {
            continue;
        }

        $trial_length = (int) WC_Subscriptions_Product::get_trial_length( $product );
        $trial_period = (string) WC_Subscriptions_Product::get_trial_period( $product );
        $first        = WC_Subscriptions_Product::get_first_renewal_payment_date( $product, '', 'site' );
        $period       = (string) WC_Subscriptions_Product::get_period( $product );
        $interval     = max( 1, (int) WC_Subscriptions_Product::get_interval( $product ) );
        $trial_months = $trial_length > 0 && $trial_period === 'month' ? $trial_length : 0;

        // A free-months code (100% off a number of payments, or every one).
        // With a trial, checkout charges nothing, so all its payments are
        // renewals after the trial; without one, today's payment is the first.
        $free_payments = framework_checkout_free_payments();
        $forever       = $free_payments === 0;
        $paid_from     = $first ? strtotime( $first ) : null;
        $free_months   = $trial_months;
        if ( $free_payments > 0 && $period !== '' ) {
            $base      = $trial_length > 0 && $paid_from ? $paid_from : time();
            $paid_from = strtotime( '+' . ( $free_payments * $interval ) . ' ' . $period, $base );
            $free_months += $period === 'month' ? $free_payments * $interval : 0;
        }

        return [
            'name'         => $product->get_name() . ' plan',
            'trial'        => $trial_length > 0,
            'trial_text'   => framework_trial_text( $trial_length, $trial_period ),
            'today'        => framework_plain_price( (float) WC()->cart->get_total( 'edit' ) ),
            'recurring'    => framework_plain_price( (float) WC_Subscriptions_Product::get_price( $product ) )
                . framework_period_suffix( (int) WC_Subscriptions_Product::get_interval( $product ), (string) WC_Subscriptions_Product::get_period( $product ) ),
            'first_charge' => $first ? strtotime( $first ) : null,
            // When the first full-price charge happens, counting a free-months code.
            'paid_from'    => $forever ? null : $paid_from,
            'free_months'  => $free_months,
            'forever'      => $forever,
            // A lower price for some payments (a partial recurring code).
            'discount'     => framework_checkout_discount( $product, $period, $interval ),
        ];
    }

    return null;
}

/**
 * A code in the cart that lowers the plan's price for a number of payments
 * without making them free (tools/coupon-crew-3mo-2026-12.php): the
 * lowered price, as "$99.99/month", and how many months it lasts. Null with
 * no such code, or one that's for every payment. Like a free-months code,
 * with a trial its payments are the renewals after it; without one, today's
 * payment is the first.
 *
 * @return array{price:string, months:int}|null
 */
function framework_checkout_discount( WC_Product $product, string $period, int $interval ): ?array {
    if ( ! WC()->cart || $period !== 'month' ) {
        return null;
    }

    $base = (float) WC_Subscriptions_Product::get_price( $product );
    foreach ( WC()->cart->get_applied_coupons() as $code ) {
        $coupon   = new WC_Coupon( $code );
        $type     = $coupon->get_discount_type();
        $amount   = (float) $coupon->get_amount();
        $payments = (int) $coupon->get_meta( '_wcs_number_payments' );
        $ids      = $coupon->get_product_ids();
        if ( $payments < 1 || ( $ids && ! in_array( $product->get_id(), $ids, true ) ) ) {
            continue;
        }
        $price = match ( true ) {
            $type === 'recurring_fee'                      => max( 0, $base - $amount ),
            $type === 'recurring_percent' && $amount < 100 => $base * ( 1 - $amount / 100 ),
            default                                        => null,
        };
        if ( $price === null ) {
            continue;
        }

        return [
            'price'    => framework_plain_price( round( $price, 2 ) ) . framework_period_suffix( $interval, $period ),
            'months'   => $payments * $interval,
            'interval' => $interval,
        ];
    }

    return null;
}

/**
 * The rows under Due today saying what's charged after today, when a code
 * changes it: a lower-price code's run ("3 months from January 14, 2027,
 * $69/month") and the plan's own price after it; a free-months code's
 * first full price. Each row is [label, price]. Empty without such a code:
 * Subscriptions' own "From <date> $149/month" row says it then.
 *
 * @return array<int, array{0:string, 1:string}>
 */
function framework_checkout_schedule( array $plan ): array {
    $first = $plan['first_charge'];
    $d     = $plan['discount'];
    if ( $d && $first ) {
        // With a trial every lower payment is a renewal; without one today's is the first.
        $left = $plan['trial'] ? $d['months'] : $d['months'] - $d['interval'];
        $rows = [];
        if ( $left > 0 ) {
            $rows[] = [
                $left === 1
                    /* translators: %s: date */
                    ? sprintf( __( '1 month from %s', 'framework' ), wp_date( 'F j, Y', $first ) )
                    /* translators: 1: months, 2: date */
                    : sprintf( __( '%1$d months from %2$s', 'framework' ), $left, wp_date( 'F j, Y', $first ) ),
                $d['price'],
            ];
        }
        /* translators: %s: date */
        $rows[] = [ sprintf( __( 'From %s', 'framework' ), wp_date( 'F j, Y', strtotime( '+' . $left . ' months', $first ) ) ), $plan['recurring'] ];

        return $rows;
    }

    if ( ! $plan['forever'] && $plan['paid_from'] && (int) ( framework_checkout_free_payments() ?? 0 ) > 0 ) {
        /* translators: %s: date */
        return [ [ sprintf( __( 'From %s', 'framework' ), wp_date( 'F j, Y', $plan['paid_from'] ) ), $plan['recurring'] ] ];
    }

    return [];
}

/**
 * How many payments a free-months code in the cart covers: null with no
 * such code, 0 when it covers every payment (lifetime), else the count. A
 * free-months code is a 100% recurring discount (see tools/coupon-*.php
 * and tools/pricing-2026-11.php).
 */
function framework_checkout_free_payments(): ?int {
    if ( ! WC()->cart ) {
        return null;
    }

    foreach ( WC()->cart->get_applied_coupons() as $code ) {
        $coupon = new WC_Coupon( $code );
        if ( $coupon->get_discount_type() !== 'recurring_percent' || (float) $coupon->get_amount() < 100 ) {
            continue;
        }

        return (int) $coupon->get_meta( '_wcs_number_payments' ); // '' (every payment) reads as 0
    }

    return null;
}

/**
 * The free-months or lower-price code in the cart, or null, when it takes
 * nothing off today (the first month is the trial). WooCommerce doesn't show such a coupon as
 * one to remove, so the checkout does. With money off today it shows its own.
 */
function framework_checkout_free_code(): ?string {
    if ( ! WC()->cart || (float) WC()->cart->get_discount_total() > 0 ) {
        return null;
    }

    // A lower-price code during the trial takes nothing off today either.
    foreach ( WC()->cart->get_applied_coupons() as $code ) {
        $coupon = new WC_Coupon( $code );
        if ( in_array( $coupon->get_discount_type(), [ 'recurring_percent', 'recurring_fee' ], true ) ) {
            return strtoupper( $code );
        }
    }

    return null;
}

/**
 * The checkout's words for what's in the cart: page title, the line under
 * it, the button, the terms line, and the plan line's "first month free".
 * Worked out again whenever the cart changes (a code applied or removed),
 * through the Store API, so the page never has to reload.
 *
 * @return array{title:string, lead:string, button:string, terms:string, item:string, free_code?:bool, schedule?:array}|null
 */
function framework_checkout_texts(): ?array {
    $plan = framework_checkout_plan();
    if ( ! $plan ) {
        return null;
    }

    if ( $plan['forever'] ) {
        return [
            'code'   => framework_checkout_free_code(),
            'title'  => __( 'Start Framework free', 'framework' ),
            /* translators: %s: plan */
            'lead'   => sprintf( __( '%s — free for good', 'framework' ), $plan['name'] ),
            'button' => __( 'Start free', 'framework' ),
            'terms'  => 'By continuing you agree to the %1$s and %2$s.',
            'item'   => __( 'free for good', 'framework' ),
        ];
    }

    $months = (int) $plan['free_months'];
    if ( $months > 0 || $plan['trial'] ) {
        [ $title, $button ] = match ( true ) {
            $months === 12 => [ __( 'Start your free year', 'framework' ), __( 'Start free year', 'framework' ) ],
            $months > 1    => [
                /* translators: %d: number of months */
                sprintf( __( 'Start your %d free months', 'framework' ), $months ),
                /* translators: %d: number of months */
                sprintf( __( 'Start %d free months', 'framework' ), $months ),
            ],
            default        => [ __( 'Start your free month', 'framework' ), __( 'Start free month', 'framework' ) ],
        };
        $from = $plan['paid_from'];
        $item = match ( true ) {
            $months === 12 => __( 'first year free', 'framework' ),
            /* translators: %d: number of months */
            $months > 1    => sprintf( __( 'first %d months free', 'framework' ), $months ),
            $months === 1  => __( 'first month free', 'framework' ),
            default        => $plan['trial_text'],
        };

        return [
            // Subscriptions' "From <next payment> $0.00/month" row reads as the
            // price while a free-months code covers that payment; the lead says it.
            'free_code' => (int) ( framework_checkout_free_payments() ?? 0 ) > 0,
            'code'      => framework_checkout_free_code(),
            'title'  => $title,
            // With a lower-price code the dates are under Due today (schedule).
            'lead'   => $from && $plan['discount']
                ? sprintf(
                    /* translators: 1: plan, 2: today's total, 3: lowered price, 4: months */
                    __( '%1$s — %2$s today, then %3$s for %4$d months', 'framework' ),
                    $plan['name'], $plan['today'], $plan['discount']['price'], $plan['discount']['months']
                )
                : ( $from
                ? sprintf(
                    /* translators: 1: plan, 2: today's total, 3: recurring price, 4: date */
                    __( '%1$s — %2$s today, then %3$s from %4$s', 'framework' ),
                    $plan['name'], $plan['today'], $plan['recurring'], wp_date( 'M j, Y', $from )
                )
                : sprintf( __( '%1$s — %2$s today', 'framework' ), $plan['name'], $plan['today'] ) ),
            'schedule' => framework_checkout_schedule( $plan ),
            'button' => $button,
            'terms'  => $from
                ? sprintf( "Cancel any time before %s and you won't be charged. By continuing you agree to the %%1\$s and %%2\$s.", wp_date( 'M j', $from ) )
                : 'By continuing you agree to the %1$s and %2$s.',
            'item'   => $item,
        ];
    }

    return [
        'title'  => __( 'Start your subscription', 'framework' ),
        'lead'   => $plan['discount']
            /* translators: 1: plan, 2: lowered price, 3: months, 4: recurring price */
            ? sprintf( __( '%1$s — %2$s for %3$d months, then %4$s, starting today', 'framework' ), $plan['name'], $plan['discount']['price'], $plan['discount']['months'], $plan['recurring'] )
            : sprintf( __( '%1$s — %2$s, starting today', 'framework' ), $plan['name'], $plan['recurring'] ),
        'schedule' => framework_checkout_schedule( $plan ),
        'button' => __( 'Start subscription', 'framework' ),
        'terms'  => 'By continuing you agree to the %1$s and %2$s.',
        'item'   => '',
    ];
}

// The same words with the cart, so a code applied at checkout changes them in place.
// WooCommerce's blocks are loaded before the theme, so this usually runs at once.
function framework_register_checkout_texts(): void {
    if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
        return;
    }

    woocommerce_store_api_register_endpoint_data( [
        'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
        'namespace'       => 'framework',
        'data_callback'   => fn () => framework_checkout_texts() ?? [],
        'schema_callback' => fn () => [
            'title'  => [ 'type' => 'string', 'readonly' => true ],
            'lead'   => [ 'type' => 'string', 'readonly' => true ],
            'button' => [ 'type' => 'string', 'readonly' => true ],
            'terms'  => [ 'type' => 'string', 'readonly' => true ],
            'item'   => [ 'type' => 'string', 'readonly' => true ],
        ],
        'schema_type'     => ARRAY_A,
    ] );
}
if ( did_action( 'woocommerce_blocks_loaded' ) ) {
    framework_register_checkout_texts();
} else {
    add_action( 'woocommerce_blocks_loaded', 'framework_register_checkout_texts' );
}

/** "$99.99" — wc_price without its markup. */
function framework_plain_price( float $amount ): string {
    return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
}

/** "/month", or " every 3 months". */
function framework_period_suffix( int $interval, string $period ): string {
    if ( $period === '' ) {
        return '';
    }

    return $interval <= 1 ? '/' . $period : sprintf( ' every %d %ss', $interval, $period );
}

/** "first month free", "first 14 days free", or ''. */
function framework_trial_text( int $length, string $period ): string {
    if ( $length <= 0 || $period === '' ) {
        return '';
    }

    return $length === 1 ? "first $period free" : sprintf( 'first %d %ss free', $length, $period );
}

/** The checkout form itself (not order received or order pay). */
function framework_is_checkout_form(): bool {
    return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url();
}

// ── Page title ─────────────────────────────────────────────────────────────
// page.php prints this as the page's h1; '' hides it.
add_filter( 'framework_page_title', function ( string $title ): string {
    if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
        return ''; // The template has its own "You're all set".
    }

    if ( framework_is_checkout_form() && ( $texts = framework_checkout_texts() ) ) {
        return $texts['title'];
    }

    return $title;
} );

// The line under the title: says up front that nothing is charged today.
add_filter( 'render_block_woocommerce/checkout', function ( string $content ): string {
    $texts = framework_checkout_texts();
    if ( ! $texts ) {
        return $content;
    }

    $code = $texts['code'] ?? null;

    return '<p class="c-checkout-lead">' . esc_html( $texts['lead'] ) . '</p>'
        . '<p class="c-checkout-code"' . ( $code ? '' : ' hidden' ) . '>Code <strong class="c-checkout-code__name">' . esc_html( (string) $code ) . '</strong> applied. '
        . '<button type="button" class="c-checkout-code__remove">Remove</button></p>'
        . framework_checkout_account_notice() . $content;
} );

/**
 * A shop admin who came from the app isn't signed out (see the init hook in
 * inc/woocommerce.php), so say whose account this purchase goes on.
 */
function framework_checkout_account_notice(): string {
    if ( ! is_user_logged_in() || ! current_user_can( 'manage_woocommerce' ) || framework_store_ref() === ''
        || framework_store_expected_customer() === get_current_user_id() ) {
        return '';
    }

    return sprintf(
        '<p class="c-store-signin woocommerce-info">%s <a href="%s">%s</a></p>',
        esc_html( sprintf(
            /* translators: %s: the signed-in account's email */
            __( "You're signed in to the store as %s, so this subscription will go on that account.", 'framework' ),
            wp_get_current_user()->user_email
        ) ),
        esc_url( wc_logout_url( home_url( '/pricing/' ) ) ),
        esc_html__( 'Sign out to use a different email', 'framework' )
    );
}

// ── Fields ─────────────────────────────────────────────────────────────────
// The store never uses a phone number, and a note means nothing on a
// subscription. (The block checkout reads the phone setting from this option.)
add_filter( 'pre_option_woocommerce_checkout_phone_field', fn () => 'hidden' );
add_filter( 'render_block_woocommerce/checkout-order-note-block', '__return_empty_string' );

// ── Wording ────────────────────────────────────────────────────────────────
// The block's strings are ordinary script translations, so they're replaced
// before the checkout scripts load. Only the checkout form gets these.
add_action( 'wp_enqueue_scripts', function (): void {
    if ( ! framework_is_checkout_form() ) {
        return;
    }

    $texts = framework_checkout_texts();

    $woocommerce = [
        'Contact information' => 'Contact',
        'Payment options'     => 'Card',
        'Or continue below'   => 'or pay with a card',
        'Add coupons'         => 'Have a coupon?',
    ];
    $subscriptions = [
        'Total due today'         => 'Due today',
        'Starting: %1$s'          => 'From %1$s',
        // Set after the price by the CSS: "$99.99" + "/month".
        'Monthly recurring total' => '/month',
        'Yearly recurring total'  => '/year',
        'Weekly recurring total'  => '/week',
        'Daily recurring total'   => '/day',
    ];

    if ( $texts ) {
        $woocommerce['By proceeding with your purchase you agree to our %1$s and %2$s'] = $texts['terms'];
    }

    $data = static function ( array $strings, string $domain ): array {
        $out = [ '' => [ 'domain' => $domain, 'lang' => 'en' ] ];
        foreach ( $strings as $from => $to ) {
            $out[ $from ] = [ $to ];
        }
        return $out;
    };

    wp_add_inline_script(
        'wp-i18n',
        sprintf(
            'wp.i18n.setLocaleData(%s,"woocommerce");wp.i18n.setLocaleData(%s,"woocommerce-subscriptions");',
            wp_json_encode( $data( $woocommerce, 'woocommerce' ) ),
            wp_json_encode( $data( $subscriptions, 'woocommerce-subscriptions' ) )
        )
    );

    // The plan line in the summary: "Crew plan — first month free". Its own
    // handle, so it declares the checkout API it uses.
    wp_register_script( 'framework-checkout', false, [ 'wc-blocks-checkout' ], null, true );
    wp_enqueue_script( 'framework-checkout' );
    wp_add_inline_script(
        'framework-checkout',
        <<<'JS'
(function () {
    var api = window.wc && window.wc.blocksCheckout;
    if (!api || !api.registerCheckoutFilters) { return; }
    api.registerCheckoutFilters('framework', {
        itemName: function (name, extensions, args) {
            var s = extensions && extensions.subscriptions;
            if (!args || args.context !== 'summary' || !s || !s.billing_period) { return name; }
            var trial = '', t = words();
            if (t) {
                trial = t.item;
            } else if (s.trial_length > 0 && s.trial_period) {
                trial = s.trial_length === 1 ? 'first ' + s.trial_period + ' free' : 'first ' + s.trial_length + ' ' + s.trial_period + 's free';
            }
            return name + ' plan' + (trial ? ' — ' + trial : '');
        },
        // Subscriptions' own filter returns a fixed setting, so that's kept current too (below).
        placeOrderButtonLabel: function (label) {
            var t = words();
            return t && t.button ? t.button : label;
        }
    });

    // A code applied or removed at checkout: the title, the line under it,
    // the button and the terms follow (framework_checkout_texts()).
    var TERMS = 'By proceeding with your purchase you agree to our %1$s and %2$s';
    var last = null;
    function words() {
        var store = window.wp && wp.data && wp.data.select('wc/store/cart');
        var cart = store && store.getCartData();
        var t = cart && cart.extensions && cart.extensions.framework;
        return t && t.title ? t : null;
    }
    function follow() {
        var t = words();
        var key = t ? JSON.stringify(t) : null;
        if (!t || key === last) { return; }
        last = key;

        document.body.classList.toggle('c-free-code', !!t.free_code);

        codeLines(t.code);
        scheduleRows(t.schedule);

        var title = document.querySelector('.c-content__title');
        if (title) { title.textContent = t.title; }
        var lead = document.querySelector('.c-checkout-lead');
        if (lead) { lead.textContent = t.lead; }

        var settings = window.wcSettings && wcSettings.subscriptions_data;
        if (settings) {
            settings.place_order_override = t.button;
        }

        if (window.wp && wp.i18n) {
            var data = {};
            data[TERMS] = [t.terms];
            wp.i18n.setLocaleData(data, 'woocommerce');

            // The block only re-reads it when it next redraws, so the words on
            // screen change now too: just the "Cancel any time before…" opening,
            // leaving the agreement and its links as they are.
            var label = document.querySelector('.wc-block-checkout__terms .wc-block-components-checkbox__label')
                || document.querySelector('.wc-block-checkout__terms');
            var first = label && label.firstChild;
            if (first && first.nodeType === 3) {
                var opening = t.terms.split('By continuing')[0];
                first.data = opening + first.data.replace(/^Cancel any time before .*? charged\. /, '');
            }
        }
        var button = document.querySelector('.wc-block-components-checkout-place-order-button__text');
        if (button && t.button) { button.textContent = t.button; }
    }
    // The code line sits under the lead and again under the coupon link, where
    // the code was typed. The second is added to the block, so it's put back
    // whenever the block redraws without it.
    var currentCode = null;
    function codeLines(code) {
        currentCode = code || null;
        var form = document.querySelector('.wp-block-woocommerce-checkout-order-summary-coupon-form-block');
        if (form && !form.querySelector('.c-checkout-code')) {
            var top = document.querySelector('.c-checkout-code');
            if (top) {
                var copy = top.cloneNode(true);
                copy.classList.add('c-checkout-code--summary');
                form.appendChild(copy);
            }
        }
        document.querySelectorAll('.c-checkout-code').forEach(function (line) {
            line.hidden = !currentCode;
            line.setAttribute('data-code', currentCode || '');
            var name = line.querySelector('.c-checkout-code__name');
            if (name) { name.textContent = currentCode || ''; }
        });
    }
    // What's charged after today, under Due today, when a code changes it
    // (framework_checkout_schedule()). It stands in for Subscriptions' own
    // "From <date>" row, and is put back whenever the block redraws without it.
    var currentRows = [];
    function scheduleRows(rows) {
        currentRows = Array.isArray(rows) ? rows : [];
        document.body.classList.toggle('c-has-schedule', currentRows.length > 0);
        var old = document.querySelector('.c-checkout-schedule');
        var due = document.querySelector('.wc-block-components-totals-footer-item');
        var key = JSON.stringify(currentRows);
        if (old && old.getAttribute('data-rows') === key && old.previousElementSibling === due) { return; }
        if (old) { old.remove(); }
        if (!currentRows.length || !due) { return; }
        var list = document.createElement('div');
        list.className = 'c-checkout-schedule';
        list.setAttribute('data-rows', key);
        currentRows.forEach(function (row) {
            var line = document.createElement('p');
            line.className = 'c-checkout-schedule__row';
            var label = document.createElement('span');
            label.textContent = row[0];
            var price = document.createElement('span');
            price.className = 'c-checkout-schedule__price';
            price.textContent = row[1];
            line.appendChild(label);
            line.appendChild(price);
            list.appendChild(line);
        });
        due.insertAdjacentElement('afterend', list);
    }
    if (window.wp && wp.data && wp.data.subscribe) {
        wp.data.subscribe(follow);
        wp.data.subscribe(function () { if (currentCode !== null) { codeLines(currentCode); } });
        wp.data.subscribe(function () { if (currentRows.length) { scheduleRows(currentRows); } });
    }

    // The code's first month is the trial, so WooCommerce shows no coupon to
    // take off (it saves nothing today). The line under the lead does it instead.
    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('.c-checkout-code__remove');
        if (!btn) { return; }
        var line = btn.closest('.c-checkout-code');
        var code = line && (line.getAttribute('data-code') || (line.querySelector('.c-checkout-code__name') || {}).textContent);
        var cart = window.wp && wp.data && wp.data.dispatch('wc/store/cart');
        if (!code || !cart || !cart.removeCoupon) { return; }
        btn.disabled = true;
        Promise.resolve(cart.removeCoupon(code.toLowerCase())).finally(function () { btn.disabled = false; });
    });
})();
JS
    );
}, 20 );

// The button. Subscriptions sets it for subscription carts (block checkout
// reads it from there), so it's changed through Subscriptions' own filter.
add_filter( 'wcs_place_subscription_order_text', function ( $text ) {
    $texts = framework_checkout_texts();

    return $texts ? $texts['button'] : $text;
} );

// ── Stripe card fields ─────────────────────────────────────────────────────
// They're inside Stripe's iframe, out of reach of CSS. The gateway takes an
// appearance for the block checkout; without one it guesses from the page,
// which is where the pale yellow borders came from.
add_filter( 'wc_stripe_upe_params', function ( array $params ): array {
    $params['blocksAppearance'] = [
        'theme'     => 'stripe',
        'labels'    => 'above',
        'variables' => [
            'fontFamily'           => 'Barlow, system-ui, sans-serif',
            'fontSizeBase'         => '16px',
            'colorPrimary'         => '#1f5fd1',
            'colorText'            => '#18202b',
            'colorTextSecondary'   => '#3b4f6e',
            'colorTextPlaceholder' => '#4a5565',
            'colorBackground'      => '#ffffff',
            'colorDanger'          => '#8a3d07', // no red in the brand: the app's amber text
            'borderRadius'         => '0px',
            'spacingUnit'          => '4px',
        ],
        'rules'     => [
            '.Input'          => [ 'border' => '1px solid rgba(24,32,43,.25)', 'boxShadow' => 'none', 'padding' => '14px 13px', 'fontSize' => '16px' ],
            '.Input:focus'    => [ 'border' => '1px solid rgba(24,32,43,.4)', 'boxShadow' => '0 0 0 2px #1f5fd1' ],
            // The site's form-label style: the app's, Barlow 600 in sentence case.
            '.Label'          => [ 'fontFamily' => 'Barlow, system-ui, sans-serif', 'fontSize' => '15px', 'fontWeight' => '600', 'color' => '#18202b' ],
            '.Tab'            => [ 'border' => '1px solid rgba(24,32,43,.25)', 'boxShadow' => 'none' ],
            '.Tab--selected'  => [ 'border' => '1px solid #163a78', 'boxShadow' => '0 0 0 1px #163a78' ],
            '.Error'          => [ 'fontSize' => '14px' ],
        ],
    ];

    return $params;
} );

// Lets the gateway hand Barlow (from Google Fonts) to the card fields.
add_filter( 'wc_stripe_upe_permitted_font_domains', function ( $domains ) {
    return array_merge( (array) $domains, [ 'fonts.googleapis.com' ] );
} );

// ── Order received helpers (woocommerce/checkout/thankyou.php) ──────────────

/** The subscription an order started, if any. */
function framework_order_subscription( WC_Order $order ): ?WC_Subscription {
    if ( ! function_exists( 'wcs_get_subscriptions_for_order' ) ) {
        return null;
    }

    $subscriptions = wcs_get_subscriptions_for_order( $order, [ 'order_type' => [ 'parent', 'renewal' ] ] );

    return $subscriptions ? reset( $subscriptions ) : null;
}

/** "Visa ending 4242" from the saved Stripe card, or the method's title. */
function framework_order_card_label( WC_Order $order, ?WC_Subscription $subscription ): string {
    $source = '';
    foreach ( array_filter( [ $subscription, $order ] ) as $object ) {
        $source = (string) $object->get_meta( '_stripe_source_id' );
        if ( $source !== '' ) {
            break;
        }
    }

    if ( $source !== '' && $order->get_customer_id() ) {
        foreach ( WC_Payment_Tokens::get_customer_tokens( $order->get_customer_id() ) as $token ) {
            if ( $token->get_token() === $source && method_exists( $token, 'get_last4' ) ) {
                $brand = method_exists( $token, 'get_card_type' ) ? wc_get_credit_card_type_label( $token->get_card_type() ) : '';
                return trim( sprintf( '%s ending %s', $brand ?: __( 'Card', 'framework' ), $token->get_last4() ) );
            }
        }
    }

    return $order->get_payment_method_title();
}

/** "(724) 759-0223" for a 10-digit US number, otherwise as entered. */
function framework_format_phone( string $phone ): string {
    $digits = preg_replace( '/\D+/', '', $phone );
    if ( strlen( $digits ) === 11 && $digits[0] === '1' ) {
        $digits = substr( $digits, 1 );
    }

    return strlen( $digits ) === 10
        ? sprintf( '(%s) %s-%s', substr( $digits, 0, 3 ), substr( $digits, 3, 3 ), substr( $digits, 6 ) )
        : $phone;
}

// The template prints its own summary, so WooCommerce's order and related-
// subscription tables, and Subscriptions' "will be activated" note, stay off.
add_action( 'woocommerce_thankyou', function (): void {
    remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );
    if ( class_exists( 'WC_Subscriptions_Order' ) ) {
        remove_action( 'woocommerce_thankyou', [ 'WC_Subscriptions_Order', 'subscription_thank_you' ] );
    }
}, 0 );
