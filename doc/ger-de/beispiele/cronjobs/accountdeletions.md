---
title: Cronjob accountdeletions.php
audience: developer, admin
category: examples
summary: "Anträge auf Kontolöschung (die Gruppe account der API): führt die aus, deren Bedenkzeit abgelaufen ist, über „Deaktivieren und verschieben“ oder das Entfernen durch die Administration."
keywords: Teil, accountdeletions.php, accountdeletions, cronjob, runcronjobs, part
type: generated
generated: exp:help:examples
---
# Der Cronjob accountdeletions.php

Anträge auf Kontolöschung (die Gruppe account der API): führt die aus, deren Bedenkzeit abgelaufen ist, über „Deaktivieren und verschieben“ oder das Entfernen durch die Administration.

Einstiegspunkt `cronjobs/accountdeletions.php`, Code in `kernel/private/classes/cronjobs/accountdeletions.php`.

> Der Code von cronjobs/accountdeletions.php.  

## Wann er läuft

In der ausgelieferten `settings/cronjob.ini` gehört er zu: dem Teil `infrequent`, dem Teil `accountdeletions`.

```bash
# seinen Teil ausführen (als der Benutzer, unter dem der Webserver läuft, im Wurzelverzeichnis der Installation)
php runcronjobs.php infrequent
./console exp:runcronjobs infrequent
# nur dieses Skript ausführen
php runcronjobs.php --script=accountdeletions.php
```

In einem Override zu einem Teil hinzufügen:

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-infrequent]
Scripts[]=accountdeletions.php
*/ ?>
```

## Siehe auch

- [Alle Cronjobs und Teile](README.md)
- [Cronjobs](../../anleitungen/cronjobs.md)
- [Ein eigener Cronjob](../kochbuch/cronjob.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `cronjobs/accountdeletions.php`, `kernel/private/classes/cronjobs/accountdeletions.php`, `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
