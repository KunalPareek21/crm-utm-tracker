<?php
/**
 * Plugin Name: CRM UTM Tracker
 * Plugin URI: https://perimattic.com/
 * Description: A powerful UTM tracking and CRM analytics plugin with a modern SaaS-style dashboard, REST API endpoints, and Chart.js visualizations.
 * Version: 1.0.0
 * Author: Kunal - Perimattic
 * Author URI: https://perimattic.com/our-team/kunal-pareek/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: crm-utm-tracker
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'CRM_UTM_VERSION',    '1.0.0' );
define( 'CRM_UTM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CRM_UTM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CRM_UTM_PLUGIN_FILE', __FILE__ );

// Include required files.
require_once CRM_UTM_PLUGIN_DIR . 'includes/class-crm-database.php';
require_once CRM_UTM_PLUGIN_DIR . 'includes/class-crm-cpt.php';
require_once CRM_UTM_PLUGIN_DIR . 'includes/class-crm-rest-api.php';
require_once CRM_UTM_PLUGIN_DIR . 'includes/admin/class-crm-admin.php';
require_once CRM_UTM_PLUGIN_DIR . 'includes/admin/class-crm-ajax.php';

// Load plugin text domain for translations.
add_action( 'plugins_loaded', function () {
    load_plugin_textdomain(
        'crm-utm-tracker',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages'
    );
} );

// Activation hook – create database table and default API key.
register_activation_hook( __FILE__, array( 'CRM_Database', 'activate' ) );

// Register Custom Post Type.
add_action( 'init', array( 'CRM_CPT', 'register' ) );

// Handle CORS preflight before WordPress processes the request.
add_action( 'init', function () {
    if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'OPTIONS' === $_SERVER['REQUEST_METHOD'] &&
         isset( $_SERVER['HTTP_ORIGIN'] ) && strpos( $_SERVER['REQUEST_URI'], '/wp-json/crm/' ) !== false ) {
        CRM_Rest_API::add_cors_headers();
    }
} );

// Register REST API routes.
add_action( 'rest_api_init', array( 'CRM_Rest_API', 'register_routes' ) );

// Initialize admin and AJAX handlers when in dashboard.
if ( is_admin() ) {
    CRM_Admin::init();
    CRM_Ajax::init();
}

// Add "Settings" link on the Plugins page.
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $settings_link = '<a href="' . admin_url( 'admin.php?page=crm-settings' ) . '">Settings</a>';
    array_unshift( $links, $settings_link );
    return $links;
} );

// Deactivation confirmation modal on the Plugins page.
add_action( 'admin_footer', function () {
    $screen = get_current_screen();
    if ( ! $screen || 'plugins' !== $screen->id ) {
        return;
    }
    $plugin_slug = plugin_basename( __FILE__ );
    ?>
    <div id="crm-deactivate-modal" style="display:none;position:fixed;inset:0;z-index:999999;align-items:center;justify-content:center;background:rgba(0,0,0,.5);">
        <div style="background:#fff;border-radius:8px;padding:32px 28px;max-width:420px;width:90%;box-shadow:0 8px 32px rgba(0,0,0,.18);text-align:center;">
            <div style="font-size:40px;margin-bottom:15px;">⚠️</div>
            <h2 style="margin:0 0 10px;font-size:1.2em;color:#1d2327;">Deactivate CRM UTM Tracker?</h2>
            <p style="color:#555;margin:0 0 24px;font-size:.95em;line-height:1.5;">
                All your tracking links and analytics data will remain in the database.<br>
                You can reactivate the plugin at any time without losing any data.
            </p>
            <div style="display:flex;gap:12px;justify-content:center;">
                <a id="crm-deactivate-confirm" href="#" style="display:inline-block;padding:10px 22px;background:#d63638;color:#fff;border-radius:5px;text-decoration:none;font-weight:600;font-size:.95em;">Yes, Deactivate</a>
                <button id="crm-deactivate-cancel" style="padding:10px 22px;background:#f0f0f1;color:#1d2327;border:none;border-radius:5px;cursor:pointer;font-weight:600;font-size:.95em;">Cancel</button>
            </div>
        </div>
    </div>
    <script>
    (function(){
        var modal   = document.getElementById('crm-deactivate-modal');
        var confirm = document.getElementById('crm-deactivate-confirm');
        var cancel  = document.getElementById('crm-deactivate-cancel');
        var slug    = '<?php echo esc_js( $plugin_slug ); ?>';
        // Find the deactivate link for this plugin only
        var deactivateLink = document.querySelector('tr[data-slug="' + slug.split('/')[0] + '"] .deactivate a');

        if ( ! deactivateLink ) return;

        deactivateLink.addEventListener('click', function(e){
            e.preventDefault();
            confirm.href = deactivateLink.href;
            modal.style.display = 'flex';
        });

        cancel.addEventListener('click', function(){
            modal.style.display = 'none';
        });

        modal.addEventListener('click', function(e){
            if ( e.target === modal ) modal.style.display = 'none';
        });
    })();
    </script>
    <?php
} );
