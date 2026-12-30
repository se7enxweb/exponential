---
title: Cronjob searchalerts.php
audience: developer, admin
category: examples
summary: "Benachrichtigungen für gespeicherte Suchen (die Gruppe search der API): führt jede fällige Benachrichtigung als ihr Benutzer aus und benachrichtigt den Benutzer über neue Treffer, höchstens AlertNotificationsPerDay pro Tag."
keywords: Teil, searchalerts.php, searchalerts, cronjob, runcronjobs, part
type: generated
generated: exp:help:examples
---
# Der Cronjob searchalerts.php

Benachrichtigungen für gespeicherte Suchen (die Gruppe search der API): führt jede fällige Benachrichtigung als ihr Benutzer aus und benachrichtigt den Benutzer über neue Treffer, höchstens AlertNotificationsPerDay pro Tag.

Einstiegspunkt `cronjobs/searchalerts.php`, Code in `kernel/private/classes/cronjobs/searchalerts.php`.

> Der Code von cronjobs/searchalerts.php.  

## Wann er läuft

In der ausgelieferten `settings/cronjob.ini` gehört er zu: dem Teil `infrequent`, dem Teil `searchalerts`.

```bash
# seinen Teil ausführen (als der Benutzer, unter dem der Webserver läuft, im Wurzelverzeichnis der Installation)
php runcronjobs.php infrequent
./console exp:runcronjobs infrequent
# nur dieses Skript ausführen
php runcronjobs.php --script=searchalerts.php
```

In einem Override zu einem Teil hinzufügen:

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-infrequent]
Scripts[]=searchalerts.php
*/ ?>
```

## Siehe auch

- [Alle Cronjobs und Teile](README.md)
- [Cronjobs](../../anleitungen/cronjobs.md)
- [Ein eigener Cronjob](../kochbuch/cronjob.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `cronjobs/searchalerts.php`, `kernel/private/classes/cronjobs/searchalerts.php`, `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
