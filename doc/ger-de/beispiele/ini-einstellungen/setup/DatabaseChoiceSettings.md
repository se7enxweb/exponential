---
title: setup.ini [DatabaseChoiceSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DatabaseChoiceSettings] in setup.ini: GroupList, FoldedGroupList, DisplayOrder"
keywords: Einstellung, setup.ini, DatabaseChoiceSettings, INI, setting, GroupList, FoldedGroupList, DisplayOrder
type: generated
generated: exp:help:examples
---
# setup.ini [DatabaseChoiceSettings]

Der Block `[DatabaseChoiceSettings]` von `settings/setup.ini`, mit 3 Einstellung(en).

> Die Seite "Choose database system" des Setup-Assistenten: die Datenbanken, gruppiert danach,  
> wie bewährt ihre Unterstützung ist, mit dem, was jede abdeckt. Dieselben Fakten wie  
> doc/eng-us/help/database-support.md; beide zusammen ändern.  

Bearbeiten Sie `settings/setup.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/setup.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/setup.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/setup.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## GroupList

> Die Gruppen, von oben nach unten: recommended, tested (eine vollständige Website, in der CI getestet),  
> compatible (ein Dienst einer getesteten Engine, nicht live getestet), other (eine Datenbank,  
> deren \[DatabaseChoice\_<type>\] fehlt oder keine Gruppe dieser Liste nennt) und  
> experimental (installiert eine Website, noch nicht gegen einen Server getestet). Jede  
> Datenbank, die der Assistent anbietet, ist für eine Website; eine Datenbank, die keine Website aufnehmen kann  
> (Cloudflare D1, die Datentabellen-Datenbanken), wird gar nicht angeboten.  
> Ohne diese Liste verwendet der Assistent diese fünf Gruppen, und SQLite und  
> PostgreSQL bleiben auch ohne ihr \[DatabaseChoice\_<type>\] in recommended.  

Standard: eine Liste mit 5: `recommended`, `tested`, `compatible`, `other`, `experimental`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoiceSettings]
# ein leeres "GroupList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
GroupList[]
GroupList[]=recommended
GroupList[]=tested
GroupList[]=compatible
GroupList[]=other
GroupList[]=experimental
*/ ?>
```

## FoldedGroupList

> Die Gruppen, die die Seite eingeklappt zeigt (ein natives <details>, geschlossen), damit ein neuer  
> Benutzer zuerst Recommended sieht; eine Gruppe, die die vorausgewählte Datenbank enthält, ist  
> offen. Ohne die Einstellung: compatible und experimental.  

Standard: eine Liste mit 2: `compatible`, `experimental`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoiceSettings]
# ein leeres "FoldedGroupList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
FoldedGroupList[]
FoldedGroupList[]=compatible
FoldedGroupList[]=experimental
*/ ?>
```

## DisplayOrder

> Die Reihenfolge der Datenbanken innerhalb jeder Gruppe: zuerst die Reihenfolge des Projekts  
> (SQLite, PostgreSQL, MongoDB, MariaDB und MySQL, Oracle, Microsoft SQL  
> Server), dann die Datenbanken jeder Familie in dieser Reihenfolge, dann der Rest.  
> Nur für die Anzeige: Die vorausgewählte Wahl und die Optionswerte hängen nicht davon ab.  

Standard: eine Liste mit 41: `sqlite3`, `pgsql`, `mongodb`, `ferretdb`, `documentdb`, `cosmosdb`, `cosmosdbvcore`, `mysqli`, `oci8`, `sqlserver`, `libsql`, `turso` ....

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/setup.ini.append.php
[DatabaseChoiceSettings]
# ein leeres "DisplayOrder[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
DisplayOrder[]
DisplayOrder[]=sqlite3
DisplayOrder[]=pgsql
DisplayOrder[]=mongodb
DisplayOrder[]=ferretdb
DisplayOrder[]=documentdb
DisplayOrder[]=cosmosdb
DisplayOrder[]=cosmosdbvcore
DisplayOrder[]=mysqli
DisplayOrder[]=oci8
DisplayOrder[]=sqlserver
DisplayOrder[]=libsql
DisplayOrder[]=turso
DisplayOrder[]=rqlite
DisplayOrder[]=odbc_pgsql
DisplayOrder[]=alloydb
DisplayOrder[]=timescaledb
DisplayOrder[]=citus
DisplayOrder[]=cockroachdb
DisplayOrder[]=yugabytedb
DisplayOrder[]=neon
# ... 21 weitere in der ausgelieferten Datei
*/ ?>
```

## Siehe auch

- [Alle Blöcke von setup.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/setup.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
