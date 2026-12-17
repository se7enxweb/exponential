---
title: exp:expvalkeyimport
audience: developer, admin
category: examples
summary: Die Schlüssel einer Valkey-Datenbank (Hashes, JSON-Strings und Dokumente) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.
keywords: Konsole, Befehl, exp:expvalkeyimport, expvalkeyimport, console, command, CLI, expvalkeyimport.php, exp:valkey:import
type: generated
generated: exp:help:examples
---
# exp:expvalkeyimport

Die Schlüssel einer Valkey-Datenbank (Hashes, JSON-Strings und Dokumente) in die Datenbank der Website oder eine Datentabellen-Verbindung importieren.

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
