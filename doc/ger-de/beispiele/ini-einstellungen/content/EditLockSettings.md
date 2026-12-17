---
title: content.ini [EditLockSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [EditLockSettings] in content.ini: Enabled, Timeout"
keywords: Einstellung, content.ini, EditLockSettings, INI, setting, Enabled, Timeout
type: generated
generated: exp:help:examples
---
# content.ini [EditLockSettings]

Der Block `[EditLockSettings]` von `settings/content.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/content.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/content.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/content.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/content.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> Bearbeitungssperren für Inhalte (doc/eng-us/features/6.0/content-edit-locks.md): Ein Benutzer hält ein Inhaltsobjekt in einer Sprache  
> jeweils allein zur Bearbeitung. Das Öffnen der Bearbeitungsseite nimmt die Sperre, jedes Speichern und Autosave des Entwurfs verlängert sie,  
> das Veröffentlichen oder Verwerfen des Entwurfs gibt sie zurück, und sie endet Timeout Sekunden nach ihrer letzten Verlängerung. Solange  
> ein anderer Benutzer sie hält, sagt die Bearbeitungsseite, wer und bis wann, und bietet an, das Objekt anzusehen; ein Benutzer mit der Richtlinie  
> content/unlock darf die Sperre brechen (im Audit als content.object.lock.break; ihr Inhaber erfährt es beim nächsten Speichern).  
> Die Sperre ist nur ein Hinweis: Das Veröffentlichen wird nie durch sie blockiert. Ist sie eingeschaltet, listet die API-Gruppe editorial  
> editorial.lock.get, acquire, release und forceRelease. Braucht die Tabelle ezcontentobject\_lock (der Upgrade-Schritt  
> 6.0.15-content-lock-table); der Cronjob-Teil unlock entfernt beendete Sperren.  
>
> true oder false; false schreibt keine Sperre und listet keine Sperroperation  

Standard: `false`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/content.ini.append.php
[EditLockSettings]
Enabled=false
*/ ?>
```

## Timeout

> Sekunden, die eine Sperre nach ihrer letzten Verlängerung dauert (mindestens 60)  

Standard: `1800`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/content.ini.append.php
[EditLockSettings]
Timeout=1800
*/ ?>
```

## Siehe auch

- [Alle Blöcke von content.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/content.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
