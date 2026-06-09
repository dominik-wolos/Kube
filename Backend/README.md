# Budget Backend

Backend aplikacji do zarządzania budżetem domowym.

Technologie:

- PHP 8.3
- Symfony 7.2
- Doctrine ORM
- Doctrine Migrations
- MySQL 8.0

## Architektura

Backend jest prostą aplikacją Symfony rozdzieloną na kilka warstw. Nie jest to ciężka architektura enterprise, tylko czytelny podział odpowiedzialności, który ułatwia wyjaśnienie projektu:

- `src/Entity` - encje Doctrine: `BudgetEntry` i `Category`.
- `src/Application/Budget` - pomocnicze klasy aplikacyjne do walidacji, dekodowania JSON, obsługi kategorii, zakresu miesiąca i wypełniania encji.
- `src/Domain/Budget` - interfejs repozytorium wpisów budżetu.
- `src/Infrastructure/Budget` - implementacja repozytorium na Doctrine ORM.
- `src/Core/Controller` - kontroler HTTP wystawiający API aplikacji.
- `src/Core/EventSubscriber` - obsługa błędów API w formacie JSON.

W `config/services.yaml` zbindowano interfejs domenowy do implementacji infrastrukturalnej:

```
App\Domain\Budget\BudgetEntryRepositoryInterface: '@App\Infrastructure\Budget\DoctrineBudgetEntryRepository'
```

To pozwala łatwo wymienić implementację repozytorium (np. na in‑memory w testach).

## Endpointy

- `GET /api/healthz`
- `GET /api/readyz`
- `GET /api/categories`
- `GET /api/transactions?month=YYYY-MM`
- `POST /api/transactions`
- `PUT /api/transactions/{id}`
- `DELETE /api/transactions/{id}`
- `GET /api/summary?month=YYYY-MM`

Wszystkie endpointy zwracają odpowiedzi JSON. W przypadku niedostępnej bazy danych API nie zwraca 500, lecz `503 Service Unavailable` z czytelnym komunikatem.

## Migracje i dane

Migracje tworzą tabele dla transakcji i kategorii oraz dodają dane demonstracyjne, dzięki którym aplikacja ma sensowny stan od razu po uruchomieniu.

W Kubernetes migracje uruchamia Job `backend-migrations`.

Lokalnie, po zainstalowaniu zależności PHP:

```bash
bin/console doctrine:migrations:migrate --no-interaction
```

## Obrazy Docker dla minikube

```bash
docker build -t budget-backend-php:latest --target app_php_prod .
docker build -t budget-backend-nginx:latest --target app_nginx .
```

## Frontend i CORS

Backend ma włączony CORS dla pochodzeń lokalnych (`localhost`, `127.0.0.1`, `budget.local`). W Kubernetes frontend korzysta ze ścieżki `/api`, więc użytkownik widzi jedną aplikację pod jednym hostem, a Ingress przekierowuje ruch do właściwego service.

Przykładowe wywołanie z przeglądarki (fetch):

```js
fetch('http://localhost:8000/api/transactions?month=2026-05', {
  method: 'GET',
  headers: { 'Content-Type': 'application/json' },
  credentials: 'omit'
}).then(r => r.json()).then(console.log);
```

Endpointy zdrowotne na potrzeby readiness/liveness:

- `GET /api/healthz` — zawsze 200 z prostą odpowiedzią.
- `GET /api/readyz` — 200, jeśli baza jest dostępna; w przeciwnym razie 503 z informacją.
