---
title: file.ini [DispatchClusteringSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DispatchClusteringSettings] in file.ini: CacheHandler, StorageHandler, PublicCacheDirectories"
keywords: Einstellung, file.ini, DispatchClusteringSettings, INI, setting, CacheHandler, StorageHandler, PublicCacheDirectories
type: generated
generated: exp:help:examples
---
# file.ini [DispatchClusteringSettings]

Der Block `[DispatchClusteringSettings]` von `settings/file.ini`, mit 3 Einstellung(en).

> FileHandler=expDispatchClusterFileHandler: Caches in einem Handler, gespeicherte  
> Dateien (Bilder, Uploads, Bildaliase) in einem anderen. Ein Cache-Pfad liegt unterhalb des  
> Cache-Verzeichnisses eines Siteaccess oder unterhalb von var/cache; die öffentlichen Caches, die Browser  
> per URL abrufen (PublicCacheDirectories, Ordner des Cache-Verzeichnisses), bleiben  
> beim Storage-Handler. Typisch: Caches in Valkey, Dateien im DFS-Cluster  
> (doc/eng-us/features/6.0/dispatch-cluster-file-handler.md).  

Bearbeiten Sie `settings/file.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/file.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/file.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/file.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## CacheHandler

Standard: `eZFSFileHandler`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[DispatchClusteringSettings]
CacheHandler=eZFSFileHandler
*/ ?>
```

## StorageHandler

Standard: `eZFSFileHandler`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[DispatchClusteringSettings]
StorageHandler=eZFSFileHandler
*/ ?>
```

## PublicCacheDirectories

Standard: eine Liste mit 2: `public`, `texttoimage`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/file.ini.append.php
[DispatchClusteringSettings]
# ein leeres "PublicCacheDirectories[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
PublicCacheDirectories[]
PublicCacheDirectories[]=public
PublicCacheDirectories[]=texttoimage
*/ ?>
```

## Siehe auch

- [Alle Blöcke von file.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/file.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
