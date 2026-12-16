---
title: velocity.ini [ErrorDocumentSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ErrorDocumentSettings] in velocity.ini: Hosts, Documents"
keywords: Einstellung, velocity.ini, ErrorDocumentSettings, INI, setting, Hosts, Documents
type: generated
generated: exp:help:examples
---
# velocity.ini [ErrorDocumentSettings]

Der Block `[ErrorDocumentSettings]` von `settings/velocity.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/velocity.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/velocity.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/velocity.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/velocity.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Hosts

> Das ErrorDocument von Apache für die Antworten, die der Server selbst erzeugt (403 für einen  
> Pfad, den er ablehnt, 404 ...), je Hostname: Documents\[<status>\]=<file>, etwa  
> die error\_docs von Plesk. Seiten, die die Anwendung rendert, werden nicht angefasst.  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[ErrorDocumentSettings]
# ein leeres "Hosts[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Hosts[]
*/ ?>
```

## Documents

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[ErrorDocumentSettings]
# ein leeres "Documents[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Documents[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von velocity.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/velocity.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
