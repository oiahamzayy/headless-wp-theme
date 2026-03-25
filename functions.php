<?php
/**
 * Headless WP Theme — functions.php
 *
 * Bootstraps all theme modules. Each concern is isolated in /inc/ files.
 */

defined( 'ABSPATH' ) || exit;

define( 'HEADLESS_WP_VERSION', '1.0.0' );
define( 'HEADLESS_WP_PATH', get_template_directory() );
define( 'HEADLESS_WP_URL', get_template_directory_uri() );

// Load modules.
foreach ( [
    'inc/cors.php',
    'inc/rest-api.php',
    'inc/seo-meta.php',
    'inc/frontend-redirect.php',
    'inc/menus.php',
] as $file ) {
    require_once HEADLESS_WP_PATH . '/' . $file;
}

/**
 * Minimal theme support — only what the REST API and admin need.
 */
add_action( 'after_setup_theme', function () {
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'title-tag' );
    add_theme_support( 'custom-logo' );
    add_theme_support( 'html5', [ 'script', 'style' ] );

    register_nav_menus( [
        'primary'  => __( 'Primary Navigation', 'headless-wp' ),
        'footer'   => __( 'Footer Navigation', 'headless-wp' ),
        'social'   => __( 'Social Links', 'headless-wp' ),
    ] );
} );

/**
 * Enqueue nothing on the frontend — this theme drives a headless setup.
 */
add_action( 'wp_enqueue_scripts', function () {
    wp_dequeue_style( 'wp-block-library' );
    wp_dequeue_style( 'classic-theme-styles' );
} );
