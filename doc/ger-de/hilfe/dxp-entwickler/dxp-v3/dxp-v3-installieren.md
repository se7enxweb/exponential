---
title: DXP v3.0 installieren
audience: dxp-developer, developer
category: dxp-development
order: 2
summary: Exponential Platform DXP v3.0 aus der Linie 6.x des Skeletons installieren - create-project mit Version, die Umgebung, die Datenbank, der Installationsbefehl, die Assets und die ersten Prüfungen.
keywords: installieren, DXP v3.0, create-project, exponential-platform-dxp-skeleton, 6.x, 6.0.x-dev, Symfony 8, Flex, Rezepte 6.0, erster Start, install
type: help
---
# DXP v3.0 installieren

[DXP v3.0: hier beginnen](README.md) · [Voraussetzungen](voraussetzungen-fuer-dxp-v3.md)

Die Schritte sind die der Linie 5.x ([Installation mit dem Skeleton](../installation-mit-dem-skeleton.md)); anders
ist die Version, die Sie bei Composer anfordern, und mit ihr Symfony 8 und die Pakete von Platform 6.

## Inhalt

1. [Das Projekt anlegen](#das-projekt-anlegen)
2. [Installieren](#installieren)
3. [Erste Prüfungen](#erste-prüfungen)
4. [Verwandte Seiten](#verwandte-seiten)

## Das Projekt anlegen

Nennen Sie immer die Version: Ohne sie wählt Composer das neueste stabile Release der Linie, die auf Packagist die
neueste ist, und das ist nicht unbedingt die geplante.

```bash
composer create-project se7enxweb/exponential-platform-dxp-skeleton:{{VERSION}} my-project
cd my-project
```

Um der Entwicklung der Linie statt einem Release zu folgen, verwenden Sie den Branch:
`se7enxweb/exponential-platform-dxp-skeleton:6.x-dev`.

Composer installiert das Metapaket `se7enxweb/exponential-platform-dxp` (`6.0.x-dev` auf dem Branch), und Symfony
Flex wendet die Rezepte des Slots `6.0` an ([Der Rezept-Slot 6.0](der-rezept-slot-6-0.md)).

## Installieren

1. **Die Umgebung einstellen** in `.env.local` (nie in `.env`, und nie committen): die Datenbank-URL, die
   Mailer-DSN und das App-Secret ([Umgebungsvariablen](../umgebungsvariablen.md)).
2. **Die Datenbank anlegen** oder für die Entwicklung eine SQLite-DSN setzen
   ([Datenbanken](../datenbanken-mysql-postgresql-sqlite.md)).
3. **Schema und Grunddaten installieren** mit dem Installationsbefehl des Releases:

   ```bash
   php bin/console {{INSTALL_COMMAND}}
   ```

4. **Die Rechte setzen** auf `var/` und `public/var/` ([Dateiberechtigungen](../dateiberechtigungen.md)).
5. **Die Assets bauen** ([Assets mit Yarn und Encore bauen](../assets-mit-yarn-und-encore-bauen.md)).
6. **Das JWT-Schlüsselpaar erzeugen** für die REST-API ([JWT-Authentifizierung](../jwt-authentifizierung.md)).

## Erste Prüfungen

| Prüfung | Erwartet |
|---|---|
| `php bin/console about` | Symfony 8.x und das geplante PHP |
| `composer show se7enxweb/exponential-platform-dxp` | die Linie `6.0` |
| `composer recipes` | die Rezepte installiert, keines offen |
| Die Startseite und `/adminui/` | beide antworten, die Anmeldung der Administration funktioniert |

## Verwandte Seiten

- [DXP 2.x auf 3.0 aktualisieren](dxp-2-x-auf-3-0-aktualisieren.md)
- [Fehlersuche in der DXP](../fehlersuche-in-der-dxp.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
