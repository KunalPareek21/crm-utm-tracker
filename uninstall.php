<?php
/**
 * Fired when the plugin is uninstalled via the WordPress admin.
 *
 * Removes all plugin data:
 *  - The wp_crm_events custom database table.
 *  - Plugin options stored in wp_options.
 *
 * IMPORTANT: This file must NOT require() any plugin class files.
 * WordPress loads it in isolation; the plugin bootstrap is not active.
 *
 * @package CRM_UTM_Tracker
 */

// Bail if not called by WordPress uninstall process.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Drop the events tracking table.
$table_name = $wpdb->prefix . 'crm_events';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $table_name ) . '`' );

// Remove plugin options.
delete_option( 'crm_utm_api_key' );
delete_option( 'crm_utm_tracking_domain' );
