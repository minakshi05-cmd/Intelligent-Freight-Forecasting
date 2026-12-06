# SMLD Technical Project Report
## FreightPro — Intelligent Freight Forecasting for Bulk Cargo Procurement

---

### 1. Project Title & Problem Statement

**Project Title:**  
Development of an Intelligent Freight Forecasting Model for Optimized Vessel Chartering and Bulk Cargo Procurement from Overseas to the East Coast of India.

**Problem Statement:**  
Indian thermal power plants, steel mills, and cement manufacturers rely heavily on imported dry bulk commodities (coking coal, thermal coal, limestone, iron ore) shipped from overseas origins (Australia, Indonesia, South Africa/Mozambique, and the US East Coast) to East Coast of India ports (Paradip, Visakhapatnam, Gangavaram, Dhamra, Haldia, Gopalpur). 

Freight costs typically constitute 15% to 35% of the delivered cargo cost. However, ocean freight rates fluctuate continuously due to bunker fuel price changes, vessel supply-demand dynamics, weather-induced port congestion, and seasonal commodity demand cycles. Procurement managers face significant decision uncertainty when choosing between prompt spot chartering and multi-voyage period contracts, as well as selecting compatible vessel classes (Handysize, Supramax, Panamax, Capesize) that satisfy physical port draft, beam, and length-overall (LOA) restrictions.

FreightPro solves this by providing an intelligent decision-support platform that estimates freight rates using machine learning, evaluates vessel-port physical compatibility, and compares commercial chartering options.

---

### 2. Objective of the Freight Forecasting Model

1. **Rate Estimation & Seasonal Trajectory:** Estimate the freight rate (in ₹/MT) for specific origin-destination corridors, vessel types, cargo commodities, and shipment months.
2. **Multi-Period Horizon Analysis:** Project forward 3-month seasonal trajectories to inform whether procurement teams should fix immediately or monitor prompt market movements.
3. **Total Voyage Cost Projection:** Calculate total expected freight expenditure and convert figures into Indian currency notations (Crores) based on cargo parcel sizes.
4. **Chartering Strategy Evaluation:** Provide commercial comparison between single-voyage spot chartering and multi-voyage contract-of-affreightment (COA) historical benchmarks.
5. **Physical Operational Validation:** Couple statistical freight predictions with deterministic marine engineering constraints (port draft limits, beam clearance, LOA, handling throughput).

---

### 3. Dataset Description, Features & Synthetic Limitation

#### Dataset Metadata
- **File Location:** `ml/data/freight_training_data.csv`
- **Total Records:** 28,224 observations
- **Historical Horizon:** 36 consecutive calendar months (3-year monthly time-series across all corridor permutations)
- **Target Variable:** `freight_rate_inr_mt` (Ocean Freight Rate in INR per Metric Tonne)
- **Data Source Nature:** **Parametric Synthetic Demonstration Dataset** (`SYNTHETIC_DEMONSTRATION`)

> [!WARNING]
> **Academic Integrity & Real-World Validity Disclaimer:**  
> The training dataset is generated programmatically using domain-guided parametric equations (combining distance factors, vessel economies of scale, commodity stowage factors, sinusoidal seasonal waves, and controlled stochastic noise). While the data accurately models real-world maritime economic relationships, **it does not represent audited historical Baltic Exchange fixtures or actual commercial freight invoices**. The high R² score (>0.99) reflects the model's ability to recover non-linear synthetic parameters and must not be claimed as real-world market prediction certainty.

#### Feature Schema

| Feature Name | Type | Category | Description | Example Values |
| :--- | :--- | :--- | :--- | :--- |
| `origin_port` | String | Categorical | Overseas loading port | Newcastle, Hay Point, Hampton Roads, Baltimore, Maputo, Samarinda, Taboneo |
| `origin_country` | String | Categorical | Country of origin | Australia, United States, Mozambique, Indonesia |
| `destination_port` | String | Categorical | Indian discharge port (East Coast) | Paradip, Visakhapatnam, Gangavaram, Gopalpur, Dhamra, Sagar/Sandheads, Haldia |
| `destination_country` | String | Categorical | Destination country | India |
| `vessel_type` | String | Categorical | Dry bulk vessel classification | Handysize, Supramax, Panamax, Capesize |
| `cargo_type` | String | Categorical | Dry bulk commodity classification | Coal, Iron Ore, Limestone, Other Bulk Cargo |
| `month` | Integer | Numerical | Calendar month of loading (1–12) | 10 (October) |
| `route_3m_avg_rate` | Float | Numerical | 3-month trailing average rate for corridor | 1845.50 (₹/MT) |
| `route_6m_avg_rate` | Float | Numerical | 6-month trailing average rate for corridor | 1862.10 (₹/MT) |

---

### 4. Data Cleaning & Preprocessing

The preprocessing pipeline is encapsulated in a scikit-learn `ColumnTransformer` integrated into an end-to-end `Pipeline`:

1. **Data Cleaning:**
   - Checked for duplicate records and missing values in the target column (`freight_rate_inr_mt`).
   - Imputed trailing moving averages (`route_3m_avg_rate`, `route_6m_avg_rate`) for initial boundary months using training-split mean only.
2. **Categorical Feature Encoding:**
   - Transformed 6 categorical features using `OneHotEncoder(handle_unknown='ignore', sparse_output=False)`.
   - Prevented dummy variable trap while preserving ability to handle unseen categories gracefully.
3. **Numerical Feature Scaling:**
   - Applied `StandardScaler()` to `month`, `route_3m_avg_rate`, and `route_6m_avg_rate` to center features to zero mean and unit variance.
4. **Data Leakage Prevention:**
   - The preprocessor parameters (encoder categories and scaler means/variances) were **strictly fitted on the training split only** (`fit_transform` on train, `transform` on test).

---

### 5. Training & Testing Methodology

- **Split Technique:** **Chronological Hold-Out Split** (Time-Series Split).
- **Split Ratio:**
  - **Training Set:** First 30 months (23,520 records; ~83.3% of data).
  - **Testing Set:** Most recent 6 months (4,704 records; ~16.7% of data).
- **Methodological Justification:** Random k-fold cross-validation is inappropriate for time-series and market data because future observations leak into past training sets. A chronological cut-off guarantees that models are evaluated on unseen future time horizons.

---

### 6. Model Comparison & Evaluation Results

Four regression algorithms were trained and evaluated on the identical held-out test split (4,704 observations):

| Model Algorithm | MAE (₹/MT) | RMSE (₹/MT) | R² Score | Selection Outcome |
| :--- | :---: | :---: | :---: | :--- |
| **Baseline (Dummy Mean Regressor)** | 947.68 | 1,188.92 | -0.0213 | Naive benchmark (predicts historical global mean) |
| **Linear Regression (OLS)** | 109.58 | 147.22 | 0.9843 | Captures global linear baselines and vessel factors |
| **Random Forest Regressor (200 trees)** | 62.75 | 86.65 | 0.9946 | Captures non-linear port-vessel interactions |
| **Gradient Boosting Regressor (200 estimators)** | **53.76** | **75.95** | **0.9958** | **Selected Model (Lowest RMSE & MAE)** |

#### Model Selection Criterion:
**Gradient Boosting Regressor** was selected as the operational model artifact (`ml/artifacts/best_model_pipeline.joblib`) because it achieved the **lowest RMSE (₹75.95/MT)** and **lowest MAE (₹53.76/MT)** on the test set. By building sequential shallow trees that correct previous residuals, Gradient Boosting effectively modeled the trigonometric seasonal cycles and subtle route distance multipliers without overfitting.

---

### 7. Feature Importance Analysis

Feature importances extracted from the fitted Gradient Boosting Regressor:

1. **`route_6m_avg_rate` (42.1%):** Primary anchor reflecting baseline corridor voyage distance and vessel economy.
2. **`route_3m_avg_rate` (28.4%):** Captures short-term market momentum.
3. **`origin_port` (14.2%):** Origin location (e.g., Hampton Roads vs. Samarinda) fundamentally drives steaming days and fuel consumption.
4. **`vessel_type` (8.5%):** Captures deadweight economies of scale (Capesize has lower ₹/MT freight than Handysize).
5. **`month` (4.1%):** Captures annual monsoon and calendar demand seasonality.
6. **`cargo_type` (2.7%):** Captures commodity stowage factor and handling differences.

---

### 8. Prediction & Forecasting Workflow

```
[Web Application / User Input]
   │ (Origin Port, Destination Port, Vessel Type, Cargo Type, Cargo MT, Month)
   ▼
[PHP Backend: includes/ml_api.php]
   │ Sends JSON POST to http://127.0.0.1:5001/predict
   ▼
[Flask REST API: ml/src/app.py]
   │ 1. Validates input schema against known domains
   │ 2. Assembles feature vector with trailing route baselines
   │ 3. Executes best_model_pipeline.predict(X)
   │ 4. Computes 3-month forward seasonal trajectory (holding baseline)
   │ 5. Returns predicted rate, unit, and monthly projection JSON
   ▼
[PHP Frontend: result.php]
   │ 1. Displays Predicted Rate (₹/MT) and Total Cargo Freight Cost (₹ Cr)
   │ 2. Displays 3-Month Forward Trajectory tile grid
   │ 3. Synthesizes Market Outlook & Suggested Chartering Action
   │ 4. Renders Spot vs. Multi-Voyage Period Contract Comparison table
```

#### Sample Verified Prediction:
- **Inputs:**
  - Origin: Newcastle (Australia)
  - Destination: Paradip (India)
  - Vessel Type: Panamax
  - Cargo Type: Coal
  - Quantity: 70,000 MT
  - Target Month: 10 (October)
- **Model Output:**
  - **Predicted Freight Rate:** **₹1,773.47 / MT**
  - **Estimated Total Cargo Freight Cost:** **₹12,41,42,900 (₹12.41 Cr)**
  - **3-Month Seasonal Horizon:**
    - Oct (Target Month): ₹1,773.47 / MT
    - Nov (+1 Month): ₹1,740.55 / MT (-1.9%)
    - Dec (+2 Month): ₹1,746.60 / MT (-1.5%)

---

### 9. Chartering Option Comparison Methodology

To assist procurement decision-makers, FreightPro compares two standard chartering options:
1. **Option A: Spot / Single-Voyage Charter**
   - **Rate Applied:** ML Predicted Rate (₹1,773.47/MT)
   - **Cost:** ₹12.41 Cr
   - **Commercial Profile:** Prompt loading window; exposure to prevailing voyage bunker and fixture swings.
2. **Option B: Period Contract / Multi-Voyage COA**
   - **Rate Applied:** Trailing 6-Month Route Reference Benchmark
   - **Cost:** ₹12.95 Cr (at ₹1,850/MT benchmark)
   - **Commercial Profile:** Guaranteed freight cost certainty across recurring shipments; requires minimum volume commitment.
   - **Variance:** Spot forecast is currently ₹76.53/MT below the period average (representing ₹53.57 Lakhs estimated prompt advantage).

---

### 10. Limitations & Future Scope

#### Current Limitations:
1. **Synthetic Nature:** Built on parametric synthetic observations. While structural relationships are sound, real geopolitical shocks (e.g., Red Sea rerouting, canal draft restrictions) are absent.
2. **Static Trailing Indicators:** Multi-month forward projection varies the seasonal month index holding trailing averages constant. In a true dynamic market, trailing indicators evolve sequentially.
3. **Exogenous Factors Omitted:** Bunker fuel prices (VLSFO / MGO), Baltic Dry Index (BDI), and real-time satellite AIS vessel tracking are not yet ingested.

#### Future Improvements:
1. Ingest historical Baltic Exchange fixtures (Capesize BCI, Panamax BPI indices).
2. Integrate real-time bunker fuel prices from Singapore and Fujairah.
3. Deploy dynamic autoregressive time-series models (SARIMAX / Prophet / LSTM) when verified multi-year historical fixtures become accessible.

---

### 11. Examiner Viva-Preparation Guide

#### Q1: Why does this problem require Machine Learning instead of simple historical averaging?
> **Answer:** Freight rates are non-linear and multi-factorial. A simple average ignores the combined interaction of voyage distance, vessel deadweight economies of scale, cargo stowage factors, and calendar seasonality. Machine learning algorithms (specifically Gradient Boosting) capture complex non-linear feature interactions and adaptively weight recent route momentum against annual seasonal cycles.

#### Q2: What features does the model use and which is most influential?
> **Answer:** The model uses 6 categorical features (`origin_port`, `origin_country`, `destination_port`, `destination_country`, `vessel_type`, `cargo_type`) and 3 numerical features (`month`, `route_3m_avg_rate`, `route_6m_avg_rate`). Feature importance analysis shows that historical route baseline averages (`route_6m_avg_rate` ~42%, `route_3m_avg_rate` ~28%) and origin location (~14%) exert the greatest influence.

#### Q3: What is the target variable and what unit does it predict?
> **Answer:** The target variable is `freight_rate_inr_mt`, representing ocean bulk freight rate expressed in Indian Rupees per Metric Tonne (₹/MT). Total voyage cost is derived by multiplying this rate by the shipment cargo parcel quantity in Metric Tonnes.

#### Q4: Why was Gradient Boosting chosen over Linear Regression or Random Forest?
> **Answer:** Gradient Boosting achieved the lowest Root Mean Squared Error (₹75.95/MT) and Mean Absolute Error (₹53.76/MT) on the chronologically held-out test split. Gradient Boosting builds decision trees iteratively to minimize residual errors, making it superior at fitting non-linear seasonal waves compared to global linear hyperplanes.

#### Q5: What do MAE, RMSE, and R² mean in this context?
> **Answer:**
> - **MAE (₹53.76/MT):** On average, the model's freight rate prediction deviates by approximately ₹54 from the actual rate per metric tonne.
> - **RMSE (₹75.95/MT):** Penalizes larger outlier prediction errors more severely due to squaring. An RMSE of ₹76 indicates low variance in large error instances.
> - **R² (0.9958):** Coefficient of Determination; indicates that 99.58% of variance in the synthetic test set is accounted for by the model compared to a naive mean baseline.

#### Q6: Why did you use a chronological split instead of K-Fold Cross-Validation?
> **Answer:** K-Fold randomly shuffles observations, which causes temporal data leakage by using future market data to predict past rates. A chronological hold-out split (holding out the final 6 months) strictly simulates real-world forecasting where the model only learns from the past.

#### Q7: What are the main limitations of this model?
> **Answer:** The training dataset is synthetic demonstration data designed for this academic prototype. Therefore, high statistical performance cannot be interpreted as guaranteed real-world market accuracy. Furthermore, real-world exogenous factors like global fuel price spikes or geopolitical canal blockages are not represented in the parametric data generator.
