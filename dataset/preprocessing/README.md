# Preprocessing

Preprocessing is part of the saved scikit-learn pipeline (see `ml-service/train_model.py`, `make_pipeline`):

1. `SimpleImputer(strategy="median")` on all 30 numeric features (no missing values exist in this dataset; kept as a safeguard).
2. `StandardScaler()`.
3. Classifier (XGBoost selected by test F1 among Logistic Regression, Random Forest, XGBoost).

The target is separated before preprocessing; the split is a stratified 80/20 with seed 42 and fitting happens on the training part only, so no test information leaks into the scaler/imputer. Inference reuses exactly this fitted pipeline from `ml-service/models/model_bundle.joblib`.

Re-running training (`python ml-service/train_model.py`) regenerates `results/*` and the model bundle. It was **not** re-run during the DevOps work: the existing artifact is used unchanged.
