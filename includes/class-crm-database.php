<?php
/**
 * CRM Database handler.
 *
 * Creates and manages the wp_crm_events table.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CRM_Database {

    /**
     * Get the events table name.
     */
    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'crm_events';
    }

    /**
     * Plugin activation: create table + seed default API key.
     */
    public static function activate() {
        self::create_table();

        // If a key is defined in wp-config.php, use it — skip auto-generation.
        if ( ! defined( 'CRM_UTM_API_KEY' ) && ! get_option( 'crm_utm_api_key' ) ) {
            update_option( 'crm_utm_api_key', wp_generate_password( 32, false ) );
        }
    }

    /**
     * Create the crm_events table via dbDelta.
     */
    public static function create_table() {
        global $wpdb;

        $table_name      = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            link_id varchar(100) NOT NULL,
            event_type varchar(50) NOT NULL,
            session_id varchar(255) NOT NULL,
            user_id bigint(20) unsigned DEFAULT NULL,
            metadata longtext DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY link_id (link_id),
            KEY event_type (event_type),
            KEY session_id (session_id),
            KEY created_at (created_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Insert a tracking event.
     */
    public static function insert_event( $data ) {
        global $wpdb;

        $insert = array(
            'link_id'    => sanitize_text_field( $data['link_id'] ),
            'event_type' => sanitize_text_field( $data['event_type'] ),
            'session_id' => sanitize_text_field( $data['session_id'] ),
            'metadata'   => ! empty( $data['metadata'] ) ? wp_json_encode( $data['metadata'] ) : null,
            'created_at' => current_time( 'mysql' ),
        );
        $format = array( '%s', '%s', '%s', '%s', '%s' );

        if ( ! empty( $data['user_id'] ) ) {
            $insert['user_id'] = absint( $data['user_id'] );
            $format[]          = '%d';
        }

        if ( false === $wpdb->insert( self::get_table_name(), $insert, $format ) ) {
            return false;
        }

        return $wpdb->insert_id;
    }

    /**
     * Get analytics summary for a single link.
     *
     * @param string $link_id Link identifier.
     * @param int    $days    Number of days to look back (0 = all time).
     * @return array
     */
    public static function get_analytics( $link_id, $days = 30 ) {
        global $wpdb;
        $table = self::get_table_name();

        if ( $days > 0 ) {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT event_type, COUNT(*) AS total FROM {$table} WHERE link_id = %s AND created_at >= %s GROUP BY event_type",
                $link_id,
                date( 'Y-m-d H:i:s', strtotime( "-{$days} days", current_time( 'timestamp' ) ) )
            ) );
        } else {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT event_type, COUNT(*) AS total FROM {$table} WHERE link_id = %s GROUP BY event_type",
                $link_id
            ) );
        }

        $analytics = array(
            'total_visits'        => 0,
            'total_signups'       => 0,
            'total_subscriptions' => 0,
            'conversion_rate'     => 0,
        );

        foreach ( $rows as $row ) {
            switch ( $row->event_type ) {
                case 'visit':
                    $analytics['total_visits'] = (int) $row->total;
                    break;
                case 'signup':
                    $analytics['total_signups'] = (int) $row->total;
                    break;
                case 'subscribe':
                    $analytics['total_subscriptions'] = (int) $row->total;
                    break;
            }
        }

        $signups = $analytics['total_signups'];
        if ( $signups > 0 ) {
            $analytics['conversion_rate'] = round( ( $analytics['total_subscriptions'] / $signups ) * 100, 2 );
        }

        return $analytics;
    }

    /**
     * Get global analytics across all links.
     */
    public static function get_global_analytics( $days = 30 ) {
        global $wpdb;
        $table = self::get_table_name();

        if ( $days > 0 ) {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT event_type, COUNT(*) AS total FROM {$table} WHERE created_at >= %s GROUP BY event_type",
                date( 'Y-m-d H:i:s', strtotime( "-{$days} days", current_time( 'timestamp' ) ) )
            ) );
        } else {
            $rows = $wpdb->get_results( "SELECT event_type, COUNT(*) AS total FROM {$table} GROUP BY event_type" );
        }

        $analytics = array(
            'total_visits'        => 0,
            'total_signups'       => 0,
            'total_subscriptions' => 0,
            'conversion_rate'     => 0,
        );

        foreach ( $rows as $row ) {
            switch ( $row->event_type ) {
                case 'visit':
                    $analytics['total_visits'] = (int) $row->total;
                    break;
                case 'signup':
                    $analytics['total_signups'] = (int) $row->total;
                    break;
                case 'subscribe':
                    $analytics['total_subscriptions'] = (int) $row->total;
                    break;
            }
        }

        $signups = $analytics['total_signups'];
        if ( $signups > 0 ) {
            $analytics['conversion_rate'] = round( ( $analytics['total_subscriptions'] / $signups ) * 100, 2 );
        }

        return $analytics;
    }

    /**
     * Get events grouped by date for charts.
     */
    public static function get_events_over_time( $link_id, $days = 30 ) {
        global $wpdb;
        $table = self::get_table_name();

        if ( $days > 0 ) {
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT DATE(created_at) AS event_date, event_type, COUNT(*) AS total
                 FROM {$table}
                 WHERE link_id = %s AND created_at >= %s
                 GROUP BY DATE(created_at), event_type
                 ORDER BY event_date ASC",
                $link_id,
                date( 'Y-m-d H:i:s', strtotime( "-{$days} days", current_time( 'timestamp' ) ) )
            ) );
        } else {
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT DATE(created_at) AS event_date, event_type, COUNT(*) AS total
                 FROM {$table}
                 WHERE link_id = %s
                 GROUP BY DATE(created_at), event_type
                 ORDER BY event_date ASC",
                $link_id
            ) );
        }
    }

    /**
     * Get analytics for multiple link IDs in a single query.
     *
     * @param string[] $link_ids Array of link ID strings.
     * @param int      $days     Days to look back (0 = all time).
     * @return array Keyed by link_id, each value is an analytics array.
     */
    public static function get_bulk_analytics( $link_ids, $days = 30 ) {
        global $wpdb;
        $table = self::get_table_name();

        if ( empty( $link_ids ) ) {
            return array();
        }

        $placeholders = implode( ',', array_fill( 0, count( $link_ids ), '%s' ) );
        if ( $days > 0 ) {
            $args = array_merge(
                $link_ids,
                array( date( 'Y-m-d H:i:s', strtotime( "-{$days} days", current_time( 'timestamp' ) ) ) )
            );
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT link_id, event_type, COUNT(*) AS total FROM {$table} WHERE link_id IN ($placeholders) AND created_at >= %s GROUP BY link_id, event_type",
                $args
            ) );
        } else {
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT link_id, event_type, COUNT(*) AS total FROM {$table} WHERE link_id IN ($placeholders) GROUP BY link_id, event_type",
                $link_ids
            ) );
        }
        $result = array();

        foreach ( $link_ids as $id ) {
            $result[ $id ] = array(
                'total_visits'        => 0,
                'total_signups'       => 0,
                'total_subscriptions' => 0,
                'conversion_rate'     => 0,
            );
        }

        foreach ( $rows as $row ) {
            $id = $row->link_id;
            switch ( $row->event_type ) {
                case 'visit':     $result[ $id ]['total_visits']        = (int) $row->total; break;
                case 'signup':    $result[ $id ]['total_signups']       = (int) $row->total; break;
                case 'subscribe': $result[ $id ]['total_subscriptions'] = (int) $row->total; break;
            }
        }

        foreach ( $result as $id => &$a ) {
            $signups = $a['total_signups'];
            if ( $signups > 0 ) {
                $a['conversion_rate'] = round( ( $a['total_subscriptions'] / $signups ) * 100, 2 );
            }
        }
        unset( $a );

        return $result;
    }

    /**
     * Get per-link summary (for dashboard listing).
     */
    public static function get_link_summary( $link_id ) {
        global $wpdb;
        $table = self::get_table_name();

        $total = $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE link_id = %s",
            $link_id
        ) );

        return (int) $total;
    }
}
