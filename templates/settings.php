<?php
/**
 * Template: Settings Page.
 *
 * Variables available (set by CRM_Admin::render_settings()):
 *
 * @var string $api_key          Current API key.
 * @var string $tracking_domain  Current tracking domain option value.
 * @var string $home_url         Site home URL for example request.
 *
 * @package CRM_UTM_Tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="crm-wrap">
    <div class="crm-page-header">
        <div>
            <h1>Settings</h1>
            <p>Manage your CRM UTM Tracker configuration and API access</p>
        </div>
    </div>

    <!-- API Key -->
    <div class="crm-box" style="margin-bottom:18px;">
        <h2 class="crm-box-title" style="margin-bottom:14px;">API Key</h2>
        <p style="color:var(--c-muted);font-size:13px;margin:0 0 16px;line-height:1.6;">
            Include this key in the <code style="background:#f1f5f9;padding:2px 7px;border-radius:5px;font-size:12px;font-weight:600;">x-api-key</code> request header for all REST API calls.
        </p>
        <div class="crm-settings-field">
            <div class="crm-input-group">
                <input type="text" id="crm-api-key" value="<?php echo esc_attr( $api_key ); ?>" readonly />
                <button class="crm-btn crm-btn-primary" onclick="crmCopy('crm-api-key',this)">Copy Key</button>
                <button class="crm-btn crm-btn-outline" id="crm-regen-btn" onclick="crmRegenKey()">Regenerate</button>
            </div>
        </div>
    </div>

    <!-- Tracking Domain -->
    <div class="crm-box" style="margin-bottom:18px;">
        <h2 class="crm-box-title" style="margin-bottom:14px;">Tracking Domain</h2>
        <p style="color:var(--c-muted);font-size:13px;margin:0 0 16px;line-height:1.6;">
            The base URL that tracking links point to. Leave blank to default to this site's home URL.
        </p>
        <form method="post" action="options.php">
            <?php settings_fields( 'crm_utm_settings' ); ?>
            <div class="crm-settings-field">
                <label for="crm_utm_tracking_domain">Base Tracking Domain</label>
                <div class="crm-input-group">
                    <input type="text"
                           id="crm_utm_tracking_domain"
                           name="crm_utm_tracking_domain"
                           value="<?php echo esc_attr( $tracking_domain ); ?>"
                           placeholder="https://example.com/" />
                    <?php submit_button( 'Save Domain', 'primary crm-btn crm-btn-primary', 'submit', false ); ?>
                </div>
            </div>
        </form>
    </div>

    <!-- API Endpoints -->
    <div class="crm-box" style="margin-bottom:18px;">
        <h2 class="crm-box-title" style="margin-bottom:16px;">API Endpoints</h2>
        <table class="crm-table" style="max-width:700px;">
            <thead>
                <tr>
                    <th>Method</th>
                    <th>Endpoint</th>
                    <th>Description</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="crm-badge crm-badge-signup">POST</span></td>
                    <td style="font-family:monospace;font-size:13px;">/wp-json/crm/v1/track</td>
                    <td>Track a new event</td>
                </tr>
                <tr>
                    <td><span class="crm-badge crm-badge-visit">GET</span></td>
                    <td style="font-family:monospace;font-size:13px;">/wp-json/crm/v1/analytics?link_id=ID</td>
                    <td>Get analytics for a link</td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Example Request -->
    <div class="crm-box">
        <div class="crm-box-header">
            <h2 class="crm-box-title">Example Request</h2>
            <button class="crm-btn-export" onclick="crmCopy('crm-curl-val',this)" style="font-size:11px;">Copy Command</button>
        </div>
        <input type="hidden" id="crm-curl-val" value='curl -X POST <?php echo esc_attr( 'https://the-moment.io' . '/wp-json/crm/v1/track' ); ?> -H "Content-Type: application/json" -H "x-api-key: YOUR_API_KEY" -d &apos;{"link_id":"123","event_type":"visit","session_id":"abc-def","metadata":{"page":"/landing"}}&apos;' />
        <pre style="background:#0f172a;color:#e2e8f0;padding:20px 22px;border-radius:12px;overflow-x:auto;font-size:13px;line-height:1.7;margin:0;"><span style="color:#f472b6;">curl</span> -X <span style="color:#fbbf24;">POST</span> <?php echo esc_html( 'https://the-moment.io/' . '/wp-json/crm/v1/track' ); ?> \
  -H <span style="color:#34d399;">"Content-Type: application/json"</span> \
  -H <span style="color:#34d399;">"x-api-key: YOUR_API_KEY"</span> \
  -d <span style="color:#34d399;">'{
    "link_id": "123",
    "event_type": "visit",
    "session_id": "abc-def-123",
    "metadata": { "page": "/landing" }
  }'</span></pre>
    </div>
</div>
