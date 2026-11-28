---
title: Erweiterungspunkte in dbschema.ini
audience: developer, admin
category: examples
summary: Einstellungen von dbschema.ini, die Handler, Klassen oder Verzeichnisse auflisten, die eine Erweiterung ergänzen kann (1, am Namen erkannt).
keywords: Erweiterungspunkt, Erweiterung, dbschema.ini, extension point, handler, extension, hook
type: generated
generated: exp:help:examples
---
# Erweiterungspunkte in dbschema.ini

Einstellungen von `settings/dbschema.ini`, deren Name sagt, dass sie Handler, Klassen, Filter, Provider oder Verzeichnisse enthalten, die eine Erweiterung ergänzen oder ersetzen kann. **Am Namen der Einstellung erkannt: eine Heuristik.** Lesen Sie den Kommentar der Einstellung (verlinkt), bevor Sie sich darauf verlassen.

Eine Erweiterung ergänzt eine Liste in ihrer eigenen `settings/dbschema.ini.append.php` (die Einstellungen aktiver Erweiterungen werden nach denen des Kernels und vor `settings/override` gelesen):

## SchemaSettings SchemaHandlerClasses

Ausgeliefert: ein Hash mit 20: `mysql=eZMysqlSchema`, `mysqli=eZMysqlSchema`, `postgresql=eZPgsqlSchema`, `sqlite=eZSQLiteSchema`, `sqlite3=eZSQLiteSchema`, `mongo=expMongoSchema`, `SQLServer=expSQLServerSchema`, `sqlserver=expSQLServerSchema`, `firebird=expFirebirdSchema`, `db2=expDb2Schema`, `informix=expInformixSchema`, `hana=expHANASchema` .... [Die Einstellung](../ini-einstellungen/dbschema/SchemaSettings.md#schemahandlerclasses).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/dbschema.ini.append.php
[SchemaSettings]
SchemaHandlerClasses[expexample]=expExampleSchemaHandlerClasse    # Schlüssel und Wert wählen Sie
*/ ?>
```

## Siehe auch

- [Alle Erweiterungspunkte](README.md)
- [Ein Erweiterungsgerüst](../kochbuch/erweiterungsgeruest.md)
- [Die Blöcke von dbschema.ini](../ini-einstellungen/dbschema/README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/dbschema.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
