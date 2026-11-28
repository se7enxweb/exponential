---
title: cronjob.ini [CronjobPart-view_count_nodes]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [CronjobPart-view_count_nodes] in cronjob.ini: Scripts"
keywords: Einstellung, cronjob.ini, CronjobPart-view_count_nodes, INI, setting, Scripts
type: generated
generated: exp:help:examples
---
# cronjob.ini [CronjobPart-view_count_nodes]

Der Block `[CronjobPart-view_count_nodes]` von `settings/cronjob.ini`, mit 1 Einstellung(en).

> Die Seitenaufrufe jedes Knotens, der die Installation ausliefert (logfile.ini \[ViewCountSettings\] Nodes\[\];  
> doc/eng-us/guides/view-count-statistics.md): die Zugriffsprotokolle aller Knoten kopieren, dann die Kopien zählen, beides nur auf dem  
> Knoten, den PrimaryCommand nennt: php runcronjobs.php view\_count\_nodes, etwa alle 15 Minuten. Ohne Nodes\[\] tut das  
> Kopier-Skript nichts, und updateviewcount.php zählt das Protokoll dieses Knotens, wie immer.  

Bearbeiten Sie `settings/cronjob.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/cronjob.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/cronjob.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/cronjob.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Scripts

Standard: eine Liste mit 2: `viewcountcollect.php`, `updateviewcount.php`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/cronjob.ini.append.php
[CronjobPart-view_count_nodes]
# ein leeres "Scripts[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Scripts[]
Scripts[]=viewcountcollect.php
Scripts[]=updateviewcount.php
*/ ?>
```

## Siehe auch

- [Alle Blöcke von cronjob.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/cronjob.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
