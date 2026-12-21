---
title: encryption.ini [MailSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [MailSettings] in encryption.ini: Format, RecipientKeys, MissingKeyFallback"
keywords: Einstellung, encryption.ini, MailSettings, INI, setting, Format, RecipientKeys, MissingKeyFallback
type: generated
generated: exp:help:examples
---
# encryption.ini [MailSettings]

Der Block `[MailSettings]` von `settings/encryption.ini`, mit 3 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Format

> Verschlüsselte E-Mail: pgpmime (OpenPGP, RFC 3156) oder smime (X.509-Zertifikate, CMS)  

Standard: `pgpmime`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[MailSettings]
Format=pgpmime
*/ ?>
```

## RecipientKeys

> Schlüssel von Empfängern, die keine Benutzer sind (oder deren Schlüssel nicht in ihrem Profil steht): RecipientKeys\[<e-mail>\]=<key id>  

Standard: eine leere Liste.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[MailSettings]
# ein leeres "RecipientKeys[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
RecipientKeys[]
*/ ?>
```

## MissingKeyFallback

> Eine E-Mail, die die Website mit verschlüsselten Werten verlässt (die E-Mail einer Formulareinsendung), wenn ihre Empfänger keinen Schlüssel haben:  
> notice (ein Hinweis und ein Link, um sie nach der Anmeldung zu lesen), plain (die Werte), refuse (nichts)  

Standard: `notice`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[MailSettings]
MissingKeyFallback=notice
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
