"""
FreightPro — Synthetic Training Dataset Generator
==================================================
Generates a clearly-labelled SYNTHETIC demonstration dataset for the
FreightPro SMLD college project.

THIS IS NOT REAL HISTORICAL FREIGHT-MARKET DATA.
It is generated programmatically from a parametric model so that
Route, Vessel, Cargo, Season, and Market-Cycle features produce
internally consistent freight-rate patterns.

Run:
    python ml/src/generate_data.py
Output:
    ml/data/freight_training_data.csv
"""

import numpy as np
import pandas as pd
from pathlib import Path

# ── Reproducible seed ─────────────────────────────────────────────────────────
RNG_SEED = 42
np.random.seed(RNG_SEED)

# ── Domain constants (must match the PHP application) ─────────────────────────
ORIGIN_PORTS = {
    "Newcastle":     {"country": "Australia",      "base": 1850},
    "Hay Point":     {"country": "Australia",      "base": 1800},
    "Hampton Roads": {"country": "United States",  "base": 3300},
    "Baltimore":     {"country": "United States",  "base": 3400},
    "Maputo":        {"country": "Mozambique",     "base": 1500},
    "Samarinda":     {"country": "Indonesia",      "base": 900},
    "Taboneo":       {"country": "Indonesia",      "base": 880},
}

DESTINATION_PORTS = {
    "Paradip":         {"country": "India", "dist_factor": 1.000},
    "Visakhapatnam":   {"country": "India", "dist_factor": 1.015},
    "Gangavaram":      {"country": "India", "dist_factor": 1.030},
    "Gopalpur":        {"country": "India", "dist_factor": 1.045},
    "Dhamra":          {"country": "India", "dist_factor": 1.060},
    "Sagar/Sandheads": {"country": "India", "dist_factor": 1.075},
    "Haldia":          {"country": "India", "dist_factor": 1.090},
}

VESSEL_FACTORS = {
    "Handysize": 1.18,
    "Supramax":  1.08,
    "Panamax":   1.00,
    "Capesize":  0.88,
}

CARGO_FACTORS = {
    "Coal":             1.00,
    "Iron Ore":         0.97,
    "Limestone":        1.03,
    "Other Bulk Cargo": 1.10,
}

# How many months of synthetic history to create (3 years)
N_MONTHS = 36


def generate_dataset() -> pd.DataFrame:
    """
    Build a synthetic freight-rate dataset.

    Each record represents a reference freight rate (INR/MT) for one
    Origin–Destination–VesselType–CargoType combination at one point in time.

    Synthetic pattern injected:
      rate ≈ base_rate
              × vessel_factor
              × cargo_factor
              × distance_factor
              × (1 + 0.08·sin(month_index / 6·π)   # seasonal wave (~12-month)
                   + 0.04·sin(month_index / 18·π)  # slow 3-yr cycle
                   + ε)                             # small noise
    """
    records = []
    end_date = pd.Timestamp("today").to_period("M").to_timestamp()

    for month_idx in range(N_MONTHS - 1, -1, -1):   # oldest first
        rate_date = end_date - pd.DateOffset(months=month_idx)
        month_num = rate_date.month   # 1..12
        year_num  = rate_date.year

        for origin, odata in ORIGIN_PORTS.items():
            for dest, ddata in DESTINATION_PORTS.items():
                for vessel, vfactor in VESSEL_FACTORS.items():
                    for cargo, cfactor in CARGO_FACTORS.items():

                        # ── Deterministic base ──────────────────────────────
                        base = odata["base"] * vfactor * cfactor * ddata["dist_factor"]

                        # ── Seasonal + cycle wave ───────────────────────────
                        # Use deterministic trig so the same combination always
                        # produces the same seasonal pattern.
                        t = month_idx
                        seasonal  = 0.08 * np.sin(t * np.pi / 6.0)
                        cycle     = 0.04 * np.sin(t * np.pi / 18.0)

                        # ── Small reproducible noise (unique per combo) ──────
                        combo_hash = hash((origin, dest, vessel, cargo, month_idx)) & 0xFFFFFFFF
                        local_rng  = np.random.default_rng(combo_hash)
                        noise      = local_rng.normal(0, 0.025)

                        rate = round(base * (1 + seasonal + cycle + noise), 2)
                        rate = max(300.0, rate)   # floor: no negative rates

                        # ── Route historical average (prior 3 months, NO leakage) ─
                        # We'll compute this as a feature in train_model.py from
                        # the sorted dataset. Here we just store raw rates.

                        records.append({
                            "rate_date":          rate_date.strftime("%Y-%m-%d"),
                            "year":               year_num,
                            "month":              month_num,
                            "origin_port":        origin,
                            "origin_country":     odata["country"],
                            "destination_port":   dest,
                            "destination_country": ddata["country"],
                            "vessel_type":        vessel,
                            "cargo_type":         cargo,
                            "freight_rate_inr_mt": rate,
                            "data_source":        "SYNTHETIC_DEMONSTRATION",
                        })

    df = pd.DataFrame(records)
    df["rate_date"] = pd.to_datetime(df["rate_date"])
    df = df.sort_values(["rate_date", "origin_port", "destination_port",
                          "vessel_type", "cargo_type"]).reset_index(drop=True)
    return df


def add_historical_features(df: pd.DataFrame) -> pd.DataFrame:
    """
    Add route-level historical features using only past observations
    (no data leakage).  For each row we look back at rows with
    earlier rate_date for the same route/vessel/cargo combination.
    """
    df = df.copy()
    df["route_3m_avg_rate"] = np.nan
    df["route_6m_avg_rate"] = np.nan

    key_cols = ["origin_port", "destination_port", "vessel_type", "cargo_type"]

    for name, group in df.groupby(key_cols, sort=False):
        group = group.sort_values("rate_date")
        idx   = group.index.tolist()
        rates = group["freight_rate_inr_mt"].tolist()
        dates = group["rate_date"].tolist()

        for i, row_idx in enumerate(idx):
            past_rates_3m = []
            past_rates_6m = []
            cutoff_3m = dates[i] - pd.DateOffset(months=3)
            cutoff_6m = dates[i] - pd.DateOffset(months=6)
            for j in range(i):
                if dates[j] >= cutoff_3m:
                    past_rates_3m.append(rates[j])
                if dates[j] >= cutoff_6m:
                    past_rates_6m.append(rates[j])
            df.at[row_idx, "route_3m_avg_rate"] = np.mean(past_rates_3m) if past_rates_3m else np.nan
            df.at[row_idx, "route_6m_avg_rate"] = np.mean(past_rates_6m) if past_rates_6m else np.nan

    return df


if __name__ == "__main__":
    out_dir = Path(__file__).parents[1] / "data"
    out_dir.mkdir(parents=True, exist_ok=True)

    print("Generating synthetic dataset ...")
    df = generate_dataset()
    print(f"  Raw records: {len(df)}")

    print("Adding historical features (no data leakage) ...")
    df = add_historical_features(df)

    out_path = out_dir / "freight_training_data.csv"
    df.to_csv(out_path, index=False)
    print(f"  Saved: {out_path}")
    print(f"  Columns : {list(df.columns)}")
    print(f"  Date range : {df['rate_date'].min().date()} to {df['rate_date'].max().date()}")
    print(df['freight_rate_inr_mt'].describe().round(2).to_string())
    print("\nWARNING: This is SYNTHETIC demonstration data - not real freight-market observations.")
