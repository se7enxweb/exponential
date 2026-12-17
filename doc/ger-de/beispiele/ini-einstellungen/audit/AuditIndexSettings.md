---
title: audit.ini [AuditIndexSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [AuditIndexSettings] in audit.ini: Index, BatchSize, IndexReads, FullText, KeepDays, NodeName"
keywords: Einstellung, audit.ini, AuditIndexSettings, INI, setting, Index, BatchSize, IndexReads, FullText, KeepDays, NodeName
type: generated
generated: exp:help:examples
---
# audit.ini [AuditIndexSettings]

Der Block `[AuditIndexSettings]` von `settings/audit.ini`, mit 6 Einstellung(en).

Bearbeiten Sie `settings/audit.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/audit.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/audit.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/audit.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Index

> F4: ein Index in der Hauptdatenbank der Website für die Konsole.  enabled | disabled  
> (disabled: Die Konsole liest die Dateien, langsamer, ohne Diagramme).  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/audit.ini.append.php
[AuditIndexSettings]
Index=enabled
*/ ?>
```

## BatchSize

> Pro Lauf des inkrementellen Indexers indizierte Zeilen.  

Standard: `2000`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/audit.ini.append.php
[AuditIndexSettings]
BatchSize=2000
*/ ?>
```

## IndexReads

> Auch den Kanal für Lesezugriffe indizieren.  enabled | disabled  

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/audit.ini.append.php
[AuditIndexSettings]
IndexReads=disabled
*/ ?>
```

## FullText

> Volltextsuche über Namen, Objektnamen und Werte vorher/nachher (pro Engine; siehe  
> "The index").  enabled | disabled  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/audit.ini.append.php
[AuditIndexSettings]
FullText=enabled
*/ ?>
```

## KeepDays

> Ältere Zeilen werden aus dem Index entfernt (sie bleiben in den Archiven).  
> Vorschlag: so lange wie die Archive, damit die Konsole den ganzen Zeitraum durchsuchen kann.  

Standard: `730`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/audit.ini.append.php
[AuditIndexSettings]
KeepDays=730
*/ ?>
```

## NodeName

> Der Name dieses Knotens in den Dateischlüsseln des Index. Jeder Knoten schreibt seine eigenen Kanaldateien, mit denselben  
> Namen auf jedem Knoten (access-<date>.jsonl), jede mit eigener Kette und eigenen Zeilennummern; der  
> Index führt die Zeilen, den Cursor und den Zustand einer laufenden Datei unter <node>/<file>, sodass die Knoten eines Clusters,  
> die sich eine Datenbank teilen, nie dasselbe (Kanal, Datei, Zeile) beanspruchen. Leer: der kurze Hostname. Setzen Sie ihn  
> dort, wo sich der Hostname bei jedem Start ändert (ein Container) und die Dateien bleiben. Buchstaben, Ziffern,  
> "-" und "\_", höchstens 24 Zeichen. Ein Cursor eines älteren Release (nur der Dateiname) wird übernommen,  
> wenn er der Datei dieses Knotens folgt; sonst wird die Datei von ihrem Anfang an indiziert, und die  
> Datensätze, die schon im Index sind, werden anhand ihrer ID übersprungen.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/audit.ini.append.php
[AuditIndexSettings]
NodeName=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von audit.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/audit.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
