---
title: Template-Operator print_link_notes
audience: developer, admin
category: examples
summary: "Der Template-Operator print_link_notes: 1 Parameter, registriert von expPageOutlineOperator."
keywords: Template-Operator, Operator, print_link_notes, template operator, operator, tpl, expPageOutlineOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator print_link_notes

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `expPageOutlineOperator` (`kernel/common/exppageoutlineoperator.php`).
Dieselbe Klasse registriert auch: [page_outline](page_outline.md).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `options` | array | nein | `array()` |

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|print_link_notes( array() )}
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `design/standard/templates/print_pagelayout.tpl` Zeile 26:

```tpl
{def $print_notes = $print_body|print_link_notes( hash( 'url', $print_url ) )}
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/exppageoutlineoperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
