---
title: exp:expvalkeyimport
audience: developer, admin
category: examples
summary: Import the keys of a Valkey database (hashes, JSON strings and documents) into the site's database or a data table connection.
keywords: Konsole, Befehl, exp:expvalkeyimport, expvalkeyimport, console, command, CLI, expvalkeyimport.php, exp:valkey:import
type: generated
generated: exp:help:examples
---
# exp:expvalkeyimport

Import the keys of a Valkey database (hashes, JSON strings and documents) into the site's database or a data table connection.

Skript `bin/php/expvalkeyimport.php`, Code in `kernel/private/classes/commands/expvalkeyimport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expvalkeyimport --help
./console exp:valkey:import --help
php bin/php/expvalkeyimport.php --help
```

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expvalkeyimport.php`, `kernel/private/classes/commands/expvalkeyimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
