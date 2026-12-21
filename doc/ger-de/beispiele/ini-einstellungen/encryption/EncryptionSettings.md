---
title: encryption.ini [EncryptionSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [EncryptionSettings] in encryption.ini: Enabled, DefaultDriver, DecryptMode, CacheMode, AutoCreateSiteKey"
keywords: Einstellung, encryption.ini, EncryptionSettings, INI, setting, Enabled, DefaultDriver, DecryptMode, CacheMode, AutoCreateSiteKey
type: generated
generated: exp:help:examples
---
# encryption.ini [EncryptionSettings]

Der Block `[EncryptionSettings]` von `settings/encryption.ini`, mit 5 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Enabled

> disabled: Nichts Neues wird verschlüsselt (gespeicherte Umschläge werden weiterhin gelesen)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[EncryptionSettings]
Enabled=enabled
*/ ?>
```

## DefaultDriver

> Der Treiber neuer Werte und des Website-Schlüssels  

Standard: `sodium`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[EncryptionSettings]
DefaultDriver=sodium
*/ ?>
```

## DecryptMode

> Wer entschlüsselt: server (der Server hält die Schlüssel und entschlüsselt nach Richtlinie), recipients (Werte werden nur für die  
> öffentlichen Schlüssel der Empfänger verschlüsselt, der Server kann sie nicht lesen), choice (je Verwendung). Die späteren Teile fügen recipients/choice hinzu.  

Standard: `server`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[EncryptionSettings]
DecryptMode=server
*/ ?>
```

## CacheMode

> Eine Seite, die einen entschlüsselten Wert zeigt: never (kein Cache hält sie: kein View-Cache, Cache-Control: private, no-store,  
> exphttpcache, Velocity, LiteSpeed und Varnish lassen sie aus), private (nur der Browser), normal (wie jede Seite)  

Standard: `never`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[EncryptionSettings]
CacheMode=never
*/ ?>
```

## AutoCreateSiteKey

> Die erste Verschlüsselung ohne Schlüssel legt den Website-Schlüssel (sodium) im Geheimnisspeicher an, mit einem Hinweis, den  
> Schlüssel des Speichers zu sichern. disabled: Die Verschlüsselung schlägt fehl, bis ein Schlüssel angelegt ist (./console exp:encryption:keys:generate)  

Standard: `enabled`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[EncryptionSettings]
AutoCreateSiteKey=enabled
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
