---
title: /expworkflow/revieweredit
audience: developer, admin
category: examples
summary: "Die Ansicht expworkflow/revieweredit: ihre Adresse, Parameter und die Richtlinienfunktionen, die sie braucht."
keywords: Modul, Ansicht, expworkflow, revieweredit, expworkflow/revieweredit, module, view, URL
type: generated
generated: exp:help:examples
---
# /expworkflow/revieweredit

Eine Ansicht des Moduls `expworkflow`, definiert in `extension/expworkflow/modules/expworkflow/module.php` und ausgeführt von `extension/expworkflow/modules/expworkflow/revieweredit.php`.

## Adresse

```text
/expworkflow/revieweredit/<InstanceUuid>
```

Geordnete Parameter, in dieser Reihenfolge nach dem Namen der Ansicht: `InstanceUuid`.

## Wer sie öffnen darf

Die Ansicht nennt keine Richtlinienfunktion, daher braucht der Benutzer eine Richtlinie für das ganze Modul: `expworkflow/*` (jede Funktion des Moduls) in einer der Rollen, die ihm zugewiesen sind.

## Details

| Schlüssel | Wert |
|---|---|
| Navigationsbereich | `ezcontentnavigationpart` |

## Beispiel

Ein Link in einem Template (`ezurl` ergänzt den Siteaccess und setzt die Adresse in Anführungszeichen); die Parameterwerte sind Platzhalter:

```tpl
<a href={'/expworkflow/revieweredit/instanceuuid'|ezurl}>expworkflow/revieweredit</a>
```

Aus PHP die Weiterleitung, die eine Ansicht nach getaner Arbeit gibt:

```php
return $Module->redirectTo( '/expworkflow/revieweredit/instanceuuid' );
```

## Siehe auch

- [Alle Ansichten von expworkflow](README.md)
- [Die Richtlinien von expworkflow](../../richtlinien/expworkflow.md)
- [Ein eigenes Modul mit Ansicht](../../kochbuch/eigenes-modul-mit-ansicht.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `extension/expworkflow/modules/expworkflow/module.php`, `extension/expworkflow/modules/expworkflow/revieweredit.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../../hilfe/freie-dokumentation.md).
