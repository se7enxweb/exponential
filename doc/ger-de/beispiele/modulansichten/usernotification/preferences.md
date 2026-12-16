---
title: /usernotification/preferences
audience: developer, admin
category: examples
summary: "Die Ansicht usernotification/preferences: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, usernotification, preferences, usernotification/preferences, module, view, URL
type: generated
generated: exp:help:examples
---
# /usernotification/preferences

Eine Ansicht des Moduls `usernotification`, definiert in `kernel/usernotification/module.php` und ausgeführt von `kernel/usernotification/preferences.php`.

## Adresse

```text
/usernotification/preferences/(saved)/<Saved>
```

Ungeordnete Parameter, in beliebiger Reihenfolge als `/(name)/value`: `(saved)` setzt `Saved`.

## Wer sie öffnen darf

Der Benutzer braucht diese Richtlinienfunktion:

- [`usernotification/use`](../../richtlinien/usernotification.md#use)

Eine Richtlinie auf `usernotification/*` (jede Funktion) erlaubt sie ebenfalls; Einschränkungen der Richtlinie (Sektion, Teilbaum, Klasse ...) gelten weiterhin, wo die Ansicht sie prüft.

## Details

| Schlüssel | Wert |
|---|---|
| Navigationsbereich | `ezmynavigationpart` |

## Beispiel

Ein Link in einem Template (`ezurl` ergänzt den Siteaccess und setzt die Adresse in Anführungszeichen); die Parameterwerte sind Platzhalter:

```tpl
<a href={'/usernotification/preferences'|ezurl}>usernotification/preferences</a>
<a href={concat( '/usernotification/preferences/(saved)/', 1 )|ezurl}>usernotification/preferences</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/usernotification/preferences' );
```

## Siehe auch

- [Alle Ansichten von usernotification](README.md)
- [Die Richtlinien von usernotification](../../richtlinien/usernotification.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/usernotification/module.php`, `kernel/usernotification/preferences.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
