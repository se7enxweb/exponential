---
title: "Exponential Platform Legacy 6"
audience: dxp-developer, developer, hosting
category: dxp-development
order: 8
summary: Exponential Platform Legacy 6 (v6.0.0.0, 20. Dezember 2026) - die vollständige Legacy-Bridge-Distribution auf dem 6.x-Stack - Exponential Platform DXP v3.0 und der Kernel von Exponential 6 über Legacy Bridge 6 in einer Datenbank, Symfony 8 über 7x Synergy 8, Exponential Platform Layouts standardmäßig - und die Linien von Platform Legacy und Legacy Bridge, die vom 18. bis 20. Dezember 2026 erschienen sind.
keywords: Exponential Platform Legacy, Platform Legacy 6, 6.0.0.0, Legacy Bridge 6, se7enxweb/legacy-bridge, site-legacy-bundle, Datenbank-Übersetzer, Exponential Platform DXP v3.0, 1.5.0.0, 7x Synergy 8, Exponential Platform Layouts, 5.0.3.12, 4.6.23.14, 3.3.44.19, 2.5.0.13, ibexa-legacy-bridge
type: help
---
# Exponential Platform Legacy 6

Diese Seite richtet sich an Teams, die eine Website mit Exponential 6 betreiben und die Symfony-Plattform daneben
wollen, auf dem neuesten Stack. Exponential Platform Legacy 6 (`se7enxweb/exponential-platform-legacy` v6.0.0.0, 20.
Dezember 2026) ist das erste Release der Linie 6.0. Die zweite Hälfte der Seite führt die Releases von Platform Legacy
und Legacy Bridge vom 18. bis 20. Dezember 2026 auf.

## Inhalt

1. [Was Platform Legacy 6 ist](#was-platform-legacy-6-ist)
2. [Was neu ist gegenüber der Linie 5.x](#was-neu-ist-gegenüber-der-linie-5x)
3. [Installieren](#installieren)
4. [Wie es getestet wird](#wie-es-getestet-wird)
5. [Jede Linie von Platform Legacy](#jede-linie-von-platform-legacy)
6. [Die Linien von Legacy Bridge](#die-linien-von-legacy-bridge)

## Was Platform Legacy 6 ist

Platform Legacy 6 betreibt [Exponential Platform DXP v3.0](dxp-v3/README.md) (auf Ibexa 6 basierend, über die
6.x-Plattformpakete von se7enxweb, Legacy-Bridge-Linie) und den Kernel von Exponential 6 über Legacy Bridge 6 in einer
Datenbank, mit Symfony 8 aus [7x Synergy](7x-synergy.md) 8 und getestetem PHP 8.4 bis 8.6. Exponential Platform Layouts
ist standardmäßig installiert.

| | |
|---|---|
| Paket | `se7enxweb/exponential-platform-legacy` v6.0.0.0, Linie 6.0 |
| Plattform | Exponential Platform DXP v1.5.0.0 (DXP v3.0 mit Legacy Bridge, [die DXP-Linien](dxp-linien-auf-7x-paketen.md#die-legacy-bridge-linien)), Platform-Core 6.0.0.4 |
| Framework | Symfony 8 über 7x Synergy 8.2 (`se7enxweb/synergy ~8.2.5`) |
| Kernel von Exponential 6 | Legacy Bridge 6.0.1 mit dem Datenbank-Übersetzer 1.0.2, Site Legacy Bundle 6.0.1, RichText Datatype Bundle 6.0, XmlText-Feldtyp 6.0 |
| Seitenbau | Exponential Platform Layouts, eine reguläre Abhängigkeit (die Ibexa-Integration 3.0 und ihre Standardblöcke) |
| Suche | eZ Platform Search 2.0.0 (`se7enxweb/ezplatformsearch`) |
| PHP | 8.4 bis 8.6, getestet |
| Datenbanken | MariaDB oder MySQL, PostgreSQL, SQLite |
| Node.js | 24, für den Frontend-Build |

## Was neu ist gegenüber der Linie 5.x

- Exponential Platform DXP v3.0 und Platform-Core 6.0.0.4 anstelle von Plattform v5; Symfony 8 über 7x Synergy 8.2
  anstelle von Symfony 7.4.
- Legacy Bridge 6.0, das Site Legacy Bundle 6.0, das RichText Datatype Bundle 6.0 und der XmlText-Feldtyp 6.0. Der
  6.x-Plattformkern behält die Sprach-Bitmaske, mit der der Kernel von Exponential 6 arbeitet, sodass beide Kernel
  ohne Umwandlung eine Datenbank teilen.
- Exponential Platform Layouts ist eine reguläre Abhängigkeit, jede Installation hat es, ohne eigenen Schritt.
- Die Website-Werkzeuge auf der Linie 6.x aus ihren se7enxweb-Releases: Site Bundle 6.0, Site API 8.0, Tags 7.0 und
  die Bundles, auf denen sie aufbauen.
- Die Legacy-Erweiterungen, die das Site Legacy Bundle installiert, kommen aus ihren gepflegten se7enxweb-Paketen,
  ein Paket je Erweiterung.
- Nur 7x-Pakete für die Plattform: kein Upstream-Paket `ibexa/*`; die Symfony-Komponenten kommen über 7x Synergy.
- Jede Plattformabhängigkeit ist ein Release: Exponential Platform DXP v1.5.0.0, Legacy Bridge 6.0.1 mit dem
  veröffentlichten Datenbank-Übersetzer 1.0.2, das Site Legacy Bundle 6.0.1 und eZ Platform Search 2.0.0.
- Das Release installiert sich aus einer mitgelieferten `composer.lock`, die die Installations-CI zusammen mit den
  Dateien der Flex-Rezepte auflöst, sodass ein neues Projekt genau den getesteten Paketstand erhält.
- Benutzerbenachrichtigungen des Kernels von Exponential 6 funktionieren sofort: Symfony Notifier gehört zur
  Installation.
- Der Frontend-Build nutzt das TypeScript-Setup von Ibexa 6 (den Exponential-Fork von `@ibexa/ts-config`;
  `composer run-script ibexa-assets` schreibt `tsconfig.ibexa.json`) auf Node.js 24.
- Der GraphQL-Endpunkt steht wie bisher bereit; der GraphiQL-Explorer gehört nicht zur Linie 6.0.

## Installieren

```bash
composer create-project se7enxweb/exponential-platform-legacy:~6.0.0.0 exponential_website
cd exponential_website
# die Datenbank in .env.local setzen: MariaDB / MySQL, PostgreSQL oder SQLite
php bin/console exponential:install exponential-oss
yarn install
composer run-script ibexa-assets
yarn build
yarn ibexa:build
```

`INSTALL.md` im Repository beschreibt jeden Schritt.

## Wie es getestet wird

Die Installations-CI legt das Projekt mit `composer create-project` an und läuft auf PHP 8.4, 8.5 und 8.6 mit MariaDB,
PostgreSQL und SQLite, sowohl frisch aufgelöst als auch aus der mitgelieferten Lock-Datei. Jeder Job installiert die
Datenbank, baut die Assets, prüft Frontend und Anmeldung an der Admin-Oberfläche der Plattform, Frontend und
Admin-Anmeldung von Exponential 6, schreibt Inhalte mit jedem Kernel und liest sie mit dem anderen zurück.

## Jede Linie von Platform Legacy

| Linie | Neuestes Release | Plattform | Framework | Getestet auf |
|---|---|---|---|---|
| 6.0 | v6.0.0.0 | Exponential Platform DXP v1.5.0.0 (DXP v3.0 mit Legacy Bridge) | 7x Synergy 8.2 | PHP 8.4 bis 8.6; MariaDB, PostgreSQL, SQLite |
| 5.0 | v5.0.3.12 | Exponential Platform DXP `^1.4.0.0` (DXP 5.x mit Legacy Bridge) | 7.4 | PHP 8.3 bis 8.6 |
| 4.6 | v4.6.23.14 | Exponential Platform DXP `^1.2.0.0` (DXP 4.6 mit Legacy Bridge) | 7x Synergy 5.4 | PHP 8.0 bis 8.5; SQLite, MariaDB, PostgreSQL |
| 3.3 | v3.3.44.19 | eZ Platform 3.3 | 5.4 | PHP 8.0 bis 8.5 |
| 2.5 | v2.5.0.13 | eZ Platform 2.5 | 3.4 (`se7enxweb/symfony` 3.4.60 und neuer) | PHP 8.1 bis 8.6; SQLite, MariaDB, PostgreSQL |

- **4.6.23.14** verlangt das veröffentlichte Exponential Platform DXP mit Legacy Bridge (`^1.2.0.0`), den
  XmlText-Feldtyp `^4.0.0`, `se7enxweb/ezplatformsearch ^2.0.0` (anstelle von `netgen/ezplatformsearch`) und
  `se7enxweb/jwt ~4.3.1` und bevorzugt stabile Releases; 4.6.23.14 ergänzt `se7enxweb/site-bundle ~3.3.9` und
  `se7enxweb/query-translator`.
- **5.0.3.9 bis 5.0.3.12** bringen Platform-Core 5.1.1 und Legacy Bridge 5.0.15, Exponential Platform Layouts auf PHP
  8.4 und neuer, `symfony/notifier` für Benutzerbenachrichtigungen und halten den Platform-Core auf seiner Hauptlinie,
  wenn er allein aktualisiert wird; 5.0.3.12 baut auf dem veröffentlichten Exponential Platform DXP `^1.4.0.0` (5.x mit
  Legacy Bridge) auf und bevorzugt stabile Releases.
- **3.3.44.16 bis 3.3.44.19** installieren sich mit der Sicherheitssperre von Composer (die Forks von PSR-7-Bridge,
  GraphQL und Twig), laufen durchgehend auf PostgreSQL und ergänzen `symfony/notifier`.
- **2.5.0.13** installiert sich wieder auf MySQL, MariaDB und PostgreSQL, mit den Sicherheitskorrekturen für Symfony
  3.4 und GraphQL.

## Die Linien von Legacy Bridge

| Paket | Linie | Neuestes Release | Was es bringt |
|---|---|---|---|
| `se7enxweb/legacy-bridge` | 6.x | v6.0.1 | die erste Linie für den 6.x-Stack (Symfony 8 oder 7x Synergy 8, PHP 8.4 oder neuer), genutzt von Nexus 6 und Platform Legacy 6; 6.0.1 verlangt den veröffentlichten Datenbank-Übersetzer `^1.0.2` |
| `se7enxweb/legacy-bridge` | 5.x | v5.0.15 | Plattform v5, der Session-Handler für PHP 8.6 und Bildvariationen ohne Einstellungen |
| `se7enxweb/legacy-bridge` | 4.x | v4.0.0.9 | DXP 4.6 mit der Legacy Bridge; 4.0.0.9 macht die Dienste öffentlich, die das Legacy-Such-Plugin `se7enxweb/ezplatformsearch` 2.x braucht, und verlangt den veröffentlichten Kernel `se7enxweb/exponential ^6.0.14` |
| `se7enxweb/legacy-bridge` | 3.x | v3.0.0.40 | eZ Platform 3.3; 3.0.0.40 funktioniert mit einer Session, die über eine Storage Factory konfiguriert ist (der Standard der Rezepte von Symfony 5.4 und 7x Synergy 5.4) |
| `se7enxweb/ibexa-legacy-bridge` | 4.x | v4.0.1 | die Bridge 4.x auf 7x-Paketen: Platform-Core `^4.6.33.1`, die 7x-Pakete für die Datentypen XmlText und RichText |
| `se7enxweb/sevenx_exponential_platform_v5_database_translator` | 1.0 | v1.0.2 | PostgreSQL-IDs aus den Sequenzen der Plattform, `md5()` ohne pgcrypto |
| `se7enxweb/site-legacy-bundle` | 6.0, 5.0, 2.1, 2.0, 1.4 | v6.0.1, v5.0.7, v2.1.4, v2.0.0.7, v1.4.10 | die 7x-Forks der Legacy-Erweiterungen; 6.0.1 verlangt `se7enxweb/ezplatformsearch ^2.0.0`; 2.0.0.7 verlangt expChangeClass und das 7x-Metadata-Bundle |

## Verwandte Seiten

- [Legacy Bridge](../../funktionen/6.0/legacy-bridge.md)
- [Die DXP-Linien auf 7x-Paketen](dxp-linien-auf-7x-paketen.md)
- [Exponential Platform Nexus 6](nexus-6.md)
- [Distributionen](../../DISTRIBUTIONS.md#4-exponential-platform-legacy)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
