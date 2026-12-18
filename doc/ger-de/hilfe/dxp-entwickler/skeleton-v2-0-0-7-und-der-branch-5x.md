---
title: "DXP-Skeleton v2.0.0.7 und der Branch 5.x"
audience: dxp-developer, developer
category: dxp-development
order: 54
summary: Der Entwicklungs-Branch von Exponential Platform DXP und seinem Skeleton heißt 5.x (vorher master). Neue Projekte entstehen aus dem Skeleton v2.0.0.7, das das Metapaket in 5.x-dev verlangt; bestehende Projekte ändern dev-master in 5.x-dev. Die Linie 6.x (DXP v3.0, Symfony 8, PHP 8.4 bis 8.6) ist in Arbeit.
keywords: Skeleton, v2.0.0.7, 5.x, 5.x-dev, dev-master, master, Branch umbenannt, create-project, exponential-platform-dxp, exponential-platform-dxp-skeleton, Aktualisierung, 6.x, Symfony 8, upgrade
type: help
---
# DXP-Skeleton v2.0.0.7 und der Branch 5.x

Am 18. Dezember 2026 wurde der Entwicklungs-Branch von `se7enxweb/exponential-platform-dxp` (dem Metapaket) und von
`se7enxweb/exponential-platform-dxp-skeleton` von `master` in **`5.x`** umbenannt, den Namen der Platform-5-Linie,
die er trägt. Die alten Adressen (`.../tree/master`) leiten auf den neuen Branch weiter. Das Metapaket hat außerdem
die Upstream-Branches **`5.0`** und **`6.0`**.

**Skeleton v2.0.0.7 installiert aus dem umbenannten Branch 5.x.** Es verlangt `se7enxweb/exponential-platform-dxp` in
`5.x-dev`; Symfony Flex wendet den Rezept-Slot 5.1 an, dasselbe Rezept wie bei früheren Projekten.

## Inhalt

1. [Neue Projekte](#neue-projekte)
2. [Bestehende Projekte](#bestehende-projekte)
3. [Was sich in v2.0.0.7 geändert hat](#was-sich-in-v2007-geändert-hat)
4. [Die Linie 6.x](#die-linie-6x)
5. [Verwandte Seiten](#verwandte-seiten)

## Neue Projekte

Legen Sie neue Projekte mit v2.0.0.7 oder neuer an; `create-project` wählt das neueste Release von selbst:

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:^2.0.0.7 my-project
```

Skeleton-Releases bis v2.0.0.6 verlangen das Metapaket in `dev-master`, einem Branch-Namen, den Composer nicht mehr
findet; verwenden Sie daher für jedes neue Projekt v2.0.0.7.

## Bestehende Projekte

Ein Projekt aus v2.0.0.6 oder früher nennt das Metapaket in seiner `composer.json` mit `dev-master`. Ändern Sie
diese eine Zeile und aktualisieren Sie:

```json
"se7enxweb/exponential-platform-dxp": "5.x-dev",
```

```bash
composer update se7enxweb/exponential-platform-dxp --with-all-dependencies
```

Prüfen Sie, dass Ihre `composer.json` kein anderes Paket aus diesen beiden Repositorys mit `dev-master` nennt. Sonst
ändert sich im Projekt nichts: Der Code auf dem Branch ist derselbe, nur sein Name ist neu.

## Was sich in v2.0.0.7 geändert hat

- Das Skeleton verlangt `se7enxweb/exponential-platform-dxp` in `5.x-dev` statt `dev-master`.
- Die eigene Entwicklungslinie des Skeletons ist der Branch `5.x`, sein Branch-Alias entfällt (Branch `5.x`
  installiert sich als `5.x-dev`).
- Die Installationstests laufen auf dem Branch `5.x`: `composer create-project`, eine Installation mit SQLite und
  MariaDB, die Startseite und die Anmeldung des Administrators, mit PHP 8.3, 8.4, 8.5 und 8.6 (8 von 8 Prüfungen).

Versionshinweise: [v2.0.0.7](https://github.com/se7enxweb/exponential-platform-dxp-skeleton/releases/tag/v2.0.0.7).

## Die Linie 6.x

Die nächste Linie, **6.x** (Exponential Platform DXP v3.0 auf Symfony 8, PHP 8.4 bis 8.6), entsteht im Branch `6.x`
des Skeletons. Sie hat noch kein Release; diese Dokumentation nennt es, sobald es erscheint.

## Verwandte Seiten

- [Installation mit dem Skeleton](installation-mit-dem-skeleton.md)
- [Das Metapaket lesen](das-metapaket-lesen.md)
- [DXP aktualisieren](dxp-aktualisieren.md)
- [Versionshinweise: die Plattform-Releases vom 18. Dezember 2026](nexus-zwei-kernel/versionshinweise-2026-12-18.md)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
