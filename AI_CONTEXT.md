# Kontekst wykorzystania AI w projekcie

Ten plik opisuje, w jaki sposob narzedzie AI bylo wykorzystywane podczas pracy nad projektem. AI pelnilo role wsparcia technicznego i organizacyjnego: pomagalo analizowac wymagania, porzadkowac pomysly, wskazywac mozliwe rozwiazania, doprecyzowywac konfiguracje oraz przygotowywac dokumentacje. Decyzje projektowe, zakres funkcjonalny i ostateczna forma projektu byly dobierane pod wymagania zaliczeniowe oraz sposob prezentacji dzialajacej aplikacji.

## Temat projektu

`Aplikacja do zarzadzania budzetem domowym uruchamiana w Kubernetes`

## Zakres wsparcia AI

AI bylo wykorzystywane przede wszystkim jako pomoc przy:

- analizie wymagan projektu,
- uporzadkowaniu architektury aplikacji frontend + backend + baza danych,
- doborze elementow Kubernetes potrzebnych do uruchomienia budget-app,
- konsultacji manifestow Kubernetes i zaleznosci pomiedzy zasobami,
- opisie przeplywu ruchu przez Ingress, Service, backend i baze danych,
- przygotowaniu listy endpointow API oraz sposobu ich testowania,
- porzadkowaniu dokumentacji technicznej,

## Elementy konsultowane z AI

Podczas pracy omawiane byly m.in.:

- podzial aplikacji na frontend, backend i baze danych,
- sposob uruchamiania backendu Symfony w kontenerach PHP-FPM i Nginx,
- runtime config frontendu dla `API_BASE_URL`,
- wykorzystanie MySQL jako bazy danych w Kubernetes,
- zastosowanie `StatefulSet` i `PersistentVolumeClaim` dla bazy,
- uzycie `ConfigMap` dla konfiguracji jawnej,
- uzycie `Secret` dla danych polaczeniowych i sekretow aplikacji,
- zabezpieczenie wejscia przez Ingress Basic Auth,
- przygotowanie RBAC dla kont `budget-viewer` i `budget-root`,
- rozdzielenie ruchu przez `Ingress` na `/api`, `/api-platform` i `/`,
- przygotowanie `Job` do migracji Doctrine,
- dodanie `resources.requests` i `resources.limits`,
- przygotowanie chartu Helm jako alternatywnej formy wdrozenia.

## Rola AI w dokumentacji

AI pomagalo rowniez w opracowaniu dokumentacji, szczegolnie przy:

- opisaniu architektury projektu prostym jezykiem,
- przygotowaniu instrukcji uruchomienia aplikacji,
- opisaniu komend `kubectl`, `make` i `helm`,
- stworzeniu materialow do prezentacji i pytan technicznych.

## Decyzje projektowe

W trakcie pracy przyjeto kilka decyzji upraszczajacych projekt i ulatwiajacych jego prezentacje:

- Aplikacja nie ma rozbudowanego systemu kont uzytkownikow ani JWT; dostep przez Ingress jest zabezpieczony prostym Basic Auth na poziomie infrastruktury.
- Frontend korzysta z runtime config, dzieki czemu adres backendu mozna zmieniac bez przebudowy obrazu.
- Migracje bazy sa uruchamiane jako osobny Kubernetes `Job`, bo jest to zadanie jednorazowe.
- MySQL dziala jako `StatefulSet`, poniewaz przechowuje dane i korzysta z PVC.
- Helm Chart zostal przygotowany jako szablonowana, alternatywna forma wdrozenia.

## Weryfikacja i odpowiedzialnosc

AI bylo traktowane jako narzedzie pomocnicze, a nie jako samodzielny autor projektu. Sugestie byly sprawdzane w kontekscie struktury repozytorium, wymagan projektu i dzialania aplikacji. Ostateczna odpowiedzialnosc za projekt, jego konfiguracje, zrozumienie oraz prezentacje pozostaje po stronie autora projektu.

> Powyższe zostało wygenerowane i aktualizowane na bieżąco przez AI

## AI wykorzystywane w pracy nad projektem
- [OpenAI](https://openai.com/) - Model GPT-5.5 Extra High
- [Claude](https://claude.ai/) - Sonnet 4.6 1M Context

Oba modele były wykorzystywane przez dwóch współtwórców projektu, przez co ciężko by było ugrupować wszystkie konteksty i linki do konwersacji w jeden plik.
