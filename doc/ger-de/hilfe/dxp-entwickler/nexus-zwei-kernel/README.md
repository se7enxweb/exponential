---
title: "Nexus mit zwei Kerneln: hier beginnen"
audience: dxp-developer, developer
category: dxp-development
order: 0
summary: Exponential Platform Nexus 1.3.0.12 betreibt zwei Kernel in einer Installation - Platform 5 und den Kernel von Exponential 6 - über Legacy Bridge 5 und den v5-Datenbank-Übersetzer, auf einer gemeinsamen Datenbank. Was das bedeutet, was Sie bekommen und wo Sie weiterlesen.
keywords: Nexus, Exponential Platform Nexus, 1.3.0.12, zwei Kernel, Exponential 6, Platform 5, Legacy Bridge, Legacy Bridge 5, Datenbank-Übersetzer, legacy_site, legacy_admin, ezpublish_legacy, gemeinsame Datenbank, dual kernel, two kernels, database translator, shared database
type: help
---
# Nexus mit zwei Kerneln: hier beginnen

**Exponential Platform Nexus 1.3.0.12** (`se7enxweb/exponential-platform-nexus`, Branch `1.3.0.x`) ist eine
Distribution mit zwei Kerneln. Eine Installation betreibt den **Kernel von Platform 5** (Symfony 7.4, die Admin UI,
Exponential Platform Layouts 2, die Site-Bundles, Tags und die Site API) und den **Kernel von Exponential 6**
(`ezpublish_legacy`, das Legacy-Frontend und die Legacy-Administration) nebeneinander. Beide Kernel lesen und
schreiben **eine Datenbank**.

Zwei Pakete verbinden sie:

- **Legacy Bridge 5** (`se7enxweb/legacy-bridge ^5.0.15`) betreibt den Kernel von Exponential 6 innerhalb der
  Symfony-Anwendung und bedient seine Siteaccesses.
- **Der v5-Datenbank-Übersetzer** (`se7enxweb/sevenx_exponential_platform_v5_database_translator` 1.0.2) lässt den
  Kernel von Exponential 6 mit den `ibexa_*`-Tabellen der Plattform arbeiten: Er schreibt das SQL des Kernels für die
  `ez*`-Tabellen beim Senden um und bildet die Ergebniszeilen beim Empfang zurück ab.

## Inhalt

1. [Was Sie bekommen](#was-sie-bekommen)
2. [Für wen es ist](#für-wen-es-ist)
3. [In der CI belegt](#in-der-ci-belegt)
4. [Die Seiten dieses Abschnitts](#die-seiten-dieses-abschnitts)
5. [Verwandte Seiten](#verwandte-seiten)

## Was Sie bekommen

| Teil | In Nexus 1.3.0.12 |
|---|---|
| Kernel der Plattform | Platform 5 (`se7enxweb/exponential-platform-dxp`), Symfony 7.4 |
| Kernel von Exponential 6 | `ezpublish_legacy/`, bedient über Legacy Bridge 5 |
| Website | die Mediensite, abgeglichen mit `netgen/media-site` 1.3, mit Exponential Platform Layouts 2 |
| Siteaccesses der Plattform | die Demo-Frontends und `adminui` (die Admin UI unter `/adminui/`) |
| Siteaccesses von Exponential 6 | `legacy_site` (Frontend, `/legacy_site/`) und `legacy_admin` (Administration, `/legacy_admin/`), in der Gruppe `legacy_group`, Sprachen `eng-GB` und `ger-DE` |
| Datenbank | eine Datenbank für beide Kernel: MySQL oder MariaDB, PostgreSQL oder SQLite |
| PHP | 8.4 bis 8.6 |

Was ein Kernel schreibt, liest der andere: Ein in `/legacy_admin/` veröffentlichtes Objekt erscheint im Frontend der
Plattform, und ein in der Admin UI angelegtes Objekt öffnet sich in der Legacy-Administration.

## Für wen es ist

- **Teams mit einer Exponential-6-Site**, die die Symfony-Plattform, Exponential Platform Layouts und die Admin UI daneben
  haben möchten, auf aktuellem PHP, ohne den Legacy-Kernel zurückzulassen.
- **Neue Projekte**, die die Nexus-Demo-Site und zugleich die Module, Templates und Extensions des Kernels von
  Exponential 6 möchten.

Wenn Sie eine Site auf Platform 5 ohne den Kernel von Exponential 6 möchten, ist der Nexus-v5-Starter
(`se7enxweb/exponential-platform-nexus-starter`) dieses Projekt; siehe
[DXP, Legacy, Nexus oder Exponential 6 wählen](../dxp-legacy-nexus-oder-exponential-6-waehlen.md).

## In der CI belegt

Der Workflow `dual-kernel` des Projekts installiert die Demo von Grund auf in jeder Kombination aus **PHP 8.4, 8.5
und 8.6** mit **MariaDB 10.11, PostgreSQL 16 und SQLite**, baut die Assets und prüft:

- die Startseite der Plattform mit Exponential Platform Layouts;
- die Anmeldung der Admin UI unter `/adminui/login`;
- das Frontend von Exponential 6 unter `/legacy_site/` und die Anmeldung von `/legacy_admin/`;
- Inhalte, die jeder Kernel schreibt und der andere liest.

Alle 9 von 9 Jobs sind für 1.3.0.12 grün.

## Die Seiten dieses Abschnitts

| Seite | Was sie beantwortet |
|---|---|
| [Nexus mit beiden Kerneln installieren](nexus-mit-beiden-kerneln-installieren.md) | `composer create-project`, der Installationsbefehl, was die Projektskripte tun, die ersten Prüfungen |
| [Siteaccesses und Legacy-Einstellungen](siteaccesses-und-legacy-einstellungen.md) | `legacy_site`, `legacy_admin`, `legacy_group`, die Sprachen, wo die INI-Einstellungen liegen und wie sie eingespeist werden |
| [Der Datenbank-Übersetzer](der-datenbank-uebersetzer.md) | wie der Kernel von Exponential 6 mit den `ibexa_*`-Tabellen arbeitet, was er umschreibt und was zu beachten ist |
| [Hinweise zu PostgreSQL](hinweise-zu-postgresql.md) | IDs aus den Sequenzen der Plattform, `md5()` ohne pgcrypto und Prüfungen für eine PostgreSQL-Installation |
| [Versionshinweise: die Releases vom 18. Dezember 2026](versionshinweise-2026-12-18.md) | Nexus 1.3.0.12 und die Pakete, die mit ihm erschienen sind |
| [Nexus 1.3.0.11 auf 1.3.0.12 aktualisieren](nexus-1-3-0-11-auf-1-3-0-12-aktualisieren.md) | die Schritte vom vorigen Release zum Release mit zwei Kerneln |

## Verwandte Seiten

- [DXP, Legacy, Nexus oder Exponential 6 wählen](../dxp-legacy-nexus-oder-exponential-6-waehlen.md)
- [Versionen von PHP, Symfony und Node.js](../versionen-von-php-symfony-und-node.md)
- [Exponential Platform Nexus: eine fertige Website in Minuten](../../../funktionen/6.0/plattform-nexus-starter.md)
- [Legacy Bridge](../../../funktionen/6.0/legacy-bridge.md)
- [Exponential 6 und Exponential Platform Nexus](../../../installation/migration/exponential-platform-nexus.md)
- [Distributionen von Exponential](../../../DISTRIBUTIONS.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
