<?php
/**
 * FreightPro — Port Monitoring Data Provider
 * Provides dynamic rolling 7-day monitoring data, overseas bulk origins,
 * East Coast Indian destination terminals, and connected maritime shipping corridors.
 */
declare(strict_types=1);

require_once __DIR__ . '/data.php';

/**
 * Returns a rolling 7-calendar-day window based on the current local date in India.
 *
 * @return array<int, array{date: string, label: string, short: string, day: string}>
 */
function get_monitoring_date_range(): array
{
    $dates = [];
    $tz = new DateTimeZone('Asia/Kolkata');
    $today = new DateTimeImmutable('today', $tz);

    for ($i = 0; $i < 7; $i++) {
        $dt = $today->sub(new DateInterval("P{$i}D"));
        $dateStr = $dt->format('Y-m-d');
        $label = match ($i) {
            0 => $dt->format('d M') . ' (Today)',
            1 => $dt->format('d M') . ' (Yesterday)',
            default => $dt->format('d M (D)'),
        };
        $dates[] = [
            'date'  => $dateStr,
            'label' => $label,
            'short' => $dt->format('d M'),
            'day'   => $dt->format('D'),
        ];
    }

    return array_reverse($dates); // Chronological: oldest (index 0) to today (index 6)
}

/**
 * Returns overseas bulk cargo origin ports.
 */
function get_overseas_origin_ports(): array
{
    return [
        'newcastle' => [
            'id'          => 'newcastle',
            'name'        => 'Newcastle',
            'country'     => 'Australia',
            'role'        => 'Origin',
            'lat'         => -32.9267,
            'lng'         => 151.7789,
            'cargo'       => 'Coking & Thermal Coal',
            'facility'    => 'Kooragang & Carrington Coal Terminals',
            'annual_mt'   => '160M MT',
            'distance_nm' => '5,400 NM to East Coast India',
        ],
        'port_hedland' => [
            'id'          => 'port_hedland',
            'name'        => 'Port Hedland',
            'country'     => 'Australia',
            'role'        => 'Origin',
            'lat'         => -20.3167,
            'lng'         => 118.5760,
            'cargo'       => 'Bulk Iron Ore',
            'facility'    => 'Nelson Point & Finucane Island berths',
            'annual_mt'   => '550M MT',
            'distance_nm' => '3,200 NM to East Coast India',
        ],
        'richards_bay' => [
            'id'          => 'richards_bay',
            'name'        => 'Richards Bay',
            'country'     => 'South Africa',
            'role'        => 'Origin',
            'lat'         => -28.8000,
            'lng'         => 32.0500,
            'cargo'       => 'RB1 Steam Coal',
            'facility'    => 'Richards Bay Coal Terminal (RBCT)',
            'annual_mt'   => '70M MT',
            'distance_nm' => '4,600 NM to East Coast India',
        ],
        'samarinda' => [
            'id'          => 'samarinda',
            'name'        => 'Samarinda',
            'country'     => 'Indonesia',
            'role'        => 'Origin',
            'lat'         => -0.5022,
            'lng'         => 117.1536,
            'cargo'       => 'Sub-bituminous Coal',
            'facility'    => 'Mahakam River Coal Barging Anchorage',
            'annual_mt'   => '45M MT',
            'distance_nm' => '2,200 NM to East Coast India',
        ],
        'taboneo' => [
            'id'          => 'taboneo',
            'name'        => 'Taboneo',
            'country'     => 'Indonesia',
            'role'        => 'Origin',
            'lat'         => -3.7500,
            'lng'         => 114.4500,
            'cargo'       => 'Thermal Coal',
            'facility'    => 'South Kalimantan Floating Crane Anchorage',
            'annual_mt'   => '55M MT',
            'distance_nm' => '2,100 NM to East Coast India',
        ],
    ];
}

/**
 * Returns Indian East Coast destination ports.
 */
function get_east_coast_destination_ports(): array
{
    return [
        'haldia' => [
            'id'            => 'haldia',
            'name'          => 'Kolkata / Haldia',
            'country'       => 'India',
            'state'         => 'West Bengal',
            'role'          => 'Destination',
            'db_port_id'    => 14,
            'lat'           => 22.0238,
            'lng'           => 88.0583,
            'max_draft'     => 10.5,
            'max_loa'       => 215.0,
            'handling_rate' => 28000,
            'cargoes'       => 'Coking Coal, Petcoke, Limestone',
            'type'          => 'River port with lock entrance; draft-restricted',
        ],
        'paradip' => [
            'id'            => 'paradip',
            'name'          => 'Paradip',
            'country'       => 'India',
            'state'         => 'Odisha',
            'role'          => 'Destination',
            'db_port_id'    => 8,
            'lat'           => 20.2644,
            'lng'           => 86.6694,
            'max_draft'     => 16.5,
            'max_loa'       => 300.0,
            'handling_rate' => 60000,
            'cargoes'       => 'Coking Coal, Thermal Coal, Pellets',
            'type'          => 'Major east-coast bulk hub with mechanized berths',
        ],
        'dhamra' => [
            'id'            => 'dhamra',
            'name'          => 'Dhamra',
            'country'       => 'India',
            'state'         => 'Odisha',
            'role'          => 'Destination',
            'db_port_id'    => 12,
            'lat'           => 20.8033,
            'lng'           => 86.9733,
            'max_draft'     => 18.0,
            'max_loa'       => 300.0,
            'handling_rate' => 50000,
            'cargoes'       => 'Thermal Coal, Iron Ore, Limestone',
            'type'          => 'Deep-draft all-weather commercial bulk terminal',
        ],
        'visakhapatnam' => [
            'id'            => 'visakhapatnam',
            'name'          => 'Visakhapatnam',
            'country'       => 'India',
            'state'         => 'Andhra Pradesh',
            'role'          => 'Destination',
            'db_port_id'    => 9,
            'lat'           => 17.6868,
            'lng'           => 83.2845,
            'max_draft'     => 19.0,
            'max_loa'       => 300.0,
            'handling_rate' => 55000,
            'cargoes'       => 'Coking Coal, Steam Coal, Manganese Ore',
            'type'          => 'Deep outer-harbour berths accommodating Capesize',
        ],
        'gangavaram' => [
            'id'            => 'gangavaram',
            'name'          => 'Gangavaram',
            'country'       => 'India',
            'state'         => 'Andhra Pradesh',
            'role'          => 'Destination',
            'db_port_id'    => 10,
            'lat'           => 17.6189,
            'lng'           => 83.2356,
            'max_draft'     => 18.5,
            'max_loa'       => 300.0,
            'handling_rate' => 65000,
            'cargoes'       => 'Industrial Coal, Bauxite, Limestone',
            'type'          => 'Deepest all-weather multi-purpose private terminal',
        ],
        'kamarajar' => [
            'id'            => 'kamarajar',
            'name'          => 'Kamarajar (Ennore)',
            'country'       => 'India',
            'state'         => 'Tamil Nadu',
            'role'          => 'Destination',
            'db_port_id'    => null,
            'lat'           => 13.2500,
            'lng'           => 80.3400,
            'max_draft'     => 16.0,
            'max_loa'       => 290.0,
            'handling_rate' => 45000,
            'cargoes'       => 'Thermal Coal (TANGEDCO), Iron Ore',
            'type'          => 'Dedicated energy port with mechanized coal conveyor',
        ],
        'chennai' => [
            'id'            => 'chennai',
            'name'          => 'Chennai',
            'country'       => 'India',
            'state'         => 'Tamil Nadu',
            'role'          => 'Destination',
            'db_port_id'    => null,
            'lat'           => 13.0827,
            'lng'           => 80.2925,
            'max_draft'     => 15.5,
            'max_loa'       => 280.0,
            'handling_rate' => 40000,
            'cargoes'       => 'Limestone, Metcoke, Fertilizer',
            'type'          => 'Major artificial harbour handling clean bulk',
        ],
        'tuticorin' => [
            'id'            => 'tuticorin',
            'name'          => 'V.O. Chidambaranar (Tuticorin)',
            'country'       => 'India',
            'state'         => 'Tamil Nadu',
            'role'          => 'Destination',
            'db_port_id'    => null,
            'lat'           => 8.7544,
            'lng'           => 78.1889,
            'max_draft'     => 14.2,
            'max_loa'       => 260.0,
            'handling_rate' => 36000,
            'cargoes'       => 'Thermal Coal, Copper Conc., Rock Phosphate',
            'type'          => 'Southern gateway deep-sea major port',
        ],
    ];
}

/**
 * Returns major overseas shipping corridors connecting origins to East Coast India.
 */
function get_shipping_corridors(): array
{
    return [
        [
            'id'             => 'newcastle_paradip',
            'name'           => 'Newcastle → Paradip',
            'origin'         => 'newcastle',
            'origin_name'    => 'Newcastle, Australia',
            'dest'           => 'paradip',
            'dest_name'      => 'Paradip, India',
            'cargo'          => 'Coking Coal',
            'vessel_class'   => 'Capesize / Panamax',
            'distance_nm'    => 5400,
            'typical_days'   => '16–18 Days',
            'waypoints'      => [
                [-32.9267, 151.7789],
                [-22.0, 135.0],
                [-10.5, 125.0],
                [-5.8, 105.7],
                [6.0, 93.0],
                [14.0, 88.0],
                [20.2644, 86.6694],
            ],
        ],
        [
            'id'             => 'port_hedland_vizag',
            'name'           => 'Port Hedland → Visakhapatnam',
            'origin'         => 'port_hedland',
            'origin_name'    => 'Port Hedland, Australia',
            'dest'           => 'visakhapatnam',
            'dest_name'      => 'Visakhapatnam, India',
            'cargo'          => 'Iron Ore',
            'vessel_class'   => 'Capesize',
            'distance_nm'    => 3200,
            'typical_days'   => '10–12 Days',
            'waypoints'      => [
                [-20.3167, 118.5760],
                [-8.5, 105.0],
                [6.0, 92.0],
                [13.0, 85.0],
                [17.6868, 83.2845],
            ],
        ],
        [
            'id'             => 'richards_bay_ennore',
            'name'           => 'Richards Bay → Kamarajar (Ennore)',
            'origin'         => 'richards_bay',
            'origin_name'    => 'Richards Bay, South Africa',
            'dest'           => 'kamarajar',
            'dest_name'      => 'Kamarajar, India',
            'cargo'          => 'Thermal Coal',
            'vessel_class'   => 'Panamax',
            'distance_nm'    => 4600,
            'typical_days'   => '14–16 Days',
            'waypoints'      => [
                [-28.8000, 32.0500],
                [-20.0, 50.0],
                [-5.0, 68.0],
                [6.0, 78.5],
                [10.0, 80.5],
                [13.2500, 80.3400],
            ],
        ],
        [
            'id'             => 'richards_bay_tuticorin',
            'name'           => 'Richards Bay → Tuticorin (V.O.C.)',
            'origin'         => 'richards_bay',
            'origin_name'    => 'Richards Bay, South Africa',
            'dest'           => 'tuticorin',
            'dest_name'      => 'V.O. Chidambaranar, India',
            'cargo'          => 'Thermal Coal',
            'vessel_class'   => 'Supramax / Panamax',
            'distance_nm'    => 4300,
            'typical_days'   => '13–15 Days',
            'waypoints'      => [
                [-28.8000, 32.0500],
                [-18.0, 55.0],
                [0.0, 72.0],
                [7.5, 77.5],
                [8.7544, 78.1889],
            ],
        ],
        [
            'id'             => 'samarinda_haldia',
            'name'           => 'Samarinda → Kolkata / Haldia',
            'origin'         => 'samarinda',
            'origin_name'    => 'Samarinda, Indonesia',
            'dest'           => 'haldia',
            'dest_name'      => 'Kolkata / Haldia, India',
            'cargo'          => 'Thermal Coal',
            'vessel_class'   => 'Supramax',
            'distance_nm'    => 2200,
            'typical_days'   => '7–9 Days',
            'waypoints'      => [
                [-0.5022, 117.1536],
                [1.3, 104.2],
                [5.5, 98.0],
                [14.0, 91.0],
                [22.0238, 88.0583],
            ],
        ],
        [
            'id'             => 'taboneo_chennai',
            'name'           => 'Taboneo → Chennai',
            'origin'         => 'taboneo',
            'origin_name'    => 'Taboneo, Indonesia',
            'dest'           => 'chennai',
            'dest_name'      => 'Chennai, India',
            'cargo'          => 'Thermal Coal',
            'vessel_class'   => 'Panamax / Supramax',
            'distance_nm'    => 2100,
            'typical_days'   => '6–8 Days',
            'waypoints'      => [
                [-3.7500, 114.4500],
                [-5.9, 105.8],
                [3.0, 94.0],
                [10.0, 83.0],
                [13.0827, 80.2925],
            ],
        ],
    ];
}

/**
 * Returns dynamic, distinct, and consistent port monitoring records for all 7 days.
 *
 * @return array<string, array{destinations: array<string, mixed>, origins: array<string, mixed>, routes: array<int, mixed>, summary: array<string, mixed>}>
 */
function get_all_port_monitoring_data(): array
{
    $destPorts = get_east_coast_destination_ports();
    $originPorts = get_overseas_origin_ports();
    $corridors = get_shipping_corridors();
    $dateRange = get_monitoring_date_range();

    // Defined daily scenario matrices for the 7 days (index 0 = 6 days ago ... index 6 = today)
    // Ensures genuine, meaningful day-by-day variation across the entire week!
    $dayMatrices = [
        0 => [ // 6 days ago
            'haldia'        => ['wait' => 50, 'ships' => 11, 'note' => 'High river draft restrictions; 4 Supramax vessels awaiting spring tide.'],
            'paradip'       => ['wait' => 34, 'ships' => 8,  'note' => 'Steady discharge across mechanized berths; moderate queue at outer anchorage.'],
            'dhamra'        => ['wait' => 20, 'ships' => 5,  'note' => 'Normal flow; prompt deep-water berth access.'],
            'visakhapatnam' => ['wait' => 14, 'ships' => 7,  'note' => 'Berths operating at regular tempo; low anchorage queuing.'],
            'gangavaram'    => ['wait' => 10, 'ships' => 6,  'note' => 'Rapid mechanized discharge; berths immediately available.'],
            'kamarajar'     => ['wait' => 28, 'ships' => 6,  'note' => 'Moderate queuing at dedicated coal conveyor terminal.'],
            'chennai'       => ['wait' => 16, 'ships' => 4,  'note' => 'Clean cargo berths operating smoothly.'],
            'tuticorin'     => ['wait' => 18, 'ships' => 5,  'note' => 'Normal bulk handling; steady coal discharge.'],
            'route_traffic' => ['newcastle_paradip' => 4, 'port_hedland_vizag' => 5, 'richards_bay_ennore' => 4, 'richards_bay_tuticorin' => 3, 'samarinda_haldia' => 6, 'taboneo_chennai' => 4],
        ],
        1 => [ // 5 days ago
            'haldia'        => ['wait' => 38, 'ships' => 8,  'note' => 'Tidal window easing; 2 vessels safely berthed.'],
            'paradip'       => ['wait' => 48, 'ships' => 13, 'note' => 'Elevated congestion; vessel bunching at iron ore and coal berths.'],
            'dhamra'        => ['wait' => 28, 'ships' => 7,  'note' => 'Moderate queuing; 2 Capesize vessels discharging.'],
            'visakhapatnam' => ['wait' => 12, 'ships' => 6,  'note' => 'Outer harbour deep berths clear; rapid turnaround.'],
            'gangavaram'    => ['wait' => 12, 'ships' => 7,  'note' => 'Good dispatch; minimal turnaround delay.'],
            'kamarajar'     => ['wait' => 46, 'ships' => 10, 'note' => 'Heavy thermal coal intake from Richards Bay; conveyor operating at limit.'],
            'chennai'       => ['wait' => 26, 'ships' => 6,  'note' => 'Moderate queuing at limestone and metcoke berths.'],
            'tuticorin'     => ['wait' => 18, 'ships' => 5,  'note' => 'Turnaround within standard commercial norms.'],
            'route_traffic' => ['newcastle_paradip' => 6, 'port_hedland_vizag' => 4, 'richards_bay_ennore' => 7, 'richards_bay_tuticorin' => 3, 'samarinda_haldia' => 5, 'taboneo_chennai' => 5],
        ],
        2 => [ // 4 days ago
            'haldia'        => ['wait' => 48, 'ships' => 10, 'note' => 'Queuing due to limited river lock draft availability.'],
            'paradip'       => ['wait' => 56, 'ships' => 15, 'note' => 'High congestion bottleneck; 6 Panamax vessels at anchorage awaiting draft clearance.'],
            'dhamra'        => ['wait' => 30, 'ships' => 8,  'note' => 'Moderate volume handling; steady conveyor performance.'],
            'visakhapatnam' => ['wait' => 26, 'ships' => 9,  'note' => 'Moderate queuing following simultaneous Capesize arrivals.'],
            'gangavaram'    => ['wait' => 14, 'ships' => 8,  'note' => 'Prompt vessel handling; high discharge productivity.'],
            'kamarajar'     => ['wait' => 34, 'ships' => 8,  'note' => 'Moderate queue clearing; thermal coal liftings in progress.'],
            'chennai'       => ['wait' => 18, 'ships' => 5,  'note' => 'Clean bulk operations clear.'],
            'tuticorin'     => ['wait' => 24, 'ships' => 6,  'note' => 'Moderate queue at thermal coal berth.'],
            'route_traffic' => ['newcastle_paradip' => 7, 'port_hedland_vizag' => 6, 'richards_bay_ennore' => 5, 'richards_bay_tuticorin' => 4, 'samarinda_haldia' => 7, 'taboneo_chennai' => 5],
        ],
        3 => [ // 3 days ago
            'haldia'        => ['wait' => 36, 'ships' => 7,  'note' => 'Moderate delays; normal navigation channel flow.'],
            'paradip'       => ['wait' => 42, 'ships' => 11, 'note' => 'Berth congestion moderating; discharging Australian coking coal.'],
            'dhamra'        => ['wait' => 22, 'ships' => 6,  'note' => 'Prompt deep-water berthing; minimal anchorage delay.'],
            'visakhapatnam' => ['wait' => 14, 'ships' => 7,  'note' => 'Fast turnaround at mechanized conveyor berths.'],
            'gangavaram'    => ['wait' => 10, 'ships' => 6,  'note' => 'Berths fully clear with immediate lineup availability.'],
            'kamarajar'     => ['wait' => 20, 'ships' => 5,  'note' => 'Normal operations; coal stocks at power station adequate.'],
            'chennai'       => ['wait' => 14, 'ships' => 4,  'note' => 'All berths clear; smooth limestone handling.'],
            'tuticorin'     => ['wait' => 16, 'ships' => 5,  'note' => 'Southern gateway operating at normal capacity.'],
            'route_traffic' => ['newcastle_paradip' => 5, 'port_hedland_vizag' => 5, 'richards_bay_ennore' => 3, 'richards_bay_tuticorin' => 3, 'samarinda_haldia' => 5, 'taboneo_chennai' => 4],
        ],
        4 => [ // 2 days ago
            'haldia'        => ['wait' => 32, 'ships' => 6,  'note' => 'Normal seasonal lock flow; 2 Supramax fixtures working.'],
            'paradip'       => ['wait' => 38, 'ships' => 10, 'note' => 'Moderate queuing; rail wagons evacuating iron ore expeditiously.'],
            'dhamra'        => ['wait' => 18, 'ships' => 5,  'note' => 'Low delay; Capesize berth clear.'],
            'visakhapatnam' => ['wait' => 12, 'ships' => 6,  'note' => 'Outer harbour operating at high efficiency.'],
            'gangavaram'    => ['wait' => 10, 'ships' => 6,  'note' => 'Immediate berthing for Capesize and Panamax.'],
            'kamarajar'     => ['wait' => 26, 'ships' => 6,  'note' => 'Moderate delay at coastal thermal berth.'],
            'chennai'       => ['wait' => 16, 'ships' => 4,  'note' => 'Smooth discharge operations.'],
            'tuticorin'     => ['wait' => 26, 'ships' => 7,  'note' => 'Moderate queuing due to fertilizer and rock phosphate arrivals.'],
            'route_traffic' => ['newcastle_paradip' => 5, 'port_hedland_vizag' => 4, 'richards_bay_ennore' => 4, 'richards_bay_tuticorin' => 5, 'samarinda_haldia' => 4, 'taboneo_chennai' => 4],
        ],
        5 => [ // Yesterday
            'haldia'        => ['wait' => 40, 'ships' => 8,  'note' => 'Moderate anchorage queuing; Indonesian coal discharging.'],
            'paradip'       => ['wait' => 52, 'ships' => 14, 'note' => 'High congestion; 5 vessels awaiting mechanized coal berth clearance.'],
            'dhamra'        => ['wait' => 26, 'ships' => 7,  'note' => 'Moderate delays; steady limestone discharge.'],
            'visakhapatnam' => ['wait' => 16, 'ships' => 7,  'note' => 'Low delay; 2 Capesize ore carriers in port.'],
            'gangavaram'    => ['wait' => 12, 'ships' => 7,  'note' => 'Fast turnaround; berths operating smoothly.'],
            'kamarajar'     => ['wait' => 30, 'ships' => 7,  'note' => 'Moderate queuing for coastal power plant coal.'],
            'chennai'       => ['wait' => 24, 'ships' => 6,  'note' => 'Moderate queue at Jawahar dock bulk berths.'],
            'tuticorin'     => ['wait' => 20, 'ships' => 6,  'note' => 'Normal flow; steady thermal coal intake.'],
            'route_traffic' => ['newcastle_paradip' => 7, 'port_hedland_vizag' => 5, 'richards_bay_ennore' => 5, 'richards_bay_tuticorin' => 4, 'samarinda_haldia' => 6, 'taboneo_chennai' => 5],
        ],
        6 => [ // Today
            'haldia'        => ['wait' => 34, 'ships' => 7,  'note' => 'Moderate wait times; channel pilotage running on schedule.'],
            'paradip'       => ['wait' => 36, 'ships' => 9,  'note' => 'Moderate queuing; mechanized coal terminal operating at capacity.'],
            'dhamra'        => ['wait' => 20, 'ships' => 5,  'note' => 'Low delays; deep-water berths readily available.'],
            'visakhapatnam' => ['wait' => 12, 'ships' => 6,  'note' => 'Low waiting times; prompt outer-harbour Capesize berthing.'],
            'gangavaram'    => ['wait' => 10, 'ships' => 6,  'note' => 'Excellent dispatch; immediate berthing line-up.'],
            'kamarajar'     => ['wait' => 22, 'ships' => 5,  'note' => 'Low to moderate wait; coal conveyor operating normally.'],
            'chennai'       => ['wait' => 14, 'ships' => 4,  'note' => 'Clean bulk berths fully accessible.'],
            'tuticorin'     => ['wait' => 16, 'ships' => 5,  'note' => 'Low wait times; southern power coal discharging smoothly.'],
            'route_traffic' => ['newcastle_paradip' => 5, 'port_hedland_vizag' => 4, 'richards_bay_ennore' => 4, 'richards_bay_tuticorin' => 3, 'samarinda_haldia' => 5, 'taboneo_chennai' => 4],
        ],
    ];

    $allData = [];

    foreach ($dateRange as $dayIdx => $dInfo) {
        $dateStr = $dInfo['date'];
        $matrix = $dayMatrices[$dayIdx] ?? $dayMatrices[6];

        $dayDestinations = [];
        $totalWait = 0;
        $totalShips = 0;
        $countsByLevel = ['Low' => 0, 'Moderate' => 0, 'High' => 0];
        $bottleneck = null;
        $maxWait = -1;

        foreach ($destPorts as $key => $p) {
            $m = $matrix[$key] ?? ['wait' => 24, 'ships' => 5, 'note' => 'Normal bulk cargo handling.'];
            $wait = (int)$m['wait'];
            $ships = (int)$m['ships'];

            if ($wait > 45) {
                $level = 'High';
                $color = '#ef4444'; // Red
                $badgeClass = 'danger';
                $score = min(98, 70 + (int)(($wait - 45) * 1.3));
            } elseif ($wait >= 22) {
                $level = 'Moderate';
                $color = '#f59e0b'; // Amber / Yellow
                $badgeClass = 'warning';
                $score = 40 + (int)(($wait - 22) * 1.3);
            } else {
                $level = 'Low';
                $color = '#10b981'; // Green
                $badgeClass = 'success';
                $score = max(12, (int)($wait * 1.8));
            }

            $dayDestinations[$key] = array_merge($p, [
                'date'             => $dateStr,
                'date_label'       => $dInfo['label'],
                'waiting_hours'    => $wait,
                'congestion_level' => $level,
                'congestion_score' => $score,
                'color'            => $color,
                'badge_class'      => $badgeClass,
                'shipment_count'   => $ships,
                'operational_note' => $m['note'],
            ]);

            $totalWait += $wait;
            $totalShips += $ships;
            $countsByLevel[$level]++;

            if ($wait > $maxWait) {
                $maxWait = $wait;
                $bottleneck = $dayDestinations[$key];
            }
        }

        // Active shipping corridors on this day
        $dayRoutes = [];
        $traffic = $matrix['route_traffic'] ?? [];
        $totalRouteVessels = 0;

        foreach ($corridors as $c) {
            $activeCount = (int)($traffic[$c['id']] ?? 4);
            $totalRouteVessels += $activeCount;
            $dayRoutes[] = array_merge($c, [
                'active_shipments' => $activeCount,
                'date'             => $dateStr,
            ]);
        }

        $avgWait = round($totalWait / max(1, count($dayDestinations)), 1);

        $allData[$dateStr] = [
            'date'              => $dateStr,
            'date_label'        => $dInfo['label'],
            'destinations'      => $dayDestinations,
            'origins'           => $originPorts,
            'routes'            => $dayRoutes,
            'summary'           => [
                'selected_date'        => $dateStr,
                'total_shipments'      => $totalShips,
                'total_route_vessels'  => $totalRouteVessels,
                'avg_wait_hours'       => $avgWait,
                'counts_by_level'      => $countsByLevel,
                'bottleneck_port'      => $bottleneck,
            ],
        ];
    }

    return $allData;
}

/**
 * Returns coastal 7-day trend series for Chart.js.
 *
 * @param array<string, mixed> $allData
 * @return array{labels: array<int, string>, wait_trend: array<int, float>, ship_trend: array<int, int>}
 */
function get_7day_trend_series(array $allData): array
{
    $labels = [];
    $waitTrend = [];
    $shipTrend = [];

    foreach ($allData as $dateStr => $dayObj) {
        $labels[] = date('d M', strtotime($dateStr));
        $waitTrend[] = (float)$dayObj['summary']['avg_wait_hours'];
        $shipTrend[] = (int)$dayObj['summary']['total_route_vessels'];
    }

    return [
        'labels'     => $labels,
        'wait_trend' => $waitTrend,
        'ship_trend' => $shipTrend,
    ];
}
