---
title: rest.ini [MediaApiSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MediaApiSettings] in rest.ini: UploadLinkTTL"
keywords: Einstellung, rest.ini, MediaApiSettings, INI, setting, UploadLinkTTL
type: generated
generated: exp:help:examples
---
# rest.ini [MediaApiSettings]

Der Block `[MediaApiSettings]` von `settings/rest.ini`, mit 1 Einstellung(en).

Bearbeiten Sie `settings/rest.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/rest.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/rest.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/rest.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## UploadLinkTTL

> Die Gruppe media (doc/eng-us/headless/media.md). Sekunden, die eine signierte Upload-Adresse von mediaUploadSign funktioniert, und wie lange  
> ein Upload auf seinen Commit wartet (60 bis 86400). Die Datei wartet in var/<site>/api/uploads, nachdem graphql.ini  
> MaxUploadSize und UploadCheckList\[\] sie geprüft haben; abgelaufene Uploads werden entfernt, wenn der nächste signiert wird.  

Standard: `900`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/rest.ini.append.php
[MediaApiSettings]
UploadLinkTTL=900
*/ ?>
```

## Siehe auch

- [Alle Blöcke von rest.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/rest.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
