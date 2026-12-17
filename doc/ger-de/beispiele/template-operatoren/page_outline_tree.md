---
title: Template-Operator page_outline_tree
audience: developer, admin
category: examples
summary: "Der Template-Operator page_outline_tree: 1 Parameter, registriert von expPageOutlineTreeOperator."
keywords: Template-Operator, Operator, page_outline_tree, template operator, operator, tpl, expPageOutlineTreeOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator page_outline_tree

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `expPageOutlineTreeOperator` (`kernel/common/exppageoutlinetreeoperator.php`).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `options` | array | nein | `array()` |

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|page_outline_tree( array() )}
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `design/standard/templates/outline_pagelayout.tpl` Zeile 17:

```tpl
{''|page_outline_tree( hash( 'url', $o_node.url_alias|ezurl( 'no', 'full' ), 'node_id', $o_node.node_id, 'node_only', true() ) )}
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/exppageoutlinetreeoperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
