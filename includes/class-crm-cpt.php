<?php
/**
 * CRM Links Custom Post Type.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CRM_CPT { 

    /**
     * Register post type and hooks.
     */
    public static function register() {
        self::register_post_type();

        add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ) );
        add_action( 'save_post_crm_link', array( __CLASS__, 'save_meta' ), 10, 2 );
        add_filter( 'manage_crm_link_posts_columns', array( __CLASS__, 'custom_columns' ) );
        add_action( 'manage_crm_link_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
    }

    /**
     * Register the crm_link post type.
     */
    private static function register_post_type() {
        $labels = array(
            'name'               => 'CRM Links',
            'singular_name'      => 'CRM Link',
            'add_new'            => 'Add New Link',
            'add_new_item'       => 'Add New CRM Link',
            'edit_item'          => 'Edit CRM Link',
            'new_item'           => 'New CRM Link',
            'view_item'          => 'View CRM Link',
            'search_items'       => 'Search CRM Links',
            'not_found'          => 'No CRM links found',
            'not_found_in_trash' => 'No CRM links found in Trash',
            'menu_name'          => 'CRM Links',
        );

        register_post_type( 'crm_link', array(
            'labels'       => $labels,
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => 'crm-analytics',
            'supports'     => array( 'title' ),
            'has_archive'  => false,
            'rewrite'      => false,
        ) );
    }

    /**
     * Add meta boxes to the CRM Link editor.
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'crm_utm_params',
            'UTM Parameters',
            array( __CLASS__, 'render_utm_meta_box' ),
            'crm_link',
            'normal',
            'high'
        );

        add_meta_box(
            'crm_tracking_url',
            'Tracking URL',
            array( __CLASS__, 'render_tracking_url_meta_box' ),
            'crm_link',
            'normal',
            'high'
        );
    }

    /**
     * Render the UTM parameters meta box.
     */
    public static function render_utm_meta_box( $post ) {
        wp_nonce_field( 'crm_save_utm', 'crm_utm_nonce' );

        $fields = array(
            'utm_source'   => array( 'label' => 'UTM Source',   'placeholder' => 'Enter utm source, e.g. Google' ),
            'utm_medium'   => array( 'label' => 'UTM Medium',   'placeholder' => 'Enter utm medium, e.g. CPC' ),
            'utm_campaign' => array( 'label' => 'UTM Campaign', 'placeholder' => 'Enter utm campaign, e.g. Spring Sale' ),
            'utm_content'  => array( 'label' => 'UTM Content',  'placeholder' => 'Enter utm content, e.g. Banner Ad' ),
        );

        foreach ( $fields as $key => $field ) {
            $value = get_post_meta( $post->ID, '_crm_' . $key, true );
            printf(
                '<div class="crm-meta-field">
                    <label for="crm_%1$s">%2$s</label>
                    <input type="text" id="crm_%1$s" name="crm_%1$s" value="%3$s" placeholder="%4$s" />
                </div>',
                esc_attr( $key ),
                esc_html( $field['label'] ),
                esc_attr( $value ),
                esc_attr( $field['placeholder'] )
            );
        }
    }

    /**
     * Render the tracking URL meta box.
     */
    public static function render_tracking_url_meta_box( $post ) {
        $link_id = $post->ID;

        // Always generate live so the URL reflects the current base domain.
        $tracking_url = 'auto-draft' !== $post->post_status
            ? self::generate_tracking_url( $post->ID )
            : '';

        if ( $tracking_url ) {
            printf(
                '<div class="crm-tracking-wrap">
                    <input type="text" id="crm_tracking_url_display" value="%s" readonly />
                    <button type="button" class="crm-copy-meta-btn" onclick="crmCopy(\'crm_tracking_url_display\',this)">Copy URL</button>
                </div>
                <p class="crm-link-id">Link ID: <strong>%s</strong></p>',
                esc_attr( $tracking_url ),
                esc_html( $link_id )
            );
        } else {
            echo '<p style="color:#64748b;">Save this link to generate the tracking URL.</p>';
        }
    }

    /**
     * Save UTM meta data on post save.
     */
    public static function save_meta( $post_id, $post ) {
        if ( ! isset( $_POST['crm_utm_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['crm_utm_nonce'] ), 'crm_save_utm' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $fields = array( 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content' );

        foreach ( $fields as $field ) {
            $key = 'crm_' . $field;
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, '_crm_' . $field, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
            }
        }

        // Generate and store tracking URL.
        $tracking_url = self::generate_tracking_url( $post_id );
        update_post_meta( $post_id, '_crm_tracking_url', esc_url_raw( $tracking_url ) );

        // Store the link_id (post ID as string).
        update_post_meta( $post_id, '_crm_link_id', (string) $post_id );
    }

    /**
     * Generate the tracking URL for a CRM Link.
     */
    public static function generate_tracking_url( $post_id ) {
        $params = array();

        $source = get_post_meta( $post_id, '_crm_utm_source', true );
        if ( $source ) {
            $params['utm_source'] = $source;
        }

        $medium = get_post_meta( $post_id, '_crm_utm_medium', true );
        if ( $medium ) {
            $params['utm_medium'] = $medium;
        }

        $campaign = get_post_meta( $post_id, '_crm_utm_campaign', true );
        if ( $campaign ) {
            $params['utm_campaign'] = $campaign;
        }

        $content = get_post_meta( $post_id, '_crm_utm_content', true );
        if ( $content ) {
            $params['utm_content'] = $content;
        }

        $params['crm_id'] = $post_id;

        $base = get_option( 'crm_utm_tracking_domain', 'https://the-moment.io/' );
        return add_query_arg( $params, trailingslashit( esc_url_raw( $base ) ) );
    }

    /**
     * Add custom columns to the CRM Links list table.
     */
    public static function custom_columns( $columns ) {
        $new = array();
        $new['cb']           = $columns['cb'];
        $new['title']        = $columns['title'];
        $new['utm_source']   = 'Source';
        $new['utm_medium']   = 'Medium';
        $new['utm_campaign'] = 'Campaign';
        $new['link_id']      = 'Link ID';
        $new['total_events'] = 'Events';
        $new['analytics']    = 'Analytics';
        $new['date']         = $columns['date'];
        return $new;
    }

    /**
     * Render custom column content.
     */
    public static function column_content( $column, $post_id ) {
        switch ( $column ) {
            case 'utm_source':
                echo esc_html( get_post_meta( $post_id, '_crm_utm_source', true ) ?: '—' );
                break;
            case 'utm_medium':
                echo esc_html( get_post_meta( $post_id, '_crm_utm_medium', true ) ?: '—' );
                break;
            case 'utm_campaign':
                echo esc_html( get_post_meta( $post_id, '_crm_utm_campaign', true ) ?: '—' );
                break;
            case 'link_id':
                echo esc_html( $post_id );
                break;
            case 'total_events':
                echo esc_html( CRM_Database::get_link_summary( (string) $post_id ) );
                break;
            case 'analytics':
                $url = wp_nonce_url( admin_url( 'admin.php?page=crm-link-detail&link_id=' . $post_id ), 'crm_link_detail' );
                echo '<a href="' . esc_url( $url ) . '" class="crm-analytics-col-btn">Analytics ↗</a>';
                break;
        }
    }
}
