---
title: Cronjob directuploadcleanup.php
audience: developer, admin
category: examples
summary: Direkte Uploads in den Bucket entfernen, die innerhalb eines Tages kein Formular übernommen hat.
keywords: Teil, directuploadcleanup.php, directuploadcleanup, cronjob, runcronjobs, part
type: generated
generated: exp:help:examples
---
# Der Cronjob directuploadcleanup.php

Direkte Uploads in den Bucket entfernen, die innerhalb eines Tages kein Formular übernommen hat.

Einstiegspunkt `cronjobs/directuploadcleanup.php`, Code in `kernel/private/classes/cronjobs/directuploadcleanup.php`.

> Der Code von cronjobs/directuploadcleanup.php: Staging-Objekte direkter Uploads (expDirectUpload), die älter als ein Tag  
> sind, werden aus dem Bucket entfernt. Nichts, solange direkte Uploads ausgeschaltet sind. Redmine #16915.  

## Wann er läuft

In der ausgelieferten `settings/cronjob.ini` gehört er zu: dem Teil `infrequent`.

```bash
# seinen Teil ausführen (als der Benutzer, unter dem der Webserver läuft, im Wurzelverzeichnis der Installation)
php runcronjobs.php infrequent
./console exp:runcronjobs infrequent
# nur dieses Skript ausführen
php runcronjobs.php --script=directuploadcleanup.php
```

In einem Override zu einem Teil hinzufügen:

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-infrequent]
Scripts[]=directuploadcleanup.php
*/ ?>
```

## Siehe auch

- [Alle Cronjobs und Teile](README.md)
- [Cronjobs](../../anleitungen/cronjobs.md)
- [Ein eigener Cronjob](../kochbuch/cronjob.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `cronjobs/directuploadcleanup.php`, `kernel/private/classes/cronjobs/directuploadcleanup.php`, `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
