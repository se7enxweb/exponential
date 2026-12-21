---
title: encryption.ini [KeySettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [KeySettings] in encryption.ini: KeyringDirectory, RecoveryKey, KmsProvider"
keywords: Einstellung, encryption.ini, KeySettings, INI, setting, KeyringDirectory, RecoveryKey, KmsProvider
type: generated
generated: exp:help:examples
---
# encryption.ini [KeySettings]

Der Block `[KeySettings]` von `settings/encryption.ini`, mit 3 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## KeyringDirectory

> Das Verzeichnis der Treiber, die Schlüsseldateien halten (das Home-Verzeichnis von GnuPG): relativ zur Installation oder absolut, nie in  
> einem Pfad, den der Webserver ausliefert  

Standard: `var/encryption/keyring`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[KeySettings]
KeyringDirectory=var/encryption/keyring
*/ ?>
```

## RecoveryKey

> Treuhand (standardmäßig aus; lesen Sie zuerst die Anleitung): die ID eines sodium-Schlüsselpaars oder öffentlichen Schlüssels, dessen geheimer Teil  
> OFFLINE beim Besitzer verwahrt wird. Der geheime Teil jedes neuen Schlüssels wird zusätzlich für ihn versiegelt aufbewahrt, sodass ein verlorener Schlüssel  
> des Geheimnisspeichers wiederhergestellt werden kann (./console exp:encryption:keys:recover). Wer den Wiederherstellungsschlüssel hat, kann alles lesen.  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[KeySettings]
RecoveryKey=
*/ ?>
```

## KmsProvider

> Ein KMS/HSM, das die geheimen Teile neuer Schlüssel umhüllt (eine Klasse, die expEncryptionKmsProvider implementiert), z. B.  
> expEncryptionKmsCommandProvider mit \[KmsCommandSettings\]; leer: der Geheimnisspeicher allein  

Standard: leer.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[KeySettings]
KmsProvider=
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
