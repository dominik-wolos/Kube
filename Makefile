## Root Makefile - helpers for local, minikube and Helm budget-app operations.

NS ?= budget-app
REPLICAS ?= 1
FRONTEND_PORT ?= 18081
BASE_URL ?= http://127.0.0.1:$(FRONTEND_PORT)/api
INGRESS_AUTH ?= budget-admin:budget-demo
KUBECTL ?= kubectl
MINIKUBE ?= minikube
DOCKER ?= docker
HELM ?= helm
CHART_DIR ?= ./helm/budget-app
RELEASE ?= budget-app
UP_SCRIPT ?= ./scripts/up.sh

.PHONY: help check up-default up-helm smoke smoke-local smoke-k8s smoke-port-forward minikube-start minikube-ingress minikube-dashboard build-images apply wait validate status services pods logs logs-frontend logs-backend-php logs-backend-nginx logs-mysql rollout restart port-forward scale-frontend scale-backend-php scale-backend-nginx scale-all scale-down kill-frontend-pod kill-backend-php-pod kill-backend-nginx-pod kill-mysql-pod describe describe-resources top-pods exec-frontend exec-backend-php auth-info rbac-check rbac-root-check clean-job rerun-migrations helm-lint helm-template helm-install helm-upgrade helm-status helm-list helm-uninstall helm-package reset

help:
	@echo "Available targets:"
	@echo "  make check                          - Verify all components are up and healthy"
	@echo "  make up-default                     - Build images and deploy with Kustomize"
	@echo "  make up-helm                        - Build images and deploy with Helm"
	@echo "  make smoke                          - Run curl-based API smoke test (uses BASE_URL if set)"
	@echo "  make smoke-local                    - Run smoke test against http://localhost:8000/api"
	@echo "  make smoke-k8s                      - Run smoke test against http://budget.local/api with Basic Auth"
	@echo "  make smoke-port-forward             - Run smoke test against http://127.0.0.1:$(FRONTEND_PORT)/api"
	@echo "  make minikube-start                 - Start minikube with the Docker driver"
	@echo "  make minikube-ingress               - Enable minikube ingress addon"
	@echo "  make minikube-tunnel                - Run minikube tunnel (needed on macOS/Docker driver for Ingress)"
	@echo "  make build-images                   - Build all app images in the minikube Docker daemon"
	@echo "  make apply                          - Apply Kubernetes manifests from ./k8s"
	@echo "  make wait                           - Wait for MySQL, migrations and deployments"
	@echo "  make validate                       - Render Kustomize and Helm manifests"
	@echo "  make status                         - Show Kubernetes objects in namespace $(NS)"
	@echo "  make logs-backend-php               - Show backend PHP logs"
	@echo "  make logs-backend-nginx             - Show backend Nginx logs"
	@echo "  make logs-frontend                  - Show frontend logs"
	@echo "  make port-forward                   - Expose frontend on http://127.0.0.1:$(FRONTEND_PORT)"
	@echo "  make scale-frontend REPLICAS=2      - Change frontend replica count"
	@echo "  make scale-backend-php REPLICAS=2   - Change backend PHP replica count"
	@echo "  make scale-backend-nginx REPLICAS=2 - Change backend Nginx replica count"
	@echo "  make kill-frontend-pod              - Delete one frontend pod and let Kubernetes recreate it"
	@echo "  make kill-backend-php-pod           - Delete one backend PHP pod and let Kubernetes recreate it"
	@echo "  make kill-backend-nginx-pod         - Delete one backend Nginx pod and let Kubernetes recreate it"
	@echo "  make kill-mysql-pod                 - Delete the MySQL pod and let StatefulSet recreate it"
	@echo "  make exec-frontend                  - Open shell in the frontend pod"
	@echo "  make exec-backend-php               - Open shell in the backend PHP pod"
	@echo "  make auth-info                      - Show demo Basic Auth credentials"
	@echo "  make rbac-check                     - Check read-only service account permissions"
	@echo "  make rbac-root-check                - Check namespace-admin service account permissions"
	@echo "  make helm-lint                      - Validate Helm chart"
	@echo "  make helm-template                  - Render Helm chart locally"
	@echo "  make helm-install                   - Install Helm release"
	@echo "  make helm-upgrade                   - Upgrade Helm release"
	@echo "  make helm-uninstall                 - Remove Helm release"
	@echo "  make rerun-migrations               - Delete and recreate the migrations Job"
	@echo "  make reset                          - Delete the whole namespace $(NS)"

check:
	NS=$(NS) FRONTEND_PORT=$(FRONTEND_PORT) KUBECTL=$(KUBECTL) MINIKUBE=$(MINIKUBE) bash ./scripts/check.sh

up-default:
	NS=$(NS) FRONTEND_PORT=$(FRONTEND_PORT) INGRESS_AUTH=$(INGRESS_AUTH) RESET=$(RESET) KUBECTL=$(KUBECTL) MINIKUBE=$(MINIKUBE) DOCKER=$(DOCKER) HELM=$(HELM) bash $(UP_SCRIPT) default

up-helm:
	NS=$(NS) RELEASE=$(RELEASE) CHART_DIR=$(CHART_DIR) FRONTEND_PORT=$(FRONTEND_PORT) INGRESS_AUTH=$(INGRESS_AUTH) RESET=$(RESET) KUBECTL=$(KUBECTL) MINIKUBE=$(MINIKUBE) DOCKER=$(DOCKER) HELM=$(HELM) bash $(UP_SCRIPT) helm

smoke:
	@echo "Running smoke test (BASE_URL=$${BASE_URL:-$(BASE_URL)})"
	BASE_URL="$${BASE_URL:-$(BASE_URL)}" bash ./scripts/curl-smoke.sh

smoke-local:
	BASE_URL=http://localhost:8000/api bash ./scripts/curl-smoke.sh

smoke-k8s:
	BASE_URL=http://budget.local/api CURL_AUTH="$${CURL_AUTH:-$(INGRESS_AUTH)}" bash ./scripts/curl-smoke.sh

smoke-port-forward:
	BASE_URL=http://127.0.0.1:$(FRONTEND_PORT)/api bash ./scripts/curl-smoke.sh

minikube-start:
	$(MINIKUBE) start --driver=docker

minikube-ingress:
	$(MINIKUBE) addons enable ingress

minikube-dashboard:
	$(MINIKUBE) dashboard

minikube-tunnel:
	$(MINIKUBE) tunnel

build-images:
	eval "$$($(MINIKUBE) docker-env)" && $(DOCKER) build -t budget-backend-php:latest --target app_php_prod ./Backend
	eval "$$($(MINIKUBE) docker-env)" && $(DOCKER) build -t budget-backend-nginx:latest --target app_nginx ./Backend
	eval "$$($(MINIKUBE) docker-env)" && $(DOCKER) build -t budget-frontend:latest ./Frontend

apply:
	$(KUBECTL) apply -k ./k8s

wait:
	$(KUBECTL) -n $(NS) wait --for=condition=ready pod -l app=mysql --timeout=240s
	$(KUBECTL) -n $(NS) wait --for=condition=complete job/backend-migrations --timeout=300s
	$(KUBECTL) -n $(NS) rollout status deployment/backend-php --timeout=240s
	$(KUBECTL) -n $(NS) rollout status deployment/backend-nginx --timeout=240s
	$(KUBECTL) -n $(NS) rollout status deployment/frontend --timeout=240s

validate:
	$(KUBECTL) kustomize ./k8s > /tmp/budget-app-kustomize.yaml
	@if command -v $(HELM) >/dev/null 2>&1; then \
		$(HELM) template $(RELEASE) $(CHART_DIR) > /tmp/budget-app-helm.yaml; \
	else \
		echo "Helm not found; skipping Helm render. Install helm to run helm-* targets."; \
	fi
	@echo "Rendered manifests:"
	@echo "  /tmp/budget-app-kustomize.yaml"
	@if [ -f /tmp/budget-app-helm.yaml ]; then echo "  /tmp/budget-app-helm.yaml"; fi

status:
	$(KUBECTL) -n $(NS) get all

services:
	$(KUBECTL) -n $(NS) get svc

pods:
	$(KUBECTL) -n $(NS) get pods -o wide

logs: logs-backend-php logs-backend-nginx logs-frontend

logs-frontend:
	$(KUBECTL) -n $(NS) logs deploy/frontend --tail=120

logs-backend-php:
	$(KUBECTL) -n $(NS) logs deploy/backend-php --tail=120

logs-backend-nginx:
	$(KUBECTL) -n $(NS) logs deploy/backend-nginx --tail=120

logs-mysql:
	$(KUBECTL) -n $(NS) logs statefulset/mysql --tail=120

rollout:
	$(KUBECTL) -n $(NS) rollout status deployment/backend-php
	$(KUBECTL) -n $(NS) rollout status deployment/backend-nginx
	$(KUBECTL) -n $(NS) rollout status deployment/frontend

restart:
	$(KUBECTL) -n $(NS) rollout restart deployment/backend-php
	$(KUBECTL) -n $(NS) rollout restart deployment/backend-nginx
	$(KUBECTL) -n $(NS) rollout restart deployment/frontend

port-forward:
	$(KUBECTL) -n $(NS) port-forward svc/frontend $(FRONTEND_PORT):80

scale-frontend:
	$(KUBECTL) -n $(NS) scale deployment/frontend --replicas=$(REPLICAS)
	$(KUBECTL) -n $(NS) rollout status deployment/frontend

scale-backend-php:
	$(KUBECTL) -n $(NS) scale deployment/backend-php --replicas=$(REPLICAS)
	$(KUBECTL) -n $(NS) rollout status deployment/backend-php

scale-backend-nginx:
	$(KUBECTL) -n $(NS) scale deployment/backend-nginx --replicas=$(REPLICAS)
	$(KUBECTL) -n $(NS) rollout status deployment/backend-nginx

scale-all:
	$(KUBECTL) -n $(NS) scale deployment/frontend deployment/backend-php deployment/backend-nginx --replicas=$(REPLICAS)
	$(KUBECTL) -n $(NS) get deployments

scale-down:
	$(MAKE) scale-all REPLICAS=1

kill-frontend-pod:
	@POD=$$($(KUBECTL) -n $(NS) get pod -l app=frontend -o jsonpath='{.items[0].metadata.name}'); \
	echo "Deleting pod $$POD"; \
	$(KUBECTL) -n $(NS) delete pod "$$POD"

kill-backend-php-pod:
	@POD=$$($(KUBECTL) -n $(NS) get pod -l app=backend-php -o jsonpath='{.items[0].metadata.name}'); \
	echo "Deleting pod $$POD"; \
	$(KUBECTL) -n $(NS) delete pod "$$POD"

kill-backend-nginx-pod:
	@POD=$$($(KUBECTL) -n $(NS) get pod -l app=backend-nginx -o jsonpath='{.items[0].metadata.name}'); \
	echo "Deleting pod $$POD"; \
	$(KUBECTL) -n $(NS) delete pod "$$POD"

kill-mysql-pod:
	@POD=$$($(KUBECTL) -n $(NS) get pod -l app=mysql -o jsonpath='{.items[0].metadata.name}'); \
	echo "Deleting pod $$POD"; \
	$(KUBECTL) -n $(NS) delete pod "$$POD"

describe:
	$(KUBECTL) -n $(NS) describe deployment/frontend
	$(KUBECTL) -n $(NS) describe deployment/backend-php
	$(KUBECTL) -n $(NS) describe deployment/backend-nginx
	$(KUBECTL) -n $(NS) describe statefulset/mysql

describe-resources:
	$(KUBECTL) -n $(NS) get pod -o custom-columns=NAME:.metadata.name,CPU_REQ:.spec.containers[*].resources.requests.cpu,MEM_REQ:.spec.containers[*].resources.requests.memory,CPU_LIMIT:.spec.containers[*].resources.limits.cpu,MEM_LIMIT:.spec.containers[*].resources.limits.memory

top-pods:
	$(KUBECTL) -n $(NS) top pods

exec-frontend:
	@POD=$$($(KUBECTL) -n $(NS) get pod -l app=frontend -o jsonpath='{.items[0].metadata.name}'); \
	$(KUBECTL) -n $(NS) exec -it "$$POD" -- sh

exec-backend-php:
	@POD=$$($(KUBECTL) -n $(NS) get pod -l app=backend-php -o jsonpath='{.items[0].metadata.name}'); \
	$(KUBECTL) -n $(NS) exec -it "$$POD" -- sh

auth-info:
	@echo "Ingress Basic Auth:"
	@echo "  username: budget-admin"
	@echo "  password: budget-demo"
	@echo "  curl: curl -u budget-admin:budget-demo http://budget.local/api/healthz"

rbac-check:
	@echo "budget-viewer should be able to read, but not mutate:"
	$(KUBECTL) auth can-i list pods -n $(NS) --as=system:serviceaccount:$(NS):budget-viewer
	$(KUBECTL) auth can-i get pods/log -n $(NS) --as=system:serviceaccount:$(NS):budget-viewer
	$(KUBECTL) auth can-i delete pods -n $(NS) --as=system:serviceaccount:$(NS):budget-viewer

rbac-root-check:
	@echo "budget-root should be able to administer namespaced resources:"
	$(KUBECTL) auth can-i '*' '*' -n $(NS) --as=system:serviceaccount:$(NS):budget-root
	$(KUBECTL) auth can-i delete pods -n $(NS) --as=system:serviceaccount:$(NS):budget-root
	$(KUBECTL) auth can-i patch deployments -n $(NS) --as=system:serviceaccount:$(NS):budget-root

clean-job:
	$(KUBECTL) -n $(NS) delete job/backend-migrations --ignore-not-found

rerun-migrations: clean-job apply
	$(KUBECTL) -n $(NS) wait --for=condition=complete job/backend-migrations --timeout=300s

helm-lint:
	$(HELM) lint $(CHART_DIR)

helm-template:
	$(HELM) template $(RELEASE) $(CHART_DIR)

helm-install:
	$(HELM) install $(RELEASE) $(CHART_DIR) --namespace $(NS) --create-namespace

helm-upgrade:
	$(HELM) upgrade $(RELEASE) $(CHART_DIR) --namespace $(NS)

helm-status:
	$(HELM) status $(RELEASE) --namespace $(NS)

helm-list:
	$(HELM) list --all-namespaces

helm-uninstall:
	$(HELM) uninstall $(RELEASE) --namespace $(NS)

helm-package:
	$(HELM) package $(CHART_DIR) --destination /tmp

reset:
	$(KUBECTL) delete namespace $(NS)
