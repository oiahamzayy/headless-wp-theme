<?php
/**
 * Headless WP Theme — index.php
 *
 * This file intentionally outputs nothing. All public traffic is redirected
 * to the decoupled frontend in inc/frontend-redirect.php.
 *
 * If HEADLESS_FRONTEND_URL is not defined (e.g. during development),
 * a plain informational message is shown instead.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body>
<p style="font-family:monospace;padding:2rem;">
    <?php esc_html_e( 'This is a headless WordPress installation. Set HEADLESS_FRONTEND_URL in wp-config.php to redirect public traffic to your frontend.', 'headless-wp' ); ?>
</p>
<?php wp_footer(); ?>
</body>
</html>
