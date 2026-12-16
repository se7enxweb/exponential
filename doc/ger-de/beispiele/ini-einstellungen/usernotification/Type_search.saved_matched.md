---
title: usernotification.ini [Type_search.saved_matched]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [Type_search.saved_matched] in usernotification.ini: Class, MailCategory"
keywords: Einstellung, usernotification.ini, Type_search.saved_matched, INI, setting, Class, MailCategory
type: generated
generated: exp:help:examples
---
# usernotification.ini [Type_search.saved_matched]

Der Block `[Type_search.saved_matched]` von `settings/usernotification.ini`, mit 2 Einstellung(en).

> \[Type\_<identifier>\]  
> Class=<Klasse, die expUserNotificationType implementiert>  
> MailCategory=system  

Bearbeiten Sie `settings/usernotification.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/usernotification.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/usernotification.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/usernotification.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Class

Standard: `expSearchAlertNotificationType`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/usernotification.ini.append.php
[Type_search.saved_matched]
Class=expSearchAlertNotificationType
*/ ?>
```

## MailCategory

Standard: `system`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/usernotification.ini.append.php
[Type_search.saved_matched]
MailCategory=system
*/ ?>
```

## Siehe auch

- [Alle Blöcke von usernotification.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/usernotification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
