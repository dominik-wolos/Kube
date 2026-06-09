## Frontend Makefile — quick rebuild helpers

# Image/tag used when building the frontend Docker image
IMAGE ?= budget-frontend:latest

# K8s settings for rollout restart
NAMESPACE ?= budget-app
DEPLOYMENT ?= frontend

.PHONY: help dist clean docker-build docker-build-nocache k8s-restart rebuild-k8s

help:
	@echo "Frontend Makefile targets:"
	@echo "  make dist                 - Build static assets into dist/ using Node (local build)"
	@echo "  make clean                - Remove dist/"
	@echo "  make docker-build         - Build Docker image ($(IMAGE))"
	@echo "  make docker-build-nocache - Build Docker image without cache"
	@echo "  make k8s-restart          - Restart frontend deployment in Kubernetes ($(NAMESPACE))"
	@echo "  make rebuild-k8s          - Build image, then restart deployment"
	@echo "\nTips: If using minikube, run: eval $$(minikube docker-env) before docker-build."

# Local build (no Docker)
dist:
	node scripts/build.mjs

clean:
	rm -rf dist

# Docker image builds
docker-build:
	docker build -t $(IMAGE) .

docker-build-nocache:
	docker build --no-cache -t $(IMAGE) .

# Kubernetes helpers
k8s-restart:
	kubectl -n $(NAMESPACE) rollout restart deployment/$(DEPLOYMENT)

rebuild-k8s: docker-build k8s-restart
	@echo "Rebuilt $(IMAGE) and restarted deployment $(DEPLOYMENT) in namespace $(NAMESPACE)."
