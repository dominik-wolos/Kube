# Budget App Kubernetes Infrastructure

Projekt zawiera kompletną infrastrukturę Kubernetes dla aplikacji `budget-app`, składającej się z backendu Symfony, frontendu TypeScript/Nginx oraz bazy MySQL. Głównym celem projektu jest postawienie, sprawdzenie i omówienie infrastruktury wokół gotowej aplikacji backend + frontend.

## Zakres

- kontenery Docker dla frontendu i backendu,
- manifesty Kubernetes zarządzane przez Kustomize,
- Helm Chart jako alternatywny sposób wdrożenia,
- MySQL jako `StatefulSet` z trwałym wolumenem,
- migracje Doctrine jako Kubernetes `Job`,
- Ingress z Basic Auth,
- RBAC dla kont `budget-viewer` i `budget-root`,
- Makefile jako główny interfejs operacyjny.

## Wymagania

Wymagane narzędzia:

- Docker,
- minikube,
- kubectl,
- Helm,
- make,
- curl.

Sprawdzenie:

```bash
docker --version
minikube version
kubectl version --client
helm version
make --version
```

## Struktura

- `Backend/` - aplikacja Symfony uruchamiana jako PHP-FPM oraz backend Nginx.
- `Frontend/` - aplikacja TypeScript serwowana przez Nginx.
- `k8s/` - manifesty Kubernetes używane przez Kustomize.
- `helm/budget-app/` - Helm Chart dla tych samych zasobów.
- `scripts/curl-smoke.sh` - test API wykonywany przez curl.
- `Makefile` - komendy do budowania, wdrażania i sprawdzania infrastruktury.

## Szybkie Uruchomienie

Najprostszy wariant uruchamia minikube, włącza Ingress, buduje obrazy Docker w środowisku minikube, aplikuje manifesty Kustomize i czeka na gotowość aplikacji:

```bash
make up-default
```

Wariant Helm wykonuje ten sam proces, ale instaluje zasoby przez Helm Chart:

```bash
make up-helm
```

Jeżeli namespace zawiera zasoby utworzone wcześniej przez Kustomize, uruchom Helm na czysto:

```bash
RESET=1 make up-helm
```

Pełny reset przed wariantem domyślnym:

```bash
RESET=1 make up-default
```

Po zakończeniu skrypt wypisze komendę do dodania `budget.local` do `/etc/hosts` oraz komendy testowe.

## Ręczne Uruchomienie Krok Po Kroku

1. Uruchom minikube:

```bash
make minikube-start
```

2. Włącz Ingress Controller:

```bash
make minikube-ingress
```

3. Zbuduj obrazy aplikacji w Dockerze minikube:

```bash
make build-images
```

4. Zastosuj manifesty Kubernetes:

```bash
make apply
```

5. Poczekaj na bazę, migracje i deploymenty:

```bash
make wait
```

6. Dodaj lokalny host dla Ingress:

```bash
echo "$(minikube ip) budget.local" | sudo tee -a /etc/hosts
```

7. Sprawdź aplikację:

```bash
curl -u budget-admin:budget-demo http://budget.local/api/healthz
make smoke-k8s
```

Adres aplikacji:

```text
http://budget.local
```

Dane Basic Auth:

```text
login: budget-admin
hasło: budget-demo
```

## Wariant Przez Port Forward

Jeżeli Ingress nie działa na stanowisku, można sprawdzić aplikację przez `port-forward`:

```bash
make port-forward
```

W drugim terminalu:

```bash
make smoke-port-forward
```

Adres lokalny:

```text
http://127.0.0.1:18081
```

## Walidacja

Render manifestów Kustomize i Helm:

```bash
make validate
```

Osobne sprawdzenie Helm Charta:

```bash
make helm-lint
make helm-template
```

Dry-run Kustomize:

```bash
kubectl apply --dry-run=client --validate=false -k ./k8s
```

Dry-run Helm:

```bash
helm template budget-app ./helm/budget-app > /tmp/budget-app-helm.yaml
kubectl apply --dry-run=client --validate=false -f /tmp/budget-app-helm.yaml
```

## Helm

Instalacja albo aktualizacja przez Helm:

```bash
helm upgrade --install budget-app ./helm/budget-app --namespace budget-app --create-namespace
```

Render bez instalacji:

```bash
helm template budget-app ./helm/budget-app
```

Przykładowa zmiana parametru bez edycji plików:

```bash
helm template budget-app ./helm/budget-app --set replicas.frontend=2
```

Jeżeli zasoby były wcześniej utworzone przez Kustomize, najczyściej usunąć namespace i dopiero wtedy instalować przez Helm:

```bash
make reset
helm upgrade --install budget-app ./helm/budget-app --namespace budget-app --create-namespace
```

## Operacje

Status środowiska:

```bash
make status
make pods
make services
```

Logi:

```bash
make logs-frontend
make logs-backend-nginx
make logs-backend-php
make logs-mysql
```

Skalowanie:

```bash
make scale-frontend REPLICAS=2
make scale-backend-nginx REPLICAS=2
make scale-backend-php REPLICAS=2
make scale-down
```

Restart deploymentów:

```bash
make restart
make rollout
```

Ponowne uruchomienie migracji:

```bash
make rerun-migrations
```

Symulacja samonaprawiania:

```bash
make kill-frontend-pod
make pods
```

## Bezpieczeństwo Infrastruktury

Ingress jest zabezpieczony przez Basic Auth obsługiwany przez NGINX Ingress Controller.

Sprawdzenie danych:

```bash
make auth-info
```

Test z poprawnymi danymi:

```bash
curl -u budget-admin:budget-demo http://budget.local/api/healthz
```

Test bez danych powinien zwrócić `401 Unauthorized`:

```bash
curl -i http://budget.local/api/healthz
```

RBAC:

```bash
make rbac-check
make rbac-root-check
```

`budget-viewer` ma uprawnienia tylko do odczytu zasobów aplikacji. `budget-root` ma pełne uprawnienia administracyjne w namespace `budget-app`.

## Reset

Usunięcie środowiska:

```bash
make reset
```

Po resecie można ponownie wykonać:

```bash
make apply
make wait
```

## Minimalny Scenariusz Testowy

```bash
make validate
make up-default
make status
curl -u budget-admin:budget-demo http://budget.local/api/healthz
make smoke-k8s
make rbac-check
make helm-template
```
