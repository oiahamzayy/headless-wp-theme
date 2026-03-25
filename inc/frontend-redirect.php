<?php
/**
 * Frontend redirect — send all non-admin, non-API, non-cron requests
 * to the decoupled frontend URL.
 *
 * Set HEADLESS_FRONTEND_URL in wp-config.php:
 *   define( 'HEADLESS_FRONTEND_URL', 'https://yourfrontend.com' );
 *
 * If HEADLESS_FRONTEND_URL is not defined, the WordPress admin is still
 * accessible but the theme renders a plain message instead of a blank page.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'headless_wp_redirect_to_frontend', 1 );

/**
 * Redirect public-facing requests to the frontend app.
 */
function headless_wp_redirect_to_frontend(): void {
    // Preserve admin, REST API, AJAX, and WP-Cron access.
    if (
        is_admin()
        || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
        || ( defined( 'DOING_AJAX' ) && DOING_AJAX )
        || ( defined( 'DOING_CRON' ) && DOING_CRON )
    ) {
        return;
    }

    if ( ! defined( 'HEADLESS_FRONTEND_URL' ) ) {
        return;
    }

    $path        = parse_url( home_url( $GLOBALS['wp']->request ?? '' ), PHP_URL_PATH ) ?: '/';
    $query       = $_SERVER['QUERY_STRING'] ?? '';
    $destination = untrailingslashit( HEADLESS_FRONTEND_URL ) . $path . ( $query ? '?' . $query : '' );

    wp_redirect( esc_url_raw( $destination ), 301 );
    exit;
}
