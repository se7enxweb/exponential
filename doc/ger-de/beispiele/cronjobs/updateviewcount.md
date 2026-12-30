---
title: Cronjob updateviewcount.php
audience: developer, admin
category: examples
summary: Zählt die Seitenaufrufe aus den Zugriffsprotokollen des Webservers in den Aufrufzähler (ezview_counter).
keywords: Teil, updateviewcount.php, updateviewcount, cronjob, runcronjobs, part
type: generated
generated: exp:help:examples
---
# Der Cronjob updateviewcount.php

Zählt die Seitenaufrufe aus den Zugriffsprotokollen des Webservers in den Aufrufzähler (ezview_counter).

Einstiegspunkt `cronjobs/updateviewcount.php`, Code in `kernel/private/classes/cronjobs/updateviewcount.php`.

> Der Code von cronjobs/updateviewcount.php, in eine Klasse verschoben (#207 Stufe 1). Die Datei cronjobs/updateviewcount.php ist ein Aufruf davon.  
> Anleitung: doc/eng-us/bc/6.0/cli\_cronjob\_view\_abstractions.md  

## Wann er läuft

In der ausgelieferten `settings/cronjob.ini` gehört er zu: dem Teil `view_count_nodes`, dem Teil `view_count_copies`.

```bash
# seinen Teil ausführen (als der Benutzer, unter dem der Webserver läuft, im Wurzelverzeichnis der Installation)
php runcronjobs.php view_count_nodes
./console exp:runcronjobs view_count_nodes
# nur dieses Skript ausführen
php runcronjobs.php --script=updateviewcount.php
```

In einem Override zu einem Teil hinzufügen:

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-view_count_nodes]
Scripts[]=updateviewcount.php
*/ ?>
```

## Siehe auch

- [Alle Cronjobs und Teile](README.md)
- [Cronjobs](../../anleitungen/cronjobs.md)
- [Ein eigener Cronjob](../kochbuch/cronjob.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `cronjobs/updateviewcount.php`, `kernel/private/classes/cronjobs/updateviewcount.php`, `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
