<?php
/**
 * CRM AJAX Handlers.
 *
 * Handles all wp_ajax_* actions for the CRM UTM Tracker plugin.
 * Separated from CRM_Admin to keep each class focused on a single concern.
 *
 * @package CRM_UTM_Tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CRM_Ajax {

    /**
     * Register AJAX action hooks.
     *
     * @return void
     */
    public static function init() {
        add_action( 'wp_ajax_crm_get_analytics',  array( __CLASS__, 'handle_get_analytics' ) );
        add_action( 'wp_ajax_crm_regenerate_key', array( __CLASS__, 'handle_regenerate_key' ) );
    }

    /**
     * Handle the crm_get_analytics AJAX action.
     *
     * Returns updated analytics HTML and chart datasets for the given link ID
     * and day range. Used by the date filter on the link detail page to refresh
     * charts and metrics without a page reload.
     *
     * Expected POST params:
     *   - nonce   (string) WordPress nonce (crm_analytics_nonce).
     *   - link_id (string) The crm_link post ID.
     *   - days    (int)    Number of days to filter (0 = all time).
     *
     * @return void Sends JSON response via wp_send_json_success / wp_send_json_error.
     */
    public static function handle_get_analytics() {
        check_ajax_referer( 'crm_analytics_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $link_id = isset( $_POST['link_id'] ) ? sanitize_text_field( wp_unslash( $_POST['link_id'] ) ) : '';
        $days    = isset( $_POST['days'] )    ? absint( $_POST['days'] )                                : 30;

        if ( empty( $link_id ) ) {
            wp_send_json_error( 'Missing link_id' );
        }

        $analytics = CRM_Database::get_analytics( $link_id, $days );
        $over_time = CRM_Database::get_events_over_time( $link_id, $days );

        $chart_labels = array();
        $datasets     = CRM_Admin::build_chart_datasets( $over_time, $chart_labels );

        ob_start();
        CRM_Admin::render_metric_cards( $analytics );
        $cards_html = ob_get_clean();

        wp_send_json_success( array(
            'analytics'      => $analytics,
            'chart_labels'   => $chart_labels,
            'chart_datasets' => $datasets,
            'cards_html'     => $cards_html,
        ) );
    }

    /**
     * Handle the crm_regenerate_key AJAX action.
     *
     * Generates a new 32-character alphanumeric API key and persists it
     * to the crm_utm_api_key option. The old key is immediately invalidated.
     *
     * Expected POST params:
     *   - nonce (string) WordPress nonce (crm_settings_nonce).
     *
     * @return void Sends JSON response via wp_send_json_success / wp_send_json_error.
     */
    public static function handle_regenerate_key() {
        check_ajax_referer( 'crm_settings_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }

        $new_key = wp_generate_password( 32, false );
        update_option( 'crm_utm_api_key', $new_key );

        wp_send_json_success( array( 'key' => $new_key ) );
    }
}
