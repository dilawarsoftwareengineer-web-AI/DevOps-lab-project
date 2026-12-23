# Credit Card Fraud Detection — Reproducible Multi-Service DevOps Capstone

Angular + PHP + Python ML microservice, containerised with Docker Compose, verified by three GitHub Actions pipelines, prepared for AWS EC2 and Ansible, with an IEEE-style manuscript. BS Software Engineering, Semester VII (DevOps lab capstone).

> Honest scope: the research part is a **reproducible benchmark** of Logistic Regression, Random Forest and XGBoost on the public ULB dataset (baseline paper: *Financial Fraud Detection with Entropy Computing*, arXiv:2503.11273). The CVQBoost method of that paper needs special hardware and is **not** implemented. No new algorithm is claimed. See [PROJECT_ANALYSIS.md](PROJECT_ANALYSIS.md).

## 1. Research problem & objectives
Detect fraudulent card transactions when only 0.17% are fraud; compare classical models with imbalance-aware metrics; ship the best model as a tested service.

## 2. Dataset
`dataset/creditcard.csv` (Git LFS): 284,807 x 31, target `Class`, 492 frauds, no missing values. Details: [dataset/README.md](dataset/README.md), [data dictionary](dataset/data_dictionary.md), [preprocessing](dataset/preprocessing/README.md). `dataset/samples/` has 9 real rows used as fixtures.

## 3. Model evaluation (measured, held-out 20%, seed 42; from `results/metrics.json`)
| Model | Accuracy | Precision | Recall | F1 | ROC-AUC | PR-AUC |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| **XGBoost (selected)** | 0.9995 | 0.8804 | 0.8265 | 0.8526 | 0.9782 | 0.8745 |
| Random Forest | 0.9991 | 0.7094 | 0.8469 | 0.7721 | 0.9821 | 0.8486 |
| Logistic Regression | 0.9755 | 0.0610 | 0.9184 | 0.1144 | 0.9721 | 0.7189 |

XGBoost confusion matrix: TN 56,853 · FP 11 · FN 17 · TP 81. Single split/seed; selection used the test set (see manuscript limitations).

## 4. Architecture
```mermaid
flowchart LR
  U[Browser] -->|HTTP :FRONTEND_PORT| N[frontend: nginx + Angular]
  N -->|/api reverse proxy| P[backend-php: PHP 8.3 REST API]
  P --> D[(SQLite volume)]
  P -->|internal network| M[ml-service: Flask + gunicorn]
  M --> B[(model_bundle.joblib)]
```
Only the frontend container publishes a port. The browser calls relative `/api`; Docker service names never reach browser code.

| Layer | Tech |
| --- | --- |
| frontend | Angular 22, routing, HttpClient `ApiService`, nginx-unprivileged, built on Node 26 |
| backend-php | PHP 8.3, Composer, PSR-4, PHPUnit 11, PHPStan level 8, Apache (non-root) |
| ml-service | Python **3.12** (see deviation), Flask 3.1, gunicorn, saved sklearn/XGBoost pipeline |
| DevOps | Git/GitHub, Actions, Docker Compose, AWS EC2 (prepared), Ansible, LaTeX |

**Deviation:** the spec asks for Python 3.11. The saved model was pickled with numpy 2.5.1 / xgboost 3.3.0 / scikit-learn 1.9.0 which require Python ≥ 3.12; the model was not retrained. The container installs `xgboost-cpu` (same 3.3.0 code, no CUDA wheels).

## 5. Repository structure
```
backend-php/   public/ src/ config/ tests/{Unit,Integration} composer.json phpstan.neon phpunit.xml Dockerfile
ml-service/    app/ models/ tests/ train_model.py requirements*.txt Dockerfile
frontend/      src/ public/ e2e/ nginx.conf Dockerfile
dataset/       README.md data_dictionary.md samples/ preprocessing/ creditcard.csv (LFS)
results/       metrics.json experiment_summary.md        research/  baseline paper + notes
ansible/       inventory.ini install_monitoring.yml       paper/     main.tex references.bib Journal_Manuscript.pdf
scripts/       setup.sh setup.ps1 health-check.sh run-ansible.sh provision-ec2.sh screenshots.mjs
docs/evidence/ screenshots and command output         .github/workflows/ backend-ci frontend-ci integration-e2e
compose.yaml  .env.example  PROJECT_ANALYSIS.md
```

## 6. Quick start (Docker)
Requires Docker + Git LFS (`git lfs pull` fetches the model and dataset).
```powershell
Copy-Item .env.example .env        # edit FRONTEND_PORT if 8080 is busy
docker compose up -d --build       # add --wait to block until healthy
docker compose ps
docker compose logs -f
docker compose down                # add -v to also delete prediction history
./scripts/health-check.sh http://localhost:8080   # bash; verifies frontend, API, ML, inference
```
Open `http://localhost:<FRONTEND_PORT>`.

## 7. Local development without Docker
- **ML:** `cd ml-service; pip install -r requirements-dev.txt; python -m pytest; gunicorn -b 127.0.0.1:5000 app:app`
- **PHP:** `cd backend-php; composer install; $env:ML_SERVICE_URL='http://127.0.0.1:5000'; $env:RESEARCH_DIR='../results'; php -S 127.0.0.1:8080 -t public public/index.php`
- **Frontend:** Node ≥ 22.13 (Angular 22). `cd frontend; npm ci; npm start` (dev proxy sends `/api` to `127.0.0.1:8080`).

## 8. Environment variables
See [.env.example](.env.example): `APP_ENV, FRONTEND_PORT, CORS_ALLOWED_ORIGINS, ML_SERVICE_URL, MODEL_PATH, DB_PATH, RESEARCH_DIR`; `DATABASE_*` are placeholders unused with SQLite. `.env` is git-ignored; no secrets are stored in images or code.

## 9. REST API (PHP)
| Method | Path | Notes |
| --- | --- | --- |
| GET | `/api/health` | 200 when backend + ML healthy, else 503 |
| GET | `/api/research` | summary + real metrics |
| GET | `/api/dataset/info` | dataset facts |
| GET | `/api/models` | selected model info + comparison |
| POST | `/api/predict` | 30 numeric features → `201 {id,label,prediction,probability}`; invalid → 422; ML down → 503 |
| GET | `/api/results?limit=&offset=` / `/api/results/{id}` | stored prediction history |

ML service (internal only): `GET /health`, `GET /model/info`, `POST /predict`. There are no user accounts in the original project, so no authentication was added; protection is network isolation + CORS allow-list. Database: SQLite file on the `backend-data` volume (only prediction history is stored).

## 10. Git workflow
Branches `main` (stable), `develop` (integration), `feature/*` (work). This work lives on `feature/devops-capstone`. Large files via Git LFS (`dataset/creditcard.csv`, `*.joblib`, `*.pkl`, `*.pdf`, `*.csv`). Never commit `.env`, keys or tokens.

## 11. CI/CD
```mermaid
flowchart LR
  push --> B[backend-ci: php -l, PHPStan, PHPUnit]
  push --> F[frontend-ci: ESLint, tsc, ng test, build]
  push --> E[integration-e2e: compose build/up --wait, curl, fixtures, PHPUnit live, Playwright]
  E -->|only on main & passed| D[deploy over SSH if EC2 secrets exist]
```
`backend-ci.yml` and `frontend-ci.yml` are path-filtered and independent. `integration-e2e.yml` is the combined gate: any failed assertion fails the workflow, logs are uploaded on failure, containers are always torn down, and `deploy` has `needs: e2e`. **The workflows have not yet run on GitHub** (nothing has been pushed); their steps were verified locally (below).

## 12. AWS EC2 deployment (executed 2026-12-23)
Deployed to instance `devops-capstone-server` (t3.micro, ap-southeast-2, public IP 13.239.250.179, **Amazon Linux 2023**, not Ubuntu; SSH user `ec2-user`). The instance has 1 GB RAM, so a 3 GB swap file was added.

What was actually done: installed Docker 25 + Compose v5 + buildx; uploaded the repository over SSH (no GitHub clone, nothing was pushed); `.env` with `FRONTEND_PORT=80`; `docker compose up -d --build --wait`. Security group `sg-0788211d43af161c0`: SSH 22 and **HTTP 80** inbound only (443 not configured, no TLS yet). Verified from my workstation over the public IP:

| Check | Result | Evidence |
| --- | --- | --- |
| `http://13.239.250.179/` | HTTP 200 | [ec2-public-health-check.txt](docs/evidence/ec2-public-health-check.txt) |
| frontend, PHP API, ML health, real fraud inference | all pass | same file |
| Playwright E2E over the internet | 2 passed | [ec2-public-playwright.txt](docs/evidence/ec2-public-playwright.txt) |
| ports 5000 / 8080 / 443 from outside | closed | [ec2-port-exposure.txt](docs/evidence/ec2-port-exposure.txt) |
| containers healthy, Ansible (idempotent) | pass | [ec2-deployment-internal.txt](docs/evidence/ec2-deployment-internal.txt), [ansible-ec2-runs.txt](docs/evidence/ansible-ec2-runs.txt) |
| screenshots | `docs/evidence/ec2-ui-*.png` | |

Known gaps: SSH is still open to 0.0.0.0/0 (restrict to your IP); no HTTPS; plain HTTP; the CI-driven deploy job (`EC2_HOST`, `EC2_USER`, `EC2_SSH_KEY` secrets, note `EC2_USER=ec2-user`) has not run. `scripts/provision-ec2.sh` targets Ubuntu; on Amazon Linux use `dnf install docker git` plus the compose/buildx plugins. To redeploy: tar the repo to the instance and rerun `docker compose up -d --build --wait`.

## 13. Ansible
`ansible/install_monitoring.yml` installs/verifies `curl htop net-tools` in the running containers via the Docker connection plugin (`apt` for the Debian-based ml/php images, `apk` for the Alpine nginx image; raw tasks because the nginx image has no Python). Run on the Docker host: `ansible-galaxy collection install community.docker; ansible-playbook -i ansible/inventory.ini ansible/install_monitoring.yml`, or from Windows `bash scripts/run-ansible.sh`. Installed packages live in the container layer and disappear when containers are recreated; for permanent tools add them to the Dockerfile. No image here is distroless, so all three support installation.

## 14. Manuscript
`paper/main.tex` (IEEEtran) + `references.bib`; compiled `paper/Journal_Manuscript.pdf`. Compile on Overleaf (upload `paper/`) or locally with Tectonic: `tectonic -X compile paper/main.tex`. Placeholders (author affiliation, deployment evidence, extra related work) are marked in bold brackets. Only references that exist were cited.

## 15. Testing — results actually obtained (local, 2026-12-23)
| Check | Result |
| --- | --- |
| `php -l` (all PHP files, PHP 8.3.38) | 0 errors |
| PHPStan level 8 | no errors |
| PHPUnit unit | 9 tests, 25 assertions pass |
| PHPUnit integration (live stack) | 3 tests, 42 assertions pass |
| ML pytest | 8 pass |
| ESLint / `tsc` / `ng test` / production build | pass / pass / 3 pass / pass |
| Docker Compose | 3 containers healthy, only frontend port published |
| 9 real fixtures through full stack vs original model | 0 mismatches |
| Playwright E2E (Chromium) | 2 pass |
| Ansible | run 1 `changed=1` per container, run 2 `changed=0` (idempotent) |
Evidence: [docs/evidence/](docs/evidence/) (UI screenshots, `docker compose ps`, health check, Ansible logs).

## 16. Troubleshooting
- *Port in use* → change `FRONTEND_PORT`. *Model is 130-byte text* → `git lfs pull`.
- *backend unhealthy* → `docker compose logs backend-php ml-service`. *API badge "unavailable"* → stack not up or CORS origin mismatch.
- *Angular fails on old Node* → use Node ≥ 22.13 (`npx -p node@22.22.3 …`).

## 17. Limitations & future work
Single split/seed; model chosen on the test set; random (not temporal) split; no authentication; no load testing; `results/model_comparison.csv` is an un-fetched LFS pointer in this checkout (numbers live in `metrics.json`); GitHub Actions has not run yet (nothing pushed). Future: cross-validation with CIs, cost-based thresholding, auth if needed, HTTPS with a domain.
