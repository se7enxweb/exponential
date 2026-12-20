---
title: "Exponential Platform DXP v3.0: hier beginnen"
audience: dxp-developer, developer
category: dxp-development
order: 0
summary: Exponential Platform DXP v3.0 ist die 6.x-Linie des DXP-Skeletons - der Kernel von Platform 6, abgeglichen mit dem Upstream Ibexa Open Source 6.0, auf Symfony 8. Was sie enthält, welche Branches und Pakete sie bilden und wo Sie weiterlesen.
keywords: DXP v3.0, DXP 3.0, Exponential Platform DXP, Platform 6, 6.x, 6.0, 6.0.x-dev, Symfony 8, Skeleton, Metapaket, exponential-platform-dxp-skeleton, exponential-platform-dxp, Rezepte 6.0, Aktualisierung 2.x auf 3.0, recipes, upgrade
type: help
---
# Exponential Platform DXP v3.0: hier beginnen

**Exponential Platform DXP v3.0** ist die nächste Generation der DXP: das Skeleton
`se7enxweb/exponential-platform-dxp-skeleton` auf seinem Branch `6.x`, das das Metapaket
`se7enxweb/exponential-platform-dxp` in `6.0.x-dev` installiert. Dieses Metapaket bringt den **Kernel von
Platform 6**, abgeglichen mit dem Upstream Ibexa Open Source 6.0 in die se7enxweb-Forks, auf **Symfony 8**. Wie die
Linie DXP v5 ist es eine reine Symfony-Plattform: ohne den Kernel von Exponential 6 und ohne Layout-Editor.

Das erste Release der Linie ist `v3.0.0.0`, erschienen am 19. Dezember 2026.

## Inhalt

1. [Die Linien des Skeletons](#die-linien-des-skeletons)
2. [Was Sie bekommen](#was-sie-bekommen)
3. [Für wen es ist](#für-wen-es-ist)
4. [Die Seiten dieses Abschnitts](#die-seiten-dieses-abschnitts)
5. [Verwandte Seiten](#verwandte-seiten)

## Die Linien des Skeletons

| Branch des Skeletons | Releases | Metapaket | Kernel der Plattform | Symfony |
|---|---|---|---|---|
| `6.x` (der Standard-Branch seit 19. Dezember 2026) | DXP v3.0: `v3.0.0.0` und folgende | `se7enxweb/exponential-platform-dxp` `6.0.x-dev` (Branch `6.0`) | Platform 6 (Ibexa Open Source 6.0) | 8 |
| `5.x` (am 18. Dezember 2026 aus `master` umbenannt) | `v2.0.0.0` bis `v2.0.0.8` | `5.x-dev` (Branch `5.x`) | Platform 5 (Ibexa Open Source 5.0) | 7.4 |
| `4.6` | die Linie 4.6 | `4.6.x-dev` (Branch `4.6`) | Ibexa Open Source 4.6 | 5.4 |

`v2.0.0.8` (19. Dezember 2026) ist das neueste Release der Linie 5.x; `v2.0.0.6` und ältere lassen sich nicht mehr
installieren, aktualisieren Sie daher darauf. Die Linien 5.x und 4.6 werden neben 6.x weiter gepflegt.

## Was Sie bekommen

| Teil | In DXP v3.0 |
|---|---|
| Kernel der Plattform | Platform 6: die Pakete `ibexa/*` in `~6.0.x-dev` (Core, Admin UI, Content Forms, REST, GraphQL, HTTP-Cache, Suche, Solr, Cron, Feldtypen, Design Engine, User, Benachrichtigungen, Messenger, Twig-Komponenten) |
| Framework | Symfony `^8.1` (Framework, Console, Security, Formulare, Mailer, Serializer, Übersetzung, Twig) |
| Bundles | `symfony/monolog-bundle` `^4.0`, `doctrine/doctrine-bundle` `^3.1`, `lexik/jwt-authentication-bundle` `^3.2`, `knplabs/knp-menu-bundle` `^3.1`, `friendsofsymfony/jsrouting-bundle` `^3.6` |
| Rezepte | der Slot `6.0` von `se7enxweb/sevenx-recipes` ([Der Rezept-Slot 6.0](der-rezept-slot-6-0.md)) |
| PHP | 8.4 bis 8.7 ([Voraussetzungen](voraussetzungen-fuer-dxp-v3.md)) |
| Lizenz | GPL-2.0-or-later oder proprietär |

## Für wen es ist

- **Neue Symfony-Projekte**, die auf der neuesten Generation von Plattform und Symfony beginnen.
- **Projekte auf DXP 2.x** (Skeleton `v2.0.0.x`, Platform 5), die auf Symfony 8 wechseln
  ([DXP 2.x auf 3.0 aktualisieren](dxp-2-x-auf-3-0-aktualisieren.md)).

Für Exponential Platform Layouts, Demo-Inhalte oder den Kernel von Exponential 6 neben Symfony wählen Sie stattdessen Nexus
oder Legacy ([DXP, Legacy, Nexus oder Exponential 6 wählen](../dxp-legacy-nexus-oder-exponential-6-waehlen.md)).

## Die Seiten dieses Abschnitts

| Seite | Was sie beantwortet |
|---|---|
| [Voraussetzungen für DXP v3.0](voraussetzungen-fuer-dxp-v3.md) | PHP, Symfony, Composer, Datenbanken und die Prüfungen vor der Installation |
| [DXP v3.0 installieren](dxp-v3-installieren.md) | `composer create-project` auf der Linie 6.x, die Installation, die ersten Prüfungen |
| [DXP 2.x auf 3.0 aktualisieren](dxp-2-x-auf-3-0-aktualisieren.md) | von der Linie 5.x (Platform 5, Symfony 7.4) zur Linie 6.x (Platform 6, Symfony 8) |
| [Der Rezept-Slot 6.0](der-rezept-slot-6-0.md) | welche Flex-Rezepte ein 6.x-Projekt bekommt und warum |
| [Versionshinweise: DXP v3.0](versionshinweise-dxp-v3-0.md) | was `v3.0.0.0` enthält |

## Verwandte Seiten

- [Was Exponential Platform DXP ist](../was-exponential-platform-dxp-ist.md)
- [Installation mit dem Skeleton](../installation-mit-dem-skeleton.md) (die Linie 5.x)
- [Versionen von PHP, Symfony und Node.js](../versionen-von-php-symfony-und-node.md)
- [Distributionen von Exponential](../../../DISTRIBUTIONS.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
