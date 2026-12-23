#!/usr/bin/env bash
# Verifies the running stack through the public entry point. Usage: scripts/health-check.sh [base_url]
set -euo pipefail
BASE="${1:-http://localhost:${FRONTEND_PORT:-8080}}"
fail() { echo "FAIL: $*" >&2; exit 1; }

curl -fsS "$BASE/" | grep -q "<app-root" || fail "frontend not served"
echo "frontend OK"
health=$(curl -fsS "$BASE/api/health") || fail "backend health"
echo "$health" | grep -q '"ml_service":"ok"' || fail "ML service not healthy: $health"
echo "backend + ML OK"
curl -fsS "$BASE/api/dataset/info" | grep -q '"rows"' || fail "dataset endpoint"
echo "research endpoints OK"
python3 - "$BASE" <<'PY'
import json, sys, urllib.request
base = sys.argv[1]
row = json.load(open("dataset/samples/sample_transactions.json"))["rows"][5]
req = urllib.request.Request(base + "/api/predict", json.dumps(row["features"]).encode(), {"Content-Type": "application/json"})
out = json.load(urllib.request.urlopen(req))
assert out["label"] in ("fraud", "non_fraud"), out
print("inference OK:", out["label"], out["probability"])
PY
echo "ALL CHECKS PASSED"
