---
title: ezjscore.ini [ezjscServer_usernotification]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [ezjscServer_usernotification] in ezjscore.ini (ezjscore): Class"
keywords: Einstellung, ezjscore.ini, ezjscServer_usernotification, INI, setting, Class
type: generated
generated: exp:help:examples
---
# ezjscore.ini [ezjscServer_usernotification]

Der Block `[ezjscServer_usernotification]` von `extension/ezjscore/settings/ezjscore.ini` (Erweiterung ezjscore), mit 1 Einstellung(en).

> File=kernel/classes/debugbar/expdebugbarserverfunctions.php  

Bearbeiten Sie `extension/ezjscore/settings/ezjscore.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/ezjscore.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/ezjscore.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/ezjscore.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Class

> Der Feed der Benachrichtigungsglocke im Kopfbereich von admin4 (design/admin4/templates/usernotification/header\_bell.tpl):  
> <root>/ezjscore/call/usernotification::notices::8  
>   { count, label, items: \[ { text, url, meta } \], notices: \[ { text, url } \] } für den aktuellen Benutzer: die Anzahl  
>   der ungelesenen, die neuesten ungelesenen (1...20, Standard 8) und die einmaligen Hinweise des Browser-Kanals (einmal geliefert)  
> Die Funktion prüft usernotification/use selbst und antwortet ohne diese Berechtigung mit einem leeren Feed.  

Standard: `expUserNotificationServerFunctions`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/ezjscore.ini.append.php
[ezjscServer_usernotification]
Class=expUserNotificationServerFunctions
*/ ?>
```

## Siehe auch

- [Alle Blöcke von ezjscore.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `extension/ezjscore/settings/ezjscore.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
