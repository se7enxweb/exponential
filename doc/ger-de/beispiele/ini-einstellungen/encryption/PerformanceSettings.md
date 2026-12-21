---
title: encryption.ini [PerformanceSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [PerformanceSettings] in encryption.ini: RequestCache, MaxCachedValues, BatchSize, SyncLimit"
keywords: Einstellung, encryption.ini, PerformanceSettings, INI, setting, RequestCache, MaxCachedValues, BatchSize, SyncLimit
type: generated
generated: exp:help:examples
---
# encryption.ini [PerformanceSettings]

Der Block `[PerformanceSettings]` von `settings/encryption.ini`, mit 4 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## RequestCache

> Entschlüsselte Werte, die für die Anfrage im Speicher gehalten werden (nie auf der Festplatte)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[PerformanceSettings]
RequestCache=enabled
*/ ?>
```

## MaxCachedValues

Standard: `2000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[PerformanceSettings]
MaxCachedValues=2000
*/ ?>
```

## BatchSize

> Werte pro Stapel der Neuverschlüsselung  

Standard: `200`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[PerformanceSettings]
BatchSize=200
*/ ?>
```

## SyncLimit

> Ohne expqueue schreibt das Speichern einer Klasse höchstens so viele Werte auf einmal neu; weitere warten auf  
> ./console exp:encryption:reencrypt (ein Audit-Eintrag "pending" sagt das)  

Standard: `1000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[PerformanceSettings]
SyncLimit=1000
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
