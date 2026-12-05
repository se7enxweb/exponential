---
title: exp:expdatastoreimport
audience: developer, admin
category: examples
summary: Import the kinds of Google Cloud Datastore (or Firestore in Datastore mode) into the site's database or a data table connection.
keywords: Konsole, Befehl, exp:expdatastoreimport, expdatastoreimport, console, command, CLI, expdatastoreimport.php, exp:datastore:import
type: generated
generated: exp:help:examples
---
# exp:expdatastoreimport

Import the kinds of Google Cloud Datastore (or Firestore in Datastore mode) into the site's database or a data table connection.

Skript `bin/php/expdatastoreimport.php`, Code in `kernel/private/classes/commands/expdatastoreimport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expdatastoreimport --help
./console exp:datastore:import --help
php bin/php/expdatastoreimport.php --help
```

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expdatastoreimport.php`, `kernel/private/classes/commands/expdatastoreimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
