/* FreightPro charts - loads api/analytics.php and draws whichever canvases exist on the page. */
(function () {
    'use strict';

    var PALETTE = ['#0e7c86', '#1d4ed8', '#d69e2e', '#c53030', '#6b46c1', '#2f855a', '#dd6b20'];
    var RISK_COLORS = { Low: '#38a169', Medium: '#e0a31a', High: '#d64545' };
    var CONGESTION_COLORS = { Low: '#38a169', Moderate: '#e0a31a', High: '#d64545' };

    function canvas(id) { return document.getElementById(id); }

    function showError(id, message) {
        var el = canvas(id);
        if (!el) { return; }
        el.parentNode.innerHTML = '<div class="fp-empty"><i class="bi bi-exclamation-circle"></i>' + message + '</div>';
    }

    function isEmpty(ds) { return !ds || !ds.labels || ds.labels.length === 0; }

    function draw(id, ds, config) {
        var el = canvas(id);
        if (!el) { return; }
        if (isEmpty(ds)) { showError(id, 'No data available yet.'); return; }
        new Chart(el, config);
    }

    function render(d) {
        Chart.defaults.font.family = "'Segoe UI', system-ui, sans-serif";
        Chart.defaults.color = '#55657a';

        // Freight rate trend (line)
        draw('chartTrend', d.trend, {
            type: 'line',
            data: {
                labels: d.trend.labels,
                datasets: d.trend.datasets.map(function (s, i) {
                    return { label: s.label, data: s.data, borderColor: PALETTE[i % PALETTE.length],
                             backgroundColor: PALETTE[i % PALETTE.length], tension: .3, pointRadius: 3, borderWidth: 2 };
                })
            },
            options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { position: 'bottom' } },
                scales: { y: { title: { display: true, text: 'INR per MT' }, ticks: { callback: function (v) { return '₹' + v.toLocaleString('en-IN'); } } } } }
        });

        // Vessel distribution (doughnut)
        draw('chartVessels', d.vessel_distribution, {
            type: 'doughnut',
            data: { labels: d.vessel_distribution.labels, datasets: [{ data: d.vessel_distribution.data, backgroundColor: PALETTE, borderWidth: 2 }] },
            options: { maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: 'bottom' } } }
        });

        // Risk distribution (doughnut with risk colours)
        draw('chartRisk', d.risk_distribution, {
            type: 'doughnut',
            data: { labels: d.risk_distribution.labels, datasets: [{ data: d.risk_distribution.data,
                backgroundColor: d.risk_distribution.labels.map(function (l) { return RISK_COLORS[l]; }), borderWidth: 2 }] },
            options: { maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: 'bottom' } } }
        });

        // Route comparison (bar)
        draw('chartRoutes', d.route_comparison, {
            type: 'bar',
            data: { labels: d.route_comparison.labels, datasets: [{ label: 'Panamax coal reference rate (INR/MT)', data: d.route_comparison.data, backgroundColor: '#0e7c86', borderRadius: 6 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
                scales: { y: { ticks: { callback: function (v) { return '₹' + v.toLocaleString('en-IN'); } } } } }
        });

        // Cargo distribution (bar)
        draw('chartCargo', d.cargo_distribution, {
            type: 'bar',
            data: { labels: d.cargo_distribution.labels, datasets: [{ label: 'Requested volume (MT)', data: d.cargo_distribution.data, backgroundColor: '#1d4ed8', borderRadius: 6 }] },
            options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
                scales: { y: { ticks: { callback: function (v) { return v.toLocaleString('en-IN'); } } } } }
        });

        // Port handling comparison (horizontal bar)
        draw('chartHandling', d.port_handling, {
            type: 'bar',
            data: { labels: d.port_handling.labels, datasets: [{ label: 'Handling rate (MT/day)', data: d.port_handling.data,
                backgroundColor: d.port_handling.roles.map(function (r) { return r === 'Origin' ? '#0e7c86' : '#d69e2e'; }), borderRadius: 4 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });

        // Congestion (sample waiting hours)
        draw('chartCongestion', d.congestion, {
            type: 'bar',
            data: { labels: d.congestion.labels, datasets: [{ label: 'Sample waiting time (hours)', data: d.congestion.data,
                backgroundColor: d.congestion.levels.map(function (l) { return CONGESTION_COLORS[l]; }), borderRadius: 4 }] },
            options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } } }
        });
    }

    fetch('api/analytics.php', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (json) {
            if (!json.ok) { throw new Error(json.error || 'Failed'); }
            render(json.data);
        })
        .catch(function () {
            ['chartTrend', 'chartVessels', 'chartRisk', 'chartRoutes', 'chartCargo', 'chartHandling', 'chartCongestion']
                .forEach(function (id) { showError(id, 'Charts could not be loaded.'); });
        });
})();
