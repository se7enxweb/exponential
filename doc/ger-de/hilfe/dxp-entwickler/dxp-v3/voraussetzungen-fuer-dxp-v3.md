---
title: Voraussetzungen für DXP v3.0
audience: dxp-developer, admin
category: dxp-development
order: 1
summary: Was ein Rechner für Exponential Platform DXP v3.0 braucht - PHP, Symfony 8, Composer 2, Node.js, die Datenbanken - und die Befehle, mit denen Sie einen Rechner vor der Installation prüfen.
keywords: Voraussetzungen, DXP v3.0, PHP, Symfony 8, Composer, Node.js, Datenbank, check-platform-reqs, 6.x, 6.0.x-dev, requirements
type: help
---
# Voraussetzungen für DXP v3.0

[DXP v3.0: hier beginnen](README.md)

## Inhalt

1. [Versionen](#versionen)
2. [Einen Rechner prüfen](#einen-rechner-prüfen)
3. [Im Vergleich mit den anderen DXP-Linien](#im-vergleich-mit-den-anderen-dxp-linien)
4. [Verwandte Seiten](#verwandte-seiten)

## Versionen

| Was | DXP v3.0 | Wo es steht |
|---|---|---|
| PHP | 8.4 bis 8.7 | die Anforderung `php` des Skeletons in `v3.0.0.0` und des Metapakets in `v6.0.0.1` |
| Symfony | 8 (`^8.1`) | das Metapaket `se7enxweb/exponential-platform-dxp`, Branch `6.0` |
| Composer | 2, mit Symfony Flex 2 (`symfony/flex ^2`) | die `composer.json` des Skeletons |
| Node.js und Yarn | Node.js 24.11 oder neuer | das README des Skeletons in `v3.0.0.0` |
| Datenbanken | MySQL 8.0+, MariaDB 10.3+, PostgreSQL 14+, SQLite 3.35+ für Entwicklung und Tests; die CI installiert auf SQLite und MariaDB | das README des Skeletons in `v3.0.0.0` |
| PHP-Erweiterungen | `ctype` und `iconv` im Metapaket, dazu die Erweiterungen der `composer.json` des Skeletons | beide `composer.json` |

Die Generationen unterscheiden sich hier: DXP v3.0 braucht Symfony 8, deshalb braucht ein Server, der ein Projekt
auf DXP 2.x (Symfony 7.4) mit einem älteren PHP betreibt, womöglich zuerst ein neueres PHP.

## Einen Rechner prüfen

```bash
php -v
composer --version
composer check-platform-reqs     # in einem angelegten Projekt
composer why-not php 8.4         # was im Projekt eine PHP-Version ablehnen würde
```

## Im Vergleich mit den anderen DXP-Linien

| Linie | Branch des Skeletons | PHP | Symfony |
|---|---|---|---|
| DXP v3.0 | `6.x` | 8.4 bis 8.7 | 8 |
| DXP 2.x (Platform 5, `v2.0.0.8`) | `5.x` | 8.3 bis 8.6 | 7.4 |
| 4.6 | `4.6` | 7.4 bis 8.6 | 5.4 |

## Verwandte Seiten

- [Versionen von PHP, Symfony und Node.js](../versionen-von-php-symfony-und-node.md)
- [DXP v3.0 installieren](dxp-v3-installieren.md)
- [Voraussetzungen](../../../installation/02-voraussetzungen.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
