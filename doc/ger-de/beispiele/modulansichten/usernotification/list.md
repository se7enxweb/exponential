---
title: /usernotification/list
audience: developer, admin
category: examples
summary: "Die Ansicht usernotification/list: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, usernotification, list, usernotification/list, module, view, URL
type: generated
generated: exp:help:examples
---
# /usernotification/list

Eine Ansicht des Moduls `usernotification`, definiert in `kernel/usernotification/module.php` und ausgeführt von `kernel/usernotification/list.php`.

## Adresse

```text
/usernotification/list/(type)/<Type>/(source)/<Source>/(state)/<State>/(from)/<From>/(to)/<To>/(offset)/<Offset>
```

Ungeordnete Parameter, in beliebiger Reihenfolge als `/(name)/value`: `(type)` setzt `Type`, `(source)` setzt `Source`, `(state)` setzt `State`, `(from)` setzt `From`, `(to)` setzt `To`, `(offset)` setzt `Offset`.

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
<a href={'/usernotification/list'|ezurl}>usernotification/list</a>
<a href={concat( '/usernotification/list/(type)/', 1 )|ezurl}>usernotification/list</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/usernotification/list' );
```

## Siehe auch

- [Alle Ansichten von usernotification](README.md)
- [Die Richtlinien von usernotification](../../richtlinien/usernotification.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/usernotification/module.php`, `kernel/usernotification/list.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
