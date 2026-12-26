# Wortwolke (`word_cloud`)

Zeigt Begriffe nach ihrem Gewicht vergrößert, etwa die häufigsten Wörter von Antworten, mit den Gewichten in Worten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `tags` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=word_cloud` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Begriffe mit Gewichten | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="word_cloud" custom:data="climate=40;housing=28;transport=22;schools=15;parks=9"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/word_cloud.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
