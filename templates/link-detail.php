<?php
/**
 * Template: Link Detail Analytics.
 *
 * Variables available (set by CRM_Admin::render_link_detail()):
 *
 * @var WP_Post  $post         The crm_link post object.
 * @var int      $link_id      The post ID.
 * @var array    $analytics    Analytics data array for this link.
 * @var string   $tracking_url The tracking URL.
 * @var string   $source       UTM source value.
 * @var string   $medium       UTM medium value.
 * @var string   $campaign     UTM campaign value.
 * @var string   $content_utm  UTM content value.
 * @var int[]    $bar_values   Event counts in type order.
 * @var int      $bar_max      Maximum value for bar scaling.
 * @var string[] $bar_colors   Hex colors per bar.
 * @var string[] $bar_labels   Human-readable labels per bar.
 * @var int[]    $pie_data     Same as $bar_values (donut data).
 * @var string[] $pie_colors   Hex colors for donut segments.
 *
 * @package CRM_UTM_Tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>
<div class="crm-wrap">

    <!-- Breadcrumbs -->
    <div class="crm-breadcrumbs">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=crm-analytics' ) ); ?>">Dashboard</a>
        <?php echo CRM_Admin::icon( 'chevron' ); ?>
        <span><?php echo esc_html( $post->post_title ); ?></span>
    </div>

    <!-- Page Header -->
    <div class="crm-page-header">
        <div>
            <h1><?php echo esc_html( $post->post_title ); ?></h1>
            <p>Link ID: #<?php echo esc_html( $link_id ); ?> &middot; Detailed analytics &amp; event tracking</p>
        </div>
    </div>

    <!-- UTM Tags -->
    <div class="crm-utm-tags">
        <?php if ( $source )      : ?><div class="crm-utm-tag"><span class="crm-utm-tag-key">source:</span><?php echo esc_html( $source ); ?></div><?php endif; ?>
        <?php if ( $medium )      : ?><div class="crm-utm-tag"><span class="crm-utm-tag-key">medium:</span><?php echo esc_html( $medium ); ?></div><?php endif; ?>
        <?php if ( $campaign )    : ?><div class="crm-utm-tag"><span class="crm-utm-tag-key">campaign:</span><?php echo esc_html( $campaign ); ?></div><?php endif; ?>
        <?php if ( $content_utm ) : ?><div class="crm-utm-tag"><span class="crm-utm-tag-key">content:</span><?php echo esc_html( $content_utm ); ?></div><?php endif; ?>
    </div>

    <!-- Tracking URL Bar -->
    <?php if ( $tracking_url ) : ?>
    <div class="crm-url-bar">
        <span class="crm-url-bar-label">Tracking URL</span>
        <input type="text" id="detail-url" value="<?php echo esc_attr( $tracking_url ); ?>" readonly />
        <button class="crm-btn-copy" onclick="crmCopy('detail-url',this)">Copy URL</button>
    </div>
    <?php endif; ?>

    <!-- Metric Cards -->
    <div id="crm-metrics-container">
        <?php CRM_Admin::render_metric_cards( $analytics ); ?>
    </div>


    <!-- Charts Row -->
    <div class="crm-grid-3-2">
        <div class="crm-box">
            <div class="crm-box-header">
                <h3 class="crm-box-title">Events Over Time</h3>
            </div>
            <div class="crm-chart-wrap">
                <canvas id="crmLineChart" role="img" aria-label="Line chart showing events over time"></canvas>
            </div>
        </div>
        <div class="crm-box">
            <div class="crm-box-header">
                <h3 class="crm-box-title">Event Distribution</h3>
            </div>
            <div style="height:160px;position:relative;">
                <canvas id="crmPieChart" role="img" aria-label="Pie chart showing event type distribution for this link"></canvas>
            </div>
            <div class="crm-donut-legend" id="crmDetailLegend">
                <?php
                $dtypes  = array( 'Visits', 'Signups', 'Subscriptions');
                $dtotal2 = array_sum( $pie_data ) ?: 1;
                foreach ( $dtypes as $i => $t ) :
                    $pct = round( $pie_data[ $i ] / $dtotal2 * 100, 1 );
                ?>
                <div class="crm-donut-leg-item">
                    <div class="crm-donut-leg-left">
                        <span class="crm-donut-leg-dot" style="background:<?php echo esc_attr( $pie_colors[ $i ] ); ?>"></span>
                        <?php echo esc_html( $t ); ?>
                    </div>
                    <span class="crm-donut-leg-val"><?php echo esc_html( $pct ); ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Progress Bars + Gauge -->
    <div class="crm-grid-3-2">
        <div class="crm-box">
            <div class="crm-box-header"><h3 class="crm-box-title">Event Breakdown</h3></div>
            <div class="crm-bar-list" id="crmDetailBars">
                <?php foreach ( $bar_labels as $i => $bl ) :
                    $bval = $bar_values[ $i ];
                    $pct  = $bar_max > 0 ? round( $bval / $bar_max * 100, 1 ) : 0;
                ?>
                <div>
                    <div class="crm-bar-item-label">
                        <span><?php echo esc_html( $bl ); ?></span>
                        <span><?php echo esc_html( number_format( $bval ) ); ?></span>
                    </div>
                    <div class="crm-bar-track">
                        <div class="crm-bar-fill" style="width:<?php echo esc_attr( $pct ); ?>%;background:<?php echo esc_attr( $bar_colors[ $i ] ); ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="crm-box" style="display:flex;flex-direction:column;align-items:center;justify-content:center;">
            <div class="crm-box-header" style="width:100%;">
                <div>
                    <h3 class="crm-box-title">Conversion Rate</h3>
                    <p class="crm-box-sub">Signups + Subscriptions / Visits</p>
                </div>
            </div>
            <div class="crm-gauge-wrap">
                <div class="crm-gauge-canvas">
                    <canvas id="crmGaugeChart" width="200" height="120" role="img" aria-label="Gauge chart showing conversion rate for this link"></canvas>
                </div>
                <div class="crm-gauge-label">
                    <span class="crm-gauge-val" id="crmGaugeVal"><?php echo esc_html( $analytics['conversion_rate'] ); ?>%</span>
                    <small>Conversion Rate</small>
                </div>
            </div>
        </div>
    </div>


</div>
