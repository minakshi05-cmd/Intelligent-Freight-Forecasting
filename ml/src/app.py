"""
FreightPro — ML Prediction API (Flask)
=======================================
Lightweight REST API that serves freight-rate predictions from the
trained scikit-learn Pipeline.

Endpoints:
    GET  /health        — liveness check
    GET  /metrics       — model evaluation metrics (from report file)
    GET  /model-info    — model metadata
    POST /predict       — predict INR/MT for a given route/cargo/vessel

Usage:
    python ml/src/app.py

The model must be trained first:
    python ml/src/generate_data.py
    python ml/src/train_model.py

Environment variables (optional):
    ML_HOST   default 0.0.0.0
    ML_PORT   default 5001
    ML_DEBUG  default false
"""

import io
import json
import os
import sys
from datetime import datetime
from pathlib import Path

# Ensure UTF-8 output on Windows (avoids cp1252 UnicodeEncodeError on print)
if hasattr(sys.stdout, "buffer"):
    sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding="utf-8", errors="replace")
if hasattr(sys.stderr, "buffer"):
    sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding="utf-8", errors="replace")


import numpy as np
import pandas as pd
import joblib
from flask import Flask, jsonify, request

# ── Paths ─────────────────────────────────────────────────────────────────────
ML_ROOT      = Path(__file__).parents[1]
MODEL_PATH   = ML_ROOT / "artifacts" / "best_model_pipeline.joblib"
METRICS_PATH = ML_ROOT / "reports"   / "model_metrics.json"

# ── Valid domain values (must match training data) ─────────────────────────────
VALID_ORIGINS = [
    "Newcastle", "Hay Point", "Hampton Roads",
    "Baltimore", "Maputo", "Samarinda", "Taboneo",
]
VALID_DESTINATIONS = [
    "Paradip", "Visakhapatnam", "Gangavaram",
    "Gopalpur", "Dhamra", "Sagar/Sandheads", "Haldia",
]
VALID_VESSELS = ["Handysize", "Supramax", "Panamax", "Capesize"]
VALID_CARGOS  = ["Coal", "Iron Ore", "Limestone", "Other Bulk Cargo"]

ORIGIN_COUNTRIES = {
    "Newcastle": "Australia", "Hay Point": "Australia",
    "Hampton Roads": "United States", "Baltimore": "United States",
    "Maputo": "Mozambique", "Samarinda": "Indonesia", "Taboneo": "Indonesia",
}
DEST_COUNTRY = "India"   # all destination ports are in India

# Feature schema must match train_model.py
CAT_FEATURES = [
    "origin_port", "origin_country",
    "destination_port", "destination_country",
    "vessel_type", "cargo_type",
]
NUM_FEATURES = ["month", "route_3m_avg_rate", "route_6m_avg_rate"]
ALL_FEATURES = CAT_FEATURES + NUM_FEATURES

# ── App ───────────────────────────────────────────────────────────────────────
app = Flask(__name__)

# Load model at startup (not on every request)
_model   = None
_metrics = None
_startup_error = None


def load_model():
    global _model, _metrics, _startup_error
    try:
        if not MODEL_PATH.exists():
            _startup_error = (
                f"Model artifact not found at {MODEL_PATH}. "
                "Run: python ml/src/generate_data.py && python ml/src/train_model.py"
            )
            print(f"[WARN] {_startup_error}", file=sys.stderr)
            return
        _model = joblib.load(MODEL_PATH)
        print(f"[OK] Model loaded from {MODEL_PATH}")

        if METRICS_PATH.exists():
            with open(METRICS_PATH, encoding="utf-8") as f:
                _metrics = json.load(f)
        else:
            _metrics = {}
    except Exception as exc:
        _startup_error = f"Failed to load model: {exc}"
        print(f"[FAIL] {_startup_error}", file=sys.stderr)


# ── Routes ────────────────────────────────────────────────────────────────────

@app.route("/health")
def health():
    """Liveness probe."""
    if _startup_error:
        return jsonify({"status": "error", "message": _startup_error}), 503
    return jsonify({
        "status":    "ok",
        "model":     "loaded" if _model else "missing",
        "timestamp": datetime.utcnow().isoformat() + "Z",
    })


@app.route("/metrics")
def get_metrics():
    """Return stored model evaluation metrics."""
    if _startup_error:
        return jsonify({"error": _startup_error}), 503
    if not _metrics:
        return jsonify({"error": "Metrics file not found. Run the training script first."}), 404
    return jsonify(_metrics)


@app.route("/model-info")
def model_info():
    """Return model metadata."""
    if not _metrics:
        return jsonify({"error": "Metrics not available."}), 404
    selected = next(
        (m for m in _metrics.get("model_results", [])
         if m["model"] == _metrics.get("selected_model")), None
    )
    return jsonify({
        "selected_model":      _metrics.get("selected_model"),
        "target_variable":     _metrics.get("target_variable"),
        "target_units":        _metrics.get("target_units"),
        "dataset_source":      _metrics.get("dataset_source"),
        "train_rows":          _metrics.get("train_rows"),
        "test_rows":           _metrics.get("test_rows"),
        "split_method":        _metrics.get("split_method"),
        "generated_at":        _metrics.get("generated_at"),
        "mae":                 selected["mae"]  if selected else None,
        "rmse":                selected["rmse"] if selected else None,
        "r2":                  selected["r2"]   if selected else None,
        "features_used":       _metrics.get("features_used"),
    })


@app.route("/predict", methods=["POST"])
def predict():
    """
    Predict freight rate (INR/MT).

    Expected JSON body:
    {
        "origin_port":      "Newcastle",
        "destination_port": "Paradip",
        "vessel_type":      "Panamax",
        "cargo_type":       "Coal",
        "month":            10,              // optional, defaults to current month
        "route_3m_avg_rate": 1850.0,        // optional, defaults to training mean
        "route_6m_avg_rate": 1870.0         // optional, defaults to training mean
    }
    """
    if _startup_error or _model is None:
        return jsonify({
            "error": "Model not available.",
            "detail": _startup_error or "Run the training script first.",
        }), 503

    try:
        body = request.get_json(force=True, silent=True) or {}
    except Exception:
        return jsonify({"error": "Request body must be valid JSON."}), 400

    # ── Validate required fields ───────────────────────────────────────────────
    errors = {}
    origin = body.get("origin_port", "").strip()
    dest   = body.get("destination_port", "").strip()
    vessel = body.get("vessel_type", "").strip()
    cargo  = body.get("cargo_type", "").strip()

    if origin not in VALID_ORIGINS:
        errors["origin_port"] = f"Must be one of: {VALID_ORIGINS}"
    if dest not in VALID_DESTINATIONS:
        errors["destination_port"] = f"Must be one of: {VALID_DESTINATIONS}"
    if vessel not in VALID_VESSELS:
        errors["vessel_type"] = f"Must be one of: {VALID_VESSELS}"
    if cargo not in VALID_CARGOS:
        errors["cargo_type"] = f"Must be one of: {VALID_CARGOS}"

    if errors:
        return jsonify({"error": "Validation failed", "details": errors}), 400

    # ── Optional numeric features ──────────────────────────────────────────────
    month = int(body.get("month", datetime.now().month))
    if not 1 <= month <= 12:
        return jsonify({"error": "'month' must be between 1 and 12."}), 400

    # Default historical features: use training-set averages from metrics if available
    # (the model preprocessor fills the rest via StandardScaler fitted on training data)
    train_mean_rate = _metrics.get("_train_mean_rate") or 1850.0
    r3m  = float(body.get("route_3m_avg_rate") or train_mean_rate)
    r6m  = float(body.get("route_6m_avg_rate") or train_mean_rate)

    # ── Build feature row ──────────────────────────────────────────────────────
    row = pd.DataFrame([{
        "origin_port":          origin,
        "origin_country":       ORIGIN_COUNTRIES.get(origin, "Unknown"),
        "destination_port":     dest,
        "destination_country":  DEST_COUNTRY,
        "vessel_type":          vessel,
        "cargo_type":           cargo,
        "month":                month,
        "route_3m_avg_rate":    r3m,
        "route_6m_avg_rate":    r6m,
    }])

    # ── Predict ───────────────────────────────────────────────────────────────
    try:
        prediction = float(_model.predict(row[ALL_FEATURES])[0])
        prediction = round(max(prediction, 100.0), 2)   # floor
    except Exception as exc:
        return jsonify({"error": f"Prediction failed: {exc}"}), 500

    # ── Multi-period forecast projection (3-month seasonal horizon) ───────────
    month_names = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"]
    monthly_projection = []
    for offset in range(3):
        m_num = ((month - 1 + offset) % 12) + 1
        m_row = pd.DataFrame([{
            "origin_port":          origin,
            "origin_country":       ORIGIN_COUNTRIES.get(origin, "Unknown"),
            "destination_port":     dest,
            "destination_country":  DEST_COUNTRY,
            "vessel_type":          vessel,
            "cargo_type":           cargo,
            "month":                m_num,
            "route_3m_avg_rate":    r3m,
            "route_6m_avg_rate":    r6m,
        }])
        try:
            m_val = float(_model.predict(m_row[ALL_FEATURES])[0])
            m_val = round(max(m_val, 100.0), 2)
            monthly_projection.append({
                "month_num": m_num,
                "month_name": month_names[m_num - 1],
                "predicted_rate_inr_mt": m_val,
                "period_label": f"+{offset} Month" if offset > 0 else "Target Month",
            })
        except Exception:
            pass

    selected_model = _metrics.get("selected_model", "Unknown") if _metrics else "Unknown"

    return jsonify({
        "predicted_rate_inr_mt": prediction,
        "rate_unit":             "INR/MT",
        "model_used":            selected_model,
        "data_source":           "SYNTHETIC_DEMONSTRATION",
        "monthly_projection":    monthly_projection,
        "inputs": {
            "origin_port":      origin,
            "destination_port": dest,
            "vessel_type":      vessel,
            "cargo_type":       cargo,
            "month":            month,
        },
        "disclaimer": (
            "This is a model estimate based on SYNTHETIC demonstration data. "
            "It is NOT a real freight-market quote. Verify with brokers before commercial use."
        ),
    })


# ── Run ───────────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    load_model()
    host  = os.getenv("ML_HOST", "0.0.0.0")
    port  = int(os.getenv("ML_PORT", "5001"))
    debug = os.getenv("ML_DEBUG", "false").lower() == "true"
    print(f"FreightPro ML API starting on http://{host}:{port}")
    app.run(host=host, port=port, debug=debug)
