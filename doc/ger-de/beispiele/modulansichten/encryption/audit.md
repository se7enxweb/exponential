---
title: /encryption/audit
audience: developer, admin
category: examples
summary: "Die Ansicht encryption/audit: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, encryption, audit, encryption/audit, module, view, URL
type: generated
generated: exp:help:examples
---
# /encryption/audit

Eine Ansicht des Moduls `encryption`, definiert in `kernel/encryption/module.php` und ausgeführt von `kernel/encryption/audit.php`.

## Adresse

```text
/encryption/audit/(operation)/<Operation>/(offset)/<Offset>
```

Ungeordnete Parameter, in beliebiger Reihenfolge als `/(name)/value`: `(operation)` setzt `Operation`, `(offset)` setzt `Offset`.

## Wer sie öffnen darf

Der Benutzer braucht diese Richtlinienfunktion:

- [`encryption/audit`](../../richtlinien/encryption.md#audit)

Eine Richtlinie auf `encryption/*` (jede Funktion) erlaubt sie ebenfalls; Einschränkungen der Richtlinie (Sektion, Teilbaum, Klasse ...) gelten weiterhin, wo die Ansicht sie prüft.

## Details

| Schlüssel | Wert |
|---|---|
| Navigationsbereich | `ezsetupnavigationpart` |

## Beispiel

Ein Link in einem Template (`ezurl` ergänzt den Siteaccess und setzt die Adresse in Anführungszeichen); die Parameterwerte sind Platzhalter:

```tpl
<a href={'/encryption/audit'|ezurl}>encryption/audit</a>
<a href={concat( '/encryption/audit/(operation)/', 1 )|ezurl}>encryption/audit</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/encryption/audit' );
```

## Siehe auch

- [Alle Ansichten von encryption](README.md)
- [Die Richtlinien von encryption](../../richtlinien/encryption.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/encryption/module.php`, `kernel/encryption/audit.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
