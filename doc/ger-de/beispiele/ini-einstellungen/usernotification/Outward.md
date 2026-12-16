---
title: usernotification.ini [Outward]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [Outward] in usernotification.ini: Delivery, Guards"
keywords: Einstellung, usernotification.ini, Outward, INI, setting, Delivery, Guards
type: generated
generated: exp:help:examples
---
# usernotification.ini [Outward]

Der Block `[Outward]` von `settings/usernotification.ini`, mit 2 Einstellung(en).

> Ausgehende Kanäle senden je Ereignis einmal an Ziele, die die Website konfiguriert, nie  
> je Empfänger. Die Zustellung ist standardmäßig aus; "enabled" schaltet sie ein. Eine Quelle kann  
> einen Wächter registrieren, Guards\[<source>\]=<class>::<static method>, ein Callable, das  
> true zurückgibt, wenn eine ausgehende Nachricht hinausgehen darf; es wird geprüft, wenn die Nachricht  
> in die Warteschlange kommt, und erneut, wenn sie gesendet wird.  

Bearbeiten Sie `settings/usernotification.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/usernotification.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/usernotification.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/usernotification.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Delivery

Standard: `disabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/usernotification.ini.append.php
[Outward]
Delivery=disabled
*/ ?>
```

## Guards

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/usernotification.ini.append.php
[Outward]
# ein leeres "Guards[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
Guards[]
*/ ?>
```

## Siehe auch

- [Alle Blöcke von usernotification.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/usernotification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
