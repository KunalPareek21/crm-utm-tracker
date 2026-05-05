<?php
/**
 * CRM REST API endpoints.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CRM_Rest_API {

    const NAMESPACE = 'crm/v1';

    /**
     * Add CORS headers for our REST API endpoints.
     */
    public static function add_cors_headers() {
        $allowed_origins = array(
            'https://the-moment.io',
            'https://the-moment.io',
            'http://localhost:3000',
            'http://localhost:3001',
        );
        $origin = isset( $_SERVER['HTTP_ORIGIN'] ) ? $_SERVER['HTTP_ORIGIN'] : '';

        if ( in_array( $origin, $allowed_origins, true ) ) {
            header( 'Access-Control-Allow-Origin: ' . $origin );
            header( 'Access-Control-Allow-Methods: POST, GET, OPTIONS' );
            header( 'Access-Control-Allow-Headers: Content-Type, X-Api-Key' );
            header( 'Access-Control-Max-Age: 86400' );
        }

        // Handle preflight OPTIONS request.
        if ( 'OPTIONS' === $_SERVER['REQUEST_METHOD'] ) {
            status_header( 200 );
            exit;
        }
    }

    /**
     * Register REST routes.
     */
    public static function register_routes() {
        add_filter( 'rest_pre_serve_request', function( $served, $result, $request ) {
            if ( strpos( $request->get_route(), '/' . self::NAMESPACE ) === 0 ) {
                self::add_cors_headers();
            }
            return $served;
        }, 10, 3 );

        // POST /wp-json/crm/v1/track
        register_rest_route( self::NAMESPACE, '/track', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( __CLASS__, 'track_event' ),
            'permission_callback' => array( __CLASS__, 'validate_api_key' ),
            'args'                => array(
                'link_id'    => array(
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'event_type' => array(
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => function ( $value ) {
                        return in_array( $value, array( 'visit', 'signup', 'subscribe' ), true );
                    },
                ),
                'session_id' => array(
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'user_id'    => array(
                    'required'          => false,
                    'type'              => 'integer',
                    'validate_callback' => function ( $value ) {
                        // Allow null/empty; if provided, the user must exist.
                        return empty( $value ) || false !== get_user_by( 'id', (int) $value );
                    },
                ),
                'metadata'   => array(
                    'required'          => false,
                    'type'              => 'object',
                    'validate_callback' => function ( $value ) {
                        // Limit encoded metadata to 64 KB to prevent storage abuse.
                        return strlen( wp_json_encode( $value ) ) <= 65536;
                    },
                ),
            ),
        ) );

        // GET /wp-json/crm/v1/analytics?link_id=123
        register_rest_route( self::NAMESPACE, '/analytics', array(
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => array( __CLASS__, 'get_analytics' ),
            'permission_callback' => array( __CLASS__, 'validate_api_key' ),
            'args'                => array(
                'link_id' => array(
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'days'    => array(
                    'required' => false,
                    'type'     => 'integer',
                    'default'  => 30,
                ),
            ),
        ) );
    }

    /**
     * Validate the x-api-key header.
     */
    public static function validate_api_key( $request ) {
        $api_key    = $request->get_header( 'x-api-key' );
        $stored_key = defined( 'CRM_UTM_API_KEY' ) ? CRM_UTM_API_KEY : get_option( 'crm_utm_api_key' );

        if ( empty( $api_key ) || empty( $stored_key ) || ! hash_equals( $stored_key, $api_key ) ) {
            return new WP_Error(
                'rest_unauthorized',
                'Invalid or missing API key.',
                array( 'status' => 401 )
            );
        }

        return true;
    }

    /**
     * Handle POST /track.
     */
    public static function track_event( $request ) {

        // Rate limit: max 60 requests per IP per minute.
        // Use REMOTE_ADDR only — X-Forwarded-For can be spoofed by clients.
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $rate_key = 'crm_rate_' . md5( $ip );
        $count    = (int) get_transient( $rate_key );
        if ( $count >= 60 ) {
            return new WP_Error( 'crm_rate_limit', 'Too many requests. Please slow down.', array( 'status' => 429 ) );
        }
        set_transient( $rate_key, $count + 1, 60 );

        $link_id = $request->get_param( 'link_id' );
        if ( ! ctype_digit( (string) $link_id ) ) {
            return new WP_Error( 'crm_invalid_link', 'Invalid link ID.', array( 'status' => 404 ) );
        }
        $link_post = get_post( (int) $link_id );
        if ( ! $link_post || 'crm_link' !== $link_post->post_type ) {
            return new WP_Error( 'crm_invalid_link', 'Invalid link ID.', array( 'status' => 404 ) );
        }

        $data = array(
            'link_id'    => $link_id,
            'event_type' => $request->get_param( 'event_type' ),
            'session_id' => $request->get_param( 'session_id' ),
            'user_id'    => $request->get_param( 'user_id' ),
            'metadata'   => $request->get_param( 'metadata' ),
        );

        $id = CRM_Database::insert_event( $data );

        if ( ! $id ) {
            return new WP_Error(
                'crm_insert_failed',
                'Failed to store the event.',
                array( 'status' => 500 )
            );
        }

        return rest_ensure_response( array(
            'success'  => true,
            'event_id' => $id,
        ) );
    }

    /**
     * Handle GET /analytics.
     */
    public static function get_analytics( $request ) {
        $link_id = $request->get_param( 'link_id' );
        $days    = $request->get_param( 'days' );

        $analytics = CRM_Database::get_analytics( $link_id, $days );

        return rest_ensure_response( $analytics );
    }
}
