#!/usr/bin/env bash
set -euo pipefail

# Simple curl-based smoke test for the Budget API.
# Usage:
#   ./scripts/curl-smoke.sh
#   BASE_URL=http://localhost:8000/api ./scripts/curl-smoke.sh
#   BASE_URL=http://budget.local/api CURL_AUTH=budget-admin:budget-demo ./scripts/curl-smoke.sh

BASE_URL=${BASE_URL:-http://budget.local/api}
MONTH=${MONTH:-$(date +%Y-%m)}
TODAY=${TODAY:-$(date +%F)}
CURL_AUTH=${CURL_AUTH:-budget-admin:budget-demo}

curl_api() {
  local args=(-sS)
  if [ -n "$CURL_AUTH" ]; then
    args+=(-u "$CURL_AUTH")
  fi

  curl "${args[@]}" "$@"
}

have_jq=0
if command -v jq >/dev/null 2>&1; then
  have_jq=1
fi

pp() {
  if [ $have_jq -eq 1 ]; then
    jq .
  else
    cat
  fi
}

echo "[1/9] Healthcheck: $BASE_URL/healthz"
curl_api "$BASE_URL/healthz" | pp

echo "[2/9] Readiness: $BASE_URL/readyz"
curl_api "$BASE_URL/readyz" | pp

echo "[3/9] List categories: $BASE_URL/categories"
curl_api -H 'Accept: application/json' "$BASE_URL/categories" | pp

echo "[4/9] List transactions for $MONTH"
curl_api -H 'Accept: application/json' "$BASE_URL/transactions?month=$MONTH" | pp

echo "[5/9] Create transaction (POST /transactions)"
create_payload=$(cat <<JSON
{
  "title": "Smoke Test Purchase",
  "amount": 12.34,
  "type": "expense",
  "category": "other",
  "occurredAt": "$TODAY",
  "note": "created via curl smoke test"
}
JSON
)

create_resp=$(curl_api -X POST \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d "$create_payload" \
  "$BASE_URL/transactions")
echo "$create_resp" | pp

if [ $have_jq -eq 1 ]; then
  ID=$(printf '%s' "$create_resp" | jq -r '.item.id')
else
  ID=$(printf '%s' "$create_resp" | sed -n 's/.*"id"\s*:\s*\([0-9][0-9]*\).*/\1/p' | head -n1)
fi

if [ -z "${ID:-}" ]; then
  echo "Failed to extract created transaction id" >&2
  exit 1
fi
echo "Created id=$ID"

echo "[6/9] Update transaction id=$ID (PUT /transactions/$ID)"
update_payload=$(cat <<JSON
{
  "title": "Smoke Test Purchase (updated)",
  "amount": 15.00,
  "type": "expense",
  "category": "other",
  "occurredAt": "$TODAY",
  "note": "updated via curl smoke test"
}
JSON
)

curl_api -X PUT \
  -H 'Content-Type: application/json' -H 'Accept: application/json' \
  -d "$update_payload" \
  "$BASE_URL/transactions/$ID" | pp

echo "[7/9] Summary for $MONTH"
curl_api -H 'Accept: application/json' "$BASE_URL/summary?month=$MONTH" | pp

echo "[8/9] Delete transaction id=$ID"
curl_api -X DELETE -H 'Accept: application/json' -i "$BASE_URL/transactions/$ID" | sed -n '1,10p'

echo "[9/9] Verify list after delete"
curl_api -H 'Accept: application/json' "$BASE_URL/transactions?month=$MONTH" | pp

echo "Smoke test completed successfully."
