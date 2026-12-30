---
title: Cronjob expworkflow.php
audience: developer, admin
category: examples
summary: Das Cronjob-Skript expworkflow.php.
keywords: Teil, expworkflow.php, expworkflow, cronjob, runcronjobs, part
type: generated
generated: exp:help:examples
---
# Der Cronjob expworkflow.php


Einstiegspunkt `extension/expworkflow/cronjobs/expworkflow.php`.

> Der Cron-Teil "expworkflow" (php runcronjobs.php -s <siteaccess> -q expworkflow, jede Minute): der Durchlauf, der  
> überfällige Timer auslöst, deren Job verloren ist, verlorene Beobachter an die Beobachterlogik übergibt, verschobene  
> Termine neu berechnet, die Version einer Instanz in einer Stufe \`published\` veröffentlicht, auf die kein Kernel-Prozess  
> wartet, und freigegebene Konten aktiviert.  
> D:add-workflow-jobs-and-timers/10  
>
> Copyright CJW Network and Exponential Foundation. All rights reserved.  

## Wann er läuft

Er gehört zu keinem ausgelieferten Teil: Fügen Sie ihn in einem Override einem Teil hinzu (unten) oder führen Sie ihn einzeln aus.

```bash
# nur dieses Skript ausführen
php runcronjobs.php --script=expworkflow.php
```

In einem Override zu einem Teil hinzufügen:

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-frequent]
Scripts[]=expworkflow.php
*/ ?>
```

## Siehe auch

- [Alle Cronjobs und Teile](README.md)
- [Cronjobs](../../anleitungen/cronjobs.md)
- [Ein eigener Cronjob](../kochbuch/cronjob.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `extension/expworkflow/cronjobs/expworkflow.php`, `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
