---
title: /encryption/setup
audience: developer, admin
category: examples
summary: "Die Ansicht encryption/setup: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, encryption, setup, encryption/setup, module, view, URL
type: generated
generated: exp:help:examples
---
# /encryption/setup

Eine Ansicht des Moduls `encryption`, definiert in `kernel/encryption/module.php` und ausgeführt von `kernel/encryption/setup.php`.

## Adresse

```text
/encryption/setup
```

## Wer sie öffnen darf

Der Benutzer braucht diese Richtlinienfunktion:

- [`encryption/manage`](../../richtlinien/encryption.md#manage)

Eine Richtlinie auf `encryption/*` (jede Funktion) erlaubt sie ebenfalls; Einschränkungen der Richtlinie (Sektion, Teilbaum, Klasse ...) gelten weiterhin, wo die Ansicht sie prüft.

## Details

| Schlüssel | Wert |
|---|---|
| Navigationsbereich | `ezsetupnavigationpart` |
| Einzelne POST-Aktionen | SelfTestButton: SelfTest, GenerateKeyButton: GenerateKey, InstallTablesButton: InstallTables, BackupDoneButton: BackupDone |

## Beispiel

Ein Link in einem Template (`ezurl` ergänzt den Siteaccess und setzt die Adresse in Anführungszeichen); die Parameterwerte sind Platzhalter:

```tpl
<a href={'/encryption/setup'|ezurl}>encryption/setup</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/encryption/setup' );
```

## Siehe auch

- [Alle Ansichten von encryption](README.md)
- [Die Richtlinien von encryption](../../richtlinien/encryption.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/encryption/module.php`, `kernel/encryption/setup.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
