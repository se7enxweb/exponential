---
title: Template-Operator anchors
audience: developer, admin
category: examples
summary: "Der Template-Operator anchors: 1 Parameter, registriert von expPageAnchorsOperator."
keywords: Template-Operator, Operator, anchors, template operator, operator, tpl, expPageAnchorsOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator anchors

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `expPageAnchorsOperator` (`kernel/common/exppageanchorsoperator.php`).
Dieselbe Klasse registriert auch: [anchor_id](anchor_id.md).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `options` | array | nein | `array()` |

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|anchors( array() )}
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/exppageanchorsoperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
