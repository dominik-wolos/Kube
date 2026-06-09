#!/usr/bin/env bash
set -euo pipefail

# Wrapper to run the smoke test from the repository root as ./curl-smoke.sh
# For options, set BASE_URL env var, e.g.:
#   BASE_URL=http://localhost:8000/api ./curl-smoke.sh
#   BASE_URL=http://budget.local/api CURL_AUTH=budget-admin:budget-demo ./curl-smoke.sh

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
exec bash "$SCRIPT_DIR/scripts/curl-smoke.sh" "$@"
