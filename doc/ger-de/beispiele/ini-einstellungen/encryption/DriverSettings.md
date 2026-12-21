---
title: encryption.ini [DriverSettings]
audience: developer, admin
category: examples
summary: "Die Einstellungen von [DriverSettings] in encryption.ini: DriverList, DriverClass"
keywords: Einstellung, encryption.ini, DriverSettings, INI, setting, DriverList, DriverClass
type: generated
generated: exp:help:examples
---
# encryption.ini [DriverSettings]

Der Block `[DriverSettings]` von `settings/encryption.ini`, mit 2 Einstellung(en).

Bearbeiten Sie `settings/encryption.ini` nie selbst: Ein Update ersetzt die Datei. Schreiben Sie die Einstellungen, die Sie ändern, in ein Override, das Vorrang vor der ausgelieferten Datei hat:

- `settings/override/encryption.ini.append.php` für jeden Siteaccess,
- `settings/siteaccess/<siteaccess>/encryption.ini.append.php` für einen Siteaccess,
- `extension/<extension>/settings/encryption.ini.append.php` in einer Erweiterung (gelesen, wenn die Erweiterung aktiv ist).

## DriverList

> Die Treiber; eine Erweiterung fügt hier ihren eigenen hinzu (ihre Klasse implementiert expEncryptionDriver)  

Standard: eine Liste mit 4: `sodium`, `openpgp`, `ssh`, `x509`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[DriverSettings]
# ein leeres "DriverList[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
DriverList[]
DriverList[]=sodium
DriverList[]=openpgp
DriverList[]=ssh
DriverList[]=x509
*/ ?>
```

## DriverClass

Standard: ein Hash mit 4: `sodium=expEncryptionSodiumDriver`, `openpgp=expEncryptionOpenPGPDriver`, `ssh=expEncryptionSSHDriver`, `x509=expEncryptionX509Driver`.

```ini
<?php /* #?ini charset="utf-8"?
# settings/override/encryption.ini.append.php
[DriverSettings]
# ein leeres "DriverClass[]" zuerst ersetzt die ausgelieferte Liste; ohne es werden die Einträge hinzugefügt
DriverClass[]
DriverClass[sodium]=expEncryptionSodiumDriver
DriverClass[openpgp]=expEncryptionOpenPGPDriver
DriverClass[ssh]=expEncryptionSSHDriver
DriverClass[x509]=expEncryptionX509Driver
*/ ?>
```

## Siehe auch

- [Alle Blöcke von encryption.ini](README.md)
- [Alle INI-Dateien](../README.md)
- [Die Einstellungsseite](../../../anleitungen/einstellungsseite.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
