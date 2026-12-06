<?php
/**
 * FreightPro — East Coast Port Monitoring
 * Surveillance of overseas inbound bulk shipping corridors,
 * port congestion, and anchorage wait times across India's East Coast.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/port_monitoring_data.php';
require_login();

// ── Rolling 7-Calendar-Day Window ────────────────────────────────────────────
$dates = get_monitoring_date_range();
$validDateStrings = array_column($dates, 'date');

$selectedDate = trim((string) ($_GET['date'] ?? ''));
$isOverviewMode = ($selectedDate === 'overview');

if (!$isOverviewMode && !in_array($selectedDate, $validDateStrings, true)) {
    // Default to most recent calendar date (today)
    $selectedDate = end($validDateStrings);
}

$allMonitoringData = get_all_port_monitoring_data();
$activeDayData = $allMonitoringData[$selectedDate] ?? end($allMonitoringData);
$destPorts = $activeDayData['destinations'];
$originPorts = $activeDayData['origins'];
$routes = $activeDayData['routes'];
$summary = $activeDayData['summary'];
$trendSeries = get_7day_trend_series($allMonitoringData);

$pageTitle    = __('hdr_port_monitoring', 'East Coast Port Monitoring');
$activePage   = 'map';
$extraStyles  = [
    'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css',
];
$extraScripts = [
    'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js',
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js',
];
require __DIR__ . '/includes/header.php';
?>

<!-- ── Page Title & Controls Bar ─────────────────────────────────────────── -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h5 mb-0">
            <i class="bi bi-geo-alt-fill text-primary me-1"></i>
            <?= h(__('hdr_port_monitoring', 'East Coast Port Monitoring')) ?>
        </h2>
        <small class="text-muted">Overseas inbound bulk shipping corridors, port congestion, and anchorage queuing times.</small>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-light text-secondary border px-2 py-1">
            <i class="bi bi-compass me-1"></i>Indian Ocean &amp; Bay of Bengal Corridors
        </span>
    </div>
</div>

<!-- ── Rolling 7-Day Date Filter Bar ──────────────────────────────────────── -->
<div class="fp-card mb-3 p-2">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="fw-semibold small text-muted text-uppercase me-1">
                <i class="bi bi-calendar3 me-1"></i>Date Window:
            </span>
            <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="7-Day Monitoring Filter" id="dateFilterGroup">
                <?php foreach ($dates as $d): ?>
                    <button type="button"
                            class="btn btn-outline-secondary date-pill-btn<?= (!$isOverviewMode && $d['date'] === $selectedDate) ? ' active fw-bold bg-primary text-white border-primary' : '' ?>"
                            data-date="<?= h($d['date']) ?>"
                            onclick="selectDate('<?= h($d['date']) ?>')"
                            title="View conditions for <?= h($d['date']) ?>">
                        <?= h($d['label']) ?>
                    </button>
                <?php endforeach; ?>
                <button type="button"
                        class="btn btn-outline-secondary date-pill-btn<?= $isOverviewMode ? ' active fw-bold bg-primary text-white border-primary' : '' ?>"
                        data-date="overview"
                        onclick="selectDate('overview')"
                        title="View 7-day cumulative coastal overview">
                    <i class="bi bi-layers me-1"></i>7-Day Overview
                </button>
            </div>
        </div>
        <div class="small text-muted" id="selectedDateDisplay">
            <?php if ($isOverviewMode): ?>
                Displaying: <strong class="text-dark">7-Day Cumulative Coastal Overview (<?= h($dates[0]['short']) ?> &ndash; <?= h(end($dates)['short']) ?>)</strong>
            <?php else: ?>
                Selected Date: <strong class="text-dark"><?= h(date('l, d F Y', strtotime($selectedDate))) ?></strong>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ── Coastal Activity KPI Cards ─────────────────────────────────────────── -->
<div class="row g-3 mb-3" id="kpiCardsRow">
    <div class="col-6 col-lg-3">
        <div class="fp-card fp-kpi text-center">
            <div class="fp-kpi-icon kpi-blue"><i class="bi bi-box-seam"></i></div>
            <div>
                <div class="fp-kpi-value" id="kpiTotalRouteShips"><?= (int)$summary['total_route_vessels'] ?></div>
                <div class="fp-kpi-label">Inbound Corridor Vessels</div>
                <div class="small text-muted">Active fixtures in transit</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="fp-card fp-kpi text-center">
            <div class="fp-kpi-icon kpi-amber"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="fp-kpi-value" id="kpiAvgWaitHours"><?= number_format((float)$summary['avg_wait_hours'], 1) ?><span class="fp-kpi-unit">hrs</span></div>
                <div class="fp-kpi-label">Avg. Anchorage Waiting</div>
                <div class="small text-muted">East Coast terminal average</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="fp-card fp-kpi text-center">
            <div class="fp-kpi-icon kpi-teal"><i class="bi bi-pie-chart"></i></div>
            <div>
                <div class="fp-kpi-value fs-5" id="kpiStatusBalance">
                    <span class="text-success"><?= (int)$summary['counts_by_level']['Low'] ?>L</span> &middot;
                    <span class="text-warning"><?= (int)$summary['counts_by_level']['Moderate'] ?>M</span> &middot;
                    <span class="text-danger"><?= (int)$summary['counts_by_level']['High'] ?>H</span>
                </div>
                <div class="fp-kpi-label">Congestion Distribution</div>
                <div class="small text-muted">8 East Coast bulk terminals</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="fp-card fp-kpi text-center">
            <div class="fp-kpi-icon kpi-red"><i class="bi bi-exclamation-triangle"></i></div>
            <div>
                <div class="fp-kpi-value fs-6 text-danger fw-bold" id="kpiBottleneckName" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                    <?= h($summary['bottleneck_port']['name'] ?? 'None') ?>
                </div>
                <div class="fp-kpi-label">Highest Anchorage Delay</div>
                <div class="small text-muted" id="kpiBottleneckDetail">
                    Wait: <strong><?= (int)($summary['bottleneck_port']['waiting_hours'] ?? 0) ?>h</strong> &middot; <?= (int)($summary['bottleneck_port']['shipment_count'] ?? 0) ?> vessels
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ── Interactive Map & Trends Row ───────────────────────────────────────── -->
<div class="row g-3 mb-3">
    <!-- Map Container -->
    <div class="col-lg-8">
        <div class="fp-card h-100 position-relative">
            <div class="fp-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span>
                    <i class="bi bi-globe-americas text-primary me-1"></i>
                    <strong>International Trade Corridors &amp; Port Surveillance</strong>
                </span>
                <div class="d-flex gap-1 flex-wrap" id="mapQuickZoom">
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" type="button" onclick="zoomView('global')" title="View all international corridors">All Corridors</button>
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" type="button" onclick="zoomView('east_coast')" title="Zoom into India East Coast ports">India East Coast</button>
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" type="button" onclick="zoomView('australia')" title="Australia to India corridor">Australia</button>
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" type="button" onclick="zoomView('africa')" title="South Africa to India corridor">South Africa</button>
                    <button class="btn btn-outline-secondary btn-sm py-0 px-2" type="button" onclick="zoomView('indonesia')" title="Indonesia to India corridor">Indonesia</button>
                </div>
            </div>
            
            <div class="fp-card-body p-0 position-relative">
                <!-- Leaflet Map DOM Element -->
                <div id="portMap" style="height: 540px; width: 100%; z-index: 1; background: #e5edf4;">
                    <noscript>
                        <div class="p-4 text-center">
                            <i class="bi bi-info-circle text-muted fs-3 mb-2 d-block"></i>
                            <strong>JavaScript is required for the interactive map.</strong>
                            <p class="text-muted small">Please view the complete port monitoring data in the table below.</p>
                        </div>
                    </noscript>
                </div>

                <!-- Map Legend Overlay -->
                <div class="position-absolute bottom-0 start-0 m-3 p-2 bg-white rounded shadow-sm border small" style="z-index: 500; max-width: 290px; opacity: 0.96;">
                    <div class="fw-semibold mb-1 small text-uppercase text-muted"><i class="bi bi-palette me-1"></i>Map Legend</div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge rounded-circle p-1" style="background:#10b981; width:12px; height:12px; display:inline-block;"></span>
                        <span><strong>Low Congestion:</strong> &lt; 24h wait (berths clear)</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge rounded-circle p-1" style="background:#f59e0b; width:12px; height:12px; display:inline-block;"></span>
                        <span><strong>Moderate Congestion:</strong> 24&ndash;45h wait</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge rounded-circle p-1" style="background:#ef4444; width:12px; height:12px; display:inline-block;"></span>
                        <span><strong>High Congestion:</strong> &gt; 45h wait</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-1 pt-1 border-top">
                        <span class="badge rounded-1 p-1" style="background:#1e40af; width:12px; height:12px; display:inline-block;"></span>
                        <span><strong>Overseas Origin:</strong> Bulk Export Hub</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span style="display:inline-block; width:16px; border-top:2.5px dashed #0284c7;"></span>
                        <span class="text-muted">Inbound Shipping Corridor</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 7-Day Coastal Trend & Active Corridors -->
    <div class="col-lg-4">
        <!-- 7-Day Wait Time Trend Chart -->
        <div class="fp-card mb-3">
            <div class="fp-card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-graph-up text-primary me-1"></i>7-Day Anchorage Delay Trend</span>
                <span class="small text-muted">Rolling Week</span>
            </div>
            <div class="fp-card-body">
                <div style="height: 180px;">
                    <canvas id="chartCoastWaitTrend"></canvas>
                </div>
                <div class="small text-muted mt-2 text-center">
                    Average queuing delay (hours) across East Coast terminals.
                </div>
            </div>
        </div>

        <!-- Active Maritime Trade Corridors -->
        <div class="fp-card">
            <div class="fp-card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-signpost-split text-primary me-1"></i>Overseas Shipping Corridors</span>
                <span class="badge bg-light text-secondary border">6 Routes</span>
            </div>
            <div class="list-group list-group-flush small" style="max-height: 255px; overflow-y: auto;" id="corridorsListGroup">
                <?php foreach ($routes as $r): ?>
                    <div class="list-group-item py-2">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <strong class="text-dark d-block"><?= h($r['name']) ?></strong>
                                <span class="text-muted small"><?= h($r['cargo']) ?> &middot; <?= h($r['vessel_class']) ?></span>
                            </div>
                            <span class="badge bg-primary-subtle text-primary border ms-2">
                                <?= (int)$r['active_shipments'] ?> fixtures
                            </span>
                        </div>
                        <div class="small text-muted mt-1">
                            <?= number_format((int)$r['distance_nm']) ?> NM &middot; Transit: <?= h($r['typical_days']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ── East Coast Destination Terminals Status Table ──────────────────────── -->
<div class="fp-card mb-3">
    <div class="fp-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>
            <i class="bi bi-table text-primary me-1"></i>
            <strong id="tableHeaderTitle">East Coast Terminals Status &mdash; <?= h(date('d M Y', strtotime($selectedDate))) ?></strong>
        </span>
        <div class="d-flex gap-2">
            <span class="badge bg-light text-secondary border">8 Destination Terminals</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table fp-table align-middle mb-0" id="portStatusTable">
            <thead>
                <tr>
                    <th>Terminal</th>
                    <th>State &amp; Region</th>
                    <th>Congestion Status</th>
                    <th class="text-end">Est. Wait Hours</th>
                    <th class="text-end">Congestion Score</th>
                    <th class="text-end">Active Vessels</th>
                    <th class="text-end">Max Draft</th>
                    <th class="text-end">Daily Handling</th>
                    <th>Primary Bulk Cargoes</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody id="portTableBody">
                <?php foreach ($destPorts as $p): ?>
                    <tr id="row-<?= h($p['id']) ?>">
                        <td>
                            <a href="javascript:void(0)" onclick="focusPort('<?= h($p['id']) ?>')" class="fw-bold text-decoration-none">
                                <i class="bi bi-geo-alt-fill me-1" style="color:<?= h($p['color']) ?>"></i>
                                <?= h($p['name']) ?>
                            </a>
                        </td>
                        <td>
                            <div class="small fw-semibold"><?= h($p['state']) ?></div>
                            <small class="text-muted"><?= h($p['country']) ?></small>
                        </td>
                        <td>
                            <span class="badge bg-<?= h($p['badge_class']) ?>">
                                <?= h($p['congestion_level']) ?>
                            </span>
                        </td>
                        <td class="text-end fw-bold">
                            <?= (int)$p['waiting_hours'] ?> <small class="text-muted fw-normal">hrs</small>
                        </td>
                        <td class="text-end">
                            <div class="d-flex align-items-center justify-content-end gap-2">
                                <span class="small fw-semibold"><?= (int)$p['congestion_score'] ?>/100</span>
                                <div class="progress" style="width: 48px; height: 6px;">
                                    <div class="progress-bar bg-<?= h($p['badge_class']) ?>" role="progressbar" style="width: <?= (int)$p['congestion_score'] ?>%"></div>
                                </div>
                            </div>
                        </td>
                        <td class="text-end fw-semibold">
                            <?= (int)$p['shipment_count'] ?> <small class="text-muted fw-normal">vsls</small>
                        </td>
                        <td class="text-end">
                            <?= number_format((float)$p['max_draft'], 1) ?> m
                        </td>
                        <td class="text-end small">
                            <?= number_format((float)$p['handling_rate']) ?> MT/d
                        </td>
                        <td class="small text-muted" style="max-width: 220px;">
                            <?= h($p['cargoes']) ?>
                        </td>
                        <td class="text-end">
                            <?php if (!empty($p['db_port_id'])): ?>
                                <a href="analysis.php?destination_port_id=<?= (int)$p['db_port_id'] ?>" class="btn btn-sm btn-outline-primary" title="Analyse freight for this port">
                                    <i class="bi bi-calculator me-1"></i>Analyse
                                </a>
                            <?php else: ?>
                                <a href="analysis.php" class="btn btn-sm btn-outline-secondary" title="Open freight analysis">
                                    <i class="bi bi-search me-1"></i>Analysis
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── JavaScript for Leaflet Map, Polylines, and Dynamic Date Switching ─── -->
<script>
// Complete 7-day dataset and metadata injected from PHP
window.allData = <?= json_encode($allMonitoringData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
window.datesList = <?= json_encode($dates) ?>;
window.trendLabels = <?= json_encode($trendSeries['labels']) ?>;
window.trendWaitData = <?= json_encode($trendSeries['wait_trend']) ?>;
window.activeDate = "<?= h($selectedDate) ?>";

var mapInstance = null;
var destMarkers = {};
var originMarkers = {};
var routePolylines = [];
var trendChartInstance = null;

document.addEventListener('DOMContentLoaded', function () {
    if (typeof L !== 'undefined') {
        initMap();
    } else {
        showMapFallback();
    }

    if (typeof Chart !== 'undefined') {
        initWaitTrendChart();
    }
});

function initMap() {
    try {
        // Center on Indian Ocean / Indo-Pacific trade corridor
        mapInstance = L.map('portMap', {
            center: [2.0, 92.0],
            zoom: 3,
            minZoom: 2,
            maxZoom: 12,
            maxBounds: [[-50.0, 10.0], [45.0, 175.0]]
        });

        // OpenStreetMap tile layer (free, no API key required)
        var tileLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors &middot; FreightPro'
        }).addTo(mapInstance);

        // Initial render of markers and routes for the active date
        renderMapData(window.activeDate);

        // Fit initial bounds to show both overseas origins and East Coast India
        zoomView('global');

    } catch (e) {
        console.error('Error initializing map:', e);
        showMapFallback();
    }
}

function renderMapData(dateKey) {
    if (!mapInstance) return;

    var isOverview = (dateKey === 'overview');
    var currentDayObj = isOverview ? compute7DayOverview() : (window.allData[dateKey] || window.allData[Object.keys(window.allData)[0]]);

    // 1. Clear existing destination markers & route lines
    Object.keys(destMarkers).forEach(function (k) { mapInstance.removeLayer(destMarkers[k]); });
    destMarkers = {};
    routePolylines.forEach(function (l) { mapInstance.removeLayer(l); });
    routePolylines = [];

    // 2. Render Overseas Origin Ports (Fixed, distinct blue badges)
    if (Object.keys(originMarkers).length === 0) {
        var origins = currentDayObj.origins;
        Object.keys(origins).forEach(function (k) {
            var o = origins[k];
            var originIcon = L.divIcon({
                className: 'fp-origin-pin-container',
                html: '<div style="position:relative; width:28px; height:28px; cursor:pointer;" title="' + o.name + ' (' + o.country + ')">' +
                      '  <div style="width:24px; height:24px; border-radius:5px; background:#1e40af; border:2px solid #ffffff; box-shadow:0 2px 6px rgba(0,0,0,0.35); display:flex; align-items:center; justify-content:center; color:#fff; font-size:12px; font-weight:bold;">⚓</div>' +
                      '</div>',
                iconSize: [28, 28],
                iconAnchor: [14, 14],
                popupAnchor: [0, -14]
            });

            var marker = L.marker([o.lat, o.lng], { icon: originIcon }).addTo(mapInstance);
            var popupHtml = 
                '<div style="min-width:240px; font-family:inherit;">' +
                '  <div style="border-bottom:1px solid #e2e8f0; padding-bottom:5px; margin-bottom:6px; display:flex; justify-content:space-between; align-items:center;">' +
                '    <strong style="font-size:1rem; color:#1e3a8a;">' + o.name + '</strong>' +
                '    <span class="badge bg-primary" style="font-size:0.75rem;">Overseas Origin</span>' +
                '  </div>' +
                '  <div style="font-size:0.8rem; color:#64748b; margin-bottom:6px;">' + o.country + ' &middot; ' + o.facility + '</div>' +
                '  <div style="background:#f8fafc; padding:6px 8px; border-radius:5px; font-size:0.8rem; margin-bottom:6px;">' +
                '    <div><strong>Primary Cargo:</strong> ' + o.cargo + '</div>' +
                '    <div><strong>Annual Throughput:</strong> ' + o.annual_mt + '</div>' +
                '    <div><strong>Distance:</strong> ' + o.distance_nm + '</div>' +
                '  </div>' +
                '  <div class="text-end">' +
                '    <a href="analysis.php" class="btn btn-sm btn-primary py-0 px-2" style="font-size:0.75rem;"><i class="bi bi-plus-circle me-1"></i>New Analysis</a>' +
                '  </div>' +
                '</div>';

            marker.bindPopup(popupHtml);
            originMarkers[k] = marker;
        });
    }

    // 3. Render Shipping Corridors (Polylines)
    var corridors = currentDayObj.routes;
    corridors.forEach(function (r) {
        var polyline = L.polyline(r.waypoints, {
            color: '#0284c7',
            weight: 2.5,
            dashArray: '6, 8',
            opacity: 0.8,
            smoothFactor: 1.5
        }).addTo(mapInstance);

        var tooltipContent = '<strong>' + r.name + '</strong><br>' + r.cargo + ' &middot; ' + (r.active_shipments || 4) + ' fixtures in transit';
        polyline.bindTooltip(tooltipContent, { sticky: true });
        routePolylines.push(polyline);
    });

    // 4. Render East Coast Destination Terminals (Color-coded by congestion)
    var destinations = currentDayObj.destinations;
    Object.keys(destinations).forEach(function (k) {
        var p = destinations[k];
        var markerColor = p.color;

        var destIcon = L.divIcon({
            className: 'fp-dest-pin-container',
            html: '<div style="position:relative; width:30px; height:30px; cursor:pointer;" title="' + p.name + ' (' + p.congestion_level + ')">' +
                  '  <div style="position:absolute; width:28px; height:28px; border-radius:50%; background:' + markerColor + '; opacity:0.32; animation: pulse 2s infinite;"></div>' +
                  '  <div style="position:absolute; top:4px; left:4px; width:20px; height:20px; border-radius:50%; background:' + markerColor + '; border:2.5px solid #ffffff; box-shadow:0 2px 5px rgba(0,0,0,0.35);"></div>' +
                  '</div>',
            iconSize: [30, 30],
            iconAnchor: [15, 15],
            popupAnchor: [0, -15]
        });

        var marker = L.marker([p.lat, p.lng], { icon: destIcon }).addTo(mapInstance);

        var popupHtml = 
            '<div style="min-width:260px; font-family:inherit;">' +
            '  <div style="border-bottom:1px solid #e2e8f0; padding-bottom:5px; margin-bottom:6px; display:flex; justify-content:space-between; align-items:center;">' +
            '    <strong style="font-size:1.02rem; color:#0f172a;">' + p.name + '</strong>' +
            '    <span style="font-size:0.75rem; font-weight:600; padding:2px 8px; border-radius:12px; background:' + (p.badge_class === 'danger' ? '#fee2e2; color:#b91c1c' : (p.badge_class === 'warning' ? '#fef3c7; color:#b45309' : '#d1fae5; color:#047857')) + ';">' + p.congestion_level + '</span>' +
            '  </div>' +
            '  <div style="font-size:0.8rem; color:#64748b; margin-bottom:6px;">' + p.state + ', India &middot; ' + p.type + '</div>' +
            '  <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px; background:#f8fafc; padding:6px 8px; border-radius:6px; margin-bottom:6px; font-size:0.82rem;">' +
            '    <div><span style="color:#64748b; display:block;">Est. Wait:</span><strong style="font-size:1.05rem; color:#0f172a;">' + p.waiting_hours + ' hrs</strong></div>' +
            '    <div><span style="color:#64748b; display:block;">Active Vessels:</span><strong style="font-size:1.05rem; color:#0f172a;">' + p.shipment_count + ' ships</strong></div>' +
            '    <div><span style="color:#64748b; display:block;">Max Draft:</span><strong>' + p.max_draft + ' m</strong></div>' +
            '    <div><span style="color:#64748b; display:block;">Handling:</span><strong>' + Number(p.handling_rate).toLocaleString('en-IN') + ' MT/d</strong></div>' +
            '  </div>' +
            '  <div style="font-size:0.78rem; color:#475569; margin-bottom:8px; line-height:1.35;">' + p.operational_note + '</div>' +
            '  <div style="text-align:right;">' +
                 (p.db_port_id ? '<a href="analysis.php?destination_port_id=' + p.db_port_id + '" class="btn btn-sm btn-primary py-1 px-2" style="font-size:0.8rem; background:#0e7c86; border-color:#0e7c86;"><i class="bi bi-search me-1"></i>New Freight Analysis &rarr;</a>' : '<a href="analysis.php" class="btn btn-sm btn-secondary py-1 px-2" style="font-size:0.8rem;">Analyse Freight &rarr;</a>') +
            '  </div>' +
            '</div>';

        marker.bindPopup(popupHtml);
        destMarkers[k] = marker;
    });
}

function compute7DayOverview() {
    var dates = Object.keys(window.allData);
    var sampleDay = window.allData[dates[0]];
    var totalDays = dates.length;

    var avgDestinations = {};
    Object.keys(sampleDay.destinations).forEach(function (k) {
        var baseP = sampleDay.destinations[k];
        var sumWait = 0;
        var sumShips = 0;
        dates.forEach(function (d) {
            sumWait += window.allData[d].destinations[k].waiting_hours;
            sumShips += window.allData[d].destinations[k].shipment_count;
        });
        var avgWait = Math.round(sumWait / totalDays);
        var avgShips = Math.round(sumShips / totalDays);

        var level = avgWait > 45 ? 'High' : (avgWait >= 22 ? 'Moderate' : 'Low');
        var color = level === 'High' ? '#ef4444' : (level === 'Moderate' ? '#f59e0b' : '#10b981');
        var badge = level === 'High' ? 'danger' : (level === 'Moderate' ? 'warning' : 'success');
        var score = level === 'High' ? Math.min(98, 70 + (avgWait - 45)) : (level === 'Moderate' ? 40 + (avgWait - 22) : Math.max(12, avgWait * 1.8));

        avgDestinations[k] = Object.assign({}, baseP, {
            waiting_hours: avgWait,
            shipment_count: avgShips,
            congestion_level: level,
            color: color,
            badge_class: badge,
            congestion_score: score,
            operational_note: '7-day composite average conditions across seasonal discharge operations.'
        });
    });

    var sumRouteVessels = 0;
    var avgRoutes = sampleDay.routes.map(function (r, rIdx) {
        var sumTraffic = 0;
        dates.forEach(function (d) {
            sumTraffic += (window.allData[d].routes[rIdx].active_shipments || 4);
        });
        var meanTraffic = Math.round(sumTraffic / totalDays);
        sumRouteVessels += meanTraffic;
        return Object.assign({}, r, { active_shipments: meanTraffic });
    });

    var totalWaitAcross = 0;
    var totalShipsAcross = 0;
    var countsLevel = { 'Low': 0, 'Moderate': 0, 'High': 0 };
    var bottleneck = null;
    var maxW = -1;

    Object.keys(avgDestinations).forEach(function (k) {
        var p = avgDestinations[k];
        totalWaitAcross += p.waiting_hours;
        totalShipsAcross += p.shipment_count;
        countsLevel[p.congestion_level]++;
        if (p.waiting_hours > maxW) {
            maxW = p.waiting_hours;
            bottleneck = p;
        }
    });

    return {
        date: 'overview',
        destinations: avgDestinations,
        origins: sampleDay.origins,
        routes: avgRoutes,
        summary: {
            selected_date: 'overview',
            total_shipments: totalShipsAcross,
            total_route_vessels: sumRouteVessels,
            avg_wait_hours: Number((totalWaitAcross / Object.keys(avgDestinations).length).toFixed(1)),
            counts_by_level: countsLevel,
            bottleneck_port: bottleneck
        }
    };
}

function selectDate(dateKey) {
    window.activeDate = dateKey;

    // 1. Update Date Pill Active Styling
    var buttons = document.querySelectorAll('#dateFilterGroup .date-pill-btn');
    buttons.forEach(function (btn) {
        if (btn.getAttribute('data-date') === dateKey) {
            btn.className = 'btn btn-outline-secondary date-pill-btn active fw-bold bg-primary text-white border-primary';
        } else {
            btn.className = 'btn btn-outline-secondary date-pill-btn';
        }
    });

    // 2. Update Display Title & Header
    var displayEl = document.getElementById('selectedDateDisplay');
    var tableHeaderTitle = document.getElementById('tableHeaderTitle');
    if (dateKey === 'overview') {
        var oldest = window.datesList[0].short;
        var newest = window.datesList[window.datesList.length - 1].short;
        displayEl.innerHTML = 'Displaying: <strong class="text-dark">7-Day Cumulative Coastal Overview (' + oldest + ' &ndash; ' + newest + ')</strong>';
        tableHeaderTitle.innerHTML = 'East Coast Terminals Status &mdash; 7-Day Composite Overview';
    } else {
        var parsedDate = new Date(dateKey + 'T00:00:00');
        var dateFormatted = parsedDate.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        displayEl.innerHTML = 'Selected Date: <strong class="text-dark">' + dateFormatted + '</strong>';
        tableHeaderTitle.innerHTML = 'East Coast Terminals Status &mdash; ' + parsedDate.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    }

    // 3. Render Map with new data
    renderMapData(dateKey);

    // 4. Update KPI Summary Cards
    var dayObj = (dateKey === 'overview') ? compute7DayOverview() : (window.allData[dateKey] || window.allData[Object.keys(window.allData)[0]]);
    var summary = dayObj.summary;

    document.getElementById('kpiTotalRouteShips').textContent = summary.total_route_vessels;
    document.getElementById('kpiAvgWaitHours').innerHTML = summary.avg_wait_hours + '<span class="fp-kpi-unit">hrs</span>';
    document.getElementById('kpiStatusBalance').innerHTML = 
        '<span class="text-success">' + summary.counts_by_level.Low + 'L</span> &middot; ' +
        '<span class="text-warning">' + summary.counts_by_level.Moderate + 'M</span> &middot; ' +
        '<span class="text-danger">' + summary.counts_by_level.High + 'H</span>';

    if (summary.bottleneck_port) {
        document.getElementById('kpiBottleneckName').textContent = summary.bottleneck_port.name;
        document.getElementById('kpiBottleneckDetail').innerHTML = 'Wait: <strong>' + summary.bottleneck_port.waiting_hours + 'h</strong> &middot; ' + summary.bottleneck_port.shipment_count + ' vessels';
    }

    // 5. Update Table Rows dynamically
    updateTableRows(dayObj.destinations);

    // 6. Update URL parameter without reload
    var newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?date=' + encodeURIComponent(dateKey);
    window.history.pushState({ path: newUrl }, '', newUrl);
}

function updateTableRows(destinations) {
    var tbody = document.getElementById('portTableBody');
    if (!tbody) return;

    var html = '';
    Object.keys(destinations).forEach(function (k) {
        var p = destinations[k];
        html += 
            '<tr id="row-' + p.id + '">' +
            '  <td>' +
            '    <a href="javascript:void(0)" onclick="focusPort(\'' + p.id + '\')" class="fw-bold text-decoration-none">' +
            '      <i class="bi bi-geo-alt-fill me-1" style="color:' + p.color + '"></i>' + p.name +
            '    </a>' +
            '  </td>' +
            '  <td><div class="small fw-semibold">' + p.state + '</div><small class="text-muted">' + p.country + '</small></td>' +
            '  <td><span class="badge bg-' + p.badge_class + '">' + p.congestion_level + '</span></td>' +
            '  <td class="text-end fw-bold">' + p.waiting_hours + ' <small class="text-muted fw-normal">hrs</small></td>' +
            '  <td class="text-end">' +
            '    <div class="d-flex align-items-center justify-content-end gap-2">' +
            '      <span class="small fw-semibold">' + p.congestion_score + '/100</span>' +
            '      <div class="progress" style="width: 48px; height: 6px;">' +
            '        <div class="progress-bar bg-' + p.badge_class + '" role="progressbar" style="width: ' + p.congestion_score + '%"></div>' +
            '      </div>' +
            '    </div>' +
            '  </td>' +
            '  <td class="text-end fw-semibold">' + p.shipment_count + ' <small class="text-muted fw-normal">vsls</small></td>' +
            '  <td class="text-end">' + Number(p.max_draft).toFixed(1) + ' m</td>' +
            '  <td class="text-end small">' + Number(p.handling_rate).toLocaleString('en-IN') + ' MT/d</td>' +
            '  <td class="small text-muted" style="max-width: 220px;">' + p.cargoes + '</td>' +
            '  <td class="text-end">' +
                 (p.db_port_id ? '<a href="analysis.php?destination_port_id=' + p.db_port_id + '" class="btn btn-sm btn-outline-primary" title="Analyse freight for this port"><i class="bi bi-calculator me-1"></i>Analyse</a>' : '<a href="analysis.php" class="btn btn-sm btn-outline-secondary" title="Open freight analysis"><i class="bi bi-search me-1"></i>Analysis</a>') +
            '  </td>' +
            '</tr>';
    });
    tbody.innerHTML = html;
}

function zoomView(mode) {
    if (!mapInstance) return;
    if (mode === 'global') {
        mapInstance.fitBounds([[-35.0, 28.0], [25.0, 154.0]], { animate: true, padding: [20, 20] });
    } else if (mode === 'east_coast') {
        mapInstance.setView([16.5, 83.0], 6, { animate: true });
    } else if (mode === 'australia') {
        mapInstance.fitBounds([[-35.0, 80.0], [23.0, 153.0]], { animate: true });
    } else if (mode === 'africa') {
        mapInstance.fitBounds([[-30.0, 30.0], [22.0, 85.0]], { animate: true });
    } else if (mode === 'indonesia') {
        mapInstance.fitBounds([[-6.0, 80.0], [23.0, 120.0]], { animate: true });
    }
}

function focusPort(portId) {
    if (destMarkers[portId] && mapInstance) {
        var m = destMarkers[portId];
        mapInstance.setView(m.getLatLng(), 8, { animate: true });
        m.openPopup();
        window.scrollTo({ top: document.getElementById('portMap').offsetTop - 60, behavior: 'smooth' });
    }
}

function showMapFallback() {
    var mapBox = document.getElementById('portMap');
    if (mapBox) {
        mapBox.innerHTML = 
            '<div class="p-4 text-center bg-light h-100 d-flex flex-column justify-content-center align-items-center">' +
            '  <i class="bi bi-map text-muted fs-1 mb-2"></i>' +
            '  <h5 class="h6 fw-bold text-dark">Interactive Map Offline Fallback</h5>' +
            '  <p class="text-muted small mb-0" style="max-width:440px;">External map tiles could not be reached. All international shipping corridors, port congestion metrics, and waiting times are fully accessible in the status table below.</p>' +
            '</div>';
    }
}

function initWaitTrendChart() {
    var ctx = document.getElementById('chartCoastWaitTrend');
    if (!ctx) return;

    trendChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: window.trendLabels,
            datasets: [{
                label: 'Avg Anchorage Wait (hrs)',
                data: window.trendWaitData,
                borderColor: '#0e7c86',
                backgroundColor: 'rgba(14,124,134,0.12)',
                borderWidth: 2.5,
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointBackgroundColor: '#0e7c86',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            return ' ' + ctx.parsed.y + ' hrs average queuing';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    ticks: {
                        callback: function (val) { return val + 'h'; }
                    },
                    grid: { color: 'rgba(0,0,0,0.05)' }
                },
                x: {
                    grid: { display: false }
                }
            }
        }
    });
}
</script>

<style>
@keyframes pulse {
    0% { transform: scale(0.95); opacity: 0.7; }
    50% { transform: scale(1.6); opacity: 0.15; }
    100% { transform: scale(0.95); opacity: 0.7; }
}
.fp-dest-pin-container, .fp-origin-pin-container {
    background: transparent;
    border: none;
}
.leaflet-popup-content-wrapper {
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15), 0 8px 10px -6px rgba(0,0,0,0.1);
}
.leaflet-popup-content {
    margin: 12px 14px;
    line-height: 1.4;
}
</style>

<?php require __DIR__ . '/includes/footer.php'; ?>
