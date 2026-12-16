---
title: Template-Operator page_outline
audience: developer, admin
category: examples
summary: "Der Template-Operator page_outline: 1 Parameter, registriert von expPageOutlineOperator."
keywords: Template-Operator, Operator, page_outline, template operator, operator, tpl, expPageOutlineOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator page_outline

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `expPageOutlineOperator` (`kernel/common/exppageoutlineoperator.php`).
Dieselbe Klasse registriert auch: [print_link_notes](print_link_notes.md).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `options` | array | nein | `array()` |

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|page_outline( array() )}
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `design/standard/templates/opml_pagelayout.tpl` Zeile 24:

```tpl
*}{$o_body|page_outline( hash( 'title', $o_title, 'url', $o_url, 'date_created', $o_created, 'date_modified', $o_modified, 'owner_name', ezini( 'SiteSettings', 'SiteName' ), 'download', $o_download, 'node_id', cond( $o_node, $o_node.node_id, 0 ) ) )}{*
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/exppageoutlineoperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
