# Project Analysis (Phase 1)

Written before the DevOps restructuring; updated with the outcome of each decision.

## 1. Existing project overview
Credit-card fraud detection on the public ULB `creditcard.csv` dataset. The workspace contained a benchmark of three classifiers (Logistic Regression, Random Forest, XGBoost), a saved model bundle, a Flask API (`/health`, `/predict`), an Angular 22 single-page dashboard, and two GitHub Actions workflows (CI, GitHub Pages). Git history: 2 commits on `main`, remote `origin` = GitHub repo `DevOps-lab-project`; Git LFS tracks `*.csv`, `*.pkl`, `*.joblib`, `*.pdf`.

## 2. Research objectives
- Identify fraudulent transactions under extreme class imbalance (0.17% fraud).
- Compare classical baselines with proper held-out metrics (precision, recall, F1, ROC-AUC, PR-AUC), not accuracy alone.
- Package the best model as a reproducible, deployable inference artifact.

Baseline paper (in `research/`): *Financial Fraud Detection with Entropy Computing*, arXiv:2503.11273 (CVQBoost vs XGBoost, AUC and runtime). **The project does not implement CVQBoost and does not claim a new algorithm**; its contribution is a reproducible classical benchmark plus a tested, containerised deployment pipeline. The paper and README state this explicitly and must not be rewritten to claim otherwise.

## 3. Existing architecture (before)
Angular (root-level `src/`) -> `/api` proxy -> Flask (`backend/app.py`) -> `backend/models/model_bundle.joblib`. No PHP, no Docker, no database, no routing, hard-coded metrics inside `app.ts`.

## 4. Technology stack found
Python 3.14 locally, Flask 3.1, pandas, scikit-learn, XGBoost, pytest; Angular 22.2 + Vitest; npm; GitHub Actions; Git LFS.

## 5. Dataset
284,807 x 31, target `Class`, 492 frauds, no missing values, 1,081 duplicate rows, all features numeric (V1-V28 PCA). See `dataset/README.md`.

## 6. Existing model and inference
`ml-service/train_model.py` (seed 42, stratified 80/20). Selected model: XGBoost (F1 0.8526, precision 0.8804, recall 0.8265, ROC-AUC 0.9782, PR-AUC 0.8745; confusion matrix [[56853, 11], [17, 81]]). These numbers are taken from `results/metrics.json` and the model bundle; none were produced or altered in this work.

## 7. Findings: gaps and technical debt
| Finding | Resolution |
| --- | --- |
| No PHP backend, Docker, Compose, Ansible, E2E, manuscript | Added (this work) |
| `requirements.txt` pinned scikit-learn 1.7.1 / xgboost 3.0.0 / numpy 2.2.1, but the saved bundle records sklearn 1.9.0, xgboost 3.3.0, numpy 2.5.1, pandas 3.0.3, Python 3.14.3 | Pins corrected to the artifact's versions |
| Those versions need Python >= 3.12, so the spec's "Python 3.11" is impossible without retraining | ML container uses **Python 3.12**. Deviation documented; model not retrained |
| `results/model_comparison.csv` in the working tree is an un-smudged Git LFS pointer (actual CSV content not recoverable here); `metrics.json` and `experiment_summary.md` hold the same numbers | `*.csv` LFS rule is kept for the 150 MB dataset; flagged, not fabricated |
| Frontend feature bounds were +-30, rejecting genuine dataset rows (e.g. V5 ~ -113) | Widened to +-500 |
| HTML said "29 numeric inputs" (actual: 30) | Replaced by API-driven pages |
| Metrics hard-coded in the Angular component | Now served by the PHP API from `results/metrics.json` |
| GitHub Pages workflow cannot work with an API-driven app | Removed; old `ci.yml` superseded by the three new workflows |
| Test read the 150 MB CSV | Uses `dataset/samples/sample_transactions.json` (real rows) |
| Node: local Node 22.12 is below Angular 22's minimum | Node 26 in Docker/CI; locally `npx -p node@22.22.3` |

## 8. Strategy (as implemented)
Monorepo: `frontend/` (Angular, routed, `ApiService`, nginx), `backend-php/` (framework-free PSR-4 PHP 8.3 REST API, SQLite history), `ml-service/` (Flask + gunicorn, unchanged model), `dataset/`, `ansible/`, `paper/`, `scripts/`, `compose.yaml`, three workflows. Only the frontend container publishes a port; nginx proxies `/api` to PHP; PHP calls the ML service on the internal bridge network.

Architectural decisions:
- **SQLite instead of a DB server**: the only persisted data is prediction history; a volume-mounted SQLite file avoids an extra service and credentials. Swap-in point: `ResultRepository`.
- **No PHP framework**: ~500 lines; keeps static analysis, tests and the image small and the code easy to defend.
- **No authentication**: the original app has no user accounts; adding fake auth would be decoration. The API is protected by network isolation (only the proxy is public) and CORS allow-list.
- **Browser never sees internal names**: Angular calls relative `/api`.
