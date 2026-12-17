---
title: velocity.ini [HostFallbackSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [HostFallbackSettings] in velocity.ini: Enabled, Upstream, Errors, Window, Hold, StateDir, Report"
keywords: Einstellung, velocity.ini, HostFallbackSettings, INI, setting, Enabled, Upstream, Errors, Window, Hold, StateDir, Report
type: generated
generated: exp:help:examples
---
# velocity.ini [HostFallbackSettings]

Der Block `[HostFallbackSettings]` von `settings/velocity.ini`, mit 7 Einstellung(en).

Bearbeiten Sie `settings/velocity.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/velocity.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/velocity.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/velocity.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> Ein Host, dessen Antworten sich in einen Sturm von 5xx verwandeln (Errors innerhalb von Window  
> Sekunden) oder den ein Werkzeug in StateDir markiert hat, geht für Hold Sekunden an den vorherigen Web-  
> server zurück: Upstream (reines HTTP host:port oder unix:/path) oder,  
> ohne Upstream, ein 503, das den Grund nennt (X-Vc-Fallback: unavailable), damit der  
> Webserver davor an den vorherigen Server übergibt. Report läuft einmal je  
> Episode. Engine v0.0.4.65 oder neuer.  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[HostFallbackSettings]
Enabled=disabled
*/ ?>
```

## Upstream

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[HostFallbackSettings]
Upstream=
*/ ?>
```

## Errors

Standard: `20`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[HostFallbackSettings]
Errors=20
*/ ?>
```

## Window

Standard: `60`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[HostFallbackSettings]
Window=60
*/ ?>
```

## Hold

Standard: `300`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[HostFallbackSettings]
Hold=300
*/ ?>
```

## StateDir

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[HostFallbackSettings]
StateDir=
*/ ?>
```

## Report

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/velocity.ini.append.php
[HostFallbackSettings]
Report=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von velocity.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/velocity.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
