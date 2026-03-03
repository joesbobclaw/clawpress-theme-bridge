<?php
/**
 * Plugin Name: ClawPress Theme Bridge
 * Description: Exposes WordPress theme_mods via REST API for agent-driven site configuration.
 * Version: 0.1.0
 * Author: OpenClaw
 * Author URI: https://openclaw.com
 * Requires at least: 5.6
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

} );
