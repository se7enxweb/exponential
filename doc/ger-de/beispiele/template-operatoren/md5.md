---
title: Template-Operator md5
audience: developer, admin
category: examples
summary: "Der Template-Operator md5: keine benannten Parameter, registriert von eZTemplateDigestOperator."
keywords: Template-Operator, Operator, md5, template operator, operator, tpl, eZTemplateDigestOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator md5

Registriert in `lib/eztemplate/classes/eztemplateautoload.php` von der Klasse `eZTemplateDigestOperator` (`lib/eztemplate/classes/eztemplatedigestoperator.php`).
Dieselbe Klasse registriert auch: [crc32](crc32.md), [rot13](rot13.md).

## Parameter

Die Klasse beschreibt ihre Parameter nicht (kein `namedParameterList()`); was sie liest, steht in ihrem Quelltext.

Der Operator arbeitet mit seiner Eingabe: dem Wert vor `|`.

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|md5}
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `design/standard/templates/layout_set/page_body.tpl` Zeile 15:

```tpl
*}{cache-block keys=array( 'layout-set-page', $lsb_set, $lsb_layout.id, $lsb_node_id, $module_result.content|md5, $lsb_user.role_id_list|implode( ',' ), $lsb_user.limited_assignment_value_list|implode( ',' ), $lsb_user.is_logged_in )}{*
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `lib/eztemplate/classes/eztemplateautoload.php`, `lib/eztemplate/classes/eztemplatedigestoperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
