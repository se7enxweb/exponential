---
title: /usernotification/open
audience: developer, admin
category: examples
summary: "Die Ansicht usernotification/open: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, usernotification, open, usernotification/open, module, view, URL
type: generated
generated: exp:help:examples
---
# /usernotification/open

Eine Ansicht des Moduls `usernotification`, definiert in `kernel/usernotification/module.php` und ausgeführt von `kernel/usernotification/open.php`.

## Adresse

```text
/usernotification/open/<ID>
```

Geordnete Parameter, in dieser Reihenfolge nach dem Namen der Ansicht: `ID`.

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
<a href={'/usernotification/open/1'|ezurl}>usernotification/open</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/usernotification/open/1' );
```

## Siehe auch

- [Alle Ansichten von usernotification](README.md)
- [Die Richtlinien von usernotification](../../richtlinien/usernotification.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/usernotification/module.php`, `kernel/usernotification/open.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
