---
title: Template-Operator exp_node_site_url
audience: developer, admin
category: examples
summary: "Der Template-Operator exp_node_site_url: 2 Parameter, registriert von expNodeSiteURLOperator."
keywords: Template-Operator, Operator, exp_node_site_url, template operator, operator, tpl, expNodeSiteURLOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator exp_node_site_url

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `expNodeSiteURLOperator` (`kernel/common/expnodesiteurloperator.php`).

## Parameter

| Parameter | Typ | Erforderlich | Standard |
|---|---|---|---|
| `node` | object | ja | `null` |
| `language` | string | nein | `''` |

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|exp_node_site_url( $node, 'language' )}
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/expnodesiteurloperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
