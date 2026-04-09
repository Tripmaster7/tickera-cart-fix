<?php
/**
 * Plugin Name: Tickera Cart Fix for Subscribers
 * Description: Fixes cart update issue for WordPress subscribers by redirecting cart form submissions to the frontend instead of wp-admin/admin-post.php.
 * Version: 1.0.0
 * Author: Tripmaster7 & GitHub Copilot
 * Requires Plugins: tickera-event-ticketing-system
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The Tickera cart form submits to wp-admin/admin-post.php, which can be
 * blocked for non-admin logged-in users (subscribers) by security plugins,
 * themes, or WordPress hardening configurations.
 *
 * Since Tickera already hooks update_cart() to wp_loaded (which fires on
 * all page loads, including frontend), the form can safely submit to the
 * cart page itself. This plugin rewrites the form action URL in the
 * rendered cart output to use the current page URL instead of admin-post.php.
 */

add_action( 'wp', 'tickera_cart_fix_init' );

function tickera_cart_fix_init() {

    // Only act on frontend requests where Tickera is active.
    if ( is_admin() || ! class_exists( '\Tickera\TC' ) ) {
        return;
    }

    // Buffer the page output so we can rewrite the cart form action.
    add_action( 'template_redirect', 'tickera_cart_fix_start_buffer', 1 );
}

function tickera_cart_fix_start_buffer() {
    ob_start( 'tickera_cart_fix_replace_action' );
}

/**
 * Replace the cart form action URL from admin-post.php to the current page.
 *
 * Only targets the specific Tickera cart form (id="tickera_cart") to avoid
 * unintended side effects on other forms.
 */
function tickera_cart_fix_replace_action( $html ) {

    if ( false === strpos( $html, 'id="tickera_cart"' ) ) {
        return $html;
    }

    $admin_post_url = esc_url( admin_url( 'admin-post.php' ) );

    // Match the exact Tickera cart form and replace only its action attribute.
    $search  = '<form id="tickera_cart" method="post" class="tickera" name="tickera_cart" action="' . $admin_post_url . '">';
    $replace = '<form id="tickera_cart" method="post" class="tickera" name="tickera_cart" action="">';

    $html = str_replace( $search, $replace, $html );

    return $html;
}
