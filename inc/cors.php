<?php
/**
 * CORS configuration for the headless setup.
 *
 * Whitelists configured origins and sets proper preflight headers.
 * Configure allowed origins in wp-config.php:
 *
 *   define( 'HEADLESS_FRONTEND_URL', 'https://yourfrontend.com' );
 *
 * Or filter `headless_wp_allowed_origins` for multiple origins.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'headless_wp_send_cors_headers' );
add_action( 'rest_api_init', 'headless_wp_send_cors_headers' );

/**
 * Add CORS response headers for allowed origins.
 */
function headless_wp_send_cors_headers(): void {
    $origin  = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowed = headless_wp_get_allowed_origins();

    if ( ! $origin || ! in_array( $origin, $allowed, true ) ) {
        return;
    }

    header( 'Access-Control-Allow-Origin: ' . esc_url_raw( $origin ) );
    header( 'Access-Control-Allow-Credentials: true' );
    header( 'Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS' );
    header( 'Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce' );
    header( 'Vary: Origin' );

    // Handle OPTIONS preflight.
    if ( 'OPTIONS' === strtoupper( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
        header( 'HTTP/1.1 204 No Content' );
        exit;
    }
}

/**
 * Return the list of allowed CORS origins.
 *
 * @return string[]
 */
function headless_wp_get_allowed_origins(): array {
    $origins = [];

    if ( defined( 'HEADLESS_FRONTEND_URL' ) ) {
        $origins[] = untrailingslashit( HEADLESS_FRONTEND_URL );
    }

    // Always allow local development.
    $origins[] = 'http://localhost:3000';
    $origins[] = 'http://localhost:3001';

    return apply_filters( 'headless_wp_allowed_origins', $origins );
}
