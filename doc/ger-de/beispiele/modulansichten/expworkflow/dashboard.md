---
title: /expworkflow/dashboard
audience: developer, admin
category: examples
summary: "Die Ansicht expworkflow/dashboard: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, expworkflow, dashboard, expworkflow/dashboard, module, view, URL
type: generated
generated: exp:help:examples
---
# /expworkflow/dashboard

Eine Ansicht des Moduls `expworkflow`, definiert in `extension/expworkflow/modules/expworkflow/module.php` und ausgeführt von `extension/expworkflow/modules/expworkflow/dashboard.php`.

## Adresse

```text
/expworkflow/dashboard
```

## Wer sie öffnen darf

Der Benutzer braucht diese Richtlinienfunktion:

- [`expworkflow/dashboard`](../../richtlinien/expworkflow.md#dashboard)

Eine Richtlinie auf `expworkflow/*` (jede Funktion) erlaubt sie ebenfalls; Einschränkungen der Richtlinie (Sektion, Teilbaum, Klasse ...) gelten weiterhin, wo die Ansicht sie prüft.

## Details

| Schlüssel | Wert |
|---|---|
| Navigationsbereich | `ezsetupnavigationpart` |

## Beispiel

Ein Link in einem Template (`ezurl` ergänzt den Siteaccess und setzt die Adresse in Anführungszeichen); die Parameterwerte sind Platzhalter:

```tpl
<a href={'/expworkflow/dashboard'|ezurl}>expworkflow/dashboard</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/expworkflow/dashboard' );
```

## Siehe auch

- [Alle Ansichten von expworkflow](README.md)
- [Die Richtlinien von expworkflow](../../richtlinien/expworkflow.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `extension/expworkflow/modules/expworkflow/module.php`, `extension/expworkflow/modules/expworkflow/dashboard.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
