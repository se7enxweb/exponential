---
title: /expworkflow/hooks
audience: developer, admin
category: examples
summary: "Die Ansicht expworkflow/hooks: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, expworkflow, hooks, expworkflow/hooks, module, view, URL
type: generated
generated: exp:help:examples
---
# /expworkflow/hooks

Eine Ansicht des Moduls `expworkflow`, definiert in `extension/expworkflow/modules/expworkflow/module.php` und ausgeführt von `extension/expworkflow/modules/expworkflow/hooks.php`.

## Adresse

```text
/expworkflow/hooks
```

## Wer sie öffnen darf

Der Benutzer braucht diese Richtlinienfunktion:

- [`expworkflow/hooks`](../../richtlinien/expworkflow.md#hooks)

Eine Richtlinie auf `expworkflow/*` (jede Funktion) erlaubt sie ebenfalls; Einschränkungen der Richtlinie (Sektion, Teilbaum, Klasse ...) gelten weiterhin, wo die Ansicht sie prüft.

## Details

| Schlüssel | Wert |
|---|---|
| Navigationsbereich | `ezsetupnavigationpart` |

## Beispiel

Ein Link in einem Template (`ezurl` ergänzt den Siteaccess und setzt die Adresse in Anführungszeichen); die Parameterwerte sind Platzhalter:

```tpl
<a href={'/expworkflow/hooks'|ezurl}>expworkflow/hooks</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/expworkflow/hooks' );
```

## Siehe auch

- [Alle Ansichten von expworkflow](README.md)
- [Die Richtlinien von expworkflow](../../richtlinien/expworkflow.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `extension/expworkflow/modules/expworkflow/module.php`, `extension/expworkflow/modules/expworkflow/hooks.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
