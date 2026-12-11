# TYPO3 Backend Portfolio – `job_sync` Extension

[![CI](https://github.com)](https://github.com)

Ein vollständiges TYPO3 v14 Referenzprojekt mit einer eigenen Composer-Extension (`stephanvits/job-sync`), automatisierter Code-Qualitätssicherung (PHPStan Level 8 & PHPUnit) und Zero-Downtime-Deployment via Deployer.

## Live-Demo

- **TYPO3 Backend:** [https://uber.space](https://uber.space)
- **Demo-Login (Redakteur / Reviewer):**
  - **Benutzername:** `demo` *(hier deinen angelegten Demo-User eintragen)*
  - **Passwort:** `Demo2026!` *(hier dein gewähltes Demo-Passwort eintragen)*
- **Erreichbare Module:** *Web / Content → Job Sync* (manueller API-Import & Übersicht) sowie *List / Records* (importierte `Job Offer`-Datensätze).

## Architektur & Backend-Highlights

- **Moderne TYPO3 v14 Basis:** Composer-basiertes Setup mit lokalem Path-Repository (`packages/job_sync`), strikter Typisierung (`declare(strict_types=1)`) und Dependency Injection via `Services.yaml` & PHP-Attributen.
- **API-Integration & Datenhaltung:** `JobImportService` ruft externe Stellendaten über den TYPO3 PSR-18 `RequestFactory`-Client ab, generiert sprechende URLs via `SlugHelper` und synchronisiert Datensätze idempotent über den `ConnectionPool`.
- **CLI & Cronjob / Scheduler:** Symfony Console Command (`vendor/bin/typo3 jobsync:import <pid> --limit=15`), automatisiert via täglichem Cronjob auf dem Live-Server sowie im TYPO3-Scheduler nutzbar.
- **PSR-14 Events & Cache-Invalidierung:** Eigenes `AfterJobsImportedEvent` inklusive `AfterJobsImportedListener` (`#[AsEventListener]`), der gezielt Page-Caches per Cache-Tag (`pageId_<PID>`) invalidiert und Import-Statistiken protokolliert.
- **Custom Backend-Modul:** Eigenes Modul unter *Web / Content → Job Sync* (`ModuleTemplateFactory`) zur Übersicht importierter Datensätze und zum manuellen Anstoßen des Imports per CSRF-geschützter POST-Action.
- **Qualitätssicherung & CI:** Statische Code-Analyse mit **PHPStan (Level 8)** sowie **Unit- und Functional-Tests** über das `typo3/testing-framework` (automatisiert via GitHub Actions).
- **Zero-Downtime-Deployment:** Release-basiertes Deployment mit **Deployer (`deployer/deployer`)** auf Staging (lokaler Ubuntu-Docker-Container) und Production (Uberspace) inklusive automatischem `database:updateschema` und `cache:flush`.

## Lokales Setup (DDEV)

```bash
# 1. Container starten
ddev start

# 2. Dependencies installieren
ddev composer install

# 3. Datenbank-Schema aktualisieren & Cache leeren
ddev typo3 database:updateschema
ddev typo3 cache:flush

# 4. Beispiel-Import ausführen (auf Storage-PID 1)
ddev typo3 jobsync:import 1 --limit=10
```

## Tests & Code-Qualität ausführen

```bash
# PHPStan (Level 8)
ddev exec vendor/bin/phpstan analyse -c packages/job_sync/phpstan.neon

# Unit Tests
ddev exec vendor/bin/phpunit -c vendor/typo3/testing-framework/Resources/Core/Build/UnitTests.xml packages/job_sync/Tests/Unit

# Functional Tests
ddev exec -s web bash -c "typo3DatabaseName=db typo3DatabaseHost=db typo3DatabaseUsername=root typo3DatabasePassword=root vendor/bin/phpunit --display-all-issues -c vendor/typo3/testing-framework/Resources/Core/Build/FunctionalTests.xml packages/job_sync/Tests/Functional"
```

## Deployment

Das Projekt nutzt **Deployer** (`deploy.php`) für atomare Releases (`releases/`, `shared/`, `current`-Symlink):

```bash
# Deployment auf lokalen Staging-Server
ddev exec vendor/bin/dep deploy staging

# Deployment auf Live-Server (Uberspace)
php vendor/bin/dep deploy production
```

