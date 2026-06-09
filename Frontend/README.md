# Budget Frontend

Frontend aplikacji do zarządzania budżetem domowym.

Aplikacja jest napisana w TypeScript bez frameworka i bez zależności runtime. Domyślnie komunikuje się z API pod adresem `http://localhost:8000/api`, a w Kubernetes używa runtime config `API_BASE_URL=/api`.

Frontend pokazuje miesięczne podsumowanie budżetu, formularz transakcji, listę wpisów, limity kategorii oraz informację o aktualnie używanym adresie API.

## Uruchomienie lokalne

```bash
node scripts/dev-server.mjs
```

Adres: `http://localhost:5173`

## Build

```bash
node scripts/build.mjs
```

Wynik budowania trafia do `dist/`.

## Obraz Docker

```bash
docker build -t budget-frontend:latest .
docker run --rm -p 8080:80 -e API_BASE_URL=/api budget-frontend:latest
```

W obrazie Docker adres API nie jest wpisany na stałe do plików aplikacji. Skrypt startowy generuje `config.js` na podstawie zmiennych środowiskowych kontenera.
