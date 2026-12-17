---
title: exp:expredisimport
audience: developer, admin
category: examples
summary: Die Schlüssel einer Redis-Datenbank (Hashes, JSON-Strings und Dokumente) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.
keywords: Konsole, Befehl, exp:expredisimport, expredisimport, console, command, CLI, expredisimport.php, exp:redis:import
type: generated
generated: exp:help:examples
---
# exp:expredisimport

Die Schlüssel einer Redis-Datenbank (Hashes, JSON-Strings und Dokumente) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.

Skript `bin/php/expredisimport.php`, Code in `kernel/private/classes/commands/expredisimport.php`. Führen Sie es im Wurzelverzeichnis der Installation aus, als der Benutzer, unter dem der Webserver läuft:

```bash
./console exp:expredisimport --help
./console exp:redis:import --help
php bin/php/expredisimport.php --help
```

## Siehe auch

- [Alle Konsolenbefehle](README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `bin/php/expredisimport.php`, `kernel/private/classes/commands/expredisimport.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
