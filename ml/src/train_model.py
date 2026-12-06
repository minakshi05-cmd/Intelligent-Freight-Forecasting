"""
FreightPro — ML Model Training Script
======================================
Trains and evaluates multiple regression models to predict
bulk freight rates (INR/MT).

Usage:
    python ml/src/train_model.py

Outputs (in ml/artifacts/ and ml/reports/):
    best_model_pipeline.joblib   — fitted sklearn Pipeline (ready for inference)
    model_metrics.json           — evaluation metrics for all models
    test_predictions.csv         — actual vs predicted on the held-out test set
    feature_importance.json      — feature importances for the winning model

Dataset:
    ml/data/freight_training_data.csv  (SYNTHETIC demonstration data)

!!  All metrics below evaluate performance on the SYNTHETIC demonstration
   dataset. They do NOT establish real-world freight-market accuracy.
"""

import json
import sys
import warnings
from pathlib import Path
from datetime import datetime

import joblib
import numpy as np
import pandas as pd
from sklearn.compose import ColumnTransformer
from sklearn.dummy import DummyRegressor
from sklearn.ensemble import GradientBoostingRegressor, RandomForestRegressor
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error, mean_squared_error, r2_score
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import OneHotEncoder, StandardScaler

warnings.filterwarnings("ignore")

# ── Paths ─────────────────────────────────────────────────────────────────────
ML_ROOT      = Path(__file__).parents[1]
DATA_PATH    = ML_ROOT / "data" / "freight_training_data.csv"
ARTIFACT_DIR = ML_ROOT / "artifacts"
REPORT_DIR   = ML_ROOT / "reports"
ARTIFACT_DIR.mkdir(parents=True, exist_ok=True)
REPORT_DIR.mkdir(parents=True, exist_ok=True)

# ── Feature schema ─────────────────────────────────────────────────────────────
CAT_FEATURES = [
    "origin_port",
    "origin_country",
    "destination_port",
    "destination_country",
    "vessel_type",
    "cargo_type",
]
NUM_FEATURES = [
    "month",
    "route_3m_avg_rate",
    "route_6m_avg_rate",
]
ALL_FEATURES = CAT_FEATURES + NUM_FEATURES
TARGET       = "freight_rate_inr_mt"
TARGET_UNITS = "INR/MT"

# Chronological split: last 6 months = test, rest = train
TEST_MONTHS  = 6


# ── Helpers ───────────────────────────────────────────────────────────────────

def load_and_validate(path: Path) -> pd.DataFrame:
    """Load CSV and validate expected columns."""
    print(f"\n[1] Loading dataset: {path}")
    if not path.exists():
        print(f"  FAIL Dataset not found at {path}")
        print("  Run:  python ml/src/generate_data.py  first.")
        sys.exit(1)

    df = pd.read_csv(path, parse_dates=["rate_date"])
    required = set(ALL_FEATURES + [TARGET, "rate_date"])
    missing  = required - set(df.columns)
    if missing:
        print(f"  FAIL Missing columns: {missing}")
        sys.exit(1)

    print(f"  OK {len(df):,} rows, {len(df.columns)} columns")
    print(f"  OK Date range: {df['rate_date'].min().date()} -> {df['rate_date'].max().date()}")
    if "data_source" in df.columns:
        print(f"  OK Data source: {df['data_source'].iloc[0]}")
    return df


def clean(df: pd.DataFrame) -> pd.DataFrame:
    """Basic data cleaning."""
    print("\n[2] Cleaning data ...")
    before = len(df)
    df = df.dropna(subset=[TARGET])
    df = df.drop_duplicates()
    # For rows where historical features are NaN (first few months),
    # fill with the overall training-set mean — will be fitted on train only.
    print(f"  Rows before cleaning : {before:,}")
    print(f"  Rows after  cleaning : {len(df):,}")
    return df.reset_index(drop=True)


def chronological_split(df: pd.DataFrame, test_months: int):
    """
    Split chronologically: the most-recent `test_months` form the test set.
    This prevents future data from leaking into the training period.
    """
    cutoff_date = df["rate_date"].max() - pd.DateOffset(months=test_months)
    train = df[df["rate_date"] <= cutoff_date].copy()
    test  = df[df["rate_date"] >  cutoff_date].copy()
    print(f"\n[3] Chronological split (no shuffle)")
    print(f"  Train: {len(train):,} rows  ({train['rate_date'].min().date()} -> {train['rate_date'].max().date()})")
    print(f"  Test : {len(test):,}  rows  ({test['rate_date'].min().date()}  -> {test['rate_date'].max().date()})")
    return train, test


def impute_hist_features(train: pd.DataFrame, test: pd.DataFrame):
    """
    Fill NaN historical features with training-set mean (fit on train only).
    """
    for col in ["route_3m_avg_rate", "route_6m_avg_rate"]:
        fill_val = train[col].mean()
        train[col] = train[col].fillna(fill_val)
        test[col]  = test[col].fillna(fill_val)
    return train, test


def build_pipeline(model) -> Pipeline:
    """Build a sklearn Pipeline: preprocessing -> model."""
    cat_transformer = OneHotEncoder(handle_unknown="ignore", sparse_output=False)
    num_transformer = StandardScaler()

    preprocessor = ColumnTransformer(
        transformers=[
            ("cat", cat_transformer, CAT_FEATURES),
            ("num", num_transformer, NUM_FEATURES),
        ]
    )
    return Pipeline([("preprocessor", preprocessor), ("model", model)])


def metrics(y_true, y_pred, name: str) -> dict:
    mae  = float(mean_absolute_error(y_true, y_pred))
    rmse = float(np.sqrt(mean_squared_error(y_true, y_pred)))
    r2   = float(r2_score(y_true, y_pred))
    print(f"  {name:30s}  MAE={mae:8.2f}  RMSE={rmse:8.2f}  R²={r2:.4f}")
    return {"model": name, "mae": round(mae, 4), "rmse": round(rmse, 4), "r2": round(r2, 4)}


# ── Main ──────────────────────────────────────────────────────────────────────

def main():
    print("=" * 65)
    print("  FreightPro — ML Training Pipeline")
    print("  !!  SYNTHETIC demonstration data — NOT real market data")
    print("=" * 65)

    # 1. Load
    df = load_and_validate(DATA_PATH)

    # 2. Clean
    df = clean(df)

    # 3. Split (chronological)
    train_df, test_df = chronological_split(df, TEST_MONTHS)

    # 4. Impute historical features (fit on train only)
    train_df, test_df = impute_hist_features(train_df, test_df)

    X_train = train_df[ALL_FEATURES]
    y_train = train_df[TARGET]
    X_test  = test_df[ALL_FEATURES]
    y_test  = test_df[TARGET]

    # 5. Define models
    models = {
        "Baseline (Mean)":           DummyRegressor(strategy="mean"),
        "Linear Regression":         LinearRegression(),
        "Random Forest Regressor":   RandomForestRegressor(n_estimators=200, random_state=42, n_jobs=-1),
        "Gradient Boosting Regressor": GradientBoostingRegressor(n_estimators=200, learning_rate=0.1,
                                                                  max_depth=4, random_state=42),
    }

    # 6. Train and evaluate
    print(f"\n[4] Training & evaluating on held-out test set ...")
    all_metrics = []
    fitted_pipelines = {}

    for name, model in models.items():
        pipe = build_pipeline(model)
        pipe.fit(X_train, y_train)
        y_pred = pipe.predict(X_test)
        m = metrics(y_test, y_pred, name)
        all_metrics.append(m)
        fitted_pipelines[name] = (pipe, y_pred)

    # 7. Select best model (lowest RMSE among non-baseline models)
    ml_metrics = [m for m in all_metrics if m["model"] != "Baseline (Mean)"]
    best_info  = min(ml_metrics, key=lambda m: m["rmse"])
    best_name  = best_info["model"]
    best_pipe, best_y_pred = fitted_pipelines[best_name]

    print(f"\n[5] Model selection rule: lowest RMSE on held-out test set")
    print(f"  -> Selected: {best_name}  (RMSE={best_info['rmse']:.2f} {TARGET_UNITS})")

    # 8. Save best model
    model_path = ARTIFACT_DIR / "best_model_pipeline.joblib"
    joblib.dump(best_pipe, model_path)
    print(f"\n[6] Saved model pipeline -> {model_path}")

    # 9. Save metrics report
    report = {
        "generated_at":        datetime.now().isoformat(),
        "dataset_source":      "SYNTHETIC_DEMONSTRATION",
        "dataset_total_rows":  len(df),
        "train_rows":          len(train_df),
        "test_rows":           len(test_df),
        "split_method":        f"Chronological — last {TEST_MONTHS} months held out",
        "target_variable":     TARGET,
        "target_units":        TARGET_UNITS,
        "features_used":       ALL_FEATURES,
        "selected_model":      best_name,
        "selection_criterion": "Lowest RMSE on held-out test set",
        "model_results":       all_metrics,
        "note": (
            "All metrics evaluate performance on SYNTHETIC demonstration data. "
            "They do NOT establish real-world freight-market forecast accuracy."
        ),
    }
    metrics_path = REPORT_DIR / "model_metrics.json"
    with open(metrics_path, "w") as f:
        json.dump(report, f, indent=2)
    print(f"[7] Saved metrics report -> {metrics_path}")

    # 10. Save predictions for visualisation
    preds_df = test_df[["rate_date", "origin_port", "destination_port",
                          "vessel_type", "cargo_type", TARGET]].copy()
    preds_df["predicted_rate"] = best_y_pred.round(2)
    preds_df["residual"]       = (preds_df["predicted_rate"] - preds_df[TARGET]).round(2)
    preds_df["rate_date"]      = preds_df["rate_date"].dt.strftime("%Y-%m-%d")
    preds_path = REPORT_DIR / "test_predictions.csv"
    preds_df.to_csv(preds_path, index=False)
    print(f"[8] Saved test predictions -> {preds_path}")

    # 11. Feature importances (for tree-based winner)
    fi_path = REPORT_DIR / "feature_importance.json"
    try:
        inner_model = best_pipe.named_steps["model"]
        ohe     = best_pipe.named_steps["preprocessor"].named_transformers_["cat"]
        cat_names = list(ohe.get_feature_names_out(CAT_FEATURES))
        num_names = NUM_FEATURES
        all_names = cat_names + num_names
        importances = inner_model.feature_importances_
        fi_dict = dict(sorted(zip(all_names, importances.tolist()),
                               key=lambda x: x[1], reverse=True))
        with open(fi_path, "w") as f:
            json.dump(fi_dict, f, indent=2)
        print(f"[9] Saved feature importances -> {fi_path}")
    except AttributeError:
        print(f"[9] Feature importances not available for {best_name}")

    # 12. Print summary
    print("\n" + "=" * 65)
    print("  TRAINING SUMMARY")
    print("=" * 65)
    print(f"  Data source  : SYNTHETIC DEMONSTRATION (not real market data)")
    print(f"  Total rows   : {len(df):,}")
    print(f"  Train / Test : {len(train_df):,} / {len(test_df):,} rows")
    print(f"  Split method : Chronological (no shuffle)")
    print(f"  Target       : {TARGET} ({TARGET_UNITS})")
    print(f"  Best model   : {best_name}")
    print(f"  MAE          : {best_info['mae']:.2f} {TARGET_UNITS}")
    print(f"  RMSE         : {best_info['rmse']:.2f} {TARGET_UNITS}")
    print(f"  R²           : {best_info['r2']:.4f}")
    print(f"\n  Model artifact : {model_path}")
    print(f"  Metrics report : {metrics_path}")
    print("=" * 65)
    print("\nOK Training complete. Start the API with:")
    print("   python ml/src/app.py")


if __name__ == "__main__":
    main()
