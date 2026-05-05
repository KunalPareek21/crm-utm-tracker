<?php
/**
 * CRM Admin — Menus, asset enqueueing, and page rendering.
 *
 * Responsibilities:
 *  - Register admin menus and submenus.
 *  - Enqueue CSS/JS assets via WordPress enqueue API.
 *  - Prepare page data and include view templates.
 *  - Provide shared utility methods used by templates and AJAX handlers.
 *
 * @package CRM_UTM_Tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CRM_Admin {

    /**
     * Register all WordPress hooks for the admin area.
     *
     * @return void
     */
    public static function init() {
        add_action( 'admin_menu',             array( __CLASS__, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts',  array( __CLASS__, 'enqueue_assets' ) );
        add_action( 'admin_init',             array( __CLASS__, 'register_settings' ) );
        add_filter( 'parent_file',            array( __CLASS__, 'set_active_menu' ) );
        add_filter( 'submenu_file',           array( __CLASS__, 'set_active_submenu' ) );
    }

    /**
     * Highlight the top-level CRM UTM Tracker menu when on the link-detail page.
     */
    public static function set_active_menu( $parent_file ) {
        $screen = get_current_screen();
        if ( $screen && 'admin_page_crm-link-detail' === $screen->id ) {
            $parent_file = 'crm-analytics';
        }
        return $parent_file;
    }

    /**
     * Highlight the Analytics submenu item when on the link-detail page.
     */
    public static function set_active_submenu( $submenu_file ) {
        $screen = get_current_screen();
        if ( $screen && 'admin_page_crm-link-detail' === $screen->id ) {
            $submenu_file = 'crm-analytics';
        }
        return $submenu_file;
    }

    /**
     * Register the top-level menu and submenus.
     *
     * @return void
     */
    public static function register_menus() {
        add_menu_page(
            'CRM UTM Tracker',
            'CRM UTM Tracker',
            'manage_options',
            'crm-analytics',
            array( __CLASS__, 'render_dashboard' ),
            'dashicons-chart-area',
            30
        );
        add_submenu_page( 'crm-analytics', 'Analytics Dashboard', 'Analytics',     'manage_options', 'crm-analytics',    array( __CLASS__, 'render_dashboard' ) );
        add_submenu_page( 'crm-analytics', 'Settings',            'Settings',      'manage_options', 'crm-settings',     array( __CLASS__, 'render_settings' ) );
        add_submenu_page( null, 'Link Analytics', 'Link Analytics', 'manage_options', 'crm-link-detail', array( __CLASS__, 'render_link_detail' ) );
    }

    /**
     * Enqueue CSS and JS assets on CRM admin pages only.
     *
     * Chart.js is registered once from CDN and used as a dependency on
     * chart pages. All plugin assets are versioned via CRM_UTM_VERSION
     * to bust browser cache on plugin updates.
     *
     * @param string $hook Current admin page hook suffix.
     * @return void
     */
    public static function enqueue_assets( $hook ) {
        $crm_pages = array(
            'toplevel_page_crm-analytics',
            'crm-utm-tracker_page_crm-settings',
            'admin_page_crm-link-detail',
        );

        global $post_type;
        $is_crm_page = in_array( $hook, $crm_pages, true );
        $is_cpt_page = ( 'post.php' === $hook || 'post-new.php' === $hook ) && 'crm_link' === $post_type;

        if ( ! $is_crm_page && ! $is_cpt_page ) {
            return;
        }

        // Register Chart.js from CDN with local fallback if CDN is unavailable.
        wp_register_script(
            'chartjs',
            'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js',
            array(),
            '4.4.7',
            true
        );
        wp_add_inline_script(
            'chartjs',
            'window.Chart || document.write(\'<script src="' . esc_js( CRM_UTM_PLUGIN_URL . 'assets/js/chart.umd.min.js' ) . '"><\/script>\')'
        );

        // Enqueue plugin stylesheet.
        wp_enqueue_style(
            'crm-admin-css',
            CRM_UTM_PLUGIN_URL . 'assets/css/crm-admin.css',
            array(),
            CRM_UTM_VERSION
        );

        // Enqueue plugin JS (Chart.js dependency only on chart pages).
        $is_chart_page = in_array( $hook, array(
            'toplevel_page_crm-analytics',
            'admin_page_crm-link-detail',
        ), true );

        wp_enqueue_script(
            'crm-admin-js',
            CRM_UTM_PLUGIN_URL . 'assets/js/crm-admin.js',
            $is_chart_page ? array( 'chartjs' ) : array(),
            CRM_UTM_VERSION,
            true
        );
    }

    /**
     * Register the tracking domain setting with WordPress Settings API.
     *
     * @return void
     */
    public static function register_settings() {
        register_setting(
            'crm_utm_settings',
            'crm_utm_tracking_domain',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( __CLASS__, 'sanitize_tracking_domain' ),
                'default'           => '',
            )
        );
    }

    /**
     * Sanitize and validate the tracking domain setting.
     * Must be an absolute HTTP/HTTPS URL or empty string.
     *
     * @param string $value Raw input value.
     * @return string Sanitized URL or empty string.
     */
    public static function sanitize_tracking_domain( $value ) {
        $value = esc_url_raw( trim( $value ) );
        if ( empty( $value ) ) {
            return '';
        }
        if ( ! filter_var( $value, FILTER_VALIDATE_URL ) || ! in_array( wp_parse_url( $value, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) {
            add_settings_error( 'crm_utm_tracking_domain', 'invalid_url', 'Tracking Domain must be a valid absolute HTTP or HTTPS URL.', 'error' );
            return get_option( 'crm_utm_tracking_domain', '' );
        }
        return $value;
    }



    /**
     * Returns the canonical color map for each event type.
     *
     * Used for chart dataset building in both page rendering and AJAX.
     * Centralised here to eliminate duplication across render and AJAX classes.
     *
     * @return array<string, array{bg: string, border: string}>
     */
    public static function get_type_colors() {
        return array(
            'visit'     => array( 'bg' => 'rgba(67,97,238,0.12)',  'border' => '#4361EE' ),
            'signup'    => array( 'bg' => 'rgba(46,196,182,0.12)', 'border' => '#2EC4B6' ),
            'subscribe' => array( 'bg' => 'rgba(123,47,190,0.12)', 'border' => '#7B2FBE' ),
        );
    }

    /**
     * Returns the canonical display-name map for each event type.
     *
     * @return array<string, string>
     */
    public static function get_type_names() {
        return array(
            'visit'     => 'Visits',
            'signup'    => 'Signups',
            'subscribe' => 'Subscriptions',
        );
    }

    /**
     * Returns a flat array of hex border colors in canonical type order.
     *
     * Convenience method for building indexed color arrays for charts.
     *
     * @return string[]
     */
    public static function get_type_colors_flat() {
        return array_column( self::get_type_colors(), 'border' );
    }

    /**
     * Build chart datasets array from over-time query results.
     *
     * Shared between render_link_detail() and CRM_Ajax::handle_get_analytics().
     *
     * @param array    $over_time   Rows from CRM_Database::get_events_over_time().
     * @param string[] $chart_labels Sorted date labels array (passed by reference to populate).
     * @return array Chart.js datasets array.
     */
    public static function build_chart_datasets( $over_time, &$chart_labels ) {
        $type_colors = self::get_type_colors();
        $type_names  = self::get_type_names();

        $chart_dates = array();
        $chart_map   = array();
        foreach ( $over_time as $row ) {
            $chart_dates[ $row->event_date ] = true;
            if ( ! isset( $chart_map[ $row->event_type ] ) ) {
                $chart_map[ $row->event_type ] = array();
            }
            $chart_map[ $row->event_type ][ $row->event_date ] = (int) $row->total;
        }

        $chart_labels = array_keys( $chart_dates );
        sort( $chart_labels );

        $datasets = array();
        foreach ( $chart_map as $type => $date_values ) {
            $data = array();
            foreach ( $chart_labels as $date ) {
                $data[] = isset( $date_values[ $date ] ) ? $date_values[ $date ] : 0;
            }
            $color      = isset( $type_colors[ $type ] ) ? $type_colors[ $type ] : array( 'bg' => 'rgba(100,116,139,0.12)', 'border' => '#64748b' );
            $datasets[] = array(
                'label'                     => isset( $type_names[ $type ] ) ? $type_names[ $type ] : ucfirst( $type ),
                'data'                      => $data,
                'backgroundColor'           => $color['bg'],
                'borderColor'               => $color['border'],
                'borderWidth'               => 2.5,
                'fill'                      => true,
                'tension'                   => 0.4,
                'pointRadius'               => 0,
                'pointHoverRadius'          => 6,
                'pointHoverBackgroundColor' => $color['border'],
                'pointHoverBorderColor'     => '#fff',
                'pointHoverBorderWidth'     => 2,
            );
        }

        return $datasets;
    }

    /* =========================================================================
     * Page: Dashboard
     * ====================================================================== */

    /**
     * Render the analytics dashboard page.
     *
     * Prepares data, passes it to JS via wp_localize_script,
     * and includes the dashboard template.
     *
     * @return void
     */
    public static function render_dashboard() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $analytics  = CRM_Database::get_global_analytics( 30 );
        $links      = get_posts( array(
            'post_type'      => 'crm_link',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'date',
            'order'          => 'DESC',
        ) );

        $link_ids         = wp_list_pluck( $links, 'ID' );
        $link_ids         = array_map( 'strval', $link_ids );
        $bulk_analytics   = CRM_Database::get_bulk_analytics( $link_ids, 30 );

        $bar_values = array(
            $analytics['total_visits'],
            $analytics['total_signups'],
            $analytics['total_subscriptions'],
        );
        $bar_max    = max( array_merge( $bar_values, array( 1 ) ) );
        $bar_colors = self::get_type_colors_flat();
        $dvalues    = $bar_values;
        $dtotal     = array_sum( $dvalues ) ?: 1;
        $dcolors    = $bar_colors;

        wp_localize_script( 'crm-admin-js', 'CRM_Data', array(
            'page'      => 'dashboard',
            'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'crm_analytics_nonce' ),
            'barValues' => $bar_values,
            'dValues'   => $dvalues,
            'rate'      => $analytics['conversion_rate'],
        ) );

        include CRM_UTM_PLUGIN_DIR . 'templates/dashboard.php'; // $bulk_analytics available in template scope
    }

    /* =========================================================================
     * Page: Link Detail
     * ====================================================================== */

    /**
     * Render the individual link analytics detail page.
     *
     * Validates the link ID, prepares analytics and chart data,
     * passes data to JS via wp_localize_script, and includes the template.
     *
     * @return void
     */
    public static function render_link_detail() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        check_admin_referer( 'crm_link_detail' );

        $link_id = isset( $_GET['link_id'] ) ? absint( $_GET['link_id'] ) : 0;
        if ( ! $link_id ) {
            echo '<div class="crm-wrap"><p>' . esc_html__( 'Invalid link ID.', 'crm-utm-tracker' ) . '</p></div>';
            return;
        }

        $post = get_post( $link_id );
        if ( ! $post || 'crm_link' !== $post->post_type ) {
            echo '<div class="crm-wrap"><p>' . esc_html__( 'CRM Link not found.', 'crm-utm-tracker' ) . '</p></div>';
            return;
        }

        $days         = 0;
        $analytics    = CRM_Database::get_analytics( (string) $link_id, $days );
        $over_time    = CRM_Database::get_events_over_time( (string) $link_id, $days );
        $tracking_url = get_post_meta( $link_id, '_crm_tracking_url', true );
        $source       = get_post_meta( $link_id, '_crm_utm_source', true );
        $medium       = get_post_meta( $link_id, '_crm_utm_medium', true );
        $campaign     = get_post_meta( $link_id, '_crm_utm_campaign', true );
        $content_utm  = get_post_meta( $link_id, '_crm_utm_content', true );

        $chart_labels = array();
        $datasets     = self::build_chart_datasets( $over_time, $chart_labels );

        $pie_data   = array( $analytics['total_visits'], $analytics['total_signups'], $analytics['total_subscriptions'] );
        $pie_colors = self::get_type_colors_flat();

        $bar_values = $pie_data;
        $bar_max    = max( array_merge( $bar_values, array( 1 ) ) );
        $bar_colors = $pie_colors;
        $bar_labels = array_values( self::get_type_names() );

        wp_localize_script( 'crm-admin-js', 'CRM_Data', array(
            'page'          => 'link-detail',
            'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'crm_analytics_nonce' ),
            'linkId'        => (string) $link_id,
            'chartLabels'   => $chart_labels,
            'chartDatasets' => $datasets,
            'pieData'       => $pie_data,
            'pieColors'     => $pie_colors,
            'rate'          => $analytics['conversion_rate'],
        ) );

        include CRM_UTM_PLUGIN_DIR . 'templates/link-detail.php';
    }

    /* =========================================================================
     * Page: Settings
     * ====================================================================== */

    /**
     * Render the settings page.
     *
     * Prepares data, passes nonce to JS, and includes the settings template.
     *
     * @return void
     */
    public static function render_settings() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $api_key          = get_option( 'crm_utm_api_key', '' );
        $tracking_domain  = get_option( 'crm_utm_tracking_domain', '' );
        $home_url         = 'https://the-moment.io/';

        wp_localize_script( 'crm-admin-js', 'CRM_Data', array(
            'page'    => 'settings',
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'crm_settings_nonce' ),
        ) );

        include CRM_UTM_PLUGIN_DIR . 'templates/settings.php';
    }

    /* =========================================================================
     * Reusable Partials
     * ====================================================================== */

    /**
     * Render the five metric cards (visits, signups, subscriptions, rate).
     *
     * Called directly from templates and returned as HTML string by AJAX handler.
     *
     * @param array $analytics Analytics data array with total_visits, total_signups,
     *                         total_subscriptions, conversion_rate keys.
     * @return void Outputs HTML directly.
     */
    public static function render_metric_cards( $analytics ) {
        $cards = array(
            array( 'class' => 'visits',  'icon' => 'eye',       'value' => $analytics['total_visits'],        'label' => 'Total Visits',    'suffix' => '' ),
            array( 'class' => 'signups', 'icon' => 'user-plus', 'value' => $analytics['total_signups'],       'label' => 'Signups',         'suffix' => '' ),
            array( 'class' => 'subs',    'icon' => 'bell',      'value' => $analytics['total_subscriptions'], 'label' => 'Subscriptions',   'suffix' => '' ),
            array( 'class' => 'rate',    'icon' => 'trending',  'value' => $analytics['conversion_rate'],     'label' => 'Conversion Rate', 'suffix' => '%' ),
        );
        echo '<div class="crm-cards">';
        foreach ( $cards as $c ) {
            printf(
                '<div class="crm-card crm-card-%1$s">
                    <div class="crm-card-top">
                        <div class="crm-card-icon">%2$s</div>
                    </div>
                    <div class="crm-card-value" data-target="%3$s" data-suffix="%5$s">0%5$s</div>
                    <div class="crm-card-label">%4$s</div>
                </div>',
                esc_attr( $c['class'] ),
                self::icon( $c['icon'] ),
                esc_attr( $c['value'] ),
                esc_html( $c['label'] ),
                esc_attr( $c['suffix'] )
            );
        }
        echo '</div>';
    }

    /**
     * Return an inline SVG icon by name.
     *
     * @param string $name Icon name (eye, user-plus, bell, share, trending,
     *                     arrow-left, plus, check, chart, table, chevron, inbox).
     * @return string SVG markup string, or empty string if name not found.
     */
    public static function icon( $name ) {
        $icons = array(
            'eye'        => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
            'user-plus'  => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z"/></svg>',
            'bell'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>',
            'trending'   => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/></svg>',
            'arrow-left' => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>',
            'plus'       => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="16" height="16"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>',
            'check'      => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>',
            'chart'      => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>',
            'table'      => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125M10.875 12h.008v.008h-.008V12zm.375 0h.008v.008h-.008V12zm2.625-2.25h.008v.008h-.008v-.008z"/></svg>',
            'chevron'    => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="13" height="13"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>',
            'inbox'      => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-17.5 0V6.108c0-1.135.845-2.098 1.976-2.192a48.424 48.424 0 0113.548 0c1.131.094 1.976 1.057 1.976 2.192V13.5m-17.5 0l.5 6.75c.052.685.593 1.222 1.28 1.272a46.09 46.09 0 0013.44 0 1.307 1.307 0 001.28-1.272l.5-6.75"/></svg>',
        );
        return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
    }
}
