---
title: "Versionshinweise: DXP v3.0"
audience: dxp-developer, developer, admin
category: dxp-development
order: 5
summary: Was Exponential Platform DXP v3.0 enthält - die Linie 6.x des Skeletons, den Kernel von Platform 6, abgeglichen mit Ibexa Open Source 6.0, Symfony 8, den Rezept-Slot 6.0 - und die Änderungen an den Branches, die damit kamen.
keywords: Versionshinweise, DXP v3.0, 3.0, 6.x, 6.0, Platform 6, Symfony 8, Skeleton, Metapaket, Rezepte 6.0, 5.x, v2.0.0.8, release notes
type: help
---
# Versionshinweise: DXP v3.0

[DXP v3.0: hier beginnen](README.md) · [DXP 2.x auf 3.0 aktualisieren](dxp-2-x-auf-3-0-aktualisieren.md)

**Exponential Platform DXP v3.0** (Metapaket `v6.0.0.1`, Skeleton `v3.0.0.0`, Starter `2.0.0.0`), erschienen am 19. Dezember 2026.

## Das Wichtigste

- **Eine neue Linie.** Der Branch `6.x` des Skeletons installiert das Metapaket `se7enxweb/exponential-platform-dxp`
  in `6.0.x-dev`, den Kernel von Platform 6, abgeglichen mit dem Upstream Ibexa Open Source 6.0 in die se7enxweb-Forks.
- **Symfony 8.** Die Framework-Pakete verlangen `^8.1`; mit ihnen `symfony/monolog-bundle` `^4.0` und
  `doctrine/doctrine-bundle` `^3.1`.
- **PHP 8.4 bis 8.7.**
- **Rezepte.** Der Slot `6.0` von `se7enxweb/sevenx-recipes` ([Der Rezept-Slot 6.0](der-rezept-slot-6-0.md)).
- **In der CI geprüft**: Neuinstallationen mit `composer create-project` auf PHP 8.4, 8.5 und 8.6, mit SQLite und MariaDB, mit dem Asset-Build und Browserprüfungen der Startseite und der Anmeldung als Administrator.

## Branches des Skeletons

| Branch | Linie |
|---|---|
| `6.x` | DXP v3.0, ab `v3.0.0.0`; der Standard-Branch seit 19. Dezember 2026 |
| `5.x` | DXP 2.x, am 18. Dezember 2026 aus `master` umbenannt; neuestes Release `v2.0.0.8` |
| `4.6` | die Linie 4.6 |

## Installieren und aktualisieren

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:^3.0 my-project
```

Von DXP 2.x: [DXP 2.x auf 3.0 aktualisieren](dxp-2-x-auf-3-0-aktualisieren.md).

## Links

- [Das Release auf GitHub](https://github.com/se7enxweb/exponential-platform-dxp-skeleton/releases/tag/v3.0.0.0)
- [Das Skeleton](https://github.com/se7enxweb/exponential-platform-dxp-skeleton/tree/6.x),
  [das Metapaket](https://github.com/se7enxweb/exponential-platform-dxp/tree/6.0)

## Verwandte Seiten

- [DXP v3.0 installieren](dxp-v3-installieren.md)
- [Voraussetzungen für DXP v3.0](voraussetzungen-fuer-dxp-v3.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
