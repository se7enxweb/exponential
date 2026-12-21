---
title: Template-Operator wordtoimage
audience: developer, admin
category: examples
summary: "Der Template-Operator wordtoimage: keine benannten Parameter, registriert von eZWordToImageOperator."
keywords: Template-Operator, Operator, wordtoimage, template operator, operator, tpl, eZWordToImageOperator
type: generated
generated: exp:help:examples
---
# Der Template-Operator wordtoimage

Registriert in `kernel/common/eztemplateautoload.php` von der Klasse `eZWordToImageOperator` (`kernel/common/ezwordtoimageoperator.php`).
Dieselbe Klasse registriert auch: [mimetype_icon](mimetype_icon.md), [class_icon](class_icon.md), [classgroup_icon](classgroup_icon.md), [action_icon](action_icon.md), [icon](icon.md), [flag_icon](flag_icon.md), [icon_info](icon_info.md).

## Parameter

Die Klasse beschreibt ihre Parameter nicht (kein `namedParameterList()`); was sie liest, steht in ihrem Quelltext.

## Beispiel

Aus der Parameterliste oben gebildet; die Werte sind Platzhalter (die Template-Hinweise des Operators entscheiden, ob er eine Eingabe nimmt).

```tpl
{$value|wordtoimage}
```

## In einem ausgelieferten Template

Die erste Verwendung in den Templates dieser Installation, `design/admin/override/templates/admin_preview/comment.tpl` Zeile 14:

```tpl
<p>{$node.data_map.message.content|wash(xhtml)|break|wordtoimage|autolink}</p>{include uri='design:parts/admin_preview_marks.tpl' attribute=$node.data_map.message node=$node}
```

## Siehe auch

- [Alle Template-Operatoren](README.md)
- [Templates und Design](../../anleitungen/templates-und-design.md)
- [Ein eigener Template-Operator](../kochbuch/eigener-template-operator.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/common/eztemplateautoload.php`, `kernel/common/ezwordtoimageoperator.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
