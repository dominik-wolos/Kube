#!/usr/bin/env bash
set -euo pipefail

NS="${NS:-budget-app}"
FRONTEND_PORT="${FRONTEND_PORT:-18081}"
KUBECTL="${KUBECTL:-kubectl}"
MINIKUBE="${MINIKUBE:-minikube}"

PASS=0
FAIL=0
SKIP=0

GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[0;33m'
RESET='\033[0m'

pass() { printf "${GREEN}[PASS]${RESET} %s\n" "$1"; PASS=$((PASS + 1)); }
fail() { printf "${RED}[FAIL]${RESET} %s\n" "$1"; FAIL=$((FAIL + 1)); }
skip() { printf "${YELLOW}[SKIP]${RESET} %s\n" "$1"; SKIP=$((SKIP + 1)); }

echo "==> budget-app health check"
echo

# 1. minikube running
if "$MINIKUBE" status --format='{{.Host}}' 2>/dev/null | grep -q "Running"; then
  pass "minikube is running"
else
  fail "minikube is not running — run: make minikube-start"
fi

# 2. Ingress controller pod ready
if "$KUBECTL" -n ingress-nginx wait --for=condition=ready pod \
    -l app.kubernetes.io/component=controller --timeout=10s >/dev/null 2>&1; then
  pass "Ingress controller pod ready"
else
  fail "Ingress controller pod not ready — run: make minikube-ingress"
fi

# 3. Ingress has an address
INGRESS_ADDR="$("$KUBECTL" -n "$NS" get ingress budget-ingress \
  -o jsonpath='{.status.loadBalancer.ingress[0].ip}' 2>/dev/null || true)"
if [ -n "$INGRESS_ADDR" ]; then
  pass "Ingress address assigned ($INGRESS_ADDR)"
else
  fail "Ingress has no address — ingressClassName may be missing or controller not ready"
fi

# 4. MySQL pod ready
if "$KUBECTL" -n "$NS" wait --for=condition=ready pod \
    -l app=mysql --timeout=10s >/dev/null 2>&1; then
  pass "MySQL pod ready"
else
  fail "MySQL pod not ready"
fi

# 5. Migrations job completed
if "$KUBECTL" -n "$NS" wait --for=condition=complete job/backend-migrations \
    --timeout=10s >/dev/null 2>&1; then
  pass "Migrations job completed"
else
  fail "Migrations job not complete"
fi

# 6-8. Deployment rollouts
for deploy in backend-php backend-nginx frontend; do
  if "$KUBECTL" -n "$NS" rollout status "deployment/$deploy" --timeout=10s >/dev/null 2>&1; then
    pass "$deploy deployment ready"
  else
    fail "$deploy deployment not ready"
  fi
done

# 9-11. HTTP checks via port-forward (127.0.0.1:FRONTEND_PORT)
BASE="http://127.0.0.1:${FRONTEND_PORT}"
if curl -sf --max-time 3 "$BASE/api/healthz" >/dev/null 2>&1; then
  pass "API /healthz reachable at $BASE"

  if curl -sf --max-time 3 "$BASE/api/readyz" >/dev/null 2>&1; then
    pass "API /readyz reachable at $BASE"
  else
    fail "API /readyz not responding at $BASE"
  fi

  if curl -sf --max-time 3 "$BASE/" 2>/dev/null | grep -q '<html'; then
    pass "Frontend HTML served at $BASE"
  else
    fail "Frontend HTML not served at $BASE"
  fi
else
  skip "Port-forward not running — skipping HTTP checks (run: make port-forward)"
  skip "API /readyz (skipped)"
  skip "Frontend HTML (skipped)"
fi

# Summary
echo
TOTAL=$((PASS + FAIL + SKIP))
echo "==> Results: ${PASS}/${TOTAL} passed, ${FAIL} failed, ${SKIP} skipped"

if [ "$FAIL" -gt 0 ]; then
  exit 1
fi
