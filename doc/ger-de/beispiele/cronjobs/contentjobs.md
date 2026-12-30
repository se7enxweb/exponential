---
title: Cronjob contentjobs.php
audience: developer, admin
category: examples
summary: Setzt Inhaltsaufträge fort, deren Worker gestorben ist, und startet wartende Aufträge, die niemand gestartet hat.
keywords: Teil, contentjobs.php, contentjobs, cronjob, runcronjobs, part
type: generated
generated: exp:help:examples
---
# Der Cronjob contentjobs.php

Setzt Inhaltsaufträge fort, deren Worker gestorben ist, und startet wartende Aufträge, die niemand gestartet hat.

Einstiegspunkt `cronjobs/contentjobs.php`, Code in `kernel/private/classes/cronjobs/contentjobs.php`.

> Der Cronjob-Teil contentjobs (cronjobs/contentjobs.php, Gruppe frequent): startet die Inhalts-Jobs, die einen  
> Worker brauchen und keinen haben — einen laufenden Job, dessen Worker gestorben ist (kill -9, ein Neustart, ein Speicherlimit), einen eingereihten  
> Job, den innerhalb von content.ini \[ContentJobSettings\] QueuedGrace Sekunden niemand gestartet hat (der Start  
> aus der Web-Anfrage ist fehlgeschlagen), und einen Job, der an einem vorübergehenden Datenbankfehler (belegt, gesperrt, ein Deadlock) scheiterte,  
> nachdem die BusyRetries seines Workers aufgebraucht waren — und entfernt beendete Jobs, die älter sind als KeepDays, sowie den Verlauf der Läufe der Import- und Export-Werkzeuge,  
> der älter ist als transfer.ini \[TransferSettings\] KeepDays (expKernelTransferHistory::purge()).  
>
> Der Worker wird abgekoppelt gestartet (bin/php/expcontentjob.php run <id>), wie aus der Web-Anfrage, damit ein langer Job  
> nie die anderen Cronjob-Teile aufhält; als root gestartet, wechselt er zum Site-Benutzer. Ein Job, der immer wieder  
> fortgesetzt wird, ohne einen Batch abzuschließen, wird vom Worker nach MaxAttempts Starts als fehlgeschlagen markiert, statt endlos zu laufen, und ein Job,  
> der an einem vorübergehenden Fehler scheiterte, wird höchstens MaxAttempts Mal hintereinander fortgesetzt (die Zählung beginnt nach jedem fertigen  
> Batch neu); danach wartet er auf eine Person (bin/php/expcontentjob.php list --resume).  

## Wann er läuft

In der ausgelieferten `settings/cronjob.ini` gehört er zu: dem Teil `frequent`, dem Teil `contentjobs`.

```bash
# seinen Teil ausführen (als der Benutzer, unter dem der Webserver läuft, im Wurzelverzeichnis der Installation)
php runcronjobs.php frequent
./console exp:runcronjobs frequent
# nur dieses Skript ausführen
php runcronjobs.php --script=contentjobs.php
```

In einem Override zu einem Teil hinzufügen:

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-frequent]
Scripts[]=contentjobs.php
*/ ?>
```

## Siehe auch

- [Alle Cronjobs und Teile](README.md)
- [Cronjobs](../../anleitungen/cronjobs.md)
- [Ein eigener Cronjob](../kochbuch/cronjob.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `cronjobs/contentjobs.php`, `kernel/private/classes/cronjobs/contentjobs.php`, `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
