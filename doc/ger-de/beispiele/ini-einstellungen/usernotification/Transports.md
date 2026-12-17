---
title: usernotification.ini [Transports]
audience: developer, admin
category: examples
summary: Die Einstellungen von [Transports] in usernotification.ini:
keywords: Einstellung, usernotification.ini, Transports, INI, setting
type: generated
generated: exp:help:examples
---
# usernotification.ini [Transports]

Der Block `[Transports]` von `settings/usernotification.ini`, mit 0 Einstellung(en).

> Transporte als DSNs, einer je Name. Absichtlich leer ausgeliefert: Setzen Sie sie im  
> Secrets-Override der Installation.  

Bearbeiten Sie `settings/usernotification.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/usernotification.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/usernotification.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/usernotification.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Siehe auch

- [Alle Blöcke von usernotification.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/usernotification.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
