---
title: Der v5-Datenbank-Übersetzer
audience: dxp-developer, developer, dba
category: dxp-development
order: 3
summary: Wie der Kernel von Exponential 6 in Nexus 1.3.0.12 mit einer Datenbank von Platform 5 arbeitet - die Extension sevenx_exponential_platform_v5_database_translator schreibt das SQL des Kernels für die ez*-Tabellen auf die ibexa_*-Tabellen der Plattform um und bildet Ergebniszeilen zurück ab, für MySQL, MariaDB, PostgreSQL und SQLite, sodass beide Kernel eine Datenbank teilen.
keywords: Datenbank-Übersetzer, sevenx_exponential_platform_v5_database_translator, ibexa_-Tabellen, ez-Tabellen, ImplementationAlias, QueryTranslatorSQLRewriter, QueryTranslatorDriverMySQLiDB, QueryTranslatorDriverPostgreSQLDB, QueryTranslatorDriverSQLite3DB, gemeinsame Datenbank, zwei Kernel, Nexus, 1.0.2, database translator, shared database, dual kernel
type: help
---
# Der v5-Datenbank-Übersetzer

Das Schema von Platform 5 benennt seine Tabellen `ibexa_*` (`ibexa_content`, `ibexa_content_type`, ...). Der Kernel
von Exponential 6 schreibt sein SQL mit den `ez*`-Namen (`ezcontentobject`, `ezcontentclass`, ...). Die Extension
**`sevenx_exponential_platform_v5_database_translator`** (`se7enxweb/sevenx_exponential_platform_v5_database_translator`,
Version **1.0.2** in Nexus 1.3.0.12) steht zwischen beiden, sodass beide Kernel mit einer Datenbank arbeiten.

[Nexus mit zwei Kerneln: hier beginnen](README.md) · Repository:
<https://github.com/se7enxweb/sevenx_exponential_platform_v5_database_translator>

## Inhalt

1. [Wie er arbeitet](#wie-er-arbeitet)
2. [Was er umschreibt](#was-er-umschreibt)
3. [Wie er eingeschaltet wird](#wie-er-eingeschaltet-wird)
4. [Versionen](#versionen)
5. [Gut zu wissen](#gut-zu-wissen)
6. [Verwandte Seiten](#verwandte-seiten)

## Wie er arbeitet

Die Extension leitet die drei Datenbank-Handler des Kernels von Exponential 6 ab (`eZMySQLiDB`, `eZPostgreSQLDB` und
`eZSQLite3DB`). Jede Anweisung wird unmittelbar vor dem Senden an die Datenbank umgeschrieben, und jede
Ergebniszeile wird unmittelbar nach dem Empfang abgebildet. Der Kernel selbst bleibt unverändert: Seine eigenen
Abfragen und die der Extensions laufen so, wie sie geschrieben sind.

| Klasse | Rolle |
|---|---|
| `QueryTranslatorSQLRewriter` | der gemeinsame Umschreiber: Tabellen- und Spaltenzuordnungen, `rewriteSQL()` und `remapResultRow()` |
| `QueryTranslatorDriverMySQLiDB` | MySQL und MariaDB |
| `QueryTranslatorDriverPostgreSQLDB` | PostgreSQL |
| `QueryTranslatorDriverSQLite3DB` | SQLite |

## Was er umschreibt

Ausgehend, im SQL-Text:

1. **Tabellennamen**: `ezcontentobject` zu `ibexa_content`, `ezcontentclass` zu `ibexa_content_type` und die
   anderen, der längste Name zuerst, sodass ein Präfix nie zu früh passt.
2. **Spaltennamen**, die überall gleich sind: `contentclass_id` zu `content_type_id`,
   `contentclassattribute_id` zu `content_type_field_definition_id`, `contentclass_version` zu
   `content_type_status`.
3. **`version` zu `status`** in den Tabellen der Inhaltstypen, qualifiziert (`table.version`) oder, wenn die
   Abfrage nur Tabellen der Inhaltstypen berührt, unqualifiziert.
4. **Datentyp-Bezeichner** in Literalen in Anführungszeichen: `'ezstring'` zu `'ibexa_string'` und die anderen,
   sodass `WHERE data_type_string = 'ezstring'` die Zeilen der Plattform findet.

Eingehend, in jeder Ergebniszeile: Der Legacy-Spaltenname wird neben dem neuen ergänzt (der Kernel liest Ergebnisse
von `SELECT *` oft über die alten Namen), und Datentyp-Bezeichner werden zurück abgebildet, sodass die
Datentyp-Registry des Kernels ihre Klassen findet.

## Wie er eingeschaltet wird

Der Kernel von Exponential 6 wählt seinen Datenbank-Handler über `[DatabaseSettings] ImplementationAlias[]`. Die
eigene `settings/site.ini.append.php` der Extension lässt die Aliase von MySQL, PostgreSQL und SQLite auf ihre
Klassen zeigen:

```ini
[DatabaseSettings]
ImplementationAlias[ezmysqli]=QueryTranslatorDriverMySQLiDB
ImplementationAlias[sqlite3]=QueryTranslatorDriverSQLite3DB
ImplementationAlias[ezpostgresql]=QueryTranslatorDriverPostgreSQLDB
...
```

Die Extension muss **die erste** in `ActiveExtensions[]` sein (Nexus erledigt das in
`src/LegacySettings/override/site.ini.append.php`), damit die Aliase gesetzt sind, bevor eine andere Extension eine
Verbindung öffnet.

## Versionen

| Version | Erschienen | Was sie brachte |
|---|---|---|
| `v1.0.0` | 3. Dezember 2026 | das erste Release, ein Community-Projekt |
| `v1.0.1` | 18. Dezember 2026 (heute) | offiziell unterstützt für Exponential 6 |
| `v1.0.2` | 18. Dezember 2026 (heute) | PostgreSQL: neue Zeilen-IDs aus der Sequenz der Plattform-Tabelle, `md5()` ohne pgcrypto; `QueryTranslatorSQLRewriter::platformTableName()` |

MySQL, MariaDB und SQLite verhalten sich in 1.0.1 und 1.0.2 gleich. Die Änderungen für PostgreSQL beschreiben die
[Hinweise zu PostgreSQL](hinweise-zu-postgresql.md).

## Gut zu wissen

- **Ein Schema, das der Plattform.** Die Datenbank legt der Installer der Plattform an
  (`exponential:install exponential-media`), und sie behält die Tabellennamen der Plattform; der Übersetzer passt
  den Kernel von Exponential 6 an sie an, nicht umgekehrt.
- **Ihr eigenes SQL.** Extensions, die SQL mit den Legacy-Namen schreiben, funktionieren, weil ihr SQL denselben
  Umschreiber durchläuft. SQL, das bereits `ibexa_*`-Namen verwendet, bleibt unverändert.
- **Caches.** Beide Kernel cachen Inhalte. Wenn Sie aus einem Skript mit einem Kernel schreiben, leeren Sie die
  Caches des anderen, wenn er die Änderung sofort sehen muss.

## Verwandte Seiten

- [Hinweise zu PostgreSQL](hinweise-zu-postgresql.md)
- [Siteaccesses und Legacy-Einstellungen](siteaccesses-und-legacy-einstellungen.md)
- [Migration von eZ Platform und Ibexa, 16.6.4 Die Datenbank, Schritt für Schritt](../../../installation/16-migration-von-ez-platform-und-ibexa.md#1664-die-datenbank-schritt-für-schritt)
- [Datenbanken: MySQL, MariaDB, PostgreSQL und SQLite](../datenbanken-mysql-postgresql-sqlite.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
