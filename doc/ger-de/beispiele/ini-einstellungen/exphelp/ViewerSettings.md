---
title: exphelp.ini [ViewerSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ViewerSettings] in exphelp.ini: FoldSectionsAbove, OpenSections"
keywords: Einstellung, exphelp.ini, ViewerSettings, INI, setting, FoldSectionsAbove, OpenSections
type: generated
generated: exp:help:examples
---
# exphelp.ini [ViewerSettings]

Der Block `[ViewerSettings]` von `settings/exphelp.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/exphelp.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/exphelp.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/exphelp.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/exphelp.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## FoldSectionsAbove

> Eine lange Seite (exphelp/viewer) wird gefaltet: Mit mehr h2-Abschnitten als FoldSectionsAbove werden die Abschnitte nach den ersten  
> OpenSections geschlossen gesendet (hidden="until-found"), sodass ein Browser nur die offenen layoutet; die Suche in der Seite und ein Link  
> auf eine Überschrift öffnen einen geschlossenen Abschnitt, und ihr Inhaltsverzeichnis listet nur die h2-Überschriften. Der Changelog von 6.0.15  
> (720 Abschnitte, 2.6 MB) brauchte ungefaltet 13 s des Prozessors eines Telefons. 0: nie falten.  

Standard: `40`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/exphelp.ini.append.php
[ViewerSettings]
FoldSectionsAbove=40
*/ ?>
```

## OpenSections

Standard: `2`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/exphelp.ini.append.php
[ViewerSettings]
OpenSections=2
*/ ?>
```

## Siehe auch

- [Alle Blöcke von exphelp.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/exphelp.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
