#!/usr/bin/env bash
set -euo pipefail

MODE="${1:-default}"
NS="${NS:-budget-app}"
RELEASE="${RELEASE:-budget-app}"
CHART_DIR="${CHART_DIR:-./helm/budget-app}"
FRONTEND_PORT="${FRONTEND_PORT:-18081}"
INGRESS_AUTH="${INGRESS_AUTH:-budget-admin:budget-demo}"
RESET="${RESET:-0}"

KUBECTL="${KUBECTL:-kubectl}"
MINIKUBE="${MINIKUBE:-minikube}"
DOCKER="${DOCKER:-docker}"
HELM="${HELM:-helm}"

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

require_cmd() {
  if ! command -v "$1" >/dev/null 2>&1; then
    echo "Missing required command: $1" >&2
    exit 1
  fi
}

step() {
  printf '\n==> %s\n' "$1"
}

wait_for_namespace_delete() {
  if "$KUBECTL" get namespace "$NS" >/dev/null 2>&1; then
    "$KUBECTL" delete namespace "$NS"
    "$KUBECTL" wait --for=delete "namespace/$NS" --timeout=180s
  fi
}

build_images() {
  step "Building Docker images inside minikube"
  eval "$("$MINIKUBE" docker-env)"
  "$DOCKER" build -t budget-backend-php:latest --target app_php_prod ./Backend
  "$DOCKER" build -t budget-backend-nginx:latest --target app_nginx ./Backend
  "$DOCKER" build -t budget-frontend:latest ./Frontend
}

wait_for_app() {
  step "Waiting for MySQL, migrations and deployments"
  "$KUBECTL" -n "$NS" wait --for=condition=ready pod -l app=mysql --timeout=240s
  "$KUBECTL" -n "$NS" wait --for=condition=complete job/backend-migrations --timeout=300s
  "$KUBECTL" -n "$NS" rollout status deployment/backend-php --timeout=240s
  "$KUBECTL" -n "$NS" rollout status deployment/backend-nginx --timeout=240s
  "$KUBECTL" -n "$NS" rollout status deployment/frontend --timeout=240s
}

apply_kustomize() {
  local output

  if output="$("$KUBECTL" apply -k ./k8s 2>&1)"; then
    printf '%s\n' "$output"
    return 0
  fi

  printf '%s\n' "$output" >&2

  if grep -q 'The StatefulSet "mysql" is invalid' <<<"$output" && grep -q 'Forbidden: updates to statefulset spec' <<<"$output"; then
    step "Recreating MySQL StatefulSet metadata while preserving pod and PVC"
    "$KUBECTL" -n "$NS" delete statefulset mysql --cascade=orphan --ignore-not-found
    "$KUBECTL" apply -k ./k8s
    return 0
  fi

  return 1
}

print_next_steps() {
  local minikube_ip
  minikube_ip="$("$MINIKUBE" ip)"

  cat <<EOF

Application infrastructure is ready.

--- Ingress access (requires two steps) ---

1. Start tunnel in a separate terminal (macOS + Docker driver requires this):
   make minikube-tunnel

2. Add host entry pointing to localhost (tunnel forwards traffic via 127.0.0.1):
   echo "127.0.0.1 budget.local" | sudo tee -a /etc/hosts
   (If an older entry with $minikube_ip exists, remove it first.)

3. Check API through Ingress Basic Auth:
   curl -u $INGRESS_AUTH http://budget.local/api/healthz
   make smoke-k8s

--- Alternative: port-forward (no tunnel needed) ---

  make port-forward        # run in a separate terminal
  make smoke-port-forward
EOF
}

if [[ "$MODE" != "default" && "$MODE" != "helm" ]]; then
  echo "Usage: $0 default|helm" >&2
  exit 1
fi

require_cmd "$KUBECTL"
require_cmd "$MINIKUBE"
require_cmd "$DOCKER"

if [[ "$MODE" == "helm" ]]; then
  require_cmd "$HELM"
fi

step "Starting minikube"
"$MINIKUBE" start --driver=docker

step "Enabling ingress addon"
"$MINIKUBE" addons enable ingress

step "Waiting for Ingress controller to be ready"
"$KUBECTL" -n ingress-nginx wait --for=condition=ready pod \
  -l app.kubernetes.io/component=controller --timeout=120s

if [[ "$RESET" == "1" ]]; then
  step "Resetting namespace $NS"
  wait_for_namespace_delete
fi

build_images

step "Rendering manifests"
"$KUBECTL" kustomize ./k8s > /tmp/budget-app-kustomize.yaml
if command -v "$HELM" >/dev/null 2>&1; then
  "$HELM" template "$RELEASE" "$CHART_DIR" > /tmp/budget-app-helm.yaml
fi

if [[ "$MODE" == "default" ]]; then
  step "Applying Kustomize manifests"
  apply_kustomize
else
  if "$KUBECTL" get namespace "$NS" >/dev/null 2>&1 && ! "$HELM" status "$RELEASE" --namespace "$NS" >/dev/null 2>&1; then
    if "$KUBECTL" -n "$NS" get deployment/frontend >/dev/null 2>&1; then
      cat >&2 <<EOF
Namespace $NS already contains non-Helm budget-app resources.
Run one of:
  make reset
  make up-helm

or:
  RESET=1 make up-helm
EOF
      exit 1
    fi
  fi

  step "Installing or upgrading Helm release"
  "$HELM" lint "$CHART_DIR"
  "$HELM" upgrade --install "$RELEASE" "$CHART_DIR" --namespace "$NS" --create-namespace
fi

wait_for_app

step "Current Kubernetes status"
"$KUBECTL" -n "$NS" get all
"$KUBECTL" -n "$NS" get ingress

print_next_steps
