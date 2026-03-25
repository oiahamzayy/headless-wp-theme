<?php
/**
 * REST API extensions for the headless theme.
 *
 * - Registers custom fields on core endpoints (post, page, user)
 * - Exposes nav menu data via a custom endpoint
 * - Exposes site settings via a custom endpoint
 * - Registers ACF-style custom fields for headless consumption
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'headless_wp_register_rest_fields' );
add_action( 'rest_api_init', 'headless_wp_register_custom_routes' );

/**
 * Extend core REST endpoints with fields the frontend needs.
 */
function headless_wp_register_rest_fields(): void {
    // Featured image as a direct URL on posts and pages.
    foreach ( [ 'post', 'page' ] as $type ) {
        register_rest_field( $type, 'featured_image_url', [
            'get_callback' => function ( array $post_arr ): ?string {
                $id = (int) $post_arr['featured_media'];
                return $id ? wp_get_attachment_image_url( $id, 'full' ) : null;
            },
            'schema' => [
                'type'        => 'string',
                'format'      => 'uri',
                'description' => 'Full URL to the featured image.',
                'context'     => [ 'view' ],
            ],
        ] );

        // Yoast SEO meta (if Yoast active).
        register_rest_field( $type, 'seo', [
            'get_callback' => function ( array $post_arr ): array {
                return headless_wp_get_seo_data( $post_arr['id'] );
            },
            'schema' => [
                'type'        => 'object',
                'description' => 'SEO meta fields.',
                'context'     => [ 'view' ],
            ],
        ] );

        // Reading time estimate.
        register_rest_field( $type, 'reading_time_minutes', [
            'get_callback' => function ( array $post_arr ): int {
                $words_per_minute = 200;
                $word_count       = str_word_count( wp_strip_all_tags( $post_arr['content']['rendered'] ?? '' ) );
                return (int) ceil( $word_count / $words_per_minute );
            },
            'schema' => [
                'type'        => 'integer',
                'description' => 'Estimated reading time in minutes.',
                'context'     => [ 'view' ],
            ],
        ] );
    }

    // Avatar URL on users.
    register_rest_field( 'user', 'avatar_url', [
        'get_callback' => fn( array $user ) => get_avatar_url( $user['id'], [ 'size' => 96 ] ),
        'schema'       => [ 'type' => 'string', 'format' => 'uri', 'context' => [ 'view' ] ],
    ] );
}

/**
 * Register custom REST routes for headless data needs.
 */
function headless_wp_register_custom_routes(): void {
    // Site-wide settings.
    register_rest_route( 'headless/v1', '/settings', [
        'methods'             => \WP_REST_Server::READABLE,
        'callback'            => 'headless_wp_settings_endpoint',
        'permission_callback' => '__return_true',
    ] );

    // Navigation menus as structured data.
    register_rest_route( 'headless/v1', '/menus/(?P<location>[a-zA-Z0-9_-]+)', [
        'methods'             => \WP_REST_Server::READABLE,
        'callback'            => 'headless_wp_menu_endpoint',
        'permission_callback' => '__return_true',
        'args'                => [
            'location' => [
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_key',
                'validate_callback' => fn( $v ) => array_key_exists( $v, get_registered_nav_menus() ),
            ],
        ],
    ] );
}

/**
 * Return global site settings the frontend needs at build time.
 */
function headless_wp_settings_endpoint(): \WP_REST_Response {
    return rest_ensure_response( [
        'name'          => get_bloginfo( 'name' ),
        'description'   => get_bloginfo( 'description' ),
        'url'           => get_bloginfo( 'url' ),
        'admin_email'   => antispambot( get_option( 'admin_email' ) ),
        'language'      => get_bloginfo( 'language' ),
        'logo_url'      => headless_wp_get_logo_url(),
        'social_links'  => headless_wp_get_social_links(),
    ] );
}

/**
 * Return a navigation menu as a clean nested structure.
 *
 * @param \WP_REST_Request $request Request.
 * @return \WP_REST_Response|\WP_Error
 */
function headless_wp_menu_endpoint( \WP_REST_Request $request ) {
    $locations = get_nav_menu_locations();
    $location  = $request->get_param( 'location' );

    if ( empty( $locations[ $location ] ) ) {
        return new \WP_Error( 'menu_not_found', __( 'No menu assigned to this location.', 'headless-wp' ), [ 'status' => 404 ] );
    }

    $menu_items = wp_get_nav_menu_items( $locations[ $location ] );

    if ( ! $menu_items ) {
        return rest_ensure_response( [] );
    }

    return rest_ensure_response( headless_wp_build_menu_tree( $menu_items ) );
}

/**
 * Build a nested tree from flat menu items.
 *
 * @param \WP_Post[] $items Flat menu items.
 * @param int        $parent_id Parent menu item ID (0 = root).
 * @return array<int,array<string,mixed>>
 */
function headless_wp_build_menu_tree( array $items, int $parent_id = 0 ): array {
    $tree = [];

    foreach ( $items as $item ) {
        if ( (int) $item->menu_item_parent !== $parent_id ) {
            continue;
        }

        $node = [
            'id'       => $item->ID,
            'title'    => $item->title,
            'url'      => $item->url,
            'target'   => $item->target,
            'classes'  => implode( ' ', (array) $item->classes ),
            'children' => headless_wp_build_menu_tree( $items, $item->ID ),
        ];

        $tree[] = $node;
    }

    return $tree;
}

/**
 * Get the site logo URL or null.
 */
function headless_wp_get_logo_url(): ?string {
    $logo_id = get_theme_mod( 'custom_logo' );
    return $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : null;
}

/**
 * Return social link options stored as theme mods.
 *
 * @return array<string,string>
 */
function headless_wp_get_social_links(): array {
    $platforms = [ 'twitter', 'facebook', 'instagram', 'linkedin', 'github', 'youtube' ];
    $links     = [];

    foreach ( $platforms as $platform ) {
        $url = get_theme_mod( 'social_' . $platform, '' );
        if ( $url ) {
            $links[ $platform ] = esc_url( $url );
        }
    }

    return $links;
}

/**
 * Compile SEO data from Yoast (if available) or core meta.
 *
 * @param int $post_id Post ID.
 * @return array<string,string|null>
 */
function headless_wp_get_seo_data( int $post_id ): array {
    if ( function_exists( 'YoastSEO' ) ) {
        return [
            'title'       => get_post_meta( $post_id, '_yoast_wpseo_title', true ) ?: get_the_title( $post_id ),
            'description' => get_post_meta( $post_id, '_yoast_wpseo_metadesc', true ) ?: null,
            'og_image'    => get_post_meta( $post_id, '_yoast_wpseo_opengraph-image', true ) ?: null,
            'canonical'   => get_permalink( $post_id ),
            'robots'      => get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true ) === '1' ? 'noindex' : 'index,follow',
        ];
    }

    return [
        'title'       => get_the_title( $post_id ),
        'description' => get_post_meta( $post_id, '_yoast_wpseo_metadesc', true ) ?: wp_trim_words( get_post_field( 'post_content', $post_id ), 30 ),
        'og_image'    => get_the_post_thumbnail_url( $post_id, 'large' ) ?: null,
        'canonical'   => get_permalink( $post_id ),
        'robots'      => 'index,follow',
    ];
}
