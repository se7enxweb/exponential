---
title: expqueue.ini [JobType_encryption.reencrypt]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [JobType_encryption.reencrypt] in expqueue.ini: Handler, Class, Timeout, MaxAttempts, Description"
keywords: Einstellung, expqueue.ini, JobType_encryption.reencrypt, INI, setting, Handler, Class, Timeout, MaxAttempts, Description
type: generated
generated: exp:help:examples
---
# expqueue.ini [JobType_encryption.reencrypt]

Der Block `[JobType_encryption.reencrypt]` von `settings/expqueue.ini`, mit 5 Einstellung(en).

> Das Verschlüsselungssystem (expEncryption): die gespeicherten Werte eines Klassenattributs, verschlüsselt, nachdem sein "Encrypt"  
> eingeschaltet wurde (oder entschlüsselt, nachdem es ausgeschaltet wurde), jede Version, jeder Entwurf und jede Übersetzung, in Stapeln mit Fortschrittsanzeige  

Bearbeiten Sie `settings/expqueue.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/expqueue.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/expqueue.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/expqueue.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## Handler

Standard: `expEncryptionReencryptQueueHandler`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_encryption.reencrypt]
Handler=expEncryptionReencryptQueueHandler
*/ ?>
```

## Class

Standard: `bulk`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_encryption.reencrypt]
Class=bulk
*/ ?>
```

## Timeout

Standard: `86400`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_encryption.reencrypt]
Timeout=86400
*/ ?>
```

## MaxAttempts

Standard: `3`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_encryption.reencrypt]
MaxAttempts=3
*/ ?>
```

## Description

Standard: `Encrypts (or decrypts) the stored values of a class attribute after its Encrypt setting changed`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/expqueue.ini.append.php
[JobType_encryption.reencrypt]
Description=Encrypts (or decrypts) the stored values of a class attribute after its Encrypt setting changed
*/ ?>
```

## Siehe auch

- [Alle Blöcke von expqueue.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/expqueue.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
