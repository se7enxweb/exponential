---
title: "Versionshinweise: die Platform-Releases vom 18. Dezember 2026"
audience: dxp-developer, developer, admin
category: dxp-development
order: 5
summary: Die Releases vom 18. Dezember 2026 - Exponential Platform Nexus 1.3.0.12 mit dem Kernel von Platform 5 und dem Kernel von Exponential 6, Platform-Core v5.1.2, site-bundle v5.1.0, Legacy Bridge v4.0.0.8 und v5.0.15, der Datenbank-Übersetzer 1.0.2, Exponential Platform DXP v0.0.0.5, das DXP-Skeleton v2.0.0.6, Twig v3.11.6 und v3.19.3, die beiden Starter, die folgen - mit dem PHP-Bereich jeder Linie. Außerdem das DXP-Skeleton v2.0.0.7 auf dem umbenannten Branch 5.x, 7x Synergy v3.4.61 und v3.4.60, graphql-php v0.13.13, psr-http-message-bridge v2.3.2, jwt 4.3.1 und reCAPTCHA v1.4.19.
keywords: Versionshinweise, Release Notes, 2026-12-18, Nexus 1.3.0.12, zwei Kernel, exponential-platform-dxp-core 5.1.2, site-bundle 5.1.0, legacy-bridge 4.0.0.8, legacy-bridge 5.0.15, Datenbank-Übersetzer 1.0.2, exponential-platform-dxp 0.0.0.5, dxp-skeleton 2.0.0.6, nexus-starter 1.0.0.2, dxp-starter 1.0.0.1, PHP 8.6, release notes, dual kernel, database translator, dxp-skeleton 2.0.0.7, Branch 5.x, 7x Synergy, se7enxweb/synergy 3.4.61, se7enxweb/symfony 3.4.60, graphql-php 0.13.13, psr-http-message-bridge 2.3.2, jwt 4.3.1, recaptcha 1.4.19
type: help
---
# Versionshinweise: die Platform-Releases vom 18. Dezember 2026

Die heutigen Releases bringen den Kernel von Exponential 6 in **Exponential Platform Nexus 1.3**: Version
**1.3.0.12** betreibt Platform 5 und den Kernel von Exponential 6 in einer Installation, auf einer Datenbank. Die
Pakete, auf denen sie aufbaut, sind mit ihr erschienen.

[Nexus mit zwei Kerneln: hier beginnen](README.md)

## Inhalt

1. [Auf einen Blick](#auf-einen-blick)
2. [Exponential Platform Nexus 1.3.0.12](#exponential-platform-nexus-13012)
3. [Die Pakete, die mit ihm erschienen sind](#die-pakete-die-mit-ihm-erschienen-sind)
4. [PHP-Bereiche je Linie](#php-bereiche-je-linie)
5. [Aktualisieren](#aktualisieren)
6. [Verwandte Seiten](#verwandte-seiten)

## Auf einen Blick

| Paket | Version | Linie | Kurz |
|---|---|---|---|
| `se7enxweb/exponential-platform-nexus` | `1.3.0.12` | `1.3.0.x` | zwei Kernel: Platform 5 plus der Kernel von Exponential 6; abgeglichen mit `netgen/media-site` 1.3 |
| `se7enxweb/exponential-platform-dxp-core` | `v5.1.2` | 5.1 | zusammengeführt mit `ibexa/core` 5.0, Korrekturen für PHP 8.5 und 8.6, Korrekturen für Installationen auf PostgreSQL |
| `se7enxweb/site-bundle` | `v5.1.0` | 5.1.x (neu) | zusammengeführt mit `netgen/site-bundle` 4.0.2 |
| `se7enxweb/legacy-bridge` | `v5.0.15` | 5.x | die Legacy Bridge, die Nexus 1.3.0.12 voraussetzt (`^5.0.15`) |
| `se7enxweb/legacy-bridge` | `v4.0.0.8` | 4.x | für DXP 4.6 mit der Legacy Bridge: der Session-Handler für PHP 8.6 und Bildvariationen |
| `se7enxweb/sevenx_exponential_platform_v5_database_translator` | `v1.0.2` | 1.0 | PostgreSQL: IDs aus den Sequenzen der Plattform, `md5()` ohne pgcrypto |
| `se7enxweb/exponential-platform-dxp` | `v0.0.0.5` | v5 | neu abgeglichen mit `ibexa/oss` 5.0 |
| `se7enxweb/exponential-platform-dxp-skeleton` | `v2.0.0.6` | v5 | das Projekt-Skeleton der DXP |
| `se7enxweb/exponential-platform-dxp-skeleton` | `v2.0.0.7` | v5 | installiert aus dem umbenannten Branch `5.x` des Metapakets ([Skeleton v2.0.0.7 und der Branch 5.x](../skeleton-v2-0-0-7-und-der-branch-5x.md)) |
| `se7enxweb/exponential-platform-nexus-starter` | `1.0.0.2` (folgt) | v5 | der Nexus-v5-Starter, nur Platform 5; folgt, sobald sein Build fertig ist |
| `se7enxweb/exponential-platform-dxp-starter` | `1.0.0.1` (folgt) | v5 | der DXP-Starter; folgt, sobald sein Build fertig ist |
| `se7enxweb/twig` | `v3.11.6`, `v3.19.3` | 3.x | Korrekturen für PHP 8.5 und 8.6 |
| `se7enxweb/synergy` (7x Synergy) | `v3.4.61` | 3.4 | das erste Release als `se7enxweb/synergy`, vorher `se7enxweb/symfony` ([7x Synergy](../7x-synergy.md)) |
| `se7enxweb/symfony` | `v3.4.60` | 3.4 | 35 CVE-Korrekturen aus dem aktuellen Symfony zurückportiert, getestet mit PHP 8.0 bis 8.4 |
| `se7enxweb/graphql-php` | `v0.13.13` | 0.13 | Korrekturen gegen Denial of Service für die 16 Advisories von `webonyx/graphql-php` vom 2. bis 17. Dezember 2026 |
| `se7enxweb/psr-http-message-bridge` | `v2.3.2` | 2.3 | behebt CVE-2026-149647 und CVE-2026-149648, für Projekte auf Symfony 5.4 |
| `se7enxweb/jwt` | `4.3.1` | 4.x | die Sicherheitskorrekturen von `lcobucci/jwt` 5.6.1 und 5.6.2, für PHP 7.4 bis 8.5 |
| `se7enxweb/recaptcha` | `v1.4.19` | 1.4 | das reCAPTCHA-Skript lädt immer über https |

## Exponential Platform Nexus 1.3.0.12

- **Zwei Kernel.** Das Projekt setzt `se7enxweb/legacy-bridge ^5.0.15` und den Datenbank-Übersetzer 1.0.2 voraus und
  liefert den Kernel von Exponential 6 in `ezpublish_legacy/` mit.
- **Siteaccesses.** `legacy_site` (das Frontend von Exponential 6) und `legacy_admin` (seine Administration) kommen
  zu den Siteaccesses der Plattform hinzu, in der Gruppe `legacy_group` mit den Sprachen `eng-GB` und `ger-DE`
  ([Siteaccesses und Legacy-Einstellungen](siteaccesses-und-legacy-einstellungen.md)).
- **Eine Datenbank.** Der [Datenbank-Übersetzer](der-datenbank-uebersetzer.md) lässt den Kernel von Exponential 6
  mit den `ibexa_*`-Tabellen der Plattform arbeiten. MySQL und MariaDB, PostgreSQL und SQLite.
- **Installation.** `composer create-project se7enxweb/exponential-platform-nexus:1.3.0.12 nexus`, dann
  `php bin/console exponential:install exponential-media`. Die Projektskripte installieren die Legacy-Links, die
  Legacy-Assets und die Autoloads ([Nexus mit beiden Kerneln installieren](nexus-mit-beiden-kerneln-installieren.md)).
- **Mediensite.** Abgeglichen mit `netgen/media-site` 1.3; setzt `se7enxweb/site-bundle` 5.1.x voraus.
- **In der CI belegt.** PHP 8.4, 8.5 und 8.6 auf MariaDB 10.11, PostgreSQL 16 und SQLite: die Startseite,
  `/adminui/login`, `/legacy_site/`, die Anmeldung von `/legacy_admin` und Inhalte, die jeder Kernel schreibt und der
  andere liest. 9 von 9 Jobs grün.

## Die Pakete, die mit ihm erschienen sind

**Platform-Core v5.1.2** (`se7enxweb/exponential-platform-dxp-core`, Repository `se7enxweb/core`): zusammengeführt
mit `ibexa/core` 5.0, mit Korrekturen für PHP 8.5 und 8.6 und für Installationen auf PostgreSQL.

**site-bundle v5.1.0**: eine neue Linie, zusammengeführt mit `netgen/site-bundle` 4.0.2, für PHP 8.4 und neuer. Die
Linie **5.0.x** wird auf PHP 8.3 für Exponential Platform Legacy 5 fortgeführt.

**Legacy Bridge v4.0.0.8** (die Linie 4.x, für DXP 4.6 mit der Legacy Bridge): ein Session-Handler für PHP 8.6 und
Bildvariationen. Die Linie 5.x steht bei **v5.0.15**.

**Datenbank-Übersetzer 1.0.2**: Der Kernel von Exponential 6 nimmt neue Zeilen-IDs auf PostgreSQL aus der Sequenz
der Plattform-Tabelle (`pg_get_serial_sequence()`) und verwendet das eigene `md5()` von PostgreSQL, sodass die Suche
nach URL-Aliasen kein pgcrypto braucht. Neu: `QueryTranslatorSQLRewriter::platformTableName()`. MySQL, MariaDB und
SQLite sind unverändert ([Hinweise zu PostgreSQL](hinweise-zu-postgresql.md)).

**Exponential Platform DXP v0.0.0.5**: neu abgeglichen mit `ibexa/oss` 5.0; ihre 4.6-Linien sind auf PHP 8.0 bis
8.6 getestet. **DXP-Skeleton v2.0.0.6** erscheint mit ihnen. **Nexus-Starter 1.0.0.2** und **DXP-Starter 1.0.0.1** sind
kommende Releases: Sie folgen, sobald ihre Builds fertig sind.

**Twig v3.11.6 und v3.19.3** (`se7enxweb/twig`): Korrekturen für PHP 8.5 und 8.6.

**DXP-Skeleton v2.0.0.7** installiert aus dem umbenannten Branch `5.x`: Der Entwicklungs-Branch des Metapakets und
des Skeletons heißt `5.x` (vorher `master`; die alten Adressen leiten weiter), und das Metapaket hat außerdem die
Upstream-Branches `5.0` und `6.0`. Legen Sie neue Projekte mit v2.0.0.7 an; ein bestehendes Projekt ändert
`dev-master` in `5.x-dev` ([Skeleton v2.0.0.7 und der Branch 5.x](../skeleton-v2-0-0-7-und-der-branch-5x.md)). Die
Linie 6.x (DXP v3.0 auf Symfony 8, PHP 8.4 bis 8.6) ist in Arbeit.

**7x Synergy v3.4.61** (`se7enxweb/synergy`): 7x Synergy ist das PHP-Framework, das 7x pflegt, um die Tradition der
Exzellenz fortzuführen. Es ist der als `se7enxweb/symfony` veröffentlichte Fork, jetzt unter eigenem Namen; ein
direkter Ersatz mit denselben `Symfony\`-Namensräumen, der `symfony/symfony` und `se7enxweb/symfony` ersetzt.
**v3.4.60** vom selben Tag portiert 35 CVE-Korrekturen in die Linie 3.4 zurück; v3.4.61 enthält sie unter dem neuen
Namen ([7x Synergy](../7x-synergy.md)).

**Sicherheitsreleases der Komponenten-Forks**: `se7enxweb/graphql-php` v0.13.13,
`se7enxweb/psr-http-message-bridge` v2.3.2, `se7enxweb/jwt` 4.3.1 und die reCAPTCHA-Erweiterung v1.4.19.

## PHP-Bereiche je Linie

| Linie | PHP |
|---|---|
| Nexus `1.3.0.x` (1.3.0.12, zwei Kernel) | 8.4 bis 8.6 |
| Nexus-v5-Starter | 8.4 oder neuer |
| Platform-Core 5.1 (v5.1.2) | 8.3 bis 8.6 |
| Exponential Platform DXP v5 (v0.0.0.5), DXP-Skeleton (v2.0.0.7), der DXP-Starter | 8.3 oder neuer |
| 4.6-Linien von Exponential Platform DXP | getestet auf 8.0 bis 8.6 |
| site-bundle 5.1.x | 8.4 oder neuer (`^8.4`) |
| site-bundle 5.0.x (Platform Legacy 5) | 8.3 |

Die vollständige Tabelle der Familie steht unter [Versionen von PHP, Symfony und Node.js](../versionen-von-php-symfony-und-node.md).

## Aktualisieren

- Von Nexus 1.3.0.11: [Nexus 1.3.0.11 auf 1.3.0.12 aktualisieren](nexus-1-3-0-11-auf-1-3-0-12-aktualisieren.md).
- Von einer Exponential-6-Site: [Exponential 6 und Exponential Platform Nexus](../../../installation/migration/exponential-platform-nexus.md).

## Verwandte Seiten

- [Nexus mit zwei Kerneln: hier beginnen](README.md)
- [Distributionen von Exponential](../../../DISTRIBUTIONS.md)
- [Die Linie Exponential Platform](../../oekosystem/produkte/die-platform-linie.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
