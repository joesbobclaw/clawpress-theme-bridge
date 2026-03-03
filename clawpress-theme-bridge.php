<?php
/**
 * Plugin Name: ClawPress Theme Bridge
 * Description: Exposes WordPress theme_mods and global styles via REST API for agent-driven site configuration.
 * Version: 0.2.0
 * Author: OpenClaw
 * Author URI: https://openclaw.com
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'rest_api_init', function () {

    // GET /wp-json/clawpress-bridge/v1/theme-mods
    register_rest_route( 'clawpress-bridge/v1', '/theme-mods', [
        'methods'             => 'GET',
        'callback'            => function () {
            return rest_ensure_response( get_theme_mods() );
        },
        'permission_callback' => function () {
            return current_user_can( 'edit_theme_options' );
        },
    ] );

    // POST /wp-json/clawpress-bridge/v1/theme-mods
    register_rest_route( 'clawpress-bridge/v1', '/theme-mods', [
        'methods'             => 'POST',
        'callback'            => function ( WP_REST_Request $request ) {
            $params = $request->get_json_params();
            if ( empty( $params ) || ! is_array( $params ) ) {
                return new WP_Error(
                    'invalid_params',
                    'Send a JSON object of theme_mod key/value pairs.',
                    [ 'status' => 400 ]
                );
            }
            foreach ( $params as $key => $value ) {
                set_theme_mod( sanitize_key( $key ), $value );
            }
            return rest_ensure_response( get_theme_mods() );
        },
        'permission_callback' => function () {
            return current_user_can( 'edit_theme_options' );
        },
    ] );

    // DELETE /wp-json/clawpress-bridge/v1/theme-mods/:key
    register_rest_route( 'clawpress-bridge/v1', '/theme-mods/(?P<key>[a-z0-9_-]+)', [
        'methods'             => 'DELETE',
        'callback'            => function ( WP_REST_Request $request ) {
            $key = sanitize_key( $request['key'] );
            remove_theme_mod( $key );
            return rest_ensure_response( [ 'removed' => $key ] );
        },
        'permission_callback' => function () {
            return current_user_can( 'edit_theme_options' );
        },
    ] );

    // GET /wp-json/clawpress-bridge/v1/global-styles-id
    // Finds or creates the wp_global_styles post for the active theme
    register_rest_route( 'clawpress-bridge/v1', '/global-styles-id', [
        'methods'             => 'GET',
        'callback'            => function () {
            $stylesheet = get_stylesheet();
            $args = [
                'post_type'      => 'wp_global_styles',
                'posts_per_page' => 1,
                'post_status'    => [ 'publish', 'draft' ],
                'tax_query'      => [
                    [
                        'taxonomy' => 'wp_theme',
                        'field'    => 'name',
                        'terms'    => $stylesheet,
                    ],
                ],
            ];
            $posts = get_posts( $args );
            if ( ! empty( $posts ) ) {
                return rest_ensure_response( [ 'id' => $posts[0]->ID, 'status' => $posts[0]->post_status ] );
            }
            $post_id = wp_insert_post( [
                'post_type'    => 'wp_global_styles',
                'post_title'   => 'Custom Styles',
                'post_name'    => 'wp-global-styles-' . urlencode( $stylesheet ),
                'post_status'  => 'publish',
                'post_content' => '{"version":3,"isGlobalStylesUserThemeJSON":true}',
            ] );
            if ( is_wp_error( $post_id ) ) {
                return $post_id;
            }
            wp_set_object_terms( $post_id, $stylesheet, 'wp_theme' );
            return rest_ensure_response( [ 'id' => $post_id, 'created' => true ] );
        },
        'permission_callback' => function () {
            return current_user_can( 'edit_theme_options' );
        },
    ] );

} );
