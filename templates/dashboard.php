<?php
/**
 * Template: Analytics Dashboard.
 *
 * Variables available (set by CRM_Admin::render_dashboard()):
 *
 * @var array    $analytics   Global analytics data array.
 * @var WP_Post[] $links      Array of crm_link posts.
 * @var int[]    $bar_values  Event counts in type order.
 * @var int      $bar_max     Maximum value for bar scaling.
 * @var string[] $bar_colors  Hex colors per bar (indexed).
 * @var int[]    $dvalues     Same as $bar_values (donut data).
 * @var int      $dtotal      Sum of $dvalues (min 1).
 * @var string[] $dcolors     Hex colors for donut segments.
 *
 * @package CRM_UTM_Tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$bar_labels = array_values( CRM_Admin::get_type_names() );
?>
<div class="crm-wrap">

    <!-- Page Header -->
    <div class="crm-page-header">
        <div>
            <h1>CRM Analytics</h1>
            <p>Track and analyze your marketing campaigns</p>
        </div>
        <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=crm_link' ) ); ?>" class="crm-btn crm-btn-primary">
            <?php echo CRM_Admin::icon( 'plus' ); ?> New CRM Link
        </a>
    </div>

    <!-- Metric Cards -->
    <?php CRM_Admin::render_metric_cards( $analytics ); ?>

    <!-- Charts Row -->
    <div class="crm-grid-3-2">

        <!-- Bar Chart (events overview) -->
        <div class="crm-box">
            <div class="crm-box-header">
                <div>
                    <h3 class="crm-box-title">Events Overview</h3>
                    <p class="crm-box-sub">Total events by type &middot; All links</p>
                </div>
            </div>
            <div class="crm-chart-wrap">
                <canvas id="crmBarChart" role="img" aria-label="Bar chart showing total events by type"></canvas>
            </div>
        </div>

        <!-- Donut + legend -->
        <div class="crm-box">
            <div class="crm-box-header">
                <div>
                    <h3 class="crm-box-title">Event Distribution</h3>
                    <p class="crm-box-sub">Breakdown by type</p>
                </div>
            </div>
            <div style="height:160px;position:relative;">
                <canvas id="crmDonutChart" role="img" aria-label="Donut chart showing event type distribution"></canvas>
            </div>
            <div class="crm-donut-legend" id="crmDonutLegend">
                <?php
                $dtypes = array( 'Visits', 'Signups', 'Subscriptions' );
                foreach ( $dtypes as $i => $t ) :
                    $pct = round( $dvalues[ $i ] / $dtotal * 100, 1 );
                ?>
                <div class="crm-donut-leg-item">
                    <div class="crm-donut-leg-left">
                        <span class="crm-donut-leg-dot" style="background:<?php echo esc_attr( $dcolors[ $i ] ); ?>"></span>
                        <?php echo esc_html( $t ); ?>
                    </div>
                    <span class="crm-donut-leg-val"><?php echo esc_html( $pct ); ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Second charts row: progress bars + gauge -->
    <div class="crm-grid-3-2" style="margin-bottom:22px;">

        <!-- Horizontal progress bars -->
        <div class="crm-box">
            <div class="crm-box-header">
                <div>
                    <h3 class="crm-box-title">Event Breakdown</h3>
                    <p class="crm-box-sub">Relative distribution</p>
                </div>
            </div>
            <div class="crm-bar-list">
                <?php foreach ( $bar_labels as $i => $label ) :
                    $bval = $bar_values[ $i ];
                    $pct  = $bar_max > 0 ? round( $bval / $bar_max * 100, 1 ) : 0;
                ?>
                <div>
                    <div class="crm-bar-item-label">
                        <span><?php echo esc_html( $label ); ?></span>
                        <span><?php echo esc_html( number_format( $bval ) ); ?></span>
                    </div>
                    <div class="crm-bar-track">
                        <div class="crm-bar-fill" style="width:<?php echo esc_attr( $pct ); ?>%;background:<?php echo esc_attr( $bar_colors[ $i ] ); ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Conversion Gauge -->
        <div class="crm-box" style="display:flex;flex-direction:column;align-items:center;justify-content:center;">
            <div class="crm-box-header" style="width:100%;">
                <div>
                    <h3 class="crm-box-title">Conversion Rate</h3>
                    <p class="crm-box-sub">Signups + Subscriptions / Visits</p>
                </div>
            </div>
            <div class="crm-gauge-wrap">
                <div class="crm-gauge-canvas">
                    <canvas id="crmGaugeChart" width="200" height="120" role="img" aria-label="Gauge chart showing conversion rate"></canvas>
                </div>
                <div class="crm-gauge-label">
                    <span class="crm-gauge-val" id="crmGaugeVal"><?php echo esc_html( $analytics['conversion_rate'] ); ?>%</span>
                    <small>Conversion Rate</small>
                </div>
            </div>
        </div>
    </div>

    <!-- CRM Links Section -->
    <div class="crm-box">
        <div class="crm-box-header">
            <h2 class="crm-box-title" style="font-size:16px;">Your CRM Links</h2>
            <span class="crm-live-dot">Live</span>
        </div>

        <?php if ( empty( $links ) ) : ?>
            <div class="crm-empty">
                <div class="crm-empty-icon"><?php echo CRM_Admin::icon( 'inbox' ); ?></div>
                <h3>No CRM links yet</h3>
                <p>Create your first tracking link to start collecting analytics data.</p>
                <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=crm_link' ) ); ?>" class="crm-btn crm-btn-primary">
                    <?php echo CRM_Admin::icon( 'plus' ); ?> Create Your First Link
                </a>
            </div>
        <?php else : ?>
            <div class="crm-links-grid">
                <?php foreach ( $links as $link ) :
                    $post_id        = $link->ID;
                    $tracking_url   = get_post_meta( $post_id, '_crm_tracking_url', true );
                    $source         = get_post_meta( $post_id, '_crm_utm_source', true );
                    $medium         = get_post_meta( $post_id, '_crm_utm_medium', true );
                    $campaign       = get_post_meta( $post_id, '_crm_utm_campaign', true );
                    $link_analytics = isset( $bulk_analytics[ (string) $post_id ] ) ? $bulk_analytics[ (string) $post_id ] : array( 'total_visits' => 0, 'total_signups' => 0, 'total_subscriptions' => 0, 'conversion_rate' => 0 );
                    $detail_url     = wp_nonce_url( admin_url( 'admin.php?page=crm-link-detail&link_id=' . $post_id ), 'crm_link_detail' );
                ?>
                <div class="crm-link-card">
                    <div class="crm-link-card-header">
                        <h3 class="crm-link-card-title"><?php echo esc_html( $link->post_title ); ?></h3>
                        <span class="crm-link-card-id">#<?php echo esc_html( $post_id ); ?></span>
                    </div>
                    <div class="crm-link-card-meta">
                        <?php if ( $source )   : ?><span class="crm-link-card-tag"><?php echo esc_html( $source );   ?></span><?php endif; ?>
                        <?php if ( $medium )   : ?><span class="crm-link-card-tag"><?php echo esc_html( $medium );   ?></span><?php endif; ?>
                        <?php if ( $campaign ) : ?><span class="crm-link-card-tag"><?php echo esc_html( $campaign ); ?></span><?php endif; ?>
                    </div>
                    <?php if ( $tracking_url ) : ?>
                    <div class="crm-link-card-url">
                        <input type="text" value="<?php echo esc_attr( $tracking_url ); ?>" readonly id="url-<?php echo esc_attr( $post_id ); ?>" />
                        <button class="crm-btn-copy" onclick="crmCopy('url-<?php echo esc_attr( $post_id ); ?>',this)">Copy</button>
                    </div>
                    <?php endif; ?>
                    <div class="crm-link-card-footer">
                        <div class="crm-link-card-stats">
                            <div class="crm-link-card-stat">
                                <strong><?php echo esc_html( number_format( $link_analytics['total_visits'] ) ); ?></strong> visits
                            </div>
                            <div class="crm-link-card-stat">
                                <strong><?php echo esc_html( number_format( $link_analytics['total_signups'] ) ); ?></strong> signups
                            </div>
                            <div class="crm-link-card-stat">
                                <strong><?php echo esc_html( $link_analytics['conversion_rate'] ); ?>%</strong> conv.
                            </div>
                        </div>
                        <a href="<?php echo esc_url( $detail_url ); ?>" class="crm-btn crm-btn-outline crm-btn-sm">View Analytics</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
