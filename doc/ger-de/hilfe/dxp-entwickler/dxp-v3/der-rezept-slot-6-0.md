---
title: Der Rezept-Slot 6.0
audience: dxp-developer
category: dxp-development
order: 4
summary: Welche Symfony-Flex-Rezepte ein Projekt auf DXP v3.0 bekommt - den Slot 6.0 von se7enxweb/sevenx-recipes, gewählt über die Version 6.0.x-dev des Metapakets - und wie die Slots der anderen DXP-Linien gewählt werden.
keywords: Rezepte, Symfony Flex, Slot, 6.0, 5.1, sevenx-recipes, index.json, Endpoint, 6.0.x-dev, 5.x-dev, DXP v3.0, recipes
type: help
---
# Der Rezept-Slot 6.0

[DXP v3.0: hier beginnen](README.md)

Ein DXP-Projekt liest seine Symfony-Flex-Rezepte von drei Endpoints, in dieser Reihenfolge (die `composer.json` des
Skeletons, `extra.symfony.endpoint`): dem Upstream `ibexa/recipes` (`flex/main`), dann
[se7enxweb/sevenx-recipes](https://github.com/se7enxweb/sevenx-recipes) (`master`), dann `flex://defaults`.

## Welchen Slot ein Projekt bekommt

Flex wählt den Rezept-Slot nach der Version von `se7enxweb/exponential-platform-dxp`, die Composer installiert hat
(`MAINTENANCE.md` des Rezept-Repositorys):

| Branch des Metapakets | Composer-Version | Rezept-Slot | Inhalt |
|---|---|---|---|
| `6.0` | `6.0.x-dev` | **`6.0`** | das Upstream-Rezept von `ibexa/oss` 6.0 mit den Aliasen dieses Pakets, Symfony 8 (DXP v3.0) |
| `5.x` (war `master`) | `5.x-dev` | **`5.1`** | eine Kopie von `1.3`, das Rezept von DXP 5.x ohne Legacy Bridge (DXP 2.x) |
| `5.x-LB` | `dev-5.x-LB` | **`1.4`** | DXP 5.x mit der Legacy Bridge |
| `4.6` | `4.6.x-dev` | **`4.6.x-dev`** | die Linie 4.6 |

Die Slots `5.1` und `6.0` kamen am 18. Dezember 2026 hinzu; `5.1` gibt einem Projekt mit `5.x-dev` genau das,
was ein Projekt mit `dev-master` vor der Umbenennung des Branches aus `1.3` bekam.

## In einem Projekt prüfen

```bash
composer recipes se7enxweb/exponential-platform-dxp
```

## Verwandte Seiten

- [DXP 2.x auf 3.0 aktualisieren](dxp-2-x-auf-3-0-aktualisieren.md)
- [Das Metapaket lesen](../das-metapaket-lesen.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
