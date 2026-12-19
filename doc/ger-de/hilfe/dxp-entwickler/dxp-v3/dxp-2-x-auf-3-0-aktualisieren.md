---
title: DXP 2.x auf 3.0 aktualisieren
audience: dxp-developer, developer, admin
category: dxp-development
order: 3
summary: Die Schritte von Exponential Platform DXP 2.x (Skeleton v2.0.0.x, Platform 5, Symfony 7.4) zu DXP v3.0 (Skeleton 6.x, Platform 6, Symfony 8) - sichern, PHP prüfen, die Anforderungen umstellen, Rezepte und Konfiguration aktualisieren, die Datenbank aktualisieren, Caches leeren und prüfen.
keywords: aktualisieren, DXP 2.x, DXP 3.0, v2.0.0.8, 6.x, 5.x, Platform 5, Platform 6, Symfony 7.4, Symfony 8, composer update, Rezepte, zurückkehren, upgrade
type: help
---
# DXP 2.x auf 3.0 aktualisieren

[DXP v3.0: hier beginnen](README.md) · [Versionshinweise](versionshinweise-dxp-v3-0.md)

DXP 2.x ist die Linie 5.x des Skeletons (`v2.0.0.0` bis `v2.0.0.8`: Platform 5 auf Symfony 7.4). DXP v3.0 ist die
Linie 6.x: Platform 6 auf Symfony 8. Die Aktualisierung ist eine große, für das Framework und für die Plattform:
Führen Sie sie zuerst an einer Kopie durch.

## Inhalt

1. [Bevor Sie beginnen](#bevor-sie-beginnen)
2. [Die Anforderungen umstellen](#die-anforderungen-umstellen)
3. [Rezepte und Konfiguration](#rezepte-und-konfiguration)
4. [Die Datenbank](#die-datenbank)
5. [Caches leeren und prüfen](#caches-leeren-und-prüfen)
6. [Zurückkehren](#zurückkehren)
7. [Verwandte Seiten](#verwandte-seiten)

## Bevor Sie beginnen

- **Zuerst innerhalb von 2.x aktualisieren**, auf `v2.0.0.8` ([DXP aktualisieren](../dxp-aktualisieren.md)).
- **PHP 8.4 bis 8.7** auf dem Webserver und auf der Kommandozeile.
- **Eine Sicherung** der Datenbank, von `var/`, `public/var/` und der Projektdateien.
- **Ihr eigener Code**: Bundles, Event Subscriber und Twig-Erweiterungen Ihres Projekts müssen Symfony 8
  unterstützen. `composer why-not symfony/framework-bundle 8.1` listet die Pakete, die die Aktualisierung aufhalten.

## Die Anforderungen umstellen

Stellen Sie in der `composer.json` des Projekts das Metapaket und Symfony auf die neue Linie um und aktualisieren Sie:

| Anforderung | DXP 2.x | DXP v3.0 |
|---|---|---|
| `se7enxweb/exponential-platform-dxp` | `5.x-dev` | `~6.0.0.1` (`6.0.x-dev` auf dem Branch) |
| `symfony/*` und `extra.symfony.require` | `7.4.*` | `^8.1` |
| `symfony/monolog-bundle` | wie in 2.x | `^4.0` |
| `doctrine/doctrine-bundle` | wie in 2.x | `^3.1` |

```bash
composer update --with-all-dependencies
```

Ist Ihr Projekt ein Git-Klon des Skeletons, führen Sie stattdessen das Tag `v3.0.0.0` von
`se7enxweb/exponential-platform-dxp-skeleton` zusammen und lösen die Konflikte in `composer.json` und `config/`.

## Rezepte und Konfiguration

Symfony Flex wählt jetzt den Rezept-Slot `6.0` ([Der Rezept-Slot 6.0](der-rezept-slot-6-0.md)). Listen Sie auf, was
sich geändert hat, und übernehmen Sie es Rezept für Rezept, jeweils nach Durchsicht des Diffs:

```bash
composer recipes
composer recipes:update
```

## Die Datenbank

Der Kernel 6.0 bringt seine Datenbankänderungen als Doctrine-Migrationen des Cores mit. Listen Sie sie auf, probieren Sie sie aus und führen Sie sie dann aus:

```bash
php bin/console ibexa:doctrine:migrations:status
php bin/console ibexa:doctrine:migrations:migrate --dry-run
php bin/console ibexa:doctrine:migrations:migrate
```

Die Migrationen von 6.0 machen `ibexa_content_version.contentobject_id` auf jeder Datenbank zur Pflicht und je
Versionsnummer eindeutig, wandeln die JSON-Spalte `ibexa_setting.value` auf MariaDB in die Form um, die 6.0 anlegt
(JSON ohne Typ-Kommentar), und machen auf PostgreSQL aus den SERIAL-Spalten der Core-Tabellen Identity-Spalten.
Jede wird übersprungen, wo die Datenbank die Form von 6.0 schon hat. Die Sprach-Bitmaske der Inhalte bleibt
unverändert: Der Core behält sie, sodass ein Exponential-Legacy-Kernel auf derselben Datenbank weiter funktioniert.

Führen Sie danach die Migrationen Ihres eigenen Projekts aus, falls es welche hat (`php bin/console doctrine:migrations:migrate`).

## Caches leeren und prüfen

```bash
php bin/console cache:clear
php bin/console about
```

Prüfen Sie dann die Startseite, die Anmeldung der Administration unter `/adminui/`, REST und GraphQL, und indexieren
Sie die Suche neu ([Neu indexieren](../neu-indexieren.md)).

## Zurückkehren

Stellen Sie Datenbank und Projektdateien aus der Sicherung wieder her und führen Sie `composer install` mit der
wiederhergestellten `composer.lock` aus. Eine Datenbank von 3.0 wird nicht mit dem Code von 2.x verwendet.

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
