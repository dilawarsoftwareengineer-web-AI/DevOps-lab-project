#!/usr/bin/env bash
# Local bootstrap for Linux/macOS/EC2: creates .env, builds and starts the stack, runs the health check.
set -euo pipefail
cd "$(dirname "$0")/.."
[ -f .env ] || cp .env.example .env
git lfs pull || echo "git-lfs not available: model/dataset may be pointer files"
docker compose up -d --build --wait --wait-timeout 300
docker compose ps
./scripts/health-check.sh
