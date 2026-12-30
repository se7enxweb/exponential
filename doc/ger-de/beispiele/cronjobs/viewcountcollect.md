---
title: Cronjob viewcountcollect.php
audience: developer, admin
category: examples
summary: Bringt die Zugriffsprotokolle aller Knoten, die die Installation ausliefern, zu dem Knoten, der die Seitenaufrufe zählt.
keywords: Teil, viewcountcollect.php, viewcountcollect, cronjob, runcronjobs, part
type: generated
generated: exp:help:examples
---
# Der Cronjob viewcountcollect.php

Bringt die Zugriffsprotokolle aller Knoten, die die Installation ausliefern, zu dem Knoten, der die Seitenaufrufe zählt.

Einstiegspunkt `cronjobs/viewcountcollect.php`, Code in `kernel/private/classes/cronjobs/viewcountcollect.php`.

> Der Code von cronjobs/viewcountcollect.php. Die Datei cronjobs/viewcountcollect.php ist ein Aufruf davon.  
> Anleitung: doc/eng-us/guides/view-count-statistics.md  

## Wann er läuft

In der ausgelieferten `settings/cronjob.ini` gehört er zu: dem Teil `view_count_nodes`, dem Teil `view_count_collect`.

```bash
# seinen Teil ausführen (als der Benutzer, unter dem der Webserver läuft, im Wurzelverzeichnis der Installation)
php runcronjobs.php view_count_nodes
./console exp:runcronjobs view_count_nodes
# nur dieses Skript ausführen
php runcronjobs.php --script=viewcountcollect.php
```

In einem Override zu einem Teil hinzufügen:

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-view_count_nodes]
Scripts[]=viewcountcollect.php
*/ ?>
```

## Siehe auch

- [Alle Cronjobs und Teile](README.md)
- [Cronjobs](../../anleitungen/cronjobs.md)
- [Ein eigener Cronjob](../kochbuch/cronjob.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `cronjobs/viewcountcollect.php`, `kernel/private/classes/cronjobs/viewcountcollect.php`, `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
