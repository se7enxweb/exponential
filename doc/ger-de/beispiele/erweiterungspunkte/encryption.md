---
title: Erweiterungspunkte in encryption.ini
audience: developer, admin
category: examples
summary: Einstellungen von encryption.ini, die Handler, Klassen oder Verzeichnisse auflisten, die eine Erweiterung ergänzen kann (2, am Namen erkannt).
keywords: Erweiterungspunkt, Erweiterung, encryption.ini, extension point, handler, extension, hook
type: generated
generated: exp:help:examples
---
# Erweiterungspunkte in encryption.ini

Einstellungen von `settings/encryption.ini`, deren Name sagt, dass sie Handler, Klassen, Filter, Provider oder Verzeichnisse enthalten, die eine Erweiterung ergänzen oder ersetzen kann. **Am Namen der Einstellung erkannt: eine Heuristik.** Lesen Sie den Kommentar der Einstellung (verlinkt), bevor Sie sich darauf verlassen.

Eine Erweiterung ergänzt eine Liste in ihrer eigenen `settings/encryption.ini.append.php` (die Einstellungen aktiver Erweiterungen werden nach denen des Kernels und vor `settings/override` gelesen):

## DriverSettings DriverClass

Ausgeliefert: ein Hash mit 4: `sodium=expEncryptionSodiumDriver`, `openpgp=expEncryptionOpenPGPDriver`, `ssh=expEncryptionSSHDriver`, `x509=expEncryptionX509Driver`. [Die Einstellung](../ini-einstellungen/encryption/DriverSettings.md#driverclass).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/encryption.ini.append.php
[DriverSettings]
DriverClass[expexample]=expExampleDriverClas    # Schlüssel und Wert wählen Sie
*/ ?>
```

## KeySettings KmsProvider

Ausgeliefert: leer. [Die Einstellung](../ini-einstellungen/encryption/KeySettings.md#kmsprovider).

```ini
<?php /* #?ini charset="utf-8"?
# extension/expexample/settings/encryption.ini.append.php
[KeySettings]
KmsProvider=    # durch Ihre Klasse oder Ihren Wert ersetzen
*/ ?>
```

## Siehe auch

- [Alle Erweiterungspunkte](README.md)
- [Ein Erweiterungsgerüst](../kochbuch/erweiterungsgeruest.md)
- [Die Blöcke von encryption.ini](../ini-einstellungen/encryption/README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `settings/encryption.ini`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
