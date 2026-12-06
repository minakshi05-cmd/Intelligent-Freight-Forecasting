-- ============================================================
-- FreightPro - SAMPLE / DEMO seed data (MySQL 8+)
-- Run AFTER database/schema.sql.
-- All ports, vessel specifications, freight rates, congestion values
-- and requests below are sample/reference data - NOT live market data.
-- ============================================================

USE freightpro;

-- ------------------------------------------------------------
-- Demo user  (email: admin@freightpro.com / password: admin123)
-- The password column holds a PHP password_hash() (bcrypt) value.
-- ------------------------------------------------------------
INSERT INTO users (id, name, email, password, role) VALUES
(1, 'Demo Logistics Manager', 'admin@freightpro.com',
 '$2y$10$iRxfXDyK9haShYHTbvjYy.MWKm3Cx9jMh5t1Aj6gcKFoNxwVDpVuac', 'admin');

-- ------------------------------------------------------------
-- Ports (ids 1-7 = origins, ids 8-14 = destinations)
-- ------------------------------------------------------------
INSERT INTO ports (id, port_name, country, port_role, max_loa, max_beam, max_draft, handling_rate, notes) VALUES
(1,  'Newcastle',          'Australia',     'Origin',      340.0, 60.0, 15.2, 90000, 'Large coal export terminals (sample limits).'),
(2,  'Hay Point',          'Australia',     'Origin',      340.0, 65.0, 19.0, 85000, 'Deep-water coal export terminal (sample limits).'),
(3,  'Hampton Roads',      'United States', 'Origin',      366.0, 55.0, 15.5, 70000, 'East-coast US coal export hub (sample limits).'),
(4,  'Baltimore',          'United States', 'Origin',      300.0, 48.0, 14.0, 55000, 'Channel depth limits larger vessels (sample limits).'),
(5,  'Maputo',             'Mozambique',    'Origin',      290.0, 45.0, 13.0, 40000, 'Moderate draft; suits smaller geared vessels (sample limits).'),
(6,  'Samarinda',          'Indonesia',     'Origin',      190.0, 32.0, 11.0, 25000, 'River port with strict draft restrictions (sample limits).'),
(7,  'Taboneo',            'Indonesia',     'Origin',      300.0, 50.0, 14.5, 45000, 'Anchorage and transshipment loading (sample limits).'),
(8,  'Paradip',            'India',         'Destination', 300.0, 50.0, 16.5, 60000, 'Major east-coast bulk import port (sample limits).'),
(9,  'Visakhapatnam',      'India',         'Destination', 300.0, 50.0, 19.0, 55000, 'Deep outer-harbour berths (sample limits).'),
(10, 'Gangavaram',         'India',         'Destination', 300.0, 50.0, 18.5, 65000, 'Deep-draft private port (sample limits).'),
(11, 'Gopalpur',           'India',         'Destination', 245.0, 38.0, 12.5, 30000, 'Draft-restricted port (sample limits).'),
(12, 'Dhamra',             'India',         'Destination', 300.0, 50.0, 18.0, 50000, 'Deep-draft private port (sample limits).'),
(13, 'Sagar/Sandheads',    'India',         'Destination', 300.0, 48.0, 15.0, 35000, 'Anchorage / transshipment area (sample limits).'),
(14, 'Haldia',             'India',         'Destination', 215.0, 32.0, 10.5, 28000, 'River port; smaller vessels only (sample limits).');

-- ------------------------------------------------------------
-- Vessel types (typical sample specifications; NOT live data)
-- ------------------------------------------------------------
INSERT INTO vessels (id, vessel_type, cargo_capacity, loa, beam, draft) VALUES
(1, 'Handysize',  35000, 180.0, 28.0, 10.0),
(2, 'Supramax',   58000, 190.0, 32.0, 12.5),
(3, 'Panamax',    80000, 229.0, 32.3, 14.0),
(4, 'Capesize',  180000, 292.0, 45.0, 18.5);

-- ------------------------------------------------------------
-- Port conditions (sample operational data - NOT real-time)
-- ------------------------------------------------------------
INSERT INTO port_conditions (port_id, congestion_level, waiting_hours, updated_at) VALUES
(1,  'Moderate', 48, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(2,  'Low',      14, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(3,  'Low',      10, DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(4,  'Low',      12, DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(5,  'Moderate', 24, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(6,  'High',     54, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(7,  'Moderate', 28, DATE_SUB(NOW(), INTERVAL 7 HOUR)),
(8,  'Moderate', 36, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(9,  'Low',      12, DATE_SUB(NOW(), INTERVAL 9 HOUR)),
(10, 'Low',      10, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(11, 'High',     72, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(12, 'Moderate', 30, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
(13, 'High',     60, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(14, 'Moderate', 40, DATE_SUB(NOW(), INTERVAL 6 HOUR));

-- ------------------------------------------------------------
-- Freight rates (INR per MT): 12 monthly reference points for every
-- origin x destination x vessel type x cargo type combination.
--   rate = origin base * vessel factor * cargo factor * destination factor
--          * (1 + seasonal wave - slow upward drift towards recent months)
-- Dates are relative to the import date so the data always looks recent.
-- ------------------------------------------------------------
INSERT INTO freight_rates (origin_port_id, destination_port_id, vessel_type, cargo_type, freight_rate, rate_date)
SELECT
    o.id,
    d.id,
    v.vessel_type,
    c.cargo_type,
    ROUND(
        CASE o.port_name
            WHEN 'Newcastle'     THEN 1850
            WHEN 'Hay Point'     THEN 1800
            WHEN 'Hampton Roads' THEN 3300
            WHEN 'Baltimore'     THEN 3400
            WHEN 'Maputo'        THEN 1500
            WHEN 'Samarinda'     THEN 900
            ELSE 880
        END
        * CASE v.vessel_type
            WHEN 'Handysize' THEN 1.18
            WHEN 'Supramax'  THEN 1.08
            WHEN 'Panamax'   THEN 1.00
            ELSE 0.88
          END
        * CASE c.cargo_type
            WHEN 'Coal'       THEN 1.00
            WHEN 'Iron Ore'   THEN 0.97
            WHEN 'Limestone'  THEN 1.03
            ELSE 1.10
          END
        * (1 + (d.id - 8) * 0.015)
        * (1 + 0.06 * SIN(k.k * 0.8 + o.id * 0.5) - 0.008 * k.k)
    , 2),
    DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL k.k MONTH)
FROM ports o
JOIN ports d ON d.port_role = 'Destination'
JOIN vessels v
JOIN (SELECT 'Coal' AS cargo_type UNION ALL SELECT 'Iron Ore' UNION ALL
      SELECT 'Limestone' UNION ALL SELECT 'Other Bulk Cargo') c
JOIN (SELECT 0 AS k UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL
      SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL
      SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11) k
WHERE o.port_role = 'Origin';

-- ------------------------------------------------------------
-- Sample procurement requests
-- ------------------------------------------------------------
INSERT INTO procurement_requests
    (id, user_id, origin_port_id, destination_port_id, cargo_type, cargo_quantity, contract_duration, preferred_vessel, created_at)
VALUES
(1,  1, 1, 8,  'Coal',      50000,  'Short Term',  'Any',       DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2,  1, 2, 9,  'Iron Ore',  150000, 'Medium Term', 'Any',       DATE_SUB(NOW(), INTERVAL 5 DAY)),
(3,  1, 3, 10, 'Coal',      75000,  'Spot',        'Any',       DATE_SUB(NOW(), INTERVAL 8 DAY)),
(4,  1, 4, 14, 'Limestone', 30000,  'Spot',        'Any',       DATE_SUB(NOW(), INTERVAL 12 DAY)),
(5,  1, 5, 8,  'Coal',      40000,  'Short Term',  'Supramax',  DATE_SUB(NOW(), INTERVAL 15 DAY)),
(6,  1, 6, 12, 'Coal',      30000,  'Spot',        'Handysize', DATE_SUB(NOW(), INTERVAL 19 DAY)),
(7,  1, 7, 11, 'Coal',      25000,  'Spot',        'Any',       DATE_SUB(NOW(), INTERVAL 23 DAY)),
(8,  1, 1, 13, 'Iron Ore',  65000,  'Short Term',  'Any',       DATE_SUB(NOW(), INTERVAL 27 DAY)),
(9,  1, 2, 8,  'Coal',      120000, 'Medium Term', 'Any',       DATE_SUB(NOW(), INTERVAL 31 DAY)),
(10, 1, 3, 9,  'Coal',      160000, 'Medium Term', 'Any',       DATE_SUB(NOW(), INTERVAL 36 DAY)),
(11, 1, 5, 10, 'Iron Ore',  55000,  'Short Term',  'Any',       DATE_SUB(NOW(), INTERVAL 41 DAY)),
(12, 1, 4, 8,  'Coal',      70000,  'Spot',        'Any',       DATE_SUB(NOW(), INTERVAL 46 DAY)),
(13, 1, 1, 9,  'Coal',      80000,  'Medium Term', 'Panamax',   DATE_SUB(NOW(), INTERVAL 52 DAY)),
(14, 1, 6, 14, 'Limestone', 20000,  'Spot',        'Any',       DATE_SUB(NOW(), INTERVAL 58 DAY)),
(15, 1, 7, 12, 'Coal',      85000,  'Short Term',  'Any',       DATE_SUB(NOW(), INTERVAL 63 DAY)),
(16, 1, 2, 10, 'Iron Ore',  170000, 'Medium Term', 'Capesize',  DATE_SUB(NOW(), INTERVAL 69 DAY)),
(17, 1, 3, 8,  'Coal',      78000,  'Spot',        'Any',       DATE_SUB(NOW(), INTERVAL 74 DAY)),
(18, 1, 5, 9,  'Limestone', 45000,  'Short Term',  'Any',       DATE_SUB(NOW(), INTERVAL 80 DAY)),
(19, 1, 1, 11, 'Coal',      30000,  'Spot',        'Any',       DATE_SUB(NOW(), INTERVAL 84 DAY)),
(20, 1, 2, 14, 'Iron Ore',  30000,  'Short Term',  'Any',       DATE_SUB(NOW(), INTERVAL 88 DAY));

-- ------------------------------------------------------------
-- Sample recommendations (one per request).
-- Vessel, risk and notes follow the same rules as the PHP engine.
-- The estimated rate comes from freight_rates (latest reference point),
-- cost = quantity x rate, and market guidance is computed below in SQL.
-- ------------------------------------------------------------
INSERT INTO recommendations
    (request_id, recommended_vessel, estimated_rate, estimated_cost, risk_level,
     market_guidance, recommendation_text, risk_reasons, operational_notes, created_at)
SELECT
    r.id,
    x.vessel,
    (SELECT fr.freight_rate FROM freight_rates fr
      WHERE fr.origin_port_id = r.origin_port_id
        AND fr.destination_port_id = r.destination_port_id
        AND fr.vessel_type = x.vessel
        AND fr.cargo_type = r.cargo_type
      ORDER BY fr.rate_date DESC LIMIT 1),
    NULL,
    x.risk,
    'Near Reference Average',
    CONCAT('Recommended based on configured business rules: ', x.note),
    x.reasons,
    x.ops,
    r.created_at
FROM procurement_requests r
JOIN (
    SELECT 1 AS id, 'Panamax' AS vessel, 'Medium' AS risk,
           'lowest reference rate among 2 Suitable options' AS note,
           'Moderate congestion at destination (Paradip)' AS reasons,
           'Draft compatible|Cargo capacity sufficient|Destination congestion: Moderate' AS ops
    UNION ALL SELECT 2, 'Capesize', 'Low', 'only Suitable option for this cargo size',
           'No operational concerns found in the sample data',
           'Draft compatible (small margin accepted)|Cargo capacity sufficient|Destination congestion: Low'
    UNION ALL SELECT 3, 'Panamax', 'Low', 'lowest reference rate among Suitable options',
           'No operational concerns found in the sample data',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: Low'
    UNION ALL SELECT 4, 'Handysize', 'Medium', 'only compatible vessel for the Haldia draft limit',
           'Moderate congestion at destination (Haldia)|Limited compatible vessel options',
           'Draft compatible (tight margin)|Cargo capacity sufficient|Destination congestion: Moderate'
    UNION ALL SELECT 5, 'Supramax', 'Medium', 'matches the preferred vessel and is Suitable',
           'Moderate congestion at destination (Paradip)',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: Moderate'
    UNION ALL SELECT 6, 'Handysize', 'High', 'matches the preferred vessel and is Suitable',
           'High congestion at origin (Samarinda)|Moderate congestion at destination (Dhamra)|Limited compatible vessel options',
           'Origin draft limit is restrictive|Cargo capacity sufficient|Destination congestion: Moderate'
    UNION ALL SELECT 7, 'Handysize', 'Medium', 'only Suitable option for the Gopalpur draft limit',
           'High congestion at destination (Gopalpur)',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: High'
    UNION ALL SELECT 8, 'Panamax', 'Medium', 'lowest reference rate among Suitable options',
           'High congestion at destination (Sagar/Sandheads)',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: High'
    UNION ALL SELECT 9, 'Panamax', 'Medium', 'lowest rate among Conditional options (cargo needs 2 voyages)',
           'Recommended vessel is Conditional (2 voyages needed)|Moderate congestion at destination (Paradip)',
           'Draft compatible|Cargo exceeds single-voyage capacity: 2 voyages needed|Destination congestion: Moderate'
    UNION ALL SELECT 10, 'Panamax', 'Medium', 'lowest rate among Conditional options (cargo needs 2 voyages)',
           'Recommended vessel is Conditional (2 voyages needed)',
           'Draft compatible|Cargo exceeds single-voyage capacity: 2 voyages needed|Destination congestion: Low'
    UNION ALL SELECT 11, 'Supramax', 'Low', 'only Suitable option for this cargo size',
           'No operational concerns found in the sample data',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: Low'
    UNION ALL SELECT 12, 'Panamax', 'Medium', 'lowest rate among Conditional options (tight draft margin at Baltimore)',
           'Recommended vessel is Conditional (tight draft margin)|Moderate congestion at destination (Paradip)',
           'Draft margin is tight|Cargo exceeds single-voyage capacity of smaller types|Destination congestion: Moderate'
    UNION ALL SELECT 13, 'Panamax', 'Low', 'matches the preferred vessel and is Suitable',
           'No operational concerns found in the sample data',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: Low'
    UNION ALL SELECT 14, 'Handysize', 'High', 'only compatible vessel for the Haldia draft limit',
           'High congestion at origin (Samarinda)|Moderate congestion at destination (Haldia)|Limited compatible vessel options',
           'Draft compatible (tight margin)|Cargo capacity sufficient|Destination congestion: Moderate'
    UNION ALL SELECT 15, 'Panamax', 'Medium', 'lowest rate among Conditional options (cargo needs 2 voyages)',
           'Recommended vessel is Conditional (2 voyages needed)|Moderate congestion at destination (Dhamra)',
           'Draft compatible|Cargo exceeds single-voyage capacity: 2 voyages needed|Destination congestion: Moderate'
    UNION ALL SELECT 16, 'Capesize', 'Medium', 'matches the preferred vessel (Conditional: zero draft margin at Gangavaram)',
           'Recommended vessel is Conditional (tight draft margin)',
           'Draft margin is tight at destination|Cargo capacity sufficient|Destination congestion: Low'
    UNION ALL SELECT 17, 'Panamax', 'Medium', 'lowest reference rate among Suitable options',
           'Moderate congestion at destination (Paradip)',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: Moderate'
    UNION ALL SELECT 18, 'Supramax', 'Low', 'only Suitable option for this cargo size',
           'No operational concerns found in the sample data',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: Low'
    UNION ALL SELECT 19, 'Handysize', 'Medium', 'only Suitable option for the Gopalpur draft limit',
           'High congestion at destination (Gopalpur)',
           'Draft compatible|Cargo capacity sufficient|Destination congestion: High'
    UNION ALL SELECT 20, 'Handysize', 'Medium', 'only compatible vessel for the Haldia draft limit',
           'Moderate congestion at destination (Haldia)|Limited compatible vessel options',
           'Draft compatible (tight margin)|Cargo capacity sufficient|Destination congestion: Moderate'
) x ON x.id = r.id;

-- Estimated cost = cargo quantity x freight rate per MT.
UPDATE recommendations rc
JOIN procurement_requests r ON r.id = rc.request_id
SET rc.estimated_cost = ROUND(r.cargo_quantity * rc.estimated_rate, 2)
WHERE rc.id > 0;

-- Market guidance for the seeded rows, using the same rule as the PHP engine:
-- compare the latest rate with the average of the 6 months before it.
--   difference <= -5%  -> Favorable Reference Level
--   difference >= +5%  -> Higher Reference Level
--   otherwise          -> Near Reference Average
UPDATE recommendations rc
JOIN procurement_requests r ON r.id = rc.request_id
JOIN (
    SELECT origin_port_id, destination_port_id, vessel_type, cargo_type, MAX(rate_date) AS latest_date
    FROM freight_rates
    GROUP BY origin_port_id, destination_port_id, vessel_type, cargo_type
) lt ON lt.origin_port_id = r.origin_port_id
    AND lt.destination_port_id = r.destination_port_id
    AND lt.vessel_type = rc.recommended_vessel
    AND lt.cargo_type = r.cargo_type
JOIN freight_rates cur ON cur.origin_port_id = lt.origin_port_id
    AND cur.destination_port_id = lt.destination_port_id
    AND cur.vessel_type = lt.vessel_type
    AND cur.cargo_type = lt.cargo_type
    AND cur.rate_date = lt.latest_date
SET rc.market_guidance = CASE
    WHEN (cur.freight_rate - (
            SELECT AVG(h.freight_rate) FROM freight_rates h
             WHERE h.origin_port_id = lt.origin_port_id AND h.destination_port_id = lt.destination_port_id
               AND h.vessel_type = lt.vessel_type AND h.cargo_type = lt.cargo_type
               AND h.rate_date < lt.latest_date
               AND h.rate_date >= DATE_SUB(lt.latest_date, INTERVAL 6 MONTH)
         )) / (
            SELECT AVG(h2.freight_rate) FROM freight_rates h2
             WHERE h2.origin_port_id = lt.origin_port_id AND h2.destination_port_id = lt.destination_port_id
               AND h2.vessel_type = lt.vessel_type AND h2.cargo_type = lt.cargo_type
               AND h2.rate_date < lt.latest_date
               AND h2.rate_date >= DATE_SUB(lt.latest_date, INTERVAL 6 MONTH)
         ) * 100 <= -5 THEN 'Favorable Reference Level'
    WHEN (cur.freight_rate - (
            SELECT AVG(h3.freight_rate) FROM freight_rates h3
             WHERE h3.origin_port_id = lt.origin_port_id AND h3.destination_port_id = lt.destination_port_id
               AND h3.vessel_type = lt.vessel_type AND h3.cargo_type = lt.cargo_type
               AND h3.rate_date < lt.latest_date
               AND h3.rate_date >= DATE_SUB(lt.latest_date, INTERVAL 6 MONTH)
         )) / (
            SELECT AVG(h4.freight_rate) FROM freight_rates h4
             WHERE h4.origin_port_id = lt.origin_port_id AND h4.destination_port_id = lt.destination_port_id
               AND h4.vessel_type = lt.vessel_type AND h4.cargo_type = lt.cargo_type
               AND h4.rate_date < lt.latest_date
               AND h4.rate_date >= DATE_SUB(lt.latest_date, INTERVAL 6 MONTH)
         ) * 100 >= 5 THEN 'Higher Reference Level'
    ELSE 'Near Reference Average'
END
WHERE rc.id > 0;
