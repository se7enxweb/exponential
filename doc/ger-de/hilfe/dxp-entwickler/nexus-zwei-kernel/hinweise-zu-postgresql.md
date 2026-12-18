---
title: Hinweise zu PostgreSQL für Nexus mit zwei Kerneln
audience: dxp-developer, developer, dba
category: dxp-development
order: 4
summary: Exponential Platform Nexus 1.3.0.12 mit beiden Kerneln auf PostgreSQL betreiben - die getesteten Versionen, die Verbindung, wie der Datenbank-Übersetzer 1.0.2 neue Zeilen-IDs aus den Sequenzen der Plattform nimmt und das eigene md5() von PostgreSQL nutzt, und die Prüfungen nach einer Installation.
keywords: PostgreSQL, Postgres, pgsql, pdo_pgsql, Serial, Sequenz, pg_get_serial_sequence, lastSerialID, md5, pgcrypto, Datenbank-Übersetzer, 1.0.2, Nexus, zwei Kernel, PostgreSQL 16, sequence, database translator, dual kernel
type: help
---
# Hinweise zu PostgreSQL für Nexus mit zwei Kerneln

Exponential Platform Nexus 1.3.0.12 betreibt beide Kernel auf PostgreSQL. Die CI des Projekts installiert die Demo
auf **PostgreSQL 16** mit PHP 8.4, 8.5 und 8.6 und prüft, dass jeder Kernel liest, was der andere geschrieben hat.
Diese Seite nennt, was bei PostgreSQL besonders ist.

[Nexus mit zwei Kerneln: hier beginnen](README.md)

## Inhalt

1. [Voraussetzungen und Verbindung](#voraussetzungen-und-verbindung)
2. [Neue Zeilen-IDs kommen aus den Sequenzen der Plattform](#neue-zeilen-ids-kommen-aus-den-sequenzen-der-plattform)
3. [md5() ohne pgcrypto](#md5-ohne-pgcrypto)
4. [Prüfungen nach einer Installation](#prüfungen-nach-einer-installation)
5. [Verwandte Seiten](#verwandte-seiten)

## Voraussetzungen und Verbindung

- PHP-Erweiterungen `pdo_pgsql` (Kernel der Plattform) und `pgsql` (Kernel von Exponential 6).
- Der Datenbank-Übersetzer **1.0.2** oder neuer. Nexus 1.3.0.12 installiert ihn.
- Eine Verbindung für beide Kernel, in `.env.local`:

```bash
DATABASE_URL="postgresql://nexus:secret@127.0.0.1:5432/nexus?serverVersion=16&charset=utf8"
```

Der Datenbankbenutzer muss für die Installation Tabellen und Sequenzen anlegen dürfen, wie bei jeder Installation
der Plattform.

## Neue Zeilen-IDs kommen aus den Sequenzen der Plattform

Wenn der Kernel von Exponential 6 eine Zeile einfügt, fragt er die Datenbank nach der neuen ID (`lastSerialID()`).
Auf PostgreSQL nehmen die Tabellen der Plattform ihre IDs aus den Sequenzen, die zu den `ibexa_*`-Tabellen gehören.
Seit Version 1.0.2 fragt der Übersetzer PostgreSQL nach der Sequenz der Plattform-Tabelle, in die die Zeile
geschrieben wurde (`pg_get_serial_sequence()`), sodass ein Inhaltsobjekt, das der Kernel von Exponential 6 anlegt,
die ID bekommt, die die Plattform erwartet, und seine Versionen, Attribute und Platzierungen mit ihr geschrieben
werden.

Die Methode `QueryTranslatorSQLRewriter::platformTableName()` gibt die Plattform-Tabelle zurück, die eine
Legacy-Tabelle bedient; nutzen Sie sie in eigenem Code, wenn Sie dieselbe Antwort brauchen.

## md5() ohne pgcrypto

Der Kernel von Exponential 6 verwendet `md5()` in SQL, zum Beispiel für die Suche nach URL-Aliasen. Seit 1.0.2
verwendet der Übersetzer die eingebaute Funktion `md5()` von PostgreSQL, sodass die Datenbank die Erweiterung
`pgcrypto` nicht braucht.

## Prüfungen nach einer Installation

1. Öffnen Sie `/legacy_site/` und melden Sie sich unter `/legacy_admin/user/login` an.
2. Veröffentlichen Sie ein Testobjekt in `/legacy_admin/` und öffnen Sie es in der Admin UI: Es muss mit seinen
   Feldern erscheinen.
3. Legen Sie ein Objekt in der Admin UI an und öffnen Sie es in `/legacy_admin/`.
4. Öffnen Sie eine Seite des Legacy-Frontends über ihren URL-Alias (dabei wird `md5()` verwendet).

Fehlt das Objekt nach Schritt 2, prüfen Sie die Version des Übersetzers
(`composer show se7enxweb/sevenx_exponential_platform_v5_database_translator`): Sie muss 1.0.2 oder neuer sein.

## Verwandte Seiten

- [Der Datenbank-Übersetzer](der-datenbank-uebersetzer.md)
- [Nexus mit beiden Kerneln installieren](nexus-mit-beiden-kerneln-installieren.md)
- [Datenbanken: MySQL, MariaDB, PostgreSQL und SQLite](../datenbanken-mysql-postgresql-sqlite.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
