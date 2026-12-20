---
title: "Die Linien von Exponential Platform DXP auf 7x-Paketen"
audience: dxp-developer, developer, hosting
category: dxp-development
order: 6
summary: Jede Linie des Metapakets se7enxweb/exponential-platform-dxp, wie sie am 19. und 20. Dezember 2026 erschienen ist - 2.5, 3.3, 4.6, 5.x und v3.0 auf 7x-Paketen und 7x Synergy sowie die Legacy-Bridge-Linien 4.6.x-LB und 6.x-LB - mit der zu verlangenden Version, dem Framework, PHP, dem Skeleton und dem Plattformkern jeder Linie.
keywords: Exponential Platform DXP, se7enxweb/exponential-platform-dxp, Metapaket, 7x-Pakete, 7x Synergy, 2.5.32.2, 3.3.44.2, 4.6.33.1, 0.0.0.8, 6.0.0.2, 1.2.0.0, 1.5.0.0, Legacy Bridge, 4.6.x-LB, 6.x-LB, Skeleton, exponential-platform-dxp-core
type: help
---
# Die Linien von Exponential Platform DXP auf 7x-Paketen

Diese Seite richtet sich an Entwickler und Hoster, die ein Projekt mit Exponential Platform DXP wählen oder
aktualisieren. Am 19. und 20. Dezember 2026 ist jede Linie des Metapakets `se7enxweb/exponential-platform-dxp` auf
7x-Paketen erschienen: den 7x-Forks der Plattformpakete anstelle der Pakete `ibexa/*` und `ezsystems/*` und
[7x Synergy](7x-synergy.md) anstelle der einzelnen Pakete `symfony/*`. Ein Projekt verlangt ein Paket, das Metapaket,
in der Version seiner Linie.

## Inhalt

1. [Die Linien im Überblick](#die-linien-im-überblick)
2. [DXP v3.0 (6.0)](#dxp-v30-60)
3. [DXP 5.x](#dxp-5x)
4. [DXP 4.6](#dxp-46)
5. [DXP 3.3](#dxp-33)
6. [DXP 2.5](#dxp-25)
7. [Die Legacy-Bridge-Linien](#die-legacy-bridge-linien)
8. [Ein Projekt prüfen](#ein-projekt-prüfen)

## Die Linien im Überblick

| Linie | Branch | Release | Verlangen | Framework | PHP | Projekt-Skeleton |
|---|---|---|---|---|---|---|
| DXP v3.0 (Platform 6) | `6.0` | v6.0.0.2 | `~6.0.0.2` | 7x Synergy `~8.2.4` | 8.4 bis 8.7 (getestet bis 8.6) | `se7enxweb/exponential-platform-dxp-skeleton` v3.0.0.1 (`^3.0`) |
| DXP 5.x (Platform 5) | `5.x` | v0.0.0.8 | `5.x-dev` (wie das Skeleton) oder `~0.0.0.8` | 7x Synergy 7.4 | 8.3 bis 8.7 | `se7enxweb/exponential-platform-dxp-skeleton` v2.0.0.10 |
| DXP 4.6 (Platform v4 OSS) | `4.6` | v4.6.33.1 | `~4.6.33.1` | 7x Synergy `~5.4.61` | 7.4 bis 8.7 (getestet 7.4 bis 8.6) | `se7enxweb/exponential-platform-v4x-dxp-skeleton` v1.0.0.6 |
| DXP 3.3 | `3.3` | v3.3.44.2 | `~3.3.44.2` | 7x Synergy 5.4 | wie es die 3.3-Pakete verlangen | `se7enxweb/oss` 3.3 (v3.3.0.8) ist die Referenzkopie |
| DXP 2.5 | `2.5` | v2.5.32.2 | `~2.5.32.2` | 7x Synergy `~3.4.62`, `se7enxweb/twig ^2.16.6` | 7.4 bis 8.5, ohne ignorierte Plattformanforderung | das Metapaket verlangen |
| DXP 5.x mit Legacy Bridge | `5.x-LB` | v1.4.0.0 | `^1.4.0.0` | 7x Synergy 7.4.29 | wie DXP 5.x | die Grundlage von Exponential Platform Legacy 5.0.3.12 |
| DXP 4.6 mit Legacy Bridge | `4.6.x-LB` (installiert als `1.2.x-dev`) | v1.2.0.0 | `~1.2.0.0` | 7x Synergy `~5.4.61` | 7.4 bis 8.7 | die Grundlage von Exponential Platform Legacy 4.6 |
| DXP v3.0 mit Legacy Bridge | `6.x-LB` (installiert als `1.5.x-dev`) | v1.5.0.0 | `~1.5.0.0` | 7x Synergy 8.2 | 8.4 bis 8.7 | die Grundlage von Exponential Platform Legacy 6 |

Der Plattformkern `se7enxweb/exponential-platform-dxp-core` hat eine Linie je Plattformgeneration: 6.0.0.4 (DXP v3.0,
Symfony 8 über 7x Synergy), 5.1.4 (DXP 5.x, zusammengeführt mit ibexa/core 5.0, PHP 8.3 bis 8.6) und 4.6.33.1 (DXP 4.6).

## DXP v3.0 (6.0)

Die neueste Linie: Platform 6 aus den Quellen von Ibexa Open Source 6.0, auf Symfony 8 über 7x Synergy 8.2
([DXP v3.0: hier beginnen](dxp-v3/README.md)). Release v6.0.0.2 verlangt `se7enxweb/synergy` `~8.2.4` und führt die
Pakete `symfony/*`, die Synergy ersetzt, nicht mehr auf; `symfony/flex`, `symfony/monolog-bundle`,
`symfony/serializer-pack` und `symfony/webpack-encore-bundle` bleiben, weil sie nicht zu Synergy gehören. PHP ist
`^8.4 || ^8.5 || ^8.6 || ^8.7` (8.4.1 oder neuer). Die Browsertests installieren ein Projekt auf SQLite mit PHP 8.4,
8.5 und 8.6 sowie auf MySQL 8.4 und PostgreSQL 17 mit PHP 8.4 und 8.6.

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:^3.0 my-project
```

Der lauffertige Starter dieser Linie ist `exponential-platform-dxp-starter` 2.0.0.0.

## DXP 5.x

Platform 5 auf dem Branch `5.x` (bis zum 18. Dezember 2026 `master` genannt,
[Skeleton v2.0.0.7 und der Branch 5.x](skeleton-v2-0-0-7-und-der-branch-5x.md)). Seit v0.0.0.8 verlangt das Metapaket
nur 7x-Pakete: Kein Paket `ibexa/*` und kein Netgen-Paket, für das es einen 7x-Fork gibt, wird mit ihm installiert.
v0.0.0.7 hat 7x Synergy 7.4 an die Stelle der Pakete `symfony/*` gesetzt, auf PHP 8.3 bis 8.7. CKEditor 5 steht über
die 5.x-Rezepte auf `^48.5.1`, und die Browsertests laufen auf Node.js 24, das dieses Release braucht. Neue Projekte
entstehen aus Skeleton v2.0.0.10, das auf 7x Synergy 7.4 läuft.

## DXP 4.6

Das erste Release der Linie `4.6` des Metapakets, v4.6.33.1, ist Platform v4 OSS auf 7x Synergy 5.4 (Symfony 5.4
LTS). Jedes Plattformpaket, das es verlangt, ist ein 7x-Fork in `^4.6.33.1`: der Kern, die Admin-Oberfläche und ihre
Assets, Content Forms, Persistenz, Suche und Solr, Cron, die Design Engine, die Feldtypen (Matrix, Query, Rich Text),
GraphQL, der HTTP-Cache, REST, Benachrichtigungen, das Standarddesign, System Info, Twig Components, User und der Rest.
PHP 7.4 bis 8.7: 7x Synergy 5.4 läuft auf PHP 8.0 bis 8.7, und die korrigierten Forks bringen PHP 7.4 zurück. Ein
Flex-Rezept-Slot 4.6 in `se7enxweb/sevenx-recipes` konfiguriert ein Projekt auf diesem Release.

```bash
composer create-project se7enxweb/exponential-platform-v4x-dxp-skeleton my-project
```

Das Skeleton verlangt ab v1.0.0.6 `^4.6.33.1`. Die Browsertests legen ein Projekt auf jeder PHP-Version von 7.4 bis
8.6 mit SQLite an sowie auf PHP 7.4 und 8.6 mit MySQL 8.4 und PostgreSQL 17. Die Linie bleibt bei Flysystem 2
(`se7enxweb/flysystem ^2.5`).

## DXP 3.3

v3.3.44.2 ergänzt die Linie 3.3 des Metapakets: die ezplatform-Pakete von se7enxweb (Kernel 1.3, Admin-Oberfläche,
REST, Rich Text, Suche, Solr, HTTP-Cache, Cron und der Rest), `se7enxweb/templated-uri-bundle`,
`se7enxweb/ezplatform-graphql` 2.3.21 mit `se7enxweb/graphql-php` 0.13.14 und 7x Synergy 5.4 anstelle der einzelnen
Pakete `symfony/*`. Eine Installation nimmt kein Paket `ezsystems/*` oder `ibexa/*` aus dem Upstream. `se7enxweb/oss`
3.3 bleibt die Referenzkopie; Projekte verlangen das Metapaket.

## DXP 2.5

v2.5.32.2 ist das erste Release der Linie 2.5: die 7x-Pakete von eZ Platform 2.5 (Kernel 7.5.44, Admin-Oberfläche
1.5.34, RichText 1.1.17, Matrix 1.0.14, Solr 1.7.15, GraphQL 1.0.14 und der Rest) auf 7x Synergy `~3.4.62` und
`se7enxweb/twig ^2.16.6`, für PHP 7.4 und 8.x. Ein Projekt verlangt nur dieses Paket:

```json
"se7enxweb/exponential-platform-dxp": "~2.5.32.2"
```

## Die Legacy-Bridge-Linien

Drei Linien enthalten alles einer DXP-Linie und dazu den Kernel von Exponential 6 über Legacy Bridge; v1.4.0.0
(5.x-LB) ist das erste Release der Linie 5.x: die veröffentlichten 7x-5.x-Pakete von v0.0.0.8,
`se7enxweb/legacy-bridge ^5.0.15` und `se7enxweb/exponential-legacy-installer ^2.2.5`, kein Paket `ibexa/*` und
keine Entwicklungsversion. Sie sind die
Metapakete, auf denen Exponential Platform Legacy aufbaut.

- **v1.2.0.0, DXP 4.6 mit Legacy Bridge** (Branch `4.6.x-LB`, installiert als `1.2.x-dev`): die 4.6-Plattformpakete
  von se7enxweb in `^4.6.33.1`, 7x Synergy `~5.4.61`, `se7enxweb/legacy-bridge ^4.0.0.8` und
  `se7enxweb/exponential-legacy-installer ^2.2.5`, auf PHP 7.4 bis 8.7. Exponential Platform Legacy 4.6.23.14 baut
  darauf auf. Die Browsertests bestehen auf PHP 7.4 bis 8.6 mit SQLite sowie auf PHP 7.4 und 8.6 mit MySQL 8.4 und
  PostgreSQL 17.
- **v1.5.0.0, DXP v3.0 mit Legacy Bridge** (Branch `6.x-LB`, installiert als `1.5.x-dev`): die 6.x-Plattformpakete
  von se7enxweb auf 7x Synergy 8.2 und PHP 8.4 bis 8.7, mit `se7enxweb/legacy-bridge ^6.0.0`,
  `se7enxweb/site-legacy-bundle ^6.0.0`, `se7enxweb/ezplatform-xmltext-fieldtype ^6.0.0` und
  `se7enxweb/exponential-legacy-installer ^2.2.5`. Exponential Platform Legacy 6 (v6.0.0.0) baut darauf auf. Seine
  Installationstests legen beide Kernel in eine Datenbank (MariaDB, PostgreSQL und SQLite, PHP 8.4 bis 8.6) und prüfen
  beide Frontends und beide Administrationen.

Jede Installation dieser Linien löst sich mit der standardmäßigen Sicherheitssperre von Composer auf.

## Ein Projekt prüfen

```bash
composer show se7enxweb/exponential-platform-dxp     # Linie und Release eines Projekts
composer show se7enxweb/synergy                      # die Linie von 7x Synergy darunter
composer why ibexa/core                              # leer auf einer Linie nur mit 7x-Paketen
```

## Verwandte Seiten

- [Das Metapaket lesen](das-metapaket-lesen.md)
- [7x Synergy](7x-synergy.md)
- [Versionen von PHP, Symfony und Node.js](versionen-von-php-symfony-und-node.md)
- [DXP v3.0: hier beginnen](dxp-v3/README.md)
- [Paketkarte der Plattform](../../spezifikationen/6.0/platform-paketzuordnung.md)
- [Die Exponential-Platform-Linie](../oekosystem/produkte/die-platform-linie.md)
- [Distributionen](../../DISTRIBUTIONS.md#6-exponential-platform-dxp)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
