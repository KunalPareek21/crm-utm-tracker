/**
 * CRM UTM Tracker — Admin JavaScript
 *
 * Single JS file serving all CRM admin pages.
 * PHP data is passed via wp_localize_script as window.CRM_Data.
 *
 * @package CRM_UTM_Tracker
 */

/* ==========================================================================
 * Section A — Shared Utilities (runs on all CRM admin pages)
 * ======================================================================= */
(function() {
    'use strict';

    // Create toast container once.
    if (!document.getElementById('crm-toast-container')) {
        var tc = document.createElement('div');
        tc.id = 'crm-toast-container';
        tc.className = 'crm-toast-container';
        document.body.appendChild(tc);
    }

    /**
     * Show a toast notification.
     *
     * @param {string} msg      Message to display.
     * @param {number} duration Duration in ms (default 2500).
     */
    window.crmToast = function(msg, duration) {
        duration = duration || 2500;
        var tc = document.getElementById('crm-toast-container');
        var t = document.createElement('div');
        var icon = document.createElement('span');
        t.className = 'crm-toast';
        icon.className = 'crm-toast-icon';
        icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>';
        t.appendChild(icon);
        t.appendChild(document.createTextNode(msg));
        tc.appendChild(t);
        setTimeout(function() { t.classList.add('crm-toast-exit'); }, duration - 300);
        setTimeout(function() { t.remove(); }, duration);
    };

    /**
     * Copy an input value to clipboard.
     *
     * @param {string}      inputId ID of the input element.
     * @param {HTMLElement} btn     Button element to update text on.
     */
    window.crmCopy = function(inputId, btn) {
        var text = document.getElementById(inputId).value;
        var done = function() {
            crmToast('Copied to clipboard');
            if (btn) {
                var orig = btn.textContent;
                btn.textContent = 'Copied!';
                setTimeout(function() { btn.textContent = orig; }, 1500);
            }
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(function() {
                crmToast('Copy failed. Please copy the value manually.');
            });
        } else {
            // execCommand is deprecated; inform user to copy manually in non-secure contexts.
            crmToast('Copy unavailable. Please copy the value manually.');
        }
    };

    /**
     * Animate all metric card counters on the page.
     */
    window.crmAnimateCounters = function() {
        document.querySelectorAll('.crm-card-value[data-target]').forEach(function(el) {
            var target = parseFloat(el.getAttribute('data-target'));
            var suffix = el.getAttribute('data-suffix') || '';
            var isFloat = suffix === '%';
            var duration = 900;
            var startTime = null;

            function step(ts) {
                if (!startTime) startTime = ts;
                var progress = Math.min((ts - startTime) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                var current = target * eased;
                el.textContent = (isFloat ? current.toFixed(2) : Math.floor(current).toLocaleString()) + suffix;
                if (progress < 1) requestAnimationFrame(step);
            }
            requestAnimationFrame(step);
        });
    };

    // Auto-run counter animation on load.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', crmAnimateCounters);
    } else {
        var COUNTER_INIT_DELAY_MS = 120;
        setTimeout(crmAnimateCounters, COUNTER_INIT_DELAY_MS);
    }
}());

/* ==========================================================================
 * Section B — Dashboard Charts
 * ======================================================================= */
(function() {
    'use strict';

    if (typeof window.CRM_Data === 'undefined' || CRM_Data.page !== 'dashboard') {
        return;
    }

    var CHART_ANIM_MS = 900;
    var GAUGE_ANIM_MS = 1000;

    var tooltipStyle = {
        backgroundColor: 'rgba(26,29,46,.93)',
        titleFont: { size: 12, weight: '600' },
        bodyFont: { size: 12 },
        padding: 10,
        cornerRadius: 8,
        displayColors: true,
        boxPadding: 4,
    };

    /* Bar chart */
    new Chart(document.getElementById('crmBarChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: ['Visits', 'Signups', 'Subscriptions'],
            datasets: [{
                label: 'Events',
                data: CRM_Data.barValues.slice(0, 3),
                backgroundColor: ['rgba(67,97,238,.15)', 'rgba(46,196,182,.15)', 'rgba(123,47,190,.15)'],
                borderColor: ['#4361EE', '#2EC4B6', '#7B2FBE'],
                borderWidth: 2,
                borderRadius: 7,
                borderSkipped: false,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: CHART_ANIM_MS, easing: 'easeOutQuart' },
            plugins: { legend: { display: false }, tooltip: tooltipStyle },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 12, weight: '600' }, color: '#6b7280' }, border: { display: false } },
                y: { beginAtZero: true, grid: { color: 'rgba(232,234,240,.8)' }, ticks: { font: { size: 11 }, color: '#9ca3af', stepSize: 1 }, border: { display: false } },
            },
        },
    });

    /* Donut chart */
    new Chart(document.getElementById('crmDonutChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Visits', 'Signups', 'Subscriptions'],
            datasets: [{
                data: CRM_Data.dValues.slice(0, 3),
                backgroundColor: ['#4361EE', '#2EC4B6', '#7B2FBE', ],
                borderWidth: 0,
                hoverOffset: 6,
                borderRadius: 3,
                spacing: 3,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: CHART_ANIM_MS, easing: 'easeOutQuart', animateRotate: true },
            plugins: { legend: { display: false }, tooltip: tooltipStyle },
            cutout: '70%',
        },
    });

    /* Gauge (half-doughnut) */
    var rate = parseFloat(CRM_Data.rate);
    new Chart(document.getElementById('crmGaugeChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [rate, Math.max(0, 100 - rate)],
                backgroundColor: ['#F72585', '#f0f2f7'],
                borderWidth: 0,
                borderRadius: [8, 0],
            }],
        },
        options: {
            responsive: false,
            rotation: -90,
            circumference: 180,
            plugins: { legend: { display: false }, tooltip: { enabled: false } },
            cutout: '78%',
            animation: { duration: GAUGE_ANIM_MS, easing: 'easeOutQuart' },
        },
    });
}());

/* ==========================================================================
 * Section C — Link Detail Charts & Interactions
 * ======================================================================= */
(function() {
    'use strict';

    if (typeof window.CRM_Data === 'undefined' || CRM_Data.page !== 'link-detail') {
        return;
    }

    var linkId = CRM_Data.linkId;
    var nonce = CRM_Data.nonce;
    var ajaxUrl = CRM_Data.ajaxUrl;

    var CHART_ANIM_MS = 900;
    var GAUGE_ANIM_MS = 1000;

    var tooltipStyle = {
        backgroundColor: 'rgba(26,29,46,.93)',
        titleFont: { size: 12, weight: '600' },
        bodyFont: { size: 12 },
        padding: 10,
        cornerRadius: 8,
        displayColors: true,
        boxPadding: 4,
    };

    /* Line Chart */
    var lineChart = new Chart(document.getElementById('crmLineChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: CRM_Data.chartLabels,
            datasets: CRM_Data.chartDatasets,
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: CHART_ANIM_MS, easing: 'easeOutQuart' },
            plugins: {
                tooltip: tooltipStyle,
                legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', padding: 18, font: { size: 12, weight: '500' } } },
            },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#9ca3af', maxRotation: 0 }, border: { display: false } },
                y: { beginAtZero: true, grid: { color: 'rgba(232,234,240,.8)' }, ticks: { font: { size: 11 }, color: '#9ca3af', stepSize: 1 }, border: { display: false } },
            },
            interaction: { intersect: false, mode: 'index' },
        },
    });

    /* Donut Chart */
    var pieChart = new Chart(document.getElementById('crmPieChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: ['Visits', 'Signups', 'Subscriptions', ],
            datasets: [{
                data: CRM_Data.pieData,
                backgroundColor: CRM_Data.pieColors,
                borderWidth: 0,
                hoverOffset: 6,
                borderRadius: 3,
                spacing: 3,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: CHART_ANIM_MS, easing: 'easeOutQuart', animateRotate: true },
            plugins: { tooltip: tooltipStyle, legend: { display: false } },
            cutout: '70%',
        },
    });

    /* Gauge Chart */
    var gaugeChart = new Chart(document.getElementById('crmGaugeChart').getContext('2d'), {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [parseFloat(CRM_Data.rate), Math.max(0, 100 - parseFloat(CRM_Data.rate))],
                backgroundColor: ['#F72585', '#f0f2f7'],
                borderWidth: 0,
                borderRadius: [8, 0],
            }],
        },
        options: {
            responsive: false,
            rotation: -90,
            circumference: 180,
            plugins: { legend: { display: false }, tooltip: { enabled: false } },
            cutout: '78%',
            animation: { duration: GAUGE_ANIM_MS, easing: 'easeOutQuart' },
        },
    });

}());

/* ==========================================================================
 * Section D — Settings Page
 * ======================================================================= */
(function() {
    'use strict';

    if (typeof window.CRM_Data === 'undefined' || CRM_Data.page !== 'settings') {
        return;
    }

    /**
     * Regenerate the API key via AJAX.
     */
    window.crmRegenKey = function() {
        if (!confirm('Are you sure? The old API key will stop working immediately.')) return;
        var btn = document.getElementById('crm-regen-btn');
        btn.textContent = 'Regenerating...';
        btn.disabled = true;

        var fd = new FormData();
        fd.append('action', 'crm_regenerate_key');
        fd.append('nonce', CRM_Data.nonce);

        fetch(CRM_Data.ajaxUrl, { method: 'POST', body: fd })
            .then(function(r) {
                if (!r.ok) { throw new Error('HTTP ' + r.status); }
                return r.json();
            })
            .then(function(resp) {
                if (resp.success) {
                    document.getElementById('crm-api-key').value = resp.data.key;
                    crmToast('API key regenerated');
                } else {
                    crmToast('Failed to regenerate API key. Please try again.');
                }
                btn.textContent = 'Regenerate';
                btn.disabled = false;
            })
            .catch(function() {
                crmToast('Network error. Please check your connection and try again.');
                btn.textContent = 'Regenerate';
                btn.disabled = false;
            });
    };
}());